<?php

namespace App\Filament\Pages;

use App\Filament\Actions\CreateDutyAssignmentAction;
use App\Models\Employee;
use App\Models\MonthlyPeriodClosing;
use App\Models\OvertimeSetting;
use App\Models\User;
use App\Services\MonthlyClosingService;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

class ManageMonthlyClosing extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static \UnitEnum|string|null $navigationGroup = 'Rekapitulasi & Penggajian';

    protected static ?string $navigationLabel = 'Kalkulator Rekapitulasi';

    protected static ?string $title = 'Pratinjau & Penguncian Rekapitulasi Kehadiran & TL';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.manage-monthly-closing';

    public int $selectedYear;

    public int $selectedMonth;

    public ?int $selectedEmployeeId = null;

    public function mount(): void
    {
        $this->selectedYear = (int) request('year', now()->year);
        $this->selectedMonth = (int) request('month', now()->month);
        $requestedEmployeeId = request('employee_id');
        $this->selectedEmployeeId = is_numeric($requestedEmployeeId) && (int) $requestedEmployeeId > 0
            ? (int) $requestedEmployeeId
            : null;

        if ($this->selectedMonth < 1 || $this->selectedMonth > 12) {
            $this->selectedMonth = now()->month;
        }

        if ($this->selectedYear < 2024 || $this->selectedYear > 2030) {
            $this->selectedYear = now()->year;
        }
    }

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        return $user->hasRole('admin') || $user->hasRole('atasan');
    }

    public function canEditSalary(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return (bool) $user?->hasRole('admin');
    }

    /**
     * Livewire action for Admin to update an employee's base salary for the selected open period.
     *
     * @return array{ok: bool, message: string}
     */
    public function updateMonthlySalary(
        int $employeeId,
        float|int|string $baseSalary,
        bool $applyAsDefault = false,
        ?string $notes = null
    ): array {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $this->canEditSalary()) {
            return [
                'ok' => false,
                'message' => 'Hanya Admin yang berwenang mengubah gaji pokok.',
            ];
        }

        $employee = Employee::find($employeeId);
        if (! $employee) {
            return [
                'ok' => false,
                'message' => 'Data pegawai tidak ditemukan.',
            ];
        }

        $numericSalary = is_string($baseSalary)
            ? (float) preg_replace('/[^0-9.]/', '', str_replace(',', '.', $baseSalary))
            : (float) $baseSalary;

        try {
            $this->closingService()->updateEmployeeMonthlySalary(
                $employee,
                $this->selectedYear,
                $this->selectedMonth,
                $numericSalary,
                $applyAsDefault,
                $notes,
                $user
            );
        } catch (AuthorizationException|DomainException $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }

        $formatted = 'Rp '.number_format($numericSalary, 0, ',', '.');
        $scopeLabel = $applyAsDefault
            ? 'berlaku mulai periode ini & gaji pokok default diperbarui (bulan sebelumnya otomatis di-snapshot)'
            : 'khusus periode ini saja';

        Notification::make()
            ->title('Gaji Pokok Berhasil Diperbarui')
            ->body("{$employee->full_name}: {$formatted} ({$scopeLabel}).")
            ->success()
            ->send();

        return [
            'ok' => true,
            'message' => "Gaji pokok {$employee->full_name} berhasil diperbarui menjadi {$formatted}.",
        ];
    }

    /**
     * Livewire action for Admin to reset a period-specific salary override back to master base_salary.
     *
     * @return array{ok: bool, message: string}
     */
    public function resetMonthlySalary(int $employeeId): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $this->canEditSalary()) {
            return [
                'ok' => false,
                'message' => 'Hanya Admin yang berwenang mengatur ulang gaji periode.',
            ];
        }

        $employee = Employee::find($employeeId);
        if (! $employee) {
            return [
                'ok' => false,
                'message' => 'Data pegawai tidak ditemukan.',
            ];
        }

        try {
            $this->closingService()->resetEmployeeMonthlySalary(
                $employee,
                $this->selectedYear,
                $this->selectedMonth,
                $user
            );
        } catch (AuthorizationException|DomainException $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }

        Notification::make()
            ->title('Gaji Periode Dikembalikan ke Default')
            ->body("{$employee->full_name} kembali menggunakan gaji pokok master Rp ".number_format((float) $employee->base_salary, 0, ',', '.').'.')
            ->success()
            ->send();

        return [
            'ok' => true,
            'message' => 'Gaji periode dikembalikan ke nominal default pegawai.',
        ];
    }

    /**
     * Get computed payroll data for the currently selected year, month, and optional employee filter.
     *
     * @return array<string, mixed>
     */
    public function getPayrollData(): array
    {
        return $this->closingService()->getPayrollData($this->selectedYear, $this->selectedMonth, $this->selectedEmployeeId);
    }

    private function closingService(): MonthlyClosingService
    {
        /** @var MonthlyClosingService $service */
        $service = app(MonthlyClosingService::class);

        return $service;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateDutyAssignmentAction::make(),

            Action::make('configure_ppk')
                ->label('Atur Pejabat Pembuat (PPK)')
                ->icon(Heroicon::OutlinedUserCircle)
                ->color('gray')
                ->modalHeading('Pengaturan Pejabat Pembuat Komitmen (PPK) & SPK')
                ->modalDescription('Nama, jabatan, NIP pejabat pembuat, dan nomor SPK ini akan tampil otomatis pada dokumen PDF dan Excel Rekapitulasi Kehadiran.')
                ->visible(fn (): bool => $this->canEditSalary())
                ->fillForm(function (): array {
                    $settings = OvertimeSetting::current();

                    return [
                        'ppk_name' => $settings->getPpkName(),
                        'ppk_title' => $settings->getPpkTitle(),
                        'ppk_nip' => $settings->getPpkNip(),
                        'spk_number' => $settings->getSpkNumber(),
                    ];
                })
                ->schema([
                    TextInput::make('ppk_name')
                        ->label('Nama Pejabat Penandatangan')
                        ->required()
                        ->maxLength(150)
                        ->placeholder('Dedi Supriadi'),

                    TextInput::make('ppk_title')
                        ->label('Jabatan Penandatangan')
                        ->required()
                        ->maxLength(150)
                        ->placeholder('Kepala Subbag TU dan RT'),

                    TextInput::make('ppk_nip')
                        ->label('NIP Pejabat Penandatangan (Opsional)')
                        ->maxLength(50)
                        ->placeholder('198310262006021004'),

                    TextInput::make('spk_number')
                        ->label('Nomor SPK Acuan')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('SPK-20/WPB.08/PPK/2025'),
                ])
                ->action(function (array $data): void {
                    OvertimeSetting::current()->update([
                        'ppk_name' => trim((string) $data['ppk_name']),
                        'ppk_title' => trim((string) $data['ppk_title']),
                        'ppk_nip' => filled($data['ppk_nip'] ?? null) ? trim((string) $data['ppk_nip']) : null,
                        'spk_number' => trim((string) $data['spk_number']),
                    ]);

                    Notification::make()
                        ->title('Pejabat Pembuat (PPK) Disimpan')
                        ->body('Data penandatangan PDF/Excel Rekapitulasi Kehadiran berhasil diperbarui.')
                        ->success()
                        ->send();
                }),

            Action::make('export_excel')
                ->label('Unduh Excel (.xlsx)')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('success')
                ->url(fn (): string => route('admin.payroll.export-excel', [
                    'year' => $this->selectedYear,
                    'month' => $this->selectedMonth,
                ]))
                ->openUrlInNewTab(),

            Action::make('export_pdf')
                ->label('Cetak Dokumen PDF Resmi')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->url(fn (): string => route('admin.payroll.export-pdf', [
                    'year' => $this->selectedYear,
                    'month' => $this->selectedMonth,
                ]))
                ->openUrlInNewTab(),

            Action::make('lock_period_action')
                ->label('Kunci & Tutup Periode')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Kunci & Tutup Periode Rekapitulasi')
                ->modalDescription('Apakah Anda yakin ingin mengunci periode ini? Seluruh absensi, perizinan, dan perhitungan persentase TL pada bulan ini akan berstatus READ ONLY permanen.')
                ->schema([
                    Textarea::make('notes')
                        ->label('Catatan Penutupan (Opsional)')
                        ->placeholder('Catatan pengesahan penutupan periode rekapitulasi'),
                ])
                ->action(function (array $data): void {
                    /** @var User $user */
                    $user = Auth::user();
                    $service = app(MonthlyClosingService::class);

                    $closing = $service->closePeriod($this->selectedYear, $this->selectedMonth, $user, $data['notes'] ?? null);

                    Notification::make()
                        ->title('Periode Berhasil Dikunci')
                        ->body("Periode {$closing->getPeriodLabel()} resmi berstatus READ ONLY.")
                        ->success()
                        ->send();
                })
                ->visible(function (): bool {
                    $closing = MonthlyPeriodClosing::getPeriod($this->selectedYear, $this->selectedMonth);

                    return ! ($closing && $closing->is_locked);
                }),

            Action::make('reopen_period_action')
                ->label('Buka Kunci Periode')
                ->icon(Heroicon::OutlinedLockOpen)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Otorisasi Pembukaan Kunci Periode (Super Admin)')
                ->modalDescription('Membuka kunci periode akan memungkinkan perubahan dan koreksi absensi periode kembali. Tindakan ini wajib memiliki alasan kedinasan yang jelas dan akan dicatat pada audit log.')
                ->schema([
                    Textarea::make('reopen_reason')
                        ->label('Alasan Resmi Pembukaan Kunci')
                        ->required()
                        ->minLength(5)
                        ->placeholder('Tuliskan alasan resmi pembukaan kunci periode...'),
                ])
                ->action(function (array $data): void {
                    /** @var User $user */
                    $user = Auth::user();
                    $service = app(MonthlyClosingService::class);

                    $closing = $service->reopenPeriod($this->selectedYear, $this->selectedMonth, $user, $data['reopen_reason']);

                    Notification::make()
                        ->title('Periode Berhasil Dibuka Kembali')
                        ->body("Periode {$closing->getPeriodLabel()} sekarang berstatus terbuka untuk koreksi.")
                        ->success()
                        ->send();
                })
                ->visible(function (): bool {
                    /** @var User|null $user */
                    $user = Auth::user();
                    $closing = MonthlyPeriodClosing::getPeriod($this->selectedYear, $this->selectedMonth);

                    return (bool) ($closing && $closing->is_locked && $user?->hasRole('admin'));
                }),
        ];
    }
}
