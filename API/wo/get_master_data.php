<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: get_master_data
//  Retrieves master data to populate dropdowns in wo_page.php:
//    - flagging_area_type (distinct)
//    - city (distinct) + city → region mapping
//    - vendor (distinct) — used for the SJUT dropdown
// ──────────────────────────────────────────────────────────────────────

try {
    // ── Flagging Area Type (fixed values) ──────────────────────────
    $flaggingTypes = ['Dismantle', 'Government', 'Improvement', 'Inisiative'];

    // ── City + Region map ───────────────────────────────────────────
    $cities         = [];
    $cityRegionMap  = [];
    $res2 = mysqli_query($conn_mysql, "
        SELECT DISTINCT city, region
        FROM   master_nosa
        WHERE  city IS NOT NULL AND city <> ''
        ORDER  BY city ASC
    ");
    if (!$res2) throw new Exception('city/region query failed: ' . mysqli_error($conn_mysql));
    while ($row = mysqli_fetch_assoc($res2)) {
        $cityName = $row['city'];
        if (!in_array($cityName, $cities, true)) {
            $cities[] = $cityName;
        }
        // Take the first region found for this city
        if (!isset($cityRegionMap[$cityName]) && $row['region'] !== null && $row['region'] !== '') {
            $cityRegionMap[$cityName] = $row['region'];
        }
    }

    // ── Vendor (distinct) — for the SJUT dropdown ───────────────────
    $vendors = [];
    $res3 = mysqli_query($conn_mysql, "
        SELECT DISTINCT vendor
        FROM   master_nosa
        WHERE  vendor IS NOT NULL AND vendor <> ''
        ORDER  BY vendor ASC
    ");
    if (!$res3) throw new Exception('vendor query failed: ' . mysqli_error($conn_mysql));
    while ($row = mysqli_fetch_assoc($res3)) {
        $vendors[] = $row['vendor'];
    }

    echo json_encode([
        'success'              => true,
        'flagging_area_types'  => $flaggingTypes,
        'cities'                => $cities,
        'city_region_map'       => $cityRegionMap,
        'vendors'               => $vendors,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}