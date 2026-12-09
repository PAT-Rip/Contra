<?php
ob_start();
set_time_limit(300);
ini_set('memory_limit', '512M');

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'], true)) {
    http_response_code(401);
    exit('Unauthorized.');
}

require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/helpers.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if (mysqli_connect_errno()) {
    exit('Database connection failed.');
}

define('ATP_APPROVED', '01. ATP Approved');
define('TECO_DONE', 'Teco Done');
define('BAUT_TYPE_ATP_ONSITE', 'ATP Onsite');

$statusOrder = ['BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete', 'BAUT HP Revision'];

/* ============================================================
   FILTER AKTIF (dibawa dari summary_rbl.php)
============================================================ */
$lm_pivot_year    = trim($_GET['lm_pivot_year']    ?? '');
$lm_pivot_vendors = xl_norm($_GET['lm_pivot_vendor'] ?? []);
$lm_year          = trim($_GET['lm_year']          ?? '');
$lm_status        = trim($_GET['lm_status']        ?? '');
$lm_sap_be_lm     = trim($_GET['lm_status_sap_be_lm'] ?? '');
$lm_sap_be_fd     = trim($_GET['lm_status_sap_be_fd'] ?? '');
$lm_vendors       = xl_norm($_GET['lm_vendor'] ?? []);

$fd_pivot_year    = trim($_GET['fd_pivot_year']    ?? '');
$fd_pivot_vendors = xl_norm($_GET['fd_pivot_vendor'] ?? []);
$fd_year          = trim($_GET['fd_year']          ?? '');
$fd_status        = trim($_GET['fd_status']        ?? '');
$fd_sap_be_fd     = trim($_GET['fd_status_sap_be_fd'] ?? '');
$fd_vendors       = xl_norm($_GET['fd_vendor'] ?? []);

