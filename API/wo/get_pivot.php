<?php
/*
 * Pivot untuk wo_approval & wo_status: HANYA contra_create_wo.
 */
$where = [];
$params = [];
$types = '';

function addMultiFilter($field, $raw, &$where, &$params, &$types, $colType = 's') {
    if (empty($raw)) return;
    $vals = array_filter(array_map('trim', explode(',', $raw)));
    if (empty($vals)) return;
    if (count($vals) === 1) {
        $where[] = $field . ' = ?';
        $params[] = reset($vals);
        $types .= $colType;
    } else {
        $placeholders = [];
        foreach ($vals as $v) {
            $placeholders[] = '?';
            $params[] = $v;
            $types .= $colType;
        }
        $where[] = $field . ' IN (' . implode(',', $placeholders) . ')';
    }
}

require __DIR__ . '/region_map.php';

if (!empty($_GET['wo_id'])) {
    $where[] = 'wo_id LIKE ?';
    $params[] = '%' . $_GET['wo_id'] . '%';
    $types .= 's';
}
if (!empty($_GET['node_id'])) {
    $where[] = 'node_id LIKE ?';
    $params[] = '%' . $_GET['node_id'] . '%';
    $types .= 's';
}
if (isset($_GET['project_name']) && trim($_GET['project_name']) !== '') {
    $where[] = 'project_name LIKE ?';
    $params[] = '%' . addcslashes(trim($_GET['project_name']), '\\%_') . '%';
    $types .= 's';
}
addMultiFilter('project_type', $_GET['project_type'] ?? '', $where, $params, $types);
addMultiFilter('flagging_area_type', $_GET['flagging_area_type'] ?? '', $where, $params, $types);
addMultiFilter('fishbone_type', $_GET['fishbone_type'] ?? '', $where, $params, $types);
addMultiFilter('assign_vendor', $_GET['assign_vendor'] ?? '', $where, $params, $types);
addMultiFilter('status_approval', $_GET['status_approval'] ?? '', $where, $params, $types);
addMultiFilter('city', $_GET['city'] ?? '', $where, $params, $types);
addMultiFilter('region', $_GET['region'] ?? '', $where, $params, $types);
addMultiFilter('project_category', $_GET['project_category'] ?? '', $where, $params, $types);
addMultiFilter('criteria', $_GET['criteria'] ?? '', $where, $params, $types);
if (!empty($_GET['general_status'])) {
    addMultiFilter('general_status', $_GET['general_status'], $where, $params, $types);
}
if (!empty($_GET['month_created'])) {
    $monthVals = array_filter(array_map('intval', explode(',', $_GET['month_created'])));
    if (!empty($monthVals)) {
        $placeholders = [];
        foreach ($monthVals as $mv) {
            $placeholders[] = '?';
            $params[] = $mv;
            $types .= 'i';
        }
        $where[] = 'MONTH(input_date) IN (' . implode(',', $placeholders) . ')';
    }
}

$regionExpr = regionValueExpr('city', "COALESCE(NULLIF(region, ''), '')");

$sql = "SELECT flagging_area_type, status_approval, COUNT(*) AS total
        FROM (
            SELECT
                CONVERT(wo_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS wo_id,
                CONVERT(node_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS node_id,
                CONVERT(project_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS project_name,
                CONVERT(project_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS project_type,
                CONVERT(flagging_area_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS flagging_area_type,
                CONVERT(fishbone_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS fishbone_type,
                CONVERT(assign_vendor USING utf8mb4) COLLATE utf8mb4_unicode_ci AS assign_vendor,
                CONVERT(status_approval USING utf8mb4) COLLATE utf8mb4_unicode_ci AS status_approval,
                CONVERT(city USING utf8mb4) COLLATE utf8mb4_unicode_ci AS city,
                CONVERT({$regionExpr} USING utf8mb4) COLLATE utf8mb4_unicode_ci AS region,
                CONVERT(category USING utf8mb4) COLLATE utf8mb4_unicode_ci AS category,
                CONVERT(category USING utf8mb4) COLLATE utf8mb4_unicode_ci AS criteria,
                CONVERT(CASE
                    WHEN decarbonization = 'Yes' THEN 'Decarbonization'
                    WHEN decarbonization = 'No'  THEN 'Not Decarbonization'
                    ELSE ''
                END USING utf8mb4) COLLATE utf8mb4_unicode_ci AS project_category,
                CONVERT(general_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS general_status,
                input_date
            FROM contra_create_wo
        ) AS combined";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= " GROUP BY flagging_area_type, status_approval ORDER BY flagging_area_type, status_approval";

$stmt = mysqli_prepare($conn_mysql, $sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Prepare error: ' . mysqli_error($conn_mysql)]);
    exit;
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$rows = [];
while ($r = $result->fetch_assoc()) {
    $rows[] = $r;
}

echo json_encode(['success' => true, 'data' => $rows]);
