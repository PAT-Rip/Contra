<?php
// ──────────────────────────────────────────────────────────────────────
//  API Survey B2S — API/survey_b2s/survey_b2s.php
//  Router utama. Logic ada di:
//    actions/get_data.php  → ping, get_surveyors, get_cities, get_boundaries, get_fdts
//    actions/submit.php    → submit
// ──────────────────────────────────────────────────────────────────────

// ── STEP 1: Buffer everything from the very first byte ────────────────
ob_start();

// ── STEP 2: Suppress display, enable logging ─────────────────────────
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('session.gc_maxlifetime',  1800); // 30 menit
ini_set('session.cookie_lifetime', 0);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('memory_limit', '256M');          // cukup untuk proses banyak gambar
set_time_limit(300);                      // 5 menit — cukup untuk upload multi-foto
error_reporting(E_ALL);

// ── STEP 3: Global exception + error handler → always return JSON ─────
set_exception_handler(function (Throwable $e) {
    ob_clean();
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Server exception: ' . $e->getMessage(),
        'file'    => basename($e->getFile()),
        'line'    => $e->getLine(),
    ]);
    exit;
});

set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) {
    if ($errno & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR)) {
        ob_clean();
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => "PHP Error [$errno]: $errstr",
            'file'    => basename($errfile),
            'line'    => $errline,
        ]);
        exit;
    }
    return false;
});

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && ($err['type'] & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR))) {
        ob_clean();
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Fatal error: ' . $err['message'],
            'file'    => basename($err['file']),
            'line'    => $err['line'],
        ]);
    }
});

// ── STEP 4: Session ───────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── STEP 5: Discard any output from session_start / config include ────
ob_clean();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// ── STEP 6: AUTH ──────────────────────────────────────────────────────
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please login again.']);
    exit;
}

$_access = (string)($_SESSION['access'] ?? '');
if (
    strpos($_access, 'Survey (B2S)')  === false &&
    strpos($_access, 'Survey (Both)') === false
) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied. Insufficient permissions.']);
    exit;
}

// ── STEP 7: DB ────────────────────────────────────────────────────────
$config_path = __DIR__ . '/../../backend/config.php';
if (!file_exists($config_path)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Config file not found at: ' . $config_path]);
    exit;
}
require_once $config_path; // provides $conn_mysql

if (empty($conn_mysql) || mysqli_connect_errno()) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . mysqli_connect_error(),
    ]);
    exit;
}

// ── STEP 8: ROUTE ─────────────────────────────────────────────────────
$action = trim($_GET['action'] ?? '');
$vendor = trim((string)($_SESSION['vendor'] ?? ''));

$get_data_actions = ['ping', 'get_surveyors', 'get_cities', 'get_boundaries', 'get_fdts', 'get_permits', 'get_boundary_meta'];
$valid_actions    = array_merge($get_data_actions, ['submit']);

if (!in_array($action, $valid_actions, true)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => "Unknown action: '$action'. Valid: " . implode(', ', $valid_actions) . ".",
    ]);
    mysqli_close($conn_mysql);
    exit;
}

if (in_array($action, $get_data_actions, true)) {
    require_once __DIR__ . '/get_data.php';
} else {
    require_once __DIR__ . '/submit.php';
}

mysqli_close($conn_mysql);