<?php
// ──────────────────────────────────────────────────────────────────────────────
//  API Check Cluster — RBL
//  POST /API/baut_rbl/rbl_check_cluster.php
//  Body JSON: { cluster_id, fdt_id, pid }
//
//  Kriteria valid = Ready for BAUT ATAU Requirements Incomplete
//  (status = 05. NY Request ATP, tidak ada 06 di sisi yang relevan)
//  Dihapus: cek baut IS NULL (agar yang Requirements Incomplete juga bisa masuk)
// ──────────────────────────────────────────────────────────────────────────────
ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (RBL)') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Session invalid. Please login again.',
        '_debug'  => [
            'user_id' => $_SESSION['user_id'] ?? 'EMPTY',
            'access'  => $_SESSION['access']  ?? 'EMPTY',
            'vendor'  => $_SESSION['vendor']  ?? 'EMPTY',
        ],
    ]);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

$body       = json_decode(file_get_contents('php://input'), true);
$cluster_id = trim($body['cluster_id'] ?? '');
$fdt_id     = trim($body['fdt_id']     ?? '');
$pid        = trim($body['pid']        ?? '');
$vendor     = $_SESSION['vendor'];

if ($cluster_id === '' || $fdt_id === '' || $pid === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Cluster ID, FDT ID, and PID are required.']);
    exit;
}

// ── Cari row yang cocok dengan cluster+fdt+pid ────────────────────────────────
// PID dicek di pid_lm ATAU pid_feeder karena kita belum tahu branch-nya
$check_stmt = mysqli_prepare($conn_mysql,
    "SELECT contractor_lm, contractor_feeder
     FROM rbl_bast
     WHERE cluster_id = ? AND fdt_id = ? AND (pid_lm = ? OR pid_feeder = ?)
     LIMIT 1"
);
mysqli_stmt_bind_param($check_stmt, 'ssss', $cluster_id, $fdt_id, $pid, $pid);
mysqli_stmt_execute($check_stmt);
$check_row = mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt));
mysqli_stmt_close($check_stmt);

if (!$check_row) {
    echo json_encode(['success' => false, 'message' => 'Data not found.']);
    exit;
}

$vendor_lc      = strtolower(trim($vendor));
$is_lm_vendor   = $vendor_lc === strtolower(trim($check_row['contractor_lm']));
$is_fd_vendor   = $vendor_lc === strtolower(trim($check_row['contractor_feeder']));
$is_same_vendor = $is_lm_vendor && $is_fd_vendor;

// ── Validasi sesuai branch ────────────────────────────────────────────────────
//
//  BRANCH A (same vendor): vendor = contractor_lm = contractor_feeder
//    Syarat: status_be_lm = Teco Done AND
//            (status_be_fd = Teco Done OR status_be_fd = Activity Cancelled)
//    PID   : pid_lm
//
//  BRANCH B (lm only): vendor = contractor_lm, feeder beda/NULL
//    Syarat: status_be_lm = Teco Done
//    PID   : pid_lm
//
//  BRANCH C (fd only): vendor = contractor_feeder, lm beda/NULL
//    Syarat: status_be_fd = Teco Done
//    PID   : pid_feeder

$stat_be        = 'Teco Done';
$stat_cancelled = 'Activity Cancelled';
$stat_atp       = '01. ATP Approved';

if ($is_same_vendor) {
    // Branch A — same vendor lm & fd, cek no_baut NULL di contra_rbl_baut_list_lm
    $stmt = mysqli_prepare($conn_mysql,
        "SELECT b.cluster_id, b.contractor_lm, b.contractor_feeder
         FROM rbl_bast b
         LEFT JOIN contra_rbl_baut_list_lm lm ON lm.cluster_id = b.cluster_id
         WHERE b.cluster_id = ? AND b.fdt_id = ?
           AND b.pid_lm = ?
           AND b.contractor_lm = ?
           AND b.contractor_feeder = ?
           AND b.status_be_lm = ?
           AND (b.status_be_fd = ? OR b.status_be_fd = ?)
           AND (
                b.status_doc_atp_lm != ?
                OR (b.status_be_fd != ? AND b.status_doc_atp_fd != ?)
           )
           AND (lm.no_baut IS NULL OR lm.no_baut = '' OR lm.no_baut = '0')
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'sssssssssss',
        $cluster_id, $fdt_id, $pid,
        $vendor, $vendor,
        $stat_be, $stat_be, $stat_cancelled,
        $stat_atp, $stat_cancelled, $stat_atp
    );

} elseif ($is_lm_vendor) {
    // Branch B — vendor lm only, cek no_baut NULL di contra_rbl_baut_list_lm
    $stmt = mysqli_prepare($conn_mysql,
        "SELECT b.cluster_id, b.contractor_lm, b.contractor_feeder
         FROM rbl_bast b
         LEFT JOIN contra_rbl_baut_list_lm lm ON lm.cluster_id = b.cluster_id
         WHERE b.cluster_id = ? AND b.fdt_id = ?
           AND b.pid_lm = ?
           AND b.contractor_lm = ?
           AND b.status_be_lm = ?
           AND b.status_doc_atp_lm != ?
           AND (lm.no_baut IS NULL OR lm.no_baut = '' OR lm.no_baut = '0')
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'ssssss',
        $cluster_id, $fdt_id, $pid,
        $vendor, $stat_be, $stat_atp
    );

} elseif ($is_fd_vendor) {
    // Branch C — vendor feeder only, cek no_baut NULL di contra_rbl_baut_list_fd
    $stmt = mysqli_prepare($conn_mysql,
        "SELECT b.cluster_id, b.contractor_lm, b.contractor_feeder
         FROM rbl_bast b
         LEFT JOIN contra_rbl_baut_list_fd fd ON fd.cluster_id = b.cluster_id
         WHERE b.cluster_id = ? AND b.fdt_id = ?
           AND b.pid_feeder = ?
           AND b.contractor_feeder = ?
           AND b.status_be_fd = ?
           AND b.status_doc_atp_fd != ?
           AND (fd.no_baut IS NULL OR fd.no_baut = '' OR fd.no_baut = '0')
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'ssssss',
        $cluster_id, $fdt_id, $pid,
        $vendor, $stat_be, $stat_atp
    );

} else {
    echo json_encode(['success' => false, 'message' => 'Vendor tidak cocok dengan contractor.']);
    exit;
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row    = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode([
        'success' => false,
        'message' => 'Data tidak ditemukan atau syarat belum terpenuhi (status BE tidak sesuai).',
        '_debug'  => [
            'cluster_id'     => $cluster_id,
            'fdt_id'         => $fdt_id,
            'pid'            => $pid,
            'vendor'         => $vendor,
            'is_lm_vendor'   => $is_lm_vendor,
            'is_fd_vendor'   => $is_fd_vendor,
            'is_same_vendor' => $is_same_vendor,
        ],
    ]);
    exit;
}

$_SESSION['cluster_id'] = $cluster_id;
$_SESSION['fdt_id']     = $fdt_id;
$_SESSION['pid']        = $pid;

// Tentukan branch untuk label di UI
$branch = $is_same_vendor ? 'both' : ($is_lm_vendor ? 'lm' : 'feeder');

echo json_encode([
    'success'    => true,
    'cluster_id' => $cluster_id,
    'fdt_id'     => $fdt_id,
    'pid'        => $pid,
    'branch'     => $branch,   // 'lm' | 'feeder' | 'both'
]);

mysqli_close($conn_mysql);