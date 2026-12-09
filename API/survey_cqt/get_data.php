<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: get_data
//  Menangani semua request pengambilan data:
//  ping, get_surveyors, get_cities, get_boundaries, get_fdts, get_boundary_meta
// ──────────────────────────────────────────────────────────────────────

switch ($action) {

    // ────────────────────────────────────────────────────────────────
    //  PING — keep-alive, refreshes session timestamp
    // ────────────────────────────────────────────────────────────────
    case 'ping':
        $_SESSION['last_activity'] = time();
        echo json_encode(['success' => true, 'ts' => time()]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET SURVEYORS
    //  Returns distinct username from contra_surveyor for session vendor
    // ────────────────────────────────────────────────────────────────
    case 'get_surveyors':
        if ($vendor === '') {
            echo json_encode(['success' => false, 'message' => 'Vendor not set in session.']);
            exit;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT username
            FROM   contra_surveyor
            WHERE  vendor = ?
              AND  username IS NOT NULL
              AND  username <> ''
            ORDER BY username ASC
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_surveyors): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 's', $vendor);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $surveyors = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $surveyors[] = $row['username'];
        }
        mysqli_stmt_close($stmt);

        echo json_encode([
            'success'   => true,
            'surveyors' => $surveyors,
            'count'     => count($surveyors),
        ]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET CITIES
    //  Ambil distinct city_town dari survey_cqt untuk vendor session
    // ────────────────────────────────────────────────────────────────
    case 'get_cities':
        if ($vendor === '') {
            echo json_encode(['success' => false, 'message' => 'Vendor not set in session.']);
            exit;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT m.city_town
            FROM   survey_cqt m
            WHERE  m.vendor       = ?
              AND  m.city_town    IS NOT NULL
              AND  m.city_town   <> ''
              AND  m.node_id      IS NOT NULL
              AND  m.node_id     <> ''
              AND  m.city_town NOT IN (
                  SELECT x.city FROM (
                      SELECT sc.city_town AS city,
                             COUNT(DISTINCT sc.node_id) AS total,
                             COUNT(DISTINCT CASE WHEN latest.survey_status = '01. Done Survey' OR sc.vendor_document_information = '01. ABD Submitted' THEN sc.node_id END) AS done_cnt
                      FROM   survey_cqt sc
                      LEFT JOIN (
                          SELECT s.city, s.boundary_name, s.survey_status
                          FROM   summary_cqt s
                          INNER JOIN (
                              SELECT vendor, city, boundary_name, MAX(survey_time) AS max_time
                              FROM   summary_cqt
                              WHERE  vendor = ?
                              GROUP  BY vendor, city, boundary_name
                          ) lm ON s.vendor = lm.vendor AND s.city = lm.city AND s.boundary_name = lm.boundary_name AND s.survey_time = lm.max_time
                          WHERE  s.vendor = ?
                      ) latest ON latest.boundary_name = sc.node_id AND latest.city = sc.city_town
                      WHERE  sc.vendor       = ?
                        AND  sc.city_town    IS NOT NULL AND sc.city_town <> ''
                        AND  sc.node_id      IS NOT NULL AND sc.node_id <> ''
                      GROUP  BY sc.city_town
                      HAVING total = done_cnt
                  ) x
              )
            ORDER BY m.city_town ASC
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_cities): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 'ssss', $vendor, $vendor, $vendor, $vendor);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $cities = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $cities[] = $row['city_town'];
        }
        mysqli_stmt_close($stmt);

        echo json_encode([
            'success' => true,
            'cities'  => $cities,
            'count'   => count($cities),
        ]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET BOUNDARIES
    //  Ambil distinct node_id dari survey_cqt untuk vendor + city
    // ────────────────────────────────────────────────────────────────
    case 'get_boundaries':
        $city = trim($_GET['city'] ?? '');

        if ($vendor === '' || $city === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor or city).']);
            exit;
        }

        // Join ke summary_cqt untuk ambil survey_status & permit TERBARU
        // (berdasarkan survey_time paling akhir) per boundary, supaya
        // node id dengan status '02. Partial Survey' bisa ditandai dan
        // ditaruh paling atas.
        $stmt = mysqli_prepare($conn_mysql, "
            SELECT
                   m.node_id                     AS name,
                   latest.survey_status           AS survey_status,
                   latest.permit                  AS permit
            FROM   survey_cqt m
            LEFT JOIN (
                SELECT s.boundary_name, s.survey_status, s.permit
                FROM   summary_cqt s
                INNER JOIN (
                    SELECT vendor, city, boundary_name, MAX(survey_time) AS max_time
                    FROM   summary_cqt
                    GROUP  BY vendor, city, boundary_name
                ) latest_max
                    ON  s.vendor        = latest_max.vendor
                    AND s.city          = latest_max.city
                    AND s.boundary_name = latest_max.boundary_name
                    AND s.survey_time   = latest_max.max_time
                WHERE  s.vendor = ?
                  AND  s.city   = ?
            ) latest ON latest.boundary_name = m.node_id
            WHERE  m.vendor       = ?
              AND  m.city_town    = ?
              AND  m.node_id     IS NOT NULL
              AND  m.node_id     <> ''
              AND  (latest.survey_status IS NULL OR latest.survey_status != '01. Done Survey')
              AND  (m.vendor_document_information IS NULL OR m.vendor_document_information != '01. ABD Submitted')
            GROUP BY m.node_id, latest.survey_status, latest.permit, m.vendor_document_information
            ORDER BY
                (latest.survey_status = '02. Partial Survey') DESC,
                m.node_id ASC
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_boundaries): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 'ssss', $vendor, $city, $vendor, $city);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $boundaries = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $boundaries[] = [
                'name'          => $row['name'],
                'survey_status' => $row['survey_status'],
                'permit'        => $row['permit'],
            ];
        }
        mysqli_stmt_close($stmt);

        echo json_encode([
            'success'    => true,
            'boundaries' => $boundaries,
            'count'      => count($boundaries),
        ]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET BOUNDARY META
    //  Mengambil survey_id dan permit dari summary_cqt untuk
    //  boundary partial yang sudah pernah disurvey sebelumnya.
    // ────────────────────────────────────────────────────────────────
    case 'get_boundary_meta':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input    = json_decode(file_get_contents('php://input'), true) ?? [];
            $city     = trim($input['city']     ?? '');
            $boundary = trim($input['boundary'] ?? '');
        } else {
            $city     = trim($_GET['city']     ?? '');
            $boundary = trim($_GET['boundary'] ?? '');
        }

        if ($vendor === '' || $city === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, city, or boundary).']);
            exit;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT survey_id, permit
            FROM   summary_cqt
            WHERE  vendor        = ?
              AND  city          = ?
              AND  boundary_name = ?
              AND  survey_status IN ('02. Partial Survey', '03. On Schedule')
            ORDER BY survey_time DESC
            LIMIT 1
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_boundary_meta): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 'sss', $vendor, $city, $boundary);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $meta   = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($meta) {
            echo json_encode([
                'success'    => true,
                'found'      => true,
                'survey_id'  => $meta['survey_id'],
                'permit'     => $meta['permit'],
            ]);
        } else {
            echo json_encode([
                'success'   => true,
                'found'     => false,
                'survey_id' => null,
                'permit'    => null,
            ]);
        }
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET FDTS
    //  Returns distinct fdt_id_cqt dari survey_cqt
    //  untuk kombinasi vendor + city + boundary (node_id)
    // ────────────────────────────────────────────────────────────────
    case 'get_fdts':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input    = json_decode(file_get_contents('php://input'), true) ?? [];
            $city     = trim($input['city']     ?? '');
            $boundary = trim($input['boundary'] ?? '');
        } else {
            $city     = trim($_GET['city']     ?? '');
            $boundary = trim($_GET['boundary'] ?? '');
        }

        if ($vendor === '' || $city === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, city, or boundary).']);
            exit;
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT fdt_id_cqt
            FROM   survey_cqt
            WHERE  vendor    = ?
              AND  city_town = ?
              AND  node_id   = ?
              AND  fdt_id_cqt IS NOT NULL
              AND  fdt_id_cqt <> ''
            ORDER BY fdt_id_cqt ASC
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_fdts): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 'sss', $vendor, $city, $boundary);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $fdts = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $fdts[] = $row['fdt_id_cqt'];
        }
        mysqli_stmt_close($stmt);

        echo json_encode([
            'success'   => true,
            'fdts'      => $fdts,
            'count'     => count($fdts),
            'auto_fill' => count($fdts) === 1,
        ]);
        break;
}