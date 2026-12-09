<?php
// ──────────────────────────────────────────────
//  API Get Options — GET /API/get_options.php
// ──────────────────────────────────────────────
ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (B2S)') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session invalid.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

$vendor     = $_SESSION['vendor'];
$type       = trim($_GET['type']       ?? '');
$cluster_id = trim($_GET['cluster_id'] ?? '');
$fdt_id     = trim($_GET['fdt_id']     ?? '');
$pid        = trim($_GET['pid']        ?? '');

$allowedTypes = ['cluster' => 'cluster_id', 'fdt' => 'fdt_id', 'pid' => 'pid'];
if (!isset($allowedTypes[$type])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid type.']);
    exit;
}

$col = $allowedTypes[$type];

$conditions = [
    'b.contractor_lm = ?',    
    // Hanya tampilkan data yang no_baut di contra_baut_list masih NULL atau kosong
    "(cbl.no_baut IS NULL OR cbl.no_baut = '')",
    // Exclude yang sudah ATP Approved
    "(b.status_atp_approval IS NULL OR b.status_atp_approval != '01. ATP Approved')",
];
$params = [$vendor];
$types  = 's';

if ($cluster_id !== '' && $col !== 'cluster_id') {
    $conditions[] = 'b.cluster_id = ?'; $params[] = $cluster_id; $types .= 's';
}
if ($fdt_id !== '' && $col !== 'fdt_id') {
    $conditions[] = 'b.fdt_id = ?'; $params[] = $fdt_id; $types .= 's';
}
if ($pid !== '' && $col !== 'pid') {
    $conditions[] = 'b.pid = ?'; $params[] = $pid; $types .= 's';
}

$conditions[] = "b.`$col` IS NOT NULL AND b.`$col` != ''";

$where = implode(' AND ', $conditions);
$sql   = "
    SELECT DISTINCT b.`$col`
    FROM bast_b2s b
    LEFT JOIN contra_baut_list cbl ON cbl.cluster_id = b.cluster_id
    WHERE $where AND status_be = 'Teco Done'
    ORDER BY b.`$col` ASC
";

$stmt = mysqli_prepare($conn_mysql, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result  = mysqli_stmt_get_result($stmt);
$options = [];

while ($row = mysqli_fetch_assoc($result)) {
    $options[] = $row[$col];
}
mysqli_stmt_close($stmt);

echo json_encode([
    'success' => true,
    'type'    => $type,
    'options' => $options,
    'count'   => count($options),
]);

mysqli_close($conn_mysql);