<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\MonthlyPeriodClosing;
use App\Models\Position;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DutyAssignmentService
{
    /**
     * Record official Surat Tugas (ST) attendance across a date range with mandatory proof file.
     * Employees on Surat Tugas remain counted as present (0% TL/PSW deduction) without check-in/out.
     *
     * @return Collection<int, Attendance>
     *
     * @throws ValidationException
     */
    public function recordDutyAssignment(
        Employee $employee,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        string $dutyLetterPath,
        User $actor,
        ?string $letterNumber = null,
        ?string $notes = null
    ): Collection {
        $cleanPath = trim($dutyLetterPath);
        if ($cleanPath === '') {
            throw ValidationException::withMessages([
                'duty_letter' => 'Bukti Surat Tugas wajib diunggah.',
            ]);
        }

        $start = Carbon::instance($startDate)->timezone('Asia/Jakarta')->startOfDay();
        $end = Carbon::instance($endDate)->timezone('Asia/Jakarta')->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai Surat Tugas tidak boleh sebelum tanggal mulai.',
            ]);
        }

        if ($start->diffInDays($end) > 31) {
            throw ValidationException::withMessages([
                'end_date' => 'Rentang Surat Tugas maksimal 31 hari dalam satu pengajuan.',
            ]);
        }

        $employee->loadMissing('position');
        $isSecurity = (bool) $employee->position?->isSecurity();
        $positionId = $employee->position_id ?: (Position::query()->value('id') ?? 1);
        $cleanLetterNumber = filled($letterNumber) ? trim((string) $letterNumber) : null;
        $cleanNotes = filled($notes) ? trim((string) $notes) : null;

        // Collect eligible dates & verify none are in a locked period
        $datesToProcess = [];
        $current = $start->copy();
        while ($current->lte($end)) {
            if (MonthlyPeriodClosing::isPeriodLocked($current->year, $current->month)) {
                throw ValidationException::withMessages([
                    'start_date' => 'Rentang tanggal Surat Tugas mencakup periode bulan yang sudah dikunci (READ ONLY).',
                ]);
            }

            // For multi-day ranges, non-Satpam skip weekends; single-day allows explicit weekend ST.
            if ($start->isSameDay($end) || $isSecurity || ! $current->isWeekend()) {
                $datesToProcess[] = $current->copy();
            }

            $current->addDay();
        }

        if ($datesToProcess === []) {
            throw ValidationException::withMessages([
                'start_date' => 'Rentang tanggal yang dipilih tidak memuat hari kerja efektif.',
            ]);
        }

        $formattedNote = 'Surat Tugas';
        if ($cleanLetterNumber !== null) {
            $formattedNote .= " ({$cleanLetterNumber})";
        }
        if ($cleanNotes !== null) {
            $formattedNote .= " - {$cleanNotes}";
        }

        return DB::transaction(function () use (
            $employee,
            $datesToProcess,
            $isSecurity,
            $positionId,
            $cleanLetterNumber,
            $cleanPath,
            $cleanNotes,
            $formattedNote,
            $actor
        ): Collection {
            $records = collect();

            foreach ($datesToProcess as $date) {
                $dateStr = $date->toDateString();

                $existing = Attendance::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('date', $dateStr)
                    ->first();

                $shiftType = $existing?->shift_type
                    ?? ($isSecurity ? Attendance::SHIFT_SECURITY_DAY : Attendance::SHIFT_NORMAL);

                $record = Attendance::updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'date' => $dateStr,
                        'shift_type' => $shiftType,
                    ],
                    [
                        'position_id' => $existing?->position_id ?? $positionId,
                        'status' => Attendance::STATUS_DUTY,
                        'check_out_status' => Attendance::CHECK_OUT_ON_TIME,
                        'tl_category' => Attendance::TL_NONE,
                        'psw_category' => Attendance::PSW_NONE,
                        'deduction_percentage' => 0.00,
                        'psw_deduction_percentage' => 0.00,
                        'late_minutes' => 0,
                        'early_leave_minutes' => 0,
                        'required_compensation_minutes' => 0,
                        'is_compensated' => true,
                        'duty_letter_number' => $cleanLetterNumber,
                        'duty_letter_path' => $cleanPath,
                        'duty_letter_uploaded_by' => $actor->id,
                        'notes' => $formattedNote,
                    ]
                );

                $records->push($record);
            }

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'DUTY_ASSIGNMENT_RECORDED',
                'entity_type' => Attendance::class,
                'entity_id' => $records->first()?->id,
                'new_values' => [
                    'employee_id' => $employee->id,
                    'dates' => collect($datesToProcess)->map->toDateString()->values()->all(),
                    'duty_letter_number' => $cleanLetterNumber,
                    'duty_letter_path' => $cleanPath,
                    'notes' => $cleanNotes,
                ],
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'created_at' => Carbon::now('Asia/Jakarta'),
            ]);

            return $records;
        });
    }
}
