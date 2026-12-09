<?php
/**
 * API/admin/survey/rollback_survey_rbl.php
 * Rollback survey: 02. Done Survey -> 03. Partial Survey
 * Method: POST (JSON) { "permit_id": "...", "remark": "..." }
 */
ini_set('display_errors', 0);
error_reporting(E_ALL);
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json');

function json_out($code, $payload)
{
    http_response_code($code);
    echo json_encode($payload);
    exit;
}

set_exception_handler(function ($e) {
    json_out(500, ['success' => false, 'message' => $e->getMessage()]);
});
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    json_out(500, ['success' => false, 'message' => "$errstr in $errfile line $errline"]);
});

session_start();
$access  = $_SESSION['access'] ?? '';
$allowed = ['Super Admin', 'Admin(Closure)', 'PM (Closure)'];
if (empty($_SESSION['user_id']) || !in_array($access, $allowed)) {
    json_out(403, ['success' => false, 'message' => 'Forbidden']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(405, ['success' => false, 'message' => 'Method not allowed']);
}

require_once '../../../backend/config.php';

// Status yang boleh di-rollback (harus sama dengan ROLLBACK_ALLOWED_STATUSES di page)
$rollbackAllowed = ['02. Done Survey'];
$targetStatus    = '03. Partial Survey';

$in       = json_decode(file_get_contents('php://input'), true) ?: [];
$permitId = trim((string)($in['permit_id'] ?? ''));
$remark   = trim((string)($in['remark'] ?? ''));

if ($permitId === '') json_out(422, ['success' => false, 'message' => 'permit_id wajib diisi']);
if ($remark === '')   json_out(422, ['success' => false, 'message' => 'Remark wajib diisi']);
if (mb_strlen($remark) > 500) json_out(422, ['success' => false, 'message' => 'Remark maksimal 500 karakter']);

$today       = date('Y-m-d');
$remarkEntry = '[' . $today . '] ' . $remark; // diberi tanggal supaya sejajar dengan rollback_date

mysqli_report(MYSQLI_REPORT_OFF);
mysqli_begin_transaction($conn_mysql);

try {
    // 1. Kunci & cek status saat ini di ld_summary_rbl
    $stmt = mysqli_prepare($conn_mysql, "SELECT survey_status FROM ld_summary_rbl WHERE permit_id = ? FOR UPDATE");
    if (!$stmt) throw new Exception('Prepare error: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stmt, 's', $permitId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$row) {
        throw new Exception('Data survey untuk permit ini tidak ditemukan');
    }
    if (!in_array($row['survey_status'], $rollbackAllowed, true)) {
        throw new Exception('Status saat ini (' . $row['survey_status'] . ') tidak bisa di-rollback');
    }

    // 2a. ld_summary_rbl: status, kondisi, plan, partial_date, rollback_date & rollback_remark
    //     (survey_condition, rollback_date, rollback_remark hanya ada di ld_summary_rbl)
    $sqlSummary = "
        UPDATE ld_summary_rbl SET
            survey_status    = ?,
            survey_condition = 'Partial',
            plan_survey      = 'Partial',
            partial_date     = IF(partial_date IS NULL, survey_time, partial_date),
            rollback_date    = CONCAT_WS(', ', NULLIF(rollback_date, ''), ?),
            rollback_remark  = CONCAT_WS(' | ', NULLIF(rollback_remark, ''), ?)
        WHERE permit_id = ?";
    $stmt = mysqli_prepare($conn_mysql, $sqlSummary);
    if (!$stmt) throw new Exception('Prepare error (ld_summary_rbl): ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stmt, 'ssss', $targetStatus, $today, $remarkEntry, $permitId);
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception('Update error (ld_summary_rbl): ' . $err);
    }
    mysqli_stmt_close($stmt);

    // 2b. ld_survey_rbl: status, plan, partial_date saja
    $sqlSurvey = "
        UPDATE ld_survey_rbl SET
            survey_status = ?,
            plan_survey   = 'Partial',
            partial_date  = IF(partial_date IS NULL, survey_time, partial_date)
        WHERE permit_id = ?";
    $stmt = mysqli_prepare($conn_mysql, $sqlSurvey);
    if (!$stmt) throw new Exception('Prepare error (ld_survey_rbl): ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stmt, 'ss', $targetStatus, $permitId);
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception('Update error (ld_survey_rbl): ' . $err);
    }
    mysqli_stmt_close($stmt);

    mysqli_commit($conn_mysql);
    json_out(200, ['success' => true, 'message' => 'Rollback berhasil', 'survey_status' => $targetStatus]);
} catch (Exception $e) {
    mysqli_rollback($conn_mysql);
    json_out(400, ['success' => false, 'message' => $e->getMessage()]);
}