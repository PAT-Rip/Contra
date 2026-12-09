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

$access = $_SESSION['access'] ?? '';
if (empty($_SESSION['user_id']) || $access !== 'Admin (CQT)') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../../backend/config.php';

$body      = json_decode(file_get_contents('php://input'), true) ?? [];
$mode      = trim($body['mode']          ?? '');
$username  = trim($body['username']      ?? '');
$password  = trim($body['password']      ?? '');
$acc_val   = trim($body['access']        ?? '');
$vendor    = trim($body['vendor']        ?? '');
$orig_user = trim($body['orig_username'] ?? '');

$col_check = mysqli_query($conn_mysql, "SHOW COLUMNS FROM contra_user LIKE 'category_user'");
$has_category = mysqli_num_rows($col_check) > 0;

// ── MODE: DELETE ─────────────────────────────────────────
if ($mode === 'delete') {
    if (!$username) {
        echo json_encode(['success' => false, 'message' => 'Username wajib diisi.']);
        exit;
    }
    if (!$has_category) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Konfigurasi database tidak mendukung filter kategori. Delete dibatalkan demi keamanan.']);
        exit;
    }
    $stmt = mysqli_prepare($conn_mysql, "DELETE FROM contra_user WHERE username = ? AND category_user = 'CQT' LIMIT 1");
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query delete: ' . mysqli_error($conn_mysql)]);
        exit;
    }
    mysqli_stmt_bind_param($stmt, 's', $username);
    if (!mysqli_stmt_execute($stmt)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal menghapus user: ' . mysqli_stmt_error($stmt)]);
        exit;
    }
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected === 0) {
        echo json_encode(['success' => false, 'message' => 'User tidak ditemukan.']);
    } else {
        echo json_encode(['success' => true, 'message' => 'User berhasil dihapus.']);
    }
    mysqli_close($conn_mysql);
    exit;
}

if ($acc_val === 'Admin (CQT)') {
    $vendor = 'Admin';
}

$valid_access = ['Survey (CQT)', 'Admin (CQT)'];

if (!$username || !$acc_val) {
    echo json_encode(['success' => false, 'message' => 'Username dan access wajib diisi.']);
    exit;
}
if (!in_array($acc_val, $valid_access)) {
    echo json_encode(['success' => false, 'message' => 'Access tidak valid.']);
    exit;
}

$category_user = 'CQT';
if ($acc_val === 'Admin (CQT)') {
    $category_user = 'Admin';
} elseif ($acc_val === 'Survey (CQT)') {
    if (!$vendor) {
        echo json_encode(['success' => false, 'message' => 'Vendor wajib diisi.']);
        exit;
    }
}

if ($mode === 'create') {
    if (!$password) {
        echo json_encode(['success' => false, 'message' => 'Password wajib diisi untuk user baru.']);
        exit;
    }
    $chk = mysqli_prepare($conn_mysql, "SELECT username FROM contra_user WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($chk, 's', $username);
    mysqli_stmt_execute($chk);
    mysqli_stmt_store_result($chk);
    if (mysqli_stmt_num_rows($chk) > 0) {
        mysqli_stmt_close($chk);
        echo json_encode(['success' => false, 'message' => 'Username sudah digunakan.']);
        exit;
    }
    mysqli_stmt_close($chk);

    $hashed = password_hash($password, PASSWORD_BCRYPT);
    if ($has_category) {
        $stmt = mysqli_prepare($conn_mysql,
            "INSERT INTO contra_user (username, password, access, vendor, category_user) VALUES (?, ?, ?, ?, ?)"
        );
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query insert: ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, 'sssss', $username, $hashed, $acc_val, $vendor, $category_user);
    } else {
        $stmt = mysqli_prepare($conn_mysql,
            "INSERT INTO contra_user (username, password, access, vendor) VALUES (?, ?, ?, ?)"
        );
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query insert: ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, 'ssss', $username, $hashed, $acc_val, $vendor);
    }
    if (!mysqli_stmt_execute($stmt)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal membuat user: ' . mysqli_stmt_error($stmt)]);
        exit;
    }
    mysqli_stmt_close($stmt);
    echo json_encode(['success' => true, 'message' => 'User berhasil dibuat.']);

} elseif ($mode === 'edit') {
    if (!$orig_user) {
        echo json_encode(['success' => false, 'message' => 'Original username tidak ditemukan.']);
        exit;
    }
    if ($password) {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        if ($has_category) {
            $stmt = mysqli_prepare($conn_mysql,
                "UPDATE contra_user SET username=?, password=?, access=?, vendor=?, category_user=? WHERE username=? LIMIT 1"
            );
            if (!$stmt) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query update: ' . mysqli_error($conn_mysql)]);
                exit;
            }
            mysqli_stmt_bind_param($stmt, 'ssssss', $username, $hashed, $acc_val, $vendor, $category_user, $orig_user);
        } else {
            $stmt = mysqli_prepare($conn_mysql,
                "UPDATE contra_user SET username=?, password=?, access=?, vendor=? WHERE username=? LIMIT 1"
            );
            if (!$stmt) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query update: ' . mysqli_error($conn_mysql)]);
                exit;
            }
            mysqli_stmt_bind_param($stmt, 'sssss', $username, $hashed, $acc_val, $vendor, $orig_user);
        }
    } else {
        if ($has_category) {
            $stmt = mysqli_prepare($conn_mysql,
                "UPDATE contra_user SET username=?, access=?, vendor=?, category_user=? WHERE username=? LIMIT 1"
            );
            if (!$stmt) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query update: ' . mysqli_error($conn_mysql)]);
                exit;
            }
            mysqli_stmt_bind_param($stmt, 'sssss', $username, $acc_val, $vendor, $category_user, $orig_user);
        } else {
            $stmt = mysqli_prepare($conn_mysql,
                "UPDATE contra_user SET username=?, access=?, vendor=? WHERE username=? LIMIT 1"
            );
            if (!$stmt) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Gagal menyiapkan query update: ' . mysqli_error($conn_mysql)]);
                exit;
            }
            mysqli_stmt_bind_param($stmt, 'ssss', $username, $acc_val, $vendor, $orig_user);
        }
    }
    if (!mysqli_stmt_execute($stmt)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal mengupdate user: ' . mysqli_stmt_error($stmt)]);
        exit;
    }
    mysqli_stmt_close($stmt);
    echo json_encode(['success' => true, 'message' => 'User berhasil diupdate.']);

} else {
    echo json_encode(['success' => false, 'message' => 'Mode tidak valid.']);
}
mysqli_close($conn_mysql);