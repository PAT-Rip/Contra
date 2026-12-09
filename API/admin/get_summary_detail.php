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

$year_filter        = isset($_GET['year'])        ? trim($_GET['year'])        : '';
$status_filter      = isset($_GET['status'])      ? trim($_GET['status'])      : '';
$status_sap_be_filter = isset($_GET['status_sap_be']) ? trim($_GET['status_sap_be']) : '';
$vendor_filters     = isset($_GET['vendor']) && is_array($_GET['vendor'])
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

// --- SQL conditions (mirroring PHP logic below) ---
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

// --- Build WHERE conditions ---
$conditions = [];

if ($year_filter !== '') {
    $year_esc = mysqli_real_escape_string($conn_mysql, $year_filter);
    $conditions[] = "a.year_full = '$year_esc'";
}

if (!empty($vendor_filters)) {
    $escaped = array_map(fn($v) => "'" . mysqli_real_escape_string($conn_mysql, $v) . "'", $vendor_filters);
    $conditions[] = "a.contractor_lm IN (" . implode(',', $escaped) . ")";
}

if ($status_filter === 'BAUT Complete') {
    $conditions[] = $BAUT_COMPLETE_SQL;
} elseif ($status_filter === 'BAUT Submitted') {
    $conditions[] = $BAUT_SUBMITTED_SQL;
} elseif ($status_filter === 'Ready for BAUT') {
    $conditions[] = $READY_SQL;
} elseif ($status_filter === 'Requirements Incomplete') {
    $conditions[] = $INCOMPLETE_SQL;
} elseif ($status_filter === 'BAUT HP Revision') {
    $conditions[] = $HP_REVISION_SQL;
}

if ($status_sap_be_filter !== '') {
    if ($status_sap_be_filter === 'Teco Done') {
        $conditions[] = "a.status_be = 'Teco Done'";
    } elseif ($status_sap_be_filter === 'Not Yet Eligible') {
        $conditions[] = "a.status_be IS NULL OR a.status_be NOT IN ('Teco Done')";
    }
}

$sql = "SELECT 
            a.cluster_id,
            a.cluster_name,
            a.pid,
            a.fdt_id,
            a.city,
            a.contractor_lm,
            a.status_be,
            a.status_atp_approval,
            a.general_status_lm_and_feeder,
            a.complete_strand,
            a.status_abd_feeder,
            a.baut,
            a.flagging_area_type,
            a.hp_regular,
            a.hp_small_alley,
            b.no_baut,
            b.total_hp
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

$result = mysqli_query($conn_mysql, $sql);

if (!$result) {
    error_log("Query Error: " . mysqli_error($conn_mysql));
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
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

    $row['status'] = $status;
    $data[] = $row;
}

echo json_encode([
    'success'          => true,
    'availableYears'   => $available_years,
    'selectedYear'     => $year_filter,
    'availableVendors' => $available_vendors,
    'selectedVendors'  => array_values($vendor_filters),
    'selectedStatus'   => $status_filter,
    'data'             => array_values($data),
    'total'            => count($data)
]);