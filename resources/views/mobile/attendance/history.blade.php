<x-layouts.mobile title="Riwayat Presensi">
    <div 
        x-data="{
            viewMode: 'calendar',
            showDetailModal: false,
            selectedItem: null,
            showDateModal: false,
            selectedDay: null,
            showStForm: false,
            stDragOver: false,
            stFileName: '',
            showHolidayModal: false,
            selectedHoliday: null,
            showKpiModal: false,
            kpiModalType: null,
            openDetail(item) {
                this.selectedItem = item;
                this.showDetailModal = true;
            },
            closeDetail() {
                this.showDetailModal = false;
                this.selectedItem = null;
            },
            openDateModal(dayPayload) {
                this.selectedDay = dayPayload;
                this.showStForm = false;
                this.stDragOver = false;
                this.stFileName = '';
                this.showDateModal = true;
            },
            closeDateModal() {
                this.showDateModal = false;
                this.showStForm = false;
                this.stDragOver = false;
                this.stFileName = '';
                this.selectedDay = null;
            },
            openStForm() {
                this.showStForm = true;
            },
            openHoliday(item) {
                this.selectedHoliday = item;
                this.showHolidayModal = true;
            },
            closeHoliday() {
                this.showHolidayModal = false;
                this.selectedHoliday = null;
            },
            openKpiModal(type) {
                this.kpiModalType = type;
                this.showKpiModal = true;
            },
            closeKpiModal() {
                this.showKpiModal = false;
                this.kpiModalType = null;
            }
        }"
        class="space-y-4"
    >
        <!-- Page Header & Period Navigation -->
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-4 space-y-3">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#0058A8] flex items-center justify-center font-bold shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 leading-tight">Riwayat Presensi</h2>
                        <span class="text-[11px] text-gray-400 font-medium">Rekap Kehadiran</span>
                    </div>
                </div>

                <!-- View Switcher: Kalender / Daftar -->
                <div class="inline-flex bg-gray-100 p-0.5 rounded-xl border border-gray-200/70">
                    <button 
                        type="button" 
                        @click="viewMode = 'calendar'"
                        :class="viewMode === 'calendar' ? 'bg-white text-[#0058A8] shadow-xs font-bold' : 'text-gray-500 hover:text-gray-800 font-medium'"
                        class="px-2.5 py-1 rounded-lg text-[11px] transition cursor-pointer"
                    >
                        Kalender
                    </button>
                    <button 
                        type="button" 
                        @click="viewMode = 'list'"
                        :class="viewMode === 'list' ? 'bg-white text-[#0058A8] shadow-xs font-bold' : 'text-gray-500 hover:text-gray-800 font-medium'"
                        class="px-2.5 py-1 rounded-lg text-[11px] transition cursor-pointer"
                    >
                        Daftar
                    </button>
                </div>
            </div>

            <!-- Month Navigator -->
            <div class="flex items-center justify-between gap-2 pt-1">
                <a 
                    href="{{ route('mobile.attendance.history', ['month' => $prevPeriod->month, 'year' => $prevPeriod->year]) }}" 
                    class="p-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-600 transition flex items-center justify-center shrink-0 border border-gray-200"
                    title="Bulan Sebelumnya"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                </a>

                <form method="GET" action="{{ route('mobile.attendance.history') }}" class="flex-1 flex items-center justify-center gap-1.5">
                    <select 
                        name="month" 
                        onchange="this.form.submit()" 
                        class="text-xs font-bold text-gray-800 bg-gray-50 border border-gray-200 rounded-xl px-2.5 py-1.5 focus:ring-2 focus:ring-[#0058A8] focus:outline-hidden"
                    >
                        @foreach($monthOptions as $mNum => $mLabel)
                            <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>
                                {{ $mLabel }}
                            </option>
                        @endforeach
                    </select>

                    <select 
                        name="year" 
                        onchange="this.form.submit()" 
                        class="text-xs font-bold text-gray-800 bg-gray-50 border border-gray-200 rounded-xl px-2.5 py-1.5 focus:ring-2 focus:ring-[#0058A8] focus:outline-hidden"
                    >
                        @for($y = 2024; $y <= 2028; $y++)
                            <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endfor
                    </select>
                </form>

                <a 
                    href="{{ route('mobile.attendance.history', ['month' => $nextPeriod->month, 'year' => $nextPeriod->year]) }}" 
                    class="p-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-600 transition flex items-center justify-center shrink-0 border border-gray-200"
                    title="Bulan Berikutnya"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </a>
            </div>
        </div>

        <!-- Interactive Monthly Calendar View (Default) -->
        <div x-show="viewMode === 'calendar'" class="bg-white rounded-3xl shadow-sm border border-gray-100 p-3.5 space-y-3">
            <!-- Day of Week Headers -->
            <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold tracking-wider pb-1 border-b border-gray-100">
                <div class="text-gray-500">SEN</div>
                <div class="text-gray-500">SEL</div>
                <div class="text-gray-500">RAB</div>
                <div class="text-gray-500">KAM</div>
                <div class="text-gray-500">JUM</div>
                <div class="text-rose-500">SAB</div>
                <div class="text-rose-500">MIN</div>
            </div>

            <!-- Calendar 7-Column Grid -->
            <div class="grid grid-cols-7 gap-1.5">
                @for($e = 0; $e < $leadingEmptyCells; $e++)
                    <div class="min-h-[60px]"></div>
                @endfor

                @foreach($calendarDays as $cell)
                    @php
                        $cellClasses = match($cell['state']) {
                            'duty' => 'bg-indigo-50/90 border-indigo-300 hover:border-indigo-500',
                            'leave' => 'bg-sky-50/90 border-sky-300 hover:border-sky-500',
                            'leave_pending' => 'bg-sky-50/50 border-dashed border-sky-300 hover:border-sky-500',
                            'on_time' => 'bg-emerald-50/90 border-emerald-200 hover:border-emerald-400',
                            'tolerance' => 'bg-amber-50/90 border-amber-300 hover:border-amber-500',
                            'late' => 'bg-rose-50/90 border-rose-300 hover:border-rose-500',
                            'national_holiday' => 'bg-red-50/90 border-red-200 hover:border-red-400',
                            'collective_leave' => 'bg-orange-50/90 border-orange-200 hover:border-orange-400',
                            default => $cell['is_weekend']
                                ? 'bg-slate-50/80 border-gray-100 hover:border-[#0058A8]/40 hover:bg-slate-100/80'
                                : 'bg-white border-gray-100 hover:border-[#0058A8]/50 hover:bg-blue-50/30',
                        };
                        $todayRing = $cell['is_today'] ? 'ring-2 ring-[#0058A8] border-[#0058A8]' : '';
                        $inColor = match($cell['state']) {
                            'duty' => 'text-indigo-700',
                            'leave', 'leave_pending' => 'text-sky-700',
                            'on_time' => 'text-emerald-700',
                            'tolerance' => 'text-amber-700',
                            'late' => 'text-rose-600',
                            default => 'text-gray-300',
                        };
                        $dayNumColor = match(true) {
                            $cell['is_today'] => 'text-[#0058A8]',
                            $cell['is_national_holiday'] => 'text-red-600',
                            $cell['is_collective_leave'] => 'text-orange-700',
                            $cell['is_weekend'] => 'text-rose-500',
                            default => ($cell['attendance'] || $cell['leave']) ? 'text-gray-800' : 'text-gray-700',
                        };
                        $dayModalPayload = [
                            'date' => $cell['date'],
                            'formatted_date' => $cell['formatted_date'],
                            'day_label' => $cell['day_label'],
                            'state' => $cell['state'],
                            'is_weekend' => $cell['is_weekend'],
                            'holiday_name' => $cell['holiday_name'],
                            'holiday_notes' => $cell['holiday_notes'],
                            'is_national_holiday' => $cell['is_national_holiday'],
                            'is_collective_leave' => $cell['is_collective_leave'],
                            'attendance' => $cell['attendance'],
                            'leave' => $cell['leave'],
                        ];
                        $cellTitle = $cell['formatted_date'];
                        if ($cell['holiday_name']) {
                            $cellTitle .= ' — '.$cell['holiday_name'];
                        } elseif ($cell['leave']) {
                            $cellTitle .= ' — '.$cell['leave']['type_label'].' ('.$cell['leave']['status_label'].')';
                        }
                    @endphp

                    <button
                        type="button"
                        @click="openDateModal({{ json_encode($dayModalPayload) }})"
                        title="{{ $cellTitle }}"
                        class="min-h-[60px] p-1 rounded-xl border {{ $cellClasses }} {{ $todayRing }} flex flex-col items-center justify-between text-center transition cursor-pointer shadow-2xs relative"
                    >
                        <div class="flex items-center justify-center gap-0.5">
                            <span class="text-xs font-extrabold leading-none {{ $dayNumColor }}">
                                {{ $cell['day'] }}
                            </span>
                            @if($cell['is_national_holiday'])
                                <span class="px-1 rounded bg-red-600 text-white text-[7px] font-extrabold leading-tight">LN</span>
                            @elseif($cell['is_collective_leave'])
                                <span class="px-1 rounded bg-orange-500 text-white text-[7px] font-extrabold leading-tight">CB</span>
                            @endif
                        </div>

                        @if($cell['check_in_short'])
                            <div class="w-full space-y-0.5 leading-none mt-1">
                                <div class="text-[9px] font-bold {{ in_array($cell['state'], ['duty', 'leave', 'leave_pending'], true) ? '' : 'font-mono' }} {{ $inColor }} truncate">
                                    {{ $cell['check_in_short'] }}
                                </div>
                                <div class="text-[8.5px] font-medium {{ in_array($cell['state'], ['duty', 'leave', 'leave_pending'], true) ? '' : 'font-mono' }} text-gray-500 truncate">
                                    {{ $cell['check_out_short'] ?? '--:--' }}
                                </div>
                            </div>
                        @elseif($cell['holiday_name'])
                            <span class="px-1.5 py-0.5 rounded text-[8px] font-extrabold leading-none mb-1 {{ $cell['is_national_holiday'] ? 'bg-red-600 text-white' : 'bg-orange-500 text-white' }}">
                                {{ $cell['is_national_holiday'] ? 'LN' : 'CB' }}
                            </span>
                        @else
                            <span class="text-[10px] text-gray-300 font-medium leading-none mb-1.5">-</span>
                        @endif
                    </button>
                @endforeach
            </div>

            <!-- Compact Calendar Legend & Hint -->
            <div class="pt-2 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-[10px] text-gray-500">
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Tepat</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-400"></span>Toleransi</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-500"></span>TL/PSW</span>
                    <span class="inline-flex items-center gap-1"><span class="px-1 rounded bg-sky-600 text-white text-[8px] font-extrabold leading-tight">Cuti</span>Izin/Cuti</span>
                    <span class="inline-flex items-center gap-1"><span class="px-1 rounded bg-indigo-600 text-white text-[8px] font-extrabold leading-tight">ST</span>Surat Tugas</span>
                    <span class="inline-flex items-center gap-1"><span class="px-1 rounded bg-red-600 text-white text-[8px] font-extrabold leading-tight">LN</span>Libur Nasional</span>
                    <span class="inline-flex items-center gap-1"><span class="px-1 rounded bg-orange-500 text-white text-[8px] font-extrabold leading-tight">CB</span>Cuti Bersama</span>
                </div>
                <span class="text-[10px] text-[#0058A8] font-medium">Ketuk tanggal untuk detail &amp; pengajuan</span>
            </div>

            <!-- Holiday & Collective Leave Summary Strip for Selected Month -->
            <div class="pt-2.5 border-t border-gray-100 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-[10px] font-bold text-gray-600 uppercase tracking-wider">
                        Hari Libur &amp; Cuti Bersama ({{ $monthName }} {{ $selectedYear }})
                    </span>
                    <div class="flex flex-wrap items-center gap-1 text-[9px] font-bold">
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                            {{ $calendarSummary['workdays_count'] }} Hari Kerja
                        </span>
                        @if($calendarSummary['national_holidays_count'] > 0)
                            <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200">
                                {{ $calendarSummary['national_holidays_count'] }} LN
                            </span>
                        @endif
                        @if($calendarSummary['collective_leave_count'] > 0)
                            <span class="px-2 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200">
                                {{ $calendarSummary['collective_leave_count'] }} CB
                            </span>
                        @endif
                    </div>
                </div>

                @if(! empty($monthHolidays))
                    <div class="space-y-1.5">
                        @foreach($monthHolidays as $holiday)
                            @php
                                $holidayItemPayload = [
                                    'formatted_date' => sprintf('%s, %02d %s %d', $holiday['day_name'], $holiday['day'], $monthName, $selectedYear),
                                    'name' => $holiday['name'],
                                    'notes' => $holiday['notes'],
                                    'is_national_holiday' => $holiday['is_national_holiday'],
                                    'is_collective_leave' => ! $holiday['is_national_holiday'],
                                ];
                            @endphp
                            <button
                                type="button"
                                @click="openHoliday({{ json_encode($holidayItemPayload) }})"
                                class="w-full text-left flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl border transition cursor-pointer {{ $holiday['is_national_holiday'] ? 'bg-red-50/70 border-red-100 hover:border-red-300' : 'bg-orange-50/70 border-orange-100 hover:border-orange-300' }}"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="shrink-0 w-7 h-7 rounded-lg flex flex-col items-center justify-center leading-none font-extrabold text-[11px] {{ $holiday['is_national_holiday'] ? 'bg-red-600 text-white' : 'bg-orange-500 text-white' }}">
                                        {{ $holiday['day'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold text-gray-900 leading-snug truncate">
                                            {{ $holiday['name'] }}
                                        </p>
                                        <p class="text-[10px] text-gray-500 leading-tight">
                                            {{ $holiday['day_name'] }}, {{ str_pad((string) $holiday['day'], 2, '0', STR_PAD_LEFT) }} {{ $monthName }} {{ $selectedYear }}
                                        </p>
                                    </div>
                                </div>
                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[9px] font-extrabold {{ $holiday['is_national_holiday'] ? 'bg-red-100 text-red-700' : 'bg-orange-100 text-orange-800' }}">
                                    {{ $holiday['is_national_holiday'] ? 'Libur Nasional' : 'Cuti Bersama' }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <p class="text-[11px] text-gray-400 italic">
                        Tidak ada hari libur nasional atau cuti bersama pada {{ $monthName }} {{ $selectedYear }}.
                    </p>
                @endif
            </div>
        </div>

        <!-- Monthly Summary KPI Grid (FR-211 & FR-307) -->
        <div class="grid grid-cols-2 gap-2.5">
            <!-- Total Hadir -->
            <div class="bg-white rounded-2xl p-3.5 border border-gray-100 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Hadir</span>
                    <span class="w-6 h-6 rounded-lg bg-blue-50 text-[#0058A8] flex items-center justify-center text-xs font-bold">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    </span>
                </div>
                <div class="mt-2">
                    <span class="text-xl font-extrabold text-[#0B2A4A]">{{ $summary['total_days'] }}</span>
                    <span class="text-[11px] text-gray-500 font-medium ml-0.5">Hari</span>
                </div>
                <div class="mt-1 text-[10px] text-gray-400">
                    Periode {{ $monthName }} {{ $selectedYear }}
                </div>
            </div>

            <!-- Tepat Waktu -->
            <div class="bg-white rounded-2xl p-3.5 border border-emerald-100 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Tepat Waktu</span>
                    <span class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs font-bold">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    </span>
                </div>
                <div class="mt-2">
                    <span class="text-xl font-extrabold text-emerald-700">{{ $summary['on_time_count'] }}</span>
                    <span class="text-[11px] text-gray-500 font-medium ml-0.5">Hari</span>
                </div>
                <div class="mt-1 text-[10px] text-emerald-600 font-medium">
                    @if($summary['total_days'] > 0)
                        {{ round(($summary['on_time_count'] / $summary['total_days']) * 100) }}% Disiplin
                    @else
                        0%
                    @endif
                </div>
            </div>

            <!-- Toleransi 15 Menit -->
            <div class="bg-white rounded-2xl p-3.5 border border-amber-100 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wider">Toleransi</span>
                    <span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs font-bold">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </span>
                </div>
                <div class="mt-2">
                    <span class="text-xl font-extrabold text-amber-800">{{ $summary['tolerance_count'] }}</span>
                    <span class="text-[11px] text-gray-500 font-medium ml-0.5">Hari</span>
                </div>
                <div class="mt-1 flex justify-end">
                    <button 
                        type="button" 
                        @click="openKpiModal('tolerance')" 
                        class="text-[11px] font-bold text-amber-700 hover:text-amber-900 flex items-center gap-0.5 cursor-pointer"
                    >
                        <span>Detail</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Keterlambatan TL & PSW -->
            <div class="bg-white rounded-2xl p-3.5 border border-rose-100 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold text-rose-600 uppercase tracking-wider">Terlambat / PSW</span>
                    <span class="w-6 h-6 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-xs font-bold">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </span>
                </div>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="text-xl font-extrabold text-rose-700">{{ $summary['late_tl_count'] }}</span>
                    <span class="text-[11px] text-gray-500 font-medium">TL</span>
                    <span class="text-gray-300">|</span>
                    <span class="text-xl font-extrabold text-rose-700">{{ $summary['psw_count'] }}</span>
                    <span class="text-[11px] text-gray-500 font-medium">PSW</span>
                </div>
                <div class="mt-1 flex justify-end">
                    <button 
                        type="button" 
                        @click="openKpiModal('late')" 
                        class="text-[11px] font-bold text-rose-600 hover:text-rose-800 flex items-center gap-0.5 cursor-pointer"
                    >
                        <span>Detail</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Attendance Day Records Feed (FR-211) -->
        <div x-show="viewMode === 'list'" x-cloak class="space-y-3">
            <div class="flex items-center justify-between px-1">
                <h3 class="text-xs font-bold text-gray-900 uppercase tracking-wider">
                    Daftar Kehadiran Harian ({{ $attendances->count() }})
                </h3>
                <span class="text-[11px] text-gray-400">Urutan Terbaru</span>
            </div>

            @if($attendances->isEmpty())
                <!-- Empty State -->
                <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center space-y-3 shadow-sm">
                    <div class="w-14 h-14 mx-auto rounded-full bg-blue-50 text-[#0058A8] flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900">Belum Ada Catatan Presensi</h4>
                        <p class="text-xs text-gray-500 mt-1 max-w-xs mx-auto leading-relaxed">
                            Tidak ada data presensi pada bulan {{ $monthName }} {{ $selectedYear }}.
                        </p>
                    </div>
                    <div class="pt-2">
                        <a 
                            href="{{ route('mobile.attendance') }}" 
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#0058A8] text-white text-xs font-bold rounded-xl shadow-xs hover:bg-[#004787] transition"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            <span>Lakukan Presensi Hari Ini</span>
                        </a>
                    </div>
                </div>
            @else
                <!-- Feed List -->
                <div class="space-y-3">
                    @foreach($attendances as $att)
                        @php
                            // Status Masuk Formatting
                            $inStatusBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                            $inStatusLabel = 'Tepat Waktu';
                            if ($att->isDutyAssignment()) {
                                $inStatusBadgeClass = 'bg-indigo-50 text-indigo-800 border-indigo-200';
                                $inStatusLabel = $att->isDutyCheckOut() ? 'Hadir (Pulang ST)' : 'Surat Tugas (ST)';
                            } elseif ($att->isTolerance()) {
                                $inStatusBadgeClass = 'bg-amber-50 text-amber-800 border-amber-200';
                                $inStatusLabel = 'Toleransi (+'.$att->late_minutes.'m)';
                            } elseif ($att->isLateTl()) {
                                $inStatusBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                $inStatusLabel = $att->tl_category . ' (+'.$att->late_minutes.'m)';
                            }

                            // Status Pulang Formatting
                            $outStatusBadgeClass = 'bg-slate-50 text-slate-600 border-slate-200';
                            $outStatusLabel = 'Belum Pulang';
                            if ($att->isDutyCheckOut()) {
                                $outStatusBadgeClass = 'bg-indigo-50 text-indigo-800 border-indigo-200';
                                $outStatusLabel = 'Pulang ST';
                            } elseif ($att->isCheckedOut()) {
                                if ($att->check_out_status === \App\Models\Attendance::CHECK_OUT_COMPENSATED) {
                                    $outStatusBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                    $outStatusLabel = 'Lunas Toleransi';
                                } elseif ($att->check_out_status === \App\Models\Attendance::CHECK_OUT_UNCOMPENSATED) {
                                    $outStatusBadgeClass = 'bg-amber-50 text-amber-800 border-amber-200';
                                    $outStatusLabel = 'Belum Ganti Jam';
                                } elseif ($att->isPsw()) {
                                    $outStatusBadgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                    $outStatusLabel = 'PSW (-'.$att->early_leave_minutes.'m)';
                                } else {
                                    $outStatusBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                    $outStatusLabel = 'Sesuai Jadwal';
                                }
                            }
                        @endphp

                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 space-y-3 transition hover:border-blue-200">
                            <!-- Card Header: Date & Badges -->
                            <div class="flex items-center justify-between border-b border-gray-100 pb-2.5">
                                <div class="flex items-center space-x-2">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $att->isLateTl() || $att->isPsw() ? 'bg-rose-500' : ($att->isTolerance() ? 'bg-amber-500' : 'bg-emerald-500') }}"></span>
                                    <span class="text-xs font-bold text-gray-900">{{ $att->formatted_date }}</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    @if($att->is_national_holiday)
                                        <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded bg-red-600 text-white" title="{{ $att->holiday_name }}">LN</span>
                                    @elseif($att->is_collective_leave)
                                        <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded bg-orange-500 text-white" title="{{ $att->holiday_name }}">CB</span>
                                    @endif
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md border {{ $inStatusBadgeClass }}">
                                        {{ $inStatusLabel }}
                                    </span>
                                </div>
                            </div>

                            <!-- Position & Shift Info -->
                            <div class="flex items-center justify-between text-[11px] text-gray-500">
                                <span class="font-semibold text-gray-800 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-[#0058A8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                    {{ $att->position?->name ?? 'PPNPN' }}
                                </span>
                                <span class="text-[10px] font-medium bg-gray-100 px-2 py-0.5 rounded-full text-gray-600">
                                    {{ $att->shift_type === 'SECURITY_NIGHT' ? 'Shift Malam Lintas Hari' : ($att->shift_type === 'SECURITY_DAY' ? 'Shift Satpam Siang' : 'Shift Normal') }}
                                </span>
                            </div>

                            <!-- Times & Photos Grid -->
                            <div class="grid grid-cols-2 gap-2.5 bg-gray-50/70 rounded-xl p-3 border border-gray-100">
                                <!-- Check-in Column -->
                                <div class="space-y-1.5 border-r border-gray-200/60 pr-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] uppercase font-bold text-gray-400">Jam Masuk</span>
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    </div>
                                    <div class="text-sm font-extrabold font-mono text-gray-900">
                                        {{ $att->check_in_time_formatted }}
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($att->check_in_photo_url)
                                            <img 
                                                src="{{ $att->check_in_photo_url }}" 
                                                alt="Swafoto Masuk" 
                                                class="w-8 h-10 object-cover rounded-md border border-gray-200 cursor-pointer shadow-2xs hover:opacity-90"
                                                @click="openDetail({{ json_encode($att) }})"
                                            >
                                        @else
                                            <div class="w-8 h-10 bg-gray-200 rounded-md flex items-center justify-center text-[9px] text-gray-400">
                                                N/A
                                            </div>
                                        @endif
                                        <div class="text-[10px] text-gray-500 leading-tight">
                                            @if($att->late_minutes > 0)
                                                <span class="text-rose-600 font-bold block">+{{ $att->late_minutes }}m</span>
                                            @else
                                                <span class="text-emerald-600 font-medium block">Tepat</span>
                                            @endif
                                            <span>GPS: {{ round($att->check_in_distance_meters) }}m</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Check-out Column -->
                                <div class="space-y-1.5 pl-1">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] uppercase font-bold text-gray-400">Jam Pulang</span>
                                        <span class="w-2 h-2 rounded-full {{ $att->isCheckedOut() ? 'bg-[#0058A8]' : 'bg-gray-300' }}"></span>
                                    </div>
                                    <div class="text-sm font-extrabold font-mono text-gray-900">
                                        {{ $att->check_out_time_formatted ?? '--:-- WIB' }}
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($att->check_out_photo_url)
                                            <img 
                                                src="{{ $att->check_out_photo_url }}" 
                                                alt="Swafoto Pulang" 
                                                class="w-8 h-10 object-cover rounded-md border border-gray-200 cursor-pointer shadow-2xs hover:opacity-90"
                                                @click="openDetail({{ json_encode($att) }})"
                                            >
                                        @else
                                            <div class="w-8 h-10 bg-gray-200 rounded-md flex items-center justify-center text-[9px] text-gray-400">
                                                N/A
                                            </div>
                                        @endif
                                        <div class="text-[10px] text-gray-500 leading-tight">
                                            <span class="font-bold block {{ $att->isDutyCheckOut() ? 'text-indigo-700' : ($att->isCheckedOut() ? ($att->isPsw() ? 'text-rose-600' : 'text-emerald-600') : 'text-slate-400') }}">
                                                {{ $outStatusLabel }}
                                            </span>
                                            @if($att->check_out_distance_meters)
                                                <span>GPS: {{ round($att->check_out_distance_meters) }}m</span>
                                            @else
                                                <span>-</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Card Action: Detail Trigger -->
                            <div class="flex items-center justify-between pt-1">
                                <div class="text-[10px] text-gray-400 truncate max-w-[200px]">
                                    {{ $att->notes ?? 'Presensi terverifikasi Kemenkeu' }}
                                </div>
                                <button 
                                    type="button" 
                                    @click="openDetail({{ json_encode($att) }})"
                                    class="text-[11px] font-bold text-[#0058A8] hover:text-[#004787] flex items-center gap-1 cursor-pointer"
                                >
                                    <span>Bukti & Detail</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Interactive Unified Date Modal (Detail Presensi, Keterangan Izin/Cuti, & Aksi Cepat) -->
        <div
            x-show="showDateModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            @keydown.escape.window="closeDateModal()"
        >
            <div
                class="bg-white rounded-3xl max-w-sm w-full p-5 space-y-4 shadow-2xl border border-gray-100 max-h-[90vh] overflow-y-auto"
                @click.away="closeDateModal()"
            >
                <!-- Header -->
                <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-3">
                    <div>
                        <h4 class="font-bold text-gray-900 text-sm" x-text="selectedDay?.formatted_date"></h4>
                        <span class="text-[11px] text-gray-500 font-medium" x-text="selectedDay?.day_label"></span>
                    </div>
                    <button
                        type="button"
                        @click="closeDateModal()"
                        class="w-7 h-7 rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 flex items-center justify-center cursor-pointer shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Holiday Notice -->
                <div
                    x-show="selectedDay?.holiday_name"
                    class="p-3 rounded-2xl border text-xs space-y-1"
                    :class="selectedDay?.is_national_holiday ? 'bg-red-50 border-red-200 text-red-900' : 'bg-orange-50 border-orange-200 text-orange-900'"
                >
                    <div class="flex items-center gap-2">
                        <span
                            class="px-1.5 py-0.5 rounded text-[9px] font-extrabold text-white shrink-0"
                            :class="selectedDay?.is_national_holiday ? 'bg-red-600' : 'bg-orange-500'"
                            x-text="selectedDay?.is_national_holiday ? 'LN' : 'CB'"
                        ></span>
                        <span class="font-bold text-xs" x-text="selectedDay?.holiday_name"></span>
                    </div>
                    <p class="text-[11px] opacity-80" x-show="selectedDay?.holiday_notes" x-text="selectedDay?.holiday_notes"></p>
                </div>

                <!-- Leave / Permit (Izin / Cuti) Description Card -->
                <div
                    x-show="selectedDay?.leave"
                    class="p-3.5 rounded-2xl border border-sky-200 bg-sky-50/75 space-y-2 text-xs"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="px-1.5 py-0.5 rounded bg-sky-600 text-white text-[9px] font-extrabold uppercase" x-text="selectedDay?.leave?.short_badge"></span>
                            <span class="font-bold text-sky-950" x-text="selectedDay?.leave?.type_label"></span>
                        </div>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                            :class="selectedDay?.leave?.is_approved
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : (selectedDay?.leave?.is_rejected
                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                    : 'bg-amber-50 text-amber-800 border-amber-200')"
                            x-text="selectedDay?.leave?.status_label"
                        ></span>
                    </div>
                    <div class="text-[11px] text-sky-900/80 font-medium">
                        Periode: <span class="font-bold" x-text="selectedDay?.leave?.date_range_label"></span>
                    </div>
                    <p class="text-[11px] text-sky-950 bg-white/80 border border-sky-100 rounded-xl p-2 leading-relaxed" x-text="selectedDay?.leave?.reason"></p>
                    <a
                        :href="selectedDay?.leave?.detail_url"
                        class="inline-flex items-center gap-1 text-[11px] font-bold text-[#0058A8] hover:underline"
                    >
                        <span>Lihat Detail Pengajuan Izin/Cuti</span>
                        <span>&rarr;</span>
                    </a>
                </div>

                <!-- Recorded Attendance Summary -->
                <template x-if="selectedDay?.attendance && !showStForm">
                    <div class="space-y-2.5">
                        <!-- Surat Tugas Card -->
                        <template x-if="selectedDay?.attendance?.status === 'DUTY_ASSIGNMENT'">
                            <div class="p-3.5 rounded-2xl border border-indigo-200 bg-indigo-50/70 space-y-2.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span
                                        class="px-2 py-0.5 rounded-full bg-indigo-600 text-white text-[10px] font-extrabold uppercase"
                                        x-text="selectedDay?.attendance?.is_duty_check_out ? 'Hadir • Pulang ST' : 'Surat Tugas (ST) • Hadir'"
                                    ></span>
                                    <span class="text-[10px] font-mono font-bold text-indigo-800" x-text="selectedDay?.attendance?.duty_letter_number || ''"></span>
                                </div>
                                <div
                                    x-show="selectedDay?.attendance?.is_duty_check_out"
                                    class="grid grid-cols-2 gap-2 text-center"
                                >
                                    <div class="bg-white/90 rounded-xl p-2 border border-indigo-100">
                                        <span class="text-[10px] text-gray-500 block">Absen Masuk</span>
                                        <span class="font-mono font-extrabold text-gray-900 text-xs" x-text="selectedDay?.attendance?.check_in_time_formatted || '-'"></span>
                                    </div>
                                    <div class="bg-white/90 rounded-xl p-2 border border-indigo-100">
                                        <span class="text-[10px] text-gray-500 block">Status Pulang</span>
                                        <span class="font-extrabold text-indigo-700 text-xs">Pulang ST</span>
                                    </div>
                                </div>
                                <p class="text-[11px] text-indigo-950 leading-relaxed" x-text="selectedDay?.attendance?.notes || 'Melaksanakan tugas kedinasan.'"></p>
                                <button
                                    x-show="selectedDay?.attendance?.is_duty_check_out"
                                    type="button"
                                    @click="const item = selectedDay.attendance; closeDateModal(); openDetail(item);"
                                    class="w-full py-2 px-3 bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold rounded-xl transition cursor-pointer"
                                >
                                    Lihat Swafoto Masuk &amp; Detail
                                </button>
                                <template x-if="selectedDay?.attendance?.duty_letter_url">
                                    <a
                                        :href="selectedDay?.attendance?.duty_letter_url"
                                        target="_blank"
                                        class="w-full py-2 px-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition flex items-center justify-center gap-1.5"
                                    >
                                        <span>Lihat Bukti Surat Tugas</span>
                                    </a>
                                </template>
                                <template x-if="!selectedDay?.attendance?.duty_letter_url">
                                    <div class="space-y-2">
                                        <div class="p-2 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-900 font-medium">
                                            Bukti Surat Tugas belum diunggah &mdash; bisa disusulkan kapan saja.
                                        </div>
                                        <button
                                            type="button"
                                            @click="openStForm()"
                                            class="w-full py-2 px-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition cursor-pointer"
                                        >
                                            Susulkan Bukti ST
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <!-- Leave Attendance Note (no check-in/out selfies) -->
                        <template x-if="['LEAVE', 'PERMIT', 'SICK'].includes(selectedDay?.attendance?.status)">
                            <div class="p-3 rounded-2xl border border-sky-200 bg-sky-50/50 text-[11px] text-sky-900">
                                Status presensi tanggal ini tercatat resmi sebagai <strong x-text="selectedDay?.attendance?.status"></strong>.
                            </div>
                        </template>

                        <!-- Normal Check-in / Check-out Attendance Card -->
                        <template x-if="selectedDay?.attendance?.status !== 'DUTY_ASSIGNMENT' && !['LEAVE', 'PERMIT', 'SICK'].includes(selectedDay?.attendance?.status)">
                            <div class="p-3 rounded-2xl border border-gray-200 bg-gray-50/70 space-y-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-gray-900">Ringkasan Presensi</span>
                                    <span class="px-2 py-0.5 rounded-full bg-white border border-gray-200 text-[10px] font-bold text-gray-700" x-text="selectedDay?.attendance?.status"></span>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-center">
                                    <div class="bg-white rounded-xl p-2 border border-gray-100">
                                        <span class="text-[10px] text-gray-400 block">Jam Masuk</span>
                                        <span class="font-mono font-extrabold text-gray-900 text-xs" x-text="selectedDay?.attendance?.check_in_time_formatted || '-'"></span>
                                    </div>
                                    <div class="bg-white rounded-xl p-2 border border-gray-100">
                                        <span class="text-[10px] text-gray-400 block">Jam Pulang</span>
                                        <span class="font-mono font-extrabold text-gray-900 text-xs" x-text="selectedDay?.attendance?.check_out_time_formatted || 'Belum Pulang'"></span>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="const item = selectedDay.attendance; closeDateModal(); openDetail(item);"
                                    class="w-full py-2 px-3 bg-white hover:bg-blue-50 text-[#0058A8] border border-blue-200 text-[11px] font-bold rounded-xl transition cursor-pointer"
                                >
                                    Lihat Swafoto &amp; Detail Lengkap
                                </button>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Empty Day Message -->
                <div
                    x-show="!selectedDay?.attendance && !selectedDay?.leave && !selectedDay?.holiday_name && !showStForm"
                    class="p-3 rounded-2xl bg-gray-50 border border-gray-200 text-xs text-gray-600 text-center"
                >
                    Belum ada catatan presensi atau izin pada tanggal ini.
                </div>

                <!-- Quick Action Choices on Selected Date -->
                <div x-show="!showStForm" class="space-y-2 pt-1">
                    <div class="text-[11px] font-bold text-gray-700 uppercase tracking-wider px-0.5">
                        Pilihan Pengajuan Tanggal Ini
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <!-- 1: Koreksi Absen -->
                        <a
                            :href="'{{ route('mobile.corrections.create') }}?date=' + encodeURIComponent(selectedDay?.date || '')"
                            class="flex items-center gap-2 p-2.5 rounded-2xl border border-indigo-200 bg-indigo-50/70 hover:bg-indigo-100/80 text-indigo-950 transition"
                        >
                            <span class="w-8 h-8 rounded-xl bg-white text-indigo-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                            </span>
                            <div class="min-w-0">
                                <span class="font-bold text-[11px] block leading-tight">Koreksi Absen</span>
                                <span class="text-[9.5px] text-indigo-700 block truncate">Lupa masuk/pulang</span>
                            </div>
                        </a>

                        <!-- 2: Dispensasi Kahar -->
                        <a
                            :href="'{{ route('mobile.late-exceptions.create') }}?date=' + encodeURIComponent(selectedDay?.date || '') + (selectedDay?.attendance?.id ? '&attendance_id=' + selectedDay.attendance.id : '')"
                            class="flex items-center gap-2 p-2.5 rounded-2xl border border-amber-200 bg-amber-50/70 hover:bg-amber-100/80 text-amber-950 transition"
                        >
                            <span class="w-8 h-8 rounded-xl bg-white text-amber-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            </span>
                            <div class="min-w-0">
                                <span class="font-bold text-[11px] block leading-tight">Dispensasi Kahar</span>
                                <span class="text-[9.5px] text-amber-700 block truncate">Terlambat darurat</span>
                            </div>
                        </a>

                        <!-- 3: Pengajuan ST -->
                        <button
                            type="button"
                            @click="openStForm()"
                            class="flex items-center gap-2 p-2.5 rounded-2xl border border-blue-200 bg-blue-50/70 hover:bg-blue-100/80 text-blue-950 transition text-left cursor-pointer"
                        >
                            <span class="w-8 h-8 rounded-xl bg-white text-[#0058A8] flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            </span>
                            <div class="min-w-0">
                                <span class="font-bold text-[11px] block leading-tight">Pengajuan ST</span>
                                <span class="text-[9.5px] text-[#0058A8] block truncate">Surat Tugas (Hadir)</span>
                            </div>
                        </button>

                        <!-- 4: Ajukan Cuti / Izin -->
                        <a
                            :href="'{{ route('mobile.leaves.create') }}?date=' + encodeURIComponent(selectedDay?.date || '')"
                            class="flex items-center gap-2 p-2.5 rounded-2xl border border-sky-200 bg-sky-50/70 hover:bg-sky-100/80 text-sky-950 transition"
                        >
                            <span class="w-8 h-8 rounded-xl bg-white text-sky-600 flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            </span>
                            <div class="min-w-0">
                                <span class="font-bold text-[11px] block leading-tight">Izin / Cuti</span>
                                <span class="text-[9.5px] text-sky-700 block truncate">Ajukan cuti/sakit</span>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Inline Surat Tugas Submission Form for Selected Date -->
                <form
                    x-show="showStForm"
                    action="{{ route('mobile.attendance.duty-assignment') }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="space-y-3 border-t border-gray-100 pt-3"
                >
                    @csrf
                    <input type="hidden" name="redirect_to" value="history">
                    <div class="flex items-center justify-between">
                        <h5 class="text-xs font-extrabold text-gray-900">Pengajuan Presensi Surat Tugas (ST)</h5>
                        <button type="button" @click="showStForm = false" class="text-[11px] font-bold text-gray-500 hover:text-gray-800 cursor-pointer">&larr; Kembali</button>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                            <input type="date" name="start_date" :value="selectedDay?.date" required class="w-full text-xs rounded-xl border border-gray-200 bg-gray-50 p-2">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Tanggal Selesai <span class="text-rose-500">*</span></label>
                            <input type="date" name="end_date" :value="selectedDay?.date" required class="w-full text-xs rounded-xl border border-gray-200 bg-gray-50 p-2">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-700 mb-1">Nomor Surat Tugas (Opsional)</label>
                        <input
                            type="text"
                            name="duty_letter_number"
                            :value="selectedDay?.attendance?.duty_letter_number || ''"
                            placeholder="Contoh: ST-123/WPB.08/2026"
                            class="w-full text-xs rounded-xl border border-gray-200 bg-gray-50 p-2"
                        >
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-700 mb-1">Uraian Tugas <span class="text-rose-500">*</span></label>
                        <textarea
                            name="notes"
                            rows="2"
                            required
                            placeholder="Tuliskan kegiatan sesuai Surat Tugas..."
                            class="w-full text-xs rounded-xl border border-gray-200 bg-gray-50 p-2"
                            x-text="selectedDay?.attendance?.status === 'DUTY_ASSIGNMENT' ? (selectedDay?.attendance?.notes || '') : ''"
                        ></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-700 mb-1">Bukti Surat Tugas (PDF/JPG/PNG, Opsional)</label>
                        <label
                            @dragover.prevent="stDragOver = true"
                            @dragleave.prevent="stDragOver = false"
                            @drop.prevent="stDragOver = false; if ($event.dataTransfer.files.length) { $refs.stHistoryInput.files = $event.dataTransfer.files; stFileName = $event.dataTransfer.files[0].name; }"
                            :class="stDragOver ? 'border-indigo-500 bg-indigo-50' : 'border-gray-300 bg-gray-50 hover:border-indigo-400'"
                            class="flex flex-col items-center justify-center p-3 border-2 border-dashed rounded-2xl cursor-pointer text-center transition"
                        >
                            <span class="text-[11px] font-semibold text-gray-700" x-text="stFileName || 'Tarik &amp; lepas file atau klik Browse'"></span>
                            <span class="text-[10px] text-gray-400 mt-0.5">Opsional &mdash; bisa disusulkan nanti (Maks. 5 MB)</span>
                            <input
                                x-ref="stHistoryInput"
                                type="file"
                                name="duty_letter"
                                accept=".pdf,.jpg,.jpeg,.png"
                                @change="if ($event.target.files.length) { stFileName = $event.target.files[0].name; }"
                                class="hidden"
                            >
                        </label>
                    </div>
                    <button
                        type="submit"
                        class="w-full py-2.5 px-4 bg-[#0058A8] hover:bg-[#004787] text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer"
                    >
                        Simpan Pengajuan ST
                    </button>
                </form>

                <!-- Close Button -->
                <button
                    x-show="!showStForm"
                    type="button"
                    @click="closeDateModal()"
                    class="w-full py-2.5 px-4 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold rounded-xl transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>

        <!-- Detail Modal Dialog (Alpine.js) -->
        <div 
            x-show="showDetailModal" 
            x-cloak 
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            @keydown.escape.window="closeDetail()"
        >
            <div 
                class="bg-white rounded-3xl max-w-sm w-full p-5 space-y-4 shadow-2xl border border-gray-100 transform transition-all"
                @click.away="closeDetail()"
            >
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h4 class="font-bold text-gray-900 text-sm" x-text="selectedItem?.formatted_date"></h4>
                        <span class="text-[11px] text-gray-400 font-medium" x-text="selectedItem?.position?.name"></span>
                    </div>
                    <button 
                        type="button" 
                        @click="closeDetail()" 
                        class="w-7 h-7 rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 flex items-center justify-center cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Holiday Notice Banner inside Attendance Detail Modal (if worked on a holiday) -->
                <div
                    x-show="selectedItem?.holiday_name"
                    class="p-2.5 rounded-xl border text-xs flex items-start gap-2"
                    :class="selectedItem?.is_national_holiday ? 'bg-red-50 border-red-200 text-red-900' : 'bg-orange-50 border-orange-200 text-orange-900'"
                >
                    <span
                        class="px-1.5 py-0.5 rounded text-[9px] font-extrabold text-white shrink-0 mt-0.5"
                        :class="selectedItem?.is_national_holiday ? 'bg-red-600' : 'bg-orange-500'"
                        x-text="selectedItem?.is_national_holiday ? 'LN' : 'CB'"
                    ></span>
                    <div>
                        <span class="font-bold block text-[11px]" x-text="selectedItem?.holiday_name"></span>
                        <span class="text-[10px] opacity-80" x-text="selectedItem?.is_national_holiday ? 'Hari Libur Nasional' : 'Cuti Bersama'"></span>
                    </div>
                </div>

                <!-- Photos Comparison -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5 text-center">
                        <span class="text-[10px] font-bold text-gray-500 uppercase block">Swafoto Masuk</span>
                        <template x-if="selectedItem?.check_in_photo_url">
                            <img :src="selectedItem?.check_in_photo_url" alt="Swafoto Masuk" class="w-full h-36 object-cover rounded-xl border border-gray-200 shadow-xs">
                        </template>
                        <template x-if="!selectedItem?.check_in_photo_url">
                            <div class="w-full h-36 bg-gray-100 rounded-xl flex items-center justify-center text-xs text-gray-400 border border-dashed border-gray-200">
                                Tidak Tersedia
                            </div>
                        </template>
                        <span class="text-[10px] font-mono text-gray-600 font-bold block" x-text="selectedItem?.check_in_time_full"></span>
                    </div>

                    <div class="space-y-1.5 text-center">
                        <span class="text-[10px] font-bold text-gray-500 uppercase block">Swafoto Pulang</span>
                        <template x-if="selectedItem?.check_out_photo_url">
                            <img :src="selectedItem?.check_out_photo_url" alt="Swafoto Pulang" class="w-full h-36 object-cover rounded-xl border border-gray-200 shadow-xs">
                        </template>
                        <template x-if="!selectedItem?.check_out_photo_url">
                            <div
                                class="w-full h-36 rounded-xl flex items-center justify-center text-xs border border-dashed"
                                :class="selectedItem?.is_duty_check_out ? 'bg-indigo-50 border-indigo-200 text-indigo-700 font-bold' : 'bg-gray-100 border-gray-200 text-gray-400'"
                                x-text="selectedItem?.is_duty_check_out ? 'Pulang ST' : 'Belum Pulang'"
                            ></div>
                        </template>
                        <span class="text-[10px] font-mono text-gray-600 font-bold block" x-text="selectedItem?.check_out_time_full || 'Belum Presensi'"></span>
                    </div>
                </div>

                <!-- Details Specs List -->
                <div class="bg-gray-50 rounded-xl p-3.5 text-xs space-y-2 border border-gray-100">
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Status Masuk</span>
                        <span class="font-bold text-gray-900" x-text="selectedItem?.status"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="selectedItem?.late_minutes > 0">
                        <span class="text-gray-500">Menit Keterlambatan</span>
                        <span class="font-bold text-rose-600" x-text="selectedItem?.late_minutes + ' Menit'"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="selectedItem?.required_compensation_minutes > 0">
                        <span class="text-gray-500">Kewajiban Penggantian</span>
                        <span class="font-bold text-amber-700" x-text="selectedItem?.required_compensation_minutes + ' Menit'"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="selectedItem?.tl_category && selectedItem?.tl_category !== 'NONE'">
                        <span class="text-gray-500">Kategori Keterlambatan</span>
                        <span class="font-bold text-rose-600" x-text="selectedItem?.tl_category"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="selectedItem?.check_out_status">
                        <span class="text-gray-500">Status Kepulangan</span>
                        <span class="font-bold text-gray-900" x-text="selectedItem?.check_out_status"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="selectedItem?.early_leave_minutes > 0">
                        <span class="text-gray-500">Pulang Lebih Awal</span>
                        <span class="font-bold text-rose-600" x-text="selectedItem?.early_leave_minutes + ' Menit (PSW)'"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Jarak Masuk ke Kantor</span>
                        <span class="font-bold text-gray-900" x-text="(selectedItem?.check_in_distance_meters || '0') + ' meter'"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="selectedItem?.check_out_distance_meters">
                        <span class="text-gray-500">Jarak Pulang ke Kantor</span>
                        <span class="font-bold text-gray-900" x-text="selectedItem?.check_out_distance_meters + ' meter'"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-gray-500">Titik Geofence</span>
                        <span class="font-bold text-gray-900">Kanwil DJPb Lampung</span>
                    </div>
                </div>

                <!-- Notes & Surat Tugas Proof Banner -->
                <div class="p-3 bg-blue-50/70 border border-blue-200/80 rounded-xl text-xs text-blue-900 leading-relaxed">
                    <span class="font-bold block text-[11px] text-blue-950">Catatan:</span>
                    <span x-text="selectedItem?.notes || 'Presensi tercatat.'"></span>
                </div>

                <div x-show="selectedItem?.duty_letter_url">
                    <a
                        :href="selectedItem?.duty_letter_url"
                        target="_blank"
                        class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition flex items-center justify-center gap-1.5"
                    >
                        <span>Lihat Bukti Surat Tugas</span>
                    </a>
                </div>
                <div
                    x-show="selectedItem?.status === 'DUTY' && !selectedItem?.duty_letter_url"
                    class="p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-900 font-medium"
                >
                    Bukti Surat Tugas belum diunggah — dapat disusulkan lewat menu Presensi &rarr; Upload ST.
                </div>

                <!-- Close Button -->
                <button 
                    type="button" 
                    @click="closeDetail()" 
                    class="w-full py-2.5 px-4 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold rounded-xl transition cursor-pointer"
                >
                    Tutup Rincian
                </button>
            </div>
        </div>

        <!-- Holiday Detail Modal Dialog (Alpine.js) -->
        <div
            x-show="showHolidayModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            @keydown.escape.window="closeHoliday()"
        >
            <div
                class="bg-white rounded-3xl max-w-xs w-full p-5 space-y-4 shadow-2xl border border-gray-100 transform transition-all"
                @click.away="closeHoliday()"
            >
                <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-3">
                    <div>
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider"
                            :class="selectedHoliday?.is_national_holiday ? 'bg-red-100 text-red-700' : 'bg-orange-100 text-orange-800'"
                            x-text="selectedHoliday?.is_national_holiday ? 'Hari Libur Nasional' : 'Cuti Bersama'"
                        ></span>
                        <h4 class="font-bold text-gray-900 text-sm mt-1.5" x-text="selectedHoliday?.formatted_date"></h4>
                    </div>
                    <button
                        type="button"
                        @click="closeHoliday()"
                        class="w-7 h-7 rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 flex items-center justify-center cursor-pointer shrink-0"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div
                    class="rounded-2xl p-3.5 border space-y-1.5"
                    :class="selectedHoliday?.is_national_holiday ? 'bg-red-50/70 border-red-200 text-red-950' : 'bg-orange-50/70 border-orange-200 text-orange-950'"
                >
                    <p class="font-extrabold text-sm leading-snug" x-text="selectedHoliday?.name"></p>
                    <p class="text-[11px] opacity-80" x-show="selectedHoliday?.notes" x-text="selectedHoliday?.notes"></p>
                </div>

                <p class="text-[11px] text-gray-500 leading-relaxed">
                    Hari libur resmi sesuai kalender nasional Indonesia. Presensi reguler tidak diwajibkan kecuali terdapat jadwal piket atau penugasan lembur.
                </p>

                <button
                    type="button"
                    @click="closeHoliday()"
                    class="w-full py-2.5 px-4 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold rounded-xl transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>

        <!-- KPI Breakdown Modal Dialog (Toleransi & TL/PSW) -->
        <div 
            x-show="showKpiModal" 
            x-cloak 
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
            @keydown.escape.window="closeKpiModal()"
        >
            <div 
                class="bg-white rounded-3xl max-w-xs w-full p-5 space-y-4 shadow-2xl border border-gray-100 transform transition-all"
                @click.away="closeKpiModal()"
            >
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h4 class="font-bold text-gray-900 text-sm" x-text="kpiModalType === 'tolerance' ? 'Detail Toleransi' : 'Detail Terlambat & PSW'">Detail</h4>
                        <span class="text-[11px] text-gray-400 font-medium">{{ $monthName }} {{ $selectedYear }}</span>
                    </div>
                    <button 
                        type="button" 
                        @click="closeKpiModal()" 
                        class="w-7 h-7 rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 flex items-center justify-center cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Tolerance Details -->
                <div x-show="kpiModalType === 'tolerance'" class="space-y-2.5 text-xs">
                    <div class="bg-amber-50/70 rounded-xl p-3 border border-amber-100 flex items-center justify-between">
                        <span class="text-amber-900 font-medium">Total Toleransi</span>
                        <span class="font-extrabold text-amber-900">{{ $summary['tolerance_count'] }} Hari</span>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-3 border border-gray-100 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Lunas Ganti Jam</span>
                            <span class="font-bold text-emerald-700">{{ $summary['tolerance_compensated_count'] }} Hari</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Belum Ganti Jam</span>
                            <span class="font-bold text-amber-800">{{ $summary['tolerance_uncompensated_count'] }} Hari</span>
                        </div>
                    </div>
                </div>

                <!-- Late TL & PSW Details -->
                <div x-show="kpiModalType === 'late'" class="space-y-2.5 text-xs">
                    <div class="bg-rose-50/70 rounded-xl p-3 border border-rose-100 flex items-center justify-between">
                        <span class="text-rose-900 font-medium">Total Terlambat / PSW</span>
                        <span class="font-extrabold text-rose-900">{{ $summary['late_tl_count'] }} TL &bull; {{ $summary['psw_count'] }} PSW</span>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-3 border border-gray-100 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Kategori TL 1</span>
                            <span class="font-bold text-rose-700">{{ $summary['tl_1_count'] }} Kali</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Kategori TL 2</span>
                            <span class="font-bold text-rose-700">{{ $summary['tl_2_count'] }} Kali</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Kategori TL 3</span>
                            <span class="font-bold text-rose-700">{{ $summary['tl_3_count'] }} Kali</span>
                        </div>
                        <div class="flex items-center justify-between pt-1.5 border-t border-gray-200">
                            <span class="text-gray-600">Pulang Cepat (PSW)</span>
                            <span class="font-bold text-rose-700">{{ $summary['psw_count'] }} Kali</span>
                        </div>
                    </div>
                </div>

                <button 
                    type="button" 
                    @click="closeKpiModal()" 
                    class="w-full py-2.5 px-4 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold rounded-xl transition cursor-pointer"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>
</x-layouts.mobile>
