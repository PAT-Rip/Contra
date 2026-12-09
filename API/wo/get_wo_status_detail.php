<?php
/*
 * Cache detail status untuk wo_approval & wo_status.
 * Sumber: HANYA contra_create_wo. Tidak ada join ke master_nosa,
 * master_relocation, master_backbone, atau tabel lain.
 */
$where = [];
$params = [];
$types = '';

if (!empty($_GET['wo_id'])) {
    $where[] = 'TRIM(wo_id) LIKE ?';
    $params[] = '%' . trim($_GET['wo_id']) . '%';
    $types .= 's';
}

$sql = "SELECT
            CONVERT(wo_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS wo_id,
            CONVERT(status_approval USING utf8mb4) COLLATE utf8mb4_unicode_ci AS status_approval,
            confirm_xl_date,
            CONVERT(assign_vendor USING utf8mb4) COLLATE utf8mb4_unicode_ci AS wo_vendor,
            CONVERT(file_boq USING utf8mb4) COLLATE utf8mb4_unicode_ci AS wo_file_boq,
            CONVERT(file_abd_cmld USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_abd_cmld,
            CONVERT(file_atp USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_atp,
            CONVERT(file_permit USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_permit,
            CONVERT(file_kmz_hld USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_kmz_hld,
            CONVERT(file_trf USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_trf,
            CONVERT(file_kmz_lld USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_kmz_lld,
            CONVERT(file_apd USING utf8mb4) COLLATE utf8mb4_unicode_ci AS file_apd,
            CONVERT(pid USING utf8mb4) COLLATE utf8mb4_unicode_ci AS wo_pid,
            CONVERT(general_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS general_status,
            CONVERT(confirm_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS confirm_status,
            hp_migration_deadline,
            input_pid_date,
            CONVERT(drop_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS drop_status,
            CONVERT(drop_status USING utf8mb4) COLLATE utf8mb4_unicode_ci AS status_drop,
            CONVERT(drop_remark USING utf8mb4) COLLATE utf8mb4_unicode_ci AS drop_remark,
            CONVERT(drop_remark USING utf8mb4) COLLATE utf8mb4_unicode_ci AS drop_remarks,
            CONVERT(category USING utf8mb4) COLLATE utf8mb4_unicode_ci AS category,
            CONVERT(decarbonization USING utf8mb4) COLLATE utf8mb4_unicode_ci AS decarbonization,
            CONVERT(project_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS project_type,
            CONVERT(flagging_area_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS flagging_area_type,
            CONVERT(city USING utf8mb4) COLLATE utf8mb4_unicode_ci AS city,
            CONVERT(region USING utf8mb4) COLLATE utf8mb4_unicode_ci AS region,
            CONVERT(fishbone_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS fishbone_type,
            CONVERT(cable_type USING utf8mb4) COLLATE utf8mb4_unicode_ci AS cable_type,
            cable_lenght,
            CONVERT(request_by USING utf8mb4) COLLATE utf8mb4_unicode_ci AS request_by,
            CONVERT(decision_by USING utf8mb4) COLLATE utf8mb4_unicode_ci AS decision_by,
            approved_date,
            rejected_date,
            input_date,
            timeline_finish,
            wo_completed_date,
            assign_vendor_date,
            hld_completed_date,
            lld_completed_date,
            CONVERT(olt_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS olt_id,
            CONVERT(input_id USING utf8mb4) COLLATE utf8mb4_unicode_ci AS input_id
        FROM contra_create_wo";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY wo_id';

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
    // Bersihkan nilai date yang mungkin string kosong atau 0000-00-00
    $dateFields = [
        'confirm_xl_date', 'hp_migration_deadline', 'input_pid_date',
        'approved_date', 'rejected_date', 'input_date', 'timeline_finish',
        'wo_completed_date', 'assign_vendor_date', 'hld_completed_date', 'lld_completed_date',
    ];
    foreach ($dateFields as $f) {
        if (isset($row[$f]) && ($row[$f] === '0000-00-00' || trim((string) $row[$f]) === '')) {
            $row[$f] = null;
        }
    }
    $data[$row['wo_id']] = $row;
}

echo json_encode(['success' => true, 'data' => $data]);