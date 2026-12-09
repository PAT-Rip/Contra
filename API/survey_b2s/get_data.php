<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: get_data
//  Menangani semua request pengambilan data:
//  ping, get_surveyors, get_cities, get_boundaries, get_fdts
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
              AND  category = 'LD'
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
    //  Langkah 1 : Ambil dari master_ld_b2s yang kolom survey_status-nya
    //              '03. Partial Survey' atau '04. On Schedule'
    //  Langkah 2 : Exclude boundary yang di ld_summary_b2s sudah ada
    //              record dengan survey_status = '02. Done Survey'
    //  Hasilnya  : hanya city yang masih punya minimal 1 boundary
    //              belum selesai yang ditampilkan
    // ────────────────────────────────────────────────────────────────
    case 'get_cities':
        if ($vendor === '') {
            echo json_encode(['success' => false, 'message' => 'Vendor not set in session.']);
            exit;
        }

        // City dianggap "masih aktif" jika ada minimal 1 boundary di
        // master_ld_b2s yang:
        //  (a) survey_status master = 03/04/05, ATAU
        //      ada record aktif (03/04/07) di ld_summary_b2s dengan
        //      boundary + permit_id yang sama (master bisa saja sudah
        //      tidak aktif tapi progres nyata masih berjalan di summary), DAN
        //  (b) belum Done di ld_summary_b2s
        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT m.city
            FROM   master_ld_b2s m
            WHERE  m.vendor       = ?
              AND  m.city         IS NOT NULL
              AND  m.city         <> ''
              AND  m.fdt_name     IS NOT NULL
              AND  m.fdt_name     <> ''
              AND  (
                    m.survey_status IN ('03. Partial Survey', '04. On Schedule', '05. NY Schedule')
                    OR EXISTS (
                        SELECT 1
                        FROM   ld_summary_b2s sx
                        WHERE  sx.vendor        = m.vendor
                          AND  sx.city          = m.city
                          AND  sx.boundary_name = m.fdt_name
                          AND  sx.permit_id     = m.permit_id
                          AND  sx.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                    )
                  )
              AND  NOT EXISTS (
                  SELECT 1
                  FROM   ld_summary_b2s s
                  WHERE  s.vendor        = m.vendor
                    AND  s.city          = m.city
                    AND  s.boundary_name = m.fdt_name
                    AND  s.survey_status = '02. Done Survey'
              )
            ORDER BY m.city ASC
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_cities): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 's', $vendor);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $cities = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $cities[] = $row['city'];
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
    //  Langkah 1 : Ambil dari master_ld_b2s yang kolom survey_status-nya
    //              '03. Partial Survey' atau '04. On Schedule'
    //  Langkah 2 : Exclude boundary yang di ld_summary_b2s sudah ada
    //              record dengan survey_status = '02. Done Survey'
    //  Langkah 3 : Jika boundary dari master = '04. On Schedule' tapi di
    //              ld_summary_b2s sudah ada record '03. Partial Survey',
    //              maka tampilkan sebagai '03. Partial Survey'
    //  Urutan    : Partial Survey lebih dulu, lalu On Schedule
    // ────────────────────────────────────────────────────────────────
    case 'get_boundaries':
        $city = trim($_GET['city'] ?? '');

        if ($vendor === '' || $city === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor or city).']);
            exit;
        }

        // ── LOGIKA BADGE ────────────────────────────────────────────
        // 1. Cek ld_summary_b2s dulu → pakai survey_status dari sana
        // 2. Jika tidak ada di ld_summary → pakai survey_status dari master_ld_b2s
        // 3. Hierarki sort: Permit Issue > Partial > NY Schedule > On Schedule
        $stmt = mysqli_prepare($conn_mysql, "
            SELECT
                m.fdt_name,
                m.survey_status                                AS master_status,
                -- Cek apakah ada record di ld_summary (bukan Done)
                (
                    SELECT ls.survey_status
                    FROM   ld_summary_b2s ls
                    WHERE  ls.vendor        = m.vendor
                      AND  ls.city          = m.city
                      AND  ls.boundary_name = m.fdt_name
                      AND  ls.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                    ORDER  BY COALESCE(ls.survey_time, ls.partial_date, ls.permit_date) DESC
                    LIMIT  1
                ) AS summary_status,
                -- Permit terbaru dari ld_summary
                (
                    SELECT ls.permit
                    FROM   ld_summary_b2s ls
                    WHERE  ls.vendor        = m.vendor
                      AND  ls.city          = m.city
                      AND  ls.boundary_name = m.fdt_name
                      AND  ls.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                    ORDER  BY COALESCE(ls.survey_time, ls.partial_date, ls.permit_date) DESC
                    LIMIT  1
                ) AS last_permit,
                -- Effective: ld_summary jika ada, fallback ke master
                COALESCE(
                    (SELECT ls2.survey_status
                     FROM   ld_summary_b2s ls2
                     WHERE  ls2.vendor        = m.vendor
                       AND  ls2.city          = m.city
                       AND  ls2.boundary_name = m.fdt_name
                       AND  ls2.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                     ORDER  BY COALESCE(ls2.survey_time, ls2.partial_date, ls2.permit_date) DESC
                     LIMIT  1),
                    m.survey_status
                ) AS effective_status
            FROM master_ld_b2s m
            WHERE  m.vendor       = ?
              AND  m.city         = ?
              AND  m.fdt_name     IS NOT NULL
              AND  m.fdt_name     <> ''
              AND  (
                    -- Inklusi: master aktif ATAU ada progres aktif di
                    -- ld_summary_b2s (boundary + permit_id sama).
                    -- Jika boundary ditemukan di summary → status summary
                    -- yang dipakai (effective_status di bawah); jika tidak
                    -- ada → fallback ke status master.
                    m.survey_status IN ('03. Partial Survey', '04. On Schedule', '05. NY Schedule')
                    OR EXISTS (
                        SELECT 1 FROM ld_summary_b2s sx
                        WHERE sx.vendor        = m.vendor
                          AND sx.city          = m.city
                          AND sx.boundary_name = m.fdt_name
                          AND sx.permit_id     = m.permit_id
                          AND sx.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                    )
                  )
              AND  NOT EXISTS (
                  SELECT 1 FROM ld_summary_b2s s
                  WHERE s.vendor        = m.vendor
                    AND s.city          = m.city
                    AND s.permit_id     = m.permit_id
                    AND s.boundary_name = m.fdt_name
                    AND s.survey_status = '02. Done Survey'
              )
            ORDER BY
                CASE COALESCE(
                    (SELECT ls3.survey_status
                     FROM   ld_summary_b2s ls3
                     WHERE  ls3.vendor        = m.vendor
                       AND  ls3.city          = m.city
                       AND  ls3.boundary_name = m.fdt_name
                       AND  ls3.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                     ORDER  BY COALESCE(ls3.survey_time, ls3.partial_date, ls3.permit_date) DESC
                     LIMIT  1),
                    m.survey_status
                )
                    WHEN '07. Permit Issue' THEN 0
                    WHEN '03. Partial Survey' THEN 1
                    WHEN '05. NY Schedule' THEN 2
                    WHEN '04. On Schedule' THEN 3
                    ELSE 4
                END ASC,
                m.fdt_name ASC
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_boundaries): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 'ss', $vendor, $city);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $boundaries = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $effectiveStatus = $row['effective_status'];
            $isPartial       = ($effectiveStatus === '03. Partial Survey');

            $boundaries[] = [
                'name'          => $row['fdt_name'],
                'survey_status' => $effectiveStatus,
                'is_partial'    => $isPartial,
                'permit'        => $row['last_permit'],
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
    //  Mengambil survey_id dan permit dari ld_summary_b2s untuk
    //  boundary partial yang sudah pernah disurvey sebelumnya.
    //  Digunakan frontend untuk menentukan flow:
    //   - Jika permit = 'Not Clear' → tanya "permit sudah clear?"
    //   - Jika permit selain itu    → langsung tanya "area sudah selesai?"
    // ────────────────────────────────────────────────────────────────
    case 'get_boundary_meta':
        // Support both POST JSON body (preferred) and legacy GET params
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

        // Cari record terbaru dari ld_summary_b2s untuk boundary ini
        // — berlaku untuk Partial Survey, On Schedule, DAN Permit Issue
        //   (semuanya bisa punya permit Not Clear / masih berjalan)
        $stmt = mysqli_prepare($conn_mysql, "
            SELECT survey_id, permit
            FROM   ld_summary_b2s
            WHERE  vendor        = ?
              AND  city          = ?
              AND  boundary_name = ?
              AND  survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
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
            // Boundary dari master, tapi belum ada record di ld_summary_b2s
            echo json_encode([
                'success'   => true,
                'found'     => false,
                'survey_id' => null,
                'permit'    => null,
            ]);
        }
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET PERMITS
    //  Returns distinct permit_id dari master_ld_b2s
    //  untuk kombinasi vendor + city + boundary (fdt_name)
    //
    //  Permit ID hanya ditampilkan jika salah satu kondisi berikut benar
    //  (union / OR) — sama seperti get_permit_ids di survey_rbl:
    //    a. survey_status di master_ld_b2s (row permit_id itu sendiri)
    //       termasuk salah satu dari: 03. Partial Survey, 04. On Schedule,
    //       05. NY Schedule; ATAU
    //    b. ada row di ld_summary_b2s dengan permit_id yang sama dan
    //       survey_status termasuk salah satu dari 3 status di atas.
    //
    //  Ditampilkan di atas field FDT ID:
    //   - Jika hanya 1 permit_id → auto_fill = true (frontend isi otomatis)
    //   - Jika lebih dari 1      → user wajib pilih dulu sebelum FDT ID
    // ────────────────────────────────────────────────────────────────
    case 'get_permits':
        // Support both POST JSON body (preferred) and legacy GET params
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

        $eligibleStatuses = "'03. Partial Survey', '04. On Schedule', '05. NY Schedule'";

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT m.permit_id
            FROM   master_ld_b2s m
            WHERE  m.vendor    = ?
              AND  m.city      = ?
              AND  m.fdt_name  = ?
              AND  m.permit_id IS NOT NULL
              AND  m.permit_id <> ''
              AND (
                    m.survey_status IN ($eligibleStatuses)
                    OR EXISTS (
                        SELECT 1 FROM ld_summary_b2s s
                        WHERE s.permit_id     = m.permit_id
                          AND s.survey_status IN ($eligibleStatuses)
                    )
                  )
            ORDER BY m.permit_id ASC
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_permits): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 'sss', $vendor, $city, $boundary);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $permits = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $permits[] = $row['permit_id'];
        }
        mysqli_stmt_close($stmt);

        echo json_encode([
            'success'   => true,
            'permits'   => $permits,
            'count'     => count($permits),
            'auto_fill' => count($permits) === 1,
        ]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET FDTS
    //  Returns distinct fdt_id dari master_ld_b2s
    //  untuk kombinasi vendor + city + boundary
    // ────────────────────────────────────────────────────────────────
    case 'get_fdts':
        // Support both POST JSON body (preferred) and legacy GET params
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
            SELECT DISTINCT fdt_id
            FROM   master_ld_b2s
            WHERE  vendor   = ?
              AND  city     = ?
              AND  fdt_name = ?
              AND  fdt_id   IS NOT NULL
              AND  fdt_id   <> ''
            ORDER BY fdt_id ASC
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
            $fdts[] = $row['fdt_id'];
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