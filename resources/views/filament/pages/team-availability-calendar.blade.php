<x-filament-panels::page>
    <style>
        .tac-container {
            font-family: inherit;
        }
        .tac-card {
            background-color: #ffffff;
            border: 1px solid #d5e0ec;
            border-radius: 16px;
            padding: 16px;
            box-shadow: 0 4px 16px -4px rgba(11, 42, 74, 0.07), 0 1px 3px rgba(11, 42, 74, 0.04);
        }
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
        .tac-btn {
            background-color: #0058a8;
            color: #ffffff;
            padding: 7px 16px;
            font-size: 12px;
            font-weight: 700;
            border-radius: 10px;
            border: none;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .tac-btn:hover {
            background-color: #004787;
        }
        .tac-table-wrapper {
            background-color: #ffffff;
            border: 1px solid #d5e0ec;
            border-radius: 16px;
            box-shadow: 0 4px 16px -4px rgba(11, 42, 74, 0.07), 0 1px 3px rgba(11, 42, 74, 0.04);
            overflow: hidden;
        }
        .tac-table-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .tac-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 11px;
            text-align: left;
        }
        .tac-table th, .tac-table td {
            box-sizing: border-box;
        }
        /* Sticky Employee Column */
        .tac-col-employee-th {
            position: sticky;
            left: 0;
            z-index: 20;
            background-color: #f8fafc;
            min-width: 280px;
            width: 280px;
            padding: 10px 14px;
            border-right: 2px solid #e2e8f0;
            border-bottom: 2px solid #cbd5e1;
            font-weight: 700;
            color: #334155;
            box-shadow: 2px 0 4px -2px rgba(0,0,0,0.06);
        }
        .tac-col-employee-td {
            position: sticky;
            left: 0;
            z-index: 10;
            background-color: #ffffff;
            min-width: 280px;
            width: 280px;
            padding: 10px 14px;
            border-right: 2px solid #e2e8f0;
            border-bottom: 1px solid #f1f5f9;
            box-shadow: 2px 0 4px -2px rgba(0,0,0,0.06);
        }
        .tac-col-quota-th {
            min-width: 75px;
            width: 75px;
            text-align: center;
            padding: 8px 6px;
            background-color: #f8fafc;
            border-right: 1px solid #e2e8f0;
            border-bottom: 2px solid #cbd5e1;
            font-weight: 700;
            color: #334155;
        }
        .tac-col-quota-td {
            min-width: 75px;
            width: 75px;
            text-align: center;
            padding: 8px 6px;
            border-right: 1px solid #e2e8f0;
            border-bottom: 1px solid #f1f5f9;
            font-weight: 700;
            color: #8a6100;
            font-family: monospace;
            font-size: 12px;
        }
        /* Day Columns */
        .tac-col-day-th {
            min-width: 52px;
            width: 52px;
            max-width: 58px;
            text-align: center;
            padding: 6px 2px;
            border-right: 1px solid #f1f5f9;
            border-bottom: 2px solid #cbd5e1;
            background-color: #ffffff;
        }
        .tac-col-day-th.is-weekend {
            background-color: #f1f5f9;
            color: #94a3b8;
        }
        .tac-col-day-th.is-national-holiday {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        .tac-col-day-th.is-collective-leave {
            background-color: #ffedd5;
            color: #c2410c;
        }
        .tac-day-name {
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            line-height: 1;
            margin-bottom: 3px;
        }
        .tac-day-num {
            font-size: 12px;
            font-weight: 800;
            font-family: monospace;
            line-height: 1;
        }
        .tac-col-day-td {
            min-width: 52px;
            width: 52px;
            max-width: 58px;
            height: 46px;
            text-align: center;
            vertical-align: middle;
            border-right: 1px solid #f1f5f9;
            border-bottom: 1px solid #f1f5f9;
            padding: 3px 2px;
        }
        .tac-col-day-td.is-weekend {
            background-color: #f8fafc;
        }
        .tac-col-day-td.is-national-holiday {
            background-color: #fef2f2;
        }
        .tac-col-day-td.is-collective-leave {
            background-color: #fff7ed;
        }
        .tac-pill-ln {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 4px;
            font-size: 7px;
            font-weight: 800;
            background-color: #dc2626;
            color: #ffffff;
            line-height: 1.2;
            margin-top: 2px;
        }
        .tac-pill-cb {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 4px;
            font-size: 7px;
            font-weight: 800;
            background-color: #f97316;
            color: #ffffff;
            line-height: 1.2;
            margin-top: 2px;
        }
        /* Status Badges */
        .tac-badge-duty {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 3px 6px;
            border-radius: 7px;
            font-size: 9.5px;
            font-weight: 800;
            background-color: #e0e7ff;
            color: #3730a3;
            border: 1px solid #a5b4fc;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .tac-badge-duty:hover {
            background-color: #c7d2fe;
            border-color: #6366f1;
        }
        .tac-badge-duty.is-no-proof {
            background-color: #eef2ff;
            border-style: dashed;
            border-color: #818cf8;
            color: #4338ca;
        }
        .tac-empty-duty-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 30px;
            border-radius: 7px;
            border: 1px dashed transparent;
            background: transparent;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .tac-empty-duty-btn:hover {
            border-color: #818cf8;
            background-color: #eef2ff;
        }
        .tac-empty-duty-btn:hover .tac-dot-scheduled {
            background-color: #4f46e5;
            transform: scale(1.3);
        }
        .tac-badge-leave {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 2px 4px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 700;
            background-color: #e0f2fe;
            color: #0058a8;
            border: 1px solid #bae6fd;
            white-space: nowrap;
        }
        .tac-badge-pending {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 2px 4px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 700;
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            white-space: nowrap;
        }
        .tac-att-btn {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 36px;
            padding: 2px 3px;
            border-radius: 8px;
            border: 1px solid #a7f3d0;
            background-color: #ecfdf5;
            cursor: pointer;
            transition: all 0.15s ease;
            line-height: 1.15;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        .tac-att-btn:hover {
            border-color: #10b981;
            box-shadow: 0 1px 3px rgba(16, 185, 129, 0.2);
        }
        .tac-att-btn.is-tolerance {
            border-color: #fcd34d;
            background-color: #fffbeb;
        }
        .tac-att-btn.is-tolerance:hover {
            border-color: #f59e0b;
        }
        .tac-att-btn.is-late {
            border-color: #fda4af;
            background-color: #fff1f2;
        }
        .tac-att-btn.is-late:hover {
            border-color: #f43f5e;
        }
        .tac-att-in {
            font-size: 9.5px;
            font-weight: 800;
            color: #047857;
        }
        .tac-att-btn.is-tolerance .tac-att-in {
            color: #b45309;
        }
        .tac-att-btn.is-late .tac-att-in {
            color: #be123c;
        }
        .tac-att-out {
            font-size: 8.5px;
            font-weight: 600;
            color: #64748b;
            margin-top: 1px;
        }
        .tac-dot-present {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
        }
        .tac-dot-scheduled {
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background-color: #cbd5e1;
        }
        .tac-row:hover .tac-col-employee-td {
            background-color: #f8fafc;
        }
        .tac-row:hover .tac-col-day-td:not(.is-weekend) {
            background-color: #f0f7ff;
        }
    </style>

    <div
        class="tac-container space-y-5"
        x-data="{
            attendanceModal: null,
            openAttendance(item) {
                this.attendanceModal = item;
            },
            closeAttendance() {
                this.attendanceModal = null;
            }
        }"
        @keydown.escape.window="closeAttendance()"
    >

        <!-- Top Filter & Control Card -->
        <div class="tac-card flex flex-wrap items-center justify-between gap-4">
            <form method="GET" action="{{ route('filament.admin.pages.team-availability-calendar') }}" class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wider">Periode:</span>
                    <!-- Select Bulan -->
                    <select name="month" id="month" onchange="this.form.submit()" class="tac-select">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ $selectedMonth === $m ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}
                            </option>
                        @endfor
                    </select>

                    <!-- Select Tahun -->
                    <select name="year" id="year" onchange="this.form.submit()" class="tac-select">
                        @for($y = 2024; $y <= 2027; $y++)
                            <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>
                                Tahun {{ $y }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wider">Posisi:</span>
                    <!-- Filter Posisi -->
                    <select name="position_id" id="position_id" onchange="this.form.submit()" class="tac-select">
                        <option value="">Semua Posisi Regu Kerja</option>
                        @foreach($positions as $pos)
                            <option value="{{ $pos->id }}" {{ $selectedPositionId === $pos->id ? 'selected' : '' }}>
                                {{ $pos->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <noscript>
                    <button type="submit" class="tac-btn">Terapkan</button>
                </noscript>
            </form>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#0058A8] border border-blue-200">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <span>{{ $calendarData['total_employees'] }} Personil Terpantau</span>
                </span>
            </div>
        </div>

        <!-- Staffing Conflict Alert Banner (FR-503 Guard) -->
        @if(!empty($calendarData['conflicts']))
            <div class="bg-amber-50/90 border border-amber-300 rounded-2xl p-4 text-xs text-amber-900 space-y-2.5 shadow-xs">
                <div class="flex items-center gap-2 font-bold text-amber-900 text-sm">
                    <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <span>Peringatan Potensi Kekosongan Pos Tugas (&ge; 50% Personil Absen / Cuti Bersamaan)</span>
                </div>
                <p class="text-amber-800 text-xs leading-relaxed">
                    Sistem mendeteksi jadwal kritis di mana minimal separuh personil pada unit posisi yang sama sedang cuti atau mengajukan izin pada hari kerja efektif berikut:
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 pt-1">
                    @foreach($calendarData['conflicts'] as $conflict)
                        <div class="bg-white p-2.5 rounded-xl border border-amber-200 flex items-center justify-between shadow-2xs">
                            <div>
                                <span class="font-bold text-gray-900 block text-xs">{{ $conflict['date_formatted'] }}</span>
                                <span class="text-gray-500 text-[10px] block">Posisi: <strong>{{ $conflict['position'] }}</strong></span>
                            </div>
                            <span class="px-2 py-1 rounded-lg bg-rose-50 text-rose-800 border border-rose-200 font-extrabold text-[11px]">
                                {{ $conflict['absent_count'] }} / {{ $conflict['total_count'] }} ({{ $conflict['percentage'] }}%)
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Main Matrix Calendar Card -->
        <div class="tac-table-wrapper">
            <div class="p-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-bold text-sm text-gray-900 flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#0058A8]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <span>Matriks Ketersediaan & Jadwal Regu &bull; {{ $calendarData['month_name'] }}</span>
                    </h3>
                    <p class="text-[11px] text-gray-500 mt-0.5">
                        Geser horizontal tabel di bawah. Klik sel presensi atau tanggal kosong (belum absen) untuk cek rincian atau ubah status menjadi Surat Tugas (ST) — upload bukti bisa menyusul.
                    </p>
                </div>
            </div>

            <div class="tac-table-scroll">
                <table class="tac-table">
                    <thead>
                        <tr>
                            <th class="tac-col-employee-th">
                                Pegawai & Posisi
                            </th>
                            <th class="tac-col-quota-th">
                                Sisa Cuti
                            </th>
                            @foreach($calendarData['days'] as $day)
                                @php
                                    $thHolidayClass = $day['isNationalHoliday']
                                        ? 'is-national-holiday'
                                        : ($day['isCollectiveLeave'] ? 'is-collective-leave' : ($day['isWeekend'] ? 'is-weekend' : ''));
                                @endphp
                                <th class="tac-col-day-th {{ $thHolidayClass }}" title="{{ $day['holidayName'] ? $day['date'].' — '.$day['holidayName'] : $day['date'] }}">
                                    <div class="tac-day-name {{ $day['isNationalHoliday'] ? 'text-red-700' : ($day['isCollectiveLeave'] ? 'text-orange-700' : ($day['isWeekend'] ? 'text-gray-400' : 'text-gray-600')) }}">{{ $day['dayName'] }}</div>
                                    <div class="tac-day-num {{ $day['isNationalHoliday'] ? 'text-red-700' : ($day['isCollectiveLeave'] ? 'text-orange-700' : ($day['isWeekend'] ? 'text-rose-500' : 'text-gray-900')) }}">{{ $day['day'] }}</div>
                                    @if($day['isNationalHoliday'])
                                        <span class="tac-pill-ln">LN</span>
                                    @elseif($day['isCollectiveLeave'])
                                        <span class="tac-pill-cb">CB</span>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($calendarData['matrix'] as $row)
                            <tr class="tac-row">
                                <td class="tac-col-employee-td">
                                    <div class="font-bold text-gray-900 text-xs leading-tight truncate" title="{{ $row['name'] }}">{{ $row['name'] }}</div>
                                    <div class="text-[10px] text-gray-500 flex items-center gap-1.5 mt-1 leading-tight">
                                        <span class="font-mono text-gray-500 whitespace-nowrap shrink-0">{{ $row['code'] }}</span>
                                        <span class="text-gray-300 shrink-0 select-none">&bull;</span>
                                        <span class="text-[#0058A8] font-semibold truncate" title="{{ $row['position'] }}">{{ $row['position'] }}</span>
                                    </div>
                                </td>
                                <td class="tac-col-quota-td">
                                    {{ $row['leave_quota'] }} <span class="text-[9px] font-normal text-gray-400">Hari</span>
                                </td>
                                @foreach($calendarData['days'] as $day)
                                    @php
                                        $dState = $row['days'][$day['date']];
                                        $tdHolidayClass = $day['isNationalHoliday']
                                            ? 'is-national-holiday'
                                            : ($day['isCollectiveLeave'] ? 'is-collective-leave' : ($day['isWeekend'] ? 'is-weekend' : ''));
                                    @endphp
                                    <td class="tac-col-day-td {{ $tdHolidayClass }}">
                                        @if($dState['status'] === 'WEEKEND')
                                            <span class="text-gray-300 text-xs font-bold">&ndash;</span>
                                        @elseif($dState['status'] === 'NATIONAL_HOLIDAY')
                                            <span class="tac-pill-ln" title="Libur Nasional: {{ $dState['label'] }}">LN</span>
                                        @elseif($dState['status'] === 'COLLECTIVE_LEAVE')
                                            <span class="tac-pill-cb" title="Cuti Bersama: {{ $dState['label'] }}">CB</span>
                                        @elseif($dState['status'] === 'DUTY')
                                            @php
                                                $hasDutyProof = ! empty($dState['attendance']['duty_letter_url']);
                                                $isDutyCheckOutCell = ! empty($dState['attendance']['is_duty_check_out']);
                                            @endphp
                                            <button
                                                type="button"
                                                class="tac-badge-duty {{ $hasDutyProof ? '' : 'is-no-proof' }} {{ $isDutyCheckOutCell ? 'flex-col w-full leading-tight py-1' : '' }}"
                                                title="{{ $isDutyCheckOutCell ? 'Masuk '.($dState['attendance']['check_in_short'] ?? '').' • Pulang ST (Terhitung Hadir)'.($hasDutyProof ? '' : ' — Bukti belum diunggah') : ($hasDutyProof ? 'Surat Tugas (ST) — Klik untuk melihat bukti surat tugas' : 'Surat Tugas (ST) — Bukti belum diunggah (klik untuk susulkan bukti)') }}"
                                                @click="openAttendance({{ json_encode($dState['attendance']) }})"
                                            >
                                                @if($isDutyCheckOutCell)
                                                    <span class="text-[9px] font-mono">{{ $dState['attendance']['check_in_short'] }}</span>
                                                    <span class="text-[8px]">Pulang ST{{ $hasDutyProof ? '' : '*' }}</span>
                                                @else
                                                    ST{{ $hasDutyProof ? '' : '*' }}
                                                @endif
                                            </button>
                                        @elseif($dState['status'] === 'LEAVE_APPROVED')
                                            <span class="tac-badge-leave" title="Cuti/Izin Disetujui: {{ $dState['label'] }}">
                                                {{ $dState['label'] }}
                                            </span>
                                        @elseif($dState['status'] === 'LEAVE_PENDING')
                                            <span class="tac-badge-pending" title="Pengajuan Menunggu Verifikasi">
                                                ⏳ {{ $dState['label'] }}
                                            </span>
                                        @elseif($dState['status'] === 'PRESENT')
                                            @if(! empty($dState['check_in_short']))
                                                @php
                                                    $attStateClass = match($dState['attendance_state'] ?? 'on_time') {
                                                        'tolerance' => 'is-tolerance',
                                                        'late' => 'is-late',
                                                        default => '',
                                                    };
                                                @endphp
                                                <button
                                                    type="button"
                                                    class="tac-att-btn {{ $attStateClass }}"
                                                    title="Masuk: {{ $dState['check_in_short'] }} • Pulang: {{ $dState['check_out_short'] ?? '--:--' }} (Klik untuk detail &amp; swafoto)"
                                                    @click="openAttendance({{ json_encode($dState['attendance']) }})"
                                                >
                                                    <span class="tac-att-in">{{ $dState['check_in_short'] }}</span>
                                                    <span class="tac-att-out">{{ $dState['check_out_short'] ?? '--:--' }}</span>
                                                </button>
                                            @else
                                                <span class="tac-dot-present" title="Hadir Bertugas"></span>
                                            @endif
                                        @else
                                            <button
                                                type="button"
                                                class="tac-empty-duty-btn"
                                                title="Belum absen — Klik untuk ubah status ke Surat Tugas (ST) / Tugas Keluar"
                                                wire:click="mountAction('input_surat_tugas', {{ json_encode(['employee_id' => $row['id'], 'start_date' => $day['date'], 'end_date' => $day['date']]) }})"
                                            >
                                                <span class="tac-dot-scheduled transition-transform"></span>
                                            </button>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($calendarData['days']) + 2 }}" class="p-8 text-center text-gray-400 text-xs">
                                    Tidak ada data pegawai subordinat yang ditemukan pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Legend Card -->
        <div class="tac-card flex flex-wrap items-center gap-x-6 gap-y-2.5 text-xs text-gray-700">
            <span class="font-bold text-gray-900">Keterangan Status:</span>
            <div class="flex items-center gap-1.5">
                <span class="tac-dot-present"></span>
                <span class="font-medium">Tepat Waktu (IN/OUT)</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block"></span>
                <span class="font-medium">Toleransi (IN/OUT)</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span>
                <span class="font-medium">TL / PSW (IN/OUT)</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="tac-badge-leave">Cuti / Izin</span>
                <span>Disetujui Sah</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="tac-badge-duty" style="cursor:default;">ST</span>
                <span>Surat Tugas (Bukti Opsional / Bisa Disusulkan; * = Menunggu Upload Surat)</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="tac-badge-pending">⏳ Menunggu</span>
                <span>Dalam Proses Verifikasi</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="tac-dot-scheduled"></span>
                <span>Jadwal Dinas Terjadwal</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="text-gray-400 font-bold">&ndash;</span>
                <span>Hari Libur Akhir Pekan</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="tac-pill-ln" style="margin-top:0;">LN</span>
                <span>Hari Libur Nasional</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="tac-pill-cb" style="margin-top:0;">CB</span>
                <span>Cuti Bersama</span>
            </div>
        </div>

        @if(! empty($calendarData['month_holidays']))
            <div class="tac-card space-y-2">
                <div class="text-xs font-bold text-gray-900">
                    Daftar Hari Libur Nasional &amp; Cuti Bersama ({{ $calendarData['month_name'] }})
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach($calendarData['month_holidays'] as $holiday)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-semibold border {{ $holiday['is_national_holiday'] ? 'bg-red-50 text-red-800 border-red-200' : 'bg-orange-50 text-orange-800 border-orange-200' }}">
                            <span class="{{ $holiday['is_national_holiday'] ? 'tac-pill-ln' : 'tac-pill-cb' }}" style="margin-top:0;">
                                {{ $holiday['is_national_holiday'] ? 'LN' : 'CB' }}
                            </span>
                            <span>{{ $holiday['day_name'] }}, {{ $holiday['day'] }} &mdash; {{ $holiday['name'] }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Interactive Attendance Check-In/Out Detail & Selfie Modal -->
        <div
            x-show="attendanceModal !== null"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                class="bg-white rounded-2xl max-w-md w-full p-5 space-y-4 shadow-2xl border border-slate-200"
                @click.away="closeAttendance()"
            >
                <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h4 class="font-bold text-slate-900 text-sm" x-text="attendanceModal?.employee_name"></h4>
                        <p class="text-xs text-slate-500 mt-0.5">
                            <span x-text="attendanceModal?.position"></span> &bull; <span x-text="attendanceModal?.formatted_date"></span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeAttendance()"
                        class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 flex items-center justify-center cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <div
                    x-show="attendanceModal?.holiday_name"
                    class="p-2.5 rounded-xl border text-xs flex items-center gap-2"
                    :class="attendanceModal?.is_national_holiday ? 'bg-red-50 border-red-200 text-red-900' : 'bg-orange-50 border-orange-200 text-orange-900'"
                >
                    <span
                        class="px-1.5 py-0.5 rounded text-[9px] font-extrabold text-white shrink-0"
                        :class="attendanceModal?.is_national_holiday ? 'bg-red-600' : 'bg-orange-500'"
                        x-text="attendanceModal?.is_national_holiday ? 'LN' : 'CB'"
                    ></span>
                    <span class="font-bold" x-text="attendanceModal?.holiday_name"></span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase block">Swafoto Masuk</span>
                        <template x-if="attendanceModal?.check_in_photo_url">
                            <img :src="attendanceModal?.check_in_photo_url" alt="Swafoto Masuk" class="w-full h-36 object-cover rounded-xl border border-slate-200">
                        </template>
                        <template x-if="!attendanceModal?.check_in_photo_url">
                            <div class="w-full h-36 bg-slate-100 rounded-xl flex items-center justify-center text-xs text-slate-400 border border-dashed border-slate-200">
                                Tidak Tersedia
                            </div>
                        </template>
                        <span class="text-xs font-mono font-bold text-emerald-700 block" x-text="attendanceModal?.check_in_full"></span>
                    </div>

                    <div class="space-y-1.5 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase block">Swafoto Pulang</span>
                        <template x-if="attendanceModal?.check_out_photo_url">
                            <img :src="attendanceModal?.check_out_photo_url" alt="Swafoto Pulang" class="w-full h-36 object-cover rounded-xl border border-slate-200">
                        </template>
                        <template x-if="!attendanceModal?.check_out_photo_url">
                            <div
                                class="w-full h-36 bg-slate-100 rounded-xl flex items-center justify-center text-xs border border-dashed border-slate-200"
                                :class="attendanceModal?.is_duty_check_out ? 'text-indigo-700 font-bold bg-indigo-50/60 border-indigo-200' : 'text-slate-400'"
                                x-text="attendanceModal?.is_duty_check_out ? 'Pulang ST' : 'Belum Pulang'"
                            ></div>
                        </template>
                        <span class="text-xs font-mono font-bold text-slate-700 block" x-text="attendanceModal?.check_out_full"></span>
                    </div>
                </div>

                <div class="bg-slate-50 rounded-xl p-3 text-xs space-y-1.5 border border-slate-100">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Status Presensi</span>
                        <span class="font-bold text-slate-900" x-text="attendanceModal?.status_label"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="attendanceModal?.late_minutes > 0">
                        <span class="text-slate-500">Keterlambatan</span>
                        <span class="font-bold text-rose-600" x-text="attendanceModal?.late_minutes + ' Menit'"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="attendanceModal?.early_leave_minutes > 0">
                        <span class="text-slate-500">Pulang Lebih Awal (PSW)</span>
                        <span class="font-bold text-rose-600" x-text="attendanceModal?.early_leave_minutes + ' Menit'"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="attendanceModal?.check_in_distance !== null">
                        <span class="text-slate-500">Jarak GPS Masuk</span>
                        <span class="font-bold text-slate-900" x-text="attendanceModal?.check_in_distance + ' meter'"></span>
                    </div>
                    <div class="flex items-center justify-between" x-show="attendanceModal?.check_out_distance !== null">
                        <span class="text-slate-500">Jarak GPS Pulang</span>
                        <span class="font-bold text-slate-900" x-text="attendanceModal?.check_out_distance + ' meter'"></span>
                    </div>
                    <div class="pt-1.5 border-t border-slate-200 text-slate-600" x-show="attendanceModal?.notes">
                        <span class="font-semibold text-slate-800">Catatan:</span>
                        <span x-text="attendanceModal?.notes"></span>
                    </div>
                    <div class="pt-2 border-t border-slate-200" x-show="attendanceModal?.duty_letter_url">
                        <a
                            :href="attendanceModal?.duty_letter_url"
                            target="_blank"
                            class="inline-flex items-center justify-center w-full gap-1.5 py-2 px-3 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 rounded-xl text-xs font-bold transition"
                        >
                            <span>Lihat Bukti Surat Tugas</span>
                            <span x-show="attendanceModal?.duty_letter_number" class="font-mono text-[10px]" x-text="'(' + attendanceModal?.duty_letter_number + ')'"></span>
                        </a>
                    </div>
                    <div
                        class="pt-2 border-t border-slate-200"
                        x-show="attendanceModal?.is_duty_assignment && !attendanceModal?.duty_letter_url"
                    >
                        <div class="p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-900 font-medium">
                            Bukti Surat Tugas belum diunggah — tetap terhitung hadir dan surat dapat disusulkan nanti.
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <button
                        type="button"
                        @click="const payload = { employee_id: attendanceModal.employee_id, start_date: attendanceModal.date, end_date: attendanceModal.date, duty_letter_number: attendanceModal.duty_letter_number || '', notes: attendanceModal.raw_notes || '' }; closeAttendance(); $wire.mountAction('input_surat_tugas', payload);"
                        class="w-full py-2 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition cursor-pointer"
                        x-text="attendanceModal?.is_duty_assignment ? 'Susulkan / Ubah Bukti Surat Tugas (ST)' : 'Ubah Status ke Surat Tugas (ST)'"
                    ></button>
                    <button
                        type="button"
                        @click="closeAttendance()"
                        class="w-full py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold rounded-xl transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

    </div>
</x-filament-panels::page>
