<?php

/**
 * API/admin/survey/get_survey_closure_summary.php
 * Summary Survey Closure.
 *
 * Sumber data:
 *   master_rbl       â†’ daftar cluster/FDT yang siap disurvey  (survey_status = '05. Need Assign')
 *                      WHERE general_status_lm_feeder IN (02. Documents Preparation,
 *                            03. Civil Works Done, 04.a. On progress (ABD Submitted),
 *                            04.b. On progress (ABD NY Submit), 05.a. SKOM Done,
 *                            05.b. NY SKOM)
 *                        AND CAST(plan_closure_qty AS SIGNED) > 0  (kolom VARCHAR)
 *                        AND tracing_core_status <> 'No Need Contra'
 *   summary_closure  â†’ 1 baris per closure_id (hasil survey / hasil assign)
 *   detail_closure   â†’ 1 baris per Closure Detail
 *
 * Alur status (terbaru â†’ terlama):
 *   05. Need Assign â†’ 04. NY Progress â†’ 03. On Progress â†’ 02. Waiting Approval â†’ 01. Approved
 *   05. Need Assign â†’ 06. No Need (area tidak perlu dikerjakan, oleh PM (Closure))
 *
 * Relasi master â†” summary (sama dengan submit_closure.php):
 *   vendor (master: contractor_activation) + region + cluster_name + fdt_id
 */
ini_set('display_errors', 0);
error_reporting(E_ALL);
set_exception_handler(function ($e) {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json');
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
});
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json');
    }
    echo json_encode(['success' => false, 'message' => "$errstr in $errfile line $errline"]);
    exit;
});

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

session_start();
$access  = $_SESSION['access'] ?? '';
$allowed = ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)', 'Vendor (Closure)'];
if (empty($_SESSION['user_id']) || !in_array($access, $allowed)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Vendor (Closure) hanya boleh melihat area milik vendornya sendiri.
$is_vendor_access = ($access === 'Vendor (Closure)');
$session_vendor   = trim((string)($_SESSION['vendor'] ?? ''));
if ($is_vendor_access && $session_vendor === '') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Vendor tidak ditemukan pada sesi login.']);
    exit;
}

require_once '../../../backend/config.php';
require_once '../../../backend/rollback_request_helper.php';

// â”€â”€ STATUS ORDER MAP â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$statusOrder = [
    '05. Need Assign'      => 1,
    '04. NY Progress'      => 2,
    '03. On Progress'      => 3,
    '02. Waiting Approval' => 4,
    '01. Approved'         => 5,
    '06. No Need'          => 6,
];
$allStatuses = array_keys($statusOrder);

// Status untuk semua baris yang berasal dari master_rbl (belum di-assign)
const MASTER_SURVEY_STATUS = '05. Need Assign';

// Label status lama â†’ label baru (data historis tetap terbaca)
function normalize_closure_status($status)
{
    $s = trim((string)$status);
    if ($s === '01. RFA')         return '01. Approved';
    if ($s === '04. NY Splicing') return '04. NY Progress';
    // status '06. Rejected' / '07. Rejected' sudah dihapus → data lama dibaca sebagai '06. No Need'
    if ($s === '06. Rejected' || $s === '07. Rejected') return '06. No Need';
    return $s;
}

// Vendor khusus untuk area yang di-assign ke QA Team (disimpan di summary_closure.vendor)
const TICKET_VENDOR = 'QA Team';

// Tipe assign diturunkan dari data yang tersimpan:
// - QA Team  â†’ summary_closure.vendor = 'QA Team'
//                 (data lama: survey_condition = 'QA Team')
// - Vendor      â†’ ada assign_by/assign_date selain itu
function closure_assign_type($assign_by, $assign_date, $survey_condition, $vendor = '')
{
    if (trim((string)$assign_by) === '' && trim((string)$assign_date) === '') return '';
    if (strcasecmp(trim((string)$vendor), TICKET_VENDOR) === 0) return 'QA Team';
    if (stripos((string)$survey_condition, 'ticket') !== false) return 'QA Team';
    return 'Vendor';
}

// Cek keberadaan kolom (agar halaman tetap jalan sebelum migration dijalankan)
function table_has_column($conn, $table, $column)
{
    $safeCol = mysqli_real_escape_string($conn, $column);
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$safeCol'");
    return $res && mysqli_num_rows($res) > 0;
}

