<?php
// ──────────────────────────────────────────────
//  API/bii/submit.php — simpan form BII
//
//  POST JSON { ruas, fishbone, segment, finish_survey?, total_trenching?, total_pulling?,
//              vendor_trenching?, vendor_pulling?, start_trenching?, start_pulling?,
//              finish_trenching?, finish_pulling? }
//
//  ══ Model penyimpanan ══
//
//  progress_bii  → tabel RINGKASAN. Satu baris untuk tiap (segment, ruas, fishbone_list).
//                  Bertipe "upsert": kalau pasangan itu sudah pernah ada barisnya, baris
//                  yang sama diperbarui — bukan baris baru. Menyimpan:
//                    - progress_id  : BII-001, BII-002, ... (urutan global, nol di depan)
//                    - total_*_m    : hasil JUMLAH seluruh baris dailprog_bii untuk
//                                      progress_id tersebut (dijumlah ulang di sini,
//                                      bukan ditambahkan dari kolom lama, supaya konsisten)
//                    - *_status     : 'Done' hanya bila tanggal finish terisi
//                    - general_status_construction : 'Done' bila SEMUA status yang dipakai
//                                      skema sudah Done
//                    - plan_civil_work / skema : diisi dari form bila master_bii dan progress_bii
//                                      belum punya value (kolom lain: type_cable, type_fishbone dari master_bii)
//
//  dailprog_bii  → log TIAP KALI submit diklik. Selalu INSERT baris baru, tidak pernah
//                  UPDATE. progress_date = tanggal server saat tombol diklik.
//                  progress_id = milik pasangan yang sama, jadi satu progress_id bisa
//                  punya banyak baris log.
//
//  ══ Aturan ══
//  1. Status  → 'Done' bila tanggal finish terisi (bukan bila meteran mencapai plan).
//  2. Vendor  → kolom di-update bila nilainya berubah.
//  3. Meter   → SUM di progress_bii; dailprog menyimpan delta yang diklik.
//  4. Semua penulisan dalam satu transaksi: tidak ada simpan sebagian.
// ──────────────────────────────────────────────
session_start();
header('Content-Type: application/json');

const T_MASTER   = 'master_bii';
const T_PROGRESS = 'progress_bii';
const T_DAIL     = 'dailprog_bii';

const C_PID      = 'progress_id';
const C_PDATE    = 'progress_date';
const C_RUAS     = 'ruas';
const C_SEGMENT  = 'segment';
const C_FISHBONE = 'fishbone_list';
const C_SURVEY_S = 'survey_status';
const C_SURVEY_D = 'finish_survey';
const C_PLAN     = 'plan_civil_m';
const C_SKEMA    = 'skema';
const C_PLAN_W   = 'plan_civil_work';   // progress_bii: plan civil yang diisi user bila master kosong
const C_CABLE_Q  = 'cable_qty';         // progress_bii: qty per cable type (urutan sama dengan type_cable)

// Pilihan cable type yang boleh diisi dari form.
const CABLE_OPTIONS = ['DW', '6 C', '24 C', '48 C', '96 C', '144 C', '288 C'];
const CABLE_MAX_ROWS = 20;

// Pilihan skema yang boleh diisi dari form.
const SKEMA_OPTIONS = ['Trenching & Pulling Aerial', 'Trenching', 'Trenching & Pulling Underground', 'Pulling Aerial', 'Pulling Underground'];
const C_TYPE_C   = 'type_cable';
const C_TYPE_F   = 'type_fishbone';
const C_TRENCH   = 'total_trenching_m';
const C_PULL     = 'total_pulling_m';
const C_ST_TR    = 'start_trenching';
const C_FN_TR    = 'finish_trenching';
const C_ST_PU    = 'start_pulling';
const C_FN_PU    = 'finish_pulling';
const C_VEN_TR   = 'vendor_trenching';
const C_VEN_PU   = 'vendor_pulling';
const C_REMARKS  = 'remarks';
const C_ST_TRA   = 'trenching_status';
const C_ST_PUA   = 'pulling_status';
const C_GSC      = 'general_status_construction';

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function is_done(?string $s): bool {
    return strcasecmp(trim((string)$s), 'Done') === 0;
}

function num_or_null($v): ?float {
    return ($v === null || $v === '') ? null : (float)$v;
}

function clean_date(?string $d): string {
    if (!$d || $d === '0000-00-00') return '';
    return substr($d, 0, 10);
}

function earliest_date($a, $b): string {
    $a = clean_date($a); $b = clean_date($b);
    if ($a === '') return $b;
    if ($b === '') return $a;
    return ($a <= $b) ? $a : $b;
}

function latest_date($a, $b): string {
    $a = clean_date($a); $b = clean_date($b);
    if ($a === '') return $b;
    if ($b === '') return $a;
    return ($a >= $b) ? $a : $b;
}

// Tanggal dari body; '' berarti tidak dikirim. Format Y-m-d wajib.
function date_value($v): string {
    $s = trim((string)($v ?? ''));
    if ($s === '') return '';
    $dt = DateTime::createFromFormat('Y-m-d', $s);
    if (!$dt || $dt->format('Y-m-d') !== $s) return '';
    return $s;
}

