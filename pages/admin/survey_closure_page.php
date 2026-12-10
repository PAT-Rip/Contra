<?php

/**
 * admin/survey_closure_page.php
 * Survey Closure — Survey Summary Overview (pivot) + Survey Details (table)
 * Loaded inside an <iframe> from admin_page.php
 */

session_start();
$access  = $_SESSION['access'] ?? '';
$allowed = ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)', 'Vendor (Closure)'];
if (empty($_SESSION['user_id']) || !in_array($access, $allowed)) {
  http_response_code(403);
  echo '<p style="font-family:sans-serif;padding:40px;color:#e05252;">403 — Forbidden</p>';
  exit;
}
// PM (Closure) punya akses yang sama dengan Admin(Closure)/Super Admin,
// tetapi mendapat kolom "Assign" tambahan di tabel Survey Details.
$is_pm_closure = ($access === 'PM (Closure)');
// Vendor (Closure) hanya melihat area milik vendornya (difilter di API) dan
// tidak boleh approve/assign/rollback langsung, tetapi boleh Request Roll Back
// (Add New Closure / Edit Existing Closure).
$is_vendor_closure = ($access === 'Vendor (Closure)');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Closure SPL-FO2</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css">
  <style>
    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    :root {
      --primary: #2F4F6F;
      --accent: #1ABC9C;
      --accent-dark: #15a085;
      --accent-soft: #e8faf6;
      --danger: #e05252;
      --danger-soft: #fdf2f2;
      --warning: #f59e0b;
      --warning-soft: #fffbeb;
      --info: #3b82f6;
      --info-soft: #eff6ff;
      --text: #1a2535;
      --muted: #7a8fa6;
      --border: #dce6f0;
      --surface: #f4f7fb;
      --white: #ffffff;

      --s1: #6366f1;
      /* 01. Approved        */
      --s2: #1abc9c;
      /* 02. Waiting Approval */
      --s3: #f59e0b;
      /* 03. On Progress      */
      --s4: #3b82f6;
      /* 04. NY Progress      */
      --s5: #64748b;
      /* 05. Need Assign      */
      --s6: #e05252;
      /* (tidak dipakai)      */
      --s7: #dc2626;
      /* (tidak dipakai)      */
    }

    html,
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: var(--surface);
      color: var(--text);
      min-height: 100vh;
      font-size: 13.5px;
    }

    /* ── PAGE ── */
    .page {
      padding: 28px 32px;
      display: flex;
      flex-direction: column;
      gap: 28px;
    }

    /* ── PAGE HEADER ── */
    .page-header {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 14px;
    }

    .page-header-left {
      display: flex;
      flex-direction: column;
      gap: 4px;
    }

    .page-title {
      font-size: 20px;
      font-weight: 800;
      color: var(--primary);
      letter-spacing: -.4px;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .page-title i {
      color: var(--accent);
      font-size: 22px;
    }

    .page-subtitle {
      font-size: 12.5px;
      color: var(--muted);
      font-weight: 500;
    }

    .page-header-right {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .btn-refresh {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 9px 18px;
      background: var(--accent);
      color: #fff;
      border: none;
      border-radius: 9px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      font-family: inherit;
      transition: all .15s;
      box-shadow: 0 2px 8px rgba(26, 188, 156, .25);
    }

    .btn-refresh:hover {
      background: var(--accent-dark);
      box-shadow: 0 4px 14px rgba(26, 188, 156, .35);
    }

    .btn-refresh:disabled {
      opacity: .6;
      cursor: not-allowed;
    }

    .btn-refresh i {
      font-size: 14px;
    }

    .btn-refresh.spinning i {
      animation: spin .7s linear infinite;
    }

    @keyframes spin {
      to {
        transform: rotate(360deg);
      }
    }

    /* ── KPI CARDS ── */
    .kpi-row {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
      gap: 14px;
    }

    .kpi-card {
      background: var(--white);
      border: 1.5px solid var(--border);
      border-radius: 14px;
      padding: 16px 18px;
      display: flex;
      flex-direction: column;
      gap: 6px;
      transition: box-shadow .15s;
    }

    .kpi-card:hover {
      box-shadow: 0 4px 16px rgba(47, 79, 111, .1);
    }

    .kpi-label {
      font-size: 11px;
      font-weight: 700;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: .6px;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .kpi-label .dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      flex-shrink: 0;
    }

    .kpi-value {
      font-size: 26px;
      font-weight: 800;
      color: var(--primary);
      letter-spacing: -.8px;
      line-height: 1;
    }

    .kpi-value.small {
      font-size: 20px;
    }

    .kpi-pct {
      font-size: 11.5px;
      font-weight: 600;
      color: var(--muted);
    }

    .kpi-sub-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 8px;
      margin-top: 12px;
      padding-top: 12px;
      border-top: 1px solid var(--border);
    }

    .kpi-sub-col {
      text-align: center;
    }

    .kpi-sub-col+.kpi-sub-col {
      border-left: 1px solid var(--border);
    }

    .kpi-sub-num {
      font-size: 15px;
      font-weight: 800;
      color: var(--primary);
      font-family: 'Courier New', monospace;
      line-height: 1;
    }

    .kpi-sub-lbl {
      font-size: 7.5px;
      font-weight: 600;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0;
      margin-top: 4px;
      white-space: normal;
      line-height: 1.25;
      word-break: break-word;
    }

    .kpi-sub-good .kpi-sub-num {
      color: var(--accent-dark);
    }

    .kpi-sub-bad .kpi-sub-num {
      color: var(--danger);
    }

    /* ── SECTION CARD ── */
    .section-card {
      background: var(--white);
      border: 1.5px solid var(--border);
      border-radius: 16px;
      overflow: hidden;
    }

    .section-head {
      padding: 18px 22px 14px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
    }

    .section-title {
      font-size: 14.5px;
      font-weight: 800;
      color: var(--text);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .section-title i {
      color: var(--accent);
      font-size: 15px;
    }

    .section-body {
      padding: 0;
      overflow-x: auto;
    }

    /* ── PIVOT TABLE ── */
    .pivot-wrap {
      overflow-x: auto;
      overflow-y: auto;
      max-height: 500px;
    }

    table.pivot {
      width: 100%;
      border-collapse: collapse;
      min-width: 500px;
    }

    table.pivot th,
    table.pivot td {
      padding: 10px 14px;
      text-align: center;
      font-size: 13px;
      white-space: nowrap;
      border-bottom: 1px solid var(--border);
      border-right: 1px solid var(--border);
    }

    table.pivot th:last-child,
    table.pivot td:last-child {
      border-right: none;
    }

    table.pivot thead th {
      background: var(--primary);
      color: #fff;
      font-weight: 700;
      font-size: 11.5px;
      text-transform: uppercase;
      letter-spacing: .5px;
      position: sticky;
      top: 0;
      z-index: 2;
    }

    table.pivot thead th:first-child {
      text-align: left;
      min-width: 220px;
    }

    table.pivot thead th.col-total {
      background: #3a6080;
    }

    table.pivot tbody tr:hover td {
      background: var(--accent-soft);
    }

    table.pivot tbody tr:hover td.col-status {
      background: #f0f9f6;
    }

    table.pivot tbody td:first-child {
      text-align: left;
      font-weight: 600;
      background: #fafcfe;
    }

    table.pivot .col-total {
      background: #f0f4f8 !important;
      font-weight: 700;
      color: var(--primary);
    }

    table.pivot tbody td.zero {
      color: #c5d3e0;
    }

    table.pivot tfoot td {
      background: #e8f0fe !important;
      font-weight: 800;
      color: var(--primary);
      font-size: 13.5px;
      border-top: 2px solid var(--border);
      border-bottom: none;
    }

    table.pivot tfoot td:first-child {
      text-align: left;
    }

    table.pivot .val-cell {
      font-family: 'Courier New', monospace;
      font-weight: 600;
    }

    table.pivot td.pv-click { cursor: pointer; transition: background .12s; }
    table.pivot td.pv-click:hover { background: rgba(26, 188, 156, .14); text-decoration: underline; }
    table.pivot td.pv-active { background: rgba(26, 188, 156, .25); box-shadow: inset 0 0 0 2px var(--accent); }

    /* Status pill in pivot */
    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      border-radius: 100px;
      font-size: 11.5px;
      font-weight: 700;
      white-space: nowrap;
    }

    .s-01 {
      background: #ede9fe;
      color: #6366f1;
    }

    .s-02 {
      background: var(--accent-soft);
      color: var(--accent-dark);
    }

    .s-03 {
      background: var(--warning-soft);
      color: #b45309;
    }

    .s-04 {
      background: var(--info-soft);
      color: #1d4ed8;
    }

    .s-05 {
      background: #f1f5f9;
      color: #475569;
    }

    .s-06 {
      background: var(--danger-soft);
      color: var(--danger);
    }

    .s-07 {
      background: #fee2e2;
      color: #b91c1c;
    }

    /* ── TOOLBAR ── */
    .toolbar {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      padding: 14px 22px;
      border-bottom: 1px solid var(--border);
      background: var(--surface);
    }

    .input-search {
      display: flex;
      align-items: center;
      gap: 8px;
      background: var(--white);
      border: 1.5px solid var(--border);
      border-radius: 9px;
      padding: 7px 12px;
      min-width: 200px;
      flex: 1;
      max-width: 320px;
      transition: border-color .15s;
    }

    .input-search:focus-within {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(26, 188, 156, .1);
    }

    .input-search i {
      color: var(--muted);
      font-size: 14px;
      flex-shrink: 0;
    }

    .input-search input {
      border: none;
      background: none;
      outline: none;
      font-family: inherit;
      font-size: 13px;
      color: var(--text);
      width: 100%;
    }

    .input-search input::placeholder {
      color: var(--muted);
    }

    .filter-select {
      appearance: none;
      background: var(--white) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%237a8fa6'/%3E%3C/svg%3E") no-repeat right 10px center;
      border: 1.5px solid var(--border);
      border-radius: 9px;
      padding: 7px 30px 7px 12px;
      font-size: 13px;
      font-family: inherit;
      color: var(--text);
      cursor: pointer;
      outline: none;
      transition: border-color .15s;
    }

    .filter-select:focus {
      border-color: var(--accent);
    }

    /* ── MULTI-SELECT VENDOR DROPDOWN ── */
    .ms-vendor-wrap {
      position: relative;
      display: inline-block;
      min-width: 200px;
    }

    .ms-trigger {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      border: 1.5px solid var(--border);
      border-radius: 9px;
      padding: 7px 12px;
      background: var(--white);
      font-size: 13px;
      font-family: inherit;
      color: var(--text);
      cursor: pointer;
      white-space: nowrap;
      transition: border-color .15s;
      user-select: none;
      min-height: 36px;
    }

    .ms-trigger:hover,
    .ms-trigger.open {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(26, 188, 156, .1);
    }

    .ms-trigger-label {
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 170px;
      color: var(--text);
    }

    .ms-trigger-label.placeholder {
      color: var(--muted);
    }

    .ms-trigger-arrow {
      color: var(--muted);
      font-size: 11px;
      flex-shrink: 0;
      transition: transform .2s;
    }

    .ms-trigger.open .ms-trigger-arrow {
      transform: rotate(180deg);
    }

    .ms-badge {
      background: var(--accent);
      color: #fff;
      border-radius: 100px;
      font-size: 10.5px;
      font-weight: 700;
      padding: 2px 7px;
      flex-shrink: 0;
    }

    .ms-dropdown {
      position: absolute;
      top: calc(100% + 6px);
      left: 0;
      min-width: 100%;
      max-width: 300px;
      background: var(--white);
      border: 1.5px solid var(--border);
      border-radius: 12px;
      box-shadow: 0 8px 28px rgba(47, 79, 111, .14);
      z-index: 999;
      overflow: hidden;
      display: none;
    }

    .ms-dropdown.open {
      display: block;
    }

    .ms-search-wrap {
      padding: 10px 12px 8px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: 7px;
    }

    .ms-search-wrap i {
      color: var(--muted);
      font-size: 13px;
    }

    .ms-search {
      border: none;
      outline: none;
      font-family: inherit;
      font-size: 13px;
      color: var(--text);
      width: 100%;
      background: none;
    }

    .ms-search::placeholder {
      color: var(--muted);
    }

    .ms-actions {
      display: flex;
      gap: 6px;
      padding: 8px 12px;
      border-bottom: 1px solid var(--border);
    }

    .ms-action-btn {
      font-size: 11.5px;
      font-weight: 600;
      font-family: inherit;
      padding: 3px 10px;
      border-radius: 6px;
      border: 1.5px solid var(--border);
      background: var(--white);
      color: var(--muted);
      cursor: pointer;
      transition: all .13s;
    }

    .ms-action-btn:hover {
      border-color: var(--accent);
      color: var(--accent);
      background: var(--accent-soft);
    }

    .ms-list {
      max-height: 220px;
      overflow-y: auto;
      padding: 6px 0;
    }

    .ms-item {
      display: flex;
      align-items: center;
      gap: 9px;
      padding: 7px 14px;
      cursor: pointer;
      font-size: 12.5px;
      color: var(--text);
      transition: background .1s;
    }

    .ms-item:hover {
      background: var(--surface);
    }

    .ms-item.checked {
      background: var(--accent-soft);
    }

    .ms-item input[type=checkbox] {
      accent-color: var(--accent);
      width: 14px;
      height: 14px;
      flex-shrink: 0;
      cursor: pointer;
    }

    .ms-item label {
      cursor: pointer;
      flex: 1;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .ms-empty {
      padding: 18px 14px;
      text-align: center;
      color: var(--muted);
      font-size: 12.5px;
    }

    /* Pivot filter bar */
    .pivot-filter-bar {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      padding: 12px 22px;
      border-bottom: 1px solid var(--border);
      background: var(--surface);
    }

    /* Plan Survey dropdown */
    .plan-select-wrap {
      position: relative;
      display: inline-block;
      min-width: 180px;
    }

    .plan-select-wrap select {
      appearance: none;
      -webkit-appearance: none;
      background: var(--white) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%237a8fa6'/%3E%3C/svg%3E") no-repeat right 10px center;
      border: 1.5px solid var(--border);
      border-radius: 9px;
      padding: 7px 30px 7px 12px;
      font-size: 13px;
      font-family: inherit;
      color: var(--text);
      cursor: pointer;
      outline: none;
      transition: border-color .15s;
      width: 100%;
    }

    .plan-select-wrap select:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(26, 188, 156, .1);
    }

    .plan-select-wrap select.active {
      border-color: var(--accent);
      color: var(--accent-dark);
      font-weight: 600;
      background-color: var(--accent-soft);
    }

    /* ── PLAN SURVEY CALENDAR MULTI-SELECT ── */
    .plan-cal-wrap {
      position: relative;
      display: inline-block;
      min-width: 200px;
    }

    .plan-cal-dropdown {
      position: absolute;
      top: calc(100% + 6px);
      left: 0;
      width: 280px;
      background: var(--white);
      border: 1.5px solid var(--border);
      border-radius: 12px;
      box-shadow: 0 8px 28px rgba(47, 79, 111, .14);
      z-index: 999;
      overflow: hidden;
      display: none;
      padding: 12px;
    }

    .plan-cal-dropdown.open {
      display: block;
    }

    .plan-cal-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 8px;
    }

    .plan-cal-nav {
      width: 26px;
      height: 26px;
      border-radius: 7px;
      border: 1.5px solid var(--border);
      background: var(--white);
      color: var(--muted);
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      transition: all .13s;
      font-family: inherit;
    }

    .plan-cal-nav:hover {
      border-color: var(--accent);
      color: var(--accent);
      background: var(--accent-soft);
    }

    .plan-cal-month {
      font-size: 13px;
      font-weight: 700;
      color: var(--primary);
    }

    .plan-cal-weekdays {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      text-align: center;
      font-size: 10.5px;
      font-weight: 700;
      color: var(--muted);
      margin-bottom: 4px;
    }

    .plan-cal-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 3px;
    }

    .plan-cal-day {
      position: relative;
      aspect-ratio: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 600;
      color: var(--text);
      cursor: default;
      background: transparent;
    }

    .plan-cal-day.empty {
      visibility: hidden;
    }

    .plan-cal-day.has-data {
      cursor: pointer;
      color: var(--primary);
      background: var(--surface);
      transition: background .12s, color .12s;
    }

    .plan-cal-day.has-data:hover {
      background: var(--accent-soft);
      color: var(--accent-dark);
    }

    .plan-cal-day.has-data::after {
      content: '';
      position: absolute;
      bottom: 3px;
      width: 4px;
      height: 4px;
      border-radius: 50%;
      background: var(--accent);
    }

    .plan-cal-day.selected {
      background: var(--accent);
      color: #fff;
    }

    .plan-cal-day.selected::after {
      background: #fff;
    }

    .plan-cal-day.no-data {
      color: #c5d3e0;
      cursor: not-allowed;
    }

    .plan-cal-footer {
      display: flex;
      gap: 6px;
      margin-top: 10px;
      padding-top: 10px;
      border-top: 1px solid var(--border);
    }

    .plan-cal-footer .ms-action-btn {
      flex: 1;
    }

    .toolbar-right {
      margin-left: auto;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .count-badge {
      font-size: 12px;
      font-weight: 700;
      color: var(--accent-dark);
      background: var(--accent-soft);
      border: 1px solid rgba(26, 188, 156, .2);
      border-radius: 100px;
      padding: 4px 12px;
    }

    /* ── DATE RANGE FILTER ── */
    .date-range-wrap {
      display: flex;
      align-items: center;
      gap: 7px;
      background: var(--white);
      border: 1.5px solid var(--border);
      border-radius: 9px;
      padding: 6px 12px;
      transition: border-color .15s;
    }

    .date-range-wrap:focus-within {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(26, 188, 156, .1);
    }

    .date-range-wrap i {
      color: var(--accent-dark);
      font-size: 13px;
      flex-shrink: 0;
    }

    .date-range-label {
      font-size: 12px;
      font-weight: 700;
      color: var(--muted);
      white-space: nowrap;
    }

    .date-input {
      border: none;
      outline: none;
      font-family: inherit;
      font-size: 12.5px;
      color: var(--text);
      background: none;
      cursor: pointer;
      width: 130px;
    }

    .date-input::-webkit-calendar-picker-indicator {
      opacity: .5;
      cursor: pointer;
    }

    .date-sep {
      font-size: 12px;
      color: var(--muted);
      font-weight: 600;
    }

    .btn-toolbar {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      border: 1.5px solid var(--border);
      border-radius: 9px;
      background: var(--white);
      color: var(--muted);
      font-family: inherit;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: all .15s;
    }

    .btn-toolbar:hover {
      border-color: var(--danger);
      color: var(--danger);
      background: var(--danger-soft);
    }

    /* ── DETAIL TABLE ── */
    .detail-wrap {
      overflow-x: auto;
      overflow-y: auto;
      max-height: 580px;
    }

    table.detail {
      width: 100%;
      border-collapse: collapse;
      min-width: 800px;
    }

    table.detail thead th {
      background: var(--primary);
      color: #fff;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      padding: 11px 14px;
      text-align: left;
      white-space: nowrap;
      position: sticky;
      top: 0;
      z-index: 2;
      border-right: 1px solid rgba(255, 255, 255, .1);
    }

    table.detail thead th:last-child {
      border-right: none;
    }

    table.detail thead th.sortable {
      cursor: pointer;
      user-select: none;
    }

    table.detail thead th.sortable:hover {
      background: #3a6080;
    }

    table.detail thead th .sort-icon {
      margin-left: 4px;
      opacity: .5;
      font-size: 10px;
    }

    table.detail thead th.sorted .sort-icon {
      opacity: 1;
    }

    table.detail tbody tr {
      border-bottom: 1px solid #f0f4f8;
      transition: background .1s;
    }

    table.detail tbody tr:last-child {
      border-bottom: none;
    }

    table.detail tbody tr:hover {
      background: var(--surface);
    }

    table.detail tbody td {
      padding: 10px 14px;
      font-size: 12.5px;
      white-space: nowrap;
      color: var(--text);
    }

    table.detail tbody td.center {
      text-align: center;
    }

    table.detail tbody td.muted {
      color: var(--muted);
      font-size: 12px;
    }

    table.detail tbody td.mono {
      font-family: 'Courier New', monospace;
      font-size: 12px;
      color: var(--primary);
    }

    /* ── EMPTY / LOADING STATES ── */
    .state-box {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 10px;
      padding: 60px 20px;
      color: var(--muted);
      text-align: center;
    }

    .state-box i {
      font-size: 38px;
      opacity: .35;
    }

    .state-box p {
      font-size: 13.5px;
      font-weight: 600;
    }

    .state-box small {
      font-size: 12px;
      opacity: .7;
    }

    .spinner {
      display: inline-block;
      width: 28px;
      height: 28px;
      border: 3px solid var(--border);
      border-top-color: var(--accent);
      border-radius: 50%;
      animation: spin .7s linear infinite;
    }

    /* ── PAGINATION ── */
    .pagination {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 22px;
      border-top: 1px solid var(--border);
      flex-wrap: wrap;
      gap: 8px;
      background: #fafcfe;
    }

    .pagination-info {
      font-size: 12.5px;
      color: var(--muted);
      font-weight: 500;
    }

    .page-btns {
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .page-btn {
      width: 30px;
      height: 30px;
      border-radius: 7px;
      border: 1.5px solid var(--border);
      background: var(--white);
      color: var(--text);
      font-size: 12.5px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all .13s;
      font-family: inherit;
    }

    .page-btn:hover {
      border-color: var(--accent);
      color: var(--accent);
    }

    .page-btn.active {
      background: var(--accent);
      border-color: var(--accent);
      color: #fff;
    }

    .page-btn:disabled {
      opacity: .4;
      cursor: not-allowed;
    }

    /* ── TOAST ── */
    .toast {
      position: fixed;
      bottom: 24px;
      right: 24px;
      background: var(--primary);
      color: #fff;
      padding: 12px 18px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, .18);
      opacity: 0;
      transform: translateY(12px);
      transition: opacity .2s, transform .2s;
      pointer-events: none;
      z-index: 9999;
    }

    .toast.show {
      opacity: 1;
      transform: none;
    }

    .toast.error {
      background: var(--danger);
    }

    /* ── CLICKABLE CELL BADGE ── */
    .cell-btn {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 3px 10px;
      border-radius: 100px;
      font-size: 11.5px;
      font-weight: 700;
      cursor: pointer;
      border: 1.5px solid;
      transition: all .13s;
      white-space: nowrap;
      font-family: inherit;
      background: none;
    }

    .cell-btn.fat {
      color: #6366f1;
      border-color: #c7d2fe;
      background: #ede9fe;
    }

    .cell-btn.fat:hover {
      background: #6366f1;
      color: #fff;
    }

    /* Closure: semua detail sudah di-approve/reject → hijau */
    .cell-btn.done {
      color: #15803d;
      border-color: #86efac;
      background: #dcfce7;
    }

    .cell-btn.done:hover {
      background: #16a34a;
      color: #fff;
    }

    /* Closure: masih ada detail yang belum di-approve/reject → kuning */
    .cell-btn.pending {
      color: #a16207;
      border-color: #fde047;
      background: #fef9c3;
    }

    .cell-btn.pending:hover {
      background: #eab308;
      color: #fff;
    }

    .cell-btn.img {
      color: var(--accent-dark);
      border-color: rgba(26, 188, 156, .3);
      background: var(--accent-soft);
    }

    .cell-btn.img:hover {
      background: var(--accent);
      color: #fff;
    }

    .cell-btn.none {
      color: var(--muted);
      border-color: var(--border);
      background: #f8fafc;
      cursor: default;
    }

    /* ── KOLOM ASSIGN (khusus PM Closure) ── */
    .assign-actions {
      display: flex;
      flex-direction: column;
      gap: 4px;
      align-items: stretch;
      min-width: 96px;
    }

    .cell-btn.assign-vendor {
      color: #4338ca;
      border-color: #c7d2fe;
      background: #eef2ff;
      justify-content: center;
    }

    .cell-btn.assign-vendor:hover {
      background: #4338ca;
      color: #fff;
    }

    .cell-btn.assign-ticket {
      color: #0f766e;
      border-color: #99f6e4;
      background: #f0fdfa;
      justify-content: center;
    }

    .cell-btn.assign-ticket:hover {
      background: #0d9488;
      color: #fff;
    }

    .cell-btn.assign-noneed {
      color: #a16207;
      border-color: #fde047;
      background: #fef9c3;
      justify-content: center;
    }

    .cell-btn.assign-noneed:hover {
      background: #ca8a04;
      color: #fff;
    }

    .cell-btn.assign-reject {
      color: #b91c1c;
      border-color: #fca5a5;
      background: #fee2e2;
      justify-content: center;
    }

    .cell-btn.assign-reject:hover {
      background: #dc2626;
      color: #fff;
    }

    /* Tombol Change Status (kolom Status: 04. NY Progress <-> 06. No Need) */
    .status-cell {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      white-space: nowrap;
    }

    .cell-btn.status-toggle {
      padding: 2px 8px;
      font-size: 11px;
      color: #475569;
      border-color: #cbd5e1;
      background: #f8fafc;
    }

    .cell-btn.status-toggle:hover {
      background: #6366f1;
      border-color: #6366f1;
      color: #fff;
    }

    .cell-btn.status-toggle:disabled {
      opacity: .55;
      cursor: not-allowed;
    }

    .assign-badge.no-need {
      background: #fef9c3;
      color: #a16207;
      border-color: #fde047;
    }

    .assign-badge.rejected {
      background: #fee2e2;
      color: #b91c1c;
      border-color: #fca5a5;
    }

    /* Hasil assign (semua akses): badge tipe + tombol info */
    .assign-result {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      justify-content: center;
      flex-wrap: nowrap;
    }

    .assign-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 10.5px;
      font-weight: 800;
      white-space: nowrap;
      border: 1.5px solid transparent;
    }

    .assign-badge.vendor {
      background: #eef2ff;
      color: #4338ca;
      border-color: #c7d2fe;
    }

    .assign-badge.ticket {
      background: #f0fdfa;
      color: #0f766e;
      border-color: #99f6e4;
    }

    .assign-badge.rollbacked {
      background: #dbeafe;
      color: #1d4ed8;
      border-color: #93c5fd;
    }

    .assign-badge.rb-rejected {
      background: #fee2e2;
      color: #b91c1c;
      border-color: #fca5a5;
    }

    .assign-badge.requested {
      background: #fef9c3;
      color: #a16207;
      border-color: #fde047;
    }

    .assign-info {
      width: 18px;
      height: 18px;
      border-radius: 50%;
      border: 1.5px solid var(--border);
      background: #f8fafc;
      color: var(--muted);
      font-size: 10px;
      font-weight: 800;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: help;
      padding: 0;
      line-height: 1;
    }

    .assign-info:hover {
      background: var(--primary);
      border-color: var(--primary);
      color: #fff;
    }

    /* Kolom Roll Back: ikon berjejer, detail muncul saat di-klik */
    .rb-cell {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 5px;
    }

    .rb-icons {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      flex-wrap: nowrap;
    }

    .rb-ico {
      width: 28px;
      height: 28px;
      border-radius: 8px;
      border: 1.5px solid transparent;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 14px;
      line-height: 1;
      padding: 0;
      cursor: pointer;
      transition: all .13s;
    }

    .rb-ico.hist {
      background: #dbeafe;
      color: #1d4ed8;
      border-color: #93c5fd;
    }

    .rb-ico.hist-rej {
      background: #fee2e2;
      color: #b91c1c;
      border-color: #fca5a5;
    }

    .rb-ico.wait {
      background: #fef9c3;
      color: #a16207;
      border-color: #fde047;
    }

    .rb-ico.req {
      background: #ffedd5;
      color: #c2410c;
      border-color: #fdba74;
    }

    .rb-ico.req:hover {
      background: #ea580c;
      color: #fff;
    }

    .rb-ico.appr {
      background: #ede9fe;
      color: #6d28d9;
      border-color: #c4b5fd;
    }

    .rb-ico:hover {
      filter: brightness(.95);
      transform: translateY(-1px);
    }

    .rb-ico.appr:hover {
      background: #7c3aed;
      color: #fff;
    }

    .assign-pop {
      position: fixed;
      z-index: 12000;
      background: #0f172a;
      color: #e2e8f0;
      border-radius: 10px;
      padding: 8px 11px;
      font-size: 11.5px;
      line-height: 1.5;
      box-shadow: 0 12px 30px rgba(0, 0, 0, .28);
      pointer-events: none;
      max-width: 260px;
    }

    .assign-pop strong {
      color: #fff;
    }

    .assign-summary {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px 14px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 10px 12px;
      margin-top: 8px;
    }

    .assign-summary>div {
      display: flex;
      flex-direction: column;
      gap: 2px;
      min-width: 0;
    }

    .assign-summary span {
      font-size: 10.5px;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: .03em;
    }

    .assign-summary strong {
      font-size: 12.5px;
      color: var(--text);
      word-break: break-word;
    }

    .btn-act.assign-ticket-confirm {
      color: #0f766e;
      border-color: #99f6e4;
      background: #f0fdfa;
    }

    .btn-act.assign-ticket-confirm:hover:not(:disabled) {
      background: #0d9488;
      color: #fff;
    }

    .cell-text-wrap {
      max-width: 180px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      display: inline-block;
      vertical-align: middle;
      font-size: 12.5px;
      color: var(--text);
    }

    /* ── MODAL OVERLAY ── */
    .modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(15, 25, 40, .55);
      backdrop-filter: blur(3px);
      z-index: 10000;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      opacity: 0;
      transition: opacity .2s;
      pointer-events: none;
    }

    .modal-overlay.open {
      opacity: 1;
      pointer-events: all;
    }

    .modal-box {
      background: var(--white);
      border-radius: 18px;
      box-shadow: 0 20px 60px rgba(0, 0, 0, .22);
      width: 100%;
      max-width: 760px;
      max-height: 88vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      transform: translateY(16px) scale(.98);
      transition: transform .2s;
    }

    .modal-overlay.open .modal-box {
      transform: none;
    }

    .modal-header {
      padding: 18px 24px 14px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-shrink: 0;
    }

    .modal-title {
      font-size: 15px;
      font-weight: 800;
      color: var(--primary);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .modal-title i {
      color: var(--accent);
    }

    .modal-subtitle {
      font-size: 12px;
      color: var(--muted);
      font-weight: 500;
      margin-top: 2px;
    }

    .modal-close {
      width: 32px;
      height: 32px;
      border-radius: 8px;
      border: 1.5px solid var(--border);
      background: var(--white);
      color: var(--muted);
      font-size: 16px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all .13s;
      flex-shrink: 0;
    }

    .modal-close:hover {
      border-color: var(--danger);
      color: var(--danger);
      background: var(--danger-soft);
    }

    .modal-body {
      padding: 20px 24px;
      overflow-y: auto;
      flex: 1;
    }

    /* FAT modal */
    .fat-list {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .fat-tag {
      padding: 5px 14px;
      border-radius: 100px;
      background: #ede9fe;
      color: #6366f1;
      font-size: 12.5px;
      font-weight: 700;
      border: 1.5px solid #c7d2fe;
      font-family: 'Courier New', monospace;
    }

    .fat-empty {
      color: var(--muted);
      font-size: 13px;
      text-align: center;
      padding: 20px;
    }

    /* FAT table inside modal */
    table.fat-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 12.5px;
    }

    table.fat-table thead th {
      background: var(--primary);
      color: #fff;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      padding: 9px 14px;
      text-align: left;
    }

    table.fat-table thead th:last-child {
      text-align: center;
    }

    table.fat-table tbody tr {
      border-bottom: 1px solid #f0f4f8;
      transition: background .1s;
    }

    table.fat-table tbody tr:last-child {
      border-bottom: none;
    }

    table.fat-table tbody tr:hover {
      background: var(--surface);
    }

    table.fat-table tbody td {
      padding: 8px 14px;
    }

    table.fat-table tbody td.fat-id-cell {
      font-family: 'Courier New', monospace;
      font-weight: 700;
      color: #6366f1;
    }

    table.fat-table tbody td.hp-cell {
      text-align: center;
      font-family: 'Courier New', monospace;
      font-size: 12px;
      color: var(--primary);
    }

    table.fat-table tbody td.hp-empty {
      text-align: center;
      color: var(--muted);
      font-style: italic;
      font-size: 12px;
    }

    /* Permit status pill in detail table */
    .permit-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 12px;
      border-radius: 100px;
      font-size: 11.5px;
      font-weight: 700;
      white-space: nowrap;
    }

    .permit-pill.clear {
      background: var(--accent-soft);
      color: var(--accent-dark);
    }

    .permit-pill.notclear {
      background: #fee2e2;
      color: #b91c1c;
    }

    .permit-pill.none {
      background: #f1f5f9;
      color: var(--muted);
    }

    /* Permit detail button */
    .cell-btn.permit {
      color: #b45309;
      border-color: #fcd34d;
      background: var(--warning-soft);
    }

    .cell-btn.permit:hover {
      background: var(--warning);
      color: #fff;
    }

    /* Permit modal */
    .permit-grid {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }

    .permit-field {
      display: flex;
      flex-direction: column;
      gap: 5px;
    }

    .permit-field-label {
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: .6px;
      color: var(--muted);
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .permit-field-label i {
      font-size: 13px;
    }

    .permit-field-value {
      font-size: 13px;
      color: var(--text);
      font-weight: 600;
      line-height: 1.45;
      word-break: break-word;
    }

    .permit-field-value.empty {
      color: var(--muted);
      font-weight: 500;
      font-style: italic;
    }

    .permit-ktp-thumb {
      width: 100%;
      max-width: 260px;
      border-radius: 10px;
      border: 1.5px solid var(--border);
      aspect-ratio: 4/3;
      object-fit: cover;
      cursor: pointer;
      transition: border-color .13s, box-shadow .13s;
      background: var(--surface);
      display: block;
    }

    .permit-ktp-thumb:hover {
      border-color: var(--accent);
      box-shadow: 0 4px 14px rgba(26, 188, 156, .18);
    }

    /* Image modal */
    .img-section {
      margin-bottom: 20px;
    }

    .img-section:last-child {
      margin-bottom: 0;
    }

    .img-section-title {
      font-size: 11.5px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: .6px;
      color: var(--muted);
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .img-section-title i {
      font-size: 13px;
    }

    .img-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 10px;
    }

    .img-thumb-wrap {
      border-radius: 10px;
      overflow: hidden;
      border: 1.5px solid var(--border);
      aspect-ratio: 4/3;
      background: var(--surface);
      cursor: pointer;
      position: relative;
      transition: border-color .13s, box-shadow .13s;
    }

    .img-thumb-wrap:hover {
      border-color: var(--accent);
      box-shadow: 0 4px 14px rgba(26, 188, 156, .18);
    }

    .img-thumb-wrap img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .img-thumb-wrap .img-overlay {
      position: absolute;
      inset: 0;
      background: rgba(0, 0, 0, .35);
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      transition: opacity .15s;
      color: #fff;
      font-size: 22px;
    }

    .img-thumb-wrap:hover .img-overlay {
      opacity: 1;
    }

    .img-empty {
      font-size: 12.5px;
      color: var(--muted);
      font-style: italic;
      padding: 4px 0;
    }

    /* Lightbox */
    .lightbox {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .92);
      z-index: 11000;
      display: flex;
      align-items: center;
      justify-content: center;
      opacity: 0;
      transition: opacity .2s;
      pointer-events: none;
    }

    .lightbox.open {
      opacity: 1;
      pointer-events: all;
    }

    .lightbox img {
      max-width: 92vw;
      max-height: 88vh;
      border-radius: 10px;
      box-shadow: 0 8px 40px rgba(0, 0, 0, .5);
      object-fit: contain;
    }

    .lightbox-close {
      position: absolute;
      top: 18px;
      right: 22px;
      width: 38px;
      height: 38px;
      border-radius: 10px;
      background: rgba(255, 255, 255, .12);
      border: 1.5px solid rgba(255, 255, 255, .2);
      color: #fff;
      font-size: 18px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background .13s;
    }

    .lightbox-close:hover {
      background: var(--danger);
      border-color: var(--danger);
    }

    /* ══════════════════════════════════════════
       MOBILE RESPONSIVE (≤ 768px)
    ══════════════════════════════════════════ */
    @media (max-width: 768px) {
      .page {
        padding: 14px 12px;
        gap: 14px;
      }

      /* HEADER */
      .page-header {
        flex-direction: column;
        gap: 10px;
      }

      .page-header-right {
        width: 100%;
      }

      .btn-refresh {
        width: 100%;
        justify-content: center;
        padding: 10px 18px;
      }

      /* KPI */
      .kpi-row {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
      }

      .kpi-value {
        font-size: 22px;
      }

      .kpi-value.small {
        font-size: 18px;
      }

      .kpi-card {
        padding: 12px 14px;
      }

      /* SECTION HEAD */
      .section-head {
        padding: 12px 14px 10px;
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
      }

      /* PIVOT FILTER BAR */
      .pivot-filter-bar {
        padding: 10px 12px;
        gap: 8px;
        flex-direction: column;
        align-items: stretch;
      }

      .pivot-filter-bar>span {
        display: none;
      }

      .ms-vendor-wrap {
        min-width: 0;
        width: 100%;
      }

      .ms-trigger {
        width: 100%;
        min-height: 40px;
      }

      .plan-select-wrap {
        width: 100%;
        min-width: 0;
      }

      .plan-select-wrap select {
        width: 100%;
        min-height: 40px;
        font-size: 13.5px;
      }

      .plan-cal-wrap {
        width: 100%;
        min-width: 0;
      }

      .plan-cal-wrap .ms-trigger {
        width: 100%;
        min-height: 40px;
      }

      .plan-cal-dropdown {
        width: 100%;
        max-width: 100%;
        left: 0;
        right: 0;
      }

      .pivot-filter-bar .btn-toolbar {
        width: 100%;
        justify-content: center;
      }

      /* PIVOT TABLE */
      .pivot-wrap {
        max-height: 300px;
      }

      table.pivot th,
      table.pivot td {
        padding: 8px 10px;
        font-size: 11.5px;
      }

      table.pivot thead th:first-child {
        min-width: 140px;
      }

      .status-pill {
        font-size: 10.5px;
        padding: 3px 8px;
        gap: 4px;
      }

      /* TOOLBAR detail */
      .toolbar {
        padding: 10px 12px;
        gap: 8px;
        flex-direction: column;
        align-items: stretch;
      }

      .input-search {
        max-width: 100%;
        width: 100%;
      }

      .filter-select {
        width: 100%;
        min-height: 40px;
        font-size: 13.5px;
      }

      .toolbar>.ms-vendor-wrap {
        width: 100%;
        min-width: 0;
      }

      .toolbar-right {
        margin-left: 0;
        width: 100%;
        justify-content: space-between;
      }

      /* DETAIL TABLE — hide less-essential columns */
      .detail-wrap {
        max-height: 460px;
      }

      table.detail thead th,
      table.detail tbody td {
        padding: 8px 10px;
        font-size: 11.5px;
      }

      /* Hide: Actual Finish(13), Assign(14), Roll Back(15) */
      table.detail thead th:nth-child(13),
      table.detail tbody td:nth-child(13),
      table.detail thead th:nth-child(14),
      table.detail tbody td:nth-child(14),
      table.detail thead th:nth-child(15),
      table.detail tbody td:nth-child(15),
      table.detail thead th:nth-child(17),
      table.detail tbody td:nth-child(17),
      table.detail thead th:nth-child(18),
      table.detail tbody td:nth-child(18) {
        display: none;
      }

      /* Kolom Assign tampil untuk semua akses */
      table.detail thead th.assign-col,
      table.detail tbody td.assign-col,
      table.detail thead th.rollback-col,
      table.detail tbody td.rollback-col {
        display: table-cell;
      }

      /* MODAL */
      .modal-box {
        border-radius: 14px;
        max-height: 92vh;
      }

      .modal-header {
        padding: 14px 16px 12px;
      }

      .modal-body {
        padding: 14px 16px;
      }

      .img-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
      }

      /* MS DROPDOWN */
      .ms-dropdown {
        max-width: 100%;
        left: 0;
        right: 0;
      }

      /* PAGINATION */
      .pagination {
        padding: 10px 12px;
      }

      .pagination-info {
        font-size: 11.5px;
      }

      .page-btn {
        width: 28px;
        height: 28px;
        font-size: 11.5px;
      }

      /* TOAST */
      .toast {
        bottom: 14px;
        right: 12px;
        left: 12px;
        font-size: 12.5px;
      }
    }

    /* Extra small (≤ 480px) */
    @media (max-width: 480px) {
      .page {
        padding: 10px;
        gap: 12px;
      }

      .kpi-row {
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
      }

      .kpi-card {
        padding: 10px 12px;
      }

      .kpi-value {
        font-size: 20px;
      }

      .kpi-label {
        font-size: 10px;
      }

      .page-title {
        font-size: 17px;
      }

      /* Also hide: City(6), Approval By(12) */
      table.detail thead th:nth-child(6),
      table.detail tbody td:nth-child(6),
      table.detail thead th:nth-child(12),
      table.detail tbody td:nth-child(12) {
        display: none;
      }

      .cell-btn {
        font-size: 10.5px;
        padding: 2px 8px;
      }

      .status-pill {
        font-size: 10px;
        padding: 2px 7px;
      }
    }

    /* ── CLOSURE DETAIL MODAL ── */
    .modal-box.wide {
      max-width: 1180px;
    }

    table.closure-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 12.5px;
    }

    table.closure-table thead th {
      background: var(--primary);
      color: #fff;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .5px;
      padding: 9px 12px;
      text-align: left;
      white-space: nowrap;
    }

    table.closure-table tbody tr {
      border-bottom: 1px solid #f0f4f8;
    }

    table.closure-table tbody tr:hover {
      background: var(--surface);
    }

    table.closure-table tbody td {
      padding: 8px 12px;
      vertical-align: middle;
      text-align: center;
    }

    /* semua isi popup closure rata tengah */
    table.closure-table thead th {
      text-align: center;
    }

    .closure-table .loc-cell,
    .closure-table .act-btns {
      justify-content: center;
    }

    .closure-table .act-remark,
    .closure-table .act-textarea {
      margin-left: auto;
      margin-right: auto;
    }

    .closure-table .mono {
      font-family: 'Courier New', monospace;
      font-weight: 700;
      color: #6366f1;
    }

    .loc-cell {
      display: flex;
      align-items: center;
      gap: 6px;
      white-space: nowrap;
    }

    .loc-cell .coord {
      font-family: 'Courier New', monospace;
      font-size: 12px;
    }

    .loc-btn {
      width: 26px;
      height: 26px;
      border-radius: 8px;
      border: 1.5px solid rgba(26, 188, 156, .3);
      background: var(--accent-soft);
      color: var(--accent-dark);
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      font-size: 13px;
      transition: all .13s;
    }

    .loc-btn:hover {
      background: var(--accent);
      color: #fff;
    }

    .closure-footer {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-top: 16px;
    }

    .btn-map {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 9px 18px;
      border-radius: 10px;
      border: none;
      background: var(--accent);
      color: #fff;
      font-family: inherit;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      transition: background .13s;
    }

    .btn-map.btn-xlsx {
      background: #16a34a;
    }

    .btn-map.btn-xlsx:hover {
      background: #15803d;
    }

    .btn-map:hover {
      background: var(--accent-dark);
    }

    .btn-map:disabled {
      background: #cbd5e1;
      cursor: not-allowed;
    }

    .map-info {
      font-size: 12.5px;
      color: var(--muted);
    }

    #closure-map-wrap {
      display: none;
      margin-top: 14px;
    }

    #closure-map {
      height: 420px;
      border-radius: 12px;
      border: 1.5px solid var(--border);
      position: relative;
      z-index: 0;
    }

    .map-pin {
      background: var(--primary);
      color: #fff;
      width: 26px;
      height: 26px;
      border-radius: 50%;
      border: 2px solid #fff;
      box-shadow: 0 2px 6px rgba(0, 0, 0, .35);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      font-weight: 800;
    }

    .btn-act {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 4px 11px;
      border-radius: 8px;
      border: 1.5px solid;
      font-family: inherit;
      font-size: 11.5px;
      font-weight: 700;
      cursor: pointer;
      transition: all .13s;
      background: none;
    }

    .btn-act.approve {
      color: #15803d;
      border-color: #86efac;
      background: #dcfce7;
    }

    .btn-act.approve:hover:not(:disabled) {
      background: #16a34a;
      color: #fff;
    }

    .btn-act.reject {
      color: #b91c1c;
      border-color: #fca5a5;
      background: #fee2e2;
    }

    .btn-act.reject:hover:not(:disabled) {
      background: #dc2626;
      color: #fff;
    }

    .btn-act.rollback {
      color: #7c2d12;
      border-color: #fdba74;
      background: #ffedd5;
    }

    .btn-act.rollback:hover:not(:disabled) {
      background: #ea580c;
      color: #fff;
    }

    .btn-act.rb-requested {
      color: #6d28d9;
      border-color: #c4b5fd;
      background: #ede9fe;
    }

    .btn-act.rb-requested:hover:not(:disabled) {
      background: #7c3aed;
      color: #fff;
    }

    /* Approval request roll back (PM Closure) */
    .rb-req-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 8px 18px;
      align-items: center;
      margin-bottom: 12px;
      font-size: 12.5px;
      color: var(--muted);
    }

    .rb-req-meta strong {
      color: var(--text);
    }

    .rb-req-remark {
      white-space: pre-wrap;
      word-break: break-word;
      background: #f8fafc;
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 10px 12px;
      font-size: 13px;
      line-height: 1.55;
    }

    .rb-req-note {
      margin: 12px 0 0;
      font-size: 12px;
      color: var(--muted);
      line-height: 1.5;
    }

    .btn-act.cancel {
      color: var(--muted);
      border-color: var(--border);
      background: #f8fafc;
    }

    /* Lock status di closure detail modal */
    .lock-cell {
      min-width: 150px;
    }

    /* Kolom Roll Back di popup closure (PM Closure) */
    .rollback-cell {
      min-width: 150px;
    }

    .rollback-cell .act-btns {
      margin-top: 4px;
    }

    /* Vendor (Closure) — pilihan request roll back */
    .rb-choice {
      display: flex;
      gap: 12px;
      align-items: flex-start;
      padding: 13px 15px;
      border: 1.5px solid var(--border);
      border-radius: 12px;
      background: #fff;
      cursor: pointer;
      transition: all .13s;
      margin-bottom: 10px;
    }

    .rb-choice:hover {
      border-color: var(--accent);
      background: var(--accent-soft);
    }

    .rb-choice i {
      font-size: 20px;
      color: var(--accent-dark);
      line-height: 1.1;
    }

    .rb-choice strong {
      display: block;
      font-size: 13.5px;
      margin-bottom: 2px;
    }

    .rb-choice-desc {
      font-size: 12px;
      color: var(--muted);
      line-height: 1.45;
    }

    /* Tombol submit di popup Edit Existing Closure (Vendor Closure) */
    .closure-edit-actions {
      display: none;
      justify-content: flex-end;
      gap: 8px;
      margin-top: 14px;
    }

    .closure-edit-actions.show {
      display: flex;
    }

    table.closure-table tbody tr.row-selected {
      background: var(--accent-soft);
    }

    .edit-remark-cell {
      min-width: 220px;
    }

    .edit-remark-cell .act-textarea {
      width: 100%;
      min-height: 54px;
    }

    .closure-check {
      width: 16px;
      height: 16px;
      cursor: pointer;
      accent-color: var(--accent-dark);
    }

    .lock-badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 3px 10px;
      border-radius: 100px;
      font-size: 11px;
      font-weight: 700;
      white-space: nowrap;
    }

    .lock-badge.locked {
      color: #475569;
      background: #f1f5f9;
    }

    .lock-badge.requested {
      color: #b91c1c;
      background: #fee2e2;
    }

    .lock-badge.unlock {
      color: #15803d;
      background: #dcfce7;
    }

    .lock-cell .act-remark {
      margin-top: 4px;
    }

    .lock-cell .act-btns {
      margin-top: 4px;
    }

    .btn-act:disabled {
      opacity: .45;
      cursor: not-allowed;
    }

    .act-cell {
      min-width: 190px;
    }

    .act-btns {
      display: flex;
      gap: 6px;
      flex-wrap: wrap;
    }

    .act-badge {
      display: inline-block;
      font-size: 11px;
      font-weight: 700;
      padding: 2px 9px;
      border-radius: 100px;
      margin-bottom: 6px;
    }

    .act-badge.ok {
      background: #dcfce7;
      color: #15803d;
    }

    .act-badge.no {
      background: #fee2e2;
      color: #b91c1c;
    }

    .act-remark {
      font-size: 11.5px;
      color: var(--muted);
      margin-bottom: 6px;
      max-width: 220px;
      white-space: normal;
    }

    .act-textarea {
      width: 100%;
      min-width: 200px;
      min-height: 58px;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      padding: 6px 8px;
      font-family: inherit;
      font-size: 12px;
      resize: vertical;
      margin-bottom: 6px;
    }

    .act-textarea:focus {
      outline: none;
      border-color: var(--accent);
    }

    .table-scroll {
      overflow-x: auto;
    }
  </style>
