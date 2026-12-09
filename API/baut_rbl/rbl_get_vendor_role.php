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

$vendor = trim($_SESSION['vendor'] ?? '');

if ($vendor === '') {
    echo json_encode(['success' => false, 'message' => 'Vendor not found in session.']);
    exit;
}

$vendor_lc = strtolower($vendor);

$stmt = mysqli_prepare($conn_mysql,
    "SELECT 
        SUM(CASE WHEN LOWER(contractor_lm) = ? THEN 1 ELSE 0 END) as is_lm,
        SUM(CASE WHEN LOWER(contractor_feeder) = ? THEN 1 ELSE 0 END) as is_feeder
     FROM rbl_bast
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'ss', $vendor_lc, $vendor_lc);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$is_lm_vendor = ($row['is_lm'] ?? 0) > 0;
$is_fd_vendor = ($row['is_feeder'] ?? 0) > 0;

if ($is_lm_vendor && $is_fd_vendor) {
    $branch = 'both';
} elseif ($is_lm_vendor) {
    $branch = 'lm';
} elseif ($is_fd_vendor) {
    $branch = 'feeder';
} else {
    echo json_encode(['success' => false, 'message' => 'Vendor not found in any contractor role.']);
    exit;
}

echo json_encode([
    'success' => true,
    'branch'  => $branch,
]);

mysqli_close($conn_mysql);
