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

require_once __DIR__ . '/../../backend/approval_access.php';

$access = normalize_access_label($_SESSION['access'] ?? '');
if ($access !== '') {
    $_SESSION['access'] = $access;
}
$is_admin_wo_base  = ($access === 'admin(WO)');
$is_admin_pmo      = ($access === 'admin(PMO)');
$is_super_admin    = ($access === 'Super Admin');
$is_admin_olt      = ($access === 'Admin (OLT)');
$is_admin_nr       = ($access === 'Admin (NR)');
$is_wo_view        = ($access === 'WO_view');
$is_admin_costing  = ($access === 'admin(Costing)');
$is_admin_hld      = is_hld_access($access);
$is_admin_lld      = is_lld_access($access);
$can_assign_vendor     = is_vendor_assign_access($access); // admin(PMO) & Super Admin
$can_upload_completion = ($is_admin_nr || $is_admin_wo_base || $is_super_admin); // Admin (NR), admin(WO), Super Admin

// admin(PMO) & Super Admin memakai tampilan/aksi yang sama persis dengan admin(WO).
$is_admin_wo       = ($is_admin_wo_base || $is_admin_pmo || $is_super_admin);
// Approval WO "Waiting for Approval" hanya untuk admin(PMO) & Super Admin.
// Role lain (WO/OLT/NR/LLD/HLD) tetap bisa membuka halaman ini tanpa tombol aksi.
$is_approval_role  = is_approval_access($access);
$has_action_access = ($is_approval_role || $is_admin_costing || $is_admin_hld || $is_admin_lld);

if (empty($_SESSION['user_id']) || !is_admin_wo_access($access)) {
    // Do not redirect directly — this page is loaded inside an iframe.
    // Send a signal to the parent so the parent handles the login redirect.
    echo '<!DOCTYPE html><html><body><script>
        if (window.parent && window.parent !== window) {
            window.parent.postMessage({type:"session_expired"}, "*");
        } else {
            window.location.href = "../../login.php";
        }
    <\/script></body></html>';
    exit;
}

