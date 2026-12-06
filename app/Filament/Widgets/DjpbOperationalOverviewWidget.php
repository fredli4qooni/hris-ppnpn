<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OvertimeRequests\OvertimeRequestResource;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use App\Models\MonthlyPeriodClosing;
use App\Models\OvertimeMasterOrder;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\IndonesianHolidayCalendarService;
use Carbon\Carbon;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class DjpbOperationalOverviewWidget extends Widget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.djpb-operational-overview-widget';

    /**
     * Gather live operational queues, recent submissions, and national calendar highlights.
     *
     * @return array<string, mixed>
     */
    public function getOverviewData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        $now = Carbon::now('Asia/Jakarta');
        $year = (int) $now->year;
        $month = (int) $now->month;
        $monthName = MonthlyPeriodClosing::MONTH_NAMES[$month] ?? $now->translatedFormat('F');

        $pendingOvertimeCount = OvertimeRequest::query()
            ->where('status', OvertimeRequest::STATUS_SUBMITTED)
            ->count();

        $pendingLeaveCount = LeaveRequest::query()
            ->whereIn('status', [
                LeaveRequest::STATUS_PENDING_SUPERVISOR,
                LeaveRequest::STATUS_PENDING_ATASAN,
            ])
            ->count();

        $pendingCorrectionsCount = AttendanceCorrection::query()
            ->where('status', AttendanceCorrection::STATUS_PENDING)
            ->count();

        $pendingFallbacksCount = Attendance::query()
            ->where('is_fallback', true)
            ->where('fallback_status', Attendance::FALLBACK_PENDING)
            ->count();

        $isCurrentPeriodLocked = MonthlyPeriodClosing::isPeriodLocked($year, $month);

        $masterOrder = OvertimeMasterOrder::query()
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->first();

        $recentOvertimes = OvertimeRequest::with(['items.employee', 'proposer'])
            ->latest('id')
            ->limit(4)
            ->get()
            ->map(function (OvertimeRequest $req): array {
                $empNames = $req->items
                    ->map(fn ($item): ?string => $item->employee?->full_name)
                    ->filter()
                    ->values()
                    ->all();

                return [
                    'category' => 'Lembur',
                    'title' => $req->getDisplayCode(),
                    'subtitle' => count($empNames) > 0 ? implode(', ', array_slice($empNames, 0, 2)).(count($empNames) > 2 ? ' +'.(count($empNames) - 2).' lainnya' : '') : ($req->proposer?->name ?? '-'),
                    'date_label' => $req->getDateRangeLabel(),
                    'status_label' => $req->getStatusLabel(),
                    'status_tone' => match ($req->status) {
                        OvertimeRequest::STATUS_APPROVED => 'emerald',
                        OvertimeRequest::STATUS_SUBMITTED => 'blue',
                        OvertimeRequest::STATUS_RETURNED => 'amber',
                        OvertimeRequest::STATUS_REJECTED, OvertimeRequest::STATUS_CANCELLED => 'rose',
                        default => 'slate',
                    },
                    'url' => OvertimeRequestResource::getUrl('view', ['record' => $req]),
                ];
            })
            ->all();

        $calendarService = app(IndonesianHolidayCalendarService::class);
        $holidayEntries = $calendarService->getMonthHolidayEntries($year, $month);
        $calendar = $calendarService->buildMonthCalendar($year, $month, $holidayEntries);

        return [
            'period_label' => "{$monthName} {$year}",
            'year' => $year,
            'month' => $month,
            'month_name' => $monthName,
            'can_manage_closing' => (bool) ($user && ($user->hasRole('admin') || $user->hasRole('atasan'))),
            'queues' => [
                'overtime' => $pendingOvertimeCount,
                'leaves' => $pendingLeaveCount,
                'corrections_and_fallbacks' => $pendingCorrectionsCount + $pendingFallbacksCount,
                'is_period_locked' => $isCurrentPeriodLocked,
            ],
            'master_order' => $masterOrder,
            'recent_overtimes' => $recentOvertimes,
            'month_holidays' => $calendar['month_holidays'],
            'calendar_summary' => $calendar['summary'],
        ];
    }
}
