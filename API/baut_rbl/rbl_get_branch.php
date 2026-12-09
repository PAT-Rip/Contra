<?php
// ──────────────────────────────────────────────────────────────────────────────
//  API Get Branch — RBL
//  POST /API/baut_rbl/rbl_get_branch.php
//  Body JSON: { cluster_id, fdt_id, pid }
//
//  Tujuan: hanya mendeteksi branch (lm / feeder / both) untuk badge UI.
//  Tidak memvalidasi status BE / ATP / baut — cukup cocokkan vendor dengan
//  contractor_lm / contractor_feeder berdasarkan PID yang dikirim.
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
    echo json_encode(['success' => false, 'message' => 'Session invalid.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

$body       = json_decode(file_get_contents('php://input'), true);
$cluster_id = trim($body['cluster_id'] ?? '');
$fdt_id     = trim($body['fdt_id']     ?? '');
$pid        = trim($body['pid']        ?? '');
$vendor     = $_SESSION['vendor'];

if ($cluster_id === '' || $fdt_id === '' || $pid === '') {
    echo json_encode(['success' => false, 'message' => 'Cluster ID, FDT ID, and PID are required.']);
    exit;
}

// ── Cari row: PID bisa di pid_lm ATAU pid_feeder ─────────────────────────────
// Tidak ada filter status — cukup temukan row dan cocokkan vendor
$stmt = mysqli_prepare($conn_mysql,
    "SELECT contractor_lm, contractor_feeder
     FROM rbl_bast
     WHERE cluster_id = ? AND fdt_id = ? AND (pid_lm = ? OR pid_feeder = ?)
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'ssss', $cluster_id, $fdt_id, $pid, $pid);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Data not found.']);
    exit;
}

$vendor_lc    = strtolower(trim($vendor));
$is_lm_vendor = $vendor_lc === strtolower(trim($row['contractor_lm']   ?? ''));
$is_fd_vendor = $vendor_lc === strtolower(trim($row['contractor_feeder'] ?? ''));

if ($is_lm_vendor && $is_fd_vendor) {
    $branch = 'both';      // vendor pegang LM + Feeder → badge "Lastmile"
} elseif ($is_lm_vendor) {
    $branch = 'lm';        // badge "Lastmile"
} elseif ($is_fd_vendor) {
    $branch = 'feeder';    // badge "Feeder"
} else {
    echo json_encode(['success' => false, 'message' => 'Vendor tidak cocok dengan contractor.']);
    exit;
}

echo json_encode([
    'success' => true,
    'branch'  => $branch,   // 'lm' | 'feeder' | 'both'
]);

mysqli_close($conn_mysql);