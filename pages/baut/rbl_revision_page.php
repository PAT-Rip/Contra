<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'], 'BAUT (RBL)')) {
    header('Location: ../../login.php');
    exit;
}

$username = $_SESSION['username'];
$vendor   = $_SESSION['vendor'] ?? '';

$cluster_id = isset($_GET['cluster_id']) ? htmlspecialchars($_GET['cluster_id']) : '';
$fdt_id     = isset($_GET['fdt_id'])     ? htmlspecialchars($_GET['fdt_id'])     : '';
$pid        = isset($_GET['pid'])        ? htmlspecialchars($_GET['pid'])        : '';

$has_data = $cluster_id && $fdt_id && $pid;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>BAUT (RBL) — Revision</title>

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
    .popup-overlay.show { opacity: 1; pointer-events: all; }

    .popup-card {
      background: #fff; border-radius: 16px; padding: 36px 32px;
      width: 100%; max-width: 400px;
      box-shadow: 0 24px 64px rgba(0,0,0,.3);
      transform: translateY(20px); transition: transform .25s ease;
    }
    .popup-overlay.show .popup-card { transform: translateY(0); }

    .popup-title { font-size: 18px; font-weight: 700; color: var(--text); margin-bottom: 4px; letter-spacing: -.3px; }
    .popup-sub   { font-size: 13px; color: var(--muted); margin-bottom: 24px; line-height: 1.5; }

    /* revision badge on popup */
    .revision-badge-popup {
      display: inline-flex; align-items: center; gap: 6px;
      background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px;
      padding: 5px 12px; font-size: 12px; font-weight: 700; color: #dc2626;
      margin-bottom: 18px;
    }

    /* ── COMBOBOX ── */
    .combo-wrap { position: relative; }
    .combo-chevron {
      position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
      pointer-events: none; color: var(--muted); transition: transform .2s;
    }
    .combo-chevron.open { transform: translateY(-50%) rotate(180deg); }
    .combo-chevron svg  { width: 15px; height: 15px; }

    .combo-dropdown {
      display: none; position: absolute; top: calc(100% + 6px); left: 0; right: 0; z-index: 200;
      background: #fff; border: 1.5px solid var(--border); border-radius: 9px;
      max-height: 180px; overflow-y: auto; box-shadow: 0 8px 24px rgba(47,79,111,.12);
    }
    .combo-dropdown.open { display: block; }
    .combo-item {
      padding: 10px 14px; font-size: 13.5px; cursor: pointer; color: var(--text);
      transition: background .15s; border-bottom: 1px solid #f0f4f8;
    }
    .combo-item:last-child { border-bottom: none; }
    .combo-item:hover, .combo-item.active { background: #fef2f2; color: #dc2626; }
    .combo-item mark { background: none; color: #dc2626; font-weight: 700; }
    .combo-empty, .combo-loading {
      padding: 12px 14px; font-size: 13px; color: var(--muted);
      text-align: center; display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .combo-spinner {
      width: 13px; height: 13px; border: 2px solid #dce3ea;
      border-top-color: #dc2626; border-radius: 50%;
      animation: cspin .65s linear infinite; flex-shrink: 0;
    }
    @keyframes cspin { to { transform: rotate(360deg); } }

    .field-label-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 7px; }
    .field-label-row label { margin-bottom: 0; font-size: 12.5px; font-weight: 600; color: var(--text); }
    .combo-count { font-size: 11px; color: var(--muted); font-weight: 500; }
    .combo-count span { background: rgba(220,38,38,.1); color: #dc2626; border-radius: 100px; padding: 1px 7px; font-weight: 700; }

    .popup-field { margin-bottom: 14px; }
    .popup-input-wrap { position: relative; display: flex; align-items: center; }
    .popup-input-wrap svg.icon { position: absolute; left: 12px; width: 15px; height: 15px; color: var(--muted); pointer-events: none; }
    .popup-input {
      width: 100%; padding: 11px 12px 11px 38px;
      border: 1.5px solid var(--border); border-radius: 9px;
      font-family: inherit; font-size: 14px; color: var(--text);
      background: #fafbfc; outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .popup-input:focus { border-color: #dc2626; background: #fff; box-shadow: 0 0 0 3px rgba(220,38,38,.1); }
    .popup-input::placeholder { color: #b5c4d1; }
    .popup-input.auto-selected { background: #fef2f2 !important; border-color: #dc2626 !important; color: #dc2626 !important; font-weight: 600; }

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
    .popup-error svg  { width: 14px; height: 14px; flex-shrink: 0; }

    .btn-popup-continue {
      width: 100%; padding: 12px;
      background: #dc2626; border: none; border-radius: 9px;
      color: #fff; font-family: inherit; font-size: 14px; font-weight: 700;
      cursor: pointer; transition: background .2s, transform .12s;
    }
    .btn-popup-continue:hover { background: #b91c1c; transform: translateY(-1px); }
    .btn-popup-continue:disabled { opacity: .6; cursor: not-allowed; transform: none; }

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

    /* ── HEADER NAV ── */
    .baut-header-nav { display: flex; gap: 2px; background: rgba(0,0,0,.06); border-radius: 9px; padding: 3px; }
    .baut-header-nav-btn {
      padding: 6px 16px; border-radius: 7px;
      font-size: 13px; font-weight: 600; color: var(--muted);
      text-decoration: none; display: flex; align-items: center; gap: 6px;
      transition: all .2s; white-space: nowrap; border: none; background: none; font-family: inherit; cursor: pointer;
    }
    .baut-header-nav-btn:hover { background: rgba(255,255,255,.6); color: var(--text); }
    .baut-header-nav-btn.active { background: #fff; color: var(--primary); box-shadow: 0 1px 4px rgba(0,0,0,.1); }
    .baut-header-nav-btn.active-revision { background: #fef2f2; color: #dc2626; box-shadow: 0 1px 4px rgba(0,0,0,.1); }

    /* ── HEADER BUTTON ── */
    .btn-header-create {
      display: flex; align-items: center; gap: 6px;
      padding: 8px 16px; border-radius: 8px;
      background: #dc2626; color: #fff;
      font-size: 13px; font-weight: 600;
      border: none; cursor: pointer; text-decoration: none;
      transition: background .2s, transform .12s; font-family: inherit;
    }
    .btn-header-create:hover { background: #b91c1c; transform: translateY(-1px); color: #fff; }

    /* ── BAUT FORM POPUP ── */
    .popup-form-overlay {
      position: fixed; inset: 0; z-index: 10000;
      background: rgba(0,0,0,.78);
      display: flex; align-items: center; justify-content: center;
      padding: 20px; opacity: 0; pointer-events: none; transition: opacity .25s ease;
    }
    .popup-form-overlay.show { opacity: 1; pointer-events: all; }
    .popup-form-card {
      background: #fff; border-radius: 16px; padding: 32px 32px 28px;
      width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto;
      box-shadow: 0 24px 64px rgba(0,0,0,.35);
      transform: translateY(20px); transition: transform .25s ease;
    }
    .popup-form-overlay.show .popup-form-card { transform: translateY(0); }

    .form-popup-title { font-size: 18px; font-weight: 700; color: var(--text); margin-bottom: 4px; letter-spacing: -.3px; }
    .form-popup-sub   { font-size: 13px; color: var(--muted); margin-bottom: 24px; line-height: 1.5; }

    .form-field   { margin-bottom: 12px; }
    .form-label   { display: block; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 5px; text-transform: uppercase; letter-spacing: .4px; }
    .form-input {
      width: 100%; padding: 9px 12px;
      border: 1.5px solid var(--border); border-radius: 8px;
      font-family: inherit; font-size: 14px; color: var(--text);
      background: #fafbfc; outline: none; transition: border-color .2s, box-shadow .2s;
    }
    .form-input:focus { border-color: #dc2626; background: #fff; box-shadow: 0 0 0 3px rgba(220,38,38,.1); }
    .form-input[readonly] { background: #f0f4f8; color: var(--muted); cursor: default; }

    /* Line block */
    .line-block { border: 1.5px solid var(--border); border-radius: 12px; padding: 16px 16px 12px; margin-bottom: 14px; background: #fafbfc; }
    .line-block-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
    .line-title { font-size: 13px; font-weight: 700; color: var(--primary); display: flex; align-items: center; gap: 6px; }
    .line-title i { color: #dc2626; }

    /* FAT row */
    .fat-row { display: grid; grid-template-columns: 1fr 1fr auto; gap: 10px; align-items: end; margin-bottom: 8px; }
    .fat-row-label { font-size: 11px; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; margin-bottom: 4px; }

    .btn-add-fat { width: 100%; padding: 7px; margin-top: 4px; border: 1.5px dashed #c8d8e8; border-radius: 8px; background: none; cursor: pointer; font-family: inherit; font-size: 12px; font-weight: 600; color: var(--muted); display: flex; align-items: center; justify-content: center; gap: 6px; transition: all .15s; }
    .btn-add-fat:hover { border-color: #dc2626; color: #dc2626; background: #fef2f2; }

    .btn-add-line { padding: 8px 16px; border-radius: 8px; border: 1.5px solid #dc2626; background: none; color: #dc2626; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: all .15s; margin-bottom: 16px; }
    .btn-add-line:hover { background: #fef2f2; }

    .btn-remove { width: 28px; height: 28px; border-radius: 6px; border: 1.5px solid #f5c5c5; background: #fff5f5; color: #d94f4f; cursor: pointer; font-size: 14px; display: flex; align-items: center; justify-content: center; transition: all .15s; flex-shrink: 0; }
    .btn-remove:hover { background: #d94f4f; color: #fff; }

    /* Validation */
    .hp-validation { display: none; padding: 10px 14px; border-radius: 8px; font-size: 13px; font-weight: 500; margin-bottom: 16px; align-items: center; gap: 8px; }
    .hp-validation.show { display: flex; }
    .hp-validation.ok  { background: #edfaf6; border: 1px solid #a8e8d8; color: #138f74; }
    .hp-validation.err { background: #fdf2f2; border: 1px solid #f5c5c5; color: #d94f4f; }

    .btn-generate {
      width: 100%; padding: 13px;
      background: #dc2626; border: none; border-radius: 10px;
      color: #fff; font-family: inherit; font-size: 14px; font-weight: 700;
      cursor: pointer; transition: background .2s, transform .12s;
      display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .btn-generate:hover   { background: #b91c1c; transform: translateY(-1px); }
    .btn-generate:disabled { opacity: .5; cursor: not-allowed; transform: none; }

    .form-divider { border: none; border-top: 1px solid var(--border); margin: 20px 0; }
    .hp-counter { font-size: 12px; color: var(--muted); text-align: right; margin-top: -8px; margin-bottom: 12px; }
    .hp-counter strong { color: var(--text); }

    /* ── BAUT CARD (revision flavor) ── */
    .baut-card-header { background: linear-gradient(135deg, #7f1d1d 0%, #dc2626 100%); }

    /* Revision info box */
    .revision-info-box {
      background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 12px;
      padding: 16px 20px; margin-bottom: 20px;
      display: flex; flex-direction: column; gap: 10px;
    }
    .revision-info-title {
      font-size: 12px; font-weight: 700; color: #dc2626;
      text-transform: uppercase; letter-spacing: .6px;
      display: flex; align-items: center; gap: 6px; margin: 0;
    }
    .revision-info-row { display: flex; justify-content: space-between; font-size: 13px; }
    .revision-info-label { color: var(--muted); font-weight: 600; }
    .revision-info-value { color: var(--primary); font-weight: 700; text-align: right; max-width: 65%; word-break: break-all; }
    .revision-info-value.bad  { color: #dc2626; }
    .revision-info-value.good { color: #0e8a6e; }

    /* Branch badge in info box */
    .page-branch-badge {
      display: none; align-items: center; gap: 5px;
      font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px;
      padding: 3px 10px; border-radius: 100px; white-space: nowrap; flex-shrink: 0;
    }
    .page-branch-badge.show  { display: inline-flex; }
    .page-branch-badge.lm    { background: #e8f4fd; color: #1a6fa8; border: 1.5px solid #b3d8f5; }
    .page-branch-badge.feeder{ background: #fff4e6; color: #c77a00; border: 1.5px solid #ffd591; }
    .page-branch-badge svg   { width: 11px; height: 11px; flex-shrink: 0; }

    /* Create revision button */
    .btn-create-revision {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 11px 24px; background: #dc2626; border: none; border-radius: 10px;
      color: #fff; font-family: inherit; font-size: 14px; font-weight: 700;
      cursor: pointer; transition: background .2s, transform .12s;
    }
    .btn-create-revision:hover    { background: #b91c1c; transform: translateY(-1px); }
    .btn-create-revision:disabled { opacity: .5; cursor: not-allowed; transform: none; }

    /* ── FD TYPE SELECTOR ── */
    .fd-type-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 20px; }
    .fd-type-card { border: 2px solid var(--border); border-radius: 10px; padding: 14px 10px; text-align: center; cursor: pointer; transition: all .18s; background: #fafbfc; }
    .fd-type-card:hover { border-color: #dc2626; background: #fef2f2; }
    .fd-type-card.selected { border-color: #dc2626; background: #fef2f2; box-shadow: 0 0 0 3px rgba(220,38,38,.13); }
    .fd-type-card .fd-type-icon  { font-size: 22px; margin-bottom: 6px; }
    .fd-type-card .fd-type-label { font-size: 12px; font-weight: 700; color: var(--text); }
    .fd-type-card .fd-type-sub   { font-size: 11px; color: var(--muted); margin-top: 3px; line-height: 1.4; }

    /* ── FD OPTICAL TABLE ── */
    .fd-optical-table { width: 100%; border-collapse: collapse; border: 1.5px solid var(--border); border-radius: 10px; overflow: hidden; margin-bottom: 14px; font-size: 13px; }
    .fd-optical-table th { background: #f0f4f8; padding: 8px 10px; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .4px; border-bottom: 1.5px solid var(--border); text-align: left; vertical-align: middle; line-height: 1.4; }
    .fd-optical-table td { padding: 5px 6px; border-bottom: 1px solid #f0f4f8; vertical-align: middle; }
    .fd-optical-table tr:last-child td { border-bottom: none; }
    .fd-optical-table td:first-child  { padding-left: 10px; font-weight: 700; font-size: 13px; color: var(--primary); text-align: center; white-space: nowrap; }
    .fd-optical-table td:nth-child(2) { font-size: 13px; color: var(--muted); text-align: center; white-space: nowrap; font-weight: 500; }
    .fd-optical-input { width: 100%; padding: 6px 8px; border: 1.5px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 13px; color: var(--text); background: #fafbfc; outline: none; transition: border-color .2s, box-shadow .2s; }
    .fd-optical-input:focus { border-color: #dc2626; background: #fff; box-shadow: 0 0 0 3px rgba(220,38,38,.11); }
    .fd-table-section-title { font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; margin: 14px 0 6px; }
  </style>
</head>

<body class="index-page">

  <!-- ── FD STEP 0: Pilih Tipe Feeder ── -->
  <div class="popup-form-overlay" id="popup-fd-type-overlay">
    <div class="popup-form-card" style="max-width:460px;">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
        <p class="form-popup-title" style="margin:0;">Feeder — Pilih Tipe Dokumen</p>
        <span style="display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;padding:3px 10px;border-radius:100px;background:#fff4e6;color:#c77a00;border:1.5px solid #ffd591;">
          Feeder
        </span>
      </div>
      <p class="form-popup-sub">Pilih tipe pengukuran kabel optik yang akan diinput untuk revisi.</p>

      <div class="fd-type-grid">
        <div class="fd-type-card" id="fd-card-tb2" onclick="selectFdType('tb2')">
          <div class="fd-type-icon">📦</div>
          <div class="fd-type-label">Splicing</div>
          <div class="fd-type-sub">Penyambungan kabel optik pada jaringan yang sudah ada (existing)</div>
        </div>
        <div class="fd-type-card" id="fd-card-tb1" onclick="selectFdType('tb1')">
          <div class="fd-type-icon">🔌</div>
          <div class="fd-type-label">New Cable</div>
          <div class="fd-type-sub">Pemasangan jaringan feeder baru dari OLT hingga FDT</div>
        </div>
        <div class="fd-type-card" id="fd-card-both" onclick="selectFdType('both')">
          <div class="fd-type-icon">🔗</div>
          <div class="fd-type-label">Fiber Interconnection</div>
          <div class="fd-type-sub">Pemasangan feeder baru yang terhubung ke jaringan existing</div>
        </div>
      </div>

      <div class="popup-error" id="fd-type-error">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:14px;height:14px;flex-shrink:0;">
          <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
        </svg>
        <span id="fd-type-error-text">Pilih salah satu tipe terlebih dahulu.</span>
      </div>

      <button class="btn-popup-continue" id="btn-fd-type-next"><span>Lanjut →</span></button>
    </div>
  </div>

  <!-- ── FD STEP 1: Input Core Used + Optical Tables ── -->
  <div class="popup-form-overlay" id="popup-fd-core-overlay">
    <div class="popup-form-card" style="max-width:720px;">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
        <p class="form-popup-title" style="margin:0;">Feeder — Data Optik (Revisi)</p>
        <button onclick="backToFdType()" style="background:none;border:none;cursor:pointer;font-size:12px;color:var(--muted);font-family:inherit;display:flex;align-items:center;gap:4px;padding:4px 8px;border-radius:6px;transition:background .15s;" onmouseover="this.style.background='#f0f4f8'" onmouseout="this.style.background='none'">
          <i class="bi bi-arrow-left"></i> Back
        </button>
      </div>
      <p class="form-popup-sub" id="fd-core-subtitle">Masukkan jumlah core yang digunakan, lalu isi data pengukuran per core.</p>

      <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px 14px;margin-bottom:18px;font-size:12.5px;color:#991b1b;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-info-circle-fill"></i>
        <span>No. BAUT: <strong id="fd-preview-no-baut" style="font-family:monospace;">—</strong></span>
      </div>

      <!-- Core used — single -->
      <div id="fd-core-single-wrap" class="form-field" style="margin-bottom:18px;">
        <label class="form-label">Core Used <span style="font-weight:400;text-transform:none;color:var(--muted);">(jumlah core yang dipakai)</span></label>
        <div style="display:flex;align-items:center;gap:10px;">
          <input type="number" class="form-input" id="fd-core-used-input" placeholder="e.g. 2" min="1" max="24" style="max-width:120px;" oninput="renderFdCoreTables()"/>
          <span style="font-size:13px;color:var(--muted);" id="fd-core-hint"></span>
        </div>
      </div>

      <!-- Core used — both mode -->
      <div id="fd-core-both-wrap" style="display:none;margin-bottom:18px;">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
          <div class="form-field" style="margin-bottom:0;">
            <label class="form-label">Core Used — New Cable</label>
            <div style="display:flex;align-items:center;gap:8px;">
              <input type="number" class="form-input" id="fd-core-tb1-input" placeholder="e.g. 2" min="1" max="24" style="max-width:110px;" oninput="renderFdCoreTables()"/>
              <span style="font-size:12px;color:var(--muted);" id="fd-core-tb1-hint"></span>
            </div>
          </div>
          <div class="form-field" style="margin-bottom:0;">
            <label class="form-label">Core Used — Splicing</label>
            <div style="display:flex;align-items:center;gap:8px;">
              <input type="number" class="form-input" id="fd-core-tb2-input" placeholder="e.g. 2" min="1" max="24" style="max-width:110px;" oninput="renderFdCoreTables()"/>
              <span style="font-size:12px;color:var(--muted);" id="fd-core-tb2-hint"></span>
            </div>
          </div>
        </div>
      </div>

      <!-- PIC Vendor -->
      <div class="form-field" style="margin-bottom:18px;">
        <label class="form-label">PIC Vendor <span style="font-weight:400;text-transform:none;color:var(--muted);">(nama akan di-capitalize otomatis)</span></label>
        <input type="text" class="form-input" id="fd-creator-input" placeholder="Masukkan nama pelaksana..." oninput="validateFdForm()"/>
      </div>

      <!-- Optical tables rendered here -->
      <div id="fd-tables-container"></div>

      <div class="popup-error" id="fd-core-error" style="margin-bottom:14px;">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:14px;height:14px;flex-shrink:0;">
          <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
        </svg>
        <span id="fd-core-error-text">Semua field wajib diisi.</span>
      </div>

      <button class="btn-generate" id="btn-fd-generate" disabled>
        <i class="bi bi-arrow-repeat"></i>
        Generate Revision BAUT (Feeder)
      </button>
    </div>
  </div>

  <!-- ── BAUT STEP 1: Konfigurasi Line & FAT ── -->
  <div class="popup-form-overlay" id="popup-step1-overlay">
    <div class="popup-form-card" style="max-width:480px;">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:4px;">
        <div>
          <p class="form-popup-title" style="margin:0;">Line & FAT Configuration</p>
          <p class="form-popup-sub" style="margin-top:4px;">Tentukan jumlah line dan FAT per line sebelum mengisi detail revisi.</p>
        </div>
        <button class="popup-close-btn" onclick="document.getElementById('popup-step1-overlay').classList.remove('show')" title="Close">&times;</button>
      </div>

      <div class="popup-error" id="step1-error">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:14px;height:14px;flex-shrink:0;">
          <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
        </svg>
        <span id="step1-error-text">Semua field wajib diisi.</span>
      </div>

      <div class="form-field" style="margin-bottom:20px;">
        <label class="form-label">Jumlah Line</label>
        <input type="number" class="form-input" id="step1-line-count" placeholder="e.g. 3" min="1" max="26" oninput="renderStep1FatRows()"/>
      </div>

      <div id="step1-fat-table" style="display:none;margin-bottom:20px;">
        <table style="width:100%;border:1.5px solid var(--border);border-radius:10px;overflow:hidden;border-collapse:collapse;">
          <thead>
            <tr>
              <th style="background:#f0f4f8;padding:9px 14px;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;text-align:left;border-bottom:1px solid var(--border);width:80px;">Line</th>
              <th style="background:#f0f4f8;padding:9px 14px;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;text-align:left;border-bottom:1px solid var(--border);border-left:1px solid var(--border);">Jumlah FAT</th>
            </tr>
          </thead>
          <tbody id="step1-rows"></tbody>
        </table>
      </div>

      <button class="btn-popup-continue" id="btn-step1-next">
        <span id="btn-step1-inner">Lanjut ke Input Detail</span>
      </button>
    </div>
  </div>

  <!-- ── BAUT STEP 2: Input Detail ── -->
  <div class="popup-form-overlay" id="popup-form-overlay">
    <div class="popup-form-card">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px;">
        <p class="form-popup-title" style="margin:0;">Revision BAUT — Detail Input</p>
        <div style="display:flex;align-items:center;gap:6px;">
          <button onclick="backToStep1()" style="background:none;border:none;cursor:pointer;font-size:12px;color:var(--muted);font-family:inherit;display:flex;align-items:center;gap:4px;padding:4px 8px;border-radius:6px;transition:background .15s;" onmouseover="this.style.background='#f0f4f8'" onmouseout="this.style.background='none'">
            <i class="bi bi-arrow-left"></i> Kembali
          </button>
          <button class="popup-close-btn" onclick="document.getElementById('popup-form-overlay').classList.remove('show')" title="Close">&times;</button>
        </div>
      </div>
      <p class="form-popup-sub">Masukkan FAT suffix dan HP per FAT. Total HP akan dihitung otomatis. No BAUT yang ada akan dipertahankan.</p>

      <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px 14px;margin-bottom:18px;font-size:12.5px;color:#991b1b;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-info-circle-fill"></i>
        <span>Nomor BAUT: <strong id="preview-no-baut" style="font-family:monospace;">—</strong></span>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px;">
        <div class="form-field">
          <label class="form-label">Total HP <span style="font-weight:400;text-transform:none;color:#dc2626;">(auto)</span></label>
          <input type="text" class="form-input" id="form-hp" readonly style="background:#fef2f2;border-color:#fecaca;color:#991b1b;font-weight:700;"/>
        </div>
        <div class="form-field">
          <label class="form-label">FDT</label>
          <input type="text" class="form-input" id="form-fdt" readonly/>
        </div>
      </div>

      <hr class="form-divider">

      <div id="lines-container"></div>

      <div class="form-field" style="margin-bottom:14px;">
        <label class="form-label">PIC Vendor <span style="font-weight:400;text-transform:none;color:var(--muted);">(nama dikapitalisasi otomatis)</span></label>
        <input type="text" class="form-input" id="form-creator" placeholder="Masukkan nama pelaksana..." oninput="updateValidation()"/>
      </div>

      <!-- Validation -->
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

      <div style="display:flex;justify-content:space-between;margin-top:8px;margin-bottom:16px;">
        <div class="hp-counter" style="text-align:left;">
          FAT diisi: <strong id="fat-filled-count">0</strong> / <strong id="fat-total-count">0</strong>
        </div>
        <div class="hp-counter">
          Total HP: <strong id="hp-total">0</strong> &nbsp;/&nbsp; HP Project: <strong id="hp-project" data-value="0">—</strong>
        </div>
      </div>

      <button class="btn-generate" id="btn-generate" disabled>
        <i class="bi bi-arrow-repeat"></i>
        Generate Revision BAUT
      </button>
    </div>
  </div>

  <!-- ── POPUP CLUSTER SELECTOR ── -->
  <div class="popup-overlay <?= !$has_data ? 'show' : '' ?>" id="popup-overlay">
    <div class="popup-card">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:4px;">
        <div>
          <p class="popup-title" style="margin:0;">Pilih Cluster Revision (RBL)</p>
          <p class="popup-sub" style="margin-top:4px;">Hanya menampilkan cluster berstatus <strong style="color:#dc2626;">BAUT HP Revision</strong>.</p>
        </div>
        <button class="popup-close-btn" onclick="document.getElementById('popup-overlay').classList.remove('show')" title="Close">&times;</button>
      </div>

      <div class="revision-badge-popup">
        <i class="bi bi-exclamation-diamond-fill"></i> BAUT HP Revision Only
      </div>

      <div class="popup-error" id="popup-error">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
          <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
        </svg>
        <span id="popup-error-text">Semua field wajib diisi.</span>
      </div>

      <!-- Cluster ID -->
      <div class="popup-field">
        <div class="field-label-row">
          <label>Cluster ID</label>
          <span class="combo-count" id="count-cluster"></span>
        </div>
        <div class="combo-wrap" id="wrap-cluster">
          <div class="popup-input-wrap">
            <input id="inp-cluster" type="text" class="popup-input" placeholder="Ketik atau pilih cluster..." autocomplete="off"/>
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
            <input id="inp-fdt" type="text" class="popup-input" placeholder="Ketik atau pilih FDT ID..." autocomplete="off"/>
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
            <input id="inp-pid" type="text" class="popup-input" placeholder="Ketik atau pilih PID..." autocomplete="off"/>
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

      <button type="button" id="btn-reset-all" class="btn-reset-all">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
        </svg>
        Reset Semua
      </button>

      <button class="btn-popup-continue" id="btn-continue">
        <span id="btn-continue-inner">Lanjutkan</span>
      </button>
    </div>
  </div>

  <!-- ── HEADER ── -->
  <header id="header" class="header d-flex align-items-center sticky-top">
    <div class="container d-flex align-items-center justify-content-between py-2">
      <a href="rbl_summary_page.php" class="logo d-flex align-items-center text-decoration-none">
        <img src="../../assets/img/contra_logo.png" alt="Contra" class="header-logo-img">
      </a>
      <div class="d-flex align-items-center gap-3">
        <nav class="baut-header-nav d-none d-md-flex">
          <a href="rbl_summary_page.php" class="baut-header-nav-btn">
            <i class="bi bi-grid-1x2-fill"></i> Summary
          </a>
          <a href="rbl_baut_page.php" class="baut-header-nav-btn">
            <i class="bi bi-plus-circle-fill" style="color:#1abc9c;"></i> Create BAUT
          </a>
          <span class="baut-header-nav-btn active-revision">
            <i class="bi bi-exclamation-diamond-fill" style="color:#dc2626;"></i> Revision BAUT
          </span>
        </nav>
        <div class="text-end d-none d-lg-block">
          <div class="header-user"><?= htmlspecialchars($_SESSION['username']) ?></div>
          <div class="header-meta"><?= htmlspecialchars($vendor) ?> &nbsp;·&nbsp; BAUT (RBL) Access</div>
        </div>
        <button class="btn-header-create" id="btn-open-popup">
          <i class="bi bi-exclamation-diamond-fill"></i> Change Area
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
          <p class="page-title-label">BAUT Module (RBL)</p>
          <h1 class="page-heading">Revision BAUT (RBL)</h1>
          <p class="page-sub">Pilih cluster berstatus <strong style="color:#dc2626;">BAUT HP Revision</strong> dari lastmile atau feeder untuk generate ulang dokumen revisi.</p>
        </div>

        <div class="error-box mb-4" id="error-box">
          <i class="bi bi-exclamation-circle"></i>
          <p id="error-msg">Gagal memuat data project.</p>
        </div>

        <div class="baut-card" id="baut-card" style="<?= !$has_data ? 'display:none' : '' ?>">

          <div class="baut-card-header">
            <div class="card-icon" style="background:rgba(255,255,255,.15);"><i class="bi bi-exclamation-diamond-fill"></i></div>
            <div>
              <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <h5 style="margin:0;">Revision Project (RBL)</h5>
                <span id="page-branch-badge" class="page-branch-badge"></span>
              </div>
              <p>Detail project — HP mismatch terdeteksi, dokumen perlu direvisi</p>
            </div>
          </div>

          <div class="baut-card-body">

            <div class="detail-grid" id="detail-grid">
              <?php
              $fields = ['Permit ID','Cluster ID','Cluster Name','FDT ID','OLT ID','City','Region','Contractor LM','PID'];
              foreach ($fields as $f): ?>
              <div class="detail-item">
                <div class="detail-label"><?= $f ?></div>
                <div class="detail-value"><span class="skeleton"></span></div>
              </div>
              <?php endforeach; ?>
            </div>

            <hr class="section-divider">

            <!-- Revision Info Box -->
            <div class="revision-info-box" id="revision-info-box" style="display:none;">
              <p class="revision-info-title"><i class="bi bi-exclamation-diamond-fill"></i> Informasi HP Revision</p>
              <div class="revision-info-row">
                <span class="revision-info-label">No. BAUT</span>
                <span class="revision-info-value" id="ri-no-baut">—</span>
              </div>
              <div class="revision-info-row">
                <span class="revision-info-label">Sumber</span>
                <span class="revision-info-value" id="ri-source">—</span>
              </div>
              <div class="revision-info-row">
                <span class="revision-info-label">HP Reference (system)</span>
                <span class="revision-info-value good" id="ri-hp-ref">—</span>
              </div>
              <div class="revision-info-row">
                <span class="revision-info-label">HP Sebelumnya (dokumen)</span>
                <span class="revision-info-value bad" id="ri-hp-prev">—</span>
              </div>
              <div class="revision-info-row">
                <span class="revision-info-label">Dibuat oleh</span>
                <span class="revision-info-value" id="ri-created-by">—</span>
              </div>
              <div class="revision-info-row">
                <span class="revision-info-label">Tanggal Dibuat</span>
                <span class="revision-info-value" id="ri-created-date">—</span>
              </div>
            </div>

            <div class="d-flex align-items-center gap-3 flex-wrap">
              <button class="btn-create-revision" id="btn-create" disabled>
                <i class="bi bi-arrow-repeat"></i>
                Buat Dokumen Revisi
              </button>
              <span id="btn-create-note" style="font-size:12.5px; color:var(--muted); display:flex; align-items:flex-start; gap:6px; line-height:1.5;">
                Memeriksa data…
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
    // ── API ENDPOINTS ─────────────────────────────────────────
    // Endpoint khusus revision RBL: filter status BAUT HP Revision dari lm & feeder
    const API_OPTIONS = '../../API/baut_rbl/rbl_get_revision_options.php';
    const API_CLUSTER = '../../API/baut_rbl/rbl_check_revision_cluster.php';
    const API_GEN_DOC = '../../API/baut_rbl/rbl_generate_revision_doc.php';

    let currentCluster   = <?= json_encode($cluster_id) ?>;
    let currentFdt       = <?= json_encode($fdt_id) ?>;
    let currentPid       = <?= json_encode($pid) ?>;
    let currentNoBaut    = '';
    // 'lm' = contra_rbl_baut_list_lm  |  'fd' = contra_rbl_baut_list_fd
    let currentSource    = 'lm';
    let currentVendorBranch = 'lm';

    // ── COMBOBOX STATE ────────────────────────────────────────
    const FIELDS = {
      cluster: { inp:'inp-cluster', drop:'drop-cluster', chev:'chev-cluster', count:'count-cluster', type:'cluster' },
      fdt:     { inp:'inp-fdt',     drop:'drop-fdt',     chev:'chev-fdt',     count:'count-fdt',     type:'fdt'     },
      pid:     { inp:'inp-pid',     drop:'drop-pid',     chev:'chev-pid',     count:'count-pid',     type:'pid'     },
    };
    const state = {
      cluster: { options:[], activeIndex:-1 },
      fdt:     { options:[], activeIndex:-1 },
      pid:     { options:[], activeIndex:-1 },
    };

    // ── POPUP OPEN ────────────────────────────────────────────
    function openPopup() {
      resetAllFields();
      document.getElementById('popup-overlay').classList.add('show');
      document.getElementById('inp-cluster').focus();
      refreshAll().then(() => {
        Object.keys(FIELDS).forEach(key => renderDrop(key, ''));
      });
    }

    document.getElementById('btn-open-popup').addEventListener('click', openPopup);

    // ── COMBOBOX LOGIC ────────────────────────────────────────
    Object.keys(FIELDS).forEach(key => {
      const f    = FIELDS[key];
      const inp  = document.getElementById(f.inp);
      const drop = document.getElementById(f.drop);

      inp.addEventListener('click', () => { renderDrop(key, inp.value.trim()); openDrop(key); });
      inp.addEventListener('input', async () => {
        state[key].activeIndex = -1;
        if (inp.value.trim() === '') { inp.classList.remove('auto-selected'); await refreshAll(); }
        else { renderDrop(key, inp.value.trim()); openDrop(key); }
      });
      inp.addEventListener('keydown', e => {
        const items = drop.querySelectorAll('.combo-item');
        if      (e.key === 'ArrowDown') { e.preventDefault(); state[key].activeIndex = Math.min(state[key].activeIndex+1, items.length-1); updateActive(key, items); }
        else if (e.key === 'ArrowUp')   { e.preventDefault(); state[key].activeIndex = Math.max(state[key].activeIndex-1, 0); updateActive(key, items); }
        else if (e.key === 'Enter')     { if (state[key].activeIndex >= 0 && items[state[key].activeIndex]) { selectItem(key, items[state[key].activeIndex].dataset.value); } else { doSubmit(); } }
        else if (e.key === 'Escape')    { closeDrop(key); }
      });
    });

    document.addEventListener('click', e => {
      Object.keys(FIELDS).forEach(key => {
        const wrap = document.getElementById('wrap-'+key);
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
          if (document.getElementById(FIELDS[key].drop).classList.contains('open')) {
            renderDrop(key, document.getElementById(FIELDS[key].inp).value.trim());
          }
          if (data.count === 1 && inp.value.trim() === '') {
            inp.value = data.options[0]; inp.classList.add('auto-selected');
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
      if (filtered.length === 0) { drop.innerHTML = '<div class="combo-empty">Tidak ditemukan</div>'; return; }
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
      el.innerHTML = count > 0 ? `<span>${count}</span> opsi` : '';
    }
    function updateActive(key, items) {
      items.forEach((el, i) => el.classList.toggle('active', i === state[key].activeIndex));
      if (items[state[key].activeIndex]) items[state[key].activeIndex].scrollIntoView({ block:'nearest' });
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
      resetAllFields(); await refreshAll();
    });

    // ── SUBMIT POPUP ──────────────────────────────────────────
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
        document.getElementById('popup-error-text').textContent = 'Cluster ID, FDT ID, dan PID wajib diisi.';
        err.classList.add('show'); return;
      }

      btn.disabled = true;
      inner.innerHTML = '<span class="btn-spinner"></span>Memeriksa…';

      try {
        const res  = await fetch(API_CLUSTER, {
          method: 'POST', headers: {'Content-Type':'application/json'},
          body: JSON.stringify({ cluster_id, fdt_id, pid }),
        });
        const data = await res.json();

        if (!data.success) {
          document.getElementById('popup-error-text').textContent = data.message || 'Data tidak ditemukan.';
          err.classList.add('show'); return;
        }

        currentCluster      = cluster_id;
        currentFdt          = fdt_id;
        currentPid          = pid;

        document.getElementById('popup-overlay').classList.remove('show');
        document.getElementById('baut-card').style.display = '';
        document.getElementById('error-box').classList.remove('show');
        renderDetail(data.data);

      } catch (e) {
        document.getElementById('popup-error-text').textContent = 'Tidak dapat terhubung ke server.';
        err.classList.add('show');
      } finally {
        btn.disabled = false;
        inner.textContent = 'Lanjutkan';
      }
    }

    // ── RENDER DETAIL ─────────────────────────────────────────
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
    };
    const HIGHLIGHT_FIELDS = ['cluster_id','fdt_id','pid'];

    const SVG_FEEDER   = `<svg viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M1.5 5.625c0-1.036.84-1.875 1.875-1.875h17.25c1.035 0 1.875.84 1.875 1.875v12.75c0 1.035-.84 1.875-1.875 1.875H3.375A1.875 1.875 0 011.5 18.375V5.625zM21 9.375A.375.375 0 0020.625 9h-7.5a.375.375 0 00-.375.375v1.5c0 .207.168.375.375.375h7.5A.375.375 0 0021 10.875v-1.5zm0 3.75a.375.375 0 00-.375-.375h-7.5a.375.375 0 00-.375.375v1.5c0 .207.168.375.375.375h7.5a.375.375 0 00.375-.375v-1.5zm0 3.75a.375.375 0 00-.375-.375h-7.5a.375.375 0 00-.375.375v1.5c0 .207.168.375.375.375h7.5a.375.375 0 00.375-.375v-1.5zM10.875 18.75a.375.375 0 00.375-.375v-1.5a.375.375 0 00-.375-.375h-7.5a.375.375 0 00-.375.375v1.5c0 .207.168.375.375.375h7.5zM3.375 15h7.5a.375.375 0 00.375-.375v-1.5a.375.375 0 00-.375-.375h-7.5a.375.375 0 00-.375.375v1.5c0 .207.168.375.375.375zm0-3.75h7.5a.375.375 0 00.375-.375v-1.5A.375.375 0 0010.875 9h-7.5A.375.375 0 003 9.375v1.5c0 .207.168.375.375.375z" clip-rule="evenodd"/></svg>`;
    const SVG_LASTMILE = `<svg viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M1.5 6.375c0-1.036.84-1.875 1.875-1.875h17.25c1.035 0 1.875.84 1.875 1.875v3.026a.75.75 0 01-.375.65 2.249 2.249 0 000 3.898.75.75 0 01.375.65v3.026c0 1.035-.84 1.875-1.875 1.875H3.375A1.875 1.875 0 011.5 17.625v-3.026a.75.75 0 01.374-.65 2.249 2.249 0 000-3.898.75.75 0 01-.374-.65V6.375zm15-1.125a.75.75 0 01.75.75v.75a.75.75 0 01-1.5 0V6a.75.75 0 01.75-.75zm.75 4.5a.75.75 0 00-1.5 0v.75a.75.75 0 001.5 0v-.75zm-.75 3a.75.75 0 01.75.75v.75a.75.75 0 01-1.5 0v-.75a.75.75 0 01.75-.75zm.75 4.5a.75.75 0 00-1.5 0V18a.75.75 0 001.5 0v-.75zM6 12a.75.75 0 01.75-.75H9a.75.75 0 010 1.5H6.75A.75.75 0 016 12zm3.75 0a.75.75 0 01.75-.75h1.5a.75.75 0 010 1.5h-1.5a.75.75 0 01-.75-.75z" clip-rule="evenodd"/></svg>`;

    function setPageBranch(branch) {
      const badge = document.getElementById('page-branch-badge');
      if (!badge) return;
      if (!branch) { badge.className = 'page-branch-badge'; badge.innerHTML = ''; return; }
      const isFeeder = branch === 'fd' || branch === 'feeder';
      badge.className = 'page-branch-badge show ' + (isFeeder ? 'feeder' : 'lm');
      badge.innerHTML = isFeeder ? SVG_FEEDER + ' Feeder' : SVG_LASTMILE + ' Lastmile';
    }

    window.addEventListener('DOMContentLoaded', () => {
      if (currentCluster && currentFdt && currentPid) {
        fetch(API_CLUSTER, {
          method:'POST', headers:{'Content-Type':'application/json'},
          body: JSON.stringify({ cluster_id:currentCluster, fdt_id:currentFdt, pid:currentPid }),
        }).then(r => r.json()).then(d => {
          if (d.success) renderDetail(d.data);
          else showError(d.message || 'Cluster tidak ditemukan.');
        }).catch(() => showError('Gagal terhubung ke server.'));
      } else {
        openPopup();
      }
    });

    function renderDetail(data) {
      currentNoBaut        = data.no_baut   || '';
      currentSource        = data.source    || 'lm';   // 'lm' atau 'fd'
      currentVendorBranch  = data.source    || 'lm';

      // Update preview no_baut in form popup
      document.getElementById('preview-no-baut').textContent    = currentNoBaut || '—';
      document.getElementById('fd-preview-no-baut').textContent = currentNoBaut || '—';

      const grid = document.getElementById('detail-grid');
      grid.innerHTML = Object.entries(FIELD_LABELS).map(([key, label]) => {
        const val       = data[key] || '—';
        const highlight = HIGHLIGHT_FIELDS.includes(key) ? 'highlight' : '';
        return `<div class="detail-item ${highlight}"><div class="detail-label">${label}</div><div class="detail-value">${escHtml(val)}</div></div>`;
      }).join('');

      // HP project
      const hpProj = document.getElementById('hp-project');
      hpProj.textContent   = data.hp_project || '—';
      hpProj.dataset.value = parseInt(data.hp_project) || 0;

      // Branch badge
      setPageBranch(currentSource);

      // Revision info box
      document.getElementById('revision-info-box').style.display = '';
      document.getElementById('ri-no-baut').textContent    = data.no_baut       || '—';
      document.getElementById('ri-source').textContent     = currentSource === 'fd' ? 'Feeder (contra_rbl_baut_list_fd)' : 'Lastmile (contra_rbl_baut_list_lm)';
      document.getElementById('ri-hp-ref').textContent     = data.hp_project    !== null ? parseFloat(data.hp_project).toLocaleString() : '—';
      document.getElementById('ri-hp-prev').textContent    = data.prev_total_hp !== null ? parseFloat(data.prev_total_hp).toLocaleString() : '—';
      document.getElementById('ri-created-by').textContent = data.baut_create_by || '—';
      document.getElementById('ri-created-date').textContent = data.baut_created  || '—';

      const btn  = document.getElementById('btn-create');
      const note = document.getElementById('btn-create-note');
      btn.disabled = false;
      note.innerHTML = `<i class="bi bi-info-circle-fill" style="color:#dc2626;margin-right:4px;"></i><span>HP mismatch terdeteksi. Klik tombol untuk generate dokumen revisi.</span>`;
      note.style.color = '#dc2626';
    }

    // ── BUTTON: Buat Dokumen Revisi ───────────────────────────
    document.getElementById('btn-create').addEventListener('click', () => {
      if (currentSource === 'fd') {
        openFdType();   // Feeder → FD type selector dahulu
      } else {
        openStep1();    // Lastmile → langsung step 1
      }
    });

    // ══════════════════════════════════════════════════════════
    //  FD STEP 0 — Pilih Tipe Feeder
    // ══════════════════════════════════════════════════════════
    let fdSelectedType = '';

    function openFdType() {
      fdSelectedType = '';
      ['tb1','tb2','both'].forEach(t => document.getElementById('fd-card-'+t).classList.remove('selected'));
      document.getElementById('fd-type-error').classList.remove('show');
      document.getElementById('popup-fd-type-overlay').classList.add('show');
    }

    function selectFdType(type) {
      fdSelectedType = type;
      ['tb1','tb2','both'].forEach(t => {
        document.getElementById('fd-card-'+t).classList.toggle('selected', t === type);
      });
      document.getElementById('fd-type-error').classList.remove('show');
    }

    document.getElementById('btn-fd-type-next').addEventListener('click', () => {
      if (!fdSelectedType) { document.getElementById('fd-type-error').classList.add('show'); return; }
      document.getElementById('popup-fd-type-overlay').classList.remove('show');
      openFdCore();
    });

    document.getElementById('popup-fd-type-overlay').addEventListener('click', e => {
      if (e.target === document.getElementById('popup-fd-type-overlay') && currentCluster) {
        document.getElementById('popup-fd-type-overlay').classList.remove('show');
      }
    });

    function backToFdType() {
      document.getElementById('popup-fd-core-overlay').classList.remove('show');
      document.getElementById('popup-fd-type-overlay').classList.add('show');
    }

    // ══════════════════════════════════════════════════════════
    //  FD STEP 1 — Core Used + Optical Tables
    // ══════════════════════════════════════════════════════════
    function openFdCore() {
      document.getElementById('fd-core-used-input').value = '';
      document.getElementById('fd-core-tb1-input').value  = '';
      document.getElementById('fd-core-tb2-input').value  = '';
      document.getElementById('fd-creator-input').value   = '';
      document.getElementById('fd-tables-container').innerHTML = '';
      document.getElementById('fd-core-hint').textContent     = '';
      document.getElementById('fd-core-tb1-hint').textContent = '';
      document.getElementById('fd-core-tb2-hint').textContent = '';
      document.getElementById('fd-core-error').classList.remove('show');
      document.getElementById('btn-fd-generate').disabled = true;

      const isBoth = fdSelectedType === 'both';
      document.getElementById('fd-core-single-wrap').style.display = isBoth ? 'none' : '';
      document.getElementById('fd-core-both-wrap').style.display   = isBoth ? '' : 'none';

      const subtitleMap = {
        tb1:  'New Cable: masukkan core used lalu isi data pengukuran kabel baru.',
        tb2:  'Splicing: masukkan core used lalu isi data pengukuran kabel existing (end to end).',
        both: 'Fiber Interconnection: masukkan core used masing-masing, lalu isi kedua tabel.',
      };
      document.getElementById('fd-core-subtitle').textContent = subtitleMap[fdSelectedType] || '';

      document.getElementById('popup-fd-core-overlay').classList.add('show');
      (isBoth ? document.getElementById('fd-core-tb1-input') : document.getElementById('fd-core-used-input')).focus();
    }

    document.getElementById('popup-fd-core-overlay').addEventListener('click', e => {
      if (e.target === document.getElementById('popup-fd-core-overlay')) {
        document.getElementById('popup-fd-core-overlay').classList.remove('show');
      }
    });

    function buildCoreRows(coreUsed) {
      const rows = [];
      for (let c = 1; c <= coreUsed; c++) {
        rows.push({ label:'C'+c, wavelength:'1310' });
        rows.push({ label:'C'+c, wavelength:'1550' });
      }
      return rows;
    }

    function buildOpticalTable(tableKey, titleLabel, coreRows) {
      const rowsHtml = coreRows.map((cr, i) => `
        <tr>
          <td style="text-align:center;">${escHtml(cr.label)}</td>
          <td style="text-align:center;">${escHtml(cr.wavelength)} nm</td>
          <td><input type="number" step="0.001" class="fd-optical-input fd-sl-input" data-table="${tableKey}" data-row="${i}" placeholder="0.000 km"  oninput="validateFdForm()"/></td>
          <td><input type="number" step="0.001" class="fd-optical-input fd-tl-input" data-table="${tableKey}" data-row="${i}" placeholder="0.000 dB/km" oninput="validateFdForm()"/></td>
          <td><input type="number"             class="fd-optical-input fd-sop-input" data-table="${tableKey}" data-row="${i}" placeholder="0"          oninput="validateFdForm()"/></td>
        </tr>`).join('');

      return `
        <p class="fd-table-section-title">${escHtml(titleLabel)}</p>
        <table class="fd-optical-table" id="fd-tbl-${tableKey}">
          <thead>
            <tr>
              <th style="text-align:center;">No</th>
              <th style="text-align:center;">Wavelength<br><span style="font-weight:400;text-transform:none;letter-spacing:0;">(nm)</span></th>
              <th>Span Length<br><span style="font-weight:400;text-transform:none;letter-spacing:0;">(km)</span></th>
              <th>Total Loss<br><span style="font-weight:400;text-transform:none;letter-spacing:0;">(dB/km)</span></th>
              <th>Splice of Point</th>
            </tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
        </table>`;
    }

    function renderFdCoreTables() {
      const container = document.getElementById('fd-tables-container');

      if (fdSelectedType === 'both') {
        const coreUsedTb1 = parseInt(document.getElementById('fd-core-tb1-input').value) || 0;
        const coreUsedTb2 = parseInt(document.getElementById('fd-core-tb2-input').value) || 0;
        document.getElementById('fd-core-tb1-hint').textContent = coreUsedTb1 > 0 ? `→ ${coreUsedTb1*2} baris` : '';
        document.getElementById('fd-core-tb2-hint').textContent = coreUsedTb2 > 0 ? `→ ${coreUsedTb2*2} baris` : '';
        if (coreUsedTb1 < 1 && coreUsedTb2 < 1) { container.innerHTML = ''; validateFdForm(); return; }
        let html = '';
        if (coreUsedTb1 > 0) html += buildOpticalTable('tb1', 'New Cable',              buildCoreRows(coreUsedTb1));
        if (coreUsedTb2 > 0) html += buildOpticalTable('tb2', 'Fiber Interconnection',   buildCoreRows(coreUsedTb2));
        container.innerHTML = html;
      } else {
        const coreUsed = parseInt(document.getElementById('fd-core-used-input').value) || 0;
        const hint     = document.getElementById('fd-core-hint');
        if (coreUsed < 1) { container.innerHTML = ''; hint.textContent = ''; validateFdForm(); return; }
        const coreRows = buildCoreRows(coreUsed);
        hint.textContent = `→ ${coreRows.length} baris (${coreUsed} core × 2 wavelength)`;
        let html = '';
        if (fdSelectedType === 'tb1') html = buildOpticalTable('tb1', 'New Cable', coreRows);
        else if (fdSelectedType === 'tb2') html = buildOpticalTable('tb2', 'Splicing', coreRows);
        container.innerHTML = html;
      }
      validateFdForm();
    }

    function validateFdForm() {
      const creator = document.getElementById('fd-creator-input').value.trim();
      const btn     = document.getElementById('btn-fd-generate');
      if (!creator) { btn.disabled = true; return; }
      if (fdSelectedType === 'both') {
        const c1 = parseInt(document.getElementById('fd-core-tb1-input').value) || 0;
        const c2 = parseInt(document.getElementById('fd-core-tb2-input').value) || 0;
        if (c1 < 1 || c2 < 1) { btn.disabled = true; return; }
      } else {
        if ((parseInt(document.getElementById('fd-core-used-input').value) || 0) < 1) { btn.disabled = true; return; }
      }
      const inputs = document.querySelectorAll('#fd-tables-container .fd-optical-input');
      if (inputs.length === 0) { btn.disabled = true; return; }
      let allFilled = true;
      inputs.forEach(inp => { if (inp.value.trim() === '') allFilled = false; });
      btn.disabled = !allFilled;
    }

    function collectFdPayload() {
      const creator = document.getElementById('fd-creator-input').value.trim();
      let fdCoreRows = [], fdTables = {}, fdCoreUsed = 0;

      if (fdSelectedType === 'both') {
        const coreUsedTb1  = parseInt(document.getElementById('fd-core-tb1-input').value) || 0;
        const coreUsedTb2  = parseInt(document.getElementById('fd-core-tb2-input').value) || 0;
        const coreRowsTb1  = buildCoreRows(coreUsedTb1);
        const coreRowsTb2  = buildCoreRows(coreUsedTb2);
        fdCoreUsed = Math.max(coreUsedTb1, coreUsedTb2);
        fdCoreRows = coreRowsTb1.map(cr => ({ label: cr.label+' '+cr.wavelength+' nm', wavelength: cr.wavelength }));
        const collectTable = (tKey, coreRows) => {
          const tbl = document.getElementById('fd-tbl-'+tKey);
          if (!tbl) return [];
          return coreRows.map((_, i) => ({
            span_length:  tbl.querySelector(`.fd-sl-input[data-row="${i}"]`)?.value  || '',
            total_loss:   tbl.querySelector(`.fd-tl-input[data-row="${i}"]`)?.value  || '',
            splice_point: tbl.querySelector(`.fd-sop-input[data-row="${i}"]`)?.value || '',
          }));
        };
        fdTables = {
          tb1: collectTable('tb1', coreRowsTb1),
          tb2: collectTable('tb2', coreRowsTb2),
          tb1_core_rows: coreRowsTb1.map(cr => ({ label: cr.label+' '+cr.wavelength+' nm', wavelength: cr.wavelength })),
          tb2_core_rows: coreRowsTb2.map(cr => ({ label: cr.label+' '+cr.wavelength+' nm', wavelength: cr.wavelength })),
        };
      } else {
        const coreUsed = parseInt(document.getElementById('fd-core-used-input').value) || 0;
        const coreRows = buildCoreRows(coreUsed);
        fdCoreUsed = coreUsed;
        fdCoreRows = coreRows.map(cr => ({ label: cr.label+' '+cr.wavelength+' nm', wavelength: cr.wavelength }));
        ['tb1','tb2'].forEach(tKey => {
          const tbl = document.getElementById('fd-tbl-'+tKey);
          if (!tbl) return;
          fdTables[tKey] = coreRows.map((_, i) => ({
            span_length:  tbl.querySelector(`.fd-sl-input[data-row="${i}"]`)?.value  || '',
            total_loss:   tbl.querySelector(`.fd-tl-input[data-row="${i}"]`)?.value  || '',
            splice_point: tbl.querySelector(`.fd-sop-input[data-row="${i}"]`)?.value || '',
          }));
        });
      }
      return { fd_mode: true, fd_type: fdSelectedType, fd_core_used: fdCoreUsed, fd_core_rows: fdCoreRows, fd_tables: fdTables, creator };
    }

    // FD Generate button
    document.getElementById('btn-fd-generate').addEventListener('click', async () => {
      const btn = document.getElementById('btn-fd-generate');
      document.getElementById('fd-core-error').classList.remove('show');
      btn.disabled = true;
      btn.innerHTML = '<span class="btn-spinner"></span> Generating…';
      document.getElementById('popup-fd-core-overlay').classList.remove('show');
      showDocLoading(currentNoBaut);

      try {
        const payload = {
          cluster_id: currentCluster,
          fdt_id:     currentFdt,
          pid:        currentPid,
          lines:      [],
          source:     currentSource,        // 'fd' → template_baut_fd.doc
          ...collectFdPayload(),
        };

        const res  = await fetch(API_GEN_DOC, {
          method: 'POST', headers: {'Content-Type':'application/json'},
          body: JSON.stringify(payload),
        });
        const data = await res.json();

        document.getElementById('baut-success-overlay')?.remove();

        if (!data.success) { showError(data.message || 'Gagal generate dokumen revisi.'); return; }

        downloadBlob(data.docx_base64, data.filename);

        setTimeout(() => {
          document.getElementById('baut-success-overlay')?.remove();
          document.getElementById('popup-fd-core-overlay').classList.remove('show');
          currentCluster = ''; currentFdt = ''; currentPid = '';
          openPopup();
        }, 1500);

      } catch (e) {
        document.getElementById('baut-success-overlay')?.remove();
        showError('Gagal terhubung ke server.');
      } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Generate Revision BAUT (Feeder)';
      }
    });

    // ══════════════════════════════════════════════════════════
    //  LM STEP 1 — Line & FAT Config
    // ══════════════════════════════════════════════════════════
    let step1Config = [];
    const LINE_LABELS = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z'];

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
      const body = document.getElementById('step1-rows');
      if (n < 1 || n > 26) { tbl.style.display='none'; body.innerHTML=''; return; }
      tbl.style.display = '';
      body.innerHTML = Array.from({length:n}, (_, i) => `
        <tr>
          <td style="padding:8px 14px;font-size:13px;font-weight:700;color:var(--primary);border-bottom:1px solid #f0f4f8;">Line ${LINE_LABELS[i]}</td>
          <td style="padding:8px 14px;border-bottom:1px solid #f0f4f8;border-left:1px solid var(--border);">
            <input type="number" min="1" max="20" class="form-input" id="line-fat-${i}" placeholder="Jumlah FAT" style="padding:7px 10px;font-size:13px;">
          </td>
        </tr>`).join('');
    }

    document.getElementById('btn-step1-next').addEventListener('click', () => {
      const n     = parseInt(document.getElementById('step1-line-count').value) || 0;
      const errEl = document.getElementById('step1-error');
      errEl.classList.remove('show');
      if (n < 1 || n > 26) {
        document.getElementById('step1-error-text').textContent = 'Jumlah line harus antara 1 dan 26.';
        errEl.classList.add('show'); return;
      }
      step1Config = [];
      for (let i = 0; i < n; i++) {
        const fc = parseInt(document.getElementById(`line-fat-${i}`)?.value) || 0;
        if (fc < 1 || fc > 20) {
          document.getElementById('step1-error-text').textContent = `Jumlah FAT untuk Line ${LINE_LABELS[i]} harus antara 1 dan 20.`;
          errEl.classList.add('show'); return;
        }
        step1Config.push({ line: LINE_LABELS[i], fatCount: fc });
      }
      document.getElementById('popup-step1-overlay').classList.remove('show');
      openFormPopup();
    });

    // ══════════════════════════════════════════════════════════
    //  LM STEP 2 — Form Input
    // ══════════════════════════════════════════════════════════
    function backToStep1() {
      document.getElementById('popup-form-overlay').classList.remove('show');
      openStep1();
    }

    function openFormPopup() {
      document.getElementById('form-fdt').value    = currentFdt;
      document.getElementById('form-hp').value     = '0';
      document.getElementById('form-creator').value = '';
      document.getElementById('hp-total').textContent = '0';
      buildLinesContainer();
      updateValidation();
      document.getElementById('popup-form-overlay').classList.add('show');
    }

    function buildLinesContainer() {
      const container = document.getElementById('lines-container');
      container.innerHTML = '';

      step1Config.forEach((cfg, li) => {
        const block   = document.createElement('div');
        block.className = 'line-block';
        block.id = `line-block-${li}`;

        const header  = document.createElement('div');
        header.className = 'line-block-header';
        header.innerHTML = `
          <div class="line-title">
            <i class="bi bi-arrow-right-circle-fill"></i>
            Line ${cfg.line}
            <span style="font-size:11px;color:var(--muted);font-weight:500;">(${cfg.fatCount} FAT)</span>
          </div>`;
        block.appendChild(header);

        const fatContainer = document.createElement('div');
        fatContainer.id = `fats-${li}`;
        for (let fi = 0; fi < cfg.fatCount; fi++) addFatRow(fatContainer, li, fi, cfg);
        block.appendChild(fatContainer);

        const addBtn = document.createElement('button');
        addBtn.type = 'button'; addBtn.className = 'btn-add-fat';
        addBtn.innerHTML = '<i class="bi bi-plus-circle"></i> Tambah FAT';
        addBtn.addEventListener('click', () => {
          const rows = fatContainer.querySelectorAll('.fat-row').length;
          addFatRow(fatContainer, li, rows, cfg);
          updateValidation();
        });
        block.appendChild(addBtn);
        container.appendChild(block);
      });

      // Add Line button
      const addLineBtn = document.createElement('button');
      addLineBtn.type = 'button'; addLineBtn.className = 'btn-add-line';
      addLineBtn.innerHTML = '<i class="bi bi-plus-circle-fill"></i> Tambah Line';
      addLineBtn.addEventListener('click', () => {
        const newIdx = step1Config.length;
        if (newIdx >= 26) return;
        step1Config.push({ line: LINE_LABELS[newIdx], fatCount: 0 });
        const block = createLineBlock(newIdx);
        container.insertBefore(block, addLineBtn);
        addFatRow(document.getElementById(`fats-${newIdx}`), newIdx, 0, step1Config[newIdx]);
        updateValidation();
      });
      container.appendChild(addLineBtn);
    }

    function createLineBlock(li) {
      const cfg   = step1Config[li];
      const block = document.createElement('div');
      block.className = 'line-block'; block.id = `line-block-${li}`;
      const header = document.createElement('div');
      header.className = 'line-block-header';
      header.innerHTML = `
        <div class="line-title">
          <i class="bi bi-arrow-right-circle-fill"></i> Line ${cfg.line}
        </div>
        <button type="button" class="btn-remove" title="Hapus line" onclick="removeLine(${li})">
          <i class="bi bi-x"></i>
        </button>`;
      block.appendChild(header);
      const fatContainer = document.createElement('div');
      fatContainer.id = `fats-${li}`;
      block.appendChild(fatContainer);
      const addBtn = document.createElement('button');
      addBtn.type = 'button'; addBtn.className = 'btn-add-fat';
      addBtn.innerHTML = '<i class="bi bi-plus-circle"></i> Tambah FAT';
      addBtn.addEventListener('click', () => {
        const rows = fatContainer.querySelectorAll('.fat-row').length;
        addFatRow(fatContainer, li, rows, cfg);
        updateValidation();
      });
      block.appendChild(addBtn);
      return block;
    }

    function addFatRow(container, lineIdx, fatIdx, cfg) {
      const row    = document.createElement('div');
      row.className = 'fat-row'; row.dataset.lineIdx = lineIdx; row.dataset.fatIdx = fatIdx;
      const fatId  = `fat-${lineIdx}-${fatIdx}`;
      const hpId   = `hp-${lineIdx}-${fatIdx}`;
      const wrapId = `wrap-${fatId}`;
      const prefix = (currentFdt || '').replace(/EXT\w*$/i, '');
      const suffix = cfg.line + String(fatIdx + 1).padStart(2, '0');

      row.innerHTML = `
        <div>
          <div class="fat-row-label">FAT Suffix</div>
          <div style="display:flex;align-items:center;border:1.5px solid var(--border);border-radius:8px;overflow:hidden;background:#fafbfc;transition:border-color .2s,box-shadow .2s;" class="fat-input-wrap" id="${wrapId}">
            <span style="padding:9px 10px 9px 12px;font-size:14px;color:var(--muted);background:#f0f4f8;border-right:1.5px solid var(--border);white-space:nowrap;flex-shrink:0;font-weight:600;font-family:monospace;">${escHtml(prefix)}</span>
            <input type="text" class="form-input" id="${fatId}" value="${escHtml(suffix)}"
              placeholder="suffix..." autocomplete="off" data-prefix="${escHtml(prefix)}"
              style="border:none;outline:none;background:transparent;padding:9px 10px;font-size:14px;color:var(--text);width:100%;font-family:monospace;font-weight:600;"
              oninput="updateValidation()"
              onfocus="document.getElementById('${wrapId}').style.borderColor='#dc2626';document.getElementById('${wrapId}').style.boxShadow='0 0 0 3px rgba(220,38,38,.1)'"
              onblur="document.getElementById('${wrapId}').style.borderColor='var(--border)';document.getElementById('${wrapId}').style.boxShadow='none'"/>
          </div>
        </div>
        <div>
          <div class="fat-row-label">HP</div>
          <input type="number" class="form-input" id="${hpId}" min="0" max="128"
            placeholder="0" oninput="updateHpTotal(); updateValidation()">
        </div>
        <button type="button" class="btn-remove" title="Hapus FAT" onclick="this.closest('.fat-row').remove(); updateHpTotal(); updateValidation();">
          <i class="bi bi-x"></i>
        </button>`;
      container.appendChild(row);
    }

    function removeLine(li) {
      const block = document.getElementById(`line-block-${li}`);
      if (block) { block.remove(); updateHpTotal(); updateValidation(); }
    }

    function updateHpTotal() {
      let total = 0;
      document.querySelectorAll('[id^="hp-"]').forEach(el => {
        if (el.type === 'number') {
          const val = parseInt(el.value) || 0;
          if (val > 128) {
            el.style.borderColor = '#f5c5c5';
            el.style.background  = '#fff5f5';
            el.style.color       = '#d94f4f';
          } else {
            el.style.borderColor = '';
            el.style.background  = '';
            el.style.color       = '';
          }
          total += val;
        }
      });
      document.getElementById('hp-total').textContent = total.toLocaleString();
      document.getElementById('form-hp').value        = total.toLocaleString();
      return total;
    }

    function updateValidation() {
      const hpRef   = parseInt(document.getElementById('hp-project').dataset.value) || 0;
      const hpTotal = updateHpTotal();
      const creator = document.getElementById('form-creator').value.trim();

      const fatRows  = document.querySelectorAll('.fat-row');
      const fatTotal = fatRows.length;
      let fatFilled  = 0;
      fatRows.forEach(row => {
        const fatEl = row.querySelector('[id^="fat-"]');
        const hpEl  = row.querySelector('[id^="hp-"]');
        if (fatEl && hpEl && fatEl.value.trim() && (parseInt(hpEl.value) || 0) > 0) fatFilled++;
      });
      document.getElementById('fat-filled-count').textContent = fatFilled;
      document.getElementById('fat-total-count').textContent  = fatTotal;

      const fcv = document.getElementById('fat-count-validation');
      fcv.classList.remove('show','ok','err');
      if (fatTotal > 0) {
        if (fatFilled < fatTotal) { fcv.classList.add('show','err'); document.getElementById('fat-count-validation-text').textContent = `${fatTotal-fatFilled} FAT belum diisi lengkap.`; }
        else                      { fcv.classList.add('show','ok');  document.getElementById('fat-count-validation-text').textContent = `Semua ${fatTotal} FAT sudah diisi.`; }
      }

      const fatValues = [];
      let hasDup = false;
      document.querySelectorAll('[id^="fat-"]').forEach(el => {
        if (el.type === 'text') {
          const pfx = (el.dataset.prefix || '').toUpperCase();
          const v   = (pfx + el.value.trim()).toUpperCase();
          if (v && v !== pfx) { if (fatValues.includes(v)) hasDup = true; fatValues.push(v); }
        }
      });
      const fdv = document.getElementById('fat-dup-validation');
      fdv.classList.remove('show','err');
      if (hasDup) { fdv.classList.add('show','err'); document.getElementById('fat-dup-validation-text').textContent = 'Terdapat FAT suffix duplikat.'; }

      const hpv = document.getElementById('hp-validation');
      hpv.classList.remove('show','ok','err');
      if (hpRef > 0 && fatTotal > 0) {
        if (hpTotal === hpRef) { hpv.classList.add('show','ok');  document.getElementById('hp-validation-text').textContent = `Total HP (${hpTotal}) sesuai referensi (${hpRef}). ✓`; }
        else                   { hpv.classList.add('show','err'); document.getElementById('hp-validation-text').textContent = `Total HP (${hpTotal}) tidak sesuai referensi (${hpRef}). Selisih: ${Math.abs(hpTotal-hpRef)}.`; }
      }

      // Check HP per FAT max 128
      let hpOverLimit = false;
      document.querySelectorAll('[id^="hp-"]').forEach(el => {
        if (el.type === 'number' && (parseInt(el.value) || 0) > 128) hpOverLimit = true;
      });
      if (hpOverLimit) {
        const hpv2 = document.getElementById('hp-validation');
        hpv2.classList.remove('ok'); hpv2.classList.add('show','err');
        document.getElementById('hp-validation-text').textContent = 'HP per FAT tidak boleh melebihi 128 dalam 1 line/FAT.';
      }

      const canGen = fatTotal > 0 && fatFilled === fatTotal && !hasDup && hpTotal === hpRef && creator !== '' && !hpOverLimit;
      document.getElementById('btn-generate').disabled = !canGen;
    }

    // LM Generate button
    document.getElementById('btn-generate').addEventListener('click', async () => {
      const btn     = document.getElementById('btn-generate');
      const creator = document.getElementById('form-creator').value.trim();

      const lines = [];
      document.querySelectorAll('.line-block').forEach(block => {
        const lineTitle = block.querySelector('.line-title');
        // Extract "Line A" text, strip the FAT count hint
        const label = lineTitle ? (lineTitle.textContent.trim().match(/Line\s+[A-Z]/)?.[0] || '') : '';
        const fats  = [];
        block.querySelectorAll('.fat-row').forEach(row => {
          const fatEl = row.querySelector('[id^="fat-"]');
          const hpEl  = row.querySelector('[id^="hp-"]');
          if (fatEl && hpEl) {
            const pfx      = fatEl.dataset.prefix || '';
            const fullFat  = pfx + fatEl.value.trim();
            fats.push({ fat: fullFat, hp: parseInt(hpEl.value) || 0 });
          }
        });
        if (label && fats.length) lines.push({ label, fats });
      });

      if (!lines.length) return;

      btn.disabled = true;
      btn.innerHTML = '<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;border-radius:50%;animation:cspin .65s linear infinite;vertical-align:middle;margin-right:6px;"></span> Membuat dokumen…';

      showDocLoading(currentNoBaut);

      try {
        const res = await fetch(API_GEN_DOC, {
          method: 'POST', headers: {'Content-Type':'application/json'},
          body: JSON.stringify({
            cluster_id: currentCluster,
            fdt_id:     currentFdt,
            pid:        currentPid,
            lines,
            creator,
            source:     currentSource,   // 'lm' → template_baut_lm.doc
          }),
        });
        const data = await res.json();

        document.getElementById('baut-success-overlay')?.remove();

        if (!data.success) { showError(data.message || 'Gagal generate dokumen revisi.'); return; }

        downloadBlob(data.docx_base64, data.filename);

        setTimeout(() => {
          document.getElementById('baut-success-overlay')?.remove();
          document.getElementById('popup-form-overlay').classList.remove('show');
          document.getElementById('popup-step1-overlay').classList.remove('show');
          currentCluster = ''; currentFdt = ''; currentPid = '';
          openPopup();
        }, 1500);

      } catch (e) {
        document.getElementById('baut-success-overlay')?.remove();
        showError('Gagal terhubung ke server.');
      } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Generate Revision BAUT';
        updateValidation();
      }
    });

    // ── HELPERS ───────────────────────────────────────────────
    function downloadBlob(base64, filename) {
      const byteChars  = atob(base64);
      const byteArrays = [];
      for (let off = 0; off < byteChars.length; off += 512) {
        const slice = byteChars.slice(off, off + 512);
        const bytes = new Uint8Array(slice.length);
        for (let i = 0; i < slice.length; i++) bytes[i] = slice.charCodeAt(i);
        byteArrays.push(bytes);
      }
      const blob    = new Blob(byteArrays, { type:'application/vnd.openxmlformats-officedocument.wordprocessingml.document' });
      const blobUrl = URL.createObjectURL(blob);
      const a       = document.createElement('a');
      a.href = blobUrl; a.download = filename;
      document.body.appendChild(a); a.click(); document.body.removeChild(a);
    }

    function doReloadCard() {
      fetch(API_CLUSTER, {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ cluster_id:currentCluster, fdt_id:currentFdt, pid:currentPid }),
      }).then(r => r.json()).then(d => {
        if (d.success) renderDetail(d.data);
        else openPopup();
      }).catch(() => openPopup());
    }

    function showDocLoading(noBautFull) {
      document.getElementById('baut-success-overlay')?.remove();
      const overlay = document.createElement('div');
      overlay.id = 'baut-success-overlay';
      overlay.style.cssText = 'position:fixed;inset:0;z-index:11000;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;padding:20px;';
      overlay.innerHTML = `
        <div style="background:#fff;border-radius:16px;padding:36px 32px;max-width:460px;width:100%;box-shadow:0 24px 64px rgba(0,0,0,.3);text-align:center;">
          <div style="width:56px;height:56px;background:#fef2f2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
            <i class="bi bi-arrow-repeat" style="font-size:26px;color:#dc2626;"></i>
          </div>
          <p style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.8px;margin-bottom:4px;">Revision BAUT (RBL)</p>
          <p style="font-size:15px;font-weight:800;color:var(--primary);letter-spacing:-.3px;margin-bottom:20px;">${escHtml(noBautFull)}</p>
          <div style="margin-bottom:20px;font-size:13px;color:var(--muted);display:flex;align-items:center;justify-content:center;gap:8px;">
            <span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(0,0,0,.15);border-top-color:#dc2626;border-radius:50%;animation:cspin .65s linear infinite;flex-shrink:0;"></span>
            Membuat dokumen revisi…
          </div>
        </div>`;
      document.body.appendChild(overlay);
      overlay.addEventListener('click', e => { if (e.target === overlay) overlay.remove(); });
    }

    function showError(msg) {
      document.getElementById('baut-card').style.display = 'none';
      document.getElementById('error-msg').textContent = msg;
      document.getElementById('error-box').classList.add('show');
    }

    function escHtml(str) { return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function escRx(s)     { return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'); }
  </script>
</body>
</html>