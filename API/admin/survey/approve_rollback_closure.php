<?php

/**
 * API/admin/survey/approve_rollback_closure.php
 * PM (Closure) memproses request roll back dari Vendor (Closure).
 *
 * Input (POST JSON):
 *   closure_id : summary_closure.closure_id
 *   decision   : 'approve' | 'reject'
 *   remark     : alasan reject (wajib bila decision = 'reject')
 *   tracing_id : kosong  → memproses request ADD NEW CLOSURE (summary_closure)
 *                terisi  → memproses request EDIT EXISTING CLOSURE untuk baris itu (detail_closure)
 *
 * ADD NEW CLOSURE  (summary_closure.rollback_*)
 *   approve → rollback_status='approved', rollback_remark tetap remark vendor, rollback_date=now,
 *             summary + detail survey_status='03. On Progress'
 *   reject  → rollback_status='rejected', rollback_remark = remark vendor + pemisah + alasan reject,
 *             rollback_date=now; status closure tidak berubah
 *
 * EDIT EXISTING CLOSURE  (detail_closure.lock_*, summary_closure.rollback_* tidak diubah)
 *   approve → lock_status='unlock', lock_date=now (lock_remark tetap remark vendor);
 *             summary + detail survey_status dibuka ke '03. On Progress' bila belum
 *   reject  → lock_status='rejected', lock_remark = remark vendor + pemisah + alasan reject, lock_date=now
 *
 * Setiap keputusan (Add New / Edit Existing, approve / reject) juga di-append ke
 * summary_closure.rollback_history sebagai histori permanen.
 *
 * Akses: hanya 'PM (Closure)'.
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
    $code = (int)$e->getCode();
    if ($code < 400 || $code > 599) $code = 500;
    out($code, ['success' => false, 'message' => $e->getMessage()]);
});
set_error_handler(function ($no, $str, $file, $line) {
    out(500, ['success' => false, 'message' => "$str in $file line $line"]);
});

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
$decision   = strtolower(trim((string)($in['decision'] ?? '')));
$tracing_id = trim((string)($in['tracing_id'] ?? ''));
$reason     = trim((string)($in['remark'] ?? ''));

if ($closure_id === '') {
    out(400, ['success' => false, 'message' => 'closure_id wajib diisi.']);
}
if (!in_array($decision, ['approve', 'reject'], true)) {
    out(400, ['success' => false, 'message' => 'decision harus "approve" atau "reject".']);
}
if ($decision === 'reject') {
    if ($reason === '') {
        out(400, ['success' => false, 'message' => 'Remark / alasan reject wajib diisi.']);
    }
    $reason = function_exists('mb_substr') ? mb_substr($reason, 0, 2000) : substr($reason, 0, 2000);
}

function has_column($conn, $table, $column)
{
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '" . mysqli_real_escape_string($conn, $column) . "'");
    if (!$res) return false;
    $ok = mysqli_num_rows($res) > 0;
    mysqli_free_result($res);
    return $ok;
}

$required = [
    ['summary_closure', 'rollback_status'],
    ['summary_closure', 'rollback_remark'],
    ['summary_closure', 'rollback_date'],
    ['detail_closure', 'lock_status'],
    ['detail_closure', 'lock_remark'],
    ['detail_closure', 'lock_date'],
];
foreach ($required as $pair) {
    if (!has_column($conn_mysql, $pair[0], $pair[1])) {
        out(500, [
            'success' => false,
            'message' => "Kolom {$pair[1]} belum ada. Jalankan database/migration_add_closure_rollback_lock_date.sql terlebih dahulu.",
        ]);
    }
}

$now        = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
$onProgress = '03. On Progress';
$decidedBy  = trim((string)($_SESSION['username'] ?? ''));

/** Buka kembali closure ke 03. On Progress (summary + semua detail) bila belum. */
function reopen_to_on_progress($conn, $closure_id, $currentStatus, $onProgress)
{
    if (trim((string)$currentStatus) === $onProgress) return;
    $st = mysqli_prepare($conn, "UPDATE summary_closure SET survey_status = ? WHERE closure_id = ?");
    if (!$st) throw new Exception('Prepare summary status error: ' . mysqli_error($conn));
    mysqli_stmt_bind_param($st, 'ss', $onProgress, $closure_id);
    if (!mysqli_stmt_execute($st)) throw new Exception('Update summary status error: ' . mysqli_stmt_error($st));
    mysqli_stmt_close($st);

    $st = mysqli_prepare($conn, "UPDATE detail_closure SET survey_status = ? WHERE closure_id = ?");
    if (!$st) throw new Exception('Prepare detail status error: ' . mysqli_error($conn));
    mysqli_stmt_bind_param($st, 'ss', $onProgress, $closure_id);
    if (!mysqli_stmt_execute($st)) throw new Exception('Update detail status error: ' . mysqli_stmt_error($st));
    mysqli_stmt_close($st);
}

