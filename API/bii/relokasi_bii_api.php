<?php
/**
 * API Relocation Progress
 * Lokasi : API/bii/relokasi_bii_api.php
 *
 * Endpoint:
 *   ?action=get_options  -> daftar opsi filter (ruas, fishbone, segment, vendor, skema, status)
 *   ?action=get_data     -> rows + pivot, sudah terfilter
 *       param filter (opsional): ruas, fishbone, segment, vendor, skema, status
 */

// Jangan pernah cetak warning/notice HTML — semua output harus JSON valid
ini_set('display_errors', '0');
error_reporting(E_ALL);
ob_start();

$GLOBALS['bii_loading'] = null; // file yang sedang di-include (untuk deteksi exit dini)

function json_out(array $payload, int $code = 200): void
{
    $GLOBALS['bii_loading'] = null;
    while (ob_get_level() > 0) ob_end_clean(); // buang output liar (warning, echo dari include)
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

// Tangkap fatal error juga
register_shutdown_function(function () {
    if (!empty($GLOBALS['bii_loading'])) { // file yang di-include memanggil exit/die sendiri
        while (ob_get_level() > 0) ob_end_clean();
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'File ' . basename($GLOBALS['bii_loading']) . ' bukan file koneksi (ia menjalankan output/exit sendiri). Isi DB_FILE dengan file koneksi yang benar.']);
        return;
    }
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        while (ob_get_level() > 0) ob_end_clean();
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Fatal: ' . $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')']);
    }
});

ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 1800);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_start();

// ── AUTH (sama dengan wo_approval.php) ───────────────────────────────────────
require_once __DIR__ . '/../../backend/approval_access.php';

$access = $_SESSION['access'] ?? '';
if (empty($_SESSION['user_id']) || !is_admin_wo_access($access)) {
    json_out(['success' => false, 'message' => 'Session expired'], 401);
}

// ── KONEKSI DATABASE ─────────────────────────────────────────────────────────
// API ini berdiri sendiri (tidak melewati wo_api.php). Koneksi diambil dari file di bawah.
// Default: db_bii.php di folder yang sama. Boleh diarahkan ke file koneksi bersama,
// contoh: __DIR__ . '/../../config/database.php' (harus menghasilkan $pdo atau $conn).
const DB_FILE = __DIR__ . '/../../backend/config.php';

function find_conn()
{
    static $cached = null;
    if ($cached) return $cached;

    // 1) Variabel global dengan nama umum
    foreach (['pdo', 'conn', 'db', 'mysqli', 'link', 'connection', 'koneksi', 'dbh', 'database'] as $name) {
        $c = $GLOBALS[$name] ?? null;
        if ($c instanceof PDO || $c instanceof mysqli) return $cached = $c;
    }
    // 2) Variabel global apa pun yang berisi objek PDO / mysqli
    foreach ($GLOBALS as $k => $v) {
        if ($k === 'GLOBALS') continue;
        if ($v instanceof PDO || $v instanceof mysqli) return $cached = $v;
    }
    // 3) Fungsi pembuat koneksi yang umum dipakai
    foreach (['getConnection', 'get_connection', 'getDB', 'getDb', 'get_db', 'db_connect', 'connectDB', 'connectDb', 'getPDO', 'getPdo', 'db', 'connect', 'koneksi'] as $fn) {
        if (function_exists($fn)) {
            try {
                $c = $fn();
                if ($c instanceof PDO || $c instanceof mysqli) return $cached = $c;
            } catch (Throwable $e) { /* coba berikutnya */ }
        }
    }
    // 4) Class Database yang umum
    foreach (['Database', 'DB', 'Db'] as $cls) {
        if (!class_exists($cls)) continue;
        try {
            foreach (['getInstance', 'instance'] as $st) {
                if (method_exists($cls, $st)) {
                    $o = $cls::$st();
                    if ($o instanceof PDO || $o instanceof mysqli) return $cached = $o;
                    foreach (['getConnection', 'connect', 'getPdo', 'pdo'] as $m) {
                        if (is_object($o) && method_exists($o, $m)) {
                            $c = $o->$m();
                            if ($c instanceof PDO || $c instanceof mysqli) return $cached = $c;
                        }
                    }
                }
            }
            $o = new $cls();
            foreach (['getConnection', 'connect', 'getPdo', 'pdo'] as $m) {
                if (method_exists($o, $m)) {
                    $c = $o->$m();
                    if ($c instanceof PDO || $c instanceof mysqli) return $cached = $c;
                }
            }
        } catch (Throwable $e) { /* coba berikutnya */ }
    }
    return null;
}

