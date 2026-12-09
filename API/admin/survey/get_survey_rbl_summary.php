<?php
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
$allowed = ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'];
if (empty($_SESSION['user_id']) || !in_array($access, $allowed)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

require_once '../../../backend/config.php';

// ── STATUS ORDER MAP ──────────────────────────────────────────────────────────
$statusOrder = [
    '01. Memo Released'  => 1,
    '02. Done Survey'    => 2,
    '03. Partial Survey' => 3,
    '04. On Schedule'    => 4,
    '05. NY Schedule'    => 5,
    '06. Rejected'       => 6,
    '07. Permit Issue'   => 7,
];
$allStatuses = array_keys($statusOrder);

// ── Helper ────────────────────────────────────────────────────────────────────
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

try {
    // ── 1. Ambil master_ld_rbl — all columns for the detail table ──────
    $masterRows = [];
    $rows = db_fetch_all($conn_mysql, "
        SELECT
            permit_id,
            fdt_id,
            cluster_name,
            vendor,
            city,
            survey_status,
            date_plan_survey,
            actual_survey,
            hp_final,
            project_type,
            source_by_apd
        FROM master_ld_rbl
    ");
    foreach ($rows as $row) {
        $masterRows[$row['permit_id']] = $row;
    }

    // ── 2. Ambil ld_summary_rbl — including new detail columns ──────────────
    $summaryRows = [];
    $rows = db_fetch_all($conn_mysql, "
        SELECT
            permit_id,
            survey_status,
            vendor,
            total_fat,
            surveyor_name,
            weather,
            weather_forecast,
            remark_partial,
            image_fat,
            image_selfie,
            image_evidence,
            DATE(survey_time) AS survey_time_date,
            hp_estimate,
            permit,
            reason,
            nama_warga,
            no_hp,
            foto_ktp,
            need_new_bak,
            permit_date,
            survey_condition,
            partial_date,
            rollback_date,
            rollback_remark
        FROM ld_summary_rbl
    ");
    foreach ($rows as $row) {
        $summaryRows[$row['permit_id']] = $row;
    }

    // ── 2b. Ambil fat_ids + hp_survey per permit_id from ld_survey_rbl ─────────
    $fatRows = [];
    $rows = db_fetch_all($conn_mysql, "SELECT permit_id, fat_id, hp_survey, permit_date, partial_date, survey_time FROM ld_survey_rbl");
    foreach ($rows as $row) {
        $pid = $row['permit_id'];
        if (!isset($fatRows[$pid])) $fatRows[$pid] = [];
        if (!empty($row['fat_id'])) {
            $fatRows[$pid][] = [
                'fat_id'       => $row['fat_id'],
                'hp_survey'    => $row['hp_survey'] ?? '',
                'permit_date'  => $row['permit_date'] ?? '',
                'partial_date' => $row['partial_date'] ?? '',
                'survey_time'  => $row['survey_time'] ?? '',
            ];
        }
    }

    // ── 3. Merge: build dataset ────────────────────────────────────
    $allIds = array_unique(array_merge(array_keys($masterRows), array_keys($summaryRows)));

    $effectiveData = [];
    foreach ($allIds as $id) {
        $hasMaster  = isset($masterRows[$id]);
        $hasSummary = isset($summaryRows[$id]);

        // Exclude vendor LNB
        $vendorCheck = $hasMaster ? ($masterRows[$id]['vendor'] ?? '') : ($summaryRows[$id]['vendor'] ?? '');
        if (strtoupper(trim($vendorCheck)) === 'LNB') {
            continue;
        }


        if ($hasMaster && $hasSummary) {
            $masterStatus  = $masterRows[$id]['survey_status']  ?? '';
            $summaryStatus = $summaryRows[$id]['survey_status'] ?? '';
            // Utamakan ld_summary_*; fallback ke master jika status summary kosong
            $effectiveStatus = ($summaryStatus !== '') ? $summaryStatus : $masterStatus;
            $vendor          = $masterRows[$id]['vendor'];
        } elseif ($hasMaster) {
            $effectiveStatus = $masterRows[$id]['survey_status'] ?? '';
            $vendor          = $masterRows[$id]['vendor'];
        } else {
            $effectiveStatus = $summaryRows[$id]['survey_status'] ?? '';
            $vendor          = $summaryRows[$id]['vendor'] ?? 'Unknown';
        }

        $effectiveData[$id] = [
            'permit_id'          => $id,
            'fdt_id'             => $hasMaster ? ($masterRows[$id]['fdt_id']   ?? '') : '',
            'cluster_name'           => $hasMaster ? ($masterRows[$id]['cluster_name'] ?? '') : '',
            'vendor'             => $vendor,
            'city'               => $hasMaster ? ($masterRows[$id]['city']     ?? '') : '',
            'survey_status'      => $effectiveStatus,
            'date_plan_survey'   => $hasMaster ? ($masterRows[$id]['date_plan_survey']   ?? '') : '',
            // Utamakan survey_time dari ld_summary_rbl; fallback ke actual_survey di master
            'actual_survey' => (function () use ($hasMaster, $masterRows, $hasSummary, $summaryRows, $id) {
                $fromSummary = $hasSummary ? ($summaryRows[$id]['survey_time_date'] ?? '') : '';
                if (!empty($fromSummary)) return $fromSummary;
                return $hasMaster ? ($masterRows[$id]['actual_survey'] ?? '') : '';
            })(),
            'hp_final'           => $hasMaster ? ($masterRows[$id]['hp_final'] ?? '') : '',
            'project_type'           => $hasMaster ? ($masterRows[$id]['project_type'] ?? '') : '',
            'total_fat'          => $hasSummary ? ($summaryRows[$id]['total_fat']        ?? '') : '',
            'fat_ids'            => $fatRows[$id] ?? [],
            'surveyor_name'      => $hasSummary ? ($summaryRows[$id]['surveyor_name']    ?? '') : '',
            'weather'            => $hasSummary ? ($summaryRows[$id]['weather']          ?? '') : '',
            'weather_forecast'   => $hasSummary ? ($summaryRows[$id]['weather_forecast'] ?? '') : '',
            'remark_partial'     => $hasSummary ? ($summaryRows[$id]['remark_partial']   ?? '') : '',
            'image_fat'          => $hasSummary ? ($summaryRows[$id]['image_fat']        ?? '') : '',
            'image_selfie'       => $hasSummary ? ($summaryRows[$id]['image_selfie']     ?? '') : '',
            'image_evidence'     => $hasSummary ? ($summaryRows[$id]['image_evidence']   ?? '') : '',
            'hp_estimate'     => $hasSummary ? ($summaryRows[$id]['hp_estimate']   ?? '') : '',
            'permit'          => $hasSummary ? ($summaryRows[$id]['permit']        ?? '') : '',
            'reason'          => $hasSummary ? ($summaryRows[$id]['reason']        ?? '') : '',
            'nama_warga'      => $hasSummary ? ($summaryRows[$id]['nama_warga']    ?? '') : '',
            'no_hp'           => $hasSummary ? ($summaryRows[$id]['no_hp']         ?? '') : '',
            'foto_ktp'        => $hasSummary ? ($summaryRows[$id]['foto_ktp']      ?? '') : '',
            'need_new_bak'    => $hasSummary ? ($summaryRows[$id]['need_new_bak']  ?? '') : '',
            'permit_date'     => $hasSummary ? ($summaryRows[$id]['permit_date']   ?? '') : '',
            'survey_condition' => $hasSummary ? ($summaryRows[$id]['survey_condition'] ?? '') : '',
            'partial_date'    => $hasSummary ? ($summaryRows[$id]['partial_date']     ?? '') : '',
            'rollback_date'   => $hasSummary ? ($summaryRows[$id]['rollback_date']    ?? '') : '',
            'rollback_remark' => $hasSummary ? ($summaryRows[$id]['rollback_remark']  ?? '') : '',
        ];
    }

    // ── 4. Drop rows yang status nya not in $statusOrder so pivot & detail match    
    foreach (array_keys($effectiveData) as $id) {
        $s = $effectiveData[$id]['survey_status'];
        if (!isset($statusOrder[$s])) {
            unset($effectiveData[$id]);
        }
    }

    // ── 5. Build contractor list (pivot columns) ──────────────────────────────
    $contractors = [];
    foreach ($effectiveData as $row) {
        $c = $row['vendor'];
        if ($c && !in_array($c, $contractors)) $contractors[] = $c;
    }
    sort($contractors);

    // ── 6. Build PIVOT ───────────────────────────────────────────────────────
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

    // ── 7. Build DETAIL TABLE (sorted by status priority then vendor) ─────────
    $details = array_values($effectiveData);
    usort($details, function ($a, $b) use ($statusOrder) {
        $oa = $statusOrder[$a['survey_status']] ?? 999;
        $ob = $statusOrder[$b['survey_status']] ?? 999;
        if ($oa !== $ob) return $oa - $ob;
        return strcmp($a['vendor'], $b['vendor']);
    });

    $skippedCount = count($allIds) - count($effectiveData);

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