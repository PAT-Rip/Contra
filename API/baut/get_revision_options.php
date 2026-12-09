<?php
// ──────────────────────────────────────────────
//  API Get Revision Options (only BAUT HP Revision clusters)
//  GET /API/baut/get_revision_options.php?type=cluster|fdt|pid
//       &cluster_id=...&fdt_id=...
// ──────────────────────────────────────────────
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'], 'BAUT (B2S)')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

if (mysqli_connect_errno()) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

$vendor      = $_SESSION['vendor'] ?? '';
$type        = trim($_GET['type']       ?? '');
$cluster_id  = trim($_GET['cluster_id'] ?? '');
$fdt_id      = trim($_GET['fdt_id']     ?? '');
$pid         = trim($_GET['pid']        ?? '');

if ($vendor === '') {
    echo json_encode(['success' => false, 'message' => 'Vendor not found in session.']);
    exit;
}

$vendor_esc = mysqli_real_escape_string($conn_mysql, $vendor);

// ── JOIN konsisten dengan get_summary_detail_vendor.php ──
// Ambil row contra_baut_list dengan revision_date = MAX (NULL-safe <=>)
// sehingga kalkulasi HP mismatch selalu mengacu pada row yang sama
$HP_REVISION_JOIN = "
    LEFT JOIN contra_baut_list b ON b.cluster_id = a.cluster_id
        AND b.revision_date <=> (
            SELECT MAX(cb.revision_date)
            FROM contra_baut_list cb
            WHERE cb.cluster_id = a.cluster_id
        )
";

// ── HP Revision condition: no_baut not null + total_hp mismatch dengan hp_reference ──
$HP_REVISION_COND = "
    b.no_baut IS NOT NULL AND b.no_baut != ''
    AND b.total_hp IS NOT NULL
    AND (
        (
            a.flagging_area_type = 'NRO B2S Small Alley (Add Splitter)'
            AND a.hp_small_alley IS NOT NULL
            AND b.total_hp != a.hp_small_alley
        )
        OR
        (
            a.flagging_area_type != 'NRO B2S Small Alley (Add Splitter)'
            AND b.total_hp != a.hp_regular
        )
    )
";

$conditions = ["a.contractor_lm = '$vendor_esc'", "($HP_REVISION_COND)"];

if ($cluster_id !== '' && $type !== 'cluster') {
    $conditions[] = "a.cluster_id = '" . mysqli_real_escape_string($conn_mysql, $cluster_id) . "'";
}
if ($fdt_id !== '' && $type !== 'fdt') {
    $conditions[] = "a.fdt_id = '" . mysqli_real_escape_string($conn_mysql, $fdt_id) . "'";
}
if ($pid !== '' && $type !== 'pid') {
    $conditions[] = "a.pid = '" . mysqli_real_escape_string($conn_mysql, $pid) . "'";
}

$where = implode(' AND ', $conditions);

switch ($type) {
    case 'cluster':
        $sql = "SELECT DISTINCT a.cluster_id AS val
                FROM bast_b2s a $HP_REVISION_JOIN
                WHERE $where ORDER BY a.cluster_id ASC";
        break;
    case 'fdt':
        $sql = "SELECT DISTINCT a.fdt_id AS val
                FROM bast_b2s a $HP_REVISION_JOIN
                WHERE $where ORDER BY a.fdt_id ASC";
        break;
    case 'pid':
        $sql = "SELECT DISTINCT a.pid AS val
                FROM bast_b2s a $HP_REVISION_JOIN
                WHERE $where ORDER BY a.pid ASC";
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid type.']);
        exit;
}

$result = mysqli_query($conn_mysql, $sql);
if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

$options = [];
while ($row = mysqli_fetch_assoc($result)) {
    if ($row['val'] !== null && $row['val'] !== '') {
        $options[] = $row['val'];
    }
}

echo json_encode([
    'success' => true,
    'type'    => $type,
    'options' => $options,
    'count'   => count($options),
]);