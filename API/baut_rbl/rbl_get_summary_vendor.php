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

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'], 'BAUT (RBL)')) {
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

// BAUT type constant (untuk BAUT Complete khusus RBL)
define('BAUT_TYPE_ATP_ONSITE', 'ATP Onsite');

// ── Tentukan type: lm (Lastmile) atau fd (Feeder) ────────────────────────────
$type = strtolower(trim($_GET['type'] ?? 'lm'));
if (!in_array($type, ['lm', 'fd'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid type parameter. Use lm or fd.']);
    exit;
}

// ── Kondisi branch sesuai type ───────────────────────────────────────────────
// Branch A & B (Lastmile) : contractor_lm = vendor
// Branch C   (Feeder)     : contractor_feeder = vendor AND contractor_lm != vendor
if ($type === 'fd') {
    // Branch C: vendor adalah feeder, bukan LM
    $branch_condition = "AND a.contractor_feeder = '$vendor_esc'
                         AND COALESCE(a.contractor_lm, '') != '$vendor_esc'";
} else {
    // Branch A + B: vendor adalah LM (boleh juga sekaligus feeder)
    $branch_condition = "AND a.contractor_lm = '$vendor_esc'";
}

// ── Distinct year_full sebagai kolom pivot ────────────────────────────────────
$sql_years = "SELECT DISTINCT a.year_full
              FROM rbl_bast a
              WHERE a.year_full IS NOT NULL AND a.year_full != ''
                $branch_condition
              ORDER BY a.year_full ASC";

$years_result = mysqli_query($conn_mysql, $sql_years);
$columns = [];
if ($years_result) {
    while ($yrow = mysqli_fetch_assoc($years_result)) {
        $columns[] = $yrow['year_full'];
    }
}

// ── Query utama ───────────────────────────────────────────────────────────────
// Ambil kolom LM DAN FD sekaligus, karena status (khususnya Ready for BAUT)
// sekarang mengikuti logika summary_rbl.php yang ikut mengecek kedua strand
// saat vendor LM == vendor Feeder.
// no_baut diambil dari revisi terakhir yang benar-benar terisi (no_baut != '').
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

$branch_where_sql = ($type === 'fd')
    ? "a.contractor_feeder = '$vendor_esc' AND COALESCE(a.contractor_lm, '') != '$vendor_esc'"
    : "a.contractor_lm = '$vendor_esc'";

$sql = "SELECT
            a.cluster_id,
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
            a.baut_lm,
            a.baut_fd,
            a.hp_final,
            lm_baut.no_baut  AS no_baut_lm,
            lm_baut.total_hp AS total_hp_lm,
            fd_baut.no_baut  AS no_baut_fd,
            fd_baut.total_hp AS total_hp_fd
        FROM rbl_bast a
        LEFT JOIN {$lm_baut_sub} lm_baut ON lm_baut.cluster_id = a.cluster_id
        LEFT JOIN {$fd_baut_sub} fd_baut ON fd_baut.cluster_id = a.cluster_id
        WHERE {$branch_where_sql}";

$result = mysqli_query($conn_mysql, $sql);

if (!$result) {
    error_log("Query Error [{$type}]: " . mysqli_error($conn_mysql));
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

// ── Hitung pivot ──────────────────────────────────────────────────────────────
$pivot      = [];
$rowTotals  = [];
$colTotals  = [];
$grandTotal = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $year_col = trim($row['year_full'] ?? '') ?: 'Unknown';

    // ── Ambil kolom LM & FD sekaligus ─────────────────────────────────────────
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

    // ── Tentukan status (mengikuti logika API/admin/get_summary_rbl.php) ──────
    if ($type === 'lm') {
        if ($same_vendor) {
            // Vendor LM juga menjadi Feeder.
            // Pengecualian: BE Feeder = Activity Cancelled & BE LM = Teco Done
            // → hanya LM yang dihitung (sama dengan rbl_get_baut_data.php).
            $fd_cancelled = in_array(strtolower($be_fd), ['activity cancelled', 'activity canceled'], true);
            $lm_only      = ($be_lm === 'Teco Done' && $fd_cancelled);

            if ($lm_only) {
                $hp_mismatch = $has_no_baut_lm
                    && $total_hp_lm !== null && $hp_final !== null
                    && (float)$total_hp_lm !== (float)$hp_final;
                $baut_complete = ($atp_lm === '01. ATP Approved')
                    || ($baut_type_lm === BAUT_TYPE_ATP_ONSITE);
                $baut_submitted = $has_no_baut_lm;
                $req_met = $gen_ok
                    && ($strand_lm === 'Done')
                    && $abd_ok
                    && !$has_no_baut_lm;
                $ready = ($be_lm === 'Teco Done' && $req_met);
            } else {
                // Cek LM & FD sekaligus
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
            }
        } else {
            $hp_mismatch = $has_no_baut_lm
                && $total_hp_lm !== null && $hp_final !== null
                && (float)$total_hp_lm !== (float)$hp_final;
            $baut_complete = ($atp_lm === '01. ATP Approved')
                || ($baut_type_lm === BAUT_TYPE_ATP_ONSITE);
            $baut_submitted = $has_no_baut_lm;
            $req_met = $gen_ok
                && ($strand_lm === 'Done')
                && $abd_ok
                && !$has_no_baut_lm;
            $ready = ($be_lm === 'Teco Done' && $req_met);
        }
    } else {
        $hp_mismatch = $has_no_baut_fd
            && $total_hp_fd !== null && $hp_final !== null
            && (float)$total_hp_fd !== (float)$hp_final;
        $baut_complete = ($atp_fd === '01. ATP Approved')
            || ($baut_type_fd === BAUT_TYPE_ATP_ONSITE);
        $baut_submitted = $has_no_baut_fd;
        $req_met = $gen_ok
            && ($strand_fd === 'Done')
            && $abd_ok
            && !$has_no_baut_fd;
        $ready = ($be_fd === 'Teco Done' && $req_met);
    }

    if ($hp_mismatch) {
        $status = 'BAUT HP Revision';
    } elseif ($baut_complete) {
        $status = 'BAUT Complete';
    } elseif ($baut_submitted) {
        $status = 'BAUT Submitted';
    } elseif ($ready) {
        $status = 'Ready for BAUT';
    } else {
        $status = 'Requirements Incomplete';
    }

    if (!isset($pivot[$status]))            $pivot[$status]            = [];
    if (!isset($pivot[$status][$year_col])) $pivot[$status][$year_col] = 0;
    $pivot[$status][$year_col]++;

    if (!isset($rowTotals[$status]))   $rowTotals[$status]   = 0;
    $rowTotals[$status]++;

    if (!isset($colTotals[$year_col])) $colTotals[$year_col] = 0;
    $colTotals[$year_col]++;

    $grandTotal++;
}

$statusOrder = ['BAUT HP Revision', 'BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete'];

echo json_encode([
    'success'     => true,
    'vendor'      => $vendor,
    'type'        => $type,
    'columns'     => $columns,
    'pivot'       => $pivot,
    'rowTotals'   => $rowTotals,
    'colTotals'   => $colTotals,
    'grandTotal'  => $grandTotal,
    'statusOrder' => $statusOrder,
]);