// Status master yang boleh disurvey + syarat qty (sama dengan get_data_closure.php)
// NB: plan_closure_qty bertipe VARCHAR â†’ di-CAST ke angka (SIGNED) agar '10' > 0 dan nilai kosong/non-angka dianggap 0
$MASTER_ELIGIBLE_SQL = "
    m.general_status_lm_feeder IN (
        '02. Documents Preparation',
        '03. Civil Works Done',
        '04.a. On progress (ABD Submitted)',
        '04.b. On progress (ABD NY Submit)',
        '05.a. SKOM Done',
        '05.b. NY SKOM'
    )
    AND CAST(TRIM(m.plan_closure_qty) AS SIGNED) > 0
    AND COALESCE(TRIM(m.tracing_core_status), '') <> 'No Need Contra'
";

// â”€â”€ Helper â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
// ambil semua baris dari query
function db_fetch_all($conn, $sql)
{
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        throw new Exception('Query error: ' . mysqli_error($conn) . ' | SQL: ' . $sql);
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_free_result($result);
    return $rows;
}

// kunci area tanpa vendor (untuk summary yang vendor-nya sudah menjadi 'QA Team')
function area_key($region, $cluster_name, $fdt_id)
{
    return strtoupper(trim((string)$region)) . '|'
        . strtoupper(trim((string)$cluster_name)) . '|'
        . strtoupper(trim((string)$fdt_id));
}

// kunci relasi master â†” summary
function link_key($vendor, $region, $cluster_name, $fdt_id)
{
    return strtoupper(trim((string)$vendor)) . '|'
        . strtoupper(trim((string)$region)) . '|'
        . strtoupper(trim((string)$cluster_name)) . '|'
        . strtoupper(trim((string)$fdt_id));
}

