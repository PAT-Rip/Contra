<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: upload_lld.php
//  Dipanggil via: wo_api.php?action=upload_lld (POST multipart/form-data)
//  Hak akses: admin(LLD) saja.
//
//  Hanya WO dengan status_approval = 'Approved' DAN
//  general_status = 'On Process LLD' yang bisa di-upload.
//  File wajib: KMZ (APD) -> file_kmz_lld, APD (PDF) -> file_apd.
//  Sukses: simpan path, isi lld_completed_date = NOW(), dan ubah
//          general_status menjadi 'Waiting Vendor Assign'.
//
//  Nama file: {wo_id}_file_kmz_lld.{ext} / {wo_id}_file_apd.pdf
// ──────────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

require_once __DIR__ . '/../../backend/approval_access.php';

$access = $_SESSION['access'] ?? '';
if (!is_lld_access($access)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. admin(LLD) access required.']);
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
    'file_kmz_lld' => ['label' => 'KMZ (APD)', 'exts' => ['kmz', 'kml']],
    'file_apd'     => ['label' => 'APD (PDF)', 'exts' => ['pdf']],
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
$stmtSel = mysqli_prepare($conn_mysql,
    "SELECT wo_id, status_approval, general_status
     FROM contra_create_wo WHERE wo_id = ?"
);
if (!$stmtSel) {
    error_log('[upload_lld] prepare(SELECT) failed: ' . mysqli_error($conn_mysql));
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
    echo json_encode(['success' => false, 'message' => 'Work Order must be Approved before uploading LLD files.']);
    exit;
}
if (($row['general_status'] ?? '') !== 'On Process LLD') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'This Work Order is not in "On Process LLD" status anymore.']);
    exit;
}

// ── Simpan file ke nama TEMP dulu ────────────────────────────────────
// File baru baru di-rename ke nama final SETELAH update DB sukses
// (compare-and-set). Dengan begitu, jika request ganda/status sudah
// berubah, file hasil upload pertama tidak ikut tertimpa/terhapus.
$uploadDir = __DIR__ . '/../../uploads/wo/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$cleanup = function (array $files) {
    foreach ($files as $f) {
        if (file_exists($f)) @unlink($f);
    }
};

$tmpFiles = []; // key => temp path
$final    = []; // key => final path
$paths    = []; // key => path relatif utk DB
$token    = bin2hex(random_bytes(4));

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

// ── Update DB ────────────────────────────────────────────────────────
$stmtUpd = mysqli_prepare($conn_mysql,
    "UPDATE contra_create_wo
     SET file_kmz_lld = ?,
         file_apd = ?,
         lld_completed_date = NOW(),
         general_status = 'Waiting Vendor Assign'
     WHERE wo_id = ? AND general_status = 'On Process LLD'"
);
if (!$stmtUpd) {
    error_log('[upload_lld] prepare(UPDATE) failed: ' . mysqli_error($conn_mysql));
    $cleanup($tmpFiles);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again or contact admin.']);
    exit;
}
mysqli_stmt_bind_param($stmtUpd, 'sss', $paths['file_kmz_lld'], $paths['file_apd'], $wo_id);
if (!mysqli_stmt_execute($stmtUpd)) {
    error_log('[upload_lld] execute(UPDATE) failed: ' . mysqli_stmt_error($stmtUpd));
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

// ── DB sukses → pindahkan file temp ke nama final ────────────────────
foreach ($tmpFiles as $key => $tmp) {
    if (!rename($tmp, $final[$key])) {
        error_log('[upload_lld] rename failed: ' . $tmp . ' -> ' . $final[$key]);
    }
}

$stmtGet = mysqli_prepare($conn_mysql,
    "SELECT general_status, lld_completed_date, file_kmz_lld, file_apd FROM contra_create_wo WHERE wo_id = ?"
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
    'message'            => 'LLD files uploaded successfully.',
    'wo_id'              => $wo_id,
    'general_status'     => $updated['general_status'] ?? 'Waiting Vendor Assign',
    'lld_completed_date' => $updated['lld_completed_date'] ?? null,
    'file_kmz_lld'       => $paths['file_kmz_lld'],
    'file_apd'           => $paths['file_apd'],
]);
