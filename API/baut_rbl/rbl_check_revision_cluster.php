<?php
// ──────────────────────────────────────────────────────────────────────────────
//  API Check Revision Cluster — RBL
//  POST /API/baut_rbl/rbl_check_revision_cluster.php
//  Body JSON: { cluster_id, fdt_id, pid }
//
//  Validasi:
//    1. Cari cluster di rbl_bast yang cocok vendor (contractor_lm atau contractor_feeder)
//    2. Cek apakah ada revisi LM (dari contra_rbl_baut_list_lm, total_hp != hp_final)
//       ATAU revisi FD (dari contra_rbl_baut_list_fd, total_hp != hp_final)
//    3. Kembalikan data beserta field 'source' = 'lm' atau 'fd'
//       (jika keduanya revision, prioritaskan berdasarkan pid yang cocok)
// ──────────────────────────────────────────────────────────────────────────────
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'], 'BAUT (RBL)')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

$body       = json_decode(file_get_contents('php://input'), true);
$cluster_id = trim($body['cluster_id'] ?? '');
$fdt_id     = trim($body['fdt_id']     ?? '');
$pid        = trim($body['pid']        ?? '');
$vendor     = $_SESSION['vendor'] ?? '';

if (!$cluster_id || !$fdt_id || !$pid) {
    echo json_encode(['success' => false, 'message' => 'Cluster ID, FDT ID, dan PID wajib diisi.']);
    exit;
}

// ── Ambil data rbl_bast + master ─────────────────────────────────────────────
$stmt = mysqli_prepare($conn_mysql, "
    SELECT
        b.cluster_id, b.fdt_id, b.pid_lm, b.pid_feeder,
        b.contractor_lm, b.contractor_feeder,
        b.city, b.region, b.hp_final, b.number,
        m.sufix_permit, m.olt_id, m.node_id,
        COALESCE(m.cluster_name, b.cluster_id) AS cluster_name
    FROM rbl_bast b
    LEFT JOIN master_rbl m ON m.cluster_id = b.cluster_id
    WHERE b.cluster_id = ? AND b.fdt_id = ?
      AND (b.pid_lm = ? OR b.pid_feeder = ?)
      AND (b.contractor_lm = ? OR b.contractor_feeder = ?)
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, 'ssssss', $cluster_id, $fdt_id, $pid, $pid, $vendor, $vendor);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan atau vendor tidak cocok.']);
    exit;
}

$hp_final = (float)($row['hp_final'] ?? 0);

// ── Tentukan source berdasarkan PID yang dikirim ─────────────────────────────
$pid_matches_lm = ($pid === $row['pid_lm']);
$pid_matches_fd = ($pid === $row['pid_feeder']);

// ── Cek LM revision ──────────────────────────────────────────────────────────
$lm_revision = null;
if ($pid_matches_lm) {
    $chk_lm = mysqli_prepare($conn_mysql, "
        SELECT no_baut, total_hp, total_lines, total_fat, created, create_by, number
        FROM contra_rbl_baut_list_lm
        WHERE cluster_id = ?
        ORDER BY COALESCE(revision_date, created) DESC   -- <-- ubah ini
        LIMIT 1
    ");
    mysqli_stmt_bind_param($chk_lm, 's', $cluster_id);
    mysqli_stmt_execute($chk_lm);
    $lm_row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk_lm));
    mysqli_stmt_close($chk_lm);

    if ($lm_row
        && !empty($lm_row['no_baut'])
        && $lm_row['no_baut'] !== '0'
        && $lm_row['total_hp'] !== null
        && (float)$lm_row['total_hp'] !== $hp_final
    ) {
        $lm_revision = $lm_row;
    }
}

// ── Cek FD revision ──────────────────────────────────────────────────────────
$fd_revision = null;
if ($pid_matches_fd) {
    $chk_fd = mysqli_prepare($conn_mysql, "
        SELECT no_baut, total_hp, total_core_used, created, create_by, number
        FROM contra_rbl_baut_list_fd
        WHERE cluster_id = ?
        ORDER BY COALESCE(revision_date, created) DESC   -- <-- ubah ini
        LIMIT 1
    ");
    mysqli_stmt_bind_param($chk_fd, 's', $cluster_id);
    mysqli_stmt_execute($chk_fd);
    $fd_row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk_fd));
    mysqli_stmt_close($chk_fd);

    if ($fd_row
        && !empty($fd_row['no_baut'])
        && $fd_row['no_baut'] !== '0'
        && $fd_row['total_hp'] !== null
        && (float)$fd_row['total_hp'] !== $hp_final
    ) {
        $fd_revision = $fd_row;
    }
}

// ── Tidak ada yang revision ───────────────────────────────────────────────────
if (!$lm_revision && !$fd_revision) {
    echo json_encode(['success' => false, 'message' => 'Cluster ini bukan berstatus BAUT HP Revision (LM maupun FD).']);
    exit;
}

// ── Pilih source yang aktif (prioritas: LM jika pid cocok lm, FD jika pid cocok fd) ─
$source      = null;
$baut_row    = null;

if ($lm_revision) {
    $source   = 'lm';
    $baut_row = $lm_revision;
} elseif ($fd_revision) {
    $source   = 'fd';
    $baut_row = $fd_revision;
}

// ── Susun response data ───────────────────────────────────────────────────────
echo json_encode([
    'success' => true,
    'data'    => [
        // Info project
        'permit_id'      => $row['sufix_permit']   ?? '-',
        'cluster_id'     => $row['cluster_id'],
        'cluster_name'   => $row['cluster_name']   ?? '-',
        'fdt_id'         => $row['fdt_id'],
        'olt_id'         => $row['olt_id']          ?? '-',
        'node_id'        => $row['node_id']         ?? '-',
        'city'           => $row['city']            ?? '-',
        'region'         => $row['region']          ?? '-',
        'contractor_lm'  => $row['contractor_lm']   ?? '-',
        'contractor_fd'  => $row['contractor_feeder'] ?? '-',
        'pid'            => $pid,
        'pid_lm'         => $row['pid_lm']          ?? '-',
        'pid_feeder'     => $row['pid_feeder']       ?? '-',
        // HP
        'hp_final'       => $row['hp_final'],
        'hp_project'     => $row['hp_final'],        // alias untuk konsistensi dengan frontend
        // Revision BAUT info
        'source'         => $source,                 // 'lm' | 'fd'
        'no_baut'        => $baut_row['no_baut']     ?? '',
        'prev_total_hp'  => $baut_row['total_hp']    ?? null,
        'baut_created'   => $baut_row['created']     ?? '-',
        'baut_create_by' => $baut_row['create_by']   ?? '-',
        'baut_number'    => $baut_row['number']      ?? '-',
    ],
]);

mysqli_close($conn_mysql);