/** Ringkasan isi config.php (hanya nama & tipe, tanpa nilai) untuk bantu diagnosa. */
function describe_config(): string
{
    $skip = ['GLOBALS', '_GET', '_POST', '_COOKIE', '_FILES', '_SERVER', '_SESSION', '_REQUEST', '_ENV', 'argv', 'argc', 'access', 'allowed', 'dbTried'];
    $vars = [];
    foreach ($GLOBALS as $k => $v) {
        if (in_array($k, $skip, true)) continue;
        $vars[] = $k . ':' . (is_object($v) ? get_class($v) : gettype($v));
    }
    $fns = array_slice(get_defined_functions()['user'], 0, 20);
    $consts = array_keys(get_defined_constants(true)['user'] ?? []);
    $consts = array_values(array_filter($consts, fn($c) => !in_array($c, ['DB_FILE', 'TABLE_MASTER', 'TABLE_PROGRESS', 'JOIN_KEYS', 'STATUS_LABELS'], true)));
    return 'variabel=[' . implode(', ', array_slice($vars, 0, 25)) . '] fungsi=[' . implode(', ', $fns) . '] konstanta=[' . implode(', ', array_slice($consts, 0, 25)) . ']';
}

if (!is_file(DB_FILE)) {
    json_out(['success' => false, 'message' => 'File koneksi tidak ditemukan: ' . DB_FILE], 500);
}
$GLOBALS['bii_loading'] = DB_FILE;
require_once DB_FILE;
$GLOBALS['bii_loading'] = null;

if (!find_conn()) {
    json_out(['success' => false, 'message' => 'Koneksi database gagal: ' . ($GLOBALS['bii_db_error'] ?? 'tidak ada objek PDO/mysqli setelah memuat ' . basename(DB_FILE)) . ' | Isi config: ' . describe_config()], 500);
}

// ── KONFIGURASI ──────────────────────────────────────────────────────────────
const TABLE_MASTER   = 'master_bii';
const TABLE_PROGRESS = 'progress_bii';

// Kolom yang dipakai untuk memasangkan baris master_bii dengan progress_bii.
// Ubah jika kunci relasi di database berbeda.
const JOIN_KEYS = ['ruas', 'segment'];

const STATUS_LABELS = [0 => 'NY', 1 => 'On Progress', 2 => 'Done'];

