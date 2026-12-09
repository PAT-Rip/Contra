<?php
// ============================================================================
//  _diag_db.php — DIAGNOSTIK (hapus setelah dipakai!)
//
//  Letakkan file ini DI DALAM project (folder mana saja), lalu buka:
//     <URL>/_diag_db.php?k=DIAG-7f3a91
//
//  Script ini mencari project root sendiri (folder yang berisi backend/config.php
//  dan API/wo/wo_api.php), jadi tidak perlu tahu struktur folder.
//
//  Tidak menampilkan password. Hapus file ini setelah selesai.
// ============================================================================
$TOK = 'DIAG-7f3a91';
$ok = false;
if (strcasecmp((string)($_GET['k'] ?? ''), $TOK) === 0) $ok = true;
if (strcasecmp((string)($_POST['k'] ?? ''), $TOK) === 0) $ok = true;
if (stripos((string)($_SERVER['REQUEST_URI'] ?? ''), $TOK) !== false) $ok = true;
if (strcasecmp(trim((string)($_SERVER['HTTP_X_DIAG_KEY'] ?? '')), $TOK) === 0) $ok = true;
if (!$ok) {
    header('Content-Type: text/plain; charset=utf-8');
    http_response_code(404);
    echo "Not found.\n_diag_db.php IS running here. Add the key to the URL.\nContoh: .../_diag_db.php?k=DIAG-7f3a91\n";
    exit;
}
header('Content-Type: text/plain; charset=utf-8');
function L($s = ''){ echo $s . "\n"; }
function H($t){ L(); L('== ' . $t . ' =='); }
function YN($c){ return $c ? 'OK' : 'NO'; }

// ── Cari project root: naik dari __DIR__ sampai ketemu backend/config.php ──
$dir  = __DIR__;
$root = null;
for ($i = 0; $i < 8; $i++) {
    if (is_file($dir . '/backend/config.php')) { $root = $dir; break; }
    $p = dirname($dir);
    if ($p === $dir) break;
    $dir = $p;
}

L('_diag_db.php  ' . date('Y-m-d H:i:s') . '  server=' . ($_SERVER['SERVER_NAME'] ?? '?'));

H('LOKASI PROJECT');
L('file ini di      : ' . __DIR__);
L('project root     : ' . ($root ?: 'TIDAK DITEMUKAN (backend/config.php tidak ada di path mana pun)'));
L('document root    : ' . ($_SERVER['DOCUMENT_ROOT'] ?? '?'));

H('PHP');
L('version          : ' . PHP_VERSION);
L('SAPI             : ' . PHP_SAPI);
L('max_execution_time : ' . ini_get('max_execution_time'));
L('memory_limit     : ' . ini_get('memory_limit'));
L('upload_max_filesize : ' . ini_get('upload_max_filesize'));
L('post_max_size    : ' . ini_get('post_max_size'));
L('open_basedir     : ' . (ini_get('open_basedir') ?: '(none)'));

H('EKSTENSI');
foreach (['mysqli','mbstring','fileinfo','json','session'] as $e) L(str_pad($e, 12) . ': ' . YN(extension_loaded($e)));
L('mysqlnd (wajib untuk mysqli_stmt_get_result) : ' . YN(extension_loaded('mysqlnd')));
if (function_exists('mysqli_get_client_info')) L('mysqli client   : ' . mysqli_get_client_info());
L('fungsi mysqli_stmt_get_result ada : ' . YN(function_exists('mysqli_stmt_get_result')));

H('FOLDER UPLOAD  (penting untuk submit)');
if ($root) {
    $up  = $root . '/uploads';
    $upw = $up . '/wo';
    L('uploads         : ' . $up);
    L('  ada           : ' . YN(is_dir($up)) . (is_dir($up) ? '' : '   <-- BELUM ADA'));
    L('  writable      : ' . (is_dir($up) ? YN(is_writable($up)) : '-') . (is_dir($up) && !is_writable($up) ? '   <-- TIDAK BISA TULIS' : ''));
    L('uploads/wo      : ' . $upw);
    L('  ada           : ' . YN(is_dir($upw)) . (is_dir($upw) ? '' : '   <-- BELUM ADA'));
    L('  writable      : ' . (is_dir($upw) ? YN(is_writable($upw)) : '-') . (is_dir($upw) && !is_writable($upw) ? '   <-- TIDAK BISA TULIS' : ''));
    L('root writable   : ' . YN(is_writable($root)));
    $n = is_dir($upw) ? count(@scandir($upw) ?: []) - 2 : 0;
    L('jumlah file di uploads/wo : ' . $n);
} else {
    L('(dilewati karena project root tidak ditemukan)');
}
$tf = @tempnam(sys_get_temp_dir(), 'dg');
L('tmp writable    : ' . ($tf ? 'yes (' . $tf . ')' : 'NO'));
if ($tf) @unlink($tf);

