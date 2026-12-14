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
     * Record official Surat Tugas (ST) attendance across a date range with optional proof file.
     * Employees on Surat Tugas remain counted as present (0% TL/PSW deduction) without check-in/out.
     * Proof letters can be attached immediately or uploaded 1–2 days later once issued.
     *
     * @return Collection<int, Attendance>
     *
     * @throws ValidationException
     */
    public function recordDutyAssignment(
        Employee $employee,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?string $dutyLetterPath = null,
        ?User $actor = null,
        ?string $letterNumber = null,
        ?string $notes = null
    ): Collection {
        $cleanPath = filled($dutyLetterPath) ? trim((string) $dutyLetterPath) : null;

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
        if ($cleanNotes !== null) {
            $stripped = trim((string) preg_replace('/^(?:Surat Tugas|Pulang ST)(?:\s*\([^)]*\))?\s*-\s*/i', '', $cleanNotes));
            $cleanNotes = $stripped !== '' ? $stripped : null;
        }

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

        $actorId = $actor?->id;

        return DB::transaction(function () use (
            $employee,
            $datesToProcess,
            $isSecurity,
            $positionId,
            $cleanLetterNumber,
            $cleanPath,
            $cleanNotes,
            $actorId
        ): Collection {
            $records = collect();

            foreach ($datesToProcess as $date) {
                $dateStr = $date->toDateString();

                $existing = Attendance::withTrashed()
                    ->where('employee_id', $employee->id)
                    ->whereDate('date', $dateStr)
                    ->first();

                $shiftType = $existing?->shift_type
                    ?? ($isSecurity ? Attendance::SHIFT_SECURITY_DAY : Attendance::SHIFT_NORMAL);

                $resolvedPath = $cleanPath ?? $existing?->duty_letter_path;
                $resolvedLetterNumber = $cleanLetterNumber ?? $existing?->duty_letter_number;
                $resolvedUploadedBy = $cleanPath !== null ? $actorId : $existing?->duty_letter_uploaded_by;

                $isDutyCheckOut = $existing !== null
                    && $existing->check_in_at !== null
                    && $existing->check_out_at === null;
                $notePrefix = $isDutyCheckOut ? 'Pulang ST' : 'Surat Tugas';

                if ($cleanNotes === null && $existing?->status === Attendance::STATUS_DUTY && filled($existing->notes)) {
                    $existingNoteStripped = trim((string) preg_replace('/^(?:Surat Tugas|Pulang ST)(?:\s*\([^)]*\))?\s*-\s*/i', '', (string) $existing->notes));
                    $noteDetail = $existingNoteStripped !== '' && ! str_starts_with($existingNoteStripped, 'Surat Tugas') && ! str_starts_with($existingNoteStripped, 'Pulang ST')
                        ? $existingNoteStripped
                        : null;
                } else {
                    $noteDetail = $cleanNotes;
                }

                $formattedNote = $notePrefix;
                if ($resolvedLetterNumber !== null) {
                    $formattedNote .= " ({$resolvedLetterNumber})";
                }
                if ($noteDetail !== null) {
                    $formattedNote .= " - {$noteDetail}";
                } elseif ($cleanNotes === null && $existing?->status === Attendance::STATUS_DUTY && filled($existing->notes)) {
                    $formattedNote = $existing->notes;
                }

                $attributes = [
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
                    'duty_letter_number' => $resolvedLetterNumber,
                    'duty_letter_path' => $resolvedPath,
                    'duty_letter_uploaded_by' => $resolvedUploadedBy,
                    'notes' => $formattedNote,
                ];

                if ($existing !== null) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }
                    $existing->update($attributes);
                    $record = $existing->refresh();
                } else {
                    $record = Attendance::create(array_merge([
                        'employee_id' => $employee->id,
                        'date' => $dateStr,
                        'shift_type' => $shiftType,
                    ], $attributes));
                }

                $records->push($record);
            }

            AuditLog::create([
                'user_id' => $actorId,
                'action' => 'DUTY_ASSIGNMENT_RECORDED',
                'entity_type' => Attendance::class,
                'entity_id' => $records->first()?->id,
                'new_values' => [
                    'employee_id' => $employee->id,
                    'dates' => collect($datesToProcess)->map->toDateString()->values()->all(),
                    'duty_letter_number' => $cleanLetterNumber,
                    'duty_letter_path' => $cleanPath,
                    'has_proof' => $cleanPath !== null,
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
