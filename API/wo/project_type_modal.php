<?php
// ──────────────────────────────────────────────────────────────────────
//  project_type_modal.php
//  1) KONFIGURASI Project Type & Cable Type (array di bawah)
//  2) Pop up pemilihan Project (muncul saat menu "Request Work Order" diklik)
//
//  Cara pakai di halaman yang punya navbar WO, sebelum akhir body:
//      include __DIR__ . '/project_type_modal.php';   (di dalam tag php)
//
//  File lain (wo_page.php, wo_page_bc.php, submit.php) hanya butuh array-nya
//  tanpa HTML pop up. Caranya: set $PT_CONFIG_ONLY = true sebelum require,
//  lalu unset sesudahnya. Bagian HTML di bawah dilewati.
// ──────────────────────────────────────────────────────────────────────

// Key (A / B / C) = nilai yang disimpan ke kolom contra_create_wo.project_type
// label = teks di pop up & badge halaman | desc = keterangan kecil | page = halaman form tujuan
$PT_OPTIONS = [
    'A' => ['label' => 'Relocation & Dismantle', 'desc' => 'Form dengan pilihan Flagging Area',                    'page' => 'wo_page.php'],
    'B' => ['label' => 'Network Resiliency',      'desc' => 'Form tanpa Flagging Area, dengan Cable Type & Length',  'page' => 'wo_page_bc.php'],
    'C' => ['label' => 'OLT & AGG',              'desc' => 'Form tanpa Flagging Area',                              'page' => 'wo_page_bc.php'],
];

// Pilihan dropdown Cable Type (disimpan apa adanya ke kolom cable_type)
$CABLE_TYPES = ['2core (DW)', '4core', '6core', '12core', '24core', '48core', '96core', '144core', '288core'];

// Mode "hanya konfigurasi": berhenti di sini, jangan cetak HTML pop up
if (!empty($PT_CONFIG_ONLY)) return;

