<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: upload_hld.php
//  Dipanggil via: wo_api.php?action=upload_hld (POST multipart/form-data)
//  Hak akses: admin(HLD) saja.
//
//  Hanya WO dengan status_approval = 'Approved' DAN
//  general_status = 'On Process HLD' yang bisa di-upload.
//  File wajib: KMZ -> file_kmz_hld, TRF -> file_trf.
//  Sukses: simpan path, isi hld_completed_date = NOW(), dan ubah
//          general_status menjadi 'On Process LLD'.
//
//  Nama file: {wo_id}_file_kmz_hld.{ext} / {wo_id}_file_trf.{ext}
// ──────────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

require_once __DIR__ . '/../../backend/approval_access.php';

$access = $_SESSION['access'] ?? '';
if (!is_hld_access($access)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. admin(HLD) access required.']);
    exit;
}

$wo_id = trim($_POST['wo_id'] ?? '');
$errors = [];
if ($wo_id === '') {
    $errors[] = 'WO ID is required.';
} elseif (!preg_match('/^[A-Za-z0-9_\-\/]+$/', $wo_id)) {
    $errors[] = 'Invalid WO ID format.';
}

// ── Validasi file ─────────────────────────────────────────────────────
$fileDefs = [
    'file_kmz_hld' => ['label' => 'KMZ', 'exts' => ['kmz', 'kml']],
    'file_trf'     => ['label' => 'TRF', 'exts' => ['trf', 'pdf', 'xls', 'xlsx', 'doc', 'docx', 'jpg', 'jpeg', 'png']],
];
$uploads = [];
$maxSize = 20 * 1024 * 1024; // 20 MB per file

foreach ($fileDefs as $key => $def) {
    if (empty($_FILES[$key]) || $_FILES[$key]['error'] !== UPLOAD_ERR_OK) {
        $errors[] = $def['label'] . ' file is required.';
        continue;
    }
    if ($_FILES[$key]['size'] > $maxSize) {
        $errors[] = $def['label'] . ' file is too large (max 20 MB).';
        continue;
    }
    $ext = strtolower(pathinfo($_FILES[$key]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $def['exts'], true)) {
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

// ── Cek eligibility baris ────────────────────────────────────────────
// general_status ikut dicek di WHERE supaya double-submit tidak menimpa
// hasil upload pertama kali (compare-and-set).
$stmtSel = mysqli_prepare($conn_mysql,
    "SELECT wo_id, status_approval, general_status
     FROM contra_create_wo WHERE wo_id = ?"
);
if (!$stmtSel) {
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
    echo json_encode(['success' => false, 'message' => 'Work Order must be Approved before uploading HLD files.']);
    exit;
}
if (($row['general_status'] ?? '') !== 'On Process HLD') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'This Work Order is not in "On Process HLD" status anymore.']);
    exit;
}

// ── Simpan file ──────────────────────────────────────────────────────
$uploadDir = __DIR__ . '/../../uploads/wo/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$paths  = [];
$moved  = [];
foreach ($uploads as $key => $ext) {
    $newName = $wo_id . '_' . $key . '.' . $ext;
    $dest    = $uploadDir . $newName;
    if (!move_uploaded_file($_FILES[$key]['tmp_name'], $dest)) {
        foreach ($moved as $old) {
            if (file_exists($old)) unlink($old);
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to upload ' . $fileDefs[$key]['label'] . ' file.']);
        exit;
    }
    $moved[] = $dest;
    $paths[$key] = 'uploads/wo/' . $newName;
}

// ── Update DB ────────────────────────────────────────────────────────
$stmtUpd = mysqli_prepare($conn_mysql,
    "UPDATE contra_create_wo
     SET file_kmz_hld = ?,
         file_trf = ?,
         hld_completed_date = NOW(),
         general_status = 'On Process LLD'
     WHERE wo_id = ? AND general_status = 'On Process HLD'"
);
if (!$stmtUpd) {
    foreach ($moved as $old) { if (file_exists($old)) unlink($old); }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again or contact admin.']);
    exit;
}
mysqli_stmt_bind_param($stmtUpd, 'sss', $paths['file_kmz_hld'], $paths['file_trf'], $wo_id);
if (!mysqli_stmt_execute($stmtUpd)) {
    foreach ($moved as $old) { if (file_exists($old)) unlink($old); }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update the database. Please try again or contact admin.']);
    exit;
}
$affected = mysqli_stmt_affected_rows($stmtUpd);
mysqli_stmt_close($stmtUpd);

if ($affected < 1) {
    foreach ($moved as $old) { if (file_exists($old)) unlink($old); }
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Status changed before upload completed. Please refresh and try again.']);
    exit;
}

$stmtGet = mysqli_prepare($conn_mysql,
    "SELECT general_status, hld_completed_date, file_kmz_hld, file_trf FROM contra_create_wo WHERE wo_id = ?"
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
    'success'            => true,
    'message'            => 'HLD files uploaded successfully.',
    'wo_id'              => $wo_id,
    'general_status'     => $updated['general_status'] ?? 'On Process LLD',
    'hld_completed_date' => $updated['hld_completed_date'] ?? null,
    'file_kmz_hld'       => $paths['file_kmz_hld'],
    'file_trf'           => $paths['file_trf'],
]);
