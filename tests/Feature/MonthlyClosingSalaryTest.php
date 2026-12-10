<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageMonthlyClosing;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeMonthlySalary;
use App\Models\User;
use App\Services\MonthlyClosingService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MonthlyClosingSalaryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $atasan;

    protected Employee $employee;

    protected MonthlyClosingService $closingService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->admin = User::where('username', 'admin')->firstOrFail();
        $this->atasan = User::where('username', 'atasan')->firstOrFail();
        $this->employee = Employee::where('employee_code', 'PPNPN-2025-001')->firstOrFail();
        $this->employee->update(['base_salary' => 3200000]);

        $this->closingService = app(MonthlyClosingService::class);
    }

    public function test_admin_can_override_salary_for_single_month_without_affecting_other_months(): void
    {
        Attendance::create([
            'employee_id' => $this->employee->id,
            'position_id' => $this->employee->position_id,
            'date' => '2026-12-08',
            'check_in_at' => Carbon::create(2026, 12, 8, 8, 20, 0, 'Asia/Jakarta'),
            'status' => Attendance::STATUS_LATE_TL,
            'tl_category' => Attendance::TL_2,
            'late_minutes' => 50,
            'deduction_percentage' => 1.00,
        ]);

        $this->actingAs($this->admin);
        Livewire::withQueryParams(['year' => 2026, 'month' => 12])
            ->test(ManageMonthlyClosing::class)
            ->call('updateMonthlySalary', $this->employee->id, 3600000, false, 'Penyesuaian khusus Desember')
            ->assertReturned(fn (array $res): bool => $res['ok'] === true);

        // Master salary untouched
        $this->assertSame(3200000.0, (float) $this->employee->fresh()->base_salary);

        // Dec 2026 uses 3,600,000 and recalculates 1% TL deduction = 36,000
        $decPayroll = $this->closingService->getPayrollData(2026, 12, $this->employee->id);
        $decItem = $decPayroll['items'][0];
        $this->assertSame(3600000.0, (float) $decItem['base_salary']);
        $this->assertTrue($decItem['has_salary_override']);
        $this->assertSame(36000.0, (float) $decItem['accumulation_1_tl_amount']);
        $this->assertSame(3564000.0, (float) $decItem['net_salary']);

        // Nov 2026 and Jan 2027 remain at 3,200,000
        $novPayroll = $this->closingService->getPayrollData(2026, 11, $this->employee->id);
        $janPayroll = $this->closingService->getPayrollData(2027, 1, $this->employee->id);
        $this->assertSame(3200000.0, (float) $novPayroll['items'][0]['base_salary']);
        $this->assertSame(3200000.0, (float) $janPayroll['items'][0]['base_salary']);

        // Reset restores Dec 2026 back to default 3,200,000
        Livewire::withQueryParams(['year' => 2026, 'month' => 12])
            ->test(ManageMonthlyClosing::class)
            ->call('resetMonthlySalary', $this->employee->id)
            ->assertReturned(fn (array $res): bool => $res['ok'] === true);

        $decAfterReset = $this->closingService->getPayrollData(2026, 12, $this->employee->id);
        $this->assertSame(3200000.0, (float) $decAfterReset['items'][0]['base_salary']);
        $this->assertFalse($decAfterReset['items'][0]['has_salary_override']);
    }

    public function test_updating_salary_as_new_default_snapshots_prior_months_automatically(): void
    {
        // Employee has attendance in Oct 2026 and Dec 2026 at old salary 3,200,000
        Attendance::create([
            'employee_id' => $this->employee->id,
            'position_id' => $this->employee->position_id,
            'date' => '2026-10-12',
            'check_in_at' => Carbon::create(2026, 10, 12, 7, 10, 0, 'Asia/Jakarta'),
            'status' => Attendance::STATUS_ON_TIME,
        ]);

        // Admin raises salary starting January 2027 to 3,800,000 and marks applyAsDefault = true
        $this->closingService->updateEmployeeMonthlySalary(
            $this->employee,
            2027,
            1,
            3800000,
            true,
            'Kenaikan honorarium tahun 2027',
            $this->admin
        );

        // Master default updated to 3,800,000
        $this->assertSame(3800000.0, (float) $this->employee->fresh()->base_salary);

        // Jan 2027 and Feb 2027 use new 3,800,000
        $janData = $this->closingService->getPayrollData(2027, 1, $this->employee->id);
        $febData = $this->closingService->getPayrollData(2027, 2, $this->employee->id);
        $this->assertSame(3800000.0, (float) $janData['items'][0]['base_salary']);
        $this->assertSame(3800000.0, (float) $febData['items'][0]['base_salary']);

        // Prior months (Dec 2026 & Oct 2026) were automatically snapshotted at old 3,200,000!
        $decData = $this->closingService->getPayrollData(2026, 12, $this->employee->id);
        $octData = $this->closingService->getPayrollData(2026, 10, $this->employee->id);
        $this->assertSame(3200000.0, (float) $decData['items'][0]['base_salary']);
        $this->assertTrue($decData['items'][0]['is_salary_snapshot']);
        $this->assertSame(3200000.0, (float) $octData['items'][0]['base_salary']);
        $this->assertTrue($octData['items'][0]['is_salary_snapshot']);
    }

    public function test_closing_period_snapshots_salaries_and_blocks_further_edits(): void
    {
        $this->closingService->closePeriod(2026, 11, $this->admin, 'Tutup bulan November');

        $this->assertDatabaseHas('employee_monthly_salaries', [
            'employee_id' => $this->employee->id,
            'period_year' => 2026,
            'period_month' => 11,
            'is_snapshot' => true,
        ]);

        // Even if master employee salary is changed directly later, closed Nov 2026 stays 3,200,000
        $this->employee->update(['base_salary' => 4100000]);
        $novData = $this->closingService->getPayrollData(2026, 11, $this->employee->id);
        $this->assertSame(3200000.0, (float) $novData['items'][0]['base_salary']);

        // Direct update on locked period throws DomainException
        $this->expectException(DomainException::class);
        $this->closingService->updateEmployeeMonthlySalary(
            $this->employee,
            2026,
            11,
            3900000,
            false,
            'Percobaan ubah periode terkunci',
            $this->admin
        );
    }

    public function test_non_admin_cannot_update_monthly_salary(): void
    {
        $this->expectException(AuthorizationException::class);

        $this->closingService->updateEmployeeMonthlySalary(
            $this->employee,
            2026,
            12,
            3500000,
            false,
            'Coba ubah oleh atasan',
            $this->atasan
        );
    }

    public function test_closing_page_displays_only_non_financial_tl_percentages_and_period_lock_status(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/manage-monthly-closing?year=2026&month=12')
            ->assertOk()
            ->assertSee('TERBUKA (DRAF BERJALAN)')
            ->assertSee('Akumulasi 1 (% TL)')
            ->assertDontSee('Gaji Pokok')
            ->assertDontSee('Honor Bersih')
            ->assertDontSee('Rp ');

        $this->closingService->closePeriod(2026, 12, $this->admin);

        $this->actingAs($this->admin)
            ->get('/admin/manage-monthly-closing?year=2026&month=12')
            ->assertOk()
            ->assertSee('TERKUNCI (READ ONLY)')
            ->assertDontSee('Gaji Pokok')
            ->assertDontSee('Honor Bersih')
            ->assertDontSee('Rp ');

        $this->assertSame(1, EmployeeMonthlySalary::where('employee_id', $this->employee->id)->where('period_year', 2026)->where('period_month', 12)->count());
    }
}
