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

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'], 'BAUT (B2S)')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

if (mysqli_connect_errno()) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . mysqli_connect_error()]);
    exit;
}

$vendor = $_SESSION['vendor'] ?? '';

if ($vendor === '') {
    echo json_encode(['success' => false, 'message' => 'Vendor not found in session.']);
    exit;
}

$vendor_esc = mysqli_real_escape_string($conn_mysql, $vendor);

// Ambil distinct year_full sebagai kolom pivot
$sql_years = "SELECT DISTINCT year_full FROM bast_b2s
              WHERE year_full IS NOT NULL AND year_full != ''
                AND contractor_lm = '$vendor_esc'
              ORDER BY year_full ASC";
$years_result = mysqli_query($conn_mysql, $sql_years);
$columns = [];
if ($years_result) {
    while ($yrow = mysqli_fetch_assoc($years_result)) {
        $columns[] = $yrow['year_full'];
    }
}

$sql = "SELECT
            a.cluster_id,
            a.year_full,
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
            )
        WHERE a.contractor_lm = '$vendor_esc'";

$result = mysqli_query($conn_mysql, $sql);

if (!$result) {
    error_log("Query Error: " . mysqli_error($conn_mysql));
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

$pivot      = [];
$rowTotals  = [];
$colTotals  = [];
$grandTotal = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $year_col          = trim($row['year_full'] ?? '') ?: 'Unknown';
    $status_atp        = trim($row['status_atp_approval'] ?? '');
    $status_be         = trim($row['status_be'] ?? '');
    $status_feeder     = trim($row['general_status_lm_and_feeder'] ?? '');
    $complete_strand   = trim($row['complete_strand'] ?? '');
    $status_abd        = trim($row['status_abd_feeder'] ?? '');
    $baut              = trim($row['baut'] ?? '');
    $no_baut           = trim($row['no_baut'] ?? '');
    $flagging_area     = trim($row['flagging_area_type'] ?? '');
    $total_hp          = $row['total_hp'];
    $hp_regular        = $row['hp_regular'];
    $hp_small_alley    = $row['hp_small_alley'];

    $is_small_alley       = ($flagging_area === 'NRO B2S Small Alley (Add Splitter)');
    $hp_reference         = $is_small_alley ? $hp_small_alley : $hp_regular;
    $no_baut_not_null     = ($no_baut !== '');
    $baut_or_no_baut_filled = ($baut !== '' || $no_baut_not_null);
    $hp_mismatch          = $baut_or_no_baut_filled
                            && ($total_hp !== null)
                            && ($hp_reference !== null)
                            && ((float)$total_hp !== (float)$hp_reference);

    if ($hp_mismatch) {
        // 1. BAUT HP Revision
        $status = 'BAUT HP Revision';
    } elseif ($status_atp === '01. ATP Approved') {
        // 2. BAUT Complete (ATP Approved only, no_baut not required)
        $status = 'BAUT Complete';
    } elseif ($no_baut !== '') {
        // 3. BAUT Submitted (no_baut filled, not yet ATP Approved)
        $status = 'BAUT Submitted';
    } else {
        $req_met = ($status_feeder   === '01.a. Construction Done (Doc Completed)')
                && ($complete_strand === 'Done')
                && in_array($status_abd, ['4. Doc Complete', '5. No Need Doc Feeder'], true)
                && ($status_be       === 'Teco Done');                

        if ($req_met) {
            // 4. Ready for BAUT
            $status = 'Ready for BAUT';
        } else {
            // 5. Requirements Incomplete
            $status = 'Requirements Incomplete';
        }
    }

    if (!isset($pivot[$status])) $pivot[$status] = [];
    if (!isset($pivot[$status][$year_col])) $pivot[$status][$year_col] = 0;
    $pivot[$status][$year_col]++;

    if (!isset($rowTotals[$status])) $rowTotals[$status] = 0;
    $rowTotals[$status]++;

    if (!isset($colTotals[$year_col])) $colTotals[$year_col] = 0;
    $colTotals[$year_col]++;

    $grandTotal++;
}

$statusOrder = ['BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete', 'BAUT HP Revision'];

echo json_encode([
    'success'     => true,
    'vendor'      => $vendor,
    'columns'     => $columns,
    'pivot'       => $pivot,
    'rowTotals'   => $rowTotals,
    'colTotals'   => $colTotals,
    'grandTotal'  => $grandTotal,
    'statusOrder' => $statusOrder,
]);