mysqli_begin_transaction($conn_mysql);
try {
    $st = mysqli_prepare($conn_mysql, "
        SELECT closure_id, vendor, survey_status, rollback_status, rollback_remark
        FROM   summary_closure
        WHERE  closure_id = ?
        LIMIT  1
        FOR UPDATE
    ");
    if (!$st) throw new Exception('Prepare summary error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($st, 's', $closure_id);
    if (!mysqli_stmt_execute($st)) throw new Exception('Ambil summary error: ' . mysqli_stmt_error($st));
    $sum = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);

    if (!$sum) {
        throw new Exception('Closure tidak ditemukan.', 404);
    }
    $curStatus = trim((string)($sum['survey_status'] ?? ''));

    // ── ADD NEW CLOSURE ───────────────────────────────────────────────────────
    if ($tracing_id === '') {
        if (!rb_is_pending_status($sum['rollback_status'] ?? '')) {
            throw new Exception('Tidak ada request Add New Closure yang menunggu approval untuk closure ini.', 404);
        }
        $vendorRemark = (string)($sum['rollback_remark'] ?? '');

        if ($decision === 'approve') {
            $newStatus = RB_STATUS_APPROVED;
            $newRemark = $vendorRemark;

            $st = mysqli_prepare($conn_mysql, "
                UPDATE summary_closure
                   SET rollback_status = ?, rollback_date = ?, survey_status = ?
                 WHERE closure_id = ?
            ");
            if (!$st) throw new Exception('Prepare summary error: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($st, 'ssss', $newStatus, $now, $onProgress, $closure_id);
            if (!mysqli_stmt_execute($st)) throw new Exception('Update summary error: ' . mysqli_stmt_error($st));
            mysqli_stmt_close($st);

            $st = mysqli_prepare($conn_mysql, "UPDATE detail_closure SET survey_status = ? WHERE closure_id = ?");
            if (!$st) throw new Exception('Prepare detail error: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($st, 'ss', $onProgress, $closure_id);
            if (!mysqli_stmt_execute($st)) throw new Exception('Update detail error: ' . mysqli_stmt_error($st));
            mysqli_stmt_close($st);

            rb_history_store($conn_mysql, $closure_id, [
                'type'   => 'add',
                'action' => 'approved',
                'at'     => $now,
                'by'     => $decidedBy,
                'remark' => $vendorRemark,
            ]);

            $msg = 'Request Add New Closure disetujui. Status closure kembali ke ' . $onProgress . '.';
        } else {
            $newStatus = RB_STATUS_REJECTED;
            $newRemark = rb_concat_remark($vendorRemark, $reason);

            $st = mysqli_prepare($conn_mysql, "
                UPDATE summary_closure
                   SET rollback_status = ?, rollback_remark = ?, rollback_date = ?
                 WHERE closure_id = ?
            ");
            if (!$st) throw new Exception('Prepare summary error: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($st, 'ssss', $newStatus, $newRemark, $now, $closure_id);
            if (!mysqli_stmt_execute($st)) throw new Exception('Update summary error: ' . mysqli_stmt_error($st));
            mysqli_stmt_close($st);

            rb_history_store($conn_mysql, $closure_id, [
                'type'          => 'add',
                'action'        => 'rejected',
                'at'            => $now,
                'by'            => $decidedBy,
                'remark'        => $newRemark,
                'reject_reason' => $reason,
            ]);

            $msg = 'Request Add New Closure ditolak.';
        }

        mysqli_commit($conn_mysql);
        out(200, [
            'success'         => true,
            'message'         => $msg,
            'request_type'    => 'add',
            'closure_id'      => $closure_id,
            'decision'        => $decision,
            'decided_by'      => $decidedBy,
            'rollback_status' => $newStatus,
            'rollback_remark' => $newRemark,
            'rollback_date'   => $now,
            'survey_status'   => $decision === 'approve' ? $onProgress : $curStatus,
        ]);
    }

    // ── EDIT EXISTING CLOSURE (per baris, detail_closure) ─────────────────────
    $st = mysqli_prepare($conn_mysql, "
        SELECT lock_status, lock_remark
        FROM   detail_closure
        WHERE  closure_id = ? AND tracing_id = ?
        LIMIT  1
        FOR UPDATE
    ");
    if (!$st) throw new Exception('Prepare detail error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($st, 'ss', $closure_id, $tracing_id);
    if (!mysqli_stmt_execute($st)) throw new Exception('Ambil detail error: ' . mysqli_stmt_error($st));
    $det = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);

    if (!$det) {
        throw new Exception('Baris detail tidak ditemukan: ' . $tracing_id, 404);
    }
    if (strtolower(trim((string)($det['lock_status'] ?? ''))) !== 'waiting_approval') {
        throw new Exception('Baris ' . $tracing_id . ' tidak sedang menunggu approval.', 409);
    }
    $vendorRemark = (string)($det['lock_remark'] ?? '');

    if ($decision === 'approve') {
        $st = mysqli_prepare($conn_mysql, "
            UPDATE detail_closure
               SET lock_status = 'unlock', lock_date = ?
             WHERE closure_id = ? AND tracing_id = ?
        ");
        if (!$st) throw new Exception('Prepare unlock error: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($st, 'sss', $now, $closure_id, $tracing_id);
        if (!mysqli_stmt_execute($st)) throw new Exception('Update unlock error: ' . mysqli_stmt_error($st));
        mysqli_stmt_close($st);

        reopen_to_on_progress($conn_mysql, $closure_id, $curStatus, $onProgress);
        $newLockStatus = 'unlock';
        $newLockRemark = $vendorRemark;

        rb_history_store($conn_mysql, $closure_id, [
            'type'       => 'edit',
            'action'     => 'approved',
            'at'         => $now,
            'by'         => $decidedBy,
            'tracing_id' => $tracing_id,
            'remark'     => $vendorRemark,
        ]);

        $msg = 'Closure ' . $tracing_id . ' di-unlock. Surveyor dapat mengeditnya.';
    } else {
        $newLockStatus = 'rejected';
        $newLockRemark = rb_concat_remark($vendorRemark, $reason);
        $st = mysqli_prepare($conn_mysql, "
            UPDATE detail_closure
               SET lock_status = 'rejected', lock_remark = ?, lock_date = ?
             WHERE closure_id = ? AND tracing_id = ?
        ");
        if (!$st) throw new Exception('Prepare reject error: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($st, 'ssss', $newLockRemark, $now, $closure_id, $tracing_id);
        if (!mysqli_stmt_execute($st)) throw new Exception('Update reject error: ' . mysqli_stmt_error($st));
        mysqli_stmt_close($st);

        rb_history_store($conn_mysql, $closure_id, [
            'type'          => 'edit',
            'action'        => 'rejected',
            'at'            => $now,
            'by'            => $decidedBy,
            'tracing_id'    => $tracing_id,
            'remark'        => $newLockRemark,
            'reject_reason' => $reason,
        ]);

        $msg = 'Request unlock untuk ' . $tracing_id . ' ditolak.';
    }

    // sisa baris yang masih menunggu keputusan
    $st = mysqli_prepare($conn_mysql, "SELECT COUNT(*) AS c FROM detail_closure WHERE closure_id = ? AND lock_status = 'waiting_approval'");
    if (!$st) throw new Exception('Prepare count error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($st, 's', $closure_id);
    mysqli_stmt_execute($st);
    $remaining = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($st))['c'] ?? 0);
    mysqli_stmt_close($st);

    mysqli_commit($conn_mysql);
    out(200, [
        'success'      => true,
        'message'      => $msg,
        'request_type' => 'edit',
        'closure_id'   => $closure_id,
        'tracing_id'   => $tracing_id,
        'decision'     => $decision,
        'decided_by'   => $decidedBy,
        'lock_status'  => $newLockStatus,
        'lock_remark'  => $newLockRemark,
        'lock_date'    => $now,
        'remaining'    => $remaining,
        'survey_status' => $decision === 'approve' ? $onProgress : $curStatus,
    ]);
} catch (Exception $e) {
    mysqli_rollback($conn_mysql);
    $code = (int)$e->getCode();
    if ($code < 400 || $code > 599) $code = 500;
    out($code, ['success' => false, 'message' => $e->getMessage()]);
}