// ── HELPER ───────────────────────────────────────────────────────────────────
function db_all(string $sql): array
{
    $c = find_conn();
    if ($c instanceof PDO) {
        $st = $c->query($sql);
        if ($st === false) throw new Exception('Query gagal: ' . implode(' ', $c->errorInfo()));
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
    if ($c instanceof mysqli) {
        $res = $c->query($sql);
        if (!$res) throw new Exception('Query gagal: ' . $c->error);
        return $res->fetch_all(MYSQLI_ASSOC);
    }
    throw new Exception('Objek koneksi (PDO/mysqli) tidak ditemukan setelah include file koneksi.');
}

/** Ambil nilai pertama yang tidak kosong dari daftar nama kolom; null jika kosong semua. */
function val(?array $row, array $names): ?string
{
    if (!$row) return null;
    foreach ($names as $n) {
        if (isset($row[$n])) {
            $v = trim((string)$row[$n]);
            if ($v !== '') return $v;
        }
    }
    return null;
}

/** NY = 0, On Progress = 1, Done = 2. Nilai selain On Progress/Done dianggap NY. */
function status_rank(?string $v): int
{
    $s = strtolower(preg_replace('/\s+/', ' ', trim((string)$v)));
    if ($s === 'done') return 2;
    if ($s === 'on progress') return 1;
    return 0;
}

/**
 * Cable: type_cable & cable_qty berisi daftar dipisah koma (urutan sama), mis. '6 C, 24 C' / '12, 10'.
 * Type '0' / kosong dianggap belum ada. Hasil: [['type'=>'6 C','qty'=>12], ...]
 */
function cable_pairs(?string $types, ?string $qtys): array
{
    $split = function (?string $v): array {
        $out = [];
        foreach (preg_split('/[\r\n,;|]+/', (string)$v) as $x) {
            $x = trim($x);
            if ($x !== '') $out[] = $x;
        }
        return $out;
    };
    $t = $split($types);
    $q = $split($qtys);
    $res = [];
    foreach ($t as $i => $name) {
        if ($name === '0') continue;
        $n = $q[$i] ?? null;
        $res[] = ['type' => $name, 'qty' => ($n !== null && ctype_digit($n)) ? (int)$n : null];
    }
    return $res;
}

// Nama skema baku untuk tampilan. Nilai lama (TRENCHING & AERIAL, PULLING & TRENCHING, AERIAL, PULLING)
// di database dipetakan ke nama baru supaya tampil konsisten; nilai di database tidak diubah.
function canonical_skema(?string $v): ?string {
    if ($v === null) return null;
    static $map = [
        'TRENCHING'                       => 'Trenching',
        'TRENCHING & AERIAL'              => 'Trenching & Pulling Aerial',
        'TRENCHING & PULLING AERIAL'      => 'Trenching & Pulling Aerial',
        'PULLING & TRENCHING'             => 'Trenching & Pulling Underground',
        'TRENCHING & PULLING UNDERGROUND' => 'Trenching & Pulling Underground',
        'AERIAL'                          => 'Pulling Aerial',
        'PULLING AERIAL'                  => 'Pulling Aerial',
        'PULLING'                         => 'Pulling Underground',
        'PULLING UNDERGROUND'             => 'Pulling Underground',
    ];
    $k = strtoupper(preg_replace('/\s+/', ' ', trim($v)));
    return $map[$k] ?? $v;
}

function row_key(array $r): string
{
    $parts = [];
    foreach (JOIN_KEYS as $k) {
        $parts[] = strtolower(trim((string)($r[$k] ?? '')));
    }
    return implode('|', $parts);
}

/**
 * Gabungkan master_bii dan progress_bii.
 * Baris dengan key sama dipasangkan berurutan (baris ke-n master dengan baris ke-n progress),
 * sehingga duplikat ruas tetap muncul sebagai baris terpisah.
 */
function load_merged(): array
{
    $master   = db_all('SELECT * FROM ' . TABLE_MASTER);
    $progress = db_all('SELECT * FROM ' . TABLE_PROGRESS);

    $mg = []; $pg = []; $order = [];
    foreach ($master as $r)   { $k = row_key($r); $mg[$k][] = $r; $order[$k] = true; }
    foreach ($progress as $r) { $k = row_key($r); $pg[$k][] = $r; $order[$k] = true; }

    $out = [];
    foreach (array_keys($order) as $k) {
        $n = max(count($mg[$k] ?? []), count($pg[$k] ?? []));
        for ($i = 0; $i < $n; $i++) {
            $out[] = build_row($mg[$k][$i] ?? null, $pg[$k][$i] ?? null);
        }
    }
    return $out;
}

function build_row(?array $m, ?array $p): array
{
    // Kolom biasa: utamakan progress_bii, fallback ke master_bii
    $f = function (string $col) use ($m, $p) {
        return val($p, [$col]) ?? val($m, [$col]);
    };

    // General status: ambil yang tertinggi antara master dan progress
    $rank = max(
        status_rank($m['general_status_construction'] ?? null),
        status_rank($p['general_status_construction'] ?? null)
    );

    // Remark: progress_bii.remarks dulu, jika NULL/kosong pakai master_bii.remark
    $remarkP = val($p, ['remarks', 'remark']);
    $remarkM = val($m, ['remark', 'remarks']);
    $remark  = $remarkP ?? $remarkM;
    $remarkSource = $remarkP !== null ? 'progress_bii' : ($remarkM !== null ? 'master_bii' : null);

    // Cable: progress_bii diutamakan (type bukan 0), fallback master_bii. Qty dari progress_bii.cable_qty.
    $cableQty = val($p, ['cable_qty']);
    $cables = cable_pairs(val($p, ['type_cable']), $cableQty);
    if (!$cables) $cables = cable_pairs(val($m, ['type_cable']), $cableQty ?? val($m, ['cable_qty']));

    // Semua vendor dari kedua tabel (untuk filter vendor)
    $vendors = [];
    foreach ([$m, $p] as $src) {
        foreach (['vendor_trenching', 'vendor_pulling'] as $c) {
            $v = val($src, [$c]);
            if ($v !== null) $vendors[strtolower($v)] = $v;
        }
    }

    // Plan civil: ambil yang ada value dan bukan 0 (progress.plan_civil_work dulu, lalu master.plan_civil_m)
    $plan = null;
    foreach ([val($p, ['plan_civil_work']), val($m, ['plan_civil_m'])] as $c) {
        if ($c !== null && is_numeric($c) && (float)$c != 0.0) { $plan = $c; break; }
    }
    if ($plan === null) $plan = $f('plan_civil_m');

    // Skema: ambil yang ada value (bukan kosong / '0'), progress dulu lalu master
    $skema = null;
    foreach ([val($p, ['skema']), val($m, ['skema'])] as $c) {
        if ($c !== null && $c !== '0') { $skema = $c; break; }
    }
    if ($skema === null) $skema = $f('skema');

    return [
        'ruas'                        => $f('ruas'),
        'segment'                     => $f('segment'),
        'fishbone_list'               => $f('fishbone_list'),
        'skema'                       => canonical_skema($skema),
        'cables'                      => $cables,
        'general_status_construction' => STATUS_LABELS[$rank],
        'finish_survey'               => $f('finish_survey'),
        'survey_status'               => $f('survey_status'),
        'plan_civil_m'                => $plan,
        'vendor_trenching'            => $f('vendor_trenching'),
        'total_trenching_m'           => $f('total_trenching_m'),
        'start_trenching'             => $f('start_trenching'),
        'finish_trenching'            => $f('finish_trenching'),
        'trenching_status'            => $f('trenching_status'),
        'vendor_pulling'              => $f('vendor_pulling'),
        'total_pulling_m'             => $f('total_pulling_m'),
        'start_pulling'               => $f('start_pulling'),
        'finish_pulling'              => $f('finish_pulling'),
        'pulling_status'              => $f('pulling_status'),
        'remark'                      => $remark,
        'remark_source'               => $remarkSource,
        '_vendors'                    => array_values($vendors),
    ];
}

function uniq_sorted(array $vals): array
{
    $seen = [];
    foreach ($vals as $v) {
        if ($v === null || $v === '') continue;
        $seen[strtolower($v)] = $v;
    }
    $list = array_values($seen);
    natcasesort($list);
    return array_values($list);
}

function apply_filters(array $rows, array $q): array
{
    $ruas  = strtolower(trim($q['ruas'] ?? ''));
    $fish  = strtolower(trim($q['fishbone'] ?? ''));
    $seg   = strtolower(trim($q['segment'] ?? ''));
    $vend  = strtolower(trim($q['vendor'] ?? ''));
    $skema = strtolower(trim($q['skema'] ?? ''));
    $stat  = strtolower(trim($q['status'] ?? ''));

    return array_values(array_filter($rows, function ($r) use ($ruas, $fish, $seg, $vend, $skema, $stat) {
        if ($ruas  !== '' && strpos(strtolower((string)$r['ruas']), $ruas) === false) return false;
        if ($fish  !== '' && strpos(strtolower((string)$r['fishbone_list']), $fish) === false) return false;
        if ($seg   !== '' && strtolower((string)$r['segment']) !== $seg) return false;
        if ($skema !== '' && strtolower((string)$r['skema']) !== $skema) return false;
        if ($stat  !== '' && strtolower($r['general_status_construction']) !== $stat) return false;
        if ($vend  !== '') {
            $hit = false;
            foreach ($r['_vendors'] as $v) { if (strtolower($v) === $vend) { $hit = true; break; } }
            if (!$hit) return false;
        }
        return true;
    }));
}

/** Pivot: baris = general status, kolom = segment, nilai = jumlah ruas (duplikat tetap dihitung). */
function build_pivot(array $rows): array
{
    $segments = uniq_sorted(array_map(fn($r) => $r['segment'], $rows));
    $hasEmptySeg = false;
    foreach ($rows as $r) { if ($r['segment'] === null) { $hasEmptySeg = true; break; } }
    if ($hasEmptySeg) $segments[] = '(Kosong)';

    $matrix = [];
    foreach (STATUS_LABELS as $label) {
        $matrix[$label] = array_fill_keys($segments, 0);
    }
    foreach ($rows as $r) {
        if ($r['ruas'] === null) continue; // hitung ruas
        $seg = $r['segment'] ?? '(Kosong)';
        // cocokkan tanpa membedakan huruf besar/kecil
        foreach ($segments as $s) {
            if (strcasecmp($s, $seg) === 0) { $seg = $s; break; }
        }
        $matrix[$r['general_status_construction']][$seg]++;
    }
    return ['segments' => $segments, 'statuses' => array_values(STATUS_LABELS), 'matrix' => $matrix];
}

// ── ROUTER ───────────────────────────────────────────────────────────────────
try {
    $action = $_GET['action'] ?? '';
    $rows   = load_merged();

    if ($action === 'get_options') {
        $vendors = [];
        foreach ($rows as $r) foreach ($r['_vendors'] as $v) $vendors[] = $v;
        json_out(['success' => true, 'data' => [
            'ruas'     => uniq_sorted(array_column($rows, 'ruas')),
            'fishbone' => uniq_sorted(array_column($rows, 'fishbone_list')),
            'segment'  => uniq_sorted(array_column($rows, 'segment')),
            'vendor'   => uniq_sorted($vendors),
            'skema'    => uniq_sorted(array_column($rows, 'skema')),
            'status'   => array_values(STATUS_LABELS),
        ]]);
    }

    if ($action === 'get_data') {
        $filtered = apply_filters($rows, $_GET);
        $pivot    = build_pivot($filtered);
        foreach ($filtered as &$r) unset($r['_vendors']);
        unset($r);
        json_out(['success' => true, 'data' => [
            'rows'  => $filtered,
            'total' => count($filtered),
            'pivot' => $pivot,
        ]]);
    }

    json_out(['success' => false, 'message' => 'Action tidak dikenal'], 400);
} catch (Throwable $e) {
    json_out(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}