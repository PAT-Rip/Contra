<?php
/*
 * Opsi filter untuk wo_approval & wo_status.
 * SEMUA nilai diambil dari contra_create_wo saja.
 */
require __DIR__ . '/region_map.php';

/*
 * Pembungkus query: di PHP >= 8.1 mysqli melempar exception (bukan return false)
 * bila query gagal, sehingga satu query bermasalah akan mematikan SELURUH
 * get_filter_options (HTTP 500 di wo_api.php) dan semua dropdown filter kosong.
 * Dengan pembungkus ini, query yang gagal hanya mengosongkan filternya sendiri
 * dan pesan error-nya bisa dilihat lewat ?action=get_filter_options&debug=1.
 */
function fo_query($conn, $sql) {
    try {
        return $conn->query($sql);
    } catch (Throwable $e) {
        return false;
    }
}

$filters = [];
$debug_errors = [];
$debug_mode = isset($_GET['debug']) && $_GET['debug'] == '1';

// Flagging Area Type
$result = fo_query($conn_mysql, "SELECT DISTINCT TRIM(flagging_area_type) AS flagging_area_type FROM contra_create_wo WHERE flagging_area_type IS NOT NULL AND TRIM(flagging_area_type) != '' ORDER BY flagging_area_type");
if ($result === false) {
    error_log('[get_filter_options] flagging_area_type query failed: ' . $conn_mysql->error);
    $debug_errors['flagging_area_type'] = $conn_mysql->error;
}
$vals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $vals[] = $r['flagging_area_type'];
    }
}
$filters['flagging_area_type'] = $vals;

// Fishbone Type
$result = fo_query($conn_mysql, "SELECT DISTINCT TRIM(fishbone_type) AS fishbone_type FROM contra_create_wo WHERE fishbone_type IS NOT NULL AND TRIM(fishbone_type) != '' ORDER BY fishbone_type");
if ($result === false) {
    error_log('[get_filter_options] fishbone_type query failed: ' . $conn_mysql->error);
    $debug_errors['fishbone_type'] = $conn_mysql->error;
}
$vals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $vals[] = $r['fishbone_type'];
    }
}
sort($vals, SORT_STRING);
$filters['fishbone_type'] = $vals;

// Vendor — hanya contra_create_wo.assign_vendor.
// Nilai kosong/0/-/NY/NY Assign/No Need dibuang dari daftar, lalu 'NY Assign'
// ditambahkan di paling atas (menggantikan semua nilai placeholder tersebut).
$result = fo_query($conn_mysql, "SELECT DISTINCT TRIM(assign_vendor) AS vendor FROM contra_create_wo
    WHERE assign_vendor IS NOT NULL AND TRIM(assign_vendor) NOT IN ('', '0', '-')
      AND UPPER(TRIM(assign_vendor)) NOT IN ('NULL', 'NY', 'NY ASSIGN', 'NO NEED')
    ORDER BY vendor");
if ($result === false) {
    error_log('[get_filter_options] vendor query failed: ' . $conn_mysql->error);
    $debug_errors['vendor'] = $conn_mysql->error;
}
$vals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $vals[] = $r['vendor'];
    }
}
array_unshift($vals, 'NY Assign');
$filters['vendor'] = $vals;

// Month Work Order Created — dari kolom input_date.
$monthNames = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
];
$result = fo_query($conn_mysql, "SELECT DISTINCT MONTH(input_date) AS m FROM contra_create_wo WHERE input_date IS NOT NULL ORDER BY m ASC");
if ($result === false) {
    error_log('[get_filter_options] month_created query failed: ' . $conn_mysql->error);
    $debug_errors['month_created'] = $conn_mysql->error;
}
$monthVals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $mnum = (int) $r['m'];
        if (isset($monthNames[$mnum])) {
            $monthVals[] = ['value' => $mnum, 'label' => $monthNames[$mnum]];
        }
    }
}
$filters['month_created'] = $monthVals;

// Status Approval — hanya dari contra_create_wo.
$result = fo_query($conn_mysql, "SELECT DISTINCT status_approval FROM contra_create_wo WHERE status_approval IS NOT NULL AND status_approval != '' ORDER BY status_approval");
$vals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $vals[] = $r['status_approval'];
    }
}
$filters['status_approval'] = $vals;

// City — hanya dari contra_create_wo.
$excludedVals = ['0', 'NOT FOUND'];
$result = fo_query($conn_mysql, "SELECT DISTINCT TRIM(city) AS city FROM contra_create_wo WHERE city IS NOT NULL AND TRIM(city) != '' AND TRIM(city) != '0' AND UPPER(TRIM(city)) != 'NOT FOUND'");
if ($result === false) {
    error_log('[get_filter_options] city query failed: ' . $conn_mysql->error);
    $debug_errors['city'] = $conn_mysql->error;
}
$vals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $vals[] = $r['city'];
    }
}
$vals = array_values(array_unique($vals));
sort($vals, SORT_STRING);
$filters['city'] = $vals;

