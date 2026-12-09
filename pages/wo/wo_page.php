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

// Project Type: A = halaman ini. B / C = wo_page_bc.php. Default A bila tidak dikirim.
$projectType = strtoupper(trim($_GET['project_type'] ?? 'A'));
if (in_array($projectType, ['B', 'C'], true)) {
    header('Location: wo_page_bc.php?project_type=' . $projectType);
    exit;
}
$projectType = 'A';
$PT_CONFIG_ONLY = true; require __DIR__ . '/../../API/wo/project_type_modal.php'; unset($PT_CONFIG_ONLY);
$isOltAgg = stripos($PT_OPTIONS[$projectType]['label'] ?? '', 'OLT') !== false;   // Project OLT & AGG
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Work Order — Input Page</title>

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

          <!-- FLAGGING AREA TYPE + PROJECT NAME / NODE ID -->
          <div id="split-flagging-project">
            <!-- Normal mode: grid with flagging + project name -->
            <div class="wo-split wo-split-small" id="normal-flagging-row">
              <div class="wo-field" id="field-flagging-type">
                <label class="wo-label">Flagging Area</label>
                <select id="sel-flagging-type" class="wo-select" onchange="onFlaggingTypeChange(this)" required>
                  <option value="">Loading…</option>
                </select>
              </div>
              <div class="wo-field" id="field-project-name">
                <label class="wo-label" id="label-project-name">Project Name</label>
                <input type="text" id="inp-project-name" class="wo-input" placeholder="Enter project name…" autocomplete="off" required>
              </div>
            </div>
            <!-- Dismantle mode: single row with flagging + node parts -->
            <div class="wo-split wo-split-small" id="node-row-dismantle" style="display:none;">
              <div class="wo-field" id="field-flagging-type-dismantle">
                <label class="wo-label">Flagging Area</label>
                <select id="sel-flagging-type-dismantle" class="wo-select" onchange="onFlaggingTypeChange(this)" required>
                  <option value="">Loading…</option>
                </select>
              </div>
              <div class="wo-field" id="field-node-id">
                <label class="wo-label">Node ID</label>
                <div style="display:flex;gap:8px;">
                  <input type="text" id="inp-node-prefix" class="wo-input" placeholder="XXX" maxlength="3" autocomplete="off" style="text-transform:uppercase;flex:0.8;" oninput="onNodeInput()">
                  <input type="text" id="inp-node-number" class="wo-input" placeholder="00000" maxlength="5" autocomplete="off" style="flex:1.2;" oninput="onNodeInput()">
                  <input type="text" id="inp-node-id" class="wo-input auto-filled" readonly placeholder="Auto" style="flex:1.5;">
                </div>
                <div class="wo-hint" id="hint-node-id">3-letter code + 5-digit number</div>
                <div class="wo-hint invalid" id="hint-node-duplicate" style="display:none;"><i class="bi bi-exclamation-triangle-fill"></i> Node ID ini sudah ada</div>
              </div>
            </div>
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

          <!-- CABLE — New Cable Details (Cable Type multi-pilih & Plan Cable Length) -->
          <div class="wo-section-label" id="section-label-cable" style="display:none;">New Cable Details</div>
          <div class="wo-split" id="row-cable" style="display:none;">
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

          <!-- FISHBONE — untuk Flagging Area Type = Government, Improvement, Inisiative -->
          <div class="wo-section-label" id="section-label-fishbone" style="display:none;">Fishbone</div>
          <div id="split-fishbone" style="display:none;">
            <div class="wo-field" id="field-fishbone-type">
              <label class="wo-label">Fishbone Type</label>
              <select id="sel-fishbone-type" class="wo-select" onchange="onFishboneTypeChange()">
                <option value="">Select fishbone type…</option>
                <option value="Backbone">Backbone</option>
                <option value="Feeder">Feeder</option>
                <option value="Access">Access</option>
              </select>
            </div>
            <div class="wo-split" id="fishbone-points-row" style="display:none;">
              <div class="wo-field" id="field-fishbone-start">
                <label class="wo-label">Start Point</label>
                <input type="text" id="inp-fishbone-start" class="wo-input" placeholder="MH/HH" autocomplete="off">
              </div>
              <div class="wo-field" id="field-fishbone-end">
                <label class="wo-label">End Point</label>
                <input type="text" id="inp-fishbone-end" class="wo-input" placeholder="MH/HH" autocomplete="off">
              </div>
            </div>
            <div class="wo-field" id="field-fishbone-site" style="display:none;">
              <label class="wo-label">Site ID</label>
              <input type="text" id="inp-fishbone-site" class="wo-input" placeholder="Enter Site ID…" autocomplete="off" oninput="onSiteIdInput()">
              <div class="wo-hint invalid" id="hint-site-duplicate" style="display:none;"><i class="bi bi-exclamation-triangle-fill"></i> Site ID ini sudah ada</div>
            </div>
          </div>

          <div class="wo-section-label">Location</div>

          <!-- CITY + REGION -->
          <div class="wo-split">
            <div class="wo-field" id="field-city">
              <label class="wo-label">City</label>
              <div class="combo-wrap" style="position:relative;">
                <input type="text" id="inp-city" class="wo-input" placeholder="Select a city…" autocomplete="off" readonly onclick="toggleCityDrop()" onkeydown="onCityKey(event)" style="cursor:pointer;" required>
                <div id="drop-city" style="display:none;position:absolute;top:calc(100% + 4px);left:0;right:0;z-index:50;background:#fff;border:1.5px solid var(--c-border);border-radius:7px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,.1);">
                  <!-- Kolom ini HANYA memfilter daftar; nilai City hanya bisa diisi dengan klik item -->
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

          <div class="wo-section-label" id="section-label-vendor">Vendor &amp; Jadwal</div>

          <!-- VENDOR TYPE -->
          <div class="wo-field" id="field-vendor-type">
            <label class="wo-label">Vendor</label>
            <div class="wo-toggle-group">
              <button type="button" class="wo-toggle-btn" id="btn-apjatel" onclick="setVendorType('Apjatel')">
                <i class="bi bi-building"></i> Apjatel
              </button>
              <button type="button" class="wo-toggle-btn" id="btn-non-apjatel" onclick="setVendorType('SJUT')">
                <i class="bi bi-buildings"></i> SJUT
              </button>
            </div>
          </div>

          <!-- VENDOR APJATEL (manual input) -->
          <div class="wo-field" id="field-vendor-apjatel" style="display:none;">
            <label class="wo-label">Vendor Name (Apjatel)</label>
            <input type="text" id="inp-vendor-apjatel" class="wo-input" placeholder="Enter vendor name…" autocomplete="off">
          </div>

          <!-- PROJECT CATEGORY (dismantle only) -->
          <div class="wo-field" id="field-project-category" style="display:none;">
            <label class="wo-label">What is the category of this project?</label>
            <div class="wo-toggle-group wo-toggle-group-3">
              <button type="button" class="wo-toggle-btn" id="btn-cat-partial" onclick="setProjectCategory('0 Subs Active HFC')">
                <i class="bi bi-arrow-left-right"></i> 0 Subs Active HFC
              </button>
              <button type="button" class="wo-toggle-btn" id="btn-cat-aging" onclick="setProjectCategory('Aging Threshold 13+ Month')">
                <i class="bi bi-hourglass-split"></i> Aging Threshold 13+ Month
              </button>
              <button type="button" class="wo-toggle-btn" id="btn-cat-ch" onclick="setProjectCategory('Request by CH')">
                <i class="bi bi-person-check"></i> Request by CH
              </button>
            </div>
          </div>

          <!-- DECARBONIZATION AREA (dismantle only) -->
          <div class="wo-field" id="field-decarbonization" style="display:none;">
            <label class="wo-label">Is this a decarbonization area?</label>
            <div class="wo-toggle-group">
              <button type="button" class="wo-toggle-btn" id="btn-decarb-yes" onclick="setDecarbonization('Yes')">
                <i class="bi bi-check-circle"></i> Yes
              </button>
              <button type="button" class="wo-toggle-btn" id="btn-decarb-no" onclick="setDecarbonization('No')">
                <i class="bi bi-x-circle"></i> No
              </button>
            </div>
          </div>

          <div class="wo-split">
            <div class="wo-field" id="field-hp-active" style="display:none;">
              <label class="wo-label">HP Active HFC</label>
              <input type="number" id="inp-hp-active" class="wo-input" placeholder="Enter HP Active HFC count…" min="0" step="1" autocomplete="off">
            </div>
            <div class="wo-field" id="field-timeline">
              <label class="wo-label">Plan Finish</label>
              <input type="date" id="inp-timeline" class="wo-input" autocomplete="off" required>
            </div>
          </div>          

          <!-- TICKET REQUEST DISMANTLE (dismantle only) -->
          <div class="wo-field" id="field-ticket-dismantle" style="display:none;">
            <label class="wo-label">Ticket Request Dismantle</label>
            <div style="display:flex;gap:8px;">
              <input type="text" id="inp-ticket-prefix" class="wo-input" placeholder="XXX" maxlength="3" autocomplete="off" style="text-transform:uppercase;flex:0.8;" oninput="onTicketInput()">
              <input type="text" id="inp-ticket-number" class="wo-input" placeholder="00000000000000000000" maxlength="20" autocomplete="off" style="flex:1.2;" oninput="onTicketInput()">
              <input type="text" id="inp-ticket-id" class="wo-input auto-filled" readonly placeholder="Auto" style="flex:1.5;">
            </div>
            <div class="wo-hint" id="hint-ticket-id">3-letter code + 20-digit number</div>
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

          <!-- ABD -->
          <div class="wo-field" id="field-abd-cmld">
            <label class="wo-label">ABD</label>
            <input type="file" id="file-abd-cmld" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip" onchange="onFileChange(this)">
          </div>

          <!-- KMZ (only shown for Government / Improvement / Inisiative) -->
          <div class="wo-field" id="field-kmz" style="display:none;">
            <label class="wo-label" id="label-kmz">KMZ</label>
            <input type="file" id="file-kmz" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip,.kmz" onchange="onFileChange(this)">
          </div>

          <!-- APD (hanya Flagging Area Improvement, opsional) -->
          <div class="wo-field" id="field-apd" style="display:none;">
            <label class="wo-label">APD (opsional)</label>
            <input type="file" id="file-apd" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip" onchange="onFileChange(this)">
          </div>

          <!-- Surat Government (hanya Flagging Area Improvement, opsional — jika ada surat pemda).
               Dikirim sebagai file_surat_government -> kolom file_surat_government. -->
          <div class="wo-field" id="field-surat-government-imp" style="display:none;">
            <label class="wo-label">Surat Government (Jika ada surat pemda)</label>
            <input type="file" id="file-surat-government-imp" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip" onchange="onFileChange(this)">
          </div>

          <!-- Surat Government (hanya tampil bila Government + Fishbone Type = Backbone, wajib) -->
          <div class="wo-field" id="field-surat-government" style="display:none;">
            <label class="wo-label">Surat Government</label>
            <input type="file" id="file-surat-government" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip" onchange="onFileChange(this)">
          </div>

          <!-- Surat Penunjukkan (only shown when flagging area = Government AND vendor type = Apjatel, wajib) -->
          <div class="wo-field" id="field-surat-penunjukkan" style="display:none;">
            <label class="wo-label">Surat Penunjukkan</label>
            <input type="file" id="file-surat-penunjukkan" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip" onchange="onFileChange(this)">
          </div>

          <!-- List Customer Active (dismantle only) -->
          <div class="wo-field" id="field-list-cust-active" style="display:none;">
            <label class="wo-label">List Customer Active</label>
            <input type="file" id="file-list-cust-active" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip" onchange="onFileChange(this)">
          </div>

          <!-- List HPA (dismantle only) -->
          <div class="wo-field" id="field-list-hpa" style="display:none;">
            <label class="wo-label">List HPA</label>
            <input type="file" id="file-list-hpa" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip" onchange="onFileChange(this)">
          </div>

          <!-- CH REQUEST DOCUMENT (dismantle + category = Request by CH only) -->
          <div class="wo-field" id="field-ch-document" style="display:none;">
            <label class="wo-label">CH Request Document</label>
            <input type="file" id="file-ch-request" class="wo-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.rar,.zip" onchange="onFileChange(this)">
          </div>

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
    const IS_OLT_AGG = <?= $isOltAgg ? 'true' : 'false' ?>;   // Project OLT & AGG → tampil OLT ID & Input ID
    const API_URL = '../../API/wo/wo_api.php';

    let cityRegionMap = {};
    let selectedVendorType = null;
    let projectCategory = null;
    let decarbonization = null;
    let cityList = [];
    let nodeExists = false;
    let siteExists = false;
    let siteCheckTimer = null;

    // Daftar City hardcoded (bukan lagi dari master_nosa). Region diisi
    // dari mapping hardcoded CITY_REGION_MAP (fallback ke city_region_map API).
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

    async function loadMasterData() {
      try {
        const res  = await fetch(`${API_URL}?action=get_master_data`);
        const raw  = await res.text();
        if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${raw.substring(0,200)}`);
        let data;
        try { data = JSON.parse(raw); }
        catch(e) { throw new Error(`Invalid response: ${raw.substring(0,200)}`); }
        if (!data.success) throw new Error(data.message || 'Failed to load master data.');

        const selFlag = document.getElementById('sel-flagging-type');
        const selFlag2 = document.getElementById('sel-flagging-type-dismantle');
        const opts = '<option value="">Select flagging area…</option>' +
          data.flagging_area_types.map(v => `<option value="${escHtml(v)}">${escHtml(v)}</option>`).join('');
        selFlag.innerHTML = opts;
        selFlag2.innerHTML = opts;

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
      btn.textContent = v.length ? v.join(', ') : 'Select cable type…';
      btn.classList.toggle('placeholder', !v.length);
      if (v.length) setFieldError('field-cable-type', false);
    }
    function clearCableTypes() {
      document.querySelectorAll('.ms-cable-cb').forEach(cb => cb.checked = false);
      onCableMsChange();
      document.getElementById('ms-cable-type').classList.remove('open');
    }
    function toggleCableMs(e) {
      e.stopPropagation();
      document.getElementById('ms-cable-type').classList.toggle('open');
    }
    document.addEventListener('click', function (e) {
      const w = document.getElementById('ms-cable-type');
      if (w && !w.contains(e.target)) w.classList.remove('open');
    });

    function clearFileInput(id) {
      const input = document.getElementById(id);
      if (!input) return;
      input.value = '';
      const disp = input.parentElement.querySelector('.file-name-display');
      if (disp) disp.remove();
    }

    // Surat Penunjukkan hanya ditampilkan jika Flagging Area Type = Government
    // DAN Vendor Type = Apjatel (file opsional). Di luar kondisi itu field
    // disembunyikan dan file yang sudah dipilih dibuang.
    function isSuratPenunjukkanVisible() {
      const ft = (document.getElementById('sel-flagging-type').value || document.getElementById('sel-flagging-type-dismantle').value || '').toLowerCase();
      return ft === 'government' && selectedVendorType === 'Apjatel';
    }
    function updateSuratPenunjukkanField() {
      const show = isSuratPenunjukkanVisible();
      document.getElementById('field-surat-penunjukkan').style.display = show ? 'block' : 'none';
      if (!show) {
        clearFileInput('file-surat-penunjukkan');
        setFieldError('field-surat-penunjukkan', false);
      }
    }

    // ── FISHBONE (Flagging Area Type = Government, Improvement, Inisiative) ──
    const FISHBONE_FLAGGING_TYPES = ['government', 'improvement', 'inisiative'];
    // Backbone / Feeder → Start & End Point (placeholder "MH/HH"; untuk
    // Feeder placeholder End Point dikosongkan). Access → Site ID saja.
    function resetSiteDuplicateState() {
      siteExists = false;
      clearTimeout(siteCheckTimer);
      document.getElementById('hint-site-duplicate').style.display = 'none';
    }

    function onFishboneTypeChange() {
      const t = document.getElementById('sel-fishbone-type').value;
      const showPoints = t === 'Backbone' || t === 'Feeder';
      const showSite = t === 'Access';
      document.getElementById('fishbone-points-row').style.display = showPoints ? 'grid' : 'none';
      document.getElementById('field-fishbone-site').style.display = showSite ? 'block' : 'none';
      document.getElementById('inp-fishbone-end').placeholder = t === 'Feeder' ? '' : 'MH/HH';
      if (!showPoints) {
        document.getElementById('inp-fishbone-start').value = '';
        document.getElementById('inp-fishbone-end').value = '';
        setFieldError('field-fishbone-start', false);
        setFieldError('field-fishbone-end', false);
      }
      if (!showSite) {
        document.getElementById('inp-fishbone-site').value = '';
        setFieldError('field-fishbone-site', false);
        resetSiteDuplicateState();
      }
      updateGovFileFields();
    }

    // Government: KMZ selalu wajib. Surat Government wajib & hanya tampil
    // bila Fishbone Type = Backbone; selain itu disembunyikan (hanya KMZ).
    function updateGovFileFields() {
      const ft = (document.getElementById('sel-flagging-type').value || document.getElementById('sel-flagging-type-dismantle').value || '').toLowerCase();
      const needSurat = ft === 'government' && document.getElementById('sel-fishbone-type').value === 'Backbone';
      document.getElementById('field-surat-government').style.display = needSurat ? 'block' : 'none';
      if (!needSurat) {
        clearFileInput('file-surat-government');
        setFieldError('field-surat-government', false);
      }
    }

    function updateFishboneField() {
      const ft = (document.getElementById('sel-flagging-type').value || document.getElementById('sel-flagging-type-dismantle').value || '').toLowerCase();
      const show = FISHBONE_FLAGGING_TYPES.includes(ft);
      document.getElementById('section-label-fishbone').style.display = show ? 'block' : 'none';
      document.getElementById('split-fishbone').style.display = show ? 'block' : 'none';
      if (!show) {
        document.getElementById('sel-fishbone-type').value = '';
        document.getElementById('inp-fishbone-start').value = '';
        document.getElementById('inp-fishbone-end').value = '';
        document.getElementById('inp-fishbone-site').value = '';
        setFieldError('field-fishbone-type', false);
        resetSiteDuplicateState();
        onFishboneTypeChange();
      }
    }

    function onFlaggingTypeChange(sourceEl) {
      const sel1 = document.getElementById('sel-flagging-type');
      const sel2 = document.getElementById('sel-flagging-type-dismantle');
      const val = sourceEl ? sourceEl.value : (sel1.value || sel2.value);
      sel1.value = val;
      sel2.value = val;
      const isDismantle = val.toLowerCase() === 'dismantle';
      const isGovernment = val.toLowerCase() === 'government';

      // Cable Type & Plan Cable Length: tampil bila Flagging Area dipilih dan bukan Dismantle
      const showCable = val !== '' && !isDismantle;
      document.getElementById('row-cable').style.display = showCable ? 'grid' : 'none';
      document.getElementById('section-label-cable').style.display = showCable ? 'block' : 'none';
      if (!showCable) {
        clearCableTypes();
        document.getElementById('inp-cable-length').value = '';
        setFieldError('field-cable-type', false);
        setFieldError('field-cable-length', false);
      }
      const inpRemarks = document.getElementById('inp-remarks');
      const inpPn = document.getElementById('inp-project-name');
      const normalRow = document.getElementById('normal-flagging-row');
      const nodeRow = document.getElementById('node-row-dismantle');
      inpPn.style.display = isDismantle ? 'none' : 'block';
      normalRow.style.display = isDismantle ? 'none' : 'grid';
      nodeRow.style.display = isDismantle ? 'grid' : 'none';
      const rowOlt = document.getElementById('row-olt-agg');   // OLT ID + Input ID (Project OLT & AGG)
      if (rowOlt) rowOlt.style.display = isDismantle ? 'none' : 'grid';

      // Supporting documents — toggled based on flagging area type
      //   Dismantle                 → ABD+CMLD (BOQ submitted via Submit BOQ page)
      //   Government                → KMZ (wajib); + Surat Government (wajib) bila Fishbone Type = Backbone
      //   Improvement / Inisiative  → KMZ only (wajib)
      document.getElementById('field-abd-cmld').style.display = isDismantle ? 'block' : 'none';
      document.getElementById('field-kmz').style.display = isDismantle ? 'none' : 'block';
      document.getElementById('label-kmz').textContent = 'KMZ';
      const isImprovement = val.toLowerCase() === 'improvement';
      document.getElementById('field-apd').style.display = isImprovement ? 'block' : 'none';
      if (!isImprovement) clearFileInput('file-apd');
      // Surat Government (Jika ada surat pemda) — hanya Improvement, opsional
      document.getElementById('field-surat-government-imp').style.display = isImprovement ? 'block' : 'none';
      if (!isImprovement) clearFileInput('file-surat-government-imp');
      document.getElementById('field-hp-active').style.display = (isDismantle && projectCategory && projectCategory !== '0 Subs Active HFC') ? 'block' : 'none';

      document.getElementById('field-project-category').style.display = isDismantle ? 'block' : 'none';
      document.getElementById('field-decarbonization').style.display = isDismantle ? 'block' : 'none';
      document.getElementById('field-ticket-dismantle').style.display = isDismantle ? 'block' : 'none';
      document.getElementById('field-list-cust-active').style.display = (isDismantle && projectCategory !== '0 Subs Active HFC') ? 'block' : 'none';
      // List HPA is required for ALL dismantle project categories, including "0 Subs Active HFC"
      document.getElementById('field-list-hpa').style.display = isDismantle ? 'block' : 'none';
      if (!isDismantle) {
        projectCategory = null;
        document.getElementById('btn-cat-partial').classList.remove('active');
        document.getElementById('btn-cat-aging').classList.remove('active');
        document.getElementById('btn-cat-ch').classList.remove('active');
        decarbonization = null;
        document.getElementById('btn-decarb-yes').classList.remove('active');
        document.getElementById('btn-decarb-no').classList.remove('active');
        document.getElementById('field-ch-document').style.display = 'none';
        clearFileInput('file-ch-request');
        document.getElementById('inp-ticket-prefix').value = '';
        document.getElementById('inp-ticket-number').value = '';
        document.getElementById('inp-ticket-id').value = '';
        clearFileInput('file-list-cust-active');
        clearFileInput('file-list-hpa');
      }

      if (isDismantle) {
        clearFileInput('file-kmz');
        clearFileInput('file-surat-government');
      } else {
        clearFileInput('file-abd-cmld');
        if (!isGovernment) clearFileInput('file-surat-government');
      }

      const noVendorTypes = ['dismantle', 'improvement', 'inisiative'];
      const isNoVendor = noVendorTypes.includes(val.toLowerCase());

      if (isNoVendor) {
        document.getElementById('field-vendor-type').style.display = 'none';
        document.getElementById('field-vendor-apjatel').style.display = 'none';
        selectedVendorType = null;
        document.getElementById('btn-apjatel').classList.remove('active');
        document.getElementById('btn-non-apjatel').classList.remove('active');
        document.getElementById('inp-vendor-apjatel').value = '';
        document.getElementById('section-label-vendor').textContent = 'Jadwal';
      } else {
        document.getElementById('field-vendor-type').style.display = 'block';
        document.getElementById('section-label-vendor').textContent = 'Vendor & Schedule';
      }

      if (isDismantle) {
        onNodeInput();
      } else {
        inpPn.value = '';
        document.getElementById('inp-node-prefix').value = '';
        document.getElementById('inp-node-number').value = '';
        document.getElementById('inp-node-id').value = '';
        nodeExists = false;
        document.getElementById('hint-node-duplicate').style.display = 'none';
        setFieldError('field-node-id', false);
      }
      updateSuratPenunjukkanField();
      updateFishboneField();
      updateGovFileFields();
    }

    // Shows live "x/max" progress under a two-part (prefix+number) field and
    // flags it red once the user has started typing but hasn't reached the
    // required length yet — green + bold once complete.
    function updateComboHint(hintId, curA, maxA, curB, maxB, labelA, labelB) {
      const el = document.getElementById(hintId);
      if (!el) return;
      const complete = curA === maxA && curB === maxB;
      const started = curA > 0 || curB > 0;
      el.textContent = `Code ${curA}/${maxA} ${labelA} • Number ${curB}/${maxB} ${labelB}`;
      el.classList.toggle('complete', complete);
      el.classList.toggle('invalid', !complete && started);
    }

    function onNodeInput() {
      const prefix = document.getElementById('inp-node-prefix');
      const number = document.getElementById('inp-node-number');
      prefix.value = prefix.value.replace(/[^a-zA-Z]/g, '').toUpperCase();
      number.value = number.value.replace(/\D/g, '');
      const merged = prefix.value + number.value;
      document.getElementById('inp-node-id').value = merged;
      updateComboHint('hint-node-id', prefix.value.length, 3, number.value.length, 5, 'letters', 'digits');
      const complete = prefix.value.length === 3 && number.value.length === 5;
      const dupMsg = document.getElementById('hint-node-duplicate');
      if (!complete) {
        nodeExists = false;
        dupMsg.style.display = 'none';
        setFieldError('field-node-id', false);
        return;
      }
      checkNodeDuplicate(merged);
    }

    async function checkNodeDuplicate(nodeId) {
      try {
        const res = await fetch(`${API_URL}?action=check_node_id&node_id=${encodeURIComponent(nodeId)}`);
        const raw = await res.text();
        if (!res.ok) return;
        let data;
        try { data = JSON.parse(raw); } catch(e) { return; }
        if (!data.success) return;
        nodeExists = !!data.exists;
        const dupMsg = document.getElementById('hint-node-duplicate');
        if (data.exists) {
          dupMsg.style.display = 'block';
          setFieldError('field-node-id', true);
        } else {
          dupMsg.style.display = 'none';
          setFieldError('field-node-id', false);
        }
      } catch(e) { /* ignore network errors; submit-side check still applies */ }
    }

    // Site ID (Fishbone Type = Access) — cek duplikat ke kolom site_id.
    // Debounce 400ms supaya tidak menembak API tiap ketikan.
    function onSiteIdInput() {
      const val = document.getElementById('inp-fishbone-site').value.trim();
      clearTimeout(siteCheckTimer);
      if (!val) {
        siteExists = false;
        document.getElementById('hint-site-duplicate').style.display = 'none';
        setFieldError('field-fishbone-site', false);
        return;
      }
      siteCheckTimer = setTimeout(() => checkSiteIdDuplicate(val), 400);
    }

    async function checkSiteIdDuplicate(siteId) {
      try {
        const res = await fetch(`${API_URL}?action=check_site_id&site_id=${encodeURIComponent(siteId)}`);
        const raw = await res.text();
        if (!res.ok) return;
        let data;
        try { data = JSON.parse(raw); } catch(e) { return; }
        if (!data.success) return;
        // hanya berlaku untuk nilai yang sedang diketik sekarang
        const cur = document.getElementById('inp-fishbone-site').value.trim();
        if (cur !== siteId) return;
        siteExists = !!data.exists;
        const dupMsg = document.getElementById('hint-site-duplicate');
        if (data.exists) {
          dupMsg.style.display = 'block';
          setFieldError('field-fishbone-site', true);
        } else {
          dupMsg.style.display = 'none';
          setFieldError('field-fishbone-site', false);
        }
      } catch(e) { /* ignore network errors; submit-side check still applies */ }
    }

    function onTicketInput() {
      const prefix = document.getElementById('inp-ticket-prefix');
      const number = document.getElementById('inp-ticket-number');
      prefix.value = prefix.value.replace(/[^a-zA-Z]/g, '').toUpperCase();
      number.value = number.value.replace(/\D/g, '');
      const merged = prefix.value + number.value;
      document.getElementById('inp-ticket-id').value = merged;
      updateComboHint('hint-ticket-id', prefix.value.length, 3, number.value.length, 20, 'letters', 'digits');
    }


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

    function setVendorType(type) {
      selectedVendorType = type;
      document.getElementById('btn-apjatel').classList.toggle('active', type === 'Apjatel');
      document.getElementById('btn-non-apjatel').classList.toggle('active', type === 'SJUT');

      document.getElementById('field-vendor-apjatel').style.display = (type === 'Apjatel') ? 'block' : 'none';

      if (type === 'Apjatel') {
        selectedVendorType = 'Apjatel';
      } else {
        document.getElementById('inp-vendor-apjatel').value = '';
      }
      updateSuratPenunjukkanField();
    }

    function setProjectCategory(val) {
      projectCategory = val;
      document.getElementById('btn-cat-partial').classList.toggle('active', val === '0 Subs Active HFC');
      document.getElementById('btn-cat-aging').classList.toggle('active', val === 'Aging Threshold 13+ Month');
      document.getElementById('btn-cat-ch').classList.toggle('active', val === 'Request by CH');
      document.getElementById('field-ch-document').style.display = (val === 'Request by CH') ? 'block' : 'none';
      if (val !== 'Request by CH') {
        clearFileInput('file-ch-request');
      }

      // HP Active HFC, List Customer Active, and List HPA are only
      // relevant when the category is NOT "0 Subs Active HFC"
      const showHpActive = val !== '0 Subs Active HFC';
      document.getElementById('field-hp-active').style.display = showHpActive ? 'block' : 'none';
      if (!showHpActive) {
        document.getElementById('inp-hp-active').value = '';
      }

      document.getElementById('field-list-cust-active').style.display = showHpActive ? 'block' : 'none';
      if (!showHpActive) {
        clearFileInput('file-list-cust-active');
      }

      // List HPA is required for ALL dismantle project categories, including "0 Subs Active HFC"
      document.getElementById('field-list-hpa').style.display = 'block';
    }

    function setDecarbonization(val) {
      decarbonization = val;
      document.getElementById('btn-decarb-yes').classList.toggle('active', val === 'Yes');
      document.getElementById('btn-decarb-no').classList.toggle('active', val === 'No');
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

    function validateAndHighlight() {
      clearAllFieldErrors();
      const errors = [];

      const flaggingType = document.getElementById('sel-flagging-type').value || document.getElementById('sel-flagging-type-dismantle').value;
      const isDismantle = flaggingType && flaggingType.toLowerCase() === 'dismantle';
      const isGovernment = flaggingType && flaggingType.toLowerCase() === 'government';
      const hasFishbone = !!flaggingType && FISHBONE_FLAGGING_TYPES.includes(flaggingType.toLowerCase());
      const noVendorTypes = ['dismantle', 'improvement', 'inisiative'];
      const isNoVendor = flaggingType && noVendorTypes.includes(flaggingType.toLowerCase());

      if (!flaggingType) { errors.push('field-flagging-type'); }
      if (flaggingType && !isDismantle) {
        if (getCableTypes().length === 0) errors.push('field-cable-type');
        const cableLen = document.getElementById('inp-cable-length').value.trim();
        if (!/^\d+$/.test(cableLen) || parseInt(cableLen, 10) < 1) errors.push('field-cable-length');
      }
      if (!isDismantle && !document.getElementById('inp-project-name').value.trim()) errors.push('field-project-name');
      if (IS_OLT_AGG && !isDismantle) {
        if (!document.getElementById('inp-olt-id').value.trim()) errors.push('field-olt-id');
        if (!document.getElementById('inp-input-id').value.trim()) errors.push('field-input-id');
      }
      if (isDismantle && !document.getElementById('inp-node-id').value.trim()) errors.push('inp-node-prefix');
      if (isDismantle && document.getElementById('inp-node-prefix').value.trim().length !== 3) errors.push('inp-node-prefix');
      if (isDismantle && document.getElementById('inp-node-number').value.trim().length !== 5) errors.push('inp-node-number');
      if (isDismantle && nodeExists) errors.push('field-node-id');
      if (!CITY_LIST.includes(document.getElementById('inp-city').value)) errors.push('field-city');
      if (!isNoVendor && !selectedVendorType) errors.push('field-vendor-type');
      if (!isNoVendor && selectedVendorType === 'Apjatel' && !document.getElementById('inp-vendor-apjatel').value.trim()) errors.push('field-vendor-apjatel');
      if (isGovernment && selectedVendorType === 'Apjatel' && !document.getElementById('file-surat-penunjukkan').files[0]) errors.push('field-surat-penunjukkan');
      if (!document.getElementById('inp-timeline').value) errors.push('field-timeline');
      if (!document.getElementById('inp-request-by').value.trim()) errors.push('field-request-by');
      const emailVal = document.getElementById('inp-email').value.trim();
      if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) errors.push('field-email');
      if (!document.getElementById('inp-remarks').value.trim()) errors.push('field-remarks');
      if (isDismantle && !document.getElementById('file-abd-cmld').files[0]) errors.push('field-abd-cmld');
      const needsHpActive = isDismantle && projectCategory !== '0 Subs Active HFC';
      if (needsHpActive && !document.getElementById('inp-hp-active').value.trim()) errors.push('field-hp-active');
      if (needsHpActive && document.getElementById('inp-hp-active').value.trim() && !/^\d+$/.test(document.getElementById('inp-hp-active').value.trim())) errors.push('field-hp-active');
      if (!isDismantle && !document.getElementById('file-kmz').files[0]) errors.push('field-kmz');
      if (isDismantle && !projectCategory) errors.push('field-project-category');
      if (isDismantle && !decarbonization) errors.push('field-decarbonization');
      if (isDismantle && projectCategory === 'Request by CH' && !document.getElementById('file-ch-request').files[0]) errors.push('field-ch-document');
      // Ticket Request Dismantle is optional, but if partially filled it must still be valid (3-letter prefix + 20-digit number)
      if (isDismantle && document.getElementById('inp-ticket-prefix').value.trim() && document.getElementById('inp-ticket-prefix').value.trim().length !== 3) errors.push('field-ticket-dismantle');
      if (isDismantle && document.getElementById('inp-ticket-number').value.trim() && document.getElementById('inp-ticket-number').value.trim().length !== 20) errors.push('field-ticket-dismantle');
      if (isDismantle && needsHpActive && !document.getElementById('file-list-cust-active').files[0]) errors.push('field-list-cust-active');
      if (isDismantle && !document.getElementById('file-list-hpa').files[0]) errors.push('field-list-hpa');
      // Fishbone — Government / Improvement / Inisiative; field wajib sesuai Fishbone Type terpilih
      if (hasFishbone) {
        const fbType = document.getElementById('sel-fishbone-type').value;
        if (!fbType) errors.push('field-fishbone-type');
        if (fbType === 'Backbone' || fbType === 'Feeder') {
          if (!document.getElementById('inp-fishbone-start').value.trim()) errors.push('field-fishbone-start');
          if (!document.getElementById('inp-fishbone-end').value.trim()) errors.push('field-fishbone-end');
        }
        if (fbType === 'Access' && !document.getElementById('inp-fishbone-site').value.trim()) errors.push('field-fishbone-site');
        if (fbType === 'Access' && siteExists) errors.push('field-fishbone-site');
        // Backbone → Surat Government wajib, khusus Government (KMZ sudah divalidasi di atas)
        if (isGovernment && fbType === 'Backbone' && !document.getElementById('file-surat-government').files[0]) errors.push('field-surat-government');
      }

      if (errors.length) {
        errors.forEach(id => setFieldError(id, true));
        const firstEl = document.getElementById(errors[0]);
        if (firstEl) firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        let msg;
        if (nodeExists) msg = 'Node ID ini sudah ada';
        else if (siteExists) msg = 'Site ID ini sudah ada';
        else msg = `${errors.length} field(s) incomplete — please check the highlighted fields`;
        showErrorToast(msg);
        return false;
      }
      return true;
    }

    async function submitWo() {
      if (!validateAndHighlight()) return;

      const errBox = document.getElementById('form-error');
      errBox.classList.remove('show');

      const sel1 = document.getElementById('sel-flagging-type');
      const sel2 = document.getElementById('sel-flagging-type-dismantle');
      const flaggingType = sel1.value || sel2.value;
      const isDismantle = flaggingType && flaggingType.toLowerCase() === 'dismantle';
      const isGovernment = flaggingType && flaggingType.toLowerCase() === 'government';
      const hasFishbone = !!flaggingType && FISHBONE_FLAGGING_TYPES.includes(flaggingType.toLowerCase());
      const noVendorTypes = ['dismantle', 'improvement', 'inisiative'];
      const isNoVendor = flaggingType && noVendorTypes.includes(flaggingType.toLowerCase());
      const vendor = (selectedVendorType === 'Apjatel')
        ? document.getElementById('inp-vendor-apjatel').value.trim()
        : '';

      const fd = new FormData();
      fd.append('project_name',       isDismantle ? ('DSM - ' + document.getElementById('inp-node-id').value.trim()) : document.getElementById('inp-project-name').value.trim());
      fd.append('flagging_area_type', flaggingType);
      fd.append('project_type',       '<?= $projectType ?>');
      if (IS_OLT_AGG && !isDismantle) {
        fd.append('olt_id',   document.getElementById('inp-olt-id').value.trim());
        fd.append('input_id', document.getElementById('inp-input-id').value.trim());
      }
      if (flaggingType && !isDismantle) {
        getCableTypes().forEach(ct => fd.append('cable_type[]', ct));
        fd.append('cable_lenght', document.getElementById('inp-cable-length').value.trim());
      }
      if (hasFishbone) {
        fd.append('fishbone_type', document.getElementById('sel-fishbone-type').value);
        fd.append('start_point', document.getElementById('inp-fishbone-start').value.trim());
        fd.append('end_point', document.getElementById('inp-fishbone-end').value.trim());
        fd.append('site_id', document.getElementById('inp-fishbone-site').value.trim());
      }
      fd.append('node_id',            document.getElementById('inp-node-id').value.trim());
      fd.append('city',               document.getElementById('inp-city').value.trim());
      fd.append('region',             document.getElementById('inp-region').value);
      fd.append('vendor_type',        isNoVendor ? '' : selectedVendorType);
      fd.append('assign_vendor',       isNoVendor ? '' : vendor);
      fd.append('timeline_finish',    document.getElementById('inp-timeline').value);
      fd.append('request_by',         document.getElementById('inp-request-by').value.trim());
      fd.append('email',              document.getElementById('inp-email').value.trim());
      fd.append('remarks',            document.getElementById('inp-remarks').value.trim());
      if (isDismantle && projectCategory !== '0 Subs Active HFC') {
        fd.append('hp_active_hfc', document.getElementById('inp-hp-active').value.trim());
      } else if (isDismantle) {
        fd.append('hp_active_hfc', '0');
      }
      fd.append('project_category', projectCategory || '');
      if (isDismantle) {
        fd.append('decarbonization', decarbonization || '');
      }
      if (isDismantle) {
        fd.append('ticket_req_dismantle', document.getElementById('inp-ticket-id').value.trim());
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
            const ctx = c.getContext('2d');
            ctx.drawImage(img, 0, 0, w, h);
            c.toBlob(blob => {
              resolve(new File([blob], file.name, { type: file.type }));
            }, file.type, 0.8);
          };
          img.src = url;
        });
      }

      const fileAbd = document.getElementById('file-abd-cmld');
      const fileKmz = document.getElementById('file-kmz');
      const fileGov = document.getElementById('file-surat-government');
      const fileGovImp = document.getElementById('file-surat-government-imp');
      const fileApd = document.getElementById('file-apd');
      if (isDismantle && fileAbd.files[0]) fd.append('file_abd_cmld', await compressImage(fileAbd.files[0]));
      if (!isDismantle) {
        if (fileKmz.files[0]) fd.append('file_kmz', await compressImage(fileKmz.files[0]));
        else if (isGovernment) fd.append('file_kmz', '');
      }
      if (flaggingType && flaggingType.toLowerCase() === 'improvement' && fileApd.files[0]) fd.append('file_apd', await compressImage(fileApd.files[0]));
      // Improvement: Surat Government opsional (jika ada surat pemda) -> kolom file_surat_government
      if (flaggingType && flaggingType.toLowerCase() === 'improvement' && fileGovImp.files[0]) fd.append('file_surat_government', await compressImage(fileGovImp.files[0]));
      const filePenunjukkan = document.getElementById('file-surat-penunjukkan');
      if (isGovernment) {
        fd.append('file_surat_government', fileGov.files[0] ? await compressImage(fileGov.files[0]) : '');
        if (selectedVendorType === 'Apjatel') {
          fd.append('file_apjatel', filePenunjukkan.files[0] ? await compressImage(filePenunjukkan.files[0]) : '');
        }
      }
      const fileChReq = document.getElementById('file-ch-request');
      if (isDismantle && projectCategory === 'Request by CH' && fileChReq.files[0]) fd.append('file_ch_request', await compressImage(fileChReq.files[0]));
      const fileCustAct = document.getElementById('file-list-cust-active');
      if (isDismantle && fileCustAct.files[0]) fd.append('file_list_cust_act', await compressImage(fileCustAct.files[0]));
      const fileHpa = document.getElementById('file-list-hpa');
      if (isDismantle && fileHpa.files[0]) fd.append('file_list_hpa', await compressImage(fileHpa.files[0]));

      const btn = document.getElementById('btn-submit');
      btn.disabled = true;
      btn.innerHTML = '<span class="wo-spinner" style="border-top-color:#fff;border-color:rgba(255,255,255,.3);"></span> Submitting…';

      try {
        const res = await fetch(`${API_URL}?action=submit`, {
          method: 'POST',
          body: fd,
        });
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
      document.getElementById('row-cable').style.display = 'none';
      document.getElementById('section-label-cable').style.display = 'none';
      clearCableTypes();
      document.getElementById('inp-cable-length').value = '';
      document.getElementById('inp-project-name').value = '';
      document.getElementById('inp-project-name').style.display = 'block';
      if (IS_OLT_AGG) {
        document.getElementById('inp-olt-id').value = '';
        document.getElementById('inp-input-id').value = '';
        document.getElementById('row-olt-agg').style.display = 'grid';
      }
      document.getElementById('normal-flagging-row').style.display = 'grid';
      document.getElementById('node-row-dismantle').style.display = 'none';
      document.getElementById('inp-node-prefix').value = '';
      document.getElementById('inp-node-number').value = '';
      document.getElementById('inp-node-id').value = '';
      nodeExists = false;
      document.getElementById('hint-node-duplicate').style.display = 'none';
      document.getElementById('hint-node-id').textContent = '3-letter code + 5-digit number';
      document.getElementById('hint-node-id').classList.remove('complete', 'invalid');
      document.getElementById('sel-flagging-type').value = '';
      document.getElementById('sel-flagging-type-dismantle').value = '';
      document.getElementById('sel-fishbone-type').value = '';
      document.getElementById('inp-fishbone-start').value = '';
      document.getElementById('inp-fishbone-end').value = '';
      document.getElementById('inp-fishbone-site').value = '';
      resetSiteDuplicateState();
      document.getElementById('inp-fishbone-end').placeholder = 'MH/HH';
      document.getElementById('section-label-fishbone').style.display = 'none';
      document.getElementById('split-fishbone').style.display = 'none';
      document.getElementById('fishbone-points-row').style.display = 'none';
      document.getElementById('field-fishbone-site').style.display = 'none';
      document.getElementById('inp-city').value = '';
      document.getElementById('inp-region').value = '';
      selectedVendorType = null;
      document.getElementById('btn-apjatel').classList.remove('active');
      document.getElementById('btn-non-apjatel').classList.remove('active');
      document.getElementById('field-vendor-apjatel').style.display = 'none';
      document.getElementById('section-label-vendor').textContent = 'Vendor & Schedule';
      document.getElementById('inp-vendor-apjatel').value = '';
      document.getElementById('inp-timeline').value = '';
      document.getElementById('inp-request-by').value = '';
      document.getElementById('inp-email').value = '';
      document.getElementById('inp-remarks').value = '';
      // Reset file inputs
      document.getElementById('file-abd-cmld').value = '';
      document.getElementById('file-kmz').value = '';
      clearFileInput('file-apd');
      document.getElementById('field-apd').style.display = 'none';
      clearFileInput('file-surat-government-imp');
      document.getElementById('field-surat-government-imp').style.display = 'none';
      document.getElementById('file-surat-government').value = '';
      document.getElementById('inp-hp-active').value = '';
      document.getElementById('field-hp-active').style.display = 'none';
      projectCategory = null;
      document.getElementById('btn-cat-partial').classList.remove('active');
      document.getElementById('btn-cat-aging').classList.remove('active');
      document.getElementById('btn-cat-ch').classList.remove('active');
      decarbonization = null;
      document.getElementById('btn-decarb-yes').classList.remove('active');
      document.getElementById('btn-decarb-no').classList.remove('active');
      document.getElementById('field-decarbonization').style.display = 'none';
      document.getElementById('field-project-category').style.display = 'none';
      document.getElementById('field-ch-document').style.display = 'none';
      clearFileInput('file-ch-request');
      document.getElementById('inp-ticket-prefix').value = '';
      document.getElementById('inp-ticket-number').value = '';
      document.getElementById('inp-ticket-id').value = '';
      document.getElementById('hint-ticket-id').textContent = '3-letter code + 20-digit number';
      document.getElementById('hint-ticket-id').classList.remove('complete', 'invalid');
      document.getElementById('field-ticket-dismantle').style.display = 'none';
      clearFileInput('file-list-cust-active');
      clearFileInput('file-list-hpa');
      document.getElementById('field-list-cust-active').style.display = 'none';
      document.getElementById('field-list-hpa').style.display = 'none';
      document.getElementById('field-abd-cmld').style.display = 'none';
      document.getElementById('field-apd').style.display = 'block';
      document.getElementById('field-surat-government').style.display = 'none';
      document.getElementById('file-surat-penunjukkan').value = '';
      document.getElementById('field-surat-penunjukkan').style.display = 'none';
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
