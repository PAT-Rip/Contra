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

$vendor_esc    = mysqli_real_escape_string($conn_mysql, $vendor);
$year_filter   = isset($_GET['year'])   ? trim($_GET['year'])   : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

// ── Kondisi SQL untuk setiap status ──────────────────────────────────────────

// BAUT HP Revision:
//   - no_baut di contra_baut_list TIDAK NULL
//   - DAN total_hp ≠ hp_reference:
//       jika flagging_area_type = 'NRO B2S Small Alley (Add Splitter)' → bandingkan dengan hp_small_alley
//       selain itu → bandingkan dengan hp_regular
$HP_REVISION_SQL = "(
    (a.baut IS NOT NULL AND a.baut != '' OR b.no_baut IS NOT NULL AND b.no_baut != '')
    AND b.total_hp IS NOT NULL
    AND (
        (
            a.flagging_area_type = 'NRO B2S Small Alley (Add Splitter)'
            AND a.hp_small_alley IS NOT NULL
            AND b.total_hp != a.hp_small_alley
        )
        OR
        (
            a.flagging_area_type != 'NRO B2S Small Alley (Add Splitter)'
            AND b.total_hp != a.hp_regular
        )
    )
)";

// BAUT Complete: ATP Approved SAJA (no_baut tidak lagi menjadi syarat), DAN tidak HP Revision
$BAUT_COMPLETE_SQL = "(
    a.status_atp_approval = '01. ATP Approved'
    AND NOT (
        b.no_baut IS NOT NULL AND b.no_baut != ''
        AND b.total_hp IS NOT NULL
        AND (
            (
                a.flagging_area_type = 'NRO B2S Small Alley (Add Splitter)'
                AND a.hp_small_alley IS NOT NULL
                AND b.total_hp != a.hp_small_alley
            )
            OR
            (
                a.flagging_area_type != 'NRO B2S Small Alley (Add Splitter)'
                AND b.total_hp != a.hp_regular
            )
        )
    )
)";

// BAUT Submitted: no_baut di contra_baut_list tidak NULL/kosong,
//   BELUM ATP Approved, dan BUKAN HP Revision
$BAUT_SUBMITTED_SQL = "(
    (b.no_baut IS NOT NULL AND b.no_baut != '')
    AND a.status_atp_approval != '01. ATP Approved'
    AND NOT (
        b.no_baut IS NOT NULL AND b.no_baut != ''
        AND b.total_hp IS NOT NULL
        AND (
            (
                a.flagging_area_type = 'NRO B2S Small Alley (Add Splitter)'
                AND a.hp_small_alley IS NOT NULL
                AND b.total_hp != a.hp_small_alley
            )
            OR
            (
                a.flagging_area_type != 'NRO B2S Small Alley (Add Splitter)'
                AND b.total_hp != a.hp_regular
            )
        )
    )
)";

// Ready for BAUT: semua syarat terpenuhi, bukan BAUT Complete, bukan BAUT Submitted, bukan HP Revision
$READY_SQL = "(
    a.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'
    AND a.complete_strand = 'Done'
    AND a.status_abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')
    AND a.status_be = 'Teco Done'
    AND (a.baut IS NULL OR a.baut = '')
    AND (b.no_baut IS NULL OR b.no_baut = '')
    AND a.status_atp_approval != '01. ATP Approved'
    AND NOT (
        b.no_baut IS NOT NULL AND b.no_baut != ''
        AND b.total_hp IS NOT NULL
        AND (
            (
                a.flagging_area_type = 'NRO B2S Small Alley (Add Splitter)'
                AND a.hp_small_alley IS NOT NULL
                AND b.total_hp != a.hp_small_alley
            )
            OR
            (
                a.flagging_area_type != 'NRO B2S Small Alley (Add Splitter)'
                AND b.total_hp != a.hp_regular
            )
        )
    )
)";

// Requirements Incomplete: semua sisanya
$INCOMPLETE_SQL = "(
    (b.no_baut IS NULL OR b.no_baut = '')
    AND a.status_atp_approval != '01. ATP Approved'
    AND NOT (
        a.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'
        AND a.complete_strand = 'Done'
        AND a.status_abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')
        AND a.status_be = 'Teco Done'
        AND (a.baut IS NULL OR a.baut = '')
    )
    AND NOT (
        b.no_baut IS NOT NULL AND b.no_baut != ''
        AND b.total_hp IS NOT NULL
        AND (
            (
                a.flagging_area_type = 'NRO B2S Small Alley (Add Splitter)'
                AND a.hp_small_alley IS NOT NULL
                AND b.total_hp != a.hp_small_alley
            )
            OR
            (
                a.flagging_area_type != 'NRO B2S Small Alley (Add Splitter)'
                AND b.total_hp != a.hp_regular
            )
        )
    )
)";

