<?php
// ──────────────────────────────────────────────
//  API Generate Document BAUT
//  POST /API/baut/generate_doc.php
// ──────────────────────────────────────────────
ini_set('display_errors', 0);
ini_set('log_errors', 1);
session_start();

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || $_SESSION['access'] !== 'BAUT (B2S)') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

// ── Read JSON body
$body       = json_decode(file_get_contents('php://input'), true);
$cluster_id = trim($body['cluster_id'] ?? '');
$fdt_id     = trim($body['fdt_id']     ?? '');
$pid        = trim($body['pid']        ?? '');
$lines      = $body['lines']           ?? [];
$creator    = trim($body['creator']    ?? '');
$vendor     = $_SESSION['vendor'];
$username   = $_SESSION['username'];

if (!$cluster_id || !$fdt_id || !$pid || empty($lines)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']);
    exit;
}

$pic_value = mb_convert_case(trim($creator) ?: '-', MB_CASE_TITLE, 'UTF-8');

$stmt = mysqli_prepare($conn_mysql, "
    SELECT b.cluster_id, b.fdt_id, m.olt_id, b.city, b.region, b.contractor_lm,
           b.pid, b.hp_regular, b.no_baut, m.sufix_permit, m.pid_lastmile, m.pid_feeder
    FROM bast_b2s b
    LEFT JOIN master_isp m ON m.cluster_id = b.cluster_id
    WHERE b.cluster_id = ? AND b.fdt_id = ? AND b.pid = ? AND b.contractor_lm = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, 'ssss', $cluster_id, $fdt_id, $pid, $vendor);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Data project tidak ditemukan.']);
    exit;
}

