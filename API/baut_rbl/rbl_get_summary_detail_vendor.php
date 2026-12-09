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

$vendor_esc    = mysqli_real_escape_string($conn_mysql, $vendor);
$year_filter   = isset($_GET['year'])   ? trim($_GET['year'])   : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

// BAUT type constant (untuk BAUT Complete khusus RBL)
define('BAUT_TYPE_ATP_ONSITE', 'ATP Onsite');

// ── Tentukan type: lm (Lastmile) atau fd (Feeder) ────────────────────────────
$type = strtolower(trim($_GET['type'] ?? 'lm'));
if (!in_array($type, ['lm', 'fd'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid type parameter. Use lm or fd.']);
    exit;
}

$baut_table = ($type === 'fd') ? 'contra_rbl_baut_list_fd' : 'contra_rbl_baut_list_lm';

// ── Kondisi branch berdasarkan relasi vendor ke contractor ────────────────────
// Branch A + B → Lastmile : contractor_lm = vendor
// Branch C     → Feeder   : contractor_feeder = vendor AND contractor_lm != vendor
if ($type === 'fd') {
    $branch_where = "a.contractor_feeder = '$vendor_esc'
                     AND COALESCE(a.contractor_lm, '') != '$vendor_esc'";
} else {
    $branch_where = "a.contractor_lm = '$vendor_esc'";
}

// ── Filter WHERE ─────────────────────────────────────────────────────────────
// Filter status TIDAK diterapkan di SQL. Status dihitung di PHP mengikuti
// logika API/admin/get_summary_rbl.php, lalu difilter setelahnya — supaya
// hanya ada satu sumber kebenaran untuk status.
$conditions = [$branch_where];

if ($year_filter !== '') {
    $year_esc     = mysqli_real_escape_string($conn_mysql, $year_filter);
    $conditions[] = "a.year_full = '$year_esc'";
}

// ── Query utama ──────────────────────────────────────────────────────────────
// Kolom LM dan FD diambil sekaligus karena status mengikuti summary_rbl.php
// (saat vendor LM == Feeder, kedua strand & kedua BE ikut dicek).
// Kolom b.* tetap dipakai untuk tampilan (no_baut/total_hp/revisi tipe terkait).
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

if ($type === 'fd') {
    $sql = "SELECT
                a.cluster_id,
                a.cluster_name,
                a.pid_feeder,
                a.fdt_id,
                a.city,
                a.region,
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
                a.remarks_abd_feeder,
                a.baut_lm,
                a.baut_fd,
                a.hp_final,
                b.no_baut,
                b.total_hp,
                b.total_core_used,
                b.revision_date,
                b.created AS baut_created,
                lm_baut.no_baut  AS no_baut_lm,
                lm_baut.total_hp AS total_hp_lm,
                fd_baut.no_baut  AS no_baut_fd,
                fd_baut.total_hp AS total_hp_fd,
                (SELECT COUNT(*) FROM {$baut_table} cb WHERE cb.cluster_id = a.cluster_id) - 1 AS total_revision,
                (SELECT GROUP_CONCAT(DISTINCT cb2.revision_date ORDER BY cb2.revision_date DESC SEPARATOR '|')
                 FROM {$baut_table} cb2
                 WHERE cb2.cluster_id = a.cluster_id AND cb2.revision_date IS NOT NULL) AS revision_dates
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
} else {
    $sql = "SELECT
                a.cluster_id,
                a.cluster_name,
                a.pid_lm,
                a.fdt_id,
                a.city,
                a.region,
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
                a.remarks_abd_feeder,
                a.baut_lm,
                a.baut_fd,
                a.hp_final,
                b.no_baut,
                b.total_hp,
                b.revision_date,
                b.created AS baut_created,
                lm_baut.no_baut  AS no_baut_lm,
                lm_baut.total_hp AS total_hp_lm,
                fd_baut.no_baut  AS no_baut_fd,
                fd_baut.total_hp AS total_hp_fd,
                (SELECT COUNT(*) FROM {$baut_table} cb WHERE cb.cluster_id = a.cluster_id) - 1 AS total_revision,
                (SELECT GROUP_CONCAT(DISTINCT cb2.revision_date ORDER BY cb2.revision_date DESC SEPARATOR '|')
                 FROM {$baut_table} cb2
                 WHERE cb2.cluster_id = a.cluster_id AND cb2.revision_date IS NOT NULL) AS revision_dates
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
}

$result = mysqli_query($conn_mysql, $sql);

if (!$result) {
    error_log("Query Error [{$type}]: " . mysqli_error($conn_mysql));
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

// ── Distinct years untuk dropdown filter ─────────────────────────────────────
$sql_years = "SELECT DISTINCT a.year_full
              FROM rbl_bast a
              WHERE a.year_full IS NOT NULL AND a.year_full != ''
                AND $branch_where
              ORDER BY a.year_full DESC";
$years_result    = mysqli_query($conn_mysql, $sql_years);
$available_years = [];
if ($years_result) {
    while ($yrow = mysqli_fetch_assoc($years_result)) {
        $available_years[] = $yrow['year_full'];
    }
}

// ── Process rows & tentukan status (mengikuti summary_rbl.php) ───────────────
$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $revision_date  = $row['revision_date'];
    $total_revision = (int)($row['total_revision'] ?? 0);
    $revision_dates = $row['revision_dates'] ?? '';

    // Kolom LM & FD sekaligus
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
            // Vendor LM juga menjadi Feeder → cek LM & FD sekaligus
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

    // Filter status dilakukan setelah status final dihitung (seperti summary_rbl.php)
    if ($status_filter !== '' && $status !== $status_filter) {
        continue;
    }

    // Samakan kolom tampilan No. BAUT / Total HP dengan sumber status
    // (revisi terakhir yang no_baut-nya terisi) agar tidak beda dengan status.
    $row['no_baut']  = ($type === 'fd') ? ($row['no_baut_fd'] ?? '') : ($row['no_baut_lm'] ?? '');
    $row['total_hp'] = ($type === 'fd') ? $row['total_hp_fd'] : $row['total_hp_lm'];

    $row['status']         = $status;
    $row['baut_type']      = ($type === 'fd') ? 'Feeder' : 'Lastmile';
    $row['revision_date']  = $revision_date;
    $row['total_revision'] = $total_revision;
    $row['revision_dates'] = $revision_dates;
    $data[] = $row;
}

echo json_encode([
    'success'        => true,
    'vendor'         => $vendor,
    'type'           => $type,
    'availableYears' => $available_years,
    'selectedYear'   => $year_filter,
    'selectedStatus' => $status_filter,
    'data'           => array_values($data),
    'total'          => count($data),
]);