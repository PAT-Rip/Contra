<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

if (mysqli_connect_errno()) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . mysqli_connect_error()]);
    exit;
}

$year_filter        = isset($_GET['year'])        ? trim($_GET['year'])        : '';
$status_filter      = isset($_GET['status'])      ? trim($_GET['status'])      : '';
$status_sap_be_lm_filter = isset($_GET['status_sap_be_lm']) ? trim($_GET['status_sap_be_lm']) : '';
$status_sap_be_fd_filter = isset($_GET['status_sap_be_fd']) ? trim($_GET['status_sap_be_fd']) : '';
$vendor_filters     = isset($_GET['vendor']) && is_array($_GET['vendor'])
    ? array_filter(array_map('trim', $_GET['vendor']))
    : [];
$type               = isset($_GET['type'])   ? trim($_GET['type'])   : 'lm';

// ATP value constant (untuk BAUT Complete)
define('ATP_APPROVED', '01. ATP Approved');

// Teco Done constant (untuk Ready for BAUT)
define('TECO_DONE', 'Teco Done');

// BAUT type constant (untuk BAUT Complete khusus RBL)
define('BAUT_TYPE_ATP_ONSITE', 'ATP Onsite');

// ── Available years ──────────────────────────────────────────────────────────
$sql_years = "SELECT DISTINCT year_full FROM rbl_bast
              WHERE year_full IS NOT NULL AND year_full != ''
              ORDER BY year_full DESC";
$years_result = mysqli_query($conn_mysql, $sql_years);
$available_years = [];
if ($years_result) {
    while ($yrow = mysqli_fetch_assoc($years_result)) {
        $available_years[] = $yrow['year_full'];
    }
}

// ── Available vendors (dropdown) ─────────────────────────────────────────────
$vendor_col    = $type === 'lm' ? 'contractor_lm' : 'contractor_feeder';
$sql_vendors   = "SELECT DISTINCT $vendor_col FROM rbl_bast
                  WHERE $vendor_col IS NOT NULL AND $vendor_col != '' AND $vendor_col != '0'
                  ORDER BY $vendor_col ASC";
$vendors_result = mysqli_query($conn_mysql, $sql_vendors);
$available_vendors = [];
if ($vendors_result) {
    while ($vrow = mysqli_fetch_assoc($vendors_result)) {
        $available_vendors[] = $vrow[$vendor_col];
    }
}

// ── Build WHERE conditions ───────────────────────────────────────────────────
$conditions = [];

if ($year_filter !== '') {
    $year_esc = mysqli_real_escape_string($conn_mysql, $year_filter);
    $conditions[] = "b.year_full = '$year_esc'";
}

if (!empty($vendor_filters)) {
    $escaped = array_map(fn($v) => "'" . mysqli_real_escape_string($conn_mysql, $v) . "'", $vendor_filters);
    $vendor_col_filter = ($type === 'lm') ? 'b.contractor_lm' : 'b.contractor_feeder';
    $conditions[] = "$vendor_col_filter IN (" . implode(',', $escaped) . ")";
}

if ($status_sap_be_lm_filter !== '') {
    if ($status_sap_be_lm_filter === 'Teco Done') {
        $conditions[] = "b.status_be_lm = 'Teco Done'";
    } elseif ($status_sap_be_lm_filter === 'Not Yet Eligible') {
        $conditions[] = "(b.status_be_lm IS NULL OR b.status_be_lm != 'Teco Done')";
    }
}

if ($status_sap_be_fd_filter !== '') {
    if ($status_sap_be_fd_filter === 'Teco Done') {
        $conditions[] = "b.status_be_fd = 'Teco Done'";
    } elseif ($status_sap_be_fd_filter === 'Not Yet Eligible') {
        $conditions[] = "(b.status_be_fd IS NULL OR b.status_be_fd != 'Teco Done')";
    }
}

/*
 * NOTE: Filter status ('status') TIDAK diterapkan di sini (SQL WHERE).
 * Status (BAUT Complete / BAUT Submitted / Ready for BAUT / Requirements
 * Incomplete / BAUT HP Revision) dihitung ulang per cluster_id di PHP
 * (lihat blok "Hitung status per cluster_id" di bawah), lalu $status_filter
 * diterapkan SETELAH proses dedup selesai. Ini supaya SATU-SATUNYA sumber
 * kebenaran soal status adalah logika PHP tsb — tidak ada logika ganda yang
 * bisa saling divergen antara SQL dan PHP (sumber bug sebelumnya).
 */

