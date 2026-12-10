<?php

namespace Tests\Feature;

use App\Filament\Pages\OvertimeRecapPage;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\OvertimeRequest;
use App\Models\OvertimeSetting;
use App\Models\Position;
use App\Models\User;
use App\Notifications\OvertimeStatusChangedNotification;
use App\Services\IndonesianHolidayCalendarService;
use App\Services\MonthlyClosingService;
use App\Services\OvertimePdfImportService;
use App\Services\OvertimeService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class OvertimeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $masYudha;

    protected User $pakDedi;

    protected User $employeeUser;

    protected Employee $employee;

    protected Employee $secondEmployee;

    protected OvertimeService $overtimeService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->masYudha = User::where('username', 'masyudha')->firstOrFail();
        $this->pakDedi = User::where('username', 'pakdedi')->firstOrFail();
        $this->employeeUser = User::where('username', 'ppnpn01')->firstOrFail();
        $this->employeeUser->update(['must_change_password' => false]);

        $this->employee = Employee::where('employee_code', 'PPNPN-2025-001')->firstOrFail();

        $secondUser = User::factory()->create([
            'name' => 'Pegawai Kedua',
            'username' => 'ppnpn02',
            'must_change_password' => false,
        ]);
        $secondUser->assignRole('karyawan');

        $position = Position::firstOrFail();
        $this->secondEmployee = Employee::create([
            'user_id' => $secondUser->id,
            'employee_code' => 'PPNPN-2025-002',
            'full_name' => 'Budi Santoso',
            'position_id' => $position->id,
            'base_salary' => 3000000,
            'leave_balance' => 12,
            'is_active' => true,
        ]);

        $this->overtimeService = app(OvertimeService::class);
    }

    public function test_overtime_duration_calculation_enforces_whole_hour_multiples_and_rejects_invalid_range(): void
    {
        // Kelipatan 1 jam penuh: 1j 30m -> 1 Jam (60m), 2j 45m -> 2 Jam (120m)
        $result = $this->overtimeService->calculateTimeDuration('17:00', '18:30');
        $this->assertSame(60, $result['duration_minutes']);
        $this->assertSame(1.0, $result['duration_hours']);

        $resultTwo = $this->overtimeService->calculateTimeDuration('17:00', '19:45');
        $this->assertSame(120, $resultTwo['duration_minutes']);
        $this->assertSame(2.0, $resultTwo['duration_hours']);

        // Under 1 full hour must be rejected
        try {
            $this->overtimeService->calculateTimeDuration('17:00', '17:45');
            $this->fail('Expected ValidationException when duration < 60 minutes.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('end_time', $e->errors());
        }

        $this->expectException(ValidationException::class);
        $this->overtimeService->calculateTimeDuration('19:00', '18:00');
    }

    public function test_backdated_and_same_day_without_letter_deadline_validation(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 15, 0, 0, 'Asia/Jakarta'));

        try {
            // 1. Reject past date
            try {
                $this->overtimeService->createRequest($this->masYudha, [
                    'request_type' => OvertimeRequest::TYPE_WITH_LETTER,
                    'start_date' => '2026-11-26',
                    'end_date' => '2026-11-26',
                    'items' => [[
                        'employee_id' => $this->employee->id,
                        'start_time' => '17:00',
                        'end_time' => '19:00',
                        'description' => 'Rekonsiliasi laporan keuangan',
                    ]],
                ]);
                $this->fail('Expected ValidationException for past start_date.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('start_date', $e->errors());
            }

            // 2. Reject WITHOUT_LETTER on Day H if start_time already passed (now is 15:00)
            try {
                $this->overtimeService->createRequest($this->employeeUser, [
                    'request_type' => OvertimeRequest::TYPE_WITHOUT_LETTER,
                    'start_date' => '2026-11-27',
                    'end_date' => '2026-11-27',
                    'items' => [[
                        'employee_id' => $this->employee->id,
                        'start_time' => '14:30',
                        'end_time' => '16:30',
                        'description' => 'Pengarsipan dokumen mendadak',
                    ]],
                ]);
                $this->fail('Expected ValidationException when WITHOUT_LETTER start_time already passed on Day H.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('start_time', $e->errors());
            }

            // 3. Allow WITHOUT_LETTER on Day H before start_time (now is 15:00, start is 17:00)
            $created = $this->overtimeService->createRequest($this->employeeUser, [
                'request_type' => OvertimeRequest::TYPE_WITHOUT_LETTER,
                'start_date' => '2026-11-27',
                'end_date' => '2026-11-27',
                'items' => [[
                    'employee_id' => $this->employee->id,
                    'start_time' => '17:00',
                    'end_time' => '19:00',
                    'description' => 'Penyusunan berkas pertanggungjawaban',
                ]],
            ]);

            $this->assertSame(OvertimeRequest::TYPE_WITHOUT_LETTER, $created->request_type);
            $this->assertCount(1, $created->items);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_duplicate_employee_on_overlapping_date_is_blocked_while_multiple_employees_in_one_sptpl_allowed(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 9, 0, 0, 'Asia/Jakarta'));

        try {
            // One SPTPL covering 2 days with 2 distinct employees and >4 hours daily (no cap enforced)
            $sptpl = $this->overtimeService->createRequest($this->masYudha, [
                'request_type' => OvertimeRequest::TYPE_WITH_LETTER,
                'start_date' => '2026-11-28',
                'end_date' => '2026-11-29',
                'items' => [
                    [
                        'employee_id' => $this->employee->id,
                        'start_time' => '08:00',
                        'end_time' => '18:00', // 10 hours (no max hour limit)
                        'description' => 'Pengamanan & pemeliharaan gedung akhir pekan',
                    ],
                    [
                        'employee_id' => $this->secondEmployee->id,
                        'start_time' => '08:30',
                        'end_time' => '17:00', // 8.5 hours
                        'description' => 'Dukungan kegiatan rapat koordinasi',
                    ],
                ],
            ]);

            $this->assertSame(2, $sptpl->getDayCount());
            $this->assertCount(2, $sptpl->items);
            $this->assertSame(600, $sptpl->items->firstWhere('employee_id', $this->employee->id)->duration_minutes);

            // Second request on overlapping date (2026-11-29) for same employee must be blocked
            try {
                $this->overtimeService->createRequest($this->masYudha, [
                    'request_type' => OvertimeRequest::TYPE_WITH_LETTER,
                    'start_date' => '2026-11-29',
                    'end_date' => '2026-11-29',
                    'items' => [[
                        'employee_id' => $this->employee->id,
                        'start_time' => '13:00',
                        'end_time' => '15:00',
                        'description' => 'Lembur tambahan bentrok tanggal',
                    ]],
                ]);
                $this->fail('Expected duplicate employee validation error.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('items', $e->errors());
            }

            // Cancelling the first request frees the slot
            $this->overtimeService->cancel($sptpl, $this->masYudha, 'Agenda ditunda');

            $replacement = $this->overtimeService->createRequest($this->masYudha, [
                'request_type' => OvertimeRequest::TYPE_WITH_LETTER,
                'start_date' => '2026-11-29',
                'end_date' => '2026-11-29',
                'items' => [[
                    'employee_id' => $this->employee->id,
                    'start_time' => '13:00',
                    'end_time' => '15:00',
                    'description' => 'Pengganti agenda lembur',
                ]],
            ]);

            $this->assertNotNull($replacement->id);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_sptpl_approval_generates_sequential_number_and_sends_non_blocking_spkl_reminder(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 10, 0, 0, 'Asia/Jakarta'));

        try {
            $request = $this->overtimeService->createRequest($this->masYudha, [
                'request_type' => OvertimeRequest::TYPE_WITH_LETTER,
                'start_date' => '2026-11-28',
                'end_date' => '2026-11-28',
                'items' => [[
                    'employee_id' => $this->employee->id,
                    'start_time' => '09:00',
                    'end_time' => '12:30',
                    'description' => 'Penyiapan bahan evaluasi triwulanan',
                ]],
            ]);

            // Submit without SPKL issued -> succeeds with reminder warning
            $submitResult = $this->overtimeService->submit($request, $this->masYudha);
            $this->assertNotNull($submitResult['spkl_warning']);
            $this->assertStringContainsString('SPKL', $submitResult['spkl_warning']);

            // Approve as Pak Dedi -> succeeds with reminder warning and locks SPTPL number
            $approveResult = $this->overtimeService->approve($request->fresh(), $this->pakDedi, 'Silakan laksanakan sesuai tugas.');
            $approved = $approveResult['request'];

            $this->assertSame(OvertimeRequest::STATUS_APPROVED, $approved->status);
            $this->assertSame(1, $approved->sequence_number);
            $this->assertSame(sprintf('SPTPL-1/%s/2026', OvertimeSetting::current()->unit_code), $approved->letter_number);
            $this->assertNotNull($approveResult['spkl_warning']);

            // Proposer Mas Yudha receives DB notification containing SPKL reminder
            $this->assertDatabaseHas('notifications', [
                'notifiable_id' => $this->masYudha->id,
                'notifiable_type' => User::class,
                'type' => OvertimeStatusChangedNotification::class,
            ]);

            // Second SPTPL gets sequence_number 2
            $secondRequest = $this->overtimeService->createRequest($this->masYudha, [
                'request_type' => OvertimeRequest::TYPE_WITH_LETTER,
                'start_date' => '2026-11-30',
                'end_date' => '2026-11-30',
                'items' => [[
                    'employee_id' => $this->secondEmployee->id,
                    'start_time' => '17:00',
                    'end_time' => '19:30',
                    'description' => 'Penyusunan laporan akhir bulan',
                ]],
            ]);
            $this->overtimeService->submit($secondRequest, $this->masYudha);
            $secondApproved = $this->overtimeService->approve($secondRequest->fresh(), $this->pakDedi)['request'];
            $this->assertSame(2, $secondApproved->sequence_number);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_pdf_import_service_and_mobile_parse_pdf_endpoint_extract_fields(): void
    {
        $pdfContent = "BT\n"
            ."/F1 12 Tf\n"
            ."72 720 Td\n"
            ."(Tanggal: 28 November 2026 s.d. 29 November 2026) Tj\n"
            ."0 -20 Td\n"
            ."(Waktu: 17:00 - 19:30 WIB) Tj\n"
            ."0 -20 Td\n"
            ."(Uraian: Rekonsiliasi data kontrak dan arsip keuangan) Tj\n"
            .'ET';

        $pdfBinary = "%PDF-1.4\n1 0 obj << /Length ".strlen($pdfContent)." >>\nstream\n{$pdfContent}\nendstream\nendobj\n%%EOF";

        $parsed = app(OvertimePdfImportService::class)->parsePdfBinary($pdfBinary);

        $this->assertTrue($parsed['has_extractable_text']);
        $this->assertSame('2026-11-28', $parsed['start_date']);
        $this->assertSame('2026-11-29', $parsed['end_date']);
        $this->assertSame('17:00', $parsed['start_time']);
        $this->assertSame('19:30', $parsed['end_time']);
        $this->assertStringContainsString('Rekonsiliasi data kontrak', (string) $parsed['description']);

        $uploadedFile = UploadedFile::fake()->createWithContent('surat_lembur.pdf', $pdfBinary);

        $response = $this->actingAs($this->employeeUser)
            ->postJson(route('mobile.overtime.parse-pdf'), [
                'pdf_file' => $uploadedFile,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.start_date', '2026-11-28')
            ->assertJsonPath('data.end_date', '2026-11-29')
            ->assertJsonPath('data.start_time', '17:00')
            ->assertJsonPath('data.end_time', '19:30');
    }

    public function test_monthly_closing_displays_overtime_letter_employees_and_jenis_b_attendance_without_tariff(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 9, 0, 0, 'Asia/Jakarta'));

        try {
            // Approved SPTPL for employee 1
            $req = $this->overtimeService->createRequest($this->masYudha, [
                'request_type' => OvertimeRequest::TYPE_WITH_LETTER,
                'start_date' => '2026-11-27',
                'end_date' => '2026-11-27',
                'items' => [[
                    'employee_id' => $this->employee->id,
                    'start_time' => '17:00',
                    'end_time' => '19:00',
                    'description' => 'Finalisasi dokumen SAKTI',
                ]],
            ]);
            $this->overtimeService->submit($req, $this->masYudha);
            $this->overtimeService->approve($req->fresh(), $this->pakDedi);

            // Attendance checkout exceeding Position::default_end_time on a different workday for employee 2 (Jenis B)
            $posEnd = $this->secondEmployee->position->default_end_time ?? '17:00:00';
            $checkOut = Carbon::parse('2026-11-26 '.$posEnd, 'Asia/Jakarta')->addMinutes(90);

            Attendance::create([
                'employee_id' => $this->secondEmployee->id,
                'position_id' => $this->secondEmployee->position_id,
                'date' => '2026-11-26',
                'check_in_at' => Carbon::parse('2026-11-26 07:30:00', 'Asia/Jakarta'),
                'check_out_at' => $checkOut,
                'check_in_status' => 'TEPAT_WAKTU',
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'is_valid_location' => true,
            ]);

            $payrollData = app(MonthlyClosingService::class)->getPayrollData(2026, 11);

            $this->assertArrayHasKey('overtime_letter_employees', $payrollData);
            $this->assertCount(1, $payrollData['overtime_letter_employees']);
            $this->assertSame($this->employee->full_name, $payrollData['overtime_letter_employees'][0]['name']);
            $this->assertSame(2.0, (float) $payrollData['overtime_letter_employees'][0]['hours_with_letter']);

            $emp1Row = collect($payrollData['items'])->firstWhere('employee_id', $this->employee->id);
            $emp2Row = collect($payrollData['items'])->firstWhere('employee_id', $this->secondEmployee->id);

            $this->assertTrue($emp1Row['has_overtime_letter']);
            $this->assertSame(2.0, (float) $emp1Row['overtime_hours_with_letter']);
            $this->assertFalse($emp2Row['has_overtime_letter']);
            $this->assertSame(1.0, (float) $emp2Row['overtime_hours_without_letter']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_mobile_and_backoffice_overtime_endpoints_and_exports_work_without_tariff_display(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 10, 0, 0, 'Asia/Jakarta'));

        try {
            // Mobile home displays overtime shortcut
            $homeResponse = $this->actingAs($this->employeeUser)->get(route('mobile.home'));
            $homeResponse->assertOk()
                ->assertSee('Pengajuan Lembur')
                ->assertDontSee('Rp ');

            // Employee views overtime list & submits WITHOUT_LETTER request
            $this->actingAs($this->employeeUser)
                ->get(route('mobile.overtime.index'))
                ->assertOk()
                ->assertDontSee('Rp ');

            $this->actingAs($this->employeeUser)
                ->get(route('mobile.overtime.create'))
                ->assertOk()
                ->assertSee('Baca Isi PDF')
                ->assertDontSee('Rp ');

            $storeResponse = $this->actingAs($this->employeeUser)
                ->post(route('mobile.overtime.store'), [
                    'start_date' => '2026-11-28',
                    'end_date' => '2026-11-28',
                    'start_time' => '17:00',
                    'end_time' => '18:30',
                    'description' => 'Rekapitulasi data BMN bulanan',
                ]);

            $storeResponse->assertRedirect(route('mobile.overtime.index'));
            $created = OvertimeRequest::where('proposer_id', $this->employeeUser->id)->firstOrFail();
            $this->assertSame(OvertimeRequest::STATUS_SUBMITTED, $created->status);

            $this->actingAs($this->employeeUser)
                ->get(route('mobile.overtime.show', $created))
                ->assertOk()
                ->assertSee('Rekapitulasi data BMN bulanan')
                ->assertDontSee('Rp ');

            // Karyawan forbidden on admin overtime exports and Filament panel
            $this->actingAs($this->employeeUser)
                ->get(route('admin.overtime.recap.excel', ['year' => 2026, 'month' => 11]))
                ->assertForbidden();

            // Mas Yudha & Pak Dedi can access Filament overtime resources & exports
            $this->actingAs($this->masYudha)->get('/admin/overtime-requests')->assertOk();
            $this->actingAs($this->masYudha)->get('/admin/overtime-master-orders')->assertOk();
            $this->actingAs($this->masYudha)->get('/admin/holidays')->assertOk();
            $this->actingAs($this->masYudha)->get('/admin/overtime-recap-page')->assertOk()->assertDontSee('Tarif')->assertDontSee('Rp ');

            $spkl = $this->overtimeService->getOrCreateMonthlyMasterOrder(2026, 11, $this->masYudha);
            $this->overtimeService->issueMasterOrder($spkl, $this->pakDedi);

            $this->actingAs($this->pakDedi)
                ->get(route('admin.overtime.spkl.print', $spkl))
                ->assertOk()
                ->assertSee($spkl->letter_number)
                ->assertDontSee('Tarif');

            $this->actingAs($this->pakDedi)
                ->get(route('admin.overtime.recap.pdf', ['year' => 2026, 'month' => 11]))
                ->assertOk()
                ->assertDontSee('Tarif')
                ->assertDontSee('Rp ');

            $excelResp = $this->actingAs($this->pakDedi)
                ->get(route('admin.overtime.recap.excel', ['year' => 2026, 'month' => 11]));
            $excelResp->assertOk();
            $this->assertStringContainsString(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                (string) $excelResp->headers->get('content-type')
            );

            $tmpXlsx = tempnam(sys_get_temp_dir(), 'overtime_recap_').'.xlsx';
            file_put_contents($tmpXlsx, $excelResp->streamedContent());
            try {
                $spreadsheet = IOFactory::load($tmpXlsx);
                $this->assertSame(['Lembur', 'Potensi & SPTPL', 'datang pulang'], $spreadsheet->getSheetNames());

                $flattened = collect($spreadsheet->getAllSheets())
                    ->flatMap(fn ($sheet) => $sheet->toArray(null, false, false, false))
                    ->flatten()
                    ->filter(fn ($v) => $v !== null && $v !== '')
                    ->implode(' | ');

                $this->assertStringNotContainsString('Tarif', $flattened);
                $this->assertStringNotContainsString('Rp ', $flattened);
            } finally {
                @unlink($tmpXlsx);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_indonesian_national_holiday_calendar_is_seeded_and_rendered_on_overtime_recap(): void
    {
        // Seeded via DatabaseSeeder -> IndonesianHolidaySeeder (2025, 2026, 2027)
        $this->assertDatabaseHas('holidays', [
            'date' => '2026-08-17 00:00:00',
            'name' => 'Proklamasi Kemerdekaan Republik Indonesia',
            'is_national_holiday' => true,
        ]);
        $this->assertDatabaseHas('holidays', [
            'date' => '2026-12-25 00:00:00',
            'name' => 'Kelahiran Yesus Kristus (Hari Raya Natal)',
            'is_national_holiday' => true,
        ]);
        $this->assertDatabaseHas('holidays', [
            'date' => '2026-12-24 00:00:00',
            'name' => 'Cuti Bersama Kelahiran Yesus Kristus (Natal)',
            'is_national_holiday' => false,
        ]);

        // Recap data for December 2026 includes complete Indonesian day names, red dates, and weeks grid
        $recap = $this->overtimeService->getMonthlyOvertimeRecap(2026, 12);

        $this->assertSame('Jumat', $recap['calendar_days'][25]['day_name']);
        $this->assertSame('Jum', $recap['calendar_days'][25]['day_short']);
        $this->assertTrue($recap['calendar_days'][25]['is_national_holiday']);
        $this->assertTrue($recap['calendar_days'][25]['is_red_date']);
        $this->assertSame('Kelahiran Yesus Kristus (Hari Raya Natal)', $recap['calendar_days'][25]['holiday_name']);

        $this->assertSame('Kamis', $recap['calendar_days'][24]['day_name']);
        $this->assertTrue($recap['calendar_days'][24]['is_collective_leave']);
        $this->assertFalse($recap['calendar_days'][24]['is_national_holiday']);

        $this->assertSame('Minggu', $recap['calendar_days'][6]['day_name']);
        $this->assertTrue($recap['calendar_days'][6]['is_sunday']);
        $this->assertTrue($recap['calendar_days'][6]['is_red_date']);

        $this->assertCount(2, $recap['month_holidays']);
        $this->assertGreaterThanOrEqual(4, count($recap['calendar_weeks']));

        // Fallback still provides official SKB 3 Menteri holidays even if year is unseeded in DB
        Holiday::query()->whereYear('date', 2026)->delete();
        $fallbackEntries = app(IndonesianHolidayCalendarService::class)->getMonthHolidayEntries(2026, 12);
        $this->assertArrayHasKey(25, $fallbackEntries);
        $this->assertArrayHasKey(24, $fallbackEntries);

        // Restore seeded records and verify Filament Recap & PDF export render complete Indonesian calendar
        app(IndonesianHolidayCalendarService::class)->syncToDatabase(2026);

        // Add attendance with IN/OUT timestamps & photo paths so interactive photo inspection is verified
        Attendance::create([
            'employee_id' => $this->employee->id,
            'position_id' => $this->employee->position_id,
            'date' => '2026-12-07',
            'check_in_at' => Carbon::create(2026, 12, 7, 7, 12, 0, 'Asia/Jakarta'),
            'check_out_at' => Carbon::create(2026, 12, 7, 17, 10, 0, 'Asia/Jakarta'),
            'check_in_photo_path' => 'attendances/2026/12/in_test.jpg',
            'check_out_photo_path' => 'attendances/2026/12/out_test.jpg',
            'check_in_distance_meters' => 14.5,
            'check_out_distance_meters' => 18.2,
            'status' => Attendance::STATUS_ON_TIME,
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
        ]);

        $recapWithPhotos = $this->overtimeService->getMonthlyOvertimeRecap(2026, 12);
        $day7 = $recapWithPhotos['items'][$this->employee->id]['days'][7];

        $this->assertTrue($day7['has_attendance']);
        $this->assertSame('07:12', $day7['attendance_check_in']);
        $this->assertSame('17:10', $day7['attendance_check_out']);
        $this->assertStringContainsString('attendances/2026/12/in_test.jpg', (string) $day7['attendance_check_in_photo']);
        $this->assertStringContainsString('attendances/2026/12/out_test.jpg', (string) $day7['attendance_check_out_photo']);
        $this->assertSame(1, $recapWithPhotos['calendar_days'][7]['attendance_employee_count']);

        $this->actingAs($this->masYudha)
            ->get('/admin/overtime-recap-page?year=2026&month=12')
            ->assertOk()
            ->assertSee('Kalender Nasional Indonesia')
            ->assertSee('Kelahiran Yesus Kristus (Hari Raya Natal)')
            ->assertSee('Cuti Bersama Kelahiran Yesus Kristus (Natal)')
            ->assertSee('Tanggal Merah')
            ->assertSee('attendances\/2026\/12\/in_test.jpg', false)
            ->assertSee('attendances\/2026\/12\/out_test.jpg', false)
            ->assertDontSee('Tarif')
            ->assertDontSee('Rp ');

        $this->actingAs($this->pakDedi)
            ->get(route('admin.overtime.recap.pdf', ['year' => 2026, 'month' => 12]))
            ->assertOk()
            ->assertSee('Kelahiran Yesus Kristus (Hari Raya Natal)')
            ->assertSee('Cuti Bersama Kelahiran Yesus Kristus (Natal)')
            ->assertDontSee('Tarif')
            ->assertDontSee('Rp ');
    }

    public function test_supervisor_can_create_sptpl_directly_from_initiative_overtime_attendance(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 6, 14, 0, 0, 'Asia/Jakarta'));

        try {
            $supervisor = User::where('username', 'supervisor')->firstOrFail();
            $posEnd = substr((string) ($this->employee->position->default_end_time ?? '17:00:00'), 0, 5);
            $checkOutTime = Carbon::parse('2026-12-03 '.$posEnd, 'Asia/Jakarta')->addMinutes(150); // +2.5 hours initiative overtime

            $attendance = Attendance::create([
                'employee_id' => $this->employee->id,
                'position_id' => $this->employee->position_id,
                'date' => '2026-12-03',
                'check_in_at' => Carbon::create(2026, 12, 3, 7, 15, 0, 'Asia/Jakarta'),
                'check_out_at' => $checkOutTime,
                'check_in_photo_path' => 'attendances/2026/12/in_init.jpg',
                'check_out_photo_path' => 'attendances/2026/12/out_init.jpg',
                'status' => Attendance::STATUS_ON_TIME,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
            ]);

            // Before conversion: 150 minutes excess is floored to 2 whole hours (kelipatan 1 jam)
            $expectedSuggestedEnd = Carbon::parse('2026-12-03 '.$posEnd, 'Asia/Jakarta')->addHours(2)->format('H:i');
            $recapBefore = $this->overtimeService->getMonthlyOvertimeRecap(2026, 12);
            $day3Before = $recapBefore['items'][$this->employee->id]['days'][3];
            $this->assertSame(2.0, (float) $day3Before['hours_without_letter']);
            $this->assertSame(0.0, (float) $day3Before['hours_with_letter']);
            $this->assertSame($attendance->id, $day3Before['attendance_id']);
            $this->assertSame($posEnd, $day3Before['suggested_overtime_start']);
            $this->assertSame($expectedSuggestedEnd, $day3Before['suggested_overtime_end']);

            // Karyawan cannot convert attendance into SPTPL
            try {
                $this->overtimeService->createSptplFromAttendance(
                    $this->employeeUser,
                    $attendance,
                    $posEnd,
                    $checkOutTime->format('H:i'),
                    'Lembur inisiatif karyawan'
                );
                $this->fail('Expected AuthorizationException for karyawan.');
            } catch (AuthorizationException $e) {
                $this->assertNotEmpty($e->getMessage());
            }

            // Supervisor converts directly from OvertimeRecapPage Livewire action
            $this->actingAs($supervisor);
            Livewire::withQueryParams(['year' => 2026, 'month' => 12])
                ->test(OvertimeRecapPage::class)
                ->call(
                    'createSptplFromAttendance',
                    $attendance->id,
                    $posEnd,
                    $checkOutTime->format('H:i'),
                    'Penyelesaian rekonsiliasi inisiatif akhir tahun',
                    true
                )
                ->assertReturned(fn (array $res): bool => $res['ok'] === true && str_starts_with((string) $res['code'], 'DRF-SPTPL-'));

            $created = OvertimeRequest::where('proposer_id', $supervisor->id)->firstOrFail();
            $this->assertSame(OvertimeRequest::TYPE_WITH_LETTER, $created->request_type);
            $this->assertSame(OvertimeRequest::STATUS_SUBMITTED, $created->status);
            $this->assertSame('2026-12-03', $created->start_date->toDateString());
            $this->assertSame('attendance_conversion', $created->imported_pdf_summary['source']);

            // Recap immediately reflects pending SPTPL and blocks duplicate conversion
            $recapPending = $this->overtimeService->getMonthlyOvertimeRecap(2026, 12);
            $this->assertNotNull($recapPending['items'][$this->employee->id]['days'][3]['pending_request']);

            try {
                $this->overtimeService->createSptplFromAttendance(
                    $supervisor,
                    $attendance,
                    $posEnd,
                    $checkOutTime->format('H:i'),
                    'Percobaan duplikat'
                );
                $this->fail('Expected ValidationException on duplicate conversion.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('items', $e->errors());
            }

            // Atasan (Pak Dedi) approves -> switches from Jenis B to official SPTPL with locked number
            $approved = $this->overtimeService->approve($created->fresh(), $this->pakDedi)['request'];
            $this->assertSame(OvertimeRequest::STATUS_APPROVED, $approved->status);
            $this->assertNotNull($approved->letter_number);

            $recapAfter = $this->overtimeService->getMonthlyOvertimeRecap(2026, 12);
            $day3After = $recapAfter['items'][$this->employee->id]['days'][3];
            $this->assertSame(2.0, (float) $day3After['hours_with_letter']);
            $this->assertSame(0.0, (float) $day3After['hours_without_letter']);
            $this->assertSame($approved->id, $day3After['approved_sptpl_id']);
            $this->assertSame('ADMIN_ISSUED', $day3After['status']);

            // PDF export colors the admin-issued performance letter cell blue and includes color legend
            $this->actingAs($this->pakDedi)
                ->get(route('admin.overtime.recap.pdf', ['year' => 2026, 'month' => 12]))
                ->assertOk()
                ->assertSee('ot-admin-issued', false)
                ->assertSee('Surat Diterbitkan oleh Admin atas Penilaian Kinerja')
                ->assertDontSee('Tarif')
                ->assertDontSee('Rp ');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_sptpl_modal_supports_drag_and_drop_letter_upload_and_upgrades_without_letter_request(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 6, 14, 0, 0, 'Asia/Jakarta'));

        try {
            // Existing WITHOUT_LETTER initiative request on 2026-12-04 (like Dewi Nadila's case)
            $existingWithoutLetter = OvertimeRequest::create([
                'request_type' => OvertimeRequest::TYPE_WITHOUT_LETTER,
                'letter_year' => 2026,
                'draft_code' => 'DRF-LMBR-20261204140000-TEST1',
                'start_date' => '2026-12-04',
                'end_date' => '2026-12-04',
                'letter_date' => '2026-12-04',
                'day_type' => OvertimeRequest::DAY_TYPE_WORKDAY,
                'signer_name' => 'Pak Dedi',
                'signer_title' => 'Kepala Bagian Umum',
                'status' => OvertimeRequest::STATUS_SUBMITTED,
                'proposer_id' => $this->employeeUser->id,
            ]);
            $existingWithoutLetter->items()->create([
                'employee_id' => $this->employee->id,
                'start_time' => '18:00',
                'end_time' => '20:00',
                'duration_minutes' => 120,
                'duration_hours' => 2.0,
                'description' => 'Lembur inisiatif tanpa surat awal',
            ]);

            $attendance = Attendance::create([
                'employee_id' => $this->employee->id,
                'position_id' => $this->employee->position_id,
                'date' => '2026-12-04',
                'check_in_at' => Carbon::create(2026, 12, 4, 7, 10, 0, 'Asia/Jakarta'),
                'check_out_at' => Carbon::create(2026, 12, 4, 20, 5, 0, 'Asia/Jakarta'),
                'status' => Attendance::STATUS_ON_TIME,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
            ]);

            // 1. Page renders the Drag & Drop upload area inside the SPTPL modal
            $this->actingAs($this->masYudha)
                ->get('/admin/overtime-recap-page?year=2026&month=12')
                ->assertOk()
                ->assertSee('Drag & Drop your files or')
                ->assertSee('handleSptplDrop', false);

            // 2. Upload a PDF letter via Livewire property and submit SPTPL conversion
            $fakeLetter = UploadedFile::fake()->create('surat-lembur-resmi.pdf', 120, 'application/pdf');

            Livewire::withQueryParams(['year' => 2026, 'month' => 12])
                ->test(OvertimeRecapPage::class)
                ->set('sptplAttachment', $fakeLetter)
                ->call(
                    'createSptplFromAttendance',
                    $attendance->id,
                    '18:00',
                    '20:00',
                    'Penerbitan SPTPL dengan lampiran surat tugas resmi',
                    true
                )
                ->assertReturned(fn (array $res): bool => $res['ok'] === true && str_starts_with((string) $res['code'], 'DRF-SPTPL-'));

            $created = OvertimeRequest::query()
                ->where('request_type', OvertimeRequest::TYPE_WITH_LETTER)
                ->where('replaces_overtime_request_id', $existingWithoutLetter->id)
                ->firstOrFail();

            $this->assertNotNull($created->attachment_pdf_path);
            $this->assertTrue(Storage::disk('public')->exists($created->attachment_pdf_path));
            $this->assertTrue((bool) ($created->imported_pdf_summary['has_uploaded_letter'] ?? false));
            $this->assertSame(OvertimeRequest::STATUS_CANCELLED, $existingWithoutLetter->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_potential_overtime_filter_and_batch_admin_selection_uses_whole_hours(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta'));

        try {
            $pos1End = substr((string) ($this->employee->position->default_end_time ?? '17:00:00'), 0, 5);
            $pos2End = substr((string) ($this->secondEmployee->position->default_end_time ?? '17:00:00'), 0, 5);

            // Employee 1: Workday (Selasa 2026-12-08) check-out +150m -> 2 whole hours potential overtime
            $att1 = Attendance::create([
                'employee_id' => $this->employee->id,
                'position_id' => $this->employee->position_id,
                'date' => '2026-12-08',
                'check_in_at' => Carbon::create(2026, 12, 8, 7, 10, 0, 'Asia/Jakarta'),
                'check_out_at' => Carbon::parse('2026-12-08 '.$pos1End, 'Asia/Jakarta')->addMinutes(150),
                'status' => Attendance::STATUS_ON_TIME,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
            ]);

            // Employee 2: Weekend (Minggu 2026-12-06) worked 2h 45m -> 2 whole hours holiday potential overtime
            $att2 = Attendance::create([
                'employee_id' => $this->secondEmployee->id,
                'position_id' => $this->secondEmployee->position_id,
                'date' => '2026-12-06',
                'check_in_at' => Carbon::create(2026, 12, 6, 8, 0, 0, 'Asia/Jakarta'),
                'check_out_at' => Carbon::create(2026, 12, 6, 10, 45, 0, 'Asia/Jakarta'),
                'status' => Attendance::STATUS_ON_TIME,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
            ]);

            // Employee 2: Normal workday (Rabu 2026-12-09) only +45m excess -> NOT potential overtime (< 1 hour)
            Attendance::create([
                'employee_id' => $this->secondEmployee->id,
                'position_id' => $this->secondEmployee->position_id,
                'date' => '2026-12-09',
                'check_in_at' => Carbon::create(2026, 12, 9, 7, 15, 0, 'Asia/Jakarta'),
                'check_out_at' => Carbon::parse('2026-12-09 '.$pos2End, 'Asia/Jakarta')->addMinutes(45),
                'status' => Attendance::STATUS_ON_TIME,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
            ]);

            $recap = $this->overtimeService->getMonthlyOvertimeRecap(2026, 12);

            $this->assertSame(2, $recap['totals']['potential_overtime_count']);
            $this->assertSame(3, $recap['totals']['attendance_recap_count']);
            $this->assertCount(2, $recap['potential_overtime_rows']);
            $this->assertSame(4.0, (float) $recap['totals']['total_hours_without_letter']);

            foreach ($recap['potential_overtime_rows'] as $row) {
                $this->assertTrue($row['is_potential_overtime']);
                $this->assertTrue($row['can_select_for_sptpl']);
                $this->assertSame(2, $row['potential_overtime_hours']);
            }

            // Filter page to Berpotensi Lembur
            $response = $this->actingAs($this->masYudha)
                ->get('/admin/overtime-recap-page?year=2026&month=12&filter=potential')
                ->assertOk()
                ->assertSee('Daftar Pegawai Berpotensi Lembur')
                ->assertSee('07:10 WIB')
                ->assertSee('08:00 WIB')
                ->assertSee('10:45 WIB')
                ->assertSee('2 Jam')
                ->assertSee('Terbitkan SPTPL', false)
                ->assertDontSee('2.5j')
                ->assertDontSee('2.5 Jam')
                ->assertDontSee('2,50');

            // Admin selects both potential overtime rows and batch-creates SPTPLs with uploaded letter
            $fakePdf = UploadedFile::fake()->create('lampiran-batch.pdf', 100, 'application/pdf');

            Livewire::withQueryParams(['year' => 2026, 'month' => 12, 'filter' => 'potential'])
                ->test(OvertimeRecapPage::class)
                ->set('sptplAttachment', $fakePdf)
                ->call(
                    'createBatchSptplFromAttendances',
                    [$att1->id, $att2->id],
                    'Penerbitan massal SPTPL lembur potensial Desember',
                    true
                )
                ->assertReturned(fn (array $res): bool => $res['ok'] === true && $res['created_count'] === 2);

            $createdBatch = OvertimeRequest::query()
                ->where('request_type', OvertimeRequest::TYPE_WITH_LETTER)
                ->where('status', OvertimeRequest::STATUS_SUBMITTED)
                ->with('items')
                ->get();

            $this->assertCount(2, $createdBatch);
            foreach ($createdBatch as $req) {
                $this->assertSame(120, $req->items->first()->duration_minutes);
                $this->assertSame('2 Jam', $req->items->first()->getFormattedDuration());
                $this->assertNotNull($req->attachment_pdf_path);
                $this->assertTrue(Storage::disk('public')->exists($req->attachment_pdf_path));
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_overtime_template_caps_workday_2h_holiday_4h_and_exports_potential_xlsx_without_tariffs(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 9, 0, 0, 'Asia/Jakarta'));

        try {
            $pos1End = $this->employee->position?->work_end_time ?? '17:00:00';

            // Workday (Senin 2026-12-07): 4h excess -> capped at 2h (Format Lembur PPNPN) & meal_eligible_days = 1
            Attendance::create([
                'employee_id' => $this->employee->id,
                'position_id' => $this->employee->position_id,
                'date' => '2026-12-07',
                'check_in_at' => Carbon::create(2026, 12, 7, 7, 15, 0, 'Asia/Jakarta'),
                'check_out_at' => Carbon::parse('2026-12-07 '.$pos1End, 'Asia/Jakarta')->addHours(4),
                'status' => Attendance::STATUS_ON_TIME,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
            ]);

            // Holiday/Weekend (Minggu 2026-12-06): 6h total -> capped at 4h (Format Lembur PPNPN) & meal_eligible_days = 2
            Attendance::create([
                'employee_id' => $this->secondEmployee->id,
                'position_id' => $this->secondEmployee->position_id,
                'date' => '2026-12-06',
                'check_in_at' => Carbon::create(2026, 12, 6, 8, 0, 0, 'Asia/Jakarta'),
                'check_out_at' => Carbon::create(2026, 12, 6, 14, 0, 0, 'Asia/Jakarta'),
                'status' => Attendance::STATUS_ON_TIME,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
            ]);

            $recap = $this->overtimeService->getMonthlyOvertimeRecap(2026, 12);
            $emp1Row = $recap['items'][$this->employee->id];
            $emp2Row = $recap['items'][$this->secondEmployee->id];

            $this->assertSame(2.0, (float) $emp1Row['hours_without_letter']);
            $this->assertSame(1, (int) $emp1Row['meal_eligible_days']);
            $this->assertSame(4.0, (float) $emp2Row['hours_without_letter']);
            $this->assertSame(1, (int) $emp2Row['meal_eligible_days']);

            $resp = $this->actingAs($this->masYudha)
                ->get(route('admin.overtime.recap.excel', [
                    'year' => 2026,
                    'month' => 12,
                    'scope' => 'potential',
                ]));
            $resp->assertOk();
            $this->assertStringContainsString(
                'Potensi_Lembur_PPNPN_2026_12.xlsx',
                (string) $resp->headers->get('content-disposition')
            );

            $tmpXlsx = tempnam(sys_get_temp_dir(), 'overtime_pot_').'.xlsx';
            file_put_contents($tmpXlsx, $resp->streamedContent());
            try {
                $spreadsheet = IOFactory::load($tmpXlsx);
                $this->assertSame(['Lembur', 'Potensi & SPTPL', 'datang pulang'], $spreadsheet->getSheetNames());

                $flattened = collect($spreadsheet->getAllSheets())
                    ->flatMap(fn ($sheet) => $sheet->toArray(null, false, false, false))
                    ->flatten()
                    ->filter(fn ($v) => $v !== null && $v !== '')
                    ->implode(' | ');

                $this->assertStringContainsString('DAFTAR POTENSI LEMBUR PPNPN', $flattened);
                $this->assertStringNotContainsString('Tarif', $flattened);
                $this->assertStringNotContainsString('Rp ', $flattened);
            } finally {
                @unlink($tmpXlsx);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_mobile_optional_overtime_evidence_photo_surfaces_for_admin_and_supports_direct_sptpl_approval_and_bundle_pdf(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 16, 0, 0, 'Asia/Jakarta'));

        try {
            $pos1End = $this->employee->position?->work_end_time ?? '17:00:00';

            $attendance = Attendance::create([
                'employee_id' => $this->employee->id,
                'position_id' => $this->employee->position_id,
                'date' => '2026-12-07',
                'check_in_at' => Carbon::create(2026, 12, 7, 7, 10, 0, 'Asia/Jakarta'),
                'check_out_at' => Carbon::parse('2026-12-07 '.$pos1End, 'Asia/Jakarta')->addHours(2)->addMinutes(20),
                'status' => Attendance::STATUS_ON_TIME,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
            ]);

            $photo = UploadedFile::fake()->image('bukti-lembur.jpg', 320, 240);

            $this->actingAs($this->employeeUser)
                ->post(route('mobile.overtime.store'), [
                    'start_date' => '2026-12-07',
                    'end_date' => '2026-12-07',
                    'start_time' => '17:00',
                    'end_time' => '19:00',
                    'description' => 'Menyiapkan dokumen pengadaan akhir tahun dan foto arsip',
                    'attachment_pdf' => $photo,
                ])
                ->assertRedirect(route('mobile.overtime.index'));

            $mobileReport = OvertimeRequest::query()
                ->where('proposer_id', $this->employeeUser->id)
                ->where('request_type', OvertimeRequest::TYPE_WITHOUT_LETTER)
                ->whereHas('items', fn ($q) => $q->where('employee_id', $this->employee->id))
                ->first();

            $this->assertNotNull($mobileReport);
            $this->assertNotNull($mobileReport->attachment_pdf_path);
            $this->assertTrue(Storage::disk('public')->exists($mobileReport->attachment_pdf_path));

            // Admin sees user_report_description & user_report_proof_url on the potential row
            $recap = $this->overtimeService->getMonthlyOvertimeRecap(2026, 12);
            $potentialRow = collect($recap['potential_overtime_rows'])->firstWhere('attendance_id', $attendance->id);

            $this->assertNotNull($potentialRow);
            $this->assertSame('Menyiapkan dokumen pengadaan akhir tahun dan foto arsip', $potentialRow['user_report_description']);
            $this->assertNotNull($potentialRow['user_report_proof_url']);

            // Admin directly creates & approves an official SPTPL in 1 click from potential list
            $this->actingAs($this->masYudha);

            Livewire::withQueryParams(['year' => 2026, 'month' => 12, 'filter' => 'potential'])
                ->test(OvertimeRecapPage::class)
                ->call(
                    'createSptplFromAttendance',
                    $attendance->id,
                    '17:00',
                    '19:00',
                    $potentialRow['user_report_description'],
                    true,
                    true
                )
                ->assertReturned(fn (array $res): bool => $res['ok'] === true);

            $approvedSptpl = OvertimeRequest::query()
                ->where('request_type', OvertimeRequest::TYPE_WITH_LETTER)
                ->where('status', OvertimeRequest::STATUS_APPROVED)
                ->whereHas('items', fn ($q) => $q->where('employee_id', $this->employee->id))
                ->first();

            $this->assertNotNull($approvedSptpl);
            $this->assertStringStartsWith('SPTPL-', (string) $approvedSptpl->letter_number);

            // Printable Bundel SPTPL PDF renders the approved SPTPL cleanly without financial columns
            $this->actingAs($this->masYudha)
                ->get(route('admin.overtime.recap.sptpl-bundle', ['year' => 2026, 'month' => 12]))
                ->assertOk()
                ->assertSee($approvedSptpl->letter_number)
                ->assertSee('Menyiapkan dokumen pengadaan akhir tahun dan foto arsip')
                ->assertDontSee('Tarif')
                ->assertDontSee('Rp ');
        } finally {
            Carbon::setTestNow();
        }
    }
}
