<?php
/*
 * Sumber data untuk wo_approval & wo_status: HANYA contra_create_wo.
 * Tidak ada join/subquery/UNION ke master_nosa, master_relocation,
 * master_backbone, atau tabel lain.
 */
$where = [];
$params = [];
$types = '';

function addMultiFilter($field, $raw, &$where, &$params, &$types, $colType = 's') {
    if (empty($raw)) return;
    $vals = array_filter(array_map('trim', explode(',', $raw)));
    if (empty($vals)) return;
    if (count($vals) === 1) {
        $where[] = $field . ' = ?';
        $params[] = reset($vals);
        $types .= $colType;
    } else {
        $placeholders = [];
        foreach ($vals as $v) {
            $placeholders[] = '?';
            $params[] = $v;
            $types .= $colType;
        }
        $where[] = $field . ' IN (' . implode(',', $placeholders) . ')';
    }
}

require __DIR__ . '/region_map.php';

if (!empty($_GET['wo_id'])) {
    $where[] = 'wo_id LIKE ?';
    $params[] = '%' . $_GET['wo_id'] . '%';
    $types .= 's';
}
if (!empty($_GET['node_id'])) {
    $where[] = 'node_id LIKE ?';
    $params[] = '%' . $_GET['node_id'] . '%';
    $types .= 's';
}
// Project Name — free text, cocok bila project_name MENGANDUNG teks yang diketik.
if (isset($_GET['project_name']) && trim($_GET['project_name']) !== '') {
    $where[] = 'project_name LIKE ?';
    $params[] = '%' . addcslashes(trim($_GET['project_name']), '\\%_') . '%';
    $types .= 's';
}
addMultiFilter('project_type', $_GET['project_type'] ?? '', $where, $params, $types);
addMultiFilter('flagging_area_type', $_GET['flagging_area_type'] ?? '', $where, $params, $types);
addMultiFilter('fishbone_type', $_GET['fishbone_type'] ?? '', $where, $params, $types);
addMultiFilter('assign_vendor', $_GET['assign_vendor'] ?? '', $where, $params, $types);
addMultiFilter('status_approval', $_GET['status_approval'] ?? '', $where, $params, $types);
addMultiFilter('city', $_GET['city'] ?? '', $where, $params, $types);
addMultiFilter('region', $_GET['region'] ?? '', $where, $params, $types);
// Project Category = turunan kolom decarbonization (Yes/No) di contra_create_wo.
addMultiFilter('project_category', $_GET['project_category'] ?? '', $where, $params, $types);
// Criteria = kolom category di contra_create_wo (nilai historisnya sama).
addMultiFilter('criteria', $_GET['criteria'] ?? '', $where, $params, $types);
// Kolom sub_status & from_submit_wo tidak ada di contra_create_wo. Paramanya
// diabaikan agar UI lama tidak error; tidak ada tabel lain yang dibaca.
if (!empty($_GET['general_status'])) {
    addMultiFilter('general_status', $_GET['general_status'], $where, $params, $types);
}
if (!empty($_GET['month_created'])) {
    $monthVals = array_filter(array_map('intval', explode(',', $_GET['month_created'])));
    if (!empty($monthVals)) {
        $placeholders = [];
        foreach ($monthVals as $mv) {
            $placeholders[] = '?';
            $params[] = $mv;
            $types .= 'i';
        }
        $where[] = 'MONTH(input_date) IN (' . implode(',', $placeholders) . ')';
    }
}

// Region diturunkan dari city (mapping hardcoded), fallback ke kolom region
// contra_create_wo. Tidak membaca tabel lain.
$regionExpr = regionValueExpr('city', "COALESCE(NULLIF(region, ''), '')");

