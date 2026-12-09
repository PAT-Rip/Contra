<?php
// ──────────────────────────────────────────────────────────────────────────────
//  Export Excel — Detail Area (RBL, sisi vendor)
//  GET /API/baut_rbl/rbl_export_summary_detail.php
//        ?type=lm|fd [&year=...] [&status=...] [&cluster=...]
//
//  Query & logika status SAMA dengan rbl_get_summary_detail_vendor.php,
//  filter (year, status, cluster) sama dengan applyFilter() di
//  rbl_summary_page.php. Kolom = kolom tabel pada tampilan.
//  Cara export (PhpSpreadsheet → php://output) mengikuti export_summary_rbl.php.
// ──────────────────────────────────────────────────────────────────────────────
ob_start();
set_time_limit(300);
ini_set('memory_limit', '512M');

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'] ?? '', 'BAUT (RBL)')) {
    http_response_code(401);
    exit('Unauthorized.');
}

require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

if (mysqli_connect_errno()) {
    exit('Database connection failed.');
}

$vendor = $_SESSION['vendor'] ?? '';
if ($vendor === '') {
    exit('Vendor not found in session.');
}

define('BAUT_TYPE_ATP_ONSITE', 'ATP Onsite');

$type = strtolower(trim($_GET['type'] ?? 'lm'));
if (!in_array($type, ['lm', 'fd'], true)) {
    exit('Invalid type parameter. Use lm or fd.');
}

$year_filter    = trim($_GET['year']    ?? '');
$status_filter  = trim($_GET['status']  ?? '');
$cluster_filter = strtolower(trim($_GET['cluster'] ?? ''));

$vendor_esc = mysqli_real_escape_string($conn_mysql, $vendor);
$baut_table = ($type === 'fd') ? 'contra_rbl_baut_list_fd' : 'contra_rbl_baut_list_lm';

// ── Branch vendor (sama dengan rbl_get_summary_detail_vendor.php) ─────────────
if ($type === 'fd') {
    $branch_where = "a.contractor_feeder = '$vendor_esc'
                     AND COALESCE(a.contractor_lm, '') != '$vendor_esc'";
} else {
    $branch_where = "a.contractor_lm = '$vendor_esc'";
}
$conditions = [$branch_where];
if ($year_filter !== '') {
    $conditions[] = "a.year_full = '" . mysqli_real_escape_string($conn_mysql, $year_filter) . "'";
}

// ── Subquery revisi terakhir yang no_baut-nya terisi ──────────────────────────
$lm_baut_sub = "(SELECT x1.cluster_id, x1.no_baut, x1.total_hp
                 FROM contra_rbl_baut_list_lm x1
                 INNER JOIN (
                     SELECT cluster_id, MAX(COALESCE(revision_date, '1900-01-01')) AS max_date
                     FROM contra_rbl_baut_list_lm
                     WHERE no_baut IS NOT NULL AND no_baut != ''
                     GROUP BY cluster_id
                 ) x2 ON x1.cluster_id = x2.cluster_id
                       AND COALESCE(x1.revision_date, '1900-01-01') = x2.max_date
                 GROUP BY x1.cluster_id)";
$fd_baut_sub = "(SELECT x1.cluster_id, x1.no_baut, x1.total_hp
                 FROM contra_rbl_baut_list_fd x1
                 INNER JOIN (
                     SELECT cluster_id, MAX(COALESCE(revision_date, '1900-01-01')) AS max_date
                     FROM contra_rbl_baut_list_fd
                     WHERE no_baut IS NOT NULL AND no_baut != ''
                     GROUP BY cluster_id
                 ) x2 ON x1.cluster_id = x2.cluster_id
                       AND COALESCE(x1.revision_date, '1900-01-01') = x2.max_date
                 GROUP BY x1.cluster_id)";

$pid_col       = ($type === 'fd') ? 'a.pid_feeder' : 'a.pid_lm';
$core_col      = ($type === 'fd') ? 'b.total_core_used,' : '';

