<?php
if (!function_exists('str_contains')) {
  function str_contains(string $haystack, string $needle): bool
  {
    return $needle === '' || strpos($haystack, $needle) !== false;
  }
}

ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

require_once __DIR__ . '/../../backend/access_helper.php';

// Allow: Super Admin, Admin, Admin(Closure), PM (Closure), Vendor (Closure)
$access = normalize_access_label($_SESSION['access'] ?? '');
if ($access !== '') {
  // Self-heal session lama yang nilainya tidak baku (mis. "Admin (Closure)").
  $_SESSION['access'] = $access;
}
$is_super_admin = ($access === 'Super Admin');
$is_admin       = ($access === 'Admin');
$is_admin_closure = ($access === 'Admin(Closure)');
$is_pm_closure    = ($access === 'PM (Closure)');
$is_vendor_closure = ($access === 'Vendor (Closure)');
// Admin (role view-only), Admin(Closure) & PM (Closure) melihat menu admin yang sama.
// Menu Work Order tetap hanya untuk Super Admin (lihat blok sidebar).
$has_full_access = $is_super_admin || $is_admin || $is_admin_closure || $is_pm_closure;

if (empty($_SESSION['user_id']) || (!$has_full_access && !$is_vendor_closure)) {
  header('Location: ../../login.php');
  exit;
}

$username  = $_SESSION['username'];

// Determine which role label to show in sidebar footer
if ($is_super_admin) {
  $role_label = 'Super Admin';
} elseif ($is_admin) {
  $role_label = 'Admin';
} elseif ($is_admin_closure) {
  $role_label = 'Admin(Closure)';
} elseif ($is_pm_closure) {
  $role_label = 'PM (Closure)';
} else {
  $role_label = 'Vendor (Closure)';
}

