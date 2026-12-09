<?php
// ──────────────────────────────────────────────
//  pages/bii/bii_page.php — BII form (view only)
//  Data comes from API/bii/get_list.php
//  Only accessible by users with access = 'BII'
// ──────────────────────────────────────────────
session_start();

if (empty($_SESSION['user_id']) || ($_SESSION['access'] ?? '') !== 'BII') {
    header('Location: ../../login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>BII &middot; Progress Konstruksi</title>
<style>
  /* ── Design tokens ── */
  :root {
    --bg:#f3f5f9; --card:#ffffff; --text:#0f1b2d; --muted:#64728a; --line:#e2e7ef;
    --field:#f8fafc;
    --accent:#1f2937; --accent-2:#475569; --accent-soft:rgba(31,41,55,.08); --on-accent:#fff;
    --ok:#15803d; --warn:#b45309; --err:#b91c1c;
    --hero:linear-gradient(120deg,#0f172a 0%,#1f2937 55%,#334155 100%);
    --shadow:0 1px 2px rgba(15,27,45,.05),0 8px 24px rgba(15,27,45,.06);
    --radius:14px;
    --radio:#2563eb;
  }
  @media (prefers-color-scheme: dark) {
    :root { --bg:#0b111b; --card:#131b28; --text:#e7edf6; --muted:#8c9bb0; --line:#25303f; --field:#0f1622;
            --accent:#9fb0c7; --accent-2:#bccadc; --accent-soft:rgba(159,176,199,.14); --on-accent:#0b111b;
            --ok:#4ade80; --warn:#fbbf24; --err:#f87171; --shadow:0 8px 24px rgba(0,0,0,.35); --radio:#60a5fa; }
  }
  * { box-sizing:border-box; }
  html { -webkit-text-size-adjust:100%; }
  body { margin:0; font-family:Inter,"Segoe UI",system-ui,-apple-system,Roboto,sans-serif; font-size:14px; line-height:1.5;
         background:var(--bg); color:var(--text); }

  /* ── Header ── */
  header { position:sticky; top:0; z-index:60; display:flex; justify-content:space-between; align-items:center; gap:12px;
           padding:12px clamp(16px,4vw,32px); background:var(--hero); color:#fff; box-shadow:0 2px 14px rgba(8,20,40,.25); }
  .brand { display:flex; align-items:center; gap:12px; min-width:0; }
  .brand-mark { flex:none; width:36px; height:36px; display:grid; place-items:center; border-radius:10px; font-weight:800; font-size:15px;
                letter-spacing:.5px; background:rgba(255,255,255,.16); border:1px solid rgba(255,255,255,.28); }
  .brand-text { min-width:0; }
  header h1 { font-size:16px; font-weight:700; letter-spacing:.2px; margin:0; line-height:1.2; }
  .brand-sub { font-size:12px; opacity:.75; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .head-right { display:flex; align-items:center; gap:14px; flex:none; }
  header a { color:#fff; font-size:13px; font-weight:600; text-decoration:none; padding:7px 14px; border-radius:8px;
             background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.25); transition:background .15s; }
  header a:hover { background:rgba(255,255,255,.26); }

  /* ── Layout & cards ── */
  main { max-width:760px; margin:28px auto 56px; padding:0 16px; display:grid; gap:18px; }
  #form-wrap { display:grid; gap:18px; }
  section { position:relative; background:var(--card); border:1px solid var(--line); border-radius:var(--radius);
            padding:22px 24px; box-shadow:var(--shadow); overflow:visible; }
  section::before { content:""; position:absolute; left:0; top:22px; bottom:22px; width:3px; border-radius:0 3px 3px 0;
                    background:linear-gradient(var(--accent),var(--accent-2)); }
  section h2 { display:flex; align-items:center; gap:10px; font-size:16px; font-weight:700; margin:0 0 18px; letter-spacing:.1px; }
  section h2 span { display:inline-grid; place-items:center; min-width:26px; height:26px; padding:0 6px; border-radius:8px;
                    font-size:12px; font-weight:700; color:var(--accent); background:var(--accent-soft); margin:0; }

  /* ── Form controls ── */
  label { display:block; font-size:12px; font-weight:600; letter-spacing:.3px; text-transform:uppercase; color:var(--muted); margin:16px 0 6px; }
  label:first-of-type { margin-top:0; }
  input, select, textarea { width:100%; padding:10px 12px; font:inherit; font-size:14px; color:var(--text); background:var(--field);
                  border:1px solid var(--line); border-radius:9px; transition:border-color .15s, box-shadow .15s, background .15s; }
  textarea { min-height:90px; resize:vertical; line-height:1.5; }
  input:hover:not(:disabled), select:hover:not(:disabled), textarea:hover:not(:disabled) { border-color:var(--accent-2); }
  input:focus, select:focus, textarea:focus { outline:none; border-color:var(--accent); background:var(--card); box-shadow:0 0 0 3px var(--accent-soft); }
  input:disabled, select:disabled, textarea:disabled { opacity:.55; cursor:not-allowed; }
  input::placeholder { color:var(--muted); opacity:.8; }
  .hint { font-size:12px; margin-top:6px; min-height:16px; color:var(--muted); }
  .hint.err { color:var(--err); }
  .badge { display:inline-flex; align-items:center; padding:3px 11px; border-radius:20px; font-size:12px; font-weight:600;
           color:var(--muted); background:var(--field); border:1px solid var(--line); }
  .badge.done { color:var(--ok); border-color:var(--ok); background:color-mix(in srgb,var(--ok) 10%,transparent); }
  .badge.pending { color:var(--warn); border-color:var(--warn); background:color-mix(in srgb,var(--warn) 10%,transparent); }
  .row { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
  .inline { display:flex; align-items:center; gap:10px; }
  .inline input { flex:1; }
  .inline .badge { white-space:nowrap; }
  .empty { color:var(--muted); font-size:13px; padding:14px; text-align:center; background:var(--field); border:1px dashed var(--line); border-radius:9px; }

  /* ── Buttons ── */
  button { margin-top:14px; padding:10px 20px; font:inherit; font-size:14px; font-weight:600; color:var(--on-accent);
           background:linear-gradient(135deg,var(--accent),var(--accent-2)); border:0; border-radius:9px; cursor:pointer;
           box-shadow:0 2px 8px rgba(15,27,45,.18); transition:transform .12s, box-shadow .15s, filter .15s; }
  button:hover:not(:disabled) { filter:brightness(1.08); box-shadow:0 4px 14px rgba(15,27,45,.25); }
  button:active:not(:disabled) { transform:translateY(1px); }
  button:focus-visible { outline:3px solid var(--accent-soft); outline-offset:2px; }
  button:disabled { opacity:.45; cursor:not-allowed; box-shadow:none; }
  #btn-submit { width:100%; margin-top:0; padding:13px; font-size:15px; letter-spacing:.3px; }
  .msg { font-size:13px; margin-top:10px; min-height:18px; font-weight:500; }
  .msg.ok { color:var(--ok); } .msg.err { color:var(--err); }

  /* ── Checkbox ── */
  input[type="checkbox"] { width:20px; height:20px; accent-color:var(--ok); cursor:pointer; padding:0; }
  input[type="checkbox"]:disabled { cursor:not-allowed; }
  .check-row { display:flex; align-items:center; justify-content:space-between; gap:10px; margin:18px 0 6px; padding:11px 14px;
               background:var(--field); border:1px solid var(--line); border-radius:9px; }
  .check-row label { margin:0; }

  /* ── Searchable combo box ── */
  .combo-wrap { position:relative; }
  .combo-wrap input { padding-right:36px; }
  .combo-toggle { position:absolute; top:50%; right:6px; transform:translateY(-50%); margin:0; padding:5px 9px; font-size:14px; line-height:1;
                  color:var(--muted); background:transparent; border:0; border-radius:6px; box-shadow:none; }
  .combo-toggle:hover:not(:disabled) { color:var(--accent); background:var(--accent-soft); filter:none; box-shadow:none; }
  .combo-drop { display:none; position:absolute; top:calc(100% + 6px); left:0; right:0; z-index:80; max-height:250px; overflow-y:auto;
                background:var(--card); border:1px solid var(--line); border-radius:11px; box-shadow:0 16px 40px rgba(15,27,45,.22); padding:4px; }
  .combo-drop.show { display:block; }
  .combo-drop-item { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:9px 11px; font-size:13.5px;
                     line-height:1.35; cursor:pointer; border-radius:8px; }
  .combo-drop-item:hover, .combo-drop-item.active { background:var(--accent-soft); }
  .combo-drop-item mark { background:transparent; color:var(--accent); font-weight:700; }
  .combo-drop-text { flex:1; min-width:0; }
  .combo-drop-badge { flex:none; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; white-space:nowrap;
                      color:var(--warn); background:color-mix(in srgb,var(--warn) 12%,transparent); border:1px solid var(--warn); }
  .combo-more { padding:8px 11px; font-size:12px; color:var(--muted); border-top:1px solid var(--line); }
  .combo-empty { padding:12px 11px; font-size:13px; color:var(--muted); }

  /* ── Cable type (survey) ── */
  .cable-row { display:grid; grid-template-columns:minmax(0,1fr) 110px auto; gap:8px; align-items:center; margin-bottom:8px; }
  .cable-row button { margin:0; padding:9px 12px; line-height:1; color:var(--err); background:transparent; border:1px solid var(--line); box-shadow:none; }
  .cable-row button:hover:not(:disabled) { background:color-mix(in srgb,var(--err) 10%,transparent); border-color:var(--err); filter:none; box-shadow:none; }
  #cable-add { margin:2px 0 0; padding:8px 14px; font-size:13px; color:var(--accent); background:transparent; border:1px dashed var(--accent-2); box-shadow:none; }
  #cable-add:hover:not(:disabled) { background:var(--accent-soft); filter:none; box-shadow:none; }

  /* ── Modal ── */
  .modal-overlay { position:fixed; inset:0; z-index:200; display:flex; align-items:center; justify-content:center; padding:16px;
                   background:rgba(8,16,30,.62); backdrop-filter:blur(4px); }
  .modal { width:100%; max-width:440px; max-height:90vh; overflow:auto; background:var(--card); border:1px solid var(--line);
           border-radius:18px; padding:26px 28px; box-shadow:0 28px 70px rgba(8,16,30,.4); border-top:4px solid var(--accent); }
  .modal h2 { font-size:18px; margin:0 0 4px; }
  .modal p.sub { margin:0 0 18px; font-size:13px; color:var(--muted); }
  .seg-list { display:grid; gap:8px; }
  .seg-opt { display:flex; align-items:center; gap:11px; padding:12px 14px; font-size:14px; font-weight:500; cursor:pointer;
             border:1px solid var(--line); border-radius:11px; background:var(--field); transition:all .15s; }
  .seg-opt:hover { border-color:var(--accent-2); transform:translateY(-1px); }
  .seg-opt.sel { border-color:var(--accent); background:var(--accent-soft); box-shadow:0 0 0 3px var(--accent-soft); }
  .seg-opt input[type="radio"] { -webkit-appearance:none; appearance:none; flex:none; width:18px; height:18px; margin:0; padding:0;
                                 border:2px solid var(--line); border-radius:50%; background:var(--card); cursor:pointer; transition:all .15s; }
  .seg-opt input[type="radio"]:hover { border-color:var(--radio); }
  .seg-opt input[type="radio"]:checked { border-color:var(--radio); background:var(--radio); box-shadow:inset 0 0 0 3px var(--card); }
  .seg-opt .meta { margin-left:auto; font-size:12px; color:var(--muted); }
  .modal-actions { display:flex; justify-content:flex-end; margin-top:20px; }
  .modal-msg { font-size:12.5px; margin-top:10px; min-height:17px; color:var(--err); }
  .modal .kv { display:flex; align-items:baseline; justify-content:space-between; gap:14px; padding:10px 0; font-size:13px; border-bottom:1px solid var(--line); }
  .modal .kv:last-of-type { border-bottom:none; }
  .modal .kv span { color:var(--muted); flex:none; }
  .modal .kv strong { text-align:right; word-break:break-word; }
  #ok-pid { font-size:15px; color:var(--accent); letter-spacing:.5px; }
  .modal code { padding:1px 6px; font-size:12px; background:var(--field); border:1px solid var(--line); border-radius:5px; }

  /* ── Segment chip ── */
  .seg-chip { display:inline-flex; align-items:center; gap:8px; margin-bottom:16px; padding:5px 6px 5px 13px; font-size:13px; font-weight:600;
              border:1px solid var(--accent); border-radius:20px; color:var(--accent); background:var(--accent-soft); }
  .seg-chip button { margin:0; padding:3px 12px; font-size:12px; color:var(--accent); background:transparent; border:1px solid currentColor;
                     border-radius:20px; box-shadow:none; }
  .seg-chip button:hover:not(:disabled) { background:var(--accent-soft); filter:none; box-shadow:none; }
  #form-wrap.locked { display:none; }
  section h2 b { font-weight:inherit; }
  section h2 .badge { margin-left:auto; min-width:0; height:auto; padding:3px 11px; font-size:12px; }
  .badge[hidden] { display:none; }
  select { appearance:none; -webkit-appearance:none; cursor:pointer; padding-right:34px;
           background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' fill='none' stroke='%2364728a' stroke-width='1.8' stroke-linecap='round'/%3E%3C/svg%3E");
           background-repeat:no-repeat; background-position:right 12px center; }

  @media (max-width:560px) {
    .brand-sub { display:none; }
    section { padding:18px 16px; }
    .modal { padding:22px 18px; }
  }
</style>
</head>
<body>

<header>
  <div class="brand">
    <div class="brand-mark">BII</div>
    <div class="brand-text">
      <h1>Progress Konstruksi</h1>
      <div class="brand-sub">Masuk sebagai <?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
    </div>
  </div>
  <div class="head-right">
    <a href="../logout.php">Logout</a>
  </div>
</header>

<!-- ── POPUP: konfirmasi submit berhasil ── -->
<div class="modal-overlay" id="ok-modal" style="display:none">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ok-modal-title">
    <h2 id="ok-modal-title">Berhasil Tersimpan</h2>
    <p class="sub">Data sudah masuk ke database.</p>

    <div class="kv">
      <span>Progress ID</span>
      <strong id="ok-pid">—</strong>
    </div>
    <div class="kv">
      <span>Segment</span>
      <strong id="ok-segment">—</strong>
    </div>
    <div class="kv">
      <span>Ruas</span>
      <strong id="ok-ruas">—</strong>
    </div>
    <div class="kv">
      <span>Fishbone</span>
      <strong id="ok-fishbone">—</strong>
    </div>
    <div class="kv">
      <span>General Status</span>
      <strong id="ok-gsc">—</strong>
    </div>
    <div class="kv">
      <span>Tanggal submit</span>
      <strong id="ok-date">—</strong>
    </div>
    <div class="kv">
      <span>Log hari ini</span>
      <strong id="ok-rows">—</strong>
    </div>

    <div class="modal-actions">
      <button type="button" id="btn-ok-close">Selesai</button>
    </div>
  </div>
</div>

<!-- ── POPUP: pilih segment ── -->
<div class="modal-overlay" id="seg-modal">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="seg-modal-title">
    <h2 id="seg-modal-title">Pilih Segment</h2>
    <p class="sub">Pilih satu segment untuk memulai pengisian. Daftar ruas akan difilter sesuai segment ini.</p>
    <div class="seg-list" id="seg-list"></div>
    <div class="modal-msg" id="seg-msg"></div>
    <div class="modal-actions">
      <button type="button" id="btn-seg-next" disabled>Next</button>
    </div>
  </div>
</div>

<main>

  <div id="form-wrap" class="locked">

  <!-- 1. AREA INFORMATION -->
  <section id="sec-area">
    <h2>Area Information</h2>

    <div class="seg-chip" id="seg-chip" hidden>
      <span id="seg-chip-label"></span>
      <button type="button" id="btn-seg-change">Ganti</button>
    </div>

    <label for="ruas">Ruas</label>
    <div class="combo-wrap">
      <input id="ruas" placeholder="— Pilih segment terlebih dahulu —" autocomplete="off" disabled
             role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="ruas-drop">
      <button type="button" class="combo-toggle" id="ruas-toggle" aria-label="Tampilkan daftar ruas" tabindex="-1" disabled>&#9662;</button>
      <div class="combo-drop" id="ruas-drop" role="listbox" aria-label="Daftar ruas"></div>
    </div>
    <div id="ruas-hint" class="hint"></div>

    <div id="fishbone-field">
    <label for="fishbone-search">Fishbone</label>
    <div class="combo-wrap">
      <input id="fishbone-search" placeholder="— Pilih ruas terlebih dahulu —" autocomplete="off" disabled
             role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="fishbone-drop">
      <button type="button" class="combo-toggle" id="fishbone-toggle" aria-label="Tampilkan daftar fishbone" tabindex="-1" disabled>&#9662;</button>
      <div class="combo-drop" id="fishbone-drop" role="listbox" aria-label="Daftar fishbone"></div>
    </div>
    <div id="fishbone-hint" class="hint"></div>
    </div>
  </section>

  <!-- 2. SURVEY -->
  <section id="sec-survey">
    <h2>Survey</h2>
    <div id="survey-empty" class="empty">Pilih ruas dan fishbone untuk menampilkan data survey.</div>

    <div id="survey-body" hidden>
      <label for="skema">Skema</label>
      <select id="skema" disabled>
        <option value="">— Pilih skema —</option>
        <option value="Trenching &amp; Pulling Aerial">Trenching &amp; Pulling Aerial</option>
        <option value="Trenching">Trenching</option>
        <option value="Trenching &amp; Pulling Underground">Trenching &amp; Pulling Underground</option>
        <option value="Pulling Aerial">Pulling Aerial</option>
        <option value="Pulling Underground">Pulling Underground</option>
      </select>
      <div id="skema-hint" class="hint"></div>

      <label for="plan_civil_work">Plan Civil Work (meter)</label>
      <input type="number" id="plan_civil_work" min="1" step="1" inputmode="numeric" placeholder="0" disabled>
      <div id="plan-hint" class="hint"></div>

      <div class="row">
        <label for="finish_survey" style="margin:0">Finish Survey</label>
        <span id="survey-badge" class="badge"></span>
      </div>
      <input type="date" id="finish_survey">
      <div id="survey-note" class="hint"></div>
    </div>
  </section>

  <!-- 3. TRENCHING -->
  <section id="sec-trenching">
    <h2>Trenching<span id="trenching-status" class="badge done" hidden>Done</span></h2>
    <div id="trenching-empty" class="empty">Pilih ruas dan fishbone untuk menampilkan data trenching.</div>

    <div id="trenching-body" hidden>
      <label for="trenching-vendor" id="trenching-lbl-vendor">Vendor Trenching</label>
      <select id="trenching-vendor"></select>
      <div id="trenching-vendor-hint" class="hint"></div>

      <label for="trenching-start">Trenching Start</label>
      <input type="date" id="trenching-start">
      <div id="trenching-start-hint" class="hint"></div>

      <label for="trenching-input" id="trenching-lbl-today">Trenching Today (meter)</label>
      <div class="inline">
        <input type="number" id="trenching-input" min="0" step="1" inputmode="numeric">
        <span id="trenching-badge" class="badge"></span>
      </div>
      <div id="trenching-hint" class="hint"></div>

      <div class="check-row">
        <label for="trenching-finish">Trenching Finish</label>
        <input type="checkbox" id="trenching-finish">
      </div>
      <div id="trenching-finish-hint" class="hint"></div>
    </div>
  </section>

  <!-- 4. PULLING -->
  <section id="sec-pulling">
    <h2><b id="pulling-title">Pulling</b><span id="pulling-status" class="badge done" hidden>Done</span></h2>
    <div id="pulling-empty" class="empty">Pilih ruas dan fishbone untuk menampilkan data pulling.</div>

    <div id="pulling-body" hidden>
      <label for="pulling-vendor" id="pulling-lbl-vendor">Vendor Pulling</label>
      <select id="pulling-vendor"></select>
      <div id="pulling-vendor-hint" class="hint"></div>

      <label>Cable Type &amp; Qty</label>
      <div id="cable-list"></div>
      <button type="button" id="cable-add" hidden>+ Add Cable</button>
      <div id="cable-hint" class="hint"></div>

      <label for="pulling-start" id="pulling-lbl-start">Pulling Start</label>
      <input type="date" id="pulling-start">
      <div id="pulling-start-hint" class="hint"></div>

      <label for="pulling-input" id="pulling-lbl-today">Pulling Today (meter)</label>
      <div class="inline">
        <input type="number" id="pulling-input" min="0" step="1" inputmode="numeric">
        <span id="pulling-badge" class="badge"></span>
      </div>
      <div id="pulling-hint" class="hint"></div>

      <div class="check-row">
        <label for="pulling-finish" id="pulling-lbl-finish">Pulling Finish</label>
        <input type="checkbox" id="pulling-finish">
      </div>
      <div id="pulling-finish-hint" class="hint"></div>
    </div>
  </section>

  <!-- REMARK -->
  <section id="sec-remark">
    <h2>Remark</h2>
    <label for="remark">Catatan</label>
    <textarea id="remark" maxlength="1000" placeholder="Tulis catatan jika diperlukan" disabled></textarea>
    <div id="remark-hint" class="hint"></div>
  </section>

  <!-- SUBMIT -->
  <div>
    <div id="survey-need" class="hint err"></div>
    <button id="btn-submit" type="button" disabled>Submit</button>
    <div id="submit-msg" class="msg"></div>
  </div>

  </div><!-- /form-wrap -->

</main>

<script>
(() => {
  const API_URL     = '../../API/bii/get_list.php';
  const SUBMIT_URL  = '../../API/bii/submit.php';
  const MAX_DROP = 80;

  const $ = id => document.getElementById(id);
  const ruasEl = $('ruas'), fishEl = $('fishbone-search'), fishBtn = $('fishbone-toggle');
  const ruasDrop = $('ruas-drop'), fishDrop = $('fishbone-drop');

  let activeRuas = '';          // ruas canonical yang sedang aktif
  let activeSegment = '';      // segment yang dipilih di popup
  const isBackbone = () => String(activeSegment || '').trim().toUpperCase() === 'BACKBONE';
  // Segment BACKBONE: hanya pilih ruas, field Fishbone disembunyikan (fishbone dikirim NULL).
  function applyFishboneVisibility() { $('fishbone-field').hidden = isBackbone(); }
  let current = null;           // detail ruas + fishbone terpilih

  const SEGMENTS = ['survey', 'trenching', 'pulling'];

  // Nama section pulling mengikuti skema: 'Pulling Aerial' / 'Pulling Underground'.
  let pullingWord = 'Pulling';
  function setPullingLabels(w) {
    pullingWord = w || 'Pulling';
    $('pulling-title').textContent      = pullingWord;
    $('pulling-lbl-vendor').textContent = 'Vendor ' + pullingWord;
    $('pulling-lbl-start').textContent  = pullingWord + ' Start';
    $('pulling-lbl-today').textContent  = pullingWord + ' Today (meter)';
    $('pulling-lbl-finish').textContent = pullingWord + ' Finish';
  }

  // Daftar vendor sesuai segment (nilai disimpan KAPITAL, label tampil apa adanya).
  function vendorOptions() {
    const seg = String(activeSegment || '').trim().toUpperCase();
    const names = seg === 'BACKBONE' ? ['MAS', 'RBN', 'MIS', 'Mandor BII'] : ['QN', '3Nova', 'Mandor BII'];
    return names.map(n => ({ value: n.toUpperCase(), label: n }));
  }

  // Section mana yang boleh tampil, sesuai skema dari master_bii.
  // Nilai ini dikirim API pada field `skema` (survey selalu tampil).
  function applySkema(skema) {
    const show = { trenching: !!(skema && skema.trenching), pulling: !!(skema && skema.pulling) };
    $('sec-trenching').hidden = !show.trenching;
    $('sec-pulling').hidden   = !show.pulling;
    return show;
  }
  const fmt = n => Number(n).toLocaleString('id-ID');
  const norm = s => String(s ?? '').trim().replace(/\s+/g, ' ').toLowerCase();
  const escHtml = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  async function api(action, params = {}, options = {}) {
    const res = await fetch(API_URL + '?' + new URLSearchParams({ action, ...params }), options);
    if (res.status === 401) { window.location.href = '../../login.php'; return { success:false, message:'Sesi berakhir.' }; }
    const json = await res.json().catch(() => ({ success:false, message:'Respon server tidak valid.' }));
    if (!res.ok && !json.message) json.message = 'Terjadi kesalahan (' + res.status + ').';
    return json;
  }

  // POST ke submit.php (menyimpan survey + trenching + pulling sekaligus)
  async function postSubmit(payload) {
    let res;
    try {
      res = await fetch(SUBMIT_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
    } catch (e) {
      return { success: false, message: 'Tidak dapat terhubung ke server.' };
    }
    if (res.status === 401) { window.location.href = '../../login.php'; return { success: false, message: 'Sesi berakhir.' }; }
    return res.json().catch(() => ({ success: false, message: 'Respon server tidak valid.' }));
  }

  function resetDetail(emptyText) {
    current = null;
    $('sec-trenching').hidden = true;
    $('sec-pulling').hidden   = true;
    SEGMENTS.forEach(k => {
      const b = $(k + '-body');
      if (b) b.hidden = true;
      const e = $(k + '-empty');
      if (e) {
        e.hidden = false;
        e.textContent = emptyText || ((isBackbone() ? 'Pilih ruas' : 'Pilih ruas dan fishbone') + ' untuk menampilkan data ' + k + '.');
      }
    });

    // Kosongkan SELURUH field form supaya tidak ada sisa nilai dari pasangan
    // sebelumnya: input meteran, tanggal start, checkbox finish, vendor,
    // badge, dan semua hint. renderSurvey/renderProgress/renderVendor akan
    // mengisi ulang nanti begitu fishbone berikutnya dipilih.
    const surveyDate = $('finish_survey');
    if (surveyDate) { surveyDate.value = ''; surveyDate.disabled = true; }
    const surveyBadge = $('survey-badge');
    if (surveyBadge) { surveyBadge.textContent = ''; surveyBadge.className = 'badge'; }
    const surveyNote = $('survey-note');
    if (surveyNote) surveyNote.textContent = '';
    // Skema & plan civil work: kosongkan dan kunci sampai detail dimuat
    const skemaEl = $('skema'), planEl = $('plan_civil_work');
    if (skemaEl) {
      skemaEl.querySelectorAll('option[data-dyn]').forEach(o => o.remove());
      skemaEl.value = ''; skemaEl.disabled = true;
    }
    if (planEl) { planEl.value = ''; planEl.disabled = true; }
    if ($('skema-hint')) $('skema-hint').textContent = '';
    if ($('plan-hint'))  $('plan-hint').textContent = '';
    if ($('cable-list')) $('cable-list').innerHTML = '';
    if ($('cable-add'))  $('cable-add').hidden = true;
    if ($('cable-hint')) $('cable-hint').textContent = '';

    // Hanya trenching & pulling punya input meteran/tanggal/vendor.
    ['trenching', 'pulling'].forEach(k => {
      const meter = $(k + '-input'), start = $(k + '-start'), fin = $(k + '-finish');
      const vend  = $(k + '-vendor'), badge = $(k + '-badge');
      if (meter) { meter.type = 'number'; meter.dataset.done = ''; meter.value = ''; meter.disabled = true; meter.removeAttribute('max'); meter.placeholder = ''; }
      const stBadge = $(k + '-status'); if (stBadge) stBadge.hidden = true;
      if (start) { start.value = ''; start.disabled = true; start.removeAttribute('max'); }
      if (fin)   { fin.checked = false; fin.disabled = true; }
      if (vend)  { vend.value = ''; }
      if (badge) { badge.textContent = ''; badge.className = 'badge'; }
      [$(k + '-hint'), $(k + '-start-hint'), $(k + '-finish-hint'), $(k + '-vendor-hint')]
        .forEach(el => { if (el) el.textContent = ''; });
    });

    const rm = $('remark');
    if (rm) { rm.value = ''; rm.disabled = true; }
    if ($('remark-hint')) $('remark-hint').textContent = '';

    $('btn-submit').disabled = true;
    if ($('survey-need')) $('survey-need').textContent = '';
    $('submit-msg').textContent = '';
  }

  // ── Highlight the matched substring inside a dropdown item ──
  function highlight(text, q) {
    const p = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/\s+/g, '\\s+');
    if (!p) return escHtml(text);
    const re = new RegExp(p, 'ig');
    let out = '', last = 0, m;
    while ((m = re.exec(text)) !== null) {
      out += escHtml(text.slice(last, m.index)) + '<mark>' + escHtml(m[0]) + '</mark>';
      last = m.index + m[0].length;
      if (re.lastIndex === m.index) re.lastIndex++;
    }
    return out + escHtml(text.slice(last));
  }

  // ──────────────────────────────────────────────
  //  Reusable searchable combo box
  //    item filter = case/space insensitive "contains"
  // ──────────────────────────────────────────────
  function createCombo({ input, drop, toggle, onSelect, label }) {
    let items = [];
    let view = [];
    let index = -1;

    function close() {
      drop.classList.remove('show');
      input.setAttribute('aria-expanded', 'false');
      index = -1;
    }

    function isOpen() { return drop.classList.contains('show'); }

    function scrollActive() {
      const el = drop.querySelector('.combo-drop-item.active');
      if (el) el.scrollIntoView({ block: 'nearest' });
    }

    function move(step) {
      if (!view.length) return;
      index = (index + step + view.length) % view.length;
      drop.querySelectorAll('.combo-drop-item').forEach((el, i) => {
        el.classList.toggle('active', i === index);
        el.setAttribute('aria-selected', String(i === index));
      });
      scrollActive();
    }

    // items: array string, atau objek { value, gsc } dari API
    // (API sudah mengurutkan On Progress paling atas; urutan di sini dipertahankan).
    function itemValue(it) {
      return (it && typeof it === 'object') ? (it.value ?? '') : String(it ?? '');
    }
    function itemBadge(it) {
      return (it && typeof it === 'object' && it.gsc) ? it.gsc : null;
    }

    function render(query = '') {
      const q = norm(query);
      const matches = items.filter(it => !q || norm(itemValue(it)).includes(q));
      view = matches.slice(0, MAX_DROP);
      index = view.length ? 0 : -1;

      if (!view.length) {
        drop.innerHTML = '<div class="combo-empty">Tidak ada ' + label + ' yang cocok.</div>';
      } else {
        drop.innerHTML =
          view.map((it, i) => {
            const badge = itemBadge(it);
            return `<div class="combo-drop-item${i === index ? ' active' : ''}" role="option" data-i="${i}" aria-selected="${i === index}">`
                 + `<span class="combo-drop-text">${highlight(itemValue(it), q)}</span>`
                 + (badge ? `<span class="combo-drop-badge">${escHtml(badge)}</span>` : '')
                 + `</div>`;
          }).join('') +
          (matches.length > MAX_DROP
            ? `<div class="combo-more">${matches.length - MAX_DROP} ${label} lain tidak ditampilkan — ketik untuk mempersempit.</div>`
            : '');
      }

      drop.classList.add('show');
      input.setAttribute('aria-expanded', 'true');
    }

    function pick(it) {
      const value = itemValue(it);
      if (!value) return;
      close();
      input.value = value;
      onSelect(value);
    }

    function commitTyped() {
      const q = norm(input.value);
      const hit = q ? items.find(it => norm(itemValue(it)) === q) : '';
      const found = hit ? itemValue(hit) : '';
      if (found) { input.value = found; onSelect(found); }
      else onSelect('');
      close();
    }

    input.addEventListener('input', () => { render(input.value); onSelect(''); });
    input.addEventListener('focus', () => render(input.value));
    input.addEventListener('change', commitTyped);
    input.addEventListener('blur', () => setTimeout(close, 150));
    input.addEventListener('keydown', e => {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!isOpen()) render(input.value);
        else move(e.key === 'ArrowDown' ? 1 : -1);
        e.preventDefault();
      } else if (e.key === 'Enter') {
        if (index >= 0 && view[index]) { e.preventDefault(); pick(view[index]); }
      } else if (e.key === 'Escape') {
        close();
      }
    });

    if (toggle) toggle.addEventListener('mousedown', e => {
      e.preventDefault();
      if (isOpen()) close();
      else { render(input.value); input.focus(); }
    });

    drop.addEventListener('mousedown', e => {
      const item = e.target.closest('.combo-drop-item');
      if (!item) return;
      e.preventDefault();
      pick(view[+item.dataset.i]);
    });

    document.addEventListener('mousedown', e => {
      if (!e.target.closest('.combo-wrap') && e.target !== input) close();
    });

    return {
      // setItems menerima string maupun { value, gsc }. Objek diteruskan apa adanya
      // supaya badge 'On Progress' tidak hilang saat daftar dimuat.
      setItems(list) {
        items = Array.isArray(list)
          ? list.filter(it => {
              const v = itemValue(it).trim();
              return v !== '';
            })
          : [];
        input.value = '';
        onSelect('');
        input.placeholder = items.length ? 'Ketik atau pilih ' + label + '…' : 'Daftar ' + label + ' kosong';
      },

      clear() {
        items = []; view = []; index = -1;
        input.value = '';
        close();
      },

      close,
    };
  }

  // ── Combo instances ──
  const ruasCombo = createCombo({
    input: ruasEl, drop: ruasDrop, toggle: $('ruas-toggle'),
    label: 'ruas',
    onSelect: onRuasChange,
  });

  const fishCombo = createCombo({
    input: fishEl, drop: fishDrop, toggle: fishBtn,
    label: 'fishbone',
    onSelect: onFishboneChange,
  });

  function setHint(el, text, isErr = false) {
    el.textContent = text;
    el.className = isErr ? 'hint err' : 'hint';
  }

  function resetFishbone(text, err = false) {
    fishCombo.clear();
    fishEl.disabled = true;
    fishBtn.disabled = true;
    fishEl.placeholder = text;
    setHint($('fishbone-hint'), err ? text : '');
  }

  // ── Load ruas list, difilter sesuai segment yang dipilih ──
  async function loadRuas() {
    const hint = $('ruas-hint');
    resetDetail();

    if (!activeSegment) {
      ruasCombo.clear();
      ruasEl.disabled = true;
      $('ruas-toggle').disabled = true;
      return;
    }

    const r = await api('ruas', { segment: activeSegment });
    if (!r.success) {
      resetFishbone('— Pilih ruas terlebih dahulu —');
      setHint(hint, r.message || 'Daftar ruas gagal dimuat.', true);
      return;
    }

    // Badge 'On Progress' ada di Fishbone; khusus BACKBONE (tanpa fishbone) badge ada di Ruas.
    const list = Array.isArray(r.data) ? r.data : [];
    ruasCombo.setItems(list);
    ruasEl.disabled = false;
    $('ruas-toggle').disabled = false;

    if (list.length) {
      const inProg = isBackbone() ? list.filter(it => it && typeof it === 'object' && it.gsc).length : 0;
      const badgeNote = inProg ? ' · ' + inProg + ' On Progress' : '';
      setHint(hint, list.length + ' ruas pada segment ' + activeSegment + badgeNote + ' · ketik untuk mencari.');
    } else {
      setHint(hint, 'Tidak ada ruas pada segment ' + activeSegment + '.', true);
    }
  }

  // ── Ruas changed → load fishbone list of that ruas ──
  async function onRuasChange(value) {
    const found = value || '';
    resetDetail();
    const hint = $('ruas-hint');

    if (found === '') {
      setHint(hint, '');
      activeRuas = '';
      resetFishbone('— Pilih ruas terlebih dahulu —');
      return;
    }

    setHint(hint, '');
    activeRuas = found;

    // BACKBONE: tidak ada fishbone, langsung muat detail dari ruas saja.
    if (isBackbone()) {
      fishCombo.clear();
      await onFishboneChange('');
      return;
    }

    // lock + clear while loading
    fishCombo.clear();
    fishEl.placeholder = 'Memuat…';
    fishEl.disabled = true;
    fishBtn.disabled = true;

    const r = await api('fishbone', { ruas: found, segment: activeSegment });
    if (activeRuas !== found) return;                 // user changed again while loading

    // Bentuk { value, gsc } — badge 'On Progress' ikut dipertahankan.
    const list = (r.success && Array.isArray(r.data))
      ? r.data.filter(it => String((it && it.value) ?? '').trim() !== '')
      : [];

    if (!r.success) { resetFishbone(r.message, true); return; }
    if (!list.length) {
      resetFishbone('— Tidak ada fishbone yang belum selesai pada ruas ini, segment ' + activeSegment + ' —');
      return;
    }

    fishCombo.setItems(list);
    fishEl.disabled = false;
    fishBtn.disabled = false;
    const fbInProg = list.filter(it => it.gsc).length;
    const fbNote = fbInProg ? ' · ' + fbInProg + ' On Progress' : '';
    setHint($('fishbone-hint'), list.length + ' fishbone untuk ruas ini' + fbNote + ' · ketik untuk mencari.');
  }

  // ── Cable type + qty (bisa lebih dari satu jenis) ──
  const CABLE_OPTS = ['DW', '6 C', '24 C', '48 C', '96 C', '144 C', '288 C'];

  function addCableRow(type = '', qty = '', locked = false) {
    const row = document.createElement('div');
    row.className = 'cable-row';

    const sel = document.createElement('select');
    sel.className = 'cable-type';
    sel.add(new Option('— Cable type —', ''));
    CABLE_OPTS.forEach(o => sel.add(new Option(o, o)));
    if (type) {
      let opt = [...sel.options].find(o => o.value && norm(o.value) === norm(type));
      if (!opt) { opt = new Option(type, type); sel.add(opt); }   // nilai database di luar daftar
      sel.value = opt.value;
    }

    const q = document.createElement('input');
    q.type = 'number'; q.className = 'cable-qty';
    q.min = '1'; q.step = '1'; q.inputMode = 'numeric'; q.placeholder = 'Qty';
    q.value = (qty === null || qty === undefined) ? '' : qty;

    const rm = document.createElement('button');
    rm.type = 'button'; rm.title = 'Hapus baris'; rm.textContent = '✕';
    rm.addEventListener('click', () => {
      row.remove();
      if (!$('cable-list').children.length) addCableRow();
      syncCableAdd();
    });

    // Type terkunci bila sudah ada; qty yang masih kosong tetap bisa dilengkapi.
    sel.disabled = locked;
    q.disabled = locked && q.value !== '';
    rm.hidden = locked;
    row.append(sel, q, rm);
    $('cable-list').appendChild(row);
    syncCableAdd();
  }

  function syncCableAdd() {
    const locked = !!(current && current.cable_locked);
    $('cable-add').hidden = locked || !current || $('cable-list').children.length >= CABLE_OPTS.length;
    updateSubmitState();
  }

  // ── Data wajib lengkap sebelum submit ──
  //   Survey : Skema + Finish Survey
  //   Pulling: Cable Type + Qty bersifat opsional (tidak wajib)
  function surveyMissing() {
    if (!current) return [];
    const miss = [];
    if (!current.skema_locked && $('skema').value.trim() === '') miss.push('Skema');
    if (!current.survey_locked && $('finish_survey').value.trim() === '') miss.push('Finish Survey');
    return miss;
  }

  function updateSubmitState() {
    const need = $('survey-need');
    if (!current) { $('btn-submit').disabled = true; if (need) need.textContent = ''; return; }
    const miss = surveyMissing();
    $('btn-submit').disabled = miss.length > 0;
    if (need) need.textContent = miss.length ? 'Lengkapi terlebih dahulu: ' + miss.join(', ') + '.' : '';
  }
  $('cable-add').addEventListener('click', () => addCableRow());
  ['finish_survey', 'skema'].forEach(id => {
    $(id).addEventListener('input', updateSubmitState);
    $(id).addEventListener('change', updateSubmitState);
  });
  $('cable-list').addEventListener('input', updateSubmitState);
  $('cable-list').addEventListener('change', updateSubmitState);

  function renderCable(d) {
    $('cable-list').innerHTML = '';
    if (d.cable_locked) {
      (d.cable_list || []).forEach(c => addCableRow(c.type, c.qty, true));
      const qtyMissing = (d.cable_list || []).some(c => c.qty === null || c.qty === undefined);
      $('cable-hint').textContent = qtyMissing
        ? 'Cable type sudah tersedia dan tidak dapat diubah. Qty yang masih kosong boleh dilengkapi (opsional).'
        : 'Cable type dan qty sudah tersedia dan tidak dapat diubah.';
    } else {
      addCableRow();
      $('cable-hint').textContent = 'Cable type belum tersedia. Pilih jenis cable dan isi qty; klik "+ Add Cable" untuk jenis lain. Setelah disimpan tidak dapat diubah.';
    }
    syncCableAdd();
  }

  // ── Render survey segment ──
  function renderSurvey(d) {
    const input = $('finish_survey'), badge = $('survey-badge');
    input.value = d.finish_survey;
    input.disabled = d.survey_locked;

    const surveyDone = String(d.survey_status || '').trim().toLowerCase() === 'done';
    badge.textContent = surveyDone ? 'Done' : 'Not Yet';
    badge.className = 'badge ' + (surveyDone ? 'done' : 'pending');

    $('survey-note').textContent = (d.survey_locked && !d.finish_survey)
      ? 'Survey sudah Done, tanggal finish belum tercatat.' : '';

    // Skema: terisi (master_bii / progress_bii) → terkunci. Kosong → user memilih dari dropdown.
    const skemaEl = $('skema');
    skemaEl.querySelectorAll('option[data-dyn]').forEach(o => o.remove());
    if (d.skema_value) {
      let opt = [...skemaEl.options].find(o => o.value && norm(o.value) === norm(d.skema_value));
      if (!opt) {   // nilai di database di luar daftar pilihan → tampilkan apa adanya
        opt = new Option(d.skema_value, d.skema_value);
        opt.dataset.dyn = '1';
        skemaEl.add(opt);
      }
      skemaEl.value = opt.value;
    } else {
      skemaEl.value = '';
    }
    skemaEl.disabled = !!d.skema_locked;
    $('skema-hint').textContent = d.skema_locked
      ? 'Skema sudah tersedia dan tidak dapat diubah.'
      : 'Skema belum tersedia, silakan pilih. Setelah disimpan tidak dapat diubah; section Trenching/Pulling (termasuk Cable Type) muncul sesuai skema setelah disimpan.';

    // Plan civil work: terisi → terkunci. Kosong / 0 → user mengisi bilangan bulat.
    const planEl = $('plan_civil_work');
    planEl.value = (d.plan_civil_work !== null && d.plan_civil_work !== undefined) ? d.plan_civil_work : '';
    planEl.disabled = !!d.plan_locked;
    $('plan-hint').textContent = d.plan_locked
      ? 'Plan civil work sudah tersedia dan tidak dapat diubah.'
      : 'Plan civil work belum tersedia, isi dengan bilangan bulat (meter). Setelah disimpan tidak dapat diubah.';

    renderCable(d);
  }

  // ── Render trenching / pulling segment ──
  //   1. Start  → input tanggal, terkunci permanen begitu tersimpan
  //   2. Today  → input meteran tambahan (nilai yang diketik DISUM dengan record yang ada)
  //   3. Finish → checkbox, dicentang = isi tanggal hari ini, lalu terkunci
  // ── Vendor ──
  //   Diisi manual oleh user, otomatis kapital. Nilai yang tersimpan dimunculkan
  //   kembali di form dan tetap bisa diedit ulang.
  function renderVendor(key, word, saved) {
    const el = $(key + '-vendor');
    const hint = $(key + '-vendor-hint');
    const opts = vendorOptions();
    const savedUp = String(saved || '').trim().toUpperCase();
    // Nilai lama di database yang tidak ada di daftar tetap ditampilkan agar tidak hilang diam-diam.
    if (savedUp && !opts.some(o => o.value === savedUp)) opts.push({ value: savedUp, label: savedUp });
    el.innerHTML = '<option value="">— Pilih vendor —</option>' +
      opts.map(o => '<option value="' + escHtml(o.value) + '">' + escHtml(o.label) + '</option>').join('');
    el.value = savedUp;
    hint.textContent = saved
      ? 'Vendor ' + word.toLowerCase() + ': ' + saved + ' (bisa diubah)'
      : 'Pilih vendor ' + word.toLowerCase() + '.';
    hint.className = 'hint';
  }

  function renderProgress(key, total, plan, done, dates) {
    const input = $(key + '-input'), badge = $(key + '-badge'), hint = $(key + '-hint');
    const startEl = $(key + '-start'), startHint = $(key + '-start-hint');
    const finEl = $(key + '-finish'), finHint = $(key + '-finish-hint');
    const hasRecord = total !== null;
    const hasPlan = plan !== null && plan > 0;
    const word = key === 'trenching' ? 'Trenching' : pullingWord;

    // 1. Start
    startEl.value = dates.start || '';
    startEl.disabled = !!dates.start_locked || dates.finish !== '';
    startEl.max = dates.start || dates.finish || null;
    startHint.textContent = dates.start
      ? 'Start sudah dikunci (' + dates.start + ') dan tidak bisa diubah lagi.'
      : (dates.finish ? 'Selesai, tanggal start sudah tercatat.' : 'Isi tanggal mulai pekerjaan, tidak bisa diubah setelah disimpan.');
    startHint.className = 'hint';

    // 2. Today (meteran). Status Done = tanggal finish sudah terisi.
    // Status Done → tampilkan total/plan (total_*_m dari progress_bii / plan_civil_m dari master_bii)
    $(key + '-status').hidden = !done;
    if (done) {
      input.type = 'text';
      input.dataset.done = '1';
      input.value = (hasRecord ? fmt(total) : '0') + ' / ' + (hasPlan ? fmt(plan) : '0') + ' meter';
      input.disabled = true;
      input.removeAttribute('max');
      input.placeholder = '';
    } else {
      input.type = 'number';
      input.dataset.done = '';
      input.value = '';
      input.disabled = !hasPlan;
      input.max = hasPlan && hasRecord ? Math.max(plan - total, 0) : (hasPlan ? plan : null);
      input.placeholder = '0';
    }

    if (done)            { badge.textContent = 'Done';                          badge.className = 'badge done'; }
    else if (hasRecord)  { badge.textContent = 'Record: ' + fmt(total) + ' meter'; badge.className = 'badge pending'; }
    else                 { badge.textContent = 'Belum ada record';              badge.className = 'badge'; }

    if (!hasPlan) {
      hint.textContent = 'Plan civil belum tersedia di master, pengisian tidak bisa.';
    } else if (done) {
      hint.textContent = 'Selesai (' + (dates.finish || '') + ') · meteran sudah ditutup.';
    } else if (hasRecord) {
      hint.textContent = 'Plan: ' + fmt(plan) + ' meter · sisa ' + fmt(Math.max(plan - total, 0)) + ' meter';
    } else {
      hint.textContent = 'Plan: ' + fmt(plan) + ' meter · belum ada record.';
    }
    hint.className = 'hint';

    // 3. Finish (checkbox)
    finEl.checked = !!dates.finish;
    finEl.disabled = !!dates.finish;
    finHint.textContent = dates.finish
      ? word + ' finish: ' + dates.finish + ' (terkunci)'
      : 'Centang saat pekerjaan selesai. Tanggal otomatis diisi tanggal hari ini.';
    finHint.className = 'hint';
    syncFinish(key);
  }

  // Finish baru boleh dicentang bila tanggal start sudah ada (tersimpan atau baru diisi).
  function syncFinish(key) {
    if (!current) return;
    const finLocked = key === 'trenching' ? current.finish_trenching_locked : current.finish_pulling_locked;
    if (finLocked) return;
    const fin = $(key + '-finish'), hint = $(key + '-finish-hint');
    const hasStart = $(key + '-start').value.trim() !== '';
    fin.disabled = !hasStart;
    if (!hasStart) {
      fin.checked = false;
      hint.textContent = 'Isi tanggal start terlebih dahulu sebelum mencentang finish.';
    } else {
      hint.textContent = 'Centang saat pekerjaan selesai. Tanggal otomatis diisi tanggal hari ini.';
    }
    hint.className = 'hint';
  }
  ['trenching', 'pulling'].forEach(k => {
    $(k + '-start').addEventListener('input', () => syncFinish(k));
    $(k + '-start').addEventListener('change', () => syncFinish(k));
  });

  // ── Fishbone changed → load survey / trenching / pulling ──
  async function onFishboneChange(value) {
    const v = value || '';
    resetDetail();
    setHint($('fishbone-hint'), '');
    if (!activeRuas || (!v && !isBackbone())) return;

    const r = await api('detail', { ruas: activeRuas, fishbone: v, segment: activeSegment });
    if (!r.success) { resetDetail(r.message); return; }

    current = r.data;
    const show = applySkema(current.skema);
    setPullingLabels(current.pulling_label);
    SEGMENTS.forEach(k => {
      const em = $(k + '-empty'), bd = $(k + '-body');
      if (em) em.hidden = true;
      if (bd) bd.hidden = false;
    });

    renderSurvey(current);

    // renderVendor / renderProgress hanya untuk section trenching & pulling.
    // Survey tidak punya input vendor / meter / tanggal, jadi jangan dipanggil
    // untuk 'survey' atau akan menyentuh elemen yang tidak ada.
    renderVendor('trenching', 'Trenching', current.vendor_trenching);
    renderVendor('pulling', pullingWord, current.vendor_pulling);

    if (show.trenching) renderProgress('trenching', current.total_trenching, current.plan_civil_m, current.trenching_done, {
      start: current.start_trenching, finish: current.finish_trenching,
      start_locked: current.start_trenching_locked,
    });
    if (show.pulling) renderProgress('pulling', current.total_pulling, current.plan_civil_m, current.pulling_done, {
      start: current.start_pulling, finish: current.finish_pulling,
      start_locked: current.start_pulling_locked,
    });
    // Remark: bisa diedit selama general status belum Done
    const gscDone = String(current.general_status_construction || '').trim().toLowerCase() === 'done';
    $('remark').value = current.remark || '';
    $('remark').disabled = gscDone;
    $('remark-hint').textContent = gscDone ? 'Status sudah Done, remark tidak dapat diubah.' : 'Remark bisa diubah selama status belum Done.';
    updateSubmitState();   // tombol aktif hanya bila Survey lengkap; validasi "tidak ada perubahan" di onSubmit
  }

  // ── Submit ──
  //   Satu permintaan ke API/bii/submit.php.
  //   Survey → master_bii.finish_survey (terkunci bila status Done / tanggal sudah terisi)
  //   Meter  → progress_bii upsert per (ruas, fishbone_list), nilai input DISUM dengan yang tersimpan
  //   Start  → start_trenching / start_pulling, sekali tersisi tidak bisa diubah
  //   Finish → finish_trenching / finish_pulling, dari checkbox (tanggal hari ini), sekali tersisi tidak bisa diubah
//   Vendor → vendor_trenching / vendor_pulling, diisi manual, otomatis kapital, bebas diubah
  async function onSubmit() {
    const msg = $('submit-msg');
    msg.className = 'msg';
    msg.textContent = '';
    if (!current) return;
    if (!activeSegment) { msg.className = 'msg err'; msg.textContent = 'Pilih segment terlebih dahulu.'; return; }
    const missSurvey = surveyMissing();
    if (missSurvey.length) {
      msg.className = 'msg err';
      msg.textContent = 'Data belum lengkap. Isi terlebih dahulu: ' + missSurvey.join(', ') + '.';
      return;
    }

    const finishSurvey = $('finish_survey').value;
    const surveyChanged = !current.survey_locked && finishSurvey !== '' && finishSurvey !== current.finish_survey;

    // Skema & plan civil work — hanya dikirim bila belum terkunci dan diisi
    const skemaNow   = $('skema').value.trim();
    const skemaNew   = !current.skema_locked && skemaNow !== '';
    const planRaw    = $('plan_civil_work').value.trim();
    const planNew    = !current.plan_locked && planRaw !== '';
    if (planNew && (!/^\d+$/.test(planRaw) || parseInt(planRaw, 10) <= 0)) {
      msg.className = 'msg err'; msg.textContent = 'Plan civil work harus bilangan bulat lebih dari 0.'; return;
    }

    // Cable type + qty — hanya bila belum terkunci; baris kosong diabaikan
    let cablesNew = null;
    const pullingOn = !!(current.skema && current.skema.pulling);   // Cable Type ada di section Pulling
    if (pullingOn && !current.cable_locked) {
      const rowsC = [...document.querySelectorAll('#cable-list .cable-row')]
        .map(r => ({ type: r.querySelector('.cable-type').value.trim(), qty: r.querySelector('.cable-qty').value.trim() }))
        .filter(r => r.type !== '' || r.qty !== '');
      if (rowsC.length) {
        const seen = new Set();
        for (const r of rowsC) {
          if (r.type === '' || r.qty === '') { msg.className = 'msg err'; msg.textContent = 'Cable type dan qty harus diisi berpasangan.'; return; }
          if (!/^\d+$/.test(r.qty) || parseInt(r.qty, 10) <= 0) { msg.className = 'msg err'; msg.textContent = 'Qty cable harus bilangan bulat lebih dari 0.'; return; }
          if (seen.has(norm(r.type))) { msg.className = 'msg err'; msg.textContent = 'Cable type ' + r.type + ' dipilih lebih dari sekali.'; return; }
          seen.add(norm(r.type));
        }
        cablesNew = rowsC.map(r => ({ type: r.type, qty: parseInt(r.qty, 10) }));
      }
    } else if (pullingOn && current.cable_locked && (current.cable_list || []).some(c => c.qty === null || c.qty === undefined)) {
      // Cable type sudah ada tetapi qty belum lengkap → kirim seluruh baris (type tetap, qty dilengkapi)
      // Opsional: bila tidak ada qty yang diisi, lewati. Bila mulai diisi, semua qty harus lengkap & valid.
      const rowsL = [...document.querySelectorAll('#cable-list .cable-row')]
        .map(r => ({ type: r.querySelector('.cable-type').value.trim(), qty: r.querySelector('.cable-qty').value.trim() }));
      const savedQty = (current.cable_list || []).filter(c => c.qty !== null && c.qty !== undefined).length;
      if (rowsL.filter(r => r.qty !== '').length > savedQty) {
        for (const r of rowsL) {
          if (!/^\d+$/.test(r.qty) || parseInt(r.qty, 10) <= 0) { msg.className = 'msg err'; msg.textContent = 'Qty cable harus bilangan bulat lebih dari 0 (lengkapi semua qty atau kosongkan).'; return; }
        }
        cablesNew = rowsL.map(r => ({ type: r.type, qty: parseInt(r.qty, 10) }));
      }
    }

const meter = {};
    const dates = {};
    const vendor = {};
    // Remark — dikirim hanya bila berbeda dari yang tersimpan (kosong = hapus remark)
    const remarkNow = $('remark').value.trim();
    const remarkChanged = !$('remark').disabled && remarkNow !== String(current.remark || '').trim();
    // Section trenching/pulling yang disembunyikan skema tidak ikut dikumpulkan
    const visible = current.skema || { trenching: false, pulling: false };
    const pairs = [
      ['trenching', 'Trenching', 'total_trenching', current.plan_civil_m],
      ['pulling',   pullingWord, 'total_pulling',   current.plan_civil_m],
    ];
    for (const [key, word, field, plan] of pairs) {
      // Section yang tidak tampil sesuai skema tidak boleh ikut dikirim sama sekali.
      // Pengecekan harus di awal loop, sebelum start/meter/finish dibaca.
      if (!visible[key]) continue;

      // 1. Start — hanya dikirim bila belum terkunci dan diisi
      const st = $(key + '-start').value.trim();
      const stLocked = key === 'trenching' ? current.start_trenching_locked : current.start_pulling_locked;
      if (!stLocked && st !== '') {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(st)) {
          msg.className = 'msg err'; msg.textContent = word + ' start tidak valid.'; return;
        }
        if (st > new Date().toISOString().slice(0, 10)) {
          msg.className = 'msg err'; msg.textContent = word + ' start tidak boleh di masa depan.'; return;
        }
        dates['start_' + key] = st;
      }

      // 2. Today — meteran tambahan
      const meterEl = $(key + '-input');
      const raw = meterEl.dataset.done === '1' ? '' : meterEl.value.trim();
      if (raw !== '') {
        // Hanya status 'Done' yang menutup meteran. null / undefined / 'NY' / 'On Progress'
        // berarti belum selesai dan MASIH boleh diisi.
        const st = String(current[key + '_status'] ?? '').trim().toLowerCase();
        if (st === 'done') {
          msg.className = 'msg err';
          msg.textContent = word + ' sudah selesai, tidak dapat ditambah.';
          return;
        }
        if (plan === null || plan <= 0) { msg.className = 'msg err'; msg.textContent = 'Plan civil belum tersedia, ' + key + ' tidak dapat diisi.'; return; }
        if (!/^\d+$/.test(raw)) { msg.className = 'msg err'; msg.textContent = word + ' today harus bilangan bulat ≥ 0.'; return; }

        const add = parseInt(raw, 10);
        const cur = key === 'trenching' ? current.total_trenching : current.total_pulling;
        if (add + (cur ?? 0) > plan) {
          msg.className = 'msg err';
          msg.textContent = word + ' today melebihi sisa plan (' + fmt(Math.max(plan - (cur ?? 0), 0)) + ' meter).';
          return;
        }
        meter[field] = add;
      }

      // 3. Finish — checkbox dicentang → server isi tanggal hari ini
      const finLocked = key === 'trenching' ? current.finish_trenching_locked : current.finish_pulling_locked;
      if (!finLocked && $(key + '-finish').checked) {
        if ($(key + '-start').value.trim() === '') {
          msg.className = 'msg err'; msg.textContent = word + ' start harus diisi sebelum finish.'; return;
        }
        dates['finish_' + key] = true;
      }

      // 4. Vendor — kapital di sisi user, divalidasi ulang di server
      const ven = $(key + '-vendor').value.trim().replace(/\s+/g, ' ').toUpperCase();
      const venSaved = (key === 'trenching' ? current.vendor_trenching : current.vendor_pulling) || '';
      if (ven !== venSaved) vendor['vendor_' + key] = ven;
    }

    if (!surveyChanged && !skemaNew && !planNew && !cablesNew && !Object.keys(meter).length && !Object.keys(dates).length && !Object.keys(vendor).length && !remarkChanged) {
      msg.className = 'msg err';
      msg.textContent = 'Tidak ada data baru yang diisi.';
      return;
    }

    $('btn-submit').disabled = true;

// Kirim survey + meteran + tanggal + vendor dalam satu permintaan agar tidak ada simpan sebagian
    const payload = { ruas: activeRuas, fishbone: isBackbone() ? null : current.fishbone, segment: activeSegment };
    if (surveyChanged) payload.finish_survey = finishSurvey;
    if (skemaNew) payload.skema = skemaNow;
    if (planNew)  payload.plan_civil_work = parseInt(planRaw, 10);
    if (cablesNew) payload.cables = cablesNew;
    if (remarkChanged) payload.remark = remarkNow;
    Object.assign(payload, meter, dates, vendor);

    try {
      const r = await postSubmit(payload);

      if (!r.success) {
        msg.className = 'msg err';
        msg.textContent = r.message || 'Gagal menyimpan.';
        await onFishboneChange(current.fishbone);   // selaraskan tampilan dengan data tersimpan
        return;
      }

      msg.className = 'msg ok';
      msg.textContent = r.message || 'Tersimpan.';
      await onFishboneChange(current.fishbone);   // muat ulang angka terbaru
      showOkModal(r.data || {});
    } catch (e) {
      msg.className = 'msg err';
      msg.textContent = 'Gagal menyimpan: ' + (e && e.message ? e.message : 'kesalahan jaringan');
    } finally {
      updateSubmitState();
    }
  }

  $('btn-submit').addEventListener('click', onSubmit);

  // ══ POPUP: konfirmasi submit berhasil ══════════════════════════════════════
  //  Menampilkan progress_id yang terdaftar beserta ringkasan yang tersimpan.
  function showOkModal(d) {
    $('ok-pid').textContent      = d.progress_id || '—';
    $('ok-segment').textContent  = activeSegment || '—';
    $('ok-ruas').textContent     = activeRuas || '—';
    $('ok-fishbone').textContent = (current && current.fishbone) || '—';

    const gsc = d.general_status_construction;
    const gscEl = $('ok-gsc');
    gscEl.textContent = gsc || '—';
    gscEl.style.color = String(gsc || '').toLowerCase() === 'done' ? 'var(--ok)' : 'var(--warn)';

    $('ok-date').textContent = d.progress_date || '—';
    $('ok-rows').textContent = d.log_rows_today !== undefined
      ? (d.log_rows_today + ' baris (' + (d.log_rows_total ?? d.log_rows_today) + ' total)')
      : '—';

    $('ok-modal').style.display = 'flex';
  }

  // Tombol "Selesai" → kembali ke daftar ruas, bukan ke form.
  // Semua field form dikosongkan dan ruas/fishbone diselect ulang supaya user
  // memilih pasangan berikutnya dari awal. Segment tetap dipakai sebagai filter.
  function closeOkModal() {
    $('ok-modal').style.display = 'none';

    activeRuas = '';
    ruasCombo.clear();
    resetFishbone('— Pilih ruas terlebih dahulu —');
    resetDetail();

    if (activeSegment) loadRuas();   // daftar ruas dimuat ulang
  }

  $('btn-ok-close').addEventListener('click', closeOkModal);
  $('ok-modal').addEventListener('click', e => {
    if (e.target === $('ok-modal')) closeOkModal();
  });

  // ══ POPUP: pilih segment ══════════════════════════════════════
  const segList = $('seg-list'), segMsg = $('seg-msg'), segNext = $('btn-seg-next');
  let segmentOptions = [];

  function renderSegmentOptions() {
    segList.textContent = '';
    if (!segmentOptions.length) {
      const empty = document.createElement('div');
      empty.className = 'combo-empty';
      empty.textContent = 'Tidak ada segment pada master_bii.';
      segList.appendChild(empty);
      return;
    }
    segmentOptions.forEach((seg, i) => {
      const id = 'seg-opt-' + i;
      const row = document.createElement('label');
      row.className = 'seg-opt';
      row.setAttribute('for', id);

      const radio = document.createElement('input');
      radio.type = 'radio';
      radio.name = 'segment';
      radio.id = id;
      radio.value = seg;

      const name = document.createElement('span');
      name.textContent = seg;

      radio.addEventListener('change', () => {
        Array.from(segList.children).forEach(c => c.classList.remove('sel'));
        row.classList.add('sel');
        segMsg.textContent = '';
        segNext.disabled = false;
      });

      row.appendChild(radio);
      row.appendChild(name);
      segList.appendChild(row);
    });
  }

  async function openSegmentModal() {
    $('seg-modal').style.display = 'flex';
    segMsg.textContent = '';
    segNext.disabled = true;

    const r = await api('segment');
    if (!r.success) {
      segList.textContent = '';
      const empty = document.createElement('div');
      empty.className = 'combo-empty';
      empty.textContent = r.message || 'Gagal memuat segment.';
      segList.appendChild(empty);
      return;
    }
    segmentOptions = r.data.filter(v => String(v ?? '').trim() !== '');
    renderSegmentOptions();
  }

  async function applySegment(seg) {
    activeSegment = seg;
    applyFishboneVisibility();
    $('seg-chip-label').textContent = 'Segment: ' + seg;
    $('seg-chip').hidden = false;
    $('form-wrap').classList.remove('locked');
    $('seg-modal').style.display = 'none';

    // reset pilihan sebelumnya karena daftar ruas berbeda per segment
    activeRuas = '';
    ruasCombo.clear();
    resetFishbone('— Pilih ruas terlebih dahulu —');
    await loadRuas();
  }

  segNext.addEventListener('click', () => {
    const checked = segList.querySelector('input[name="segment"]:checked');
    if (!checked) { segMsg.textContent = 'Pilih salah satu segment.'; return; }
    applySegment(checked.value);
  });

  $('btn-seg-change').addEventListener('click', () => {
    activeSegment = '';
    $('form-wrap').classList.add('locked');
    $('seg-chip').hidden = true;
    activeRuas = '';
    ruasCombo.clear();
    resetDetail();
    openSegmentModal();
  });

  // Mulai dengan popup terbuka; form baru tampil setelah segment dipilih
  openSegmentModal();
})();
</script>
</body>
</html>