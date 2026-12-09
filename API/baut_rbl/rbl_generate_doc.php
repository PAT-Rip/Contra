<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (RBL)') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

$body         = json_decode(file_get_contents('php://input'), true);
$cluster_id   = trim($body['cluster_id']   ?? '');
$fdt_id       = trim($body['fdt_id']       ?? '');
$pid          = trim($body['pid']          ?? '');
$lines        = $body['lines']             ?? [];
$creator      = trim($body['creator']      ?? '');
$vendor       = $_SESSION['vendor'];
$username     = $_SESSION['username'];

// ── Parameter khusus FD ───────────────────────────────────────────────────
$fd_mode      = !empty($body['fd_mode']);          // true jika dari alur FD
$fd_type      = trim($body['fd_type']      ?? ''); // 'tb1' | 'tb2' | 'both'
$fd_core_used = (int)($body['fd_core_used'] ?? 0);
$fd_core_rows = $body['fd_core_rows']      ?? [];  // [{label, wavelength}, ...]
$fd_tables    = $body['fd_tables']         ?? [];  // {tb1:[...], tb2:[...]}

// ── Validasi: FD mode tidak wajib lines, LM wajib lines ──────────────────
if (!$cluster_id || !$fdt_id || !$pid) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
    exit;
}
if (!$fd_mode && empty($lines)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data lines tidak boleh kosong.']);
    exit;
}
if ($fd_mode && (!$fd_type || $fd_core_used < 1 || empty($fd_core_rows))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data FD tidak lengkap.']);
    exit;
}

$pic_value = mb_convert_case(trim($creator) ?: '-', MB_CASE_TITLE, 'UTF-8');

$stmt = mysqli_prepare($conn_mysql, "
    SELECT r.cluster_id, r.fdt_id, m.olt_id, m.node_id, m.sufix_permit, r.city, r.region, r.contractor_lm, r.contractor_feeder,
           r.pid_lm, r.pid_feeder, r.hp_final, r.number, r.status_doc_atp_lm, r.status_doc_atp_fd, r.baut_lm, r.baut_fd
    FROM rbl_bast r
    LEFT JOIN master_rbl m ON m.cluster_id = r.cluster_id
    WHERE r.cluster_id = ? AND r.fdt_id = ? AND (r.pid_lm = ? OR r.pid_feeder = ?)
      AND (r.contractor_lm = ? OR r.contractor_feeder = ?)
    LIMIT 1
");

$params = [$cluster_id, $fdt_id, $pid, $pid, $vendor, $vendor];
$types  = 'ssssss';
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Data project tidak ditemukan.']);
    exit;
}

$contractor_lm     = trim($row['contractor_lm']     ?? '');
$contractor_feeder = trim($row['contractor_feeder'] ?? '');
$vendor_lc         = strtolower($vendor);

// ── Branch detection (sama persis dengan rbl_check_cluster & rbl_get_options) ─
// BRANCH A : vendor = contractor_lm  DAN  vendor = contractor_feeder (same vendor)
// BRANCH B : vendor = contractor_lm  saja  (feeder berbeda / kosong)
// BRANCH C : vendor = contractor_feeder saja  (lm berbeda / kosong)
$is_same_vendor = $vendor_lc === strtolower($contractor_lm)
    && $vendor_lc === strtolower($contractor_feeder);
$is_lm_vendor   = !$is_same_vendor
    && $vendor_lc === strtolower($contractor_lm);
$is_fd_vendor   = !$is_same_vendor
    && $vendor_lc === strtolower($contractor_feeder);

if (!$is_same_vendor && !$is_lm_vendor && !$is_fd_vendor) {
    echo json_encode(['success' => false, 'message' => 'Vendor tidak cocok dengan contractor.']);
    exit;
}

// Tampilan contractor di nomor BAUT (gunakan vendor user login)
$contractor_display = $vendor;

// ── Pilih template ────────────────────────────────────────────────────────────
// Branch A (same vendor) → template_baut_lm (vendor handle keduanya)
// Branch B (hanya LM)    → template_baut_lm
// Branch C (hanya FD)    → template_baut_fd
if ($is_same_vendor || $is_lm_vendor) {
    $template_path = __DIR__ . '/../../data/template_baut_lm.docx';
} else {
    $template_path = __DIR__ . '/../../data/template_baut_fd.docx';
}

// ── Kategori BAUT ────────────────────────────────────────────────────────────
// Branch A (same vendor) → 'LM & FD'  |  Branch B (LM only) → 'LM'  |  Branch C (FD only) → 'FD'
if ($is_same_vendor) {
    $category = 'LM & FD';
} elseif ($is_lm_vendor) {
    $category = 'LM';
} else {
    $category = 'FD';
}

// ── Nomor BAUT ────────────────────────────────────────────────────────────────
$romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
$bulan  = $romawi[(int) date('n')];
$tahun  = date('Y');

