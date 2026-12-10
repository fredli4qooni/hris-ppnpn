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
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OvertimeRecapExcelBuilder
{
    /**
     * Build the 3-sheet Overtime Workbook aligned with `template/Format Lembur PPNPN.xlsx`
     * (non-financial: hours, >= 2h meal-eligible count, activity log, potential/SPTPL list, & daily IN/OUT):
     * Sheet 1: `Lembur`
     * Sheet 2: `Potensi & SPTPL`
     * Sheet 3: `datang pulang`
     *
     * @param  array<string, mixed>  $recap
     */
    public function build(array $recap, OvertimeSetting $settings, string $scope = 'all'): Spreadsheet
    {
        $cleanScope = in_array($scope, ['all', 'potential', 'sptpl'], true) ? $scope : 'all';

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('HRIS PPNPN Kanwil DJPb Provinsi Lampung')
            ->setTitle("Rekapitulasi Lembur PPNPN - {$recap['month_name']} {$recap['year']}")
            ->setSubject('Rekapitulasi Potensi & Realisasi Lembur PPNPN');

        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $lemburSheet = $spreadsheet->getActiveSheet();
        $lemburSheet->setTitle('Lembur');

        $potentialSheet = $spreadsheet->createSheet();
        $potentialSheet->setTitle('Potensi & SPTPL');

        $datangPulangSheet = $spreadsheet->createSheet();
        $datangPulangSheet->setTitle('datang pulang');

        $this->populateLemburSheet($lemburSheet, $recap, $settings, $cleanScope);
        $this->populatePotentialAndSptplSheet($potentialSheet, $recap, $cleanScope);
        $this->populateDatangPulangSheet($datangPulangSheet, $recap);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Sheet 1: `Lembur` (Daily matrix + >= 2 Jam count + Jumlah orang lembur + Uraian Kegiatan Lembur).
     *
     * @param  array<string, mixed>  $recap
     */
    private function populateLemburSheet(
        Worksheet $sheet,
        array $recap,
        OvertimeSetting $settings,
        string $scope
    ): void {
        $daysInMonth = (int) $recap['days_in_month'];
        $calendarDays = $recap['calendar_days'] ?? [];
        $items = array_values($recap['items'] ?? []);

        $firstDateIdx = 4; // Col D
        $lastDateIdx = $firstDateIdx + $daysInMonth - 1;
        $lastDateCol = Coordinate::stringFromColumnIndex($lastDateIdx);

        $sumWorkIdx = $lastDateIdx + 1;
        $sumHolIdx = $lastDateIdx + 2;
        $sumMealIdx = $lastDateIdx + 3;
        $sumSptplIdx = $lastDateIdx + 4;
        $sumPotIdx = $lastDateIdx + 5;
        $sumTotalIdx = $lastDateIdx + 6;
        $sumNoteIdx = $lastDateIdx + 7;

        $colWork = Coordinate::stringFromColumnIndex($sumWorkIdx);
        $colHol = Coordinate::stringFromColumnIndex($sumHolIdx);
        $colMeal = Coordinate::stringFromColumnIndex($sumMealIdx);
        $colSptpl = Coordinate::stringFromColumnIndex($sumSptplIdx);
        $colPot = Coordinate::stringFromColumnIndex($sumPotIdx);
        $colTotal = Coordinate::stringFromColumnIndex($sumTotalIdx);
        $colNote = Coordinate::stringFromColumnIndex($sumNoteIdx);

        $heading = match ($scope) {
            'potential' => 'DAFTAR POTENSI LEMBUR PPNPN (TANPA SURAT / PERLU TINDAK LANJUT)',
            'sptpl' => 'REKAPITULASI LEMBUR RESMI (SPTPL DISETUJUI)',
            default => 'REKAPITULASI POTENSI & REALISASI LEMBUR PPNPN',
        };

        $sheet->mergeCells("A1:{$colNote}1");
        $sheet->setCellValue('A1', $heading);
        $sheet->mergeCells("A2:{$colNote}2");
        $sheet->setCellValue('A2', strtoupper("{$recap['month_name']} {$recap['year']}").' • '.$settings->satker_name);

        $sheet->getStyle("A1:{$colNote}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0B2A4A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A2:{$colNote}2")->getFont()->setSize(9.5)->setBold(false);

        // Row 3: Holiday marker row (`Hari Libur?` -> `L`)
        $sheet->setCellValue('C3', 'Hari Libur?');
        $sheet->getStyle('C3')->getFont()->setItalic(true)->setSize(9);
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $col = Coordinate::stringFromColumnIndex($firstDateIdx + $d - 1);
            $meta = $calendarDays[$d] ?? null;
            if ($meta && ! empty($meta['is_holiday'])) {
                $sheet->setCellValue("{$col}3", 'L');
                $sheet->getStyle("{$col}3")->applyFromArray([
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => ! empty($meta['is_national_holiday']) ? 'B91C1C' : '64748B']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => ! empty($meta['is_national_holiday']) ? 'FEE2E2' : 'F1F5F9']],
                ]);
            }
        }

        // Row 4: Table header
        $sheet->setCellValue('A4', 'No');
        $sheet->setCellValue('B4', 'Nama Pegawai');
        $sheet->setCellValue('C4', 'Jabatan');
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $col = Coordinate::stringFromColumnIndex($firstDateIdx + $d - 1);
            $sheet->setCellValue("{$col}4", $d);
        }
        $sheet->setCellValue("{$colWork}4", 'Hari Kerja (Jam)');
        $sheet->setCellValue("{$colHol}4", 'Hari Libur (Jam)');
        $sheet->setCellValue("{$colMeal}4", 'Hari >= 2 Jam');
        $sheet->setCellValue("{$colSptpl}4", 'Jam SPTPL');
        $sheet->setCellValue("{$colPot}4", 'Potensi (Tanpa Surat)');
        $sheet->setCellValue("{$colTotal}4", 'Total Jam');
        $sheet->setCellValue("{$colNote}4", 'Keterangan / Nomor SPTPL');

        $sheet->getStyle("A4:{$colNote}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '0F172A']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '334155']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);

        // Employee rows
        $rowCursor = 5;
        $firstEmpRow = $rowCursor;
        foreach ($items as $idx => $emp) {
            $sheet->setCellValue("A{$rowCursor}", $idx + 1);
            $sheet->setCellValue("B{$rowCursor}", $emp['name']);
            $sheet->setCellValue("C{$rowCursor}", $emp['position_name']);
            $sheet->getStyle("B{$rowCursor}")->getFont()->setBold(true);

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $col = Coordinate::stringFromColumnIndex($firstDateIdx + $d - 1);
                $dayCell = $emp['days'][$d] ?? [];
                $hrs = match ($scope) {
                    'potential' => (int) ($dayCell['hours_without_letter'] ?? 0),
                    'sptpl' => (int) ($dayCell['hours_with_letter'] ?? 0),
                    default => (int) ($dayCell['total_hours'] ?? 0),
                };

                if ($hrs > 0) {
                    $sheet->setCellValue("{$col}{$rowCursor}", $hrs);
                    $status = $dayCell['status'] ?? 'NONE';
                    $bgColor = match (true) {
                        $status === 'ADMIN_ISSUED' && $scope !== 'potential' => 'BFDBFE',
                        in_array($status, ['WITH_LETTER', 'PARTIAL'], true) && $scope !== 'potential' => 'BBF7D0',
                        default => 'FEF08A',
                    };
                    $sheet->getStyle("{$col}{$rowCursor}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 9],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgColor]],
                    ]);
                } else {
                    $meta = $calendarDays[$d] ?? null;
                    if ($meta && ! empty($meta['is_holiday'])) {
                        $sheet->getStyle("{$col}{$rowCursor}")->applyFromArray([
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => ! empty($meta['is_national_holiday']) ? 'FEF2F2' : 'F8FAFC']],
                        ]);
                    }
                }
            }

            $sheet->setCellValue("{$colWork}{$rowCursor}", "=SUMIF(\$D\$3:\${$lastDateCol}\$3,\"<>L\",D{$rowCursor}:{$lastDateCol}{$rowCursor})");
            $sheet->setCellValue("{$colHol}{$rowCursor}", "=SUMIF(\$D\$3:\${$lastDateCol}\$3,\"L\",D{$rowCursor}:{$lastDateCol}{$rowCursor})");
            $sheet->setCellValue("{$colMeal}{$rowCursor}", "=COUNTIF(D{$rowCursor}:{$lastDateCol}{$rowCursor},\">=2\")");

            $sptplHours = $scope === 'potential' ? 0 : (int) ($emp['hours_with_letter'] ?? 0);
            $potHours = $scope === 'sptpl' ? 0 : (int) ($emp['hours_without_letter'] ?? 0);
            $sheet->setCellValue("{$colSptpl}{$rowCursor}", $sptplHours);
            $sheet->setCellValue("{$colPot}{$rowCursor}", $potHours);
            $sheet->setCellValue("{$colTotal}{$rowCursor}", "=SUM(D{$rowCursor}:{$lastDateCol}{$rowCursor})");
            $sheet->setCellValue("{$colNote}{$rowCursor}", $emp['overtime_status_label'] ?? '-');

            $sheet->getStyle("A{$rowCursor}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$rowCursor}:{$colTotal}{$rowCursor}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("{$colTotal}{$rowCursor}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowCursor}:{$colNote}{$rowCursor}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
            $sheet->getRowDimension($rowCursor)->setRowHeight(18);
            $rowCursor++;
        }
        $lastEmpRow = max($firstEmpRow, $rowCursor - 1);

        // Summary Row: `Jumlah orang lembur`
        $sheet->mergeCells("A{$rowCursor}:C{$rowCursor}");
        $sheet->setCellValue("A{$rowCursor}", 'Jumlah orang lembur');
        if ($items !== []) {
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $col = Coordinate::stringFromColumnIndex($firstDateIdx + $d - 1);
                $sheet->setCellValue("{$col}{$rowCursor}", "=COUNTIF({$col}{$firstEmpRow}:{$col}{$lastEmpRow},\">0\")");
            }
            foreach ([$colWork, $colHol, $colMeal, $colSptpl, $colPot, $colTotal] as $sumCol) {
                $sheet->setCellValue("{$sumCol}{$rowCursor}", "=SUM({$sumCol}{$firstEmpRow}:{$sumCol}{$lastEmpRow})");
            }
        }
        $sheet->getStyle("A{$rowCursor}:{$colNote}{$rowCursor}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '334155']]],
        ]);
        $sheet->getStyle("D{$rowCursor}:{$colTotal}{$rowCursor}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension($rowCursor)->setRowHeight(20);

        // Activity Matrix Block (`Uraian Kegiatan Lembur`) mirroring Template rows 35+
        $rowCursor += 2;
        $sheet->mergeCells("A{$rowCursor}:{$lastDateCol}{$rowCursor}");
        $sheet->setCellValue("A{$rowCursor}", 'URAIAN KEGIATAN LEMBUR HARIAN');
        $sheet->getStyle("A{$rowCursor}")->getFont()->setBold(true)->setSize(10)->setColor(new Color('0B2A4A'));
        $rowCursor++;

        $sheet->setCellValue("A{$rowCursor}", 'No');
        $sheet->setCellValue("B{$rowCursor}", 'Pegawai');
        $sheet->setCellValue("C{$rowCursor}", 'Keterangan');
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $col = Coordinate::stringFromColumnIndex($firstDateIdx + $d - 1);
            $sheet->setCellValue("{$col}{$rowCursor}", "={$col}4");
        }
        $sheet->getStyle("A{$rowCursor}:{$lastDateCol}{$rowCursor}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 8.5],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '475569']]],
        ]);
        $rowCursor++;

        foreach ($items as $idx => $emp) {
            $sheet->setCellValue("A{$rowCursor}", $idx + 1);
            $sheet->setCellValue("B{$rowCursor}", $emp['name']);
            $sheet->setCellValue("C{$rowCursor}", 'Keg_'.$emp['name']);

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $col = Coordinate::stringFromColumnIndex($firstDateIdx + $d - 1);
                $dayCell = $emp['days'][$d] ?? [];
                $hrs = match ($scope) {
                    'potential' => (int) ($dayCell['hours_without_letter'] ?? 0),
                    'sptpl' => (int) ($dayCell['hours_with_letter'] ?? 0),
                    default => (int) ($dayCell['total_hours'] ?? 0),
                };

                if ($hrs > 0) {
                    $activity = $this->resolveActivityText($dayCell);
                    $sheet->setCellValue("{$col}{$rowCursor}", $activity);
                }
            }

            $sheet->getStyle("A{$rowCursor}:{$lastDateCol}{$rowCursor}")->applyFromArray([
                'font' => ['size' => 8],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
            $rowCursor++;
        }

        // Column widths & page layout
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(18);
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $col = Coordinate::stringFromColumnIndex($firstDateIdx + $d - 1);
            $sheet->getColumnDimension($col)->setWidth(4.5);
        }
        foreach ([$colWork, $colHol, $colMeal, $colSptpl, $colPot, $colTotal] as $c) {
            $sheet->getColumnDimension($c)->setWidth(12);
        }
        $sheet->getColumnDimension($colNote)->setWidth(28);

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    /**
     * Sheet 2: `Potensi & SPTPL` (Simplified flat list for Admin revision & SPTPL verification).
     *
     * @param  array<string, mixed>  $recap
     */
    private function populatePotentialAndSptplSheet(Worksheet $sheet, array $recap, string $scope): void
    {
        $allRecapRows = $recap['attendance_recap_rows'] ?? [];
        $filtered = array_values(array_filter($allRecapRows, function (array $row) use ($scope): bool {
            if ($scope === 'potential') {
                return ! empty($row['is_potential_overtime']) && (int) ($row['hours_with_letter'] ?? 0) <= 0;
            }
            if ($scope === 'sptpl') {
                return (int) ($row['hours_with_letter'] ?? 0) > 0;
            }

            return ! empty($row['is_potential_overtime']) || (int) ($row['total_hours'] ?? 0) > 0;
        }));

        $sheet->mergeCells('A1:M1');
        $sheet->setCellValue('A1', "DAFTAR POTENSI LEMBUR & PENETAPAN SPTPL — {$recap['month_name']} {$recap['year']}");
        $sheet->getStyle('A1:M1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0B2A4A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $headers = [
            'No',
            'Tanggal',
            'Jenis Hari',
            'Nama Pegawai',
            'Jabatan',
            'Jam Masuk (IN)',
            'Jam Pulang (OUT)',
            'Jadwal Pulang',
            'Potensi Jam (Cap 2j/4j)',
            'Jam SPTPL',
            'Status',
            'Nomor SPTPL',
            'Uraian Kegiatan / Info Pegawai',
        ];
        foreach ($headers as $idx => $h) {
            $col = Coordinate::stringFromColumnIndex(1 + $idx);
            $sheet->setCellValue("{$col}3", $h);
        }

        $sheet->getStyle('A3:M3')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(24);

        $rowNum = 4;
        foreach ($filtered as $i => $r) {
            $statusLabel = match (true) {
                ($r['status'] ?? '') === 'ADMIN_ISSUED' => 'SPTPL Admin (Kinerja)',
                (int) ($r['hours_with_letter'] ?? 0) > 0 => 'Ada Surat (SPTPL)',
                ! empty($r['pending_request']) => 'SPTPL '.($r['pending_request']['status_label'] ?? 'Menunggu'),
                default => 'Berpotensi Lembur (Tanpa Surat)',
            };
            $infoDesc = $r['user_report_description'] ?: implode('; ', $r['descriptions'] ?? []);
            if ($infoDesc === '') {
                $infoDesc = 'Menyelesaikan tugas kedinasan';
            }

            $sheet->setCellValue("A{$rowNum}", $i + 1);
            $sheet->setCellValue("B{$rowNum}", $r['date_label']);
            $sheet->setCellValue("C{$rowNum}", ! empty($r['is_holiday']) ? ($r['day_label'] ?? 'Hari Libur') : 'Hari Kerja');
            $sheet->setCellValue("D{$rowNum}", $r['name']);
            $sheet->setCellValue("E{$rowNum}", $r['position_name']);
            $sheet->setCellValue("F{$rowNum}", $r['check_in'] ? $r['check_in'].' WIB' : '-');
            $sheet->setCellValue("G{$rowNum}", $r['check_out'] ? $r['check_out'].' WIB' : '-');
            $sheet->setCellValue("H{$rowNum}", $r['schedule_end'] === 'Libur' ? 'Hari Libur' : ($r['schedule_end'] ? $r['schedule_end'].' WIB' : '-'));
            $sheet->setCellValue("I{$rowNum}", (int) ($r['potential_overtime_hours'] ?? 0));
            $sheet->setCellValue("J{$rowNum}", (int) ($r['hours_with_letter'] ?? 0));
            $sheet->setCellValue("K{$rowNum}", $statusLabel);
            $sheet->setCellValue("L{$rowNum}", ! empty($r['letters']) ? implode(', ', $r['letters']) : '-');
            $sheet->setCellValue("M{$rowNum}", $infoDesc);

            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$rowNum}:J{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$rowNum}:M{$rowNum}")->applyFromArray([
                'font' => ['size' => 9],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
            $rowNum++;
        }

        if ($filtered === []) {
            $sheet->mergeCells('A4:M4');
            $sheet->setCellValue('A4', 'Belum ada catatan potensi lembur atau SPTPL pada periode ini.');
            $sheet->getStyle('A4:M4')->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '64748B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
        }

        $widths = [
            'A' => 5,
            'B' => 20,
            'C' => 16,
            'D' => 24,
            'E' => 18,
            'F' => 13,
            'G' => 13,
            'H' => 13,
            'I' => 15,
            'J' => 12,
            'K' => 24,
            'L' => 22,
            'M' => 38,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
    }

    /**
     * Sheet 3: `datang pulang` (Check-in, Check-out, total duration, & overtime hours per date).
     *
     * @param  array<string, mixed>  $recap
     */
    private function populateDatangPulangSheet(Worksheet $sheet, array $recap): void
    {
        $daysInMonth = (int) $recap['days_in_month'];
        $items = array_values($recap['items'] ?? []);
        $lastColIdx = 3 + $daysInMonth;
        $lastCol = Coordinate::stringFromColumnIndex($lastColIdx);

        $sheet->setCellValue('H1', 'Jam kerja');
        $sheet->setCellValue('J1', 'Masuk');
        $sheet->setCellValue('K1', 'Pulang');
        $sheet->setCellValue('D2', 'Referensi');
        $sheet->setCellValue('F2', 'Pramubakti');
        $sheet->setCellValue('H2', '11:30');
        $sheet->setCellValue('J2', '06:30');
        $sheet->setCellValue('K2', '18:00');
        $sheet->setCellValue('M2', 'Flexi 15 mnt');
        $sheet->setCellValue('F3', 'Satpam');
        $sheet->setCellValue('H3', '12:00');
        $sheet->setCellValue('J3', '07:00');
        $sheet->setCellValue('K3', '19:00');
        $sheet->setCellValue('F4', 'Driver/Others');
        $sheet->setCellValue('H4', '11:00');
        $sheet->setCellValue('J4', '07:00');
        $sheet->setCellValue('K4', '18:00');
        $sheet->setCellValue('D5', $recap['month_name']);
        $sheet->getStyle('D5')->getFont()->setBold(true);

        $sheet->setCellValue('A6', 'No');
        $sheet->setCellValue('B6', 'Nama');
        $sheet->setCellValue('C6', 'Uraian');
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $col = Coordinate::stringFromColumnIndex(3 + $d);
            $sheet->setCellValue("{$col}6", $d);
        }
        $sheet->getStyle("A6:{$lastCol}6")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $rowCursor = 7;
        foreach ($items as $idx => $emp) {
            $sheet->setCellValue("A{$rowCursor}", $idx + 1);
            $sheet->setCellValue("B{$rowCursor}", $emp['name']);
            $sheet->setCellValue('B'.($rowCursor + 1), $emp['position_name']);
            $sheet->getStyle("B{$rowCursor}")->getFont()->setBold(true);

            foreach (['Datang', 'Pulang', 'Jam kerja', 'kecukupan jam kerja', 'Lembur (Jam)'] as $offset => $lbl) {
                $sheet->setCellValue('C'.($rowCursor + $offset), $lbl);
            }

            $reqMinutes = match (true) {
                str_contains(strtolower((string) $emp['position_name']), 'pramu') => 690,
                str_contains(strtolower((string) $emp['position_name']), 'satpam') => 720,
                default => 660,
            };

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $col = Coordinate::stringFromColumnIndex(3 + $d);
                $cell = $emp['days'][$d] ?? [];
                $in = $cell['attendance_check_in'] ?? null;
                $out = $cell['attendance_check_out'] ?? null;

                if ($in) {
                    $sheet->setCellValue("{$col}{$rowCursor}", $in);
                }
                if ($out) {
                    $sheet->setCellValue("{$col}".($rowCursor + 1), $out);
                }
                if ($in && $out) {
                    $dateStr = sprintf('%04d-%02d-%02d', $recap['year'], $recap['month'], $d);
                    $inC = Carbon::parse("{$dateStr} {$in}:00", 'Asia/Jakarta');
                    $outC = Carbon::parse("{$dateStr} {$out}:00", 'Asia/Jakarta');
                    if ($outC->lt($inC)) {
                        $outC->addDay();
                    }
                    $mins = (int) $inC->diffInMinutes($outC, false);
                    $sheet->setCellValue("{$col}".($rowCursor + 2), sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60));
                    $sheet->setCellValue("{$col}".($rowCursor + 3), $mins >= $reqMinutes ? 'cekap' : 'kurang');
                }
                if ((int) ($cell['total_hours'] ?? 0) > 0) {
                    $sheet->setCellValue("{$col}".($rowCursor + 4), (int) $cell['total_hours']);
                }
            }

            $sheet->getStyle("D{$rowCursor}:{$lastCol}".($rowCursor + 4))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$rowCursor}:{$lastCol}".($rowCursor + 4))->applyFromArray([
                'font' => ['size' => 8.5],
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
            ]);
            $rowCursor += 5;
        }

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(24);
        $sheet->getColumnDimension('C')->setWidth(20);
        for ($i = 4; $i <= $lastColIdx; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth(7.2);
        }

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
    }

    /**
     * Resolve a concise activity text for the `Uraian Kegiatan Lembur` section.
     *
     * @param  array<string, mixed>  $dayCell
     */
    private function resolveActivityText(array $dayCell): string
    {
        if (! empty($dayCell['user_report_description'])) {
            return (string) $dayCell['user_report_description'];
        }

        $descs = $dayCell['descriptions'] ?? [];
        if (is_array($descs) && $descs !== []) {
            $first = (string) $descs[0];
            $stripped = preg_replace('/^\d{2}:\d{2}-\d{2}:\d{2}:\s*/', '', $first);

            return trim((string) $stripped) !== '' ? trim((string) $stripped) : 'Menyelesaikan tugas TURT';
        }

        return 'Menyelesaikan tugas TURT';
    }
}
