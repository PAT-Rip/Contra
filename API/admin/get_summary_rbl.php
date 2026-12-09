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

$year_filter    = isset($_GET['year'])   ? trim($_GET['year'])   : '';
$type           = isset($_GET['type'])   ? trim($_GET['type'])   : 'lm';
$vendor_filters = isset($_GET['vendor']) && is_array($_GET['vendor'])
    ? array_filter(array_map('trim', $_GET['vendor']))
    : [];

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

// ── Available vendors ────────────────────────────────────────────────────────
$vendor_col_rbl = ($type === 'lm') ? 'contractor_lm' : 'contractor_feeder';
$sql_vendors_rbl = "SELECT DISTINCT $vendor_col_rbl FROM rbl_bast
                    WHERE $vendor_col_rbl IS NOT NULL AND $vendor_col_rbl != '' AND $vendor_col_rbl != '0'
                    ORDER BY $vendor_col_rbl ASC";
$vendors_result_rbl = mysqli_query($conn_mysql, $sql_vendors_rbl);
$available_vendors = [];
if ($vendors_result_rbl) {
    while ($vrow = mysqli_fetch_assoc($vendors_result_rbl)) {
        $available_vendors[] = $vrow[$vendor_col_rbl];
    }
}

// ── Base WHERE (year filter) ─────────────────────────────────────────────────
$where_parts = [];
if ($year_filter !== '') {
    $year_esc      = mysqli_real_escape_string($conn_mysql, $year_filter);
    $where_parts[] = "b.year_full = '$year_esc'";
}

if (!empty($vendor_filters)) {
    $escaped = array_map(fn($v) => "'" . mysqli_real_escape_string($conn_mysql, $v) . "'", $vendor_filters);
    $vendor_col_filter = ($type === 'lm') ? 'b.contractor_lm' : 'b.contractor_feeder';
    $where_parts[] = "$vendor_col_filter IN (" . implode(',', $escaped) . ")";
}

if ($type === 'lm') {
    // LM: semua baris dengan contractor_lm terisi (bukan NULL, '', atau '0')
    $where_parts[] = "b.contractor_lm IS NOT NULL AND b.contractor_lm != '' AND b.contractor_lm != '0'";
} else {
    // FD: contractor_feeder terisi (bukan NULL, '', atau '0'), exclude yang vendor-nya sama dengan LM
    $where_parts[] = "b.contractor_feeder IS NOT NULL AND b.contractor_feeder != '' AND b.contractor_feeder != '0'";
    $where_parts[] = "(b.contractor_lm IS NULL OR b.contractor_lm = '' OR b.contractor_lm != b.contractor_feeder)";
}

$where_clause = count($where_parts) > 0 ? " WHERE " . implode(' AND ', $where_parts) : "";

// ── Query dengan subquery cek no_baut di tabel contra ────────────────────────
$sql = "SELECT
            b.contractor_lm,
            b.contractor_feeder,
            b.cluster_id,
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
        ) fd_baut ON fd_baut.cluster_id = b.cluster_id" . $where_clause;

$result = mysqli_query($conn_mysql, $sql);