// Re-download: jika baut sudah pernah di-generate untuk branch ini, pakai nomor lama.
// Validasi format: no_baut_full wajib diawali angka dan mengandung /RBL-LN(
// Jika isi DB tidak valid (misal hanya angka urut), abaikan dan generate ulang.
$existing_no_baut = $is_fd_vendor
    ? trim($row['baut_fd'] ?? '')
    : trim($row['baut_lm'] ?? '');

$existing_is_valid = !empty($existing_no_baut)
    && preg_match('/^\d+\/RBL-LN\(/', $existing_no_baut);

if ($existing_is_valid) {
    $no_baut_full = $existing_no_baut;
    $no_baut_num  = (int) explode('/', $existing_no_baut)[0];
} else {
    // ── Tentukan tabel baut_list sesuai branch ────────────────────────────────
    // Branch A & B (LM / same vendor) → contra_rbl_baut_list_lm
    // Branch C (FD only)              → contra_rbl_baut_list_fd
    $baut_list_table = ($is_same_vendor || $is_lm_vendor)
        ? 'contra_rbl_baut_list_lm'
        : 'contra_rbl_baut_list_fd';

    $no_baut_num     = 0;
    $is_empty_number = true; // akan di-update setelah pengecekan

    // ── STEP 1: Cek rbl_bast.number untuk cluster_id + fdt_id ini ────────────
    $rbl_number = $row['number'] ?? '';
    $rbl_num_valid = ($rbl_number !== '' && $rbl_number !== null
        && (int)$rbl_number > 0);

    // ── STEP 2: Cek contra_rbl_baut_list_{lm|fd}.number untuk cluster_id ─────
    $chk = mysqli_prepare(
        $conn_mysql,
        "SELECT number FROM {$baut_list_table} WHERE cluster_id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($chk, 's', $cluster_id);
    mysqli_stmt_execute($chk);
    $chk_row       = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
    mysqli_stmt_close($chk);
    $list_number   = trim($chk_row['number'] ?? '');
    $list_num_valid = (!empty($list_number) && (int)$list_number > 0);

    // ── STEP 3: Gunakan nilai yang ada (salah satu atau keduanya valid) ───────
    if ($rbl_num_valid || $list_num_valid) {
        // Pakai nilai yang ada; jika keduanya ada, ambil yang lebih besar
        $val_rbl  = $rbl_num_valid  ? (int)$rbl_number  : 0;
        $val_list = $list_num_valid ? (int)$list_number  : 0;
        $no_baut_num     = max($val_rbl, $val_list);
        $is_empty_number = !$rbl_num_valid; // rbl_bast.number masih kosong jika hanya list yang ada
    } else {
        // ── STEP 4: Keduanya kosong/NULL → ambil MAX dari kedua tabel + 1 ────
        mysqli_begin_transaction($conn_mysql);
        try {
            // Lock kedua tabel sekaligus untuk menghindari race condition
            $lock_res = mysqli_query(
                $conn_mysql,
                "SELECT GREATEST(
                    COALESCE((SELECT MAX(CAST(number AS UNSIGNED)) FROM rbl_bast FOR UPDATE), 0),
                    COALESCE((SELECT MAX(CAST(number AS UNSIGNED)) FROM {$baut_list_table} FOR UPDATE), 0)
                 ) AS max_no"
            );
            $lrow        = mysqli_fetch_assoc($lock_res);
            $no_baut_num = ((int)($lrow['max_no'] ?? 0)) + 1;
            mysqli_commit($conn_mysql);
        } catch (Exception $e) {
            mysqli_rollback($conn_mysql);
            echo json_encode(['success' => false, 'message' => 'Gagal generate no BAUT: ' . $e->getMessage()]);
            exit;
        }
        $is_empty_number = true; // rbl_bast.number belum diisi
    }

    // ── STEP 5: Simpan nomor urut ke rbl_bast jika belum ada ─────────────────
    if ($is_empty_number) {
        $upd_num = mysqli_prepare(
            $conn_mysql,
            "UPDATE rbl_bast SET number = ?
             WHERE cluster_id = ? AND fdt_id = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($upd_num, 'iss', $no_baut_num, $cluster_id, $fdt_id);
        mysqli_stmt_execute($upd_num);
        mysqli_stmt_close($upd_num);
    }

    $no_baut_full = "{$no_baut_num}/RBL-LN({$fdt_id})/ATP/{$contractor_display}/{$bulan}/{$tahun}";
}

// ── Simpan no_baut ke kolom yang sesuai branch ────────────────────────────────
if ($is_same_vendor) {
    // Branch A: isi baut_lm DAN baut_fd, filter by pid_lm (pid sudah validated)
    $upd = mysqli_prepare(
        $conn_mysql,
        "UPDATE rbl_bast SET baut_lm = ?, baut_fd = ?
         WHERE cluster_id = ? AND fdt_id = ? AND pid_lm = ?
           AND contractor_lm = ? AND contractor_feeder = ? LIMIT 1"
    );
    mysqli_stmt_bind_param(
        $upd,
        'sssssss',
        $no_baut_full,
        $no_baut_full,
        $cluster_id,
        $fdt_id,
        $pid,
        $vendor,
        $vendor
    );
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);
} elseif ($is_lm_vendor) {
    // Branch B: isi baut_lm saja
    $upd = mysqli_prepare(
        $conn_mysql,
        "UPDATE rbl_bast SET baut_lm = ?
         WHERE cluster_id = ? AND fdt_id = ? AND pid_lm = ? AND contractor_lm = ? LIMIT 1"
    );
    mysqli_stmt_bind_param(
        $upd,
        'sssss',
        $no_baut_full,
        $cluster_id,
        $fdt_id,
        $pid,
        $vendor
    );
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);
} else {
    // Branch C: isi baut_fd saja
    $upd = mysqli_prepare(
        $conn_mysql,
        "UPDATE rbl_bast SET baut_fd = ?
         WHERE cluster_id = ? AND fdt_id = ? AND pid_feeder = ? AND contractor_feeder = ? LIMIT 1"
    );
    mysqli_stmt_bind_param(
        $upd,
        'sssss',
        $no_baut_full,
        $cluster_id,
        $fdt_id,
        $pid,
        $vendor
    );
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);
}

