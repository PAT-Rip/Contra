<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: submit (Closure) — VERSION 2
//  File: API/survey_closure/submit_closure_v2.php
//  V2: jawaban eksplisit 'No' dari surveyor tidak ditimpa menjadi 'Yes'
//      walaupun masih ada penanda rollback / baris unlock.
//
//  Tabel tujuan:
//    summary_closure  → baris area yang dibuat saat assign (PM Closure).
//                       Submit TIDAK membuat baris baru, hanya UPDATE.
//    detail_closure   → 1 baris per Closure Detail (INSERT setiap submit)
//
//  Field yang disimpan:
//    Header : survey_status, total_closure (+=), total_point (= SUM total_point detail),
//             survey_condition,
//             survey_time, remark_partial, pid_feeder (bila masih kosong)
//    survey_time: summary di-update tiap submit saat status area = 03. On Progress; detail baris
//             yang diedit (Edit Existing) di-update ke waktu submit. Lihat 'Aturan survey_time'.
//    Edit baris existing (unlock): approval_status dihapus (di-set NULL) agar di-approve ulang.
//    Detail : tracing_id (<pid_feeder>_TRC-001, TRC-002, ... urut per closure_id),
//             tracing_core (INT, label UI: Core),
//             total_point (INT, = CEIL(tracing_core / 12), dihitung server),
//             image_before, image_after (path relatif file foto),
//             location (VARCHAR, format: -7.3634899, 112.7251572)
//
//  Foto dikirim frontend sebagai data-URL base64 (sudah dikompres), divalidasi,
//  lalu disimpan ke:
//    <root>/data/survey/evidence before/<closure_id>_<pid_feeder>_<n>.<ext>
//    <root>/data/survey/evidence after/<closure_id>_<pid_feeder>_<n>.<ext>
//  Yang disimpan di DB hanya path relatifnya (dari <root>).
//
//  Flow (area WAJIB sudah di-assign oleh PM Closure):
//    - Tidak, Survei Partial      → '03. On Progress'
//    - Selesai / Same Day / Yes   → '02. Waiting Approval'
//    - Summary di-UPDATE (total_closure ditambah), detail di-INSERT
//
//  Dipanggil dari survey_closure.php setelah auth & DB sudah siap.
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
    $contentLen = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($raw === '' && $contentLen > 0) {
        // body dibuang PHP karena melebihi post_max_size
        http_response_code(413);
        echo json_encode([
            'success' => false,
            'message' => 'Ukuran data melebihi batas server (post_max_size=' . ini_get('post_max_size') . '). Kurangi jumlah closure/foto per submit.',
        ]);
        exit;
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON body. Raw: ' . substr($raw, 0, 100)]);
    exit;
}

$tblSummary = 'summary_closure';
$tblDetail  = 'detail_closure';

// ── Konstanta Closure Detail ──────────────────────────────
const CLOSURE_MAX_PHOTO_BYTES = 10 * 1024 * 1024;  // batas maksimal 10 MB per foto (setelah decode)
const CLOSURE_CORE_PER_POINT   = 12;               // Total Point = ceil(Core / 12); Core tidak dibatasi
const CLOSURE_DIR_BEFORE       = 'data/survey/evidence before';
const CLOSURE_DIR_AFTER        = 'data/survey/evidence after';

// ── Scalar fields ─────────────────────────────────────────
$region     = trim($body['region']     ?? '');
$boundary   = trim($body['boundary']   ?? '');   // Cluster Name
$cluster_id = trim($body['cluster_id'] ?? '');
$fdt_id     = trim($body['fdt_id']     ?? '');
$pid_feeder = trim($body['pid_feeder'] ?? '');
// FDT ID & PID Feeder OPSIONAL: kosong → NULL. *_key = versi string untuk perbandingan query.
$fdt_id     = ($fdt_id === '')     ? null : $fdt_id;
$pid_feeder = ($pid_feeder === '') ? null : $pid_feeder;
$fdt_key    = $fdt_id ?? '';

