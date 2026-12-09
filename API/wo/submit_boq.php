<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: submit_boq
//  Receives a BOQ file + the selected wo_id/node_id, validates that the
//  Work Order is still eligible (Dismantle + Approved + file_boq empty),
//  saves the file to uploads/wo/ (same path & naming as submit.php), then
//  updates the file_boq column in MySQL (contra_create_wo).
//
//  File name format : {wo_id}_file_boq.{ext}   e.g. WO-DSM-428_file_boq.docx
// ──────────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

$user_id  = (int)($_SESSION['user_id']  ?? 0);
$username = trim((string)($_SESSION['username'] ?? ''));

$wo_id   = trim($_POST['wo_id']   ?? '');
$node_id = trim($_POST['node_id'] ?? '');

// ── Validation ────────────────────────────────────────────────────────
$errors = [];
if ($wo_id === '')   $errors[] = 'WO ID is required.';
if ($node_id === '') $errors[] = 'Node ID is required.';
if ($wo_id !== '' && !preg_match('/^[A-Za-z0-9_\-]+$/', $wo_id)) {
    $errors[] = 'Invalid WO ID format.';
}
if (empty($_FILES['file_boq']) || $_FILES['file_boq']['error'] !== UPLOAD_ERR_OK) {
    $errors[] = 'BOQ file is required.';
}

$ext = '';
if (empty($errors)) {
    $ext = strtolower(pathinfo($_FILES['file_boq']['name'], PATHINFO_EXTENSION));
    $safeExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
    if (!in_array($ext, $safeExts)) {
        $errors[] = 'File type not allowed: ' . $ext;
    }
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// ── Check the row exists and is still eligible ────────────────────────
$stmtSel = mysqli_prepare($conn_mysql,
    "SELECT wo_id, node_id, flagging_area_type, status_approval, file_boq
     FROM contra_create_wo
     WHERE wo_id = ? AND node_id = ?"
);
if (!$stmtSel) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again or contact admin.']);
    exit;
}
mysqli_stmt_bind_param($stmtSel, 'ss', $wo_id, $node_id);
mysqli_stmt_execute($stmtSel);
$result = mysqli_stmt_get_result($stmtSel);
$row    = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmtSel);

if (!$row) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'No matching Work Order found for the selected WO ID / Node ID.']);
    exit;
}
if (strtolower($row['flagging_area_type'] ?? '') !== 'dismantle') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'BOQ can only be submitted for Flagging Area Type Dismantle.']);
    exit;
}
if (($row['status_approval'] ?? '') !== 'Approved') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Work Order must be Approved before submitting a BOQ.']);
    exit;
}
if (!empty($row['file_boq'])) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'This Work Order already has a BOQ file attached.']);
    exit;
}

// ── Upload file to uploads/wo/ ────────────────────────────────────────
$uploadDir = __DIR__ . '/../../uploads/wo/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$newName = $wo_id . '_file_boq.' . $ext;
$dest    = $uploadDir . $newName;

if (!move_uploaded_file($_FILES['file_boq']['tmp_name'], $dest)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to upload BOQ file.']);
    exit;
}
$filePath = 'uploads/wo/' . $newName;

// ── Update MySQL ──────────────────────────────────────────────────────
$stmtUpd = mysqli_prepare($conn_mysql,
    "UPDATE contra_create_wo
     SET file_boq = ?
     WHERE wo_id = ? AND node_id = ?"
);
if (!$stmtUpd || !mysqli_stmt_bind_param($stmtUpd, 'sss', $filePath, $wo_id, $node_id) || !mysqli_stmt_execute($stmtUpd)) {
    if (file_exists($dest)) unlink($dest);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update the database. Please try again or contact admin.']);
    exit;
}
mysqli_stmt_close($stmtUpd);

echo json_encode([
    'success' => true,
    'message' => 'BOQ file uploaded successfully.',
    'wo_id'   => $wo_id,
    'node_id' => $node_id,
    'file_boq'=> $filePath,
]);
