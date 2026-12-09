<?php

/**
 * API/admin/survey/update_closure_approval.php
 * Approve / Reject satu baris detail_closure.
 *
 * Input (POST JSON): closure_id, tracing_id, approval_status ('Approved' | 'Rejected'), reject_remark
 * Output kolom detail_closure: approval_status, reject_remark, approval_date (datetime, waktu tombol diklik, WIB),
 *   approval_by (username yang melakukan approve/reject, dari session)
 * Akses: 'Admin(Closure)' dan (sementara).
 * Final: baris yang sudah Approved/Rejected tidak bisa diubah lagi.
 * Syarat: summary_closure.survey_status = '02. Waiting Approval'.
 * Jika semua detail_closure sudah Approved/Rejected → survey_status naik ke '01. Approved'
 * (summary_closure + detail_closure).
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

session_start();
// diizinkan sementara; hapus dari daftar ini untuk membatasi kembali
$approver_access = ['Admin(Closure)'];
if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', $approver_access, true)) {
    out(403, ['success' => false, 'message' => 'Forbidden']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(405, ['success' => false, 'message' => 'Method not allowed']);
}

require_once '../../../backend/config.php';

$in         = json_decode(file_get_contents('php://input'), true) ?: [];
$closure_id = trim((string)($in['closure_id'] ?? ''));
$tracing_id = trim((string)($in['tracing_id'] ?? ''));
$status     = trim((string)($in['approval_status'] ?? ''));
$remark     = trim((string)($in['approval_remark'] ?? ($in['reject_remark'] ?? '')));

if ($closure_id === '' || $tracing_id === '') {
    out(400, ['success' => false, 'message' => 'closure_id dan tracing_id wajib diisi']);
}
if (!in_array($status, ['Approved', 'Rejected'], true)) {
    out(400, ['success' => false, 'message' => 'approval_status tidak valid']);
}
if ($status === 'Rejected' && $remark === '') {
    out(400, ['success' => false, 'message' => 'Remark wajib diisi untuk Reject']);
}
// Remark opsional saat Approved, wajib saat Rejected.

// username approver dari session
$approval_by = trim((string)($_SESSION['username'] ?? ''));

// waktu saat tombol diklik (WIB), tipe DATETIME
$approval_date = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');

// Kolom approval_by wajib ada (migration_add_closure_approval_by.sql)
$colRes = mysqli_query($conn_mysql, "SHOW COLUMNS FROM detail_closure LIKE 'approval_by'");
if (!$colRes || mysqli_num_rows($colRes) === 0) {
    out(500, ['success' => false, 'message' => 'Kolom approval_by belum ada di detail_closure. Jalankan database/migration_add_closure_approval_by.sql terlebih dahulu.']);
}
mysqli_free_result($colRes);

// Cek status closure di summary_closure: approve/reject hanya untuk '02. Waiting Approval'
$stChk = mysqli_prepare($conn_mysql, "SELECT survey_status FROM summary_closure WHERE closure_id = ? LIMIT 1");
if (!$stChk) out(500, ['success' => false, 'message' => 'Prepare error: ' . mysqli_error($conn_mysql)]);
mysqli_stmt_bind_param($stChk, 's', $closure_id);
mysqli_stmt_execute($stChk);
$sumRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stChk));
mysqli_stmt_close($stChk);
if (!$sumRow) {
    out(404, ['success' => false, 'message' => 'Closure tidak ditemukan']);
}
if (($sumRow['survey_status'] ?? '') !== '02. Waiting Approval') {
    out(409, ['success' => false, 'message' => "Approve/Reject hanya bisa saat status '02. Waiting Approval' (status saat ini: " . ($sumRow['survey_status'] ?? '-') . ")."]);
}

// ── Update + naik status ke 01. Approved bila semua closure sudah diproses (1 transaksi) ──
mysqli_begin_transaction($conn_mysql);
try {
    $stmt = mysqli_prepare(
        $conn_mysql,
        "UPDATE detail_closure SET approval_status = ?, approval_remark = ?, approval_date = ?, approval_by = ? WHERE closure_id = ? AND tracing_id = ?
           AND (approval_status IS NULL OR approval_status = '')"   // hanya yang belum diproses; Approved/Rejected bersifat final
    );
    if (!$stmt) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stmt, 'ssssss', $status, $remark, $approval_date, $approval_by, $closure_id, $tracing_id);
    if (!mysqli_stmt_execute($stmt)) throw new Exception('Execute error: ' . mysqli_stmt_error($stmt));
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected < 1) {
        mysqli_rollback($conn_mysql);
        out(409, ['success' => false, 'message' => 'Closure ini sudah di-approve/reject dan tidak bisa diubah lagi.']);
    }

    // Masih ada closure yang belum di-approve/reject?
    $stPend = mysqli_prepare($conn_mysql, "SELECT COUNT(*) AS c FROM detail_closure WHERE closure_id = ? AND (approval_status IS NULL OR approval_status = '')");
    if (!$stPend) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stPend, 's', $closure_id);
    mysqli_stmt_execute($stPend);
    $pending = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($stPend))['c'] ?? 1);
    mysqli_stmt_close($stPend);

    $new_survey_status = null;
    if ($pending === 0) {
        $new_survey_status = '01. Approved';
        $stS = mysqli_prepare($conn_mysql, "UPDATE summary_closure SET survey_status = ? WHERE closure_id = ? AND survey_status = '02. Waiting Approval'");
        if (!$stS) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($stS, 'ss', $new_survey_status, $closure_id);
        if (!mysqli_stmt_execute($stS)) throw new Exception('Update summary error: ' . mysqli_stmt_error($stS));
        mysqli_stmt_close($stS);

        $stD = mysqli_prepare($conn_mysql, "UPDATE detail_closure SET survey_status = ? WHERE closure_id = ?");
        if (!$stD) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($stD, 'ss', $new_survey_status, $closure_id);
        if (!mysqli_stmt_execute($stD)) throw new Exception('Update detail status error: ' . mysqli_stmt_error($stD));
        mysqli_stmt_close($stD);
    }

    mysqli_commit($conn_mysql);
} catch (Exception $e) {
    mysqli_rollback($conn_mysql);
    out(500, ['success' => false, 'message' => $e->getMessage()]);
}

out(200, [
    'success'         => true,
    'approval_status' => $status,
    'approval_remark' => $remark,
    'reject_remark'   => $remark, // backward compat
    'approval_date'   => $approval_date,
    'approval_by'     => $approval_by,
    'survey_status'   => $new_survey_status,   // '01. Approved' bila semua closure sudah diproses, selain itu null
]);