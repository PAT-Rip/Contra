<?php
if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

$access = $_SESSION['access'] ?? '';
$is_super_admin = false;
$is_admin_cqt   = ($access === 'Admin (CQT)');

if (empty($_SESSION['user_id']) || !$is_admin_cqt) {
    header('Location: ../../login.php');
    exit;
}

$username  = $_SESSION['username'];
$role_label = 'Admin (CQT)';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin CQT — CONTRA</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --primary:      #1c2b45;
      --primary-dark: #101a2c;
      --accent:       #3457d5;
      --accent-dark:  #2542ab;
      --accent-soft:  #eaeffc;
      --success:      #1f9d6b;
      --success-soft: #e9f9f2;
      --danger:       #d33a3a;
      --danger-soft:  #fbeded;
      --text:         #1a2130;
      --muted:        #667085;
      --border:       #e3e7ee;
      --surface:      #f6f7fa;
      --white:        #ffffff;
    }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--surface); color: var(--text); min-height: 100vh; display: flex; }
    .sidebar { width: 240px; background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%); min-height: 100vh; position: fixed; left: 0; top: 0; display: flex; flex-direction: column; z-index: 100; box-shadow: 4px 0 24px rgba(16,26,44,.16); transition: width .25s ease; overflow: hidden; }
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
    .nav-child.active { background: var(--accent); color: #fff; font-weight: 700; box-shadow: 0 3px 10px rgba(52,87,213,.35); }
    .sidebar.collapsed .nav-group-label, .sidebar.collapsed .nav-chevron { display: none; }
    .sidebar.collapsed .nav-group-header { justify-content: center; padding: 10px 0; margin: 0; width: 60px; border-radius: 0; }
    .sidebar.collapsed .nav-group-left { gap: 0; }
    .sidebar.collapsed .nav-children { display: none !important; }
    .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(255,255,255,.08); }
    .sidebar-user { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 10px; background: rgba(255,255,255,.06); }
    .sidebar-avatar { width: 32px; height: 32px; background: var(--accent); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800; color: #fff; flex-shrink: 0; }
    .sidebar-username { font-size: 12.5px; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; transition: opacity .2s; }
    .sidebar-role { font-size: 10px; color: rgba(255,255,255,.4); transition: opacity .2s; }
    .sidebar.collapsed .sidebar-username, .sidebar.collapsed .sidebar-role { display: none; }
    .sidebar.collapsed .sidebar-user { justify-content: center; padding: 8px; }
    .super-badge { display: inline-block; font-size: 9px; font-weight: 700; background: linear-gradient(135deg,#c8901f,#8a5a12); color: #fff; border-radius: 4px; padding: 1px 5px; letter-spacing: .3px; margin-left: 4px; vertical-align: middle; }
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
    .page-content { flex: 1; display: flex; flex-direction: column; padding: 0; }
    .content-iframe { flex: 1; border: none; width: 100%; min-height: calc(100vh - 56px); display: block; }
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
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <img src="../../assets/img/contra_logo.png" alt="CONTRA" id="sidebar-logo-img" onerror="this.src='../../assets/img/contra_icon.png'">
      <div class="sidebar-logo-sub">Admin Panel CQT</div>
    </div>
    <nav class="sidebar-nav">
      <div class="sidebar-section-label">Menu</div>
      <div class="nav-group" id="group-surveysum">
        <button class="nav-group-header" onclick="toggleGroup('surveysum')">
          <div class="nav-group-left"><i class="bi bi-clipboard2-data-fill"></i><span class="nav-group-label">Summary Survey</span></div>
          <i class="bi bi-chevron-down nav-chevron"></i>
        </button>
        <div class="nav-children" id="children-surveysum">
          <button class="nav-child" id="nav-survey-cqt" onclick="event.stopPropagation(); loadPage('survey-cqt', 'survey_cqt_page.php', 'Survey CQT', this)">
            <i class="bi bi-clipboard2-check-fill"></i> Survey CQT
          </button>
        </div>
      </div>
      <div class="nav-group" id="group-usermgmt">
        <button class="nav-group-header" onclick="toggleGroup('usermgmt')">
          <div class="nav-group-left"><i class="bi bi-people-fill"></i><span class="nav-group-label">User Management</span></div>
          <i class="bi bi-chevron-down nav-chevron"></i>
        </button>
        <div class="nav-children" id="children-usermgmt">
          <button class="nav-child" id="nav-user-cqt" onclick="event.stopPropagation(); loadPage('user-cqt', 'user_cqt.php', 'User CQT', this)">
            <i class="bi bi-person-lines-fill"></i> User CQT
          </button>
        </div>
      </div>
      <div class="nav-group" id="group-surveyormgmt">
        <button class="nav-group-header" id="nav-surveyor-mgmt" onclick="loadPage('surveyor-mgmt', 'surveyor_management_cqt.php', 'Surveyor Management', this)">
          <div class="nav-group-left"><i class="bi bi-person-vcard-fill"></i><span class="nav-group-label">Surveyor Management</span></div>
        </button>
      </div>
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

  <div class="main-wrap" id="main-wrap">
    <header class="topbar">
      <div class="topbar-left">
        <button class="btn-toggle-sidebar" onclick="toggleSidebar()" id="sidebar-toggle-btn" title="Toggle Sidebar">
          <i class="bi bi-list"></i>
        </button>
        <div>
          <div class="topbar-title" id="topbar-title">Admin CQT Panel</div>
          <div class="topbar-breadcrumb" id="topbar-breadcrumb" style="display:none;">
            Admin &rsaquo; <span id="topbar-section">—</span>
          </div>
        </div>
      </div>
      <div>
        <a href="../logout.php" class="btn-logout"><i class="bi bi-box-arrow-right"></i> Logout</a>
      </div>
    </header>

    <main class="page-content" id="page-content">
      <div class="welcome-screen" id="welcome-screen">
        <div class="welcome-icon"><i class="bi bi-grid-3x3-gap-fill"></i></div>
        <div class="welcome-title">Selamat datang, <?= htmlspecialchars($username) ?>!</div>
        <div class="welcome-sub">
          Pilih menu di sidebar kiri untuk mulai mengelola Survey CQT.
        </div>
        <div class="welcome-chips">
          <button class="welcome-chip" onclick="loadPage('survey-cqt','survey_cqt_page.php','Survey CQT', document.getElementById('nav-survey-cqt'))">
            <i class="bi bi-clipboard2-check-fill"></i> Survey CQT
          </button>
        </div>
      </div>
      <iframe class="content-iframe" id="content-iframe" src="" style="display:none;" allowfullscreen></iframe>
    </main>
  </div>

  <script>
    if (!sessionStorage.getItem('tab_active')) { window.location.href = '../../login.php'; }
    const INACTIVE_MS = 15 * 60 * 1000;
    let inactiveTimer;
    function resetTimer() { clearTimeout(inactiveTimer); inactiveTimer = setTimeout(() => showSessionExpired('Session expired due to 15 minutes of inactivity.'), INACTIVE_MS); }
    ['mousemove','keydown','click','scroll','touchstart'].forEach(ev => document.addEventListener(ev, resetTimer, true));
    resetTimer();
    function showSessionExpired(msg) {
      const ov = document.createElement('div');
      ov.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,.7);display:flex;align-items:center;justify-content:center;';
      ov.innerHTML = `<div style="background:#fff;border-radius:14px;padding:32px 28px;text-align:center;max-width:340px;width:90%;box-shadow:0 20px 50px rgba(16,26,44,.25);"><i class="bi bi-clock-history" style="font-size:34px;color:#d33a3a;"></i><p style="font-size:16px;font-weight:700;margin:16px 0 8px;color:#1a2130;">${msg}</p><p style="font-size:13px;color:#667085;margin-bottom:20px;">Please sign in again to continue.</p><button onclick="doLogout()" style="padding:10px 24px;background:#3457d5;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;">Back to Login</button></div>`;
      document.body.appendChild(ov);
    }
    function doLogout() { sessionStorage.removeItem('tab_active'); fetch('../logout.php', { method: 'POST', keepalive: true }); window.location.href = '../../login.php'; }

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

    const openGroups = new Set();
    function toggleGroup(groupId) {
      const header   = document.querySelector(`#group-${groupId} .nav-group-header`);
      const children = document.getElementById(`children-${groupId}`);
      const isOpen   = openGroups.has(groupId);
      if (isOpen) { openGroups.delete(groupId); header.classList.remove('open'); children.classList.remove('open'); }
      else { openGroups.add(groupId); header.classList.add('open'); children.classList.add('open'); }
    }
    function openGroupOf(navId) {
      const map = { 'nav-survey-cqt': 'surveysum', 'nav-user-cqt': 'usermgmt' };
      const gid = map[navId];
      if (!gid) return;
      if (!openGroups.has(gid)) {
        openGroups.add(gid);
        const header   = document.querySelector(`#group-${gid} .nav-group-header`);
        const children = document.getElementById(`children-${gid}`);
        if (header) header.classList.add('open');
        if (children) children.classList.add('open');
      }
    }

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
        requestAnimationFrame(() => { iframe.src = file; });
      }
      sessionStorage.setItem('admin_last_page', JSON.stringify({ pageId, file, title, navId: btn ? btn.id : null }));
    }
    (function() {
      const saved = sessionStorage.getItem('admin_last_page');
      if (!saved) return;
      try {
        const { file, title, navId } = JSON.parse(saved);
        const btn = navId ? document.getElementById(navId) : null;
        if (btn) loadPage(null, file, title, btn);
      } catch(e) {}
    })();
  </script>
</body>
</html>