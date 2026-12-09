<?php
/**
 * API/admin/survey/mark_closure_notifications_read.php  (POST JSON)
 * Khusus Vendor (Closure). Input: { keys: ["<event_key>", ...] }
 * Badge berkurang, item tetap ada di daftar (histori).
 */
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');
function out($code, $arr) { http_response_code($code); echo json_encode($arr); exit; }
set_exception_handler(function ($e) { out(500, ['success' => false, 'message' => $e->getMessage()]); });
set_error_handler(function ($no, $str, $file, $line) { out(500, ['success' => false, 'message' => "$str in $file line $line"]); });

session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['access'] ?? '') !== 'Vendor (Closure)') out(403, ['success' => false, 'message' => 'Forbidden']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['success' => false, 'message' => 'Method not allowed']);

require_once '../../../backend/config.php';

$in     = json_decode(file_get_contents('php://input'), true) ?: [];
$userId = (string)$_SESSION['user_id'];
$keys   = array_values(array_unique(array_filter(
    array_map('strval', (array)($in['keys'] ?? [])),
    fn($k) => preg_match('/^[0-9a-f]{32}$/', $k)
)));
if (!count($keys)) out(400, ['success' => false, 'message' => 'keys kosong / tidak valid.']);

$now = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
$st  = mysqli_prepare($conn_mysql, "INSERT IGNORE INTO closure_notif_read (user_id, event_key, read_at) VALUES (?,?,?)");
if (!$st) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
foreach ($keys as $k) {
    mysqli_stmt_bind_param($st, 'sss', $userId, $k, $now);
    mysqli_stmt_execute($st);
}
mysqli_stmt_close($st);
out(200, ['success' => true, 'marked' => count($keys)]);