<?php
/*
 * Shared helpers for CONTRA Excel export (PhpSpreadsheet).
 * Referensi gaya: mysql_devsite/export/excel_detail.php
 */

use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

if (!function_exists('xl_norm')) {
    function xl_norm($input) {
        $out = [];
        if (!is_array($input)) $input = [$input];
        foreach ($input as $v) {
            $v = trim((string)$v);
            if ($v !== '') $out[] = $v;
        }
        return $out;
    }
}

if (!function_exists('xl_esc')) {
    function xl_esc($conn, $v) {
        return mysqli_real_escape_string($conn, trim((string)$v));
    }
}

if (!function_exists('xl_col')) {
    function xl_col($i) {
        return Coordinate::stringFromColumnIndex($i);
    }
}

if (!function_exists('xl_styleTitle')) {
    function xl_styleTitle($sheet, $row, $colCount, $title, $bgColor = 'FF1A3C5E') {
        $last = xl_col($colCount);
        $sheet->mergeCells("A{$row}:{$last}{$row}");
        $sheet->setCellValue('A' . $row, $title);
        $sheet->getStyle("A{$row}:{$last}{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 11, 'name' => 'Calibri'],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }
}

if (!function_exists('xl_styleHeader')) {
    function xl_styleHeader($sheet, $row, $colCount, $bgColor = 'FF2C3E50') {
        $last = xl_col($colCount);
        $sheet->getStyle("A{$row}:{$last}{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10, 'name' => 'Calibri'],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD0D0D0']]],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(30);
    }
}

if (!function_exists('xl_styleData')) {
    function xl_styleData($sheet, $fromRow, $toRow, $colCount) {
        $last = xl_col($colCount);
        $sheet->getStyle("A{$fromRow}:{$last}{$toRow}")->applyFromArray([
            'font'      => ['size' => 9, 'name' => 'Calibri'],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE0E0E0']]],
        ]);
    }
}

if (!function_exists('xl_styleTotal')) {
    function xl_styleTotal($sheet, $row, $colCount) {
        $last = xl_col($colCount);
        $sheet->getStyle("A{$row}:{$last}{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'name' => 'Calibri'],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE8EAF6']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD0D0D0']]],
        ]);
    }
}

if (!function_exists('xl_writePivot')) {
    /*
     * Pivot sheet:
     *   baris 1  : judul (merged)
     *   baris 2  : header (Status + kolom vendor + Total)
     *   baris 3+ : data + total per baris
     *   footer   : baris TOTAL (total kolom + grand total)
     */
    function xl_writePivot($sheet, &$row, $title, $statusOrder, $columns, $pivot, $rowTotals, $colTotals, $grandTotal) {
        $colCount = count($columns) + 2;

        xl_styleTitle($sheet, $row, $colCount, $title);
        $row++;

        // Header
        $sheet->setCellValue('A' . $row, 'Status');
        foreach ($columns as $i => $col) {
            $sheet->setCellValue(xl_col($i + 2) . $row, $col);
        }
        $sheet->setCellValue(xl_col($colCount) . $row, 'Total');
        xl_styleHeader($sheet, $row, $colCount);
        $headerRow = $row;
        $row++;

        // Data rows
        $startData = $row;
        foreach ($statusOrder as $status) {
            if ((int)($rowTotals[$status] ?? 0) === 0) continue;
            $sheet->setCellValue('A' . $row, $status);
            $rowTotal = 0;
            foreach ($columns as $i => $col) {
                $v = (int)($pivot[$status][$col] ?? 0);
                $rowTotal += $v;
                $sheet->setCellValue(xl_col($i + 2) . $row, $v > 0 ? $v : '');
            }
            $sheet->setCellValue(xl_col($colCount) . $row, $rowTotal > 0 ? $rowTotal : '');
            $row++;
        }
        if ($row > $startData) {
            xl_styleData($sheet, $startData, $row - 1, $colCount);
            $sheet->getStyle("A{$startData}:A" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("B{$startData}:" . xl_col($colCount) . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$startData}:" . xl_col($colCount) . ($row - 1))->getNumberFormat()->setFormatCode('#,##0');
        }

        // TOTAL row
        $sheet->setCellValue('A' . $row, 'TOTAL');
        foreach ($columns as $i => $col) {
            $v = (int)($colTotals[$col] ?? 0);
            $sheet->setCellValue(xl_col($i + 2) . $row, $v > 0 ? $v : '');
        }
        $sheet->setCellValue(xl_col($colCount) . $row, (int)$grandTotal);
        $totalRow = $row;
        xl_styleTotal($sheet, $totalRow, $colCount);
        $sheet->getStyle("B{$totalRow}:" . xl_col($colCount) . "{$totalRow}")->getNumberFormat()->setFormatCode('#,##0');
        $row++;

        // Column widths
        $sheet->getColumnDimension('A')->setWidth(28);
        foreach ($columns as $i => $col) {
            $sheet->getColumnDimension(xl_col($i + 2))->setWidth(max(16, min(40, strlen((string)$col) + 4)));
        }
        $sheet->getColumnDimension(xl_col($colCount))->setWidth(12);

        $sheet->freezePane('A' . ($headerRow + 1));

        $row += 2; // spacer antar blok
    }
}

if (!function_exists('xl_writeDetail')) {
    /*
     * Detail sheet:
     *   baris 1  : judul (merged)
     *   baris 2  : header kolom
     *   baris 3+ : data
     *   footer   : total record
     */
    function xl_writeDetail($sheet, &$row, $title, $headers, $rows, $widths = []) {
        $colCount = count($headers);

        xl_styleTitle($sheet, $row, $colCount, $title);
        $row++;

        foreach ($headers as $i => $h) {
            $sheet->setCellValue(xl_col($i + 1) . $row, $h);
        }
        xl_styleHeader($sheet, $row, $colCount);
        $headerRow = $row;
        $row++;

        $startData = $row;
        foreach ($rows as $r) {
            foreach ($r as $i => $val) {
                $sheet->setCellValue(xl_col($i + 1) . $row, $val);
            }
            $row++;
        }
        if ($row > $startData) {
            xl_styleData($sheet, $startData, $row - 1, $colCount);
        }

        // Footer TOTAL
        $last = xl_col($colCount);
        $sheet->mergeCells("A{$row}:{$last}{$row}");
        $sheet->setCellValue('A' . $row, 'Total: ' . number_format(count($rows), 0, ',', '.') . ' records');
        xl_styleTotal($sheet, $row, $colCount);
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $row++;

        // Column widths
        foreach ($widths as $i => $w) {
            $sheet->getColumnDimension(xl_col($i + 1))->setWidth($w);
        }

        $sheet->freezePane('A' . ($headerRow + 1));

        $row += 2; // spacer antar blok
    }
}
