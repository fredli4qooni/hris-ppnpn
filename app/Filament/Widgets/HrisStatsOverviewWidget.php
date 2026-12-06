<?php

namespace App\Filament\Widgets;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\ViolationSanction;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class HrisStatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $today = now('Asia/Jakarta')->toDateString();

        $activeEmployees = Employee::where('is_active', true)->count();
        $attendancesToday = Attendance::whereDate('date', $today)->count();
        $pendingLeaves = LeaveRequest::whereIn('status', [
            LeaveRequest::STATUS_PENDING_SUPERVISOR,
            LeaveRequest::STATUS_PENDING_ATASAN,
        ])->count();
        $activeSanctions = ViolationSanction::where('is_active', true)->count();

        return [
            Stat::make('Pegawai PPNPN Aktif', "{$activeEmployees} Personil")
                ->description('Personil PPNPN terdaftar aktif')
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('primary')
                ->extraAttributes(['class' => 'djpb-stat-card djpb-stat-primary'])
                ->url(route('filament.admin.resources.employees.index')),

            Stat::make('Presensi Hari Ini', "{$attendancesToday} Kehadiran")
                ->description('Kehadiran terverifikasi hari ini')
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->extraAttributes(['class' => 'djpb-stat-card djpb-stat-success']),

            Stat::make('Pengajuan Cuti / Izin Pending', "{$pendingLeaves} Permohonan")
                ->description('Menunggu persetujuan atasan')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color($pendingLeaves > 0 ? 'warning' : 'gray')
                ->extraAttributes(['class' => 'djpb-stat-card djpb-stat-warning'])
                ->url(route('filament.admin.resources.leave-requests.index')),

            Stat::make('Sanksi & SPK Aktif', "{$activeSanctions} Kasus")
                ->description('Penegakan disiplin berlaku')
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->color($activeSanctions > 0 ? 'danger' : 'success')
                ->extraAttributes(['class' => 'djpb-stat-card '.($activeSanctions > 0 ? 'djpb-stat-danger' : 'djpb-stat-success')])
                ->url(route('filament.admin.resources.violation-sanctions.index')),
        ];
    }
}
