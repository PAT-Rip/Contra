<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 1800);
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_start();

$_SESSION['last_activity'] = time();

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'] ?? '', 'WO_ID')) {
    header('Location: ../../login.php');
    exit;
}

$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Work Order — Submit BOQ</title>

  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">

  <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../../assets/css/main.css" rel="stylesheet">

  <style>
    :root {
      --c-bg:        #EEF1F5;
      --c-surface:   #FFFFFF;
      --c-border:    #DDE2E9;
      --c-border-md: #C4CDD8;
      --c-text:      #111827;
      --c-muted:     #526070;
      --c-faint:     #8FA0B0;

      --c-navy:      #13213A;
      --c-navy-dk:   #0C1826;

      --c-accent:    #0B5E58;
      --c-accent-dk: #084742;
      --c-accent-lt: #C8E8E4;
      --c-accent-bg: #EDF7F6;

      --c-error:     #B42318;
      --c-error-bg:  #FEF1F0;

      --radius: 10px;
      --navbar-h: 58px;
      --shadow-sm: 0 1px 3px rgba(16,24,40,.06), 0 1px 2px rgba(16,24,40,.04);
      --shadow-md: 0 4px 12px rgba(16,24,40,.08), 0 1px 3px rgba(16,24,40,.04);
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
    body {
      font-family: 'Inter', system-ui, sans-serif;
      background: var(--c-bg);
      color: var(--c-text);
      font-size: 13px;
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
    }

    /* ── NAVBAR ──────────────────────────────────────────────── */
    .navbar {
      height: var(--navbar-h);
      background: #FFFFFF;
      display: flex; align-items: center;
      padding: 0 24px; gap: 8px;
      position: sticky; top: 0; z-index: 200;
      border-bottom: 1px solid var(--c-border);
      box-shadow: 0 1px 4px rgba(16,24,40,.06);
      flex-wrap: nowrap;
      justify-content: flex-start;
    }
    .navbar-brand { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
    .navbar-icon {
      width: 32px; height: 32px; border-radius: 8px;
      background: var(--c-accent);
      color: #fff;
      display: flex; align-items: center; justify-content: center;
      font-size: 13px; font-weight: 800; flex-shrink: 0;
      letter-spacing: -.3px;
    }
    .navbar-title { font-size: 13.5px; font-weight: 700; color: var(--c-text); letter-spacing: -.2px; line-height: 1; }
    .navbar-sub   { display: none; }
    .navbar-sep   { width: 1px; height: 22px; background: var(--c-border); margin: 0 12px; flex-shrink: 0; }

    .navbar-nav { display: flex; flex-direction: row; align-items: center; gap: 2px; flex: 1; list-style: none; padding-left: 0; margin: 0; }
    .navbar-nav a {
      display: flex; align-items: center; gap: 6px;
      padding: 7px 14px; border-radius: 6px;
      text-decoration: none; font-size: 12.5px; font-weight: 500;
      color: var(--c-muted); white-space: nowrap;
      transition: background .12s, color .12s;
    }
    .navbar-nav a i { font-size: 13px; }
    .navbar-nav a:hover { background: var(--c-bg); color: var(--c-text); }
    .navbar-nav a.active {
      background: var(--c-accent-bg);
      color: var(--c-accent);
      font-weight: 600;
    }

    .navbar-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .navbar-user {
      display: flex; align-items: center; gap: 7px;
      padding: 4px 10px 4px 4px; border-radius: 99px;
      background: var(--c-bg);
      border: 1px solid var(--c-border);
      max-width: 150px; overflow: hidden;
    }
    .navbar-avatar {
      width: 26px; height: 26px; border-radius: 50%;
      background: var(--c-accent);
      color: #fff;
      display: flex; align-items: center; justify-content: center;
      font-size: 10px; font-weight: 800; flex-shrink: 0; text-transform: uppercase;
    }
    .navbar-username { font-size: 12px; font-weight: 600; color: var(--c-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .navbar-logout {
      display: flex; align-items: center; gap: 6px;
      padding: 7px 13px; border-radius: 6px;
      background: transparent; border: 1px solid var(--c-border);
      font-family: inherit; font-size: 11.5px; font-weight: 600; color: var(--c-muted);
      cursor: pointer; transition: all .15s; white-space: nowrap;
    }
    .navbar-logout:hover { background: #FEF1F0; border-color: #F3C6C2; color: var(--c-error); }

    /* ── PAGE WRAP ───────────────────────────────────────────── */
    .page-wrap { padding: 32px 24px 72px; display: flex; justify-content: center; }
    .wo-main { width: 100%; max-width: 660px; }

    .page-heading { margin-bottom: 20px; }
    .page-heading-inner { display: flex; align-items: center; gap: 12px; margin-bottom: 4px; }
    .page-heading-icon {
      width: 36px; height: 36px; border-radius: 9px;
      background: var(--c-accent-bg); border: 1px solid var(--c-accent-lt);
      display: flex; align-items: center; justify-content: center;
      font-size: 15px; color: var(--c-accent); flex-shrink: 0;
    }
    .page-heading h1 { font-size: 17px; font-weight: 800; color: var(--c-text); letter-spacing: -.4px; }
    .page-heading p { font-size: 12px; color: var(--c-muted); margin-top: 2px; padding-left: 48px; }

    /* ── FORM CARD ───────────────────────────────────────────── */
    .wo-card {
      background: var(--c-surface);
      border: 1px solid var(--c-border);
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      overflow: visible;
    }
    .wo-card-header {
      padding: 14px 22px 13px; border-bottom: 1px solid var(--c-border);
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
      background: linear-gradient(to bottom, #FAFBFD, #F5F7FA);
      border-radius: var(--radius) var(--radius) 0 0;
    }
    .wo-card-header-left { display: flex; align-items: center; gap: 10px; }
    .wo-card-title { font-size: 12.5px; font-weight: 700; color: var(--c-text); margin: 0; }
    .wo-step-badge {
      display: inline-flex; align-items: center; justify-content: center;
      width: 20px; height: 20px; border-radius: 50%;
      background: var(--c-accent); color: #fff;
      font-size: 9.5px; font-weight: 800; flex-shrink: 0;
    }
    .wo-card-body { padding: 22px 24px 26px; }

    /* ── FIELDS ──────────────────────────────────────────────── */
    .wo-section-label {
      display: flex; align-items: center; gap: 8px;
      font-size: 10px; font-weight: 700;
      color: var(--c-faint); text-transform: uppercase; letter-spacing: .6px;
      margin-bottom: 14px;
    }
    .wo-section-label::after {
      content: ''; flex: 1; height: 1px; background: var(--c-border);
    }
    .wo-label {
      display: block; font-size: 10.5px; font-weight: 700;
      color: var(--c-muted); text-transform: uppercase; letter-spacing: .4px;
      margin-bottom: 5px;
    }
    .wo-field { margin-bottom: 18px; }
    .wo-input, .wo-select {
      width: 100%; padding: 9px 12px;
      border: 1.5px solid var(--c-border); border-radius: 8px;
      font-family: inherit; font-size: 13.5px;
      color: var(--c-text); background: #FAFBFC; outline: none;
      transition: border-color .18s, box-shadow .18s, background .18s;
    }
    .wo-input:focus, .wo-select:focus {
      border-color: var(--c-accent); background: #fff;
      box-shadow: 0 0 0 3px rgba(11,94,88,.12);
    }
    .wo-input[readonly] { background: #F2F4F7; color: var(--c-muted); cursor: default; border-style: dashed; }
    .wo-input.auto-filled {
      background: var(--c-accent-bg) !important;
      border-color: var(--c-accent-lt) !important;
      border-style: solid !important;
      color: var(--c-accent-dk) !important;
      font-weight: 600;
    }

    .wo-split { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px; }
    .wo-split .wo-field { margin-bottom: 0; }
    @media (max-width: 480px) {
      .wo-split { grid-template-columns: 1fr; }
    }

    .combo-wrap { position: relative; }
    .combo-drop {
      display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 80;
      background: #fff; border: 1.5px solid var(--c-border); border-radius: 8px;
      max-height: 240px; overflow-y: auto;
      box-shadow: 0 10px 28px rgba(16,24,40,.14);
    }
    .combo-drop.show { display: block; }
    .combo-drop-item {
      padding: 9px 12px; cursor: pointer; font-size: 12.5px;
      border-bottom: 1px solid #f0f2f5; transition: background .1s;
    }
    .combo-drop-item:last-child { border-bottom: none; }
    .combo-drop-item:hover { background: var(--c-accent-bg); }
    .combo-drop-item .cb-wo { font-weight: 700; color: var(--c-accent); font-size: 12px; }
    .combo-drop-item .cb-node { font-weight: 600; color: var(--c-text); font-size: 11.5px; margin-top: 1px; }
    .combo-drop-item .cb-sub { color: var(--c-muted); font-size: 11px; margin-top: 1px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .combo-empty { padding: 14px 12px; text-align: center; color: var(--c-faint); font-size: 12px; }
    .combo-hint {
      font-size: 10.5px; color: var(--c-faint); margin-top: 6px;
    }

    /* Selected record info panel */
    .boq-info {
      display: none; align-items: stretch; gap: 0;
      border: 1.5px solid var(--c-accent-lt); border-radius: 9px;
      background: var(--c-accent-bg); padding: 14px 16px; margin-bottom: 20px;
      animation: fadeIn .18s ease;
    }
    .boq-info.show { display: block; }
    .boq-info-title {
      display: flex; align-items: center; gap: 7px;
      font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
      color: var(--c-accent); margin-bottom: 10px;
    }
    .boq-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 16px; }
    @media (max-width: 480px) { .boq-info-grid { grid-template-columns: 1fr; } }
    .boq-info-grid .bi-item { display: flex; flex-direction: column; gap: 1px; }
    .boq-info-grid .bi-label { font-size: 9.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: var(--c-faint); }
    .boq-info-grid .bi-value { font-size: 12.5px; font-weight: 600; color: var(--c-accent-dk); }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-3px); } to { opacity: 1; transform: none; } }

    .wo-error-box {
      display: none; align-items: flex-start; gap: 10px;
      background: var(--c-error-bg); border: 1px solid #F3C6C2;
      border-radius: 8px; padding: 11px 14px;
      font-size: 12.5px; color: var(--c-error); margin-bottom: 16px; line-height: 1.5;
    }
    .wo-error-box.show { display: flex; }
    .wo-error-box i { margin-top: 1px; flex-shrink: 0; }

    .wo-field-error .wo-input {
      border-color: var(--c-error) !important;
      background: #FFF7F7 !important;
      box-shadow: 0 0 0 3px rgba(180,35,24,.08) !important;
    }
    input.wo-input.wo-field-error {
      border-color: var(--c-error) !important;
      background: #FFF7F7 !important;
      box-shadow: 0 0 0 3px rgba(180,35,24,.08) !important;
    }

    .btn-wo-submit {
      width: 100%; padding: 13px;
      background: linear-gradient(to bottom, #0E6A63, var(--c-accent-dk));
      border: none; border-bottom: 2px solid rgba(0,0,0,.15);
      border-radius: 8px; color: #fff;
      font-family: inherit; font-size: 13.5px; font-weight: 700;
      cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;
      transition: opacity .2s, filter .2s; margin-top: 10px;
      min-height: 46px; letter-spacing: .1px;
      box-shadow: 0 2px 8px rgba(11,94,88,.3);
    }
    .btn-wo-submit:hover { filter: brightness(1.08); }
    .btn-wo-submit:active { opacity: .88; filter: brightness(.96); }
    .btn-wo-submit:disabled { opacity: .42; cursor: not-allowed; filter: none; }

    .wo-spinner {
      width: 13px; height: 13px; border: 2px solid rgba(255,255,255,.3);
      border-top-color: #fff; border-radius: 50%;
      animation: spin .65s linear infinite; flex-shrink: 0; display: inline-block;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    input[type="file"].wo-input {
      padding: 6px 10px;
      font-size: 12.5px;
      color: var(--c-muted);
    }
    input[type="file"].wo-input::file-selector-button {
      padding: 5px 12px;
      border: none;
      border-radius: 6px;
      background: var(--c-accent);
      color: #fff;
      font-family: inherit;
      font-size: 11.5px;
      font-weight: 600;
      cursor: pointer;
      margin-right: 10px;
      transition: background .12s;
    }
    input[type="file"].wo-input::file-selector-button:hover {
      background: var(--c-accent-dk);
    }
    .file-name-display {
      font-size: 11px;
      color: var(--c-accent);
      margin-top: 4px;
      font-weight: 500;
    }

    #wo-error-toast {
      position: fixed; bottom: 22px; left: 50%; transform: translateX(-50%) translateY(16px);
      background: var(--c-navy); color: #F8FAFC; padding: 11px 18px; border-radius: 9px;
      font-size: 12.5px; font-weight: 600; box-shadow: 0 8px 24px rgba(0,0,0,.28);
      opacity: 0; pointer-events: none; transition: opacity .22s, transform .22s;
      z-index: 9999; max-width: 90%; text-align: center;
      display: flex; align-items: center; gap: 8px;
    }
    #wo-error-toast::before { content: '\26A0'; font-size: 14px; }
    #wo-error-toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

    /* ── LOGOUT OVERLAY ──────────────────────────────────────── */
    .overlay {
      display: none; position: fixed; inset: 0; z-index: 500;
      background: rgba(12,24,42,.55); backdrop-filter: blur(5px);
      align-items: center; justify-content: center; padding: 20px;
    }
    .overlay.open { display: flex; }
    .overlay-card {
      background: var(--c-surface); border-radius: 14px;
      padding: 28px 24px; max-width: 360px; width: 100%;
      text-align: center; box-shadow: 0 24px 64px rgba(0,0,0,.22);
      border: 1px solid var(--c-border);
    }
    .overlay-icon { font-size: 26px; color: #B42318; margin-bottom: 10px; }
    .overlay-title { font-size: 15.5px; font-weight: 800; color: var(--c-text); margin-bottom: 6px; }
    .overlay-sub   { font-size: 12px; color: var(--c-muted); margin-bottom: 22px; line-height: 1.6; }
    .overlay-btns  { display: flex; gap: 10px; }
    .btn-cancel, .btn-confirm-logout {
      flex: 1; padding: 10px 14px; border-radius: 8px;
      font-family: inherit; font-size: 12.5px; font-weight: 600; cursor: pointer; border: none;
    }
    .btn-cancel         { background: var(--c-bg); color: var(--c-text); border: 1px solid var(--c-border); }
    .btn-cancel:hover   { background: #E4E8EE; }
    .btn-confirm-logout { background: #B42318; color: #fff; }
    .btn-confirm-logout:hover { background: #8f1b13; }

    @media (max-width: 760px) {
      .navbar-nav { display: none; }
      .navbar-sep { display: none; }
    }
    @media (max-width: 480px) {
      .page-wrap { padding: 18px 14px 60px; }
      .wo-card-body { padding: 18px; }
      .navbar-username { display: none; }
      .navbar-user { padding: 5px; border-radius: 50%; }
    }
  </style>
</head>
<body>

  <!-- ── NAVBAR ──────────────────────────────────────────────── -->
  <nav class="navbar">
    <div class="navbar-brand">
      <div class="navbar-icon" style="font-size:10px;font-weight:800;letter-spacing:-.3px;">WO</div>
      <div class="navbar-title">Work Order</div>
    </div>
    <div class="navbar-sep"></div>
    <div class="navbar-nav">
      <a href="wo_page.php"><i class="bi bi-plus-circle"></i> Request Work Order</a>
      <a href="wo_status.php"><i class="bi bi-list-check"></i> Work Order Status</a>
      <a href="wo_boq.php" class="active"><i class="bi bi-file-earmark-text"></i> Submit BOQ</a>
    </div>
    <div class="navbar-right">
      <div class="navbar-user">
        <div class="navbar-avatar"><?= htmlspecialchars(substr($username, 0, 2)) ?></div>
        <span class="navbar-username"><?= htmlspecialchars($username) ?></span>
      </div>
      <button class="navbar-logout" onclick="document.getElementById('overlay-logout').classList.add('open')">
        <i class="bi bi-box-arrow-right"></i> Logout
      </button>
    </div>
  </nav>

  <!-- ── MAIN ───────────────────────────────────────────────── -->
  <div class="page-wrap">
    <div class="wo-main">

      <div class="page-heading">
        <div class="page-heading-inner">
          <div class="page-heading-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
          <h1>Submit BOQ</h1>
        </div>
        <p>Select a Dismantle Work Order (Approved, BOQ not yet attached), then upload its BOQ file.</p>
      </div>

      <div class="wo-card" id="wo-card">
        <div class="wo-card-header">
          <div class="wo-card-header-left">
            <span class="wo-step-badge">1</span>
            <span class="wo-card-title">BOQ Submission</span>
          </div>
        </div>
        <div class="wo-card-body">

          <div class="wo-error-box" id="form-error">
            <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;"></i>
            <span id="form-error-text">Please complete all required fields first.</span>
          </div>

          <div class="wo-section-label">Select Work Order</div>

          <div class="wo-split">
            <div class="wo-field" id="field-wo-id">
              <label class="wo-label">WO ID</label>
              <div class="combo-wrap">
                <input type="text" id="inp-wo-id" class="wo-input" placeholder="Type or select WO ID…" autocomplete="off" oninput="onLookupInput('wo')" onfocus="onLookupFocus('wo')" onblur="setTimeout(() => closeDrop('drop-wo'), 180)">
                <div class="combo-drop" id="drop-wo"></div>
              </div>
              <div class="combo-hint">Type to search, or pick from the list.</div>
            </div>
            <div class="wo-field" id="field-node-id">
              <label class="wo-label">Node ID</label>
              <div class="combo-wrap">
                <input type="text" id="inp-node-id" class="wo-input" placeholder="Type or select Node ID…" autocomplete="off" oninput="onLookupInput('node')" onfocus="onLookupFocus('node')" onblur="setTimeout(() => closeDrop('drop-node'), 180)">
                <div class="combo-drop" id="drop-node"></div>
              </div>
              <div class="combo-hint">Auto-filled when WO ID is selected.</div>
            </div>
          </div>

          <!-- Selected record info -->
          <div class="boq-info" id="boq-info">
            <div>
              <div class="boq-info-title"><i class="bi bi-check-circle-fill"></i> Selected Work Order</div>
              <div class="boq-info-grid">
                <div class="bi-item"><span class="bi-label">WO ID</span><span class="bi-value" id="info-wo-id">—</span></div>
                <div class="bi-item"><span class="bi-label">Node ID</span><span class="bi-value" id="info-node-id">—</span></div>
                <div class="bi-item"><span class="bi-label">Project Name</span><span class="bi-value" id="info-project">—</span></div>
                <div class="bi-item"><span class="bi-label">City / Region</span><span class="bi-value" id="info-city">—</span></div>
                <div class="bi-item"><span class="bi-label">Timeline Finish</span><span class="bi-value" id="info-timeline">—</span></div>
                <div class="bi-item"><span class="bi-label">Category</span><span class="bi-value" id="info-category">—</span></div>
              </div>
            </div>
          </div>

          <div class="wo-section-label">Supporting Document</div>

          <div class="wo-field" id="field-boq">
            <label class="wo-label">BOQ File</label>
            <input type="file" id="file-boq" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip" onchange="onFileChange(this)">
          </div>

          <button class="btn-wo-submit" id="btn-submit" onclick="submitBoq()">
            <i class="bi bi-upload"></i> Submit BOQ
          </button>

        </div>
      </div>

    </div>
  </div><!-- /page-wrap -->

  <!-- ── LOGOUT OVERLAY ─────────────────────────────────────── -->
  <div class="overlay" id="overlay-logout">
    <div class="overlay-card">
      <div class="overlay-icon"><i class="bi bi-box-arrow-right"></i></div>
      <div class="overlay-title">Confirm Logout</div>
      <div class="overlay-sub">Are you sure you want to log out?<br>Any data you have entered will be lost if you leave this page.</div>
      <div class="overlay-btns">
        <button class="btn-cancel" onclick="document.getElementById('overlay-logout').classList.remove('open')">Cancel</button>
        <button class="btn-confirm-logout" onclick="window.location.href='../logout.php'">
          <i class="bi bi-box-arrow-right"></i> Logout
        </button>
      </div>
    </div>
  </div>

  <div id="wo-error-toast"></div>

  <script>
    const API_URL = '../../API/wo/wo_api.php';

    let candidates = [];
    let selected = null;

    function escHtml(s) {
      return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    async function loadCandidates() {
      try {
        const res = await fetch(`${API_URL}?action=get_boq_candidates`);
        const raw = await res.text();
        if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${raw.substring(0, 200)}`);
        let data;
        try { data = JSON.parse(raw); } catch (e) { throw new Error(`Invalid response: ${raw.substring(0, 200)}`); }
        if (!data.success) throw new Error(data.message || 'Failed to load candidate list.');
        candidates = data.data || [];
      } catch (e) {
        showErrorToast(e.message || 'Failed to load candidate list.');
      }
    }

    function fmtDate(d) {
      if (!d) return '—';
      const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
      const parts = d.split('-');
      if (parts.length !== 3) return d;
      return parts[2] + '-' + months[parseInt(parts[1],10)-1] + '-' + parts[0];
    }

    function candidateLabel(c) {
      return {
        wo:   c.wo_id,
        node: c.node_id,
        sub:  (c.project_name || '') + (c.city ? ' · ' + c.city : ''),
      };
    }

    function filterCandidates(which, query) {
      const q = query.toLowerCase();
      if (!q) return candidates;
      return candidates.filter(c =>
        (which === 'wo' ? c.wo_id : c.node_id).toLowerCase().includes(q)
      );
    }

    function closeDrop(id) {
      const el = document.getElementById(id);
      if (el) el.classList.remove('show');
    }

    function renderDrop(dropId, matches, which) {
      const drop = document.getElementById(dropId);
      if (matches.length === 0) {
        drop.innerHTML = '<div class="combo-empty">No eligible Work Order found.</div>';
      } else {
        drop.innerHTML = matches.map((c, i) => {
          const l = candidateLabel(c);
          return `<div class="combo-drop-item" onmousedown="event.preventDefault(); pickCandidate(${candidates.indexOf(c)})">
            <div class="cb-wo">${escHtml(l.wo)}</div>
            <div class="cb-node">${escHtml(l.node)}</div>
            <div class="cb-sub">${escHtml(l.sub)}</div>
          </div>`;
        }).join('');
      }
      drop.classList.add('show');
    }

    function onLookupInput(which) {
      const input = document.getElementById(which === 'wo' ? 'inp-wo-id' : 'inp-node-id');
      const q = input.value.trim();
      const dropId = which === 'wo' ? 'drop-wo' : 'drop-node';

      if (!q) {
        closeDrop(dropId);
        clearSelection();
        return;
      }

      const matches = filterCandidates(which, q);

      if (matches.length === 1) {
        closeDrop(dropId);
        pickCandidate(candidates.indexOf(matches[0]), false);
        return;
      }

      renderDrop(dropId, matches, which);
      clearSelection(false);
    }

    function onLookupFocus(which) {
      const input = document.getElementById(which === 'wo' ? 'inp-wo-id' : 'inp-node-id');
      const q = input.value.trim();
      const dropId = which === 'wo' ? 'drop-wo' : 'drop-node';
      if (!q) {
        const drop = document.getElementById(dropId);
        drop.innerHTML = candidates.length === 0
          ? '<div class="combo-empty">No eligible Work Order found.</div>'
          : candidates.slice(0, 50).map((c, i) => {
              const l = candidateLabel(c);
              return `<div class="combo-drop-item" onmousedown="event.preventDefault(); pickCandidate(${candidates.indexOf(c)})">
                <div class="cb-wo">${escHtml(l.wo)}</div>
                <div class="cb-node">${escHtml(l.node)}</div>
                <div class="cb-sub">${escHtml(l.sub)}</div>
              </div>`;
            }).join('');
        drop.classList.add('show');
      } else {
        onLookupInput(which);
      }
    }

    function pickCandidate(idx, keepDrop) {
      const c = candidates[idx];
      if (!c) return;
      selected = c;
      document.getElementById('inp-wo-id').value = c.wo_id;
      document.getElementById('inp-node-id').value = c.node_id;
      document.getElementById('inp-wo-id').classList.add('auto-filled');
      document.getElementById('inp-node-id').classList.add('auto-filled');

      document.getElementById('info-wo-id').textContent = c.wo_id;
      document.getElementById('info-node-id').textContent = c.node_id;
      document.getElementById('info-project').textContent = c.project_name || '—';
      document.getElementById('info-city').textContent = (c.city || '—') + (c.region ? ' / ' + c.region : '');
      document.getElementById('info-timeline').textContent = fmtDate(c.timeline_finish);
      document.getElementById('info-category').textContent = c.category || '—';
      document.getElementById('boq-info').classList.add('show');

      closeDrop('drop-wo');
      closeDrop('drop-node');
    }

    function clearSelection(clearInputs) {
      selected = null;
      document.getElementById('boq-info').classList.remove('show');
      const wo = document.getElementById('inp-wo-id');
      const node = document.getElementById('inp-node-id');
      wo.classList.remove('auto-filled');
      node.classList.remove('auto-filled');
      if (clearInputs !== false) {
        wo.value = '';
        node.value = '';
      }
    }

    document.addEventListener('click', function(e) {
      if (!e.target.closest('.combo-wrap')) {
        closeDrop('drop-wo');
        closeDrop('drop-node');
      }
    });

    function clearFileInput(id) {
      const input = document.getElementById(id);
      if (!input) return;
      input.value = '';
      const disp = input.parentElement.querySelector('.file-name-display');
      if (disp) disp.remove();
    }

    function onFileChange(input) {
      const existing = input.parentElement.querySelector('.file-name-display');
      if (existing) existing.remove();
      if (input.files && input.files[0]) {
        const el = document.createElement('div');
        el.className = 'file-name-display';
        el.textContent = '\u2713 ' + input.files[0].name;
        input.parentElement.appendChild(el);
      }
    }

    function setFieldError(id, isError) {
      const el = document.getElementById(id);
      if (el) el.classList.toggle('wo-field-error', isError);
    }
    function clearAllFieldErrors() {
      document.querySelectorAll('.wo-field-error').forEach(el => el.classList.remove('wo-field-error'));
    }

    let toastTimer = null;
    function showErrorToast(msg) {
      const toast = document.getElementById('wo-error-toast');
      toast.textContent = msg;
      toast.classList.add('show');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => toast.classList.remove('show'), 4000);
    }

    async function submitBoq() {
      clearAllFieldErrors();
      const errBox = document.getElementById('form-error');
      errBox.classList.remove('show');

      const woVal   = document.getElementById('inp-wo-id').value.trim();
      const nodeVal = document.getElementById('inp-node-id').value.trim();
      const fileBoq = document.getElementById('file-boq');
      let valid = true;

      if (!woVal) { setFieldError('field-wo-id', true); valid = false; }
      if (!nodeVal) { setFieldError('field-node-id', true); valid = false; }
      if (!selected || selected.wo_id !== woVal || selected.node_id !== nodeVal) {
        if (!selected) {
          setFieldError('field-wo-id', true);
          setFieldError('field-node-id', true);
        }
        valid = false;
      }
      if (!fileBoq.files || !fileBoq.files[0]) {
        setFieldError('field-boq', true);
        valid = false;
      }

      if (!valid) {
        showErrorToast('Please select a Work Order and upload the BOQ file first.');
        return;
      }

      const fd = new FormData();
      fd.append('wo_id', woVal);
      fd.append('node_id', nodeVal);
      fd.append('file_boq', await compressImage(fileBoq.files[0]));

      const btn = document.getElementById('btn-submit');
      btn.disabled = true;
      btn.innerHTML = '<span class="wo-spinner" style="border-top-color:#fff;border-color:rgba(255,255,255,.3);"></span> Uploading…';

      try {
        const res = await fetch(`${API_URL}?action=submit_boq`, { method: 'POST', body: fd });
        const rawText = await res.text();
        if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0, 300)}`);
        let data;
        try { data = JSON.parse(rawText); } catch (e) { throw new Error(`Invalid server response: ${rawText.substring(0, 200)}`); }
        if (!data.success) throw new Error(data.message || 'Failed to submit BOQ.');

        candidates = candidates.filter(c => !(c.wo_id === woVal && c.node_id === nodeVal));
        showSuccess(data.wo_id, data.node_id);
      } catch (e) {
        errBox.classList.add('show');
        document.getElementById('form-error-text').textContent = e.message;
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-upload"></i> Submit BOQ';
      }
    }

    function compressImage(file) {
      if (!file.type.startsWith('image/')) return Promise.resolve(file);
      return new Promise((resolve) => {
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
          URL.revokeObjectURL(url);
          let w = img.width, h = img.height;
          const maxDim = 1920;
          if (w > maxDim || h > maxDim) {
            const ratio = Math.min(maxDim / w, maxDim / h);
            w = Math.round(w * ratio); h = Math.round(h * ratio);
          }
          const c = document.createElement('canvas');
          c.width = w; c.height = h;
          const ctx = c.getContext('2d');
          ctx.drawImage(img, 0, 0, w, h);
          c.toBlob(blob => {
            resolve(new File([blob], file.name, { type: file.type }));
          }, file.type, 0.8);
        };
        img.src = url;
      });
    }

    function showSuccess(woId, nodeId) {
      const overlay = document.createElement('div');
      overlay.id = 'success-overlay';
      overlay.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(12,24,42,.55);backdrop-filter:blur(5px);display:flex;align-items:center;justify-content:center;padding:20px;';
      overlay.innerHTML = `
        <div style="background:#fff;border-radius:14px;padding:32px 28px;max-width:380px;width:100%;text-align:center;box-shadow:0 24px 64px rgba(0,0,0,.2);border:1px solid #DDE2E9;">
          <div style="width:54px;height:54px;border-radius:50%;background:linear-gradient(135deg,#EDF7F6,#C8E8E4);display:flex;align-items:center;justify-content:center;margin:0 auto 18px;box-shadow:0 2px 8px rgba(11,94,88,.15);">
            <i class="bi bi-check-circle-fill" style="font-size:24px;color:#0B5E58;"></i>
          </div>
          <p style="font-size:16px;font-weight:800;color:#111827;margin-bottom:8px;letter-spacing:-.3px;">BOQ Uploaded Successfully</p>
          <p style="font-size:11.5px;color:#526070;margin-bottom:8px;line-height:1.6;">The BOQ file has been attached to:</p>
          <p style="font-size:20px;font-weight:800;color:#0B5E58;margin-bottom:2px;letter-spacing:.5px;font-family:monospace;">${escHtml(woId)}</p>
          <p style="font-size:11px;color:#8FA0B0;margin-bottom:24px;">Node ID: ${escHtml(nodeId)}</p>
          <button onclick="document.getElementById('success-overlay').remove(); resetForm();"
            style="width:100%;padding:12px;background:linear-gradient(to bottom,#0E6A63,#084742);border:none;border-bottom:2px solid rgba(0,0,0,.15);border-radius:8px;color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 2px 8px rgba(11,94,88,.3);">
            <i class="bi bi-plus-circle-fill"></i> Submit Another BOQ
          </button>
        </div>`;
      document.body.appendChild(overlay);
    }

    function resetForm() {
      clearSelection(true);
      clearFileInput('file-boq');
      clearAllFieldErrors();
      document.getElementById('form-error').classList.remove('show');
      const btn = document.getElementById('btn-submit');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-upload"></i> Submit BOQ';
    }

    loadCandidates();
  </script>

</body>
</html>