$plan_survey        = trim($body['plan_survey']        ?? '');   // 'Partial' | 'Same Day'
$area_done          = trim($body['area_done']          ?? '');   // 'Yes' | 'No' (hanya continuation)
$remark_partial     = trim($body['remark_partial']     ?? '');
$existing_survey_id = trim($body['existing_survey_id'] ?? '');   // closure_id record lama

// Waktu Jakarta (WIB) — dipakai untuk survey_time (datetime)
date_default_timezone_set('Asia/Jakarta');
$survey_time = date('Y-m-d H:i:s');

$closure_details = is_array($body['closure_details'] ?? null) ? $body['closure_details'] : [];
$total_closure   = count($closure_details);

// Apakah kolom lock tersedia (migration sudah dijalankan)?
$hasLockStatus = false;
$hasLockRemark = false;
if ($resCol = mysqli_query($conn_mysql, "SHOW COLUMNS FROM `$tblDetail` LIKE 'lock_status'")) {
    $hasLockStatus = mysqli_num_rows($resCol) > 0;
    mysqli_free_result($resCol);
}
if ($resCol = mysqli_query($conn_mysql, "SHOW COLUMNS FROM `$tblDetail` LIKE 'lock_remark'")) {
    $hasLockRemark = mysqli_num_rows($resCol) > 0;
    mysqli_free_result($resCol);
}

// closure_id dari client dipakai sebagai nama folder → wajib format CLR-<angka> (atau CLOSURE-/RBL-<angka> untuk data lama)
if ($existing_survey_id !== '' && !preg_match('/^(CLR|CLOSURE|RBL)-\d+$/', $existing_survey_id)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid existing survey id.']);
    exit;
}

// ── Cari baris summary_closure yang akan di-UPDATE ────────
// Urutan pencarian:
//   1. Area key lengkap: vendor + region + cluster_name + fdt_id (status aktif)
//   2. existing_survey_id dari frontend (divalidasi vendor/region/cluster)
//   3. Area key tanpa fdt_id (status aktif)
// Submit TIDAK pernah INSERT baris summary baru: area harus sudah di-assign.
$ACTIVE_SUMMARY_STATUSES = "('03. On Progress', '04. NY Progress', '04. NY Splicing')";

$summaryRow = null;

$stmtArea = mysqli_prepare($conn_mysql, "
    SELECT closure_id, survey_status, pid_feeder
    FROM   `$tblSummary`
    WHERE  vendor       = ?
      AND  region       = ?
      AND  cluster_name = ?
      AND  COALESCE(fdt_id, '') = ?
      AND  survey_status IN $ACTIVE_SUMMARY_STATUSES
    ORDER BY CASE WHEN survey_status = '03. On Progress' THEN 0 ELSE 1 END,
             survey_time DESC
    LIMIT 1
");
if ($stmtArea) {
    mysqli_stmt_bind_param($stmtArea, 'ssss', $vendor, $region, $boundary, $fdt_key);
    mysqli_stmt_execute($stmtArea);
    $summaryRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtArea)) ?: null;
    mysqli_stmt_close($stmtArea);
}

if (!$summaryRow && $existing_survey_id !== '' && $region !== '' && $boundary !== '') {
    $stmtId = mysqli_prepare($conn_mysql, "
        SELECT closure_id, survey_status, pid_feeder
        FROM   `$tblSummary`
        WHERE  closure_id   = ?
          AND  vendor       = ?
          AND  region       = ?
          AND  cluster_name = ?
          AND  survey_status IN $ACTIVE_SUMMARY_STATUSES
        LIMIT 1
    ");
    if ($stmtId) {
        mysqli_stmt_bind_param($stmtId, 'ssss', $existing_survey_id, $vendor, $region, $boundary);
        mysqli_stmt_execute($stmtId);
        $summaryRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtId)) ?: null;
        mysqli_stmt_close($stmtId);
    }
}

if (!$summaryRow && $region !== '' && $boundary !== '') {
    $stmtCl = mysqli_prepare($conn_mysql, "
        SELECT closure_id, survey_status, pid_feeder
        FROM   `$tblSummary`
        WHERE  vendor       = ?
          AND  region       = ?
          AND  cluster_name = ?
          AND  survey_status IN $ACTIVE_SUMMARY_STATUSES
        ORDER BY CASE WHEN survey_status = '03. On Progress' THEN 0 ELSE 1 END,
                 survey_time DESC
        LIMIT 1
    ");
    if ($stmtCl) {
        mysqli_stmt_bind_param($stmtCl, 'sss', $vendor, $region, $boundary);
        mysqli_stmt_execute($stmtCl);
        $summaryRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCl)) ?: null;
        mysqli_stmt_close($stmtCl);
    }
}

