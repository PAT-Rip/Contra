<?php
/**
 * admin/survey_cqt_page.php
 * Survey CQT — Survey Summary Overview (pivot) + Survey Details (table)
 * Loaded inside an <iframe> from admin_page_cqt.php
 */

session_start();
$access  = $_SESSION['access'] ?? '';
$allowed = ['Super Admin', 'Admin (CQT)'];
if (empty($_SESSION['user_id']) || !in_array($access, $allowed)) {
    http_response_code(403);
    echo '<p style="font-family:sans-serif;padding:40px;color:#d33a3a;">403 — Forbidden</p>';
    exit;
}
$isSuper = ($access === 'Super Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Survey CQT</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --primary:      #1c2b45;
      --primary-light:#2c4266;
      --accent:       #3457d5;
      --accent-dark:  #2542ab;
      --accent-soft:  #eaeffc;
      --secondary:      #6952c9;
      --secondary-dark: #55409f;
      --secondary-soft: #f1eefb;
      --danger:       #d33a3a;
      --danger-soft:  #fbeded;
      --warning:      #c8901f;
      --warning-soft: #fbf3e2;
      --info:         var(--accent);
      --info-soft:    var(--accent-soft);
      --text:         #1a2130;
      --muted:        #667085;
      --border:       #e3e7ee;
      --surface:      #f6f7fa;
      --white:        #ffffff;

      --s1: #1f9d6b; --s2: #c8901f; --s3: #3457d5;
    }
    html, body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--surface); color: var(--text); min-height: 100vh; font-size: 13.5px; }
    .page { padding: 28px 32px; display: flex; flex-direction: column; gap: 28px; }

    .page-header { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 14px; }
    .page-header-left { display: flex; flex-direction: column; gap: 4px; }
    .page-title { font-size: 20px; font-weight: 800; color: var(--primary); letter-spacing: -.4px; display: flex; align-items: center; gap: 10px; }
    .page-title i { color: var(--accent); font-size: 22px; }
    .page-subtitle { font-size: 12.5px; color: var(--muted); font-weight: 500; }
    .page-header-right { display: flex; align-items: center; gap: 10px; }

    .btn-refresh { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; background: var(--accent); color: #fff; border: none; border-radius: 9px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; transition: all .15s; box-shadow: 0 2px 8px rgba(26,188,156,.25); }
    .btn-refresh:hover { background: var(--accent-dark); box-shadow: 0 4px 14px rgba(26,188,156,.35); }
    .btn-excel { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; background: #217346; color: #fff; border: none; border-radius: 9px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; transition: all .15s; box-shadow: 0 2px 8px rgba(33,115,70,.25); }
    .btn-excel:hover { background: #1a5e38; box-shadow: 0 4px 14px rgba(33,115,70,.35); }
    .btn-excel i { font-size: 14px; }

    .img-dl-wrap { position: relative; display: inline-block; }
    .btn-images { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; background: var(--secondary); color: #fff; border: none; border-radius: 9px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; transition: all .15s; box-shadow: 0 2px 8px rgba(105,82,201,.25); }
    .btn-images:hover, .btn-images.open { background: var(--secondary-dark); box-shadow: 0 4px 14px rgba(105,82,201,.35); }
    .btn-images i { font-size: 14px; }
    .btn-images.loading i.bi-images { animation: spin .7s linear infinite; }
    .img-dl-menu { position: absolute; top: calc(100% + 6px); right: 0; min-width: 220px; background: var(--white); border: 1.5px solid var(--border); border-radius: 12px; box-shadow: 0 8px 28px rgba(28,43,69,.14); z-index: 999; overflow: hidden; display: none; }
    .img-dl-menu.open { display: block; }
    .img-dl-menu button { width: 100%; display: flex; align-items: center; gap: 9px; padding: 10px 16px; border: none; background: none; font-family: inherit; font-size: 12.5px; font-weight: 600; color: var(--text); cursor: pointer; text-align: left; transition: background .1s; }
    .img-dl-menu button:not(:last-child) { border-bottom: 1px solid var(--border); }
    .img-dl-menu button:hover { background: var(--secondary-soft); color: var(--secondary-dark); }
    .img-dl-menu button i { color: var(--secondary); font-size: 13px; }
    .btn-refresh i { font-size: 14px; }
    .btn-refresh.spinning i { animation: spin .7s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }

    .kpi-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 14px; }
    .kpi-card { background: var(--white); border: 1.5px solid var(--border); border-radius: 14px; padding: 16px 18px; display: flex; flex-direction: column; gap: 6px; transition: box-shadow .15s; }
    .kpi-card:hover { box-shadow: 0 4px 16px rgba(28,43,69,.1); }
    .kpi-label { font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .6px; display: flex; align-items: center; gap: 6px; }
    .kpi-label .dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
    .kpi-value { font-size: 26px; font-weight: 800; color: var(--primary); letter-spacing: -.8px; line-height: 1; }
    .kpi-value.small { font-size: 20px; }
    .kpi-pct { font-size: 11.5px; font-weight: 600; color: var(--muted); }

    .section-card { background: var(--white); border: 1.5px solid var(--border); border-radius: 16px; overflow: hidden; }
    .section-head { padding: 18px 22px 14px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .section-title { font-size: 14.5px; font-weight: 800; color: var(--text); display: flex; align-items: center; gap: 8px; }
    .section-title i { color: var(--accent); font-size: 15px; }
    .section-body { padding: 0; overflow-x: auto; }

    .pivot-wrap { overflow-x: auto; overflow-y: auto; max-height: 500px; }
    table.pivot { width: 100%; border-collapse: collapse; min-width: 500px; }
    table.pivot th, table.pivot td { padding: 10px 14px; text-align: center; font-size: 13px; white-space: nowrap; border-bottom: 1px solid var(--border); border-right: 1px solid var(--border); }
    table.pivot th:last-child, table.pivot td:last-child { border-right: none; }
    table.pivot thead th { background: var(--primary); color: #fff; font-weight: 700; font-size: 11.5px; text-transform: uppercase; letter-spacing: .5px; position: sticky; top: 0; z-index: 2; }
    table.pivot thead th:first-child { text-align: left; min-width: 220px; }
    table.pivot thead th.col-total { background: var(--primary-light); }
    table.pivot tbody tr:hover td { background: var(--accent-soft); }
    table.pivot tbody tr:hover td.col-status { background: var(--accent-soft); }
    table.pivot tbody td:first-child { text-align: left; font-weight: 600; background: #fafcfe; }
    table.pivot .col-total { background: #eef1f6 !important; font-weight: 700; color: var(--primary); }
    table.pivot tbody td.zero { color: #c2cad6; }
    table.pivot tfoot td { background: var(--accent-soft) !important; font-weight: 800; color: var(--primary); font-size: 13.5px; border-top: 2px solid var(--border); border-bottom: none; }
    table.pivot tfoot td:first-child { text-align: left; }
    table.pivot .val-cell { font-family: 'Courier New', monospace; font-weight: 600; }

    .status-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 100px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
    .s-01 { background: #e9f9f2; color: #157a53; }
    .s-02 { background: var(--warning-soft); color: #96700f; }
    .s-03 { background: var(--accent-soft); color: var(--accent-dark); }

    .toolbar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 14px 22px; border-bottom: 1px solid var(--border); background: var(--surface); }
    .input-search { display: flex; align-items: center; gap: 8px; background: var(--white); border: 1.5px solid var(--border); border-radius: 9px; padding: 7px 12px; min-width: 200px; flex: 1; max-width: 320px; transition: border-color .15s; }
    .input-search:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(26,188,156,.1); }
    .input-search i { color: var(--muted); font-size: 14px; flex-shrink: 0; }
    .input-search input { border: none; background: none; outline: none; font-family: inherit; font-size: 13px; color: var(--text); width: 100%; }
    .input-search input::placeholder { color: var(--muted); }

    .filter-select { appearance: none; background: var(--white) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%237a8fa6'/%3E%3C/svg%3E") no-repeat right 10px center; border: 1.5px solid var(--border); border-radius: 9px; padding: 7px 30px 7px 12px; font-size: 13px; font-family: inherit; color: var(--text); cursor: pointer; outline: none; transition: border-color .15s; }
    .filter-select:focus { border-color: var(--accent); }

    .ms-vendor-wrap { position: relative; display: inline-block; min-width: 200px; }
    .ms-trigger { display: flex; align-items: center; justify-content: space-between; gap: 8px; border: 1.5px solid var(--border); border-radius: 9px; padding: 7px 12px; background: var(--white); font-size: 13px; font-family: inherit; color: var(--text); cursor: pointer; white-space: nowrap; transition: border-color .15s; user-select: none; min-height: 36px; }
    .ms-trigger:hover, .ms-trigger.open { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(26,188,156,.1); }
    .ms-trigger-label { overflow: hidden; text-overflow: ellipsis; max-width: 170px; color: var(--text); }
    .ms-trigger-label.placeholder { color: var(--muted); }
    .ms-trigger-arrow { color: var(--muted); font-size: 11px; flex-shrink: 0; transition: transform .2s; }
    .ms-trigger.open .ms-trigger-arrow { transform: rotate(180deg); }
    .ms-badge { background: var(--info); color: #fff; border-radius: 100px; font-size: 10.5px; font-weight: 700; padding: 2px 7px; flex-shrink: 0; }
    .ms-dropdown { position: absolute; top: calc(100% + 6px); left: 0; min-width: 100%; max-width: 300px; background: var(--white); border: 1.5px solid var(--border); border-radius: 12px; box-shadow: 0 8px 28px rgba(28,43,69,.14); z-index: 999; overflow: hidden; display: none; }
    .ms-dropdown.open { display: block; }
    .ms-search-wrap { padding: 10px 12px 8px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 7px; }
    .ms-search-wrap i { color: var(--muted); font-size: 13px; }
    .ms-search { border: none; outline: none; font-family: inherit; font-size: 13px; color: var(--text); width: 100%; background: none; }
    .ms-search::placeholder { color: var(--muted); }
    .ms-actions { display: flex; gap: 6px; padding: 8px 12px; border-bottom: 1px solid var(--border); }
    .ms-action-btn { font-size: 11.5px; font-weight: 600; font-family: inherit; padding: 3px 10px; border-radius: 6px; border: 1.5px solid var(--border); background: var(--white); color: var(--muted); cursor: pointer; transition: all .13s; }
    .ms-action-btn:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }
    .ms-list { max-height: 220px; overflow-y: auto; padding: 6px 0; }
    .ms-item { display: flex; align-items: center; gap: 9px; padding: 7px 14px; cursor: pointer; font-size: 12.5px; color: var(--text); transition: background .1s; }
    .ms-item:hover { background: var(--surface); }
    .ms-item.checked { background: var(--accent-soft); }
    .ms-item input[type=checkbox] { accent-color: var(--accent); width: 14px; height: 14px; flex-shrink: 0; cursor: pointer; }
    .ms-item label { cursor: pointer; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ms-empty { padding: 18px 14px; text-align: center; color: var(--muted); font-size: 12.5px; }

    .pivot-filter-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 12px 22px; border-bottom: 1px solid var(--border); background: var(--surface); }

    .plan-select-wrap { position: relative; display: inline-block; min-width: 180px; }
    .plan-select-wrap select { appearance: none; background: var(--white) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%237a8fa6'/%3E%3C/svg%3E") no-repeat right 10px center; border: 1.5px solid var(--border); border-radius: 9px; padding: 7px 30px 7px 12px; font-size: 13px; font-family: inherit; color: var(--text); cursor: pointer; outline: none; transition: border-color .15s; width: 100%; }
    .plan-select-wrap select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(26,188,156,.1); }
    .plan-select-wrap select.active { border-color: var(--accent); color: var(--accent-dark); font-weight: 600; background-color: var(--accent-soft); }

    .toolbar-right { margin-left: auto; display: flex; align-items: center; gap: 8px; }
    .count-badge { font-size: 12px; font-weight: 700; color: var(--accent-dark); background: var(--accent-soft); border: 1px solid rgba(26,188,156,.2); border-radius: 100px; padding: 4px 12px; }

    .date-range-wrap { display: flex; align-items: center; gap: 7px; background: var(--white); border: 1.5px solid var(--border); border-radius: 9px; padding: 6px 12px; transition: border-color .15s; }
    .date-range-wrap:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(26,188,156,.1); }
    .date-range-wrap i { color: var(--accent-dark); font-size: 13px; flex-shrink: 0; }
    .date-range-label { font-size: 12px; font-weight: 700; color: var(--muted); white-space: nowrap; }
    .date-input { border: none; outline: none; font-family: inherit; font-size: 12.5px; color: var(--text); background: none; cursor: pointer; width: 130px; }
    .date-input::-webkit-calendar-picker-indicator { opacity: .5; cursor: pointer; }
    .date-sep { font-size: 12px; color: var(--muted); font-weight: 600; }

    .btn-toolbar { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border: 1.5px solid var(--border); border-radius: 9px; background: var(--white); color: var(--muted); font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s; }
    .btn-toolbar:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-soft); }

    .detail-wrap { overflow-x: auto; overflow-y: auto; max-height: 580px; }
    table.detail { width: 100%; border-collapse: collapse; min-width: 800px; }
    table.detail thead th { background: var(--primary); color: #fff; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; padding: 11px 14px; text-align: left; white-space: nowrap; position: sticky; top: 0; z-index: 2; border-right: 1px solid rgba(255,255,255,.1); }
    table.detail thead th:last-child { border-right: none; }
    table.detail thead th.sortable { cursor: pointer; user-select: none; }
    table.detail thead th.sortable:hover { background: #3a6080; }
    table.detail thead th .sort-icon { margin-left: 4px; opacity: .5; font-size: 10px; }
    table.detail thead th.sorted .sort-icon { opacity: 1; }
    table.detail tbody tr { border-bottom: 1px solid #f0f4f8; transition: background .1s; }
    table.detail tbody tr:last-child { border-bottom: none; }
    table.detail tbody tr:hover { background: var(--surface); }
    table.detail tbody td { padding: 10px 14px; font-size: 12.5px; white-space: nowrap; color: var(--text); }
    table.detail tbody td.center { text-align: center; }
    table.detail tbody td.muted { color: var(--muted); font-size: 12px; }
    table.detail tbody td.mono { font-family: 'Courier New', monospace; font-size: 12px; color: var(--primary); }

    .state-box { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 60px 20px; color: var(--muted); text-align: center; }
    .state-box i { font-size: 38px; opacity: .35; }
    .state-box p { font-size: 13.5px; font-weight: 600; }
    .state-box small { font-size: 12px; opacity: .7; }
    .spinner { display: inline-block; width: 28px; height: 28px; border: 3px solid var(--border); border-top-color: var(--info); border-radius: 50%; animation: spin .7s linear infinite; }

    .pagination { display: flex; align-items: center; justify-content: space-between; padding: 12px 22px; border-top: 1px solid var(--border); flex-wrap: wrap; gap: 8px; background: #fafcfe; }
    .pagination-info { font-size: 12.5px; color: var(--muted); font-weight: 500; }
    .page-btns { display: flex; align-items: center; gap: 4px; }
    .page-btn { width: 30px; height: 30px; border-radius: 7px; border: 1.5px solid var(--border); background: var(--white); color: var(--text); font-size: 12.5px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .13s; font-family: inherit; }
    .page-btn:hover { border-color: var(--info); color: var(--info); }
    .page-btn.active { background: var(--info); border-color: var(--info); color: #fff; }
    .page-btn:disabled { opacity: .4; cursor: not-allowed; }

    .toast { position: fixed; bottom: 24px; right: 24px; background: var(--primary); color: #fff; padding: 12px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 20px rgba(0,0,0,.18); opacity: 0; transform: translateY(12px); transition: opacity .2s, transform .2s; pointer-events: none; z-index: 9999; }
    .toast.show { opacity: 1; transform: none; }
    .toast.error { background: var(--danger); }

    .cell-btn { display: inline-flex; align-items: center; gap: 5px; padding: 4px 11px; border-radius: 100px; font-size: 11.5px; font-weight: 700; cursor: pointer; border: 1.5px solid; transition: all .13s; white-space: nowrap; font-family: inherit; background: none; }
    .cell-btn.fat  { color: var(--secondary-dark); border-color: #d6cdf2; background: var(--secondary-soft); }
    .cell-btn.fat:hover  { background: var(--secondary); border-color: var(--secondary); color: #fff; box-shadow: 0 2px 8px rgba(105,82,201,.3); }
    .cell-btn.img  { color: var(--accent-dark); border-color: #c3d0f7; background: var(--accent-soft); }
    .cell-btn.img:hover  { background: var(--accent); border-color: var(--accent); color: #fff; box-shadow: 0 2px 8px rgba(52,87,213,.3); }
    .cell-btn.none { color: var(--muted); border-color: var(--border); background: #f8fafc; cursor: default; }

    .modal-overlay { position: fixed; inset: 0; background: rgba(15,25,40,.55); backdrop-filter: blur(3px); z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 20px; opacity: 0; transition: opacity .2s; pointer-events: none; }
    .modal-overlay.open { opacity: 1; pointer-events: all; }
    .modal-box { background: var(--white); border-radius: 18px; box-shadow: 0 20px 60px rgba(0,0,0,.22); width: 100%; max-width: 760px; max-height: 88vh; display: flex; flex-direction: column; overflow: hidden; transform: translateY(16px) scale(.98); transition: transform .2s; }
    .modal-overlay.open .modal-box { transform: none; }
    .modal-header { padding: 18px 24px 14px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-shrink: 0; }
    .modal-title { font-size: 15px; font-weight: 800; color: var(--primary); display: flex; align-items: center; gap: 8px; }
    .modal-title i { color: var(--accent); }
    .modal-subtitle { font-size: 12px; color: var(--muted); font-weight: 500; margin-top: 2px; }
    .modal-close { width: 32px; height: 32px; border-radius: 8px; border: 1.5px solid var(--border); background: var(--white); color: var(--muted); font-size: 16px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .13s; flex-shrink: 0; }
    .modal-close:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-soft); }
    .modal-close i { pointer-events: none; }
    .modal-body { padding: 20px 24px; overflow-y: auto; flex: 1; }

    .fat-list { display: flex; flex-wrap: wrap; gap: 8px; }
    .fat-tag { padding: 5px 14px; border-radius: 100px; background: var(--secondary-soft); color: var(--secondary-dark); font-size: 12.5px; font-weight: 700; border: 1.5px solid #d6cdf2; font-family: 'Courier New', monospace; }
    .fat-empty { color: var(--muted); font-size: 13px; text-align: center; padding: 20px; }
    table.fat-table { width: 100%; border-collapse: collapse; font-size: 12.5px; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; }
    table.fat-table thead th { background: var(--primary); color: #fff; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; padding: 9px 14px; text-align: left; }
    table.fat-table thead th:last-child { text-align: center; }
    table.fat-table tbody tr { border-bottom: 1px solid #f0f4f8; transition: background .1s; }
    table.fat-table tbody tr:last-child { border-bottom: none; }
    table.fat-table tbody tr:hover { background: var(--secondary-soft); }
    table.fat-table tbody td { padding: 8px 14px; }
    table.fat-table tbody td.fat-id-cell { font-family: 'Courier New', monospace; font-weight: 700; color: var(--secondary-dark); }
    table.fat-table tbody td.hp-cell { text-align: center; font-family: 'Courier New', monospace; font-size: 12px; color: var(--primary); }
    .img-section { margin-bottom: 20px; }
    .img-section:last-child { margin-bottom: 0; }
    .img-section:last-child { margin-bottom: 0; }
    .img-section-title { font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; color: var(--muted); margin-bottom: 10px; display: flex; align-items: center; gap: 6px; }
    .img-section-title i { font-size: 13px; }
    .img-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 10px; }
    .img-thumb-wrap { border-radius: 10px; overflow: hidden; border: 1.5px solid var(--border); aspect-ratio: 4/3; background: var(--surface); cursor: pointer; position: relative; transition: border-color .13s, box-shadow .13s; }
    .img-thumb-wrap:hover { border-color: var(--accent); box-shadow: 0 4px 14px rgba(52,87,213,.2); }
    .img-thumb-wrap img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .img-thumb-wrap .img-overlay { position: absolute; inset: 0; background: rgba(0,0,0,.35); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity .15s; color: #fff; font-size: 22px; }
    .img-thumb-wrap:hover .img-overlay { opacity: 1; }
    .img-empty { font-size: 12.5px; color: var(--muted); font-style: italic; padding: 4px 0; }
    .lightbox { position: fixed; inset: 0; background: rgba(0,0,0,.92); z-index: 11000; display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity .2s; pointer-events: none; }
    .lightbox.open { opacity: 1; pointer-events: all; }
    .lightbox img { max-width: 92vw; max-height: 88vh; border-radius: 10px; box-shadow: 0 8px 40px rgba(0,0,0,.5); object-fit: contain; }
    .lightbox-close { position: absolute; top: 18px; right: 22px; width: 38px; height: 38px; border-radius: 10px; background: rgba(255,255,255,.12); border: 1.5px solid rgba(255,255,255,.2); color: #fff; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: background .13s; }
    .lightbox-close:hover { background: var(--accent); }
    .lightbox-close i { pointer-events: none; }

    @media (max-width: 768px) {
      .page { padding: 14px 12px; gap: 14px; }
      .page-header { flex-direction: column; gap: 10px; }
      .page-header-right { width: 100%; }
      .btn-refresh { width: 100%; justify-content: center; padding: 10px 18px; }
      .kpi-row { grid-template-columns: repeat(2, 1fr); gap: 10px; }
      .kpi-value { font-size: 22px; }
      .kpi-card { padding: 12px 14px; }
      .section-head { padding: 12px 14px 10px; flex-direction: column; align-items: flex-start; gap: 8px; }
      .pivot-filter-bar { padding: 10px 12px; gap: 8px; flex-direction: column; align-items: stretch; }
      .pivot-filter-bar > span { display: none; }
      .ms-vendor-wrap { min-width: 0; width: 100%; }
      .ms-trigger { width: 100%; min-height: 40px; }
      .plan-select-wrap { width: 100%; min-width: 0; }
      .plan-select-wrap select { width: 100%; min-height: 40px; font-size: 13.5px; }
      .date-range-wrap { width: 100%; }
      .date-input { width: 1px; flex: 1; }
      .date-range-label { display: none; }
      .toolbar { flex-direction: column; }
      .toolbar > .input-search { max-width: none; width: 100%; }
      .filter-select { width: 100%; }
      table.detail { min-width: 0; }
      table.pivot { min-width: 0; }
      table.detail thead th, table.detail tbody td { padding: 8px 10px; font-size: 11px; }
      table.pivot th, table.pivot td { padding: 8px 10px; font-size: 11.5px; }
      .status-pill { font-size: 10px; padding: 2px 7px; }
      .modal-box { max-width: 100%; border-radius: 14px; }
      .modal-header { padding: 14px 16px 12px; }
      .modal-body { padding: 14px 16px; }
      .img-grid { grid-template-columns: repeat(2, 1fr); }
      .kpi-value.small { font-size: 18px; }
      .kpi-label { font-size: 10px; }
      .pagination { flex-direction: column; align-items: stretch; gap: 6px; }
      .pagination-info { text-align: center; }
      .page-btns { justify-content: center; }
    }
  </style>
</head>
<body class="page">
  <div class="page-header">
    <div class="page-header-left">
      <div class="page-subtitle">Summary CQT Survey</div>
      <div class="page-title"><i class="bi bi-clipboard2-data-fill"></i>Survey CQT</div>
    </div>
    <div class="page-header-right">
      <div class="img-dl-wrap" id="img-dl-wrap">
        <button class="btn-images" onclick="toggleImgDlMenu(event)" id="btn-images">
          <i class="bi bi-images"></i> Download Images <i class="bi bi-chevron-down" style="font-size:10px;"></i>
        </button>
        <div class="img-dl-menu" id="img-dl-menu">
          <button onclick="downloadImages('')"><i class="bi bi-archive-fill"></i> Semua Folder (ZIP)</button>
          <button onclick="downloadImages('image_fat')"><i class="bi bi-folder-fill"></i> image_fat</button>
          <button onclick="downloadImages('image_ktp')"><i class="bi bi-folder-fill"></i> image_ktp</button>
          <button onclick="downloadImages('image_selfie')"><i class="bi bi-folder-fill"></i> image_selfie</button>
        </div>
      </div>
      <button class="btn-excel" onclick="downloadExcel()">
        <i class="bi bi-file-earmark-excel-fill"></i> Download Excel
      </button>
      <button class="btn-refresh" id="btn-refresh" onclick="fetchData()">
        <i class="bi bi-arrow-clockwise"></i> Refresh
      </button>
    </div>
  </div>

  <div class="kpi-row" id="kpi-row">
    <div class="kpi-card"><div class="kpi-label"><span class="dot" style="background:var(--s1);"></span>Total</div><div class="kpi-value" id="kpi-total">0</div></div>
    <div class="kpi-card"><div class="kpi-label"><span class="dot" style="background:var(--s1);"></span>Done Survey</div><div class="kpi-value small" id="kpi-s1">0</div><div class="kpi-pct" id="kpi-s1-pct"></div></div>
    <div class="kpi-card"><div class="kpi-label"><span class="dot" style="background:var(--s2);"></span>Partial Survey</div><div class="kpi-value small" id="kpi-s2">0</div><div class="kpi-pct" id="kpi-s2-pct"></div></div>
    <div class="kpi-card"><div class="kpi-label"><span class="dot" style="background:var(--s3);"></span>On Schedule</div><div class="kpi-value small" id="kpi-s3">0</div><div class="kpi-pct" id="kpi-s3-pct"></div></div>
  </div>

  <div class="section-card" id="pivot-section">
    <div class="section-head">
      <div class="section-title"><i class="bi bi-grid-3x3-gap-fill"></i>Pivot Table</div>
      <div class="count-badge" id="pivot-count-label">Total: 0</div>
    </div>
    <div class="pivot-filter-bar" id="pivot-filter-bar">
      <span style="font-size:12px;font-weight:600;color:var(--muted);">Vendor:</span>
      <div class="ms-vendor-wrap" id="pivot-vendor-wrap">
        <div class="ms-trigger" onclick="toggleMsDropdown('pivot')" id="pivot-ms-trigger">
          <span class="ms-trigger-label placeholder" id="pivot-ms-label">All Vendors</span>
          <span class="ms-badge" id="pivot-ms-badge" style="display:none;">0</span>
          <i class="bi bi-chevron-down ms-trigger-arrow"></i>
        </div>
        <div class="ms-dropdown" id="pivot-ms-dropdown">
          <div class="ms-search-wrap"><i class="bi bi-search"></i><input class="ms-search" id="pivot-ms-search" placeholder="Cari vendor..." oninput="renderMsList('pivot',this.value)"></div>
          <div class="ms-actions"><button class="ms-action-btn" onclick="msSelectAll('pivot')">All</button><button class="ms-action-btn" onclick="msDeselectAll('pivot')">None</button></div>
          <div class="ms-list" id="pivot-ms-list"></div>
        </div>
      </div>
    </div>
    <div class="section-body">
      <div class="pivot-wrap" id="pivot-container">
        <div class="state-box"><div class="spinner"></div><p>Loading...</p></div>
      </div>
    </div>
  </div>

  <div class="section-card">
    <div class="section-head">
      <div class="section-title"><i class="bi bi-table"></i>Survey Detail</div>
      <div class="toolbar-right"><span class="count-badge" id="detail-count-label">Filtered: 0</span></div>
    </div>
    <div class="toolbar">
      <div class="input-search"><i class="bi bi-search"></i><input type="text" id="inp-search" placeholder="Search permit / node / kota..." oninput="applyFilters()"></div>
      <select class="filter-select" id="filter-status" onchange="applyFilters()">
        <option value="">All Status</option>
        <option value="01. Done Survey">Done Survey</option>
        <option value="02. Partial Survey">Partial Survey</option>
        <option value="03. On Schedule">On Schedule</option>
      </select>
      <div class="ms-vendor-wrap" id="detail-vendor-wrap">
        <div class="ms-trigger" onclick="toggleMsDropdown('detail')" id="detail-ms-trigger">
          <span class="ms-trigger-label placeholder" id="detail-ms-label">All Vendors</span>
          <span class="ms-badge" id="detail-ms-badge" style="display:none;">0</span>
          <i class="bi bi-chevron-down ms-trigger-arrow"></i>
        </div>
        <div class="ms-dropdown" id="detail-ms-dropdown">
          <div class="ms-search-wrap"><i class="bi bi-search"></i><input class="ms-search" id="detail-ms-search" placeholder="Cari vendor..." oninput="renderMsList('detail',this.value)"></div>
          <div class="ms-actions"><button class="ms-action-btn" onclick="msSelectAll('detail')">All</button><button class="ms-action-btn" onclick="msDeselectAll('detail')">None</button></div>
          <div class="ms-list" id="detail-ms-list"></div>
        </div>
      </div>
      <div class="date-range-wrap" style="margin-left:auto;">
        <i class="bi bi-calendar3"></i>
        <span class="date-range-label">From:</span>
        <input type="date" class="date-input" id="date-from" onchange="applyFilters()">
        <span class="date-sep">–</span>
        <input type="date" class="date-input" id="date-to" onchange="applyFilters()">
      </div>
      <button class="btn-toolbar" onclick="clearFilters()"><i class="bi bi-x-circle"></i> Clear</button>
    </div>
    <div class="section-body">
      <div class="detail-wrap" id="detail-wrap">
        <table class="detail" id="detail-table">
          <thead>
            <tr>
              <th class="sortable" onclick="sortBy('permit_id')" id="sort-permit_id">Permit ID <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('node_id')" id="sort-node_id">Node ID <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('fdt_id_cqt')" id="sort-fdt_id_cqt">FDT ID <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('vendor')" id="sort-vendor">Vendor <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('city_town')" id="sort-city_town">City/Town <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('survey_status')" id="sort-survey_status">Status <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('plan_date_survey')" id="sort-plan_date_survey">Plan Survey <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('actual_date_survey')" id="sort-actual_date_survey">Actual Date <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('hp_query')" id="sort-hp_query">HP Query <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('total_fat')" id="sort-total_fat">FAT <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('surveyor_name')" id="sort-surveyor_name">Surveyor <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('weather')" id="sort-weather">Weather <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('hp_estimate')" id="sort-hp_estimate">HP Est <i class="bi bi-chevron-expand sort-icon"></i></th>
              <th class="sortable" onclick="sortBy('has_images')" id="sort-has_images">Images <i class="bi bi-chevron-expand sort-icon"></i></th>
            </tr>
          </thead>
          <tbody id="detail-tbody">
            <tr><td colspan="14"><div class="state-box"><div class="spinner"></div><p>Loading...</p></div></td></tr>
          </tbody>
        </table>
      </div>
      <div class="pagination" id="pagination" style="display:none;">
        <div class="pagination-info" id="pagination-info">Showing 0–0 of 0</div>
        <div class="page-btns" id="page-btns"></div>
      </div>
    </div>
  </div>

  <div class="modal-overlay" id="modal-fats" onclick="closeModal(event,'modal-fats')">
    <div class="modal-box" onclick="event.stopPropagation()">
      <div class="modal-header"><div><div class="modal-subtitle">Detail FAT</div><div class="modal-title" id="modal-fats-title">FAT</div></div><button class="modal-close" onclick="closeModal(event,'modal-fats')"><i class="bi bi-x-lg"></i></button></div>
      <div class="modal-body" id="modal-fats-body"></div>
    </div>
  </div>

  <div class="modal-overlay" id="modal-images" onclick="closeModal(event,'modal-images')">
    <div class="modal-box" onclick="event.stopPropagation()">
      <div class="modal-header"><div><div class="modal-subtitle">Survey Images</div><div class="modal-title" id="modal-images-title">Images</div></div><button class="modal-close" onclick="closeModal(event,'modal-images')"><i class="bi bi-x-lg"></i></button></div>
      <div class="modal-body" id="modal-images-body"></div>
    </div>
  </div>

  <div class="modal-overlay" id="modal-img-info" onclick="closeModal(event,'modal-img-info')">
    <div class="modal-box" style="max-width:400px;" onclick="event.stopPropagation()">
      <div class="modal-body" style="padding:32px 28px 28px;text-align:center;">
        <div id="img-info-icon" style="width:56px;height:56px;border-radius:50%;background:var(--warning-soft);color:var(--warning);display:flex;align-items:center;justify-content:center;font-size:26px;margin:0 auto 16px;">
          <i class="bi bi-info-circle-fill"></i>
        </div>
        <div id="img-info-title" style="font-size:15.5px;font-weight:800;color:var(--text);margin-bottom:8px;">Tidak Ada Gambar</div>
        <div id="img-info-msg" style="font-size:13px;color:var(--muted);line-height:1.6;margin-bottom:22px;"></div>
        <button class="btn-toolbar" style="width:100%;justify-content:center;padding:10px;" onclick="closeModal(event,'modal-img-info')">Tutup</button>
      </div>
    </div>
  </div>

  <div class="lightbox" id="lightbox" onclick="closeLightbox(event)">
    <button class="lightbox-close" onclick="closeLightbox(event)"><i class="bi bi-x-lg"></i></button>
    <img id="lightbox-img" src="" alt="">
  </div>

  <div id="toast" class="toast"><i class="bi bi-check2"></i><span id="toast-msg"></span></div>

  <script>
    // ── STATE ──
    let allRows            = [];
    let filteredRows       = [];
    let page               = 1;
    const PER_PAGE         = 50;
    let sortCol            = '';
    let sortDir            = 1;
    let allVendors         = [];
    let selectedVendors    = { pivot: new Set(), detail: new Set() };
    let rawPivotData       = null;
    let STATUS_ORDER       = { '01. Done Survey':1, '02. Partial Survey':2, '03. On Schedule':3 };
    let STATUS_CLASS       = { '01. Done Survey':'s-01', '02. Partial Survey':'s-02', '03. On Schedule':'s-03' };
    let STATUS_ICON        = { '01. Done Survey':'bi-check-circle-fill','02. Partial Survey':'bi-hourglass-split','03. On Schedule':'bi-calendar-check-fill' };

    // ── DOWNLOAD EXCEL ──
    function downloadExcel() {
      window.open('../../API/admin/survey_cqt/export_excel.php', '_blank');
    }

    // ── DOWNLOAD IMAGES (ZIP) ──
    function toggleImgDlMenu(e) {
      e.stopPropagation();
      document.getElementById('img-dl-menu').classList.toggle('open');
      document.getElementById('btn-images').classList.toggle('open');
    }
    document.addEventListener('click', (e) => {
      const wrap = document.getElementById('img-dl-wrap');
      if (wrap && !wrap.contains(e.target)) {
        document.getElementById('img-dl-menu').classList.remove('open');
        document.getElementById('btn-images').classList.remove('open');
      }
    });

    function showImgInfoPopup(message, isError) {
      const icon = document.getElementById('img-info-icon');
      const title = document.getElementById('img-info-title');
      icon.innerHTML = isError
        ? '<i class="bi bi-exclamation-triangle-fill"></i>'
        : '<i class="bi bi-info-circle-fill"></i>';
      icon.style.background = isError ? 'var(--danger-soft)' : 'var(--warning-soft)';
      icon.style.color = isError ? 'var(--danger)' : 'var(--warning)';
      title.textContent = isError ? 'Gagal Download' : 'Tidak Ada Gambar';
      document.getElementById('img-info-msg').textContent = message;
      document.getElementById('modal-img-info').classList.add('open');
      document.body.style.overflow = 'hidden';
    }

    async function downloadImages(folder) {
      document.getElementById('img-dl-menu').classList.remove('open');
      const btn = document.getElementById('btn-images');
      btn.classList.remove('open');
      btn.classList.add('loading');
      btn.disabled = true;

      const url = '../../API/admin/survey_cqt/download_all_images.php' + (folder ? ('?folder=' + encodeURIComponent(folder)) : '');
      const label = folder ? folder : 'semua folder';
      showToast(`Menyiapkan ZIP gambar (${label})...`);

      try {
        const res = await fetch(url);
        const contentType = res.headers.get('Content-Type') || '';

        if (contentType.includes('application/json')) {
          // Server merespons JSON = bukan file zip (biasanya berarti tidak ada gambar / error)
          const data = await res.json();
          showImgInfoPopup(data.message || 'Tidak ada gambar untuk didownload.', !res.ok && res.status !== 404);
          return;
        }

        if (!res.ok) {
          showImgInfoPopup(`Gagal mendownload gambar (HTTP ${res.status}).`, true);
          return;
        }

        const blob = await res.blob();
        if (!blob.size) {
          showImgInfoPopup('Tidak ada gambar untuk didownload.', false);
          return;
        }

        const disposition = res.headers.get('Content-Disposition') || '';
        const match = disposition.match(/filename="?([^"]+)"?/);
        const fileName = match ? match[1] : `${folder || 'survey_cqt_images'}.zip`;

        const blobUrl = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = blobUrl;
        a.download = fileName;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(blobUrl);
        showToast('Download gambar dimulai');
      } catch (e) {
        showImgInfoPopup('Terjadi kesalahan saat mendownload: ' + e.message, true);
      } finally {
        btn.classList.remove('loading');
        btn.disabled = false;
      }
    }

    // ── FETCH ──
    async function fetchData() {
      const btn = document.getElementById('btn-refresh');
      btn.disabled = true; btn.classList.add('spinning');
      document.getElementById('detail-tbody').innerHTML = `<tr><td colspan="14"><div class="state-box"><div class="spinner"></div><p>Loading...</p></div></td></tr>`;

      try {
        const res  = await fetch('../../API/admin/survey_cqt/get_survey_cqt_summary.php');
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Unknown error');

        rawPivotData = data;
        renderKpi(data);
        renderPivot(data, selectedVendors.pivot);
        populateVendorFilter(data.contractors || []);
        allRows = data.details || [];
        applyFilters();
        showToast('Data berhasil dimuat');
      } catch (e) {
        document.getElementById('pivot-container').innerHTML = errorBox(e.message);
        document.getElementById('detail-tbody').innerHTML = `<tr><td colspan="14">${errorBox(e.message)}</td></tr>`;
        showToast(e.message, true);
      } finally {
        btn.disabled = false; btn.classList.remove('spinning');
      }
    }

    function renderKpi(data) {
      const pivot = data.pivot || [];
      const total = data.total_count || 0;
      const counts = {};
      pivot.forEach(r => { counts[r.survey_status] = r.total || 0; });
      document.getElementById('kpi-total').textContent = total.toLocaleString();
      const map = { s1:'01. Done Survey', s2:'02. Partial Survey', s3:'03. On Schedule' };
      for (const [id, st] of Object.entries(map)) {
        const v = counts[st] || 0;
        const el = document.getElementById('kpi-'+id);
        const p = document.getElementById('kpi-'+id+'-pct');
        if (el) el.textContent = v.toLocaleString();
        if (p) p.textContent = total ? ((v/total)*100).toFixed(1)+'%' : '';
      }
    }

    function renderPivot(data, vendors) {
      const container = document.getElementById('pivot-container');
      const statuses = data.statuses || [];
      const targets = data.pivot || [];
      if (!targets.length) { container.innerHTML = '<div class="state-box"><i class="bi bi-bar-chart-fill"></i><p>No data</p></div>'; return; }

      const showVendors = vendors.size ? data.contractors.filter(c => vendors.has(c)) : data.contractors;
      const filtered = targets.filter(r => showVendors.some(c => r[c] > 0));
      const colTotal = targets.filter(r => r.survey_status !== 'Grand Total').slice(-1)[0];
      if (!showVendors.length) { container.innerHTML = '<div class="state-box"><p>No data</p></div>'; return; }

      let h = '<table class="pivot"><thead><tr><th>Survey Status</th>';
      showVendors.forEach(c => { h+=`<th class="col-total">${escHtml(c)}</th>`; });
      h+= '<th class="col-total">Total</th></tr></thead><tbody>';
      let grandT = 0;
      filtered.forEach(r => {
        const sc = (r.survey_status === 'Grand Total') ? '' : (STATUS_CLASS[r.survey_status] || '');
        const label = r.survey_status === 'Grand Total' ? 'GRAND TOTAL' : r.survey_status;
        let cls = r.survey_status === 'Grand Total' ? 'style="background:#e8f0fe!important;font-weight:800;"' : '';
        h+= `<tr ${cls}><td><span class="status-pill ${sc}">${escHtml(label)}</span></td>`;
        let rowT = 0;
        showVendors.forEach(c => {
          const v = r[c] || 0; rowT += v;
          h+= `<td class="val-cell ${v===0?'zero':''}">${v||'0'}</td>`;
        });
        h+= `<td class="val-cell" style="font-weight:800;">${rowT}</td></tr>`;
        if (r.survey_status === 'Grand Total') grandT = rowT;
      });
      h+= '</tbody></table>';
      container.innerHTML = h;

      const totalCount = grandT;
      document.getElementById('pivot-count-label').textContent = `Total: ${totalCount.toLocaleString()}`;
    }

    function populateVendorFilter(vendors) {
      allVendors = vendors;
      renderMsList('pivot');
      renderMsList('detail');
    }

    function toggleMsDropdown(type) {
      const el = document.getElementById(`${type}-ms-dropdown`);
      const open = el.classList.toggle('open');
      document.getElementById(`${type}-ms-trigger`).classList.toggle('open', open);
      if (open) document.getElementById(`${type}-ms-search`)?.focus();
    }
    document.addEventListener('click', e => {
      ['pivot','detail'].forEach(t => {
        const wrap = document.getElementById(`${t}-vendor-wrap`);
        if (wrap && !wrap.contains(e.target)) {
          document.getElementById(`${t}-ms-dropdown`).classList.remove('open');
          document.getElementById(`${t}-ms-trigger`).classList.remove('open');
        }
      });
    });

    function renderMsList(type, query) {
      const list = document.getElementById(`${type}-ms-list`);
      const sel  = selectedVendors[type];
      let items  = query ? allVendors.filter(v => v.toLowerCase().includes(query.toLowerCase())) : allVendors;
      if (!items.length) { list.innerHTML = '<div class="ms-empty">Tidak ada vendor</div>'; return; }
      list.innerHTML = items.map(v => {
        const c = sel.has(v) ? 'checked' : '';
        return `<div class="ms-item ${c}" onclick="msToggle('${type}','${escHtml(v)}')"><input type="checkbox" ${c?'checked':''} onchange="msToggle('${type}','${escHtml(v)}')"><label>${escHtml(v)}</label></div>`;
      }).join('');
      updateMsLabel(type);
    }

    function msToggle(type, v) {
      const s = selectedVendors[type];
      s.has(v) ? s.delete(v) : s.add(v);
      renderMsList(type, document.getElementById(`${type}-ms-search`).value);
      if (type === 'pivot' && rawPivotData) renderPivot(rawPivotData, s);
      else applyFilters();
    }
    function msSelectAll(type) { selectedVendors[type] = new Set(); renderMsList(type); if(type==='pivot'&&rawPivotData)renderPivot(rawPivotData,selectedVendors.pivot); else applyFilters(); }
    function msDeselectAll(type) {
      selectedVendors[type] = new Set(allVendors);
      renderMsList(type); if(type==='pivot'&&rawPivotData)renderPivot(rawPivotData,selectedVendors.pivot); else applyFilters();
    }
    function updateMsLabel(type) {
      const sel = selectedVendors[type];
      const lbl = document.getElementById(`${type}-ms-label`);
      const badge = document.getElementById(`${type}-ms-badge`);
      if (!sel.size || sel.size === allVendors.length) {
        lbl.textContent = 'All Vendors'; lbl.classList.add('placeholder'); badge.style.display = 'none';
      } else {
        lbl.textContent = [...sel].join(', '); lbl.classList.remove('placeholder');
        badge.textContent = sel.size; badge.style.display = 'inline';
      }
    }

    function applyFilters() {
      const q    = (document.getElementById('inp-search').value || '').toLowerCase();
      const st   = document.getElementById('filter-status').value || '';
      const df   = document.getElementById('date-from').value;
      const dt   = document.getElementById('date-to').value;
      const sv   = selectedVendors.detail;

      filteredRows = allRows.filter(r => {
        if (sv.size && !sv.has(r.vendor)) return false;
        if (st && r.survey_status !== st) return false;
        if (q && ![r.permit_id, r.node_id, r.city_town, r.vendor].some(f => (f||'').toLowerCase().includes(q))) return false;
        return true;
      });

      const filterDates = (r) => {
        const d = r.plan_date_survey || r.actual_date_survey || '';
        if (!d) return true;
        const dtVal = new Date(d + 'T00:00:00');
        if (df && dtVal < new Date(df+'T00:00:00')) return false;
        if (dt && dtVal > new Date(dt+'T00:00:00')) return false;
        return true;
      };
      filteredRows = filteredRows.filter(filterDates);

      page = 1;
      sortAndRender();
    }

    function clearFilters() {
      document.getElementById('inp-search').value = '';
      document.getElementById('filter-status').value = '';
      document.getElementById('date-from').value = '';
      document.getElementById('date-to').value = '';
      selectedVendors.detail = new Set(); updateMsLabel('detail');
      renderMsList('detail');
      applyFilters();
    }

    function sortBy(col) {
      if (sortCol === col) { sortDir *= -1; }
      else { sortCol = col; sortDir = 1; }
      document.querySelectorAll('#detail-table thead th').forEach(th => {
        th.classList.toggle('sorted', th.id === `sort-${col}`);
      });
      sortAndRender();
    }

    function getSortValue(r, col) {
      if (col === 'has_images') {
        return (r.image_fat || r.image_selfie || r.image_evidence) ? 1 : 0;
      }
      if (col === 'total_fat') {
        const n = Number(r.total_fat);
        if (!isNaN(n) && r.total_fat !== '') return n;
        return (r.fat_ids && r.fat_ids.length) ? r.fat_ids.length : 0;
      }
      if (col === 'hp_estimate' || col === 'hp_query') {
        const n = Number(r[col]);
        return isNaN(n) ? r[col] : n;
      }
      return r[col];
    }

    function sortAndRender() {
      const col  = sortCol;
      const dir  = sortDir;
      const rows = [...filteredRows];
      const numericCols = ['total_fat', 'hp_estimate', 'has_images'];
      const dateCols     = ['plan_date_survey', 'actual_date_survey'];

      const cmp = (a,b) => {
        if (!col) return 0;

        if (col === 'survey_status') {
          const oa = STATUS_ORDER[a.survey_status] ?? 999;
          const ob = STATUS_ORDER[b.survey_status] ?? 999;
          return (oa-ob)*dir;
        }
        if (dateCols.includes(col)) {
          const va = a[col] ? new Date(a[col]) : new Date(0);
          const vb = b[col] ? new Date(b[col]) : new Date(0);
          return (va-vb)*dir;
        }

        const rawA = getSortValue(a, col);
        const rawB = getSortValue(b, col);

        if (numericCols.includes(col) || (typeof rawA === 'number' && typeof rawB === 'number')) {
          return ((Number(rawA)||0) - (Number(rawB)||0)) * dir;
        }

        const va = (rawA||'').toString().toLowerCase();
        const vb = (rawB||'').toString().toLowerCase();
        return (va.localeCompare(vb)) * dir;
      };
      rows.sort(cmp);
      renderDetail(rows);
    }

    function renderDetail(rows) {
      const total = rows.length;
      const pages = Math.ceil(total / PER_PAGE);
      const idx   = (page - 1) * PER_PAGE;
      const paged = rows.slice(idx, idx + PER_PAGE);
      const tbody = document.getElementById('detail-tbody');
      const pag   = document.getElementById('pagination');

      if (!paged.length) {
        tbody.innerHTML = `<tr><td colspan="14"><div class="state-box"><i class="bi bi-table"></i><p>Tidak ada data</p></div></td></tr>`;
        pag.style.display = 'none';
        document.getElementById('detail-count-label').textContent = `Filtered: ${total || 0}`;
        return;
      }

      let h = '';
      paged.forEach(r => {
        const sc = STATUS_CLASS[r.survey_status || '03. On Schedule'] || 's-03';
        const icon = STATUS_ICON[r.survey_status || '03. On Schedule'] || 'bi-calendar-check-fill';
        const pStatus = r.plan_date_survey && !r.survey_status ? '03. On Schedule' : r.survey_status;
        const stClass = STATUS_CLASS[pStatus] || 's-03';
        const stIcon  = STATUS_ICON[pStatus] || 'bi-calendar-check-fill';

        const hasFat  = r.fat_ids && r.fat_ids.length;
        const hasImgs = r.image_fat || r.image_selfie || r.image_evidence;

        h+= `<tr>
          <td class="mono">${escHtml(r.permit_id||'—')}</td>
          <td>${escHtml(r.node_id||'—')}</td>
          <td class="mono">${escHtml(r.fdt_id_cqt||'—')}</td>
          <td><span style="font-weight:600;">${escHtml(r.vendor||'—')}</span></td>
          <td>${escHtml(r.city_town||'—')}</td>
          <td><span class="status-pill ${stClass}"><i class="bi ${stIcon}"></i>${escHtml(pStatus||'—')}</span></td>
          <td class="${r.plan_date_survey?'':'muted'}">${r.plan_date_survey ? formatDate(r.plan_date_survey) : '—'}</td>
          <td class="${r.actual_date_survey?'':'muted'}">${r.actual_date_survey ? formatDate(r.actual_date_survey) : '—'}</td>
          <td class="mono">${escHtml(r.hp_query||'—')}</td>
          <td class="center">${hasFat ? `<button class="cell-btn moni" onclick="showFats('${escHtml(r.permit_id)}')"><i class="bi bi-diagram-3-fill"></i>${r.total_fat||r.fat_ids.length}</button>` : `<span class="cell-btn none">—</span>`}</td>
          <td class="muted">${escHtml(r.surveyor_name||'—')}</td>
          <td>${escHtml(r.weather||'—')}</td>
          <td class="mono">${r.hp_estimate||'—'}</td>
          <td class="center">${hasImgs ? `<button class="cell-btn img" onclick="showImages('${escHtml(r.permit_id)}')"><i class="bi bi-images"></i> lihat</button>` : `<span class="cell-btn none">—</span>`}</td>
        </tr>`;
      });
      tbody.innerHTML = h;
      document.getElementById('detail-count-label').textContent = `Filtered: ${total}`;

      if (pages > 1) {
        pag.style.display = 'flex';
        pag.querySelector('#pagination-info').textContent = `Showing ${idx+1}–${Math.min(idx+PER_PAGE, total)} of ${total}`;
        let b = '';
        for (let i=1;i<=pages;i++) {
          if (i===1 || i===pages || Math.abs(i-page)<=2) {
            b+= `<button class="page-btn ${i===page?'active':''}" onclick="goPage(${i})" ${i===page?'disabled':''}>${i}</button>`;
            if (i < page-2 || (i < pages-1 && i === page+2)) b+= '<span style="padding:0 4px;color:var(--muted);">...</span>';
          }
        }
        b = b.replace(/\.\.\.\.\./g, '...');
        pag.querySelector('#page-btns').innerHTML = b;
      } else {
        pag.style.display = 'none';
      }
    }

    function goPage(p) { page = p; sortAndRender(); }

    function showFats(permitId) {
      const row = allRows.find(r => r.permit_id === permitId);
      if (!row) return;
      const titleEl = document.getElementById('modal-fats-full-title');
      document.getElementById('modal-fats-title').firstChild.textContent = '';
      document.getElementById('modal-fats-title').textContent = `FAT — ${permitId}`;
      const body = document.getElementById('modal-fats-body');
      if (!row.fat_ids || !row.fat_ids.length) {
        body.innerHTML = '<div class="fat-empty"><i class="bi bi-inbox"></i> No FAT data</div>';
      } else {
        let h = '<table class="fat-table"><thead><tr><th>Fat ID</th><th>HP Survey</th></tr></thead><tbody>';
        row.fat_ids.forEach(f => { h+= `<tr><td class="fat-id-cell">${escHtml(f.fat_id)}</td><td class="${f.hp_survey?'hp-cell':'hp-empty'}">${f.hp_survey||'—'}</td></tr>`; });
        h+= '</tbody></table>';
        body.innerHTML = h;
      }
      document.getElementById('modal-fats').classList.add('open');
      document.body.style.overflow = 'hidden';
    }

    function resolveImgSrc(src) {
      if (!src) return '';
      if (src.startsWith('data:')) return src;
      return '../../' + src.replace(/^\.\.\/+/, '');
    }

    function showImages(permitId) {
      const row = allRows.find(r => r.permit_id === permitId);
      if (!row) return;
      document.getElementById('modal-images-title').textContent = `Images — ${permitId}`;
      const body = document.getElementById('modal-images-body');
      const types = [
        { key:'image_fat',     label:'Foto FAT' },
        { key:'image_selfie',  label:'Selfie' },
        { key:'image_evidence',label:'Evidence' },
      ];
      let h = '';
      types.forEach(t => {
        const val = row[t.key];
        if (!val) return;
        const images = val.split('|').map(s=>s.trim()).filter(Boolean);
        if (!images.length) return;

        h+= `<div class="img-section" style="${h ? '' : 'margin-top:0;'}">`;
        h+= `<div class="img-section-title"><i class="bi bi-image-fill"></i>${t.label} (${images.length})</div><div class="img-grid">`;
        images.forEach(src => {
          const fullSrc = resolveImgSrc(src);
          const dataSrc = fullSrc.replace(/'/g, '&#39;');
          h+= `<div class="img-thumb-wrap"><img src="${escHtml(fullSrc)}" alt="${t.label}" loading="lazy" onclick="openLightbox(this.src)"><div class="img-overlay" onclick="openLightbox(this.parentElement.querySelector('img').src)"><i class="bi bi-eye-fill"></i></div></div>`;
        });
        h+= '</div></div>';
      });

      if (!h) h = '<div class="img-empty">Tidak ada gambar</div>';
      body.innerHTML = h;
      document.getElementById('modal-images').classList.add('open');
      document.body.style.overflow = 'hidden';
    }

    function openLightbox(src) {
      document.getElementById('lightbox-img').src = src;
      document.getElementById('lightbox').classList.add('open');
    }
    function closeLightbox(e) {
      // Close when: clicking the backdrop itself, or clicking the close button (or its icon).
      const clickedBackdrop = e.target === e.currentTarget;
      const clickedCloseBtn = !!e.target.closest('.lightbox-close');
      if (!clickedBackdrop && !clickedCloseBtn) return;
      document.getElementById('lightbox').classList.remove('open');
    }

    function closeModal(e, id) {
      // Close when: clicking the overlay backdrop itself, or clicking the close button (or its icon).
      const clickedBackdrop = !e || e.target === e.currentTarget;
      const clickedCloseBtn = e && !!e.target.closest('.modal-close');
      if (!clickedBackdrop && !clickedCloseBtn) return;
      document.getElementById(id).classList.remove('open');
      document.body.style.overflow = '';
    }

    function escHtml(s) {
      return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }

    function formatDate(d) {
      if (!d) return '';
      const dt = new Date(d + 'T00:00:00');
      if (isNaN(dt)) return d;
      return dt.toLocaleDateString('en-GB', { day:'2-digit', month:'short', year:'numeric' });
    }

    function errorBox(msg) { return `<div class="state-box"><i class="bi bi-exclamation-triangle-fill" style="color:var(--danger);"></i><p style="color:var(--danger);">${escHtml(msg)}</p></div>`; }

    function showToast(msg, isError) {
      const el = document.getElementById('toast');
      el.classList.remove('show', 'error');
      if (isError) el.classList.add('error');
      el.querySelector('span').textContent = msg;
      el.classList.add('show');
      clearTimeout(el._timeout);
      el._timeout = setTimeout(() => el.classList.remove('show'), 3000);
    }

    fetchData();
  </script>
</body>
</html>