<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

require_once __DIR__ . '/../../backend/approval_access.php';

// Allow: admin(WO), Admin (OLT), Admin (NR), admin(LLD), admin(HLD),
// WO_view, admin(PMO), admin(Costing), Super Admin
$access = normalize_access_label($_SESSION['access'] ?? '');
if ($access !== '') {
    $_SESSION['access'] = $access;
}
$is_admin_wo_base  = ($access === 'admin(WO)');
$is_admin_pmo      = ($access === 'admin(PMO)');
$is_super_admin    = ($access === 'Super Admin');
$is_admin_olt      = ($access === 'Admin (OLT)');
$is_admin_nr       = ($access === 'Admin (NR)');
$is_admin_lld      = ($access === 'admin(LLD)');
$is_admin_hld      = ($access === 'admin(HLD)');
$is_wo_view        = ($access === 'WO_view');
$is_admin_costing  = ($access === 'admin(Costing)');

// admin(PMO), Super Admin, LLD & HLD memakai tampilan halaman yang sama
// dengan admin(WO); hak aksi tetap ditentukan terpisah di bawah.
$is_admin_wo       = ($is_admin_wo_base || $is_admin_pmo || $is_super_admin || $is_admin_lld || $is_admin_hld);
// User Management hanya untuk admin(WO) & Super Admin.
$has_user_management = ($is_admin_wo_base || $is_super_admin);
// Approval WO "Waiting for Approval" hanya untuk admin(PMO) & Super Admin.
$is_approval_role  = is_approval_access($access);
$has_action_access = ($is_approval_role || $is_admin_costing);

if (empty($_SESSION['user_id']) || !is_admin_wo_access($access)) {
    header('Location: ../../login.php');
    exit;
}

$username = $_SESSION['username'];
if ($is_wo_view)       $role_label = 'Viewer (Work Order)';
elseif ($is_admin_pmo) $role_label = 'Admin (PMO)';
elseif ($is_super_admin) $role_label = 'Super Admin';
elseif ($is_admin_costing) $role_label = 'Admin (Costing)';
elseif ($is_admin_olt) $role_label = 'Admin (OLT)';
elseif ($is_admin_nr)  $role_label = 'Admin (NR)';
elseif ($is_admin_lld) $role_label = 'Admin (LLD)';
elseif ($is_admin_hld) $role_label = 'Admin (HLD)';
else                   $role_label = 'Admin (Work Order)';

// Label halaman WO: admin(WO), admin(PMO), Super Admin, OLT, NR, LLD & HLD
// memakai tampilan "Work Order Approval" yang identik.
$wo_page_title = $is_wo_view ? 'Work Order List'
    : ($is_admin_costing ? 'Work Order Costing'
    : 'Work Order Approval');
$wo_sidebar_label = $is_wo_view ? 'Work Order View'
    : ($is_admin_costing ? 'Costing Work Order'
    : 'Admin Work Order');