/* ============================================================
   STATUS COMPUTATION (sama dengan API/get_summary_rbl.php)
============================================================ */
function rbl_compute_status($row, $type)
{
    $atp_lm      = trim($row['status_doc_atp_lm'] ?? '');
    $atp_fd      = trim($row['status_doc_atp_fd']  ?? '');
    $be_lm       = trim($row['status_be_lm'] ?? '');
    $be_fd       = trim($row['status_be_fd']  ?? '');
    $gen_status  = trim($row['general_status_lm_and_feeder'] ?? '');
    $strand_lm   = trim($row['strand_lm'] ?? '');
    $strand_fd   = trim($row['strand_fd']  ?? '');
    $abd         = trim($row['abd_feeder'] ?? '');
    $baut_type_lm = trim($row['baut_type_lm'] ?? '');
    $baut_type_fd = trim($row['baut_type_fd'] ?? '');

    $has_no_baut_lm = !empty(trim($row['no_baut_lm'] ?? ''));
    $has_no_baut_fd = !empty(trim($row['no_baut_fd'] ?? ''));

    $hp_final    = $row['hp_final'];
    $total_hp_lm = $row['total_hp_lm'];
    $total_hp_fd = $row['total_hp_fd'];

    $con_lm = strtoupper(trim($row['contractor_lm'] ?? ''));
    $con_fd = strtoupper(trim($row['contractor_feeder'] ?? ''));
    $con_fd = ($con_fd === '0') ? '' : $con_fd;

    $same_vendor = ($con_lm !== '' && $con_fd !== '' && $con_lm === $con_fd);
    $gen_ok      = ($gen_status === '01.a. Construction Done (Doc Completed)');
    $abd_ok      = in_array($abd, ['4. Doc Complete', '5. No Need Doc Feeder'], true);

    if ($type === 'lm') {
        if ($same_vendor) {
            $hp_mismatch = ($has_no_baut_lm || $has_no_baut_fd)
                && (
                    ($has_no_baut_lm && $total_hp_lm !== null && $hp_final !== null && (float)$total_hp_lm !== (float)$hp_final)
                    || ($has_no_baut_fd && $total_hp_fd !== null && $hp_final !== null && (float)$total_hp_fd !== (float)$hp_final)
                );
            $baut_complete = ($atp_lm === ATP_APPROVED && $atp_fd === ATP_APPROVED)
                || ($baut_type_lm === BAUT_TYPE_ATP_ONSITE);
            $baut_submitted = $has_no_baut_lm || $has_no_baut_fd;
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
        } else {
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
        }
    } else {
        $hp_mismatch = $has_no_baut_fd
            && $total_hp_fd !== null && $hp_final !== null
            && (float)$total_hp_fd !== (float)$hp_final;
        $baut_complete = ($atp_fd === ATP_APPROVED)
            || ($baut_type_fd === BAUT_TYPE_ATP_ONSITE);
        $baut_submitted = $has_no_baut_fd;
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

    return $status;
}

function rbl_base_where($conn, $type, $year, $vendors)
{
    $where = [];
    if ($year !== '') {
        $where[] = "b.year_full = '" . xl_esc($conn, $year) . "'";
    }
    if (!empty($vendors)) {
        $ev = array_map(fn($v) => "'" . xl_esc($conn, $v) . "'", $vendors);
        $vendor_col_filter = ($type === 'lm') ? 'b.contractor_lm' : 'b.contractor_feeder';
        $where[] = "$vendor_col_filter IN (" . implode(',', $ev) . ")";
    }
    if ($type === 'lm') {
        $where[] = "b.contractor_lm IS NOT NULL AND b.contractor_lm != '' AND b.contractor_lm != '0'";
    } else {
        $where[] = "b.contractor_feeder IS NOT NULL AND b.contractor_feeder != '' AND b.contractor_feeder != '0'";
        $where[] = "(b.contractor_lm IS NULL OR b.contractor_lm = '' OR b.contractor_lm != b.contractor_feeder)";
    }
    return $where;
}

function rbl_select_sql($conn, $type, $year, $vendors, $extra_conditions = [])
{
    $where = array_merge(
        rbl_base_where($conn, $type, $year, $vendors),
        $extra_conditions
    );
    $where_clause = count($where) > 0 ? " WHERE " . implode(' AND ', $where) : "";

    return "SELECT
                b.contractor_lm, b.contractor_feeder, b.cluster_id,
                b.cluster_name, b.fdt_id, b.pid_lm, b.pid_feeder, b.city,
                b.status_doc_atp_lm, b.status_doc_atp_fd, b.status_be_lm, b.status_be_fd,
                b.baut_type_lm, b.baut_type_fd,
                b.general_status_lm_and_feeder, b.strand_lm, b.strand_fd, b.abd_feeder,
                b.baut_lm, b.baut_fd, b.hp_final,
                lm_baut.no_baut AS no_baut_lm, lm_baut.total_hp AS total_hp_lm,
                fd_baut.no_baut AS no_baut_fd, fd_baut.total_hp AS total_hp_fd
            FROM rbl_bast b
            LEFT JOIN (
                SELECT lm1.cluster_id, lm1.no_baut, lm1.total_hp
                FROM contra_rbl_baut_list_lm lm1
                INNER JOIN (
                    SELECT cluster_id, MAX(revision_date) AS max_date
                    FROM contra_rbl_baut_list_lm
                    WHERE no_baut IS NOT NULL AND no_baut != ''
                    GROUP BY cluster_id
                ) lm2 ON lm1.cluster_id = lm2.cluster_id
                      AND lm1.revision_date = lm2.max_date
            ) lm_baut ON lm_baut.cluster_id = b.cluster_id
            LEFT JOIN (
                SELECT fd1.cluster_id, fd1.no_baut, fd1.total_hp
                FROM contra_rbl_baut_list_fd fd1
                INNER JOIN (
                    SELECT cluster_id, MAX(revision_date) AS max_date
                    FROM contra_rbl_baut_list_fd
                    WHERE no_baut IS NOT NULL AND no_baut != ''
                    GROUP BY cluster_id
                ) fd2 ON fd1.cluster_id = fd2.cluster_id
                      AND fd1.revision_date = fd2.max_date
            ) fd_baut ON fd_baut.cluster_id = b.cluster_id" . $where_clause;
}

/* ============================================================
   PIVOT — dedup per cluster_id + agregasi status x vendor
============================================================ */
function rbl_pivot($conn, $type, $year, $vendors)
{
    $status_priority = [
        'Ready for BAUT'            => 1,
        'Requirements Incomplete'   => 2,
        'BAUT Complete'             => 3,
        'BAUT Submitted'            => 4,
        'BAUT HP Revision'          => 5,
    ];

    $sql = rbl_select_sql($conn, $type, $year, $vendors);
    $res = mysqli_query($conn, $sql);
    if (!$res) {
        exit('Query failed: ' . mysqli_error($conn));
    }

    $cluster_map = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $status = rbl_compute_status($row, $type);
        $con = strtoupper(trim($type === 'lm' ? ($row['contractor_lm'] ?? '') : ($row['contractor_feeder'] ?? '')));
        $con = ($con === '0') ? '' : $con;
        $contractor = $con !== '' ? $con : 'Unknown';
        $cluster_id = trim($row['cluster_id'] ?? '');
        if ($cluster_id === '') continue;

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

    $pivot = [];
    $columns = [];
    $rowTotals = [];
    $colTotals = [];
    $grandTotal = 0;

    foreach ($cluster_map as $entry) {
        $status     = $entry['status'];
        $contractor = $entry['contractor'];

        $columns[$contractor] = true;
        $pivot[$status][$contractor] = ($pivot[$status][$contractor] ?? 0) + 1;
        $rowTotals[$status] = ($rowTotals[$status] ?? 0) + 1;
        $colTotals[$contractor] = ($colTotals[$contractor] ?? 0) + 1;
        $grandTotal++;
    }

    ksort($columns);

    return [
        'pivot'      => $pivot,
        'columns'    => array_keys($columns),
        'rowTotals'  => $rowTotals,
        'colTotals'  => $colTotals,
        'grandTotal' => $grandTotal,
    ];
}

/* ============================================================
   DETAIL — list of areas (dedup per cluster_id)
============================================================ */
function rbl_detail($conn, $type, $year, $vendors, $status, $status_sap_be_lm, $status_sap_be_fd)
{
    $conditions = [];

    if ($status_sap_be_lm !== '') {
        if ($status_sap_be_lm === 'Teco Done') {
            $conditions[] = "b.status_be_lm = 'Teco Done'";
        } elseif ($status_sap_be_lm === 'Not Yet Eligible') {
            $conditions[] = "(b.status_be_lm IS NULL OR b.status_be_lm != 'Teco Done')";
        }
    }

    if ($status_sap_be_fd !== '') {
        if ($status_sap_be_fd === 'Teco Done') {
            $conditions[] = "b.status_be_fd = 'Teco Done'";
        } elseif ($status_sap_be_fd === 'Not Yet Eligible') {
            $conditions[] = "(b.status_be_fd IS NULL OR b.status_be_fd != 'Teco Done')";
        }
    }

    $has_baut_lm   = "(lm_baut.no_baut IS NOT NULL AND lm_baut.no_baut != '')";
    $has_baut_fd   = "(fd_baut.no_baut IS NOT NULL AND fd_baut.no_baut != '')";
    $empty_baut_lm = "(lm_baut.no_baut IS NULL OR lm_baut.no_baut = '')";
    $empty_baut_fd = "(fd_baut.no_baut IS NULL OR fd_baut.no_baut = '')";

    if ($type === 'lm') {
        $conditions[] = "b.contractor_lm IS NOT NULL AND b.contractor_lm != ''";

        $is_solo = "(b.contractor_feeder IS NULL OR b.contractor_feeder = '' OR b.contractor_lm != b.contractor_feeder)";
        $is_same = "(b.contractor_feeder IS NOT NULL AND b.contractor_feeder != '' AND b.contractor_lm = b.contractor_feeder)";

        if ($status !== '') {
            $baut_complete_solo = "(b.status_doc_atp_lm = '" . ATP_APPROVED . "' OR b.baut_type_lm = '" . BAUT_TYPE_ATP_ONSITE . "' OR $has_baut_lm)";
            $baut_complete_same = "((b.status_doc_atp_lm = '" . ATP_APPROVED . "' AND b.status_doc_atp_fd = '" . ATP_APPROVED . "') OR b.baut_type_lm = '" . BAUT_TYPE_ATP_ONSITE . "' OR $has_baut_lm OR $has_baut_fd)";

            $req_solo = "b.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'
                 AND b.strand_lm = 'Done'
                 AND b.abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')
                 AND $empty_baut_lm";
            $req_same = "b.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'
                 AND b.strand_lm = 'Done'
                 AND b.strand_fd = 'Done'
                 AND b.abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')
                 AND $empty_baut_lm
                 AND $empty_baut_fd";

            if ($status === 'BAUT Complete') {
                $conditions[] = "( ($is_solo AND $baut_complete_solo) OR ($is_same AND $baut_complete_same) )";
            } elseif ($status === 'Ready for BAUT') {
                $conditions[] = "( ($is_solo AND b.status_be_lm = '" . TECO_DONE . "' AND ($req_solo) AND NOT $baut_complete_solo)
                    OR ($is_same AND b.status_be_lm = '" . TECO_DONE . "' AND b.status_be_fd = '" . TECO_DONE . "' AND ($req_same) AND NOT $baut_complete_same) )";
            } elseif ($status === 'Requirements Incomplete') {
                $not_ready_solo = "NOT (
                    b.status_be_lm = '" . TECO_DONE . "'
                    AND b.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'
                    AND b.strand_lm = 'Done'
                    AND b.abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')
                    AND $empty_baut_lm
                )";
                $not_ready_same = "NOT (
                    b.status_be_lm = '" . TECO_DONE . "'
                    AND b.status_be_fd = '" . TECO_DONE . "'
                    AND b.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'
                    AND b.strand_lm = 'Done'
                    AND b.strand_fd = 'Done'
                    AND b.abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')
                    AND $empty_baut_lm
                    AND $empty_baut_fd
                )";

                $conditions[] = "( ($is_solo AND NOT $baut_complete_solo AND ($not_ready_solo))
                    OR ($is_same AND NOT $baut_complete_same AND ($not_ready_same)) )";
            }
        }
    } else {
        $conditions[] = "b.contractor_feeder IS NOT NULL AND b.contractor_feeder != ''";
        $conditions[] = "(b.contractor_lm IS NULL OR b.contractor_lm = '' OR b.contractor_lm != b.contractor_feeder)";

        if ($status !== '') {
            $baut_complete_fd = "(b.status_doc_atp_fd = '" . ATP_APPROVED . "' OR b.baut_type_fd = '" . BAUT_TYPE_ATP_ONSITE . "' OR $has_baut_fd)";

            if ($status === 'BAUT Complete') {
                $conditions[] = $baut_complete_fd;
            } elseif ($status === 'Ready for BAUT') {
                $conditions[] = "b.status_be_fd = '" . TECO_DONE . "'";
                $conditions[] = "b.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'";
                $conditions[] = "b.strand_fd = 'Done'";
                $conditions[] = "b.abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')";
                $conditions[] = $empty_baut_fd;
                $conditions[] = "NOT $baut_complete_fd";
            } elseif ($status === 'Requirements Incomplete') {
                $conditions[] = "NOT $baut_complete_fd";
                $conditions[] = "NOT (
                    b.status_be_fd = '" . TECO_DONE . "'
                    AND b.general_status_lm_and_feeder = '01.a. Construction Done (Doc Completed)'
                    AND b.strand_fd = 'Done'
                    AND b.abd_feeder IN ('4. Doc Complete', '5. No Need Doc Feeder')
                    AND $empty_baut_fd
                )";
            }
        }
    }

    $sql = rbl_select_sql($conn, $type, $year, $vendors, $conditions);
    $res = mysqli_query($conn, $sql);
    if (!$res) {
        exit('Query failed: ' . mysqli_error($conn));
    }

    $status_priority = [
        'Ready for BAUT'            => 1,
        'Requirements Incomplete'   => 2,
        'BAUT Complete'             => 3,
        'BAUT Submitted'            => 4,
        'BAUT HP Revision'          => 5,
    ];

    $cluster_map = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $status    = rbl_compute_status($row, $type);
        $cluster_id = trim($row['cluster_id'] ?? '');
        if ($cluster_id === '') continue;

        $row['contractor'] = trim($type === 'lm' ? ($row['contractor_lm'] ?? '') : ($row['contractor_feeder'] ?? ''));
        $row['status']     = $status;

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

    return array_values($cluster_map);
}

