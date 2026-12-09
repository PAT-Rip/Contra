<?php
// ──────────────────────────────────────────────────────────────────────
//  ACTION: submit
//  Receives Work Order data from the frontend (FormData), validates it,
//  auto-generates the wo_id, uploads files, then INSERTs into contra_create_wo.
//
//  wo_id format : WO-(INITIAL)-(3-digit sequence number)
//    Dismantle    → DSM
//    Inisiative   → INS
//    Improvement  → IMP
//    Government   → GOV
//
//  The sequence number is taken from the HIGHEST value between:
//    a) master_nosa.sufix_permit_wo_id (for the related flagging_area_type)
//    b) the numeric suffix of contra_create_wo.wo_id (for the related initial)
//  then incremented by 1.
// ──────────────────────────────────────────────────────────────────────

// ── Jaga agar warning/notice PHP tidak merusak response JSON ──────────
// Tanpa baris ini, satu warning saja (mis. mkdir(): Permission denied
// atau move_uploaded_file(): Unable to move) tercetak DI DEPAN JSON.
// Akibatnya fetch().json() di frontend gagal parse dan user cuma melihat
// "Failed to load resource: ... 500" tanpa pesan error aslinya.
// Semua diagnostik tetap masuk ke error log server.
ini_set('display_errors', '0');
error_reporting(E_ALL);
set_error_handler(function ($errno, $errstr, $errfile = '', $errline = 0) {
    error_log('[submit] PHP warning: ' . $errstr . ' (' . $errfile . ':' . $errline . ')');
    return true; // ditelan -> output tetap JSON yang valid
});

// Error yang blames user (file salah tipe, dll) -> dibalas 422, bukan 500.
class SubmitUserError extends Exception {}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

// ── Identity from session ────────────────────────────────────────
$user_id  = (int)($_SESSION['user_id']  ?? 0);
$username = trim((string)($_SESSION['username'] ?? ''));

// ── Helper: translate a PHP upload error code into a clear message ──
// Distinguishes "no file selected" from "file too large" / other
// upload failures, instead of collapsing everything into
// "file is required".
function uploadErrorMessage(string $label, ?array $fileArr, bool $required = true): ?string {
    // No entry at all in $_FILES for this field, or user didn't pick a file
    if (empty($fileArr) || ($fileArr['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $required ? "$label file is required." : null;
    }
    $code = $fileArr['error'];
    if ($code === UPLOAD_ERR_OK) {
        return null; // no error
    }
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
            $maxUpload = ini_get('upload_max_filesize');
            return "$label file is too large (exceeds server limit of {$maxUpload}). Please upload a smaller file or contact admin to increase the limit.";
        case UPLOAD_ERR_FORM_SIZE:
            return "$label file is too large (exceeds the maximum size allowed by the form).";
        case UPLOAD_ERR_PARTIAL:
            return "$label file was only partially uploaded. Please try uploading it again.";
        case UPLOAD_ERR_NO_TMP_DIR:
            return "$label file could not be uploaded: server is missing a temporary folder. Please contact admin.";
        case UPLOAD_ERR_CANT_WRITE:
            return "$label file could not be saved to disk. Please contact admin.";
        case UPLOAD_ERR_EXTENSION:
            return "$label file upload was blocked by a server extension. Please contact admin.";
        default:
            return "$label file failed to upload (error code $code). Please try again.";
    }
}

// Checks total request size against post_max_size. When post_max_size is
// exceeded, PHP silently empties $_POST and $_FILES, which would otherwise
// surface as confusing "X is required" errors for every field.
function checkPostSizeExceeded(): ?string {
    $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > 0 && empty($_POST) && empty($_FILES)) {
        $postMax = ini_get('post_max_size');
        return "Upload failed: total submitted data (files + fields) exceeds the server limit of {$postMax}. Please reduce file sizes and try again.";
    }
    return null;
}

