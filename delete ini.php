<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (RBL)') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Session invalid. Please login again.',
        '_debug'  => [
            'user_id' => $_SESSION['user_id'] ?? 'EMPTY',
            'access'  => $_SESSION['access']  ?? 'EMPTY',
            'vendor'  => $_SESSION['vendor']  ?? 'EMPTY',
        ],
    ]);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

$body       = json_decode(file_get_contents('php://input'), true);
$cluster_id = trim($body['cluster_id'] ?? '');
$fdt_id     = trim($body['fdt_id']     ?? '');
$pid        = trim($body['pid']        ?? '');
$vendor     = $_SESSION['vendor'];

if ($cluster_id === '' || $fdt_id === '' || $pid === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Cluster ID, FDT ID, and PID are required.']);
    exit;
}

// ── Cari row yang cocok dengan cluster+fdt+pid (bisa di pid_lm atau pid_feeder) ──
$check_stmt = mysqli_prepare($conn_mysql,
    "SELECT contractor_lm, contractor_feeder FROM rbl_bast
     WHERE cluster_id = ? AND fdt_id = ? AND (pid_lm = ? OR pid_feeder = ?) LIMIT 1"
);
mysqli_stmt_bind_param($check_stmt, 'ssss', $cluster_id, $fdt_id, $pid, $pid);
mysqli_stmt_execute($check_stmt);
$check_row = mysqli_fetch_assoc(mysqli_stmt_get_result($check_stmt));
mysqli_stmt_close($check_stmt);

if (!$check_row) {
    echo json_encode(['success' => false, 'message' => 'Data not found.']);
    exit;
}

$vendor_lc    = strtolower(trim($vendor));
$is_lm_vendor = $vendor_lc === strtolower(trim($check_row['contractor_lm']));
$is_fd_vendor = $vendor_lc === strtolower(trim($check_row['contractor_feeder']));

// same_vendor = vendor adalah LM sekaligus Feeder pada row yang sama
$is_same_vendor = $is_lm_vendor && $is_fd_vendor;

// ── Pilih query validasi sesuai peran vendor ─────────────────────────────────
// Aturan:
//   same vendor → cek pid_lm, KEDUANYA status harus completed, salah satu baut masih NULL
//   hanya LM    → cek pid_lm, status_doc_atp_lm harus completed, baut_lm masih NULL
//   hanya FD    → cek pid_feeder, status_doc_atp_fd harus completed, baut_fd masih NULL

if ($is_same_vendor) {
    $stmt = mysqli_prepare($conn_mysql,
        "SELECT cluster_id, contractor_lm, contractor_feeder
         FROM rbl_bast
         WHERE cluster_id = ? AND fdt_id = ?
           AND pid_lm = ?
           AND contractor_lm = ?
           AND contractor_feeder = ?
           AND status_doc_atp_lm = '05. NY Request ATP (SAP Completed)'
           AND status_doc_atp_fd = '05. NY Request ATP (SAP Completed)'
           AND (baut_lm IS NULL OR baut_fd IS NULL)
         LIMIT 1"
    );
    $params = [$cluster_id, $fdt_id, $pid, $vendor, $vendor];
    $types  = 'sssss';

} elseif ($is_lm_vendor) {
    $stmt = mysqli_prepare($conn_mysql,
        "SELECT cluster_id, contractor_lm, contractor_feeder
         FROM rbl_bast
         WHERE cluster_id = ? AND fdt_id = ?
           AND pid_lm = ?
           AND contractor_lm = ?
           AND status_doc_atp_lm = '05. NY Request ATP (SAP Completed)'
           AND baut_lm IS NULL
         LIMIT 1"
    );
    $params = [$cluster_id, $fdt_id, $pid, $vendor];
    $types  = 'ssss';

} elseif ($is_fd_vendor) {
    $stmt = mysqli_prepare($conn_mysql,
        "SELECT cluster_id, contractor_lm, contractor_feeder
         FROM rbl_bast
         WHERE cluster_id = ? AND fdt_id = ?
           AND pid_feeder = ?
           AND contractor_feeder = ?
           AND status_doc_atp_fd = '05. NY Request ATP (SAP Completed)'
           AND baut_fd IS NULL
         LIMIT 1"
    );
    $params = [$cluster_id, $fdt_id, $pid, $vendor];
    $types  = 'ssss';

} else {
    echo json_encode(['success' => false, 'message' => 'Vendor tidak cocok dengan contractor.']);
    exit;
}

mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row    = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode([
        'success' => false,
        'message' => 'Data tidak ditemukan atau syarat belum terpenuhi (status ATP / baut sudah terisi).',
        '_debug'  => [
            'cluster_id'     => $cluster_id,
            'fdt_id'         => $fdt_id,
            'pid'            => $pid,
            'vendor'         => $vendor,
            'is_lm_vendor'   => $is_lm_vendor,
            'is_fd_vendor'   => $is_fd_vendor,
            'is_same_vendor' => $is_same_vendor,
        ],
    ]);
    exit;
}

$_SESSION['cluster_id'] = $cluster_id;
$_SESSION['fdt_id']     = $fdt_id;
$_SESSION['pid']        = $pid;

echo json_encode([
    'success'    => true,
    'cluster_id' => $cluster_id,
    'fdt_id'     => $fdt_id,
    'pid'        => $pid,
]);

mysqli_close($conn_mysql);












<?php
// ──────────────────────────────────────────────────────────────────────────────
//  API Get Options — RBL
//  GET /API/rbl_get_options.php?type=cluster|fdt|pid
//                               [&cluster_id=...] [&fdt_id=...] [&pid=...]
// ──────────────────────────────────────────────────────────────────────────────
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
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

// ══════════════════════════════════════════════════════════════════════════════
//  LOGIKA BRANCH (dievaluasi per-row via UNION)
//
//  BRANCH A — vendor = contractor_lm  DAN  vendor = contractor_feeder (sama)
//    Syarat  : status_doc_atp_lm = '05...' AND status_doc_atp_fd = '05...'
//              AND baut_lm IS NULL AND baut_fd IS NULL
//    PID     : pid_lm  (feeder tidak ditampilkan karena vendor sama)
//
//  BRANCH B — vendor = contractor_lm  SAJA  (feeder berbeda / NULL)
//    Syarat  : status_doc_atp_lm = '05...' AND baut_lm IS NULL
//    PID     : pid_lm
//
//  BRANCH C — vendor = contractor_feeder  SAJA  (lm berbeda / NULL)
//    Syarat  : status_doc_atp_fd = '05...' AND baut_fd IS NULL
//    PID     : pid_feeder
//
//  Catatan:
//  - "contractor_feeder != vendor" harus mencakup NULL  → pakai COALESCE
//  - cluster_id / fdt_id kolom fisiknya sama di semua branch (tidak double)
// ══════════════════════════════════════════════════════════════════════════════

define('STATUS_05', "05. NY Request ATP (SAP Completed)");

// ── Kolom SELECT per branch ───────────────────────────────────────────────────
if ($col === 'pid') {
    $select_lm = 'pid_lm     AS val';   // Branch A & B
    $select_fd = 'pid_feeder AS val';   // Branch C
} else {
    $select_lm = "`$col` AS val";
    $select_fd = "`$col` AS val";
}

// ── Filter opsional (cascade): cluster → fdt → pid ───────────────────────────
//    Diterapkan ke SEMUA branch; untuk Branch C, pid filter pakai pid_feeder.
$extra_lm_where  = '';
$extra_fd_where  = '';
$extra_lm_params = [];
$extra_fd_params = [];
$extra_lm_types  = '';
$extra_fd_types  = '';

if ($cluster_id !== '' && $col !== 'cluster_id') {
    $extra_lm_where  .= ' AND cluster_id = ?';
    $extra_fd_where  .= ' AND cluster_id = ?';
    $extra_lm_params[] = $cluster_id;
    $extra_fd_params[] = $cluster_id;
    $extra_lm_types  .= 's';
    $extra_fd_types  .= 's';
}
if ($fdt_id !== '' && $col !== 'fdt_id') {
    $extra_lm_where  .= ' AND fdt_id = ?';
    $extra_fd_where  .= ' AND fdt_id = ?';
    $extra_lm_params[] = $fdt_id;
    $extra_fd_params[] = $fdt_id;
    $extra_lm_types  .= 's';
    $extra_fd_types  .= 's';
}
if ($pid !== '' && $col !== 'pid') {
    $extra_lm_where  .= ' AND pid_lm = ?';       // Branch A & B
    $extra_fd_where  .= ' AND pid_feeder = ?';    // Branch C
    $extra_lm_params[] = $pid;
    $extra_fd_params[] = $pid;
    $extra_lm_types  .= 's';
    $extra_fd_types  .= 's';
}