$sql = "SELECT
            a.cluster_id,
            a.cluster_name,
            $pid_col AS pid,
            a.fdt_id,
            a.city,
            a.year_full,
            a.contractor_lm,
            a.contractor_feeder,
            a.status_be_lm,
            a.status_be_fd,
            a.status_doc_atp_lm,
            a.status_doc_atp_fd,
            a.baut_type_lm,
            a.baut_type_fd,
            a.general_status_lm_and_feeder,
            a.strand_lm,
            a.strand_fd,
            a.abd_feeder,
            a.hp_final,
            $core_col
            lm_baut.no_baut  AS no_baut_lm,
            lm_baut.total_hp AS total_hp_lm,
            fd_baut.no_baut  AS no_baut_fd,
            fd_baut.total_hp AS total_hp_fd,
            (SELECT COUNT(*) FROM {$baut_table} cb WHERE cb.cluster_id = a.cluster_id) - 1 AS total_revision
        FROM rbl_bast a
        LEFT JOIN {$baut_table} b ON b.cluster_id = a.cluster_id
            AND b.revision_date <=> (
                SELECT MAX(cb.revision_date)
                FROM {$baut_table} cb
                WHERE cb.cluster_id = a.cluster_id
            )
        LEFT JOIN {$lm_baut_sub} lm_baut ON lm_baut.cluster_id = a.cluster_id
        LEFT JOIN {$fd_baut_sub} fd_baut ON fd_baut.cluster_id = a.cluster_id
        WHERE " . implode(' AND ', $conditions) . "
        ORDER BY a.year_full DESC, a.cluster_id ASC";

$result = mysqli_query($conn_mysql, $sql);
if (!$result) {
    error_log("Export Query Error [{$type}]: " . mysqli_error($conn_mysql));
    exit('Query failed.');
}

// ── Status (sama dengan rbl_get_summary_detail_vendor.php) ────────────────────
function rbl_vendor_detail_status(array $row, string $type): string
{
    $atp_lm       = trim($row['status_doc_atp_lm'] ?? '');
    $atp_fd       = trim($row['status_doc_atp_fd'] ?? '');
    $be_lm        = trim($row['status_be_lm'] ?? '');
    $be_fd        = trim($row['status_be_fd'] ?? '');
    $gen_status   = trim($row['general_status_lm_and_feeder'] ?? '');
    $strand_lm    = trim($row['strand_lm'] ?? '');
    $strand_fd    = trim($row['strand_fd'] ?? '');
    $abd          = trim($row['abd_feeder'] ?? '');
    $baut_type_lm = trim($row['baut_type_lm'] ?? '');
    $baut_type_fd = trim($row['baut_type_fd'] ?? '');

    $con_lm = strtoupper(trim($row['contractor_lm'] ?? ''));
    $con_fd = strtoupper(trim($row['contractor_feeder'] ?? ''));
    $con_fd = ($con_fd === '0') ? '' : $con_fd;

    $has_no_baut_lm = !empty(trim($row['no_baut_lm'] ?? ''));
    $has_no_baut_fd = !empty(trim($row['no_baut_fd'] ?? ''));
    $total_hp_lm    = $row['total_hp_lm'];
    $total_hp_fd    = $row['total_hp_fd'];
    $hp_final       = $row['hp_final'];

    $same_vendor = ($con_lm !== '' && $con_fd !== '' && $con_lm === $con_fd);
    $gen_ok      = ($gen_status === '01.a. Construction Done (Doc Completed)');
    $abd_ok      = in_array($abd, ['4. Doc Complete', '5. No Need Doc Feeder'], true);

    if ($type === 'lm') {
        if ($same_vendor) {
            $hp_mismatch = ($has_no_baut_lm || $has_no_baut_fd)
                && (
                    ($has_no_baut_lm && $total_hp_lm !== null && $hp_final !== null && (float)$total_hp_lm !== (float)$hp_final)
                    || ($has_no_baut_fd && $total_hp_fd !== null && $hp_final !== null && (float)$total_hp_fd !== (float)$hp_final)
                );
            $baut_complete = ($atp_lm === '01. ATP Approved' && $atp_fd === '01. ATP Approved')
                || ($baut_type_lm === BAUT_TYPE_ATP_ONSITE);
            $baut_submitted = ($has_no_baut_lm || $has_no_baut_fd);
            $req_met = $gen_ok
                && ($strand_lm === 'Done') && ($strand_fd === 'Done')
                && $abd_ok
                && !$has_no_baut_lm && !$has_no_baut_fd;
            $ready = ($be_lm === 'Teco Done' && $be_fd === 'Teco Done' && $req_met);
        } else {
            $hp_mismatch = $has_no_baut_lm
                && $total_hp_lm !== null && $hp_final !== null
                && (float)$total_hp_lm !== (float)$hp_final;
            $baut_complete = ($atp_lm === '01. ATP Approved')
                || ($baut_type_lm === BAUT_TYPE_ATP_ONSITE);
            $baut_submitted = $has_no_baut_lm;
            $req_met = $gen_ok && ($strand_lm === 'Done') && $abd_ok && !$has_no_baut_lm;
            $ready = ($be_lm === 'Teco Done' && $req_met);
        }
    } else {
        $hp_mismatch = $has_no_baut_fd
            && $total_hp_fd !== null && $hp_final !== null
            && (float)$total_hp_fd !== (float)$hp_final;
        $baut_complete = ($atp_fd === '01. ATP Approved')
            || ($baut_type_fd === BAUT_TYPE_ATP_ONSITE);
        $baut_submitted = $has_no_baut_fd;
        $req_met = $gen_ok && ($strand_fd === 'Done') && $abd_ok && !$has_no_baut_fd;
        $ready = ($be_fd === 'Teco Done' && $req_met);
    }

    if ($hp_mismatch)    return 'BAUT HP Revision';
    if ($baut_complete)  return 'BAUT Complete';
    if ($baut_submitted) return 'BAUT Submitted';
    if ($ready)          return 'Ready for BAUT';
    return 'Requirements Incomplete';
}

