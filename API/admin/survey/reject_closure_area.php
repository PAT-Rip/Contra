<?php

/**
 * API/admin/survey/reject_closure_area.php
 * Menandai area Closure dari tabel Survey Details (khusus akses PM (Closure)).
 * Hanya untuk area baru dari master_rbl ('05. Need Assign').
 *
 * Input (POST JSON):
 *   mode   : 'reject' (default) | 'no_need'
 *   remark : wajib bila mode='reject'; opsional bila mode='no_need'
 *   vendor, region, cluster_name, cluster_id, fdt_id, pid_feeder
 *
 * Aksi:
 *   reject  → INSERT summary_closure dengan survey_status = '07. Rejected'
 *   no_need → INSERT summary_closure dengan survey_status = '06. No Need'
 *   reject_date = waktu klik (WIB, DATETIME), reject_remark = remark (bila ada).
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

const REJECTED_STATUS = '07. Rejected';
const NO_NEED_STATUS  = '06. No Need';
const TICKET_VENDOR   = 'QA Team';

session_start();

if (empty($_SESSION['user_id']) || ($_SESSION['access'] ?? '') !== 'PM (Closure)') {
    out(403, ['success' => false, 'message' => 'Forbidden']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(405, ['success' => false, 'message' => 'Method not allowed']);
}

require_once '../../../backend/config.php';

$in = json_decode(file_get_contents('php://input'), true) ?: [];

$mode         = strtolower(trim((string)($in['mode'] ?? 'reject')));
$is_no_need   = ($mode === 'no_need');
if (!in_array($mode, ['reject', 'no_need'], true)) {
    out(400, ['success' => false, 'message' => 'Mode tidak valid (reject / no_need).']);
}

$remark       = trim((string)($in['remark'] ?? ''));
$vendor       = trim((string)($in['vendor'] ?? ''));
$region       = trim((string)($in['region'] ?? ''));
$cluster_name = trim((string)($in['cluster_name'] ?? ''));
$cluster_id   = trim((string)($in['cluster_id'] ?? ''));
$fdt_id       = trim((string)($in['fdt_id'] ?? ''));
$pid_feeder   = trim((string)($in['pid_feeder'] ?? ''));

if (!$is_no_need && $remark === '') {
    out(400, ['success' => false, 'message' => 'Remark / alasan reject wajib diisi.']);
}
$remark = function_exists('mb_substr') ? mb_substr($remark, 0, 2000) : substr($remark, 0, 2000);
if ($region === '' || $cluster_name === '') {
    out(400, ['success' => false, 'message' => 'Region dan Cluster Name wajib diisi']);
}

// Migration wajib sudah dijalankan
foreach (['reject_date', 'reject_remark'] as $col) {
    $colRes = mysqli_query($conn_mysql, "SHOW COLUMNS FROM summary_closure LIKE '$col'");
    if (!$colRes || mysqli_num_rows($colRes) === 0) {
        out(500, [
            'success' => false,
            'message' => "Kolom $col belum ada. Jalankan database/migration_add_closure_rollback_lock_date.sql terlebih dahulu.",
        ]);
    }
    mysqli_free_result($colRes);
}

// ── Ambil data area dari master_rbl (sumber kebenaran vendor/area) ──────────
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
mysqli_stmt_bind_param($stM, 'ssss', $vendor, $region, $cluster_name, $fdt_id);
mysqli_stmt_execute($stM);
$m = mysqli_fetch_assoc(mysqli_stmt_get_result($stM));
mysqli_stmt_close($stM);

if (!$m) {
    out(422, ['success' => false, 'message' => 'Area tidak ditemukan di master_rbl. Aksi ini hanya untuk area baru dari master_rbl.']);
}
$vendor       = trim((string)$m['vendor']);
$region       = trim((string)$m['region']);
$cluster_name = trim((string)$m['cluster_name']);
$fdt_id       = trim((string)($m['fdt_id'] ?? ''));
if ($cluster_id === '') $cluster_id = trim((string)($m['cluster_id'] ?? ''));
if ($pid_feeder === '') $pid_feeder = trim((string)($m['pid_feeder'] ?? ''));
$fdt_db = ($fdt_id === '') ? null : $fdt_id;
$pid_db = ($pid_feeder === '') ? null : $pid_feeder;

if ($vendor === '' || $region === '' || $cluster_name === '') {
    out(422, ['success' => false, 'message' => 'Data area tidak lengkap (vendor/region/cluster).']);
}

// ── Tolak bila area sudah punya record summary_closure ──────────────────────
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
mysqli_stmt_bind_param($stEx, 'sssss', $vendor, $ticket_vendor, $region, $cluster_name, $fdt_id);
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

$reject_date   = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
$status        = $is_no_need ? NO_NEED_STATUS : REJECTED_STATUS;
$total_closure = null;
$condition     = null;
$survey_time   = null;

mysqli_begin_transaction($conn_mysql);
try {
    $closure_id = generateClosureId($conn_mysql);

    $stmt = mysqli_prepare($conn_mysql, "
        INSERT INTO summary_closure
            (closure_id, cluster_name, cluster_id, fdt_id, pid_feeder,
             vendor, region, total_closure,
             survey_condition, survey_time, survey_status,
             reject_date, reject_remark)
        VALUES (?,?,?,?,?, ?,?,?, ?,?,?, ?,?)
    ");
    if (!$stmt) throw new Exception('Prepare INSERT summary_closure gagal: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param(
        $stmt,
        'sssssssssssss',
        $closure_id, $cluster_name, $cluster_id, $fdt_db, $pid_db,
        $vendor, $region, $total_closure,
        $condition, $survey_time, $status,
        $reject_date, $remark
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
    'success'       => true,
    'message'       => $is_no_need ? 'Area berhasil ditandai 06. No Need.' : 'Area berhasil di-reject.',
    'mode'          => $mode,
    'closure_id'    => $closure_id,
    'survey_status' => $status,
    'reject_date'   => $reject_date,
    'reject_remark' => $remark,
    'vendor'        => $vendor,
    'region'        => $region,
    'cluster_name'  => $cluster_name,
    'fdt_id'        => $fdt_id,
]);