<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 300);
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../../backend/access_helper.php';

$access = normalize_access_label($_SESSION['access'] ?? '');
if (empty($_SESSION['user_id']) || !in_array($access, ['admin(WO)', 'Super Admin'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../../backend/config.php';

$body     = json_decode(file_get_contents('php://input'), true);
$username = trim($body['username'] ?? '');

if (!$username) {
    echo json_encode(['success' => false, 'message' => 'Username wajib diisi.']);
    exit;
}

if ($access !== 'Super Admin') {
    $lookup = mysqli_prepare($conn_mysql, "SELECT access FROM contra_user WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($lookup, 's', $username);
    mysqli_stmt_execute($lookup);
    $lookup_res = mysqli_stmt_get_result($lookup);
    $target = mysqli_fetch_assoc($lookup_res);
    mysqli_stmt_close($lookup);
    if ($target && normalize_access_label($target['access'] ?? '') === 'Super Admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Hanya Super Admin yang dapat menghapus user Super Admin.']);
        mysqli_close($conn_mysql);
        exit;
    }
}

$stmt = mysqli_prepare($conn_mysql, "DELETE FROM contra_user WHERE username = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);
echo json_encode(['success' => true, 'message' => 'User berhasil dihapus.']);
mysqli_close($conn_mysql);
