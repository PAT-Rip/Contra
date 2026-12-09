<?php
// ──────────────────────────────────────────────────────────────────────────────
//  API Get Options — RBL
//  GET /API/rbl_get_options.php?type=cluster|fdt|pid
//                               [&cluster_id=...] [&fdt_id=...] [&pid=...]
//
//  Kriteria row yang masuk opsi mengikuti branch di bawah (Branch A juga
//  menerima status_be_fd = Activity Cancelled selama status_be_lm = Teco Done).
//
//  BRANCH PER ROW:
//    A  vendor = contractor_lm = contractor_feeder (sama semua)
//         Syarat : status_be_lm = Teco Done AND
//                  (status_be_fd = Teco Done OR status_be_fd = Activity Cancelled)
//         PID    : pid_lm
//
//    B  vendor = contractor_lm  (feeder beda/NULL)
//         Syarat : status_be_lm = Teco Done
//         PID    : pid_lm
//
//    C  vendor = contractor_feeder  (lm beda/NULL)
//         Syarat : status_be_fd = Teco Done
//         PID    : pid_feeder
// ──────────────────────────────────────────────────────────────────────────────
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (RBL)') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session invalid']);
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
    echo json_encode(['success' => false, 'message' => 'Invalid type']);
    exit;
}

$col = $allowedTypes[$type];

// Teco Done constant
define('TECO_DONE', 'Teco Done');
define('ATP_APPROVED', '01. ATP Approved');
define('ACTIVITY_CANCELLED', 'Activity Cancelled');

// ══════════════════════════════════════════════════════════════════════════════
//  SELECT val — kolom yang ditampilkan ke dropdown
//
//  Untuk PID:
//    Branch A (vendor = lm = fd) → pid_lm
//    Branch B (vendor = lm)      → pid_lm
//    Branch C (vendor = fd)      → pid_feeder
//
//  Untuk cluster_id / fdt_id:
//    Nilai kolom fisik sama di semua branch, tetap difilter oleh branch
// ══════════════════════════════════════════════════════════════════════════════

if ($col === 'pid') {
    $select_val = "
        CASE
            WHEN b.contractor_lm = ? AND b.contractor_feeder = ?
                THEN b.pid_lm
            WHEN b.contractor_lm = ? AND COALESCE(b.contractor_feeder,'') != ?
                THEN b.pid_lm
            WHEN b.contractor_feeder = ? AND COALESCE(b.contractor_lm,'') != ?
                THEN b.pid_feeder
            ELSE NULL
        END AS val
    ";
    $select_types  = 'ssssss';
    $select_params = [$vendor, $vendor, $vendor, $vendor, $vendor, $vendor];
} else {
    $select_val = "
        CASE
            WHEN b.contractor_lm = ? AND b.contractor_feeder = ?
                THEN b.`$col`
            WHEN b.contractor_lm = ? AND COALESCE(b.contractor_feeder,'') != ?
                THEN b.`$col`
            WHEN b.contractor_feeder = ? AND COALESCE(b.contractor_lm,'') != ?
                THEN b.`$col`
            ELSE NULL
        END AS val
    ";
    $select_types  = 'ssssss';
    $select_params = [$vendor, $vendor, $vendor, $vendor, $vendor, $vendor];
}

// ══════════════════════════════════════════════════════════════════════════════
//  WHERE branch — baris lolos jika masuk salah satu branch DAN memenuhi syarat
//
//  Branch A (same vendor): status_be_lm = Teco Done AND
//                          (status_be_fd = Teco Done OR Activity Cancelled)
//  Branch B (lm only)    : status_be_lm = Teco Done
//  Branch C (fd only)    : status_be_fd = Teco Done
// ══════════════════════════════════════════════════════════════════════════════

// ══════════════════════════════════════════════════════════════════════════════
//  JOIN & WHERE branch
//  Branch A & B → LEFT JOIN contra_rbl_baut_list_lm ON cluster_id, cek no_baut NULL
//  Branch C     → LEFT JOIN contra_rbl_baut_list_fd  ON cluster_id, cek no_baut NULL
//
//  Karena MySQL tidak bisa CASE di JOIN secara dinamis, kita gabung keduanya
//  sekaligus dan pilih kolom yang relevan di WHERE via CASE.
// ══════════════════════════════════════════════════════════════════════════════

