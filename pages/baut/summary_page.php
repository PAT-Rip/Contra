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
$vendor   = $_SESSION['vendor'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>BAUT — Summary</title>
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">
  <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../../assets/css/main.css" rel="stylesheet">

  <style>
    /* ── HEADER NAV ─────────────────────────────────────────────────────── */
    .baut-header-nav {
      display: flex; gap: 2px;
      background: rgba(0,0,0,.06); border-radius: 9px; padding: 3px;
    }
    .baut-header-nav-btn {
      padding: 6px 16px; border-radius: 7px;
      font-size: 13px; font-weight: 600; color: var(--muted);
      text-decoration: none; display: flex; align-items: center; gap: 6px;
      transition: all .2s; white-space: nowrap;
    }
    .baut-header-nav-btn:hover { background: rgba(255,255,255,.6); color: var(--text); }
    .baut-header-nav-btn.active { background: #fff; color: var(--primary); box-shadow: 0 1px 4px rgba(0,0,0,.1); }

    /* ── PAGE HERO ──────────────────────────────────────────────────────── */
    .page-hero {
      background: linear-gradient(135deg, #1e3a5f 0%, #2f5f8f 60%, #1abc9c 100%);
      border-radius: 20px; padding: 32px 36px; margin-bottom: 28px;
      display: flex; align-items: center; justify-content: space-between; gap: 20px;
      flex-wrap: wrap; position: relative; overflow: hidden;
    }
    .page-hero::before {
      content: ''; position: absolute; top: -40px; right: -40px;
      width: 240px; height: 240px; border-radius: 50%;
      background: rgba(255,255,255,.05); pointer-events: none;
    }
    .page-hero::after {
      content: ''; position: absolute; bottom: -60px; right: 80px;
      width: 160px; height: 160px; border-radius: 50%;
      background: rgba(26,188,156,.12); pointer-events: none;
    }
    .hero-text { position: relative; z-index: 1; }
    .hero-label {
      font-size: 11px; font-weight: 700; letter-spacing: 1.2px;
      text-transform: uppercase; color: rgba(255,255,255,.6); margin-bottom: 6px;
    }
    .hero-title {
      font-size: 26px; font-weight: 800; color: #fff; margin: 0 0 6px; line-height: 1.2;
    }
    .hero-sub { font-size: 13.5px; color: rgba(255,255,255,.75); margin: 0; }
    .hero-sub strong { color: #fff; }
    .hero-badge {
      background: rgba(255,255,255,.15); backdrop-filter: blur(6px);
      border: 1px solid rgba(255,255,255,.2); border-radius: 12px;
      padding: 10px 18px; text-align: center; position: relative; z-index: 1; flex-shrink: 0;
    }
    .hero-badge-num { font-size: 28px; font-weight: 800; color: #fff; line-height: 1; }
    .hero-badge-lbl { font-size: 11px; font-weight: 600; color: rgba(255,255,255,.7); margin-top: 3px; }

    /* ── STAT CARDS ─────────────────────────────────────────────────────── */
    .stat-cards {
      display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px;
      margin-bottom: 28px;
    }
    @media (max-width:1200px) { .stat-cards { grid-template-columns: repeat(3,1fr); } }
    @media (max-width:992px)  { .stat-cards { grid-template-columns: repeat(2,1fr); } }
    @media (max-width:480px)  { .stat-cards { grid-template-columns: 1fr; } }

    .stat-card {
      background: #fff; border: 1.5px solid #e8edf2; border-radius: 16px;
      padding: 20px 22px; cursor: pointer;
      transition: border-color .2s, box-shadow .2s, transform .15s;
      position: relative; overflow: hidden;
      display: flex; align-items: center; gap: 16px;
    }
    .stat-card::before {
      content:''; position: absolute; inset: 0;
      background: var(--cb, #fff); opacity: 0; transition: opacity .2s;
    }
    .stat-card:hover::before, .stat-card.active::before { opacity: 1; }
    .stat-card:hover, .stat-card.active {
      border-color: var(--cc,#e8edf2);
      box-shadow: 0 8px 24px rgba(0,0,0,.09); transform: translateY(-2px);
    }
    .stat-card-left {
      width: 48px; height: 48px; border-radius: 12px; flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
      background: var(--cb2, #f0f4f8); color: var(--cc, #8a9bb0);
      font-size: 20px; position: relative; z-index: 1;
      transition: transform .2s;
    }
    .stat-card:hover .stat-card-left, .stat-card.active .stat-card-left {
      transform: scale(1.08);
    }
    .stat-card-right { position: relative; z-index: 1; }
    .stat-num   { font-size: 26px; font-weight: 800; color: var(--primary); line-height: 1; margin-bottom: 3px; }
    .stat-label { font-size: 11.5px; font-weight: 600; color: var(--muted); line-height: 1.4; }
    .stat-accent-bar {
      position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
      background: var(--cc, #e8edf2); border-radius: 16px 0 0 16px;
      transition: width .2s;
    }
    .stat-card:hover .stat-accent-bar, .stat-card.active .stat-accent-bar { width: 5px; }

    .sc-revision   { --cc:#dc2626; --cb:rgba(254,242,242,.7); --cb2:#fde8e8; }
    .sc-complete   { --cc:#1abc9c; --cb:rgba(237,250,246,.7); --cb2:#d1f5ec; }
    .sc-submitted  { --cc:#7c3aed; --cb:rgba(245,243,255,.7); --cb2:#ede9fe; }
    .sc-ready      { --cc:#3b82f6; --cb:rgba(239,246,255,.7); --cb2:#dbeafe; }
    .sc-incomplete { --cc:#f59e0b; --cb:rgba(255,251,235,.7); --cb2:#fef3c7; }

    /* ── PAGE TABS ──────────────────────────────────────────────────────── */
    .page-tabs {
      display: flex; gap: 6px; margin-bottom: 20px;
    }
    .page-tab {
      padding: 9px 18px; border: 1.5px solid #e8edf2; border-radius: 10px;
      background: #fff; font-family: inherit;
      font-size: 13px; font-weight: 600; color: var(--muted); cursor: pointer;
      display: flex; align-items: center; gap: 7px; transition: all .2s;
    }
    .page-tab:hover { border-color: #c8d8e8; color: var(--primary); }
    .page-tab.active {
      background: var(--primary); border-color: var(--primary);
      color: #fff; box-shadow: 0 4px 12px rgba(47,79,111,.22);
    }
    .tab-chip {
      background: rgba(0,0,0,.06); color: inherit; border-radius: 100px;
      padding: 1px 8px; font-size: 11px; font-weight: 700; transition: all .2s;
    }
    .page-tab.active .tab-chip { background: rgba(255,255,255,.2); color: #fff; }

    /* ── SECTION CARD ───────────────────────────────────────────────────── */
    .sec-card {
      background: #fff; border: 1.5px solid #e8edf2;
      border-radius: 18px; overflow: hidden; margin-bottom: 28px;
      box-shadow: 0 2px 12px rgba(47,79,111,.05);
    }
    .sec-card-head {
      padding: 20px 26px; border-bottom: 1px solid #f0f4f8;
      display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap;
      background: linear-gradient(to right, #fafbfc, #fff);
    }
    .sec-card-title {
      font-size: 14.5px; font-weight: 700; color: var(--primary);
      display: flex; align-items: center; gap: 9px; margin: 0 0 4px;
    }
    .sec-card-title .ticon {
      width: 32px; height: 32px; border-radius: 9px; background: #edfaf6;
      display: flex; align-items: center; justify-content: center;
      color: var(--accent); font-size: 15px; flex-shrink: 0;
    }
    .sec-card-sub { font-size: 12px; color: var(--muted); margin: 0; }

    /* ── STATUS BADGES ──────────────────────────────────────────────────── */
    .sbadge {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 3px 10px; border-radius: 100px;
      font-size: 12px; font-weight: 700; white-space: nowrap;
    }
    .sb-revision   { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .sb-complete   { background: #edfaf6; color: #0e8a6e; border: 1px solid #a7f3d0; }
    .sb-submitted  { background: #f5f3ff; color: #7c3aed; border: 1px solid #ddd6fe; }
    .sb-ready      { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
    .sb-incomplete { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }

    /* ── PIVOT TABLE ────────────────────────────────────────────────────── */
    .pivot-scroll { overflow-x: auto; }
    .pivot-tbl    { width: 100%; border-collapse: collapse; font-size: 13px; }

    .pivot-tbl thead tr {
      background: linear-gradient(to right, #f4f7fb, #f8fafc);
    }
    .pivot-tbl thead th {
      padding: 13px 18px;
      font-size: 10.5px; font-weight: 700; color: #7a8fa8;
      text-transform: uppercase; letter-spacing: .7px; text-align: center;
      border-bottom: 2px solid #e8edf2; border-right: 1px solid #e8edf2; white-space: nowrap;
    }
    .pivot-tbl thead th:first-child { text-align: left; min-width: 230px; padding-left: 26px; }
    .pivot-tbl thead th:last-child  { border-right: none; }
    .pivot-tbl thead th.col-total { border-left: 1px solid #e8edf2; color: var(--primary); }

    .pivot-tbl tbody td {
      padding: 14px 18px; text-align: center;
      border-bottom: 1px solid #e8edf2; border-right: 1px solid #e8edf2; vertical-align: middle;
    }
    .pivot-tbl tbody td:first-child { text-align: left; padding-left: 26px; }
    .pivot-tbl tbody td:last-child  { border-right: none; }
    .pivot-tbl tbody td.col-total   { border-left: 1px solid #e8edf2; font-weight: 700; }
    .pivot-tbl tbody tr:last-child td { border-bottom: none; }
    .pivot-tbl tbody tr:not(.pivot-footer):hover td { background: #fafbfd; }

    /* Zebra shading for pivot rows */
    .pivot-tbl tbody tr:not(.pivot-footer):nth-child(even) td { background: #fcfdfe; }
    .pivot-tbl tbody tr:not(.pivot-footer):nth-child(even):hover td { background: #f5f8fd; }

    .pivot-footer td {
      background: linear-gradient(to right, #f4f7fb, #f8fafc) !important;
      font-weight: 700; border-top: 2px solid #e8edf2; color: var(--primary);
    }
    .pivot-footer td:first-child {
      font-size: 11px; text-transform: uppercase; letter-spacing: .6px; color: #7a8fa8;
    }


    .pnum  { font-weight: 700; color: var(--primary); font-size: 13.5px; }
    .pzero { color: #d0dde8; font-size: 13px; }
    .pgrand{ font-size: 15px; font-weight: 800; }
    .pclick {
      cursor: pointer; border-radius: 7px; transition: background .15s, color .15s;
    }
    .pclick:hover { background: rgba(26,188,156,.13) !important; color: var(--accent) !important; }

    .pivot-row-revision   td:first-child { border-left: 3px solid #dc2626; padding-left: 23px; }
    .pivot-row-complete   td:first-child  { border-left: 3px solid #1abc9c; padding-left: 23px; }
    .pivot-row-submitted  td:first-child  { border-left: 3px solid #7c3aed; padding-left: 23px; }
    .pivot-row-ready      td:first-child  { border-left: 3px solid #3b82f6; padding-left: 23px; }
    .pivot-row-incomplete td:first-child  { border-left: 3px solid #f59e0b; padding-left: 23px; }

    /* ── FILTER BAR ─────────────────────────────────────────────────────── */
    .filter-bar {
      padding: 14px 26px; background: #f8f9fb; border-bottom: 1px solid #f0f4f8;
      display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
    }
    .fbar-grp   { display: flex; align-items: center; gap: 7px; }
    .fbar-label { font-size: 11px; font-weight: 700; color: #8a9bb0; text-transform: uppercase; letter-spacing: .5px; white-space: nowrap; }

    .fsel, .finp {
      padding: 7px 11px; border: 1.5px solid #e8edf2; border-radius: 8px;
      font-family: inherit; font-size: 13px; color: var(--text);
      background: #fff; outline: none;
      transition: border-color .2s, box-shadow .2s;
    }
    .fsel { min-width: 155px; cursor: pointer; }
    .fsel:focus, .finp:focus {
      border-color: var(--accent); box-shadow: 0 0 0 3px rgba(26,188,156,.1);
    }
    .finp { min-width: 210px; }
    .finp::placeholder { color: #b5c4d1; }

    /* Cluster combobox */
    .fcombo-wrap { position: relative; }
    .fcombo-drop {
      display: none; position: absolute; top: calc(100% + 5px); left: 0; z-index: 400;
      background: #fff; border: 1.5px solid #e8edf2; border-radius: 10px;
      min-width: 240px; max-height: 210px; overflow-y: auto;
      box-shadow: 0 10px 30px rgba(47,79,111,.14);
    }
    .fcombo-drop.open { display: block; }
    .fcombo-item {
      padding: 9px 14px; font-size: 13px; cursor: pointer;
      border-bottom: 1px solid #f4f6f9; transition: background .12s; color: var(--text);
    }
    .fcombo-item:last-child { border-bottom: none; }
    .fcombo-item:hover, .fcombo-item.hi { background: #edfaf6; color: var(--accent); }
    .fcombo-item mark { background: none; color: var(--accent); font-weight: 700; padding: 0; }
    .fcombo-empty { padding: 12px 14px; font-size: 12.5px; color: var(--muted); text-align: center; }

    .btn-freset {
      padding: 7px 12px; border: 1.5px solid #e8edf2; border-radius: 8px;
      background: #fff; font-family: inherit; font-size: 12px; font-weight: 600;
      color: #8a9bb0; cursor: pointer; transition: all .15s;
      display: flex; align-items: center; gap: 5px; white-space: nowrap;
    }
    .btn-freset:hover { border-color: #dc2626; color: #dc2626; background: #fef2f2; }
    .f-info { margin-left: auto; font-size: 12px; font-weight: 600; color: #8a9bb0; white-space: nowrap; }
    .f-info strong { color: var(--primary); }

    /* ── DETAIL SECTION ─────────────────────────────────────────────────── */
    /* Saat tab detail aktif, seluruh area konten melebar ke full viewport    */
    #sec-dt {
      margin-left:  calc(-50vw + 50%);
      margin-right: calc(-50vw + 50%);
      width: 100vw;
      padding-left:  24px;
      padding-right: 24px;
      box-sizing: border-box;
    }

    /* Hero & tabs menyesuaikan lebar container saat detail aktif */
    body.tab-detail .page-hero {
      margin-left:  calc(-50vw + 50%);
      margin-right: calc(-50vw + 50%);
      width: 98vw;
      position: relative;
      left: 50%;
      transform: translateX(-50%);
      margin-left: 0;
      margin-right: 0;
      border-radius: 20px;
      padding-left:  40px;
      padding-right: 40px;
      box-sizing: border-box;
    }
    body.tab-detail .page-tabs {
      margin-left:  calc(-50vw + 50%);
      margin-right: calc(-50vw + 50%);
      width: 100vw;
      padding-left:  24px;
      padding-right: 24px;
      box-sizing: border-box;
      background: #f4f7fb;
      border-top: 1px solid #e8edf2;
      border-bottom: 1px solid #e8edf2;
      margin-bottom: 0;
      padding-top: 10px;
      padding-bottom: 10px;
    }

    /* ── DETAIL TABLE ───────────────────────────────────────────────────── */
    .dtbl-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .dtbl { width: 100%; border-collapse: collapse; font-size: 12px; table-layout: auto; }

    /* Column widths */
    .dtbl col.c-no         { width: 42px; }
    .dtbl col.c-clid       { width: 10%; }
    .dtbl col.c-clname     { width: 12%; }
    .dtbl col.c-pid        { width: 8%; }
    .dtbl col.c-fdt        { width: 8%; }
    .dtbl col.c-city       { width: 7%; }
    .dtbl col.c-year       { width: 5%; }
    .dtbl col.c-status     { width: 12%; }
    .dtbl col.c-nobaut     { width: 10%; }
    .dtbl col.c-hpref      { width: 7%; }
    .dtbl col.c-hptot      { width: 7%; }
    .dtbl col.c-rev        { width: 7%; }
    .dtbl col.c-be         { width: 8%; }
    .dtbl col.c-feeder     { width: 12%; }
    .dtbl col.c-strand     { width: 5%; }
    .dtbl col.c-abd        { width: 8%; }
    .dtbl col.c-atp        { width: 10%; }

    .dtbl thead th {
      background: linear-gradient(to right, #f4f7fb, #f8fafc);
      padding: 10px 10px;
      font-size: 10px; font-weight: 700; color: #7a8fa8;
      text-transform: uppercase; letter-spacing: .4px;
      text-align: left; border-bottom: 2px solid #e8edf2; border-right: 1px solid #e8edf2; white-space: nowrap;
    }
    .dtbl thead th:first-child { padding-left: 16px; text-align: right; }
    .dtbl thead th:last-child  { border-right: none; }
    .dtbl tbody td {
      padding: 9px 10px; border-bottom: 1px solid #e8edf2; border-right: 1px solid #e8edf2; vertical-align: middle;
      white-space: nowrap;
    }
    .dtbl tbody td:first-child { padding-left: 16px; }
    .dtbl tbody td:last-child  { border-right: none; }
    .dtbl tbody td.td-wrap { white-space: nowrap; line-height: 1.4; font-size: 11.5px; }
    .dtbl tbody tr:last-child td { border-bottom: none; }
    .dtbl tbody tr:hover td { background: #fafbfd; }
    .td-mono { font-family: 'SF Mono','Fira Code',monospace; font-size: 11.5px; font-weight: 600; }
    .td-num  { text-align: right !important; font-weight: 600; }
    .td-mismatch { color: #dc2626 !important; font-weight: 700 !important; }
    .td-ok       { color: #0e8a6e; font-weight: 600; }
    .rev-badge {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 3px 9px; border-radius: 100px;
      font-size: 11.5px; font-weight: 700; white-space: nowrap;
      cursor: pointer; transition: background .15s, box-shadow .15s;
      border: 1px solid #fecaca; background: #fef2f2; color: #dc2626;
    }
    .rev-badge:hover { background: #dc2626; color: #fff; box-shadow: 0 2px 8px rgba(220,38,38,.25); }
    .rev-badge-zero { display: inline-block; color: #b5c4d1; font-size: 12px; font-weight: 600; }

    .rev-modal-overlay {
      position: fixed; inset: 0; z-index: 9999;
      background: rgba(0,0,0,.6);
      display: flex; align-items: center; justify-content: center;
      padding: 20px; opacity: 0; pointer-events: none;
      transition: opacity .22s ease;
    }
    .rev-modal-overlay.show { opacity: 1; pointer-events: all; }
    .rev-modal-card {
      background: #fff; border-radius: 16px; padding: 0;
      width: 100%; max-width: 480px;
      box-shadow: 0 24px 64px rgba(0,0,0,.28);
      transform: translateY(18px); transition: transform .22s ease;
      overflow: hidden;
    }
    .rev-modal-overlay.show .rev-modal-card { transform: translateY(0); }

    .rev-modal-head {
      background: linear-gradient(135deg, #7f1d1d 0%, #dc2626 100%);
      padding: 20px 24px 16px;
      display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
    }
    .rev-modal-title { font-size: 15px; font-weight: 800; color: #fff; margin: 0 0 2px; }
    .rev-modal-sub   { font-size: 12px; color: rgba(255,255,255,.75); margin: 0; font-family: monospace; }
    .rev-modal-close {
      width: 28px; height: 28px; border: none; border-radius: 7px;
      background: rgba(255,255,255,.18); color: #fff; cursor: pointer;
      font-size: 16px; display: flex; align-items: center; justify-content: center;
      flex-shrink: 0; line-height: 1; padding: 0; transition: background .15s;
    }
    .rev-modal-close:hover { background: rgba(255,255,255,.32); }

    .rev-modal-body { padding: 20px 24px 24px; }
    .rev-timeline { list-style: none; margin: 0; padding: 0; position: relative; }
    .rev-timeline::before {
      content: ''; position: absolute; left: 11px; top: 6px; bottom: 6px;
      width: 2px; background: #e8edf2; border-radius: 2px;
    }
    .rev-tl-item {
      display: flex; gap: 14px; align-items: flex-start;
      padding-bottom: 16px; position: relative;
    }
    .rev-tl-item:last-child { padding-bottom: 0; }
    .rev-tl-dot {
      width: 24px; height: 24px; border-radius: 50%; flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
      font-size: 10px; position: relative; z-index: 1;
    }
    .rev-tl-dot.original { background: #dbeafe; color: #2563eb; border: 2px solid #bfdbfe; }
    .rev-tl-dot.revision { background: #fef2f2; color: #dc2626; border: 2px solid #fecaca; }
    .rev-tl-content { padding-top: 2px; }
    .rev-tl-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); margin-bottom: 2px; }
    .rev-tl-date  { font-size: 13.5px; font-weight: 700; color: var(--primary); }
    .rev-tl-note  { font-size: 11.5px; color: var(--muted); margin-top: 1px; }

    /* ── STATE BOXES ────────────────────────────────────────────────────── */
    .sbox {
      padding: 52px 24px; text-align: center;
      display: flex; flex-direction: column; align-items: center; gap: 8px;
    }
    .sbox .sbox-icon {
      width: 48px; height: 48px; border-radius: 12px; margin-bottom: 4px;
      display: flex; align-items: center; justify-content: center; font-size: 22px;
    }
    .sbox-loading .sbox-icon { background: #edfaf6; color: var(--accent); }
    .sbox-empty   .sbox-icon { background: #f0f4f8; color: #b5c4d1; }
    .sbox-error   .sbox-icon { background: #fef2f2; color: #dc2626; }
    .sbox strong { font-size: 14px; font-weight: 700; color: var(--primary); }
    .sbox p { font-size: 13px; color: var(--muted); margin: 0; }

    .spinner {
      width: 20px; height: 20px; border: 2.5px solid #dce3ea;
      border-top-color: var(--accent); border-radius: 50%;
      animation: spin .65s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* ── PAGINATION ─────────────────────────────────────────────────────── */
    .pg-bar {
      display: flex; align-items: center; justify-content: space-between;
      padding: 12px 22px; border-top: 1px solid #f0f4f8;
      font-size: 12.5px; color: #8a9bb0; flex-wrap: wrap; gap: 8px;
    }
    .pg-btns { display: flex; gap: 3px; }
    .pg-btn {
      min-width: 32px; height: 32px; padding: 0 8px;
      border: 1.5px solid #e8edf2; border-radius: 7px;
      background: #fff; font-family: inherit; font-size: 12px; font-weight: 600;
      color: #8a9bb0; cursor: pointer; transition: all .15s;
      display: flex; align-items: center; justify-content: center;
    }
    .pg-btn:hover:not(:disabled) { border-color: var(--accent); color: var(--accent); }
    .pg-btn.on  { background: var(--accent); border-color: var(--accent); color: #fff; }
    .pg-btn:disabled { opacity: .4; cursor: not-allowed; }
    .pg-dots { padding: 0 4px; color: #b5c4d1; display: flex; align-items: center; font-size: 13px; }

    /* ── HP REF LABEL ───────────────────────────────────────────────────── */
    .hp-ref-tag {
      display: inline-block; font-size: 9px; font-weight: 700;
      background: #e0f0ff; color: #2563eb; border-radius: 4px;
      padding: 1px 5px; margin-left: 4px; vertical-align: middle;
      text-transform: uppercase; letter-spacing: .4px;
    }
    .hp-ref-tag.small-alley { background: #fef3c7; color: #b45309; }
  </style>
</head>
<body class="index-page">

  <!-- ═══ HEADER ══════════════════════════════════════════════════════════ -->
  <header id="header" class="header d-flex align-items-center sticky-top">
    <div class="container d-flex align-items-center justify-content-between py-2">
      <a href="summary_page.php" class="logo d-flex align-items-center text-decoration-none">
        <img src="../../assets/img/contra_logo.png" alt="Contra" class="header-logo-img">
      </a>
      <div class="d-flex align-items-center gap-3">
        <nav class="baut-header-nav d-none d-md-flex">
          <span class="baut-header-nav-btn active">
            <i class="bi bi-grid-1x2-fill"></i> Summary
          </span>
          <a href="baut_page.php?create=1" class="baut-header-nav-btn">
            <i class="bi bi-plus-circle-fill" style="color:#1abc9c;"></i> Create BAUT
          </a>
          <a href="revision_baut_page.php" class="baut-header-nav-btn">
            <i class="bi bi-exclamation-diamond-fill" style="color:#dc2626;"></i> Revision BAUT
          </a>
        </nav>
        <div class="text-end d-none d-lg-block">
          <div class="header-user"><?= htmlspecialchars($username) ?></div>
          <div class="header-meta"><?= htmlspecialchars($vendor) ?> &nbsp;·&nbsp; BAUT Access</div>
        </div>
        <a href="../logout.php" class="btn-logout">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </div>
  </header>

  <!-- ═══ MAIN ════════════════════════════════════════════════════════════ -->
  <main class="main">
    <div class="page-wrapper">
      <div class="container">

        <!-- ── Hero ──────────────────────────────────────────────────── -->
        <div class="page-hero">
          <div class="hero-text">       
            <h1 class="hero-title">Summary Dashboard BAUT · B2S</h1>
            <p class="hero-sub">Monitoring of BAUT Status for Vendor <strong><?= htmlspecialchars($vendor) ?></strong>.</p>
          </div>
          <div class="hero-badge">
            <div class="hero-badge-num" id="sn-all">—</div>
            <div class="hero-badge-lbl">Total Area</div>
          </div>
        </div>

        <!-- ── Stat Cards (hidden on Detail tab) ───────────────────────── -->
        <div id="stat-cards-wrap">
        <div class="stat-cards">          
          <div class="stat-card sc-complete" id="sc-complete" onclick="filterByCard('BAUT Complete')">
            <div class="stat-accent-bar"></div>
            <div class="stat-card-left"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-card-right">
              <div class="stat-num" id="sn-complete">—</div>
              <div class="stat-label">BAUT Complete</div>
            </div>
          </div>
          <div class="stat-card sc-submitted" id="sc-submitted" onclick="filterByCard('BAUT Submitted')">
            <div class="stat-accent-bar"></div>
            <div class="stat-card-left"><i class="bi bi-send-check-fill"></i></div>
            <div class="stat-card-right">
              <div class="stat-num" id="sn-submitted">—</div>
              <div class="stat-label">BAUT Submitted</div>
            </div>
          </div>
          <div class="stat-card sc-ready" id="sc-ready" onclick="filterByCard('Ready for BAUT')">
            <div class="stat-accent-bar"></div>
            <div class="stat-card-left"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-card-right">
              <div class="stat-num" id="sn-ready">—</div>
              <div class="stat-label">Ready for BAUT</div>
            </div>
          </div>
          <div class="stat-card sc-incomplete" id="sc-incomplete" onclick="filterByCard('Requirements Incomplete')">
            <div class="stat-accent-bar"></div>
            <div class="stat-card-left"><i class="bi bi-x-circle-fill"></i></div>
            <div class="stat-card-right">
              <div class="stat-num" id="sn-incomplete">—</div>
              <div class="stat-label">Requirements Incomplete</div>
            </div>
          </div>
          <div class="stat-card sc-revision" id="sc-revision" onclick="filterByCard('BAUT HP Revision')">
            <div class="stat-accent-bar"></div>
            <div class="stat-card-left"><i class="bi bi-exclamation-diamond-fill"></i></div>
            <div class="stat-card-right">
              <div class="stat-num" id="sn-revision">—</div>
              <div class="stat-label">BAUT HP Revision</div>
            </div>
          </div>
        </div><!-- /.stat-cards -->
        </div><!-- /#stat-cards-wrap -->

        <!-- ── Page Tabs ──────────────────────────────────────────────── -->
        <div class="page-tabs">
          <button class="page-tab active" id="tab-ov" onclick="switchTab('ov')">
            <i class="bi bi-bar-chart-fill"></i> Status Overview
            <span class="tab-chip">pivot</span>
          </button>
          <button class="page-tab" id="tab-dt" onclick="switchTab('dt')">
            <i class="bi bi-table"></i> Detail Area
            <span class="tab-chip" id="chip-dt">0</span>
          </button>
        </div>

        <!-- ══ TAB: OVERVIEW ════════════════════════════════════════════ -->
        <div id="sec-ov">
          <div class="sec-card">
            <div class="sec-card-head">
              <div>
                <p class="sec-card-title">
                  <span class="ticon"><i class="bi bi-bar-chart-fill"></i></span>
                  BAUT Status Overview
                </p>
                <p class="sec-card-sub">Pivot table of cluster counts by status and year. Click a number to view details.</p>
              </div>
            </div>

            <div id="pv-loading" class="sbox sbox-loading">
              <div class="sbox-icon"><div class="spinner"></div></div>
              <strong>Loading data pivot…</strong>
              <p>Retrieving All Cluster Details from the Server</p>
            </div>
            <div class="pivot-scroll" id="pv-wrap" style="display:none;">
              <table class="pivot-tbl">
                <thead id="pv-head"></thead>
                <tbody id="pv-body"></tbody>
              </table>
            </div>
            <div id="pv-empty" class="sbox sbox-empty" style="display:none;">
              <div class="sbox-icon"><i class="bi bi-inbox"></i></div>
              <strong>Data Not Found</strong>
              <p>No clusters have been registered for this vendor yet.</p>
            </div>
          </div>
        </div>

        <!-- ══ TAB: DETAIL ══════════════════════════════════════════════ -->
        <div id="sec-dt" style="display:none;">
          <div class="sec-card">
            <div class="sec-card-head">
              <div>
                <p class="sec-card-title">
                  <span class="ticon"><i class="bi bi-table"></i></span>
                  Detail Cluster
                </p>
                <p class="sec-card-sub">Displays all clusters and their BAUT status. Apply filters to refine the results.</p>
              </div>
            </div>

            <!-- Filter Bar -->
            <div class="filter-bar">
              <div class="fbar-grp">
                <span class="fbar-label">Tahun</span>
                <select class="fsel" id="f-year" onchange="applyFilter()">
                  <option value="">All Year</option>
                </select>
              </div>
              <div class="fbar-grp">
                <span class="fbar-label">Status</span>
                <select class="fsel" id="f-status" onchange="applyFilter()">
                  <option value="">All Status</option>
                  <option value="BAUT HP Revision">BAUT HP Revision</option>
                  <option value="BAUT Complete">BAUT Complete</option>
                  <option value="BAUT Submitted">BAUT Submitted</option>
                  <option value="Ready for BAUT">Ready for BAUT</option>
                  <option value="Requirements Incomplete">Requirements Incomplete</option>
                </select>
              </div>
              <div class="fbar-grp">
                <span class="fbar-label">Cluster ID</span>
                <div class="fcombo-wrap" id="fcombo">
                  <input type="text" class="finp" id="f-cluster"
                    placeholder="Ketik untuk cari cluster…" autocomplete="off"
                    oninput="onClusterInput()" onfocus="openCDrop()" />
                  <div class="fcombo-drop" id="cdrop"></div>
                </div>
              </div>
              <button class="btn-freset" onclick="resetFilter()">
                <i class="bi bi-x-circle"></i> Reset
              </button>
              <span class="f-info" id="f-info"></span>
            </div>

            <!-- Table -->
            <div id="dt-loading" class="sbox sbox-loading">
              <div class="sbox-icon"><div class="spinner"></div></div>
              <strong>loading…</strong><p>Retrieving All Cluster Details from the Server</p>
            </div>
            <div class="dtbl-wrap" id="dt-wrap" style="display:none;">
              <table class="dtbl">
                <colgroup>
                  <col class="c-no">
                  <col class="c-clid">
                  <col class="c-clname">
                  <col class="c-pid">
                  <col class="c-fdt">
                  <col class="c-city">
                  <col class="c-year">
                  <col class="c-status">
                  <col class="c-nobaut">
                  <col class="c-hpref">
                  <col class="c-hptot">
                  <col class="c-rev">
                  <col class="c-be">
                  <col class="c-feeder">
                  <col class="c-strand">
                  <col class="c-abd">
                  <col class="c-atp">
                </colgroup>
                <thead><tr>
                  <th style="text-align:right;">#</th>
                  <th>Cluster ID</th>
                  <th>Cluster Name</th>
                  <th>PID</th>
                  <th>FDT ID</th>
                  <th>Kota</th>
                  <th style="text-align:center;">Tahun</th>
                  <th>Status</th>
                  <th>No. BAUT</th>
                  <th style="text-align:center;">Total Revision</th>
                  <th style="text-align:right;">HP Validate</th>
                  <th style="text-align:right;">HP Created</th>                  
                  <th>Status BE</th>
                  <th>Status Feeder</th>
                  <th>Strand</th>
                  <th>Status ABD</th>
                  <th>ATP Approval</th>
                </tr></thead>
                <tbody id="dt-body"></tbody>
              </table>
            </div>
            <div id="dt-empty" class="sbox sbox-empty" style="display:none;">
              <div class="sbox-icon"><i class="bi bi-funnel"></i></div>
              <strong>No Data Found</strong>
              <p>No clusters match the selected filters.</p>
            </div>

            <!-- Pagination -->
            <div class="pg-bar" id="pg-bar" style="display:none;">
              <span id="pg-info">—</span>
              <div class="pg-btns" id="pg-btns"></div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </main>

  <!-- ═══ REVISION MODAL ══════════════════════════════════════════════════ -->
  <div class="rev-modal-overlay" id="rev-modal-overlay" onclick="if(event.target===this)closeRevModal()">
    <div class="rev-modal-card">
      <div class="rev-modal-head">
        <div>
          <p class="rev-modal-title">Revision History</p>
          <p class="rev-modal-sub" id="rev-modal-baut">—</p>
        </div>
        <button class="rev-modal-close" onclick="closeRevModal()">&times;</button>
      </div>
      <div class="rev-modal-body">
        <ul class="rev-timeline" id="rev-timeline"></ul>
      </div>
    </div>
  </div>

  <!-- ═══ FOOTER ══════════════════════════════════════════════════════════ -->
  <footer id="footer" class="footer netportal-footer dark-background">
    <div class="container copyright text-center mt-2 py-3">
      <p class="mb-0" style="font-size:13px;">© <?= date('Y') ?> <strong>PAT</strong> — All Rights Reserved</p>
    </div>
  </footer>

  <script src="../../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script>
  /* ═══════════════════════════════════════════════════════════════════════
     CONFIG
  ═══════════════════════════════════════════════════════════════════════ */
  const API_SUMMARY = '../../API/baut/get_summary_vendor.php';
  const API_DETAIL  = '../../API/baut/get_summary_detail_vendor.php';
  const PAGE_SIZE   = 25;

  // Order: BAUT HP Revision paling atas
  const S_ORDER = ['BAUT HP Revision','BAUT Complete','BAUT Submitted','Ready for BAUT','Requirements Incomplete'];
  const S_CFG   = {
    'BAUT HP Revision':        { badge:'sb-revision',   icon:'bi-exclamation-diamond-fill', sc:'revision',   pivotRow:'pivot-row-revision'   },
    'BAUT Complete':           { badge:'sb-complete',   icon:'bi-check-circle-fill',        sc:'complete',   pivotRow:'pivot-row-complete'   },
    'BAUT Submitted':          { badge:'sb-submitted',  icon:'bi-send-check-fill',          sc:'submitted',  pivotRow:'pivot-row-submitted'  },
    'Ready for BAUT':          { badge:'sb-ready',      icon:'bi-hourglass-split',          sc:'ready',      pivotRow:'pivot-row-ready'      },
    'Requirements Incomplete': { badge:'sb-incomplete', icon:'bi-x-circle-fill',            sc:'incomplete', pivotRow:'pivot-row-incomplete' },
  };

  /* ═══════════════════════════════════════════════════════════════════════
     STATE
  ═══════════════════════════════════════════════════════════════════════ */
  let allData     = [];
  let filtered    = [];
  let clusterOpts = [];
  let curPage     = 1;
  let ovLoaded    = false;
  let dtLoaded    = false;

  /* ═══════════════════════════════════════════════════════════════════════
     TAB SWITCH
  ═══════════════════════════════════════════════════════════════════════ */
  function switchTab(t) {
    g('sec-ov').style.display = t==='ov' ? '' : 'none';
    g('sec-dt').style.display = t==='dt' ? '' : 'none';
    g('tab-ov').classList.toggle('active', t==='ov');
    g('tab-dt').classList.toggle('active', t==='dt');
    g('stat-cards-wrap').style.display = t==='ov' ? '' : 'none';
    document.body.classList.toggle('tab-detail', t==='dt');
    if (t==='ov' && !ovLoaded) loadOverview();
    if (t==='dt' && !dtLoaded) loadDetail();
  }

  /* ═══════════════════════════════════════════════════════════════════════
     OVERVIEW / PIVOT
  ═══════════════════════════════════════════════════════════════════════ */
  async function loadOverview() {
    showState('pv-loading','pv-wrap','pv-empty', 'loading');
    try {
      const d = await api(API_SUMMARY);
      renderPivot(d);
      updateStatCards(d.rowTotals, d.grandTotal);
      ovLoaded = true;
    } catch(e) { showState('pv-loading','pv-wrap','pv-empty','error', e.message); }
  }

  function renderPivot(d) {
    const { columns, pivot, rowTotals, colTotals, grandTotal } = d;

    // thead
    let th = '<tr><th>Status</th>';
    columns.forEach(y => { th += `<th>${eh(y)}</th>`; });
    th += '<th class="col-total">Total</th></tr>';
    g('pv-head').innerHTML = th;

    // tbody — urutan dari API (statusOrder), fallback ke S_ORDER lokal
    const order = d.statusOrder || S_ORDER;
    const vis = order.filter(s => (rowTotals[s] || 0) > 0);
    if (!vis.length) { showState('pv-loading','pv-wrap','pv-empty','empty'); return; }

    let tb = '';
    vis.forEach(s => {
      const c = S_CFG[s];
      tb += `<tr class="${c.pivotRow}">`;
      tb += `<td><span class="sbadge ${c.badge}"><i class="bi ${c.icon}"></i>${eh(s)}</span></td>`;
      columns.forEach(y => {
        const v = pivot[s]?.[y] || 0;
        tb += v > 0
          ? `<td class="pnum pclick" onclick="drillDown('${ea(s)}','${ea(y)}')">${v.toLocaleString()}</td>`
          : `<td class="pzero">—</td>`;
      });
      const rt = rowTotals[s] || 0;
      tb += `<td class="pnum pclick col-total" onclick="drillDown('${ea(s)}','')">${rt.toLocaleString()}</td>`;
      tb += '</tr>';
    });

    // footer / grand total
    tb += '<tr class="pivot-footer">';
    tb += '<td>Total</td>';
    columns.forEach(y => {
      const v = colTotals[y] || 0;
      tb += `<td class="pnum pclick" onclick="drillDown('','${ea(y)}')">${v.toLocaleString()}</td>`;
    });
    tb += `<td class="pnum pclick pgrand col-total" onclick="drillDown('','')">${grandTotal.toLocaleString()}</td>`;
    tb += '</tr>';

    g('pv-body').innerHTML = tb;
    g('pv-loading').style.display = 'none';
    g('pv-wrap').style.display = '';
  }

  function drillDown(status, year) {
    g('f-status').value  = status;
    g('f-year').value    = year;
    g('f-cluster').value = '';
    switchTab('dt');
    if (dtLoaded) applyFilter();
  }

  /* ═══════════════════════════════════════════════════════════════════════
     DETAIL
  ═══════════════════════════════════════════════════════════════════════ */
  async function loadDetail() {
    showState('dt-loading','dt-wrap','dt-empty','loading');
    g('pg-bar').style.display = 'none';
    try {
      const d = await api(API_DETAIL);
      allData = d.data;
      dtLoaded = true;

      // Year filter options
      const ySel = g('f-year');
      d.availableYears.forEach(y => {
        const o = document.createElement('option');
        o.value = y; o.textContent = y; ySel.appendChild(o);
      });

      // Cluster combobox options
      const seen = new Set();
      allData.forEach(r => { if (r.cluster_id) seen.add(r.cluster_id); });
      clusterOpts = [...seen].sort();

      updateStatCards(null, null, allData);
      g('chip-dt').textContent = allData.length.toLocaleString();
      applyFilter();
    } catch(e) { showState('dt-loading','dt-wrap','dt-empty','error', e.message); }
  }

  function applyFilter() {
    const yr  = g('f-year').value;
    const st  = g('f-status').value;
    const cl  = g('f-cluster').value.trim().toLowerCase();

    filtered = allData.filter(r => {
      if (yr && r.year_full   !== yr) return false;
      if (st && r.status      !== st) return false;
      if (cl && !(r.cluster_id||'').toLowerCase().includes(cl)) return false;
      return true;
    });

    // Sync stat cards active state
    document.querySelectorAll('.stat-card').forEach(c => c.classList.remove('active'));
    if (st && !yr && !cl) g('sc-'+S_CFG[st]?.sc)?.classList.add('active');

    g('chip-dt').textContent = filtered.length.toLocaleString();
    curPage = 1;
    renderPage();
  }

  function filterByCard(status) {
    g('f-status').value  = status;
    g('f-year').value    = '';
    g('f-cluster').value = '';
    closeCDrop();
    switchTab('dt');
    if (dtLoaded) applyFilter();
  }

  function resetFilter() {
    g('f-year').value    = '';
    g('f-status').value  = '';
    g('f-cluster').value = '';
    closeCDrop();
    applyFilter();
  }

  /* ═══════════════════════════════════════════════════════════════════════
     CLUSTER COMBOBOX
  ═══════════════════════════════════════════════════════════════════════ */
  function onClusterInput() { renderCDrop(); openCDrop(); applyFilter(); }

  function renderCDrop() {
    const q    = g('f-cluster').value.trim().toLowerCase();
    const drop = g('cdrop');
    const opts = q ? clusterOpts.filter(c => c.toLowerCase().includes(q)) : clusterOpts;
    if (!opts.length) { drop.innerHTML = '<div class="fcombo-empty">Tidak ada cluster yang cocok</div>'; return; }
    const MAX  = 100;
    const show = opts.slice(0, MAX);
    drop.innerHTML = show.map(c => {
      const hl = q ? c.replace(new RegExp(`(${escRx(q)})`, 'gi'), '<mark>$1</mark>') : c;
      return `<div class="fcombo-item" onclick="pickCluster('${ea(c)}')">${hl}</div>`;
    }).join('') + (opts.length > MAX ? `<div class="fcombo-empty">+${opts.length - MAX} lainnya…</div>` : '');
  }

  function openCDrop()  { renderCDrop(); g('cdrop').classList.add('open'); }
  function closeCDrop() { g('cdrop').classList.remove('open'); }

  function pickCluster(val) {
    g('f-cluster').value = val; closeCDrop(); applyFilter();
  }

  document.addEventListener('click', e => {
    if (!g('fcombo').contains(e.target)) closeCDrop();
  });

  /* ═══════════════════════════════════════════════════════════════════════
     RENDER PAGE
  ═══════════════════════════════════════════════════════════════════════ */
  function renderPage() {
    const total  = filtered.length;
    const pages  = Math.max(1, Math.ceil(total / PAGE_SIZE));
    curPage      = Math.min(curPage, pages);
    const start  = (curPage - 1) * PAGE_SIZE;
    const end    = Math.min(start + PAGE_SIZE, total);
    const slice  = filtered.slice(start, end);

    g('f-info').innerHTML = total
      ? `<strong>${total.toLocaleString()}</strong> Area Found` : '';

    g('dt-loading').style.display = 'none';

    if (!total) {
      g('dt-wrap').style.display  = 'none';
      g('dt-empty').style.display = '';
      g('pg-bar').style.display   = 'none';
      return;
    }

    g('dt-empty').style.display = 'none';
    g('dt-wrap').style.display  = '';

    let rows = '';
    slice.forEach((r, i) => {
      const cfg   = S_CFG[r.status] || { badge:'', icon:'bi-circle' };
      const rn    = start + i + 1;

      const isSmallAlley = (r.flagging_area_type || '') === 'NRO B2S Small Alley (Add Splitter)';
      const hpRef  = r.hp_reference !== null && r.hp_reference !== undefined
                     ? parseFloat(r.hp_reference) : null;
      const hpTot  = r.total_hp !== null && r.total_hp !== undefined
                     ? parseFloat(r.total_hp) : null;
      const noBautFilled = (r.no_baut || '') !== '';
      const mm = noBautFilled && hpRef !== null && hpTot !== null && hpRef !== hpTot;

      const hpRefLabel = isSmallAlley
        ? `<span class="hp-ref-tag small-alley">Small Alley</span>`
        : `<span class="hp-ref-tag">Regular</span>`;

      const totalRev = r.total_revision || 0;
      const revDates = (r.revision_dates || '').split('|').filter(d => d.trim() !== '');
      const revCell = totalRev > 0
        ? `<td style="text-align:center;"><span class="rev-badge" onclick="showRevModal('${ea(r.cluster_id||'')}','${ea(r.no_baut||'')}','${ea(r.baut_created||'')}','${ea(revDates.join('|'))}')" ><i class="bi bi-arrow-repeat"></i>${totalRev}×</span></td>`
        : `<td style="text-align:center;"><span class="rev-badge-zero">—</span></td>`;

      rows += `<tr>
        <td style="color:#b5c4d1;font-size:11px;text-align:right;">${rn}</td>
        <td class="td-mono">${eh(r.cluster_id||'—')}</td>
        <td title="${eh(r.cluster_name||'')}">${eh(r.cluster_name||'—')}</td>
        <td class="td-mono">${eh(r.pid||'—')}</td>
        <td class="td-mono">${eh(r.fdt_id||'—')}</td>
        <td>${eh(r.city||'—')}</td>
        <td style="text-align:center;">${eh(r.year_full||'—')}</td>
        <td><span class="sbadge ${cfg.badge}" style="font-size:11px;"><i class="bi ${cfg.icon}"></i>${eh(r.status)}</span></td>
        <td class="td-mono">${eh(r.no_baut||'—')}</td>
        ${revCell}
        <td class="td-num">${hpRef !== null ? hpRef.toLocaleString() : '—'}${hpRefLabel}</td>
        <td class="td-num ${mm ? 'td-mismatch' : (hpTot !== null && noBautFilled ? 'td-ok' : '')}">
          ${hpTot !== null ? hpTot.toLocaleString() : '—'}
          ${mm ? '&nbsp;<i class="bi bi-exclamation-triangle-fill" style="font-size:10px;"></i>' : ''}
        </td>        
        <td title="${eh(r.status_be||'')}">${eh(r.status_be||'—')}</td>
        <td class="td-wrap" title="${eh(r.general_status_lm_and_feeder||'')}">${eh(r.general_status_lm_and_feeder||'—')}</td>
        <td style="text-align:center;">${eh(r.complete_strand||'—')}</td>
        <td title="${eh(r.status_abd_feeder||'')}">${eh(r.status_abd_feeder||'—')}</td>
        <td class="td-wrap" title="${eh(r.status_atp_approval||'')}">${eh(r.status_atp_approval||'—')}</td>
      </tr>`;
    });
    g('dt-body').innerHTML = rows;

    // Pagination
    g('pg-info').innerHTML =
      `Menampilkan <strong>${(start+1).toLocaleString()}–${end.toLocaleString()}</strong> dari <strong>${total.toLocaleString()}</strong> data`;

    let btns = `<button class="pg-btn" onclick="goPage(${curPage-1})" ${curPage===1?'disabled':''}>‹</button>`;
    const half = 2;
    const ps   = Math.max(1, curPage-half), pe = Math.min(pages, curPage+half);
    if (ps > 1) { btns += btn(1); if (ps > 2) btns += `<span class="pg-dots">…</span>`; }
    for (let p = ps; p <= pe; p++) btns += btn(p);
    if (pe < pages) { if (pe < pages-1) btns += `<span class="pg-dots">…</span>`; btns += btn(pages); }
    btns += `<button class="pg-btn" onclick="goPage(${curPage+1})" ${curPage===pages?'disabled':''}>›</button>`;
    g('pg-btns').innerHTML = btns;
    g('pg-bar').style.display = '';
  }

  function btn(p) { return `<button class="pg-btn ${p===curPage?'on':''}" onclick="goPage(${p})">${p}</button>`; }

  function goPage(p) {
    const pages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
    curPage = Math.max(1, Math.min(p, pages));
    renderPage();
    g('sec-dt').scrollIntoView({ behavior:'smooth', block:'start' });
  }

  /* ═══════════════════════════════════════════════════════════════════════
     STAT CARDS UPDATE
  ═══════════════════════════════════════════════════════════════════════ */
  function updateStatCards(rowTotals, grandTotal, rawData) {
    if (rawData) {
      const cnt = {};
      S_ORDER.forEach(s => { cnt[s] = 0; });
      rawData.forEach(r => { if (cnt[r.status] !== undefined) cnt[r.status]++; });
      S_ORDER.forEach(s => { g('sn-'+S_CFG[s].sc).textContent = (cnt[s]||0).toLocaleString(); });
      g('sn-all').textContent = rawData.length.toLocaleString();
    } else if (rowTotals) {
      S_ORDER.forEach(s => { g('sn-'+S_CFG[s].sc).textContent = (rowTotals[s]||0).toLocaleString(); });
      g('sn-all').textContent = (grandTotal||0).toLocaleString();
    }
  }

  /* ═══════════════════════════════════════════════════════════════════════
     HELPERS
  ═══════════════════════════════════════════════════════════════════════ */
  async function api(url) {
    const res = await fetch(url);
    const d   = await res.json();
    if (!d.success) throw new Error(d.message || 'Server error');
    return d;
  }
  function showState(loadId, wrapId, emptyId, type, msg) {
    g(loadId).style.display  = type==='loading' ? '' : 'none';
    g(wrapId).style.display  = 'none';
    g(emptyId).style.display = (type==='empty'||type==='error') ? '' : 'none';
    if (type==='error') {
      g(emptyId).className = 'sbox sbox-error';
      g(emptyId).innerHTML = `<div class="sbox-icon"><i class="bi bi-exclamation-circle"></i></div><strong>Gagal memuat</strong><p>${eh(msg||'')}</p>`;
    }
  }
  function g(id)    { return document.getElementById(id); }
  function eh(s)    { return String(s??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function ea(s)    { return String(s??'').replace(/\\/g,'\\\\').replace(/'/g,"\\'"); }
  function escRx(s) { return s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'); }

  /* ═══════════════════════════════════════════════════════════════════════
     REVISION MODAL
  ═══════════════════════════════════════════════════════════════════════ */
  function showRevModal(clusterId, noBaut, bautCreated, revisionDates) {
    g('rev-modal-baut').textContent = noBaut || clusterId;

    const revDates = revisionDates
      ? revisionDates.split('|').map(d => d.trim()).filter(Boolean)
      : [];

    let html = '';

    const origLabel = bautCreated ? bautCreated.split(' ')[0] : '—';
    html += `
      <li class="rev-tl-item">
        <div class="rev-tl-dot original"><i class="bi bi-file-earmark-check-fill"></i></div>
        <div class="rev-tl-content">
          <div class="rev-tl-label">Original</div>
          <div class="rev-tl-date">${eh(origLabel)}</div>
          <div class="rev-tl-note">Dokumen BAUT pertama dibuat</div>
        </div>
      </li>`;

    const revAsc = [...revDates].reverse();
    revAsc.forEach((d, idx) => {
      html += `
        <li class="rev-tl-item">
          <div class="rev-tl-dot revision"><i class="bi bi-arrow-repeat"></i></div>
          <div class="rev-tl-content">
            <div class="rev-tl-label">Revision ${idx + 1}</div>
            <div class="rev-tl-date">${eh(d)}</div>
            <div class="rev-tl-note">Dokumen direvisi</div>
          </div>
        </li>`;
    });

    if (!revDates.length) {
      html += `<li style="padding:8px 0 0 38px;font-size:13px;color:var(--muted);">Belum ada revision tercatat.</li>`;
    }

    g('rev-timeline').innerHTML = html;
    g('rev-modal-overlay').classList.add('show');
  }

  function closeRevModal() {
    g('rev-modal-overlay').classList.remove('show');
  }

  /* ═══════════════════════════════════════════════════════════════════════
     INIT
  ═══════════════════════════════════════════════════════════════════════ */
  loadOverview();
  </script>
</body>
</html>