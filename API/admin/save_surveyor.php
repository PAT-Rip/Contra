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

if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)', 'Admin (CQT)'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

$body      = json_decode(file_get_contents('php://input'), true) ?? [];
$mode      = trim($body['mode']          ?? '');
$username  = trim($body['username']      ?? '');
$vendor    = trim($body['vendor']        ?? '');
$orig_user = trim($body['orig_username'] ?? '');

if ($mode === 'delete') {
    // ── DELETE ──
    if (!$username) {
        echo json_encode(['success' => false, 'message' => 'Username tidak ditemukan.']);
        exit;
    }
    $stmt = mysqli_prepare($conn_mysql, "DELETE FROM contra_surveyor WHERE username = ? AND category = 'LD' LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected === 0) {
        echo json_encode(['success' => false, 'message' => 'Surveyor tidak ditemukan.']);
    } else {
        echo json_encode(['success' => true, 'message' => 'Surveyor berhasil dihapus.']);
    }
    mysqli_close($conn_mysql);
    exit;
}

// ── CREATE / EDIT — shared validation ──
if (!$username) {
    echo json_encode(['success' => false, 'message' => 'Nama surveyor wajib diisi.']);
    exit;
}
if (!$vendor) {
    echo json_encode(['success' => false, 'message' => 'Vendor wajib dipilih.']);
    exit;
}

// Vendor must exist in master_ld_b2s OR master_ld_rbl (gabungan kedua tabel)
$vstmt = mysqli_prepare($conn_mysql, "
    SELECT vendor FROM master_ld_b2s WHERE vendor = ?
    UNION
    SELECT vendor FROM master_ld_rbl WHERE vendor = ?
    LIMIT 1
");
mysqli_stmt_bind_param($vstmt, 'ss', $vendor, $vendor);
mysqli_stmt_execute($vstmt);
mysqli_stmt_store_result($vstmt);
$vendor_valid = mysqli_stmt_num_rows($vstmt) > 0;
mysqli_stmt_close($vstmt);

if (!$vendor_valid) {
    echo json_encode(['success' => false, 'message' => 'Vendor tidak valid.']);
    exit;
}

if ($mode === 'create') {
    // ── CREATE ──
    // Check duplicate within category LD
    $chk = mysqli_prepare($conn_mysql, "SELECT username FROM contra_surveyor WHERE username = ? AND category = 'LD' LIMIT 1");
    mysqli_stmt_bind_param($chk, 's', $username);
    mysqli_stmt_execute($chk);
    mysqli_stmt_store_result($chk);
    if (mysqli_stmt_num_rows($chk) > 0) {
        mysqli_stmt_close($chk);
        echo json_encode(['success' => false, 'message' => 'Nama surveyor sudah terdaftar.']);
        exit;
    }
    mysqli_stmt_close($chk);

    $category = 'LD';
    $stmt = mysqli_prepare(
        $conn_mysql,
        "INSERT INTO contra_surveyor (username, vendor, category) VALUES (?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, 'sss', $username, $vendor, $category);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    echo json_encode(['success' => true, 'message' => 'Surveyor berhasil ditambahkan.']);
} elseif ($mode === 'edit') {
    // ── EDIT ──
    if (!$orig_user) {
        echo json_encode(['success' => false, 'message' => 'Original username tidak ditemukan.']);
        exit;
    }
    // If username changed, check new name not duplicate within category LD
    if ($username !== $orig_user) {
        $chk = mysqli_prepare($conn_mysql, "SELECT username FROM contra_surveyor WHERE username = ? AND category = 'LD' LIMIT 1");
        mysqli_stmt_bind_param($chk, 's', $username);
        mysqli_stmt_execute($chk);
        mysqli_stmt_store_result($chk);
        if (mysqli_stmt_num_rows($chk) > 0) {
            mysqli_stmt_close($chk);
            echo json_encode(['success' => false, 'message' => 'Nama surveyor sudah terdaftar.']);
            exit;
        }
        mysqli_stmt_close($chk);
    }

    $category = 'LD';
    $stmt = mysqli_prepare(
        $conn_mysql,
        "UPDATE contra_surveyor SET username = ?, vendor = ?, category = ? WHERE username = ? AND category = 'LD' LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'ssss', $username, $vendor, $category, $orig_user);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    echo json_encode(['success' => true, 'message' => 'Surveyor berhasil diupdate.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Mode tidak valid.']);
}

mysqli_close($conn_mysql);