if (!$summaryRow) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Area ini belum di-assign oleh PM (Closure). Hubungi PM Closure untuk assign Vendor / Tim Ticket terlebih dahulu.',
    ]);
    exit;
}

$closure_id         = $summaryRow['closure_id'];

// ── Detail yang sedang di-unlock (boleh diedit) ───────────
// Hanya baris dengan lock_status = 'unlock' yang boleh di-UPDATE. Baris lain
// tetap terkunci: kalau frontend mengirim tracing_id yang terkunci, submit ditolak.
$detailUnlocked = [];   // tracing_id → row
if ($hasLockStatus) {
    $stmtUnlock = mysqli_prepare($conn_mysql, "
        SELECT tracing_id, tracing_core, image_before, image_after, location
        FROM   `$tblDetail`
        WHERE  closure_id  = ?
          AND  lock_status = 'unlock'
    ");
    if ($stmtUnlock) {
        mysqli_stmt_bind_param($stmtUnlock, 's', $closure_id);
        mysqli_stmt_execute($stmtUnlock);
        $resUnlock = mysqli_stmt_get_result($stmtUnlock);
        while ($r = mysqli_fetch_assoc($resUnlock)) {
            $detailUnlocked[(string)$r['tracing_id']] = $r;
        }
        mysqli_stmt_close($stmtUnlock);
    }
}

// ── Helper: decode & validasi foto data-URL ───────────────
// Return ['bin' => string, 'ext' => 'jpg|png|webp'] atau string pesan error.
function decodeEvidenceImage($dataUrl) {
    if (!is_string($dataUrl) || $dataUrl === '') return 'foto kosong';
    $comma = strpos($dataUrl, ',');
    if ($comma === false || $comma > 64) return 'format foto tidak valid';
    $header = substr($dataUrl, 0, $comma);
    if (!preg_match('#^data:image/(jpeg|png|webp);base64$#i', $header)) return 'format foto harus JPEG/PNG/WEBP';

    $bin = base64_decode(substr($dataUrl, $comma + 1), true);
    if ($bin === false || $bin === '') return 'data foto rusak';
    if (strlen($bin) > CLOSURE_MAX_PHOTO_BYTES) return 'ukuran foto maksimal 10 MB';

    // verifikasi isi file benar-benar gambar (jangan percaya header data-URL)
    $info = @getimagesizefromstring($bin);
    if ($info === false) return 'file bukan gambar valid';
    $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
    if (defined('IMAGETYPE_WEBP')) $map[IMAGETYPE_WEBP] = 'webp';
    if (!isset($map[$info[2]])) return 'tipe gambar tidak didukung';

    return ['bin' => $bin, 'ext' => $map[$info[2]]];
}

// ── Helper: simpan foto ke disk, return path relatif ──────
// Nama file: <closure_id>_<pid_feeder>_<n>.<ext>  (n = urutan, supaya tidak menimpa
// foto closure lain dengan closure_id & pid_feeder yang sama)
function saveEvidenceFile($bin, $ext, $closure_id, $pid_feeder, $kind, array &$savedFiles) {
    $root = realpath(__DIR__ . '/../../');
    if ($root === false) throw new Exception('Project root not found.');

    $relDir = ($kind === 'before') ? CLOSURE_DIR_BEFORE : CLOSURE_DIR_AFTER;
    $dir    = $root . '/' . $relDir;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new Exception('Gagal membuat folder upload: ' . $relDir);
    }

    $pidPart = preg_replace('/[^A-Za-z0-9_-]/', '_', (string)($pid_feeder ?? ''));
    if ($pidPart === '') $pidPart = 'NOPID';
    $base = $closure_id . '_' . $pidPart;

    // cari nomor urut kosong pertama; fopen mode 'x' = gagal jika file sudah ada (aman dari race)
    for ($n = 1; $n <= 9999; $n++) {
        $name = $base . '_' . $n . '.' . $ext;
        $full = $dir . '/' . $name;
        $fh = @fopen($full, 'x');
        if ($fh === false) continue;
        $ok = (fwrite($fh, $bin) === strlen($bin));
        fclose($fh);
        if (!$ok) { @unlink($full); throw new Exception('Gagal menyimpan file foto ' . $kind . '.'); }
        $savedFiles[] = $full;
        return $relDir . '/' . $name;
    }
    throw new Exception('Gagal membuat nama file foto ' . $kind . '.');
}

