<?php

namespace App\Filament\Pages;

use App\Filament\Resources\OvertimeRequests\OvertimeRequestResource;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\MonthlyPeriodClosing;
use App\Models\User;
use App\Services\IndonesianHolidayCalendarService;
use App\Services\OvertimeService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class OvertimeRecapPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static \UnitEnum|string|null $navigationGroup = 'Manajemen Lembur';

    protected static ?string $navigationLabel = 'Rekap & Kalender Lembur';

    protected static ?string $title = 'Rekapitulasi & Kalender Lembur PPNPN';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.overtime-recap-page';

    public int $selectedYear;

    public int $selectedMonth;

    public ?int $selectedEmployeeId = null;

    public string $selectedFilter = 'all';

    public TemporaryUploadedFile|string|null $sptplAttachment = null;

    public function clearSptplAttachment(): void
    {
        $this->sptplAttachment = null;
    }

    public function mount(): void
    {
        $this->selectedYear = (int) request('year', now('Asia/Jakarta')->year);
        $this->selectedMonth = (int) request('month', now('Asia/Jakarta')->month);
        $reqEmp = request('employee_id');
        $this->selectedEmployeeId = is_numeric($reqEmp) && (int) $reqEmp > 0 ? (int) $reqEmp : null;
        $reqFilter = (string) request('filter', 'all');
        $this->selectedFilter = in_array($reqFilter, ['all', 'potential', 'with_letter'], true) ? $reqFilter : 'all';

        if ($this->selectedMonth < 1 || $this->selectedMonth > 12) {
            $this->selectedMonth = now('Asia/Jakarta')->month;
        }
    }

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return (bool) ($user && ($user->hasRole('admin') || $user->hasRole('atasan') || $user->hasRole('supervisor')));
    }

    public function canCreateSptpl(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return (bool) ($user && ($user->hasRole('admin') || $user->hasRole('supervisor') || $user->hasRole('atasan')));
    }

    public function canApproveDirectly(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return (bool) ($user && ($user->hasRole('admin') || $user->hasRole('atasan')));
    }

    public function isPeriodLocked(): bool
    {
        return MonthlyPeriodClosing::isPeriodLocked($this->selectedYear, $this->selectedMonth);
    }

    /**
     * Livewire action allowing Supervisor/Admin/Atasan to convert a verified employee Attendance
     * record (initiative overtime without prior schedule) directly into an official SPTPL.
     *
     * @return array{
     *     ok: bool,
     *     message: string,
     *     warning: ?string,
     *     code: ?string,
     *     status_label: ?string,
     *     view_url: ?string
     * }
     */
    public function createSptplFromAttendance(
        int $attendanceId,
        string $startTime,
        string $endTime,
        string $description,
        bool $submitImmediately = true,
        bool $approveImmediately = false
    ): array {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $this->canCreateSptpl()) {
            return [
                'ok' => false,
                'message' => 'Anda tidak memiliki kewenangan membuat Surat Tugas Lembur (SPTPL).',
                'warning' => null,
                'code' => null,
                'status_label' => null,
                'view_url' => null,
            ];
        }

        $attendance = Attendance::with(['employee', 'position'])->find($attendanceId);
        if (! $attendance) {
            return [
                'ok' => false,
                'message' => 'Data presensi pegawai tidak ditemukan.',
                'warning' => null,
                'code' => null,
                'status_label' => null,
                'view_url' => null,
            ];
        }

        $attachmentPath = null;

        try {
            if ($this->sptplAttachment instanceof TemporaryUploadedFile) {
                $this->validate(
                    [
                        'sptplAttachment' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                    ],
                    [
                        'sptplAttachment.mimes' => 'Format lampiran surat harus berupa PDF, JPG, atau PNG.',
                        'sptplAttachment.max' => 'Ukuran file lampiran surat maksimal 5 MB.',
                    ]
                );

                $stored = $this->sptplAttachment->store('overtime/attachments', 'public');
                $attachmentPath = is_string($stored) ? $stored : null;
            }

            $result = app(OvertimeService::class)->createSptplFromAttendance(
                $user,
                $attendance,
                $startTime,
                $endTime,
                $description,
                $submitImmediately,
                $attachmentPath,
                $approveImmediately
            );
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Data pengajuan SPTPL belum valid.';

            return [
                'ok' => false,
                'message' => (string) $firstMessage,
                'warning' => null,
                'code' => null,
                'status_label' => null,
                'view_url' => null,
            ];
        } catch (AuthorizationException $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'warning' => null,
                'code' => null,
                'status_label' => null,
                'view_url' => null,
            ];
        }

        $this->sptplAttachment = null;

        $created = $result['request'];
        $warning = $result['spkl_warning'];
        $viewUrl = OvertimeRequestResource::getUrl('view', ['record' => $created]);
        $empName = $attendance->employee?->full_name ?? 'Pegawai';
        $actionLabel = match (true) {
            $approveImmediately && $this->canApproveDirectly() => 'dibuat & langsung disetujui menjadi SPTPL resmi',
            $submitImmediately => 'dibuat & diajukan ke Atasan',
            default => 'disimpan sebagai Draf',
        };

        $notif = Notification::make()
            ->title("SPTPL berhasil {$actionLabel}")
            ->body("Surat lembur {$created->getDisplayCode()} untuk {$empName}".($warning ? ". Pengingat: {$warning}" : '.'))
            ->actions([
                Action::make('view_sptpl')
                    ->label('Lihat SPTPL')
                    ->url($viewUrl)
                    ->button(),
            ]);

        if ($warning) {
            $notif->warning();
        } else {
            $notif->success();
        }
        $notif->send();

        return [
            'ok' => true,
            'message' => "SPTPL {$created->getDisplayCode()} berhasil {$actionLabel}.",
            'warning' => $warning,
            'code' => $created->getDisplayCode(),
            'status_label' => $created->getStatusLabel(),
            'view_url' => $viewUrl,
        ];
    }

    /**
     * Batch Livewire action allowing Admin/Supervisor to convert multiple selected
     * potential-overtime attendance records into official SPTPLs at once.
     *
     * @param  list<int|string>  $attendanceIds
     * @return array{ok: bool, message: string, created_count: int}
     */
    public function createBatchSptplFromAttendances(
        array $attendanceIds,
        string $description,
        bool $submitImmediately = true,
        bool $approveImmediately = false
    ): array {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $this->canCreateSptpl()) {
            return [
                'ok' => false,
                'message' => 'Anda tidak memiliki kewenangan menerbitkan Surat Tugas Lembur (SPTPL).',
                'created_count' => 0,
            ];
        }

        $attachmentPath = null;

        try {
            if ($this->sptplAttachment instanceof TemporaryUploadedFile) {
                $this->validate(
                    [
                        'sptplAttachment' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                    ],
                    [
                        'sptplAttachment.mimes' => 'Format lampiran surat harus berupa PDF, JPG, atau PNG.',
                        'sptplAttachment.max' => 'Ukuran file lampiran surat maksimal 5 MB.',
                    ]
                );

                $stored = $this->sptplAttachment->store('overtime/attachments', 'public');
                $attachmentPath = is_string($stored) ? $stored : null;
            }

            $result = app(OvertimeService::class)->createBatchSptplFromAttendances(
                $user,
                array_map('intval', $attendanceIds),
                $description,
                $submitImmediately,
                $attachmentPath,
                $approveImmediately
            );
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Data penerbitan SPTPL massal belum valid.';

            return [
                'ok' => false,
                'message' => (string) $firstMessage,
                'created_count' => 0,
            ];
        } catch (AuthorizationException $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'created_count' => 0,
            ];
        }

        $this->sptplAttachment = null;

        $count = $result['created_count'];
        $actionLabel = match (true) {
            $approveImmediately && $this->canApproveDirectly() => 'dibuat & langsung disetujui menjadi SPTPL resmi',
            $submitImmediately => 'dibuat & diajukan ke Atasan',
            default => 'disimpan sebagai Draf',
        };
        $skippedSuffix = $result['skipped_messages'] !== []
            ? ' ('.count($result['skipped_messages']).' dilewati).'
            : '.';

        Notification::make()
            ->title("{$count} SPTPL berhasil {$actionLabel}")
            ->body("Penerbitan surat tugas lembur kelipatan 1 jam untuk {$count} data presensi selesai{$skippedSuffix}")
            ->success()
            ->send();

        return [
            'ok' => true,
            'message' => "{$count} SPTPL berhasil {$actionLabel}{$skippedSuffix}",
            'created_count' => $count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getRecapData(): array
    {
        return app(OvertimeService::class)->getMonthlyOvertimeRecap(
            $this->selectedYear,
            $this->selectedMonth,
            $this->selectedEmployeeId
        );
    }

    /**
     * @return Collection<int, Employee>
     */
    public function getEmployeeOptions(): Collection
    {
        return Employee::query()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'employee_code']);
    }

    /**
     * @return list<int>
     */
    public function getYearOptions(): array
    {
        $years = app(IndonesianHolidayCalendarService::class)->getSupportedYears();
        if (! in_array($this->selectedYear, $years, true)) {
            $years[] = $this->selectedYear;
            sort($years);
        }

        return $years;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_national_holidays')
                ->label('Sinkronkan Libur Nasional')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('warning')
                ->visible(function (): bool {
                    /** @var User|null $user */
                    $user = Auth::user();

                    return (bool) $user?->hasRole('admin');
                })
                ->requiresConfirmation()
                ->modalHeading('Sinkronkan Kalender Nasional Indonesia')
                ->modalDescription('Memuat daftar resmi Hari Libur Nasional & Cuti Bersama Indonesia (SKB 3 Menteri tahun 2025–2027) ke dalam database tanpa menghapus hari libur khusus yang sudah Anda tambahkan.')
                ->action(function (): void {
                    $synced = app(IndonesianHolidayCalendarService::class)->syncToDatabase();

                    Notification::make()
                        ->title("Kalender nasional berhasil disinkronkan ({$synced} tanggal).")
                        ->success()
                        ->send();
                }),

            Action::make('export_overtime_potential_excel')
                ->label('Excel Potensi Lembur (.xlsx)')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('warning')
                ->url(fn (): string => route('admin.overtime.recap.excel', [
                    'year' => $this->selectedYear,
                    'month' => $this->selectedMonth,
                    'scope' => 'potential',
                ]))
                ->openUrlInNewTab(),

            Action::make('export_overtime_excel')
                ->label('Unduh Rekap Excel (.xlsx)')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('success')
                ->url(fn (): string => route('admin.overtime.recap.excel', [
                    'year' => $this->selectedYear,
                    'month' => $this->selectedMonth,
                ]))
                ->openUrlInNewTab(),

            Action::make('export_overtime_sptpl_bundle')
                ->label('Cetak Bundel SPTPL (PDF)')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('info')
                ->url(fn (): string => route('admin.overtime.recap.sptpl-bundle', [
                    'year' => $this->selectedYear,
                    'month' => $this->selectedMonth,
                ]))
                ->openUrlInNewTab(),

            Action::make('export_overtime_pdf')
                ->label('Cetak Rekap PDF')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->url(fn (): string => route('admin.overtime.recap.pdf', [
                    'year' => $this->selectedYear,
                    'month' => $this->selectedMonth,
                ]))
                ->openUrlInNewTab(),
        ];
    }
}
