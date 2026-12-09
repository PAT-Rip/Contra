<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BAUT List RBL — CONTRA</title>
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
    .card { background:var(--white); border-radius:14px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(47,79,111,.06); margin-bottom:24px; }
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
    tfoot.baut-total td { padding:10px 16px; font-size:12.5px; font-weight:700; color:var(--primary); background:#e8f0fe; border-top:2px solid var(--border); text-align:center; white-space:nowrap; }
    tfoot.baut-total td:first-child { text-align:left; background:#f0f5fa; color:var(--muted); font-weight:600; }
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
      <div class="page-header-title">BAUT List — RBL</div>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="bi bi-file-earmark-check-fill"></i> BAUT List Lastmile <span class="card-count" id="lm-count-badge">—</span></div>
      </div>
      <div class="filter-bar">
        <input type="text" class="filter-input" id="lm-f-cluster" placeholder="🔍 Filter Cluster ID..." oninput="applyLmFilters()">
        <input type="text" class="filter-input" id="lm-f-cluster-name" placeholder="🔍 Filter Cluster Name..." oninput="applyLmFilters()">
        <input type="text" class="filter-input" id="lm-f-vendor" placeholder="🔍 Filter Vendor..." oninput="applyLmFilters()">
        <input type="text" class="filter-input" id="lm-f-creator" placeholder="🔍 Filter Create By..." oninput="applyLmFilters()">
        <button class="btn-filter-reset" onclick="resetLmFilters()"><i class="bi bi-x-circle"></i> Reset</button>
      </div>
      <div class="table-wrap">
        <table id="lm-baut-table">
          <thead><tr>
            <th class="sortable" onclick="sortLmTable(0)">No <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(1)">Cluster ID <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(2)">Cluster Name <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(3)">Vendor <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(4)">No. BAUT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(5)">Created <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(6)">Create By <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(7)">Total Lines <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(8)">Total FAT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(9)">Total HP <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortLmTable(10)">Total Revision <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
          </tr></thead>
          <tbody id="lm-table-body">
            <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:130px"></div></td><td><div class="skel" style="width:60px"></div></td><td><div class="skel" style="width:120px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
          </tbody>
          <tfoot class="baut-total" id="lm-table-foot"></tfoot>
        </table>
      </div>
      <div class="table-footer">
        <div class="pagination-info" id="lm-pagination-info">—</div>
        <div class="pagination-btns" id="lm-pagination-btns"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="bi bi-file-earmark-check-fill"></i> BAUT List Feeder <span class="card-count" id="fd-count-badge">—</span></div>
      </div>
      <div class="filter-bar">
        <input type="text" class="filter-input" id="fd-f-cluster" placeholder="🔍 Filter Cluster ID..." oninput="applyFdFilters()">
        <input type="text" class="filter-input" id="fd-f-cluster-name" placeholder="🔍 Filter Cluster Name..." oninput="applyFdFilters()">
        <input type="text" class="filter-input" id="fd-f-vendor" placeholder="🔍 Filter Vendor..." oninput="applyFdFilters()">
        <input type="text" class="filter-input" id="fd-f-creator" placeholder="🔍 Filter Create By..." oninput="applyFdFilters()">
        <button class="btn-filter-reset" onclick="resetFdFilters()"><i class="bi bi-x-circle"></i> Reset</button>
      </div>
      <div class="table-wrap">
        <table id="fd-baut-table">
          <thead><tr>
            <th class="sortable" onclick="sortFdTable(0)">No <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortFdTable(1)">Cluster ID <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortFdTable(2)">Cluster Name <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortFdTable(3)">Vendor <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortFdTable(4)">No. BAUT <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortFdTable(5)">Created <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortFdTable(6)">Create By <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortFdTable(7)">Total Core Used <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortFdTable(8)">Total HP <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
            <th class="sortable" onclick="sortFdTable(9)">Total Revision <span class="sort-icon"><span class="asc"></span><span class="desc"></span></span></th>
          </tr></thead>
          <tbody id="fd-table-body">
            <tr class="skeleton-row"><td><div class="skel" style="width:24px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:130px"></div></td><td><div class="skel" style="width:60px"></div></td><td><div class="skel" style="width:120px"></div></td><td><div class="skel" style="width:90px"></div></td><td><div class="skel" style="width:100px"></div></td><td><div class="skel" style="width:50px"></div></td><td><div class="skel" style="width:40px"></div></td><td><div class="skel" style="width:40px"></div></td></tr>
          </tbody>
          <tfoot class="baut-total" id="fd-table-foot"></tfoot>
        </table>
      </div>
      <div class="table-footer">
        <div class="pagination-info" id="fd-pagination-info">—</div>
        <div class="pagination-btns" id="fd-pagination-btns"></div>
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
    const INACTIVE_MS = 15 * 60 * 1000;
    let inactiveTimer;
    function resetTimer() { clearTimeout(inactiveTimer); inactiveTimer = setTimeout(() => doLogout(), INACTIVE_MS); }
    function doLogout() { sessionStorage.removeItem('tab_active'); fetch('../logout.php',{method:'POST',keepalive:true}); window.location.href='../../login.php'; }
    ['mousemove','mousedown','keydown','scroll','touchstart','click'].forEach(e=>document.addEventListener(e,resetTimer,{passive:true}));
    resetTimer();

    function escHtml(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
    function vendorBadge(v){if(!v)return'<span class="badge badge-def">—</span>';const k=v.toUpperCase();if(k==='ADMIN')return`<span class="badge badge-admin">${escHtml(v)}</span>`;const m={FH:'fh',YOFC:'yofc',ZTE:'zte',MKN:'mkn'};return`<span class="badge badge-${m[k]||'def'}">${escHtml(v)}</span>`;}

    const PAGE_SIZE = 20;
    function buildPagination(id, cp, tp, fn) {
      const btns=document.getElementById(id); if(tp<=1){btns.innerHTML='';return;}
      let h=`<button class="pg-btn" onclick="${fn}(${cp-1})" ${cp===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;
      for(let p=1;p<=tp;p++){if(p===1||p===tp||Math.abs(p-cp)<=1)h+=`<button class="pg-btn ${p===cp?'active':''}" onclick="${fn}(${p})">${p}</button>`;else if(Math.abs(p-cp)===2)h+=`<button class="pg-btn" disabled style="border:none;background:none;cursor:default;color:var(--muted)">…</button>`;}
      h+=`<button class="pg-btn" onclick="${fn}(${cp+1})" ${cp===tp?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;
      btns.innerHTML=h;
    }

    let lmAllData=[],lmFiltered=[],lmSortCol=-1,lmSortDir='asc',lmPage=1,lmRevisions={};
    async function loadLmBautList(){
      document.getElementById('lm-table-body').innerHTML=`<tr><td colspan="11" class="no-data"><i class="bi bi-hourglass-split"></i> Loading...</td></tr>`;
      try{const json=await(await fetch('../../API/admin/get_baut_list_lm_rbl.php')).json();if(!json.success){document.getElementById('lm-table-body').innerHTML=`<tr><td colspan="11" class="no-data"><i class="bi bi-exclamation-triangle"></i>${escHtml(json.message)}</td></tr>`;return;}lmAllData=json.data;lmRevisions=json.revisions||{};lmFiltered=[...lmAllData];lmPage=1;renderLmTable();}catch(e){document.getElementById('lm-table-body').innerHTML=`<tr><td colspan="11" class="no-data"><i class="bi bi-exclamation-triangle"></i>Failed to connect.</td></tr>`;}
    }
    function renderLmTable(){
      const tbody=document.getElementById('lm-table-body'),tfoot=document.getElementById('lm-table-foot'),total=lmFiltered.length,start=(lmPage-1)*PAGE_SIZE,end=Math.min(start+PAGE_SIZE,total),rows=lmFiltered.slice(start,end);
      document.getElementById('lm-count-badge').textContent=total;
      document.getElementById('lm-pagination-info').textContent=total===0?'No data':`Showing ${start+1}–${end} of ${total} entries`;
      if(rows.length===0){tbody.innerHTML=`<tr><td colspan="11" class="no-data"><i class="bi bi-inbox"></i>No matching data found</td></tr>`;if(tfoot)tfoot.innerHTML='';buildPagination('lm-pagination-btns',lmPage,0,'goLmPage');return;}
      tbody.innerHTML=rows.map(r=>`<tr><td>${r.no||'-'}</td><td><strong>${escHtml(r.cluster_id||'-')}</strong></td><td>${escHtml(r.cluster_name||'-')}</td><td>${vendorBadge(r.vendor)}</td><td>${escHtml(r.no_baut||'-')}</td><td>${r.created?new Date(r.created).toLocaleDateString('en-GB'):'-'}</td><td>${escHtml(r.create_by||'-')}</td><td style="text-align:center">${r.total_lines||0}</td><td style="text-align:center">${r.total_fat||0}</td><td style="text-align:center">${r.total_hp||0}</td><td style="text-align:center">${revisionCell(r.cluster_id,r.total_revision,'lm')}</td></tr>`).join('');
      if(tfoot){const sl=lmFiltered.reduce((s,r)=>s+(Number(r.total_lines)||0),0),sf=lmFiltered.reduce((s,r)=>s+(Number(r.total_fat)||0),0),sh=lmFiltered.reduce((s,r)=>s+(Number(r.total_hp)||0),0);tfoot.innerHTML=`<tr><td colspan="7">Total (${total.toLocaleString('en-US')} entries)</td><td>${sl.toLocaleString('en-US')}</td><td>${sf.toLocaleString('en-US')}</td><td>${sh.toLocaleString('en-US')}</td><td>—</td></tr>`;}
      buildPagination('lm-pagination-btns',lmPage,Math.ceil(total/PAGE_SIZE),'goLmPage');
    }
    function goLmPage(p){const tp=Math.ceil(lmFiltered.length/PAGE_SIZE);if(p<1||p>tp)return;lmPage=p;renderLmTable();}
    function applyLmFilters(){const c=(document.getElementById('lm-f-cluster')?.value||'').toLowerCase(),cn=(document.getElementById('lm-f-cluster-name')?.value||'').toLowerCase(),v=(document.getElementById('lm-f-vendor')?.value||'').toLowerCase(),cr=(document.getElementById('lm-f-creator')?.value||'').toLowerCase();lmFiltered=lmAllData.filter(r=>(!c||(r.cluster_id||'').toLowerCase().includes(c))&&(!cn||(r.cluster_name||'').toLowerCase().includes(cn))&&(!v||(r.vendor||'').toLowerCase().includes(v))&&(!cr||(r.create_by||'').toLowerCase().includes(cr)));lmPage=1;renderLmTable();}
    function resetLmFilters(){['lm-f-cluster','lm-f-cluster-name','lm-f-vendor','lm-f-creator'].forEach(id=>{const el=document.getElementById(id);if(el)el.value='';});lmFiltered=[...lmAllData];lmPage=1;renderLmTable();}
    function sortLmTable(col){if(lmSortCol===col)lmSortDir=lmSortDir==='asc'?'desc':'asc';else{lmSortCol=col;lmSortDir='asc';}document.querySelectorAll('#lm-baut-table th').forEach((th,i)=>{th.classList.remove('sort-asc','sort-desc');if(i===col)th.classList.add('sort-'+lmSortDir);});const keys=['no','cluster_id','cluster_name','vendor','no_baut','created','create_by','total_lines','total_fat','total_hp','total_revision'];lmFiltered.sort((a,b)=>{const va=a[keys[col]]??'',vb=b[keys[col]]??'';const cmp=isNaN(va)||isNaN(vb)?String(va).localeCompare(String(vb)):Number(va)-Number(vb);return lmSortDir==='asc'?cmp:-cmp;});lmPage=1;renderLmTable();}

    let fdAllData=[],fdFiltered=[],fdSortCol=-1,fdSortDir='asc',fdPage=1,fdRevisions={};
    async function loadFdBautList(){
      document.getElementById('fd-table-body').innerHTML=`<tr><td colspan="10" class="no-data"><i class="bi bi-hourglass-split"></i> Loading...</td></tr>`;
      try{const json=await(await fetch('../../API/admin/get_baut_list_fd_rbl.php')).json();if(!json.success){document.getElementById('fd-table-body').innerHTML=`<tr><td colspan="10" class="no-data"><i class="bi bi-exclamation-triangle"></i>${escHtml(json.message)}</td></tr>`;return;}fdAllData=json.data;fdRevisions=json.revisions||{};fdFiltered=[...fdAllData];fdPage=1;renderFdTable();}catch(e){document.getElementById('fd-table-body').innerHTML=`<tr><td colspan="10" class="no-data"><i class="bi bi-exclamation-triangle"></i>Failed to connect.</td></tr>`;}
    }
    function renderFdTable(){
      const tbody=document.getElementById('fd-table-body'),tfoot=document.getElementById('fd-table-foot'),total=fdFiltered.length,start=(fdPage-1)*PAGE_SIZE,end=Math.min(start+PAGE_SIZE,total),rows=fdFiltered.slice(start,end);
      document.getElementById('fd-count-badge').textContent=total;
      document.getElementById('fd-pagination-info').textContent=total===0?'No data':`Showing ${start+1}–${end} of ${total} entries`;
      if(rows.length===0){tbody.innerHTML=`<tr><td colspan="10" class="no-data"><i class="bi bi-inbox"></i>No matching data found</td></tr>`;if(tfoot)tfoot.innerHTML='';buildPagination('fd-pagination-btns',fdPage,0,'goFdPage');return;}
      tbody.innerHTML=rows.map(r=>`<tr><td>${r.no||'-'}</td><td><strong>${escHtml(r.cluster_id||'-')}</strong></td><td>${escHtml(r.cluster_name||'-')}</td><td>${vendorBadge(r.vendor)}</td><td>${escHtml(r.no_baut||'-')}</td><td>${r.created?new Date(r.created).toLocaleDateString('en-GB'):'-'}</td><td>${escHtml(r.create_by||'-')}</td><td style="text-align:center">${r.total_core_used||0}</td><td style="text-align:center">${r.total_hp||0}</td><td style="text-align:center">${revisionCell(r.cluster_id,r.total_revision,'fd')}</td></tr>`).join('');
      if(tfoot){const sc=fdFiltered.reduce((s,r)=>s+(Number(r.total_core_used)||0),0),sh=fdFiltered.reduce((s,r)=>s+(Number(r.total_hp)||0),0);tfoot.innerHTML=`<tr><td colspan="7">Total (${total.toLocaleString('en-US')} entries)</td><td>${sc.toLocaleString('en-US')}</td><td>${sh.toLocaleString('en-US')}</td><td>—</td></tr>`;}
      buildPagination('fd-pagination-btns',fdPage,Math.ceil(total/PAGE_SIZE),'goFdPage');
    }
    function goFdPage(p){const tp=Math.ceil(fdFiltered.length/PAGE_SIZE);if(p<1||p>tp)return;fdPage=p;renderFdTable();}
    function applyFdFilters(){const c=(document.getElementById('fd-f-cluster')?.value||'').toLowerCase(),cn=(document.getElementById('fd-f-cluster-name')?.value||'').toLowerCase(),v=(document.getElementById('fd-f-vendor')?.value||'').toLowerCase(),cr=(document.getElementById('fd-f-creator')?.value||'').toLowerCase();fdFiltered=fdAllData.filter(r=>(!c||(r.cluster_id||'').toLowerCase().includes(c))&&(!cn||(r.cluster_name||'').toLowerCase().includes(cn))&&(!v||(r.vendor||'').toLowerCase().includes(v))&&(!cr||(r.create_by||'').toLowerCase().includes(cr)));fdPage=1;renderFdTable();}
    function resetFdFilters(){['fd-f-cluster','fd-f-cluster-name','fd-f-vendor','fd-f-creator'].forEach(id=>{const el=document.getElementById(id);if(el)el.value='';});fdFiltered=[...fdAllData];fdPage=1;renderFdTable();}
    function sortFdTable(col){if(fdSortCol===col)fdSortDir=fdSortDir==='asc'?'desc':'asc';else{fdSortCol=col;fdSortDir='asc';}document.querySelectorAll('#fd-baut-table th').forEach((th,i)=>{th.classList.remove('sort-asc','sort-desc');if(i===col)th.classList.add('sort-'+fdSortDir);});const keys=['no','cluster_id','cluster_name','vendor','no_baut','created','create_by','total_core_used','total_hp','total_revision'];fdFiltered.sort((a,b)=>{const va=a[keys[col]]??'',vb=b[keys[col]]??'';const cmp=isNaN(va)||isNaN(vb)?String(va).localeCompare(String(vb)):Number(va)-Number(vb);return fdSortDir==='asc'?cmp:-cmp;});fdPage=1;renderFdTable();}

    window.addEventListener('DOMContentLoaded', () => { loadLmBautList(); loadFdBautList(); });

    // ── Revision Modal ─────────────────────────────────────────────────────
    function revisionCell(clusterId, totalRevision, source) {
      const rev = parseInt(totalRevision) || 0;
      if (rev <= 0) return `<span class="rev-zero">0</span>`;
      return `<button class="rev-link" onclick="openRevModal('${escHtml(clusterId)}','${source}')"><i class="bi bi-arrow-repeat"></i>${rev}</button>`;
    }

    function openRevModal(clusterId, source) {
      document.getElementById('modal-cluster-label').textContent = 'Cluster ID: ' + clusterId;
      const revMap = source === 'lm' ? lmRevisions : fdRevisions;
      const revs = revMap[clusterId];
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
          return `<tr><td>${revLabel}${latestTag}</td><td>${dateStr}</td></tr>`;
        }).join('');
        body.innerHTML = `<table class="rev-table"><thead><tr><th>Revision</th><th>Date</th></tr></thead><tbody>${rows}</tbody></table>`;
      }
      document.getElementById('rev-modal').classList.add('open');
    }

    function closeModal() { document.getElementById('rev-modal').classList.remove('open'); }
    function closeModalOutside(e) { if (e.target === document.getElementById('rev-modal')) closeModal(); }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
  </script>
</body>
</html>