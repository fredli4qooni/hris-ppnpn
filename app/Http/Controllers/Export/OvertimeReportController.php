<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Models\MonthlyPeriodClosing;
use App\Models\OvertimeMasterOrder;
use App\Models\OvertimeRequest;
use App\Models\OvertimeSetting;
use App\Models\User;
use App\Services\OvertimeRecapExcelBuilder;
use App\Services\OvertimeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OvertimeReportController extends Controller
{
    public function __construct(
        protected OvertimeService $overtimeService,
        protected OvertimeRecapExcelBuilder $excelBuilder
    ) {}

    /**
     * Authorize access for backoffice roles or listed employee on SPTPL.
     */
    private function authorizeRequestAccess(OvertimeRequest $overtimeRequest): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        if ($user->hasRole('admin') || $user->hasRole('atasan') || $user->hasRole('supervisor')) {
            return;
        }

        $employeeId = $user->employee?->id;
        if ($employeeId && $overtimeRequest->items()->where('employee_id', $employeeId)->exists()) {
            return;
        }

        abort(403, 'Anda tidak berwenang mengakses dokumen surat perintah lembur ini.');
    }

    /**
     * Render printable SPTPL document (guarding signature block from page splitting).
     */
    public function printRequest(OvertimeRequest $overtimeRequest): View
    {
        $this->authorizeRequestAccess($overtimeRequest);
        $overtimeRequest->load(['items.employee.position', 'proposer', 'approver', 'masterOrder']);
        $settings = OvertimeSetting::current();

        return view('exports.overtime-sptpl-pdf', [
            'overtimeRequest' => $overtimeRequest,
            'settings' => $settings,
        ]);
    }

    /**
     * Render printable SPKL monthly master order + compiled approved SPTPL attachments.
     */
    public function printMasterOrder(OvertimeMasterOrder $overtimeMasterOrder): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || (! $user->hasRole('admin') && ! $user->hasRole('atasan') && ! $user->hasRole('supervisor'))) {
            abort(403);
        }

        $attachments = OvertimeRequest::with(['items.employee'])
            ->where('request_type', OvertimeRequest::TYPE_WITH_LETTER)
            ->where('status', OvertimeRequest::STATUS_APPROVED)
            ->whereYear('start_date', $overtimeMasterOrder->period_year)
            ->whereMonth('start_date', $overtimeMasterOrder->period_month)
            ->orderBy('start_date')
            ->orderBy('sequence_number')
            ->get();

        return view('exports.overtime-spkl-pdf', [
            'masterOrder' => $overtimeMasterOrder,
            'attachments' => $attachments,
            'settings' => OvertimeSetting::current(),
        ]);
    }

    /**
     * Render all approved SPTPL documents in a single monthly print bundle.
     */
    public function printMonthlySptplBundle(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || (! $user->hasRole('admin') && ! $user->hasRole('atasan') && ! $user->hasRole('supervisor'))) {
            abort(403);
        }

        $year = (int) $request->input('year', now('Asia/Jakarta')->year);
        $month = (int) $request->input('month', now('Asia/Jakarta')->month);
        $monthName = MonthlyPeriodClosing::MONTH_NAMES[$month] ?? (string) $month;

        $requests = OvertimeRequest::with(['items.employee.position', 'proposer', 'approver', 'masterOrder'])
            ->where('request_type', OvertimeRequest::TYPE_WITH_LETTER)
            ->where('status', OvertimeRequest::STATUS_APPROVED)
            ->whereYear('start_date', $year)
            ->whereMonth('start_date', $month)
            ->orderBy('start_date')
            ->orderBy('sequence_number')
            ->get();

        return view('exports.overtime-sptpl-bundle-pdf', [
            'requests' => $requests,
            'year' => $year,
            'month' => $month,
            'periodLabel' => "{$monthName} {$year}",
            'settings' => OvertimeSetting::current(),
        ]);
    }

    /**
     * Export monthly overtime recapitulation as multi-sheet `.xlsx` aligned with `template/Format Lembur PPNPN.xlsx`
     * (hours, >= 2h meal-eligible days, activity descriptions, & potential/SPTPL breakdown; no Rupiah tariffs).
     */
    public function exportRecapExcel(Request $request): StreamedResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || (! $user->hasRole('admin') && ! $user->hasRole('atasan') && ! $user->hasRole('supervisor'))) {
            abort(403);
        }

        $year = (int) $request->input('year', now('Asia/Jakarta')->year);
        $month = (int) $request->input('month', now('Asia/Jakarta')->month);
        $rawScope = (string) $request->input('scope', 'all');
        $scope = in_array($rawScope, ['all', 'potential', 'sptpl'], true) ? $rawScope : 'all';

        $recap = $this->overtimeService->getMonthlyOvertimeRecap($year, $month);
        $settings = OvertimeSetting::current();

        $fileName = match ($scope) {
            'potential' => "Potensi_Lembur_PPNPN_{$year}_{$month}.xlsx",
            'sptpl' => "SPTPL_Lembur_PPNPN_{$year}_{$month}.xlsx",
            default => "Rekap_Lembur_PPNPN_{$year}_{$month}.xlsx",
        };

        $spreadsheet = $this->excelBuilder->build($recap, $settings, $scope);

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
     * Render printable PDF monthly overtime recapitulation.
     */
    public function exportRecapPdf(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || (! $user->hasRole('admin') && ! $user->hasRole('atasan') && ! $user->hasRole('supervisor'))) {
            abort(403);
        }

        $year = (int) $request->input('year', now('Asia/Jakarta')->year);
        $month = (int) $request->input('month', now('Asia/Jakarta')->month);
        $recap = $this->overtimeService->getMonthlyOvertimeRecap($year, $month);

        return view('exports.overtime-recap-pdf', [
            'recap' => $recap,
            'settings' => OvertimeSetting::current(),
        ]);
    }
}
