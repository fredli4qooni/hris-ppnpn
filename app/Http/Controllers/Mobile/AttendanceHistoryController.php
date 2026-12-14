<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\IndonesianHolidayCalendarService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AttendanceHistoryController extends Controller
{
    /**
     * Indonesian month names.
     *
     * @var array<int, string>
     */
    protected const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Indonesian day names.
     *
     * @var array<string, string>
     */
    protected const DAY_NAMES = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu',
    ];

    public function __construct(
        protected IndonesianHolidayCalendarService $holidayCalendarService
    ) {}

    /**
     * Display personal attendance history with monthly filter and KPI summary (FR-211 & FR-307).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user();

        /** @var Employee|null $employee */
        $employee = $user->employee()
            ->with(['position'])
            ->first();

        // Determine current time in WIB
        $nowWib = Carbon::now('Asia/Jakarta');

        $selectedYear = (int) $request->input('year', $nowWib->year);
        $selectedMonth = (int) $request->input('month', $nowWib->month);

        if ($selectedMonth < 1 || $selectedMonth > 12) {
            $selectedMonth = $nowWib->month;
        }

        if ($selectedYear < 2020 || $selectedYear > 2050) {
            $selectedYear = $nowWib->year;
        }

        $currentPeriod = Carbon::createFromDate($selectedYear, $selectedMonth, 1, 'Asia/Jakarta')->startOfMonth();
        $prevPeriod = $currentPeriod->copy()->subMonth();
        $nextPeriod = $currentPeriod->copy()->addMonth();

        /** @var Collection<int, Attendance> $attendances */
        $attendances = collect();

        /** @var array<string, array<string, mixed>> $leavesByDate */
        $leavesByDate = [];

        $summary = [
            'total_days' => 0,
            'on_time_count' => 0,
            'duty_count' => 0,
            'tolerance_count' => 0,
            'tolerance_compensated_count' => 0,
            'tolerance_uncompensated_count' => 0,
            'late_tl_count' => 0,
            'tl_1_count' => 0,
            'tl_2_count' => 0,
            'tl_3_count' => 0,
            'psw_count' => 0,
            'total_deduction_percentage' => 0.0,
            'estimated_deduction_amount' => 0.0,
        ];

        /** @var FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');

        if ($employee) {
            $attendances = Attendance::with(['position', 'officeLocation'])
                ->where('employee_id', $employee->id)
                ->whereYear('date', $selectedYear)
                ->whereMonth('date', $selectedMonth)
                ->orderBy('date', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            $summary['total_days'] = $attendances->count();
            $summary['on_time_count'] = $attendances->whereIn('status', [Attendance::STATUS_ON_TIME, Attendance::STATUS_DUTY])->count();
            $summary['duty_count'] = $attendances->where('status', Attendance::STATUS_DUTY)->count();
            $summary['tolerance_count'] = $attendances->where('status', Attendance::STATUS_TOLERANCE)->count();
            $summary['tolerance_compensated_count'] = $attendances->where('status', Attendance::STATUS_TOLERANCE)
                ->where('is_compensated', true)
                ->count();
            $summary['tolerance_uncompensated_count'] = $attendances->where('status', Attendance::STATUS_TOLERANCE)
                ->where('is_compensated', false)
                ->count();
            $summary['late_tl_count'] = $attendances->where('status', Attendance::STATUS_LATE_TL)->count();
            $summary['tl_1_count'] = $attendances->where('tl_category', Attendance::TL_1)->count();
            $summary['tl_2_count'] = $attendances->where('tl_category', Attendance::TL_2)->count();
            $summary['tl_3_count'] = $attendances->where('tl_category', Attendance::TL_3)->count();
            $summary['psw_count'] = $attendances->filter(fn (Attendance $att): bool => $att->isPsw())->count();
            $summary['total_deduction_percentage'] = (float) $attendances->sum('deduction_percentage');

            if ($employee->base_salary) {
                $summary['estimated_deduction_amount'] = round(
                    ((float) $employee->base_salary * $summary['total_deduction_percentage']) / 100,
                    2
                );
            }

            // Transform each attendance item for presentation
            $attendances->transform(function (Attendance $att) use ($publicDisk): Attendance {
                $dayNameEnglish = $att->date ? $att->date->format('l') : 'Sunday';
                $dayNameIndo = self::DAY_NAMES[$dayNameEnglish] ?? $dayNameEnglish;
                $monthNum = $att->date ? (int) $att->date->format('n') : 1;
                $monthNameIndo = self::MONTH_NAMES[$monthNum] ?? '';

                $att->setAttribute('day_name', $dayNameIndo);
                $att->setAttribute('month_name', $monthNameIndo);
                $att->setAttribute(
                    'formatted_date',
                    $att->date ? "{$dayNameIndo}, {$att->date->format('d')} {$monthNameIndo} {$att->date->format('Y')}" : '-'
                );

                $att->setAttribute(
                    'check_in_time_formatted',
                    $att->check_in_at ? $att->check_in_at->timezone('Asia/Jakarta')->format('H:i').' WIB' : '-'
                );
                $att->setAttribute(
                    'check_in_time_full',
                    $att->check_in_at ? $att->check_in_at->timezone('Asia/Jakarta')->format('H:i:s').' WIB' : '-'
                );

                $att->setAttribute(
                    'check_out_time_formatted',
                    $att->isDutyCheckOut()
                        ? 'Pulang ST'
                        : ($att->check_out_at ? $att->check_out_at->timezone('Asia/Jakarta')->format('H:i').' WIB' : null)
                );
                $att->setAttribute(
                    'check_out_time_full',
                    $att->isDutyCheckOut()
                        ? 'Pulang ST (Terhitung Hadir)'
                        : ($att->check_out_at ? $att->check_out_at->timezone('Asia/Jakarta')->format('H:i:s').' WIB' : null)
                );

                $att->setAttribute(
                    'check_in_photo_url',
                    $att->check_in_photo_path ? $publicDisk->url($att->check_in_photo_path) : null
                );
                $att->setAttribute(
                    'check_out_photo_url',
                    $att->check_out_photo_path ? $publicDisk->url($att->check_out_photo_path) : null
                );
                $att->setAttribute(
                    'duty_letter_url',
                    $att->duty_letter_path ? '/storage/'.ltrim($att->duty_letter_path, '/') : null
                );
                $att->setAttribute('is_duty_assignment', $att->isDutyAssignment());
                $att->setAttribute('is_duty_check_out', $att->isDutyCheckOut());

                return $att;
            });
        }

        $monthName = self::MONTH_NAMES[$selectedMonth] ?? '';

        $holidayEntriesByDay = $this->holidayCalendarService->getMonthHolidayEntries($selectedYear, $selectedMonth);
        $calendarMeta = $this->holidayCalendarService->buildMonthCalendar($selectedYear, $selectedMonth, $holidayEntriesByDay);
        $calendarMetaDays = $calendarMeta['days'];

        if ($employee) {
            $monthStartStr = $currentPeriod->toDateString();
            $monthEndStr = $currentPeriod->copy()->endOfMonth()->toDateString();

            $leaveRequests = LeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->where('status', '!=', LeaveRequest::STATUS_CANCELLED)
                ->whereDate('start_date', '<=', $monthEndStr)
                ->whereDate('end_date', '>=', $monthStartStr)
                ->orderByRaw("CASE status WHEN 'APPROVED' THEN 1 WHEN 'PENDING_ATASAN' THEN 2 WHEN 'PENDING_SUPERVISOR' THEN 3 ELSE 4 END")
                ->orderByDesc('id')
                ->get();

            foreach ($leaveRequests as $leave) {
                if (! $leave->start_date || ! $leave->end_date) {
                    continue;
                }

                $typeMeta = match ($leave->leave_type) {
                    LeaveRequest::TYPE_SICK_LEAVE => ['label' => 'Izin Sakit', 'short' => 'Sakit'],
                    LeaveRequest::TYPE_SPECIAL_LEAVE => ['label' => 'Izin Khusus', 'short' => 'Izin'],
                    LeaveRequest::TYPE_DUTY_LEAVE => ['label' => 'Tugas Kedinasan', 'short' => 'Dinas'],
                    LeaveRequest::TYPE_EARLY_DEPARTURE => ['label' => 'Pulang Lebih Awal', 'short' => 'Pulang Awal'],
                    default => ['label' => 'Cuti Tahunan', 'short' => 'Cuti'],
                };

                $statusMeta = match ($leave->status) {
                    LeaveRequest::STATUS_APPROVED => [
                        'label' => 'Disetujui',
                        'is_approved' => true,
                        'is_pending' => false,
                        'is_rejected' => false,
                    ],
                    LeaveRequest::STATUS_REJECTED => [
                        'label' => 'Ditolak',
                        'is_approved' => false,
                        'is_pending' => false,
                        'is_rejected' => true,
                    ],
                    default => [
                        'label' => 'Menunggu Verifikasi',
                        'is_approved' => false,
                        'is_pending' => true,
                        'is_rejected' => false,
                    ],
                };

                $startRange = $leave->start_date->copy()->timezone('Asia/Jakarta')->startOfDay();
                $endRange = $leave->end_date->copy()->timezone('Asia/Jakarta')->startOfDay();
                $dateRangeLabel = $startRange->isSameDay($endRange)
                    ? $startRange->locale('id')->translatedFormat('d M Y')
                    : $startRange->locale('id')->translatedFormat('d M').' – '.$endRange->locale('id')->translatedFormat('d M Y');

                $leavePayload = [
                    'id' => $leave->id,
                    'leave_type' => $leave->leave_type,
                    'type_label' => $typeMeta['label'],
                    'short_badge' => $typeMeta['short'],
                    'status' => $leave->status,
                    'status_label' => $statusMeta['label'],
                    'is_approved' => $statusMeta['is_approved'],
                    'is_pending' => $statusMeta['is_pending'],
                    'is_rejected' => $statusMeta['is_rejected'],
                    'reason' => $leave->reason,
                    'date_range_label' => $dateRangeLabel,
                    'detail_url' => route('mobile.leaves.show', $leave),
                ];

                $cursor = $startRange->copy()->max($currentPeriod->copy()->startOfDay());
                $limit = $endRange->copy()->min($currentPeriod->copy()->endOfMonth()->startOfDay());

                while ($cursor->lte($limit)) {
                    $dKey = $cursor->toDateString();
                    if (! isset($leavesByDate[$dKey])) {
                        $leavesByDate[$dKey] = $leavePayload;
                    }
                    $cursor->addDay();
                }
            }
        }

        // Enrich attendance models with holiday and leave metadata
        $attendances->each(function (Attendance $att) use ($calendarMetaDays, $leavesByDate): void {
            $dayNum = $att->date ? (int) $att->date->day : null;
            $dayMeta = $dayNum !== null ? ($calendarMetaDays[$dayNum] ?? null) : null;
            $dateStr = $att->date ? $att->date->toDateString() : null;

            $att->setAttribute('is_national_holiday', (bool) ($dayMeta['is_national_holiday'] ?? false));
            $att->setAttribute('is_collective_leave', (bool) ($dayMeta['is_collective_leave'] ?? false));
            $att->setAttribute('holiday_name', $dayMeta['holiday_name'] ?? null);
            $att->setAttribute('holiday_notes', $dayMeta['holiday_notes'] ?? null);
            $att->setAttribute('leave', $dateStr !== null ? ($leavesByDate[$dateStr] ?? null) : null);
        });

        $attendancesByDate = $attendances->keyBy(fn (Attendance $att): string => $att->date->toDateString());
        $leadingEmptyCells = $currentPeriod->dayOfWeekIso - 1;
        $todayDateString = $nowWib->toDateString();

        $calendarDays = [];
        for ($day = 1; $day <= $currentPeriod->daysInMonth; $day++) {
            $dateObj = $currentPeriod->copy()->day($day);
            $dateKey = $dateObj->toDateString();
            $dayMeta = $calendarMetaDays[$day] ?? null;
            /** @var Attendance|null $att */
            $att = $attendancesByDate->get($dateKey);
            $leaveForDate = $leavesByDate[$dateKey] ?? null;

            $state = 'empty';
            $checkInShort = null;
            $checkOutShort = null;

            if ($att) {
                if ($att->isDutyAssignment()) {
                    $state = 'duty';
                    $checkInShort = $att->isDutyCheckOut()
                        ? $att->check_in_at->timezone('Asia/Jakarta')->format('H:i')
                        : 'ST';
                    $checkOutShort = $att->isDutyCheckOut() ? 'Pulang ST' : 'Hadir';
                } elseif (in_array($att->status, [Attendance::STATUS_LEAVE, Attendance::STATUS_PERMIT, Attendance::STATUS_SICK], true)) {
                    $state = 'leave';
                    $checkInShort = $leaveForDate['short_badge'] ?? match ($att->status) {
                        Attendance::STATUS_SICK => 'Sakit',
                        Attendance::STATUS_PERMIT => 'Izin',
                        default => 'Cuti',
                    };
                    $checkOutShort = 'Disetujui';
                } elseif ($att->isLateTl() || $att->isPsw()) {
                    $state = 'late';
                    $checkInShort = $att->check_in_at?->timezone('Asia/Jakarta')->format('H:i');
                    $checkOutShort = $att->check_out_at
                        ? $att->check_out_at->timezone('Asia/Jakarta')->format('H:i')
                        : ($att->check_in_at ? '--:--' : null);
                } elseif ($att->isTolerance()) {
                    $state = 'tolerance';
                    $checkInShort = $att->check_in_at?->timezone('Asia/Jakarta')->format('H:i');
                    $checkOutShort = $att->check_out_at
                        ? $att->check_out_at->timezone('Asia/Jakarta')->format('H:i')
                        : ($att->check_in_at ? '--:--' : null);
                } else {
                    $state = 'on_time';
                    $checkInShort = $att->check_in_at?->timezone('Asia/Jakarta')->format('H:i');
                    $checkOutShort = $att->check_out_at
                        ? $att->check_out_at->timezone('Asia/Jakarta')->format('H:i')
                        : ($att->check_in_at ? '--:--' : null);
                }
            } elseif ($leaveForDate !== null) {
                if ($leaveForDate['is_approved']) {
                    $state = 'leave';
                    $checkInShort = $leaveForDate['short_badge'];
                    $checkOutShort = 'Disetujui';
                } elseif ($leaveForDate['is_pending']) {
                    $state = 'leave_pending';
                    $checkInShort = $leaveForDate['short_badge'];
                    $checkOutShort = 'Proses';
                } elseif ($dayMeta && $dayMeta['is_national_holiday']) {
                    $state = 'national_holiday';
                } elseif ($dayMeta && $dayMeta['is_collective_leave']) {
                    $state = 'collective_leave';
                }
            } elseif ($dayMeta && $dayMeta['is_national_holiday']) {
                $state = 'national_holiday';
            } elseif ($dayMeta && $dayMeta['is_collective_leave']) {
                $state = 'collective_leave';
            }

            $dayNameIndo = $dayMeta['day_name'] ?? (self::DAY_NAMES[$dateObj->format('l')] ?? $dateObj->format('l'));

            $calendarDays[] = [
                'day' => $day,
                'date' => $dateKey,
                'day_name' => $dayNameIndo,
                'formatted_date' => sprintf('%s, %02d %s %d', $dayNameIndo, $day, $monthName, $selectedYear),
                'is_today' => $dateKey === $todayDateString,
                'is_weekend' => $dateObj->isWeekend(),
                'is_sunday' => (bool) ($dayMeta['is_sunday'] ?? $dateObj->isSunday()),
                'is_national_holiday' => (bool) ($dayMeta['is_national_holiday'] ?? false),
                'is_collective_leave' => (bool) ($dayMeta['is_collective_leave'] ?? false),
                'is_red_date' => (bool) ($dayMeta['is_red_date'] ?? $dateObj->isSunday()),
                'is_holiday' => (bool) ($dayMeta['is_holiday'] ?? $dateObj->isWeekend()),
                'holiday_name' => $dayMeta['holiday_name'] ?? null,
                'holiday_notes' => $dayMeta['holiday_notes'] ?? null,
                'day_label' => $dayMeta['day_label'] ?? 'Hari Kerja Normal',
                'attendance' => $att,
                'leave' => $leaveForDate,
                'check_in_short' => $checkInShort,
                'check_out_short' => $checkOutShort,
                'state' => $state,
            ];
        }

        return view('mobile.attendance.history', [
            'user' => $user,
            'employee' => $employee,
            'attendances' => $attendances,
            'calendarDays' => $calendarDays,
            'monthHolidays' => $calendarMeta['month_holidays'],
            'calendarSummary' => $calendarMeta['summary'],
            'leadingEmptyCells' => $leadingEmptyCells,
            'summary' => $summary,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'monthName' => $monthName,
            'currentPeriod' => $currentPeriod,
            'prevPeriod' => $prevPeriod,
            'nextPeriod' => $nextPeriod,
            'monthOptions' => self::MONTH_NAMES,
        ]);
    }
}