$company_map    = [
    'QN' => 'PT. QUANTUM NUSATAMA',
    'KLJ' => 'PT. KUBAYAN LESTARI JAYA',
    'NJS' => 'PT. NISCALA JARINGAN SOLUSI',
    'MIS' => 'PT. MORASHA INTI SHABIRA',
    'HUAWEI' => 'PT. HUAWEI TECH INVESTMENT',
    'BMLM' => 'PT. BINTANG MARAGA LINTAS MEDIA',
    'RPS' => 'PT. RIZKI PRIMA SAKTI',
    'SMT' => 'PT. SOLUSI MITRA TAMA',
    'TMT' => 'PT. TRIJAYA MAJU TOTALINDO',
    'MPS' => 'PT. MERBAU PRIMA SAKTI',
    'ZTE' => 'PT. ZTE INDONESIA',
    'GBS' => 'PT. GARUDA BAKTI SEJAHTERA',
    'KESA' => 'PT. KHARISMA ELSYADAI SUKSES ABADI',
    'TPN' => 'PT. TRITUNAS PUTRA NUSANTARA',
    'SOBAT' => 'PT. Sobat Bangun Telco'
];
$pd_vendor_map  = [
    'KLJ' => 'Agus Purnomo',
    'NJS' => 'Sadiman',
    'MIS' => 'Riyan Chandra',
    'HUAWEI' => 'Satriya Utama Sunarto',
    'BMLM' => 'Bambang Koswara',
    'RPS' => 'Herman Hidayat',
    'SMT' => 'Hendra Istiono',
    'TMT' => 'Dicky Dermawan',
    'MPS' => 'Vincent',
    'ZTE' => 'Tommy Simamora',
    'GBS' => 'Gerit L',
    'KESA' => 'Deni Yakub',
    'TPN' => 'Rio Anggriawan',
    'SOBAT' => 'Alfian Nurrohman'
];
$pic_region_map = [
    'Jabo' => 'Rizki Catur Sasongko',
    'Jawa Barat' => 'Mario S Tantono',
    'Jawa Timur' => 'Arnold Victor Marihot'
];

$region = mb_convert_case(trim($row['region'] ?? ''), MB_CASE_TITLE, 'UTF-8');

// Gunakan contractor sesuai branch untuk lookup pd_vendor & company
$active_contractor = $is_fd_vendor ? $contractor_feeder : $contractor_lm;

if (trim($active_contractor) === 'QN') {
    if ($region === 'Jabo') {
        $pd_vendor = 'Katryna Diah Puspita';
    } elseif ($region === 'Jawa Timur') {
        $pd_vendor = 'Velia Mary';
    } elseif ($region === 'Jawa Barat') {
        $pd_vendor = 'Ajid Supriatna';
    } else {
        $pd_vendor = '-';
    }
} else {
    $pd_vendor = $pd_vendor_map[trim($active_contractor)] ?? '-';
}
$pic_region = $pic_region_map[$region] ?? '-';

$company = $company_map[trim($active_contractor)] ?? $active_contractor;

// ── Hitung total revision (COUNT - 1, minimum 0) ──────────────────────────────
// Tabel sesuai branch: FD → contra_rbl_baut_list_fd, LM/same → contra_rbl_baut_list_lm
$rev_table = ($is_fd_vendor) ? 'contra_rbl_baut_list_fd' : 'contra_rbl_baut_list_lm';
$rev_stmt  = mysqli_prepare(
    $conn_mysql,
    "SELECT COUNT(*) AS cnt FROM {$rev_table} WHERE cluster_id = ?"
);
mysqli_stmt_bind_param($rev_stmt, 's', $cluster_id);
mysqli_stmt_execute($rev_stmt);
$rev_count            = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($rev_stmt))['cnt'] ?? 0);
mysqli_stmt_close($rev_stmt);
$total_revision_count = max(0, $rev_count - 1);
$total_revision_label = $total_revision_count > 0
    ? "Total Revisi : {$total_revision_count}"
    : '';

