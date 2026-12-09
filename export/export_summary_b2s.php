<?php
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

if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)', 'Monitor (B2S)', 'Monitor (RBL)'], true)) {
    http_response_code(401);
    exit('Unauthorized.');
}

require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/helpers.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if (mysqli_connect_errno()) {
    exit('Database connection failed.');
}

/* ============================================================
   FILTER AKTIF (dibawa dari summary_b2s.php)
   - Pivot : pivot_year, pivot_vendor[]
   - Detail: year, status, status_sap_be, vendor[]
============================================================ */
$pivot_year    = trim($_GET['pivot_year'] ?? '');
$pivot_vendors = xl_norm($_GET['pivot_vendor'] ?? []);
$year          = trim($_GET['year'] ?? '');
$status        = trim($_GET['status'] ?? '');
$status_sap_be = trim($_GET['status_sap_be'] ?? '');
$vendors       = xl_norm($_GET['vendor'] ?? []);

$statusOrder = ['BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete', 'BAUT HP Revision'];

/* ============================================================
   PIVOT — BAUT Status Overview (BAUT x Vendor)
   Logika sama dengan API/get_summary.php
============================================================ */
$pivot_where = [];
if ($pivot_year !== '') {
    $pivot_where[] = "a.year_full = '" . xl_esc($conn_mysql, $pivot_year) . "'";
}
if (!empty($pivot_vendors)) {
    $ev = array_map(fn($v) => "'" . xl_esc($conn_mysql, $v) . "'", $pivot_vendors);
    $pivot_where[] = "a.contractor_lm IN (" . implode(',', $ev) . ")";
}
$pivot_where_sql = count($pivot_where) > 0 ? " WHERE " . implode(' AND ', $pivot_where) : "";

$sql = "SELECT
            a.contractor_lm, a.cluster_id, a.status_be, a.general_status_lm_and_feeder,
            a.status_atp_approval, a.complete_strand, a.status_abd_feeder, a.baut,
            a.flagging_area_type, a.hp_regular, a.hp_small_alley,
            b.no_baut, b.total_hp
        FROM bast_b2s a
        LEFT JOIN contra_baut_list b ON b.cluster_id = a.cluster_id
            AND b.revision_date <=> (
                SELECT MAX(cb.revision_date)
                FROM contra_baut_list cb
                WHERE cb.cluster_id = a.cluster_id
            )" . $pivot_where_sql;

$res = mysqli_query($conn_mysql, $sql);
if (!$res) {
    exit('Query failed: ' . mysqli_error($conn_mysql));
}

$pivot = [];
$columns = [];
$rowTotals = [];
$colTotals = [];
$grandTotal = 0;

