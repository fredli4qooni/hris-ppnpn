<x-filament-panels::page>
    @php
        $recap = $this->getRecapData();
        $daysInMonth = $recap['days_in_month'];
        $calendarDays = $recap['calendar_days'];
        $monthHolidays = $recap['month_holidays'];
        $calendarSummary = $recap['calendar_summary'];
        $items = $recap['items'];
        $totals = $recap['totals'];
        $masterOrder = $recap['master_order'];
        $attendanceRecapRows = $recap['attendance_recap_rows'] ?? [];
        $potentialOvertimeRows = $recap['potential_overtime_rows'] ?? [];

        $displayedAttendanceRecapRows = match ($selectedFilter) {
            'potential' => $potentialOvertimeRows,
            'with_letter' => array_values(array_filter(
                $attendanceRecapRows,
                fn (array $row): bool => $row['hours_with_letter'] > 0
            )),
            default => $attendanceRecapRows,
        };

        $selectableAttendanceIds = array_values(array_map(
            fn (array $row): int => (int) $row['attendance_id'],
            array_filter(
                $displayedAttendanceRecapRows,
                fn (array $row): bool => (bool) ($row['can_select_for_sptpl'] ?? false)
            )
        ));

        $filteredItems = match ($selectedFilter) {
            'potential' => array_values(array_filter(
                $items,
                fn (array $row): bool => (int) $row['hours_without_letter'] > 0
            )),
            'with_letter' => array_values(array_filter(
                $items,
                fn (array $row): bool => (bool) $row['has_overtime_letter']
            )),
            default => $items,
        };

        $allEmployees = $this->getEmployeeOptions();
        $yearOptions = $this->getYearOptions();
        $canCreateSptpl = $this->canCreateSptpl();
        $canApproveDirectly = $this->canApproveDirectly();
        $isPeriodLocked = $this->isPeriodLocked();
        $sptplBaseViewUrl = \App\Filament\Resources\OvertimeRequests\OvertimeRequestResource::getUrl('index');

        $prevMonthDate = \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1, 'Asia/Jakarta')->subMonth();
        $nextMonthDate = \Carbon\Carbon::createFromDate($selectedYear, $selectedMonth, 1, 'Asia/Jakarta')->addMonth();
    @endphp

    <div
        class="space-y-4"
        x-data="{
            detailModal: null,
            dayModal: null,
            dayModalTab: 'overtime',
            photoLightbox: null,
            sptplModal: null,
            sptplStartTime: '17:00',
            sptplEndTime: '19:00',
            sptplDescription: '',
            sptplSubmitImmediately: true,
            sptplApproveImmediately: false,
            sptplLoading: false,
            sptplError: null,
            sptplDragging: false,
            sptplUploading: false,
            sptplUploadProgress: 0,
            sptplFileName: null,
            sptplFileSizeLabel: null,
            selectableIds: {{ json_encode($selectableAttendanceIds) }},
            selectedAttendanceIds: [],
            batchModalOpen: false,
            batchDescription: 'Penetapan Surat Tugas Lembur (SPTPL) berdasarkan rekap presensi masuk dan pulang pegawai',
            batchSubmitImmediately: true,
            batchApproveImmediately: false,
            batchLoading: false,
            batchError: null,
            toggleSelectAttendance(id, checked) {
                id = Number(id);
                if (checked) {
                    if (!this.selectedAttendanceIds.includes(id)) {
                        this.selectedAttendanceIds.push(id);
                    }
                } else {
                    this.selectedAttendanceIds = this.selectedAttendanceIds.filter(item => item !== id);
                }
            },
            toggleSelectAllPotential(checked) {
                this.selectedAttendanceIds = checked ? [...this.selectableIds] : [];
            },
            openBatchSptpl() {
                if (this.selectedAttendanceIds.length === 0) return;
                this.batchError = null;
                this.batchLoading = false;
                this.resetSptplFile();
                this.batchDescription = 'Penetapan Surat Tugas Lembur (SPTPL) berdasarkan rekap presensi masuk dan pulang pegawai';
                this.batchSubmitImmediately = true;
                this.batchApproveImmediately = false;
                this.batchModalOpen = true;
            },
            async submitBatchSptpl() {
                if (this.selectedAttendanceIds.length === 0) return;
                if (this.sptplUploading) {
                    this.batchError = 'Tunggu hingga proses unggah surat selesai.';
                    return;
                }
                this.batchError = null;
                if (!this.batchDescription || this.batchDescription.trim().length < 5) {
                    this.batchError = 'Uraian kegiatan lembur minimal 5 karakter.';
                    return;
                }
                this.batchLoading = true;
                try {
                    const res = await this.$wire.createBatchSptplFromAttendances(
                        this.selectedAttendanceIds,
                        this.batchDescription.trim(),
                        this.batchSubmitImmediately || this.batchApproveImmediately,
                        this.batchApproveImmediately
                    );
                    if (res && res.ok) {
                        this.selectedAttendanceIds = [];
                        this.batchModalOpen = false;
                        this.resetSptplFile();
                    } else {
                        this.batchError = (res && res.message) ? res.message : 'Gagal menerbitkan SPTPL terpilih.';
                    }
                } catch (e) {
                    this.batchError = 'Terjadi kendala saat menerbitkan SPTPL massal.';
                } finally {
                    this.batchLoading = false;
                }
            },
            openDayModal(payload) {
                this.dayModal = payload;
                this.dayModalTab = (payload.overtime_entries && payload.overtime_entries.length > 0)
                    ? 'overtime'
                    : 'attendance';
            },
            openPhoto(url, title, subtitle) {
                if (!url) return;
                this.photoLightbox = { url, title, subtitle };
            },
            resetSptplFile() {
                this.sptplDragging = false;
                this.sptplUploading = false;
                this.sptplUploadProgress = 0;
                this.sptplFileName = null;
                this.sptplFileSizeLabel = null;
                if (this.$refs.sptplFileInput) {
                    this.$refs.sptplFileInput.value = '';
                }
                if (this.$refs.batchSptplFileInput) {
                    this.$refs.batchSptplFileInput.value = '';
                }
                if (this.$wire && typeof this.$wire.clearSptplAttachment === 'function') {
                    this.$wire.clearSptplAttachment();
                }
            },
            handleSptplFileSelect(file) {
                if (!file) return;
                this.sptplError = null;
                const allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (!allowedExt.includes(ext)) {
                    this.sptplError = 'Format lampiran surat harus berupa PDF, JPG, atau PNG.';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    this.sptplError = 'Ukuran file lampiran surat maksimal 5 MB.';
                    return;
                }
                this.sptplFileName = file.name;
                this.sptplFileSizeLabel = file.size >= 1024 * 1024
                    ? (file.size / (1024 * 1024)).toFixed(2) + ' MB'
                    : Math.max(1, Math.round(file.size / 1024)) + ' KB';
                this.sptplUploading = true;
                this.sptplUploadProgress = 10;

                this.$wire.upload(
                    'sptplAttachment',
                    file,
                    () => {
                        this.sptplUploading = false;
                        this.sptplUploadProgress = 100;
                    },
                    () => {
                        this.sptplUploading = false;
                        this.sptplUploadProgress = 0;
                        this.sptplFileName = null;
                        this.sptplFileSizeLabel = null;
                        this.sptplError = 'Gagal mengunggah file surat. Pastikan format PDF/JPG/PNG maksimal 5 MB.';
                    },
                    (event) => {
                        this.sptplUploadProgress = event.detail.progress || 0;
                    }
                );
            },
            handleSptplDrop(event) {
                this.sptplDragging = false;
                const file = event.dataTransfer?.files?.[0];
                if (file) {
                    this.handleSptplFileSelect(file);
                }
            },
            openCreateSptpl(payload) {
                this.sptplError = null;
                this.sptplLoading = false;
                this.resetSptplFile();
                this.sptplStartTime = payload.suggested_overtime_start || '17:00';
                this.sptplEndTime = payload.suggested_overtime_end || '19:00';
                const checkOutNote = payload.check_out ? ' (presensi pulang ' + payload.check_out + ' WIB)' : '';
                this.sptplDescription = (payload.user_report_description && payload.user_report_description.trim().length >= 5)
                    ? payload.user_report_description.trim()
                    : ('Pelaksanaan lembur inisiatif penyelesaian tugas operasional' + checkOutNote);
                this.sptplSubmitImmediately = true;
                this.sptplApproveImmediately = false;
                this.sptplModal = payload;
            },
            computedSptplDuration() {
                if (!this.sptplStartTime || !this.sptplEndTime) return '-';
                const [sh, sm] = this.sptplStartTime.split(':').map(Number);
                const [eh, em] = this.sptplEndTime.split(':').map(Number);
                const diff = ((eh * 60) + em) - ((sh * 60) + sm);
                if (isNaN(diff) || diff <= 0) return 'Jam selesai harus lebih akhir dari jam mulai';
                if (diff < 60) return 'Minimal 1 Jam penuh (kelipatan 1 jam)';
                const hrs = Math.floor(diff / 60);
                return hrs + ' Jam (kelipatan 1 jam)';
            },
            async submitSptplFromAttendance() {
                if (!this.sptplModal || !this.sptplModal.attendance_id) return;
                if (this.sptplUploading) {
                    this.sptplError = 'Tunggu hingga proses unggah surat selesai.';
                    return;
                }
                this.sptplError = null;
                const [sh, sm] = (this.sptplStartTime || '00:00').split(':').map(Number);
                const [eh, em] = (this.sptplEndTime || '00:00').split(':').map(Number);
                const diff = ((eh * 60) + em) - ((sh * 60) + sm);
                if (isNaN(diff) || diff < 60) {
                    this.sptplError = 'Durasi lembur minimal 1 jam penuh (kelipatan 1 jam).';
                    return;
                }
                if (!this.sptplDescription || this.sptplDescription.trim().length < 5) {
                    this.sptplError = 'Uraian kegiatan lembur minimal 5 karakter.';
                    return;
                }
                this.sptplLoading = true;
                try {
                    const res = await this.$wire.createSptplFromAttendance(
                        this.sptplModal.attendance_id,
                        this.sptplStartTime,
                        this.sptplEndTime,
                        this.sptplDescription.trim(),
                        this.sptplSubmitImmediately || this.sptplApproveImmediately,
                        this.sptplApproveImmediately
                    );
                    if (res && res.ok) {
                        this.sptplFileName = null;
                        this.sptplFileSizeLabel = null;
                        this.sptplUploadProgress = 0;
                        if (this.$refs.sptplFileInput) {
                            this.$refs.sptplFileInput.value = '';
                        }
                        this.sptplModal = null;
                        this.detailModal = null;
                        this.dayModal = null;
                    } else {
                        this.sptplError = (res && res.message) ? res.message : 'Gagal membuat SPTPL.';
                    }
                } catch (e) {
                    this.sptplError = 'Terjadi kendala saat menyimpan SPTPL. Silakan coba lagi.';
                } finally {
                    this.sptplLoading = false;
                }
            }
        }"
        @keydown.escape.window="if (photoLightbox) { photoLightbox = null } else if (batchModalOpen) { if (!batchLoading) batchModalOpen = false } else if (sptplModal) { sptplModal = null } else if (detailModal) { detailModal = null } else if (dayModal) { dayModal = null }"
    >
        {{-- Filter Bar --}}
        <div class="bg-white border border-gray-200 rounded-2xl p-4 shadow-xs">
            <form method="GET" action="{{ route('filament.admin.pages.overtime-recap-page') }}" class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wider">Periode:</span>

                    <a
                        href="{{ route('filament.admin.pages.overtime-recap-page', array_filter(['year' => $prevMonthDate->year, 'month' => $prevMonthDate->month, 'employee_id' => $selectedEmployeeId, 'filter' => $selectedFilter !== 'all' ? $selectedFilter : null])) }}"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-gray-300 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-bold"
                        title="Bulan Sebelumnya"
                    >
                        &larr;
                    </a>

                    <select name="month" onchange="this.form.submit()" class="rounded-xl border border-gray-300 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-800">
                        @foreach(\App\Models\MonthlyPeriodClosing::MONTH_NAMES as $num => $name)
                            <option value="{{ $num }}" {{ $selectedMonth === $num ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>

                    <select name="year" onchange="this.form.submit()" class="rounded-xl border border-gray-300 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-800">
                        @foreach($yearOptions as $y)
                            <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                        @endforeach
                    </select>

                    <a
                        href="{{ route('filament.admin.pages.overtime-recap-page', array_filter(['year' => $nextMonthDate->year, 'month' => $nextMonthDate->month, 'employee_id' => $selectedEmployeeId, 'filter' => $selectedFilter !== 'all' ? $selectedFilter : null])) }}"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-gray-300 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-bold"
                        title="Bulan Berikutnya"
                    >
                        &rarr;
                    </a>

                    <select name="employee_id" onchange="this.form.submit()" class="rounded-xl border border-gray-300 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-800">
                        <option value="">Semua Pegawai</option>
                        @foreach($allEmployees as $empOpt)
                            <option value="{{ $empOpt->id }}" {{ $selectedEmployeeId === $empOpt->id ? 'selected' : '' }}>
                                {{ $empOpt->full_name }} ({{ $empOpt->employee_code }})
                            </option>
                        @endforeach
                    </select>

                    <span class="text-xs font-bold text-gray-700 uppercase tracking-wider pl-1">Tampilan:</span>
                    <select name="filter" onchange="this.form.submit()" class="rounded-xl border border-[#0058A8]/40 bg-blue-50/70 px-3 py-1.5 text-xs font-bold text-[#0B2A4A]">
                        <option value="all" {{ $selectedFilter === 'all' ? 'selected' : '' }}>Semua Data Presensi &amp; Lembur</option>
                        <option value="potential" {{ $selectedFilter === 'potential' ? 'selected' : '' }}>Berpotensi Lembur ({{ $totals['potential_overtime_count'] }})</option>
                        <option value="with_letter" {{ $selectedFilter === 'with_letter' ? 'selected' : '' }}>Sudah Ada Surat (SPTPL)</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    @if($isPeriodLocked)
                        <span class="px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold">
                            Periode Terkunci (Tutup Bulan)
                        </span>
                    @endif

                    @if($masterOrder && $masterOrder->isIssued())
                        <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                            SPKL Terbit: {{ $masterOrder->letter_number }}
                        </span>
                    @elseif($masterOrder)
                        <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold">
                            Pengingat: {{ $masterOrder->letter_number }} ({{ $masterOrder->getStatusLabel() }})
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold">
                            Pengingat: SPKL {{ $recap['month_name'] }} {{ $selectedYear }} belum dibuat
                        </span>
                    @endif
                </div>
            </form>
        </div>

        {{-- Summary Cards (Waktu/Jam Kelipatan 1 Jam & Potensi Lembur) --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="bg-gradient-to-br from-white to-slate-50/90 p-4 rounded-2xl border border-[#D5E0EC] border-t-4 border-t-[#0B2A4A] shadow-sm">
                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider block">Personil Lembur</span>
                <div class="text-xl font-extrabold text-[#0B2A4A] mt-1">{{ $totals['total_employees_with_overtime'] }} <span class="text-xs font-normal text-slate-500">PPNPN</span></div>
            </div>
            <div class="bg-gradient-to-br from-white to-blue-50/80 p-4 rounded-2xl border border-blue-200/80 border-t-4 border-t-[#0058A8] shadow-sm">
                <span class="text-[10px] font-bold text-[#0058A8] uppercase tracking-wider block">Memiliki Surat Tugas (SPTPL)</span>
                <div class="text-xl font-extrabold text-[#0058A8] mt-1">{{ $totals['total_employees_with_letter'] }} <span class="text-xs font-normal text-slate-500">PPNPN</span></div>
            </div>
            <div class="bg-gradient-to-br from-white to-emerald-50/80 p-4 rounded-2xl border border-emerald-200/80 border-t-4 border-t-emerald-600 shadow-sm">
                <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider block">Jam Dengan Surat (Jenis A)</span>
                <div class="text-xl font-extrabold font-mono text-emerald-700 mt-1">{{ (int) $totals['total_hours_with_letter'] }} <span class="text-xs font-normal">Jam</span></div>
            </div>
            <div class="bg-gradient-to-br from-white to-amber-50/80 p-4 rounded-2xl border border-amber-200/80 border-t-4 border-t-[#F8B810] shadow-sm">
                <div class="flex items-center justify-between gap-1">
                    <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wider block">Berpotensi / Tanpa Surat</span>
                    <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-yellow-100 text-yellow-900">{{ $totals['potential_overtime_count'] }} Hari</span>
                </div>
                <div class="text-xl font-extrabold font-mono text-amber-700 mt-1">{{ (int) $totals['total_hours_without_letter'] }} <span class="text-xs font-normal">Jam</span></div>
            </div>
        </div>

        @if($selectedFilter === 'potential')
            @include('filament.pages.partials.overtime-attendance-recap-table')
        @endif

        {{-- Unified Matrix 1..31 with Indonesian National Calendar, Attendance IN/OUT, Photos & Instant SPTPL Creation --}}
        <div class="bg-white border border-[#D5E0EC] rounded-2xl shadow-sm overflow-hidden">
            {{-- Matrix Header & Calendar Info --}}
            <div class="px-4 py-3.5 bg-gradient-to-r from-[#091F3A] via-[#0F3566] to-[#0058A8] text-white border-b-2 border-[#F8B810] space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-extrabold text-white uppercase tracking-wider">
                            Matriks Rekapitulasi Harian &amp; Kalender Nasional Indonesia &mdash; {{ $recap['month_name'] }} {{ $selectedYear }}
                        </h3>
                        <p class="text-[11px] text-blue-100/90 mt-0.5">
                            Klik sel pegawai untuk melihat <strong class="text-white">jam presensi IN/OUT &amp; foto langsung</strong>, serta langsung <strong class="text-[#F8B810]">buatkan Surat Lembur (SPTPL)</strong> bila lembur inisiatif belum bersurat.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                        <span class="px-2.5 py-0.5 rounded-full bg-white/15 text-white border border-white/25">
                            {{ $calendarSummary['workdays_count'] }} Hari Kerja
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-red-500/90 text-white border border-red-300/60">
                            {{ $calendarSummary['national_holidays_count'] }} Libur Nasional
                        </span>
                        @if($calendarSummary['collective_leave_count'] > 0)
                            <span class="px-2.5 py-0.5 rounded-full bg-[#F8B810] text-[#091F3A]">
                                {{ $calendarSummary['collective_leave_count'] }} Cuti Bersama
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Compact Color Legend Bar --}}
            <div class="px-4 py-2 bg-[#F4F8FD] border-b border-[#D5E0EC] flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-700">
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-200 border border-emerald-500 shrink-0"></span>Hijau &mdash; Ada Surat (SPTPL)</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-blue-200 border border-blue-500 shrink-0"></span>Biru &mdash; Surat Diterbitkan Admin atas Penilaian Kinerja</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-yellow-200 border border-yellow-500 shrink-0"></span>Kuning &mdash; Tanpa Surat</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-red-100 border border-red-400 shrink-0"></span>Libur Nasional (LN)</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-orange-100 border border-orange-400 shrink-0"></span>Cuti Bersama (CB)</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-indigo-100 border border-indigo-400 shrink-0"></span>SPTPL Menunggu Persetujuan</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-50 border border-emerald-400 shrink-0"></span>Hadir (Preview IN/OUT &amp; Foto)</span>
            </div>

            {{-- Matrix Table 1..31 --}}
            <div class="overflow-x-auto">
                <table class="w-full text-[11px] text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-[10px] font-bold text-gray-700 uppercase whitespace-nowrap">
                            <th class="py-2.5 px-2.5 text-center sticky left-0 bg-gray-50 z-10">No</th>
                            <th class="py-2.5 px-3 min-w-[200px] sticky left-8 bg-gray-50 z-10 border-r border-gray-200">Nama Pegawai</th>
                            @for($d = 1; $d <= $daysInMonth; $d++)
                                @php
                                    $dayMeta = $calendarDays[$d];
                                    $isToday = $dayMeta['is_today'];
                                    $thClass = match (true) {
                                        $dayMeta['is_national_holiday'] => 'bg-red-100 text-red-700 hover:bg-red-200/80',
                                        $dayMeta['is_collective_leave'] => 'bg-orange-100 text-orange-800 hover:bg-orange-200/80',
                                        $dayMeta['is_sunday'] => 'bg-rose-50 text-red-600 hover:bg-rose-100/80',
                                        $dayMeta['is_saturday'] => 'bg-slate-100 text-rose-500 hover:bg-slate-200/80',
                                        default => 'hover:bg-blue-50/70',
                                    };
                                    $tooltip = sprintf('%s, %02d %s %d — %s (%d presensi, %d lembur)', $dayMeta['day_name'], $d, $recap['month_name'], $selectedYear, $dayMeta['day_label'], $dayMeta['attendance_employee_count'], $dayMeta['overtime_employee_count']);
                                @endphp
                                <th
                                    class="p-0 text-center min-w-[50px] border-l border-gray-100 transition {{ $thClass }} {{ $isToday ? 'ring-2 ring-inset ring-[#0058A8]' : '' }}"
                                    title="{{ $tooltip }}"
                                >
                                    <button
                                        type="button"
                                        class="w-full py-2 px-1 cursor-pointer flex flex-col items-center justify-center gap-0.5"
                                        @click="openDayModal({{ json_encode([
                                            'day' => $dayMeta['day'],
                                            'full_date' => sprintf('%s, %02d %s %d', $dayMeta['day_name'], $dayMeta['day'], $recap['month_name'], $selectedYear),
                                            'day_label' => $dayMeta['day_label'],
                                            'holiday_notes' => $dayMeta['holiday_notes'],
                                            'is_national_holiday' => $dayMeta['is_national_holiday'],
                                            'is_collective_leave' => $dayMeta['is_collective_leave'],
                                            'is_weekend' => $dayMeta['is_weekend'],
                                            'hours_with_letter' => $dayMeta['hours_with_letter'],
                                            'hours_without_letter' => $dayMeta['hours_without_letter'],
                                            'overtime_entries' => $dayMeta['overtime_entries'],
                                            'attendance_entries' => $dayMeta['attendance_entries'],
                                        ]) }})"
                                    >
                                        <span class="block text-[9px] font-semibold opacity-80 normal-case leading-none">{{ $dayMeta['day_short'] }}</span>
                                        <span class="block text-[11px] font-extrabold leading-tight">{{ $d }}</span>
                                        @if($dayMeta['is_national_holiday'])
                                            <span class="px-1 rounded bg-red-600 text-white text-[7px] font-extrabold leading-tight">LN</span>
                                        @elseif($dayMeta['is_collective_leave'])
                                            <span class="px-1 rounded bg-orange-500 text-white text-[7px] font-extrabold leading-tight">CB</span>
                                        @elseif($isToday)
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#0058A8]"></span>
                                        @endif
                                    </button>
                                </th>
                            @endfor
                            <th class="py-2.5 px-2 text-right bg-blue-50/70 text-blue-900">Hari Kerja</th>
                            <th class="py-2.5 px-2 text-right bg-rose-50/70 text-rose-900">Hari Libur</th>
                            <th class="py-2.5 px-2 text-right bg-emerald-50/70 text-emerald-900">Dengan Surat</th>
                            <th class="py-2.5 px-2 text-right bg-amber-50/70 text-amber-900">Tanpa Surat</th>
                            <th class="py-2.5 px-3">Status Surat Tugas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @php $rowNo = 1; @endphp
                        @forelse($filteredItems as $row)
                            @php
                                $nameParts = preg_split('/\s+/', trim((string) $row['name'])) ?: [(string) $row['name']];
                                $initials = count($nameParts) >= 2
                                    ? strtoupper(substr($nameParts[0], 0, 1).substr($nameParts[1], 0, 1))
                                    : strtoupper(substr((string) $row['name'], 0, 2));
                            @endphp
                            <tr class="hover:bg-gray-50/70">
                                <td class="py-2 px-2.5 text-center text-gray-400 font-mono sticky left-0 bg-white">{{ $rowNo++ }}</td>
                                <td class="py-2 px-3 sticky left-8 bg-white border-r border-gray-100">
                                    <div class="flex items-center gap-2">
                                        @if(! empty($row['photo_url']))
                                            <img
                                                src="{{ $row['photo_url'] }}"
                                                alt="{{ $row['name'] }}"
                                                class="w-7 h-7 rounded-full object-cover ring-1 ring-gray-200 shrink-0 cursor-pointer"
                                                @click="openPhoto('{{ $row['photo_url'] }}', {{ json_encode($row['name']) }}, 'Foto Profil • {{ $row['position_name'] }}')"
                                            >
                                        @else
                                            <div class="w-7 h-7 rounded-full bg-[#0B2A4A] text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                                                {{ $initials }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-bold text-gray-900 leading-tight truncate">{{ $row['name'] }}</div>
                                            <div class="text-[9px] text-gray-500 font-mono truncate">{{ $row['position_name'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                @for($d = 1; $d <= $daysInMonth; $d++)
                                    @php
                                        $cell = $row['days'][$d];
                                        $dayMeta = $calendarDays[$d];
                                        $hasOvertime = $cell['total_hours'] > 0;
                                        $hasAttendance = (bool) ($cell['has_attendance'] ?? false);
                                        $pendingReq = $cell['pending_request'] ?? null;
                                        $hasPhotos = ! empty($cell['attendance_check_in_photo']) || ! empty($cell['attendance_check_out_photo']);
                                        $isInteractive = $hasOvertime || $hasAttendance || $pendingReq !== null;

                                        $attendanceState = $cell['attendance_state'] ?? null;
                                        $cellBg = match (true) {
                                            $cell['status'] === 'ADMIN_ISSUED' => 'bg-blue-200 text-blue-950 font-bold hover:bg-blue-300 cursor-pointer',
                                            $cell['status'] === 'WITH_LETTER' || $cell['status'] === 'PARTIAL' => 'bg-emerald-200 text-emerald-950 font-bold hover:bg-emerald-300 cursor-pointer',
                                            $pendingReq !== null => 'bg-indigo-100 text-indigo-900 font-bold hover:bg-indigo-200 cursor-pointer',
                                            $cell['status'] === 'WITHOUT_LETTER' => 'bg-yellow-200 text-yellow-950 font-bold hover:bg-yellow-300 cursor-pointer',
                                            $hasAttendance && $attendanceState === 'late' => 'bg-rose-50/90 text-rose-700 hover:bg-rose-100 cursor-pointer',
                                            $hasAttendance && $attendanceState === 'tolerance' => 'bg-amber-50/90 text-amber-800 hover:bg-amber-100 cursor-pointer',
                                            $hasAttendance => 'bg-emerald-50/80 text-emerald-800 hover:bg-emerald-100 cursor-pointer',
                                            $dayMeta['is_national_holiday'] => 'bg-red-50/70 text-red-300',
                                            $dayMeta['is_collective_leave'] => 'bg-orange-50/60 text-orange-300',
                                            $dayMeta['is_weekend'] => 'bg-rose-50/40 text-gray-300',
                                            default => 'text-gray-300',
                                        };
                                        $inTimeColor = match ($attendanceState) {
                                            'late' => 'text-rose-700',
                                            'tolerance' => 'text-amber-700',
                                            default => 'text-emerald-700',
                                        };

                                        $cellTooltip = sprintf('%s, %02d %s %d — %s', $dayMeta['day_name'], $d, $recap['month_name'], $selectedYear, $dayMeta['day_label']);
                                        if ($hasAttendance) {
                                            $cellTooltip .= sprintf(' | IN: %s • OUT: %s', $cell['attendance_check_in'] ?? '-', $cell['attendance_check_out'] ?? '-');
                                        }
                                        if ($pendingReq !== null) {
                                            $cellTooltip .= sprintf(' | %s (%s)', $pendingReq['code'], $pendingReq['status_label']);
                                        }
                                    @endphp
                                    <td class="p-0 text-center font-mono border-l border-gray-50 transition {{ $cellBg }}" title="{{ $cellTooltip }}">
                                        @if($isInteractive)
                                            <button
                                                type="button"
                                                class="w-full py-1.5 px-1 flex flex-col items-center justify-center gap-0.5 cursor-pointer"
                                                @click="detailModal = {{ json_encode([
                                                    'employee_id' => $row['employee_id'],
                                                    'name' => $row['name'],
                                                    'position_name' => $row['position_name'],
                                                    'photo_url' => $row['photo_url'] ?? null,
                                                    'initials' => $initials,
                                                    'date' => sprintf('%s, %02d %s %d', $dayMeta['day_name'], $d, $recap['month_name'], $selectedYear),
                                                    'day_type' => $dayMeta['day_label'],
                                                    'is_national_holiday' => $dayMeta['is_national_holiday'],
                                                    'is_collective_leave' => $dayMeta['is_collective_leave'],
                                                    'is_weekend' => $dayMeta['is_weekend'],
                                                    'status' => $cell['status'],
                                                    'hours_with_letter' => $cell['hours_with_letter'],
                                                    'hours_without_letter' => $cell['hours_without_letter'],
                                                    'total_hours' => $cell['total_hours'],
                                                    'letters' => $cell['letters'],
                                                    'descriptions' => $cell['descriptions'],
                                                    'approved_sptpl_id' => $cell['approved_sptpl_id'] ?? null,
                                                    'pending_request' => $pendingReq,
                                                    'has_attendance' => $hasAttendance,
                                                    'attendance_id' => $cell['attendance_id'] ?? null,
                                                    'attendance_status' => $cell['attendance_status'] ?? null,
                                                    'late_minutes' => $cell['attendance_late_minutes'] ?? 0,
                                                    'is_fallback' => $cell['attendance_is_fallback'] ?? false,
                                                    'check_in' => $cell['attendance_check_in'],
                                                    'check_out' => $cell['attendance_check_out'],
                                                    'check_in_photo' => $cell['attendance_check_in_photo'] ?? null,
                                                    'check_out_photo' => $cell['attendance_check_out_photo'] ?? null,
                                                    'check_in_distance' => $cell['attendance_check_in_distance'] ?? null,
                                                    'check_out_distance' => $cell['attendance_check_out_distance'] ?? null,
                                                    'attendance_notes' => $cell['attendance_notes'] ?? null,
                                                    'suggested_overtime_start' => $cell['suggested_overtime_start'] ?? '17:00',
                                                    'suggested_overtime_end' => $cell['suggested_overtime_end'] ?? '19:00',
                                                ]) }}"
                                            >
                                                @if($hasOvertime)
                                                    <span class="text-[11px] font-extrabold leading-none">{{ (int) $cell['total_hours'] }}j</span>
                                                    @if($cell['attendance_check_in'])
                                                        <span class="text-[8px] font-semibold leading-tight opacity-85">
                                                            {{ $cell['attendance_check_in'] }}
                                                        </span>
                                                        <span class="text-[8px] font-medium leading-tight opacity-70">
                                                            {{ $cell['attendance_check_out'] ?? '--:--' }}
                                                        </span>
                                                    @elseif($pendingReq !== null)
                                                        <span class="text-[7px] font-extrabold leading-none text-indigo-700">PROSES</span>
                                                    @endif
                                                @elseif($pendingReq !== null)
                                                    <span class="text-[8px] font-extrabold leading-none text-indigo-800">SPTPL</span>
                                                    @if($cell['attendance_check_in'])
                                                        <span class="text-[8px] font-semibold leading-tight text-indigo-900">{{ $cell['attendance_check_in'] }}</span>
                                                        <span class="text-[8px] font-medium leading-tight text-indigo-700/80">{{ $cell['attendance_check_out'] ?? '--:--' }}</span>
                                                    @else
                                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                                    @endif
                                                @elseif($cell['attendance_check_in'])
                                                    <span class="text-[9.5px] font-extrabold leading-tight {{ $inTimeColor }}">
                                                        {{ $cell['attendance_check_in'] }}
                                                    </span>
                                                    <span class="text-[8.5px] font-medium leading-tight text-slate-500">
                                                        {{ $cell['attendance_check_out'] ?? '--:--' }}
                                                    </span>
                                                @else
                                                    <span class="text-[10px] font-bold leading-none">•</span>
                                                @endif
                                            </button>
                                        @else
                                            <span class="block py-1.5 px-1">-</span>
                                        @endif
                                    </td>
                                @endfor
                                <td class="py-2 px-2 text-right font-mono font-semibold">{{ (int) $row['workday_hours'] }} j</td>
                                <td class="py-2 px-2 text-right font-mono font-semibold">{{ (int) $row['holiday_hours'] }} j</td>
                                <td class="py-2 px-2 text-right font-mono font-bold text-emerald-700">{{ (int) $row['hours_with_letter'] }} j</td>
                                <td class="py-2 px-2 text-right font-mono font-bold text-amber-700">{{ (int) $row['hours_without_letter'] }} j</td>
                                <td class="py-2 px-3 whitespace-nowrap">
                                    @if($row['has_overtime_letter'])
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            Ada Surat ({{ implode(', ', $row['letter_numbers']) }})
                                        </span>
                                    @elseif($row['hours_without_letter'] > 0)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            Tanpa Surat
                                        </span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $daysInMonth + 7 }}" class="py-8 text-center text-gray-400">
                                    Belum ada data pegawai aktif.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Integrated Compact National Holiday & Collective Leave Strip --}}
            <div class="px-4 py-3 border-t border-gray-200 bg-gray-50/70 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold text-gray-700 uppercase tracking-wider">
                        Keterangan Tanggal Merah &amp; Cuti Bersama ({{ $recap['month_name'] }} {{ $selectedYear }})
                    </span>
                    <span class="text-[10px] font-semibold text-gray-500">
                        {{ count($monthHolidays) > 0 ? count($monthHolidays).' Hari Terdaftar (SKB 3 Menteri)' : 'Hanya libur akhir pekan (Sabtu & Minggu)' }}
                    </span>
                </div>

                @if(count($monthHolidays) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach($monthHolidays as $hol)
                            @php $dayMeta = $calendarDays[$hol['day']]; @endphp
                            <button
                                type="button"
                                @click="openDayModal({{ json_encode([
                                    'day' => $dayMeta['day'],
                                    'full_date' => sprintf('%s, %02d %s %d', $dayMeta['day_name'], $dayMeta['day'], $recap['month_name'], $selectedYear),
                                    'day_label' => $dayMeta['day_label'],
                                    'holiday_notes' => $dayMeta['holiday_notes'],
                                    'is_national_holiday' => $dayMeta['is_national_holiday'],
                                    'is_collective_leave' => $dayMeta['is_collective_leave'],
                                    'is_weekend' => $dayMeta['is_weekend'],
                                    'hours_with_letter' => $dayMeta['hours_with_letter'],
                                    'hours_without_letter' => $dayMeta['hours_without_letter'],
                                    'overtime_entries' => $dayMeta['overtime_entries'],
                                    'attendance_entries' => $dayMeta['attendance_entries'],
                                ]) }})"
                                class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-xl border text-left transition cursor-pointer {{ $hol['is_national_holiday'] ? 'bg-red-50 border-red-200 hover:bg-red-100/80' : 'bg-orange-50 border-orange-200 hover:bg-orange-100/80' }}"
                            >
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold shrink-0 {{ $hol['is_national_holiday'] ? 'bg-red-600 text-white' : 'bg-orange-500 text-white' }}">
                                    {{ $hol['is_national_holiday'] ? 'LN' : 'CB' }}
                                </span>
                                <span class="text-[11px] font-extrabold {{ $hol['is_national_holiday'] ? 'text-red-700' : 'text-orange-800' }}">
                                    {{ $hol['day_name'] }}, {{ $hol['day'] }} {{ $recap['month_name'] }}
                                </span>
                                <span class="text-[11px] font-semibold text-gray-800">
                                    &mdash; {{ $hol['name'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <p class="text-[11px] text-gray-500">
                        Tidak ada Hari Libur Nasional maupun Cuti Bersama pada bulan {{ $recap['month_name'] }} {{ $selectedYear }} (hanya libur akhir pekan Sabtu &amp; Minggu).
                    </p>
                @endif
            </div>
        </div>

        @if($selectedFilter !== 'potential')
            @include('filament.pages.partials.overtime-attendance-recap-table')
        @endif

        {{-- Interactive Batch Modal: Create SPTPLs for Selected Potential Overtime Employees --}}
        <div
            x-show="batchModalOpen"
            x-cloak
            style="display: none;"
            class="fixed inset-0 z-[56] flex items-center justify-center bg-black/60 p-4"
            @click.self="if (!batchLoading) batchModalOpen = false"
        >
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto p-5 space-y-3.5 text-xs">
                <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-2.5">
                    <div>
                        <h4 class="font-extrabold text-gray-900 text-sm">Terbitkan SPTPL Terpilih</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">
                            Konversi <strong class="text-[#0058A8]" x-text="selectedAttendanceIds.length"></strong> data pegawai berpotensi lembur (kelipatan 1 jam penuh)
                        </p>
                    </div>
                    <button type="button" @click="if (!batchLoading) batchModalOpen = false" class="text-gray-400 hover:text-gray-700 font-bold cursor-pointer">✕</button>
                </div>

                <div x-show="batchError" class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-2.5 text-[11px] font-semibold" x-text="batchError"></div>

                <div>
                    <label class="block text-[11px] font-bold text-gray-700 mb-1">Uraian Kegiatan Lembur <span class="text-rose-500">*</span></label>
                    <textarea
                        rows="3"
                        x-model="batchDescription"
                        placeholder="Tuliskan uraian kegiatan lembur..."
                        class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs focus:border-[#0058A8] focus:ring-[#0058A8]"
                    ></textarea>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-gray-700">
                        Unggah Surat Lembur / Lampiran <span class="text-gray-400 font-normal">(Opsional &bull; PDF, JPG, PNG maks. 5 MB)</span>
                    </label>
                    <input
                        type="file"
                        x-ref="batchSptplFileInput"
                        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                        class="hidden"
                        @change="if ($event.target.files[0]) handleSptplFileSelect($event.target.files[0])"
                    >
                    <div
                        x-show="!sptplFileName"
                        @click="$refs.batchSptplFileInput.click()"
                        @dragover.prevent="sptplDragging = true"
                        @dragleave.prevent="sptplDragging = false"
                        @drop.prevent="handleSptplDrop($event)"
                        :class="sptplDragging ? 'border-[#0058A8] bg-blue-50/80 ring-2 ring-[#0058A8]/20' : 'border-gray-300 bg-gray-50/60 hover:border-[#0058A8]/60 hover:bg-blue-50/30'"
                        class="rounded-xl border-2 border-dashed px-4 py-4 text-center transition cursor-pointer select-none"
                    >
                        <p class="text-xs text-gray-600">
                            Drag &amp; Drop your files or <span class="font-bold text-[#0058A8] underline">Browse</span>
                        </p>
                    </div>
                    <div x-show="sptplFileName" x-cloak class="rounded-xl border border-blue-200 bg-blue-50/60 px-3 py-2 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold text-gray-900 truncate" x-text="sptplFileName"></p>
                            <p class="text-[10px] text-gray-500" x-text="sptplUploading ? 'Mengunggah (' + sptplUploadProgress + '%)...' : (sptplFileSizeLabel + ' • Siap dilampirkan')"></p>
                        </div>
                        <button type="button" @click="resetSptplFile()" class="text-gray-400 hover:text-rose-600 font-bold px-1.5 cursor-pointer">✕</button>
                    </div>
                </div>

                <label class="flex items-start gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                    <input type="checkbox" x-model="batchSubmitImmediately" class="mt-0.5 rounded border-gray-300 text-[#0058A8] focus:ring-[#0058A8]">
                    <span class="text-[11px] text-gray-700 leading-snug">
                        <strong>Langsung ajukan ke Atasan</strong> untuk persetujuan &amp; penerbitan nomor SPTPL.
                    </span>
                </label>

                @if($canApproveDirectly)
                    <label class="flex items-start gap-2 p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200 cursor-pointer">
                        <input type="checkbox" x-model="batchApproveImmediately" @change="if (batchApproveImmediately) batchSubmitImmediately = true" class="mt-0.5 rounded border-emerald-400 text-emerald-700 focus:ring-emerald-600">
                        <span class="text-[11px] text-emerald-950 leading-snug">
                            <strong>Langsung setujui &amp; terbitkan nomor SPTPL</strong> (siap cetak Bundel PDF).
                        </span>
                    </label>
                @endif

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button
                        type="button"
                        @click="if (!batchLoading) batchModalOpen = false"
                        :disabled="batchLoading"
                        class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-gray-700 cursor-pointer disabled:opacity-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitBatchSptpl()"
                        :disabled="batchLoading || sptplUploading"
                        class="px-4 py-2 rounded-xl bg-[#0058A8] hover:bg-blue-800 text-white font-bold shadow-xs cursor-pointer disabled:opacity-50"
                    >
                        <span x-show="!batchLoading && !sptplUploading" x-text="batchApproveImmediately ? 'Terbitkan & Setujui SPTPL' : (batchSubmitImmediately ? 'Terbitkan & Ajukan SPTPL' : 'Simpan Draf SPTPL')"></span>
                        <span x-show="sptplUploading">Mengunggah Surat...</span>
                        <span x-show="batchLoading">Memproses...</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Calendar Day Detail Modal (Header / Holiday Chip Click) --}}
        <div
            x-show="dayModal !== null"
            x-cloak
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="dayModal = null"
        >
            <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full p-5 space-y-3.5 text-xs max-h-[90vh] flex flex-col">
                <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-2.5 shrink-0">
                    <div>
                        <h4 class="font-extrabold text-gray-900 text-sm" x-text="dayModal?.full_date"></h4>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="dayModal?.is_national_holiday
                                    ? 'bg-red-100 text-red-700 border border-red-200'
                                    : (dayModal?.is_collective_leave
                                        ? 'bg-orange-100 text-orange-800 border border-orange-200'
                                        : (dayModal?.is_weekend
                                            ? 'bg-rose-50 text-rose-700 border border-rose-200'
                                            : 'bg-blue-50 text-[#0058A8] border border-blue-200'))"
                                x-text="dayModal?.day_label"
                            ></span>
                        </div>
                        <p class="text-[11px] text-gray-500 mt-1" x-show="dayModal?.holiday_notes" x-text="dayModal?.holiday_notes"></p>
                    </div>
                    <button type="button" @click="dayModal = null" class="text-gray-400 hover:text-gray-700 font-bold cursor-pointer">✕</button>
                </div>

                {{-- Tabs: Lembur vs Semua Presensi & Foto --}}
                <div class="flex items-center justify-between gap-2 shrink-0">
                    <div class="inline-flex rounded-xl border border-gray-200 bg-gray-50 p-0.5 text-[11px] font-bold">
                        <button
                            type="button"
                            @click="dayModalTab = 'overtime'"
                            :class="dayModalTab === 'overtime' ? 'bg-white text-[#0058A8] shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                            class="px-3 py-1.5 rounded-lg transition cursor-pointer"
                        >
                            Lembur (<span x-text="dayModal?.overtime_entries?.length ?? 0"></span>)
                        </button>
                        <button
                            type="button"
                            @click="dayModalTab = 'attendance'"
                            :class="dayModalTab === 'attendance' ? 'bg-white text-[#0058A8] shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                            class="px-3 py-1.5 rounded-lg transition cursor-pointer"
                        >
                            Presensi IN/OUT &amp; Foto (<span x-text="dayModal?.attendance_entries?.length ?? 0"></span>)
                        </button>
                    </div>

                    <div class="flex items-center gap-2 text-[11px] font-mono">
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold" x-text="'Surat: ' + (dayModal?.hours_with_letter ?? 0) + 'j'"></span>
                        <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 font-bold" x-text="'Non-ST: ' + (dayModal?.hours_without_letter ?? 0) + 'j'"></span>
                    </div>
                </div>

                {{-- Entries List --}}
                <div class="space-y-2.5 overflow-y-auto pr-1 flex-1">
                    <template x-if="dayModalTab === 'overtime' && (!dayModal?.overtime_entries || dayModal.overtime_entries.length === 0)">
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 text-center text-gray-500">
                            Tidak ada catatan lembur pada tanggal ini.
                        </div>
                    </template>

                    <template x-if="dayModalTab === 'attendance' && (!dayModal?.attendance_entries || dayModal.attendance_entries.length === 0)">
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 text-center text-gray-500">
                            Belum ada data presensi tercatat pada tanggal ini.
                        </div>
                    </template>

                    <template x-for="entry in (dayModalTab === 'overtime' ? (dayModal?.overtime_entries || []) : (dayModal?.attendance_entries || []))" :key="dayModalTab + '-' + entry.employee_id">
                        <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <template x-if="entry.photo_url">
                                        <img :src="entry.photo_url" :alt="entry.name" class="w-8 h-8 rounded-full object-cover ring-1 ring-gray-200 shrink-0">
                                    </template>
                                    <template x-if="!entry.photo_url">
                                        <div class="w-8 h-8 rounded-full bg-[#0B2A4A] text-white text-[10px] font-bold flex items-center justify-center shrink-0" x-text="(entry.name || '?').slice(0, 2).toUpperCase()"></div>
                                    </template>
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-900 truncate" x-text="entry.name"></div>
                                        <div class="text-[10px] text-gray-500 truncate" x-text="entry.position_name"></div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    <span x-show="entry.attendance_status" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200" x-text="entry.attendance_status"></span>
                                    <span x-show="entry.total_hours > 0" class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-100 text-emerald-900" x-text="entry.total_hours + ' Jam Lembur'"></span>

                                    @if($canCreateSptpl && ! $isPeriodLocked)
                                        <template x-if="entry.attendance_id && entry.hours_with_letter <= 0 && !entry.pending_request">
                                            <button
                                                type="button"
                                                @click="openCreateSptpl({
                                                    attendance_id: entry.attendance_id,
                                                    name: entry.name,
                                                    position_name: entry.position_name,
                                                    date: dayModal?.full_date,
                                                    check_in: entry.check_in,
                                                    check_out: entry.check_out,
                                                    suggested_overtime_start: entry.suggested_overtime_start,
                                                    suggested_overtime_end: entry.suggested_overtime_end,
                                                })"
                                                class="px-2.5 py-1 rounded-lg bg-[#0058A8] hover:bg-blue-800 text-white text-[10px] font-bold transition cursor-pointer"
                                            >
                                                + Buatkan SPTPL
                                            </button>
                                        </template>
                                    @endif

                                    <template x-if="entry.pending_request">
                                        <a
                                            :href="'{{ $sptplBaseViewUrl }}/' + entry.pending_request.id"
                                            class="px-2 py-0.5 rounded-lg bg-indigo-100 hover:bg-indigo-200 text-indigo-900 text-[10px] font-bold"
                                            x-text="entry.pending_request.code + ' (' + entry.pending_request.status_label + ')'"
                                        ></a>
                                    </template>
                                </div>
                            </div>

                            {{-- Direct IN / OUT Timestamps & Photo Thumbnails --}}
                            <div class="grid grid-cols-2 gap-2.5">
                                <div class="bg-white rounded-xl border border-gray-200 p-2 space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-emerald-700 uppercase">Masuk (IN)</span>
                                        <span class="font-mono font-extrabold text-gray-900" x-text="entry.check_in ? entry.check_in + ' WIB' : '-'"></span>
                                    </div>
                                    <template x-if="entry.check_in_photo">
                                        <button
                                            type="button"
                                            @click="openPhoto(entry.check_in_photo, entry.name + ' — Foto Masuk (IN)', (dayModal?.full_date || '') + ' • Pukul ' + (entry.check_in || '-') + ' WIB')"
                                            class="block w-full relative group overflow-hidden rounded-lg border border-gray-200 cursor-pointer"
                                        >
                                            <img :src="entry.check_in_photo" alt="Foto Check-In" class="w-full h-24 object-cover group-hover:scale-105 transition">
                                            <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-black/65 text-white text-[9px] font-semibold">Perbesar</span>
                                        </button>
                                    </template>
                                    <template x-if="!entry.check_in_photo">
                                        <div class="h-16 rounded-lg bg-gray-100/80 border border-dashed border-gray-200 flex items-center justify-center text-[10px] text-gray-400">
                                            Tidak ada foto masuk
                                        </div>
                                    </template>
                                </div>

                                <div class="bg-white rounded-xl border border-gray-200 p-2 space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-[#0058A8] uppercase">Pulang (OUT)</span>
                                        <span class="font-mono font-extrabold text-gray-900" x-text="entry.check_out ? entry.check_out + ' WIB' : 'Belum Pulang'"></span>
                                    </div>
                                    <template x-if="entry.check_out_photo">
                                        <button
                                            type="button"
                                            @click="openPhoto(entry.check_out_photo, entry.name + ' — Foto Pulang (OUT)', (dayModal?.full_date || '') + ' • Pukul ' + (entry.check_out || '-') + ' WIB')"
                                            class="block w-full relative group overflow-hidden rounded-lg border border-gray-200 cursor-pointer"
                                        >
                                            <img :src="entry.check_out_photo" alt="Foto Check-Out" class="w-full h-24 object-cover group-hover:scale-105 transition">
                                            <span class="absolute bottom-1 right-1 px-1.5 py-0.5 rounded bg-black/65 text-white text-[9px] font-semibold">Perbesar</span>
                                        </button>
                                    </template>
                                    <template x-if="!entry.check_out_photo">
                                        <div class="h-16 rounded-lg bg-gray-100/80 border border-dashed border-gray-200 flex items-center justify-center text-[10px] text-gray-400">
                                            Tidak ada foto pulang
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="text-[11px] font-mono font-bold text-emerald-700" x-show="entry.letters && entry.letters.length > 0" x-text="'SPTPL: ' + entry.letters.join(', ')"></div>
                            <ul class="list-disc list-inside text-[11px] text-gray-700 space-y-0.5" x-show="entry.descriptions && entry.descriptions.length > 0">
                                <template x-for="desc in entry.descriptions" :key="desc">
                                    <li x-text="desc"></li>
                                </template>
                            </ul>
                        </div>
                    </template>
                </div>

                <button type="button" @click="dayModal = null" class="w-full py-2 bg-gray-100 hover:bg-gray-200 rounded-xl font-bold text-gray-700 cursor-pointer shrink-0">
                    Tutup
                </button>
            </div>
        </div>

        {{-- Cell Detail Modal (Employee Attendance IN/OUT Photos + Overtime Details + Instant SPTPL Action) --}}
        <div
            x-show="detailModal !== null"
            x-cloak
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            @click.self="detailModal = null"
        >
            <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-5 space-y-3.5 text-xs max-h-[90vh] overflow-y-auto">
                {{-- Modal Header with Avatar & Date --}}
                <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <template x-if="detailModal?.photo_url">
                            <img :src="detailModal.photo_url" :alt="detailModal.name" class="w-10 h-10 rounded-full object-cover ring-2 ring-[#0058A8]/20 shrink-0">
                        </template>
                        <template x-if="!detailModal?.photo_url">
                            <div class="w-10 h-10 rounded-full bg-[#0B2A4A] text-white text-xs font-bold flex items-center justify-center shrink-0" x-text="detailModal?.initials || '?'"></div>
                        </template>
                        <div class="min-w-0">
                            <h4 class="font-extrabold text-gray-900 text-sm truncate" x-text="detailModal?.name"></h4>
                            <p class="text-[11px] text-gray-500" x-text="detailModal?.date"></p>
                            <span
                                class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="detailModal?.is_national_holiday
                                    ? 'bg-red-100 text-red-700'
                                    : (detailModal?.is_collective_leave
                                        ? 'bg-orange-100 text-orange-800'
                                        : (detailModal?.is_weekend
                                            ? 'bg-rose-50 text-rose-700'
                                            : 'bg-gray-100 text-gray-700'))"
                                x-text="detailModal?.day_type"
                            ></span>
                        </div>
                    </div>
                    <button type="button" @click="detailModal = null" class="text-gray-400 hover:text-gray-700 font-bold cursor-pointer">✕</button>
                </div>

                {{-- Attendance IN/OUT Photo Cards --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-extrabold text-gray-600 uppercase tracking-wider">Bukti Presensi Masuk &amp; Pulang</span>
                        <div class="flex items-center gap-1.5">
                            <span x-show="detailModal?.attendance_status" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-800 border border-sky-200" x-text="detailModal?.attendance_status"></span>
                            <span x-show="detailModal?.is_fallback" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Fallback</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        {{-- Check-In Card --}}
                        <div class="bg-gray-50 p-2.5 rounded-xl border border-gray-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-extrabold text-emerald-700 uppercase">Presensi Masuk (IN)</span>
                                <span class="font-mono font-extrabold text-gray-900" x-text="detailModal?.check_in ? detailModal.check_in + ' WIB' : '-'"></span>
                            </div>

                            <template x-if="detailModal?.check_in_photo">
                                <button
                                    type="button"
                                    @click="openPhoto(detailModal.check_in_photo, detailModal.name + ' — Presensi Masuk (IN)', detailModal.date + ' • Pukul ' + (detailModal.check_in || '-') + ' WIB')"
                                    class="block w-full relative group overflow-hidden rounded-xl border border-gray-200 cursor-pointer bg-white"
                                >
                                    <img :src="detailModal.check_in_photo" alt="Foto Presensi Masuk" class="w-full h-36 object-cover group-hover:scale-105 transition">
                                    <span class="absolute bottom-1.5 right-1.5 px-2 py-0.5 rounded-lg bg-black/65 text-white text-[10px] font-semibold">Klik Perbesar</span>
                                </button>
                            </template>
                            <template x-if="!detailModal?.check_in_photo">
                                <div class="h-36 rounded-xl bg-white border border-dashed border-gray-300 flex flex-col items-center justify-center text-gray-400 text-[11px] gap-1">
                                    <span>Belum ada foto masuk</span>
                                </div>
                            </template>

                            <div class="flex items-center justify-between text-[10px] text-gray-500">
                                <span x-show="detailModal?.check_in_distance !== null && detailModal?.check_in_distance !== undefined" x-text="'Jarak: ' + detailModal.check_in_distance + ' m'"></span>
                                <span x-show="detailModal?.late_minutes > 0" class="font-bold text-rose-600" x-text="'Terlambat ' + detailModal.late_minutes + ' m'"></span>
                            </div>
                        </div>

                        {{-- Check-Out Card --}}
                        <div class="bg-gray-50 p-2.5 rounded-xl border border-gray-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-extrabold text-[#0058A8] uppercase">Presensi Pulang (OUT)</span>
                                <span class="font-mono font-extrabold text-gray-900" x-text="detailModal?.check_out ? detailModal.check_out + ' WIB' : 'Belum Pulang'"></span>
                            </div>

                            <template x-if="detailModal?.check_out_photo">
                                <button
                                    type="button"
                                    @click="openPhoto(detailModal.check_out_photo, detailModal.name + ' — Presensi Pulang (OUT)', detailModal.date + ' • Pukul ' + (detailModal.check_out || '-') + ' WIB')"
                                    class="block w-full relative group overflow-hidden rounded-xl border border-gray-200 cursor-pointer bg-white"
                                >
                                    <img :src="detailModal.check_out_photo" alt="Foto Presensi Pulang" class="w-full h-36 object-cover group-hover:scale-105 transition">
                                    <span class="absolute bottom-1.5 right-1.5 px-2 py-0.5 rounded-lg bg-black/65 text-white text-[10px] font-semibold">Klik Perbesar</span>
                                </button>
                            </template>
                            <template x-if="!detailModal?.check_out_photo">
                                <div class="h-36 rounded-xl bg-white border border-dashed border-gray-300 flex flex-col items-center justify-center text-gray-400 text-[11px] gap-1">
                                    <span>Belum ada foto pulang</span>
                                </div>
                            </template>

                            <div class="flex items-center justify-between text-[10px] text-gray-500">
                                <span x-show="detailModal?.check_out_distance !== null && detailModal?.check_out_distance !== undefined" x-text="'Jarak: ' + detailModal.check_out_distance + ' m'"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Overtime Summary Section --}}
                <div class="grid grid-cols-2 gap-2" x-show="(detailModal?.total_hours ?? 0) > 0">
                    <div class="bg-emerald-50 p-2.5 rounded-xl border border-emerald-100">
                        <span class="text-[10px] text-emerald-700 block">Jam Dengan Surat (SPTPL)</span>
                        <span class="font-bold font-mono text-emerald-900" x-text="(detailModal?.hours_with_letter ?? 0) + ' Jam'"></span>
                    </div>
                    <div class="bg-amber-50 p-2.5 rounded-xl border border-amber-100">
                        <span class="text-[10px] text-amber-700 block">Jam Tanpa Surat</span>
                        <span class="font-bold font-mono text-amber-900" x-text="(detailModal?.hours_without_letter ?? 0) + ' Jam'"></span>
                    </div>
                </div>

                {{-- Existing Approved SPTPL Link --}}
                <div class="flex items-center justify-between gap-2 bg-emerald-50 border border-emerald-200 rounded-xl p-2.5" x-show="detailModal?.letters?.length > 0">
                    <div>
                        <span class="text-[10px] font-bold text-emerald-700 uppercase block">Nomor SPTPL Terbit</span>
                        <div class="font-mono font-bold text-[#0058A8]" x-text="detailModal?.letters?.join(', ')"></div>
                    </div>
                    <template x-if="detailModal?.approved_sptpl_id">
                        <a
                            :href="'{{ $sptplBaseViewUrl }}/' + detailModal.approved_sptpl_id"
                            class="px-2.5 py-1.5 rounded-lg bg-[#0058A8] text-white text-[11px] font-bold hover:bg-blue-800 transition shrink-0"
                        >
                            Lihat SPTPL &rarr;
                        </a>
                    </template>
                </div>

                {{-- Existing Pending SPTPL Notice --}}
                <div class="flex items-center justify-between gap-2 bg-indigo-50 border border-indigo-200 rounded-xl p-2.5" x-show="detailModal?.pending_request">
                    <div>
                        <span class="text-[10px] font-bold text-indigo-700 uppercase block">Pengajuan SPTPL Aktif</span>
                        <div class="font-mono font-bold text-indigo-950" x-text="(detailModal?.pending_request?.code || '') + ' (' + (detailModal?.pending_request?.status_label || '') + ')'"></div>
                    </div>
                    <a
                        :href="'{{ $sptplBaseViewUrl }}/' + (detailModal?.pending_request?.id || '')"
                        class="px-2.5 py-1.5 rounded-lg bg-indigo-600 text-white text-[11px] font-bold hover:bg-indigo-700 transition shrink-0"
                    >
                        Buka Pengajuan &rarr;
                    </a>
                </div>

                {{-- Direct Action: Create SPTPL for Initiative Overtime Without Letter --}}
                @if($canCreateSptpl && ! $isPeriodLocked)
                    <template x-if="detailModal?.attendance_id && (detailModal?.hours_with_letter ?? 0) <= 0 && !detailModal?.pending_request">
                        <div class="p-3 rounded-xl border space-y-2" :class="(detailModal?.hours_without_letter ?? 0) > 0 ? 'bg-amber-50/80 border-amber-300' : 'bg-blue-50/60 border-blue-200'">
                            <div class="space-y-0.5">
                                <p class="text-[11px] font-extrabold" :class="(detailModal?.hours_without_letter ?? 0) > 0 ? 'text-amber-900' : 'text-blue-950'">
                                    <span x-show="(detailModal?.hours_without_letter ?? 0) > 0">Terdeteksi Lembur Inisiatif Tanpa Surat Tugas</span>
                                    <span x-show="(detailModal?.hours_without_letter ?? 0) <= 0">Belum Ada Surat Tugas Lembur (SPTPL)</span>
                                </p>
                                <p class="text-[11px] leading-relaxed" :class="(detailModal?.hours_without_letter ?? 0) > 0 ? 'text-amber-800' : 'text-blue-800'">
                                    Supervisor / Admin dapat langsung menerbitkan pengajuan <strong>Surat Lembur (SPTPL)</strong> berdasarkan bukti presensi IN/OUT &amp; foto di atas.
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="openCreateSptpl(detailModal)"
                                class="w-full py-2 px-3 rounded-xl bg-[#0058A8] hover:bg-blue-800 text-white font-bold text-xs transition shadow-xs cursor-pointer"
                            >
                                + Buatkan Surat Lembur (SPTPL)
                            </button>
                        </div>
                    </template>
                @endif

                <div class="space-y-1" x-show="detailModal?.descriptions?.length > 0">
                    <span class="text-[10px] font-bold text-gray-500 uppercase">Uraian / Catatan Lembur</span>
                    <ul class="list-disc list-inside text-gray-700 space-y-0.5">
                        <template x-for="desc in (detailModal?.descriptions || [])" :key="desc">
                            <li x-text="desc"></li>
                        </template>
                    </ul>
                </div>

                <div class="bg-blue-50/60 p-2.5 rounded-xl border border-blue-100 text-[11px] text-blue-900" x-show="detailModal?.attendance_notes">
                    <span class="font-bold">Catatan Presensi: </span>
                    <span x-text="detailModal?.attendance_notes"></span>
                </div>

                <button type="button" @click="detailModal = null" class="w-full py-2 bg-gray-100 hover:bg-gray-200 rounded-xl font-bold text-gray-700 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>

        {{-- Interactive Modal: Create SPTPL directly from Attendance Record --}}
        <div
            x-show="sptplModal !== null"
            x-cloak
            style="display: none;"
            class="fixed inset-0 z-[55] flex items-center justify-center bg-black/60 p-4"
            @click.self="if (!sptplLoading) sptplModal = null"
        >
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto p-5 space-y-3.5 text-xs">
                <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-2.5">
                    <div>
                        <h4 class="font-extrabold text-gray-900 text-sm">Buatkan Surat Lembur (SPTPL)</h4>
                        <p class="text-[11px] text-gray-500 mt-0.5">Konversi langsung dari bukti presensi pegawai</p>
                    </div>
                    <button type="button" @click="if (!sptplLoading) sptplModal = null" class="text-gray-400 hover:text-gray-700 font-bold cursor-pointer">✕</button>
                </div>

                {{-- Verified Attendance Context --}}
                <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-3 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-extrabold text-gray-900" x-text="sptplModal?.name"></span>
                        <span class="text-[10px] font-semibold text-blue-800" x-text="sptplModal?.position_name"></span>
                    </div>
                    <div class="text-[11px] text-gray-700" x-text="sptplModal?.date"></div>
                    <div class="text-[11px] font-mono text-[#0058A8] font-bold">
                        Bukti Presensi: IN <span x-text="sptplModal?.check_in || '-'"></span> WIB &bull; OUT <span x-text="sptplModal?.check_out || 'Belum Pulang'"></span> WIB
                    </div>
                </div>

                <div x-show="sptplError" class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-2.5 text-[11px] font-semibold" x-text="sptplError"></div>

                {{-- Start & End Time --}}
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-700 mb-1">Jam Mulai Lembur (WIB)</label>
                        <input
                            type="time"
                            x-model="sptplStartTime"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs font-mono focus:border-[#0058A8] focus:ring-[#0058A8]"
                        >
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-700 mb-1">Jam Selesai Lembur (WIB)</label>
                        <input
                            type="time"
                            x-model="sptplEndTime"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs font-mono focus:border-[#0058A8] focus:ring-[#0058A8]"
                        >
                    </div>
                </div>

                <div class="bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 flex items-center justify-between">
                    <span class="text-[11px] font-semibold text-gray-600">Durasi Lembur</span>
                    <span class="text-xs font-extrabold text-[#0058A8]" x-text="computedSptplDuration()"></span>
                </div>

                {{-- Description --}}
                <div>
                    <label class="block text-[11px] font-bold text-gray-700 mb-1">Uraian Kegiatan Lembur <span class="text-rose-500">*</span></label>
                    <textarea
                        rows="3"
                        x-model="sptplDescription"
                        placeholder="Tuliskan alasan / pekerjaan lembur inisiatif pegawai..."
                        class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs focus:border-[#0058A8] focus:ring-[#0058A8]"
                    ></textarea>
                </div>

                {{-- Drag & Drop Upload Surat Lembur (PDF / JPG / PNG) --}}
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-gray-700">
                        Unggah Surat Lembur / Lampiran <span class="text-gray-400 font-normal">(Opsional &bull; PDF, JPG, PNG maks. 5 MB)</span>
                    </label>

                    <input
                        type="file"
                        x-ref="sptplFileInput"
                        accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                        class="hidden"
                        @change="if ($event.target.files[0]) handleSptplFileSelect($event.target.files[0])"
                    >

                    <div
                        x-show="!sptplFileName"
                        @click="$refs.sptplFileInput.click()"
                        @dragover.prevent="sptplDragging = true"
                        @dragleave.prevent="sptplDragging = false"
                        @drop.prevent="handleSptplDrop($event)"
                        :class="sptplDragging ? 'border-[#0058A8] bg-blue-50/80 ring-2 ring-[#0058A8]/20' : 'border-gray-300 bg-gray-50/60 hover:border-[#0058A8]/60 hover:bg-blue-50/30'"
                        class="rounded-xl border-2 border-dashed px-4 py-4 text-center transition cursor-pointer select-none"
                    >
                        <div class="flex flex-col items-center justify-center gap-1">
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                            </svg>
                            <p class="text-xs text-gray-600">
                                Drag &amp; Drop your files or <span class="font-bold text-[#0058A8] underline">Browse</span>
                            </p>
                            <p class="text-[10px] text-gray-400">
                                Seret file surat (PDF / Scan JPG / PNG) ke kotak ini
                            </p>
                        </div>
                    </div>

                    <div
                        x-show="sptplFileName"
                        x-cloak
                        class="rounded-xl border border-blue-200 bg-blue-50/60 px-3 py-2.5 space-y-1.5"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-7 h-7 rounded-lg bg-[#0058A8] text-white flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold text-gray-900 truncate" x-text="sptplFileName"></p>
                                    <p class="text-[10px] text-gray-500">
                                        <span x-text="sptplFileSizeLabel"></span>
                                        <span x-show="sptplUploading" class="text-[#0058A8] font-semibold"> &bull; Mengunggah (<span x-text="sptplUploadProgress"></span>%)...</span>
                                        <span x-show="!sptplUploading" class="text-emerald-700 font-semibold"> &bull; Siap dilampirkan</span>
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="resetSptplFile()"
                                :disabled="sptplUploading || sptplLoading"
                                class="text-gray-400 hover:text-rose-600 font-bold px-1.5 py-0.5 rounded-lg cursor-pointer disabled:opacity-40"
                                title="Hapus file"
                            >
                                ✕
                            </button>
                        </div>
                        <div x-show="sptplUploading" class="w-full h-1.5 bg-blue-100 rounded-full overflow-hidden">
                            <div class="h-full bg-[#0058A8] transition-all duration-150" :style="'width: ' + sptplUploadProgress + '%'"></div>
                        </div>
                    </div>
                </div>

                {{-- Submit Immediately Option --}}
                <label class="flex items-start gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                    <input type="checkbox" x-model="sptplSubmitImmediately" class="mt-0.5 rounded border-gray-300 text-[#0058A8] focus:ring-[#0058A8]">
                    <span class="text-[11px] text-gray-700 leading-snug">
                        <strong>Langsung ajukan ke Atasan</strong> untuk persetujuan &amp; penerbitan nomor SPTPL (hapus centang jika ingin menyimpan sebagai Draf dahulu).
                    </span>
                </label>

                @if($canApproveDirectly)
                    <label class="flex items-start gap-2 p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200 cursor-pointer">
                        <input type="checkbox" x-model="sptplApproveImmediately" @change="if (sptplApproveImmediately) sptplSubmitImmediately = true" class="mt-0.5 rounded border-emerald-400 text-emerald-700 focus:ring-emerald-600">
                        <span class="text-[11px] text-emerald-950 leading-snug">
                            <strong>Langsung setujui &amp; terbitkan nomor SPTPL</strong> (siap cetak Bundel PDF).
                        </span>
                    </label>
                @endif

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button
                        type="button"
                        @click="if (!sptplLoading) sptplModal = null"
                        :disabled="sptplLoading"
                        class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 font-bold text-gray-700 cursor-pointer disabled:opacity-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitSptplFromAttendance()"
                        :disabled="sptplLoading || sptplUploading"
                        class="px-4 py-2 rounded-xl bg-[#0058A8] hover:bg-blue-800 text-white font-bold shadow-xs cursor-pointer disabled:opacity-50"
                    >
                        <span x-show="!sptplLoading && !sptplUploading" x-text="sptplApproveImmediately ? 'Terbitkan & Setujui SPTPL' : (sptplSubmitImmediately ? 'Buat & Ajukan SPTPL' : 'Simpan Draf SPTPL')"></span>
                        <span x-show="sptplUploading">Mengunggah Surat...</span>
                        <span x-show="sptplLoading">Memproses...</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Full-Size Photo Lightbox --}}
        <div
            x-show="photoLightbox !== null"
            x-cloak
            style="display: none;"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 p-4"
            @click.self="photoLightbox = null"
        >
            <div class="bg-white rounded-2xl shadow-2xl max-w-xl w-full overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h5 class="font-extrabold text-gray-900 text-sm truncate" x-text="photoLightbox?.title"></h5>
                        <p class="text-[11px] text-gray-500 truncate" x-text="photoLightbox?.subtitle"></p>
                    </div>
                    <button type="button" @click="photoLightbox = null" class="w-7 h-7 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold flex items-center justify-center cursor-pointer shrink-0">✕</button>
                </div>
                <div class="bg-gray-950 flex items-center justify-center p-2">
                    <img :src="photoLightbox?.url" :alt="photoLightbox?.title" class="max-h-[70vh] w-auto object-contain rounded-lg">
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
