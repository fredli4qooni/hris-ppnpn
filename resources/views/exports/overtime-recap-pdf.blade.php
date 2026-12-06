<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Lembur PPNPN {{ $recap['month_name'] }} {{ $recap['year'] }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: Arial, sans-serif; font-size: 9px; color: #111827; margin: 0; padding: 12px; }
        h2, p { margin: 2px 0; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #374151; padding: 3px 3px; text-align: center; }
        th { background: #f3f4f6; }
        .left { text-align: left; }
        .hol-nat { background: #fee2e2; color: #b91c1c; }
        .hol-cuti { background: #ffedd5; color: #c2410c; }
        .hol-wknd { background: #fff1f2; color: #be123c; }
        .day-short { display: block; font-size: 7px; font-weight: normal; }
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
                            $hrs = (float) $row['days'][$d]['total_hours'];
                            $meta = $calendarDays[$d] ?? null;
                            $cls = match (true) {
                                $meta && $meta['is_national_holiday'] => 'hol-nat',
                                $meta && $meta['is_collective_leave'] => 'hol-cuti',
                                $meta && $meta['is_weekend'] => 'hol-wknd',
                                default => '',
                            };
                        @endphp
                        <td class="{{ $cls }}">{{ $hrs > 0 ? $hrs : '' }}</td>
                    @endfor
                    <td>{{ (float) $row['workday_hours'] }}</td>
                    <td>{{ (float) $row['holiday_hours'] }}</td>
                    <td>{{ (float) $row['hours_with_letter'] }}</td>
                    <td>{{ (float) $row['hours_without_letter'] }}</td>
                    <td><strong>{{ (float) $row['total_hours'] }}</strong></td>
                    <td class="left">{{ $row['overtime_status_label'] }}</td>
                </tr>
            @endforeach
        </tbody>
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
