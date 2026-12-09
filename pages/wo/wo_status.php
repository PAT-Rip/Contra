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
  <title>Work Order — Status</title>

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

      --c-waiting-bg:  #EBF1FB; --c-waiting-tx:  #1D4ED8;
      --c-approved-bg: #EAFAF0; --c-approved-tx: #15803D;
      --c-rejected-bg: #FEF1F0; --c-rejected-tx: #B42318;
      --c-pending-bg:  #FDF6E9; --c-pending-tx:  #B45309;

      --radius: 10px;
      --navbar-h: 58px;
      --shadow-sm: 0 1px 3px rgba(16,24,40,.06), 0 1px 2px rgba(16,24,40,.04);
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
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
      font-size: 10px; font-weight: 800; flex-shrink: 0;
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

    /* ── PAGE WRAP ───────────────────────────────────────────── */
    .page-wrap { padding: 24px 24px 72px; max-width: 100%; margin: 0 auto; }

    .page-heading {
      display: flex; align-items: center; justify-content: space-between;
      gap: 16px; margin-bottom: 20px; flex-wrap: wrap;
    }
    .page-heading-left { display: flex; align-items: center; gap: 12px; }
    .page-heading-icon {
      width: 40px; height: 40px; border-radius: 10px;
      background: var(--c-accent); border: 1px solid var(--c-accent-dk);
      display: flex; align-items: center; justify-content: center;
      font-size: 17px; color: #fff; flex-shrink: 0;
      box-shadow: 0 2px 8px rgba(11,94,88,.25);
    }
    .page-heading h1 { font-size: 16px; font-weight: 800; color: var(--c-text); letter-spacing: -.4px; line-height: 1.2; }
    .page-heading p { font-size: 11.5px; color: var(--c-faint); margin-top: 2px; }
    .page-heading-right { display: flex; align-items: center; gap: 8px; }
    .topbar-count {
      font-size: 11px; color: var(--c-accent);
      background: var(--c-accent-bg); border: 1px solid var(--c-accent-lt);
      padding: 4px 12px; border-radius: 99px; font-weight: 700;
    }

    .btn-refresh {
      display: flex; align-items: center; gap: 6px;
      padding: 7px 14px; border-radius: 7px;
      background: var(--c-accent); border: 1px solid var(--c-accent-dk);
      font-family: inherit; font-size: 11.5px; font-weight: 600;
      color: #fff; cursor: pointer;
      transition: all .12s; box-shadow: 0 1px 4px rgba(11,94,88,.2);
    }
    .btn-refresh:hover { background: var(--c-accent-dk); box-shadow: 0 2px 8px rgba(11,94,88,.3); }
    .btn-refresh i { font-size: 13px; }

    .btn-export {
      display: flex; align-items: center; gap: 6px;
      padding: 6px 13px; border-radius: 7px;
      background: var(--c-surface); border: 1px solid var(--c-border-md);
      font-family: inherit; font-size: 11.5px; font-weight: 600;
      color: var(--c-accent-dk); cursor: pointer;
      transition: all .12s;
    }
    .btn-export:hover { background: var(--c-accent-bg); border-color: var(--c-accent); }
    .btn-export:disabled { opacity: .5; cursor: not-allowed; }
    .btn-export i { font-size: 13px; }

    .content { display: flex; flex-direction: column; gap: 16px; }

    /* ── SECTION CARD ────────────────────────────────────────── */
    .section-card {
      background: var(--c-surface);
      border: 1px solid var(--c-border);
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      overflow: visible; /* allow border-radius clipping via child */
    }
    /* clip rounded corners tanpa block sticky */
    .section-card > .section-card-header:first-child {
      border-radius: var(--radius) var(--radius) 0 0;
    }
    .section-card-body:last-child {
      border-radius: 0 0 var(--radius) var(--radius);
      overflow: hidden;
    }
    /* NOTE: wo-table-wrap & pivot-wrap butuh overflow-x:auto agar bisa discroll
       horizontal. Jangan pakai overflow:hidden di sini walau selector-nya
       lebih spesifik (:last-child) daripada rule overflow-x:auto di bawah —
       itu yang bikin scroll-x "terkunci" sebelumnya. */
    .wo-table-wrap:last-child,
    .pivot-wrap:last-child {
      border-radius: 0 0 var(--radius) var(--radius);
      overflow-x: auto;
      overflow-y: hidden;
    }
    .section-card-header {
      display: flex; align-items: center; justify-content: space-between;
      padding: 14px 18px;
      border-bottom: 1px solid var(--c-border);
      background: #FAFBFC;
    }
    .section-card-title {
      display: flex; align-items: center; gap: 8px;
      font-size: 12.5px; font-weight: 700; color: var(--c-text);
    }
    .section-card-title i { font-size: 13px; color: var(--c-accent); }
    .section-card-meta {
      font-size: 11px; color: var(--c-faint); font-weight: 500;
    }
    .section-card-body { padding: 0; }

    /* ── FILTER CARD ─────────────────────────────────────────── */
    .filter-card {
      background: var(--c-surface);
      border: 1px solid var(--c-border);
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      padding: 16px 20px 18px;
      margin-bottom: 4px;
    }
    .filter-card-header {
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 14px;
    }
    .filter-card-title {
      display: flex; align-items: center; gap: 7px;
      font-size: 12.5px; font-weight: 700; color: var(--c-text);
    }
    .filter-card-title i { font-size: 13px; color: var(--c-accent); }
    .filter-active-count {
      display: none;
      font-size: 10px; font-weight: 700; color: var(--c-accent);
      background: var(--c-accent-bg); border: 1px solid var(--c-accent-lt);
      padding: 2px 8px; border-radius: 99px; letter-spacing: .2px;
    }
    .filter-active-count.visible { display: inline-flex; align-items: center; }
    .btn-reset-filter {
      display: flex; align-items: center; gap: 5px;
      padding: 5px 12px; border-radius: 6px;
      background: transparent; border: 1px solid var(--c-border);
      font-family: inherit; font-size: 11px; font-weight: 600;
      color: var(--c-muted); cursor: pointer; transition: all .13s;
    }
    .btn-reset-filter:hover { background: #FEF1F0; border-color: #F3C6C2; color: #B42318; }
    .btn-reset-filter i { font-size: 11px; }
    .pivot-reset-btn {
      display: none; align-items: center; gap: 5px;
      padding: 4px 10px; border-radius: 6px;
      background: transparent; border: 1px solid var(--c-border);
      font-family: inherit; font-size: 10.5px; font-weight: 600;
      color: var(--c-muted); cursor: pointer; transition: all .13s;
    }
    .pivot-reset-btn:hover { background: #FEF1F0; border-color: #F3C6C2; color: #B42318; }
    .pivot-reset-btn.visible { display: inline-flex; }

    .filter-bar {
      display: grid;
      grid-template-columns: 1.2fr 1.2fr repeat(5, 1fr);
      gap: 12px;
    }
    @media (max-width: 1100px) { .filter-bar { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 700px)  { .filter-bar { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 460px)  { .filter-bar { grid-template-columns: 1fr; } }

    .filter-group { display: flex; flex-direction: column; gap: 4px; }
    .filter-label {
      font-size: 10px; font-weight: 700; text-transform: uppercase;
      letter-spacing: .5px; color: var(--c-faint);
    }
    .filter-select, .filter-input {
      width: 100%; padding: 7px 10px;
      border: 1px solid var(--c-border); border-radius: 7px;
      font-family: inherit; font-size: 12px; color: var(--c-text);
      background: var(--c-bg); outline: none;
      transition: border-color .12s, background .12s, box-shadow .12s;
      height: 34px;
    }

    /* ── MULTI-SELECT COMPONENT ─────────────────────────────── */
    .multi-select { position: relative; width: 100%; }
    .ms-trigger {
      display: flex; align-items: center; justify-content: space-between;
      width: 100%; height: 34px; padding: 0 10px;
      border: 1px solid var(--c-border); border-radius: 7px;
      background: var(--c-bg); cursor: pointer;
      font-family: inherit; font-size: 12px; color: var(--c-text);
      transition: border-color .12s, background .12s, box-shadow .12s;
    }
    .ms-trigger:hover { border-color: var(--c-border-md); background: #fff; }
    .ms-trigger.active {
      border-color: var(--c-accent); background: #fff;
      box-shadow: 0 0 0 3px rgba(11,94,88,.08);
    }
    .ms-trigger .ms-text {
      overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
      flex: 1; text-align: left;
    }
    .ms-trigger .ms-text.ms-placeholder { color: var(--c-muted); }
    .ms-trigger .ms-arrow {
      font-size: 10px; color: var(--c-faint); margin-left: 6px;
      transition: transform .15s; flex-shrink: 0;
    }
    .ms-trigger.active .ms-arrow { transform: rotate(180deg); }
    .ms-trigger .ms-badge {
      display: none; align-items: center; justify-content: center;
      min-width: 18px; height: 18px; padding: 0 5px;
      border-radius: 99px; background: var(--c-accent);
      color: #fff; font-size: 10px; font-weight: 700;
      margin-left: 6px; flex-shrink: 0;
    }
    .ms-trigger .ms-badge.show { display: inline-flex; }
    .ms-drop {
      display: none; position: absolute; top: calc(100% + 3px); left: 0; right: 0;
      z-index: 50; background: #fff; border: 1px solid var(--c-border);
      border-radius: 8px; max-height: 260px;
      box-shadow: 0 8px 24px rgba(16,24,40,.12);
      overflow: hidden; flex-direction: column;
    }
    .ms-drop.show { display: flex; }
    .ms-search { flex: 0 0 auto; padding: 6px 8px; border-bottom: 1px solid var(--c-border); }
    .ms-search-input {
      width: 100%; padding: 5px 8px;
      border: 1px solid var(--c-border); border-radius: 5px;
      font-family: inherit; font-size: 11px; color: var(--c-text);
      background: var(--c-bg); outline: none;
    }
    .ms-search-input:focus { border-color: var(--c-accent); }
    .ms-options { flex: 1 1 auto; min-height: 0; overflow-y: auto; padding: 4px 0; }
    .ms-opt {
      display: flex; align-items: center; gap: 8px;
      padding: 6px 10px; cursor: pointer; font-size: 12px;
      color: var(--c-text); transition: background .1s;
    }
    .ms-opt:hover { background: var(--c-accent-bg); }
    .ms-opt input[type="checkbox"] {
      width: 14px; height: 14px; accent-color: var(--c-accent);
      cursor: pointer; flex-shrink: 0;
    }
    .ms-opt-label { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ms-actions {
      display: flex; flex: 0 0 auto; gap: 6px; padding: 6px 8px;
      border-top: 1px solid var(--c-border); background: #FAFBFC;
    }
    .ms-actions button {
      flex: 1; padding: 4px 0; border: 1px solid var(--c-border);
      border-radius: 5px; background: #fff; font-family: inherit;
      font-size: 10.5px; font-weight: 600; cursor: pointer;
      color: var(--c-muted); transition: all .12s;
    }
    .ms-actions button:hover { background: var(--c-accent-bg); border-color: var(--c-accent); color: var(--c-accent); }
    .filter-select:focus, .filter-input:focus {
      border-color: var(--c-accent);
      background: #fff;
      box-shadow: 0 0 0 3px rgba(11,94,88,.08);
    }
    .filter-select:hover:not(:focus), .filter-input:hover:not(:focus) {
      border-color: var(--c-border-md);
      background: #fff;
    }
    .filter-combo { position: relative; }
    .filter-input-wrap { position: relative; }
    .filter-input-wrap .bi-search {
      position: absolute; left: 9px; top: 50%; transform: translateY(-50%);
      font-size: 11px; color: var(--c-faint); pointer-events: none;
    }
    .filter-input-wrap .filter-input { padding-left: 28px; }
    .filter-drop {
      position: absolute; top: calc(100% + 3px); left: 0; right: 0; z-index: 50;
      background: #fff; border: 1px solid var(--c-border); border-radius: 8px;
      max-height: 200px; overflow-y: auto;
      box-shadow: 0 8px 24px rgba(16,24,40,.12);
      display: none;
    }
    .filter-drop.show { display: block; }
    .filter-drop-item {
      padding: 8px 12px; font-size: 12px; cursor: pointer;
      color: var(--c-text); border-radius: 4px; margin: 2px 4px;
      transition: background .1s;
    }
    .filter-drop-item:hover { background: var(--c-accent-bg); color: var(--c-accent); }
    .filter-drop-item.selected { background: var(--c-accent-bg); font-weight: 600; color: var(--c-accent); }

    /* ── PIVOT TABLE ─────────────────────────────────────────── */
    .pivot-wrap { overflow-x: auto; }
    table.pivot-tbl { border-collapse: collapse; font-size: 12px; width: 100%; min-width: 480px; }
    table.pivot-tbl th {
      padding: 10px 18px; text-align: left;
      font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
      color: var(--c-muted); border-bottom: 1px solid var(--c-border);
      background: #F8FAFB; white-space: nowrap;
    }
    table.pivot-tbl th.num { text-align: center; }
    /* garis vertikal antar kolom ikut naik sampai ke baris nama kolom (header),
       sama seperti di baris Total */
    table.pivot-tbl th { border-right: 1px solid var(--c-border); }
    table.pivot-tbl td {
      padding: 11px 18px; border-bottom: 1px solid var(--c-border);
      border-right: 1px solid var(--c-border);
      vertical-align: middle; white-space: nowrap;
    }
    table.pivot-tbl td:first-child { border-left: none; }
    table.pivot-tbl tbody tr:last-child td { border-bottom: none; }
    table.pivot-tbl tbody tr:hover td { background: #F7F9FB; }
    .pivot-row-label { font-weight: 600; color: var(--c-text); min-width: 160px; }
    .pivot-cell { text-align: center; min-width: 90px; }
    .pivot-cell.clickable, .pivot-total-col.clickable { cursor: pointer; }
    .pivot-cell.clickable:hover { background: var(--c-accent-bg); }
    .pivot-cell.clickable .pivot-num { text-decoration: underline dotted; text-decoration-color: var(--c-accent); }
    .pivot-cell.clickable:hover .pivot-num { color: var(--c-accent); }
    .pivot-bar-wrap { display: flex; align-items: center; justify-content: center; flex-direction: column; gap: 5px; }
    .pivot-num { font-size: 14px; font-weight: 700; font-variant-numeric: tabular-nums; color: var(--c-text); }
    .pivot-bar { height: 4px; border-radius: 99px; background: var(--c-border); width: 56px; overflow: hidden; }
    .pivot-bar-fill { height: 100%; border-radius: 99px; background: var(--c-accent); transition: width .5s ease; }
    .pivot-zero { color: var(--c-faint); font-size: 14px; }
    .pivot-total-col {
      font-weight: 700; color: var(--c-accent);
      font-variant-numeric: tabular-nums; text-align: center;
      font-size: 14px;
    }
    .pivot-total-row td {
      background: var(--c-accent-bg) !important;
      font-weight: 700; border-top: 2px solid var(--c-accent-lt);
    }

    /* ── PIVOT SUB STATUS (children of the "Approved" row) ──────── */
    .pivot-sub-row td {
      background: #FAFBFD;
      border-bottom: 1px dashed var(--c-border);
    }
    .pivot-sub-row:hover td { background: #F1F5F8 !important; }
    .pivot-sub-row:last-of-type td { border-bottom: 1px solid var(--c-border); }
    .pivot-sub-row td:first-child {
      border-left: 3px solid var(--c-accent-lt);
    }
    .pivot-sub-label {
      padding-left: 38px; padding-right: 10px;
      font-weight: 500; color: var(--c-muted); font-size: 11px;
      position: relative;
      /* table-cell (bukan flex) supaya tinggi sel = tinggi baris penuh,
         sehingga garis vertikal bisa menyambung utuh antar baris. */
      display: table-cell; vertical-align: middle;
    }
    /* tree connector: garis vertikal FULL dari bawah baris header kolom
       sampai bawah baris terakhir + cabang horizontal ke label */
    .pivot-sub-label::before {
      content: ''; position: absolute; left: 18px; top: -1px; bottom: -1px;
      width: 1px; background: var(--c-border);
    }
    .pivot-sub-label::after {
      content: ''; position: absolute; left: 18px; top: 50%;
      width: 10px; height: 1px; background: var(--c-border);
    }
    .pivot-sub-pill {
      display: inline-block; padding: 2px 9px; border-radius: 99px;
      background: var(--c-accent-bg); color: var(--c-accent);
      font-size: 10px; font-weight: 700; letter-spacing: .2px;
    }
    .pivot-sub-num {
      font-size: 12px; font-weight: 600; color: var(--c-muted);
      font-variant-numeric: tabular-nums;
    }
    .pivot-sub-total {
      font-size: 12px; font-weight: 700; color: var(--c-accent);
      opacity: .75; font-variant-numeric: tabular-nums;
    }
    /* parent = level general_status (header grup), child = level sub_status */
    /* parent = level general_status (header grup), child = level sub_status.
       Disamakan visualnya dengan baris biasa (tanpa child) — hanya beda
       lewat tombol caret di kanan, bukan lewat warna/berat teks. */
    .pivot-sub-parent .pivot-sub-pill { background: var(--c-accent-bg); color: var(--c-accent); }
    .pivot-sub-child .pivot-sub-label { padding-left: 58px; }
    .pivot-sub-header { background: var(--c-accent-bg); }
    .pivot-sub-header td {
      font-size: 12px; font-weight: 700; color: var(--c-accent);
      border-bottom: 1px solid var(--c-border);
    }
    .pivot-sub-head-label { letter-spacing: .2px; }
    .pivot-caret-btn {
      display: inline-flex; align-items: center; justify-content: center;
      width: 18px; height: 18px; flex-shrink: 0;
      position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
      border: 1px solid transparent; border-radius: 4px;
      background: transparent; color: var(--c-muted); cursor: pointer;
      font-size: 10px; line-height: 1; padding: 0;
    }
    .pivot-caret-btn:hover { background: var(--c-accent-bg); color: var(--c-accent); }
    /* Whole label cell is clickable to collapse/expand, not just the caret icon. */
    .pivot-sub-parent .pivot-sub-label { cursor: pointer; padding-right: 36px; }
    /* opacity dimming saat collapsed sengaja dihapus — supaya pill tetap
       identik warnanya dengan baris tanpa child, baik saat collapsed
       maupun expanded (lihat permintaan: tampilan harus tetap sama). */

    /* ── MAIN TABLE ──────────────────────────────────────────── */
    .wo-table-wrap { width: 100%; overflow-x: auto; overflow-y: visible; }
    table.wo-tbl {
      border-collapse: collapse; font-size: 12px;
      min-width: 1400px; width: 100%; table-layout: auto;
    }
    table.wo-tbl thead { background: #F8FAFB; }
    table.wo-tbl th {
      padding: 10px 14px; text-align: left;
      font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
      color: var(--c-muted); border-bottom: 2px solid var(--c-border);
      white-space: nowrap;
    }
    table.wo-tbl th.sortable {
      cursor: pointer; user-select: none;
      transition: color .12s, background .12s;
    }
    table.wo-tbl th.sortable:hover { color: var(--c-text); background: #F0F3F6; }
    table.wo-tbl th.sortable .sort-arrow {
      display: inline-block; width: 10px; margin-left: 3px;
      font-size: 9px; color: var(--c-faint); opacity: .5;
    }
    table.wo-tbl th.sortable.sort-active { color: var(--c-accent); }
    table.wo-tbl th.sortable.sort-active .sort-arrow { color: var(--c-accent); opacity: 1; }
    table.wo-tbl td {
      padding: 9px 14px; border-bottom: 1px solid var(--c-border);
      vertical-align: middle; white-space: nowrap;
      color: var(--c-text);
    }
    table.wo-tbl tbody tr:nth-child(even) td { background: #FAFBFC; }
    table.wo-tbl tbody tr:last-child td { border-bottom: none; }
    table.wo-tbl tbody tr:hover td { background: var(--c-accent-bg) !important; }
    .td-no { text-align: center; color: var(--c-faint); font-size: 11px; font-weight: 500; width: 36px; }
    .td-woid {
      font-weight: 700; font-variant-numeric: tabular-nums;
      color: var(--c-accent); font-size: 11.5px;
      letter-spacing: -.2px;
    }
    .td-date { font-variant-numeric: tabular-nums; color: var(--c-muted); font-size: 11px; }
    .td-muted { color: var(--c-muted); }

    /* Status badge */
    .badge {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 3px 9px 3px 7px; border-radius: 99px;
      font-size: 10.5px; font-weight: 600;
      white-space: nowrap; letter-spacing: .1px;
    }
    .badge::before { content: ''; width: 5px; height: 5px; border-radius: 50%; flex-shrink: 0; }
    .badge-waiting  { background: var(--c-waiting-bg);  color: var(--c-waiting-tx);  } .badge-waiting::before  { background: var(--c-waiting-tx); }
    .badge-approved { background: var(--c-approved-bg); color: var(--c-approved-tx); } .badge-approved::before { background: var(--c-approved-tx); }
    .badge-rejected { background: var(--c-rejected-bg); color: var(--c-rejected-tx); } .badge-rejected::before { background: var(--c-rejected-tx); }
    .badge-pending  { background: var(--c-pending-bg);  color: var(--c-pending-tx);  } .badge-pending::before  { background: var(--c-pending-tx); }
    .badge-ny-create { background: #EEF2FF; color: #4338CA; } .badge-ny-create::before { background: #4338CA; }

    /* Reject tooltip */
    .reject-wrap { display: inline-flex; align-items: center; gap: 5px; }
    .reject-info-btn {
      position: relative;
      display: inline-flex; align-items: center; justify-content: center;
      width: 16px; height: 16px; border-radius: 50%;
      background: var(--c-rejected-bg); border: 1px solid #F3C6C2;
      color: var(--c-rejected-tx); font-size: 9px; font-weight: 800;
      cursor: default; font-style: normal; flex-shrink: 0; line-height: 1;
    }
    .reject-info-btn .rtooltip {
      visibility: hidden; opacity: 0;
      position: absolute; bottom: calc(100% + 8px); left: 50%; transform: translateX(-50%);
      background: var(--c-navy); color: #F8FAFC;
      font-size: 11.5px; font-weight: 400;
      padding: 10px 13px; border-radius: 9px;
      white-space: normal; width: 230px; line-height: 1.55;
      box-shadow: 0 8px 24px rgba(0,0,0,.2);
      pointer-events: none;
      transition: opacity .12s, visibility .12s;
      z-index: 300; text-align: left;
    }
    .reject-info-btn .rtooltip strong { display: block; margin-bottom: 4px; color: #F87171; font-size: 10px; text-transform: uppercase; letter-spacing: .4px; }
    .reject-info-btn .rtooltip::after {
      content: ''; position: absolute; top: 100%; left: 50%; transform: translateX(-50%);
      border: 6px solid transparent; border-top-color: var(--c-navy);
    }
    .reject-info-btn:hover .rtooltip { visibility: visible; opacity: 1; }
    /* Ikon "i" tanggal: Approved (hijau) & General Status (biru) */
    .reject-info-btn.info-approved { background: var(--c-approved-bg); border-color: #A7E3C0; color: var(--c-approved-tx); }
    .reject-info-btn.info-approved .rtooltip strong { color: #4ADE80; }
    .reject-info-btn.info-gs { background: #EFF6FF; border-color: #BFDBFE; color: #1D4ED8; }
    .reject-info-btn.info-gs .rtooltip strong { color: #93C5FD; }
    .reject-info-btn .rtooltip .info-date { font-weight: 700; font-size: 12.5px; }
    .reject-info-btn .rtooltip .info-by { color: #CBD5E1; font-size: 11px; }
    .reject-info-btn .rtooltip .info-sep { margin-top: 8px; }
    .reject-info-btn .rtooltip { width: auto; min-width: 170px; max-width: 260px; }

    /* Loading / empty states */
    .state-row td { text-align: center; padding: 40px; color: var(--c-muted); font-size: 12.5px; }
    .spinner {
      display: inline-block; width: 14px; height: 14px; border-radius: 50%;
      border: 2px solid var(--c-border); border-top-color: var(--c-accent);
      animation: spin .7s linear infinite; margin-right: 6px; vertical-align: middle;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    .pivot-total-label {
      color: var(--c-accent); font-size: 11px; font-weight: 700;
      text-transform: uppercase; letter-spacing: .5px;
    }

    /* ── LOGOUT OVERLAY ──────────────────────────────────────── */
    .overlay {
      display: none; position: fixed; inset: 0; z-index: 500;
      background: rgba(12,24,42,.55); backdrop-filter: blur(5px);
      align-items: center; justify-content: center;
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

    /* ── ATTACHMENT BUTTON + MODAL ──────────────────────────── */
    .att-btn {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 5px 10px; border-radius: 99px;
      background: var(--c-accent-bg); border: 1px solid var(--c-accent-lt);
      color: var(--c-accent-dk); font-family: inherit;
      font-size: 11.5px; font-weight: 700; cursor: pointer;
      transition: background .12s, box-shadow .12s;
    }
    .att-btn:hover { background: var(--c-accent-lt); box-shadow: 0 1px 4px rgba(11,94,88,.18); }
    .att-btn i { font-size: 12px; }

    .att-modal-overlay {
      display: none; position: fixed; inset: 0; z-index: 600;
      background: rgba(12,24,42,.55); backdrop-filter: blur(5px);
      align-items: center; justify-content: center; padding: 20px;
    }
    .att-modal-overlay.show { display: flex; }
    .att-modal {
      background: var(--c-surface); border-radius: 14px;
      width: 100%; max-width: 420px;
      box-shadow: 0 24px 64px rgba(0,0,0,.22);
      border: 1px solid var(--c-border);
      overflow: hidden;
    }
    .att-modal-header {
      display: flex; align-items: flex-start; justify-content: space-between;
      padding: 18px 20px; border-bottom: 1px solid var(--c-border);
      background: #F8FAFB;
    }
    .att-modal-title { font-size: 14px; font-weight: 800; color: var(--c-text); }
    .att-modal-woid  { font-size: 11.5px; font-weight: 600; color: var(--c-accent); margin-top: 2px; font-family: monospace; }
    .att-modal-close {
      width: 28px; height: 28px; border-radius: 7px; border: none;
      background: transparent; color: var(--c-muted); cursor: pointer;
      display: flex; align-items: center; justify-content: center; font-size: 13px;
      transition: background .12s, color .12s;
    }
    .att-modal-close:hover { background: var(--c-bg); color: var(--c-text); }
    .att-modal-list { padding: 10px; max-height: 360px; overflow-y: auto; }
    .att-item {
      display: flex; align-items: center; gap: 12px;
      padding: 10px 12px; border-radius: 10px;
      text-decoration: none; color: inherit;
      transition: background .12s;
    }
    .att-item:hover { background: var(--c-accent-bg); }
    .att-item-icon {
      width: 36px; height: 36px; border-radius: 9px; flex-shrink: 0;
      background: var(--c-bg); border: 1px solid var(--c-border);
      display: flex; align-items: center; justify-content: center;
      font-size: 16px; color: var(--c-accent);
    }
    .att-item-text { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
    .att-item-label { font-size: 12.5px; font-weight: 700; color: var(--c-text); }
    .att-item-file  { font-size: 11px; color: var(--c-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .att-item-dl    { font-size: 14px; color: var(--c-faint); flex-shrink: 0; }
    .att-item:hover .att-item-dl { color: var(--c-accent); }
    .att-item-date  { font-size: 10.5px; color: var(--c-faint); display: flex; align-items: center; gap: 4px; margin-top: 1px; }
    .att-empty { padding: 24px 12px; text-align: center; font-size: 12px; color: var(--c-faint); }

    /* ── REMARKS DETAIL BUTTON + MODAL ──────────────────────── */
    .remarks-btn {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 5px 10px; border-radius: 99px;
      background: var(--c-accent-bg); border: 1px solid var(--c-accent-lt);
      color: var(--c-accent-dk); font-family: inherit;
      font-size: 11.5px; font-weight: 700; cursor: pointer;
      transition: background .12s, box-shadow .12s;
    }
    .remarks-btn:hover { background: var(--c-accent-lt); box-shadow: 0 1px 4px rgba(11,94,88,.18); }
    .remarks-btn i { font-size: 12px; }

    .remarks-modal { max-width: 480px; }
    .remarks-modal-body {
      padding: 18px 20px; max-height: 400px; overflow-y: auto;
      font-size: 12.5px; line-height: 1.7; color: var(--c-text);
      white-space: pre-wrap; word-break: break-word;
    }

    /* ── TABLE ROW ──────────────────────────────────────────── */
    table.wo-tbl tbody tr.wo-row { transition: background .12s; }
    table.wo-tbl tbody tr.wo-row:hover td { background: var(--c-accent-bg) !important; }

    /* ── STATUS BADGE (expandable row) ──────────────────────── */
    .wo-status-badge {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 7px 16px; border-radius: 99px;
      font-size: 12.5px; font-weight: 700; letter-spacing: .1px;
    }
    .wo-status-badge::before { content: ''; width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
    .wo-status-badge.s-pending {
      background: #EBF1FB; color: #1D4ED8;
    }
    .wo-status-badge.s-pending::before { background: #1D4ED8; }
    .wo-status-badge.s-active {
      background: #EDF7F6; color: #0B5E58;
    }
    .wo-status-badge.s-active::before { background: #0B5E58; animation: pulse-dot 1.5s infinite; }
    .wo-status-badge.s-done {
      background: #EAFAF0; color: #15803D;
    }
    .wo-status-badge.s-done::before { background: #15803D; }
    .wo-status-badge.s-rejected {
      background: #FEF1F0; color: #B42318;
    }
    .wo-status-badge.s-rejected::before { background: #B42318; }
    @keyframes pulse-dot { 0%,100%{ opacity:1; } 50%{ opacity:.4; } }

    @media (max-width: 760px) {
      .navbar-nav { display: none; }
      .navbar-sep { display: none; }
      .page-heading h1 { font-size: 15px; }
    }
    @media (max-width: 480px) {
      .page-wrap { padding: 14px 12px 50px; }
      .navbar-username { display: none; }
      .navbar-user { padding: 5px; border-radius: 50%; }
      .section-card-meta { display: none; }
    }
  
    /* ── COLLAPSIBLE SECTION CARD ────────────────────────────── */
    .section-card-header.collapsible { cursor: pointer; user-select: none; }
    .section-card-header.collapsible:hover { background: #F3F6F9; }
    .section-toggle-btn {
      display: inline-flex; align-items: center; justify-content: center;
      width: 24px; height: 24px; padding: 0; margin-right: 2px;
      border: none; background: transparent; border-radius: 6px;
      color: var(--c-muted, #667085); cursor: pointer; flex-shrink: 0;
      transition: background .15s, color .15s;
    }
    .section-toggle-btn:hover { background: var(--c-accent-bg); color: var(--c-accent); }
    .section-toggle-btn i { font-size: 12px; transition: transform .2s ease; }
    .section-card.collapsed > .section-card-body { display: none; }
    .section-card.collapsed > .section-card-header {
      border-bottom-color: transparent;
      border-radius: var(--radius);
    }
    .section-card.collapsed .section-toggle-btn i { transform: rotate(-90deg); }
  </style>
</head>
<body>

  <!-- ── NAVBAR ──────────────────────────────────────────────── -->
  <nav class="navbar">
    <div class="navbar-brand">
      <div class="navbar-icon">WO</div>
      <div class="navbar-title">Work Order</div>
    </div>
    <div class="navbar-sep"></div>
    <div class="navbar-nav">
      <a href="wo_page.php"><i class="bi bi-plus-circle"></i> Request Work Order</a>
      <a href="wo_status.php" class="active"><i class="bi bi-list-check"></i> Work Order Status</a>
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

    <div class="page-heading">
      <div class="page-heading-left">
        <div class="page-heading-icon"><i class="bi bi-list-check"></i></div>
        <div>
          <h1>Work Order Status</h1>
          <p>Monitoring &amp; overview of all Work Orders</p>
        </div>
      </div>
      <div class="page-heading-right">
        <span class="topbar-count" id="wo-count">—</span>
        <button class="btn-refresh" onclick="loadAll()">
          <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
      </div>
    </div>

    <div class="content">

      <!-- Filter Card -->
      <div class="filter-card">
        <div class="filter-card-header">
          <div class="filter-card-title">
            <i class="bi bi-funnel"></i>
            Filter
            <span class="filter-active-count" id="filter-active-count"></span>
          </div>
          <button class="btn-reset-filter" id="btn-reset-filter" onclick="resetFilters()">
            <i class="bi bi-x-circle"></i> Reset
          </button>
        </div>
        <div class="filter-bar" id="filter-bar">
          <div class="filter-group">
            <span class="filter-label">Project Name</span>
            <div class="filter-input-wrap">
              <i class="bi bi-search"></i>
              <input type="text" id="f-project-name" class="filter-input" placeholder="Search Project Name…" autocomplete="off" oninput="onProjectNameInput()">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Work Order ID</span>
            <div class="filter-combo">
              <div class="filter-input-wrap">
                <i class="bi bi-search"></i>
                <input type="text" id="f-wo-id" class="filter-input" placeholder="Search Work Order ID…" autocomplete="off" oninput="onFilterChange()" onfocus="openFilterDrop('f-wo-id','fd-wo-id')" onblur="setTimeout(()=>closeFilterDrop('fd-wo-id'),180)">
              </div>
              <div class="filter-drop" id="fd-wo-id"></div>
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Node ID</span>
            <div class="filter-combo">
              <div class="filter-input-wrap">
                <i class="bi bi-search"></i>
                <input type="text" id="f-node-id" class="filter-input" placeholder="Search Node ID…" autocomplete="off" oninput="onFilterChange()" onfocus="openFilterDrop('f-node-id','fd-node-id')" onblur="setTimeout(()=>closeFilterDrop('fd-node-id'),180)">
              </div>
              <div class="filter-drop" id="fd-node-id"></div>
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Project Type</span>
            <div class="multi-select" id="ms-f-project-type">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="project_type"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-project-type" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Flagging Area</span>
            <div class="multi-select" id="ms-f-flagging">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="flagging_area_type"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-flagging" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Fishbone Type</span>
            <div class="multi-select" id="ms-f-fishbone">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="fishbone_type"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-fishbone" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Vendor</span>
            <div class="multi-select" id="ms-f-vendor">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="assign_vendor"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-vendor" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Approval Status</span>
            <div class="multi-select" id="ms-f-status">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="status_approval"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-status" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">General Status</span>
            <div class="multi-select" id="ms-f-dismantle-status">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="general_status"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-dismantle-status" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Sub Status</span>
            <div class="multi-select" id="ms-f-sub-status">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="sub_status"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-sub-status" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">City</span>
            <div class="multi-select" id="ms-f-city">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="city"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-city" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Region</span>
            <div class="multi-select" id="ms-f-region">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="region"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-region" value="">
            </div>
          </div>
        </div>
      </div>

      <!-- Pivot Summary -->
      <div class="section-card">
        <div class="section-card-header">
          <div class="section-card-title">
            <i class="bi bi-grid-3x3-gap"></i>
            Summary by Flagging Area &amp; Status
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <span class="section-card-meta">Auto-generated pivot based on active filters</span>
            <button class="pivot-reset-btn" id="pivot-reset-btn" onclick="resetPivotFilters()"><i class="bi bi-x-circle"></i> Reset Pivot</button>
          </div>
        </div>
        <div class="section-card-body">
          <div class="pivot-wrap">
            <table class="pivot-tbl" id="pivot-tbl">
              <tbody><tr class="state-row"><td><span class="spinner"></span>Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Pivot Summary (Region) -->
      <div class="section-card">
        <div class="section-card-header">
          <div class="section-card-title">
            <i class="bi bi-geo-alt"></i>
            Summary by Region &amp; Status
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <span class="section-card-meta">Auto-generated pivot based on active filters</span>
            <button class="pivot-reset-btn" onclick="resetPivotFilters()"><i class="bi bi-x-circle"></i> Reset Pivot</button>
          </div>
        </div>
        <div class="section-card-body">
          <div class="pivot-wrap">
            <table class="pivot-tbl" id="pivot-tbl-region">
              <tbody><tr class="state-row"><td><span class="spinner"></span>Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- WO Table -->
      <div class="section-card">
        <div class="section-card-header">
          <div class="section-card-title">
            <i class="bi bi-table"></i>
            Work Order List
          </div>
          <div style="display:flex; align-items:center; gap:12px;">
            <span class="section-card-meta" id="wo-count-sub"></span>
            <button type="button" class="btn-export" id="btn-export-excel" onclick="exportToExcel()">
              <i class="bi bi-file-earmark-excel"></i> Download Excel
            </button>
          </div>
        </div>
        <div class="section-card-body">
          <div class="wo-table-wrap">
            <table class="wo-tbl" id="wo-tbl">
              <thead>
                <tr id="wo-tbl-head-row">
                  <th class="td-no">#</th>
                  <th class="sortable" data-key="wo_id">Work Order ID<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="project_name">Project Name<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="flagging_area_type">Flagging Area<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="general_status">General Status<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="status_approval">Status Approval<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="city">City<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="region">Region<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="vendor_type">Vendor Type<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="vendor">Vendor<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="request_by">Created By<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="input_date" data-type="date">WO Created Date<span class="sort-arrow">↕</span></th>
                  <th class="sortable" data-key="timeline_finish" data-type="date">Timeline Finish<span class="sort-arrow">↕</span></th>
                  <th>Remarks</th>
                  <th>Attachment</th>
                  <th class="sortable" data-key="decision_by">Reviewed By<span class="sort-arrow">↕</span></th>
                </tr>
              </thead>
              <tbody id="wo-tbody">
                <tr class="state-row"><td colspan="16"><span class="spinner"></span>Loading…</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div><!-- /content -->
  </div><!-- /page-wrap -->

  <!-- ── LOGOUT OVERLAY ─────────────────────────────────────── -->
  <div class="overlay" id="overlay-logout">
    <div class="overlay-card">
      <div class="overlay-icon"><i class="bi bi-box-arrow-right"></i></div>
      <div class="overlay-title">Confirm Logout</div>
      <div class="overlay-sub">Are you sure you want to log out of this session?</div>
      <div class="overlay-btns">
        <button class="btn-cancel" onclick="document.getElementById('overlay-logout').classList.remove('open')">Cancel</button>
        <button class="btn-confirm-logout" onclick="window.location.href='../logout.php'">Logout</button>
      </div>
    </div>
  </div>

  <!-- Attachment Modal -->
  <div class="att-modal-overlay" id="att-modal-overlay">
    <div class="att-modal">
      <div class="att-modal-header">
        <div>
          <div class="att-modal-title">Attachment Files</div>
          <div class="att-modal-woid" id="att-modal-woid"></div>
        </div>
        <button type="button" class="att-modal-close" onclick="closeAttachmentModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="att-modal-list" id="att-modal-list"></div>
    </div>
  </div>

  <!-- ── REMARKS MODAL ── -->
  <div class="att-modal-overlay" id="remarks-modal-overlay">
    <div class="att-modal remarks-modal">
      <div class="att-modal-header">
        <div>
          <div class="att-modal-title">Remarks</div>
          <div class="att-modal-woid" id="remarks-modal-woid"></div>
        </div>
        <button type="button" class="att-modal-close" onclick="closeRemarksModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="remarks-modal-body" id="remarks-modal-body"></div>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  <script>
    const API_URL = '../../API/wo/wo_api.php';

    // Kolom "Project Category": pakai row.category; kalau kosong / tidak
    // ditemukan, fallback ke kolom decarbonization (contra_create_wo):
    // 'Yes' → 'Decarbonization', 'No' → 'Not Decarbonization'.
    function resolveProjectCategory(row) {
      const cat = (row.category || '').trim();
      if (cat) return cat;
      const dec = (row.decarbonization || '').trim();
      if (dec === 'Yes') return 'Decarbonization';
      if (dec === 'No')  return 'Not Decarbonization';
      return '';
    }

    // ── ATTACHMENT (popup + download) ──────────────────────────
    let currentRowsData = [];
    const ATTACHMENT_FIELDS = [
      // date = tanggal yang ditampilkan di popup. File dari submit WO → Created On (input_date);
      // file hasil upload HLD → hld_completed_date; hasil upload LLD → lld_completed_date.
      { key: 'file_abd_cmld',          label: 'ABD / CMLD',           date: r => r.input_date },
      { key: 'file_atp',               label: 'ATP',                  date: r => r.wo_completed_date || r.input_date },
      { key: 'file_permit',            label: 'Permit Letter',        date: r => r.wo_completed_date || r.input_date },
      { key: 'file_boq',               label: 'BOQ',                  date: r => r.input_date },
      // file_apd: dari submit (Improvement) atau dari upload LLD (menimpa file submit).
      { key: 'file_apd',               label: 'APD',                  date: r => hasAttDate(r.lld_completed_date) ? r.lld_completed_date : r.input_date },
      { key: 'file_surat_government',  label: 'Surat Government',     date: r => r.input_date },
      { key: 'file_request_ch',        label: 'CH Request Document',  date: r => r.input_date },
      { key: 'file_list_cust_act',     label: 'List Customer Active', date: r => r.input_date },
      { key: 'file_list_hpa',          label: 'List HPA',             date: r => r.input_date },
      { key: 'file_apjatel',           label: 'Surat Penunjukkan',    date: r => r.input_date },
      { key: 'file_kmz',               label: 'KMZ',                  date: r => r.input_date },
      { key: 'file_kmz_hld',           label: 'KMZ (HLD)',            date: r => r.hld_completed_date },
      { key: 'file_trf',               label: 'TRF',                  date: r => r.hld_completed_date },
      { key: 'file_kmz_lld',           label: 'KMZ (LLD / APD)',      date: r => r.lld_completed_date },
      { key: 'file_job_details',       label: 'Detail Pekerjaan',     date: r => r.input_date },
    ];

    function hasAttDate(d) {
      const s = String(d ?? '').trim();
      return s !== '' && !s.startsWith('0000');
    }
    // 'YYYY-MM-DD' -> tanggal saja; 'YYYY-MM-DD HH:MM:SS' -> tanggal + jam.
    function fmtAttDate(d) {
      if (!hasAttDate(d)) return '';
      const s = String(d).trim();
      const m = s.match(/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/);
      return m ? fmtDate(m[1]) + ' ' + m[2] : fmtDate(s.slice(0, 10));
    }

    function getAttachmentList(row) {
      return ATTACHMENT_FIELDS
        .filter(f => row[f.key])
        .map(f => ({ label: f.label, path: row[f.key], date: fmtAttDate(f.date(row)) }));
    }

    function openAttachmentModal(idx) {
      const row = currentRowsData[idx];
      if (!row) return;
      const files = getAttachmentList(row);

      document.getElementById('att-modal-woid').textContent = row.wo_id || '';
      const list = document.getElementById('att-modal-list');

      if (files.length === 0) {
        list.innerHTML = '<div class="att-empty">No files attached.</div>';
      } else {
        list.innerHTML = files.map(f => {
          const fileName = f.path.split('/').pop();
          const href = '../../' + f.path;
          const ext = (fileName.split('.').pop() || '').toLowerCase();
          const iconCls = {
            pdf: 'bi-file-earmark-pdf', doc: 'bi-file-earmark-word', docx: 'bi-file-earmark-word',
            xls: 'bi-file-earmark-excel', xlsx: 'bi-file-earmark-excel',
            jpg: 'bi-file-earmark-image', jpeg: 'bi-file-earmark-image', png: 'bi-file-earmark-image',
          }[ext] || 'bi-file-earmark';
          return `<a class="att-item" href="${esc(href)}" download title="Download ${esc(fileName)}">
            <span class="att-item-icon"><i class="bi ${iconCls}"></i></span>
            <span class="att-item-text">
              <span class="att-item-label">${esc(f.label)}</span>
              <span class="att-item-file">${esc(fileName)}</span>
              ${f.date ? `<span class="att-item-date"><i class="bi bi-calendar3"></i> ${esc(f.date)}</span>` : ''}
            </span>
            <i class="bi bi-download att-item-dl"></i>
          </a>`;
        }).join('');
      }

      document.getElementById('att-modal-overlay').classList.add('show');
    }

    function closeAttachmentModal() {
      document.getElementById('att-modal-overlay').classList.remove('show');
    }

    document.getElementById('att-modal-overlay').addEventListener('click', function(e) {
      if (e.target === this) closeAttachmentModal();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeAttachmentModal();
    });

    function esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }
    function fmtDate(d) {
      if (!d) return '—';
      const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
      const parts = d.split('-');
      if (parts.length !== 3) return esc(d);
      return parts[2] + '-' + months[parseInt(parts[1],10)-1] + '-' + parts[0];
    }

    function badgeClass(status) {
      return { 'Waiting for Approval': 'badge-waiting', 'Approved': 'badge-approved', 'Rejected': 'badge-rejected', 'NY Create WO': 'badge-ny-create' }[status] || 'badge-pending';
    }

    // Konfigurasi dimensi kolom pivot. Row (sumbu baris) selalu sama;
    // yang dibedakan hanya kolomnya.
    //  - flagging -> kolom flagging_area_type (pivot lama)
    //  - region   -> kolom region
    const PIVOT_NO_VALUE = '—';
    const PIVOT_COLS = {
      flagging: { key: 'flagging', tblId: 'pivot-tbl',        field: 'flagging_area_type', drillKey: 'flagging', filterId: 'f-flagging', allTitle: 'all flagging areas', ordered: false },
      region:   { key: 'region',   tblId: 'pivot-tbl-region', field: 'region',              drillKey: 'region',   filterId: 'f-region',   allTitle: 'all regions',        ordered: true, normalize: v => v.toUpperCase() },
    };
    function pivotCfg(colKey) { return PIVOT_COLS[colKey] || PIVOT_COLS.flagging; }
    // Normalisasi nilai kolom pivot: buang karakter tak terlihat, rapikan
    // spasi, lalu terapkan normalisasi khusus dimensi (Region → uppercase).
    // Dengan begitu "JAWA TIMUR", "Jawa Timur", dan "JAWA  TIMUR" dianggap
    // satu nilai yang sama dan tidak memecah kolom pivot.
    function normalizePivotCol(v, cfg) {
      if (v === null || v === undefined) return PIVOT_NO_VALUE;
      let s = String(v)
        .replace(/[\u200B-\u200D\u2060\uFEFF]/g, '')
        .replace(/\s+/g, ' ')
        .trim();
      if (s === '') return PIVOT_NO_VALUE;
      if (cfg && typeof cfg.normalize === 'function') s = cfg.normalize(s);
      return s;
    }
    // Nilai kolom pivot untuk satu baris; kosong/null dinormalisasi ke "—"
    // supaya tidak ada header kolom kosong.
    function pivotColOf(r, cfg) {
      return normalizePivotCol(r[cfg.field], cfg);
    }
    // Daftar nilai unik kolom pivot, urut sesuai opsi dropdown filter bila
    // tersedia (cfg.ordered), sisanya mengikuti urutan kemunculan.
    function pivotColValues(rows, cfg) {
      const seen = [];
      rows.forEach(r => { const v = pivotColOf(r, cfg); if (!seen.includes(v)) seen.push(v); });
      if (!cfg.ordered) return seen;
      // Opsi dropdown ikut dinormalisasi agar pencocokan urutan tidak gagal
      // hanya karena perbedaan kapitalisasi/spasi.
      const order = [...new Set((msOptionOrder(cfg.filterId) || []).map(v => normalizePivotCol(v, cfg)))];
      return [...order.filter(v => seen.includes(v)), ...seen.filter(v => !order.includes(v))];
    }

    // Pivot count cell that applies drill-down filters (dimension kolom + status)
    // when clicked. `drill` holds the status key(s) to set.
    function pivotCellHtml(count, colVal, drill, numClass, colKey) {
      if (!count || count <= 0) {
        return '<td class="pivot-cell"><span class="pivot-zero">—</span></td>';
      }
      const cfg = pivotCfg(colKey);
      const d = Object.assign({}, drill);
      if (colVal && colVal !== PIVOT_NO_VALUE) d[cfg.drillKey] = colVal;
      const data = esc(JSON.stringify(d));
      const cls = numClass || 'pivot-num';
      return `<td class="pivot-cell clickable" data-drill="${data}" onclick="drillPivot(this)" title="Filter by ${esc(colVal || cfg.allTitle)}"><span class="${cls}">${count}</span></td>`;
    }

    function drillPivot(cellEl) {
      let d = {};
      try { d = JSON.parse(cellEl.getAttribute('data-drill') || '{}'); } catch (e) { d = {}; }
      if (d.flagging !== undefined) msSetValue('f-flagging', d.flagging || '');
      if (d.region !== undefined) msSetValue('f-region', d.region || '');
      if (d.approval !== undefined) msSetValue('f-status', d.approval || '');
      if (d.dismantle !== undefined) msSetValue('f-dismantle-status', d.dismantle || '');
      if (d.sub !== undefined) msSetValue('f-sub-status', d.sub || '');
      onFilterChange();
    }

    // Toggle collapse/expand baris child sub_status pada pivot. Default:
    // tertutup (collapsed). Parent ditandai data-pgroup, child memakai
    // data-psub yang sama nilainya. `tbl` dipakai supaya tidak tertukar
    // dengan pivot lain yang punya group key sama.
    function togglePivotGroup(group, tbl) {
      if (!tbl) return;
      const parent = tbl.querySelector(`tr.pivot-sub-parent[data-pgroup="${group}"]`);
      if (!parent) return;
      const collapsed = parent.classList.toggle('collapsed');
      tbl.querySelectorAll(`tr[data-psub="${group}"]`).forEach(ch => {
        ch.style.display = collapsed ? 'none' : '';
      });
      const icon = tbl.querySelector(`[data-toggle-group="${group}"] i`);
      if (icon) icon.className = collapsed ? 'bi bi-chevron-right' : 'bi bi-chevron-down';
    }
    document.addEventListener('click', function(e) {
      const el = e.target.closest('[data-toggle-group]');
      if (!el) return;
      const group = el.getAttribute('data-toggle-group');
      if (group) togglePivotGroup(group, el.closest('table'));
    });

    // Pivot yang dibangun murni client-side dari baris yang sudah terfilter.
    // Mendukung 3 mode:
    //  - Sub Status dipilih  -> 1 baris header ringkas + 1 baris per sub_status
    //    (urutan opsi dropdown) + "No sub status" (baris yang kosong).
    //  - General Status dipilih -> breakdown bertingkat: parent = general
    //    status, child = sub_status (hanya yang terisi).
    //  - Tanpa filter General/Sub -> 1 baris datar per opsi dropdown
    //    General Status (general_status master_nosa + special option).
    function renderSubStatusPivot(rows, colKey) {
      const cfg = pivotCfg(colKey);
      const tbl = document.getElementById(cfg.tblId);
      if (!tbl) return;
      if (rows.length === 0) {
        tbl.innerHTML = '<tbody><tr class="state-row"><td>No data.</td></tr></tbody>';
        return;
      }
      const dismantleKeys = msVals('f-dismantle-status');
      const submKeys = msVals('f-sub-status');
      const dismantleLabels = msSelectedLabels('f-dismantle-status');
      const subLabels = msSelectedLabels('f-sub-status');
      const dismantleOrder = msOptionOrder('f-dismantle-status');
      const subOrder = msOptionOrder('f-sub-status');

      const cols = pivotColValues(rows, cfg);
      const counts = {};
      cols.forEach(cv => { counts[cv] = rows.filter(r => pivotColOf(r, cfg) === cv).length; });

      let html = '<thead><tr><th>Status</th>';
      cols.forEach(cv => { html += `<th class="num">${esc(cv)}</th>`; });
      html += '<th class="num">Total</th></tr></thead><tbody>';

      const drillGroup = (label, rr, dk, sk) => {
        const g = {};
        cols.forEach(cv => { g[cv] = rr.filter(r => pivotColOf(r, cfg) === cv).length; });
        html += `<tr class="pivot-sub-row"><td class="pivot-row-label pivot-sub-label"><span class="pivot-sub-pill">${esc(label)}</span></td>`;
        cols.forEach(cv => {
          html += pivotCellHtml(g[cv], cv, { dismantle: dk, sub: sk }, 'pivot-sub-num', cfg.key);
        });
        html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ dismantle: dk, sub: sk }))}" onclick="drillPivot(this)" title="Filter by ${esc(label)}"><span class="pivot-sub-total">${rr.length}</span></td></tr>`;
      };

      if (submKeys.length > 0) {
        const g = {};
        cols.forEach(cv => { g[cv] = rows.filter(r => pivotColOf(r, cfg) === cv).length; });
        const headLabel = submKeys.map(k => subLabels[k] || k).join(', ');
        html += `<tr class="pivot-sub-row pivot-sub-header"><td class="pivot-row-label"><span class="pivot-sub-head-label">${esc(headLabel)}</span></td>`;
        cols.forEach(cv => { html += `<td class="num pivot-sub-num">${esc(g[cv])}</td>`; });
        html += `<td class="num pivot-sub-num">${esc(rows.length)}</td></tr>`;

        const subMatch = rr => getRowSubStatus(rr);
        const bySub = {};
        rows.forEach(r => {
          const s = subMatch(r);
          if (!s) return;
          if (!bySub[s]) bySub[s] = [];
          bySub[s].push(r);
        });
        const remaining = rows.filter(r => !subMatch(r));
        const orderedKeys = [...subOrder.filter(v => submKeys.includes(v) && bySub[v]),
                             ...Object.keys(bySub).filter(k => submKeys.includes(k) && !subOrder.includes(k))];
        orderedKeys.forEach(sv => drillGroup(subLabels[sv] || sv, bySub[sv], '', sv));
        if (remaining.length) drillGroup('No sub status', remaining, '', '');
      } else if (dismantleKeys.length > 0) {
        dismantleKeys.forEach(dk => {
          const group = rows.filter(r => getGeneralStatusFilterKey(r) === dk);
          if (group.length === 0) return;
          const groupByCol = cv => group.filter(r => pivotColOf(r, cfg) === cv).length;
          const grpKey = 'gs_' + dk;
          const dkLabel = dismantleLabels[dk] || dk;
          html += `<tr class="pivot-sub-row pivot-sub-parent collapsed" data-pgroup="${esc(grpKey)}"><td class="pivot-row-label pivot-sub-label" data-toggle-group="${esc(grpKey)}"><span class="pivot-sub-pill">${esc(dkLabel)}</span><button type="button" class="pivot-caret-btn" data-toggle-group="${esc(grpKey)}" title="Collapse / expand"><i class="bi bi-chevron-right"></i></button></td>`;
          cols.forEach(cv => {
            html += pivotCellHtml(groupByCol(cv), cv, { dismantle: dk, sub: '' }, 'pivot-sub-num', cfg.key);
          });
          html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ dismantle: dk, sub: '' }))}" onclick="drillPivot(this)" title="Filter by ${esc(dkLabel)}"><span class="pivot-sub-total">${group.length}</span></td></tr>`;

          const subGroups = {};
          group.forEach(r => {
            const sv = getRowSubStatus(r);
            if (!sv) return;
            if (!subGroups[sv]) subGroups[sv] = { total: 0, byCol: {} };
            subGroups[sv].total += 1;
            const cv = pivotColOf(r, cfg);
            subGroups[sv].byCol[cv] = (subGroups[sv].byCol[cv] || 0) + 1;
          });
          const subKeys = Object.keys(subGroups).sort((a, b) => a.localeCompare(b));
          subKeys.forEach(sv => {
            const sg = subGroups[sv];
            html += `<tr class="pivot-sub-row pivot-sub-child" data-psub="${esc(grpKey)}" style="display:none"><td class="pivot-row-label pivot-sub-label"><span class="pivot-sub-pill">${esc(sv)}</span></td>`;
            cols.forEach(cv => {
              html += pivotCellHtml(sg.byCol[cv] || 0, cv, { dismantle: dk, sub: sv }, 'pivot-sub-num', cfg.key);
            });
            html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ dismantle: dk, sub: sv }))}" onclick="drillPivot(this)" title="Filter by ${esc(sv)}"><span class="pivot-sub-total">${sg.total}</span></td></tr>`;
          });
        });
      } else {
        const statusOptVals = dismantleOrder.filter(v => v).sort((a, b) => {
          const aw = String(a).toLowerCase() === 'wo completed' ? 0 : 1;
          const bw = String(b).toLowerCase() === 'wo completed' ? 0 : 1;
          return aw - bw;
        });
        const allLabels = msAllLabels('f-dismantle-status');
        statusOptVals.forEach(optVal => {
          const optLabel = allLabels[optVal] || optVal;
          const group = rows.filter(r => getGeneralStatusFilterKey(r) === optVal);
          if (group.length === 0) return;
          const g = {};
          cols.forEach(cv => { g[cv] = group.filter(r => pivotColOf(r, cfg) === cv).length; });
          html += `<tr class="pivot-sub-row"><td class="pivot-row-label pivot-sub-label"><span class="pivot-sub-pill">${esc(optLabel)}</span></td>`;
          cols.forEach(cv => {
            html += pivotCellHtml(g[cv], cv, { dismantle: optVal, sub: '' }, 'pivot-sub-num', cfg.key);
          });
          html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ dismantle: optVal, sub: '' }))}" onclick="drillPivot(this)" title="Filter by ${esc(optLabel)}"><span class="pivot-sub-total">${group.length}</span></td></tr>`;
        });
      }

      html += `<tr class="pivot-total-row"><td class="pivot-row-label pivot-total-label">Total</td>`;
      cols.forEach(cv => {
        const d = cv === PIVOT_NO_VALUE ? {} : { [cfg.drillKey]: cv };
        html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify(d))}" onclick="drillPivot(this)" title="Filter by ${esc(cv)}">${counts[cv]}</td>`;
      });
      html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ dismantle: '' }))}" onclick="drillPivot(this)" title="Reset Dismantle Status filter">${rows.length}</td></tr></tbody>`;
      tbl.innerHTML = html;
    }

    // Pivot status (Approved / Waiting for Approval / Rejected / NY Create WO)
    // x [dimensi kolom]. Dibangun murni client-side dari currentRowsData
    // supaya tidak bergantung pada endpoint get_pivot (yang bermasalah di
    // sebagian server: query-nya berat dan bisa kena limit).
    function renderStatusPivot(cfg) {
      const tbl = document.getElementById(cfg.tblId);
      if (!tbl) return;
      const rows = currentRowsData;
      if (rows.length === 0) {
        tbl.innerHTML = '<tbody><tr class="state-row"><td>No data.</td></tr></tbody>';
        return;
      }

      const statuses = [...new Set(rows.map(r => r.status_approval))];
      const cols = pivotColValues(rows, cfg);
      const map = {};
      rows.forEach(r => {
        const cv = pivotColOf(r, cfg);
        if (!map[cv]) map[cv] = {};
        map[cv][r.status_approval] = (map[cv][r.status_approval] || 0) + 1;
      });
      const colTotals = {};
      cols.forEach(cv => {
        colTotals[cv] = statuses.reduce((s, st) => s + ((map[cv]?.[st]) || 0), 0);
      });
      const grandTotal = rows.length;

      let html = '<thead><tr><th>Status</th>';
      cols.forEach(cv => { html += `<th class="num">${esc(cv)}</th>`; });
      html += '<th class="num">Total</th></tr></thead><tbody>';

      statuses.forEach(st => {
        const stBc = badgeClass(st);
        html += `<tr><td class="pivot-row-label"><span class="badge ${stBc}">${esc(st)}</span></td>`;
        let rowTotal = 0;
        cols.forEach(cv => {
          const count = (map[cv]?.[st]) || 0;
          rowTotal += count;
          html += pivotCellHtml(count, cv, { approval: st }, 'pivot-num', cfg.key);
        });
        html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ approval: st }))}" onclick="drillPivot(this)" title="Filter by ${esc(st)}">${rowTotal}</td></tr>`;

        // Sub status — hanya untuk baris "Approved", pakai opsi yang sama
        // dengan dropdown General Status (general_status dari master_nosa +
        // opsi khusus "09. Vendor Assignment Process"). Bertingkat:
        // general_status jadi parent, sub_status (dari master_nosa) jadi
        // child. Hanya baris yang sub_status-nya terisi yang punya level
        // child; baris kosong dihitung di level parent.
        if (st === 'Approved') {
          const statusOptVals = msOptionOrder('f-dismantle-status').filter(v => v).sort((a, b) => {
            const aw = String(a).toLowerCase() === 'wo completed' ? 0 : 1;
            const bw = String(b).toLowerCase() === 'wo completed' ? 0 : 1;
            return aw - bw;
          });
          const statusOptLabels = msAllLabels('f-dismantle-status');
          statusOptVals.forEach(optVal => {
            const optLabel = statusOptLabels[optVal] || optVal;
            const group = rows.filter(r =>
              r.status_approval === 'Approved' && getGeneralStatusFilterKey(r) === optVal
            );
            if (group.length === 0) return;

            const groupByCol = cv => group.filter(r => pivotColOf(r, cfg) === cv).length;

            const subGroups = {};
            group.forEach(r => {
              const sv = getRowSubStatus(r);
              if (!sv) return;
              if (!subGroups[sv]) subGroups[sv] = { total: 0, byCol: {} };
              subGroups[sv].total += 1;
              const cv = pivotColOf(r, cfg);
              subGroups[sv].byCol[cv] = (subGroups[sv].byCol[cv] || 0) + 1;
            });
            const subKeys = Object.keys(subGroups).sort((a, b) => a.localeCompare(b));

            if (subKeys.length === 0) {
              html += `<tr class="pivot-sub-row"><td class="pivot-row-label pivot-sub-label"><span class="pivot-sub-pill">${esc(optLabel)}</span></td>`;
              cols.forEach(cv => {
                html += pivotCellHtml(groupByCol(cv), cv, { dismantle: optVal, sub: '' }, 'pivot-sub-num', cfg.key);
              });
              html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ dismantle: optVal, sub: '' }))}" onclick="drillPivot(this)" title="Filter by ${esc(optLabel)}"><span class="pivot-sub-total">${group.length}</span></td></tr>`;
              return;
            }

            const grpKey = cfg.key + '_ap_' + optVal;
            html += `<tr class="pivot-sub-row pivot-sub-parent collapsed" data-pgroup="${esc(grpKey)}"><td class="pivot-row-label pivot-sub-label" data-toggle-group="${esc(grpKey)}"><span class="pivot-sub-pill">${esc(optLabel)}</span><button type="button" class="pivot-caret-btn" data-toggle-group="${esc(grpKey)}" title="Collapse / expand"><i class="bi bi-chevron-right"></i></button></td>`;
            cols.forEach(cv => {
              html += pivotCellHtml(groupByCol(cv), cv, { dismantle: optVal, sub: '' }, 'pivot-sub-num', cfg.key);
            });
            html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ dismantle: optVal, sub: '' }))}" onclick="drillPivot(this)" title="Filter by ${esc(optLabel)}"><span class="pivot-sub-total">${group.length}</span></td></tr>`;

            subKeys.forEach(sv => {
              const sg = subGroups[sv];
              html += `<tr class="pivot-sub-row pivot-sub-child" data-psub="${esc(grpKey)}" style="display:none"><td class="pivot-row-label pivot-sub-label"><span class="pivot-sub-pill">${esc(sv)}</span></td>`;
              cols.forEach(cv => {
                html += pivotCellHtml(sg.byCol[cv] || 0, cv, { dismantle: optVal, sub: sv }, 'pivot-sub-num', cfg.key);
              });
              html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ dismantle: optVal, sub: sv }))}" onclick="drillPivot(this)" title="Filter by ${esc(sv)}"><span class="pivot-sub-total">${sg.total}</span></td></tr>`;
            });
          });
        }
      });

      html += `<tr class="pivot-total-row"><td class="pivot-row-label pivot-total-label">Total</td>`;
      cols.forEach(cv => {
        const d = cv === PIVOT_NO_VALUE ? {} : { [cfg.drillKey]: cv };
        html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify(d))}" onclick="drillPivot(this)" title="Filter by ${esc(cv)}">${colTotals[cv]}</td>`;
      });
      html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ approval: '', dismantle: '' }))}" onclick="drillPivot(this)" title="Reset status & dimension filters">${grandTotal}</td></tr>`;
      html += '</tbody>';
      tbl.innerHTML = html;
    }

    /* ── FILTER HELPERS ──────────────────────────────────────── */
    function getFilterParams() {
      const p = {};
      const v = id => { const el = document.getElementById(id); return el ? el.value : ''; };
      const wo = v('f-wo-id');
      if (wo) p.wo_id = wo;
      const nd = v('f-node-id');
      if (nd) p.node_id = nd;
      const pn = v('f-project-name').trim();
      if (pn) p.project_name = pn;
      const pt = v('f-project-type');
      if (pt) p.project_type = pt;
      ['f-flagging','f-fishbone','f-vendor','f-status','f-city','f-region'].forEach(id => {
        const val = v(id);
        const key = id.replace('f-','');
        if (val) p[key === 'flagging' ? 'flagging_area_type' : key === 'fishbone' ? 'fishbone_type' : key === 'status' ? 'status_approval' : key === 'vendor' ? 'assign_vendor' : key] = val;
      });
      // Vendor difilter client-side (lihat loadAll) agar cocok dengan nilai 'NY Assign'.
      delete p.assign_vendor;
      return p;
    }
    function onFilterChange() { updateFilterCount(); loadAll(); }

    // Project Name = free text → tunggu user berhenti mengetik 300 ms sebelum memuat ulang data
    let _projectNameTimer = null;
    function onProjectNameInput() {
      updateFilterCount();
      clearTimeout(_projectNameTimer);
      _projectNameTimer = setTimeout(loadAll, 300);
    }

    function resetFilters() {
      ['f-project-name','f-wo-id','f-node-id'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
      });
      ['ms-f-project-type','ms-f-flagging','ms-f-fishbone','ms-f-vendor','ms-f-status','ms-f-dismantle-status','ms-f-sub-status','ms-f-city','ms-f-region'].forEach(msId => {
        const wrap = document.getElementById(msId);
        if (!wrap) return;
        wrap.querySelectorAll('.ms-opt input[type="checkbox"]:checked').forEach(cb => cb.checked = false);
        msSyncFromCheckboxes(wrap);
      });
      updateFilterCount();
      loadAll();
    }

    function updateFilterCount() {
      const fields = ['f-project-name','f-project-type','f-wo-id','f-node-id','f-flagging','f-fishbone','f-vendor','f-status','f-dismantle-status','f-sub-status','f-city','f-region'];
      const active = fields.filter(id => {
        const el = document.getElementById(id);
        if (!el || el.value.trim() === '') return false;
        return true;
      }).length;
      const badge = document.getElementById('filter-active-count');
      if (badge) {
        if (active > 0) {
          badge.textContent = active + ' active';
          badge.classList.add('visible');
        } else {
          badge.textContent = '';
          badge.classList.remove('visible');
        }
      }
      updatePivotResetBtn();
    }

    function updatePivotResetBtn() {
      const pivotFields = ['f-flagging','f-region','f-status','f-dismantle-status','f-sub-status'];
      const active = pivotFields.some(id => {
        const el = document.getElementById(id);
        return el && el.value.trim() !== '';
      });
      document.querySelectorAll('.pivot-reset-btn').forEach(btn => {
        if (active) btn.classList.add('visible');
        else btn.classList.remove('visible');
      });
    }

    function resetPivotFilters() {
      ['ms-f-flagging','ms-f-region','ms-f-status','ms-f-dismantle-status','ms-f-sub-status'].forEach(msId => {
        const wrap = document.getElementById(msId);
        if (!wrap) return;
        wrap.querySelectorAll('.ms-opt input[type="checkbox"]:checked').forEach(cb => cb.checked = false);
        msSyncFromCheckboxes(wrap);
      });
      updateFilterCount();
      loadAll();
    }

    /* ── MULTI-SELECT HELPERS ── */
    function toggleMsDrop(trigger) {
      const wrap = trigger.closest('.multi-select');
      const drop = wrap.querySelector('.ms-drop');
      const isOpen = drop.classList.contains('show');
      closeAllMsDrops();
      if (!isOpen) {
        drop.classList.add('show');
        trigger.classList.add('active');
        const search = drop.querySelector('.ms-search-input');
        if (search) { search.value = ''; search.focus(); filterMsOptions(search); }
      }
    }
    function closeAllMsDrops() {
      document.querySelectorAll('.ms-drop.show').forEach(d => d.classList.remove('show'));
      document.querySelectorAll('.ms-trigger.active').forEach(t => t.classList.remove('active'));
    }
    document.addEventListener('click', function(e) {
      if (!e.target.closest('.multi-select')) closeAllMsDrops();
    });
    function filterMsOptions(input) {
      const q = input.value.toLowerCase();
      const drop = input.closest('.ms-drop');
      drop.querySelectorAll('.ms-opt').forEach(opt => {
        const label = (opt.querySelector('.ms-opt-label') || {}).textContent || '';
        opt.style.display = label.toLowerCase().includes(q) ? '' : 'none';
      });
    }
    function msSelectAll(btn) {
      const drop = btn.closest('.ms-drop');
      drop.querySelectorAll('.ms-opt input[type="checkbox"]:not(:checked)').forEach(cb => { cb.checked = true; });
      msSyncFromCheckboxes(btn.closest('.multi-select'));
      onFilterChange();
    }
    function msClearAll(btn) {
      const drop = btn.closest('.ms-drop');
      drop.querySelectorAll('.ms-opt input[type="checkbox"]:checked').forEach(cb => { cb.checked = false; });
      msSyncFromCheckboxes(btn.closest('.multi-select'));
      onFilterChange();
    }
    function msSyncFromCheckboxes(wrap) {
      const hidden = wrap.querySelector('input[type="hidden"]');
      const trigger = wrap.querySelector('.ms-trigger');
      const textEl = trigger.querySelector('.ms-text');
      const badge = trigger.querySelector('.ms-badge');
      const all = [...wrap.querySelectorAll('.ms-opt input[type="checkbox"]')];
      const checked = all.filter(cb => cb.checked);
      hidden.value = checked.map(cb => cb.value).join(',');
      if (checked.length === 0) {
        textEl.textContent = 'Select Option';
        textEl.classList.add('ms-placeholder');
        badge.classList.remove('show');
      } else if (all.length > 0 && checked.length === all.length) {
        textEl.textContent = 'Select All';
        textEl.classList.remove('ms-placeholder');
        badge.textContent = checked.length;
        badge.classList.add('show');
      } else if (checked.length <= 2) {
        textEl.textContent = checked.map(cb => cb.value).join(', ');
        textEl.classList.remove('ms-placeholder');
        badge.textContent = checked.length;
        badge.classList.add('show');
      } else {
        textEl.textContent = checked.length + ' selected';
        textEl.classList.remove('ms-placeholder');
        badge.textContent = checked.length;
        badge.classList.add('show');
      }
    }
    function msBuildOptions(wrap, values) {
      const container = wrap.querySelector('.ms-options');
      container.innerHTML = values.map(v =>
        `<label class="ms-opt"><input type="checkbox" value="${esc(v)}" onchange="msSyncFromCheckboxes(this.closest('.multi-select')); onFilterChange();"><span class="ms-opt-label">${esc(v)}</span></label>`
      ).join('');
    }
    function msVals(id) {
      const el = document.getElementById(id);
      return el ? el.value.split(',').map(s => s.trim()).filter(Boolean) : [];
    }
    function msGetWrap(id) {
      const msId = id.indexOf('ms-') === 0 ? id : 'ms-' + id;
      return document.getElementById(msId);
    }
    function msSetValue(id, val) {
      const wrap = msGetWrap(id);
      if (!wrap) return;
      const vals = val ? String(val).split(',').map(s => s.trim()).filter(Boolean) : [];
      wrap.querySelectorAll('.ms-opt input[type="checkbox"]').forEach(cb => { cb.checked = vals.includes(cb.value); });
      msSyncFromCheckboxes(wrap);
    }
    function msAddValue(id, val) {
      const wrap = msGetWrap(id);
      if (!wrap) return;
      if (!val) { msSetValue(id, ''); return; }
      const cb = wrap.querySelector(`.ms-opt input[value="${CSS.escape(val)}"]`);
      if (cb) {
        cb.checked = true;
        msSyncFromCheckboxes(wrap);
      }
    }
    // Map value -> label untuk opsi checkbox yang sedang dipilih.
    function msSelectedLabels(id) {
      const wrap = msGetWrap(id);
      const vals = msVals(id);
      const out = {};
      if (!wrap) return out;
      wrap.querySelectorAll('.ms-opt input[type="checkbox"]').forEach(cb => {
        if (vals.includes(cb.value)) {
          const lbl = cb.closest('.ms-opt').querySelector('.ms-opt-label');
          out[cb.value] = lbl ? lbl.textContent : cb.value;
        }
      });
      return out;
    }
    // Urutan nilai opsi (semua, ter-filter apa adanya) sesuai urutan checkbox.
    function msOptionOrder(id) {
      const wrap = msGetWrap(id);
      const order = [];
      if (!wrap) return order;
      wrap.querySelectorAll('.ms-opt input[type="checkbox"]').forEach(cb => order.push(cb.value));
      return order;
    }
    // Map semua value -> label sesuai urutan checkbox (untuk tampilan label
    // saat tidak ada opsi yang dipilih).
    function msAllLabels(id) {
      const wrap = msGetWrap(id);
      const out = {};
      if (!wrap) return out;
      wrap.querySelectorAll('.ms-opt').forEach(opt => {
        const cb = opt.querySelector('input[type="checkbox"]');
        if (!cb) return;
        const lbl = opt.querySelector('.ms-opt-label');
        out[cb.value] = lbl ? lbl.textContent : cb.value;
      });
      return out;
    }
    // Centang semua opsi (default "Select All"); opsi yang nilainya ada di
    // excludeVals dibiarkan kosong.
    function msCheckAll(wrap, excludeVals) {
      const ex = new Set((excludeVals || []).map(String));
      wrap.querySelectorAll('.ms-opt input[type="checkbox"]').forEach(cb => {
        cb.checked = !ex.has(String(cb.value));
      });
      msSyncFromCheckboxes(wrap);
    }
    // True kalau SEMUA opsi ter-centang (berarti filter = tidak mem-filter).
    // Dicek dari nilai yang benar-benar dikirim (hidden input), bukan hanya
    // state checkbox, supaya tetap konsisten walau opsi sempat di-render ulang.
    function msIsAllSelected(id) {
      const wrap = msGetWrap(id);
      if (!wrap) return false;
      const cbs = [...wrap.querySelectorAll('.ms-opt input[type="checkbox"]')];
      if (cbs.length === 0) return false;
      const hidden = wrap.querySelector('input[type="hidden"]');
      const sel = (hidden && hidden.value ? hidden.value : '')
        .split(',').map(s => s.trim()).filter(Boolean);
      if (sel.length === 0) return false;
      const allVals = cbs.map(cb => String(cb.value));
      return sel.length === allVals.length && allVals.every(v => sel.includes(v));
    }
    function openFilterDrop(inpId, dropId) {
      document.getElementById(dropId).classList.add('show');
    }
    function closeFilterDrop(dropId) {
      setTimeout(() => document.getElementById(dropId).classList.remove('show'), 150);
    }
    function selectFilterItem(inpId, dropId, val) {
      document.getElementById(inpId).value = val;
      closeFilterDrop(dropId);
      onFilterChange();
    }

    async function loadFilterOptions() {
      try {
        const res = await fetch(`${API_URL}?action=get_filter_options`);
        const raw = await res.text();
        if (!res.ok) throw new Error(raw.slice(0, 200));
        const d = JSON.parse(raw);
        if (!d.success) throw new Error(d.message);
        const opts = d.data;

        // WO ID combobox
        const fdWo = document.getElementById('fd-wo-id');
        fdWo.innerHTML = opts.wo_id.map(v =>
          `<div class="filter-drop-item" onmousedown="selectFilterItem('f-wo-id','fd-wo-id','${esc(v)}')">${esc(v)}</div>`
        ).join('');
        document.getElementById('f-wo-id').addEventListener('input', function() {
          const q = this.value.toLowerCase();
          document.querySelectorAll('#fd-wo-id .filter-drop-item').forEach(el => {
            el.style.display = el.textContent.toLowerCase().includes(q) ? 'block' : 'none';
          });
          document.getElementById('fd-wo-id').classList.add('show');
        });

        // Node ID combobox
        const fdNode = document.getElementById('fd-node-id');
        fdNode.innerHTML = opts.node_id.map(v =>
          `<div class="filter-drop-item" onmousedown="selectFilterItem('f-node-id','fd-node-id','${esc(v)}')">${esc(v)}</div>`
        ).join('');
        document.getElementById('f-node-id').addEventListener('input', function() {
          const q = this.value.toLowerCase();
          document.querySelectorAll('#fd-node-id .filter-drop-item').forEach(el => {
            el.style.display = el.textContent.toLowerCase().includes(q) ? 'block' : 'none';
          });
          document.getElementById('fd-node-id').classList.add('show');
        });

        // Multi-select checkboxes
        const map = {
          'ms-f-project-type': 'project_type',
          'ms-f-flagging': 'flagging_area_type',
          'ms-f-fishbone': 'fishbone_type',
          'ms-f-vendor': 'vendor',
          'ms-f-status': 'status_approval',
          'ms-f-city': 'city',
          'ms-f-region': 'region',
        };
        Object.entries(map).forEach(([msId, key]) => {
          const wrap = document.getElementById(msId);
          if (wrap) msBuildOptions(wrap, key === 'vendor' ? vendorFilterOptions(opts[key]) : (opts[key] || []));
        });

        // General Status filter — hanya nilai asli contra_create_wo.general_status.
        const wrapDismantle = document.getElementById('ms-f-dismantle-status');
        if (wrapDismantle) {
          const gsOptions = Array.from(new Set(opts.general_status || []))
            .filter(v => String(v ?? '').trim() !== '')
            .sort((a, b) => (a < b ? -1 : a > b ? 1 : 0));
          msBuildOptions(wrapDismantle, gsOptions);
        }

        // Sub Status — contra_create_wo tidak punya kolom ini.
        const wrapSubStatus = document.getElementById('ms-f-sub-status');
        if (wrapSubStatus) {
          msBuildOptions(wrapSubStatus, opts.sub_status || []);
        }
      } catch (e) {
        console.warn('Filter options:', e.message);
      }
      onFilterChange();
    }

    /* ── COLUMN SORTING ──────────────────────────────────────── */
    let sortState = { key: null, dir: 1 }; // dir: 1 = asc, -1 = desc


    /* ── VENDOR NORMALIZATION ─────────────────────────────────
       NULL / '' / 0 / '-' / 'NY' / 'NY Assign' (apa pun kapitalisasinya)
       diseragamkan menjadi 'NY Assign' untuk baris normal. Baris terminal
       (08. Drop / 08. Not Required / Rejected) sengaja memakai '-' supaya
       tidak ikut terkena filter 'NY Assign'.                            */
    const VENDOR_NY = 'NY Assign';
    const VENDOR_TERMINAL = '-';
    // '05. Drop' / '07. Drop' / '00. Not Required' adalah alias lama yang
    // sudah diremap ke 08. Drop; tetap dikenali supaya vendor '-' konsisten.
    const VENDOR_TERMINAL_STATUS_KEYS = new Set([
      '08. drop', '08. not required', '05. drop', '07. drop', '00. not required',
      'drop', 'not required',
    ]);
    function normVendor(v) {
      if (v === null || v === undefined) return VENDOR_NY;
      const s = String(v).trim();
      const u = s.toUpperCase();
      // 'No Need' dari master_relocation.vendor_pulling tetap dianggap vendor
      // (bukan NY Assign).
      if (s === '' || s === '0' || s === '-' || u === 'NULL' || u === 'NY' || u === 'NY ASSIGN') return VENDOR_NY;
      return s;
    }
    // Kunci status terminal: prefix nomor, kapitalisasi, spasi, dan karakter
    // tak terlihat tidak boleh mengubah keputusan.
    function vendorStatusKey(s) {
      return String(s ?? '')
        .replace(/[\u200B-\u200D\u2060\uFEFF]/g, '')
        .replace(/\s+/g, ' ')
        .trim()
        .toLowerCase()
        .replace(/^\d+\s*\.\s*/, '');
    }
    function isTerminalVendorRow(row) {
      if (!row) return false;
      if (vendorStatusKey(row.status_approval) === 'rejected') return true;
      if (vendorStatusKey(row.contra_drop_status) === 'drop') return true;
      return VENDOR_TERMINAL_STATUS_KEYS.has(vendorStatusKey(rawGeneralStatus(row)));
    }
    /*
     * Baris non-Dismantle yang punya data di master_relocation memakai kolom
     * relokasi sebagai sumber utama (penghubung: wo_id; flagging_area_type tetap
     * dari contra_create_wo). Dismantle / WO tanpa data relokasi tetap pakai
     * master_nosa seperti sebelumnya.
     */
    function hasRelocationData(row) {
      if ((row.flagging_area_type || '').trim().toLowerCase() === 'dismantle') return false;
      return ['rel_general_status', 'rel_vendor', 'rel_pid',
              'rel_fishbone_type', 'rel_city', 'rel_region', 'rel_actual_survey_date',
              'rel_drop_status', 'rel_remark', 'rel_status_issue',
              'rel_remark_drop', 'rel_survey_status', 'rel_work_type', 'rel_civil_status',
              'rel_act_trenching_length', 'rel_act_hdpe_lenght', 'rel_act_cable_length',
              'rel_status_doc', 'rel_abd_kmz', 'rel_abd_dwg', 'rel_atp', 'rel_otdr', 'rel_boq',
              'rel_est_trenching_length', 'rel_est_hdpe_lenght', 'rel_cable_type', 'rel_est_cable_length']
        .some(f => row[f] !== null && row[f] !== undefined && String(row[f]).trim() !== '');
    }
    function relValue(row, field, fallback) {
      return hasRelocationData(row) && row[field] !== null && row[field] !== undefined && String(row[field]).trim() !== ''
        ? row[field] : fallback;
    }
    /*
     * Sumber kedua untuk baris non-Dismantle: master_backbone (penghubung wo_id).
     * Kalau wo_id ternyata ada di master_relocation juga, relokasi tetap menang
     * (lihat urutan sumber di effectiveGeneralStatus/rowVendor).
     */
    function hasBackboneData(row) {
      if ((row.flagging_area_type || '').trim().toLowerCase() === 'dismantle') return false;
      if (hasRelocationData(row)) return false;
      return ['bb_status_bb', 'bb_vendor', 'bb_pid', 'bb_city', 'bb_region',
              'bb_plan_start_date', 'bb_actual_start_date', 'bb_actual_finish_date']
        .some(f => row[f] !== null && row[f] !== undefined && String(row[f]).trim() !== '');
    }
    function bbValue(row, field, fallback) {
      return hasBackboneData(row) && row[field] !== null && row[field] !== undefined && String(row[field]).trim() !== ''
        ? row[field] : fallback;
    }
    // Vendor mentah sebelum override terminal — dipakai oleh logika status
    // ("vendor sudah ter-assign"), bukan oleh tampilan/filter.
    function rawVendor(row) {
      // Vendor hanya dari contra_create_wo.assign_vendor.
      return normVendor(row.assign_vendor);
    }
    function rowVendor(row) {
      return isTerminalVendorRow(row) ? VENDOR_TERMINAL : rawVendor(row);
    }
    function hasRealVendor(row) { return rawVendor(row) !== VENDOR_NY; }
    // Opsi dropdown: buang nilai tidak valid dan '-'. Baris terminal sengaja
    // tidak mendapat opsi filter, jadi tidak ikut 'NY Assign' maupun vendor lain.
    function vendorFilterOptions(list) {
      const set = new Set();
      (list || []).forEach(v => {
        const n = normVendor(v);
        if (n !== VENDOR_NY && n !== VENDOR_TERMINAL) set.add(n);
      });
      return [VENDOR_NY, ...Array.from(set).sort((a, b) => a.localeCompare(b))];
    }

    function getSortValue(row, key) {
      switch (key) {
        case 'vendor': return rowVendor(row);
        case 'last_changed':
          return row.status_approval === 'Approved' ? (row.approved_date || '')
               : row.status_approval === 'Rejected' ? (row.rejected_date || '')
               : '';
        default: return row[key] ?? '';
      }
    }

    function applySortToCurrentRows() {
      if (!sortState.key) return;
      const key = sortState.key, dir = sortState.dir;
      currentRowsData.sort((a, b) => {
        const va = getSortValue(a, key);
        const vb = getSortValue(b, key);
        const na = parseFloat(va), nb = parseFloat(vb);
        const bothNumeric = va !== '' && vb !== '' && !isNaN(na) && !isNaN(nb);
        const cmp = bothNumeric
          ? (na - nb)
          : String(va).localeCompare(String(vb), undefined, { sensitivity: 'base', numeric: true });
        return dir === 1 ? cmp : -cmp;
      });
    }

    function updateSortHeaderUI() {
      document.querySelectorAll('#wo-tbl-head-row th.sortable').forEach(th => {
        const arrow = th.querySelector('.sort-arrow');
        if (th.getAttribute('data-key') === sortState.key) {
          th.classList.add('sort-active');
          if (arrow) arrow.textContent = sortState.dir === 1 ? '▲' : '▼';
        } else {
          th.classList.remove('sort-active');
          if (arrow) arrow.textContent = '↕';
        }
      });
    }

    function onSortHeaderClick(th) {
      const key = th.getAttribute('data-key');
      if (!key) return;
      if (sortState.key === key) {
        sortState.dir = -sortState.dir;
      } else {
        sortState.key = key;
        sortState.dir = 1;
      }
      updateSortHeaderUI();
      applySortToCurrentRows();
      renderWoRows();
    }

    document.querySelectorAll('#wo-tbl-head-row th.sortable').forEach(th => {
      th.addEventListener('click', () => onSortHeaderClick(th));
    });

    // ── REMARKS (popup detail) ──────────────────────────
    function remarksCell(row, idx) {
      const text = (row.remarks || '').trim();
      if (!text) return '<span class="td-muted" style="font-size:11px;">—</span>';
      return `<button type="button" class="remarks-btn" onclick="openRemarksModal(${idx})"><i class="bi bi-file-text"></i> Detail</button>`;
    }

    function openRemarksModal(idx) {
      const row = currentRowsData[idx];
      if (!row) return;
      document.getElementById('remarks-modal-woid').textContent = row.wo_id || '';
      document.getElementById('remarks-modal-body').textContent = row.remarks || '—';
      document.getElementById('remarks-modal-overlay').classList.add('show');
    }

    function closeRemarksModal() {
      document.getElementById('remarks-modal-overlay').classList.remove('show');
    }

    document.getElementById('remarks-modal-overlay').addEventListener('click', function(e) {
      if (e.target === this) closeRemarksModal();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeRemarksModal();
    });

    function renderWoRows() {
      const tbody = document.getElementById('wo-tbody');
      if (currentRowsData.length === 0) {
        tbody.innerHTML = '<tr class="state-row"><td colspan="16">No Work Order data yet.</td></tr>';
        return;
      }
      let html = '';
      currentRowsData.forEach((row, idx) => {
        const bc = badgeClass(row.status_approval);
        const isRej = row.status_approval === 'Rejected';
        const icon = approvalInfoIcon(row);
        const gsText = row.general_status || '';
        const attCount = getAttachmentList(row).length;
        const attCell = attCount > 0
          ? `<button type="button" class="att-btn" onclick="event.stopPropagation(); openAttachmentModal(${idx})"><i class="bi bi-paperclip"></i> ${attCount}</button>`
          : '<span class="td-muted">—</span>';
        html += `<tr class="wo-row" data-idx="${idx}">
          <td class="td-no">${idx + 1}</td>
          <td class="td-woid">${esc(row.wo_id)}</td>
          <td>${esc(row.project_name)}</td>
          <td>${esc(row.flagging_area_type)}</td>
          <td class="td-muted">${gsText ? `<span class="reject-wrap">${esc(gsText)}${gsInfoIcon(gsText, row)}</span>` : '—'}</td>
          <td><span class="reject-wrap"><span class="badge ${bc}">${esc(row.status_approval || 'Waiting for Approval')}</span>${icon}</span></td>
          <td>${esc(row.city)}</td>
          <td class="td-muted">${esc(row.region || '—')}</td>
          <td>${(!row.vendor_type) ? '—' : esc(row.vendor_type)}</td>
          <td>${esc(rowVendor(row))}</td>
          <td>${esc(row.request_by)}</td>
          <td class="td-date">${fmtDate(row.input_date)}</td>
          <td class="td-date">${fmtDate(row.timeline_finish)}</td>
          <td class="td-remarks">${remarksCell(row, idx)}</td>
          <td>${attCell}</td>
          <td class="td-muted">${esc(row.decision_by || '—')}</td>
        </tr>`;
      });
      tbody.innerHTML = html;
    }

    async function loadAll() {
      const params = new URLSearchParams(getFilterParams());

      // Load list
      const tbody = document.getElementById('wo-tbody');
      try {
        const res  = await fetch(`${API_URL}?action=get_list&${params}`);
        const raw  = await res.text();
        if (!res.ok) throw new Error(raw.slice(0, 200));
        const data = JSON.parse(raw);
        if (!data.success) throw new Error(data.message);

        currentRowsData = data.data;

        // Client-side Vendor filter — cocokkan nilai vendor yang ditampilkan.
        // Baris terminal (Rejected / Drop) memakai '-', jadi tidak ikut
        // 'NY Assign' dan tidak muncul saat filter vendor aktif.
        const vendorSel = msVals('f-vendor');
        if (vendorSel.length) {
          currentRowsData = currentRowsData.filter(r => vendorSel.includes(rowVendor(r)));
        }

        // Sort by input_date descending (newest first)
        currentRowsData.sort((a, b) => (b.input_date || '').localeCompare(a.input_date || ''));

        // Status detail cache is needed to compute the General Status
        // filter key (getGeneralStatusFilterKey) used by the dropdown.
        await loadStatusDetails();

        // Client-side General Status filter. Nilai dropdown adalah teks
        // general_status mentah dari master_nosa; baris Approved tanpa vendor
        // dikelompokkan ke parent "05.b. NY SKOM".
        const dismantleKeys = msVals('f-dismantle-status');
        if (dismantleKeys.length) {
          currentRowsData = currentRowsData.filter(r => dismantleKeys.includes(getGeneralStatusFilterKey(r)));
        }

        // Client-side Sub Status filter — cocokkan sub_status baris
        // (master_nosa), dengan baris Approved tanpa vendor dihitung sebagai
        // "05.b.3. Vendor Assignment Process" (lihat getRowSubStatus).
        const subStatusKeys = msVals('f-sub-status');
        if (subStatusKeys.length) {
          currentRowsData = currentRowsData.filter(r => subStatusKeys.includes(getRowSubStatus(r)));
        }

        document.getElementById('wo-count').textContent = currentRowsData.length + ' records';
        const sub = document.getElementById('wo-count-sub');
        if (sub) sub.textContent = currentRowsData.length + ' matching records';

        applySortToCurrentRows();
        renderWoRows();
      } catch (e) {
        tbody.innerHTML = `<tr class="state-row"><td colspan="16">Error: ${esc(e.message)}</td></tr>`;
      }

      // Load pivot — dibangun client-side dari currentRowsData, tanpa
      // bergantung pada endpoint get_pivot.
      const PIVOT_LIST = Object.values(PIVOT_COLS);
      if (msVals('f-dismantle-status').length || msVals('f-sub-status').length) {
        PIVOT_LIST.forEach(cfg => renderSubStatusPivot(currentRowsData, cfg.key));
      } else {
        PIVOT_LIST.forEach(cfg => renderStatusPivot(cfg));
      }
    }

    /* ── EXPORT TO EXCEL ─────────────────────────────────────── */
    function exportToExcel() {
      if (!currentRowsData || currentRowsData.length === 0) {
        alert('No data to export.');
        return;
      }
      const btn = document.getElementById('btn-export-excel');
      btn.disabled = true;

      try {
        const xlsDate = v => {
          const t = (v === null || v === undefined) ? '' : String(v).trim();
          return (t === '' || t.startsWith('0000')) ? '' : t;
        };
        const rows = currentRowsData.map(row => ({
          'Work Order ID': row.wo_id || '',
          'Project Name': row.project_name || '',
          'Flagging Area': row.flagging_area_type || '',
          'General Status': rawGeneralStatus(row),
          'Status Approval': row.status_approval || 'Waiting for Approval',
          'City': row.city || '',
          'Region': row.region || '',
          'Vendor Type': (!row.vendor_type) ? '' : row.vendor_type,
          'Vendor': rowVendor(row),
          'Created By': row.request_by || '',
          'WO Created Date': row.input_date || '',
          'Timeline Finish': row.timeline_finish || '',
          'HLD Completed Date': xlsDate(row.hld_completed_date),
          'LLD Completed Date': xlsDate(row.lld_completed_date),
          'Vendor Assign Date': xlsDate(row.assign_vendor_date),
          'WO Completed Date': xlsDate(row.wo_completed_date),
          'Approved Date': xlsDate(row.approved_date),
          'Rejected Date': xlsDate(row.rejected_date),
          'Reviewed By': row.decision_by || '',
        }));

        const ws = XLSX.utils.json_to_sheet(rows);
        ws['!cols'] = [
          { wch: 16 }, { wch: 28 }, { wch: 16 }, { wch: 22 }, { wch: 20 },
          { wch: 16 }, { wch: 14 }, { wch: 14 }, { wch: 16 }, { wch: 16 },
          { wch: 16 }, { wch: 14 }, { wch: 20 }, { wch: 20 }, { wch: 20 }, { wch: 20 },
          { wch: 16 }, { wch: 16 },   // Approved Date, Rejected Date
          { wch: 18 },
        ];

        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'WO Status');

        const today = new Date().toISOString().slice(0, 10);
        XLSX.writeFile(wb, `WO_Status_${today}.xlsx`);
      } catch (e) {
        console.error(e);
        alert('Failed to export: ' + e.message);
      } finally {
        btn.disabled = false;
      }
    }

    loadFilterOptions(); // builds options, applies defaults, then triggers loadAll

    /* ── STATUS TRACKER ───────────────────────────────────────── */
    let woStatusCache = {};



    async function loadStatusDetails() {
      try {
        const res = await fetch(`${API_URL}?action=get_wo_status_detail`);
        const raw = await res.text();
        if (!res.ok) throw new Error(raw.slice(0, 200));
        const d = JSON.parse(raw);
        if (!d.success) throw new Error(d.message);
        woStatusCache = d.data || {};
      } catch (e) {
        console.warn('Status detail load error:', e.message);
      }
    }

    // STATUS_DEFS hanya berisi status fallback dari contra_create_wo.
    // General Status memakai nilai asli kolom general_status; nilai baru
    // ditambahkan otomatis oleh generalStatusKey() saat pertama kali ditemukan.
    const STATUS_DEFS = [
      { key: 'pending_approval', label: 'Pending Approval', step: 1 },
      { key: 'rejected',         label: 'Rejected',         step: 2 },
      { key: 'approved',         label: 'Approved',         step: 2 },
      { key: 'drop',             label: '08. Drop',         step: 3 },
      { key: 'on_process_hld',   label: 'On Process HLD',   step: 4 },
      { key: 'on_process_lld',   label: 'On Process LLD',   step: 5 },
    ];

    // Beberapa teks general_status yang sudah dikenal dipetakan ke key tetap
    // agar badge & detail status punya perilaku khusus. Selain itu, teks asli
    // tetap dipakai sebagai label.
    const GENERAL_STATUS_KEYS = {
      'on process hld': 'on_process_hld',
      'on process lld': 'on_process_lld',
      'approved':       'approved',
      'rejected':       'rejected',
      'drop':           'drop',
      '08. drop':       'drop',
    };

    function generalStatusKey(raw) {
      const text = String(raw ?? '').replace(/[\u200B-\u200D\u2060\uFEFF]/g, '').replace(/\s+/g, ' ').trim();
      if (!text) return '';
      const normalized = text.toLowerCase();
      let key = GENERAL_STATUS_KEYS[normalized];
      if (!key) {
        key = 'gs_' + normalized.replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
      }
      if (key && !STATUS_DEFS.some(d => d.key === key)) {
        STATUS_DEFS.push({ key, label: text, step: 99 });
      }
      return key;
    }

    // General Status authoritative: selalu baca kolom asli contra_create_wo.
    function rawGeneralStatus(row) {
      if (!row) return '';
      const wo = woStatusCache[row.wo_id] || {};
      return String(row.general_status ?? wo.general_status ?? '').trim();
    }

    // Drop dari contra_create_wo.drop_status — hanya dipakai bila
    // general_status kosong (general_status tetap prioritas utama).
    const DROP_GENERAL_LABEL = '08. Drop';
    const DROP_STATUS_KEY    = 'drop';
    function isDropRow(row) {
      return ((row.contra_drop_status || '') + '').trim().toLowerCase() === 'drop';
    }

    function isDismantleRow(row) {
      return (row.flagging_area_type || '').trim().toLowerCase() === 'dismantle';
    }

    function getWOStatus(row) {
      // 1. general_status asli dari contra_create_wo selalu menang.
      const raw = rawGeneralStatus(row);
      if (raw) return generalStatusKey(raw);

      // 2. Fallback status approval bila general_status masih kosong.
      const approval = (row.status_approval || '').trim();
      if (approval === 'Waiting for Approval' || !approval) return 'pending_approval';
      if (approval === 'Rejected') return 'rejected';
      if (isDropRow(row)) return DROP_STATUS_KEY;
      if (approval === 'Approved') return 'approved';
      return null;
    }

    // Kunci filter General Status = teks asli general_status. Baris yang
    // kolomnya kosong memakai label status fallback agar tetap bisa difilter.
    function getGeneralStatusFilterKey(row) {
      const raw = rawGeneralStatus(row);
      if (raw) return raw;
      const def = STATUS_DEFS.find(d => d.key === getWOStatus(row));
      return def ? def.label : '';
    }

    // contra_create_wo tidak punya sub_status; filter/pivot Sub Status kosong.
    function getRowSubStatus() {
      return '';
    }

    // ── Field tambahan dari master_relocation untuk detail dropdown ──
    // Hanya ditampilkan pada baris non-Dismantle yang memang punya data
    // relokasi (dijaga oleh hasRelocationData() di addRelDetail()).
    const RELOCATION_DETAIL_LABELS = {
      survey_status:       'Survey Status',
      civil_status:        'Civil Status',
      work_type:           'Work Type',
      est_trenching_length:'Est. Trenching Length',
      est_hdpe_lenght:     'Est. HDPE Length',
      cable_type:          'Cable Type',
      est_cable_length:    'Est. Cable Length',
      act_trenching_length:'Act. Trenching Length',
      act_hdpe_lenght:     'Act. HDPE Length',
      act_cable_length:    'Act. Cable Length',
      status_doc:          'Status Doc',
      abd_kmz:             'ABD KMZ',
      abd_dwg:             'ABD DWG',
      atp:                 'ATP',
      otdr:                'OTDR',
      boq:                 'BOQ',
      remark_drop:         'Remark Drop',
    };
    // Field estimate yang muncul mengikuti nilai work_type (master_relocation).
    const SURVEY_WORK_TYPE_FIELDS = {
      'trenching + pulling ug':    ['est_trenching_length', 'est_hdpe_lenght', 'cable_type', 'est_cable_length'],
      'trenching + pulling aerial':['est_trenching_length', 'est_hdpe_lenght', 'cable_type', 'est_cable_length'],
      'boring + crosing':          ['est_trenching_length', 'est_hdpe_lenght', 'cable_type', 'est_cable_length'],
      'trenching':                 ['est_trenching_length', 'est_hdpe_lenght'],
      'pulling aerial':            ['est_trenching_length', 'est_hdpe_lenght'],
      'pulling ug':                ['est_trenching_length', 'est_hdpe_lenght'],
    };
    function addRelDetail(add, row, field) {
      if (!hasRelocationData(row)) return;
      add(RELOCATION_DETAIL_LABELS[field] || field, relValue(row, 'rel_' + field, ''), false);
    }
    function addRelDetails(add, row, fields) {
      fields.forEach(f => addRelDetail(add, row, f));
    }
    function addRelSurveyDetails(add, row) {
      if (!hasRelocationData(row)) return;
      addRelDetail(add, row, 'survey_status');
      const wt = String(relValue(row, 'rel_work_type', '') || '')
        .trim().toLowerCase().replace(/\s+/g, ' ');
      (SURVEY_WORK_TYPE_FIELDS[wt] || []).forEach(f => addRelDetail(add, row, f));
    }

    // ── Field tanggal dari master_backbone (sumber kedua) ──
    // Hanya muncul pada baris backbone; isinya mengikuti status_bb yang
    // sudah dipetakan ke general_status.
    const BACKBONE_DETAIL_LABELS = {
      plan_start_date:    'Plan Construct',
      actual_start_date:  'Actual Construct',
      actual_finish_date: 'Actual Finish',
    };
    function addBbDetail(add, row, field) {
      if (!hasBackboneData(row)) return;
      add(BACKBONE_DETAIL_LABELS[field] || field, bbValue(row, 'bb_' + field, ''));
    }
    function addBbDetails(add, row, fields) {
      fields.forEach(f => addBbDetail(add, row, f));
    }

    function buildStatusDetailLines(currentKey, row, wo, dismantle) {
      const lines = [];
      const add = (label, val, isDate = true) => {
        let out = val;
        let isNumeric = false;
        // Decimal dari MySQL datang sebagai "8.00" / "0.00".
        // Buang trailing .00, tapi tetap anggap 0 sebagai nilai (bukan "Not Yet").
        if (!isDate && out !== null && out !== undefined) {
          const s = String(out).trim();
          if (/^-?\d+\.\d+$/.test(s)) {
            out = String(Number(s));
            isNumeric = true;
          }
        }
        const text = out === null || out === undefined ? '' : String(out).trim();
        const hasValue = text !== '' && (isNumeric || text !== '0');
        lines.push({ label, val: hasValue ? out : 'Not Yet', isDate: hasValue ? isDate : false });
      };
      // Semua nilai vendor/PID berasal dari contra_create_wo.
      const pid = wo.wo_pid || row.pid;
      const vendor = isTerminalVendorRow(row)
        ? VENDOR_TERMINAL
        : (wo.wo_vendor || row.assign_vendor);

      switch (currentKey) {
        case 'on_process_hld':
        case 'on_process_lld':
          add('Vendor', vendor, false);
          add('PID', pid, false);
          add('HLD Completed', row.hld_completed_date || wo.hld_completed_date);
          if (currentKey === 'on_process_lld') {
            add('LLD Completed', row.lld_completed_date || wo.lld_completed_date);
          }
          break;
        case 'approved':
          // Approved tapi general_status kosong/tidak dikenal: tampilkan
          // vendor & PID seadanya dari contra_create_wo.
          add('Vendor', vendor, false);
          add('PID', pid, false);
          break;
        case 'dismantle_done_completed':
        case 'dismantle_done_ny_completed':
          // Field selalu: Vendor & PID. Field nosa hanya untuk Dismantle.
          add('Vendor', vendor, false);
          add('PID', pid, false);
          if (dismantle) {
            add('Payment Date', wo.mn_payment_date);
            add('Actual Survey', relValue(row, 'rel_actual_survey_date', wo.actual_finish_survey));
            add('Actual Start', wo.actual_start);
            add('Actual Finish', wo.actual_finish);
            add('List Register Asset', wo.list_register_asset, false);
            add('Memo HPA', wo.memo_hpa, false);
          }
          // 01.a memakai field dokumen yang sama dengan 02. Documents Preparation.
          if (currentKey === 'dismantle_done_completed') {
            addRelDetails(add, row, ['survey_status', 'civil_status', 'status_doc', 'abd_kmz', 'abd_dwg', 'atp', 'otdr', 'boq', 'act_cable_length']);
          }
          break;
        case 'documents_preparation':
          // Field selalu: Vendor & PID. Field nosa hanya untuk Dismantle.
          add('Vendor', vendor, false);
          add('PID', pid, false);
          if (dismantle) {
            add('Payment Date', wo.mn_payment_date);
            add('Actual Survey', relValue(row, 'rel_actual_survey_date', wo.actual_finish_survey));
            add('Actual Start', wo.actual_start);
            add('Actual Finish', wo.actual_finish);
            add('List Register Asset', wo.list_register_asset, false);
          }
          addRelDetails(add, row, ['survey_status', 'civil_status', 'status_doc', 'abd_kmz', 'abd_dwg', 'atp', 'otdr', 'boq', 'act_cable_length']);
          break;
        case 'civil_works_done':
          // Field selalu: Vendor & PID. Field nosa hanya untuk Dismantle.
          add('Vendor', vendor, false);
          add('PID', pid, false);
          if (dismantle) {
            add('Payment Date', wo.mn_payment_date);
            add('Actual Survey', relValue(row, 'rel_actual_survey_date', wo.actual_finish_survey));
            add('Actual Start', wo.actual_start);
            add('Actual Finish', wo.actual_finish);
          }
          addRelDetails(add, row, ['survey_status', 'civil_status', 'act_trenching_length', 'act_hdpe_lenght', 'act_cable_length']);
          // 01. Done (status_bb) -> 03: tampilkan ketiga tanggal backbone.
          addBbDetails(add, row, ['plan_start_date', 'actual_start_date', 'actual_finish_date']);
          break;
        case 'on_progress_abd_submitted':
          // Field selalu: Vendor & PID. Field nosa hanya untuk Dismantle.
          add('Vendor', vendor, false);
          add('PID', pid, false);
          if (dismantle) {
            add('Payment Date', wo.mn_payment_date);
            add('Actual Survey', relValue(row, 'rel_actual_survey_date', wo.actual_finish_survey));
            add('Actual Start', wo.actual_start);
          }
          break;
        case 'on_progress_abd_ny_submit':
          // Field selalu: Vendor & PID. Field nosa hanya untuk Dismantle.
          add('Vendor', vendor, false);
          add('PID', pid, false);
          if (dismantle) {
            add('Payment Date', wo.mn_payment_date);
            add('Actual Finish Survey', wo.actual_finish_survey);
            add('Actual Start', wo.actual_start);
          }
          addRelDetails(add, row, ['survey_status', 'civil_status', 'act_trenching_length', 'act_hdpe_lenght', 'act_cable_length']);
          // 02. On Progress (status_bb) -> 04.b: plan & actual construct.
          addBbDetails(add, row, ['plan_start_date', 'actual_start_date']);
          break;
        case 'skom_done':
          // Field selalu: Vendor & PID. Field nosa hanya untuk Dismantle.
          add('Vendor', vendor, false);
          add('PID', pid, false);
          if (dismantle) {
            add('Payment Date', wo.mn_payment_date);
            add('Actual Survey', relValue(row, 'rel_actual_survey_date', wo.actual_finish_survey));
          }
          addRelSurveyDetails(add, row);
          // 03. NY (status_bb) -> 05.a: hanya plan construct.
          addBbDetails(add, row, ['plan_start_date']);
          break;
        case 'ny_skom':
          // Field selalu: Vendor & PID. Field nosa hanya untuk Dismantle.
          add('Vendor', vendor, false);
          add('PID', pid, false);
          if (dismantle) {
            add('Payment Date', wo.mn_payment_date);
            add('Actual Survey', relValue(row, 'rel_actual_survey_date', wo.actual_finish_survey));
          }
          addRelSurveyDetails(add, row);
          break;
        case 'repermit_commcase':
        case 'repermit_high_compensation':
        case 'repermit_permit_pu':
        case 'repermit_permit_process':
          add('Vendor', vendor, false);
          add('PID', pid, false);
          add('Issue', relValue(row, 'rel_status_issue', wo.status_re_permit), false);
          break;
        case 'design_process':
          // Belum dispesifikasikan field detailnya — selalu Vendor & PID.
          add('Vendor', vendor, false);
          add('PID', pid, false);
          break;
        case 'drop':
          add('Vendor', vendor, false);
          add('PID', pid, false);
          add('Drop Status', relValue(row, 'rel_drop_status', wo.status_drop), false);
          add('Drop Remarks', relValue(row, 'rel_remark', wo.drop_remarks), false);
          addRelDetail(add, row, 'remark_drop');
          break;
      }

      // Cable Type & Plan Cable Length dari contra_create_wo (input form WO).
      // Tampil di semua Project Type, kecuali Flagging Area Dismantle.
      if (!dismantle) {
        add('Cable Type', row.cable_type, false);
        add('Plan Cable Length', row.cable_lenght, false);
      }

      return lines;
    }



    /* ── Ikon "i" tanggal pada kolom Status Approval & General Status ──
       Approved -> approved_date, Rejected -> rejected_date (+ alasan reject).
       General Status -> tanggal saat WO masuk ke status tersebut. */
    function infoDate(d) {
      const s = String(d ?? '').trim();
      if (!s || s.startsWith('0000-00-00')) return '—';
      const m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}))?/);
      if (!m) return esc(s);
      const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
      return m[3] + '-' + months[parseInt(m[2], 10) - 1] + '-' + m[1]
        + (m[4] && m[4] !== '00:00' ? ' ' + m[4] : '');
    }
    function infoIcon(kind, bodyHtml) {
      return `<span class="reject-info-btn info-${kind}">i<span class="rtooltip">${bodyHtml}</span></span>`;
    }
    function approvalInfoIcon(row) {
      const st = row.status_approval;
      const by = row.decision_by ? `<div class="info-by">by ${esc(row.decision_by)}</div>` : '';
      if (st === 'Approved') {
        return infoIcon('approved',
          `<strong>Approved Date</strong><div class="info-date">${infoDate(row.approved_date)}</div>${by}`);
      }
      if (st === 'Rejected') {
        const remark = row.reject_remark ? esc(row.reject_remark) : 'No reason provided.';
        return infoIcon('rejected',
          `<strong>Rejected Date</strong><div class="info-date">${infoDate(row.rejected_date)}</div>${by}`
          + `<strong class="info-sep">Reject Reason</strong>${remark}`);
      }
      return '';
    }
    // general_status (lowercase) -> [label, kolom tanggal]
    const GS_INFO_DATE = {
      'on process hld':         ['Approved Date',      'approved_date'],
      'on process lld':         ['HLD Completed Date', 'hld_completed_date'],
      'waiting vendor assign':  ['LLD Completed Date', 'lld_completed_date'],
      'assignment vendor done': ['Vendor Assign Date', 'assign_vendor_date'],
    };
    function gsInfoIcon(gs, row) {
      const k = String(gs || '').trim().toLowerCase();
      if (!k) return '';
      let hit = GS_INFO_DATE[k];
      if (!hit && /complete|finish|done/.test(k)) hit = ['WO Completed Date', 'wo_completed_date'];
      if (!hit) return '';
      return infoIcon('gs', `<strong>${hit[0]}</strong><div class="info-date">${infoDate(row[hit[1]])}</div>`);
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
          parts.push('<span class="n-woid">(' + esc(item.wo_id) + ')</span>');
          if (item.node_id) parts.push('<span>' + esc(item.node_id) + '</span>');
          parts.push('<span><span class="n-status ' + statusCls + '">' + status + '</span> <span class="n-date">' + date + '</span></span>');

          let bottomParts = [];
          if (item.reject_remark && !isApproved) {
            bottomParts.push('<div class="n-remark">' + esc(item.reject_remark) + '</div>');
          }
          if (item.decision_by) {
            bottomParts.push('<div class="n-decision"><i class="bi bi-person-check"></i> ' + esc(item.decision_by) + '</div>');
          }

          html += '<div class="notif-popup-item">' + parts.join(', ');
          if (bottomParts.length) html += bottomParts.join('');
          html += '</div>';
        });
        popup.innerHTML = html;
      } catch (e) {
        popup.innerHTML = '<div class="notif-popup-empty">Error: ' + esc(e.message) + '</div>';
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
  
    /* ── Collapse / uncollapse section card (Pivot & WO table) ──
       Default: terbuka (uncollapsed). Klik header / tombol panah untuk toggle. */
    (function initCollapsibleSections() {
      document.querySelectorAll('.section-card').forEach(function (card) {
        const header = card.querySelector(':scope > .section-card-header');
        const body   = card.querySelector(':scope > .section-card-body');
        const title  = header && header.querySelector('.section-card-title');
        if (!header || !body || !title) return;

        header.classList.add('collapsible');
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'section-toggle-btn';
        btn.setAttribute('aria-expanded', 'true');
        btn.title = 'Collapse / Expand';
        btn.innerHTML = '<i class="bi bi-chevron-down"></i>';
        title.insertBefore(btn, title.firstChild);

        function toggle() {
          const collapsed = card.classList.toggle('collapsed');
          btn.setAttribute('aria-expanded', String(!collapsed));
        }
        header.addEventListener('click', function (e) {
          // Jangan toggle bila yang diklik tombol/link lain (Reset Pivot, Download Excel, dll.)
          if (e.target.closest('button:not(.section-toggle-btn), a, input, select')) return;
          toggle();
        });
      });
    })();
  </script>

  <?php include __DIR__ . '/../../API/wo/project_type_modal.php'; ?>

</body>
</html>