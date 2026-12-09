<?php
// wo_api.php?action=get_vendors — daftar vendor untuk dropdown Assign Vendor.
require_once __DIR__ . '/../../backend/approval_access.php';
require_once __DIR__ . '/vendor_list.php';

if (!is_vendor_assign_access($_SESSION['access'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. admin(PMO) / Super Admin access required.']);
    exit;
}

echo json_encode(['success' => true, 'data' => wo_vendor_all()]);