$bulan_id = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
$hari_id  = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
$now      = new DateTime();
$day_id   = $hari_id[$now->format('l')] ?? $now->format('l');
$day_en   = $now->format('l');
$date_num = $now->format('j');
$month_id = $bulan_id[(int)$now->format('n')];
$month_en = $now->format('F');
$year     = $now->format('Y');

$total_hp = 0;
$total_fat = 0;
foreach ($lines as $line) {
    foreach ($line['fats'] ?? [] as $fat) {
        $total_hp  += (int)($fat['hp'] ?? 0);
        $total_fat++;
    }
}

$groups = [];
foreach ($lines as $line) {
    $rows   = [$line['label'] . "\t:"];
    foreach ($line['fats'] ?? [] as $fat) {
        $rows[] = $fat['fat'] . "\t:\t" . ($fat['hp'] ?? 0) . " HP";
    }
    $groups[] = implode("\n", $rows);
}

$cells = ['', '', '', ''];
$col   = 0;
foreach ($groups as $group) {
    if ($cells[$col] !== '') $cells[$col] .= "\n\n";
    $cells[$col] .= $group;
    $col = ($col + 1) % 4;
}

// ── Build FD optical table rows (hanya untuk branch FD) ─────────────────
$fd_tb1_rows = [];
$fd_tb2_rows = [];
if ($fd_mode && $is_fd_vendor) {

    // Untuk both: fd_tables bisa mengandung tb1_core_rows & tb2_core_rows terpisah
    $fd_tb1_core_rows = $fd_tables['tb1_core_rows'] ?? $fd_core_rows;
    $fd_tb2_core_rows = $fd_tables['tb2_core_rows'] ?? $fd_core_rows;

    $build_fd_rows = function (array $tables_data, string $key, array $core_rows_for_table): array {
        $out = [];
        $tbl = $tables_data[$key] ?? [];
        foreach ($core_rows_for_table as $i => $cr) {
            $r = $tbl[$i] ?? [];
            // Label dari frontend: "C1 1310 nm" — ambil hanya bagian core-nya (C1, C2, dst)
            $raw_label = $cr['label'] ?? ('C' . ($i + 1));
            // Strip wavelength suffix: ambil token pertama sebelum spasi (misal "C1")
            $core_only = explode(' ', trim($raw_label))[0];
            $out[] = [
                'no'           => $core_only,
                'wavelength'   => $cr['wavelength'] ?? '',   // hanya angka: "1310" atau "1550"
                'span_length'  => $r['span_length'] ?? '',
                'total_loss'   => $r['total_loss']  ?? '',
                'splice_point' => $r['splice_point'] ?? '',
            ];
        }
        return $out;
    };

    if (in_array($fd_type, ['tb1', 'both'])) {
        $fd_tb1_rows = $build_fd_rows($fd_tables, 'tb1', $fd_tb1_core_rows);
    }
    if (in_array($fd_type, ['tb2', 'both'])) {
        $fd_tb2_rows = $build_fd_rows($fd_tables, 'tb2', $fd_tb2_core_rows);
    }
}

// \$template_path sudah di-set di blok branch detection di atas
if (!file_exists($template_path)) {
    echo json_encode(['success' => false, 'message' => 'Template tidak ditemukan.']);
    exit;
}

$tmp_path = sys_get_temp_dir() . '/rbl_baut_' . uniqid() . '.docx';

