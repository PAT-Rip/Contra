<?php
require_once __DIR__ . '/../../backend/approval_access.php';

header('Content-Type: application/json');

$access   = $_SESSION['access'] ?? '';
$username = $_SESSION['username'] ?? '';
$type     = $_GET['type'] ?? '';

switch ($type) {

    // ── Role approval (admin(PMO) / Super Admin): pending approvals for popup ──
    case 'pending_list':
        if (!is_approval_access($access)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }
        [$ptSql, $ptParams] = approval_project_type_sql($access);
        $stmt = mysqli_prepare($conn_mysql,
            "SELECT wo_id, node_id, project_name, input_date, remarks
             FROM contra_create_wo
             WHERE status_approval = 'Waiting for Approval' AND $ptSql
             ORDER BY input_date DESC"
        );
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error.']);
            exit;
        }
        if ($ptParams) {
            mysqli_stmt_bind_param($stmt, str_repeat('s', count($ptParams)), ...$ptParams);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => true, 'data' => $data, 'count' => count($data)]);
        break;

    // ── Role approval (admin(PMO) / Super Admin): count only for badge ──
    case 'pending_count':
        if (!is_approval_access($access)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }
        [$ptSql, $ptParams] = approval_project_type_sql($access);
        $stmt = mysqli_prepare($conn_mysql,
            "SELECT COUNT(*) AS total FROM contra_create_wo
             WHERE status_approval = 'Waiting for Approval' AND $ptSql"
        );
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error.']);
            exit;
        }
        if ($ptParams) {
            mysqli_stmt_bind_param($stmt, str_repeat('s', count($ptParams)), ...$ptParams);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        echo json_encode(['success' => true, 'count' => (int)($row['total'] ?? 0)]);
        break;

    // ── Admin (PMO): approved items awaiting assign ──
    case 'pmo_approved_list':
        if ($access !== 'admin(PMO)') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }
        $result = mysqli_query($conn_mysql,
            "SELECT wo_id, node_id, project_name, flagging_area_type, approved_date
             FROM contra_create_wo
             WHERE status_approval = 'Approved'
             ORDER BY approved_date DESC"
        );
        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data, 'count' => count($data)]);
        break;

    // ── Admin (PMO): count only for badge ──
    case 'pmo_approved_count':
        if ($access !== 'admin(PMO)') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }
        $result = mysqli_query($conn_mysql,
            "SELECT COUNT(*) AS total FROM contra_create_wo WHERE status_approval = 'Approved'"
        );
        $row = mysqli_fetch_assoc($result);
        echo json_encode(['success' => true, 'count' => (int)($row['total'] ?? 0)]);
        break;

    // ── Admin (Costing): approved WOs with vendor, awaiting PID ──
    case 'costing_vendor_list':
        if ($access !== 'admin(Costing)') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }
        $result = mysqli_query($conn_mysql,
            "SELECT wo_id, project_name, assign_vendor AS vendor, approved_date
             FROM contra_create_wo
             WHERE status_approval = 'Approved' AND assign_vendor IS NOT NULL AND assign_vendor != ''
             ORDER BY approved_date DESC"
        );
        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $row['message'] = 'Please assign PID for this Work Order.';
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data, 'count' => count($data)]);
        break;

    // ── Admin (Costing): count only for badge ──
    case 'costing_vendor_count':
        if ($access !== 'admin(Costing)') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }
        $result = mysqli_query($conn_mysql,
            "SELECT COUNT(*) AS total FROM contra_create_wo
             WHERE status_approval = 'Approved' AND assign_vendor IS NOT NULL AND assign_vendor != ''"
        );
        $row = mysqli_fetch_assoc($result);
        echo json_encode(['success' => true, 'count' => (int)($row['total'] ?? 0)]);
        break;

    // ── WO user: approved/rejected items for popup ──
    case 'wo_list':
        if (!str_contains($access, 'WO_ID')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }
        $result = mysqli_query($conn_mysql,
            "SELECT wo_id, node_id, project_name, flagging_area_type,
                    status_approval, approved_date, rejected_date,
                    reject_remark, decision_by
             FROM contra_create_wo
             WHERE status_approval IN ('Approved', 'Rejected')
             ORDER BY COALESCE(approved_date, rejected_date) DESC"
        );
        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data, 'count' => count($data)]);
        break;

    // ── WO user: count + recent changes for badge ──
    case 'wo_changes':
        if (!str_contains($access, 'WO_ID')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit;
        }
        $result = mysqli_query($conn_mysql,
            "SELECT wo_id, project_name, status_approval
             FROM contra_create_wo
             WHERE status_approval IN ('Approved', 'Rejected')
               AND COALESCE(approved_date, rejected_date) >= CURDATE() - INTERVAL 30 DAY
             ORDER BY COALESCE(approved_date, rejected_date) DESC"
        );
        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data, 'count' => count($data)]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unknown type.']);
}