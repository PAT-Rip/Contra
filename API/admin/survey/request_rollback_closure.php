<?php

/**
 * API/admin/survey/request_rollback_closure.php
 * Vendor (Closure) mengajukan request roll back untuk closure milik vendornya.
 * Request TIDAK langsung mengubah status/unlock; harus di-approve PM (Closure)
 * lewat API/admin/survey/approve_rollback_closure.php.
 *
 * Input (POST JSON):
 *   action     : 'add' | 'edit'
 *   closure_id : summary_closure.closure_id
 *
 *   action = 'add'  (Add New Closure)
 *     remark : alasan (wajib)
 *     → summary_closure: rollback_status='waiting_approval', rollback_remark=remark,
 *                        rollback_date=waktu request (WIB)
 *
 *   action = 'edit' (Edit Existing Closure)
 *     items  : [{ tracing_id, remark }, ...] (minimal 1, remark wajib per baris)
 *     → detail_closure (tiap baris): lock_status='waiting_approval', lock_remark=remark,
 *                        lock_date=waktu request (WIB)
 *     → summary_closure.rollback_* TIDAK diubah.
 *
 * Akses: hanya 'Vendor (Closure)' dan hanya closure milik vendor pada sesi.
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

if (empty($_SESSION['user_id']) || ($_SESSION['access'] ?? '') !== 'Vendor (Closure)') {
    out(403, ['success' => false, 'message' => 'Forbidden']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(405, ['success' => false, 'message' => 'Method not allowed']);
}

require_once '../../../backend/config.php';
require_once '../../../backend/rollback_request_helper.php';

$session_vendor = trim((string)($_SESSION['vendor'] ?? ''));
$session_user   = trim((string)($_SESSION['username'] ?? ''));
if ($session_vendor === '') {
    out(403, ['success' => false, 'message' => 'Vendor tidak ditemukan pada sesi login.']);
}

$in         = json_decode(file_get_contents('php://input'), true) ?: [];
$action     = strtolower(trim((string)($in['action'] ?? 'add')));
$closure_id = trim((string)($in['closure_id'] ?? ''));

if (!in_array($action, ['add', 'edit'], true)) {
    out(400, ['success' => false, 'message' => 'action harus "add" atau "edit".']);
}
if ($closure_id === '') {
    out(400, ['success' => false, 'message' => 'closure_id wajib diisi.']);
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

function clip($v)
{
    return function_exists('mb_substr') ? mb_substr($v, 0, 2000) : substr($v, 0, 2000);
}

$now = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
$allowed_statuses = ['03. On Progress', '02. Waiting Approval', '01. Approved'];

mysqli_begin_transaction($conn_mysql);
try {
    // Kunci baris summary (sekaligus validasi kepemilikan vendor)
    $st = mysqli_prepare($conn_mysql, "
        SELECT closure_id, vendor, survey_status, rollback_status
        FROM   summary_closure
        WHERE  closure_id = ?
        LIMIT  1
        FOR UPDATE
    ");
    if (!$st) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($st, 's', $closure_id);
    if (!mysqli_stmt_execute($st)) throw new Exception('Ambil summary error: ' . mysqli_stmt_error($st));
    $sum = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);

    if (!$sum) {
        throw new Exception('Closure tidak ditemukan.', 404);
    }
    if (strcasecmp(trim((string)($sum['vendor'] ?? '')), $session_vendor) !== 0) {
        throw new Exception('Closure ini bukan milik vendor Anda.', 403);
    }
    $status_now = trim((string)($sum['survey_status'] ?? ''));
    if (!in_array($status_now, $allowed_statuses, true)) {
        throw new Exception('Request roll back hanya untuk status 03. On Progress / 02. Waiting Approval / 01. Approved (status saat ini: ' . ($status_now ?: '-') . ').', 409);
    }

    $addPending = rb_is_pending_status($sum['rollback_status'] ?? '');

    // Ada baris detail yang masih waiting approval?
    $st = mysqli_prepare($conn_mysql, "SELECT COUNT(*) AS c FROM detail_closure WHERE closure_id = ? AND lock_status = 'waiting_approval'");
    if (!$st) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($st, 's', $closure_id);
    mysqli_stmt_execute($st);
    $editPendingCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($st))['c'] ?? 0);
    mysqli_stmt_close($st);

    // ── ADD NEW CLOSURE ───────────────────────────────────────────────────────
    if ($action === 'add') {
        if ($addPending || $editPendingCount > 0) {
            throw new Exception('Masih ada request roll back yang menunggu approval PM (Closure).', 409);
        }
        $remark = clip(trim((string)($in['remark'] ?? '')));
        if ($remark === '') {
            throw new Exception('Remark / alasan roll back wajib diisi.', 400);
        }

        $st = mysqli_prepare($conn_mysql, "
            UPDATE summary_closure
               SET rollback_status = 'waiting_approval',
                   rollback_remark = ?,
                   rollback_date   = ?
             WHERE closure_id = ?
               AND vendor     = ?
        ");
        if (!$st) throw new Exception('Prepare summary error: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($st, 'ssss', $remark, $now, $closure_id, $session_vendor);
        if (!mysqli_stmt_execute($st)) throw new Exception('Update summary error: ' . mysqli_stmt_error($st));
        mysqli_stmt_close($st);

        mysqli_commit($conn_mysql);
        out(200, [
            'success'          => true,
            'message'          => 'Request Add New Closure terkirim. Menunggu approval PM (Closure).',
            'closure_id'       => $closure_id,
            'survey_status'    => $status_now,
            'rollback_status'  => 'waiting_approval',
            'rollback_request' => ['type' => 'add', 'remark' => $remark, 'by' => $session_user, 'at' => $now],
        ]);
    }

    // ── EDIT EXISTING CLOSURE ─────────────────────────────────────────────────
    if ($addPending) {
        throw new Exception('Masih ada request Add New Closure yang menunggu approval PM (Closure).', 409);
    }

    $items = $in['items'] ?? [];
    if (!is_array($items) || !count($items)) {
        throw new Exception('Pilih minimal satu closure yang akan di-unlock.', 400);
    }

    $clean = [];   // tracing_id → remark (item terakhir menang)
    foreach ($items as $it) {
        if (!is_array($it)) continue;
        $tid = trim((string)($it['tracing_id'] ?? ''));
        $r   = trim((string)($it['remark'] ?? ''));
        if ($tid === '') {
            throw new Exception('Tracing ID pada baris yang dipilih tidak valid.', 400);
        }
        if ($r === '') {
            throw new Exception('Remark wajib diisi untuk setiap closure yang dipilih.', 400);
        }
        $clean[$tid] = clip($r);
    }
    if (!count($clean)) {
        throw new Exception('Pilih minimal satu closure yang akan di-unlock.', 400);
    }

    // Pastikan tracing_id milik closure ini dan belum unlock / waiting
    $placeholders = implode(',', array_fill(0, count($clean), '?'));
    $types        = str_repeat('s', count($clean) + 1);
    $params       = array_merge([$closure_id], array_map('strval', array_keys($clean)));

    $stChk = mysqli_prepare($conn_mysql, "
        SELECT tracing_id, COALESCE(lock_status, 'lock') AS lock_status
        FROM   detail_closure
        WHERE  closure_id = ?
          AND  tracing_id IN ($placeholders)
        FOR UPDATE
    ");
    if (!$stChk) throw new Exception('Prepare cek detail error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stChk, $types, ...$params);
    if (!mysqli_stmt_execute($stChk)) throw new Exception('Cek detail error: ' . mysqli_stmt_error($stChk));
    $resChk = mysqli_stmt_get_result($stChk);
    $found  = [];
    while ($row = mysqli_fetch_assoc($resChk)) {
        $found[(string)$row['tracing_id']] = strtolower(trim((string)($row['lock_status'] ?? 'lock')));
    }
    mysqli_stmt_close($stChk);

    foreach ($clean as $tid => $r) {
        $tid = (string)$tid;
        if (!isset($found[$tid])) {
            throw new Exception('Tracing ID tidak ditemukan pada closure ini: ' . $tid, 400);
        }
        if (in_array($found[$tid], ['unlock', 'unlocked'], true)) {
            throw new Exception('Baris ' . $tid . ' sudah unlocked, tidak perlu di-request lagi.', 409);
        }
        if ($found[$tid] === 'waiting_approval') {
            throw new Exception('Baris ' . $tid . ' sudah di-request dan menunggu approval PM (Closure).', 409);
        }
    }

    $stUp = mysqli_prepare($conn_mysql, "
        UPDATE detail_closure
           SET lock_status = 'waiting_approval',
               lock_remark = ?,
               lock_date   = ?
         WHERE closure_id = ?
           AND tracing_id = ?
    ");
    if (!$stUp) throw new Exception('Prepare update detail error: ' . mysqli_error($conn_mysql));
    $requestItems = [];
    foreach ($clean as $tid => $r) {
        $tid = (string)$tid;
        mysqli_stmt_bind_param($stUp, 'ssss', $r, $now, $closure_id, $tid);
        if (!mysqli_stmt_execute($stUp)) throw new Exception('Update detail error: ' . mysqli_stmt_error($stUp));
        $requestItems[] = ['tracing_id' => $tid, 'remark' => $r];
    }
    mysqli_stmt_close($stUp);

    mysqli_commit($conn_mysql);
    out(200, [
        'success'          => true,
        'message'          => count($requestItems) . ' closure di-request untuk di-unlock. Menunggu approval PM (Closure).',
        'closure_id'       => $closure_id,
        'survey_status'    => $status_now,
        'rollback_request' => ['type' => 'edit', 'items' => $requestItems, 'by' => $session_user, 'at' => $now],
    ]);
} catch (Exception $e) {
    mysqli_rollback($conn_mysql);
    $code = (int)$e->getCode();
    if ($code < 400 || $code > 599) $code = 500;
    out($code, ['success' => false, 'message' => $e->getMessage()]);
}