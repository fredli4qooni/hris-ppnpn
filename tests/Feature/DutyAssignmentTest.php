<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageMonthlyClosing;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\DutyAssignmentService;
use App\Services\LeaveRequestService;
use App\Services\MonthlyClosingService;
use Carbon\Carbon;
use Database\Seeders\SampleFiveEmployeesSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DutyAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected User $karyawanUser;

    protected Employee $employee;

    protected DutyAssignmentService $dutyService;

    protected MonthlyClosingService $closingService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->seed(SampleFiveEmployeesSeeder::class);
        Storage::fake('public');

        $this->adminUser = User::where('username', 'admin')->firstOrFail();
        $this->karyawanUser = User::where('username', 'ppnpn01')->firstOrFail();
        $this->karyawanUser->update(['must_change_password' => false]);
        $this->employee = Employee::where('employee_code', 'PPNPN-2025-001')->firstOrFail();

        $this->dutyService = app(DutyAssignmentService::class);
        $this->closingService = app(MonthlyClosingService::class);
    }

    public function test_user_cannot_submit_surat_tugas_without_proof_file(): void
    {
        $response = $this->actingAs($this->karyawanUser)
            ->postJson(route('mobile.attendance.duty-assignment'), [
                'start_date' => '2026-11-18',
                'end_date' => '2026-11-18',
                'duty_letter_number' => 'ST-001/WPB.08/2026',
                'notes' => 'Mengantar dokumen resmi ke KPPN Metro',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['duty_letter']);

        $this->assertDatabaseMissing('attendances', [
            'employee_id' => $this->employee->id,
            'status' => Attendance::STATUS_DUTY,
        ]);
    }

    public function test_user_can_submit_surat_tugas_with_proof_upload_counting_as_present(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-18 09:00:00', 'Asia/Jakarta'));

        try {
            $proofFile = UploadedFile::fake()->create('surat_tugas_resmi.pdf', 300, 'application/pdf');

            $response = $this->actingAs($this->karyawanUser)
                ->post(route('mobile.attendance.duty-assignment'), [
                    'start_date' => '2026-11-18',
                    'end_date' => '2026-11-18',
                    'duty_letter_number' => 'ST-101/WPB.08/2026',
                    'notes' => 'Koordinasi penyaluran TKD di Bandar Lampung',
                    'duty_letter' => $proofFile,
                ]);

            $response->assertRedirect(route('mobile.attendance'))
                ->assertSessionHas('success');

            $attendance = Attendance::where('employee_id', $this->employee->id)
                ->whereDate('date', '2026-11-18')
                ->first();

            $this->assertNotNull($attendance);
            $this->assertSame(Attendance::STATUS_DUTY, $attendance->status);
            $this->assertSame('ST-101/WPB.08/2026', $attendance->duty_letter_number);
            $this->assertSame($this->karyawanUser->id, $attendance->duty_letter_uploaded_by);
            $this->assertNotNull($attendance->duty_letter_path);
            $this->assertSame(0.00, (float) $attendance->deduction_percentage);
            $this->assertSame(0.00, (float) $attendance->psw_deduction_percentage);

            /** @var FilesystemAdapter $publicDisk */
            $publicDisk = Storage::disk('public');
            $publicDisk->assertExists($attendance->duty_letter_path);

            // Verify mobile scanner & history reflect ST status with proof link
            $this->actingAs($this->karyawanUser)
                ->get(route('mobile.attendance'))
                ->assertOk()
                ->assertSee('Presensi Surat Tugas Tercatat')
                ->assertSee('ST-101/WPB.08/2026')
                ->assertSee('Lihat Bukti Surat Tugas');

            $this->actingAs($this->karyawanUser)
                ->get(route('mobile.attendance.history', ['year' => 2026, 'month' => 11]))
                ->assertOk()
                ->assertSee('Surat Tugas (ST)');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_admin_can_record_surat_tugas_and_it_appears_as_st_in_recap_pdf_and_xlsx(): void
    {
        $proofPath = UploadedFile::fake()->create('st_admin.pdf', 250, 'application/pdf')
            ->store('duty-letters', 'public');

        $records = $this->dutyService->recordDutyAssignment(
            $this->employee,
            Carbon::parse('2026-11-09', 'Asia/Jakarta'),
            Carbon::parse('2026-11-10', 'Asia/Jakarta'),
            $proofPath,
            $this->adminUser,
            'ST-202/WPB.08/2026',
            'Pendampingan tugas luar kota oleh Admin'
        );

        $this->assertCount(2, $records);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DUTY_ASSIGNMENT_RECORDED',
            'user_id' => $this->adminUser->id,
        ]);

        // Verify counted as present (ST) with 0% deduction (NIHIL) in cut-off Nov 2026
        $payroll = $this->closingService->getPayrollData(2026, 11, $this->employee->id);
        $item = $payroll['items'][0];
        $this->assertSame(2, $item['duty_count']);
        $this->assertSame(2, $item['on_time_count']);
        $this->assertSame(0.0, $item['total_deduction_percentage']);
        $this->assertSame('NIHIL', $item['total_potongan_display']);

        // Verify TeamAvailabilityCalendar displays ST badge
        $this->actingAs($this->adminUser)
            ->get(route('filament.admin.pages.team-availability-calendar', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('tac-badge-duty', false);

        // Verify Page 2 PDF and Sheet `Rekap absen` show ST
        $this->actingAs($this->adminUser)
            ->get(route('admin.payroll.export-pdf', ['year' => 2026, 'month' => 11]))
            ->assertOk()
            ->assertSee('ST')
            ->assertSee('NIHIL');

        $excelResponse = $this->actingAs($this->adminUser)
            ->get(route('admin.payroll.export-excel', ['year' => 2026, 'month' => 11]));
        $excelResponse->assertOk();

        ob_start();
        $excelResponse->sendContent();
        $binary = ob_get_clean();
        $tmpPath = tempnam(sys_get_temp_dir(), 'hris_st_').'.xlsx';
        file_put_contents($tmpPath, $binary);

        try {
            $spreadsheet = IOFactory::load($tmpPath);
            $recapSheet = $spreadsheet->getSheetByName('Rekap absen');
            $this->assertNotNull($recapSheet);

            // 2026-11-09 & 2026-11-10 must contain 'ST'
            $foundSt = false;
            foreach ($recapSheet->toArray() as $row) {
                if (in_array('ST', $row, true)) {
                    $foundSt = true;
                    break;
                }
            }
            $this->assertTrue($foundSt);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_admin_can_trigger_input_surat_tugas_action_on_manage_monthly_closing(): void
    {
        $file = UploadedFile::fake()->image('bukti_st.jpg');

        $this->actingAs($this->adminUser);
        Livewire::test(ManageMonthlyClosing::class)
            ->callAction('input_surat_tugas', [
                'employee_id' => $this->employee->id,
                'start_date' => '2026-11-12',
                'end_date' => '2026-11-12',
                'duty_letter_number' => 'ST-303/WPB.08/2026',
                'notes' => 'Tugas dinas luar',
                'duty_letter_path' => $file,
            ])
            ->assertHasNoActionErrors();

        $attendance = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', '2026-11-12')
            ->first();

        $this->assertNotNull($attendance);
        $this->assertSame(Attendance::STATUS_DUTY, $attendance->status);
        $this->assertSame('ST-303/WPB.08/2026', $attendance->duty_letter_number);
        $this->assertSame($this->adminUser->id, $attendance->duty_letter_uploaded_by);
        $this->assertNotNull($attendance->duty_letter_path);
    }

    public function test_leave_request_type_duty_leave_requires_attachment(): void
    {
        $this->expectException(ValidationException::class);

        app(LeaveRequestService::class)->submit($this->employee, [
            'leave_type' => LeaveRequest::TYPE_DUTY_LEAVE,
            'start_date' => '2026-11-16',
            'end_date' => '2026-11-16',
            'reason' => 'Dinas luar kota',
            'attachment_path' => null,
        ]);
    }

    public function test_locked_period_blocks_surat_tugas_submission(): void
    {
        $this->closingService->closePeriod(2026, 11, $this->adminUser);

        $this->expectException(ValidationException::class);

        $this->dutyService->recordDutyAssignment(
            $this->employee,
            Carbon::parse('2026-11-18', 'Asia/Jakarta'),
            Carbon::parse('2026-11-18', 'Asia/Jakarta'),
            'duty-letters/mock.pdf',
            $this->adminUser,
            'ST-LOCKED',
            'Should fail'
        );
    }

    public function test_cutoff_22_to_21_psw_and_lupa_absen_over_3_days_rules(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        try {
            // 1. Date inside cut-off 22 OKT - 21 NOV 2026: 2026-10-22 (TL 1 = 0.5%)
            Attendance::create([
                'employee_id' => $this->employee->id,
                'position_id' => $this->employee->position_id,
                'date' => '2026-10-22',
                'check_in_at' => Carbon::parse('2026-10-22 06:50:00', 'Asia/Jakarta'),
                'check_out_at' => Carbon::parse('2026-10-22 18:05:00', 'Asia/Jakarta'),
                'status' => Attendance::STATUS_LATE_TL,
                'check_out_status' => Attendance::CHECK_OUT_ON_TIME,
                'tl_category' => Attendance::TL_1,
                'deduction_percentage' => 0.50,
            ]);

            // 2. Date inside cut-off: PSW 2 (45 min early leave = 1.0%)
            Attendance::create([
                'employee_id' => $this->employee->id,
                'position_id' => $this->employee->position_id,
                'date' => '2026-11-02',
                'check_in_at' => Carbon::parse('2026-11-02 06:20:00', 'Asia/Jakarta'),
                'check_out_at' => Carbon::parse('2026-11-02 17:15:00', 'Asia/Jakarta'),
                'status' => Attendance::STATUS_ON_TIME,
                'check_out_status' => Attendance::CHECK_OUT_PSW,
                'early_leave_minutes' => 45,
                'psw_category' => Attendance::PSW_2,
                'psw_deduction_percentage' => 1.00,
                'deduction_percentage' => 0.00,
            ]);

            // 3. 4 days missing check_out (Lupa Absen > 3 hk => +2.5% deduction)
            foreach (['2026-11-03', '2026-11-04', '2026-11-05', '2026-11-06'] as $lupaDate) {
                Attendance::create([
                    'employee_id' => $this->employee->id,
                    'position_id' => $this->employee->position_id,
                    'date' => $lupaDate,
                    'check_in_at' => Carbon::parse("{$lupaDate} 06:25:00", 'Asia/Jakarta'),
                    'check_out_at' => null,
                    'status' => Attendance::STATUS_ON_TIME,
                    'tl_category' => Attendance::TL_NONE,
                    'deduction_percentage' => 0.00,
                ]);
            }

            // 4. Date OUTSIDE cut-off (2026-11-22 belongs to Dec 2026 cut-off, NOT Nov 2026)
            Attendance::create([
                'employee_id' => $this->employee->id,
                'position_id' => $this->employee->position_id,
                'date' => '2026-11-22',
                'check_in_at' => Carbon::parse('2026-11-22 08:30:00', 'Asia/Jakarta'),
                'check_out_at' => Carbon::parse('2026-11-22 18:00:00', 'Asia/Jakarta'),
                'status' => Attendance::STATUS_LATE_TL,
                'tl_category' => Attendance::TL_3,
                'deduction_percentage' => 1.50,
            ]);

            $novData = $this->closingService->getPayrollData(2026, 11, $this->employee->id);
            $novItem = $novData['items'][0];

            $this->assertSame('22 OKT - 21 NOV 2026', $novData['cutoff_period_label']);
            $this->assertSame(1, $novItem['tl_psw_1_count']);
            $this->assertSame(1, $novItem['tl_psw_2_count']);
            $this->assertSame(0, $novItem['tl_psw_3_count']); // Nov 22 excluded!
            $this->assertSame(4, $novItem['lupa_absen_count']);
            $this->assertEquals(2.50, $novItem['lupa_absen_deduction_percentage']);
            // Total = 0.5% (TL1 on Oct 22) + 1.0% (PSW2 on Nov 2) + 2.5% (4x Lupa Absen) = 4.0%
            $this->assertEquals(4.00, $novItem['accumulation_1_tl_percentage']);
            $this->assertSame('4,0%', $novItem['total_potongan_display']);

            // Verify Dec 2026 picks up Nov 22 (TL 3 = 1.5%)
            $decData = $this->closingService->getPayrollData(2026, 12, $this->employee->id);
            $decItem = $decData['items'][0];
            $this->assertSame('22 NOV - 21 DES 2026', $decData['cutoff_period_label']);
            $this->assertSame(1, $decItem['tl_psw_3_count']);
            $this->assertEquals(1.50, $decItem['accumulation_1_tl_percentage']);
        } finally {
            Carbon::setTestNow();
        }
    }
}
