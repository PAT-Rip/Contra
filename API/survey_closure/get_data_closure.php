<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: get_data (Closure)
//  ping, get_regions, get_boundaries (= daftar Cluster Name),
//  get_boundary_meta, get_fdts, get_cluster_ids, get_pid_feeders, get_closure_qty,
//  get_submitted_closures
//
//  Tabel:
//  - Summary : summary_closure  (sumber daftar area: hanya baris yang sudah
//                                 di-assign ke vendor yang login & masih aktif)
//  - Master  : master_rbl       (dipakai hanya untuk get_closure_qty =
//                                 plan_closure_qty area)
//  - Detail  : detail_closure   (dipakai di submit_closure.php)
//
//  Status summary_closure yang tampil untuk surveyor:
//    04. NY Progress  (sudah di-assign ke vendor, belum disurvey)
//    03. On Progress  (survei partial, masih dilanjutkan)
//    02. Waiting Approval / 01. Approved  → tidak tampil
// ──────────────────────────────────────────────────────────────────────

// Status master yang boleh disurvey + syarat qty (dipakai di semua query master)
// NB: plan_closure_qty bertipe VARCHAR → di-CAST ke angka (SIGNED) agar '10' > 0 dan nilai kosong/non-angka dianggap 0
//     tracing_core_status 'No Need Contra' tidak dihitung / tidak ditampilkan.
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

// Status summary_closure yang masih bisa dilanjutkan/dikerjakan surveyor.
// Termasuk label lama ('04. NY Splicing') untuk data historis.
$ACTIVE_CLOSURE_STATUSES_SQL = "('03. On Progress', '04. NY Progress', '04. NY Splicing')";

// Label status lama → label baru
function normalize_closure_status($status)
{
    $s = trim((string)$status);
    if ($s === '01. RFA')         return '01. Approved';
    if ($s === '04. NY Splicing') return '04. NY Progress';
    if ($s === '06. Rejected' || $s === '07. Rejected') return '06. No Need';
    return $s;
}

// Helper: baca parameter dari POST JSON atau GET
$readParams = function (array $keys): array {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
    } else {
        $input = $_GET;
    }
    $out = [];
    foreach ($keys as $k) $out[$k] = trim((string)($input[$k] ?? ''));
    return $out;
};