try {
    $tpl = new TemplateProcessor($template_path);
    $tpl->setValue('Permit',     $row['sufix_permit']  ?? '-');
    $tpl->setValue('Cluster',    $row['cluster_id']   ?? '-');
    $tpl->setValue('FDT',       $row['fdt_id']        ?? '-');
    $tpl->setValue('Node',      $row['node_id']       ?? '-');
    $tpl->setValue('OLT',       $row['olt_id']        ?? '-');
    $tpl->setValue('City',      $row['city']          ?? '-');
    $tpl->setValue('Region',    $row['region']        ?? '-');
    $tpl->setValue('Vendor',    $vendor);
    $tpl->setValue('BAUT',      $no_baut_full);
    $tpl->setValue('PID_LM',    $row['pid_lm']        ?? '-');
    $tpl->setValue('PID_FD',    $row['pid_feeder']    ?? '-');
    $tpl->setValue('FAT',       (string)$total_fat);
    $tpl->setValue('HP',        (string)$row['hp_final']);
    // Tanggal — sesuai case placeholder di template_baut_lm.doc
    $tpl->setValue('day',       $day_id);        // ${day}   → hari Indonesia
    $tpl->setValue('day_en',    $day_en);         // ${day_en} → hari Inggris
    $tpl->setValue('date',      $date_num);       // ${date}  → tanggal
    $tpl->setValue('month',     $month_id);       // ${month} → bulan Indonesia
    $tpl->setValue('month_en',  $month_en);       // ${month_en} → bulan Inggris
    $tpl->setValue('year',      $year);           // ${year}
    // Jaga backward-compat jika ada template lama pakai uppercase
    $tpl->setValue('DAY',       $day_id);
    $tpl->setValue('DAY_en',    $day_en);
    $tpl->setValue('DATE',      $date_num);
    $tpl->setValue('MONTH',     $month_id);
    $tpl->setValue('MONTH_en',  $month_en);
    $tpl->setValue('YEAR',      $year);

    $tpl->setValue('PIC',        $pic_value);
    $tpl->setValue('PD_VENDOR',  $pd_vendor);
    $tpl->setValue('PIC_Region', $pic_region);   // ${PIC_Region}
    $tpl->setValue('PIC_REGION', $pic_region);   // backward-compat
    $tpl->setValue('Company',    $company);      // ${Company}
    $tpl->setValue('COMPANY',    $company);      // backward-compat
    $tpl->setValue('Created',   mb_convert_case($username, MB_CASE_TITLE, 'UTF-8'));
    $tpl->setValue('LINE_COL_1', $cells[0]);
    $tpl->setValue('LINE_COL_2', $cells[1]);
    $tpl->setValue('LINE_COL_3', $cells[2]);
    $tpl->setValue('LINE_COL_4', $cells[3]);
    $tpl->setValue('total_revision', $total_revision_label);

    // ── FD-specific placeholders (hanya untuk template_baut_fd) ─────────────
    if ($fd_mode && $is_fd_vendor) {

        // ── PID_FD (override agar ambil dari pid_feeder bukan pid_lm) ──────
        $tpl->setValue('PID_FD', $row['pid_feeder'] ?? '-');

        // ── Tanggal (case-sensitive sesuai placeholder di template_baut_fd) ──
        $tpl->setValue('Day',      $day_id);    // ${Day}      → hari Indonesia
        $tpl->setValue('Date',     $date_num);  // ${Date}     → tanggal
        $tpl->setValue('Month',    $month_id);  // ${Month}    → bulan Indonesia
        $tpl->setValue('Year',     $year);      // ${Year}     → tahun
        $tpl->setValue('Day_en',   $day_en);    // ${Day_en}   → hari Inggris
        $tpl->setValue('Month_en', $month_en);  // ${Month_en} → bulan Inggris

        // ── Company & PD_Vendor (sesuai branch FD) ───────────────────────────
        $tpl->setValue('Company',   $company);   // ${Company}   → dari $company_map
        $tpl->setValue('PD_Vendor', $pd_vendor); // ${PD_Vendor} → dari $pd_vendor_map

        // ── Judul tabel sesuai pilihan user ──────────────────────────────────
        // Judul & sentinel langsung sesuai fd_type (tidak ada double setValue)
        $tb1_title_map = [
            'tb1'  => '1. Panjang Tarikan Kabel Baru',
            'tb2'  => '##DELETE_TB1_TITLE##',   // akan dihapus via XML
            'both' => '1. Panjang Tarikan Kabel Baru',
        ];
        $tb2_title_map = [
            'tb1'  => '##DELETE_TB2_TITLE##',   // akan dihapus via XML
            'tb2'  => '1. Existing (End to End)',
            'both' => '2. Panjang Total Tarikan Kabel Baru + Existing (End To End)',
        ];
        $tb1_hide_map = [
            'tb1'  => '',
            'tb2'  => '##DELETE_TB1##',
            'both' => '',
        ];
        $tb2_hide_map = [
            'tb1'  => '##DELETE_TB2##',
            'tb2'  => '',
            'both' => '',
        ];

        $tpl->setValue('tb1_tittle', $tb1_title_map[$fd_type] ?? '');
        $tpl->setValue('tb2_tittle', $tb2_title_map[$fd_type] ?? '');
        $tpl->setValue('tb1_hide',   $tb1_hide_map[$fd_type]  ?? '');
        $tpl->setValue('tb2_hide',   $tb2_hide_map[$fd_type]  ?? '');

        // ── Tabel tb1: cloneRow lalu isi placeholder per baris ───────────────
        // ${tb1_no} diisi hanya dengan label core (C1, C2, ...) — wavelength di kolom terpisah ${tb1_wv}
        if (!empty($fd_tb1_rows)) {
            $count_tb1 = count($fd_tb1_rows);
            if ($count_tb1 > 1) {
                $tpl->cloneRow('tb1_no', $count_tb1);
            }
            foreach ($fd_tb1_rows as $idx => $r) {
                $n = $idx + 1;
                $tpl->setValue("tb1_no#{$n}",  $r['no']);                              // "C1", "C2", dst
                $tpl->setValue("tb1_wv#{$n}",  $r['wavelength'] . ' nm');             // "1310 nm" atau "1550 nm"
                $tpl->setValue("tb1_sl#{$n}",  $r['span_length'] . ' km');            // e.g. "12.500 km"
                $tpl->setValue("tb1_tl#{$n}",  $r['total_loss']  . ' dB/km');         // e.g. "0.350 dB/km"
                $tpl->setValue("tb1_sop#{$n}", $r['splice_point']);                    // angka, tanpa unit
            }
        } else {
            // Kosongkan placeholder row tunggal agar tidak ada sisa teks
            try {
                $tpl->cloneRow('tb1_no', 0);
            } catch (Exception $e) { /* skip */
            }
        }

        // ── Tabel tb2: cloneRow lalu isi placeholder per baris ───────────────
        if (!empty($fd_tb2_rows)) {
            $count_tb2 = count($fd_tb2_rows);
            if ($count_tb2 > 1) {
                $tpl->cloneRow('tb2_no', $count_tb2);
            }
            foreach ($fd_tb2_rows as $idx => $r) {
                $n = $idx + 1;
                $tpl->setValue("tb2_no#{$n}",  $r['no']);                              // "C1", "C2", dst
                $tpl->setValue("tb2_wv#{$n}",  $r['wavelength'] . ' nm');             // "1310 nm" atau "1550 nm"
                $tpl->setValue("tb2_sl#{$n}",  $r['span_length'] . ' km');            // e.g. "12.500 km"
                $tpl->setValue("tb2_tl#{$n}",  $r['total_loss']  . ' dB/km');         // e.g. "0.350 dB/km"
                $tpl->setValue("tb2_sop#{$n}", $r['splice_point']);                    // angka, tanpa unit
            }
        } else {
            try {
                $tpl->cloneRow('tb2_no', 0);
            } catch (Exception $e) { /* skip */
            }
        }

        // Sentinel sudah di-set langsung di tb1_hide_map / tb2_hide_map di atas.
    }

    $tpl->saveAs($tmp_path);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Gagal proses template: ' . $e->getMessage()]);
    exit;
}