while ($row = mysqli_fetch_assoc($res)) {
    $contractor      = $row['contractor_lm'] ?: 'Unknown';
    $status_atp      = trim($row['status_atp_approval'] ?? '');
    $status_be       = trim($row['status_be'] ?? '');
    $status_feeder   = trim($row['general_status_lm_and_feeder'] ?? '');
    $complete_strand = trim($row['complete_strand'] ?? '');
    $status_abd      = trim($row['status_abd_feeder'] ?? '');
    $baut            = trim($row['baut'] ?? '');
    $no_baut         = trim($row['no_baut'] ?? '');
    $flagging_area   = trim($row['flagging_area_type'] ?? '');
    $total_hp        = $row['total_hp'];
    $hp_regular      = $row['hp_regular'];
    $hp_small_alley  = $row['hp_small_alley'];

    $is_small_alley = ($flagging_area === 'NRO B2S Small Alley (Add Splitter)');
    $hp_reference   = $is_small_alley ? $hp_small_alley : $hp_regular;
    $no_baut_filled = ($no_baut !== '');
    $baut_or_no_baut_filled = ($baut !== '' || $no_baut_filled);
    $hp_mismatch    = $baut_or_no_baut_filled
                      && ($total_hp !== null)
                      && ($hp_reference !== null)
                      && ((float)$total_hp !== (float)$hp_reference);

    $req_met = ($status_feeder === '01.a. Construction Done (Doc Completed)')
            && ($complete_strand === 'Done')
            && in_array($status_abd, ['4. Doc Complete', '5. No Need Doc Feeder'], true)
            && ($status_be === 'Teco Done');

    $flagging_auto_complete = in_array($flagging_area, [
        'NRO B2S Small Alley', 'NRO B2S Longdrop', 'NRO LD Rebuild to B2S'
    ], true);

    if ($hp_mismatch) {
        $status = 'BAUT HP Revision';
    } elseif ($status_atp === '01. ATP Approved' || $flagging_auto_complete) {
        $status = 'BAUT Complete';
    } elseif ($no_baut_filled) {
        $status = 'BAUT Submitted';
    } elseif ($req_met) {
        $status = 'Ready for BAUT';
    } else {
        $status = 'Requirements Incomplete';
    }

    $columns[$contractor] = true;
    $pivot[$status][$contractor] = ($pivot[$status][$contractor] ?? 0) + 1;
    $rowTotals[$status] = ($rowTotals[$status] ?? 0) + 1;
    $colTotals[$contractor] = ($colTotals[$contractor] ?? 0) + 1;
    $grandTotal++;
}
ksort($columns);

/* ============================================================
   DETAIL — List of Areas (BAUT Details)
   Logika sama dengan API/get_summary_detail.php
============================================================ */
$FLAGGING_AUTO_COMPLETE_SQL = "a.flagging_area_type IN ('NRO B2S Small Alley', 'NRO B2S Longdrop', 'NRO LD Rebuild to B2S')";
$FLAGGING_NOT_AUTO_COMPLETE_SQL = "(a.flagging_area_type IS NULL OR a.flagging_area_type NOT IN ('NRO B2S Small Alley', 'NRO B2S Longdrop', 'NRO LD Rebuild to B2S'))";

$BAUT_COMPLETE_SQL = "(
    (a.status_atp_approval = '01. ATP Approved' OR $FLAGGING_AUTO_COMPLETE_SQL)
    AND (b.no_baut IS NULL OR b.no_baut = ''
         OR NOT (
             (b.total_hp IS NOT NULL AND (
                 (a.flagging_area_type = 'NRO B2S Small Alley (Add Splitter)' AND CAST(b.total_hp AS DECIMAL(15,2)) <> CAST(a.hp_small_alley AS DECIMAL(15,2)))
                 OR (a.flagging_area_type <> 'NRO B2S Small Alley (Add Splitter)' AND CAST(b.total_hp AS DECIMAL(15,2)) <> CAST(a.hp_regular AS DECIMAL(15,2)))
             ))
         )
    )
)";

$BAUT_SUBMITTED_SQL = "(
    a.status_atp_approval != '01. ATP Approved'
    AND $FLAGGING_NOT_AUTO_COMPLETE_SQL
    AND (b.no_baut IS NOT NULL AND b.no_baut != '')
    AND NOT (
        b.total_hp IS NOT NULL AND (
            (a.flagging_area_type = 'NRO B2S Small Alley (Add Splitter)' AND CAST(b.total_hp AS DECIMAL(15,2)) <> CAST(a.hp_small_alley AS DECIMAL(15,2)))
            OR (a.flagging_area_type <> 'NRO B2S Small Alley (Add Splitter)' AND CAST(b.total_hp AS DECIMAL(15,2)) <> CAST(a.hp_regular AS DECIMAL(15,2)))
        )
    )
)";

$READY_SQL = "(
    a.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'
    AND a.complete_strand = 'Done'
    AND a.status_abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')
    AND a.status_be = 'Teco Done'
    AND (a.baut IS NULL OR a.baut = '')
    AND (b.no_baut IS NULL OR b.no_baut = '')
    AND a.status_atp_approval != '01. ATP Approved'
    AND $FLAGGING_NOT_AUTO_COMPLETE_SQL
)";

