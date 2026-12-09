<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: check_node_id
//  Checks whether a given node_id already exists in contra_create_wo.
//  Used by wo_page.php to block duplicate Node IDs before submit.
// ──────────────────────────────────────────────────────────────────────

$node_id = trim($_GET['node_id'] ?? $_POST['node_id'] ?? '');
if ($node_id === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Node ID is required.']);
    exit;
}

// cek node_id di MySQL, abaikan yang statusnya Rejected
$stmt = mysqli_prepare($conn_mysql, "SELECT 1 FROM contra_create_wo WHERE node_id = ? AND flagging_area_type = 'Dismantle' AND (status_approval IS NULL OR status_approval <> 'Rejected') LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to prepare lookup: ' . mysqli_error($conn_mysql)]);
    exit;
}
mysqli_stmt_bind_param($stmt, 's', $node_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
$exists = mysqli_stmt_num_rows($stmt) > 0;
mysqli_stmt_close($stmt);

echo json_encode(['success' => true, 'exists' => $exists]);