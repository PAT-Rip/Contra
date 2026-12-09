<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
set_exception_handler(function($e) {
    if (!headers_sent()) { http_response_code(500); header('Content-Type: application/json'); }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
});
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (!headers_sent()) { http_response_code(500); header('Content-Type: application/json'); }
    echo json_encode(['success' => false, 'message' => "$errstr in $errfile line $errline"]);
    exit;
});

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

session_start();
$access  = $_SESSION['access'] ?? '';
if (empty($_SESSION['user_id']) || $access !== 'Admin (CQT)') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

require_once __DIR__ . '/../../../backend/config.php';

$statusOrder = [
    '01. Done Survey'    => 1,
    '02. Partial Survey' => 2,
    '03. On Schedule'    => 3,
];
$allStatuses = array_keys($statusOrder);

function db_fetch_all($conn, $sql) {
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        throw new Exception('Query error: ' . mysqli_error($conn));
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_free_result($result);
    return $rows;
}

try {
    $masterRows = [];
    $rows = db_fetch_all($conn_mysql, "
        SELECT
            permit_id,
            fdt_id_cqt,
            node_id,
            vendor,
            city_town,
            plan_date_survey,
            actual_date_survey,
            hp_query,
            vendor_document_information
        FROM survey_cqt
    ");
    foreach ($rows as $row) {
        if (!empty($row['permit_id'])) {
            $masterRows[$row['permit_id']] = $row;
        }
    }
    unset($rows);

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
            hp_estimate
        FROM summary_cqt
        WHERE permit_id IS NOT NULL AND permit_id <> ''
    ");
    foreach ($rows as $row) {
        if (!empty($row['permit_id'])) {
            $summaryRows[$row['permit_id']] = $row;
        }
    }
    unset($rows);

    $fatRows = [];
    $rows = db_fetch_all($conn_mysql, "SELECT permit_id, fat_id, hp_survey FROM detail_survey_cqt WHERE permit_id IS NOT NULL AND permit_id <> ''");
    foreach ($rows as $row) {
        $pid = $row['permit_id'];
        if (!isset($fatRows[$pid])) $fatRows[$pid] = [];
        if (!empty($row['fat_id'])) {
            $fatRows[$pid][] = [
                'fat_id'    => $row['fat_id'],
                'hp_survey' => $row['hp_survey'] ?? '',
            ];
        }
    }
    unset($rows);

    $allIds = array_unique(array_merge(array_keys($masterRows), array_keys($summaryRows)));

    $effectiveData = [];
    foreach ($allIds as $id) {
        $hasMaster  = isset($masterRows[$id]);
        $hasSummary = isset($summaryRows[$id]);

        if ($hasMaster && $hasSummary) {
            $masterStatus  = '03. On Schedule';
            $summaryStatus = $summaryRows[$id]['survey_status'] ?? '';
            $masterOrder   = $statusOrder[$masterStatus]  ?? 999;
            $summaryOrder  = $statusOrder[$summaryStatus] ?? 999;
            $effectiveStatus = ($summaryOrder < $masterOrder) ? $summaryStatus : $masterStatus;
            $vendor          = $masterRows[$id]['vendor'] ?: ($summaryRows[$id]['vendor'] ?? '');
        } elseif ($hasMaster) {
            $effectiveStatus = '03. On Schedule';
            $vendor          = $masterRows[$id]['vendor'];
        } else {
            $effectiveStatus = $summaryRows[$id]['survey_status'] ?? '';
            $vendor          = $summaryRows[$id]['vendor'] ?? 'Unknown';
        }

        // Override: vendor_document_information = '01. ABD Submitted' → '01. Done Survey'
        if ($hasMaster && trim($masterRows[$id]['vendor_document_information'] ?? '') === '01. ABD Submitted') {
            $effectiveStatus = '01. Done Survey';
        }

        $effectiveData[$id] = [
            'permit_id'          => $id,
            'node_id'            => $hasMaster ? ($masterRows[$id]['node_id']   ?? '') : '',
            'fdt_id_cqt'         => $hasMaster ? ($masterRows[$id]['fdt_id_cqt'] ?? '') : '',
            'vendor'             => (string)($vendor ?? ''),
            'city_town'          => $hasMaster ? ($masterRows[$id]['city_town']     ?? '') : '',
            'plan_date_survey'   => $hasMaster ? ($masterRows[$id]['plan_date_survey']   ?? '') : '',
            'survey_status'      => $effectiveStatus,
            'actual_date_survey' => (function() use ($hasMaster, $masterRows, $hasSummary, $summaryRows, $id) {
                $fromSummary = $hasSummary ? ($summaryRows[$id]['survey_time_date'] ?? '') : '';
                if (!empty($fromSummary)) return $fromSummary;
                $fromMaster = $hasMaster ? ($masterRows[$id]['actual_date_survey'] ?? '') : '';
                if (!empty($fromMaster)) return $fromMaster;
                return null;
            })(),
            'hp_query'           => $hasMaster ? ($masterRows[$id]['hp_query'] ?? '') : '',
            'total_fat'          => $hasSummary ? ($summaryRows[$id]['total_fat']        ?? '') : '',
            'fat_ids'            => $fatRows[$id] ?? [],
            'surveyor_name'      => $hasSummary ? ($summaryRows[$id]['surveyor_name']    ?? '') : '',
            'weather'            => $hasSummary ? ($summaryRows[$id]['weather']          ?? '') : '',
            'weather_forecast'   => $hasSummary ? ($summaryRows[$id]['weather_forecast'] ?? '') : '',
            'remark_partial'     => $hasSummary ? ($summaryRows[$id]['remark_partial']   ?? '') : '',
            'image_fat'          => $hasSummary ? ($summaryRows[$id]['image_fat']        ?? '') : '',
            'image_selfie'       => $hasSummary ? ($summaryRows[$id]['image_selfie']     ?? '') : '',
            'image_evidence'     => $hasSummary ? ($summaryRows[$id]['image_evidence']   ?? '') : '',
            'hp_estimate'        => $hasSummary ? ($summaryRows[$id]['hp_estimate']   ?? '') : '',
        ];
    }

    foreach (array_keys($effectiveData) as $id) {
        $s = $effectiveData[$id]['survey_status'];
        if (!isset($statusOrder[$s])) {
            unset($effectiveData[$id]);
        }
    }

    $contractors = [];
    foreach ($effectiveData as $row) {
        $c = $row['vendor'];
        if ($c && !in_array($c, $contractors)) $contractors[] = $c;
    }
    sort($contractors);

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
        foreach ($contractors as $c) { $rowData[$c] = $pivot[$s][$c] ?? 0; }
        $rowData['total'] = $pivot[$s]['__total__'];
        $pivotRows[] = $rowData;
    }

    $totalRow = ['survey_status' => 'Grand Total'];
    foreach ($contractors as $c) { $totalRow[$c] = $colTotals[$c]; }
    $totalRow['total'] = $grandTotal;
    $pivotRows[] = $totalRow;

    $details = array_values($effectiveData);
    usort($details, function ($a, $b) use ($statusOrder) {
        $sa = $statusOrder[$a['survey_status']] ?? 999;
        $sb = $statusOrder[$b['survey_status']] ?? 999;
        if ($sa !== $sb) return $sa - $sb;
        return strcmp((string)($a['vendor'] ?? ''), (string)($b['vendor'] ?? ''));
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