</head>

<body>

  <div class="page">

    <!-- ── PAGE HEADER ── -->
    <div class="page-header">
      <div class="page-header-left">
        <div class="page-title"><i class="bi bi-map"></i> Closure SPL-FO2</div>
        <div class="page-subtitle">Status Overview — Pivot &amp; Detail</div>
      </div>
      <div class="page-header-right">
        <button class="btn-refresh" id="btn-refresh" onclick="fetchData()">
          <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
      </div>
    </div>

    <!-- ── PIVOT CARD ── -->
    <div class="section-card">
      <div class="section-head">
        <div class="section-title"><i class="bi bi-bar-chart-fill"></i> Status Overview</div>
        <span id="pivot-count" class="count-badge">—</span>
      </div>
      <!-- Pivot filter bar (disembunyikan untuk Vendor (Closure): data sudah discope vendor) -->
      <?php if (!$is_vendor_closure): ?>
      <div class="pivot-filter-bar">
        <span style="font-size:12.5px;font-weight:700;color:var(--muted);white-space:nowrap;"><i class="bi bi-funnel"></i> Filter Vendor:</span>
        <div class="ms-vendor-wrap" id="pivot-vendor-wrap">
          <div class="ms-trigger" id="pivot-vendor-trigger" onclick="toggleMsDropdown('pivot')">
            <span class="ms-trigger-label placeholder" id="pivot-vendor-label">All Vendors</span>
            <i class="bi bi-chevron-down ms-trigger-arrow" id="pivot-vendor-arrow"></i>
          </div>
          <div class="ms-dropdown" id="pivot-vendor-dropdown">
            <div class="ms-search-wrap"><i class="bi bi-search"></i><input class="ms-search" id="pivot-vendor-search" type="text" placeholder="Cari vendor..." oninput="filterMsList('pivot')"></div>
            <div class="ms-actions">
              <button class="ms-action-btn" onclick="msSelectAll('pivot')">Pilih Semua</button>
              <button class="ms-action-btn" onclick="msClearAll('pivot')">Hapus Semua</button>
            </div>
            <div class="ms-list" id="pivot-vendor-list"></div>
          </div>
        </div>
        <button class="btn-toolbar" onclick="resetPivotFilter()"><i class="bi bi-x-circle"></i> Reset</button>
      </div>
      <?php endif; ?>
      <div class="pivot-wrap" id="pivot-container">
        <div class="state-box">
          <div class="spinner"></div>
          <p>Loading...</p>
        </div>
      </div>
    </div>

    <!-- ── DETAIL CARD ── -->
    <div class="section-card" id="detail-card">
      <div class="section-head">
        <div class="section-title"><i class="bi bi-list-ul"></i> Details</div>
      </div>

      <!-- toolbar -->
      <div class="toolbar">
        <div class="input-search">
          <i class="bi bi-search"></i>
          <input type="text" id="filter-q" placeholder="Cari Cluster ID, Cluster, FDT, PID Feeder, Vendor, Kota..." oninput="applyFilters()">
        </div>
        <select class="filter-select" id="filter-status" onchange="applyFilters()">
          <option value="">All Status</option>
          <option value="01. Approved">01. Approved</option>
          <option value="02. Waiting Approval">02. Waiting Approval</option>
          <option value="03. On Progress">03. On Progress</option>
          <option value="04. NY Progress">04. NY Progress</option>
          <option value="05. Need Assign">05. Need Assign</option>
          <option value="06. No Need">06. No Need</option>
          <option value="07. Rejected">07. Rejected</option>
        </select>
        <!-- Multi-select vendor filter for detail table (tidak untuk Vendor (Closure)) -->
        <?php if (!$is_vendor_closure): ?>
        <div class="ms-vendor-wrap" id="detail-vendor-wrap">
          <div class="ms-trigger" id="detail-vendor-trigger" onclick="toggleMsDropdown('detail')">
            <span class="ms-trigger-label placeholder" id="detail-vendor-label">All Vendors</span>
            <i class="bi bi-chevron-down ms-trigger-arrow" id="detail-vendor-arrow"></i>
          </div>
          <div class="ms-dropdown" id="detail-vendor-dropdown">
            <div class="ms-search-wrap"><i class="bi bi-search"></i><input class="ms-search" id="detail-vendor-search" type="text" placeholder="Cari vendor..." oninput="filterMsList('detail')"></div>
            <div class="ms-actions">
              <button class="ms-action-btn" onclick="msSelectAll('detail')">Pilih Semua</button>
              <button class="ms-action-btn" onclick="msClearAll('detail')">Hapus Semua</button>
            </div>
            <div class="ms-list" id="detail-vendor-list"></div>
          </div>
        </div>
        <?php endif; ?>
        <div class="toolbar-right">
          <span class="count-badge" id="count-badge">— baris</span>
          <button class="btn-toolbar" onclick="resetFilters()"><i class="bi bi-x-circle"></i> Reset</button>
        </div>
      </div>

      <!-- table -->
      <div class="detail-wrap">
        <table class="detail">
          <thead>
            <tr>
              <th style="width:42px;" class="center">#</th>
              <th class="sortable" onclick="sortBy('cluster_id')">Cluster ID <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('cluster_name')">Cluster Name <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('fdt_id')">FDT ID <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('pid_feeder')">PID Feeder <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('vendor')">Vendor <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('city')">City <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('region')">Region <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('survey_status')">Status <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="center">Plan Closure</th>
              <th class="sortable center" onclick="sortBy('closure_count')">Closure <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th>Approval By</th>
              <th class="sortable" onclick="sortBy('actual_survey')">Actual Finish <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="center assign-col">Assign</th>
              <th class="center rollback-col">Roll Back</th>
            </tr>
          </thead>
          <tbody id="detail-tbody">
            <tr>
              <td colspan="15">
                <div class="state-box">
                  <div class="spinner"></div>
                  <p>Loading...</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pagination" id="pagination-bar" style="display:none;">
        <div class="pagination-info" id="pagination-info"></div>
        <div class="page-btns" id="page-btns"></div>
      </div>
    </div>

  </div><!-- .page -->

  <!-- ── ASSIGN MODAL (PM Closure) ── -->
  <div class="modal-overlay" id="assign-modal" onclick="closeModalOnBackdrop(event,'assign-modal')">
    <div class="modal-box" style="max-width:520px;">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-person-check"></i> Assign Area</div>
          <div class="modal-subtitle" id="assign-modal-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('assign-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body" id="assign-modal-body"></div>
      <div class="modal-footer" style="display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid var(--border);">
        <button class="btn-act cancel" onclick="closeModal('assign-modal')">Batal</button>
        <button class="btn-act approve" id="assign-modal-confirm"></button>
      </div>
    </div>
  </div>

  <!-- ── REJECT AREA MODAL (PM Closure) ── -->
  <div class="modal-overlay" id="reject-area-modal" onclick="closeModalOnBackdrop(event,'reject-area-modal')">
    <div class="modal-box" style="max-width:520px;">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-x-circle"></i> Reject Area</div>
          <div class="modal-subtitle" id="reject-area-modal-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('reject-area-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <p style="margin:0 0 8px;color:var(--muted);font-size:12.5px;">Status area ini akan menjadi <strong>07. Rejected</strong>. Isi remark / alasan reject:</p>
        <textarea class="act-textarea" id="reject-area-remark-input" style="width:100%;min-height:90px;" placeholder="Remark reject (wajib diisi)"></textarea>
      </div>
      <div class="modal-footer" style="display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid var(--border);">
        <button class="btn-act cancel" onclick="closeModal('reject-area-modal')">Batal</button>
        <button class="btn-act reject" id="reject-area-modal-confirm"><i class="bi bi-send"></i> Submit Reject</button>
      </div>
    </div>
  </div>

  <!-- ── ROLLBACK MODAL (PM Closure & Vendor Closure: Add New) ── -->
  <div class="modal-overlay" id="rollback-modal" onclick="closeModalOnBackdrop(event,'rollback-modal')">
    <div class="modal-box" style="max-width:520px;">
      <div class="modal-header">
        <div>
          <div class="modal-title" id="rollback-modal-title"><i class="bi bi-arrow-counterclockwise"></i> Roll Back Closure</div>
          <div class="modal-subtitle" id="rollback-modal-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('rollback-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <p id="rollback-modal-desc" style="margin:0 0 8px;color:var(--muted);font-size:12.5px;">Status akan kembali ke <strong>03. On Progress</strong>. Isi reason rollback:</p>
        <textarea class="act-textarea" id="rollback-reason-input" style="width:100%;min-height:90px;" placeholder="Reason roll back (wajib diisi)"></textarea>
      </div>
      <div class="modal-footer" style="display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid var(--border);">
        <button class="btn-act cancel" onclick="closeModal('rollback-modal')">Batal</button>
        <button class="btn-act rollback" id="rollback-modal-confirm"><i class="bi bi-send"></i> Submit Roll Back</button>
      </div>
    </div>
  </div>

  <!-- ── VENDOR (CLOSURE) REQUEST ROLL BACK ── -->
  <div class="modal-overlay" id="vendor-rollback-modal" onclick="closeModalOnBackdrop(event,'vendor-rollback-modal')">
    <div class="modal-box" style="max-width:560px;">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-arrow-counterclockwise"></i> Request Roll Back</div>
          <div class="modal-subtitle" id="vendor-rollback-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('vendor-rollback-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="rb-choice" onclick="startVendorRollbackAdd()">
          <i class="bi bi-plus-circle"></i>
          <div>
            <strong>Add New Closure</strong>
            <div class="rb-choice-desc">Status closure akan kembali ke 03. On Progress.</div>
          </div>
        </div>
        <div class="rb-choice" onclick="startVendorRollbackEdit()">
          <i class="bi bi-pencil-square"></i>
          <div>
            <strong>Edit Existing Closure</strong>
            <div class="rb-choice-desc">Pilih closure yang datanya perlu diperbaiki. Baris yang dipilih akan di-unlock dan bisa diedit.</div>
          </div>
        </div>
      </div>
      <div class="modal-footer" style="display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid var(--border);">
        <button class="btn-act cancel" onclick="closeModal('vendor-rollback-modal')">Batal</button>
      </div>
    </div>
  </div>

  <!-- ── PM (CLOSURE) APPROVAL: ROLL BACK REQUEST ── -->
  <div class="modal-overlay" id="rollback-request-modal" onclick="closeModalOnBackdrop(event,'rollback-request-modal')">
    <div class="modal-box" style="max-width:760px;">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-inbox"></i> Roll Back Request</div>
          <div class="modal-subtitle" id="rollback-request-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('rollback-request-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body" id="rollback-request-body"></div>
      <div class="modal-footer" style="display:flex;justify-content:flex-end;gap:8px;padding:12px 16px;border-top:1px solid var(--border);">
        <button class="btn-act cancel" onclick="closeModal('rollback-request-modal')">Batal</button>
        <button class="btn-act reject" id="rollback-request-reject"><i class="bi bi-x-lg"></i> Reject</button>
        <button class="btn-act approve" id="rollback-request-approve"><i class="bi bi-check-lg"></i> Approve</button>
      </div>
    </div>
  </div>

  <div class="modal-overlay" id="fat-modal" onclick="closeModalOnBackdrop(event,'fat-modal')">
    <div class="modal-box" style="max-width:520px;">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-diagram-3"></i> FAT IDs</div>
          <div class="modal-subtitle" id="fat-modal-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('fat-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="fat-list" id="fat-modal-list"></div>
      </div>
    </div>
  </div>

  <!-- ── IMAGE MODAL ── -->
  <div class="modal-overlay" id="img-modal" onclick="closeModalOnBackdrop(event,'img-modal')">
    <div class="modal-box">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-images"></i> Evidence Images</div>
          <div class="modal-subtitle" id="img-modal-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('img-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body" id="img-modal-body"></div>
    </div>
  </div>

  <!-- ── PERMIT MODAL ── -->
  <div class="modal-overlay" id="permit-modal" onclick="closeModalOnBackdrop(event,'permit-modal')">
    <div class="modal-box" style="max-width:520px;">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-shield-check"></i> Permit Detail</div>
          <div class="modal-subtitle" id="permit-modal-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('permit-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body" id="permit-modal-body"></div>
    </div>
  </div>

  <!-- ── CLOSURE DETAIL MODAL ── -->
  <div class="modal-overlay" id="closure-modal" onclick="closeModalOnBackdrop(event,'closure-modal')">
    <div class="modal-box wide">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-diagram-3"></i> Closure Detail</div>
          <div class="modal-subtitle" id="closure-modal-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('closure-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="table-scroll" id="closure-modal-table"></div>
        <div class="closure-edit-actions" id="closure-edit-actions">
          <button class="btn-act cancel" onclick="closeModal('closure-modal')">Batal</button>
          <button class="btn-act approve" id="closure-edit-submit" onclick="submitVendorEditUnlock()"><i class="bi bi-send"></i> Submit Unlock</button>
        </div>
        <div class="closure-footer">
          <button class="btn-map" id="btn-show-map" onclick="showRouteMap()"><i class="bi bi-map"></i> Show Maps</button>
          <button class="btn-map btn-xlsx" id="btn-download-xlsx" onclick="downloadClosureExcel()"><i class="bi bi-file-earmark-excel"></i> Download Excel</button>
          <span class="map-info" id="map-info"></span>
        </div>
        <div id="closure-map-wrap">
          <div id="closure-map"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── LIGHTBOX ── -->
  <div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <button class="lightbox-close" onclick="closeLightbox()"><i class="bi bi-x-lg"></i></button>
    <img id="lightbox-img" src="" alt="">
  </div>

  <div class="toast" id="toast"></div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  <script>
    // ── CONSTANTS ─────────────────────────────────────────────────────────────────
    const IMG_BASE = '<?php
                      $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
                      $basePath = rtrim(dirname(dirname($scriptDir)), '/');
                      echo ($basePath ? $basePath : '') . '/';
                      ?>';

    const STATUS_CLASS = {
      '05. Need Assign': 's-05',
      '04. NY Progress': 's-04',
      '03. On Progress': 's-03',
      '02. Waiting Approval': 's-02',
      '01. Approved': 's-01',
      '06. No Need': 's-06',
      '07. Rejected': 's-07',
    };
    const STATUS_ICON = {
      '05. Need Assign': 'bi-clipboard-plus',
      '04. NY Progress': 'bi-diagram-3',
      '03. On Progress': 'bi-pie-chart-fill',
      '02. Waiting Approval': 'bi-hourglass-split',
      '01. Approved': 'bi-patch-check-fill',
      '06. No Need': 'bi-slash-circle-fill',
      '07. Rejected': 'bi-x-octagon-fill',
    };
    // urutan tampil: 01 → 07 (dipakai pivot, filter, dan sort kolom Survey Status)
    const STATUS_ORDER = {
      '01. Approved': 1,
      '02. Waiting Approval': 2,
      '03. On Progress': 3,
      '04. NY Progress': 4,
      '05. Need Assign': 5,
      '06. No Need': 6,
      '07. Rejected': 7,
    };
    const PAGE_SIZE = 25;
    const WAITING_APPROVAL_STATUS = '02. Waiting Approval';
    const NEED_ASSIGN_STATUS = '05. Need Assign';
    const NO_NEED_STATUS = '06. No Need';
    const REJECTED_STATUS = '07. Rejected';
    const USER_ACCESS = <?php echo json_encode($access); ?>;
    const IS_PM_CLOSURE = USER_ACCESS === 'PM (Closure)';
    const IS_VENDOR_CLOSURE = USER_ACCESS === 'Vendor (Closure)';
    const DETAIL_COLS = 15;
    const CAN_ROLLBACK = false; // PM (Closure) tidak punya tombol Roll Back langsung (dihapus); PM hanya memproses request Vendor
    const APPROVED_STATUS = '01. Approved';
    const CAN_APPROVE = ['Admin(Closure)'].includes(USER_ACCESS); // kolom Action: hanya Admin(Closure)
    const ON_PROGRESS_STATUS = '03. On Progress';
    const CAN_REQUEST_ROLLBACK = IS_VENDOR_CLOSURE; // request roll back (Vendor Closure)
    const CAN_APPROVE_ROLLBACK = IS_PM_CLOSURE; // approve/reject request roll back (PM Closure)
    const NY_PROGRESS_STATUS = '04. NY Progress';
    // Tombol Change Status (04. NY Progress <-> 06. No Need): Admin(Closure), PM (Closure), Super Admin
    const CAN_CHANGE_STATUS = ['Admin(Closure)', 'PM (Closure)', 'Super Admin'].includes(USER_ACCESS);

    // ── STATE ─────────────────────────────────────────────────────────────────────
    let allRows = [];
    let filteredRows = [];
    let currentPage = 1;
    let sortCol = 'survey_status';
    let sortDir = 1;
    let allVendors = []; // full list from API
    let selectedVendors = {
      pivot: new Set(),
      detail: new Set()
    }; // empty = all selected
    let rawPivotData = null; // cached full API data for pivot re-render
    let pivotActive = null; // {status, vendor} sel pivot yang sedang dipakai untuk filter detail

    // ── FETCH ─────────────────────────────────────────────────────────────────────
    // muat data dari API
    async function fetchData() {
      const btn = document.getElementById('btn-refresh');
      btn.disabled = true;
      btn.classList.add('spinning');

      document.getElementById('pivot-container').innerHTML =
        `<div class="state-box"><div class="spinner"></div><p>Loading...</p></div>`;
      document.getElementById('detail-tbody').innerHTML =
        `<tr><td colspan="${DETAIL_COLS}"><div class="state-box"><div class="spinner"></div><p>Loading...</p></div></td></tr>`;

      try {
        const res = await fetch('../../API/admin/survey/get_survey_closure_summary.php');
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Unknown error');

        rawPivotData = data;
        renderPivot(data, selectedVendors.pivot);
        populateVendorFilter(data.contractors || []);
        allRows = data.details || [];
        applyFilters();
        showToast('Data berhasil dimuat');
        try { window.parent.postMessage({ type: 'closure-notif-ready' }, '*'); window.parent.postMessage({ type: 'closure-notif-refresh' }, '*'); } catch (_) {}
      } catch (e) {
        document.getElementById('pivot-container').innerHTML = errorBox(e.message);
        document.getElementById('detail-tbody').innerHTML =
          `<tr><td colspan="${DETAIL_COLS}">${errorBox(e.message)}</td></tr>`;
        showToast(e.message, true);
      } finally {
        btn.disabled = false;
        btn.classList.remove('spinning');
      }
    }

    // ── PLAN SURVEY SELECTS POPULATE ─────────────────────────────────────────────
    // format tanggal jadi dd-Mon-yyyy
    function formatPlanDate(dateStr) {
      if (!dateStr) return dateStr;
      const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
      const dt = new Date(dateStr + 'T00:00:00');
      if (isNaN(dt)) return dateStr;
      const dd = String(dt.getDate()).padStart(2, '0');
      const mon = months[dt.getMonth()];
      const yyyy = dt.getFullYear();
      return `${dd}-${mon}-${yyyy}`;
    }

    // ── PIVOT ─────────────────────────────────────────────────────────────────────
    // render pivot table
    function renderPivot(data, vendorFilter) {
      const container = document.getElementById('pivot-container');
      const allContractors = data.contractors || [];
      const rows = data.pivot || [];
      // urutkan status 01 → 07
      const statuses = [...(data.statuses || [])].sort(
        (a, b) => (STATUS_ORDER[a] ?? 999) - (STATUS_ORDER[b] ?? 999)
      );

      // Filter contractors based on selection (empty set = show all)
      const contractors = (vendorFilter && vendorFilter.size > 0) ?
        allContractors.filter(c => vendorFilter.has(c)) :
        allContractors;

      // Recompute pivot totals from details for filtered contractors
      const details = data.details || [];
      const filteredDetails = details.filter(r => {
        const matchVendor = !vendorFilter || vendorFilter.size === 0 || vendorFilter.has(r.vendor);
        return matchVendor;
      });

      // Build pivot counts from filtered details
      const countMap = {}; // status -> vendor -> count
      const colTotals = {};
      statuses.forEach(s => {
        countMap[s] = {};
      });
      filteredDetails.forEach(r => {
        const s = r.survey_status;
        const c = r.vendor;
        if (!countMap[s]) return;
        countMap[s][c] = (countMap[s][c] || 0) + 1;
        colTotals[c] = (colTotals[c] || 0) + 1;
      });
      const filteredTotal = filteredDetails.length;

      document.getElementById('pivot-count').textContent = filteredTotal.toLocaleString('en-US') + ' Permit ID';

      if (!contractors.length) {
        container.innerHTML = `<div class="state-box"><i class="bi bi-inbox"></i><p>Tidak ada data</p></div>`;
        return;
      }

      let html = `<table class="pivot">
    <thead><tr>
      <th style="text-align:left;min-width:230px;">Status</th>`;
      contractors.forEach(c => {
        html += `<th style="min-width:110px;">${escHtml(c)}</th>`;
      });
      html += `<th class="col-total" style="min-width:90px;">Total</th>
    </tr></thead><tbody>`;

      // sel angka yang bisa diklik → filter tabel Survey Details
      const pvCell = (cls, v, status, vendor) => {
        if (!v) return `<td class="${cls}${' zero'}">—</td>`;
        const on = pivotActive && pivotActive.status === status && pivotActive.vendor === vendor;
        return `<td class="${cls} pv-click${on ? ' pv-active' : ''}" data-status="${escHtml(status)}" data-vendor="${escHtml(vendor)}" title="Klik untuk filter Details">${v.toLocaleString('en-US')}</td>`;
      };

      statuses.forEach(s => {
        const cls = STATUS_CLASS[s] || '';
        const rowTotal = contractors.reduce((sum, c) => sum + (countMap[s]?.[c] || 0), 0);
        html += `<tr><td class="col-status"><span class="status-pill ${cls}">${escHtml(s)}</span></td>`;
        contractors.forEach(c => {
          html += pvCell('val-cell', countMap[s]?.[c] || 0, s, c);
        });
        html += pvCell('col-total val-cell', rowTotal, s, '').replace(' zero">—', '">0') + `</tr>`;
      });

      html += `</tbody><tfoot><tr><td><strong>Grand Total</strong></td>`;
      contractors.forEach(c => {
        html += pvCell('val-cell', colTotals[c] || 0, '', c).replace(' zero">—', '">0');
      });
      html += `<td class="val-cell">${filteredTotal.toLocaleString('en-US')}</td>`;
      html += `</tr></tfoot></table>`;

      container.innerHTML = html;
    }

    // ── VENDOR FILTER POPULATE ────────────────────────────────────────────────────
    // isi dropdown filter vendor
    function populateVendorFilter(vendors) {
      allVendors = vendors;
      buildMsList('pivot', vendors);
      buildMsList('detail', vendors);
      updateMsTriggerLabel('pivot');
      updateMsTriggerLabel('detail');
    }

    // ── MULTI-SELECT DROPDOWN CORE ────────────────────────────────────────────────
    // build list vendor di multi-select
    function buildMsList(scope, vendors) {
      const list = document.getElementById(scope + '-vendor-list');
      if (!list) return;
      const q = (document.getElementById(scope + '-vendor-search')?.value || '').toLowerCase();
      const filtered = q ? vendors.filter(v => v.toLowerCase().includes(q)) : vendors;
      if (!filtered.length) {
        list.innerHTML = `<div class="ms-empty">Tidak ada vendor</div>`;
        return;
      }
      list.innerHTML = filtered.map(v => {
        const checked = selectedVendors[scope].size === 0 ? false : selectedVendors[scope].has(v);
        return `<div class="ms-item${checked ? ' checked' : ''}" onclick="toggleMsItem('${scope}','${escAttr(v)}',this)">
      <input type="checkbox" id="msc-${scope}-${escAttr(v)}" ${checked ? 'checked' : ''} onclick="event.stopPropagation();toggleMsItem('${scope}','${escAttr(v)}',this.closest('.ms-item'))">
      <label for="msc-${scope}-${escAttr(v)}">${escHtml(v)}</label>
    </div>`;
      }).join('');
    }

    // cari vendor di list
    function filterMsList(scope) {
      buildMsList(scope, allVendors);
    }

    // centang/batal centang vendor
    function toggleMsItem(scope, vendor, el) {
      if (selectedVendors[scope].has(vendor)) {
        selectedVendors[scope].delete(vendor);
      } else {
        selectedVendors[scope].add(vendor);
      }
      // Rebuild list to sync checkboxes
      buildMsList(scope, allVendors);
      updateMsTriggerLabel(scope);
      onVendorFilterChange(scope);
    }

    // pilih semua vendor
    function msSelectAll(scope) {
      allVendors.forEach(v => selectedVendors[scope].add(v));
      buildMsList(scope, allVendors);
      updateMsTriggerLabel(scope);
      onVendorFilterChange(scope);
    }

    // kosongkan semua vendor
    function msClearAll(scope) {
      selectedVendors[scope].clear();
      buildMsList(scope, allVendors);
      updateMsTriggerLabel(scope);
      onVendorFilterChange(scope);
    }

    // update label trigger multi-select vendor
    function updateMsTriggerLabel(scope) {
      const sel = selectedVendors[scope];
      const label = document.getElementById(scope + '-vendor-label');
      const trigger = document.getElementById(scope + '-vendor-trigger');
      if (!label) return;
      // Remove old badge
      const old = trigger.querySelector('.ms-badge');
      if (old) old.remove();
      if (sel.size === 0 || sel.size === allVendors.length) {
        label.textContent = 'All Vendors';
        label.className = 'ms-trigger-label placeholder';
      } else if (sel.size === 1) {
        label.textContent = [...sel][0];
        label.className = 'ms-trigger-label';
      } else {
        label.textContent = `${sel.size} Vendors`;
        label.className = 'ms-trigger-label';
        const badge = document.createElement('span');
        badge.className = 'ms-badge';
        badge.textContent = sel.size;
        trigger.insertBefore(badge, trigger.querySelector('.ms-trigger-arrow'));
      }
    }

    // buka/tutup dropdown vendor
    function toggleMsDropdown(scope) {
      const dropdown = document.getElementById(scope + '-vendor-dropdown');
      const trigger = document.getElementById(scope + '-vendor-trigger');
      const isOpen = dropdown.classList.contains('open');
      // Close all open dropdowns first
      document.querySelectorAll('.ms-dropdown.open, .plan-cal-dropdown.open').forEach(d => d.classList.remove('open'));
      document.querySelectorAll('.ms-trigger.open').forEach(t => t.classList.remove('open'));
      if (!isOpen) {
        dropdown.classList.add('open');
        trigger.classList.add('open');
        const search = document.getElementById(scope + '-vendor-search');
        if (search) {
          search.value = '';
          buildMsList(scope, allVendors);
          search.focus();
        }
      }
    }

    // re-render saat filter vendor berubah
    function onVendorFilterChange(scope) {
      if (scope === 'pivot') {
        if (rawPivotData) renderPivot(rawPivotData, selectedVendors.pivot);
      } else {
        applyFilters();
      }
    }

    // ── FILTERS ───────────────────────────────────────────────────────────────────
    // terapkan semua filter ke data
    function applyFilters() {
      const q = (document.getElementById('filter-q').value || '').toLowerCase().trim();
      const st = document.getElementById('filter-status').value || '';
      const vendorSet = selectedVendors.detail;

      filteredRows = allRows.filter(r => {
        const matchQ = !q || [
          r.cluster_id, r.cluster_name, r.fdt_id, r.pid_feeder, r.vendor, r.city, r.region
        ].some(v => (v || '').toLowerCase().includes(q));
        const matchSt = !st || r.survey_status === st;
        const matchVendor = vendorSet.size === 0 || vendorSet.has(r.vendor);

        return matchQ && matchSt && matchVendor;
      });

      // Sort
      // Survey Finish (actual_survey) terbaru di atas; kosong di paling bawah
      const finishTs = r => {
        const t = r.actual_survey ? Date.parse(String(r.actual_survey).replace(' ', 'T')) : NaN;
        return isNaN(t) ? -Infinity : t;
      };
      const byFinishDesc = (a, b) => {
        const fa = finishTs(a), fb = finishTs(b);
        return fa === fb ? 0 : (fb > fa ? 1 : -1);
      };
      filteredRows.sort((a, b) => {
        let c = 0;
        if (sortCol === 'survey_status') {
          c = ((STATUS_ORDER[a.survey_status] ?? 999) - (STATUS_ORDER[b.survey_status] ?? 999)) * sortDir;
        } else {
          const va = (a[sortCol] || '').toString().toLowerCase();
          const vb = (b[sortCol] || '').toString().toLowerCase();
          c = va < vb ? -sortDir : va > vb ? sortDir : 0;
        }
        // tie-breaker: Survey Finish terbaru
        return c !== 0 ? c : byFinishDesc(a, b);
      });

      currentPage = 1;
      renderDetail();
      renderPagination();
      document.getElementById('count-badge').textContent = `${filteredRows.length.toLocaleString('en-US')} baris`;
    }

    // reset semua filter
    function resetFilters() {
      pivotActive = null;
      if (rawPivotData) renderPivot(rawPivotData, selectedVendors.pivot);
      document.getElementById('filter-q').value = '';
      document.getElementById('filter-status').value = '';
      selectedVendors.detail.clear();
      buildMsList('detail', allVendors);
      updateMsTriggerLabel('detail');
      applyFilters();
    }

    // klik angka di pivot → filter Survey Details (status + vendor; kosong = semua)
    function pivotDrill(status, vendor) {
      const same = pivotActive && pivotActive.status === status && pivotActive.vendor === vendor;
      resetFilters(); // bersihkan pencarian di detail supaya jumlah baris sama dengan angka pivot
      if (same) return; // klik ulang sel yang aktif = lepas filter
      pivotActive = { status, vendor };
      document.getElementById('filter-status').value = status;
      selectedVendors.detail.clear();
      if (vendor) selectedVendors.detail.add(vendor);
      buildMsList('detail', allVendors);
      updateMsTriggerLabel('detail');
      applyFilters();
      if (rawPivotData) renderPivot(rawPivotData, selectedVendors.pivot);
      document.getElementById('detail-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    document.getElementById('pivot-container').addEventListener('click', e => {
      const td = e.target.closest('td.pv-click');
      if (td) pivotDrill(td.dataset.status || '', td.dataset.vendor || '');
    });

    // reset semua filter pivot
    function resetPivotFilter() {
      selectedVendors.pivot.clear();
      buildMsList('pivot', allVendors);
      updateMsTriggerLabel('pivot');
      if (rawPivotData) renderPivot(rawPivotData, selectedVendors.pivot);
    }

    // ── DETAIL TABLE ──────────────────────────────────────────────────────────────
    // hitung status approval dari closure_details satu baris
    function closureStats(r) {
      const list = Array.isArray(r.closure_details) ? r.closure_details : [];
      const total = list.length || (parseInt(r.closure_count, 10) || 0);
      let approved = 0,
        rejected = 0;
      list.forEach(d => {
        const st = (d.approval_status || '').trim();
        if (st === 'Approved') approved++;
        else if (st === 'Rejected') rejected++;
      });
      const decided = approved + rejected;
      const allDecided = total > 0 && list.length > 0 && decided === total;
      const baseTitle = allDecided ?
        `Semua sudah diproses: ${approved} approved, ${rejected} rejected` : `Belum semua diproses (${decided}/${total}). Klik untuk lihat detail closure`;
      return {
        total,
        approved,
        rejected,
        decided,
        allDecided,
        shown: allDecided ? approved : total,
        title: baseTitle
      };
    }

    // Approval By: username unik dari detail_closure.approval_by.
    // Bila hanya 1 username (sama) → tampil 1 saja; bila beda-beda → tampil semua, dipisah koma.
    function approvalByText(r) {
      const list = Array.isArray(r.closure_details) ? r.closure_details : [];
      const seen = new Map(); // key lowercase → tampilan asli
      list.forEach(d => {
        const u = String(d.approval_by || '').trim();
        if (u && !seen.has(u.toLowerCase())) seen.set(u.toLowerCase(), u);
      });
      return [...seen.values()].join(', ');
    }

    // render detail table
    function renderDetail() {
      const tbody = document.getElementById('detail-tbody');
      const start = (currentPage - 1) * PAGE_SIZE;
      const slice = filteredRows.slice(start, start + PAGE_SIZE);

      if (!slice.length) {
        tbody.innerHTML = `<tr><td colspan="${DETAIL_COLS}">${emptyBox('Tidak ada data yang cocok')}</td></tr>`;
        return;
      }

      tbody.innerHTML = slice.map((r, i) => {
        const sc = STATUS_CLASS[r.survey_status] || '';
        const icon = STATUS_ICON[r.survey_status] || 'bi-circle';
        const finish = formatDate(r.actual_survey);

        // Closure: hijau + jumlah Approved bila semua detail sudah di-approve/reject,
        // selain itu kuning + jumlah total detail_closure
        const cs = closureStats(r);
        const closureCell = cs.total > 0 ?
          `<button class="cell-btn ${cs.allDecided ? 'done' : 'pending'}" title="${escAttr(cs.title)}" onclick="openClosureModal(${i + start})"><i class="bi bi-diagram-3"></i> ${cs.shown}</button>` :
          `<span class="cell-btn none">0</span>`;

        const assignCell = assignCellHtml(r, i + start);

        return `<tr>
      <td class="center muted">${start + i + 1}</td>
      <td class="mono">${escHtml(r.cluster_id   || '—')}</td>
      <td><strong>${escHtml(r.cluster_name || '—')}</strong></td>
      <td class="mono">${escHtml(r.fdt_id       || '—')}</td>
      <td class="mono">${escHtml(r.pid_feeder   || '—')}</td>
      <td>${escHtml(r.vendor       || '—')}</td>
      <td>${escHtml(r.city         || '—')}</td>
      <td>${escHtml(r.region       || '—')}</td>
      <td><div class="status-cell"><span class="status-pill ${sc}"><i class="bi ${icon}"></i>${escHtml(r.survey_status || '—')}</span>${statusToggleHtml(r, i + start)}</div></td>
      <td class="center">${escHtml(r.plan_closure_qty || '—')}</td>
      <td class="center">${closureCell}</td>
      <td>${escHtml(approvalByText(r) || '—')}</td>
      <td class="muted">${finish  || '—'}</td>
      ${assignCell}
      ${rollbackCellHtml(r, i + start)}
    </tr>`;
      }).join('');
    }

    // ── ASSIGN COLUMN ─────────────────────────────────────────────────────────────
    // Kolom Assign tampil untuk semua akses:
    //  - PM (Closure) & status '05. Need Assign' → tombol Vendor / QA Team / No Need / Reject
    //  - Sudah di-assign → badge tipe + tombol (i) berisi assign_by & assign_date
    //  - Selain itu → strip
    function assignCellHtml(r, idx) {
      const status = r.survey_status || '';
      const canAssign = IS_PM_CLOSURE && status === NEED_ASSIGN_STATUS;

      if (canAssign) {
        return `<td class="center assign-col">
          <div class="assign-actions">
            <button class="cell-btn assign-vendor" title="Assign Vendor" onclick="openAssignModal(${idx},'vendor')"><i class="bi bi-person-badge"></i> Vendor</button>
            <button class="cell-btn assign-ticket" title="Assign QA Team" onclick="openAssignModal(${idx},'ticket')"><i class="bi bi-ticket-detailed"></i> QA Team</button>
            <button class="cell-btn assign-noneed" title="Tandai area No Need" onclick="submitNoNeedArea(${idx}, this)"><i class="bi bi-slash-circle"></i> No Need</button>
            <button class="cell-btn assign-reject" title="Reject Area" onclick="openRejectAreaModal(${idx})"><i class="bi bi-x-circle"></i> Reject</button>
          </div>
        </td>`;
      }

      if (status === NO_NEED_STATUS) {
        return `<td class="center assign-col">
          <div class="assign-result">
            <span class="assign-badge no-need"><i class="bi bi-slash-circle-fill"></i>No Need</span>
          </div>
        </td>`;
      }

      if (status === REJECTED_STATUS) {
        return `<td class="center assign-col">
          <div class="assign-result">
            <span class="assign-badge rejected"><i class="bi bi-x-circle-fill"></i>Rejected</span>
            <button class="assign-info" type="button"
              data-key="rj|${escAttr(r.closure_id || '')}"
              data-rj-remark="${escAttr(r.reject_remark || '')}"
              data-rj-date="${escAttr(r.reject_date || '')}"
              onmouseenter="showRejectInfo(event,this,false)"
              onmouseleave="hideAssignInfoIfUnpinned()"
              onclick="showRejectInfo(event,this,true)">i</button>
          </div>
        </td>`;
      }

      const type = (r.assign_type || '').trim();
      if (type) {
        const isTicket = /qa team|ticket/i.test(type);
        const key = r.closure_id || `${r.cluster_name || ''}|${r.fdt_id || ''}|${r.pid_feeder || ''}`;
        return `<td class="center assign-col">
          <div class="assign-result">
            <span class="assign-badge ${isTicket ? 'ticket' : 'vendor'}">
              <i class="bi ${isTicket ? 'bi-ticket-detailed' : 'bi-person-badge'}"></i>${escHtml(type)}
            </span>
            <button class="assign-info" type="button"
              data-key="${escAttr(key)}"
              data-assign-by="${escAttr(r.assign_by || '')}"
              data-assign-date="${escAttr(r.assign_date || '')}"
              onmouseenter="showAssignInfo(event,this,false)"
              onmouseleave="hideAssignInfoIfUnpinned()"
              onclick="showAssignInfo(event,this,true)">i</button>
          </div>
        </td>`;
      }

      return `<td class="center assign-col"><span class="cell-btn none">—</span></td>`;
    }

    // ── ROLLBACK COLUMN ──────────────────────────────────────────────────────────
    // PM (Closure)   : Roll Back langsung (status 02 & 01) + approve request Vendor.
    // Vendor(Closure): Request Roll Back (status 03/02/01) → Add New / Edit Existing.
    // Request Vendor menunggu approval PM sebelum ada perubahan status/unlock.
    function parseRollbackRequest(r) {
      if (!r || !r.rollback_request) return null;
      let req = r.rollback_request;
      if (typeof req === 'string') {
        try {
          req = JSON.parse(req);
        } catch (e) {
          return null;
        }
      }
      if (!req || !['add', 'edit'].includes(String(req.type || '').toLowerCase())) return null;
      req.type = String(req.type).toLowerCase();
      if (req.type === 'edit' && !Array.isArray(req.items)) req.items = [];
      return req;
    }

    // item request edit yang belum diputuskan PM
    function pendingRequestItems(req) {
      if (!req || req.type !== 'edit') return [];
      return (req.items || []).filter(it => !String(it.decision || '').trim());
    }

    function rollbackCellHtml(r, idx) {
      const st = r.survey_status || '';
      const req = parseRollbackRequest(r);
      const canVendor = CAN_REQUEST_ROLLBACK && r.closure_id && !req &&
        [ON_PROGRESS_STATUS, WAITING_APPROVAL_STATUS, APPROVED_STATUS].includes(st);
      const rbSt = (r.rollback_status || '').trim().toLowerCase();
      const rbBadgeMap = {
        rollback: ['hist', 'bi-clock-history', 'Pernah di-Roll Back'],
        approved: ['hist', 'bi-clock-history', 'Roll Back Approved'],
        rejected: ['hist-rej', 'bi-clock-history', 'Roll Back Rejected']
      };
      const rbB = rbBadgeMap[rbSt];
      const cid = r.closure_id || '';

      // ikon berisi detail yang muncul saat di-klik (popover)
      const popIcon = (cls, icon, title, key, html) =>
        `<button type="button" class="rb-ico ${cls}" title="${escHtml(title)}"
          data-key="${escHtml(key)}" data-pop="${escHtml(html)}"
          onclick="showRbPop(event,this)"><i class="bi ${icon}"></i></button>`;
      const line = (label, val) => `<div><strong>${escHtml(label)}:</strong> ${escHtml(val || '—')}</div>`;

      const icons = [];

      // 1) Riwayat roll back permanen dari summary_closure.rollback_history
      //    (Add New, Edit Existing, dan roll back langsung PM).
      let allHist = r.rollback_history;
      if (typeof allHist === 'string') {
        try { allHist = JSON.parse(allHist); } catch (e) { allHist = []; }
      }
      if (!Array.isArray(allHist)) allHist = [];
      const hist = allHist
        .filter(h => h && h.action)
        .slice()
        .sort((a, b) => String(b.at || '').localeCompare(String(a.at || '')));

      // Data lama: Add New yang belum punya entry di rollback_history tetap
      // ditampilkan dari summary_closure.rollback_* (tanpa duplikasi).
      if (rbB && !hist.some(h => String(h.type || '').toLowerCase() === 'add')) {
        hist.push({
          type: 'add',
          action: rbSt === 'rejected' ? 'rejected' : 'approved',
          at: r.rollback_date || '',
          by: '',
          remark: r.rollback_remark || '',
        });
        hist.sort((a, b) => String(b.at || '').localeCompare(String(a.at || '')));
      }

      const histRejectedOnly = hist.length > 0 &&
        hist.every(h => String(h.action || '').toLowerCase() === 'rejected');

      if (hist.length) {
        let body = '';
        hist.slice(0, 8).forEach(h => {
          const type = String(h.type || '').toLowerCase();
          const act  = String(h.action || '').toLowerCase();
          let label = 'Roll Back';
          if (type === 'add')       label = 'Add New Closure';
          else if (type === 'edit') label = 'Edit Existing Closure' + (h.tracing_id ? ' · ' + h.tracing_id : '');
          else if (type === 'pm')   label = 'Roll Back (PM)';

          const actLabel = act === 'approved'
            ? (type === 'edit' ? 'Unlocked' : 'Approved')
            : act === 'rejected' ? 'Rejected'
            : act === 'rollback' ? 'Roll Back'
            : act;

          const who  = h.by ? ' · by ' + h.by : '';
          const when = h.at ? ' · ' + formatDateTime(h.at) : '';
          body += `<div><strong>${escHtml(label)} · ${escHtml(actLabel + who + when)}</strong></div>` +
            line('Remark', (h.remark || '').trim());
        });
        if (hist.length > 8) body += `<div>… +${hist.length - 8} lainnya</div>`;
        icons.push(popIcon(histRejectedOnly ? 'hist-rej' : 'hist', 'bi-clock-history',
          'Riwayat roll back', 'rbh|' + cid, body));
      }

      // Fallback data lama (sebelum kolom rollback_history dipakai):
      // Edit Existing dari detail lock_* (hanya bila belum ada histori baru).
      const editHist = !hist.length
        ? (Array.isArray(r.closure_details) ? r.closure_details : [])
            .map(d => ({ d, ls: String(d.lock_status || '').trim().toLowerCase() }))
            .filter(x => ['unlock', 'unlocked', 'rejected'].includes(x.ls))
            .sort((a, b) => String(b.d.lock_date || '').localeCompare(String(a.d.lock_date || '')))
        : [];

      if (editHist.length) {
        let body = '';
        const nUnlock = editHist.filter(x => x.ls !== 'rejected').length;
        const nRej = editHist.length - nUnlock;
        body += `<div><strong>Edit Existing Closure</strong> · ${nUnlock} unlocked, ${nRej} rejected</div>`;
        body += editHist.slice(0, 5).map(x =>
          line((x.d.tracing_id || '-') + ' · ' + (x.ls === 'rejected' ? 'Rejected' : 'Unlocked') +
            (x.d.lock_date ? ' · ' + formatDateTime(x.d.lock_date) : ''), (x.d.lock_remark || '').trim())
        ).join('');
        if (editHist.length > 5) body += `<div>… +${editHist.length - 5} lainnya</div>`;
        const histCls = editHist.some(x => x.ls !== 'rejected') ? 'hist' : 'hist-rej';
        icons.push(popIcon(histCls, 'bi-clock-history', 'Riwayat roll back', 'rbh|' + cid, body));
      }

      // 2) Request Vendor yang menunggu approval
      if (req) {
        const typeLabel = req.type === 'edit' ? 'Edit Existing Closure' : 'Add New Closure';
        let body = `<div><strong>Waiting Approval · ${escHtml(typeLabel)}</strong></div>` +
          (req.at ? line('Waktu request', formatDateTime(req.at)) : '');
        if (req.type === 'edit') {
          const items = pendingRequestItems(req);
          body += line('Jumlah closure', String(items.length));
          body += items.slice(0, 5).map(it => line(it.tracing_id || '-', (it.remark || '').trim())).join('');
          if (items.length > 5) body += `<div>… +${items.length - 5} lainnya</div>`;
        } else {
          body += line('Remark', (req.remark || '').trim());
        }
        icons.push(popIcon('wait', 'bi-hourglass-split', 'Waiting approval roll back', 'rbw|' + cid, body));
      }

      // 3) PM: proses (approve/reject) request → membuka modal detail
      if (CAN_APPROVE_ROLLBACK && req) {
        icons.push(`<button type="button" class="rb-ico appr" title="Proses request roll back (Approve / Reject)"
          onclick="hideAssignInfo();openRollbackRequestModal(${idx})"><i class="bi bi-inbox"></i></button>`);
      }

      // Vendor: request roll back → ikon saja (tooltip = title)
      if (canVendor) {
        icons.push(`<button type="button" class="rb-ico req" title="Request Roll Back" aria-label="Request Roll Back"
          onclick="hideAssignInfo();openVendorRollbackChoice(${idx})"><i class="bi bi-arrow-counterclockwise"></i></button>`);
      }

      const parts = [];
      if (icons.length) parts.push(`<div class="rb-icons">${icons.join('')}</div>`);

      const content = parts.length ? `<div class="rb-cell">${parts.join('')}</div>` :
        '<span class="cell-btn none">—</span>';
      return `<td class="center rollback-col">${content}</td>`;
    }

    // Popover detail ikon kolom Roll Back (muncul saat di-klik; klik lagi / di luar = tutup)
    function showRbPop(ev, el) {
      if (ev) ev.stopPropagation();
      const key = el.dataset.key || '';
      if (assignPopPinned && assignPopKey === key) {
        hideAssignInfo();
        return;
      }
      hideAssignInfo();
      const pop = document.createElement('div');
      pop.className = 'assign-pop';
      pop.style.whiteSpace = 'pre-wrap';
      pop.style.overflowWrap = 'anywhere';
      pop.innerHTML = el.dataset.pop || '';
      document.body.appendChild(pop);
      const rect = el.getBoundingClientRect();
      pop.style.left = Math.max(8, Math.min(rect.left - 100, window.innerWidth - pop.offsetWidth - 8)) + 'px';
      pop.style.top = Math.min(rect.bottom + 6, window.innerHeight - pop.offsetHeight - 8) + 'px';
      assignPopEl = pop;
      assignPopPinned = true;
      assignPopKey = key;
    }

    // ── PM (CLOSURE): APPROVAL REQUEST ROLL BACK ────────────────────────────────
    // Satu tombol "Roll Back Requested" → isi popup tergantung jenis request:
    //   add  : remark vendor + Approve / Reject (reject wajib alasan → di-concat ke rollback_remark)
    //   edit : popup closure (hanya baris yang di-request) + kolom Action Approve / Reject per baris
    let rbDecisionBusy = false;
    let rbRejectMode = false;

    function openRollbackRequestModal(idx) {
      const row = filteredRows[idx];
      if (!row || !CAN_APPROVE_ROLLBACK) return;
      const req = parseRollbackRequest(row);
      if (!req) {
        showToast('Tidak ada request roll back untuk closure ini.', true);
        return;
      }
      if (req.type === 'edit') {
        openClosureModal(idx, 'pmApprove');
        return;
      }

      rbRejectMode = false;
      document.getElementById('rollback-request-subtitle').textContent =
        `${row.closure_id || ''} · ${row.cluster_name || ''}${row.fdt_id ? ' · ' + row.fdt_id : ''}`;
      document.getElementById('rollback-request-body').innerHTML = `
        <div class="rb-req-meta">
          <span><strong>Tipe:</strong> Add New Closure</span>
          <span><strong>Vendor:</strong> ${escHtml(row.vendor || '-')}</span>
          <span><strong>Diajukan oleh:</strong> ${escHtml(req.by || '-')}</span>
          ${req.at ? `<span><strong>Waktu:</strong> ${escHtml(formatDateTime(req.at))}</span>` : ''}
        </div>
        <div class="rb-req-remark">${escHtml(req.remark || '-')}</div>
        <p class="rb-req-note">Approve = status closure kembali ke <strong>03. On Progress</strong>.
        Reject = status tidak berubah dan alasan reject digabung ke rollback remark.</p>
        <div id="rollback-request-reject-wrap" style="display:none;margin-top:12px;">
          <textarea class="act-textarea" id="rollback-request-reject-remark" style="width:100%;min-height:80px;"
            placeholder="Alasan reject (wajib diisi)"></textarea>
        </div>`;
      const bA = document.getElementById('rollback-request-approve');
      const bR = document.getElementById('rollback-request-reject');
      bA.style.display = '';
      bR.innerHTML = '<i class="bi bi-x-lg"></i> Reject';
      bA.onclick = () => submitRollbackAddDecision(row, 'approve');
      bR.onclick = () => {
        if (!rbRejectMode) {
          rbRejectMode = true;
          document.getElementById('rollback-request-reject-wrap').style.display = 'block';
          bA.style.display = 'none';
          bR.innerHTML = '<i class="bi bi-send"></i> Kirim Reject';
          document.getElementById('rollback-request-reject-remark').focus();
          return;
        }
        submitRollbackAddDecision(row, 'reject');
      };
      openModal('rollback-request-modal');
    }

    async function submitRollbackAddDecision(row, decision) {
      if (rbDecisionBusy || !CAN_APPROVE_ROLLBACK) return;
      let remark = '';
      if (decision === 'reject') {
        remark = (document.getElementById('rollback-request-reject-remark')?.value || '').trim();
        if (!remark) {
          showToast('Alasan reject wajib diisi.', true);
          return;
        }
      }
      rbDecisionBusy = true;
      const bA = document.getElementById('rollback-request-approve');
      const bR = document.getElementById('rollback-request-reject');
      bA.disabled = bR.disabled = true;
      try {
        const res = await fetch('../../API/admin/survey/approve_rollback_closure.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ closure_id: row.closure_id, decision, remark })
        });
        const data = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
        if (!res.ok || !data.success) throw new Error(data.message || `Proses gagal (HTTP ${res.status}).`);
        closeModal('rollback-request-modal');
        await fetchData();
        showToast(data.message || (decision === 'approve' ? 'Request disetujui.' : 'Request ditolak.'));
      } catch (e) {
        showToast(e.message || 'Proses gagal.', true);
      } finally {
        rbDecisionBusy = false;
        bA.disabled = bR.disabled = false;
      }
    }

    // ── PM: keputusan per baris (Edit Existing Closure) di popup closure ────────
    let closureApprovalMode = false; // popup closure dalam mode approval request edit
    let pmRejectTid = '';            // tracing_id yang sedang mengisi alasan reject

    function pendingEditDetails(row) {
      const req = parseRollbackRequest(row);
      const tids = new Set(pendingRequestItems(req).map(it => it.tracing_id));
      return (row.closure_details || []).filter(d => tids.has(d.tracing_id));
    }

    function pmEditActionCell(d, idx) {
      if (pmRejectTid === d.tracing_id) {
        return `<td class="act-cell">
      <textarea class="act-textarea" id="pm-reject-remark" placeholder="Alasan reject (wajib diisi)"></textarea>
      <div class="act-btns">
        <button class="btn-act reject" onclick="submitPmEditDecision(${idx},'reject')"><i class="bi bi-send"></i> Kirim Reject</button>
        <button class="btn-act cancel" onclick="cancelPmReject()">Batal</button>
      </div></td>`;
      }
      return `<td class="act-cell">
    <div class="act-btns">
      <button class="btn-act approve" onclick="submitPmEditDecision(${idx},'approve')"><i class="bi bi-check-lg"></i> Approve</button>
      <button class="btn-act reject" onclick="startPmReject(${idx})"><i class="bi bi-x-lg"></i> Reject</button>
    </div></td>`;
    }

    function startPmReject(idx) {
      const d = closureCurrent[idx];
      if (!d) return;
      pmRejectTid = d.tracing_id;
      renderClosureTable();
      const ta = document.getElementById('pm-reject-remark');
      if (ta) ta.focus();
    }

    function cancelPmReject() {
      pmRejectTid = '';
      renderClosureTable();
    }

    async function submitPmEditDecision(idx, decision) {
      if (closureBusy || !closureApprovalMode || !CAN_APPROVE_ROLLBACK) return;
      const d = closureCurrent[idx];
      if (!d || !d.tracing_id) return;
      let remark = '';
      if (decision === 'reject') {
        remark = (document.getElementById('pm-reject-remark')?.value || '').trim();
        if (!remark) {
          showToast('Alasan reject wajib diisi.', true);
          return;
        }
      }
      closureBusy = true;
      document.querySelectorAll('#closure-modal-table .btn-act').forEach(b => b.disabled = true);
      let msg = '';
      try {
        const res = await fetch('../../API/admin/survey/approve_rollback_closure.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ closure_id: closureCurrentId, decision, tracing_id: d.tracing_id, remark })
        });
        const data = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
        if (!res.ok || !data.success) throw new Error(data.message || `Proses gagal (HTTP ${res.status}).`);
        msg = data.message || '';
        pmRejectTid = '';
        await fetchData(); // status, lock & daftar request ter-refresh
        const row = currentClosureRow();
        closureCurrent = row ? pendingEditDetails(row) : [];
        if (row) closureCurrentStatus = row.survey_status || '';
        if (!closureCurrent.length) closeModal('closure-modal');
        showToast(msg || 'Berhasil diproses.');
      } catch (e) {
        showToast(e.message || 'Proses gagal.', true);
      } finally {
        closureBusy = false;
        if (closureApprovalMode) renderClosureTable();
      }
    }

    // Tooltip rollback remark (+ tanggal rollback); memakai popup yang sama dengan info Assign
    function showRollbackInfo(ev, el, pin) {
      if (ev) ev.stopPropagation();
      const key = el.dataset.key || '';
      if (pin && assignPopPinned && assignPopKey === key) {
        hideAssignInfo();
        return;
      }
      hideAssignInfo();

      const remark = (el.dataset.rbRemark || '').trim();
      const date = (el.dataset.rbDate || '').trim();
      const pop = document.createElement('div');
      pop.className = 'assign-pop';
      pop.style.whiteSpace = 'pre-wrap';
      pop.style.overflowWrap = 'anywhere';
      pop.innerHTML = `<div><strong>Roll Back Remark:</strong> ${escHtml(remark || '—')}</div>` +
        (date ? `<div><strong>Roll Back Date:</strong> ${escHtml(formatDateTime(date))}</div>` : '');
      document.body.appendChild(pop);

      const rect = el.getBoundingClientRect();
      const left = Math.max(8, Math.min(rect.left - 100, window.innerWidth - pop.offsetWidth - 8));
      const top = Math.min(rect.bottom + 6, window.innerHeight - pop.offsetHeight - 8);
      pop.style.left = left + 'px';
      pop.style.top = top + 'px';

      assignPopEl = pop;
      assignPopPinned = !!pin;
      assignPopKey = key;
    }

    let rollbackBusy = false;

    function openRollbackModal(idx) {
      const row = filteredRows[idx];
      if (!row || !CAN_ROLLBACK) return;
      if (![WAITING_APPROVAL_STATUS, APPROVED_STATUS].includes(row.survey_status || '')) {
        showToast('Roll Back hanya untuk status ' + WAITING_APPROVAL_STATUS + ' atau ' + APPROVED_STATUS, true);
        return;
      }
      document.getElementById('rollback-modal-subtitle').textContent =
        `${row.closure_id || ''} · ${row.cluster_name || '-'} · FDT ${row.fdt_id || '—'}`;
      document.getElementById('rollback-modal-title').innerHTML =
        '<i class="bi bi-arrow-counterclockwise"></i> Roll Back Closure';
      document.getElementById('rollback-modal-desc').innerHTML =
        'Status akan kembali ke <strong>03. On Progress</strong>. Isi reason rollback:';
      const ta = document.getElementById('rollback-reason-input');
      ta.value = '';
      ta.placeholder = 'Reason roll back (wajib diisi)';
      const btn = document.getElementById('rollback-modal-confirm');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-send"></i> Submit Roll Back';
      btn.onclick = () => submitRollback(row);
      openModal('rollback-modal');
      ta.focus();
    }

    async function submitRollback(row) {
      if (rollbackBusy) return;
      const reason = (document.getElementById('rollback-reason-input').value || '').trim();
      if (!reason) {
        showToast('Reason roll back wajib diisi.', true);
        return;
      }
      rollbackBusy = true;
      const btn = document.getElementById('rollback-modal-confirm');
      btn.disabled = true;
      try {
        const res = await fetch('../../API/admin/survey/rollback_closure.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ closure_id: row.closure_id, reason })
        });
        const data = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
        if (!res.ok || !data.success) throw new Error(data.message || `Roll Back gagal (HTTP ${res.status}).`);

        closeModal('rollback-modal');
        showToast(data.message || 'Roll Back berhasil.');
        const target = allRows.find(x => x.closure_id === row.closure_id);
        if (target) {
          target.survey_status = data.survey_status || ON_PROGRESS_STATUS;
          target.rollback_status = data.rollback_status || 'rollback';
          target.rollback_remark = data.rollback_remark || reason;
          target.rollback_date = data.rollback_date || '';
        }
        fetchData(); // refresh pivot, filter & tabel
      } catch (e) {
        showToast(e.message || 'Roll Back gagal.', true);
        btn.disabled = false;
      } finally {
        rollbackBusy = false;
      }
    }

    // Tooltip isi assign (assign_by + assign_date)
    let assignPopEl = null;
    let assignPopPinned = false;
    let assignPopKey = '';

    function hideAssignInfo() {
      if (assignPopEl) {
        assignPopEl.remove();
        assignPopEl = null;
      }
      assignPopPinned = false;
      assignPopKey = '';
    }

    function hideAssignInfoIfUnpinned() {
      if (!assignPopPinned) hideAssignInfo();
    }

    function showAssignInfo(ev, el, pin) {
      if (ev) ev.stopPropagation();
      const key = el.dataset.key || '';
      // klik kedua pada tombol yang sama → tutup
      if (pin && assignPopPinned && assignPopKey === key) {
        hideAssignInfo();
        return;
      }
      hideAssignInfo();

      const by = (el.dataset.assignBy || '').trim();
      const date = (el.dataset.assignDate || '').trim();
      const pop = document.createElement('div');
      pop.className = 'assign-pop';
      pop.innerHTML = `<div><strong>Assign By:</strong> ${escHtml(by || '—')}</div>
        <div><strong>Assign Date:</strong> ${escHtml(date ? formatDateTime(date) : '—')}</div>`;
      document.body.appendChild(pop);

      const rect = el.getBoundingClientRect();
      const left = Math.max(8, Math.min(rect.left - 100, window.innerWidth - pop.offsetWidth - 8));
      const top = Math.min(rect.bottom + 6, window.innerHeight - pop.offsetHeight - 8);
      pop.style.left = left + 'px';
      pop.style.top = top + 'px';

      assignPopEl = pop;
      assignPopPinned = !!pin;
      assignPopKey = key;
    }

    document.addEventListener('click', function(e) {
      if (!e.target.closest('.assign-info, .rb-ico')) hideAssignInfo();
    });
    window.addEventListener('scroll', hideAssignInfo, true);

    // ── ASSIGN ACTION (khusus PM Closure) ─────────────────────────────────────────
    let assignBusy = false;

    function openAssignModal(idx, type) {
      const row = filteredRows[idx];
      if (!row) return;
      if (!IS_PM_CLOSURE || row.survey_status !== NEED_ASSIGN_STATUS) {
        showToast('Assign hanya bisa dilakukan PM (Closure) untuk status 05. Need Assign.', true);
        return;
      }
      const isTicket = type === 'ticket';
      const label = isTicket ? 'QA Team' : 'Vendor';

      openModal('assign-modal');
      document.getElementById('assign-modal-subtitle').textContent =
        `${row.cluster_name || '-'} · ${row.fdt_id || 'Tanpa FDT'}`;
      document.getElementById('assign-modal-body').innerHTML = `
        <p style="margin:0 0 6px;color:var(--muted);font-size:12.5px;">Assign area ini ke <strong>${escHtml(label)}</strong>?</p>
        <div class="assign-summary">
          <div><span>Cluster ID</span><strong>${escHtml(row.cluster_id || '—')}</strong></div>
          <div><span>Cluster Name</span><strong>${escHtml(row.cluster_name || '—')}</strong></div>
          <div><span>FDT ID</span><strong>${escHtml(row.fdt_id || '—')}</strong></div>
          <div><span>PID Feeder</span><strong>${escHtml(row.pid_feeder || '—')}</strong></div>
          <div><span>Vendor</span><strong>${escHtml(row.vendor || '—')}${isTicket ? ' → QA Team' : ''}</strong></div>
          <div><span>Region</span><strong>${escHtml(row.region || '—')}</strong></div>
        </div>
        <p style="margin:10px 0 0;font-size:12px;color:${isTicket ? '#0f766e' : '#4338ca'};">
          <i class="bi bi-arrow-up-right-circle"></i>
          Status setelah assign: <strong>04. NY Progress</strong>${isTicket ? ' · Vendor menjadi <strong>QA Team</strong>' : ''}
        </p>`;

      const btn = document.getElementById('assign-modal-confirm');
      btn.className = 'btn-act ' + (isTicket ? 'assign-ticket-confirm' : 'approve');
      btn.innerHTML = `<i class="bi ${isTicket ? 'bi-ticket-detailed' : 'bi-person-badge'}"></i> Assign ${escHtml(label)}`;
      btn.disabled = false;
      btn.onclick = () => submitAssign(row, type);
    }

    async function submitAssign(row, type) {
      if (assignBusy) return;
      assignBusy = true;
      const btn = document.getElementById('assign-modal-confirm');
      const original = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Memproses…';

      try {
        const res = await fetch('../../API/admin/survey/assign_closure.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            assign_type: type,
            vendor: row.vendor || '',
            new_vendor: type === 'ticket' ? 'QA Team' : (row.vendor || ''),
            region: row.region || '',
            cluster_name: row.cluster_name || '',
            cluster_id: row.cluster_id || '',
            fdt_id: row.fdt_id || '',
            pid_feeder: row.pid_feeder || ''
          })
        });
        const data = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
        if (!res.ok || !data.success) throw new Error(data.message || `Gagal assign (HTTP ${res.status}).`);

        closeModal('assign-modal');
        showToast(data.message || 'Assign berhasil.');

        // update baris di memori tanpa reload penuh
        const target = allRows.find(r =>
          (r.cluster_name || '') === (row.cluster_name || '') &&
          (r.fdt_id || '') === (row.fdt_id || '') &&
          (r.pid_feeder || '') === (row.pid_feeder || '') &&
          (r.region || '') === (row.region || '') &&
          (r.vendor || '') === (row.vendor || '')
        );
        if (target) {
          target.survey_status = data.survey_status || '04. NY Progress';
          if (type === 'ticket') target.vendor = data.vendor || 'QA Team';
          target.assign_type = data.assign_type || (type === 'ticket' ? 'QA Team' : 'Vendor');
          target.assign_by = data.assign_by || '';
          target.assign_date = data.assign_date || '';
          target.closure_id = data.closure_id || target.closure_id || '';
        }
        applyFilters();
        if (rawPivotData) renderPivot(rawPivotData, selectedVendors.pivot);
      } catch (e) {
        showToast(e.message || 'Assign gagal.', true);
        btn.disabled = false;
        btn.innerHTML = original;
      } finally {
        assignBusy = false;
      }
    }

    // ── REJECT AREA (khusus PM Closure, status '05. Need Assign') ─────────────────
    let rejectAreaBusy = false;
    let noNeedAreaBusy = false;

    function showRejectInfo(ev, el, pin) {
      if (ev) ev.stopPropagation();
      const key = el.dataset.key || '';
      if (pin && assignPopPinned && assignPopKey === key) {
        hideAssignInfo();
        return;
      }
      hideAssignInfo();

      const remark = (el.dataset.rjRemark || '').trim();
      const date = (el.dataset.rjDate || '').trim();
      const pop = document.createElement('div');
      pop.className = 'assign-pop';
      pop.style.whiteSpace = 'pre-wrap';
      pop.style.overflowWrap = 'anywhere';
      pop.innerHTML = `<div><strong>Reject Remark:</strong> ${escHtml(remark || '—')}</div>` +
        (date ? `<div><strong>Reject Date:</strong> ${escHtml(formatDateTime(date))}</div>` : '');
      document.body.appendChild(pop);

      const rect = el.getBoundingClientRect();
      pop.style.left = Math.max(8, Math.min(rect.left - 100, window.innerWidth - pop.offsetWidth - 8)) + 'px';
      pop.style.top = Math.min(rect.bottom + 6, window.innerHeight - pop.offsetHeight - 8) + 'px';

      assignPopEl = pop;
      assignPopPinned = !!pin;
      assignPopKey = key;
    }

    function openRejectAreaModal(idx) {
      const row = filteredRows[idx];
      if (!row) return;
      if (!IS_PM_CLOSURE || row.survey_status !== NEED_ASSIGN_STATUS) {
        showToast('Reject hanya bisa dilakukan PM (Closure) untuk status 05. Need Assign.', true);
        return;
      }
      document.getElementById('reject-area-modal-subtitle').textContent =
        `${row.cluster_name || '-'} · ${row.fdt_id || 'Tanpa FDT'} · ${row.vendor || '-'}`;
      const ta = document.getElementById('reject-area-remark-input');
      ta.value = '';
      const btn = document.getElementById('reject-area-modal-confirm');
      btn.disabled = false;
      btn.onclick = () => submitRejectArea(row);
      openModal('reject-area-modal');
      ta.focus();
    }

    async function submitRejectArea(row) {
      if (rejectAreaBusy) return;
      const remark = (document.getElementById('reject-area-remark-input').value || '').trim();
      if (!remark) {
        showToast('Remark reject wajib diisi.', true);
        return;
      }
      rejectAreaBusy = true;
      const btn = document.getElementById('reject-area-modal-confirm');
      btn.disabled = true;
      try {
        const res = await fetch('../../API/admin/survey/reject_closure_area.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            remark,
            vendor: row.vendor || '',
            region: row.region || '',
            cluster_name: row.cluster_name || '',
            cluster_id: row.cluster_id || '',
            fdt_id: row.fdt_id || '',
            pid_feeder: row.pid_feeder || ''
          })
        });
        const data = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
        if (!res.ok || !data.success) throw new Error(data.message || `Reject gagal (HTTP ${res.status}).`);

        closeModal('reject-area-modal');
        showToast(data.message || 'Area berhasil di-reject.');
        fetchData(); // refresh pivot, filter & tabel
      } catch (e) {
        showToast(e.message || 'Reject gagal.', true);
        btn.disabled = false;
      } finally {
        rejectAreaBusy = false;
      }
    }

    async function submitNoNeedArea(idx, btn) {
      if (noNeedAreaBusy || !IS_PM_CLOSURE) return;
      const row = filteredRows[idx];
      if (!row || row.survey_status !== NEED_ASSIGN_STATUS) {
        showToast('No Need hanya bisa dilakukan PM (Closure) untuk status 05. Need Assign.', true);
        return;
      }
      noNeedAreaBusy = true;
      if (btn) btn.disabled = true;
      try {
        const res = await fetch('../../API/admin/survey/reject_closure_area.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            mode: 'no_need',
            vendor: row.vendor || '',
            region: row.region || '',
            cluster_name: row.cluster_name || '',
            cluster_id: row.cluster_id || '',
            fdt_id: row.fdt_id || '',
            pid_feeder: row.pid_feeder || ''
          })
        });
        const data = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
        if (!res.ok || !data.success) throw new Error(data.message || `No Need gagal (HTTP ${res.status}).`);

        showToast(data.message || 'Area berhasil ditandai 06. No Need.');
        fetchData(); // refresh pivot, filter & tabel
      } catch (e) {
        showToast(e.message || 'No Need gagal.', true);
        if (btn) btn.disabled = false;
      } finally {
        noNeedAreaBusy = false;
      }
    }

    // ── CHANGE STATUS (04. NY Progress <-> 06. No Need) ──────────────────────────
    // Tombol hanya muncul untuk Admin(Closure), PM (Closure), Super Admin,
    // dan hanya pada baris berstatus 04. NY Progress atau 06. No Need.
    let changeStatusBusy = false;

    function statusToggleHtml(r, idx) {
      if (!CAN_CHANGE_STATUS || !r.closure_id) return '';
      const st = r.survey_status || '';
      if (st !== NY_PROGRESS_STATUS && st !== NO_NEED_STATUS) return '';
      const target = (st === NO_NEED_STATUS) ? NY_PROGRESS_STATUS : NO_NEED_STATUS;
      return `<button class="cell-btn status-toggle" type="button" title="Ubah status menjadi ${escAttr(target)}" onclick="changeSurveyStatus(${idx}, this)"><i class="bi bi-arrow-left-right"></i> Change</button>`;
    }

    async function changeSurveyStatus(idx, btn) {
      if (changeStatusBusy || !CAN_CHANGE_STATUS) return;
      const row = filteredRows[idx];
      if (!row || !row.closure_id || ![NY_PROGRESS_STATUS, NO_NEED_STATUS].includes(row.survey_status)) {
        showToast('Change Status hanya untuk status 04. NY Progress atau 06. No Need.', true);
        return;
      }
      changeStatusBusy = true;
      if (btn) btn.disabled = true;
      try {
        const res = await fetch('../../API/admin/survey/change_survey_status.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ closure_id: row.closure_id })
        });
        const data = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
        if (!res.ok || !data.success) throw new Error(data.message || `Change Status gagal (HTTP ${res.status}).`);

        showToast(data.message || 'Status berhasil diubah.');
        fetchData(); // refresh pivot, filter & tabel
      } catch (e) {
        showToast(e.message || 'Change Status gagal.', true);
        if (btn) btn.disabled = false;
      } finally {
        changeStatusBusy = false;
      }
    }

    // ── PAGINATION ────────────────────────────────────────────────────────────────
    // render pagination
    function renderPagination() {
      const totalPages = Math.ceil(filteredRows.length / PAGE_SIZE) || 1;
      const bar = document.getElementById('pagination-bar');
      const info = document.getElementById('pagination-info');
      const btns = document.getElementById('page-btns');

      if (filteredRows.length <= PAGE_SIZE) {
        bar.style.display = 'none';
        return;
      }
      bar.style.display = '';

      const start = (currentPage - 1) * PAGE_SIZE + 1;
      const end = Math.min(currentPage * PAGE_SIZE, filteredRows.length);
      info.textContent = `Showing ${start}–${end} of ${filteredRows.length.toLocaleString('en-US')}`;

      let pages = [];
      if (totalPages <= 7) {
        pages = Array.from({
          length: totalPages
        }, (_, i) => i + 1);
      } else {
        pages = [1];
        if (currentPage > 3) pages.push('…');
        for (let p = Math.max(2, currentPage - 1); p <= Math.min(totalPages - 1, currentPage + 1); p++) pages.push(p);
        if (currentPage < totalPages - 2) pages.push('…');
        pages.push(totalPages);
      }

      btns.innerHTML = `
    <button class="page-btn" onclick="goPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''}><i class="bi bi-chevron-left"></i></button>
    ${pages.map(p => p === '…'
      ? `<button class="page-btn" disabled>…</button>`
      : `<button class="page-btn ${p === currentPage ? 'active' : ''}" onclick="goPage(${p})">${p}</button>`
    ).join('')}
    <button class="page-btn" onclick="goPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''}><i class="bi bi-chevron-right"></i></button>`;
    }

    // pindah halaman
    function goPage(p) {
      const totalPages = Math.ceil(filteredRows.length / PAGE_SIZE) || 1;
      currentPage = Math.max(1, Math.min(p, totalPages));
      renderDetail();
      renderPagination();
    }

    // ── SORT ──────────────────────────────────────────────────────────────────────
    // sort kolom di detail table
    function sortBy(col) {
      if (sortCol === col) sortDir *= -1;
      else {
        sortCol = col;
        sortDir = 1;
      }

      document.querySelectorAll('table.detail thead th').forEach(th => {
        th.classList.remove('sorted');
        const ic = th.querySelector('.sort-icon');
        if (ic) ic.className = 'sort-icon bi bi-chevron-expand';
      });

      const colMap = {
        permit_id: 0,
        fdt_id: 0,
        cluster_name: 0,
        vendor: 0,
        city: 0,
        survey_status: 0,
        date_plan_survey: 0,
        actual_survey: 0
      };
      // find th by onclick attribute
      document.querySelectorAll('table.detail thead th.sortable').forEach(th => {
        if (th.getAttribute('onclick') === `sortBy('${col}')`) {
          th.classList.add('sorted');
          const ic = th.querySelector('.sort-icon');
          if (ic) ic.className = `sort-icon bi ${sortDir === 1 ? 'bi-chevron-up' : 'bi-chevron-down'}`;
        }
      });

      applyFilters();
    }

    // ── MODAL & LIGHTBOX ─────────────────────────────────────────────────────────
    // parse string path gambar jadi array
    function parsePaths(raw) {
      if (!raw) return [];
      let str = String(raw).trim();
      if (str.startsWith('[')) {
        try {
          return JSON.parse(str).filter(Boolean);
        } catch (e) {}
      }
      return str.split(/[,\n]+/).map(s => s.trim()).filter(Boolean);
    }

    // gabung path gambar dengan base URL
    function resolveImgPath(p) {
      if (!p) return '';
      if (p.startsWith('http://') || p.startsWith('https://') || p.startsWith('/')) return p;
      return IMG_BASE + p;
    }

    // buka modal FAT IDs
    function openFatModal(rowIdx) {
      const r = filteredRows[rowIdx];
      const fats = r.fat_ids || [];
      const sub = document.getElementById('fat-modal-subtitle');
      const list = document.getElementById('fat-modal-list');
      sub.textContent = `Permit ID: ${r.permit_id}`;
      if (!fats.length) {
        list.innerHTML = `<div class="fat-empty"><i class="bi bi-inbox" style="font-size:28px;display:block;margin-bottom:8px;opacity:.35"></i>Tidak ada FAT ID tercatat</div>`;
      } else {
        list.innerHTML = `<table class="fat-table">
      <thead><tr><th>#</th><th>FAT ID</th><th>Permit Date</th><th>Actual Survey</th><th>HP Survey</th></tr></thead>
      <tbody>` +
          fats.map((item, idx) => {
            const fatId = typeof item === 'object' ? (item.fat_id || '—') : item;
            const hpSurvey = typeof item === 'object' ? (item.hp_survey || '') : '';
            const permitDate = typeof item === 'object' ? (item.permit_date || '') : '';
            const surveyTime = typeof item === 'object' ? (item.survey_time || '') : '';
            return `<tr>
          <td style="color:var(--muted);font-size:12px;text-align:center;width:36px;">${idx + 1}</td>
          <td class="fat-id-cell">${escHtml(fatId)}</td>
          <td class="${permitDate ? 'hp-cell' : 'hp-empty'}">${permitDate ? escHtml(permitDate) : '—'}</td>
          <td class="${surveyTime ? 'hp-cell' : 'hp-empty'}">${surveyTime ? escHtml(surveyTime) : '—'}</td>
          <td class="${hpSurvey ? 'hp-cell' : 'hp-empty'}">${hpSurvey ? escHtml(hpSurvey) : '—'}</td>
        </tr>`;
          }).join('') +
          `</tbody></table>`;
      }
      openModal('fat-modal');
    }

    // buka modal gambar survey
    function openImgModal(rowIdx) {
      const r = filteredRows[rowIdx];
      const sub = document.getElementById('img-modal-subtitle');
      sub.textContent = `Permit ID: ${r.permit_id}`;

      const sections = [{
          key: 'image_fat',
          label: 'Image FAT',
          icon: 'bi-geo-alt-fill'
        },
        {
          key: 'image_selfie',
          label: 'Image Selfie',
          icon: 'bi-person-bounding-box'
        },
        {
          key: 'image_evidence',
          label: 'Image Evidence Cuaca',
          icon: 'bi-cloud-sun-fill'
        },
      ];

      let html = '';
      sections.forEach(sec => {
        const paths = parsePaths(r[sec.key]);
        html += `<div class="img-section">
      <div class="img-section-title"><i class="bi ${sec.icon}"></i> ${sec.label}</div>`;
        if (!paths.length) {
          html += `<div class="img-empty">Tidak ada gambar</div>`;
        } else {
          html += `<div class="img-grid">` + paths.map(p => {
            const src = resolveImgPath(p);
            return `<div class="img-thumb-wrap" onclick="openLightbox('${escAttr(src)}')">
          <img src="${escHtml(src)}" alt="" loading="lazy"
               onerror="this.closest('.img-thumb-wrap').innerHTML='<div style=\\'display:flex;align-items:center;justify-content:center;height:100%;color:var(--muted);font-size:11px;padding:8px;text-align:center;\\'><i class=\\'bi bi-image-fill\\'style=\\'font-size:22px;display:block;margin-bottom:4px;\\'></i>${escHtml(p)}</div>'">
          <div class="img-overlay"><i class="bi bi-zoom-in"></i></div>
        </div>`;
          }).join('') + `</div>`;
        }
        html += `</div>`;
      });

      document.getElementById('img-modal-body').innerHTML = html;
      openModal('img-modal');
    }

    // buka modal detail permit
    function openPermitModal(rowIdx) {
      const r = filteredRows[rowIdx];
      const sub = document.getElementById('permit-modal-subtitle');
      const body = document.getElementById('permit-modal-body');

      const fmt = (v) => {
        const s = String(v ?? '').trim();
        return s ? `<div class="permit-field-value">${escHtml(s)}</div>` : `<div class="permit-field-value empty">—</div>`;
      };

      const bakVal = (r.need_new_bak || '').trim().toUpperCase();
      const bak = bakVal === 'Y' ?
        `<div class="permit-field-value">Yes <span style="color:var(--muted);font-weight:500;">(Y)</span></div>` :
        bakVal === 'N' ?
        `<div class="permit-field-value">No <span style="color:var(--muted);font-weight:500;">(N)</span></div>` :
        `<div class="permit-field-value empty">—</div>`;

      const ktpPath = resolveImgPath(r.foto_ktp);
      const ktpCell = ktpPath ?
        `<img class="permit-ktp-thumb" src="${escHtml(ktpPath)}" alt="PIC ID Card" loading="lazy" onclick="openLightbox('${escAttr(ktpPath)}')" onerror="this.outerHTML='<div class=\\'permit-field-value empty\\'>Gambar tidak ditemukan</div>'">` :
        `<div class="permit-field-value empty">—</div>`;

      sub.textContent = `Permit ID: ${r.permit_id}`;
      body.innerHTML = `
    <div class="permit-grid">
      <div class="permit-field">
        <div class="permit-field-label"><i class="bi bi-calendar-event"></i> Permit Date</div>
        ${fmt(r.permit_date)}
      </div>
      <div class="permit-field">
        <div class="permit-field-label"><i class="bi bi-file-earmark-text"></i> Permit Reason</div>
        ${fmt(r.reason)}
      </div>
      <div class="permit-field">
        <div class="permit-field-label"><i class="bi bi-person-badge"></i> PIC</div>
        ${fmt(r.nama_warga)}
      </div>
      <div class="permit-field">
        <div class="permit-field-label"><i class="bi bi-telephone"></i> PIC Phone Number</div>
        ${fmt(r.no_hp)}
      </div>
      <div class="permit-field">
        <div class="permit-field-label"><i class="bi bi-credit-card"></i> PIC ID Card</div>
        ${ktpCell}
      </div>
      <div class="permit-field">
        <div class="permit-field-label"><i class="bi bi-box-seam"></i> Need New BAK</div>
        ${bak}
      </div>
    </div>`;
      openModal('permit-modal');
    }

    // ── CLOSURE DETAIL MODAL + MAP ───────────────────────────────────────────────
    let closureCurrent = []; // closure_details dari baris yang sedang dibuka
    let closureMap = null;
    let closureMapLayer = null;

    // parse "lat, lng" → {lat, lng} atau null
    function parseCoord(raw) {
      if (!raw) return null;
      const nums = String(raw).match(/-?\d+(?:\.\d+)?/g);
      if (!nums || nums.length < 2) return null;
      let lat = parseFloat(nums[0]),
        lng = parseFloat(nums[1]);
      if (Math.abs(lat) > 90 && Math.abs(lng) <= 90) {
        const t = lat;
        lat = lng;
        lng = t;
      } // kebalik
      if (isNaN(lat) || isNaN(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return null;
      return {
        lat,
        lng
      };
    }

    // tombol evidence (bisa lebih dari 1 gambar per kolom)
    function evidenceCell(raw) {
      const paths = parsePaths(raw);
      if (!paths.length) return `<span class="cell-btn none">—</span>`;
      return paths.map((p, i) =>
        `<button class="cell-btn img" onclick="openLightbox('${escAttr(resolveImgPath(p))}')"><i class="bi bi-image"></i> ${paths.length > 1 ? 'Lihat ' + (i + 1) : 'Lihat'}</button>`
      ).join(' ');
    }

    // state
    let closureCurrentId = '';
    let closureCurrentCluster = ''; // nama cluster closure yang dibuka (untuk nama file Excel)
    let closureCurrentStatus = ''; // survey_status closure yang sedang dibuka (approve/reject hanya saat '02. Waiting Approval')
    let closureActionIdx = -1; // index baris yang sedang mengisi remark approval/reject
    let closureActionType = ''; // 'Approved' | 'Rejected'
    let closureRollbackIdx = -1; // index baris popup yang sedang mengisi reason roll back (PM Closure)
    let closureBusy = false;
    // mode popup: 'view' (default) atau 'vendorEdit' (Vendor Closure pilih baris yang di-unlock)
    let closureEditMode = false;
    let vendorEditSel = {}; // key (tracing_id) → { checked, remark }
    let closureEditBusy = false;
    // pilihan request roll back Vendor (Closure)
    let vendorRollbackIdx = -1;
    let vendorRollbackRow = null;
    let vendorRollbackBusy = false;

    // sel kolom Lock Status (read-only; request/approve unlock sudah dihapus)
    function lockStatusCell(d) {
      const lock = (d.lock_status || 'lock').trim().toLowerCase();
      const remark = (d.lock_remark || '').trim();

      if (lock === 'unlock' || lock === 'unlocked') {
        const ld = d.lock_date ? `<div class="act-remark"><i class="bi bi-clock"></i> ${escHtml(formatDateTime(d.lock_date))}</div>` : '';
        return `<td class="lock-cell"><span class="lock-badge unlock"><i class="bi bi-unlock-fill"></i> Unlocked</span>${ld}${
          remark ? `<div class="act-remark">${escHtml(remark)}</div>` : ''
        }</td>`;
      }

      if (lock === 'requested') {
        const ld = d.lock_date ? `<div class="act-remark"><i class="bi bi-clock"></i> ${escHtml(formatDateTime(d.lock_date))}</div>` : '';
        return `<td class="lock-cell"><span class="lock-badge requested"><i class="bi bi-hourglass-split"></i> Requested</span>${ld}${
          remark ? `<div class="act-remark">${escHtml(remark)}</div>` : ''
        }</td>`;
      }

      return `<td class="lock-cell"><span class="lock-badge locked"><i class="bi bi-lock-fill"></i> Locked</span></td>`;
    }

    // sel kolom Action (hanya Admin Closure)
    function actionCell(d, idx) {
      const st = (d.approval_status || '').trim();
      const badge = st === 'Approved' ? `<span class="act-badge ok"><i class="bi bi-check-circle-fill"></i> Approved</span>` :
        st === 'Rejected' ? `<span class="act-badge no"><i class="bi bi-x-circle-fill"></i> Rejected</span>` : '';
      const dt = d.approval_date ? `<div class="act-remark"><i class="bi bi-clock"></i> ${escHtml(formatDateTime(d.approval_date))}</div>` : '';
      const remarkVal = (d.approval_remark || d.reject_remark || '').trim();
      const remark = remarkVal ? `<div class="act-remark">${escHtml(remarkVal)}</div>` : '';

      if (closureActionIdx === idx) {
        const isReject = closureActionType === 'Rejected';
        const placeholder = isReject ? 'Remark reject (wajib diisi)' : 'Remark (opsional)';
        const btnClass = isReject ? 'reject' : 'approve';
        const btnIcon = isReject ? 'bi-send' : 'bi-check-lg';
        const btnLabel = isReject ? 'Kirim Reject' : 'Kirim Approve';
        return `<td class="act-cell">
      <textarea class="act-textarea" id="approval-remark-input" placeholder="${placeholder}">${escHtml(remarkVal)}</textarea>
      <div class="act-btns">
        <button class="btn-act ${btnClass}" onclick="submitApproval(${idx},'${closureActionType}')"><i class="bi ${btnIcon}"></i> ${btnLabel}</button>
        <button class="btn-act cancel" onclick="cancelApprovalAction()">Batal</button>
      </div></td>`;
      }
      // Sudah Approved / Rejected → final: tombol tidak ditampilkan lagi
      if (st === 'Approved' || st === 'Rejected') {
        return `<td class="act-cell">${badge}${dt}${remark}</td>`;
      }
      // Approve/Reject hanya boleh saat status closure = 02. Waiting Approval
      if (closureCurrentStatus !== WAITING_APPROVAL_STATUS) {
        return `<td class="act-cell"><div class="act-remark"><i class="bi bi-lock-fill"></i> Menunggu status ${WAITING_APPROVAL_STATUS}</div></td>`;
      }
      return `<td class="act-cell">
    <div class="act-btns">
      <button class="btn-act approve" onclick="startApprovalAction(${idx},'Approved')"><i class="bi bi-check-lg"></i> Approve</button>
      <button class="btn-act reject" onclick="startApprovalAction(${idx},'Rejected')"><i class="bi bi-x-lg"></i> Reject</button>
    </div></td>`;
    }

    // ── ROLL BACK COLUMN DI POPUP CLOSURE (khusus PM (Closure)) ──────────────────
    // Rollback berlaku untuk satu closure (summary_closure), jadi tombol di setiap
    // baris detail memanggil aksi yang sama untuk closure yang sedang dibuka.
    function currentClosureRow() {
      return allRows.find(x => x.closure_id === closureCurrentId) || null;
    }

    function closureRollbackCell(idx) {
      const row = currentClosureRow();
      const isRolledBack = ['rollback', 'approved'].includes((row?.rollback_status || '').trim().toLowerCase());
      const rbDate = row?.rollback_date ? formatDateTime(row.rollback_date) : '';
      const rbRemark = (row?.rollback_remark || '').trim();
      const rbInfo = isRolledBack ?
        `<div class="act-remark"><i class="bi bi-arrow-counterclockwise"></i> Rolled Back${rbDate ? ' · ' + escHtml(rbDate) : ''}</div>` +
        (rbRemark ? `<div class="act-remark">${escHtml(rbRemark)}</div>` : '') : '';

      if (closureRollbackIdx === idx) {
        return `<td class="rollback-cell">
      <textarea class="act-textarea" id="closure-rollback-reason" placeholder="Reason roll back (wajib diisi)"></textarea>
      <div class="act-btns">
        <button class="btn-act rollback" onclick="submitClosureRollback()"><i class="bi bi-send"></i> Kirim</button>
        <button class="btn-act cancel" onclick="cancelClosureRollback()">Batal</button>
      </div></td>`;
      }

      // Tombol hanya saat status closure 02. Waiting Approval / 01. Approved
      if ([WAITING_APPROVAL_STATUS, APPROVED_STATUS].includes(closureCurrentStatus)) {
        return `<td class="rollback-cell">
      <button class="btn-act rollback" title="Roll Back ke ${ON_PROGRESS_STATUS}" onclick="startClosureRollback(${idx})"><i class="bi bi-arrow-counterclockwise"></i> Roll Back</button>
      ${rbInfo}</td>`;
      }

      return `<td class="rollback-cell">${rbInfo || '<span class="cell-btn none">—</span>'}</td>`;
    }

    function startClosureRollback(idx) {
      if (!CAN_ROLLBACK) return;
      if (![WAITING_APPROVAL_STATUS, APPROVED_STATUS].includes(closureCurrentStatus)) {
        showToast('Roll Back hanya untuk status ' + WAITING_APPROVAL_STATUS + ' atau ' + APPROVED_STATUS, true);
        return;
      }
      closureRollbackIdx = idx;
      closureRejectIdx = -1;
      renderClosureTable();
      const ta = document.getElementById('closure-rollback-reason');
      if (ta) ta.focus();
    }

    function cancelClosureRollback() {
      closureRollbackIdx = -1;
      renderClosureTable();
    }

    async function submitClosureRollback() {
      if (closureBusy || !CAN_ROLLBACK) return;
      const row = currentClosureRow();
      if (!row) return;
      const reason = (document.getElementById('closure-rollback-reason')?.value || '').trim();
      if (!reason) {
        showToast('Reason roll back wajib diisi.', true);
        return;
      }
      closureBusy = true;
      document.querySelectorAll('#closure-modal-table .btn-act').forEach(b => b.disabled = true);
      try {
        const res = await fetch('../../API/admin/survey/rollback_closure.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            closure_id: row.closure_id,
            reason
          })
        });
        const data = await res.json().catch(() => ({
          success: false,
          message: 'Respons server tidak valid.'
        }));
        if (!res.ok || !data.success) throw new Error(data.message || 'Roll Back gagal (HTTP ' + res.status + ').');

        row.survey_status = data.survey_status || ON_PROGRESS_STATUS;
        row.rollback_status = data.rollback_status || 'rollback';
        row.rollback_remark = data.rollback_remark || reason;
        row.rollback_date = data.rollback_date || '';
        closureCurrentStatus = row.survey_status;
        (row.closure_details || []).forEach(d => {
          d.survey_status = closureCurrentStatus;
        });
        closureRollbackIdx = -1;
        showToast(data.message || 'Roll Back berhasil.');
      } catch (e) {
        showToast(e.message, true);
      } finally {
        closureBusy = false;
        renderClosureTable();
        fetchData(); // refresh tabel utama + pivot setelah status jadi 03. On Progress
      }
    }

    // Date Time = waktu survey (survey_time); '' bila kosong
    function latestDateTime(d) {
      return (d.survey_time || '').toString().trim();
    }

    // Download popup closure ke Excel (tanpa kolom image)
    function downloadClosureExcel() {
      if (typeof XLSX === 'undefined') {
        showToast('Library Excel (SheetJS) gagal dimuat. Cek koneksi internet.', true);
        return;
      }
      if (!closureCurrent.length) {
        showToast('Tidak ada data closure untuk di-download.', true);
        return;
      }
      const rows = closureCurrent.map((d, i) => {
        // detail_closure.location tersimpan "lat, lng" (mis. -6.2199031, 106.6229961)
        // → dipecah jadi dua kolom angka di Excel.
        const c = parseCoord(d.location);
        const r = {
          'No': i + 1,
          'Tracing ID': d.tracing_id || '',
          'Total Core': d.tracing_core || '',
          'Total Point': d.total_point ?? '',
          'Latitude': c ? c.lat : '',
          'Longitude': c ? c.lng : '',
          'Date Time': latestDateTime(d) || '',
          'Lock Status': (d.lock_status || 'lock'),
          'Lock Remark': d.lock_remark || '',
          'Lock Date': d.lock_date || ''
        };
        if (CAN_APPROVE) {
          r['Approval Status'] = d.approval_status || '';
          r['Approval Remark'] = d.approval_remark || d.reject_remark || '';
          r['Approval Date'] = d.approval_date || '';
          r['Approval By'] = d.approval_by || '';
        }
        return r;
      });
      const ws = XLSX.utils.json_to_sheet(rows);
      // Latitude/Longitude: tampil 7 desimal seperti data asli (-6.2199031)
      const keys = Object.keys(rows[0]);
      ['Latitude', 'Longitude'].forEach(k => {
        const col = keys.indexOf(k);
        if (col < 0) return;
        for (let r = 1; r <= rows.length; r++) {
          const cell = ws[XLSX.utils.encode_cell({ r, c: col })];
          if (cell && cell.t === 'n') cell.z = '0.0000000';
        }
      });
      ws['!cols'] = Object.keys(rows[0]).map(k => ({
        wch: Math.min(40, Math.max(k.length + 2, ...rows.map(r => String(r[k] ?? '').length + 2)))
      }));
      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Closure Detail');
      const safe = v => String(v || '').replace(/[^A-Za-z0-9_-]+/g, '_').replace(/^_+|_+$/g, '');
      const name = ['Closure_Detail', safe(closureCurrentId), safe(closureCurrentCluster)].filter(Boolean).join('_') + '.xlsx';
      XLSX.writeFile(wb, name);
    }

    // render tabel di pop up closure
    function renderClosureTable() {
      if (closureApprovalMode) return renderClosureApprovalTable();
      const edit = closureEditMode === true;

      const rows = closureCurrent.map((d, idx) => {
        const c = parseCoord(d.location);
        const locCell = d.location ?
          `<div class="loc-cell"><span class="coord">${escHtml(d.location)}</span>` +
          (c ? `<button class="loc-btn" title="Tampilkan titik di peta" onclick="showPointMap(${idx})"><i class="bi bi-geo-alt-fill"></i></button>` : '') +
          `</div>` :
          '<span style="color:var(--muted)">-</span>';

        if (edit) {
          const key = closureEditKey(d, idx);
          const sel = vendorEditSel[key] || { checked: false, remark: '' };
          const checkbox = d.tracing_id ?
            `<input type="checkbox" class="closure-check" ${sel.checked ? 'checked' : ''} onchange="toggleVendorEditRow(${idx}, this.checked)">` :
            '<span class="muted" title="Tracing ID kosong">-</span>';
          const remarkCell = sel.checked ?
            `<td class="edit-remark-cell"><textarea class="act-textarea" id="vendor-edit-remark-${idx}" placeholder="Remark (wajib diisi)" oninput="setVendorEditRemark(${idx}, this.value)">${escHtml(sel.remark)}</textarea></td>` :
            `<td class="edit-remark-cell"><span style="color:var(--muted)">-</span></td>`;
          return `<tr class="${sel.checked ? 'row-selected' : ''}">
      <td class="center">${checkbox}</td>
      <td class="center muted">${idx + 1}</td>
      <td class="mono">${escHtml(d.tracing_id || '-')}</td>
      <td>${escHtml(d.tracing_core || '-')}</td>
      <td>${(d.total_point ?? '') === '' ? '-' : escHtml(d.total_point)}</td>
      <td>${evidenceCell(d.image_before)}</td>
      <td>${evidenceCell(d.image_after)}</td>
      <td>${locCell}</td>
      <td class="muted" style="white-space:nowrap;">${escHtml(formatDateTime(latestDateTime(d)) || '-')}</td>
      ${lockStatusCell(d)}
      ${remarkCell}
    </tr>`;
        }

        return `<tr>
      <td class="center muted">${idx + 1}</td>
      <td class="mono">${escHtml(d.tracing_id || '-')}</td>
      <td>${escHtml(d.tracing_core || '-')}</td>
      <td>${(d.total_point ?? '') === '' ? '-' : escHtml(d.total_point)}</td>
      <td>${evidenceCell(d.image_before)}</td>
      <td>${evidenceCell(d.image_after)}</td>
      <td>${locCell}</td>
      <td class="muted" style="white-space:nowrap;">${escHtml(formatDateTime(latestDateTime(d)) || '-')}</td>
      ${lockStatusCell(d)}
      ${CAN_APPROVE ? actionCell(d, idx) : ''}
      ${CAN_ROLLBACK ? closureRollbackCell(idx) : ''}
    </tr>`;
      }).join('');

      const head = edit ?
        `<th class="center">Pilih</th><th>#</th><th>Tracing ID</th><th>Total Core</th><th>Total Point</th><th>Evidence Before</th><th>Evidence After</th><th>Location</th><th>Date Time</th><th>Lock Status</th><th>Remark</th>` :
        `<th>#</th><th>Tracing ID</th><th>Total Core</th><th>Total Point</th><th>Evidence Before</th><th>Evidence After</th><th>Location</th><th>Date Time</th><th>Lock Status</th>${CAN_APPROVE ? '<th>Action</th>' : ''}${CAN_ROLLBACK ? '<th>Roll Back</th>' : ''}`;

      document.getElementById('closure-modal-table').innerHTML = `<table class="closure-table">
    <thead><tr>${head}</tr></thead>
    <tbody>${rows}</tbody></table>`;
    }

    // tabel popup mode approval PM: hanya baris yang di-request + kolom Action
    function renderClosureApprovalTable() {
      const rows = closureCurrent.map((d, idx) => {
        const c = parseCoord(d.location);
        const locCell = d.location ?
          `<div class="loc-cell"><span class="coord">${escHtml(d.location)}</span>` +
          (c ? `<button class="loc-btn" title="Tampilkan titik di peta" onclick="showPointMap(${idx})"><i class="bi bi-geo-alt-fill"></i></button>` : '') +
          `</div>` :
          '<span style="color:var(--muted)">-</span>';
        return `<tr>
      <td class="center muted">${idx + 1}</td>
      <td class="mono">${escHtml(d.tracing_id || '-')}</td>
      <td>${escHtml(d.tracing_core || '-')}</td>
      <td>${(d.total_point ?? '') === '' ? '-' : escHtml(d.total_point)}</td>
      <td>${evidenceCell(d.image_before)}</td>
      <td>${evidenceCell(d.image_after)}</td>
      <td>${locCell}</td>
      <td class="muted" style="white-space:nowrap;">${escHtml(formatDateTime(latestDateTime(d)) || '-')}</td>
      ${lockStatusCell(d)}
      <td style="white-space:normal;min-width:180px;max-width:260px;word-break:break-word;">${escHtml((d.lock_remark || '').trim() || '-')}</td>
      ${pmEditActionCell(d, idx)}
    </tr>`;
      }).join('');
      document.getElementById('closure-modal-table').innerHTML = `<table class="closure-table">
    <thead><tr><th>#</th><th>Tracing ID</th><th>Total Core</th><th>Total Point</th><th>Evidence Before</th><th>Evidence After</th><th>Location</th><th>Date Time</th><th>Lock Status</th><th>Rollback Remark</th><th>Action</th></tr></thead>
    <tbody>${rows || '<tr><td colspan="11" class="center muted">Tidak ada closure yang menunggu approval.</td></tr>'}</tbody></table>`;
    }

    function startApprovalAction(idx, status) {
      closureActionIdx = idx;
      closureActionType = status;
      renderClosureTable();
      const ta = document.getElementById('approval-remark-input');
      if (ta) ta.focus();
    }

    function cancelApprovalAction() {
      closureActionIdx = -1;
      closureActionType = '';
      renderClosureTable();
    }

    // backward compat (jika masih ada referensi lama)
    function startReject(idx) { startApprovalAction(idx, 'Rejected'); }
    function cancelReject() { cancelApprovalAction(); }

    // kirim approve / reject ke server
    async function submitApproval(idx, status) {
      if (closureBusy) return;
      const d = closureCurrent[idx];
      if (['Approved', 'Rejected'].includes((d.approval_status || '').trim())) return; // sudah final
      if (closureCurrentStatus !== WAITING_APPROVAL_STATUS) {
        showToast('Approve/Reject hanya untuk status ' + WAITING_APPROVAL_STATUS, true);
        return;
      }
      const remark = (document.getElementById('approval-remark-input')?.value || '').trim();
      if (status === 'Rejected' && !remark) {
        showToast('Remark wajib diisi untuk Reject', true);
        return;
      }
      let promoted = '';
      closureBusy = true;
      document.querySelectorAll('#closure-modal-table .btn-act').forEach(b => b.disabled = true);
      try {
        const res = await fetch('../../API/admin/survey/update_closure_approval.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            closure_id: closureCurrentId,
            tracing_id: d.tracing_id,
            approval_status: status,
            approval_remark: remark,
            reject_remark: remark
          })
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'HTTP ' + res.status);
        d.approval_status = status;
        d.approval_remark = data.approval_remark ?? remark;
        d.reject_remark = data.approval_remark ?? remark; // backward compat
        d.approval_date = data.approval_date || '';
        d.approval_by = data.approval_by || '';
        closureActionIdx = -1;
        closureActionType = '';
        promoted = data.survey_status || '';
        showToast(promoted ? 'Semua closure sudah diproses — status naik ke ' + promoted :
          (status === 'Approved' ? 'Closure di-approve' : 'Closure di-reject'));
      } catch (e) {
        showToast(e.message, true);
      } finally {
        closureBusy = false;
        if (promoted) {
          // status naik ke 01. Approved → update baris lokal + modal, lalu muat ulang pivot
          closureCurrentStatus = promoted;
          const row = allRows.find(x => x.closure_id === closureCurrentId);
          if (row) row.survey_status = promoted;
        }
        renderClosureTable();
        renderDetail(); // refresh warna & angka kolom Closure
        if (promoted) fetchData(); // refresh pivot & filter
        try { window.parent.postMessage({ type: 'closure-notif-refresh' }, '*'); } catch (_) {} // badge lonceng
      }
    }

    // buka modal detail closure
    // mode: 'view' (default) | 'vendorEdit' (Vendor Closure - pilih baris yang di-unlock)
    function openClosureModal(rowIdx, mode) {
      const r = filteredRows[rowIdx];
      if (!r) return;
      closureApprovalMode = (mode === 'pmApprove') && CAN_APPROVE_ROLLBACK;
      pmRejectTid = '';
      closureCurrent = closureApprovalMode ? pendingEditDetails(r) : (r.closure_details || []);
      closureCurrentId = r.closure_id || '';
      closureCurrentCluster = r.cluster_name || '';
      closureCurrentStatus = r.survey_status || '';
      closureActionIdx = -1;
      closureActionType = '';
      closureRollbackIdx = -1;
      closureEditMode = (mode === 'vendorEdit') && CAN_REQUEST_ROLLBACK;
      vendorEditSel = {};

      const titleEl = document.querySelector('#closure-modal .modal-title');
      if (titleEl) {
        titleEl.innerHTML = closureEditMode ?
          '<i class="bi bi-pencil-square"></i> Edit Existing Closure' :
          (closureApprovalMode ?
            '<i class="bi bi-inbox"></i> Roll Back Request · Edit Existing Closure' :
            '<i class="bi bi-diagram-3"></i> Closure Detail');
      }

      document.getElementById('closure-modal-subtitle').textContent = closureEditMode ?
        `${r.closure_id || ''} - ${r.cluster_name || ''} - Centang closure yang perlu di-unlock, lalu isi remark.` :
        closureApprovalMode ?
        `${r.closure_id || ''} - ${r.cluster_name || ''} - ${closureCurrent.length} closure menunggu approval unlock.` :
        `${r.closure_id ? 'Closure ID: ' + r.closure_id + ' - ' : ''}${r.cluster_name || ''} - FDT ${r.fdt_id || '-'} - ${closureCurrent.length} closure`;

      document.getElementById('closure-edit-actions').classList.toggle('show', closureEditMode);
      ['btn-show-map', 'btn-download-xlsx', 'map-info'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.style.display = closureEditMode ? 'none' : '';
      });

      renderClosureTable();

      const validCount = closureCurrent.filter(d => parseCoord(d.location)).length;
      document.getElementById('btn-show-map').disabled = validCount < 2;
      document.getElementById('map-info').textContent = validCount < 2 ?
        'Jalur butuh minimal 2 closure dengan koordinat valid.' :
        `${validCount} titik koordinat valid.`;
      document.getElementById('closure-map-wrap').style.display = 'none';

      openModal('closure-modal');
    }

    // ── VENDOR (CLOSURE) REQUEST ROLL BACK ──────────────────────────────────────
    function openVendorRollbackChoice(idx) {
      if (!CAN_REQUEST_ROLLBACK) return;
      const r = filteredRows[idx];
      if (!r || !r.closure_id) {
        showToast('Closure ini belum memiliki Closure ID.', true);
        return;
      }
      const st = r.survey_status || '';
      if (![ON_PROGRESS_STATUS, WAITING_APPROVAL_STATUS, APPROVED_STATUS].includes(st)) {
        showToast('Request roll back hanya untuk status 03 / 02 / 01.', true);
        return;
      }
      vendorRollbackIdx = idx;
      vendorRollbackRow = r;
      document.getElementById('vendor-rollback-subtitle').textContent =
        `${r.closure_id} - ${r.cluster_name || '-'} - FDT ${r.fdt_id || '-'}`;
      openModal('vendor-rollback-modal');
    }

    function startVendorRollbackAdd() {
      const r = vendorRollbackRow;
      if (!r) return;
      closeModal('vendor-rollback-modal');
      document.getElementById('rollback-modal-subtitle').textContent =
        `${r.closure_id} - ${r.cluster_name || '-'} - FDT ${r.fdt_id || '-'}`;
      document.getElementById('rollback-modal-title').innerHTML =
        '<i class="bi bi-plus-circle"></i> Add New Closure';
      document.getElementById('rollback-modal-desc').innerHTML =
        'Status akan kembali ke <strong>03. On Progress</strong> agar surveyor dapat menambah closure baru. Isi remark permintaan:';
      const ta = document.getElementById('rollback-reason-input');
      ta.value = '';
      ta.placeholder = 'Remark / alasan menambah closure (wajib diisi)';
      const btn = document.getElementById('rollback-modal-confirm');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-send"></i> Submit Request';
      btn.onclick = () => submitVendorRollbackAdd(r);
      openModal('rollback-modal');
      ta.focus();
    }

    async function submitVendorRollbackAdd(row) {
      if (vendorRollbackBusy) return;
      const remark = (document.getElementById('rollback-reason-input')?.value || '').trim();
      if (!remark) {
        showToast('Remark / alasan roll back wajib diisi.', true);
        return;
      }
      vendorRollbackBusy = true;
      const btn = document.getElementById('rollback-modal-confirm');
      btn.disabled = true;
      try {
        const res = await fetch('../../API/admin/survey/request_rollback_closure.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'add', closure_id: row.closure_id, remark })
        });
        const data = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
        if (!res.ok || !data.success) throw new Error(data.message || `Request roll back gagal (HTTP ${res.status}).`);

        closeModal('rollback-modal');
        showToast(data.message || 'Request roll back terkirim.');
        // Request hanya PENDING: status/lock belum berubah sebelum PM approve.
        const target = allRows.find(x => x.closure_id === row.closure_id);
        if (target) target.rollback_request = data.rollback_request || null;
        fetchData();
      } catch (e) {
        showToast(e.message || 'Request roll back gagal.', true);
        btn.disabled = false;
      } finally {
        vendorRollbackBusy = false;
      }
    }

    function startVendorRollbackEdit() {
      const idx = vendorRollbackIdx;
      if (idx < 0 || !vendorRollbackRow) return;
      closeModal('vendor-rollback-modal');
      openClosureModal(idx, 'vendorEdit');
    }

    function closureEditKey(d, idx) {
      return (d && d.tracing_id) ? d.tracing_id : ('__row_' + idx);
    }

    function toggleVendorEditRow(idx, checked) {
      if (!closureEditMode) return;
      const d = closureCurrent[idx];
      if (!d) return;
      if (checked && !d.tracing_id) {
        showToast('Baris ini tidak punya Tracing ID, tidak bisa di-unlock.', true);
        renderClosureTable();
        return;
      }
      const key = closureEditKey(d, idx);
      if (!vendorEditSel[key]) vendorEditSel[key] = { checked: false, remark: '' };
      vendorEditSel[key].checked = !!checked;
      renderClosureTable();
      if (checked) {
        const ta = document.getElementById('vendor-edit-remark-' + idx);
        if (ta) ta.focus();
      }
    }

    function setVendorEditRemark(idx, value) {
      const d = closureCurrent[idx];
      if (!d) return;
      const key = closureEditKey(d, idx);
      if (!vendorEditSel[key]) vendorEditSel[key] = { checked: true, remark: '' };
      vendorEditSel[key].remark = String(value || '');
    }

    async function submitVendorEditUnlock() {
      if (!CAN_REQUEST_ROLLBACK || !closureEditMode || closureEditBusy) return;
      const items = [];
      closureCurrent.forEach((d, idx) => {
        const key = closureEditKey(d, idx);
        const sel = vendorEditSel[key];
        if (!sel || !sel.checked) return;
        items.push({
          tracing_id: d.tracing_id || '',
          remark: String(sel.remark || '').trim()
        });
      });
      if (!items.length) {
        showToast('Centang minimal satu closure yang akan di-unlock.', true);
        return;
      }
      if (items.some(it => !it.tracing_id)) {
        showToast('Ada baris terpilih tanpa Tracing ID. Batalkan pilihan tersebut.', true);
        return;
      }
      if (items.some(it => !it.remark)) {
        showToast('Remark wajib diisi untuk setiap closure yang dipilih.', true);
        return;
      }
      closureEditBusy = true;
      const btn = document.getElementById('closure-edit-submit');
      if (btn) btn.disabled = true;
      try {
        const res = await fetch('../../API/admin/survey/request_rollback_closure.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'edit', closure_id: closureCurrentId, items })
        });
        const data = await res.json().catch(() => ({ success: false, message: 'Respons server tidak valid.' }));
        if (!res.ok || !data.success) throw new Error(data.message || `Submit unlock gagal (HTTP ${res.status}).`);

        // Request hanya PENDING: unlock & status baru terjadi setelah PM approve.
        const target = allRows.find(x => x.closure_id === closureCurrentId);
        if (target) target.rollback_request = data.rollback_request || null;
        closureEditMode = false;
        vendorEditSel = {};
        closeModal('closure-modal');
        showToast(data.message || 'Request unlock terkirim. Menunggu approval PM (Closure).');
        fetchData();
      } catch (e) {
        showToast(e.message || 'Submit unlock gagal.', true);
      } finally {
        closureEditBusy = false;
        if (btn) btn.disabled = false;
        if (closureEditMode) renderClosureTable();
      }
    }

    // siapkan peta Leaflet (dibuat sekali, dipakai ulang)
    function prepareMap() {
      if (typeof L === 'undefined') {
        document.getElementById('map-info').textContent = 'Library peta (Leaflet) gagal dimuat. Cek koneksi internet.';
        return false;
      }
      document.getElementById('closure-map-wrap').style.display = 'block';
      if (!closureMap) {
        closureMap = L.map('closure-map');
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 19,
          attribution: '&copy; OpenStreetMap contributors'
        }).addTo(closureMap);
      }
      if (closureMapLayer) closureMapLayer.remove();
      closureMapLayer = L.layerGroup().addTo(closureMap);
      closureMap.invalidateSize();
      return true;
    }

    function pinIcon(n) {
      return L.divIcon({
        className: '',
        html: `<div class="map-pin">${n}</div>`,
        iconSize: [26, 26],
        iconAnchor: [13, 13]
      });
    }

    // tampilkan 1 titik
    function showPointMap(idx) {
      const d = closureCurrent[idx],
        c = parseCoord(d && d.location);
      if (!c || !prepareMap()) return;
      L.marker([c.lat, c.lng], {
          icon: pinIcon(idx + 1)
        }).addTo(closureMapLayer)
        .bindPopup(`<b>${escHtml(d.tracing_id || 'Closure ' + (idx + 1))}</b><br>${escHtml(d.location)}`).openPopup();
      closureMap.setView([c.lat, c.lng], 17);
      document.getElementById('map-info').textContent = `Titik #${idx + 1}: ${d.tracing_id || ''}`;
      document.getElementById('closure-map-wrap').scrollIntoView({
        behavior: 'smooth',
        block: 'nearest'
      });
    }

    // tampilkan jalur antar titik (urut sesuai baris tabel)
    async function showRouteMap() {
      const pts = [];
      closureCurrent.forEach((d, idx) => {
        const c = parseCoord(d.location);
        if (c) pts.push({
          ...c,
          n: idx + 1,
          label: d.tracing_id || ('Closure ' + (idx + 1)),
          loc: d.location
        });
      });
      if (pts.length < 2 || !prepareMap()) return;

      pts.forEach(pt => L.marker([pt.lat, pt.lng], {
          icon: pinIcon(pt.n)
        }).addTo(closureMapLayer)
        .bindPopup(`<b>${escHtml(pt.label)}</b><br>${escHtml(pt.loc)}`));
      const bounds = L.latLngBounds(pts.map(pt => [pt.lat, pt.lng]));
      closureMap.fitBounds(bounds, {
        padding: [40, 40]
      });
      document.getElementById('closure-map-wrap').scrollIntoView({
        behavior: 'smooth',
        block: 'nearest'
      });

      const info = document.getElementById('map-info');
      info.textContent = 'Memuat jalur jalan...';
      const btn = document.getElementById('btn-show-map');
      btn.disabled = true;
      try {
        // OSRM (OpenStreetMap routing) — koordinat format lng,lat
        const coords = pts.map(pt => `${pt.lng},${pt.lat}`).join(';');
        const res = await fetch(`https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson`);
        const data = await res.json();
        if (data.code !== 'Ok' || !data.routes.length) throw new Error(data.code || 'no route');
        const route = data.routes[0];
        const line = L.geoJSON(route.geometry, {
          style: {
            color: '#1ABC9C',
            weight: 5,
            opacity: .9
          }
        }).addTo(closureMapLayer);
        closureMap.fitBounds(line.getBounds(), {
          padding: [40, 40]
        });
        info.textContent = `Jarak rute ± ${(route.distance / 1000).toFixed(2)} km · estimasi ${Math.round(route.duration / 60)} menit (kendaraan)`;
      } catch (e) {
        // fallback: garis lurus putus-putus
        L.polyline(pts.map(pt => [pt.lat, pt.lng]), {
          color: '#e05252',
          weight: 4,
          dashArray: '8 8'
        }).addTo(closureMapLayer);
        info.textContent = 'Rute jalan tidak tersedia, ditampilkan garis lurus antar titik.';
      } finally {
        btn.disabled = false;
      }
    }

    // buka modal
    function openModal(id) {
      document.getElementById(id).classList.add('open');
      document.body.style.overflow = 'hidden';
    }
    // tutup modal
    function closeModal(id) {
      document.getElementById(id).classList.remove('open');
      document.body.style.overflow = '';
    }
    // tutup modal kalau klik area luar
    function closeModalOnBackdrop(e, id) {
      if (e.target.id === id) closeModal(id);
    }

    // buka lightbox gambar
    function openLightbox(src) {
      const lb = document.getElementById('lightbox');
      document.getElementById('lightbox-img').src = src;
      lb.classList.add('open');
    }
    // tutup lightbox
    function closeLightbox() {
      document.getElementById('lightbox').classList.remove('open');
      document.getElementById('lightbox-img').src = '';
    }
    // Close lightbox on Escape key
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') {
        closeLightbox();
        ['fat-modal', 'img-modal', 'permit-modal', 'closure-modal'].forEach(id => closeModal(id));
      }
    });

    // ── HELPERS ───────────────────────────────────────────────────────────────────
    // escape karakter HTML
    function escHtml(str) {
      return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    // escape karakter untuk atribut HTML
    function escAttr(str) {
      return String(str ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
    }
    // ── WEATHER FORECAST PILL ─────────────────────────────────────────────────────
    // render pill cuaca
    function renderForecast(val) {
      const map = {
        'Clear': {
          icon: 'bi-sun-fill',
          color: '#b45309',
          bg: '#fef9c3',
          label: 'Clear'
        },
        'Partly Cloudy': {
          icon: 'bi-cloud-sun-fill',
          color: '#0369a1',
          bg: '#e0f2fe',
          label: 'Partly Cloudy'
        },
        'Cloudy': {
          icon: 'bi-cloud-fill',
          color: '#475569',
          bg: '#f1f5f9',
          label: 'Cloudy'
        },
        'Foggy': {
          icon: 'bi-cloud-fog2-fill',
          color: '#64748b',
          bg: '#f8fafc',
          label: 'Foggy'
        },
        'Drizzle': {
          icon: 'bi-cloud-drizzle-fill',
          color: '#0284c7',
          bg: '#e0f2fe',
          label: 'Drizzle'
        },
        'Rainy': {
          icon: 'bi-cloud-rain-fill',
          color: '#1d4ed8',
          bg: '#dbeafe',
          label: 'Rainy'
        },
        'Heavy Rain': {
          icon: 'bi-cloud-rain-heavy-fill',
          color: '#1e3a8a',
          bg: '#bfdbfe',
          label: 'Heavy Rain'
        },
        'Freezing Rain': {
          icon: 'bi-cloud-sleet-fill',
          color: '#6d28d9',
          bg: '#ede9fe',
          label: 'Freezing Rain'
        },
        'Snow': {
          icon: 'bi-snow',
          color: '#0369a1',
          bg: '#e0f2fe',
          label: 'Snow'
        },
        'Snow Showers': {
          icon: 'bi-cloud-snow-fill',
          color: '#075985',
          bg: '#bae6fd',
          label: 'Snow Showers'
        },
        'Thunderstorm': {
          icon: 'bi-cloud-lightning-rain-fill',
          color: '#6b21a8',
          bg: '#f3e8ff',
          label: 'Thunderstorm'
        },
      };
      const m = map[val];
      if (!m) return `<span style="color:var(--muted);font-size:12px;">—</span>`;
      return `<span style="display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;background:${m.bg};color:${m.color};font-size:11.5px;font-weight:600;white-space:nowrap;"><i class="bi ${m.icon}"></i>${m.label}</span>`;
    }

    // kotak pesan kosong
    function emptyBox(msg) {
      return `<div class="state-box"><i class="bi bi-inbox"></i><p>${msg}</p></div>`;
    }
    // kotak pesan error
    function errorBox(msg) {
      return `<div class="state-box"><i class="bi bi-exclamation-triangle-fill" style="color:var(--danger)"></i><p>Gagal memuat data</p><small>${escHtml(msg)}</small></div>`;
    }
    // format tanggal + jam (dd Mon yyyy HH:mm)
    function formatDateTime(s) {
      if (!s) return '';
      const dt = new Date(String(s).replace(' ', 'T'));
      if (isNaN(dt)) return s;
      return dt.toLocaleDateString('id-ID', {
          day: '2-digit',
          month: 'short',
          year: 'numeric'
        }) + ' ' +
        dt.toLocaleTimeString('id-ID', {
          hour: '2-digit',
          minute: '2-digit',
          hour12: false
        }).replace('.', ':');
    }
    // format tanggal gaya Indonesia
    function formatDate(d) {
      if (!d) return '';
      const dt = new Date(d);
      if (isNaN(dt)) return d;
      return dt.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
      });
    }

    let toastTimer;
    // tampilkan toast notifikasi
    function showToast(msg, isError = false) {
      const t = document.getElementById('toast');
      t.textContent = '';
      const icon = document.createElement('i');
      icon.className = `bi ${isError ? 'bi-x-circle-fill' : 'bi-check-circle-fill'}`;
      t.appendChild(icon);
      t.appendChild(document.createTextNode(' ' + msg));
      t.className = 'toast' + (isError ? ' error' : '');
      requestAnimationFrame(() => t.classList.add('show'));
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => t.classList.remove('show'), 3000);
    }

    // ── CLOSE DROPDOWN ON OUTSIDE CLICK ──────────────────────────────────────────
    document.addEventListener('click', function(e) {
      if (!e.target.closest('.ms-vendor-wrap') && !e.target.closest('.plan-cal-wrap')) {
        document.querySelectorAll('.ms-dropdown.open, .plan-cal-dropdown.open').forEach(d => d.classList.remove('open'));
        document.querySelectorAll('.ms-trigger.open').forEach(t => t.classList.remove('open'));
      }
    });

    // ── NOTIFICATION → BUKA POPUP CLOSURE ─────────────────────────────────────────
    // Dikirim oleh lonceng di admin_page.php. target: {closure_id, tracing_id, kind}
    window.addEventListener('message', function(ev) {
      if (!ev.data || ev.data.type !== 'closure-notif-open') return;
      const t = ev.data.target || {};
      if (!t.closure_id) return;

      // pastikan baris tidak tersaring oleh filter/pivot yang sedang aktif
      let idx = filteredRows.findIndex(r => r.closure_id === t.closure_id);
      if (idx < 0 && typeof pivotActive !== 'undefined') {
        pivotActive = null;
        selectedVendors.detail = new Set();
        applyFilters();
        idx = filteredRows.findIndex(r => r.closure_id === t.closure_id);
      }
      if (idx < 0) {
        showToast('Closure ' + t.closure_id + ' tidak ditemukan pada tabel.', true);
        return;
      }

      if (t.kind === 'rollback_add' || t.kind === 'rollback_edit') {
        openRollbackRequestModal(idx);     // PM: modal request (edit → popup closure mode pmApprove)
      } else {
        openClosureModal(idx);             // Admin / Vendor: popup Closure Detail
      }
    });

    // ── INIT ──────────────────────────────────────────────────────────────────────
    fetchData();
  </script>

</body>

</html>