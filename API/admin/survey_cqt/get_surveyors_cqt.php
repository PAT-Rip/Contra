<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 300);
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'Admin (CQT)') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../../backend/config.php';

$result = mysqli_query($conn_mysql,
    "SELECT username, vendor FROM contra_surveyor WHERE category = 'CQT' ORDER BY vendor ASC, username ASC"
);

if (!$result) {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn_mysql)]);
    exit;
}

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode(['success' => true, 'data' => $data]);
mysqli_close($conn_mysql);
