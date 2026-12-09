<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: approve_reject.php
//  Called via: wo_api.php?action=approve_reject
//  Requires an active approval session (admin(PMO) / Super Admin).
//  Saat ini hanya kedua role tersebut yang boleh meng-approve / reject
//  WO berstatus "Waiting for Approval" (lihat backend/approval_access.php).
// ──────────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

require_once __DIR__ . '/../../backend/approval_access.php';

// ── Authorization: hanya role approval yang boleh masuk ──────────────
// wo_api.php's gate juga melewatkan WO_view / WO_ID, jadi batasi lagi di sini.
$access = $_SESSION['access'] ?? '';
if (!is_approval_access($access)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin access required.']);
    exit;
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON body.']);
    exit;
}

$wo_id  = trim($body['wo_id'] ?? '');
$action = trim($body['action'] ?? ''); // 'approved' or 'rejected'
$reason = trim($body['reason'] ?? '');

$username = $_SESSION['username'] ?? '';
$displayNameMap = [
    'dsyaprudin' => 'Dian Syaprudin',
    'rsantoso'   => 'Rohmat Santoso',
    'yyolendra'  => 'Yocki Yolendra',
];
$username = $displayNameMap[strtolower($username)] ?? $username;
$today    = date('Y-m-d');

// ── Input validation ────────────────────────────────────────────────
if (!$wo_id || !in_array($action, ['approved', 'rejected'], true)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'wo_id and action (approved/rejected) are required.']);
    exit;
}

// Adjust this pattern to match your real wo_id format if it's not
// alphanumeric/dash/underscore.
if (!preg_match('/^[A-Za-z0-9_\-\/]+$/', $wo_id)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid wo_id format.']);
    exit;
}

if ($action === 'rejected' && !$reason) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Reason is required when rejecting.']);
    exit;
}

// ── Check the row exists and capture its current state ─────────────
$stmtSel = mysqli_prepare(
    $conn_mysql,
    "SELECT status_approval, approved_date, decision_by, rejected_date, reject_remark, project_type, flagging_area_type
     FROM contra_create_wo WHERE wo_id = ?"
);
if (!$stmtSel) {
    error_log('[approve_reject] prepare(SELECT) failed: ' . mysqli_error($conn_mysql));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again or contact admin.']);
    exit;
}
mysqli_stmt_bind_param($stmtSel, 's', $wo_id);
mysqli_stmt_execute($stmtSel);
$result = mysqli_stmt_get_result($stmtSel);
$previous = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmtSel);

if (!$previous) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Work Order ID not found.']);
    exit;
}

// ── Batasi approval sesuai project_type milik role ─────────────────
// Ini pemeriksaan server-side (UI hanya menyembunyikan tombol).
if (!can_approve_project_type($access, $previous['project_type'])) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Anda tidak memiliki akses untuk menyetujui Work Order dengan project type "'
            . normalize_project_type_for_access($previous['project_type']) . '".',
    ]);
    exit;
}

// ── Update MySQL (contra_create_wo) ────────────────────────────────
// project_type disertakan di WHERE (<=> juga menangani NULL) supaya
// approval tidak bisa berpindah ke project_type lain antara SELECT & UPDATE.
if ($action === 'approved') {
    // Dismantle: langsung ke Waiting Vendor Assign (skip HLD/LLD upload).
    // Selain Dismantle: tetap ke On Process HLD seperti sebelumnya.
    $isDismantle = strcasecmp(trim((string) ($previous['flagging_area_type'] ?? '')), 'Dismantle') === 0;
    $nextGeneralStatus = $isDismantle ? 'Waiting Vendor Assign' : 'On Process HLD';

    $stmt = mysqli_prepare($conn_mysql,
        "UPDATE contra_create_wo
         SET status_approval = 'Approved',
             general_status = ?,
             approved_date = ?,
             decision_by = ?,
             rejected_date = NULL,
             reject_remark = NULL
         WHERE wo_id = ? AND project_type <=> ?"
    );
    if ($stmt) mysqli_stmt_bind_param($stmt, 'sssss', $nextGeneralStatus, $today, $username, $wo_id, $previous['project_type']);
} else {
    $stmt = mysqli_prepare($conn_mysql,
        "UPDATE contra_create_wo
         SET status_approval = 'Rejected',
             rejected_date = ?,
             reject_remark = ?,
             decision_by = ?,
             approved_date = NULL
         WHERE wo_id = ? AND project_type <=> ?"
    );
    if ($stmt) mysqli_stmt_bind_param($stmt, 'sssss', $today, $reason, $username, $wo_id, $previous['project_type']);
}

if (!$stmt) {
    error_log('[approve_reject] prepare(UPDATE mysql) failed: ' . mysqli_error($conn_mysql));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again or contact admin.']);
    exit;
}

if (!mysqli_stmt_execute($stmt)) {
    error_log('[approve_reject] execute(UPDATE mysql) failed: ' . mysqli_stmt_error($stmt));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again or contact admin.']);
    mysqli_stmt_close($stmt);
    exit;
}
mysqli_stmt_close($stmt);

$label = $action === 'approved' ? 'approved' : 'rejected';
echo json_encode(['success' => true, 'message' => "Work Order $wo_id has been $label.", 'status_approval' => ucfirst($action)]);