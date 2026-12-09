<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: get_boq_candidates
//  Returns the list of Work Orders that are eligible for BOQ submission:
//    - flagging_area_type = Dismantle
//    - status_approval    = Approved
//    - file_boq IS NULL (or empty)
//  The frontend uses this list for the WO ID / Node ID comboboxes and for
//  auto-filling the paired field.
// ──────────────────────────────────────────────────────────────────────

$sql = "SELECT wo_id, node_id, project_name, city, region, timeline_finish,
               request_by, input_date, category
        FROM contra_create_wo
        WHERE flagging_area_type = 'Dismantle'
          AND status_approval = 'Approved'
          AND (file_boq IS NULL OR file_boq = '')
          AND node_id IS NOT NULL AND node_id <> ''
        ORDER BY input_date DESC, wo_id DESC";

$result = mysqli_query($conn_mysql, $sql);
if (!$result) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode(['success' => true, 'data' => $data]);