// ── Check whether the whole request was rejected due to post_max_size ──
if ($postSizeError = checkPostSizeExceeded()) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $postSizeError]);
    exit;
}

// ── Read fields from FormData ─────────────────────────────────────
$project_name        = trim($_POST['project_name']        ?? '');
$project_id          = trim($_POST['project_id']          ?? '');
$project_type        = strtoupper(trim($_POST['project_type'] ?? ''));
$flagging_area_type  = trim($_POST['flagging_area_type']  ?? '');
$node_id             = trim($_POST['node_id']              ?? '');
$olt_id              = trim($_POST['olt_id']               ?? '');
$input_id            = trim($_POST['input_id']             ?? '');
$city                = trim($_POST['city']                 ?? '');
$region              = trim($_POST['region']                ?? '');
$vendor_type         = trim($_POST['vendor_type']          ?? '');
$vendor              = trim($_POST['assign_vendor']          ?? '');
if ($vendor_type === 'SJUT') {
    $vendor = null;
}
$timeline_finish     = trim($_POST['timeline_finish']      ?? '');
$request_by          = trim($_POST['request_by']            ?? '');
$email               = trim($_POST['email']                  ?? '');
$remarks             = trim($_POST['remarks']                ?? '');
$hp_active_hfc       = trim($_POST['hp_active_hfc']          ?? '');
$project_category    = trim($_POST['project_category']        ?? '');
$decarbonization     = trim($_POST['decarbonization']         ?? '');
$ticket_req_dismantle = trim($_POST['ticket_req_dismantle']   ?? '');
$fishbone_type        = trim($_POST['fishbone_type']          ?? '');
$start_point          = trim($_POST['start_point']            ?? '');
$end_point            = trim($_POST['end_point']              ?? '');
$site_id              = trim($_POST['site_id']                ?? '');
// Cable Type boleh lebih dari 1 (dikirim sebagai cable_type[]; string tunggal tetap diterima
// supaya wo_page_bc.php tetap jalan). Disimpan di kolom cable_type dipisah ", ".
$cable_types_in = $_POST['cable_type'] ?? [];
if (!is_array($cable_types_in)) $cable_types_in = [$cable_types_in];
$cable_types_in = array_values(array_unique(array_filter(array_map(function ($v) {
    return trim((string)$v);
}, $cable_types_in), function ($v) { return $v !== ''; })));
$cable_lenght         = trim($_POST['cable_lenght']           ?? '');

// Project Type B / C tidak punya input Flagging Area Type. Form-nya identik dengan
// Improvement, jadi di server nilainya di-set 'Improvement' (override apa pun yang
// dikirim client) supaya wo_id (WO-IMP-xxx), pivot, dan validasi tetap konsisten.
$PT_CONFIG_ONLY = true; require __DIR__ . '/project_type_modal.php'; unset($PT_CONFIG_ONLY);   // ambil $PT_OPTIONS & $CABLE_TYPES
$validProjectTypes = ['A', 'B', 'C'];
// Yang disimpan ke kolom project_type = NAMA project (dari $PT_OPTIONS di project_type_modal.php),
// bukan kode A/B/C. Kode A/B/C hanya dipakai untuk logika di bawah.
$project_type_label = $PT_OPTIONS[$project_type]['label'] ?? '';
if (in_array($project_type, ['B', 'C'], true)) {
    $flagging_area_type = 'Improvement';
}
// Project OLT & AGG: OLT ID & Input ID wajib (kecuali Flagging Area Dismantle). Selain itu → NULL.
$isOltAgg = stripos($project_type_label, 'OLT') !== false;

$isDismantle = (strtolower($flagging_area_type) === 'dismantle');
if ($isDismantle && $node_id !== '') {
    $project_name = 'DSM - ' . $node_id;
}
$noVendorTypes = ['dismantle', 'improvement', 'inisiative'];
$isNoVendor = in_array(strtolower($flagging_area_type), $noVendorTypes);

