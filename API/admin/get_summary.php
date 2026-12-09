<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)', 'Monitor (B2S)', 'Monitor (RBL)'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

if (mysqli_connect_errno()) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . mysqli_connect_error()]);
    exit;
}

$year_filter    = isset($_GET['year'])   ? trim($_GET['year'])   : '';
$vendor_filters = isset($_GET['vendor']) && is_array($_GET['vendor'])
                  ? array_filter(array_map('trim', $_GET['vendor']))
                  : [];

$sql_years = "SELECT DISTINCT year_full FROM bast_b2s WHERE year_full IS NOT NULL AND year_full != '' ORDER BY year_full DESC";
$years_result = mysqli_query($conn_mysql, $sql_years);
$available_years = [];
if ($years_result) {
    while ($yrow = mysqli_fetch_assoc($years_result)) {
        $available_years[] = $yrow['year_full'];
    }
}

$sql_vendors = "SELECT DISTINCT contractor_lm FROM bast_b2s WHERE contractor_lm IS NOT NULL AND contractor_lm != '' ORDER BY contractor_lm ASC";
$vendors_result = mysqli_query($conn_mysql, $sql_vendors);
$available_vendors = [];
if ($vendors_result) {
    while ($vrow = mysqli_fetch_assoc($vendors_result)) {
        $available_vendors[] = $vrow['contractor_lm'];
    }
}

$where_parts = [];
if ($year_filter !== '') {
    $year_filter_esc = mysqli_real_escape_string($conn_mysql, $year_filter);
    $where_parts[] = "a.year_full = '$year_filter_esc'";
}
if (!empty($vendor_filters)) {
    $escaped = array_map(fn($v) => "'" . mysqli_real_escape_string($conn_mysql, $v) . "'", $vendor_filters);
    $where_parts[] = "a.contractor_lm IN (" . implode(',', $escaped) . ")";
}
$where_clause = !empty($where_parts) ? " WHERE " . implode(' AND ', $where_parts) : "";

$sql = "SELECT
            a.contractor_lm,
            a.cluster_id,
            a.status_be,
            a.general_status_lm_and_feeder,
            a.status_atp_approval,
            a.complete_strand,
            a.status_abd_feeder,
            a.baut,
            a.flagging_area_type,
            a.hp_regular,
            a.hp_small_alley,
            b.no_baut,
            b.total_hp
        FROM bast_b2s a
        LEFT JOIN contra_baut_list b ON b.cluster_id = a.cluster_id
            AND b.revision_date <=> (
                SELECT MAX(cb.revision_date)
                FROM contra_baut_list cb
                WHERE cb.cluster_id = a.cluster_id
            )" . $where_clause;

$result = mysqli_query($conn_mysql, $sql);

if (!$result) {
    error_log("Query Error: " . mysqli_error($conn_mysql));
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

$pivot = [];
$columns = [];
$rowTotals = [];
$colTotals = [];
$grandTotal = 0;

foreach ($data as $row) {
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

    if (!isset($columns[$contractor])) {
        $columns[$contractor] = true;
    }

    $is_small_alley       = ($flagging_area === 'NRO B2S Small Alley (Add Splitter)');
    $hp_reference         = $is_small_alley ? $hp_small_alley : $hp_regular;
    $no_baut_filled       = ($no_baut !== '');
    $baut_or_no_baut_filled = ($baut !== '' || $no_baut_filled);
    $hp_mismatch          = $baut_or_no_baut_filled
                            && ($total_hp !== null)
                            && ($hp_reference !== null)
                            && ((float)$total_hp !== (float)$hp_reference);

    $req_met = ($status_feeder   === '01.a. Construction Done (Doc Completed)')
            && ($complete_strand === 'Done')
            && in_array($status_abd, ['4. Doc Complete', '5. No Need Doc Feeder'], true)
            && ($status_be       === 'Teco Done');            

    $flagging_auto_complete = in_array($flagging_area, [
        'NRO B2S Small Alley',
        'NRO B2S Longdrop',
        'NRO LD Rebuild to B2S'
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

    if (!isset($pivot[$status])) {
        $pivot[$status] = [];
    }
    if (!isset($pivot[$status][$contractor])) {
        $pivot[$status][$contractor] = 0;
    }
    $pivot[$status][$contractor]++;

    if (!isset($rowTotals[$status])) {
        $rowTotals[$status] = 0;
    }
    $rowTotals[$status]++;

    if (!isset($colTotals[$contractor])) {
        $colTotals[$contractor] = 0;
    }
    $colTotals[$contractor]++;

    $grandTotal++;
}

ksort($columns);
$statusOrder = ['BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete', 'BAUT HP Revision'];

echo json_encode([
    'success' => true,
    'availableYears' => $available_years,
    'selectedYear' => $year_filter,
    'availableVendors' => $available_vendors,
    'selectedVendors' => array_values($vendor_filters),
    'columns' => array_keys($columns),
    'pivot' => $pivot,
    'rowTotals' => $rowTotals,
    'colTotals' => $colTotals,
    'grandTotal' => $grandTotal,
    'statusOrder' => $statusOrder
]);