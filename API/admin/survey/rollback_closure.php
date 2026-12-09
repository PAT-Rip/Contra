<?php

/**
 * API/admin/survey/rollback_closure.php
 * PM (Closure) rollback satu closure (baris summary_closure) dari tabel utama.
 *
 * Input (POST JSON): closure_id, reason (wajib)
 * Syarat: akses 'PM (Closure)'; survey_status = '02. Waiting Approval' atau '01. Approved'
 * Hasil:
 *   summary_closure: rollback_status = 'rollback', rollback_remark = reason,
 *                    rollback_date = waktu klik (WIB, DATETIME),
 *                    survey_status = '03. On Progress',
 *                    rollback_history += event { type:'pm', action:'rollback', ... }
 *   detail_closure : survey_status semua baris closure_id → '03. On Progress'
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

const ROLLBACK_FROM_STATUSES = ['02. Waiting Approval', '01. Approved'];
const ROLLBACK_TO_STATUS     = '03. On Progress';

session_start();

if (empty($_SESSION['user_id']) || ($_SESSION['access'] ?? '') !== 'PM (Closure)') {
    out(403, ['success' => false, 'message' => 'Forbidden']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(405, ['success' => false, 'message' => 'Method not allowed']);
}

require_once '../../../backend/config.php';
require_once '../../../backend/rollback_request_helper.php';

$in         = json_decode(file_get_contents('php://input'), true) ?: [];
$closure_id = trim((string)($in['closure_id'] ?? ''));
$reason     = trim((string)($in['reason'] ?? ''));

if ($closure_id === '') {
    out(400, ['success' => false, 'message' => 'closure_id wajib diisi.']);
}
if ($reason === '') {
    out(400, ['success' => false, 'message' => 'Reason roll back wajib diisi.']);
}
$reason = function_exists('mb_substr') ? mb_substr($reason, 0, 2000) : substr($reason, 0, 2000);

foreach (['rollback_status', 'rollback_remark', 'rollback_date'] as $col) {
    $colRes = mysqli_query($conn_mysql, "SHOW COLUMNS FROM summary_closure LIKE '$col'");
    if (!$colRes || mysqli_num_rows($colRes) === 0) {
        out(500, [
            'success' => false,
            'message' => "Kolom $col belum ada. Jalankan database/migration_add_closure_rollback_lock_date.sql terlebih dahulu.",
        ]);
    }
    mysqli_free_result($colRes);
}

$rollback_date = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
$to_status     = ROLLBACK_TO_STATUS;
$decidedBy     = trim((string)($_SESSION['username'] ?? ''));

mysqli_begin_transaction($conn_mysql);
try {
    $stChk = mysqli_prepare($conn_mysql, "SELECT survey_status, rollback_status FROM summary_closure WHERE closure_id = ? LIMIT 1 FOR UPDATE");
    if (!$stChk) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stChk, 's', $closure_id);
    mysqli_stmt_execute($stChk);
    $sum = mysqli_fetch_assoc(mysqli_stmt_get_result($stChk));
    mysqli_stmt_close($stChk);

    if (!$sum) {
        mysqli_rollback($conn_mysql);
        out(404, ['success' => false, 'message' => 'Closure tidak ditemukan.']);
    }
    $stW = mysqli_prepare($conn_mysql, "SELECT COUNT(*) AS c FROM detail_closure WHERE closure_id = ? AND lock_status = 'waiting_approval'");
    mysqli_stmt_bind_param($stW, 's', $closure_id);
    mysqli_stmt_execute($stW);
    $waitingRows = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($stW))['c'] ?? 0);
    mysqli_stmt_close($stW);
    if (rb_is_pending_status($sum['rollback_status'] ?? '') || $waitingRows > 0) {
        mysqli_rollback($conn_mysql);
        out(409, ['success' => false, 'message' => 'Masih ada request roll back dari Vendor yang menunggu approval. Proses request tersebut terlebih dahulu.']);
    }
    $cur = trim((string)($sum['survey_status'] ?? ''));
    if (!in_array($cur, ROLLBACK_FROM_STATUSES, true)) {
        mysqli_rollback($conn_mysql);
        out(409, [
            'success' => false,
            'message' => "Roll Back hanya bisa saat status '02. Waiting Approval' atau '01. Approved' (status saat ini: " . ($cur !== '' ? $cur : '-') . ').',
        ]);
    }

    $st = mysqli_prepare($conn_mysql, "
        UPDATE summary_closure
           SET rollback_status = 'rollback',
               rollback_remark = ?,
               rollback_date   = ?,
               survey_status   = ?
         WHERE closure_id = ?
    ");
    if (!$st) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($st, 'ssss', $reason, $rollback_date, $to_status, $closure_id);
    if (!mysqli_stmt_execute($st)) throw new Exception('Update summary error: ' . mysqli_stmt_error($st));
    mysqli_stmt_close($st);

    $stD = mysqli_prepare($conn_mysql, "UPDATE detail_closure SET survey_status = ? WHERE closure_id = ?");
    if (!$stD) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stD, 'ss', $to_status, $closure_id);
    if (!mysqli_stmt_execute($stD)) throw new Exception('Update detail status error: ' . mysqli_stmt_error($stD));
    mysqli_stmt_close($stD);

    rb_history_store($conn_mysql, $closure_id, [
        'type'   => 'pm',
        'action' => 'rollback',
        'at'     => $rollback_date,
        'by'     => $decidedBy,
        'remark' => $reason,
    ]);

    mysqli_commit($conn_mysql);
} catch (Exception $e) {
    mysqli_rollback($conn_mysql);
    out(500, ['success' => false, 'message' => $e->getMessage()]);
}

out(200, [
    'success'         => true,
    'message'         => "Roll Back berhasil. Status kembali ke $to_status.",
    'closure_id'      => $closure_id,
    'rollback_status' => 'rollback',
    'rollback_remark' => $reason,
    'rollback_date'   => $rollback_date,
    'survey_status'   => $to_status,
]);