$wo_breadcrumb_label = $is_wo_view ? 'Work Order'
    : ($is_admin_costing ? 'Costing'
    : 'Admin Work Order');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Work Order — CONTRA</title>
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

    /* ── SIDEBAR ── */
    .sidebar { width: 240px; background: var(--primary); min-height: 100vh; position: fixed; left: 0; top: 0; display: flex; flex-direction: column; z-index: 100; box-shadow: 4px 0 24px rgba(47,79,111,.18); transition: width .25s ease; overflow: hidden; }
    .sidebar.collapsed { width: 60px; }

    .sidebar-logo { padding: 28px 20px 22px; border-bottom: 1px solid rgba(255,255,255,.08); display: flex; flex-direction: column; align-items: center; gap: 10px; }
    .sidebar-logo img { height: 40px; object-fit: contain; }
    .sidebar-logo-sub { font-size: 10px; font-weight: 700; color: rgba(255,255,255,.4); text-transform: uppercase; letter-spacing: 1.2px; transition: opacity .2s; }
    .sidebar.collapsed .sidebar-logo-sub { opacity: 0; display: none; }

    .sidebar-nav { flex: 1; padding: 12px 0; overflow-y: auto; overflow-x: hidden; }

    .sidebar-section-label { font-size: 10px; font-weight: 700; color: rgba(255,255,255,.3); text-transform: uppercase; letter-spacing: 1px; padding: 8px 20px 4px; white-space: nowrap; transition: opacity .2s; }
    .sidebar.collapsed .sidebar-section-label { opacity: 0; display: none; }

    .nav-group { margin-bottom: 2px; }
    .nav-group-header { display: flex; align-items: center; justify-content: space-between; padding: 10px 12px 10px 14px; border-radius: 10px; cursor: pointer; color: rgba(255,255,255,.65); font-size: 13.5px; font-weight: 500; transition: all .18s; border: none; background: none; width: calc(100% - 16px); margin: 0 8px; text-align: left; font-family: inherit; }
    .nav-group-header:hover { background: rgba(255,255,255,.08); color: #fff; }
    .nav-group-header.open, .nav-group-header.has-active { background: rgba(255,255,255,.06); color: #fff; }
    .nav-group-header.active { background: var(--accent); color: #fff; font-weight: 700; box-shadow: 0 3px 10px rgba(26,188,156,.3); }
    .nav-group-left { display: flex; align-items: center; gap: 10px; }
    .nav-group-left i { font-size: 16px; width: 20px; text-align: center; flex-shrink: 0; }
    .nav-group-label { white-space: nowrap; }
    .nav-chevron { font-size: 11px; color: rgba(255,255,255,.4); transition: transform .2s; flex-shrink: 0; }
    .nav-group-header.open .nav-chevron { transform: rotate(180deg); }

    .nav-children { display: none; padding: 2px 8px 4px 8px; }
    .nav-children.open { display: block; }
    .nav-child { display: flex; align-items: center; gap: 8px; padding: 8px 12px 8px 16px; border-radius: 8px; cursor: pointer; color: rgba(255,255,255,.55); font-size: 13px; font-weight: 500; transition: all .15s; border: none; background: none; width: 100%; text-align: left; font-family: inherit; white-space: nowrap; }
    .nav-child i { font-size: 13px; width: 16px; text-align: center; flex-shrink: 0; }
    .nav-child:hover { background: rgba(255,255,255,.07); color: #fff; }
    .nav-child.active { background: var(--accent); color: #fff; font-weight: 700; box-shadow: 0 3px 10px rgba(26,188,156,.3); }

    .sidebar.collapsed .nav-group-label,
    .sidebar.collapsed .nav-chevron { display: none; }
    .sidebar.collapsed .nav-group-header { justify-content: center; padding: 10px 0; margin: 0; width: 60px; border-radius: 0; }
    .sidebar.collapsed .nav-group-left { gap: 0; }
    .sidebar.collapsed .nav-children { display: none !important; }

    .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,.08); }
    .sidebar-user { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 10px; background: rgba(255,255,255,.06); }
    .sidebar-avatar { width: 32px; height: 32px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; color: #fff; flex-shrink: 0; }
    .sidebar-username { font-size: 12.5px; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; transition: opacity .2s; }
    .sidebar-role { font-size: 10px; color: rgba(255,255,255,.4); transition: opacity .2s; }
    .sidebar.collapsed .sidebar-username,
    .sidebar.collapsed .sidebar-role { display: none; }
    .sidebar.collapsed .sidebar-user { justify-content: center; padding: 8px; }

    /* ── MAIN ── */
    .main-wrap { margin-left: 240px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; transition: margin-left .25s ease; }
    .main-wrap.collapsed { margin-left: 60px; }

    .topbar { height: 56px; background: var(--white); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 28px; position: sticky; top: 0; z-index: 50; }
    .topbar-left { display: flex; align-items: center; gap: 12px; }
    .topbar-title { font-size: 15px; font-weight: 700; color: var(--text); letter-spacing: -.2px; }
    .topbar-breadcrumb { font-size: 12px; color: var(--muted); font-weight: 500; }
    .topbar-breadcrumb span { color: var(--accent); font-weight: 700; }

    .btn-toggle-sidebar { display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1.5px solid var(--border); background: var(--white); color: var(--muted); cursor: pointer; font-size: 16px; transition: all .15s; flex-shrink: 0; }
    .btn-toggle-sidebar:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }

    .btn-logout { display: flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; background: var(--danger-soft); border: 1px solid #f5c5c5; color: var(--danger); font-size: 12.5px; font-weight: 600; cursor: pointer; text-decoration: none; transition: all .15s; font-family: inherit; }
    .btn-logout:hover { background: var(--danger); color: #fff; border-color: var(--danger); }

    .topbar-right { display: flex; align-items: center; gap: 8px; }

    .notif-btn {
      position: relative; display: flex; align-items: center; justify-content: center;
      width: 34px; height: 34px; border-radius: 8px;
      border: 1.5px solid var(--border); background: var(--white);
      color: var(--muted); cursor: pointer; font-size: 15px;
      transition: all .15s; text-decoration: none;
    }
    .notif-btn:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }
    .notif-badge {
      position: absolute; top: -4px; right: -4px;
      min-width: 18px; height: 18px; border-radius: 99px;
      background: #e05252; color: #fff;
      font-size: 9.5px; font-weight: 800;
      display: flex; align-items: center; justify-content: center;
      padding: 0 4px; box-shadow: 0 2px 6px rgba(224,82,82,.35);
      display: none;
    }
    .notif-badge.show { display: flex; }

    .notif-popup {
      display: none; position: absolute; top: calc(100% + 8px); right: 0;
      width: 380px; max-height: 400px; overflow-y: auto;
      background: var(--white); border: 1px solid var(--border);
      border-radius: 10px; box-shadow: 0 12px 40px rgba(47,79,111,.18);
      z-index: 300;
    }
    .notif-popup.show { display: block; }
    .notif-popup-header {
      padding: 12px 16px; border-bottom: 1px solid var(--border);
      font-size: 12px; font-weight: 700; color: var(--text);
      display: flex; align-items: center; justify-content: space-between;
      background: #FAFBFC; border-radius: 10px 10px 0 0;
    }
    .notif-popup-header span { font-size: 10px; font-weight: 600; color: var(--muted); }
    .notif-popup-item {
      padding: 12px 16px; border-bottom: 1px solid #f0f2f5;
      font-size: 12px; line-height: 1.6; color: var(--text);
      cursor: pointer; transition: background .1s;
    }
    .notif-popup-item:last-child { border-bottom: none; }
    .notif-popup-item:hover { background: var(--accent-soft); }
    .notif-popup-item .n-woid { font-weight: 700; color: var(--accent); font-size: 11.5px; }
    .notif-popup-item .n-muted { color: var(--muted); }
    .notif-popup-item .n-date { color: var(--muted); font-size: 11px; }
    .notif-popup-item .n-remarks { color: #7a8fa6; font-size: 11px; font-style: italic; margin-top: 2px; }
    .notif-popup-empty {
      padding: 32px 16px; text-align: center; color: var(--muted); font-size: 12.5px;
    }

    .notif-wrap { position: relative; }

    /* ── IFRAME CONTENT ── */
    .page-content { flex: 1; display: flex; flex-direction: column; padding: 0; }
    .content-iframe { flex: 1; border: none; width: 100%; min-height: calc(100vh - 56px); display: block; }

    /* ── WELCOME SCREEN ── */
    .welcome-screen { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; text-align: center; }
    .welcome-icon { width: 80px; height: 80px; background: var(--accent-soft); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px; }
    .welcome-icon i { font-size: 36px; color: var(--accent); }
    .welcome-title { font-size: 22px; font-weight: 800; color: var(--text); margin-bottom: 10px; letter-spacing: -.4px; }
    .welcome-sub { font-size: 14px; color: var(--muted); line-height: 1.7; max-width: 380px; }
    .welcome-chips { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-top: 28px; }
    .welcome-chip { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 100px; background: var(--white); border: 1.5px solid var(--border); font-size: 12.5px; font-weight: 600; color: var(--muted); cursor: pointer; transition: all .15s; }
    .welcome-chip:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }
    .welcome-chip i { font-size: 13px; }
  </style>
</head>

<body>

  <!-- ── SIDEBAR ── -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <img src="../../assets/img/contra_logo.png" alt="CONTRA" id="sidebar-logo-img" onerror="this.src='../../assets/img/contra_icon.png'">
      <div class="sidebar-logo-sub">
        <?= $wo_sidebar_label ?>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="sidebar-section-label">Menu</div>

      <!-- ── WORK ORDER ── -->
      <div class="nav-group" id="group-wo">
        <button class="nav-group-header" onclick="toggleGroup('wo')">
          <div class="nav-group-left">
            <i class="bi bi-check2-square"></i>
            <span class="nav-group-label">Work Order</span>
          </div>
          <i class="bi bi-chevron-down nav-chevron"></i>
        </button>
        <div class="nav-children" id="children-wo">
          <button class="nav-child" id="nav-wo-approval" onclick="event.stopPropagation(); loadPage('wo-approval', 'wo_approval.php', '<?= $wo_page_title ?>', this)">
            <i class="bi bi-clipboard2-check-fill"></i> <?= $wo_page_title ?>
          </button>
        </div>
      </div>

      <!-- ── RELOKASI BII ── -->
      <!-- <div class="nav-group" id="group-relokasi">
        <button class="nav-group-header" id="nav-relokasi-bii" onclick="loadPage('relokasi-bii', 'relokasi_bii.php', 'Relocation Progress', this)">
          <div class="nav-group-left">
            <i class="bi bi-diagram-3-fill"></i>
            <span class="nav-group-label">Relocation Progress</span>
          </div>
        </button>
      </div> -->

      <!-- ── USER MANAGEMENT ── -->
      <?php if ($has_user_management): ?>
      <div class="nav-group" id="group-usermgmt">
        <button class="nav-group-header" onclick="toggleGroup('usermgmt')">
          <div class="nav-group-left">
            <i class="bi bi-people-fill"></i>
            <span class="nav-group-label">User Management</span>
          </div>
          <i class="bi bi-chevron-down nav-chevron"></i>
        </button>
        <div class="nav-children" id="children-usermgmt">
          <button class="nav-child" id="nav-user-wo" onclick="event.stopPropagation(); loadPage('user-wo', 'user_wo.php', 'User Management WO', this)">
            <i class="bi bi-person-badge-fill"></i> User WO
          </button>
        </div>
      </div>
      <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-user">
        <div class="sidebar-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
        <div>
          <div class="sidebar-username"><?= htmlspecialchars($username) ?></div>
          <div class="sidebar-role"><?= htmlspecialchars($role_label) ?></div>
        </div>
      </div>
    </div>
  </aside>

  <!-- ── MAIN ── -->
  <div class="main-wrap" id="main-wrap">
    <header class="topbar">
      <div class="topbar-left">
        <button class="btn-toggle-sidebar" onclick="toggleSidebar()" id="sidebar-toggle-btn" title="Toggle Sidebar">
          <i class="bi bi-list"></i>
        </button>
        <div>
          <div class="topbar-title" id="topbar-title"><?= $wo_page_title ?></div>
          <div class="topbar-breadcrumb" id="topbar-breadcrumb" style="display:none;">
            <?= $wo_breadcrumb_label ?> &rsaquo; <span id="topbar-section">—</span>
          </div>
        </div>
      </div>
      <div class="topbar-right">
        <?php if ($has_action_access): ?>
        <div class="notif-wrap">
          <button class="notif-btn" id="notif-btn" onclick="toggleNotifPopup()" title="Notifications">
            <i class="bi bi-bell"></i>
            <span class="notif-badge" id="notif-badge">0</span>
          </button>
          <div class="notif-popup" id="notif-popup"></div>
        </div>
        <?php endif; ?>
        <a href="../logout.php" class="btn-logout">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </header>

    <main class="page-content" id="page-content">

      <!-- Welcome screen shown by default -->
      <div class="welcome-screen" id="welcome-screen">
        <div class="welcome-icon">
          <i class="bi bi-folder-check"></i>
        </div>
        <div class="welcome-title">Welcome, <?= htmlspecialchars($username) ?>!</div>
        <div class="welcome-sub">
          Choose a menu from the left sidebar to <?= $is_wo_view ? 'view Work Order data' : 'manage Work Order data' ?>.
        </div>
        <div class="welcome-chips">
          <button class="welcome-chip" onclick="loadPage('wo-approval','wo_approval.php','<?= $wo_page_title ?>', document.getElementById('nav-wo-approval'))">
            <i class="bi bi-check2-square"></i> <?= $wo_page_title ?>
          </button>
          <button class="welcome-chip" onclick="loadPage('relokasi-bii','relokasi_bii.php','Relocation Progress', document.getElementById('nav-relokasi-bii'))">
            <i class="bi bi-diagram-3-fill"></i> Relocation Progress
          </button>
          <?php if ($has_user_management): ?>
          <button class="welcome-chip" onclick="loadPage('user-wo','user_wo.php','User Management WO', document.getElementById('nav-user-wo'))">
            <i class="bi bi-people-fill"></i> User Management
          </button>
          <?php endif; ?>
        </div>
      </div>

      <!-- Iframe for sub-pages (hidden by default) -->
      <iframe class="content-iframe" id="content-iframe" src="" style="display:none;" allowfullscreen></iframe>

    </main>
  </div>

  <script>
    // ── SESSION GUARD ──
    // Set tab_active from PHP to avoid looping when a new tab is opened
    sessionStorage.setItem('tab_active', '1');
    const INACTIVE_MS = 15 * 60 * 1000;
    let inactiveTimer;
    function resetTimer() {
      clearTimeout(inactiveTimer);
      inactiveTimer = setTimeout(() => showSessionExpired('Session expired due to 15 minutes of inactivity.'), INACTIVE_MS);
    }
    ['mousemove','keydown','click','scroll','touchstart'].forEach(ev => document.addEventListener(ev, resetTimer, true));
    resetTimer();

    function showSessionExpired(msg) {
      const ov = document.createElement('div');
      ov.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.7);display:flex;align-items:center;justify-content:center;';
      ov.innerHTML = `<div style="background:#fff;border-radius:16px;padding:32px 28px;text-align:center;max-width:340px;width:90%;">
        <i class="bi bi-clock-history" style="font-size:36px;color:#e05252;"></i>
        <p style="font-size:16px;font-weight:700;margin:16px 0 8px;color:#1a2535;">${msg}</p>
        <p style="font-size:13px;color:#7a8fa6;margin-bottom:20px;">Please sign in again to continue.</p>
        <button onclick="doLogout()" style="padding:10px 24px;background:#1abc9c;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;">Back to Login</button>
      </div>`;
      document.body.appendChild(ov);
    }
    function doLogout() {
      sessionStorage.removeItem('tab_active');
      fetch('../logout.php', { method: 'POST', keepalive: true });
      window.location.href = '../../login.php';
    }

    // ── HANDLE SESSION EXPIRED FROM IFRAME ──
    window.addEventListener('message', function(e) {
      if (e.data && e.data.type === 'session_expired') {
        sessionStorage.removeItem('tab_active');
        showSessionExpired('Session Anda telah berakhir. Silakan login kembali.');
      }
    });

    // ── SIDEBAR TOGGLE ──
    function toggleSidebar() {
      const sidebar  = document.getElementById('sidebar');
      const mainWrap = document.getElementById('main-wrap');
      const btn      = document.getElementById('sidebar-toggle-btn');
      const logo     = document.getElementById('sidebar-logo-img');
      const collapsed = sidebar.classList.toggle('collapsed');
      mainWrap.classList.toggle('collapsed', collapsed);
      btn.querySelector('i').className = collapsed ? 'bi bi-layout-sidebar' : 'bi bi-list';
      logo.src = collapsed ? '../../assets/img/contra_icon.png' : '../../assets/img/contra_logo.png';
      localStorage.setItem('sidebarCollapsed', collapsed ? '1' : '0');
    }

    (function () {
      if (localStorage.getItem('sidebarCollapsed') === '1') {
        document.getElementById('sidebar').classList.add('collapsed');
        document.getElementById('main-wrap').classList.add('collapsed');
        const btn = document.getElementById('sidebar-toggle-btn');
        if (btn) btn.querySelector('i').className = 'bi bi-layout-sidebar';
        const logo = document.getElementById('sidebar-logo-img');
        if (logo) logo.src = '../../assets/img/contra_icon.png';
      }
    })();

    // ── DROPDOWN GROUPS ──
    const openGroups = new Set();

    function toggleGroup(groupId) {
      const header   = document.querySelector(`#group-${groupId} .nav-group-header`);
      const children = document.getElementById(`children-${groupId}`);
      const isOpen   = openGroups.has(groupId);
      if (isOpen) {
        openGroups.delete(groupId);
        header.classList.remove('open');
        children.classList.remove('open');
      } else {
        openGroups.add(groupId);
        header.classList.add('open');
        children.classList.add('open');
      }
    }

    function openGroupOf(navId) {
      const groupMap = {
        'nav-wo-approval': 'wo',
        'nav-user-wo':     'usermgmt',
      };
      const gid = groupMap[navId];
      if (!gid) return;
      if (!openGroups.has(gid)) {
        openGroups.add(gid);
        const header   = document.querySelector(`#group-${gid} .nav-group-header`);
        const children = document.getElementById(`children-${gid}`);
        if (header)   header.classList.add('open');
        if (children) children.classList.add('open');
      }
    }

    // ── PAGE LOADER ──
    let currentNavBtn = null;

    function loadPage(pageId, file, title, btn) {
      if (currentNavBtn) currentNavBtn.classList.remove('active');
      currentNavBtn = btn;
      if (btn) {
        btn.classList.add('active');
        openGroupOf(btn.id);
        document.querySelectorAll('.nav-group-header').forEach(h => h.classList.remove('has-active'));
        const group = btn.closest('.nav-group');
        if (group) group.querySelector('.nav-group-header').classList.add('has-active');
      }

      const topbarTitle = document.getElementById('topbar-title');
      const topbarBreadcrumb = document.getElementById('topbar-breadcrumb');
      const topbarSection = document.getElementById('topbar-section');
      if (topbarTitle) topbarTitle.textContent = title;
      if (topbarBreadcrumb) topbarBreadcrumb.style.display = 'block';
      if (topbarSection) topbarSection.textContent = title;

      const welcome = document.getElementById('welcome-screen');
      if (welcome) welcome.style.display = 'none';
      const iframe = document.getElementById('content-iframe');
      if (iframe) {
        iframe.style.display = 'block';
        iframe.src = 'about:blank';
        requestAnimationFrame(() => {
          iframe.src = file;
        });
      }

      sessionStorage.setItem('admin_last_page', JSON.stringify({ pageId, file, title, navId: btn ? btn.id : null }));
    }

    (function () {
      const saved = sessionStorage.getItem('admin_last_page');
      if (!saved) return;
      try {
        const { file, title, navId } = JSON.parse(saved);
        const btn = navId ? document.getElementById(navId) : null;
        if (btn) loadPage(null, file, title, btn);
      } catch (e) { /* ignore */ }
    })();

    // ── NOTIFICATION: bell icon popup ──
    // Hanya admin(PMO) / Super Admin (approval role) yang menerima notifikasi
    // pending approval. Endpoint server juga membatasi akses ini.
    const NOTIF_ROLE = <?= json_encode(
        $is_admin_costing ? 'costing'
        : ($is_approval_role ? 'wo' : '')
    ) ?>;

    function getNotifType() {
      if (NOTIF_ROLE === 'costing') return 'costing_vendor_count';
      return 'pending_count';
    }
    function getNotifListType() {
      if (NOTIF_ROLE === 'costing') return 'costing_vendor_list';
      return 'pending_list';
    }

    function fmtDate(d) {
      if (!d) return '—';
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
      fetch('../../API/wo/wo_api.php?action=notification&type=' + getNotifType())
        .then(r => r.json())
        .then(d => { if (d.success) sessionStorage.setItem('admin_notif_seen_' + NOTIF_ROLE, String(d.count)); })
        .catch(() => {});
      fetchAndShowNotifPopup();
    }

    async function fetchAndShowNotifPopup() {
      const popup = document.getElementById('notif-popup');
      popup.innerHTML = '<div class="notif-popup-empty"><span class="spinner"></span> Loading…</div>';
      popup.classList.add('show');

      try {
        const res = await fetch('../../API/wo/wo_api.php?action=notification&type=' + getNotifListType());
        const raw = await res.text();
        if (!res.ok) throw new Error(raw.slice(0, 200));
        const d = JSON.parse(raw);
        if (!d.success) throw new Error(d.message);

        let headerLabel, emptyLabel;
        if (NOTIF_ROLE === 'costing') { headerLabel = 'Approved — Assign PID'; emptyLabel = 'Tidak ada WO dengan vendor yang menunggu PID.'; }
        else { headerLabel = 'Pending Approvals'; emptyLabel = 'Tidak ada pending approval.'; }

        if (d.data.length === 0) {
          popup.innerHTML = '<div class="notif-popup-empty">' + emptyLabel + '</div>';
          return;
        }

        let html = '<div class="notif-popup-header">' + headerLabel + ' <span>' + d.count + ' items</span></div>';
        d.data.forEach(item => {
          let parts = [];
          parts.push('<span class="n-woid">(' + esc(item.wo_id) + ')</span>');
          if (item.project_name) parts.push('<span>' + esc(item.project_name) + '</span>');
          if (NOTIF_ROLE === 'costing') {
            if (item.vendor) parts.push('<span style="color:var(--accent);font-weight:600;">' + esc(item.vendor) + '</span>');
            if (item.message) parts.push('<span style="color:#B45309;font-style:italic;">' + esc(item.message) + '</span>');
          } else {
            if (item.flagging_area_type) parts.push('<span>' + esc(item.flagging_area_type) + '</span>');
            if (item.node_id) parts.push('<span>' + esc(item.node_id) + '</span>');
            parts.push('<span class="n-date">' + fmtDate(item.input_date) + '</span>');
          }
          html += '<div class="notif-popup-item" onclick="closeNotifPopup(); loadWOApproval()">' + parts.join(', ') + '</div>';
        });
        popup.innerHTML = html;
      } catch (e) {
        popup.innerHTML = '<div class="notif-popup-empty">Error: ' + esc(e.message) + '</div>';
      }
    }

    function closeNotifPopup() {
      document.getElementById('notif-popup').classList.remove('show');
    }

    function loadWOApproval() {
      const btn = document.getElementById('nav-wo-approval');
      if (btn) loadPage('wo-approval', 'wo_approval.php', '<?= $wo_page_title ?>', btn);
    }

    function esc(s) {
      return String(s ?? '').replace(/[&<>"']/g, c =>
        ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    async function checkNotifications() {
      try {
        const res = await fetch('../../API/wo/wo_api.php?action=notification&type=' + getNotifType());
        const raw = await res.text();
        if (!res.ok) return;
        const data = JSON.parse(raw);
        if (!data.success) return;
        const badge = document.getElementById('notif-badge');
        const lastSeen = parseInt(sessionStorage.getItem('admin_notif_seen_' + NOTIF_ROLE) || '0', 10);
        const unread = data.count - lastSeen;
        if (unread > 0) {
          badge.textContent = unread > 99 ? '99+' : unread;
          badge.classList.add('show');
        } else {
          badge.classList.remove('show');
        }
      } catch (e) { /* ignore */ }
    }

    <?php if ($has_action_access): ?>
    document.addEventListener('click', function(e) {
      const wrap = document.querySelector('.notif-wrap');
      if (wrap && !wrap.contains(e.target)) {
        document.getElementById('notif-popup').classList.remove('show');
      }
    });

    checkNotifications();
    setInterval(checkNotifications, 30000);
    <?php endif; ?>
  </script>

</body>
</html>