$INCOMPLETE_SQL = "(
    (b.no_baut IS NULL OR b.no_baut = '')
    AND a.status_atp_approval != '01. ATP Approved'
    AND $FLAGGING_NOT_AUTO_COMPLETE_SQL
    AND NOT (
        a.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'
        AND a.complete_strand = 'Done'
        AND a.status_abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')
        AND a.status_be = 'Teco Done'
        AND (a.baut IS NULL OR a.baut = '')
    )
)";

$HP_REVISION_SQL = "(
    (a.baut IS NOT NULL AND a.baut != '' OR b.no_baut IS NOT NULL AND b.no_baut != '')
    AND b.total_hp IS NOT NULL
    AND (
        (a.flagging_area_type = 'NRO B2S Small Alley (Add Splitter)' AND CAST(b.total_hp AS DECIMAL(15,2)) <> CAST(a.hp_small_alley AS DECIMAL(15,2)))
        OR (a.flagging_area_type <> 'NRO B2S Small Alley (Add Splitter)' AND CAST(b.total_hp AS DECIMAL(15,2)) <> CAST(a.hp_regular AS DECIMAL(15,2)))
    )
)";

$conditions = [];

if ($year !== '') {
    $conditions[] = "a.year_full = '" . xl_esc($conn_mysql, $year) . "'";
}
if (!empty($vendors)) {
    $ev = array_map(fn($v) => "'" . xl_esc($conn_mysql, $v) . "'", $vendors);
    $conditions[] = "a.contractor_lm IN (" . implode(',', $ev) . ")";
}

if ($status === 'BAUT Complete') {
    $conditions[] = $BAUT_COMPLETE_SQL;
} elseif ($status === 'BAUT Submitted') {
    $conditions[] = $BAUT_SUBMITTED_SQL;
} elseif ($status === 'Ready for BAUT') {
    $conditions[] = $READY_SQL;
} elseif ($status === 'Requirements Incomplete') {
    $conditions[] = $INCOMPLETE_SQL;
} elseif ($status === 'BAUT HP Revision') {
    $conditions[] = $HP_REVISION_SQL;
}

if ($status_sap_be === 'Teco Done') {
    $conditions[] = "a.status_be = 'Teco Done'";
} elseif ($status_sap_be === 'Not Yet Eligible') {
    $conditions[] = "(a.status_be IS NULL OR a.status_be NOT IN ('Teco Done'))";
}

$sql = "SELECT
            a.cluster_id, a.cluster_name, a.pid, a.fdt_id, a.city,
            a.contractor_lm, a.status_be, a.status_atp_approval,
            a.general_status_lm_and_feeder, a.complete_strand, a.status_abd_feeder,
            a.baut, a.flagging_area_type, a.hp_regular, a.hp_small_alley,
            b.no_baut, b.total_hp
        FROM bast_b2s a
        LEFT JOIN (
            SELECT cb1.cluster_id, cb1.no_baut, cb1.total_hp, cb1.revision_date
            FROM contra_baut_list cb1
            LEFT JOIN (
                SELECT cluster_id, MAX(revision_date) AS max_date
                FROM contra_baut_list
                GROUP BY cluster_id
            ) cb2 ON cb1.cluster_id = cb2.cluster_id
            WHERE cb1.revision_date = cb2.max_date
               OR cb2.max_date IS NULL
        ) b ON b.cluster_id = a.cluster_id";

if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

$res = mysqli_query($conn_mysql, $sql);
if (!$res) {
    exit('Query failed: ' . mysqli_error($conn_mysql));
}

