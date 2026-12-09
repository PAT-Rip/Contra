<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

if (($_SESSION['access'] ?? '') !== 'admin(Costing)') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin(Costing) access required.']);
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

$pid = trim($body['pid'] ?? '');
$today = date('Y-m-d');

$stmtSel = mysqli_prepare(
    $conn_mysql,
    "SELECT pid, input_pid_date FROM contra_create_wo WHERE wo_id = ?"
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
     SET pid = ?,
         input_pid_date = ?
     WHERE wo_id = ?"
);
if (!$stmt) {
    error_log('[assign_costing] prepare(UPDATE mysql) failed: ' . mysqli_error($conn_mysql));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    exit;
}
mysqli_stmt_bind_param($stmt, 'sss', $pid, $today, $wo_id);

if (!mysqli_stmt_execute($stmt)) {
    error_log('[assign_costing] execute(UPDATE mysql) failed: ' . mysqli_stmt_error($stmt));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error.']);
    mysqli_stmt_close($stmt);
    exit;
}
mysqli_stmt_close($stmt);

echo json_encode(['success' => true, 'message' => "PID for Work Order $wo_id submitted successfully."]);
