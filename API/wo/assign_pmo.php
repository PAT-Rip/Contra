<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

if (($_SESSION['access'] ?? '') !== 'admin(PMO)') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin(PMO) access required.']);
    exit;
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON body.']);
    exit;
}

$wo_id = trim($body['wo_id'] ?? '');
if (!$wo_id) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'wo_id is required.']);
    exit;
}

if (!preg_match('/^[A-Za-z0-9_\-\/]+$/', $wo_id)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid wo_id format.']);
    exit;
}

$vendor                = trim($body['vendor'] ?? '');
$confirm_xl_date       = !empty($body['confirm_xl_date']) ? trim($body['confirm_xl_date']) : null;
$confirm_status        = trim($body['confirm_status'] ?? '');
$hp_migration_deadline = !empty($body['hp_migration_deadline']) ? trim($body['hp_migration_deadline']) : null;

$stmtSel = mysqli_prepare(
    $conn_mysql,
    "SELECT assign_vendor, confirm_xl_date, confirm_status, hp_migration_deadline
     FROM contra_create_wo WHERE wo_id = ?"
);
if (!$stmtSel) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error.']);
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

$stmt = mysqli_prepare($conn_mysql,
    "UPDATE contra_create_wo
     SET assign_vendor = ?,
         confirm_xl_date = ?,
         confirm_status = ?,
         hp_migration_deadline = ?
     WHERE wo_id = ?"
);
if (!$stmt) {
    error_log('[assign_pmo] prepare(UPDATE mysql) failed: ' . mysqli_error($conn_mysql));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
mysqli_stmt_bind_param($stmt, 'sssss', $vendor, $confirm_xl_date, $confirm_status, $hp_migration_deadline, $wo_id);

if (!mysqli_stmt_execute($stmt)) {
    error_log('[assign_pmo] execute(UPDATE mysql) failed: ' . mysqli_stmt_error($stmt));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    mysqli_stmt_close($stmt);
    exit;
}
mysqli_stmt_close($stmt);

echo json_encode(['success' => true, 'message' => "Work Order $wo_id vendor assignment updated."]);