if ($type === 'lm') {
    // ── LM: semua baris dengan contractor_lm terisi ──────────────────────────
    $conditions[] = "b.contractor_lm IS NOT NULL AND b.contractor_lm != ''";
} else {
    // ── FD: contractor_feeder terisi, exclude yang vendor-nya sama dengan LM ─
    $conditions[] = "b.contractor_feeder IS NOT NULL AND b.contractor_feeder != '' AND b.contractor_feeder != '0'";
    $conditions[] = "(b.contractor_lm IS NULL OR b.contractor_lm = '' OR b.contractor_lm != b.contractor_feeder)";
}

// ── Query utama ──────────────────────────────────────────────────────────────
$sql = "SELECT
            b.cluster_id,
            b.cluster_name,
            b.fdt_id,
            b.pid_lm,
            b.pid_feeder,
            b.city,
            b.contractor_lm,
            b.contractor_feeder,
            b.status_doc_atp_lm,
            b.status_doc_atp_fd,
            b.baut_type_lm,
            b.baut_type_fd,
            b.status_be_lm,
            b.status_be_fd,
            b.general_status_lm_and_feeder,
            b.strand_lm,
            b.strand_fd,
            b.abd_feeder,
            b.remarks_abd_feeder,
            b.baut_lm,
            b.baut_fd,
            b.hp_final,
            lm_baut.no_baut     AS no_baut_lm,
            lm_baut.total_hp    AS total_hp_lm,
            fd_baut.no_baut     AS no_baut_fd,
            fd_baut.total_hp    AS total_hp_fd
        FROM rbl_bast b
        LEFT JOIN (
            SELECT lm1.cluster_id, lm1.no_baut, lm1.total_hp
            FROM contra_rbl_baut_list_lm lm1
            INNER JOIN (
                SELECT cluster_id, MAX(COALESCE(revision_date, '1900-01-01')) AS max_date
                FROM contra_rbl_baut_list_lm
                WHERE no_baut IS NOT NULL AND no_baut != ''
                GROUP BY cluster_id
            ) lm2 ON lm1.cluster_id = lm2.cluster_id
                  AND COALESCE(lm1.revision_date, '1900-01-01') = lm2.max_date
            GROUP BY lm1.cluster_id
        ) lm_baut ON lm_baut.cluster_id = b.cluster_id
        LEFT JOIN (
            SELECT fd1.cluster_id, fd1.no_baut, fd1.total_hp
            FROM contra_rbl_baut_list_fd fd1
            INNER JOIN (
                SELECT cluster_id, MAX(COALESCE(revision_date, '1900-01-01')) AS max_date
                FROM contra_rbl_baut_list_fd
                WHERE no_baut IS NOT NULL AND no_baut != ''
                GROUP BY cluster_id
            ) fd2 ON fd1.cluster_id = fd2.cluster_id
                  AND COALESCE(fd1.revision_date, '1900-01-01') = fd2.max_date
            GROUP BY fd1.cluster_id
        ) fd_baut ON fd_baut.cluster_id = b.cluster_id";

if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

$result = mysqli_query($conn_mysql, $sql);

