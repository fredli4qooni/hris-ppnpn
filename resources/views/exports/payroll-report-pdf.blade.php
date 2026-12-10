<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Kehadiran PPNPN - {{ $cutoff_period_label }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 11mm 10mm 11mm;
        }
        @page landscape-matrix {
            size: A4 landscape;
            margin: 8mm 8mm 8mm 8mm;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        .page-portrait {
            page: auto;
        }
        .page-landscape {
            page: landscape-matrix;
            break-before: page;
            page-break-before: always;
        }
        table.template-table {
            border-collapse: collapse;
            width: 100%;
        }
        table.template-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .section-block {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .kop-divider {
            border-top: 2.5px solid #000000;
            border-bottom: 1px solid #000000;
            height: 4px;
            margin-top: 6px;
        }
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .paper-sheet,
            .matrix-sheet {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: none !important;
            }
            .page-break-inside-avoid {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="p-4 md:p-6 text-[10px] leading-snug">

    <!-- Top Action Toolbar (Screen Only) -->
    <div class="no-print max-w-6xl mx-auto mb-5 bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0058A8] flex items-center justify-center font-bold shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold text-sm text-slate-900">Dokumen Resmi Rekapitulasi Kehadiran PPNPN (2 Halaman)</h3>
                    <span class="whitespace-nowrap text-[10px] uppercase font-bold px-2.5 py-0.5 rounded-full border {{ $is_locked ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-amber-50 text-amber-800 border-amber-300' }}">
                        {{ $is_locked ? 'Terkunci / Final' : 'Draf Berjalan' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Periode Cut-Off: <strong>{{ $cutoff_period_label }}</strong> &bull; Hal 1: Rekap A&ndash;E &bull; Hal 2: Matriks Harian</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.payroll.export-excel', ['year' => $year, 'month' => $month]) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-xl shadow-xs transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Unduh Excel (.xlsx)</span>
            </a>
            <button
                onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0058A8] hover:bg-[#004787] text-white font-semibold text-xs rounded-xl shadow-xs transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                <span>Cetak / Simpan PDF</span>
            </button>
            <a
                href="{{ route('filament.admin.pages.manage-monthly-closing', ['year' => $year, 'month' => $month]) }}"
                class="inline-flex items-center gap-1 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition"
            >
                <span>Kembali ke Rekapitulasi</span>
            </a>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- HALAMAN 1 (PORTRAIT): REKAPITULASI KEHADIRAN (FORMAT POTONGAN - KEU)  -->
    <!-- ===================================================================== -->
    <div class="page-portrait paper-sheet max-w-5xl mx-auto bg-white border border-slate-200 rounded-2xl p-6 md:p-8 shadow-sm mb-8">

        <!-- Official Kemenkeu Kop Surat -->
        <header class="mb-4">
            <div class="flex items-center justify-between gap-4">
                <div class="w-20 shrink-0 flex items-center justify-center">
                    <img
                        src="{{ asset('images/logo-djpb.png') }}"
                        alt="Logo Kementerian Keuangan Republik Indonesia - Kanwil DJPb Provinsi Lampung"
                        class="h-14 w-auto object-contain"
                    >
                </div>
                <div class="text-center flex-1">
                    <p class="text-[12px] font-bold uppercase tracking-[0.06em] text-black leading-tight">
                        KEMENTERIAN KEUANGAN REPUBLIK INDONESIA
                    </p>
                    <p class="text-[14px] font-extrabold uppercase tracking-[0.04em] text-black leading-tight mt-0.5">
                        DIREKTORAT JENDERAL PERBENDAHARAAN
                    </p>
                    <p class="text-[11px] font-bold uppercase tracking-[0.03em] text-black leading-tight mt-0.5">
                        KANTOR WILAYAH PROVINSI LAMPUNG
                    </p>
                    <p class="text-[8.5px] text-slate-700 mt-1 leading-snug">
                        Jalan Cut Mutia Nomor 23 A, Gulak Galik, Bandar Lampung 35214 &bull; Telepon: (0721) 487423 &bull; Faksimile: (0721) 487401
                    </p>
                    <p class="text-[8px] text-slate-600 leading-snug">
                        Laman: https://djpb.kemenkeu.go.id/kanwil/lampung/id/ &bull; Pos-el: kanwildjpb.lampung@kemenkeu.go.id
                    </p>
                </div>
                <div class="w-20 shrink-0"></div>
            </div>
            <div class="kop-divider"></div>
        </header>

        <!-- Document Title -->
        <div class="text-center mb-4">
            <h1 class="text-[13px] font-extrabold uppercase tracking-wide underline underline-offset-4 text-black">
                REKAPITULASI KEHADIRAN
            </h1>
            <p class="text-[11px] font-bold text-black mt-1 uppercase">
                PERIODE {{ $cutoff_period_label }}
            </p>
            <p class="text-[9px] text-slate-600 mt-0.5">
                Berdasarkan Surat Perintah Kerja (SPK) Nomor: <strong class="text-black">{{ $spkNumber }}</strong>
            </p>
        </div>

        <!-- Grouped Sections A - E (Exact Format Absensi PPNPN.xlsx `Potongan - Keu`) -->
        <div class="space-y-3.5">
            @foreach($grouped_sections as $section)
                <div class="section-block">
                    <div class="bg-[#E8EEF5] border border-b-0 border-black px-2.5 py-1 font-extrabold text-[10px] text-[#0B2A4A] uppercase tracking-wide">
                        {{ $section['title'] }}
                    </div>
                    <table class="template-table border border-black text-[9.5px]">
                        <thead>
                            <tr class="bg-slate-100 text-center font-bold text-black">
                                <th rowspan="3" class="border border-black px-1.5 py-1 w-9">NO</th>
                                <th rowspan="3" class="border border-black px-2 py-1 text-left w-[26%]">NAMA</th>
                                <th class="border border-black px-1.5 py-1 w-[15%]">TELAT 1 / PSW 1</th>
                                <th class="border border-black px-1.5 py-1 w-[15%]">TELAT 2 / PSW 2</th>
                                <th class="border border-black px-1.5 py-1 w-[24%]">TELAT 3 / PSW 3</th>
                                <th rowspan="3" class="border border-black px-1.5 py-1 w-[14%]">TOTAL POTONGAN</th>
                            </tr>
                            <tr class="bg-slate-50 text-center font-semibold text-[8px] text-slate-800">
                                <th class="border border-black px-1 py-0.5 leading-tight">{{ $section['tl1_line1'] }}</th>
                                <th class="border border-black px-1 py-0.5 leading-tight">{{ $section['tl2_line1'] }}</th>
                                <th rowspan="2" class="border border-black px-1.5 py-0.5 leading-tight">{{ $section['tl3_line'] }}</th>
                            </tr>
                            <tr class="bg-slate-50 text-center font-semibold text-[8px] text-slate-800">
                                <th class="border border-black px-1 py-0.5 leading-tight">{{ $section['tl1_line2'] }}</th>
                                <th class="border border-black px-1 py-0.5 leading-tight">{{ $section['tl2_line2'] }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($section['rows'] as $row)
                                <tr class="{{ $loop->even ? 'bg-slate-50/50' : 'bg-white' }}">
                                    <td class="border border-black text-center py-1 px-1 font-mono">{{ $row['row_number'] }}</td>
                                    <td class="border border-black px-2 py-1 font-bold text-black uppercase">{{ $row['name'] }}</td>
                                    <td class="border border-black text-center py-1 font-mono {{ ($row['tl_psw_1_count'] ?? 0) > 0 ? 'font-bold text-amber-800' : 'text-slate-700' }}">
                                        {{ $row['tl_psw_1_count'] ?? 0 }}
                                    </td>
                                    <td class="border border-black text-center py-1 font-mono {{ ($row['tl_psw_2_count'] ?? 0) > 0 ? 'font-bold text-rose-700' : 'text-slate-700' }}">
                                        {{ $row['tl_psw_2_count'] ?? 0 }}
                                    </td>
                                    <td class="border border-black text-center py-1 font-mono {{ ($row['tl_psw_3_count'] ?? 0) > 0 ? 'font-bold text-rose-900' : 'text-slate-700' }}">
                                        {{ $row['tl_psw_3_count'] ?? 0 }}
                                    </td>
                                    <td class="border border-black text-center py-1 px-1.5 font-mono font-extrabold {{ ($row['total_deduction_percentage'] ?? 0) > 0 ? 'text-rose-800' : 'text-emerald-800' }}">
                                        {{ $row['total_potongan_display'] ?? 'NIHIL' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="border border-black text-center py-1.5 text-slate-500 italic">
                                        Tidak ada personil pada kelompok jabatan ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>

        <!-- Ketentuan & Penandatangan Resmi -->
        <div class="mt-4 page-break-inside-avoid flex flex-col sm:flex-row justify-between items-start gap-6">
            <div class="flex-1 text-[8.5px] text-slate-700 space-y-1">
                <div class="border border-slate-300 rounded-lg p-2.5 bg-slate-50/70">
                    <p class="font-bold text-slate-900 mb-1 uppercase tracking-wide">Ketentuan &amp; Rules Potongan:</p>
                    <p>&bull; <strong>TELAT 1 / PSW 1</strong> = 0,5% &bull; <strong>TELAT 2 / PSW 2</strong> = 1,0% &bull; <strong>TELAT 3 / PSW 3</strong> = 1,5%</p>
                    <p>&bull; Lupa absen masuk/keluar (LAM/LAP) lebih dari 3 hari kerja dikenakan potongan <strong>2,5%</strong>.</p>
                    <p>&bull; <strong>Surat Tugas (ST)</strong> yang dilengkapi bukti surat tugas dihitung hadir (<strong>0% potongan</strong>).</p>
                </div>
                <p class="text-[8px] text-slate-500 pt-1">
                    Dicetak melalui HRIS PPNPN Kanwil DJPb Provinsi Lampung &bull; {{ $printedAt->copy()->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                </p>
            </div>

            <div class="text-left w-64 shrink-0 text-black ml-auto text-[10px]">
                <p>Bandar Lampung, {{ $printedAt->copy()->locale('id')->translatedFormat('d F Y') }}</p>
                <p class="font-bold mt-0.5">{{ $ppkTitle }}</p>

                <div class="h-14 flex items-center my-1">
                    <div class="border border-dashed border-slate-400 rounded px-2.5 py-1.5 text-slate-600 text-[8px]">
                        <span class="block italic font-semibold text-slate-800">Ditandatangani secara elektronik</span>
                    </div>
                </div>

                <p class="font-bold underline underline-offset-2 text-[10.5px] text-black">{{ $ppkName }}</p>
                @if($ppkNip)
                    <p class="text-[9.5px] font-mono text-slate-800 mt-0.5">NIP {{ $ppkNip }}</p>
                @endif
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- HALAMAN 2 (LANDSCAPE): MATRIKS HARIAN KEHADIRAN (`REKAP ABSEN`)       -->
    <!-- ===================================================================== -->
    <div class="page-landscape matrix-sheet max-w-7xl mx-auto bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3 pb-2 border-b-2 border-black">
            <div>
                <h2 class="text-[12px] font-extrabold uppercase tracking-wide text-black">
                    MATRIKS REKAPITULASI KEHADIRAN HARIAN (JADWAL JAGA) &mdash; PERIODE {{ $dailyRecap['cutoff_label'] }}
                </h2>
                <p class="text-[9px] text-slate-600">
                    Kantor Wilayah Direktorat Jenderal Perbendaharaan Provinsi Lampung &bull; Rentang {{ $dailyRecap['total_days'] }} Hari
                </p>
            </div>
            <span class="text-[9px] font-mono font-bold px-2 py-0.5 rounded bg-slate-100 border border-slate-300 text-slate-800">
                Halaman 2 &bull; Lampiran Matriks Harian
            </span>
        </div>

        @php
            $dates = $dailyRecap['dates'];
            $monthSpans = $dailyRecap['month_spans'];
            $satpamRows = $dailyRecap['satpam_rows'];
            $nonSatpamRows = $dailyRecap['non_satpam_rows'];
        @endphp

        <div class="overflow-x-auto space-y-4">
            <!-- BLOK 1: SATPAM -->
            <div>
                <table class="template-table border border-black text-[7.5px]">
                    <thead>
                        <tr class="bg-slate-100 font-bold text-black">
                            <th rowspan="2" class="border border-black px-1 py-1 text-left min-w-[115px]">SATPAM</th>
                            @foreach($monthSpans as $span)
                                <th colspan="{{ $span['col_count'] }}" class="border border-black px-1 py-0.5 text-center bg-blue-50 text-[#0B2A4A]">
                                    {{ $span['label'] }}
                                </th>
                            @endforeach
                            <th colspan="14" class="border border-black px-1 py-0.5 text-center bg-slate-200">
                                REKAP BULANAN ({{ $dailyRecap['total_days'] }} HARI)
                            </th>
                        </tr>
                        <tr class="bg-slate-50 text-center font-bold">
                            @foreach($dates as $d)
                                <th class="border border-black px-0.5 py-0.5 min-w-[16px] {{ $d['is_national_holiday'] ? 'bg-red-100 text-red-800' : ($d['is_holiday'] ? 'bg-slate-200 text-slate-600' : '') }}">
                                    {{ $d['day'] }}
                                </th>
                            @endforeach
                            <th class="border border-black px-1 py-0.5">P</th>
                            <th class="border border-black px-1 py-0.5">M</th>
                            <th class="border border-black px-1 py-0.5">HK</th>
                            <th class="border border-black px-1 py-0.5">Lbr</th>
                            <th class="border border-black px-1 py-0.5">Hdr</th>
                            <th class="border border-black px-1 py-0.5 bg-indigo-50 text-indigo-900">ST</th>
                            <th class="border border-black px-1 py-0.5">I</th>
                            <th class="border border-black px-1 py-0.5">C</th>
                            <th class="border border-black px-1 py-0.5">S</th>
                            <th class="border border-black px-1 py-0.5">A</th>
                            <th class="border border-black px-1 py-0.5">Lupa</th>
                            <th class="border border-black px-1 py-0.5">TL1</th>
                            <th class="border border-black px-1 py-0.5">TL2</th>
                            <th class="border border-black px-1 py-0.5">TL3</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($satpamRows as $sRow)
                            <tr>
                                <td class="border border-black px-1 py-0.5 font-bold uppercase whitespace-nowrap">{{ $sRow['name'] }}</td>
                                @foreach($dates as $d)
                                    @php
                                        $c = $sRow['cells'][$d['date']]['code'] ?? '';
                                        $cellBg = match(true) {
                                            $c === 'ST' => 'bg-indigo-100 text-indigo-900 font-bold',
                                            in_array($c, ['TL1','TL2','TL3','PSW1','PSW2','PSW3','A','L'], true) => 'bg-rose-100 text-rose-900 font-bold',
                                            in_array($c, ['C','I','S'], true) => 'bg-sky-100 text-sky-900 font-bold',
                                            $d['is_national_holiday'] => 'bg-red-50',
                                            $d['is_holiday'] => 'bg-slate-100',
                                            default => '',
                                        };
                                    @endphp
                                    <td class="border border-black text-center font-mono py-0.5 {{ $cellBg }}">{{ $c }}</td>
                                @endforeach
                                <td class="border border-black text-center font-mono">{{ $sRow['p_count'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['m_count'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['work_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['holiday_days'] }}</td>
                                <td class="border border-black text-center font-mono font-bold">{{ $sRow['present_days'] }}</td>
                                <td class="border border-black text-center font-mono font-bold text-indigo-800">{{ $sRow['duty_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['permit_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['leave_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['sick_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['alpha_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['lupa_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['tl_psw_1'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['tl_psw_2'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $sRow['tl_psw_3'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($dates) + 15 }}" class="border border-black text-center py-1 text-slate-400">Tidak ada data Satpam.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- BLOK 2: NON SATPAM -->
            <div>
                <table class="template-table border border-black text-[7.5px]">
                    <thead>
                        <tr class="bg-slate-50 text-center">
                            <th class="border border-black px-1 py-0.5 text-left italic font-semibold text-slate-600 min-w-[115px]">Hari Libur?</th>
                            @foreach($dates as $d)
                                <th class="border border-black px-0.5 py-0.5 font-bold {{ $d['is_national_holiday'] ? 'bg-red-100 text-red-700' : ($d['is_holiday'] ? 'bg-slate-200 text-slate-600' : '') }}">
                                    {{ $d['is_holiday'] ? 'L' : '' }}
                                </th>
                            @endforeach
                            <th colspan="12" class="border border-black px-1 py-0.5 bg-slate-100 text-slate-700 font-bold">REKAP NON-SATPAM</th>
                        </tr>
                        <tr class="bg-slate-100 text-center font-bold text-black">
                            <th class="border border-black px-1 py-0.5 text-left">NON SATPAM</th>
                            @foreach($dates as $d)
                                <th class="border border-black px-0.5 py-0.5 min-w-[16px] {{ $d['is_national_holiday'] ? 'bg-red-100 text-red-800' : ($d['is_holiday'] ? 'bg-slate-200 text-slate-600' : '') }}">
                                    {{ $d['day'] }}
                                </th>
                            @endforeach
                            <th class="border border-black px-1 py-0.5">HK</th>
                            <th class="border border-black px-1 py-0.5">Lbr</th>
                            <th class="border border-black px-1 py-0.5">Hdr</th>
                            <th class="border border-black px-1 py-0.5 bg-indigo-50 text-indigo-900">ST</th>
                            <th class="border border-black px-1 py-0.5">I</th>
                            <th class="border border-black px-1 py-0.5">C</th>
                            <th class="border border-black px-1 py-0.5">S</th>
                            <th class="border border-black px-1 py-0.5">A</th>
                            <th class="border border-black px-1 py-0.5">Lupa</th>
                            <th class="border border-black px-1 py-0.5">TL1</th>
                            <th class="border border-black px-1 py-0.5">TL2</th>
                            <th class="border border-black px-1 py-0.5">TL3</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($nonSatpamRows as $nsRow)
                            <tr>
                                <td class="border border-black px-1 py-0.5 font-bold uppercase whitespace-nowrap">{{ $nsRow['name'] }}</td>
                                @foreach($dates as $d)
                                    @php
                                        $c = $nsRow['cells'][$d['date']]['code'] ?? '';
                                        $cellBg = match(true) {
                                            $c === 'ST' => 'bg-indigo-100 text-indigo-900 font-bold',
                                            in_array($c, ['TL1','TL2','TL3','PSW1','PSW2','PSW3','A','L'], true) => 'bg-rose-100 text-rose-900 font-bold',
                                            in_array($c, ['C','I','S'], true) => 'bg-sky-100 text-sky-900 font-bold',
                                            $d['is_national_holiday'] => 'bg-red-50',
                                            $d['is_holiday'] => 'bg-slate-100',
                                            default => '',
                                        };
                                    @endphp
                                    <td class="border border-black text-center font-mono py-0.5 {{ $cellBg }}">{{ $c }}</td>
                                @endforeach
                                <td class="border border-black text-center font-mono">{{ $nsRow['work_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $nsRow['holiday_days'] }}</td>
                                <td class="border border-black text-center font-mono font-bold">{{ $nsRow['present_days'] }}</td>
                                <td class="border border-black text-center font-mono font-bold text-indigo-800">{{ $nsRow['duty_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $nsRow['permit_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $nsRow['leave_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $nsRow['sick_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $nsRow['alpha_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $nsRow['lupa_days'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $nsRow['tl_psw_1'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $nsRow['tl_psw_2'] }}</td>
                                <td class="border border-black text-center font-mono">{{ $nsRow['tl_psw_3'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($dates) + 13 }}" class="border border-black text-center py-1 text-slate-400">Tidak ada data Non Satpam.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Matrix Legend -->
        <div class="mt-3 pt-2 border-t border-slate-200 flex flex-wrap items-center gap-x-4 gap-y-1 text-[8px] text-slate-700">
            <span class="font-bold text-black">Keterangan Kode Matriks:</span>
            <span><strong>h</strong> = Hadir</span>
            <span><strong>P</strong> = Satpam Shift Pagi</span>
            <span><strong>M</strong> = Satpam Shift Malam</span>
            <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-900 font-bold">ST = Surat Tugas (Dianggap Hadir)</span>
            <span><strong>C</strong> = Cuti</span>
            <span><strong>I</strong> = Izin</span>
            <span><strong>S</strong> = Sakit</span>
            <span><strong>A</strong> = Alpa</span>
            <span><strong>L (cell)</strong> = Lupa Absen (LAM/LAP)</span>
            <span><strong>L (baris Libur)</strong> = Akhir Pekan / Libur Nasional</span>
            <span><strong>TL1-3 / PSW1-3</strong> = Terlambat / Pulang Sebelum Waktu</span>
        </div>
    </div>

</body>
</html>
