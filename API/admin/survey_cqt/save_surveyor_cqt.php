<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 300);
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'Admin (CQT)') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../../backend/config.php';

$body      = json_decode(file_get_contents('php://input'), true) ?? [];
$mode      = trim($body['mode']          ?? '');
$username  = trim($body['username']      ?? '');
$vendor    = trim($body['vendor']        ?? '');
$orig_user = trim($body['orig_username'] ?? '');

if ($mode === 'delete') {
    if (!$username) {
        echo json_encode(['success' => false, 'message' => 'Username tidak ditemukan.']);
        exit;
    }
    $stmt = mysqli_prepare($conn_mysql, "DELETE FROM contra_surveyor WHERE username = ? AND category = 'CQT' LIMIT 1");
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

if (!$username) {
    echo json_encode(['success' => false, 'message' => 'Nama surveyor wajib diisi.']);
    exit;
}
if (!$vendor) {
    echo json_encode(['success' => false, 'message' => 'Vendor wajib dipilih.']);
    exit;
}

if ($mode === 'create') {
    $chk = mysqli_prepare($conn_mysql, "SELECT username FROM contra_surveyor WHERE username = ? AND category = 'CQT' LIMIT 1");
    mysqli_stmt_bind_param($chk, 's', $username);
    mysqli_stmt_execute($chk);
    mysqli_stmt_store_result($chk);
    if (mysqli_stmt_num_rows($chk) > 0) {
        mysqli_stmt_close($chk);
        echo json_encode(['success' => false, 'message' => 'Nama surveyor sudah terdaftar.']);
        exit;
    }
    mysqli_stmt_close($chk);

    $stmt = mysqli_prepare($conn_mysql,
        "INSERT INTO contra_surveyor (username, vendor, category) VALUES (?, ?, 'CQT')"
    );
    mysqli_stmt_bind_param($stmt, 'ss', $username, $vendor);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    echo json_encode(['success' => true, 'message' => 'Surveyor berhasil ditambahkan.']);

} elseif ($mode === 'edit') {
    if (!$orig_user) {
        echo json_encode(['success' => false, 'message' => 'Original username tidak ditemukan.']);
        exit;
    }
    if ($username !== $orig_user) {
        $chk = mysqli_prepare($conn_mysql, "SELECT username FROM contra_surveyor WHERE username = ? AND category = 'CQT' LIMIT 1");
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

    $stmt = mysqli_prepare($conn_mysql,
        "UPDATE contra_surveyor SET username = ?, vendor = ? WHERE username = ? AND category = 'CQT' LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'sss', $username, $vendor, $orig_user);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    echo json_encode(['success' => true, 'message' => 'Surveyor berhasil diupdate.']);

} else {
    echo json_encode(['success' => false, 'message' => 'Mode tidak valid.']);
}

mysqli_close($conn_mysql);
