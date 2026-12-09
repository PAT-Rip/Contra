<?php
// ──────────────────────────────────────────────────────────────────────────────
//  API Generate Revision Document BAUT — RBL
//  POST /API/baut_rbl/rbl_generate_revision_doc.php
//
//  Perbedaan dari rbl_generate_doc.php:
//  - no_baut diambil dari tabel lama (TIDAK di-generate ulang)
//  - Kolom no_baut, created, vendor, number, cluster_id, fdt_id dipertahankan dari data lama
//  - INSERT row baru ke contra_rbl_baut_list_lm ATAU contra_rbl_baut_list_fd
//    sesuai field 'source' yang dikirim frontend ('lm' | 'fd')
//  - revision_date = tanggal hari ini
//  - Template: source='lm' → template_baut_lm.docx | source='fd' → template_baut_fd.docx
// ──────────────────────────────────────────────────────────────────────────────
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'], 'BAUT (RBL)')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

// ── Read JSON body ────────────────────────────────────────────────────────────
$body       = json_decode(file_get_contents('php://input'), true);
$cluster_id = trim($body['cluster_id'] ?? '');
$fdt_id     = trim($body['fdt_id']     ?? '');
$pid        = trim($body['pid']        ?? '');
$lines      = $body['lines']           ?? [];
$creator    = trim($body['creator']    ?? '');
$source     = trim($body['source']     ?? 'lm');   // 'lm' | 'fd'
$vendor     = $_SESSION['vendor'];
$username   = $_SESSION['username'];

// ── Parameter khusus FD ───────────────────────────────────────────────────────
$fd_mode      = !empty($body['fd_mode']);
$fd_type      = trim($body['fd_type']      ?? '');
$fd_core_used = (int)($body['fd_core_used'] ?? 0);
$fd_core_rows = $body['fd_core_rows']      ?? [];
$fd_tables    = $body['fd_tables']         ?? [];

// ── Validasi input ────────────────────────────────────────────────────────────
if (!$cluster_id || !$fdt_id || !$pid) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
    exit;
}
// LM wajib ada lines; FD tidak wajib (pakai optical tables)
if (!$fd_mode && empty($lines)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data lines tidak boleh kosong untuk revisi LM.']);
    exit;
}
if ($fd_mode && (!$fd_type || $fd_core_used < 1 || empty($fd_core_rows))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data FD tidak lengkap.']);
    exit;
}

$is_fd = ($source === 'fd');
$pic_value = mb_convert_case(trim($creator) ?: '-', MB_CASE_TITLE, 'UTF-8');

// ── Ambil data project dari rbl_bast ─────────────────────────────────────────
$stmt = mysqli_prepare($conn_mysql, "
    SELECT
        b.cluster_id, b.fdt_id, b.pid_lm, b.pid_feeder,
        b.contractor_lm, b.contractor_feeder,
        b.city, b.region, b.hp_final, b.number,
        m.sufix_permit, m.olt_id, m.node_id
    FROM rbl_bast b
    LEFT JOIN master_rbl m ON m.cluster_id = b.cluster_id
    WHERE b.cluster_id = ? AND b.fdt_id = ?
      AND (b.pid_lm = ? OR b.pid_feeder = ?)
      AND (b.contractor_lm = ? OR b.contractor_feeder = ?)
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, 'ssssss', $cluster_id, $fdt_id, $pid, $pid, $vendor, $vendor);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Data project tidak ditemukan.']);
    exit;
}

// ── Ambil data lama dari tabel baut_list yang sesuai source ──────────────────
$baut_table = $is_fd ? 'contra_rbl_baut_list_fd' : 'contra_rbl_baut_list_lm';