if ($isNoVendor) {
    $vendor_type = null;
    $vendor = null;
}

// ── Required-field validation ─────────────────────────────────────
$errors = [];
if (!in_array($project_type, $validProjectTypes, true)) $errors[] = 'Project Type is required (A, B, or C).';
if ($flagging_area_type === '') $errors[] = 'Flagging Area Type is required.';

// Cable Type & Plan Cable Length: wajib untuk Project A (Relocation & Dismantle) selain
// Flagging Area Dismantle, dan untuk Project B (Network Resiliency). Project C → tidak dipakai (NULL).
$needsCable = in_array($project_type, ['A', 'B'], true) && !$isDismantle;
if ($needsCable) {
    if (empty($cable_types_in)) {
        $errors[] = 'Cable Type is required.';
    } else {
        foreach ($cable_types_in as $ct) {
            if (!in_array($ct, $CABLE_TYPES, true)) { $errors[] = 'Invalid Cable Type value.'; break; }
        }
    }
    if ($cable_lenght === '' || !ctype_digit($cable_lenght) || (int)$cable_lenght < 1) {
        $errors[] = 'Plan Cable Length must be a whole number greater than 0.';
    }
}
$cable_type_val   = ($needsCable && !empty($cable_types_in)) ? implode(', ', $cable_types_in) : null;
$cable_lenght_val = $needsCable ? (int)$cable_lenght : null;

$isGovernment = (strtolower($flagging_area_type) === 'government');
// Fishbone berlaku untuk Project Type A dengan Flagging Area Government / Improvement / Inisiative.
// Project B/C otomatis di-set 'Improvement' di atas, tapi form-nya tidak punya Fishbone -> dikecualikan.
$isFishbone = ($project_type === 'A' && in_array(strtolower($flagging_area_type), ['government', 'improvement', 'inisiative'], true));
// Surat Penunjukkan (file_apjatel) hanya berlaku bila Government + vendor Apjatel,
// dan bersifat WAJIB (file harus dikirim, kalau tidak -> error 422).
$needsApjatelLetter = $isGovernment && $vendor_type === 'Apjatel';

if (!$isDismantle && $project_name === '') $errors[] = 'Project Name is required.';
if ($isOltAgg && !$isDismantle) {
    if ($olt_id   === '') $errors[] = 'OLT ID is required.';
    if ($input_id === '') $errors[] = 'Input ID is required.';
}
$olt_id_val   = ($isOltAgg && !$isDismantle) ? $olt_id   : null;
$input_id_val = ($isOltAgg && !$isDismantle) ? $input_id : null;
if ($isDismantle && $node_id === '') $errors[] = 'Node ID is required for Flagging Area Type Dismantle.';
if ($city           === '') $errors[] = 'City is required.';