H('KONEKSI MySQL');
if (!$root) {
    L('(dilewati karena project root tidak ditemukan)');
} else {
    // Jangan require config.php: kalau gagal, file itu die() dengan HTTP 500
    // dan diagnostik ikut mati. Ambil nilainya dari source saja.
    $src  = file_get_contents($root . '/backend/config.php');
    $pick = function ($name) use ($src) {
        if (preg_match('/\$' . $name . '\s*=\s*["\']([^"\']+)["\']/', $src, $m)) return $m[1];
        return '';
    };
    $H = $pick('host'); $U = $pick('user'); $Pa = $pick('pass'); $D = $pick('db');
    $P = (int)$pick('port'); if ($P <= 0) $P = 3306;

    L('host:port       : ' . $H . ':' . $P);
    L('database        : ' . $D);
    L('user            : ' . $U . '  (password tidak ditampilkan)');

    $t0 = microtime(true);
    $c  = @mysqli_connect($H, $U, $Pa, $D, $P);
    $ms = round((microtime(true) - $t0) * 1000);
    L('waktu koneksi   : ' . $ms . ' ms');
    if ($c) {
        L('HASIL           : TERHUBUNG');
        L('server version  : ' . mysqli_get_server_info($c));
        $r = @mysqli_query($c, "SELECT CURRENT_USER() u, @@hostname h, @@port p");
        $x = $r ? mysqli_fetch_assoc($r) : null;
        if ($x) { L('CURRENT_USER()  : ' . $x['u']); L('db hostname     : ' . $x['h'] . ':' . $x['p']); }
        foreach (['contra_create_wo','master_nosa'] as $tb) {
            $rr = @mysqli_query($c, "SHOW TABLES LIKE '" . $tb . "'");
            L('tabel ' . str_pad($tb, 20) . ': ' . (($rr && mysqli_num_rows($rr) > 0) ? 'ada' : 'TIDAK ADA  <-- schema beda?'));
        }
        @mysqli_close($c);
    } else {
        $e  = mysqli_connect_error();
        $no = mysqli_connect_errno();
        L('HASIL           : GAGAL');
        L('errno           : ' . $no);
        L('error           : ' . $e);
        L('');
        L('INTERPRETASI:');
        if ($no == 2002 || stripos($e, 'actively refused') !== false) {
            L('  -> PORT ' . $P . ' DITOLAK. Server ini tidak boleh bicara ke DB.');
        } elseif ($no == 2003 || stripos($e, 'timed out') !== false) {
            L('  -> TIMEOUT. IP server ini tidak dijangkau / tidak di-whitelist.');
        } elseif ($no == 2005 || stripos($e, 'Unknown host') !== false) {
            L('  -> HOST TIDAK DIRESOLVE. Cek DNS/IP di config.php.');
        } elseif (stripos($e, 'Access denied') !== false) {
            L('  -> MYSQL MENOLAK USER/PASSWORD.');
        } elseif (stripos($e, 'Unknown database') !== false) {
            L('  -> NAMA DATABASE SALAH.');
        } else {
            L('  -> Lihat errno/error di atas.');
        }
    }
}

H('VERSI FILE DI SERVER');
if ($root) {
    foreach ([
        '/API/wo/wo_api.php'   => ['wo_api.php',   'require backend/config.php'],
        '/API/wo/submit.php'   => ['submit.php',   'set_error_handler|catch (Throwable'],
        '/API/wo/get_list.php' => ['get_list.php', 'mysqli_stmt_get_result'],
    ] as $rel => $meta) {
        $f = $root . $rel;
        if (!is_file($f)) { L(str_pad($meta[0], 14) . ': TIDAK ADA  (' . $rel . ')'); continue; }
        $s  = (string)@file_get_contents($f);
        $ver = 'ok';
        if (strpos($rel, 'submit.php') !== false) {
            $ver  = stripos($s, 'set_error_handler') !== false ? 'VERSI BARU (fix terpasang)' : 'VERSI LAMA (fix belum ter-deploy)';
        }
        L(str_pad($meta[0], 14) . ': ' . strlen($s) . ' bytes  -> ' . $ver);
    }
} else {
    L('(dilewati karena project root tidak ditemukan)');
}

L();
L('--- selesai ---');
