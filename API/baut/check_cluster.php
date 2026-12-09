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

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (B2S)') {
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

// ── Query menggunakan cluster_id bukan id
$stmt = mysqli_prepare($conn_mysql,
    "SELECT cluster_id, contractor_lm FROM bast_b2s
     WHERE cluster_id = ? AND fdt_id = ? AND pid = ? AND contractor_lm = ?
       AND status_be IN ('Teco Done')
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'ssss', $cluster_id, $fdt_id, $pid, $vendor);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row    = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode([
        'success' => false,
        'message' => 'Data not found.',
        '_debug'  => [
            'cluster_id' => $cluster_id,
            'fdt_id'     => $fdt_id,
            'pid'        => $pid,
            'vendor'     => $vendor,
        ],
    ]);
    exit;
}

$_SESSION['cluster_id'] = $cluster_id;
$_SESSION['fdt_id']     = $fdt_id;
$_SESSION['pid']        = $pid;

echo json_encode([
    'success'    => true,
    'cluster_id' => $cluster_id,
    'fdt_id'     => $fdt_id,
    'pid'        => $pid,
]);

mysqli_close($conn_mysql);