// City wajib dipilih dari daftar resmi (region_map.php). Region selalu dihitung
// di server sehingga tidak bisa kosong / basi walau request dikirim manual.
require_once __DIR__ . '/region_map.php';
if ($city !== '') {
    $cityKey = strtoupper(trim(preg_replace('/\s+/u', ' ', $city)));
    if (!isset($REGION_CITY_MAP[$cityKey])) {
        $errors[] = 'City must be selected from the list.';
    } else {
        $city   = $cityKey;
        $region = $REGION_CITY_MAP[$cityKey];
    }
}
if (!$isNoVendor && $vendor_type === '') $errors[] = 'Vendor type is required.';
if (!$isNoVendor && $vendor_type === 'Apjatel' && $vendor === '') $errors[] = 'Vendor is required for Apjatel.';
if ($timeline_finish === '') $errors[] = 'Plan Finish is required.';
if ($request_by      === '') $errors[] = 'Created By is required.';
if ($email           === '') {
    $errors[] = 'Email is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email format.';
}
$needsHpActiveHfc = $isDismantle && $project_category !== '0 Subs Active HFC';
if ($needsHpActiveHfc && $hp_active_hfc === '') {
    $errors[] = 'HP Active HFC is required.';
} elseif ($needsHpActiveHfc && !ctype_digit($hp_active_hfc)) {
    $errors[] = 'HP Active HFC must be a whole number.';
}
if ($isDismantle && ($msg = uploadErrorMessage('ABD', $_FILES['file_abd_cmld'] ?? null))) {
    $errors[] = $msg;
}
// KMZ: wajib utk Government / Improvement / Inisiative (non-Dismantle).
// Surat Government: wajib hanya bila Government + Fishbone Type = Backbone;
// untuk Fishbone Type lain (Feeder/Access) cukup KMZ, Surat Government opsional/diabaikan.
if (!$isDismantle && ($msg = uploadErrorMessage('KMZ', $_FILES['file_kmz'] ?? null, true))) {
    $errors[] = $msg;
}
// Detail Pekerjaan: wajib hanya untuk Project Type B (Network Resiliency).
$needsJobDetails = ($project_type === 'B');
if ($needsJobDetails && ($msg = uploadErrorMessage('Detail Pekerjaan', $_FILES['file_job_details'] ?? null, true))) {
    $errors[] = $msg;
}
$needsSuratGovernment = $isGovernment && $fishbone_type === 'Backbone';
if ($isGovernment && ($msg = uploadErrorMessage('Surat Government', $_FILES['file_surat_government'] ?? null, $needsSuratGovernment))) {
    $errors[] = $msg;
}
if ($needsApjatelLetter && ($msg = uploadErrorMessage('Surat Penunjukkan', $_FILES['file_apjatel'] ?? null, true))) {
    $errors[] = $msg;
}
$validProjectCategories = ['0 Subs Active HFC', 'Aging Threshold 13+ Month', 'Request by CH'];
if ($isDismantle && $project_category === '') {
    $errors[] = 'Project Category is required.';
} elseif ($isDismantle && !in_array($project_category, $validProjectCategories, true)) {
    $errors[] = 'Invalid Project Category value.';
}
$validDecarbonization = ['Yes', 'No'];
if ($isDismantle && $decarbonization === '') {
    $errors[] = 'Decarbonization area is required.';
} elseif ($isDismantle && !in_array($decarbonization, $validDecarbonization, true)) {
    $errors[] = 'Invalid Decarbonization value.';
}
if ($isDismantle && $project_category === 'Request by CH' && ($msg = uploadErrorMessage('CH Request Document', $_FILES['file_ch_request'] ?? null))) {
    $errors[] = $msg;
}
if ($needsHpActiveHfc && ($msg = uploadErrorMessage('List Customer Active', $_FILES['file_list_cust_act'] ?? null))) {
    $errors[] = $msg;
}
// List HPA is required for ALL Dismantle project categories, including "0 Subs Active HFC"
if ($isDismantle && ($msg = uploadErrorMessage('List HPA', $_FILES['file_list_hpa'] ?? null))) {
    $errors[] = $msg;
}

