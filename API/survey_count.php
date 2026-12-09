<?php
// ──────────────────────────────────────────────────────────────────────
//  API/survey_count.php
//  Mengembalikan jumlah boundary yang tersedia (belum Done) untuk
//  vendor dari session, dipakai modal "Pilih Jenis Survey" pada
//  akses Survey (Both).
//
//  Response:
//    { "b2s": <int>, "rbl": <int> }
// ──────────────────────────────────────────────────────────────────────

ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_start();

header('Content-Type: application/json');

// ── Auth: hanya boleh diakses oleh Survey (Both) yang sedang login ──
if (
    empty($_SESSION['user_id']) ||
    !in_array($_SESSION['access'] ?? '', ['Survey (Both)', 'Survey (B2S)', 'Survey (RBL)'], true)
) {
    http_response_code(403);
    echo json_encode(['b2s' => 0, 'rbl' => 0, 'error' => 'Unauthorized']);
    exit;
}

$vendor = $_SESSION['vendor'] ?? '';
if ($vendor === '') {
    echo json_encode(['b2s' => 0, 'rbl' => 0, 'error' => 'Vendor not set']);
    exit;
}

// ── DB connection (sesuaikan path dengan project Anda) ──
require_once __DIR__ . '/../backend/config.php'; // pastikan $conn_mysql tersedia

// ── Hitung B2S ──────────────────────────────────────────────────────
$b2s_count = 0;
$stmt = mysqli_prepare($conn_mysql, "
    SELECT COUNT(*) AS cnt
    FROM (
        SELECT DISTINCT m.fdt_name, m.project_type
        FROM   master_ld_b2s m
        WHERE  m.vendor = ?
          AND  m.fdt_name IS NOT NULL AND m.fdt_name <> ''
          AND  m.survey_status IN ('03. Partial Survey', '04. On Schedule', '05. NY Schedule')
          AND  NOT EXISTS (
              SELECT 1 FROM ld_summary_b2s s
              WHERE  s.vendor        = m.vendor
                AND  s.city          = m.city
                AND  s.boundary_name = m.fdt_name                
                AND  s.survey_status = '02. Done Survey'
          )
    ) AS sub
");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $vendor);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $b2s_count = (int)($row['cnt'] ?? 0);
    mysqli_stmt_close($stmt);
} else {
    error_log('survey_count.php - prepare B2S gagal: ' . mysqli_error($conn_mysql));
}

// ── Hitung RBL ──────────────────────────────────────────────────────
$rbl_count = 0;
$stmt = mysqli_prepare($conn_mysql, "
    SELECT COUNT(*) AS cnt
    FROM (
        SELECT DISTINCT m.cluster_name, m.project_type
        FROM   master_ld_rbl m
        WHERE  m.vendor = ?
          AND  m.cluster_name IS NOT NULL AND m.cluster_name <> ''
          AND  m.survey_status IN ('03. Partial Survey', '04. On Schedule', '05. NY Schedule')
          AND  NOT EXISTS (
              SELECT 1 FROM ld_summary_rbl s
              WHERE  s.vendor        = m.vendor
                AND  s.city          = m.city
                AND  s.boundary_name = m.cluster_name
                AND  s.project_type  = m.project_type
                AND  s.survey_status = '02. Done Survey'
          )
    ) AS sub
");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $vendor);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $rbl_count = (int)($row['cnt'] ?? 0);
    mysqli_stmt_close($stmt);
} else {
    error_log('survey_count.php - prepare RBL gagal: ' . mysqli_error($conn_mysql));
}

echo json_encode([
    'b2s' => $b2s_count,
    'rbl' => $rbl_count,
]);