$detailRows = [];
while ($row = mysqli_fetch_assoc($res)) {
    $status_atp      = trim($row['status_atp_approval'] ?? '');
    $status_be       = trim($row['status_be'] ?? '');
    $status_feeder   = trim($row['general_status_lm_and_feeder'] ?? '');
    $complete_strand = trim($row['complete_strand'] ?? '');
    $status_abd      = trim($row['status_abd_feeder'] ?? '');
    $no_baut         = trim($row['no_baut'] ?? '');
    $baut            = trim($row['baut'] ?? '');
    $flagging_area   = trim($row['flagging_area_type'] ?? '');
    $total_hp        = $row['total_hp'];
    $hp_regular      = $row['hp_regular'];
    $hp_small_alley  = $row['hp_small_alley'];

    $is_small_alley = ($flagging_area === 'NRO B2S Small Alley (Add Splitter)');
    $hp_reference   = $is_small_alley ? $hp_small_alley : $hp_regular;
    $no_baut_filled = ($no_baut !== '');
    $baut_or_no_baut_filled = ($baut !== '' || $no_baut_filled);
    $hp_mismatch    = $baut_or_no_baut_filled
                      && ($total_hp !== null)
                      && ($hp_reference !== null)
                      && ((float)$total_hp !== (float)$hp_reference);

    $req_met = ($status_feeder === '01.a. Construction Done (Doc Completed)')
            && ($complete_strand === 'Done')
            && in_array($status_abd, ['4. Doc Complete', '5. No Need Doc Feeder'], true)
            && ($status_be === 'Teco Done');

    $flagging_auto_complete = in_array($flagging_area, [
        'NRO B2S Small Alley', 'NRO B2S Longdrop', 'NRO LD Rebuild to B2S'
    ], true);

    if ($hp_mismatch) {
        $status = 'BAUT HP Revision';
    } elseif ($status_atp === '01. ATP Approved' || $flagging_auto_complete) {
        $status = 'BAUT Complete';
    } elseif ($no_baut_filled) {
        $status = 'BAUT Submitted';
    } elseif ($req_met) {
        $status = 'Ready for BAUT';
    } else {
        $status = 'Requirements Incomplete';
    }

    $detailRows[] = [
        $row['cluster_id'] ?? '',
        $row['cluster_name'] ?? '',
        $row['pid'] ?? '',
        $row['fdt_id'] ?? '',
        $row['city'] ?? '',
        $row['contractor_lm'] ?? '',
        $row['status_be'] ?? '',
        $row['status_atp_approval'] ?? '',
        $row['general_status_lm_and_feeder'] ?? '',
        $row['complete_strand'] ?? '',
        $row['status_abd_feeder'] ?? '',
        $status,
    ];
}

/* ============================================================
   BUILD WORKBOOK
============================================================ */
$spreadsheet = new Spreadsheet();
$spreadsheet->getProperties()
    ->setCreator('CONTRA')
    ->setTitle('Summary B2S Export - ' . date('d M Y'));

// ── Sheet 1: Pivot ──
$sheetPivot = $spreadsheet->getActiveSheet();
$sheetPivot->setTitle('Pivot');
$row = 1;
xl_writePivot(
    $sheetPivot, $row,
    'BAUT Status Overview (B2S)',
    $statusOrder,
    array_keys($columns),
    $pivot,
    $rowTotals,
    $colTotals,
    $grandTotal
);

// ── Sheet 2: Detail ──
$sheetDetail = $spreadsheet->createSheet();
$sheetDetail->setTitle('BAUT Details');
$detailHeaders = [
    'Cluster ID', 'Cluster Name', 'PID', 'FDT ID', 'City', 'Vendor',
    'Status SAP BE', 'Status ATP Approval', 'General Status', 'Strand', 'ABD Status', 'Status'
];
$detailWidths = [14, 28, 14, 14, 18, 30, 16, 22, 30, 12, 22, 22];
$row = 1;
xl_writeDetail($sheetDetail, $row, 'BAUT Details', $detailHeaders, $detailRows, $detailWidths);

$spreadsheet->setActiveSheetIndex(0);

/* ============================================================
   OUTPUT
============================================================ */
$filename = 'Summary_B2S_' . date('Ymd_His') . '.xlsx';

ob_end_clean();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