// Flag boolean dari body (checkbox finish)
function bool_value($v): bool {
    return $v === true || $v === 1 || $v === '1' || $v === 'true' || $v === 'on';
}

// Nilai meter dari body: delta tambahan. null = tidak diisi.
function meter_value($v, bool &$bad): ?int {
    if ($v === null) return null;
    if (is_int($v)) { if ($v < 0) $bad = true; return max($v, 0); }
    $s = trim((string)$v);
    if ($s === '') return null;
    if (!preg_match('/^\d+$/', $s)) { $bad = true; return null; }
    return (int)$s;
}

function vendor_input($v): ?string {
    if ($v === null || !is_string($v)) return null;
    $s = trim(preg_replace('/\s+/', ' ', strtoupper(trim($v))));
    if ($s === '' || $s === '0') $s = '';
    return mb_substr($s, 0, 150);
}

// Remark dari body: null = tidak dikirim (biarkan nilai lama); string kosong = dihapus.
function remark_input($v): ?string {
    if ($v === null || !is_string($v)) return null;
    $s = trim(str_replace("\r\n", "\n", $v));
    return mb_substr($s, 0, 1000);
}

// Plan civil work dari body: null = tidak diisi. Harus bilangan bulat > 0.
function plan_input($v, bool &$bad): ?int {
    if ($v === null) return null;
    $s = trim((string)$v);
    if ($s === '') return null;
    if (!preg_match('/^\d{1,9}$/', $s) || (int)$s <= 0) { $bad = true; return null; }
    return (int)$s;
}

// Skema dari body: null = tidak diisi. Harus salah satu dari SKEMA_OPTIONS.
function skema_input($v, bool &$bad): ?string {
    if ($v === null) return null;
    $s = preg_replace('/\s+/', ' ', trim((string)$v));
    if ($s === '') return null;
    foreach (SKEMA_OPTIONS as $o) {
        if (strcasecmp($o, $s) === 0) return $o;   // kembalikan penulisan baku
    }
    $bad = true;
    return null;
}

// Cable: type_cable & cable_qty disimpan sebagai daftar dipisah koma dengan urutan yang sama,
// contoh: type_cable = '6 C, 24 C'  dan  cable_qty = '12, 10'.
function cable_split($v): array {
    $out = [];
    foreach (preg_split('/[\r\n,;|]+/', (string)($v ?? '')) as $x) {
        $x = trim($x);
        if ($x !== '') $out[] = $x;
    }
    return $out;
}

// Pasangkan type & qty. Type '0' (placeholder kosong) dibuang. Hasil kosong = belum ada cable.
function cable_pairs($types, $qtys): array {
    $t = cable_split($types);
    $q = cable_split($qtys);
    $out = [];
    foreach ($t as $i => $name) {
        if ($name === '0') continue;
        $n = $q[$i] ?? null;
        $out[] = ['type' => $name, 'qty' => ($n !== null && ctype_digit($n)) ? (int)$n : null];
    }
    return $out;
}

// Cable dari body: [{type, qty}, ...]. null = tidak diisi. $err terisi bila tidak valid.
// Daftar opsi (CABLE_OPTIONS) dicek terpisah, hanya untuk cable baru.
function cables_input($v, ?string &$err): ?array {
    if ($v === null) return null;
    if (!is_array($v)) { $err = 'Format cable tidak valid.'; return null; }
    $out = []; $seen = [];
    foreach ($v as $row) {
        if (!is_array($row)) { $err = 'Format cable tidak valid.'; return null; }
        $t = strtoupper(preg_replace('/\s+/', ' ', trim((string)($row['type'] ?? ''))));
        $q = trim((string)($row['qty'] ?? ''));
        if ($t === '' && $q === '') continue;
        if ($t === '' || $q === '') { $err = 'Cable type dan qty harus diisi berpasangan.'; return null; }
        if (!preg_match('/^\d{1,9}$/', $q) || (int)$q <= 0) { $err = 'Qty cable harus bilangan bulat lebih dari 0.'; return null; }
        if (isset($seen[$t])) { $err = 'Cable type ' . $t . ' dipilih lebih dari sekali.'; return null; }
        $seen[$t] = true;
        $out[] = ['type' => $t, 'qty' => (int)$q];
    }
    if (count($out) > CABLE_MAX_ROWS) { $err = 'Terlalu banyak jenis cable.'; return null; }
    return $out ?: null;
}

// Skema dianggap "ada value" bila tidak kosong dan bukan placeholder '0'.
function has_skema($v): bool {
    $s = trim((string)($v ?? ''));
    return $s !== '' && $s !== '0';
}

// Skema efektif: progress_bii diutamakan, fallback master_bii. null bila keduanya belum ada value.
function pick_skema($progress, $master): ?string {
    foreach ([$progress, $master] as $c) {
        if (has_skema($c)) return trim((string)$c);
    }
    return null;
}

// Plan civil efektif: ambil yang ada value dan tidak 0 (progress.plan_civil_work dulu,
// lalu master.plan_civil_m). null bila keduanya kosong / 0.
function pick_plan($progress, $master): ?float {
    foreach ([$progress, $master] as $c) {
        $n = num_or_null($c);
        if ($n !== null && $n > 0) return $n;
    }
    return null;
}