try {
    // â”€â”€ 1. master_rbl (status + qty sesuai kondisi) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    //    Satu baris per vendor+region+cluster_name+fdt_id.
    $masterRows = [];   // key â†’ row
    $rows = db_fetch_all($conn_mysql, "
        SELECT
            m.contractor_activation AS vendor,
            m.region,
            m.city,
            m.cluster_id,
            m.cluster_name,
            m.fdt_id,
            m.pid_feeder,
            m.plan_closure_qty
        FROM master_rbl m
        WHERE $MASTER_ELIGIBLE_SQL
          AND m.cluster_name IS NOT NULL AND m.cluster_name <> ''
    ");
    foreach ($rows as $row) {
        $k = link_key($row['vendor'], $row['region'], $row['cluster_name'], $row['fdt_id']);
        if (!isset($masterRows[$k])) $masterRows[$k] = $row;
    }
    // Index master per area (tanpa vendor) â†’ dipakai untuk summary vendor 'QA Team'
    $masterByArea = [];   // area_key â†’ link_key master
    foreach ($masterRows as $k => $row) {
        $ak = area_key($row['region'], $row['cluster_name'], $row['fdt_id']);
        if (!isset($masterByArea[$ak])) $masterByArea[$ak] = $k;
    }

    // â”€â”€ 2. summary_closure â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    $hasAssignBy   = table_has_column($conn_mysql, 'summary_closure', 'assign_by');
    $hasAssignDate = table_has_column($conn_mysql, 'summary_closure', 'assign_date');
    $assignSelect  = ($hasAssignBy   ? ', assign_by'   : ", '' AS assign_by")
        . ($hasAssignDate ? ', assign_date' : ', NULL AS assign_date');

    $hasRbStatus = table_has_column($conn_mysql, 'summary_closure', 'rollback_status');
    $hasRbRemark = table_has_column($conn_mysql, 'summary_closure', 'rollback_remark');
    $hasRbDate   = table_has_column($conn_mysql, 'summary_closure', 'rollback_date');
    $rollbackSelect = ($hasRbStatus ? ', rollback_status' : ", '' AS rollback_status")
        . ($hasRbRemark ? ', rollback_remark' : ", '' AS rollback_remark")
        . ($hasRbDate   ? ', rollback_date'   : ', NULL AS rollback_date')
        . (table_has_column($conn_mysql, 'summary_closure', 'rollback_history')
            ? ', rollback_history' : ', NULL AS rollback_history');

    $hasRejDate   = table_has_column($conn_mysql, 'summary_closure', 'reject_date');
    $hasRejRemark = table_has_column($conn_mysql, 'summary_closure', 'reject_remark');
    $rejectSelect = ($hasRejDate   ? ', reject_date'   : ', NULL AS reject_date')
        . ($hasRejRemark ? ', reject_remark' : ", '' AS reject_remark");

    $summaryRows = [];  // closure_id â†’ row
    $rows = db_fetch_all($conn_mysql, "
        SELECT
            closure_id,
            cluster_id,
            cluster_name,
            fdt_id,
            pid_feeder,
            vendor,
            region,
            total_closure,
            survey_condition,
            DATE(survey_time) AS survey_time_date,
            survey_status,
            remark_partial
            $assignSelect
            $rollbackSelect
            $rejectSelect
        FROM summary_closure
    ");
    foreach ($rows as $row) {
        $summaryRows[$row['closure_id']] = $row;
    }

    // â”€â”€ 2b. detail_closure â†’ daftar Closure Detail per closure_id â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    $hasLockStatus = table_has_column($conn_mysql, 'detail_closure', 'lock_status');
    $hasLockRemark = table_has_column($conn_mysql, 'detail_closure', 'lock_remark');
    $lockSelect    = ($hasLockStatus ? ", COALESCE(lock_status, 'lock') AS lock_status" : ", 'lock' AS lock_status")
        . ($hasLockRemark ? ', COALESCE(lock_remark, \'\') AS lock_remark' : ", '' AS lock_remark")
        . (table_has_column($conn_mysql, 'detail_closure', 'lock_date') ? ', lock_date' : ', NULL AS lock_date')
        . (table_has_column($conn_mysql, 'detail_closure', 'total_point') ? ', total_point' : ', NULL AS total_point')
        . (table_has_column($conn_mysql, 'detail_closure', 'approval_by') ? ", COALESCE(approval_by, '') AS approval_by" : ", '' AS approval_by")
        . (table_has_column($conn_mysql, 'detail_closure', 'approval_remark') ? ", COALESCE(approval_remark, '') AS approval_remark" : ", '' AS approval_remark");

    $detailRows = [];   // closure_id â†’ [ ... ]
    $rows = db_fetch_all($conn_mysql, "
        SELECT
            closure_id,
            tracing_id,
            approval_status,
            approval_date,
            tracing_core,
            cable_type_input,
            cable_type_output,
            image_before,
            image_after,
            location,
            survey_time
            $lockSelect
        FROM detail_closure
        ORDER BY closure_id, tracing_id
    ");
    foreach ($rows as $row) {
        $cid = $row['closure_id'];
        if (!isset($detailRows[$cid])) $detailRows[$cid] = [];
        $detailRows[$cid][] = [
            'tracing_id'        => $row['tracing_id']        ?? '',
            'approval_status'   => $row['approval_status']   ?? '',
            'reject_remark'     => $row['approval_remark']   ?? '', // compat (kolom reject_remark sudah di-rename)
            'approval_remark'   => $row['approval_remark']   ?? '',
            'approval_date'     => $row['approval_date']     ?? '',
            'approval_by'       => $row['approval_by']       ?? '',
            'tracing_core'      => $row['tracing_core']      ?? '',
            'total_point'       => $row['total_point']       ?? '',
            'cable_type_input'  => $row['cable_type_input']  ?? '',
            'cable_type_output' => $row['cable_type_output'] ?? '',
            'image_before'      => $row['image_before']      ?? '',
            'image_after'       => $row['image_after']       ?? '',
            'location'          => $row['location']          ?? '',
            'survey_time'       => $row['survey_time']       ?? '',
            'lock_status'       => $row['lock_status']       ?? 'lock',
            'lock_remark'       => $row['lock_remark']       ?? '',
            'lock_date'         => $row['lock_date']         ?? '',
        ];
    }

    // Apakah ada permintaan unlock yang belum di-approve pada closure ini?
    $hasPendingUnlock = function ($cid) use ($detailRows) {
        foreach ($detailRows[$cid] ?? [] as $d) {
            if (in_array(strtolower(trim((string)($d['lock_status'] ?? ''))), ['requested', 'waiting_approval'], true)) {
                return true;
            }
        }
        return false;
    };

    // â”€â”€ 3. Merge: build dataset â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    $effectiveData = [];
    $matchedMaster = [];   // key master yang sudah punya summary
    $totalCandidates = 0;

    // 3a. Baris dari summary_closure (digabung dengan master bila ada pasangannya)
    foreach ($summaryRows as $cid => $s) {
        $totalCandidates++;

        // Exclude vendor LNB
        if (strtoupper(trim($s['vendor'] ?? '')) === 'LNB') continue;

        // Vendor (Closure): hanya baris milik vendor yang login
        if ($is_vendor_access && strcasecmp(trim((string)($s['vendor'] ?? '')), $session_vendor) !== 0) continue;

        $k = link_key($s['vendor'], $s['region'], $s['cluster_name'], $s['fdt_id']);
        // Summary yang di-assign ke QA Team: vendor-nya bukan vendor master,
        // jadi relasi ke master memakai region + cluster_name + fdt_id saja.
        if (!isset($masterRows[$k]) && strcasecmp(trim((string)($s['vendor'] ?? '')), TICKET_VENDOR) === 0) {
            $ak = area_key($s['region'], $s['cluster_name'], $s['fdt_id']);
            if (isset($masterByArea[$ak])) $k = $masterByArea[$ak];
        }
        $hasMaster = isset($masterRows[$k]);
        $m         = $hasMaster ? $masterRows[$k] : null;
        if ($hasMaster) $matchedMaster[$k] = true;

        $summaryStatus = normalize_closure_status($s['survey_status'] ?? '');
        $effectiveStatus = $summaryStatus;

        $assignBy   = $s['assign_by']   ?? '';
        $assignDate = $s['assign_date'] ?? '';
        $assignType = closure_assign_type($assignBy, $assignDate, $s['survey_condition'] ?? '', $s['vendor'] ?? '');

        // Pending request roll back (Vendor Closure)
        //  - Add New  : summary_closure.rollback_status = 'waiting_approval' (remark = remark vendor)
        //  - Edit     : baris detail_closure.lock_status = 'waiting_approval' (remark = lock_remark)
        $rbRequest       = null;
        $rbDisplayStatus = (string)($s['rollback_status'] ?? '');
        $rbDisplayRemark = (string)($s['rollback_remark'] ?? '');
        $rbDisplayDate   = (string)($s['rollback_date'] ?? '');
        if (rb_is_pending_status($rbDisplayStatus)) {
            $rbRequest = [
                'type'   => 'add',
                'remark' => $rbDisplayRemark,
                'by'     => '',
                'at'     => $rbDisplayDate,
            ];
            // request belum diputuskan â†’ belum ada hasil rollback untuk ditampilkan
            $rbDisplayStatus = '';
            $rbDisplayRemark = '';
            $rbDisplayDate   = '';
        } else {
            $editItems = [];
            $editAt    = '';
            foreach ($detailRows[$cid] ?? [] as $dRow) {
                if (strtolower(trim((string)($dRow['lock_status'] ?? ''))) === 'waiting_approval') {
                    $editItems[] = [
                        'tracing_id' => $dRow['tracing_id'] ?? '',
                        'remark'     => $dRow['lock_remark'] ?? '',
                    ];
                    $ld = (string)($dRow['lock_date'] ?? '');
                    if ($ld !== '' && ($editAt === '' || $ld < $editAt)) $editAt = $ld;
                }
            }
            if (count($editItems)) {
                $rbRequest = ['type' => 'edit', 'items' => $editItems, 'by' => '', 'at' => $editAt];
            }
        }

        $effectiveData[$cid] = [
            'closure_id'       => $cid,
            'cluster_id'       => $s['cluster_id']   ?: ($m['cluster_id'] ?? ''),
            'cluster_name'     => $s['cluster_name'] ?? '',
            'fdt_id'           => $s['fdt_id']       ?? '',
            'pid_feeder'       => $s['pid_feeder']   ?: ($m['pid_feeder'] ?? ''),
            'city'             => $m['city']         ?? '',
            'region'           => ($m['region'] ?? '') ?: ($s['region'] ?? ''),
            'vendor'           => $s['vendor']       ?? 'Unknown',
            'survey_status'    => $effectiveStatus,
            'actual_survey'    => $s['survey_time_date'] ?? '',
            'survey_condition' => $s['survey_condition'] ?? '',
            'remark_partial'   => $s['remark_partial']   ?? '',
            'total_closure'    => $s['total_closure']    ?? '',
            'plan_closure_qty' => $m['plan_closure_qty'] ?? '',
            'assign_by'        => $assignBy,
            'assign_date'      => $assignDate,
            'assign_type'      => $assignType,
            'rollback_status'  => $rbDisplayStatus,
            'rollback_remark'  => $rbDisplayRemark,
            'rollback_date'    => $rbDisplayDate,
            'rollback_history' => rb_history_decode($s['rollback_history'] ?? ''),
            'rollback_request' => $rbRequest,
            'has_rollback_request' => $rbRequest !== null,
            'reject_date'      => $s['reject_date']     ?? '',
            'reject_remark'    => $s['reject_remark']   ?? '',
            'closure_details'  => $detailRows[$cid] ?? [],
            'closure_count'    => count($detailRows[$cid] ?? []),
            'has_unlock_request' => $hasPendingUnlock($cid),
        ];
    }

    // 3b. Baris master_rbl yang belum punya summary â†’ '05. Need Assign'
    foreach ($masterRows as $k => $m) {
        if (isset($matchedMaster[$k])) continue;   // sudah terwakili oleh baris summary
        $totalCandidates++;

        // Exclude vendor LNB
        if (strtoupper(trim($m['vendor'] ?? '')) === 'LNB') continue;

        // Vendor (Closure): hanya baris milik vendor yang login
        if ($is_vendor_access && strcasecmp(trim((string)($m['vendor'] ?? '')), $session_vendor) !== 0) continue;

        $effectiveData['M|' . $k] = [
            'closure_id'       => '',
            'cluster_id'       => $m['cluster_id']   ?? '',
            'cluster_name'     => $m['cluster_name'] ?? '',
            'fdt_id'           => $m['fdt_id']       ?? '',
            'pid_feeder'       => $m['pid_feeder']   ?? '',
            'city'             => $m['city']         ?? '',
            'region'           => $m['region']       ?? '',
            'vendor'           => $m['vendor']       ?? 'Unknown',
            'survey_status'    => MASTER_SURVEY_STATUS,
            'actual_survey'    => '',
            'survey_condition' => '',
            'remark_partial'   => '',
            'total_closure'    => '',
            'plan_closure_qty' => $m['plan_closure_qty'] ?? '',
            'assign_by'        => '',
            'assign_date'      => '',
            'assign_type'      => '',
            'rollback_status'  => '',
            'rollback_remark'  => '',
            'rollback_date'    => '',
            'rollback_history' => [],
            'rollback_request' => null,
            'has_rollback_request' => false,
            'reject_date'      => '',
            'reject_remark'    => '',
            'closure_details'  => [],
            'closure_count'    => 0,
            'has_unlock_request' => false,
        ];
    }

    // â”€â”€ 4. Drop rows yang status nya not in $statusOrder so pivot & detail match
    foreach (array_keys($effectiveData) as $id) {
        $s = $effectiveData[$id]['survey_status'];
        if (!isset($statusOrder[$s])) {
            unset($effectiveData[$id]);
        }
    }

    // â”€â”€ 5. Build contractor list (pivot columns) â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    $contractors = [];
    foreach ($effectiveData as $row) {
        $c = $row['vendor'];
        if ($c && !in_array($c, $contractors)) $contractors[] = $c;
    }
    sort($contractors);

    // â”€â”€ 6. Build PIVOT â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
    $pivot = [];
    foreach ($allStatuses as $s) {
        $pivot[$s] = array_fill_keys($contractors, 0);
        $pivot[$s]['__total__'] = 0;
    }
    $colTotals  = array_fill_keys($contractors, 0);
    $grandTotal = 0;

    foreach ($effectiveData as $row) {
        $s = $row['survey_status'];
        $c = $row['vendor'];
        if (!isset($pivot[$s][$c])) $pivot[$s][$c] = 0;
        $pivot[$s][$c]++;
        $pivot[$s]['__total__']++;
        $colTotals[$c] = ($colTotals[$c] ?? 0) + 1;
        $grandTotal++;
    }

    $pivotRows = [];
    foreach ($allStatuses as $s) {
        $rowData = ['survey_status' => $s];
        foreach ($contractors as $c) {
            $rowData[$c] = $pivot[$s][$c] ?? 0;
        }
        $rowData['total'] = $pivot[$s]['__total__'];
        $pivotRows[] = $rowData;
    }

    $totalRow = ['survey_status' => 'Grand Total'];
    foreach ($contractors as $c) {
        $totalRow[$c] = $colTotals[$c];
    }
    $totalRow['total'] = $grandTotal;
    $pivotRows[] = $totalRow;

    // â”€â”€ 7. Build DETAIL TABLE (sorted by status priority then vendor) â”€â”€â”€â”€â”€â”€â”€â”€â”€
    $details = array_values($effectiveData);
    usort($details, function ($a, $b) use ($statusOrder) {
        $oa = $statusOrder[$a['survey_status']] ?? 999;
        $ob = $statusOrder[$b['survey_status']] ?? 999;
        if ($oa !== $ob) return $oa - $ob;
        return strcmp($a['vendor'], $b['vendor']);
    });

    $skippedCount = max(0, $totalCandidates - count($effectiveData));

    echo json_encode([
        'success'       => true,
        'contractors'   => $contractors,
        'statuses'      => $allStatuses,
        'pivot'         => $pivotRows,
        'details'       => $details,
        'total_count'   => $grandTotal,
        'skipped_count' => $skippedCount,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