// ── Kolom (urutan & judul = tabel di tampilan, tanpa kolom "#") ───────────────
$num = fn($v) => ($v === null || $v === '') ? '' : (float)$v;

if ($type === 'lm') {
    $sheetTitle = 'Detail LM';
    $title      = 'Detail Area - Lastmile (LM)';
    $headers    = ['No', 'Cluster ID', 'Cluster Name', 'PID', 'FDT ID', 'City', 'Year', 'Status',
                   'BAUT Type', 'No. BAUT', 'Total Revision', 'HP Validate', 'HP Created',
                   'Status BE', 'Status Feeder', 'Strand', 'Status ABD', 'ATP Approval'];
    $widths     = [6, 14, 30, 16, 14, 18, 8, 24, 12, 22, 10, 12, 12, 16, 34, 10, 22, 22];
    $numCols    = [12, 13];            // HP Validate, HP Created
} else {
    $sheetTitle = 'Detail FD';
    $title      = 'Detail Area - Feeder (FD)';
    $headers    = ['No', 'Cluster ID', 'Cluster Name', 'PID', 'FDT ID', 'City', 'Year', 'Status',
                   'BAUT Type', 'No. BAUT', 'Total Revision', 'HP Validate', 'HP Created',
                   'Status BE', 'Total Core Used', 'Status ABD', 'ATP Approval'];
    $widths     = [6, 14, 30, 16, 14, 18, 8, 24, 12, 22, 10, 12, 12, 16, 14, 22, 22];
    $numCols    = [12, 13, 15];        // HP Validate, HP Created, Total Core Used
}

$rows = [];
$no   = 0;
while ($r = mysqli_fetch_assoc($result)) {
    $status = rbl_vendor_detail_status($r, $type);

    // Filter yang sama dengan applyFilter() di halaman
    if ($status_filter !== '' && $status !== $status_filter) continue;
    if ($cluster_filter !== '' && stripos($r['cluster_id'] ?? '', $cluster_filter) === false) continue;

    $no++;
    $no_baut  = ($type === 'fd') ? ($r['no_baut_fd'] ?? '') : ($r['no_baut_lm'] ?? '');
    $total_hp = ($type === 'fd') ? $r['total_hp_fd'] : $r['total_hp_lm'];
    $bautType = ($type === 'fd') ? 'Feeder' : 'Lastmile';

    if ($type === 'lm') {
        $rows[] = [
            $no,
            $r['cluster_id'] ?? '',
            $r['cluster_name'] ?? '',
            $r['pid'] ?? '',
            $r['fdt_id'] ?? '',
            $r['city'] ?? '',
            $r['year_full'] ?? '',
            $status,
            $bautType,
            $no_baut,
            (int)($r['total_revision'] ?? 0),
            $num($r['hp_final']),
            $num($total_hp),
            $r['status_be_lm'] ?? '',
            $r['general_status_lm_and_feeder'] ?? '',
            $r['strand_lm'] ?? '',
            $r['abd_feeder'] ?? '',
            $r['status_doc_atp_lm'] ?? '',
        ];
    } else {
        $rows[] = [
            $no,
            $r['cluster_id'] ?? '',
            $r['cluster_name'] ?? '',
            $r['pid'] ?? '',
            $r['fdt_id'] ?? '',
            $r['city'] ?? '',
            $r['year_full'] ?? '',
            $status,
            $bautType,
            $no_baut,
            (int)($r['total_revision'] ?? 0),
            $num($r['hp_final']),
            $num($total_hp),
            $r['status_be_fd'] ?? '',
            $num($r['total_core_used'] ?? null),
            $r['abd_feeder'] ?? '',
            $r['status_doc_atp_fd'] ?? '',
        ];
    }
}

