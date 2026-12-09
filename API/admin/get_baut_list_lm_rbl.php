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
ini_set('session.gc_maxlifetime', 900); // ← samakan dengan admin_page.php
session_start();

header('Content-Type: application/json');

// Satu check saja: hanya Super Admin & Admin(Closure) yang boleh akses
if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'], true)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';

if (!$conn_mysql) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$sql = "
    SELECT
        l.cluster_id,
        b.cluster_name,
        l.vendor,
        l.no_baut,
        l.created,
        l.create_by,
        l.total_lines,
        l.total_fat,
        l.total_hp,
        (grp.cnt - 1) AS total_revision
    FROM contra_rbl_baut_list_lm l
    LEFT JOIN rbl_bast b ON b.cluster_id = l.cluster_id
    INNER JOIN (
        SELECT
            cluster_id,
            COUNT(*) AS cnt,
            MAX(revision_date) AS max_rev_date
        FROM contra_rbl_baut_list_lm
        GROUP BY cluster_id
    ) grp ON grp.cluster_id = l.cluster_id
    WHERE
        grp.cnt = 1
        OR
        (grp.cnt > 1 AND l.revision_date = grp.max_rev_date)
    GROUP BY l.cluster_id, l.vendor, l.no_baut, l.created, l.create_by, l.total_lines, l.total_fat, l.total_hp, grp.cnt
    ORDER BY l.created DESC
";

$result = mysqli_query($conn_mysql, $sql);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Query failed: ' . mysqli_error($conn_mysql)]);
    exit;
}

$data = [];
$no = 1;
while ($row = mysqli_fetch_assoc($result)) {
    $row['no'] = $no++;
    $data[] = $row;
}

// Revision detail query
$sql_rev = "
    SELECT
        cluster_id,
        revision_date,
        created,
        ROW_NUMBER() OVER (PARTITION BY cluster_id ORDER BY revision_date ASC) - 1 AS revision_no
    FROM contra_rbl_baut_list_lm
    ORDER BY cluster_id ASC, revision_date ASC
";

$result_rev = mysqli_query($conn_mysql, $sql_rev);

$revisions = [];
if ($result_rev) {
    while ($rev_row = mysqli_fetch_assoc($result_rev)) {
        $cid         = $rev_row['cluster_id'];
        $revision_no = (int)$rev_row['revision_no'];
        $is_original = ($revision_no === 0);
        $date = ($is_original && empty($rev_row['revision_date']))
            ? $rev_row['created']
            : $rev_row['revision_date'];
        $revisions[$cid][] = [
            'revision_no'   => $revision_no,
            'revision_date' => $date,
        ];
    }
}

echo json_encode(['success' => true, 'data' => $data, 'revisions' => $revisions, 'count' => count($data)]);
mysqli_close($conn_mysql);
