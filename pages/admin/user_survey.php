<?php
if (session_status() === PHP_SESSION_NONE) {
  ini_set('session.cookie_lifetime', 0);
  ini_set('session.gc_maxlifetime', 300);
  session_start();
}
require_once __DIR__ . '/../../backend/access_helper.php';

$access_ui = normalize_access_label($_SESSION['access'] ?? '');
if (empty($_SESSION['user_id']) || !in_array($access_ui, ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'], true)) {
  header('Location: ../../login.php');
  exit;
}
// Opsi "Super Admin" hanya tersedia untuk user dengan akses Super Admin.
$can_assign_super_admin = ($access_ui === 'Super Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management Survey — CONTRA</title>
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
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--surface); color: var(--text); min-height: 100vh; }
    .page-content { padding: 28px; }
    .page-header { margin-bottom: 24px; display:flex; align-items:center; justify-content:space-between; }
    .page-header-label { font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .8px; margin-bottom: 4px; }
    .page-header-title { font-size: 22px; font-weight: 800; color: var(--text); letter-spacing: -.4px; }

    .card { background: var(--white); border-radius: 14px; border: 1px solid var(--border); box-shadow: 0 2px 12px rgba(47,79,111,.06); }
    .card-header { padding: 18px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
    .card-title { font-size: 14px; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 8px; }
    .card-title i { color: var(--accent); }
    .card-count { font-size: 12px; background: var(--accent-soft); color: var(--accent-dark); border-radius: 100px; padding: 2px 10px; font-weight: 700; }

    .table-wrap { overflow-x: auto; overflow-y: auto; max-height: 600px; }
    table { width: 100%; border-collapse: collapse; }
    thead tr { background: #f0f5fa; }
    th { padding: 11px 16px; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; text-align: left; white-space: nowrap; border-bottom: 1px solid var(--border); user-select: none; position: sticky; top: 0; z-index: 2; background: #f0f5fa; }
    td { padding: 12px 16px; font-size: 13px; color: var(--text); border-bottom: 1px solid #f0f4f8; white-space: nowrap; }
    tr:last-child td { border-bottom: none; }
    tbody tr { transition: background .12s; }
    tbody tr:hover { background: #f8fbff; }

    .badge { display: inline-block; padding: 2px 10px; border-radius: 100px; font-size: 11px; font-weight: 700; }
    .badge-admin  { background: #f0e8fe; color: #5e3da8; }
    .badge-def    { background: #e8eef4; color: var(--primary); }
    .badge-b2s    { background: #e8f4fd; color: #1a6fb3; }
    .badge-rbl    { background: #fff3e0; color: #b05e0d; }
    .badge-both   { background: #edfaf6; color: #138f74; }

    .skeleton-row td { padding: 14px 16px; }
    .skel { height: 13px; border-radius: 6px; background: linear-gradient(90deg, #eef2f7 25%, #e2e8f0 50%, #eef2f7 75%); background-size: 200% 100%; animation: shimmer 1.4s infinite; }
    @keyframes shimmer { to { background-position: -200% 0; } }

    .no-data { text-align: center; color: var(--muted); padding: 40px 20px !important; }
    .no-data i { font-size: 28px; display: block; margin-bottom: 10px; opacity: .4; }

    .btn-primary { display:inline-flex; align-items:center; gap:6px; padding:8px 16px; border-radius:8px; background:var(--accent); border:none; color:#fff; font-size:13px; font-weight:600; cursor:pointer; font-family:inherit; transition:background .15s; }
    .btn-primary:hover { background:var(--accent-dark); }
    .btn-icon { display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; border:none; border-radius:6px; background:#edf2ff; color:#3b5bdb; cursor:pointer; transition:all .15s; }
    .btn-icon:hover { background:#3b5bdb; color:#fff; }
    .btn-icon.btn-del { background:#fef2f2; color:#dc2626; }
    .btn-icon.btn-del:hover { background:#dc2626; color:#fff; }
    .action-btns { display:flex; gap:6px; }

    .modal-overlay { position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,.65); display:none; align-items:center; justify-content:center; padding:20px; }
    .modal-overlay.show { display:flex; }
    .modal-card { background:#fff; border-radius:16px; width:100%; max-width:520px; max-height:90vh; overflow-y:auto; box-shadow:0 24px 64px rgba(0,0,0,.3); }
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

    .radio-group { display:flex; flex-wrap:wrap; gap:8px; }
    .radio-item input[type=radio] { display:none; }
    .radio-item label { display:inline-flex; align-items:center; padding:6px 12px; border:1.5px solid var(--border); border-radius:8px; font-size:13px; font-weight:500; cursor:pointer; color:var(--muted); transition:all .15s; background:#fafbfc; }
    .radio-item input[type=radio]:checked + label { border-color:var(--accent); background:var(--accent-soft); color:var(--accent-dark); font-weight:700; }
    .radio-item label:hover { border-color:var(--accent); color:var(--accent-dark); }

    .vendor-section { display:none; }
    .vendor-section.show { display:block; }

    .vendor-admin-info { display:none; align-items:center; gap:8px; background:#f0e8fe; border:1px solid #d4b8f7; border-radius:8px; padding:10px 14px; font-size:13px; color:#5e3da8; margin-bottom:16px; }
    .vendor-admin-info.show { display:flex; }
    .vendor-admin-info i { font-size:14px; flex-shrink:0; }

    /* Access type info banner */
    .access-info { display:none; align-items:center; gap:8px; border-radius:8px; padding:10px 14px; font-size:12.5px; font-weight:500; margin-bottom:0; }
    .access-info.show { display:flex; }
    .access-info.b2s  { background:#e8f4fd; border:1px solid #b3d8f5; color:#1a6fb3; }
    .access-info.rbl  { background:#fff3e0; border:1px solid #f5c97f; color:#b05e0d; }
    .access-info.both { background:#edfaf6; border:1px solid #a8e8d8; color:#138f74; }

    .alert { padding:10px 14px; border-radius:8px; font-size:13px; font-weight:500; margin-bottom:12px; display:none; }
    .alert.show { display:flex; align-items:center; gap:8px; }
    .alert-err { background:#fdf2f2; border:1px solid #f5c5c5; color:#d94f4f; }
    .alert-ok  { background:#edfaf6; border:1px solid #a8e8d8; color:#138f74; }

    .btn-save { padding:9px 20px; border-radius:8px; background:var(--accent); border:none; color:#fff; font-size:13px; font-weight:700; cursor:pointer; font-family:inherit; transition:background .15s; }
    .btn-save:hover { background:var(--accent-dark); }
    .btn-save:disabled { opacity:.5; cursor:not-allowed; }
    .btn-cancel { padding:9px 16px; border-radius:8px; background:#f0f4f8; border:none; color:var(--muted); font-size:13px; font-weight:600; cursor:pointer; font-family:inherit; transition:background .15s; }
    .btn-cancel:hover { background:#e2e8f0; }

    .divider { border:none; border-top:1px solid var(--border); margin: 4px 0 16px; }

    /* Vendor filter dropdown */
    .filter-group { position: relative; }
    .filter-btn {
      display:inline-flex; align-items:center; gap:7px; padding:8px 14px;
      border:1.5px solid var(--border); border-radius:8px; background:#fff;
      color:var(--text); font-size:13px; font-weight:600; cursor:pointer;
      font-family:inherit; transition:all .15s;
    }
    .filter-btn:hover { border-color:var(--accent); color:var(--accent-dark); }
    .filter-btn.active { border-color:var(--accent); background:var(--accent-soft); color:var(--accent-dark); }
    .filter-btn .filter-badge {
      background:var(--accent); color:#fff; font-size:10.5px; font-weight:700;
      border-radius:100px; padding:1px 7px; line-height:1.5;
    }
    .filter-btn i.bi-chevron-down { font-size:11px; transition:transform .15s; }
    .filter-btn.active i.bi-chevron-down { transform:rotate(180deg); }

    .filter-panel {
      display:none; position:absolute; top:calc(100% + 6px); right:0; z-index:20;
      width:230px; background:#fff; border:1px solid var(--border); border-radius:12px;
      box-shadow:0 12px 32px rgba(47,79,111,.16); overflow:hidden;
    }
    .filter-panel.show { display:block; }
    .filter-panel-head {
      display:flex; align-items:center; justify-content:space-between;
      padding:10px 14px; border-bottom:1px solid var(--border);
    }
    .filter-panel-head span { font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.4px; }
    .filter-panel-head button {
      border:none; background:none; color:var(--accent-dark); font-size:11.5px;
      font-weight:700; cursor:pointer; font-family:inherit; padding:2px 4px;
    }
    .filter-panel-head button:hover { text-decoration:underline; }
    .filter-panel-list { max-height:240px; overflow-y:auto; padding:6px 4px; }
    .filter-option {
      display:flex; align-items:center; gap:9px; padding:7px 10px; border-radius:7px;
      cursor:pointer; font-size:13px; color:var(--text); transition:background .12s;
    }
    .filter-option:hover { background:#f4f7fb; }
    .filter-option input[type=checkbox] { accent-color: var(--accent); width:15px; height:15px; cursor:pointer; flex-shrink:0; }
    .filter-panel-empty { padding:16px 14px; font-size:12.5px; color:var(--muted); text-align:center; }
  </style>
</head>

<body>
  <main class="page-content">
    <div class="page-header">
      <div>
        <div class="page-header-label">Admin — Survey</div>
        <div class="page-header-title">User Management</div>
      </div>
      <button class="btn-primary" onclick="openCreateUser()">
        <i class="bi bi-person-plus-fill"></i> Add User
      </button>
    </div>
    <div class="card">
      <div class="card-header">
        <div class="card-title">
          <i class="bi bi-people-fill"></i>
          User List (Survey)
          <span class="card-count" id="user-count-badge">—</span>
        </div>
        <div class="filter-group" id="vendor-filter-group">
          <button type="button" class="filter-btn" id="vendor-filter-btn" onclick="toggleVendorFilterPanel()">
            <i class="bi bi-funnel"></i> Vendor
            <span class="filter-badge" id="vendor-filter-badge" style="display:none;"></span>
            <i class="bi bi-chevron-down"></i>
          </button>
          <div class="filter-panel" id="vendor-filter-panel">
            <div class="filter-panel-head">
              <span>Filter Vendor</span>
              <button type="button" onclick="clearVendorFilter()">Clear</button>
            </div>
            <div class="filter-panel-list" id="vendor-filter-list">
              <div class="filter-panel-empty">Loading...</div>
            </div>
          </div>
        </div>
      </div>
      <div class="table-wrap">
        <table id="user-table">
          <thead>
            <tr>
              <th>No</th>
              <th>Username</th>
              <th>Access</th>
              <th>Vendor</th>
              <th>Last Login</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="user-table-body">
            <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:110px"></div></td><td><div class="skel" style="width:60px"></div></td><td><div class="skel" style="width:120px"></div></td><td><div class="skel" style="width:80px"></div></td></tr>
            <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:80px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:50px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:80px"></div></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <!-- ── MODAL ── -->
  <div class="modal-overlay" id="user-modal">
    <div class="modal-card">
      <div class="modal-header">
        <div class="modal-title" id="modal-title">Add User</div>
        <button class="modal-close" onclick="closeUserModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-err" id="modal-alert-err"><i class="bi bi-exclamation-circle-fill"></i><span id="modal-err-text"></span></div>
        <div class="alert alert-ok"  id="modal-alert-ok"><i class="bi bi-check-circle-fill"></i><span id="modal-ok-text"></span></div>

        <input type="hidden" id="modal-orig-username">

        <div class="form-group">
          <label>Username</label>
          <input type="text" class="form-control" id="modal-username" placeholder="Enter username..." oninput="checkModalChange()">
        </div>
        <div class="form-group">
          <label>Password <span id="pw-hint" style="font-weight:400;text-transform:none;color:var(--muted);font-size:11px;">(leave empty if no change)</span></label>
          <input type="password" class="form-control" id="modal-password" placeholder="Enter password..." oninput="checkModalChange()">
        </div>

        <!-- Access selection -->
        <div class="form-group">
          <label>Access</label>
          <div class="radio-group" id="radio-access">
            <div class="radio-item">
              <input type="radio" name="modal-access" id="ac-survey-b2s" value="Survey (B2S)" onchange="onAccessChange()">
              <label for="ac-survey-b2s">Survey (B2S)</label>
            </div>
            <div class="radio-item">
              <input type="radio" name="modal-access" id="ac-survey-both" value="Survey (Both)" onchange="onAccessChange()">
              <label for="ac-survey-both">Survey (Both)</label>
            </div>
            <div class="radio-item">
              <input type="radio" name="modal-access" id="ac-survey-rbl" value="Survey (RBL)" onchange="onAccessChange()">
              <label for="ac-survey-rbl">Survey (RBL)</label>
            </div>
            <div class="radio-item">
              <input type="radio" name="modal-access" id="ac-admin" value="Admin" onchange="onAccessChange()">
              <label for="ac-admin">Admin</label>
            </div>
            <?php if ($can_assign_super_admin): ?>
            <div class="radio-item">
              <input type="radio" name="modal-access" id="ac-super-admin" value="Super Admin" onchange="onAccessChange()">
              <label for="ac-super-admin">Super Admin</label>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Access info banners -->
        <div class="access-info b2s" id="info-b2s" style="margin-bottom:12px;">
          <i class="bi bi-info-circle-fill"></i>
          <span>Survey (B2S) — dapat mengakses data Survey B2S saja.</span>
        </div>
        <div class="access-info rbl" id="info-rbl" style="margin-bottom:12px;">
          <i class="bi bi-info-circle-fill"></i>
          <span>Survey (RBL) — dapat mengakses data Survey Rebuild saja.</span>
        </div>
        <div class="access-info both" id="info-both" style="margin-bottom:12px;">
          <i class="bi bi-info-circle-fill"></i>
          <span>Survey (Both) — dapat mengakses data Survey B2S dan Rebuild.</span>
        </div>

        <!-- Admin info -->
        <div class="vendor-admin-info" id="vendor-admin-info">
          <i class="bi bi-info-circle-fill"></i>
          <span>Vendor will be auto-set to <strong>Admin</strong> for Admin role.</span>
        </div>

        <hr class="divider">

        <!-- Vendor — Survey (B2S) -->
        <div class="form-group vendor-section" id="vendor-b2s">
          <label>Vendor <span style="font-size:10px;font-weight:500;background:#e8f4fd;color:#1a6fb3;border-radius:4px;padding:1px 6px;">B2S</span></label>
          <div class="radio-group" id="vendor-b2s-options">
            <div class="filter-panel-empty" style="padding:6px 0;">Loading...</div>
          </div>
        </div>

        <!-- Vendor — Survey (RBL) -->
        <div class="form-group vendor-section" id="vendor-rbl">
          <label>Vendor <span style="font-size:10px;font-weight:500;background:#fff3e0;color:#b05e0d;border-radius:4px;padding:1px 6px;">RBL</span></label>
          <div class="radio-group" id="vendor-rbl-options">
            <div class="filter-panel-empty" style="padding:6px 0;">Loading...</div>
          </div>
        </div>

        <!-- Vendor — Survey (Both) -->
        <div class="form-group vendor-section" id="vendor-both">
          <label>Vendor <span style="font-size:10px;font-weight:500;background:#edfaf6;color:#138f74;border-radius:4px;padding:1px 6px;">Both</span></label>
          <div class="radio-group" id="vendor-both-options">
            <div class="filter-panel-empty" style="padding:6px 0;">Loading...</div>
          </div>
        </div>

      </div>
      <div class="modal-footer">
        <button class="btn-cancel" onclick="closeUserModal()">Cancel</button>
        <button class="btn-save" id="btn-save-user" onclick="saveUser()" disabled>Save</button>
      </div>
    </div>
  </div>

  <script>
    const CAN_ASSIGN_SUPER_ADMIN = <?= json_encode($can_assign_super_admin) ?>;
    // ── CONFIG ──
    // Vendor list sekarang dinamis dari DB (lihat loadVendors()), bukan hardcode lagi.
    let VENDOR_MAP = { 'Survey (B2S)': [], 'Survey (RBL)': [], 'Survey (Both)': [] };
    let vendorsLoadPromise = null;

    let usersData = [];
    let selectedVendors = new Set();

    // ── LOAD VENDORS ──
    // Both = vendor ada di master_ld_b2s DAN master_ld_rbl
    // B2S  = vendor ada di master_ld_b2s TAPI TIDAK ada di master_ld_rbl
    // RBL  = vendor ada di master_ld_rbl TAPI TIDAK ada di master_ld_b2s
    // (perhitungan intersect/diff dilakukan di backend, lihat get_vendors.php)
    function ensureVendorsLoaded() {
      if (!vendorsLoadPromise) vendorsLoadPromise = loadVendors();
      return vendorsLoadPromise;
    }

    async function loadVendors() {
      try {
        const res  = await fetch('../../API/admin/get_vendor_user.php');
        const json = await res.json();
        if (!json.success) {
          console.error('loadVendors failed:', json.message);
          return;
        }
        VENDOR_MAP = {
          'Survey (B2S)':  json.vendors.b2s  || [],
          'Survey (RBL)':  json.vendors.rbl  || [],
          'Survey (Both)': json.vendors.both || [],
        };
        renderVendorRadios('vendor-b2s-options',  'vb2s',  VENDOR_MAP['Survey (B2S)']);
        renderVendorRadios('vendor-rbl-options',  'vrbl',  VENDOR_MAP['Survey (RBL)']);
        renderVendorRadios('vendor-both-options', 'vboth', VENDOR_MAP['Survey (Both)']);
      } catch (e) {
        console.error('Failed to connect for vendors:', e);
      }
    }

    function renderVendorRadios(containerId, prefix, vendors) {
      const container = document.getElementById(containerId);
      if (!vendors.length) {
        container.innerHTML = `<div class="filter-panel-empty" style="padding:6px 0;">No vendor data</div>`;
        return;
      }
      container.innerHTML = vendors.map(v => {
        const id = `${prefix}-${v.replace(/[^a-zA-Z0-9]/g, '_')}`;
        return `<div class="radio-item">
          <input type="radio" name="modal-vendor" id="${id}" value="${escHtml(v)}" onchange="checkModalChange()">
          <label for="${id}">${escHtml(v)}</label>
        </div>`;
      }).join('');
    }

    // ── LOAD USERS ──
    async function loadUsers() {
      try {
        const res  = await fetch('../../API/admin/get_users.php?category=Survey');
        const json = await res.json();
        if (!json.success) { showUserError(json.message || 'Error loading users'); return; }
        usersData = json.data;
        populateVendorFilterOptions();
        renderUserTable();
      } catch(e) { showUserError('Failed to connect to server.'); }
    }

    // ── VENDOR FILTER ──
    function populateVendorFilterOptions() {
      const list = document.getElementById('vendor-filter-list');
      const vendors = [...new Set(usersData.map(u => u.vendor).filter(v => v))].sort((a, b) => a.localeCompare(b));

      // Drop any previously selected vendor that no longer exists in the data
      selectedVendors.forEach(v => { if (!vendors.includes(v)) selectedVendors.delete(v); });

      if (vendors.length === 0) {
        list.innerHTML = `<div class="filter-panel-empty">No vendor data</div>`;
        updateVendorFilterBadge();
        return;
      }

      list.innerHTML = vendors.map(v => {
        const id = 'vf-' + v.replace(/[^a-zA-Z0-9]/g, '_');
        const checked = selectedVendors.has(v) ? 'checked' : '';
        return `<label class="filter-option" for="${id}">
          <input type="checkbox" id="${id}" value="${escHtml(v)}" ${checked} onchange="onVendorFilterChange(this)">
          ${escHtml(v)}
        </label>`;
      }).join('');
      updateVendorFilterBadge();
    }

    function onVendorFilterChange(el) {
      if (el.checked) selectedVendors.add(el.value);
      else selectedVendors.delete(el.value);
      updateVendorFilterBadge();
      renderUserTable();
    }

    function updateVendorFilterBadge() {
      const btn   = document.getElementById('vendor-filter-btn');
      const badge = document.getElementById('vendor-filter-badge');
      if (selectedVendors.size > 0) {
        badge.style.display = 'inline-block';
        badge.textContent = selectedVendors.size;
        btn.classList.add('active');
      } else {
        badge.style.display = 'none';
        btn.classList.remove('active');
      }
    }

    function clearVendorFilter() {
      selectedVendors.clear();
      document.querySelectorAll('#vendor-filter-list input[type=checkbox]').forEach(el => el.checked = false);
      updateVendorFilterBadge();
      renderUserTable();
    }

    function toggleVendorFilterPanel() {
      const panel = document.getElementById('vendor-filter-panel');
      const btn   = document.getElementById('vendor-filter-btn');
      const willShow = !panel.classList.contains('show');
      panel.classList.toggle('show', willShow);
      btn.classList.toggle('active', willShow || selectedVendors.size > 0);
    }

    document.addEventListener('click', (e) => {
      const group = document.getElementById('vendor-filter-group');
      if (group && !group.contains(e.target)) {
        document.getElementById('vendor-filter-panel').classList.remove('show');
        document.getElementById('vendor-filter-btn').classList.toggle('active', selectedVendors.size > 0);
      }
    });

    function showUserError(msg) {
      document.getElementById('user-table-body').innerHTML =
        `<tr><td colspan="6" class="no-data"><i class="bi bi-exclamation-triangle"></i>${escHtml(msg)}</td></tr>`;
    }

    // ── RENDER TABLE ──
    function renderUserTable() {
      const tbody = document.getElementById('user-table-body');
      const filtered = selectedVendors.size > 0
        ? usersData.filter(u => selectedVendors.has(u.vendor))
        : usersData;

      document.getElementById('user-count-badge').textContent =
        selectedVendors.size > 0 ? `${filtered.length} / ${usersData.length}` : usersData.length;

      if (usersData.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="no-data"><i class="bi bi-inbox"></i>No users found</td></tr>`;
        return;
      }
      if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="no-data"><i class="bi bi-funnel"></i>No users match the selected vendor filter</td></tr>`;
        return;
      }
      tbody.innerHTML = filtered.map((u, i) => {
        const uName  = (u.username || '').replace(/'/g, "\\'");
        const access = u.access || '-';
        const badgeClass = access.includes('Both') ? 'badge-both'
                         : access.includes('B2S')  ? 'badge-b2s'
                         : access.includes('RBL')  ? 'badge-rbl'
                         : (access === 'Super Admin' || access === 'Admin') ? 'badge-admin'
                         : 'badge-def';
        const canManage = CAN_ASSIGN_SUPER_ADMIN || access !== 'Super Admin';
        const actionBtns = canManage
          ? `<div class="action-btns">
              <button class="btn-icon" onclick="openEditUser('${uName}')" title="Edit"><i class="bi bi-pencil"></i></button>
              <button class="btn-icon btn-del" onclick="deleteUser('${uName}')" title="Delete"><i class="bi bi-trash"></i></button>
            </div>`
          : '<span style="font-size:11px;color:var(--muted);">—</span>';
        return `<tr>
          <td>${i + 1}</td>
          <td><strong>${escHtml(u.username || '-')}</strong></td>
          <td><span class="badge ${badgeClass}">${escHtml(access)}</span></td>
          <td>${escHtml(u.vendor || '-')}</td>
          <td>${u.last_login ? new Date(u.last_login).toLocaleString('en-GB') : 'Never'}</td>
          <td>${actionBtns}</td>
        </tr>`;
      }).join('');
    }

    // ── OPEN CREATE ──
    async function openCreateUser() {
      await ensureVendorsLoaded();
      document.getElementById('modal-orig-username').value = '';
      document.getElementById('modal-title').textContent   = 'Add User';
      document.getElementById('modal-username').value      = '';
      document.getElementById('modal-password').value      = '';
      document.getElementById('pw-hint').textContent       = '(required)';
      document.querySelectorAll('input[name="modal-access"]').forEach(el => el.checked = false);
      document.querySelectorAll('input[name="modal-vendor"]').forEach(el => el.checked = false);
      document.getElementById('btn-save-user').disabled = true;
      document.getElementById('modal-alert-err').classList.remove('show');
      document.getElementById('modal-alert-ok').classList.remove('show');
      document.getElementById('user-modal').classList.add('show');
      onAccessChange();
    }

    // ── OPEN EDIT ──
    async function openEditUser(username) {
      await ensureVendorsLoaded();
      const u = usersData.find(x => x.username === username);
      if (!u) return;
      document.getElementById('modal-orig-username').value = username;
      document.getElementById('modal-title').textContent   = 'Edit User';
      document.getElementById('modal-username').value      = username;
      document.getElementById('modal-password').value      = '';
      document.getElementById('pw-hint').textContent       = '(leave empty if no change)';

      // Map DB value → radio value ('Admin' dan 'Super Admin' terpisah)
      const displayAccess = u.access;
      const accessRadio = document.querySelector(`input[name="modal-access"][value="${displayAccess}"]`);
      if (accessRadio) accessRadio.checked = true;
      else document.querySelector('input[name="modal-access"]').checked = true;

      document.querySelectorAll('input[name="modal-vendor"]').forEach(el => {
        el.checked = (el.value === u.vendor);
      });
      document.getElementById('btn-save-user').disabled = false;
      document.getElementById('modal-alert-err').classList.remove('show');
      document.getElementById('modal-alert-ok').classList.remove('show');
      document.getElementById('user-modal').classList.add('show');
      onAccessChange();
    }

    function closeUserModal() {
      document.getElementById('user-modal').classList.remove('show');
    }

    // ── ACCESS CHANGE ──
    function onAccessChange() {
      const accessEl = document.querySelector('input[name="modal-access"]:checked');
      const access   = accessEl ? accessEl.value : '';

      // Hide all vendor sections & info banners first
      ['vendor-b2s','vendor-rbl','vendor-both'].forEach(id => {
        document.getElementById(id).classList.remove('show');
        document.getElementById(id).style.display = 'none';
      });
      ['info-b2s','info-rbl','info-both'].forEach(id => {
        document.getElementById(id).classList.remove('show');
      });
      document.getElementById('vendor-admin-info').classList.remove('show');

      if ((access === 'Admin' || access === 'Super Admin')) {
        document.getElementById('vendor-admin-info').classList.add('show');
      } else if (access === 'Survey (B2S)') {
        document.getElementById('vendor-b2s').style.display = 'block';
        document.getElementById('vendor-b2s').classList.add('show');
        document.getElementById('info-b2s').classList.add('show');
        // Uncheck vendors not in this group
        document.querySelectorAll('input[name="modal-vendor"]').forEach(el => {
          if (!VENDOR_MAP['Survey (B2S)'].includes(el.value)) el.checked = false;
        });
      } else if (access === 'Survey (RBL)') {
        document.getElementById('vendor-rbl').style.display = 'block';
        document.getElementById('vendor-rbl').classList.add('show');
        document.getElementById('info-rbl').classList.add('show');
        document.querySelectorAll('input[name="modal-vendor"]').forEach(el => {
          if (!VENDOR_MAP['Survey (RBL)'].includes(el.value)) el.checked = false;
        });
      } else if (access === 'Survey (Both)') {
        document.getElementById('vendor-both').style.display = 'block';
        document.getElementById('vendor-both').classList.add('show');
        document.getElementById('info-both').classList.add('show');
        document.querySelectorAll('input[name="modal-vendor"]').forEach(el => {
          if (!VENDOR_MAP['Survey (Both)'].includes(el.value)) el.checked = false;
        });
      }
      checkModalChange();
    }

    // ── VALIDATION ──
    function checkModalChange() {
      const orig = document.getElementById('modal-orig-username').value;
      const user = document.getElementById('modal-username').value.trim();
      const pw   = document.getElementById('modal-password').value;
      const btn  = document.getElementById('btn-save-user');

      if (!user) { btn.disabled = true; return; }
      if (!orig && !pw) { btn.disabled = true; return; }

      const accessEl = document.querySelector('input[name="modal-access"]:checked');
      const access   = accessEl ? accessEl.value : '';
      if (!access) { btn.disabled = true; return; }

      const isAdmin = ((access === 'Admin' || access === 'Super Admin'));
      const vendorEl = document.querySelector('input[name="modal-vendor"]:checked');
      if (!isAdmin && !vendorEl) { btn.disabled = true; return; }

      btn.disabled = false;
    }

    // ── SAVE ──
    async function saveUser() {
      const orig     = document.getElementById('modal-orig-username').value;
      const username = document.getElementById('modal-username').value.trim();
      const password = document.getElementById('modal-password').value;
      const accessEl = document.querySelector('input[name="modal-access"]:checked');
      const access   = accessEl ? accessEl.value : '';
      const vendorEl = document.querySelector('input[name="modal-vendor"]:checked');
      const vendor   = vendorEl ? vendorEl.value : '';
      const btn      = document.getElementById('btn-save-user');
      const mode     = orig ? 'edit' : 'create';

      document.getElementById('modal-alert-err').classList.remove('show');
      document.getElementById('modal-alert-ok').classList.remove('show');
      btn.disabled = true; btn.textContent = 'Saving...';

      try {
        const res = await fetch('../../API/admin/save_user.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            mode,
            orig_username: orig,
            username,
            password,
            access,
            vendor,
            category: 'Survey'
          })
        });
        const json = await res.json();
        if (json.success) {
          closeUserModal();
          loadUsers();
        } else {
          document.getElementById('modal-alert-err').classList.add('show');
          document.getElementById('modal-err-text').textContent = json.message;
          btn.disabled = false; btn.textContent = 'Save';
        }
      } catch(e) {
        document.getElementById('modal-alert-err').classList.add('show');
        document.getElementById('modal-err-text').textContent = 'Connection error: ' + e.message;
        btn.disabled = false; btn.textContent = 'Save';
      }
    }

    // ── DELETE ──
    async function deleteUser(username) {
      if (!confirm('Delete user "' + username + '"?')) return;
      try {
        const res  = await fetch('../../API/admin/delete_user.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({ username, category: 'Survey' })
        });
        const json = await res.json();
        if (json.success) loadUsers();
        else alert(json.message);
      } catch(e) { alert('Connection error'); }
    }

    function escHtml(str) {
      return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    window.addEventListener('DOMContentLoaded', () => {
      ensureVendorsLoaded();
      loadUsers();
    });
  </script>
</body>
</html>