<div class="bg-white border border-[#D5E0EC] rounded-2xl shadow-sm overflow-hidden">
    <div class="p-4 bg-gradient-to-r from-[#091F3A] via-[#0F3566] to-[#0058A8] text-white border-b-2 border-[#F8B810] flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-xs font-extrabold text-white uppercase tracking-wider">
                @if($selectedFilter === 'potential')
                    Daftar Pegawai Berpotensi Lembur &mdash; Rekap Jam Masuk &amp; Pulang ({{ count($displayedAttendanceRecapRows) }} Catatan)
                @elseif($selectedFilter === 'with_letter')
                    Rekap Jam Masuk, Pulang &amp; Surat Tugas Lembur (SPTPL) ({{ count($displayedAttendanceRecapRows) }} Catatan)
                @else
                    Rekap Jam Masuk / Pulang &amp; Pilihan Berpotensi Lembur ({{ count($displayedAttendanceRecapRows) }} Catatan)
                @endif
            </h3>
            <p class="text-[11px] text-blue-100/90 mt-0.5">
                Perhitungan potensi lembur otomatis menggunakan <strong class="text-[#F8B810]">kelipatan 1 jam penuh</strong> (maks. 2 jam hari kerja / 4 jam hari libur).
                @if($canCreateSptpl && ! $isPeriodLocked)
                    Centang pegawai berpotensi lembur untuk dimasukkan ke SPTPL resmi atau dibatalkan.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded-full bg-yellow-400/20 text-[#F8B810] border border-[#F8B810]/40 text-[10px] font-extrabold">
                {{ $totals['potential_overtime_count'] }} Berpotensi Lembur
            </span>

            @if($canCreateSptpl && ! $isPeriodLocked && count($selectableAttendanceIds) > 0)
                <button
                    type="button"
                    x-show="selectedAttendanceIds.length > 0"
                    x-cloak
                    @click="openBatchSptpl()"
                    class="px-3 py-1.5 rounded-xl bg-[#F8B810] hover:bg-amber-400 text-[#091F3A] text-xs font-extrabold shadow-xs transition cursor-pointer"
                >
                    Terbitkan SPTPL (<span x-text="selectedAttendanceIds.length"></span> Terpilih)
                </button>
            @endif
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-[11px] text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200 text-[10px] font-bold text-gray-700 uppercase whitespace-nowrap">
                    @if($canCreateSptpl && ! $isPeriodLocked)
                        <th class="py-2.5 px-3 text-center w-9">
                            @if(count($selectableAttendanceIds) > 0)
                                <input
                                    type="checkbox"
                                    class="rounded border-gray-300 text-[#0058A8] focus:ring-[#0058A8] cursor-pointer"
                                    :checked="selectableIds.length > 0 && selectedAttendanceIds.length === selectableIds.length"
                                    @change="toggleSelectAllPotential($event.target.checked)"
                                    title="Pilih semua pegawai berpotensi lembur"
                                >
                            @endif
                        </th>
                    @endif
                    <th class="py-2.5 px-2.5 text-center w-9">No</th>
                    <th class="py-2.5 px-3 min-w-[185px]">Nama Pegawai</th>
                    <th class="py-2.5 px-3 min-w-[155px]">Tanggal &amp; Hari</th>
                    <th class="py-2.5 px-3 text-center">Jam Masuk (IN)</th>
                    <th class="py-2.5 px-3 text-center">Jam Pulang (OUT)</th>
                    <th class="py-2.5 px-3 text-center">Jadwal Pulang</th>
                    <th class="py-2.5 px-3 text-center">Jam Lembur (Kelipatan 1j)</th>
                    <th class="py-2.5 px-3">Status</th>
                    <th class="py-2.5 px-3 text-right">Aksi Admin</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($displayedAttendanceRecapRows as $recapIdx => $rRow)
                    <tr class="transition {{ $rRow['is_potential_overtime'] && $rRow['hours_with_letter'] <= 0 ? 'bg-yellow-50/40 hover:bg-yellow-50/80' : 'hover:bg-gray-50/70' }}">
                        @if($canCreateSptpl && ! $isPeriodLocked)
                            <td class="py-2.5 px-3 text-center">
                                @if($rRow['can_select_for_sptpl'])
                                    <input
                                        type="checkbox"
                                        class="rounded border-gray-300 text-[#0058A8] focus:ring-[#0058A8] cursor-pointer"
                                        :checked="selectedAttendanceIds.includes({{ (int) $rRow['attendance_id'] }})"
                                        @change="toggleSelectAttendance({{ (int) $rRow['attendance_id'] }}, $event.target.checked)"
                                        title="Pilih {{ $rRow['name'] }} untuk dibuatkan SPTPL"
                                    >
                                @else
                                    <span class="text-gray-300">&mdash;</span>
                                @endif
                            </td>
                        @endif
                        <td class="py-2.5 px-2.5 text-center text-gray-400 font-mono">{{ $recapIdx + 1 }}</td>
                        <td class="py-2.5 px-3">
                            <div class="flex items-center gap-2">
                                @if(! empty($rRow['photo_url']))
                                    <img
                                        src="{{ $rRow['photo_url'] }}"
                                        alt="{{ $rRow['name'] }}"
                                        class="w-7 h-7 rounded-full object-cover ring-1 ring-gray-200 shrink-0 cursor-pointer"
                                        @click="openPhoto('{{ $rRow['photo_url'] }}', {{ json_encode($rRow['name']) }}, 'Foto Profil • {{ $rRow['position_name'] }}')"
                                    >
                                @else
                                    @php
                                        $rNameParts = preg_split('/\s+/', trim((string) $rRow['name'])) ?: [(string) $rRow['name']];
                                        $rInitials = count($rNameParts) >= 2
                                            ? strtoupper(substr($rNameParts[0], 0, 1).substr($rNameParts[1], 0, 1))
                                            : strtoupper(substr((string) $rRow['name'], 0, 2));
                                    @endphp
                                    <div class="w-7 h-7 rounded-full bg-[#0B2A4A] text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                                        {{ $rInitials }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="font-bold text-gray-900 leading-tight truncate">{{ $rRow['name'] }}</div>
                                    <div class="text-[10px] text-gray-500 font-mono truncate">{{ $rRow['employee_code'] }} &bull; {{ $rRow['position_name'] }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="font-bold text-gray-900">{{ $rRow['date_label'] }}</div>
                            @if($rRow['is_national_holiday'])
                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-red-100 text-red-700 text-[9px] font-bold">LN: {{ $rRow['day_label'] }}</span>
                            @elseif($rRow['is_collective_leave'])
                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-orange-100 text-orange-800 text-[9px] font-bold">CB: {{ $rRow['day_label'] }}</span>
                            @elseif($rRow['is_holiday'])
                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 text-[9px] font-bold">{{ $rRow['day_label'] }}</span>
                            @else
                                <span class="text-[10px] text-gray-500">Hari Kerja Normal</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <span class="font-mono font-extrabold text-emerald-700">
                                    {{ $rRow['check_in'] ? $rRow['check_in'].' WIB' : '-' }}
                                </span>
                                @if(! empty($rRow['check_in_photo']))
                                    <button
                                        type="button"
                                        @click="openPhoto('{{ $rRow['check_in_photo'] }}', {{ json_encode($rRow['name'].' — Presensi Masuk (IN)') }}, {{ json_encode($rRow['date_label'].' • Pukul '.($rRow['check_in'] ?? '-').' WIB') }})"
                                        class="px-1.5 py-0.5 rounded bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[9px] font-bold cursor-pointer"
                                        title="Lihat foto masuk"
                                    >
                                        Foto
                                    </button>
                                @endif
                            </div>
                        </td>
                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <span class="font-mono font-extrabold {{ $rRow['check_out'] ? 'text-[#0058A8]' : 'text-gray-400' }}">
                                    {{ $rRow['check_out'] ? $rRow['check_out'].' WIB' : 'Belum Pulang' }}
                                </span>
                                @if(! empty($rRow['check_out_photo']))
                                    <button
                                        type="button"
                                        @click="openPhoto('{{ $rRow['check_out_photo'] }}', {{ json_encode($rRow['name'].' — Presensi Pulang (OUT)') }}, {{ json_encode($rRow['date_label'].' • Pukul '.($rRow['check_out'] ?? '-').' WIB') }})"
                                        class="px-1.5 py-0.5 rounded bg-blue-50 hover:bg-blue-100 text-[#0058A8] border border-blue-200 text-[9px] font-bold cursor-pointer"
                                        title="Lihat foto pulang"
                                    >
                                        Foto
                                    </button>
                                @endif
                            </div>
                        </td>
                        <td class="py-2.5 px-3 text-center font-mono text-gray-600 whitespace-nowrap">
                            {{ $rRow['schedule_end'] === 'Libur' ? 'Hari Libur' : ($rRow['schedule_end'] ? $rRow['schedule_end'].' WIB' : '-') }}
                        </td>
                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                            @if($rRow['total_hours'] > 0)
                                <span class="px-2.5 py-1 rounded-full font-mono font-extrabold text-[11px] {{ $rRow['hours_with_letter'] > 0 ? ($rRow['status'] === 'ADMIN_ISSUED' ? 'bg-blue-100 text-blue-900 border border-blue-300' : 'bg-emerald-100 text-emerald-900 border border-emerald-300') : 'bg-yellow-100 text-yellow-900 border border-yellow-300' }}">
                                    {{ (int) $rRow['total_hours'] }} Jam
                                </span>
                            @elseif($rRow['potential_overtime_hours'] > 0)
                                <span class="px-2.5 py-1 rounded-full font-mono font-extrabold text-[11px] bg-yellow-100 text-yellow-900 border border-yellow-300">
                                    {{ (int) $rRow['potential_overtime_hours'] }} Jam
                                </span>
                            @else
                                <span class="text-gray-400 font-mono">0 Jam</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="space-y-1">
                                @if($rRow['status'] === 'ADMIN_ISSUED')
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-900 border border-blue-300 whitespace-nowrap">
                                        Surat Admin ({{ implode(', ', $rRow['letters']) }})
                                    </span>
                                @elseif($rRow['hours_with_letter'] > 0)
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-900 border border-emerald-300 whitespace-nowrap">
                                        Ada Surat ({{ implode(', ', $rRow['letters']) }})
                                    </span>
                                @elseif($rRow['pending_request'] !== null)
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-900 border border-indigo-300 whitespace-nowrap">
                                        SPTPL {{ $rRow['pending_request']['status_label'] }}
                                    </span>
                                @elseif($rRow['is_potential_overtime'])
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-yellow-100 text-yellow-900 border border-yellow-300 whitespace-nowrap">
                                        Berpotensi Lembur (Tanpa Surat)
                                    </span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-600 whitespace-nowrap">
                                        Presensi Reguler
                                    </span>
                                @endif

                                @if(! empty($rRow['user_report_description']))
                                    <p class="text-[10px] text-slate-600 max-w-[230px] leading-snug" title="{{ $rRow['user_report_description'] }}">
                                        Info pegawai: <strong class="text-slate-800">{{ \Illuminate\Support\Str::limit($rRow['user_report_description'], 60) }}</strong>
                                    </p>
                                @endif

                                @if(! empty($rRow['user_report_proof_url']))
                                    <a
                                        href="{{ $rRow['user_report_proof_url'] }}"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-[10px] font-bold text-indigo-700 hover:underline"
                                    >
                                        Bukti Foto / File &rarr;
                                    </a>
                                @endif
                            </div>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            @if($rRow['pending_request'] !== null)
                                <a
                                    href="{{ $sptplBaseViewUrl }}/{{ $rRow['pending_request']['id'] }}"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-[10px] font-bold transition"
                                >
                                    Lihat SPTPL
                                </a>
                            @elseif($rRow['approved_sptpl_id'] !== null)
                                <a
                                    href="{{ $sptplBaseViewUrl }}/{{ $rRow['approved_sptpl_id'] }}"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-[10px] font-bold transition"
                                >
                                    Buka Surat
                                </a>
                            @elseif($canCreateSptpl && ! $isPeriodLocked && $rRow['attendance_id'])
                                <button
                                    type="button"
                                    @click="openCreateSptpl({{ json_encode([
                                        'attendance_id' => $rRow['attendance_id'],
                                        'employee_id' => $rRow['employee_id'],
                                        'name' => $rRow['name'],
                                        'position_name' => $rRow['position_name'],
                                        'photo_url' => $rRow['photo_url'],
                                        'date' => $rRow['date_label'],
                                        'check_in' => $rRow['check_in'],
                                        'check_out' => $rRow['check_out'],
                                        'suggested_overtime_start' => $rRow['suggested_overtime_start'],
                                        'suggested_overtime_end' => $rRow['suggested_overtime_end'],
                                        'user_report_description' => $rRow['user_report_description'] ?? null,
                                    ]) }})"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg {{ $rRow['is_potential_overtime'] ? 'bg-[#0058A8] hover:bg-blue-800 text-white' : 'bg-gray-100 hover:bg-gray-200 text-gray-800' }} text-[10px] font-bold transition cursor-pointer"
                                >
                                    + Buatkan SPTPL
                                </button>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canCreateSptpl && ! $isPeriodLocked ? 10 : 9 }}" class="py-8 text-center text-gray-400">
                            @if($selectedFilter === 'potential')
                                Belum ada pegawai yang terdeteksi berpotensi lembur (kelipatan minimal 1 jam) pada periode ini.
                            @elseif($selectedFilter === 'with_letter')
                                Belum ada catatan presensi dengan Surat Tugas Lembur (SPTPL) pada periode ini.
                            @else
                                Belum ada rekaman presensi masuk/pulang pada periode ini.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
