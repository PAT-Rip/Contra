<?php

/**
 * API/admin/survey/assign_closure.php
 * Assign area Closure dari tabel Survey Details (khusus akses PM (Closure)).
 *
 * Input (POST JSON):
 *   assign_type  : 'vendor' | 'ticket'
 *   vendor       : vendor area (master_rbl.contractor_activation)
 *   region, cluster_name, cluster_id, fdt_id, pid_feeder
 *
 * Aksi:
 *   vendor → INSERT summary_closure, vendor = vendor area (master_rbl),
 *            survey_status = '04. NY Progress'
 *   ticket → INSERT summary_closure, vendor = 'QA Team',
 *            survey_status = '04. NY Progress'
 *   (alurnya sama; bedanya hanya kolom vendor di summary_closure)
 *
 * Kedua aksi mengisi assign_by (username) & assign_date (datetime).
 * Tabel yang dipakai: summary_closure.
 */

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

function out($code, $arr)
{
    http_response_code($code);
    echo json_encode($arr);
    exit;
}

set_exception_handler(function ($e) {
    out(500, ['success' => false, 'message' => $e->getMessage()]);
});
set_error_handler(function ($no, $str, $file, $line) {
    out(500, ['success' => false, 'message' => "$str in $file line $line"]);
});

// Nilai vendor yang disimpan di summary_closure untuk assign ke QA Team
const TICKET_VENDOR = 'QA Team';

session_start();

