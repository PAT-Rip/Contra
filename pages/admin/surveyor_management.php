<?php
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 900);
session_start();

if (empty($_SESSION['user_id']) || !in_array($_SESSION['access'] ?? '', ['Super Admin', 'Admin', 'Admin(Closure)', 'PM (Closure)'], true)) {
  header('Location: ../../login.php');
  exit;
}

$page_title = 'Surveyor Management';

require_once __DIR__ . '/../../backend/config.php';

// ── Distinct vendor list gabungan dari master_ld_b2s + master_ld_rbl ──
// Jika ada vendor yang sama di kedua tabel, UNION otomatis hanya mengambil 1.
// Exclude nilai vendor yang tidak valid: 'NY ASSIGN', '0', dan string kosong.
$vendors = [];
$vres = mysqli_query($conn_mysql, "
    SELECT vendor FROM master_ld_b2s WHERE vendor IS NOT NULL AND vendor NOT IN ('NY ASSIGN', '0', '')
    UNION
    SELECT vendor FROM master_ld_rbl WHERE vendor IS NOT NULL AND vendor NOT IN ('NY ASSIGN', '0', '')
    ORDER BY vendor ASC
");
if ($vres) {
  while ($vrow = mysqli_fetch_assoc($vres)) {
    $vendors[] = $vrow['vendor'];
  }
}
mysqli_close($conn_mysql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?> — CONTRA</title>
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
    }

    .page-content {
      padding: 28px;
    }

    .page-header {
      margin-bottom: 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .page-header-label {
      font-size: 11px;
      font-weight: 700;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: .8px;
      margin-bottom: 4px;
    }

    .page-header-title {
      font-size: 22px;
      font-weight: 800;
      color: var(--text);
      letter-spacing: -.4px;
    }

    .card {
      background: var(--white);
      border-radius: 14px;
      border: 1px solid var(--border);
      box-shadow: 0 2px 12px rgba(47, 79, 111, .06);
    }

    .card-header {
      padding: 18px 20px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
    }

    .card-title {
      font-size: 14px;
      font-weight: 700;
      color: var(--text);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .card-title i {
      color: var(--accent);
    }

    .card-count {
      font-size: 12px;
      background: var(--accent-soft);
      color: var(--accent-dark);
      border-radius: 100px;
      padding: 2px 10px;
      font-weight: 700;
    }

    .search-wrap {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .search-input {
      padding: 7px 12px 7px 34px;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      font-family: inherit;
      font-size: 13px;
      color: var(--text);
      background: #fafbfc;
      outline: none;
      transition: border-color .2s;
      width: 200px;
    }

    .search-input:focus {
      border-color: var(--accent);
      background: #fff;
    }

    .search-icon-wrap {
      position: relative;
    }

    .search-icon-wrap i {
      position: absolute;
      left: 10px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--muted);
      font-size: 13px;
      pointer-events: none;
    }

    .table-wrap {
      overflow-x: auto;
      overflow-y: auto;
      max-height: 600px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    thead tr {
      background: #f0f5fa;
    }

    th {
      padding: 11px 16px;
      font-size: 11px;
      font-weight: 700;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: .5px;
      text-align: left;
      white-space: nowrap;
      border-bottom: 1px solid var(--border);
      position: sticky;
      top: 0;
      z-index: 2;
      background: #f0f5fa;
    }

    td {
      padding: 12px 16px;
      font-size: 13px;
      color: var(--text);
      border-bottom: 1px solid #f0f4f8;
      white-space: nowrap;
    }

    tr:last-child td {
      border-bottom: none;
    }

    tbody tr {
      transition: background .12s;
    }

    tbody tr:hover {
      background: #f8fbff;
    }

    .badge {
      display: inline-block;
      padding: 2px 10px;
      border-radius: 100px;
      font-size: 11px;
      font-weight: 700;
    }

    .badge-vendor {
      background: #e8f4fd;
      color: #1a6fb3;
    }

    .skeleton-row td {
      padding: 14px 16px;
    }

    .skel {
      height: 13px;
      border-radius: 6px;
      background: linear-gradient(90deg, #eef2f7 25%, #e2e8f0 50%, #eef2f7 75%);
      background-size: 200% 100%;
      animation: shimmer 1.4s infinite;
    }

    @keyframes shimmer {
      to {
        background-position: -200% 0;
      }
    }

    .no-data {
      text-align: center;
      color: var(--muted);
      padding: 40px 20px !important;
    }

    .no-data i {
      font-size: 28px;
      display: block;
      margin-bottom: 10px;
      opacity: .4;
    }

    .btn-primary {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 16px;
      border-radius: 8px;
      background: var(--accent);
      border: none;
      color: #fff;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      font-family: inherit;
      transition: background .15s;
    }

    .btn-primary:hover {
      background: var(--accent-dark);
    }

    .btn-icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 28px;
      height: 28px;
      border: none;
      border-radius: 6px;
      background: #edf2ff;
      color: #3b5bdb;
      cursor: pointer;
      transition: all .15s;
    }

    .btn-icon:hover {
      background: #3b5bdb;
      color: #fff;
    }

    .btn-icon.btn-del {
      background: #fef2f2;
      color: #dc2626;
    }

    .btn-icon.btn-del:hover {
      background: #dc2626;
      color: #fff;
    }

    .action-btns {
      display: flex;
      gap: 6px;
    }

    .modal-overlay {
      position: fixed;
      inset: 0;
      z-index: 9999;
      background: rgba(0, 0, 0, .65);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .modal-overlay.show {
      display: flex;
    }

    .modal-card {
      background: #fff;
      border-radius: 16px;
      width: 100%;
      max-width: 480px;
      max-height: 90vh;
      overflow-y: auto;
      box-shadow: 0 24px 64px rgba(0, 0, 0, .3);
    }

    .modal-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 20px 24px 16px;
      border-bottom: 1px solid var(--border);
    }

    .modal-title {
      font-size: 16px;
      font-weight: 700;
      color: var(--text);
    }

    .modal-close {
      width: 30px;
      height: 30px;
      border: none;
      background: #f0f4f8;
      border-radius: 6px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--muted);
      font-size: 16px;
      transition: all .15s;
    }

    .modal-close:hover {
      background: var(--danger);
      color: #fff;
    }

    .modal-body {
      padding: 20px 24px;
    }

    .modal-footer {
      padding: 16px 24px;
      border-top: 1px solid var(--border);
      display: flex;
      gap: 8px;
      justify-content: flex-end;
    }

    .form-group {
      margin-bottom: 16px;
    }

    .form-group label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: .4px;
      margin-bottom: 6px;
    }

    .form-control {
      width: 100%;
      padding: 9px 12px;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      font-family: inherit;
      font-size: 14px;
      color: var(--text);
      background: #fafbfc;
      outline: none;
      transition: border-color .2s, box-shadow .2s;
    }

    .form-control:focus {
      border-color: var(--accent);
      background: #fff;
      box-shadow: 0 0 0 3px rgba(26, 188, 156, .12);
    }

    .form-control::placeholder {
      color: #b5c4d1;
    }

    .radio-group {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .radio-item input[type=radio] {
      display: none;
    }

    .radio-item label {
      display: inline-flex;
      align-items: center;
      padding: 6px 12px;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      font-size: 13px;
      font-weight: 500;
      cursor: pointer;
      color: var(--muted);
      transition: all .15s;
      background: #fafbfc;
    }

    .radio-item input[type=radio]:checked+label {
      border-color: var(--accent);
      background: var(--accent-soft);
      color: var(--accent-dark);
      font-weight: 700;
    }

    .radio-item label:hover {
      border-color: var(--accent);
      color: var(--accent-dark);
    }

    .alert {
      padding: 10px 14px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 500;
      margin-bottom: 12px;
      display: none;
    }

    .alert.show {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .alert-err {
      background: #fdf2f2;
      border: 1px solid #f5c5c5;
      color: #d94f4f;
    }

    .alert-ok {
      background: #edfaf6;
      border: 1px solid #a8e8d8;
      color: #138f74;
    }

    .btn-save {
      padding: 9px 20px;
      border-radius: 8px;
      background: var(--accent);
      border: none;
      color: #fff;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      font-family: inherit;
      transition: background .15s;
    }

    .btn-save:hover {
      background: var(--accent-dark);
    }

    .btn-save:disabled {
      opacity: .5;
      cursor: not-allowed;
    }

    .btn-cancel {
      padding: 9px 16px;
      border-radius: 8px;
      background: #f0f4f8;
      border: none;
      color: var(--muted);
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      font-family: inherit;
      transition: background .15s;
    }

    .btn-cancel:hover {
      background: #e2e8f0;
    }

    /* Vendor filter dropdown */
    .filter-group {
      position: relative;
    }

    .filter-btn {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 8px 14px;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      background: #fff;
      color: var(--text);
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      font-family: inherit;
      transition: all .15s;
    }

    .filter-btn:hover {
      border-color: var(--accent);
      color: var(--accent-dark);
    }

    .filter-btn.active {
      border-color: var(--accent);
      background: var(--accent-soft);
      color: var(--accent-dark);
    }

    .filter-btn .filter-badge {
      background: var(--accent);
      color: #fff;
      font-size: 10.5px;
      font-weight: 700;
      border-radius: 100px;
      padding: 1px 7px;
      line-height: 1.5;
    }

    .filter-btn i.bi-chevron-down {
      font-size: 11px;
      transition: transform .15s;
    }

    .filter-btn.active i.bi-chevron-down {
      transform: rotate(180deg);
    }

    .filter-panel {
      display: none;
      position: absolute;
      top: calc(100% + 6px);
      right: 0;
      z-index: 20;
      width: 230px;
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      box-shadow: 0 12px 32px rgba(47, 79, 111, .16);
      overflow: hidden;
    }

    .filter-panel.show {
      display: block;
    }

    .filter-panel-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px 14px;
      border-bottom: 1px solid var(--border);
    }

    .filter-panel-head span {
      font-size: 11px;
      font-weight: 700;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: .4px;
    }

    .filter-panel-head button {
      border: none;
      background: none;
      color: var(--accent-dark);
      font-size: 11.5px;
      font-weight: 700;
      cursor: pointer;
      font-family: inherit;
      padding: 2px 4px;
    }

    .filter-panel-head button:hover {
      text-decoration: underline;
    }

    .filter-panel-list {
      max-height: 240px;
      overflow-y: auto;
      padding: 6px 4px;
    }

    .filter-option {
      display: flex;
      align-items: center;
      gap: 9px;
      padding: 7px 10px;
      border-radius: 7px;
      cursor: pointer;
      font-size: 13px;
      color: var(--text);
      transition: background .12s;
    }

    .filter-option:hover {
      background: #f4f7fb;
    }

    .filter-option input[type=checkbox] {
      accent-color: var(--accent);
      width: 15px;
      height: 15px;
      cursor: pointer;
      flex-shrink: 0;
    }

    .filter-panel-empty {
      padding: 16px 14px;
      font-size: 12.5px;
      color: var(--muted);
      text-align: center;
    }
  </style>
</head>

<body>
  <main class="page-content">
    <div class="page-header">
      <div>
        <div class="page-header-label">Admin — Surveyor</div>
        <div class="page-header-title"><?= htmlspecialchars($page_title) ?></div>
      </div>
      <button class="btn-primary" onclick="openCreateSurveyor()">
        <i class="bi bi-person-plus-fill"></i> Add Surveyor
      </button>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title">
          <i class="bi bi-person-vcard-fill"></i>
          Surveyor List
          <span class="card-count" id="surveyor-count-badge">—</span>
        </div>
        <div style="display:flex; align-items:center; gap:10px;">
          <div class="search-icon-wrap">
            <i class="bi bi-search"></i>
            <input type="text" class="search-input" id="search-input" placeholder="Search name / vendor..." oninput="renderTable()">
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
                <?php if (empty($vendors)): ?>
                  <div class="filter-panel-empty">No vendor data</div>
                <?php endif; ?>
                <?php foreach ($vendors as $v): ?>
                  <label class="filter-option" for="vf-<?= htmlspecialchars($v) ?>">
                    <input type="checkbox" id="vf-<?= htmlspecialchars($v) ?>" value="<?= htmlspecialchars($v) ?>" onchange="onVendorFilterChange(this)">
                    <?= htmlspecialchars($v) ?>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="table-wrap">
        <table id="surveyor-table">
          <thead>
            <tr>
              <th style="width:50px;">No</th>
              <th>Nama Surveyor</th>
              <th>Vendor</th>
              <th style="width:100px;">Actions</th>
            </tr>
          </thead>
          <tbody id="surveyor-table-body">
            <tr class="skeleton-row">
              <td>
                <div class="skel" style="width:24px"></div>
              </td>
              <td>
                <div class="skel" style="width:140px"></div>
              </td>
              <td>
                <div class="skel" style="width:70px"></div>
              </td>
              <td>
                <div class="skel" style="width:80px"></div>
              </td>
            </tr>
            <tr class="skeleton-row">
              <td>
                <div class="skel" style="width:24px"></div>
              </td>
              <td>
                <div class="skel" style="width:110px"></div>
              </td>
              <td>
                <div class="skel" style="width:60px"></div>
              </td>
              <td>
                <div class="skel" style="width:80px"></div>
              </td>
            </tr>
            <tr class="skeleton-row">
              <td>
                <div class="skel" style="width:24px"></div>
              </td>
              <td>
                <div class="skel" style="width:160px"></div>
              </td>
              <td>
                <div class="skel" style="width:80px"></div>
              </td>
              <td>
                <div class="skel" style="width:80px"></div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <!-- ── MODAL ADD / EDIT ── -->
  <div class="modal-overlay" id="surveyor-modal">
    <div class="modal-card">
      <div class="modal-header">
        <div class="modal-title" id="modal-title">Add Surveyor</div>
        <button class="modal-close" onclick="closeModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-err" id="modal-alert-err"><i class="bi bi-exclamation-circle-fill"></i><span id="modal-err-text"></span></div>
        <div class="alert alert-ok" id="modal-alert-ok"><i class="bi bi-check-circle-fill"></i><span id="modal-ok-text"></span></div>

        <input type="hidden" id="modal-orig-username">

        <div class="form-group">
          <label>Nama Surveyor</label>
          <input type="text" class="form-control" id="modal-username" placeholder="Masukkan nama surveyor..." oninput="checkFormValid()">
        </div>

        <div class="form-group">
          <label>Vendor</label>
          <div class="radio-group" id="radio-vendor">
            <?php if (empty($vendors)): ?>
              <span style="font-size:12.5px;color:var(--muted);">Tidak ada vendor ditemukan di master_ld_b2s / master_ld_rbl.</span>
            <?php endif; ?>
            <?php foreach ($vendors as $v): ?>
              <div class="radio-item">
                <input type="radio" name="modal-vendor" id="v-<?= htmlspecialchars($v) ?>" value="<?= htmlspecialchars($v) ?>" onchange="checkFormValid()">
                <label for="v-<?= htmlspecialchars($v) ?>"><?= htmlspecialchars($v) ?></label>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn-cancel" onclick="closeModal()">Cancel</button>
        <button class="btn-save" id="btn-save-surveyor" onclick="saveSurveyor()" disabled>Save</button>
      </div>
    </div>
  </div>

  <script>
    const VENDORS = <?= json_encode($vendors) ?>;

    let surveyorsData = [];
    let selectedVendors = new Set();

    // ── VENDOR FILTER ──
    function onVendorFilterChange(el) {
      if (el.checked) selectedVendors.add(el.value);
      else selectedVendors.delete(el.value);
      updateVendorFilterBadge();
      renderTable();
    }

    function updateVendorFilterBadge() {
      const btn = document.getElementById('vendor-filter-btn');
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
      renderTable();
    }

    function toggleVendorFilterPanel() {
      const panel = document.getElementById('vendor-filter-panel');
      const willShow = !panel.classList.contains('show');
      panel.classList.toggle('show', willShow);
    }

    document.addEventListener('click', (e) => {
      const group = document.getElementById('vendor-filter-group');
      if (group && !group.contains(e.target)) {
        document.getElementById('vendor-filter-panel').classList.remove('show');
      }
    });

    // ── LOAD ──
    async function loadSurveyors() {
      try {
        const res = await fetch('../../API/admin/get_surveyors.php');
        const json = await res.json();
        if (!json.success) {
          showError(json.message || 'Error loading data');
          return;
        }
        surveyorsData = json.data;
        renderTable();
      } catch (e) {
        showError('Failed to connect to server.');
      }
    }

    function showError(msg) {
      document.getElementById('surveyor-table-body').innerHTML =
        `<tr><td colspan="4" class="no-data"><i class="bi bi-exclamation-triangle"></i>${escHtml(msg)}</td></tr>`;
      document.getElementById('surveyor-count-badge').textContent = '0';
    }

    // ── RENDER TABLE ──
    function renderTable() {
      const q = document.getElementById('search-input').value.trim().toLowerCase();
      const tbody = document.getElementById('surveyor-table-body');
      let filtered = surveyorsData;

      if (selectedVendors.size > 0) {
        filtered = filtered.filter(s => selectedVendors.has(s.vendor));
      }
      if (q) {
        filtered = filtered.filter(s =>
          (s.username || '').toLowerCase().includes(q) ||
          (s.vendor || '').toLowerCase().includes(q));
      }

      document.getElementById('surveyor-count-badge').textContent =
        (selectedVendors.size > 0 || q) ? `${filtered.length} / ${surveyorsData.length}` : surveyorsData.length;

      if (filtered.length === 0) {
        tbody.innerHTML = `<tr><td colspan="4" class="no-data"><i class="bi bi-inbox"></i>No surveyors found</td></tr>`;
        return;
      }

      tbody.innerHTML = filtered.map((s, i) => {
        const uName = (s.username || '').replace(/'/g, "\\'");
        return `<tr>
          <td>${i + 1}</td>
          <td><strong>${escHtml(s.username || '-')}</strong></td>
          <td><span class="badge badge-vendor">${escHtml(s.vendor || '-')}</span></td>
          <td>
            <div class="action-btns">
              <button class="btn-icon" onclick="openEdit('${uName}')" title="Edit"><i class="bi bi-pencil"></i></button>
              <button class="btn-icon btn-del" onclick="deleteSurveyor('${uName}')" title="Delete"><i class="bi bi-trash"></i></button>
            </div>
          </td>
        </tr>`;
      }).join('');
    }

    // ── OPEN CREATE ──
    function openCreateSurveyor() {
      document.getElementById('modal-orig-username').value = '';
      document.getElementById('modal-title').textContent = 'Add Surveyor';
      document.getElementById('modal-username').value = '';
      document.querySelectorAll('input[name="modal-vendor"]').forEach(el => el.checked = false);
      document.getElementById('btn-save-surveyor').disabled = true;
      document.getElementById('modal-alert-err').classList.remove('show');
      document.getElementById('modal-alert-ok').classList.remove('show');
      document.getElementById('surveyor-modal').classList.add('show');
      document.getElementById('modal-username').focus();
    }

    // ── OPEN EDIT ──
    function openEdit(username) {
      const s = surveyorsData.find(x => x.username === username);
      if (!s) return;
      document.getElementById('modal-orig-username').value = username;
      document.getElementById('modal-title').textContent = 'Edit Surveyor';
      document.getElementById('modal-username').value = username;
      document.querySelectorAll('input[name="modal-vendor"]').forEach(el => {
        el.checked = (el.value === s.vendor);
      });
      document.getElementById('btn-save-surveyor').disabled = false;
      document.getElementById('modal-alert-err').classList.remove('show');
      document.getElementById('modal-alert-ok').classList.remove('show');
      document.getElementById('surveyor-modal').classList.add('show');
    }

    function closeModal() {
      document.getElementById('surveyor-modal').classList.remove('show');
    }

    // ── VALIDATION ──
    function checkFormValid() {
      const name = document.getElementById('modal-username').value.trim();
      const vendorEl = document.querySelector('input[name="modal-vendor"]:checked');
      document.getElementById('btn-save-surveyor').disabled = !(name && vendorEl);
    }

    // ── SAVE ──
    async function saveSurveyor() {
      const orig = document.getElementById('modal-orig-username').value;
      const username = document.getElementById('modal-username').value.trim();
      const vendorEl = document.querySelector('input[name="modal-vendor"]:checked');
      const vendor = vendorEl ? vendorEl.value : '';
      const btn = document.getElementById('btn-save-surveyor');
      const mode = orig ? 'edit' : 'create';

      document.getElementById('modal-alert-err').classList.remove('show');
      document.getElementById('modal-alert-ok').classList.remove('show');
      btn.disabled = true;
      btn.textContent = 'Saving...';

      try {
        const res = await fetch('../../API/admin/save_surveyor.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            mode,
            orig_username: orig,
            username,
            vendor
          })
        });
        const json = await res.json();
        if (json.success) {
          closeModal();
          loadSurveyors();
        } else {
          document.getElementById('modal-alert-err').classList.add('show');
          document.getElementById('modal-err-text').textContent = json.message;
          btn.disabled = false;
          btn.textContent = 'Save';
        }
      } catch (e) {
        document.getElementById('modal-alert-err').classList.add('show');
        document.getElementById('modal-err-text').textContent = 'Connection error: ' + e.message;
        btn.disabled = false;
        btn.textContent = 'Save';
      }
    }

    // ── DELETE ──
    async function deleteSurveyor(username) {
      if (!confirm('Hapus surveyor "' + username + '"?')) return;
      try {
        const res = await fetch('../../API/admin/save_surveyor.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            mode: 'delete',
            username
          })
        });
        const json = await res.json();
        if (json.success) loadSurveyors();
        else alert(json.message);
      } catch (e) {
        alert('Connection error');
      }
    }

    function escHtml(str) {
      return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    window.addEventListener('DOMContentLoaded', () => {
      loadSurveyors();
    });
  </script>
</body>

</html>