if (!$result) {
    error_log("Query Error: " . mysqli_error($conn_mysql));
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

// ── Pivot ────────────────────────────────────────────────────────────────────
// Deduplikasi per cluster_id: satu cluster_id hanya dihitung sekali.
// Prioritas status:
//   1. Ready for BAUT
//   2. Requirements Incomplete
//   3. BAUT Complete
//   4. Not Yet Eligible for BAUT
$status_priority = [
    'Ready for BAUT'            => 1,
    'Requirements Incomplete'   => 2,
    'BAUT Complete'             => 3,
    'BAUT Submitted'            => 4,
    'BAUT HP Revision'          => 5,
];

$cluster_map = []; // cluster_id => ['status' => ..., 'contractor' => ...]

while ($row = mysqli_fetch_assoc($result)) {
    $atp_lm      = trim($row['status_doc_atp_lm'] ?? '');
    $atp_fd      = trim($row['status_doc_atp_fd']  ?? '');
    $be_lm      = trim($row['status_be_lm'] ?? '');
    $be_fd      = trim($row['status_be_fd']  ?? '');
    $gen_status = trim($row['general_status_lm_and_feeder'] ?? '');
    $strand_lm  = trim($row['strand_lm'] ?? '');
    $strand_fd  = trim($row['strand_fd']  ?? '');
    $abd        = trim($row['abd_feeder'] ?? '');
    $baut_lm    = trim($row['baut_lm'] ?? '');
    $baut_fd    = trim($row['baut_fd']  ?? '');
    $baut_type_lm = trim($row['baut_type_lm'] ?? '');
    $baut_type_fd = trim($row['baut_type_fd'] ?? '');

    // Cek no_baut dari subquery — ada nilai = true, kosong/null = false
    $has_no_baut_lm = !empty(trim($row['no_baut_lm'] ?? ''));
    $has_no_baut_fd = !empty(trim($row['no_baut_fd'] ?? ''));

    $hp_final    = $row['hp_final'];
    $total_hp_lm = $row['total_hp_lm'];
    $total_hp_fd = $row['total_hp_fd'];

    $con_lm     = strtoupper(trim($row['contractor_lm'] ?? ''));
    $con_fd = strtoupper(trim($row['contractor_feeder'] ?? ''));
    $con_fd = ($con_fd === '0') ? '' : $con_fd;
    $cluster_id = trim($row['cluster_id'] ?? '');

    $same_vendor = ($con_lm !== '' && $con_fd !== '' && $con_lm === $con_fd);
    $gen_ok      = ($gen_status === '01.a. Construction Done (Doc Completed)');
    $abd_ok      = in_array($abd, ['4. Doc Complete', '5. No Need Doc Feeder'], true);

    if ($type === 'lm') {
        $contractor = $con_lm ?: 'Unknown';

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
        $contractor = $con_fd ?: 'Unknown';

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

    // Simpan ke cluster_map — jika cluster_id sudah ada, ambil status prioritas tertinggi
    if (!isset($cluster_map[$cluster_id])) {
        $cluster_map[$cluster_id] = ['status' => $status, 'contractor' => $contractor];
    } else {
        $existing_priority = $status_priority[$cluster_map[$cluster_id]['status']] ?? 99;
        $new_priority      = $status_priority[$status] ?? 99;
        if ($new_priority < $existing_priority) {
            $cluster_map[$cluster_id] = ['status' => $status, 'contractor' => $contractor];
        }
    }
}

// ── Hitung pivot dari cluster_map (sudah deduplikasi) ───────────────────────
$pivot      = [];
$columns    = [];
$rowTotals  = [];
$colTotals  = [];
$grandTotal = 0;

foreach ($cluster_map as $cid => $entry) {
    $status     = $entry['status'];
    $contractor = $entry['contractor'];

    if (!isset($columns[$contractor])) {
        $columns[$contractor] = true;
    }
    if (!isset($pivot[$status])) {
        $pivot[$status] = [];
    }
    if (!isset($pivot[$status][$contractor])) {
        $pivot[$status][$contractor] = 0;
    }
    $pivot[$status][$contractor]++;

    if (!isset($rowTotals[$status])) {
        $rowTotals[$status] = 0;
    }
    $rowTotals[$status]++;

    if (!isset($colTotals[$contractor])) {
        $colTotals[$contractor] = 0;
    }
    $colTotals[$contractor]++;

    $grandTotal++;
}

ksort($columns);
$statusOrder = ['BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete', 'BAUT HP Revision'];

echo json_encode([
    'success'        => true,
    'availableYears' => $available_years,
    'selectedYear'   => $year_filter,
    'availableVendors' => $available_vendors,
    'selectedVendors'  => array_values($vendor_filters),
    'type'           => $type,
    'columns'        => array_keys($columns),
    'pivot'          => $pivot,
    'rowTotals'      => $rowTotals,
    'colTotals'      => $colTotals,
    'grandTotal'     => $grandTotal,
    'statusOrder'    => $statusOrder
]);