if (empty($_SESSION['user_id']) || ($_SESSION['access'] ?? '') !== 'PM (Closure)') {
    out(403, ['success' => false, 'message' => 'Forbidden']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(405, ['success' => false, 'message' => 'Method not allowed']);
}

require_once '../../../backend/config.php';

$in = json_decode(file_get_contents('php://input'), true) ?: [];

$assign_type  = strtolower(trim((string)($in['assign_type'] ?? '')));
$vendor       = trim((string)($in['vendor'] ?? ''));
$region       = trim((string)($in['region'] ?? ''));
$cluster_name = trim((string)($in['cluster_name'] ?? ''));
$cluster_id   = trim((string)($in['cluster_id'] ?? ''));
$fdt_id       = trim((string)($in['fdt_id'] ?? ''));
$pid_feeder   = trim((string)($in['pid_feeder'] ?? ''));

$fdt_db = ($fdt_id === '') ? null : $fdt_id;
$pid_db = ($pid_feeder === '') ? null : $pid_feeder;

if (!in_array($assign_type, ['vendor', 'ticket'], true)) {
    out(400, ['success' => false, 'message' => "assign_type harus 'vendor' atau 'ticket'"]);
}
if ($region === '' || $cluster_name === '') {
    out(400, ['success' => false, 'message' => 'Region dan Cluster Name wajib diisi']);
}

// Pastikan kolom assign sudah ada (migration sudah dijalankan)
$colRes = mysqli_query($conn_mysql, "SHOW COLUMNS FROM summary_closure LIKE 'assign_by'");
if (!$colRes || mysqli_num_rows($colRes) === 0) {
    out(500, [
        'success' => false,
        'message' => 'Kolom assign_by/assign_date belum ada. Jalankan database/migration_add_closure_assign.sql terlebih dahulu.',
    ]);
}

// ── Ambil data area dari master_rbl (sumber kebenaran vendor/area) ──────────
$m = null;
$stM = mysqli_prepare($conn_mysql, "
    SELECT contractor_activation AS vendor, region, city, cluster_id, cluster_name, fdt_id, pid_feeder
    FROM   master_rbl
    WHERE  contractor_activation = ?
      AND  region       = ?
      AND  cluster_name = ?
      AND  COALESCE(fdt_id, '') = ?
    LIMIT 1
");
if (!$stM) out(500, ['success' => false, 'message' => 'Prepare error: ' . mysqli_error($conn_mysql)]);
$fdt_key = $fdt_id;
mysqli_stmt_bind_param($stM, 'ssss', $vendor, $region, $cluster_name, $fdt_key);
mysqli_stmt_execute($stM);
$m = mysqli_fetch_assoc(mysqli_stmt_get_result($stM));
mysqli_stmt_close($stM);

if ($m) {
    $vendor       = trim((string)$m['vendor']);
    $region       = trim((string)$m['region']);
    $cluster_name = trim((string)$m['cluster_name']);
    $fdt_id       = trim((string)($m['fdt_id'] ?? ''));
    if ($cluster_id === '') $cluster_id = trim((string)($m['cluster_id'] ?? ''));
    if ($pid_feeder === '') $pid_feeder = trim((string)($m['pid_feeder'] ?? ''));
    $fdt_db = ($fdt_id === '') ? null : $fdt_id;
    $pid_db = ($pid_feeder === '') ? null : $pid_feeder;
}

if (!$m) {
    out(422, ['success' => false, 'message' => 'Area tidak ditemukan di master_rbl. Assign hanya untuk area baru dari master_rbl.']);
}
if ($vendor === '' || $region === '' || $cluster_name === '') {
    out(422, ['success' => false, 'message' => 'Data area tidak lengkap (vendor/region/cluster).']);
}

$fdt_key = $fdt_id;

// ── Tolak bila area sudah punya record summary_closure ──────────────────────
// Vendor bisa vendor master_rbl ATAU 'QA Team' (bila sebelumnya di-assign ke QA Team)
$ticket_vendor = TICKET_VENDOR;
$stEx = mysqli_prepare($conn_mysql, "
    SELECT closure_id, survey_status
    FROM   summary_closure
    WHERE  vendor IN (?, ?)
      AND  region       = ?
      AND  cluster_name = ?
      AND  COALESCE(fdt_id, '') = ?
    ORDER BY survey_time DESC
    LIMIT 1
");
if (!$stEx) out(500, ['success' => false, 'message' => 'Prepare error: ' . mysqli_error($conn_mysql)]);
mysqli_stmt_bind_param($stEx, 'sssss', $vendor, $ticket_vendor, $region, $cluster_name, $fdt_key);
mysqli_stmt_execute($stEx);
$existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stEx));
mysqli_stmt_close($stEx);
if ($existing) {
    out(409, [
        'success' => false,
        'message' => 'Area ini sudah memiliki data closure (' . ($existing['closure_id'] ?? '-') . ' · ' . ($existing['survey_status'] ?? '-') . ').',
    ]);
}

// ── Generate closure_id (format CLR-XXXXXX) ─────────────────────────────────
function generateClosureId($conn)
{
    $result = mysqli_query($conn, "
        SELECT closure_id FROM summary_closure
        WHERE  closure_id LIKE 'CLR-%'
        ORDER  BY CAST(SUBSTRING(closure_id, 5) AS UNSIGNED) DESC
        LIMIT  1
    ");
    $lastNum = 0;
    if ($result && $row = mysqli_fetch_assoc($result)) {
        $lastNum = (int)preg_replace('/\D/', '', $row['closure_id']);
    }
    return 'CLR-' . str_pad((string)($lastNum + 1), 6, '0', STR_PAD_LEFT);
}

$now      = date('Y-m-d H:i:s');
$username = (string)($_SESSION['username'] ?? '');
$status   = '04. NY Progress';                       // sama untuk vendor & ticket
$condition = null;
$survey_time = null;
$total_closure = null;
// Vendor yang disimpan: QA Team → 'QA Team', Vendor → vendor area dari master_rbl
// (ditentukan server; field new_vendor dari client tidak dipakai)
$final_vendor = ($assign_type === 'ticket') ? TICKET_VENDOR : $vendor;

mysqli_begin_transaction($conn_mysql);
try {
    $closure_id = generateClosureId($conn_mysql);

    $stmt = mysqli_prepare($conn_mysql, "
        INSERT INTO summary_closure
            (closure_id, cluster_name, cluster_id, fdt_id, pid_feeder,
             vendor, region, total_closure,
             survey_condition, survey_time, survey_status,
             assign_by, assign_date)
        VALUES (?,?,?,?,?, ?,?,?, ?,?,?, ?,?)
    ");
    if (!$stmt) throw new Exception('Prepare INSERT summary_closure gagal: ' . mysqli_error($conn_mysql));

    mysqli_stmt_bind_param(
        $stmt,
        'sssssssssssss',
        $closure_id, $cluster_name, $cluster_id, $fdt_db, $pid_db,
        $final_vendor, $region, $total_closure,
        $condition, $survey_time, $status,
        $username, $now
    );
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('INSERT summary_closure gagal: ' . mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);

    mysqli_commit($conn_mysql);
} catch (Exception $e) {
    mysqli_rollback($conn_mysql);
    out(500, ['success' => false, 'message' => $e->getMessage()]);
}

out(200, [
    'success'      => true,
    'message'      => ($assign_type === 'vendor' ? 'Area berhasil di-assign ke vendor.' : 'Area berhasil di-assign ke QA Team.'),
    'closure_id'   => $closure_id,
    'survey_status' => $status,
    'assign_type'  => ($assign_type === 'vendor') ? 'Vendor' : 'QA Team',
    'assign_by'    => $username,
    'assign_date'  => $now,
    'vendor'       => $final_vendor,
    'region'       => $region,
    'cluster_name' => $cluster_name,
    'fdt_id'       => $fdt_id,
]);