$username = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $is_wo_view ? 'Work Order List' : ($is_admin_costing ? 'Work Order Costing' : 'Work Order Approval') ?></title>
<?php
// Ringkasan hak approval untuk dipakai di JS (lihat canApproveRow()).
$can_approve_types = approval_project_types($access);
?>

  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">
  <link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../../assets/css/main.css" rel="stylesheet">

  <style>
    :root {
      --c-bg:        #EEF1F5;
      --c-surface:   #FFFFFF;
      --c-border:    #DDE2E9;
      --c-border-md: #C4CDD8;
      --c-text:      #111827;
      --c-muted:     #526070;
      --c-faint:     #8FA0B0;
      --c-navy:      #13213A;
      --c-accent:    #0B5E58;
      --c-accent-dk: #084742;
      --c-accent-lt: #C8E8E4;
      --c-accent-bg: #EDF7F6;
      --c-waiting-bg:  #EBF1FB; --c-waiting-tx:  #1D4ED8;
      --c-approved-bg: #EAFAF0; --c-approved-tx: #15803D;
      --c-rejected-bg: #FEF1F0; --c-rejected-tx: #B42318;
      --c-pending-bg:  #FDF6E9; --c-pending-tx:  #B45309;
      --radius: 10px;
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
    .btn-refresh:hover { background: var(--c-accent-dk); }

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

    .section-card {
      background: var(--c-surface);
      border: 1px solid var(--c-border);
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      overflow: visible;
    }
    .section-card > .section-card-header:first-child { border-radius: var(--radius) var(--radius) 0 0; }
    .section-card-card-body:last-child,
    .wo-table-wrap:last-child,
    .pivot-wrap:last-child { border-radius: 0 0 var(--radius) var(--radius); }
    .wo-table-wrap:last-child { overflow-x: auto; }
    /* Jangan overflow:hidden — itu mengunci scroll horizontal pivot. */
    .pivot-wrap:last-child { overflow-x: auto; overflow-y: hidden; }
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
    .section-card-meta { font-size: 11px; color: var(--c-faint); }
    .section-card-body { padding: 0; }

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
      padding: 2px 8px; border-radius: 99px;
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
    table.pivot-tbl tbody tr:last-child td { border-bottom: none; }
    table.pivot-tbl tbody tr:hover td { background: #F7F9FB; }
    .pivot-row-label { font-weight: 600; color: var(--c-text); min-width: 160px; }
    .pivot-cell { text-align: center; min-width: 90px; }
    .pivot-cell.clickable, .pivot-total-col.clickable { cursor: pointer; }
    .pivot-cell.clickable:hover { background: var(--c-accent-bg); }
    .pivot-cell.clickable .pivot-num { text-decoration: underline dotted; text-decoration-color: var(--c-accent); }
    .pivot-cell.clickable:hover .pivot-num { color: var(--c-accent); }
    .pivot-bar-wrap { display: flex; align-items: center; justify-content: center; flex-direction: column; gap: 5px; }
    .pivot-num { font-size: 14px; font-weight: 700; color: var(--c-text); }
    .pivot-bar { height: 4px; border-radius: 99px; background: var(--c-border); width: 56px; overflow: hidden; }
    .pivot-bar-fill { height: 100%; border-radius: 99px; background: var(--c-accent); transition: width .5s ease; }
    .pivot-zero { color: var(--c-faint); font-size: 14px; }
    .pivot-total-col { font-weight: 700; color: var(--c-accent); font-size: 14px; text-align: center; }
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

    .wo-table-wrap {
      width: 100%;
      overflow-x: auto;
      overflow-y: auto;
      max-height: 620px;
      position: relative;
    }
    table.wo-tbl {
      border-collapse: separate;
      border-spacing: 0;
      font-size: 12px;
      /* auto layout + nowrap cells = each column sizes itself to its longest
         single-line value (header or data), instead of a fixed px width. */
      table-layout: auto;
      width: auto; min-width: 100%;
    }

    /* ── Column minimum widths (columns still grow past these to fit content) ── */
    table.wo-tbl col.col-no          { min-width: 54px; }
    table.wo-tbl col.col-woid        { min-width: 130px; }
    table.wo-tbl col.col-project     { min-width: 200px; }
    table.wo-tbl col.col-flagging    { min-width: 110px; }
    table.wo-tbl col.col-general     { min-width: 140px; }
    table.wo-tbl col.col-node        { min-width: 110px; }
    table.wo-tbl col.col-city        { min-width: 90px; }
    table.wo-tbl col.col-region      { min-width: 90px; }
    table.wo-tbl col.col-vendortype  { min-width: 100px; }
    table.wo-tbl col.col-vendor      { min-width: 140px; }
    table.wo-tbl col.col-category    { min-width: 150px; }
    table.wo-tbl col.col-timeline    { min-width: 105px; }
    table.wo-tbl col.col-createdby   { min-width: 110px; }
    table.wo-tbl col.col-createdon   { min-width: 100px; }
    table.wo-tbl col.col-remarks     { min-width: 160px; }
    table.wo-tbl col.col-attachment  { min-width: 140px; }
    table.wo-tbl col.col-status      { min-width: 145px; }
    table.wo-tbl col.col-decisionby  { min-width: 110px; }
    table.wo-tbl col.col-action      { min-width: 170px; }

    table.wo-tbl thead { background: #F8FAFB; }
    table.wo-tbl th {
      padding: 10px 12px; text-align: left;
      font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
      color: var(--c-muted);
      border-bottom: 2px solid var(--c-border);
      border-top: 1px solid var(--c-border);
      background: #F8FAFB;
      white-space: nowrap;
      position: sticky; top: 0; z-index: 2;
      /* box-shadow keeps the visual border visible during scroll */
      box-shadow: 0 2px 0 var(--c-border);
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
      padding: 9px 12px;
      border-bottom: 1px solid var(--c-border);
      vertical-align: middle;
      color: var(--c-text);
      /* Single line by default so every row keeps the same height and the
         bottom border lines stay perfectly level. Only columns that opt in
         via .td-wrap / .td-remarks / .td-attachment are allowed to wrap. */
      white-space: nowrap;
      line-height: 1.4;
    }
    /* restore right-border on last td of each row for clean look */
    table.wo-tbl tbody tr:nth-child(even) td { background: #FAFBFC; }
    table.wo-tbl tbody tr:last-child td { border-bottom: none; }
    table.wo-tbl tbody tr:hover td { background: var(--c-accent-bg) !important; }

    /* Allow wrap on Project & Vendor to show full name */
    table.wo-tbl td.td-wrap {
      white-space: normal; word-break: break-word; overflow: visible; line-height: 1.4;
    }

    table.wo-tbl td.td-no {
      color: var(--c-faint); font-size: 11px; font-weight: 500;
      text-align: center; white-space: nowrap;
    }
    /* Icon + number sit inside this inline flex span so alignment is
       guaranteed WITHOUT changing the <td> itself away from display:table-cell
       (which would break its height/border alignment with sibling cells). */
    .td-no-inner {
      display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    }
    /* Status column holds an absolutely-positioned tooltip (reject reason) that
       must be able to escape the cell, so it stays exempt from the ellipsis clip. */
    table.wo-tbl td.td-status, table.wo-tbl td.td-general { overflow: visible; }
    .td-woid { font-weight: 700; color: var(--c-accent); font-size: 11.5px; letter-spacing: -.2px; }
    .td-date { color: var(--c-muted); font-size: 11px; }
    .td-muted { color: var(--c-muted); }
    .td-attachment { white-space: normal; word-break: break-word; line-height: 1.6; }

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

    .btn-approve, .btn-reject {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 5px 10px; border-radius: 6px;
      font-family: inherit; font-size: 10.5px; font-weight: 600;
      cursor: pointer; border: 1px solid transparent;
      transition: all .12s; white-space: nowrap; flex-shrink: 0;
    }
    .btn-approve {
      background: var(--c-approved-bg); color: var(--c-approved-tx);
      border-color: #A7E3B7;
    }
    .btn-approve:hover { background: var(--c-approved-tx); color: #fff; border-color: var(--c-approved-tx); }
    .btn-reject {
      background: var(--c-rejected-bg); color: var(--c-rejected-tx);
      border-color: #F3C6C2;
    }
    .btn-reject:hover { background: var(--c-rejected-tx); color: #fff; border-color: var(--c-rejected-tx); }
    .btn-approve:disabled, .btn-reject:disabled { opacity: .5; cursor: not-allowed; }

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

    .action-cell { display: flex; gap: 5px; align-items: center; flex-wrap: nowrap; }
    .action-done { font-size: 11px; color: var(--c-faint); font-weight: 500; white-space: nowrap; }

    .overlay {
      display: none; position: fixed; inset: 0; z-index: 500;
      background: rgba(12,24,42,.55); backdrop-filter: blur(5px);
      align-items: center; justify-content: center;
    }
    .overlay.open { display: flex; }
    .overlay-card {
      background: var(--c-surface); border-radius: 14px;
      padding: 28px 24px; max-width: 400px; width: 90%;
      box-shadow: 0 24px 64px rgba(0,0,0,.22);
      border: 1px solid var(--c-border);
    }
    .overlay-icon { font-size: 26px; color: #B42318; margin-bottom: 10px; text-align: center; }
    .overlay-title { font-size: 15.5px; font-weight: 800; color: var(--c-text); margin-bottom: 6px; text-align: center; }
    .overlay-sub { font-size: 12px; color: var(--c-muted); margin-bottom: 16px; line-height: 1.6; text-align: center; }

    .overlay-textarea {
      width: 100%; min-height: 90px; padding: 10px 12px;
      border: 1px solid var(--c-border); border-radius: 8px;
      font-family: inherit; font-size: 12.5px; color: var(--c-text);
      resize: vertical; outline: none;
      transition: border-color .12s;
    }
    .overlay-textarea:focus { border-color: var(--c-accent); box-shadow: 0 0 0 3px rgba(11,94,88,.08); }

    .overlay-woid {
      font-weight: 700; color: var(--c-accent);
    }

    .overlay-btns { display: flex; gap: 10px; margin-top: 16px; }
    .btn-cancel, .btn-confirm {
      flex: 1; padding: 10px 14px; border-radius: 8px;
      font-family: inherit; font-size: 12.5px; font-weight: 600; cursor: pointer; border: none;
    }
    .btn-cancel { background: var(--c-bg); color: var(--c-text); border: 1px solid var(--c-border); }
    .btn-cancel:hover { background: #E4E8EE; }
    .btn-confirm { background: #B42318; color: #fff; }
    .btn-confirm:hover { background: #8f1b13; }

    .toast {
      visibility: hidden; min-width: 280px;
      position: fixed; top: 20px; right: 20px; z-index: 999;
      background: #fff; border-radius: 10px;
      padding: 14px 18px; box-shadow: 0 8px 32px rgba(0,0,0,.15);
      border: 1px solid var(--c-border);
      display: flex; align-items: center; gap: 10px;
      font-size: 12.5px; font-weight: 500;
      transform: translateX(calc(100% + 40px));
      transition: transform .3s ease, visibility .3s;
    }
    .toast.show { visibility: visible; transform: translateX(0); }
    .toast-success { border-left: 4px solid var(--c-approved-tx); }
    .toast-error { border-left: 4px solid var(--c-rejected-tx); }
    .toast-icon { font-size: 18px; }
    .toast-success .toast-icon { color: var(--c-approved-tx); }
    .toast-error .toast-icon { color: var(--c-rejected-tx); }

    .btn-costing-pid {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 5px 10px; border-radius: 6px;
      font-family: inherit; font-size: 10.5px; font-weight: 600;
      cursor: pointer; border: 1px solid transparent;
      transition: all .12s; white-space: nowrap; flex-shrink: 0;
      background: #FEF6E9; color: #B45309;
      border-color: #E8C978;
    }
    .btn-costing-pid:hover { background: #B45309; color: #fff; border-color: #B45309; }
    .btn-costing-pid:disabled { opacity: .5; cursor: not-allowed; }

    .pid-modal { max-width: 420px; }
    .pid-modal-body { padding: 18px 20px; }
    .pid-form-group { margin-bottom: 14px; }
    .pid-form-group label {
      display: block; font-size: 11px; font-weight: 700;
      text-transform: uppercase; letter-spacing: .5px;
      color: var(--c-muted); margin-bottom: 5px;
    }
    .pid-form-group input {
      width: 100%; padding: 8px 12px;
      border: 1px solid var(--c-border); border-radius: 8px;
      font-family: inherit; font-size: 12.5px; color: var(--c-text);
      background: var(--c-bg); outline: none;
      transition: border-color .12s, box-shadow .12s;
    }
    .pid-form-group input:focus {
      border-color: var(--c-accent);
      box-shadow: 0 0 0 3px rgba(11,94,88,.08);
    }
    .pid-modal-footer { display: flex; gap: 10px; padding: 0 20px 18px; }
    .pid-modal-footer .btn-cancel { flex: 1; }
    .pid-modal-footer .btn-submit-pid {
      flex: 1; padding: 10px 14px; border-radius: 8px;
      font-family: inherit; font-size: 12.5px; font-weight: 600;
      cursor: pointer; border: none;
      background: #B45309; color: #fff;
    }
    .pid-modal-footer .btn-submit-pid:hover { background: #92400E; }
    .pid-modal-footer .btn-submit-pid:disabled { opacity: .5; cursor: not-allowed; }

    .gs-badge {
      display: inline-block; padding: 2px 9px; border-radius: 999px;
      font-size: 11px; font-weight: 600; white-space: nowrap;
    }
    .gs-badge.gs-hld   { background: var(--c-pending-bg);  color: var(--c-pending-tx); }
    .gs-badge.gs-lld   { background: var(--c-waiting-bg);  color: var(--c-waiting-tx); }
    .gs-badge.gs-other { background: var(--c-accent-bg);   color: var(--c-accent); }

    .btn-hld-upload {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 5px 10px; border-radius: 6px;
      font-family: inherit; font-size: 10.5px; font-weight: 600;
      cursor: pointer; border: 1px solid #0B5E58;
      transition: all .12s; white-space: nowrap; flex-shrink: 0;
      background: var(--c-accent-bg); color: var(--c-accent);
    }
    .btn-hld-upload:hover { background: var(--c-accent); color: #fff; }
    .btn-hld-upload:disabled { opacity: .5; cursor: not-allowed; }
    .btn-lld-upload {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 5px 10px; border-radius: 6px;
      font-family: inherit; font-size: 10.5px; font-weight: 600;
      cursor: pointer; border: 1px solid #0B5E58;
      transition: all .12s; white-space: nowrap; flex-shrink: 0;
      background: var(--c-accent-bg); color: var(--c-accent);
    }
    .btn-lld-upload:hover { background: var(--c-accent); color: #fff; }
    .btn-lld-upload:disabled { opacity: .5; cursor: not-allowed; }

    .btn-assign-vendor {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 5px 10px; border-radius: 6px;
      font-family: inherit; font-size: 10.5px; font-weight: 600;
      cursor: pointer; border: 1px solid #0B5E58;
      transition: all .12s; white-space: nowrap; flex-shrink: 0;
      background: var(--c-accent-bg); color: var(--c-accent);
    }
    .btn-assign-vendor:hover { background: var(--c-accent); color: #fff; }
    .asg-input {
      width: 100%; padding: 9px 10px; box-sizing: border-box;
      border: 1px solid var(--c-border); border-radius: 8px;
      font-family: inherit; font-size: 12.5px; color: var(--c-text);
      background: var(--c-bg);
    }
    .asg-add-link {
      background: none; border: none; padding: 0; cursor: pointer;
      font-family: inherit; font-size: 12px; font-weight: 600; color: var(--c-accent);
    }
    .asg-add-link:hover { text-decoration: underline; }
    .asg-add-box {
      display: none; margin-bottom: 14px; padding: 12px;
      border: 1px dashed var(--c-border); border-radius: 8px; background: var(--c-bg);
    }
    .asg-add-box.show { display: block; }
    .asg-add-actions { display: flex; gap: 8px; margin-top: 4px; }
    .asg-add-actions button {
      padding: 7px 12px; border-radius: 6px; font-family: inherit;
      font-size: 11.5px; font-weight: 600; cursor: pointer;
      border: 1px solid var(--c-border); background: transparent; color: var(--c-text);
    }
    .asg-add-actions .asg-save { background: var(--c-accent); border-color: var(--c-accent); color: #fff; }
    .asg-add-actions button:disabled { opacity: .5; cursor: not-allowed; }
    .hld-modal { max-width: 460px; }
    .hld-modal-body { padding: 18px 20px; }
    .hld-form-group { margin-bottom: 14px; }
    .hld-form-group label {
      display: block; font-size: 11px; font-weight: 700;
      text-transform: uppercase; letter-spacing: .5px;
      color: var(--c-muted); margin-bottom: 5px;
    }
    .hld-form-group input[type="file"] {
      width: 100%; padding: 8px 10px;
      border: 1px dashed var(--c-border); border-radius: 8px;
      font-family: inherit; font-size: 12px; color: var(--c-text);
      background: var(--c-bg);
    }
    .hld-form-hint { font-size: 11px; color: var(--c-muted); margin-top: 4px; }
    .hld-modal-footer { display: flex; gap: 10px; padding: 0 20px 18px; }
    .hld-modal-footer .btn-cancel { flex: 1; }
    .hld-modal-footer .btn-submit-hld {
      flex: 1; padding: 10px 14px; border-radius: 8px;
      font-family: inherit; font-size: 12.5px; font-weight: 600;
      cursor: pointer; border: none;
      background: var(--c-accent); color: #fff;
    }
    .hld-modal-footer .btn-submit-hld:hover { background: #094A45; }
    .hld-modal-footer .btn-submit-hld:disabled { opacity: .5; cursor: not-allowed; }
    .hld-modal-footer .btn-submit-lld {
      flex: 1; padding: 10px 14px; border-radius: 8px;
      font-family: inherit; font-size: 12.5px; font-weight: 600;
      cursor: pointer; border: none;
      background: var(--c-accent); color: #fff;
    }
    .hld-modal-footer .btn-submit-lld:hover { background: #094A45; }
    .hld-modal-footer .btn-submit-lld:disabled { opacity: .5; cursor: not-allowed; }

    @media (max-width: 760px) {
      .page-heading h1 { font-size: 15px; }
    }
    @media (max-width: 480px) {
      .page-wrap { padding: 14px 12px 50px; }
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

  <div class="page-wrap">

    <div class="page-heading">
      <div class="page-heading-left">
        <div class="page-heading-icon"><i class="bi bi-check2-square"></i></div>
        <div>
          <h1><?= $is_wo_view ? 'Work Order List' : ($is_admin_costing ? 'Work Order Costing' : 'Work Order Approval') ?></h1>
          <p><?= $is_wo_view ? 'View all Work Order requests' : ($is_admin_costing ? 'Costing overview' : 'Review &amp; approve or reject Work Order requests') ?></p>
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
            <span class="filter-label">Project Category</span>
            <div class="multi-select" id="ms-f-category">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="project_category"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-category" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">Criteria</span>
            <div class="multi-select" id="ms-f-criteria">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="criteria"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-criteria" value="">
            </div>
          </div>
          <div class="filter-group">
            <span class="filter-label">From CONTRA</span>
            <div class="multi-select" id="ms-f-from-contra">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="from_submit_wo"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-from-contra" value="">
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
            <div class="multi-select" id="ms-f-general-status">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="general_status"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-general-status" value="">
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
          <div class="filter-group">
            <span class="filter-label">Month WO Created</span>
            <div class="multi-select" id="ms-f-month-created">
              <button type="button" class="ms-trigger" onclick="toggleMsDrop(this)"><span class="ms-text ms-placeholder">Select Option</span><span class="ms-badge"></span><i class="bi bi-chevron-down ms-arrow"></i></button>
              <div class="ms-drop"><div class="ms-search"><input type="text" class="ms-search-input" placeholder="Search…" oninput="filterMsOptions(this)"></div><div class="ms-options" data-key="month_created"></div><div class="ms-actions"><button type="button" onclick="msSelectAll(this)">Select All</button><button type="button" onclick="msClearAll(this)">Clear</button></div></div>
              <input type="hidden" id="f-month-created" value="">
            </div>
          </div>
        </div>
      </div>

      <!-- Pivot Summary -->
      <div class="section-card">
        <div class="section-card-header">
          <div class="section-card-title">
            <i class="bi bi-grid-3x3-gap"></i>
            <?= $is_admin_costing ? 'Summary by Flagging Area &amp; PID Submission' : 'Summary by Flagging Area &amp; Status' ?>
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <span class="section-card-meta"><?= $is_admin_costing ? 'PID submission overview for approved Work Orders' : 'Auto-generated pivot based on active filters' ?></span>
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
            <?= $is_admin_costing ? 'Summary by Region &amp; PID Submission' : 'Summary by Region &amp; Status' ?>
          </div>
          <div style="display:flex;align-items:center;gap:10px;">
            <span class="section-card-meta"><?= $is_admin_costing ? 'PID submission overview per region' : 'Auto-generated pivot based on active filters' ?></span>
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
              <colgroup>
                <col class="col-no">
                <col class="col-woid">
                <col class="col-project">
                <col class="col-flagging">
                <col class="col-general">
                <col class="col-status">
                <col class="col-city">
                <col class="col-region">
                <col class="col-vendortype">
                <col class="col-vendor">
                <col class="col-createdby">
                <col class="col-createdon">
                <col class="col-timeline">
                <col class="col-remarks">
                <col class="col-attachment">
                <col class="col-decisionby">
                <?php if ($has_action_access): ?><col class="col-action"><?php endif; ?>
              </colgroup>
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
                  <?php if ($has_action_access): ?><th>Action</th><?php endif; ?>
                </tr>
              </thead>
              <tbody id="wo-tbody">
                <tr class="state-row"><td colspan="<?= $has_action_access ? 17 : 16 ?>"><span class="spinner"></span>Loading…</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div><!-- /content -->
  </div><!-- /page-wrap -->

  <!-- ── REJECT MODAL ── -->
  <div class="overlay" id="modal-reject">
    <div class="overlay-card">
      <div class="overlay-icon"><i class="bi bi-x-circle"></i></div>
      <div class="overlay-title">Rejection Reason</div>
      <div class="overlay-sub">
        Work Order: <span class="overlay-woid" id="reject-woid">—</span>
      </div>
      <textarea class="overlay-textarea" id="reject-reason" placeholder="Enter the reason for rejection…"></textarea>
      <div class="overlay-btns">
        <button class="btn-cancel" onclick="closeRejectModal()">Cancel</button>
        <button class="btn-confirm" id="btn-confirm-reject" onclick="confirmReject()">Reject</button>
      </div>
    </div>
  </div>

  <!-- ── ATTACHMENT MODAL ── -->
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

  <!-- ── PID MODAL (Costing) ── -->
  <div class="att-modal-overlay" id="pid-modal-overlay">
    <div class="att-modal pid-modal">
      <div class="att-modal-header">
        <div>
          <div class="att-modal-title">Input PID</div>
          <div class="att-modal-woid" id="pid-modal-woid"></div>
        </div>
        <button type="button" class="att-modal-close" onclick="closePidModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="pid-modal-body">
        <div class="pid-form-group">
          <label>PID</label>
          <input type="text" id="pid-input" placeholder="Enter PID…">
        </div>
      </div>
      <div class="pid-modal-footer">
        <button class="btn-cancel" onclick="closePidModal()">Cancel</button>
        <button class="btn-submit-pid" id="btn-submit-pid" onclick="submitPid()">Submit</button>
      </div>
    </div>
  </div>

  <!-- ── UPLOAD HLD MODAL (admin(HLD)) ── -->
  <div class="att-modal-overlay" id="hld-modal-overlay">
    <div class="att-modal hld-modal">
      <div class="att-modal-header">
        <div>
          <div class="att-modal-title">Upload HLD Files</div>
          <div class="att-modal-woid" id="hld-modal-woid"></div>
        </div>
        <button type="button" class="att-modal-close" onclick="closeHldModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="hld-modal-body">
        <div class="hld-form-group">
          <label for="hld-file-kmz">KMZ File</label>
          <input type="file" id="hld-file-kmz" accept=".kmz,.kml">
          <div class="hld-form-hint">Format: .kmz / .kml (max 20 MB)</div>
        </div>
        <div class="hld-form-group">
          <label for="hld-file-trf">TRF File</label>
          <input type="file" id="hld-file-trf" accept=".trf,.pdf,.xls,.xlsx,.doc,.docx,.jpg,.jpeg,.png">
          <div class="hld-form-hint">Format: .trf, .pdf, .xls/.xlsx, .doc/.docx, .jpg/.png (max 20 MB)</div>
        </div>
        <div class="hld-form-hint">Both files are required. After upload, General Status changes to <strong>On Process LLD</strong>.</div>
      </div>
      <div class="hld-modal-footer">
        <button class="btn-cancel" onclick="closeHldModal()">Cancel</button>
        <button class="btn-submit-hld" id="btn-submit-hld" onclick="submitHld()">Upload</button>
      </div>
    </div>
  </div>

  <!-- ── UPLOAD LLD MODAL (admin(LLD)) ── -->
  <div class="att-modal-overlay" id="lld-modal-overlay">
    <div class="att-modal hld-modal">
      <div class="att-modal-header">
        <div>
          <div class="att-modal-title">Upload LLD Files</div>
          <div class="att-modal-woid" id="lld-modal-woid"></div>
        </div>
        <button type="button" class="att-modal-close" onclick="closeLldModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="hld-modal-body">
        <div class="hld-form-group">
          <label for="lld-file-kmz">KMZ (APD) File</label>
          <input type="file" id="lld-file-kmz" accept=".kmz,.kml">
          <div class="hld-form-hint">Format: .kmz / .kml (max 20 MB)</div>
        </div>
        <div class="hld-form-group">
          <label for="lld-file-apd">APD (PDF) File</label>
          <input type="file" id="lld-file-apd" accept=".pdf">
          <div class="hld-form-hint">Format: .pdf (max 20 MB)</div>
        </div>
        <div class="hld-form-hint">Both files are required. After upload, General Status changes to <strong>Waiting Vendor Assign</strong>.</div>
      </div>
      <div class="hld-modal-footer">
        <button class="btn-cancel" onclick="closeLldModal()">Cancel</button>
        <button class="btn-submit-lld" id="btn-submit-lld" onclick="submitLld()">Upload</button>
      </div>
    </div>
  </div>

  <!-- ── ASSIGN VENDOR MODAL (admin(PMO) / Super Admin) ── -->
  <div class="att-modal-overlay" id="asg-modal-overlay">
    <div class="att-modal hld-modal">
      <div class="att-modal-header">
        <div>
          <div class="att-modal-title">Assign Vendor</div>
          <div class="att-modal-woid" id="asg-modal-woid"></div>
        </div>
        <button type="button" class="att-modal-close" onclick="closeAssignModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="hld-modal-body">
        <div class="hld-form-group">
          <label for="asg-alias">Alias</label>
          <select id="asg-alias" class="asg-input" onchange="syncVendorSelect('asg-alias')"></select>
        </div>
        <div class="hld-form-group">
          <label for="asg-name">Vendor Name</label>
          <select id="asg-name" class="asg-input" onchange="syncVendorSelect('asg-name')"></select>
          <div class="hld-form-hint">Alias and Vendor Name stay in sync. The <strong>alias</strong> is saved to the Vendor column.</div>
        </div>
        <div class="hld-form-group" style="margin-bottom:8px;">
          <button type="button" class="asg-add-link" onclick="toggleAddVendorBox()"><i class="bi bi-plus-circle"></i> Add New Vendor</button>
        </div>
        <div class="asg-add-box" id="asg-add-box">
          <div class="hld-form-group">
            <label for="asg-new-alias">New Alias</label>
            <input type="text" id="asg-new-alias" class="asg-input" maxlength="30" placeholder="e.g. ABC" autocomplete="off">
          </div>
          <div class="hld-form-group">
            <label for="asg-new-name">New Vendor Name</label>
            <input type="text" id="asg-new-name" class="asg-input" maxlength="100" placeholder="e.g. PT ABC TEKNOLOGI" autocomplete="off">
          </div>
          <div class="asg-add-actions">
            <button type="button" class="asg-save" id="btn-save-vendor" onclick="saveNewVendor()">Save Vendor</button>
            <button type="button" onclick="toggleAddVendorBox(false)">Cancel</button>
          </div>
        </div>
      </div>
      <div class="hld-modal-footer">
        <button class="btn-cancel" onclick="closeAssignModal()">Cancel</button>
        <button class="btn-submit-lld" id="btn-submit-assign" onclick="submitAssignVendor()">Assign</button>
      </div>
    </div>
  </div>

  <!-- ── TOAST ── -->
  <!-- UPLOAD COMPLETION (ABD / ATP / Permit Letter) MODAL -->
  <div class="hld-modal-overlay" id="modal-completion-overlay">
    <div class="hld-modal">
      <div class="hld-modal-header">
        <div class="hld-modal-icon"><i class="bi bi-file-earmark-check"></i></div>
        <div>
          <div class="hld-modal-title">Upload Completion Documents</div>
          <div class="hld-modal-wo" id="comp-wo-id">-</div>
        </div>
      </div>
      <div class="hld-modal-body">
        <div class="hld-form-group">
          <label for="comp-abd">ABD <span style="color:#DC2626">*</span></label>
          <input type="file" id="comp-abd" class="hld-file-input" accept=".pdf,.jpg,.jpeg,.png,.kmz,.kml,.zip,.xlsx,.xls,.doc,.docx">
          <div class="hld-file-name" id="comp-abd-name"></div>
        </div>
        <div class="hld-form-group">
          <label for="comp-atp">ATP <span style="color:#DC2626">*</span></label>
          <input type="file" id="comp-atp" class="hld-file-input" accept=".pdf,.jpg,.jpeg,.png,.kmz,.kml,.zip,.xlsx,.xls,.doc,.docx">
          <div class="hld-file-name" id="comp-atp-name"></div>
        </div>
        <div class="hld-form-group">
          <label for="comp-permit">Permit Letter <span style="color:var(--c-muted); font-weight:500;">(Optional)</span></label>
          <input type="file" id="comp-permit" class="hld-file-input" accept=".pdf,.jpg,.jpeg,.png,.kmz,.kml,.zip,.xlsx,.xls,.doc,.docx">
          <div class="hld-file-name" id="comp-permit-name"></div>
        </div>
        <div class="hld-form-hint">ABD and ATP are required. On submit, status becomes <strong>WO Completed</strong>.</div>
      </div>
      <div class="hld-modal-footer">
        <button class="btn-cancel" onclick="closeCompletionModal()">Cancel</button>
        <button class="btn-submit-lld" id="btn-submit-completion" onclick="submitCompletionUpload()">Submit</button>
      </div>
    </div>
  </div>

  <div class="toast" id="toast">
    <span class="toast-icon"><i class="bi bi-check-circle-fill"></i></span>
    <span id="toast-msg">Success</span>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
  <script>
    const API_URL = '../../API/wo/wo_api.php';
    const IS_ADMIN = <?= json_encode($has_action_access) ?>;
    const IS_ADMIN_WO = <?= json_encode($is_admin_wo) ?>;
    const IS_ADMIN_OLT = <?= json_encode($is_admin_olt) ?>;
    const IS_ADMIN_NR = <?= json_encode($is_admin_nr) ?>;
    const IS_ADMIN_COSTING = <?= json_encode($is_admin_costing) ?>;
    const IS_ADMIN_HLD = <?= json_encode($is_admin_hld) ?>;
    const IS_ADMIN_LLD = <?= json_encode($is_admin_lld) ?>;
    const CAN_ASSIGN_VENDOR = <?= json_encode($can_assign_vendor) ?>;
    const CAN_UPLOAD_COMPLETION = <?= json_encode($can_upload_completion) ?>;

    // Project_type yang boleh di-approve sesuai role (sumber: backend/approval_access.php).
    // Label harus sama persis dengan nilai di contra_create_wo.project_type.
    const CAN_APPROVE_TYPES = <?= json_encode($can_approve_types) ?>;
    const LEGACY_PROJECT_TYPE = 'Relocation & Dismantle';

    function rowProjectType(row) {
      return String(row.project_type || '').trim() || LEGACY_PROJECT_TYPE;
    }
    function canApproveRow(row) {
      return CAN_APPROVE_TYPES.includes(rowProjectType(row));
    }
    let pendingWoId = null;

    function esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    // Kolom "Project Category": pakai row.project_category; kalau kosong /
    // tidak ditemukan, fallback ke kolom decarbonization (contra_create_wo):
    // 'Yes' → 'Decarbonization', 'No' → 'Not Decarbonization'.
    function resolveProjectCategory(row) {
      const cat = (row.project_category || '').trim();
      if (cat) return cat;
      const dec = (row.decarbonization || '').trim();
      if (dec === 'Yes') return 'Decarbonization';
      if (dec === 'No')  return 'Not Decarbonization';
      return '';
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
      msAddValue('f-flagging', d.flagging || '');
      msAddValue('f-region', d.region || '');
      if (d.approval !== undefined) msAddValue('f-status', d.approval || '');
      if (d.custom !== undefined) msAddValue('f-status', d.custom || '');
      if (d.general !== undefined) msAddValue('f-general-status', d.general || '');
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

      // Urutan baris status pivot yang tetap (bukan urutan kemunculan data).
      // Status di luar daftar ini ditaruh paling bawah.
      const STATUS_ORDER = ['Approved', 'Waiting for Approval', 'NY Create WO', 'Rejected'];
      const statusRank = st => { const i = STATUS_ORDER.indexOf(st); return i === -1 ? STATUS_ORDER.length : i; };
      const statuses = [...new Set(rows.map(r => r.status_approval))]
        .sort((a, b) => statusRank(a) - statusRank(b));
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

        // General Status — breakdown baris "Approved" per nilai asli kolom
        // contra_create_wo.general_status (urutan mengikuti dropdown filter).
        if (st === 'Approved') {
          const gsOptVals = msOptionOrder('f-general-status').filter(v => v);
          const approvedRows = rows.filter(r => r.status_approval === 'Approved');
          const extraVals = [...new Set(approvedRows.map(generalStatusOf).filter(v => v && !gsOptVals.includes(v)))];
          [...gsOptVals, ...extraVals].forEach(gs => {
            const group = approvedRows.filter(r => generalStatusOf(r) === gs);
            if (group.length === 0) return;
            const g = {};
            cols.forEach(cv => { g[cv] = group.filter(r => pivotColOf(r, cfg) === cv).length; });
            html += `<tr class="pivot-sub-row"><td class="pivot-row-label pivot-sub-label"><span class="pivot-sub-pill">${esc(gs)}</span></td>`;
            cols.forEach(cv => {
              html += pivotCellHtml(g[cv], cv, { general: gs }, 'pivot-sub-num', cfg.key);
            });
            html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ general: gs }))}" onclick="drillPivot(this)" title="Filter by ${esc(gs)}"><span class="pivot-sub-total">${group.length}</span></td></tr>`;
          });
        }
      });

      html += `<tr class="pivot-total-row"><td class="pivot-row-label pivot-total-label">Total</td>`;
      cols.forEach(cv => {
        const d = cv === PIVOT_NO_VALUE ? {} : { [cfg.drillKey]: cv };
        html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify(d))}" onclick="drillPivot(this)" title="Filter by ${esc(cv)}">${colTotals[cv]}</td>`;
      });
      html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ approval: '', general: '' }))}" onclick="drillPivot(this)" title="Reset status & dimension filters">${grandTotal}</td></tr>`;
      html += '</tbody>';
      tbl.innerHTML = html;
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

    function attachmentCell(row, idx) {
      const count = getAttachmentList(row).length;
      return count > 0
        ? `<button type="button" class="att-btn" onclick="openAttachmentModal(${idx})"><i class="bi bi-paperclip"></i> ${count}</button>`
        : '<span class="td-muted" style="font-size:11px;">—</span>';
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
          const href = '../../download_attachment.php?path=' + encodeURIComponent(f.path);
          const ext = (fileName.split('.').pop() || '').toLowerCase();
          const iconCls = {
            pdf: 'bi-file-earmark-pdf', doc: 'bi-file-earmark-word', docx: 'bi-file-earmark-word',
            xls: 'bi-file-earmark-excel', xlsx: 'bi-file-earmark-excel',
            jpg: 'bi-file-earmark-image', jpeg: 'bi-file-earmark-image', png: 'bi-file-earmark-image',
            rar: 'bi-file-earmark-zip', zip: 'bi-file-earmark-zip',
            kmz: 'bi-file-earmark-zip', kml: 'bi-geo-alt',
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

    // ── INPUT PID (Costing) ──────────────────────────
    let pendingPidIdx = null;

    function openPidModal(idx) {
      const row = currentRowsData[idx];
      if (!row) return;
      pendingPidIdx = idx;
      document.getElementById('pid-modal-woid').textContent = row.wo_id || '';
      document.getElementById('pid-input').value = row.pid || '';
      document.getElementById('pid-modal-overlay').classList.add('show');
    }

    function closePidModal() {
      document.getElementById('pid-modal-overlay').classList.remove('show');
      pendingPidIdx = null;
    }

    document.getElementById('pid-modal-overlay').addEventListener('click', function(e) {
      if (e.target === this) closePidModal();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closePidModal();
    });

    async function submitPid() {
      const row = currentRowsData[pendingPidIdx];
      if (!row) return;
      const btn = document.getElementById('btn-submit-pid');
      btn.disabled = true;
      btn.textContent = 'Submitting…';

      const payload = {
        wo_id: row.wo_id,
        pid: document.getElementById('pid-input').value.trim(),
      };

      try {
        const res = await fetch(`${API_URL}?action=assign_costing`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (data.success) {
          showToast('PID for ' + row.wo_id + ' submitted successfully.', 'success');
          closePidModal();
          loadAll();
        } else {
          showToast(data.message || 'Failed to submit PID.', 'error');
          btn.disabled = false;
          btn.textContent = 'Submit';
        }
      } catch (e) {
        showToast('Network error: ' + e.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Submit';
      }
    }

    // ── UPLOAD HLD (admin(HLD)) ──────────────────────────────
    // Upload KMZ + TRF → file_kmz_hld, file_trf, hld_completed_date = NOW(),
    // General Status berubah On Process HLD → On Process LLD (di server).
    let pendingHldIdx = null;

    function openHldModal(idx) {
      const row = currentRowsData[idx];
      if (!row) return;
      pendingHldIdx = idx;
      document.getElementById('hld-modal-woid').textContent = row.wo_id || '';
      document.getElementById('hld-file-kmz').value = '';
      document.getElementById('hld-file-trf').value = '';
      const btn = document.getElementById('btn-submit-hld');
      btn.disabled = false;
      btn.textContent = 'Upload';
      document.getElementById('hld-modal-overlay').classList.add('show');
    }

    function closeHldModal() {
      document.getElementById('hld-modal-overlay').classList.remove('show');
      pendingHldIdx = null;
    }

    document.getElementById('hld-modal-overlay').addEventListener('click', function(e) {
      if (e.target === this) closeHldModal();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeHldModal();
    });

    async function submitHld() {
      const row = currentRowsData[pendingHldIdx];
      if (!row) return;
      const kmz = document.getElementById('hld-file-kmz').files[0];
      const trf = document.getElementById('hld-file-trf').files[0];
      if (!kmz || !trf) {
        showToast('KMZ and TRF files are both required.', 'error');
        return;
      }
      const btn = document.getElementById('btn-submit-hld');
      btn.disabled = true;
      btn.textContent = 'Uploading…';

      const fd = new FormData();
      fd.append('wo_id', row.wo_id);
      fd.append('file_kmz_hld', kmz);
      fd.append('file_trf', trf);

      try {
        const res = await fetch(`${API_URL}?action=upload_hld`, { method: 'POST', body: fd });
        const raw = await res.text();
        let data;
        try { data = JSON.parse(raw); } catch (e) { throw new Error(raw.slice(0, 200) || 'Invalid server response'); }
        if (data.success) {
          showToast('HLD files for ' + row.wo_id + ' uploaded. Status: ' + (data.general_status || 'On Process LLD') + '.', 'success');
          closeHldModal();
          loadAll();
        } else {
          showToast(data.message || 'Failed to upload HLD files.', 'error');
          btn.disabled = false;
          btn.textContent = 'Upload';
        }
      } catch (e) {
        showToast('Upload error: ' + e.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Upload';
      }
    }

    // ── UPLOAD LLD (admin(LLD)) ──────────────────────────────
    // Upload KMZ (APD) + APD (PDF) → file_kmz_lld, file_apd, lld_completed_date = NOW(),
    // General Status berubah On Process LLD → Waiting Vendor Assign (di server).
    let pendingLldIdx = null;

    function openLldModal(idx) {
      const row = currentRowsData[idx];
      if (!row) return;
      pendingLldIdx = idx;
      document.getElementById('lld-modal-woid').textContent = row.wo_id || '';
      document.getElementById('lld-file-kmz').value = '';
      document.getElementById('lld-file-apd').value = '';
      const btn = document.getElementById('btn-submit-lld');
      btn.disabled = false;
      btn.textContent = 'Upload';
      document.getElementById('lld-modal-overlay').classList.add('show');
    }

    function closeLldModal() {
      document.getElementById('lld-modal-overlay').classList.remove('show');
      pendingLldIdx = null;
    }

    document.getElementById('lld-modal-overlay').addEventListener('click', function(e) {
      if (e.target === this) closeLldModal();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeLldModal();
    });

    async function submitLld() {
      const row = currentRowsData[pendingLldIdx];
      if (!row) return;
      const kmz = document.getElementById('lld-file-kmz').files[0];
      const apd = document.getElementById('lld-file-apd').files[0];
      if (!kmz || !apd) {
        showToast('KMZ (APD) and APD (PDF) files are both required.', 'error');
        return;
      }
      const btn = document.getElementById('btn-submit-lld');
      btn.disabled = true;
      btn.textContent = 'Uploading…';

      const fd = new FormData();
      fd.append('wo_id', row.wo_id);
      fd.append('file_kmz_lld', kmz);
      fd.append('file_apd', apd);

      try {
        const res = await fetch(`${API_URL}?action=upload_lld`, { method: 'POST', body: fd });
        const raw = await res.text();
        let data;
        try { data = JSON.parse(raw); } catch (e) { throw new Error(raw.slice(0, 200) || 'Invalid server response'); }
        if (data.success) {
          showToast('LLD files for ' + row.wo_id + ' uploaded. Status: ' + (data.general_status || 'Waiting Vendor Assign') + '.', 'success');
          closeLldModal();
          loadAll();
        } else {
          showToast(data.message || 'Failed to upload LLD files.', 'error');
          btn.disabled = false;
          btn.textContent = 'Upload';
        }
      } catch (e) {
        showToast('Upload error: ' + e.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Upload';
      }
    }

    // ── ASSIGN VENDOR (admin(PMO) / Super Admin) ─────────────
    // Pilih vendor → assign_vendor = alias, assign_vendor_date = NOW(),
    // General Status Waiting Vendor Assign → Assignment Vendor Done (di server).
    let pendingAssignIdx = null;
    let vendorOptions = [];

    async function apiJson(url, opts) {
      const res = await fetch(url, opts);
      const raw = await res.text();
      try { return JSON.parse(raw); }
      catch (e) { throw new Error(raw.slice(0, 200) || 'Invalid server response'); }
    }

    function fillVendorSelects(selectedAlias) {
      const aliasSel = document.getElementById('asg-alias');
      const nameSel  = document.getElementById('asg-name');
      aliasSel.innerHTML = '<option value="">— Select alias —</option>' +
        vendorOptions.map(v => `<option value="${esc(v.alias)}">${esc(v.alias)}</option>`).join('');
      nameSel.innerHTML = '<option value="">— Select vendor name —</option>' +
        vendorOptions.map(v => `<option value="${esc(v.alias)}">${esc(v.name)}</option>`).join('');
      aliasSel.value = selectedAlias || '';
      nameSel.value  = selectedAlias || '';
    }

    // Kedua dropdown memakai alias sebagai value, jadi cukup disamakan.
    function syncVendorSelect(sourceId) {
      const v = document.getElementById(sourceId).value;
      document.getElementById('asg-alias').value = v;
      document.getElementById('asg-name').value  = v;
    }

    async function loadVendorOptions(selectedAlias) {
      const data = await apiJson(`${API_URL}?action=get_vendors`);
      if (!data.success) throw new Error(data.message || 'Failed to load vendor list.');
      vendorOptions = data.data || [];
      fillVendorSelects(selectedAlias);
    }

    function toggleAddVendorBox(force) {
      const box = document.getElementById('asg-add-box');
      const show = (typeof force === 'boolean') ? force : !box.classList.contains('show');
      box.classList.toggle('show', show);
      if (show) {
        document.getElementById('asg-new-alias').value = '';
        document.getElementById('asg-new-name').value = '';
        document.getElementById('asg-new-alias').focus();
      }
    }

    async function openAssignModal(idx) {
      const row = currentRowsData[idx];
      if (!row) return;
      pendingAssignIdx = idx;
      document.getElementById('asg-modal-woid').textContent = row.wo_id || '';
      toggleAddVendorBox(false);
      const btn = document.getElementById('btn-submit-assign');
      btn.disabled = false;
      btn.textContent = 'Assign';
      document.getElementById('asg-modal-overlay').classList.add('show');
      try {
        await loadVendorOptions('');
      } catch (e) {
        showToast('Failed to load vendors: ' + e.message, 'error');
      }
    }

    function closeAssignModal() {
      document.getElementById('asg-modal-overlay').classList.remove('show');
      pendingAssignIdx = null;
    }

    document.getElementById('asg-modal-overlay').addEventListener('click', function(e) {
      if (e.target === this) closeAssignModal();
    });
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeAssignModal();
    });

    async function saveNewVendor() {
      const alias = document.getElementById('asg-new-alias').value.trim();
      const name  = document.getElementById('asg-new-name').value.trim();
      if (!alias || !name) {
        showToast('New alias and vendor name are both required.', 'error');
        return;
      }
      const btn = document.getElementById('btn-save-vendor');
      btn.disabled = true;
      try {
        const data = await apiJson(`${API_URL}?action=add_vendor`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ alias, name })
        });
        if (data.success) {
          vendorOptions = data.data || vendorOptions;
          fillVendorSelects(data.vendor.alias);
          toggleAddVendorBox(false);
          showToast('Vendor ' + data.vendor.alias + ' added.', 'success');
        } else {
          showToast(data.message || 'Failed to add vendor.', 'error');
        }
      } catch (e) {
        showToast('Add vendor error: ' + e.message, 'error');
      } finally {
        btn.disabled = false;
      }
    }

    async function submitAssignVendor() {
      const row = currentRowsData[pendingAssignIdx];
      if (!row) return;
      const alias = document.getElementById('asg-alias').value;
      if (!alias) {
        showToast('Please select a vendor.', 'error');
        return;
      }
      const btn = document.getElementById('btn-submit-assign');
      btn.disabled = true;
      btn.textContent = 'Assigning…';
      try {
        const data = await apiJson(`${API_URL}?action=assign_vendor`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ wo_id: row.wo_id, alias })
        });
        if (data.success) {
          showToast(data.message || ('Vendor assigned to ' + row.wo_id + '.'), 'success');
          closeAssignModal();
          loadAll();
        } else {
          showToast(data.message || 'Failed to assign vendor.', 'error');
          btn.disabled = false;
          btn.textContent = 'Assign';
        }
      } catch (e) {
        showToast('Assign error: ' + e.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Assign';
      }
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
    function msBuildMonthOptions(wrap, items) {
      const container = wrap.querySelector('.ms-options');
      container.innerHTML = items.map(m =>
        `<label class="ms-opt"><input type="checkbox" value="${esc(m.value)}" onchange="msSyncFromCheckboxes(this.closest('.multi-select')); onFilterChange();"><span class="ms-opt-label">${esc(m.label)}</span></label>`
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

    /* ── FILTER HELPERS ── */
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
      ['f-flagging','f-fishbone','f-vendor','f-category','f-criteria','f-from-contra','f-status','f-general-status','f-city','f-region'].forEach(id => {
        const val = v(id);
        const key = id.replace('f-','');
        if (!val) return;
        if (key === 'status' && IS_ADMIN_COSTING) return;
        const paramKey = key === 'flagging' ? 'flagging_area_type'
          : key === 'fishbone' ? 'fishbone_type'
          : key === 'status' ? 'status_approval'
          : key === 'general-status' ? 'general_status'
          : key === 'vendor' ? 'assign_vendor'
          : key === 'category' ? 'project_category'
          : key === 'criteria' ? 'criteria'
          : key === 'from-contra' ? 'from_submit_wo'
          : key;
        p[paramKey] = val;
      });
      const mc = v('f-month-created');
      if (mc) p.month_created = mc;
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
      ['ms-f-project-type','ms-f-flagging','ms-f-fishbone','ms-f-vendor','ms-f-category','ms-f-criteria','ms-f-from-contra','ms-f-status','ms-f-general-status','ms-f-city','ms-f-region','ms-f-month-created'].forEach(msId => {
        const wrap = document.getElementById(msId);
        if (!wrap) return;
        wrap.querySelectorAll('.ms-opt input[type="checkbox"]:checked').forEach(cb => cb.checked = false);
        msSyncFromCheckboxes(wrap);
      });
      updateFilterCount();
      loadAll();
    }

    function updateFilterCount() {
      const fields = ['f-project-name','f-project-type','f-wo-id','f-node-id','f-flagging','f-fishbone','f-vendor','f-category','f-criteria','f-from-contra','f-status','f-general-status','f-city','f-region','f-month-created'];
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
      const pivotFields = ['f-flagging','f-region','f-status','f-general-status'];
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
      ['ms-f-flagging','ms-f-region','ms-f-status','ms-f-general-status'].forEach(msId => {
        const wrap = document.getElementById(msId);
        if (!wrap) return;
        wrap.querySelectorAll('.ms-opt input[type="checkbox"]:checked').forEach(cb => cb.checked = false);
        msSyncFromCheckboxes(wrap);
      });
      updateFilterCount();
      loadAll();
    }

    function openFilterDrop(inpId, dropId) { document.getElementById(dropId).classList.add('show'); }
    function closeFilterDrop(dropId) { setTimeout(() => document.getElementById(dropId).classList.remove('show'), 150); }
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

        const map = {
          'ms-f-project-type': 'project_type',
          'ms-f-flagging': 'flagging_area_type',
          'ms-f-fishbone': 'fishbone_type',
          'ms-f-vendor': 'vendor',
          'ms-f-category': 'project_category',
          'ms-f-criteria': 'criteria',
          'ms-f-from-contra': 'from_submit_wo',
          'ms-f-status': 'status_approval',
          'ms-f-general-status': 'general_status',
          'ms-f-city': 'city',
          'ms-f-region': 'region',
        };
        Object.entries(map).forEach(([msId, key]) => {
          const wrap = document.getElementById(msId);
          if (!wrap) return;
          if (msId === 'ms-f-status' && IS_ADMIN_COSTING) return;
          msBuildOptions(wrap, key === 'vendor' ? vendorFilterOptions(opts[key]) : (opts[key] || []));
        });

        // Month Work Order Created — value/label pairs (value = month number, label = month name),
        // already ordered January → December by the backend.
        const wrapMonth = document.getElementById('ms-f-month-created');
        if (wrapMonth) {
          msBuildMonthOptions(wrapMonth, opts.month_created || []);
        }

        if (IS_ADMIN_COSTING) {
          const sel = document.getElementById('ms-f-status');
          if (sel) {
            msBuildOptions(sel, ['PID Submitted', 'PID Not Submitted', 'Vendor Not Assigned', 'Waiting for Approval']);
          }
        }
      } catch (e) {
        console.warn('Filter options:', e.message);
      }
      onFilterChange();
    }

    /* ── APPROVE / REJECT ── */
    function openRejectModal(woId) {
      pendingWoId = woId;
      document.getElementById('reject-woid').textContent = woId;
      document.getElementById('reject-reason').value = '';
      document.getElementById('modal-reject').classList.add('open');
      document.getElementById('btn-confirm-reject').disabled = false;
      document.getElementById('btn-confirm-reject').textContent = 'Reject';
    }

    function closeRejectModal() {
      document.getElementById('modal-reject').classList.remove('open');
      pendingWoId = null;
    }

    async function confirmReject() {
      const reason = document.getElementById('reject-reason').value.trim();
      if (!reason) {
        document.getElementById('reject-reason').focus();
        document.getElementById('reject-reason').style.borderColor = '#B42318';
        return;
      }
      const btn = document.getElementById('btn-confirm-reject');
      btn.disabled = true;
      btn.textContent = 'Processing…';

      try {
        const res = await fetch(`${API_URL}?action=approve_reject`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ wo_id: pendingWoId, action: 'rejected', reason }),
        });
        const data = await res.json();
        if (data.success) {
          showToast('Work Order ' + pendingWoId + ' rejected successfully.', 'success');
          closeRejectModal();
          loadAll();
        } else {
          showToast(data.message || 'Failed to reject Work Order.', 'error');
          btn.disabled = false;
          btn.textContent = 'Reject';
        }
      } catch (e) {
        showToast('Network error: ' + e.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Reject';
      }
    }

    async function approveWo(woId, btn) {
      if (!confirm('Approve Work Order ' + woId + '?')) return;
      btn.disabled = true;
      btn.textContent = 'Processing…';

      try {
        const res = await fetch(`${API_URL}?action=approve_reject`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ wo_id: woId, action: 'approved' }),
        });
        const data = await res.json();
        if (data.success) {
          showToast('Work Order ' + woId + ' approved successfully.', 'success');
          loadAll();
        } else {
          showToast(data.message || 'Failed to approve Work Order.', 'error');
          btn.disabled = false;
          btn.textContent = 'Approve';
        }
      } catch (e) {
        showToast('Network error: ' + e.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Approve';
      }
    }

    /* ── TOAST ── */
    /* -- UPLOAD COMPLETION (ABD / ATP / Permit Letter) -- */
    let pendingCompletionWoId = null;

    function openCompletionModal(idx) {
      const row = currentRowsData[idx];
      if (!row) return;
      pendingCompletionWoId = row.wo_id;
      document.getElementById('comp-wo-id').textContent = row.wo_id;
      ['comp-abd', 'comp-atp', 'comp-permit'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
        const nameEl = document.getElementById(id + '-name');
        if (nameEl) nameEl.textContent = '';
      });
      const btn = document.getElementById('btn-submit-completion');
      btn.disabled = false;
      btn.textContent = 'Submit';
      document.getElementById('modal-completion-overlay').classList.add('show');
    }

    function closeCompletionModal() {
      document.getElementById('modal-completion-overlay').classList.remove('show');
      pendingCompletionWoId = null;
    }

    ['comp-abd', 'comp-atp', 'comp-permit'].forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      el.addEventListener('change', () => {
        const nameEl = document.getElementById(id + '-name');
        if (nameEl) nameEl.textContent = el.files && el.files[0] ? el.files[0].name : '';
      });
    });

    async function submitCompletionUpload() {
      if (!pendingCompletionWoId) return;
      const abd = document.getElementById('comp-abd').files[0];
      const atp = document.getElementById('comp-atp').files[0];
      const permit = document.getElementById('comp-permit').files[0];
      if (!abd) { showToast('ABD file is required.', 'error'); return; }
      if (!atp) { showToast('ATP file is required.', 'error'); return; }

      const btn = document.getElementById('btn-submit-completion');
      btn.disabled = true;
      btn.textContent = 'Uploading...';

      const fd = new FormData();
      fd.append('wo_id', pendingCompletionWoId);
      fd.append('file_abd_cmld', abd);
      fd.append('file_atp', atp);
      if (permit) fd.append('file_permit', permit);

      try {
        const res = await fetch(`${API_URL}?action=upload_completion`, { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
          showToast(data.message || 'WO completed successfully.', 'success');
          closeCompletionModal();
          await loadData();
        } else {
          showToast(data.message || 'Failed to upload completion documents.', 'error');
          btn.disabled = false;
          btn.textContent = 'Submit';
        }
      } catch (e) {
        showToast('Network error: ' + e.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Submit';
      }
    }

    document.getElementById('modal-completion-overlay').addEventListener('click', function (e) {
      if (e.target === this) closeCompletionModal();
    });

    function showToast(msg, type) {
      const el = document.getElementById('toast');
      const icon = document.getElementById('toast').querySelector('.toast-icon i');
      document.getElementById('toast-msg').textContent = msg;
      el.className = 'toast';
      if (type === 'success') {
        el.classList.add('toast-success');
        icon.className = 'bi bi-check-circle-fill';
      } else {
        el.classList.add('toast-error');
        icon.className = 'bi bi-exclamation-circle-fill';
      }
      el.classList.add('show');
      setTimeout(() => el.classList.remove('show'), 3500);
    }

    /* ── LOAD DATA ── */
    /* ── COLUMN SORTING ──────────────────────────────────────── */
    let sortState = { key: null, dir: 1 }; // dir: 1 = asc, -1 = desc


    /* ── VENDOR NORMALIZATION ─────────────────────────────────
       NULL / '' / 0 / '-' / 'NY' / 'NY Assign' (apa pun kapitalisasinya)
       diseragamkan menjadi 'NY Assign' untuk baris normal. Baris terminal
       (08. Drop / 08. Not Required / Rejected) sengaja memakai '-' supaya
       tidak ikut terkena filter 'NY Assign'.                            */
    const VENDOR_NY = 'NY Assign';
    const VENDOR_TERMINAL = '-';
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
      return false;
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
     * (relokasi tetap menang bila wo_id ada di keduanya).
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

    function renderWoRows() {
      const tbody = document.getElementById('wo-tbody');
      if (currentRowsData.length === 0) {
        tbody.innerHTML = '<tr class="state-row"><td colspan="' + (IS_ADMIN ? 17 : 16) + '">No Work Order data yet.</td></tr>';
        return;
      }
      let html = '';
      currentRowsData.forEach((row, idx) => {
        const bc = badgeClass(row.status_approval);
        const isApproved = row.status_approval === 'Approved';
        const isRejected = row.status_approval === 'Rejected';
        const isWaiting  = row.status_approval === 'Waiting for Approval' || !row.status_approval;
        const isNyCreate = row.status_approval === 'NY Create WO';
        const statusIcon = approvalInfoIcon(row);

        let actionHtml = '';
        // Approve / Reject hanya muncul untuk project_type yang menjadi
        // tanggung jawab role yang sedang login. Validasi yang sama juga
        // dijalankan di server (API/wo/approve_reject.php).
        if (canApproveRow(row)) {
          if (isWaiting) {
            actionHtml = `<div class="action-cell">
              <button class="btn-approve" onclick="event.stopPropagation(); approveWo('${esc(row.wo_id)}', this)"><i class="bi bi-check-lg"></i> Approve</button>
              <button class="btn-reject" onclick="event.stopPropagation(); openRejectModal('${esc(row.wo_id)}')"><i class="bi bi-x-lg"></i> Reject</button>
            </div>`;
          } else if (isNyCreate) {
            actionHtml = `<span class="action-done"><i class="bi bi-clipboard-plus"></i> Create WO</span>`;
          } else if (CAN_ASSIGN_VENDOR && isApproved && generalStatusOf(row).toLowerCase() === 'waiting vendor assign') {
            // Tahap Waiting Vendor Assign: PMO / Super Admin memilih vendor.
            actionHtml = `<button class="btn-assign-vendor" onclick="event.stopPropagation(); openAssignModal(${idx})"><i class="bi bi-person-plus-fill"></i> Assign</button>`;
          } else if (CAN_UPLOAD_COMPLETION && isApproved && generalStatusOf(row).toLowerCase() === 'assignment vendor done') {
            actionHtml = `<button class="btn-lld-upload" onclick="event.stopPropagation(); openCompletionModal(${idx})"><i class="bi bi-upload"></i> Complete WO</button>`;
          } else if (CAN_ASSIGN_VENDOR && isApproved && generalStatusOf(row).toLowerCase() === 'assignment vendor done') {
            actionHtml = `<span class="action-done"><i class="bi bi-check-circle-fill"></i> Vendor Assigned</span>`;
          } else if (isApproved && generalStatusOf(row).toLowerCase() === 'wo completed') {
            actionHtml = `<span class="action-done"><i class="bi bi-check-circle-fill"></i> WO Completed</span>`;
          } else {
            actionHtml = `<span class="action-done"><i class="bi bi-${isApproved ? 'check-circle-fill' : 'x-circle-fill'}"></i> ${isApproved ? 'Approved' : 'Rejected'}</span>`;
          }
        } else if (IS_ADMIN_WO || IS_ADMIN_OLT || IS_ADMIN_NR) {
          const gsKey2 = generalStatusOf(row).toLowerCase();
          if (CAN_UPLOAD_COMPLETION && isApproved && gsKey2 === 'assignment vendor done') {
            actionHtml = `<button class="btn-lld-upload" onclick="event.stopPropagation(); openCompletionModal(${idx})"><i class="bi bi-upload"></i> Complete WO</button>`;
          } else if (isApproved && gsKey2 === 'wo completed') {
            actionHtml = `<span class="action-done"><i class="bi bi-check-circle-fill"></i> WO Completed</span>`;
          } else {
            // Row masih terlihat, tapi bukan project_type milik role ini.
            actionHtml = `<span class="action-done" style="font-size:11px;color:var(--muted);">No approval access</span>`;
          }
        } else if (IS_ADMIN_HLD) {
          // Tombol upload KMZ + TRF muncul untuk semua WO General Status = On Process HLD.
          const gsKey = generalStatusOf(row).toLowerCase();
          if (isApproved && gsKey === 'on process hld') {
            actionHtml = `<button class="btn-hld-upload" onclick="event.stopPropagation(); openHldModal(${idx})"><i class="bi bi-upload"></i> Upload HLD</button>`;
          } else if (gsKey === 'on process lld') {
            actionHtml = `<span class="action-done"><i class="bi bi-check-circle-fill"></i> HLD Uploaded</span>`;
          } else {
            actionHtml = `<span class="action-done" style="font-size:11px;color:var(--c-muted);">—</span>`;
          }
        } else if (IS_ADMIN_LLD) {
          // Tombol upload KMZ (APD) + APD (PDF) muncul untuk semua WO General Status = On Process LLD.
          const gsKey = generalStatusOf(row).toLowerCase();
          if (isApproved && gsKey === 'on process lld') {
            actionHtml = `<button class="btn-lld-upload" onclick="event.stopPropagation(); openLldModal(${idx})"><i class="bi bi-upload"></i> Upload LLD</button>`;
          } else if (gsKey === 'waiting vendor assign') {
            actionHtml = `<span class="action-done"><i class="bi bi-check-circle-fill"></i> LLD Uploaded</span>`;
          } else {
            actionHtml = `<span class="action-done" style="font-size:11px;color:var(--c-muted);">—</span>`;
          }
        } else if (IS_ADMIN_COSTING) {
          if (isApproved && hasRealVendor(row)) {
            actionHtml = `<button class="btn-costing-pid" onclick="event.stopPropagation(); openPidModal(${idx})"><i class="bi bi-key-fill"></i> Input PID</button>`;
          } else if (isApproved && !hasRealVendor(row)) {
            actionHtml = `<span class="action-done" style="font-size:11px;color:#B45309;"><i class="bi bi-exclamation-triangle-fill"></i> No Vendor</span>`;
          } else {
            actionHtml = `<span class="action-done"><i class="bi bi-${isRejected ? 'x-circle-fill' : 'clock-fill'}"></i> ${isRejected ? 'Rejected' : 'Pending'}</span>`;
          }
        }

        let rowHtml = `<tr class="wo-row" data-idx="${idx}">
          <td class="td-no"><span class="td-no-inner">${idx + 1}</span></td>
          <td class="td-woid">${esc(row.wo_id)}</td>
          <td class="td-wrap">${esc(row.project_name)}</td>
          <td>${esc(row.flagging_area_type)}</td>
          <td class="td-general">${generalStatusCell(row)}</td>
          <td class="td-status"><span class="reject-wrap"><span class="badge ${bc}">${esc(row.status_approval || 'Waiting for Approval')}</span>${statusIcon}</span></td>
          <td>${esc(row.city)}</td>
          <td class="td-muted">${esc(row.region || '—')}</td>
          <td>${(!row.vendor_type) ? '—' : esc(row.vendor_type)}</td>
          <td class="td-wrap td-muted">${esc(rowVendor(row))}</td>
          <td>${esc(row.request_by)}</td>
          <td class="td-date">${fmtDate(row.input_date)}</td>
          <td class="td-date">${fmtDate(row.timeline_finish)}</td>
          <td class="td-remarks">${remarksCell(row, idx)}</td>
          <td class="td-attachment">${attachmentCell(row, idx)}</td>
          <td class="td-muted">${esc(row.decision_by || '—')}</td>`;
        if (IS_ADMIN) rowHtml += `<td>${actionHtml}</td>`;
        rowHtml += `</tr>`;
        html += rowHtml;
      });
      tbody.innerHTML = html;
    }

    async function loadAll() {
      const params = new URLSearchParams(getFilterParams());

      const tbody = document.getElementById('wo-tbody');
      try {
        const res  = await fetch(`${API_URL}?action=get_list&${params}`);
        const raw  = await res.text();
        if (!res.ok) throw new Error(raw.slice(0, 200));
        const data = JSON.parse(raw);
        if (!data.success) throw new Error(data.message);

        if (IS_ADMIN_COSTING && data.data.length > 0) {
          data.data = data.data.filter(r => r.status_approval !== 'Rejected');

          const statusVals = msVals('f-status');
          if (statusVals.length > 0) {
            data.data = data.data.filter(r => {
              const isWaiting = r.status_approval === 'Waiting for Approval' || !r.status_approval;
              const hasVendor = hasRealVendor(r);
              const derived = isWaiting ? 'Waiting for Approval'
                : !hasVendor ? 'Vendor Not Assigned'
                : r.pid ? 'PID Submitted' : 'PID Not Submitted';
              return statusVals.includes(derived);
            });
          }
        }

        currentRowsData = data.data;

        // Client-side Vendor filter — cocokkan nilai vendor yang ditampilkan.
        // Baris terminal (08. Drop / 08. Not Required / Rejected) memakai '-',
        // jadi tidak ikut 'NY Assign' dan tidak muncul saat filter vendor aktif.
        const vendorSel = msVals('f-vendor');
        if (vendorSel.length) {
          currentRowsData = currentRowsData.filter(r => vendorSel.includes(rowVendor(r)));
        }

        // Sort by input_date descending (newest first)
        currentRowsData.sort((a, b) => (b.input_date || '').localeCompare(a.input_date || ''));

        if (IS_ADMIN_COSTING && currentRowsData.length > 1) {
          currentRowsData.sort((a, b) => {
            const aHas = hasRealVendor(a) ? 1 : 0;
            const bHas = hasRealVendor(b) ? 1 : 0;
            return bHas - aHas;
          });
        }

        document.getElementById('wo-count').textContent = currentRowsData.length + ' records';
        const sub = document.getElementById('wo-count-sub');
        if (sub) sub.textContent = currentRowsData.length + ' matching records';

        applySortToCurrentRows();
        renderWoRows();
      } catch (e) {
        tbody.innerHTML = `<tr class="state-row"><td colspan="${IS_ADMIN ? 17 : 16}">Error: ${esc(e.message)}</td></tr>`;
      }

      const PIVOT_LIST = Object.values(PIVOT_COLS);
      const setPivotHtml = (cfg, html) => {
        const t = document.getElementById(cfg.tblId);
        if (t) t.innerHTML = html;
      };

      if (IS_ADMIN_COSTING) {
        if (currentRowsData.length === 0) {
          PIVOT_LIST.forEach(cfg => setPivotHtml(cfg, '<tbody><tr class="state-row"><td>No data yet.</td></tr></tbody>'));
          return;
        }

        const rowLabels = ['PID Submitted', 'PID Not Submitted', 'Vendor Not Assigned', 'Waiting for Approval'];
        const badgeMap = { 'PID Submitted': 'badge-approved', 'PID Not Submitted': 'badge-waiting', 'Vendor Not Assigned': 'badge-rejected', 'Waiting for Approval': 'badge-pending' };
        const statusKeyFn = r => {
          if (r.status_approval === 'Waiting for Approval' || !r.status_approval) return 'Waiting for Approval';
          if (!hasRealVendor(r)) return 'Vendor Not Assigned';
          return r.pid ? 'PID Submitted' : 'PID Not Submitted';
        };

        PIVOT_LIST.forEach(cfg => {
          try {
            const cols = pivotColValues(currentRowsData, cfg);
            const statusMap = {};
            currentRowsData.forEach(r => {
              const cv = pivotColOf(r, cfg);
              if (!statusMap[cv]) statusMap[cv] = {};
              const key = statusKeyFn(r);
              statusMap[cv][key] = (statusMap[cv][key] || 0) + 1;
            });

            const colTotals = {};
            cols.forEach(cv => {
              colTotals[cv] = rowLabels.reduce((s, st) => s + ((statusMap[cv]?.[st]) || 0), 0);
            });
            const grandTotal = cols.reduce((s, cv) => s + colTotals[cv], 0);

            let html = '<thead><tr><th>Status</th>';
            cols.forEach(cv => { html += `<th class="num">${esc(cv)}</th>`; });
            html += '<th class="num">Total</th></tr></thead><tbody>';

            rowLabels.forEach(st => {
              const stBc = badgeMap[st];
              html += `<tr><td class="pivot-row-label"><span class="badge ${stBc}">${esc(st)}</span></td>`;
              let rowTotal = 0;
              cols.forEach(cv => {
                const count = (statusMap[cv]?.[st]) || 0;
                rowTotal += count;
                html += pivotCellHtml(count, cv, { custom: st }, 'pivot-num', cfg.key);
              });
              html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ custom: st }))}" onclick="drillPivot(this)" title="Filter by ${esc(st)}">${rowTotal}</td></tr>`;
            });

            html += `<tr class="pivot-total-row"><td class="pivot-row-label pivot-total-label">Total</td>`;
            cols.forEach(cv => {
              const d = cv === PIVOT_NO_VALUE ? {} : { [cfg.drillKey]: cv };
              html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify(d))}" onclick="drillPivot(this)" title="Filter by ${esc(cv)}">${colTotals[cv]}</td>`;
            });
            html += `<td class="pivot-total-col clickable" data-drill="${esc(JSON.stringify({ custom: '' }))}" onclick="drillPivot(this)" title="Reset status & dimension filters">${grandTotal}</td></tr></tbody>`;
            setPivotHtml(cfg, html);
          } catch (e) {
            setPivotHtml(cfg, `<tbody><tr class="state-row"><td>Error: ${esc(e.message)}</td></tr></tbody>`);
          }
        });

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
          'General Status': generalStatusOf(row),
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
        XLSX.utils.book_append_sheet(wb, ws, 'WO Approval');

        const today = new Date().toISOString().slice(0, 10);
        XLSX.writeFile(wb, `WO_Approval_${today}.xlsx`);
      } catch (e) {
        console.error(e);
        alert('Failed to export: ' + e.message);
      } finally {
        btn.disabled = false;
      }
    }

    loadFilterOptions(); // builds options, applies defaults, then triggers loadAll




    function isDismantleRow(row) {
      return (row.flagging_area_type || '').trim().toLowerCase() === 'dismantle';
    }

    /* ── GENERAL STATUS & DETAIL BARIS ───────────────────────────
       General Status = nilai asli kolom contra_create_wo.general_status,
       tanpa mapping/aturan turunan. Terisi "On Process HLD" saat Status
       Approval = Approved, lalu "On Process LLD" setelah file HLD diupload. */
    function generalStatusOf(row) {
      return String((row && row.general_status) ?? '').replace(/[\u200B-\u200D\u2060\uFEFF]/g, '').trim();
    }
    function generalStatusClass(gs) {
      const k = String(gs || '').toLowerCase();
      if (k === 'on process hld') return 'gs-hld';
      if (k === 'on process lld') return 'gs-lld';
      if (k === 'waiting vendor assign') return 'gs-lld';
      return 'gs-other';
    }
    function generalStatusCell(row) {
      const gs = generalStatusOf(row);
      return gs
        ? `<span class="reject-wrap"><span class="gs-badge ${generalStatusClass(gs)}">${esc(gs)}</span>${gsInfoIcon(gs, row)}</span>`
        : '<span class="td-muted">—</span>';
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
    // 'YYYY-MM-DD HH:MM:SS' -> '04-Des-2026 10:15'
    function fmtDateTime(d) {
      if (!d) return '—';
      const s = String(d).trim();
      const m = s.match(/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/);
      return m ? fmtDate(m[1]) + ' ' + m[2] : fmtDate(s.slice(0, 10));
    }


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

</body>
</html>