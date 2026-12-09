<?php
// ──────────────────────────────────────────────
//  API Check Revision Cluster (BAUT HP Revision only)
//  POST /API/baut/check_revision_cluster.php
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

$body       = json_decode(file_get_contents('php://input'), true);
$cluster_id = trim($body['cluster_id'] ?? '');
$fdt_id     = trim($body['fdt_id']     ?? '');
$pid        = trim($body['pid']        ?? '');
$vendor     = $_SESSION['vendor'] ?? '';

if (!$cluster_id || !$fdt_id || !$pid) {
    echo json_encode(['success' => false, 'message' => 'Cluster ID, FDT ID, and PID are required.']);
    exit;
}

// ── JOIN konsisten dengan get_summary_detail_vendor.php ──
// Ambil row contra_baut_list dengan revision_date = MAX (NULL-safe <=>)
$stmt = mysqli_prepare($conn_mysql, "
    SELECT
        a.cluster_id, a.cluster_name, a.fdt_id, a.pid, a.city, a.region,
        a.contractor_lm, a.flagging_area_type, a.hp_regular, a.hp_small_alley,
        a.status_be, a.general_status_lm_and_feeder, a.status_atp_approval,
        a.complete_strand, a.status_abd_feeder, a.baut,
        b.no_baut, b.total_hp AS prev_total_hp, b.created AS baut_created,
        b.create_by AS baut_create_by, b.number AS baut_number,
        m.sufix_permit, m.olt_id, m.pid_lastmile, m.pid_feeder
    FROM bast_b2s a
    LEFT JOIN contra_baut_list b ON b.cluster_id = a.cluster_id
        AND b.revision_date <=> (
            SELECT MAX(cb.revision_date)
            FROM contra_baut_list cb
            WHERE cb.cluster_id = a.cluster_id
        )
    LEFT JOIN master_isp m ON m.cluster_id = a.cluster_id
    WHERE a.cluster_id = ? AND a.fdt_id = ? AND a.pid = ? AND a.contractor_lm = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, 'ssss', $cluster_id, $fdt_id, $pid, $vendor);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Cluster not found for your vendor.']);
    exit;
}

// Verify it IS actually HP Revision
$flagging_area  = trim($row['flagging_area_type'] ?? '');
$is_small_alley = ($flagging_area === 'NRO B2S Small Alley (Add Splitter)');
$hp_reference   = $is_small_alley ? $row['hp_small_alley'] : $row['hp_regular'];
$no_baut        = trim($row['no_baut'] ?? '');
$prev_total_hp  = $row['prev_total_hp'];

$no_baut_not_null = ($no_baut !== '');
$hp_mismatch = $no_baut_not_null
               && ($prev_total_hp !== null)
               && ($hp_reference !== null)
               && ((float)$prev_total_hp !== (float)$hp_reference);

if (!$hp_mismatch) {
    echo json_encode(['success' => false, 'message' => 'Cluster ini bukan berstatus BAUT HP Revision.']);
    exit;
}

echo json_encode([
    'success' => true,
    'data'    => [
        'permit_id'          => $row['sufix_permit']  ?? '-',
        'cluster_id'         => $row['cluster_id'],
        'cluster_name'       => $row['cluster_name']  ?? '-',
        'fdt_id'             => $row['fdt_id'],
        'olt_id'             => $row['olt_id']        ?? '-',
        'city'               => $row['city']          ?? '-',
        'region'             => $row['region']        ?? '-',
        'contractor_lm'      => $row['contractor_lm'] ?? '-',
        'pid'                => $row['pid'],
        'pid_lastmile'       => $row['pid_lastmile']  ?? '-',
        'pid_feeder'         => $row['pid_feeder']    ?? '-',
        'hp_regular'         => $row['hp_regular'],
        'hp_small_alley'     => $row['hp_small_alley'],
        'hp_project'         => $hp_reference,
        'hp_label'           => $is_small_alley ? 'HP Small Alley' : 'HP Regular',
        'is_small_alley'     => $is_small_alley,
        'no_baut'            => $no_baut,
        'prev_total_hp'      => $prev_total_hp,
        'baut_created'       => $row['baut_created']  ?? '-',
        'baut_create_by'     => $row['baut_create_by']?? '-',
        'baut_number'        => $row['baut_number']   ?? '-',
        'flagging_area_type' => $flagging_area,
    ],
]);