if (!$result) {
    error_log("Query Error: " . mysqli_error($conn_mysql));
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

// ── Hitung status per cluster_id (deduplikasi) ──────────────────────────────
$status_priority = [
    'Ready for BAUT'            => 1,
    'Requirements Incomplete'   => 2,
    'BAUT Complete'             => 3,
    'BAUT Submitted'            => 4,
    'BAUT HP Revision'          => 5,
];

$cluster_map = [];

while ($row = mysqli_fetch_assoc($result)) {
    $atp_lm     = trim($row['status_doc_atp_lm'] ?? '');
    $atp_fd     = trim($row['status_doc_atp_fd']  ?? '');
    $be_lm      = trim($row['status_be_lm'] ?? '');
    $be_fd      = trim($row['status_be_fd']  ?? '');
    $gen_status = trim($row['general_status_lm_and_feeder'] ?? '');
    $strand_lm  = trim($row['strand_lm'] ?? '');
    $strand_fd  = trim($row['strand_fd']  ?? '');
    $abd        = trim($row['abd_feeder'] ?? '');
    $con_lm     = trim($row['contractor_lm'] ?? '');
    $con_fd     = trim($row['contractor_feeder'] ?? '');
    $cluster_id = trim($row['cluster_id'] ?? '');

    // Cek no_baut dari subquery — ada nilai = true, kosong/null = false
    $has_no_baut_lm = !empty(trim($row['no_baut_lm'] ?? ''));
    $has_no_baut_fd = !empty(trim($row['no_baut_fd'] ?? ''));

    $no_baut_lm  = trim($row['no_baut_lm'] ?? '');
    $no_baut_fd  = trim($row['no_baut_fd'] ?? '');
    $baut_type_lm = trim($row['baut_type_lm'] ?? '');
    $baut_type_fd = trim($row['baut_type_fd'] ?? '');
    $hp_final    = $row['hp_final'];
    $total_hp_lm = $row['total_hp_lm'];
    $total_hp_fd = $row['total_hp_fd'];

    $same_vendor = ($con_lm !== '' && $con_fd !== '' && $con_lm === $con_fd);
    $gen_ok      = ($gen_status === '01.a. Construction Done (Doc Completed)');
    $abd_ok      = in_array($abd, ['4. Doc Complete', '5. No Need Doc Feeder'], true);

    if ($type === 'lm') {
        $row['contractor'] = $con_lm;

        if ($same_vendor) {
            // FD Activity Cancelled + LM Teco Done → hanya cek sisi LM saja
            // (seragam dengan rbl_get_baut_data.php, rbl_check_cluster.php, rbl_get_options.php)
            $fd_cancelled = in_array(strtolower($be_fd), ['activity cancelled', 'activity canceled'], true);
            $lm_only      = $fd_cancelled && strtolower($be_lm) === 'teco done';

            if ($lm_only) {
                $hp_mismatch = $has_no_baut_lm
                    && $total_hp_lm !== null && $hp_final !== null
                    && (float)$total_hp_lm !== (float)$hp_final;

                $baut_complete = ($atp_lm === ATP_APPROVED)
                    || ($baut_type_lm === BAUT_TYPE_ATP_ONSITE);

                $baut_submitted = $has_no_baut_lm;

                $req_met = $gen_ok
                    && ($strand_lm === 'Done')
                    && $abd_ok
                    && !$has_no_baut_lm;

                if ($hp_mismatch) {
                    $status = 'BAUT HP Revision';
                } elseif ($baut_complete) {
                    $status = 'BAUT Complete';
                } elseif ($baut_submitted) {
                    $status = 'BAUT Submitted';
                } elseif ($be_lm === TECO_DONE && $req_met) {
                    $status = 'Ready for BAUT';
                } else {
                    $status = 'Requirements Incomplete';
                }
            } else {
            // BAUT HP Revision: ada no_baut AND total_hp ≠ hp_final
            $hp_mismatch = ($has_no_baut_lm || $has_no_baut_fd)
                && (
                    ($has_no_baut_lm && $total_hp_lm !== null && $hp_final !== null && (float)$total_hp_lm !== (float)$hp_final)
                    || ($has_no_baut_fd && $total_hp_fd !== null && $hp_final !== null && (float)$total_hp_fd !== (float)$hp_final)
                );

            // BAUT Complete: ATP Approved, atau baut_type_lm = ATP Onsite
            // (tanpa cek no_baut)
            $baut_complete = ($atp_lm === ATP_APPROVED && $atp_fd === ATP_APPROVED)
                || ($baut_type_lm === BAUT_TYPE_ATP_ONSITE);

            // BAUT Submitted: ada no_baut
            $baut_submitted = $has_no_baut_lm || $has_no_baut_fd;

            // Ready for BAUT: requirement terpenuhi AND no_baut KOSONG
            $req_met = $gen_ok
                && ($strand_lm === 'Done') && ($strand_fd === 'Done')
                && $abd_ok
                && !$has_no_baut_lm && !$has_no_baut_fd;

            if ($hp_mismatch) {
                $status = 'BAUT HP Revision';
            } elseif ($baut_complete) {
                $status = 'BAUT Complete';
            } elseif ($baut_submitted) {
                $status = 'BAUT Submitted';
            } elseif ($be_lm === TECO_DONE && $be_fd === TECO_DONE && $req_met) {
                $status = 'Ready for BAUT';
            } else {
                $status = 'Requirements Incomplete';
            }
            }
        } else {
            // BAUT HP Revision: ada no_baut AND total_hp ≠ hp_final
            $hp_mismatch = $has_no_baut_lm
                && $total_hp_lm !== null && $hp_final !== null
                && (float)$total_hp_lm !== (float)$hp_final;

            // BAUT Complete: ATP Approved, atau baut_type_lm = ATP Onsite
            // (tanpa cek no_baut)
            $baut_complete = ($atp_lm === ATP_APPROVED)
                || ($baut_type_lm === BAUT_TYPE_ATP_ONSITE);

            // BAUT Submitted: ada no_baut
            $baut_submitted = $has_no_baut_lm;

            // Ready for BAUT: requirement terpenuhi AND no_baut KOSONG
            $req_met = $gen_ok
                && ($strand_lm === 'Done')
                && $abd_ok
                && !$has_no_baut_lm;

            if ($hp_mismatch) {
                $status = 'BAUT HP Revision';
            } elseif ($baut_complete) {
                $status = 'BAUT Complete';
            } elseif ($baut_submitted) {
                $status = 'BAUT Submitted';
            } elseif ($be_lm === TECO_DONE && $req_met) {
                $status = 'Ready for BAUT';
            } else {
                $status = 'Requirements Incomplete';
            }
        }
    } else {
        $row['contractor'] = $con_fd;

        // BAUT HP Revision: ada no_baut AND total_hp ≠ hp_final
        $hp_mismatch = $has_no_baut_fd
            && $total_hp_fd !== null && $hp_final !== null
            && (float)$total_hp_fd !== (float)$hp_final;

        // BAUT Complete: ATP Approved, atau baut_type_fd = ATP Onsite
        // (tanpa cek no_baut)
        $baut_complete = ($atp_fd === ATP_APPROVED)
            || ($baut_type_fd === BAUT_TYPE_ATP_ONSITE);

        // BAUT Submitted: ada no_baut
        $baut_submitted = $has_no_baut_fd;

        // Ready for BAUT: requirement terpenuhi AND no_baut KOSONG
        $req_met = $gen_ok
            && ($strand_fd === 'Done')
            && $abd_ok
            && !$has_no_baut_fd;

        if ($hp_mismatch) {
            $status = 'BAUT HP Revision';
        } elseif ($baut_complete) {
            $status = 'BAUT Complete';
        } elseif ($baut_submitted) {
            $status = 'BAUT Submitted';
        } elseif ($be_fd === TECO_DONE && $req_met) {
            $status = 'Ready for BAUT';
        } else {
            $status = 'Requirements Incomplete';
        }
    }

    $row['status'] = $status;

    // Simpan ke cluster_map — pertahankan status prioritas tertinggi
    if (!isset($cluster_map[$cluster_id])) {
        $cluster_map[$cluster_id] = $row;
    } else {
        $existing_priority = $status_priority[$cluster_map[$cluster_id]['status']] ?? 99;
        $new_priority      = $status_priority[$status] ?? 99;
        if ($new_priority < $existing_priority) {
            $cluster_map[$cluster_id] = $row;
        }
    }
}

$data = array_values($cluster_map);

// ── Terapkan filter status (jika dipilih) — setelah dedup, di sini status per
//    cluster sudah pasti final dan konsisten dengan pivot table ───────────────
if ($status_filter !== '') {
    $data = array_values(array_filter($data, function ($row) use ($status_filter) {
        return $row['status'] === $status_filter;
    }));
}

echo json_encode([
    'success'          => true,
    'availableYears'   => $available_years,
    'selectedYear'     => $year_filter,
    'availableVendors' => $available_vendors,
    'selectedVendors'  => array_values($vendor_filters),
    'selectedStatus'   => $status_filter,
    'selectedStatusSapBeLm' => $status_sap_be_lm_filter,
    'selectedStatusSapBeFd' => $status_sap_be_fd_filter,
    'type'             => $type,
    'data'             => array_values($data),
    'total'            => count($data)
]);