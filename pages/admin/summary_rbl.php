<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Summary RBL — CONTRA</title>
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
    .card { background: var(--white); border-radius: 14px; border: 1px solid var(--border); box-shadow: 0 2px 12px rgba(47,79,111,.06); }
    .card-header { padding: 18px 20px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
    .card-title { font-size: 14px; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 8px; }
    .card-title i { color: var(--accent); }
    .card-count { font-size: 12px; background: var(--accent-soft); color: var(--accent-dark); border-radius: 100px; padding: 2px 10px; font-weight: 700; }
    .filter-input { padding: 8px 12px; border: 1.5px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 13px; color: var(--text); background: var(--white); outline: none; transition: border-color .2s; min-width: 120px; }
    .filter-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(26,188,156,.1); }
    .btn-filter-reset { padding: 8px 14px; border: 1.5px solid var(--border); border-radius: 8px; background: var(--white); color: var(--muted); font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; transition: all .15s; display: flex; align-items: center; gap: 6px; }
    .btn-filter-reset:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-soft); }
    .btn-export { padding: 8px 16px; border: 1.5px solid var(--accent); border-radius: 8px; background: var(--accent); color: #fff; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; transition: all .15s; display: flex; align-items: center; gap: 6px; }
    .btn-export:hover { background: var(--accent-dark); border-color: var(--accent-dark); box-shadow: 0 3px 10px rgba(26,188,156,.3); }

    /* ── ABD Remarks ── */
    .abd-cell { cursor: pointer; }
    .abd-cell:hover { background: var(--accent-soft) !important; }
    .abd-info-icon { color: #f0ad4e; font-size: 13px; margin-left: 6px; vertical-align: middle; }
    .abd-modal-overlay { position: fixed; inset: 0; z-index: 9999; background: rgba(15,23,42,.55); display: flex; align-items: center; justify-content: center; padding: 20px; opacity: 0; pointer-events: none; transition: opacity .2s ease; }
    .abd-modal-overlay.show { opacity: 1; pointer-events: all; }
    .abd-modal-card { background: var(--white); border-radius: 14px; width: 100%; max-width: 460px; box-shadow: 0 24px 64px rgba(0,0,0,.3); transform: translateY(16px); transition: transform .2s ease; overflow: hidden; }
    .abd-modal-overlay.show .abd-modal-card { transform: translateY(0); }
    .abd-modal-head { background: linear-gradient(135deg, #b45309 0%, #f59e0b 100%); padding: 18px 22px 14px; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
    .abd-modal-title { font-size: 15px; font-weight: 800; color: #fff; margin: 0 0 2px; }
    .abd-modal-sub { font-size: 12px; color: rgba(255,255,255,.8); margin: 0; }
    .abd-modal-close { width: 28px; height: 28px; border: none; border-radius: 7px; background: rgba(255,255,255,.18); color: #fff; cursor: pointer; font-size: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; line-height: 1; padding: 0; transition: background .15s; }
    .abd-modal-close:hover { background: rgba(255,255,255,.32); }
    .abd-modal-body { padding: 20px 22px 24px; }
    .abd-modal-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--muted); margin-bottom: 6px; }
    .abd-modal-remarks { font-size: 13.5px; line-height: 1.6; color: var(--text); background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 14px 16px; white-space: pre-wrap; word-break: break-word; }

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
    .ms-actions { display: flex; border-bottom: 1px solid var(--border); }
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
    th { padding: 11px 16px; font-size: 11px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; text-align: left; white-space: nowrap; border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 2; background: #f0f5fa; }
    td { padding: 12px 16px; font-size: 13px; color: var(--text); border-bottom: 1px solid #f0f4f8; white-space: nowrap; }
    tr:last-child td { border-bottom: none; }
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
    .pivot-table thead th { background: #f0f5fa; font-weight: 700; color: var(--muted); text-transform: uppercase; font-size: 11px; white-space: nowrap; }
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
    .pivot-table td.status-submitted { background: #eef4ff !important; }
    .pivot-table td.status-hp-revision { background: #f5f0ff !important; }
    .status-badge { display: inline-flex; align-items: center; gap: 6px; }
    .status-badge::before { content: ''; width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
    .status-complete .status-badge::before { background: var(--accent); }
    .status-ready .status-badge::before { background: #f0ad4e; }
    .status-incomplete .status-badge::before { background: var(--danger); }
    .status-submitted .status-badge::before { background: #4a90e2; }
    .status-hp-revision .status-badge::before { background: #9b59b6; }
    .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 60px 20px; text-align: center; }
    .empty-icon { width: 72px; height: 72px; background: #e8eef4; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; }
    .empty-icon i { font-size: 30px; color: var(--primary); }
    .empty-title { font-size: 16px; font-weight: 700; color: var(--text); margin-bottom: 8px; }
    .empty-sub { font-size: 13px; color: var(--muted); line-height: 1.6; max-width: 320px; }
    #lm-detail-table-container td, #lm-detail-table-container th,
    #fd-detail-table-container td, #fd-detail-table-container th { padding: 10px 16px; font-size: 12px; white-space: nowrap; }
    #lm-detail-table-container th, #fd-detail-table-container th { background: #f0f5fa; font-weight: 700; color: var(--muted); text-transform: uppercase; border-bottom: 1px solid var(--border); }
    .sortable-th { cursor: pointer; position: relative; user-select: none; padding-right: 22px !important; }
    .sortable-th:hover { color: var(--accent-dark, #15a085); }
    .sortable-th::after { content: '\2195'; position: absolute; right: 7px; opacity: .35; font-size: 11px; }
    .sortable-th.sort-asc::after { content: '\2191'; opacity: 1; color: var(--accent-dark, #15a085); }
    .sortable-th.sort-desc::after { content: '\2193'; opacity: 1; color: var(--accent-dark, #15a085); }
  </style>
</head>
<body>
  <main class="page-content">
    <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <div>
        <div class="page-header-label">Summary</div>
        <div class="page-header-title">RBL — BAUT Status Overview</div>
      </div>
      <button class="btn-export" onclick="exportExcel()">
        <i class="bi bi-file-earmark-excel-fill"></i> Export Excel
      </button>
    </div>

    <!-- BAUT LM STATUS OVERVIEW -->
    <div class="card" style="margin-bottom:24px;">
      <div class="card-header">
        <div class="card-title"><i class="bi bi-bar-chart-fill"></i> BAUT Latmile Status Overview <span class="card-count" id="lm-pivot-grand-total">—</span></div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <select id="lm-pivot-year" class="filter-input" style="min-width:120px;" onchange="loadLmPivot()">
            <option value="">All Years</option>
            <option value="<?= date('Y') ?>" selected><?= date('Y') ?></option>
          </select>
          <!-- Multi-select vendor LM pivot (contractor_lm) -->
          <div class="ms-wrap" id="ms-wrap-lm-pivot-vendor">
            <div class="ms-trigger" id="ms-trigger-lm-pivot-vendor" onclick="toggleMs('lm-pivot-vendor')">
              <span class="ms-trigger-text" id="ms-label-lm-pivot-vendor">All Vendors</span>
              <i class="bi bi-chevron-down ms-trigger-arrow" id="ms-arrow-lm-pivot-vendor"></i>
            </div>
            <div class="ms-dropdown" id="ms-dropdown-lm-pivot-vendor">
              <div class="ms-search"><input type="text" placeholder="🔍 Search vendor..." oninput="filterMsItems('lm-pivot-vendor', this.value)"></div>
              <div class="ms-actions">
                <button class="ms-action-btn" onclick="selectAllMs('lm-pivot-vendor')">Select All</button>
                <button class="ms-action-btn" onclick="clearMs('lm-pivot-vendor', true)">Clear</button>
              </div>
              <div class="ms-list" id="ms-list-lm-pivot-vendor"></div>
            </div>
          </div>
          <button class="btn-filter-reset" onclick="document.getElementById('lm-pivot-year').value='';clearMs('lm-pivot-vendor',true)"><i class="bi bi-x-circle"></i> Reset</button>
          <button class="btn-filter-reset" onclick="loadLmPivot()"><i class="bi bi-arrow-clockwise"></i> Refresh</button>
        </div>
      </div>
      <div class="pivot-wrap" id="lm-pivot-container">
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-hourglass-split"></i></div><div class="empty-title">Loading data...</div></div>
      </div>
    </div>

    <!-- BAUT LM DETAILS -->
    <div class="card" style="margin-bottom:24px;">
      <div class="card-header">
        <div class="card-title"><i class="bi bi-list-ul"></i> BAUT Lastmile Details <span class="card-count" id="lm-detail-count">—</span></div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <input type="text" class="filter-input" id="lm-detail-cluster-id" placeholder="🔍 Filter Cluster ID..." style="min-width:160px;" oninput="applyLmDetailClientFilter()">
          <select id="lm-detail-year" class="filter-input" style="min-width:110px;" onchange="loadLmDetail()"><option value="">All Years</option><option value="<?= date('Y') ?>" selected><?= date('Y') ?></option></select>
          <select id="lm-detail-status" class="filter-input" style="min-width:160px;" onchange="loadLmDetail()">
            <option value="">All Status</option>
            <option value="BAUT Complete">BAUT Complete</option>
            <option value="BAUT Submitted">BAUT Submitted</option>
            <option value="Ready for BAUT">Ready for BAUT</option>
            <option value="Requirements Incomplete">Requirements Incomplete</option>
            <option value="BAUT HP Revision">BAUT HP Revision</option>
          </select>
          <select id="lm-detail-status-sap-be-lm" class="filter-input" style="min-width:170px;" onchange="loadLmDetail()">
            <option value="">All Status SAP BE LM</option>
            <option value="Teco Done">Teco Done</option>
            <option value="Not Yet Eligible">Not Yet Eligible</option>
          </select>
          <select id="lm-detail-status-sap-be-fd" class="filter-input" style="min-width:170px;" onchange="loadLmDetail()">
            <option value="">All Status SAP BE FD</option>
            <option value="Teco Done">Teco Done</option>
            <option value="Not Yet Eligible">Not Yet Eligible</option>
          </select>
          <!-- Multi-select vendor LM detail (contractor_lm) -->
          <div class="ms-wrap" id="ms-wrap-lm-detail-vendor">
            <div class="ms-trigger" id="ms-trigger-lm-detail-vendor" onclick="toggleMs('lm-detail-vendor')">
              <span class="ms-trigger-text" id="ms-label-lm-detail-vendor">All Vendors</span>
              <i class="bi bi-chevron-down ms-trigger-arrow" id="ms-arrow-lm-detail-vendor"></i>
            </div>
            <div class="ms-dropdown" id="ms-dropdown-lm-detail-vendor">
              <div class="ms-search"><input type="text" placeholder="🔍 Search vendor..." oninput="filterMsItems('lm-detail-vendor', this.value)"></div>
              <div class="ms-actions">
                <button class="ms-action-btn" onclick="selectAllMs('lm-detail-vendor')">Select All</button>
                <button class="ms-action-btn" onclick="clearMs('lm-detail-vendor', true)">Clear</button>
              </div>
              <div class="ms-list" id="ms-list-lm-detail-vendor"></div>
            </div>
          </div>
          <button class="btn-filter-reset" onclick="document.getElementById('lm-detail-cluster-id').value='';document.getElementById('lm-detail-year').value='';document.getElementById('lm-detail-status').value='';document.getElementById('lm-detail-status-sap-be-lm').value='';document.getElementById('lm-detail-status-sap-be-fd').value='';clearMs('lm-detail-vendor',true)"><i class="bi bi-x-circle"></i> Reset</button>
          <button class="btn-filter-reset" onclick="loadLmDetail()"><i class="bi bi-arrow-clockwise"></i> Refresh</button>
        </div>
      </div>
      <div class="table-wrap" id="lm-detail-table-container">
        <table style="font-size:12px;width:100%;border-collapse:collapse;">
          <thead><tr>
            <th class="sortable-th" data-col="cluster_id" onclick="sortByLmDetailColumn('cluster_id')">Cluster ID</th><th class="sortable-th" data-col="cluster_name" onclick="sortByLmDetailColumn('cluster_name')">Cluster Name</th><th class="sortable-th" data-col="pid_lm" onclick="sortByLmDetailColumn('pid_lm')">PID Lastmile</th><th class="sortable-th" data-col="pid_feeder" onclick="sortByLmDetailColumn('pid_feeder')">PID Feeder</th><th class="sortable-th" data-col="fdt_id" onclick="sortByLmDetailColumn('fdt_id')">FDT ID</th><th class="sortable-th" data-col="city" onclick="sortByLmDetailColumn('city')">City</th><th class="sortable-th" data-col="contractor_lm" onclick="sortByLmDetailColumn('contractor_lm')">Vendor</th><th class="sortable-th" data-col="status_be_lm" onclick="sortByLmDetailColumn('status_be_lm')">Status SAP BE LM</th><th class="sortable-th" data-col="status_be_fd" onclick="sortByLmDetailColumn('status_be_fd')">Status SAP BE FD</th><th class="sortable-th" data-col="general_status_lm_and_feeder" onclick="sortByLmDetailColumn('general_status_lm_and_feeder')">General Status</th><th class="sortable-th" data-col="strand_lm" onclick="sortByLmDetailColumn('strand_lm')">Strand LM</th><th class="sortable-th" data-col="strand_fd" onclick="sortByLmDetailColumn('strand_fd')">Strand FD</th><th class="sortable-th" data-col="abd_feeder" onclick="sortByLmDetailColumn('abd_feeder')">ABD Status</th><th class="sortable-th" data-col="status" onclick="sortByLmDetailColumn('status')">Status</th>
          </tr></thead>
          <tbody id="lm-detail-table-body"><tr><td colspan="14" class="no-data"><i class="bi bi-hourglass-split"></i> Loading data...</td></tr></tbody>
        </table>
      </div>
      <div class="table-footer">
        <div class="pagination-info" id="lm-detail-pagination-info">—</div>
        <div class="pagination-btns" id="lm-detail-pagination-btns"></div>
      </div>
    </div>

    <!-- BAUT FD STATUS OVERVIEW -->
    <div class="card" style="margin-bottom:24px;">
      <div class="card-header">
        <div class="card-title"><i class="bi bi-bar-chart-fill"></i> BAUT Feeder Status Overview <span class="card-count" id="fd-pivot-grand-total">—</span></div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <select id="fd-pivot-year" class="filter-input" style="min-width:120px;" onchange="loadFdPivot()"><option value="">All Years</option><option value="<?= date('Y') ?>" selected><?= date('Y') ?></option></select>
          <!-- Multi-select vendor FD pivot (contractor_feeder) -->
          <div class="ms-wrap" id="ms-wrap-fd-pivot-vendor">
            <div class="ms-trigger" id="ms-trigger-fd-pivot-vendor" onclick="toggleMs('fd-pivot-vendor')">
              <span class="ms-trigger-text" id="ms-label-fd-pivot-vendor">All Vendors</span>
              <i class="bi bi-chevron-down ms-trigger-arrow" id="ms-arrow-fd-pivot-vendor"></i>
            </div>
            <div class="ms-dropdown" id="ms-dropdown-fd-pivot-vendor">
              <div class="ms-search"><input type="text" placeholder="🔍 Search vendor..." oninput="filterMsItems('fd-pivot-vendor', this.value)"></div>
              <div class="ms-actions">
                <button class="ms-action-btn" onclick="selectAllMs('fd-pivot-vendor')">Select All</button>
                <button class="ms-action-btn" onclick="clearMs('fd-pivot-vendor', true)">Clear</button>
              </div>
              <div class="ms-list" id="ms-list-fd-pivot-vendor"></div>
            </div>
          </div>
          <button class="btn-filter-reset" onclick="document.getElementById('fd-pivot-year').value='';clearMs('fd-pivot-vendor',true)"><i class="bi bi-x-circle"></i> Reset</button>
          <button class="btn-filter-reset" onclick="loadFdPivot()"><i class="bi bi-arrow-clockwise"></i> Refresh</button>
        </div>
      </div>
      <div class="pivot-wrap" id="fd-pivot-container">
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-hourglass-split"></i></div><div class="empty-title">Loading data...</div></div>
      </div>
    </div>

    <!-- BAUT FD DETAILS -->
    <div class="card">
      <div class="card-header">
        <div class="card-title"><i class="bi bi-list-ul"></i> BAUT Feeder Details <span class="card-count" id="fd-detail-count">—</span></div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <input type="text" class="filter-input" id="fd-detail-cluster-id" placeholder="🔍 Filter Cluster ID..." style="min-width:160px;" oninput="applyFdDetailClientFilter()">
          <select id="fd-detail-year" class="filter-input" style="min-width:110px;" onchange="loadFdDetail()"><option value="">All Years</option><option value="<?= date('Y') ?>" selected><?= date('Y') ?></option></select>
          <select id="fd-detail-status" class="filter-input" style="min-width:160px;" onchange="loadFdDetail()">
            <option value="">All Status</option>
            <option value="BAUT Complete">BAUT Complete</option>
            <option value="BAUT Submitted">BAUT Submitted</option>
            <option value="Ready for BAUT">Ready for BAUT</option>
            <option value="Requirements Incomplete">Requirements Incomplete</option>
            <option value="BAUT HP Revision">BAUT HP Revision</option>
          </select>
          <select id="fd-detail-status-sap-be-fd" class="filter-input" style="min-width:170px;" onchange="loadFdDetail()">
            <option value="">All Status SAP BE FD</option>
            <option value="Teco Done">Teco Done</option>
            <option value="Not Yet Eligible">Not Yet Eligible</option>
          </select>
          <!-- Multi-select vendor FD detail (contractor_feeder) -->
          <div class="ms-wrap" id="ms-wrap-fd-detail-vendor">
            <div class="ms-trigger" id="ms-trigger-fd-detail-vendor" onclick="toggleMs('fd-detail-vendor')">
              <span class="ms-trigger-text" id="ms-label-fd-detail-vendor">All Vendors</span>
              <i class="bi bi-chevron-down ms-trigger-arrow" id="ms-arrow-fd-detail-vendor"></i>
            </div>
            <div class="ms-dropdown" id="ms-dropdown-fd-detail-vendor">
              <div class="ms-search"><input type="text" placeholder="🔍 Search vendor..." oninput="filterMsItems('fd-detail-vendor', this.value)"></div>
              <div class="ms-actions">
                <button class="ms-action-btn" onclick="selectAllMs('fd-detail-vendor')">Select All</button>
                <button class="ms-action-btn" onclick="clearMs('fd-detail-vendor', true)">Clear</button>
              </div>
              <div class="ms-list" id="ms-list-fd-detail-vendor"></div>
            </div>
          </div>
          <button class="btn-filter-reset" onclick="document.getElementById('fd-detail-cluster-id').value='';document.getElementById('fd-detail-year').value='';document.getElementById('fd-detail-status').value='';document.getElementById('fd-detail-status-sap-be-fd').value='';clearMs('fd-detail-vendor',true)"><i class="bi bi-x-circle"></i> Reset</button>
          <button class="btn-filter-reset" onclick="loadFdDetail()"><i class="bi bi-arrow-clockwise"></i> Refresh</button>
        </div>
      </div>
      <div class="table-wrap" id="fd-detail-table-container">
        <table style="font-size:12px;width:100%;border-collapse:collapse;">
          <thead><tr>
            <th class="sortable-th" data-col="cluster_id" onclick="sortByFdDetailColumn('cluster_id')">Cluster ID</th><th class="sortable-th" data-col="cluster_name" onclick="sortByFdDetailColumn('cluster_name')">Cluster Name</th><th class="sortable-th" data-col="pid_feeder" onclick="sortByFdDetailColumn('pid_feeder')">PID Feeder</th><th class="sortable-th" data-col="fdt_id" onclick="sortByFdDetailColumn('fdt_id')">FDT ID</th><th class="sortable-th" data-col="city" onclick="sortByFdDetailColumn('city')">City</th><th class="sortable-th" data-col="contractor_feeder" onclick="sortByFdDetailColumn('contractor_feeder')">Vendor</th><th class="sortable-th" data-col="status_be_fd" onclick="sortByFdDetailColumn('status_be_fd')">Status SAP BE FD</th><th class="sortable-th" data-col="general_status_lm_and_feeder" onclick="sortByFdDetailColumn('general_status_lm_and_feeder')">General Status</th><th class="sortable-th" data-col="complete_strand" onclick="sortByFdDetailColumn('complete_strand')">Strand FD</th><th class="sortable-th" data-col="abd_feeder" onclick="sortByFdDetailColumn('abd_feeder')">ABD Status</th><th class="sortable-th" data-col="status" onclick="sortByFdDetailColumn('status')">Status</th>
          </tr></thead>
          <tbody id="fd-detail-table-body"><tr><td colspan="11" class="no-data"><i class="bi bi-hourglass-split"></i> Loading data...</td></tr></tbody>
        </table>
      </div>
      <div class="table-footer">
        <div class="pagination-info" id="fd-detail-pagination-info">—</div>
        <div class="pagination-btns" id="fd-detail-pagination-btns"></div>
      </div>
    </div>
  </main>

  <!-- ═══ ABD REMARKS MODAL ══════════════════════════════════════════════ -->
  <div class="abd-modal-overlay" id="abd-modal-overlay" onclick="if(event.target===this)closeAbdRemarks()">
    <div class="abd-modal-card">
      <div class="abd-modal-head">
        <div>
          <p class="abd-modal-title">Remarks — Status ABD Feeder</p>
          <p class="abd-modal-sub" id="abd-modal-status">—</p>
        </div>
        <button class="abd-modal-close" onclick="closeAbdRemarks()">&times;</button>
      </div>
      <div class="abd-modal-body">
        <div class="abd-modal-label">Remarks</div>
        <div class="abd-modal-remarks" id="abd-modal-remarks">—</div>
      </div>
    </div>
  </div>

  <script>
    function escHtml(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
    function escJs(s){return String(s??'').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/\\/g,'\\\\').replace(/'/g,"\\'");}
    function fmtNum(n){return n>0?n.toLocaleString('en-US'):'—';}
    function openAbdRemarks(status, remarks){
      document.getElementById('abd-modal-status').textContent = status || '—';
      const box = document.getElementById('abd-modal-remarks');
      box.textContent = remarks && String(remarks).trim() !== '' ? remarks : 'Tidak ada remarks.';
      document.getElementById('abd-modal-overlay').classList.add('show');
    }
    function closeAbdRemarks(){
      document.getElementById('abd-modal-overlay').classList.remove('show');
    }

    /* ── Multi-select state ── */
    const msState = {};

    function initMs(id) {
      if (!msState[id]) msState[id] = { allVendors: [], selected: new Set(), search: '' };
    }

    function toggleMs(id) {
      initMs(id);
      const dropdown = document.getElementById('ms-dropdown-' + id);
      const trigger  = document.getElementById('ms-trigger-' + id);
      const isOpen   = dropdown.classList.contains('open');
      document.querySelectorAll('.ms-dropdown.open').forEach(d => d.classList.remove('open'));
      document.querySelectorAll('.ms-trigger.open').forEach(t => t.classList.remove('open'));
      if (!isOpen) { dropdown.classList.add('open'); trigger.classList.add('open'); }
    }

    function renderMsList(id) {
      initMs(id);
      const { allVendors, selected, search } = msState[id];
      const list = document.getElementById('ms-list-' + id);
      const filtered = search ? allVendors.filter(v => v.toLowerCase().includes(search.toLowerCase())) : allVendors;
      if (filtered.length === 0) { list.innerHTML = `<div class="ms-empty">No vendors found</div>`; return; }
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
      trigger.querySelector('.ms-trigger-badge')?.remove();
      if (selected.size === 0) {
        label.textContent = 'All Vendors';
      } else if (selected.size === 1) {
        label.textContent = [...selected][0];
        const badge = document.createElement('span'); badge.className = 'ms-trigger-badge'; badge.textContent = '1';
        trigger.insertBefore(badge, trigger.querySelector('.ms-trigger-arrow'));
      } else {
        label.textContent = `${selected.size} Vendors`;
        const badge = document.createElement('span'); badge.className = 'ms-trigger-badge'; badge.textContent = selected.size;
        trigger.insertBefore(badge, trigger.querySelector('.ms-trigger-arrow'));
      }
    }

    // Map ms id → load function name
    const msLoadMap = {
      'lm-pivot-vendor':  () => loadLmPivot(),
      'lm-detail-vendor': () => loadLmDetail(),
      'fd-pivot-vendor':  () => loadFdPivot(),
      'fd-detail-vendor': () => loadFdDetail(),
    };

    function toggleMsItem(id, value) {
      initMs(id);
      const { selected } = msState[id];
      if (selected.has(value)) selected.delete(value); else selected.add(value);
      renderMsList(id); updateMsTrigger(id);
      msLoadMap[id]?.();
    }

    function selectAllMs(id) {
      initMs(id);
      const { allVendors, selected, search } = msState[id];
      const filtered = search ? allVendors.filter(v => v.toLowerCase().includes(search.toLowerCase())) : allVendors;
      filtered.forEach(v => selected.add(v));
      renderMsList(id); updateMsTrigger(id);
      msLoadMap[id]?.();
    }

    function clearMs(id, triggerLoad) {
      initMs(id);
      msState[id].selected.clear();
      renderMsList(id); updateMsTrigger(id);
      if (triggerLoad) msLoadMap[id]?.();
    }

    function filterMsItems(id, search) {
      initMs(id);
      msState[id].search = search;
      renderMsList(id);
    }

    function populateMsVendors(id, vendors) {
      initMs(id);
      const newSet = new Set(vendors);
      for (const v of msState[id].selected) { if (!newSet.has(v)) msState[id].selected.delete(v); }
      msState[id].allVendors = vendors;
      renderMsList(id); updateMsTrigger(id);
    }

    function getMsSelected(id) {
      initMs(id);
      return [...msState[id].selected];
    }

    /* ── Export Excel ── */
    function exportExcel() {
      const params = new URLSearchParams();
      const lp = document.getElementById('lm-pivot-year').value;
      if (lp) params.append('lm_pivot_year', lp);
      getMsSelected('lm-pivot-vendor').forEach(v => params.append('lm_pivot_vendor[]', v));
      const ly = document.getElementById('lm-detail-year').value;
      if (ly) params.append('lm_year', ly);
      const ls = document.getElementById('lm-detail-status').value;
      if (ls) params.append('lm_status', ls);
      const lsLm = document.getElementById('lm-detail-status-sap-be-lm').value;
      if (lsLm) params.append('lm_status_sap_be_lm', lsLm);
      const lsFd = document.getElementById('lm-detail-status-sap-be-fd').value;
      if (lsFd) params.append('lm_status_sap_be_fd', lsFd);
      getMsSelected('lm-detail-vendor').forEach(v => params.append('lm_vendor[]', v));

      const fp = document.getElementById('fd-pivot-year').value;
      if (fp) params.append('fd_pivot_year', fp);
      getMsSelected('fd-pivot-vendor').forEach(v => params.append('fd_pivot_vendor[]', v));
      const fy = document.getElementById('fd-detail-year').value;
      if (fy) params.append('fd_year', fy);
      const fs = document.getElementById('fd-detail-status').value;
      if (fs) params.append('fd_status', fs);
      const fsFd = document.getElementById('fd-detail-status-sap-be-fd').value;
      if (fsFd) params.append('fd_status_sap_be_fd', fsFd);
      getMsSelected('fd-detail-vendor').forEach(v => params.append('fd_vendor[]', v));

      window.open('../../export/export_summary_rbl.php?' + params.toString(), '_blank');
    }

    document.addEventListener('click', e => {
      if (!e.target.closest('.ms-wrap')) {
        document.querySelectorAll('.ms-dropdown.open').forEach(d => d.classList.remove('open'));
        document.querySelectorAll('.ms-trigger.open').forEach(t => t.classList.remove('open'));
      }
    });

    /* ── Year dropdowns ── */
    function populateRblYearDropdown(id, years, selected) {
      const s = document.getElementById(id); if (!s) return;
      const cv = s.value || selected;
      s.innerHTML = '<option value="">All Years</option>';
      years.forEach(y => { const o = document.createElement('option'); o.value = y; o.textContent = y; s.appendChild(o); });
      s.value = cv;
    }

    /* ── Pivot render ── */
    function renderPivotTable(container, data) {
      const columns=data.columns||[], pivot=data.pivot||{}, rowTotals=data.rowTotals||{}, colTotals=data.colTotals||{}, grandTotal=data.grandTotal||0;
      const statusOrder=data.statusOrder||['BAUT Complete','BAUT Submitted','Ready for BAUT','Requirements Incomplete','BAUT HP Revision'];
      const statusClass={'BAUT Complete':'status-complete','BAUT Submitted':'status-submitted','Ready for BAUT':'status-ready','Requirements Incomplete':'status-incomplete','BAUT HP Revision':'status-hp-revision'};
      if (columns.length===0) { container.innerHTML=`<div class="empty-state"><div class="empty-icon"><i class="bi bi-inbox"></i></div><div class="empty-title">No Data</div></div>`; return; }
      let html=`<table class="pivot-table"><colgroup><col style="width:220px">`;
      columns.forEach(()=>{html+=`<col>`;});
      html+=`<col style="width:90px"></colgroup><thead><tr><th class="col-status">Status</th>`;
      columns.forEach(c=>{html+=`<th class="col-vendor">${escHtml(c)}</th>`;});
      html+=`<th class="col-total" style="background:#e8f0fe;">Total</th></tr></thead><tbody>`;
      statusOrder.forEach(status=>{
        const rowData=pivot[status]||{}, total=rowTotals[status]||0, cls=statusClass[status]||'';
        html+=`<tr><td class="col-status ${cls}"><span class="status-badge">${escHtml(status)}</span></td>`;
        columns.forEach(c=>{html+=`<td class="col-vendor val-cell ${cls}">${fmtNum(rowData[c]||0)}</td>`;});
        html+=`<td class="col-total val-cell row-total">${fmtNum(total)}</td></tr>`;
      });
      html+=`</tbody><tfoot><tr><td class="col-status" style="background:#e8f0fe;font-weight:700;">Total</td>`;
      columns.forEach(c=>{html+=`<td class="col-vendor val-cell grand-total">${fmtNum(colTotals[c]||0)}</td>`;});
      html+=`<td class="col-total val-cell grand-total">${grandTotal.toLocaleString('en-US')}</td></tr></tfoot></table>`;
      container.innerHTML = html;
    }

    /* ── Load functions ── */
    async function loadLmPivot() {
      const container = document.getElementById('lm-pivot-container');
      container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-hourglass-split"></i></div><div class="empty-title">Loading data...</div></div>`;
      try {
        const y = document.getElementById('lm-pivot-year').value;
        const vendors = getMsSelected('lm-pivot-vendor');
        let url = '../../API/admin/get_summary_rbl.php?type=lm';
        if (y) url += '&year=' + encodeURIComponent(y);
        vendors.forEach(v => { url += '&vendor[]=' + encodeURIComponent(v); });
        const json = await (await fetch(url)).json();
        if (!json.success) { container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-circle"></i></div><div class="empty-title">Error</div><div class="empty-sub">${escHtml(json.message||'Error')}</div></div>`; return; }
        populateRblYearDropdown('lm-pivot-year', json.availableYears||[], json.selectedYear||'');
        populateMsVendors('lm-pivot-vendor', json.availableVendors||[]);
        document.getElementById('lm-pivot-grand-total').textContent = json.grandTotal.toLocaleString('en-US') + ' Total';
        renderPivotTable(container, json);
      } catch(e) { container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-triangle"></i></div><div class="empty-title">Connection Error</div><div class="empty-sub">${escHtml(e.message)}</div></div>`; }
    }

    async function loadFdPivot() {
      const container = document.getElementById('fd-pivot-container');
      container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-hourglass-split"></i></div><div class="empty-title">Loading data...</div></div>`;
      try {
        const y = document.getElementById('fd-pivot-year').value;
        const vendors = getMsSelected('fd-pivot-vendor');
        let url = '../../API/admin/get_summary_rbl.php?type=fd';
        if (y) url += '&year=' + encodeURIComponent(y);
        vendors.forEach(v => { url += '&vendor[]=' + encodeURIComponent(v); });
        const json = await (await fetch(url)).json();
        if (!json.success) { container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-circle"></i></div><div class="empty-title">Error</div><div class="empty-sub">${escHtml(json.message||'Error')}</div></div>`; return; }
        populateRblYearDropdown('fd-pivot-year', json.availableYears||[], json.selectedYear||'');
        populateMsVendors('fd-pivot-vendor', json.availableVendors||[]);
        document.getElementById('fd-pivot-grand-total').textContent = json.grandTotal.toLocaleString('en-US') + ' Total';
        renderPivotTable(container, json);
      } catch(e) { container.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="bi bi-exclamation-triangle"></i></div><div class="empty-title">Connection Error</div><div class="empty-sub">${escHtml(e.message)}</div></div>`; }
    }

    // LM Detail
    let lmDetailData=[], lmDetailDataFull=[], lmDetailCurrentPage=1;
    const LM_DETAIL_PAGE_SIZE=20;
    let lmDetailSort = { column: null, direction: 'asc' };
    const lmDetailStatusOrder = ['BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete', 'BAUT HP Revision'];
    function lmDetailColValue(r, col) {
      switch (col) {
        case 'contractor_lm': return r.contractor || r.contractor_lm || '';
        case 'status_be_fd': return r.be_fd || r.status_be_fd || '';
        case 'status_be_lm': return r.be_lm || r.status_be_lm || '';
        case 'general_status_lm_and_feeder': return r.general_status_lm_and_feeder || r.general_status_lm_feeder || '';
        case 'abd_feeder': return r.abd_feeder || r.status_abd_feeder || '';
        default: return r[col] ?? '';
      }
    }
    function sortLmDetailData(source) {
      const src = source || lmDetailDataFull;
      if (!lmDetailSort.column) return src;
      const col = lmDetailSort.column, dir = lmDetailSort.direction === 'asc' ? 1 : -1;
      return [...src].sort((a, b) => {
        let av = lmDetailColValue(a, col), bv = lmDetailColValue(b, col);
        if (['cluster_id', 'pid_lm', 'pid_feeder', 'fdt_id'].includes(col)) {
          return ((parseFloat(av) || 0) - (parseFloat(bv) || 0)) * dir;
        }
        if (col === 'status') {
          return (lmDetailStatusOrder.indexOf(av) - lmDetailStatusOrder.indexOf(bv)) * dir;
        }
        return String(av).localeCompare(String(bv)) * dir;
      });
    }
    function sortByLmDetailColumn(col) {
      if (lmDetailSort.column === col) { lmDetailSort.direction = lmDetailSort.direction === 'asc' ? 'desc' : 'asc'; }
      else { lmDetailSort.column = col; lmDetailSort.direction = 'asc'; }
      applyLmDetailClientFilter();
    }
    function updateLmDetailSortIndicators() {
      document.querySelectorAll('#lm-detail-table-container thead th[data-col]').forEach(th => {
        th.classList.remove('sort-asc', 'sort-desc');
        if (th.dataset.col === lmDetailSort.column) th.classList.add(lmDetailSort.direction === 'asc' ? 'sort-asc' : 'sort-desc');
      });
    }
    function applyLmDetailClientFilter(){const cid=(document.getElementById('lm-detail-cluster-id')?.value||'').toLowerCase();const filtered=cid?lmDetailDataFull.filter(r=>(r.cluster_id||'').toLowerCase().includes(cid)):[...lmDetailDataFull];lmDetailData=sortLmDetailData(filtered);lmDetailCurrentPage=1;updateLmDetailSortIndicators();renderLmDetailTable();}
    async function loadLmDetail() {
      const tbody = document.getElementById('lm-detail-table-body');
      tbody.innerHTML = `<tr><td colspan="14" class="no-data"><i class="bi bi-hourglass-split"></i> Loading...</td></tr>`;
      try {
        const y = document.getElementById('lm-detail-year').value;
        const s = document.getElementById('lm-detail-status').value;
        const s_be_lm = document.getElementById('lm-detail-status-sap-be-lm').value;
        const s_be_fd = document.getElementById('lm-detail-status-sap-be-fd').value;
        const vendors = getMsSelected('lm-detail-vendor');
        let url = '../../API/admin/get_summary_detail_rbl.php?type=lm';
        if (y) url += '&year=' + encodeURIComponent(y);
        if (s) url += '&status=' + encodeURIComponent(s);
        if (s_be_lm) url += '&status_sap_be_lm=' + encodeURIComponent(s_be_lm);
        if (s_be_fd) url += '&status_sap_be_fd=' + encodeURIComponent(s_be_fd);
        vendors.forEach(v => { url += '&vendor[]=' + encodeURIComponent(v); });
        const json = await (await fetch(url)).json();
        if (!json.success) { tbody.innerHTML = `<tr><td colspan="14" class="no-data"><i class="bi bi-exclamation-circle"></i>${escHtml(json.message)}</td></tr>`; return; }
        populateRblYearDropdown('lm-detail-year', json.availableYears||[], json.selectedYear||'');
        populateMsVendors('lm-detail-vendor', json.availableVendors||[]);
        lmDetailDataFull = json.data||[]; applyLmDetailClientFilter();
      } catch(e) { tbody.innerHTML = `<tr><td colspan="14" class="no-data"><i class="bi bi-exclamation-triangle"></i>Error: ${escHtml(e.message)}</td></tr>`; }
    }
    function renderLmDetailTable(){
      const tbody=document.getElementById('lm-detail-table-body'),total=lmDetailData.length,start=(lmDetailCurrentPage-1)*LM_DETAIL_PAGE_SIZE,end=Math.min(start+LM_DETAIL_PAGE_SIZE,total),rows=lmDetailData.slice(start,end);
      document.getElementById('lm-detail-count').textContent=total.toLocaleString('en-US');
      document.getElementById('lm-detail-pagination-info').textContent=total===0?'No data':`Showing ${start+1}–${end} of ${total}`;
      if(rows.length===0){tbody.innerHTML=`<tr><td colspan="14" class="no-data"><i class="bi bi-inbox"></i>No data</td></tr>`;renderLmDetailPagination(0);return;}
      const sc={'BAUT Complete':'status-complete','BAUT Submitted':'status-submitted','Ready for BAUT':'status-ready','Requirements Incomplete':'status-incomplete','BAUT HP Revision':'status-hp-revision'};
      tbody.innerHTML=rows.map(r=>{
        const cls=sc[r.status]||'',vendor=r.contractor||r.contractor_lm||'—',be_fd=r.be_fd||r.status_be_fd||'—',be_lm=r.be_lm||r.status_be_lm||'—',genStatus=r.general_status_lm_and_feeder||r.general_status_lm_feeder||'—',strand_lm=r.strand_lm||'—',strand_fd=r.strand_fd||'—',abd=r.abd_feeder||r.status_abd_feeder||'—',remark=r.remarks_abd_feeder||'',abdCell=abd==='4. Doc Complete'?`<td>${escHtml(abd)}</td>`:`<td class="abd-cell" onclick="openAbdRemarks('${escJs(abd)}','${escJs(remark)}')" title="Klik untuk lihat remarks">${escHtml(abd)} <i class="bi bi-info-circle abd-info-icon"></i></td>`;
        return `<tr><td><strong>${escHtml(r.cluster_id||'—')}</strong></td><td>${escHtml(r.cluster_name||'—')}</td><td>${escHtml(r.pid_lm||'—')}</td><td>${escHtml(r.pid_feeder||'—')}</td><td>${escHtml(r.fdt_id||'—')}</td><td>${escHtml(r.city||'—')}</td><td>${escHtml(vendor)}</td><td>${escHtml(be_lm)}</td><td>${escHtml(be_fd)}</td><td>${escHtml(genStatus)}</td><td>${escHtml(strand_lm)}</td><td>${escHtml(strand_fd)}</td>${abdCell}<td><span class="status-badge ${cls}">${escHtml(r.status||'—')}</span></td></tr>`;
      }).join('');
      renderLmDetailPagination(Math.ceil(total/LM_DETAIL_PAGE_SIZE));
    }
    function renderLmDetailPagination(totalPages){
      const btns=document.getElementById('lm-detail-pagination-btns');
      if(totalPages<=1){btns.innerHTML='';return;}
      let html=`<button class="pg-btn" onclick="goLmDetailPage(${lmDetailCurrentPage-1})" ${lmDetailCurrentPage===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;
      for(let p=1;p<=totalPages;p++){if(p===1||p===totalPages||Math.abs(p-lmDetailCurrentPage)<=1) html+=`<button class="pg-btn ${p===lmDetailCurrentPage?'active':''}" onclick="goLmDetailPage(${p})">${p}</button>`;}
      html+=`<button class="pg-btn" onclick="goLmDetailPage(${lmDetailCurrentPage+1})" ${lmDetailCurrentPage===totalPages?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;
      btns.innerHTML=html;
    }
    function goLmDetailPage(p){if(p<1||p>Math.ceil(lmDetailData.length/LM_DETAIL_PAGE_SIZE))return;lmDetailCurrentPage=p;renderLmDetailTable();}

    // FD Detail
    let fdDetailData=[], fdDetailDataFull=[], fdDetailCurrentPage=1;
    const FD_DETAIL_PAGE_SIZE=20;
    let fdDetailSort = { column: null, direction: 'asc' };
    const fdDetailStatusOrder = ['BAUT Complete', 'BAUT Submitted', 'Ready for BAUT', 'Requirements Incomplete', 'BAUT HP Revision'];
    function fdDetailColValue(r, col) {
      switch (col) {
        case 'contractor_feeder': return r.contractor || r.contractor_feeder || '';
        case 'status_be_fd': return r.be_fd || r.status_be_fd || '';
        case 'general_status_lm_and_feeder': return r.general_status_lm_and_feeder || r.general_status_lm_feeder || '';
        case 'complete_strand': return r.complete_strand || r.strand_fd || '';
        case 'abd_feeder': return r.abd_feeder || r.status_abd_feeder || '';
        default: return r[col] ?? '';
      }
    }
    function sortFdDetailData(source) {
      const src = source || fdDetailDataFull;
      if (!fdDetailSort.column) return src;
      const col = fdDetailSort.column, dir = fdDetailSort.direction === 'asc' ? 1 : -1;
      return [...src].sort((a, b) => {
        let av = fdDetailColValue(a, col), bv = fdDetailColValue(b, col);
        if (['cluster_id', 'pid_feeder', 'fdt_id'].includes(col)) {
          return ((parseFloat(av) || 0) - (parseFloat(bv) || 0)) * dir;
        }
        if (col === 'status') {
          return (fdDetailStatusOrder.indexOf(av) - fdDetailStatusOrder.indexOf(bv)) * dir;
        }
        return String(av).localeCompare(String(bv)) * dir;
      });
    }
    function sortByFdDetailColumn(col) {
      if (fdDetailSort.column === col) { fdDetailSort.direction = fdDetailSort.direction === 'asc' ? 'desc' : 'asc'; }
      else { fdDetailSort.column = col; fdDetailSort.direction = 'asc'; }
      applyFdDetailClientFilter();
    }
    function updateFdDetailSortIndicators() {
      document.querySelectorAll('#fd-detail-table-container thead th[data-col]').forEach(th => {
        th.classList.remove('sort-asc', 'sort-desc');
        if (th.dataset.col === fdDetailSort.column) th.classList.add(fdDetailSort.direction === 'asc' ? 'sort-asc' : 'sort-desc');
      });
    }
    function applyFdDetailClientFilter(){const cid=(document.getElementById('fd-detail-cluster-id')?.value||'').toLowerCase();const filtered=cid?fdDetailDataFull.filter(r=>(r.cluster_id||'').toLowerCase().includes(cid)):[...fdDetailDataFull];fdDetailData=sortFdDetailData(filtered);fdDetailCurrentPage=1;updateFdDetailSortIndicators();renderFdDetailTable();}
    async function loadFdDetail() {
      const tbody = document.getElementById('fd-detail-table-body');
      tbody.innerHTML = `<tr><td colspan="11" class="no-data"><i class="bi bi-hourglass-split"></i> Loading...</td></tr>`;
      try {
        const y = document.getElementById('fd-detail-year').value;
        const s = document.getElementById('fd-detail-status').value;
        const s_be_fd = document.getElementById('fd-detail-status-sap-be-fd').value;
        const vendors = getMsSelected('fd-detail-vendor');
        let url = '../../API/admin/get_summary_detail_rbl.php?type=fd';
        if (y) url += '&year=' + encodeURIComponent(y);
        if (s) url += '&status=' + encodeURIComponent(s);
        if (s_be_fd) url += '&status_sap_be_fd=' + encodeURIComponent(s_be_fd);
        vendors.forEach(v => { url += '&vendor[]=' + encodeURIComponent(v); });
        const json = await (await fetch(url)).json();
        if (!json.success) { tbody.innerHTML = `<tr><td colspan="11" class="no-data"><i class="bi bi-exclamation-circle"></i>${escHtml(json.message)}</td></tr>`; return; }
        populateRblYearDropdown('fd-detail-year', json.availableYears||[], json.selectedYear||'');
        populateMsVendors('fd-detail-vendor', json.availableVendors||[]);
        fdDetailDataFull = json.data||[]; applyFdDetailClientFilter();
      } catch(e) { tbody.innerHTML = `<tr><td colspan="11" class="no-data"><i class="bi bi-exclamation-triangle"></i>Error: ${escHtml(e.message)}</td></tr>`; }
    }
    function renderFdDetailTable(){
      const tbody=document.getElementById('fd-detail-table-body'),total=fdDetailData.length,start=(fdDetailCurrentPage-1)*FD_DETAIL_PAGE_SIZE,end=Math.min(start+FD_DETAIL_PAGE_SIZE,total),rows=fdDetailData.slice(start,end);
      document.getElementById('fd-detail-count').textContent=total.toLocaleString('en-US');
      document.getElementById('fd-detail-pagination-info').textContent=total===0?'No data':`Showing ${start+1}–${end} of ${total}`;
      if(rows.length===0){tbody.innerHTML=`<tr><td colspan="11" class="no-data"><i class="bi bi-inbox"></i>No data</td></tr>`;renderFdDetailPagination(0);return;}
      const sc={'BAUT Complete':'status-complete','BAUT Submitted':'status-submitted','Ready for BAUT':'status-ready','Requirements Incomplete':'status-incomplete','BAUT HP Revision':'status-hp-revision'};
      tbody.innerHTML=rows.map(r=>{
        const cls=sc[r.status]||'',vendor=r.contractor||r.contractor_feeder||'—',be=r.be_fd||r.status_be_fd||'—',genStatus=r.general_status_lm_and_feeder||r.general_status_lm_feeder||'—',strand=r.complete_strand||r.strand_fd||'—',abd=r.abd_feeder||r.status_abd_feeder||'—',remark=r.remarks_abd_feeder||'',abdCell=abd==='4. Doc Complete'?`<td>${escHtml(abd)}</td>`:`<td class="abd-cell" onclick="openAbdRemarks('${escJs(abd)}','${escJs(remark)}')" title="Klik untuk lihat remarks">${escHtml(abd)} <i class="bi bi-info-circle abd-info-icon"></i></td>`;
        return `<tr><td><strong>${escHtml(r.cluster_id||'—')}</strong></td><td>${escHtml(r.cluster_name||'—')}</td><td>${escHtml(r.pid_feeder||'—')}</td><td>${escHtml(r.fdt_id||'—')}</td><td>${escHtml(r.city||'—')}</td><td>${escHtml(vendor)}</td><td>${escHtml(be)}</td><td>${escHtml(genStatus)}</td><td>${escHtml(strand)}</td>${abdCell}<td><span class="status-badge ${cls}">${escHtml(r.status||'—')}</span></td></tr>`;
      }).join('');
      renderFdDetailPagination(Math.ceil(total/FD_DETAIL_PAGE_SIZE));
    }
    function renderFdDetailPagination(totalPages){
      const btns=document.getElementById('fd-detail-pagination-btns');
      if(totalPages<=1){btns.innerHTML='';return;}
      let html=`<button class="pg-btn" onclick="goFdDetailPage(${fdDetailCurrentPage-1})" ${fdDetailCurrentPage===1?'disabled':''}><i class="bi bi-chevron-left"></i></button>`;
      for(let p=1;p<=totalPages;p++){if(p===1||p===totalPages||Math.abs(p-fdDetailCurrentPage)<=1) html+=`<button class="pg-btn ${p===fdDetailCurrentPage?'active':''}" onclick="goFdDetailPage(${p})">${p}</button>`;}
      html+=`<button class="pg-btn" onclick="goFdDetailPage(${fdDetailCurrentPage+1})" ${fdDetailCurrentPage===totalPages?'disabled':''}><i class="bi bi-chevron-right"></i></button>`;
      btns.innerHTML=html;
    }
    function goFdDetailPage(p){if(p<1||p>Math.ceil(fdDetailData.length/FD_DETAIL_PAGE_SIZE))return;fdDetailCurrentPage=p;renderFdDetailTable();}

    window.addEventListener('DOMContentLoaded', () => {
      loadLmPivot(); loadLmDetail(); loadFdPivot(); loadFdDetail();
    });
  </script>
</body>
</html>