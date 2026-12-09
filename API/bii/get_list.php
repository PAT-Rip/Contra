<?php
// ──────────────────────────────────────────────
//  API/bii/get_list.php — read-only endpoint for the BII page
//
//  GET  ?action=segment                        → list of segment
//  GET  ?action=ruas&segment=...               → list of ruas filtered by segment
//  GET  ?action=fishbone&ruas=...              → fishbone list filtered by ruas
//  GET  ?action=detail&ruas=...&fishbone=...   → survey + trenching + pulling data
//
//  Penulisan data (survey / trenching / pulling) ada di API/bii/submit.php.
//
//  Data source per field:
//    plan_civil_m    → master_bii   (the comparison target, never written by this page)
//    *trenching/pulling_m → progress_bii, one row per (ruas, fishbone_list)
// ──────────────────────────────────────────────
session_start();
header('Content-Type: application/json');

// ── Table & column names (adjust here if they differ in your DB) ──
const T_MASTER   = 'master_bii';   // master: plan_civil_m + survey status
const T_PROGRESS = 'progress_bii'; // progress: ringkasan (satu baris per segment+ruas+fishbone)
const T_DAIL     = 'dailprog_bii'; // log: satu baris baru tiap kali submit diklik
const C_PID      = 'progress_id';
const C_RUAS     = 'ruas';
const C_SEGMENT  = 'segment';
const C_FISHBONE = 'fishbone_list';
const C_SURVEY_S = 'survey_status';
const C_SURVEY_D = 'finish_survey';
const C_PLAN     = 'plan_civil_m';
const C_TRENCH   = 'total_trenching_m';
const C_PULL     = 'total_pulling_m';
const C_ST_TR    = 'start_trenching';
const C_FN_TR    = 'finish_trenching';
const C_ST_PU    = 'start_pulling';
const C_FN_PU    = 'finish_pulling';
const C_ST_TRA   = 'trenching_status';
const C_ST_PUA   = 'pulling_status';
const C_VEN_TR   = 'vendor_trenching';
const C_VEN_PU   = 'vendor_pulling';
const C_REMARKS  = 'remarks';
const C_SKEMA    = 'skema';
const C_PLAN_W   = 'plan_civil_work';   // progress_bii: plan civil yang diisi user bila master kosong
const C_TYPE_C   = 'type_cable';
const C_CABLE_Q  = 'cable_qty';         // progress_bii: qty per cable type (urutan sama dengan type_cable)

// Pilihan cable type yang boleh diisi dari form (harus sama dengan submit.php).
const CABLE_OPTIONS = ['DW', '6 C', '24 C', '48 C', '96 C', '144 C', '288 C'];

// Pilihan skema yang boleh diisi dari form (harus sama dengan submit.php).
const SKEMA_OPTIONS = ['Trenching & Pulling Aerial', 'Trenching', 'Trenching & Pulling Underground', 'Pulling Aerial', 'Pulling Underground'];
const C_GSC      = 'general_status_construction';

// Nilai general_status_construction yang dianggap selesai pada tabel mana pun.
// Dipakai sebagai variabel (bukan konstanta) karena mysqli_stmt_bind_param
// hanya menerima pass-by-reference.
function done_value(): string {
    return 'Done';
}

// Syarat sebuah pasangan (ruas, fishbone_list) boleh dipilih di form:
// general_status_construction di master_bii ATAU progress_bii TIDAK sama dengan 'Done'.
// meaning: pekerjaan yang belum selesai. Kalau salah satu tabel sudah 'Done',
// pasangan itu dikeluarkan dari daftar (tidak ada lagi yang perlu diisi).
// Dua placeholder '?', jadi harus di-bind dua nilai 'Done'.
function not_done_filter_sql(string $m = 'master_bii', bool $noFishbone = false): string {
    // COALESCE dipakai karena di SQL, NULL <> 'Done' bernilai NULL (bukan true),
    // sehingga baris tanpa status ikut terbuang. Kolom kosong tetap dihitung belum selesai.
    return '(COALESCE(' . $m . '.' . C_GSC . ", '') <> ?" .
           ' OR EXISTS (SELECT 1 FROM ' . T_PROGRESS . ' px' .
               ' WHERE px.' . C_RUAS . ' = ' . $m . '.' . C_RUAS .
               ($noFishbone ? '' : ' AND px.' . C_FISHBONE . ' = ' . $m . '.' . C_FISHBONE) .
               " AND COALESCE(px." . C_GSC . ", '') <> ?))";
}

