<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BAUT List B2S — CONTRA</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="../../assets/img/contra_icon.png">
  <link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root { --primary:#2F4F6F; --accent:#1ABC9C; --accent-dark:#15a085; --accent-soft:#e8faf6; --danger:#e05252; --danger-soft:#fdf2f2; --text:#1a2535; --muted:#7a8fa6; --border:#dce6f0; --surface:#f4f7fb; --white:#ffffff; }
    body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--surface); color:var(--text); min-height:100vh; }
    .page-content { flex:1; padding:28px; }
    .page-header { margin-bottom:24px; }
    .page-header-label { font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.8px; margin-bottom:4px; }
    .page-header-title { font-size:22px; font-weight:800; color:var(--text); letter-spacing:-.4px; }
    .card { background:var(--white); border-radius:14px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(47,79,111,.06); }
    .card-header { padding:18px 20px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
    .card-title { font-size:14px; font-weight:700; color:var(--text); display:flex; align-items:center; gap:8px; }
    .card-title i { color:var(--accent); }
    .card-count { font-size:12px; background:var(--accent-soft); color:var(--accent-dark); border-radius:100px; padding:2px 10px; font-weight:700; }
    .filter-bar { padding:14px 20px; border-bottom:1px solid var(--border); display:flex; gap:10px; flex-wrap:wrap; background:#fafcfe; }
    .filter-input { padding:8px 12px; border:1.5px solid var(--border); border-radius:8px; font-family:inherit; font-size:13px; color:var(--text); background:var(--white); outline:none; transition:border-color .2s; min-width:160px; }
    .filter-input:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(26,188,156,.1); }
    .filter-input::placeholder { color:#b5c4d1; }
    .btn-filter-reset { padding:8px 14px; border:1.5px solid var(--border); border-radius:8px; background:var(--white); color:var(--muted); font-family:inherit; font-size:13px; font-weight:600; cursor:pointer; transition:all .15s; display:flex; align-items:center; gap:6px; }
    .btn-filter-reset:hover { border-color:var(--danger); color:var(--danger); background:var(--danger-soft); }
    .table-wrap { overflow-x:auto; overflow-y:auto; max-height:600px; }
    table { width:100%; border-collapse:collapse; }
    thead tr { background:#f0f5fa; }
    th { padding:11px 16px; font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.5px; text-align:left; white-space:nowrap; border-bottom:1px solid var(--border); user-select:none; position:sticky; top:0; z-index:2; background:#f0f5fa; }
    th.sortable { cursor:pointer; }
    th.sortable:hover { color:var(--primary); }
    th .sort-icon { display:inline-flex; flex-direction:column; margin-left:5px; vertical-align:middle; gap:1px; }
    th .sort-icon span { display:block; width:0; height:0; border-left:4px solid transparent; border-right:4px solid transparent; opacity:.25; }
    th .sort-icon .asc { border-bottom:5px solid var(--muted); }
    th .sort-icon .desc { border-top:5px solid var(--muted); }
    th.sort-asc .sort-icon .asc { opacity:1; border-bottom-color:var(--accent); }
    th.sort-desc .sort-icon .desc { opacity:1; border-top-color:var(--accent); }
    td { padding:12px 16px; font-size:13px; color:var(--text); border-bottom:1px solid #f0f4f8; white-space:nowrap; }
    tr:last-child td { border-bottom:none; }
    tbody tr:hover { background:#f8fbff; }
    .no-data { text-align:center; color:var(--muted); padding:40px 20px; }
    .no-data i { font-size:28px; display:block; margin-bottom:10px; opacity:.4; }
    .badge { display:inline-block; padding:2px 10px; border-radius:100px; font-size:11px; font-weight:700; }
    .badge-fh { background:#e8f0fe; color:#3b5bdb; } .badge-yofc { background:#fff3bf; color:#9a6700; } .badge-zte { background:#ffe8cc; color:#c05600; } .badge-mkn { background:#e8faf6; color:#0d7a5f; } .badge-admin { background:#f0e8fe; color:#5e3da8; } .badge-def { background:#e8eef4; color:var(--primary); }
    .table-footer { padding:12px 20px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; background:#fafcfe; }
    .pagination-info { font-size:12.5px; color:var(--muted); }
    .pagination-btns { display:flex; gap:4px; }
    .pg-btn { width:32px; height:32px; border:1.5px solid var(--border); border-radius:7px; background:var(--white); color:var(--text); font-family:inherit; font-size:13px; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all .15s; }
    .pg-btn:hover { border-color:var(--accent); color:var(--accent); }
    .pg-btn.active { background:var(--accent); border-color:var(--accent); color:#fff; }
    .pg-btn:disabled { opacity:.4; cursor:not-allowed; }
    .skeleton-row td { padding:14px 16px; }
    .skel { height:13px; border-radius:6px; background:linear-gradient(90deg,#eef2f7 25%,#e2e8f0 50%,#eef2f7 75%); background-size:200% 100%; animation:shimmer 1.4s infinite; }
    @keyframes shimmer { to { background-position:-200% 0; } }

    /* Revision badge / link */
    .rev-link { display:inline-flex; align-items:center; gap:5px; padding:2px 10px; border-radius:100px; font-size:11px; font-weight:700; background:#fff3bf; color:#9a6700; cursor:pointer; border:none; font-family:inherit; transition:background .15s, color .15s; }
    .rev-link:hover { background:#ffe066; color:#7a5200; }
    .rev-zero { display:inline-block; padding:2px 10px; border-radius:100px; font-size:11px; font-weight:700; background:#f0f4f8; color:var(--muted); }

    /* Modal */
    .modal-overlay { display:none; position:fixed; inset:0; background:rgba(15,25,50,.45); z-index:999; align-items:center; justify-content:center; }
    .modal-overlay.open { display:flex; }
    .modal-box { background:var(--white); border-radius:16px; box-shadow:0 8px 40px rgba(47,79,111,.18); width:100%; max-width:480px; margin:16px; overflow:hidden; animation:modal-in .2s ease; }
    @keyframes modal-in { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:translateY(0)} }
    .modal-header { padding:18px 20px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; }
    .modal-title { font-size:15px; font-weight:800; color:var(--text); display:flex; align-items:center; gap:8px; }
    .modal-title i { color:var(--accent); }
    .modal-cluster-id { font-size:12px; color:var(--muted); font-weight:600; margin-top:2px; }
    .modal-close { width:30px; height:30px; border:none; background:var(--surface); border-radius:8px; cursor:pointer; font-size:16px; color:var(--muted); display:flex; align-items:center; justify-content:center; transition:background .15s; }
    .modal-close:hover { background:var(--danger-soft); color:var(--danger); }
    .modal-body { padding:16px 20px; max-height:380px; overflow-y:auto; }
    .rev-table { width:100%; border-collapse:collapse; }
    .rev-table th { padding:8px 12px; font-size:11px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.5px; text-align:left; border-bottom:1px solid var(--border); background:#f8fbff; }
    .rev-table td { padding:10px 12px; font-size:13px; border-bottom:1px solid #f0f4f8; }
    .rev-table tr:last-child td { border-bottom:none; }
    .rev-badge { display:inline-block; padding:2px 10px; border-radius:100px; font-size:11px; font-weight:700; }
    .rev-badge-0 { background:var(--accent-soft); color:var(--accent-dark); }
    .rev-badge-n { background:#fff3bf; color:#9a6700; }
    .rev-latest { font-size:10px; font-weight:700; background:#e8f0fe; color:#3b5bdb; border-radius:100px; padding:1px 7px; margin-left:6px; }
    .modal-empty { text-align:center; color:var(--muted); padding:24px 0; font-size:13px; }
  </style>
</head>
<body>
  <main class="page-content">
    <div class="page-header">
      <div class="page-header-label">Data</div>
      <div class="page-header-title">BAUT List — B2S</div>
    </div>
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="bi bi-file-earmark-check-fill"></i> BAUT List <span class="card-count" id="count-badge">—</span></div>
      </div>
      <div class="filter-bar">
        <input type="text" class="filter-input" id="f-cluster" placeholder="🔍 Filter Cluster ID..." oninput="applyFilters()">
        <input type="text" class="filter-input" id="f-cluster-name" placeholder="🔍 Filter Cluster Name..." oninput="applyFilters()">
        <input type="text" class="filter-input" id="f-vendor" placeholder="🔍 Filter Vendor..." oninput="applyFilters()">
        <input type="text" class="filter-input" id="f-creator" placeholder="🔍 Filter Create By..." oninput="applyFilters()">
        <button class="btn-filter-reset" onclick="resetFilters()"><i class="bi bi-x-circle"></i> Reset</button>
      </div>
      <div class="table-wrap">
        <table id="baut-table">
          <thead>
            <tr>
              <th class="sortable" onclick="sortTable(0)">No <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(1)">Cluster ID <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(2)">Cluster Name <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(3)">Vendor <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(4)">No. BAUT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(5)">Created <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(6)">Create By <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(7)">Lines <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(8)">FAT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(9)">HP <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
              <th class="sortable" onclick="sortTable(10)">Total Revision <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            </tr>
          </thead>
          <tbody id="table-body">
            <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:130px"></div></td><td><div class="skel" style="width:60px"></div></td><td><div class="skel" style="width:200px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:60px"></div></td></tr>
            <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:120px"></div></td><td><div class="skel" style="width:50px"></div></td><td><div class="skel" style="width:180px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:80px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:60px"></div></td></tr>
          </tbody>
        </table>
      </div>
      <div class="table-footer">
        <div class="pagination-info" id="pagination-info">—</div>
        <div class="pagination-btns" id="pagination-btns"></div>
      </div>
    </div>
  </main>

  <!-- Revision Detail Modal -->
  <div class="modal-overlay" id="rev-modal" onclick="closeModalOutside(event)">
    <div class="modal-box">
      <div class="modal-header">
        <div>
          <div class="modal-title"><i class="bi bi-clock-history"></i> Revision History</div>
          <div class="modal-cluster-id" id="modal-cluster-label">—</div>
        </div>
        <button class="modal-close" onclick="closeModal()"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="modal-body" id="modal-body">
        <div class="modal-empty">No revision data.</div>
      </div>
    </div>
  </div>

  <script>
    function escHtml(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
    function vendorBadge(v){if(!v)return'<span class="badge badge-def">—</span>';const k=v.toUpperCase();if(k==='ADMIN')return`<span class="badge badge-admin">${escHtml(v)}</span>`;const m={FH:'fh',YOFC:'yofc',ZTE:'zte',MKN:'mkn'};return`<span class="badge badge-${m[k]||'def'}">${escHtml(v)}</span>`;}

    const PAGE_SIZE = 20;
    let allData = [], filteredData = [], revisionsMap = {}, sortCol = -1, sortDir = 'asc', currentPage = 1;

    function buildPagination(containerId, currentPage, totalPages, gofn) {
      const btns = document.getElementById(containerId);
      if (totalPages <= 1) { btns.innerHTML = ''; return; }
      let html = `<button class="pg-btn" onclick="${gofn}(${currentPage-1})" ${currentPage===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;
      for (let p = 1; p <= totalPages; p++) {
        if (p===1||p===totalPages||Math.abs(p-currentPage)<=1) html += `<button class="pg-btn ${p===currentPage?'active':''}" onclick="${gofn}(${p})">${p}</button>`;
        else if (Math.abs(p-currentPage)===2) html += `<button class="pg-btn" disabled style="border:none;background:none;cursor:default;color:var(--muted)">…</button>`;
      }
      html += `<button class="pg-btn" onclick="${gofn}(${currentPage+1})" ${currentPage===totalPages?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;
      btns.innerHTML = html;
    }

    async function loadBautList() {
      try {
        const res = await fetch('../../API/admin/get_baut_list.php');
        const json = await res.json();
        if (!json.success) { showTableError(json.message); return; }
        allData = json.data;
        revisionsMap = json.revisions || {};
        filteredData = [...allData];
        renderTable();
      } catch(e) { showTableError('Failed to connect to server.'); }
    }

    function revisionCell(clusterId, totalRevision) {
      const rev = parseInt(totalRevision) || 0;
      if (rev <= 0) return `<span class="rev-zero">0</span>`;
      return `<button class="rev-link" onclick="openRevModal('${escHtml(clusterId)}')"><i class="bi bi-arrow-repeat"></i>${rev}</button>`;
    }

    function renderTable() {
      const tbody = document.getElementById('table-body');
      const total = filteredData.length, start = (currentPage-1)*PAGE_SIZE, end = Math.min(start+PAGE_SIZE,total), rows = filteredData.slice(start,end);
      document.getElementById('count-badge').textContent = total;
      document.getElementById('pagination-info').textContent = total===0?'No data':`Showing ${start+1}–${end} of ${total} entries`;
      if (rows.length===0) { tbody.innerHTML=`<tr><td colspan="11" class="no-data"><i class="bi bi-inbox"></i>No matching data found</td></tr>`; buildPagination('pagination-btns',currentPage,0,'goPage'); return; }
      tbody.innerHTML = rows.map((r,i)=>`<tr>
        <td>${start+i+1}</td>
        <td><strong>${escHtml(r.cluster_id||'-')}</strong></td>
        <td>${escHtml(r.cluster_name||'-')}</td>
        <td>${vendorBadge(r.vendor)}</td>
        <td>${escHtml(r.no_baut||'-')}</td>
        <td>${r.created?new Date(r.created).toLocaleDateString('en-GB'):'-'}</td>
        <td>${escHtml(r.create_by||'-')}</td>
        <td style="text-align:right">${r.total_lines||0}</td>
        <td style="text-align:right">${r.total_fat||0}</td>
        <td style="text-align:right">${r.total_hp||0}</td>
        <td style="text-align:center">${revisionCell(r.cluster_id, r.total_revision)}</td>
      </tr>`).join('');
      buildPagination('pagination-btns', currentPage, Math.ceil(total/PAGE_SIZE), 'goPage');
    }

    function goPage(p) { const tp = Math.ceil(filteredData.length/PAGE_SIZE); if(p<1||p>tp)return; currentPage=p; renderTable(); }
    function showTableError(msg) { document.getElementById('table-body').innerHTML=`<tr><td colspan="11" class="no-data"><i class="bi bi-exclamation-triangle"></i>${escHtml(msg)}</td></tr>`; }

    function applyFilters() {
      const c=(document.getElementById('f-cluster')?.value||'').toLowerCase(), cn=(document.getElementById('f-cluster-name')?.value||'').toLowerCase(), v=(document.getElementById('f-vendor')?.value||'').toLowerCase(), cr=(document.getElementById('f-creator')?.value||'').toLowerCase();
      filteredData = allData.filter(r=>(!c||(r.cluster_id||'').toLowerCase().includes(c))&&(!cn||(r.cluster_name||'').toLowerCase().includes(cn))&&(!v||(r.vendor||'').toLowerCase().includes(v))&&(!cr||(r.create_by||'').toLowerCase().includes(cr)));
      currentPage=1; renderTable();
    }
    function resetFilters() { ['f-cluster','f-cluster-name','f-vendor','f-creator'].forEach(id=>{const el=document.getElementById(id);if(el)el.value='';}); filteredData=[...allData]; currentPage=1; renderTable(); }

    function sortTable(col) {
      if (sortCol===col) sortDir=sortDir==='asc'?'desc':'asc'; else {sortCol=col; sortDir='asc';}
      document.querySelectorAll('#baut-table th').forEach((th,i)=>{th.classList.remove('sort-asc','sort-desc');if(i===col)th.classList.add('sort-'+sortDir);});
      const keys=['_no','cluster_id','cluster_name','vendor','no_baut','created','create_by','total_lines','total_fat','total_hp','total_revision'];
      filteredData.sort((a,b)=>{const va=a[keys[col]]??'',vb=b[keys[col]]??'';const cmp=isNaN(va)||isNaN(vb)?String(va).localeCompare(String(vb)):Number(va)-Number(vb);return sortDir==='asc'?cmp:-cmp;});
      currentPage=1; renderTable();
    }

    // ── Modal ──────────────────────────────────────────────────────────────
    function openRevModal(clusterId) {
      document.getElementById('modal-cluster-label').textContent = 'Cluster ID: ' + clusterId;
      const revs = revisionsMap[clusterId];
      const body = document.getElementById('modal-body');
      if (!revs || revs.length === 0) {
        body.innerHTML = '<div class="modal-empty">No revision history found.</div>';
      } else {
        const lastIdx = revs.length - 1;
        const rows = revs.map((r, i) => {
          const isLatest = (i === lastIdx);
          const revLabel = r.revision_no === 0
            ? `<span class="rev-badge rev-badge-0">Original</span>`
            : `<span class="rev-badge rev-badge-n">Revisi ${r.revision_no}</span>`;
          const latestTag = isLatest ? `<span class="rev-latest">Latest</span>` : '';
          const dateStr = r.revision_date ? new Date(r.revision_date).toLocaleDateString('id-ID', {day:'2-digit', month:'long', year:'numeric'}) : '-';
          return `<tr>
            <td>${revLabel}${latestTag}</td>
            <td>${dateStr}</td>
          </tr>`;
        }).join('');
        body.innerHTML = `<table class="rev-table">
          <thead><tr><th>Revision</th><th>Date</th></tr></thead>
          <tbody>${rows}</tbody>
        </table>`;
      }
      document.getElementById('rev-modal').classList.add('open');
    }

    function closeModal() {
      document.getElementById('rev-modal').classList.remove('open');
    }

    function closeModalOutside(e) {
      if (e.target === document.getElementById('rev-modal')) closeModal();
    }

    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

    window.addEventListener('DOMContentLoaded', () => { loadBautList(); });
  </script>
</body>
</html>