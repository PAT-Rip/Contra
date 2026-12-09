<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: get_data (RBL)
//  Menangani semua request pengambilan data untuk Survey RBL:
//  ping, get_surveyors, get_cities, get_boundaries, get_fdts,
//  get_boundary_meta
//
//  Perbedaan utama dari B2S:
//  - Master table  : master_ld_rbl
//  - Summary table : ld_summary_rbl  (untuk semua project_type)
//  - Survey table  : ld_survey_rbl   (untuk semua project_type)
//  - get_boundaries juga mengembalikan flag 'has_duplicate' dan
//    daftar project_type jika boundary muncul lebih dari 1 kali
//    (Inner = Rebuild LongDrop, Outer = NRO LD Rebuild to B2S)
//  - Semua done-check selalu cek ld_summary_rbl, karena Outer
//    sekarang juga disimpan di tabel yang sama dengan Inner.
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
    //  Sama seperti B2S tapi menggunakan master_ld_rbl dan
    //  ld_summary_rbl. Semua project_type (Inner & Outer) kini
    //  disimpan di ld_summary_rbl, sehingga cukup cek satu tabel.
    // ────────────────────────────────────────────────────────────────
    case 'get_cities':
        if ($vendor === '') {
            echo json_encode(['success' => false, 'message' => 'Vendor not set in session.']);
            exit;
        }

        // City dianggap "masih aktif" jika ada minimal 1 boundary di
        // master_ld_rbl yang:
        //  (a) survey_status master = 03/04/05, ATAU
        //      ada record aktif (03/04/07) di ld_summary_rbl dengan
        //      boundary + permit_id + project_type yang sama, DAN
        //  (b) belum Done di ld_summary_rbl
        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT m.city
            FROM   master_ld_rbl m
            WHERE  m.vendor       = ?
              AND  m.city         IS NOT NULL
              AND  m.city         <> ''
              AND  m.cluster_name     IS NOT NULL
              AND  m.cluster_name     <> ''
              AND  (
                    m.survey_status IN ('03. Partial Survey', '04. On Schedule', '05. NY Schedule')
                    OR EXISTS (
                        SELECT 1
                        FROM   ld_summary_rbl sx
                        WHERE  sx.vendor        = m.vendor
                          AND  sx.city          = m.city
                          AND  sx.boundary_name = m.cluster_name
                          AND  sx.permit_id     = m.permit_id
                          AND  sx.project_type  = m.project_type
                          AND  sx.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                    )
                  )
              AND  NOT EXISTS (
                  SELECT 1
                  FROM   ld_summary_rbl s
                  WHERE  s.vendor        = m.vendor
                    AND  s.city          = m.city
                    AND  s.boundary_name = m.cluster_name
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
    //  Sama dengan B2S PLUS:
    //  - Jika satu cluster_name muncul lebih dari 1 kali di master_ld_rbl
    //    (berbeda project_type), maka tandai has_duplicate = true
    //    dan kembalikan project_types = ['Rebuild LongDrop', 'NRO LD Rebuild to B2S']
    //  - Inner = project_type 'Rebuild LongDrop'
    //  - Outer = project_type 'NRO LD Rebuild to B2S'
    //
    //  Done-check: SEMUA project_type cek ke ld_summary_rbl
    //  (karena Outer sekarang juga disimpan di ld_summary_rbl).
    //  Done-check dibedakan lewat kolom project_type di ld_summary_rbl.
    //  Boundary hanya disembunyikan jika SEMUA project_type-nya sudah Done.
    // ────────────────────────────────────────────────────────────────
    case 'get_boundaries':
        $city = trim($_GET['city'] ?? '');

        if ($vendor === '' || $city === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor or city).']);
            exit;
        }

        // ── LOGIKA BADGE ────────────────────────────────────────────
        // 1. Cek ld_summary_rbl dulu → pakai survey_status dari sana
        // 2. Jika tidak ada di ld_summary → pakai survey_status dari master_ld_rbl
        // 3. Hierarki sort: Permit Issue > Partial > NY Schedule > On Schedule
        $stmt = mysqli_prepare($conn_mysql, "
            SELECT
                m.cluster_name,
                m.project_type,
                m.survey_status                                AS master_status,
                -- Cek apakah ada record di ld_summary (bukan Done)
                (
                    SELECT ls.survey_status
                    FROM   ld_summary_rbl ls
                    WHERE  ls.vendor        = m.vendor
                      AND  ls.city          = m.city
                      AND  ls.boundary_name = m.cluster_name
                      AND  ls.project_type  = m.project_type
                      AND  ls.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                    ORDER  BY COALESCE(ls.survey_time, ls.partial_date, ls.permit_date) DESC
                    LIMIT  1
                ) AS summary_status,
                -- Permit terbaru dari ld_summary
                (
                    SELECT ls.permit
                    FROM   ld_summary_rbl ls
                    WHERE  ls.vendor        = m.vendor
                      AND  ls.city          = m.city
                      AND  ls.boundary_name = m.cluster_name
                      AND  ls.project_type  = m.project_type
                      AND  ls.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                    ORDER  BY COALESCE(ls.survey_time, ls.partial_date, ls.permit_date) DESC
                    LIMIT  1
                ) AS last_permit,
                -- Effective: ld_summary jika ada, fallback ke master
                COALESCE(
                    (SELECT ls2.survey_status
                     FROM   ld_summary_rbl ls2
                     WHERE  ls2.vendor        = m.vendor
                       AND  ls2.city          = m.city
                       AND  ls2.boundary_name = m.cluster_name
                       AND  ls2.project_type  = m.project_type
                       AND  ls2.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                     ORDER  BY COALESCE(ls2.survey_time, ls2.partial_date, ls2.permit_date) DESC
                     LIMIT  1),
                    m.survey_status
                ) AS effective_status
            FROM master_ld_rbl m
            WHERE  m.vendor       = ?
              AND  m.city         = ?
              AND  m.cluster_name IS NOT NULL
              AND  m.cluster_name <> ''
              AND  (
                    -- Inklusi: master aktif ATAU ada progres aktif di
                    -- ld_summary_rbl (boundary + permit_id + project_type sama).
                    -- Jika boundary ditemukan di summary → status summary
                    -- yang dipakai (effective_status); jika tidak ada →
                    -- fallback ke status master.
                    m.survey_status IN ('03. Partial Survey', '04. On Schedule', '05. NY Schedule')
                    OR EXISTS (
                        SELECT 1 FROM ld_summary_rbl sx
                        WHERE sx.vendor        = m.vendor
                          AND sx.city          = m.city
                          AND sx.boundary_name = m.cluster_name
                          AND sx.permit_id     = m.permit_id
                          AND sx.project_type  = m.project_type
                          AND sx.survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                    )
                  )
              AND  NOT EXISTS (
                  SELECT 1 FROM ld_summary_rbl s
                  WHERE s.vendor        = m.vendor
                    AND s.city          = m.city
                    AND s.permit_id     = m.permit_id
                    AND s.boundary_name = m.cluster_name
                    AND s.project_type  = m.project_type
                    AND s.survey_status = '02. Done Survey'
              )
            ORDER BY
                CASE COALESCE(
                    (SELECT ls3.survey_status
                     FROM   ld_summary_rbl ls3
                     WHERE  ls3.vendor        = m.vendor
                       AND  ls3.city          = m.city
                       AND  ls3.boundary_name = m.cluster_name
                       AND  ls3.project_type  = m.project_type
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
                m.cluster_name ASC
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_boundaries): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, 'ss', $vendor, $city);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        // Kumpulkan per cluster_name → kumpulkan semua row-nya dulu
        // rawMap: cluster_name → array of rows { project_type, effective_status, last_permit }
        $rawMap = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $name = $row['cluster_name'];
            if (!isset($rawMap[$name])) {
                $rawMap[$name] = [];
            }
            $rawMap[$name][] = [
                'project_type'    => $row['project_type'],
                'effective_status'=> $row['effective_status'],
                'last_permit'     => $row['last_permit'] ?? null,
            ];
        }
        mysqli_stmt_close($stmt);

        $boundaries = [];
        foreach ($rawMap as $name => $rows) {
            $hasDuplicate = count($rows) > 1;

            if (!$hasDuplicate) {
                // Satu project_type — entry tunggal, tidak perlu label Inner/Outer
                $boundaries[] = [
                    'name'          => $name,
                    'survey_status' => $rows[0]['effective_status'],
                    'has_duplicate' => false,
                    'project_types' => [$rows[0]['project_type']],
                    'permit'        => $rows[0]['last_permit'],
                    'split_entry'   => false,   // bukan entri hasil split
                    'label_type'    => null,    // 'inner' | 'outer' | null
                    'permit_issue'  => ($rows[0]['effective_status'] === '07. Permit Issue'), // flag badge
                ];
            } else {
                // Dua project_type — cek apakah survey_status-nya berbeda
                $statuses = array_unique(array_column($rows, 'effective_status'));
                $statusDiffers = count($statuses) > 1;

                if ($statusDiffers) {
                    // Survey status berbeda → pisah jadi 2 entri terpisah
                    // Masing-masing sudah membawa label Inner / Outer
                    foreach ($rows as $r) {
                        $ptLower = (stripos($r['project_type'], 'NRO') !== false) ? 'outer' : 'inner';
                        $boundaries[] = [
                            'name'          => $name,
                            'survey_status' => $r['effective_status'],
                            'has_duplicate' => false,   // sudah terpisah → tidak perlu modal pilih
                            'project_types' => [$r['project_type']],
                            'permit'        => $r['last_permit'],
                            'split_entry'   => true,    // tandai bahwa ini hasil split
                            'label_type'    => $ptLower, // 'inner' atau 'outer'
                            'permit_issue'  => ($r['effective_status'] === '07. Permit Issue'), // flag badge
                        ];
                    }
                } else {
                    // Survey status SAMA → tetap gabung 1 entri (user harus pilih manual)
                    // Ambil permit dari row pertama yang punya nilai
                    $permit = null;
                    foreach ($rows as $r) {
                        if ($r['last_permit'] !== null) { $permit = $r['last_permit']; break; }
                    }
                    $boundaries[] = [
                        'name'          => $name,
                        'survey_status' => $rows[0]['effective_status'],
                        'has_duplicate' => true,
                        'project_types' => array_column($rows, 'project_type'),
                        'permit'        => $permit,
                        'split_entry'   => false,
                        'label_type'    => null,
                        'permit_issue'  => ($rows[0]['effective_status'] === '07. Permit Issue'), // flag badge
                    ];
                }
            }
        }

        echo json_encode([
            'success'    => true,
            'boundaries' => $boundaries,
            'count'      => count($boundaries),
        ]);
        break;


    // ────────────────────────────────────────────────────────────────
    //  GET BOUNDARY META
    //  Seperti B2S, tapi semua project_type sekarang ada di satu tabel:
    //  ld_summary_rbl. Filter berdasarkan kolom project_type:
    //    inner → 'Rebuild LongDrop'
    //    outer → 'NRO LD Rebuild to B2S'
    //  Jika project_type kosong → cek tanpa filter project_type.
    // ────────────────────────────────────────────────────────────────
    case 'get_boundary_meta':
        // Support both POST JSON body (preferred) and legacy GET params
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input        = json_decode(file_get_contents('php://input'), true) ?? [];
            $city         = trim($input['city']         ?? '');
            $boundary     = trim($input['boundary']     ?? '');
            $project_type = trim($input['project_type'] ?? '');
        } else {
            $city         = trim($_GET['city']         ?? '');
            $boundary     = trim($_GET['boundary']     ?? '');
            $project_type = trim($_GET['project_type'] ?? '');
        }

        if ($vendor === '' || $city === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, city, or boundary).']);
            exit;
        }

        // Tentukan nilai project_type untuk filter kolom di ld_summary_rbl
        $ptLower = strtolower($project_type);
        if ($ptLower === 'outer') {
            $ptDbValue = 'NRO LD Rebuild to B2S';
        } elseif ($ptLower === 'inner') {
            $ptDbValue = 'Rebuild LongDrop';
        } else {
            $ptDbValue = ''; // tidak ada filter project_type
        }

        if ($ptDbValue !== '') {
            $stmt = mysqli_prepare($conn_mysql, "
                SELECT survey_id, permit, survey_status
                FROM   ld_summary_rbl
                WHERE  vendor        = ?
                  AND  city          = ?
                  AND  boundary_name = ?
                  AND  project_type  = ?
                  AND  survey_status IN ('03. Partial Survey', '04. On Schedule', '07. Permit Issue')
                ORDER BY survey_time DESC
                LIMIT 1
            ");
            if (!$stmt) {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_boundary_meta): ' . mysqli_error($conn_mysql)]);
                exit;
            }
            mysqli_stmt_bind_param($stmt, 'ssss', $vendor, $city, $boundary, $ptDbValue);
        } else {
            $stmt = mysqli_prepare($conn_mysql, "
                SELECT survey_id, permit, survey_status
                FROM   ld_summary_rbl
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
        }

        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $meta   = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($meta) {
            echo json_encode([
                'success'       => true,
                'found'         => true,
                'survey_id'     => $meta['survey_id'],
                'permit'        => $meta['permit'],
                'survey_status' => $meta['survey_status'],
                'permit_issue'  => ($meta['survey_status'] === '07. Permit Issue'), // flag badge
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
    //  Returns distinct fdt_id dari master_ld_rbl
    //  untuk kombinasi vendor + city + boundary
    //  Jika ada project_type (Inner/Outer), filter juga per project_type
    // ────────────────────────────────────────────────────────────────
    case 'get_fdts':
        // Support both POST JSON body (preferred) and legacy GET params
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input        = json_decode(file_get_contents('php://input'), true) ?? [];
            $city         = trim($input['city']         ?? '');
            $boundary     = trim($input['boundary']     ?? '');
            $project_type = trim($input['project_type'] ?? '');
        } else {
            $city         = trim($_GET['city']         ?? '');
            $boundary     = trim($_GET['boundary']     ?? '');
            $project_type = trim($_GET['project_type'] ?? '');
        }

        if ($vendor === '' || $city === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, city, or boundary).']);
            exit;
        }

        // Tentukan filter project_type
        $ptFilter = '';
        $ptValue  = '';
        if (strtolower($project_type) === 'inner') {
            $ptFilter = " AND project_type = 'Rebuild LongDrop'";
        } elseif (strtolower($project_type) === 'outer') {
            $ptFilter = " AND project_type = 'NRO LD Rebuild to B2S'";
        }

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT fdt_id
            FROM   master_ld_rbl
            WHERE  vendor   = ?
              AND  city     = ?
              AND  cluster_name = ?
              AND  fdt_id   IS NOT NULL
              AND  fdt_id   <> ''
              $ptFilter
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


    // ────────────────────────────────────────────────────────────────
    //  GET PERMIT IDS
    //  Returns distinct permit_id dari master_ld_rbl untuk kombinasi
    //  vendor + city + boundary + fdt_id (1 fdt_id bisa punya >1 permit_id).
    //  Jika ada project_type (Inner/Outer), filter juga per project_type.
    //
    //  Permit ID hanya ditampilkan jika salah satu kondisi berikut benar
    //  (union / OR):
    //    a. survey_status di master_ld_rbl (row permit_id itu sendiri)
    //       termasuk salah satu dari: 03. Partial Survey, 04. On Schedule,
    //       05. NY Schedule; ATAU
    //    b. ada row di ld_summary_rbl dengan permit_id yang sama dan
    //       survey_status termasuk salah satu dari 3 status di atas.
    // ────────────────────────────────────────────────────────────────
    case 'get_permit_ids':
        // Support both POST JSON body (preferred) dan legacy GET params
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $input        = json_decode(file_get_contents('php://input'), true) ?? [];
            $city         = trim($input['city']         ?? '');
            $boundary     = trim($input['boundary']     ?? '');
            $fdt_id       = trim($input['fdt_id']       ?? '');
            $project_type = trim($input['project_type'] ?? '');
        } else {
            $city         = trim($_GET['city']         ?? '');
            $boundary     = trim($_GET['boundary']     ?? '');
            $fdt_id       = trim($_GET['fdt_id']       ?? '');
            $project_type = trim($_GET['project_type'] ?? '');
        }

        if ($vendor === '' || $city === '' || $boundary === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required parameters (vendor, city, or boundary).']);
            exit;
        }

        // Tentukan filter project_type
        $ptFilter = '';
        if (strtolower($project_type) === 'outer') {
            $ptFilter = " AND m.project_type = 'NRO LD Rebuild to B2S'";
        }

        // fdt_id OPSIONAL — daftar permit diambil dari boundary_name yang dipilih.
        // Kalau fdt_id ikut dikirim, list hanya dipersempit ke FDT tersebut.
        $fdtFilter   = '';
        $bindTypes   = 'sss';
        $bindParams  = [$vendor, $city, $boundary];
        if ($fdt_id !== '') {
            $fdtFilter    = " AND m.fdt_id = ?";
            $bindTypes   .= 's';
            $bindParams[] = $fdt_id;
        }

        $eligibleStatuses = "'03. Partial Survey', '04. On Schedule', '05. NY Schedule'";

        $stmt = mysqli_prepare($conn_mysql, "
            SELECT DISTINCT m.permit_id
            FROM   master_ld_rbl m
            WHERE  m.vendor   = ?
              AND  m.city     = ?
              AND  m.cluster_name = ?
              $fdtFilter
              AND  m.permit_id IS NOT NULL
              AND  m.permit_id <> ''
              $ptFilter
              AND (
                    m.survey_status IN ($eligibleStatuses)
                    OR EXISTS (
                        SELECT 1 FROM ld_summary_rbl s
                        WHERE  s.permit_id     = m.permit_id
                          AND  s.survey_status IN ($eligibleStatuses)
                    )
                  )
            ORDER BY m.permit_id ASC
        ");

        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Query prepare failed (get_permit_ids): ' . mysqli_error($conn_mysql)]);
            exit;
        }

        mysqli_stmt_bind_param($stmt, $bindTypes, ...$bindParams);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $permit_ids = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $permit_ids[] = $row['permit_id'];
        }
        mysqli_stmt_close($stmt);

        echo json_encode([
            'success'        => true,
            'permit_ids'     => $permit_ids,
            'count'          => count($permit_ids),
            'auto_fill'      => count($permit_ids) === 1,
            'require_choice' => count($permit_ids) > 1,
        ]);
        break;
}