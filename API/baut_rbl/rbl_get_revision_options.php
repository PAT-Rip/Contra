<?php
// ──────────────────────────────────────────────────────────────────────────────
//  API Get Revision Options — RBL
//  GET /API/baut_rbl/rbl_get_revision_options.php?type=cluster|fdt|pid
//                                                  [&cluster_id=...] [&fdt_id=...] [&pid=...]
//
//  Menampilkan cluster yang berstatus BAUT HP Revision:
//    - Dari contra_rbl_baut_list_lm (lastmile): no_baut ada & total_hp != hp_final rbl_bast
//    - Dari contra_rbl_baut_list_fd  (feeder)  : no_baut ada & total_hp != hp_final rbl_bast
//
//  Filter vendor: contractor_lm ATAU contractor_feeder = session vendor
// ──────────────────────────────────────────────────────────────────────────────
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'], 'BAUT (RBL)')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

if (mysqli_connect_errno()) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}

$vendor     = $_SESSION['vendor'] ?? '';
$type       = trim($_GET['type']       ?? '');
$cluster_id = trim($_GET['cluster_id'] ?? '');
$fdt_id     = trim($_GET['fdt_id']     ?? '');
$pid        = trim($_GET['pid']        ?? '');

if ($vendor === '') {
    echo json_encode(['success' => false, 'message' => 'Vendor not found in session.']);
    exit;
}

$v = mysqli_real_escape_string($conn_mysql, $vendor);

// ── Kondisi HP Revision untuk LM ─────────────────────────────────────────────
// no_baut sudah ada di contra_rbl_baut_list_lm & total_hp mismatch dengan hp_final rbl_bast
$LM_REVISION_JOIN = "
    LEFT JOIN (
        SELECT cluster_id, no_baut, total_hp
        FROM contra_rbl_baut_list_lm
        WHERE (cluster_id, COALESCE(revision_date, created)) IN (
            SELECT cluster_id, MAX(COALESCE(revision_date, created))
            FROM contra_rbl_baut_list_lm
            GROUP BY cluster_id
        )
    ) lm ON lm.cluster_id = b.cluster_id
";
$LM_REVISION_COND = "
    (b.contractor_lm = '{$v}' OR b.contractor_feeder = '{$v}')
    AND lm.no_baut IS NOT NULL AND lm.no_baut != '' AND lm.no_baut != '0'
    AND lm.total_hp IS NOT NULL
    AND b.hp_final IS NOT NULL
    AND lm.total_hp != b.hp_final
";

// ── Kondisi HP Revision untuk FD ─────────────────────────────────────────────
// no_baut sudah ada di contra_rbl_baut_list_fd & total_hp mismatch dengan hp_final rbl_bast
$FD_REVISION_JOIN = "
    LEFT JOIN (
        SELECT cluster_id, no_baut, total_hp
        FROM contra_rbl_baut_list_fd
        WHERE (cluster_id, COALESCE(revision_date, created)) IN (
            SELECT cluster_id, MAX(COALESCE(revision_date, created))
            FROM contra_rbl_baut_list_fd
            GROUP BY cluster_id
        )
    ) fd ON fd.cluster_id = b.cluster_id
";
$FD_REVISION_COND = "
    (b.contractor_lm = '{$v}' OR b.contractor_feeder = '{$v}')
    AND fd.no_baut IS NOT NULL AND fd.no_baut != '' AND fd.no_baut != '0'
    AND fd.total_hp IS NOT NULL
    AND b.hp_final IS NOT NULL
    AND fd.total_hp != b.hp_final
";

// ── Filter cascade opsional ───────────────────────────────────────────────────
$extra = [];
if ($cluster_id !== '' && $type !== 'cluster') {
    $extra[] = "b.cluster_id = '" . mysqli_real_escape_string($conn_mysql, $cluster_id) . "'";
}
if ($fdt_id !== '' && $type !== 'fdt') {
    $extra[] = "b.fdt_id = '" . mysqli_real_escape_string($conn_mysql, $fdt_id) . "'";
}
if ($pid !== '' && $type !== 'pid') {
    $extra[] = "(b.pid_lm = '" . mysqli_real_escape_string($conn_mysql, $pid) . "'"
             . " OR b.pid_feeder = '" . mysqli_real_escape_string($conn_mysql, $pid) . "')";
}
$extra_where = $extra ? (' AND ' . implode(' AND ', $extra)) : '';

// ── Kolom yang di-SELECT tergantung type ─────────────────────────────────────
switch ($type) {
    case 'cluster': $col = 'b.cluster_id';  break;
    case 'fdt':     $col = 'b.fdt_id';      break;
    case 'pid':
        // PID: ambil dari pid_lm untuk LM revision, pid_feeder untuk FD revision
        // Gabung keduanya via UNION
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid type.']);
        exit;
}

if ($type === 'pid') {
    // Khusus PID: gabung pid_lm dari LM revision + pid_feeder dari FD revision
    $sql = "
        SELECT DISTINCT val FROM (
            SELECT b.pid_lm AS val
            FROM rbl_bast b
            {$LM_REVISION_JOIN}
            WHERE ({$LM_REVISION_COND}) {$extra_where}
            AND b.pid_lm IS NOT NULL AND b.pid_lm != ''

            UNION

            SELECT b.pid_feeder AS val
            FROM rbl_bast b
            {$FD_REVISION_JOIN}
            WHERE ({$FD_REVISION_COND}) {$extra_where}
            AND b.pid_feeder IS NOT NULL AND b.pid_feeder != ''
        ) AS combined
        WHERE val IS NOT NULL AND val != ''
        ORDER BY val ASC
    ";
} else {
    // cluster_id & fdt_id: gabung dari LM revision + FD revision
    $sql = "
        SELECT DISTINCT {$col} AS val
        FROM rbl_bast b
        {$LM_REVISION_JOIN}
        WHERE ({$LM_REVISION_COND}) {$extra_where}

        UNION

        SELECT DISTINCT {$col} AS val
        FROM rbl_bast b
        {$FD_REVISION_JOIN}
        WHERE ({$FD_REVISION_COND}) {$extra_where}

        ORDER BY val ASC
    ";
}

$result = mysqli_query($conn_mysql, $sql);
if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

$options = [];
while ($row = mysqli_fetch_assoc($result)) {
    $val = $row['val'] ?? '';
    if ($val !== '' && $val !== null) $options[] = $val;
}

$options = array_values(array_unique($options));
sort($options);

echo json_encode([
    'success' => true,
    'type'    => $type,
    'options' => $options,
    'count'   => count($options),
]);

mysqli_close($conn_mysql);