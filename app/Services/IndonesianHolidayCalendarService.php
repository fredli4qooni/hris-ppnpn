<?php

namespace App\Services;

use App\Models\Holiday;
use Carbon\Carbon;

class IndonesianHolidayCalendarService
{
    /**
     * Indonesian day names indexed by ISO-8601 day of week (1 = Senin .. 7 = Minggu).
     *
     * @var array<int, string>
     */
    public const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Short Indonesian day names indexed by ISO-8601 day of week (1 = Sen .. 7 = Min).
     *
     * @var array<int, string>
     */
    public const DAY_SHORT_NAMES = [
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
        7 => 'Min',
    ];

    /**
     * Official SKB 3 Menteri Indonesian National Holidays & Collective Leave (2025-2027).
     *
     * @var array<int, list<array{date: string, name: string, is_national_holiday: bool, notes: string}>>
     */
    private const OFFICIAL_HOLIDAYS = [
        2025 => [
            // Hari Libur Nasional 2025 (17 hari)
            ['date' => '2025-01-01', 'name' => 'Tahun Baru 2025 Masehi', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-01-27', 'name' => 'Isra Mikraj Nabi Muhammad SAW', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-01-29', 'name' => 'Tahun Baru Imlek 2576 Kongzili', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-03-29', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1947)', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-03-31', 'name' => 'Hari Raya Idulfitri 1446 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-04-01', 'name' => 'Hari Raya Idulfitri 1446 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-04-18', 'name' => 'Wafat Yesus Kristus', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-04-20', 'name' => 'Kebangkitan Yesus Kristus (Paskah)', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-05-01', 'name' => 'Hari Buruh Internasional', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-05-12', 'name' => 'Hari Raya Waisak 2569 BE', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-05-29', 'name' => 'Kenaikan Yesus Kristus', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-06-01', 'name' => 'Hari Lahir Pancasila', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-06-06', 'name' => 'Hari Raya Iduladha 1446 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-06-27', 'name' => '1 Muharam Tahun Baru Islam 1447 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-08-17', 'name' => 'Proklamasi Kemerdekaan Republik Indonesia', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-09-05', 'name' => 'Maulid Nabi Muhammad SAW', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            ['date' => '2025-12-25', 'name' => 'Kelahiran Yesus Kristus (Hari Raya Natal)', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2025 - Hari Libur Nasional'],
            // Cuti Bersama 2025 (10 hari)
            ['date' => '2025-01-28', 'name' => 'Cuti Bersama Tahun Baru Imlek 2576 Kongzili', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
            ['date' => '2025-03-28', 'name' => 'Cuti Bersama Hari Suci Nyepi (Tahun Baru Saka 1947)', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
            ['date' => '2025-04-02', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1446 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
            ['date' => '2025-04-03', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1446 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
            ['date' => '2025-04-04', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1446 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
            ['date' => '2025-04-07', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1446 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
            ['date' => '2025-05-13', 'name' => 'Cuti Bersama Hari Raya Waisak 2569 BE', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
            ['date' => '2025-05-30', 'name' => 'Cuti Bersama Kenaikan Yesus Kristus', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
            ['date' => '2025-06-09', 'name' => 'Cuti Bersama Hari Raya Iduladha 1446 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
            ['date' => '2025-12-26', 'name' => 'Cuti Bersama Kelahiran Yesus Kristus (Natal)', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2025 - Cuti Bersama'],
        ],
        2026 => [
            // Hari Libur Nasional 2026 (17 hari)
            ['date' => '2026-01-01', 'name' => 'Tahun Baru 2026 Masehi', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-01-16', 'name' => 'Isra Mikraj Nabi Muhammad SAW', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-02-17', 'name' => 'Tahun Baru Imlek 2577 Kongzili', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-03-19', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-03-21', 'name' => 'Hari Raya Idulfitri 1447 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-03-22', 'name' => 'Hari Raya Idulfitri 1447 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-04-03', 'name' => 'Wafat Yesus Kristus', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-04-05', 'name' => 'Kebangkitan Yesus Kristus (Paskah)', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-05-01', 'name' => 'Hari Buruh Internasional', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-05-14', 'name' => 'Kenaikan Yesus Kristus', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-05-27', 'name' => 'Hari Raya Iduladha 1447 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-05-31', 'name' => 'Hari Raya Waisak 2570 BE', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-06-01', 'name' => 'Hari Lahir Pancasila', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-06-16', 'name' => '1 Muharam Tahun Baru Islam 1448 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-08-17', 'name' => 'Proklamasi Kemerdekaan Republik Indonesia', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-08-25', 'name' => 'Maulid Nabi Muhammad SAW', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            ['date' => '2026-12-25', 'name' => 'Kelahiran Yesus Kristus (Hari Raya Natal)', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2026 - Hari Libur Nasional'],
            // Cuti Bersama 2026 (8 hari)
            ['date' => '2026-02-16', 'name' => 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2026 - Cuti Bersama'],
            ['date' => '2026-03-18', 'name' => 'Cuti Bersama Hari Suci Nyepi (Tahun Baru Saka 1948)', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2026 - Cuti Bersama'],
            ['date' => '2026-03-20', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1447 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2026 - Cuti Bersama'],
            ['date' => '2026-03-23', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1447 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2026 - Cuti Bersama'],
            ['date' => '2026-03-24', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1447 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2026 - Cuti Bersama'],
            ['date' => '2026-05-15', 'name' => 'Cuti Bersama Kenaikan Yesus Kristus', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2026 - Cuti Bersama'],
            ['date' => '2026-05-28', 'name' => 'Cuti Bersama Hari Raya Iduladha 1447 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2026 - Cuti Bersama'],
            ['date' => '2026-12-24', 'name' => 'Cuti Bersama Kelahiran Yesus Kristus (Natal)', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2026 - Cuti Bersama'],
        ],
        2027 => [
            // Hari Libur Nasional 2027 (18 hari)
            ['date' => '2027-01-01', 'name' => 'Tahun Baru 2027 Masehi', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-01-05', 'name' => 'Isra Mikraj Nabi Muhammad SAW 1448 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-02-06', 'name' => 'Tahun Baru Imlek 2578 Kongzili', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-03-08', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-03-10', 'name' => 'Hari Raya Idulfitri 1448 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-03-11', 'name' => 'Hari Raya Idulfitri 1448 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-03-26', 'name' => 'Wafat Yesus Kristus', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-03-28', 'name' => 'Kebangkitan Yesus Kristus (Paskah)', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-05-01', 'name' => 'Hari Buruh Internasional', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-05-06', 'name' => 'Kenaikan Yesus Kristus', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-05-17', 'name' => 'Hari Raya Iduladha 1448 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-05-20', 'name' => 'Hari Raya Waisak 2571 BE', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-06-01', 'name' => 'Hari Lahir Pancasila', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-06-06', 'name' => '1 Muharam Tahun Baru Islam 1449 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-08-15', 'name' => 'Maulid Nabi Muhammad SAW', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-08-17', 'name' => 'Proklamasi Kemerdekaan Republik Indonesia', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-12-25', 'name' => 'Kelahiran Yesus Kristus (Hari Raya Natal)', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            ['date' => '2027-12-26', 'name' => 'Isra Mikraj Nabi Muhammad SAW 1449 Hijriah', 'is_national_holiday' => true, 'notes' => 'SKB 3 Menteri 2027 - Hari Libur Nasional'],
            // Cuti Bersama 2027 (8 hari)
            ['date' => '2027-02-05', 'name' => 'Cuti Bersama Tahun Baru Imlek 2578 Kongzili', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2027 - Cuti Bersama'],
            ['date' => '2027-03-09', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2027 - Cuti Bersama'],
            ['date' => '2027-03-12', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2027 - Cuti Bersama'],
            ['date' => '2027-03-15', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2027 - Cuti Bersama'],
            ['date' => '2027-03-25', 'name' => 'Cuti Bersama Wafat Yesus Kristus', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2027 - Cuti Bersama'],
            ['date' => '2027-05-18', 'name' => 'Cuti Bersama Hari Raya Iduladha 1448 Hijriah', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2027 - Cuti Bersama'],
            ['date' => '2027-05-19', 'name' => 'Cuti Bersama Hari Raya Waisak 2571 BE', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2027 - Cuti Bersama'],
            ['date' => '2027-12-24', 'name' => 'Cuti Bersama Kelahiran Yesus Kristus (Natal)', 'is_national_holiday' => false, 'notes' => 'SKB 3 Menteri 2027 - Cuti Bersama'],
        ],
    ];

    /**
     * Get list of supported official calendar years.
     *
     * @return list<int>
     */
    public function getSupportedYears(): array
    {
        return array_keys(self::OFFICIAL_HOLIDAYS);
    }

    /**
     * Get official Indonesian holidays for a specific year or all supported years.
     *
     * @return list<array{date: string, name: string, is_national_holiday: bool, notes: string}>
     */
    public function getOfficialHolidays(?int $year = null): array
    {
        if ($year !== null) {
            $entries = self::OFFICIAL_HOLIDAYS[$year] ?? [];
            usort($entries, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

            return $entries;
        }

        $all = [];
        foreach (self::OFFICIAL_HOLIDAYS as $entries) {
            foreach ($entries as $entry) {
                $all[] = $entry;
            }
        }
        usort($all, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

        return $all;
    }

    /**
     * Sync official Indonesian holidays into the `holidays` table idempotently.
     */
    public function syncToDatabase(?int $year = null): int
    {
        $entries = $this->getOfficialHolidays($year);
        $count = 0;

        foreach ($entries as $entry) {
            Holiday::updateOrCreate(
                ['date' => $entry['date']],
                [
                    'name' => $entry['name'],
                    'is_national_holiday' => $entry['is_national_holiday'],
                    'notes' => $entry['notes'],
                ]
            );
            $count++;
        }

        return $count;
    }

    /**
     * Resolve configured DB holidays for a month, falling back to official SKB 3 Menteri
     * entries when the year has not been seeded in the `holidays` table yet.
     *
     * @return array<int, array{date: string, name: string, is_national_holiday: bool, notes: ?string}>
     */
    public function getMonthHolidayEntries(int $year, int $month): array
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1, 'Asia/Jakarta')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $dbRecords = Holiday::query()
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->orderBy('date')
            ->get();

        $byDay = [];

        if ($dbRecords->isNotEmpty()) {
            foreach ($dbRecords as $record) {
                if ($record->date) {
                    $byDay[(int) $record->date->day] = [
                        'date' => $record->date->toDateString(),
                        'name' => $record->name,
                        'is_national_holiday' => (bool) $record->is_national_holiday,
                        'notes' => $record->notes,
                    ];
                }
            }

            return $byDay;
        }

        // Only fallback to built-in SKB 3 Menteri dataset if the entire year has no records in DB yet.
        $hasAnyForYear = Holiday::query()
            ->whereYear('date', $year)
            ->exists();

        if (! $hasAnyForYear) {
            foreach ($this->getOfficialHolidays($year) as $entry) {
                $parsed = Carbon::parse($entry['date'], 'Asia/Jakarta');
                if ((int) $parsed->month === $month) {
                    $byDay[(int) $parsed->day] = $entry;
                }
            }
        }

        return $byDay;
    }

    /**
     * Build full Indonesian national calendar metadata (days 1..N, Mon-Sun weeks grid, holiday list, and summary).
     *
     * @param  array<int, array{date: string, name: string, is_national_holiday: bool, notes: ?string}>  $holidayEntriesByDay
     * @return array{
     *     days: array<int, array{
     *         day: int,
     *         date: string,
     *         day_of_week: int,
     *         day_name: string,
     *         day_short: string,
     *         is_sunday: bool,
     *         is_saturday: bool,
     *         is_weekend: bool,
     *         is_today: bool,
     *         is_national_holiday: bool,
     *         is_collective_leave: bool,
     *         is_red_date: bool,
     *         is_holiday: bool,
     *         holiday_name: ?string,
     *         holiday_notes: ?string,
     *         day_label: string,
     *         category: string
     *     }>,
     *     weeks: list<array<int, ?int>>,
     *     month_holidays: list<array{
     *         day: int,
     *         date: string,
     *         day_name: string,
     *         name: string,
     *         is_national_holiday: bool,
     *         notes: ?string
     *     }>,
     *     summary: array{
     *         workdays_count: int,
     *         weekends_count: int,
     *         national_holidays_count: int,
     *         collective_leave_count: int
     *     }
     * }
     */
    public function buildMonthCalendar(int $year, int $month, array $holidayEntriesByDay): array
    {
        $startOfMonth = Carbon::createFromDate($year, $month, 1, 'Asia/Jakarta')->startOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;
        $todayDate = Carbon::now('Asia/Jakarta')->toDateString();

        $days = [];
        $monthHolidays = [];
        $workdaysCount = 0;
        $weekendsCount = 0;
        $nationalHolidaysCount = 0;
        $collectiveLeaveCount = 0;

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $cursor = $startOfMonth->copy()->day($d);
            $dayOfWeek = (int) $cursor->dayOfWeekIso; // 1 = Senin .. 7 = Minggu
            $dayName = self::DAY_NAMES[$dayOfWeek];
            $dayShort = self::DAY_SHORT_NAMES[$dayOfWeek];

            $isSunday = $dayOfWeek === 7;
            $isSaturday = $dayOfWeek === 6;
            $isWeekend = $isSunday || $isSaturday;
            $entry = $holidayEntriesByDay[$d] ?? null;

            $isNationalHoliday = $entry !== null && (bool) $entry['is_national_holiday'];
            $isCollectiveLeave = $entry !== null && ! (bool) $entry['is_national_holiday'];
            $isHoliday = $isWeekend || $entry !== null;
            $isRedDate = $isSunday || $isNationalHoliday;

            if ($isNationalHoliday) {
                $category = 'NATIONAL_HOLIDAY';
                $dayLabel = $entry['name'];
                $nationalHolidaysCount++;
            } elseif ($isCollectiveLeave) {
                $category = 'COLLECTIVE_LEAVE';
                $dayLabel = $entry['name'];
                $collectiveLeaveCount++;
            } elseif ($isSunday) {
                $category = 'SUNDAY';
                $dayLabel = 'Hari Minggu';
            } elseif ($isSaturday) {
                $category = 'SATURDAY';
                $dayLabel = 'Hari Sabtu';
            } else {
                $category = 'WORKDAY';
                $dayLabel = 'Hari Kerja Normal';
                $workdaysCount++;
            }

            if ($isWeekend) {
                $weekendsCount++;
            }

            if ($entry !== null) {
                $monthHolidays[] = [
                    'day' => $d,
                    'date' => $cursor->toDateString(),
                    'day_name' => $dayName,
                    'name' => $entry['name'],
                    'is_national_holiday' => $isNationalHoliday,
                    'notes' => $entry['notes'] ?? null,
                ];
            }

            $days[$d] = [
                'day' => $d,
                'date' => $cursor->toDateString(),
                'day_of_week' => $dayOfWeek,
                'day_name' => $dayName,
                'day_short' => $dayShort,
                'is_sunday' => $isSunday,
                'is_saturday' => $isSaturday,
                'is_weekend' => $isWeekend,
                'is_today' => $cursor->toDateString() === $todayDate,
                'is_national_holiday' => $isNationalHoliday,
                'is_collective_leave' => $isCollectiveLeave,
                'is_red_date' => $isRedDate,
                'is_holiday' => $isHoliday,
                'holiday_name' => $entry['name'] ?? null,
                'holiday_notes' => $entry['notes'] ?? null,
                'day_label' => $dayLabel,
                'category' => $category,
            ];
        }

        // Build Monday-to-Sunday weeks matrix containing day numbers (or null for blank cells)
        $weeks = [];
        $firstDayOffset = $startOfMonth->dayOfWeekIso - 1; // 0 for Senin .. 6 for Minggu
        $currentWeek = array_fill(0, 7, null);
        $col = $firstDayOffset;

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $currentWeek[$col] = $d;
            $col++;

            if ($col === 7) {
                $weeks[] = $currentWeek;
                $currentWeek = array_fill(0, 7, null);
                $col = 0;
            }
        }

        if ($col > 0) {
            $weeks[] = $currentWeek;
        }

        return [
            'days' => $days,
            'weeks' => $weeks,
            'month_holidays' => $monthHolidays,
            'summary' => [
                'workdays_count' => $workdaysCount,
                'weekends_count' => $weekendsCount,
                'national_holidays_count' => $nationalHolidaysCount,
                'collective_leave_count' => $collectiveLeaveCount,
            ],
        ];
    }
}
