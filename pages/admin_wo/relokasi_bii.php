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

$access = $_SESSION['access'] ?? '';
if (empty($_SESSION['user_id']) || !is_admin_wo_access($access)) {
    // Halaman ini dimuat di dalam iframe → beri sinyal ke parent
    echo '<!DOCTYPE html><html><body><script>
        if (window.parent && window.parent !== window) {
            window.parent.postMessage({type:"session_expired"}, "*");
        } else {
            window.location.href = "../../login.php";
        }
    <\/script></body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Relocation Progress</title>
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --c-bg: #EEF1F5; --c-surface: #FFFFFF; --c-border: #DDE2E9; --c-border-md: #C4CDD8;
      --c-text: #111827; --c-muted: #526070; --c-faint: #8FA0B0;
      --c-accent: #0B5E58; --c-accent-dk: #084742; --c-accent-lt: #C8E8E4; --c-accent-bg: #EDF7F6;
      --ny-bg: #F1F3F5;  --ny-tx: #526070;
      --ip-bg: #EBF1FB;  --ip-tx: #1D4ED8;
      --dn-bg: #EAFAF0;  --dn-tx: #15803D;
      --radius: 10px; --shadow-sm: 0 1px 3px rgba(16,24,40,.06), 0 1px 2px rgba(16,24,40,.04);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', system-ui, sans-serif; background: var(--c-bg); color: var(--c-text); font-size: 13px; line-height: 1.5; -webkit-font-smoothing: antialiased; }
    .page-wrap { padding: 24px 24px 72px; }

    .page-heading { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
    .page-heading-icon { width: 40px; height: 40px; border-radius: 10px; background: var(--c-accent); border: 1px solid var(--c-accent-dk); display: flex; align-items: center; justify-content: center; font-size: 17px; color: #fff; box-shadow: 0 2px 8px rgba(11,94,88,.25); }
    .page-heading h1 { font-size: 16px; font-weight: 800; letter-spacing: -.4px; line-height: 1.2; }
    .page-heading p { font-size: 11.5px; color: var(--c-faint); margin-top: 2px; }

    .card { background: var(--c-surface); border: 1px solid var(--c-border); border-radius: var(--radius); box-shadow: var(--shadow-sm); margin-bottom: 16px; }
    .card-head { padding: 12px 16px; border-bottom: 1px solid var(--c-border); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .card-title { font-size: 12.5px; font-weight: 700; display: flex; align-items: center; gap: 8px; }
    .card-title i { color: var(--c-accent); }
    .count-pill { font-size: 11px; font-weight: 700; background: var(--c-accent-bg); color: var(--c-accent); border-radius: 99px; padding: 2px 10px; }

    /* ── FILTER ── */
    .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; padding: 16px; }
    .f-field label { display: block; font-size: 10.5px; font-weight: 700; color: var(--c-muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 4px; }
    .f-input, .f-select { width: 100%; height: 34px; padding: 0 10px; font: inherit; font-size: 12.5px; color: var(--c-text); background: #fff; border: 1px solid var(--c-border-md); border-radius: 7px; outline: none; transition: border-color .15s, box-shadow .15s; }
    .f-input:focus, .f-select:focus { border-color: var(--c-accent); box-shadow: 0 0 0 3px rgba(11,94,88,.12); }
    .combo { position: relative; }
    .combo-list { display: none; position: absolute; top: calc(100% + 3px); left: 0; right: 0; max-height: 220px; overflow-y: auto; background: #fff; border: 1px solid var(--c-border-md); border-radius: 7px; box-shadow: 0 10px 28px rgba(16,24,40,.14); z-index: 40; }
    .combo-list.show { display: block; }
    .combo-item { padding: 7px 10px; font-size: 12.5px; cursor: pointer; }
    .combo-item:hover, .combo-item.hl { background: var(--c-accent-bg); color: var(--c-accent-dk); }
    .combo-empty { padding: 9px 10px; font-size: 12px; color: var(--c-faint); }
    .filter-actions { padding: 0 16px 16px; display: flex; gap: 8px; }
    .btn { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 14px; font: inherit; font-size: 12.5px; font-weight: 600; border-radius: 7px; cursor: pointer; border: 1px solid var(--c-border-md); background: #fff; color: var(--c-muted); }
    .btn:hover { border-color: var(--c-accent); color: var(--c-accent); }
    .btn-primary { background: var(--c-accent); border-color: var(--c-accent-dk); color: #fff; }
    .btn-primary:hover { background: var(--c-accent-dk); color: #fff; }

    /* ── PIVOT ── */
    .pivot-wrap { overflow-x: auto; padding: 16px; }
    table.pivot { border-collapse: collapse; min-width: 100%; font-size: 12.5px; }
    table.pivot th, table.pivot td { border: 1px solid var(--c-border); padding: 8px 14px; text-align: center; white-space: nowrap; }
    table.pivot thead th { background: #F0F5FA; color: var(--c-muted); font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; }
    table.pivot th:first-child, table.pivot td:first-child { text-align: center; background: #fff; font-weight: 600; }
    table.pivot td.zero { color: var(--c-border-md); }
    table.pivot tr.total td, table.pivot td.total, table.pivot th.total { background: var(--c-accent-bg); font-weight: 700; color: var(--c-accent-dk); }
    table.pivot tr.total td:first-child { background: var(--c-accent-bg); }

    /* ── DATA TABLE ── */
    .table-wrap { overflow: auto; max-height: 560px; }
    table.data { border-collapse: separate; border-spacing: 0; width: 100%; font-size: 12px; }
    table.data th { position: sticky; top: 0; z-index: 2; background: #F0F5FA; color: var(--c-muted); font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; text-align: left; padding: 10px 12px; white-space: nowrap; border-bottom: 1px solid var(--c-border); }
    table.data td { padding: 9px 12px; border-bottom: 1px solid #EEF1F5; white-space: nowrap; vertical-align: middle; }
    table.data tbody tr:hover td { background: #F8FAFC; }
    td.num { text-align: right; font-variant-numeric: tabular-nums; }
    td.muted, .dash { color: var(--c-faint); }
    td.remark-cell { max-width: 260px; }
    .cable-line { display: grid; grid-template-columns: 56px auto; column-gap: 16px; line-height: 1.55; }
    .cable-line .cq { text-align: right; font-variant-numeric: tabular-nums; min-width: 32px; }
    .remark-link { display: block; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--c-accent); font-weight: 500; cursor: pointer; }
    .remark-link:hover { text-decoration: underline; }
    .no-data { text-align: center; padding: 40px 16px !important; color: var(--c-faint); }

    .badge { display: inline-block; padding: 2px 10px; border-radius: 99px; font-size: 11px; font-weight: 700; }
    .badge.ny { background: var(--ny-bg); color: var(--ny-tx); }
    .badge.ip { background: var(--ip-bg); color: var(--ip-tx); }
    .badge.dn { background: var(--dn-bg); color: var(--dn-tx); }

    .pager { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding: 10px 16px; border-top: 1px solid var(--c-border); font-size: 12px; color: var(--c-muted); }
    .pager-btns { display: flex; gap: 6px; align-items: center; }
    .pager select { height: 28px; border: 1px solid var(--c-border-md); border-radius: 6px; font: inherit; font-size: 12px; padding: 0 6px; }
    .pager .btn { height: 28px; padding: 0 10px; }
    .pager .btn:disabled { opacity: .45; cursor: default; }

    /* ── MODAL ── */
    .modal-bg { display: none; position: fixed; inset: 0; background: rgba(17,24,39,.5); z-index: 100; align-items: center; justify-content: center; padding: 20px; }
    .modal-bg.show { display: flex; }
    .modal { background: #fff; width: 100%; max-width: 560px; max-height: 85vh; display: flex; flex-direction: column; border-radius: 12px; box-shadow: 0 24px 60px rgba(16,24,40,.3); }
    .modal-head { padding: 16px 20px; border-bottom: 1px solid var(--c-border); display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
    .modal-head h2 { font-size: 14px; font-weight: 800; }
    .modal-sub { font-size: 11.5px; color: var(--c-faint); margin-top: 2px; }
    .modal-close { border: none; background: none; font-size: 18px; color: var(--c-muted); cursor: pointer; line-height: 1; }
    .modal-close:hover { color: var(--c-text); }
    .modal-body { padding: 18px 20px; overflow-y: auto; }
    .remark-text { white-space: pre-wrap; word-break: break-word; font-size: 13px; line-height: 1.65; }
    .remark-src { margin-top: 14px; font-size: 11px; color: var(--c-faint); }
  </style>
</head>
<body>
<div class="page-wrap">

  <div class="page-heading">
    <div class="page-heading-icon"><i class="bi bi-diagram-3-fill"></i></div>
    <div>
      <h1>Relocation Progress</h1>
      <p>Status konstruksi gabungan master_bii &amp; progress_bii</p>
    </div>
  </div>

  <!-- FILTER -->
  <div class="card">
    <div class="card-head"><div class="card-title"><i class="bi bi-funnel-fill"></i> Filter</div></div>
    <div class="filter-grid">
      <div class="f-field">
        <label>Ruas</label>
        <div class="combo">
          <input type="text" class="f-input" id="f-ruas" placeholder="Ketik ruas…" autocomplete="off">
          <div class="combo-list" id="cl-ruas"></div>
        </div>
      </div>
      <div class="f-field">
        <label>Fishbone</label>
        <div class="combo">
          <input type="text" class="f-input" id="f-fishbone" placeholder="Ketik fishbone…" autocomplete="off">
          <div class="combo-list" id="cl-fishbone"></div>
        </div>
      </div>
      <div class="f-field"><label>Segment</label><select class="f-select" id="f-segment"><option value="">Semua</option></select></div>
      <div class="f-field"><label>Vendor</label><select class="f-select" id="f-vendor"><option value="">Semua</option></select></div>
      <div class="f-field"><label>Skema</label><select class="f-select" id="f-skema"><option value="">Semua</option></select></div>
      <div class="f-field"><label>General Status Construction</label><select class="f-select" id="f-status"><option value="">Semua</option></select></div>
    </div>
    <div class="filter-actions">
      <button class="btn btn-primary" onclick="loadData()"><i class="bi bi-search"></i> Terapkan</button>
      <button class="btn" onclick="resetFilters()"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
    </div>
  </div>

  <!-- PIVOT -->
  <div class="card">
    <div class="card-head">
      <div class="card-title"><i class="bi bi-table"></i> Pivot — General Status Construction × Segment <span style="font-weight:500;color:var(--c-faint)">(jumlah ruas)</span></div>
    </div>
    <div class="pivot-wrap" id="pivot-wrap"><div class="no-data">Memuat…</div></div>
  </div>

  <!-- TABLE -->
  <div class="card">
    <div class="card-head">
      <div class="card-title"><i class="bi bi-list-ul"></i> Data Relokasi <span class="count-pill" id="row-count">0</span></div>
    </div>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>No</th><th>Ruas</th><th>Segment</th><th>Fishbone List</th><th>Skema</th><th>Cable Type / Qty</th><th>General Status</th>
            <th>Finish Survey</th><th>Survey Status</th><th>Plan Civil (m)</th>
            <th>Vendor Trenching</th><th>Total Trenching (m)</th><th>Start Trenching</th><th>Finish Trenching</th><th>Trenching Status</th>
            <th>Vendor Pulling</th><th>Total Pulling (m)</th><th>Start Pulling</th><th>Finish Pulling</th><th>Pulling Status</th>
            <th>Remark</th>
          </tr>
        </thead>
        <tbody id="tbody"><tr><td colspan="21" class="no-data">Memuat…</td></tr></tbody>
      </table>
    </div>
    <div class="pager">
      <div id="pager-info"></div>
      <div class="pager-btns">
        <span>Baris/halaman</span>
        <select id="page-size" onchange="pageSize=+this.value;page=1;renderTable()">
          <option>25</option><option selected>50</option><option>100</option><option>200</option>
        </select>
        <button class="btn" id="btn-prev" onclick="gotoPage(page-1)"><i class="bi bi-chevron-left"></i></button>
        <span id="page-label"></span>
        <button class="btn" id="btn-next" onclick="gotoPage(page+1)"><i class="bi bi-chevron-right"></i></button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL REMARK -->
<div class="modal-bg" id="remark-modal" onclick="if(event.target===this)closeRemark()">
  <div class="modal">
    <div class="modal-head">
      <div><h2>Detail Remark</h2><div class="modal-sub" id="remark-sub"></div></div>
      <button class="modal-close" onclick="closeRemark()" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="modal-body">
      <div class="remark-text" id="remark-text"></div>
      <div class="remark-src" id="remark-src"></div>
    </div>
  </div>
</div>

<script>
  const API_URL = '../../API/bii/relokasi_bii_api.php';

  let rows = [];
  let page = 1;
  let pageSize = 50;
  const options = { ruas: [], fishbone: [] };

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const dash = '<span class="dash">—</span>';
  const txt  = v => (v === null || v === '' || v === undefined) ? dash : esc(v);
  const num  = v => {
    if (v === null || v === '' || v === undefined) return dash;
    const n = Number(String(v).replace(/,/g, ''));
    return isNaN(n) ? esc(v) : n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
  };

  async function api(params) {
    const res = await fetch(`${API_URL}?${new URLSearchParams(params)}`);
    if (res.status === 401) {
      if (window.parent && window.parent !== window) window.parent.postMessage({ type: 'session_expired' }, '*');
      throw new Error('Session expired');
    }
    const raw = await res.text();
    let json;
    try { json = JSON.parse(raw); }
    catch (_) { throw new Error('Respon server bukan JSON: ' + raw.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 250)); }
    if (!res.ok || !json.success) throw new Error(json.message || ('HTTP ' + res.status));
    return json.data;
  }

  // ── COMBO BOX (ketik → muncul list) ──────────────────────────────────────
  function setupCombo(inputId, listId, key) {
    const input = document.getElementById(inputId);
    const list  = document.getElementById(listId);
    let hl = -1, timer;

    function render() {
      const q = input.value.trim().toLowerCase();
      const items = options[key].filter(v => v.toLowerCase().includes(q)).slice(0, 60);
      hl = -1;
      list.innerHTML = items.length
        ? items.map(v => `<div class="combo-item" data-v="${esc(v)}">${esc(v)}</div>`).join('')
        : '<div class="combo-empty">Tidak ada hasil</div>';
      list.classList.add('show');
    }
    function pick(v) { input.value = v; list.classList.remove('show'); loadData(); }

    input.addEventListener('focus', render);
    input.addEventListener('input', () => { render(); clearTimeout(timer); timer = setTimeout(loadData, 400); });
    list.addEventListener('mousedown', e => {
      const it = e.target.closest('.combo-item');
      if (it) { e.preventDefault(); pick(it.dataset.v); }
    });
    input.addEventListener('blur', () => setTimeout(() => list.classList.remove('show'), 120));
    input.addEventListener('keydown', e => {
      const items = [...list.querySelectorAll('.combo-item')];
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (!items.length) return;
        hl = e.key === 'ArrowDown' ? Math.min(hl + 1, items.length - 1) : Math.max(hl - 1, 0);
        items.forEach((el, i) => el.classList.toggle('hl', i === hl));
        items[hl].scrollIntoView({ block: 'nearest' });
      } else if (e.key === 'Enter') {
        e.preventDefault();
        if (hl >= 0 && items[hl]) pick(items[hl].dataset.v);
        else { list.classList.remove('show'); clearTimeout(timer); loadData(); }
      } else if (e.key === 'Escape') list.classList.remove('show');
    });
  }

  function fillSelect(id, values) {
    const el = document.getElementById(id);
    el.innerHTML = '<option value="">Semua</option>' + values.map(v => `<option value="${esc(v)}">${esc(v)}</option>`).join('');
  }

  async function loadOptions() {
    try {
      const o = await api({ action: 'get_options' });
      options.ruas = o.ruas; options.fishbone = o.fishbone;
      fillSelect('f-segment', o.segment);
      fillSelect('f-vendor', o.vendor);
      fillSelect('f-skema', o.skema);
      fillSelect('f-status', o.status);
    } catch (e) { console.error(e); }
  }

  function getFilters() {
    return {
      ruas: document.getElementById('f-ruas').value.trim(),
      fishbone: document.getElementById('f-fishbone').value.trim(),
      segment: document.getElementById('f-segment').value,
      vendor: document.getElementById('f-vendor').value,
      skema: document.getElementById('f-skema').value,
      status: document.getElementById('f-status').value,
    };
  }

  function resetFilters() {
    ['f-ruas', 'f-fishbone', 'f-segment', 'f-vendor', 'f-skema', 'f-status'].forEach(id => document.getElementById(id).value = '');
    loadData();
  }

  // ── LOAD DATA ────────────────────────────────────────────────────────────
  async function loadData() {
    document.getElementById('tbody').innerHTML = '<tr><td colspan="21" class="no-data">Memuat…</td></tr>';
    try {
      const d = await api({ action: 'get_data', ...getFilters() });
      rows = d.rows; page = 1;
      document.getElementById('row-count').textContent = d.total.toLocaleString('id-ID');
      renderPivot(d.pivot);
      renderTable();
    } catch (e) {
      document.getElementById('tbody').innerHTML = `<tr><td colspan="21" class="no-data">${esc(e.message)}</td></tr>`;
      document.getElementById('pivot-wrap').innerHTML = `<div class="no-data">${esc(e.message)}</div>`;
    }
  }

  // ── PIVOT ────────────────────────────────────────────────────────────────
  function renderPivot(p) {
    if (!p.segments.length) { document.getElementById('pivot-wrap').innerHTML = '<div class="no-data">Tidak ada data</div>'; return; }
    const colTotals = Object.fromEntries(p.segments.map(s => [s, 0]));
    let grand = 0;

    let html = '<table class="pivot"><thead><tr><th>General Status</th>'
             + p.segments.map(s => `<th>${esc(s)}</th>`).join('') + '<th class="total">Total</th></tr></thead><tbody>';

    p.statuses.forEach(st => {
      let rowTotal = 0;
      html += `<tr><td>${esc(st)}</td>`;
      p.segments.forEach(s => {
        const n = p.matrix[st][s] || 0;
        rowTotal += n; colTotals[s] += n;
        html += `<td class="${n ? '' : 'zero'}">${n || '–'}</td>`;
      });
      grand += rowTotal;
      html += `<td class="total">${rowTotal}</td></tr>`;
    });

    html += '<tr class="total"><td>Total</td>' + p.segments.map(s => `<td>${colTotals[s]}</td>`).join('') + `<td>${grand}</td></tr></tbody></table>`;
    document.getElementById('pivot-wrap').innerHTML = html;
  }

  // ── TABLE ────────────────────────────────────────────────────────────────
  // Cable: satu baris per jenis (type di kiri, qty di kanan) sehingga sejajar saat lebih dari satu jenis
  function cableCell(list) {
    if (!list || !list.length) return dash;
    return '<div class="cable">' + list.map(c =>
      `<div class="cable-line"><span class="ct">${esc(c.type)}</span><span class="cq">${c.qty === null || c.qty === undefined ? '—' : Number(c.qty).toLocaleString('id-ID')}</span></div>`
    ).join('') + '</div>';
  }

  function statusBadge(v) {
    const cls = v === 'Done' ? 'dn' : v === 'On Progress' ? 'ip' : 'ny';
    return `<span class="badge ${cls}">${esc(v)}</span>`;
  }

  function renderTable() {
    const tbody = document.getElementById('tbody');
    const total = rows.length;
    const pages = Math.max(1, Math.ceil(total / pageSize));
    page = Math.min(Math.max(1, page), pages);
    const start = (page - 1) * pageSize;
    const slice = rows.slice(start, start + pageSize);

    if (!slice.length) {
      tbody.innerHTML = '<tr><td colspan="21" class="no-data">Tidak ada data</td></tr>';
    } else {
      tbody.innerHTML = slice.map((r, i) => `
        <tr>
          <td class="muted">${start + i + 1}</td>
          <td>${txt(r.ruas)}</td>
          <td>${txt(r.segment)}</td>
          <td>${txt(r.fishbone_list)}</td>
          <td>${txt(r.skema)}</td>
          <td>${cableCell(r.cables)}</td>
          <td>${statusBadge(r.general_status_construction)}</td>
          <td>${txt(r.finish_survey)}</td>
          <td>${txt(r.survey_status)}</td>
          <td class="num">${num(r.plan_civil_m)}</td>
          <td>${txt(r.vendor_trenching)}</td>
          <td class="num">${num(r.total_trenching_m)}</td>
          <td>${txt(r.start_trenching)}</td>
          <td>${txt(r.finish_trenching)}</td>
          <td>${txt(r.trenching_status)}</td>
          <td>${txt(r.vendor_pulling)}</td>
          <td class="num">${num(r.total_pulling_m)}</td>
          <td>${txt(r.start_pulling)}</td>
          <td>${txt(r.finish_pulling)}</td>
          <td>${txt(r.pulling_status)}</td>
          <td class="remark-cell">${r.remark
            ? `<a class="remark-link" onclick="openRemark(${start + i})" title="Klik untuk detail">${esc(r.remark)}</a>`
            : dash}</td>
        </tr>`).join('');
    }

    document.getElementById('pager-info').textContent = total
      ? `Menampilkan ${start + 1}–${Math.min(start + pageSize, total)} dari ${total.toLocaleString('id-ID')} baris` : '0 baris';
    document.getElementById('page-label').textContent = `${page} / ${pages}`;
    document.getElementById('btn-prev').disabled = page <= 1;
    document.getElementById('btn-next').disabled = page >= pages;
  }

  function gotoPage(p) { page = p; renderTable(); document.querySelector('.table-wrap').scrollTop = 0; }

  // ── REMARK POPUP ─────────────────────────────────────────────────────────
  function openRemark(idx) {
    const r = rows[idx];
    document.getElementById('remark-sub').textContent = [r.ruas, r.segment, r.fishbone_list].filter(Boolean).join(' · ');
    document.getElementById('remark-text').textContent = r.remark || '';
    document.getElementById('remark-src').textContent = r.remark_source ? `Sumber: ${r.remark_source}` : '';
    document.getElementById('remark-modal').classList.add('show');
  }
  function closeRemark() { document.getElementById('remark-modal').classList.remove('show'); }
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeRemark(); });

  // ── INIT ─────────────────────────────────────────────────────────────────
  ['f-segment', 'f-vendor', 'f-skema', 'f-status'].forEach(id => document.getElementById(id).addEventListener('change', loadData));
  setupCombo('f-ruas', 'cl-ruas', 'ruas');
  setupCombo('f-fishbone', 'cl-fishbone', 'fishbone');
  loadOptions();
  loadData();
</script>
</body>
</html>