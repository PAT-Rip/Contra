<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 300);
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

// category ditentukan dari parameter request (dikirim oleh halaman user_b2s atau user_rbl)
$category = trim($_GET['category'] ?? $_POST['category'] ?? 'B2S');
$category = in_array($category, ['B2S', 'RBL', 'Survey', 'Closure']) ? $category : 'B2S';

$col_check = mysqli_query($conn_mysql, "SHOW COLUMNS FROM contra_user LIKE 'category_user'");
$has_category = mysqli_num_rows($col_check) > 0;

if (!$has_category) {
    $result = mysqli_query($conn_mysql, "SELECT username, access, vendor, last_login FROM contra_user ORDER BY username ASC");
} else {
    // Tampilkan user dengan category sesuai menu (B2S/RBL/Survey/Closure) + semua user dengan category 'Admin' (Super Admin / Admin / Admin(Closure))
    $stmt = mysqli_prepare(
        $conn_mysql,
        "SELECT username, access, vendor, last_login, category_user FROM contra_user WHERE category_user = ? OR category_user = 'Admin' ORDER BY category_user ASC, username ASC"
    );
    mysqli_stmt_bind_param($stmt, 's', $category);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}

if (!$result) {
    echo json_encode(['success' => false, 'message' => mysqli_error($conn_mysql)]);
    exit;
}

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}
if (isset($stmt)) mysqli_stmt_close($stmt);

echo json_encode(['success' => true, 'data' => $data]);
mysqli_close($conn_mysql);
