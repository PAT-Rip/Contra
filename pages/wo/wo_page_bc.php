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

// ── Project Type B / C ────────────────────────────────────────────────
// Halaman ini khusus Project Type B dan C (tanpa Flagging Area Type).
// Project Type A memakai wo_page.php.
$projectType = strtoupper(trim($_GET['project_type'] ?? ''));
if (!in_array($projectType, ['B', 'C'], true)) {
    header('Location: wo_page.php?project_type=A');
    exit;
}
$PT_CONFIG_ONLY = true; require __DIR__ . '/../../API/wo/project_type_modal.php'; unset($PT_CONFIG_ONLY);
$isOltAgg = stripos($PT_OPTIONS[$projectType]['label'] ?? '', 'OLT') !== false;   // Project OLT & AGG
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Work Order — Input Page (<?= htmlspecialchars($PT_OPTIONS[$projectType]['label']) ?>)</title>

  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">

  <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../../assets/css/main.css" rel="stylesheet">

  <style>
    /* ── TOKENS ──────────────────────────────────────────────── */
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

    /* ── NOTIFICATION ── */
    .notif-wrap { position: relative; }
    .notif-btn {
      position: relative; display: flex; align-items: center; justify-content: center;
      width: 34px; height: 34px; border-radius: 8px;
      border: 1.5px solid var(--c-border); background: transparent;
      color: var(--c-muted); cursor: pointer; font-size: 15px;
      transition: all .15s;
    }
    .notif-btn:hover { border-color: var(--c-accent); color: var(--c-accent); background: var(--c-accent-bg); }
    .notif-badge {
      position: absolute; top: -4px; right: -4px;
      min-width: 18px; height: 18px; border-radius: 99px;
      background: #B42318; color: #fff;
      font-size: 9.5px; font-weight: 800;
      display: none; align-items: center; justify-content: center;
      padding: 0 4px; box-shadow: 0 2px 6px rgba(180,35,24,.35);
    }
    .notif-badge.show { display: flex; }
    .notif-popup {
      display: none; position: absolute; top: calc(100% + 8px); right: 0;
      width: 400px; max-height: 420px; overflow-y: auto;
      background: var(--c-surface); border: 1px solid var(--c-border);
      border-radius: 10px; box-shadow: 0 12px 40px rgba(16,24,40,.18);
      z-index: 300;
    }
    .notif-popup.show { display: block; }
    .notif-popup-header {
      padding: 12px 16px; border-bottom: 1px solid var(--c-border);
      font-size: 12px; font-weight: 700; color: var(--c-text);
      display: flex; align-items: center; justify-content: space-between;
      background: #F8FAFB; border-radius: 10px 10px 0 0;
    }
    .notif-popup-header span { font-size: 10px; font-weight: 600; color: var(--c-faint); }
    .notif-popup-item {
      padding: 12px 16px; border-bottom: 1px solid #f0f2f5;
      font-size: 12px; line-height: 1.6; color: var(--c-text);
    }
    .notif-popup-item:last-child { border-bottom: none; }
    .notif-popup-item:hover { background: var(--c-accent-bg); }
    .notif-popup-item .n-woid { font-weight: 700; color: var(--c-accent); font-size: 11.5px; }
    .notif-popup-item .n-status { font-weight: 600; }
    .notif-status-approved { color: #15803D; }
    .notif-status-rejected { color: #B42318; }
    .notif-popup-item .n-date { color: var(--c-muted); font-size: 11px; }
    .notif-popup-item .n-remark { color: #7a8fa6; font-size: 11px; font-style: italic; margin-top: 2px; }
    .notif-popup-item .n-decision { color: var(--c-muted); font-size: 11px; margin-top: 2px; }
    .notif-popup-empty {
      padding: 32px 16px; text-align: center; color: var(--c-muted); font-size: 12.5px;
    }

    .navbar-toggle {
      display: none; background: none; border: none; color: var(--c-text); font-size: 20px; cursor: pointer; padding: 6px;
    }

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
      overflow: hidden;
    }
    .wo-card-header {
      padding: 14px 22px 13px; border-bottom: 1px solid var(--c-border);
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
      background: linear-gradient(to bottom, #FAFBFD, #F5F7FA);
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

    /* SECTION DIVIDERS */
    .wo-section { margin-bottom: 22px; }
    .wo-section-label {
      display: flex; align-items: center; gap: 8px;
      font-size: 10px; font-weight: 700;
      color: var(--c-faint); text-transform: uppercase; letter-spacing: .6px;
      margin-top: 28px; margin-bottom: 14px;
    }
    .wo-section-label-first { margin-top: 0; }
    .wo-section-label::after {
      content: ''; flex: 1; height: 1px; background: var(--c-border);
    }

    /* FIELDS */
    .wo-label {
      display: block; font-size: 10.5px; font-weight: 700;
      color: var(--c-muted); text-transform: uppercase; letter-spacing: .4px;
      margin-bottom: 5px;
    }
    .wo-field { margin-bottom: 18px; }
    .wo-input, .wo-select, textarea.wo-input {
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
    textarea.wo-input { height: auto; resize: vertical; min-height: 82px; }

    .wo-select {
      appearance: none; -webkit-appearance: none; cursor: pointer;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23526070' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19.5 8.25l-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E");
      background-repeat: no-repeat; background-position: right 12px center; background-size: 14px;
      padding-right: 34px;
    }

    /* MULTI-SELECT DROPDOWN (Cable Type) */
    .ms-wrap { position: relative; }
    .ms-btn { text-align: left; display: block; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ms-btn.placeholder { color: #8FA0B0; }
    .ms-panel {
      display: none; position: absolute; z-index: 50; left: 0; right: 0; top: calc(100% + 4px);
      background: #fff; border: 1.5px solid var(--c-border); border-radius: 8px;
      box-shadow: 0 6px 18px rgba(0,0,0,.12); max-height: 220px; overflow-y: auto; padding: 4px;
    }
    .ms-wrap.open .ms-panel { display: block; }
    .ms-opt { display: flex; align-items: center; gap: 8px; padding: 7px 10px; border-radius: 6px; font-size: 13px; cursor: pointer; margin: 0; }
    .ms-opt:hover { background: var(--c-accent-bg); }
    .ms-opt input { accent-color: var(--c-accent); margin: 0; }
    .wo-field-error .ms-btn { border-color: #D93025; }

    .wo-split { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px; }
    .wo-split.wo-split-small { grid-template-columns: 1.1fr 2fr; }
    .wo-split .wo-field { margin-bottom: 0; }
    #split-flagging-project { margin-bottom: 18px; }

    .wo-toggle-group {
      display: flex; border-radius: 8px; overflow: hidden;
      border: 1.5px solid var(--c-border);
      background: #FAFBFC;
    }
    .wo-toggle-btn {
      flex: 1; padding: 10px 10px; border: none; background: transparent;
      font-family: inherit; font-size: 12.5px; font-weight: 600;
      color: var(--c-muted); cursor: pointer;
      transition: background .15s, color .15s;
      display: flex; align-items: center; justify-content: center; gap: 6px;
      border-right: 1.5px solid var(--c-border);
      min-height: 40px; position: relative;
    }
    .wo-toggle-btn:last-child { border-right: none; }
    .wo-toggle-btn:hover:not(.active) { background: var(--c-accent-bg); color: var(--c-accent); }
    .wo-toggle-btn.active {
      background: var(--c-accent);
      color: #fff;
      box-shadow: inset 0 1px 0 rgba(255,255,255,.1);
    }
    .wo-toggle-group-3 .wo-toggle-btn {
      flex-direction: column; gap: 4px; padding: 10px 6px;
      font-size: 11px; text-align: center; line-height: 1.25;
    }
    .wo-toggle-group-3 .wo-toggle-btn i { font-size: 14px; }
    @media (max-width: 480px) {
      .wo-toggle-group-3 { flex-direction: column; }
      .wo-toggle-group-3 .wo-toggle-btn { border-right: none; border-bottom: 1.5px solid var(--c-border); flex-direction: row; }
      .wo-toggle-group-3 .wo-toggle-btn:last-child { border-bottom: none; }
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

    .wo-error-box {
      display: none; align-items: flex-start; gap: 10px;
      background: var(--c-error-bg); border: 1px solid #F3C6C2;
      border-radius: 8px; padding: 11px 14px;
      font-size: 12.5px; color: var(--c-error); margin-bottom: 16px; line-height: 1.5;
    }
    .wo-error-box.show { display: flex; }
    .wo-error-box i { margin-top: 1px; flex-shrink: 0; }

    .wo-field-error .wo-input,
    .wo-field-error .wo-select {
      border-color: var(--c-error) !important;
      background: #FFF7F7 !important;
      box-shadow: 0 0 0 3px rgba(180,35,24,.08) !important;
    }
    .wo-field-error .wo-toggle-group {
      border-color: var(--c-error) !important;
      background: #FFF7F7 !important;
      box-shadow: 0 0 0 3px rgba(180,35,24,.08) !important;
    }
    /* Some fields (Node ID / Ticket ID parts) attach the error class
       directly to the <input>, not to a wrapping .wo-field — cover that too */
    input.wo-input.wo-field-error {
      border-color: var(--c-error) !important;
      background: #FFF7F7 !important;
      box-shadow: 0 0 0 3px rgba(180,35,24,.08) !important;
    }

    .wo-hint {
      font-size: 10.5px;
      color: var(--c-faint);
      margin-top: 6px;
      transition: color .15s;
    }
    .wo-hint.complete { color: var(--c-accent); font-weight: 600; }
    .wo-hint.invalid  { color: var(--c-error); }

    .wo-spinner {
      width: 13px; height: 13px; border: 2px solid rgba(255,255,255,.3);
      border-top-color: #fff; border-radius: 50%;
      animation: spin .65s linear infinite; flex-shrink: 0; display: inline-block;
    }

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
    @keyframes spin { to { transform: rotate(360deg); } }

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
      .navbar-toggle { display: flex; align-items: center; }
      .navbar-sep { display: none; }
    }
    @media (max-width: 480px) {
      .wo-split, .wo-split.wo-split-small { grid-template-columns: 1fr; }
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
      <a href="wo_page.php" class="active"><i class="bi bi-plus-circle"></i> Request Work Order</a>
      <a href="wo_status.php"><i class="bi bi-list-check"></i> Work Order Status</a>
      <a href="wo_boq.php"><i class="bi bi-file-earmark-text"></i> Submit BOQ</a>
    </div>
    <div class="navbar-right">
      <div class="notif-wrap">
        <button class="notif-btn" id="notif-btn" onclick="toggleNotifPopup()" title="Notifications">
          <i class="bi bi-bell"></i>
          <span class="notif-badge" id="notif-badge">0</span>
        </button>
        <div class="notif-popup" id="notif-popup"></div>
      </div>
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
          <div class="page-heading-icon"><i class="bi bi-file-earmark-plus-fill"></i></div>
          <h1>Create Work Order <span class="pt-badge"><?= htmlspecialchars($PT_OPTIONS[$projectType]['label']) ?></span><button type="button" class="pt-change" onclick="if (typeof ptOpen === 'function') { ptOpen(); } else { alert('Pop up project belum termuat: project_type_modal.php belum terpasang di folder yang sama atau masih versi lama. Timpa dengan file terbaru lalu tekan Ctrl+F5.'); }"><i class="bi bi-arrow-left-right"></i> Change Project</button></h1>
        </div>
        <p>Please fill in all fields carefully before submitting the form.</p>
      </div>

      <div class="wo-card" id="wo-card">
        <div class="wo-card-header">
          <div class="wo-card-header-left">
            <span class="wo-step-badge">1</span>
            <span class="wo-card-title">Work Order Details</span>
          </div>
        </div>
        <div class="wo-card-body">

          <div class="wo-error-box" id="form-error">
            <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;"></i>
            <span id="form-error-text">Please complete all required fields first.</span>
          </div>

          <div class="wo-section-label wo-section-label-first">Work Details</div>

          <!-- PROJECT NAME (tanpa Flagging Area) -->
          <div class="wo-field" id="field-project-name">
            <label class="wo-label">Project Name</label>
            <input type="text" id="inp-project-name" class="wo-input" placeholder="Enter project name…" autocomplete="off" required>
          </div>

          <?php if ($isOltAgg): ?>
          <!-- OLT ID + INPUT ID (khusus Project OLT & AGG) -->
          <div class="wo-split" id="row-olt-agg">
            <div class="wo-field" id="field-olt-id">
              <label class="wo-label">OLT ID</label>
              <input type="text" id="inp-olt-id" class="wo-input" placeholder="Enter OLT ID…" autocomplete="off" required>
            </div>
            <div class="wo-field" id="field-input-id">
              <label class="wo-label">Input ID</label>
              <input type="text" id="inp-input-id" class="wo-input" placeholder="Enter Input ID…" autocomplete="off" required>
            </div>
          </div>
          <?php endif; ?>

          <?php if ($projectType === 'B'): // Network Resiliency ?>
          <!-- CABLE — Cable Type & Plan Cable Length -->
          <div class="wo-split" id="row-cable">
            <div class="wo-field" id="field-cable-type">
              <label class="wo-label">Cable Type</label>
              <div class="ms-wrap" id="ms-cable-type">
                <button type="button" class="wo-select ms-btn placeholder" id="ms-cable-btn" onclick="toggleCableMs(event)">Select cable type…</button>
                <div class="ms-panel" id="ms-cable-panel">
                  <?php foreach ($CABLE_TYPES as $ct): ?>
                  <label class="ms-opt"><input type="checkbox" class="ms-cable-cb" value="<?= htmlspecialchars($ct) ?>" onchange="onCableMsChange()"> <?= htmlspecialchars($ct) ?></label>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
            <div class="wo-field" id="field-cable-length">
              <label class="wo-label">Plan Cable Length</label>
              <input type="text" inputmode="numeric" id="inp-cable-length" class="wo-input" placeholder="0" maxlength="9" autocomplete="off" oninput="this.value=this.value.replace(/\D/g,'')">
            </div>
          </div>

          <?php endif; ?>

          <div class="wo-section-label">Location</div>

          <!-- CITY + REGION -->
          <div class="wo-split">
            <div class="wo-field" id="field-city">
              <label class="wo-label">City</label>
              <div class="combo-wrap" style="position:relative;">
                <input type="text" id="inp-city" class="wo-input" placeholder="Select a city…" autocomplete="off" readonly onclick="toggleCityDrop()" onkeydown="onCityKey(event)" style="cursor:pointer;" required>
                <div id="drop-city" style="display:none;position:absolute;top:calc(100% + 4px);left:0;right:0;z-index:50;background:#fff;border:1.5px solid var(--c-border);border-radius:7px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,.1);">
                  <div style="padding:8px;border-bottom:1px solid #f0f0f0;">
                    <input type="text" id="inp-city-search" placeholder="Search city…" autocomplete="off" oninput="renderCityDrop(this.value)" style="width:100%;padding:7px 10px;font-size:13px;border:1.5px solid var(--c-border);border-radius:6px;outline:none;">
                  </div>
                  <div id="drop-city-list" style="max-height:200px;overflow-y:auto;"></div>
                </div>
              </div>
            </div>
            <div class="wo-field" id="field-region">
              <label class="wo-label">Region</label>
              <input type="text" id="inp-region" class="wo-input auto-filled" readonly placeholder="—">
            </div>
          </div>

          <div class="wo-section-label">Jadwal</div>

          <div class="wo-split">
            <div class="wo-field" id="field-timeline">
              <label class="wo-label">Plan Finish</label>
              <input type="date" id="inp-timeline" class="wo-input" autocomplete="off" required>
            </div>
          </div>

          <!-- REQUEST BY -->
          <div class="wo-field" id="field-request-by">
            <label class="wo-label">Created By</label>
            <input type="text" id="inp-request-by" class="wo-input" placeholder="Enter the requester's name…" autocomplete="off" required>
          </div>

          <!-- EMAIL -->
          <div class="wo-field" id="field-email">
            <label class="wo-label">Email</label>
            <input type="email" id="inp-email" class="wo-input" placeholder="Enter email address…" autocomplete="off" required>
          </div>

          <!-- REMARKS -->
          <div class="wo-field" id="field-remarks">
            <label class="wo-label">Remarks</label>
            <textarea id="inp-remarks" class="wo-input" rows="3" placeholder="Catatan tambahan…" required></textarea>
          </div>

          <div class="wo-section-label">Supporting Documents</div>

          <!-- KMZ (wajib) -->
          <div class="wo-field" id="field-kmz">
            <label class="wo-label">KMZ</label>
            <input type="file" id="file-kmz" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip,.kmz" onchange="onFileChange(this)">
          </div>

          <?php if ($projectType === 'B'): // Network Resiliency ?>
          <!-- Detail Pekerjaan (wajib, khusus Network Resiliency) -->
          <div class="wo-field" id="field-job-details">
            <label class="wo-label">Detail Pekerjaan</label>
            <input type="file" id="file-job-details" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip,.kmz" onchange="onFileChange(this)">
          </div>
          <?php endif; ?>

          <button class="btn-wo-submit" id="btn-submit" onclick="submitWo()">
            <i class="bi bi-send-fill"></i> Submit Work Order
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

  <?php include __DIR__ . '/../../API/wo/project_type_modal.php'; ?>

  <script>
    const API_URL = '../../API/wo/wo_api.php';
    const PROJECT_TYPE = '<?= $projectType ?>';
    const IS_OLT_AGG = <?= $isOltAgg ? 'true' : 'false' ?>;   // Project OLT & AGG → tampil OLT ID & Input ID
    const HAS_CABLE = <?= $projectType === 'B' ? 'true' : 'false' ?>;   // hanya Network Resiliency
    const HAS_JOB_DETAILS = <?= $projectType === 'B' ? 'true' : 'false' ?>;   // hanya Network Resiliency

    let cityRegionMap = {};
    let cityList = [];

    const CITY_LIST = [
      'BALI',
      'BANDUNG',
      'BANDUNG BARAT',
      'BANDUNG SELATAN',
      'BANTUL',
      'BANYUMAS',
      'BATAM',
      'BATU',
      'BEKASI',
      'BINTARO',
      'BOGOR',
      'BOYOLALI',
      'BREBES',
      'CIBUBUR',
      'CILACAP',
      'CIMAHI',
      'CINERE',
      'CIPADUNG',
      'DELI SERDANG',
      'DEPOK',
      'GARUT',
      'GRESIK',
      'JAKARTA',
      'JAKARTA BARAT',
      'JAKARTA PUSAT',
      'JAKARTA SELATAN',
      'JAKARTA TIMUR',
      'JAKARTA UTARA',
      'JEMBER',
      'JONGGOL',
      'KARAWANG',
      'KIARACONDONG',
      'MADIUN',
      'MAGELANG',
      'MALANG',
      'MEDAN',
      'PALEMBANG',
      'PASURUAN',
      'PEMALANG',
      'PEMATANG SIANTAR',
      'PURWOKERTO',
      'SALATIGA',
      'SEMARANG',
      'SIDOARJO',
      'SIMALUNGUN',
      'SLEMAN',
      'SUBANG',
      'SUKOHARJO',
      'SUMEDANG',
      'SURABAYA',
      'SURAKARTA',
      'TANGERANG',
      'TANGERANG SELATAN',
      'TASIKMALAYA',
      'TEGAL',
      'YOGYAKARTA',
      'PATI',
    ];

    // Mapping hardcoded City → Region (sumber utama pengisian Region).
    const CITY_REGION_MAP = {
      'BALI': 'JAWA TIMUR',
      'BANDUNG': 'JAWA BARAT',
      'BANDUNG BARAT': 'JAWA BARAT',
      'BANDUNG SELATAN': 'JAWA BARAT',
      'BANTUL': 'JATENG SELATAN',
      'BANYUMAS': 'JATENG SELATAN',
      'BATAM': 'SUMATERA',
      'BATU': 'JAWA TIMUR',
      'BEKASI': 'JABO',
      'BINTARO': 'JABO',
      'BOGOR': 'JABO',
      'BOJONEGORO': 'JAWA TIMUR',
      'BOYOLALI': 'JATENG SELATAN',
      'BREBES': 'JATENG UTARA',
      'CIAMIS': 'JAWA BARAT',
      'CIANJUR': 'JAWA BARAT',
      'CIBUBUR': 'JABO',
      'CIKAMPEK': 'JAWA BARAT',
      'CILACAP': 'JATENG SELATAN',
      'CILEGON': 'JABO',
      'CIMAHI': 'JAWA BARAT',
      'CINERE': 'JABO',
      'CIPADUNG': 'JAWA BARAT',
      'CIREBON': 'JAWA BARAT',
      'DELI SERDANG': 'SUMATERA',
      'DEMAK': 'JATENG UTARA',
      'DEPOK': 'JABO',
      'GARUT': 'JAWA BARAT',
      'GRESIK': 'JAWA TIMUR',
      'INDRAMAYU': 'JAWA BARAT',
      'JAKARTA': 'JABO',
      'JAKARTA BARAT': 'JABO',
      'JAKARTA PUSAT': 'JABO',
      'JAKARTA SELATAN': 'JABO',
      'JAKARTA TIMUR': 'JABO',
      'JAKARTA UTARA': 'JABO',
      'JEMBER': 'JAWA TIMUR',
      'JONGGOL': 'JABO',
      'KARAWANG': 'JABO',
      'KEDIRI': 'JAWA TIMUR',
      'KIARACONDONG': 'JAWA BARAT',
      'KUNINGAN': 'JAWA BARAT',
      'MADIUN': 'JAWA TIMUR',
      'MAGELANG': 'JATENG SELATAN',
      'MALANG': 'JAWA TIMUR',
      'MEDAN': 'SUMATERA',
      'MOJOKERTO': 'JAWA TIMUR',
      'PALEMBANG': 'SUMATERA',
      'PASURUAN': 'JAWA TIMUR',
      'PATI': 'JATENG UTARA',
      'PEKALONGAN': 'JATENG UTARA',
      'PEMALANG': 'JATENG UTARA',
      'PEMATANG SIANTAR': 'SUMATERA',
      'PONOROGO': 'JAWA TIMUR',
      'PROBOLINGGO': 'JAWA TIMUR',
      'PURBALINGGA': 'JATENG SELATAN',
      'PURWAKARTA': 'JAWA BARAT',
      'PURWOKERTO': 'JATENG SELATAN',
      'SALATIGA': 'JATENG UTARA',
      'SEMARANG': 'JATENG UTARA',
      'SERANG': 'JABO',
      'SIDOARJO': 'JAWA TIMUR',
      'SIMALUNGUN': 'SUMATERA',
      'SLEMAN': 'JATENG SELATAN',
      'SOLO': 'JATENG SELATAN',
      'SUBANG': 'JAWA BARAT',
      'SUKABUMI': 'JAWA BARAT',
      'SUKOHARJO': 'JATENG SELATAN',
      'SUMEDANG': 'JAWA BARAT',
      'SURABAYA': 'JAWA TIMUR',
      'SURAKARTA': 'JATENG SELATAN',
      'TANGERANG': 'JABO',
      'TANGERANG SELATAN': 'JABO',
      'TASIKMALAYA': 'JAWA BARAT',
      'TEGAL': 'JATENG UTARA',
      'TULUNGAGUNG': 'JAWA TIMUR',
      'YOGYAKARTA': 'JATENG SELATAN',
    };

    // Master data hanya dipakai untuk fallback city → region
    async function loadMasterData() {
      try {
        const res  = await fetch(`${API_URL}?action=get_master_data`);
        const raw  = await res.text();
        if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${raw.substring(0,200)}`);
        let data;
        try { data = JSON.parse(raw); }
        catch(e) { throw new Error(`Invalid response: ${raw.substring(0,200)}`); }
        if (!data.success) throw new Error(data.message || 'Failed to load master data.');
        cityRegionMap = data.city_region_map || {};
        cityList = CITY_LIST;
      } catch (e) {
        showErrorToast(e.message || 'Failed to load master data.');
      }
    }
    function escHtml(s) {
      return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }
    loadMasterData();

    // ── Cable Type multi-select ──
    function getCableTypes() {
      return Array.from(document.querySelectorAll('.ms-cable-cb:checked')).map(cb => cb.value);
    }
    function onCableMsChange() {
      const v = getCableTypes();
      const btn = document.getElementById('ms-cable-btn');
      if (!btn) return;
      btn.textContent = v.length ? v.join(', ') : 'Select cable type…';
      btn.classList.toggle('placeholder', !v.length);
      if (v.length) setFieldError('field-cable-type', false);
    }
    function clearCableTypes() {
      document.querySelectorAll('.ms-cable-cb').forEach(cb => cb.checked = false);
      onCableMsChange();
      const wrap = document.getElementById('ms-cable-type');
      if (wrap) wrap.classList.remove('open');
    }
    function toggleCableMs(e) {
      e.stopPropagation();
      const wrap = document.getElementById('ms-cable-type');
      if (wrap) wrap.classList.toggle('open');
    }
    document.addEventListener('click', function (e) {
      const w = document.getElementById('ms-cable-type');
      if (w && !w.contains(e.target)) w.classList.remove('open');
    });

    function renderCityDrop(query) {
      const list = document.getElementById('drop-city-list');
      const q = (query || '').toLowerCase();
      // Tidak bergantung pada get_master_data: fallback langsung ke CITY_LIST
      const src = (cityList && cityList.length) ? cityList : CITY_LIST;
      const filtered = q ? src.filter(c => c.toLowerCase().includes(q)) : src;
      if (filtered.length === 0) {
        list.innerHTML = '<div style="padding:10px 14px;font-size:13px;color:#78716c;">No results found</div>';
        return;
      }
      list.innerHTML = filtered.map(c =>
        `<div class="city-item" data-value="${escHtml(c)}"
              style="padding:10px 14px;font-size:13px;cursor:pointer;border-bottom:1px solid #f0f0f0;transition:background .1s;"
              onmouseover="this.style.background='#F1F8F7'" onmouseout="this.style.background=''">${escHtml(c)}</div>`
      ).join('');
      list.querySelectorAll('.city-item').forEach(el => {
        el.addEventListener('click', () => selectCity(el.dataset.value));
      });
    }
    function openCityDrop() {
      const search = document.getElementById('inp-city-search');
      search.value = '';
      renderCityDrop('');
      document.getElementById('drop-city').style.display = 'block';
      search.focus();
    }
    function closeCityDrop() {
      document.getElementById('drop-city').style.display = 'none';
    }
    function toggleCityDrop() {
      const open = document.getElementById('drop-city').style.display === 'block';
      open ? closeCityDrop() : openCityDrop();
    }
    function onCityKey(e) {
      if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') { e.preventDefault(); openCityDrop(); }
      else if (e.key === 'Escape') { closeCityDrop(); }
    }
    // Klik di luar field City → tutup dropdown
    document.addEventListener('click', e => {
      if (e.target.closest('#drop-city') || e.target.id === 'inp-city') return;
      closeCityDrop();
    });
    function selectCity(city) {
      document.getElementById('inp-city').value = city;
      closeCityDrop();
      onCityChange();
    }
    function onCityChange() {
      const city = document.getElementById('inp-city').value;
      document.getElementById('inp-region').value = CITY_REGION_MAP[city] || cityRegionMap[city] || '';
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
      toastTimer = setTimeout(() => toast.classList.remove('show'), 3500);
    }

    // Aturan sama dengan Flagging Area "Improvement" di wo_page.php (tanpa Flagging Area):
    // Project Name, City, Plan Finish, Created By, Email, Remarks, KMZ → semua wajib.
    function validateAndHighlight() {
      clearAllFieldErrors();
      const errors = [];

      if (!document.getElementById('inp-project-name').value.trim()) errors.push('field-project-name');
      if (IS_OLT_AGG) {
        if (!document.getElementById('inp-olt-id').value.trim()) errors.push('field-olt-id');
        if (!document.getElementById('inp-input-id').value.trim()) errors.push('field-input-id');
      }
      if (HAS_CABLE) {
        if (!getCableTypes().length) errors.push('field-cable-type');
        const cableLen = document.getElementById('inp-cable-length').value.trim();
        if (!/^\d+$/.test(cableLen) || parseInt(cableLen, 10) < 1) errors.push('field-cable-length');
      }
      if (!CITY_LIST.includes(document.getElementById('inp-city').value)) errors.push('field-city');
      if (!document.getElementById('inp-timeline').value) errors.push('field-timeline');
      if (!document.getElementById('inp-request-by').value.trim()) errors.push('field-request-by');
      const emailVal = document.getElementById('inp-email').value.trim();
      if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) errors.push('field-email');
      if (!document.getElementById('inp-remarks').value.trim()) errors.push('field-remarks');
      if (!document.getElementById('file-kmz').files[0]) errors.push('field-kmz');
      if (HAS_JOB_DETAILS && !document.getElementById('file-job-details').files[0]) errors.push('field-job-details');

      if (errors.length) {
        errors.forEach(id => setFieldError(id, true));
        const firstEl = document.getElementById(errors[0]);
        if (firstEl) firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showErrorToast(`${errors.length} field(s) incomplete — please check the highlighted fields`);
        return false;
      }
      return true;
    }

    async function compressImage(file) {
      if (!file.type.startsWith('image/')) return file;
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
          c.getContext('2d').drawImage(img, 0, 0, w, h);
          c.toBlob(blob => resolve(new File([blob], file.name, { type: file.type })), file.type, 0.8);
        };
        img.src = url;
      });
    }

    async function submitWo() {
      if (!validateAndHighlight()) return;

      const errBox = document.getElementById('form-error');
      errBox.classList.remove('show');

      const fd = new FormData();
      // Tidak ada flagging_area_type: server mengisinya otomatis untuk Project Type B/C.
      fd.append('project_type',    PROJECT_TYPE);
      if (IS_OLT_AGG) {
        fd.append('olt_id',   document.getElementById('inp-olt-id').value.trim());
        fd.append('input_id', document.getElementById('inp-input-id').value.trim());
      }
      if (HAS_CABLE) {
        getCableTypes().forEach(ct => fd.append('cable_type[]', ct));
        fd.append('cable_lenght', document.getElementById('inp-cable-length').value.trim());
      }
      fd.append('project_name',    document.getElementById('inp-project-name').value.trim());
      fd.append('city',            document.getElementById('inp-city').value.trim());
      fd.append('region',          document.getElementById('inp-region').value);
      fd.append('timeline_finish', document.getElementById('inp-timeline').value);
      fd.append('request_by',      document.getElementById('inp-request-by').value.trim());
      fd.append('email',           document.getElementById('inp-email').value.trim());
      fd.append('remarks',         document.getElementById('inp-remarks').value.trim());

      const fileKmz = document.getElementById('file-kmz');
      if (fileKmz.files[0]) fd.append('file_kmz', await compressImage(fileKmz.files[0]));
      if (HAS_JOB_DETAILS) {
        const fileJob = document.getElementById('file-job-details');
        if (fileJob.files[0]) fd.append('file_job_details', await compressImage(fileJob.files[0]));
      }

      const btn = document.getElementById('btn-submit');
      btn.disabled = true;
      btn.innerHTML = '<span class="wo-spinner" style="border-top-color:#fff;border-color:rgba(255,255,255,.3);"></span> Submitting…';

      try {
        const res = await fetch(`${API_URL}?action=submit`, { method: 'POST', body: fd });
        const rawText = await res.text();
        if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0,300)}`);
        let data;
        try { data = JSON.parse(rawText); }
        catch(e) { throw new Error(`Invalid server response: ${rawText.substring(0,200)}`); }
        if (!data.success) throw new Error(data.message || 'Failed to submit data.');

        if (data.email_error) {
          showErrorToast('Work Order saved, but the notification email failed to send: ' + data.email_error);
        }
        showSuccess(data.wo_id, data.input_date);
      } catch (e) {
        errBox.classList.add('show');
        document.getElementById('form-error-text').textContent = e.message;
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send-fill"></i> Submit Work Order';
      }
    }

    function showSuccess(woId, inputDate) {
      const overlay = document.createElement('div');
      overlay.id = 'success-overlay';
      overlay.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(12,24,42,.55);backdrop-filter:blur(5px);display:flex;align-items:center;justify-content:center;padding:20px;';
      overlay.innerHTML = `
        <div style="background:#fff;border-radius:14px;padding:32px 28px;max-width:380px;width:100%;text-align:center;box-shadow:0 24px 64px rgba(0,0,0,.2);border:1px solid #DDE2E9;">
          <div style="width:54px;height:54px;border-radius:50%;background:linear-gradient(135deg,#EDF7F6,#C8E8E4);display:flex;align-items:center;justify-content:center;margin:0 auto 18px;box-shadow:0 2px 8px rgba(11,94,88,.15);">
            <i class="bi bi-check-circle-fill" style="font-size:24px;color:#0B5E58;"></i>
          </div>
          <p style="font-size:16px;font-weight:800;color:#111827;margin-bottom:8px;letter-spacing:-.3px;">Work Order Created Successfully</p>
          <p style="font-size:11.5px;color:#526070;margin-bottom:8px;line-height:1.6;">Your Work Order ID:</p>
          <p style="font-size:22px;font-weight:800;color:#0B5E58;margin-bottom:6px;letter-spacing:.5px;font-family:monospace;">${escHtml(woId)}</p>
          <p style="font-size:11px;color:#8FA0B0;margin-bottom:24px;">Input date: ${escHtml(inputDate)}</p>
          <button onclick="document.getElementById('success-overlay').remove(); resetForm();"
            style="width:100%;padding:12px;background:linear-gradient(to bottom,#0E6A63,#084742);border:none;border-bottom:2px solid rgba(0,0,0,.15);border-radius:8px;color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 2px 8px rgba(11,94,88,.3);">
            <i class="bi bi-plus-circle-fill"></i> Create New Work Order
          </button>
        </div>`;
      document.body.appendChild(overlay);
    }

    function resetForm() {
      if (HAS_CABLE) {
        clearCableTypes();
        document.getElementById('inp-cable-length').value = '';
      }
      ['inp-project-name','inp-olt-id','inp-input-id','inp-city','inp-region','inp-timeline','inp-request-by','inp-email','inp-remarks']
        .forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
      document.getElementById('file-kmz').value = '';
      if (HAS_JOB_DETAILS) document.getElementById('file-job-details').value = '';
      document.querySelectorAll('.file-name-display').forEach(el => el.remove());
      const btn = document.getElementById('btn-submit');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-send-fill"></i> Submit Work Order';
      clearAllFieldErrors();
      document.getElementById('form-error').classList.remove('show');
    }

    // ── NOTIFICATION: bell icon popup ──
    function fmtDate(d) {
      if (!d) return '';
      const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
      const parts = d.split('-');
      if (parts.length !== 3) return d;
      return parts[2] + '-' + months[parseInt(parts[1],10)-1] + '-' + parts[0];
    }

    function toggleNotifPopup() {
      document.getElementById('notif-badge').classList.remove('show');
      const popup = document.getElementById('notif-popup');
      if (popup.classList.contains('show')) {
        popup.classList.remove('show');
        return;
      }
      fetch(`${API_URL}?action=notification&type=wo_changes`)
        .then(r => r.json())
        .then(d => { if (d.success) sessionStorage.setItem('wo_notif_seen', String(d.count)); })
        .catch(() => {});
      fetchAndShowNotifPopup();
    }

    async function fetchAndShowNotifPopup() {
      const popup = document.getElementById('notif-popup');
      popup.innerHTML = '<div class="notif-popup-empty"><span class="spinner"></span> Loading…</div>';
      popup.classList.add('show');

      try {
        const res = await fetch(`${API_URL}?action=notification&type=wo_list`);
        const raw = await res.text();
        if (!res.ok) throw new Error(raw.slice(0, 200));
        const d = JSON.parse(raw);
        if (!d.success) throw new Error(d.message);

        if (d.data.length === 0) {
          popup.innerHTML = '<div class="notif-popup-empty">No status changes yet.</div>';
          return;
        }

        let html = '<div class="notif-popup-header">Status Updates <span>' + d.count + ' items</span></div>';
        d.data.forEach(item => {
          const status = item.status_approval || 'Approved';
          const isApproved = status === 'Approved';
          const statusCls = isApproved ? 'notif-status-approved' : 'notif-status-rejected';
          const date = isApproved ? fmtDate(item.approved_date) : fmtDate(item.rejected_date);

          let parts = [];
          parts.push('<span class="n-woid">(' + escHtml(item.wo_id) + ')</span>');
          if (item.node_id) parts.push('<span>' + escHtml(item.node_id) + '</span>');
          parts.push('<span><span class="n-status ' + statusCls + '">' + status + '</span> <span class="n-date">' + date + '</span></span>');

          let bottomParts = [];
          if (item.reject_remark && !isApproved) {
            bottomParts.push('<div class="n-remark">' + escHtml(item.reject_remark) + '</div>');
          }
          if (item.decision_by) {
            bottomParts.push('<div class="n-decision"><i class="bi bi-person-check"></i> ' + escHtml(item.decision_by) + '</div>');
          }

          html += '<div class="notif-popup-item">' + parts.join(', ');
          if (bottomParts.length) html += bottomParts.join('');
          html += '</div>';
        });
        popup.innerHTML = html;

        document.getElementById('notif-badge').classList.remove('show');
      } catch (e) {
        popup.innerHTML = '<div class="notif-popup-empty">Error: ' + escHtml(e.message) + '</div>';
      }
    }

    async function checkNotifBadge() {
      try {
        const res = await fetch(`${API_URL}?action=notification&type=wo_changes`);
        const raw = await res.text();
        if (!res.ok) return;
        const data = JSON.parse(raw);
        if (!data.success) return;
        const badge = document.getElementById('notif-badge');
        const lastSeen = parseInt(sessionStorage.getItem('wo_notif_seen') || '0', 10);
        const unread = data.count - lastSeen;
        if (unread > 0) {
          badge.textContent = unread > 99 ? '99+' : unread;
          badge.classList.add('show');
        } else {
          badge.classList.remove('show');
        }
      } catch (e) { /* ignore */ }
    }

    document.addEventListener('click', function(e) {
      const wrap = document.querySelector('.notif-wrap');
      if (wrap && !wrap.contains(e.target)) {
        document.getElementById('notif-popup').classList.remove('show');
      }
    });

    checkNotifBadge();
    setInterval(checkNotifBadge, 30000);

    setInterval(() => {
      fetch(`${API_URL}?action=ping`, { method: 'POST' }).catch(() => {});
    }, 5 * 60 * 1000);
  </script>

</body>
</html>