<?php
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

$body = json_decode(file_get_contents('php://input'), true);
$cluster_id = trim($body['cluster_id'] ?? '');
$vendor = trim($_SESSION['vendor'] ?? '');

if ($cluster_id === '') {
    echo json_encode(['success' => false, 'message' => 'Cluster ID required.']);
    exit;
}

if ($vendor === '') {
    echo json_encode(['success' => false, 'message' => 'Vendor not found in session.']);
    exit;
}

$vendor_lc = strtolower($vendor);

$stmt = mysqli_prepare($conn_mysql,
    "SELECT contractor_lm, contractor_feeder
     FROM rbl_bast
     WHERE cluster_id = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 's', $cluster_id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Cluster not found.']);
    exit;
}

$is_lm_vendor = $vendor_lc === strtolower(trim($row['contractor_lm'] ?? ''));
$is_fd_vendor = $vendor_lc === strtolower(trim($row['contractor_feeder'] ?? ''));

if ($is_lm_vendor && $is_fd_vendor) {
    $branch = 'lm';
} elseif ($is_lm_vendor) {
    $branch = 'lm';
} elseif ($is_fd_vendor) {
    $branch = 'feeder';
} else {
    echo json_encode(['success' => false, 'message' => 'Vendor tidak cocok dengan contractor.']);
    exit;
}

echo json_encode([
    'success' => true,
    'branch'  => $branch,
]);

mysqli_close($conn_mysql);
