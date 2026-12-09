<?php
// ──────────────────────────────────────────────
//  API Get BAUT Data — GET /API/get_baut_data.php
// ──────────────────────────────────────────────
ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

header('Content-Type: application/json');

// Session guard
if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (B2S)') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

$cluster_id = trim($_GET['cluster_id'] ?? '');
$fdt_id     = trim($_GET['fdt_id']     ?? '');
$pid        = trim($_GET['pid']        ?? '');
$vendor     = $_SESSION['vendor'];

if (!$cluster_id || !$fdt_id || !$pid) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing parameters.']);
    exit;
}

$stmt = mysqli_prepare($conn_mysql, "
    SELECT
        m.sufix_permit  AS permit_id,
        b.cluster_id,
        b.cluster_name,
        b.fdt_id,
        m.olt_id,
        b.city,
        b.region,
        b.contractor_lm,
        b.pid,
        b.hp_regular,
        b.hp_small_alley,
        b.flagging_area_type,
        b.general_status_lm_and_feeder,
        b.complete_strand,
        b.status_abd_feeder
    FROM bast_b2s b
    LEFT JOIN master_isp m ON m.cluster_id = b.cluster_id
    WHERE b.cluster_id    = ?
      AND b.fdt_id        = ?
      AND b.pid           = ?
      AND b.contractor_lm = ?
      AND b.status_be IN (          
          'Teco Done'
      )
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, 'ssss', $cluster_id, $fdt_id, $pid, $vendor);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row    = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode([
        'success' => false,
        'message' => 'Project not found.',
        '_debug'  => [
            'cluster_id' => $cluster_id,
            'fdt_id'     => $fdt_id,
            'pid'        => $pid,
            'vendor'     => $vendor,
        ],
    ]);
    exit;
}

// ── Tentukan HP yang dipakai berdasarkan flagging_area_type
$flagging_area_type = trim($row['flagging_area_type'] ?? '');
$is_small_alley     = ($flagging_area_type === 'NRO B2S Small Alley (Add Splitter)');
$hp_project         = $is_small_alley
    ? (int)($row['hp_small_alley'] ?? 0)
    : (int)($row['hp_regular']     ?? 0);
$hp_label           = $is_small_alley ? 'HP Small Alley' : 'HP Regular';

// ── Requirements check
$req_status = trim($row['general_status_lm_and_feeder'] ?? '') === '01.a. Construction Done (Doc Completed)';
$req_strand = strtolower(trim($row['complete_strand']   ?? '')) === 'done';
$abd_val    = strtolower(trim($row['status_abd_feeder'] ?? ''));
$req_abd    = in_array($abd_val, ['4. doc complete', '5. no need doc feeder'], true);
$can_create = $req_status && $req_strand && $req_abd;

// Display value for ABD — show 'Approved' when passed
$abd_display = $req_abd
    ? 'ABD Feeder: Approved'
    : 'ABD Feeder: ' . ($row['status_abd_feeder'] ?? '-');

$requirements = [
    [
        'label'         => 'General Status LM Feeder: 01.a. Construction Done (Doc Completed)',
        'display_value' => 'General Status LM Feeder: ' . ($row['general_status_lm_and_feeder'] ?? '-'),
        'passed'        => $req_status,
        'current'       => $row['general_status_lm_and_feeder'] ?? '-',
        'error_msg'     => 'Project still not done. Current: ' . ($row['general_status_lm_and_feeder'] ?? '-'),
    ],
    [
        'label'         => 'Strand: Done',
        'display_value' => 'Strand: ' . ($row['complete_strand'] ?? '-'),
        'passed'        => $req_strand,
        'current'       => $row['complete_strand'] ?? '-',
        'error_msg'     => 'Strand not Done. Current: ' . ($row['complete_strand'] ?? '-'),
    ],
    [
        'label'         => 'ABD Feeder: Approved',
        'display_value' => $abd_display,
        'passed'        => $req_abd,
        'current'       => $row['status_abd_feeder'] ?? '-',
        'error_msg'     => 'ABD Feeder Not Approved yet. Current: ' . ($row['status_abd_feeder'] ?? '-'),
    ],
];

echo json_encode([
    'success'      => true,
    'data'         => [
        'permit_id'          => $row['permit_id']          ?? '-',
        'cluster_id'         => $row['cluster_id']         ?? '-',
        'cluster_name'       => $row['cluster_name']       ?? '-',
        'fdt_id'             => $row['fdt_id']             ?? '-',
        'olt_id'             => $row['olt_id']             ?? '-',
        'city'               => $row['city']               ?? '-',
        'region'             => $row['region']             ?? '-',
        'contractor_lm'      => $row['contractor_lm']      ?? '-',
        'pid'                => $row['pid']                ?? '-',
        'hp_regular'         => $row['hp_regular']         ?? '0',
        'hp_small_alley'     => $row['hp_small_alley']     ?? '0',
        'hp_project'         => (string) $hp_project,
        'hp_label'           => $hp_label,
        'flagging_area_type' => $flagging_area_type,
        'is_small_alley'     => $is_small_alley,
        'created'            => date('d F Y'),
    ],
    'can_create'   => $can_create,
    'requirements' => $requirements,
]);

mysqli_close($conn_mysql);