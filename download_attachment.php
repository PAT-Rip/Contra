<?php
// download_attachment.php
// Proxy download untuk file attachment (mengatasi ekstensi yang tidak
// dikenali oleh static file handler IIS, misalnya .kmz).

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 1800);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_start();

// ── AUTH CHECK ───────────────────────────────────────────────────
// Cukup sudah login (user_id ada di session). Tidak ada pembatasan role.
if (empty($_SESSION['user_id'])) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

// ── VALIDASI PATH ─────────────────────────────────────────────────
// $_GET['path'] harus berupa path RELATIF yang sama persis dengan
// nilai kolom file_* di database (contoh: uploads/wo/kmz/WO123.kmz)
$relPath = $_GET['path'] ?? '';
$relPath = str_replace('\\', '/', $relPath);

// Tolak path yang mencoba naik direktori (../) demi keamanan
if ($relPath === '' || str_contains($relPath, '..')) {
    http_response_code(400);
    echo 'Invalid path';
    exit;
}

// Root aplikasi — sesuaikan jika struktur folder Anda berbeda.
// Asumsi: file ini diletakkan sejajar dengan folder root tempat
// path attachment (mis. "uploads/...") berada.
$baseDir = realpath(__DIR__);
$fullPath = realpath($baseDir . '/' . $relPath);

// Pastikan hasil realpath tetap berada di dalam $baseDir (anti path traversal)
if ($fullPath === false || strpos($fullPath, $baseDir) !== 0 || !is_file($fullPath)) {
    http_response_code(404);
    echo 'File not found';
    exit;
}

// ── MIME TYPE MANUAL (khusus ekstensi yang tidak selalu dikenali) ─
$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
$mimeMap = [
    'kmz'  => 'application/vnd.google-earth.kmz',
    'kml'  => 'application/vnd.google-earth.kml+xml',
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls'  => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'zip'  => 'application/zip',
    'rar'  => 'application/x-rar-compressed',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
];
$mimeType = $mimeMap[$ext] ?? 'application/octet-stream';

$fileName = basename($fullPath);

// ── STREAM FILE KE BROWSER ─────────────────────────────────────
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Transfer-Encoding: binary');
header('Content-Length: ' . filesize($fullPath));
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Expires: 0');

readfile($fullPath);
exit;