// ── Validitas kolom yang di-SELECT (IS NOT NULL guard) ───────────────────────
//    Saat col = pid  → cek pid_lm / pid_feeder (sudah eksplisit per branch)
//    Saat col = cluster / fdt → cek kolom itu sendiri
$notNull_lm = ($col === 'pid')
    ? "pid_lm IS NOT NULL AND pid_lm != ''"
    : "`$col` IS NOT NULL AND `$col` != ''";

$notNull_fd = ($col === 'pid')
    ? "pid_feeder IS NOT NULL AND pid_feeder != ''"
    : "`$col` IS NOT NULL AND `$col` != ''";

// ── UNION query ───────────────────────────────────────────────────────────────
$sql = "
    SELECT DISTINCT val FROM (

        -- ── BRANCH A: vendor = LM sekaligus Feeder ────────────────────
        --    Kedua status 05 + kedua baut NULL
        SELECT $select_lm
        FROM   rbl_bast
        WHERE  contractor_lm     = ?
          AND  contractor_feeder = ?
          AND  status_doc_atp_lm = ?
          AND  status_doc_atp_fd = ?
          AND  baut_lm  IS NULL
          AND  baut_fd  IS NULL
          AND  $notNull_lm
          $extra_lm_where

        UNION

        -- ── BRANCH B: vendor = LM saja (feeder berbeda atau NULL) ─────
        --    Status LM harus 05 + baut_lm NULL
        SELECT $select_lm
        FROM   rbl_bast
        WHERE  contractor_lm       = ?
          AND  COALESCE(contractor_feeder, '') != ?
          AND  status_doc_atp_lm   = ?
          AND  baut_lm  IS NULL
          AND  $notNull_lm
          $extra_lm_where

        UNION

        -- ── BRANCH C: vendor = Feeder saja (lm berbeda atau NULL) ─────
        --    Status FD harus 05 + baut_fd NULL
        SELECT $select_fd
        FROM   rbl_bast
        WHERE  contractor_feeder = ?
          AND  COALESCE(contractor_lm, '') != ?
          AND  status_doc_atp_fd  = ?
          AND  baut_fd  IS NULL
          AND  $notNull_fd
          $extra_fd_where

    ) AS combined
    WHERE val IS NOT NULL AND val != ''
    ORDER BY val ASC
";

// ── Susun bind params ─────────────────────────────────────────────────────────
//  Branch A : vendor, vendor, STATUS_05, STATUS_05
//  Branch B : vendor, vendor, STATUS_05  + extra_lm
//  Branch C : vendor, vendor, STATUS_05  + extra_fd
$bind_types = 'ssss'                        // A: lm, fd, status_lm, status_fd
            . 'sss' . $extra_lm_types       // B: lm, fd(coalesce), status_lm + extra
            . 'sss' . $extra_fd_types;      // C: fd, lm(coalesce), status_fd + extra

$bind_params = array_merge(
    [$vendor, $vendor, STATUS_05, STATUS_05],           // A
    [$vendor, $vendor, STATUS_05], $extra_lm_params,    // B
    [$vendor, $vendor, STATUS_05], $extra_fd_params     // C
);

$stmt = mysqli_prepare($conn_mysql, $sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => mysqli_error($conn_mysql)]);
    exit;
}

if (!empty($bind_params)) {
    mysqli_stmt_bind_param($stmt, $bind_types, ...$bind_params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => mysqli_error($conn_mysql)]);
    mysqli_stmt_close($stmt);
    exit;
}

$options = [];
while ($row = mysqli_fetch_assoc($result)) {
    $val = $row['val'] ?? '';
    if ($val !== '') $options[] = $val;
}
mysqli_stmt_close($stmt);

// Deduplicate & sort (UNION sudah DISTINCT, ini safety net)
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