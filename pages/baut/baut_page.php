<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'], 'BAUT (B2S)')) {
    header('Location: ../../login.php');
    exit;
}

$username = $_SESSION['username'];
$vendor = $_SESSION['vendor'] ?? '';

// Cluster params — passed via GET or stored in session
$cluster_id = isset($_GET['cluster_id']) ? htmlspecialchars($_GET['cluster_id']) : ($_SESSION['cluster_id'] ?? '');
$fdt_id     = isset($_GET['fdt_id'])     ? htmlspecialchars($_GET['fdt_id'])     : ($_SESSION['fdt_id']     ?? '');
$pid        = isset($_GET['pid'])        ? htmlspecialchars($_GET['pid'])        : ($_SESSION['pid']        ?? '');

$has_data = $cluster_id && $fdt_id && $pid;

// Jika tidak ada cluster params, arahkan ke halaman Summary
if (!$has_data && !isset($_GET['create'])) {
    header('Location: summary_page.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>BAUT — Input Page</title>

  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">

  <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../../assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="../../assets/css/main.css" rel="stylesheet">

  <style>
    /* ── POPUP OVERLAY ── */
    .popup-overlay {
      position: fixed; inset: 0; z-index: 9999;
      background: rgba(0,0,0,.75);
      display: flex; align-items: center; justify-content: center;
      padding: 20px;
      opacity: 0; pointer-events: none;
      transition: opacity .25s ease;
    }
    .popup-overlay.show {
      opacity: 1; pointer-events: all;
    }

    .popup-card {
      background: #fff;
      border-radius: 16px;
      padding: 36px 32px;
      width: 100%; max-width: 400px;
      box-shadow: 0 24px 64px rgba(0,0,0,.3);
      transform: translateY(20px);
      transition: transform .25s ease;
    }
    .popup-overlay.show .popup-card {
      transform: translateY(0);
    }

    .popup-title {
      font-size: 18px; font-weight: 700; color: var(--text);
      margin-bottom: 4px; letter-spacing: -.3px;
    }
    .popup-sub {
      font-size: 13px; color: var(--muted);
      margin-bottom: 24px; line-height: 1.5;
    }

    /* ── COMBOBOX ── */
    .combo-wrap { position: relative; }
    .combo-chevron {
      position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
      pointer-events: none; color: var(--muted); transition: transform .2s;
    }
    .combo-chevron.open { transform: translateY(-50%) rotate(180deg); }
    .combo-chevron svg { width: 15px; height: 15px; }

    .combo-dropdown {
      display: none;
      position: absolute; top: calc(100% + 6px); left: 0; right: 0; z-index: 200;
      background: #fff; border: 1.5px solid var(--border);
      border-radius: 9px; max-height: 180px; overflow-y: auto;
      box-shadow: 0 8px 24px rgba(47,79,111,.12);
    }
    .combo-dropdown.open { display: block; }
    .combo-item {
      padding: 10px 14px; font-size: 13.5px; cursor: pointer;
      color: var(--text); transition: background .15s;
      border-bottom: 1px solid #f0f4f8;
    }
    .combo-item:last-child { border-bottom: none; }
    .combo-item:hover, .combo-item.active { background: #edfaf6; color: var(--accent); }
    .combo-item mark { background: none; color: var(--accent); font-weight: 700; }
    .combo-empty, .combo-loading {
      padding: 12px 14px; font-size: 13px; color: var(--muted);
      text-align: center; display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .combo-spinner {
      width: 13px; height: 13px; border: 2px solid #dce3ea;
      border-top-color: var(--accent); border-radius: 50%;
      animation: cspin .65s linear infinite; flex-shrink: 0;
    }
    @keyframes cspin { to { transform: rotate(360deg); } }

    .field-label-row {
      display: flex; align-items: center; justify-content: space-between; margin-bottom: 7px;
    }
    .field-label-row label { margin-bottom: 0; font-size: 12.5px; font-weight: 600; color: var(--text); }
    .combo-count { font-size: 11px; color: var(--muted); font-weight: 500; }
    .combo-count span { background: rgba(26,188,156,.12); color: var(--accent); border-radius: 100px; padding: 1px 7px; font-weight: 700; }

    .popup-field { margin-bottom: 14px; }
    .popup-input-wrap { position: relative; display: flex; align-items: center; }
    .popup-input-wrap svg.icon {
      position: absolute; left: 12px; width: 15px; height: 15px;
      color: var(--muted); pointer-events: none;
    }
    .popup-input {
      width: 100%; padding: 11px 12px 11px 38px;
      border: 1.5px solid var(--border); border-radius: 9px;
      font-family: inherit; font-size: 14px; color: var(--text);
      background: #fafbfc; outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .popup-input:focus {
      border-color: var(--accent); background: #fff;
      box-shadow: 0 0 0 3px rgba(26,188,156,.13);
    }
    .popup-input::placeholder { color: #b5c4d1; }
    .popup-input.auto-selected {
      background: #edfaf6 !important; border-color: var(--accent) !important;
      color: #0e8a6e !important; font-weight: 600;
    }

    .btn-reset-all {
      width: 100%; margin-top: 4px; margin-bottom: 12px;
      padding: 7px; border: 1.5px dashed #dce3ea; border-radius: 8px;
      background: none; cursor: pointer; text-align: center;
      font-size: 12px; font-weight: 600; color: var(--muted);
      font-family: inherit; transition: all .15s;
      display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .btn-reset-all:hover { border-color: #d94f4f; color: #d94f4f; background: #fff5f5; }
    .btn-reset-all svg { width: 13px; height: 13px; }

    .popup-error {
      display: none; align-items: center; gap: 8px;
      background: #fdf2f2; border: 1px solid #f5c5c5;
      border-radius: 8px; padding: 10px 12px;
      font-size: 13px; color: #d94f4f; margin-bottom: 14px;
    }
    .popup-error.show { display: flex; }
    .popup-error svg { width: 14px; height: 14px; flex-shrink: 0; }

    .btn-popup-continue {
      width: 100%; padding: 12px;
      background: var(--accent); border: none; border-radius: 9px;
      color: #fff; font-family: inherit; font-size: 14px; font-weight: 700;
      cursor: pointer; transition: background .2s, transform .12s;
    }
    .btn-popup-continue:hover { background: var(--accent-dark); transform: translateY(-1px); }
    .btn-popup-continue:disabled { opacity: .6; cursor: not-allowed; transform: none; }
    /* ── POPUP CLOSE BUTTON ─────────────────────────────────────────────── */
    .popup-close-btn {
      width: 32px; height: 32px; border: none; border-radius: 8px;
      background: #f0f4f8; color: #7a8fa8; cursor: pointer; font-size: 18px;
      display: flex; align-items: center; justify-content: center; flex-shrink: 0;
      transition: background .15s, color .15s; line-height: 1; padding: 0;
    }
    .popup-close-btn:hover { background: #fef2f2; color: #dc2626; }
    .btn-spinner {
      display: inline-block; width: 14px; height: 14px;
      border: 2px solid rgba(255,255,255,.35); border-top-color: #fff;
      border-radius: 50%; animation: cspin .65s linear infinite;
      vertical-align: middle; margin-right: 6px;
    }

    /* ── HEADER CREATE BAUT BUTTON ── */
    .btn-header-create {
      display: flex; align-items: center; gap: 6px;
      padding: 8px 16px; border-radius: 8px;
      background: var(--accent); color: #fff;
      font-size: 13px; font-weight: 600;
      border: none; cursor: pointer; text-decoration: none;
      transition: background .2s, transform .12s;
      font-family: inherit;
    }
    .btn-header-create:hover { background: var(--accent-dark); transform: translateY(-1px); color: #fff; }

    /* ── HEADER NAV TABS ── */
    .baut-header-nav {
      display: flex; gap: 2px;
      background: rgba(0,0,0,.06); border-radius: 9px; padding: 3px;
    }
    .baut-header-nav-btn {
      padding: 6px 14px; border-radius: 7px;
      font-size: 13px; font-weight: 600; color: var(--muted);
      text-decoration: none; display: flex; align-items: center; gap: 6px;
      transition: all .2s; cursor: pointer; white-space: nowrap;
      border: none; background: transparent; font-family: inherit;
    }
    .baut-header-nav-btn:hover { background: rgba(255,255,255,.6); color: var(--text); }
    .baut-header-nav-btn.active {
      background: #fff; color: var(--primary);
      box-shadow: 0 1px 4px rgba(0,0,0,.1);
    }

    /* ── BAUT FORM POPUP ── */
    .popup-form-overlay {
      position: fixed; inset: 0; z-index: 10000;
      background: rgba(0,0,0,.78);
      display: flex; align-items: center; justify-content: center;
      padding: 20px;
      opacity: 0; pointer-events: none;
      transition: opacity .25s ease;
    }
    .popup-form-overlay.show { opacity: 1; pointer-events: all; }

    .popup-form-card {
      background: #fff; border-radius: 16px;
      padding: 32px 32px 28px;
      width: 100%; max-width: 620px;
      max-height: 90vh; overflow-y: auto;
      box-shadow: 0 24px 64px rgba(0,0,0,.35);
      transform: translateY(20px);
      transition: transform .25s ease;
    }
    .popup-form-overlay.show .popup-form-card { transform: translateY(0); }

    .form-popup-title {
      font-size: 18px; font-weight: 700; color: var(--text);
      margin-bottom: 4px; letter-spacing: -.3px;
    }
    .form-popup-sub {
      font-size: 13px; color: var(--muted);
      margin-bottom: 24px; line-height: 1.5;
    }

    .form-section { margin-bottom: 20px; }
    .form-field { margin-bottom: 12px; }
    .form-label {
      display: block; font-size: 12px; font-weight: 600;
      color: var(--muted); margin-bottom: 5px; text-transform: uppercase; letter-spacing: .4px;
    }
    .form-input {
      width: 100%; padding: 9px 12px;
      border: 1.5px solid var(--border); border-radius: 8px;
      font-family: inherit; font-size: 14px; color: var(--text);
      background: #fafbfc; outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .form-input:focus {
      border-color: var(--accent); background: #fff;
      box-shadow: 0 0 0 3px rgba(26,188,156,.12);
    }
    .form-input[readonly] {
      background: #f0f4f8; color: var(--muted); cursor: default;
    }

    /* Line block */
    .line-block {
      border: 1.5px solid var(--border); border-radius: 12px;
      padding: 16px 16px 12px; margin-bottom: 14px;
      background: #fafbfc;
    }
    .line-block-header {
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 12px;
    }
    .line-title {
      font-size: 13px; font-weight: 700; color: var(--primary);
      display: flex; align-items: center; gap: 6px;
    }
    .line-title i { color: var(--accent); }

    /* FAT row */
    .fat-row {
      display: grid; grid-template-columns: 1fr 1fr auto;
      gap: 10px; align-items: end; margin-bottom: 8px;
    }
    .fat-row-label {
      font-size: 11px; font-weight: 600; color: var(--muted);
      text-transform: uppercase; letter-spacing: .4px; margin-bottom: 4px;
    }

    /* Buttons */
    .btn-add-fat {
      width: 100%; padding: 7px; margin-top: 4px;
      border: 1.5px dashed #c8d8e8; border-radius: 8px;
      background: none; cursor: pointer; font-family: inherit;
      font-size: 12px; font-weight: 600; color: var(--muted);
      display: flex; align-items: center; justify-content: center; gap: 6px;
      transition: all .15s;
    }
    .btn-add-fat:hover { border-color: var(--accent); color: var(--accent); background: #edfaf6; }

    .btn-add-line {
      padding: 8px 16px; border-radius: 8px;
      border: 1.5px solid var(--accent); background: none;
      color: var(--accent); font-family: inherit; font-size: 13px; font-weight: 600;
      cursor: pointer; display: flex; align-items: center; gap: 6px;
      transition: all .15s; margin-bottom: 16px;
    }
    .btn-add-line:hover { background: #edfaf6; }

    .btn-remove {
      width: 28px; height: 28px; border-radius: 6px;
      border: 1.5px solid #f5c5c5; background: #fff5f5;
      color: #d94f4f; cursor: pointer; font-size: 14px;
      display: flex; align-items: center; justify-content: center;
      transition: all .15s; flex-shrink: 0;
    }
    .btn-remove:hover { background: #d94f4f; color: #fff; }

    /* Validation */
    .hp-validation {
      display: none; padding: 10px 14px; border-radius: 8px;
      font-size: 13px; font-weight: 500; margin-bottom: 16px;
      align-items: center; gap: 8px;
    }
    .hp-validation.show { display: flex; }
    .hp-validation.ok { background: #edfaf6; border: 1px solid #a8e8d8; color: #138f74; }
    .hp-validation.err { background: #fdf2f2; border: 1px solid #f5c5c5; color: #d94f4f; }

    .btn-generate {
      width: 100%; padding: 13px;
      background: var(--primary); border: none; border-radius: 10px;
      color: #fff; font-family: inherit; font-size: 14px; font-weight: 700;
      cursor: pointer; transition: background .2s, transform .12s;
      display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .btn-generate:hover { background: #1e3a52; transform: translateY(-1px); }
    .btn-generate:disabled { opacity: .5; cursor: not-allowed; transform: none; }

    .form-divider { border: none; border-top: 1px solid var(--border); margin: 20px 0; }

    .hp-counter {
      font-size: 12px; color: var(--muted); text-align: right;
      margin-top: -8px; margin-bottom: 12px;
    }
    .hp-counter strong { color: var(--text); }
  </style>
</head>

<body class="index-page">

  <!-- ── BAUT STEP 1: Konfigurasi Line & FAT ── -->
  <div class="popup-form-overlay" id="popup-step1-overlay">
    <div class="popup-form-card" style="max-width:480px;">

      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:4px;">
        <div>
          <p class="form-popup-title" style="margin:0;">Line & FAT Configuration</p>
          <p class="form-popup-sub" style="margin-top:4px;">Specify the number of lines and FATs per line before filling in details.</p>
        </div>
        <button class="popup-close-btn" onclick="document.getElementById('popup-step1-overlay').classList.remove('show')" title="Close">&times;</button>
      </div>

      <div class="popup-error" id="step1-error">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:14px;height:14px;flex-shrink:0;">
          <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
        </svg>
        <span id="step1-error-text">All fields are required.</span>
      </div>

      <!-- Jumlah Line -->
      <div class="form-field" style="margin-bottom:20px;">
        <label class="form-label">Number of Lines</label>
        <input type="number" class="form-input" id="step1-line-count"
          placeholder="e.g. 3" min="1" max="26"
          oninput="renderStep1FatRows()"/>
      </div>

      <!-- Tabel FAT per Line -->
      <div id="step1-fat-table" style="display:none;margin-bottom:20px;">
        <table style="width:100%;border:1.5px solid var(--border);border-radius:10px;overflow:hidden;border-collapse:collapse;">
          <thead>
            <tr>
              <th style="background:#f0f4f8;padding:9px 14px;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;text-align:left;border-bottom:1px solid var(--border);width:80px;">Line</th>
              <th style="background:#f0f4f8;padding:9px 14px;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;text-align:left;border-bottom:1px solid var(--border);border-left:1px solid var(--border);">Number of FAT</th>
            </tr>
          </thead>
          <tbody id="step1-rows"></tbody>
        </table>
      </div>

      <button class="btn-popup-continue" id="btn-step1-next">
        <span id="btn-step1-inner">Continue to Detail Input</span>
      </button>

    </div>
  </div>

  <!-- ── BAUT STEP 2: Input Detail BAUT ── -->
  <div class="popup-form-overlay" id="popup-form-overlay">
    <div class="popup-form-card">

      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
        <p class="form-popup-title" style="margin:0;">BAUT Detail Input</p>
        <div style="display:flex;align-items:center;gap:6px;">
          <button onclick="backToStep1()" style="background:none;border:none;cursor:pointer;font-size:12px;color:var(--muted);font-family:inherit;display:flex;align-items:center;gap:4px;padding:4px 8px;border-radius:6px;transition:background .15s;" onmouseover="this.style.background='#f0f4f8'" onmouseout="this.style.background='none'">
            <i class="bi bi-arrow-left"></i> Back
          </button>
          <button class="popup-close-btn" onclick="document.getElementById('popup-form-overlay').classList.remove('show')" title="Close">&times;</button>
        </div>
      </div>
      <p class="form-popup-sub">Enter FAT suffix and HP per FAT. Total HP will be calculated automatically.</p>

      <!-- HP (auto) & FDT (readonly) -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px;">
        <div class="form-field">
          <label class="form-label">Total HP <span style="font-weight:400;text-transform:none;color:var(--accent);">(auto)</span></label>
          <input type="text" class="form-input" id="form-hp" readonly
            style="background:#edfaf6;border-color:#a8e8d8;color:#138f74;font-weight:700;"/>
        </div>
        <div class="form-field">
          <label class="form-label">FDT</label>
          <input type="text" class="form-input" id="form-fdt" readonly/>
        </div>
      </div>

      <hr class="form-divider">

      <!-- Lines container -->
      <div id="lines-container"></div>

      <!-- Creator -->
      <div class="form-field" style="margin-bottom:14px;">
        <label class="form-label">Executor <span style="font-weight:400;text-transform:none;color:var(--muted);">(name will be auto-capitalized)</span></label>
        <input type="text" class="form-input" id="form-creator"
          placeholder="Enter executor name..."
          oninput="updateValidation()"/>
      </div>

      <!-- Validation area -->
      <div class="hp-validation" id="fat-count-validation">
        <i class="bi bi-info-circle-fill"></i>
        <span id="fat-count-validation-text"></span>
      </div>
      <div class="hp-validation" id="fat-dup-validation" style="margin-top:6px;">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span id="fat-dup-validation-text"></span>
      </div>
      <div class="hp-validation" id="hp-validation" style="margin-top:6px;">
        <i class="bi bi-info-circle-fill"></i>
        <span id="hp-validation-text"></span>
      </div>

      <!-- Counters -->
      <div style="display:flex;justify-content:space-between;margin-top:8px;margin-bottom:16px;">
        <div class="hp-counter" style="text-align:left;">
          FAT diisi: <strong id="fat-filled-count">0</strong> / <strong id="fat-total-count">0</strong>
        </div>
        <div class="hp-counter">
          Total HP: <strong id="hp-total">0</strong> &nbsp;/&nbsp; <span id="hp-project-label">HP Regular</span>: <strong id="hp-project" data-value="0">—</strong>
          <span id="hp-type-badge" style="display:none;margin-left:5px;background:rgba(245,158,11,.15);color:#b45309;border-radius:100px;padding:1px 8px;font-size:11px;font-weight:700;">Small Alley</span>
        </div>
      </div>

      <!-- Generate Button -->
      <button class="btn-generate" id="btn-generate" disabled>
        <i class="bi bi-file-earmark-check-fill"></i>
        Generate No. BAUT
      </button>

    </div>
  </div>

  <!-- ── POPUP CLUSTER SELECTOR ── -->
  <div class="popup-overlay" id="popup-overlay">
    <div class="popup-card">

      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:4px;">
        <div>
          <p class="popup-title" style="margin:0;">Select Work Data</p>
          <p class="popup-sub" style="margin-top:4px;">Fill in one field to automatically filter the others.</p>
        </div>
        <button class="popup-close-btn" onclick="closePopup()" title="Close">&times;</button>
      </div>

      <div class="popup-error" id="popup-error">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
          <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
        </svg>
        <span id="popup-error-text">All fields are required.</span>
      </div>

      <!-- Cluster ID -->
      <div class="popup-field">
        <div class="field-label-row">
          <label>Cluster ID</label>
          <span class="combo-count" id="count-cluster"></span>
        </div>
        <div class="combo-wrap" id="wrap-cluster">
          <div class="popup-input-wrap">
            <input id="inp-cluster" type="text" class="popup-input" placeholder="Type or select cluster..." autocomplete="off"/>
            <svg class="icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25A2.25 2.25 0 0113.5 8.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
            </svg>
          </div>
          <div class="combo-chevron" id="chev-cluster">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
          </div>
          <div class="combo-dropdown" id="drop-cluster"></div>
        </div>
      </div>

      <!-- FDT ID -->
      <div class="popup-field">
        <div class="field-label-row">
          <label>FDT ID</label>
          <span class="combo-count" id="count-fdt"></span>
        </div>
        <div class="combo-wrap" id="wrap-fdt">
          <div class="popup-input-wrap">
            <input id="inp-fdt" type="text" class="popup-input" placeholder="Type or select FDT ID..." autocomplete="off"/>
            <svg class="icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7m0 0a3 3 0 01-3 3m0 3h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008zm-3 6h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008z"/>
            </svg>
          </div>
          <div class="combo-chevron" id="chev-fdt">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
          </div>
          <div class="combo-dropdown" id="drop-fdt"></div>
        </div>
      </div>

      <!-- PID -->
      <div class="popup-field">
        <div class="field-label-row">
          <label>PID</label>
          <span class="combo-count" id="count-pid"></span>
        </div>
        <div class="combo-wrap" id="wrap-pid">
          <div class="popup-input-wrap">
            <input id="inp-pid" type="text" class="popup-input" placeholder="Type or select PID..." autocomplete="off"/>
            <svg class="icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/>
            </svg>
          </div>
          <div class="combo-chevron" id="chev-pid">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
          </div>
          <div class="combo-dropdown" id="drop-pid"></div>
        </div>
      </div>

      <!-- Reset -->
      <button type="button" id="btn-reset-all" class="btn-reset-all">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
        </svg>
        Reset All Fields
      </button>

      <button class="btn-popup-continue" id="btn-continue">
        <span id="btn-continue-inner">Continue</span>
      </button>

    </div>
  </div>

  <!-- ── HEADER ── -->
  <header id="header" class="header d-flex align-items-center sticky-top">
    <div class="container d-flex align-items-center justify-content-between py-2">
      <a href="summary_page.php" class="logo d-flex align-items-center text-decoration-none">
        <img src="../../assets/img/contra_logo.png" alt="Contra" class="header-logo-img">
      </a>
      <div class="d-flex align-items-center gap-3">
        <!-- Nav tabs -->
        <nav class="baut-header-nav d-none d-md-flex">
          <a href="summary_page.php" class="baut-header-nav-btn">
            <i class="bi bi-grid-1x2-fill"></i> Summary
          </a>
          <span class="baut-header-nav-btn active">
            <i class="bi bi-plus-circle-fill" style="color:#1abc9c;"></i> Create BAUT
          </span>
          <a href="revision_baut_page.php" class="baut-header-nav-btn">
            <i class="bi bi-exclamation-diamond-fill" style="color:#dc2626;"></i> Revision BAUT
          </a>
        </nav>
        <div class="text-end d-none d-lg-block">
          <div class="header-user"><?= htmlspecialchars($_SESSION['username']) ?></div>
          <div class="header-meta"><?= htmlspecialchars($_SESSION['vendor'] ?? '') ?> &nbsp;·&nbsp; BAUT Access</div>
        </div>
        <button class="btn-header-create" id="btn-open-popup">
          <i class="bi bi-plus-circle-fill"></i> Change Area
        </button>
        <a href="../logout.php" class="btn-logout">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </div>
  </header>

  <!-- ── MAIN ── -->
  <main class="main">
    <div class="page-wrapper">
      <div class="container">

        <div class="mb-4">
          <p class="page-title-label">BAUT Module</p>
          <h1 class="page-heading">Input BAUT</h1>
          <p class="page-sub">Review project details and submit your BAUT request below.</p>
        </div>

        <div class="error-box mb-4" id="error-box">
          <i class="bi bi-exclamation-circle"></i>
          <p id="error-msg">Failed to load project data.</p>
        </div>

        <div class="baut-card" id="baut-card" style="<?= !$has_data ? 'display:none' : '' ?>">

          <div class="baut-card-header">
            <div class="card-icon"><i class="bi bi-grid-3x3-gap-fill"></i></div>
            <div>
              <h5>Project Information</h5>
              <p>Selected project details for BAUT submission</p>
            </div>
          </div>

          <div class="baut-card-body">

            <div class="detail-grid" id="detail-grid">
              <?php
              $fields = ['Permit ID','Cluster ID','Cluster Name','FDT ID','OLT ID','City','Region','Contractor LM','PID','Created'];
              foreach ($fields as $f): ?>
              <div class="detail-item">
                <div class="detail-label"><?= $f ?></div>
                <div class="detail-value"><span class="skeleton"></span></div>
              </div>
              <?php endforeach; ?>
            </div>

            <hr class="section-divider">

            <p class="req-title">Requirements to Create BAUT</p>
            <div class="req-list" id="req-list">
              <div class="req-item">
                <span class="req-icon"><i class="bi bi-hourglass-split"></i></span>
                <div><div class="req-label">Loading requirements…</div></div>
              </div>
            </div>

            <hr class="section-divider">

            <div class="d-flex align-items-center gap-3 flex-wrap">
              <button class="btn-create" id="btn-create" disabled>
                <i class="bi bi-plus-circle-fill"></i>
                Create BAUT
              </button>
              <span id="btn-create-note" style="font-size:12.5px; color:var(--muted); display:flex; align-items:flex-start; gap:6px; line-height:1.5;">
                Checking requirements…
              </span>
            </div>

          </div>
        </div>

      </div>
    </div>
  </main>

  <!-- ── FOOTER ── -->
  <footer id="footer" class="footer netportal-footer dark-background">
    <div class="container copyright text-center mt-2 py-3">
      <p class="mb-0" style="font-size:13px;">
        © <?= date('Y') ?> <strong>NetPortal</strong> — All Rights Reserved
      </p>
    </div>
  </footer>

  <script src="../../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../../assets/vendor/aos/aos.js"></script>

  <script>
    const API_OPTIONS = '../../API/baut/get_options.php';
    const API_CLUSTER = '../../API/baut/check_cluster.php';
    const API_DATA    = '../../API/baut/get_baut_data.php';

    let currentCluster = <?= json_encode($cluster_id) ?>;
    let currentFdt     = <?= json_encode($fdt_id) ?>;
    let currentPid     = <?= json_encode($pid) ?>;

    // ── COMBOBOX STATE ───────────────────────────
    const FIELDS = {
      cluster: { inp: 'inp-cluster', drop: 'drop-cluster', chev: 'chev-cluster', count: 'count-cluster', type: 'cluster' },
      fdt:     { inp: 'inp-fdt',     drop: 'drop-fdt',     chev: 'chev-fdt',     count: 'count-fdt',     type: 'fdt'     },
      pid:     { inp: 'inp-pid',     drop: 'drop-pid',     chev: 'chev-pid',     count: 'count-pid',     type: 'pid'     },
    };
    const state = {
      cluster: { options: [], activeIndex: -1 },
      fdt:     { options: [], activeIndex: -1 },
      pid:     { options: [], activeIndex: -1 },
    };

    // ── POPUP OPEN/CLOSE ─────────────────────────
    function openPopup() {
      resetAllFields();
      document.getElementById('popup-overlay').classList.add('show');
      document.getElementById('inp-cluster').focus();
      refreshAll().then(() => {
        // Auto-render semua dropdown setelah options loaded
        Object.keys(FIELDS).forEach(key => renderDrop(key, ''));
      });
    }

    function closePopup() {
      document.getElementById('popup-overlay').classList.remove('show');
    }

    document.getElementById('btn-open-popup').addEventListener('click', openPopup);

    // Popup overlay tidak bisa ditutup dengan klik backdrop (harus isi data dulu)

    // ── COMBOBOX LOGIC ───────────────────────────
    Object.keys(FIELDS).forEach(key => {
      const f   = FIELDS[key];
      const inp = document.getElementById(f.inp);
      const drop = document.getElementById(f.drop);

      inp.addEventListener('click', () => { renderDrop(key, inp.value.trim()); openDrop(key); });
      inp.addEventListener('input', async () => {
        state[key].activeIndex = -1;
        if (inp.value.trim() === '') { inp.classList.remove('auto-selected'); await refreshAll(); }
        else { renderDrop(key, inp.value.trim()); openDrop(key); }
      });
      inp.addEventListener('keydown', e => {
        const items = drop.querySelectorAll('.combo-item');
        if (e.key === 'ArrowDown') { e.preventDefault(); state[key].activeIndex = Math.min(state[key].activeIndex + 1, items.length - 1); updateActive(key, items); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); state[key].activeIndex = Math.max(state[key].activeIndex - 1, 0); updateActive(key, items); }
        else if (e.key === 'Enter') { if (state[key].activeIndex >= 0 && items[state[key].activeIndex]) { selectItem(key, items[state[key].activeIndex].dataset.value); } else { doSubmit(); } }
        else if (e.key === 'Escape') { closeDrop(key); }
      });
    });

    document.addEventListener('click', e => {
      Object.keys(FIELDS).forEach(key => {
        const wrap = document.getElementById('wrap-' + key);
        if (wrap && !wrap.contains(e.target)) closeDrop(key);
      });
    });

    async function selectItem(key, value) {
      const inp = document.getElementById(FIELDS[key].inp);
      inp.value = value; inp.classList.remove('auto-selected');
      closeDrop(key);
      document.getElementById('popup-error').classList.remove('show');
      await refreshOthers(key);
    }

    async function refreshAll()              { await Promise.all(Object.keys(FIELDS).map(k => loadOptions(k))); }
    async function refreshOthers(changedKey) { await Promise.all(Object.keys(FIELDS).filter(k => k !== changedKey).map(k => loadOptions(k))); }

    async function loadOptions(key) {
      const f          = FIELDS[key];
      const inp        = document.getElementById(f.inp);
      const cluster_id = document.getElementById('inp-cluster').value.trim();
      const fdt_id     = document.getElementById('inp-fdt').value.trim();
      const pid        = document.getElementById('inp-pid').value.trim();

      if (inp.value.trim() !== '' && !inp.classList.contains('auto-selected')) return;

      const params = new URLSearchParams({ type: f.type });
      if (cluster_id && key !== 'cluster') params.set('cluster_id', cluster_id);
      if (fdt_id     && key !== 'fdt')     params.set('fdt_id', fdt_id);
      if (pid        && key !== 'pid')     params.set('pid', pid);

      try {
        const res  = await fetch(`${API_OPTIONS}?${params}`);
        const data = await res.json();
        if (data.success) {
          state[key].options = data.options;
          updateCount(key, data.count);
          // Auto-render if dropdown is open
          if (document.getElementById(FIELDS[key].drop).classList.contains('open')) {
            renderDrop(key, document.getElementById(FIELDS[key].inp).value.trim());
          }
          if (data.count === 1 && inp.value.trim() === '') {
            inp.value = data.options[0];
            inp.classList.add('auto-selected');
            updateCount(key, 0);
            await refreshOthers(key);
          }
        }
      } catch (e) { state[key].options = []; }
    }

    function renderDrop(key, query) {
      const drop = document.getElementById(FIELDS[key].drop);
      const opts = state[key].options;
      if (opts.length === 0) { drop.innerHTML = '<div class="combo-loading"><span class="combo-spinner"></span> Loading…</div>'; return; }
      const filtered = query ? opts.filter(o => o.toLowerCase().includes(query.toLowerCase())) : opts;
      if (filtered.length === 0) { drop.innerHTML = '<div class="combo-empty">No results found</div>'; return; }
      drop.innerHTML = filtered.map(o => {
        const hl = query ? o.replace(new RegExp(`(${escRx(query)})`, 'gi'), '<mark>$1</mark>') : o;
        return `<div class="combo-item" data-value="${o}">${hl}</div>`;
      }).join('');
      drop.querySelectorAll('.combo-item').forEach(item => {
        item.addEventListener('click', () => selectItem(key, item.dataset.value));
      });
    }

    function updateCount(key, count) {
      const el = document.getElementById(FIELDS[key].count);
      el.innerHTML = count > 0 ? `<span>${count}</span> options` : '';
    }
    function updateActive(key, items) {
      items.forEach((el, i) => el.classList.toggle('active', i === state[key].activeIndex));
      if (items[state[key].activeIndex]) items[state[key].activeIndex].scrollIntoView({ block: 'nearest' });
    }
    function openDrop(key)  { document.getElementById(FIELDS[key].drop).classList.add('open');    document.getElementById(FIELDS[key].chev).classList.add('open'); }
    function closeDrop(key) { document.getElementById(FIELDS[key].drop).classList.remove('open'); document.getElementById(FIELDS[key].chev).classList.remove('open'); state[key].activeIndex = -1; }

    function resetAllFields() {
      Object.keys(FIELDS).forEach(key => {
        const inp = document.getElementById(FIELDS[key].inp);
        inp.value = ''; inp.classList.remove('auto-selected');
        closeDrop(key); updateCount(key, 0); state[key].options = [];
      });
      document.getElementById('popup-error').classList.remove('show');
    }

    document.getElementById('btn-reset-all').addEventListener('click', async () => {
      resetAllFields();
      await refreshAll();
    });

    // ── SUBMIT POPUP ─────────────────────────────
    document.getElementById('btn-continue').addEventListener('click', doSubmit);

    async function doSubmit() {
      const cluster_id = document.getElementById('inp-cluster').value.trim();
      const fdt_id     = document.getElementById('inp-fdt').value.trim();
      const pid        = document.getElementById('inp-pid').value.trim();
      const err        = document.getElementById('popup-error');
      const btn        = document.getElementById('btn-continue');
      const inner      = document.getElementById('btn-continue-inner');

      err.classList.remove('show');
      Object.keys(FIELDS).forEach(k => closeDrop(k));

      if (!cluster_id || !fdt_id || !pid) {
        document.getElementById('popup-error-text').textContent = 'Cluster ID, FDT ID, and PID are all required.';
        err.classList.add('show');
        return;
      }

      btn.disabled = true;
      inner.innerHTML = '<span class="btn-spinner"></span>Processing…';

      try {
        const res  = await fetch(API_CLUSTER, {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ cluster_id, fdt_id, pid }),
        });
        const data = await res.json();

        if (!data.success) {
          document.getElementById('popup-error-text').textContent = data.message || 'Data not found.';
          err.classList.add('show');
          return;
        }

        // Update current values
        currentCluster = cluster_id;
        currentFdt     = fdt_id;
        currentPid     = pid;

        closePopup();

        // Show card & load data
        document.getElementById('baut-card').style.display = '';
        document.getElementById('error-box').classList.remove('show');
        loadData(cluster_id, fdt_id, pid);

      } catch (e) {
        document.getElementById('popup-error-text').textContent = 'Unable to connect to server.';
        err.classList.add('show');
      } finally {
        btn.disabled = false;
        inner.textContent = 'Continue';
      }
    }

    // ── LOAD PROJECT DATA ────────────────────────
    const FIELD_LABELS = {
      permit_id:     'Permit ID',
      cluster_id:    'Cluster ID',
      cluster_name:  'Cluster Name',
      fdt_id:        'FDT ID',
      olt_id:        'OLT ID',
      city:          'City',
      region:        'Region',
      contractor_lm: 'Contractor LM',
      pid:           'PID',
      created:       'Created',
    };
    const HIGHLIGHT_FIELDS = ['cluster_id', 'fdt_id', 'pid'];

    window.addEventListener('DOMContentLoaded', () => {
      if (currentCluster && currentFdt && currentPid) {
        loadData(currentCluster, currentFdt, currentPid);
      } else {
        // Halaman ini diakses via ?create=1 — langsung buka popup cluster selector
        openPopup();
      }
    });

    async function loadData(cluster_id, fdt_id, pid) {
      // Reset to skeleton
      const fields = ['Permit ID','Cluster ID','Cluster Name','FDT ID','OLT ID','City','Region','Contractor LM','PID','Created'];
      document.getElementById('detail-grid').innerHTML = fields.map(f =>
        `<div class="detail-item"><div class="detail-label">${f}</div><div class="detail-value"><span class="skeleton"></span></div></div>`
      ).join('');
      document.getElementById('req-list').innerHTML = `<div class="req-item"><span class="req-icon"><i class="bi bi-hourglass-split"></i></span><div><div class="req-label">Loading requirements…</div></div></div>`;
      document.getElementById('btn-create').disabled = true;
      document.getElementById('btn-create-note').textContent = 'Checking requirements…';
      document.getElementById('btn-create-note').style.color = 'var(--muted)';

      try {
        const params = new URLSearchParams({ cluster_id, fdt_id, pid });
        const res  = await fetch(`${API_DATA}?${params}`);
        const json = await res.json();

        if (!json.success) { showError(json.message || 'Project not found.'); return; }

        renderDetail(json.data);
        renderRequirements(json.requirements, json.can_create);

      } catch (e) {
        showError('Failed to connect to server. Please refresh the page.');
      }
    }

    function renderDetail(data) {
      const grid = document.getElementById('detail-grid');
      grid.innerHTML = Object.entries(FIELD_LABELS).map(([key, label]) => {
        const val       = data[key] || '—';
        const highlight = HIGHLIGHT_FIELDS.includes(key) ? 'highlight' : '';
        return `<div class="detail-item ${highlight}"><div class="detail-label">${label}</div><div class="detail-value">${escHtml(val)}</div></div>`;
      }).join('');

      // Store hp_project (small alley atau regular tergantung flagging_area_type)
      const hpProj = document.getElementById('hp-project');
      hpProj.textContent   = data.hp_project || '—';
      hpProj.dataset.value = parseInt(data.hp_project) || 0;

      // Update label counter agar sesuai tipe HP yang dipakai
      const hpLabelEl = document.getElementById('hp-project-label');
      if (hpLabelEl) hpLabelEl.textContent = data.hp_label || 'HP Regular';

      // Tampilkan badge tipe area jika Small Alley
      const badgeEl = document.getElementById('hp-type-badge');
      if (badgeEl) {
        if (data.is_small_alley) {
          badgeEl.textContent = 'Small Alley';
          badgeEl.style.display = 'inline-block';
        } else {
          badgeEl.style.display = 'none';
        }
      }
    }

    function renderRequirements(reqs, canCreate) {
      const list = document.getElementById('req-list');
      list.innerHTML = reqs.map(r => `
        <div class="req-item ${r.passed ? 'passed' : 'failed'}">
          <span class="req-icon"><i class="bi ${r.passed ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill'}"></i></span>
          <div>
            <div class="req-label">${escHtml(r.display_value)}</div>
            ${!r.passed ? `<div class="req-error-msg">${escHtml(r.error_msg)}</div>` : ''}
          </div>
        </div>`).join('');

      const btn  = document.getElementById('btn-create');
      const note = document.getElementById('btn-create-note');

      if (canCreate) {
        btn.disabled = false;
        note.textContent = 'All requirements met. You may proceed.';
        note.style.color = 'var(--accent-dark)';
      } else {
        btn.disabled = true;
        note.innerHTML = `<i class="bi bi-x-circle-fill" style="margin-right:6px;"></i><span><strong>Unable to Create BAUT</strong><br>Complete all requirements to enable this button.</span>`;
        note.style.color = 'var(--danger)';
      }
    }

    document.getElementById('btn-create').addEventListener('click', () => {
      openStep1();
    });

    // ══════════════════════════════════════════
    //  STEP 1 — Konfigurasi Line & FAT
    // ══════════════════════════════════════════
    let step1Config = []; // [{line:'A', fatCount:3}, ...]

    function openStep1() {
      document.getElementById('step1-line-count').value = '';
      document.getElementById('step1-rows').innerHTML   = '';
      document.getElementById('step1-fat-table').style.display = 'none';
      document.getElementById('step1-error').classList.remove('show');
      document.getElementById('popup-step1-overlay').classList.add('show');
      document.getElementById('step1-line-count').focus();
    }

    function renderStep1FatRows() {
      const n   = parseInt(document.getElementById('step1-line-count').value) || 0;
      const tbl = document.getElementById('step1-fat-table');
      const tbody = document.getElementById('step1-rows');

      if (n < 1 || n > 26) { tbl.style.display = 'none'; return; }
      tbl.style.display = 'block';

      tbody.innerHTML = '';
      for (let i = 1; i <= n; i++) {
        const lbl    = String.fromCharCode(64 + i);
        const isLast = i === n;
        const tr     = document.createElement('tr');
        tr.innerHTML = `
          <td style="padding:8px 14px;font-size:13px;font-weight:600;color:var(--primary);
            ${!isLast ? 'border-bottom:1px solid var(--border);' : ''}vertical-align:middle;">
            Line ${lbl}
          </td>
          <td style="border-left:1px solid var(--border);padding:5px 10px;
            ${!isLast ? 'border-bottom:1px solid var(--border);' : ''}">
            <input type="number" class="form-input step1-fat-input" data-line="${lbl}"
              placeholder="FAT count" min="1" style="padding:6px 10px;font-size:13px;"
              oninput="document.getElementById('step1-error').classList.remove('show')"/>
          </td>`;
        tbody.appendChild(tr);
      }
    }

    document.getElementById('btn-step1-next').addEventListener('click', () => {
      const lineCount = parseInt(document.getElementById('step1-line-count').value) || 0;
      const fatInputs = document.querySelectorAll('.step1-fat-input');
      const err       = document.getElementById('step1-error');
      const errTxt    = document.getElementById('step1-error-text');

      err.classList.remove('show');

      if (lineCount < 1) {
        errTxt.textContent = 'Enter number of lines (minimum 1).';
        err.classList.add('show'); return;
      }

      step1Config = [];
      let valid = true;
      fatInputs.forEach(inp => {
        const cnt = parseInt(inp.value) || 0;
        if (cnt < 1) valid = false;
        step1Config.push({ line: inp.dataset.line, fatCount: cnt });
      });

      if (!valid) {
        errTxt.textContent = 'All lines must have at least 1 FAT.';
        err.classList.add('show'); return;
      }

      document.getElementById('popup-step1-overlay').classList.remove('show');
      openStep2();
    });

    // Backdrop click disabled — popup hanya bisa ditutup via tombol Close

    function backToStep1() {
      document.getElementById('popup-form-overlay').classList.remove('show');
      document.getElementById('popup-step1-overlay').classList.add('show');
    }

    // ══════════════════════════════════════════
    //  STEP 2 — Input Detail BAUT
    // ══════════════════════════════════════════
    let fatCounters = {};

    function openStep2() {
      document.getElementById('form-fdt').value     = currentFdt || '';
      document.getElementById('form-hp').value      = '0';
      document.getElementById('form-creator').value = '';

      fatCounters = {};
      const container = document.getElementById('lines-container');
      container.innerHTML = '';

      // Build lines from step1Config
      step1Config.forEach((cfg, idx) => {
        const lineNum = idx + 1;
        const lineId  = lineNum;
        const div     = document.createElement('div');
        div.className = 'line-block';
        div.id        = `line-${lineId}`;
        div.innerHTML = `
          <div class="line-block-header">
            <div class="line-title">
              <i class="bi bi-diagram-3-fill"></i> Line ${cfg.line}
            </div>
          </div>
          <div id="fat-container-${lineId}"></div>
          <button type="button" class="btn-add-fat" onclick="addFat(${lineId})">
            <i class="bi bi-plus"></i> Add FAT
          </button>`;
        container.appendChild(div);

        // Pre-fill FATs from step1
        for (let f = 0; f < cfg.fatCount; f++) addFat(lineId);
      });

      updateValidation();
      document.getElementById('popup-form-overlay').classList.add('show');
    }

    // Backdrop click disabled — popup hanya bisa ditutup via tombol Close

    function lineLabel(n) { return 'Line ' + String.fromCharCode(64 + n); }

    function addFat(lineId) {
      if (!fatCounters[lineId]) fatCounters[lineId] = 0;
      fatCounters[lineId]++;
      const fatId  = `fat-${lineId}-${fatCounters[lineId]}`;
      const prefix = (currentFdt || '').replace(/EXT\w*$/i, '');

      const row = document.createElement('div');
      row.className = 'fat-row';
      row.id        = fatId;
      row.innerHTML = `
        <div>
          <div class="fat-row-label">FAT</div>
          <div style="display:flex;align-items:center;border:1.5px solid var(--border);border-radius:8px;overflow:hidden;background:#fafbfc;transition:border-color .2s,box-shadow .2s;" class="fat-input-wrap" id="wrap-${fatId}">
            <span style="padding:9px 10px 9px 12px;font-size:14px;color:var(--muted);background:#f0f4f8;border-right:1.5px solid var(--border);white-space:nowrap;flex-shrink:0;font-weight:600;">${escHtml(prefix)}</span>
            <input type="text" class="fat-suffix-input" data-prefix="${escHtml(prefix)}"
              placeholder="suffix..." autocomplete="off"
              style="border:none;outline:none;background:transparent;padding:9px 10px;font-size:14px;color:var(--text);width:100%;font-family:inherit;"
              oninput="updateValidation()"
              onfocus="document.getElementById('wrap-${fatId}').style.borderColor='var(--accent)';document.getElementById('wrap-${fatId}').style.boxShadow='0 0 0 3px rgba(26,188,156,.12)'"
              onblur="document.getElementById('wrap-${fatId}').style.borderColor='var(--border)';document.getElementById('wrap-${fatId}').style.boxShadow='none'"/>
          </div>
        </div>
        <div>
          <div class="fat-row-label">HP</div>
          <input type="number" class="form-input hp-input" placeholder="0" min="0" max="128"
            oninput="updateValidation()"/>
        </div>
        <button type="button" class="btn-remove" onclick="removeFat('${fatId}')">
          <i class="bi bi-x"></i>
        </button>`;
      document.getElementById(`fat-container-${lineId}`).appendChild(row);
      updateValidation();
    }

    function removeFat(fatId) {
      document.getElementById(fatId)?.remove();
      updateValidation();
    }

    function updateValidation() {
      // ── HP auto sum + max 128 per FAT
      let totalHp = 0;
      let hpOverLimit = false;
      document.querySelectorAll('.hp-input').forEach(inp => {
        const val = parseInt(inp.value || 0);
        if (val > 128) {
          hpOverLimit = true;
          inp.style.borderColor = '#f5c5c5';
          inp.style.background  = '#fff5f5';
          inp.style.color       = '#d94f4f';
        } else {
          inp.style.borderColor = '';
          inp.style.background  = '';
          inp.style.color       = '';
        }
        totalHp += val;
      });
      document.getElementById('form-hp').value = totalHp;
      document.getElementById('hp-total').textContent = totalHp;

      // ── Count FAT filled vs expected
      const actualFat = document.querySelectorAll('.fat-suffix-input').length;
      let filledFat = 0;
      document.querySelectorAll('.fat-suffix-input').forEach(inp => {
        if (inp.value.trim() !== '') filledFat++;
      });

      document.getElementById('fat-filled-count').textContent = filledFat;
      document.getElementById('fat-total-count').textContent  = actualFat;

      const hpProj  = parseInt(document.getElementById('hp-project').dataset.value || 0);
      const creator = document.getElementById('form-creator')?.value?.trim() || '';

      // ── Validation 1: FAT count
      const fatOk  = filledFat === actualFat && actualFat > 0;
      const fatVal = document.getElementById('fat-count-validation');
      const fatTxt = document.getElementById('fat-count-validation-text');
      fatVal.classList.add('show');
      if (fatOk) {
        fatVal.className = 'hp-validation show ok';
        fatTxt.textContent = `Semua ${actualFat} FAT sudah diisi.`;
      } else {
        fatVal.className = 'hp-validation show err';
        fatTxt.textContent = `FAT belum lengkap: ${filledFat} dari ${actualFat} terisi.`;
      }

      // ── Validation 2: Duplikat FAT
      const fatNames  = {};
      const dupInputs = new Set();
      document.querySelectorAll('.fat-suffix-input').forEach(inp => {
        const prefix   = inp.dataset.prefix || '';
        const suffix   = inp.value.trim();
        if (!suffix) return;
        const fullName = (prefix.replace(/EXT\w*$/i, '') + suffix).toUpperCase();
        if (fatNames[fullName]) {
          dupInputs.add(fatNames[fullName]); // input pertama
          dupInputs.add(inp);               // input kedua
        } else {
          fatNames[fullName] = inp;
        }
      });

      // Highlight border duplikat
      document.querySelectorAll('.fat-suffix-input').forEach(inp => {
        const wrap = inp.closest('.fat-input-wrap');
        if (dupInputs.has(inp)) {
          inp.style.color = '#d94f4f';
          if (wrap) { wrap.style.borderColor = '#f5c5c5'; wrap.style.background = '#fff5f5'; }
        } else {
          inp.style.color = '';
          if (wrap) { wrap.style.borderColor = ''; wrap.style.background = ''; }
        }
      });

      const dupOk  = dupInputs.size === 0;
      const dupVal = document.getElementById('fat-dup-validation');
      const dupTxt = document.getElementById('fat-dup-validation-text');
      if (!dupOk) {
        dupVal.className = 'hp-validation show err';
        dupTxt.textContent = `Terdapat ${dupInputs.size / 2} FAT duplikat — periksa kembali suffix yang sama.`;
      } else {
        dupVal.classList.remove('show');
      }

      // ── Validation 3: HP
      const hpOk  = hpProj > 0 && totalHp === hpProj;
      const hpVal = document.getElementById('hp-validation');
      const hpTxt = document.getElementById('hp-validation-text');
      hpVal.classList.add('show');
      if (hpProj === 0) {
        hpVal.className = 'hp-validation show err';
        hpTxt.textContent = 'Data HP project tidak ditemukan.';
      } else if (hpOk) {
        hpVal.className = 'hp-validation show ok';
        hpTxt.textContent = `Total HP sesuai dengan HP project (${hpProj}).`;
      } else {
        hpVal.className = 'hp-validation show err';
        hpTxt.textContent = `Total HP (${totalHp}) belum sesuai HP project (${hpProj}).`;
      }

      // ── Validation 4: Creator
      const creatorOk = creator.length > 0;

      // ── Validation 5: HP per FAT max 128
      const hpLimitVal = document.getElementById('hp-validation');
      const hpLimitTxt = document.getElementById('hp-validation-text');
      if (hpOverLimit) {
        hpLimitVal.className = 'hp-validation show err';
        hpLimitTxt.textContent = 'HP per FAT tidak boleh melebihi 128 dalam 1 line/FAT.';
      }

      document.getElementById('btn-generate').disabled = !(fatOk && dupOk && hpOk && creatorOk && !hpOverLimit);
    }

    document.getElementById('btn-generate').addEventListener('click', async () => {
      const creator = document.getElementById('form-creator')?.value?.trim() || '';

      // Strip EXT... dari prefix FAT
      // Contoh prefix: "FKBD08D05EXT" → strip jadi "FKBD08D05"
      const stripExt = (prefix) => prefix.replace(/EXT\w*$/i, '');

      // Collect lines data
      const lines = [];
      document.querySelectorAll('.line-block').forEach((lineEl, li) => {
        const label = lineLabel(li + 1);
        const fats  = [];
        lineEl.querySelectorAll('.fat-row').forEach(row => {
          const suffix  = row.querySelector('.fat-suffix-input')?.value?.trim();
          const prefix  = row.querySelector('.fat-suffix-input')?.dataset?.prefix || '';
          const hp      = parseInt(row.querySelector('.hp-input')?.value || 0);
          if (suffix) fats.push({ fat: stripExt(prefix) + suffix, hp });
        });
        lines.push({ label, fats });
      });

      const btn = document.getElementById('btn-generate');
      btn.disabled = true;
      btn.innerHTML = '<span class="btn-spinner"></span> Generating…';

      document.getElementById('popup-form-overlay').classList.remove('show');
      showDocLoading('');

      try {
        const res  = await fetch('../../API/baut/generate_doc.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            cluster_id: currentCluster,
            fdt_id:     currentFdt,
            pid:        currentPid,
            lines:      lines,
            creator:    creator,
          }),
        });
        const data = await res.json();

        document.getElementById('doc-gen-status').style.display = 'none';

        if (!data.success) {
          // Tutup overlay loading
          document.getElementById('baut-success-overlay')?.remove();

          if (data.duplicate_baut) {
            // Tampilkan popup notifikasi duplikat
            showDuplicateBautAlert(data.message, data.existing_no_baut, data.existing_by, data.existing_date);
          } else {
            document.getElementById('doc-gen-error').style.display = 'block';
            document.getElementById('doc-gen-error').textContent   = data.message || 'Gagal membuat dokumen.';
            document.getElementById('doc-gen-actions').style.display = 'flex';
            document.getElementById('btn-download-docx').style.display = 'none';
          }
          return;
        }

        document.getElementById('doc-no-baut').textContent = data.no_baut_full;

        // Buat blob URL dari base64 untuk download
        const byteChars  = atob(data.docx_base64);
        const byteArrays = [];
        for (let i = 0; i < byteChars.length; i += 512) {
          const slice = byteChars.slice(i, i + 512);
          const bytes = new Uint8Array(slice.length);
          for (let j = 0; j < slice.length; j++) bytes[j] = slice.charCodeAt(j);
          byteArrays.push(bytes);
        }
        const blob    = new Blob(byteArrays, { type: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' });
        const blobUrl = URL.createObjectURL(blob);

        const dlBtn    = document.getElementById('btn-download-docx');
        dlBtn.href     = blobUrl;
        dlBtn.download = data.filename;
        document.getElementById('doc-gen-actions').style.display = 'flex';

        // ── AUTO-DOWNLOAD ──
        const autoA = document.createElement('a');
        autoA.href     = blobUrl;
        autoA.download = data.filename;
        document.body.appendChild(autoA);
        autoA.click();
        document.body.removeChild(autoA);

        // ── RESET KE POPUP AWAL setelah 1.5 detik ──
        setTimeout(() => {
          document.getElementById('baut-success-overlay')?.remove();
          resetPageToInitial();
        }, 1500);

      } catch (e) {
        document.getElementById('doc-gen-status').style.display = 'none';
        document.getElementById('doc-gen-error').style.display = 'block';
        document.getElementById('doc-gen-error').textContent   = 'Gagal terhubung ke server.';
        document.getElementById('doc-gen-actions').style.display = 'flex';
        document.getElementById('btn-download-docx').style.display = 'none';
      } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-file-earmark-check-fill"></i> Generate No. BAUT';
        updateValidation();
      }
    });

    // ── POPUP NOTIFIKASI BAUT DUPLIKAT ──────────────────────────────────────
    function showDuplicateBautAlert(message, existingNoBaut, existingBy, existingDate) {
      // Hapus overlay loading jika masih ada
      document.getElementById('baut-success-overlay')?.remove();

      const overlay = document.createElement('div');
      overlay.id = 'baut-duplicate-overlay';
      overlay.style.cssText = 'position:fixed;inset:0;z-index:11000;background:rgba(0,0,0,.72);display:flex;align-items:center;justify-content:center;padding:20px;';
      overlay.innerHTML = `
        <div style="background:#fff;border-radius:16px;padding:36px 32px;max-width:420px;width:100%;box-shadow:0 24px 64px rgba(0,0,0,.3);text-align:center;">

          <div style="width:56px;height:56px;background:#fdf2f2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
            <i class="bi bi-exclamation-triangle-fill" style="font-size:26px;color:#d94f4f;"></i>
          </div>

          <p style="font-size:16px;font-weight:800;color:var(--primary);letter-spacing:-.3px;margin-bottom:6px;">No BAUT Sudah Dibuat</p>
          <p style="font-size:13px;color:var(--muted);margin-bottom:20px;line-height:1.6;">
            Cluster ini sudah memiliki BAUT yang terdaftar.<br>
            Tidak dapat membuat BAUT baru untuk cluster yang sama.
          </p>

          <div style="background:#f8f9fa;border:1.5px solid var(--border);border-radius:10px;padding:14px 16px;text-align:left;margin-bottom:24px;">
            <div style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px;">Info BAUT Terdaftar</div>
            <div style="display:flex;flex-direction:column;gap:8px;">
              <div style="display:flex;justify-content:space-between;font-size:13px;">
                <span style="color:var(--muted);font-weight:600;">No. BAUT</span>
                <span style="color:var(--primary);font-weight:700;max-width:220px;text-align:right;word-break:break-all;">${escHtml(existingNoBaut || '-')}</span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:13px;">
                <span style="color:var(--muted);font-weight:600;">Dibuat oleh</span>
                <span style="color:var(--text);font-weight:600;">${escHtml(existingBy || '-')}</span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:13px;">
                <span style="color:var(--muted);font-weight:600;">Tanggal</span>
                <span style="color:var(--text);font-weight:600;">${escHtml(existingDate || '-')}</span>
              </div>
            </div>
          </div>

          <button id="btn-dup-ok" style="width:100%;padding:12px;background:var(--accent);border:none;border-radius:9px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;transition:background .2s;"
            onmouseover="this.style.background='var(--accent-dark)'" onmouseout="this.style.background='var(--accent)'">
            Pilih Cluster Lain
          </button>

        </div>`;
      document.body.appendChild(overlay);

      // Klik tombol → hapus overlay ini lalu buka kembali popup cluster/fdt/pid
      document.getElementById('btn-dup-ok').addEventListener('click', () => {
        overlay.remove();
        // Reset semua state form
        document.getElementById('popup-step1-overlay')?.classList.remove('show');
        document.getElementById('popup-form-overlay')?.classList.remove('show');
        resetPageToInitial();
      });

      // Overlay TIDAK bisa ditutup dengan klik backdrop — user harus klik tombol
    }

    function showDocLoading(noBautFull) {
      document.getElementById('baut-success-overlay')?.remove();

      const overlay = document.createElement('div');
      overlay.id = 'baut-success-overlay';
      overlay.style.cssText = 'position:fixed;inset:0;z-index:11000;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;padding:20px;';
      overlay.innerHTML = `
        <div style="background:#fff;border-radius:16px;padding:36px 32px;max-width:460px;width:100%;box-shadow:0 24px 64px rgba(0,0,0,.3);text-align:center;">

          <div style="width:56px;height:56px;background:#edfaf6;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
            <i class="bi bi-file-earmark-word-fill" style="font-size:26px;color:#2b579a;"></i>
          </div>

          <p style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.8px;margin-bottom:4px;">Dokumen BAUT</p>
          <p id="doc-no-baut" style="font-size:15px;font-weight:800;color:var(--primary);letter-spacing:-.3px;margin-bottom:20px;">${escHtml(noBautFull)}</p>

          <div id="doc-gen-status" style="margin-bottom:20px;font-size:13px;color:var(--muted);display:flex;align-items:center;justify-content:center;gap:8px;">
            <span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(0,0,0,.15);border-top-color:var(--accent);border-radius:50%;animation:cspin .65s linear infinite;flex-shrink:0;"></span>
            Membuat dokumen…
          </div>

          <div id="doc-gen-error" style="display:none;background:#fdf2f2;border:1px solid #f5c5c5;border-radius:8px;padding:10px 14px;font-size:13px;color:#d94f4f;margin-bottom:16px;text-align:left;"></div>

          <div id="doc-gen-actions" style="display:none;flex-direction:column;gap:10px;">
            <div style="display:flex;align-items:center;justify-content:center;gap:8px;padding:10px 14px;background:#edfaf6;border-radius:9px;font-size:13px;color:#138f74;font-weight:600;">
              <i class="bi bi-download"></i> File sedang didownload otomatis…
            </div>
            <a id="btn-download-docx" href="#" download
              style="display:flex;align-items:center;justify-content:center;gap:8px;padding:10px;background:#f0f4f8;border-radius:9px;color:var(--muted);font-weight:600;font-size:13px;text-decoration:none;transition:opacity .15s;"
              onmouseover="this.style.opacity='.85'" onmouseout="this.style.opacity='1'">
              <i class="bi bi-arrow-repeat"></i> Download Ulang
            </a>
          </div>

        </div>`;
      document.body.appendChild(overlay);
      // Backdrop click disabled — popup hanya bisa ditutup via tombol Close
    }

    function resetPageToInitial() {
      // Reset current data
      currentCluster = '';
      currentFdt     = '';
      currentPid     = '';

      // Sembunyikan baut-card, tampilkan kosong
      document.getElementById('baut-card').style.display = 'none';
      document.getElementById('error-box').classList.remove('show');

      // Reset form popup step1 & step2
      document.getElementById('popup-step1-overlay')?.classList.remove('show');
      document.getElementById('popup-form-overlay')?.classList.remove('show');

      // Tampilkan popup cluster/fdt/pid lagi
      openPopup();
    }

    function showError(msg) {
      document.getElementById('baut-card').style.display = 'none';
      document.getElementById('error-msg').textContent = msg;
      document.getElementById('error-box').classList.add('show');
    }

    function escHtml(str) {
      return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function escRx(s) { return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'); }
  </script>

</body>
</html>