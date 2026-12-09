<?php
session_start();

require_once __DIR__ . '/backend/access_helper.php';

// Already logged in → redirect to correct dashboard
$show_survey_modal = false;
if (!empty($_SESSION['user_id']) && !empty($_SESSION['access'])) {
  // Rapikan nilai access dari session lama (mis. "Admin (Closure)" /
  // "admin(closure)") supaya cocok dengan gate halaman yang memakai
  // "Admin(Closure)". Session ikut diperbarui agar halaman tujuan menerima
  // nilai yang sudah baku.
  $session_access = normalize_access_label($_SESSION['access']);
  if ($session_access !== '') {
    $_SESSION['access'] = $session_access;
  }
  switch ($session_access) {
    case 'BAUT (B2S)':
      if (!empty($_SESSION['cluster_id']) && !empty($_SESSION['fdt_id']) && !empty($_SESSION['pid'])) {
        header(
          'Location: pages/baut/baut_page.php'
            . '?cluster_id=' . urlencode($_SESSION['cluster_id'])
            . '&fdt_id='     . urlencode($_SESSION['fdt_id'])
            . '&pid='        . urlencode($_SESSION['pid'])
        );
        exit;
      }
      break;
    case 'BAUT (RBL)':
      if (!empty($_SESSION['cluster_id']) && !empty($_SESSION['fdt_id']) && !empty($_SESSION['pid'])) {
        header(
          'Location: pages/baut/rbl_baut_page.php'
            . '?cluster_id=' . urlencode($_SESSION['cluster_id'])
            . '&fdt_id='     . urlencode($_SESSION['fdt_id'])
            . '&pid='        . urlencode($_SESSION['pid'])
        );
        exit;
      }
      break;
    case 'WO_ID':
      header('Location: pages/wo/wo_page.php');
      exit;
    case 'fiber':
      header('Location: pages/fiber.php');
      exit;
    case 'Super Admin':
    case 'Admin':
    case 'Admin(Closure)':
    case 'PM (Closure)':
    case 'Vendor (Closure)':
      header('Location: pages/admin/admin_page.php');
      exit;
    case 'Admin (CQT)':
      header('Location: pages/admin/admin_page_cqt.php');
      exit;
    case 'admin(WO)':
    case 'Admin (OLT)':
    case 'Admin (NR)':
    case 'admin(LLD)':
    case 'admin(HLD)':
    case 'WO_view':
    case 'admin(PMO)':
    case 'admin(Costing)':
      header('Location: pages/admin_wo/admin_wo_page.php');
      exit;
    case 'Monitor (B2S)':
    case 'Monitor (RBL)':
      header('Location: pages/admin/monitor_page.php');
      exit;
    case 'Survey (B2S)':
      header('Location: pages/survey/survey_page_b2s.php');
      exit;
    case 'Survey (CQT)':
      header('Location: pages/survey/survey_page_cqt.php');
      exit;
    case 'Survey (RBL)':
      header('Location: pages/survey/survey_page_rbl.php');
      exit;
    case 'survey (Closure)':
      header('Location: pages/survey/survey_page_closure.php');
      exit;
    case 'Survey (Both)':
      // No auto-redirect; show modal via JS below
      $show_survey_modal = true;
      break;
    case 'BII':
      header('Location: pages/bii/bii_page.php');
      exit;
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login — Contra</title>
  <link rel="icon" type="image/png" sizes="32x32" href="assets/img/contra_icon.png">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link href="assets/css/style.css" rel="stylesheet">
  <style>
    .logo-text-group {
      display: flex;
      flex-direction: column;
    }

    .logo-tagline {
      font-size: 11px;
      font-weight: 500;
      color: var(--muted);
      letter-spacing: 0.04em;
      text-align: center;
      margin-top: 4px;
    }

    .combo-wrap {
      position: relative;
    }

    .combo-chevron {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      pointer-events: none;
      color: var(--muted);
      transition: transform .2s;
    }

    .combo-chevron.open {
      transform: translateY(-50%) rotate(180deg);
    }

    .combo-chevron svg {
      width: 15px;
      height: 15px;
    }

    .combo-dropdown {
      display: none;
      position: absolute;
      top: calc(100% + 6px);
      left: 0;
      right: 0;
      z-index: 100;
      background: #fff;
      border: 1.5px solid var(--border);
      border-radius: 9px;
      max-height: 200px;
      overflow-y: auto;
      box-shadow: 0 8px 24px rgba(47, 79, 111, .12);
    }

    .combo-dropdown.open {
      display: block;
    }

    .combo-item {
      padding: 10px 14px;
      font-size: 13.5px;
      cursor: pointer;
      color: var(--text);
      transition: background .15s;
      border-bottom: 1px solid #f0f4f8;
    }

    .combo-item:last-child {
      border-bottom: none;
    }

    .combo-item:hover,
    .combo-item.active {
      background: #edfaf6;
      color: var(--accent);
    }

    .combo-empty,
    .combo-loading {
      padding: 12px 14px;
      font-size: 13px;
      color: var(--muted);
      text-align: center;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .combo-spinner {
      width: 13px;
      height: 13px;
      border: 2px solid #dce3ea;
      border-top-color: var(--accent);
      border-radius: 50%;
      animation: spin .65s linear infinite;
      flex-shrink: 0;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    .combo-item mark {
      background: none;
      color: var(--accent);
      font-weight: 700;
    }

    .field-label-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 7px;
    }

    .field-label-row label {
      margin-bottom: 0;
    }

    .combo-count {
      font-size: 11px;
      color: var(--muted);
      font-weight: 500;
    }

    .combo-count span {
      background: rgba(26, 188, 156, .12);
      color: var(--accent);
      border-radius: 100px;
      padding: 1px 7px;
      font-weight: 700;
    }

    .btn-reset-all {
      width: 100%;
      margin-top: 4px;
      margin-bottom: 4px;
      padding: 7px;
      border: 1.5px dashed #dce3ea;
      border-radius: 8px;
      background: none;
      cursor: pointer;
      text-align: center;
      font-size: 12px;
      font-weight: 600;
      color: var(--muted);
      font-family: inherit;
      transition: all .15s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
    }

    .btn-reset-all:hover {
      border-color: #d94f4f;
      color: #d94f4f;
      background: #fff5f5;
    }

    .btn-reset-all svg {
      width: 13px;
      height: 13px;
    }

    input.auto-selected {
      background: #edfaf6 !important;
      border-color: var(--accent) !important;
      color: #0e8a6e !important;
      font-weight: 600;
    }
  </style>
</head>

<body>

  <div class="card">

    <!-- ── PANEL LOGIN ── -->
    <div id="panel-login">
      <div class="logo">
        <div class="logo-icon">
          <img src="assets/img/contra_icon.png" alt="Contra" class="logo-img">
        </div>
        <div class="logo-text-group">
          <div class="logo-name">Contra</div>
          <div class="logo-tagline">Construction Traffic &amp; Archive</div>
        </div>
      </div>

      <p class="card-title">Sign In</p>
      <p class="card-sub">Enter your username and password to continue.</p>

      <div class="error-msg" id="login-error">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
          <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
        </svg>
        <span id="login-error-text">Invalid username or password.</span>
      </div>

      <div class="field">
        <label for="inp-user">Username</label>
        <div class="input-wrap">
          <input id="inp-user" type="text" placeholder="Enter your username" autocomplete="username" />
          <svg class="icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
          </svg>
        </div>
      </div>

      <div class="field">
        <label for="inp-pass">Password</label>
        <div class="input-wrap">
          <input id="inp-pass" type="password" placeholder="Enter your password" autocomplete="current-password" />
          <svg class="icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
          </svg>
          <button class="eye-btn" id="toggle-pass" type="button">
            <svg id="eye-show" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <svg id="eye-hide" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:none">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
          </button>
        </div>
      </div>

      <button class="btn" id="btn-login"><span id="btn-login-inner">Sign In</span></button>
      <p class="footer">Contact your administrator if you have trouble accessing your account.</p>
    </div>

    <!-- ── PANEL CLUSTER ── -->
    <div id="panel-cluster">
      <div class="success-tag"><span class="dot"></span> Login successful</div>
      <p class="card-title">Select Work Data</p>
      <p class="card-sub">Fill in one field to automatically filter the others.</p>

      <div class="error-msg" id="cluster-error">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
          <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" />
        </svg>
        <span id="cluster-error-text">All fields are required.</span>
      </div>

      <!-- Cluster ID -->
      <div class="field">
        <div class="field-label-row">
          <label>Cluster ID</label>
          <span class="combo-count" id="count-cluster"></span>
        </div>
        <div class="combo-wrap" id="wrap-cluster">
          <div class="input-wrap">
            <input id="inp-cluster" type="text" placeholder="Type or select cluster..." autocomplete="off" />
            <svg class="icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25A2.25 2.25 0 0113.5 8.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
            </svg>
          </div>
          <div class="combo-chevron" id="chev-cluster">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
            </svg>
          </div>
          <div class="combo-dropdown" id="drop-cluster"></div>
        </div>
      </div>

      <!-- FDT ID -->
      <div class="field">
        <div class="field-label-row">
          <label>FDT ID</label>
          <span class="combo-count" id="count-fdt"></span>
        </div>
        <div class="combo-wrap" id="wrap-fdt">
          <div class="input-wrap">
            <input id="inp-fdt" type="text" placeholder="Type or select FDT ID..." autocomplete="off" />
            <svg class="icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7m0 0a3 3 0 01-3 3m0 3h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008zm-3 6h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008z" />
            </svg>
          </div>
          <div class="combo-chevron" id="chev-fdt">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
            </svg>
          </div>
          <div class="combo-dropdown" id="drop-fdt"></div>
        </div>
      </div>

      <!-- PID -->
      <div class="field">
        <div class="field-label-row">
          <label>PID</label>
          <span class="combo-count" id="count-pid"></span>
        </div>
        <div class="combo-wrap" id="wrap-pid">
          <div class="input-wrap">
            <input id="inp-pid" type="text" placeholder="Type or select PID..." autocomplete="off" />
            <svg class="icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
            </svg>
          </div>
          <div class="combo-chevron" id="chev-pid">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
            </svg>
          </div>
          <div class="combo-dropdown" id="drop-pid"></div>
        </div>
      </div>

      <!-- Reset button -->
      <button type="button" id="btn-reset-all" class="btn-reset-all">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
        </svg>
        Reset All Fields
      </button>

      <button class="btn" id="btn-cluster"><span id="btn-cluster-inner">Continue</span></button>
      <hr class="sep" />
      <p class="back-row">
        Signed in as <strong id="cluster-uname">—</strong> &nbsp;·&nbsp;
        <a href="#" id="btn-back">Switch account</a>
      </p>
    </div>

  </div>

  <!-- ── MODAL: Survey (Both) ── -->
  <div id="modal-survey-both" style="display:none; position:fixed; inset:0; z-index:999; background:rgba(15,30,45,.45); backdrop-filter:blur(3px); align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:32px 28px; width:90%; max-width:380px; box-shadow:0 20px 60px rgba(15,30,45,.2); text-align:center; animation: modalIn .25s ease;">
      <div style="width:48px;height:48px;border-radius:12px;background:linear-gradient(135deg,#1abc9c22,#1abc9c44);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#1abc9c" stroke-width="2" style="width:24px;height:24px;">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
        </svg>
      </div>
      <p style="font-size:17px;font-weight:700;color:#1a2e3b;margin:0 0 6px;">Pilih Jenis Survey</p>
      <p style="font-size:13px;color:#7a9ab0;margin:0 0 24px;line-height:1.5;">Anda memiliki akses ke dua jenis survey.<br>Silakan pilih yang ingin Anda isi.</p>
      <div style="display:flex;gap:12px;">
        <button id="modal-btn-b2s"
          style="flex:1;padding:14px 8px;border:2px solid #1abc9c;border-radius:10px;background:#fff;color:#1abc9c;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;transition:all .15s;display:flex;flex-direction:column;align-items:center;gap:4px;"
          onmouseover="this.style.background='#1abc9c';this.style.color='#fff';document.getElementById('b2s-count-badge').style.background='rgba(255,255,255,0.25)';document.getElementById('b2s-count-badge').style.color='#fff';"
          onmouseout="this.style.background='#fff';this.style.color='#1abc9c';document.getElementById('b2s-count-badge').style.background='#e8fdf7';document.getElementById('b2s-count-badge').style.color='#0e8a6e';">
          <span>📋 Survey B2S</span>
          <span id="b2s-count-badge" style="font-size:11px;font-weight:700;background:#e8fdf7;color:#0e8a6e;border-radius:100px;padding:2px 10px;transition:all .15s;">
            <span id="b2s-count-val">...</span> Area
          </span>
        </button>
        <button id="modal-btn-rbl"
          style="flex:1;padding:14px 8px;border:2px solid #3b82f6;border-radius:10px;background:#fff;color:#3b82f6;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;transition:all .15s;display:flex;flex-direction:column;align-items:center;gap:4px;"
          onmouseover="this.style.background='#3b82f6';this.style.color='#fff';document.getElementById('rbl-count-badge').style.background='rgba(255,255,255,0.25)';document.getElementById('rbl-count-badge').style.color='#fff';"
          onmouseout="this.style.background='#fff';this.style.color='#3b82f6';document.getElementById('rbl-count-badge').style.background='#eff6ff';document.getElementById('rbl-count-badge').style.color='#1d4ed8';">
          <span>🔧 Survey RBL</span>
          <span id="rbl-count-badge" style="font-size:11px;font-weight:700;background:#eff6ff;color:#1d4ed8;border-radius:100px;padding:2px 10px;transition:all .15s;">
            <span id="rbl-count-val">...</span> Area
          </span>
        </button>
      </div>
      <button id="modal-btn-cancel" style="margin-top:14px;background:none;border:none;font-size:12px;color:#7a9ab0;cursor:pointer;font-family:inherit;text-decoration:underline;">Batal / Ganti Akun</button>
    </div>
  </div>
  <style>
    @keyframes modalIn {
      from {
        opacity: 0;
        transform: scale(.93) translateY(12px);
      }

      to {
        opacity: 1;
        transform: scale(1) translateY(0);
      }
    }
  </style>

  <script>
    const API_LOGIN = 'API/login.php';
    const API_CLUSTER = 'API/check_cluster.php';
    const API_OPTIONS = 'API/get_options.php';

    const ROUTES = {
      'BAUT (B2S)': 'pages/baut/baut_page.php',
      'BAUT (RBL)': 'pages/baut/rbl_summary_page.php',
      fiber: 'pages/fiber.php',
      WO_ID: 'pages/wo/wo_status.php',
      'Super Admin': 'pages/admin/admin_page.php',
      'Admin': 'pages/admin/admin_page.php',
      'Admin(Closure)': 'pages/admin/admin_page.php',
      'PM (Closure)': 'pages/admin/admin_page.php',
      'Vendor (Closure)': 'pages/admin/admin_page.php',
      'Admin (CQT)': 'pages/admin/admin_page_cqt.php',
      'admin(WO)': 'pages/admin_wo/admin_wo_page.php',
      'Admin (OLT)': 'pages/admin_wo/admin_wo_page.php',
      'Admin (NR)': 'pages/admin_wo/admin_wo_page.php',
      'admin(LLD)': 'pages/admin_wo/admin_wo_page.php',
      'admin(HLD)': 'pages/admin_wo/admin_wo_page.php',
      'WO_view': 'pages/admin_wo/admin_wo_page.php',
      'admin(PMO)': 'pages/admin_wo/admin_wo_page.php',
      'admin(Costing)': 'pages/admin_wo/admin_wo_page.php',
      'Monitor (B2S)': 'pages/admin/monitor_page.php',
      'Monitor (RBL)': 'pages/admin/monitor_page.php',
      'Survey (B2S)': 'pages/survey/survey_page_b2s.php',
      'Survey (CQT)': 'pages/survey/survey_page_cqt.php',
      'Survey (RBL)': 'pages/survey/survey_page_rbl.php',
      'survey (Closure)': 'pages/survey/survey_page_closure.php',
      'BII': 'pages/bii/bii_page.php',
    };

    // Cari route secara toleran: perbedaan spasi ("Admin (Closure)" vs
    // "Admin(Closure)"), kapitalisasi, atau karakter tak terlihat tetap
    // dianggap sama. Kalau tetap tidak ketemu, kembalikan null supaya
    // doLogin() bisa menampilkan pesan yang jelas (bukan halaman 404).
    function resolveRoute(access) {
      if (access === null || access === undefined) return null;
      const raw = String(access);
      if (ROUTES[raw]) return ROUTES[raw];

      const key = s => String(s)
        .replace(/[\u200B-\u200D\u2060\uFEFF]/g, '')
        .replace(/\s+/g, '')
        .trim().toLowerCase();

      const target = key(raw);
      for (const name of Object.keys(ROUTES)) {
        if (key(name) === target) return ROUTES[name];
      }
      return null;
    }

    const FIELDS = {
      cluster: {
        inp: 'inp-cluster',
        drop: 'drop-cluster',
        chev: 'chev-cluster',
        count: 'count-cluster',
        type: 'cluster'
      },
      fdt: {
        inp: 'inp-fdt',
        drop: 'drop-fdt',
        chev: 'chev-fdt',
        count: 'count-fdt',
        type: 'fdt'
      },
      pid: {
        inp: 'inp-pid',
        drop: 'drop-pid',
        chev: 'chev-pid',
        count: 'count-pid',
        type: 'pid'
      },
    };

    const state = {
      cluster: {
        options: [],
        activeIndex: -1
      },
      fdt: {
        options: [],
        activeIndex: -1
      },
      pid: {
        options: [],
        activeIndex: -1
      },
    };

    let loggedUsername = null;

    // Toggle password
    document.getElementById('toggle-pass').addEventListener('click', () => {
      const i = document.getElementById('inp-pass');
      const on = i.type === 'password';
      i.type = on ? 'text' : 'password';
      document.getElementById('eye-show').style.display = on ? 'none' : 'block';
      document.getElementById('eye-hide').style.display = on ? 'block' : 'none';
    });

    // ── LOGIN ────────────────────────────────────
    document.getElementById('btn-login').addEventListener('click', doLogin);
    ['inp-user', 'inp-pass'].forEach(id =>
      document.getElementById(id).addEventListener('keydown', e => e.key === 'Enter' && doLogin())
    );

    async function doLogin() {
      const username = document.getElementById('inp-user').value.trim();
      const password = document.getElementById('inp-pass').value;
      const err = document.getElementById('login-error');
      const btn = document.getElementById('btn-login');
      const inner = document.getElementById('btn-login-inner');

      err.classList.remove('show');
      if (!username || !password) {
        showErr(err, 'Username and password are required.');
        return;
      }

      btn.disabled = true;
      inner.innerHTML = '<span class="btn-inner"><span class="spinner"></span>Verifying…</span>';

      try {
        const res = await fetch(API_LOGIN, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            username,
            password
          }),
        });
        const data = await res.json();

        if (!data.success) {
          showErr(err, data.message || 'Invalid username or password.');
          shake();
          return;
        }

        loggedUsername = data.username;
        sessionStorage.setItem('tab_active', '1');
        sessionStorage.removeItem('last_active');

        if (data.access === 'Survey (Both)') {
          showSurveyModal();
        } else {
          const dest = resolveRoute(data.access);
          if (dest) {
            window.location.href = dest;
          } else {
            // Jangan arahkan ke halaman yang tidak ada (dulu: pages/dashboard.php
            // yang tidak pernah dibuat, sehingga tampak seperti "gagal login").
            // Tampilkan nilai access apa adanya supaya mudah ditelusuri.
            showErr(err, `Login berhasil, tetapi access "${data.access || '(kosong)'}" belum dikenali. Hubungi administrator.`);
            shake();
          }
        }
      } catch (e) {
        console.error('Login error:', e);
        showErr(err, 'Unable to connect to server. Please try again.');
      } finally {
        btn.disabled = false;
        inner.textContent = 'Sign In';
      }
    }

    // ── RESET ALL ────────────────────────────────
    document.getElementById('btn-reset-all').addEventListener('click', async () => {
      await resetAllFields();
    });

    async function resetAllFields() {
      Object.keys(FIELDS).forEach(key => {
        const inp = document.getElementById(FIELDS[key].inp);
        inp.value = '';
        inp.classList.remove('auto-selected');
        closeDrop(key);
        updateCount(key, 0);
        state[key].options = [];
      });
      document.getElementById('cluster-error').classList.remove('show');
      await refreshAll();
    }

    // ── COMBOBOX ─────────────────────────────────
    Object.keys(FIELDS).forEach(key => {
      const f = FIELDS[key];
      const inp = document.getElementById(f.inp);
      const drop = document.getElementById(f.drop);

      inp.addEventListener('click', () => {
        renderDrop(key, inp.value.trim());
        openDrop(key);
      });
      inp.addEventListener('input', async () => {
        state[key].activeIndex = -1;
        if (inp.value.trim() === '') {
          inp.classList.remove('auto-selected');
          await refreshAll();
        } else {
          renderDrop(key, inp.value.trim());
          openDrop(key);
        }
      });
      inp.addEventListener('keydown', e => {
        const items = drop.querySelectorAll('.combo-item');
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          state[key].activeIndex = Math.min(state[key].activeIndex + 1, items.length - 1);
          updateActive(key, items);
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          state[key].activeIndex = Math.max(state[key].activeIndex - 1, 0);
          updateActive(key, items);
        } else if (e.key === 'Enter') {
          if (state[key].activeIndex >= 0 && items[state[key].activeIndex]) {
            selectItem(key, items[state[key].activeIndex].dataset.value);
          } else {
            doCluster();
          }
        } else if (e.key === 'Escape') {
          closeDrop(key);
        }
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
      inp.value = value;
      inp.classList.remove('auto-selected');
      closeDrop(key);
      document.getElementById('cluster-error').classList.remove('show');
      await refreshOthers(key);
    }

    async function refreshAll() {
      await Promise.all(Object.keys(FIELDS).map(key => loadOptions(key)));
    }
    async function refreshOthers(changedKey) {
      await Promise.all(Object.keys(FIELDS).filter(k => k !== changedKey).map(key => loadOptions(key)));
    }

    async function loadOptions(key) {
      const f = FIELDS[key];
      const inp = document.getElementById(f.inp);
      const cluster_id = document.getElementById('inp-cluster').value.trim();
      const fdt_id = document.getElementById('inp-fdt').value.trim();
      const pid = document.getElementById('inp-pid').value.trim();

      if (inp.value.trim() !== '' && !inp.classList.contains('auto-selected')) return;

      const params = new URLSearchParams({
        type: f.type
      });
      if (cluster_id && key !== 'cluster') params.set('cluster_id', cluster_id);
      if (fdt_id && key !== 'fdt') params.set('fdt_id', fdt_id);
      if (pid && key !== 'pid') params.set('pid', pid);

      try {
        const res = await fetch(`${API_OPTIONS}?${params}`);
        const data = await res.json();
        if (data.success) {
          state[key].options = data.options;
          updateCount(key, data.count);
          if (data.count === 1 && inp.value.trim() === '') {
            inp.value = data.options[0];
            inp.classList.add('auto-selected');
            updateCount(key, 0);
            await refreshOthers(key);
          }
        }
      } catch (e) {
        console.error(`Failed to load ${key}:`, e);
        state[key].options = [];
      }
    }

    function renderDrop(key, query) {
      const drop = document.getElementById(FIELDS[key].drop);
      const opts = state[key].options;
      if (opts.length === 0) {
        drop.innerHTML = '<div class="combo-loading"><span class="combo-spinner"></span> Loading…</div>';
        return;
      }
      const filtered = query ? opts.filter(o => o.toLowerCase().includes(query.toLowerCase())) : opts;
      if (filtered.length === 0) {
        drop.innerHTML = '<div class="combo-empty">No results found</div>';
        return;
      }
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
      el.innerHTML = count > 0 ? `<span>${count}</span> options available` : '';
    }

    function updateActive(key, items) {
      const idx = state[key].activeIndex;
      items.forEach((el, i) => el.classList.toggle('active', i === idx));
      if (items[idx]) items[idx].scrollIntoView({
        block: 'nearest'
      });
    }

    function openDrop(key) {
      document.getElementById(FIELDS[key].drop).classList.add('open');
      document.getElementById(FIELDS[key].chev).classList.add('open');
    }

    function closeDrop(key) {
      document.getElementById(FIELDS[key].drop).classList.remove('open');
      document.getElementById(FIELDS[key].chev).classList.remove('open');
      state[key].activeIndex = -1;
    }

    // ── SUBMIT ────────────────────────────────────
    document.getElementById('btn-cluster').addEventListener('click', doCluster);

    async function doCluster() {
      const cluster_id = document.getElementById('inp-cluster').value.trim();
      const fdt_id = document.getElementById('inp-fdt').value.trim();
      const pid = document.getElementById('inp-pid').value.trim();
      const err = document.getElementById('cluster-error');
      const btn = document.getElementById('btn-cluster');
      const inner = document.getElementById('btn-cluster-inner');

      err.classList.remove('show');
      Object.keys(FIELDS).forEach(k => closeDrop(k));

      if (!cluster_id || !fdt_id || !pid) {
        showErr(err, 'Cluster ID, FDT ID, and PID are all required.');
        return;
      }

      btn.disabled = true;
      inner.innerHTML = '<span class="btn-inner"><span class="spinner"></span>Processing…</span>';

      try {
        const res = await fetch(API_CLUSTER, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            cluster_id,
            fdt_id,
            pid
          }),
        });
        const data = await res.json();
        if (!data.success) {
          showErr(err, data.message || 'Data not found.');
          return;
        }

        sessionStorage.setItem('cluster_id', cluster_id);
        sessionStorage.setItem('fdt_id', fdt_id);
        sessionStorage.setItem('pid', pid);
        window.location.href = ROUTES.BAUT +
          '?cluster_id=' + encodeURIComponent(cluster_id) +
          '&fdt_id=' + encodeURIComponent(fdt_id) +
          '&pid=' + encodeURIComponent(pid);
      } catch (e) {
        console.error('Submit error:', e);
        showErr(err, 'Unable to connect to server. Please try again.');
      } finally {
        btn.disabled = false;
        inner.textContent = 'Continue';
      }
    }

    // ── SWITCH ACCOUNT ────────────────────────────
    document.getElementById('btn-back').addEventListener('click', e => {
      e.preventDefault();
      document.getElementById('panel-cluster').classList.remove('show');
      document.getElementById('panel-login').style.display = 'block';
      document.getElementById('inp-user').value = '';
      document.getElementById('inp-pass').value = '';
      Object.keys(FIELDS).forEach(key => {
        document.getElementById(FIELDS[key].inp).value = '';
        document.getElementById(FIELDS[key].inp).classList.remove('auto-selected');
        updateCount(key, 0);
        state[key].options = [];
      });
      loggedUsername = null;
    });

    function showErr(el, msg) {
      el.querySelector('span').textContent = msg;
      el.classList.add('show');
    }

    function escRx(s) {
      return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function shake() {
      document.querySelector('.card').animate([{
          transform: 'translateX(0)'
        }, {
          transform: 'translateX(-7px)'
        },
        {
          transform: 'translateX(7px)'
        }, {
          transform: 'translateX(-5px)'
        },
        {
          transform: 'translateX(5px)'
        }, {
          transform: 'translateX(0)'
        },
      ], {
        duration: 380,
        easing: 'ease-out'
      });
    }

    // ── SURVEY (BOTH) MODAL ───────────────────────
    <?php if (!empty($show_survey_modal)): ?>
      // User is already logged in as Survey (Both) — show modal immediately
      window.addEventListener('DOMContentLoaded', () => showSurveyModal());
    <?php endif; ?>

    function showSurveyModal() {
      const modal = document.getElementById('modal-survey-both');
      modal.style.display = 'flex';
      fetchSurveyCounts();
    }

    async function fetchSurveyCounts() {
      try {
        const res = await fetch('API/survey_count.php');
        const data = await res.json();
        const b2sEl = document.getElementById('b2s-count-val');
        const rblEl = document.getElementById('rbl-count-val');
        if (b2sEl) b2sEl.textContent = data.b2s ?? '—';
        if (rblEl) rblEl.textContent = data.rbl ?? '—';
      } catch (e) {
        const b2sEl = document.getElementById('b2s-count-val');
        const rblEl = document.getElementById('rbl-count-val');
        if (b2sEl) b2sEl.textContent = '—';
        if (rblEl) rblEl.textContent = '—';
      }
    }

    function hideSurveyModal() {
      document.getElementById('modal-survey-both').style.display = 'none';
    }

    document.getElementById('modal-btn-b2s').addEventListener('click', () => {
      window.location.href = ROUTES['Survey (B2S)'];
    });

    document.getElementById('modal-btn-rbl').addEventListener('click', () => {
      window.location.href = ROUTES['Survey (RBL)'];
    });

    document.getElementById('modal-btn-cancel').addEventListener('click', () => {
      hideSurveyModal();
      // Reset to login panel
      document.getElementById('inp-user').value = '';
      document.getElementById('inp-pass').value = '';
      loggedUsername = null;
    });
  </script>
</body>

</html>