$old_stmt = mysqli_prepare($conn_mysql, "
    SELECT no_baut, created AS original_created, create_by AS original_create_by, number
    FROM {$baut_table}
    WHERE cluster_id = ?
    ORDER BY CASE WHEN revision_date IS NOT NULL THEN revision_date ELSE created END DESC
    LIMIT 1
");
mysqli_stmt_bind_param($old_stmt, 's', $cluster_id);
mysqli_stmt_execute($old_stmt);
$old_row = mysqli_fetch_assoc(mysqli_stmt_get_result($old_stmt));
mysqli_stmt_close($old_stmt);

if (!$old_row || empty($old_row['no_baut'])) {
    echo json_encode(['success' => false, 'message' => 'No BAUT belum ada di sistem. Gunakan Create BAUT terlebih dahulu.']);
    exit;
}

$no_baut_full      = trim($old_row['no_baut']);
$original_created  = $old_row['original_created'];
$original_create_by = $old_row['original_create_by'];
$baut_number       = $old_row['number'];
$revision_date = date('Y-m-d H:i:s');

$active_contractor = $is_fd
    ? trim($row['contractor_feeder'] ?? $vendor)
    : trim($row['contractor_lm']     ?? $vendor);

// ── Hitung total revision (COUNT - 1, minimum 0) ──────────────────────────────
// Tabel sesuai source: FD → contra_rbl_baut_list_fd, LM → contra_rbl_baut_list_lm
$rev_table  = $is_fd ? 'contra_rbl_baut_list_fd' : 'contra_rbl_baut_list_lm';
$rev_stmt   = mysqli_prepare($conn_mysql,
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

// ── Hitung total HP & FAT (LM) ───────────────────────────────────────────────
$total_hp = 0; $total_fat = 0; $total_lines = 0;
if (!$is_fd) {
    foreach ($lines as $line) {
        foreach ($line['fats'] ?? [] as $fat) {
            $total_hp  += (int)($fat['hp'] ?? 0);
            $total_fat++;
        }
    }
    $total_lines = count($lines);
} else {
    // FD: total_hp dari hp_final, total_core_used dari input
    $total_hp = (int)($row['hp_final'] ?? 0);
}

// ── INSERT row baru ke tabel yang sesuai (revision_date = hari ini) ───────────
if ($is_fd) {
    // contra_rbl_baut_list_fd
    $ins = mysqli_prepare($conn_mysql,
        "INSERT INTO contra_rbl_baut_list_fd
         (cluster_id, fdt_id, vendor, number, no_baut, created, revision_date, create_by, total_core_used, total_hp)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($ins, 'sssssssiii',
        $cluster_id,
        $fdt_id,
        $active_contractor,
        $baut_number,
        $no_baut_full,
        $original_created,
        $revision_date,
        mb_convert_case($original_create_by ?? $username, MB_CASE_TITLE, 'UTF-8'),
        $fd_core_used,
        $total_hp
    );
} else {
    // contra_rbl_baut_list_lm
    $ins = mysqli_prepare($conn_mysql,
        "INSERT INTO contra_rbl_baut_list_lm
         (cluster_id, fdt_id, vendor, number, no_baut, created, revision_date, create_by, total_lines, total_fat, total_hp)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($ins, 'sssssssiii' . 'i',
        $cluster_id,
        $fdt_id,
        $active_contractor,
        $baut_number,
        $no_baut_full,
        $original_created,
        $revision_date,
        mb_convert_case($original_create_by ?? $username, MB_CASE_TITLE, 'UTF-8'),
        $total_lines,
        $total_fat,
        $total_hp
    );
}

$ins->execute();
if ($ins->error) {
    echo json_encode(['success' => false, 'message' => 'Insert gagal: ' . $ins->error]);
    exit;
}
mysqli_stmt_close($ins);

// ── Mappings ──────────────────────────────────────────────────────────────────
$company_map = [
    'QN'     => 'PT. QUANTUM NUSATAMA',
    'KLJ'    => 'PT. KUBAYAN LESTARI JAYA',
    'NJS'    => 'PT. NISCALA JARINGAN SOLUSI',
    'MIS'    => 'PT. MORASHA INTI SHABIRA',
    'HUAWEI' => 'PT. HUAWEI TECH INVESTMENT',
    'BMLM'   => 'PT. BINTANG MARAGA LINTAS MEDIA',
    'RPS'    => 'PT. RIZKI PRIMA SAKTI',
    'SMT'    => 'PT. SOLUSI MITRA TAMA',
    'TMT'    => 'PT. TRIJAYA MAJU TOTALINDO',
    'MPS'    => 'PT. MERBAU PRIMA SAKTI',
    'ZTE'    => 'PT. ZTE INDONESIA',
    'GBS'    => 'PT. GARUDA BAKTI SEJAHTERA',
    'KESA'   => 'PT. KHARISMA ELSYADAI SUKSES ABADI',
    'TPN'    => 'PT. TRITUNAS PUTRA NUSANTARA',
];
$pd_vendor_map = [
    'KLJ'    => 'Agus Purnomo',
    'NJS'    => 'Sadiman',
    'MIS'    => 'Riyan Chandra',
    'HUAWEI' => 'Satriya Utama Sunarto',
    'BMLM'   => 'Bambang Koswara',
    'RPS'    => 'Indra',
    'SMT'    => 'Hendra Istiono',
    'TMT'    => 'Dicky Dermawan',
    'MPS'    => 'Vincent',
    'ZTE'    => 'Tommy Simamora',
    'GBS'    => 'Gerit L',
    'KESA'   => 'Deni Yakub',
    'TPN'    => 'Alexander',
];
$pic_region_map = [
    'Jabo'       => 'Maryadi',
    'Jawa Barat' => 'Mario S Tantono',
    'Jawa Timur' => 'Agung Adi Setia',
];

$region = mb_convert_case(trim($row['region'] ?? ''), MB_CASE_TITLE, 'UTF-8');

if (trim($active_contractor) === 'QN') {
    if ($region === 'Jabo')       $pd_vendor = 'Katryna Diah Puspita';
    elseif ($region === 'Jawa Timur') $pd_vendor = 'Velia Mary';
    elseif ($region === 'Jawa Barat') $pd_vendor = 'Ajid Supriatna';
    else $pd_vendor = '-';
} else {
    $pd_vendor = $pd_vendor_map[trim($active_contractor)] ?? '-';
}

$pic_region = $pic_region_map[$region] ?? '-';
$company    = $company_map[trim($active_contractor)] ?? $active_contractor;

// ── Tanggal (hari ini = tanggal dokumen revisi) ───────────────────────────────
$bulan_id = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$hari_id  = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$now      = new DateTime();
$day_id   = $hari_id[$now->format('l')] ?? $now->format('l');
$day_en   = $now->format('l');
$date_num = $now->format('j');
$month_id = $bulan_id[(int)$now->format('n')];
$month_en = $now->format('F');
$year     = $now->format('Y');

// ── Build cells (4-column layout) untuk template LM ──────────────────────────
$groups = [];
if (!$is_fd) {
    foreach ($lines as $line) {
        $rows = [$line['label'] . "\t:"];
        foreach ($line['fats'] ?? [] as $fat) {
            $rows[] = $fat['fat'] . "\t:\t" . ($fat['hp'] ?? 0) . " HP";
        }
        $groups[] = implode("\n", $rows);
    }
}
$cells = ['', '', '', ''];
$col   = 0;
foreach ($groups as $group) {
    if ($cells[$col] !== '') $cells[$col] .= "\n\n";
    $cells[$col] .= $group;
    $col = ($col + 1) % 4;
}

// ── Build FD optical table rows ───────────────────────────────────────────────
$fd_tb1_rows = [];
$fd_tb2_rows = [];
if ($fd_mode && $is_fd) {
    $fd_tb1_core_rows = $fd_tables['tb1_core_rows'] ?? $fd_core_rows;
    $fd_tb2_core_rows = $fd_tables['tb2_core_rows'] ?? $fd_core_rows;

    $build_fd_rows = function(array $tables_data, string $key, array $core_rows_for_table): array {
        $out = [];
        $tbl = $tables_data[$key] ?? [];
        foreach ($core_rows_for_table as $i => $cr) {
            $r          = $tbl[$i] ?? [];
            $raw_label  = $cr['label'] ?? ('C' . ($i + 1));
            $core_only  = explode(' ', trim($raw_label))[0];
            $out[] = [
                'no'           => $core_only,
                'wavelength'   => $cr['wavelength'] ?? '',
                'span_length'  => $r['span_length']  ?? '',
                'total_loss'   => $r['total_loss']    ?? '',
                'splice_point' => $r['splice_point']  ?? '',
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

// ── Pilih template ────────────────────────────────────────────────────────────
$template_path = $is_fd
    ? __DIR__ . '/../../data/template_baut_fd.docx'
    : __DIR__ . '/../../data/template_baut_lm.docx';

if (!file_exists($template_path)) {
    echo json_encode(['success' => false, 'message' => 'Template tidak ditemukan: ' . basename($template_path)]);
    exit;
}

$tmp_path = sys_get_temp_dir() . '/rbl_rev_' . uniqid() . '.docx';

// ── Isi template ──────────────────────────────────────────────────────────────
try {
    $tpl = new TemplateProcessor($template_path);

    $tpl->setValue('Permit',      $row['sufix_permit'] ?? '-');
    $tpl->setValue('Cluster',     $row['cluster_id']  ?? '-');
    $tpl->setValue('FDT',         $row['fdt_id']      ?? '-');
    $tpl->setValue('Node',        $row['node_id']     ?? '-');
    $tpl->setValue('OLT',         $row['olt_id']      ?? '-');
    $tpl->setValue('City',        $row['city']        ?? '-');
    $tpl->setValue('Region',      $row['region']      ?? '-');
    $tpl->setValue('Vendor',      $vendor);
    $tpl->setValue('BAUT',        $no_baut_full);
    $tpl->setValue('PID_LM',      $row['pid_lm']      ?? '-');
    $tpl->setValue('PID_FD',      $row['pid_feeder']  ?? '-');
    $tpl->setValue('FAT',         (string)$total_fat);
    $tpl->setValue('HP',          (string)($row['hp_final'] ?? $total_hp));

    // Tanggal — lowercase (template_baut_lm.docx)
    $tpl->setValue('day',        $day_id);
    $tpl->setValue('day_en',     $day_en);
    $tpl->setValue('date',       $date_num);
    $tpl->setValue('month',      $month_id);
    $tpl->setValue('month_en',   $month_en);
    $tpl->setValue('year',       $year);
    // Backward-compat uppercase
    $tpl->setValue('DAY',        $day_id);
    $tpl->setValue('DAY_en',     $day_en);
    $tpl->setValue('DATE',       $date_num);
    $tpl->setValue('MONTH',      $month_id);
    $tpl->setValue('MONTH_en',   $month_en);
    $tpl->setValue('YEAR',       $year);

    $tpl->setValue('PIC',        $pic_value);
    $tpl->setValue('PD_VENDOR',  $pd_vendor);
    $tpl->setValue('PD_Vendor',  $pd_vendor);
    $tpl->setValue('PIC_REGION', $pic_region);
    $tpl->setValue('PIC_Region', $pic_region);
    $tpl->setValue('Company',    $company);
    $tpl->setValue('COMPANY',    $company);
    $tpl->setValue('Created',    mb_convert_case($original_create_by ?? $username, MB_CASE_TITLE, 'UTF-8'));
    $tpl->setValue('RevisionDate', $revision_date);

    // LM layout columns
    $tpl->setValue('LINE_COL_1', $cells[0]);
    $tpl->setValue('LINE_COL_2', $cells[1]);
    $tpl->setValue('LINE_COL_3', $cells[2]);
    $tpl->setValue('LINE_COL_4', $cells[3]);
    $tpl->setValue('total_revision', $total_revision_label);

    // ── FD-specific ──────────────────────────────────────────────────────────
    if ($fd_mode && $is_fd) {
        $tpl->setValue('Day',      $day_id);
        $tpl->setValue('Date',     $date_num);
        $tpl->setValue('Month',    $month_id);
        $tpl->setValue('Year',     $year);
        $tpl->setValue('Day_en',   $day_en);
        $tpl->setValue('Month_en', $month_en);

        $tb1_title_map = [
            'tb1'  => '1. Panjang Tarikan Kabel Baru',
            'tb2'  => '##DELETE_TB1_TITLE##',
            'both' => '1. Panjang Tarikan Kabel Baru',
        ];
        $tb2_title_map = [
            'tb1'  => '##DELETE_TB2_TITLE##',
            'tb2'  => '1. Existing (End to End)',
            'both' => '2. Panjang Total Tarikan Kabel Baru + Existing (End To End)',
        ];
        $tb1_hide_map = ['tb1' => '', 'tb2' => '##DELETE_TB1##', 'both' => ''];
        $tb2_hide_map = ['tb1' => '##DELETE_TB2##', 'tb2' => '', 'both' => ''];

        $tpl->setValue('tb1_tittle', $tb1_title_map[$fd_type] ?? '');
        $tpl->setValue('tb2_tittle', $tb2_title_map[$fd_type] ?? '');
        $tpl->setValue('tb1_hide',   $tb1_hide_map[$fd_type]  ?? '');
        $tpl->setValue('tb2_hide',   $tb2_hide_map[$fd_type]  ?? '');

        // Clone & isi tabel tb1
        if (!empty($fd_tb1_rows)) {
            $count_tb1 = count($fd_tb1_rows);
            if ($count_tb1 > 1) $tpl->cloneRow('tb1_no', $count_tb1);
            foreach ($fd_tb1_rows as $idx => $r) {
                $n = $idx + 1;
                $tpl->setValue("tb1_no#{$n}",  $r['no']);
                $tpl->setValue("tb1_wv#{$n}",  $r['wavelength'] . ' nm');
                $tpl->setValue("tb1_sl#{$n}",  $r['span_length'] . ' km');
                $tpl->setValue("tb1_tl#{$n}",  $r['total_loss']  . ' dB/km');
                $tpl->setValue("tb1_sop#{$n}", $r['splice_point']);
            }
        } else {
            try { $tpl->cloneRow('tb1_no', 0); } catch (Exception $e) {}
        }

        // Clone & isi tabel tb2
        if (!empty($fd_tb2_rows)) {
            $count_tb2 = count($fd_tb2_rows);
            if ($count_tb2 > 1) $tpl->cloneRow('tb2_no', $count_tb2);
            foreach ($fd_tb2_rows as $idx => $r) {
                $n = $idx + 1;
                $tpl->setValue("tb2_no#{$n}",  $r['no']);
                $tpl->setValue("tb2_wv#{$n}",  $r['wavelength'] . ' nm');
                $tpl->setValue("tb2_sl#{$n}",  $r['span_length'] . ' km');
                $tpl->setValue("tb2_tl#{$n}",  $r['total_loss']  . ' dB/km');
                $tpl->setValue("tb2_sop#{$n}", $r['splice_point']);
            }
        } else {
            try { $tpl->cloneRow('tb2_no', 0); } catch (Exception $e) {}
        }
    }

    $tpl->saveAs($tmp_path);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Gagal proses template: ' . $e->getMessage()]);
    exit;
}

// ── Post-process via ZipArchive (font normalisasi + hapus sentinel FD + LM cell) ──
if (class_exists('ZipArchive')) {
    try {
        $zip = new ZipArchive();
        if ($zip->open($tmp_path) === true) {
            $xml = $zip->getFromName('word/document.xml');
            if ($xml) {

                // ── Hapus blok tabel FD berdasarkan sentinel ──────────────────
                if ($is_fd) {
                    $xml_work      = $xml;
                    $tbl_sentinels = ['##DELETE_TB1##', '##DELETE_TB2##'];

                    foreach ($tbl_sentinels as $sentinel) {
                        if (strpos($xml_work, $sentinel) === false) continue;
                        $sentinel_pos = strpos($xml_work, $sentinel);
                        $tbl_start    = strrpos(substr($xml_work, 0, $sentinel_pos), '<w:tbl');
                        if ($tbl_start === false) continue;
                        $tbl_end = strpos($xml_work, '</w:tbl>', $sentinel_pos);
                        if ($tbl_end === false) continue;
                        $tbl_end += strlen('</w:tbl>');

                        $before_tbl = substr($xml_work, 0, $tbl_start);
                        $after_tbl  = substr($xml_work, $tbl_end);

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
                            $para_content      = substr($before_tbl, $last_p_start, $last_p_end_pos - $last_p_start);
                            $is_title_sentinel = (strpos($para_content, '##DELETE_TB1_TITLE##') !== false
                                               || strpos($para_content, '##DELETE_TB2_TITLE##') !== false);
                            $has_real_text     = (bool) preg_match('/<w:t[^>]*>[^<]+<\/w:t>/', $para_content);
                            if ($is_title_sentinel || !$has_real_text) {
                                $before_tbl = substr($before_tbl, 0, $last_p_start);
                            } else {
                                break;
                            }
                        }
                        $xml_work = $before_tbl . $after_tbl;
                    }
                    $xml = $xml_work;
                }

                // ── Normalisasi font → Axiata Book ────────────────────────────
                foreach (['w:ascii', 'w:hAnsi', 'w:eastAsia', 'w:cs'] as $attr) {
                    $xml = preg_replace(
                        '/' . preg_quote($attr, '/') . '="(?!Axiata Book)[^"]*"/',
                        $attr . '="Axiata Book"',
                        $xml
                    );
                }

                // ── Ukuran font adaptif untuk cell LM ────────────────────────
                if (!$is_fd) {
                    $max_lines = 0;
                    foreach ($cells as $c) {
                        $lc = $c === '' ? 0 : count(explode("\n", $c));
                        if ($lc > $max_lines) $max_lines = $lc;
                    }
                    if ($max_lines <= 15)     $sz = 16;
                    elseif ($max_lines <= 20) $sz = 14;
                    elseif ($max_lines <= 25) $sz = 12;
                    else                      $sz = 10;

                    $new_rpr   = '<w:rPr><w:rFonts w:ascii="Axiata Book" w:hAnsi="Axiata Book" w:cs="Axiata Book"/><w:sz w:val="'.$sz.'"/><w:szCs w:val="'.$sz.'"/></w:rPr>';
                    $tab_stops = '<w:tabs><w:tab w:val="left" w:pos="1400"/><w:tab w:val="right" w:pos="2100"/></w:tabs>';
                    $ppr       = '<w:pPr>'.$tab_stops.'<w:rPr><w:rFonts w:ascii="Axiata Book" w:hAnsi="Axiata Book" w:cs="Axiata Book"/><w:sz w:val="'.$sz.'"/><w:szCs w:val="'.$sz.'"/></w:rPr></w:pPr>';

                    $line_labels = array_column($lines, 'label');

                    $build_para = function(string $text) use ($new_rpr, $ppr): string {
                        $parts = explode("\t", $text);
                        $runs  = '';
                        foreach ($parts as $i => $part) {
                            $esc = htmlspecialchars($part, ENT_XML1, 'UTF-8');
                            if ($esc !== '') $runs .= "<w:r>{$new_rpr}<w:t xml:space=\"preserve\">{$esc}</w:t></w:r>";
                            if ($i < count($parts) - 1) $runs .= "<w:r>{$new_rpr}<w:tab/></w:r>";
                        }
                        return '<w:p>'.$ppr.$runs.'</w:p>';
                    };

                    $xml = preg_replace_callback('/(<w:tc>)(.*?)(<\/w:tc>)/s',
                        function($m) use ($new_rpr, $line_labels, $build_para, $cells) {
                            $inner       = $m[2];
                            $is_line_col = false;
                            foreach ($line_labels as $lbl) {
                                if (strpos($inner, $lbl) !== false) { $is_line_col = true; break; }
                            }
                            if (!$is_line_col) return $m[0];

                            preg_match('/(<w:tcPr>.*?<\/w:tcPr>)/s', $inner, $tm);
                            $tcpr = $tm[0] ?? '';
                            if (strpos($tcpr, '<w:noWrap/>') === false) {
                                $tcpr = $tcpr !== ''
                                    ? str_replace('<w:tcPr>', '<w:tcPr><w:noWrap/>', $tcpr)
                                    : '<w:tcPr><w:noWrap/></w:tcPr>';
                            }

                            $matched = null;
                            foreach ($cells as $cc) {
                                if ($cc !== '' && strpos($inner, explode("\n", $cc)[0]) !== false) {
                                    $matched = $cc; break;
                                }
                            }
                            if ($matched === null) return $m[0];

                            $paras = '';
                            foreach (explode("\n", $matched) as $lt) {
                                $paras .= trim($lt) === ''
                                    ? '<w:p><w:pPr><w:spacing w:after="0"/></w:pPr></w:p>'
                                    : $build_para($lt);
                            }
                            return '<w:tc>'.$tcpr.$paras.'</w:tc>';
                        }, $xml);
                }

                $zip->addFromString('word/document.xml', $xml);
            }
            $zip->close();
        }
    } catch (Exception $e) {
        error_log('DOCX post-process error (revision): ' . $e->getMessage());
    }
}

// ── Base64 & response ─────────────────────────────────────────────────────────
if (!file_exists($tmp_path)) {
    echo json_encode(['success' => false, 'message' => 'Gagal membuat file dokumen.']);
    exit;
}

$docx_base64 = base64_encode(file_get_contents($tmp_path));
$safe_baut   = preg_replace('/[\/\\\\:*?"<>|]/', '-', $no_baut_full);
$src_label   = strtoupper($source);
$filename    = "REV_{$src_label}_{$safe_baut}_{$vendor}_{$username}.docx";

// ── Simpan file ke penyimpanan server: <root>/data/baut_rbl/
// ── Nama file tanpa REV_ dan src_label agar replace file generate sebelumnya
$save_dir      = __DIR__ . '/../../data/baut_rbl';
if (!is_dir($save_dir)) {
    mkdir($save_dir, 0755, true);
}
$save_filename = "{$safe_baut}_{$vendor}_{$username}.docx";
$save_path     = $save_dir . '/' . $save_filename;
if (!copy($tmp_path, $save_path)) {
    error_log("Gagal menyimpan file BAUT RBL revision ke: {$save_path}");
}

unlink($tmp_path);

echo json_encode([
    'success'       => true,
    'message'       => 'Dokumen revisi berhasil dibuat.',
    'no_baut_full'  => $no_baut_full,
    'revision_date' => $revision_date,
    'source'        => $source,
    'filename'      => $filename,
    'docx_base64'   => $docx_base64,
]);

mysqli_close($conn_mysql);