// ── Fishbone — berlaku untuk Project A dengan Flagging Area Government / Improvement / Inisiative ──
// Backbone / Feeder → Start Point & End Point wajib; Access → Site ID wajib.
$validFishboneTypes = ['Backbone', 'Feeder', 'Access'];
if ($isFishbone) {
    if ($fishbone_type === '') {
        $errors[] = 'Fishbone Type is required.';
    } elseif (!in_array($fishbone_type, $validFishboneTypes, true)) {
        $errors[] = 'Invalid Fishbone Type value.';
    } elseif ($fishbone_type === 'Access') {
        if ($site_id === '') {
            $errors[] = 'Site ID is required for Fishbone Type Access.';
        } else {
            // Cek duplikat Site ID (abaikan baris Rejected, sama seperti check_site_id)
            $dupStmt = mysqli_prepare($conn_mysql, "SELECT 1 FROM contra_create_wo WHERE site_id = ? AND (status_approval IS NULL OR status_approval <> 'Rejected') LIMIT 1");
            if ($dupStmt) {
                mysqli_stmt_bind_param($dupStmt, 's', $site_id);
                mysqli_stmt_execute($dupStmt);
                mysqli_stmt_store_result($dupStmt);
                if (mysqli_stmt_num_rows($dupStmt) > 0) {
                    $errors[] = 'Site ID ini sudah ada.';
                }
                mysqli_stmt_close($dupStmt);
            }
        }
        $start_point = null;
        $end_point   = null;
    } else { // Backbone / Feeder
        if ($start_point === '') $errors[] = 'Start Point is required.';
        if ($end_point   === '') $errors[] = 'End Point is required.';
        $site_id = null;
    }
} else {
    $fishbone_type = null;
    $start_point   = null;
    $end_point     = null;
    $site_id       = null;
}