if (class_exists('ZipArchive')) {
    try {
        $zip = new ZipArchive();
        if ($zip->open($tmp_path) === true) {
            $xml = $zip->getFromName('word/document.xml');
            if ($xml) {

                // ── Hapus blok judul + tabel berdasarkan sentinel di tb_hide ────
                // Struktur template_baut_fd.docx:
                //   <w:p>..${tb1_tittle}..</w:p>       ← judul tb1
                //   <w:tbl>
                //     <w:tr>..No.${tb1_hide}..</w:tr>  ← header row (berisi sentinel)
                //     <w:tr>..${tb1_no}..</w:tr>        ← data rows
                //   </w:tbl>
                //   <w:p/>  (spacer kosong)
                //   <w:p>..${tb2_tittle}..</w:p>       ← judul tb2
                //   <w:tbl>
                //     <w:tr>..No.${tb2_hide}..</w:tr>  ← header row
                //   </w:tbl>
                //
                // Strategi 2-langkah per sentinel:
                //   1. Hapus <w:tbl> yang header row-nya mengandung sentinel
                //   2. Hapus <w:p> judul (termasuk spacer kosong) yang ada sebelum bekas tabel tersebut
                //      → deteksi via sentinel judul (##DELETE_TBx_TITLE##)
                $xml_work = $xml;

                // ── Hapus blok judul + tabel berdasarkan sentinel di DALAM header row tabel ──
                // Anchor: ##DELETE_TBx## ada di header row tabel (placeholder tb1_hide / tb2_hide).
                // Strategi:
                //   1. Cari sentinel ##DELETE_TBx## → temukan <w:tbl> yang menampungnya
                //   2. Hapus seluruh <w:tbl>...</w:tbl>
                //   3. Mundur dari posisi tabel, hapus <w:p> yang merupakan judul
                //      (mengandung ##DELETE_TBx_TITLE##) dan spacer kosong di atasnya
                $tbl_sentinels = [
                    '##DELETE_TB1##',
                    '##DELETE_TB2##',
                ];

                foreach ($tbl_sentinels as $sentinel) {
                    if (strpos($xml_work, $sentinel) === false) continue;

                    $sentinel_pos = strpos($xml_work, $sentinel);

                    // 1. Temukan <w:tbl> pembuka yang mengandung sentinel ini
                    $tbl_start = strrpos(substr($xml_work, 0, $sentinel_pos), '<w:tbl');
                    if ($tbl_start === false) continue;

                    // 2. Temukan </w:tbl> penutupnya
                    $tbl_end = strpos($xml_work, '</w:tbl>', $sentinel_pos);
                    if ($tbl_end === false) continue;
                    $tbl_end += strlen('</w:tbl>');

                    // 3. Pisahkan XML menjadi bagian sebelum dan sesudah tabel
                    $before_tbl = substr($xml_work, 0, $tbl_start);
                    $after_tbl  = substr($xml_work, $tbl_end);

                    // 4. Mundur dari $tbl_start: hapus <w:p> judul (berisi sentinel title)
                    //    dan <w:p> spacer kosong (tanpa teks) yang ada tepat sebelum tabel
                    while (true) {
                        $last_p_end = strrpos($before_tbl, '</w:p>');
                        if ($last_p_end === false) break;
                        $last_p_end_pos = $last_p_end + strlen('</w:p>');

                        $search_substr  = substr($before_tbl, 0, $last_p_end_pos);
                        $open_with_attr = strrpos($search_substr, '<w:p ');
                        $open_plain     = strrpos($search_substr, '<w:p>');
                        if ($open_with_attr === false && $open_plain === false) break;
                        $last_p_start = max(
                            ($open_with_attr !== false ? $open_with_attr : -1),
                            ($open_plain     !== false ? $open_plain     : -1)
                        );

                        $para_content = substr($before_tbl, $last_p_start, $last_p_end_pos - $last_p_start);

                        // Hapus jika paragraf adalah sentinel judul ATAU spacer kosong (tanpa <w:t>)
                        $is_title_sentinel = (strpos($para_content, '##DELETE_TB1_TITLE##') !== false
                            || strpos($para_content, '##DELETE_TB2_TITLE##') !== false);
                        $has_real_text     = (bool) preg_match('/<w:t[^>]*>[^<]+<\/w:t>/', $para_content);

                        if ($is_title_sentinel || !$has_real_text) {
                            $before_tbl = substr($before_tbl, 0, $last_p_start);
                        } else {
                            break; // ada konten nyata → berhenti
                        }
                    }

                    $xml_work = $before_tbl . $after_tbl;
                }

                $xml = $xml_work;

                // ── Normalisasi font: semua font → Axiata Book ──────────────────
                $font_attrs = ['w:ascii', 'w:hAnsi', 'w:eastAsia', 'w:cs'];
                foreach ($font_attrs as $attr) {
                    // Ganti semua nilai font selain Axiata Book
                    $xml = preg_replace(
                        '/' . preg_quote($attr, '/') . '="(?!Axiata Book)[^"]*"/',
                        $attr . '="Axiata Book"',
                        $xml
                    );
                }

                $max_lines = 0;
                foreach ($cells as $c) {
                    $lc = $c === '' ? 0 : count(explode("\n", $c));
                    if ($lc > $max_lines) $max_lines = $lc;
                }
                if ($max_lines <= 15)     $sz = 16;
                elseif ($max_lines <= 20) $sz = 14;
                elseif ($max_lines <= 25) $sz = 12;
                else                      $sz = 10;

                $new_rpr   = '<w:rPr><w:rFonts w:ascii="Axiata Book" w:hAnsi="Axiata Book" w:cs="Axiata Book"/><w:sz w:val="' . $sz . '"/><w:szCs w:val="' . $sz . '"/></w:rPr>';
                $tab_stops = '<w:tabs><w:tab w:val="left" w:pos="1400"/><w:tab w:val="right" w:pos="2100"/></w:tabs>';
                $ppr       = '<w:pPr>' . $tab_stops . '<w:rPr><w:rFonts w:ascii="Axiata Book" w:hAnsi="Axiata Book" w:cs="Axiata Book"/><w:sz w:val="' . $sz . '"/><w:szCs w:val="' . $sz . '"/></w:rPr></w:pPr>';

                $line_labels = array_column($lines, 'label');

                $build_para = function (string $text) use ($new_rpr, $ppr): string {
                    $parts = explode("\t", $text);
                    $runs  = '';
                    foreach ($parts as $i => $part) {
                        $esc = htmlspecialchars($part, ENT_XML1, 'UTF-8');
                        if ($esc !== '') $runs .= "<w:r>{$new_rpr}<w:t xml:space=\"preserve\">{$esc}</w:t></w:r>";
                        if ($i < count($parts) - 1) $runs .= "<w:r>{$new_rpr}<w:tab/></w:r>";
                    }
                    return '<w:p>' . $ppr . $runs . '</w:p>';
                };

                $xml = preg_replace_callback(
                    '/(<w:tc>)(.*?)(<\/w:tc>)/s',
                    function ($m) use ($new_rpr, $line_labels, $build_para, $cells) {
                        $inner = $m[2];
                        $is_line_col = false;
                        foreach ($line_labels as $lbl) {
                            if (strpos($inner, $lbl) !== false) {
                                $is_line_col = true;
                                break;
                            }
                        }
                        if (!$is_line_col) return $m[0];

                        preg_match('/(<w:tcPr>.*?<\/w:tcPr>)/s', $inner, $tm);
                        $tcpr = $tm[0] ?? '';
                        if (strpos($tcpr, '<w:noWrap/>') === false) {
                            $tcpr = $tcpr !== '' ? str_replace('<w:tcPr>', '<w:tcPr><w:noWrap/>', $tcpr) : '<w:tcPr><w:noWrap/></w:tcPr>';
                        }

                        $matched = null;
                        foreach ($cells as $cc) {
                            if ($cc !== '' && strpos($inner, explode("\n", $cc)[0]) !== false) {
                                $matched = $cc;
                                break;
                            }
                        }
                        if ($matched === null) return $m[0];

                        $paras = '';
                        foreach (explode("\n", $matched) as $lt) {
                            $paras .= trim($lt) === '' ? '<w:p><w:pPr><w:spacing w:after="0"/></w:pPr></w:p>' : $build_para($lt);
                        }
                        return '<w:tc>' . $tcpr . $paras . '</w:tc>';
                    },
                    $xml
                );

                $zip->addFromString('word/document.xml', $xml);
            }
            $zip->close();
        }
    } catch (Exception $e) {
        error_log('DOCX post-process error: ' . $e->getMessage());
    }
}