switch ($action) {

    // ────────────────────────────────────────────────────────────────
    //  PING
    // ────────────────────────────────────────────────────────────────
    case 'ping':
        $_SESSION['last_activity'] = time();
        echo json_encode(['success' => true, 'ts' => time()]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET REGIONS
    //  Hanya area yang sudah di-assign ke vendor yang login
    //  (summary_closure.vendor = vendor session) dan masih aktif
    //  (03. On Progress / 04. NY Progress).
    // ────────────────────────────────────────────────────────────────
    case 'get_regions':
        if ($vendor === '') {
            echo json_encode(['success' => false, 'message' => 'Vendor not set in session.']);
            exit;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT s.region
            FROM   summary_closure s
            WHERE  s.vendor = ?
              AND  s.region       IS NOT NULL AND s.region       <> ''
              AND  s.cluster_name IS NOT NULL AND s.cluster_name <> ''
              AND  s.survey_status IN $ACTIVE_CLOSURE_STATUSES_SQL
            ORDER BY s.region ASC
        ");
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_regions): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 's', $vendor);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $regions = [];
        while ($row = mysqli_fetch_assoc($result)) $regions[] = $row['region'];
        mysqli_stmt_close($stmt);

        echo json_encode(['success' => true, 'regions' => $regions, 'count' => count($regions)]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET BOUNDARIES  (= list Cluster Name)
    //  Sumber: summary_closure yang sudah di-assign ke vendor session
    //  dan masih aktif (03. On Progress / 04. NY Progress).
    //  Cluster yang sudah '02. Waiting Approval' / '01. Approved'
    //  otomatis tidak muncul karena statusnya tidak aktif.
    //  Struktur response dipertahankan (has_duplicate dst.) agar
    //  frontend tidak berubah.
    // ────────────────────────────────────────────────────────────────
    case 'get_boundaries':
        $p      = $readParams(['region']);
        $region = $p['region'];

        if ($vendor === '' || $region === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor or region).']);
            exit;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT s.cluster_name, s.survey_status
            FROM   summary_closure s
            WHERE  s.vendor = ?
              AND  s.region = ?
              AND  s.cluster_name IS NOT NULL AND s.cluster_name <> ''
              AND  s.survey_status IN $ACTIVE_CLOSURE_STATUSES_SQL
        ");
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_boundaries): ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, 'ss', $vendor, $region);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        // Satu baris per cluster; status partial (03) diprioritaskan.
        $clusterStatus = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $name = $row['cluster_name'];
            $st   = normalize_closure_status($row['survey_status']);
            if (!isset($clusterStatus[$name]) || $st === '03. On Progress') {
                $clusterStatus[$name] = $st;
            }
        }
        mysqli_stmt_close($stmt);

        $rank = ['03. On Progress' => 0, '04. NY Progress' => 1];
        $boundaries = [];
        foreach ($clusterStatus as $name => $status) {
            $boundaries[] = [
                'name'          => $name,
                'survey_status' => $status,
                'has_duplicate' => false,
                'permit'        => null, // kolom permit sudah dihapus dari summary_closure
                'split_entry'   => false,
                'label_type'    => null,
            ];
        }

        usort($boundaries, function ($a, $b) use ($rank) {
            $ra = $rank[$a['survey_status']] ?? 2;
            $rb = $rank[$b['survey_status']] ?? 2;
            return $ra === $rb ? strcmp($a['name'], $b['name']) : $ra <=> $rb;
        });

        echo json_encode(['success' => true, 'boundaries' => $boundaries, 'count' => count($boundaries)]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET BOUNDARY META — record aktif terakhir di summary_closure
    // ────────────────────────────────────────────────────────────────
    case 'get_boundary_meta':
        $p            = $readParams(['region', 'boundary']);
        $region       = $p['region'];
        $boundary     = $p['boundary'];

        if ($vendor === '' || $region === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, region, or cluster).']);
            exit;
        }

        // rollback_status dipakai untuk mengenali area hasil Roll Back (Add New Closure / rollback PM).
        $hasRbCol = false;
        if ($resRb = mysqli_query($conn_mysql, "SHOW COLUMNS FROM summary_closure LIKE 'rollback_status'")) {
            $hasRbCol = mysqli_num_rows($resRb) > 0;
            mysqli_free_result($resRb);
        }
        $rbSelect = $hasRbCol ? ', rollback_status' : ", NULL AS rollback_status";

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT closure_id AS survey_id, survey_status$rbSelect
            FROM   summary_closure
            WHERE  vendor        = ?
              AND  region          = ?
              AND  cluster_name  = ?
              AND  survey_status IN $ACTIVE_CLOSURE_STATUSES_SQL
            ORDER BY CASE WHEN survey_status = '03. On Progress' THEN 0 ELSE 1 END,
                     survey_time DESC
            LIMIT 1
        ");
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_boundary_meta): ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, 'sss', $vendor, $region, $boundary);

        mysqli_stmt_execute($stmt);
        $meta = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($meta) {
            $metaStatus = normalize_closure_status($meta['survey_status']);
            // is_rollback  : area roll back langsung oleh PM (rollback_status 'rollback') → pertanyaan
            //                "Area Done?" disembunyikan, otomatis "Ya, Finished".
            // is_add_new   : area hasil Add New Closure yang disetujui PM (rollback_status 'approved')
            //                → pertanyaan "Area Done?" TAMPIL, surveyor memilih sendiri.
            // Edit Existing dikenali di frontend dari adanya baris lock_status = 'unlock'.
            $rbVal      = strtolower(trim((string)($meta['rollback_status'] ?? '')));
            $isRollback = ($metaStatus === '03. On Progress') && $rbVal === 'rollback';
            $isAddNew   = ($metaStatus === '03. On Progress') && $rbVal === 'approved';
            echo json_encode([
                'success'       => true,
                'found'         => true,
                'survey_id'     => $meta['survey_id'],
                'permit'        => null,
                'survey_status' => $metaStatus,
                'is_rollback'   => $isRollback,
                'is_add_new'    => $isAddNew,
            ]);
        } else {
            echo json_encode(['success' => true, 'found' => false, 'survey_id' => null, 'permit' => null]);
        }
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET FDTS — DISTINCT fdt_id dari area yang sudah di-assign ke vendor
    //  dan masih aktif (03. On Progress / 04. NY Progress).
    // ────────────────────────────────────────────────────────────────
    case 'get_fdts':
        $p        = $readParams(['region', 'boundary']);
        $region   = $p['region'];
        $boundary = $p['boundary'];

        if ($vendor === '' || $region === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, region, or cluster).']);
            exit;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT s.fdt_id
            FROM   summary_closure s
            WHERE  s.vendor       = ?
              AND  s.region       = ?
              AND  s.cluster_name = ?
              AND  s.fdt_id IS NOT NULL AND s.fdt_id <> ''
              AND  s.survey_status IN $ACTIVE_CLOSURE_STATUSES_SQL
            ORDER BY s.fdt_id ASC
        ");
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_fdts): ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, 'sss', $vendor, $region, $boundary);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $fdts = [];
        while ($row = mysqli_fetch_assoc($result)) $fdts[] = $row['fdt_id'];
        mysqli_stmt_close($stmt);

        echo json_encode(['success' => true, 'fdts' => $fdts, 'count' => count($fdts), 'auto_fill' => count($fdts) === 1]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET CLUSTER IDS — DISTINCT cluster_id dari area yang sudah
    //  di-assign ke vendor dan masih aktif.
    //  fdt_id opsional (mempersempit list)
    // ────────────────────────────────────────────────────────────────
    case 'get_cluster_ids':
        $p        = $readParams(['region', 'boundary', 'fdt_id']);
        $region   = $p['region'];
        $boundary = $p['boundary'];
        $fdt_id   = $p['fdt_id'];

        if ($vendor === '' || $region === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, region, or cluster).']);
            exit;
        }

        $fdtFilter  = '';
        $bindTypes  = 'sss';
        $bindParams = [$vendor, $region, $boundary];
        if ($fdt_id !== '') {
            $fdtFilter    = ' AND s.fdt_id = ?';
            $bindTypes   .= 's';
            $bindParams[] = $fdt_id;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT s.cluster_id
            FROM   summary_closure s
            WHERE  s.vendor       = ?
              AND  s.region       = ?
              AND  s.cluster_name = ?
              $fdtFilter
              AND  s.cluster_id IS NOT NULL AND s.cluster_id <> ''
              AND  s.survey_status IN $ACTIVE_CLOSURE_STATUSES_SQL
            ORDER BY s.cluster_id ASC
        ");
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_cluster_ids): ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, $bindTypes, ...$bindParams);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $cluster_ids = [];
        while ($row = mysqli_fetch_assoc($result)) $cluster_ids[] = $row['cluster_id'];
        mysqli_stmt_close($stmt);

        echo json_encode([
            'success'     => true,
            'cluster_ids' => $cluster_ids,
            'count'       => count($cluster_ids),
            'auto_fill'   => count($cluster_ids) === 1,
        ]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET PID FEEDERS — DISTINCT pid_feeder dari area yang sudah
    //  di-assign ke vendor dan masih aktif
    //  (region + cluster_name [+ fdt_id jika dipilih])
    // ────────────────────────────────────────────────────────────────
    case 'get_pid_feeders':
        $p        = $readParams(['region', 'boundary', 'fdt_id']);
        $region   = $p['region'];
        $boundary = $p['boundary'];
        $fdt_id   = $p['fdt_id'];

        if ($vendor === '' || $region === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, region, or cluster).']);
            exit;
        }

        $fdtFilter  = '';
        $bindTypes  = 'sss';
        $bindParams = [$vendor, $region, $boundary];
        if ($fdt_id !== '') {
            $fdtFilter    = ' AND s.fdt_id = ?';
            $bindTypes   .= 's';
            $bindParams[] = $fdt_id;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT s.pid_feeder
            FROM   summary_closure s
            WHERE  s.vendor       = ?
              AND  s.region       = ?
              AND  s.cluster_name = ?
              $fdtFilter
              AND  s.pid_feeder IS NOT NULL AND s.pid_feeder <> ''
              AND  s.survey_status IN $ACTIVE_CLOSURE_STATUSES_SQL
            ORDER BY s.pid_feeder ASC
        ");
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_pid_feeders): ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, $bindTypes, ...$bindParams);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $pid_feeders = [];
        while ($row = mysqli_fetch_assoc($result)) $pid_feeders[] = $row['pid_feeder'];
        mysqli_stmt_close($stmt);

        echo json_encode([
            'success'     => true,
            'pid_feeders' => $pid_feeders,
            'count'       => count($pid_feeders),
            'auto_fill'   => count($pid_feeders) === 1,
        ]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET CLOSURE QTY — total plan_closure_qty (master_rbl) untuk area terpilih
    //  Wajib: region + cluster_name. Opsional (mempersempit area):
    //  cluster_id, fdt_id, pid_feeder.
    //  plan_closure_qty VARCHAR → di-CAST ke angka; kosong/non-angka = 0.
    // ────────────────────────────────────────────────────────────────
    case 'get_closure_qty':
        $p          = $readParams(['region', 'boundary', 'cluster_id', 'fdt_id', 'pid_feeder']);
        $region     = $p['region'];
        $boundary   = $p['boundary'];

        if ($vendor === '' || $region === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, region, or cluster).']);
            exit;
        }

        $extra      = '';
        $bindTypes  = 'sss';
        $bindParams = [$vendor, $region, $boundary];
        foreach (['cluster_id', 'fdt_id', 'pid_feeder'] as $col) {
            if ($p[$col] !== '') {
                $extra        .= " AND m.$col = ?";
                $bindTypes    .= 's';
                $bindParams[]  = $p[$col];
            }
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT COALESCE(SUM(CAST(TRIM(m.plan_closure_qty) AS SIGNED)), 0) AS qty
            FROM   master_rbl m
            WHERE  m.contractor_activation = ?
              AND  m.region       = ?
              AND  m.cluster_name = ?
              $extra
              AND  $MASTER_ELIGIBLE_SQL
        ");
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_closure_qty): ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, $bindTypes, ...$bindParams);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        echo json_encode(['success' => true, 'qty' => (int)($row['qty'] ?? 0)]);
        break;

    // ────────────────────────────────────────────────────────────────
    //  GET SUBMITTED CLOSURES — baris detail_closure yang SUDAH tersubmit
    //  untuk area berstatus '03. On Progress' (dilanjutkan surveyor).
    //  Dipakai frontend untuk menampilkan baris terkunci (read-only) di
    //  Closure Details. Closure_id dipilih dengan aturan yang sama seperti
    //  get_boundary_meta / submit. Foto TIDAK dikirim (hanya status terisi).
    // ────────────────────────────────────────────────────────────────
    case 'get_submitted_closures':
        $p        = $readParams(['region', 'boundary']);
        $region   = $p['region'];
        $boundary = $p['boundary'];

        if ($vendor === '' || $region === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, region, or cluster).']);
            exit;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT closure_id
            FROM   summary_closure
            WHERE  vendor        = ?
              AND  region        = ?
              AND  cluster_name  = ?
              AND  survey_status = '03. On Progress'
            ORDER BY survey_time DESC
            LIMIT 1
        ");
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_submitted_closures summary): ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, 'sss', $vendor, $region, $boundary);
        mysqli_stmt_execute($stmt);
        $sum = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$sum) {
            echo json_encode(['success' => true, 'closures' => [], 'count' => 0]);
            break;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT tracing_id, tracing_core, image_before, image_after, location, COALESCE(lock_status, 'lock') AS lock_status, COALESCE(lock_remark, '') AS lock_remark
            FROM   detail_closure
            WHERE  closure_id = ?
            ORDER BY CAST(SUBSTRING_INDEX(tracing_id, 'TRC-', -1) AS UNSIGNED) ASC, tracing_id ASC
        ");
        if (!$stmt) {
            // Migration lock belum dijalankan → fallback tanpa kolom lock.
            $stmt = mysqli_prepare($conn_mysql, "
                SELECT tracing_id, tracing_core, image_before, image_after, location, 'lock' AS lock_status, '' AS lock_remark
                FROM   detail_closure
                WHERE  closure_id = ?
                ORDER BY CAST(SUBSTRING_INDEX(tracing_id, 'TRC-', -1) AS UNSIGNED) ASC, tracing_id ASC
            ");
        }
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_submitted_closures detail): ' . mysqli_error($conn_mysql)]);
            exit;
        }
        mysqli_stmt_bind_param($stmt, 's', $sum['closure_id']);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $closures = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $closures[] = [
                'tracing_id'   => $r['tracing_id'],
                'tracing_core' => $r['tracing_core'],
                'has_before'   => trim((string)$r['image_before']) !== '',
                'has_after'    => trim((string)$r['image_after'])  !== '',
                'location'     => $r['location'],
                'lock_status'  => $r['lock_status'] ?? 'lock',
                'lock_remark'  => $r['lock_remark'] ?? '',
            ];
        }
        mysqli_stmt_close($stmt);

        echo json_encode(['success' => true, 'closure_id' => $sum['closure_id'], 'closures' => $closures, 'count' => count($closures)]);
        break;

}