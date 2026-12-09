<?php

/**
 * admin/survey_rbl_page.php
 * Survey RBL — Survey Summary Overview (pivot) + Survey Details (table)
 * Loaded inside an <iframe> from admin_page.php
 */

session_start();
$access  = $_SESSION['access'] ?? '';
$allowed = ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'];
if (empty($_SESSION['user_id']) || !in_array($access, $allowed)) {
  http_response_code(403);
  echo '<p style="font-family:sans-serif;padding:40px;color:#e05252;">403 — Forbidden</p>';
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Survey RBL</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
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
      /* Memo Released   */
      --s2: #1abc9c;
      /* Done Survey     */
      --s3: #f59e0b;
      /* Partial Survey  */
      --s4: #3b82f6;
      /* On Schedule     */
      --s5: #8b5cf6;
      /* NY Schedule     */
      --s6: #e05252;
      /* Rejected        */
      --s7: #dc2626;
      /* Permit Issue    */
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
      background: #f5f3ff;
      color: #7c3aed;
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

    /* Rollback */
    .cell-btn.rollback {
      color: #b91c1c;
      border-color: #fca5a5;
      background: #fef2f2;
    }

    .cell-btn.rollback:hover {
      background: #dc2626;
      border-color: #dc2626;
      color: #fff;
    }

    .rb-cell {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .cell-btn.rb-info-btn {
      color: #1d4ed8;
      border-color: #bfdbfe;
      background: #eff6ff;
      padding-left: 8px;
      padding-right: 8px;
    }

    .cell-btn.rb-info-btn:hover {
      background: #2563eb;
      border-color: #2563eb;
      color: #fff;
    }

    .rb-history {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .rb-history-item {
      display: flex;
      gap: 12px;
      padding: 10px 12px;
      border: 1px solid #e5e7eb;
      border-radius: 10px;
      font-size: 13px;
      line-height: 1.5;
    }

    .rb-history-date {
      flex: 0 0 auto;
      font-weight: 700;
      color: var(--primary);
      white-space: nowrap;
    }

    .rb-history-remark {
      word-break: break-word;
    }

    .rb-label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: var(--muted);
      margin-bottom: 6px;
    }

    .rb-textarea {
      width: 100%;
      min-height: 100px;
      resize: vertical;
      padding: 10px 12px;
      border: 1px solid #d5dde6;
      border-radius: 10px;
      font: inherit;
      font-size: 13px;
    }

    .rb-textarea:focus {
      outline: none;
      border-color: var(--accent);
    }

    .rb-info {
      font-size: 12px;
      color: var(--muted);
      margin-bottom: 14px;
      line-height: 1.5;
    }

    .rb-actions {
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      margin-top: 16px;
    }

    .rb-btn {
      padding: 8px 16px;
      border-radius: 8px;
      border: 1px solid #d5dde6;
      background: #fff;
      font: inherit;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
    }

    .rb-btn.danger {
      background: #dc2626;
      border-color: #dc2626;
      color: #fff;
    }

    .rb-btn:disabled {
      opacity: .6;
      cursor: not-allowed;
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

      /* Hide: Weather(12), Forecast(13), Remark(14), HP Survey(16), HP Final(17) */
      table.detail thead th:nth-child(12),
      table.detail tbody td:nth-child(12),
      table.detail thead th:nth-child(13),
      table.detail tbody td:nth-child(13),
      table.detail thead th:nth-child(14),
      table.detail tbody td:nth-child(14),
      table.detail thead th:nth-child(16),
      table.detail tbody td:nth-child(16),
      table.detail thead th:nth-child(17),
      table.detail tbody td:nth-child(17) {
        display: none;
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

      /* Also hide: City(6), Surveyor(11) */
      table.detail thead th:nth-child(6),
      table.detail tbody td:nth-child(6),
      table.detail thead th:nth-child(11),
      table.detail tbody td:nth-child(11) {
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
  </style>
</head>

<body>

  <div class="page">

    <!-- ── PAGE HEADER ── -->
    <div class="page-header">
      <div class="page-header-left">
        <div class="page-title"><i class="bi bi-map"></i> Survey RBL</div>
        <div class="page-subtitle">Survey Status Overview — Pivot &amp; Detail</div>
      </div>
      <div class="page-header-right">
        <button class="btn-refresh" id="btn-refresh" onclick="fetchData()">
          <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
      </div>
    </div>

    <!-- ── KPI ROW ── -->
    <div class="kpi-row" id="kpi-row">
      <div class="kpi-card">
        <div class="kpi-label"><span class="dot" style="background:var(--muted)"></span>Total</div>
        <div class="kpi-value" id="kpi-total">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label"><span class="dot" style="background:var(--s1)"></span>01. Memo Released</div>
        <div class="kpi-value small" id="kpi-s1">—</div>
        <div class="kpi-pct" id="kpi-s1-pct"></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label"><span class="dot" style="background:var(--s2)"></span>02. Done Survey</div>
        <div class="kpi-value small" id="kpi-s2">—</div>
        <div class="kpi-pct" id="kpi-s2-pct"></div>
        <div class="kpi-sub-grid">
          <div class="kpi-sub-col kpi-sub-good">
            <div class="kpi-sub-num" id="kpi-s2-up">—</div>
            <div class="kpi-sub-lbl">On Time</div>
          </div>
          <div class="kpi-sub-col">
            <div class="kpi-sub-num" id="kpi-s2-dt">—</div>
            <div class="kpi-sub-lbl">Done Today</div>
          </div>
          <div class="kpi-sub-col kpi-sub-bad">
            <div class="kpi-sub-num" id="kpi-s2-lc">—</div>
            <div class="kpi-sub-lbl">Late Completion</div>
          </div>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label"><span class="dot" style="background:var(--s3)"></span>03. Partial Survey</div>
        <div class="kpi-value small" id="kpi-s3">—</div>
        <div class="kpi-pct" id="kpi-s3-pct"></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label"><span class="dot" style="background:var(--s4)"></span>04. On Schedule</div>
        <div class="kpi-value small" id="kpi-s4">—</div>
        <div class="kpi-pct" id="kpi-s4-pct"></div>
        <div class="kpi-sub-grid">
          <div class="kpi-sub-col kpi-sub-good">
            <div class="kpi-sub-num" id="kpi-s4-up">—</div>
            <div class="kpi-sub-lbl">Upcoming</div>
          </div>
          <div class="kpi-sub-col">
            <div class="kpi-sub-num" id="kpi-s4-dt">—</div>
            <div class="kpi-sub-lbl">Due Today</div>
          </div>
          <div class="kpi-sub-col kpi-sub-bad">
            <div class="kpi-sub-num" id="kpi-s4-ov">—</div>
            <div class="kpi-sub-lbl">Overdue</div>
          </div>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label"><span class="dot" style="background:var(--s5)"></span>05. NY Schedule</div>
        <div class="kpi-value small" id="kpi-s5">—</div>
        <div class="kpi-pct" id="kpi-s5-pct"></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label"><span class="dot" style="background:var(--s6)"></span>06. Rejected</div>
        <div class="kpi-value small" id="kpi-s6">—</div>
        <div class="kpi-pct" id="kpi-s6-pct"></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label"><span class="dot" style="background:var(--s7)"></span>07. Permit Issue</div>
        <div class="kpi-value small" id="kpi-s7">—</div>
        <div class="kpi-pct" id="kpi-s7-pct"></div>
      </div>
    </div>

    <!-- ── PIVOT CARD ── -->
    <div class="section-card">
      <div class="section-head">
        <div class="section-title"><i class="bi bi-bar-chart-fill"></i> Survey Status Overview</div>
        <span id="pivot-count" class="count-badge">—</span>
      </div>
      <!-- Pivot filter bar -->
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
        <!-- Plan Survey filter for pivot (calendar multi-select) -->
        <div class="plan-cal-wrap" id="pivot-plan-wrap">
          <div class="ms-trigger" id="pivot-plan-trigger" onclick="togglePlanCal('pivot')">
            <span class="ms-trigger-label placeholder" id="pivot-plan-label">Semua Plan Survey</span>
            <i class="bi bi-calendar3 ms-trigger-arrow" id="pivot-plan-arrow"></i>
          </div>
          <div class="plan-cal-dropdown" id="pivot-plan-dropdown">
            <div class="plan-cal-header">
              <button type="button" class="plan-cal-nav" onclick="planCalNav('pivot',-1)"><i class="bi bi-chevron-left"></i></button>
              <span class="plan-cal-month" id="pivot-plan-month"></span>
              <button type="button" class="plan-cal-nav" onclick="planCalNav('pivot',1)"><i class="bi bi-chevron-right"></i></button>
            </div>
            <div class="plan-cal-weekdays"><span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span></div>
            <div class="plan-cal-grid" id="pivot-plan-grid"></div>
            <div class="plan-cal-footer">
              <button class="ms-action-btn" onclick="planCalSelectAll('pivot')">Pilih Semua</button>
              <button class="ms-action-btn" onclick="planCalClearAll('pivot')">Hapus Semua</button>
            </div>
          </div>
        </div>
        <!-- Project Type filter for pivot -->
        <div class="plan-select-wrap">
          <select id="pivot-project-type-select" onchange="onPivotProjectTypeChange()" title="Filter Project Type">
            <option value="">— Semua Project Type —</option>
          </select>
        </div>
        <button class="btn-toolbar" onclick="resetPivotFilter()"><i class="bi bi-x-circle"></i> Reset</button>
      </div>
      <div class="pivot-wrap" id="pivot-container">
        <div class="state-box">
          <div class="spinner"></div>
          <p>Loading...</p>
        </div>
      </div>
    </div>

    <!-- ── DETAIL CARD ── -->
    <div class="section-card">
      <div class="section-head">
        <div class="section-title"><i class="bi bi-list-ul"></i> Survey Details</div>
      </div>

      <!-- toolbar -->
      <div class="toolbar">
        <div class="input-search">
          <i class="bi bi-search"></i>
          <input type="text" id="filter-q" placeholder="Cari Permit ID, FDT, Vendor, Kota..." oninput="applyFilters()">
        </div>
        <select class="filter-select" id="filter-status" onchange="applyFilters()">
          <option value="">All Status</option>
          <option value="01. Memo Released">01. Memo Released</option>
          <option value="02. Done Survey">02. Done Survey</option>
          <option value="03. Partial Survey">03. Partial Survey</option>
          <option value="04. On Schedule">04. On Schedule</option>
          <option value="05. NY Schedule">05. NY Schedule</option>
          <option value="06. Rejected">06. Rejected</option>
          <option value="07. Permit Issue">07. Permit Issue</option>
        </select>
        <!-- Multi-select vendor filter for detail table -->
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
        <!-- Plan Survey filter (calendar multi-select) -->
        <div class="plan-cal-wrap" id="detail-plan-wrap">
          <div class="ms-trigger" id="detail-plan-trigger" onclick="togglePlanCal('detail')">
            <span class="ms-trigger-label placeholder" id="detail-plan-label">Semua Plan Survey</span>
            <i class="bi bi-calendar3 ms-trigger-arrow" id="detail-plan-arrow"></i>
          </div>
          <div class="plan-cal-dropdown" id="detail-plan-dropdown">
            <div class="plan-cal-header">
              <button type="button" class="plan-cal-nav" onclick="planCalNav('detail',-1)"><i class="bi bi-chevron-left"></i></button>
              <span class="plan-cal-month" id="detail-plan-month"></span>
              <button type="button" class="plan-cal-nav" onclick="planCalNav('detail',1)"><i class="bi bi-chevron-right"></i></button>
            </div>
            <div class="plan-cal-weekdays"><span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span></div>
            <div class="plan-cal-grid" id="detail-plan-grid"></div>
            <div class="plan-cal-footer">
              <button class="ms-action-btn" onclick="planCalSelectAll('detail')">Pilih Semua</button>
              <button class="ms-action-btn" onclick="planCalClearAll('detail')">Hapus Semua</button>
            </div>
          </div>
        </div>
        <!-- Actual Survey filter (calendar multi-select) -->
        <div class="plan-cal-wrap" id="detail-actual-wrap">
          <div class="ms-trigger" id="detail-actual-trigger" onclick="toggleActualCal('detail')">
            <span class="ms-trigger-label placeholder" id="detail-actual-label">Semua Actual Survey</span>
            <i class="bi bi-calendar3 ms-trigger-arrow" id="detail-actual-arrow"></i>
          </div>
          <div class="plan-cal-dropdown" id="detail-actual-dropdown">
            <div class="plan-cal-header">
              <button type="button" class="plan-cal-nav" onclick="actualCalNav('detail',-1)"><i class="bi bi-chevron-left"></i></button>
              <span class="plan-cal-month" id="detail-actual-month"></span>
              <button type="button" class="plan-cal-nav" onclick="actualCalNav('detail',1)"><i class="bi bi-chevron-right"></i></button>
            </div>
            <div class="plan-cal-weekdays"><span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span></div>
            <div class="plan-cal-grid" id="detail-actual-grid"></div>
            <div class="plan-cal-footer">
              <button class="ms-action-btn" onclick="actualCalSelectAll('detail')">Pilih Semua</button>
              <button class="ms-action-btn" onclick="actualCalClearAll('detail')">Hapus Semua</button>
            </div>
          </div>
        </div>
        <!-- Project Type filter -->
        <div class="plan-select-wrap">
          <select id="detail-project-type-select" onchange="applyFilters()" title="Filter Project Type">
            <option value="">— All Project Type —</option>
          </select>
        </div>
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
              <th class="sortable" onclick="sortBy('permit_id')">Permit ID <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('fdt_id')">FDT ID <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('cluster_name')">FDT Name <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('vendor')">Vendor <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('city')">City <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('survey_status')">Survey Status <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('survey_condition')">Survey Condition <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('date_plan_survey')">Plan Survey <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('actual_survey')">Actual Survey <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('partial_date')">Partial Date <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable center" onclick="sortBy('total_fat')">FAT <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('surveyor_name')">Surveyor <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('weather')">Weather <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('weather_forecast')">Forecast <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th>Remark Partial</th>
              <th class="center">Survey Image</th>
              <th class="sortable" onclick="sortBy('hp_final')">HP Final <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('hp_estimate')">HP Survey <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('permit')">Permit Status <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="center">Permit Detail</th>
              <th class="center">Rollback</th>
            </tr>
          </thead>
          <tbody id="detail-tbody">
            <tr>
              <td colspan="22">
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

  <!-- ── FAT MODAL ── -->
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
          <div class="modal-title"><i class="bi bi-images"></i> Survey Images</div>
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

  <!-- ── ROLLBACK MODAL ── -->
  <div class="modal-overlay" id="rollback-modal" onclick="closeModalOnBackdrop(event,'rollback-modal')">
    <div class="modal-box" style="max-width:480px;">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-arrow-counterclockwise"></i> Rollback Survey</div>
          <div class="modal-subtitle" id="rollback-modal-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('rollback-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="rb-info">Status akan dikembalikan ke <strong>03. Partial Survey</strong>.</div>
        <label class="rb-label" for="rollback-remark">Remark <span style="color:#dc2626">*</span></label>
        <textarea class="rb-textarea" id="rollback-remark" maxlength="500" placeholder="Alasan rollback..."></textarea>
        <div class="rb-actions">
          <button class="rb-btn" onclick="closeModal('rollback-modal')">Batal</button>
          <button class="rb-btn danger" id="rollback-submit" onclick="submitRollback()"><i class="bi bi-arrow-counterclockwise"></i> Submit</button>
        </div>
      </div>
    </div>
  </div>

  <!-- ── ROLLBACK HISTORY MODAL ── -->
  <div class="modal-overlay" id="rollback-history-modal" onclick="closeModalOnBackdrop(event,'rollback-history-modal')">
    <div class="modal-box" style="max-width:480px;">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-clock-history"></i> Riwayat Rollback</div>
          <div class="modal-subtitle" id="rollback-history-subtitle"></div>
        </div>
        <button class="modal-close" onclick="closeModal('rollback-history-modal')"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body" id="rollback-history-body"></div>
    </div>
  </div>

  <!-- ── LIGHTBOX ── -->
  <div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <button class="lightbox-close" onclick="closeLightbox()"><i class="bi bi-x-lg"></i></button>
    <img id="lightbox-img" src="" alt="">
  </div>

  <div class="toast" id="toast"></div>

  <script>
    // ── CONSTANTS ─────────────────────────────────────────────────────────────────
    const IMG_BASE = '<?php
                      $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
                      $basePath = rtrim(dirname(dirname($scriptDir)), '/');
                      echo ($basePath ? $basePath : '') . '/';
                      ?>';

    const STATUS_CLASS = {
      '01. Memo Released': 's-01',
      '02. Done Survey': 's-02',
      '03. Partial Survey': 's-03',
      '04. On Schedule': 's-04',
      '05. NY Schedule': 's-05',
      '06. Rejected': 's-06',
      '07. Permit Issue': 's-07',
    };
    const STATUS_ICON = {
      '01. Memo Released': 'bi-file-earmark-text',
      '02. Done Survey': 'bi-check-circle-fill',
      '03. Partial Survey': 'bi-pie-chart-fill',
      '04. On Schedule': 'bi-calendar-check',
      '05. NY Schedule': 'bi-calendar-x',
      '06. Rejected': 'bi-x-circle-fill',
      '07. Permit Issue': 'bi-exclamation-triangle-fill',
    };
    const STATUS_ORDER = {
      '01. Memo Released': 1,
      '02. Done Survey': 2,
      '03. Partial Survey': 3,
      '04. On Schedule': 4,
      '05. NY Schedule': 5,
      '06. Rejected': 6,
      '07. Permit Issue': 7,
    };
    const PAGE_SIZE = 25;
    // Role Admin (baru) adalah view-only: tidak boleh rollback/data approval.
    const CAN_ROLLBACK = <?= json_encode(in_array($access, ['Super Admin', 'Admin(Closure)', 'PM (Closure)'], true)) ?>;
    // status yang boleh di-rollback (samakan dengan $rollbackAllowed di rollback_survey_rbl.php)
    const ROLLBACK_ALLOWED_STATUSES = ['02. Done Survey'];
    let rollbackPermitId = null;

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
    let selectedPlanDates = {
      pivot: new Set(),
      detail: new Set()
    }; // plan survey filter (multi-date), empty = all
    let selectedActualDates = {
      pivot: new Set(),
      detail: new Set()
    }; // actual survey filter (multi-date), empty = all
    let selectedPivotProjectType = ''; // project_type filter for pivot
    let allPlanOptions = []; // distinct plan_survey values from data
    let allActualOptions = []; // distinct actual_survey values from data
    let allProjectTypeOptions = []; // distinct plan_survey values from data
    let planCalViewDate = {
      pivot: null,
      detail: null
    }; // Date object for displayed month per scope
    let actualCalViewDate = {
      pivot: null,
      detail: null
    }; // Date object for displayed month per scope

    // ── FETCH ─────────────────────────────────────────────────────────────────────
    // muat data dari API
    async function fetchData() {
      const btn = document.getElementById('btn-refresh');
      btn.disabled = true;
      btn.classList.add('spinning');

      document.getElementById('pivot-container').innerHTML =
        `<div class="state-box"><div class="spinner"></div><p>Loading...</p></div>`;
      document.getElementById('detail-tbody').innerHTML =
        `<tr><td colspan="22"><div class="state-box"><div class="spinner"></div><p>Loading...</p></div></td></tr>`;

      try {
        const res = await fetch('../../API/admin/survey/get_survey_rbl_summary.php');
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Unknown error');

        rawPivotData = data;
        renderKpi(data);
        renderPivot(data, selectedVendors.pivot);
        populateVendorFilter(data.contractors || []);
        allRows = data.details || [];
        populatePlanSelects(allRows);
        applyFilters();
        showToast('Data berhasil dimuat');
      } catch (e) {
        document.getElementById('pivot-container').innerHTML = errorBox(e.message);
        document.getElementById('detail-tbody').innerHTML =
          `<tr><td colspan="22">${errorBox(e.message)}</td></tr>`;
        showToast(e.message, true);
      } finally {
        btn.disabled = false;
        btn.classList.remove('spinning');
      }
    }

    // ── KPI ───────────────────────────────────────────────────────────────────────
    // render kartu KPI
    function renderKpi(data) {
      const pivot = data.pivot || [];
      const total = data.total_count || 0;
      const counts = {};
      pivot.forEach(row => {
        counts[row.survey_status] = row.total || 0;
      });

      document.getElementById('kpi-total').textContent = total.toLocaleString('en-US');

      const map = {
        's1': '01. Memo Released',
        's2': '02. Done Survey',
        's3': '03. Partial Survey',
        's4': '04. On Schedule',
        's5': '05. NY Schedule',
        's6': '06. Rejected',
        's7': '07. Permit Issue',
      };
      for (const [id, status] of Object.entries(map)) {
        const v = counts[status] || 0;
        const el = document.getElementById('kpi-' + id);
        const pct = document.getElementById('kpi-' + id + '-pct');
        if (el) el.textContent = v.toLocaleString('en-US');
        if (pct) pct.textContent = total ? ((v / total) * 100).toFixed(1) + '%' : '';
      }

      // ── Today (WIB UTC+7) ──
      const now = new Date();
      const wibMs = now.getTime() + (7 * 60 * 60 * 1000);
      const wibDate = new Date(wibMs);
      const today = wibDate.getUTCFullYear() + '-' +
        String(wibDate.getUTCMonth() + 1).padStart(2, '0') + '-' +
        String(wibDate.getUTCDate()).padStart(2, '0');

      const details = data.details || [];

      // ── Breakdown 02. Done Survey ──
      const doneRows = details.filter(r => r.survey_status === '02. Done Survey');
      const doneOnTime = doneRows.filter(r => {
        const plan = (r.date_plan_survey || '').substring(0, 10);
        const actual = (r.actual_survey || '').substring(0, 10);
        return actual && (!plan || actual <= plan);
      }).length;
      const doneToday = doneRows.filter(r => {
        const actual = (r.actual_survey || '').substring(0, 10);
        return actual === today;
      }).length;
      const doneLate = doneRows.filter(r => {
        const plan = (r.date_plan_survey || '').substring(0, 10);
        const actual = (r.actual_survey || '').substring(0, 10);
        return plan && actual && actual > plan;
      }).length;

      document.getElementById('kpi-s2-up').textContent = doneOnTime.toLocaleString('en-US');
      document.getElementById('kpi-s2-dt').textContent = doneToday.toLocaleString('en-US');
      document.getElementById('kpi-s2-lc').textContent = doneLate.toLocaleString('en-US');

      // ── Breakdown 04. On Schedule ──
      const schedRows = details.filter(r => r.survey_status === '04. On Schedule');
      const upcoming = schedRows.filter(r => {
        const plan = (r.date_plan_survey || '').substring(0, 10);
        return plan && plan > today;
      }).length;
      const dueToday = schedRows.filter(r => {
        const plan = (r.date_plan_survey || '').substring(0, 10);
        return plan && plan === today;
      }).length;
      const overdue = schedRows.filter(r => {
        const plan = (r.date_plan_survey || '').substring(0, 10);
        return plan && plan < today;
      }).length;

      document.getElementById('kpi-s4-up').textContent = upcoming.toLocaleString('en-US');
      document.getElementById('kpi-s4-dt').textContent = dueToday.toLocaleString('en-US');
      document.getElementById('kpi-s4-ov').textContent = overdue.toLocaleString('en-US');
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

    // isi opsi filter plan, actual & project type dari data
    function populatePlanSelects(rows) {
      // Plan survey options (calendar multi-select)
      allPlanOptions = [...new Set(
        rows.map(r => (r.date_plan_survey || '').substring(0, 10)).filter(p => p !== '')
      )].sort();

      ['pivot', 'detail'].forEach(scope => {
        if (!planCalViewDate[scope]) {
          const latest = allPlanOptions.length ? allPlanOptions[allPlanOptions.length - 1] : null;
          planCalViewDate[scope] = latest ? new Date(latest + 'T00:00:00') : new Date();
        }
        buildPlanCalendar(scope);
        updatePlanTriggerLabel(scope);
      });

      // Actual survey options (calendar multi-select, from survey_time in ld_summary)
      allActualOptions = [...new Set(
        rows.map(r => (r.actual_survey || '').substring(0, 10)).filter(p => p !== '')
      )].sort();

      ['pivot', 'detail'].forEach(scope => {
        if (!actualCalViewDate[scope]) {
          const latest = allActualOptions.length ? allActualOptions[allActualOptions.length - 1] : null;
          actualCalViewDate[scope] = latest ? new Date(latest + 'T00:00:00') : new Date();
        }
        buildActualCalendar(scope);
        updateActualTriggerLabel(scope);
      });

      // Project type options
      allProjectTypeOptions = [...new Set(
        rows.map(r => (r.project_type || '').trim()).filter(p => p !== '')
      )].sort();

      const makePtOpts = (activeVal) =>
        '<option value="">— Semua Project Type —</option>' +
        allProjectTypeOptions.map(p =>
          `<option value="${escHtml(p)}"${activeVal === p ? ' selected' : ''}>${escHtml(p)}</option>`
        ).join('');

      const pivotPtSel = document.getElementById('pivot-project-type-select');
      const detailPtSel = document.getElementById('detail-project-type-select');
      if (pivotPtSel) pivotPtSel.innerHTML = makePtOpts(selectedPivotProjectType);
      if (detailPtSel) detailPtSel.innerHTML = makePtOpts(
        document.getElementById('detail-project-type-select')?.value || ''
      );

      applyPlanSelectStyle('pivot-project-type-select', selectedPivotProjectType);
      applyPlanSelectStyle('detail-project-type-select', document.getElementById('detail-project-type-select')?.value || '');
    }

    // kasih style aktif kalau select keisi
    function applyPlanSelectStyle(id, val) {
      const el = document.getElementById(id);
      if (!el) return;
      el.classList.toggle('active', !!val);
    }

    // ── PLAN SURVEY CALENDAR (multi-select) ──────────────────────────────────────
    // build calendar plan survey
    function buildPlanCalendar(scope) {
      const grid = document.getElementById(scope + '-plan-grid');
      const month = document.getElementById(scope + '-plan-month');
      if (!grid || !month) return;
      const viewDate = planCalViewDate[scope] || new Date();
      const y = viewDate.getFullYear();
      const m = viewDate.getMonth();
      const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      month.textContent = `${monthNames[m]} ${y}`;

      const dataSet = new Set(allPlanOptions);
      const firstDay = new Date(y, m, 1);
      const startWeekday = firstDay.getDay();
      const daysInMonth = new Date(y, m + 1, 0).getDate();

      let html = '';
      for (let i = 0; i < startWeekday; i++) html += `<div class="plan-cal-day empty"></div>`;
      for (let d = 1; d <= daysInMonth; d++) {
        const dateStr = `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        const hasData = dataSet.has(dateStr);
        const isSelected = selectedPlanDates[scope].has(dateStr);
        const cls = ['plan-cal-day', hasData ? 'has-data' : 'no-data', isSelected ? 'selected' : ''].filter(Boolean).join(' ');
        html += `<div class="${cls}"${hasData ? ` onclick="togglePlanCalDay('${scope}','${dateStr}')"` : ''} title="${hasData ? escAttr(formatPlanDate(dateStr)) : ''}">${d}</div>`;
      }
      grid.innerHTML = html;
    }

    // pindah bulan di calendar plan survey
    function planCalNav(scope, delta) {
      const vd = planCalViewDate[scope] || new Date();
      planCalViewDate[scope] = new Date(vd.getFullYear(), vd.getMonth() + delta, 1);
      buildPlanCalendar(scope);
    }

    // pilih/batal pilih tanggal plan survey
    function togglePlanCalDay(scope, dateStr) {
      if (selectedPlanDates[scope].has(dateStr)) {
        selectedPlanDates[scope].delete(dateStr);
      } else {
        selectedPlanDates[scope].add(dateStr);
      }
      buildPlanCalendar(scope);
      updatePlanTriggerLabel(scope);
      onPlanFilterChange(scope);
    }

    // pilih semua tanggal plan survey
    function planCalSelectAll(scope) {
      allPlanOptions.forEach(p => selectedPlanDates[scope].add(p));
      buildPlanCalendar(scope);
      updatePlanTriggerLabel(scope);
      onPlanFilterChange(scope);
    }

    // kosongkan semua tanggal plan survey
    function planCalClearAll(scope) {
      selectedPlanDates[scope].clear();
      buildPlanCalendar(scope);
      updatePlanTriggerLabel(scope);
      onPlanFilterChange(scope);
    }

    // update label trigger plan survey
    function updatePlanTriggerLabel(scope) {
      const sel = selectedPlanDates[scope];
      const label = document.getElementById(scope + '-plan-label');
      const trigger = document.getElementById(scope + '-plan-trigger');
      if (!label || !trigger) return;
      const old = trigger.querySelector('.ms-badge');
      if (old) old.remove();
      if (sel.size === 0) {
        label.textContent = 'Semua Plan Survey';
        label.className = 'ms-trigger-label placeholder';
      } else if (sel.size === 1) {
        label.textContent = formatPlanDate([...sel][0]);
        label.className = 'ms-trigger-label';
      } else {
        label.textContent = `${sel.size} Tanggal`;
        label.className = 'ms-trigger-label';
        const badge = document.createElement('span');
        badge.className = 'ms-badge';
        badge.textContent = sel.size;
        trigger.insertBefore(badge, trigger.querySelector('.ms-trigger-arrow'));
      }
    }

    // buka/tutup dropdown calendar plan survey
    function togglePlanCal(scope) {
      const dropdown = document.getElementById(scope + '-plan-dropdown');
      const trigger = document.getElementById(scope + '-plan-trigger');
      if (!dropdown || !trigger) return;
      const isOpen = dropdown.classList.contains('open');
      document.querySelectorAll('.ms-dropdown.open, .plan-cal-dropdown.open').forEach(d => d.classList.remove('open'));
      document.querySelectorAll('.ms-trigger.open').forEach(t => t.classList.remove('open'));
      if (!isOpen) {
        dropdown.classList.add('open');
        trigger.classList.add('open');
        buildPlanCalendar(scope);
      }
    }

    // re-render saat filter plan berubah
    function onPlanFilterChange(scope) {
      if (scope === 'pivot') {
        if (rawPivotData) renderPivot(rawPivotData, selectedVendors.pivot);
      } else {
        applyFilters();
      }
    }

    // ── ACTUAL SURVEY CALENDAR (multi-select) ────────────────────────────────────
    // build calendar actual survey
    function buildActualCalendar(scope) {
      const grid = document.getElementById(scope + '-actual-grid');
      const month = document.getElementById(scope + '-actual-month');
      if (!grid || !month) return;
      const viewDate = actualCalViewDate[scope] || new Date();
      const y = viewDate.getFullYear();
      const m = viewDate.getMonth();
      const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      month.textContent = `${monthNames[m]} ${y}`;

      const dataSet = new Set(allActualOptions);
      const firstDay = new Date(y, m, 1);
      const startWeekday = firstDay.getDay();
      const daysInMonth = new Date(y, m + 1, 0).getDate();

      let html = '';
      for (let i = 0; i < startWeekday; i++) html += `<div class="plan-cal-day empty"></div>`;
      for (let d = 1; d <= daysInMonth; d++) {
        const dateStr = `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        const hasData = dataSet.has(dateStr);
        const isSelected = selectedActualDates[scope].has(dateStr);
        const cls = ['plan-cal-day', hasData ? 'has-data' : 'no-data', isSelected ? 'selected' : ''].filter(Boolean).join(' ');
        html += `<div class="${cls}"${hasData ? ` onclick="toggleActualCalDay('${scope}','${dateStr}')"` : ''} title="${hasData ? escAttr(formatPlanDate(dateStr)) : ''}">${d}</div>`;
      }
      grid.innerHTML = html;
    }

    // pindah bulan di calendar actual survey
    function actualCalNav(scope, delta) {
      const vd = actualCalViewDate[scope] || new Date();
      actualCalViewDate[scope] = new Date(vd.getFullYear(), vd.getMonth() + delta, 1);
      buildActualCalendar(scope);
    }

    // pilih/batal pilih tanggal actual survey
    function toggleActualCalDay(scope, dateStr) {
      if (selectedActualDates[scope].has(dateStr)) {
        selectedActualDates[scope].delete(dateStr);
      } else {
        selectedActualDates[scope].add(dateStr);
      }
      buildActualCalendar(scope);
      updateActualTriggerLabel(scope);
      onActualFilterChange(scope);
    }

    // pilih semua tanggal actual survey
    function actualCalSelectAll(scope) {
      allActualOptions.forEach(p => selectedActualDates[scope].add(p));
      buildActualCalendar(scope);
      updateActualTriggerLabel(scope);
      onActualFilterChange(scope);
    }

    // kosongkan semua tanggal actual survey
    function actualCalClearAll(scope) {
      selectedActualDates[scope].clear();
      buildActualCalendar(scope);
      updateActualTriggerLabel(scope);
      onActualFilterChange(scope);
    }

    // update label trigger actual survey
    function updateActualTriggerLabel(scope) {
      const sel = selectedActualDates[scope];
      const label = document.getElementById(scope + '-actual-label');
      const trigger = document.getElementById(scope + '-actual-trigger');
      if (!label || !trigger) return;
      const old = trigger.querySelector('.ms-badge');
      if (old) old.remove();
      if (sel.size === 0) {
        label.textContent = 'Semua Actual Survey';
        label.className = 'ms-trigger-label placeholder';
      } else if (sel.size === 1) {
        label.textContent = formatPlanDate([...sel][0]);
        label.className = 'ms-trigger-label';
      } else {
        label.textContent = `${sel.size} Tanggal`;
        label.className = 'ms-trigger-label';
        const badge = document.createElement('span');
        badge.className = 'ms-badge';
        badge.textContent = sel.size;
        trigger.insertBefore(badge, trigger.querySelector('.ms-trigger-arrow'));
      }
    }

    // buka/tutup dropdown calendar actual survey
    function toggleActualCal(scope) {
      const dropdown = document.getElementById(scope + '-actual-dropdown');
      const trigger = document.getElementById(scope + '-actual-trigger');
      if (!dropdown || !trigger) return;
      const isOpen = dropdown.classList.contains('open');
      document.querySelectorAll('.ms-dropdown.open, .plan-cal-dropdown.open').forEach(d => d.classList.remove('open'));
      document.querySelectorAll('.ms-trigger.open').forEach(t => t.classList.remove('open'));
      if (!isOpen) {
        dropdown.classList.add('open');
        trigger.classList.add('open');
        buildActualCalendar(scope);
      }
    }

    // re-render saat filter actual berubah
    function onActualFilterChange(scope) {
      if (scope === 'pivot') {
        // Actual filter only used in detail for now
      } else {
        applyFilters();
      }
    }

    // handle ganti project type di pivot
    function onPivotProjectTypeChange() {
      const sel = document.getElementById('pivot-project-type-select');
      selectedPivotProjectType = sel?.value || '';
      applyPlanSelectStyle('pivot-project-type-select', selectedPivotProjectType);
      if (rawPivotData) renderPivot(rawPivotData, selectedVendors.pivot);
    }

    // ── PIVOT ─────────────────────────────────────────────────────────────────────
    // render pivot table
    function renderPivot(data, vendorFilter) {
      const container = document.getElementById('pivot-container');
      const allContractors = data.contractors || [];
      const rows = data.pivot || [];
      const statuses = data.statuses || [];

      // Filter contractors based on selection (empty set = show all)
      const contractors = (vendorFilter && vendorFilter.size > 0) ?
        allContractors.filter(c => vendorFilter.has(c)) :
        allContractors;

      // Recompute pivot totals from details for filtered contractors + plan survey
      const details = data.details || [];
      const filteredDetails = details.filter(r => {
        const matchVendor = !vendorFilter || vendorFilter.size === 0 || vendorFilter.has(r.vendor);
        const matchPlan = selectedPlanDates.pivot.size === 0 || selectedPlanDates.pivot.has((r.date_plan_survey || '').substring(0, 10));
        const matchProjectType = !selectedPivotProjectType || (r.project_type || '').trim() === selectedPivotProjectType;
        return matchVendor && matchPlan && matchProjectType;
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
      <th style="text-align:left;min-width:230px;">Survey Status</th>`;
      contractors.forEach(c => {
        html += `<th style="min-width:110px;">${escHtml(c)}</th>`;
      });
      html += `<th class="col-total" style="min-width:90px;">Total</th>
    </tr></thead><tbody>`;

      statuses.forEach(s => {
        const cls = STATUS_CLASS[s] || '';
        const rowTotal = contractors.reduce((sum, c) => sum + (countMap[s]?.[c] || 0), 0);
        html += `<tr><td class="col-status"><span class="status-pill ${cls}">${escHtml(s)}</span></td>`;
        contractors.forEach(c => {
          const v = countMap[s]?.[c] || 0;
          html += `<td class="val-cell${v === 0 ? ' zero' : ''}">${v === 0 ? '—' : v.toLocaleString('en-US')}</td>`;
        });
        html += `<td class="col-total val-cell">${rowTotal.toLocaleString('en-US')}</td></tr>`;
      });

      html += `</tbody><tfoot><tr><td><strong>Grand Total</strong></td>`;
      contractors.forEach(c => {
        html += `<td class="val-cell">${(colTotals[c] || 0).toLocaleString('en-US')}</td>`;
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
      const planSet = selectedPlanDates.detail;
      const actualSet = selectedActualDates.detail;
      const projectTypeFilter = document.getElementById('detail-project-type-select')?.value || '';
      const vendorSet = selectedVendors.detail;

      applyPlanSelectStyle('detail-project-type-select', projectTypeFilter);

      filteredRows = allRows.filter(r => {
        const matchQ = !q || [
          r.permit_id, r.fdt_id, r.cluster_name, r.vendor, r.city
        ].some(v => (v || '').toLowerCase().includes(q));
        const matchSt = !st || r.survey_status === st;
        const matchVendor = vendorSet.size === 0 || vendorSet.has(r.vendor);
        const matchPlan = planSet.size === 0 || planSet.has((r.date_plan_survey || '').substring(0, 10));
        const matchActual = actualSet.size === 0 || actualSet.has((r.actual_survey || '').substring(0, 10));
        const matchProjectType = !projectTypeFilter || (r.project_type || '').trim() === projectTypeFilter;

        return matchQ && matchSt && matchVendor && matchPlan && matchActual && matchProjectType;
      });

      // Sort
      filteredRows.sort((a, b) => {
        if (sortCol === 'survey_status') {
          const oa = STATUS_ORDER[a.survey_status] ?? 999;
          const ob = STATUS_ORDER[b.survey_status] ?? 999;
          return (oa - ob) * sortDir;
        }
        const va = (a[sortCol] || '').toString().toLowerCase();
        const vb = (b[sortCol] || '').toString().toLowerCase();
        return va < vb ? -sortDir : va > vb ? sortDir : 0;
      });

      currentPage = 1;
      renderDetail();
      renderPagination();
      document.getElementById('count-badge').textContent = `${filteredRows.length.toLocaleString('en-US')} baris`;
    }

    // reset semua filter
    function resetFilters() {
      document.getElementById('filter-q').value = '';
      document.getElementById('filter-status').value = '';
      selectedPlanDates.detail.clear();
      buildPlanCalendar('detail');
      updatePlanTriggerLabel('detail');
      selectedActualDates.detail.clear();
      buildActualCalendar('detail');
      updateActualTriggerLabel('detail');
      const pt = document.getElementById('detail-project-type-select');
      if (pt) {
        pt.value = '';
        pt.classList.remove('active');
      }
      selectedVendors.detail.clear();
      buildMsList('detail', allVendors);
      updateMsTriggerLabel('detail');
      applyFilters();
    }

    // reset semua filter pivot
    function resetPivotFilter() {
      selectedVendors.pivot.clear();
      selectedPlanDates.pivot.clear();
      selectedPivotProjectType = '';
      buildPlanCalendar('pivot');
      updatePlanTriggerLabel('pivot');
      const pt = document.getElementById('pivot-project-type-select');
      if (pt) {
        pt.value = '';
        pt.classList.remove('active');
      }
      buildMsList('pivot', allVendors);
      updateMsTriggerLabel('pivot');
      if (rawPivotData) renderPivot(rawPivotData, selectedVendors.pivot);
    }

    // ── DETAIL TABLE ──────────────────────────────────────────────────────────────
    // render detail table
    function renderDetail() {
      const tbody = document.getElementById('detail-tbody');
      const start = (currentPage - 1) * PAGE_SIZE;
      const slice = filteredRows.slice(start, start + PAGE_SIZE);

      if (!slice.length) {
        tbody.innerHTML = `<tr><td colspan="22">${emptyBox('Tidak ada data yang cocok')}</td></tr>`;
        return;
      }

      tbody.innerHTML = slice.map((r, i) => {
        const sc = STATUS_CLASS[r.survey_status] || '';
        const icon = STATUS_ICON[r.survey_status] || 'bi-circle';
        const plan = formatDate(r.date_plan_survey);
        const actual = formatDate(r.actual_survey);

        // FAT cell
        const fatIds = r.fat_ids || [];
        const fatTotal = r.total_fat || fatIds.length || 0;
        const fatCell = fatTotal > 0 ?
          `<button class="cell-btn fat" onclick="openFatModal(${i + start})"><i class="bi bi-diagram-3"></i> ${fatTotal}</button>` :
          `<span class="cell-btn none">—</span>`;

        // Image cell — combined, opens modal with all 3 sections
        const hasAnyImg = parsePaths(r.image_fat).length || parsePaths(r.image_selfie).length || parsePaths(r.image_evidence).length;
        const imgCell = hasAnyImg ?
          `<button class="cell-btn img" onclick="openImgModal(${i + start})"><i class="bi bi-images"></i> Lihat</button>` :
          `<span class="cell-btn none">—</span>`;

        const remark = r.remark_partial ? `<span class="cell-text-wrap" title="${escHtml(r.remark_partial)}">${escHtml(r.remark_partial)}</span>` : '<span style="color:var(--muted)">—</span>';

        // Permit Status cell
        const permitVal = (r.permit || '').trim();
        const permitStatusCell = permitVal === 'Not Clear' ?
          `<span class="permit-pill notclear"><i class="bi bi-exclamation-triangle-fill"></i> Not Clear</span>` :
          permitVal === 'Clear' ?
          `<span class="permit-pill clear"><i class="bi bi-check-circle-fill"></i> Clear</span>` :
          `<span class="permit-pill none">—</span>`;

        // Permit Detail cell — klik untuk popup info permit
        const hasPermitInfo = !!(permitVal || r.reason || r.nama_warga || r.no_hp || r.foto_ktp || r.need_new_bak || r.permit_date);
        const permitDetailCell = hasPermitInfo ?
          `<button class="cell-btn permit" onclick="openPermitModal(${i + start})"><i class="bi bi-info-circle"></i> detail</button>` :
          `<span class="cell-btn none">—</span>`;

        // Rollback cell
        const canRollback = CAN_ROLLBACK && ROLLBACK_ALLOWED_STATUSES.includes(r.survey_status);
        const hasRbHistory = !!(String(r.rollback_date || '').trim() || String(r.rollback_remark || '').trim());
        const rollbackBtns =
          (hasRbHistory ? `<button class="cell-btn rb-info-btn" title="Riwayat rollback" onclick="openRollbackHistory(${i + start})"><i class="bi bi-info-circle"></i></button>` : '') +
          (canRollback ? `<button class="cell-btn rollback" onclick="openRollbackModal(${i + start})"><i class="bi bi-arrow-counterclockwise"></i> Rollback</button>` : '');
        const rollbackCell = rollbackBtns ?
          `<span class="rb-cell">${rollbackBtns}</span>` :
          `<span class="cell-btn none">—</span>`;

        return `<tr>
      <td class="center muted">${start + i + 1}</td>
      <td><strong>${escHtml(r.permit_id || '—')}</strong></td>
      <td class="mono">${escHtml(r.fdt_id   || '—')}</td>
      <td>${escHtml(r.cluster_name || '—')}</td>
      <td>${escHtml(r.vendor   || '—')}</td>
      <td>${escHtml(r.city     || '—')}</td>
      <td><span class="status-pill ${sc}"><i class="bi ${icon}"></i>${escHtml(r.survey_status || '—')}</span></td>
      <td>${escHtml(r.survey_condition || '—')}</td>
      <td class="muted">${plan   || '—'}</td>
      <td class="muted">${actual || '—'}</td>
      <td class="muted">${escHtml(r.partial_date || '—')}</td>
      <td class="center">${fatCell}</td>
      <td>${escHtml(r.surveyor_name || '—')}</td>
      <td>${escHtml(r.weather       || '—')}</td>
      <td>${renderForecast(r.weather_forecast)}</td>
      <td>${remark}</td>
      <td class="center">${imgCell}</td>
      <td class="mono">${escHtml(r.hp_final || '—')}</td>
      <td class="mono">${escHtml(r.hp_estimate || '—')}</td>
      <td class="center">${permitStatusCell}</td>
      <td class="center">${permitDetailCell}</td>
      <td class="center">${rollbackCell}</td>
    </tr>`;
      }).join('');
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
      <thead><tr><th>#</th><th>FAT ID</th><th>Permit Date</th><th>Partial Date</th><th>Actual Survey</th><th>HP Survey</th></tr></thead>
      <tbody>` +
          fats.map((item, idx) => {
            const fatId = typeof item === 'object' ? (item.fat_id || '—') : item;
            const hpSurvey = typeof item === 'object' ? (item.hp_survey || '') : '';
            const permitDate = typeof item === 'object' ? (item.permit_date || '') : '';
            const partialDate = typeof item === 'object' ? (item.partial_date || '') : '';
            const surveyTime = typeof item === 'object' ? (item.survey_time || '') : '';
            return `<tr>
          <td style="color:var(--muted);font-size:12px;text-align:center;width:36px;">${idx + 1}</td>
          <td class="fat-id-cell">${escHtml(fatId)}</td>
          <td class="${permitDate ? 'hp-cell' : 'hp-empty'}">${permitDate ? escHtml(permitDate) : '—'}</td>
          <td class="${partialDate ? 'hp-cell' : 'hp-empty'}">${partialDate ? escHtml(partialDate) : '—'}</td>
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

    // format 2026-11-13 -> 13-Nov-2026
    function fmtRbDate(d) {
      const m = String(d || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
      if (!m) return String(d || '').trim();
      const mon = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][parseInt(m[2], 10) - 1];
      return `${m[3]}-${mon}-${m[1]}`;
    }

    // parse rollback_date + rollback_remark jadi [{date, remark}]
    function parseRollbackHistory(dateRaw, remarkRaw) {
      const remarkStr = String(remarkRaw || '').trim();
      const dates = String(dateRaw || '').split(',').map(x => x.trim()).filter(Boolean);
      const entries = [];
      // format baru: "[2026-11-13] Resurvey | [2026-11-15] Add HP"
      const re = /\[(\d{4}-\d{2}-\d{2})\]\s*([\s\S]*?)(?=\s\|\s\[\d{4}-\d{2}-\d{2}\]|$)/g;
      let m;
      while ((m = re.exec(remarkStr)) !== null) {
        entries.push({
          date: m[1],
          remark: m[2].trim()
        });
      }
      if (entries.length) return entries;
      // fallback: pasangkan berdasarkan urutan
      const remarks = remarkStr ? remarkStr.split(' | ') : [];
      const n = Math.max(dates.length, remarks.length);
      for (let k = 0; k < n; k++) {
        entries.push({
          date: dates[k] || '',
          remark: (remarks[k] || '').trim()
        });
      }
      return entries;
    }

    // buka modal riwayat rollback
    function openRollbackHistory(rowIdx) {
      const r = filteredRows[rowIdx];
      if (!r) return;
      const entries = parseRollbackHistory(r.rollback_date, r.rollback_remark);
      document.getElementById('rollback-history-subtitle').textContent = `Permit ID: ${r.permit_id}`;
      document.getElementById('rollback-history-body').innerHTML = entries.length ?
        `<div class="rb-history">${entries.map(e => `
          <div class="rb-history-item">
            <div class="rb-history-date">${escHtml(fmtRbDate(e.date) || '—')}</div>
            <div class="rb-history-remark">${escHtml(e.remark || '—')}</div>
          </div>`).join('')}</div>` :
        emptyBox('Belum ada riwayat rollback');
      openModal('rollback-history-modal');
    }

    // buka modal rollback
    function openRollbackModal(rowIdx) {
      if (!CAN_ROLLBACK) return;
      const r = filteredRows[rowIdx];
      if (!r || !ROLLBACK_ALLOWED_STATUSES.includes(r.survey_status)) return;
      rollbackPermitId = r.permit_id;
      document.getElementById('rollback-modal-subtitle').textContent = `Permit ID: ${r.permit_id}`;
      document.getElementById('rollback-remark').value = '';
      openModal('rollback-modal');
      setTimeout(() => document.getElementById('rollback-remark').focus(), 50);
    }

    // submit rollback ke API
    async function submitRollback() {
      const remark = document.getElementById('rollback-remark').value.trim();
      if (!remark) {
        showToast('Remark wajib diisi', true);
        return;
      }
      if (!rollbackPermitId) return;

      const btn = document.getElementById('rollback-submit');
      btn.disabled = true;
      try {
        const res = await fetch('../../API/admin/survey/rollback_survey_rbl.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            permit_id: rollbackPermitId,
            remark
          })
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.message || 'HTTP ' + res.status);

        closeModal('rollback-modal');
        rollbackPermitId = null;
        await fetchData();
        showToast('Rollback berhasil');
      } catch (e) {
        showToast(e.message, true);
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
        ['fat-modal', 'img-modal', 'permit-modal', 'rollback-modal', 'rollback-history-modal'].forEach(id => closeModal(id));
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

    // ── INIT ──────────────────────────────────────────────────────────────────────
    fetchData();
  </script>

</body>

</html>