$ptCurrent = $projectType ?? '';
?>
<!-- project_type_modal v7 (ptOpen/ptClose/ptSelect/ptGo global) -->
<style>
  #pt-overlay, #pt-overlay * { box-sizing: border-box; }
  #pt-overlay button { -webkit-appearance: none; appearance: none; margin: 0; text-transform: none; letter-spacing: normal; text-decoration: none; line-height: 1.3; }
  #pt-overlay p { margin-top: 0; }
  .pt-overlay { position: fixed; inset: 0; z-index: 99998; display: none; align-items: center; justify-content: center;
    padding: 20px; background: rgba(12,24,42,.55); backdrop-filter: blur(5px); }
  .pt-overlay.open { display: flex; }
  .pt-overlay.open .pt-card { animation: ptPop .18s ease-out; }
  @keyframes ptPop { from { opacity: 0; transform: translateY(8px) scale(.97); } to { opacity: 1; transform: none; } }

  .pt-card { position: relative; background: #fff; border: 1px solid #DDE2E9; border-radius: 16px; padding: 30px 26px 24px;
    width: 100%; max-width: 420px; box-shadow: 0 24px 64px rgba(0,0,0,.22); font-family: inherit; }
  .pt-close { position: absolute; top: 12px; right: 12px; width: 30px; height: 30px; border: none; border-radius: 8px;
    background: transparent; color: #8FA0B0; font-size: 18px; line-height: 1; cursor: pointer; transition: background .12s, color .12s; }
  .pt-close:hover { background: #F1F4F8; color: #111827; }

  .pt-head { text-align: center; margin-bottom: 22px; }
  .pt-head-icon { width: 48px; height: 48px; margin: 0 auto 12px; border-radius: 14px; display: flex; align-items: center; justify-content: center;
    font-size: 22px; color: #0B5E58; background: linear-gradient(135deg,#EDF7F6,#C8E8E4); box-shadow: 0 2px 8px rgba(11,94,88,.15); }
  .pt-title { font-size: 17px; font-weight: 800; color: #111827; margin: 0 0 4px; letter-spacing: -.3px; }
  .pt-sub { font-size: 12.5px; color: #526070; margin: 0; line-height: 1.5; }

  .pt-list { display: flex; flex-direction: column; gap: 10px; }
  .pt-opt { position: relative; display: flex; align-items: center; gap: 14px; width: 100%; text-align: left; cursor: pointer;
    padding: 14px 16px; background: #fff; border: 1.5px solid #DDE2E9; border-radius: 12px; font-family: inherit;
    transition: border-color .15s, background .15s, box-shadow .15s, transform .15s; }
  .pt-opt:hover { border-color: #7FBDB7; background: #F8FCFB; transform: translateY(-1px); box-shadow: 0 4px 14px rgba(11,94,88,.08); }
  .pt-opt:focus-visible { outline: none; box-shadow: 0 0 0 3px rgba(11,94,88,.25); }
  .pt-opt.active { border-color: #0B5E58; background: #EDF7F6; box-shadow: 0 0 0 3px rgba(11,94,88,.12); transform: none; }

  .pt-opt-key { flex: 0 0 42px; height: 42px; border-radius: 11px; background: #EEF1F5; color: #13213A;
    display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 800; transition: background .15s, color .15s; }
  .pt-opt.active .pt-opt-key { background: linear-gradient(135deg,#0E6A63,#084742); color: #fff; box-shadow: 0 2px 8px rgba(11,94,88,.3); }
  .pt-opt-body { flex: 1; min-width: 0; }
  .pt-opt-label { display: block; font-size: 14px; font-weight: 700; color: #111827; }
  .pt-opt-desc  { display: block; font-size: 11.5px; color: #526070; margin-top: 2px; line-height: 1.4; }

  .pt-radio { flex: 0 0 20px; height: 20px; border-radius: 50%; border: 2px solid #C4CDD8; background: #fff;
    display: flex; align-items: center; justify-content: center; color: transparent; font-size: 12px; transition: all .15s; }
  .pt-opt.active .pt-radio { border-color: #0B5E58; background: #0B5E58; color: #fff; }

  .pt-btns { display: flex; gap: 10px; margin-top: 22px; }
  .pt-btns button { padding: 12px 14px; border-radius: 10px; font-family: inherit; font-size: 13.5px; font-weight: 700; cursor: pointer;
    transition: background .15s, box-shadow .15s, opacity .15s; }
  .pt-cancel { flex: 0 0 auto; min-width: 96px; background: #fff; border: 1.5px solid #DDE2E9; color: #526070; }
  .pt-cancel:hover { background: #F6F8FA; border-color: #C4CDD8; }
  .pt-continue { flex: 1; display: flex; align-items: center; justify-content: center; gap: 8px; border: none; color: #fff;
    background: linear-gradient(to bottom,#0E6A63,#084742); border-bottom: 2px solid rgba(0,0,0,.15); box-shadow: 0 2px 8px rgba(11,94,88,.3); }
  .pt-continue:hover:not(:disabled) { background: linear-gradient(to bottom,#117A72,#0A524C); }
  .pt-continue:disabled { opacity: .4; cursor: not-allowed; box-shadow: none; }

  .pt-change { display: inline-flex; align-items: center; gap: 6px; margin-left: 10px; padding: 5px 12px; vertical-align: middle;
    border-radius: 20px; border: 1.5px solid #DDE2E9; background: #fff; color: #13213A; cursor: pointer;
    font-family: inherit; font-size: 11.5px; font-weight: 700; letter-spacing: 0; transition: border-color .15s, background .15s, color .15s; }
  .pt-change:hover { border-color: #0B5E58; background: #EDF7F6; color: #0B5E58; }
  .pt-badge { display: inline-block; margin-left: 10px; padding: 2px 9px; border-radius: 20px; vertical-align: middle;
    font-size: 11px; font-weight: 700; letter-spacing: .2px; background: #EDF7F6; color: #0B5E58; border: 1px solid #C8E8E4; }
</style>

<div class="pt-overlay" id="pt-overlay" role="dialog" aria-modal="true" aria-labelledby="pt-title">
  <div class="pt-card">
    <button type="button" class="pt-close" onclick="ptClose()" aria-label="Close">&times;</button>
    <div class="pt-head">
      <div class="pt-head-icon"><i class="bi bi-file-earmark-plus-fill"></i></div>
      <p class="pt-title" id="pt-title">Pilih Project</p>
      <p class="pt-sub"><?= $ptCurrent !== '' ? 'Mengganti project akan mengosongkan form yang sedang diisi.' : 'Pilih jenis project sebelum membuat Work Order.' ?></p>
    </div>
    <div class="pt-list">
    <?php
    foreach ($PT_OPTIONS as $key => $o): ?>
      <button type="button" onclick="ptSelect(this)" class="pt-opt<?= $ptCurrent === $key ? ' active' : '' ?>" data-type="<?= htmlspecialchars($key) ?>" data-page="<?= htmlspecialchars($o['page']) ?>">
        <span class="pt-opt-key"><?= htmlspecialchars($key) ?></span>
        <span class="pt-opt-body">
          <span class="pt-opt-label"><?= htmlspecialchars($o['label']) ?></span>
          <span class="pt-opt-desc"><?= htmlspecialchars($o['desc']) ?></span>
        </span>
        <span class="pt-radio"><i class="bi bi-check-lg"></i></span>
      </button>
    <?php endforeach; ?>
    </div>
    <div class="pt-btns">
      <button type="button" class="pt-cancel" id="pt-cancel" onclick="ptClose()">Cancel</button>
      <button type="button" class="pt-continue" id="pt-continue" onclick="ptGo()" disabled>Continue <i class="bi bi-arrow-right"></i></button>
    </div>
  </div>
</div>

<script>
// Fungsi global (dipanggil lewat onclick inline) supaya tidak bergantung pada timing / urutan script lain di halaman
var ptChosen = null;
var ptCurrentType = '<?= htmlspecialchars($ptCurrent, ENT_QUOTES) ?>';
function ptEl(id) { return document.getElementById(id); }
function ptOpen()  { ptEl('pt-overlay').classList.add('open'); }
function ptClose() { ptEl('pt-overlay').classList.remove('open'); }
function ptSelect(btn) {
  document.querySelectorAll('#pt-overlay .pt-opt').forEach(function (b) { b.classList.remove('active'); });
  btn.classList.add('active');
  ptChosen = btn;
  ptEl('pt-continue').disabled = false;
}
function ptGo() {
  if (!ptChosen) return;
  if (ptCurrentType !== '' && ptChosen.getAttribute('data-type') === ptCurrentType) { ptClose(); return; }
  window.location.href = ptChosen.getAttribute('data-page') + '?project_type=' + encodeURIComponent(ptChosen.getAttribute('data-type'));
}
(function () {
  var pre = document.querySelector('#pt-overlay .pt-opt.active');
  if (pre) { ptChosen = pre; ptEl('pt-continue').disabled = false; }

  // Menu "Request Work Order" (Create WO) → buka pop up (delegasi event: tetap jalan walau navbar dirender belakangan)
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[href="wo_page.php"], a[href="wo_page_bc.php"]') : null;
    if (!a || a.closest('#pt-overlay')) return;
    e.preventDefault();
    ptOpen();
  });
  ptEl('pt-overlay').addEventListener('click', function (e) { if (e.target === this) ptClose(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') ptClose(); });
})();
</script>