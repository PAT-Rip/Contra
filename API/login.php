<?php
// ══════════════════════════════════════════════════════════════════
//  API/login.php — POST handler
// ══════════════════════════════════════════════════════════════════

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}

require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../backend/session_helper.php';
require_once __DIR__ . '/../backend/access_helper.php';

$body     = json_decode(file_get_contents('php://input'), true);
$username = isset($body['username']) ? trim($body['username']) : '';
$password = isset($body['password']) ? $body['password'] : '';

if ($username === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Username dan password wajib diisi.']);
    exit;
}

$stmt = mysqli_prepare($conn_mysql,
    'SELECT id, username, password, access, vendor FROM contra_user WHERE username = ? LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Verifikasi password. Selain hash modern (bcrypt/argon2), terima juga
// password lama yang masih tersimpan sebagai teks biasa — lalu langsung
// di-upgrade ke bcrypt. Ini perlu karena sebagian akun (mis. yang dibuat
// manual lewat SQL) menyimpan password apa adanya sehingga password_verify()
// selalu gagal walau password yang diketik benar.
$password_ok  = false;
$legacy_rehash = false;
if ($user) {
    $stored = (string) $user['password'];
    $password_ok = password_verify($password, $stored);
    if (!$password_ok && $stored !== '') {
        $looks_hashed = (bool) preg_match('/^\$(2[abxy]|argon2[^$]*)\$/', $stored);
        if (!$looks_hashed && hash_equals($stored, $password)) {
            $password_ok = true;
            $legacy_rehash = true;
        }
    }
}

if (!$user || !$password_ok) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Username atau password salah.']);
    exit;
}

// Upgrade password teks biasa -> bcrypt (sekali saja).
if ($legacy_rehash) {
    $newHash = password_hash($password, PASSWORD_BCRYPT);
    $rh = mysqli_prepare($conn_mysql, 'UPDATE contra_user SET password = ? WHERE id = ?');
    if ($rh) {
        mysqli_stmt_bind_param($rh, 'si', $newHash, $user['id']);
        mysqli_stmt_execute($rh);
        mysqli_stmt_close($rh);
    }
    error_log('[login] Password user "' . $user['username'] . '" di-upgrade dari teks biasa ke bcrypt.');
}

// Update last_login
$upd = mysqli_prepare($conn_mysql, 'UPDATE contra_user SET last_login = NOW() WHERE id = ?');
mysqli_stmt_bind_param($upd, 'i', $user['id']);
mysqli_stmt_execute($upd);
mysqli_stmt_close($upd);

// Set session variables
$access_raw = (string) $user['access'];
$access     = normalize_access_label($access_raw);
if ($access !== trim($access_raw)) {
    error_log('[login] Access user "' . $user['username'] . '" dinormalisasi: "'
        . $access_raw . '" -> "' . $access . '". Sebaiknya rapikan nilainya di tabel contra_user.');
}

$_SESSION['user_id']  = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['access']   = $access;
$_SESSION['vendor']   = $user['vendor'];

// regenerate ID + seed inactivity clock
session_on_login();

echo json_encode([
    'success'  => true,
    'access'   => $access,
    'username' => $user['username'],
    'message'  => 'Login berhasil.',
]);

mysqli_close($conn_mysql);