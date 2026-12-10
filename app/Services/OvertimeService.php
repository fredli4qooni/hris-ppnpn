<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\MonthlyPeriodClosing;
use App\Models\OvertimeMasterOrder;
use App\Models\OvertimeRequest;
use App\Models\OvertimeRequestItem;
use App\Models\OvertimeSetting;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OvertimeService
{
    public const MAX_WORKDAY_POTENTIAL_HOURS = 2;

    public const MAX_HOLIDAY_POTENTIAL_HOURS = 4;

    public function __construct(
        protected AttendanceCalculationService $attendanceCalculationService,
        protected InAppNotificationService $notificationService,
        protected IndonesianHolidayCalendarService $calendarService
    ) {}

    /**
     * Calculate duration in minutes and decimal hours between HH:MM start and end times.
     *
     * @return array{duration_minutes: int, duration_hours: float}
     *
     * @throws ValidationException
     */
    public function calculateTimeDuration(string $startTime, string $endTime): array
    {
        if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($startTime), $startMatch)) {
            throw ValidationException::withMessages([
                'start_time' => 'Format jam mulai lembur harus HH:MM (contoh: 17:30).',
            ]);
        }

        if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($endTime), $endMatch)) {
            throw ValidationException::withMessages([
                'end_time' => 'Format jam selesai lembur harus HH:MM (contoh: 19:30).',
            ]);
        }

        $startMinutes = ((int) $startMatch[1] * 60) + (int) $startMatch[2];
        $endMinutes = ((int) $endMatch[1] * 60) + (int) $endMatch[2];

        if ($endMinutes <= $startMinutes) {
            throw ValidationException::withMessages([
                'end_time' => 'Jam selesai lembur harus lebih akhir dari jam mulai lembur.',
            ]);
        }

        $durationMinutes = $endMinutes - $startMinutes;

        if ($durationMinutes < 60) {
            throw ValidationException::withMessages([
                'end_time' => 'Durasi lembur minimal 1 jam penuh (kelipatan 1 jam).',
            ]);
        }

        // Lembur dihitung kelipatan 1 jam penuh (kelebihan menit tidak dihitung)
        $wholeHours = intdiv($durationMinutes, 60);

        return [
            'duration_minutes' => $wholeHours * 60,
            'duration_hours' => (float) $wholeHours,
        ];
    }

    /**
     * Resolve whether a date range is workday, holiday, or mixed.
     */
    public function resolveDayType(CarbonInterface $startDate, CarbonInterface $endDate): string
    {
        $hasWorkday = false;
        $hasHoliday = false;
        $cursor = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->startOfDay();

        while ($cursor->lte($end)) {
            if (Holiday::isNonWorkingDay($cursor)) {
                $hasHoliday = true;
            } else {
                $hasWorkday = true;
            }
            $cursor->addDay();
        }

        if ($hasWorkday && $hasHoliday) {
            return OvertimeRequest::DAY_TYPE_MIXED;
        }

        return $hasHoliday ? OvertimeRequest::DAY_TYPE_HOLIDAY : OvertimeRequest::DAY_TYPE_WORKDAY;
    }

    /**
     * Create a new overtime request (SPTPL / WITH_LETTER or WITHOUT_LETTER).
     *
     * @param  array{
     *     request_type?: string,
     *     start_date: string,
     *     end_date?: ?string,
     *     letter_date?: ?string,
     *     signer_name?: ?string,
     *     signer_title?: ?string,
     *     signer_nip?: ?string,
     *     attachment_pdf_path?: ?string,
     *     imported_pdf_summary?: ?array<string, mixed>,
     *     replaces_overtime_request_id?: ?int,
     *     items: list<array{employee_id: int, start_time: string, end_time: string, description: string}>
     * }  $data
     *
     * @throws ValidationException
     */
    public function createRequest(User $proposer, array $data): OvertimeRequest
    {
        $settings = OvertimeSetting::current();
        $requestType = $data['request_type'] ?? OvertimeRequest::TYPE_WITH_LETTER;

        $startDate = Carbon::parse($data['start_date'], 'Asia/Jakarta')->startOfDay();
        $endDate = Carbon::parse(! empty($data['end_date']) ? $data['end_date'] : $data['start_date'], 'Asia/Jakarta')->startOfDay();
        $letterDate = Carbon::parse($data['letter_date'] ?? now('Asia/Jakarta')->toDateString(), 'Asia/Jakarta')->startOfDay();

        $normalizedItems = $this->validateDatesAndItems($requestType, $startDate, $endDate, $data['items'] ?? []);

        $masterOrder = OvertimeMasterOrder::query()
            ->where('period_year', $startDate->year)
            ->where('period_month', $startDate->month)
            ->first();

        return DB::transaction(function () use ($proposer, $settings, $requestType, $startDate, $endDate, $letterDate, $normalizedItems, $masterOrder, $data): OvertimeRequest {
            $draftPrefix = $requestType === OvertimeRequest::TYPE_WITH_LETTER ? 'DRF-SPTPL' : 'DRF-LMBR';
            $draftCode = sprintf('%s-%s-%s', $draftPrefix, now('Asia/Jakarta')->format('YmdHis'), strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)));

            $request = OvertimeRequest::create([
                'request_type' => $requestType,
                'overtime_master_order_id' => $masterOrder?->id,
                'letter_year' => $startDate->year,
                'draft_code' => $draftCode,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'letter_date' => $letterDate->toDateString(),
                'day_type' => $this->resolveDayType($startDate, $endDate),
                'signer_name' => ! empty($data['signer_name']) ? $data['signer_name'] : $settings->signer_name,
                'signer_title' => ! empty($data['signer_title']) ? $data['signer_title'] : $settings->signer_title,
                'signer_nip' => $data['signer_nip'] ?? $settings->signer_nip,
                'attachment_pdf_path' => $data['attachment_pdf_path'] ?? null,
                'imported_pdf_summary' => $data['imported_pdf_summary'] ?? null,
                'status' => OvertimeRequest::STATUS_DRAFT,
                'proposer_id' => $proposer->id,
                'replaces_overtime_request_id' => $data['replaces_overtime_request_id'] ?? null,
            ]);

            foreach ($normalizedItems as $item) {
                $request->items()->create($item);
            }

            $this->logAudit($proposer, 'OVERTIME_REQUEST_CREATED', $request, null, [
                'request_type' => $requestType,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'items_count' => count($normalizedItems),
            ]);

            return $request->load('items.employee');
        });
    }

    /**
     * Create an official SPTPL (WITH_LETTER) directly from a verified employee Attendance record
     * (e.g., when an employee worked initiative overtime without a prior schedule/letter).
     *
     * @return array{request: OvertimeRequest, spkl_warning: ?string}
     *
     * @throws AuthorizationException|ValidationException
     */
    public function createSptplFromAttendance(
        User $proposer,
        Attendance $attendance,
        string $startTime,
        string $endTime,
        string $description,
        bool $submitImmediately = true,
        ?string $attachmentPdfPath = null,
        bool $approveImmediately = false
    ): array {
        if (! $proposer->hasRole('admin') && ! $proposer->hasRole('supervisor') && ! $proposer->hasRole('atasan')) {
            throw new AuthorizationException('Hanya Supervisor, Admin, atau Atasan yang berwenang menerbitkan SPTPL dari bukti presensi.');
        }

        if (! $attendance->date || ! $attendance->check_in_at) {
            throw ValidationException::withMessages([
                'attendance_id' => 'Data presensi masuk pegawai pada tanggal tersebut tidak valid.',
            ]);
        }

        $settings = OvertimeSetting::current();
        $attDate = Carbon::parse($attendance->date, 'Asia/Jakarta')->startOfDay();
        $letterDate = Carbon::now('Asia/Jakarta')->startOfDay();

        // Allow converting an existing single-employee WITHOUT_LETTER entry on the same date into an official SPTPL
        $supersededWithoutLetter = OvertimeRequest::query()
            ->with('items')
            ->where('request_type', OvertimeRequest::TYPE_WITHOUT_LETTER)
            ->whereIn('status', [
                OvertimeRequest::STATUS_DRAFT,
                OvertimeRequest::STATUS_SUBMITTED,
                OvertimeRequest::STATUS_RETURNED,
                OvertimeRequest::STATUS_APPROVED,
            ])
            ->whereDate('start_date', $attDate->toDateString())
            ->whereDate('end_date', $attDate->toDateString())
            ->whereHas('items', fn ($q) => $q->where('employee_id', $attendance->employee_id))
            ->get()
            ->first(fn (OvertimeRequest $req): bool => $req->items->count() === 1);

        $normalizedItems = $this->validateDatesAndItems(
            OvertimeRequest::TYPE_WITH_LETTER,
            $attDate,
            $attDate,
            [
                [
                    'employee_id' => $attendance->employee_id,
                    'start_time' => trim($startTime),
                    'end_time' => trim($endTime),
                    'description' => trim($description),
                ],
            ],
            $supersededWithoutLetter?->id,
            true
        );

        $masterOrder = OvertimeMasterOrder::query()
            ->where('period_year', $attDate->year)
            ->where('period_month', $attDate->month)
            ->first();

        $request = DB::transaction(function () use (
            $proposer,
            $settings,
            $attendance,
            $attDate,
            $letterDate,
            $normalizedItems,
            $masterOrder,
            $attachmentPdfPath,
            $supersededWithoutLetter
        ): OvertimeRequest {
            $draftCode = sprintf('DRF-SPTPL-%s-%s', now('Asia/Jakarta')->format('YmdHis'), strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)));

            $summary = [
                'source' => 'attendance_conversion',
                'attendance_id' => $attendance->id,
                'attendance_date' => $attDate->toDateString(),
                'check_in' => $attendance->check_in_at?->timezone('Asia/Jakarta')->format('H:i'),
                'check_out' => $attendance->check_out_at?->timezone('Asia/Jakarta')->format('H:i'),
            ];

            if ($attachmentPdfPath) {
                $summary['has_uploaded_letter'] = true;
            }

            $created = OvertimeRequest::create([
                'request_type' => OvertimeRequest::TYPE_WITH_LETTER,
                'overtime_master_order_id' => $masterOrder?->id,
                'letter_year' => $attDate->year,
                'draft_code' => $draftCode,
                'start_date' => $attDate->toDateString(),
                'end_date' => $attDate->toDateString(),
                'letter_date' => $letterDate->toDateString(),
                'day_type' => $this->resolveDayType($attDate, $attDate),
                'signer_name' => $settings->signer_name,
                'signer_title' => $settings->signer_title,
                'signer_nip' => $settings->signer_nip,
                'attachment_pdf_path' => $attachmentPdfPath,
                'imported_pdf_summary' => $summary,
                'replaces_overtime_request_id' => $supersededWithoutLetter?->id,
                'status' => OvertimeRequest::STATUS_DRAFT,
                'proposer_id' => $proposer->id,
            ]);

            foreach ($normalizedItems as $item) {
                $created->items()->create($item);
            }

            if ($supersededWithoutLetter) {
                $supersededWithoutLetter->update([
                    'status' => OvertimeRequest::STATUS_CANCELLED,
                    'cancelled_at' => Carbon::now('Asia/Jakarta'),
                    'cancellation_reason' => "Ditingkatkan menjadi SPTPL resmi ({$created->getDisplayCode()}) oleh {$proposer->name}.",
                ]);
            }

            $this->logAudit($proposer, 'OVERTIME_SPTPL_CREATED_FROM_ATTENDANCE', $created, null, [
                'attendance_id' => $attendance->id,
                'employee_id' => $attendance->employee_id,
                'date' => $attDate->toDateString(),
                'start_time' => $normalizedItems[0]['start_time'],
                'end_time' => $normalizedItems[0]['end_time'],
                'attachment_pdf_path' => $attachmentPdfPath,
                'replaces_overtime_request_id' => $supersededWithoutLetter?->id,
            ]);

            return $created->load('items.employee');
        });

        if ($approveImmediately && ($proposer->hasRole('admin') || $proposer->hasRole('atasan'))) {
            $submitted = $this->submit($request, $proposer);

            return $this->approve(
                $submitted['request'],
                $proposer,
                'Diterbitkan & disetujui langsung oleh Admin dari daftar potensi lembur.'
            );
        }

        if ($submitImmediately) {
            return $this->submit($request, $proposer);
        }

        return [
            'request' => $request,
            'spkl_warning' => $this->checkSpklReminder($request),
        ];
    }

    /**
     * Create multiple official SPTPLs (one per selected verified Attendance record) using
     * whole-hour (kelipatan 1 jam) overtime detection rules.
     *
     * @param  list<int>  $attendanceIds
     * @return array{
     *     created_count: int,
     *     requests: list<OvertimeRequest>,
     *     skipped_messages: list<string>
     * }
     *
     * @throws AuthorizationException|ValidationException
     */
    public function createBatchSptplFromAttendances(
        User $proposer,
        array $attendanceIds,
        string $description,
        bool $submitImmediately = true,
        ?string $attachmentPdfPath = null,
        bool $approveImmediately = false
    ): array {
        if (! $proposer->hasRole('admin') && ! $proposer->hasRole('supervisor') && ! $proposer->hasRole('atasan')) {
            throw new AuthorizationException('Hanya Supervisor, Admin, atau Atasan yang berwenang menerbitkan SPTPL dari bukti presensi.');
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $attendanceIds), fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            throw ValidationException::withMessages([
                'attendance_ids' => 'Pilih minimal satu pegawai berpotensi lembur.',
            ]);
        }

        $cleanDesc = trim($description);
        if (mb_strlen($cleanDesc) < 5) {
            throw ValidationException::withMessages([
                'description' => 'Uraian kegiatan lembur minimal 5 karakter.',
            ]);
        }

        $attendances = Attendance::with(['employee', 'position'])
            ->whereIn('id', $cleanIds)
            ->orderBy('date', 'asc')
            ->orderBy('employee_id', 'asc')
            ->get();

        if ($attendances->isEmpty()) {
            throw ValidationException::withMessages([
                'attendance_ids' => 'Data presensi yang dipilih tidak ditemukan.',
            ]);
        }

        $createdRequests = [];
        $skippedMessages = [];

        foreach ($attendances as $att) {
            $window = $this->resolveWholeHourOvertimeWindowForAttendance($att);
            if ($window === null) {
                $empName = $att->employee?->full_name ?? 'Pegawai';
                $skippedMessages[] = "{$empName}: durasi lembur belum memenuhi kelipatan 1 jam penuh.";

                continue;
            }

            try {
                $res = $this->createSptplFromAttendance(
                    $proposer,
                    $att,
                    $window['start_time'],
                    $window['end_time'],
                    $cleanDesc,
                    $submitImmediately,
                    $attachmentPdfPath,
                    $approveImmediately
                );
                $createdRequests[] = $res['request'];
            } catch (ValidationException $e) {
                $firstMsg = collect($e->errors())->flatten()->first() ?? 'Tidak memenuhi syarat pengajuan SPTPL.';
                $empName = $att->employee?->full_name ?? 'Pegawai';
                $skippedMessages[] = "{$empName}: {$firstMsg}";
            }
        }

        if ($createdRequests === []) {
            throw ValidationException::withMessages([
                'attendance_ids' => $skippedMessages[0] ?? 'Tidak ada SPTPL yang dapat dibuat dari pilihan tersebut.',
            ]);
        }

        return [
            'created_count' => count($createdRequests),
            'requests' => $createdRequests,
            'skipped_messages' => $skippedMessages,
        ];
    }

    /**
     * Resolve whole-hour start/end window from a verified Attendance record.
     *
     * @return array{start_time: string, end_time: string, whole_hours: int}|null
     */
    private function resolveWholeHourOvertimeWindowForAttendance(Attendance $attendance): ?array
    {
        if (! $attendance->date || ! $attendance->check_in_at || ! $attendance->check_out_at) {
            return null;
        }

        $attDate = Carbon::parse($attendance->date, 'Asia/Jakarta')->startOfDay();
        $checkInWib = $attendance->check_in_at->timezone('Asia/Jakarta');
        $checkOutWib = $attendance->check_out_at->timezone('Asia/Jakarta');
        $isHoliday = Holiday::isNonWorkingDay($attDate);

        if ($isHoliday) {
            $workedMinutes = (int) $checkInWib->diffInMinutes($checkOutWib, false);
            $wholeHours = min(self::MAX_HOLIDAY_POTENTIAL_HOURS, intdiv(max(0, $workedMinutes), 60));
            if ($wholeHours < 1) {
                return null;
            }
            $startTime = $checkInWib->format('H:i');
        } else {
            if (! $attendance->position) {
                return null;
            }
            $scheduleEnd = $this->attendanceCalculationService->getScheduledEndTime($attendance);
            $excessMinutes = (int) $scheduleEnd->diffInMinutes($checkOutWib, false);
            $wholeHours = min(self::MAX_WORKDAY_POTENTIAL_HOURS, intdiv(max(0, $excessMinutes), 60));
            if ($wholeHours < 1) {
                return null;
            }
            $startTime = $scheduleEnd->format('H:i');
        }

        $startCarbon = Carbon::parse($attDate->toDateString().' '.$startTime.':00', 'Asia/Jakarta');
        $endCarbon = $startCarbon->copy()->addHours($wholeHours);

        if (! $endCarbon->isSameDay($startCarbon)) {
            $maxHours = intdiv((int) $startCarbon->diffInMinutes($attDate->copy()->endOfDay(), false), 60);
            if ($maxHours < 1) {
                return null;
            }
            $wholeHours = min($wholeHours, $maxHours);
            $endCarbon = $startCarbon->copy()->addHours($wholeHours);
        }

        return [
            'start_time' => $startTime,
            'end_time' => $endCarbon->format('H:i'),
            'whole_hours' => $wholeHours,
        ];
    }

    /**
     * Update an editable overtime request (DRAFT or RETURNED).
     *
     * @param  array{
     *     start_date: string,
     *     end_date?: ?string,
     *     letter_date?: ?string,
     *     signer_name?: ?string,
     *     signer_title?: ?string,
     *     signer_nip?: ?string,
     *     attachment_pdf_path?: ?string,
     *     imported_pdf_summary?: ?array<string, mixed>,
     *     items: list<array{employee_id: int, start_time: string, end_time: string, description: string}>
     * }  $data
     *
     * @throws ValidationException
     */
    public function updateRequest(OvertimeRequest $request, User $actor, array $data): OvertimeRequest
    {
        if (! $request->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Surat atau pengajuan dengan status ini tidak dapat diubah.',
            ]);
        }

        $startDate = Carbon::parse($data['start_date'], 'Asia/Jakarta')->startOfDay();
        $endDate = Carbon::parse(! empty($data['end_date']) ? $data['end_date'] : $data['start_date'], 'Asia/Jakarta')->startOfDay();
        $letterDate = Carbon::parse($data['letter_date'] ?? $request->letter_date?->toDateString() ?? now('Asia/Jakarta')->toDateString(), 'Asia/Jakarta')->startOfDay();

        $normalizedItems = $this->validateDatesAndItems(
            $request->request_type,
            $startDate,
            $endDate,
            $data['items'] ?? [],
            $request->id,
            $this->isVerifiedAttendanceConversion($request, $actor)
        );

        $masterOrder = OvertimeMasterOrder::query()
            ->where('period_year', $startDate->year)
            ->where('period_month', $startDate->month)
            ->first();

        return DB::transaction(function () use ($request, $actor, $startDate, $endDate, $letterDate, $normalizedItems, $masterOrder, $data): OvertimeRequest {
            $oldValues = [
                'start_date' => $request->start_date?->toDateString(),
                'end_date' => $request->end_date?->toDateString(),
                'items_count' => $request->items()->count(),
            ];

            $request->update([
                'overtime_master_order_id' => $masterOrder?->id,
                'letter_year' => $startDate->year,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'letter_date' => $letterDate->toDateString(),
                'day_type' => $this->resolveDayType($startDate, $endDate),
                'signer_name' => $data['signer_name'] ?? $request->signer_name,
                'signer_title' => $data['signer_title'] ?? $request->signer_title,
                'signer_nip' => $data['signer_nip'] ?? $request->signer_nip,
                'attachment_pdf_path' => $data['attachment_pdf_path'] ?? $request->attachment_pdf_path,
                'imported_pdf_summary' => $data['imported_pdf_summary'] ?? $request->imported_pdf_summary,
            ]);

            $request->items()->delete();
            foreach ($normalizedItems as $item) {
                $request->items()->create($item);
            }

            $this->logAudit($actor, 'OVERTIME_REQUEST_UPDATED', $request, $oldValues, [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'items_count' => count($normalizedItems),
            ]);

            return $request->refresh()->load('items.employee');
        });
    }

    /**
     * Submit a DRAFT or RETURNED overtime request for approval.
     * Returns non-blocking SPKL reminder if monthly SPKL is not yet issued.
     *
     * @return array{request: OvertimeRequest, spkl_warning: ?string}
     *
     * @throws ValidationException
     */
    public function submit(OvertimeRequest $request, User $actor): array
    {
        if (! $request->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan lembur ini tidak dalam status draf atau dikembalikan.',
            ]);
        }

        $itemsPayload = $request->items->map(fn (OvertimeRequestItem $item): array => [
            'employee_id' => $item->employee_id,
            'start_time' => $item->start_time,
            'end_time' => $item->end_time,
            'description' => $item->description,
        ])->all();

        $this->validateDatesAndItems(
            $request->request_type,
            Carbon::parse($request->start_date, 'Asia/Jakarta'),
            Carbon::parse($request->end_date, 'Asia/Jakarta'),
            $itemsPayload,
            $request->id,
            $this->isVerifiedAttendanceConversion($request, $actor)
        );

        $oldStatus = $request->status;
        $request->update([
            'status' => OvertimeRequest::STATUS_SUBMITTED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $spklWarning = $this->checkSpklReminder($request);

        $this->logAudit($actor, 'OVERTIME_REQUEST_SUBMITTED', $request, ['status' => $oldStatus], [
            'status' => OvertimeRequest::STATUS_SUBMITTED,
            'spkl_warning' => $spklWarning,
        ]);

        $this->notificationService->notifyOvertimeStatusChanged($request, 'SUBMITTED', $spklWarning);

        return [
            'request' => $request->refresh()->load('items.employee'),
            'spkl_warning' => $spklWarning,
        ];
    }

    /**
     * Approve an overtime request and lock official SPTPL number for WITH_LETTER.
     * Does NOT block when monthly SPKL is missing; attaches reminder notice instead.
     *
     * @return array{request: OvertimeRequest, spkl_warning: ?string}
     *
     * @throws AuthorizationException|ValidationException
     */
    public function approve(
        OvertimeRequest $request,
        User $approver,
        ?string $notes = null,
        ?string $signedPdfPath = null
    ): array {
        if (! $approver->hasRole('atasan') && ! $approver->hasRole('admin')) {
            throw new AuthorizationException('Hanya Pejabat Penyetuju (Atasan) atau Admin yang berwenang menyetujui lembur.');
        }

        if ($request->status !== OvertimeRequest::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan berstatus Diajukan yang dapat disetujui.',
            ]);
        }

        $spklWarning = $this->checkSpklReminder($request);
        $settings = OvertimeSetting::current();

        $approvedRequest = DB::transaction(function () use ($request, $approver, $notes, $signedPdfPath, $settings): OvertimeRequest {
            $oldStatus = $request->status;
            $year = (int) ($request->letter_year ?: $request->start_date->year);

            $sequenceNumber = $request->sequence_number;
            $letterNumber = $request->letter_number;

            if ($request->request_type === OvertimeRequest::TYPE_WITH_LETTER && $letterNumber === null) {
                $maxSeq = (int) (OvertimeRequest::query()
                    ->where('request_type', OvertimeRequest::TYPE_WITH_LETTER)
                    ->where('letter_year', $year)
                    ->whereNotNull('sequence_number')
                    ->max('sequence_number') ?? 0);

                $sequenceNumber = max($maxSeq + 1, (int) $settings->sptpl_sequence_start);
                $letterNumber = sprintf('SPTPL-%d/%s/%d', $sequenceNumber, trim($settings->unit_code), $year);
            }

            $masterOrder = OvertimeMasterOrder::query()
                ->where('period_year', $request->start_date->year)
                ->where('period_month', $request->start_date->month)
                ->first();

            $request->update([
                'status' => OvertimeRequest::STATUS_APPROVED,
                'sequence_number' => $sequenceNumber,
                'letter_number' => $letterNumber,
                'overtime_master_order_id' => $masterOrder?->id ?? $request->overtime_master_order_id,
                'approver_id' => $approver->id,
                'approved_at' => Carbon::now('Asia/Jakarta'),
                'approver_notes' => $notes,
                'signed_pdf_path' => $signedPdfPath ?: $request->signed_pdf_path,
            ]);

            $this->logAudit($approver, 'OVERTIME_REQUEST_APPROVED', $request, ['status' => $oldStatus], [
                'status' => OvertimeRequest::STATUS_APPROVED,
                'letter_number' => $letterNumber,
                'notes' => $notes,
            ]);

            return $request->refresh()->load('items.employee');
        });

        $this->notificationService->notifyOvertimeStatusChanged($approvedRequest, 'APPROVED', $spklWarning);

        return [
            'request' => $approvedRequest,
            'spkl_warning' => $spklWarning,
        ];
    }

    /**
     * Return a submitted request to proposer with revision notes.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function returnForRevision(OvertimeRequest $request, User $approver, string $notes): OvertimeRequest
    {
        if (! $approver->hasRole('atasan') && ! $approver->hasRole('admin')) {
            throw new AuthorizationException('Anda tidak berwenang mengembalikan pengajuan lembur.');
        }

        if ($request->status !== OvertimeRequest::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan berstatus Diajukan yang dapat dikembalikan.',
            ]);
        }

        $oldStatus = $request->status;
        $request->update([
            'status' => OvertimeRequest::STATUS_RETURNED,
            'approver_id' => $approver->id,
            'returned_at' => Carbon::now('Asia/Jakarta'),
            'approver_notes' => trim($notes),
        ]);

        $this->logAudit($approver, 'OVERTIME_REQUEST_RETURNED', $request, ['status' => $oldStatus], [
            'status' => OvertimeRequest::STATUS_RETURNED,
            'notes' => $notes,
        ]);

        $this->notificationService->notifyOvertimeStatusChanged($request, 'RETURNED');

        return $request->refresh()->load('items.employee');
    }

    /**
     * Reject a submitted request with reason.
     *
     * @throws AuthorizationException|ValidationException
     */
    public function reject(OvertimeRequest $request, User $approver, string $reason): OvertimeRequest
    {
        if (! $approver->hasRole('atasan') && ! $approver->hasRole('admin')) {
            throw new AuthorizationException('Anda tidak berwenang menolak pengajuan lembur.');
        }

        if ($request->status !== OvertimeRequest::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan berstatus Diajukan yang dapat ditolak.',
            ]);
        }

        $oldStatus = $request->status;
        $request->update([
            'status' => OvertimeRequest::STATUS_REJECTED,
            'approver_id' => $approver->id,
            'rejected_at' => Carbon::now('Asia/Jakarta'),
            'approver_notes' => trim($reason),
        ]);

        $this->logAudit($approver, 'OVERTIME_REQUEST_REJECTED', $request, ['status' => $oldStatus], [
            'status' => OvertimeRequest::STATUS_REJECTED,
            'reason' => $reason,
        ]);

        $this->notificationService->notifyOvertimeStatusChanged($request, 'REJECTED');

        return $request->refresh()->load('items.employee');
    }

    /**
     * Cancel an approved/draft/submitted overtime request with mandatory reason.
     * Preserves letter_number so sequences are never reused.
     *
     * @throws ValidationException
     */
    public function cancel(OvertimeRequest $request, User $actor, string $reason): OvertimeRequest
    {
        if (in_array($request->status, [OvertimeRequest::STATUS_CANCELLED, OvertimeRequest::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan sudah berstatus batal atau ditolak.',
            ]);
        }

        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5) {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'Alasan pembatalan wajib diisi minimal 5 karakter.',
            ]);
        }

        $oldStatus = $request->status;
        $request->update([
            'status' => OvertimeRequest::STATUS_CANCELLED,
            'cancelled_at' => Carbon::now('Asia/Jakarta'),
            'cancellation_reason' => $cleanReason,
        ]);

        $this->logAudit($actor, 'OVERTIME_REQUEST_CANCELLED', $request, ['status' => $oldStatus], [
            'status' => OvertimeRequest::STATUS_CANCELLED,
            'cancellation_reason' => $cleanReason,
        ]);

        $this->notificationService->notifyOvertimeStatusChanged($request, 'CANCELLED');

        return $request->refresh()->load('items.employee');
    }

    /**
     * Create or fetch monthly umbrella SPKL draft (early-month order).
     */
    public function getOrCreateMonthlyMasterOrder(int $year, int $month, User $creator): OvertimeMasterOrder
    {
        $existing = OvertimeMasterOrder::query()
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->first();

        if ($existing) {
            return $existing;
        }

        $settings = OvertimeSetting::current();
        $maxSeq = (int) (OvertimeMasterOrder::query()
            ->where('period_year', $year)
            ->max('sequence_number') ?? 0);

        $sequenceNumber = max($maxSeq + 1, (int) $settings->spkl_sequence_start);
        $letterNumber = sprintf('SPKL-%d/%s/%d', $sequenceNumber, trim($settings->unit_code), $year);

        $monthName = MonthlyPeriodClosing::MONTH_NAMES[$month] ?? (string) $month;
        $periodLabel = strtolower("{$monthName} tahun {$year}");
        $templateBody = strtr(
            $settings->spkl_template_body ?: OvertimeSetting::defaultSpklTemplate(),
            [
                '{period_label}' => $periodLabel,
                '{satker_name}' => $settings->satker_name,
                '{year}' => (string) $year,
            ]
        );

        $order = OvertimeMasterOrder::create([
            'period_year' => $year,
            'period_month' => $month,
            'sequence_number' => $sequenceNumber,
            'letter_number' => $letterNumber,
            'letter_date' => Carbon::createFromDate($year, $month, 1, 'Asia/Jakarta')->toDateString(),
            'signer_name' => $settings->signer_name,
            'signer_title' => $settings->signer_title,
            'signer_nip' => $settings->signer_nip,
            'template_body' => $templateBody,
            'status' => OvertimeMasterOrder::STATUS_DRAFT,
            'created_by' => $creator->id,
        ]);

        // Link existing month SPTPLs cleanly to this SPKL
        OvertimeRequest::query()
            ->whereYear('start_date', $year)
            ->whereMonth('start_date', $month)
            ->whereNull('overtime_master_order_id')
            ->update(['overtime_master_order_id' => $order->id]);

        $this->logAudit($creator, 'SPKL_DRAFT_CREATED', $order, null, [
            'letter_number' => $letterNumber,
            'period' => "{$year}-{$month}",
        ]);

        return $order;
    }

    /**
     * Issue / sign a monthly SPKL order.
     *
     * @throws AuthorizationException
     */
    public function issueMasterOrder(OvertimeMasterOrder $order, User $approver, ?string $signedPdfPath = null): OvertimeMasterOrder
    {
        if (! $approver->hasRole('atasan') && ! $approver->hasRole('admin')) {
            throw new AuthorizationException('Hanya Atasan atau Admin yang dapat mengesahkan SPKL bulanan.');
        }

        $oldStatus = $order->status;
        $order->update([
            'status' => OvertimeMasterOrder::STATUS_ISSUED,
            'approved_by' => $approver->id,
            'approved_at' => Carbon::now('Asia/Jakarta'),
            'signed_pdf_path' => $signedPdfPath ?: $order->signed_pdf_path,
        ]);

        OvertimeRequest::query()
            ->whereYear('start_date', $order->period_year)
            ->whereMonth('start_date', $order->period_month)
            ->whereNull('overtime_master_order_id')
            ->update(['overtime_master_order_id' => $order->id]);

        $this->logAudit($approver, 'SPKL_ISSUED', $order, ['status' => $oldStatus], [
            'status' => OvertimeMasterOrder::STATUS_ISSUED,
            'letter_number' => $order->letter_number,
        ]);

        return $order->refresh();
    }

    /**
     * Check whether SPKL for the request month is missing or not yet issued (non-blocking reminder).
     */
    public function checkSpklReminder(OvertimeRequest $request): ?string
    {
        if ($request->request_type !== OvertimeRequest::TYPE_WITH_LETTER || ! $request->start_date) {
            return null;
        }

        $year = (int) $request->start_date->year;
        $month = (int) $request->start_date->month;
        $monthName = MonthlyPeriodClosing::MONTH_NAMES[$month] ?? (string) $month;

        $masterOrder = OvertimeMasterOrder::query()
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->first();

        if (! $masterOrder) {
            return "SPKL induk bulan {$monthName} {$year} belum dibuat.";
        }

        if (! $masterOrder->isIssued()) {
            return "SPKL induk {$masterOrder->letter_number} belum berstatus Terbit (saat ini: {$masterOrder->getStatusLabel()}).";
        }

        return null;
    }

    /**
     * Compute monthly overtime recapitulation per employee strictly in time/hours (no Rupiah/tariff).
     *
     * @return array{
     *     year: int,
     *     month: int,
     *     month_name: string,
     *     days_in_month: int,
     *     holidays: array<int, string>,
     *     master_order: ?OvertimeMasterOrder,
     *     items: array<int, array{
     *         employee_id: int,
     *         employee_code: string,
     *         name: string,
     *         position_name: string,
     *         hours_with_letter: float,
     *         hours_without_letter: float,
     *         total_hours: float,
     *         workday_hours: float,
     *         holiday_hours: float,
     *         overtime_days_count: int,
     *         has_overtime_letter: bool,
     *         letter_numbers: list<string>,
     *         overtime_status_label: string,
     *         days: array<int, array{
     *             hours_with_letter: float,
     *             hours_without_letter: float,
     *             total_hours: float,
     *             status: string,
     *             letters: list<string>,
     *             descriptions: list<string>,
     *             attendance_check_in: ?string,
     *             attendance_check_out: ?string
     *         }>
     *     }>,
     *     totals: array{
     *         total_employees_with_overtime: int,
     *         total_employees_with_letter: int,
     *         total_hours_with_letter: float,
     *         total_hours_without_letter: float,
     *         total_hours: float
     *     }
     * }
     */
    public function getMonthlyOvertimeRecap(
        int $year,
        int $month,
        ?int $employeeId = null,
        ?Collection $preloadedEmployees = null,
        ?Collection $preloadedAttendances = null,
        bool $includeMasterAndHolidays = true
    ): array {
        $startOfMonth = Carbon::createFromDate($year, $month, 1, 'Asia/Jakarta')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;
        $monthName = MonthlyPeriodClosing::MONTH_NAMES[$month] ?? (string) $month;

        $holidayEntries = $includeMasterAndHolidays
            ? $this->calendarService->getMonthHolidayEntries($year, $month)
            : [];
        $calendar = $this->calendarService->buildMonthCalendar($year, $month, $holidayEntries);
        $calendarDays = $calendar['days'];

        $holidaysMap = [];
        foreach ($calendarDays as $d => $meta) {
            if ($meta['is_holiday']) {
                $holidaysMap[$d] = $meta['day_label'];
            }
            $calendarDays[$d]['overtime_entries'] = [];
            $calendarDays[$d]['overtime_employee_count'] = 0;
            $calendarDays[$d]['attendance_entries'] = [];
            $calendarDays[$d]['attendance_employee_count'] = 0;
            $calendarDays[$d]['hours_with_letter'] = 0.0;
            $calendarDays[$d]['hours_without_letter'] = 0.0;
            $calendarDays[$d]['total_hours'] = 0.0;
        }

        if ($preloadedEmployees !== null) {
            /** @var Collection<int, Employee> $employees */
            $employees = $preloadedEmployees;
        } else {
            $employeesQuery = Employee::with('position')
                ->where('is_active', true)
                ->orderBy('id', 'asc');
            if ($employeeId !== null) {
                $employeesQuery->where('id', $employeeId);
            }
            /** @var Collection<int, Employee> $employees */
            $employees = $employeesQuery->get();
        }

        $requestsQuery = OvertimeRequest::with('items')
            ->whereDate('start_date', '<=', $endOfMonth->toDateString())
            ->whereDate('end_date', '>=', $startOfMonth->toDateString());

        if ($includeMasterAndHolidays) {
            $requestsQuery->whereIn('status', [
                OvertimeRequest::STATUS_DRAFT,
                OvertimeRequest::STATUS_SUBMITTED,
                OvertimeRequest::STATUS_RETURNED,
                OvertimeRequest::STATUS_APPROVED,
            ]);
        } else {
            $requestsQuery->where('status', OvertimeRequest::STATUS_APPROVED);
        }

        $activeRequests = $requestsQuery->get();

        if ($preloadedAttendances !== null) {
            $attendancesByEmployee = $preloadedAttendances;
        } else {
            $attendancesByEmployee = Attendance::with('position')
                ->whereIn('employee_id', $employees->pluck('id')->all())
                ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
                ->get()
                ->groupBy('employee_id');
        }

        /** @var FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');
        $resolvePhotoUrl = static function (?string $path) use ($publicDisk): ?string {
            if (! $path) {
                return null;
            }

            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            return $publicDisk->url($path);
        };

        $items = [];
        $attendanceRecapRows = [];
        $potentialOvertimeRows = [];
        $totalEmployeesWithOvertime = 0;
        $totalEmployeesWithLetter = 0;
        $grandHoursWithLetter = 0.0;
        $grandHoursWithoutLetter = 0.0;
        $grandMealEligibleDays = 0;

        foreach ($employees as $emp) {
            $empPhotoUrl = $resolvePhotoUrl($emp->photo_path);
            $days = [];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $days[$d] = [
                    'hours_with_letter' => 0.0,
                    'hours_without_letter' => 0.0,
                    'total_hours' => 0.0,
                    'potential_overtime_hours' => 0,
                    'is_potential_overtime' => false,
                    'status' => 'NONE',
                    'is_admin_performance_letter' => false,
                    'letters' => [],
                    'descriptions' => [],
                    'approved_sptpl_id' => null,
                    'pending_request' => null,
                    'has_attendance' => false,
                    'attendance_id' => null,
                    'attendance_status' => null,
                    'attendance_state' => null,
                    'attendance_late_minutes' => 0,
                    'attendance_is_fallback' => false,
                    'attendance_check_in' => null,
                    'attendance_check_out' => null,
                    'attendance_check_in_photo' => null,
                    'attendance_check_out_photo' => null,
                    'attendance_check_in_distance' => null,
                    'attendance_check_out_distance' => null,
                    'attendance_schedule_end' => null,
                    'attendance_notes' => null,
                    'suggested_overtime_start' => null,
                    'suggested_overtime_end' => null,
                    'user_report_description' => null,
                    'user_report_proof_url' => null,
                ];
            }

            // 1. Expand approved & pending overtime requests
            foreach ($activeRequests as $req) {
                /** @var OvertimeRequestItem|null $empItem */
                $empItem = $req->items->firstWhere('employee_id', $emp->id);
                if (! $empItem) {
                    continue;
                }

                $cursor = Carbon::parse($req->start_date, 'Asia/Jakarta')->startOfDay();
                $reqEnd = Carbon::parse($req->end_date, 'Asia/Jakarta')->startOfDay();
                if ($cursor->lt($startOfMonth)) {
                    $cursor = $startOfMonth->copy();
                }
                if ($reqEnd->gt($endOfMonth)) {
                    $reqEnd = $endOfMonth->copy();
                }

                // Kelipatan 1 jam penuh (tidak menghitung sisa menit)
                $wholeItemHours = max(0, (int) floor((float) $empItem->duration_hours));
                if ($wholeItemHours === 0 && (int) $empItem->duration_minutes >= 60) {
                    $wholeItemHours = intdiv((int) $empItem->duration_minutes, 60);
                }
                $hours = (float) $wholeItemHours;

                while ($cursor->lte($reqEnd)) {
                    $dayNum = (int) $cursor->day;
                    if ($req->status === OvertimeRequest::STATUS_APPROVED) {
                        if ($req->request_type === OvertimeRequest::TYPE_WITH_LETTER) {
                            $days[$dayNum]['hours_with_letter'] = (float) ((int) $days[$dayNum]['hours_with_letter'] + (int) $hours);
                            $days[$dayNum]['approved_sptpl_id'] = $req->id;
                            $summary = is_array($req->imported_pdf_summary) ? $req->imported_pdf_summary : [];
                            if (($summary['source'] ?? null) === 'attendance_conversion') {
                                $days[$dayNum]['is_admin_performance_letter'] = true;
                            }
                            if ($req->letter_number) {
                                $days[$dayNum]['letters'][] = $req->letter_number;
                            }
                        } else {
                            $days[$dayNum]['hours_without_letter'] = (float) ((int) $days[$dayNum]['hours_without_letter'] + (int) $hours);
                            $days[$dayNum]['user_report_description'] = $empItem->description;
                            if ($req->attachment_pdf_path) {
                                $days[$dayNum]['user_report_proof_url'] = $resolvePhotoUrl($req->attachment_pdf_path);
                            }
                        }
                        $days[$dayNum]['descriptions'][] = "{$empItem->start_time}-{$empItem->end_time}: {$empItem->description}";
                    } elseif ($days[$dayNum]['pending_request'] === null) {
                        if ($req->request_type === OvertimeRequest::TYPE_WITHOUT_LETTER) {
                            $days[$dayNum]['user_report_description'] = $empItem->description;
                            if ($req->attachment_pdf_path) {
                                $days[$dayNum]['user_report_proof_url'] = $resolvePhotoUrl($req->attachment_pdf_path);
                            }
                        }
                        $days[$dayNum]['pending_request'] = [
                            'id' => $req->id,
                            'code' => $req->getDisplayCode(),
                            'status' => $req->status,
                            'status_label' => $req->getStatusLabel(),
                            'request_type' => $req->request_type,
                        ];
                    }
                    $cursor->addDay();
                }
            }

            // 2. Attach daily attendance IN/OUT + photos and compare check-out against schedule (kelipatan 1 jam)
            /** @var Collection<int, Attendance> $empAttendances */
            $empAttendances = $attendancesByEmployee->get($emp->id, collect());
            foreach ($empAttendances as $att) {
                if (! $att->relationLoaded('position') && $emp->position) {
                    $att->setRelation('position', $emp->position);
                }

                if (! $att->date) {
                    continue;
                }

                $dayNum = (int) $att->date->day;
                if (! isset($days[$dayNum])) {
                    continue;
                }

                $days[$dayNum]['has_attendance'] = true;
                $days[$dayNum]['attendance_id'] = $att->id;
                $days[$dayNum]['attendance_status'] = $att->getStatusLabel();
                $days[$dayNum]['attendance_state'] = ($att->isLateTl() || $att->isPsw())
                    ? 'late'
                    : ($att->isTolerance() ? 'tolerance' : 'on_time');
                $days[$dayNum]['attendance_late_minutes'] = (int) $att->late_minutes;
                $days[$dayNum]['attendance_is_fallback'] = (bool) $att->is_fallback;
                $days[$dayNum]['attendance_notes'] = $att->notes;

                $checkInWib = null;
                $checkOutWib = null;

                if ($att->check_in_at) {
                    $checkInWib = $att->check_in_at->timezone('Asia/Jakarta');
                    $days[$dayNum]['attendance_check_in'] = $checkInWib->format('H:i');
                    $days[$dayNum]['attendance_check_in_photo'] = $resolvePhotoUrl($att->check_in_photo_path);
                    $days[$dayNum]['attendance_check_in_distance'] = $att->check_in_distance_meters !== null
                        ? round((float) $att->check_in_distance_meters, 1)
                        : null;
                }

                $isDayHoliday = isset($holidaysMap[$dayNum]);
                $scheduleEndLabel = $att->position && $att->position->default_end_time
                    ? substr((string) $att->position->default_end_time, 0, 5)
                    : '17:00';
                $potentialWholeHours = 0;

                if ($att->check_out_at) {
                    $checkOutWib = $att->check_out_at->timezone('Asia/Jakarta');
                    $days[$dayNum]['attendance_check_out'] = $checkOutWib->format('H:i');
                    $days[$dayNum]['attendance_check_out_photo'] = $resolvePhotoUrl($att->check_out_photo_path);
                    $days[$dayNum]['attendance_check_out_distance'] = $att->check_out_distance_meters !== null
                        ? round((float) $att->check_out_distance_meters, 1)
                        : null;

                    if ($att->check_in_at) {
                        if ($isDayHoliday) {
                            $workedMinutes = (int) $checkInWib->diffInMinutes($checkOutWib, false);
                            $potentialWholeHours = min(self::MAX_HOLIDAY_POTENTIAL_HOURS, intdiv(max(0, $workedMinutes), 60));
                        } elseif ($att->position) {
                            $scheduleEnd = $this->attendanceCalculationService->getScheduledEndTime($att);
                            $scheduleEndLabel = $scheduleEnd->format('H:i');
                            if ($checkOutWib->greaterThan($scheduleEnd)) {
                                $excessMinutes = (int) $scheduleEnd->diffInMinutes($checkOutWib, false);
                                $potentialWholeHours = min(self::MAX_WORKDAY_POTENTIAL_HOURS, intdiv(max(0, $excessMinutes), 60));
                            }
                        }

                        if ($potentialWholeHours >= 1) {
                            $days[$dayNum]['potential_overtime_hours'] = $potentialWholeHours;
                            $days[$dayNum]['is_potential_overtime'] = true;

                            if ($days[$dayNum]['hours_with_letter'] <= 0 && $days[$dayNum]['hours_without_letter'] <= 0) {
                                $days[$dayNum]['hours_without_letter'] = (float) $potentialWholeHours;
                                $days[$dayNum]['descriptions'][] = $isDayHoliday
                                    ? "Hadir di hari libur {$checkInWib->format('H:i')}-{$checkOutWib->format('H:i')} WIB ({$potentialWholeHours} Jam)"
                                    : "Absen pulang {$checkOutWib->format('H:i')} melebihi jadwal {$scheduleEndLabel} WIB ({$potentialWholeHours} Jam)";
                            }
                        }
                    }
                }

                $days[$dayNum]['attendance_schedule_end'] = $isDayHoliday ? 'Libur' : $scheduleEndLabel;

                // Suggest whole-hour overtime window for Supervisor/Admin SPTPL creation
                $defaultStart = $isDayHoliday
                    ? ($checkInWib ? $checkInWib->format('H:i') : '08:00')
                    : $scheduleEndLabel;
                $suggestedHours = max(1, $potentialWholeHours);
                $attDateString = $att->date->toDateString();
                $startCarbon = Carbon::parse("{$attDateString} {$defaultStart}:00", 'Asia/Jakarta');
                $endCarbon = $startCarbon->copy()->addHours($suggestedHours);
                if (! $endCarbon->isSameDay($startCarbon)) {
                    $maxSameDayHours = max(1, intdiv((int) $startCarbon->diffInMinutes($startCarbon->copy()->endOfDay(), false), 60));
                    $endCarbon = $startCarbon->copy()->addHours(min($suggestedHours, $maxSameDayHours));
                }
                $defaultEnd = $endCarbon->format('H:i');
                if ($defaultEnd <= $defaultStart) {
                    $defaultEnd = '23:59';
                }

                $days[$dayNum]['suggested_overtime_start'] = $defaultStart;
                $days[$dayNum]['suggested_overtime_end'] = $defaultEnd;
            }

            // Summarize employee totals
            $empWithLetter = 0.0;
            $empWithoutLetter = 0.0;
            $workdayHours = 0.0;
            $holidayHours = 0.0;
            $overtimeDaysCount = 0;
            $mealEligibleDays = 0;
            $letterSet = [];

            foreach ($days as $dayNum => &$cell) {
                $cell['letters'] = array_values(array_unique($cell['letters']));
                $cell['total_hours'] = round($cell['hours_with_letter'] + $cell['hours_without_letter'], 2);

                if ($cell['hours_with_letter'] > 0 && $cell['is_admin_performance_letter']) {
                    $cell['status'] = 'ADMIN_ISSUED';
                } elseif ($cell['hours_with_letter'] > 0 && $cell['hours_without_letter'] > 0) {
                    $cell['status'] = 'PARTIAL';
                } elseif ($cell['hours_with_letter'] > 0) {
                    $cell['status'] = 'WITH_LETTER';
                } elseif ($cell['hours_without_letter'] > 0) {
                    $cell['status'] = 'WITHOUT_LETTER';
                }

                if ($cell['total_hours'] > 0) {
                    $overtimeDaysCount++;
                    if ((int) $cell['total_hours'] >= 2) {
                        $mealEligibleDays++;
                    }
                    if (isset($holidaysMap[$dayNum])) {
                        $holidayHours = round($holidayHours + $cell['total_hours'], 2);
                    } else {
                        $workdayHours = round($workdayHours + $cell['total_hours'], 2);
                    }
                }

                $empWithLetter = round($empWithLetter + $cell['hours_with_letter'], 2);
                $empWithoutLetter = round($empWithoutLetter + $cell['hours_without_letter'], 2);
                foreach ($cell['letters'] as $ln) {
                    $letterSet[$ln] = true;
                }
            }
            unset($cell);

            $empTotal = round($empWithLetter + $empWithoutLetter, 2);
            $letterNumbers = array_keys($letterSet);
            $hasLetter = count($letterNumbers) > 0;

            if ($empTotal > 0) {
                $totalEmployeesWithOvertime++;
            }
            if ($hasLetter) {
                $totalEmployeesWithLetter++;
            }

            $grandHoursWithLetter = round($grandHoursWithLetter + $empWithLetter, 2);
            $grandHoursWithoutLetter = round($grandHoursWithoutLetter + $empWithoutLetter, 2);
            $grandMealEligibleDays += $mealEligibleDays;

            $statusLabel = match (true) {
                $hasLetter && $empWithoutLetter > 0 => 'Ada Surat & Tanpa Surat',
                $hasLetter => 'Ada Surat Tugas ('.implode(', ', $letterNumbers).')',
                $empWithoutLetter > 0 => 'Tanpa Surat',
                default => '-',
            };

            $items[$emp->id] = [
                'employee_id' => $emp->id,
                'employee_code' => $emp->employee_code,
                'name' => $emp->full_name,
                'photo_url' => $empPhotoUrl,
                'position_name' => $emp->position?->getMasterDisplayName() ?? 'PPNPN',
                'hours_with_letter' => $empWithLetter,
                'hours_without_letter' => $empWithoutLetter,
                'total_hours' => $empTotal,
                'workday_hours' => $workdayHours,
                'holiday_hours' => $holidayHours,
                'overtime_days_count' => $overtimeDaysCount,
                'meal_eligible_days' => $mealEligibleDays,
                'has_overtime_letter' => $hasLetter,
                'letter_numbers' => $letterNumbers,
                'overtime_status_label' => $statusLabel,
                'days' => $days,
            ];

            foreach ($days as $dayNum => $cell) {
                $entryPayload = [
                    'employee_id' => $emp->id,
                    'name' => $emp->full_name,
                    'photo_url' => $empPhotoUrl,
                    'position_name' => $emp->position?->getMasterDisplayName() ?? 'PPNPN',
                    'status' => $cell['status'],
                    'hours_with_letter' => $cell['hours_with_letter'],
                    'hours_without_letter' => $cell['hours_without_letter'],
                    'total_hours' => $cell['total_hours'],
                    'letters' => $cell['letters'],
                    'descriptions' => $cell['descriptions'],
                    'approved_sptpl_id' => $cell['approved_sptpl_id'],
                    'pending_request' => $cell['pending_request'],
                    'has_attendance' => $cell['has_attendance'],
                    'attendance_id' => $cell['attendance_id'],
                    'attendance_status' => $cell['attendance_status'],
                    'late_minutes' => $cell['attendance_late_minutes'],
                    'is_fallback' => $cell['attendance_is_fallback'],
                    'check_in' => $cell['attendance_check_in'],
                    'check_out' => $cell['attendance_check_out'],
                    'check_in_photo' => $cell['attendance_check_in_photo'],
                    'check_out_photo' => $cell['attendance_check_out_photo'],
                    'check_in_distance' => $cell['attendance_check_in_distance'],
                    'check_out_distance' => $cell['attendance_check_out_distance'],
                    'suggested_overtime_start' => $cell['suggested_overtime_start'],
                    'suggested_overtime_end' => $cell['suggested_overtime_end'],
                ];

                if ($cell['has_attendance']) {
                    $calendarDays[$dayNum]['attendance_entries'][] = $entryPayload;
                    $calendarDays[$dayNum]['attendance_employee_count']++;

                    $dayMeta = $calendarDays[$dayNum];
                    $isSelectablePotential = $cell['attendance_id'] !== null
                        && ($cell['is_potential_overtime'] || $cell['hours_without_letter'] > 0)
                        && $cell['hours_with_letter'] <= 0
                        && $cell['pending_request'] === null;

                    $recapRow = [
                        'attendance_id' => $cell['attendance_id'],
                        'employee_id' => $emp->id,
                        'employee_code' => $emp->employee_code,
                        'name' => $emp->full_name,
                        'position_name' => $emp->position?->getMasterDisplayName() ?? 'PPNPN',
                        'photo_url' => $empPhotoUrl,
                        'day' => $dayNum,
                        'date' => $dayMeta['date'],
                        'date_label' => sprintf('%s, %02d %s %d', $dayMeta['day_name'], $dayNum, $monthName, $year),
                        'day_label' => $dayMeta['day_label'],
                        'is_holiday' => $dayMeta['is_holiday'],
                        'is_national_holiday' => $dayMeta['is_national_holiday'],
                        'is_collective_leave' => $dayMeta['is_collective_leave'],
                        'check_in' => $cell['attendance_check_in'],
                        'check_out' => $cell['attendance_check_out'],
                        'check_in_photo' => $cell['attendance_check_in_photo'],
                        'check_out_photo' => $cell['attendance_check_out_photo'],
                        'check_in_distance' => $cell['attendance_check_in_distance'],
                        'check_out_distance' => $cell['attendance_check_out_distance'],
                        'schedule_end' => $cell['attendance_schedule_end'],
                        'potential_overtime_hours' => (int) ($cell['potential_overtime_hours'] ?: floor((float) $cell['hours_without_letter'])),
                        'hours_with_letter' => (int) $cell['hours_with_letter'],
                        'hours_without_letter' => (int) $cell['hours_without_letter'],
                        'total_hours' => (int) $cell['total_hours'],
                        'status' => $cell['status'],
                        'is_potential_overtime' => (bool) ($cell['is_potential_overtime'] || $cell['hours_without_letter'] > 0),
                        'can_select_for_sptpl' => $isSelectablePotential,
                        'pending_request' => $cell['pending_request'],
                        'approved_sptpl_id' => $cell['approved_sptpl_id'],
                        'letters' => $cell['letters'],
                        'descriptions' => $cell['descriptions'],
                        'suggested_overtime_start' => $cell['suggested_overtime_start'],
                        'suggested_overtime_end' => $cell['suggested_overtime_end'],
                        'attendance_status' => $cell['attendance_status'],
                        'late_minutes' => $cell['attendance_late_minutes'],
                        'is_fallback' => $cell['attendance_is_fallback'],
                        'attendance_notes' => $cell['attendance_notes'],
                        'user_report_description' => $cell['user_report_description'],
                        'user_report_proof_url' => $cell['user_report_proof_url'],
                    ];

                    $attendanceRecapRows[] = $recapRow;

                    if ($recapRow['is_potential_overtime']) {
                        $potentialOvertimeRows[] = $recapRow;
                    }
                }

                if ($cell['total_hours'] > 0) {
                    $calendarDays[$dayNum]['overtime_entries'][] = $entryPayload;
                    $calendarDays[$dayNum]['overtime_employee_count']++;
                    $calendarDays[$dayNum]['hours_with_letter'] = round($calendarDays[$dayNum]['hours_with_letter'] + $cell['hours_with_letter'], 2);
                    $calendarDays[$dayNum]['hours_without_letter'] = round($calendarDays[$dayNum]['hours_without_letter'] + $cell['hours_without_letter'], 2);
                    $calendarDays[$dayNum]['total_hours'] = round($calendarDays[$dayNum]['total_hours'] + $cell['total_hours'], 2);
                }
            }
        }

        usort($attendanceRecapRows, function (array $a, array $b): int {
            $dateCmp = strcmp($b['date'], $a['date']);

            return $dateCmp !== 0 ? $dateCmp : strcmp($a['name'], $b['name']);
        });
        usort($potentialOvertimeRows, function (array $a, array $b): int {
            $dateCmp = strcmp($b['date'], $a['date']);

            return $dateCmp !== 0 ? $dateCmp : strcmp($a['name'], $b['name']);
        });

        $selectablePotentialCount = count(array_filter(
            $potentialOvertimeRows,
            fn (array $row): bool => $row['can_select_for_sptpl']
        ));

        $masterOrder = $includeMasterAndHolidays
            ? OvertimeMasterOrder::query()
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->first()
            : null;

        return [
            'year' => $year,
            'month' => $month,
            'month_name' => $monthName,
            'days_in_month' => $daysInMonth,
            'holidays' => $holidaysMap,
            'calendar_days' => $calendarDays,
            'calendar_weeks' => $calendar['weeks'],
            'month_holidays' => $calendar['month_holidays'],
            'calendar_summary' => $calendar['summary'],
            'master_order' => $masterOrder,
            'items' => $items,
            'attendance_recap_rows' => $attendanceRecapRows,
            'potential_overtime_rows' => $potentialOvertimeRows,
            'totals' => [
                'total_employees_with_overtime' => $totalEmployeesWithOvertime,
                'total_employees_with_letter' => $totalEmployeesWithLetter,
                'total_hours_with_letter' => $grandHoursWithLetter,
                'total_hours_without_letter' => $grandHoursWithoutLetter,
                'total_hours' => round($grandHoursWithLetter + $grandHoursWithoutLetter, 2),
                'total_meal_eligible_days' => $grandMealEligibleDays,
                'potential_overtime_count' => $selectablePotentialCount,
                'attendance_recap_count' => count($attendanceRecapRows),
            ],
        ];
    }

    /**
     * Check whether an overtime request originates from a Supervisor/Admin conversion
     * of a verified employee attendance record.
     */
    private function isVerifiedAttendanceConversion(OvertimeRequest $request, User $actor): bool
    {
        if (! $actor->hasRole('admin') && ! $actor->hasRole('supervisor') && ! $actor->hasRole('atasan')) {
            return false;
        }

        if ($request->request_type !== OvertimeRequest::TYPE_WITH_LETTER) {
            return false;
        }

        $summary = is_array($request->imported_pdf_summary) ? $request->imported_pdf_summary : [];
        if (($summary['source'] ?? null) !== 'attendance_conversion') {
            return false;
        }

        $attendanceId = (int) ($summary['attendance_id'] ?? 0);
        if ($attendanceId <= 0 || ! $request->start_date) {
            return false;
        }

        return Attendance::query()
            ->where('id', $attendanceId)
            ->whereDate('date', $request->start_date->toDateString())
            ->whereNotNull('check_in_at')
            ->exists();
    }

    /**
     * Validate overtime dates, time rules, locked months, and cross-request employee overlaps.
     *
     * @param  list<array{employee_id: int, start_time: string, end_time: string, description: string}>  $rawItems
     * @return list<array{employee_id: int, start_time: string, end_time: string, duration_minutes: int, duration_hours: float, description: string}>
     *
     * @throws ValidationException
     */
    private function validateDatesAndItems(
        string $requestType,
        Carbon $startDate,
        Carbon $endDate,
        array $rawItems,
        ?int $ignoreRequestId = null,
        bool $allowPastDateFromVerifiedAttendance = false
    ): array {
        $nowWib = Carbon::now('Asia/Jakarta');
        $today = $nowWib->copy()->startOfDay();

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai lembur tidak boleh sebelum tanggal mulai.',
            ]);
        }

        // #5: Overtime cannot be submitted after the overtime date has already passed
        // (except when Supervisor/Admin converts a verified employee Attendance record into SPTPL).
        if (! $allowPastDateFromVerifiedAttendance && $startDate->lt($today)) {
            throw ValidationException::withMessages([
                'start_date' => 'Pengajuan lembur tidak dapat dibuat untuk tanggal yang sudah berlalu.',
            ]);
        }

        if (MonthlyPeriodClosing::isPeriodLocked($startDate->year, $startDate->month)
            || MonthlyPeriodClosing::isPeriodLocked($endDate->year, $endDate->month)) {
            throw ValidationException::withMessages([
                'start_date' => 'Periode tanggal lembur berada pada bulan yang sudah dikunci (READ ONLY).',
            ]);
        }

        if ($rawItems === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu pegawai wajib ditambahkan ke dalam pengajuan lembur.',
            ]);
        }

        $normalized = [];
        $seenEmployeeIds = [];

        foreach ($rawItems as $index => $row) {
            $employeeId = (int) ($row['employee_id'] ?? 0);
            $startTime = trim((string) ($row['start_time'] ?? ''));
            $endTime = trim((string) ($row['end_time'] ?? ''));
            $description = trim((string) ($row['description'] ?? ''));

            if ($employeeId <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.employee_id" => 'Pegawai wajib dipilih dari master pegawai.',
                ]);
            }

            if (isset($seenEmployeeIds[$employeeId])) {
                throw ValidationException::withMessages([
                    'items' => 'Pegawai yang sama tidak boleh dicantumkan dua kali dalam satu pengajuan lembur.',
                ]);
            }
            $seenEmployeeIds[$employeeId] = true;

            if ($description === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.description" => 'Uraian kegiatan lembur wajib diisi.',
                ]);
            }

            $duration = $this->calculateTimeDuration($startTime, $endTime);

            // #1: WITHOUT_LETTER must be submitted at latest on day H BEFORE execution starts
            if ($requestType === OvertimeRequest::TYPE_WITHOUT_LETTER && $startDate->isSameDay($today)) {
                $scheduledStart = $today->copy()->setTimeFromTimeString($startTime.':00');
                if ($scheduledStart->lessThanOrEqualTo($nowWib)) {
                    throw ValidationException::withMessages([
                        'start_time' => 'Pengajuan lembur tanpa surat maksimal diajukan pada hari H sebelum jam mulai dilaksanakan.',
                    ]);
                }
            }

            $normalized[] = [
                'employee_id' => $employeeId,
                'start_time' => sprintf('%02d:%02d', ...array_map('intval', explode(':', $startTime))),
                'end_time' => sprintf('%02d:%02d', ...array_map('intval', explode(':', $endTime))),
                'duration_minutes' => $duration['duration_minutes'],
                'duration_hours' => $duration['duration_hours'],
                'description' => $description,
            ];
        }

        // #4: Block same employee appearing in another active overtime request on overlapping dates
        $conflictingItems = OvertimeRequestItem::with(['overtimeRequest', 'employee'])
            ->whereIn('employee_id', array_keys($seenEmployeeIds))
            ->whereHas('overtimeRequest', function ($query) use ($startDate, $endDate, $ignoreRequestId): void {
                $query->whereIn('status', [
                    OvertimeRequest::STATUS_DRAFT,
                    OvertimeRequest::STATUS_SUBMITTED,
                    OvertimeRequest::STATUS_RETURNED,
                    OvertimeRequest::STATUS_APPROVED,
                ])
                    ->whereDate('start_date', '<=', $endDate->toDateString())
                    ->whereDate('end_date', '>=', $startDate->toDateString());

                if ($ignoreRequestId !== null) {
                    $query->where('id', '!=', $ignoreRequestId);
                }
            })
            ->get();

        if ($conflictingItems->isNotEmpty()) {
            $firstConflict = $conflictingItems->first();
            $empName = $firstConflict->employee?->full_name ?? 'Pegawai';
            $conflictCode = $firstConflict->overtimeRequest?->getDisplayCode() ?? 'Pengajuan lain';

            throw ValidationException::withMessages([
                'items' => "Pegawai {$empName} sudah terdaftar pada pengajuan lembur lain ({$conflictCode}) di tanggal yang sama.",
            ]);
        }

        return $normalized;
    }

    /**
     * Persist immutable audit trail record for overtime actions.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function logAudit(
        User $actor,
        string $action,
        OvertimeRequest|OvertimeMasterOrder $entity,
        ?array $oldValues,
        ?array $newValues
    ): void {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'entity_type' => $entity::class,
            'entity_id' => $entity->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => Carbon::now('Asia/Jakarta'),
        ]);
    }
}