function vendor_value($v): string {
    $s = strtoupper(trim((string)($v ?? '')));
    return ($s === '' || $s === '0') ? '' : $s;
}

// Section mana yang dipakai skema (harus sama persis dengan get_list.php).
function skema_sections(?string $skema): array {
    $k = strtoupper(preg_replace('/\s+/', ' ', trim((string)$skema)));
    return [
        'trenching' => in_array($k, ['TRENCHING', 'TRENCHING & AERIAL', 'PULLING & TRENCHING', 'TRENCHING & PULLING AERIAL', 'TRENCHING & PULLING UNDERGROUND'], true),
        'pulling'   => in_array($k, ['PULLING', 'PULLING & TRENCHING', 'AERIAL', 'TRENCHING & AERIAL', 'TRENCHING & PULLING AERIAL', 'TRENCHING & PULLING UNDERGROUND', 'PULLING AERIAL', 'PULLING UNDERGROUND'], true),
    ];
}

// Status sebuah section: 'Done' hanya bila tanggal finish terisi.
// Selain itu, nilai lama (mis. 'On Progress' dari master) dipertahankan.
function section_status(string $current, string $finishDate): ?string {
    if ($finishDate !== '') return 'Done';
    $c = trim($current);
    return $c === '' ? null : $c;
}

// Alokasikan progress_id baru. Pakai named lock supaya dua submit bersamaan
// tidak membaca MAX() yang sama dan menghasilkan nomor kembar.
function next_progress_id(mysqli $db): string {
    $lock = 'bii_progress_id_alloc';
    $res  = mysqli_query($db, "SELECT GET_LOCK('$lock', 10)");
    $got  = $res ? (int)(mysqli_fetch_row($res)[0] ?? 0) : 0;
    mysqli_free_result($res);

    if ($got !== 1) {
        throw new RuntimeException('Tidak dapat mengunci pembuatan progress_id, coba lagi.', 500);
    }
    try {
        $q = mysqli_query($db,
            'SELECT ' . C_PID . ' FROM ' . T_PROGRESS .
            " WHERE " . C_PID . " LIKE 'BII-%'" .
            ' ORDER BY CAST(SUBSTRING(' . C_PID . ', 5) AS UNSIGNED) DESC LIMIT 1');
        $max = 0;
        if ($q && ($row = mysqli_fetch_row($q))) $max = (int)substr($row[0], 4);
        if ($q) mysqli_free_result($q);

        return 'BII-' . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT);
    } finally {
        mysqli_query($db, "SELECT RELEASE_LOCK('$lock')");
    }
}

function db_fail(mysqli $db, string $what): RuntimeException {
    return new RuntimeException($what . ': ' . mysqli_error($db), 500);
}

// ══ Session & request ══
if (empty($_SESSION['user_id']) || ($_SESSION['access'] ?? '') !== 'BII') {
    json_out(['success' => false, 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'message' => 'Method tidak diizinkan.'], 405);
}

require_once __DIR__ . '/../../backend/config.php';

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) json_out(['success' => false, 'message' => 'Body harus berupa JSON.'], 400);

$ruas     = trim((string)($body['ruas'] ?? ''));
$fishbone = trim((string)($body['fishbone'] ?? ''));
$segment  = trim((string)($body['segment'] ?? ''));

// Segment BACKBONE hanya memilih ruas: fishbone tidak dipakai dan tersimpan NULL.
// Pencocokan master/progress untuk BACKBONE memakai segment + ruas saja.
$bb   = (strcasecmp($segment, 'BACKBONE') === 0);
$fbDb = $bb ? null : $fishbone;   // nilai yang ditulis ke kolom fishbone_list

if ($ruas === '' || $segment === '' || (!$bb && $fishbone === '')) {
    json_out(['success' => false, 'message' => $bb ? 'Segment dan ruas wajib dipilih.' : 'Segment, ruas dan fishbone wajib dipilih.'], 400);
}

$surveyDate = date_value($body['finish_survey'] ?? '');
$startTr    = date_value($body['start_trenching'] ?? '');
$startPu    = date_value($body['start_pulling'] ?? '');
$finTr      = bool_value($body['finish_trenching'] ?? false);
$finPu      = bool_value($body['finish_pulling'] ?? false);

$remarkIn = remark_input($body['remark'] ?? null);

// Plan civil work & skema: hanya boleh diisi bila master_bii dan progress_bii belum punya value.
$badPlan = false; $badSkema = false;
$planIn  = plan_input($body['plan_civil_work'] ?? null, $badPlan);
$skemaIn = skema_input($body['skema'] ?? null, $badSkema);
if ($badPlan)  json_out(['success' => false, 'message' => 'Plan civil work harus berupa bilangan bulat > 0.'], 400);
if ($badSkema) json_out(['success' => false, 'message' => 'Skema tidak valid. Pilihan: ' . implode(', ', SKEMA_OPTIONS) . '.'], 400);

// Cable type + qty: hanya boleh diisi bila master_bii dan progress_bii belum punya cable.
$cableErr = null;
$cablesIn = cables_input($body['cables'] ?? null, $cableErr);
if ($cableErr !== null) json_out(['success' => false, 'message' => $cableErr], 400);
$venTrIn = vendor_input($body['vendor_trenching'] ?? null);
$venPuIn = vendor_input($body['vendor_pulling'] ?? null);