// Which menus are visible
// Super Admin / Admin / Admin(Closure) / PM (Closure) → semua sub-page admin
// Vendor (Closure) → hanya menu Summary Closure
$show_b2s = $has_full_access;
$show_rbl = $has_full_access;
$show_closure = $show_rbl || $is_vendor_closure;
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin — CONTRA</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">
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
      --text: #1a2535;
      --muted: #7a8fa6;
      --border: #dce6f0;
      --surface: #f4f7fb;
      --white: #ffffff;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: var(--surface);
      color: var(--text);
      min-height: 100vh;
      display: flex;
    }

    /* ── SIDEBAR ── */
    .sidebar {
      width: 240px;
      background: var(--primary);
      min-height: 100vh;
      position: fixed;
      left: 0;
      top: 0;
      display: flex;
      flex-direction: column;
      z-index: 100;
      box-shadow: 4px 0 24px rgba(47, 79, 111, .18);
      transition: width .25s ease;
      overflow: hidden;
    }

    .sidebar.collapsed {
      width: 60px;
    }

    .sidebar-logo {
      padding: 28px 20px 22px;
      border-bottom: 1px solid rgba(255, 255, 255, .08);
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 10px;
    }

    .sidebar-logo img {
      height: 40px;
      object-fit: contain;
    }

    .sidebar-logo-sub {
      font-size: 10px;
      font-weight: 700;
      color: rgba(255, 255, 255, .4);
      text-transform: uppercase;
      letter-spacing: 1.2px;
      transition: opacity .2s;
    }

    .sidebar.collapsed .sidebar-logo-sub {
      opacity: 0;
      display: none;
    }

    .sidebar-nav {
      flex: 1;
      padding: 12px 0;
      overflow-y: auto;
      overflow-x: hidden;
    }

    .sidebar-section-label {
      font-size: 10px;
      font-weight: 700;
      color: rgba(255, 255, 255, .3);
      text-transform: uppercase;
      letter-spacing: 1px;
      padding: 8px 20px 4px;
      white-space: nowrap;
      transition: opacity .2s;
    }

    .sidebar.collapsed .sidebar-section-label {
      opacity: 0;
      display: none;
    }

    /* Nav item (top-level with dropdown) */
    .nav-group {
      margin-bottom: 2px;
    }

    .nav-group-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px 12px 10px 14px;
      border-radius: 10px;
      cursor: pointer;
      color: rgba(255, 255, 255, .65);
      font-size: 13.5px;
      font-weight: 500;
      transition: all .18s;
      border: none;
      background: none;
      width: calc(100% - 16px);
      margin: 0 8px;
      text-align: left;
      font-family: inherit;
    }

    .nav-group-header:hover {
      background: rgba(255, 255, 255, .08);
      color: #fff;
    }

    .nav-group-header.open,
    .nav-group-header.has-active {
      background: rgba(255, 255, 255, .06);
      color: #fff;
    }

    .nav-group-left {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .nav-group-left i {
      font-size: 16px;
      width: 20px;
      text-align: center;
      flex-shrink: 0;
    }

    .nav-group-label {
      white-space: nowrap;
    }

    .nav-chevron {
      font-size: 11px;
      color: rgba(255, 255, 255, .4);
      transition: transform .2s;
      flex-shrink: 0;
    }

    .nav-group-header.open .nav-chevron {
      transform: rotate(180deg);
    }

    .nav-group-header.active {
      background: var(--accent);
      color: #fff;
      font-weight: 700;
      box-shadow: 0 3px 10px rgba(26, 188, 156, .3);
    }

    .nav-group-header.active:hover {
      background: var(--accent);
      color: #fff;
    }

    /* Dropdown children */
    .nav-children {
      display: none;
      padding: 2px 8px 4px 8px;
    }

    .nav-children.open {
      display: block;
    }

    .nav-child {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 8px 12px 8px 16px;
      border-radius: 8px;
      cursor: pointer;
      color: rgba(255, 255, 255, .55);
      font-size: 13px;
      font-weight: 500;
      transition: all .15s;
      border: none;
      background: none;
      width: 100%;
      text-align: left;
      font-family: inherit;
      white-space: nowrap;
    }

    .nav-child i {
      font-size: 13px;
      width: 16px;
      text-align: center;
      flex-shrink: 0;
    }

    .nav-child:hover {
      background: rgba(255, 255, 255, .07);
      color: #fff;
    }

    .nav-child.active {
      background: var(--accent);
      color: #fff;
      font-weight: 700;
      box-shadow: 0 3px 10px rgba(26, 188, 156, .3);
    }

    /* Collapsed sidebar: hide labels */
    .sidebar.collapsed .nav-group-label,
    .sidebar.collapsed .nav-chevron {
      display: none;
    }

    .sidebar.collapsed .nav-group-header {
      justify-content: center;
      padding: 10px 0;
      margin: 0;
      width: 60px;
      border-radius: 0;
    }

    .sidebar.collapsed .nav-group-left {
      gap: 0;
    }

    .sidebar.collapsed .nav-children {
      display: none !important;
    }

    .sidebar-footer {
      padding: 16px 12px;
      border-top: 1px solid rgba(255, 255, 255, .08);
    }

    .sidebar-user {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px 10px;
      border-radius: 10px;
      background: rgba(255, 255, 255, .06);
    }

    .sidebar-avatar {
      width: 32px;
      height: 32px;
      background: var(--accent);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      font-weight: 800;
      color: #fff;
      flex-shrink: 0;
    }

    .sidebar-username {
      font-size: 12.5px;
      font-weight: 600;
      color: #fff;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      transition: opacity .2s;
    }

    .sidebar-role {
      font-size: 10px;
      color: rgba(255, 255, 255, .4);
      transition: opacity .2s;
    }

    .sidebar.collapsed .sidebar-username,
    .sidebar.collapsed .sidebar-role {
      display: none;
    }

    .sidebar.collapsed .sidebar-user {
      justify-content: center;
      padding: 8px;
    }

    /* Super Admin badge in sidebar */
    .super-badge {
      display: inline-block;
      font-size: 9px;
      font-weight: 700;
      background: linear-gradient(135deg, #f59e0b, #ef4444);
      color: #fff;
      border-radius: 4px;
      padding: 1px 5px;
      letter-spacing: .3px;
      margin-left: 4px;
      vertical-align: middle;
    }

    /* ── MAIN ── */
    .main-wrap {
      margin-left: 240px;
      flex: 1;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      transition: margin-left .25s ease;
    }

    .main-wrap.collapsed {
      margin-left: 60px;
    }

    .topbar {
      height: 56px;
      background: var(--white);
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 28px;
      position: sticky;
      top: 0;
      z-index: 50;
    }

    .topbar-left {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .topbar-title {
      font-size: 15px;
      font-weight: 700;
      color: var(--text);
      letter-spacing: -.2px;
    }

    .topbar-breadcrumb {
      font-size: 12px;
      color: var(--muted);
      font-weight: 500;
    }

    .topbar-breadcrumb span {
      color: var(--accent);
      font-weight: 700;
    }

    .btn-toggle-sidebar {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 34px;
      height: 34px;
      border-radius: 8px;
      border: 1.5px solid var(--border);
      background: var(--white);
      color: var(--muted);
      cursor: pointer;
      font-size: 16px;
      transition: all .15s;
      flex-shrink: 0;
    }

    .btn-toggle-sidebar:hover {
      border-color: var(--accent);
      color: var(--accent);
      background: var(--accent-soft);
    }

    .btn-logout {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      border-radius: 8px;
      background: var(--danger-soft);
      border: 1px solid #f5c5c5;
      color: var(--danger);
      font-size: 12.5px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: all .15s;
      font-family: inherit;
    }

    .btn-logout:hover {
      background: var(--danger);
      color: #fff;
      border-color: var(--danger);
    }


    /* ── NOTIFICATION BELL (Closure) ── */
    .topbar-right { display: flex; align-items: center; gap: 12px; }
    .notif-wrap { position: relative; }
    .notif-bell {
      position: relative; display: flex; align-items: center; justify-content: center;
      width: 34px; height: 34px; border-radius: 8px; border: 1.5px solid var(--border);
      background: var(--white); color: var(--muted); cursor: pointer; font-size: 16px; transition: all .15s;
    }
    .notif-bell:hover, .notif-bell.open { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }
    .notif-badge {
      position: absolute; top: -6px; right: -6px; min-width: 18px; height: 18px; padding: 0 5px;
      border-radius: 9px; background: var(--danger); color: #fff; font-size: 10.5px; font-weight: 700;
      display: none; align-items: center; justify-content: center; border: 2px solid var(--white); box-sizing: content-box;
    }
    .notif-panel {
      display: none; position: absolute; right: 0; top: 44px; width: 380px; max-width: 92vw;
      background: var(--white); border: 1px solid var(--border); border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0,0,0,.14); z-index: 200; overflow: hidden;
    }
    .notif-panel.open { display: block; }
    .notif-head { padding: 12px 16px; font-size: 13px; font-weight: 700; color: var(--text); border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
    .notif-head small { font-weight: 500; color: var(--muted); }
    .notif-list { max-height: 420px; overflow-y: auto; }
    .notif-empty { padding: 24px 16px; text-align: center; color: var(--muted); font-size: 12.5px; }
    .notif-item { padding: 10px 16px 10px 20px; border-bottom: 1px solid var(--border); cursor: pointer; position: relative; }
    .notif-item:hover { background: var(--accent-soft); }
    .notif-item.is-unread::before { content: ''; position: absolute; left: 8px; top: 16px; width: 7px; height: 7px; border-radius: 50%; background: var(--accent); }
    .notif-item.is-unread .notif-title { font-weight: 700; }
    .notif-title { font-size: 12.5px; color: var(--text); }
    .notif-item.kind-approved .notif-title { color: #1a7f4b; }
    .notif-item.kind-rejected .notif-title { color: var(--danger); }
    .notif-msg { font-size: 12px; color: var(--muted); margin-top: 2px; word-break: break-word; }
    .notif-time { font-size: 11px; color: var(--muted); margin-top: 3px; }

    /* ── IFRAME CONTENT ── */
    .page-content {
      flex: 1;
      display: flex;
      flex-direction: column;
      padding: 0;
    }

    .content-iframe {
      flex: 1;
      border: none;
      width: 100%;
      min-height: calc(100vh - 56px);
      display: block;
    }

    /* ── WELCOME SCREEN (shown when no page is selected) ── */
    .welcome-screen {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 60px 20px;
      text-align: center;
    }

    .welcome-icon {
      width: 80px;
      height: 80px;
      background: var(--accent-soft);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 24px;
    }

    .welcome-icon i {
      font-size: 36px;
      color: var(--accent);
    }

    .welcome-title {
      font-size: 22px;
      font-weight: 800;
      color: var(--text);
      margin-bottom: 10px;
      letter-spacing: -.4px;
    }

    .welcome-sub {
      font-size: 14px;
      color: var(--muted);
      line-height: 1.7;
      max-width: 380px;
    }

    .welcome-chips {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 8px;
      margin-top: 28px;
    }

    .welcome-chip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      border-radius: 100px;
      background: var(--white);
      border: 1.5px solid var(--border);
      font-size: 12.5px;
      font-weight: 600;
      color: var(--muted);
      cursor: pointer;
      transition: all .15s;
    }

    .welcome-chip:hover {
      border-color: var(--accent);
      color: var(--accent);
      background: var(--accent-soft);
    }

    .welcome-chip i {
      font-size: 13px;
    }
  </style>
</head>

<body>

  <!-- ── SIDEBAR ── -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <img src="../../assets/img/contra_logo.png" alt="CONTRA" id="sidebar-logo-img" onerror="this.src='../../assets/img/contra_icon.png'">
      <div class="sidebar-logo-sub">
        Admin Panel
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="sidebar-section-label">Menu</div>

      <!-- ── SUMMARY ── -->
      <?php if ($show_b2s || $show_rbl): ?>
      <div class="nav-group" id="group-summary">
        <button class="nav-group-header" onclick="toggleGroup('summary')">
          <div class="nav-group-left">
            <i class="bi bi-grid-1x2-fill"></i>
            <span class="nav-group-label">Summary BAUT</span>
          </div>
          <i class="bi bi-chevron-down nav-chevron"></i>
        </button>
        <div class="nav-children" id="children-summary">
          <?php if ($show_b2s): ?>
            <button class="nav-child" id="nav-summary-b2s" onclick="event.stopPropagation(); loadPage('summary-b2s', 'summary_b2s.php', 'Summary B2S', this)">
              <i class="bi bi-bar-chart-fill"></i> BAUT B2S
            </button>
          <?php endif; ?>
          <?php if ($show_rbl): ?>
            <button class="nav-child" id="nav-summary-rbl" onclick="event.stopPropagation(); loadPage('summary-rbl', 'summary_rbl.php', 'Summary RBL', this)">
              <i class="bi bi-bar-chart-line-fill"></i> BAUT Rebuild
            </button>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- ── BAUT LIST ── -->
      <?php if ($show_b2s || $show_rbl): ?>
      <div class="nav-group" id="group-baut">
        <button class="nav-group-header" onclick="toggleGroup('baut')">
          <div class="nav-group-left">
            <i class="bi bi-table"></i>
            <span class="nav-group-label">BAUT List</span>
          </div>
          <i class="bi bi-chevron-down nav-chevron"></i>
        </button>
        <div class="nav-children" id="children-baut">
          <?php if ($show_b2s): ?>
            <button class="nav-child" id="nav-baut-b2s" onclick="event.stopPropagation(); loadPage('baut-b2s', 'baut_b2s.php', 'BAUT List B2S', this)">
              <i class="bi bi-file-earmark-check-fill"></i> BAUT List B2S
            </button>
          <?php endif; ?>
          <?php if ($show_rbl): ?>
            <button class="nav-child" id="nav-baut-rbl" onclick="event.stopPropagation(); loadPage('baut-rbl', 'baut_rbl.php', 'BAUT List RBL', this)">
              <i class="bi bi-file-earmark-check"></i> BAUT List Rebuild
            </button>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- ── SUMMARY SURVEY ── -->
      <?php if ($show_b2s || $show_rbl): ?>
        <div class="nav-group" id="group-surveysum">
          <button class="nav-group-header" onclick="toggleGroup('surveysum')">
            <div class="nav-group-left">
              <i class="bi bi-clipboard2-data-fill"></i>
              <span class="nav-group-label">Summary Survey</span>
            </div>
            <i class="bi bi-chevron-down nav-chevron"></i>
          </button>
          <div class="nav-children" id="children-surveysum">
            <?php if ($show_b2s): ?>
              <button class="nav-child" id="nav-survey-b2s" onclick="event.stopPropagation(); loadPage('survey-b2s', 'survey_b2s_page.php', 'Survey B2S', this)">
                <i class="bi bi-clipboard2-check-fill"></i> Survey B2S
              </button>
            <?php endif; ?>
            <?php if ($show_rbl): ?>
              <button class="nav-child" id="nav-survey-rebuild" onclick="event.stopPropagation(); loadPage('survey-rebuild', 'survey_rbl_page.php', 'Survey Rebuild', this)">
                <i class="bi bi-clipboard2-pulse-fill"></i> Survey Rebuild
              </button>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- ── SUMMARY CLOSURE ── -->
      <?php if ($show_closure): ?>
        <div class="nav-group" id="group-closure">
          <button class="nav-group-header" onclick="toggleGroup('closure')">
            <div class="nav-group-left">
              <i class="bi bi-clipboard2-check-fill"></i>
              <span class="nav-group-label">Summary Closure</span>
            </div>
            <i class="bi bi-chevron-down nav-chevron"></i>
          </button>
          <div class="nav-children" id="children-closure">
            <button class="nav-child" id="nav-survey-closure" onclick="event.stopPropagation(); loadPage('survey-closure', 'survey_closure_page.php', 'Closure SPL-FO2', this)">
              <i class="bi bi-clipboard2-check"></i> Closure SPL-FO2
            </button>
          </div>
        </div>
      <?php endif; ?>

      <!-- ── WORK ORDER (Super Admin) ── -->
      <?php if ($is_super_admin): ?>
      <div class="nav-group" id="group-wo">
        <button class="nav-group-header" onclick="toggleGroup('wo')">
          <div class="nav-group-left">
            <i class="bi bi-check2-square"></i>
            <span class="nav-group-label">Work Order</span>
          </div>
          <i class="bi bi-chevron-down nav-chevron"></i>
        </button>
        <div class="nav-children" id="children-wo">
          <button class="nav-child" id="nav-wo-approval" onclick="event.stopPropagation(); loadPage('wo-approval', '../admin_wo/wo_approval.php', 'Work Order Approval', this)">
            <i class="bi bi-clipboard2-check-fill"></i> Work Order Approval
          </button>
          <button class="nav-child" id="nav-user-wo" onclick="event.stopPropagation(); loadPage('user-wo', '../admin_wo/user_wo.php', 'User Management WO', this)">
            <i class="bi bi-person-badge-fill"></i> User WO
          </button>
        </div>
      </div>
      <?php endif; ?>

      <!-- ── USER MANAGEMENT ── -->
      <?php if (!$is_vendor_closure): ?>
      <div class="nav-group" id="group-usermgmt">
        <button class="nav-group-header" onclick="toggleGroup('usermgmt')">
          <div class="nav-group-left">
            <i class="bi bi-people-fill"></i>
            <span class="nav-group-label">User Management</span>
          </div>
          <i class="bi bi-chevron-down nav-chevron"></i>
        </button>
        <div class="nav-children" id="children-usermgmt">
          <?php if ($show_b2s): ?>
            <button class="nav-child" id="nav-user-b2s" onclick="event.stopPropagation(); loadPage('user-b2s', 'user_b2s.php', 'User Management B2S', this)">
              <i class="bi bi-person-badge-fill"></i> User B2S
            </button>
          <?php endif; ?>
          <?php if ($show_rbl): ?>
            <button class="nav-child" id="nav-user-rbl" onclick="event.stopPropagation(); loadPage('user-rbl', 'user_rbl.php', 'User Management RBL', this)">
              <i class="bi bi-person-badge"></i> User Rebuild
            </button>
          <?php endif; ?>
          <?php if ($has_full_access): ?>
            <button class="nav-child" id="nav-user-survey" onclick="event.stopPropagation(); loadPage('user-survey', 'user_survey.php', 'User Management Survey', this)">
              <i class="bi bi-person-lines-fill"></i> User Survey
            </button>
            <button class="nav-child" id="nav-user-closure" onclick="event.stopPropagation(); loadPage('user-closure', 'user_closure.php', 'User Management Closure', this)">
              <i class="bi bi-person-vcard"></i> User Closure
            </button>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- ── SURVEYOR MANAGEMENT ── -->
      <?php if ($has_full_access): ?>
        <div class="nav-group" id="group-surveyormgmt">
          <button class="nav-group-header" id="nav-surveyor-mgmt" onclick="loadPage('surveyor-mgmt', 'surveyor_management.php', 'Surveyor Management', this)">
            <div class="nav-group-left">
              <i class="bi bi-person-vcard-fill"></i>
              <span class="nav-group-label">Surveyor Management</span>
            </div>
          </button>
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
          <div class="topbar-title" id="topbar-title">Admin Panel</div>
          <div class="topbar-breadcrumb" id="topbar-breadcrumb" style="display:none;">
            Admin &rsaquo; <span id="topbar-section">—</span>
          </div>
        </div>
      </div>
      <div class="topbar-right">
        <?php if ($is_admin_closure || $is_pm_closure || $is_vendor_closure): ?>
          <div class="notif-wrap" id="notif-wrap">
            <button type="button" class="notif-bell" id="notif-bell" title="Notifikasi">
              <i class="bi bi-bell-fill"></i>
              <span class="notif-badge" id="notif-badge">0</span>
            </button>
            <div class="notif-panel" id="notif-panel">
              <div class="notif-head">Notifikasi <small id="notif-sub"></small></div>
              <div class="notif-list" id="notif-list"><div class="notif-empty">Memuat...</div></div>
            </div>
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
          <i class="bi bi-grid-3x3-gap-fill"></i>
        </div>
        <div class="welcome-title">Selamat datang, <?= htmlspecialchars($username) ?>!</div>
        <div class="welcome-sub">
          Pilih menu di sidebar kiri untuk mulai mengelola data.
          <?php if ($is_admin): ?>
            Anda memiliki akses lihat ke Summary, BAUT List, Summary Survey, User Management, dan Surveyor Management (tanpa approval).
          <?php elseif ($has_full_access): ?>
            Anda memiliki akses penuh ke semua modul B2S, RBL, dan Closure.
          <?php elseif ($is_vendor_closure): ?>
            Anda memiliki akses ke modul Closure untuk vendor Anda.
          <?php endif; ?>
        </div>
        <div class="welcome-chips">
          <?php if ($show_b2s): ?>
            <button class="welcome-chip" onclick="loadPage('summary-b2s','summary_b2s.php','Summary B2S', document.getElementById('nav-summary-b2s'))">
              <i class="bi bi-bar-chart-fill"></i> Summary BAUT B2S
            </button>
            <button class="welcome-chip" onclick="loadPage('baut-b2s','baut_b2s.php','BAUT List B2S', document.getElementById('nav-baut-b2s'))">
              <i class="bi bi-file-earmark-check-fill"></i> BAUT List B2S
            </button>
            <button class="welcome-chip" onclick="loadPage('user-b2s','user_b2s.php','User Management B2S', document.getElementById('nav-user-b2s'))">
              <i class="bi bi-person-badge-fill"></i> User B2S
            </button>
            <button class="welcome-chip" onclick="loadPage('survey-b2s','survey_b2s_page.php','Survey B2S', document.getElementById('nav-survey-b2s'))">
              <i class="bi bi-clipboard2-check-fill"></i> Survey B2S
            </button>
          <?php endif; ?>
          <?php if ($show_rbl): ?>
            <button class="welcome-chip" onclick="loadPage('summary-rbl','summary_rbl.php','Summary RBL', document.getElementById('nav-summary-rbl'))">
              <i class="bi bi-bar-chart-line-fill"></i> Summary BAUT Rebuild
            </button>
            <button class="welcome-chip" onclick="loadPage('baut-rbl','baut_rbl.php','BAUT List RBL', document.getElementById('nav-baut-rbl'))">
              <i class="bi bi-file-earmark-check"></i> BAUT List Rebuild
            </button>
            <button class="welcome-chip" onclick="loadPage('user-rbl','user_rbl.php','User Management RBL', document.getElementById('nav-user-rbl'))">
              <i class="bi bi-person-badge"></i> User Rebuild
            </button>
            <button class="welcome-chip" onclick="loadPage('survey-rebuild','survey_rbl_page.php','Survey Rebuild', document.getElementById('nav-survey-rebuild'))">
              <i class="bi bi-clipboard2-pulse-fill"></i> Survey Rebuild
            </button>
            <button class="welcome-chip" onclick="loadPage('survey-closure','survey_closure_page.php','Closure SPL-FO2', document.getElementById('nav-survey-closure'))">
              <i class="bi bi-clipboard2-check"></i> Closure SPL-FO2
            </button>
          <?php endif; ?>
          <?php if ($is_super_admin): ?>
            <button class="welcome-chip" onclick="loadPage('wo-approval','../admin_wo/wo_approval.php','Work Order Approval', document.getElementById('nav-wo-approval'))">
              <i class="bi bi-clipboard2-check-fill"></i> Work Order Approval
            </button>
            <button class="welcome-chip" onclick="loadPage('user-wo','../admin_wo/user_wo.php','User Management WO', document.getElementById('nav-user-wo'))">
              <i class="bi bi-people-fill"></i> User WO
            </button>
          <?php endif; ?>
          <?php if ($is_vendor_closure): ?>
            <button class="welcome-chip" onclick="loadPage('survey-closure','survey_closure_page.php','Closure SPL-FO2', document.getElementById('nav-survey-closure'))">
              <i class="bi bi-clipboard2-check"></i> Closure SPL-FO2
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
    if (!sessionStorage.getItem('tab_active')) {
      window.location.href = '../../login.php';
    }
    const INACTIVE_MS = 15 * 60 * 1000;
    let inactiveTimer;

    function resetTimer() {
      clearTimeout(inactiveTimer);
      inactiveTimer = setTimeout(() => showSessionExpired('Session expired due to 15 minutes of inactivity.'), INACTIVE_MS);
    }
    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(ev => document.addEventListener(ev, resetTimer, true));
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
      fetch('../logout.php', {
        method: 'POST',
        keepalive: true
      });
      window.location.href = '../../login.php';
    }

    // ── SIDEBAR TOGGLE ──
    function toggleSidebar() {
      const sidebar = document.getElementById('sidebar');
      const mainWrap = document.getElementById('main-wrap');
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
      const header = document.querySelector(`#group-${groupId} .nav-group-header`);
      const children = document.getElementById(`children-${groupId}`);
      const isOpen = openGroups.has(groupId);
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

    // Auto-open group that contains the currently active item
    function openGroupOf(navId) {
      const groupMap = {
        'nav-summary-b2s': 'summary',
        'nav-summary-rbl': 'summary',
        'nav-baut-b2s': 'baut',
        'nav-baut-rbl': 'baut',
        'nav-user-b2s': 'usermgmt',
        'nav-user-rbl': 'usermgmt',
        'nav-survey-b2s': 'surveysum',
        'nav-survey-rebuild': 'surveysum',
        'nav-survey-closure': 'closure',
        'nav-user-survey': 'usermgmt',
        'nav-user-closure': 'usermgmt',
      };
      const gid = groupMap[navId];
      if (!gid) return;
      // Only OPEN the group, never close it when navigating
      if (!openGroups.has(gid)) {
        openGroups.add(gid);
        const header = document.querySelector(`#group-${gid} .nav-group-header`);
        const children = document.getElementById(`children-${gid}`);
        if (header) header.classList.add('open');
        if (children) children.classList.add('open');
      }
    }

    // ── PAGE LOADER ──
    let currentNavBtn = null;

    function loadPage(pageId, file, title, btn) {
      // Update active nav button
      if (currentNavBtn) currentNavBtn.classList.remove('active');
      currentNavBtn = btn;
      if (btn) {
        btn.classList.add('active');
        openGroupOf(btn.id);
        // Mark parent group header as has-active
        document.querySelectorAll('.nav-group-header').forEach(h => h.classList.remove('has-active'));
        const group = btn.closest('.nav-group');
        if (group) group.querySelector('.nav-group-header').classList.add('has-active');
      }

      // Update topbar
      const topbarTitle = document.getElementById('topbar-title');
      const topbarBreadcrumb = document.getElementById('topbar-breadcrumb');
      const topbarSection = document.getElementById('topbar-section');
      if (topbarTitle) topbarTitle.textContent = title;
      if (topbarBreadcrumb) topbarBreadcrumb.style.display = 'block';
      if (topbarSection) topbarSection.textContent = title;

      // Hide welcome, show iframe
      const welcome = document.getElementById('welcome-screen');
      if (welcome) welcome.style.display = 'none';
      const iframe = document.getElementById('content-iframe');
      if (iframe) {
        iframe.style.display = 'block';
        iframe.src = 'about:blank'; // cancel request lama
        requestAnimationFrame(() => {
          iframe.src = file; // set src baru di frame berikutnya
        });
      }

      // Persist last page in sessionStorage
      sessionStorage.setItem('admin_last_page', JSON.stringify({
        pageId,
        file,
        title,
        navId: btn ? btn.id : null
      }));
    }


    // ── CLOSURE NOTIFICATION BELL ──
    <?php if ($is_admin_closure || $is_pm_closure || $is_vendor_closure): ?>
    (function() {
      const API = '../../API/admin/survey/';
      const POLL_MS = 60000;
      const $ = id => document.getElementById(id);
      let state = { role: '', items: [] };

      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

      function render() {
        const unread = state.items.filter(i => !i.is_read).length;
        const b = $('notif-badge');
        b.textContent = unread > 99 ? '99+' : unread;
        b.style.display = unread ? 'flex' : 'none';
        $('notif-sub').textContent = state.role === 'vendor'
          ? (unread ? unread + ' belum dibaca' : 'Semua sudah dibaca')
          : (unread ? unread + ' menunggu tindakan' : '');
        const l = $('notif-list');
        if (!state.items.length) { l.innerHTML = '<div class="notif-empty">Tidak ada notifikasi</div>'; return; }
        l.innerHTML = state.items.map(i => `
          <div class="notif-item ${i.is_read ? 'is-read' : 'is-unread'} kind-${esc(i.kind)}"
               data-key="${esc(i.key)}" data-closure="${esc(i.closure_id)}" data-tracing="${esc(i.tracing_id)}" data-kind="${esc(i.kind)}">
            <div class="notif-title">${esc(i.title)}</div>
            <div class="notif-msg">${esc(i.message)}</div>
            <div class="notif-time">${esc(i.at)}</div>
          </div>`).join('');
      }

      async function load() {
        try {
          const r = await (await fetch(API + 'get_closure_notifications.php')).json();
          if (r.success) { state = { role: r.role, items: r.items }; render(); }
        } catch (e) { /* coba lagi di polling berikutnya */ }
      }

      async function markRead(keys) {
        if (state.role !== 'vendor' || !keys.length) return;
        state.items.forEach(i => { if (keys.includes(i.key)) i.is_read = true; });
        render();
        try {
          await fetch(API + 'mark_closure_notifications_read.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ keys })
          });
        } catch (e) {}
      }

      let readTimer;
      function togglePanel(open) {
        const p = $('notif-panel'), bell = $('notif-bell');
        const willOpen = open === undefined ? !p.classList.contains('open') : open;
        p.classList.toggle('open', willOpen);
        bell.classList.toggle('open', willOpen);
        clearTimeout(readTimer);
        if (willOpen) {
          load();
          // Vendor: yang tampil di panel dianggap sudah dilihat (badge turun, item tetap ada)
          readTimer = setTimeout(() => markRead(state.items.filter(i => !i.is_read).map(i => i.key)), 1200);
        }
      }

      $('notif-bell').addEventListener('click', e => { e.stopPropagation(); togglePanel(); });
      document.addEventListener('click', e => { if (!e.target.closest('#notif-wrap')) togglePanel(false); });

      $('notif-list').addEventListener('click', ev => {
        const el = ev.target.closest('.notif-item');
        if (!el) return;
        markRead([el.dataset.key]);
        togglePanel(false);
        openInSurveyClosure({ closure_id: el.dataset.closure, tracing_id: el.dataset.tracing, kind: el.dataset.kind });
      });

      // Buka halaman Survey Closure lalu minta iframe membuka popup closure terkait
      function openInSurveyClosure(target) {
        const iframe = $('content-iframe');
        const onSurveyClosure = iframe && iframe.style.display !== 'none' &&
          (iframe.getAttribute('src') || '').indexOf('survey_closure_page.php') !== -1;
        if (onSurveyClosure && iframe.contentWindow) {
          iframe.contentWindow.postMessage({ type: 'closure-notif-open', target }, '*');
          return;
        }
        // halaman belum dibuka → simpan target, halaman akan memintanya saat siap
        sessionStorage.setItem('closure_notif_target', JSON.stringify(target));
        loadPage('survey-closure', 'survey_closure_page.php', 'Closure SPL-FO2', $('nav-survey-closure'));
      }

      // iframe meminta target yang tertunda setelah datanya selesai dimuat
      window.addEventListener('message', ev => {
        if (!ev.data || ev.data.type !== 'closure-notif-ready') return;
        const raw = sessionStorage.getItem('closure_notif_target');
        if (!raw) return;
        sessionStorage.removeItem('closure_notif_target');
        const iframe = $('content-iframe');
        if (iframe && iframe.contentWindow) {
          iframe.contentWindow.postMessage({ type: 'closure-notif-open', target: JSON.parse(raw) }, '*');
        }
      });

      // refresh badge setelah ada aksi di dalam iframe (approve/reject/request)
      window.addEventListener('message', ev => {
        if (ev.data && ev.data.type === 'closure-notif-refresh') load();
      });

      load();
      setInterval(load, POLL_MS);
    })();
    <?php endif; ?>

    // Restore last visited page on reload
    (function() {
      const saved = sessionStorage.getItem('admin_last_page');
      if (!saved) return;
      try {
        const {
          file,
          title,
          navId
        } = JSON.parse(saved);
        const btn = navId ? document.getElementById(navId) : null;
        if (btn) loadPage(null, file, title, btn);
      } catch (e) {
        /* ignore */ }
    })();
  </script>

</body>

</html>