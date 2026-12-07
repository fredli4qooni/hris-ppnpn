<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Honorarium PPNPN - {{ $period_label }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 12mm 12mm 12mm;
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
        table.payroll-table {
            border-collapse: collapse;
            width: 100%;
        }
        table.payroll-table thead {
            display: table-header-group;
        }
        table.payroll-table tbody tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .kop-divider {
            border-top: 2.5px solid #000000;
            border-bottom: 1px solid #000000;
            height: 4px;
            margin-top: 8px;
        }
        @media print {
            body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .no-print {
                display: none !important;
            }
            .paper-sheet {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
                max-width: none !important;
            }
            .page-break-inside-avoid {
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="p-4 md:p-6 text-[11px] leading-normal">

    <!-- Top Action Toolbar (Screen Only) -->
    <div class="no-print max-w-7xl mx-auto mb-5 bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-[#0058A8] flex items-center justify-center font-bold shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-bold text-sm text-slate-900">Dokumen Rekapitulasi Penggajian &amp; Potongan Resmi</h3>
                    <span class="whitespace-nowrap text-[10px] uppercase font-bold px-2.5 py-0.5 rounded-full border {{ $is_locked ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-amber-50 text-amber-800 border-amber-300' }}">
                        {{ $is_locked ? 'Terkunci / Final' : 'Draf Berjalan' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Periode {{ $period_label }} &bull; {{ $spkNumber }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.payroll.export-excel', ['year' => $year, 'month' => $month]) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-xl shadow-xs transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Unduh Excel (.csv)</span>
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

    <!-- Official Printable Paper Container -->
    <div class="paper-sheet max-w-7xl mx-auto bg-white border border-slate-200 rounded-2xl p-6 md:p-10 shadow-sm">

        <!-- Indonesian Ministry of Finance Official Header (KOP SURAT) -->
        <header class="mb-5">
            <div class="flex items-center justify-between gap-4">
                <div class="w-24 shrink-0 flex items-center justify-center">
                    <img
                        src="{{ asset('images/logo-djpb.png') }}"
                        alt="Logo Kementerian Keuangan Republik Indonesia - Kanwil DJPb Provinsi Lampung"
                        class="h-16 w-auto object-contain"
                    >
                </div>
                <div class="text-center flex-1">
                    <p class="text-[13px] font-bold uppercase tracking-[0.06em] text-black leading-tight">
                        KEMENTERIAN KEUANGAN REPUBLIK INDONESIA
                    </p>
                    <p class="text-[15px] font-extrabold uppercase tracking-[0.04em] text-black leading-tight mt-0.5">
                        DIREKTORAT JENDERAL PERBENDAHARAAN
                    </p>
                    <p class="text-[12px] font-bold uppercase tracking-[0.03em] text-black leading-tight mt-0.5">
                        KANTOR WILAYAH PROVINSI LAMPUNG
                    </p>
                    <p class="text-[9.5px] text-slate-700 mt-1.5 leading-snug">
                        Jalan Cut Mutia Nomor 23 A, Gulak Galik, Bandar Lampung 35214 &bull; Telepon: (0721) 487423 &bull; Faksimile: (0721) 487401
                    </p>
                    <p class="text-[9px] text-slate-600 leading-snug">
                        Laman: https://djpb.kemenkeu.go.id/kanwil/lampung/id/ &bull; Pos-el: kanwildjpb.lampung@kemenkeu.go.id
                    </p>
                </div>
                <!-- Symmetrical spacer to keep Kop Surat text perfectly centered -->
                <div class="w-24 shrink-0"></div>
            </div>
            <div class="kop-divider"></div>
        </header>

        <!-- Document Title & SPK Metadata -->
        <div class="text-center mb-5">
            <h1 class="text-[13px] font-extrabold uppercase tracking-wide underline underline-offset-4 text-black">
                DAFTAR REKAPITULASI KEHADIRAN DAN PEMOTONGAN HONORARIUM PPNPN
            </h1>
            <p class="text-[11px] font-bold text-slate-900 mt-1.5 uppercase">
                PERIODE BULAN: {{ strtoupper($period_label) }}
            </p>
            <p class="text-[10px] text-slate-700 mt-0.5">
                Berdasarkan Surat Perintah Kerja (SPK) Nomor: <strong class="text-black">{{ $spkNumber }}</strong>
            </p>
        </div>

        <!-- Detail Data Table -->
        <div class="overflow-x-auto">
            <table class="payroll-table border border-black text-[10px]">
                <thead>
                    <tr class="bg-slate-100 text-center font-bold text-black uppercase">
                        <th rowspan="2" class="border border-black px-1.5 py-2 w-8">No</th>
                        <th rowspan="2" class="border border-black px-2.5 py-2 min-w-[140px]">Nama PPNPN / NIP</th>
                        <th rowspan="2" class="border border-black px-2 py-2 min-w-[95px]">Posisi</th>
                        <th rowspan="2" class="border border-black px-2 py-2 whitespace-nowrap">Gaji Pokok (Rp)</th>
                        <th colspan="7" class="border border-black px-2 py-1.5 bg-slate-50">Rekapitulasi Kehadiran</th>
                        <th colspan="2" class="border border-black px-2 py-1.5 bg-blue-50/70">Akumulasi 1 (TL)</th>
                        <th colspan="3" class="border border-black px-2 py-1.5 bg-amber-50/70">Akumulasi 2 (Sanksi SP)</th>
                        <th rowspan="2" class="border border-black px-2 py-2 whitespace-nowrap">Total Potongan (Rp)</th>
                        <th rowspan="2" class="border border-black px-2 py-2 whitespace-nowrap">Honor Bersih (Rp)</th>
                    </tr>
                    <tr class="bg-slate-50 text-center font-semibold text-[9px] text-black">
                        <th class="border border-black px-1 py-1.5 w-9" title="Hadir Tepat Waktu">Hadir</th>
                        <th class="border border-black px-1 py-1.5 w-8" title="Toleransi Lunas">Tol.</th>
                        <th class="border border-black px-1 py-1.5 w-8" title="Terlambat 1 (0.5%)">TL1</th>
                        <th class="border border-black px-1 py-1.5 w-8" title="Terlambat 2 (1.0%)">TL2</th>
                        <th class="border border-black px-1 py-1.5 w-8" title="Terlambat 3 (1.5%)">TL3</th>
                        <th class="border border-black px-1 py-1.5 w-8" title="Cuti atau Izin">Cuti</th>
                        <th class="border border-black px-1 py-1.5 w-8" title="Alpa / Tanpa Keterangan">Alpa</th>
                        <th class="border border-black px-1.5 py-1.5 whitespace-nowrap bg-blue-50/40">% TL</th>
                        <th class="border border-black px-2 py-1.5 whitespace-nowrap bg-blue-50/40">Potongan TL</th>
                        <th class="border border-black px-1.5 py-1.5 whitespace-nowrap bg-amber-50/40">Tingkat</th>
                        <th class="border border-black px-1.5 py-1.5 whitespace-nowrap bg-amber-50/40">% SP</th>
                        <th class="border border-black px-2 py-1.5 whitespace-nowrap bg-amber-50/40">Potongan SP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $index => $row)
                        <tr class="{{ $index % 2 === 1 ? 'bg-slate-50/60' : 'bg-white' }}">
                            <td class="border border-black text-center py-1.5 px-1">{{ $index + 1 }}</td>
                            <td class="border border-black px-2.5 py-1.5 font-semibold text-black">
                                <div>{{ $row['name'] }}</div>
                                <div class="text-[8.5px] text-slate-600 font-mono font-normal">{{ $row['employee_code'] }}</div>
                            </td>
                            <td class="border border-black px-2 py-1.5 text-center text-slate-800">{{ $row['position_name'] }}</td>
                            <td class="border border-black px-2 py-1.5 text-right font-mono font-medium whitespace-nowrap">
                                {{ number_format($row['base_salary'], 0, ',', '.') }}
                            </td>
                            <td class="border border-black text-center py-1.5 font-mono text-emerald-800 font-semibold">{{ $row['on_time_count'] }}</td>
                            <td class="border border-black text-center py-1.5 font-mono">{{ $row['tolerance_compensated_count'] }}</td>
                            <td class="border border-black text-center py-1.5 font-mono {{ $row['tl_1_count'] > 0 ? 'text-amber-800 font-bold' : 'text-slate-600' }}">{{ $row['tl_1_count'] }}</td>
                            <td class="border border-black text-center py-1.5 font-mono {{ $row['tl_2_count'] > 0 ? 'text-rose-700 font-bold' : 'text-slate-600' }}">{{ $row['tl_2_count'] }}</td>
                            <td class="border border-black text-center py-1.5 font-mono {{ $row['tl_3_count'] > 0 ? 'text-rose-900 font-bold' : 'text-slate-600' }}">{{ $row['tl_3_count'] }}</td>
                            <td class="border border-black text-center py-1.5 font-mono text-blue-700">{{ $row['leave_count'] }}</td>
                            <td class="border border-black text-center py-1.5 font-mono {{ $row['alpha_count'] > 0 ? 'text-red-700 font-bold' : 'text-slate-600' }}">{{ $row['alpha_count'] }}</td>

                            <!-- Akumulasi 1 (TL) -->
                            <td class="border border-black text-center py-1.5 px-1.5 font-mono whitespace-nowrap">
                                {{ number_format($row['accumulation_1_tl_percentage'], 1, ',', '.') }}%
                            </td>
                            <td class="border border-black px-2 py-1.5 text-right font-mono whitespace-nowrap {{ $row['accumulation_1_tl_amount'] > 0 ? 'text-amber-800 font-semibold' : 'text-slate-600' }}">
                                {{ number_format($row['accumulation_1_tl_amount'], 0, ',', '.') }}
                            </td>

                            <!-- Akumulasi 2 (Sanksi SP) -->
                            <td class="border border-black text-center py-1.5 px-1.5 text-[9px] font-semibold whitespace-nowrap">
                                {{ $row['accumulation_2_sanction_type'] ? str_replace('_', ' ', $row['accumulation_2_sanction_type']) : '-' }}
                            </td>
                            <td class="border border-black text-center py-1.5 px-1.5 font-mono whitespace-nowrap">
                                {{ number_format($row['accumulation_2_sanction_percentage'], 1, ',', '.') }}%
                            </td>
                            <td class="border border-black px-2 py-1.5 text-right font-mono whitespace-nowrap {{ $row['accumulation_2_sanction_amount'] > 0 ? 'text-rose-700 font-semibold' : 'text-slate-600' }}">
                                {{ number_format($row['accumulation_2_sanction_amount'], 0, ',', '.') }}
                            </td>

                            <!-- Total Potongan & Net Honor -->
                            <td class="border border-black px-2 py-1.5 text-right font-mono font-bold whitespace-nowrap {{ $row['total_deduction_amount'] > 0 ? 'text-rose-800' : 'text-slate-600' }}">
                                {{ number_format($row['total_deduction_amount'], 0, ',', '.') }}
                            </td>
                            <td class="border border-black px-2 py-1.5 text-right font-mono font-extrabold whitespace-nowrap text-emerald-900">
                                {{ number_format($row['net_salary'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="18" class="border border-black text-center py-5 text-slate-500">
                                Tidak ada data pegawai aktif pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-slate-200/80 font-bold text-black border-t-2 border-black">
                        <td colspan="3" class="border border-black px-3 py-2 text-center uppercase tracking-wider">
                            Total Keseluruhan ({{ $totals['total_employees'] }} Personil)
                        </td>
                        <td class="border border-black px-2 py-2 text-right font-mono whitespace-nowrap">
                            {{ number_format($totals['total_base_salary'], 0, ',', '.') }}
                        </td>
                        <td colspan="8" class="border border-black text-center text-slate-600 font-normal text-[9px] italic">
                            &mdash; Akumulasi 1 (TL) &amp; Akumulasi 2 (SP) Terpisah &mdash;
                        </td>
                        <td class="border border-black px-2 py-2 text-right font-mono whitespace-nowrap text-amber-900">
                            {{ number_format($totals['total_tl_deduction'], 0, ',', '.') }}
                        </td>
                        <td colspan="2" class="border border-black"></td>
                        <td class="border border-black px-2 py-2 text-right font-mono whitespace-nowrap text-rose-900">
                            {{ number_format($totals['total_sp_deduction'], 0, ',', '.') }}
                        </td>
                        <td class="border border-black px-2 py-2 text-right font-mono font-extrabold whitespace-nowrap text-rose-900">
                            {{ number_format($totals['total_deductions_amount'], 0, ',', '.') }}
                        </td>
                        <td class="border border-black px-2 py-2 text-right font-mono font-extrabold whitespace-nowrap text-emerald-900">
                            {{ number_format($totals['total_net_salary'], 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Notes & Formal Approval Signature Block (PPK) -->
        <div class="mt-5 page-break-inside-avoid flex flex-col md:flex-row justify-between items-start gap-6">
            <div class="flex-1 flex flex-col justify-between self-stretch">
                <div class="text-[9.5px] text-slate-700 space-y-1 max-w-2xl">
                    <p class="font-bold text-slate-900">Catatan Hukum &amp; Ketentuan:</p>
                    <p>1. Perhitungan potongan keterlambatan masuk (Akumulasi 1) murni merujuk pada ketentuan Lampiran IV {{ $spkNumber }}.</p>
                    <p>2. Perhitungan potongan sanksi disiplin (Akumulasi 2) merujuk pada penetapan Surat Peringatan berdasarkan Lampiran III {{ $spkNumber }}.</p>
                    <p>3. Kedua akumulasi berdiri sendiri dan terpisah tanpa tumpang tindih (<em>Dual Accumulation Isolation</em>).</p>
                </div>

                <div class="mt-6 text-[9px] text-slate-500 space-y-0.5">
                    <p>Dokumen Resmi Dicetak Melalui HRIS PPNPN Kanwil DJPb Provinsi Lampung</p>
                    <p>Waktu Cetak: {{ $printedAt->copy()->locale('id')->translatedFormat('d F Y, H:i') }} WIB</p>
                    @if($closing)
                        <p class="font-medium text-slate-700">
                            Status Kunci: Dikunci oleh {{ $closing->closedBy?->name ?? 'Admin' }} pada {{ $closing->closed_at?->copy()->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                        </p>
                    @endif
                </div>
            </div>

            <div class="text-center w-72 shrink-0 text-black ml-auto">
                <p class="text-[10.5px]">Bandar Lampung, {{ $printedAt->copy()->locale('id')->translatedFormat('d F Y') }}</p>
                <p class="font-bold text-[10.5px] mt-0.5">{{ $ppkTitle }}</p>
                <p class="text-[10px] text-slate-800">Satker Kanwil DJPb Provinsi Lampung</p>

                <!-- Electronic Verification Space -->
                <div class="h-20 flex items-center justify-center my-1.5">
                    <div class="border border-dashed border-slate-400 rounded-lg px-3 py-2 text-center text-slate-600 text-[8px] max-w-[215px]">
                        <span class="block font-bold text-slate-800 tracking-wide">TERVERIFIKASI SISTEM ELEKTRONIK</span>
                        <span class="block text-[7.5px] text-slate-500 mt-0.5">Kanwil Ditjen Perbendaharaan Provinsi Lampung</span>
                    </div>
                </div>

                <p class="font-bold underline underline-offset-2 text-[11.5px] text-black">{{ $ppkName }}</p>
                @if($ppkNip)
                    <p class="text-[10px] font-mono text-slate-800 mt-0.5">NIP. {{ $ppkNip }}</p>
                @endif
            </div>
        </div>

    </div>

</body>
</html>
