<x-filament-widgets::widget>
    @php
        $data = $this->getOverviewData();
        $queues = $data['queues'];
        $masterOrder = $data['master_order'];
        $monthHolidays = $data['month_holidays'];
        $summary = $data['calendar_summary'];
        $recentOvertimes = $data['recent_overtimes'];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Left Column (2/3): Operational Quick Queue & Recent Overtime Activity --}}
        <div class="lg:col-span-2 space-y-5">
            {{-- Quick Operational Queue Cards --}}
            <div class="bg-white border border-[#D5E0EC] rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-gradient-to-r from-[#F4F8FD] to-white border-b border-[#E2EAF4] flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-extrabold text-[#0B2A4A] uppercase tracking-wider">
                            Antrean Tindakan &amp; Pintasan Operasional
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Akses cepat modul verifikasi harian &amp; rekapitulasi periode {{ $data['period_label'] }}
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-[#0058A8] border border-blue-200">
                        {{ $data['period_label'] }}
                    </span>
                </div>

                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    {{-- 1: Pengajuan Lembur & SPTPL --}}
                    <a
                        href="{{ route('filament.admin.resources.overtime-requests.index') }}"
                        class="group p-3.5 rounded-xl border border-[#D5E0EC] bg-gradient-to-br from-white to-blue-50/50 hover:border-[#0058A8] hover:shadow-sm transition flex items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#0058A8]/10 text-[#0058A8] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-[#0B2A4A] group-hover:text-[#0058A8] truncate">Pengajuan Lembur &amp; SPTPL</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $queues['overtime'] > 0 ? $queues['overtime'].' menunggu persetujuan' : 'Semua pengajuan terproses' }}
                                </div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold shrink-0 {{ $queues['overtime'] > 0 ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                            {{ $queues['overtime'] }}
                        </span>
                    </a>

                    {{-- 2: Persetujuan Cuti & Izin --}}
                    <a
                        href="{{ route('filament.admin.resources.leave-requests.index') }}"
                        class="group p-3.5 rounded-xl border border-[#D5E0EC] bg-gradient-to-br from-white to-amber-50/50 hover:border-amber-500 hover:shadow-sm transition flex items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-700 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-[#0B2A4A] group-hover:text-amber-700 truncate">Persetujuan Cuti &amp; Izin</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $queues['leaves'] > 0 ? $queues['leaves'].' permohonan pending' : 'Tidak ada antrean pending' }}
                                </div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold shrink-0 {{ $queues['leaves'] > 0 ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                            {{ $queues['leaves'] }}
                        </span>
                    </a>

                    {{-- 3: Koreksi Absen & Fallback --}}
                    <a
                        href="{{ route('filament.admin.resources.attendance-corrections.index') }}"
                        class="group p-3.5 rounded-xl border border-[#D5E0EC] bg-gradient-to-br from-white to-rose-50/40 hover:border-rose-400 hover:shadow-sm transition flex items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-700 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-[#0B2A4A] group-hover:text-rose-700 truncate">Koreksi &amp; Fallback Presensi</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $queues['corrections_and_fallbacks'] > 0 ? $queues['corrections_and_fallbacks'].' verifikasi menunggu' : 'Seluruh koreksi bersih' }}
                                </div>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold shrink-0 {{ $queues['corrections_and_fallbacks'] > 0 ? 'bg-rose-100 text-rose-800 border border-rose-300' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                            {{ $queues['corrections_and_fallbacks'] }}
                        </span>
                    </a>

                    {{-- 4: Kalkulator Rekapitulasi / Rekap Lembur --}}
                    @if($data['can_manage_closing'])
                        <a
                            href="{{ route('filament.admin.pages.manage-monthly-closing', ['year' => $data['year'], 'month' => $data['month']]) }}"
                            class="group p-3.5 rounded-xl border border-[#D5E0EC] bg-gradient-to-br from-white to-emerald-50/50 hover:border-emerald-600 hover:shadow-sm transition flex items-center justify-between gap-3"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-emerald-600/10 text-emerald-700 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-[#0B2A4A] group-hover:text-emerald-700 truncate">Kalkulator Rekapitulasi</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Periode {{ $data['period_label'] }}
                                    </div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $queues['is_period_locked'] ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                {{ $queues['is_period_locked'] ? 'Terkunci' : 'Terbuka' }}
                            </span>
                        </a>
                    @else
                        <a
                            href="{{ route('filament.admin.pages.overtime-recap-page', ['year' => $data['year'], 'month' => $data['month']]) }}"
                            class="group p-3.5 rounded-xl border border-[#D5E0EC] bg-gradient-to-br from-white to-emerald-50/50 hover:border-emerald-600 hover:shadow-sm transition flex items-center justify-between gap-3"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-emerald-600/10 text-emerald-700 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-[#0B2A4A] group-hover:text-emerald-700 truncate">Rekap &amp; Kalender Lembur</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Cek foto IN/OUT &amp; buat SPTPL
                                    </div>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-[#0058A8]">&rarr;</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Recent Overtime Requests Card --}}
            <div class="bg-white border border-[#D5E0EC] rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-gradient-to-r from-[#F4F8FD] to-white border-b border-[#E2EAF4] flex items-center justify-between gap-2">
                    <h3 class="text-xs font-extrabold text-[#0B2A4A] uppercase tracking-wider">
                        Pengajuan Lembur &amp; SPTPL Terbaru
                    </h3>
                    <a
                        href="{{ route('filament.admin.resources.overtime-requests.index') }}"
                        class="text-[11px] font-bold text-[#0058A8] hover:underline"
                    >
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if(count($recentOvertimes) > 0)
                    <div class="divide-y divide-slate-100">
                        @foreach($recentOvertimes as $item)
                            @php
                                $pillClass = match ($item['status_tone']) {
                                    'emerald' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'blue' => 'bg-blue-50 text-[#0058A8] border-blue-200',
                                    'amber' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'rose' => 'bg-rose-50 text-rose-800 border-rose-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                            @endphp
                            <a href="{{ $item['url'] }}" class="px-5 py-3 hover:bg-[#F4F9FF] transition flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-extrabold text-[#0B2A4A] font-mono">{{ $item['title'] }}</span>
                                        <span class="text-[11px] text-slate-400">&bull;</span>
                                        <span class="text-[11px] font-semibold text-slate-600 truncate">{{ $item['date_label'] }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $item['subtitle'] }}</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border shrink-0 {{ $pillClass }}">
                                    {{ $item['status_label'] }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="px-5 py-6 text-center space-y-1">
                        <p class="text-xs font-bold text-slate-700">Belum Ada Pengajuan Lembur Tercatat</p>
                        <p class="text-[11px] text-slate-500">
                            Pengajuan SPTPL baru atau lembur tanpa surat dari pegawai akan tampil otomatis di sini.
                        </p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Right Column (1/3): National Holiday Calendar & SPKL Status --}}
        <div class="bg-white border border-[#D5E0EC] rounded-2xl shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-5 py-3.5 bg-gradient-to-r from-[#091F3A] via-[#0F3566] to-[#0058A8] text-white border-b-2 border-[#F8B810]">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-white">
                                Kalender Nasional {{ $data['period_label'] }}
                            </h3>
                            <p class="text-[11px] text-blue-100/90 mt-0.5">
                                {{ $summary['workdays_count'] }} Hari Kerja &bull; {{ $summary['national_holidays_count'] }} Libur Nasional
                            </p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold" style="background-color: #F8B810; color: #091F3A;">
                            SKB 3M
                        </span>
                    </div>
                </div>

                {{-- SPKL Status Strip --}}
                <div class="px-4 py-3 bg-[#F4F8FD] border-b border-[#E2EAF4] flex items-center justify-between gap-2 text-xs">
                    <span class="font-bold text-slate-600 text-[11px]">Status SPKL Bulan Ini</span>
                    @if($masterOrder && $masterOrder->isIssued())
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                            Terbit ({{ $masterOrder->letter_number }})
                        </span>
                    @elseif($masterOrder)
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">
                            {{ $masterOrder->getStatusLabel() }}
                        </span>
                    @else
                        <a
                            href="{{ route('filament.admin.resources.overtime-master-orders.index') }}"
                            class="px-2 py-0.5 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold transition"
                        >
                            Belum Dibuat &rarr;
                        </a>
                    @endif
                </div>

                {{-- National Holidays & Collective Leave List --}}
                <div class="p-4 space-y-2.5">
                    <p class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">
                        Tanggal Merah &amp; Cuti Bersama Bulan Ini
                    </p>

                    @if(count($monthHolidays) > 0)
                        <div class="space-y-2">
                            @foreach($monthHolidays as $hol)
                                <div class="p-2.5 rounded-xl border {{ $hol['is_national_holiday'] ? 'bg-red-50/75 border-red-200' : 'bg-orange-50/75 border-orange-200' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-extrabold {{ $hol['is_national_holiday'] ? 'text-red-700' : 'text-orange-800' }}">
                                            {{ $hol['day_name'] }}, {{ $hol['day'] }} {{ $data['month_name'] }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold shrink-0 {{ $hol['is_national_holiday'] ? 'bg-red-600 text-white' : 'bg-orange-500 text-white' }}">
                                            {{ $hol['is_national_holiday'] ? 'Libur Nasional' : 'Cuti Bersama' }}
                                        </span>
                                    </div>
                                    <p class="text-xs font-bold text-slate-900 mt-1 leading-snug">
                                        {{ $hol['name'] }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-center space-y-1">
                            <p class="text-xs font-bold text-slate-700">Tidak Ada Tanggal Merah Nasional</p>
                            <p class="text-[11px] text-slate-500 leading-relaxed">
                                Bulan {{ $data['period_label'] }} hanya memiliki libur akhir pekan Sabtu &amp; Minggu.
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="px-4 py-3 border-t border-[#E2EAF4] bg-[#F8FBFF]">
                <a
                    href="{{ route('filament.admin.pages.overtime-recap-page', ['year' => $data['year'], 'month' => $data['month']]) }}"
                    class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl bg-[#0058A8] hover:bg-blue-800 text-white text-xs font-bold transition shadow-xs"
                >
                    <span>Buka Rekap &amp; Kalender Lembur</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
