<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: assign_vendor.php
//  Dipanggil via: wo_api.php?action=assign_vendor (POST JSON {wo_id, alias})
//  Hak akses: admin(PMO) / Super Admin.
//
//  Syarat WO: status_approval = 'Approved' DAN general_status = 'Waiting Vendor Assign'
//  Sukses: assign_vendor = alias vendor, assign_vendor_date = NOW(),
//          general_status berubah menjadi 'Assignment Vendor Done'.
// ──────────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

require_once __DIR__ . '/../../backend/approval_access.php';
require_once __DIR__ . '/vendor_list.php';

if (!is_vendor_assign_access($_SESSION['access'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. admin(PMO) / Super Admin access required.']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON body.']);
    exit;
}

$wo_id = trim((string) ($body['wo_id'] ?? ''));
$alias = trim((string) ($body['alias'] ?? ''));

if ($wo_id === '' || $alias === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'wo_id and vendor alias are required.']);
    exit;
}
if (!preg_match('/^[A-Za-z0-9_\-\/]+$/', $wo_id)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid wo_id format.']);
    exit;
}

// Alias harus ada di daftar (bukan teks bebas dari browser).
$vendor = wo_vendor_find($alias);
if (!$vendor) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Vendor alias is not in the vendor list.']);
    exit;
}

$stmtSel = mysqli_prepare($conn_mysql,
    "SELECT status_approval, general_status, assign_vendor_date
     FROM contra_create_wo WHERE wo_id = ?"
);
if (!$stmtSel) {
    error_log('[assign_vendor] prepare(SELECT) failed: ' . mysqli_error($conn_mysql));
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
    echo json_encode(['success' => false, 'message' => 'Work Order must be Approved before assigning a vendor.']);
    exit;
}
if (($row['general_status'] ?? '') !== 'Waiting Vendor Assign') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'This Work Order is not in "Waiting Vendor Assign" status.']);
    exit;
}

// Compare-and-set: hanya sukses bila status masih 'Waiting Vendor Assign',
// jadi double-submit / dua admin bersamaan tidak saling menimpa.
$stmtUpd = mysqli_prepare($conn_mysql,
    "UPDATE contra_create_wo
     SET assign_vendor = ?,
         assign_vendor_date = NOW(),
         general_status = 'Assignment Vendor Done'
     WHERE wo_id = ?
       AND general_status = 'Waiting Vendor Assign'"
);
if (!$stmtUpd) {
    error_log('[assign_vendor] prepare(UPDATE) failed: ' . mysqli_error($conn_mysql));
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again or contact admin.']);
    exit;
}
mysqli_stmt_bind_param($stmtUpd, 'ss', $vendor['alias'], $wo_id);
if (!mysqli_stmt_execute($stmtUpd)) {
    error_log('[assign_vendor] execute(UPDATE) failed: ' . mysqli_stmt_error($stmtUpd));
    mysqli_stmt_close($stmtUpd);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update the database. Please try again or contact admin.']);
    exit;
}
$affected = mysqli_stmt_affected_rows($stmtUpd);
mysqli_stmt_close($stmtUpd);

if ($affected < 1) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Status changed before the vendor was assigned. Please refresh and try again.']);
    exit;
}

echo json_encode([
    'success'       => true,
    'message'       => 'Vendor ' . $vendor['alias'] . ' assigned to ' . $wo_id . '.',
    'wo_id'         => $wo_id,
    'general_status' => 'Assignment Vendor Done',
    'assign_vendor' => $vendor['alias'],
    'vendor_name'   => $vendor['name'],
]);