// Segment BACKBONE hanya memilih ruas (tanpa fishbone). Pencocokan master ↔ progress
// dilakukan lewat segment + ruas saja, dan fishbone di progress_bii tetap NULL.
function is_backbone(?string $segment): bool {
    return strcasecmp(trim((string)$segment), 'BACKBONE') === 0;
}

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

// Nilai general_status_construction yang perlu diberi badge di daftar.
//Hanya dua nilai yang muncul di progress_bii setelah submit.
function is_in_progress(?string $status): bool {
    // 'In Progress' tetap dikenali agar baris lama (sebelum diubah ke 'On Progress') tetap berbadge.
    $s = trim((string)$status);
    return strcasecmp($s, 'On Progress') === 0 || strcasecmp($s, 'In Progress') === 0;
}

// Urutan daftar: yang On Progress paling atas, lalu sisanya sesuai abjad.
// Pakai CASE agar 'On Progress' = 0 dan lainnya 1, jadi tidak bergantung locale.
function order_in_progress_first(string $expr): string {
    return 'CASE WHEN ' . $expr . " IN ('On Progress','In Progress') THEN 0 ELSE 1 END, ";
}

function is_done(?string $status): bool {
    return strcasecmp(trim((string)$status), 'Done') === 0;
}

function num_or_null($v): ?float {
    return ($v === null || $v === '') ? null : (float)$v;
}

