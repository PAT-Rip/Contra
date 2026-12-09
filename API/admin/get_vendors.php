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

// is_rbl ditentukan dari parameter request (dikirim oleh halaman user_b2s atau user_rbl)
$category = trim($_GET['category'] ?? $_POST['category'] ?? 'B2S');
$category = in_array($category, ['B2S', 'RBL']) ? $category : 'B2S';
$is_rbl   = ($category === 'RBL');

$vendors = [];

if ($is_rbl) {
    // RBL: get distinct contractor_lm and contractor_feeder from rbl_bast
    $sql = "SELECT DISTINCT contractor_lm AS vendor FROM rbl_bast WHERE contractor_lm IS NOT NULL AND contractor_lm != '' 
            UNION 
            SELECT DISTINCT contractor_feeder AS vendor FROM rbl_bast WHERE contractor_feeder IS NOT NULL AND contractor_feeder != '' 
            ORDER BY vendor ASC";
} else {
    // B2S: get distinct contractor_lm from bast_b2s
    $sql = "SELECT DISTINCT contractor_lm AS vendor FROM bast_b2s WHERE contractor_lm IS NOT NULL AND contractor_lm != '' ORDER BY vendor ASC";
}

$result = mysqli_query($conn_mysql, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        if (!empty($row['vendor'])) {
            $vendors[] = $row['vendor'];
        }
    }
}

echo json_encode(['success' => true, 'vendors' => $vendors, 'is_rbl' => $is_rbl]);
mysqli_close($conn_mysql);
