<?php
// ACTION: upload_completion.php
// Dipanggil via: wo_api.php?action=upload_completion (POST multipart/form-data)
// Hak akses: Admin (NR), admin(WO), Super Admin.
//
// Syarat WO: status_approval = 'Approved' DAN general_status = 'Assignment Vendor Done'.
// File wajib: ABD -> file_abd_cmld, ATP -> file_atp.
// File opsional: Permit Letter -> file_permit.
// Sukses: simpan path, set wo_completed_date = NOW(), general_status = 'WO Completed'.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

require_once __DIR__ . '/../../backend/approval_access.php';

$access = $_SESSION['access'] ?? '';
$accessKey = function_exists('access_key') ? access_key($access) : strtolower(trim((string) $access));
$allowed = [
    function_exists('access_key') ? access_key('Admin (NR)') : 'admin (nr)',
    function_exists('access_key') ? access_key('admin(WO)')  : 'admin(wo)',
    function_exists('access_key') ? access_key('Super Admin'): 'super admin',
];
if (!in_array($accessKey, $allowed, true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin (NR) / admin(WO) / Super Admin access required.']);
    exit;
}

$wo_id = trim((string) ($_POST['wo_id'] ?? ''));
$errors = [];
if ($wo_id === '') {
    $errors[] = 'WO ID is required.';
} elseif (!preg_match('/^[A-Za-z0-9_\-\/]+$/', $wo_id)) {
    $errors[] = 'Invalid WO ID format.';
}

$fileDefs = [
    'file_abd_cmld' => ['label' => 'ABD',           'required' => true],
    'file_atp'      => ['label' => 'ATP',           'required' => true],
    'file_permit'   => ['label' => 'Permit Letter', 'required' => false],
];
$allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'kmz', 'kml', 'zip', 'xlsx', 'xls', 'doc', 'docx'];
$uploads = [];
$maxSize = 20 * 1024 * 1024; // 20 MB per file

foreach ($fileDefs as $key => $def) {
    $present = !empty($_FILES[$key]) && (($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
    if (!$present) {
        if (!empty($def['required'])) {
            $errors[] = $def['label'] . ' file is required.';
        }
        continue;
    }
    $file = $_FILES[$key];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = $def['label'] . ' upload failed (error code ' . (int) $file['error'] . ').';
        continue;
    }
    if ((int) $file['size'] > $maxSize) {
        $errors[] = $def['label'] . ' file is too large (max 20 MB).';
        continue;
    }
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        $errors[] = $def['label'] . ' file type not allowed: ' . $ext;
        continue;
    }
    $uploads[$key] = $ext;
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

$stmtSel = mysqli_prepare($conn_mysql,
    "SELECT wo_id, status_approval, general_status FROM contra_create_wo WHERE wo_id = ?"
);
if (!$stmtSel) {
    error_log('[upload_completion] prepare(SELECT) failed: ' . mysqli_error($conn_mysql));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again or contact admin.']);
    exit;
}
mysqli_stmt_bind_param($stmtSel, 's', $wo_id);
mysqli_stmt_execute($stmtSel);
$res = mysqli_stmt_get_result($stmtSel);
$row = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmtSel);

if (!$row) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Work Order ID not found.']);
    exit;
}
if (($row['status_approval'] ?? '') !== 'Approved') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Work Order must be Approved before completing.']);
    exit;
}
if (($row['general_status'] ?? '') !== 'Assignment Vendor Done') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'This Work Order is not in "Assignment Vendor Done" status.']);
    exit;
}

$uploadDir = __DIR__ . '/../../uploads/wo/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$cleanup = function (array $files) {
    foreach ($files as $f) {
        if (is_string($f) && $f !== '' && file_exists($f)) @unlink($f);
    }
};

$tmpFiles = [];
$final    = [];
$paths    = [];
try {
    $token = bin2hex(random_bytes(4));
} catch (Exception $e) {
    $token = (string) mt_rand(1000, 9999);
}