$bad   = false;
$addTr = meter_value($body['total_trenching'] ?? null, $bad);
$addPu = meter_value($body['total_pulling'] ?? null, $bad);
if ($bad) json_out(['success' => false, 'message' => 'Meteran harus berupa bilangan bulat ≥ 0.'], 400);

$hasSurvey = ($surveyDate !== '');
$hasMeter  = ($addTr !== null || $addPu !== null);
$hasDate   = ($startTr !== '' || $startPu !== '' || $finTr || $finPu);
$hasVendor = ($venTrIn !== null || $venPuIn !== null);
$hasRemark = ($remarkIn !== null);
$hasPlanSkema = ($planIn !== null || $skemaIn !== null || $cablesIn !== null);

if (!$hasSurvey && !$hasMeter && !$hasDate && !$hasVendor && !$hasRemark && !$hasPlanSkema) {
    json_out(['success' => false, 'message' => 'Tidak ada data baru yang diisi.'], 400);
}

mysqli_begin_transaction($conn_mysql);

try {
    // ── 1. Kunci baris master untuk (segment, ruas, fishbone) ini ──
    $mStmt = mysqli_prepare($conn_mysql,
        'SELECT m.' . C_SEGMENT . ' AS segment, m.' . C_PLAN . ' AS plan, m.' . C_SKEMA . ' AS skema, ' .
               'm.' . C_SURVEY_S . ' AS survey_status, m.' . C_SURVEY_D . ' AS finish_survey, ' .
               'm.' . C_GSC . ' AS gsc, ' .
               'm.' . C_ST_TR . ' AS st_tr, m.' . C_FN_TR . ' AS fn_tr, ' .
               'm.' . C_ST_PU . ' AS st_pu, m.' . C_FN_PU . ' AS fn_pu, ' .
               'm.' . C_VEN_TR . ' AS ven_tr, m.' . C_VEN_PU . ' AS ven_pu, ' .
               'm.' . C_TYPE_C . ' AS type_cable, m.' . C_TYPE_F . ' AS type_fishbone ' .
        'FROM ' . T_MASTER . ' m ' .
        'WHERE m.' . C_SEGMENT . ' = ? AND m.' . C_RUAS . ' = ? ' . ($bb ? '' : 'AND m.' . C_FISHBONE . ' = ? ') .
        'LIMIT 1 FOR UPDATE');
    if ($mStmt === false) throw db_fail($conn_mysql, 'Gagal menyiapkan query master');
    if ($bb) mysqli_stmt_bind_param($mStmt, 'ss', $segment, $ruas);
    else     mysqli_stmt_bind_param($mStmt, 'sss', $segment, $ruas, $fishbone);
    mysqli_stmt_execute($mStmt);
    $m = mysqli_fetch_assoc(mysqli_stmt_get_result($mStmt));
    mysqli_stmt_close($mStmt);

    if (!$m) throw new RuntimeException('Data master tidak ditemukan.', 404);
    if (is_done($m['gsc'])) {
        throw new RuntimeException('Sudah berstatus Done, tidak dapat diisi lagi.', 403);
    }

    $today  = date('Y-m-d');

    // ── 2. Baris ringkasan di progress_bii untuk kunci yang sama ──
    $pStmt = mysqli_prepare($conn_mysql,
        'SELECT ' . C_PID . ' AS pid, ' .
               C_SURVEY_S . ' AS survey_status, ' . C_SURVEY_D . ' AS finish_survey, ' .
               C_ST_TRA . ' AS trenching_status, ' . C_ST_PUA . ' AS pulling_status, ' .
               C_GSC . ' AS gsc, ' .
               C_ST_TR . ' AS st_tr, ' . C_FN_TR . ' AS fn_tr, ' .
               C_ST_PU . ' AS st_pu, ' . C_FN_PU . ' AS fn_pu, ' .
               C_VEN_TR . ' AS ven_tr, ' . C_VEN_PU . ' AS ven_pu, ' . C_REMARKS . ' AS remarks, ' .
               C_PLAN_W . ' AS plan_w, ' . C_SKEMA . ' AS skema, ' .
               C_TYPE_C . ' AS type_cable, ' . C_CABLE_Q . ' AS cable_qty ' .
        'FROM ' . T_PROGRESS . ' ' .
        'WHERE ' . C_SEGMENT . ' = ? AND ' . C_RUAS . ' = ? ' . ($bb ? '' : 'AND ' . C_FISHBONE . ' = ? ') .
        'LIMIT 1 FOR UPDATE');
    if ($pStmt === false) throw db_fail($conn_mysql, 'Gagal menyiapkan query progress');
    if ($bb) mysqli_stmt_bind_param($pStmt, 'ss', $segment, $ruas);
    else     mysqli_stmt_bind_param($pStmt, 'sss', $segment, $ruas, $fishbone);
    mysqli_stmt_execute($pStmt);
    $p = mysqli_fetch_assoc(mysqli_stmt_get_result($pStmt));
    mysqli_stmt_close($pStmt);

    $exists = ($p !== null);
    $pid    = $exists ? trim((string)$p['pid']) : '';
    $newRow = !$exists;

    if ($pid === '') $pid = next_progress_id($conn_mysql);

    // ── 2b. Skema & plan civil efektif ──
    //   Plan : progress.plan_civil_work / master.plan_civil_m — yang ada value dan bukan 0
    //   Skema: progress.skema / master.skema — yang ada value
    //   Keduanya hanya bisa diisi dari form bila belum ada value di kedua tabel.
    $skemaCur = pick_skema($exists ? $p['skema'] : null, $m['skema']);
    $planCur  = pick_plan($exists ? $p['plan_w'] : null, $m['plan']);

    if ($planIn !== null && $planCur !== null) {
        throw new RuntimeException('Plan civil work sudah terisi, tidak dapat diubah.', 403);
    }
    if ($skemaIn !== null && $skemaCur !== null) {
        throw new RuntimeException('Skema sudah terisi, tidak dapat diubah.', 403);
    }

    // Cable: progress_bii diutamakan, fallback master_bii. Nilai '0' / kosong = belum ada.
    $cableCur = cable_pairs($exists ? $p['type_cable'] : null, $exists ? $p['cable_qty'] : null)
             ?: cable_pairs($m['type_cable'], null);

    $skemaEff = $skemaIn ?? $skemaCur;
    $plan     = ($planIn !== null) ? (float)$planIn : $planCur;
    $segs     = skema_sections($skemaEff);

    // Cable type berada di section Pulling: hanya valid bila skema memakai pulling.
    if ($cablesIn !== null && !$segs['pulling']) {
        throw new RuntimeException('Cable type hanya dapat diisi untuk skema yang memakai pulling.', 400);
    }

    // Nilai yang ditulis ke progress_bii: input baru, kalau tidak ada pertahankan nilai tersimpan.
    $planW  = $planIn;
    if ($planW === null && $exists && $p['plan_w'] !== null && trim((string)$p['plan_w']) !== '') {
        $planW = (int)round((float)$p['plan_w']);
    }
    $skemaW = $skemaIn ?? ($exists ? $p['skema'] : $m['skema']);

    // Cable yang ditulis ke progress_bii (type & qty dipisah koma, urutan sama):
    //  - belum ada cable      → pakai input baru (type harus dari CABLE_OPTIONS)
    //  - cable sudah ada      → type terkunci; hanya qty yang masih kosong yang boleh dilengkapi
    //  - tidak ada input      → pertahankan nilai tersimpan (insert awal menyalin type_cable dari master)
    $cableFinal = $cableCur;
    $cableTypeW = $exists ? $p['type_cable'] : $m['type_cable'];
    $cableQtyW  = $exists ? $p['cable_qty'] : null;
    if ($cablesIn !== null) {
        if (!$cableCur) {
            foreach ($cablesIn as $c) {
                if (!in_array($c['type'], CABLE_OPTIONS, true)) {
                    throw new RuntimeException('Cable type tidak valid: ' . $c['type'] . '.', 400);
                }
            }
            $cableFinal = $cablesIn;
        } else {
            if (count($cablesIn) !== count($cableCur)) {
                throw new RuntimeException('Cable type sudah terisi, tidak dapat diubah.', 403);
            }
            $byType = [];
            foreach ($cablesIn as $c) $byType[$c['type']] = $c['qty'];
            $merged = [];
            foreach ($cableCur as $c) {
                $k = strtoupper(preg_replace('/\s+/', ' ', trim($c['type'])));
                if (!array_key_exists($k, $byType)) {
                    throw new RuntimeException('Cable type tidak sesuai dengan data tersimpan.', 400);
                }
                if ($c['qty'] !== null && $c['qty'] !== $byType[$k]) {
                    throw new RuntimeException('Cable type dan qty sudah terisi, tidak dapat diubah.', 403);
                }
                $merged[] = ['type' => $c['type'], 'qty' => $c['qty'] ?? $byType[$k]];
            }
            $cableFinal = $merged;
        }
        $cableTypeW = implode(', ', array_column($cableFinal, 'type'));
        $cableQtyW  = implode(', ', array_column($cableFinal, 'qty'));
    }

    // ── 3. Tanggal ──
    // Start: tersimpan tidak bisa diubah lagi. Master + progress digabung.
    $stTr = earliest_date($m['st_tr'], $exists ? $p['st_tr'] : '');
    $stPu = earliest_date($m['st_pu'], $exists ? $p['st_pu'] : '');
    // Finish: paling akhir, dan sekali terisi terkunci
    $fnTr = latest_date($m['fn_tr'], $exists ? $p['fn_tr'] : '');
    $fnPu = latest_date($m['fn_pu'], $exists ? $p['fn_pu'] : '');

    if ($startTr !== '') {
        if ($stTr !== '') throw new RuntimeException('Trenching start sudah terisi (' . $stTr . '), tidak dapat diubah lagi.', 403);
        $stTr = $startTr;
    }
    if ($startPu !== '') {
        if ($stPu !== '') throw new RuntimeException('Pulling start sudah terisi (' . $stPu . '), tidak dapat diubah lagi.', 403);
        $stPu = $startPu;
    }
    if ($finTr) {
        if ($fnTr !== '') throw new RuntimeException('Trenching finish sudah terisi (' . $fnTr . '), tidak dapat diubah lagi.', 403);
        $fnTr = $today;
    }
    if ($finPu) {
        if ($fnPu !== '') throw new RuntimeException('Pulling finish sudah terisi (' . $fnPu . '), tidak dapat diubah lagi.', 403);
        $fnPu = $today;
    }

    // Tanggal survey: dari master, atau diisi dari form. Tidak ada di progress lagi
    // sebagai sumber utama karena finish_survey kini ikut ditulis ke progress_bii.
    $fnSurvey = $exists ? latest_date($p['finish_survey'], '') : '';
    $fnSurvey = latest_date(clean_date($m['finish_survey']), $fnSurvey);
    if ($hasSurvey) {
        if (is_done($exists ? $p['survey_status'] : $m['survey_status']) || $fnSurvey !== '') {
            throw new RuntimeException('Survey sudah Done, tidak dapat diisi lagi.', 403);
        }
        $fnSurvey = $surveyDate;
    }

    // ── 3b. Data wajib lengkap sebelum submit ──
    //    Survey : skema + finish survey.
    //    Pulling: cable type + qty bersifat opsional (tidak wajib).
    //    (nilai yang sudah ada di master/progress atau yang baru diisi pada submit ini)
    $missing = [];
    if ($skemaEff === null) $missing[] = 'skema';
    $surveyDoneEff = is_done($exists ? $p['survey_status'] : $m['survey_status']);
    if ($fnSurvey === '' && !$surveyDoneEff) $missing[] = 'finish survey';
    if ($missing) {
        throw new RuntimeException('Data belum lengkap. Isi terlebih dahulu: ' . implode(', ', $missing) . '.', 400);
    }

    // ── 4. Total meter = JUMLAH baris dailprog untuk progress_id ini ──
    $sStmt = mysqli_prepare($conn_mysql,
        'SELECT COALESCE(SUM(' . C_TRENCH . '), 0) AS tr, COALESCE(SUM(' . C_PULL . '), 0) AS pu ' .
        'FROM ' . T_DAIL . ' WHERE ' . C_PID . ' = ?');
    if ($sStmt === false) throw db_fail($conn_mysql, 'Gagal menyiapkan query dailprog');
    mysqli_stmt_bind_param($sStmt, 's', $pid);
    mysqli_stmt_execute($sStmt);
    $sum = mysqli_fetch_assoc(mysqli_stmt_get_result($sStmt)) ?: ['tr' => 0, 'pu' => 0];
    mysqli_stmt_close($sStmt);

    $curTr = (float)$sum['tr'];
    $curPu = (float)$sum['pu'];

    // Delta baris log ini; 0 bila section tidak dipakai skema atau tidak diisi.
    $logTr = $addTr ?? 0;
    $logPu = $addPu ?? 0;

    $newTr = $curTr + ($addTr ?? 0);
    $newPu = $curPu + ($addPu ?? 0);

    // Validasi plan: total tidak boleh melewati plan civil.
    if ($addTr !== null) {
        if ($segs['trenching'] && is_done($exists ? $p[C_ST_TRA] : null)) {
            throw new RuntimeException('Trenching sudah berstatus Done, meteran tidak dapat ditambah.', 403);
        }
        if ($plan === null || $plan <= 0) {
            throw new RuntimeException('Plan civil belum tersedia di master, meteran trenching tidak dapat diisi.', 400);
        }
        if ($newTr > $plan) {
            throw new RuntimeException('Total trenching melebihi plan. Sisa yang dapat diisi: ' . (int)max($plan - $curTr, 0) . ' meter.', 400);
        }
    }
    if ($addPu !== null) {
        if ($segs['pulling'] && is_done($exists ? $p[C_ST_PUA] : null)) {
            throw new RuntimeException('Pulling sudah berstatus Done, meteran tidak dapat ditambah.', 403);
        }
        if ($plan === null || $plan <= 0) {
            throw new RuntimeException('Plan civil belum tersedia di master, meteran pulling tidak dapat diisi.', 400);
        }
        if ($newPu > $plan) {
            throw new RuntimeException('Total pulling melebihi plan. Sisa yang dapat diisi: ' . (int)max($plan - $curPu, 0) . ' meter.', 400);
        }
    }

    $trOut = (int)round($newTr);
    $puOut = (int)round($newPu);

    // ── 5. Vendor: nilai dikirim → nilai progress → nilai master ──
    if ($venTrIn !== null) {
        $venTr = $venTrIn;
    } elseif ($exists && $p['ven_tr'] !== null) {
        $venTr = vendor_value($p['ven_tr']);
    } else {
        $venTr = vendor_value($m['ven_tr']);
    }
    if ($venPuIn !== null) {
        $venPu = $venPuIn;
    } elseif ($exists && $p['ven_pu'] !== null) {
        $venPu = vendor_value($p['ven_pu']);
    } else {
        $venPu = vendor_value($m['ven_pu']);
    }

    // ── 5b. Remark: nilai dikirim → nilai progress lama. Kosong disimpan sebagai NULL.
    //    Boleh diubah selama general status belum Done (dijaga oleh pengecekan Done di atas).
    $remarkOut = ($remarkIn !== null) ? $remarkIn : ($exists ? trim((string)($p['remarks'] ?? '')) : '');
    $remarkDb  = ($remarkOut === '') ? null : $remarkOut;

    // ── 6. Status section: Done hanya bila tanggal finish terisi ──
    $prevSurveySt = $exists ? $p['survey_status'] : $m['survey_status'];
    $prevTrSt     = $exists ? $p['trenching_status'] : null;
    $prevPuSt     = $exists ? $p['pulling_status']  : null;

    $surveySt = section_status($prevSurveySt, $fnSurvey);
    $trSt     = $segs['trenching'] ? section_status((string)$prevTrSt, $fnTr) : null;
    $puSt     = $segs['pulling']   ? section_status((string)$prevPuSt, $fnPu)   : null;

    // ── 7. general_status_construction ──
    //   'Done'       : semua status yang dipakai skema sudah Done
    //   'On Progress': finish-nya belum semuanya terisi
    $need = ['survey'];
    if ($segs['trenching']) $need[] = 'trench';
    if ($segs['pulling'])   $need[] = 'pull';

    $allDone = true;
    foreach ($need as $n) {
        switch ($n) {
            case 'trench': $ok = is_done($trSt); break;
            case 'pull':   $ok = is_done($puSt); break;
            default:       $ok = is_done($surveySt);
        }
        if (!$ok) { $allDone = false; break; }
    }
    $gsc = $allDone ? 'Done' : 'On Progress';

    // ── 8. Tulis dailprog_bii — selalu INSERT baris baru (append-only) ──
    $dStmt = mysqli_prepare($conn_mysql,
        'INSERT INTO ' . T_DAIL . ' (' .
            C_PID . ', ' . C_PDATE . ', ' . C_RUAS . ', ' . C_SEGMENT . ', ' . C_FISHBONE . ', ' .
            C_SURVEY_D . ', ' . C_VEN_TR . ', ' . C_VEN_PU . ', ' .
            C_TRENCH . ', ' . C_ST_TR . ', ' . C_FN_TR . ', ' . C_ST_PU . ', ' . C_FN_PU . ', ' . C_PULL . ', ' . C_REMARKS . ') ' .
        'VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    if ($dStmt === false) throw db_fail($conn_mysql, 'Gagal menyiapkan INSERT dailprog');

    $pidV = $pid;
    $dFinSurvey = $fnSurvey === '' ? null : $fnSurvey;
    $dStTr = $stTr === '' ? null : $stTr;
    $dFnTr = $fnTr === '' ? null : $fnTr;
    $dStPu = $stPu === '' ? null : $stPu;
    $dFnPu = $fnPu === '' ? null : $fnPu;
    // 8 string (pid, date, ruas, segment, fishbone, finish_survey, 2 vendor)
    // + 1 int (total_trenching) + 4 string (tanggal) + 1 int (total_pulling) = 14
    mysqli_stmt_bind_param($dStmt, 'ssssssssissssis',
        $pidV, $today, $ruas, $segment, $fbDb,
        $dFinSurvey, $venTr, $venPu,
        $logTr, $dStTr, $dFnTr, $dStPu, $dFnPu, $logPu, $remarkDb);
    $ok = mysqli_stmt_execute($dStmt);
    mysqli_stmt_close($dStmt);
    if (!$ok) throw db_fail($conn_mysql, 'Gagal menyimpan dailprog');

    // ── 9. Tulis ringkasan progress_bii (upsert per segment+ruas+fishbone) ──
    $stTrV = $stTr === '' ? null : $stTr;
    $fnTrV = $fnTr === '' ? null : $fnTr;
    $stPuV = $stPu === '' ? null : $stPu;
    $fnPuV = $fnPu === '' ? null : $fnPu;
    $fnSvV = $fnSurvey === '' ? null : $fnSurvey;

    if ($exists) {
        $uStmt = mysqli_prepare($conn_mysql,
            'UPDATE ' . T_PROGRESS . ' SET ' .
                C_SURVEY_S . ' = ?, ' . C_SURVEY_D . ' = ?, ' .
                C_ST_TRA . ' = ?, ' . C_ST_PUA . ' = ?, ' . C_GSC . ' = ?, ' .
                C_VEN_TR . ' = ?, ' . C_VEN_PU . ' = ?, ' .
                C_TRENCH . ' = ?, ' . C_PULL . ' = ?, ' .
                C_ST_TR . ' = ?, ' . C_FN_TR . ' = ?, ' . C_ST_PU . ' = ?, ' . C_FN_PU . ' = ?, ' . C_REMARKS . ' = ?, ' .
                C_PLAN_W . ' = ?, ' . C_SKEMA . ' = ?, ' . C_TYPE_C . ' = ?, ' . C_CABLE_Q . ' = ? ' .
            'WHERE ' . C_PID . ' = ?');
        if ($uStmt === false) throw db_fail($conn_mysql, 'Gagal menyiapkan UPDATE progress');
        mysqli_stmt_bind_param($uStmt, 'sssssssiisssssissss',
            $surveySt, $fnSvV, $trSt, $puSt, $gsc, $venTr, $venPu,
            $trOut, $puOut, $stTrV, $fnTrV, $stPuV, $fnPuV, $remarkDb, $planW, $skemaW, $cableTypeW, $cableQtyW, $pidV);
        $ok = mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);
        if (!$ok) throw db_fail($conn_mysql, 'Gagal memperbarui progress');
    } else {
        // type_fishbone disalin dari master_bii; type_cable/cable_qty & skema dari input form atau master;
        // plan_civil_work hanya terisi bila user mengisinya dari form.
        $iStmt = mysqli_prepare($conn_mysql,
            'INSERT INTO ' . T_PROGRESS . ' (' .
                C_PID . ', ' . C_RUAS . ', ' . C_SEGMENT . ', ' . C_FISHBONE . ', ' .
                C_SURVEY_S . ', ' . C_SURVEY_D . ', ' .
                C_VEN_TR . ', ' . C_VEN_PU . ', ' .
                C_TYPE_C . ', ' . C_TYPE_F . ', ' . C_SKEMA . ', ' .
                C_TRENCH . ', ' . C_ST_TR . ', ' . C_FN_TR . ', ' . C_ST_TRA . ', ' .
                C_ST_PU . ', ' . C_FN_PU . ', ' . C_ST_PUA . ', ' . C_PULL . ', ' . C_GSC . ', ' . C_REMARKS . ', ' . C_PLAN_W . ', ' . C_CABLE_Q . ') ' .
            'VALUES (' . implode(',', array_fill(0, 23, '?')) . ')');
        if ($iStmt === false) throw db_fail($conn_mysql, 'Gagal menyiapkan INSERT progress');
        mysqli_stmt_bind_param($iStmt, 'sssssssssssissssssissis',
            $pidV, $ruas, $segment, $fbDb,
            $surveySt, $fnSvV, $venTr, $venPu,
            $cableTypeW, $m['type_fishbone'], $skemaW,
            $trOut, $stTrV, $fnTrV, $trSt,
            $stPuV, $fnPuV, $puSt, $puOut, $gsc, $remarkDb, $planW, $cableQtyW);
        $ok = mysqli_stmt_execute($iStmt);
        mysqli_stmt_close($iStmt);
        if (!$ok) throw db_fail($conn_mysql, 'Gagal menyimpan progress');
    }

    // Berapa baris log yang sudah tercatat untuk progress_id ini hari ini
    // (termasuk baris yang baru saja disisipkan).
    $logToday = 0;
    $logAll   = 0;
    if ($lStmt = mysqli_prepare($conn_mysql,
        'SELECT COUNT(*) AS n FROM ' . T_DAIL .
        ' WHERE ' . C_PID . ' = ? AND ' . C_PDATE . ' = ?')) {
        $pidC = $pid;
        mysqli_stmt_bind_param($lStmt, 'ss', $pidC, $today);
        mysqli_stmt_execute($lStmt);
        $logToday = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($lStmt))['n'] ?? 0);
        mysqli_stmt_close($lStmt);
    }
    if ($lStmt2 = mysqli_prepare($conn_mysql,
        'SELECT COUNT(*) AS n FROM ' . T_DAIL . ' WHERE ' . C_PID . ' = ?')) {
        $pidC2 = $pid;
        mysqli_stmt_bind_param($lStmt2, 's', $pidC2);
        mysqli_stmt_execute($lStmt2);
        $logAll = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($lStmt2))['n'] ?? 0);
        mysqli_stmt_close($lStmt2);
    }

    mysqli_commit($conn_mysql);

    json_out(['success' => true, 'message' => 'Data tersimpan.', 'data' => [
        'progress_id'    => $pid,
        'inserted'       => $newRow,
        'progress_date'  => $today,
        'log_rows_today' => $logToday,
        'log_rows_total' => $logAll,
        'plan_civil_m'   => $plan,
        'plan_civil_work' => $planW,
        'skema'          => $skemaEff,
        'cable_type'     => $cableTypeW,
        'cable_qty'      => $cableQtyW,
        'total_trenching' => $trOut,
        'total_pulling'   => $puOut,
        'remaining_trenching' => (int)max(($plan ?? 0) - $newTr, 0),
        'remaining_pulling'   => (int)max(($plan ?? 0) - $newPu, 0),
        'survey_status'    => $surveySt,
        'trenching_status'  => $trSt,
        'pulling_status'   => $puSt,
        'general_status_construction' => $gsc,
        'finish_survey'    => $fnSurvey,
        'start_trenching'  => $stTr,
        'finish_trenching' => $fnTr,
        'start_pulling'    => $stPu,
        'finish_pulling'   => $fnPu,
        'vendor_trenching' => $venTr,
        'vendor_pulling'   => $venPu,
        'remark'           => $remarkOut,
    ]]);

} catch (RuntimeException $e) {
    mysqli_rollback($conn_mysql);
    json_out(['success' => false, 'message' => $e->getMessage()], $e->getCode() ?: 400);
} catch (Throwable $e) {
    mysqli_rollback($conn_mysql);
    json_out(['success' => false, 'message' => 'Gagal menyimpan: ' . $e->getMessage()], 500);
}