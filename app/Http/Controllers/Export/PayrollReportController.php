<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Models\OvertimeSetting;
use App\Models\User;
use App\Services\AttendanceRecapExcelBuilder;
use App\Services\MonthlyClosingService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollReportController extends Controller
{
    public function __construct(
        protected MonthlyClosingService $closingService,
        protected AttendanceRecapExcelBuilder $excelBuilder
    ) {}

    /**
     * Ensure the active user is authorized (Admin or Atasan/PPK).
     */
    protected function authorizeAccess(): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user || (! $user->hasRole('admin') && ! $user->hasRole('atasan'))) {
            abort(403, 'Akses ditolak. Hanya Administrator dan Pejabat Pembuat Komitmen (PPK) yang berwenang mengunduh berkas rekapitulasi absensi.');
        }
    }

    /**
     * Export monthly attendance recap report as native multi-sheet `.xlsx` matching `template/Format Absensi PPNPN.xlsx`.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $this->authorizeAccess();

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $payrollData = $this->closingService->getPayrollData($year, $month);
        $dailyRecapData = $this->closingService->buildDailyRecapData($year, $month);
        $settings = OvertimeSetting::current();
        $printedAt = Carbon::now('Asia/Jakarta')->locale('id');
        $fileName = "Rekap_Absensi_PPNPN_{$payrollData['year']}_{$payrollData['month']}.xlsx";

        $spreadsheet = $this->excelBuilder->build($payrollData, $dailyRecapData, $settings, $printedAt);

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Render the official 2-page printable / PDF view (Page 1: `Potongan - Keu`, Page 2: Landscape `Rekap absen` matrix).
     */
    public function exportPdf(Request $request): View
    {
        $this->authorizeAccess();

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        $data = $this->closingService->getPayrollData($year, $month);
        $data['dailyRecap'] = $this->closingService->buildDailyRecapData($year, $month);
        $settings = OvertimeSetting::current();
        $data['printedAt'] = Carbon::now('Asia/Jakarta')->locale('id');
        $data['settings'] = $settings;
        $data['ppkName'] = $settings->getPpkName();
        $data['ppkTitle'] = $settings->getPpkTitle();
        $data['ppkNip'] = $settings->getPpkNip();
        $data['spkNumber'] = $settings->getSpkNumber();

        return view('exports.payroll-report-pdf', $data);
    }
}
