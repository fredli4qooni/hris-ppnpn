<x-filament-panels::page>
    <style>
        .tac-select {
            appearance: none;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 7px 32px 7px 12px;
            font-size: 12px;
            font-weight: 600;
            color: #1e293b;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 8px center;
            background-size: 14px;
            outline: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .tac-select:focus {
            border-color: #0058a8;
            box-shadow: 0 0 0 3px rgba(0, 88, 168, 0.15);
            background-color: #ffffff;
        }
    </style>

    @php
        $payroll = $this->getPayrollData();
        $closing = $payroll['closing'];
        $isLocked = $payroll['is_locked'];
        $items = $payroll['items'];
        $totals = $payroll['totals'];
        $employeeOptions = $payroll['employee_options'] ?? [];
        $activeEmployeeId = $payroll['selected_employee_id'] ?? null;
        $dailyDetails = $payroll['daily_details'] ?? [];
        $selectedEmployeeItem = $activeEmployeeId !== null && count($items) === 1 ? $items[0] : null;
    @endphp

    <div class="space-y-5">
        <!-- Filter & Navigation Bar -->
        <div class="bg-white border border-gray-200 rounded-2xl p-4 shadow-xs">
            <form method="GET" action="{{ route('filament.admin.pages.manage-monthly-closing') }}" class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wider">Pilih Periode:</span>
                    <select name="month" onchange="this.form.submit()" class="tac-select">
                        @foreach(\App\Models\MonthlyPeriodClosing::MONTH_NAMES as $num => $name)
                            <option value="{{ $num }}" {{ $selectedMonth === $num ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>

                    <select name="year" onchange="this.form.submit()" class="tac-select">
                        @foreach([2025, 2026, 2027] as $y)
                            <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                        @endforeach
                    </select>

                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wider pl-1">Pegawai:</span>
                    <select name="employee_id" onchange="this.form.submit()" class="tac-select max-w-[260px]">
                        <option value="">Semua Pegawai ({{ count($employeeOptions) }} PPNPN)</option>
                        @foreach($employeeOptions as $opt)
                            <option value="{{ $opt['id'] }}" {{ $activeEmployeeId === $opt['id'] ? 'selected' : '' }}>
                                {{ $opt['name'] }} ({{ $opt['employee_code'] }})
                            </option>
                        @endforeach
                    </select>

                    @if($activeEmployeeId !== null)
                        <a
                            href="{{ route('filament.admin.pages.manage-monthly-closing', ['month' => $selectedMonth, 'year' => $selectedYear]) }}"
                            class="px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-[11px] font-bold rounded-xl transition"
                        >
                            Reset Filter
                        </a>
                    @endif

                    <noscript>
                        <button type="submit" class="px-3.5 py-1.5 bg-[#0058A8] hover:bg-[#004787] text-white text-xs font-bold rounded-xl transition">
                            Tampilkan Rekap
                        </button>
                    </noscript>
                </div>

                <!-- Lock Status & Cut-Off Pill -->
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-blue-50 text-[#0058A8] border border-blue-200 rounded-full text-xs font-bold">
                        <span>Cut-Off: {{ $payroll['cutoff_period_label'] }}</span>
                    </span>
                    @if($isLocked)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-full text-xs font-bold">
                            <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                            <span>TERKUNCI (READ ONLY)</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-full text-xs font-bold">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            <span>TERBUKA (DRAF BERJALAN)</span>
                        </span>
                    @endif
                </div>
            </form>
        </div>

        <!-- Status Alert Banner -->
        @if($isLocked)
            <div class="bg-blue-50/80 border border-blue-200 rounded-2xl p-4 flex items-start space-x-3 text-xs text-blue-900 shadow-xs">
                <svg class="w-5 h-5 text-[#0058A8] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                <div>
                    <h4 class="font-bold text-sm text-blue-950">Periode {{ $payroll['period_label'] }} Telah Dikunci Resmi</h4>
                    <p class="mt-0.5 text-blue-800">
                        Dikunci pada {{ $closing?->closed_at?->translatedFormat('d F Y, H:i') }} WIB oleh {{ $closing?->closedBy?->name ?? 'Admin' }}. Seluruh mutasi presensi dan perizinan pada bulan ini dinonaktifkan (READ ONLY permanen).
                    </p>
                    @if($closing?->notes)
                        <p class="mt-1 text-[11px] text-blue-700 italic">Catatan: "{{ $closing->notes }}"</p>
                    @endif
                </div>
            </div>
        @else
            <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4 flex items-start space-x-3 text-xs text-amber-900 shadow-xs">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    <h4 class="font-bold text-sm text-amber-950">Kalkulasi Berjalan (Draf Periode {{ $payroll['period_label'] }})</h4>
                    <p class="mt-0.5 text-amber-800">
                        Persentase keterlambatan (TL) dan penetapan sanksi disiplin aktif dihitung otomatis secara real-time dari rekaman absensi harian (tanpa nominal keuangan). Klik tombol <strong>Kunci &amp; Tutup Periode</strong> di atas untuk menetapkan rekapitulasi resmi.
                    </p>
                </div>
            </div>
        @endif

        <!-- KPI Summary Metrics Grid (Non-Financial: Attendance & TL Percentage Only) -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            @if($selectedEmployeeItem)
                <div class="bg-gradient-to-br from-[#091F3A] to-[#0058A8] text-white p-3.5 rounded-2xl border border-blue-900/20 shadow-sm">
                    <span class="text-[10px] text-[#F8B810] uppercase font-bold tracking-wider block">Kalkulator Per User</span>
                    <div class="text-sm font-extrabold text-white mt-1 truncate" title="{{ $selectedEmployeeItem['name'] }}">
                        {{ $selectedEmployeeItem['name'] }}
                    </div>
                    <div class="text-[10px] font-mono text-blue-100/90 mt-0.5 truncate">
                        {{ $selectedEmployeeItem['employee_code'] }} &bull; {{ $selectedEmployeeItem['position_name'] }}
                    </div>
                </div>
            @else
                <div class="bg-gradient-to-br from-white to-slate-50 p-3.5 rounded-2xl border border-[#D5E0EC] border-t-4 border-t-[#0B2A4A] shadow-sm">
                    <span class="text-[10px] text-slate-600 uppercase font-bold tracking-wider block">Total Personil</span>
                    <div class="text-xl font-extrabold text-[#0B2A4A] mt-1">
                        {{ $totals['total_employees'] }} <span class="text-xs font-normal text-slate-500">PPNPN</span>
                    </div>
                </div>
            @endif

            <div class="bg-gradient-to-br from-white to-blue-50/75 p-3.5 rounded-2xl border border-blue-200/80 border-t-4 border-t-[#0058A8] shadow-sm">
                <span class="text-[10px] text-[#0058A8] uppercase font-bold tracking-wider block">Pegawai Terlambat (TL)</span>
                <div class="text-xl font-extrabold font-mono text-[#0B2A4A] mt-1">
                    {{ $totals['late_employees_count'] }} <span class="text-xs font-sans font-normal text-slate-500">PPNPN</span>
                </div>
            </div>

            <div class="bg-gradient-to-br from-white to-sky-50/75 p-3.5 rounded-2xl border border-sky-200/80 border-t-4 border-t-sky-600 shadow-sm">
                <span class="text-[10px] text-sky-900 uppercase font-bold tracking-wider block">Total Kejadian TL</span>
                <div class="text-xl font-extrabold font-mono text-sky-900 mt-1">
                    {{ $totals['total_tl_events'] }} <span class="text-xs font-sans font-normal text-slate-500">Kali</span>
                </div>
                <div class="text-[10px] font-mono text-slate-500 mt-0.5 truncate">
                    TL1: {{ $totals['total_tl_1_count'] }} &bull; TL2: {{ $totals['total_tl_2_count'] }} &bull; TL3: {{ $totals['total_tl_3_count'] }}
                </div>
            </div>

            <div class="bg-gradient-to-br from-white to-amber-50/80 p-3.5 rounded-2xl border border-amber-200/80 border-t-4 border-t-[#F8B810] shadow-sm">
                <span class="text-[10px] text-amber-800 uppercase font-bold tracking-wider block">Akumulasi 1 (% TL)</span>
                <div class="text-xl font-extrabold font-mono text-amber-700 mt-1">
                    {{ number_format($totals['total_tl_percentage'], 1, ',', '.') }}%
                </div>
            </div>

            <div class="bg-gradient-to-br from-white to-rose-50/75 p-3.5 rounded-2xl border border-rose-200/80 border-t-4 border-t-rose-500 shadow-sm">
                <span class="text-[10px] text-rose-700 uppercase font-bold tracking-wider block">Akumulasi 2 (% SP)</span>
                <div class="text-xl font-extrabold font-mono text-rose-700 mt-1">
                    {{ number_format($totals['total_sp_percentage'], 1, ',', '.') }}%
                </div>
            </div>

            <div class="bg-gradient-to-br from-rose-50 to-red-100/60 p-3.5 rounded-2xl border border-rose-300/80 border-t-4 border-t-[#C62828] shadow-sm">
                <span class="text-[10px] text-rose-900 uppercase font-bold tracking-wider block">Total Persentase (%)</span>
                <div class="text-xl font-extrabold font-mono text-rose-900 mt-1">
                    {{ number_format($totals['total_deduction_percentage'], 1, ',', '.') }}%
                </div>
            </div>
        </div>

        <!-- Main Table Container -->
        <div class="bg-white border border-[#D5E0EC] rounded-2xl shadow-sm overflow-hidden">
            <div class="p-4 bg-gradient-to-r from-[#091F3A] via-[#0F3566] to-[#0058A8] text-white border-b-2 border-[#F8B810] flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-xl bg-white/15 border border-white/20 text-[#F8B810] flex items-center justify-center font-bold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-extrabold text-white uppercase tracking-wider">
                            Rincian Rekapitulasi Kehadiran &amp; % TL Per Pegawai ({{ count($items) }} PPNPN)
                        </h3>
                        <p class="text-[11px] text-blue-100/90">Pemisahan Tegas Akumulasi 1 (% TL Lampiran IV) vs Akumulasi 2 (% Sanksi SP Lampiran III)</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a 
                        href="{{ route('admin.payroll.export-excel', ['year' => $selectedYear, 'month' => $selectedMonth]) }}" 
                        class="px-3 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl transition shadow-xs"
                    >
                        Unduh Excel (.xlsx)
                    </a>
                    <a 
                        href="{{ route('admin.payroll.export-pdf', ['year' => $selectedYear, 'month' => $selectedMonth]) }}" 
                        target="_blank"
                        class="px-3 py-1.5 bg-[#F8B810] hover:bg-amber-400 text-[#091F3A] text-xs font-bold rounded-xl transition shadow-xs"
                    >
                        Pratinjau Cetak PDF
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-[11px] text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-[10px] font-bold text-gray-700 uppercase border-b-2 border-gray-200 whitespace-nowrap">
                            <th class="py-2.5 px-3 text-center whitespace-nowrap">No</th>
                            <th class="py-2.5 px-3 min-w-[220px] whitespace-nowrap">Pegawai</th>
                            <th class="py-2.5 px-2 text-center text-emerald-700 whitespace-nowrap" title="Hadir Tepat Waktu & Surat Tugas">Hadir</th>
                            <th class="py-2.5 px-2 text-center text-indigo-700 whitespace-nowrap" title="Surat Tugas (Dianggap Hadir)">ST</th>
                            <th class="py-2.5 px-2 text-center text-gray-600 whitespace-nowrap" title="Toleransi Lunas">Tol.</th>
                            <th class="py-2.5 px-2 text-center whitespace-nowrap" title="TL 1 / PSW 1 (0,5%)">TL1/PSW1</th>
                            <th class="py-2.5 px-2 text-center whitespace-nowrap" title="TL 2 / PSW 2 (1,0%)">TL2/PSW2</th>
                            <th class="py-2.5 px-2 text-center whitespace-nowrap" title="TL 3 / PSW 3 (1,5%)">TL3/PSW3</th>
                            <th class="py-2.5 px-2 text-center whitespace-nowrap" title="Lupa Absen Masuk/Pulang (>3 hk = 2,5%)">Lupa</th>
                            <th class="py-2.5 px-2 text-center whitespace-nowrap" title="Cuti / Izin">Cuti</th>
                            <th class="py-2.5 px-2 text-center whitespace-nowrap" title="Alpa">Alpa</th>
                            <th class="py-2.5 px-3 text-right bg-blue-50/70 text-blue-900 font-bold border-x border-blue-100 min-w-[115px] whitespace-nowrap">% TL (Akum 1)</th>
                            <th class="py-2.5 px-3 text-center bg-amber-50/70 text-amber-900 font-bold min-w-[140px] whitespace-nowrap">Sanksi SP (Akum 2)</th>
                            <th class="py-2.5 px-3 text-right bg-amber-50/70 text-amber-900 font-bold border-r border-amber-100 min-w-[85px] whitespace-nowrap">% SP</th>
                            <th class="py-2.5 px-3 text-right text-rose-800 font-bold min-w-[95px] whitespace-nowrap">Total Potongan</th>
                            <th class="py-2.5 px-3 min-w-[165px] whitespace-nowrap">Keterangan Lembur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($items as $idx => $row)
                            <tr class="hover:bg-blue-50/20 transition">
                                <td class="py-2.5 px-3 text-gray-400 font-mono text-center whitespace-nowrap">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3">
                                    <a
                                        href="{{ route('filament.admin.pages.manage-monthly-closing', ['month' => $selectedMonth, 'year' => $selectedYear, 'employee_id' => $row['employee_id']]) }}"
                                        class="group block"
                                        title="Buka kalkulator per user untuk {{ $row['name'] }}"
                                    >
                                        <div class="font-bold text-gray-900 group-hover:text-[#0058A8] leading-tight flex items-center gap-1.5">
                                            <span>{{ $row['name'] }}</span>
                                            @if($activeEmployeeId === null)
                                                <span class="text-[10px] font-semibold text-[#0058A8] opacity-75 group-hover:opacity-100">&rarr;</span>
                                            @endif
                                        </div>
                                        <div class="text-[10px] text-gray-500 font-mono flex items-center gap-1.5 mt-0.5 leading-tight">
                                            <span class="whitespace-nowrap">{{ $row['employee_code'] }}</span>
                                            <span class="text-gray-300 select-none">&bull;</span>
                                            <span class="text-[#0058A8] font-semibold truncate">{{ $row['position_name'] }}</span>
                                        </div>
                                    </a>
                                </td>
                                <td class="py-2 px-2 text-center font-mono font-bold text-emerald-700 whitespace-nowrap">{{ $row['on_time_count'] }}</td>
                                <td class="py-2 px-2 text-center font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $row['duty_count'] ?? 0 }}</td>
                                <td class="py-2 px-2 text-center font-mono text-gray-600 whitespace-nowrap">{{ $row['tolerance_compensated_count'] }}</td>
                                <td class="py-2 px-2 text-center font-mono whitespace-nowrap {{ ($row['tl_psw_1_count'] ?? 0) > 0 ? 'text-amber-700 font-bold' : 'text-gray-400' }}">{{ $row['tl_psw_1_count'] ?? $row['tl_1_count'] }}</td>
                                <td class="py-2 px-2 text-center font-mono whitespace-nowrap {{ ($row['tl_psw_2_count'] ?? 0) > 0 ? 'text-rose-700 font-bold' : 'text-gray-400' }}">{{ $row['tl_psw_2_count'] ?? $row['tl_2_count'] }}</td>
                                <td class="py-2 px-2 text-center font-mono whitespace-nowrap {{ ($row['tl_psw_3_count'] ?? 0) > 0 ? 'text-rose-900 font-bold' : 'text-gray-400' }}">{{ $row['tl_psw_3_count'] ?? $row['tl_3_count'] }}</td>
                                <td class="py-2 px-2 text-center font-mono whitespace-nowrap {{ ($row['lupa_absen_count'] ?? 0) > 3 ? 'text-rose-700 font-bold' : 'text-gray-500' }}">{{ $row['lupa_absen_count'] ?? 0 }}</td>
                                <td class="py-2 px-2 text-center font-mono text-blue-700 font-medium whitespace-nowrap">{{ $row['leave_count'] }}</td>
                                <td class="py-2 px-2 text-center font-mono whitespace-nowrap {{ $row['alpha_count'] > 0 ? 'text-red-700 font-bold' : 'text-gray-400' }}">{{ $row['alpha_count'] }}</td>

                                <!-- Akumulasi 1 (% TL) -->
                                <td class="py-2.5 px-3 text-right font-mono bg-blue-50/20 border-x border-blue-100/60 whitespace-nowrap">
                                    <span class="font-bold {{ $row['accumulation_1_tl_percentage'] > 0 ? 'text-amber-700' : 'text-gray-400' }}">
                                        {{ number_format($row['accumulation_1_tl_percentage'], 1, ',', '.') }}%
                                    </span>
                                </td>

                                <!-- Akumulasi 2 (Sanksi SP) -->
                                <td class="py-2.5 px-3 text-center bg-amber-50/20 whitespace-nowrap">
                                    @if($row['accumulation_2_sanction_type'])
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-100 text-rose-800 border border-rose-200 whitespace-nowrap">
                                            {{ str_replace('_', ' ', $row['accumulation_2_sanction_type']) }}
                                        </span>
                                    @else
                                        <span class="text-gray-400 text-[10px]">-</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono bg-amber-50/20 border-r border-amber-100/60 whitespace-nowrap">
                                    <span class="font-bold {{ $row['accumulation_2_sanction_percentage'] > 0 ? 'text-rose-700' : 'text-gray-400' }}">
                                        {{ number_format($row['accumulation_2_sanction_percentage'], 1, ',', '.') }}%
                                    </span>
                                </td>

                                <!-- Total Persentase -->
                                <td class="py-2.5 px-3 text-right font-mono font-extrabold whitespace-nowrap {{ $row['total_deduction_percentage'] > 0 ? 'text-rose-800' : 'text-emerald-700' }}">
                                    {{ $row['total_potongan_display'] ?? number_format($row['total_deduction_percentage'], 1, ',', '.').'%' }}
                                </td>
                                <td class="py-2.5 px-3 text-[10px] whitespace-nowrap">
                                    @if($row['has_overtime_letter'] ?? false)
                                        <span class="inline-block px-2 py-0.5 rounded-full font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            {{ (float) ($row['overtime_hours_with_letter'] ?? 0) }}j &bull; Ada Surat ({{ implode(', ', $row['overtime_letter_numbers'] ?? []) }})
                                        </span>
                                    @elseif(($row['overtime_hours_without_letter'] ?? 0) > 0)
                                        <span class="inline-block px-2 py-0.5 rounded-full font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            {{ (float) $row['overtime_hours_without_letter'] }}j &bull; Tanpa Surat
                                        </span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="16" class="py-8 text-center text-gray-400">
                                    Tidak ada pegawai aktif yang terdaftar dalam sistem.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-gray-50 font-bold text-gray-900 border-t-2 border-gray-300 whitespace-nowrap">
                            <td colspan="2" class="py-3 px-3 uppercase tracking-wider text-[10px] text-gray-700">
                                Total Keseluruhan ({{ $totals['total_employees'] }} Personil)
                            </td>
                            <td class="py-3 px-2 text-center font-mono text-emerald-800">{{ $totals['total_on_time_count'] }}</td>
                            <td class="py-3 px-2 text-center font-mono text-indigo-700">{{ $totals['total_duty_count'] ?? 0 }}</td>
                            <td class="py-3 px-2 text-center font-mono text-gray-700">{{ $totals['total_tolerance_count'] }}</td>
                            <td class="py-3 px-2 text-center font-mono text-amber-800">{{ $totals['total_tl_psw_1_count'] ?? $totals['total_tl_1_count'] }}</td>
                            <td class="py-3 px-2 text-center font-mono text-rose-700">{{ $totals['total_tl_psw_2_count'] ?? $totals['total_tl_2_count'] }}</td>
                            <td class="py-3 px-2 text-center font-mono text-rose-900">{{ $totals['total_tl_psw_3_count'] ?? $totals['total_tl_3_count'] }}</td>
                            <td class="py-3 px-2 text-center font-mono text-gray-700">{{ $totals['total_lupa_count'] ?? 0 }}</td>
                            <td class="py-3 px-2 text-center font-mono text-blue-700">{{ $totals['total_leave_count'] }}</td>
                            <td class="py-3 px-2 text-center font-mono text-red-700">{{ $totals['total_alpha_count'] }}</td>
                            <td class="py-3 px-3 text-right font-mono text-amber-700 bg-blue-50/30 border-x border-blue-100/60">
                                {{ number_format($totals['total_tl_percentage'], 1, ',', '.') }}%
                            </td>
                            <td class="py-3 px-3 text-center text-[10px] text-gray-500 font-normal bg-amber-50/30">
                                &mdash; Terpisah &mdash;
                            </td>
                            <td class="py-3 px-3 text-right font-mono text-rose-700 bg-amber-50/30 border-r border-amber-100/60">
                                {{ number_format($totals['total_sp_percentage'], 1, ',', '.') }}%
                            </td>
                            <td class="py-3 px-3 text-right font-mono font-extrabold text-rose-800">
                                {{ number_format($totals['total_deduction_percentage'], 1, ',', '.') }}%
                            </td>
                            <td class="py-3 px-3 text-[10px] text-[#0058A8] font-bold">
                                {{ count($payroll['overtime_letter_employees'] ?? []) }} Ada Surat Tugas
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Keterangan Pegawai Dalam Surat Tugas Lembur (Tutup Bulan) -->
        @php
            $overtimeLetterEmployees = $payroll['overtime_letter_employees'] ?? [];
        @endphp
        <div class="bg-white border border-gray-200 rounded-2xl shadow-xs overflow-hidden">
            <div class="p-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">
                        Keterangan Surat Tugas Lembur Periode {{ $payroll['period_label'] }} ({{ count($overtimeLetterEmployees) }} Pegawai)
                    </h3>
                    <p class="text-[11px] text-gray-500">
                        Daftar personil PPNPN yang tercantum dalam SPTPL resmi berstatus Disetujui (menampilkan total waktu lembur, tanpa tarif).
                    </p>
                </div>
                <a
                    href="{{ route('filament.admin.pages.overtime-recap-page', ['year' => $selectedYear, 'month' => $selectedMonth]) }}"
                    class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-[#0058A8] border border-blue-200 text-xs font-bold rounded-xl transition"
                >
                    Buka Rekap Lembur &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-[11px] text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-[10px] font-bold text-gray-700 uppercase border-b border-gray-200">
                            <th class="py-2 px-3 text-center">No</th>
                            <th class="py-2 px-3">Nama Pegawai</th>
                            <th class="py-2 px-3">Jabatan</th>
                            <th class="py-2 px-3">Nomor Surat Tugas Lembur (SPTPL)</th>
                            <th class="py-2 px-3 text-right">Total Waktu Lembur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($overtimeLetterEmployees as $otIdx => $otRow)
                            <tr>
                                <td class="py-2 px-3 text-center text-gray-400 font-mono">{{ $otIdx + 1 }}</td>
                                <td class="py-2 px-3 font-bold text-gray-900">
                                    {{ $otRow['name'] }}
                                    <span class="block text-[10px] font-mono font-normal text-gray-500">{{ $otRow['employee_code'] }}</span>
                                </td>
                                <td class="py-2 px-3 text-gray-700">{{ $otRow['position_name'] }}</td>
                                <td class="py-2 px-3 font-mono font-semibold text-[#0058A8]">{{ implode(', ', $otRow['letter_numbers']) }}</td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-emerald-700">{{ (float) $otRow['hours_with_letter'] }} Jam</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-gray-400">
                                    Belum ada pegawai yang tercantum pada Surat Tugas Lembur (SPTPL) periode {{ $payroll['period_label'] }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($selectedEmployeeItem)
            <!-- Per-User Daily Attendance & TL Percentage Breakdown -->
            <div class="bg-white border border-gray-200 rounded-2xl shadow-xs overflow-hidden">
                <div class="p-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">
                            Rincian Perhitungan Harian: {{ $selectedEmployeeItem['name'] }} ({{ count($dailyDetails) }} Hari)
                        </h3>
                        <p class="text-[11px] text-gray-500">
                            Menampilkan detail keterlambatan harian &amp; persentase Akumulasi 1 (% TL) untuk {{ $payroll['period_label'] }}
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-blue-50 text-[#0058A8] border border-blue-200 text-[11px] font-mono font-bold">
                        Total % TL: {{ number_format($selectedEmployeeItem['accumulation_1_tl_percentage'], 1, ',', '.') }}%
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-[11px] text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 text-[10px] font-bold text-gray-700 uppercase border-b border-gray-200 whitespace-nowrap">
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3">Kategori TL</th>
                                <th class="py-2.5 px-3 font-mono">Masuk</th>
                                <th class="py-2.5 px-3 font-mono">Pulang</th>
                                <th class="py-2.5 px-3 text-right">Persentase TL (%)</th>
                                <th class="py-2.5 px-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($dailyDetails as $detail)
                                <tr class="hover:bg-gray-50/70">
                                    <td class="py-2 px-3 font-semibold text-gray-900 whitespace-nowrap">{{ $detail['date'] }}</td>
                                    <td class="py-2 px-3 whitespace-nowrap">{{ $detail['status'] }}</td>
                                    <td class="py-2 px-3 whitespace-nowrap font-mono {{ $detail['tl_category'] !== 'NONE' ? 'text-rose-700 font-bold' : 'text-gray-400' }}">
                                        {{ $detail['tl_category'] }}
                                        @if($detail['late_minutes'] > 0)
                                            (+{{ $detail['late_minutes'] }}m)
                                        @endif
                                    </td>
                                    <td class="py-2 px-3 font-mono whitespace-nowrap">{{ $detail['check_in_at'] }}</td>
                                    <td class="py-2 px-3 font-mono whitespace-nowrap">{{ $detail['check_out_at'] }}</td>
                                    <td class="py-2 px-3 text-right font-mono font-bold whitespace-nowrap {{ ! $detail['is_exempted'] && $detail['deduction_percentage'] > 0 ? 'text-rose-700' : 'text-gray-400' }}">
                                        @if($detail['is_exempted'])
                                            <span class="text-emerald-700 font-bold">0% (Dispensasi)</span>
                                        @else
                                            {{ number_format($detail['deduction_percentage'], 1, ',', '.') }}%
                                        @endif
                                    </td>
                                    <td class="py-2 px-3 text-gray-600">{{ $detail['notes'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-gray-400">
                                        Belum ada catatan presensi untuk pegawai ini pada periode {{ $payroll['period_label'] }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
