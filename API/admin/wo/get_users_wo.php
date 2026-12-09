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

$col_check = mysqli_query($conn_mysql, "SHOW COLUMNS FROM contra_user LIKE 'category_user'");
$has_category = mysqli_num_rows($col_check) > 0;

if (!$has_category) {
    $result = mysqli_query($conn_mysql, "SELECT username, access, vendor, last_login, category_user FROM contra_user ORDER BY username ASC");
} else {
    $result = mysqli_query($conn_mysql,
        "SELECT username, access, vendor, last_login, category_user FROM contra_user WHERE category_user = 'WO' ORDER BY username ASC"
    );
}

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