// ── Validasi ──────────────────────────────────────────────
$errors = [];
if ($region         === '') $errors[] = 'Region is required.';
if ($boundary       === '') $errors[] = 'Cluster name is required.';
if ($cluster_id     === '') $errors[] = 'Cluster ID is required.';
if (count($closure_details) === 0) $errors[] = 'At least 1 Closure row is required.';

// Jawaban surveyor: UI menampilkan "Area Done?" untuk area Partial (03. On Progress)
// dan "Plan Survey" untuk area yang baru di-assign (04. NY Progress). Backend
// menerima keduanya agar tidak gagal saat state UI sedikit tertinggal.
// V2 PERUBAHAN: auto-"Yes" HANYA dipakai bila surveyor TIDAK mengirim jawaban
// eksplisit. Jadi 'No' yang dikirim dengan sengaja tetap menghasilkan
// '03. On Progress', tidak ditimpa menjadi 'Yes' oleh penanda rollback/unlock.
$answer_done     = null;
$answer_explicit = false;
if (in_array($area_done, ['Yes', 'No'], true)) {
    $answer_done     = $area_done;
    $answer_explicit = true;
} elseif (in_array($plan_survey, ['Partial', 'Same Day'], true)) {
    $answer_done     = ($plan_survey === 'Same Day') ? 'Yes' : 'No';
    $answer_explicit = true;
}
// Mode Edit Existing (ada baris unlock): auto "Ya, Finished" hanya bila jawaban kosong.
if (!$answer_explicit && !empty($detailUnlocked)) {
    $answer_done = 'Yes';
}
// Area hasil Roll Back Add New Closure (rollback_status 'approved') atau roll back langsung PM
// ('rollback'), yang sedang '03. On Progress': sama seperti v1, tapi hanya bila jawaban kosong.
if (!$answer_explicit && ($summaryRow['survey_status'] ?? '') === '03. On Progress') {
    $hasRbColSubmit = false;
    if ($resRb = mysqli_query($conn_mysql, "SHOW COLUMNS FROM `$tblSummary` LIKE 'rollback_status'")) {
        $hasRbColSubmit = mysqli_num_rows($resRb) > 0;
        mysqli_free_result($resRb);
    }
    if ($hasRbColSubmit) {
        $stRb = mysqli_prepare($conn_mysql, "SELECT rollback_status FROM `$tblSummary` WHERE closure_id = ? LIMIT 1");
        if ($stRb) {
            mysqli_stmt_bind_param($stRb, 's', $summaryRow['closure_id']);
            mysqli_stmt_execute($stRb);
            $rbRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stRb));
            mysqli_stmt_close($stRb);
            if (in_array(strtolower(trim((string)($rbRow['rollback_status'] ?? ''))), ['approved', 'rollback'], true)) {
                $answer_done = 'Yes';
            }
        }
    }
}
if ($answer_done === null) {
    $errors[] = 'Jawaban survey wajib diisi (Partial/Same Day atau Area Done Yes/No).';
}

