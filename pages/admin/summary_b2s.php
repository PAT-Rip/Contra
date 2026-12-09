<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Summary B2S — CONTRA</title>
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
    .page-content { flex: 1; padding: 28px; }
    .page-header { margin-bottom: 24px; }
    .page-header-label { font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .8px; margin-bottom: 4px; }
    .page-header-title { font-size: 22px; font-weight: 800; color: var(--text); letter-spacing: -.4px; }

    .card { background: var(--white); border-radius: 14px; border: 1px solid var(--border); box-shadow: 0 2px 12px rgba(47,79,111,.06); margin-bottom: 24px; }
    .card-header { padding: 18px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
    .card-title { font-size: 14px; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 8px; }
    .card-title i { color: var(--accent); }
    .card-count { font-size: 12px; background: var(--accent-soft); color: var(--accent-dark); border-radius: 100px; padding: 2px 10px; font-weight: 700; }

    .filter-input { padding: 8px 12px; border: 1.5px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 13px; color: var(--text); background: var(--white); outline: none; transition: border-color .2s, box-shadow .2s; min-width: 120px; }
    .filter-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(26,188,156,.1); }
    .btn-filter-reset { padding: 8px 14px; border: 1.5px solid var(--border); border-radius: 8px; background: var(--white); color: var(--muted); font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s; display: flex; align-items: center; gap: 6px; }
    .btn-filter-reset:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-soft); }
    .btn-export { padding: 8px 16px; border: 1.5px solid var(--accent); border-radius: 8px; background: var(--accent); color: #fff; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; transition: all .15s; display: flex; align-items: center; gap: 6px; }
    .btn-export:hover { background: var(--accent-dark); border-color: var(--accent-dark); box-shadow: 0 3px 10px rgba(26,188,156,.3); }

    /* ── Multi-select vendor dropdown ── */
    .ms-wrap { position: relative; display: inline-block; }
    .ms-trigger { padding: 8px 32px 8px 12px; border: 1.5px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 13px; color: var(--text); background: var(--white); outline: none; cursor: pointer; min-width: 160px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; align-items: center; justify-content: space-between; gap: 6px; user-select: none; transition: border-color .2s, box-shadow .2s; }
    .ms-trigger:hover, .ms-trigger.open { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(26,188,156,.1); }
    .ms-trigger-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; }
    .ms-trigger-badge { background: var(--accent); color: #fff; border-radius: 100px; font-size: 11px; font-weight: 700; padding: 1px 7px; flex-shrink: 0; }
    .ms-trigger-arrow { color: var(--muted); font-size: 11px; flex-shrink: 0; transition: transform .2s; }
    .ms-trigger.open .ms-trigger-arrow { transform: rotate(180deg); }
    .ms-dropdown { position: absolute; top: calc(100% + 4px); left: 0; min-width: 220px; background: var(--white); border: 1.5px solid var(--border); border-radius: 10px; box-shadow: 0 8px 24px rgba(47,79,111,.13); z-index: 999; overflow: hidden; display: none; }
    .ms-dropdown.open { display: block; }
    .ms-search { padding: 10px 12px; border-bottom: 1px solid var(--border); }
    .ms-search input { width: 100%; border: 1.5px solid var(--border); border-radius: 7px; padding: 6px 10px; font-family: inherit; font-size: 12px; outline: none; color: var(--text); }
    .ms-search input:focus { border-color: var(--accent); }
    .ms-actions { display: flex; gap: 0; border-bottom: 1px solid var(--border); }
    .ms-action-btn { flex: 1; padding: 6px 10px; border: none; background: none; font-family: inherit; font-size: 11px; font-weight: 700; color: var(--accent-dark); cursor: pointer; transition: background .12s; }
    .ms-action-btn:hover { background: var(--accent-soft); }
    .ms-action-btn + .ms-action-btn { border-left: 1px solid var(--border); }
    .ms-list { max-height: 200px; overflow-y: auto; padding: 4px 0; }
    .ms-item { display: flex; align-items: center; gap: 9px; padding: 8px 14px; cursor: pointer; font-size: 13px; color: var(--text); transition: background .1s; }
    .ms-item:hover { background: var(--accent-soft); }
    .ms-item input[type=checkbox] { width: 15px; height: 15px; accent-color: var(--accent); flex-shrink: 0; cursor: pointer; }
    .ms-item label { cursor: pointer; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ms-item.checked { background: #f0faf7; }
    .ms-empty { padding: 16px 14px; font-size: 12px; color: var(--muted); text-align: center; }

    .table-wrap { overflow-x: auto; overflow-y: auto; max-height: 600px; }
    table { width: 100%; border-collapse: collapse; }
    thead tr { background: #f0f5fa; }
    th { padding: 11px 16px; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; text-align: left; white-space: nowrap; border-bottom: 1px solid var(--border); user-select: none; position: sticky; top: 0; z-index: 2; background: #f0f5fa; }
    .sortable-th { cursor: pointer; position: relative; padding-right: 22px !important; }
    .sortable-th:hover { color: var(--accent-dark); }
    .sortable-th::after { content: '\2195'; position: absolute; right: 7px; opacity: .35; font-size: 11px; }
    .sortable-th.sort-asc::after { content: '\2191'; opacity: 1; color: var(--accent-dark); }
    .sortable-th.sort-desc::after { content: '\2193'; opacity: 1; color: var(--accent-dark); }
    td { padding: 12px 16px; font-size: 13px; color: var(--text); border-bottom: 1px solid #f0f4f8; white-space: nowrap; }
    tr:last-child td { border-bottom: none; }
    tbody tr { transition: background .12s; }
    tbody tr:hover { background: #f8fbff; }
    .no-data { text-align:center; color: var(--muted); padding: 40px 20px; }
    .no-data i { font-size: 28px; display: block; margin-bottom: 10px; opacity: .4; }

    .table-footer { padding: 12px 20px; border-top: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: #fafcfe; }
    .pagination-info { font-size: 12.5px; color: var(--muted); }
    .pagination-btns { display: flex; gap: 4px; }
    .pg-btn { width: 32px; height: 32px; border: 1.5px solid var(--border); border-radius: 7px; background: var(--white); color: var(--text); font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all .15s; }
    .pg-btn:hover { border-color: var(--accent); color: var(--accent); }
    .pg-btn.active { background: var(--accent); border-color: var(--accent); color: #fff; }
    .pg-btn:disabled { opacity: .4; cursor: not-allowed; }

    .pivot-wrap { overflow-x: auto; overflow-y: auto; max-height: 500px; }
    .pivot-table { width: 100%; border-collapse: collapse; font-size: 13px; table-layout: auto; }
    .pivot-table th, .pivot-table td { padding: 11px 16px; border: 1px solid var(--border); text-align: center; }
    .pivot-table thead th { background: #f0f5fa; font-weight: 700; color: var(--muted); text-transform: uppercase; font-size: 11px; letter-spacing: .5px; white-space: nowrap; }
    .pivot-table th.col-status, .pivot-table td.col-status { min-width: 250px; text-align: left; white-space: normal; }
    .pivot-table thead th.col-status { background: #f0f5fa; }
    .pivot-table tbody td.col-status { font-weight: 600; color: var(--text); background: #fafcfe; }
    .pivot-table th.col-total, .pivot-table td.col-total { width: 100px; min-width: 100px; }
    .pivot-table th.col-vendor, .pivot-table td.col-vendor { min-width: 120px; }
    .pivot-table tbody tr:hover td { background: #f8fbff; }
    .pivot-table .val-cell { font-family: 'Courier New', monospace; font-weight: 600; color: var(--primary); }
    .pivot-table .row-total { background: #f0f5fa !important; font-weight: 700; }
    .pivot-table .grand-total { background: #e8f0fe !important; font-weight: 800; color: var(--primary); font-size: 14px; }
    .pivot-table td.status-complete { background: #edfaf6 !important; }
    .pivot-table td.status-ready { background: #fff8e6 !important; }
    .pivot-table td.status-incomplete { background: #fff0f0 !important; }
    .pivot-table td.status-submitted { background: #eef3ff !important; }
    .pivot-table td.status-hp-revision { background: #fff0fa !important; }
    .status-badge { display: inline-flex; align-items: center; gap: 6px; }
    .status-badge::before { content: ''; width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
    .status-complete .status-badge::before { background: var(--accent); }
    .status-ready .status-badge::before { background: #f0ad4e; }
    .status-incomplete .status-badge::before { background: var(--danger); }
    .status-submitted .status-badge::before { background: #4c7bdb; }
    .status-hp-revision .status-badge::before { background: #c050a0; }
    .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; text-align: center; }
    .empty-icon { width: 72px; height: 72px; background: #e8eef4; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; }
    .empty-icon i { font-size: 30px; color: var(--primary); }
    .empty-title { font-size: 16px; font-weight: 700; color: var(--text); margin-bottom: 8px; }
    .empty-sub { font-size: 13px; color: var(--muted); line-height: 1.6; max-width: 320px; }

    #detail-table-container td, #detail-table-container th { padding: 10px 16px; font-size: 12px; color: var(--text); border-bottom: 1px solid #f0f4f8; white-space: nowrap; }
    #detail-table-container th { background: #f0f5fa; font-weight: 700; color: var(--muted); text-transform: uppercase; }
  </style>
</head>
<body>
  <main class="page-content">
    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <div>
        <div class="page-header-label">Summary</div>
        <div class="page-header-title">B2S — BAUT Status Overview</div>
      </div>
      <button class="btn-export" onclick="exportExcel()">
        <i class="bi bi-file-earmark-excel-fill"></i> Export Excel
      </button>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-title">
          <i class="bi bi-bar-chart-fill"></i>
          BAUT Status Overview
          <span class="card-count" id="summary-grand-total">—</span>
        </div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <select id="pivot-year" class="filter-input" style="min-width:120px;" onchange="loadSummary()">
            <option value="">All Years</option>
            <option value="<?= date('Y') ?>" selected><?= date('Y') ?></option>
          </select>
          <!-- Multi-select vendor pivot -->
          <div class="ms-wrap" id="ms-wrap-pivot-vendor">
            <div class="ms-trigger" id="ms-trigger-pivot-vendor" onclick="toggleMs('pivot-vendor')">
              <span class="ms-trigger-text" id="ms-label-pivot-vendor">All Vendors</span>
              <i class="bi bi-chevron-down ms-trigger-arrow" id="ms-arrow-pivot-vendor"></i>
            </div>
            <div class="ms-dropdown" id="ms-dropdown-pivot-vendor">
              <div class="ms-search"><input type="text" placeholder="🔍 Search vendor..." oninput="filterMsItems('pivot-vendor', this.value)"></div>
              <div class="ms-actions">
                <button class="ms-action-btn" onclick="selectAllMs('pivot-vendor')">Select All</button>
                <button class="ms-action-btn" onclick="clearMs('pivot-vendor', true)">Clear</button>
              </div>
              <div class="ms-list" id="ms-list-pivot-vendor"></div>
            </div>
          </div>
          <button class="btn-filter-reset" onclick="document.getElementById('pivot-year').value='';clearMs('pivot-vendor',true);loadSummary()">
            <i class="bi bi-x-circle"></i> Reset
          </button>
          <button class="btn-filter-reset" onclick="loadSummary()">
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
             <option value="BAUT Submitted">BAUT Submitted</option>
             <option value="Ready for BAUT">Ready for BAUT</option>
             <option value="Requirements Incomplete">Requirements Incomplete</option>
             <option value="BAUT HP Revision">BAUT HP Revision</option>
           </select>
           <select id="detail-status-sap-be" class="filter-input" style="min-width:160px;" onchange="loadDetail()">
             <option value="">All Status SAP BE</option>
             <option value="Teco Done">Teco Done</option>
             <option value="Not Yet Eligible">Not Yet Eligible</option>
           </select>
           <!-- Multi-select vendor detail -->
           <div class="ms-wrap" id="ms-wrap-detail-vendor">
             <div class="ms-trigger" id="ms-trigger-detail-vendor" onclick="toggleMs('detail-vendor')">
               <span class="ms-trigger-text" id="ms-label-detail-vendor">All Vendors</span>
               <i class="bi bi-chevron-down ms-trigger-arrow" id="ms-arrow-detail-vendor"></i>
             </div>
             <div class="ms-dropdown" id="ms-dropdown-detail-vendor">
               <div class="ms-search"><input type="text" placeholder="🔍 Search vendor..." oninput="filterMsItems('detail-vendor', this.value)"></div>
               <div class="ms-actions">
                 <button class="ms-action-btn" onclick="selectAllMs('detail-vendor')">Select All</button>
                 <button class="ms-action-btn" onclick="clearMs('detail-vendor', true)">Clear</button>
               </div>
               <div class="ms-list" id="ms-list-detail-vendor"></div>
             </div>
           </div>
           <button class="btn-filter-reset" onclick="document.getElementById('detail-cluster-id').value='';document.getElementById('detail-year').value='';document.getElementById('detail-status').value='';document.getElementById('detail-status-sap-be').value='';clearMs('detail-vendor',true);loadDetail()">
             <i class="bi bi-x-circle"></i> Reset
           </button>
           <button class="btn-filter-reset" onclick="loadDetail()">
             <i class="bi bi-arrow-clockwise"></i> Refresh
           </button>
         </div>
       </div>
       <div class="table-wrap" id="detail-table-container">
         <table style="font-size:12px;width:100%;border-collapse:collapse;">
           <thead>
             <tr>
               <th class="sortable-th" data-col="cluster_id" onclick="sortByDetailColumn('cluster_id')">Cluster ID</th>
               <th class="sortable-th" data-col="cluster_name" onclick="sortByDetailColumn('cluster_name')">Cluster Name</th>
               <th class="sortable-th" data-col="pid" onclick="sortByDetailColumn('pid')">PID</th>
               <th class="sortable-th" data-col="fdt_id" onclick="sortByDetailColumn('fdt_id')">FDT ID</th>
               <th class="sortable-th" data-col="city" onclick="sortByDetailColumn('city')">City</th>
               <th class="sortable-th" data-col="contractor_lm" onclick="sortByDetailColumn('contractor_lm')">Vendor</th>
               <th class="sortable-th" data-col="status_be" onclick="sortByDetailColumn('status_be')">Status SAP BE</th>
               <th class="sortable-th" data-col="status_atp_approval" onclick="sortByDetailColumn('status_atp_approval')">Status ATP Approval</th>
               <th class="sortable-th" data-col="general_status_lm_and_feeder" onclick="sortByDetailColumn('general_status_lm_and_feeder')">General Status</th>
               <th class="sortable-th" data-col="complete_strand" onclick="sortByDetailColumn('complete_strand')">Strand</th>
               <th class="sortable-th" data-col="status_abd_feeder" onclick="sortByDetailColumn('status_abd_feeder')">ABD Status</th>
               <th class="sortable-th" data-col="status" onclick="sortByDetailColumn('status')">Status</th>
             </tr>
           </thead>
           <tbody id="detail-table-body">
             <tr><td colspan="11" class="no-data"><i class="bi bi-hourglass-split"></i> Loading data...</td></tr>
           </tbody>
         </table>
       </div>
       <div class="table-footer">
         <div class="pagination-info" id="detail-pagination-info">—</div>
         <div class="pagination-btns" id="detail-pagination-btns"></div>
       </div>
     </div>
  </main>

  <script>
    function escHtml(str) { return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function fmtNum(n) { return n > 0 ? n.toLocaleString('en-US') : '—'; }
    
    // Sorting state
    let detailSort = { column: null, direction: 'asc', type: null };

    function sortByDetailColumn(col) {
      if (detailSort.column === col) {
        detailSort.direction = detailSort.direction === 'asc' ? 'desc' : 'asc';
      } else {
        detailSort.column = col;
        detailSort.direction = 'asc';
      }
      applyDetailClientFilter();
    }
    
    function sortDetailData(source) {
      const src = source || detailDataFull;
      if (!detailSort.column) return src;
      return [...src].sort((a, b) => {
        const col = detailSort.column;
        let aVal = a[col] || '';
        let bVal = b[col] || '';
        const direction = detailSort.direction === 'asc' ? 1 : -1;
        
        if (['cluster_id', 'pid', 'fdt_id'].includes(col)) {
          // Numeric sort (treat empty as 0)
          return (parseFloat(aVal) - parseFloat(bVal)) * direction;
        }
        if (col === 'status') {
          // Custom status order
          const statusOrder = ['BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete', 'BAUT HP Revision'];
          return (statusOrder.indexOf(aVal) - statusOrder.indexOf(bVal)) * direction;
        }
        if (typeof aVal === 'string' && typeof bVal === 'string') {
          return aVal.localeCompare(bVal) * direction;
        }
        return (aVal > bVal ? 1 : aVal < bVal ? -1 : 0) * direction;
      });
    }
    
    function renderDetailTable() {
      const tbody = document.getElementById('detail-table-body');
      const total = detailData.length, start = (detailCurrentPage - 1) * DETAIL_PAGE_SIZE, end = Math.min(start + DETAIL_PAGE_SIZE, total), rows = detailData.slice(start, end);
      document.getElementById('detail-count').textContent = total.toLocaleString('en-US') + ' Cluster ID';
      const totalPages = Math.ceil(total / DETAIL_PAGE_SIZE);
      document.getElementById('detail-pagination-info').textContent = total === 0 ? 'No data' : `Showing ${start + 1}–${end} of ${total}`;
      if (rows.length === 0) { tbody.innerHTML = `<tr><td colspan="11" class="no-data"><i class="bi bi-inbox"></i>No matching data found</td></tr>`; renderDetailPagination(0); return; }
      const statusClass = { 'BAUT Complete': 'status-complete', 'BAUT Submitted': 'status-submitted', 'Ready for BAUT': 'status-ready', 'Requirements Incomplete': 'status-incomplete', 'BAUT HP Revision': 'status-hp-revision' };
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
          <td>${escHtml(r.status_atp_approval || '—')}</td>
          <td>${escHtml(r.general_status_lm_and_feeder || '—')}</td>
          <td>${escHtml(r.complete_strand || '—')}</td>
          <td>${escHtml(r.status_abd_feeder || '—')}</td>
          <td><span class="status-badge ${cls}">${escHtml(r.status || '—')}</span></td>
        </tr>`;
      }).join('');
      renderDetailPagination(totalPages);
    }
    
    /* ── Multi-select state ── */
    const msState = {}; // { id: { allVendors: [], selected: Set, search: '' } }

    function initMs(id) {
      if (!msState[id]) msState[id] = { allVendors: [], selected: new Set(), search: '' };
    }

    function toggleMs(id) {
      initMs(id);
      const dropdown = document.getElementById('ms-dropdown-' + id);
      const trigger  = document.getElementById('ms-trigger-' + id);
      const isOpen   = dropdown.classList.contains('open');
      // close all others
      document.querySelectorAll('.ms-dropdown.open').forEach(d => d.classList.remove('open'));
      document.querySelectorAll('.ms-trigger.open').forEach(t => t.classList.remove('open'));
      if (!isOpen) {
        dropdown.classList.add('open');
        trigger.classList.add('open');
      }
    }

    function renderMsList(id) {
      initMs(id);
      const { allVendors, selected, search } = msState[id];
      const list = document.getElementById('ms-list-' + id);
      const filtered = search ? allVendors.filter(v => v.toLowerCase().includes(search.toLowerCase())) : allVendors;
      if (filtered.length === 0) {
        list.innerHTML = `<div class="ms-empty">No vendors found</div>`;
        return;
      }
      list.innerHTML = filtered.map(v => {
        const checked = selected.has(v);
        const safeId = 'ms-cb-' + id + '-' + v.replace(/[^a-z0-9]/gi, '_');
        return `<div class="ms-item ${checked ? 'checked' : ''}" onclick="toggleMsItem('${id}','${v.replace(/'/g,"\\'")}')">
          <input type="checkbox" id="${safeId}" ${checked ? 'checked' : ''} onclick="event.stopPropagation();toggleMsItem('${id}','${v.replace(/'/g,"\\'")}')">
          <label for="${safeId}" onclick="event.preventDefault()">${escHtml(v)}</label>
        </div>`;
      }).join('');
    }

    function updateMsTrigger(id) {
      initMs(id);
      const { selected } = msState[id];
      const label = document.getElementById('ms-label-' + id);
      const trigger = document.getElementById('ms-trigger-' + id);
      // remove old badge
      trigger.querySelector('.ms-trigger-badge')?.remove();
      if (selected.size === 0) {
        label.textContent = 'All Vendors';
      } else if (selected.size === 1) {
        label.textContent = [...selected][0];
        const badge = document.createElement('span');
        badge.className = 'ms-trigger-badge';
        badge.textContent = '1';
        trigger.insertBefore(badge, trigger.querySelector('.ms-trigger-arrow'));
      } else {
        label.textContent = `${selected.size} Vendors`;
        const badge = document.createElement('span');
        badge.className = 'ms-trigger-badge';
        badge.textContent = selected.size;
        trigger.insertBefore(badge, trigger.querySelector('.ms-trigger-arrow'));
      }
    }

    function toggleMsItem(id, value) {
      initMs(id);
      const { selected } = msState[id];
      if (selected.has(value)) selected.delete(value); else selected.add(value);
      renderMsList(id);
      updateMsTrigger(id);
      // trigger load
      if (id === 'pivot-vendor') loadSummary();
      else if (id === 'detail-vendor') loadDetail();
    }

    function selectAllMs(id) {
      initMs(id);
      const { allVendors, selected, search } = msState[id];
      const filtered = search ? allVendors.filter(v => v.toLowerCase().includes(search.toLowerCase())) : allVendors;
      filtered.forEach(v => selected.add(v));
      renderMsList(id);
      updateMsTrigger(id);
      if (id === 'pivot-vendor') loadSummary();
      else if (id === 'detail-vendor') loadDetail();
    }

    function clearMs(id, triggerLoad) {
      initMs(id);
      msState[id].selected.clear();
      renderMsList(id);
      updateMsTrigger(id);
      if (triggerLoad) {
        if (id === 'pivot-vendor') loadSummary();
        else if (id === 'detail-vendor') loadDetail();
      }
    }

    function filterMsItems(id, search) {
      initMs(id);
      msState[id].search = search;
      renderMsList(id);
    }

    function populateMsVendors(id, vendors) {
      initMs(id);
      // keep selected that still exist in new list
      const newSet = new Set(vendors);
      for (const v of msState[id].selected) {
        if (!newSet.has(v)) msState[id].selected.delete(v);
      }
      msState[id].allVendors = vendors;
      renderMsList(id);
      updateMsTrigger(id);
    }

    function getMsSelected(id) {
      initMs(id);
      return [...msState[id].selected];
    }

    /* ── Export Excel ── */
    function exportExcel() {
      const params = new URLSearchParams();
      const pivotYear = document.getElementById('pivot-year').value;
      if (pivotYear) params.append('pivot_year', pivotYear);
      getMsSelected('pivot-vendor').forEach(v => params.append('pivot_vendor[]', v));
      const detailYear = document.getElementById('detail-year').value;
      if (detailYear) params.append('year', detailYear);
      const status = document.getElementById('detail-status').value;
      if (status) params.append('status', status);
      const sapBe = document.getElementById('detail-status-sap-be').value;
      if (sapBe) params.append('status_sap_be', sapBe);
      getMsSelected('detail-vendor').forEach(v => params.append('vendor[]', v));
      window.open('../../export/export_summary_b2s.php?' + params.toString(), '_blank');
    }

    // close dropdowns when clicking outside
    document.addEventListener('click', e => {
      if (!e.target.closest('.ms-wrap')) {
        document.querySelectorAll('.ms-dropdown.open').forEach(d => d.classList.remove('open'));
        document.querySelectorAll('.ms-trigger.open').forEach(t => t.classList.remove('open'));
      }
    });

    /* ── Year dropdowns ── */
    function populatePivotYearDropdown(years, selected) {
      const select = document.getElementById('pivot-year');
      const currentVal = select.value || selected;
      select.innerHTML = '<option value="">All Years</option>';
      years.forEach(y => { const o = document.createElement('option'); o.value = y; o.textContent = y; select.appendChild(o); });
      select.value = currentVal;
    }
    function populateDetailYearDropdown(years, selected) {
      const select = document.getElementById('detail-year');
      const currentVal = select.value || selected;
      select.innerHTML = '<option value="">All Years</option>';
      years.forEach(y => { const o = document.createElement('option'); o.value = y; o.textContent = y; select.appendChild(o); });
      select.value = currentVal;
    }

    /* ── Pivot render ── */
    function renderSummaryPivot(data) {
      const container = document.getElementById('summary-pivot-container');
      const columns = data.columns || [], pivot = data.pivot || {}, rowTotals = data.rowTotals || {}, colTotals = data.colTotals || {}, grandTotal = data.grandTotal || 0;
      const statusOrder = data.statusOrder || ['BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete', 'BAUT HP Revision'];
      const statusClass = { 'BAUT Complete': 'status-complete', 'BAUT Submitted': 'status-submitted', 'Ready for BAUT': 'status-ready', 'Requirements Incomplete': 'status-incomplete', 'BAUT HP Revision': 'status-hp-revision' };
      document.getElementById('summary-grand-total').textContent = grandTotal.toLocaleString('en-US') + ' Cluster ID';
      if (columns.length === 0) { container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-inbox"></i></div><div class="empty-title">No Data</div><div class="empty-sub">No project data available.</div></div>`; return; }
      let html = `<table class="pivot-table"><colgroup><col style="width:220px">`;
      columns.forEach(() => { html += `<col>`; });
      html += `<col style="width:90px"></colgroup><thead><tr><th class="col-status">Status</th>`;
      columns.forEach(col => { html += `<th class="col-vendor">${escHtml(col)}</th>`; });
      html += `<th class="col-total" style="background:#e8f0fe;">Total</th></tr></thead><tbody>`;
      statusOrder.forEach(status => {
        const rowData = pivot[status] || {}, total = rowTotals[status] || 0, cls = statusClass[status] || '';
        html += `<tr><td class="col-status ${cls}"><span class="status-badge">${escHtml(status)}</span></td>`;
        columns.forEach(col => { html += `<td class="col-vendor val-cell ${cls}">${fmtNum(rowData[col] || 0)}</td>`; });
        html += `<td class="col-total val-cell row-total">${fmtNum(total)}</td></tr>`;
      });
      html += `</tbody><tfoot><tr><td class="col-status" style="background:#e8f0fe;font-weight:700;">Total</td>`;
      columns.forEach(col => { html += `<td class="col-vendor val-cell grand-total">${fmtNum(colTotals[col] || 0)}</td>`; });
      html += `<td class="col-total val-cell grand-total">${grandTotal.toLocaleString('en-US')}</td></tr></tfoot></table>`;
      container.innerHTML = html;
    }

    /* ── Load Summary (pivot) ── */
    async function loadSummary() {
      const container = document.getElementById('summary-pivot-container');
      container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-hourglass-split"></i></div><div class="empty-title">Loading data...</div></div>`;
      try {
        const yearFilter    = document.getElementById('pivot-year').value;
        const vendorFilters = getMsSelected('pivot-vendor');
        let url = '../../API/admin/get_summary.php?';
        if (yearFilter) url += 'year=' + encodeURIComponent(yearFilter) + '&';
        vendorFilters.forEach(v => { url += 'vendor[]=' + encodeURIComponent(v) + '&'; });
        const res = await fetch(url);
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const json = await res.json();
        if (!json.success) { container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-circle"></i></div><div class="empty-title">Error</div><div class="empty-sub">${escHtml(json.message || 'Unable to fetch data.')}</div></div>`; return; }
        populatePivotYearDropdown(json.availableYears || [], json.selectedYear || '');
        populateMsVendors('pivot-vendor', json.availableVendors || []);
        renderSummaryPivot(json);
      } catch(e) {
        container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-triangle"></i></div><div class="empty-title">Connection Error</div><div class="empty-sub">${escHtml(e.message)}</div></div>`;
      }
    }

    /* ── Detail table ── */
    let detailData = [], detailDataFull = [], detailCurrentPage = 1;
    const DETAIL_PAGE_SIZE = 20;

    function applyDetailClientFilter() {
      const cid = (document.getElementById('detail-cluster-id')?.value || '').toLowerCase();
      const filtered = cid ? detailDataFull.filter(r => (r.cluster_id || '').toLowerCase().includes(cid)) : [...detailDataFull];
      detailData = sortDetailData(filtered);
      detailCurrentPage = 1;
      updateDetailSortIndicators();
      renderDetailTable();
    }

    function updateDetailSortIndicators() {
      document.querySelectorAll('#detail-table-container thead th[data-col]').forEach(th => {
        th.classList.remove('sort-asc', 'sort-desc');
        if (th.dataset.col === detailSort.column) {
          th.classList.add(detailSort.direction === 'asc' ? 'sort-asc' : 'sort-desc');
        }
      });
    }

    async function loadDetail() {
      const tbody = document.getElementById('detail-table-body');
      tbody.innerHTML = `<tr><td colspan="11" class="no-data"><i class="bi bi-hourglass-split"></i> Loading data...</td></tr>`;
      try {
        const yearFilter    = document.getElementById('detail-year').value;
        const statusFilter  = document.getElementById('detail-status').value;
        const statusSapBeFilter = document.getElementById('detail-status-sap-be').value;
        const vendorFilters = getMsSelected('detail-vendor');
        let url = '../../API/admin/get_summary_detail.php?';
        if (yearFilter)   url += 'year='   + encodeURIComponent(yearFilter)   + '&';
        if (statusFilter) url += 'status=' + encodeURIComponent(statusFilter) + '&';
        if (statusSapBeFilter) url += 'status_sap_be=' + encodeURIComponent(statusSapBeFilter) + '&';
        vendorFilters.forEach(v => { url += 'vendor[]=' + encodeURIComponent(v) + '&'; });
        const res = await fetch(url);
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const json = await res.json();
        if (!json.success) { tbody.innerHTML = `<tr><td colspan="11" class="no-data"><i class="bi bi-exclamation-circle"></i>${escHtml(json.message || 'Error loading data')}</td></tr>`; return; }
        populateDetailYearDropdown(json.availableYears || [], json.selectedYear || '');
        populateMsVendors('detail-vendor', json.availableVendors || []);
        detailDataFull = json.data || [];
        applyDetailClientFilter();
      } catch(e) {
        tbody.innerHTML = `<tr><td colspan="11" class="no-data"><i class="bi bi-exclamation-triangle"></i>Connection error: ${escHtml(e.message)}</td></tr>`;
      }
    }

    function renderDetailPagination(totalPages) {
      const btns = document.getElementById('detail-pagination-btns');
      if (totalPages <= 1) { btns.innerHTML = ''; return; }
      let html = `<button class="pg-btn" onclick="goDetailPage(${detailCurrentPage-1})" ${detailCurrentPage===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;
      for (let p = 1; p <= totalPages; p++) {
        if (p===1||p===totalPages||Math.abs(p-detailCurrentPage)<=1) html += `<button class="pg-btn ${p===detailCurrentPage?'active':''}" onclick="goDetailPage(${p})">${p}</button>`;
        else if (Math.abs(p-detailCurrentPage)===2) html += `<button class="pg-btn" disabled style="border:none;background:none;cursor:default;color:var(--muted)">…</button>`;
      }
      html += `<button class="pg-btn" onclick="goDetailPage(${detailCurrentPage+1})" ${detailCurrentPage===totalPages?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;
      btns.innerHTML = html;
    }

    function goDetailPage(p) {
      if (p < 1 || p > Math.ceil(detailData.length/DETAIL_PAGE_SIZE)) return;
      detailCurrentPage = p; renderDetailTable();
    }

    window.addEventListener('DOMContentLoaded', () => {
      loadSummary();
      loadDetail();
    });
  </script>
</body>
</html>