$sql = "SELECT * FROM (
            SELECT
                CONVERT(wo_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS wo_id,
                CONVERT(project_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS project_id,
                CONVERT(project_name USING utf8mb4) COLLATE utf8mb4_unicode_ci AS project_name,
                CONVERT(project_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS project_type,
                CONVERT(flagging_area_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS flagging_area_type,
                CONVERT(fishbone_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS fishbone_type,
                CONVERT(start_point USING utf8mb4) COLLATE utf8mb4_unicode_ci AS start_point,
                CONVERT(end_point USING utf8mb4) COLLATE utf8mb4_unicode_ci AS end_point,
                CONVERT(site_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS site_id,
                CONVERT(node_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS node_id,
                CONVERT(city USING utf8mb4) COLLATE utf8mb4_unicode_ci AS city,
                CONVERT({$regionExpr} USING utf8mb4) COLLATE utf8mb4_unicode_ci AS region,
                CONVERT(vendor_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS vendor_type,
                CONVERT(assign_vendor USING utf8mb4) COLLATE utf8mb4_unicode_ci AS assign_vendor,
                CONVERT(category USING utf8mb4) COLLATE utf8mb4_unicode_ci AS category,
                CONVERT(category USING utf8mb4) COLLATE utf8mb4_unicode_ci AS criteria,
                CONVERT(CASE
                    WHEN decarbonization = 'Yes' THEN 'Decarbonization'
                    WHEN decarbonization = 'No'  THEN 'Not Decarbonization'
                    ELSE ''
                END USING utf8mb4) COLLATE utf8mb4_unicode_ci AS project_category,
                CONVERT(decarbonization USING utf8mb4) COLLATE utf8mb4_unicode_ci AS decarbonization,
                CONVERT(general_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS general_status,
                CONVERT(NULL USING utf8mb4) COLLATE utf8mb4_unicode_ci AS sub_status,
                CONVERT(drop_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS drop_status,
                CONVERT(drop_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS contra_drop_status,
                CONVERT(drop_remark USING utf8mb4) COLLATE utf8mb4_unicode_ci AS drop_remark,
                CONVERT(cable_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS cable_type,
                cable_lenght,
                timeline_finish,
                CONVERT(request_by USING utf8mb4) COLLATE utf8mb4_unicode_ci AS request_by,
                CONVERT(email USING utf8mb4) COLLATE utf8mb4_unicode_ci AS email,
                CONVERT(remarks USING utf8mb4) COLLATE utf8mb4_unicode_ci AS remarks,
                CONVERT(file_abd_cmld USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_abd_cmld,
                CONVERT(file_atp USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_atp,
                CONVERT(file_permit USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_permit,
                CONVERT(file_boq USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_boq,
                CONVERT(file_apd USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_apd,
                CONVERT(file_surat_government USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_surat_government,
                CONVERT(file_request_ch USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_request_ch,
                CONVERT(file_list_cust_act USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_list_cust_act,
                CONVERT(file_list_hpa USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_list_hpa,
                CONVERT(file_apjatel USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_apjatel,
                CONVERT(file_kmz USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_kmz,
                CONVERT(file_kmz_hld USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_kmz_hld,
                CONVERT(file_kmz_lld USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_kmz_lld,
                CONVERT(file_trf USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_trf,
                CONVERT(file_job_details USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_job_details,
                CONVERT(ticket_req_dismantle USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ticket_req_dismantle,
                hp_active_hfc,
                CONVERT(ch_requested USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ch_requested,
                CONVERT(olt_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS olt_id,
                CONVERT(input_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS input_id,
                input_date,
                CONVERT(status_approval USING utf8mb4) COLLATE utf8mb4_unicode_ci AS status_approval,
                approved_date,
                rejected_date,
                CONVERT(reject_remark USING utf8mb4) COLLATE utf8mb4_unicode_ci AS reject_remark,
                CONVERT(decision_by USING utf8mb4) COLLATE utf8mb4_unicode_ci AS decision_by,
                confirm_xl_date,
                CONVERT(confirm_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS confirm_status,
                hp_migration_deadline,
                CONVERT(pid USING utf8mb4) COLLATE utf8mb4_unicode_ci AS pid,
                input_pid_date,
                hld_completed_date,
                lld_completed_date,
                assign_vendor_date,
                wo_completed_date
            FROM contra_create_wo
        ) AS combined";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= " ORDER BY CASE WHEN status_approval IN ('Approved', 'NY Create WO') THEN 0 ELSE 1 END, input_date DESC, wo_id DESC";

$stmt = mysqli_prepare($conn_mysql, $sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Prepare error: ' . mysqli_error($conn_mysql)]);
    exit;
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode(['success' => true, 'data' => $data]);