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

require_once __DIR__ . '/../../backend/access_helper.php';
$caller_access = normalize_access_label($_SESSION['access'] ?? '');
if (empty($_SESSION['user_id']) || !in_array($caller_access, ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

$body     = json_decode(file_get_contents('php://input'), true);
$username = trim($body['username'] ?? '');
$category = trim($body['category'] ?? '');

if (!$username) {
    echo json_encode(['success' => false, 'message' => 'Username wajib diisi.']);
    exit;
}

$allowedCategories = ['B2S', 'RBL', 'Survey', 'Closure'];
if (!in_array($category, $allowedCategories, true)) {
    echo json_encode(['success' => false, 'message' => 'Category tidak valid.']);
    exit;
}

// User dengan category_user = 'Admin' (Super Admin / Admin / Admin(Closure))
// tampil di semua menu, jadi boleh dihapus dari menu mana pun.
$lookup = mysqli_prepare($conn_mysql, "SELECT access, category_user FROM contra_user WHERE username = ? LIMIT 1");
mysqli_stmt_bind_param($lookup, 's', $username);
mysqli_stmt_execute($lookup);
$lookup_res = mysqli_stmt_get_result($lookup);
$target = mysqli_fetch_assoc($lookup_res);
mysqli_stmt_close($lookup);

if ($target) {
    $target_access = normalize_access_label($target['access'] ?? '');
    if ($target_access === 'Super Admin' && $caller_access !== 'Super Admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Hanya Super Admin yang dapat menghapus user Super Admin.']);
        mysqli_close($conn_mysql);
        exit;
    }
    $target_category = $target['category_user'] ?? '';
    $delete_category = ($target_category === 'Admin') ? 'Admin' : $category;
    $stmt = mysqli_prepare($conn_mysql, "DELETE FROM contra_user WHERE username = ? AND category_user = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'ss', $username, $delete_category);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
} else {
    $affected = 0;
}

if ($affected > 0) {
    echo json_encode(['success' => true, 'message' => 'User berhasil dihapus.']);
} else {
    echo json_encode(['success' => false, 'message' => 'User tidak ditemukan pada kategori ini.']);
}
mysqli_close($conn_mysql);