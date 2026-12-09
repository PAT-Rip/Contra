<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: submit
//  Menerima data survey dari frontend, validasi, simpan gambar, dan
//  INSERT/UPDATE ke ld_summary_b2s dan ld_survey_b2s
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

// ══════════════════════════════════════════════════════════════
//  RAIN MODE: submit_type = 'rainy'
//  Hanya simpan evidence foto + location ke ld_summary_b2s
//  dengan survey_status = '04. On Schedule'
//  weather_forecast diambil dari Open-Meteo berdasarkan koordinat
// ══════════════════════════════════════════════════════════════
$submit_type = trim($body['submit_type'] ?? '');

if ($submit_type === 'rainy') {

    $city      = trim($body['city']      ?? '');
    $boundary  = trim($body['boundary']  ?? '');
    $fdt_id    = trim($body['fdt_id']    ?? '');
    // permit_id sekarang dipilih user di frontend (field di atas FDT ID),
    // bukan lagi ditebak otomatis dari fdt_id — lihat validasi terhadap
    // master_ld_b2s di bawah.
    $permit_id = trim($body['permit_id'] ?? '');
    $surveyor  = trim($body['surveyor']  ?? '');
    $latitude = floatval($body['latitude']  ?? 0);
    $longitude= floatval($body['longitude'] ?? 0);
    $accuracy = floatval($body['accuracy']  ?? 0);
    $location = $latitude . ', ' . $longitude . ' (±' . round($accuracy) . 'm)';
    $img_evidence_list = is_array($body['img_evidence'] ?? null) ? $body['img_evidence'] : [];
    $survey_time = date('Y-m-d H:i:s');

    // ── Validasi ──────────────────────────────────────────────
    $errors = [];
    if ($city      === '') $errors[] = 'City is required.';
    if ($boundary  === '') $errors[] = 'Boundary name is required.';
    if ($fdt_id    === '') $errors[] = 'FDT ID is required.';
    if ($permit_id === '') $errors[] = 'Permit ID is required.';
    if ($surveyor  === '') $errors[] = 'Surveyor is required.';
    if ($latitude === 0 && $longitude === 0) $errors[] = 'Location is required.';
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
            . "&current=weathercode,rain,snowfall,visibility"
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
    $dataRoot = realpath(__DIR__ . '/../../data/LD');
    if (!$dataRoot) {
        mkdir(__DIR__ . '/../../data/LD', 0755, true);
        $dataRoot = realpath(__DIR__ . '/../../data/LD');
    }
    $dirEvidence = $dataRoot . '/image_evidence';
    if (!is_dir($dirEvidence)) mkdir($dirEvidence, 0755, true);

    // ── Helper simpan base64 image ────────────────────────────
    $savedEvidencePaths = [];
    $slug = function($s) { return preg_replace('/[^a-zA-Z0-9_\-]/', '_', $s); };
    $boundarySlug = $slug($boundary);
    $fdtSlug      = $slug($fdt_id);

    $evidencePaths = [];
    foreach ($img_evidence_list as $idx => $b64) {
        if (!$b64) continue;
        if (preg_match('/^data:image\/(\w+);base64,/', $b64, $m)) {
            $ext    = strtolower($m[1]);
            $ext    = ($ext === 'jpeg') ? 'jpg' : $ext;
            $b64clean = preg_replace('/^data:image\/\w+;base64,/', '', $b64);
        } else {
            $ext = 'jpg'; $b64clean = $b64;
        }
        $binary = base64_decode($b64clean, true);
        if ($binary === false) continue;
        $ts       = date('YmdHis');
        $baseName = 'evidence_' . $boundarySlug . '_' . $fdtSlug . '_' . ($idx + 1) . '_' . $ts . '.' . $ext;
        $fullPath = $dirEvidence . '/' . $baseName;
        if (file_put_contents($fullPath, $binary) !== false) {
            $evidencePaths[]       = 'data/LD/image_evidence/' . $baseName;
            $savedEvidencePaths[]  = $fullPath;
        }
    }
    $imageEvidenceDb = implode('|', $evidencePaths);

    // ── Generate survey_id ────────────────────────────────────
    function generateSurveyIdRain($conn) {
        $result = mysqli_query($conn, "
            SELECT survey_id FROM ld_summary_b2s
            WHERE  survey_id LIKE 'SRV-%'
            ORDER BY CAST(SUBSTRING(survey_id, 5) AS UNSIGNED) DESC
            LIMIT 1
        ");
        $lastNum = 0;
        if ($result && $row = mysqli_fetch_assoc($result)) {
            $lastNum = (int) preg_replace('/\D/', '', $row['survey_id']);
        }
        return 'SRV-' . str_pad($lastNum + 1, 5, '0', STR_PAD_LEFT);
    }
    $survey_id = generateSurveyIdRain($conn_mysql);

    // ── Validasi permit_id yang dipilih user terhadap master_ld_b2s ──
    // (memastikan permit_id benar-benar milik kombinasi vendor+city+
    //  boundary ini, bukan hasil manipulasi request dari frontend)
    $stmtPidChk = mysqli_prepare($conn_mysql, "
        SELECT 1 FROM master_ld_b2s
        WHERE vendor=? AND city=? AND fdt_name=? AND permit_id=? LIMIT 1
    ");
    if ($stmtPidChk) {
        mysqli_stmt_bind_param($stmtPidChk, 'ssss', $vendor, $city, $boundary, $permit_id);
        mysqli_stmt_execute($stmtPidChk);
        $resPidChk = mysqli_stmt_get_result($stmtPidChk);
        if (!mysqli_fetch_assoc($resPidChk)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Permit ID tidak valid untuk boundary ini.']);
            mysqli_stmt_close($stmtPidChk);
            exit;
        }
        mysqli_stmt_close($stmtPidChk);
    }

    // ── Cek apakah sudah ada record di ld_summary_b2s ────────────
    // (cluster: vendor + city + boundary + fdt_id, status bukan Done)
    $existing_rain_id     = null;
    $existing_rain_status = null;
    $stmtChk = mysqli_prepare($conn_mysql, "
        SELECT survey_id, survey_status
        FROM   ld_summary_b2s
        WHERE  vendor        = ?
          AND  city          = ?
          AND  boundary_name = ?
          AND  fdt_id        = ?
          AND  survey_status <> '02. Done Survey'
        ORDER BY survey_time DESC
        LIMIT 1
    ");
    if ($stmtChk) {
        mysqli_stmt_bind_param($stmtChk, 'ssss', $vendor, $city, $boundary, $fdt_id);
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
            // ── UPDATE: record sudah ada → tambahkan evidence & weather_forecast,
            //           survey_status DIPERTAHANKAN seperti sebelumnya ────────────
            $stmtUpd = mysqli_prepare($conn_mysql, "
                UPDATE ld_summary_b2s
                   SET image_evidence    = ?,
                       weather_forecast  = ?,
                       weather           = ?,
                       location          = ?,
                       survey_time       = ?
                 WHERE survey_id = ?
            ");
            if (!$stmtUpd) throw new Exception('Prepare UPDATE ld_summary_b2s (rain) failed: ' . mysqli_error($conn_mysql));

            mysqli_stmt_bind_param(
                $stmtUpd,
                'ssssss',
                $imageEvidenceDb, $weather_forecast, $weather_val,
                $location, $survey_time,
                $existing_rain_id
            );
            if (!mysqli_stmt_execute($stmtUpd)) throw new Exception('UPDATE ld_summary_b2s (rain) failed: ' . mysqli_stmt_error($stmtUpd));
            mysqli_stmt_close($stmtUpd);

            $result_survey_id = $existing_rain_id;

        } else {
            // ── INSERT baru: ambil survey_status dari master_ld_b2s
            //                (bisa '03. Partial Survey' atau '04. On Schedule')
            $survey_status = '04. On Schedule'; // default
            $stmtMs = mysqli_prepare($conn_mysql, "
                SELECT survey_status FROM master_ld_b2s
                WHERE vendor=? AND city=? AND fdt_name=? AND fdt_id=? LIMIT 1
            ");
            if ($stmtMs) {
                mysqli_stmt_bind_param($stmtMs, 'ssss', $vendor, $city, $boundary, $fdt_id);
                mysqli_stmt_execute($stmtMs);
                $resMs = mysqli_stmt_get_result($stmtMs);
                if ($rowMs = mysqli_fetch_assoc($resMs)) {
                    $survey_status = $rowMs['survey_status'];
                }
                mysqli_stmt_close($stmtMs);
            }

            $total_fat   = 0;
            $hp_estimate = 0;

            // 15 placeholder → type string: s*6 + s + i + i + s*4 + s = 'sssssssiissssss' (15 chars)
            $stmt = mysqli_prepare($conn_mysql, "
                INSERT INTO ld_summary_b2s
                    (survey_id, boundary_name, fdt_id, vendor, city, surveyor_name,
                     weather, total_fat, hp_estimate,
                     location, survey_time,
                     survey_status, permit_id,
                     image_evidence, weather_forecast)
                VALUES (?,?,?,?,?,?, ?,?,?, ?,?, ?,?, ?,?)
            ");
            if (!$stmt) throw new Exception('Prepare INSERT ld_summary_b2s (rain) failed: ' . mysqli_error($conn_mysql));

            mysqli_stmt_bind_param(
                $stmt,
                'sssssssiissssss',
                $survey_id,
                $boundary, $fdt_id, $vendor, $city, $surveyor,
                $weather_val, $total_fat, $hp_estimate,
                $location, $survey_time,
                $survey_status, $permit_id,
                $imageEvidenceDb, $weather_forecast
            );
            if (!mysqli_stmt_execute($stmt)) throw new Exception('INSERT ld_summary_b2s (rain) failed: ' . mysqli_stmt_error($stmt));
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

// ── Scalar fields ─────────────────────────────────────────
$city              = trim($body['city']              ?? '');
$boundary          = trim($body['boundary']          ?? '');
$fdt_id            = trim($body['fdt_id']            ?? '');
// permit_id sekarang dipilih user di frontend (field baru di atas FDT ID,
// auto-fill jika hanya 1 opsi) — lihat validasi terhadap master_ld_b2s
// di dekat pengganti blok "Ambil permit_id" di bawah.
$permit_id         = trim($body['permit_id']         ?? '');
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
// existing_survey_id  : survey_id dari ld_summary_b2s yang sedang dikontinuasi
// permit_now_clear    : apakah permit sudah clear? ('Yes'/'No') — diisi frontend
//                       hanya relevan jika ini kontinuasi dari permit lama Not Clear
$existing_survey_id  = trim($body['existing_survey_id']  ?? '');
$permit_now_clear    = trim($body['permit_now_clear']    ?? ''); // 'Yes' atau 'No'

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
// APAKAH ADA existing_survey_id (record ld_summary_b2s yang belum Done)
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

// ── Validasi mandatory ────────────────────────────────────
$errors = [];
if ($city         === '') $errors[] = 'City is required.';
if ($boundary     === '') $errors[] = 'Boundary name is required.';
if ($fdt_id       === '') $errors[] = 'FDT ID is required.';
if ($permit_id    === '') $errors[] = 'Permit ID is required.';
if ($surveyor     === '') $errors[] = 'Surveyor is required.';
if ($permit       === '') $errors[] = 'Permit is required.';

// ── Deteksi kasus continuation permit Not Clear ───────────
// ($is_notclear_continuation & $notclear_permit_done sudah dihitung di atas,
//  berdasarkan existing_survey_id + permit_now_clear — lihat catatan di atas)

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

// ── Validasi splitters & lines (hanya jika bukan partial-notclear-done) ──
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
$dataRoot = realpath(__DIR__ . '/../../data/LD');
if (!$dataRoot) {
    mkdir(__DIR__ . '/../../data/LD', 0755, true);
    $dataRoot = realpath(__DIR__ . '/../../data/LD');
}

$dirFat    = $dataRoot . '/image_fat';
$dirSelfie = $dataRoot . '/image_selfie';
$dirKtp    = $dataRoot . '/image_ktp';
foreach ([$dirFat, $dirSelfie, $dirKtp] as $dir) {
    if (!is_dir($dir)) mkdir($dir, 0755, true);
}

// ── Helper: simpan base64 image ke disk ───────────────────
$savedImagePaths = []; // untuk rollback jika DB gagal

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
    return 'data/LD/' . basename($dir) . '/' . $filename;
};

// ── Slug helper ───────────────────────────────────────────
$slug = function($s) { return preg_replace('/[^a-zA-Z0-9_\-]/', '_', $s); };
$boundarySlug = $slug($boundary);
$fdtSlug      = $slug($fdt_id);

// ── Simpan gambar FAT (bisa lebih dari 1) ─────────────────
$imgFatList  = is_array($body['img_fat'] ?? null) ? $body['img_fat'] : ($body['img_fat'] ? [$body['img_fat']] : []);
$imgFatPaths = [];
foreach ($imgFatList as $idx => $b64) {
    $baseName = 'FAT_' . $boundarySlug . '_' . $fdtSlug . ($idx > 0 ? '_' . ($idx + 1) : '');
    $path = $saveBase64Image($b64, $dirFat, $baseName);
    if ($path) $imgFatPaths[] = $path;
}
$imgFatDb = implode('|', $imgFatPaths);

// ── Simpan gambar Selfie (bisa lebih dari 1) ──────────────
$imgSelfieList  = is_array($body['img_selfie'] ?? null) ? $body['img_selfie'] : ($body['img_selfie'] ? [$body['img_selfie']] : []);
$imgSelfiePaths = [];
foreach ($imgSelfieList as $idx => $b64) {
    $baseName = 'selfie_' . $boundarySlug . '_' . $fdtSlug . ($idx > 0 ? '_' . ($idx + 1) : '');
    $path = $saveBase64Image($b64, $dirSelfie, $baseName);
    if ($path) $imgSelfiePaths[] = $path;
}
$imgSelfieDb = implode('|', $imgSelfiePaths);

// ── Simpan gambar KTP (1 gambar, hanya jika Not Clear) ────
$imgKtpB64 = $body['permit_img_ktp'] ?? '';
$imgKtpDb  = '';
if ($permit === 'Not Clear' && $imgKtpB64) {
    $baseName = 'ktp_' . $boundarySlug . '_' . $fdtSlug;
    $path     = $saveBase64Image($imgKtpB64, $dirKtp, $baseName);
    if ($path) $imgKtpDb = $path;
}

// ── Tentukan survey_status berdasarkan kondisi boundary ───────
// PENTING: survey_status sekarang MURNI progres area (Done/Partial/On
// Schedule). Permit 'Not Clear' TIDAK LAGI menimpa survey_status — kondisi
// permit disimpan independen di kolom `permit`, dan badge '07. Permit Issue'
// dihitung on-the-fly dari kolom itu saat menampilkan list boundary
// (lihat get_data.php). Ini supaya informasi progres area (mis. Partial)
// tidak hilang hanya karena permit-nya kebetulan Not Clear.
//
// Kasus 0: notclear_permit_done (konfirmasi ulang "permit sudah clear?" = 'No')
//          → area belum berubah sama sekali, survey_status TIDAK disentuh
//            (lihat blok transaksi di bawah — hanya survey_time yang di-update).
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

// Nilai plan_survey yang akan disimpan ke DB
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

// ── Validasi permit_id yang dipilih user terhadap master_ld_b2s ──
// permit_id sudah diisi dari input frontend (auto-fill jika cuma 1
// opsi, atau hasil pilihan user jika lebih dari 1). Di sini kita cukup
// memastikan nilainya benar-benar milik kombinasi vendor+city+boundary
// ini, supaya tidak bisa dimanipulasi lewat request langsung.
$stmtPidChk = mysqli_prepare($conn_mysql, "
    SELECT 1 FROM master_ld_b2s
    WHERE vendor=? AND city=? AND fdt_name=? AND permit_id=? LIMIT 1
");
if ($stmtPidChk) {
    mysqli_stmt_bind_param($stmtPidChk, 'ssss', $vendor, $city, $boundary, $permit_id);
    mysqli_stmt_execute($stmtPidChk);
    $resPidChk = mysqli_stmt_get_result($stmtPidChk);
    if (!mysqli_fetch_assoc($resPidChk)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Permit ID tidak valid untuk boundary ini.']);
        mysqli_stmt_close($stmtPidChk);
        exit;
    }
    mysqli_stmt_close($stmtPidChk);
}

// ── Generate survey_id format SRV-XXXXX (auto-increment) ────
// Ambil angka terakhir dari ld_summary_b2s, increment +1, format SRV-00001
// Untuk kasus partial lanjutan: gunakan existing_survey_id yang sama
function generateSurveyId($conn) {
    $result = mysqli_query($conn, "
        SELECT survey_id FROM ld_summary_b2s
        WHERE  survey_id LIKE 'SRV-%'
        ORDER BY CAST(SUBSTRING(survey_id, 5) AS UNSIGNED) DESC
        LIMIT 1
    ");
    $lastNum = 0;
    if ($result && $row = mysqli_fetch_assoc($result)) {
        $lastNum = (int) preg_replace('/\D/', '', $row['survey_id']);
    }
    return 'SRV-' . str_pad($lastNum + 1, 5, '0', STR_PAD_LEFT);
}
// Untuk kasus lanjutan partial (ada existing_survey_id), gunakan survey_id yang sama
$survey_id = ($existing_survey_id !== '') ? $existing_survey_id : generateSurveyId($conn_mysql);

// ── DB transaction ────────────────────────────────────────
mysqli_begin_transaction($conn_mysql);
try {

    // ═══════════════════════════════════════════════════════════════
    //  KASUS 1: Partial + permit lama Not Clear + permit_now_clear = 'No'
    //  → Hanya UPDATE survey_status di ld_summary_b2s dan ld_survey_b2s
    //    ke '02. Done Survey' berdasarkan survey_id yang sama
    //  → Tidak ada INSERT apapun
    // ═══════════════════════════════════════════════════════════════
    if ($notclear_permit_done) {
        // Konfirmasi ulang Not Clear — status tetap07. CONCAT permit_date
        // di ld_summary dan semua baris ld_survey yang sama survey_id.

        // 1. CONCAT permit_date di ld_summary
        $stmtPdSum = mysqli_prepare($conn_mysql, "
            UPDATE ld_summary_b2s
               SET permit_date = CASE
                   WHEN permit_date IS NULL OR TRIM(permit_date) = '' THEN ?
                   WHEN FIND_IN_SET(?, REPLACE(permit_date, ', ', ',')) > 0 THEN permit_date
                   ELSE CONCAT_WS(', ', permit_date, ?)
               END
             WHERE survey_id = ?
        ");
        if (!$stmtPdSum) throw new Exception('Prepare UPDATE permit_date ld_summary (notclear done) failed: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($stmtPdSum, 'ssss', $today, $today, $today, $existing_survey_id);
        if (!mysqli_stmt_execute($stmtPdSum)) throw new Exception('UPDATE permit_date ld_summary failed: ' . mysqli_stmt_error($stmtPdSum));
        mysqli_stmt_close($stmtPdSum);

        // 2. CONCAT permit_date di ld_survey semua baris yang sama survey_id
        $stmtPdSrv = mysqli_prepare($conn_mysql, "
            UPDATE ld_survey_b2s
               SET permit_date = CASE
                   WHEN permit_date IS NULL OR TRIM(permit_date) = '' THEN ?
                   WHEN FIND_IN_SET(?, REPLACE(permit_date, ', ', ',')) > 0 THEN permit_date
                   ELSE CONCAT_WS(', ', permit_date, ?)
               END
             WHERE survey_id = ?
        ");
        if (!$stmtPdSrv) throw new Exception('Prepare UPDATE permit_date ld_survey (notclear done) failed: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param($stmtPdSrv, 'ssss', $today, $today, $today, $existing_survey_id);
        if (!mysqli_stmt_execute($stmtPdSrv)) throw new Exception('UPDATE permit_date ld_survey failed: ' . mysqli_stmt_error($stmtPdSrv));
        mysqli_stmt_close($stmtPdSrv);

    } elseif ($is_continuation && $area_done === 'Yes') {
        // ═══════════════════════════════════════════════════════════════
        //  KASUS: Area Partial → jawab "Yes" (sudah selesai)
        //  Date columns: 02→survey_time, 03→partial_date, 07→permit_date
        // ═══════════════════════════════════════════════════════════════

        // 1. INSERT ld_survey_b2s (FAT rows baru, survey_id = existing)
        if (!empty($fat_details)) {
            $stmtS = mysqli_prepare($conn_mysql, "
                INSERT INTO ld_survey_b2s
                    (survey_id, boundary_name, fdt_id, fat_id, vendor, city, surveyor_name,
                     weather, hp_survey,
                     image_fat, image_selfie,
                     plan_survey, permit, reason, nama_warga, no_hp, foto_ktp,
                     need_new_bak, location, survey_time, partial_date, permit_date,
                     survey_status, permit_id, remark_partial)
                VALUES (?,?,?,?,?,?,?, ?,?, ?,?, ?,?,?,?,?,?, ?,?,?,?,?, ?,?,?)
            ");
            if (!$stmtS) throw new Exception('Prepare ld_survey_b2s failed: ' . mysqli_error($conn_mysql));

            $ins_survey_time  = ($survey_status === '02. Done Survey') ? $survey_time : null;
            $ins_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
            $ins_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

            foreach ($fat_details as $fat) {
                $fat_id_val = trim($fat['fat_id'] ?? '');
                $hp_survey  = (int)($fat['hp']     ?? 0);
                mysqli_stmt_bind_param(
                    $stmtS,
                    'ssssssssissssssssssssssss',
                    $survey_id,
                    $boundary, $fdt_id, $fat_id_val, $vendor, $city, $surveyor,
                    $weather, $hp_survey,
                    $imgFatDb, $imgSelfieDb,
                    $plan_survey_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                    $need_new_bak, $location, $ins_survey_time, $ins_partial_date, $ins_permit_date,
                    $survey_status, $permit_id, $remark_partial
                );
                if (!mysqli_stmt_execute($stmtS)) throw new Exception('Insert ld_survey_b2s row failed: ' . mysqli_stmt_error($stmtS));
            }
            mysqli_stmt_close($stmtS);
        }

        // 2. UPDATE ld_summary_b2s: status + hp/fat + date column
        $stmtUpdSum = mysqli_prepare($conn_mysql, "
            UPDATE ld_summary_b2s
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
        if (!$stmtUpdSum) throw new Exception('Prepare UPDATE ld_summary_b2s failed: ' . mysqli_error($conn_mysql));
        mysqli_stmt_bind_param(
            $stmtUpdSum, 'siissssss',
            $survey_status, $hp_estimate, $total_fat,
            $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
            $survey_id
        );
        if (!mysqli_stmt_execute($stmtUpdSum)) throw new Exception('UPDATE ld_summary_b2s failed: ' . mysqli_stmt_error($stmtUpdSum));
        mysqli_stmt_close($stmtUpdSum);

        // 2b. Date column pada ld_summary berdasarkan survey_status
        if ($survey_status === '02. Done Survey') {
            $stmtT = mysqli_prepare($conn_mysql, "UPDATE ld_summary_b2s SET survey_time = ? WHERE survey_id = ?");
            if (!$stmtT) throw new Exception('Prepare UPDATE survey_time failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($stmtT, 'ss', $survey_time, $survey_id);
            if (!mysqli_stmt_execute($stmtT)) throw new Exception('UPDATE survey_time failed: ' . mysqli_stmt_error($stmtT));
            mysqli_stmt_close($stmtT);
        } elseif ($survey_status === '03. Partial Survey') {
            $stmtPd = mysqli_prepare($conn_mysql, "
                UPDATE ld_summary_b2s SET partial_date = CASE
                    WHEN partial_date IS NULL OR TRIM(partial_date) = '' THEN ?
                    WHEN FIND_IN_SET(?, REPLACE(partial_date, ', ', ',')) > 0 THEN partial_date
                    ELSE CONCAT_WS(', ', partial_date, ?)
                END WHERE survey_id = ?
            ");
            if (!$stmtPd) throw new Exception('Prepare CONCAT partial_date failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($stmtPd, 'ssss', $today, $today, $today, $survey_id);
            if (!mysqli_stmt_execute($stmtPd)) throw new Exception('CONCAT partial_date failed: ' . mysqli_stmt_error($stmtPd));
            mysqli_stmt_close($stmtPd);
        } elseif ($survey_status === '07. Permit Issue') {
            $stmtPd = mysqli_prepare($conn_mysql, "
                UPDATE ld_summary_b2s SET permit_date = CASE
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

        // 2c. Image FAT & Selfie di-append ke ld_summary
        if ($imgFatDb !== '' || $imgSelfieDb !== '') {
            $stmtImg = mysqli_prepare($conn_mysql, "
                UPDATE ld_summary_b2s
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

        // 3. UPDATE ld_survey_b2s: survey_status semua baris + date column
        if ($survey_status === '02. Done Survey') {
            // Transisi ke Done → update survey_time + survey_status pada semua row
            $stmtUpdSrv = mysqli_prepare($conn_mysql, "
                UPDATE ld_survey_b2s
                   SET survey_status = ?, survey_time = ?
                 WHERE survey_id = ?
            ");
            if (!$stmtUpdSrv) throw new Exception('Prepare UPDATE ld_survey_b2s failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($stmtUpdSrv, 'sss', $survey_status, $survey_time, $survey_id);
            if (!mysqli_stmt_execute($stmtUpdSrv)) throw new Exception('UPDATE ld_survey_b2s failed: ' . mysqli_stmt_error($stmtUpdSrv));
            mysqli_stmt_close($stmtUpdSrv);
        } else {
            // Status 03/07 → hanya update survey_status
            $stmtUpdSrv = mysqli_prepare($conn_mysql, "
                UPDATE ld_survey_b2s
                   SET survey_status = ?
                 WHERE survey_id = ?
            ");
            if (!$stmtUpdSrv) throw new Exception('Prepare UPDATE ld_survey_b2s failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($stmtUpdSrv, 'ss', $survey_status, $survey_id);
            if (!mysqli_stmt_execute($stmtUpdSrv)) throw new Exception('UPDATE ld_survey_b2s failed: ' . mysqli_stmt_error($stmtUpdSrv));
            mysqli_stmt_close($stmtUpdSrv);
        }

    } elseif ($is_continuation && $area_done === 'No') {
        // ═══════════════════════════════════════════════════════════════
        //  KASUS: Area Partial → jawab "No" (belum selesai)
        //  Date columns: 02→survey_time, 03→partial_date, 07→permit_date
        // ═══════════════════════════════════════════════════════════════
        if (!empty($fat_details)) {
            $stmtS = mysqli_prepare($conn_mysql, "
                INSERT INTO ld_survey_b2s
                    (survey_id, boundary_name, fdt_id, fat_id, vendor, city, surveyor_name,
                     weather, hp_survey,
                     image_fat, image_selfie,
                     plan_survey, permit, reason, nama_warga, no_hp, foto_ktp,
                     need_new_bak, location, survey_time, partial_date, permit_date,
                     survey_status, permit_id, remark_partial)
                VALUES (?,?,?,?,?,?,?, ?,?, ?,?, ?,?,?,?,?,?, ?,?,?,?,?, ?,?,?)
            ");
            if (!$stmtS) throw new Exception('Prepare ld_survey_b2s failed: ' . mysqli_error($conn_mysql));

            $ins_survey_time  = ($survey_status === '02. Done Survey') ? $survey_time : null;
            $ins_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
            $ins_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

            foreach ($fat_details as $fat) {
                $fat_id_val = trim($fat['fat_id'] ?? '');
                $hp_survey  = (int)($fat['hp']     ?? 0);
                mysqli_stmt_bind_param(
                    $stmtS,
                    'ssssssssissssssssssssssss',
                    $survey_id,
                    $boundary, $fdt_id, $fat_id_val, $vendor, $city, $surveyor,
                    $weather, $hp_survey,
                    $imgFatDb, $imgSelfieDb,
                    $plan_survey_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                    $need_new_bak, $location, $ins_survey_time, $ins_partial_date, $ins_permit_date,
                    $survey_status, $permit_id, $remark_partial
                );
                if (!mysqli_stmt_execute($stmtS)) throw new Exception('Insert ld_survey_b2s row failed: ' . mysqli_stmt_error($stmtS));
            }
            mysqli_stmt_close($stmtS);
        }

        // Update/Insert ld_summary_b2s
        if ($existing_survey_id !== '') {
            $stmtUpdSum = mysqli_prepare($conn_mysql, "
                UPDATE ld_summary_b2s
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
            if (!$stmtUpdSum) throw new Exception('Prepare UPDATE ld_summary_b2s (partial No) failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param(
                $stmtUpdSum, 'siissssss',
                $survey_status, $hp_estimate, $total_fat,
                $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                $existing_survey_id
            );
            if (!mysqli_stmt_execute($stmtUpdSum)) throw new Exception('UPDATE ld_summary_b2s (partial No) failed: ' . mysqli_stmt_error($stmtUpdSum));
            mysqli_stmt_close($stmtUpdSum);

            // Date column pada ld_summary berdasarkan survey_status
            if ($survey_status === '02. Done Survey') {
                $stmtT = mysqli_prepare($conn_mysql, "UPDATE ld_summary_b2s SET survey_time = ? WHERE survey_id = ?");
                if (!$stmtT) throw new Exception('Prepare UPDATE survey_time failed: ' . mysqli_error($conn_mysql));
                mysqli_stmt_bind_param($stmtT, 'ss', $survey_time, $existing_survey_id);
                if (!mysqli_stmt_execute($stmtT)) throw new Exception('UPDATE survey_time failed: ' . mysqli_stmt_error($stmtT));
                mysqli_stmt_close($stmtT);
            } elseif ($survey_status === '03. Partial Survey') {
                $stmtPd = mysqli_prepare($conn_mysql, "
                    UPDATE ld_summary_b2s SET partial_date = CASE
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
                    UPDATE ld_summary_b2s SET permit_date = CASE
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

            // Image FAT & Selfie di-append ke ld_summary
            if ($imgFatDb !== '' || $imgSelfieDb !== '') {
                $stmtImg = mysqli_prepare($conn_mysql, "
                    UPDATE ld_summary_b2s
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
            $stmtSum = mysqli_prepare($conn_mysql, "
                INSERT INTO ld_summary_b2s
                    (survey_id, boundary_name, fdt_id, vendor, city, surveyor_name,
                     weather, total_fat, hp_estimate,
                     image_fat, image_selfie,
                     plan_survey, permit, reason, nama_warga, no_hp, foto_ktp,
                     need_new_bak, location, survey_time, partial_date, permit_date,
                     survey_status, permit_id, remark_partial)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            if (!$stmtSum) throw new Exception('Prepare INSERT ld_summary_b2s (partial No) failed: ' . mysqli_error($conn_mysql));

            $ins_survey_time  = ($survey_status === '02. Done Survey') ? $survey_time : null;
            $ins_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
            $ins_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

            mysqli_stmt_bind_param(
                $stmtSum,
'sssssssiissssssssssssssss',
                $survey_id,
                $boundary, $fdt_id, $vendor, $city, $surveyor,
                $weather, $total_fat, $hp_estimate,
                $imgFatDb, $imgSelfieDb,
                $plan_survey_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                $need_new_bak, $location, $ins_survey_time, $ins_partial_date, $ins_permit_date,
                $survey_status, $permit_id, $remark_partial
            );
            if (!mysqli_stmt_execute($stmtSum)) throw new Exception('INSERT ld_summary_b2s (partial No) failed: ' . mysqli_stmt_error($stmtSum));
            mysqli_stmt_close($stmtSum);
        }

        // 3. UPDATE ld_survey_b2s: survey_status + date column untuk semua baris
        if ($survey_status === '02. Done Survey') {
            $stmtUpdSrv = mysqli_prepare($conn_mysql, "
                UPDATE ld_survey_b2s
                   SET survey_status = ?, survey_time = ?
                 WHERE survey_id = ?
            ");
            if (!$stmtUpdSrv) throw new Exception('Prepare UPDATE ld_survey_b2s (partial No) failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($stmtUpdSrv, 'sss', $survey_status, $survey_time, $survey_id);
            if (!mysqli_stmt_execute($stmtUpdSrv)) throw new Exception('UPDATE ld_survey_b2s (partial No) failed: ' . mysqli_stmt_error($stmtUpdSrv));
            mysqli_stmt_close($stmtUpdSrv);
        } else {
            $stmtUpdSrv = mysqli_prepare($conn_mysql, "
                UPDATE ld_survey_b2s
                   SET survey_status = ?
                 WHERE survey_id = ?
            ");
            if (!$stmtUpdSrv) throw new Exception('Prepare UPDATE ld_survey_b2s (partial No) failed: ' . mysqli_error($conn_mysql));
            mysqli_stmt_bind_param($stmtUpdSrv, 'ss', $survey_status, $survey_id);
            if (!mysqli_stmt_execute($stmtUpdSrv)) throw new Exception('UPDATE ld_survey_b2s (partial No) failed: ' . mysqli_stmt_error($stmtUpdSrv));
            mysqli_stmt_close($stmtUpdSrv);
        }

    } else {
        // ═══════════════════════════════════════════════════════════════
        //  KASUS: New submission (On Schedule)
        //  Date columns: 02→survey_time, 03→partial_date, 07→permit_date
        // ═══════════════════════════════════════════════════════════════

        // ── INSERT ld_summary_b2s ──────────
        $ins_survey_time  = ($survey_status === '02. Done Survey') ? $survey_time : null;
        $ins_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
        $ins_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

        $stmtSum = mysqli_prepare($conn_mysql, "
            INSERT INTO ld_summary_b2s
                (survey_id, boundary_name, fdt_id, vendor, city, surveyor_name,
                 weather, total_fat, hp_estimate,
                 image_fat, image_selfie,
                 plan_survey, survey_condition, permit_date, partial_date, permit, reason, nama_warga, no_hp, foto_ktp,
                 need_new_bak, location, survey_time,
                 survey_status, permit_id, remark_partial)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        if (!$stmtSum) throw new Exception('Prepare ld_summary_b2s failed: ' . mysqli_error($conn_mysql));

        mysqli_stmt_bind_param(
            $stmtSum,
            'sssssssiisssssssssssssssss',
            $survey_id,
            $boundary, $fdt_id, $vendor, $city, $surveyor,
            $weather, $total_fat, $hp_estimate,
            $imgFatDb, $imgSelfieDb,
            $plan_survey_db, $survey_condition, $permit_date_db, $partial_date_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
            $need_new_bak, $location, $ins_survey_time,
            $survey_status, $permit_id, $remark_partial
        );
        if (!mysqli_stmt_execute($stmtSum)) throw new Exception('Insert ld_summary_b2s failed: ' . mysqli_stmt_error($stmtSum));
        mysqli_stmt_close($stmtSum);

        // ── INSERT ld_survey_b2s (N row, 1 per FAT) ──────────
        if (!empty($fat_details)) {
            $stmtS = mysqli_prepare($conn_mysql, "
                INSERT INTO ld_survey_b2s
                    (survey_id, boundary_name, fdt_id, fat_id, vendor, city, surveyor_name,
                     weather, hp_survey,
                     image_fat, image_selfie,
                     plan_survey, permit, reason, nama_warga, no_hp, foto_ktp,
                     need_new_bak, location, survey_time, partial_date, permit_date,
                     survey_status, permit_id, remark_partial)
                VALUES (?,?,?,?,?,?,?, ?,?, ?,?, ?,?,?,?,?,?, ?,?,?,?,?, ?,?,?)
            ");
            if (!$stmtS) throw new Exception('Prepare ld_survey_b2s failed: ' . mysqli_error($conn_mysql));

            $ins2_survey_time  = ($survey_status === '02. Done Survey') ? $survey_time : null;
            $ins2_partial_date = ($survey_status === '03. Partial Survey') ? $today : null;
            $ins2_permit_date  = ($survey_status === '07. Permit Issue') ? $today : null;

            foreach ($fat_details as $fat) {
                $fat_id_val = trim($fat['fat_id'] ?? '');
                $hp_survey  = (int)($fat['hp']     ?? 0);
                mysqli_stmt_bind_param(
                    $stmtS,
                    'ssssssssissssssssssssssss',
                    $survey_id,
                    $boundary, $fdt_id, $fat_id_val, $vendor, $city, $surveyor,
                    $weather, $hp_survey,
                    $imgFatDb, $imgSelfieDb,
                    $plan_survey_db, $permit, $reason, $nama_warga, $no_hp, $imgKtpDb,
                    $need_new_bak, $location, $ins2_survey_time, $ins2_partial_date, $ins2_permit_date,
                    $survey_status, $permit_id, $remark_partial
                );
                if (!mysqli_stmt_execute($stmtS)) throw new Exception('Insert ld_survey_b2s row failed: ' . mysqli_stmt_error($stmtS));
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

    // Hapus gambar yang sudah tersimpan agar tidak orphan
    foreach ($savedImagePaths as $p) {
        if (file_exists($p)) @unlink($p);
    }

    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}