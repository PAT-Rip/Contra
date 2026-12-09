<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: submit (RBL)
//  File: API/survey_rbl/submit_rbl.php
//
//  Flow identik dengan submit.php (B2S), perbedaan:
//  1. Tabel tujuan SELALU ld_summary_rbl + ld_survey_rbl, baik untuk
//     Inner maupun Outer. project_type disimpan sebagai nilai di kolom
//     project_type:
//         inner (Rebuild LongDrop)      → project_type = 'Rebuild LongDrop'
//         outer (NRO LD Rebuild to B2S) → project_type = 'NRO LD Rebuild to B2S'
//  2. Master table selalu master_ld_rbl
//  3. survey_id prefix: 'RBL-XXXXX'
//  4. generateSurveyIdRbl cek tabel ld_summary_rbl.
//
//  Dipanggil dari survey_rbl.php setelah auth & DB sudah siap.
//  Variabel tersedia dari pemanggil: $conn_mysql, $vendor
// ──────────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON body. Raw: ' . substr($raw, 0, 100)]);
    exit;
}

// ── Identitas dari session ────────────────────────────────
$user_id  = (int)($_SESSION['user_id']  ?? 0);
$username = trim((string)($_SESSION['username'] ?? ''));

// ── Tentukan tabel target & nilai project_type untuk DB ──
//
//  Semua submit (inner maupun outer) selalu masuk ke:
//    ld_summary_rbl + ld_survey_rbl
//  Perbedaannya hanya pada nilai kolom project_type yang disimpan:
//    inner → 'Rebuild LongDrop'
//    outer → 'NRO LD Rebuild to B2S'
//
$project_type_raw = strtolower(trim($body['project_type'] ?? 'inner'));
$is_outer         = ($project_type_raw === 'outer');
$project_type_db  = $is_outer ? 'NRO LD Rebuild to B2S' : 'Rebuild LongDrop';

$tblSummary = 'ld_summary_rbl';
$tblSurvey  = 'ld_survey_rbl';

// ══════════════════════════════════════════════════════════════
//  RAIN MODE: submit_type = 'rainy'
//  Simpan evidence foto + location ke tabel summary yang sesuai
//  dengan survey_status dipertahankan / insert baru = '04. On Schedule'
//  weather_forecast diambil dari Open-Meteo berdasarkan koordinat
// ══════════════════════════════════════════════════════════════
$submit_type = trim($body['submit_type'] ?? '');