$contractor_lm = $row['contractor_lm'];
$romawi        = ['','I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
$bulan         = $romawi[(int) date('n')];
$tahun         = date('Y');

// ── Total HP & FAT (hitung dulu sebelum transaksi, dibutuhkan saat insert)
$total_hp = 0; $total_fat = 0;
foreach ($lines as $line) {
    foreach ($line['fats'] ?? [] as $fat) {
        $total_hp  += (int)($fat['hp'] ?? 0);
        $total_fat++;
    }
}
$total_lines = count($lines);
$created_at  = date('Y-m-d');

// ── Generate no_baut_num
$existing_no_baut = trim($row['no_baut'] ?? '');

if (!empty($existing_no_baut) && $existing_no_baut !== '0') {
    // ✅ Cluster sudah punya nomor di bast_b2s, langsung pakai
    $no_baut_num  = (int)$existing_no_baut;
    $no_baut_full = "{$no_baut_num}/NRO-LM({$fdt_id})/ATP/{$contractor_lm}/{$bulan}/{$tahun}";

} else {
    // ✅ NULL → ambil MAX dari KEDUA tabel, pakai yang terbesar lalu +1
    mysqli_begin_transaction($conn_mysql);
    try {
        // Lock contra_baut_list untuk hindari race condition
        $lock_contra = mysqli_query($conn_mysql,
            "SELECT MAX(CAST(number AS UNSIGNED)) AS max_no FROM contra_baut_list FOR UPDATE"
        );
        $max_contra = (int)(mysqli_fetch_assoc($lock_contra)['max_no'] ?? 0);

        // Ambil MAX dari bast_b2s juga
        $lock_bast = mysqli_query($conn_mysql,
            "SELECT MAX(CAST(no_baut AS UNSIGNED)) AS max_no
             FROM bast_b2s
             WHERE no_baut IS NOT NULL AND no_baut != '' AND no_baut != '0'"
        );
        $max_bast = (int)(mysqli_fetch_assoc($lock_bast)['max_no'] ?? 0);

        // Ambil yang tertinggi dari keduanya, lalu +1
        $no_baut_num  = max($max_contra, $max_bast) + 1;
        $no_baut_full = "{$no_baut_num}/NRO-LM({$fdt_id})/ATP/{$contractor_lm}/{$bulan}/{$tahun}";

        // INSERT ke contra_baut_list di dalam transaksi agar nomor langsung terkunci
        $ins_contra = mysqli_prepare($conn_mysql,
            "INSERT INTO contra_baut_list
                (cluster_id, vendor, number, no_baut, created, create_by, total_lines, total_fat, total_hp)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                number      = VALUES(number),
                no_baut     = VALUES(no_baut),
                total_lines = VALUES(total_lines),
                total_fat   = VALUES(total_fat),
                total_hp    = VALUES(total_hp)"
        );
        mysqli_stmt_bind_param($ins_contra, 'ssisssiii',
            $cluster_id, $contractor_lm, $no_baut_num,
            $no_baut_full, $created_at, $username,
            $total_lines, $total_fat, $total_hp
        );
        mysqli_stmt_execute($ins_contra);
        mysqli_stmt_close($ins_contra);

        // Sync nomor ke bast_b2s
        $upd_bast = mysqli_prepare($conn_mysql,
            "UPDATE bast_b2s SET no_baut = ?
             WHERE cluster_id = ? AND fdt_id = ? AND pid = ? AND contractor_lm = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param($upd_bast, 'sssss', $no_baut_num, $cluster_id, $fdt_id, $pid, $vendor);
        mysqli_stmt_execute($upd_bast);
        mysqli_stmt_close($upd_bast);

        mysqli_commit($conn_mysql);

    } catch (Exception $e) {
        mysqli_rollback($conn_mysql);
        echo json_encode(['success' => false, 'message' => 'Gagal generate no BAUT: ' . $e->getMessage()]);
        exit;
    }
}

// ── Simpan no_baut_full ke kolom baut
$upd = mysqli_prepare($conn_mysql,
    "UPDATE bast_b2s SET baut = ?
     WHERE cluster_id = ? AND fdt_id = ? AND pid = ? AND contractor_lm = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($upd, 'sssss', $no_baut_full, $cluster_id, $fdt_id, $pid, $vendor);
mysqli_stmt_execute($upd);
mysqli_stmt_close($upd);

// ── Mappings
$company_map    = ['FH'=>'PT FiberHome Technologies Indonesia','YOFC'=>'YOFC International Indonesia','ZTE'=>'ZTE Indonesia, PT','MKN'=>'Multi Kontrol Nusantara, PT'];
$pd_vendor_map  = ['YOFC'=>'Yang Jun','ZTE'=>'Tomy Simamora','MKN'=>'Eko Laksono','FH'=>'Zhao Yang'];
$pic_region_map = ['Jateng Utara'=>'Indria Pratama','Jateng Selatan'=>'Rohmat Santoso','Sumatera'=>'Muhammad Rajab','Jawa Barat'=>'Mario S Tantono','Jawa Timur'=>'Arnold Victor',];
$company    = $company_map[trim($contractor_lm)]          ?? $contractor_lm;
$pd_vendor  = $pd_vendor_map[trim($contractor_lm)]        ?? '-';
$region_key = mb_convert_case(trim($row['region'] ?? ''), MB_CASE_TITLE, 'UTF-8');
$pic_region = $pic_region_map[$region_key] ?? '-';

// ── Hitung total revision (COUNT - 1, minimum 0) ──────────────────────────────
$rev_stmt = mysqli_prepare($conn_mysql,
    "SELECT COUNT(*) AS cnt FROM contra_baut_list WHERE cluster_id = ?"
);
mysqli_stmt_bind_param($rev_stmt, 's', $cluster_id);
mysqli_stmt_execute($rev_stmt);
$rev_count     = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($rev_stmt))['cnt'] ?? 0);
mysqli_stmt_close($rev_stmt);
$total_revision_count = max(0, $rev_count - 1);
$total_revision_label = $total_revision_count > 0
    ? "Total Revisi : {$total_revision_count}"
    : '';

// ── Tanggal
$bulan_id = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$hari_id  = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$now      = new DateTime();
$day_id   = $hari_id[$now->format('l')] ?? $now->format('l');
$day_en   = $now->format('l');
$date_num = $now->format('j');
$month_id = $bulan_id[(int)$now->format('n')];
$month_en = $now->format('F');
$year     = $now->format('Y');

// ── Build groups
$groups = [];
foreach ($lines as $line) {
    $rows = [$line['label'] . "\t:"];
    foreach ($line['fats'] ?? [] as $fat) {
        $rows[] = $fat['fat'] . "\t:\t" . ($fat['hp'] ?? 0) . " HP";
    }
    $groups[] = implode("\n", $rows);
}

// ── Distribusi ke 4 kolom
$cells = ['', '', '', ''];
$col   = 0;
foreach ($groups as $group) {
    if ($cells[$col] !== '') $cells[$col] .= "\n\n";
    $cells[$col] .= $group;
    $col = ($col + 1) % 4;
}

// ── Template
$template_path = __DIR__ . '/../../data/template_baut.docx';
if (!file_exists($template_path)) {
    echo json_encode(['success' => false, 'message' => 'Template tidak ditemukan.']);
    exit;
}

$tmp_path = sys_get_temp_dir() . '/baut_' . uniqid() . '.docx';

try {
    $tpl = new TemplateProcessor($template_path);
    $tpl->setValue('Permit',     $row['sufix_permit'] ?? '-');
    $tpl->setValue('Cluster',    $row['cluster_id']   ?? '-');
    $tpl->setValue('FDT',        $row['fdt_id']       ?? '-');
    $tpl->setValue('OLT',        $row['olt_id']       ?? '-');
    $tpl->setValue('City',       $row['city']         ?? '-');
    $tpl->setValue('Region',     $row['region']       ?? '-');
    $tpl->setValue('Vendor',     $contractor_lm);
    $tpl->setValue('BAUT',       $no_baut_full);
    $tpl->setValue('PID_LM',     $row['pid_lastmile'] ?? '-');
    $tpl->setValue('PID_FD',     $row['pid_feeder']   ?? '-');
    $tpl->setValue('FAT',        (string)$total_fat);
    $tpl->setValue('HP',         (string)$total_hp);
    $tpl->setValue('DAY',        $day_id);
    $tpl->setValue('DAY_en',     $day_en);
    $tpl->setValue('DATE',       $date_num);
    $tpl->setValue('MONTH',      $month_id);
    $tpl->setValue('MONTH_en',   $month_en);
    $tpl->setValue('YEAR',       $year);
    $tpl->setValue('PIC',        $pic_value);
    $tpl->setValue('PD_VENDOR',  $pd_vendor);
    $tpl->setValue('PIC_REGION', $pic_region);
    $tpl->setValue('COMPANY',    $company);
    $tpl->setValue('Created',    mb_convert_case($username, MB_CASE_TITLE, 'UTF-8'));
    $tpl->setValue('LINE_COL_1', $cells[0]);
    $tpl->setValue('LINE_COL_2', $cells[1]);
    $tpl->setValue('LINE_COL_3', $cells[2]);
    $tpl->setValue('LINE_COL_4', $cells[3]);
    $tpl->setValue('total_revision', $total_revision_label);
    $tpl->saveAs($tmp_path);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Gagal proses template: ' . $e->getMessage()]);
    exit;
}

// ── Post-process via ZipArchive (opsional — skip jika tidak tersedia)
if (class_exists('ZipArchive')) {
    try {
        $zip = new ZipArchive();
        if ($zip->open($tmp_path) === true) {
            $xml = $zip->getFromName('word/document.xml');
            if ($xml) {
                $max_lines = 0;
                foreach ($cells as $c) {
                    $lc = $c === '' ? 0 : count(explode("\n", $c));
                    if ($lc > $max_lines) $max_lines = $lc;
                }
                if ($max_lines <= 15)     $sz = 16;
                elseif ($max_lines <= 20) $sz = 14;
                elseif ($max_lines <= 25) $sz = 12;
                else                      $sz = 10;

                $new_rpr   = '<w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/><w:sz w:val="'.$sz.'"/><w:szCs w:val="'.$sz.'"/></w:rPr>';
                $tab_stops = '<w:tabs><w:tab w:val="left" w:pos="1400"/><w:tab w:val="right" w:pos="2100"/></w:tabs>';
                $ppr       = '<w:pPr>'.$tab_stops.'<w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Calibri"/><w:sz w:val="'.$sz.'"/><w:szCs w:val="'.$sz.'"/></w:rPr></w:pPr>';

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
                        $inner = $m[2];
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
                                $matched = $cc;
                                break;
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

                $zip->addFromString('word/document.xml', $xml);
            }
            $zip->close();
        }
    } catch (Exception $e) {
        error_log('DOCX post-process error: ' . $e->getMessage());
    }
}

// ── Base64
if (!file_exists($tmp_path)) {
    echo json_encode(['success' => false, 'message' => 'Gagal membuat file dokumen.']);
    exit;
}
$docx_base64 = base64_encode(file_get_contents($tmp_path));
$safe_baut   = preg_replace('/[\/\\\\:*?"<>|]/', '-', $no_baut_full);
$filename    = "{$safe_baut}.docx";

// ── Simpan file ke penyimpanan server: <root>/data/baut_b2s/
$save_dir = __DIR__ . '/../../data/baut_b2s';
if (!is_dir($save_dir)) {
    mkdir($save_dir, 0755, true);
}
$save_path = $save_dir . '/' . $filename;
if (!copy($tmp_path, $save_path)) {
    error_log("Gagal menyimpan file BAUT ke: {$save_path}");
}

unlink($tmp_path);

// ── Update totals di contra_baut_list (untuk kasus nomor lama dipakai ulang / regenerate)
$upd_contra = mysqli_prepare($conn_mysql,
    "UPDATE contra_baut_list
     SET total_lines = ?, total_fat = ?, total_hp = ?, no_baut = ?
     WHERE cluster_id = ?"
);
mysqli_stmt_bind_param($upd_contra, 'iiiss', $total_lines, $total_fat, $total_hp, $no_baut_full, $cluster_id);
mysqli_stmt_execute($upd_contra);
mysqli_stmt_close($upd_contra);

echo json_encode([
    'success'      => true,
    'message'      => 'Dokumen berhasil dibuat.',
    'no_baut_full' => $no_baut_full,
    'filename'     => $filename,
    'docx_base64'  => $docx_base64,
]);

mysqli_close($conn_mysql);