// Validasi tiap Closure Detail (+ decode foto sekali di sini; tulis ke disk nanti)
$decoded = [];   // idx → ['before' => [...], 'after' => [...]]
$editFlags = []; // idx → bool (true = UPDATE detail lama yang sudah di-unlock)
$editTracing = []; // idx → tracing_id detail lama
$seenTracing = [];
foreach ($closure_details as $idx => $c) {
    $n = $idx + 1;
    if (!is_array($c)) { $errors[] = "Closure #$n: data tidak valid."; continue; }

    // Baris lama yang diedit (unlock sudah di-approve) ditandai dengan tracing_id.
    $tid = trim((string)($c['tracing_id'] ?? ''));
    // Mode Edit Existing: kalau closure punya baris unlock, surveyor hanya boleh
    // mengedit baris tersebut. Baris baru (tanpa tracing_id) ditolak supaya
    // pembatasan di UI tidak bisa di-bypass lewat API.
    if (!empty($detailUnlocked) && $tid === '') {
        $errors[] = "Closure #$n: area ini sedang mode Edit Existing (rollback). Hanya baris yang di-unlock yang boleh diedit; tambah closure baru tidak diizinkan.";
        continue;
    }
    $isEdit = false;
    if ($tid !== '') {
        if (isset($seenTracing[$tid])) {
            $errors[] = "Closure #$n: detail ganda ($tid).";
            continue;
        }
        if (!isset($detailUnlocked[$tid])) {
            $errors[] = "Closure #$n: detail $tid masih terkunci atau tidak ditemukan. Minta unlock terlebih dahulu.";
            continue;
        }
        $seenTracing[$tid] = true;
        $isEdit = true;
    }
    $editFlags[$idx]  = $isEdit;
    $editTracing[$idx] = $tid;

    $tc = $c['tracing_core'] ?? '';
    if (!preg_match('/^\d+$/', (string)$tc) || (int)$tc < 1) {
        $errors[] = "Closure #$n: Core harus bilangan bulat minimal 1.";
    }

    $lat = $c['latitude']  ?? null;
    $lng = $c['longitude'] ?? null;
    if (!is_numeric($lat) || !is_numeric($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        $errors[] = "Closure #$n: Location belum diambil / tidak valid.";
    }
    $acc = $c['accuracy'] ?? null;
    if ($acc !== null && (!is_numeric($acc) || $acc < 0)) $errors[] = "Closure #$n: akurasi lokasi tidak valid.";

    foreach (['before' => 'evidence_before', 'after' => 'evidence_after'] as $kind => $key) {
        $rawImg = $c[$key] ?? '';
        // Edit detail lama: foto boleh tidak dikirim → pakai path lama.
        if ($isEdit && (string)$rawImg === '') continue;

        $img = decodeEvidenceImage($rawImg);
        if (is_string($img)) $errors[] = "Closure #$n: Evidence " . ucfirst($kind) . " — $img.";
        else                 $decoded[$idx][$kind] = $img;
    }
}
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// total_closure hanya menghitung baris BARU; baris hasil edit tidak menambah qty.
$total_closure = 0;
foreach ($closure_details as $idx => $c) {
    if (empty($editFlags[$idx])) $total_closure++;
}

// ── Tentukan survey_status ────────────────────────────────
// Selesai (Yes / Same Day) → 02. Waiting Approval
// Belum selesai (No / Partial) → 03. On Progress
$survey_status    = ($answer_done === 'Yes') ? '02. Waiting Approval' : '03. On Progress';
$survey_condition = ($survey_status === '02. Waiting Approval') ? 'Same Day' : 'Partial';
$ins_survey_time  = ($survey_status === '02. Waiting Approval')  ? $survey_time : null;

// Aturan survey_time:
//   detail_closure : survey_time = TANGGAL SURVEY tiap closure. Baris baru SELALU diisi waktu
//                    submit (datetime Jakarta), apa pun statusnya (partial / selesai, area baru /
//                    On Progress / rollback). Baris lama TIDAK PERNAH di-update (termasuk baris
//                    unlock yang diedit), sehingga closure yang disurvey hari ini dan besok
//                    tetap punya tanggal masing-masing.
//                    PENGECUALIAN (Edit Existing): baris unlock yang diedit survey_time-nya
//                    diubah menjadi waktu submit ini; baris lain tidak disentuh.
//   summary_closure: setiap submit saat status area SEBELUM submit = '03. On Progress'
//                    → survey_time = waktu submit (WIB), apa pun hasil submit.
//                    Area baru (04. NY Progress / 04. NY Splicing) → aturan lama ($ins_survey_time:
//                    waktu submit bila selesai, NULL bila partial).
$areaStatusBefore = (string)($summaryRow['survey_status'] ?? '');
$isContinuation   = ($areaStatusBefore === '03. On Progress') || !empty($detailUnlocked);
$new_row_survey_time = $survey_time;   // tanggal survey closure baru (detail)
$remark_db        = ($survey_status === '03. On Progress') ? $remark_partial : '';

// $closure_id sudah ditentukan dari baris summary_closure yang di-update.

// ── DB transaction ────────────────────────────────────────
$savedFiles = [];   // untuk cleanup jika rollback
mysqli_begin_transaction($conn_mysql);
try {

    // ── 0. Simpan semua foto baru ke disk (path relatif disimpan ke DB) ──
    $photoPaths = [];   // idx → ['before' => path, 'after' => path]
    foreach ($closure_details as $idx => $c) {
        foreach (['before', 'after'] as $kind) {
            if (!isset($decoded[$idx][$kind])) continue;   // edit tanpa ganti foto
            $photoPaths[$idx][$kind] = saveEvidenceFile(
                $decoded[$idx][$kind]['bin'], $decoded[$idx][$kind]['ext'],
                $closure_id, $pid_feeder, $kind, $savedFiles
            );
        }
    }
    unset($decoded); // lepas memori

    // ── 1. Summary: UPDATE baris yang sudah ada (hasil assign) ──
    //  total_closure diakumulasi, status mengikuti jawaban surveyor.
    // survey_time summary:
    //   - Saat submit status area SUDAH '03. On Progress' → SELALU di-update = waktu submit (WIB),
    //     apa pun hasil submit (tetap 03 atau naik ke 02. Waiting Approval).
    //   - Area baru (bukan lanjutan) → aturan lama: waktu submit bila selesai (02), NULL bila partial.
    //   - Lanjutan lain (mis. hanya karena ada baris unlock, status sebelum submit bukan 03) → tidak disentuh.
    $areaWas03        = ($areaStatusBefore === '03. On Progress');
    $touchSummaryTime = $areaWas03 || !$isContinuation;
    $summaryTimeValue = $areaWas03 ? $survey_time : $ins_survey_time;
    $sumTimeSql = $touchSummaryTime ? 'survey_time = ?,' : '';
    $stmtUpd = mysqli_prepare($conn_mysql, "
        UPDATE `$tblSummary`
           SET survey_status   = ?,
               total_closure   = COALESCE(total_closure, 0) + ?,
               survey_condition = ?,
               $sumTimeSql
               remark_partial  = ?,
               pid_feeder      = COALESCE(NULLIF(TRIM(pid_feeder), ''), ?)
         WHERE closure_id = ?
    ");
    if (!$stmtUpd) throw new Exception('Prepare UPDATE ' . $tblSummary . ' failed: ' . mysqli_error($conn_mysql));
    $sumParams = [$survey_status, $total_closure, $survey_condition];
    $sumTypes  = 'sis';
    if ($touchSummaryTime) { $sumParams[] = $summaryTimeValue; $sumTypes .= 's'; }
    array_push($sumParams, $remark_db, $pid_feeder, $closure_id);
    $sumTypes .= 'sss';
    mysqli_stmt_bind_param($stmtUpd, $sumTypes, ...$sumParams);
    if (!mysqli_stmt_execute($stmtUpd)) throw new Exception('UPDATE ' . $tblSummary . ' failed: ' . mysqli_stmt_error($stmtUpd));
    mysqli_stmt_close($stmtUpd);

    // ── 2a. Nomor urut tracing_id ─────────────────────────────
    //  Format: <pid_feeder>_TRC-001, <pid_feeder>_TRC-002, ... (pid_feeder kosong → TRC-001)
    //  Continuation: lanjut dari nomor terbesar yang sudah ada di closure_id ini
    //  (supaya tracing_id tetap unik per closure_id). Baris summary sudah terkunci oleh
    //  UPDATE di atas, jadi submit bersamaan untuk closure_id yang sama berjalan berurutan.
    $lastTrc = 0;
    $stmtMax = mysqli_prepare($conn_mysql, "
        SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(tracing_id, 'TRC-', -1) AS UNSIGNED)), 0) AS last_no
        FROM   `$tblDetail`
        WHERE  closure_id = ? AND tracing_id LIKE '%TRC-%'
    ");
    if (!$stmtMax) throw new Exception('Prepare MAX tracing_id failed: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stmtMax, 's', $closure_id);
    if (!mysqli_stmt_execute($stmtMax)) throw new Exception('MAX tracing_id failed: ' . mysqli_stmt_error($stmtMax));
    if ($rowMax = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMax))) $lastTrc = (int)$rowMax['last_no'];
    mysqli_stmt_close($stmtMax);
    $trcPrefix = ($pid_feeder !== null && $pid_feeder !== '') ? $pid_feeder . '_' : '';

    // ── 2. Detail: UPDATE baris unlock yang diedit + INSERT baris baru ──
    // Edit closure existing → approval_status dihapus (baris harus di-approve ulang).
    // Kolom dicek dulu; NULL dipakai bila kolom nullable, kalau NOT NULL diisi string kosong.
    $approvalSet = '';
    if ($resCol = mysqli_query($conn_mysql, "SHOW COLUMNS FROM `$tblDetail` LIKE 'approval_status'")) {
        if ($colInfo = mysqli_fetch_assoc($resCol)) {
            $approvalSet = (strtoupper((string)($colInfo['Null'] ?? '')) === 'YES')
                ? ", approval_status = NULL"
                : ", approval_status = ''";
        }
        mysqli_free_result($resCol);
    }

    $stmtEdit = null;
    if ($hasLockStatus) {
        $lockSet = $hasLockRemark
            ? ", lock_status = 'lock', lock_remark = NULL"
            : ", lock_status = 'lock'";
        $stmtEdit = mysqli_prepare($conn_mysql, "
            UPDATE `$tblDetail`
               SET tracing_core = ?, total_point = ?,
                   image_before = ?, image_after = ?, location = ?,
                   survey_status = ?, remark_partial = ?,
                   survey_time = ?
                   $lockSet
                   $approvalSet
             WHERE closure_id = ? AND tracing_id = ? AND lock_status = 'unlock'
        ");
        if (!$stmtEdit) throw new Exception('Prepare UPDATE detail unlock failed: ' . mysqli_error($conn_mysql));
    }

    // Insert: kolom lock hanya dipakai kalau migration sudah dijalankan.
    $insertLockCols = $hasLockStatus ? ', lock_status' . ($hasLockRemark ? ', lock_remark' : '') : '';
    $insertLockPh   = $hasLockStatus ? ', ?' . ($hasLockRemark ? ', ?' : '') : '';
    $insertTypes    = 'ssssssssiissssss' . ($hasLockStatus ? 's' : '') . ($hasLockRemark ? 's' : '');

    $stmtS = mysqli_prepare($conn_mysql, "
        INSERT INTO `$tblDetail`
            (closure_id, cluster_name, cluster_id, fdt_id, pid_feeder,
             vendor, region,
             tracing_id, tracing_core, total_point,
             image_before, image_after, location,
             survey_time,
             survey_status, remark_partial
             $insertLockCols)
        VALUES (?,?,?,?,?, ?,?, ?,?,?, ?,?,?, ?, ?,? $insertLockPh)
    ");
    if (!$stmtS) throw new Exception('Prepare INSERT ' . $tblDetail . ' failed: ' . mysqli_error($conn_mysql));

    foreach ($closure_details as $idx => $c) {
        $tracing_core = (int)$c['tracing_core'];
        $total_point  = (int)ceil($tracing_core / CLOSURE_CORE_PER_POINT);   // 1-12 → 1, 13-24 → 2, dst.
        // format "lat, lng" (7 desimal, titik sebagai pemisah desimal) → langsung bisa
        // ditempel ke Google Maps / dipakai sebagai https://www.google.com/maps?q=<location>
        $location     = number_format((float)$c['latitude'], 7, '.', '') . ', '
                      . number_format((float)$c['longitude'], 7, '.', '');

        // ── Edit baris lama yang sudah di-unlock ──
        if (!empty($editFlags[$idx]) && $stmtEdit) {
            $tid = $editTracing[$idx];
            $old = $detailUnlocked[$tid];
            $image_before = $photoPaths[$idx]['before'] ?? ($old['image_before'] ?? '');
            $image_after  = $photoPaths[$idx]['after']  ?? ($old['image_after']  ?? '');

            mysqli_stmt_bind_param(
                $stmtEdit, 'iissssssss',
                $tracing_core, $total_point,
                $image_before, $image_after, $location,
                $survey_status, $remark_db,
                $new_row_survey_time,          // baris yang diedit: survey_time = waktu submit ini
                $closure_id, $tid
            );
            if (!mysqli_stmt_execute($stmtEdit)) throw new Exception('Update ' . $tblDetail . ' unlocked row failed: ' . mysqli_stmt_error($stmtEdit));
            continue;
        }

        // ── Baris baru ──
        $tracing_id   = $trcPrefix . 'TRC-' . str_pad((string)(++$lastTrc), 3, '0', STR_PAD_LEFT);
        $image_before = $photoPaths[$idx]['before'];
        $image_after  = $photoPaths[$idx]['after'];

        $params = [
            $closure_id, $boundary, $cluster_id, $fdt_id, $pid_feeder,
            $vendor, $region,
            $tracing_id, $tracing_core, $total_point,
            $image_before, $image_after, $location,
            $new_row_survey_time,
            $survey_status, $remark_db,
        ];
        if ($hasLockStatus) {
            $params[] = 'lock';
            if ($hasLockRemark) $params[] = null;
        }
        mysqli_stmt_bind_param($stmtS, $insertTypes, ...$params);
        if (!mysqli_stmt_execute($stmtS)) throw new Exception('Insert ' . $tblDetail . ' row failed: ' . mysqli_stmt_error($stmtS));
    }
    mysqli_stmt_close($stmtS);
    if ($stmtEdit) mysqli_stmt_close($stmtEdit);

    // ── 2b. Summary: total_point = jumlah total_point semua detail closure_id ini ──
    //  Baris lama yang total_point-nya masih NULL dihitung dari tracing_core.
    $stmtTp = mysqli_prepare($conn_mysql, "
        UPDATE `$tblSummary`
           SET total_point = (
                 SELECT COALESCE(SUM(COALESCE(d.total_point, CEIL(d.tracing_core / " . CLOSURE_CORE_PER_POINT . "))), 0)
                 FROM   `$tblDetail` d
                 WHERE  d.closure_id = ?
               )
         WHERE closure_id = ?
    ");
    if (!$stmtTp) throw new Exception('Prepare UPDATE ' . $tblSummary . ' total_point failed: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stmtTp, 'ss', $closure_id, $closure_id);
    if (!mysqli_stmt_execute($stmtTp)) throw new Exception('UPDATE ' . $tblSummary . ' total_point failed: ' . mysqli_stmt_error($stmtTp));
    mysqli_stmt_close($stmtTp);

    // ── 3. Samakan status semua baris detail lama (1 closure_id = 1 status) ──
    //  survey_time baris detail TIDAK diubah di sini (jadi catatan tanggal survey tiap closure).
    $lockResetSql = $hasLockStatus
        ? ($hasLockRemark ? ", lock_status = 'lock', lock_remark = NULL" : ", lock_status = 'lock'")
        : '';
    $stmtU = mysqli_prepare($conn_mysql, "UPDATE `$tblDetail` SET survey_status = ? $lockResetSql WHERE closure_id = ?");
    if (!$stmtU) throw new Exception('Prepare UPDATE ' . $tblDetail . ' failed: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stmtU, 'ss', $survey_status, $closure_id);
    if (!mysqli_stmt_execute($stmtU)) throw new Exception('UPDATE ' . $tblDetail . ' failed: ' . mysqli_stmt_error($stmtU));
    mysqli_stmt_close($stmtU);

    mysqli_commit($conn_mysql);

    echo json_encode([
        'success'   => true,
        'message'   => 'Survey submitted successfully.',
        'survey_id' => $closure_id,
    ]);

} catch (Exception $e) {
    mysqli_rollback($conn_mysql);
    // hapus foto yang sudah terlanjur ditulis agar tidak jadi file yatim
    foreach ($savedFiles as $f) { @unlink($f); }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}