if ($submit_type === 'rainy') {

    $city     = trim($body['city']     ?? '');
    $boundary = trim($body['boundary'] ?? '');
    $fdt_id   = trim($body['fdt_id']   ?? '');
    // FDT ID OPSIONAL: jika kosong → simpan NULL di DB.
    // $fdt_key = versi string ('' bila NULL) untuk perbandingan query.
    $fdt_id   = ($fdt_id === '') ? null : $fdt_id;
    $fdt_key  = $fdt_id ?? '';
    $permit_id = trim($body['permit_id'] ?? ''); // dipilih user dari field Permit ID (di atas FDT ID)
    $surveyor = trim($body['surveyor'] ?? '');
    $latitude = floatval($body['latitude']  ?? 0);
    $longitude= floatval($body['longitude'] ?? 0);
    $accuracy = floatval($body['accuracy']  ?? 0);
    $location = $latitude . ', ' . $longitude . ' (±' . round($accuracy) . 'm)';
    $img_evidence_list = is_array($body['img_evidence'] ?? null) ? $body['img_evidence'] : [];
    $survey_time = date('Y-m-d H:i:s');

    // ── Validasi ──────────────────────────────────────────────
    $errors = [];
    if ($city     === '') $errors[] = 'City is required.';
    if ($boundary === '') $errors[] = 'Boundary name is required.';
    if ($permit_id === '') $errors[] = 'Permit ID is required.';
    if ($surveyor === '') $errors[] = 'Surveyor is required.';
    if ($latitude === 0.0 && $longitude === 0.0) $errors[] = 'Location is required.';
    if (empty($img_evidence_list)) $errors[] = 'Evidence photo is required.';
    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        exit;
    }

    // ── Ambil cuaca dari Open-Meteo API ───────────────────────
    $weather_forecast = 'Unknown';
    try {
        $weatherUrl = "https://api.open-meteo.com/v1/forecast"
            . "?latitude="  . $latitude
            . "&longitude=" . $longitude
            . "&current=weathercode,rain,snowfall"
            . "&timezone=auto";
        $ctx        = stream_context_create(['http' => ['timeout' => 8]]);
        $weatherRaw = @file_get_contents($weatherUrl, false, $ctx);
        if ($weatherRaw !== false) {
            $weatherData = json_decode($weatherRaw, true);
            $wcode    = (int)($weatherData['current']['weathercode']  ?? -1);
            $rain     = (float)($weatherData['current']['rain']       ?? 0);
            $snowfall = (float)($weatherData['current']['snowfall']   ?? 0);

            if (in_array($wcode, [95, 96, 99])) {
                $weather_forecast = 'Thunderstorm';
            } elseif (in_array($wcode, [85, 86])) {
                $weather_forecast = 'Snow Showers';
            } elseif (in_array($wcode, [71, 73, 75, 77]) || $snowfall > 0) {
                $weather_forecast = 'Snow';
            } elseif (in_array($wcode, [80, 81, 82])) {
                $weather_forecast = 'Heavy Rain';
            } elseif (in_array($wcode, [66, 67])) {
                $weather_forecast = 'Freezing Rain';
            } elseif (in_array($wcode, [61, 63, 65]) || $rain > 0) {
                $weather_forecast = 'Rainy';
            } elseif (in_array($wcode, [51, 53, 55])) {
                $weather_forecast = 'Drizzle';
            } elseif (in_array($wcode, [45, 48])) {
                $weather_forecast = 'Foggy';
            } elseif (in_array($wcode, [2, 3])) {
                $weather_forecast = 'Cloudy';
            } elseif ($wcode === 1) {
                $weather_forecast = 'Partly Cloudy';
            } elseif ($wcode === 0) {
                $weather_forecast = 'Clear';
            } else {
                $weather_forecast = 'Unknown';
            }
        }
    } catch (Exception $we) {
        $weather_forecast = 'Unknown';
    }

    // ── Siapkan folder evidence ───────────────────────────────
    $dataRoot = realpath(__DIR__ . '/../../data');
    if (!$dataRoot) {
        mkdir(__DIR__ . '/../../data', 0755, true);
        $dataRoot = realpath(__DIR__ . '/../../data');
    }
    $dirEvidence = $dataRoot . '/RBL/image_evidence';
    if (!is_dir($dirEvidence)) mkdir($dirEvidence, 0755, true);

    $savedEvidencePaths = [];
    $slug = function($s) { return preg_replace('/[^a-zA-Z0-9_\-]/', '_', $s); };
    $boundarySlug = $slug($boundary);
    $fdtSlug      = $slug($fdt_id ?? 'NOFDT');

    $evidencePaths = [];
    foreach ($img_evidence_list as $idx => $b64) {
        if (!$b64) continue;
        if (preg_match('/^data:image\/(\w+);base64,/', $b64, $m)) {
            $ext      = strtolower($m[1]);
            $ext      = ($ext === 'jpeg') ? 'jpg' : $ext;
            $b64clean = preg_replace('/^data:image\/\w+;base64,/', '', $b64);
        } else {
            $ext = 'jpg'; $b64clean = $b64;
        }
        $binary = base64_decode($b64clean, true);
        if ($binary === false) continue;
        $ts       = date('YmdHis');
        $baseName = 'evidence_rbl_' . $boundarySlug . '_' . $fdtSlug . '_' . ($idx + 1) . '_' . $ts . '.' . $ext;
        $fullPath = $dirEvidence . '/' . $baseName;
        if (file_put_contents($fullPath, $binary) !== false) {
            $evidencePaths[]      = 'data/RBL/image_evidence/' . $baseName;
            $savedEvidencePaths[] = $fullPath;
        }
    }
    $imageEvidenceDb = implode('|', $evidencePaths);

    // ── Generate survey_id ────────────────────────────────────
    // Cek ld_summary_rbl — semua submit RBL masuk ke tabel ini.
    function generateSurveyIdRainRbl($conn) {
        $result = mysqli_query($conn, "
            SELECT survey_id FROM ld_summary_rbl
            WHERE  survey_id LIKE 'RBL-%'
            ORDER  BY CAST(SUBSTRING(survey_id, 5) AS UNSIGNED) DESC
            LIMIT  1
        ");
        $lastNum = 0;
        if ($result && $row = mysqli_fetch_assoc($result)) {
            $lastNum = (int) preg_replace('/\D/', '', $row['survey_id']);
        }
        return 'RBL-' . str_pad($lastNum + 1, 5, '0', STR_PAD_LEFT);
    }
    $survey_id = generateSurveyIdRainRbl($conn_mysql);

    // ── Permit ID sudah diambil dari payload frontend (lihat parsing di atas) ─
    // Field Permit ID di form (di atas FDT ID) sudah difilter & divalidasi di
    // sisi frontend (action=get_permit_ids), sehingga tidak perlu lookup ulang
    // ke master_ld_rbl di sini.

    // ── Cek apakah sudah ada record di tabel summary ─────────
    $existing_rain_id     = null;
    $existing_rain_status = null;
    $stmtChk = mysqli_prepare($conn_mysql, "
        SELECT survey_id, survey_status
        FROM   `$tblSummary`
        WHERE  vendor        = ?
          AND  city          = ?
          AND  boundary_name = ?
          AND  COALESCE(fdt_id, '') = ?
          AND  survey_status <> '02. Done Survey'
        ORDER BY survey_time DESC
        LIMIT 1
    ");
    if ($stmtChk) {
        mysqli_stmt_bind_param($stmtChk, 'ssss', $vendor, $city, $boundary, $fdt_key);
        mysqli_stmt_execute($stmtChk);
        $resChk = mysqli_stmt_get_result($stmtChk);
        if ($rowChk = mysqli_fetch_assoc($resChk)) {
            $existing_rain_id     = $rowChk['survey_id'];
            $existing_rain_status = $rowChk['survey_status'];
        }
        mysqli_stmt_close($stmtChk);
    }

    $weather_val = 'Rainy';

    mysqli_begin_transaction($conn_mysql);
    try {
        if ($existing_rain_id !== null) {
            // ── UPDATE: record sudah ada → update evidence & weather, pertahankan status
            // survey_time TIDAK di-update — hanya diisi sekali saat insert pertama.
            $stmtUpd = mysqli_prepare($conn_mysql, "
                UPDATE `$tblSummary`
                   SET image_evidence   = ?,
                       weather_forecast = ?,
                       weather          = ?,
                       location         = ?
                 WHERE survey_id = ?
            ");
            if (!$stmtUpd) throw new Exception('Prepare UPDATE ' . $tblSummary . ' (rain) failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param(
                $stmtUpd,
                'sssss',
                $imageEvidenceDb, $weather_forecast, $weather_val,
                $location,
                $existing_rain_id
            );
            if (!mysqli_stmt_execute($stmtUpd)) throw new Exception('UPDATE ' . $tblSummary . ' (rain) failed: ' . mysqli_stmt_error($stmtUpd));
            mysqli_stmt_close($stmtUpd);
            $result_survey_id = $existing_rain_id;

        } else {
            // ── INSERT baru: ambil survey_status dari master_ld_rbl
            $survey_status = '04. On Schedule'; // default
            $stmtMs = mysqli_prepare($conn_mysql, "
                SELECT survey_status FROM master_ld_rbl
                WHERE vendor=? AND city=? AND cluster_name=? AND COALESCE(fdt_id,'')=? LIMIT 1
            ");
            if ($stmtMs) {
                mysqli_stmt_bind_param($stmtMs, 'ssss', $vendor, $city, $boundary, $fdt_key);
                mysqli_stmt_execute($stmtMs);
                $resMs = mysqli_stmt_get_result($stmtMs);
                if ($rowMs = mysqli_fetch_assoc($resMs)) $survey_status = $rowMs['survey_status'];
                mysqli_stmt_close($stmtMs);
            }

            $total_fat   = 0;
            $hp_estimate = 0;

            $stmt = mysqli_prepare($conn_mysql, "
                INSERT INTO `$tblSummary`
                    (survey_id, boundary_name, fdt_id, vendor, city, surveyor_name,
                     weather, total_fat, hp_estimate,
                     location, survey_time,
                     survey_status, permit_id,
                     image_evidence, weather_forecast,
                     project_type)
                VALUES (?,?,?,?,?,?, ?,?,?, ?,?, ?,?, ?,?,?)
            ");
            if (!$stmt) throw new Exception('Prepare INSERT ' . $tblSummary . ' (rain) failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param(
                $stmt,
                'sssssssiisssssss',
                $survey_id,
                $boundary, $fdt_id, $vendor, $city, $surveyor,
                $weather_val, $total_fat, $hp_estimate,
                $location, $survey_time,
                $survey_status, $permit_id,
                $imageEvidenceDb, $weather_forecast,
                $project_type_db
            );
            if (!mysqli_stmt_execute($stmt)) throw new Exception('INSERT ' . $tblSummary . ' (rain) failed: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            $result_survey_id = $survey_id;
        }

        mysqli_commit($conn_mysql);
        echo json_encode([
            'success'          => true,
            'message'          => 'Survey hujan berhasil disimpan.',
            'survey_id'        => $result_survey_id,
            'weather_forecast' => $weather_forecast,
        ]);
    } catch (Exception $e) {
        mysqli_rollback($conn_mysql);
        foreach ($savedEvidencePaths as $p) { if (file_exists($p)) @unlink($p); }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ══════════════════════════════════════════════════════════════
//  NORMAL MODE
// ══════════════════════════════════════════════════════════════

// ── Scalar fields ─────────────────────────────────────────
$city              = trim($body['city']              ?? '');
$boundary          = trim($body['boundary']          ?? '');
$fdt_id            = trim($body['fdt_id']            ?? '');
// FDT ID OPSIONAL: jika kosong → simpan NULL di DB (ld_summary_rbl & ld_survey_rbl).
// $fdt_key = versi string ('' bila NULL) untuk perbandingan query.
$fdt_id            = ($fdt_id === '') ? null : $fdt_id;
$fdt_key           = $fdt_id ?? '';
$permit_id         = trim($body['permit_id']         ?? ''); // dipilih user dari field Permit ID (di atas FDT ID)
$surveyor          = trim($body['surveyor']          ?? '');
$weather           = trim($body['weather']           ?? '');
$hp_estimate       = (int)($body['hp_estimate']      ?? 0);
$plan_survey       = trim($body['plan_survey']       ?? '');
// area_is_partial: dikirim frontend untuk kompatibilitas/logging, TIDAK lagi
// dipakai untuk percabangan logic (lihat $is_continuation di bawah, yang
// dihitung dari existing_survey_id — penentu yang sebenarnya).
$area_is_partial   = (bool)($body['area_is_partial'] ?? false);
$area_done         = trim($body['area_done']         ?? '');    // 'Yes' atau 'No' (hanya relevan jika is_continuation)
$permit            = trim($body['permit']            ?? '');
$reason            = trim($body['permit_reason']     ?? '');
$nama_warga        = trim($body['permit_nama_warga'] ?? '');
$no_hp             = trim($body['permit_no_hp']      ?? '');
$need_new_bak      = trim($body['need_new_bak']      ?? '');
$latitude          = floatval($body['latitude']      ?? 0);
$longitude         = floatval($body['longitude']     ?? 0);
$accuracy          = floatval($body['accuracy']      ?? 0);
$location          = $latitude . ', ' . $longitude . ' (±' . round($accuracy) . 'm)';
$remark_partial    = trim($body['remark_partial']    ?? '');
$survey_time       = date('Y-m-d H:i:s');
$today             = date('Y-m-d'); // dipakai untuk kolom permit_date (concat tanggal Not Clear)

// ── Field khusus continuation flow ────────────────────────
// existing_survey_id  : survey_id dari ld_summary_rbl yang sedang dikontinuasi
// permit_now_clear    : apakah permit sudah clear? ('Yes'/'No') — diisi frontend
//                       hanya relevan jika ini kontinuasi dari permit lama Not Clear
$existing_survey_id  = trim($body['existing_survey_id']  ?? '');
$permit_now_clear    = trim($body['permit_now_clear']    ?? ''); // 'Yes' atau 'No'

// ── FALLBACK AUTO-DETECT existing_survey_id ────────────────
// Kenapa perlu: seluruh percabangan INSERT vs UPDATE bergantung MURNI pada
// $existing_survey_id yang dikirim frontend (lihat $is_continuation di bawah).
// Kalau frontend lupa/gagal mengirim existing_survey_id — misalnya untuk
// boundary yang sedang '03. Partial Survey' lalu di-submit lagi dengan
// permit = 'Not Clear' — backend akan salah anggap ini submission BARU dan
// melakukan INSERT row baru ke ld_summary_rbl + ld_survey_rbl, padahal
// seharusnya UPDATE/akumulasi ke survey_id lama (lihat Kasus 2/4 vs Kasus 5).
//
// Pola ini SAMA dengan yang sudah dipakai di blok submit_type='rainy'
// (lihat pengecekan $existing_rain_id di atas) — backend tidak boleh 100%
// percaya ke input frontend untuk hal sekrusial "INSERT vs UPDATE".
//
// Fallback ini HANYA jalan kalau existing_survey_id kosong dari body request.
// Kalau frontend SUDAH mengirim existing_survey_id, fallback ini dilewati
// sepenuhnya (tidak ada perubahan perilaku untuk kasus yang sudah benar).
if ($existing_survey_id === '') {
    $stmtAutoDetect = mysqli_prepare($conn_mysql, "
        SELECT survey_id
        FROM   `$tblSummary`
        WHERE  vendor        = ?
          AND  city          = ?
          AND  boundary_name = ?
          AND  COALESCE(fdt_id, '') = ?
          AND  survey_status <> '02. Done Survey'
        ORDER BY survey_time DESC
        LIMIT 1
    ");
    if ($stmtAutoDetect) {
        mysqli_stmt_bind_param($stmtAutoDetect, 'ssss', $vendor, $city, $boundary, $fdt_key);
        mysqli_stmt_execute($stmtAutoDetect);
        $resAutoDetect = mysqli_stmt_get_result($stmtAutoDetect);
        if ($rowAutoDetect = mysqli_fetch_assoc($resAutoDetect)) {
            // Record lama yang belum Done ditemukan → perlakukan sebagai
            // continuation walau frontend tidak mengirim existing_survey_id.
            $existing_survey_id = $rowAutoDetect['survey_id'];
        }
        mysqli_stmt_close($stmtAutoDetect);
    }
    // Catatan: kalau tidak ada record lama yang belum Done ditemukan,
    // $existing_survey_id tetap '' → memang submission baru yang sah,
    // lanjut ke jalur INSERT (Kasus 5) seperti biasa.
}

// ── CATATAN PERUBAHAN ──────────────────────────────────────
// Dulu logic "apakah tanya area_done (bukan plan_survey) + akumulasi ke
// survey_id lama" digantungkan ke $area_is_partial (dikirim dari frontend
// berdasarkan status boundary). Masalahnya: status boundary bisa 'Partial'
// ATAU 'Permit Issue', dan keduanya butuh perilaku akumulasi yang sama —
// sementara 'Permit Issue' pada boundary yang ASALNYA On Schedule (bukan
// Partial) tidak tertangkap oleh $area_is_partial, sehingga salah masuk ke
// jalur "plan_survey wajib" padahal seharusnya melanjutkan survey_id lama.
//
// Sekarang penentunya cukup satu hal yang jelas dan tidak ambigu:
// APAKAH ADA existing_survey_id (record ld_summary_rbl yang belum Done)
// untuk boundary ini. Ini berlaku sama baik boundary itu asalnya Partial
// maupun On Schedule yang permit-nya sempat Not Clear.
$is_continuation          = ($existing_survey_id !== '');
$is_notclear_continuation = $is_continuation && ($permit_now_clear !== '');
$notclear_permit_done     = $is_notclear_continuation && ($permit_now_clear === 'No');

// ── Array fields ──────────────────────────────────────────
$splitters   = is_array($body['splitters']   ?? null) ? $body['splitters']   : [];
$lines       = is_array($body['lines']       ?? null) ? $body['lines']       : [];
$fat_details = is_array($body['fat_details'] ?? null) ? $body['fat_details'] : [];
$total_fat   = count($fat_details);

// ── Validasi ──────────────────────────────────────────────
$errors = [];
if ($city     === '') $errors[] = 'City is required.';
if ($boundary === '') $errors[] = 'Boundary name is required.';
if ($permit_id === '') $errors[] = 'Permit ID is required.';
if ($surveyor === '') $errors[] = 'Surveyor is required.';
if ($permit   === '') $errors[] = 'Permit is required.';

if ($notclear_permit_done) {
    // Kasus: partial Not Clear, jawab "No" → cukup update status, tidak perlu validasi form lain
    if ($existing_survey_id === '') $errors[] = 'Existing survey ID is required for this action.';
} else {
    // Semua kasus lain butuh HP, weather, foto, dll
    if ($hp_estimate  <= 0) $errors[] = 'HP Estimate must be a positive number.';
    if ($need_new_bak === '') $errors[] = 'Need New BAK is required.';
    if (!in_array($weather, ['Sunny', 'Cloudy', 'Rainy'], true)) $errors[] = 'Invalid weather value.';

    if ($is_continuation) {
        // Melanjutkan survey_id yang sudah ada (baik yang asalnya Partial
        // maupun On Schedule yang sempat Permit Issue) → wajib isi area_done,
        // bukan plan_survey.
        if (!in_array($area_done, ['Yes', 'No'], true)) $errors[] = 'Area done answer is required (Yes or No).';
    } else {
        // Submission baru (belum ada existing_survey_id) → plan_survey wajib
        if (!in_array($plan_survey, ['Partial', 'Same Day'], true)) $errors[] = 'Invalid plan survey value.';
    }

    if ($permit === 'Not Clear' && $plan_survey === 'Same Day') {
        $errors[] = 'Permit Not Clear cannot be saved as Done Survey — plan survey must be Partial.';
    }

    if ($permit === 'Not Clear' && !$is_notclear_continuation && (!$reason || !$nama_warga)) {
        $errors[] = 'Reason and Nama Warga are required for Not Clear permit.';
    }
}

// ── Validasi splitters & lines ────────────────────────────
if (!$notclear_permit_done) {
    $valid_splitters = array_map(function($i) { return 'S' . str_pad($i, 2, '0', STR_PAD_LEFT); }, range(1, 20));
    foreach ($splitters as $idx => $s) {
        if (!in_array($s, $valid_splitters, true)) {
            $errors[] = 'Invalid splitter value at #' . ($idx + 1) . ": $s";
        }
    }
    $valid_lines = [];
    foreach (['A','B','C','D','E','F','G','H'] as $l) {
        for ($n = 1; $n <= 20; $n++) {
            $valid_lines[] = $l . str_pad($n, 2, '0', STR_PAD_LEFT);
        }
    }
    foreach ($lines as $idx => $l) {
        if (!in_array($l, $valid_lines, true)) {
            $errors[] = 'Invalid line FAT ID at #' . ($idx + 1) . ": $l";
        }
    }
}
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// ── Siapkan folder penyimpanan gambar ─────────────────────
$dataRoot = realpath(__DIR__ . '/../../data');
if (!$dataRoot) {
    mkdir(__DIR__ . '/../../data', 0755, true);
    $dataRoot = realpath(__DIR__ . '/../../data');
}
$dirFat    = $dataRoot . '/RBL/image_fat';
$dirSelfie = $dataRoot . '/RBL/image_selfie';
$dirKtp    = $dataRoot . '/RBL/image_ktp';
foreach ([$dirFat, $dirSelfie, $dirKtp] as $dir) {
    if (!is_dir($dir)) mkdir($dir, 0755, true);
}

// ── Helper: simpan base64 image ke disk ───────────────────
$savedImagePaths = [];

$saveBase64Image = function (string $base64, string $dir, string $baseName) use (&$savedImagePaths) {
    if (!$base64) return false;
    if (preg_match('/^data:image\/(\w+);base64,/', $base64, $m)) {
        $ext    = strtolower($m[1]);
        $ext    = ($ext === 'jpeg') ? 'jpg' : $ext;
        $base64 = preg_replace('/^data:image\/\w+;base64,/', '', $base64);
    } else {
        $ext = 'jpg';
    }
    $binary = base64_decode($base64, true);
    if ($binary === false) return false;
    $ts       = date('YmdHis');
    $filename = $baseName . '_' . $ts . '.' . $ext;
    $fullPath = $dir . '/' . $filename;
    if (file_put_contents($fullPath, $binary) === false) return false;
    $savedImagePaths[] = $fullPath;
    return 'data/RBL/' . basename($dir) . '/' . $filename;
};

// ── Slug helper ───────────────────────────────────────────
$slug = function($s) { return preg_replace('/[^a-zA-Z0-9_\-]/', '_', $s); };
$boundarySlug = $slug($boundary);
$fdtSlug      = $slug($fdt_id ?? 'NOFDT');

// ── Simpan gambar FAT ─────────────────────────────────────
$imgFatList  = is_array($body['img_fat'] ?? null) ? $body['img_fat'] : ($body['img_fat'] ? [$body['img_fat']] : []);
$imgFatPaths = [];
foreach ($imgFatList as $idx => $b64) {
    $baseName = 'FAT_rbl_' . $boundarySlug . '_' . $fdtSlug . ($idx > 0 ? '_' . ($idx + 1) : '');
    $path = $saveBase64Image($b64, $dirFat, $baseName);
    if ($path) $imgFatPaths[] = $path;
}
$imgFatDb = implode('|', $imgFatPaths);

// ── Simpan gambar Selfie ──────────────────────────────────
$imgSelfieList  = is_array($body['img_selfie'] ?? null) ? $body['img_selfie'] : ($body['img_selfie'] ? [$body['img_selfie']] : []);
$imgSelfiePaths = [];
foreach ($imgSelfieList as $idx => $b64) {
    $baseName = 'selfie_rbl_' . $boundarySlug . '_' . $fdtSlug . ($idx > 0 ? '_' . ($idx + 1) : '');
    $path = $saveBase64Image($b64, $dirSelfie, $baseName);
    if ($path) $imgSelfiePaths[] = $path;
}
$imgSelfieDb = implode('|', $imgSelfiePaths);

// ── Simpan gambar KTP ─────────────────────────────────────
$imgKtpB64 = $body['permit_img_ktp'] ?? '';
$imgKtpDb  = '';
if ($permit === 'Not Clear' && $imgKtpB64) {
    $baseName = 'ktp_rbl_' . $boundarySlug . '_' . $fdtSlug;
    $path     = $saveBase64Image($imgKtpB64, $dirKtp, $baseName);
    if ($path) $imgKtpDb = $path;
}

// ── Tentukan survey_status berdasarkan kondisi boundary ───────
// PENTING: survey_status sekarang MURNI progres area (Done/Partial/On
// Schedule). Permit 'Not Clear' TIDAK LAGI menimpa survey_status — kondisi
// permit disimpan independen di kolom `permit`, dan badge '07. Permit Issue'
// dihitung on-the-fly dari kolom itu saat menampilkan list boundary
// (lihat get_data_rbl.php). Ini supaya informasi progres area (mis. Partial)
// tidak hilang hanya karena permit-nya kebetulan Not Clear.
//
// Kasus 0: notclear_permit_done (konfirmasi ulang "permit sudah clear?" = 'No')
//          → area belum berubah sama sekali, survey_status TIDAK disentuh
//            (lihat blok transaksi di bawah — hanya permit_date yang di-CONCAT).
// Kasus 1: Submission (baru ATAU lanjutan dari 03. Partial Survey) dengan
//          permit yang di-submit = 'Not Clear' → 07. Permit Issue
// Kasus 2: is_continuation (melanjutkan survey_id lama) → area_done = 'Yes' → Done, 'No' → Partial
// Kasus 3: Submission baru (plan_survey) → 'Same Day' → Done, 'Partial' → Partial
$survey_status = '';
if ($notclear_permit_done) {
    // Tidak dipakai — lihat blok transaksi (survey_status dibiarkan seperti semula)
} elseif ($permit === 'Not Clear') {
    // Permit yang di-submit Not Clear → status disimpan sebagai '07. Permit Issue',
    // berlaku baik untuk submission baru maupun lanjutan (area 03. Partial Survey)
    $survey_status = '07. Permit Issue';
} elseif ($is_continuation) {
    $survey_status = ($area_done === 'Yes') ? '02. Done Survey' : '03. Partial Survey';
} else {
    if ($plan_survey === 'Partial')      $survey_status = '03. Partial Survey';
    elseif ($plan_survey === 'Same Day') $survey_status = '02. Done Survey';
}

// ── Nilai plan_survey untuk DB ────────────────────────────
$plan_survey_db = '';
if ($notclear_permit_done) {
    $plan_survey_db = 'Permit Cleared';
} elseif ($area_is_partial) {
    $plan_survey_db = ($area_done === 'Yes') ? 'Area Done' : 'Partial Continue';
} else {
    $plan_survey_db = $plan_survey;
}

// Nilai survey_condition: 'Same Day' untuk Done, 'Partial' untuk lainnya
$survey_condition = ($survey_status === '02. Done Survey') ? 'Same Day' : 'Partial';

// Date columns berdasarkan survey_status
$partial_date_db = ($survey_status === '03. Partial Survey') ? $today : '';
$permit_date_db  = ($survey_status === '07. Permit Issue')  ? $today : '';

// ── Permit ID sudah diambil dari payload frontend (lihat parsing di atas) ─
// Field Permit ID di form (di atas FDT ID) sudah difilter & divalidasi di
// sisi frontend (action=get_permit_ids), sehingga tidak perlu lookup ulang
// ke master_ld_rbl di sini.

// ── Generate survey_id format RBL-XXXXX ─────────────────
// Semua submit RBL masuk ke ld_summary_rbl, cukup cek satu tabel.
function generateSurveyIdRbl($conn) {
    $result = mysqli_query($conn, "
        SELECT survey_id FROM ld_summary_rbl
        WHERE  survey_id LIKE 'RBL-%'
        ORDER  BY CAST(SUBSTRING(survey_id, 5) AS UNSIGNED) DESC
        LIMIT  1
    ");
    $lastNum = 0;
    if ($result && $row = mysqli_fetch_assoc($result)) {
        $lastNum = (int) preg_replace('/\D/', '', $row['survey_id']);
    }
    return 'RBL-' . str_pad($lastNum + 1, 5, '0', STR_PAD_LEFT);
}
$survey_id = ($existing_survey_id !== '') ? $existing_survey_id : generateSurveyIdRbl($conn_mysql);

// ── DB transaction ────────────────────────────────────────
mysqli_begin_transaction($conn_mysql);
try {

    // ═══════════════════════════════════════════════════════════════
    //  KASUS 1: Partial + permit lama Not Clear + permit_now_clear = 'No'
    //  → Hanya UPDATE survey_status di summary + survey ke '02. Done Survey'
    //  → Tidak ada INSERT apapun
    // ═══════════════════════════════════════════════════════════════
    if ($notclear_permit_done) {
        // Konfirmasi ulang Not Clear — status tetap07. CONCAT permit_date
        // di ld_summary dan semua baris ld_survey yang sama survey_id.

        // 1. CONCAT permit_date di ld_summary
        $stmtPdSum = mysqli_prepare($conn_mysql, "
            UPDATE `$tblSummary`
               SET permit_date = CASE
                   WHEN permit_date IS NULL OR TRIM(permit_date) = '' THEN ?
                   WHEN FIND_IN_SET(?, REPLACE(permit_date, ', ', ',')) > 0 THEN permit_date
                   ELSE CONCAT_WS(', ', permit_date, ?)
               END
             WHERE survey_id = ?
        ");
        if (!$stmtPdSum) throw new Exception('Prepare UPDATE permit_date ' . $tblSummary . ' (notclear done) failed: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($stmtPdSum, 'ssss', $today, $today, $today, $existing_survey_id);
        if (!mysqli_stmt_execute($stmtPdSum)) throw new Exception('UPDATE permit_date ' . $tblSummary . ' failed: ' . mysqli_stmt_error($stmtPdSum));
        mysqli_stmt_close($stmtPdSum);

        // 2. CONCAT permit_date di ld_survey semua baris yang sama survey_id
        $stmtPdSrv = mysqli_prepare($conn_mysql, "
            UPDATE `$tblSurvey`
               SET permit_date = CASE
                   WHEN permit_date IS NULL OR TRIM(permit_date) = '' THEN ?
                   WHEN FIND_IN_SET(?, REPLACE(permit_date, ', ', ',')) > 0 THEN permit_date
                   ELSE CONCAT_WS(', ', permit_date, ?)
               END
             WHERE survey_id = ?
        ");
        if (!$stmtPdSrv) throw new Exception('Prepare UPDATE permit_date ' . $tblSurvey . ' (notclear done) failed: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($stmtPdSrv, 'ssss', $today, $today, $today, $existing_survey_id);
        if (!mysqli_stmt_execute($stmtPdSrv)) throw new Exception('UPDATE permit_date ' . $tblSurvey . ' failed: ' . mysqli_stmt_error($stmtPdSrv));
        mysqli_stmt_close($stmtPdSrv);

    } elseif ($is_continuation && $area_done === 'Yes') {
        // ═══════════════════════════════════════════════════════════════
        //  KASUS: Area Partial → jawab "Yes" (sudah selesai)
        //  Date columns saat INSERT: survey_time selalu diisi (nilai baru),
        //  partial_date/permit_date diisi sesuai status.
        // ═══════════════════════════════════════════════════════════════

        if (!empty($fat_details)) {
            $stmtS = mysqli_prepare($conn_mysql, "
                INSERT INTO `$tblSurvey`
                    (survey_id, boundary_name, fdt_id, fat_id, vendor, city, surveyor_name,
                     weather, hp_survey,
                     image_fat, image_selfie,
                     plan_survey, permit, reason, nama_warga, no_hp, foto_ktp,
                     need_new_bak, location, survey_time, partial_date, permit_date,
                     survey_status, permit_id, remark_partial,
                     project_type)
                VALUES (?,?,?,?,?,?,?, ?,?, ?,?, ?,?,?,?,?,?, ?,?,?,?,?, ?,?,?,?)
            ");
            if (!$stmtS) throw new Exception('Prepare ' . $tblSurvey . ' failed: ' . mysqli_error($conn_mysql));

            // survey_time selalu diisi saat INSERT (nilai baru), apa pun statusnya.
            $ins_survey_time  = $survey_time;
            $ins_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
            $ins_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

            foreach ($fat_details as $fat) {
                $fat_id_val = trim($fat['fat_id'] ?? '');
                $hp_survey  = (int)($fat['hp']     ?? 0);
                mysqli_stmt_bind_param(
                    $stmtS,
                    'ssssssssisssssssssssssssss',
                    $survey_id,
                    $boundary, $fdt_id, $fat_id_val, $vendor, $city, $surveyor,
                    $weather, $hp_survey,
                    $imgFatDb, $imgSelfieDb,
                    $plan_survey_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                    $need_new_bak, $location, $ins_survey_time, $ins_partial_date, $ins_permit_date,
                    $survey_status, $permit_id, $remark_partial,
                    $project_type_db
                );
                if (!mysqli_stmt_execute($stmtS)) throw new Exception('Insert ' . $tblSurvey . ' row failed: ' . mysqli_stmt_error($stmtS));
            }
            mysqli_stmt_close($stmtS);
        }

        // 2. UPDATE tblSummary: status + hp/fat
        $stmtUpdSum = mysqli_prepare($conn_mysql, "
            UPDATE `$tblSummary`
               SET survey_status = ?,
                   hp_estimate   = hp_estimate + ?,
                   total_fat     = total_fat   + ?,
                   permit        = ?,
                   reason        = ?,
                   nama_warga    = ?,
                   no_hp         = ?,
                   foto_ktp      = ?
             WHERE survey_id = ?
        ");
        if (!$stmtUpdSum) throw new Exception('Prepare UPDATE ' . $tblSummary . ' failed: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param(
            $stmtUpdSum, 'siissssss',
            $survey_status, $hp_estimate, $total_fat,
            $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
            $survey_id
        );
        if (!mysqli_stmt_execute($stmtUpdSum)) throw new Exception('UPDATE ' . $tblSummary . ' failed: ' . mysqli_stmt_error($stmtUpdSum));
        mysqli_stmt_close($stmtUpdSum);

        // 2b. Date column pada tblSummary berdasarkan survey_status
        // survey_time TIDAK di-update di sini: nilainya hanya diisi sekali saat
        // INSERT pertama (lihat $ins_survey_time). Continuation cukup menambah
        // partial_date / permit_date sesuai status.
        if ($survey_status === '03. Partial Survey') {
            $stmtPd = mysqli_prepare($conn_mysql, "
                UPDATE `$tblSummary` SET partial_date = CASE
                    WHEN partial_date IS NULL OR TRIM(partial_date) = '' THEN ?
                    WHEN FIND_IN_SET(?, REPLACE(partial_date, ', ', ',')) > 0 THEN partial_date
                    ELSE CONCAT_WS(', ', partial_date, ?)
                END WHERE survey_id = ?
            ");
            if (!$stmtPd) throw new Exception('CONCAT partial_date failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($stmtPd, 'ssss', $today, $today, $today, $survey_id);
            if (!mysqli_stmt_execute($stmtPd)) throw new Exception('CONCAT partial_date failed: ' . mysqli_stmt_error($stmtPd));
            mysqli_stmt_close($stmtPd);
        } elseif ($survey_status === '07. Permit Issue') {
            $stmtPd = mysqli_prepare($conn_mysql, "
                UPDATE `$tblSummary` SET permit_date = CASE
                    WHEN permit_date IS NULL OR TRIM(permit_date) = '' THEN ?
                    WHEN FIND_IN_SET(?, REPLACE(permit_date, ', ', ',')) > 0 THEN permit_date
                    ELSE CONCAT_WS(', ', permit_date, ?)
                END WHERE survey_id = ?
            ");
            if (!$stmtPd) throw new Exception('CONCAT permit_date failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($stmtPd, 'ssss', $today, $today, $today, $survey_id);
            if (!mysqli_stmt_execute($stmtPd)) throw new Exception('CONCAT permit_date failed: ' . mysqli_stmt_error($stmtPd));
            mysqli_stmt_close($stmtPd);
        }

        // 2c. Image FAT & Selfie di-append ke tblSummary
        if ($imgFatDb !== '' || $imgSelfieDb !== '') {
            $stmtImg = mysqli_prepare($conn_mysql, "
                UPDATE `$tblSummary`
                   SET image_fat    = CASE
                           WHEN image_fat    IS NULL OR TRIM(image_fat)    = '' THEN ?
                           WHEN FIND_IN_SET(?, REPLACE(image_fat,    '|', ',')) > 0 THEN image_fat
                           ELSE CONCAT_WS('|', image_fat,    ?)
                       END,
                       image_selfie = CASE
                           WHEN image_selfie IS NULL OR TRIM(image_selfie) = '' THEN ?
                           WHEN FIND_IN_SET(?, REPLACE(image_selfie, '|', ',')) > 0 THEN image_selfie
                           ELSE CONCAT_WS('|', image_selfie, ?)
                       END
                 WHERE survey_id = ?
            ");
            if (!$stmtImg) throw new Exception('Prepare UPDATE images failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($stmtImg, 'sssssss', $imgFatDb, $imgFatDb, $imgFatDb, $imgSelfieDb, $imgSelfieDb, $imgSelfieDb, $survey_id);
            if (!mysqli_stmt_execute($stmtImg)) throw new Exception('UPDATE images failed: ' . mysqli_stmt_error($stmtImg));
            mysqli_stmt_close($stmtImg);
        }

        // 3. UPDATE tblSurvey: HANYA survey_status.
        // survey_time baris lama TIDAK di-update — tanggal survey tiap FAT
        // dipertahankan sesuai saat FAT tersebut pertama kali di-insert.
        $stmtUpdSrv = mysqli_prepare($conn_mysql, "
            UPDATE `$tblSurvey`
               SET survey_status = ?
             WHERE survey_id = ?
        ");
        if (!$stmtUpdSrv) throw new Exception('Prepare UPDATE ' . $tblSurvey . ' failed: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($stmtUpdSrv, 'ss', $survey_status, $survey_id);
        if (!mysqli_stmt_execute($stmtUpdSrv)) throw new Exception('UPDATE ' . $tblSurvey . ' failed: ' . mysqli_stmt_error($stmtUpdSrv));
        mysqli_stmt_close($stmtUpdSrv);

    } elseif ($is_continuation && $area_done === 'No') {
        // ═══════════════════════════════════════════════════════════════
        //  KASUS: Area Partial → jawab "No" (belum selesai)
        //  Date columns saat INSERT: survey_time selalu diisi (nilai baru),
        //  partial_date/permit_date diisi sesuai status.
        // ═══════════════════════════════════════════════════════════════

        if (!empty($fat_details)) {
            $stmtS = mysqli_prepare($conn_mysql, "
                INSERT INTO `$tblSurvey`
                    (survey_id, boundary_name, fdt_id, fat_id, vendor, city, surveyor_name,
                     weather, hp_survey,
                     image_fat, image_selfie,
                     plan_survey, permit, reason, nama_warga, no_hp, foto_ktp,
                     need_new_bak, location, survey_time, partial_date, permit_date,
                     survey_status, permit_id, remark_partial,
                     project_type)
                VALUES (?,?,?,?,?,?,?, ?,?, ?,?, ?,?,?,?,?,?, ?,?,?,?,?, ?,?,?,?)
            ");
            if (!$stmtS) throw new Exception('Prepare ' . $tblSurvey . ' failed: ' . mysqli_error($conn_mysql));

            // survey_time selalu diisi saat INSERT (nilai baru), apa pun statusnya.
            $ins_survey_time  = $survey_time;
            $ins_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
            $ins_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

            foreach ($fat_details as $fat) {
                $fat_id_val = trim($fat['fat_id'] ?? '');
                $hp_survey  = (int)($fat['hp']     ?? 0);
                mysqli_stmt_bind_param(
                    $stmtS,
                    'ssssssssisssssssssssssssss',
                    $survey_id,
                    $boundary, $fdt_id, $fat_id_val, $vendor, $city, $surveyor,
                    $weather, $hp_survey,
                    $imgFatDb, $imgSelfieDb,
                    $plan_survey_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                    $need_new_bak, $location, $ins_survey_time, $ins_partial_date, $ins_permit_date,
                    $survey_status, $permit_id, $remark_partial,
                    $project_type_db
                );
                if (!mysqli_stmt_execute($stmtS)) throw new Exception('Insert ' . $tblSurvey . ' row failed: ' . mysqli_stmt_error($stmtS));
            }
            mysqli_stmt_close($stmtS);
        }

        // Update/Insert summary
        if ($existing_survey_id !== '') {
            $stmtUpdSum = mysqli_prepare($conn_mysql, "
                UPDATE `$tblSummary`
                   SET survey_status = ?,
                       hp_estimate   = hp_estimate + ?,
                       total_fat     = total_fat   + ?,
                       permit        = ?,
                       reason        = ?,
                       nama_warga    = ?,
                       no_hp         = ?,
                       foto_ktp      = ?
                 WHERE survey_id = ?
            ");
            if (!$stmtUpdSum) throw new Exception('Prepare UPDATE ' . $tblSummary . ' (partial No) failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param(
                $stmtUpdSum, 'siissssss',
                $survey_status, $hp_estimate, $total_fat,
                $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                $existing_survey_id
            );
            if (!mysqli_stmt_execute($stmtUpdSum)) throw new Exception('UPDATE ' . $tblSummary . ' (partial No) failed: ' . mysqli_stmt_error($stmtUpdSum));
            mysqli_stmt_close($stmtUpdSum);

            // Date column pada tblSummary berdasarkan survey_status
            // survey_time TIDAK di-update (hanya diisi saat INSERT pertama).
            if ($survey_status === '03. Partial Survey') {
                $stmtPd = mysqli_prepare($conn_mysql, "
                    UPDATE `$tblSummary` SET partial_date = CASE
                        WHEN partial_date IS NULL OR TRIM(partial_date) = '' THEN ?
                        WHEN FIND_IN_SET(?, REPLACE(partial_date, ', ', ',')) > 0 THEN partial_date
                        ELSE CONCAT_WS(', ', partial_date, ?)
                    END WHERE survey_id = ?
                ");
                if (!$stmtPd) throw new Exception('CONCAT partial_date failed: ' . mysqli_error($conn_mysql));
                mysqli_stmt_bind_param($stmtPd, 'ssss', $today, $today, $today, $existing_survey_id);
                if (!mysqli_stmt_execute($stmtPd)) throw new Exception('CONCAT partial_date failed: ' . mysqli_stmt_error($stmtPd));
                mysqli_stmt_close($stmtPd);
            } elseif ($survey_status === '07. Permit Issue') {
                $stmtPd = mysqli_prepare($conn_mysql, "
                    UPDATE `$tblSummary` SET permit_date = CASE
                        WHEN permit_date IS NULL OR TRIM(permit_date) = '' THEN ?
                        WHEN FIND_IN_SET(?, REPLACE(permit_date, ', ', ',')) > 0 THEN permit_date
                        ELSE CONCAT_WS(', ', permit_date, ?)
                    END WHERE survey_id = ?
                ");
                if (!$stmtPd) throw new Exception('CONCAT permit_date failed: ' . mysqli_error($conn_mysql));
                mysqli_stmt_bind_param($stmtPd, 'ssss', $today, $today, $today, $existing_survey_id);
                if (!mysqli_stmt_execute($stmtPd)) throw new Exception('CONCAT permit_date failed: ' . mysqli_stmt_error($stmtPd));
                mysqli_stmt_close($stmtPd);
            }

            // Image FAT & Selfie di-append ke tblSummary
            if ($imgFatDb !== '' || $imgSelfieDb !== '') {
                $stmtImg = mysqli_prepare($conn_mysql, "
                    UPDATE `$tblSummary`
                       SET image_fat    = CASE
                               WHEN image_fat    IS NULL OR TRIM(image_fat)    = '' THEN ?
                               WHEN FIND_IN_SET(?, REPLACE(image_fat,    '|', ',')) > 0 THEN image_fat
                               ELSE CONCAT_WS('|', image_fat,    ?)
                           END,
                           image_selfie = CASE
                               WHEN image_selfie IS NULL OR TRIM(image_selfie) = '' THEN ?
                               WHEN FIND_IN_SET(?, REPLACE(image_selfie, '|', ',')) > 0 THEN image_selfie
                               ELSE CONCAT_WS('|', image_selfie, ?)
                           END
                     WHERE survey_id = ?
                ");
                if (!$stmtImg) throw new Exception('Prepare UPDATE images failed: ' . mysqli_error($conn_mysql));
                mysqli_stmt_bind_param($stmtImg, 'sssssss', $imgFatDb, $imgFatDb, $imgFatDb, $imgSelfieDb, $imgSelfieDb, $imgSelfieDb, $existing_survey_id);
                if (!mysqli_stmt_execute($stmtImg)) throw new Exception('UPDATE images failed: ' . mysqli_stmt_error($stmtImg));
                mysqli_stmt_close($stmtImg);
            }
        } else {
            // survey_time selalu diisi saat INSERT (nilai baru), apa pun statusnya.
            $ins_survey_time  = $survey_time;
            $ins_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
            $ins_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

            $stmtSum = mysqli_prepare($conn_mysql, "
                INSERT INTO `$tblSummary`
                    (survey_id, boundary_name, fdt_id, vendor, city, surveyor_name,
                     weather, total_fat, hp_estimate,
                     image_fat, image_selfie,
                     plan_survey, permit, reason, nama_warga, no_hp, foto_ktp,
                     need_new_bak, location, survey_time, partial_date, permit_date,
                     survey_status, permit_id, remark_partial,
                     project_type)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            if (!$stmtSum) throw new Exception('Prepare INSERT ' . $tblSummary . ' (partial No) failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param(
                $stmtSum,
                'sssssssiisssssssssssssssss',
                $survey_id,
                $boundary, $fdt_id, $vendor, $city, $surveyor,
                $weather, $total_fat, $hp_estimate,
                $imgFatDb, $imgSelfieDb,
                $plan_survey_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                $need_new_bak, $location, $ins_survey_time, $ins_partial_date, $ins_permit_date,
                $survey_status, $permit_id, $remark_partial,
                $project_type_db
            );
            if (!mysqli_stmt_execute($stmtSum)) throw new Exception('INSERT ' . $tblSummary . ' (partial No) failed: ' . mysqli_stmt_error($stmtSum));
            mysqli_stmt_close($stmtSum);
        }

        // 3. UPDATE tblSurvey: HANYA survey_status.
        // survey_time baris lama TIDAK di-update — tanggal survey tiap FAT
        // dipertahankan sesuai saat FAT tersebut pertama kali di-insert.
        $stmtUpdSrv = mysqli_prepare($conn_mysql, "
            UPDATE `$tblSurvey`
               SET survey_status = ?
             WHERE survey_id = ?
        ");
        if (!$stmtUpdSrv) throw new Exception('Prepare UPDATE ' . $tblSurvey . ' (partial No) failed: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($stmtUpdSrv, 'ss', $survey_status, $survey_id);
        if (!mysqli_stmt_execute($stmtUpdSrv)) throw new Exception('UPDATE ' . $tblSurvey . ' (partial No) failed: ' . mysqli_stmt_error($stmtUpdSrv));
        mysqli_stmt_close($stmtUpdSrv);

    } else {
        // ═══════════════════════════════════════════════════════════════
        //  KASUS: New submission (On Schedule)
        //  Date columns saat INSERT: survey_time selalu diisi (nilai baru),
        //  partial_date/permit_date diisi sesuai status.
        // ═══════════════════════════════════════════════════════════════

        // survey_time selalu diisi saat INSERT (nilai baru), apa pun statusnya.
        $ins_survey_time  = $survey_time;
        $ins_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
        $ins_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

        $stmtSum = mysqli_prepare($conn_mysql, "
            INSERT INTO `$tblSummary`
                (survey_id, boundary_name, fdt_id, vendor, city, surveyor_name,
                 weather, total_fat, hp_estimate,
                 image_fat, image_selfie,
                 plan_survey, survey_condition, permit_date, partial_date, permit, reason, nama_warga, no_hp, foto_ktp,
                 need_new_bak, location, survey_time,
                 survey_status, permit_id, remark_partial,
                 project_type)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        if (!$stmtSum) throw new Exception('Prepare ' . $tblSummary . ' failed: ' . mysqli_error($conn_mysql));

        mysqli_stmt_bind_param(
            $stmtSum,
            'sssssssiissssssssssssssssss',
            $survey_id,
            $boundary, $fdt_id, $vendor, $city, $surveyor,
            $weather, $total_fat, $hp_estimate,
            $imgFatDb, $imgSelfieDb,
            $plan_survey_db, $survey_condition, $permit_date_db, $partial_date_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
            $need_new_bak, $location, $ins_survey_time,
            $survey_status, $permit_id, $remark_partial,
            $project_type_db
        );
        if (!mysqli_stmt_execute($stmtSum)) throw new Exception('Insert ' . $tblSummary . ' failed: ' . mysqli_stmt_error($stmtSum));
        mysqli_stmt_close($stmtSum);

        if (!empty($fat_details)) {
            $stmtS = mysqli_prepare($conn_mysql, "
                INSERT INTO `$tblSurvey`
                    (survey_id, boundary_name, fdt_id, fat_id, vendor, city, surveyor_name,
                     weather, hp_survey,
                     image_fat, image_selfie,
                     plan_survey, permit, reason, nama_warga, no_hp, foto_ktp,
                     need_new_bak, location, survey_time, partial_date, permit_date,
                     survey_status, permit_id, remark_partial,
                     project_type)
                VALUES (?,?,?,?,?,?,?, ?,?, ?,?, ?,?,?,?,?,?, ?,?,?,?,?, ?,?,?,?)
            ");
            if (!$stmtS) throw new Exception('Prepare ' . $tblSurvey . ' failed: ' . mysqli_error($conn_mysql));

            // survey_time selalu diisi saat INSERT (nilai baru), apa pun statusnya.
            $ins2_survey_time = $survey_time;
            $ins2_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
            $ins2_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

            foreach ($fat_details as $fat) {
                $fat_id_val = trim($fat['fat_id'] ?? '');
                $hp_survey  = (int)($fat['hp']     ?? 0);
                mysqli_stmt_bind_param(
                    $stmtS,
                    'ssssssssisssssssssssssssss',
                    $survey_id,
                    $boundary, $fdt_id, $fat_id_val, $vendor, $city, $surveyor,
                    $weather, $hp_survey,
                    $imgFatDb, $imgSelfieDb,
                    $plan_survey_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                    $need_new_bak, $location, $ins2_survey_time, $ins2_partial_date, $ins2_permit_date,
                    $survey_status, $permit_id, $remark_partial,
                    $project_type_db
                );
                if (!mysqli_stmt_execute($stmtS)) throw new Exception('Insert ' . $tblSurvey . ' row failed: ' . mysqli_stmt_error($stmtS));
            }
            mysqli_stmt_close($stmtS);
        }
    }

    mysqli_commit($conn_mysql);

    echo json_encode([
        'success'   => true,
        'message'   => 'Survey submitted successfully.',
        'survey_id' => $survey_id,
    ]);

} catch (Exception $e) {
    mysqli_rollback($conn_mysql);
    foreach ($savedImagePaths as $p) {
        if (file_exists($p)) @unlink($p);
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}