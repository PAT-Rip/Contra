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
$caller_is_super_admin = ($access === 'Super Admin');

require_once __DIR__ . '/../../../backend/config.php';

$body      = json_decode(file_get_contents('php://input'), true) ?? [];
$mode      = trim($body['mode']          ?? '');
$username  = trim($body['username']      ?? '');
$password  = trim($body['password']      ?? '');
$accessVal = trim($body['access']        ?? '');
$orig_user = trim($body['orig_username'] ?? '');

// Map display access to DB values
$access_map = [
    'Admin View'    => 'WO_view',
    'WO Creator'    => 'WO_ID',
    'Admin Reviewer'=> 'admin(WO)',
    'Admin OLT'     => 'Admin (OLT)',
    'Admin NR'      => 'Admin (NR)',
    'Admin LLD'     => 'admin(LLD)',
    'Admin HLD'     => 'admin(HLD)',
    'Admin PMO'     => 'admin(PMO)',
    'Super Admin'   => 'Super Admin',
];

$db_access = $access_map[$accessVal] ?? '';
$valid_access = array_values($access_map);

if (!$username || !$db_access) {
    echo json_encode(['success' => false, 'message' => 'Username dan access wajib diisi.']);
    exit;
}
if (!in_array($db_access, $valid_access)) {
    echo json_encode(['success' => false, 'message' => 'Access tidak valid.']);
    exit;
}

// "Super Admin" hanya bisa dipilih/diubah oleh caller Super Admin.
if ($db_access === 'Super Admin' && !$caller_is_super_admin) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Hanya Super Admin yang dapat menetapkan akses Super Admin.']);
    exit;
}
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
        $stmt = mysqli_prepare($conn_mysql,
            "INSERT INTO contra_user (username, password, access, vendor, category_user) VALUES (?, ?, ?, 'WO', 'WO')"
        );
        mysqli_stmt_bind_param($stmt, 'sss', $username, $hashed, $db_access);
    } else {
        $stmt = mysqli_prepare($conn_mysql,
            "INSERT INTO contra_user (username, password, access, vendor) VALUES (?, ?, ?, 'WO')"
        );
        mysqli_stmt_bind_param($stmt, 'sss', $username, $hashed, $db_access);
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
            $stmt = mysqli_prepare($conn_mysql,
                "UPDATE contra_user SET username=?, password=?, access=?, vendor='WO', category_user='WO' WHERE username=? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'ssss', $username, $hashed, $db_access, $orig_user);
        } else {
            $stmt = mysqli_prepare($conn_mysql,
                "UPDATE contra_user SET username=?, password=?, access=?, vendor='WO' WHERE username=? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'ssss', $username, $hashed, $db_access, $orig_user);
        }
    } else {
        if ($has_category) {
            $stmt = mysqli_prepare($conn_mysql,
                "UPDATE contra_user SET username=?, access=?, vendor='WO', category_user='WO' WHERE username=? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'sss', $username, $db_access, $orig_user);
        } else {
            $stmt = mysqli_prepare($conn_mysql,
                "UPDATE contra_user SET username=?, access=?, vendor='WO' WHERE username=? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'sss', $username, $db_access, $orig_user);
        }
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    echo json_encode(['success' => true, 'message' => 'User berhasil diupdate.']);

} else {
    echo json_encode(['success' => false, 'message' => 'Mode tidak valid.']);
}
mysqli_close($conn_mysql);
