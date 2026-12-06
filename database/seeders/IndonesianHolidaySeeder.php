<?php

namespace Database\Seeders;

use App\Services\IndonesianHolidayCalendarService;
use Illuminate\Database\Seeder;

class IndonesianHolidaySeeder extends Seeder
{
    /**
     * Seed official Indonesian National Holidays & Collective Leave (SKB 3 Menteri 2025-2027).
     */
    public function run(): void
    {
        app(IndonesianHolidayCalendarService::class)->syncToDatabase();
    }
}