/* ============================================================
   BUILD WORKBOOK
============================================================ */
$spreadsheet = new Spreadsheet();
$spreadsheet->getProperties()
    ->setCreator('CONTRA')
    ->setTitle('Summary RBL Export - ' . date('d M Y'));

// ── Sheet 1: LM Pivot ──
$lmPivot = rbl_pivot($conn_mysql, 'lm', $lm_pivot_year, $lm_pivot_vendors);
$sheetLmPivot = $spreadsheet->getActiveSheet();
$sheetLmPivot->setTitle('LM Pivot');
$row = 1;
xl_writePivot(
    $sheetLmPivot,
    $row,
    'BAUT Lastmile Status Overview',
    $statusOrder,
    $lmPivot['columns'],
    $lmPivot['pivot'],
    $lmPivot['rowTotals'],
    $lmPivot['colTotals'],
    $lmPivot['grandTotal']
);

// ── Sheet 2: LM Detail ──
$lmDetail = rbl_detail($conn_mysql, 'lm', $lm_year, $lm_vendors, $lm_status, $lm_sap_be_lm, $lm_sap_be_fd);
$sheetLmDetail = $spreadsheet->createSheet();
$sheetLmDetail->setTitle('LM Details');
$lmHeaders = [
    'Cluster ID',
    'Cluster Name',
    'PID Lastmile',
    'PID Feeder',
    'FDT ID',
    'City',
    'Vendor',
    'Status SAP BE LM',
    'Status SAP BE FD',
    'General Status',
    'Strand LM',
    'Strand FD',
    'ABD Status',
    'Status'
];
$lmWidths = [12, 28, 14, 14, 12, 16, 30, 18, 18, 30, 12, 12, 22, 22];
$lmRows = [];
foreach ($lmDetail as $d) {
    $lmRows[] = [
        $d['cluster_id'] ?? '',
        $d['cluster_name'] ?? '',
        $d['pid_lm'] ?? '',
        $d['pid_feeder'] ?? '',
        $d['fdt_id'] ?? '',
        $d['city'] ?? '',
        $d['contractor'] ?? '',
        $d['status_be_lm'] ?? '',
        $d['status_be_fd'] ?? '',
        $d['general_status_lm_and_feeder'] ?? '',
        $d['strand_lm'] ?? '',
        $d['strand_fd'] ?? '',
        $d['abd_feeder'] ?? '',
        $d['status'] ?? '',
    ];
}
$row = 1;
xl_writeDetail($sheetLmDetail, $row, 'BAUT Lastmile Details', $lmHeaders, $lmRows, $lmWidths);

