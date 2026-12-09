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

require_once __DIR__ . '/../../backend/access_helper.php';
$caller_access = normalize_access_label($_SESSION['access'] ?? '');
if (empty($_SESSION['user_id']) || !in_array($caller_access, ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}
$caller_is_super_admin = ($caller_access === 'Super Admin');

require_once __DIR__ . '/../../backend/config.php';

// ✅ Baca body JSON DULU sebelum digunakan
$body      = json_decode(file_get_contents('php://input'), true) ?? [];
$mode      = trim($body['mode']          ?? '');
$username  = trim($body['username']      ?? '');
$password  = trim($body['password']      ?? '');
$access    = trim($body['access']        ?? '');
$vendor    = trim($body['vendor']        ?? '');
$orig_user = trim($body['orig_username'] ?? '');

// ✅ category dibaca dari $body (sudah terdefinisi)
$admin_access    = $_SESSION['access'] ?? '';
$category_user   = trim($body['category'] ?? 'B2S');
$category_user   = in_array($category_user, ['B2S', 'RBL', 'Survey', 'Closure']) ? $category_user : 'B2S';
$admin_is_rbl     = ($category_user === 'RBL');
$admin_is_survey  = ($category_user === 'Survey');
$admin_is_closure = ($category_user === 'Closure');

// "Super Admin" hanya bisa dipilih/diubah oleh caller Super Admin.
if ($access === 'Super Admin' && !$caller_is_super_admin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Hanya Super Admin yang dapat menetapkan akses Super Admin.']);
    exit;
}

if ($admin_is_survey) {
    $valid_access = ['Survey (B2S)', 'Survey (CQT)', 'Survey (RBL)', 'Survey (Both)', 'Super Admin', 'Admin', 'Admin(Closure)', 'admin(WO)'];
} elseif ($admin_is_closure) {
    // Menu User Closure: hanya access yang berhubungan dengan Closure.
    $valid_access = ['survey (Closure)', 'Admin(Closure)', 'PM (Closure)', 'Vendor (Closure)', 'Super Admin', 'Admin'];
} elseif ($admin_is_rbl) {
    $valid_access = ['BAUT (RBL)', 'Super Admin', 'Admin', 'Admin(Closure)', 'FIBER (RBL)', 'admin(WO)'];
} else {
    $valid_access = ['BAUT (B2S)', 'Super Admin', 'Admin', 'Admin(Closure)', 'FIBER (B2S)', 'admin(WO)'];
}

if ($access === 'Super Admin' || $access === 'Admin' || $access === 'Admin(Closure)') {
    $vendor = 'Admin';
    $category_user = 'Admin'; // Admin / Super Admin / Admin(Closure) tampil di semua menu User Management
} elseif ($access === 'PM (Closure)') {
    $vendor = 'Admin';
    $category_user = 'Closure'; // PM (Closure) dikelola dari menu User Closure
} elseif ($admin_is_survey) {
    $category_user = 'Survey'; // Semua user Survey disimpan dengan category 'Survey'
} elseif ($admin_is_closure) {
    $category_user = 'Closure'; // User survey closure disimpan dengan category 'Closure'
}

if (!$username || !$access) {
    echo json_encode(['success' => false, 'message' => 'Username dan access wajib diisi.']);
    exit;
}
if (!in_array($access, ['Super Admin', 'Admin'], true) && !$vendor) {
    echo json_encode(['success' => false, 'message' => 'Vendor wajib diisi.']);
    exit;
}
if (!in_array($access, $valid_access)) {
    echo json_encode(['success' => false, 'message' => 'Access tidak valid.']);
    exit;
}

// Non-Super Admin tidak boleh mengubah user Super Admin yang sudah ada.
if ($mode === 'edit' && $orig_user !== '' && !$caller_is_super_admin) {
    $orig_chk = mysqli_prepare($conn_mysql, "SELECT access FROM contra_user WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($orig_chk, 's', $orig_user);
    mysqli_stmt_execute($orig_chk);
    $orig_res = mysqli_stmt_get_result($orig_chk);
    $orig_row = mysqli_fetch_assoc($orig_res);
    mysqli_stmt_close($orig_chk);
    if ($orig_row && normalize_access_label($orig_row['access'] ?? '') === 'Super Admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Hanya Super Admin yang dapat mengubah user Super Admin.']);
        exit;
    }
}

$col_check = mysqli_query($conn_mysql, "SHOW COLUMNS FROM contra_user LIKE 'category_user'");
$has_category = mysqli_num_rows($col_check) > 0;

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
        $stmt = mysqli_prepare(
            $conn_mysql,
            "INSERT INTO contra_user (username, password, access, vendor, category_user) VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'sssss', $username, $hashed, $access, $vendor, $category_user);
    } else {
        $stmt = mysqli_prepare(
            $conn_mysql,
            "INSERT INTO contra_user (username, password, access, vendor) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'ssss', $username, $hashed, $access, $vendor);
    }
    mysqli_stmt_execute($stmt);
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
            $stmt = mysqli_prepare(
                $conn_mysql,
                "UPDATE contra_user SET username=?, password=?, access=?, vendor=?, category_user=? WHERE username=? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'ssssss', $username, $hashed, $access, $vendor, $category_user, $orig_user);
        } else {
            $stmt = mysqli_prepare(
                $conn_mysql,
                "UPDATE contra_user SET username=?, password=?, access=?, vendor=? WHERE username=? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'sssss', $username, $hashed, $access, $vendor, $orig_user);
        }
    } else {
        if ($has_category) {
            $stmt = mysqli_prepare(
                $conn_mysql,
                "UPDATE contra_user SET username=?, access=?, vendor=?, category_user=? WHERE username=? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'sssss', $username, $access, $vendor, $category_user, $orig_user);
        } else {
            $stmt = mysqli_prepare(
                $conn_mysql,
                "UPDATE contra_user SET username=?, access=?, vendor=? WHERE username=? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'ssss', $username, $access, $vendor, $orig_user);
        }
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    echo json_encode(['success' => true, 'message' => 'User berhasil diupdate.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Mode tidak valid.']);
}
mysqli_close($conn_mysql);
