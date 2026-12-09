<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (RBL)') {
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
        r.cluster_id,
        r.cluster_name,
        r.fdt_id,
        m.olt_id,
        m.sufix_permit,
        r.city,
        r.region,
        r.contractor_lm,
        r.contractor_feeder,
        r.pid_lm,
        r.pid_feeder,
        r.hp_final,
        r.general_status_lm_and_feeder,        
        r.strand_lm,
        r.strand_fd,
        r.status_be_lm,
        r.status_be_fd,
        r.abd_feeder AS status_abd_feeder,
        r.status_doc_atp_lm,
        r.status_doc_atp_fd
    FROM rbl_bast r
    LEFT JOIN master_rbl m ON m.cluster_id = r.cluster_id
    WHERE r.cluster_id = ?
      AND r.fdt_id     = ?
      AND (
        (r.pid_lm = ? AND r.contractor_lm = ? AND (r.status_doc_atp_lm = '05. NY Request ATP (SAP Completed)' OR r.baut_lm IS NULL OR r.baut_lm = ''))
        OR
        (r.pid_feeder = ? AND r.contractor_feeder = ? AND (r.status_doc_atp_fd = '05. NY Request ATP (SAP Completed)' OR r.baut_fd IS NULL OR r.baut_fd = ''))
      )
    LIMIT 1
");

$params = [$cluster_id, $fdt_id, $pid, $vendor, $pid, $vendor];
$types  = 'ssssss';
mysqli_stmt_bind_param($stmt, $types, ...$params);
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

$req_status = trim($row['general_status_lm_and_feeder'] ?? '') === '01.a. Construction Done (Doc Completed)';
$is_pid_lm   = strtolower(trim($row['pid_lm']    ?? '')) === strtolower($pid);
$is_pid_fd   = strtolower(trim($row['pid_feeder'] ?? '')) === strtolower($pid);

$vendor_lc = strtolower(trim($vendor));
$is_lm_vendor = strtolower(trim($row['contractor_lm'] ?? '')) === $vendor_lc;
$is_fd_vendor = strtolower(trim($row['contractor_feeder'] ?? '')) === $vendor_lc;
$is_both_vendor = $is_lm_vendor && $is_fd_vendor;

// ── Vendor branch: sama persis dengan logika di rbl_generate_doc.php ──────
// BRANCH A: vendor = LM & FD sekaligus  → 'both' (gunakan LM flow/template)
// BRANCH B: vendor = LM saja            → 'lm'
// BRANCH C: vendor = FD saja            → 'fd'
$vendor_branch = $is_both_vendor ? 'both' : ($is_lm_vendor ? 'lm' : 'fd');

$strand_value = '';
$strand_lm_done = strtolower(trim($row['strand_lm'] ?? '')) === 'done';
$strand_fd_done = strtolower(trim($row['strand_fd'] ?? '')) === 'done';

$be_lm = strtolower(trim($row['status_be_lm'] ?? ''));
$be_fd = strtolower(trim($row['status_be_fd'] ?? ''));
$fd_cancelled = in_array($be_fd, ['activity cancelled', 'activity canceled'], true);
$lm_only_strand = $is_both_vendor && $be_lm === 'teco done' && $fd_cancelled;

if ($lm_only_strand) {
    $req_strand = $strand_lm_done;
    $strand_value = $row['strand_lm'] ?? '';
} elseif ($is_both_vendor) {
    $req_strand = $strand_lm_done && $strand_fd_done;
    $strand_value = ($row['strand_lm'] ?? '-') . ' / ' . ($row['strand_fd'] ?? '-');
} elseif ($is_pid_lm) {
    $req_strand = $strand_lm_done;
    $strand_value = $row['strand_lm'] ?? '';
} elseif ($is_pid_fd) {
    $req_strand = $strand_fd_done;
    $strand_value = $row['strand_fd'] ?? '';
} else {
    $req_strand = false;
    $strand_value = '';
}
$abd_val    = strtolower(trim($row['status_abd_feeder'] ?? ''));
$req_abd    = in_array($abd_val, ['4. doc complete', '5. no need doc feeder'], true);
$can_create = $req_status && $req_strand && $req_abd;

$abd_display = $req_abd
    ? 'ABD Feeder: Approved'
    : 'ABD Feeder: ' . ($row['status_abd_feeder'] ?? '-');

$pid_lm     = $row['pid_lm']     ?? '-';
$pid_fd     = $row['pid_feeder'] ?? '-';
$pid_display = $pid_lm !== '-' && $pid_fd !== '-' ? "{$pid_lm} / {$pid_fd}" : ($pid_lm !== '-' ? $pid_lm : $pid_fd);

$contractor_lm    = $row['contractor_lm']     ?? '-';
$contractor_feeder = $row['contractor_feeder'] ?? '-';
$contractor_display = $contractor_lm !== '-' && $contractor_feeder !== '-' ? "{$contractor_lm} / {$contractor_feeder}" : ($contractor_lm !== '-' ? $contractor_lm : $contractor_feeder);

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
        'display_value' => 'Strand: ' . ($strand_value ?: '-'),
        'passed'        => $req_strand,
        'current'       => $strand_value ?: '-',
        'error_msg'     => $lm_only_strand
            ? 'Strand LM must be Done. Current: ' . ($strand_value ?: '-')
            : ($is_both_vendor
                ? 'Both strand_lm and strand_fd must be Done. Current: ' . ($strand_value ?: '-')
                : 'Strand not Done. Current: ' . ($strand_value ?: '-')),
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
        'permit_id'          => $row['sufix_permit']         ?? '-',
        'cluster_id'         => $row['cluster_id']           ?? '-',
        'cluster_name'       => $row['cluster_name']         ?? '-',
        'fdt_id'             => $row['fdt_id']               ?? '-',
        'olt_id'             => $row['olt_id']               ?? '-',
        'city'               => $row['city']                 ?? '-',
        'region'             => $row['region']               ?? '-',
        'contractor_lm'      => $contractor_display,
        // Raw individual fields — dipakai frontend untuk branch detection
        'contractor_lm_raw'  => trim($row['contractor_lm']     ?? ''),
        'contractor_feeder_raw' => trim($row['contractor_feeder'] ?? ''),
        'pid'                => $pid_display,
        'hp_final'           => $row['hp_final']              ?? '0',
        'created'            => date('d F Y'),
    ],
    'vendor_branch' => $vendor_branch,   // 'lm' | 'fd' | 'both'
    'can_create'   => $can_create,
    'requirements' => $requirements,
]);

mysqli_close($conn_mysql);