// ── Sheet 3: FD Pivot ──
$fdPivot = rbl_pivot($conn_mysql, 'fd', $fd_pivot_year, $fd_pivot_vendors);
$sheetFdPivot = $spreadsheet->createSheet();
$sheetFdPivot->setTitle('FD Pivot');
$row = 1;
xl_writePivot(
    $sheetFdPivot,
    $row,
    'BAUT Feeder Status Overview',
    $statusOrder,
    $fdPivot['columns'],
    $fdPivot['pivot'],
    $fdPivot['rowTotals'],
    $fdPivot['colTotals'],
    $fdPivot['grandTotal']
);

// ── Sheet 4: FD Detail ──
$fdDetail = rbl_detail($conn_mysql, 'fd', $fd_year, $fd_vendors, $fd_status, '', $fd_sap_be_fd);
$sheetFdDetail = $spreadsheet->createSheet();
$sheetFdDetail->setTitle('FD Details');
$fdHeaders = [
    'Cluster ID',
    'Cluster Name',
    'PID Feeder',
    'FDT ID',
    'City',
    'Vendor',
    'Status SAP BE FD',
    'General Status',
    'Strand FD',
    'ABD Status',
    'Status'
];
$fdWidths = [12, 28, 14, 12, 16, 30, 18, 30, 12, 22, 22];
$fdRows = [];
foreach ($fdDetail as $d) {
    $fdRows[] = [
        $d['cluster_id'] ?? '',
        $d['cluster_name'] ?? '',
        $d['pid_feeder'] ?? '',
        $d['fdt_id'] ?? '',
        $d['city'] ?? '',
        $d['contractor'] ?? '',
        $d['status_be_fd'] ?? '',
        $d['general_status_lm_and_feeder'] ?? '',
        $d['strand_fd'] ?? '',
        $d['abd_feeder'] ?? '',
        $d['status'] ?? '',
    ];
}
$row = 1;
xl_writeDetail($sheetFdDetail, $row, 'BAUT Feeder Details', $fdHeaders, $fdRows, $fdWidths);

$spreadsheet->setActiveSheetIndex(0);

/* ============================================================
   OUTPUT
============================================================ */
$filename = 'Summary_RBL_' . date('Ymd_His') . '.xlsx';

ob_end_clean();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
