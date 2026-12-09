<?php
if (!function_exists('str_contains')) {
    // fallback str_contains buat PHP versi lama
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('session.cookie_lifetime', 0);       // cookie hilang saat browser ditutup
ini_set('session.gc_maxlifetime', 1800);     // 30 menit idle di server
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
session_start();

// Perbarui timestamp aktivitas terakhir
$_SESSION['last_activity'] = time();

if (empty($_SESSION['user_id']) || (
    !str_contains($_SESSION['access'], 'Survey (RBL)') &&
    !str_contains($_SESSION['access'], 'Survey (Both)')
)) {
    header('Location: ../../login.php');
    exit;
}

$username = $_SESSION['username'];
$vendor   = $_SESSION['vendor'] ?? '';
$isBoth   = str_contains($_SESSION['access'], 'Survey (Both)');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>RBL Survey — Input Page</title>

  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">

  <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../../assets/css/main.css" rel="stylesheet">


  <style>
    /* ── SURVEY THEME (Indigo/Violet) ── */
    :root {
      --sv-primary:   #4f46e5;
      --sv-dark:      #3730a3;
      --sv-light:     #eef2ff;
      --sv-border:    #e0e7ff;
      --sv-muted:     #6b7280;
      --sv-text:      #1e1b4b;
      --sv-success:   #059669;
      --sv-success-bg:#d1fae5;
      --sv-error:     #dc2626;
      --sv-error-bg:  #fee2e2;
      --sv-bg:        #f5f3ff;
    }

    * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
    body { background: var(--sv-bg); font-family: 'Inter', sans-serif; margin: 0; -webkit-font-smoothing: antialiased; }

    /* ══════════════════════════════════════════
       HEADER
    ══════════════════════════════════════════ */
    .sv-header {
      background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
      padding: 14px 20px;
      display: flex; align-items: center;
      gap: 10px;
      box-shadow: 0 4px 20px rgba(79,70,229,.25);
      position: sticky; top: 0; z-index: 100;
    }
    .sv-header-brand { display: flex; align-items: center; gap: 10px; flex: 1; min-width: 0; }
    .sv-header-icon {
      width: 36px; height: 36px; border-radius: 9px; flex-shrink: 0;
      background: rgba(255,255,255,.15);
      display: flex; align-items: center; justify-content: center;
    }
    .sv-header-icon i { font-size: 17px; color: #fff; }
    .sv-header-title { font-size: 15px; font-weight: 700; color: #fff; letter-spacing: -.3px; white-space: nowrap; }
    .sv-header-sub   { font-size: 11px; color: rgba(255,255,255,.7); display: none; }
    .sv-header-user  {
      display: flex; align-items: center; gap: 6px;
      background: rgba(255,255,255,.12); border-radius: 8px;
      padding: 5px 10px; font-size: 12px; color: #fff; font-weight: 500;
      white-space: nowrap; overflow: hidden;
      max-width: 120px; /* truncate long names on mobile */
    }
    .sv-header-user span { overflow: hidden; text-overflow: ellipsis; }
    .sv-header-logout {
      flex-shrink: 0;
      display: flex; align-items: center; gap: 5px;
      background: rgba(255,255,255,.12); border: 1.5px solid rgba(255,255,255,.25);
      border-radius: 8px; padding: 5px 10px;
      font-family: inherit; font-size: 12px; font-weight: 600; color: #fff;
      cursor: pointer; transition: background .2s;
      white-space: nowrap;
    }
    .sv-header-logout .logout-label { display: none; } /* hide text on mobile, show icon only */
    .switch-label { display: none; } /* hide switch label text on mobile */
    .sv-header-logout:active { background: rgba(220,38,38,.45); }
    .sv-header-logout i { font-size: 15px; }

    /* ══════════════════════════════════════════
       MAIN CONTAINER
    ══════════════════════════════════════════ */
    .sv-main {
      max-width: 860px; margin: 0 auto;
      padding: 20px 12px 80px; /* bottom padding for mobile scroll clearance */
    }

    /* ══════════════════════════════════════════
       EMPTY STATE
    ══════════════════════════════════════════ */
    .sv-empty { text-align: center; padding: 60px 20px; }
    .sv-empty-icon {
      width: 64px; height: 64px; border-radius: 18px;
      background: var(--sv-light); display: flex; align-items: center;
      justify-content: center; margin: 0 auto 16px;
    }
    .sv-empty-icon i { font-size: 28px; color: var(--sv-primary); }
    .sv-empty h3 { font-size: 18px; font-weight: 700; color: var(--sv-text); margin-bottom: 8px; }
    .sv-empty p  { font-size: 14px; color: var(--sv-muted); max-width: 280px; margin: 0 auto 20px; }
    .btn-sv-start {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 12px 24px; background: var(--sv-primary); color: #fff;
      border: none; border-radius: 10px; font-family: inherit;
      font-size: 14px; font-weight: 700; cursor: pointer;
    }
    .btn-sv-start:active { background: var(--sv-dark); }

    /* ══════════════════════════════════════════
       SURVEY FORM CARD
    ══════════════════════════════════════════ */
    .sv-card {
      background: #fff; border-radius: 16px;
      box-shadow: 0 4px 24px rgba(79,70,229,.1);
      border: 1px solid var(--sv-border);
      display: none;
    }
    .sv-card-header {
      padding: 16px 18px;
      border-bottom: 1px solid var(--sv-border);
      display: flex; align-items: center; justify-content: space-between;
      gap: 12px;
    }
    .sv-card-title { font-size: 15px; font-weight: 700; color: var(--sv-text); margin: 0; }
    .sv-card-badge {
      flex-shrink: 0;
      display: flex; align-items: center; gap: 5px;
      background: var(--sv-light); color: var(--sv-primary);
      font-size: 11px; font-weight: 600; border-radius: 100px; padding: 4px 10px;
      white-space: nowrap;
    }
    .sv-card-body { padding: 18px; }

    /* ══════════════════════════════════════════
       FORM FIELDS
    ══════════════════════════════════════════ */
    .sv-label {
      display: block; font-size: 11px; font-weight: 700;
      color: var(--sv-muted); text-transform: uppercase; letter-spacing: .6px;
      margin-bottom: 6px;
    }
    .sv-field { margin-bottom: 18px; }

    .sv-input {
      width: 100%; padding: 11px 14px;
      border: 1.5px solid #e5e7eb; border-radius: 9px;
      font-family: inherit; font-size: 16px; /* 16px prevents iOS zoom */
      color: var(--sv-text); background: #fafafa; outline: none;
      transition: border-color .2s;
    }
    .sv-input:focus { border-color: var(--sv-primary); background: #fff; box-shadow: 0 0 0 3px rgba(79,70,229,.1); }
    .sv-input[readonly] { background: #f3f4f6; color: var(--sv-muted); cursor: default; }
    .sv-input.auto-filled { background: var(--sv-light) !important; border-color: var(--sv-primary) !important; color: var(--sv-dark) !important; font-weight: 600; }

    /* ══════════════════════════════════════════
       COMBO (SEARCHABLE DROPDOWN)
    ══════════════════════════════════════════ */
    .sv-combo-wrap { position: relative; }
    .sv-combo-chevron {
      position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
      pointer-events: none; color: var(--sv-muted); transition: transform .2s;
    }
    .sv-combo-chevron.open { transform: translateY(-50%) rotate(180deg); }
    .sv-combo-dropdown {
      display: none; position: absolute; top: calc(100% + 6px); left: 0; right: 0; z-index: 300;
      background: #fff; border: 1.5px solid var(--sv-border);
      border-radius: 10px; max-height: 200px; overflow-y: auto;
      box-shadow: 0 10px 28px rgba(79,70,229,.14);
      -webkit-overflow-scrolling: touch;
    }
    .sv-combo-dropdown.open { display: block; }
    .sv-combo-item {
      padding: 12px 14px; font-size: 14px; cursor: pointer;
      color: var(--sv-text); border-bottom: 1px solid #f3f4f6;
    }
    .sv-combo-item:last-child { border-bottom: none; }
    .sv-combo-item:active, .sv-combo-item.active { background: var(--sv-light); color: var(--sv-primary); }
    .sv-combo-item mark { background: none; color: var(--sv-primary); font-weight: 700; }

    /* Partial Survey badge in boundary dropdown */
    .sv-combo-item.is-partial {
      background: #fdf4ff;
      border-left: 3px solid #a855f7;
      padding-left: 11px;
    }
    .sv-combo-item.is-partial:active { background: #f3e8ff; color: #7e22ce; }
    .sv-combo-partial-badge {
      float: right;
      margin-top: 2px;
      font-size: 9px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      color: #a855f7;
      background: #f3e8ff;
      border: 1px solid #d8b4fe;
      border-radius: 4px;
      padding: 2px 5px;
      line-height: 1.3;
    }

    /* Permit Issue badge in boundary dropdown */
    .sv-combo-item.is-permit-issue {
      background: #fef2f2;
      border-left: 3px solid #dc2626;
      padding-left: 11px;
    }
    .sv-combo-item.is-permit-issue:active { background: #fee2e2; color: #b91c1c; }
    .sv-combo-permit-issue-badge {
      float: right;
      margin-top: 2px;
      margin-left: 4px;
      font-size: 9px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      color: #dc2626;
      background: #fee2e2;
      border: 1px solid #fca5a5;
      border-radius: 4px;
      padding: 2px 5px;
      line-height: 1.3;
    }

    /* NY Schedule badge in boundary dropdown */
    .sv-combo-item.is-ny-schedule {
      background: #fffbeb;
      border-left: 3px solid #d97706;
      padding-left: 11px;
    }
    .sv-combo-item.is-ny-schedule:active { background: #fef3c7; color: #b45309; }
    .sv-combo-ny-schedule-badge {
      float: right;
      margin-top: 2px;
      margin-left: 4px;
      font-size: 9px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      color: #d97706;
      background: #fef3c7;
      border: 1px solid #fcd34d;
      border-radius: 4px;
      padding: 2px 5px;
      line-height: 1.3;
    }
    .sv-combo-empty, .sv-combo-loading {
      padding: 14px; font-size: 13px; color: var(--sv-muted);
      text-align: center; display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .sv-spinner {
      width: 13px; height: 13px; border: 2px solid #e5e7eb;
      border-top-color: var(--sv-primary); border-radius: 50%;
      animation: spin .65s linear infinite; flex-shrink: 0;
      display: inline-block;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* ══════════════════════════════════════════
       TOGGLE BUTTONS
    ══════════════════════════════════════════ */
    .sv-toggle-group {
      display: flex; border-radius: 10px; overflow: hidden;
      border: 1.5px solid #e5e7eb;
    }
    .sv-toggle-btn {
      flex: 1; padding: 12px 10px;
      border: none; background: #fafafa;
      font-family: inherit; font-size: 13px; font-weight: 600;
      color: var(--sv-muted); cursor: pointer;
      transition: background .15s, color .15s;
      display: flex; align-items: center; justify-content: center; gap: 6px;
      border-right: 1.5px solid #e5e7eb;
      -webkit-tap-highlight-color: transparent;
      min-height: 44px; /* iOS tap target minimum */
    }
    .sv-toggle-btn:last-child { border-right: none; }
    .sv-toggle-btn.active-sunny    { background: #f59e0b; color: #fff; }
    .sv-toggle-btn.active-rainy    { background: #3b82f6; color: #fff; }
    .sv-toggle-btn.active-partial  { background: #8b5cf6; color: #fff; }
    .sv-toggle-btn.active-sameday  { background: #059669; color: #fff; }

    /* ══════════════════════════════════════════
       DIVIDER
    ══════════════════════════════════════════ */
    .sv-divider { border: none; border-top: 1px solid var(--sv-border); margin: 20px 0; }

    /* ══════════════════════════════════════════
       SPLIT LAYOUT — 2 cols on tablet+, 1 col mobile
    ══════════════════════════════════════════ */
    .sv-split {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      margin-bottom: 20px;
    }

    /* ══════════════════════════════════════════
       SPLIT PANELS (Splitter / Line rows)
    ══════════════════════════════════════════ */
    .sv-split-panel {
      border: 1.5px solid var(--sv-border); border-radius: 12px;
      padding: 14px;
    }
    .sv-split-panel-title {
      font-size: 12px; font-weight: 700; color: var(--sv-primary);
      display: flex; align-items: center; gap: 7px; margin-bottom: 12px;
    }
    .sv-count-wrap {
      display: flex; align-items: center; gap: 8px; margin-bottom: 12px; flex-wrap: wrap;
    }
    .sv-count-label { font-size: 12px; font-weight: 600; color: var(--sv-muted); white-space: nowrap; }
    .sv-count-input {
      width: 64px; padding: 7px 8px; border: 1.5px solid #e5e7eb;
      border-radius: 8px; font-family: inherit; font-size: 16px; font-weight: 700;
      color: var(--sv-text); text-align: center; outline: none;
    }
    .sv-count-input:focus { border-color: var(--sv-primary); }
    .sv-dyn-row { margin-bottom: 8px; }
    .sv-dyn-label { font-size: 11px; font-weight: 600; color: var(--sv-muted); margin-bottom: 4px; }
    .sv-dyn-select {
      width: 100%; padding: 9px 32px 9px 12px;
      border: 1.5px solid #e5e7eb; border-radius: 8px;
      font-family: inherit; font-size: 16px; color: var(--sv-text);
      background: #fafafa; outline: none; cursor: pointer;
      appearance: none; -webkit-appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%236b7280' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19.5 8.25l-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E");
      background-repeat: no-repeat; background-position: right 10px center; background-size: 14px;
    }
    .sv-dyn-select:focus { border-color: var(--sv-primary); }

    /* ══════════════════════════════════════════
       SUBMIT BUTTON
    ══════════════════════════════════════════ */
    .btn-sv-submit {
      width: 100%; padding: 15px;
      background: linear-gradient(135deg, var(--sv-primary) 0%, #7c3aed 100%);
      border: none; border-radius: 12px; color: #fff;
      font-family: inherit; font-size: 15px; font-weight: 700;
      cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 9px;
      transition: opacity .2s; margin-top: 24px;
      box-shadow: 0 4px 14px rgba(79,70,229,.35);
      min-height: 52px;
    }
    .btn-sv-submit:active { opacity: .85; }
    .btn-sv-submit:disabled { opacity: .45; cursor: not-allowed; }

    /* ══════════════════════════════════════════
       ERROR / SUCCESS BOXES
    ══════════════════════════════════════════ */
    .sv-error-box {
      display: none; align-items: flex-start; gap: 10px;
      background: var(--sv-error-bg); border: 1px solid #fca5a5;
      border-radius: 9px; padding: 12px 14px;
      font-size: 13px; color: var(--sv-error); margin-bottom: 16px; line-height: 1.5;
    }
    .sv-error-box.show { display: flex; }
    .sv-error-box i { margin-top: 1px; flex-shrink: 0; }

    /* field error highlight */
    .sv-field-error .sv-input:not([readonly]):not(.auto-filled),
    .sv-field-error .sv-combo-wrap .sv-input {
      border-color: var(--sv-error) !important;
      background: #fff5f5 !important;
    }
    .sv-field-error .sv-toggle-group {
      border-color: var(--sv-error) !important;
      border-radius: 10px;
      box-shadow: 0 0 0 3px rgba(220,38,38,.12);
    }
    .sv-field-error .sv-camera-wrap {
      border-color: var(--sv-error) !important;
      box-shadow: 0 0 0 3px rgba(220,38,38,.12);
    }
    .sv-field-error .sv-photo-gallery .sv-photo-add-btn {
      border-color: var(--sv-error) !important;
      color: var(--sv-error) !important;
      background: #fff5f5 !important;
    }
    .sv-field-error .sv-location-box {
      border-color: var(--sv-error) !important;
      background: #fff5f5 !important;
      box-shadow: 0 0 0 3px rgba(220,38,38,.12);
    }
    .sv-field-error-label {
      display: none; font-size: 11px; font-weight: 600;
      color: var(--sv-error); margin-top: 6px;
    }
    .sv-field-error .sv-field-error-label { display: block; }
    /* error toast */
    #sv-error-toast {
      position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%) translateY(80px);
      z-index: 99999; background: #1e1b4b; color: #fff;
      border-radius: 14px; padding: 13px 18px;
      font-size: 13px; font-weight: 600; line-height: 1.5;
      box-shadow: 0 8px 32px rgba(0,0,0,.3);
      display: flex; align-items: flex-start; gap: 10px;
      max-width: calc(100vw - 32px); width: max-content;
      transition: transform .3s cubic-bezier(.32,1,.55,1), opacity .3s;
      opacity: 0; pointer-events: none;
    }
    #sv-error-toast.show {
      transform: translateX(-50%) translateY(0);
      opacity: 1; pointer-events: all;
    }
    #sv-error-toast i { font-size: 16px; flex-shrink: 0; color: #fca5a5; margin-top: 1px; }

    /* ══════════════════════════════════════════
       POPUP OVERLAY
    ══════════════════════════════════════════ */
    .sv-overlay {
      position: fixed; inset: 0; z-index: 9999;
      background: rgba(30,27,75,.6); backdrop-filter: blur(4px);
      display: flex; align-items: flex-end; /* bottom sheet on mobile */
      justify-content: center;
      padding: 0;
      opacity: 0; pointer-events: none; transition: opacity .25s ease;
    }
    .sv-overlay.show { opacity: 1; pointer-events: all; }
    #logout-overlay.show { z-index: 100000; }
    .sv-popup {
      position: relative;
      background: #fff;
      border-radius: 24px 24px 0 0; /* bottom sheet style */
      padding: 28px 22px 36px;
      width: 100%; max-width: 100%;
      box-shadow: 0 -8px 40px rgba(30,27,75,.2);
      transform: translateY(24px); transition: transform .28s cubic-bezier(.32,1,.55,1);
      max-height: 92dvh; /* use dynamic viewport height */
      overflow-y: auto; -webkit-overflow-scrolling: touch;
    }
    .sv-overlay.show .sv-popup { transform: translateY(0); }

    /* drag handle indicator */
    .sv-popup::before {
      content: ''; display: block; width: 40px; height: 4px;
      background: #e5e7eb; border-radius: 2px;
      margin: 0 auto 20px;
    }

    .sv-popup-icon {
      width: 48px; height: 48px; border-radius: 14px;
      background: var(--sv-light); display: flex; align-items: center;
      justify-content: center; margin: 0 auto 14px;
    }
    .sv-popup-icon i { font-size: 22px; color: var(--sv-primary); }
    .sv-popup-title { font-size: 17px; font-weight: 800; color: var(--sv-text); text-align: center; margin-bottom: 5px; }
    .sv-popup-sub   { font-size: 13px; color: var(--sv-muted); text-align: center; margin-bottom: 20px; line-height: 1.55; }
    .sv-popup-close {
      position: absolute; top: 12px; right: 12px;
      background: none; border: none; color: var(--sv-muted);
      font-size: 18px; cursor: pointer;
      padding: 6px 8px; border-radius: 8px;
      transition: background .15s, color .15s;
      line-height: 1;
    }
    .sv-popup-close:hover { background: rgba(0,0,0,.06); color: var(--sv-danger); }

    .btn-sv-popup {
      width: 100%; padding: 13px;
      background: var(--sv-primary); border: none; border-radius: 12px;
      color: #fff; font-family: inherit; font-size: 15px; font-weight: 700;
      cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;
      min-height: 50px;
    }
    .btn-sv-popup:active { background: var(--sv-dark); }
    .btn-sv-popup:disabled { opacity: .5; cursor: not-allowed; }

    /* City grid */
    .city-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
      gap: 8px; margin-bottom: 20px;
    }
    .city-btn {
      padding: 10px 8px; border: 1.5px solid #e5e7eb; border-radius: 10px;
      background: #fafafa; font-family: inherit; font-size: 12.5px; font-weight: 600;
      color: var(--sv-muted); cursor: pointer; text-align: center;
      display: flex; align-items: center; justify-content: center; gap: 5px;
      min-height: 44px;
    }
    .city-btn:active { border-color: var(--sv-primary); color: var(--sv-primary); background: var(--sv-light); }
    .city-btn.selected { border-color: var(--sv-primary); background: var(--sv-primary); color: #fff; }
    .city-loading { text-align: center; padding: 20px; color: var(--sv-muted); font-size: 13px;
      display: flex; align-items: center; justify-content: center; gap: 8px; }

    /* ══════════════════════════════════════════
       POPUP COMBOBOX (Surveyor)
    ══════════════════════════════════════════ */
    .sv-popup-field { margin-bottom: 16px; text-align: left; }
    .sv-popup-field label {
      display: block; font-size: 12px; font-weight: 700;
      color: var(--sv-text); margin-bottom: 6px; letter-spacing: .02em;
    }
    .sv-popup-combo-wrap { position: relative; }
    .sv-popup-combo-inp {
      width: 100%; padding: 12px 36px 12px 14px; box-sizing: border-box;
      border: 1.5px solid #e5e7eb; border-radius: 10px;
      font-family: inherit; font-size: 16px; color: var(--sv-text);
      background: #fff; outline: none; transition: border-color .2s;
    }
    .sv-popup-combo-inp:focus { border-color: var(--sv-primary); }
    .sv-popup-combo-inp.filled { border-color: var(--sv-primary); background: var(--sv-light); }
    .sv-popup-combo-chev {
      position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
      color: var(--sv-muted); pointer-events: none; transition: transform .2s; font-size: 16px;
    }
    .sv-popup-combo-chev.open { transform: translateY(-50%) rotate(180deg); }
    .sv-popup-combo-drop {
      position: absolute; top: calc(100% + 4px); left: 0; right: 0; z-index: 200;
      background: #fff; border: 1.5px solid #e5e7eb; border-radius: 10px;
      box-shadow: 0 8px 24px rgba(0,0,0,.1); max-height: 160px; overflow-y: auto;
      display: none; -webkit-overflow-scrolling: touch;
    }
    .sv-popup-combo-drop.open { display: block; }
    .sv-popup-combo-item {
      padding: 12px 14px; font-size: 14px; cursor: pointer;
      border-bottom: 1px solid #f3f4f6;
    }
    .sv-popup-combo-item:last-child { border-bottom: none; }
    .sv-popup-combo-item:active { background: var(--sv-light); color: var(--sv-primary); font-weight: 600; }
    .sv-popup-combo-empty { padding: 14px; font-size: 13px; color: var(--sv-muted); text-align: center; }

    /* ══════════════════════════════════════════
       RAIN MODE — evidence section
    ══════════════════════════════════════════ */
    .sv-rain-banner {
      display: flex; align-items: flex-start; gap: 12px;
      background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
      border: 1.5px solid #93c5fd;
      border-radius: 12px; padding: 14px 16px;
      margin-bottom: 20px;
    }
    .sv-rain-banner-icon {
      width: 40px; height: 40px; border-radius: 11px; flex-shrink: 0;
      background: #3b82f6; display: flex; align-items: center; justify-content: center;
    }
    .sv-rain-banner-icon i { font-size: 20px; color: #fff; }
    .sv-rain-banner-title { font-size: 13px; font-weight: 700; color: #1d4ed8; margin-bottom: 3px; }
    .sv-rain-banner-sub   { font-size: 12px; color: #3b82f6; line-height: 1.5; margin: 0; }

    /* ══════════════════════════════════════════
       RESET LINK
    ══════════════════════════════════════════ */
    .sv-reset-link {
      display: inline-flex; align-items: center; gap: 6px;
      background: none; border: 1.5px dashed #d1d5db;
      border-radius: 8px; padding: 7px 12px;
      font-family: inherit; font-size: 12px; font-weight: 600; color: var(--sv-muted);
      cursor: pointer; min-height: 36px;
    }
    .sv-reset-link:active { border-color: var(--sv-error); color: var(--sv-error); background: var(--sv-error-bg); }

    /* ══════════════════════════════════════════
       PHOTO SOURCE PICKER (bottom sheet)
    ══════════════════════════════════════════ */
    .sv-photo-picker-sheet {
      position: fixed; inset: 0; z-index: 99998;
      background: rgba(30,27,75,.55); backdrop-filter: blur(3px);
      display: flex; align-items: flex-end; justify-content: center;
      opacity: 0; pointer-events: none; transition: opacity .22s ease;
    }
    .sv-photo-picker-sheet.show { opacity: 1; pointer-events: all; }
    .sv-photo-picker-box {
      background: #fff; border-radius: 22px 22px 0 0;
      padding: 20px 18px 32px; width: 100%; max-width: 480px;
      box-shadow: 0 -6px 32px rgba(30,27,75,.18);
      transform: translateY(20px); transition: transform .26s cubic-bezier(.32,1,.55,1);
    }
    .sv-photo-picker-sheet.show .sv-photo-picker-box { transform: translateY(0); }
    .sv-photo-picker-handle {
      width: 40px; height: 4px; background: #e5e7eb; border-radius: 2px;
      margin: 0 auto 18px;
    }
    .sv-photo-picker-title {
      font-size: 14px; font-weight: 700; color: var(--sv-text);
      text-align: center; margin-bottom: 16px;
    }
    .sv-photo-picker-btns { display: flex; gap: 10px; }
    .sv-photo-picker-btn {
      flex: 1; display: flex; flex-direction: column; align-items: center;
      justify-content: center; gap: 8px; padding: 18px 12px;
      border: 2px solid var(--sv-border); border-radius: 14px;
      background: #fafafa; cursor: pointer; font-family: inherit;
      transition: border-color .15s, background .15s;
      -webkit-tap-highlight-color: transparent;
    }
    .sv-photo-picker-btn:active { background: var(--sv-light); border-color: var(--sv-primary); }
    .sv-photo-picker-btn i { font-size: 28px; color: var(--sv-primary); }
    .sv-photo-picker-btn span { font-size: 13px; font-weight: 600; color: var(--sv-text); }
    .sv-photo-picker-btn small { font-size: 11px; color: var(--sv-muted); }
    .sv-photo-picker-cancel {
      width: 100%; margin-top: 10px; padding: 12px;
      border: none; border-radius: 10px; background: #f3f4f6;
      font-family: inherit; font-size: 13px; font-weight: 600;
      color: var(--sv-muted); cursor: pointer;
    }
    .sv-photo-picker-cancel:active { background: #e5e7eb; }

    /* ══════════════════════════════════════════
       CAMERA CAPTURE
    ══════════════════════════════════════════ */
    .sv-camera-wrap {
      border: 1.5px dashed #d1d5db; border-radius: 12px;
      overflow: hidden; background: #f9fafb; position: relative;
    }
    .sv-camera-wrap.has-image { border-color: var(--sv-primary); border-style: solid; }
    .sv-camera-placeholder {
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      gap: 8px; padding: 32px 16px; cursor: pointer;
      color: var(--sv-muted); font-size: 13px; font-weight: 500;
      min-height: 110px;
    }
    .sv-camera-placeholder:active { background: var(--sv-light); color: var(--sv-primary); }
    .sv-camera-placeholder i { font-size: 30px; }
    .sv-camera-preview { width: 100%; display: none; max-height: 200px; object-fit: cover; }
    .sv-camera-preview.show { display: block; }
    .sv-camera-retake {
      position: absolute; bottom: 8px; right: 8px;
      background: rgba(0,0,0,.6); color: #fff; border: none;
      border-radius: 8px; padding: 6px 12px; font-size: 12px; font-weight: 600;
      cursor: pointer; display: none; align-items: center; gap: 5px;
      font-family: inherit;
    }
    .sv-camera-retake.show { display: flex; }

    /* ══════════════════════════════════════════
       LOCATION BOX
    ══════════════════════════════════════════ */
    .sv-location-box {
      border: 1.5px solid #e5e7eb; border-radius: 10px;
      padding: 12px 14px; background: #fafafa;
      display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
    }
    .sv-location-box.captured { border-color: var(--sv-primary); background: var(--sv-light); }
    .sv-location-text { font-size: 12.5px; color: var(--sv-muted); flex: 1; line-height: 1.5; min-width: 120px; }
    .sv-location-text.captured { color: var(--sv-dark); font-weight: 500; }
    .btn-sv-loc {
      flex-shrink: 0; padding: 9px 14px;
      background: var(--sv-primary); color: #fff; border: none;
      border-radius: 8px; font-family: inherit; font-size: 12px; font-weight: 700;
      cursor: pointer; display: flex; align-items: center; gap: 6px;
      white-space: nowrap; min-height: 40px;
    }
    .btn-sv-loc:active { background: var(--sv-dark); }
    .btn-sv-loc:disabled { opacity: .5; cursor: not-allowed; }

    /* ══════════════════════════════════════════
       SECTION TITLE
    ══════════════════════════════════════════ */
    .sv-section-title { font-size: 13px; font-weight: 700; color: var(--sv-text); margin-bottom: 2px; }
    .sv-section-sub   { font-size: 12px; color: var(--sv-muted); margin-bottom: 14px; }

    /* ══════════════════════════════════════════
       MULTI-PHOTO GALLERY
    ══════════════════════════════════════════ */
    .sv-photo-gallery {
      display: flex; flex-direction: column; gap: 10px;
    }
    .sv-photo-list {
      display: flex; flex-direction: column; gap: 8px;
    }
    .sv-photo-item {
      position: relative; border-radius: 10px; overflow: hidden;
      border: 1.5px solid var(--sv-primary); background: #000;
    }
    .sv-photo-item img {
      width: 100%; max-height: 180px; object-fit: cover; display: block;
    }
    .sv-photo-item-actions {
      position: absolute; bottom: 6px; right: 6px;
      display: flex; gap: 5px;
    }
    .sv-photo-item-del {
      background: rgba(220,38,38,.85); color: #fff; border: none;
      border-radius: 7px; padding: 5px 10px; font-size: 11px; font-weight: 700;
      cursor: pointer; font-family: inherit;
      display: flex; align-items: center; gap: 4px;
    }
    .sv-photo-item-del:active { background: #dc2626; }
    .sv-photo-badge {
      position: absolute; top: 6px; left: 6px;
      background: var(--sv-primary); color: #fff;
      font-size: 10px; font-weight: 700; border-radius: 6px;
      padding: 3px 8px; letter-spacing: .3px;
    }
    .sv-photo-add-btn {
      display: flex; align-items: center; justify-content: center; gap: 7px;
      width: 100%; padding: 11px 14px;
      border: 1.5px dashed var(--sv-primary); border-radius: 10px;
      background: var(--sv-light); color: var(--sv-primary);
      font-family: inherit; font-size: 13px; font-weight: 700;
      cursor: pointer; transition: background .15s;
      min-height: 44px;
    }
    .sv-photo-add-btn:active { background: #ddd6fe; }
    .sv-photo-add-btn:disabled { opacity: .45; cursor: not-allowed; border-color: #d1d5db; color: var(--sv-muted); background: #f9fafb; }
    .sv-photo-counter {
      font-size: 11px; color: var(--sv-muted); text-align: center; margin-top: 3px;
    }

    /* ══════════════════════════════════════════
       FAT TABLE
    ══════════════════════════════════════════ */
    .fat-table {
      width: 100%; border-collapse: collapse;
      font-size: 13px; font-family: inherit;
    }
    .fat-table thead tr {
      background: var(--sv-light);
    }
    .fat-table th {
      padding: 10px 10px; text-align: left;
      font-size: 11px; font-weight: 700; color: var(--sv-primary);
      text-transform: uppercase; letter-spacing: .5px;
      border-bottom: 2px solid var(--sv-border);
      white-space: nowrap;
    }
    .fat-table td {
      padding: 7px 6px;
      border-bottom: 1px solid #f3f4f6;
      vertical-align: middle;
    }
    .fat-table tbody tr:last-child td { border-bottom: none; }
    .fat-table tbody tr:nth-child(even) { background: #fafbff; }

    /* FAT ID cell — auto-filled pill */
    .fat-id-cell {
      font-size: 12px; font-weight: 700; color: var(--sv-dark);
      background: var(--sv-light); border: 1.5px solid var(--sv-border);
      border-radius: 7px; padding: 6px 10px; white-space: nowrap;
      min-width: 100px; display: inline-block;
    }
    .fat-id-cell.filled {
      background: var(--sv-light); border-color: var(--sv-primary);
      color: var(--sv-primary);
    }

    /* Selects inside table */
    .fat-select {
      width: 100%; min-width: 80px; padding: 8px 28px 8px 10px;
      border: 1.5px solid #e5e7eb; border-radius: 8px;
      font-family: inherit; font-size: 14px; color: var(--sv-text);
      background: #fafafa; outline: none; cursor: pointer;
      appearance: none; -webkit-appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%236b7280' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19.5 8.25l-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E");
      background-repeat: no-repeat; background-position: right 8px center; background-size: 13px;
    }
    .fat-select:focus { border-color: var(--sv-primary); background-color: #fff; }

    /* HP input inside table */
    .fat-hp-input {
      width: 100%; min-width: 70px; padding: 8px 10px;
      border: 1.5px solid #e5e7eb; border-radius: 8px;
      font-family: inherit; font-size: 14px; color: var(--sv-text);
      background: #fafafa; outline: none; text-align: center;
    }
    .fat-hp-input:focus { border-color: var(--sv-primary); background-color: #fff; }

    /* ══════════════════════════════════════════
       NOT CLEAR DETAIL BOX
    ══════════════════════════════════════════ */
    .notclear-box {
      background: #fffbeb;
      border: 1.5px solid #fde68a;
      border-radius: 12px;
      padding: 16px;
      margin-bottom: 18px;
    }
    .notclear-box-title {
      font-size: 13px; font-weight: 700; color: #92400e;
      display: flex; align-items: center; gap: 7px;
      margin-bottom: 14px;
    }
    /* textarea inherits sv-input, just needs no min-height override */
    textarea.sv-input { height: auto; }

    /* ══════════════════════════════════════════
       DESKTOP OVERRIDES (≥ 600px)
    ══════════════════════════════════════════ */
    @media (min-width: 600px) {
      /* Header */
      .sv-header { padding: 18px 28px; }
      .sv-header-icon { width: 38px; height: 38px; }
      .sv-header-title { font-size: 16px; }
      .sv-header-sub   { display: block; }
      .sv-header-user  { font-size: 13px; max-width: none; padding: 6px 12px; }
      .sv-header-logout .logout-label { display: inline; }
      .sv-header-logout { font-size: 13px; padding: 6px 12px; }
      .switch-label { display: inline; }

      /* Popup — centered modal on desktop */
      .sv-overlay { align-items: center; padding: 20px; }
      .sv-popup {
        border-radius: 20px; padding: 36px 32px;
        max-width: 460px; max-height: 90vh;
      }
      .sv-popup::before { display: none; }

      /* Main */
      .sv-main { padding: 32px 20px 60px; }

      /* Card */
      .sv-card { border-radius: 20px; }
      .sv-card-header { padding: 24px 28px 20px; }
      .sv-card-title { font-size: 17px; }
      .sv-card-body { padding: 28px; }

      /* Inputs */
      .sv-input { font-size: 14px; }
      .sv-popup-combo-inp { font-size: 14px; }
      .sv-dyn-select { font-size: 13.5px; }
      .sv-count-input { font-size: 14px; }

      /* Split */
      .sv-split { gap: 20px; }

      /* Toggle */
      .sv-toggle-btn { padding: 10px 14px; font-size: 13.5px; min-height: auto; }

      /* City grid */
      .city-grid { grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; }
      .city-btn { font-size: 13px; padding: 10px 12px; }

      /* Camera placeholder */
      .sv-camera-placeholder { padding: 28px 16px; min-height: auto; }
    }

    /* ══════════════════════════════════════════
       TABLET+ (≥ 768px)
    ══════════════════════════════════════════ */
    @media (min-width: 768px) {
      .sv-main { padding: 32px 24px 60px; }
    }

    /* ══════════════════════════════════════════
       MOBILE ONLY: stack split to 1 col
    ══════════════════════════════════════════ */
    @media (max-width: 599px) {
      .sv-split { grid-template-columns: 1fr; }
      .sv-card-header { flex-wrap: wrap; gap: 8px; }
      #field-inner-outer { grid-column: 1 / -1; }
    }
    @media (max-width: 480px) {
      /* Stack boundary + project type to 1 col on very small screens */
      .sv-boundary-row { grid-template-columns: 1fr !important; }
    }

    /* ══════════════════════════════════════════
       MOBILE ENHANCEMENTS (≤ 599px)
    ══════════════════════════════════════════ */
    @media (max-width: 599px) {

      /* MAIN — tighter padding */
      .sv-main { padding: 14px 10px 80px; }

      /* EMPTY STATE */
      .sv-empty { padding: 40px 16px; }
      .sv-empty h3 { font-size: 16px; }
      .sv-empty p  { font-size: 13px; }

      /* CARD */
      .sv-card { border-radius: 14px; }
      .sv-card-header { padding: 14px 14px 12px; }
      .sv-card-title  { font-size: 14px; }
      .sv-card-body   { padding: 14px; }

      /* Card header badges wrap nicely */
      .sv-card-header > div:last-child { width: 100%; justify-content: flex-start; }

      /* FIELDS */
      .sv-field { margin-bottom: 14px; }
      .sv-label { font-size: 10.5px; margin-bottom: 5px; }

      /* FAT TABLE — horizontal scroll on mobile */
      .fat-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
      .fat-table { min-width: 420px; }
      .fat-table th, .fat-table td { padding: 8px 7px; font-size: 12px; }
      .fat-id-cell { font-size: 11px; min-width: 80px; padding: 5px 8px; }
      .fat-select { font-size: 14px; padding: 7px 24px 7px 8px; }
      .fat-hp-input { font-size: 14px; padding: 7px 8px; min-width: 60px; }

      /* SPLIT PANEL */
      .sv-split-panel { padding: 12px; }
      .sv-split-panel-title { font-size: 11.5px; margin-bottom: 10px; }
      .sv-count-input { width: 56px; font-size: 15px; }

      /* TOGGLE GROUP */
      .sv-toggle-btn { padding: 10px 6px; font-size: 12px; gap: 4px; }
      .sv-toggle-btn i { font-size: 13px; }

      /* DIVIDER */
      .sv-divider { margin: 14px 0; }

      /* SECTION TITLES */
      .sv-section-title { font-size: 12.5px; }
      .sv-section-sub   { font-size: 11.5px; margin-bottom: 12px; }

      /* PHOTO */
      .sv-photo-item img { max-height: 160px; }
      .sv-photo-add-btn { font-size: 12.5px; padding: 10px 12px; }

      /* LOCATION BOX */
      .sv-location-box { padding: 10px 12px; }
      .sv-location-text { font-size: 12px; }

      /* NOT CLEAR BOX */
      .notclear-box { padding: 13px; }
      .notclear-box-title { font-size: 12.5px; }

      /* SUBMIT BUTTON */
      .btn-sv-submit { font-size: 14px; padding: 13px; min-height: 48px; margin-top: 20px; }

      /* ERROR BOX */
      .sv-error-box { font-size: 12.5px; padding: 10px 12px; }

      /* POPUP */
      .sv-popup { padding: 22px 16px 32px; }
      .sv-popup-title { font-size: 16px; }
      .sv-popup-sub   { font-size: 13px; }

      /* CITY GRID */
      .city-grid { grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px; }
      .city-btn  { font-size: 12px; padding: 9px 10px; }

      /* COMBO DROPDOWN */
      .sv-combo-dropdown { max-height: 220px; }
      .sv-combo-item { padding: 13px 14px; font-size: 14px; }

      /* CARD BADGE */
      .sv-card-badge { font-size: 10.5px; padding: 3px 9px; }

      /* RBL-SPECIFIC: boundary row stacks on mobile */
      .sv-boundary-row { gap: 10px; }
    }

    /* ══════════════════════════════════════════
       EXTRA SMALL (≤ 380px)
    ══════════════════════════════════════════ */
    @media (max-width: 380px) {
      .sv-main { padding: 10px 8px 80px; }
      .sv-card-body { padding: 12px; }
      .sv-card-header { padding: 12px 12px 10px; }
      .sv-toggle-btn { font-size: 11px; padding: 9px 4px; }
      .sv-toggle-btn i { font-size: 12px; }
      .fat-select, .fat-hp-input { font-size: 13.5px; }
      .btn-sv-submit { font-size: 13.5px; }
      .sv-header-title { font-size: 14px; }
      .sv-header-user { max-width: 90px; font-size: 11px; }
      .sv-boundary-row { grid-template-columns: 1fr !important; }
    }
  </style>
</head>

<body class="index-page">

  <!-- ── HEADER ── -->
  <div class="sv-header">
    <div class="sv-header-brand">
      <div class="sv-header-icon"><i class="bi bi-clipboard2-pulse-fill"></i></div>
      <div>
        <div class="sv-header-title">RBL Survey</div>
        <div class="sv-header-sub">Rebuild Longdrop Survey Input Form</div>
      </div>
    </div>
    <div class="sv-header-user">
      <i class="bi bi-person-circle"></i>
      <span><?= htmlspecialchars($username) ?></span>
    </div>
    <?php if ($isBoth): ?>
    <a href="survey_page_b2s.php"
      style="flex-shrink:0;display:flex;align-items:center;gap:5px;
             background:rgba(255,255,255,.15);border:1.5px solid rgba(255,255,255,.3);
             border-radius:8px;padding:5px 10px;
             font-family:inherit;font-size:12px;font-weight:600;color:#fff;
             text-decoration:none;white-space:nowrap;transition:background .2s;"
      onmouseover="this.style.background='rgba(255,255,255,.25)'"
      onmouseout="this.style.background='rgba(255,255,255,.15)'"
      title="Beralih ke B2S Survey">
      <i class="bi bi-arrow-left-right" style="font-size:13px;"></i>
      <span class="switch-label">B2S</span>
    </a>
    <?php endif; ?>
    <button class="sv-header-logout" onclick="confirmLogout()">
      <i class="bi bi-box-arrow-right"></i>
      <span class="logout-label">Logout</span>
    </button>
  </div>


  <!-- ── LOGOUT CONFIRMATION POPUP ── -->
  <div class="sv-overlay" id="logout-overlay">
    <div class="sv-popup" style="max-width:360px;text-align:center;">
      <div class="sv-popup-icon" style="background:#fee2e2;">
        <i class="bi bi-box-arrow-right" style="color:#dc2626;"></i>
      </div>
      <p class="sv-popup-title">Confirm Logout</p>
      <p class="sv-popup-sub">Are you sure you want to logout?<br>Your form progress will be lost.</p>
      <div style="display:flex;gap:10px;">
        <button onclick="document.getElementById('logout-overlay').classList.remove('show')"
          style="flex:1;padding:11px;background:#f3f4f6;border:none;border-radius:10px;font-family:inherit;font-size:14px;font-weight:600;color:#374151;cursor:pointer;">
          Cancel
        </button>
        <button onclick="doLogout()"
          style="flex:1;padding:11px;background:#dc2626;border:none;border-radius:10px;font-family:inherit;font-size:14px;font-weight:700;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;">
          <i class="bi bi-box-arrow-right"></i> Logout
        </button>
      </div>
    </div>
  </div>

  <!-- ── GANTI CITY / SURVEYOR CONFIRMATION POPUP ── -->
  <div class="sv-overlay" id="change-city-overlay">
    <div class="sv-popup" style="max-width:360px;text-align:center;">
      <div class="sv-popup-icon" style="background:#ede9fe;">
        <i class="bi bi-arrow-repeat" style="color:#4f46e5;"></i>
      </div>
      <p class="sv-popup-title">Ganti City / Surveyor?</p>
      <p class="sv-popup-sub">Semua data yang sudah diisi pada form ini akan <strong>direset</strong>.<br>Lanjutkan?</p>
      <div style="display:flex;gap:10px;">
        <button onclick="document.getElementById('change-city-overlay').classList.remove('show')"
          style="flex:1;padding:11px;background:#f3f4f6;border:none;border-radius:10px;font-family:inherit;font-size:14px;font-weight:600;color:#374151;cursor:pointer;">
          Batal
        </button>
        <button onclick="doChangeCity()"
          style="flex:1;padding:11px;background:#4f46e5;border:none;border-radius:10px;font-family:inherit;font-size:14px;font-weight:700;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;">
          <i class="bi bi-arrow-repeat"></i> Ganti Kota
        </button>
      </div>
    </div>
  </div>

  <!-- ── CITY SELECTION POPUP ── -->
  <div class="sv-overlay show" id="city-overlay">
      <div class="sv-popup">
        <button class="sv-popup-close" onclick="confirmLogout()" title="Logout"><i class="bi bi-box-arrow-right"></i></button>
        <div class="sv-popup-icon"><i class="bi bi-geo-alt-fill"></i></div>
        <p class="sv-popup-title">Pilih Kota yang Akan Disurvei</p>
      <p class="sv-popup-sub">Pilih kota yang akan Anda survei hari ini.<br>Hanya kota yang termasuk dalam cakupan vendor Anda yang ditampilkan.</p>

      <div class="sv-error-box" id="city-error">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span id="city-error-text">Gagal memuat daftar kota.</span>
      </div>

      <!-- Surveyor field -->
      <div class="sv-popup-field">
        <label><i class="bi bi-person-badge"></i> Surveyor</label>
        <div class="sv-popup-combo-wrap">
          <input  type="text" id="inp-surveyor" class="sv-popup-combo-inp"
                  placeholder="Search surveyor name…" autocomplete="off"
                  oninput="surveyorCombo.onInput()" onfocus="surveyorCombo.onFocus()"
                  onblur="surveyorCombo.onBlur()">
          <i class="bi bi-chevron-down sv-popup-combo-chev" id="chev-surveyor"></i>
          <div class="sv-popup-combo-drop" id="drop-surveyor"></div>
        </div>
      </div>

      <div id="city-grid-wrap">
        <div class="city-loading"><span class="sv-spinner"></span> Memuat daftar kota...</div>
      </div>

      <button class="btn-sv-popup" id="btn-city-confirm" disabled>
        <i class="bi bi-check-circle-fill"></i>
        <span id="btn-city-label">Confirm City</span>
      </button>

      <?php if ($isBoth): ?>
      <a href="survey_page_b2s.php"
        style="display:flex;align-items:center;justify-content:center;gap:8px;
               margin-top:12px;padding:11px;width:100%;box-sizing:border-box;
               background:#f5f3ff;border:1.5px solid #e0e7ff;border-radius:12px;
               font-family:inherit;font-size:14px;font-weight:600;color:#4f46e5;
               text-decoration:none;transition:background .15s,border-color .15s;"
        onmouseover="this.style.background='#eef2ff';this.style.borderColor='#a5b4fc';"
        onmouseout="this.style.background='#f5f3ff';this.style.borderColor='#e0e7ff';">
        <i class="bi bi-arrow-left-right"></i>
        Beralih ke B2S Survey
      </a>
      <?php endif; ?>

    </div>
  </div>

  <!-- ── MAIN ── -->
  <div class="sv-main">

    <!-- Empty placeholder (shown before city confirmed) -->
    <div class="sv-empty" id="sv-empty">
      <div class="sv-empty-icon"><i class="bi bi-clipboard2-pulse"></i></div>
      <h3>RBL Survey Form</h3>
      <p>Silakan pilih kota terlebih dahulu untuk mulai mengisi survei.</p>
    </div>

    <!-- Survey Card (shown after city selected) -->
    <div class="sv-card" id="sv-card">
      <div class="sv-card-header">
        <div>
          <p class="sv-card-title">Survey Form</p>
          <p style="font-size:12px;color:var(--sv-muted);margin:3px 0 0;">Pastikan seluruh kolom diisi dengan benar sebelum mengirimkan survei.</p>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
          <div class="sv-card-badge">
            <i class="bi bi-geo-alt-fill"></i>
            <span id="badge-city">—</span>
          </div>
          <div class="sv-card-badge" style="background:#ede9fe;color:#5b21b6;border-color:#ddd6fe;">
            <i class="bi bi-person-badge-fill"></i>
            <span id="badge-surveyor">—</span>
          </div>
          <button onclick="openChangeCityPopup()" title="Ganti City / Surveyor"
            style="display:flex;align-items:center;gap:5px;padding:6px 11px;border-radius:8px;
                   border:1.5px solid #e0e7ff;background:#f5f3ff;cursor:pointer;
                   font-family:inherit;font-size:11px;font-weight:600;color:#4f46e5;
                   white-space:nowrap;transition:background .15s,border-color .15s;"
            onmouseover="this.style.background='#eef2ff';this.style.borderColor='#a5b4fc';"
            onmouseout="this.style.background='#f5f3ff';this.style.borderColor='#e0e7ff';">
            <i class="bi bi-arrow-repeat" style="font-size:13px;"></i>
            Ganti Kota
          </button>
        </div>
      </div>

      <div class="sv-card-body">

        <div class="sv-error-box" id="form-error">
          <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;"></i>
          <span id="form-error-text">Silakan lengkapi seluruh kolom yang wajib diisi.</span>
        </div>

        <!-- ── BOUNDARY NAME + PROJECT TYPE (sejajar / side-by-side) ── -->
        <div class="sv-field">
          <div class="sv-boundary-row" style="display:grid;grid-template-columns:1fr 140px;gap:12px;align-items:end;">

            <!-- Boundary Name -->
            <div id="field-boundary">
              <label class="sv-label">Boundary Name</label>
              <div class="sv-combo-wrap" id="wrap-boundary">
                <input id="inp-boundary" type="text" class="sv-input" placeholder="Search boundary…" autocomplete="off">
                <div class="sv-combo-chevron" id="chev-boundary">
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                  </svg>
                </div>
                <div class="sv-combo-dropdown" id="drop-boundary"></div>
              </div>
              <span class="sv-field-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib diisi</span>
            </div>

            <!-- Project Type — always visible, sejajar dengan Boundary Name -->
            <div id="field-inner-outer">
              <label class="sv-label" style="white-space:nowrap;">Project Type</label>
              <select id="sel-inner-outer" class="sv-input"
                style="padding:11px 12px;cursor:pointer;opacity:.45;pointer-events:none;"
                onchange="onInnerOuterChange(this.value)">
                <option value="">— Pilih —</option>
                <option value="inner">Inner</option>
                <option value="outer">Outer</option>
              </select>
            </div>

          </div>
          <!-- Lock badge (non-duplicate) & Helper text (duplicate) — keduanya di luar grid agar tidak geser layout -->
          <div id="project-type-lock-badge" style="display:none;margin-top:7px;font-size:11.5px;
               color:#059669;line-height:1.5;">
            <i class="bi bi-lock-fill" style="font-size:10px;margin-right:4px;"></i>
            <span id="project-type-lock-text"></span>
          </div>
          <div id="inner-outer-hint" style="display:none;margin-top:7px;font-size:11.5px;color:var(--sv-muted);line-height:1.5;">
            <span id="inner-outer-hint-text"></span>
          </div>
        </div>

        <!-- ── PERMIT ID ── -->
        <div class="sv-field" id="field-permit-id">
          <label class="sv-label">Permit ID</label>
          <div id="permitid-single-wrap" style="display:none;">
            <input id="inp-permitid-single" type="text" class="sv-input auto-filled" readonly>
          </div>
          <div id="permitid-multi-wrap" style="display:none;">
            <div class="sv-combo-wrap" id="wrap-permitid">
              <input id="inp-permitid" type="text" class="sv-input" placeholder="Select Permit ID…" autocomplete="off">
              <div class="sv-combo-chevron" id="chev-permitid">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                </svg>
              </div>
              <div class="sv-combo-dropdown" id="drop-permitid"></div>
            </div>
          </div>
          <span class="sv-field-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib diisi</span>
          <div id="permitid-placeholder" style="color:var(--sv-muted);font-size:13px;padding:10px 0;">
            Pilih FDT ID terlebih dahulu.
          </div>
        </div>

        <!-- ── FDT ID ── -->
        <div class="sv-field" id="field-fdt">
          <label class="sv-label">FDT ID</label>
          <div id="fdt-single-wrap" style="display:none;">
            <input id="inp-fdt-single" type="text" class="sv-input auto-filled" readonly>
          </div>
          <div id="fdt-multi-wrap" style="display:none;">
            <div class="sv-combo-wrap" id="wrap-fdt">
              <input id="inp-fdt" type="text" class="sv-input" placeholder="Select FDT ID…" autocomplete="off">
              <div class="sv-combo-chevron" id="chev-fdt">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                </svg>
              </div>
              <div class="sv-combo-dropdown" id="drop-fdt"></div>
            </div>
          </div>
          <span class="sv-field-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib diisi</span>
          <div id="fdt-placeholder" style="color:var(--sv-muted);font-size:13px;padding:10px 0;">
            Isi Boundary Name terlebih dahulu.
          </div>
        </div>

        <!-- ── WEATHER ── -->
        <div class="sv-field" id="field-weather">
          <label class="sv-label">Bagaimana cuaca hari ini?</label>
          <div class="sv-toggle-group">
            <button class="sv-toggle-btn" id="btn-sunny" onclick="setWeather('Sunny')">
              ☀️ Cerah
            </button>
            <button class="sv-toggle-btn" id="btn-rainy" onclick="handleRainyClick()">
              🌧️ Hujan
            </button>
          </div>
          <span class="sv-field-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib dipilih</span>
          <div id="rainy-locked-note" style="display:none;margin-top:7px;font-size:12px;color:#b45309;
               background:#fffbeb;border:1.5px solid #fcd34d;border-radius:8px;padding:8px 12px;
               display:none;align-items:center;gap:7px;">
            <i class="bi bi-clock" style="flex-shrink:0;"></i>
            <span>Pilihan <strong>Hujan</strong> hanya dapat dipilih setelah pukul 16:00.</span>
          </div>
        </div>

        <!-- ── PERMIT CLEAR QUESTION (tampil jika boundary partial + permit lama = Not Clear) ── -->
        <div class="sv-field" id="field-permit-clear" style="display:none;">
          <div style="background:#fffbeb;border:1.5px solid #fcd34d;border-radius:10px;padding:14px 16px;margin-bottom:14px;display:flex;align-items:flex-start;gap:10px;">
            <i class="bi bi-exclamation-triangle-fill" style="color:#d97706;font-size:16px;flex-shrink:0;margin-top:1px;"></i>
            <div>
              <p style="font-size:13px;font-weight:700;color:#92400e;margin:0 0 2px;">Area ini sebelumnya Not Clear</p>
              <p style="font-size:12px;color:#b45309;margin:0;line-height:1.5;">Permit pada kunjungan sebelumnya belum clear. Apakah permit sudah clear sekarang?</p>
            </div>
          </div>
          <label class="sv-label">Apakah permit sudah selesai?</label>
          <div class="sv-toggle-group">
            <button class="sv-toggle-btn" id="btn-permit-now-yes" onclick="setPermitNowClear('Yes')">
              ✅ Ya, Sudah Selesai
            </button>
            <button class="sv-toggle-btn" id="btn-permit-now-no" onclick="setPermitNowClear('No')">
              ❌ Tidak, Belum Selesai
            </button>
          </div>
        </div>

        <hr class="sv-divider" id="sv-divider-top-fat">

        <!-- ── FAT DETAILS (TABLE) ── -->
        <div id="fat-section-wrap">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
          <div>
            <p style="font-size:13px;font-weight:700;color:var(--sv-text);margin-bottom:2px;">FAT Details</p>
            <p style="font-size:12px;color:var(--sv-muted);margin:0;">Isi data per FAT. Tekan <strong>+ Add Row</strong> untuk menambah baris.</p>
          </div>
          <button type="button" id="btn-add-fat-row" onclick="addFatRow()"
            style="display:inline-flex;align-items:center;gap:6px;
                   padding:8px 14px;background:var(--sv-light);border:1.5px solid var(--sv-border);
                   border-radius:9px;font-family:inherit;font-size:13px;font-weight:700;
                   color:var(--sv-primary);cursor:pointer;white-space:nowrap;transition:background .15s;">
            <i class="bi bi-plus-circle-fill"></i> Add Row
          </button>
        </div>

        <!-- hidden input tetap ada agar collectFatRows / restoreState tetap bisa baca cnt-fat -->
        <input type="hidden" id="cnt-fat" value="0">

        <div id="fat-table-wrap" style="overflow-x:auto;margin-bottom:4px;">
          <table class="fat-table" id="fat-table">
            <thead>
              <tr>
                <th>FAT ID</th>
                <th>Splitter</th>
                <th>Line</th>
                <th>HP Survey</th>
                <th style="width:36px;"></th>
              </tr>
            </thead>
            <tbody id="fat-tbody"></tbody>
          </table>
        </div>

        <!-- ── HP ESTIMATE (auto-sum dari kolom HP FAT) ── -->
        <div class="sv-field" style="margin-top:14px;">
          <label class="sv-label">HP Estimate <span style="font-size:10px;color:var(--sv-muted);font-weight:500;text-transform:none;letter-spacing:0;">(akumulasi dari tabel FAT)</span></label>
          <input type="number" id="inp-hp" class="sv-input auto-filled" readonly
                 placeholder="Terisi otomatis setelah mengisi HP di tabel…">
        </div>
        <span class="sv-field-error-label" id="fat-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib: tambah minimal 1 baris FAT dan isi semua kolom</span>
        </div><!-- /fat-section-wrap -->

        <!-- ── PLAN SURVEY (tampil jika boundary bukan Partial Survey) ── -->
        <div class="sv-field" id="field-plan-survey">
          <label class="sv-label">Apakah seluruh FAT sudah selesai disurvei?</label>
          <div class="sv-toggle-group">
            <button class="sv-toggle-btn" id="btn-partial"  onclick="setPlan('Partial')">
              ⚡ Tidak, Survei Partial
            </button>
            <button class="sv-toggle-btn" id="btn-sameday" onclick="setPlan('Same Day')">
              ✅ Ya, Survei Selesai
            </button>
          </div>
        </div>

        <!-- ── REMARK PARTIAL (muncul jika plan = Partial) ── -->
        <div class="sv-field" id="field-remark-partial" style="display:none;">
          <label class="sv-label">Kenapa Area ini Partial Survei? <span style="color:var(--sv-error);">*</span></label>
          <textarea id="inp-remark-partial" class="sv-input" rows="3"
            style="resize:vertical;min-height:80px;font-size:14px;line-height:1.5;"
            placeholder="Jelaskan alasan survei partial…"
            oninput="validateForm()"></textarea>
        </div>

        <!-- ── AREA DONE (tampil jika boundary = Partial Survey, permit bukan Not Clear) ── -->
        <div class="sv-field" id="field-area-done" style="display:none;">
          <label class="sv-label">Apakah seluruh FAT sudah selesai disurvei?</label>
          <div class="sv-toggle-group">
            <button class="sv-toggle-btn" id="btn-area-yes" onclick="setAreaDone('Yes')">
              ✅ Ya, Survei Selesai
            </button>
            <button class="sv-toggle-btn" id="btn-area-no" onclick="setAreaDone('No')">
              ❌ Tidak, Survei Partial
            </button>
          </div>
        </div>

        <!-- ── REMARK PARTIAL AREA DONE (muncul jika area_done = No) ── -->
        <div class="sv-field" id="field-remark-area-no" style="display:none;">
          <label class="sv-label">Kenapa Area ini Partial Survei? <span style="color:var(--sv-error);">*</span></label>
          <textarea id="inp-remark-area-no" class="sv-input" rows="3"
            style="resize:vertical;min-height:80px;font-size:14px;line-height:1.5;"
            placeholder="Jelaskan alasan survei partial…"
            oninput="validateForm()"></textarea>
        </div>

        <div id="photo-section-wrap">
        <hr class="sv-divider">
        <div style="margin-bottom:16px;">
          <p class="sv-section-title">Upload Photo Documentation</p>
          <p class="sv-section-sub">Tap tombol untuk mengambil foto. Minimal 1 foto per field wajib diisi. Bisa tambah lebih dari 1.</p>
        </div>

        <div class="sv-split">
          <!-- FAT Images -->
          <div class="sv-field" style="margin-bottom:0;">
            <label class="sv-label"><i class="bi bi-camera-fill"></i> Foto FAT <span style="color:var(--sv-error);font-size:10px;">*min 1</span></label>
            <div class="sv-photo-gallery" id="gallery-fat">
              <div class="sv-photo-list" id="list-fat"></div>
              <button class="sv-photo-add-btn" id="btn-add-fat" onclick="addPhoto('fat')">
                <i class="bi bi-plus-circle-fill"></i> Tambah Foto FAT
              </button>
              <div class="sv-photo-counter" id="counter-fat">0 foto</div>
            </div>
          </div>
          <!-- Selfie Images -->
          <div class="sv-field" style="margin-bottom:0;">
            <label class="sv-label"><i class="bi bi-person-bounding-box"></i> Foto Selfie <span style="color:var(--sv-error);font-size:10px;">*min 1</span></label>
            <div class="sv-photo-gallery" id="gallery-selfie">
              <div class="sv-photo-list" id="list-selfie"></div>
              <button class="sv-photo-add-btn" id="btn-add-selfie" onclick="addPhoto('selfie')">
                <i class="bi bi-plus-circle-fill"></i> Tambah Selfie
              </button>
              <div class="sv-photo-counter" id="counter-selfie">0 foto</div>
            </div>
          </div>
        </div>

        <!-- Hidden file inputs: *-cam = kamera langsung, *-gallery = dari galeri -->
        <input type="file" id="cam-fat"         accept="image/*" capture="environment" style="display:none" onchange="onPhotoCapture(this,'fat')">
        <input type="file" id="file-fat"     accept="image/*"                       style="display:none" onchange="onPhotoCapture(this,'fat')">
        <input type="file" id="cam-selfie"      accept="image/*" capture="user"        style="display:none" onchange="onPhotoCapture(this,'selfie')">
        <input type="file" id="file-selfie"  accept="image/*"                       style="display:none" onchange="onPhotoCapture(this,'selfie')">
        <span class="sv-field-error-label" id="photo-fat-error-label" style="margin-bottom:6px;"><i class="bi bi-exclamation-circle-fill"></i> Wajib: minimal 1 foto FAT</span>
        <span class="sv-field-error-label" id="photo-selfie-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib: minimal 1 foto Selfie</span>
        </div><!-- /photo-section-wrap -->

        <div id="permit-section-wrap">
        <hr class="sv-divider">

        <!-- ── PERMIT ── -->
        <div class="sv-field">
          <label class="sv-label">Permit</label>
          <div class="sv-toggle-group">
            <button class="sv-toggle-btn" id="btn-permit-clear"     onclick="setPermit('Clear')">
              ✅ Clear
            </button>
            <button class="sv-toggle-btn" id="btn-permit-notclear"  onclick="setPermit('Not Clear')">
              ⚠️ Not Clear
            </button>
          </div>
        </div>

        <!-- ── NOT CLEAR DETAIL (muncul jika Permit = Not Clear) ── -->
        <div id="notclear-detail" style="display:none;">
          <div class="notclear-box">
            <div class="notclear-box-title">
              <i class="bi bi-exclamation-triangle-fill" style="color:#d97706;"></i>
              Detail Kendala Permit
            </div>

            <!-- Reason (mandatory) -->
            <div class="sv-field" style="margin-bottom:14px;">
              <label class="sv-label">Apa kendala permit tersebut? <span style="color:var(--sv-error);">*</span></label>
              <textarea id="inp-notclear-reason" class="sv-input" rows="3"
                style="resize:vertical;min-height:80px;font-size:14px;line-height:1.5;"
                placeholder="Jelaskan alasan permit tidak clear…"
                oninput="validateForm()"></textarea>
            </div>

            <!-- Nama Warga (mandatory) -->
            <div class="sv-field" style="margin-bottom:14px;">
              <label class="sv-label">Siapa PIC terkait?<span style="color:var(--sv-error);">*</span></label>
              <input type="text" id="inp-notclear-nama" class="sv-input"
                placeholder="Nama warga terkait…"
                oninput="validateForm()">
            </div>

            <!-- No HP (optional) -->
            <div class="sv-field" style="margin-bottom:14px;">
              <label class="sv-label">Nomor HP PIC terkait (Optional) <span style="font-size:10px;color:var(--sv-muted);font-weight:400;text-transform:none;letter-spacing:0;">(opsional)</span></label>
              <input type="tel" id="inp-notclear-nohp" class="sv-input"
                placeholder="Nomor HP warga…">
            </div>

            <!-- Foto KTP (optional) -->
            <div class="sv-field" style="margin-bottom:4px;">
              <label class="sv-label">Silakan upload foto KTP PIC terkait. (Optional) <span style="font-size:10px;color:var(--sv-muted);font-weight:400;text-transform:none;letter-spacing:0;">(opsional)</span></label>
              <div class="sv-camera-wrap" id="wrap-ktp">
                <div class="sv-camera-placeholder" id="ph-ktp" onclick="openPhotoPicker('ktp')">
                  <i class="bi bi-credit-card-2-front"></i>
                  <span>Tap untuk foto KTP</span>
                </div>
                <img id="prev-ktp" class="sv-camera-preview" alt="Foto KTP">
                <button class="sv-camera-retake" id="retake-ktp"
                  onclick="openPhotoPicker('ktp')">
                  <i class="bi bi-arrow-repeat"></i> Ulangi
                </button>
              </div>
              <input type="file" id="cam-ktp"     accept="image/*" capture="environment" style="display:none" onchange="onKtpCapture(this)">
              <input type="file" id="file-ktp" accept="image/*"                       style="display:none" onchange="onKtpCapture(this)">
            </div>
          </div>
        </div>
        </div><!-- /permit-section-wrap -->

        <!-- ── LOCATION ── -->
        <div class="sv-field" id="location-section-wrap">
          <label class="sv-label"><i class="bi bi-geo-alt-fill"></i> Location</label>
          <div style="margin-bottom:16px;">            
            <p>Silakan izinkan akses lokasi website terlebih dahulu.</p>
          </div>
          <div class="sv-location-box" id="location-box">
            <i class="bi bi-geo-alt" style="font-size:20px;color:var(--sv-primary);flex-shrink:0;"></i>
            <span class="sv-location-text" id="location-text">Lokasi belum terdeteksi.</span>
            <button class="btn-sv-loc" id="btn-location" onclick="captureLocation()">
              <i class="bi bi-crosshair"></i> Ambil Lokasi
            </button>
          </div>
          <span class="sv-field-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib: ambil lokasi terlebih dahulu</span>
        </div>

        <!-- ══════════════════════════════════════════
             RAIN MODE SECTION
             Ditampilkan HANYA jika weather = Rainy
             Menggantikan semua section di bawah (FAT, HP, permit, foto, BAK)
        ══════════════════════════════════════════ -->
        <div id="rain-mode-section" style="display:none;">
          <hr class="sv-divider">
          <div class="sv-rain-banner">
            <div class="sv-rain-banner-icon">
              <i class="bi bi-cloud-rain-fill"></i>
            </div>
            <div>
              <p class="sv-rain-banner-title">Mode Hujan — Survey Ditunda</p>
              <p class="sv-rain-banner-sub">Silakan ambil foto bukti hujan dan pastikan lokasi sudah tercapture.</p>
            </div>
          </div>

          <!-- Evidence Photo (wajib, minimal 1) -->
          <div class="sv-field">
            <label class="sv-label">
              <i class="bi bi-camera-fill"></i> Foto Bukti
              <span style="color:var(--sv-error);font-size:10px;">*wajib, min 1 foto</span>
            </label>
            <p style="font-size:12px;color:var(--sv-muted);margin-bottom:10px;">Ambil foto yang membuktikan kondisi hujan di lokasi survei saat ini.</p>
            <div class="sv-photo-gallery" id="gallery-evidence">
              <div class="sv-photo-list" id="list-evidence"></div>
              <button class="sv-photo-add-btn" id="btn-add-evidence" onclick="addEvidencePhoto()">
                <i class="bi bi-plus-circle-fill"></i> Tambah Foto Bukti
              </button>
              <div class="sv-photo-counter" id="counter-evidence">0 foto</div>
            </div>
            <input type="file" id="cam-evidence"     accept="image/*" capture="environment" style="display:none" onchange="onEvidencePhotoCapture(this)">
            <input type="file" id="file-evidence" accept="image/*"                       style="display:none" onchange="onEvidencePhotoCapture(this)">
          </div>

          <!-- Location (wajib) -->
          <div class="sv-field" id="rain-location-section">
            <label class="sv-label"><i class="bi bi-geo-alt-fill"></i> Location <span style="color:var(--sv-error);font-size:10px;">*wajib</span></label>
            <div style="margin-bottom:10px;">
              <p style="font-size:12px;color:var(--sv-muted);">Izinkan akses lokasi untuk mencatat posisi saat submit.</p>
            </div>
            <div class="sv-location-box" id="rain-location-box">
              <i class="bi bi-geo-alt" style="font-size:20px;color:var(--sv-primary);flex-shrink:0;"></i>
              <span class="sv-location-text" id="rain-location-text">Lokasi belum tercapture.</span>
              <button class="btn-sv-loc" id="btn-rain-location" onclick="captureRainLocation()">
                <i class="bi bi-crosshair"></i> Ambil Lokasi
              </button>
            </div>
          </div>

        </div><!-- /rain-mode-section -->

        <!-- ── NEED NEW BAK ── -->
        <div class="sv-field" id="bak-section-wrap">
          <label class="sv-label">Apakah area ini butuh BAK baru?</label>
          <div class="sv-toggle-group">
            <button class="sv-toggle-btn" id="btn-bak-n" onclick="setBak('N')">
              Tidak
            </button>
            <button class="sv-toggle-btn" id="btn-bak-y" onclick="setBak('Y')">
              Ya
            </button>
          </div>
          <span class="sv-field-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib dipilih</span>
        </div>

        <!-- ── SUBMIT ── -->
        <button class="btn-sv-submit" id="btn-submit" onclick="submitSurvey()">
          <i class="bi bi-send-fill"></i> Submit Survey
        </button>

      </div>
    </div>

  </div><!-- /sv-main -->
  <!-- Error toast -->
  <div id="sv-error-toast">
    <i class="bi bi-exclamation-circle-fill"></i>
    <span id="sv-error-toast-text">Ada field yang belum diisi</span>
  </div>


  <script>
    /* ─────────────────────────────────────────────────────────────
       STATE
    ───────────────────────────────────────────────────────────── */
    const VENDOR   = <?= json_encode($vendor) ?>;
    const USERNAME = <?= json_encode($username) ?>;

    // ── STATE ────────────────────────────────────────────────────
    let selectedCity      = null;
    let selectedSurveyor  = null;
    let selectedBoundary  = null;
    let selectedFdt      = null;
    let fdtEmpty         = false; // true jika master tidak punya FDT untuk boundary ini → FDT opsional (disimpan NULL)
    let selectedPermitId = null;
    let selectedWeather  = null;
    let selectedPlan     = null;
    let selectedPermit   = null;
    let selectedBak      = null;
    let capturedLat      = null;
    let capturedLng      = null;
    let capturedAcc      = null;
    let currentBoundaryIsPartial = false;
    let selectedAreaDone = null;

    // State untuk flow partial permit Not Clear
    let existingSurveyId    = null;
    let existingPermit      = null;
    let partialNotClearMode = false;
    let permitNowClear      = null;

    // ── RBL-SPECIFIC STATE ───────────────────────────────────────
    // boundaryDuplicateMap: { boundaryName → true/false }
    let _boundaryDuplicateMap = {};
    // selectedProjectType: 'inner' | 'outer' | null
    // null = boundary tidak duplicate → selalu inner (ld_summary_rbl)
    let selectedProjectType = null;
    // Flag apakah project type boundary yang dipilih adalah duplicate (bisa diubah manual)
    let _projectTypeDuplicate = false;

    // Multi-photo arrays
    let imgFatList     = [];
    let imgSelfieList  = [];

    // Rain mode state
    let rainImgList     = [];
    let rainCapturedLat = null;
    let rainCapturedLng = null;
    let rainCapturedAcc = null;

    // ambil foto FAT pertama
    function imgFatB64()    { return imgFatList[0]    || null; }
    // ambil foto selfie pertama
    function imgSelfieB64() { return imgSelfieList[0] || null; }

    // ── SESSION STORAGE KEY ──────────────────────────────────────
    const SS_KEY = 'sv_rbl_state';

    // simpan semua state form ke sessionStorage
    function saveState() {
      try {
        const state = {
          selectedCity, selectedSurveyor, selectedBoundary, selectedFdt, fdtEmpty, selectedPermitId,
          selectedWeather, selectedPlan, selectedPermit, selectedBak,
          capturedLat, capturedLng, capturedAcc,
          currentBoundaryIsPartial, selectedAreaDone,
          existingSurveyId, existingPermit, partialNotClearMode, permitNowClear,
          selectedProjectType,
          _wasProjectTypeDuplicate: _projectTypeDuplicate,
          imgFatList, imgSelfieList, imgKtpB64,
          hp: document.getElementById('inp-hp')?.value || '',
          notclearReason: document.getElementById('inp-notclear-reason')?.value || '',
          notclearNama:   document.getElementById('inp-notclear-nama')?.value   || '',
          notclearNohp:   document.getElementById('inp-notclear-nohp')?.value   || '',
          remarkPartial:  document.getElementById('inp-remark-partial')?.value  || '',
          remarkAreaNo:   document.getElementById('inp-remark-area-no')?.value  || '',
          cntFat:   document.getElementById('cnt-fat')?.value || '',
          fatRows:  collectFatRows(),
          /* backward-compat legacy keys */
          cntSplitter: document.getElementById('cnt-fat')?.value || '',
          cntLine:     document.getElementById('cnt-fat')?.value || '',
          splitters: collectSplitters(),
          lines:     collectLines(),
        };
        sessionStorage.setItem(SS_KEY, JSON.stringify(state));
      } catch(e) { /* storage full / unavailable */ }
    }

    // kumpulin data semua baris FAT dari tabel
    function collectFatRows() {
      const cnt = parseInt(document.getElementById('cnt-fat')?.value) || 0;
      const arr = [];
      for (let i = 1; i <= cnt; i++) {
        arr.push({
          fat_id:   document.getElementById(`fat-id-${i}`)?.textContent || '',
          splitter: document.getElementById(`fat-splitter-${i}`)?.value || '',
          line:     document.getElementById(`fat-line-${i}`)?.value     || '',
          hp:       parseInt(document.getElementById(`fat-hp-${i}`)?.value) || 0,
        });
      }
      return arr;
    }

    /* Backward-compat: old collect helpers used in saveState / submit */
    function collectSplitters() {
      return collectFatRows().map(r => r.splitter);
    }
    // kumpulin data kolom line dari tabel FAT
    function collectLines() {
      return collectFatRows().map(r => r.line);
    }

    // balikin state form yang tersimpan
    function restoreState() {
      try {
        const raw = sessionStorage.getItem(SS_KEY);
        if (!raw) return false;
        const s = JSON.parse(raw);

        selectedCity     = s.selectedCity     || null;
        selectedSurveyor = s.selectedSurveyor || null;
        selectedBoundary = s.selectedBoundary || null;
        selectedFdt      = s.selectedFdt      || null;
        fdtEmpty         = !!s.fdtEmpty;
        selectedPermitId = s.selectedPermitId || null;
        selectedWeather  = s.selectedWeather  || null;
        selectedPlan     = s.selectedPlan     || null;
        selectedPermit   = s.selectedPermit   || null;
        selectedBak      = s.selectedBak      || null;
        capturedLat      = s.capturedLat      || null;
        capturedLng      = s.capturedLng      || null;
        capturedAcc      = s.capturedAcc      || null;
        currentBoundaryIsPartial = s.currentBoundaryIsPartial || false;
        selectedAreaDone = s.selectedAreaDone || null;
        existingSurveyId    = s.existingSurveyId    || null;
        existingPermit      = s.existingPermit      || null;
        partialNotClearMode = s.partialNotClearMode || false;
        permitNowClear      = s.permitNowClear      || null;
        selectedProjectType = s.selectedProjectType || null;
        imgFatList       = s.imgFatList       || (s.imgFatB64    ? [s.imgFatB64]    : []);
        imgSelfieList    = s.imgSelfieList    || (s.imgSelfieB64 ? [s.imgSelfieB64] : []);

        if (!selectedCity) return false;

        // Restore UI
        document.getElementById('badge-city').textContent      = selectedCity;
        document.getElementById('badge-surveyor').textContent  = selectedSurveyor || '—';
        document.getElementById('sv-empty').style.display      = 'none';
        document.getElementById('sv-card').style.display       = 'block';
        document.getElementById('city-overlay').classList.remove('show');

        if (selectedSurveyor) {
          const inp = document.getElementById('inp-surveyor');
          if (inp) { inp.value = selectedSurveyor; inp.classList.add('filled'); }
        }

        if (s.hp) document.getElementById('inp-hp').value = s.hp;

        // Remark partial
        if (s.remarkPartial) {
          const el = document.getElementById('inp-remark-partial');
          if (el) el.value = s.remarkPartial;
        }
        if (s.remarkAreaNo) {
          const el = document.getElementById('inp-remark-area-no');
          if (el) el.value = s.remarkAreaNo;
        }

        // Boundary
        if (selectedBoundary) {
          document.getElementById('inp-boundary').value = selectedBoundary;
        }

        // Project Type — restore visual state (lock atau manual)
        if (selectedProjectType) {
          const ioSel = document.getElementById('sel-inner-outer');
          const ioHint = document.getElementById('inner-outer-hint');
          const lockBadge = document.getElementById('project-type-lock-badge');
          const lockBadgeText = document.getElementById('project-type-lock-text');
          ioSel.value = selectedProjectType;
          // Periksa apakah boundary duplicate dari map (bisa kosong saat restore, akan di-reload)
          // Gunakan flag yang disimpan di state
          const wasDuplicate = s._wasProjectTypeDuplicate || false;
          if (wasDuplicate) {
            // Duplicate → bisa diubah, tampilkan hint
            ioSel.disabled = false;
            ioSel.style.opacity = '1';
            ioSel.style.pointerEvents = '';
            ioSel.style.cursor = 'pointer';
            ioSel.style.background = '#fafafa';
            ioSel.style.fontWeight = '';
            ioSel.style.color = '';
            ioSel.style.borderColor = '';
            if (lockBadge) lockBadge.style.display = 'none';
            if (ioHint) ioHint.style.display = '';
          } else {
            // Non-duplicate → lock
            ioSel.disabled = true;
            ioSel.style.opacity = '1';
            ioSel.style.pointerEvents = 'none';
            ioSel.style.cursor = 'default';
            ioSel.style.background = selectedProjectType === 'inner' ? '#eef2ff' : '#f0fdf4';
            ioSel.style.color = selectedProjectType === 'inner' ? '#4f46e5' : '#059669';
            ioSel.style.fontWeight = '700';
            ioSel.style.borderColor = selectedProjectType === 'inner' ? '#a5b4fc' : '#6ee7b7';
            if (lockBadgeText) lockBadgeText.textContent = selectedProjectType === 'inner'
              ? 'Terkunci: Longdrop Rebuild → Inner'
              : 'Terkunci: NRO Rebuild to B2S → Outer';
            if (lockBadge) lockBadge.style.display = 'block';
            if (ioHint) ioHint.style.display = 'none';
          }
        }

        // FDT
        if (selectedFdt) {
          document.getElementById('fdt-placeholder').style.display = 'none';
          if (s.cntSplitter !== undefined) {
            // Try single vs multi — just show single wrap if fdt set
            document.getElementById('inp-fdt-single').value          = selectedFdt;
            document.getElementById('fdt-single-wrap').style.display = 'block';
          }
        }

        // Permit ID
        if (selectedPermitId) {
          document.getElementById('permitid-placeholder').style.display = 'none';
          document.getElementById('inp-permitid-single').value          = selectedPermitId;
          document.getElementById('permitid-single-wrap').style.display = 'block';
        }

        // Weather
        if (selectedWeather) {
          document.getElementById('btn-sunny').className = 'sv-toggle-btn' + (selectedWeather === 'Sunny' ? ' active-sunny' : '');
          document.getElementById('btn-rainy').className = 'sv-toggle-btn' + (selectedWeather === 'Rainy' ? ' active-rainy' : '');
        }

        // Plan / Area Done / Permit Clear
        if (partialNotClearMode) {
          applyPartialNotClearUI();
          if (permitNowClear) {
            document.getElementById('btn-permit-now-yes').className = 'sv-toggle-btn' + (permitNowClear === 'Yes' ? ' active-sameday' : '');
            document.getElementById('btn-permit-now-no').className  = 'sv-toggle-btn' + (permitNowClear === 'No'  ? ' active-partial'  : '');
            if (permitNowClear === 'Yes') {
              document.getElementById('field-area-done').style.display = 'block';
              if (selectedAreaDone) applyAreaDoneUI(selectedAreaDone);
              showFormSections(true);
              document.getElementById('permit-section-wrap').style.display = 'none';
            }
          }
        } else if (currentBoundaryIsPartial) {
          applyPartialBoundaryUI();
          if (selectedAreaDone) {
            applyAreaDoneUI(selectedAreaDone);
            document.getElementById('field-remark-area-no').style.display = (selectedAreaDone === 'No') ? 'block' : 'none';
          }
        } else if (selectedPlan) {
          document.getElementById('btn-partial').className = 'sv-toggle-btn' + (selectedPlan === 'Partial'  ? ' active-partial'  : '');
          document.getElementById('btn-sameday').className = 'sv-toggle-btn' + (selectedPlan === 'Same Day' ? ' active-sameday' : '');
          document.getElementById('field-remark-partial').style.display = (selectedPlan === 'Partial') ? 'block' : 'none';
        }

        // Splitters / Lines (FAT table) — rebuild baris per baris tanpa reset existing
        {
          const rows = s.fatRows || [];
          // Fallback ke legacy keys jika fatRows kosong
          const legacy = (s.splitters || []).map((sp, i) => ({
            splitter: sp, line: (s.lines || [])[i] || '', hp: ''
          }));
          const restoreRows = rows.length ? rows : legacy;
          document.getElementById('fat-tbody').innerHTML = '';
          document.getElementById('cnt-fat').value = 0;
          if (restoreRows.length > 0) {
            restoreRows.forEach(r => addFatRow(r));
          } else {
            addFatRow(); // minimal 1 baris kosong
          }
        }

        // Images
        imgFatList.forEach((b64, i)    => renderPhotoItem('fat',    b64, i));
        imgSelfieList.forEach((b64, i) => renderPhotoItem('selfie', b64, i));
        updatePhotoCounter('fat');
        updatePhotoCounter('selfie');

        // Permit
        if (selectedPermit) {
          document.getElementById('btn-permit-clear').className    = 'sv-toggle-btn' + (selectedPermit === 'Clear'     ? ' active-sameday' : '');
          document.getElementById('btn-permit-notclear').className = 'sv-toggle-btn' + (selectedPermit === 'Not Clear' ? ' active-partial' : '');
          if (selectedPermit === 'Not Clear') {
            document.getElementById('notclear-detail').style.display = 'block';
            if (s.notclearReason) document.getElementById('inp-notclear-reason').value = s.notclearReason;
            if (s.notclearNama)   document.getElementById('inp-notclear-nama').value   = s.notclearNama;
            if (s.notclearNohp)   document.getElementById('inp-notclear-nohp').value   = s.notclearNohp;
            if (s.imgKtpB64) {
              imgKtpB64 = s.imgKtpB64;
              const prev = document.getElementById('prev-ktp');
              const ph   = document.getElementById('ph-ktp');
              const ret  = document.getElementById('retake-ktp');
              const wrap = document.getElementById('wrap-ktp');
              if (prev) { prev.src = imgKtpB64; prev.classList.add('show'); }
              if (ph)   ph.style.display = 'none';
              if (ret)  ret.classList.add('show');
              if (wrap) wrap.classList.add('has-image');
            }
          }
        }

        // Location
        if (capturedLat !== null) applyLocationUI();

        // BAK
        if (selectedBak) {
          document.getElementById('btn-bak-n').className = 'sv-toggle-btn' + (selectedBak === 'N' ? ' active-sameday' : '');
          document.getElementById('btn-bak-y').className = 'sv-toggle-btn' + (selectedBak === 'Y' ? ' active-partial'  : '');
        }

        loadBoundaries(); // reload boundary combo items in background
        return true;
      } catch(e) {
        return false;
      }
    }

    // hapus state yang tersimpan
    function clearState() {
      sessionStorage.removeItem(SS_KEY);
    }

    /* ─────────────────────────────────────────────────────────────
       CONFIRM BUTTON READINESS CHECK
    ───────────────────────────────────────────────────────────── */
    // cek apakah tombol confirm city bisa aktif
    function checkConfirmReady() {
      const ok = !!(selectedCity && selectedSurveyor);
      const btn   = document.getElementById('btn-city-confirm');
      const label = document.getElementById('btn-city-label');
      btn.disabled = !ok;
      if (ok) label.textContent = `Confirm — ${selectedCity}`;
      else    label.textContent = 'Confirm City';
    }

    /* ─────────────────────────────────────────────────────────────
       SURVEYOR COMBOBOX
    ───────────────────────────────────────────────────────────── */
    const surveyorCombo = (() => {
      let allItems = [];
      let open     = false;
      const inp  = () => document.getElementById('inp-surveyor');
      const drop = () => document.getElementById('drop-surveyor');
      const chev = () => document.getElementById('chev-surveyor');

      // buka dropdown surveyor
      function openDrop() {
        drop().classList.add('open'); chev().classList.add('open'); open = true;
      }
      // tutup dropdown surveyor
      function closeDrop() {
        drop().classList.remove('open'); chev().classList.remove('open'); open = false;
      }
      // render list surveyor sesuai keyword
      function render(q) {
        const ql  = q.toLowerCase();
        const list = q ? allItems.filter(v => v.toLowerCase().includes(ql)) : allItems;
        if (!list.length) {
          drop().innerHTML = `<div class="sv-popup-combo-empty">No results found</div>`;
        } else {
          drop().innerHTML = list.map(v => {
            let hl = escHtml(v);
            if (q) { try { hl = escHtml(v).replace(new RegExp('(' + escRx(escHtml(q)) + ')', 'gi'), '<mark>$1</mark>'); } catch(e) { hl = escHtml(v); } }
            return `<div class="sv-popup-combo-item" data-val="${escHtml(v)}">${hl}</div>`;
          }).join('');
          drop().querySelectorAll('.sv-popup-combo-item').forEach(el => {
            el.addEventListener('mousedown', (e) => {
              e.preventDefault();
              selectItem(el.dataset.val);
            });
          });
        }
      }
      // pilih surveyor dari dropdown
      function selectItem(val) {
        selectedSurveyor = val;
        inp().value = val;
        inp().classList.add('filled');
        closeDrop();
        checkConfirmReady();
      }
      return {
        setItems(items) { allItems = items; render(''); },
        onInput() {
          const q = inp().value.trim();
          // If user cleared the field, reset selection
          if (!allItems.includes(q)) { selectedSurveyor = null; inp().classList.remove('filled'); checkConfirmReady(); }
          render(q);
          openDrop();
        },
        onFocus() { render(inp().value.trim()); openDrop(); },
        onBlur()  { setTimeout(() => { closeDrop(); }, 150); },
        setLoading() { drop().innerHTML = `<div class="sv-popup-combo-empty"><span class="sv-spinner"></span> Loading…</div>`; },
      };
    })();

    // muat daftar surveyor dari API
    async function loadSurveyors() {
      surveyorCombo.setLoading();
      try {
        const res = await fetch(`../../API/survey_rbl/survey_rbl.php?action=get_surveyors`);
        const raw = await res.text();
        if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${raw.substring(0,300)}`);
        let data;
        try { data = JSON.parse(raw); }
        catch(e) { throw new Error(`Invalid response. Preview: ${raw.substring(0,200)}`); }
        if (!data.success) throw new Error(data.message || 'Gagal memuat daftar surveyor.');
        surveyorCombo.setItems(data.surveyors || []);
        // Pre-select if restored
        if (selectedSurveyor) {
          const inp = document.getElementById('inp-surveyor');
          inp.value = selectedSurveyor;
          inp.classList.add('filled');
        }
      } catch(e) {
        const errBox  = document.getElementById('city-error');
        const errText = document.getElementById('city-error-text');
        if (errBox)  errBox.classList.add('show');
        if (errText) errText.textContent = e.message || 'Gagal memuat daftar surveyor.';
      }
    }

    /* ─────────────────────────────────────────────────────────────
       CITY POPUP
    ───────────────────────────────────────────────────────────── */
    // muat daftar kota dari API
    async function loadCities() {
      try {
        const res = await fetch(`../../API/survey_rbl/survey_rbl.php?action=get_cities`);
        const rawText = await res.text();
        if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0, 300)}`);
        let data;
        try { data = JSON.parse(rawText); }
        catch (e) { throw new Error(`Invalid server response. Preview: ${rawText.substring(0, 200)}`); }

        if (!data.success) throw new Error(data.message || 'Gagal memuat daftar kota.');
        if (!data.cities || !data.cities.length) throw new Error('No cities available for your vendor account.');

        const grid = document.createElement('div');
        grid.className = 'city-grid';

        data.cities.forEach(city => {
          const btn = document.createElement('button');
          btn.className = 'city-btn' + (city === selectedCity ? ' selected' : '');
          btn.innerHTML = `<i class="bi bi-building"></i> ${escHtml(city)}`;
          btn.dataset.city = city;
          btn.addEventListener('click', () => {
            document.querySelectorAll('.city-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            selectedCity = city;
            checkConfirmReady();
          });
          grid.appendChild(btn);
        });

        document.getElementById('city-grid-wrap').innerHTML = '';
        document.getElementById('city-grid-wrap').appendChild(grid);

        // Pre-select restored city
        if (selectedCity) checkConfirmReady();
      } catch (e) {
        const errBox  = document.getElementById('city-error');
        const errText = document.getElementById('city-error-text');
        if (errBox)  errBox.classList.add('show');
        if (errText) errText.textContent = e.message || 'Gagal memuat daftar kota.';
        document.getElementById('city-grid-wrap').innerHTML = '';
      }
    }

    document.getElementById('btn-city-confirm').addEventListener('click', () => {
      if (!selectedCity || !selectedSurveyor) return;
      document.getElementById('city-overlay').classList.remove('show');
      document.getElementById('badge-city').textContent      = selectedCity;
      document.getElementById('badge-surveyor').textContent  = selectedSurveyor;
      document.getElementById('sv-empty').style.display = 'none';
      document.getElementById('sv-card').style.display  = 'block';
      // Init 1 baris FAT kosong jika belum ada
      if ((parseInt(document.getElementById('cnt-fat').value) || 0) === 0) {
        addFatRow();
      }
      saveState();
      loadBoundaries();
    });

    /* ─────────────────────────────────────────────────────────────
       COMBOBOX FACTORY
    ───────────────────────────────────────────────────────────── */
    // bikin combobox searchable reusable
    function makeCombo(inpId, dropId, chevId, onSelect) {
      const inp  = document.getElementById(inpId);
      const drop = document.getElementById(dropId);
      const chev = document.getElementById(chevId);
      let allItems = []; // each item: string OR { name, survey_status }
      let open = false;

      // buka dropdown combo
      function openDrop() {
        drop.classList.add('open'); chev.classList.add('open'); open = true;
      }
      // tutup dropdown combo
      function closeDrop() {
        drop.classList.remove('open'); chev.classList.remove('open'); open = false;
      }
      // ambil label tampilan dari item combo
      function getLabel(item) { return typeof item === 'string' ? item : (item.name || item.key || item); }
      // ambil key unik dari item combo
      function getKey(item)   { return typeof item === 'string' ? item : (item.key  || item.name); }
      // render item combo sesuai hasil cari
      function render(q) {
        const q_lc = q.toLowerCase();
        const filtered = q
          ? allItems.filter(v => getLabel(v).toLowerCase().includes(q_lc))
          : allItems;
        if (!filtered.length) {
          drop.innerHTML = `<div class="sv-combo-empty">No results found</div>`;
        } else {
          drop.innerHTML = filtered.map(v => {
            const label      = getLabel(v);
            const key        = getKey(v);
            const status     = typeof v === 'object' ? (v.survey_status || '') : '';
            const labelType  = typeof v === 'object' ? (v.label_type || null) : null;
            const splitEntry = typeof v === 'object' ? (v.split_entry || false) : false;
            const isPartial  = status === '03. Partial Survey';
            const isPermitIssue = status === '07. Permit Issue';
            const isNySchedule = status === '05. NY Schedule';
            let hl = escHtml(label);
            if (q) { try { hl = escHtml(label).replace(new RegExp('(' + escRx(escHtml(q)) + ')', 'gi'), '<mark>$1</mark>'); } catch(e) { hl = escHtml(label); } }

            // Badge: partial/permit-issue/ny-schedule badge ATAU inner/outer badge (jika split entry)
            let badge = '';
            if (splitEntry && labelType) {
              const isInner = labelType === 'inner';
              const typeColor = isInner ? '#4f46e5' : '#059669';
              const typeBg    = isInner ? '#eef2ff'  : '#d1fae5';
              const typeBorder= isInner ? '#a5b4fc'  : '#6ee7b7';
              badge = `<span style="float:right;margin-top:2px;font-size:9px;font-weight:700;text-transform:uppercase;
                letter-spacing:.5px;color:${typeColor};background:${typeBg};border:1px solid ${typeBorder};
                border-radius:4px;padding:2px 5px;line-height:1.3;">${isInner ? 'Inner' : 'Outer'}</span>`;
            }
            if (isPermitIssue) {
              badge += `<span class="sv-combo-permit-issue-badge">permit issue</span>`;
            } else if (isPartial) {
              badge += `<span class="sv-combo-partial-badge">partial</span>`;
            } else if (isNySchedule) {
              badge += `<span class="sv-combo-ny-schedule-badge">ny schedule</span>`;
            }

            const itemCls = isPermitIssue ? ' is-permit-issue' : (isPartial ? ' is-partial' : (isNySchedule ? ' is-ny-schedule' : ''));
            return `<div class="sv-combo-item${itemCls}" data-key="${escHtml(key)}">${hl}${badge}</div>`;
          }).join('');
          drop.querySelectorAll('.sv-combo-item').forEach(el => {
            el.addEventListener('click', () => {
              const selectedKey = el.dataset.key;
              // Tampilkan label di input — untuk split entry tampilkan "name (Inner)" atau "name (Outer)"
              const matchedItem = allItems.find(v => getKey(v) === selectedKey);
              let displayVal = selectedKey;
              if (matchedItem && typeof matchedItem === 'object' && matchedItem.split_entry && matchedItem.label_type) {
                displayVal = matchedItem.name + ' (' + (matchedItem.label_type === 'inner' ? 'Inner' : 'Outer') + ')';
              } else if (matchedItem && typeof matchedItem === 'object') {
                displayVal = matchedItem.name;
              }
              inp.value = displayVal;
              closeDrop();
              onSelect(selectedKey);
            });
          });
        }
      }

      inp.addEventListener('focus', () => { render(inp.value); openDrop(); });
      inp.addEventListener('input', () => { render(inp.value); openDrop(); });
      document.addEventListener('click', e => {
        if (!inp.closest('.sv-combo-wrap').contains(e.target)) closeDrop();
      });

      return {
        setItems(items) { allItems = items; },
        setLoading() {
          drop.innerHTML = `<div class="sv-combo-loading"><span class="sv-spinner"></span> Loading…</div>`;
          openDrop();
        },
        reset() { inp.value = ''; allItems = []; closeDrop(); },
      };
    }

    /* ─────────────────────────────────────────────────────────────
       BOUNDARY NAME
    ───────────────────────────────────────────────────────────── */
    const boundaryCombo = makeCombo('inp-boundary', 'drop-boundary', 'chev-boundary', onBoundarySelect);

    // Map boundary name → survey_status (diisi saat loadBoundaries)
    let _boundaryStatusMap = {};
    // Map boundary name → permit lama dari ld_summary (diisi saat loadBoundaries, jika API return permit)
    let _boundaryPermitMap = {};
    // Map boundary name → project_types array (diisi saat loadBoundaries)
    let _boundaryProjectTypesMap = {};
    // Map boundary combo-key → label_type ('inner'|'outer'|null) untuk split entries
    // Key untuk split entry: "name||inner" atau "name||outer"
    // Key untuk non-split  : "name"
    let _boundaryLabelTypeMap = {};
    // Map boundary combo-key → split_entry boolean
    let _boundarySplitMap = {};

    // muat daftar boundary dari API
    async function loadBoundaries() {
      boundaryCombo.setLoading();
      _boundaryStatusMap = {};
      _boundaryDuplicateMap = {};
      _boundaryPermitMap = {};
      _boundaryProjectTypesMap = {};
      _boundaryLabelTypeMap = {};
      _boundarySplitMap = {};
      try {
        const res = await fetch(`../../API/survey_rbl/survey_rbl.php?action=get_boundaries&city=${encodeURIComponent(selectedCity)}`);
        const rawText = await res.text();
        if (!res.ok) {
          throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0, 300)}`);
        }
        let data;
        try {
          data = JSON.parse(rawText);
        } catch (parseErr) {
          throw new Error(`Invalid server response (not JSON). Preview: ${rawText.substring(0, 200)}`);
        }
        if (!data.success) throw new Error(data.message || 'Gagal Memuat Data Boundary Name');
        // data.boundaries = [{ name, survey_status, has_duplicate, project_types, permit, split_entry, label_type }, ...]

        // Bangun combo items — split entry menggunakan key unik "name||inner" atau "name||outer"
        const comboItems = [];
        data.boundaries.forEach(b => {
          const key = b.split_entry ? `${b.name}||${b.label_type}` : b.name;
          _boundaryStatusMap[key]       = b.survey_status;
          _boundaryDuplicateMap[key]    = b.has_duplicate;
          _boundaryProjectTypesMap[key] = b.project_types || [];
          _boundaryLabelTypeMap[key]    = b.label_type || null;
          _boundarySplitMap[key]        = b.split_entry || false;
          if (b.permit !== undefined) _boundaryPermitMap[key] = b.permit;

          comboItems.push({
            key,
            name:         b.name,
            survey_status: b.survey_status,
            label_type:   b.label_type,   // 'inner' | 'outer' | null
            split_entry:  b.split_entry,
          });
        });
        boundaryCombo.setItems(comboItems);
      } catch (e) {
        document.getElementById('drop-boundary').innerHTML = `<div class="sv-combo-empty">⚠ ${e.message || 'Gagal memuat data'}</div>`;
      }
    }

    // handle user pilih boundary
    async function onBoundarySelect(key) {
      // key bisa "BoundaryName" (normal) atau "BoundaryName||inner" / "BoundaryName||outer" (split)
      const isSplitKey  = key.includes('||');
      const actualName  = isSplitKey ? key.split('||')[0] : key;
      const splitLabel  = _boundaryLabelTypeMap[key] || null; // 'inner' | 'outer' | null

      selectedBoundary = actualName;
      selectedFdt      = null;
      fdtEmpty         = false;
      selectedPlan     = null;
      selectedAreaDone = null;
      selectedProjectType = null;
      // Reset partial not-clear state
      existingSurveyId    = null;
      existingPermit      = null;
      partialNotClearMode = false;
      permitNowClear      = null;

      document.getElementById('fdt-placeholder').style.display = 'none';
      document.getElementById('fdt-single-wrap').style.display = 'none';
      document.getElementById('fdt-multi-wrap').style.display  = 'none';
      resetPermitIdUI('Memuat Permit ID…');

      // ── Project Type dropdown ─────────────────────────────────
      const hasDuplicate = _boundaryDuplicateMap[key] || false;
      const ioSel      = document.getElementById('sel-inner-outer');
      const ioHint     = document.getElementById('inner-outer-hint');
      const ioHintText = document.getElementById('inner-outer-hint-text');

      // Reset style select ke default sebelum apply kondisi baru
      ioSel.style.fontWeight  = '';
      ioSel.style.color       = '';
      ioSel.style.borderColor = '';

      const lockBadge    = document.getElementById('project-type-lock-badge');
      const lockBadgeText = document.getElementById('project-type-lock-text');

      if (isSplitKey && splitLabel) {
        // Split entry → auto-fill + lock (tidak perlu pilih manual)
        _projectTypeDuplicate = false;
        selectedProjectType   = splitLabel;
        ioSel.value = splitLabel;
        ioSel.disabled            = true;
        ioSel.style.opacity       = '1';
        ioSel.style.pointerEvents = 'none';
        ioSel.style.cursor        = 'default';
        ioSel.style.background    = splitLabel === 'inner' ? '#eef2ff' : '#f0fdf4';
        ioSel.style.color         = splitLabel === 'inner' ? '#4f46e5' : '#059669';
        ioSel.style.fontWeight    = '700';
        ioSel.style.borderColor   = splitLabel === 'inner' ? '#a5b4fc' : '#6ee7b7';
        lockBadgeText.textContent = splitLabel === 'inner'
          ? 'Terkunci: Longdrop Rebuild → Inner'
          : 'Terkunci: NRO Rebuild to B2S → Outer';
        lockBadge.style.display = 'block';
        ioHint.style.display    = 'none';
        await _proceedAfterProjectType(actualName);

      } else if (hasDuplicate) {
        // Duplicate + status sama → reset & minta user pilih manual
        _projectTypeDuplicate = true;
        ioSel.value = '';
        ioSel.style.opacity       = '1';
        ioSel.style.pointerEvents = '';
        ioSel.style.cursor        = 'pointer';
        ioSel.style.background    = '#fafafa';
        ioSel.disabled            = false;
        ioHint.style.display  = '';
        ioHintText.textContent = '⚠ Boundary ini memiliki 2 project type. Pilih Inner (Rebuild LongDrop) atau Outer (NRO LD Rebuild to B2S).';
        // Sembunyikan lock badge
        lockBadge.style.display = 'none';
        // Tunda load FDT sampai user pilih
        document.getElementById('fdt-placeholder').textContent = 'Pilih Project Type terlebih dahulu.';
        document.getElementById('fdt-placeholder').style.display = 'block';
      } else {
        // Tidak duplicate — auto-select & LOCK (tidak bisa diubah)
        _projectTypeDuplicate = false;
        const pts = _boundaryProjectTypesMap[key] || [];
        const autoType = (pts[0] === 'NRO LD Rebuild to B2S') ? 'outer' : 'inner';
        selectedProjectType = autoType;
        ioSel.value = autoType;
        // Kunci select — tidak bisa diubah user
        ioSel.disabled            = true;
        ioSel.style.opacity       = '1';
        ioSel.style.pointerEvents = 'none';
        ioSel.style.cursor        = 'default';
        ioSel.style.background    = autoType === 'inner' ? '#eef2ff' : '#f0fdf4';
        ioSel.style.color         = autoType === 'inner' ? '#4f46e5' : '#059669';
        ioSel.style.fontWeight    = '700';
        ioSel.style.borderColor   = autoType === 'inner' ? '#a5b4fc' : '#6ee7b7';
        // Tampilkan lock badge
        lockBadgeText.textContent = autoType === 'inner'
          ? 'Terkunci: Longdrop Rebuild → Inner'
          : 'Terkunci: NRO Rebuild to B2S → Outer';
        lockBadge.style.display = 'block';
        // Sembunyikan hint text (sudah digantikan lock badge)
        ioHint.style.display = 'none';
        await _proceedAfterProjectType(actualName);
      }

      validateForm();
    }

    // Dipanggil saat user memilih Inner/Outer dari dropdown
    async function onInnerOuterChange(val) {
      if (!val) {
        selectedProjectType = null;
        document.getElementById('fdt-placeholder').textContent = 'Pilih Project Type terlebih dahulu.';
        document.getElementById('fdt-placeholder').style.display = 'block';
        document.getElementById('fdt-single-wrap').style.display = 'none';
        document.getElementById('fdt-multi-wrap').style.display  = 'none';
        resetPermitIdUI('Pilih Project Type terlebih dahulu.');
        validateForm();
        return;
      }
      selectedProjectType = val;

      const hintText = document.getElementById('inner-outer-hint-text');
      if (val === 'inner') {
        hintText.textContent = '✅ Inner — Rebuild LongDrop.';
      } else {
        hintText.textContent = '✅ Outer — NRO LD Rebuild to B2S.';
      }

      // Reset FDT
      selectedFdt = null;
      fdtEmpty    = false;
      existingSurveyId    = null;
      existingPermit      = null;
      partialNotClearMode = false;
      permitNowClear      = null;
      document.getElementById('fdt-single-wrap').style.display = 'none';
      document.getElementById('fdt-multi-wrap').style.display  = 'none';
      document.getElementById('fdt-placeholder').style.display = 'none';
      resetPermitIdUI('Memuat Permit ID…');

      await _proceedAfterProjectType(selectedBoundary);
      validateForm();
    }

    // Lanjutkan setelah project type diketahui: cek partial + load FDTs
    // boundary = actualName (nama boundary saja, tanpa "||inner" suffix)
    async function _proceedAfterProjectType(boundary) {
      // Tentukan key yang dipakai di map: untuk split entry, key = "name||label_type"
      // Namun saat dipanggil dari onInnerOuterChange (duplicate manual), key = nama saja
      // Cari key yang cocok di status map: coba key split dulu, lalu nama saja
      const splitKeyInner  = boundary + '||inner';
      const splitKeyOuter  = boundary + '||outer';
      const resolvedKey = _boundaryStatusMap.hasOwnProperty(splitKeyInner) && selectedProjectType === 'inner'
        ? splitKeyInner
        : _boundaryStatusMap.hasOwnProperty(splitKeyOuter) && selectedProjectType === 'outer'
          ? splitKeyOuter
          : boundary;

      const status = _boundaryStatusMap[resolvedKey] || _boundaryStatusMap[boundary] || '';
      currentBoundaryIsPartial = (status === '03. Partial Survey');

      // Fetch meta untuk boundary yang punya data di ld_summary_rbl.
      // SELALU dicek — tidak hanya untuk Partial/Not Clear — karena backend
      // memperlakukan SEMUA record lama yang belum '02. Done Survey' sebagai
      // continuation (termasuk record hasil submit hujan dengan status
      // '04. On Schedule', maupun On Schedule yang permit-nya sempat Not Clear).
      // Kalau meta tidak dicek, frontend menampilkan form plan_survey biasa,
      // sementara backend menuntut area_done → error 422.
      try {
        const ptParam = selectedProjectType || 'inner';
        const res = await fetch(
          `../../API/survey_rbl/survey_rbl.php?action=get_boundary_meta`,
          {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ city: selectedCity, boundary: boundary, project_type: ptParam }),
          }
        );
        const raw = await res.text();
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const meta = JSON.parse(raw);
        if (meta.success && meta.found) {
          existingSurveyId = meta.survey_id;
          existingPermit   = meta.permit;
        }
      } catch(e) { /* gagal fetch meta — lanjut tanpa meta */ }

      // currentBoundaryIsPartial sekarang berarti "melanjutkan survey_id yang
      // sudah ada" (akumulasi), independen dari status Permit Issue. Berlaku
      // sama baik boundary ini Partial maupun On Schedule yang permit-nya
      // sempat Not Clear — keduanya harus lanjut akumulasi ke survey_id lama.
      currentBoundaryIsPartial = (existingSurveyId !== null);

      // partialNotClearMode aktif jika permit lama = 'Not Clear'
      // berlaku untuk survey_status Partial maupun On Schedule
      partialNotClearMode = (existingPermit === 'Not Clear');

      if (partialNotClearMode) {
        applyPartialNotClearUI();
      } else if (currentBoundaryIsPartial) {
        applyPartialBoundaryUI();
      } else {
        applyNormalBoundaryUI();
      }

      // Load FDTs (filter per project_type jika duplicate)
      try {
        const res = await fetch(`../../API/survey_rbl/survey_rbl.php?action=get_fdts`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ city: selectedCity, boundary: boundary, project_type: selectedProjectType || 'inner' }),
        });
        const rawText = await res.text();
        if (!res.ok) {
          throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0, 300)}`);
        }
        let data;
        try {
          data = JSON.parse(rawText);
        } catch (parseErr) {
          throw new Error(`Invalid server response (not JSON). Preview: ${rawText.substring(0, 200)}`);
        }
        if (!data.success) throw new Error(data.message || 'Failed to load FDTs.');

        const fdts = data.fdts;
        fdtEmpty = (fdts.length === 0);
        if (fdtEmpty) {
          // Master tidak punya FDT untuk boundary ini → FDT opsional, tersimpan NULL
          const ph = document.getElementById('fdt-placeholder');
          ph.textContent = 'FDT ID tidak tersedia untuk boundary ini (akan disimpan kosong).';
          ph.style.display = 'block';
        } else if (fdts.length === 1) {
          selectedFdt = fdts[0];
          document.getElementById('inp-fdt-single').value          = fdts[0];
          document.getElementById('fdt-single-wrap').style.display = 'block';
          const fatCnt = parseInt(document.getElementById('cnt-fat')?.value) || 0;
          for (let i = 1; i <= fatCnt; i++) updateFatId(i);
        } else {
          fdtCombo.setItems(fdts);
          document.getElementById('fdt-multi-wrap').style.display = 'block';
        }
      } catch (e) {
        document.getElementById('fdt-placeholder').textContent = `⚠ ${e.message || 'Failed to load FDTs.'}`;
        document.getElementById('fdt-placeholder').style.display = 'block';
      }

      // Permit ID diambil dari boundary_name yang dipilih — tidak bergantung FDT
      await loadPermitIds();
    }

    /* ─────────────────────────────────────────────────────────────
       FDT ID (multi)
    ───────────────────────────────────────────────────────────── */
    const fdtCombo = makeCombo('inp-fdt', 'drop-fdt', 'chev-fdt', onFdtSelect);
    // handle user pilih FDT
    function onFdtSelect(fdt) {
      selectedFdt = fdt;
      // Refresh all FAT ID cells that depend on fdt_id
      const cnt = parseInt(document.getElementById('cnt-fat')?.value) || 0;
      for (let i = 1; i <= cnt; i++) updateFatId(i);
      // Permit ID tidak di-load ulang di sini — daftar ini milik boundary,
      // bukan milik FDT, jadi tidak berubah saat FDT diganti.
      validateForm();
    }

    /* ─────────────────────────────────────────────────────────────
       PERMIT ID
       Field ini tampil di atas FDT ID, tapi pilihannya BARU dimuat
       setelah FDT ID diketahui (baik auto-fill 1 opsi, maupun user
       pilih manual dari beberapa opsi) — karena 1 fdt_id di
       master_ld_rbl bisa memiliki lebih dari 1 permit_id.
    ───────────────────────────────────────────────────────────── */
    const permitIdCombo = makeCombo('inp-permitid', 'drop-permitid', 'chev-permitid', onPermitIdSelect);
    // handle user pilih Permit ID
    function onPermitIdSelect(pid) {
      selectedPermitId = pid;
      validateForm();
    }

    // Reset tampilan field Permit ID ke kondisi awal
    function resetPermitIdUI(placeholderText) {
      selectedPermitId = null;
      document.getElementById('inp-permitid').value = '';
      document.getElementById('inp-permitid-single').value = '';
      document.getElementById('permitid-single-wrap').style.display = 'none';
      document.getElementById('permitid-multi-wrap').style.display  = 'none';
      document.getElementById('inp-permitid').placeholder = 'Select Permit ID.';
      const ph = document.getElementById('permitid-placeholder');
      ph.textContent    = placeholderText || 'Pilih Boundary terlebih dahulu.';
      ph.style.display  = 'block';
    }

    // Muat daftar Permit ID berdasarkan boundary_name yang dipilih.
    // FDT tidak lagi menjadi prasyarat — field ini berada di atas FDT di form,
    // jadi user harus bisa memilih Permit ID sebelum FDT diketahui.
    async function loadPermitIds() {
      resetPermitIdUI('Memuat Permit ID…');
      if (!selectedCity || !selectedBoundary) return;

      try {
        const res = await fetch(`../../API/survey_rbl/survey_rbl.php?action=get_permit_ids`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            city:         selectedCity,
            boundary:     selectedBoundary,
            project_type: selectedProjectType || 'inner',
          }),
        });
        const rawText = await res.text();
        if (!res.ok) {
          throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0, 300)}`);
        }
        let data;
        try {
          data = JSON.parse(rawText);
        } catch (parseErr) {
          throw new Error(`Invalid server response (not JSON). Preview: ${rawText.substring(0, 200)}`);
        }
        if (!data.success) throw new Error(data.message || 'Failed to load Permit IDs.');

        const permitIds = data.permit_ids || [];
        document.getElementById('permitid-placeholder').style.display = 'none';

        if (permitIds.length === 0) {
          document.getElementById('permitid-placeholder').textContent = '⚠ Tidak ada Permit ID tersedia untuk Boundary ini.';
          document.getElementById('permitid-placeholder').style.display = 'block';
        } else if (permitIds.length === 1) {
          selectedPermitId = permitIds[0];
          document.getElementById('inp-permitid-single').value          = permitIds[0];
          document.getElementById('permitid-single-wrap').style.display = 'block';
        } else {
          // ≥2 Permit ID → WAJIB user pilih salah satu, jangan auto-fill
          selectedPermitId = null;
          document.getElementById('inp-permitid').value    = '';
          document.getElementById('inp-permitid').placeholder =
            `Pilih salah 1 dari ${permitIds.length} Permit ID.`;
          permitIdCombo.setItems(permitIds);
          document.getElementById('permitid-multi-wrap').style.display = 'block';
        }
      } catch (e) {
        document.getElementById('permitid-placeholder').textContent = `⚠ ${e.message || 'Failed to load Permit IDs.'}`;
        document.getElementById('permitid-placeholder').style.display = 'block';
      }
      validateForm();
    }

    /* ─────────────────────────────────────────────────────────────
       PARTIAL BOUNDARY UI HELPERS
    ───────────────────────────────────────────────────────────── */

    // ── Sembunyikan semua field form (dipakai untuk mode notclear permit No) ──
    function hideAllFormFields() {
      const ids = [
        'field-plan-survey','field-area-done','field-permit-clear',
        'sv-divider-fat',    // divider di atas FAT (jika ada id-nya)
      ];
      // Sembunyikan FAT section, photo section, permit section, bak, location
      const sectionSelectors = [
        '#field-plan-survey', '#field-area-done', '#field-permit-clear',
      ];
    }

    // ── Mode 1: Boundary On Schedule biasa ──────────────────────
    function applyNormalBoundaryUI() {
      document.getElementById('field-plan-survey').style.display  = 'block';
      document.getElementById('field-area-done').style.display    = 'none';
      document.getElementById('field-permit-clear').style.display = 'none';
      document.getElementById('btn-partial').className  = 'sv-toggle-btn';
      document.getElementById('btn-sameday').className  = 'sv-toggle-btn';
      document.getElementById('permit-section-wrap').style.display = '';
      selectedPlan            = null;
      selectedAreaDone        = null;
      permitNowClear          = null;
      currentBoundaryIsPartial = false;
      partialNotClearMode     = false;
    }

    // ── Mode 2: Boundary Partial, permit lama bukan Not Clear ───
    function applyPartialBoundaryUI() {
      document.getElementById('field-plan-survey').style.display  = 'none';
      document.getElementById('field-area-done').style.display    = 'block';
      document.getElementById('field-permit-clear').style.display = 'none';
      document.getElementById('btn-area-yes').className = 'sv-toggle-btn';
      document.getElementById('btn-area-no').className  = 'sv-toggle-btn';
      document.getElementById('permit-section-wrap').style.display = '';
      selectedPlan     = null;
      selectedAreaDone = null;
      permitNowClear   = null;
    }

    // ── Mode 3: Boundary Partial, permit lama = Not Clear ───────
    function applyPartialNotClearUI() {
      document.getElementById('field-plan-survey').style.display  = 'none';
      document.getElementById('field-area-done').style.display    = 'none';
      document.getElementById('field-permit-clear').style.display = 'block';
      document.getElementById('btn-permit-now-yes').className = 'sv-toggle-btn';
      document.getElementById('btn-permit-now-no').className  = 'sv-toggle-btn';
      document.getElementById('permit-section-wrap').style.display = 'none';
      selectedPlan     = null;
      selectedAreaDone = null;
      permitNowClear   = null;
    }

    // ── Apply setelah user jawab permit now clear ────────────────
    function applyAreaDoneUI(val) {
      document.getElementById('btn-area-yes').className = 'sv-toggle-btn' + (val === 'Yes' ? ' active-sameday' : '');
      document.getElementById('btn-area-no').className  = 'sv-toggle-btn' + (val === 'No'  ? ' active-partial'  : '');
    }

    // handle jawaban area done yes/no
    function setAreaDone(val) {
      selectedAreaDone = val;
      applyAreaDoneUI(val);
      const remarkEl  = document.getElementById('field-remark-area-no');
      const remarkInp = document.getElementById('inp-remark-area-no');
      if (val === 'No') {
        if (remarkEl)  remarkEl.style.display = 'block';
      } else {
        if (remarkEl)  remarkEl.style.display = 'none';
        if (remarkInp) remarkInp.value = '';
      }
      validateForm();
    }

    // ── Handler tombol "permit sudah clear?" ─────────────────────
    function setPermitNowClear(val) {
      permitNowClear = val;
      document.getElementById('btn-permit-now-yes').className = 'sv-toggle-btn' + (val === 'Yes' ? ' active-sameday' : '');
      document.getElementById('btn-permit-now-no').className  = 'sv-toggle-btn' + (val === 'No'  ? ' active-partial'  : '');

      if (val === 'Yes') {
        // Permit sudah clear → set selectedPermit = 'Clear' otomatis (permit section hidden)
        selectedPermit = 'Clear';
        // Tampilkan pertanyaan area done
        document.getElementById('field-area-done').style.display = 'block';
        selectedAreaDone = null;
        document.getElementById('btn-area-yes').className = 'sv-toggle-btn';
        document.getElementById('btn-area-no').className  = 'sv-toggle-btn';
        // Tampilkan semua section form
        showFormSections(true);
        // Permit section tetap disembunyikan — user tidak perlu memilih Clear/Not Clear lagi
        document.getElementById('permit-section-wrap').style.display = 'none';
      } else {
        // Permit belum clear → sembunyikan semua form, hanya submit
        selectedPermit   = null;
        selectedAreaDone = null;
        document.getElementById('field-area-done').style.display = 'none';
        showFormSections(false);
      }
      validateForm();
    }

    // ── Tampilkan/sembunyikan section form (FAT, foto, permit, bak, location) ──
    // show=true  → tampilkan normal (untuk partial normal / notclear-yes)
    // show=false → sembunyikan semua (untuk notclear-no, hanya submit)
    function showFormSections(show) {
      const d = show ? '' : 'none';
      const ids = [
        'sv-divider-top-fat', 'fat-section-wrap',
        'photo-section-wrap', 'permit-section-wrap',
        'location-section-wrap', 'bak-section-wrap',
      ];
      ids.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = d;
      });
    }

    /* ─────────────────────────────────────────────────────────────
       WEATHER & PLAN SURVEY TOGGLES
    ───────────────────────────────────────────────────────────── */
    // cek hujan boleh dipilih kalo udah jam 16:00
    function isRainyAllowed() {
      const now = new Date();
      return now.getHours() >= 16;
    }

    // handle klik tombol hujan
    function handleRainyClick() {
      const note = document.getElementById('rainy-locked-note');
      if (!isRainyAllowed()) {
        note.style.display = 'flex';
        return;
      }
      note.style.display = 'none';
      setWeather('Rainy');
    }

    // set cuaca sunny/rainy
    function setWeather(val) {
      selectedWeather = val;
      document.getElementById('btn-sunny').className = 'sv-toggle-btn' + (val === 'Sunny' ? ' active-sunny' : '');
      document.getElementById('btn-rainy').className = 'sv-toggle-btn' + (val === 'Rainy' ? ' active-rainy' : '');

      // Saat Hujan: sembunyikan semua section normal, tampilkan rain section
      const isRainy = (val === 'Rainy');
      applyRainMode(isRainy);
      validateForm();
    }

    // ── Tampilkan / sembunyikan section berdasarkan rain mode ──
    function applyRainMode(isRainy) {
      // Section yang DISEMBUNYIKAN saat hujan
      // CATATAN: field-remark-partial dan field-remark-area-no TIDAK dimasukkan di sini
      // karena visibilitasnya dikendalikan eksklusif oleh setPlan() dan setAreaDone()
      const normalSections = [
        'sv-divider-top-fat', 'fat-section-wrap',
        'field-plan-survey',  'field-area-done',
        'field-permit-clear',
        'photo-section-wrap', 'permit-section-wrap',
        'location-section-wrap', 'bak-section-wrap',
      ];
      normalSections.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = isRainy ? 'none' : '';
      });

      // Remark fields: saat hujan → sembunyikan + clear
      // Saat kembali ke Sunny → JANGAN restore, biarkan setPlan/setAreaDone yang mengatur
      if (isRainy) {
        const rpEl = document.getElementById('field-remark-partial');
        const raEl = document.getElementById('field-remark-area-no');
        if (rpEl) rpEl.style.display = 'none';
        if (raEl) raEl.style.display = 'none';
        const rpInp = document.getElementById('inp-remark-partial');
        const raInp = document.getElementById('inp-remark-area-no');
        if (rpInp) rpInp.value = '';
        if (raInp) raInp.value = '';
        // Reset plan/area state agar user harus pilih ulang
        selectedPlan     = null;
        selectedAreaDone = null;
        document.getElementById('btn-partial')?.classList.remove('active-partial', 'active-sameday');
        document.getElementById('btn-sameday')?.classList.remove('active-partial', 'active-sameday');
        document.getElementById('btn-area-yes')?.classList.remove('active-sameday', 'active-partial');
        document.getElementById('btn-area-no')?.classList.remove('active-sameday', 'active-partial');
        if (document.getElementById('btn-partial'))  document.getElementById('btn-partial').className  = 'sv-toggle-btn';
        if (document.getElementById('btn-sameday'))  document.getElementById('btn-sameday').className  = 'sv-toggle-btn';
      }

      // Rain section
      const rainSection = document.getElementById('rain-mode-section');
      if (rainSection) rainSection.style.display = isRainy ? 'block' : 'none';

      // Jika balik ke Sunny, reset rain state
      if (!isRainy) {
        rainImgList     = [];
        rainCapturedLat = null;
        rainCapturedLng = null;
        rainCapturedAcc = null;
        resetRainPhotoUI();
        resetRainLocationUI();
        // Restore semua section normal
        showFormSections(true);
        // Re-apply boundary UI jika ada
        if (partialNotClearMode) {
          applyPartialNotClearUI();
          if (permitNowClear === 'No') showFormSections(false);
        } else if (currentBoundaryIsPartial) {
          applyPartialBoundaryUI();
        } else {
          applyNormalBoundaryUI();
        }
      }
    }

    // reset foto bukti hujan
    function resetRainPhotoUI() {
      rainImgList = [];
      document.getElementById('list-evidence').innerHTML = '';
      document.getElementById('counter-evidence').textContent = '0 foto';
      document.getElementById('btn-add-evidence').disabled = false;
    }

    // reset lokasi mode hujan
    function resetRainLocationUI() {
      rainCapturedLat = null; rainCapturedLng = null; rainCapturedAcc = null;
      const box  = document.getElementById('rain-location-box');
      const text = document.getElementById('rain-location-text');
      const btn  = document.getElementById('btn-rain-location');
      if (box)  box.classList.remove('captured');
      if (text) { text.className = 'sv-location-text'; text.textContent = 'Lokasi belum tercapture.'; }
      if (btn)  { btn.disabled = false; btn.innerHTML = '<i class="bi bi-crosshair"></i> Get Location'; }
    }
    // set plan survei partial/selesai
    function setPlan(val) {
      selectedPlan = val;
      document.getElementById('btn-partial').className  = 'sv-toggle-btn' + (val === 'Partial'  ? ' active-partial'  : '');
      document.getElementById('btn-sameday').className  = 'sv-toggle-btn' + (val === 'Same Day' ? ' active-sameday' : '');
      const remarkEl  = document.getElementById('field-remark-partial');
      const remarkInp = document.getElementById('inp-remark-partial');
      if (val === 'Partial') {
        if (remarkEl)  remarkEl.style.display  = 'block';
      } else {
        if (remarkEl)  remarkEl.style.display  = 'none';
        if (remarkInp) remarkInp.value = '';
      }
      validateForm();
    }

    /* ─────────────────────────────────────────────────────────────
       RAIN EVIDENCE PHOTO
    ───────────────────────────────────────────────────────────── */
    const MAX_EVIDENCE_PHOTOS = 5;

    // tambah foto bukti hujan
    function addEvidencePhoto() {
      openPhotoPicker('evidence');
    }

    // handle foto bukti abis diambil
    function onEvidencePhotoCapture(input) {
      const file = input.files[0];
      if (!file) return;
      compressImage(file, 1920, 1920, 0.82).then(b64 => {
        const idx = rainImgList.length;
        rainImgList.push(b64);
        renderEvidencePhotoItem(b64, idx);
        updateEvidenceCounter();
        input.value = '';
        validateForm();
      });
    }

    // tampilin 1 foto bukti di galeri
    function renderEvidencePhotoItem(b64, idx) {
      const list = document.getElementById('list-evidence');
      const item = document.createElement('div');
      item.className = 'sv-photo-item';
      item.id = `evidence-item-${idx}`;
      item.innerHTML = `
        <span class="sv-photo-badge">Evidence #${idx + 1}</span>
        <img src="${b64}" style="width:100%;max-height:180px;object-fit:cover;display:block;">
        <div class="sv-photo-item-actions">
          <button class="sv-photo-item-del" onclick="removeEvidencePhoto(${idx})">
            <i class="bi bi-trash3-fill"></i> Hapus
          </button>
        </div>`;
      list.appendChild(item);
      updateEvidenceAddButton();
    }

    // hapus foto bukti
    function removeEvidencePhoto(idx) {
      rainImgList.splice(idx, 1);
      // Rebuild UI
      document.getElementById('list-evidence').innerHTML = '';
      rainImgList.forEach((b64, i) => renderEvidencePhotoItem(b64, i));
      updateEvidenceCounter();
      validateForm();
    }

    // update jumlah foto bukti
    function updateEvidenceCounter() {
      const count = rainImgList.length;
      document.getElementById('counter-evidence').textContent = count + ' foto';
      updateEvidenceAddButton();
    }

    // disable tombol tambah kalo udah max
    function updateEvidenceAddButton() {
      const btn = document.getElementById('btn-add-evidence');
      if (btn) btn.disabled = (rainImgList.length >= MAX_EVIDENCE_PHOTOS);
    }

    /* ─────────────────────────────────────────────────────────────
       RAIN LOCATION CAPTURE
    ───────────────────────────────────────────────────────────── */
    // ambil lokasi GPS mode hujan
    function captureRainLocation() {
      const btn  = document.getElementById('btn-rain-location');
      const text = document.getElementById('rain-location-text');
      if (!navigator.geolocation) {
        text.textContent = '⚠ Geolocation tidak didukung browser ini.';
        return;
      }
      btn.disabled = true;
      btn.innerHTML = '<span class="sv-spinner" style="border-top-color:#fff;border-color:rgba(255,255,255,.3);width:13px;height:13px;"></span> Getting…';
      text.textContent = 'Mengambil lokasi…';

      navigator.geolocation.getCurrentPosition(
        (pos) => {
          rainCapturedLat = pos.coords.latitude;
          rainCapturedLng = pos.coords.longitude;
          rainCapturedAcc = pos.coords.accuracy;
          const box  = document.getElementById('rain-location-box');
          if (box) box.classList.add('captured');
          text.className   = 'sv-location-text captured';
          text.textContent = `${rainCapturedLat.toFixed(6)}, ${rainCapturedLng.toFixed(6)}  (±${Math.round(rainCapturedAcc)}m)`;
          btn.disabled = false;
          btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Refresh';
          validateForm();
        },
        (err) => {
          btn.disabled = false;
          btn.innerHTML = '<i class="bi bi-crosshair"></i> Get Location';
          const msgs = { 1: 'Izin lokasi ditolak.', 2: 'Lokasi tidak tersedia.', 3: 'Timeout.' };
          text.textContent = '⚠ ' + (msgs[err.code] || 'Location error.');
        },
        { enableHighAccuracy: true, timeout: 15000 }
      );
    }

    /* ─────────────────────────────────────────────────────────────
       FAT TABLE
    ───────────────────────────────────────────────────────────── */
    // bikin opsi splitter S01-S20
    function splitterOptions() {
      let opts = '<option value="">— Pilih —</option>';
      for (let i = 1; i <= 20; i++) {
        const v = 'S' + String(i).padStart(2, '0');
        opts += `<option value="${v}">${v}</option>`;
      }
      return opts;
    }

    // bikin opsi line A01-H20
    function lineOptions() {
      const letters = ['A','B','C','D','E','F','G','H'];
      let opts = '<option value="">— Pilih —</option>';
      letters.forEach(l => {
        for (let n = 1; n <= 20; n++) {
          const v = l + String(n).padStart(2, '0');
          opts += `<option value="${v}">${v}</option>`;
        }
      });
      return opts;
    }

    // update nomor FAT ID di 1 baris tabel
    function updateFatId(rowIndex) {
      const splitterEl = document.getElementById(`fat-splitter-${rowIndex}`);
      const lineEl     = document.getElementById(`fat-line-${rowIndex}`);
      const fatIdEl    = document.getElementById(`fat-id-${rowIndex}`);
      if (!splitterEl || !lineEl || !fatIdEl) return;

      const fdtRaw  = selectedFdt || '';
      const fdtBase = fdtRaw.replace(/-(?:EXT|Dummy)$/i, '');
      const splVal  = splitterEl.value;
      const lineVal = lineEl.value;

      if (fdtBase && splVal && lineVal) {
        fatIdEl.textContent  = fdtBase + splVal + lineVal;
        fatIdEl.classList.add('filled');
      } else {
        fatIdEl.textContent  = '—';
        fatIdEl.classList.remove('filled');
      }
      validateForm();
    }

    // ── Tambah 1 baris FAT baru di akhir tabel ──────────────────
    function addFatRow(restoreData) {
      const cntEl  = document.getElementById('cnt-fat');
      const tbody  = document.getElementById('fat-tbody');
      const newIdx = (parseInt(cntEl.value) || 0) + 1;
      cntEl.value  = newIdx;

      const splOpts  = splitterOptions();
      const lineOpts = lineOptions();

      const tr = document.createElement('tr');
      tr.id = `fat-row-${newIdx}`;
      tr.innerHTML = `
        <td>
          <span class="fat-id-cell" id="fat-id-${newIdx}">—</span>
        </td>
        <td>
          <select class="fat-select" id="fat-splitter-${newIdx}"
            onchange="updateFatId(${newIdx}); validateForm();">
            ${splOpts}
          </select>
        </td>
        <td>
          <select class="fat-select" id="fat-line-${newIdx}"
            onchange="updateFatId(${newIdx}); validateForm();">
            ${lineOpts}
          </select>
        </td>
        <td>
          <input type="number" class="fat-hp-input" id="fat-hp-${newIdx}"
            min="1" placeholder="0"
            oninput="validateForm()">
        </td>
        <td style="text-align:center;vertical-align:middle;">
          <button type="button" onclick="removeFatRow(${newIdx})"
            title="Hapus baris ini"
            style="background:none;border:none;cursor:pointer;padding:4px 6px;
                   color:#dc2626;font-size:16px;line-height:1;opacity:.7;"
            onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=.7">
            <i class="bi bi-trash3-fill"></i>
          </button>
        </td>`;
      tbody.appendChild(tr);

      // Restore nilai jika dipanggil dari restoreState
      if (restoreData) {
        const splEl = document.getElementById(`fat-splitter-${newIdx}`);
        const linEl = document.getElementById(`fat-line-${newIdx}`);
        const hpEl  = document.getElementById(`fat-hp-${newIdx}`);
        if (splEl) splEl.value = restoreData.splitter || '';
        if (linEl) linEl.value = restoreData.line     || '';
        if (hpEl)  hpEl.value  = restoreData.hp       || '';
        updateFatId(newIdx);
      }

      validateForm();
    }

    // ── Hapus baris FAT, kumpulkan data yang tersisa, rebuild ──
    function removeFatRow(idx) {
      const cntEl = document.getElementById('cnt-fat');
      if ((parseInt(cntEl.value) || 0) <= 1) return; // minimal 1 baris

      const total = parseInt(cntEl.value) || 0;
      const rows  = [];
      for (let i = 1; i <= total; i++) {
        if (i === idx) continue;
        rows.push({
          splitter: document.getElementById(`fat-splitter-${i}`)?.value || '',
          line:     document.getElementById(`fat-line-${i}`)?.value     || '',
          hp:       document.getElementById(`fat-hp-${i}`)?.value       || '',
        });
      }

      // Reset tbody + cnt, rebuild dengan data yang tersisa
      document.getElementById('fat-tbody').innerHTML = '';
      cntEl.value = 0;
      rows.forEach(r => addFatRow(r));
    }

    // ── renderFatTable: dipakai restoreState — rebuild dari cnt-fat + fatRows ─
    function renderFatTable() { /* no-op: restoreState sekarang pakai addFatRow langsung */ }

    /* Backward-compat stubs — no longer used but kept so restoreState doesn't break */
    function renderSplitters() {}
    // stub lama, ga kepake
    function renderLines()    {}

    /* ─────────────────────────────────────────────────────────────
       VALIDATION
    ───────────────────────────────────────────────────────────── */
    /* ─────────────────────────────────────────────────────────────
       FIELD ERROR HIGHLIGHT HELPERS
    ───────────────────────────────────────────────────────────── */
    // kasih/hapus highlight merah di field
    function setFieldError(id, hasError) {
      const el = document.getElementById(id);
      if (!el) return;
      if (hasError) el.classList.add('sv-field-error');
      else          el.classList.remove('sv-field-error');
    }
    // bersihin semua highlight error
    function clearAllFieldErrors() {
      document.querySelectorAll('.sv-field-error').forEach(el => el.classList.remove('sv-field-error'));
    }
    let _toastTimer = null;
    // munculin toast error di bawah layar
    function showErrorToast(msg) {
      const toast = document.getElementById('sv-error-toast');
      const text  = document.getElementById('sv-error-toast-text');
      if (!toast) return;
      text.textContent = msg;
      toast.classList.add('show');
      clearTimeout(_toastTimer);
      _toastTimer = setTimeout(() => toast.classList.remove('show'), 4000);
    }

    /* ─────────────────────────────────────────────────────────────
       AUTO-SUM HP ESTIMATE — dipanggil LIVE setiap ada perubahan
       di tabel FAT (isi HP Survey, ganti Splitter/Line, add/remove row).
       Mengembalikan { fatCnt, totalHp, allFilled } supaya bisa dipakai
       ulang oleh computeValidation() tanpa menghitung dua kali.
    ───────────────────────────────────────────────────────────── */
    function updateHpEstimate() {
      const fatCnt = parseInt(document.getElementById('cnt-fat')?.value) || 0;
      let totalHp   = 0;
      let allFilled = true;
      for (let i = 1; i <= fatCnt; i++) {
        const splEl = document.getElementById(`fat-splitter-${i}`);
        const linEl = document.getElementById(`fat-line-${i}`);
        const hpEl  = document.getElementById(`fat-hp-${i}`);
        const hpVal = parseInt(hpEl?.value) || 0;
        totalHp += hpVal;
        if (!splEl?.value || !linEl?.value || hpVal <= 0) allFilled = false;
      }
      const hpInp = document.getElementById('inp-hp');
      if (hpInp) hpInp.value = (fatCnt > 0 && totalHp > 0) ? totalHp : '';
      return { fatCnt, totalHp, allFilled };
    }

    /* ─────────────────────────────────────────────────────────────
       COMPUTE VALIDATION STATE — returns {ok, errors[]}
       (does NOT touch DOM, kecuali update nilai inp-hp via updateHpEstimate)
    ───────────────────────────────────────────────────────────── */
    function computeValidation() {
      const errors = [];

      const { fatCnt, totalHp, allFilled } = updateHpEstimate();
      const hp = totalHp;

      if (selectedWeather === 'Rainy') {
        if (!selectedBoundary)        errors.push('field-boundary');
        if (!selectedFdt && !fdtEmpty) errors.push('field-fdt');
        if (!selectedPermitId)        errors.push('field-permit-id');
        if (rainImgList.length < 1)   errors.push('field-rain-evidence');
        if (rainCapturedLat === null) errors.push('rain-location-section');
        return { ok: errors.length === 0, errors };
      }

      if (partialNotClearMode && permitNowClear === 'No') {
        if (!selectedBoundary) errors.push('field-boundary');
        if (!selectedFdt && !fdtEmpty) errors.push('field-fdt');
        if (!selectedPermitId) errors.push('field-permit-id');
        return { ok: errors.length === 0, errors };
      }

      const isNotClearYes = partialNotClearMode && permitNowClear === 'Yes';

      let notClearOk = true;
      if (selectedPermit === 'Not Clear' && !partialNotClearMode) {
        const reason = document.getElementById('inp-notclear-reason')?.value.trim() || '';
        const nama   = document.getElementById('inp-notclear-nama')?.value.trim()   || '';
        if (!reason || !nama) notClearOk = false;
      }

      let planOk = false;
      if (isNotClearYes)               planOk = (selectedAreaDone === 'Yes' || selectedAreaDone === 'No');
      else if (currentBoundaryIsPartial) planOk = (selectedAreaDone === 'Yes' || selectedAreaDone === 'No');
      else if (partialNotClearMode)    planOk = false;
      else                             planOk = !!selectedPlan;

      let remarkPartialOk = true;
      if (!currentBoundaryIsPartial && !partialNotClearMode && selectedPlan === 'Partial') {
        const remark = document.getElementById('inp-remark-partial')?.value.trim() || '';
        if (!remark) remarkPartialOk = false;
      }
      if ((currentBoundaryIsPartial || (partialNotClearMode && permitNowClear === 'Yes')) && selectedAreaDone === 'No') {
        const remark = document.getElementById('inp-remark-area-no')?.value.trim() || '';
        if (!remark) remarkPartialOk = false;
      }

      const permitOk = isNotClearYes || !!selectedPermit;

      if (!selectedBoundary)           errors.push('field-boundary');
      if (!selectedFdt && !fdtEmpty)   errors.push('field-fdt');
      if (!selectedPermitId)           errors.push('field-permit-id');
      if (!selectedWeather)            errors.push('field-weather');
      if (!planOk)                     errors.push(currentBoundaryIsPartial || isNotClearYes ? 'field-area-done' : 'field-plan-survey');
      if (fatCnt === 0 || !allFilled || hp <= 0) errors.push('fat-section-wrap');
      if (imgFatList.length < 1)       errors.push('photo-section-wrap');
      if (imgSelfieList.length < 1)    errors.push('photo-section-wrap');
      if (!permitOk || !notClearOk)    errors.push('permit-section-wrap');
      if (!remarkPartialOk) {
        if (!currentBoundaryIsPartial && selectedPlan === 'Partial') errors.push('field-plan-survey');
        else errors.push('field-area-done');
      }
      if (capturedLat === null)        errors.push('location-section-wrap');
      if (!selectedBak)                errors.push('bak-section-wrap');

      return { ok: errors.length === 0, errors };
    }

    // validasi ringan tiap ada perubahan input
    function validateForm() {
      updateHpEstimate(); // live update HP Estimate setiap ada perubahan di tabel FAT
      saveState();
      // Passive — no highlight (only highlight on submit attempt)
    }

    // validasi pas submit + tandain field kurang
    function validateAndHighlight() {
      clearAllFieldErrors();
      const { ok, errors } = computeValidation();
      if (ok) return true;

      errors.forEach(id => setFieldError(id, true));

      const firstEl = document.getElementById(errors[0]);
      if (firstEl) firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });

      const unique = [...new Set(errors)];
      showErrorToast(`${unique.length} field belum lengkap — silakan periksa yang ditandai merah`);
      return false;
    }

    /* ─────────────────────────────────────────────────────────────
       SUBMIT
    ───────────────────────────────────────────────────────────── */
    // submit survey ke API
    async function submitSurvey() {
      if (!validateAndHighlight()) return;
      clearAllFieldErrors();

      const errBox = document.getElementById('form-error');
      errBox.classList.remove('show');

      // ══════════════════════════════════════════════════════════
      //  KASUS: Weather = Rainy
      //  Kirim payload khusus hujan → backend simpan ke tabel yang
      //  sesuai (has_duplicate=false → ld_summary_rbl, has_duplicate=true
      //  ikut project_type) dengan survey_status = '04. On Schedule'
      // ══════════════════════════════════════════════════════════
      if (selectedWeather === 'Rainy') {
        const hasDuplicate = _boundaryDuplicateMap[selectedBoundary] || false;
        const payload = {
          submit_type:   'rainy',
          project_type:  selectedProjectType || 'inner',
          has_duplicate: hasDuplicate,
          city:         selectedCity,
          boundary:     selectedBoundary,
          fdt_id:       selectedFdt,
          permit_id:    selectedPermitId,
          surveyor:     selectedSurveyor,
          img_evidence: rainImgList,
          latitude:     rainCapturedLat,
          longitude:    rainCapturedLng,
          accuracy:     rainCapturedAcc,
        };

        const btn = document.getElementById('btn-submit');
        btn.disabled = true;
        btn.innerHTML = '<span class="sv-spinner" style="border-top-color:#fff;border-color:rgba(255,255,255,.3);"></span> Submitting…';

        try {
          const res = await fetch('../../API/survey_rbl/survey_rbl.php?action=submit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
          });
          const rawText = await res.text();
          if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0, 300)}`);
          let data;
          try { data = JSON.parse(rawText); }
          catch (e) { throw new Error(`Invalid response: ${rawText.substring(0, 200)}`); }
          if (!data.success) throw new Error(data.message || 'Submission failed.');
          clearState();
          showSuccess();
        } catch (e) {
          errBox.classList.add('show');
          document.getElementById('form-error-text').textContent = e.message;
          btn.disabled = false;
          btn.innerHTML = '<i class="bi bi-send-fill"></i> Submit Survey';
        }
        return;
      }

      // ── Kasus khusus: partial Not Clear + permit_now_clear = 'No' ──
      // Hanya kirim data minimal untuk update status → Done
      const isNotClearPermitDone = partialNotClearMode && permitNowClear === 'No';

      const fatCnt = parseInt(document.getElementById('cnt-fat')?.value) || 0;
      const splitters  = [];
      const lines      = [];
      const fatDetails = isNotClearPermitDone ? [] : collectFatRows();
      fatDetails.forEach(r => { splitters.push(r.splitter); lines.push(r.line); });

      // Tentukan nilai permit untuk dikirim ke backend
      // Untuk notclear-permit-done, permit = 'Not Clear' (lama); untuk kasus lain pakai selectedPermit
      const permitToSend = (partialNotClearMode && !isNotClearPermitDone)
        ? 'Clear'           // permit sekarang sudah clear → kirim 'Clear'
        : (selectedPermit || '');

      const payload = {
        vendor:              VENDOR,
        username:            USERNAME,
        surveyor:            selectedSurveyor,
        city:                selectedCity,
        boundary:            selectedBoundary,
        fdt_id:              selectedFdt,
        permit_id:           selectedPermitId,
        weather:             isNotClearPermitDone ? 'Sunny' : selectedWeather, // dummy, tidak dipakai backend
        hp_estimate:         isNotClearPermitDone ? 0 : parseInt(document.getElementById('inp-hp').value),
        plan_survey:         selectedPlan,
        area_is_partial:     currentBoundaryIsPartial,
        area_done:           selectedAreaDone,
        // Field baru: partial not-clear flow
        existing_survey_id:  existingSurveyId   || '',
        permit_now_clear:    permitNowClear      || '',
        splitters,
        lines,
        fat_details:         fatDetails,
        img_fat:             isNotClearPermitDone ? [] : imgFatList,
        img_selfie:          isNotClearPermitDone ? [] : imgSelfieList,
        permit:              isNotClearPermitDone ? 'Not Clear' : permitToSend,
        permit_reason:       (!isNotClearPermitDone && selectedPermit === 'Not Clear')
                               ? (document.getElementById('inp-notclear-reason')?.value.trim() || '') : '',
        permit_nama_warga:   (!isNotClearPermitDone && selectedPermit === 'Not Clear')
                               ? (document.getElementById('inp-notclear-nama')?.value.trim() || '') : '',
        permit_no_hp:        (!isNotClearPermitDone && selectedPermit === 'Not Clear')
                               ? (document.getElementById('inp-notclear-nohp')?.value.trim() || '') : '',
        permit_img_ktp:      (!isNotClearPermitDone && selectedPermit === 'Not Clear')
                               ? (imgKtpB64 || null) : null,
        remark_partial:      (() => {
                               // Kasus 1: plan_survey = Partial
                               if (!currentBoundaryIsPartial && !partialNotClearMode && selectedPlan === 'Partial') {
                                 return document.getElementById('inp-remark-partial')?.value.trim() || '';
                               }
                               // Kasus 2: area_done = No
                               if ((currentBoundaryIsPartial || (partialNotClearMode && permitNowClear === 'Yes')) && selectedAreaDone === 'No') {
                                 return document.getElementById('inp-remark-area-no')?.value.trim() || '';
                               }
                               return '';
                             })(),
        latitude:            isNotClearPermitDone ? 0 : capturedLat,
        longitude:           isNotClearPermitDone ? 0 : capturedLng,
        accuracy:            isNotClearPermitDone ? 0 : capturedAcc,
        need_new_bak:        selectedBak,
        project_type:        selectedProjectType || 'inner',
        has_duplicate:       _boundaryDuplicateMap[selectedBoundary] || false,
      };

      const btn = document.getElementById('btn-submit');
      btn.disabled = true;
      btn.innerHTML = '<span class="sv-spinner" style="border-top-color:#fff;border-color:rgba(255,255,255,.3);"></span> Submitting…';

      try {
        const res = await fetch('../../API/survey_rbl/survey_rbl.php?action=submit', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
        const rawText = await res.text();
        if (!res.ok) {
          throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0, 300)}`);
        }
        let data;
        try {
          data = JSON.parse(rawText);
        } catch (parseErr) {
          throw new Error(`Invalid server response (not JSON). Preview: ${rawText.substring(0, 200)}`);
        }
        if (!data.success) throw new Error(data.message || 'Submission failed.');
        clearState();
        showSuccess();
      } catch (e) {
        errBox.classList.add('show');
        document.getElementById('form-error-text').textContent = e.message;
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send-fill"></i> Submit Survey';
      }
    }

    /* ─────────────────────────────────────────────────────────────
       SUCCESS OVERLAY
    ───────────────────────────────────────────────────────────── */
    // tampilin popup sukses abis submit
    function showSuccess() {
      // Reset tombol submit sebelum overlay tampil — mencegah button stuck "Submitting…"
      const btnSub = document.getElementById('btn-submit');
      if (btnSub) {
        btnSub.disabled  = true;
        btnSub.innerHTML = '<i class="bi bi-send-fill"></i> Submit Survey';
      }

      const overlay = document.createElement('div');
      overlay.id = 'success-overlay';
      overlay.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(30,27,75,.6);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:20px;';
      overlay.innerHTML = `
        <div style="background:#fff;border-radius:20px;padding:40px 36px;max-width:400px;width:100%;text-align:center;box-shadow:0 24px 64px rgba(30,27,75,.3);">
          <div style="width:64px;height:64px;border-radius:50%;background:#d1fae5;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
            <i class="bi bi-check-circle-fill" style="font-size:30px;color:#059669;"></i>
          </div>
          <p style="font-size:20px;font-weight:800;color:#1e1b4b;margin-bottom:8px;">Survey Submitted!</p>
          <p style="font-size:13px;color:#6b7280;margin-bottom:28px;line-height:1.6;">Your B2S survey has been recorded successfully.<br>You can submit another survey or close this page.</p>
          <button onclick="document.getElementById('success-overlay').remove(); openCityPopupForNew();"
            style="width:100%;padding:13px;background:linear-gradient(135deg,#4f46e5,#7c3aed);border:none;border-radius:12px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;transition:opacity .2s;">
            <i class="bi bi-plus-circle-fill"></i> Submit Another Survey
          </button>
        </div>`;
      document.body.appendChild(overlay);
    }

    /* ─────────────────────────────────────────────────────────────
       OPEN CITY POPUP FOR NEW SURVEY (reset city & surveyor)
    ───────────────────────────────────────────────────────────── */
    // buka popup pilih kota buat survey baru
    function openCityPopupForNew() {
      // 1. Reset seluruh form
      resetForm();

      // 2. Reset state city & surveyor
      selectedCity     = null;
      selectedSurveyor = null;

      // 3. Reset input surveyor di popup
      const inpSurveyor = document.getElementById('inp-surveyor');
      if (inpSurveyor) {
        inpSurveyor.value = '';
        inpSurveyor.classList.remove('filled');
      }

      // 4. Reset city grid selection
      document.querySelectorAll('#city-grid-wrap .city-btn').forEach(function(btn) {
        btn.classList.remove('selected');
      });

      // 5. Reset tombol confirm
      const btnConfirm = document.getElementById('btn-city-confirm');
      const btnLabel   = document.getElementById('btn-city-label');
      if (btnConfirm) btnConfirm.disabled = true;
      if (btnLabel)   btnLabel.textContent = 'Confirm City';

      // 6. Sembunyikan card, tampilkan empty state
      document.getElementById('sv-card').style.display  = 'none';
      document.getElementById('sv-empty').style.display = 'block';

      // 7. Tampilkan popup city
      document.getElementById('city-overlay').classList.add('show');

      // 8. Simpan state kosong
      saveState();
    }

    /* ─────────────────────────────────────────────────────────────
       RESET FORM
    ───────────────────────────────────────────────────────────── */
    // reset semua field form
    function resetForm() {
      selectedBoundary = null; selectedFdt      = null; fdtEmpty = false; selectedPermitId = null;
      selectedWeather  = null; selectedPlan     = null;
      selectedPermit   = null; selectedBak      = null;
      capturedLat      = null; capturedLng      = null; capturedAcc = null;
      currentBoundaryIsPartial = false; selectedAreaDone = null;
      existingSurveyId    = null; existingPermit   = null;
      partialNotClearMode = false;    permitNowClear   = null;
      imgFatList       = [];   imgSelfieList    = [];
      imgKtpB64        = null;
      // Reset rain state
      rainImgList     = []; rainCapturedLat = null; rainCapturedLng = null; rainCapturedAcc = null;
      const rainSection = document.getElementById('rain-mode-section');
      if (rainSection) rainSection.style.display = 'none';
      resetRainPhotoUI();
      resetRainLocationUI();

      document.getElementById('inp-boundary').value = '';
      // Reset Project Type dropdown back to dimmed/placeholder state
      const ioSelReset = document.getElementById('sel-inner-outer');
      if (ioSelReset) {
        ioSelReset.value = '';
        ioSelReset.style.opacity       = '.45';
        ioSelReset.style.pointerEvents = 'none';
      }
      const ioHintReset = document.getElementById('inner-outer-hint');
      if (ioHintReset) ioHintReset.style.display = 'none';
      document.getElementById('inp-hp').value       = '';
      document.getElementById('fat-tbody').innerHTML = '';
      document.getElementById('cnt-fat').value       = 0;
      addFatRow(); // langsung 1 baris kosong setelah reset

      // Reset plan survey / area done UI
      document.getElementById('field-plan-survey').style.display  = 'block';
      document.getElementById('field-area-done').style.display    = 'none';
      document.getElementById('field-permit-clear').style.display = 'none';
      document.getElementById('btn-permit-now-yes').className = 'sv-toggle-btn';
      document.getElementById('btn-permit-now-no').className  = 'sv-toggle-btn';

      // Pastikan semua form section tampil (reset dari notclear-no mode)
      showFormSections(true);

      // Reset not-clear detail
      document.getElementById('notclear-detail').style.display = 'none';
      document.getElementById('inp-notclear-reason').value = '';
      document.getElementById('inp-notclear-nama').value   = '';
      document.getElementById('inp-notclear-nohp').value   = '';
      resetKtpPhoto();

      // Reset remark partial
      const rpEl = document.getElementById('field-remark-partial');
      if (rpEl) rpEl.style.display = 'none';
      const rpInp = document.getElementById('inp-remark-partial');
      if (rpInp) rpInp.value = '';
      const raEl = document.getElementById('field-remark-area-no');
      if (raEl) raEl.style.display = 'none';
      const raInp = document.getElementById('inp-remark-area-no');
      if (raInp) raInp.value = '';
      // Sembunyikan rainy locked note
      const rainyNote = document.getElementById('rainy-locked-note');
      if (rainyNote) rainyNote.style.display = 'none';

      document.getElementById('fdt-single-wrap').style.display = 'none';
      document.getElementById('fdt-multi-wrap').style.display  = 'none';
      document.getElementById('fdt-placeholder').style.display = 'block';
      document.getElementById('fdt-placeholder').textContent   = 'Select a boundary name first.';
      resetPermitIdUI('Pilih Boundary terlebih dahulu.');

      ['btn-sunny','btn-rainy','btn-partial','btn-sameday',
       'btn-area-yes','btn-area-no',
       'btn-permit-clear','btn-permit-notclear','btn-bak-n','btn-bak-y'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.className = 'sv-toggle-btn';
      });

      // Reset photos
      resetAllPhotos('fat');
      resetAllPhotos('selfie');

      // Reset location
      const locBox  = document.getElementById('location-box');
      const locText = document.getElementById('location-text');
      const locBtn  = document.getElementById('btn-location');
      if (locBox)  locBox.classList.remove('captured');
      if (locText) { locText.className = 'sv-location-text'; locText.textContent = 'Location not captured yet.'; }
      if (locBtn)  { locBtn.disabled = false; locBtn.innerHTML = '<i class="bi bi-crosshair"></i> Get Location'; }

      document.getElementById('btn-submit').disabled = true;
      document.getElementById('btn-submit').innerHTML = '<i class="bi bi-send-fill"></i> Submit Survey';
      document.getElementById('form-error').classList.remove('show');
      saveState();
    }

    /* ─────────────────────────────────────────────────────────────
       PERMIT
    ───────────────────────────────────────────────────────────── */
    let imgKtpB64 = null;

    // set permit clear/not clear
    function setPermit(val) {
      selectedPermit = val;
      document.getElementById('btn-permit-clear').className    = 'sv-toggle-btn' + (val === 'Clear'     ? ' active-sameday' : '');
      document.getElementById('btn-permit-notclear').className = 'sv-toggle-btn' + (val === 'Not Clear' ? ' active-partial'  : '');

      const detail = document.getElementById('notclear-detail');
      if (val === 'Not Clear') {
        detail.style.display = 'block';
      } else {
        detail.style.display = 'none';
        // clear not-clear fields on switch back to Clear
        document.getElementById('inp-notclear-reason').value = '';
        document.getElementById('inp-notclear-nama').value   = '';
        document.getElementById('inp-notclear-nohp').value   = '';
        resetKtpPhoto();
      }
      validateForm();
    }

    /* ─────────────────────────────────────────────────────────────
       COMPRESS IMAGE — resize + re-encode JPEG via Canvas
       maxW/maxH: batas dimensi (px), quality: 0.0–1.0
    ───────────────────────────────────────────────────────────── */
    function compressImage(file, maxW, maxH, quality) {
      return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = (e) => {
          const img = new Image();
          img.onload = () => {
            let w = img.width, h = img.height;
            if (w > maxW || h > maxH) {
              const ratio = Math.min(maxW / w, maxH / h);
              w = Math.round(w * ratio);
              h = Math.round(h * ratio);
            }
            const canvas = document.createElement('canvas');
            canvas.width  = w;
            canvas.height = h;
            canvas.getContext('2d').drawImage(img, 0, 0, w, h);
            resolve(canvas.toDataURL('image/jpeg', quality));
          };
          img.src = e.target.result;
        };
        reader.readAsDataURL(file);
      });
    }

    // handle foto KTP abis diambil
    function onKtpCapture(input) {
      const file = input.files && input.files[0];
      if (!file) return;
      compressImage(file, 1280, 1280, 0.75).then((b64) => {
        imgKtpB64 = b64;
        const prev   = document.getElementById('prev-ktp');
        const ph     = document.getElementById('ph-ktp');
        const retake = document.getElementById('retake-ktp');
        const wrap   = document.getElementById('wrap-ktp');
        prev.src = imgKtpB64;
        prev.classList.add('show');
        ph.style.display = 'none';
        retake.classList.add('show');
        wrap.classList.add('has-image');
      });
    }

    // reset foto KTP
    function resetKtpPhoto() {
      imgKtpB64 = null;
      const prev   = document.getElementById('prev-ktp');
      const ph     = document.getElementById('ph-ktp');
      const retake = document.getElementById('retake-ktp');
      const wrap   = document.getElementById('wrap-ktp');
      if (prev)   { prev.src = ''; prev.classList.remove('show'); }
      if (ph)     ph.style.display = '';
      if (retake) retake.classList.remove('show');
      if (wrap)   wrap.classList.remove('has-image');
    }

    /* ─────────────────────────────────────────────────────────────
       NEED NEW BAK
    ───────────────────────────────────────────────────────────── */
    // set jawaban butuh BAK baru apa nggak
    function setBak(val) {
      selectedBak = val;
      document.getElementById('btn-bak-n').className = 'sv-toggle-btn' + (val === 'N' ? ' active-sameday' : '');
      document.getElementById('btn-bak-y').className = 'sv-toggle-btn' + (val === 'Y' ? ' active-partial'  : '');
      validateForm();
    }

    /* ─────────────────────────────────────────────────────────────
       MULTI-PHOTO CAPTURE
    ───────────────────────────────────────────────────────────── */
    const MAX_PHOTOS = 10;

    // mulai nambah foto fat/selfie
    function addPhoto(type) {
      const list = type === 'fat' ? imgFatList : imgSelfieList;
      if (list.length >= MAX_PHOTOS) return;
      openPhotoPicker(type);
    }

    // handle foto fat/selfie abis diambil
    function onPhotoCapture(input, type) {
      const file = input.files && input.files[0];
      if (!file) return;
      compressImage(file, 1920, 1920, 0.80).then((b64) => {
        const list = type === 'fat' ? imgFatList : imgSelfieList;
        const idx  = list.length;
        list.push(b64);
        renderPhotoItem(type, b64, idx);
        updatePhotoCounter(type);
        validateForm();
      });
    }

    // tampilin 1 foto di galeri
    function renderPhotoItem(type, b64, idx) {
      const listEl = document.getElementById(`list-${type}`);
      const item   = document.createElement('div');
      item.className = 'sv-photo-item';
      item.id        = `photo-item-${type}-${idx}`;
      item.innerHTML = `
        <span class="sv-photo-badge">#${idx + 1}</span>
        <img src="${b64}" alt="Photo ${idx+1}" style="width:100%;max-height:180px;object-fit:cover;display:block;">
        <div class="sv-photo-item-actions">
          <button class="sv-photo-item-del" onclick="removePhoto('${type}',${idx})">
            <i class="bi bi-trash3-fill"></i> Hapus
          </button>
        </div>`;
      listEl.appendChild(item);
    }

    // hapus foto dari galeri
    function removePhoto(type, idx) {
      const list = type === 'fat' ? imgFatList : imgSelfieList;
      list.splice(idx, 1);
      // Re-render all items for this type
      const listEl = document.getElementById(`list-${type}`);
      listEl.innerHTML = '';
      list.forEach((b64, i) => renderPhotoItem(type, b64, i));
      updatePhotoCounter(type);
      validateForm();
    }

    // update counter jumlah foto
    function updatePhotoCounter(type) {
      const list    = type === 'fat' ? imgFatList : imgSelfieList;
      const counter = document.getElementById(`counter-${type}`);
      const addBtn  = document.getElementById(`btn-add-${type}`);
      if (counter) counter.textContent = `${list.length} foto${list.length >= 1 ? ' ✓' : ''}`;
      if (addBtn)  addBtn.disabled = list.length >= MAX_PHOTOS;
    }

    // hapus semua foto satu jenis
    function resetAllPhotos(type) {
      if (type === 'fat')    imgFatList    = [];
      else                   imgSelfieList = [];
      const listEl = document.getElementById(`list-${type}`);
      if (listEl) listEl.innerHTML = '';
      updatePhotoCounter(type);
    }

    // Keep old names for backward-compat with restoreState
    function applyPhotoPreview(type, b64) {
      const list = type === 'fat' ? imgFatList : imgSelfieList;
      if (!list.includes(b64)) {
        const idx = list.length;
        list.push(b64);
        renderPhotoItem(type, b64, idx);
        updatePhotoCounter(type);
      }
    }
    // alias resetAllPhotos biar kompatibel
    function resetPhotoUI(type) { resetAllPhotos(type); }

    /* ─────────────────────────────────────────────────────────────
       LOCATION
    ───────────────────────────────────────────────────────────── */
    // ambil lokasi GPS user
    function captureLocation() {
      const btn  = document.getElementById('btn-location');
      const text = document.getElementById('location-text');
      const box  = document.getElementById('location-box');

      if (!navigator.geolocation) {
        text.textContent = '⚠ Geolocation is not supported by this browser.';
        return;
      }

      btn.disabled = true;
      btn.innerHTML = '<span class="sv-spinner" style="border-top-color:#fff;border-color:rgba(255,255,255,.3);"></span> Getting…';
      text.textContent = 'Requesting location access…';

      navigator.geolocation.getCurrentPosition(
        (pos) => {
          capturedLat = pos.coords.latitude;
          capturedLng = pos.coords.longitude;
          capturedAcc = pos.coords.accuracy;
          applyLocationUI();
          validateForm();
        },
        (err) => {
          btn.disabled = false;
          btn.innerHTML = '<i class="bi bi-crosshair"></i> Retry';
          const msgs = {1:'Permission denied.', 2:'Position unavailable.', 3:'Request timed out.'};
          text.textContent = '⚠ ' + (msgs[err.code] || 'Location error.');
        },
        { enableHighAccuracy: true, timeout: 15000 }
      );
    }

    // tampilin lokasi yang udah ke-capture
    function applyLocationUI() {
      const btn  = document.getElementById('btn-location');
      const text = document.getElementById('location-text');
      const box  = document.getElementById('location-box');
      text.className   = 'sv-location-text captured';
      text.textContent = `${capturedLat.toFixed(6)}, ${capturedLng.toFixed(6)}  (±${Math.round(capturedAcc)}m)`;
      box.classList.add('captured');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Refresh';
    }

    /* ─────────────────────────────────────────────────────────────
       HELPERS
    ───────────────────────────────────────────────────────────── */
    // escape karakter HTML biar aman
    function escHtml(s) {
      return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }
    // escape karakter buat regex
    function escRx(s) {
      try { return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'); }
      catch(e) { return ''; }
    }

    /* ─────────────────────────────────────────────────────────────
       INIT — restore state first, then load cities
    ───────────────────────────────────────────────────────────── */
    const restored = restoreState();
    loadSurveyors();
    loadCities();
    if (!restored) {
      // Fresh start — show city popup (already shown by default via HTML)
    }

    /* ─────────────────────────────────────────────────────────────
       SESSION MANAGEMENT
       - Logout hanya jika idle 30 menit ATAU klik tombol logout
       - Keep-alive ping ke server setiap 10 menit selama aktif
       - Idle timer reset setiap ada interaksi user
    ───────────────────────────────────────────────────────────── */
    const IDLE_LIMIT_MS  = 30 * 60 * 1000;   // 30 menit
    const PING_INTERVAL  = 10 * 60 * 1000;   // ping tiap 10 menit
    const WARN_BEFORE_MS =  2 * 60 * 1000;   // peringatkan 2 menit sebelum logout
    const PING_URL       = '../../API/survey_rbl/survey_rbl.php?action=ping';

    let idleTimer   = null;
    let warnTimer   = null;
    let pingTimer   = null;
    let warnShown   = false;

    // ── Idle warning overlay ─────────────────────────────────
    const warnOverlay = document.createElement('div');
    warnOverlay.id = 'idle-warn-overlay';
    warnOverlay.style.cssText = `
      position:fixed;inset:0;z-index:99999;
      background:rgba(30,27,75,.65);backdrop-filter:blur(4px);
      display:none;align-items:center;justify-content:center;padding:20px;
    `;
    warnOverlay.innerHTML = `
      <div style="background:#fff;border-radius:20px;padding:32px 28px;width:100%;max-width:360px;
                  box-shadow:0 24px 64px rgba(30,27,75,.3);text-align:center;">
        <div style="width:52px;height:52px;border-radius:14px;background:#fef3c7;
                    display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
          <i class="bi bi-clock-history" style="font-size:24px;color:#d97706;"></i>
        </div>
        <p style="font-size:17px;font-weight:800;color:#1e1b4b;margin-bottom:8px;">Sesi akan berakhir</p>
        <p style="font-size:13px;color:#6b7280;margin-bottom:6px;line-height:1.55;">
          Tidak ada aktivitas terdeteksi.<br>Anda akan otomatis logout dalam
        </p>
        <p id="idle-countdown" style="font-size:32px;font-weight:800;color:#d97706;margin-bottom:20px;">2:00</p>
        <button id="btn-stay" style="width:100%;padding:13px;background:#4f46e5;border:none;
                border-radius:12px;color:#fff;font-family:inherit;font-size:15px;font-weight:700;
                cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;">
          <i class="bi bi-hand-index-thumb"></i> Tetap Login
        </button>
      </div>
    `;
    document.body.appendChild(warnOverlay);

    let countdownInterval = null;

    // munculin peringatan sesi mau habis
    function showIdleWarning() {
      warnShown = true;
      warnOverlay.style.display = 'flex';
      let secs = Math.floor(WARN_BEFORE_MS / 1000);
      updateCountdown(secs);
      countdownInterval = setInterval(() => {
        secs--;
        updateCountdown(secs);
        if (secs <= 0) {
          clearInterval(countdownInterval);
          doLogout();
        }
      }, 1000);
    }

    // update angka countdown logout
    function updateCountdown(secs) {
      const m = String(Math.floor(secs / 60)).padStart(1,'0');
      const s = String(secs % 60).padStart(2,'0');
      const el = document.getElementById('idle-countdown');
      if (el) el.textContent = `${m}:${s}`;
    }

    // tutup peringatan idle
    function hideIdleWarning() {
      warnShown = false;
      warnOverlay.style.display = 'none';
      clearInterval(countdownInterval);
    }

    document.getElementById('btn-stay')?.addEventListener('click', () => {
      resetIdleTimer();
      hideIdleWarning();
      pingServer(); // immediately refresh session
    });

    // ── Reset idle timer on any user activity ────────────────
    function resetIdleTimer() {
      clearTimeout(idleTimer);
      clearTimeout(warnTimer);
      if (warnShown) hideIdleWarning();

      // Warn 2 minutes before logout
      warnTimer = setTimeout(showIdleWarning, IDLE_LIMIT_MS - WARN_BEFORE_MS);
      // Actually logout after full idle period
      idleTimer = setTimeout(doLogout, IDLE_LIMIT_MS);
    }

    // Track all user interactions
    ['mousemove','mousedown','keydown','touchstart','touchmove','scroll','click','focus']
      .forEach(evt => document.addEventListener(evt, resetIdleTimer, { passive: true }));

    // ── Keep-alive ping ──────────────────────────────────────
    function pingServer() {
      fetch('../../API/survey_rbl/survey_rbl.php?action=ping', {
        method: 'GET', credentials: 'same-origin',
      }).catch(() => { /* silent — session may have expired */ });
    }

    pingTimer = setInterval(pingServer, PING_INTERVAL);

    // ── Logout functions ─────────────────────────────────────
    function confirmLogout() {
      document.getElementById('logout-overlay').classList.add('show');
    }
    // eksekusi logout & redirect
    function doLogout() {
      clearTimeout(idleTimer);
      clearTimeout(warnTimer);
      clearInterval(pingTimer);
      clearInterval(countdownInterval);
      clearState();
      window.location.href = '../logout.php';
    }

    // buka popup konfirmasi ganti kota
    function openChangeCityPopup() {
      document.getElementById('change-city-overlay').classList.add('show');
    }
    // eksekusi ganti kota + reset form
    function doChangeCity() {
      // Tutup popup konfirmasi
      document.getElementById('change-city-overlay').classList.remove('show');
      // Reset seluruh form & state city/surveyor
      resetForm();
      selectedCity     = null;
      selectedSurveyor = null;
      clearState();
      // Sembunyikan survey card, tampilkan empty state
      document.getElementById('sv-card').style.display  = 'none';
      document.getElementById('sv-empty').style.display = 'block';
      // Reset badge
      document.getElementById('badge-city').textContent     = '—';
      document.getElementById('badge-surveyor').textContent = '—';
      // Reset surveyor combo input di popup
      document.getElementById('inp-surveyor').value = '';
      // Reset city grid selection
      document.querySelectorAll('.city-btn.selected').forEach(b => b.classList.remove('selected'));
      const confirmBtn = document.getElementById('btn-city-confirm');
      if (confirmBtn) { confirmBtn.disabled = true; }
      const cityLabel = document.getElementById('btn-city-label');
      if (cityLabel) { cityLabel.textContent = 'Confirm City'; }
      // Buka popup city/surveyor
      document.getElementById('city-overlay').classList.add('show');
    }

    // Start idle timer on page load
    resetIdleTimer();
  </script>

  <!-- ══════════════════════════════════════════
       PHOTO SOURCE PICKER BOTTOM SHEET
  ══════════════════════════════════════════ -->
  <div id="photo-picker-sheet" class="sv-photo-picker-sheet" onclick="closePhotoPicker(event)">
    <div class="sv-photo-picker-box">
      <div class="sv-photo-picker-handle"></div>
      <p class="sv-photo-picker-title">Pilih Sumber Foto</p>
      <div class="sv-photo-picker-btns">
        <button class="sv-photo-picker-btn" onclick="triggerPickerSource('file')">
          <i class="bi bi-image-fill"></i>
          <span>Galeri</span>
          <small>Dari folder foto</small>
        </button>
        <button class="sv-photo-picker-btn" onclick="triggerPickerSource('cam')">
          <i class="bi bi-camera-fill"></i>
          <span>Kamera</span>
          <small>Ambil foto baru</small>
        </button>
      </div>
      <button class="sv-photo-picker-cancel" onclick="closePhotoPicker()">Batal</button>
    </div>
  </div>

  <script>
    /* ── PHOTO SOURCE PICKER ─────────────────────────────────── */
    let _pickerTarget = null; // 'fat' | 'selfie' | 'ktp' | 'evidence'

    // buka bottom sheet pilih sumber foto
    function openPhotoPicker(target) {
      _pickerTarget = target;
      document.getElementById('photo-picker-sheet').classList.add('show');
    }

    // tutup bottom sheet foto
    function closePhotoPicker(e) {
      // Close only when clicking backdrop (not the box itself)
      if (e && e.target !== document.getElementById('photo-picker-sheet')) return;
      document.getElementById('photo-picker-sheet').classList.remove('show');
      _pickerTarget = null;
    }

    // buka kamera/galeri sesuai pilihan user
    function triggerPickerSource(source) {
      document.getElementById('photo-picker-sheet').classList.remove('show');
      if (!_pickerTarget) return;

      // 'cam' → input id: cam-{target}  (pakai capture, langsung kamera)
      // 'file' → input id: file-{target} (tanpa capture, buka galeri/file manager)
      const inputId = (source === 'cam' ? 'cam-' : 'file-') + _pickerTarget;
      const inp = document.getElementById(inputId);
      if (!inp) return;
      inp.value = ''; // reset agar file yang sama bisa dipilih ulang
      inp.click();
      _pickerTarget = null;
    }
  </script>

</body>
</html>