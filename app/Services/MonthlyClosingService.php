<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeeMonthlySalary;
use App\Models\MonthlyPeriodClosing;
use App\Models\User;
use App\Models\ViolationSanction;
use Carbon\Carbon;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MonthlyClosingService
{
    public const SHORT_MONTH_NAMES = [
        1 => 'JAN',
        2 => 'FEB',
        3 => 'MAR',
        4 => 'APR',
        5 => 'MEI',
        6 => 'JUN',
        7 => 'JUL',
        8 => 'AGU',
        9 => 'SEP',
        10 => 'OKT',
        11 => 'NOV',
        12 => 'DES',
    ];

    public function __construct(
        protected ViolationSanctionService $sanctionService,
        protected OvertimeService $overtimeService
    ) {}

    /**
     * Resolve the official attendance cut-off date range (22nd of previous month to 21st of selected month).
     *
     * @return array{
     *     start_date: Carbon,
     *     end_date: Carbon,
     *     cutoff_label: string,
     *     start_month_short: string,
     *     end_month_short: string
     * }
     */
    public function getPeriodDateRange(int $year, int $month): array
    {
        $endDate = Carbon::createFromDate($year, $month, 21, 'Asia/Jakarta')->endOfDay();
        $startDate = Carbon::createFromDate($year, $month, 1, 'Asia/Jakarta')
            ->subMonthNoOverflow()
            ->day(22)
            ->startOfDay();

        $startMonthShort = self::SHORT_MONTH_NAMES[$startDate->month] ?? strtoupper($startDate->format('M'));
        $endMonthShort = self::SHORT_MONTH_NAMES[$endDate->month] ?? strtoupper($endDate->format('M'));

        $cutoffLabel = $startDate->year === $endDate->year
            ? "22 {$startMonthShort} - 21 {$endMonthShort} {$endDate->year}"
            : "22 {$startMonthShort} {$startDate->year} - 21 {$endMonthShort} {$endDate->year}";

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'cutoff_label' => $cutoffLabel,
            'start_month_short' => $startMonthShort,
            'end_month_short' => $endMonthShort,
        ];
    }

    /**
     * Calculate complete payroll, attendance, and deduction data for active employees (optionally filtered to one user) for a given month.
     *
     * @return array{
     *     year: int,
     *     month: int,
     *     month_name: string,
     *     period_label: string,
     *     is_locked: bool,
     *     closing: ?MonthlyPeriodClosing,
     *     selected_employee_id: ?int,
     *     employee_options: list<array{
     *         id: int,
     *         employee_code: string,
     *         name: string,
     *         position_name: string
     *     }>,
     *     daily_details: list<array{
     *         date: string,
     *         status: string,
     *         tl_category: string,
     *         check_in_at: string,
     *         check_out_at: string,
     *         late_minutes: int,
     *         deduction_percentage: float,
     *         deduction_amount: float,
     *         is_exempted: bool,
     *         notes: string
     *     }>,
     *     items: list<array{
     *         employee_id: int,
     *         employee_code: string,
     *         name: string,
     *         spk_number: string,
     *         position_code: string,
     *         position_name: string,
     *         base_salary: float,
     *         total_attendance_days: int,
     *         on_time_count: int,
     *         tolerance_count: int,
     *         tolerance_compensated_count: int,
     *         tl_1_count: int,
     *         tl_2_count: int,
     *         tl_3_count: int,
     *         leave_count: int,
     *         alpha_count: int,
     *         accumulation_1_tl_percentage: float,
     *         accumulation_1_tl_amount: float,
     *         accumulation_2_sanction_type: ?string,
     *         accumulation_2_sanction_percentage: float,
     *         accumulation_2_sanction_amount: float,
     *         total_deduction_percentage: float,
     *         total_deduction_amount: float,
     *         net_salary: float,
     *         is_termination_recommended: bool
     *     }>,
     *     totals: array{
     *         total_employees: int,
     *         late_employees_count: int,
     *         sanctioned_employees_count: int,
     *         total_on_time_count: int,
     *         total_tolerance_count: int,
     *         total_tl_1_count: int,
     *         total_tl_2_count: int,
     *         total_tl_3_count: int,
     *         total_tl_events: int,
     *         total_leave_count: int,
     *         total_alpha_count: int,
     *         total_tl_percentage: float,
     *         total_sp_percentage: float,
     *         total_deduction_percentage: float,
     *         total_base_salary: float,
     *         total_tl_deduction: float,
     *         total_sp_deduction: float,
     *         total_deductions_amount: float,
     *         total_net_salary: float
     *     }
     * }
     */
    public function getPayrollData(int $year, int $month, ?int $employeeId = null): array
    {
        $closing = MonthlyPeriodClosing::getPeriod($year, $month);
        $isLocked = $closing ? (bool) $closing->is_locked : false;

        $monthName = MonthlyPeriodClosing::MONTH_NAMES[$month] ?? (string) $month;
        $periodLabel = "{$monthName} {$year}";
        $dateRange = $this->getPeriodDateRange($year, $month);
        $startDate = $dateRange['start_date'];
        $endDate = $dateRange['end_date'];
        $cutoffPeriodLabel = $dateRange['cutoff_label'];
        $calendarMonthEnd = Carbon::createFromDate($year, $month, 1, 'Asia/Jakarta')->endOfMonth();
        $queryEndDate = $calendarMonthEnd->greaterThan($endDate) ? $calendarMonthEnd : $endDate;
        $todayWib = Carbon::now('Asia/Jakarta')->startOfDay();

        /** @var Collection<int, Employee> $allActiveEmployees */
        $allActiveEmployees = Employee::with(['position'])
            ->where('is_active', true)
            ->orderBy('id', 'asc')
            ->get();

        $employeeOptions = $allActiveEmployees->map(fn (Employee $emp): array => [
            'id' => $emp->id,
            'employee_code' => $emp->employee_code,
            'name' => $emp->full_name,
            'position_name' => $emp->position?->getMasterDisplayName() ?? 'PPNPN',
        ])->values()->all();

        $employees = $employeeId !== null
            ? $allActiveEmployees->where('id', $employeeId)->values()
            : $allActiveEmployees;

        if ($employeeId !== null && $employees->isEmpty()) {
            $employeeId = null;
            $employees = $allActiveEmployees;
        }

        $items = [];
        $dailyDetails = [];
        $lateEmployeesCount = 0;
        $sanctionedEmployeesCount = 0;
        $totalOnTimeCount = 0;
        $totalToleranceCount = 0;
        $totalTl1Count = 0;
        $totalTl2Count = 0;
        $totalTl3Count = 0;
        $totalLeaveCount = 0;
        $totalAlphaCount = 0;
        $totalTlPercentage = 0.00;
        $totalSpPercentage = 0.00;
        $totalDeductionPercentage = 0.00;
        $totalBaseSalary = 0.00;
        $totalTlDeduction = 0.00;
        $totalSpDeduction = 0.00;
        $totalDeductionsAmount = 0.00;
        $totalNetSalary = 0.00;

        $employeeIds = $employees->pluck('id')->all();

        // Single query covering cut-off range (22 prev month - 21 current month) plus rest of calendar month for overtime recap
        /** @var Collection<int, Collection<int, Attendance>> $allAttendancesRaw */
        $allAttendancesRaw = Attendance::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('date', [$startDate->toDateString(), $queryEndDate->toDateString()])
            ->orderBy('date', 'asc')
            ->get()
            ->groupBy('employee_id');

        $allAttendances = $allAttendancesRaw->map(
            fn (Collection $empAtts): Collection => $empAtts
                ->filter(fn (Attendance $att): bool => $att->date !== null && $att->date->betweenIncluded($startDate, $endDate))
                ->values()
        );

        $calendarMonthAttendances = $allAttendancesRaw->map(
            fn (Collection $empAtts): Collection => $empAtts
                ->filter(fn (Attendance $att): bool => $att->date !== null && $att->date->year === $year && $att->date->month === $month)
                ->values()
        );

        // Batch load active sanctions for all active employees (Optimized: eliminates N+1 queries)
        /** @var Collection<int, Collection<int, ViolationSanction>> $allSanctions */
        $allSanctions = ViolationSanction::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('is_active', true)
            ->get()
            ->groupBy('employee_id');

        // Batch load period-specific base salaries & snapshots (1 query, eliminates N+1)
        /** @var Collection<int, EmployeeMonthlySalary> $monthlySalaries */
        $monthlySalaries = EmployeeMonthlySalary::query()
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->whereIn('employee_id', $employeeIds)
            ->get()
            ->keyBy('employee_id');

        $overtimeRecap = $this->overtimeService->getMonthlyOvertimeRecap(
            $year,
            $month,
            $employeeId,
            $employees,
            $calendarMonthAttendances,
            false
        );
        $overtimeItemsMap = $overtimeRecap['items'];
        $overtimeLetterEmployees = [];
        $calcService = app(AttendanceCalculationService::class);
        $totalDutyCount = 0;
        $totalLupaCount = 0;
        $totalPsw1Count = 0;
        $totalPsw2Count = 0;
        $totalPsw3Count = 0;

        foreach ($employees as $employee) {
            /** @var EmployeeMonthlySalary|null $monthlySalary */
            $monthlySalary = $monthlySalaries->get($employee->id);
            $defaultBaseSalary = (float) ($employee->base_salary ?? 0.00);
            $baseSalary = $monthlySalary ? (float) $monthlySalary->base_salary : $defaultBaseSalary;
            $hasSalaryOverride = $monthlySalary !== null;
            $isSalarySnapshot = (bool) ($monthlySalary?->is_snapshot ?? false);
            $salaryNotes = $monthlySalary?->notes;

            /** @var Collection<int, Attendance> $attendances */
            $attendances = $allAttendances->get($employee->id, collect());

            $onTimeCount = $attendances->where('status', Attendance::STATUS_ON_TIME)->count();
            $dutyCount = $attendances->where('status', Attendance::STATUS_DUTY)->count();
            $toleranceCount = $attendances->where('status', Attendance::STATUS_TOLERANCE)->count();
            $toleranceCompensated = $attendances->where('status', Attendance::STATUS_TOLERANCE)
                ->where('is_compensated', true)
                ->count();
            $tl1Count = $attendances->where('tl_category', Attendance::TL_1)->count();
            $tl2Count = $attendances->where('tl_category', Attendance::TL_2)->count();
            $tl3Count = $attendances->where('tl_category', Attendance::TL_3)->count();
            $leaveCount = $attendances->whereIn('status', [
                Attendance::STATUS_LEAVE,
                Attendance::STATUS_PERMIT,
                Attendance::STATUS_SICK,
            ])->count();
            $alphaCount = $attendances->where('status', Attendance::STATUS_ALPHA)->count();

            // PSW 1-3, Alpha & Lupa Absen Masuk/Pulang (LAM/LAP > 3 hk = 2,5%) sesuai template resmi
            $psw1Count = 0;
            $psw2Count = 0;
            $psw3Count = 0;
            $pswPercentage = 0.0;
            $alphaExtraTl3 = 0;
            $alphaExtraPct = 0.0;
            $lupaAbsenCount = 0;

            foreach ($attendances as $att) {
                $isExempted = (bool) ($att->tl_deduction_exempted || $att->is_dispensation || $att->status === Attendance::STATUS_DUTY);

                if (! $isExempted) {
                    if ($att->status === Attendance::STATUS_ALPHA && $att->tl_category === Attendance::TL_NONE) {
                        $alphaExtraTl3++;
                        if ((float) $att->deduction_percentage <= 0.0) {
                            $alphaExtraPct += AttendanceCalculationService::DEDUCTION_TL_3;
                        }
                    }

                    $pswCat = (string) ($att->psw_category ?? Attendance::PSW_NONE);
                    $pswPct = (float) ($att->psw_deduction_percentage ?? 0.0);

                    if (in_array($pswCat, [Attendance::PSW_1, Attendance::PSW_2, Attendance::PSW_3], true)) {
                        match ($pswCat) {
                            Attendance::PSW_1 => $psw1Count++,
                            Attendance::PSW_2 => $psw2Count++,
                            Attendance::PSW_3 => $psw3Count++,
                        };
                        $pswPercentage += $pswPct > 0.0
                            ? $pswPct
                            : $calcService->classifyPswFromMinutes(max(1, (int) $att->early_leave_minutes))['psw_deduction_percentage'];
                    } elseif (
                        $att->check_out_status === Attendance::CHECK_OUT_PSW
                        || (int) $att->early_leave_minutes > 0
                        || $att->status === Attendance::STATUS_EARLY_LEAVE
                    ) {
                        $classified = $calcService->classifyPswFromMinutes(max(1, (int) $att->early_leave_minutes));
                        match ($classified['psw_category']) {
                            Attendance::PSW_1 => $psw1Count++,
                            Attendance::PSW_2 => $psw2Count++,
                            Attendance::PSW_3 => $psw3Count++,
                            default => null,
                        };
                        $pswPercentage += $classified['psw_deduction_percentage'];
                    }

                    $isPresentTrackable = ! in_array($att->status, [
                        Attendance::STATUS_DUTY,
                        Attendance::STATUS_LEAVE,
                        Attendance::STATUS_PERMIT,
                        Attendance::STATUS_SICK,
                        Attendance::STATUS_ALPHA,
                    ], true);

                    if (
                        $isPresentTrackable
                        && $att->date !== null
                        && $att->date->lt($todayWib)
                        && (($att->check_in_at === null) xor ($att->check_out_at === null))
                    ) {
                        $lupaAbsenCount++;
                    }
                }
            }

            $lupaDeductionPercentage = $lupaAbsenCount > 3 ? 2.50 : 0.00;

            // Akumulasi 1 (Lampiran IV SPK + PSW + Lupa Absen > 3 hk, mengecualikan dispensasi kahar & Surat Tugas)
            $tlRawPercentage = (float) $attendances
                ->where('tl_deduction_exempted', false)
                ->where('is_dispensation', false)
                ->where('status', '!=', Attendance::STATUS_DUTY)
                ->sum('deduction_percentage');

            $tlPercentage = round($tlRawPercentage + $pswPercentage + $alphaExtraPct + $lupaDeductionPercentage, 2);
            $tlDeductionAmount = round(($baseSalary * $tlPercentage) / 100, 2);

            $tlPsw1Count = $tl1Count + $psw1Count;
            $tlPsw2Count = $tl2Count + $psw2Count;
            $tlPsw3Count = $tl3Count + $psw3Count + $alphaExtraTl3;

            // Akumulasi 2 (Lampiran III SPK: Sanksi Poin Pelanggaran dari koleksi yang sudah di-load)
            /** @var Collection<int, ViolationSanction> $empSanctions */
            $empSanctions = $allSanctions->get($employee->id, collect());

            /** @var ViolationSanction|null $activeSanction */
            $activeSanction = $empSanctions
                ->filter(function (ViolationSanction $s) use ($startDate, $endDate): bool {
                    if (! $s->start_date || ! $s->end_date) {
                        return false;
                    }

                    $sStart = Carbon::parse($s->start_date);
                    $sEnd = Carbon::parse($s->end_date);

                    return $sStart->lte($endDate) && $sEnd->gte($startDate);
                })
                ->sortByDesc('deduction_percentage')
                ->first();

            $sanctionPercentage = $activeSanction ? (float) $activeSanction->deduction_percentage : 0.00;
            $sanctionDeductionAmount = round(($baseSalary * $sanctionPercentage) / 100, 2);

            $isTermination = $empSanctions->contains(fn (ViolationSanction $s): bool => (bool) $s->is_termination_recommended);

            // Combined calculations
            $totalPercentage = round($tlPercentage + $sanctionPercentage, 2);
            $empTotalDeduction = round($tlDeductionAmount + $sanctionDeductionAmount, 2);
            $netSalary = max(0.00, round($baseSalary - $empTotalDeduction, 2));

            $totalBaseSalary += $baseSalary;
            $totalTlDeduction += $tlDeductionAmount;
            $totalSpDeduction += $sanctionDeductionAmount;
            $totalDeductionsAmount += $empTotalDeduction;
            $totalNetSalary += $netSalary;

            if (($tlPsw1Count + $tlPsw2Count + $tlPsw3Count) > 0 || $tlPercentage > 0) {
                $lateEmployeesCount++;
            }
            if ($activeSanction !== null) {
                $sanctionedEmployeesCount++;
            }
            $totalOnTimeCount += $onTimeCount + $dutyCount;
            $totalDutyCount += $dutyCount;
            $totalLupaCount += $lupaAbsenCount;
            $totalPsw1Count += $psw1Count;
            $totalPsw2Count += $psw2Count;
            $totalPsw3Count += $psw3Count;
            $totalToleranceCount += $toleranceCompensated;
            $totalTl1Count += $tl1Count;
            $totalTl2Count += $tl2Count;
            $totalTl3Count += $tl3Count;
            $totalLeaveCount += $leaveCount;
            $totalAlphaCount += $alphaCount;
            $totalTlPercentage += $tlPercentage;
            $totalSpPercentage += $sanctionPercentage;
            $totalDeductionPercentage += $totalPercentage;

            $overtimeSummary = $overtimeItemsMap[$employee->id] ?? [
                'hours_with_letter' => 0.0,
                'hours_without_letter' => 0.0,
                'total_hours' => 0.0,
                'has_overtime_letter' => false,
                'letter_numbers' => [],
                'overtime_status_label' => '-',
            ];

            if ($overtimeSummary['has_overtime_letter']) {
                $overtimeLetterEmployees[] = [
                    'employee_id' => $employee->id,
                    'employee_code' => $employee->employee_code,
                    'name' => $employee->full_name,
                    'position_name' => $employee->position?->getMasterDisplayName() ?? 'PPNPN',
                    'hours_with_letter' => $overtimeSummary['hours_with_letter'],
                    'letter_numbers' => $overtimeSummary['letter_numbers'],
                ];
            }

            $items[] = [
                'employee_id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->full_name,
                'spk_number' => $employee->spk_number ?? 'SPK-20/WPB.08/PPK/2025',
                'position_code' => $employee->position?->code ?? '-',
                'position_name' => $employee->position?->getMasterDisplayName() ?? 'PPNPN',
                'base_salary' => $baseSalary,
                'default_base_salary' => $defaultBaseSalary,
                'has_salary_override' => $hasSalaryOverride,
                'is_salary_snapshot' => $isSalarySnapshot,
                'salary_notes' => $salaryNotes,
                'total_attendance_days' => $attendances->count(),
                'on_time_count' => $onTimeCount + $dutyCount,
                'duty_count' => $dutyCount,
                'tolerance_count' => $toleranceCount,
                'tolerance_compensated_count' => $toleranceCompensated,
                'tl_1_count' => $tl1Count,
                'tl_2_count' => $tl2Count,
                'tl_3_count' => $tl3Count,
                'psw_1_count' => $psw1Count,
                'psw_2_count' => $psw2Count,
                'psw_3_count' => $psw3Count,
                'tl_psw_1_count' => $tlPsw1Count,
                'tl_psw_2_count' => $tlPsw2Count,
                'tl_psw_3_count' => $tlPsw3Count,
                'lupa_absen_count' => $lupaAbsenCount,
                'lupa_absen_deduction_percentage' => $lupaDeductionPercentage,
                'leave_count' => $leaveCount,
                'alpha_count' => $alphaCount,
                'accumulation_1_tl_percentage' => $tlPercentage,
                'accumulation_1_tl_amount' => $tlDeductionAmount,
                'accumulation_2_sanction_type' => $activeSanction?->sanction_type,
                'accumulation_2_sanction_percentage' => $sanctionPercentage,
                'accumulation_2_sanction_amount' => $sanctionDeductionAmount,
                'total_deduction_percentage' => $totalPercentage,
                'total_potongan_display' => $totalPercentage <= 0.0
                    ? 'NIHIL'
                    : number_format($totalPercentage, 1, ',', '.').'%',
                'total_deduction_amount' => $empTotalDeduction,
                'net_salary' => $netSalary,
                'is_termination_recommended' => $isTermination,
                'overtime_hours_with_letter' => $overtimeSummary['hours_with_letter'],
                'overtime_hours_without_letter' => $overtimeSummary['hours_without_letter'],
                'overtime_total_hours' => $overtimeSummary['total_hours'],
                'has_overtime_letter' => $overtimeSummary['has_overtime_letter'],
                'overtime_letter_numbers' => $overtimeSummary['letter_numbers'],
                'overtime_status_label' => $overtimeSummary['overtime_status_label'],
            ];

            if ($employeeId !== null) {
                $dailyDetails = $attendances->map(function (Attendance $att) use ($baseSalary): array {
                    $isExempted = (bool) ($att->tl_deduction_exempted || $att->is_dispensation);
                    $pct = $isExempted ? 0.0 : (float) $att->deduction_percentage;

                    return [
                        'date' => $att->date ? $att->date->translatedFormat('d M Y') : '-',
                        'status' => (string) $att->status,
                        'tl_category' => (string) $att->tl_category,
                        'check_in_at' => $att->check_in_at ? $att->check_in_at->timezone('Asia/Jakarta')->format('H:i:s').' WIB' : '-',
                        'check_out_at' => $att->check_out_at ? $att->check_out_at->timezone('Asia/Jakarta')->format('H:i:s').' WIB' : '-',
                        'late_minutes' => (int) $att->late_minutes,
                        'deduction_percentage' => $pct,
                        'deduction_amount' => round(($baseSalary * $pct) / 100, 2),
                        'is_exempted' => $isExempted,
                        'notes' => (string) ($att->notes ?? '-'),
                    ];
                })->values()->all();
            }
        }

        $totals = [
            'total_employees' => count($items),
            'late_employees_count' => $lateEmployeesCount,
            'sanctioned_employees_count' => $sanctionedEmployeesCount,
            'total_on_time_count' => $totalOnTimeCount,
            'total_duty_count' => $totalDutyCount,
            'total_lupa_count' => $totalLupaCount,
            'total_tolerance_count' => $totalToleranceCount,
            'total_tl_1_count' => $totalTl1Count,
            'total_tl_2_count' => $totalTl2Count,
            'total_tl_3_count' => $totalTl3Count,
            'total_psw_1_count' => $totalPsw1Count,
            'total_psw_2_count' => $totalPsw2Count,
            'total_psw_3_count' => $totalPsw3Count,
            'total_tl_psw_1_count' => $totalTl1Count + $totalPsw1Count,
            'total_tl_psw_2_count' => $totalTl2Count + $totalPsw2Count,
            'total_tl_psw_3_count' => $totalTl3Count + $totalPsw3Count,
            'total_tl_events' => $totalTl1Count + $totalTl2Count + $totalTl3Count + $totalPsw1Count + $totalPsw2Count + $totalPsw3Count,
            'total_leave_count' => $totalLeaveCount,
            'total_alpha_count' => $totalAlphaCount,
            'total_tl_percentage' => round($totalTlPercentage, 2),
            'total_sp_percentage' => round($totalSpPercentage, 2),
            'total_deduction_percentage' => round($totalDeductionPercentage, 2),
            'total_base_salary' => round($totalBaseSalary, 2),
            'total_tl_deduction' => round($totalTlDeduction, 2),
            'total_sp_deduction' => round($totalSpDeduction, 2),
            'total_deductions_amount' => round($totalDeductionsAmount, 2),
            'total_net_salary' => round($totalNetSalary, 2),
        ];

        $groupedSections = $this->buildTemplatePositionGroups($items);

        return [
            'year' => $year,
            'month' => $month,
            'month_name' => $monthName,
            'period_label' => $periodLabel,
            'cutoff_period_label' => $cutoffPeriodLabel,
            'period_start_date' => $startDate->toDateString(),
            'period_end_date' => $endDate->toDateString(),
            'is_locked' => $isLocked,
            'closing' => $closing,
            'selected_employee_id' => $employeeId,
            'employee_options' => $employeeOptions,
            'daily_details' => $dailyDetails,
            'overtime_letter_employees' => $overtimeLetterEmployees,
            'overtime_totals' => $overtimeRecap['totals'],
            'items' => $items,
            'grouped_sections' => $groupedSections,
            'totals' => $totals,
        ];
    }

    /**
     * Group payroll/recap items into the exact 5 position sections (A-E) from `template/Format Absensi PPNPN.xlsx`.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array{
     *     key: string,
     *     title: string,
     *     tl1_line1: string,
     *     tl1_line2: string,
     *     tl2_line1: string,
     *     tl2_line2: string,
     *     tl3_line: string,
     *     rows: list<array<string, mixed>>
     * }>
     */
    private function buildTemplatePositionGroups(array $items): array
    {
        $definitions = [
            'A' => [
                'key' => 'A',
                'title' => 'A. PRAMUBAKTI',
                'tl1_line1' => '06.31 S.D 07.01 /',
                'tl1_line2' => '17.31 S.D 18.00',
                'tl2_line1' => '07.01 S.D 07.31 /',
                'tl2_line2' => '17.01 S.D 17.31',
                'tl3_line' => '≥ 07.31 DAN ATAU TIDAK MENGISI DAFTAR HADIR / 16.31 S.D 17.01',
                'rows' => [],
            ],
            'B' => [
                'key' => 'B',
                'title' => 'B. SATPAM',
                'tl1_line1' => '07.01 S.D 07.30 /',
                'tl1_line2' => '18.31 S.D 19.00',
                'tl2_line1' => '07.31 S.D 08.00 /',
                'tl2_line2' => '18.01 S.D 18.31',
                'tl3_line' => '≥ 08.01 DAN ATAU TIDAK MENGISI DAFTAR HADIR / 17.31 S.D 18.00',
                'rows' => [],
            ],
            'C' => [
                'key' => 'C',
                'title' => 'C. SUPIR',
                'tl1_line1' => '07.01 S.D 07.30 /',
                'tl1_line2' => '17.31 S.D 17.59',
                'tl2_line1' => '07.31 S.D 08.00 /',
                'tl2_line2' => '17.01 S.D 17.30',
                'tl3_line' => '≥ 08.01 DAN ATAU TIDAK MENGISI DAFTAR HADIR / 16.31 S.D 17.00',
                'rows' => [],
            ],
            'D' => [
                'key' => 'D',
                'title' => 'D. TEKNISI KOMPUTER, JARINGAN DAN LISTRIK',
                'tl1_line1' => '07.01 S.D 07.30 /',
                'tl1_line2' => '17.31 S.D 17.59',
                'tl2_line1' => '07.31 S.D 08.00 /',
                'tl2_line2' => '17.01 S.D 17.30',
                'tl3_line' => '≥ 08.01 DAN ATAU TIDAK MENGISI DAFTAR HADIR / 16.31 S.D 17.00',
                'rows' => [],
            ],
            'E' => [
                'key' => 'E',
                'title' => 'E. SEKRETARIS',
                'tl1_line1' => '07.01 S.D 07.30 /',
                'tl1_line2' => '17.31 S.D 17.59',
                'tl2_line1' => '07.31 S.D 08.00 /',
                'tl2_line2' => '17.01 S.D 17.30',
                'tl3_line' => '≥ 08.01 DAN ATAU TIDAK MENGISI DAFTAR HADIR / 16.31 S.D 17.00',
                'rows' => [],
            ],
        ];

        foreach ($items as $item) {
            $groupKey = match ($item['position_code']) {
                'OB' => 'A',
                'SECURITY_DAY', 'SECURITY_NIGHT' => 'B',
                'DRIVER' => 'C',
                'TECHNICIAN' => 'D',
                default => 'E',
            };

            $definitions[$groupKey]['rows'][] = $item;
        }

        $rowNumber = 1;
        foreach ($definitions as $key => $section) {
            foreach ($section['rows'] as $idx => $row) {
                $definitions[$key]['rows'][$idx]['row_number'] = $rowNumber++;
            }
        }

        return array_values($definitions);
    }

    /**
     * Build the full 22-21 daily attendance matrix & timestamp diagnostics matching Sheets `Rekap absen` & `datang pulang`.
     *
     * @return array{
     *     cutoff_label: string,
     *     start_date: string,
     *     end_date: string,
     *     total_days: int,
     *     dates: list<array<string, mixed>>,
     *     month_spans: list<array{label: string, col_count: int}>,
     *     satpam_rows: list<array<string, mixed>>,
     *     non_satpam_rows: list<array<string, mixed>>,
     *     all_rows: list<array<string, mixed>>
     * }
     */
    public function buildDailyRecapData(int $year, int $month, ?int $employeeId = null): array
    {
        $range = $this->getPeriodDateRange($year, $month);
        $startDate = $range['start_date'];
        $endDate = $range['end_date'];
        $todayWib = Carbon::now('Asia/Jakarta')->startOfDay();

        /** @var IndonesianHolidayCalendarService $holidayService */
        $holidayService = app(IndonesianHolidayCalendarService::class);
        $startMonthHolidays = $holidayService->getMonthHolidayEntries($startDate->year, $startDate->month);
        $endMonthHolidays = $holidayService->getMonthHolidayEntries($endDate->year, $endDate->month);

        $dates = [];
        $monthSpans = [];
        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            $mShort = self::SHORT_MONTH_NAMES[$cursor->month] ?? strtoupper($cursor->format('M'));
            $holidayMap = ($cursor->year === $startDate->year && $cursor->month === $startDate->month)
                ? $startMonthHolidays
                : $endMonthHolidays;
            $holidayEntry = $holidayMap[$cursor->day] ?? null;
            $isWeekend = $cursor->isWeekend();
            $isNationalHoliday = (bool) ($holidayEntry['is_national_holiday'] ?? false);
            $isCollectiveLeave = (bool) ($holidayEntry['is_collective_leave'] ?? false);
            $isHoliday = $isWeekend || $isNationalHoliday || $isCollectiveLeave;

            $dates[] = [
                'date' => $cursor->toDateString(),
                'day' => $cursor->day,
                'month' => $cursor->month,
                'year' => $cursor->year,
                'month_short' => $mShort,
                'day_short' => $cursor->copy()->locale('id')->translatedFormat('D'),
                'is_weekend' => $isWeekend,
                'is_national_holiday' => $isNationalHoliday,
                'is_collective_leave' => $isCollectiveLeave,
                'is_holiday' => $isHoliday,
                'holiday_name' => $holidayEntry['name'] ?? null,
            ];

            $lastSpanIdx = count($monthSpans) - 1;
            if ($lastSpanIdx >= 0 && $monthSpans[$lastSpanIdx]['label'] === $mShort) {
                $monthSpans[$lastSpanIdx]['col_count']++;
            } else {
                $monthSpans[] = ['label' => $mShort, 'col_count' => 1];
            }

            $cursor->addDay();
        }

        $employeeQuery = Employee::with(['position'])
            ->where('is_active', true)
            ->orderBy('id', 'asc');
        if ($employeeId !== null) {
            $employeeQuery->where('id', $employeeId);
        }
        $employees = $employeeQuery->get();

        $attendances = Attendance::query()
            ->whereIn('employee_id', $employees->pluck('id')->all())
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('date', 'asc')
            ->get()
            ->groupBy('employee_id');

        $calcService = app(AttendanceCalculationService::class);
        $satpamRows = [];
        $nonSatpamRows = [];
        $allRows = [];

        foreach ($employees as $employee) {
            $posCode = (string) ($employee->position?->code ?? '');
            $isSecurity = (bool) $employee->position?->isSecurity();
            $empAtts = ($attendances->get($employee->id, collect()))
                ->keyBy(fn (Attendance $a): string => $a->date?->toDateString() ?? '');

            $reqMinutes = match ($posCode) {
                'OB' => 690, // 11.5 jam (06:30 - 18:00 sesuai template)
                'SECURITY_DAY', 'SECURITY_NIGHT' => 720, // 12 jam (07:00 - 19:00)
                default => 660, // 11 jam (07:00 - 18:00)
            };

            $cells = [];
            $pCount = 0;
            $mCount = 0;
            $workDays = 0;
            $holidayDays = 0;
            $presentDays = 0;
            $dutyDays = 0;
            $permitDays = 0;
            $leaveDays = 0;
            $sickDays = 0;
            $alphaDays = 0;
            $lupaDays = 0;
            $tlPsw1 = 0;
            $tlPsw2 = 0;
            $tlPsw3 = 0;

            foreach ($dates as $d) {
                $dateStr = $d['date'];
                /** @var Attendance|null $att */
                $att = $empAtts->get($dateStr);
                $code = '';
                $checkInHm = null;
                $checkOutHm = null;
                $workMinutes = null;
                $sufficiency = '';
                $telatFlag = '';
                $pswFlag = '';
                $overtimeMinutes = null;

                if ($att) {
                    $checkInWib = $att->check_in_at?->timezone('Asia/Jakarta');
                    $checkOutWib = $att->check_out_at?->timezone('Asia/Jakarta');
                    $checkInHm = $checkInWib?->format('H:i');
                    $checkOutHm = $checkOutWib?->format('H:i');

                    if ($checkInWib && $checkOutWib) {
                        $workMinutes = max(0, (int) $checkInWib->diffInMinutes($checkOutWib, false));
                        $sufficiency = $workMinutes >= $reqMinutes ? 'cekap' : 'kurang';
                        $overtimeMinutes = max(0, $workMinutes - $reqMinutes);
                    }

                    $telatFlag = $att->tl_category !== Attendance::TL_NONE ? 'cek' : ($checkInWib ? 'aman' : '');
                    $pswCat = (string) ($att->psw_category ?? Attendance::PSW_NONE);
                    if (
                        $pswCat === Attendance::PSW_NONE
                        && ($att->check_out_status === Attendance::CHECK_OUT_PSW || (int) $att->early_leave_minutes > 0 || $att->status === Attendance::STATUS_EARLY_LEAVE)
                    ) {
                        $pswCat = $calcService->classifyPswFromMinutes(max(1, (int) $att->early_leave_minutes))['psw_category'];
                    }
                    $pswFlag = $pswCat !== Attendance::PSW_NONE ? 'cek' : ($checkOutWib ? 'aman' : '');

                    if ($att->status === Attendance::STATUS_DUTY) {
                        $code = 'ST';
                        $dutyDays++;
                        $presentDays++;
                        $sufficiency = 'cekap';
                        $telatFlag = 'aman';
                        $pswFlag = 'aman';
                    } elseif ($att->status === Attendance::STATUS_LEAVE) {
                        $code = 'C';
                        $leaveDays++;
                    } elseif ($att->status === Attendance::STATUS_PERMIT) {
                        $code = 'I';
                        $permitDays++;
                    } elseif ($att->status === Attendance::STATUS_SICK) {
                        $code = 'S';
                        $sickDays++;
                    } elseif ($att->status === Attendance::STATUS_ALPHA) {
                        $code = 'A';
                        $alphaDays++;
                        $tlPsw3++;
                    } elseif ($att->tl_category === Attendance::TL_3 && ! $att->tl_deduction_exempted && ! $att->is_dispensation) {
                        $code = 'TL3';
                        $presentDays++;
                        $tlPsw3++;
                    } elseif ($pswCat === Attendance::PSW_3 && ! $att->tl_deduction_exempted && ! $att->is_dispensation) {
                        $code = 'PSW3';
                        $presentDays++;
                        $tlPsw3++;
                    } elseif ($att->tl_category === Attendance::TL_2 && ! $att->tl_deduction_exempted && ! $att->is_dispensation) {
                        $code = 'TL2';
                        $presentDays++;
                        $tlPsw2++;
                    } elseif ($pswCat === Attendance::PSW_2 && ! $att->tl_deduction_exempted && ! $att->is_dispensation) {
                        $code = 'PSW2';
                        $presentDays++;
                        $tlPsw2++;
                    } elseif ($att->tl_category === Attendance::TL_1 && ! $att->tl_deduction_exempted && ! $att->is_dispensation) {
                        $code = 'TL1';
                        $presentDays++;
                        $tlPsw1++;
                    } elseif ($pswCat === Attendance::PSW_1 && ! $att->tl_deduction_exempted && ! $att->is_dispensation) {
                        $code = 'PSW1';
                        $presentDays++;
                        $tlPsw1++;
                    } elseif (
                        $att->date !== null
                        && $att->date->lt($todayWib)
                        && (($att->check_in_at === null) xor ($att->check_out_at === null))
                        && ! $att->tl_deduction_exempted
                        && ! $att->is_dispensation
                    ) {
                        $code = 'L';
                        $lupaDays++;
                        $presentDays++;
                    } elseif ($isSecurity) {
                        $isNight = $att->shift_type === Attendance::SHIFT_SECURITY_NIGHT;
                        $code = $isNight ? 'M' : 'P';
                        $isNight ? $mCount++ : $pCount++;
                        $presentDays++;
                    } else {
                        $code = 'h';
                        $presentDays++;
                    }
                }

                if ($code === '') {
                    if ($d['is_holiday']) {
                        $holidayDays++;
                    }
                } else {
                    $workDays++;
                }

                $cells[$dateStr] = [
                    'code' => $code,
                    'check_in_hm' => $checkInHm,
                    'check_out_hm' => $checkOutHm,
                    'work_minutes' => $workMinutes,
                    'sufficiency' => $sufficiency,
                    'telat_flag' => $telatFlag,
                    'psw_flag' => $pswFlag,
                    'overtime_minutes' => $overtimeMinutes,
                ];
            }

            $rowPayload = [
                'employee_id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->full_name,
                'name_upper' => mb_strtoupper($employee->full_name),
                'position_code' => $posCode,
                'position_name' => $employee->position?->getMasterDisplayName() ?? 'PPNPN',
                'is_security' => $isSecurity,
                'cells' => $cells,
                'p_count' => $pCount,
                'm_count' => $mCount,
                'work_days' => $workDays,
                'holiday_days' => $holidayDays,
                'present_days' => $presentDays,
                'duty_days' => $dutyDays,
                'permit_days' => $permitDays,
                'leave_days' => $leaveDays,
                'sick_days' => $sickDays,
                'alpha_days' => $alphaDays,
                'lupa_days' => $lupaDays,
                'tl_psw_1' => $tlPsw1,
                'tl_psw_2' => $tlPsw2,
                'tl_psw_3' => $tlPsw3,
            ];

            $allRows[] = $rowPayload;
            if ($isSecurity) {
                $satpamRows[] = $rowPayload;
            } else {
                $nonSatpamRows[] = $rowPayload;
            }
        }

        // Order non-satpam rows to follow template sections A, C, D, E
        usort($nonSatpamRows, function (array $a, array $b): int {
            $order = ['OB' => 1, 'DRIVER' => 2, 'TECHNICIAN' => 3, 'RECEPTIONIST' => 4];
            $rankA = $order[$a['position_code']] ?? 5;
            $rankB = $order[$b['position_code']] ?? 5;

            return $rankA !== $rankB ? ($rankA <=> $rankB) : ($a['employee_id'] <=> $b['employee_id']);
        });

        return [
            'cutoff_label' => $range['cutoff_label'],
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'total_days' => count($dates),
            'dates' => $dates,
            'month_spans' => $monthSpans,
            'satpam_rows' => $satpamRows,
            'non_satpam_rows' => $nonSatpamRows,
            'all_rows' => $allRows,
        ];
    }

    /**
     * Lock and close a monthly period, capturing full payroll snapshots and logging to audit trail.
     */
    public function closePeriod(int $year, int $month, User $user, ?string $notes = null): MonthlyPeriodClosing
    {
        $existing = MonthlyPeriodClosing::getPeriod($year, $month);

        if ($existing && $existing->is_locked) {
            throw new DomainException("Periode {$year}-{$month} sudah dalam status terkunci.");
        }

        $payrollData = $this->getPayrollData($year, $month);
        $totals = $payrollData['totals'];

        return DB::transaction(function () use ($year, $month, $user, $notes, $payrollData, $totals): MonthlyPeriodClosing {
            foreach ($payrollData['items'] as $item) {
                EmployeeMonthlySalary::updateOrCreate(
                    [
                        'employee_id' => $item['employee_id'],
                        'period_year' => $year,
                        'period_month' => $month,
                    ],
                    [
                        'base_salary' => $item['base_salary'],
                        'is_snapshot' => true,
                        'notes' => $item['salary_notes'] ?: "Snapshot resmi penutupan periode {$payrollData['period_label']}",
                        'updated_by' => $user->id,
                    ]
                );
            }

            $closing = MonthlyPeriodClosing::updateOrCreate(
                [
                    'period_year' => $year,
                    'period_month' => $month,
                ],
                [
                    'is_locked' => true,
                    'closed_by_admin_id' => $user->id,
                    'closed_at' => Carbon::now('Asia/Jakarta'),
                    'total_employees_processed' => $totals['total_employees'],
                    'total_base_salary' => $totals['total_base_salary'],
                    'total_deductions_amount' => $totals['total_deductions_amount'],
                    'total_net_salary' => $totals['total_net_salary'],
                    'notes' => $notes,
                ]
            );

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'MONTHLY_PERIOD_CLOSED',
                'entity_type' => MonthlyPeriodClosing::class,
                'entity_id' => $closing->id,
                'new_values' => [
                    'year' => $year,
                    'month' => $month,
                    'totals' => $totals,
                    'notes' => $notes,
                ],
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'created_at' => Carbon::now('Asia/Jakarta'),
            ]);

            return $closing;
        });
    }

    /**
     * Update an employee's base salary for a specific open monthly period, optionally applying it
     * as their new default salary going forward while snapshotting prior months so history stays intact.
     *
     * @throws AuthorizationException|DomainException
     */
    public function updateEmployeeMonthlySalary(
        Employee $employee,
        int $year,
        int $month,
        float $newBaseSalary,
        bool $applyAsDefault,
        ?string $notes,
        User $actor
    ): EmployeeMonthlySalary {
        if (! $actor->hasRole('admin')) {
            throw new AuthorizationException('Hanya Admin yang berwenang mengubah gaji pokok pada Kalkulator Rekapitulasi.');
        }

        if (MonthlyPeriodClosing::isPeriodLocked($year, $month)) {
            throw new DomainException('Periode ini sudah terkunci (READ ONLY). Buka kunci periode terlebih dahulu untuk mengubah gaji.');
        }

        if ($newBaseSalary <= 0) {
            throw new DomainException('Nominal gaji pokok harus lebih besar dari Rp 0.');
        }

        $cleanSalary = round($newBaseSalary, 2);
        $cleanNotes = trim((string) $notes) !== '' ? trim((string) $notes) : null;

        return DB::transaction(function () use ($employee, $year, $month, $cleanSalary, $applyAsDefault, $cleanNotes, $actor): EmployeeMonthlySalary {
            $oldDefaultSalary = (float) ($employee->base_salary ?? 0.00);
            $existingRecord = EmployeeMonthlySalary::query()
                ->where('employee_id', $employee->id)
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->first();
            $oldPeriodSalary = $existingRecord ? (float) $existingRecord->base_salary : $oldDefaultSalary;

            if ($applyAsDefault && $oldDefaultSalary > 0 && abs($oldDefaultSalary - $cleanSalary) > 0.001) {
                $this->preservePriorPeriodSalariesBeforeDefaultChange($employee, $year, $month, $oldDefaultSalary, $actor);

                $employee->update([
                    'base_salary' => $cleanSalary,
                ]);
            }

            $record = EmployeeMonthlySalary::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'period_year' => $year,
                    'period_month' => $month,
                ],
                [
                    'base_salary' => $cleanSalary,
                    'is_snapshot' => false,
                    'notes' => $cleanNotes,
                    'updated_by' => $actor->id,
                ]
            );

            AuditLog::create([
                'user_id' => $actor->id,
                'action' => 'EMPLOYEE_MONTHLY_SALARY_UPDATED',
                'entity_type' => EmployeeMonthlySalary::class,
                'entity_id' => $record->id,
                'old_values' => [
                    'employee_id' => $employee->id,
                    'period_year' => $year,
                    'period_month' => $month,
                    'period_base_salary' => $oldPeriodSalary,
                    'default_base_salary' => $oldDefaultSalary,
                ],
                'new_values' => [
                    'employee_id' => $employee->id,
                    'period_year' => $year,
                    'period_month' => $month,
                    'period_base_salary' => $cleanSalary,
                    'default_base_salary' => $applyAsDefault ? $cleanSalary : $oldDefaultSalary,
                    'apply_as_default' => $applyAsDefault,
                    'notes' => $cleanNotes,
                ],
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'created_at' => Carbon::now('Asia/Jakarta'),
            ]);

            return $record;
        });
    }

    /**
     * Remove a period-specific salary override on an open month so the employee falls back to master base_salary.
     *
     * @throws AuthorizationException|DomainException
     */
    public function resetEmployeeMonthlySalary(Employee $employee, int $year, int $month, User $actor): bool
    {
        if (! $actor->hasRole('admin')) {
            throw new AuthorizationException('Hanya Admin yang berwenang mengatur ulang gaji periode.');
        }

        if (MonthlyPeriodClosing::isPeriodLocked($year, $month)) {
            throw new DomainException('Periode ini sudah terkunci (READ ONLY) dan tidak dapat diubah.');
        }

        $record = EmployeeMonthlySalary::query()
            ->where('employee_id', $employee->id)
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->first();

        if (! $record) {
            return false;
        }

        $oldValues = [
            'employee_id' => $employee->id,
            'period_year' => $year,
            'period_month' => $month,
            'base_salary' => (float) $record->base_salary,
            'notes' => $record->notes,
        ];

        $record->delete();

        AuditLog::create([
            'user_id' => $actor->id,
            'action' => 'EMPLOYEE_MONTHLY_SALARY_RESET',
            'entity_type' => Employee::class,
            'entity_id' => $employee->id,
            'old_values' => $oldValues,
            'new_values' => [
                'employee_id' => $employee->id,
                'period_year' => $year,
                'period_month' => $month,
                'fallback_default_salary' => (float) $employee->base_salary,
            ],
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return true;
    }

    /**
     * Snapshot prior months with the employee's old default salary before changing `employees.base_salary`,
     * guaranteeing earlier months never drift when salary changes for an upcoming month.
     */
    private function preservePriorPeriodSalariesBeforeDefaultChange(
        Employee $employee,
        int $targetYear,
        int $targetMonth,
        float $oldDefaultSalary,
        User $actor
    ): void {
        $targetStart = Carbon::createFromDate($targetYear, $targetMonth, 1, 'Asia/Jakarta')->startOfDay();
        $periods = [];

        // Always protect the immediately preceding month
        $prevMonth = $targetStart->copy()->subMonth();
        $periods[$prevMonth->format('Y-m')] = [(int) $prevMonth->year, (int) $prevMonth->month];

        // Protect any earlier period recorded in monthly_period_closings
        $priorClosings = MonthlyPeriodClosing::query()
            ->where(function ($query) use ($targetYear, $targetMonth): void {
                $query->where('period_year', '<', $targetYear)
                    ->orWhere(function ($q) use ($targetYear, $targetMonth): void {
                        $q->where('period_year', $targetYear)
                            ->where('period_month', '<', $targetMonth);
                    });
            })
            ->get(['period_year', 'period_month']);

        foreach ($priorClosings as $closing) {
            $key = sprintf('%04d-%02d', $closing->period_year, $closing->period_month);
            $periods[$key] = [(int) $closing->period_year, (int) $closing->period_month];
        }

        // Protect any earlier month where this employee already has attendance records
        $priorAttendanceDates = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('date', '<', $targetStart->toDateString())
            ->pluck('date');

        foreach ($priorAttendanceDates as $attDate) {
            if (! $attDate) {
                continue;
            }
            $parsed = Carbon::parse($attDate, 'Asia/Jakarta');
            $key = $parsed->format('Y-m');
            $periods[$key] = [(int) $parsed->year, (int) $parsed->month];
        }

        foreach ($periods as [$py, $pm]) {
            EmployeeMonthlySalary::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'period_year' => $py,
                    'period_month' => $pm,
                ],
                [
                    'base_salary' => $oldDefaultSalary,
                    'is_snapshot' => true,
                    'notes' => 'Snapshot otomatis sebelum pembaruan gaji pokok default',
                    'updated_by' => $actor->id,
                ]
            );
        }
    }

    /**
     * Re-open an already locked period with mandatory official reason and audit trail.
     * Restricted strictly to Super Admin.
     */
    public function reopenPeriod(int $year, int $month, User $user, string $reason): MonthlyPeriodClosing
    {
        if (! $user->hasRole('admin')) {
            throw new AuthorizationException('Hanya Super Admin yang berwenang membuka kunci periode bulanan.');
        }

        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new DomainException('Alasan pembukaan kunci periode wajib diisi dengan jelas (minimal 5 karakter).');
        }

        $closing = MonthlyPeriodClosing::getPeriod($year, $month);

        if (! $closing || ! $closing->is_locked) {
            throw new DomainException("Periode {$year}-{$month} tidak dalam status terkunci.");
        }

        $closing->update([
            'is_locked' => false,
            'reopened_by_admin_id' => $user->id,
            'reopened_at' => Carbon::now('Asia/Jakarta'),
            'reopen_reason' => $reason,
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'MONTHLY_PERIOD_REOPENED',
            'entity_type' => MonthlyPeriodClosing::class,
            'entity_id' => $closing->id,
            'old_values' => [
                'is_locked' => true,
            ],
            'new_values' => [
                'is_locked' => false,
                'reopen_reason' => $reason,
                'reopened_by' => $user->id,
            ],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return $closing;
    }
}