// ── Build WHERE ───────────────────────────────────────────────────────────────
$conditions = ["a.contractor_lm = '$vendor_esc'"];

if ($year_filter !== '') {
    $year_esc      = mysqli_real_escape_string($conn_mysql, $year_filter);
    $conditions[]  = "a.year_full = '$year_esc'";
}

if ($status_filter === 'BAUT HP Revision') {
    $conditions[] = $HP_REVISION_SQL;
} elseif ($status_filter === 'BAUT Complete') {
    $conditions[] = $BAUT_COMPLETE_SQL;
} elseif ($status_filter === 'BAUT Submitted') {
    $conditions[] = $BAUT_SUBMITTED_SQL;
} elseif ($status_filter === 'Ready for BAUT') {
    $conditions[] = $READY_SQL;
} elseif ($status_filter === 'Requirements Incomplete') {
    $conditions[] = $INCOMPLETE_SQL;
}

$sql = "SELECT
            a.cluster_id,
            a.cluster_name,
            a.pid,
            a.fdt_id,
            a.city,
            a.year_full,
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
            b.total_hp,
            b.revision_date,
            (SELECT COUNT(*) FROM contra_baut_list cb WHERE cb.cluster_id = a.cluster_id) - 1 AS total_revision,
            (SELECT GROUP_CONCAT(DISTINCT cb2.revision_date ORDER BY cb2.revision_date DESC SEPARATOR '|')
             FROM contra_baut_list cb2
             WHERE cb2.cluster_id = a.cluster_id AND cb2.revision_date IS NOT NULL) AS revision_dates
        FROM bast_b2s a
        LEFT JOIN contra_baut_list b ON b.cluster_id = a.cluster_id
            AND b.revision_date <=> (
                SELECT MAX(cb.revision_date)
                FROM contra_baut_list cb
                WHERE cb.cluster_id = a.cluster_id
            )
        WHERE " . implode(' AND ', $conditions) . "
        ORDER BY a.year_full DESC, a.cluster_id ASC";

$result = mysqli_query($conn_mysql, $sql);

if (!$result) {
    error_log("Query Error: " . mysqli_error($conn_mysql));
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

// Distinct years untuk filter dropdown
$sql_years = "SELECT DISTINCT year_full FROM bast_b2s
              WHERE year_full IS NOT NULL AND year_full != ''
                AND contractor_lm = '$vendor_esc'
              ORDER BY year_full DESC";
$years_result  = mysqli_query($conn_mysql, $sql_years);
$available_years = [];
if ($years_result) {
    while ($yrow = mysqli_fetch_assoc($years_result)) {
        $available_years[] = $yrow['year_full'];
    }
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
    $revision_date   = $row['revision_date'];
    $total_revision  = (int)($row['total_revision'] ?? 0);
    $revision_dates  = $row['revision_dates'] ?? '';

    $is_small_alley       = ($flagging_area === 'NRO B2S Small Alley (Add Splitter)');
    $hp_reference         = $is_small_alley ? $hp_small_alley : $hp_regular;
    $no_baut_not_null     = ($no_baut !== '');
    $baut_or_no_baut_filled = ($baut !== '' || $no_baut_not_null);
    $hp_mismatch          = $baut_or_no_baut_filled
                            && ($total_hp !== null)
                            && ($hp_reference !== null)
                            && ((float)$total_hp !== (float)$hp_reference);

    if ($hp_mismatch) {
        $status = 'BAUT HP Revision';
    } elseif ($status_atp === '01. ATP Approved') {
        $status = 'BAUT Complete';
    } elseif ($no_baut !== '') {
        $status = 'BAUT Submitted';
    } else {
        $req_met = ($status_feeder   === '01.a. Construction Done (Doc Completed)')
                && ($complete_strand === 'Done')
                && in_array($status_abd, ['4. Doc Complete', '5. No Need Doc Feeder'], true)
                && ($status_be       === 'Teco Done')                                
                && ($status_atp      !== '01. ATP Approved');

        $status = $req_met ? 'Ready for BAUT' : 'Requirements Incomplete';
    }

    $row['status']         = $status;
    $row['hp_reference']   = $hp_reference;
    $row['revision_date']  = $revision_date;
    $row['total_revision'] = $total_revision;
    $row['revision_dates'] = $revision_dates;
    $data[] = $row;
}

echo json_encode([
    'success'        => true,
    'vendor'         => $vendor,
    'availableYears' => $available_years,
    'selectedYear'   => $year_filter,
    'selectedStatus' => $status_filter,
    'data'           => array_values($data),
    'total'          => count($data),
]);