$where_branch = "
    CASE
        WHEN b.contractor_lm = ? AND b.contractor_feeder = ?
            THEN (
                b.status_be_lm = ?
                AND (
                    b.pid_feeder IN (?, ?)
                    OR b.status_be_fd = ?
                    OR b.status_be_fd = ?
                )
                AND (
                    b.status_doc_atp_lm != ?
                    OR (b.status_be_fd != ? AND b.status_doc_atp_fd != ?)
                )
                AND (lm.no_baut IS NULL OR lm.no_baut = '' OR lm.no_baut = '0')
            )
        WHEN b.contractor_lm = ? AND COALESCE(b.contractor_feeder,'') != ?
            THEN (
                b.status_be_lm = ?
                AND b.status_doc_atp_lm != ?
                AND (lm.no_baut IS NULL OR lm.no_baut = '' OR lm.no_baut = '0')
            )
        WHEN b.contractor_feeder = ? AND COALESCE(b.contractor_lm,'') != ?
            THEN (
                b.status_be_fd = ?
                AND b.status_doc_atp_fd != ?
                AND (fd.no_baut IS NULL OR fd.no_baut = '' OR fd.no_baut = '0')
            )
        ELSE FALSE
    END
";
$where_types  = 'ssssssssss' . 'ssss' . 'ssss';
$where_params = [
    $vendor, $vendor, TECO_DONE, 'No Need', 'Not Found', TECO_DONE, ACTIVITY_CANCELLED, ATP_APPROVED, ACTIVITY_CANCELLED, ATP_APPROVED,
    $vendor, $vendor, TECO_DONE, ATP_APPROVED,
    $vendor, $vendor, TECO_DONE, ATP_APPROVED,
];

// ── Filter cascade opsional: cluster → fdt → pid ──────────────────────────────
$extra_where  = '';
$extra_types  = '';
$extra_params = [];

if ($cluster_id !== '' && $col !== 'cluster_id') {
    $extra_where   .= ' AND b.cluster_id = ?';
    $extra_params[] = $cluster_id;
    $extra_types   .= 's';
}
if ($fdt_id !== '' && $col !== 'fdt_id') {
    $extra_where   .= ' AND b.fdt_id = ?';
    $extra_params[] = $fdt_id;
    $extra_types   .= 's';
}
if ($pid !== '' && $col !== 'pid') {
    $extra_where   .= ' AND (b.pid_lm = ? OR b.pid_feeder = ?)';
    $extra_params[] = $pid;
    $extra_params[] = $pid;
    $extra_types   .= 'ss';
}

// ── Rakit query final ──────────────────────────────────────────────────────────
$sql = "
    SELECT DISTINCT val
    FROM (
        SELECT $select_val
        FROM   rbl_bast b
        LEFT JOIN contra_rbl_baut_list_lm lm ON lm.cluster_id = b.cluster_id
        LEFT JOIN contra_rbl_baut_list_fd fd  ON fd.cluster_id  = b.cluster_id
        WHERE  ($where_branch)
          $extra_where
    ) AS filtered
    WHERE val IS NOT NULL AND val != ''
    ORDER BY val ASC
";

// ── Rakit bind params ──────────────────────────────────────────────────────────
$bind_types  = $select_types . $where_types . $extra_types;
$bind_params = array_merge($select_params, $where_params, $extra_params);

// ── Sanity check ───────────────────────────────────────────────────────────────
$placeholder_count = substr_count($sql, '?');
if ($placeholder_count !== count($bind_params)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Bind param mismatch.',
        '_debug'  => [
            'placeholders' => $placeholder_count,
            'params_count' => count($bind_params),
            'bind_types'   => $bind_types,
        ],
    ]);
    exit;
}

// ── Eksekusi ───────────────────────────────────────────────────────────────────
$stmt = mysqli_prepare($conn_mysql, $sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

mysqli_stmt_bind_param($stmt, $bind_types, ...$bind_params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Execute failed: ' . mysqli_error($conn_mysql)]);
    mysqli_stmt_close($stmt);
    exit;
}

$options = [];
while ($row = mysqli_fetch_assoc($result)) {
    $val = $row['val'] ?? '';
    if ($val !== '') $options[] = $val;
}
mysqli_stmt_close($stmt);

$options = array_values(array_unique($options));
sort($options);

echo json_encode([
    'success' => true,
    'type'    => $type,
    'options' => $options,
    'count'   => count($options),
]);

mysqli_close($conn_mysql);
exit;