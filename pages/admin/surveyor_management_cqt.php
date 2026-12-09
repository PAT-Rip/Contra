<?php
session_start();
$access  = $_SESSION['access'] ?? '';
$allowed = ['Super Admin', 'Admin (CQT)'];
if (empty($_SESSION['user_id']) || !in_array($access, $allowed)) {
    http_response_code(403);
    echo '<p style="font-family:sans-serif;padding:40px;color:#d33a3a;">403 — Forbidden</p>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Surveyor Management - CQT</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    * { margin:0; padding:0; box-sizing:border-box; }
    :root {
      --primary:        #1c2b45;
      --accent:         #3457d5;
      --accent-dark:    #2542ab;
      --accent-soft:    #eaeffc;
      --danger:         #d33a3a;
      --danger-soft:    #fbeded;
      --success:        #1f9d6b;
      --success-soft:   #e9f9f2;
      --text:           #1a2130;
      --muted:          #667085;
      --border:         #e3e7ee;
      --surface:        #f6f7fa;
      --white:          #ffffff;
    }
    body { font-family:'Plus Jakarta Sans','Segoe UI',sans-serif; background:var(--surface); color:var(--text); padding:24px; }
    .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; }
    .page-header-title { font-size:20px; font-weight:800; color:var(--primary); letter-spacing:-.3px; }
    .btn-primary { display:inline-flex; align-items:center; gap:6px; padding:8px 18px; border-radius:8px; background:var(--accent); border:none; color:#fff; font-weight:700; font-size:13px; cursor:pointer; font-family:inherit; transition:background .15s; }
    .btn-primary:hover { background:var(--accent-dark); }
    .card { background:var(--white); border-radius:12px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(28,43,69,.06); }
    .card-header { padding:14px 20px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:8px; }
    .card-title { font-weight:700; font-size:15px; display:flex; align-items:center; gap:8px; color:var(--text); }
    .card-count { background:var(--accent); color:#fff; border-radius:12px; padding:0 10px; font-size:11px; line-height:22px; }
    .table-wrap { overflow-x:auto; }
    table { width:100%; border-collapse:collapse; }
    th { text-align:left; padding:10px 16px; font-size:12px; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.4px; background:#f8fafc; border-bottom:1px solid var(--border); }
    td { padding:10px 16px; font-size:14px; border-bottom:1px solid #f1f5f9; color:var(--text); }
    .skeleton-row td { padding:14px 16px; }
    .skel { height:14px; background:linear-gradient(90deg,#e2e8f0 25%,#f1f5f9 50%,#e2e8f0 75%); background-size:200% 100%; animation:shimmer 1.2s infinite; border-radius:6px; }
    @keyframes shimmer { 0%{background-position:200% 0} 100%{background-position:-200% 0} }
    .no-data { text-align:center; color:var(--muted); font-size:14px; padding:32px; }
    .action-btns { display:flex; gap:6px; }
    .btn-icon { background:none; border:1px solid var(--border); border-radius:6px; padding:4px 8px; cursor:pointer; color:var(--muted); font-size:14px; transition:all .15s; }
    .btn-icon:hover { background:var(--accent-soft); color:var(--accent); border-color:var(--accent); }
    .btn-del:hover { color:var(--danger); border-color:var(--danger); background:var(--danger-soft); }
    .modal-overlay { display:none; position:fixed; inset:0; background:rgba(15,23,42,.5); backdrop-filter:blur(2px); z-index:1000; justify-content:center; align-items:center; }
    .modal-overlay.show { display:flex; }
    .modal-card { background:#fff; border-radius:14px; width:480px; max-width:94vw; box-shadow:0 20px 60px rgba(0,0,0,.15); }
    .modal-header { display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid var(--border); }
    .modal-title { font-weight:700; font-size:17px; }
    .modal-close { background:none; border:none; font-size:16px; cursor:pointer; color:var(--muted); padding:4px; }
    .modal-close:hover { color:var(--text); }
    .modal-body { padding:20px; }
    .modal-footer { padding:12px 20px; border-top:1px solid var(--border); display:flex; justify-content:flex-end; gap:8px; }
    .form-group { margin-bottom:16px; }
    .form-group label { display:block; font-weight:600; font-size:13px; margin-bottom:6px; text-transform:uppercase; letter-spacing:.3px; color:var(--muted); }
    .form-control { width:100%; padding:8px 12px; border:1.5px solid var(--border); border-radius:8px; font-size:14px; font-family:inherit; outline:none; transition:border-color .15s, box-shadow .15s; }
    .form-control:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(52,87,213,.12); }
    .radio-group { display:flex; flex-wrap:wrap; gap:8px; }
    .radio-item input[type=radio] { display:none; }
    .radio-item label { display:inline-flex; padding:6px 14px; border:1.5px solid var(--border); border-radius:8px; font-size:13px; font-weight:500; cursor:pointer; color:var(--muted); transition:all .15s; background:#fafbfc; }
    .radio-item input[type=radio]:checked + label { border-color:var(--accent); background:var(--accent-soft); color:var(--accent-dark); font-weight:700; }
    .radio-item label:hover { border-color:var(--accent); color:var(--accent-dark); }
    .btn-save { padding:8px 20px; border-radius:8px; background:var(--accent); border:none; color:#fff; font-size:13px; font-weight:700; cursor:pointer; font-family:inherit; transition:background .15s; }
    .btn-save:hover { background:var(--accent-dark); }
    .btn-save:disabled { opacity:.5; cursor:not-allowed; }
    .btn-cancel { padding:8px 16px; border-radius:8px; background:#f1f5f9; border:none; color:var(--muted); font-size:13px; font-weight:600; cursor:pointer; font-family:inherit; }
    .btn-cancel:hover { background:var(--border); }
    .alert { padding:10px 14px; border-radius:8px; font-size:13px; font-weight:500; margin-bottom:12px; display:none; }
    .alert.show { display:flex; align-items:center; gap:8px; }
    .alert-err { background:var(--danger-soft); border:1px solid #f3c6c6; color:var(--danger); }
    .alert-ok  { background:var(--success-soft); border:1px solid #b9ead2; color:#157a53; }
  </style>
</head>
<body>
  <main class="page-content">
    <div class="page-header">
      <div class="page-header-title">Surveyor Management — CQT</div>
      <button class="btn-primary" onclick="openCreate()">
        <i class="bi bi-person-plus-fill"></i> Add Surveyor
      </button>
    </div>
    <div class="card">
      <div class="card-header">
        <div class="card-title">
          <i class="bi bi-person-vcard-fill"></i>
          Surveyor List (CQT)
          <span class="card-count" id="count-badge">0</span>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Surveyor Name</th>
              <th>Vendor</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="table-body">
            <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:140px"></div></td><td><div class="skel" style="width:80px"></div></td><td><div class="skel" style="width:60px"></div></td></tr>
            <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:110px"></div></td><td><div class="skel" style="width:70px"></div></td><td><div class="skel" style="width:60px"></div></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <div class="modal-overlay" id="modal">
    <div class="modal-card">
      <div class="modal-header">
        <div class="modal-title" id="modal-title">Add Surveyor</div>
        <button class="modal-close" onclick="closeModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-err" id="alert-err"><i class="bi bi-exclamation-circle-fill"></i><span id="err-text"></span></div>
        <input type="hidden" id="orig-username">
        <div class="form-group">
          <label>Surveyor Name</label>
          <input type="text" class="form-control" id="input-name" placeholder="Enter surveyor name..." oninput="checkForm()">
        </div>
        <div class="form-group">
          <label>Vendor</label>
          <div class="radio-group" id="vendor-radio-group"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn-cancel" onclick="closeModal()">Cancel</button>
        <button class="btn-save" id="btn-save" onclick="saveSurveyor()" disabled>Save</button>
      </div>
    </div>
  </div>

  <script>
    let surveyors = [];
    let vendors = [];

    async function loadSurveyors() {
      try {
        const res  = await fetch('../../API/admin/survey_cqt/get_surveyors_cqt.php');
        const json = await res.json();
        if (!json.success) { showError(json.message); return; }
        surveyors = json.data;
        renderTable();
      } catch(e) { showError('Failed to connect.'); }
    }

    async function loadVendors() {
      try {
        const res  = await fetch('../../API/admin/survey_cqt/get_vendor_cqt.php');
        const json = await res.json();
        if (json.success) vendors = json.data;
      } catch(e) { vendors = []; }
    }

    function showError(msg) {
      document.getElementById('table-body').innerHTML =
        `<tr><td colspan="4" class="no-data"><i class="bi bi-exclamation-triangle"></i> ${escHtml(msg)}</td></tr>`;
    }

    function renderTable() {
      const tbody = document.getElementById('table-body');
      document.getElementById('count-badge').textContent = surveyors.length;
      if (!surveyors.length) {
        tbody.innerHTML = `<tr><td colspan="4" class="no-data"><i class="bi bi-inbox"></i> No surveyors found</td></tr>`;
        return;
      }
      tbody.innerHTML = surveyors.map((s, i) => {
        const sName = (s.username || '').replace(/'/g, "\\'");
        return `<tr>
          <td>${i + 1}</td>
          <td><strong>${escHtml(s.username)}</strong></td>
          <td>${escHtml(s.vendor)}</td>
          <td>
            <div class="action-btns">
              <button class="btn-icon" onclick="openEdit('${sName}')" title="Edit"><i class="bi bi-pencil"></i></button>
              <button class="btn-icon btn-del" onclick="deleteSurveyor('${sName}')" title="Delete"><i class="bi bi-trash"></i></button>
            </div>
          </td>
        </tr>`;
      }).join('');
    }

    function renderVendorRadios(selected) {
      const container = document.getElementById('vendor-radio-group');
      if (!vendors.length) {
        container.innerHTML = '<p style="color:var(--muted);font-size:13px;">No vendors available</p>';
        return;
      }
      container.innerHTML = vendors.map(v =>
        `<div class="radio-item">
          <input type="radio" name="vendor" id="v-${v}" value="${v}" ${selected === v ? 'checked' : ''} onchange="checkForm()">
          <label for="v-${v}">${v}</label>
        </div>`
      ).join('');
    }

    function openCreate() {
      document.getElementById('orig-username').value = '';
      document.getElementById('modal-title').textContent = 'Add Surveyor';
      document.getElementById('input-name').value = '';
      document.getElementById('alert-err').classList.remove('show');
      document.getElementById('btn-save').disabled = true;
      renderVendorRadios();
      document.getElementById('modal').classList.add('show');
    }

    function openEdit(username) {
      const s = surveyors.find(x => x.username === username);
      if (!s) return;
      document.getElementById('orig-username').value = username;
      document.getElementById('modal-title').textContent = 'Edit Surveyor';
      document.getElementById('input-name').value = username;
      document.getElementById('alert-err').classList.remove('show');
      document.getElementById('btn-save').disabled = false;
      renderVendorRadios(s.vendor);
      document.getElementById('modal').classList.add('show');
    }

    function closeModal() {
      document.getElementById('modal').classList.remove('show');
    }

    function checkForm() {
      const name = document.getElementById('input-name').value.trim();
      const vendor = document.querySelector('input[name="vendor"]:checked');
      document.getElementById('btn-save').disabled = !(name && vendor);
    }

    async function saveSurveyor() {
      const orig     = document.getElementById('orig-username').value;
      const username = document.getElementById('input-name').value.trim();
      const vendorEl = document.querySelector('input[name="vendor"]:checked');
      const vendor   = vendorEl ? vendorEl.value : '';
      const btn      = document.getElementById('btn-save');
      const mode     = orig ? 'edit' : 'create';

      document.getElementById('alert-err').classList.remove('show');
      btn.disabled = true; btn.textContent = 'Saving...';

      try {
        const res = await fetch('../../API/admin/survey_cqt/save_surveyor_cqt.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({ mode, orig_username: orig, username, vendor })
        });
        const json = await res.json();
        if (json.success) {
          closeModal();
          loadSurveyors();
        } else {
          document.getElementById('alert-err').classList.add('show');
          document.getElementById('err-text').textContent = json.message;
          btn.disabled = false; btn.textContent = 'Save';
        }
      } catch(e) {
        document.getElementById('alert-err').classList.add('show');
        document.getElementById('err-text').textContent = 'Connection error';
        btn.disabled = false; btn.textContent = 'Save';
      }
    }

    async function deleteSurveyor(username) {
      if (!confirm('Delete surveyor "' + username + '"?')) return;
      try {
        const res  = await fetch('../../API/admin/survey_cqt/save_surveyor_cqt.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({ mode: 'delete', username })
        });
        const json = await res.json();
        if (json.success) loadSurveyors();
        else alert(json.message);
      } catch(e) { alert('Connection error'); }
    }

    function escHtml(s) {
      return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    window.addEventListener('DOMContentLoaded', async () => {
      await loadVendors();
      loadSurveyors();
    });
  </script>
</body>
</html>