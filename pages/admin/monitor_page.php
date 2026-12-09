<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

if (empty($_SESSION['user_id']) || !str_contains($_SESSION['access'], 'Monitor')) {
    header('Location: ../../login.php');
    exit;
}

$username = $_SESSION['username'];
$is_rbl = str_contains($_SESSION['access'], 'RBL');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Monitor — CONTRA</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --primary:     #2F4F6F;
      --accent:      #1ABC9C;
      --accent-dark: #15a085;
      --accent-soft: #e8faf6;
      --danger:      #e05252;
      --danger-soft: #fdf2f2;
      --text:        #1a2535;
      --muted:       #7a8fa6;
      --border:      #dce6f0;
      --surface:     #f4f7fb;
      --white:       #ffffff;
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--surface); color: var(--text); min-height: 100vh; display: flex; }

    /* SIDEBAR */
    .sidebar { width: 240px; background: var(--primary); min-height: 100vh; position: fixed; left: 0; top: 0; display: flex; flex-direction: column; z-index: 100; box-shadow: 4px 0 24px rgba(47,79,111,.18); }
    .sidebar-logo { padding: 28px 20px 22px; border-bottom: 1px solid rgba(255,255,255,.08); display: flex; flex-direction: column; align-items: center; gap: 10px; }
    .sidebar-logo img { height: 40px; object-fit: contain; }
    .sidebar-logo-sub { font-size: 10px; font-weight: 700; color: rgba(255,255,255,.4); text-transform: uppercase; letter-spacing: 1.2px; }
    .sidebar-section { padding: 16px 12px 8px; }
    .sidebar-section-label { font-size: 10px; font-weight: 700; color: rgba(255,255,255,.3); text-transform: uppercase; letter-spacing: 1px; padding: 0 8px; margin-bottom: 6px; }
    .nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; cursor: pointer; color: rgba(255,255,255,.6); font-size: 13.5px; font-weight: 500; transition: all .18s; margin-bottom: 2px; border: none; background: none; width: 100%; text-align: left; font-family: inherit; }
    .nav-item i { font-size: 16px; width: 20px; text-align: center; flex-shrink: 0; }
    .nav-item:hover { background: rgba(255,255,255,.08); color: #fff; }
    .nav-item.active { background: var(--accent); color: #fff; font-weight: 700; box-shadow: 0 4px 12px rgba(26,188,156,.35); }
    .sidebar-footer { margin-top: auto; padding: 16px 12px; border-top: 1px solid rgba(255,255,255,.08); }
    .sidebar-user { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 10px; background: rgba(255,255,255,.06); }
    .sidebar-avatar { width: 32px; height: 32px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; color: #fff; flex-shrink: 0; }
    .sidebar-username { font-size: 12.5px; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .sidebar-role { font-size: 10px; color: rgba(255,255,255,.4); }

    /* MAIN */
    .main-wrap { margin-left: 240px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
    .topbar { height: 56px; background: var(--white); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 28px; position: sticky; top: 0; z-index: 50; }
    .topbar-title { font-size: 15px; font-weight: 700; color: var(--text); letter-spacing: -.2px; }
    .btn-logout { display: flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; background: var(--danger-soft); border: 1px solid #f5c5c5; color: var(--danger); font-size: 12.5px; font-weight: 600; cursor: pointer; text-decoration: none; transition: all .15s; font-family: inherit; }
    .btn-logout:hover { background: var(--danger); color: #fff; border-color: var(--danger); }
    .page-content { flex: 1; padding: 28px; }
    .page-header { margin-bottom: 24px; }
    .page-header-label { font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .8px; margin-bottom: 4px; }
    .page-header-title { font-size: 22px; font-weight: 800; color: var(--text); letter-spacing: -.4px; }
    .panel { display: none; }
    .panel.active { display: block; }

    /* EMPTY STATE */
    .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 80px 20px; text-align: center; }
    .empty-icon { width: 72px; height: 72px; background: #e8eef4; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; }
    .empty-icon i { font-size: 30px; color: var(--primary); }
    .empty-title { font-size: 16px; font-weight: 700; color: var(--text); margin-bottom: 8px; }
    .empty-sub { font-size: 13px; color: var(--muted); line-height: 1.6; max-width: 320px; }

    /* CARD */
    .card { background: var(--white); border-radius: 14px; border: 1px solid var(--border); box-shadow: 0 2px 12px rgba(47,79,111,.06); }
    .card-header { padding: 18px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
    .card-title { font-size: 14px; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 8px; }
    .card-title i { color: var(--accent); }
    .card-count { font-size: 12px; background: var(--accent-soft); color: var(--accent-dark); border-radius: 100px; padding: 2px 10px; font-weight: 700; }

    /* FILTER */
    .filter-bar { padding: 14px 20px; border-bottom: 1px solid var(--border); display: flex; gap: 10px; flex-wrap: wrap; background: #fafcfe; }
    .filter-input { padding: 8px 12px; border: 1.5px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 13px; color: var(--text); background: var(--white); outline: none; transition: border-color .2s, box-shadow .2s; min-width: 160px; }
    .filter-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(26,188,156,.1); }
    .filter-input::placeholder { color: #b5c4d1; }
    .btn-filter-reset { padding: 8px 14px; border: 1.5px solid var(--border); border-radius: 8px; background: var(--white); color: var(--muted); font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s; display: flex; align-items: center; gap: 6px; }
    .btn-filter-reset:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-soft); }

    /* TABLE */
    .table-wrap { overflow-x: auto; overflow-y: auto; max-height: 600px; }
    .table-wrap table { table-layout: auto; }
    table { width: 100%; border-collapse: collapse; }
    thead tr { background: #f0f5fa; }
    th { padding: 11px 16px; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; text-align: left; white-space: nowrap; border-bottom: 1px solid var(--border); user-select: none; position: sticky; top: 0; z-index: 2; background: #f0f5fa; }
    th.sortable { cursor: pointer; transition: color .15s; }
    th.sortable:hover { color: var(--primary); }
    th .sort-icon { display: inline-flex; flex-direction: column; margin-left: 5px; vertical-align: middle; gap: 1px; }
    th .sort-icon span { display: block; width: 0; height: 0; border-left: 4px solid transparent; border-right: 4px solid transparent; opacity: .25; }
    th .sort-icon .asc  { border-bottom: 5px solid var(--muted); }
    th .sort-icon .desc { border-top:    5px solid var(--muted); }
    th.sort-asc  .sort-icon .asc  { opacity: 1; border-bottom-color: var(--accent); }
    th.sort-desc .sort-icon .desc { opacity: 1; border-top-color:    var(--accent); }
    th.sort-asc, th.sort-desc { color: var(--primary); }
    td { padding: 12px 16px; font-size: 13px; color: var(--text); border-bottom: 1px solid #f0f4f8; white-space: nowrap; }
    tr:last-child td { border-bottom: none; }
    tbody tr { transition: background .12s; }
    tbody tr:hover { background: #f8fbff; }

    .badge { display: inline-block; padding: 2px 10px; border-radius: 100px; font-size: 11px; font-weight: 700; }
    .badge-fh   { background: #e8f0fe; color: #3b5bdb; }
    .badge-yofc { background: #fff3bf; color: #9a6700; }
    .badge-zte  { background: #ffe8cc; color: #c05600; }
    .badge-mkn  { background: #e8faf6; color: #0d7a5f; }
    .badge-admin { background: #f0e8fe; color: #5e3da8; }
    .badge-def  { background: #e8eef4; color: var(--primary); }

    /* Detail table cells — mengikuti style th/td global */
    #detail-table-container td,
    #lm-detail-table-container td,
    #fd-detail-table-container td { padding: 10px 16px; font-size: 12px; color: var(--text); border-bottom: 1px solid #f0f4f8; white-space: nowrap; }
    #detail-table-container th,
    #lm-detail-table-container th,
    #fd-detail-table-container th { padding: 10px 16px; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; white-space: nowrap; background: #f0f5fa; border-bottom: 1px solid var(--border); }
    .no-data i { font-size: 28px; display: block; margin-bottom: 10px; opacity: .4; }
    /* Footer total row di BAUT List */
    tfoot.baut-total td { padding: 10px 16px; font-size: 12.5px; font-weight: 700; color: var(--primary); background: #e8f0fe; border-top: 2px solid var(--border); text-align: center; white-space: nowrap; }
    tfoot.baut-total td:first-child,
    tfoot.baut-total td:nth-child(2),
    tfoot.baut-total td:nth-child(3),
    tfoot.baut-total td:nth-child(4),
    tfoot.baut-total td:nth-child(5),
    tfoot.baut-total td:nth-child(6),
    tfoot.baut-total td:nth-child(7) { text-align: left; background: #f0f5fa; color: var(--muted); font-weight: 600; }

    .skeleton-row td { padding: 14px 16px; }
    .skel { height: 13px; border-radius: 6px; background: linear-gradient(90deg, #eef2f7 25%, #e2e8f0 50%, #eef2f7 75%); background-size: 200% 100%; animation: shimmer 1.4s infinite; }
    @keyframes shimmer { to { background-position: -200% 0; } }

    /* PAGINATION */
    .table-footer { padding: 12px 20px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: #fafcfe; }
    .pagination-info { font-size: 12.5px; color: var(--muted); }
    .pagination-btns { display: flex; gap: 4px; }
    .pg-btn { width: 32px; height: 32px; border: 1.5px solid var(--border); border-radius: 7px; background: var(--white); color: var(--text); font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .15s; }
    .pg-btn:hover { border-color: var(--accent); color: var(--accent); }
    .pg-btn.active { background: var(--accent); border-color: var(--accent); color: #fff; }
    .pg-btn:disabled { opacity: .4; cursor: not-allowed; }

    /* PIVOT TABLE */
    .pivot-wrap { overflow-x: auto; overflow-y: auto; max-height: 500px; }
    .pivot-table { width: 100%; border-collapse: collapse; font-size: 13px; table-layout: auto; }
    .pivot-table th, .pivot-table td { padding: 11px 16px; border: 1px solid var(--border); text-align: center; overflow: visible; text-overflow: clip; white-space: normal; }
    .pivot-table thead th { background: #f0f5fa; font-weight: 700; color: var(--muted); text-transform: uppercase; font-size: 11px; letter-spacing: .5px; white-space: nowrap; }
    /* Kolom Status: lebar fix, tidak ikut stretch */
    .pivot-table th.col-status,
    .pivot-table td.col-status { min-width: 250px; text-align: left; white-space: normal; }
    .pivot-table thead th.col-status { background: #f0f5fa; }
    .pivot-table tbody td.col-status { font-weight: 600; color: var(--text); background: #fafcfe; }
    .pivot-table tbody tr:hover td.col-status { background: #f0f5fa; }
    /* Kolom Total (kanan): lebar fix */
    .pivot-table th.col-total,
    .pivot-table td.col-total { width: 100px; min-width: 100px; }
    /* Kolom vendor: fleksibel, dibagi rata dari sisa ruang */
    .pivot-table th.col-vendor,
    .pivot-table td.col-vendor { min-width: 120px; white-space: normal; }
    .pivot-table tbody tr:hover td { background: #f8fbff; }
    .pivot-table .val-cell { font-family: 'Courier New', monospace; font-weight: 600; color: var(--primary); }
    .pivot-table .row-total { background: #f0f5fa !important; font-weight: 700; color: var(--text); }
    .pivot-table .grand-total { background: #e8f0fe !important; font-weight: 800; color: var(--primary); font-size: 14px; }
    .pivot-table td.status-complete { background: #edfaf6 !important; }
    .pivot-table td.status-ready { background: #fff8e6 !important; }
    .pivot-table td.status-incomplete { background: #fff0f0 !important; }
    .status-badge { display: inline-flex; align-items: center; gap: 6px; }
    .status-badge::before { content: ''; width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
    .status-complete .status-badge::before { background: var(--accent); }
    .status-ready .status-badge::before { background: #f0ad4e; }
    .status-incomplete .status-badge::before { background: var(--danger); }
    .pivot-note { padding: 12px 20px; font-size: 12px; color: var(--muted); border-top: 1px solid var(--border); background: #fafcfe; }
    .pivot-note strong { color: var(--text); }

    /* USER MANAGEMENT */
    .btn-primary { display:inline-flex; align-items:center; gap:6px; padding:8px 16px; border-radius:8px; background:var(--accent); border:none; color:#fff; font-size:13px; font-weight:600; cursor:pointer; font-family:inherit; transition:background .15s; }
    .btn-primary:hover { background:var(--accent-dark); }
    .btn-icon { display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; border:none; border-radius:6px; background:#edf2ff; color:#3b5bdb; cursor:pointer; transition:all .15s; }
    .btn-icon:hover { background:#3b5bdb; color:#fff; }
    .btn-icon.btn-del { background:#fef2f2; color:#dc2626; }
    .btn-icon.btn-del:hover { background:#dc2626; color:#fff; }
    .btn-danger-sm { display:inline-flex; align-items:center; gap:4px; padding:5px 10px; border-radius:6px; background:var(--danger-soft); border:1px solid #f5c5c5; color:var(--danger); font-size:12px; font-weight:600; cursor:pointer; font-family:inherit; transition:all .15s; }
    .btn-danger-sm:hover { background:var(--danger); color:#fff; }
    .btn-edit-sm { display:inline-flex; align-items:center; gap:4px; padding:5px 10px; border-radius:6px; background:#edf2ff; border:1px solid #c5d0f5; color:#3b5bdb; font-size:12px; font-weight:600; cursor:pointer; font-family:inherit; transition:all .15s; }
    .btn-edit-sm:hover { background:#3b5bdb; color:#fff; }
    .action-btns { display:flex; gap:6px; }

    /* POPUP */
    .modal-overlay { position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,.65); display:flex; align-items:center; justify-content:center; padding:20px; opacity:0; pointer-events:none; transition:opacity .2s; }
    .modal-overlay.show { opacity:1; pointer-events:all; }
    .modal-card { background:#fff; border-radius:16px; width:100%; max-width:500px; max-height:90vh; overflow-y:auto; box-shadow:0 24px 64px rgba(0,0,0,.3); transform:translateY(16px); transition:transform .2s; }
    .modal-overlay.show .modal-card { transform:translateY(0); }
    .modal-header { display:flex; align-items:center; justify-content:space-between; padding:20px 24px 16px; border-bottom:1px solid var(--border); }
    .modal-title { font-size:16px; font-weight:700; color:var(--text); }
    .modal-close { width:30px; height:30px; border:none; background:#f0f4f8; border-radius:6px; cursor:pointer; display:flex; align-items:center; justify-content:center; color:var(--muted); font-size:16px; transition:all .15s; }
    .modal-close:hover { background:var(--danger); color:#fff; }
    .modal-body { padding:20px 24px; }
    .modal-footer { padding:16px 24px; border-top:1px solid var(--border); display:flex; gap:8px; justify-content:flex-end; }

    .form-group { margin-bottom:16px; }
    .form-group label { display:block; font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.4px; margin-bottom:6px; }
    .form-control { width:100%; padding:9px 12px; border:1.5px solid var(--border); border-radius:8px; font-family:inherit; font-size:14px; color:var(--text); background:#fafbfc; outline:none; transition:border-color .2s, box-shadow .2s; }
    .form-control:focus { border-color:var(--accent); background:#fff; box-shadow:0 0 0 3px rgba(26,188,156,.12); }
    .form-control::placeholder { color:#b5c4d1; }
    .form-hint { font-size:11px; color:var(--muted); margin-top:4px; }

    .radio-group { display:flex; flex-wrap:wrap; gap:8px; }
    .radio-item input[type=radio] { display:none; }
    .radio-item label { display:inline-flex; align-items:center; padding:6px 12px; border:1.5px solid var(--border); border-radius:8px; font-size:13px; font-weight:500; cursor:pointer; color:var(--muted); transition:all .15s; background:#fafbfc; }
    .radio-item input[type=radio]:checked + label { border-color:var(--accent); background:var(--accent-soft); color:var(--accent-dark); font-weight:700; }
    .radio-item label:hover { border-color:var(--accent); color:var(--accent-dark); }

    .vendor-section { display:none; }
    .vendor-section.show { display:block; }

    /* ── FIX: vendor admin info box ── */
    .vendor-admin-info { display:none; align-items:center; gap:8px; background:#f0e8fe; border:1px solid #d4b8f7; border-radius:8px; padding:10px 14px; font-size:13px; color:#5e3da8; margin-bottom:16px; }
    .vendor-admin-info.show { display:flex; }
    .vendor-admin-info i { font-size:14px; flex-shrink:0; }

    .alert { padding:10px 14px; border-radius:8px; font-size:13px; font-weight:500; margin-bottom:12px; display:none; }
    .alert.show { display:flex; align-items:center; gap:8px; }
    .alert-err { background:#fdf2f2; border:1px solid #f5c5c5; color:#d94f4f; }
    .alert-ok  { background:#edfaf6; border:1px solid #a8e8d8; color:#138f74; }

    .btn-save { padding:9px 20px; border-radius:8px; background:var(--accent); border:none; color:#fff; font-size:13px; font-weight:700; cursor:pointer; font-family:inherit; transition:background .15s; }
    .btn-save:hover { background:var(--accent-dark); }
    .btn-save:disabled { opacity:.5; cursor:not-allowed; }
    .btn-cancel { padding:9px 16px; border-radius:8px; background:#f0f4f8; border:none; color:var(--muted); font-size:13px; font-weight:600; cursor:pointer; font-family:inherit; transition:background .15s; }
    .btn-cancel:hover { background:#e2e8f0; }

    /* SIDEBAR TOGGLE */
    .sidebar { transition: width .25s ease, transform .25s ease; overflow: hidden; }
    .sidebar .sidebar-logo-sub,
    .sidebar .sidebar-section-label,
    .sidebar .nav-item span,
    .sidebar .sidebar-username,
    .sidebar .sidebar-role { transition: opacity .2s ease; }
    .sidebar.collapsed { width: 60px; }
    .sidebar.collapsed .sidebar-logo-sub { opacity: 0; display: none; }
    .sidebar.collapsed .sidebar-section-label { opacity: 0; display: none; }
    .sidebar.collapsed .nav-item { justify-content: center; padding: 10px 0; }
    .sidebar.collapsed .nav-item i { width: auto; }
    .sidebar.collapsed .nav-label { display: none; }
    .sidebar.collapsed .sidebar-username,
    .sidebar.collapsed .sidebar-role { display: none; }
    .sidebar.collapsed .sidebar-user { justify-content: center; padding: 8px; }
    .sidebar.collapsed .sidebar-avatar { margin: 0; }
    .main-wrap { transition: margin-left .25s ease; }
    .main-wrap.collapsed { margin-left: 60px; }
    .btn-toggle-sidebar { display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1.5px solid var(--border); background: var(--white); color: var(--muted); cursor: pointer; font-size: 16px; transition: all .15s; margin-right: 12px; flex-shrink: 0; }
    .btn-toggle-sidebar:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }
    .topbar-left { display: flex; align-items: center; }
    .nav-item .nav-label { white-space: nowrap; }
  </style>
</head>

<body>

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-logo">
      <img src="../../assets/img/contra_logo.png" alt="CONTRA" id="sidebar-logo-img" onerror="this.style.display='none'">
      <div class="sidebar-logo-sub">Monitor Panel</div>
    </div>
    <div class="sidebar-section">
      <div class="sidebar-section-label">Menu</div>
      <button class="nav-item" id="nav-summary" onclick="switchPanel('summary')">
        <i class="bi bi-grid-1x2-fill"></i> <span class="nav-label">Summary</span>
      </button>
      <button class="nav-item" id="nav-baut-list" onclick="switchPanel('baut-list')">
        <i class="bi bi-table"></i> <span class="nav-label">BAUT List</span>
      </button>
    </div>
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <div class="sidebar-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
        <div>
          <div class="sidebar-username"><?= htmlspecialchars($username) ?></div>
          <div class="sidebar-role">Monitor</div>
        </div>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <div class="main-wrap">
    <header class="topbar">
      <div class="topbar-left">
        <button class="btn-toggle-sidebar" onclick="toggleSidebar()" title="Toggle Sidebar" id="sidebar-toggle-btn">
          <i class="bi bi-list"></i>
        </button>
        <div class="topbar-title" id="topbar-title">Summary</div>
      </div>
      <div>
        <a href="../logout.php" class="btn-logout">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </header>

    <main class="page-content">

      <!-- SUMMARY -->
      <div class="panel active" id="panel-summary">
        <div class="page-header">
          <div class="page-header-label">Summary</div>
          <div class="page-header-title">Overview</div>
        </div>

        <?php if ($is_rbl): ?>
        <!-- RBL VIEW: 4 Sections -->

        <!-- BAUT LM STATUS OVERVIEW -->
        <div class="card" style="margin-bottom:24px;">
          <div class="card-header">
            <div class="card-title">
              <i class="bi bi-bar-chart-fill"></i>
              BAUT Latmile Status Overview
              <span class="card-count" id="lm-pivot-grand-total">—</span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
              <select id="lm-pivot-year" class="filter-input" style="min-width:120px;" onchange="loadLmPivot()">
                <option value="">All Years</option>
                <option value="<?= date('Y') ?>" selected><?= date('Y') ?></option>
              </select>
              <button class="btn-filter-reset" onclick="document.getElementById('lm-pivot-year').value='';loadLmPivot()" title="Reset">
                <i class="bi bi-x-circle"></i> Reset
              </button>
              <button class="btn-filter-reset" onclick="loadLmPivot()" title="Refresh">
                <i class="bi bi-arrow-clockwise"></i> Refresh
              </button>
            </div>
          </div>
          <div class="pivot-wrap" id="lm-pivot-container">
            <div class="empty-state">
              <div class="empty-icon"><i class="bi bi-hourglass-split"></i></div>
              <div class="empty-title">Loading data...</div>
            </div>
          </div>
        </div>

        <!-- BAUT LM DETAILS -->
        <div class="card" style="margin-bottom:24px;">
          <div class="card-header">
            <div class="card-title">
              <i class="bi bi-list-ul"></i>
              BAUT Lastmile Details
              <span class="card-count" id="lm-detail-count">—</span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
              <input type="text" class="filter-input" id="lm-detail-cluster-id" placeholder="🔍 Filter Cluster ID..." style="min-width:160px;" oninput="applyLmDetailClientFilter()">
              <select id="lm-detail-year" class="filter-input" style="min-width:110px;" onchange="loadLmDetail()">
                <option value="">All Years</option>
                <option value="<?= date('Y') ?>" selected><?= date('Y') ?></option>
              </select>
              <select id="lm-detail-status" class="filter-input" style="min-width:160px;" onchange="loadLmDetail()">
                <option value="">All Status</option>
                <option value="BAUT Complete">BAUT Complete</option>
                <option value="Ready for BAUT">Ready for BAUT</option>
                <option value="Requirements Incomplete">Requirements Incomplete</option>
              </select>
              <select id="lm-detail-vendor" class="filter-input" style="min-width:160px;" onchange="loadLmDetail()">
                <option value="">All Vendors</option>
              </select>
              <button class="btn-filter-reset" onclick="document.getElementById('lm-detail-cluster-id').value='';document.getElementById('lm-detail-year').value='';document.getElementById('lm-detail-status').value='';document.getElementById('lm-detail-vendor').value='';loadLmDetail()" title="Reset">
                <i class="bi bi-x-circle"></i> Reset
              </button>
              <button class="btn-filter-reset" onclick="loadLmDetail()" title="Refresh">
                <i class="bi bi-arrow-clockwise"></i> Refresh
              </button>
            </div>
          </div>
          <div class="table-wrap" id="lm-detail-table-container">
            <table style="font-size:12px;width:100%;border-collapse:collapse;">
              <thead>
                <tr>
               <th>Cluster ID</th>
                   <th>Cluster Name</th>
                   <th>PID Lastmile</th>
                   <th>PID Feeder</th>
                   <th>FDT ID</th>
                   <th>City</th>
                   <th>Vendor</th>
                   <th>Status SAP BE LM</th>
                   <th>Status SAP BE FD</th>
                   <th>General Status</th>
                   <th>Strand LM</th>
                   <th>Strand FD</th>
                   <th>ABD Status</th>
                   <th>Status</th>
                </tr>
              </thead>
              <tbody id="lm-detail-table-body">
                <tr><td colspan="10" class="no-data"><i class="bi bi-hourglass-split"></i> Loading data...</td></tr>
              </tbody>
            </table>
          </div>
          <div class="table-footer">
            <div class="pagination-info" id="lm-detail-pagination-info">—</div>
            <div class="pagination-btns" id="lm-detail-pagination-btns"></div>
          </div>
        </div>

        <!-- BAUT FD STATUS OVERVIEW -->
        <div class="card" style="margin-bottom:24px;">
          <div class="card-header">
            <div class="card-title">
              <i class="bi bi-bar-chart-fill"></i>
              BAUT Feeder Status Overview
              <span class="card-count" id="fd-pivot-grand-total">—</span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
              <select id="fd-pivot-year" class="filter-input" style="min-width:120px;" onchange="loadFdPivot()">
                <option value="">All Years</option>
                <option value="<?= date('Y') ?>" selected><?= date('Y') ?></option>
              </select>
              <button class="btn-filter-reset" onclick="document.getElementById('fd-pivot-year').value='';loadFdPivot()" title="Reset">
                <i class="bi bi-x-circle"></i> Reset
              </button>
              <button class="btn-filter-reset" onclick="loadFdPivot()" title="Refresh">
                <i class="bi bi-arrow-clockwise"></i> Refresh
              </button>
            </div>
          </div>
          <div class="pivot-wrap" id="fd-pivot-container">
            <div class="empty-state">
              <div class="empty-icon"><i class="bi bi-hourglass-split"></i></div>
              <div class="empty-title">Loading data...</div>
            </div>
          </div>
        </div>

        <!-- BAUT FD DETAILS -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">
              <i class="bi bi-list-ul"></i>
              BAUT Feeder Details
              <span class="card-count" id="fd-detail-count">—</span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
              <input type="text" class="filter-input" id="fd-detail-cluster-id" placeholder="🔍 Filter Cluster ID..." style="min-width:160px;" oninput="applyFdDetailClientFilter()">
              <select id="fd-detail-year" class="filter-input" style="min-width:110px;" onchange="loadFdDetail()">
                <option value="">All Years</option>
                <option value="<?= date('Y') ?>" selected><?= date('Y') ?></option>
              </select>
              <select id="fd-detail-status" class="filter-input" style="min-width:160px;" onchange="loadFdDetail()">
                <option value="">All Status</option>
                <option value="BAUT Complete">BAUT Complete</option>
                <option value="Ready for BAUT">Ready for BAUT</option>
                <option value="Requirements Incomplete">Requirements Incomplete</option>
              </select>
              <select id="fd-detail-vendor" class="filter-input" style="min-width:160px;" onchange="loadFdDetail()">
                <option value="">All Vendors</option>
              </select>
              <button class="btn-filter-reset" onclick="document.getElementById('fd-detail-cluster-id').value='';document.getElementById('fd-detail-year').value='';document.getElementById('fd-detail-status').value='';document.getElementById('fd-detail-vendor').value='';loadFdDetail()" title="Reset">
                <i class="bi bi-x-circle"></i> Reset
              </button>
              <button class="btn-filter-reset" onclick="loadFdDetail()" title="Refresh">
                <i class="bi bi-arrow-clockwise"></i> Refresh
              </button>
            </div>
          </div>
          <div class="table-wrap" id="fd-detail-table-container">
            <table style="font-size:12px;width:100%;border-collapse:collapse;">
              <thead>
                <tr>
               <th>Cluster ID</th>
                   <th>Cluster Name</th>
                   <th>PID Feeder</th>
                   <th>FDT ID</th>
                   <th>City</th>
                   <th>Vendor</th>
                   <th>Status SAP BE FD</th>
                   <th>General Status</th>
                   <th>Strand FD</th>
                   <th>ABD Status</th>
                   <th>Status</th>
                </tr>
              </thead>
              <tbody id="fd-detail-table-body">
                <tr><td colspan="10" class="no-data"><i class="bi bi-hourglass-split"></i> Loading data...</td></tr>
              </tbody>
            </table>
          </div>
          <div class="table-footer">
            <div class="pagination-info" id="fd-detail-pagination-info">—</div>
            <div class="pagination-btns" id="fd-detail-pagination-btns"></div>
          </div>
        </div>

        <?php else: ?>
        <!-- B2S VIEW: 2 Sections -->

        <!-- PIVOT CARD -->
        <div class="card" style="margin-bottom:24px;">
          <div class="card-header">
            <div class="card-title">
              <i class="bi bi-bar-chart-fill"></i>
              BAUT Status Overview
              <span class="card-count" id="summary-grand-total">—</span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
              <select id="pivot-year" class="filter-input" style="min-width:120px;" onchange="loadSummary()">
                <option value="">All Years</option>
                <option value="<?= date('Y') ?>" selected><?= date('Y') ?></option>
              </select>
              <button class="btn-filter-reset" onclick="document.getElementById('pivot-year').value='';loadSummary()" title="Reset Filter">
                <i class="bi bi-x-circle"></i> Reset
              </button>
              <button class="btn-filter-reset" onclick="loadSummary()" title="Refresh">
                <i class="bi bi-arrow-clockwise"></i> Refresh
              </button>
            </div>
          </div>
          <div class="pivot-wrap" id="summary-pivot-container">
            <div class="empty-state">
              <div class="empty-icon"><i class="bi bi-hourglass-split"></i></div>
              <div class="empty-title">Loading data...</div>
            </div>
          </div>
        </div>

        <!-- DETAIL TABLE CARD -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">
              <i class="bi bi-list-ul"></i>
              BAUT Details
              <span class="card-count" id="detail-count">—</span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
              <input type="text" class="filter-input" id="detail-cluster-id" placeholder="🔍 Filter Cluster ID..." style="min-width:160px;" oninput="applyDetailClientFilter()">
              <select id="detail-year" class="filter-input" style="min-width:110px;" onchange="loadDetail()">
                <option value="">All Years</option>
                <option value="<?= date('Y') ?>" selected><?= date('Y') ?></option>
              </select>
              <select id="detail-status" class="filter-input" style="min-width:160px;" onchange="loadDetail()">
                <option value="">All Status</option>
                <option value="BAUT Complete">BAUT Complete</option>
                <option value="Ready for BAUT">Ready for BAUT</option>
                <option value="Requirements Incomplete">Requirements Incomplete</option>
              </select>
              <select id="detail-vendor" class="filter-input" style="min-width:160px;" onchange="loadDetail()">
                <option value="">All Vendors</option>
              </select>
              <button class="btn-filter-reset" onclick="document.getElementById('detail-cluster-id').value='';document.getElementById('detail-year').value='';document.getElementById('detail-status').value='';document.getElementById('detail-vendor').value='';loadDetail()" title="Reset Filter">
                <i class="bi bi-x-circle"></i> Reset
              </button>
              <button class="btn-filter-reset" onclick="loadDetail()" title="Refresh">
                <i class="bi bi-arrow-clockwise"></i> Refresh
              </button>
            </div>
          </div>
          <div class="table-wrap" id="detail-table-container">
            <table style="font-size:12px;width:100%;border-collapse:collapse;">
              <thead>
                <tr>
               <th>Cluster ID</th>
                   <th>Cluster Name</th>
                   <th>PID</th>
                   <th>FDT ID</th>
                   <th>City</th>
                   <th>Vendor</th>        
                   <th>Status SAP BE</th>
                   <th>General Status</th>
                   <th>Strand</th>
                   <th>ABD Status</th>
                   <th>Status</th>
                </tr>
              </thead>
              <tbody id="detail-table-body">
                <tr><td colspan="10" class="no-data"><i class="bi bi-hourglass-split"></i> Loading data...</td></tr>
              </tbody>
            </table>
          </div>
          <div class="table-footer">
            <div class="pagination-info" id="detail-pagination-info">—</div>
            <div class="pagination-btns" id="detail-pagination-btns"></div>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- BAUT LIST -->
      <div class="panel" id="panel-baut-list">
        <div class="page-header">
          <div class="page-header-label">Data</div>
          <div class="page-header-title">BAUT List</div>
        </div>

        <?php if ($is_rbl): ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- BAUT LIST LASTMILE (RBL)                                       -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div class="card" style="margin-bottom:24px;">
          <div class="card-header">
            <div class="card-title">
              <i class="bi bi-file-earmark-check-fill"></i>
              BAUT List Lastmile
              <span class="card-count" id="lm-count-badge">—</span>
            </div>
          </div>
          <div class="filter-bar">
            <input type="text" class="filter-input" id="lm-f-cluster"      placeholder="🔍 Filter Cluster ID..."   oninput="applyLmFilters()">
            <input type="text" class="filter-input" id="lm-f-cluster-name" placeholder="🔍 Filter Cluster Name..." oninput="applyLmFilters()">
            <input type="text" class="filter-input" id="lm-f-vendor"       placeholder="🔍 Filter Vendor..."       oninput="applyLmFilters()">
            <input type="text" class="filter-input" id="lm-f-creator"      placeholder="🔍 Filter Create By..."    oninput="applyLmFilters()">
            <button class="btn-filter-reset" onclick="resetLmFilters()">
              <i class="bi bi-x-circle"></i> Reset
            </button>
          </div>
          <div class="table-wrap">
            <table id="lm-baut-table">
              <thead>
                <tr>
                  <th class="sortable" data-col="0" onclick="sortLmTable(0)">No <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="1" onclick="sortLmTable(1)">Cluster ID <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="2" onclick="sortLmTable(2)">Cluster Name <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="3" onclick="sortLmTable(3)">Vendor <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="4" onclick="sortLmTable(4)">No. BAUT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="5" onclick="sortLmTable(5)">Created <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="6" onclick="sortLmTable(6)">Create By <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="7" onclick="sortLmTable(7)">Total Lines <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="8" onclick="sortLmTable(8)">Total FAT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="9" onclick="sortLmTable(9)">Total HP <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                </tr>
              </thead>
              <tbody id="lm-table-body">
                <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:130px"></div></td><td><div class="skel" style="width:60px"></div></td><td><div class="skel" style="width:120px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
                <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:120px"></div></td><td><div class="skel" style="width:50px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:80px"></div></td><td><div class="skel" style="width:80px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
                <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:110px"></div></td><td><div class="skel" style="width:140px"></div></td><td><div class="skel" style="width:55px"></div></td><td><div class="skel" style="width:110px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
              </tbody>
              <tfoot class="baut-total" id="lm-table-foot"></tfoot>
            </table>
          </div>
          <div class="table-footer">
            <div class="pagination-info" id="lm-pagination-info">—</div>
            <div class="pagination-btns" id="lm-pagination-btns"></div>
          </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- BAUT LIST FEEDER (RBL)                                         -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">
              <i class="bi bi-file-earmark-check-fill"></i>
              BAUT List Feeder
              <span class="card-count" id="fd-count-badge">—</span>
            </div>
          </div>
          <div class="filter-bar">
            <input type="text" class="filter-input" id="fd-f-cluster"      placeholder="🔍 Filter Cluster ID..."   oninput="applyFdFilters()">
            <input type="text" class="filter-input" id="fd-f-cluster-name" placeholder="🔍 Filter Cluster Name..." oninput="applyFdFilters()">
            <input type="text" class="filter-input" id="fd-f-vendor"       placeholder="🔍 Filter Vendor..."       oninput="applyFdFilters()">
            <input type="text" class="filter-input" id="fd-f-creator"      placeholder="🔍 Filter Create By..."    oninput="applyFdFilters()">
            <button class="btn-filter-reset" onclick="resetFdFilters()">
              <i class="bi bi-x-circle"></i> Reset
            </button>
          </div>
          <div class="table-wrap">
            <table id="fd-baut-table">
              <thead>
                <tr>
                  <th class="sortable" data-col="0" onclick="sortFdTable(0)">No <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="1" onclick="sortFdTable(1)">Cluster ID <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="2" onclick="sortFdTable(2)">Cluster Name <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="3" onclick="sortFdTable(3)">Vendor <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="4" onclick="sortFdTable(4)">No. BAUT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="5" onclick="sortFdTable(5)">Created <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="6" onclick="sortFdTable(6)">Create By <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="7" onclick="sortFdTable(7)">Total Core Used <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="8" onclick="sortFdTable(8)">Total HP <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                </tr>
              </thead>
              <tbody id="fd-table-body">
                <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:130px"></div></td><td><div class="skel" style="width:60px"></div></td><td><div class="skel" style="width:120px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:50px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
                <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:120px"></div></td><td><div class="skel" style="width:50px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:80px"></div></td><td><div class="skel" style="width:80px"></div></td><td><div class="skel" style="width:50px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
                <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:110px"></div></td><td><div class="skel" style="width:140px"></div></td><td><div class="skel" style="width:55px"></div></td><td><div class="skel" style="width:110px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:50px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
              </tbody>
              <tfoot class="baut-total" id="fd-table-foot"></tfoot>
            </table>
          </div>
          <div class="table-footer">
            <div class="pagination-info" id="fd-pagination-info">—</div>
            <div class="pagination-btns" id="fd-pagination-btns"></div>
          </div>
        </div>

        <?php else: ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- BAUT LIST B2S (single table, existing behaviour)               -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">
              <i class="bi bi-file-earmark-check-fill"></i>
              BAUT List
              <span class="card-count" id="count-badge">—</span>
            </div>
          </div>
          <div class="filter-bar">
            <input type="text" class="filter-input" id="f-cluster"      placeholder="🔍 Filter Cluster ID..."   oninput="applyFilters()">
            <input type="text" class="filter-input" id="f-cluster-name" placeholder="🔍 Filter Cluster Name..." oninput="applyFilters()">
            <input type="text" class="filter-input" id="f-vendor"       placeholder="🔍 Filter Vendor..."       oninput="applyFilters()">
            <input type="text" class="filter-input" id="f-creator"      placeholder="🔍 Filter Create By..."    oninput="applyFilters()">
            <button class="btn-filter-reset" onclick="resetFilters()">
              <i class="bi bi-x-circle"></i> Reset
            </button>
          </div>
          <div class="table-wrap">
            <table id="baut-table">
              <thead>
                <tr>
                  <th class="sortable" data-col="0" onclick="sortTable(0)">No <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="1" onclick="sortTable(1)">Cluster ID <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="2" onclick="sortTable(2)">Cluster Name <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="3" onclick="sortTable(3)">Vendor <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="4" onclick="sortTable(4)">No. BAUT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="5" onclick="sortTable(5)">Created <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="6" onclick="sortTable(6)">Create By <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="7" onclick="sortTable(7)">Lines <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="8" onclick="sortTable(8)">FAT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                  <th class="sortable" data-col="9" onclick="sortTable(9)">HP <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
                </tr>
              </thead>
              <tbody id="table-body">
                <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:130px"></div></td><td><div class="skel" style="width:60px"></div></td><td><div class="skel" style="width:200px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
                <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:120px"></div></td><td><div class="skel" style="width:50px"></div></td><td><div class="skel" style="width:180px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:80px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
                <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:110px"></div></td><td><div class="skel" style="width:140px"></div></td><td><div class="skel" style="width:55px"></div></td><td><div class="skel" style="width:190px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
              </tbody>
            </table>
          </div>
          <div class="table-footer">
            <div class="pagination-info" id="pagination-info">—</div>
            <div class="pagination-btns" id="pagination-btns"></div>
          </div>
        </div>

        <?php endif; ?>
      </div>

    </main>
  </div>

  <script>
    // ── CURRENT YEAR
    const CURRENT_YEAR = new Date().getFullYear().toString();

    // ── SESSION
    if (!sessionStorage.getItem('tab_active')) {
      window.location.href = '../../login.php';
    }
    const INACTIVE_MS = 15 * 60 * 1000;
    let inactiveTimer;
    function resetTimer() {
      clearTimeout(inactiveTimer);
      inactiveTimer = setTimeout(() => showSessionExpired('Session expired due to 15 minutes of inactivity.'), INACTIVE_MS);
    }
    function doLogout() {
      sessionStorage.removeItem('tab_active');
      fetch('../logout.php', { method: 'POST', keepalive: true });
      window.location.href = '../../login.php';
    }
    function showSessionExpired(msg) {
      const ov = document.createElement('div');
      ov.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.7);display:flex;align-items:center;justify-content:center;padding:20px;animation:fadeIn .2s;';
      ov.innerHTML = `<div style="background:#fff;border-radius:16px;padding:36px 32px;max-width:360px;width:100%;text-align:center;box-shadow:0 24px 64px rgba(0,0,0,.3);">
        <div style="width:52px;height:52px;background:#fdf2f2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;">
          <i class="bi bi-shield-lock-fill" style="font-size:24px;color:#e05252;"></i>
        </div>
        <p style="font-size:16px;font-weight:700;color:#1a2535;margin-bottom:8px;">Sesi Berakhir</p>
        <p style="font-size:13px;color:#7a8fa6;margin-bottom:24px;">${msg}</p>
        <button onclick="window.location.href='../../login.php'"
          style="width:100%;padding:12px;background:#2F4F6F;border:none;border-radius:9px;color:#fff;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;">
          Login Again
        </button>
      </div>`;
      document.body.appendChild(ov);
      doLogout();
    }
    ['mousemove','mousedown','keydown','scroll','touchstart','click'].forEach(e => {
      document.addEventListener(e, resetTimer, { passive: true });
    });
    resetTimer();
    window.addEventListener('pageshow', () => {
      const last = parseInt(sessionStorage.getItem('last_active') || '0');
      if (last > 0 && (Date.now() - last) > INACTIVE_MS) showSessionExpired('Session expired due to prolonged browser inactivity.');
    });
    window.addEventListener('beforeunload', () => {
      sessionStorage.removeItem('tab_active');
      navigator.sendBeacon('../logout.php');
    });

    // ── PANEL SWITCH
    const PANELS = { 'summary': 'Summary', 'baut-list': 'BAUT List' };
    function switchPanel(id) {
      document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
      document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
      document.getElementById('panel-' + id).classList.add('active');
      document.getElementById('nav-' + id).classList.add('active');
      document.getElementById('topbar-title').textContent = PANELS[id];
      if (id === 'summary') { 
        const isRBL = <?= $is_rbl ? 'true' : 'false' ?>;
        if (isRBL) { loadLmPivot(); loadLmDetail(); loadFdPivot(); loadFdDetail(); }
        else { loadSummary(); loadDetail(); }
      }
      if (id === 'baut-list' && lmAllData.length === 0 && fdAllData.length === 0 && allData.length === 0) loadBautList();
    }
    document.getElementById('nav-summary').classList.add('active');

    // ══════════════════════════════════════════════════════════════════════
    // BAUT LIST — DATA, RENDER, SORT, FILTER
    // ══════════════════════════════════════════════════════════════════════
    const PAGE_SIZE = 20;

    function vendorBadge(v) {
      if (!v) return '<span class="badge badge-def">—</span>';
      const key = v.toUpperCase();
      if (key === 'ADMIN') return `<span class="badge badge-admin">${escHtml(v)}</span>`;
      const map = { FH: 'fh', YOFC: 'yofc', ZTE: 'zte', MKN: 'mkn' };
      const cls = map[key] || 'def';
      return `<span class="badge badge-${cls}">${escHtml(v)}</span>`;
    }

    function buildPagination(containerId, currentPage, totalPages, gofn) {
      const btns = document.getElementById(containerId);
      if (totalPages <= 1) { btns.innerHTML = ''; return; }
      let html = `<button class="pg-btn" onclick="${gofn}(${currentPage-1})" ${currentPage===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;
      for (let p = 1; p <= totalPages; p++) {
        if (p===1||p===totalPages||Math.abs(p-currentPage)<=1) {
          html += `<button class="pg-btn ${p===currentPage?'active':''}" onclick="${gofn}(${p})">${p}</button>`;
        } else if (Math.abs(p-currentPage)===2) {
          html += `<button class="pg-btn" disabled style="border:none;background:none;cursor:default;color:var(--muted)">…</button>`;
        }
      }
      html += `<button class="pg-btn" onclick="${gofn}(${currentPage+1})" ${currentPage===totalPages?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;
      btns.innerHTML = html;
    }

    // ── B2S (non-RBL) single-table behaviour ──────────────────────────────
    let allData = [], filteredData = [], sortCol = -1, sortDir = 'asc', currentPage = 1;

    async function loadBautList() {
      const isRBL = <?= $is_rbl ? 'true' : 'false' ?>;
      if (isRBL) {
        loadLmBautList();
        loadFdBautList();
        return;
      }
      try {
        const res  = await fetch('../../API/admin/get_baut_list.php');
        const json = await res.json();
        if (!json.success) { showTableError(json.message); return; }
        allData = json.data; filteredData = [...allData];
        renderTable();
      } catch(e) { showTableError('Failed to connect to server.'); }
    }

    function renderTable() {
      const tbody = document.getElementById('table-body');
      const total = filteredData.length;
      const start = (currentPage - 1) * PAGE_SIZE;
      const end   = Math.min(start + PAGE_SIZE, total);
      const rows  = filteredData.slice(start, end);
      document.getElementById('count-badge').textContent = total;
      document.getElementById('pagination-info').textContent =
        total === 0 ? 'No data' : `Showing ${start + 1}–${end} of ${total} entries`;
      if (rows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-inbox"></i>No matching data found</td></tr>`;
        buildPagination('pagination-btns', currentPage, 0, 'goPage'); return;
      }
      tbody.innerHTML = rows.map(r => `<tr>
        <td>${r._no || '-'}</td>
        <td><strong>${escHtml(r.cluster_id || '-')}</strong></td>
        <td>${escHtml(r.cluster_name || '-')}</td>
        <td>${vendorBadge(r.vendor)}</td>
        <td>${escHtml(r.no_baut || '-')}</td>
        <td>${r.created ? new Date(r.created).toLocaleDateString('en-GB') : '-'}</td>
        <td>${escHtml(r.create_by || '-')}</td>
        <td style="text-align:right">${r.total_lines || 0}</td>
        <td style="text-align:right">${r.total_fat || 0}</td>
        <td style="text-align:right">${r.total_hp || 0}</td>
      </tr>`).join('');
      buildPagination('pagination-btns', currentPage, Math.ceil(total / PAGE_SIZE), 'goPage');
    }

    function goPage(p) {
      const totalPages = Math.ceil(filteredData.length / PAGE_SIZE);
      if (p < 1 || p > totalPages) return;
      currentPage = p; renderTable();
    }

    function showTableError(msg) {
      document.getElementById('table-body').innerHTML =
        `<tr><td colspan="10" class="no-data"><i class="bi bi-exclamation-triangle"></i>${escHtml(msg)}</td></tr>`;
    }

    function applyFilters() {
      const c  = (document.getElementById('f-cluster')?.value      || '').toLowerCase();
      const cn = (document.getElementById('f-cluster-name')?.value || '').toLowerCase();
      const v  = (document.getElementById('f-vendor')?.value       || '').toLowerCase();
      const cr = (document.getElementById('f-creator')?.value      || '').toLowerCase();
      filteredData = allData.filter(r =>
        (!c  || (r.cluster_id   || '').toLowerCase().includes(c))  &&
        (!cn || (r.cluster_name || '').toLowerCase().includes(cn)) &&
        (!v  || (r.vendor       || '').toLowerCase().includes(v))  &&
        (!cr || (r.create_by    || '').toLowerCase().includes(cr))
      );
      currentPage = 1; renderTable();
    }

    function resetFilters() {
      ['f-cluster','f-cluster-name','f-vendor','f-creator'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
      });
      filteredData = [...allData]; currentPage = 1; renderTable();
    }

    function sortTable(col) {
      if (sortCol === col) sortDir = sortDir === 'asc' ? 'desc' : 'asc';
      else { sortCol = col; sortDir = 'asc'; }
      document.querySelectorAll('#baut-table th').forEach((th, i) => {
        th.classList.remove('sort-asc','sort-desc');
        if (i === col) th.classList.add('sort-' + sortDir);
      });
      const keys = ['_no','cluster_id','cluster_name','vendor','no_baut','created','create_by','total_lines','total_fat','total_hp'];
      filteredData.sort((a, b) => {
        const va = a[keys[col]] ?? ''; const vb = b[keys[col]] ?? '';
        const cmp = isNaN(va)||isNaN(vb) ? String(va).localeCompare(String(vb)) : Number(va)-Number(vb);
        return sortDir === 'asc' ? cmp : -cmp;
      });
      currentPage = 1; renderTable();
    }

    // ── RBL LM table ─────────────────────────────────────────────────────
    let lmAllData = [], lmFiltered = [], lmSortCol = -1, lmSortDir = 'asc', lmPage = 1;

    async function loadLmBautList() {
      document.getElementById('lm-table-body').innerHTML =
        `<tr><td colspan="10" class="no-data"><i class="bi bi-hourglass-split"></i> Loading...</td></tr>`;
      try {
        const res  = await fetch('../../API/admin/get_baut_list_lm_rbl.php');
        const json = await res.json();
        if (!json.success) {
          document.getElementById('lm-table-body').innerHTML =
            `<tr><td colspan="10" class="no-data"><i class="bi bi-exclamation-triangle"></i>${escHtml(json.message)}</td></tr>`;
          return;
        }
        lmAllData = json.data; lmFiltered = [...lmAllData]; lmPage = 1;
        renderLmTable();
      } catch(e) {
        document.getElementById('lm-table-body').innerHTML =
          `<tr><td colspan="10" class="no-data"><i class="bi bi-exclamation-triangle"></i>Failed to connect to server.</td></tr>`;
      }
    }

    function renderLmTable() {
      const tbody = document.getElementById('lm-table-body');
      const tfoot = document.getElementById('lm-table-foot');
      const total = lmFiltered.length;
      const start = (lmPage - 1) * PAGE_SIZE;
      const end   = Math.min(start + PAGE_SIZE, total);
      const rows  = lmFiltered.slice(start, end);
      document.getElementById('lm-count-badge').textContent = total;
      document.getElementById('lm-pagination-info').textContent =
        total === 0 ? 'No data' : `Showing ${start + 1}–${end} of ${total} entries`;
      if (rows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-inbox"></i>No matching data found</td></tr>`;
        if (tfoot) tfoot.innerHTML = '';
        buildPagination('lm-pagination-btns', lmPage, 0, 'goLmPage'); return;
      }
      tbody.innerHTML = rows.map(r => `<tr>
        <td>${r.no || '-'}</td>
        <td><strong>${escHtml(r.cluster_id || '-')}</strong></td>
        <td>${escHtml(r.cluster_name || '-')}</td>
        <td>${vendorBadge(r.vendor)}</td>
        <td>${escHtml(r.no_baut || '-')}</td>
        <td>${r.created ? new Date(r.created).toLocaleDateString('en-GB') : '-'}</td>
        <td>${escHtml(r.create_by || '-')}</td>
        <td style="text-align:center">${r.total_lines || 0}</td>
        <td style="text-align:center">${r.total_fat   || 0}</td>
        <td style="text-align:center">${r.total_hp    || 0}</td>
      </tr>`).join('');
      // Footer: total semua data (bukan hanya halaman ini)
      if (tfoot) {
        const sumLines = lmFiltered.reduce((s, r) => s + (Number(r.total_lines) || 0), 0);
        const sumFat   = lmFiltered.reduce((s, r) => s + (Number(r.total_fat)   || 0), 0);
        const sumHp    = lmFiltered.reduce((s, r) => s + (Number(r.total_hp)    || 0), 0);
        tfoot.innerHTML = `<tr>
          <td colspan="7">Total (${total.toLocaleString('en-US')} entries)</td>
          <td>${sumLines.toLocaleString('en-US')}</td>
          <td>${sumFat.toLocaleString('en-US')}</td>
          <td>${sumHp.toLocaleString('en-US')}</td>
        </tr>`;
      }
      buildPagination('lm-pagination-btns', lmPage, Math.ceil(total / PAGE_SIZE), 'goLmPage');
    }

    function goLmPage(p) {
      const totalPages = Math.ceil(lmFiltered.length / PAGE_SIZE);
      if (p < 1 || p > totalPages) return;
      lmPage = p; renderLmTable();
    }

    function applyLmFilters() {
      const c  = (document.getElementById('lm-f-cluster')?.value      || '').toLowerCase();
      const cn = (document.getElementById('lm-f-cluster-name')?.value || '').toLowerCase();
      const v  = (document.getElementById('lm-f-vendor')?.value       || '').toLowerCase();
      const cr = (document.getElementById('lm-f-creator')?.value      || '').toLowerCase();
      lmFiltered = lmAllData.filter(r =>
        (!c  || (r.cluster_id   || '').toLowerCase().includes(c))  &&
        (!cn || (r.cluster_name || '').toLowerCase().includes(cn)) &&
        (!v  || (r.vendor       || '').toLowerCase().includes(v))  &&
        (!cr || (r.create_by    || '').toLowerCase().includes(cr))
      );
      lmPage = 1; renderLmTable();
    }

    function resetLmFilters() {
      ['lm-f-cluster','lm-f-cluster-name','lm-f-vendor','lm-f-creator'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
      });
      lmFiltered = [...lmAllData]; lmPage = 1; renderLmTable();
    }

    function sortLmTable(col) {
      if (lmSortCol === col) lmSortDir = lmSortDir === 'asc' ? 'desc' : 'asc';
      else { lmSortCol = col; lmSortDir = 'asc'; }
      document.querySelectorAll('#lm-baut-table th').forEach((th, i) => {
        th.classList.remove('sort-asc','sort-desc');
        if (i === col) th.classList.add('sort-' + lmSortDir);
      });
      const keys = ['no','cluster_id','cluster_name','vendor','no_baut','created','create_by','total_lines','total_fat','total_hp'];
      lmFiltered.sort((a, b) => {
        const va = a[keys[col]] ?? ''; const vb = b[keys[col]] ?? '';
        const cmp = isNaN(va)||isNaN(vb) ? String(va).localeCompare(String(vb)) : Number(va)-Number(vb);
        return lmSortDir === 'asc' ? cmp : -cmp;
      });
      lmPage = 1; renderLmTable();
    }

    // ── RBL FD table ─────────────────────────────────────────────────────
    let fdAllData = [], fdFiltered = [], fdSortCol = -1, fdSortDir = 'asc', fdPage = 1;

    async function loadFdBautList() {
      document.getElementById('fd-table-body').innerHTML =
        `<tr><td colspan="9" class="no-data"><i class="bi bi-hourglass-split"></i> Loading...</td></tr>`;
      try {
        const res  = await fetch('../../API/admin/get_baut_list_fd_rbl.php');
        const json = await res.json();
        if (!json.success) {
          document.getElementById('fd-table-body').innerHTML =
            `<tr><td colspan="9" class="no-data"><i class="bi bi-exclamation-triangle"></i>${escHtml(json.message)}</td></tr>`;
          return;
        }
        fdAllData = json.data; fdFiltered = [...fdAllData]; fdPage = 1;
        renderFdTable();
      } catch(e) {
        document.getElementById('fd-table-body').innerHTML =
          `<tr><td colspan="9" class="no-data"><i class="bi bi-exclamation-triangle"></i>Failed to connect to server.</td></tr>`;
      }
    }

    function renderFdTable() {
      const tbody = document.getElementById('fd-table-body');
      const tfoot = document.getElementById('fd-table-foot');
      const total = fdFiltered.length;
      const start = (fdPage - 1) * PAGE_SIZE;
      const end   = Math.min(start + PAGE_SIZE, total);
      const rows  = fdFiltered.slice(start, end);
      document.getElementById('fd-count-badge').textContent = total;
      document.getElementById('fd-pagination-info').textContent =
        total === 0 ? 'No data' : `Showing ${start + 1}–${end} of ${total} entries`;
      if (rows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="9" class="no-data"><i class="bi bi-inbox"></i>No matching data found</td></tr>`;
        if (tfoot) tfoot.innerHTML = '';
        buildPagination('fd-pagination-btns', fdPage, 0, 'goFdPage'); return;
      }
      tbody.innerHTML = rows.map(r => `<tr>
        <td>${r.no || '-'}</td>
        <td><strong>${escHtml(r.cluster_id || '-')}</strong></td>
        <td>${escHtml(r.cluster_name || '-')}</td>
        <td>${vendorBadge(r.vendor)}</td>
        <td>${escHtml(r.no_baut || '-')}</td>
        <td>${r.created ? new Date(r.created).toLocaleDateString('en-GB') : '-'}</td>
        <td>${escHtml(r.create_by || '-')}</td>
        <td style="text-align:center">${r.total_core_used || 0}</td>
        <td style="text-align:center">${r.total_hp        || 0}</td>
      </tr>`).join('');
      // Footer: total semua data (bukan hanya halaman ini)
      if (tfoot) {
        const sumCore = fdFiltered.reduce((s, r) => s + (Number(r.total_core_used) || 0), 0);
        const sumHp   = fdFiltered.reduce((s, r) => s + (Number(r.total_hp)        || 0), 0);
        tfoot.innerHTML = `<tr>
          <td colspan="7">Total (${total.toLocaleString('en-US')} entries)</td>
          <td>${sumCore.toLocaleString('en-US')}</td>
          <td>${sumHp.toLocaleString('en-US')}</td>
        </tr>`;
      }
      buildPagination('fd-pagination-btns', fdPage, Math.ceil(total / PAGE_SIZE), 'goFdPage');
    }

    function goFdPage(p) {
      const totalPages = Math.ceil(fdFiltered.length / PAGE_SIZE);
      if (p < 1 || p > totalPages) return;
      fdPage = p; renderFdTable();
    }

    function applyFdFilters() {
      const c  = (document.getElementById('fd-f-cluster')?.value      || '').toLowerCase();
      const cn = (document.getElementById('fd-f-cluster-name')?.value || '').toLowerCase();
      const v  = (document.getElementById('fd-f-vendor')?.value       || '').toLowerCase();
      const cr = (document.getElementById('fd-f-creator')?.value      || '').toLowerCase();
      fdFiltered = fdAllData.filter(r =>
        (!c  || (r.cluster_id   || '').toLowerCase().includes(c))  &&
        (!cn || (r.cluster_name || '').toLowerCase().includes(cn)) &&
        (!v  || (r.vendor       || '').toLowerCase().includes(v))  &&
        (!cr || (r.create_by    || '').toLowerCase().includes(cr))
      );
      fdPage = 1; renderFdTable();
    }

    function resetFdFilters() {
      ['fd-f-cluster','fd-f-cluster-name','fd-f-vendor','fd-f-creator'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
      });
      fdFiltered = [...fdAllData]; fdPage = 1; renderFdTable();
    }

    function sortFdTable(col) {
      if (fdSortCol === col) fdSortDir = fdSortDir === 'asc' ? 'desc' : 'asc';
      else { fdSortCol = col; fdSortDir = 'asc'; }
      document.querySelectorAll('#fd-baut-table th').forEach((th, i) => {
        th.classList.remove('sort-asc','sort-desc');
        if (i === col) th.classList.add('sort-' + fdSortDir);
      });
      const keys = ['no','cluster_id','cluster_name','vendor','no_baut','created','create_by','total_core_used','total_hp'];
      fdFiltered.sort((a, b) => {
        const va = a[keys[col]] ?? ''; const vb = b[keys[col]] ?? '';
        const cmp = isNaN(va)||isNaN(vb) ? String(va).localeCompare(String(vb)) : Number(va)-Number(vb);
        return fdSortDir === 'asc' ? cmp : -cmp;
      });
      fdPage = 1; renderFdTable();
    }

    // ── SUMMARY PIVOT ──
    function fmtNum(n) {
      return n > 0 ? n.toLocaleString('en-US') : '—';
    }

    async function loadSummary() {
      const container = document.getElementById('summary-pivot-container');
      container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-hourglass-split"></i></div><div class="empty-title">Loading data...</div></div>`;
      try {
        const yearFilter = document.getElementById('pivot-year').value;
        const url = '../../API/admin/get_summary.php' + (yearFilter ? '?year=' + encodeURIComponent(yearFilter) : '');
        const res = await fetch(url);
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const json = await res.json();
        if (!json.success) {
          container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-circle"></i></div><div class="empty-title">Error</div><div class="empty-sub">${escHtml(json.message || 'Unable to fetch data.')}</div></div>`;
          return;
        }
        populatePivotYearDropdown(json.availableYears || [], json.selectedYear || '');
        renderSummaryPivot(json);
      } catch(e) {
        container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-triangle"></i></div><div class="empty-title">Connection Error</div><div class="empty-sub">Failed to connect to server. (${escHtml(e.message)})</div></div>`;
      }
    }

    function populatePivotYearDropdown(years, selected) {
      const select = document.getElementById('pivot-year');
      const currentVal = select.value || selected;
      select.innerHTML = '<option value="">All Years</option>';
      years.forEach(y => {
        const opt = document.createElement('option');
        opt.value = y;
        opt.textContent = y;
        select.appendChild(opt);
      });
      select.value = currentVal;
    }

    function populateDetailYearDropdown(years, selected) {
      const select = document.getElementById('detail-year');
      const currentVal = select.value || selected;
      select.innerHTML = '<option value="">All Years</option>';
      years.forEach(y => {
        const opt = document.createElement('option');
        opt.value = y;
        opt.textContent = y;
        select.appendChild(opt);
      });
      select.value = currentVal;
    }

    // ── RBL FUNCTIONS ──
    function populateRblYearDropdown(selectId, years, selected) {
      const select = document.getElementById(selectId);
      if (!select) return;
      const currentVal = select.value || selected;
      select.innerHTML = '<option value="">All Years</option>';
      years.forEach(y => {
        const opt = document.createElement('option');
        opt.value = y;
        opt.textContent = y;
        select.appendChild(opt);
      });
      select.value = currentVal;
    }

    function populateVendorDropdown(selectId, vendors, selected) {
      const select = document.getElementById(selectId);
      if (!select) return;
      const currentVal = select.value || selected;
      select.innerHTML = '<option value="">All Vendors</option>';
      vendors.forEach(v => {
        const opt = document.createElement('option');
        opt.value = v;
        opt.textContent = v;
        select.appendChild(opt);
      });
      select.value = currentVal;
    }

    async function loadLmPivot() {
      const container = document.getElementById('lm-pivot-container');
      container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-hourglass-split"></i></div><div class="empty-title">Loading data...</div></div>`;
      try {
        const yearFilter = document.getElementById('lm-pivot-year').value;
        const url = '../../API/admin/get_summary_rbl.php' + (yearFilter ? '?year=' + encodeURIComponent(yearFilter) + '&type=lm' : '?type=lm');
        const res = await fetch(url);
        const json = await res.json();
        if (!json.success) {
          container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-circle"></i></div><div class="empty-title">Error</div><div class="empty-sub">${escHtml(json.message || 'Unable to fetch data.')}</div></div>`;
          return;
        }
        populateRblYearDropdown('lm-pivot-year', json.availableYears || [], json.selectedYear || '');
        document.getElementById('lm-pivot-grand-total').textContent = json.grandTotal.toLocaleString('en-US') + ' Total';
        renderPivotTable(container, json);
      } catch(e) {
        container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-triangle"></i></div><div class="empty-title">Connection Error</div><div class="empty-sub">${escHtml(e.message)}</div></div>`;
      }
    }

    async function loadFdPivot() {
      const container = document.getElementById('fd-pivot-container');
      container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-hourglass-split"></i></div><div class="empty-title">Loading data...</div></div>`;
      try {
        const yearFilter = document.getElementById('fd-pivot-year').value;
        const url = '../../API/admin/get_summary_rbl.php' + (yearFilter ? '?year=' + encodeURIComponent(yearFilter) + '&type=fd' : '?type=fd');
        const res = await fetch(url);
        const json = await res.json();
        if (!json.success) {
          container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-circle"></i></div><div class="empty-title">Error</div><div class="empty-sub">${escHtml(json.message || 'Unable to fetch data.')}</div></div>`;
          return;
        }
        populateRblYearDropdown('fd-pivot-year', json.availableYears || [], json.selectedYear || '');
        document.getElementById('fd-pivot-grand-total').textContent = json.grandTotal.toLocaleString('en-US') + ' Total';
        renderPivotTable(container, json);
      } catch(e) {
        container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-triangle"></i></div><div class="empty-title">Connection Error</div><div class="empty-sub">${escHtml(e.message)}</div></div>`;
      }
    }

    function renderPivotTable(container, data) {
      const columns = data.columns || [];
      const pivot = data.pivot || {};
      const rowTotals = data.rowTotals || {};
      const colTotals = data.colTotals || {};
      const grandTotal = data.grandTotal || 0;
      const statusOrder = data.statusOrder || ['BAUT Complete', 'Ready for BAUT', 'Requirements Incomplete'];
      const statusClass = {
        'BAUT Complete': 'status-complete',
        'Ready for BAUT': 'status-ready',
        'Requirements Incomplete': 'status-incomplete'
      };

      if (columns.length === 0) {
        container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-inbox"></i></div><div class="empty-title">No Data</div></div>`;
        return;
      }

      let html = `<table class="pivot-table">
        <colgroup>
          <col style="width:220px">`;
      columns.forEach(() => { html += `<col>`; });
      html += `<col style="width:90px"></colgroup>`;

      html += `<thead><tr>
        <th class="col-status">Status</th>`;
      columns.forEach(col => { html += `<th class="col-vendor">${escHtml(col)}</th>`; });
      html += `<th class="col-total" style="background:#e8f0fe;">Total</th>
      </tr></thead><tbody>`;

      statusOrder.forEach(status => {
        const rowData = pivot[status] || {};
        const total = rowTotals[status] || 0;
        const cls = statusClass[status] || '';
        html += `<tr>
          <td class="col-status ${cls}"><span class="status-badge">${escHtml(status)}</span></td>`;
        columns.forEach(col => {
          const val = rowData[col] || 0;
          html += `<td class="col-vendor val-cell ${cls}">${fmtNum(val)}</td>`;
        });
        html += `<td class="col-total val-cell row-total">${fmtNum(total)}</td>
        </tr>`;
      });

      html += `</tbody><tfoot><tr>
        <td class="col-status" style="background:#e8f0fe;font-weight:700;">Total</td>`;
      columns.forEach(col => { html += `<td class="col-vendor val-cell grand-total">${fmtNum(colTotals[col] || 0)}</td>`; });
      html += `<td class="col-total val-cell grand-total">${grandTotal.toLocaleString('en-US')}</td>
      </tr></tfoot></table>`;

      container.innerHTML = html;
    }

    // LM Detail
    let lmDetailData = [];
    let lmDetailDataFull = [];
    let lmDetailCurrentPage = 1;
    const LM_DETAIL_PAGE_SIZE = 20;

    function applyLmDetailClientFilter() {
      const cid = (document.getElementById('lm-detail-cluster-id')?.value || '').toLowerCase();
      if (!cid) {
        lmDetailData = [...lmDetailDataFull];
      } else {
        lmDetailData = lmDetailDataFull.filter(r => (r.cluster_id || '').toLowerCase().includes(cid));
      }
      lmDetailCurrentPage = 1;
      renderLmDetailTable();
    }

    async function loadLmDetail() {
      const tbody = document.getElementById('lm-detail-table-body');
      tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-hourglass-split"></i> Loading...</td></tr>`;
      try {
        const yearFilter = document.getElementById('lm-detail-year').value;
        const statusFilter = document.getElementById('lm-detail-status').value;
        const vendorFilter = document.getElementById('lm-detail-vendor').value;
        let url = '../../API/admin/get_summary_detail_rbl.php?type=lm';
        if (yearFilter) url += '&year=' + encodeURIComponent(yearFilter);
        if (statusFilter) url += '&status=' + encodeURIComponent(statusFilter);
        if (vendorFilter) url += '&vendor=' + encodeURIComponent(vendorFilter);
        const res = await fetch(url);
        const json = await res.json();
        if (!json.success) {
          tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-exclamation-circle"></i>${escHtml(json.message)}</td></tr>`;
          return;
        }
        populateRblYearDropdown('lm-detail-year', json.availableYears || [], json.selectedYear || '');
        populateVendorDropdown('lm-detail-vendor', json.availableVendors || [], json.selectedVendor || '');
        lmDetailDataFull = json.data || [];
        applyLmDetailClientFilter();
      } catch(e) {
        tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-exclamation-triangle"></i>Error: ${escHtml(e.message)}</td></tr>`;
      }
    }

    function renderLmDetailTable() {
      const tbody = document.getElementById('lm-detail-table-body');
      const total = lmDetailData.length;
      const start = (lmDetailCurrentPage - 1) * LM_DETAIL_PAGE_SIZE;
      const end = Math.min(start + LM_DETAIL_PAGE_SIZE, total);
      const rows = lmDetailData.slice(start, end);
      document.getElementById('lm-detail-count').textContent = total.toLocaleString('en-US');
      document.getElementById('lm-detail-pagination-info').textContent = total === 0 ? 'No data' : `Showing ${start + 1}–${end} of ${total}`;
      const totalPages = Math.ceil(total / LM_DETAIL_PAGE_SIZE);

      if (rows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-inbox"></i>No data</td></tr>`;
        renderLmDetailPagination(0); return;
      }

      const statusClass = { 'BAUT Complete': 'status-complete', 'Ready for BAUT': 'status-ready', 'Requirements Incomplete': 'status-incomplete' };
      tbody.innerHTML = rows.map(r => {
        const cls = statusClass[r.status] || '';
        const vendor = r.contractor || r.contractor_lm || '—';
        const be_fd = r.be_fd || r.status_be_fd || '—';
        const be_lm = r.be_lm || r.status_be_lm || '—';
        const genStatus = r.general_status_lm_and_feeder || r.general_status_lm_feeder || '—';
        const strand_lm = r.strand_lm || '—';
        const strand_fd = r.strand_fd || '—';
        const abd = r.abd_feeder || r.status_abd_feeder || '—';
        return `<tr>
          <td><strong>${escHtml(r.cluster_id || '—')}</strong></td>
          <td>${escHtml(r.cluster_name || '—')}</td>
          <td>${escHtml(r.pid_lm || '—')}</td>
          <td>${escHtml(r.pid_feeder || '—')}</td>
          <td>${escHtml(r.fdt_id || '—')}</td>
          <td>${escHtml(r.city || '—')}</td>
          <td>${escHtml(vendor)}</td>
          <td>${escHtml(be_lm)}</td>
          <td>${escHtml(be_fd)}</td>
          <td>${escHtml(genStatus)}</td>
          <td>${escHtml(strand_lm)}</td>
          <td>${escHtml(strand_fd)}</td>
          <td>${escHtml(abd)}</td>
          <td><span class="status-badge ${cls}">${escHtml(r.status || '—')}</span></td>
        </tr>`;
      }).join('');
      renderLmDetailPagination(totalPages);
    }

    function renderLmDetailPagination(totalPages) {
      const btns = document.getElementById('lm-detail-pagination-btns');
      if (totalPages <= 1) { btns.innerHTML = ''; return; }
      let html = `<button class="pg-btn" onclick="goLmDetailPage(${lmDetailCurrentPage-1})" ${lmDetailCurrentPage===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;
      for (let p = 1; p <= totalPages; p++) {
        if (p===1||p===totalPages||Math.abs(p-lmDetailCurrentPage)<=1) {
          html += `<button class="pg-btn ${p===lmDetailCurrentPage?'active':''}" onclick="goLmDetailPage(${p})">${p}</button>`;
        }
      }
      html += `<button class="pg-btn" onclick="goLmDetailPage(${lmDetailCurrentPage+1})" ${lmDetailCurrentPage===totalPages?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;
      btns.innerHTML = html;
    }

    function goLmDetailPage(p) {
      if (p < 1 || p > Math.ceil(lmDetailData.length/LM_DETAIL_PAGE_SIZE)) return;
      lmDetailCurrentPage = p;
      renderLmDetailTable();
    }

    // FD Detail
    let fdDetailData = [];
    let fdDetailDataFull = [];
    let fdDetailCurrentPage = 1;
    const FD_DETAIL_PAGE_SIZE = 20;

    function applyFdDetailClientFilter() {
      const cid = (document.getElementById('fd-detail-cluster-id')?.value || '').toLowerCase();
      if (!cid) {
        fdDetailData = [...fdDetailDataFull];
      } else {
        fdDetailData = fdDetailDataFull.filter(r => (r.cluster_id || '').toLowerCase().includes(cid));
      }
      fdDetailCurrentPage = 1;
      renderFdDetailTable();
    }

    async function loadFdDetail() {
      const tbody = document.getElementById('fd-detail-table-body');
      tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-hourglass-split"></i> Loading...</td></tr>`;
      try {
        const yearFilter = document.getElementById('fd-detail-year').value;
        const statusFilter = document.getElementById('fd-detail-status').value;
        const vendorFilter = document.getElementById('fd-detail-vendor').value;
        let url = '../../API/admin/get_summary_detail_rbl.php?type=fd';
        if (yearFilter) url += '&year=' + encodeURIComponent(yearFilter);
        if (statusFilter) url += '&status=' + encodeURIComponent(statusFilter);
        if (vendorFilter) url += '&vendor=' + encodeURIComponent(vendorFilter);
        const res = await fetch(url);
        const json = await res.json();
        if (!json.success) {
          tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-exclamation-circle"></i>${escHtml(json.message)}</td></tr>`;
          return;
        }
        populateRblYearDropdown('fd-detail-year', json.availableYears || [], json.selectedYear || '');
        populateVendorDropdown('fd-detail-vendor', json.availableVendors || [], json.selectedVendor || '');
        fdDetailDataFull = json.data || [];
        applyFdDetailClientFilter();
      } catch(e) {
        tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-exclamation-triangle"></i>Error: ${escHtml(e.message)}</td></tr>`;
      }
    }

    function renderFdDetailTable() {
      const tbody = document.getElementById('fd-detail-table-body');
      const total = fdDetailData.length;
      const start = (fdDetailCurrentPage - 1) * FD_DETAIL_PAGE_SIZE;
      const end = Math.min(start + FD_DETAIL_PAGE_SIZE, total);
      const rows = fdDetailData.slice(start, end);
      document.getElementById('fd-detail-count').textContent = total.toLocaleString('en-US');
      document.getElementById('fd-detail-pagination-info').textContent = total === 0 ? 'No data' : `Showing ${start + 1}–${end} of ${total}`;
      const totalPages = Math.ceil(total / FD_DETAIL_PAGE_SIZE);

      if (rows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="10" class="no-data"><i class="bi bi-inbox"></i>No data</td></tr>`;
        renderFdDetailPagination(0); return;
      }

      const statusClass = { 'BAUT Complete': 'status-complete', 'Ready for BAUT': 'status-ready', 'Requirements Incomplete': 'status-incomplete' };
      tbody.innerHTML = rows.map(r => {
        const cls = statusClass[r.status] || '';
        const vendor = r.contractor || r.contractor_feeder || '—';
        const be = r.be_fd || r.status_be_fd || '—';
        const genStatus = r.general_status_lm_and_feeder || r.general_status_lm_feeder || '—';
        const strand = r.complete_strand || r.strand_fd || '—';
        const abd = r.abd_feeder || r.status_abd_feeder || '—';
        return `<tr>
          <td><strong>${escHtml(r.cluster_id || '—')}</strong></td>
          <td>${escHtml(r.cluster_name || '—')}</td>
          <td>${escHtml(r.pid_feeder || '—')}</td>
          <td>${escHtml(r.fdt_id || '—')}</td>
          <td>${escHtml(r.city || '—')}</td>
          <td>${escHtml(vendor)}</td>
          <td>${escHtml(be)}</td>
          <td>${escHtml(genStatus)}</td>
          <td>${escHtml(strand)}</td>
          <td>${escHtml(abd)}</td>
          <td><span class="status-badge ${cls}">${escHtml(r.status || '—')}</span></td>
        </tr>`;
      }).join('');
      renderFdDetailPagination(totalPages);
    }

    function renderFdDetailPagination(totalPages) {
      const btns = document.getElementById('fd-detail-pagination-btns');
      if (totalPages <= 1) { btns.innerHTML = ''; return; }
      let html = `<button class="pg-btn" onclick="goFdDetailPage(${fdDetailCurrentPage-1})" ${fdDetailCurrentPage===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;
      for (let p = 1; p <= totalPages; p++) {
        if (p===1||p===totalPages||Math.abs(p-fdDetailCurrentPage)<=1) {
          html += `<button class="pg-btn ${p===fdDetailCurrentPage?'active':''}" onclick="goFdDetailPage(${p})">${p}</button>`;
        }
      }
      html += `<button class="pg-btn" onclick="goFdDetailPage(${fdDetailCurrentPage+1})" ${fdDetailCurrentPage===totalPages?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;
      btns.innerHTML = html;
    }

    function goFdDetailPage(p) {
      if (p < 1 || p > Math.ceil(fdDetailData.length/FD_DETAIL_PAGE_SIZE)) return;
      fdDetailCurrentPage = p;
      renderFdDetailTable();
    }

    function escHtml(str) {
      return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function renderSummaryPivot(data) {
      const container = document.getElementById('summary-pivot-container');
      const columns = data.columns || [];
      const pivot = data.pivot || {};
      const rowTotals = data.rowTotals || {};
      const colTotals = data.colTotals || {};
      const grandTotal = data.grandTotal || 0;
      const statusOrder = data.statusOrder || ['BAUT Complete', 'Ready for BAUT', 'Requirements Incomplete'];
      const statusClass = {
        'BAUT Complete': 'status-complete',
        'Ready for BAUT': 'status-ready',
        'Requirements Incomplete': 'status-incomplete'
      };
                
      document.getElementById('summary-grand-total').textContent = grandTotal.toLocaleString('en-US') + ' Cluster ID';
                
      if (columns.length === 0) {
        container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-inbox"></i></div><div class="empty-title">No Data</div><div class="empty-sub">No project data available.</div></div>`;
        return;
      }

      let html = `<table class="pivot-table">
        <colgroup>
          <col style="width:220px">`;
      columns.forEach(() => { html += `<col>`; });
      html += `<col style="width:90px"></colgroup>`;

      html += `<thead><tr>
          <th class="col-status">Status</th>`;
      columns.forEach(col => {
        html += `<th class="col-vendor">${escHtml(col)}</th>`;
      });
      html += `<th class="col-total" style="background:#e8f0fe;">Total</th></tr>
        </thead>
        <tbody>`;
                
      statusOrder.forEach(status => {
        const rowData = pivot[status] || {};
        const total = rowTotals[status] || 0;
        const cls = statusClass[status] || '';
        html += `<tr>
          <td class="col-status ${cls}"><span class="status-badge">${escHtml(status)}</span></td>`;
        columns.forEach(col => {
          const val = rowData[col] || 0;
          html += `<td class="col-vendor val-cell ${cls}">${fmtNum(val)}</td>`;
        });
        html += `<td class="col-total val-cell row-total">${fmtNum(total)}</td></tr>`;
      });
                
      html += `</tbody>
        <tfoot>
          <tr>
            <td class="col-status" style="background:#e8f0fe;font-weight:700;">Total</td>`;
      columns.forEach(col => {
        const val = colTotals[col] || 0;
        html += `<td class="col-vendor val-cell grand-total">${fmtNum(val)}</td>`;
      });
      html += `<td class="col-total val-cell grand-total">${grandTotal.toLocaleString('en-US')}</td>
          </tr>
        </tfoot>
      </table>`;
                
      container.innerHTML = html;
    }

    // ── DETAIL TABLE ──
    let detailData = [];
    let detailDataFull = []; // store unfiltered data for client-side cluster filter
    let detailCurrentPage = 1;
    const DETAIL_PAGE_SIZE = 20;

    function applyDetailClientFilter() {
      const cid = (document.getElementById('detail-cluster-id')?.value || '').toLowerCase();
      if (!cid) {
        // reset to full data then re-render
        detailData = [...detailDataFull];
      } else {
        detailData = detailDataFull.filter(r => (r.cluster_id || '').toLowerCase().includes(cid));
      }
      detailCurrentPage = 1;
      renderDetailTable();
    }

    async function loadDetail() {
      const tbody = document.getElementById('detail-table-body');
      tbody.innerHTML = `<tr><td colspan="8" class="no-data"><i class="bi bi-hourglass-split"></i> Loading data...</td></tr>`;
      try {
        const yearFilter = document.getElementById('detail-year').value;
        const statusFilter = document.getElementById('detail-status').value;
        const vendorFilter = document.getElementById('detail-vendor').value;
        let url = '../../API/admin/get_summary_detail.php?';
        if (yearFilter) url += 'year=' + encodeURIComponent(yearFilter) + '&';
        if (statusFilter) url += 'status=' + encodeURIComponent(statusFilter) + '&';
        if (vendorFilter) url += 'vendor=' + encodeURIComponent(vendorFilter) + '&';
        const res = await fetch(url);
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const json = await res.json();
        if (!json.success) {
          tbody.innerHTML = `<tr><td colspan="8" class="no-data"><i class="bi bi-exclamation-circle"></i>${escHtml(json.message || 'Error loading data')}</td></tr>`;
          return;
        }
        populateDetailYearDropdown(json.availableYears || [], json.selectedYear || '');
        populateVendorDropdown('detail-vendor', json.availableVendors || [], json.selectedVendor || '');
        detailDataFull = json.data || [];
        applyDetailClientFilter();
      } catch(e) {
        tbody.innerHTML = `<tr><td colspan="8" class="no-data"><i class="bi bi-exclamation-triangle"></i>Connection error: ${escHtml(e.message)}</td></tr>`;
      }
    }

    function renderDetailTable() {
      const tbody = document.getElementById('detail-table-body');
      const total = detailData.length;
      const start = (detailCurrentPage - 1) * DETAIL_PAGE_SIZE;
      const end = Math.min(start + DETAIL_PAGE_SIZE, total);
      const rows = detailData.slice(start, end);

      document.getElementById('detail-count').textContent = total.toLocaleString('en-US') + ' Cluster ID';
      const totalPages = Math.ceil(total / DETAIL_PAGE_SIZE);
      document.getElementById('detail-pagination-info').textContent = total === 0 ? 'No data' : `Showing ${start + 1}–${end} of ${total}`;

      if (rows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="9" class="no-data"><i class="bi bi-inbox"></i>No matching data found</td></tr>`;
        renderDetailPagination(0);
        return;
      }

      const statusClass = {
        'BAUT Complete': 'status-complete',
        'Ready for BAUT': 'status-ready',
        'Requirements Incomplete': 'status-incomplete'
      };

      tbody.innerHTML = rows.map(r => {
        const cls = statusClass[r.status] || '';
        return `<tr>
          <td><strong>${escHtml(r.cluster_id || '—')}</strong></td>
          <td>${escHtml(r.cluster_name || '—')}</td>
          <td>${escHtml(r.pid || '—')}</td>
          <td>${escHtml(r.fdt_id || '—')}</td>
          <td>${escHtml(r.city || '—')}</td>
          <td>${escHtml(r.contractor_lm || '—')}</td>
          <td>${escHtml(r.status_be || '—')}</td>
          <td>${escHtml(r.general_status_lm_and_feeder || '—')}</td>
          <td>${escHtml(r.complete_strand || '—')}</td>
          <td>${escHtml(r.status_abd_feeder || '—')}</td>
          <td><span class="status-badge ${cls}">${escHtml(r.status || '—')}</span></td>
        </tr>`;
      }).join('');
      renderDetailPagination(totalPages);
    }

    function renderDetailPagination(totalPages) {
      const btns = document.getElementById('detail-pagination-btns');
      if (totalPages <= 1) { btns.innerHTML = ''; return; }
      let html = `<button class="pg-btn" onclick="goDetailPage(${detailCurrentPage-1})" ${detailCurrentPage===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;
      for (let p = 1; p <= totalPages; p++) {
        if (p===1||p===totalPages||Math.abs(p-detailCurrentPage)<=1) {
          html += `<button class="pg-btn ${p===detailCurrentPage?'active':''}" onclick="goDetailPage(${p})">${p}</button>`;
        } else if (Math.abs(p-detailCurrentPage)===2) {
          html += `<button class="pg-btn" disabled style="border:none;background:none;cursor:default;color:var(--muted)">…</button>`;
        }
      }
      html += `<button class="pg-btn" onclick="goDetailPage(${detailCurrentPage+1})" ${detailCurrentPage===totalPages?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;
      btns.innerHTML = html;
    }

    function goDetailPage(p) {
      if (p < 1 || p > Math.ceil(detailData.length/DETAIL_PAGE_SIZE)) return;
      detailCurrentPage = p;
      renderDetailTable();
    }

    // ── SIDEBAR TOGGLE ──
    function toggleSidebar() {
      const sidebar = document.querySelector('.sidebar');
      const mainWrap = document.querySelector('.main-wrap');
      const btn = document.getElementById('sidebar-toggle-btn');
      const logo = document.getElementById('sidebar-logo-img');
      const collapsed = sidebar.classList.toggle('collapsed');
      mainWrap.classList.toggle('collapsed', collapsed);
      btn.querySelector('i').className = collapsed ? 'bi bi-layout-sidebar' : 'bi bi-list';
      logo.src = collapsed ? '../../assets/img/contra_icon.png' : '../../assets/img/contra_logo.png';
      localStorage.setItem('sidebarCollapsed', collapsed ? '1' : '0');
    }

    // Restore sidebar state on load
    (function() {
      if (localStorage.getItem('sidebarCollapsed') === '1') {
        document.querySelector('.sidebar').classList.add('collapsed');
        document.querySelector('.main-wrap').classList.add('collapsed');
        const btn = document.getElementById('sidebar-toggle-btn');
        if (btn) btn.querySelector('i').className = 'bi bi-layout-sidebar';
        const logo = document.getElementById('sidebar-logo-img');
        if (logo) logo.src = '../../assets/img/contra_icon.png';
      }
    })();

    // Load summary on page load
    window.addEventListener('DOMContentLoaded', () => {
      const isRBL = <?= $is_rbl ? 'true' : 'false' ?>;
      if (isRBL) {
        loadLmPivot();
        loadLmDetail();
        loadFdPivot();
        loadFdDetail();
      } else {
        loadSummary();
        loadDetail();
      }
    });
  </script>

</body>
</html>