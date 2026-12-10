<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Lembur PPNPN {{ $recap['month_name'] }} {{ $recap['year'] }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body { font-family: Arial, sans-serif; font-size: 9px; color: #111827; margin: 0; padding: 12px; }
        h2, p { margin: 2px 0; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #374151; padding: 3px 3px; text-align: center; }
        th { background: #f3f4f6; }
        .left { text-align: left; }
        .hol-nat { background: #fee2e2; color: #b91c1c; }
        .hol-cuti { background: #ffedd5; color: #c2410c; }
        .hol-wknd { background: #fff1f2; color: #be123c; }
        .ot-with-letter { background: #bbf7d0 !important; color: #166534 !important; font-weight: bold; }
        .ot-admin-issued { background: #bfdbfe !important; color: #1e40af !important; font-weight: bold; }
        .ot-without-letter { background: #fef08a !important; color: #854d0e !important; font-weight: bold; }
        .day-short { display: block; font-size: 7px; font-weight: normal; }
        .legend-bar {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-top: 8px;
            padding: 5px 10px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 8.5px;
        }
        .legend-item { display: inline-flex; align-items: center; gap: 5px; }
        .legend-swatch {
            display: inline-block;
            width: 11px;
            height: 11px;
            border: 1px solid #475569;
            border-radius: 2px;
        }
        .holiday-list { margin-top: 10px; border: 1px solid #d1d5db; padding: 6px 10px; border-radius: 4px; background: #fafafa; }
        .holiday-list h4 { margin: 0 0 4px 0; font-size: 9px; text-transform: uppercase; color: #991b1b; }
        .holiday-list ul { margin: 0; padding-left: 16px; }
        .holiday-list li { margin: 2px 0; font-size: 8.5px; }
        .no-print { text-align: right; margin-bottom: 8px; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 6px 12px; background: #0058A8; color: #fff; border: none; border-radius: 6px; cursor: pointer;">Cetak / PDF</button>
    </div>
    <h2>REKAPITULASI JAM LEMBUR PPNPN - {{ strtoupper($recap['month_name']) }} {{ $recap['year'] }}</h2>
    <p>{{ $settings->satker_name }}</p>

    <div class="legend-bar">
        <span class="legend-item"><span class="legend-swatch" style="background: #bbf7d0;"></span><strong>Hijau</strong> &mdash; Ada Surat (SPTPL)</span>
        <span class="legend-item"><span class="legend-swatch" style="background: #bfdbfe;"></span><strong>Biru</strong> &mdash; Surat Diterbitkan oleh Admin atas Penilaian Kinerja</span>
        <span class="legend-item"><span class="legend-swatch" style="background: #fef08a;"></span><strong>Kuning</strong> &mdash; Tanpa Surat</span>
        <span class="legend-item"><span class="legend-swatch" style="background: #fee2e2;"></span>Libur Nasional</span>
        <span class="legend-item"><span class="legend-swatch" style="background: #ffedd5;"></span>Cuti Bersama</span>
        <span class="legend-item"><span class="legend-swatch" style="background: #fff1f2;"></span>Akhir Pekan</span>
    </div>

    @php
        $calendarDays = $recap['calendar_days'] ?? [];
        $monthHolidays = $recap['month_holidays'] ?? [];
    @endphp

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th class="left">Nama Pegawai</th>
                @for($d = 1; $d <= $recap['days_in_month']; $d++)
                    @php
                        $meta = $calendarDays[$d] ?? null;
                        $cls = match (true) {
                            $meta && $meta['is_national_holiday'] => 'hol-nat',
                            $meta && $meta['is_collective_leave'] => 'hol-cuti',
                            $meta && $meta['is_weekend'] => 'hol-wknd',
                            default => '',
                        };
                    @endphp
                    <th class="{{ $cls }}">
                        @if($meta)
                            <span class="day-short">{{ $meta['day_short'] }}</span>
                        @endif
                        {{ $d }}
                    </th>
                @endfor
                <th>Kerja</th>
                <th>Libur</th>
                <th>&ge; 2 Jam</th>
                <th>Surat</th>
                <th>Tanpa Surat</th>
                <th>Total</th>
                <th class="left">Keterangan Surat</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($recap['items'] as $row)
                <tr>
                    <td>{{ $no++ }}</td>
                    <td class="left"><strong>{{ $row['name'] }}</strong></td>
                    @for($d = 1; $d <= $recap['days_in_month']; $d++)
                        @php
                            $dayCell = $row['days'][$d];
                            $hrs = (int) $dayCell['total_hours'];
                            $status = $dayCell['status'] ?? 'NONE';
                            $meta = $calendarDays[$d] ?? null;
                            $cls = match (true) {
                                $hrs > 0 && $status === 'ADMIN_ISSUED' => 'ot-admin-issued',
                                $hrs > 0 && ($status === 'WITH_LETTER' || $status === 'PARTIAL') => 'ot-with-letter',
                                $hrs > 0 && $status === 'WITHOUT_LETTER' => 'ot-without-letter',
                                $meta && $meta['is_national_holiday'] => 'hol-nat',
                                $meta && $meta['is_collective_leave'] => 'hol-cuti',
                                $meta && $meta['is_weekend'] => 'hol-wknd',
                                default => '',
                            };
                        @endphp
                        <td class="{{ $cls }}">{{ $hrs > 0 ? $hrs : '' }}</td>
                    @endfor
                    <td>{{ (int) $row['workday_hours'] }}</td>
                    <td>{{ (int) $row['holiday_hours'] }}</td>
                    <td>{{ (int) ($row['meal_eligible_days'] ?? 0) }}</td>
                    <td>{{ (int) $row['hours_with_letter'] }}</td>
                    <td>{{ (int) $row['hours_without_letter'] }}</td>
                    <td><strong>{{ (int) $row['total_hours'] }}</strong></td>
                    <td class="left">{{ $row['overtime_status_label'] }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background: #f3f4f6; font-weight: bold;">
                <td colspan="2" class="left">Jumlah Orang Lembur / Total</td>
                @for($d = 1; $d <= $recap['days_in_month']; $d++)
                    @php
                        $dayEmpCount = count(array_filter(
                            $recap['items'] ?? [],
                            fn (array $itemRow): bool => ((int) ($itemRow['days'][$d]['total_hours'] ?? 0)) > 0
                        ));
                    @endphp
                    <td>{{ $dayEmpCount }}</td>
                @endfor
                <td>{{ (int) collect($recap['items'])->sum('workday_hours') }}</td>
                <td>{{ (int) collect($recap['items'])->sum('holiday_hours') }}</td>
                <td>{{ (int) ($recap['totals']['total_meal_eligible_days'] ?? 0) }}</td>
                <td>{{ (int) ($recap['totals']['total_hours_with_letter'] ?? 0) }}</td>
                <td>{{ (int) ($recap['totals']['total_hours_without_letter'] ?? 0) }}</td>
                <td>{{ (int) ($recap['totals']['total_hours'] ?? 0) }}</td>
                <td class="left">-</td>
            </tr>
        </tfoot>
    </table>

    @if(count($monthHolidays) > 0)
        <div class="holiday-list">
            <h4>Daftar Hari Libur Nasional &amp; Cuti Bersama ({{ $recap['month_name'] }} {{ $recap['year'] }})</h4>
            <ul>
                @foreach($monthHolidays as $hol)
                    <li>
                        <strong>{{ $hol['day_name'] }}, {{ $hol['day'] }} {{ $recap['month_name'] }} {{ $recap['year'] }}</strong>
                        &mdash; {{ $hol['name'] }}
                        ({{ $hol['is_national_holiday'] ? 'Hari Libur Nasional' : 'Cuti Bersama' }})
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</body>
</html>