if (!file_exists($tmp_path)) {
    echo json_encode(['success' => false, 'message' => 'Gagal membuat file dokumen.']);
    exit;
}
$docx_base64 = base64_encode(file_get_contents($tmp_path));
$safe_baut   = preg_replace('/[\/\\\\:*?"<>|]/', '-', $no_baut_full);
$filename    = "{$safe_baut}_{$vendor}_{$username}.docx";

// ── Simpan file ke penyimpanan server: <root>/data/baut_rbl/
$save_dir = __DIR__ . '/../../data/baut_rbl';
if (!is_dir($save_dir)) {
    mkdir($save_dir, 0755, true);
}
$save_path = $save_dir . '/' . $filename;
if (!copy($tmp_path, $save_path)) {
    error_log("Gagal menyimpan file BAUT RBL ke: {$save_path}");
}

unlink($tmp_path);

$total_lines = count($lines);
$created_at  = date('Y-m-d');

// ── Cek apakah cluster_id sudah ada di tabel yang sesuai ──────────────────
if ($is_fd_vendor) {
    $chk = mysqli_prepare(
        $conn_mysql,
        "SELECT no_baut, create_by, created FROM contra_rbl_baut_list_fd WHERE cluster_id = ? LIMIT 1"
    );
} else {
    $chk = mysqli_prepare(
        $conn_mysql,
        "SELECT no_baut, create_by, created FROM contra_rbl_baut_list_lm WHERE cluster_id = ? LIMIT 1"
    );
}
mysqli_stmt_bind_param($chk, 's', $cluster_id);
mysqli_stmt_execute($chk);
$chk_row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
mysqli_stmt_close($chk);

