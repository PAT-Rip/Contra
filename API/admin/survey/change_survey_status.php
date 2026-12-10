<?php

/**
 * API/admin/survey/change_survey_status.php
 * Toggle status survey area Closure (tombol "Change" di kolom Status, Survey Details).
 *
 * Akses : Admin(Closure), PM (Closure), Super Admin
 *
 * Input (POST JSON):
 *   closure_id : ID closure di summary_closure (CLR-XXXXXX)
 *
 * Aksi (hanya dua status ini yang boleh di-toggle):
 *   06. No Need     → 04. NY Progress
 *   04. NY Progress → 06. No Need
 *   (status lain ditolak)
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

const NY_PROGRESS_STATUS = '04. NY Progress';
const NO_NEED_STATUS     = '06. No Need';

session_start();

$allowed = ['Admin(Closure)', 'PM (Closure)', 'Super Admin'];
if (empty($_SESSION['user_id']) || !in_array(($_SESSION['access'] ?? ''), $allowed, true)) {
    out(403, ['success' => false, 'message' => 'Forbidden']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(405, ['success' => false, 'message' => 'Method not allowed']);
}

require_once '../../../backend/config.php';

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$closure_id = trim((string)($in['closure_id'] ?? ''));
if ($closure_id === '') {
    out(400, ['success' => false, 'message' => 'closure_id wajib diisi.']);
}

// Label lama tetap dikenali (sama dengan normalize_closure_status di get_survey_closure_summary.php)
function normalize_status($status)
{
    $s = trim((string)$status);
    if ($s === '04. NY Splicing') return NY_PROGRESS_STATUS;
    return $s;
}

mysqli_begin_transaction($conn_mysql);
try {
    // Kunci baris agar tidak balapan dengan aksi lain
    $st = mysqli_prepare($conn_mysql, "SELECT survey_status FROM summary_closure WHERE closure_id = ? FOR UPDATE");
    if (!$st) throw new Exception('Prepare SELECT gagal: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($st, 's', $closure_id);
    mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);

    if (!$row) {
        mysqli_rollback($conn_mysql);
        out(404, ['success' => false, 'message' => 'Data closure tidak ditemukan.']);
    }

    $raw_status = (string)$row['survey_status'];
    $current    = normalize_status($raw_status);

    if ($current === NO_NEED_STATUS) {
        $new = NY_PROGRESS_STATUS;
    } elseif ($current === NY_PROGRESS_STATUS) {
        $new = NO_NEED_STATUS;
    } else {
        mysqli_rollback($conn_mysql);
        out(409, [
            'success' => false,
            'message' => 'Status saat ini (' . ($current !== '' ? $current : '-') . ') tidak bisa diubah. Hanya 04. NY Progress atau 06. No Need.',
        ]);
    }

    $up = mysqli_prepare($conn_mysql, "UPDATE summary_closure SET survey_status = ? WHERE closure_id = ? AND survey_status = ?");
    if (!$up) throw new Exception('Prepare UPDATE gagal: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($up, 'sss', $new, $closure_id, $raw_status);
    if (!mysqli_stmt_execute($up)) {
        throw new Exception('UPDATE summary_closure gagal: ' . mysqli_stmt_error($up));
    }
    $affected = mysqli_stmt_affected_rows($up);
    mysqli_stmt_close($up);

    if ($affected < 1) {
        mysqli_rollback($conn_mysql);
        out(409, ['success' => false, 'message' => 'Status sudah berubah oleh pengguna lain. Silakan refresh.']);
    }

    mysqli_commit($conn_mysql);
} catch (Exception $e) {
    mysqli_rollback($conn_mysql);
    out(500, ['success' => false, 'message' => $e->getMessage()]);
}

out(200, [
    'success'       => true,
    'message'       => "Status berhasil diubah: $current → $new.",
    'closure_id'    => $closure_id,
    'old_status'    => $current,
    'survey_status' => $new,
]);