// ══════════════════════════════════════════════════════════════════════════════
//  BUILD WORKBOOK
// ══════════════════════════════════════════════════════════════════════════════
$spreadsheet = new Spreadsheet();
$spreadsheet->getProperties()
    ->setCreator('CONTRA')
    ->setTitle('RBL ' . $title . ' - ' . date('d M Y'));

$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle($sheetTitle);

$colCount = count($headers);
$lastCol  = Coordinate::stringFromColumnIndex($colCount);

// Judul + info filter
$sheet->setCellValue('A1', $title);
$sheet->mergeCells("A1:{$lastCol}1");
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

$filterInfo = 'Vendor: ' . $vendor
    . ' | Year: '    . ($year_filter   !== '' ? $year_filter   : 'All')
    . ' | Status: '  . ($status_filter !== '' ? $status_filter : 'All')
    . ' | Cluster: ' . (trim($_GET['cluster'] ?? '') !== '' ? trim($_GET['cluster']) : 'All')
    . ' | Total: '   . count($rows)
    . ' | Exported: ' . date('d M Y H:i');
$sheet->setCellValue('A2', $filterInfo);
$sheet->mergeCells("A2:{$lastCol}2");
$sheet->getStyle('A2')->getFont()->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF6B7C8F'));

// Header
$hr = 4;
foreach ($headers as $i => $h) {
    $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $hr, $h);
}
$sheet->getStyle("A{$hr}:{$lastCol}{$hr}")->applyFromArray([
    'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF2F4F6F']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
]);
$sheet->getRowDimension($hr)->setRowHeight(24);

// Data
$r0 = $hr + 1;
if (!empty($rows)) {
    $sheet->fromArray($rows, null, "A{$r0}", true);
    $lastRow = $r0 + count($rows) - 1;

    $sheet->getStyle("A{$r0}:{$lastCol}{$lastRow}")->applyFromArray([
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE8EDF2']]],
        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
    ]);

    // Kolom teks yang tidak boleh berubah jadi angka/ilmiah (cluster, PID, FDT, No. BAUT)
    foreach ([2, 4, 5, 10] as $ci) {
        $c = Coordinate::stringFromColumnIndex($ci);
        $sheet->getStyle("{$c}{$r0}:{$c}{$lastRow}")->getNumberFormat()->setFormatCode('@');
    }
    foreach ($numCols as $ci) {
        $c = Coordinate::stringFromColumnIndex($ci);
        $sheet->getStyle("{$c}{$r0}:{$c}{$lastRow}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("{$c}{$r0}:{$c}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }
    foreach ([1, 7, 9, 11] as $ci) { // No, Year, BAUT Type, Total Revision
        $c = Coordinate::stringFromColumnIndex($ci);
        $sheet->getStyle("{$c}{$r0}:{$c}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }
    $sheet->setAutoFilter("A{$hr}:{$lastCol}{$lastRow}");
} else {
    $sheet->setCellValue("A{$r0}", 'Tidak ada data yang sesuai filter.');
    $sheet->mergeCells("A{$r0}:{$lastCol}{$r0}");
    $sheet->getStyle("A{$r0}")->getFont()->setItalic(true);
}

foreach ($widths as $i => $w) {
    $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($w);
}
$sheet->freezePane('C' . $r0);

// ══════════════════════════════════════════════════════════════════════════════
//  OUTPUT
// ══════════════════════════════════════════════════════════════════════════════
$filename = 'RBL_Detail_' . strtoupper($type) . '_' . date('Ymd_His') . '.xlsx';

ob_end_clean();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

mysqli_close($conn_mysql);
exit;
