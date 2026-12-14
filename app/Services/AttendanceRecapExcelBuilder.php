<?php

namespace App\Services;

use App\Models\OvertimeSetting;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AttendanceRecapExcelBuilder
{
    /**
     * Build the 3-sheet Attendance Recap Workbook matching `template/Format Absensi PPNPN.xlsx`:
     * Sheet 1: `Potongan - Keu` (Summary A-E)
     * Sheet 2: `Rekap absen` (Daily Status Matrix 22-21)
     * Sheet 3: `datang pulang` (Daily Timestamp Diagnostics)
     *
     * @param  array<string, mixed>  $payrollData
     * @param  array<string, mixed>  $dailyRecapData
     */
    public function build(
        array $payrollData,
        array $dailyRecapData,
        OvertimeSetting $settings,
        Carbon $printedAt
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('HRIS PPNPN Kanwil DJPb Provinsi Lampung')
            ->setTitle('Rekapitulasi Kehadiran PPNPN - '.$payrollData['cutoff_period_label'])
            ->setSubject('Rekapitulasi Kehadiran & Ketidakhadiran PPNPN');

        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $summarySheet = $spreadsheet->getActiveSheet();
        $summarySheet->setTitle('Potongan - Keu');

        $recapSheet = $spreadsheet->createSheet();
        $recapSheet->setTitle('Rekap absen');

        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('datang pulang');

        // Build Sheet 2 first to capture exact range coordinates for live VLOOKUP references on Sheet 1
        $recapMeta = $this->populateRecapSheet($recapSheet, $payrollData, $dailyRecapData);
        $this->populateSummarySheet($summarySheet, $payrollData, $settings, $printedAt, $recapMeta);
        $this->populateDatangPulangSheet($detailSheet, $dailyRecapData);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Sheet 2: `Rekap absen` (Daily Attendance Matrix for Satpam & Non Satpam, cut-off 22-21).
     *
     * @param  array<string, mixed>  $payrollData
     * @param  array<string, mixed>  $dailyRecapData
     * @return array{
     *     start_row: int,
     *     end_row: int,
     *     last_summary_col: string,
     *     lupa_col_idx: int,
     *     tl1_col_idx: int,
     *     tl2_col_idx: int,
     *     tl3_col_idx: int
     * }
     */
    private function populateRecapSheet(Worksheet $sheet, array $payrollData, array $dailyRecapData): array
    {
        $dates = $dailyRecapData['dates'];
        $totalDays = count($dates);
        $monthSpans = $dailyRecapData['month_spans'];
        $satpamRows = $dailyRecapData['satpam_rows'];
        $nonSatpamRows = $dailyRecapData['non_satpam_rows'];

        $lastDateColIdx = 1 + $totalDays; // Col B (2) .. last date col
        $lastDateCol = Coordinate::stringFromColumnIndex($lastDateColIdx);

        $helperColIdx = $lastDateColIdx + 1;
        $helperCol = Coordinate::stringFromColumnIndex($helperColIdx);

        $summaryStartIdx = $helperColIdx + 1;
        $summaryHeaders = [
            'P',
            'M',
            'Hari Kerja',
            'Libur',
            'Hadir',
            'ST',
            'Izin',
            'Cuti',
            'Sakit',
            'Abstain',
            'Lupa',
            'TL1/PSW1',
            'TL2/PSW2',
            'TL3/PSW3',
        ];
        $lastSummaryIdx = $summaryStartIdx + count($summaryHeaders) - 1;
        $lastSummaryCol = Coordinate::stringFromColumnIndex($lastSummaryIdx);

        $colP = Coordinate::stringFromColumnIndex($summaryStartIdx);
        $colM = Coordinate::stringFromColumnIndex($summaryStartIdx + 1);
        $colWork = Coordinate::stringFromColumnIndex($summaryStartIdx + 2);
        $colLibur = Coordinate::stringFromColumnIndex($summaryStartIdx + 3);
        $colHadir = Coordinate::stringFromColumnIndex($summaryStartIdx + 4);
        $colSt = Coordinate::stringFromColumnIndex($summaryStartIdx + 5);
        $colIzin = Coordinate::stringFromColumnIndex($summaryStartIdx + 6);
        $colCuti = Coordinate::stringFromColumnIndex($summaryStartIdx + 7);
        $colSakit = Coordinate::stringFromColumnIndex($summaryStartIdx + 8);
        $colAlpha = Coordinate::stringFromColumnIndex($summaryStartIdx + 9);
        $colLupa = Coordinate::stringFromColumnIndex($summaryStartIdx + 10);
        $colTl1 = Coordinate::stringFromColumnIndex($summaryStartIdx + 11);
        $colTl2 = Coordinate::stringFromColumnIndex($summaryStartIdx + 12);
        $colTl3 = Coordinate::stringFromColumnIndex($summaryStartIdx + 13);

        // Title Row 1-2
        $sheet->mergeCells("A1:{$lastDateCol}2");
        $sheet->setCellValue('A1', 'JADWAL JAGA '.$dailyRecapData['cutoff_label']);
        $sheet->getStyle("A1:{$lastDateCol}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '0B2A4A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(18);

        // Row 3: Section label + month spans + total tanggal indicator
        $sheet->setCellValue('A3', 'Satpam');
        $sheet->getStyle('A3')->getFont()->setBold(true);

        $spanStartIdx = 2;
        foreach ($monthSpans as $span) {
            $spanEndIdx = $spanStartIdx + $span['col_count'] - 1;
            $cStart = Coordinate::stringFromColumnIndex($spanStartIdx);
            $cEnd = Coordinate::stringFromColumnIndex($spanEndIdx);
            if ($spanEndIdx > $spanStartIdx) {
                $sheet->mergeCells("{$cStart}3:{$cEnd}3");
            }
            $sheet->setCellValue("{$cStart}3", $span['label']);
            $sheet->getStyle("{$cStart}3:{$cEnd}3")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '0B2A4A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $spanStartIdx = $spanEndIdx + 1;
        }

        $sheet->setCellValue("{$helperCol}3", 'Total tanggal');
        $sheet->setCellValue("{$colWork}3", "=COUNTIF(B4:{$lastDateCol}4,\">0\")");

        // Row 4: Header row for Satpam table
        $sheet->setCellValue('A4', 'Nama');
        foreach ($dates as $idx => $d) {
            $colLetter = Coordinate::stringFromColumnIndex(2 + $idx);
            $sheet->setCellValue("{$colLetter}4", $d['day']);
            if ($d['is_holiday']) {
                $sheet->getStyle("{$colLetter}4")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $d['is_national_holiday'] ? 'FEE2E2' : 'F1F5F9']],
                    'font' => ['color' => ['rgb' => $d['is_national_holiday'] ? 'B91C1C' : '64748B'], 'bold' => true],
                ]);
            }
        }
        foreach ($summaryHeaders as $sIdx => $sHeader) {
            $colLetter = Coordinate::stringFromColumnIndex($summaryStartIdx + $sIdx);
            $sheet->setCellValue("{$colLetter}4", $sHeader);
        }
        $sheet->getStyle("A4:{$lastSummaryCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '475569']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        $rowCursor = 5;
        $recapDataStartRow = $rowCursor;

        // Satpam Rows
        foreach ($satpamRows as $empRow) {
            $this->writeRecapEmployeeRow($sheet, $rowCursor, $empRow, $dates, $lastDateCol, [
                'P' => $colP,
                'M' => $colM,
                'work' => $colWork,
                'libur' => $colLibur,
                'hadir' => $colHadir,
                'st' => $colSt,
                'izin' => $colIzin,
                'cuti' => $colCuti,
                'sakit' => $colSakit,
                'alpha' => $colAlpha,
                'lupa' => $colLupa,
                'tl1' => $colTl1,
                'tl2' => $colTl2,
                'tl3' => $colTl3,
            ], true, $lastSummaryCol);
            $rowCursor++;
        }
        $satpamEndRow = $rowCursor - 1;

        // Non-Satpam Section
        $rowCursor++; // Visual gap matching template
        $sheet->setCellValue("A{$rowCursor}", 'Non Satpam');
        $sheet->getStyle("A{$rowCursor}")->getFont()->setBold(true);
        $rowCursor++;

        // Holiday marker row (`Hari Libur?` with `L`)
        $sheet->setCellValue("A{$rowCursor}", 'Hari Libur?');
        $sheet->getStyle("A{$rowCursor}")->getFont()->setItalic(true)->setSize(9);
        foreach ($dates as $idx => $d) {
            $colLetter = Coordinate::stringFromColumnIndex(2 + $idx);
            if ($d['is_holiday']) {
                $sheet->setCellValue("{$colLetter}{$rowCursor}", 'L');
                $sheet->getStyle("{$colLetter}{$rowCursor}")->applyFromArray([
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'font' => ['bold' => true, 'size' => 8, 'color' => ['rgb' => $d['is_national_holiday'] ? 'B91C1C' : '64748B']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $d['is_national_holiday'] ? 'FEE2E2' : 'F1F5F9']],
                ]);
            }
        }
        $rowCursor++;

        // Non-Satpam date & summary header row
        $sheet->setCellValue("A{$rowCursor}", 'Nama');
        foreach ($dates as $idx => $d) {
            $colLetter = Coordinate::stringFromColumnIndex(2 + $idx);
            $sheet->setCellValue("{$colLetter}{$rowCursor}", "={$colLetter}4");
        }
        $sheet->setCellValue("{$helperCol}{$rowCursor}", 'Rumus');
        foreach ($summaryHeaders as $sIdx => $sHeader) {
            $colLetter = Coordinate::stringFromColumnIndex($summaryStartIdx + $sIdx);
            $sheet->setCellValue("{$colLetter}{$rowCursor}", $sIdx < 2 ? '' : $sHeader);
        }
        $sheet->getStyle("A{$rowCursor}:{$lastSummaryCol}{$rowCursor}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '475569']]],
        ]);
        $sheet->getRowDimension($rowCursor)->setRowHeight(22);
        $rowCursor++;

        $nonSatpamStartRow = $rowCursor;
        foreach ($nonSatpamRows as $empRow) {
            $this->writeRecapEmployeeRow($sheet, $rowCursor, $empRow, $dates, $lastDateCol, [
                'P' => $colP,
                'M' => $colM,
                'work' => $colWork,
                'libur' => $colLibur,
                'hadir' => $colHadir,
                'st' => $colSt,
                'izin' => $colIzin,
                'cuti' => $colCuti,
                'sakit' => $colSakit,
                'alpha' => $colAlpha,
                'lupa' => $colLupa,
                'tl1' => $colTl1,
                'tl2' => $colTl2,
                'tl3' => $colTl3,
            ], false, $lastSummaryCol);
            $rowCursor++;
        }
        $nonSatpamEndRow = $rowCursor - 1;
        $recapDataEndRow = max($recapDataStartRow, $nonSatpamEndRow);

        // Totals Row
        $rowCursor++;
        $sheet->setCellValue("{$colWork}{$rowCursor}", 'Total');
        foreach ([$colSt, $colIzin, $colCuti, $colSakit, $colAlpha, $colLupa, $colTl1, $colTl2, $colTl3] as $sumCol) {
            $parts = [];
            if ($satpamEndRow >= $recapDataStartRow) {
                $parts[] = "{$sumCol}{$recapDataStartRow}:{$sumCol}{$satpamEndRow}";
            }
            if ($nonSatpamEndRow >= $nonSatpamStartRow) {
                $parts[] = "{$sumCol}{$nonSatpamStartRow}:{$sumCol}{$nonSatpamEndRow}";
            }
            $sheet->setCellValue("{$sumCol}{$rowCursor}", $parts !== [] ? '=SUM('.implode(',', $parts).')' : 0);
        }
        $sheet->getStyle("{$colWork}{$rowCursor}:{$lastSummaryCol}{$rowCursor}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Legend row
        $rowCursor += 2;
        $sheet->setCellValue(
            "A{$rowCursor}",
            'Keterangan Kode: h = Hadir | P = Satpam Shift Pagi | M = Satpam Shift Malam | ST = Surat Tugas (Dianggap Hadir) | C = Cuti | I = Izin | S = Sakit | A = Alpa | L = Lupa Absen | TL1-3 / PSW1-3 = Keterlambatan / Pulang Awal'
        );
        $sheet->getStyle("A{$rowCursor}")->getFont()->setItalic(true)->setSize(8);

        // Column widths & print setup
        $sheet->getColumnDimension('A')->setWidth(28);
        for ($i = 2; $i <= $lastDateColIdx; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(4.5);
        }
        $sheet->getColumnDimension($helperCol)->setWidth(6);
        for ($i = $summaryStartIdx; $i <= $lastSummaryIdx; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(9.5);
        }

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        return [
            'start_row' => $recapDataStartRow,
            'end_row' => $recapDataEndRow,
            'last_summary_col' => $lastSummaryCol,
            'lupa_col_idx' => ($summaryStartIdx + 10),
            'tl1_col_idx' => ($summaryStartIdx + 11),
            'tl2_col_idx' => ($summaryStartIdx + 12),
            'tl3_col_idx' => ($summaryStartIdx + 13),
        ];
    }

    /**
     * Write a single employee row into `Rekap absen` with daily status codes and live Excel COUNTIF formulas.
     *
     * @param  array<string, mixed>  $empRow
     * @param  list<array<string, mixed>>  $dates
     * @param  array<string, string>  $sumCols
     */
    private function writeRecapEmployeeRow(
        Worksheet $sheet,
        int $rowNum,
        array $empRow,
        array $dates,
        string $lastDateCol,
        array $sumCols,
        bool $isSatpam,
        string $lastSummaryCol
    ): void {
        $sheet->setCellValue("A{$rowNum}", $empRow['name_upper']);
        $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true)->setSize(9);

        foreach ($dates as $idx => $d) {
            $colLetter = Coordinate::stringFromColumnIndex(2 + $idx);
            $code = $empRow['cells'][$d['date']]['code'] ?? '';
            if ($code !== '') {
                $sheet->setCellValue("{$colLetter}{$rowNum}", $code);
            }

            if ($code === 'ST') {
                $sheet->getStyle("{$colLetter}{$rowNum}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0E7FF']],
                    'font' => ['bold' => true, 'size' => 8, 'color' => ['rgb' => '3730A3']],
                ]);
            } elseif (in_array($code, ['TL1', 'TL2', 'TL3', 'PSW1', 'PSW2', 'PSW3', 'A', 'L'], true)) {
                $sheet->getStyle("{$colLetter}{$rowNum}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
                    'font' => ['bold' => true, 'size' => 8, 'color' => ['rgb' => '991B1B']],
                ]);
            } elseif (in_array($code, ['C', 'I', 'S'], true)) {
                $sheet->getStyle("{$colLetter}{$rowNum}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0F2FE']],
                    'font' => ['bold' => true, 'size' => 8, 'color' => ['rgb' => '0369A1']],
                ]);
            } elseif ($d['is_holiday']) {
                $sheet->getStyle("{$colLetter}{$rowNum}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $d['is_national_holiday'] ? 'FEF2F2' : 'F8FAFC']],
                ]);
            }
        }

        $range = "\$B{$rowNum}:\${$lastDateCol}{$rowNum}";

        if ($isSatpam) {
            $sheet->setCellValue("{$sumCols['P']}{$rowNum}", "=COUNTIF({$range},\"P\")");
            $sheet->setCellValue("{$sumCols['M']}{$rowNum}", "=COUNTIF({$range},\"M\")");
        }

        $sheet->setCellValue("{$sumCols['libur']}{$rowNum}", "=COUNTBLANK(B{$rowNum}:{$lastDateCol}{$rowNum})");
        $sheet->setCellValue("{$sumCols['work']}{$rowNum}", "=\${$sumCols['work']}\$3-{$sumCols['libur']}{$rowNum}");

        if ($isSatpam) {
            $sheet->setCellValue(
                "{$sumCols['hadir']}{$rowNum}",
                "={$sumCols['P']}{$rowNum}+{$sumCols['M']}{$rowNum}+{$sumCols['st']}{$rowNum}+{$sumCols['lupa']}{$rowNum}+{$sumCols['tl1']}{$rowNum}+{$sumCols['tl2']}{$rowNum}+COUNTIF({$range},\"TL3\")+COUNTIF({$range},\"PSW3\")"
            );
        } else {
            $sheet->setCellValue(
                "{$sumCols['hadir']}{$rowNum}",
                "=COUNTIF({$range},\"h\")+{$sumCols['st']}{$rowNum}+{$sumCols['lupa']}{$rowNum}+{$sumCols['tl1']}{$rowNum}+{$sumCols['tl2']}{$rowNum}+COUNTIF({$range},\"TL3\")+COUNTIF({$range},\"PSW3\")"
            );
        }

        $sheet->setCellValue("{$sumCols['st']}{$rowNum}", "=COUNTIF({$range},\"ST\")");
        $sheet->setCellValue("{$sumCols['izin']}{$rowNum}", "=COUNTIF({$range},\"I\")");
        $sheet->setCellValue("{$sumCols['cuti']}{$rowNum}", "=COUNTIF({$range},\"C\")");
        $sheet->setCellValue("{$sumCols['sakit']}{$rowNum}", "=COUNTIF({$range},\"S\")");
        $sheet->setCellValue("{$sumCols['alpha']}{$rowNum}", "=COUNTIF({$range},\"A\")");
        $sheet->setCellValue("{$sumCols['lupa']}{$rowNum}", "=COUNTIF({$range},\"L\")");
        $sheet->setCellValue("{$sumCols['tl1']}{$rowNum}", "=COUNTIF({$range},\"TL1\")+COUNTIF({$range},\"PSW1\")");
        $sheet->setCellValue("{$sumCols['tl2']}{$rowNum}", "=COUNTIF({$range},\"TL2\")+COUNTIF({$range},\"PSW2\")");
        $sheet->setCellValue("{$sumCols['tl3']}{$rowNum}", "=COUNTIF({$range},\"TL3\")+COUNTIF({$range},\"PSW3\")+COUNTIF({$range},\"A\")");

        $sheet->getStyle("B{$rowNum}:{$lastSummaryCol}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A{$rowNum}:{$lastDateCol}{$rowNum}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle("{$sumCols['P']}{$rowNum}:{$lastSummaryCol}{$rowNum}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension($rowNum)->setRowHeight(18);
    }

    /**
     * Sheet 1: `Potongan - Keu` (Official grouped A-E attendance deduction summary, non-financial %).
     *
     * @param  array<string, mixed>  $payrollData
     * @param  array<string, mixed>  $recapMeta
     */
    private function populateSummarySheet(
        Worksheet $sheet,
        array $payrollData,
        OvertimeSetting $settings,
        Carbon $printedAt,
        array $recapMeta
    ): void {
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', 'REKAPITULASI KEHADIRAN');
        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A2', 'PERIODE '.$payrollData['cutoff_period_label']);

        $sheet->getStyle('A1:F2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '0B2A4A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(18);

        // Rules reference box (H4:I9)
        $sheet->setCellValue('H4', 'Rules:');
        $sheet->setCellValue('I4', 'Potongan:');
        $sheet->setCellValue('H5', 'TELAT 1 / PSW 1');
        $sheet->setCellValue('I5', 0.005);
        $sheet->setCellValue('H6', 'TELAT 2 / PSW 2');
        $sheet->setCellValue('I6', 0.01);
        $sheet->setCellValue('H7', 'TELAT 3 / PSW 3');
        $sheet->setCellValue('I7', 0.015);
        $sheet->setCellValue('H8', 'lupa absen masuk/keluar lebih dari 3 hk kena potong 2.5%');
        $sheet->setCellValue('I8', 0.025);
        $sheet->setCellValue('H9', 'ST = Surat Tugas (Dianggap Hadir, 0% Potongan)');

        $sheet->getStyle('H4:I4')->getFont()->setBold(true);
        $sheet->getStyle('I5:I8')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_0);
        $sheet->getStyle('H4:I9')->applyFromArray([
            'font' => ['size' => 9],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle('H8:H9')->getFont()->setItalic(true);

        $rowCursor = 4;
        $recapRange = "'Rekap absen'!\$A\${$recapMeta['start_row']}:\${$recapMeta['last_summary_col']}\${$recapMeta['end_row']}";

        foreach ($payrollData['grouped_sections'] as $section) {
            $sheet->mergeCells("A{$rowCursor}:F{$rowCursor}");
            $sheet->setCellValue("A{$rowCursor}", $section['title']);
            $sheet->getStyle("A{$rowCursor}:F{$rowCursor}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0B2A4A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8EEF5']],
            ]);
            $sheet->getRowDimension($rowCursor)->setRowHeight(20);
            $rowCursor++;

            // 3-row table subheader matching exact template merged cells
            $hStart = $rowCursor;
            $hMid = $rowCursor + 1;
            $hEnd = $rowCursor + 2;

            $sheet->mergeCells("A{$hStart}:A{$hEnd}");
            $sheet->setCellValue("A{$hStart}", 'NO');

            $sheet->mergeCells("B{$hStart}:B{$hEnd}");
            $sheet->setCellValue("B{$hStart}", 'NAMA');

            $sheet->setCellValue("C{$hStart}", 'TELAT 1 / PSW 1');
            $sheet->setCellValue("C{$hMid}", $section['tl1_line1']);
            $sheet->setCellValue("C{$hEnd}", $section['tl1_line2']);

            $sheet->setCellValue("D{$hStart}", 'TELAT 2 / PSW 2');
            $sheet->setCellValue("D{$hMid}", $section['tl2_line1']);
            $sheet->setCellValue("D{$hEnd}", $section['tl2_line2']);

            $sheet->setCellValue("E{$hStart}", 'TELAT 3 / PSW 3');
            $sheet->mergeCells("E{$hMid}:E{$hEnd}");
            $sheet->setCellValue("E{$hMid}", $section['tl3_line']);

            $sheet->mergeCells("F{$hStart}:F{$hEnd}");
            $sheet->setCellValue("F{$hStart}", 'TOTAL POTONGAN');

            $sheet->getStyle("A{$hStart}:F{$hEnd}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '0F172A']],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']]],
            ]);
            $sheet->getRowDimension($hStart)->setRowHeight(16);
            $sheet->getRowDimension($hMid)->setRowHeight(15);
            $sheet->getRowDimension($hEnd)->setRowHeight(15);
            $rowCursor += 3;

            if ($section['rows'] === []) {
                $sheet->mergeCells("A{$rowCursor}:F{$rowCursor}");
                $sheet->setCellValue("A{$rowCursor}", 'Tidak ada personil pada kelompok jabatan ini.');
                $sheet->getStyle("A{$rowCursor}:F{$rowCursor}")->applyFromArray([
                    'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '64748B']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']]],
                ]);
                $rowCursor += 2;

                continue;
            }

            foreach ($section['rows'] as $row) {
                $nameUpper = mb_strtoupper((string) $row['name']);
                $tl1Fallback = (int) ($row['tl_psw_1_count'] ?? 0);
                $tl2Fallback = (int) ($row['tl_psw_2_count'] ?? 0);
                $tl3Fallback = (int) ($row['tl_psw_3_count'] ?? 0);
                $spDecimal = round(((float) ($row['accumulation_2_sanction_percentage'] ?? 0.0)) / 100, 4);

                $sheet->setCellValue("A{$rowCursor}", $row['row_number']);
                $sheet->setCellValue("B{$rowCursor}", $nameUpper);
                $sheet->setCellValue(
                    "C{$rowCursor}",
                    "=IFERROR(VLOOKUP(B{$rowCursor},{$recapRange},{$recapMeta['tl1_col_idx']},FALSE),{$tl1Fallback})"
                );
                $sheet->setCellValue(
                    "D{$rowCursor}",
                    "=IFERROR(VLOOKUP(B{$rowCursor},{$recapRange},{$recapMeta['tl2_col_idx']},FALSE),{$tl2Fallback})"
                );
                $sheet->setCellValue(
                    "E{$rowCursor}",
                    "=IFERROR(VLOOKUP(B{$rowCursor},{$recapRange},{$recapMeta['tl3_col_idx']},FALSE),{$tl3Fallback})"
                );

                $lupaExpr = "IF(IFERROR(VLOOKUP(B{$rowCursor},{$recapRange},{$recapMeta['lupa_col_idx']},FALSE),0)>3,\$I\$8,0)";
                $totalExpr = "(C{$rowCursor}*\$I\$5)+(D{$rowCursor}*\$I\$6)+(E{$rowCursor}*\$I\$7)+{$lupaExpr}";
                if ($spDecimal > 0) {
                    $totalExpr .= "+{$spDecimal}";
                }
                $sheet->setCellValue(
                    "F{$rowCursor}",
                    "=IF({$totalExpr}=0,\"NIHIL\",{$totalExpr})"
                );

                $sheet->getStyle("A{$rowCursor}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$rowCursor}:F{$rowCursor}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$rowCursor}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_0);
                $sheet->getStyle("F{$rowCursor}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowCursor}:F{$rowCursor}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0F172A']]],
                ]);
                $sheet->getRowDimension($rowCursor)->setRowHeight(18);
                $rowCursor++;
            }

            $rowCursor++; // Visual gap between A-E sections
        }

        // Official Electronic Sign-off block
        $rowCursor++;
        $ppkName = $settings->getPpkName();
        $ppkTitle = $settings->getPpkTitle();
        $ppkNip = $settings->getPpkNip();

        $sheet->setCellValue("E{$rowCursor}", 'Bandar Lampung, '.$printedAt->copy()->locale('id')->translatedFormat('d F Y'));
        $rowCursor++;
        $sheet->setCellValue("E{$rowCursor}", $ppkTitle);
        $sheet->getStyle("E{$rowCursor}")->getFont()->setBold(true);
        $rowCursor += 4;
        $sheet->setCellValue("E{$rowCursor}", 'Ditandatangani secara elektronik');
        $sheet->getStyle("E{$rowCursor}")->getFont()->setItalic(true)->setSize(8.5)->setColor(new Color('475569'));
        $rowCursor++;
        $sheet->setCellValue("E{$rowCursor}", $ppkName);
        $sheet->getStyle("E{$rowCursor}")->getFont()->setBold(true)->setUnderline(true);
        if ($ppkNip) {
            $rowCursor++;
            $sheet->setCellValue("E{$rowCursor}", 'NIP '.$ppkNip);
        }

        $sheet->getColumnDimension('A')->setWidth(5.5);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(29);
        $sheet->getColumnDimension('F')->setWidth(17);
        $sheet->getColumnDimension('G')->setWidth(3);
        $sheet->getColumnDimension('H')->setWidth(42);
        $sheet->getColumnDimension('I')->setWidth(11);

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    /**
     * Sheet 3: `datang pulang` (Per-employee check-in, check-out, work duration, and diagnostics).
     *
     * @param  array<string, mixed>  $dailyRecapData
     */
    private function populateDatangPulangSheet(Worksheet $sheet, array $dailyRecapData): void
    {
        $dates = $dailyRecapData['dates'];
        $monthSpans = $dailyRecapData['month_spans'];
        $allRows = $dailyRecapData['all_rows'];
        $lastColIdx = 3 + count($dates);
        $lastCol = Coordinate::stringFromColumnIndex($lastColIdx);

        // Reference block matching template top rows 1-4
        $sheet->setCellValue('H1', 'Jam kerja');
        $sheet->setCellValue('J1', 'Masuk');
        $sheet->setCellValue('K1', 'Pulang');

        $sheet->setCellValue('D2', 'Referensi');
        $sheet->setCellValue('F2', 'Pramubakti');
        $sheet->setCellValue('H2', '11:30');
        $sheet->setCellValue('J2', '06:30');
        $sheet->setCellValue('K2', '18:00');
        $sheet->setCellValue('M2', 'Flexi');
        $sheet->setCellValue('N2', 15);
        $sheet->setCellValue('O2', 'menit');

        $sheet->setCellValue('F3', 'Satpam');
        $sheet->setCellValue('H3', '12:00');
        $sheet->setCellValue('J3', '07:00');
        $sheet->setCellValue('K3', '19:00');

        $sheet->setCellValue('F4', 'Driver/Others');
        $sheet->setCellValue('H4', '11:00');
        $sheet->setCellValue('J4', '07:00');
        $sheet->setCellValue('K4', '18:00');
        $sheet->getStyle('H1:K4')->getFont()->setSize(9);
        $sheet->getStyle('H1:K1')->getFont()->setBold(true);

        // Row 5: month labels
        $colCursor = 4;
        foreach ($monthSpans as $span) {
            $colLetter = Coordinate::stringFromColumnIndex($colCursor);
            $sheet->setCellValue("{$colLetter}5", $span['label']);
            $sheet->getStyle("{$colLetter}5")->getFont()->setBold(true);
            $colCursor += $span['col_count'];
        }

        // Row 6: header
        $sheet->setCellValue('A6', 'No');
        $sheet->setCellValue('B6', 'Nama');
        $sheet->setCellValue('C6', 'Uraian');
        foreach ($dates as $idx => $d) {
            $colLetter = Coordinate::stringFromColumnIndex(4 + $idx);
            $sheet->setCellValue("{$colLetter}6", $d['day']);
        }
        $sheet->getStyle("A6:{$lastCol}6")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $rowCursor = 7;
        foreach ($allRows as $empIdx => $empRow) {
            $sheet->setCellValue("A{$rowCursor}", $empIdx + 1);
            $sheet->setCellValue("B{$rowCursor}", $empRow['name']);
            $sheet->setCellValue('B'.($rowCursor + 1), $empRow['position_name']);
            $sheet->getStyle("B{$rowCursor}")->getFont()->setBold(true);

            $labels = [
                'Datang',
                'Pulang',
                'Jam kerja',
                'kecukupan jam kerja',
                'Telat',
                'PSW',
                'Lembur',
            ];
            foreach ($labels as $offset => $lbl) {
                $sheet->setCellValue('C'.($rowCursor + $offset), $lbl);
            }

            foreach ($dates as $dIdx => $d) {
                $col = Coordinate::stringFromColumnIndex(4 + $dIdx);
                $cell = $empRow['cells'][$d['date']] ?? null;
                if (! $cell) {
                    continue;
                }

                if (($cell['code'] ?? '') === 'ST') {
                    if ($cell['check_in_hm'] !== null && $cell['check_out_hm'] === null) {
                        $sheet->setCellValue("{$col}{$rowCursor}", $cell['check_in_hm']);
                        $sheet->setCellValue("{$col}".($rowCursor + 1), 'Pulang ST');
                    } else {
                        $sheet->setCellValue("{$col}{$rowCursor}", $cell['check_in_hm'] ?? 'ST');
                    }
                } elseif ($cell['check_in_hm'] !== null) {
                    $sheet->setCellValue("{$col}{$rowCursor}", $cell['check_in_hm']);
                }

                if ($cell['check_out_hm'] !== null) {
                    $sheet->setCellValue("{$col}".($rowCursor + 1), $cell['check_out_hm']);
                }

                if ($cell['work_minutes'] !== null) {
                    $hrs = intdiv((int) $cell['work_minutes'], 60);
                    $mins = (int) $cell['work_minutes'] % 60;
                    $sheet->setCellValue("{$col}".($rowCursor + 2), sprintf('%02d:%02d', $hrs, $mins));
                }

                if ($cell['sufficiency'] !== '') {
                    $sheet->setCellValue("{$col}".($rowCursor + 3), $cell['sufficiency']);
                }
                if ($cell['telat_flag'] !== '') {
                    $sheet->setCellValue("{$col}".($rowCursor + 4), $cell['telat_flag']);
                }
                if ($cell['psw_flag'] !== '') {
                    $sheet->setCellValue("{$col}".($rowCursor + 5), $cell['psw_flag']);
                }
                if ($cell['overtime_minutes'] !== null && $cell['overtime_minutes'] > 0) {
                    $otH = intdiv((int) $cell['overtime_minutes'], 60);
                    $otM = (int) $cell['overtime_minutes'] % 60;
                    $sheet->setCellValue("{$col}".($rowCursor + 6), sprintf('%02d:%02d', $otH, $otM));
                }
            }

            $sheet->getStyle("D{$rowCursor}:{$lastCol}".($rowCursor + 6))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$rowCursor}:{$lastCol}".($rowCursor + 6))->applyFromArray([
                'font' => ['size' => 8.5],
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
            ]);
            $rowCursor += 7;
        }

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(21);
        for ($i = 4; $i <= $lastColIdx; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(7.5);
        }

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
    }
}