// Region — mapping City→Region (sama seperti tampilan tabel), fallback ke
// kolom region contra_create_wo.
$result = fo_query($conn_mysql, "SELECT DISTINCT TRIM(city) AS city, region FROM contra_create_wo WHERE city IS NOT NULL AND TRIM(city) != '' AND TRIM(city) != '0' AND UPPER(TRIM(city)) != 'NOT FOUND'");
if ($result === false) {
    error_log('[get_filter_options] region query failed: ' . $conn_mysql->error);
    $debug_errors['region'] = $conn_mysql->error;
}
$vals = [];
$seenRegion = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $city = strtoupper($r['city']);
        $reg  = isset($REGION_CITY_MAP[$city]) ? $REGION_CITY_MAP[$city] : (trim($r['region'] ?? '') !== '' ? strtoupper(trim($r['region'])) : null);
        $regKey = $reg !== null ? strtoupper(trim($reg)) : '';
        if ($regKey !== '' && !in_array($regKey, $excludedVals, true) && !isset($seenRegion[$regKey])) {
            $seenRegion[$regKey] = true;
            $vals[] = $reg;
        }
    }
}
sort($vals, SORT_STRING);
$filters['region'] = $vals;

// General Status — nilai asli dari contra_create_wo.general_status.
// "WO Completed" diposisikan paling atas.
$result = fo_query($conn_mysql, "SELECT DISTINCT TRIM(general_status) AS general_status
    FROM contra_create_wo
    WHERE general_status IS NOT NULL AND TRIM(general_status) != '' AND TRIM(general_status) != '0'
    ORDER BY (TRIM(general_status) = 'WO Completed') DESC, general_status");
if ($result === false) {
    error_log('[get_filter_options] general_status query failed: ' . $conn_mysql->error);
    $debug_errors['general_status'] = $conn_mysql->error;
}
$vals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $vals[] = $r['general_status'];
    }
}
$filters['general_status'] = $vals;

// Sub Status — contra_create_wo tidak punya kolom sub_status. UI tetap
// menerima key ini (array kosong) supaya tidak error.
$filters['sub_status'] = [];

// Project Category — turunan kolom decarbonization (Yes/No).
$result = fo_query($conn_mysql, "SELECT DISTINCT CASE
        WHEN decarbonization = 'Yes' THEN 'Decarbonization'
        WHEN decarbonization = 'No'  THEN 'Not Decarbonization'
        ELSE ''
    END AS project_category
    FROM contra_create_wo
    WHERE decarbonization IN ('Yes', 'No')
    ORDER BY project_category");
if ($result === false) {
    error_log('[get_filter_options] project_category query failed: ' . $conn_mysql->error);
    $debug_errors['project_category'] = $conn_mysql->error;
}
$vals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        if ($r['project_category'] !== '') $vals[] = $r['project_category'];
    }
}
$filters['project_category'] = $vals;

// Criteria — di contra_create_wo nilainya ada di kolom category.
$result = fo_query($conn_mysql, "SELECT DISTINCT category AS criteria FROM contra_create_wo WHERE category IS NOT NULL AND category != '' ORDER BY criteria");
if ($result === false) {
    error_log('[get_filter_options] criteria query failed: ' . $conn_mysql->error);
    $debug_errors['criteria'] = $conn_mysql->error;
}
$vals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $vals[] = $r['criteria'];
    }
}
$filters['criteria'] = $vals;

// From CONTRA — contra_create_wo tidak punya kolom from_submit_wo.
$filters['from_submit_wo'] = [];

// WO ID
$result = fo_query($conn_mysql, "SELECT DISTINCT wo_id FROM contra_create_wo WHERE wo_id IS NOT NULL AND wo_id != '' ORDER BY wo_id");
$woIds = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $woIds[] = $r['wo_id'];
    }
}
$filters['wo_id'] = $woIds;

// Node ID
$result = fo_query($conn_mysql, "SELECT DISTINCT node_id FROM contra_create_wo WHERE node_id IS NOT NULL AND node_id != '' ORDER BY node_id");
$nodeIds = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $nodeIds[] = $r['node_id'];
    }
}
$filters['node_id'] = $nodeIds;

// Project Type
$result = fo_query($conn_mysql, "SELECT DISTINCT TRIM(project_type) AS project_type FROM contra_create_wo WHERE project_type IS NOT NULL AND TRIM(project_type) != '' ORDER BY project_type");
if ($result === false) {
    error_log('[get_filter_options] project_type query failed: ' . $conn_mysql->error);
    $debug_errors['project_type'] = $conn_mysql->error;
}
$vals = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $vals[] = $r['project_type'];
    }
}
$filters['project_type'] = $vals;

$response = ['success' => true, 'version' => 'fo-v3-ccw', 'data' => $filters];
if ($debug_mode && !empty($debug_errors)) {
    $response['debug_errors'] = $debug_errors;
}
echo json_encode($response);
