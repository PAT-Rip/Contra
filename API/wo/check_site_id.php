<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: check_site_id
//  Checks whether a given site_id already exists in contra_create_wo.
//  Used by wo_page.php to block duplicate Site ID (Fishbone Type = Access)
//  before submit.
// ──────────────────────────────────────────────────────────────────────

$site_id = trim($_GET['site_id'] ?? $_POST['site_id'] ?? '');
if ($site_id === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Site ID is required.']);
    exit;
}

// cek site_id di MySQL, abaikan yang statusnya Rejected (sama seperti node_id)
$stmt = mysqli_prepare($conn_mysql, "SELECT 1 FROM contra_create_wo WHERE site_id = ? AND (status_approval IS NULL OR status_approval <> 'Rejected') LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to prepare lookup: ' . mysqli_error($conn_mysql)]);
    exit;
}
mysqli_stmt_bind_param($stmt, 's', $site_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
$exists = mysqli_stmt_num_rows($stmt) > 0;
mysqli_stmt_close($stmt);

echo json_encode(['success' => true, 'exists' => $exists]);
