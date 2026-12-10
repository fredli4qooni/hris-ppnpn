<?php

namespace App\Filament\Actions;

use App\Models\Employee;
use App\Models\User;
use App\Services\DutyAssignmentService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class CreateDutyAssignmentAction
{
    /**
     * Build a reusable Filament header action allowing Admin / Atasan / Supervisor
     * to record an employee's Surat Tugas (ST) attendance with mandatory proof upload.
     */
    public static function make(string $name = 'input_surat_tugas'): Action
    {
        return Action::make($name)
            ->label('Input Surat Tugas (ST)')
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->color('info')
            ->modalHeading('Catat Presensi Surat Tugas (ST)')
            ->modalDescription('Pegawai yang melaksanakan Surat Tugas tetap dianggap hadir (0% potongan TL/PSW) meskipun tidak melakukan absen masuk/pulang. Upload bukti Surat Tugas bersifat opsional dan dapat disusulkan 1–2 hari kemudian saat surat resmi terbit.')
            ->visible(function (): bool {
                /** @var User|null $user */
                $user = Auth::user();

                return (bool) ($user && ($user->hasRole('admin') || $user->hasRole('atasan') || $user->hasRole('supervisor')));
            })
            ->fillForm(function (array $arguments): array {
                $today = now()->timezone('Asia/Jakarta')->toDateString();
                $startDate = filled($arguments['start_date'] ?? null) ? (string) $arguments['start_date'] : $today;
                $endDate = filled($arguments['end_date'] ?? null) ? (string) $arguments['end_date'] : $startDate;

                return [
                    'employee_id' => filled($arguments['employee_id'] ?? null) ? (int) $arguments['employee_id'] : null,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'duty_letter_number' => filled($arguments['duty_letter_number'] ?? null) ? (string) $arguments['duty_letter_number'] : null,
                    'notes' => filled($arguments['notes'] ?? null) ? (string) $arguments['notes'] : null,
                ];
            })
            ->schema([
                Select::make('employee_id')
                    ->label('Pegawai PPNPN')
                    ->options(fn (): array => Employee::query()
                        ->where('is_active', true)
                        ->orderBy('full_name')
                        ->get()
                        ->mapWithKeys(fn (Employee $emp): array => [
                            $emp->id => "{$emp->full_name} ({$emp->employee_code})",
                        ])
                        ->all())
                    ->searchable()
                    ->preload()
                    ->required(),

                DatePicker::make('start_date')
                    ->label('Tanggal Mulai Tugas')
                    ->default(now()->timezone('Asia/Jakarta')->toDateString())
                    ->required(),

                DatePicker::make('end_date')
                    ->label('Tanggal Selesai Tugas')
                    ->default(now()->timezone('Asia/Jakarta')->toDateString())
                    ->required(),

                TextInput::make('duty_letter_number')
                    ->label('Nomor Surat Tugas (Opsional)')
                    ->maxLength(120)
                    ->placeholder('Contoh: ST-123/WPB.08/2026'),

                Textarea::make('notes')
                    ->label('Uraian Penugasan / Kegiatan')
                    ->required()
                    ->rows(2)
                    ->maxLength(500)
                    ->placeholder('Contoh: Mengikuti rapat koordinasi / mengantar surat dinas ke KPPN'),

                FileUpload::make('duty_letter_path')
                    ->label('Upload Bukti Surat Tugas (PDF / JPG / PNG, Opsional)')
                    ->disk('public')
                    ->directory('duty-letters')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                    ->maxSize(5120)
                    ->helperText('Opsional — dapat diunggah sekarang atau disusulkan 1–2 hari kemudian saat surat resmi terbit (maks. 5 MB).'),
            ])
            ->action(function (array $data): void {
                /** @var User $actor */
                $actor = Auth::user();
                $employee = Employee::findOrFail((int) $data['employee_id']);
                $proofPath = filled($data['duty_letter_path'] ?? null)
                    ? (string) $data['duty_letter_path']
                    : null;

                $records = app(DutyAssignmentService::class)->recordDutyAssignment(
                    $employee,
                    Carbon::parse((string) $data['start_date'], 'Asia/Jakarta'),
                    Carbon::parse((string) $data['end_date'], 'Asia/Jakarta'),
                    $proofPath,
                    $actor,
                    $data['duty_letter_number'] ?? null,
                    $data['notes'] ?? null
                );

                $proofSuffix = $proofPath !== null
                    ? 'dengan bukti terlampir.'
                    : 'bukti Surat Tugas dapat diunggah menyusul saat surat resmi terbit.';

                Notification::make()
                    ->title('Presensi Surat Tugas (ST) Tercatat')
                    ->body("{$employee->full_name} tercatat hadir (ST) untuk {$records->count()} hari bertugas — {$proofSuffix}")
                    ->success()
                    ->send();
            });
    }
}
