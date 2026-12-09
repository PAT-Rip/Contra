<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING & ~E_STRICT);

@ini_set('memory_limit', '512M');
@set_time_limit(240);

function dbgLog($msg) {
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg
        . ' | mem=' . round(memory_get_usage(true) / 1048576, 1) . 'MB'
        . ' | peak=' . round(memory_get_peak_usage(true) / 1048576, 1) . 'MB'
        . "\n";
    @file_put_contents(__DIR__ . '/export_debug.log', $line, FILE_APPEND | LOCK_EX);
}
dbgLog('=== START export_excel.php ===');

session_start();
$access = $_SESSION['access'] ?? '';
if (empty($_SESSION['user_id']) || !in_array($access, ['Super Admin', 'Admin (CQT)'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}
dbgLog('Session OK, user_id=' . ($_SESSION['user_id'] ?? '-'));

$docRoot = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/\\');

$configPath   = file_exists($docRoot . '/backend/config.php')
    ? $docRoot . '/backend/config.php'
    : __DIR__ . '/../../../backend/config.php';

$autoloadPath = file_exists($docRoot . '/vendor/autoload.php')
    ? $docRoot . '/vendor/autoload.php'
    : __DIR__ . '/../../../vendor/autoload.php';

require_once $configPath;
dbgLog('config.php loaded');
require_once $autoloadPath;
dbgLog('autoload.php loaded');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

$statusOrder = [
    '01. Done Survey'    => 1,
    '02. Partial Survey' => 2,
    '03. On Schedule'    => 3,
];
$allStatuses = array_keys($statusOrder);

function db_fetch_all($conn, $sql) {
    $result = mysqli_query($conn, $sql);
    if (!$result) throw new Exception('Query error: ' . mysqli_error($conn));
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
    mysqli_free_result($result);
    return $rows;
}

try {    
    $masterRows = [];
    $rows = db_fetch_all($conn_mysql, "
        SELECT permit_id, fdt_id_cqt, node_id, vendor, city_town,
               plan_date_survey, actual_date_survey, hp_query,
               vendor_document_information
        FROM survey_cqt
    ");
    foreach ($rows as $row) {
        if (!empty($row['permit_id'])) $masterRows[$row['permit_id']] = $row;
    }
    unset($rows);
    dbgLog('Query master selesai, jumlah=' . count($masterRows));
    
    $summaryRows = [];
    $rows = db_fetch_all($conn_mysql, "
        SELECT permit_id, survey_status, vendor, total_fat, surveyor_name,
               weather, weather_forecast, remark_partial,
               image_fat, image_selfie, image_evidence,
               DATE(survey_time) AS survey_time_date, hp_estimate
        FROM summary_cqt
        WHERE permit_id IS NOT NULL AND permit_id <> ''
    ");
    foreach ($rows as $row) {
        if (!empty($row['permit_id'])) $summaryRows[$row['permit_id']] = $row;
    }
    unset($rows);
    dbgLog('Query summary selesai, jumlah=' . count($summaryRows));
    
    $fatRows = [];
    $rows = db_fetch_all($conn_mysql, "SELECT permit_id, fat_id, hp_survey FROM detail_survey_cqt WHERE permit_id IS NOT NULL AND permit_id <> ''");
    foreach ($rows as $row) {
        $pid = $row['permit_id'];
        if (!isset($fatRows[$pid])) $fatRows[$pid] = [];
        if (!empty($row['fat_id'])) {
            $fatRows[$pid][] = ['fat_id' => $row['fat_id'], 'hp_survey' => $row['hp_survey'] ?? ''];
        }
    }
    unset($rows);
    dbgLog('Query detail FAT selesai, jumlah permit=' . count($fatRows));

    $allIds = array_unique(array_merge(array_keys($masterRows), array_keys($summaryRows)));
    $effectiveData = [];
    foreach ($allIds as $id) {
        $hasMaster  = isset($masterRows[$id]);
        $hasSummary = isset($summaryRows[$id]);

        if ($hasMaster && $hasSummary) {
            $masterStatus  = '03. On Schedule';
            $summaryStatus = $summaryRows[$id]['survey_status'] ?? '';
            $masterOrder   = $statusOrder[$masterStatus]  ?? 999;
            $summaryOrder  = $statusOrder[$summaryStatus] ?? 999;
            $effectiveStatus = ($summaryOrder < $masterOrder) ? $summaryStatus : $masterStatus;
            $vendor = $masterRows[$id]['vendor'] ?: ($summaryRows[$id]['vendor'] ?? '');
        } elseif ($hasMaster) {
            $effectiveStatus = '03. On Schedule';
            $vendor = $masterRows[$id]['vendor'];
        } else {
            $effectiveStatus = $summaryRows[$id]['survey_status'] ?? '';
            $vendor = $summaryRows[$id]['vendor'] ?? 'Unknown';
        }

        if ($hasMaster && trim($masterRows[$id]['vendor_document_information'] ?? '') === '01. ABD Submitted') {
            $effectiveStatus = '01. Done Survey';
        }

        $effectiveData[$id] = [
            'permit_id'          => $id,
            'node_id'            => $hasMaster ? ($masterRows[$id]['node_id']            ?? '') : '',
            'fdt_id_cqt'         => $hasMaster ? ($masterRows[$id]['fdt_id_cqt']         ?? '') : '',
            'vendor'             => $vendor,
            'city_town'          => $hasMaster ? ($masterRows[$id]['city_town']          ?? '') : '',
            'plan_date_survey'   => $hasMaster ? ($masterRows[$id]['plan_date_survey']   ?? '') : '',
            'survey_status'      => $effectiveStatus,
            'actual_date_survey' => (function() use ($hasMaster, $masterRows, $hasSummary, $summaryRows, $id) {
                $fromSummary = $hasSummary ? ($summaryRows[$id]['survey_time_date'] ?? '') : '';
                if (!empty($fromSummary)) return $fromSummary;
                $fromMaster = $hasMaster ? ($masterRows[$id]['actual_date_survey'] ?? '') : '';
                if (!empty($fromMaster)) return $fromMaster;
                return null;
            })(),
            'hp_query'           => $hasMaster ? ($masterRows[$id]['hp_query']      ?? '') : '',
            'total_fat'          => $hasSummary ? ($summaryRows[$id]['total_fat']   ?? '') : '',
            'fat_ids'            => $fatRows[$id] ?? [],
            'surveyor_name'      => $hasSummary ? ($summaryRows[$id]['surveyor_name'] ?? '') : '',
            'weather'            => $hasSummary ? ($summaryRows[$id]['weather']       ?? '') : '',
            'hp_estimate'        => $hasSummary ? ($summaryRows[$id]['hp_estimate']   ?? '') : '',
        ];
    }

    // Filter valid status
    foreach (array_keys($effectiveData) as $id) {
        $s = $effectiveData[$id]['survey_status'];
        if (!isset($statusOrder[$s])) unset($effectiveData[$id]);
    }

    $details = array_values($effectiveData);
    usort($details, function ($a, $b) use ($statusOrder) {
        $sa = $statusOrder[$a['survey_status']] ?? 999;
        $sb = $statusOrder[$b['survey_status']] ?? 999;
        if ($sa !== $sb) return $sa - $sb;
        return strcmp($a['vendor'], $b['vendor']);
    });

    // ── Pivot data ──
    $contractors = [];
    foreach ($effectiveData as $row) {
        $c = $row['vendor'];
        if ($c && !in_array($c, $contractors)) $contractors[] = $c;
    }
    sort($contractors);

    $pivot = [];
    foreach ($allStatuses as $s) {
        $pivot[$s] = array_fill_keys($contractors, 0);
        $pivot[$s]['__total__'] = 0;
    }
    $colTotals  = array_fill_keys($contractors, 0);
    $grandTotal = 0;

    foreach ($effectiveData as $row) {
        $s = $row['survey_status'];
        $c = $row['vendor'];
        if (!isset($pivot[$s][$c])) $pivot[$s][$c] = 0;
        $pivot[$s][$c]++;
        $pivot[$s]['__total__']++;
        $colTotals[$c] = ($colTotals[$c] ?? 0) + 1;
        $grandTotal++;
    }

    $pivotRows = [];
    foreach ($allStatuses as $s) {
        $rowData = ['survey_status' => $s];
        foreach ($contractors as $c) { $rowData[$c] = $pivot[$s][$c] ?? 0; }
        $rowData['total'] = $pivot[$s]['__total__'];
        $pivotRows[] = $rowData;
    }
    $totalRow = ['survey_status' => 'Grand Total'];
    foreach ($contractors as $c) { $totalRow[$c] = $colTotals[$c]; }
    $totalRow['total'] = $grandTotal;
    $pivotRows[] = $totalRow;

    dbgLog('Mulai BUILD EXCEL, total details=' . count($details) . ', total pivotRows=' . count($pivotRows));

    // ══════════════════════════════════════════
    //  BUILD EXCEL
    // ══════════════════════════════════════════
    $spreadsheet = new Spreadsheet();

    // ── SHEET 1: PIVOT ──
    $sheet1 = $spreadsheet->getActiveSheet();
    $sheet1->setTitle('Pivot');

    $r = 1;
    // Title
    $sheet1->mergeCells("A{$r}:" . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($contractors) + 2) . $r);
    $sheet1->setCellValue("A{$r}", 'Survey CQT — Pivot Table');
    $sheet1->getStyle("A{$r}:" . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($contractors) + 2) . $r)
        ->applyFromArray(['font' => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF2C3E50']]]);
    $sheet1->getRowDimension($r)->setRowHeight(24);
    $r++;

    // Header
    $colLetters = ['A'];
    for ($i = 1; $i <= count($contractors); $i++) {
        $colLetters[] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
    }
    $colLetters[] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($contractors) + 2);

    $headers = ['Status'];
    foreach ($contractors as $c) $headers[] = $c;
    $headers[] = 'Total';

    foreach ($headers as $idx => $h) {
        $sheet1->setCellValue($colLetters[$idx] . $r, $h);
    }
    $sheet1->getStyle("A{$r}:" . end($colLetters) . $r)
        ->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF34495E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD0D0D0']]],
        ]);
    $sheet1->getRowDimension($r)->setRowHeight(28);
    $r++;

    // Data rows
    foreach ($pivotRows as $row) {
        $isGrand = $row['survey_status'] === 'Grand Total';
        $sheet1->setCellValue('A' . $r, $row['survey_status']);
        foreach ($contractors as $idx => $c) {
            $colLetter = $colLetters[$idx + 1];
            $val = $row[$c] ?? 0;
            $sheet1->setCellValue($colLetter . $r, $val > 0 ? $val : '');
        }
        $sheet1->setCellValue(end($colLetters) . $r, $row['total'] > 0 ? $row['total'] : '');

        $style = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE0E0E0']]],
            'font' => ['size' => 10, 'bold' => $isGrand],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];
        if ($isGrand) {
            $style['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE8EAF6']];
        }
        $sheet1->getStyle("A{$r}:" . end($colLetters) . $r)->applyFromArray($style);
        $sheet1->getStyle('A' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $r++;
    }

    foreach ($colLetters as $cl) {
        $sheet1->getColumnDimension($cl)->setAutoSize(true);
    }

    dbgLog('Sheet Pivot selesai, mulai Sheet Detail');

    // ── SHEET 2: DETAIL ──
    $sheet2 = $spreadsheet->createSheet();
    $sheet2->setTitle('Detail');

    $detailHeaders = [
        'Permit ID', 'Node ID', 'FDT ID', 'Vendor', 'City/Town',
        'Plan Date Survey', 'Actual Date Survey', 'HP Query',
        'Total FAT', 'Status', 'Surveyor', 'Weather', 'HP Estimate',
        'FAT IDs'
    ];

    $detailCols = [];
    for ($i = 0; $i < count($detailHeaders); $i++) {
        $detailCols[] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
    }

    // Header
    foreach ($detailHeaders as $idx => $h) {
        $sheet2->setCellValue($detailCols[$idx] . '1', $h);
    }
    $sheet2->getStyle("A1:" . end($detailCols) . "1")
        ->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF2C3E50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFD0D0D0']]],
        ]);
    $sheet2->getRowDimension(1)->setRowHeight(28);

    // Data
    $dr = 2;
    foreach ($details as $row) {
        if ($dr % 200 === 0) dbgLog("Proses detail baris ke-{$dr}");
        $fatList = implode(', ', array_map(function($f) {
            return $f['fat_id'] . ($f['hp_survey'] ? ':' . $f['hp_survey'] : '');
        }, $row['fat_ids']));

        $vals = [
            $row['permit_id'], $row['node_id'], $row['fdt_id_cqt'],
            $row['vendor'], $row['city_town'],
            $row['plan_date_survey'] ? date('d-M-Y', strtotime($row['plan_date_survey'])) : '',
            $row['actual_date_survey'] ? date('d-M-Y', strtotime($row['actual_date_survey'])) : '',
            $row['hp_query'], $row['total_fat'], $row['survey_status'],
            $row['surveyor_name'], $row['weather'], $row['hp_estimate'],
            $fatList,
        ];

        $isEven = ($dr % 2 === 0);
        $bg = $isEven ? 'FFF8F9FA' : 'FFFFFFFF';

        foreach ($vals as $idx => $val) {
            $sheet2->setCellValue($detailCols[$idx] . $dr, $val);
        }

        $sheet2->getStyle("A{$dr}:" . end($detailCols) . $dr)
            ->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE0E0E0']]],
                'font' => ['size' => 9],
            ]);

        $dr++;
    }

    foreach ($detailCols as $cl) {
        $sheet2->getColumnDimension($cl)->setAutoSize(true);
    }

    $sheet2->freezePane('A2');

    dbgLog('Semua sheet selesai dibangun, mulai proses save/output');

    // ── Pastikan folder temp writable (PhpSpreadsheet butuh ini untuk build .xlsx) ──
    $localTmp = __DIR__ . '/tmp';
    if (!is_dir($localTmp)) { @mkdir($localTmp, 0775, true); }
    if (is_dir($localTmp) && is_writable($localTmp)) {
        putenv('TMPDIR=' . $localTmp);
        putenv('TEMP=' . $localTmp);
        putenv('TMP=' . $localTmp);
        dbgLog('Pakai temp dir lokal: ' . $localTmp);
    } else {
        dbgLog('Temp dir lokal TIDAK writable (' . $localTmp . '), pakai default sys_get_temp_dir()=' . sys_get_temp_dir()
            . ' writable=' . (is_writable(sys_get_temp_dir()) ? 'ya' : 'TIDAK'));
    }

    // ── OUTPUT ──
    $spreadsheet->setActiveSheetIndex(0);
    $filename = 'Survey_CQT_Export_' . date('Ymd_His') . '.xlsx';

    ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    dbgLog('=== SELESAI, file berhasil dikirim ===');
    exit;

} catch (\Throwable $e) {
    dbgLog('!!! THROWABLE: ' . get_class($e) . ' - ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    if (ob_get_level() > 0) ob_end_clean();
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}