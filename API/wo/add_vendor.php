<?php
// wo_api.php?action=add_vendor (POST JSON {alias, name}) — tambah vendor baru ke dropdown.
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

[$ok, $msg, $vendor] = wo_vendor_add((string) ($body['alias'] ?? ''), (string) ($body['name'] ?? ''));
if (!$ok) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

echo json_encode(['success' => true, 'message' => $msg, 'vendor' => $vendor, 'data' => wo_vendor_all()]);