if ($chk_row) {
    // cluster_id sudah ada — kembalikan response khusus agar frontend tampilkan pop up
    $tabel_label = $is_fd_vendor ? 'FD' : 'LM';
    echo json_encode([
        'success'          => false,
        'duplicate_baut'   => true,
        'message'          => "No BAUT ({$tabel_label}) sudah dibuat.",
        'existing_no_baut' => $chk_row['no_baut'],
        'existing_by'      => $chk_row['create_by'],
        'existing_date'    => $chk_row['created'],
    ]);
    mysqli_close($conn_mysql);
    exit;
}

// ── Guard: pastikan no_baut_full selalu dalam format lengkap sebelum insert ──
// Jika karena alasan apapun $no_baut_full tidak valid, tolak proses insert.
if (!preg_match('/^\d+\/RBL-LN\(/', $no_baut_full)) {
    echo json_encode(['success' => false, 'message' => 'Format no BAUT tidak valid, insert dibatalkan.']);
    mysqli_close($conn_mysql);
    exit;
}

// ── Insert ke tabel yang sesuai berdasarkan branch (hanya jika belum ada) ─
if ($is_fd_vendor) {
    // Branch C (FD) → contra_rbl_baut_list_fd
    $hp_final_fd    = (int)($row['hp_final'] ?? 0);
    $cluster_id_fd  = trim($row['cluster_id'] ?? $cluster_id);

    $ins = mysqli_prepare(
        $conn_mysql,
        "INSERT INTO contra_rbl_baut_list_fd
            (cluster_id, fdt_id, vendor, number, no_baut, created, create_by, total_core_used, total_hp)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $params = [
        $cluster_id_fd,
        $fdt_id,
        $vendor,
        $no_baut_num,
        $no_baut_full,
        $created_at,
        $username,
        $fd_core_used,
        $hp_final_fd,
    ];
    $types = 'sssssssii';
    mysqli_stmt_bind_param($ins, $types, ...$params);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);
} else {
    // Branch A (same vendor / LM & FD) atau Branch B (LM only) → contra_rbl_baut_list_lm
    $ins = mysqli_prepare(
        $conn_mysql,
        "INSERT INTO contra_rbl_baut_list_lm
            (cluster_id, fdt_id, vendor, number, no_baut, created, create_by, total_lines, total_fat, total_hp)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $params = [
        $cluster_id,
        $fdt_id,
        $contractor_display,
        $no_baut_num,
        $no_baut_full,
        $created_at,
        $username,
        $total_lines,
        $total_fat,
        $total_hp,
    ];
    $types = 'sssssssiii';
    mysqli_stmt_bind_param($ins, $types, ...$params);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);
}

echo json_encode([
    'success'      => true,
    'message'      => 'Dokumen berhasil dibuat.',
    'no_baut_full' => $no_baut_full,
    'filename'     => $filename,
    'docx_base64'  => $docx_base64,
]);

mysqli_close($conn_mysql);
