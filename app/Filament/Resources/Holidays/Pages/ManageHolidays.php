<?php

namespace App\Filament\Resources\Holidays\Pages;

use App\Filament\Resources\Holidays\HolidayResource;
use App\Models\User;
use App\Services\IndonesianHolidayCalendarService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ManageHolidays extends ManageRecords
{
    protected static string $resource = HolidayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_indonesian_holidays')
                ->label('Sinkronkan Libur Nasional (2025–2027)')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->visible(function (): bool {
                    /** @var User|null $user */
                    $user = Auth::user();

                    return (bool) $user?->hasRole('admin');
                })
                ->requiresConfirmation()
                ->modalHeading('Sinkronkan Hari Libur Nasional Indonesia')
                ->modalDescription('Memuat daftar resmi Hari Libur Nasional & Cuti Bersama Indonesia (SKB 3 Menteri tahun 2025, 2026, dan 2027) ke dalam database.')
                ->action(function (): void {
                    $synced = app(IndonesianHolidayCalendarService::class)->syncToDatabase();

                    Notification::make()
                        ->title("Berhasil menyinkronkan {$synced} tanggal merah & cuti bersama Indonesia.")
                        ->success()
                        ->send();
                }),

            CreateAction::make(),
        ];
    }
}