foreach ($uploads as $key => $ext) {
    $newName = $wo_id . '_' . $key . '.' . $ext;
    $final[$key] = $uploadDir . $newName;
    $tmp = $uploadDir . $newName . '.' . $token . '.tmp';
    if (!move_uploaded_file($_FILES[$key]['tmp_name'], $tmp)) {
        $cleanup($tmpFiles);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to upload ' . $fileDefs[$key]['label'] . ' file.']);
        exit;
    }
    $tmpFiles[$key] = $tmp;
    $paths[$key] = 'uploads/wo/' . $newName;
}

$permitPath = $paths['file_permit'] ?? null;
if ($permitPath !== null) {
    $stmtUpd = mysqli_prepare($conn_mysql,
        "UPDATE contra_create_wo
         SET file_abd_cmld = ?,
             file_atp = ?,
             file_permit = ?,
             wo_completed_date = NOW(),
             general_status = 'WO Completed'
         WHERE wo_id = ? AND general_status = 'Assignment Vendor Done'"
    );
} else {
    $stmtUpd = mysqli_prepare($conn_mysql,
        "UPDATE contra_create_wo
         SET file_abd_cmld = ?,
             file_atp = ?,
             wo_completed_date = NOW(),
             general_status = 'WO Completed'
         WHERE wo_id = ? AND general_status = 'Assignment Vendor Done'"
    );
}

if (!$stmtUpd) {
    error_log('[upload_completion] prepare(UPDATE) failed: ' . mysqli_error($conn_mysql));
    $cleanup($tmpFiles);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again or contact admin.']);
    exit;
}

if ($permitPath !== null) {
    mysqli_stmt_bind_param($stmtUpd, 'ssss', $paths['file_abd_cmld'], $paths['file_atp'], $permitPath, $wo_id);
} else {
    mysqli_stmt_bind_param($stmtUpd, 'sss', $paths['file_abd_cmld'], $paths['file_atp'], $wo_id);
}

if (!mysqli_stmt_execute($stmtUpd)) {
    error_log('[upload_completion] execute(UPDATE) failed: ' . mysqli_stmt_error($stmtUpd));
    mysqli_stmt_close($stmtUpd);
    $cleanup($tmpFiles);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update the database. Please try again or contact admin.']);
    exit;
}
$affected = mysqli_stmt_affected_rows($stmtUpd);
mysqli_stmt_close($stmtUpd);

if ($affected < 1) {
    $cleanup($tmpFiles);
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Status changed before upload completed. Please refresh and try again.']);
    exit;
}

foreach ($tmpFiles as $key => $tmp) {
    if (!rename($tmp, $final[$key])) {
        error_log('[upload_completion] rename failed: ' . $tmp . ' -> ' . $final[$key]);
    }
}

$stmtGet = mysqli_prepare($conn_mysql,
    "SELECT general_status, wo_completed_date, file_abd_cmld, file_atp, file_permit FROM contra_create_wo WHERE wo_id = ?"
);
$updated = null;
if ($stmtGet) {
    mysqli_stmt_bind_param($stmtGet, 's', $wo_id);
    mysqli_stmt_execute($stmtGet);
    $r2 = mysqli_stmt_get_result($stmtGet);
    $updated = $r2 ? mysqli_fetch_assoc($r2) : null;
    mysqli_stmt_close($stmtGet);
}

echo json_encode([
    'success'           => true,
    'message'           => 'Completion files uploaded successfully.',
    'wo_id'             => $wo_id,
    'general_status'    => $updated['general_status'] ?? 'WO Completed',
    'wo_completed_date' => $updated['wo_completed_date'] ?? null,
    'file_abd_cmld'     => $paths['file_abd_cmld'] ?? null,
    'file_atp'          => $paths['file_atp'] ?? null,
    'file_permit'       => $paths['file_permit'] ?? ($updated['file_permit'] ?? null),
]);
