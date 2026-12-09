<?php
/* ============================================================
   CLOSURE SURVEY — VERSION 2
   Perbaikan dibanding file v1:
   1. Header no-store → Android tidak memakai HTML/JS lama dari cache.
   2. SS_KEY naik ke v4 → state rollback lama (v3) tidak dipulihkan.
   3. restoreState() direkonsiliasi dengan get_boundary_meta() saat load.
   4. Preflight HTTPS/GPS + pesan validasi Location lebih jelas.
   5. Notifikasi eksplisit saat jawaban di-auto "Ya, Finished".
   6. Pakai API v2 (submit_v2): jawaban 'No' eksplisit tidak ditimpa 'Yes'.
   7. Foto: disamakan dengan v1 — payload 10 MB, kompresi agresif file > 10 MB, kompres ulang otomatis.
   ============================================================ */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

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
    !str_contains($_SESSION['access'], 'survey (Closure)') &&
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
  <title>Closure Survey — Input Page (v2)</title>

  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">

  <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../../assets/css/main.css?v=2" rel="stylesheet">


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
       CLOSURE DETAIL CARDS
    ══════════════════════════════════════════ */
    .cl-card {
      border: 1.5px solid var(--sv-border); border-radius: 14px;
      background: #fff; padding: 14px; margin-bottom: 14px;
    }
    .cl-card-head {
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 12px;
    }
    .cl-card-num {
      display: inline-flex; align-items: center; gap: 7px;
      font-size: 13px; font-weight: 800; color: var(--sv-primary);
      background: var(--sv-light); border-radius: 8px; padding: 5px 10px;
    }
    .cl-del {
      background: none; border: none; cursor: pointer; padding: 6px 8px;
      color: #dc2626; font-size: 16px; line-height: 1; opacity: .75;
    }
    .cl-del:hover { opacity: 1; }
    .cl-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 14px; }
    .cl-grid .cl-full { grid-column: 1 / -1; }
    .cl-f { min-width: 0; }
    .cl-select {
      width: 100%; padding: 11px 34px 11px 14px;
      border: 1.5px solid #e5e7eb; border-radius: 9px;
      font-family: inherit; font-size: 16px; color: var(--sv-text);
      background-color: #fafafa; outline: none; cursor: pointer;
      appearance: none; -webkit-appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%236b7280' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19.5 8.25l-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E");
      background-repeat: no-repeat; background-position: right 12px center; background-size: 14px;
    }
    .cl-select:focus { border-color: var(--sv-primary); background-color: #fff; box-shadow: 0 0 0 3px rgba(79,70,229,.1); }

    .cl-photo-box {
      border: 1.5px dashed #d1d5db; border-radius: 10px; background: #f9fafb;
      overflow: hidden;
    }
    .cl-photo-box.has-image { border-style: solid; border-color: var(--sv-primary); background: #000; }
    .cl-photo-box img { width: 100%; max-height: 190px; object-fit: cover; display: block; }
    .cl-photo-empty {
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      gap: 4px; padding: 18px 10px; color: var(--sv-muted); font-size: 12px; font-weight: 500;
    }
    .cl-photo-empty i { font-size: 26px; }
    .cl-photo-actions { display: flex; gap: 8px; margin-top: 8px; }
    .cl-photo-btn {
      flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      padding: 9px 8px; min-height: 42px;
      background: var(--sv-light); border: 1.5px solid var(--sv-border); border-radius: 9px;
      font-family: inherit; font-size: 12.5px; font-weight: 700; color: var(--sv-primary);
      cursor: pointer;
    }
    .cl-photo-btn:active { background: #ddd6fe; }
    .cl-photo-btn.danger { flex: 0 0 auto; color: #dc2626; background: #fef2f2; border-color: #fecaca; }
    .cl-photo-btn:disabled { opacity: .5; cursor: not-allowed; }

    .cl-f.cl-invalid .sv-input,
    .cl-f.cl-invalid .cl-select { border-color: var(--sv-error) !important; background-color: #fff5f5 !important; }
    .cl-f.cl-invalid .cl-photo-box:not(.has-image),
    .cl-f.cl-invalid .sv-location-box {
      border-color: var(--sv-error) !important; background: #fff5f5 !important;
      box-shadow: 0 0 0 3px rgba(220,38,38,.12);
    }
    .cl-err { display: none; margin-top: 10px; font-size: 11.5px; font-weight: 600; color: var(--sv-error); }

    @media (max-width: 599px) {
      .cl-grid { grid-template-columns: 1fr; }
    }

    /* ── Closure Details: tampilan tabel sederhana ── */
    .cl-table-wrap { overflow: hidden; border: 1.5px solid var(--sv-border); border-radius: 12px; background: #fff; }
    table.cl-table { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: 13px; }
    table.cl-table th:nth-child(1) { width: 5%; }
    table.cl-table th:nth-child(2) { width: 10%; }
    table.cl-table th:nth-child(3) { width: 10%; }
    table.cl-table th:nth-child(4), table.cl-table th:nth-child(5) { width: 13%; }
    table.cl-table th:nth-child(6) { width: 43%; }
    table.cl-table th:nth-child(7) { width: 6%; }
    table.cl-table thead th {
      background: var(--sv-light); color: var(--sv-primary); font-size: 11px; font-weight: 800;
      text-transform: uppercase; letter-spacing: .2px; text-align: left;
      padding: 10px 6px; border-bottom: 1.5px solid var(--sv-border);
    }
    table.cl-table tbody td { padding: 8px 6px; vertical-align: middle; min-width: 0; border-bottom: 1px solid #eef0f6; }
    table.cl-table tbody:last-child tr:last-child td { border-bottom: none; }
    /* baris closure yang sudah tersubmit (terkunci) */
    table.cl-table tbody.cl-locked { background: #f6f7fb; }
    .cl-locked-val { font-size: 14px; font-weight: 700; color: var(--sv-dark); }
    .cl-locked-badge { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 700; color: var(--sv-success); }
    .cl-lock-ico { color: var(--sv-muted); font-size: 15px; }
    .cl-edit-badge {
      display: inline-flex; align-items: center; gap: 4px; margin-top: 4px;
      padding: 2px 7px; border-radius: 100px; font-size: 9.5px; font-weight: 800;
      text-transform: uppercase; letter-spacing: .3px;
      color: #15803d; background: #dcfce7;
    }
    table.cl-table tbody.cl-edit-row { background: #f0fdf9; }
    .cl-n { font-weight: 800; color: var(--sv-primary); white-space: nowrap; }
    table.cl-table .sv-input { padding: 9px 8px; min-height: 40px; width: 100%; }
    table.cl-table .cl-select { padding: 9px 22px 9px 8px; width: 100%; min-width: 0; background-position: right 7px center; background-size: 12px; }
    .cl-up-btn, .cl-loc-btn {
      display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      padding: 8px 6px; min-height: 40px; border-radius: 9px; cursor: pointer;
      font-family: inherit; font-size: 12px; font-weight: 700; max-width: 100%;
      background: var(--sv-light); border: 1.5px solid var(--sv-border); color: var(--sv-primary);
    }
    .cl-up-btn:active, .cl-loc-btn:active { background: #ddd6fe; }
    .cl-up-btn.done { background: var(--sv-success-bg); border-color: #a7f3d0; color: var(--sv-success); }
    .cl-loc-btn:disabled { opacity: .5; cursor: not-allowed; }
    .cl-loc-text { font-size: 11px; color: var(--sv-muted); margin-bottom: 5px; word-break: break-word; }
    .cl-loc-text.captured { color: var(--sv-dark); font-weight: 600; }
    td.cl-f.cl-invalid { background: #fff5f5; }
    td.cl-f.cl-invalid .cl-up-btn, td.cl-f.cl-invalid .cl-loc-btn { border-color: var(--sv-error); color: var(--sv-error); background: #fff; }
    .cl-summary { display: flex; gap: 12px; margin-top: 12px; flex-wrap: wrap; }
    .cl-sum-item { flex: 1 1 140px; background: var(--sv-light); border: 1.5px solid var(--sv-border); border-radius: 12px; padding: 10px 14px; }
    .cl-sum-label { display: block; font-size: 11px; font-weight: 800; color: var(--sv-muted); text-transform: uppercase; letter-spacing: .3px; margin-bottom: 2px; }
    .cl-sum-val { font-size: 20px; font-weight: 800; color: var(--sv-primary); }
    tr.cl-err-tr { display: none; }
    tr.cl-err-tr.show { display: table-row; }
    tr.cl-err-tr td { padding: 0 8px 8px; border-bottom: 1px solid #eef0f6; }
    tr.cl-err-tr .cl-err { margin-top: 0; }
    @media (max-width: 699px) {
      .cl-table-wrap { border: none; background: transparent; border-radius: 0; }
      table.cl-table, table.cl-table tbody { display: block; width: 100%; }
      table.cl-table thead { display: none; }
      table.cl-table tbody {
        border: 1.5px solid var(--sv-border); border-radius: 12px; background: #fff;
        padding: 12px; margin-bottom: 12px;
      }
      table.cl-table tbody tr:not(.cl-err-tr) { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 12px; align-items: end; }
      table.cl-table tbody td { display: block; padding: 0; border: none; }
      table.cl-table tbody td[data-label]::before {
        content: attr(data-label); display: block; margin-bottom: 4px;
        font-size: 11px; font-weight: 800; color: var(--sv-muted); text-transform: uppercase; letter-spacing: .3px;
      }
      table.cl-table td.cl-n { grid-column: 1; grid-row: 1; font-size: 14px; }
      table.cl-table td.cl-del-cell { grid-column: 2; grid-row: 1; justify-self: end; }
      table.cl-table td[data-f="location"] { grid-column: 1 / -1; }
      table.cl-table .sv-input, table.cl-table .cl-select, .cl-up-btn, .cl-loc-btn { width: 100%; font-size: 16px; }
      .cl-up-btn, .cl-loc-btn { font-size: 13px; min-height: 44px; }
      .cl-loc-text { font-size: 12px; }
      tr.cl-err-tr.show { display: block; }
      table.cl-table tr.cl-err-tr td { display: block; padding: 8px 0 0; border: none; }
    }
    .ph-opt {
      width: 100%; display: flex; align-items: center; gap: 12px; padding: 14px 16px; margin-bottom: 10px;
      background: #fff; border: 1.5px solid var(--sv-border); border-radius: 12px; cursor: pointer;
      font-family: inherit; font-size: 14.5px; font-weight: 700; color: var(--sv-text); text-align: left;
    }
    .ph-opt i { font-size: 22px; color: var(--sv-primary); }
    .ph-opt:active { background: var(--sv-light); }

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

      /* CLOSURE-SPECIFIC: boundary row stacks on mobile */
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
        <div class="sv-header-title">Closure Survey</div>
        <div class="sv-header-sub">Closure Survey Input Form</div>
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


  <!-- ── POPUP SUMBER FOTO (kamera / file manager) ── -->
  <div class="sv-overlay" id="photo-source-overlay" onclick="if(event.target===this) closePhotoSource()">
    <div class="sv-popup" style="max-width:400px;">
      <button class="sv-popup-close" onclick="closePhotoSource()" title="Tutup"><i class="bi bi-x-lg"></i></button>
      <p class="sv-popup-title" id="photo-source-title">Upload Foto</p>
      <p class="sv-popup-sub" id="photo-source-sub">Pilih sumber foto</p>
      <button type="button" class="ph-opt" onclick="pickPhoto('camera')"><i class="bi bi-camera-fill"></i> Buka Kamera</button>
      <button type="button" class="ph-opt" onclick="pickPhoto('file')"><i class="bi bi-folder2-open"></i> Pilih dari File Manager</button>
      <input type="file" id="cl-input-cam"  accept="image/*" capture="environment" hidden onchange="onClosurePhotoPicked(this)">
      <input type="file" id="cl-input-file" accept="image/*" hidden onchange="onClosurePhotoPicked(this)">
    </div>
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

  <!-- ── GANTI REGION CONFIRMATION POPUP ── -->
  <div class="sv-overlay" id="change-city-overlay">
    <div class="sv-popup" style="max-width:360px;text-align:center;">
      <div class="sv-popup-icon" style="background:#ede9fe;">
        <i class="bi bi-arrow-repeat" style="color:#4f46e5;"></i>
      </div>
      <p class="sv-popup-title">Ganti Region?</p>
      <p class="sv-popup-sub">Semua data yang sudah diisi pada form ini akan <strong>direset</strong>.<br>Lanjutkan?</p>
      <div style="display:flex;gap:10px;">
        <button onclick="document.getElementById('change-city-overlay').classList.remove('show')"
          style="flex:1;padding:11px;background:#f3f4f6;border:none;border-radius:10px;font-family:inherit;font-size:14px;font-weight:600;color:#374151;cursor:pointer;">
          Batal
        </button>
        <button onclick="doChangeCity()"
          style="flex:1;padding:11px;background:#4f46e5;border:none;border-radius:10px;font-family:inherit;font-size:14px;font-weight:700;color:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:7px;">
          <i class="bi bi-arrow-repeat"></i> Ganti Region
        </button>
      </div>
    </div>
  </div>

  <!-- ── REGION SELECTION POPUP ── -->
  <div class="sv-overlay show" id="city-overlay">
      <div class="sv-popup">
        <button class="sv-popup-close" onclick="confirmLogout()" title="Logout"><i class="bi bi-box-arrow-right"></i></button>
        <div class="sv-popup-icon"><i class="bi bi-geo-alt-fill"></i></div>
        <p class="sv-popup-title">Pilih Region yang Akan Di Splicing</p>
      <p class="sv-popup-sub">Pilih region yang akan Anda splicing hari ini.<br>Hanya region yang termasuk dalam cakupan contractor Anda yang ditampilkan.</p>

      <div class="sv-error-box" id="city-error">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span id="city-error-text">Gagal memuat daftar region.</span>
      </div>

      <div id="city-grid-wrap">
        <div class="city-loading"><span class="sv-spinner"></span> Memuat daftar region...</div>
      </div>

      <button class="btn-sv-popup" id="btn-city-confirm" disabled>
        <i class="bi bi-check-circle-fill"></i>
        <span id="btn-city-label">Confirm Region</span>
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
      <h3>Closure Splicing Form</h3>
      <p>Silakan pilih region terlebih dahulu untuk mulai mengisi form.</p>
    </div>

    <!-- Survey Card (shown after city selected) -->
    <div class="sv-card" id="sv-card">
      <div class="sv-card-header">
        <div>
          <p class="sv-card-title">Splicing Form</p>
          <p style="font-size:12px;color:var(--sv-muted);margin:3px 0 0;">Pastikan seluruh kolom diisi dengan benar sebelum mengirimkan form.</p>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
          <div class="sv-card-badge">
            <i class="bi bi-geo-alt-fill"></i>
            <span id="badge-city">—</span>
          </div>
          <div class="sv-card-badge" title="Closure Survey versi 2">
            <i class="bi bi-lightning-charge-fill"></i>
            <span>v2</span>
          </div>
          <button onclick="openChangeCityPopup()" title="Ganti Region"
            style="display:flex;align-items:center;gap:5px;padding:6px 11px;border-radius:8px;
                   border:1.5px solid #e0e7ff;background:#f5f3ff;cursor:pointer;
                   font-family:inherit;font-size:11px;font-weight:600;color:#4f46e5;
                   white-space:nowrap;transition:background .15s,border-color .15s;"
            onmouseover="this.style.background='#eef2ff';this.style.borderColor='#a5b4fc';"
            onmouseout="this.style.background='#f5f3ff';this.style.borderColor='#e0e7ff';">
            <i class="bi bi-arrow-repeat" style="font-size:13px;"></i>
            Ganti Region
          </button>
        </div>
      </div>

      <div class="sv-card-body">

        <div class="sv-error-box" id="form-error">
          <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;"></i>
          <span id="form-error-text">Silakan lengkapi seluruh kolom yang wajib diisi.</span>
        </div>

        <!-- ── CLUSTER NAME ── -->
        <div class="sv-field" id="field-boundary">
          <label class="sv-label">Cluster Name</label>
          <div class="sv-combo-wrap" id="wrap-boundary">
            <input id="inp-boundary" type="text" class="sv-input" placeholder="Search cluster…" autocomplete="off">
            <div class="sv-combo-chevron" id="chev-boundary">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
              </svg>
            </div>
            <div class="sv-combo-dropdown" id="drop-boundary"></div>
          </div>
          <span class="sv-field-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib diisi</span>
        </div>

        <!-- ── CLUSTER ID ── -->
        <div class="sv-field" id="field-cluster-id">
          <label class="sv-label">Cluster ID</label>
          <div id="clusterid-single-wrap" style="display:none;">
            <input id="inp-clusterid-single" type="text" class="sv-input auto-filled" readonly>
          </div>
          <div id="clusterid-multi-wrap" style="display:none;">
            <div class="sv-combo-wrap" id="wrap-clusterid">
              <input id="inp-clusterid" type="text" class="sv-input" placeholder="Select Cluster ID…" autocomplete="off">
              <div class="sv-combo-chevron" id="chev-clusterid">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                </svg>
              </div>
              <div class="sv-combo-dropdown" id="drop-clusterid"></div>
            </div>
          </div>
          <span class="sv-field-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib diisi</span>
          <div id="clusterid-placeholder" style="color:var(--sv-muted);font-size:13px;padding:10px 0;">
            Pilih Cluster Name terlebih dahulu.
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
            Isi Cluster Name terlebih dahulu.
          </div>
        </div>

        <!-- ── PID FEEDER (setelah FDT ID; sumber summary_closure.pid_feeder) ── -->
        <div class="sv-field" id="field-pid">
          <label class="sv-label">PID Feeder</label>
          <div id="pid-single-wrap" style="display:none;">
            <input id="inp-pid-single" type="text" class="sv-input auto-filled" readonly>
          </div>
          <div id="pid-multi-wrap" style="display:none;">
            <div class="sv-combo-wrap" id="wrap-pid">
              <input id="inp-pid" type="text" class="sv-input" placeholder="Select PID Feeder…" autocomplete="off">
              <div class="sv-combo-chevron" id="chev-pid">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                </svg>
              </div>
              <div class="sv-combo-dropdown" id="drop-pid"></div>
            </div>
          </div>
          <span class="sv-field-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib diisi</span>
          <div id="pid-placeholder" style="color:var(--sv-muted);font-size:13px;padding:10px 0;">
            Pilih FDT ID terlebih dahulu.
          </div>
        </div>

        <hr class="sv-divider" id="sv-divider-top-closure">

        <!-- ── CLOSURE DETAILS ── -->
        <div id="closure-section-wrap">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px;">
          <div>
            <p style="font-size:13px;font-weight:700;color:var(--sv-text);margin-bottom:2px;">Closure Details</p>
            <p style="font-size:12px;color:var(--sv-muted);margin:0;">Jumlah baris mengikuti <em>plan closure qty</em> area terpilih. <span id="closure-add-hint">Anda tetap bisa menambah (<strong>+ Add Closure</strong>) atau menghapus baris. </span>Baris yang dibiarkan kosong tidak akan ikut tersubmit. Total Point dihitung otomatis dari Core (setiap kelipatan 12 core = 1 titik).<span id="closure-qty-hint" style="display:none;font-weight:700;color:var(--sv-primary);"></span></p>
          </div>
          <button type="button" id="btn-add-closure" onclick="addClosureRow(true)"
            style="display:inline-flex;align-items:center;gap:6px;
                   padding:8px 14px;background:var(--sv-light);border:1.5px solid var(--sv-border);
                   border-radius:9px;font-family:inherit;font-size:13px;font-weight:700;
                   color:var(--sv-primary);cursor:pointer;white-space:nowrap;transition:background .15s;">
            <i class="bi bi-plus-circle-fill"></i> Add Closure
          </button>
        </div>

        <div class="cl-table-wrap">
          <table class="cl-table" id="closure-list">
            <thead>
              <tr>
                <th>#</th><th>Core</th><th>Total Point</th>
                <th>Evidence Before</th><th>Evidence After</th><th>Location</th><th></th>
              </tr>
            </thead>
          </table>
        </div>
        <span class="sv-field-error-label" id="closure-error-label"><i class="bi bi-exclamation-circle-fill"></i> Wajib: isi minimal 1 closure</span>

        <!-- ── SUMMARY (total keseluruhan, termasuk closure yang sudah tersubmit) ── -->
        <div class="cl-summary" id="closure-summary">
          <div class="cl-sum-item"><span class="cl-sum-label">Total Closure</span><span class="cl-sum-val" id="sum-total-closure">0</span></div>
          <div class="cl-sum-item"><span class="cl-sum-label">Total Point</span><span class="cl-sum-val" id="sum-total-point">0</span></div>
        </div>
        </div><!-- /closure-section-wrap -->

        <!-- ── PLAN SURVEY (tampil jika cluster belum punya record Partial) ── -->
        <div class="sv-field" id="field-plan-survey">
          <label class="sv-label">Apakah seluruh Closure sudah selesai?</label>
          <div class="sv-toggle-group">
            <button class="sv-toggle-btn" id="btn-partial"  onclick="setPlan('Partial')">
              ⚡ Tidak, Partial
            </button>
            <button class="sv-toggle-btn" id="btn-sameday" onclick="setPlan('Same Day')">
              ✅ Ya, Finished
            </button>
          </div>
        </div>

        <!-- ── REMARK PARTIAL (muncul jika plan = Partial) ── -->
        <div class="sv-field" id="field-remark-partial" style="display:none;">
          <label class="sv-label">Kenapa Area ini Partial? <span style="color:var(--sv-error);">*</span></label>
          <textarea id="inp-remark-partial" class="sv-input" rows="3"
            style="resize:vertical;min-height:80px;font-size:14px;line-height:1.5;"
            placeholder="Jelaskan alasan Partial…"
            oninput="validateForm()"></textarea>
        </div>

        <!-- ── AREA DONE (tampil jika cluster sudah punya record Partial) ── -->
        <div class="sv-field" id="field-area-done" style="display:none;">
          <label class="sv-label">Apakah seluruh Closure sudah selesai displicing?</label>
          <div class="sv-toggle-group">
            <button class="sv-toggle-btn" id="btn-area-yes" onclick="setAreaDone('Yes')">
              ✅ Ya, Finished
            </button>
            <button class="sv-toggle-btn" id="btn-area-no" onclick="setAreaDone('No')">
              ❌ Tidak, Partial
            </button>
          </div>
        </div>

        <!-- ── REMARK PARTIAL AREA DONE (muncul jika area_done = No) ── -->
        <div class="sv-field" id="field-remark-area-no" style="display:none;">
          <label class="sv-label">Kenapa Area ini Partial? <span style="color:var(--sv-error);">*</span></label>
          <textarea id="inp-remark-area-no" class="sv-input" rows="3"
            style="resize:vertical;min-height:80px;font-size:14px;line-height:1.5;"
            placeholder="Jelaskan alasan Partial…"
            oninput="validateForm()"></textarea>
        </div>

        <!-- ── SUBMIT ── -->
        <button class="btn-sv-submit" id="btn-submit" onclick="submitSurvey()">
          <i class="bi bi-send-fill"></i> Submit Form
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
    let selectedRegion       = null;
    let selectedBoundary     = null;   // = Cluster Name
    let selectedClusterId    = null;
    let selectedFdt          = null;
    let fdtEmpty             = false;  // true jika master tidak punya FDT untuk cluster ini → FDT opsional (disimpan NULL)
    let selectedPidFeeder    = null;
    let pidEmpty             = false;  // true jika master tidak punya PID Feeder → opsional (disimpan NULL)
    let selectedPlan         = null;
    let currentBoundaryIsPartial = false; // true = melanjutkan closure_id yang sudah ada
    let currentBoundaryIsRollback = false; // true = area hasil Roll Back (Add New Closure / rollback PM) → otomatis "Ya, Finished"
    let selectedAreaDone     = null;
    let existingSurveyId     = null;   // closure_id record lama yang belum Done
    let editOnlyMode         = false;  // true = area hasil approve Edit Existing → hanya boleh edit baris unlock

    // Map cluster name → survey_status (diisi saat loadBoundaries)
    let _boundaryStatusMap = {};

    // ── SESSION STORAGE KEY ──────────────────────────────────────
    const SS_KEY = 'sv_closure_state_v4'; // v4 (page v2): abaikan state rollback lama dari v3

    // simpan semua state form ke sessionStorage
    function saveState() {
      try {
        const state = {
          selectedRegion, selectedBoundary, selectedClusterId,
          selectedFdt, fdtEmpty, selectedPidFeeder, pidEmpty,
          selectedPlan, currentBoundaryIsPartial, currentBoundaryIsRollback, selectedAreaDone, existingSurveyId,
          remarkPartial:  document.getElementById('inp-remark-partial')?.value  || '',
          remarkAreaNo:   document.getElementById('inp-remark-area-no')?.value  || '',
          closureRows: collectClosureRowsLite(),   // foto TIDAK disimpan (terlalu besar untuk sessionStorage)
        };
        sessionStorage.setItem(SS_KEY, JSON.stringify(state));
      } catch(e) { /* storage full / unavailable */ }
    }

    // tampilkan nilai single-wrap (readonly) untuk field Cluster ID / FDT / PID
    function showSingle(prefix, value) {
      document.getElementById(`${prefix}-placeholder`).style.display = 'none';
      document.getElementById(`inp-${prefix}-single`).value          = value;
      document.getElementById(`${prefix}-single-wrap`).style.display = 'block';
    }

    // balikin state form yang tersimpan
    function restoreState() {
      try {
        const raw = sessionStorage.getItem(SS_KEY);
        if (!raw) return false;
        const s = JSON.parse(raw);

        selectedRegion       = s.selectedRegion    || null;
        selectedBoundary     = s.selectedBoundary  || null;
        selectedClusterId    = s.selectedClusterId || null;
        selectedFdt          = s.selectedFdt       || null;
        fdtEmpty             = !!s.fdtEmpty;
        selectedPidFeeder    = s.selectedPidFeeder || null;
        pidEmpty             = !!s.pidEmpty;
        selectedPlan         = s.selectedPlan      || null;
        currentBoundaryIsPartial = !!s.currentBoundaryIsPartial;
        currentBoundaryIsRollback = !!s.currentBoundaryIsRollback;
        selectedAreaDone     = s.selectedAreaDone  || null;
        existingSurveyId     = s.existingSurveyId  || null;

        if (!selectedRegion) return false;

        // Restore UI
        document.getElementById('badge-city').textContent = selectedRegion;
        document.getElementById('sv-empty').style.display = 'none';
        document.getElementById('sv-card').style.display  = 'block';
        document.getElementById('city-overlay').classList.remove('show');

        if (s.remarkPartial) document.getElementById('inp-remark-partial').value = s.remarkPartial;
        if (s.remarkAreaNo)  document.getElementById('inp-remark-area-no').value = s.remarkAreaNo;

        if (selectedBoundary)  document.getElementById('inp-boundary').value = selectedBoundary;
        if (selectedClusterId) showSingle('clusterid', selectedClusterId);
        if (selectedFdt)       showSingle('fdt', selectedFdt);
        if (selectedPidFeeder) showSingle('pid', selectedPidFeeder);

        // Plan / Area Done
        if (currentBoundaryIsPartial) {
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

        // Closure rows (foto tidak ikut ter-restore)
        closureRows = [];
        (s.closureRows || []).forEach(r => closureRows.push(newClosureRow(r)));
        if (closureRows.length === 0) closureRows.push(newClosureRow());
        closureCustomized = true;   // baris hasil restore jangan ditimpa auto-qty
        renderClosureList();
        if (currentBoundaryIsPartial) loadSubmittedClosures();   // baris terkunci diambil ulang dari server

        loadBoundaries(); // reload cluster combo items in background
        return true;
      } catch(e) {
        return false;
      }
    }

    // hapus state yang tersimpan
    function clearState() {
      sessionStorage.removeItem(SS_KEY);
    }

    /* ── V2: rekonsiliasi state restore dengan data server ──────────────
       Di v1, currentBoundaryIsPartial / currentBoundaryIsRollback dipercaya
       begitu saja dari sessionStorage, dan get_boundary_meta() hanya diambil
       saat user memilih ulang Cluster Name. Akibatnya device lain bisa tetap
       berada di mode rollback walaupun DB sudah diubah. Di v2, meta diambil
       ulang saat halaman dimuat dan state diselaraskan otomatis.            */
    async function reconcileRestoredBoundary() {
      if (!selectedRegion || !selectedBoundary) return;
      try {
        const meta = await apiJson(`${API_URL}?action=get_boundary_meta`, {
          region: selectedRegion, boundary: selectedBoundary
        });
        if (!meta || !meta.success || !meta.found) return;

        const isPartial  = (meta.survey_status === '03. On Progress');
        const isRollback = isPartial && !!meta.is_rollback;
        const sid        = meta.survey_id || null;

        const changed =
          isPartial  !== currentBoundaryIsPartial ||
          isRollback !== currentBoundaryIsRollback ||
          sid        !== existingSurveyId;

        existingSurveyId = sid;
        if (!changed) return;

        currentBoundaryIsPartial  = isPartial;
        currentBoundaryIsRollback = isRollback;
        selectedAreaDone = null;
        selectedPlan     = null;

        if (isPartial) applyPartialBoundaryUI();
        else           applyNormalBoundaryUI();

        // Hitung ulang baris terkunci & status edit langsung dari DB.
        await loadSubmittedClosures();
        validateForm();
        saveState();
      } catch (e) {
        // Jangan menghapus data user bila server / jaringan sedang bermasalah.
        console.warn('V2: gagal rekonsiliasi boundary state', e);
      }
    }

    /* ─────────────────────────────────────────────────────────────
       CONFIRM BUTTON READINESS CHECK
    ───────────────────────────────────────────────────────────── */
    // cek apakah tombol confirm city bisa aktif
    function checkConfirmReady() {
      const ok = !!selectedRegion;
      const btn   = document.getElementById('btn-city-confirm');
      const label = document.getElementById('btn-city-label');
      btn.disabled = !ok;
      if (ok) label.textContent = `Confirm — ${selectedRegion}`;
      else    label.textContent = 'Confirm Region';
    }

    /* ─────────────────────────────────────────────────────────────
       REGION POPUP
    ───────────────────────────────────────────────────────────── */
    // muat daftar region dari API (summary_closure.region area yang di-assign)
    async function loadRegions() {
      try {
        const res = await fetch(`../../API/survey_closure/survey_closure_v2.php?action=get_regions`);
        const rawText = await res.text();
        if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0, 300)}`);
        let data;
        try { data = JSON.parse(rawText); }
        catch (e) { throw new Error(`Invalid server response. Preview: ${rawText.substring(0, 200)}`); }

        if (!data.success) throw new Error(data.message || 'Gagal memuat daftar region.');
        if (!data.regions || !data.regions.length) throw new Error('Tidak ada region yang tersedia untuk contractor Anda.');

        const grid = document.createElement('div');
        grid.className = 'city-grid';

        data.regions.forEach(city => {
          const btn = document.createElement('button');
          btn.className = 'city-btn' + (city === selectedRegion ? ' selected' : '');
          btn.innerHTML = `<i class="bi bi-building"></i> ${escHtml(city)}`;
          btn.dataset.city = city;
          btn.addEventListener('click', () => {
            document.querySelectorAll('.city-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            selectedRegion = city;
            checkConfirmReady();
          });
          grid.appendChild(btn);
        });

        document.getElementById('city-grid-wrap').innerHTML = '';
        document.getElementById('city-grid-wrap').appendChild(grid);

        // Pre-select restored city
        if (selectedRegion) checkConfirmReady();
      } catch (e) {
        const errBox  = document.getElementById('city-error');
        const errText = document.getElementById('city-error-text');
        if (errBox)  errBox.classList.add('show');
        if (errText) errText.textContent = e.message || 'Gagal memuat daftar region.';
        document.getElementById('city-grid-wrap').innerHTML = '';
      }
    }

    document.getElementById('btn-city-confirm').addEventListener('click', () => {
      if (!selectedRegion) return;
      document.getElementById('city-overlay').classList.remove('show');
      document.getElementById('badge-city').textContent      = selectedRegion;
      document.getElementById('sv-empty').style.display = 'none';
      document.getElementById('sv-card').style.display  = 'block';
      // Init 1 closure kosong jika belum ada
      if (closureRows.length === 0) addClosureRow();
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
            const isPartial  = status === '03. On Progress';
            let hl = escHtml(label);
            if (q) { try { hl = escHtml(label).replace(new RegExp('(' + escRx(escHtml(q)) + ')', 'gi'), '<mark>$1</mark>'); } catch(e) { hl = escHtml(label); } }

            // Badge: on progress ATAU inner/outer badge (jika split entry)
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
            if (isPartial) {
              badge += `<span class="sv-combo-partial-badge">on progress</span>`;
            }

            const itemCls = isPartial ? ' is-partial' : '';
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
       CLUSTER NAME  (summary_closure.cluster_name per region)
    ───────────────────────────────────────────────────────────── */
    const boundaryCombo = makeCombo('inp-boundary', 'drop-boundary', 'chev-boundary', onBoundarySelect);

    // helper: baca JSON dari fetch dengan error handling seragam
    async function apiJson(url, body) {
      const opts = body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : {};
      const res = await fetch(url, opts);
      const rawText = await res.text();
      if (!res.ok) throw new Error(`Server error (HTTP ${res.status}): ${rawText.substring(0, 300)}`);
      let data;
      try { data = JSON.parse(rawText); }
      catch (e) { throw new Error(`Invalid server response (not JSON). Preview: ${rawText.substring(0, 200)}`); }
      return data;
    }
    const API_URL = '../../API/survey_closure/survey_closure_v2.php';

    // muat daftar cluster dari API
    async function loadBoundaries() {
      boundaryCombo.setLoading();
      _boundaryStatusMap = {};
      try {
        const data = await apiJson(`${API_URL}?action=get_boundaries&region=${encodeURIComponent(selectedRegion)}`);
        if (!data.success) throw new Error(data.message || 'Gagal Memuat Data Cluster Name');
        const comboItems = data.boundaries.map(b => {
          _boundaryStatusMap[b.name] = b.survey_status;
          return { key: b.name, name: b.name, survey_status: b.survey_status };
        });
        boundaryCombo.setItems(comboItems);
      } catch (e) {
        document.getElementById('drop-boundary').innerHTML = `<div class="sv-combo-empty">⚠ ${escHtml(e.message || 'Gagal memuat data')}</div>`;
      }
    }

    // handle user pilih cluster
    async function onBoundarySelect(name) {
      selectedBoundary  = name;
      selectedClusterId = null;
      selectedFdt       = null;  fdtEmpty = false;
      selectedPidFeeder = null;  pidEmpty = false;
      selectedPlan      = null;
      selectedAreaDone  = null;
      existingSurveyId  = null;
      submittedRows     = [];      // baris terkunci area sebelumnya dibuang
      editOnlyMode      = false;   // mode Edit Existing mengikuti area yang dipilih
      currentBoundaryIsRollback = false;
      closureCustomized = false;   // area baru → jumlah baris boleh disesuaikan lagi

      resetClusterIdUI('Memuat Cluster ID…');
      resetFdtUI('Memuat FDT ID…');
      resetPidUI('Pilih FDT ID terlebih dahulu.');

      // Cek status area: hanya '03. On Progress' yang dianggap melanjutkan
      // (mode "Area Done?"). Status '04. NY Progress' masih dianggap area baru
      // yang baru di-assign → tampil pilihan plan survey (Partial / Same Day).
      try {
        const meta = await apiJson(`${API_URL}?action=get_boundary_meta`, { region: selectedRegion, boundary: name });
        if (meta.success && meta.found) {
          existingSurveyId = meta.survey_id;
          currentBoundaryIsPartial = (meta.survey_status === '03. On Progress');
          currentBoundaryIsRollback = currentBoundaryIsPartial && !!meta.is_rollback;
        } else {
          currentBoundaryIsPartial = false;
          currentBoundaryIsRollback = false;
        }
      } catch (e) {
        currentBoundaryIsPartial = false;
        currentBoundaryIsRollback = false;
      }
      if (currentBoundaryIsPartial) applyPartialBoundaryUI();
      else                          applyNormalBoundaryUI();

      await Promise.all([loadClusterIds(), loadFdts(), loadSubmittedClosures()]);
      validateForm();
      loadPlanQty();
    }

    /* ─────────────────────────────────────────────────────────────
       CLUSTER ID  (summary_closure.cluster_id area yang di-assign)
    ───────────────────────────────────────────────────────────── */
    const clusterIdCombo = makeCombo('inp-clusterid', 'drop-clusterid', 'chev-clusterid', onClusterIdSelect);
    // handle user pilih Cluster ID
    function onClusterIdSelect(cid) {
      selectedClusterId = cid;
      validateForm();
      loadPlanQty();
    }
    function resetClusterIdUI(placeholderText) {
      selectedClusterId = null;
      document.getElementById('inp-clusterid').value = '';
      document.getElementById('inp-clusterid-single').value = '';
      document.getElementById('clusterid-single-wrap').style.display = 'none';
      document.getElementById('clusterid-multi-wrap').style.display  = 'none';
      const ph = document.getElementById('clusterid-placeholder');
      ph.textContent   = placeholderText || 'Pilih Cluster Name terlebih dahulu.';
      ph.style.display = 'block';
    }
    async function loadClusterIds() {
      if (!selectedRegion || !selectedBoundary) return;
      try {
        const data = await apiJson(`${API_URL}?action=get_cluster_ids`, { region: selectedRegion, boundary: selectedBoundary });
        if (!data.success) throw new Error(data.message || 'Failed to load Cluster IDs.');
        const ids = data.cluster_ids || [];
        const ph  = document.getElementById('clusterid-placeholder');
        ph.style.display = 'none';
        if (ids.length === 0) {
          ph.textContent = '⚠ Tidak ada Cluster ID tersedia untuk Cluster Name ini.';
          ph.style.display = 'block';
        } else if (ids.length === 1) {
          selectedClusterId = ids[0];
          showSingle('clusterid', ids[0]);
        } else {
          // ≥2 Cluster ID → WAJIB user pilih salah satu
          document.getElementById('inp-clusterid').placeholder = `Pilih salah 1 dari ${ids.length} Cluster ID.`;
          clusterIdCombo.setItems(ids);
          document.getElementById('clusterid-multi-wrap').style.display = 'block';
        }
      } catch (e) {
        const ph = document.getElementById('clusterid-placeholder');
        ph.textContent = `⚠ ${e.message || 'Failed to load Cluster IDs.'}`;
        ph.style.display = 'block';
      }
    }

    /* ─────────────────────────────────────────────────────────────
       FDT ID
    ───────────────────────────────────────────────────────────── */
    const fdtCombo = makeCombo('inp-fdt', 'drop-fdt', 'chev-fdt', onFdtSelect);
    function resetFdtUI(placeholderText) {
      selectedFdt = null; fdtEmpty = false;
      document.getElementById('inp-fdt').value = '';
      document.getElementById('inp-fdt-single').value = '';
      document.getElementById('fdt-single-wrap').style.display = 'none';
      document.getElementById('fdt-multi-wrap').style.display  = 'none';
      const ph = document.getElementById('fdt-placeholder');
      ph.textContent   = placeholderText || 'Isi Cluster Name terlebih dahulu.';
      ph.style.display = 'block';
    }
    async function loadFdts() {
      try {
        const data = await apiJson(`${API_URL}?action=get_fdts`, { region: selectedRegion, boundary: selectedBoundary });
        if (!data.success) throw new Error(data.message || 'Failed to load FDTs.');
        const fdts = data.fdts || [];
        fdtEmpty = (fdts.length === 0);
        const ph = document.getElementById('fdt-placeholder');
        if (fdtEmpty) {
          ph.textContent = 'FDT ID tidak tersedia untuk cluster ini (akan disimpan kosong).';
          ph.style.display = 'block';
          await loadPidFeeders();
        } else if (fdts.length === 1) {
          selectedFdt = fdts[0];
          showSingle('fdt', fdts[0]);
          await loadPidFeeders();
        } else {
          ph.style.display = 'none';
          fdtCombo.setItems(fdts);
          document.getElementById('fdt-multi-wrap').style.display = 'block';
        }
      } catch (e) {
        const ph = document.getElementById('fdt-placeholder');
        ph.textContent = `⚠ ${e.message || 'Failed to load FDTs.'}`;
        ph.style.display = 'block';
      }
    }
    // handle user pilih FDT
    async function onFdtSelect(fdt) {
      selectedFdt = fdt;
      await loadPidFeeders();
      validateForm();
    }

    /* ─────────────────────────────────────────────────────────────
       PID FEEDER  (master_rbl.pid_feeder, setelah FDT ID)
       Difilter per region + cluster_name (+ fdt_id jika sudah dipilih)
    ───────────────────────────────────────────────────────────── */
    const pidCombo = makeCombo('inp-pid', 'drop-pid', 'chev-pid', onPidSelect);
    // handle user pilih PID Feeder
    function onPidSelect(pid) {
      selectedPidFeeder = pid;
      validateForm();
      loadPlanQty();
    }
    function resetPidUI(placeholderText) {
      selectedPidFeeder = null; pidEmpty = false;
      document.getElementById('inp-pid').value = '';
      document.getElementById('inp-pid-single').value = '';
      document.getElementById('pid-single-wrap').style.display = 'none';
      document.getElementById('pid-multi-wrap').style.display  = 'none';
      const ph = document.getElementById('pid-placeholder');
      ph.textContent   = placeholderText || 'Pilih FDT ID terlebih dahulu.';
      ph.style.display = 'block';
    }
    async function loadPidFeeders() {
      if (!selectedRegion || !selectedBoundary) return;
      resetPidUI('Memuat PID Feeder…');
      try {
        const data = await apiJson(`${API_URL}?action=get_pid_feeders`, {
          region: selectedRegion, boundary: selectedBoundary, fdt_id: selectedFdt || '',
        });
        if (!data.success) throw new Error(data.message || 'Failed to load PID Feeder.');
        const pids = data.pid_feeders || [];
        const ph   = document.getElementById('pid-placeholder');
        pidEmpty = (pids.length === 0);
        if (pidEmpty) {
          ph.textContent = 'PID Feeder tidak tersedia (akan disimpan kosong).';
          ph.style.display = 'block';
        } else if (pids.length === 1) {
          selectedPidFeeder = pids[0];
          showSingle('pid', pids[0]);
        } else {
          ph.style.display = 'none';
          document.getElementById('inp-pid').placeholder = `Pilih salah 1 dari ${pids.length} PID Feeder.`;
          pidCombo.setItems(pids);
          document.getElementById('pid-multi-wrap').style.display = 'block';
        }
      } catch (e) {
        const ph = document.getElementById('pid-placeholder');
        ph.textContent = `⚠ ${e.message || 'Failed to load PID Feeder.'}`;
        ph.style.display = 'block';
      }
      validateForm();
      loadPlanQty();
    }

    /* ─────────────────────────────────────────────────────────────
       PLAN SURVEY / AREA DONE
    ───────────────────────────────────────────────────────────── */
    function hideRemarks() {
      ['field-remark-partial','field-remark-area-no'].forEach(id => {
        const el = document.getElementById(id); if (el) el.style.display = 'none';
      });
      ['inp-remark-partial','inp-remark-area-no'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
      });
    }

    // ── Mode 1: cluster baru (belum ada record) ──────────────────
    function applyNormalBoundaryUI() {
      document.getElementById('field-plan-survey').style.display = 'block';
      document.getElementById('field-area-done').style.display   = 'none';
      document.getElementById('btn-partial').className = 'sv-toggle-btn';
      document.getElementById('btn-sameday').className = 'sv-toggle-btn';
      hideRemarks();
      selectedPlan = null; selectedAreaDone = null; currentBoundaryIsPartial = false; currentBoundaryIsRollback = false;
    }

    // ── Mode 2: cluster sudah punya record yang belum Done (lanjutan) ──
    function applyPartialBoundaryUI() {
      document.getElementById('field-plan-survey').style.display = 'none';
      document.getElementById('field-area-done').style.display   = 'block';
      document.getElementById('btn-area-yes').className = 'sv-toggle-btn';
      document.getElementById('btn-area-no').className  = 'sv-toggle-btn';
      hideRemarks();
      selectedPlan = null; selectedAreaDone = null;
    }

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
        if (remarkEl) remarkEl.style.display = 'block';
      } else {
        if (remarkEl)  remarkEl.style.display = 'none';
        if (remarkInp) remarkInp.value = '';
      }
      validateForm();
    }

    // set plan survei partial/selesai
    function setPlan(val) {
      selectedPlan = val;
      document.getElementById('btn-partial').className  = 'sv-toggle-btn' + (val === 'Partial'  ? ' active-partial'  : '');
      document.getElementById('btn-sameday').className  = 'sv-toggle-btn' + (val === 'Same Day' ? ' active-sameday' : '');
      const remarkEl  = document.getElementById('field-remark-partial');
      const remarkInp = document.getElementById('inp-remark-partial');
      if (val === 'Partial') {
        if (remarkEl) remarkEl.style.display = 'block';
      } else {
        if (remarkEl)  remarkEl.style.display = 'none';
        if (remarkInp) remarkInp.value = '';
      }
      validateForm();
    }

    /* ─────────────────────────────────────────────────────────────
       CLOSURE DETAILS
       Per closure: Core (int),
       Evidence Before/After (kamera / upload), Location (GPS sekarang)
    ───────────────────────────────────────────────────────────── */
    // Batas total payload dinaikkan 7 MB → 10 MB (sama seperti v1).
    const MAX_PAYLOAD_CHARS  = 10 * 1024 * 1024;  // batas maksimal total foto per submit
    const HEAVY_FILE_BYTES   = 10 * 1024 * 1024;  // file source > 10 MB → kompresi lebih agresif
    const PHOTO_TARGET_CHARS = 700 * 1024;        // target base64 per foto normal
    const PHOTO_TARGET_HEAVY = 450 * 1024;        // target base64 per foto source > 10 MB

    const CORE_PER_POINT = 12;   // 1 titik per 12 core (kelipatan 12), tanpa batas maksimal Core

    // Total Point = pembulatan ke atas (Core / 12): 1-12 → 1, 13-24 → 2, dst.
    function calcTotalPoint(core) {
      const n = parseInt(core, 10);
      return (isNaN(n) || n < 1) ? 0 : Math.ceil(n / CORE_PER_POINT);
    }

    // Summary keseluruhan: Total Closure = jumlah baris closure detail (yang sudah tersubmit +
    // baris yang sedang diisi; baris kosong diabaikan), Total Point = jumlah Total Point semua baris itu.
    function updateClosureSummary() {
      const active = closureRows.filter(r => !isSkippableRow(r));
      const totalClosure = submittedRows.length + active.length;
      const totalPoint = submittedRows.reduce((s, d) => s + calcTotalPoint(d.tracing_core), 0)
                       + active.reduce((s, r) => s + calcTotalPoint(r.tracing), 0);
      const a = document.getElementById('sum-total-closure');
      const b = document.getElementById('sum-total-point');
      if (a) a.textContent = totalClosure;
      if (b) b.textContent = totalPoint;
    }

    let closureRows = [];   // { id, tracing, before, after, lat, lng, acc, locBusy, photoBusy }
    let _clSeq = 0;

    // bikin objek baris closure baru (src = data restore, tanpa foto)
    function newClosureRow(src) {
      src = src || {};
      return {
        id: ++_clSeq,
        tracing:  (src.tracing  ?? ''),
        before: null, after: null,
        lat: (src.lat ?? null), lng: (src.lng ?? null), acc: (src.acc ?? null),
        locBusy: false,
        // baris lama yang sudah di-unlock Admin/PM (boleh diedit, foto opsional)
        tracing_id: (src.tracing_id ?? ''),
        isEdit: !!src.isEdit,
        existingBefore: !!src.existingBefore,
        existingAfter: !!src.existingAfter,
      };
    }
    // cari baris berdasarkan id
    function findClosureRow(id) { return closureRows.find(r => r.id === id); }

    // data ringan buat sessionStorage (tanpa foto)
    function collectClosureRowsLite() {
      return closureRows.map(r => ({
        tracing: r.tracing,
        lat: r.lat, lng: r.lng, acc: r.acc,
        tracing_id: r.tracing_id || '',
        isEdit: !!r.isEdit,
        existingBefore: !!r.existingBefore,
        existingAfter: !!r.existingAfter,
      }));
    }

    // data lengkap buat submit
    function collectClosureRows() {
      return closureRows.filter(r => !isSkippableRow(r)).map(r => {
        const row = {
          tracing_core:    parseInt(r.tracing, 10) || 0,
          evidence_before: r.before || '',
          evidence_after:  r.after  || '',
          latitude:        r.lat,
          longitude:       r.lng,
          accuracy:        r.acc,
        };
        // baris lama yang di-unlock → backend UPDATE baris ini, bukan INSERT baru
        if (r.isEdit && r.tracing_id) row.tracing_id = r.tracing_id;
        return row;
      });
    }

    // sel tombol upload foto (before / after) — tanpa preview
    function photoCellHtml(row, kind) {
      const existing = kind === 'before' ? row.existingBefore : row.existingAfter;
      const replaced = !!row[kind];
      const done = replaced || existing;
      const label = replaced ? 'Ganti' : (existing ? 'Terisi' : 'Upload');
      return `<td class="cl-f" data-f="${kind}" data-label="${kind === 'before' ? 'Evidence Before' : 'Evidence After'}">
        <button type="button" class="cl-up-btn${done ? ' done' : ''}" onclick="openPhotoSource(${row.id}, '${kind}')">
          <i class="bi ${done ? 'bi-check-circle-fill' : 'bi-upload'}"></i> ${label}
        </button>
      </td>`;
    }

    // HTML isi 1 baris tabel closure (+ baris pesan error tersembunyi)
    function closureCardInner(row, num) {
      const id = row.id;
      const hasLoc = (row.lat !== null && row.lng !== null);
      const locText = hasLoc
        ? `${Number(row.lat).toFixed(6)}, ${Number(row.lng).toFixed(6)}` + (row.acc !== null ? ` (±${Math.round(row.acc)} m)` : '')
        : 'Belum diambil';
      return `
        <tr>
          <td class="cl-n">#${num}${row.isEdit ? '<div class="cl-edit-badge"><i class="bi bi-unlock-fill"></i> Unlocked</div>' : ''}</td>
          <td class="cl-f" data-f="tracing" data-label="Core">
            <input type="number" class="sv-input" inputmode="numeric" min="1" step="1" placeholder="0"
                   value="${escHtml(row.tracing)}" oninput="onCoreInput(${id}, this)">
          </td>
          <td class="cl-f" data-f="total_point" data-label="Total Point">
            <div class="cl-locked-val cl-total-val">${calcTotalPoint(row.tracing) || '—'}</div>
          </td>
          ${photoCellHtml(row, 'before')}
          ${photoCellHtml(row, 'after')}
          <td class="cl-f" data-f="location" data-label="Location">
            <div class="cl-loc-text${hasLoc ? ' captured' : ''}">${locText}</div>
            <button type="button" class="cl-loc-btn" ${row.locBusy ? 'disabled' : ''} onclick="getClosureLocation(${id})">
              ${row.locBusy
                ? '<span class="sv-spinner"></span> Mengambil…'
                : `<i class="bi bi-crosshair"></i> ${hasLoc ? 'Ambil Ulang' : 'Ambil Lokasi'}`}
            </button>
          </td>
          <td class="cl-del-cell">${(closureRows.length > 1 && !row.isEdit)
            ? `<button type="button" class="cl-del" onclick="removeClosureRow(${id})" title="Hapus closure ini"><i class="bi bi-trash3-fill"></i></button>`
            : ''}</td>
        </tr>
        <tr class="cl-err-tr"><td colspan="7"><div class="cl-err"></div></td></tr>`;
    }

    // render 1 baris (update in place)
    function renderClosureRow(row) {
      const el = document.getElementById(`cl-card-${row.id}`);
      if (!el) return;
      const num = submittedRows.length + closureRows.indexOf(row) + 1;
      el.innerHTML = closureCardInner(row, num);
      updateClosureSummary();
    }

    // Tampilkan/sembunyikan kontrol tambah closure sesuai mode Edit Existing.
    function applyEditOnlyUI() {
      const btn = document.getElementById('btn-add-closure');
      if (btn) {
        btn.style.display = editOnlyMode ? 'none' : 'inline-flex';
        btn.disabled = editOnlyMode;
      }
      const addHint = document.getElementById('closure-add-hint');
      if (addHint) addHint.style.display = editOnlyMode ? 'none' : '';

      // Area Roll Back (Edit Existing ATAU Add New Closure): pertanyaan "Apakah seluruh
      // Closure sudah selesai disurvei?" disembunyikan dan otomatis dianggap "Ya, Finished".
      const forceDone = editOnlyMode || currentBoundaryIsRollback;
      const areaDoneField = document.getElementById('field-area-done');
      if (areaDoneField) {
        if (forceDone) {
          selectedAreaDone = 'Yes';
          applyAreaDoneUI('Yes');
          areaDoneField.style.display = 'none';
          const remarkNo = document.getElementById('field-remark-area-no');
          if (remarkNo) remarkNo.style.display = 'none';
          const remarkInp = document.getElementById('inp-remark-area-no');
          if (remarkInp) remarkInp.value = '';
        } else if (currentBoundaryIsPartial) {
          areaDoneField.style.display = 'block';
        }
      }
    }

    /* ── V2: tampilkan alasan jawaban otomatis "Ya, Finished" ───────────
       v1 menyembunyikan pertanyaan Area Done tanpa penjelasan, sehingga user
       mengira tidak perlu memilih apa-apa. v2 menampilkan catatan eksplisit. */
    function syncForceDoneNotice(forceDone) {
      const anchor = document.getElementById('field-area-done');
      if (!anchor) return;
      let note = document.getElementById('rollback-force-note');
      if (forceDone) {
        if (!note) {
          note = document.createElement('div');
          note.id = 'rollback-force-note';
          note.style.cssText = 'background:#fffbeb;border:1.5px solid #fde68a;border-radius:10px;padding:10px 12px;margin:0 0 14px;font-size:12.5px;color:#92400e;line-height:1.5;';
          anchor.parentNode.insertBefore(note, anchor);
        }
        note.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> '
          + (editOnlyMode ? 'Area ini masih mode <strong>Edit Existing</strong> (ada baris unlock). '
                          : 'Area ini masih berpenanda <strong>Roll Back</strong>. ')
          + 'Jawaban otomatis: <strong>Ya, Finished</strong>. '
          + 'Untuk partial murni, hapus penanda rollback/unlock lalu pilih ulang Cluster Name.';
        note.style.display = 'block';
      } else if (note) {
        note.style.display = 'none';
      }
    }

    // render ulang semua baris (tambah / hapus baris)
    function renderClosureList() {
      syncForceDoneNotice(editOnlyMode || currentBoundaryIsRollback);
      const table = document.getElementById('closure-list');
      table.querySelectorAll('tbody').forEach(tb => tb.remove());
      submittedRows.forEach((d, i) => {
        const tb = document.createElement('tbody');
        tb.className = 'cl-locked';
        tb.innerHTML = lockedRowHtml(d, i + 1);
        table.appendChild(tb);
      });
      closureRows.forEach((row, i) => {
        const tb = document.createElement('tbody');
        tb.id = `cl-card-${row.id}`;
        if (row.isEdit) tb.classList.add('cl-edit-row');
        tb.innerHTML = closureCardInner(row, submittedRows.length + i + 1);
        table.appendChild(tb);
      });
      applyEditOnlyUI();
      updateClosureSummary();
    }

    // ── Auto-isi jumlah baris dari master_rbl.plan_closure_qty ──
    // Baris hanya di-generate otomatis kalau user belum mengubah apa pun
    // (belum add/hapus baris & semua baris masih kosong), supaya input user tidak hilang.
    const MAX_AUTO_ROWS = 100;

    // ── Closure yang sudah tersubmit (area '03. On Progress') → tampil terkunci ──
    let submittedRows = [];   // { tracing_id, tracing_core, has_before, has_after, location, lock_status }
    let _subSeq = 0;

    // parse "lat, lng" dari detail_closure.location
    function parseLatLng(raw) {
      if (!raw) return null;
      const nums = String(raw).match(/-?\d+(?:\.\d+)?/g);
      if (!nums || nums.length < 2) return null;
      let lat = parseFloat(nums[0]), lng = parseFloat(nums[1]);
      if (Math.abs(lat) > 90 && Math.abs(lng) <= 90) { const t = lat; lat = lng; lng = t; }
      if (isNaN(lat) || isNaN(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return null;
      return { lat, lng };
    }

    async function loadSubmittedClosures() {
      const seq = ++_subSeq;
      if (!currentBoundaryIsPartial || !selectedRegion || !selectedBoundary) {
        submittedRows = [];
        editOnlyMode = false;
        closureRows = closureRows.filter(r => !r.isEdit);
        renderClosureList();
        return;
      }
      try {
        const data = await apiJson(`${API_URL}?action=get_submitted_closures`, { region: selectedRegion, boundary: selectedBoundary });
        if (seq !== _subSeq) return;
        const all = (data.success && Array.isArray(data.closures)) ? data.closures : [];
        // Hanya baris 'unlock' yang boleh diedit. Baris 'lock'/'requested' tetap read-only.
        submittedRows = all.filter(d => String(d.lock_status || 'lock').trim().toLowerCase() !== 'unlock');

        const editRows = all
          .filter(d => String(d.lock_status || 'lock').trim().toLowerCase() === 'unlock')
          .map(d => {
            const loc = parseLatLng(d.location);
            return newClosureRow({
              tracing: d.tracing_core ?? '',
              tracing_id: d.tracing_id || '',
              isEdit: true,
              existingBefore: !!d.has_before,
              existingAfter: !!d.has_after,
              lat: loc ? loc.lat : null,
              lng: loc ? loc.lng : null,
            });
          });

        // Ada baris unlock → area sedang mode Edit Existing (rollback).
        // Hanya baris unlock yang diedit; baris baru / Add New Closure tidak boleh.
        editOnlyMode = editRows.length > 0;
        if (editOnlyMode) {
          closureRows = editRows;
        } else {
          // Jangan duplikasi baris edit saat fungsi ini dipanggil ulang.
          closureRows = [...editRows, ...closureRows.filter(r => !r.isEdit)];
          if (closureRows.length === 0) closureRows.push(newClosureRow());
        }
      } catch (e) {
        if (seq !== _subSeq) return;
        submittedRows = [];
        editOnlyMode = false;
        closureRows = closureRows.filter(r => !r.isEdit);
        if (closureRows.length === 0) closureRows.push(newClosureRow());
      }
      renderClosureList();
    }

    // HTML 1 baris terkunci (read-only: tanpa input, tombol upload/lokasi, maupun hapus)
    function lockedRowHtml(d, num) {
      const ok = v => v
        ? '<span class="cl-locked-badge"><i class="bi bi-check-circle-fill"></i> Terisi</span>'
        : '<span style="color:var(--sv-muted)">—</span>';
      return `
        <tr>
          <td class="cl-n">#${num}</td>
          <td class="cl-f" data-f="tracing" data-label="Core"><div class="cl-locked-val">${escHtml(d.tracing_core ?? '—')}</div></td>
          <td class="cl-f" data-f="total_point" data-label="Total Point"><div class="cl-locked-val">${calcTotalPoint(d.tracing_core) || '—'}</div></td>
          <td class="cl-f" data-f="before" data-label="Evidence Before">${ok(d.has_before)}</td>
          <td class="cl-f" data-f="after" data-label="Evidence After">${ok(d.has_after)}</td>
          <td class="cl-f" data-f="location" data-label="Location"><div class="cl-loc-text captured">${escHtml(d.location || '—')}</div></td>
          <td class="cl-del-cell"><i class="bi bi-lock-fill cl-lock-ico" title="Sudah tersubmit — tidak bisa diedit / dihapus"></i></td>
        </tr>`;
    }
    let closureCustomized = false;
    let _qtySeq = 0;

    function rowIsEmpty(r) {
      return !String(r.tracing).trim() && !r.before && !r.after && r.lat === null && r.lng === null;
    }

    function applyPlanQtyRows(qty) {
      const hint = document.getElementById('closure-qty-hint');
      const editCount = closureRows.filter(r => r.isEdit).length;
      const existingCount = submittedRows.length + editCount;
      if (hint) {
        hint.textContent = qty > 0 ? ` Plan closure qty: ${qty}` + (existingCount ? ` (${existingCount} sudah tersubmit).` : '.') : '';
        hint.style.display = qty > 0 ? 'inline' : 'none';
      }
      // baris input baru = sisa qty (qty − yang sudah tersubmit/unlock), minimal 1
      const n = Math.min(Math.max(qty - existingCount, 1), MAX_AUTO_ROWS);
      if (qty < 1) return;
      // Mode Edit Existing (rollback): baris baru tidak boleh dibuat otomatis.
      if (editOnlyMode) return;
      if (closureCustomized) return;
      if (!closureRows.every(rowIsEmpty)) return;
      if (closureRows.length === n) return;
      closureRows = Array.from({ length: n }, () => newClosureRow());
      renderClosureList();
      saveState();
    }

    // ambil total plan_closure_qty untuk area terpilih (region + cluster [+ cluster id / fdt / pid])
    async function loadPlanQty() {
      if (!selectedRegion || !selectedBoundary) return;
      const seq = ++_qtySeq;
      try {
        const data = await apiJson(`${API_URL}?action=get_closure_qty`, {
          region: selectedRegion, boundary: selectedBoundary,
          cluster_id: selectedClusterId || '', fdt_id: selectedFdt || '', pid_feeder: selectedPidFeeder || '',
        });
        if (seq !== _qtySeq) return;   // ada request lebih baru
        if (data.success) applyPlanQtyRows(parseInt(data.qty, 10) || 0);
      } catch (e) { /* gagal → biarkan baris apa adanya */ }
    }

    // tambah 1 closure (userAction = true kalau dari tombol Add Closure)
    function addClosureRow(userAction) {
      // Mode Edit Existing (rollback): hanya baris unlock yang boleh diedit.
      // Penambahan closure baru baru bisa dilakukan setelah form disubmit.
      if (editOnlyMode) {
        if (userAction === true) showErrorToast('Tidak bisa menambah closure baru. Selesaikan edit baris Unlocked lalu submit.');
        return;
      }
      if (userAction === true) closureCustomized = true;
      closureRows.push(newClosureRow());
      renderClosureList();
      saveState();
      const last = closureRows[closureRows.length - 1];
      if (closureRows.length > 1) document.getElementById(`cl-card-${last.id}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // hapus 1 closure (minimal sisa 1)
    function removeClosureRow(id) {
      // Baris hasil unlock (Edit Existing) tidak boleh dihapus.
      const target = closureRows.find(r => r.id === id);
      if (target && target.isEdit) return;
      if (closureRows.length <= 1) return;
      closureCustomized = true;
      closureRows = closureRows.filter(r => r.id !== id);
      renderClosureList();
      saveState();
    }

    // input Core: paksa bilangan bulat (tanpa batas maksimal), lalu hitung ulang Total Point
    function onCoreInput(id, el) {
      let v = el.value;
      if (v !== '') {
        const n = parseInt(v, 10);
        if (isNaN(n) || n < 0) v = '';
        else v = String(n);
        if (el.value !== v) el.value = v;
      }
      const tpEl = el.closest('tr')?.querySelector('.cl-total-val');
      if (tpEl) tpEl.textContent = calcTotalPoint(v) || '—';
      onClosureInput(id, 'tracing', v);
      updateClosureSummary();
    }

    // baris yang sama sekali belum diisi (dan bukan baris unlock) → dilewati saat submit
    function isSkippableRow(r) { return !r.isEdit && rowIsEmpty(r); }

    // input teks / dropdown berubah (tanpa re-render supaya fokus tidak hilang)
    function onClosureInput(id, field, value) {
      const row = findClosureRow(id);
      if (!row) return;
      row[field] = value;
      saveState();
    }

    // kompres foto di sisi client → JPEG, mengecil otomatis sampai target tercapai.
    // File source > 10 MB (umumnya foto kamera Android) pakai setingan lebih agresif.
    function compressImage(file, maxDim = 1280, quality = 0.72, targetChars = 0) {
      const heavy = ((file && file.size) || 0) > HEAVY_FILE_BYTES;
      const configs = heavy
        ? [{ d: 1000, q: 0.60 }, { d: 900, q: 0.55 }, { d: 800, q: 0.50 }, { d: 640, q: 0.45 }]
        : [{ d: maxDim, q: quality }, { d: 1024, q: 0.65 }, { d: 900, q: 0.58 }, { d: 768, q: 0.50 }];
      return new Promise((resolve, reject) => {
        let idx = 0, last = '';
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
          const step = () => {
            if (idx >= configs.length) { URL.revokeObjectURL(url); resolve(last); return; }
            const cfg = configs[idx++];
            const scale = Math.min(1, cfg.d / Math.max(img.naturalWidth, img.naturalHeight));
            const w = Math.max(1, Math.round(img.naturalWidth  * scale));
            const h = Math.max(1, Math.round(img.naturalHeight * scale));
            const canvas = document.createElement('canvas');
            canvas.width = w; canvas.height = h;
            canvas.getContext('2d').drawImage(img, 0, 0, w, h);
            last = canvas.toDataURL('image/jpeg', cfg.q);
            if (!targetChars || last.length <= targetChars || idx >= configs.length) {
              URL.revokeObjectURL(url);
              resolve(last);
            } else {
              step();
            }
          };
          step();
        };
        img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('Gagal membaca gambar. Coba foto/file lain.')); };
        img.src = url;
      });
    }

    // kompres ulang data-URL yang sudah ada (dipakai bila total payload masih > 10 MB)
    function recompressDataUrl(dataUrl, maxDim, quality) {
      return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => {
          const scale = Math.min(1, maxDim / Math.max(img.naturalWidth, img.naturalHeight));
          const canvas = document.createElement('canvas');
          canvas.width  = Math.max(1, Math.round(img.naturalWidth  * scale));
          canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
          canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
          resolve(canvas.toDataURL('image/jpeg', quality));
        };
        img.onerror = () => reject(new Error('Gagal mengompres ulang foto.'));
        img.src = dataUrl;
      });
    }

    // perketat semua foto sampai total payload <= MAX_PAYLOAD_CHARS (10 MB)
    async function tightenPhotosForPayload() {
      const configs = [{ d: 900, q: 0.58 }, { d: 768, q: 0.50 }, { d: 640, q: 0.45 }, { d: 512, q: 0.40 }];
      for (const cfg of configs) {
        for (const r of closureRows) {
          if (isSkippableRow(r)) continue;
          if (r.before) r.before = await recompressDataUrl(r.before, cfg.d, cfg.q);
          if (r.after)  r.after  = await recompressDataUrl(r.after,  cfg.d, cfg.q);
        }
        const size = collectClosureRows().reduce((n, c) => n + c.evidence_before.length + c.evidence_after.length, 0);
        if (size <= MAX_PAYLOAD_CHARS) break;
      }
      renderClosureList();
    }

    // ── Popup sumber foto: kamera atau file manager ──
    let _photoTarget = null;   // { id, kind }

    // buka popup pilihan sumber foto
    function openPhotoSource(id, kind) {
      const row = findClosureRow(id);
      if (!row) return;
      _photoTarget = { id, kind };
      const num = submittedRows.length + closureRows.indexOf(row) + 1;
      document.getElementById('photo-source-title').textContent = (kind === 'before' ? 'Evidence Before' : 'Evidence After');
      document.getElementById('photo-source-sub').textContent  = `Closure #${num} — pilih sumber foto`;
      document.getElementById('photo-source-overlay').classList.add('show');
    }
    // tutup popup
    function closePhotoSource() {
      document.getElementById('photo-source-overlay').classList.remove('show');
    }
    // pilih kamera / file manager (harus langsung dari klik user agar browser mengizinkan)
    function pickPhoto(mode) {
      const input = document.getElementById(mode === 'camera' ? 'cl-input-cam' : 'cl-input-file');
      closePhotoSource();
      input.click();
    }

    // foto terpilih (dari kamera / file manager)
    async function onClosurePhotoPicked(input) {
      const file = input.files && input.files[0];
      input.value = '';
      const t = _photoTarget;
      _photoTarget = null;
      const row = t && findClosureRow(t.id);
      if (!file || !row) return;
      if (!/^image\//i.test(file.type)) { showErrorToast('File harus berupa gambar.'); return; }
      try {
        const target = ((file.size || 0) > HEAVY_FILE_BYTES) ? PHOTO_TARGET_HEAVY : PHOTO_TARGET_CHARS;
        row[t.kind] = await compressImage(file, 1280, 0.72, target);
      } catch (e) {
        showErrorToast(e.message || 'Gagal memproses gambar.');
        return;
      }
      renderClosureRow(row);
    }

    // ambil lokasi GPS saat ini
    function getClosureLocation(id) {
      const row = findClosureRow(id);
      if (!row || row.locBusy) return;
      if (!navigator.geolocation) { showErrorToast('Browser ini tidak mendukung GPS.'); return; }
      row.locBusy = true;
      renderClosureRow(row);
      navigator.geolocation.getCurrentPosition(
        pos => {
          row.lat = pos.coords.latitude;
          row.lng = pos.coords.longitude;
          row.acc = (typeof pos.coords.accuracy === 'number') ? pos.coords.accuracy : null;
          row.locBusy = false;
          renderClosureRow(row);
          saveState();
        },
        err => {
          row.locBusy = false;
          renderClosureRow(row);
          const msg = err.code === 1 ? 'Izin lokasi ditolak. Aktifkan izin lokasi di browser dan pastikan alamat HTTPS.'
                    : err.code === 2 ? 'Lokasi tidak tersedia. Pastikan GPS aktif.'
                    : err.code === 3 ? 'Waktu habis saat mengambil lokasi. Coba lagi.'
                    : 'Gagal mengambil lokasi.';
          showErrorToast(msg);
        },
        { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
      );
    }

    // daftar field yang belum lengkap di 1 baris
    function rowMissing(r) {
      const m = [];
      if (!/^\d+$/.test(String(r.tracing).trim()) || parseInt(r.tracing, 10) < 1) m.push({ key: 'tracing',  label: 'Core' });
      if (!r.before && !r.existingBefore) m.push({ key: 'before',   label: 'Evidence Before' });
      if (!r.after  && !r.existingAfter)  m.push({ key: 'after',    label: 'Evidence After' });
      if (r.lat === null || r.lng === null) m.push({ key: 'location', label: 'Location' });
      return m;
    }

    // tandai field merah di kartu yang belum lengkap
    function markRowInvalid(r, missing, num) {
      const card = document.getElementById(`cl-card-${r.id}`);
      if (!card) return;
      missing.forEach(f => card.querySelector(`.cl-f[data-f="${f.key}"]`)?.classList.add('cl-invalid'));
      const err = card.querySelector('.cl-err');
      if (err) {
        err.textContent = `Closure #${num} belum lengkap: ` + missing.map(f => f.label).join(', ')
          + (missing.some(f => f.key === 'location')
              ? ' — pastikan HTTPS & izin lokasi aktif, lalu klik Ambil Lokasi.'
              : '');
        err.style.display = 'block';
        const tr = err.closest('.cl-err-tr');
        if (tr) tr.classList.add('show');
      }
    }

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
      document.querySelectorAll('.cl-invalid').forEach(el => el.classList.remove('cl-invalid'));
      document.querySelectorAll('.cl-err').forEach(el => { el.textContent = ''; el.style.display = 'none'; });
      document.querySelectorAll('.cl-err-tr').forEach(el => el.classList.remove('show'));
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

    /* ── V2: preflight lingkungan (HTTPS + GPS) ─────────────────────────
       Chrome Android memblokir geolocation di alamat http:// selain localhost.
       Kasih tahu lebih awal supaya user tidak mengira submit yang bermasalah. */
    function showEnvWarning() {
      const secure = !!window.isSecureContext;
      const hasGeo = !!(navigator && navigator.geolocation);
      if (secure && hasGeo) return;

      const host = document.querySelector('.sv-card-body');
      if (!host || document.getElementById('sv-env-warning')) return;

      const box = document.createElement('div');
      box.id = 'sv-env-warning';
      box.style.cssText = 'border-color:#fcd34d;background:linear-gradient(135deg,#fffbeb,#fef3c7);';
      box.innerHTML =
        '<div class="sv-rain-banner-icon" style="background:#d97706;"><i class="bi bi-geo-alt-fill"></i></div>' +
        '<div><div class="sv-rain-banner-title" style="color:#92400e;">Lokasi GPS belum siap di perangkat ini</div>' +
        '<p class="sv-rain-banner-sub" style="color:#b45309;">' +
        (!secure
          ? 'Buka halaman melalui <strong>HTTPS</strong> (bukan http://IP). Chrome Android memblokir GPS di alamat HTTP.'
          : 'Browser tidak menyediakan geolocation. Izinkan akses lokasi di Chrome & Android.') +
        '</p></div>';
      host.insertBefore(box, host.firstChild);
    }

    /* ─────────────────────────────────────────────────────────────
       COMPUTE VALIDATION STATE — returns {ok, errors[]}
    ───────────────────────────────────────────────────────────── */
    function computeValidation() {
      const errors = [];

      if (!selectedBoundary)               errors.push('field-boundary');
      if (!selectedClusterId)              errors.push('field-cluster-id');
      if (!selectedFdt && !fdtEmpty)       errors.push('field-fdt');
      if (!selectedPidFeeder && !pidEmpty) errors.push('field-pid');

      const planOk = currentBoundaryIsPartial
        ? (selectedAreaDone === 'Yes' || selectedAreaDone === 'No')
        : !!selectedPlan;
      if (!planOk) errors.push(currentBoundaryIsPartial ? 'field-area-done' : 'field-plan-survey');

      // baris kosong dilewati; minimal 1 baris harus terisi
      if (!closureRows.some(r => !isSkippableRow(r))) errors.push('closure-section-wrap');
      closureRows.forEach((r, i) => {
        if (isSkippableRow(r)) return;
        const miss = rowMissing(r);
        if (miss.length) { errors.push('cl-card-' + r.id); markRowInvalid(r, miss, submittedRows.length + i + 1); }
      });

      if (!currentBoundaryIsPartial && selectedPlan === 'Partial') {
        if (!(document.getElementById('inp-remark-partial')?.value.trim())) errors.push('field-remark-partial');
      }
      if (currentBoundaryIsPartial && selectedAreaDone === 'No') {
        if (!(document.getElementById('inp-remark-area-no')?.value.trim())) errors.push('field-remark-area-no');
      }

      return { ok: errors.length === 0, errors };
    }

    // validasi ringan tiap ada perubahan input
    function validateForm() {
      saveState();
      // Passive — no highlight (only highlight on submit attempt)
    }

    // validasi pas submit + tandain field kurang
    function validateAndHighlight() {
      clearAllFieldErrors();
      const { ok, errors } = computeValidation();
      if (ok) return true;

      errors.forEach(id => { if (!id.startsWith('cl-card-')) setFieldError(id, true); });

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

      let closureDetails = collectClosureRows();

      // jaga ukuran payload (foto base64) supaya tidak melewati batas 10 MB.
      // Kalau kelebihan, perketat kompresi semua foto dulu sebelum menolak submit.
      let payloadSize = closureDetails.reduce((n, c) => n + c.evidence_before.length + c.evidence_after.length, 0);
      if (payloadSize > MAX_PAYLOAD_CHARS) {
        try {
          await tightenPhotosForPayload();
          closureDetails = collectClosureRows();
          payloadSize = closureDetails.reduce((n, c) => n + c.evidence_before.length + c.evidence_after.length, 0);
        } catch (e) {
          errBox.classList.add('show');
          document.getElementById('form-error-text').textContent = e.message || 'Gagal mengompres ulang foto.';
          return;
        }
      }
      if (payloadSize > MAX_PAYLOAD_CHARS) {
        errBox.classList.add('show');
        document.getElementById('form-error-text').textContent =
          'Total ukuran foto masih terlalu besar (' + (payloadSize / 1048576).toFixed(1) + ' MB) setelah dikompresi. Batas maksimal 10 MB — kirim lebih sedikit closure per submit.';
        return;
      }

      const payload = {
        vendor:              VENDOR,
        username:            USERNAME,
        region:              selectedRegion,
        boundary:            selectedBoundary,   // Cluster Name
        cluster_id:          selectedClusterId,
        fdt_id:              selectedFdt,
        pid_feeder:          selectedPidFeeder,
        plan_survey:         selectedPlan,
        area_is_partial:     currentBoundaryIsPartial,
        area_done:           selectedAreaDone,
        existing_survey_id:  existingSurveyId || '',
        closure_details:     closureDetails,
        remark_partial:      currentBoundaryIsPartial
                               ? (selectedAreaDone === 'No' ? (document.getElementById('inp-remark-area-no')?.value.trim() || '') : '')
                               : (selectedPlan === 'Partial' ? (document.getElementById('inp-remark-partial')?.value.trim() || '') : ''),
      };

      // Jangan langsung kirim: tampilkan ringkasan + konfirmasi dulu.
      showSubmitConfirm(payload);
    }

    /* ─────────────────────────────────────────────────────────────
       KONFIRMASI SEBELUM SUBMIT (pop up summary)
    ───────────────────────────────────────────────────────────── */
    function closeSubmitConfirm() {
      const el = document.getElementById('confirm-overlay');
      if (el) el.remove();
      document.removeEventListener('keydown', _confirmEsc);
    }
    function _confirmEsc(e) { if (e.key === 'Escape') closeSubmitConfirm(); }

    // tampilkan ringkasan isi form; "Ya" → kirim, "Belum" → tutup dan kembali ke form
    function showSubmitConfirm(payload) {
      closeSubmitConfirm();

      const isDone = currentBoundaryIsPartial ? (selectedAreaDone === 'Yes') : (selectedPlan === 'Same Day');
      const remark = payload.remark_partial || '';
      const rows   = closureRows.filter(r => !isSkippableRow(r));
      const totalPointNew = rows.reduce((n, r) => n + calcTotalPoint(r.tracing), 0);
      const editCount = rows.filter(r => r.isEdit).length;
      const newCount  = rows.length - editCount;

      const ok  = '<span style="color:#059669;font-weight:700;">Terisi</span>';
      const nil = '<span style="color:#9ca3af;">—</span>';
      const fmtLoc = r => (r.lat !== null && r.lng !== null && !isNaN(Number(r.lat)) && !isNaN(Number(r.lng)))
        ? Number(r.lat).toFixed(5) + ', ' + Number(r.lng).toFixed(5) : '—';

      const rowsHtml = rows.map((r, i) => `
        <tr>
          <td style="padding:6px 8px;color:#6b7280;">${i + 1}${r.isEdit ? ' <span style="font-size:10px;background:#fef3c7;color:#92400e;border-radius:4px;padding:1px 5px;">Edit</span>' : ''}</td>
          <td style="padding:6px 8px;font-weight:600;">${escHtml(r.tracing || '—')}</td>
          <td style="padding:6px 8px;">${calcTotalPoint(r.tracing) || '—'}</td>
          <td style="padding:6px 8px;">${(r.before || r.existingBefore) ? ok : nil}</td>
          <td style="padding:6px 8px;">${(r.after  || r.existingAfter)  ? ok : nil}</td>
          <td style="padding:6px 8px;font-size:11.5px;">${escHtml(fmtLoc(r))}</td>
        </tr>`).join('');

      const kv = (k, v) => `
        <div style="display:flex;gap:10px;padding:5px 0;border-bottom:1px solid #f1f0ff;font-size:13px;">
          <div style="width:120px;flex-shrink:0;color:#6b7280;">${k}</div>
          <div style="flex:1;color:#1e1b4b;font-weight:600;word-break:break-word;">${v}</div>
        </div>`;

      const overlay = document.createElement('div');
      overlay.id = 'confirm-overlay';
      overlay.style.cssText = 'position:fixed;inset:0;z-index:99998;background:rgba(30,27,75,.6);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:16px;';
      overlay.innerHTML = `
        <div style="background:#fff;border-radius:18px;width:100%;max-width:520px;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 24px 64px rgba(30,27,75,.3);">
          <div style="padding:20px 24px 8px;">
            <p style="font-size:18px;font-weight:800;color:#1e1b4b;margin:0 0 4px;">Ringkasan Survey</p>
            <p style="font-size:12.5px;color:#6b7280;margin:0;">Periksa kembali data di bawah sebelum dikirim.</p>
          </div>
          <div style="padding:8px 24px;overflow-y:auto;flex:1;">
            ${kv('Region', escHtml(selectedRegion || '—'))}
            ${kv('Cluster Name', escHtml(selectedBoundary || '—'))}
            ${kv('Cluster ID', escHtml(selectedClusterId || '—'))}
            ${kv('FDT ID', escHtml(selectedFdt || '—'))}
            ${kv('PID Feeder', escHtml(selectedPidFeeder || '—'))}
            ${kv('Seluruh closure selesai?', isDone ? '✅ Ya, Finished' : '❌ Tidak, Partial')}
            ${(!isDone && remark) ? kv('Alasan Partial', escHtml(remark)) : ''}
             ${(editOnlyMode || currentBoundaryIsRollback) ? kv('Mode roll back / edit', 'Jawaban otomatis: Ya, Finished') : ''}
            ${kv('Closure dikirim', rows.length + ' baris' + (editCount ? ` (${newCount} baru, ${editCount} edit)` : '') + ' · Total Point ' + totalPointNew)}
            ${submittedRows.length ? kv('Sudah tersubmit', submittedRows.length + ' closure (terkunci)') : ''}
            <div style="margin-top:10px;overflow-x:auto;">
              <table style="width:100%;border-collapse:collapse;font-size:12.5px;">
                <thead><tr style="background:#eef2ff;color:#3730a3;text-align:left;">
                  <th style="padding:6px 8px;">#</th><th style="padding:6px 8px;">Core</th><th style="padding:6px 8px;">Point</th>
                  <th style="padding:6px 8px;">Before</th><th style="padding:6px 8px;">After</th><th style="padding:6px 8px;">Lokasi</th>
                </tr></thead>
                <tbody>${rowsHtml}</tbody>
              </table>
            </div>
          </div>
          <div style="padding:14px 24px 20px;border-top:1px solid #eef2ff;">
            <p style="font-size:13.5px;font-weight:700;color:#1e1b4b;margin:0 0 12px;text-align:center;">Apakah Anda sudah yakin form sudah diisi dengan benar?</p>
            <div style="display:flex;gap:10px;">
              <button type="button" id="confirm-no" style="flex:1;padding:12px;border:1.5px solid #c7d2fe;background:#fff;border-radius:12px;color:#4f46e5;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;">Belum, kembali</button>
              <button type="button" id="confirm-yes" style="flex:1;padding:12px;border:none;background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:12px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;">Ya, Submit</button>
            </div>
          </div>
        </div>`;
      document.body.appendChild(overlay);
      document.addEventListener('keydown', _confirmEsc);

      document.getElementById('confirm-no').onclick = closeSubmitConfirm;
      overlay.addEventListener('click', e => { if (e.target === overlay) closeSubmitConfirm(); });
      document.getElementById('confirm-yes').onclick = () => {
        document.getElementById('confirm-yes').disabled = true;
        closeSubmitConfirm();
        performSubmit(payload);
      };
    }

    // kirim ke API setelah user mengonfirmasi
    async function performSubmit(payload) {
      const errBox = document.getElementById('form-error');
      const btn = document.getElementById('btn-submit');
      btn.disabled = true;
      btn.innerHTML = '<span class="sv-spinner" style="border-top-color:#fff;border-color:rgba(255,255,255,.3);"></span> Submitting…';

      try {
        const data = await apiJson(`${API_URL}?action=submit`, payload);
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
          <p style="font-size:20px;font-weight:800;color:#1e1b4b;margin-bottom:8px;">Form Submitted!</p>
          <p style="font-size:13px;color:#6b7280;margin-bottom:28px;line-height:1.6;">Your Splicing has been recorded successfully.<br>You can submit another Form or close this page.</p>
          <button onclick="document.getElementById('success-overlay').remove(); openCityPopupForNew();"
            style="width:100%;padding:13px;background:linear-gradient(135deg,#4f46e5,#7c3aed);border:none;border-radius:12px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;transition:opacity .2s;">
            <i class="bi bi-plus-circle-fill"></i> Submit Another Survey
          </button>
        </div>`;
      document.body.appendChild(overlay);
    }

    /* ─────────────────────────────────────────────────────────────
       OPEN REGION POPUP FOR NEW SURVEY (reset region)
    ───────────────────────────────────────────────────────────── */
    // buka popup pilih kota buat survey baru
    function openCityPopupForNew() {
      // 1. Reset seluruh form
      resetForm();

      // 2. Reset state region
      selectedRegion   = null;

      // 3. Reset region grid selection
      document.querySelectorAll('#city-grid-wrap .city-btn').forEach(function(btn) {
        btn.classList.remove('selected');
      });

      // 4. Reset tombol confirm
      const btnConfirm = document.getElementById('btn-city-confirm');
      const btnLabel   = document.getElementById('btn-city-label');
      if (btnConfirm) btnConfirm.disabled = true;
      if (btnLabel)   btnLabel.textContent = 'Confirm Region';

      // 5. Sembunyikan card, tampilkan empty state
      document.getElementById('sv-card').style.display  = 'none';
      document.getElementById('sv-empty').style.display = 'block';

      // 6. Tampilkan popup region
      document.getElementById('city-overlay').classList.add('show');

      // 7. Simpan state kosong
      saveState();
    }

    /* ─────────────────────────────────────────────────────────────
       RESET FORM
    ───────────────────────────────────────────────────────────── */
    // reset semua field form
    function resetForm() {
      selectedBoundary = null; selectedClusterId = null;
      selectedFdt = null; fdtEmpty = false;
      selectedPidFeeder = null; pidEmpty = false;
      selectedPlan = null; selectedAreaDone = null;
      currentBoundaryIsPartial = false; currentBoundaryIsRollback = false; existingSurveyId = null;

      document.getElementById('inp-boundary').value = '';
      editOnlyMode = false;
      closureRows = [];
      submittedRows = [];
      closureCustomized = false;
      applyPlanQtyRows(0);
      addClosureRow(); // langsung 1 closure kosong setelah reset

      // Reset plan survey / area done UI
      document.getElementById('field-plan-survey').style.display = 'block';
      document.getElementById('field-area-done').style.display   = 'none';
      hideRemarks();

      resetClusterIdUI('Pilih Cluster Name terlebih dahulu.');
      resetFdtUI('Isi Cluster Name terlebih dahulu.');
      resetPidUI('Pilih FDT ID terlebih dahulu.');

      ['btn-partial','btn-sameday','btn-area-yes','btn-area-no'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.className = 'sv-toggle-btn';
      });

      // Aktifkan lagi tombol submit untuk survey berikutnya. (showSuccess() menonaktifkannya agar
      // tidak double-submit; validasi lengkap dilakukan saat klik lewat validateAndHighlight().)
      document.getElementById('btn-submit').disabled = false;
      document.getElementById('btn-submit').innerHTML = '<i class="bi bi-send-fill"></i> Submit Survey';
      document.getElementById('form-error').classList.remove('show');
      saveState();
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
    reconcileRestoredBoundary();  // V2: selaraskan state lama dengan DB
    showEnvWarning();             // V2: peringatan HTTPS / GPS di Android
    loadRegions();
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
    const PING_URL       = '../../API/survey_closure/survey_closure_v2.php?action=ping';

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
      fetch('../../API/survey_closure/survey_closure_v2.php?action=ping', {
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
      // Reset seluruh form & state region
      resetForm();
      selectedRegion   = null;
      clearState();
      // Sembunyikan survey card, tampilkan empty state
      document.getElementById('sv-card').style.display  = 'none';
      document.getElementById('sv-empty').style.display = 'block';
      // Reset badge
      document.getElementById('badge-city').textContent     = '—';
      // Reset region grid selection
      document.querySelectorAll('.city-btn.selected').forEach(b => b.classList.remove('selected'));
      const confirmBtn = document.getElementById('btn-city-confirm');
      if (confirmBtn) { confirmBtn.disabled = true; }
      const cityLabel = document.getElementById('btn-city-label');
      if (cityLabel) { cityLabel.textContent = 'Confirm Region'; }
      // Buka popup region
      document.getElementById('city-overlay').classList.add('show');
    }

    // Start idle timer on page load
    resetIdleTimer();
  </script>

</body>
</html>