// Segment is done when the progress total has reached plan_civil_m.
// plan_civil_m <= 0 means "no plan recorded" → never treated as done.
function is_complete(?float $total, ?float $plan): bool {
    return $plan !== null && $plan > 0 && $total !== null && $total >= $plan;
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

// Remaining meters = plan - total, or null when either side is unknown
function remaining(?float $total, ?float $plan): ?float {
    if ($plan === null || $plan <= 0 || $total === null) return null;
    return max($plan - $total, 0);
}

function clean_date(?string $d): string {
    if (!$d || $d === '0000-00-00') return '';
    return substr($d, 0, 10);
}

// Nama vendor. Nilai '0' dipakai sebagai placeholder "tidak ada vendor" → dianggap kosong.
// Dipaksa kapital agar konsisten di UI maupun database.
function vendor_value($v): string {
    $s = strtoupper(trim((string)($v ?? '')));
    if ($s === '' || $s === '0') return '';
    return $s;
}

// ── Skema → section mana yang ditampilkan di form ──
//    Survey selalu tampil. Trenching dan pulling ditentukan oleh nilai skema:
//      TRENCHING               → trenching saja
//      TRENCHING & AERIAL      → trenching + pulling
//      PULLING & TRENCHING     → trenching + pulling
//      AERIAL                  → pulling saja
//      PULLING                 → pulling saja
//    Nilai lain / kosong (mis. '0') → survey saja.
function skema_sections(?string $skema): array {
    $s = strtoupper(preg_replace('/\s+/', ' ', trim((string)($skema ?? ''))));

    $showTrenching = in_array($s, ['TRENCHING', 'TRENCHING & AERIAL', 'PULLING & TRENCHING', 'TRENCHING & PULLING AERIAL', 'TRENCHING & PULLING UNDERGROUND'], true);
    $showPulling   = in_array($s, ['PULLING', 'PULLING & TRENCHING', 'AERIAL', 'TRENCHING & AERIAL', 'TRENCHING & PULLING AERIAL', 'TRENCHING & PULLING UNDERGROUND', 'PULLING AERIAL', 'PULLING UNDERGROUND'], true);

    return ['trenching' => $showTrenching, 'pulling' => $showPulling];
}

// Nama section pulling berdasarkan skema:
//   mengandung AERIAL  → 'Pulling Aerial'
//   mengandung PULLING → 'Pulling Underground'
//   selain itu         → 'Pulling'
function pulling_label(?string $skema): string {
    $s = strtoupper(trim((string)($skema ?? '')));
    if (strpos($s, 'AERIAL') !== false)  return 'Pulling Aerial';
    if (strpos($s, 'PULLING') !== false) return 'Pulling Underground';
    return 'Pulling';
}

// Tanggal paling awal dari dua sumber (master_bii / progress_bii).
// Dipakai untuk tanggal START: pekerjaan dianggap mulai pada tanggal paling awal yang tercatat.
function earliest_date($a, $b): string {
    $a = clean_date($a);
    $b = clean_date($b);
    if ($a === '') return $b;
    if ($b === '') return $a;
    return ($a <= $b) ? $a : $b;
}

// Tanggal paling akhir dari dua sumber. Dipakai untuk tanggal FINISH.
function latest_date($a, $b): string {
    $a = clean_date($a);
    $b = clean_date($b);
    if ($a === '') return $b;
    if ($b === '') return $a;
    return ($a >= $b) ? $a : $b;
}

// Only BII users may use this endpoint
if (empty($_SESSION['user_id']) || ($_SESSION['access'] ?? '') !== 'BII') {
    json_out(['success' => false, 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
}

require_once __DIR__ . '/../../backend/config.php';

// Ekspresi agregat untuk menandai pasangan (ruas, fishbone) berstatus 'On Progress'.
// Status di progress_bii (p) diutamakan, fallback ke master_bii (m).
// Hasilnya 'On Progress' atau '' (MAX string), dipakai di SELECT dan ORDER BY.
$anyInProg = "MAX(CASE WHEN COALESCE(p." . C_GSC . ", m." . C_GSC . ") IN ('On Progress','In Progress') THEN 'On Progress' ELSE '' END)";

$action = $_GET['action'] ?? '';

switch ($action) {

    // ── List of segment (dipakai untuk filter ruas) ──
    case 'segment':
        $sql = 'SELECT DISTINCT ' . C_SEGMENT . ' AS segment FROM ' . T_MASTER .
               ' WHERE ' . C_SEGMENT . ' IS NOT NULL AND TRIM(' . C_SEGMENT . ") <> '' ORDER BY " . C_SEGMENT;
        $res  = mysqli_query($conn_mysql, $sql);
        $list = [];
        while ($r = mysqli_fetch_assoc($res)) $list[] = $r['segment'];
        json_out(['success' => true, 'data' => $list]);

    // ── List of ruas ──
    //    Difilter sesuai segment yang dipilih, HANYA yang general_status_construction
    //    BELUM 'Done' di master_bii maupun progress_bii.
    //    Ruas tanpa fishbone valid tidak ditampilkan karena tidak bisa melengkapi form.
    //    Badge 'On Progress' di ruas HANYA untuk segment BACKBONE (tidak punya fishbone).
    //    Segment lain: badge ada di fishbone, ruas diurutkan abjad biasa.
    case 'ruas':
        $segment = trim($_GET['segment'] ?? '');
        if ($segment === '') json_out(['success' => false, 'message' => 'Segment wajib dipilih.'], 400);

        // BACKBONE: tidak ada syarat fishbone, ruas cukup berdiri sendiri.
        $bb = is_backbone($segment);
        $stmt = mysqli_prepare($conn_mysql,
            'SELECT m.' . C_RUAS . ' AS ruas' . ($bb ? ', ' . $anyInProg . ' AS gsc' : '') . ' ' .
            'FROM ' . T_MASTER . ' m ' .
            ($bb ? 'LEFT JOIN ' . T_PROGRESS . ' p ON p.' . C_RUAS . ' = m.' . C_RUAS .
                   ' AND p.' . C_SEGMENT . ' = m.' . C_SEGMENT . ' ' : '') .
            'WHERE m.' . C_SEGMENT . ' = ?' .
            ' AND m.' . C_RUAS . " IS NOT NULL AND m." . C_RUAS . " <> ''" .
            ($bb ? '' :
                ' AND m.' . C_FISHBONE . " IS NOT NULL AND TRIM(m." . C_FISHBONE . ") <> ''" .
                " AND m." . C_FISHBONE . " <> '0'") .
            ' AND ' . not_done_filter_sql('m', $bb) .
            ' GROUP BY m.' . C_RUAS .
            // Ekspresi agregat langsung (bukan alias) agar MySQL tidak menolak ORDER BY.
            ' ORDER BY ' . ($bb ? order_in_progress_first($anyInProg) : '') . ' ruas'
        );
        // placeholder: segment + 2x nilai 'Done'
        $done = done_value();
        mysqli_stmt_bind_param($stmt, 'sss', $segment, $done, $done);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $list = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $list[] = ['value' => $r['ruas'],
                       'gsc'   => ($bb && is_in_progress($r['gsc'] ?? null)) ? 'On Progress' : null];
        }
        mysqli_stmt_close($stmt);
        json_out(['success' => true, 'data' => $list]);

    // ── Fishbone list filtered by ruas ──
    //    Filter 'belum Done' yang sama seperti ruas, supaya pasangan yang muncul konsisten.
    //    Fishbone berstatus 'On Progress' diurutkan paling atas.
    case 'fishbone':
        $ruas    = trim($_GET['ruas'] ?? '');
        $segment = trim($_GET['segment'] ?? '');
        if ($ruas === '') json_out(['success' => true, 'data' => []]);

        // '0' is used as a placeholder for rows without fishbone data → skip it
        $stmt = mysqli_prepare($conn_mysql,
            'SELECT m.' . C_FISHBONE . ' AS fishbone, ' . $anyInProg . ' AS gsc ' .
            'FROM ' . T_MASTER . ' m ' .
            'LEFT JOIN ' . T_PROGRESS . ' p ON p.' . C_RUAS . ' = m.' . C_RUAS .
                                                  ' AND p.' . C_FISHBONE . ' = m.' . C_FISHBONE .
                                                  ' AND p.' . C_SEGMENT . ' = m.' . C_SEGMENT . ' ' .
            'WHERE m.' . C_RUAS . ' = ?' .
            ' AND m.' . C_FISHBONE . " IS NOT NULL AND TRIM(m." . C_FISHBONE . ") <> ''" .
            " AND m." . C_FISHBONE . " <> '0'" .
            // Ruas bisa punya baris di lebih dari satu segment → batasi juga ke segment terpilih
            ($segment !== '' ? ' AND m.' . C_SEGMENT . ' = ?' : '') .
            ' AND ' . not_done_filter_sql('m') .
            ' GROUP BY m.' . C_FISHBONE .
            // Ekspresi agregat langsung, bukan alias 'gsc' (lihat catatan di atas).
            ' ORDER BY ' . order_in_progress_first($anyInProg) . ' fishbone'
        );
        $done = done_value();
        if ($segment !== '') {
            mysqli_stmt_bind_param($stmt, 'ssss', $ruas, $segment, $done, $done);
        } else {
            mysqli_stmt_bind_param($stmt, 'sss', $ruas, $done, $done);
        }
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $list = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $list[] = ['value' => $r['fishbone'], 'gsc' => is_in_progress($r['gsc']) ? 'On Progress' : null];
        }
        mysqli_stmt_close($stmt);
        json_out(['success' => true, 'data' => $list]);

    // ── Survey + trenching + pulling data for selected segment + ruas + fishbone ──
    //    plan_civil_m     : from master_bii   (read-only comparison target)
    //    trench/pulling   : from progress_bii (satu baris per segment+ruas+fishbone,
    //                        nilainya sudah hasil SUM dailprog_bii)
    //    *_status / gsc   : from progress_bii (ditulis saat submit)
    case 'detail':
        $ruas     = trim($_GET['ruas'] ?? '');
        $fishbone = trim($_GET['fishbone'] ?? '');
        $segment  = trim($_GET['segment'] ?? '');
        $bb = is_backbone($segment);   // BACKBONE: fishbone tidak dipakai (NULL)
        if ($ruas === '' || $segment === '' || (!$bb && $fishbone === '')) {
            json_out(['success' => false, 'message' => $bb ? 'Segment dan ruas wajib dipilih.' : 'Segment, ruas dan fishbone wajib dipilih.'], 400);
        }

        $sql = 'SELECT m.' . C_SURVEY_S . ' AS m_survey_status, m.' . C_SURVEY_D . ' AS m_finish_survey, ' .
                      'm.' . C_PLAN . ' AS plan, m.' . C_SEGMENT . ' AS segment, m.' . C_SKEMA . ' AS skema, ' .
                      'm.' . C_GSC . ' AS m_gsc, ' .
                      'p.' . C_PID . ' AS progress_id, ' .
                      'p.' . C_PLAN_W . ' AS p_plan, p.' . C_SKEMA . ' AS p_skema, ' .
                      'm.' . C_TYPE_C . ' AS m_cable, p.' . C_TYPE_C . ' AS p_cable, p.' . C_CABLE_Q . ' AS p_cable_qty, ' .
                      'p.' . C_SURVEY_S . ' AS p_survey_status, p.' . C_SURVEY_D . ' AS p_finish_survey, ' .
                      'p.' . C_ST_TRA . ' AS p_trenching_status, p.' . C_ST_PUA . ' AS p_pulling_status, ' .
                      'p.' . C_GSC . ' AS p_gsc, ' .
                      'p.' . C_TRENCH . ' AS total_trenching, ' .
                      'p.' . C_PULL . ' AS total_pulling, ' .
                      'm.' . C_ST_TR . ' AS m_st_tr, p.' . C_ST_TR . ' AS p_st_tr, ' .
                      'm.' . C_FN_TR . ' AS m_fn_tr, p.' . C_FN_TR . ' AS p_fn_tr, ' .
                      'm.' . C_ST_PU . ' AS m_st_pu, p.' . C_ST_PU . ' AS p_st_pu, ' .
                      'm.' . C_FN_PU . ' AS m_fn_pu, p.' . C_FN_PU . ' AS p_fn_pu, ' .
                      'm.' . C_VEN_TR . ' AS m_ven_tr, p.' . C_VEN_TR . ' AS p_ven_tr, ' .
                      'm.' . C_VEN_PU . ' AS m_ven_pu, p.' . C_VEN_PU . ' AS p_ven_pu, p.' . C_REMARKS . ' AS p_remarks ' .
               'FROM ' . T_MASTER . ' m ' .
               'LEFT JOIN ' . T_PROGRESS . ' p ON p.' . C_RUAS . ' = m.' . C_RUAS .
                                                  ($bb ? '' : ' AND p.' . C_FISHBONE . ' = m.' . C_FISHBONE) .
                                                  ' AND p.' . C_SEGMENT . ' = m.' . C_SEGMENT . ' ' .
               'WHERE m.' . C_SEGMENT . ' = ? AND m.' . C_RUAS . ' = ? ' . ($bb ? '' : 'AND m.' . C_FISHBONE . ' = ? ') .
               'AND ' . not_done_filter_sql('m', $bb) . ' ' .
               'LIMIT 1';

        $stmt = mysqli_prepare($conn_mysql, $sql);
        if ($stmt === false)
            json_out(['success' => false, 'message' => 'Query detail gagal: ' . mysqli_error($conn_mysql)], 500);
        $done = done_value();
        // segment + ruas + fishbone + 2x nilai 'Done'
        if ($bb) mysqli_stmt_bind_param($stmt, 'ssss', $segment, $ruas, $done, $done);
        else     mysqli_stmt_bind_param($stmt, 'sssss', $segment, $ruas, $fishbone, $done, $done);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$row) json_out(['success' => false, 'message' => 'Data tidak ditemukan atau sudah berstatus Done.'], 404);

        // Skema & plan efektif: yang ada value (progress_bii diutamakan, plan 0 dianggap kosong).
        // Bila keduanya kosong di master dan progress, form membuka field agar user mengisinya.
        $skemaEff = pick_skema($row['p_skema'], $row['skema']);
        $plan     = pick_plan($row['p_plan'], $row['plan']);
        $segs     = skema_sections($skemaEff);

        // Cable: progress_bii diutamakan, fallback master_bii. Type '0' / kosong = belum ada
        // (form membuka dropdown). Qty hanya tersimpan di progress_bii.cable_qty.
        $cableList = cable_pairs($row['p_cable'], $row['p_cable_qty'])
                  ?: cable_pairs($row['m_cable'], $row['p_cable_qty']);
        $pid    = trim((string)($row['progress_id'] ?? ''));

        // Total meter: hanya ada bila sudah ada baris progress_bii
        $tr = ($row['total_trenching'] === null) ? null : num_or_null($row['total_trenching']);
        $pu = ($row['total_pulling'] === null)   ? null : num_or_null($row['total_pulling']);

        // Status: progress_bii adalah yang otoritatif karena diisi saat submit
        $surveyStatus = ($row['p_survey_status'] !== null) ? $row['p_survey_status'] : $row['m_survey_status'];
        $trStatus     = $segs['trenching'] ? $row['p_trenching_status'] : null;
        $puStatus     = $segs['pulling']   ? $row['p_pulling_status']   : null;
        $gsc          = ($row['p_gsc'] !== null) ? $row['p_gsc'] : $row['m_gsc'];

        $finishSurvey = latest_date($row['m_finish_survey'], $row['p_finish_survey']);

        // Tanggal start = paling awal antara master & progress, finish = paling akhir
        $startTr = earliest_date($row['m_st_tr'], $row['p_st_tr']);
        $finishTr = latest_date($row['m_fn_tr'], $row['p_fn_tr']);
        $startPu = earliest_date($row['m_st_pu'], $row['p_st_pu']);
        $finishPu = latest_date($row['m_fn_pu'], $row['p_fn_pu']);

        // Vendor: nilai di progress_bii menang. NULL = belum pernah diisi → pakai master.
        // String kosong berarti user sengaja mengosongkan, jadi tidak dikembalikan ke master.
        $venTr = ($row['p_ven_tr'] !== null) ? vendor_value($row['p_ven_tr']) : vendor_value($row['m_ven_tr']);
        $venPu = ($row['p_ven_pu'] !== null) ? vendor_value($row['p_ven_pu']) : vendor_value($row['m_ven_pu']);

        json_out(['success' => true, 'data' => [
            'ruas'             => $ruas,
            'fishbone'         => $bb ? null : $fishbone,
            'segment'          => $row['segment'],
            'progress_id'      => $pid,
            'skema'            => $segs,
            'skema_value'      => canonical_skema($skemaEff),
            'skema_locked'     => $skemaEff !== null,
            'skema_options'    => SKEMA_OPTIONS,
            'plan_civil_work'  => $plan,
            'plan_locked'      => $plan !== null,
            'cable_list'       => $cableList,
            'cable_locked'     => !empty($cableList),
            'cable_options'    => CABLE_OPTIONS,
            'pulling_label'    => pulling_label($skemaEff),
            'survey_status'    => $surveyStatus,
            'finish_survey'    => $finishSurvey,
            // terkunci bila status Done ATAU tanggal survey sudah pernah diisi
            'survey_locked'    => is_done($surveyStatus) || $finishSurvey !== '',
            'general_status_construction' => $gsc,
            'plan_civil_m'     => $plan,
            'total_trenching'  => $tr,
            'total_pulling'    => $pu,
            'remaining_trenching' => remaining($tr, $plan),
            'remaining_pulling'   => remaining($pu, $plan),
            // 'Done' hanya bila tanggal finish terisi (bukan karena mencapai plan)
            'trenching_status'  => $trStatus,
            'pulling_status'   => $puStatus,
            'trenching_done'   => is_done($trStatus),
            'pulling_done'     => is_done($puStatus),
            'start_trenching'  => $startTr,
            'finish_trenching' => $finishTr,
            'start_pulling'    => $startPu,
            'finish_pulling'   => $finishPu,
            // tanggal yang sudah terisi tidak bisa diubah lagi
            'start_trenching_locked'  => $startTr  !== '',
            'finish_trenching_locked' => $finishTr !== '',
            'start_pulling_locked'    => $startPu  !== '',
            'finish_pulling_locked'   => $finishPu !== '',
            'vendor_trenching' => $venTr,
            'vendor_pulling'   => $venPu,
            // Remark tersimpan di progress_bii (NULL = belum pernah diisi)
            'remark'           => trim((string)($row['p_remarks'] ?? '')),
        ]]);

    default:
        json_out(['success' => false, 'message' => 'Action tidak dikenal.'], 400);
}