// Ekstensi file dicek DI SINI (sebelum transaksi DB & sebelum file
// dipindahkan) supaya file yang salah tipe dibalas 422, bukan 500.
// Keep in sync dengan atribut `accept` pada input file di wo_page.php.
$ALLOWED_EXTS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip', 'rar', 'kmz'];
$FILE_LABELS = [
    'file_abd_cmld'          => 'ABD',
    'file_boq'               => 'BOQ',
    'file_kmz'               => 'KMZ',
    'file_surat_government'  => 'Surat Government',
    'file_apjatel'           => 'Surat Penunjukkan',
    'file_ch_request'        => 'CH Request Document',
    'file_list_cust_act'     => 'List Customer Active',
    'file_list_hpa'          => 'List HPA',
    'file_job_details'       => 'Detail Pekerjaan',
    'file_apd'               => 'APD',
];
foreach ($FILE_LABELS as $fileKey => $label) {
    $f = $_FILES[$fileKey] ?? null;
    if (empty($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
    $ext = strtolower(pathinfo((string)($f['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, $ALLOWED_EXTS, true)) {
        $errors[] = "File type .$ext is not allowed for $label. Allowed types: " . implode(', ', $ALLOWED_EXTS) . '.';
    }
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// ── Duplicate Node ID check (only relevant for Dismantle) ──────────
if ($isDismantle && $node_id !== '') {
    $dupStmt = mysqli_prepare($conn_mysql, "SELECT 1 FROM contra_create_wo WHERE node_id = ? AND (status_approval IS NULL OR status_approval <> 'Rejected') LIMIT 1");
    if ($dupStmt) {
        mysqli_stmt_bind_param($dupStmt, 's', $node_id);
        mysqli_stmt_execute($dupStmt);
        mysqli_stmt_store_result($dupStmt);
        if (mysqli_stmt_num_rows($dupStmt) > 0) {
            mysqli_stmt_close($dupStmt);
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Node ID ini sudah ada.']);
            exit;
        }
        mysqli_stmt_close($dupStmt);
    }
}

// ── Mapping flagging_area_type → wo_id initial ──────────────────────
$initialMap = [
    'dismantle'   => 'DSM',
    'inisiative'  => 'INS',
    'initiative'  => 'INS',
    'improvement' => 'IMP',
    'government'  => 'GOV',
];
$mapKey  = strtolower($flagging_area_type);
$initial = $initialMap[$mapKey] ?? strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $flagging_area_type), 0, 3));

$input_date = date('Y-m-d');

// ── Upload directory ────────────────────────────────────────────────
$uploadDir = __DIR__ . '/../../uploads/wo/';
if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
    error_log('[submit] gagal membuat upload dir: ' . $uploadDir);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: upload folder tidak tersedia. Silakan hubungi admin.']);
    exit;
}
if (!is_writable($uploadDir)) {
    error_log('[submit] upload dir tidak writable: ' . $uploadDir);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: upload folder tidak bisa ditulis. Silakan hubungi admin.']);
    exit;
}

mysqli_begin_transaction($conn_mysql);
try {
    // ── 1. Highest sequence number from master_nosa.sufix_permit_wo_id ──
    $maxFromMaster = 0;
    $stmt1 = mysqli_prepare($conn_mysql, "
        SELECT sufix_permit_wo_id
        FROM   master_nosa
        WHERE  flagging_area_type = ?
          AND  sufix_permit_wo_id IS NOT NULL AND sufix_permit_wo_id <> ''
    ");
    if (!$stmt1) throw new Exception('Failed to prepare master_nosa lookup: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stmt1, 's', $flagging_area_type);
    mysqli_stmt_execute($stmt1);
    $res1 = mysqli_stmt_get_result($stmt1);
    while ($row1 = mysqli_fetch_assoc($res1)) {
        $num = (int) preg_replace('/\D/', '', $row1['sufix_permit_wo_id']);
        if ($num > $maxFromMaster) $maxFromMaster = $num;
    }
    mysqli_stmt_close($stmt1);

    // ── 2. Highest sequence number from contra_create_wo (MySQL) ───────
    $maxFromWo = 0;
    $prefix    = 'WO-' . $initial . '-';
    $likePattern = $prefix . '%';
    $stmt2 = mysqli_prepare($conn_mysql, "
        SELECT wo_id
        FROM   contra_create_wo
        WHERE  wo_id LIKE ?
    ");
    if (!$stmt2) throw new Exception('Failed to prepare contra_create_wo lookup: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param($stmt2, 's', $likePattern);
    mysqli_stmt_execute($stmt2);
    $res2 = mysqli_stmt_get_result($stmt2);
    while ($row2 = mysqli_fetch_assoc($res2)) {
        $suffix = substr($row2['wo_id'], strlen($prefix));
        $num    = (int) preg_replace('/\D/', '', $suffix);
        if ($num > $maxFromWo) $maxFromWo = $num;
    }
    mysqli_stmt_close($stmt2);

    // ── 3. Tentukan nomor urut baru & susun wo_id ─────────────────────
    $nextSeq = max($maxFromMaster, $maxFromWo) + 1;
    $wo_id   = 'WO-' . $initial . '-' . str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);

    // ── 4. Upload file ────────────────────────────────────────────────
    function uploadWoFile($fileKey, $wo_id, $uploadDir) {
        if (empty($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $ext = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
        // Keep in sync with the `accept` attribute on the file inputs in wo_page.php
        $safeExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip', 'rar', 'kmz'];
        if (!in_array($ext, $safeExts, true)) {
            throw new SubmitUserError(
                "File type .$ext is not allowed for $fileKey. Allowed types: " . implode(', ', $safeExts) . '.'
            );
        }
        $newName = $wo_id . '_' . $fileKey . '.' . $ext;
        $dest = $uploadDir . $newName;
        // '@' + set_error_handler di atas menjaga warning tidak mencemari
        // JSON; di sini kegagalannya dilempar jadi exception agar user
        // dapat pesan yang jelas.
        if (!@move_uploaded_file($_FILES[$fileKey]['tmp_name'], $dest)) {
            throw new Exception('Failed to upload file: ' . $fileKey
                . ' (periksa hak tulis folder ' . $uploadDir . ' dan batas upload di php.ini)');
        }
        return 'uploads/wo/' . $newName;
    }

    $fileAbdCmld = uploadWoFile('file_abd_cmld', $wo_id, $uploadDir);
    $fileBoq     = uploadWoFile('file_boq', $wo_id, $uploadDir);
    $fileKmz     = uploadWoFile('file_kmz', $wo_id, $uploadDir);
    $fileSurat   = uploadWoFile('file_surat_government', $wo_id, $uploadDir);
    // Hasil: uploads/wo/{wo_id}_file_apjatel.{ext} -> disimpan di kolom file_apjatel
    $fileApjatel = $needsApjatelLetter ? uploadWoFile('file_apjatel', $wo_id, $uploadDir) : null;
    $fileChReq   = uploadWoFile('file_ch_request', $wo_id, $uploadDir);
    $fileCustAct = uploadWoFile('file_list_cust_act', $wo_id, $uploadDir);
    $fileHpa     = uploadWoFile('file_list_hpa', $wo_id, $uploadDir);
    // Hasil: uploads/wo/{wo_id}_file_job_details.{ext} -> kolom file_job_details (hanya Project B)
    $fileJobDetails = $needsJobDetails ? uploadWoFile('file_job_details', $wo_id, $uploadDir) : null;
    // APD: opsional, hanya Flagging Area Improvement -> kolom file_apd
    $fileApd = (strtolower($flagging_area_type) === 'improvement') ? uploadWoFile('file_apd', $wo_id, $uploadDir) : null;

    // ── 5. INSERT ke contra_create_wo (MySQL) ────────────────────────
    $status_approval = 'Waiting for Approval';
    $hp_active_hfc_val = $isDismantle ? (int)$hp_active_hfc : null;
    $decarbonization_val = $isDismantle ? $decarbonization : null;
    $stmt3 = mysqli_prepare($conn_mysql, "
        INSERT INTO contra_create_wo
            (wo_id, project_name, project_id, project_type, flagging_area_type, fishbone_type,
             start_point, end_point, site_id, node_id, city, region,
             vendor_type, assign_vendor, timeline_finish, request_by, email, remarks,
             file_abd_cmld, file_boq, file_kmz, file_surat_government,
             input_date, status_approval, hp_active_hfc, category, file_request_ch,
             ticket_req_dismantle, file_list_cust_act, file_list_hpa, file_apjatel,
             decarbonization, cable_type, cable_lenght, file_job_details, olt_id, input_id, file_apd)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");
    if (!$stmt3) throw new Exception('Failed to prepare MySQL insert: ' . mysqli_error($conn_mysql));
    mysqli_stmt_bind_param(
        $stmt3,
        'ssssssssssssssssssssssssssssssssssssss',
        $wo_id, $project_name, $project_id, $project_type_label, $flagging_area_type, $fishbone_type,
        $start_point, $end_point, $site_id, $node_id, $city, $region,
        $vendor_type, $vendor, $timeline_finish, $request_by, $email, $remarks,
        $fileAbdCmld, $fileBoq, $fileKmz, $fileSurat,
        $input_date, $status_approval, $hp_active_hfc_val, $project_category, $fileChReq,
        $ticket_req_dismantle, $fileCustAct, $fileHpa, $fileApjatel, $decarbonization_val,
        $cable_type_val, $cable_lenght_val, $fileJobDetails, $olt_id_val, $input_id_val, $fileApd
    );
    if (!mysqli_stmt_execute($stmt3)) throw new Exception('MySQL insert failed: ' . mysqli_stmt_error($stmt3));
    mysqli_stmt_close($stmt3);

    // ── 5. Selesai — commit transaksi MySQL ─────────────────────────
    mysqli_commit($conn_mysql);

    $response = [
        'success'    => true,
        'message'    => 'Work Order created successfully.',
        'wo_id'      => $wo_id,
        'input_date' => $input_date,
    ];

    echo json_encode($response);

} catch (SubmitUserError $e) {
    // salah input user -> bukan error server
    mysqli_rollback($conn_mysql);
    error_log('[submit] validation/upload ditolak: ' . $e->getMessage());
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    // Throwable (bukan hanya Exception) supaya error fatal PHP 8 seperti
    // TypeError / Error ikut tertangkap dan tetap dibalas JSON.
    mysqli_rollback($conn_mysql);
    error_log('[submit] fatal: ' . get_class($e) . ': ' . $e->getMessage()
        . ' di ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}