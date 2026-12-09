# User Journey — Work Order (WO)

**Ruang lingkup:** dari user membuat Work Order di `pages/wo/wo_page.php` (termasuk routing ke `wo_page_bc.php`) sampai keputusan **Approve / Reject** di `pages/admin_wo/wo_approval.php`, termasuk apa yang dilihat kembali oleh peminta WO.

**Status dokumen:** deskripsi alur berdasarkan implementasi kode saat ini. Bukan sp baru.

---

## 1. Aktor

| Aktor | Access / role | Entry point |
|---|---|---|
| Peminta WO | `WO_ID` | `pages/wo/wo_status.php` → **Request Work Order** |
| Approver WO | `admin(WO)` | `pages/admin_wo/admin_wo_page.php` → **Work Order Approval** |
| Approver OLT | `Admin (OLT)` | `pages/admin_wo/admin_wo_page.php` → **Work Order Approval** |
| Approver NR | `Admin (NR)` | `pages/admin_wo/admin_wo_page.php` → **Work Order Approval** |
| Approver lintas project | `admin(PMO)` | `pages/admin_wo/admin_wo_page.php` → **Work Order Approval** (tanpa User Management) |
| Approver lintas + User Management | `Super Admin` | `pages/admin/admin_page.php` → menu **Work Order** → **Work Order Approval** / **User WO** |
| Costing | `admin(Costing)` | `pages/admin_wo/admin_wo_page.php` → tampilan costing (Input PID) |
| Viewer | `WO_view` | `pages/admin_wo/admin_wo_page.php` → **Work Order List** (read-only) |

---

## 2. Ringkasan alur

```mermaid
flowchart TD
    A[Peminta login<br/>WO_ID] --> B[Work Order Status<br/>wo_status.php]
    B --> C[Klik Request Work Order]
    C --> D[Modal Pilih Project<br/>A / B / C]
    D -->|A Relocation & Dismantle| E[wo_page.php]
    D -->|B Network Resiliency| F[wo_page_bc.php]
    D -->|C OLT & AGG| F
    E --> G[Isi form + upload lampiran]
    F --> G
    G --> H[Validasi client-side]
    H -->|Gagal| G
    H -->|OK| I[POST wo_api.php?action=submit]
    I --> J[submit.php<br/>generate WO ID<br/>status = Waiting for Approval]
    J --> K[Overlay: Work Order Created Successfully<br/>WO ID + input date]
    K --> L[Peminta cek di Work Order Status<br/>filter / detail tracker / attachment]
    J --> M[Notifikasi bell di admin_wo<br/>pending_count / pending_list]
    M --> N[Approver buka wo_approval.php]
    N --> O[Filter + tabel + pivot summary<br/>klik baris → detail/status tracker]
    O --> P{Can approve row?}
    P -->|Ya, Waiting for Approval| Q[Approve / Reject]
    P -->|Ya, sudah diputus| R[Approved / Rejected badge]
    P -->|Role tidak punya type ini| S[No approval access]
    Q -->|Approve| T[POST approve_reject.php<br/>status = Approved]
    Q -->|Reject + alasan| U[POST approve_reject.php<br/>status = Rejected]
    T --> V[Notifikasi Status Updates di sisi peminta]
    U --> V
    V --> W[Tracker: pipeline status<br/>atau Approved (Other Project)]
    T --> X[Costing: Input PID<br/>jika vendor sudah ada]
```

---

## 3. Peta journey per fase

| # | Fase | Aktor | Aksi user | Touchpoint / UI | Respons sistem | Status / data | Catatan |
|---:|---|---|---|---|---|---|---|
| 1 | Masuk modul WO | Peminta (`WO_ID`) | Login, lalu buka **Work Order Status** | `login.php` → `pages/wo/wo_status.php` | Session diverifikasi; daftar WO dimuat | — | Redirect lain: `index.php` juga mengarahkan `WO_ID` ke `wo_status.php`. |
| 2 | Memulai request | Peminta | Klik **Request Work Order** | Link di navbar WO | Modal **Pilih Project** muncul, bukan langsung form | — | Modal ada di `API/wo/project_type_modal.php`. |
| 3 | Pilih project type | Peminta | Pilih `A`, `B`, atau `C`, lalu **Continue** | Modal **Pilih Project** | Navigasi ke form sesuai tipe: `?project_type=A/B/C` | Kode sementara `A/B/C` | Label yang disimpan ke DB adalah label lengkap, bukan kode. |
| 4A | Isi form Relocation | Peminta | Isi flagging area, project name, Dismantle Node ID / OLT ID, cable, fishbone, vendor, kategori, timeline, ticket, created by, email, remarks, upload file | `pages/wo/wo_page.php` | Field kondisional muncul: cable saat flagging terpilih & bukan dismantle; fishbone untuk `government`/`improvement`/`inisiative`; vendor disembunyikan untuk `dismantle`, `improvement`, `inisiative` | Form state | Dismantle memiliki dokumen khusus. |
| 4B | Isi form NR / OLT | Peminta | Isi project name, OLT ID/Input ID (khusus C), cable type & length (khusus B), city, region, timeline, created by, email, remarks, KMZ, **Detail Pekerjaan** (B) | `pages/wo/wo_page_bc.php` | Field disesuaikan tipe; tidak ada flagging area | Form state | Saat submit, server memaksa `flagging_area_type = 'Improvement'`. |
| 5 | Validasi & submit | Peminta | Klik submit | Form WO | Validasi wajib di client. Jika lolos, `FormData` dikirim ke `wo_api.php?action=submit` | — | Jika gagal, user tetap di form dan melihat pesan validasi. |
| 6 | Pemrosesan server | Sistem | — | `API/wo/submit.php` | Mapping `A/B/C` → label; cek duplikat Site ID / Node ID (abaikan yang `Rejected`); generate WO ID `WO-(INITIAL)-(3 digit)`; upload file ke `uploads/wo/`; INSERT ke `contra_create_wo` | `wo_id`; `project_type` = label; `status_approval = 'Waiting for Approval'`; `input_date` | Inisial: `DSM`, `INS`, `IMP`, `GOV`. Fungsi email ada di kode, tetapi tidak ada pemanggilan aktif dari `submit.php`. |
| 7 | Konfirmasi | Peminta | Lihat overlay sukses | UI form | Overlay **Work Order Created Successfully** menampilkan WO ID + input date; tombol **Create New Work Order** | WO baru masuk antrean approval | User dapat langsung membuat WO lain. |
| 8 | Tracking peminta | Peminta | Buka/filter **Work Order Status**, klik baris untuk expand tracker, unduh lampiran | `pages/wo/wo_status.php` | Tabel menampilkan WO ID, project, flagging, node, city, region, vendor, kategori, timeline, created by, status, reviewed by, last changed, attachment | Badge: `Waiting for Approval`, `Approved`, `Rejected`, `NY Create WO` | Tidak ada aksi edit/cancel/resubmit di halaman ini. |
| 9 | Notifikasi approver | Approver | Lihat bell di shell admin | `pages/admin_wo/admin_wo_page.php` | Badge `pending_count` / popup `pending_list`, difilter menurut project_type role; polling tiap ~30 detik | Jumlah WO `Waiting for Approval` | Non-costing memakai header **Pending Approvals**; costing memakai **Approved — Assign PID**. |
| 10 | Buka daftar approval | Approver | Klik menu **Work Order Approval** | `admin_wo_page.php` → iframe `wo_approval.php` | Judul **Work Order Approval**; tabel + pivot summary dimuat dari `get_list.php` | Role flags & `CAN_APPROVE_TYPES` dikirim ke JS | `admin(PMO)` dan `Super Admin` memakai tampilan identik dengan `admin(WO)`. |
| 11 | Cari & periksa WO | Approver | Pakai filter (WO ID, project, flagging, fishbone, vendor, status, city, region, month), klik baris | `wo_approval.php` | Tabel dan pivot diperbarui; detail/status tracker dimuat via `get_wo_status_detail` | `Pending Approval`, `05.b.3. Vendor Assignment Process`, `03. Civil Works Done`, dll. | Empty `project_type` dibaca sebagai `Relocation & Dismantle`. |
| 12a | Keputusan Approve | Approver | Klik **Approve**, konfirmasi dialog | `wo_approval.php` | POST `wo_api.php?action=approve_reject` dengan `action='approved'` | `status_approval='Approved'`, `approved_date=today`, `decision_by=user`, `rejected_date=NULL`, `reject_remark=NULL` | Toast: **Work Order … has been approved.** |
| 12b | Keputusan Reject | Approver | Klik **Reject**, isi **Rejection Reason**, submit | Modal reject di `wo_approval.php` | Reason wajib di client **dan** server; POST `action='rejected'` | `status_approval='Rejected'`, `rejected_date=today`, `reject_remark=alasan`, `decision_by=user`, `approved_date=NULL` | Toast: **Work Order … has been rejected.** Tooltip alasan muncul di baris. |
| 12c | Tidak ada hak | Approver | Melihat baris WO type lain | Kolom Action | Action cell **`No approval access`** | Tidak ada update DB | Berlaku untuk role dengan type terbatas. |
| 13 | Hasil di sisi peminta | Peminta | Buka notifikasi **Status Updates** / refresh status | `wo_status.php`, `wo_page.php`, `wo_page_bc.php` | Popup menampilkan WO ID, node, status, tanggal approve/reject, alasan reject, `decision_by` | Badge berubah ke `Approved` / `Rejected` | `wo_changes` menghitung perubahan 30 hari terakhir. |
| 14 | Lanjutan setelah approve | Sistem / Costing | — | `wo_status.php` + `wo_approval.php` | Main project masuk pipeline status detail; NR/OLT yang approved tampil sebagai **`Approved (Other Project)`** di tracker; costing dapat **Input PID** jika vendor sudah ada | `NY Create WO`, `Approved (Other Project)`, `PID Submitted`/`PID Not Submitted` | `Input PID` tidak mengubah `status_approval`, hanya menulis `pid` + `input_pid_date`. |

---

## 4. Matriks hak approval

Sumber kebenaran: `backend/approval_access.php`.

| Role | Relocation & Dismantle | Network Resiliency | OLT & AGG | User Management WO |
|---|:---:|:---:|:---:|:---:|
| `admin(WO)` | ✅ | — | — | ✅ |
| `Admin (OLT)` | — | — | ✅ | — |
| `Admin (NR)` | — | ✅ | — | — |
| `admin(PMO)` | ✅ | ✅ | ✅ | — |
| `Super Admin` | ✅ | ✅ | ✅ | ✅ |
| `admin(Costing)` | — | — | — | — |
| `WO_view` | — | — | — | — |

Aturan penting:
- `admin(PMO)` dan `Super Admin` **membuka tampilan yang sama persis** dengan `admin(WO)` di `wo_approval.php`.
- `Super Admin` mengakses WO dari menu di `pages/admin/admin_page.php`, bukan redirect login langsung ke `admin_wo_page.php`.
- Approve/Reject divalidasi ulang di server dengan `can_approve_project_type()`; UI bukan satu-satunya pengaman.

---

## 5. Perbedaan tipe project

| Aspek | A — Relocation & Dismantle | B — Network Resiliency | C — OLT & AGG |
|---|---|---|---|
| Form | `wo_page.php` | `wo_page_bc.php` | `wo_page_bc.php` |
| Flagging Area | Ya | Tidak; dipaksa `Improvement` | Tidak; dipaksa `Improvement` |
| Branch Dismantle | Ya | Tidak | Tidak |
| OLT ID / Input ID | Kondisional saat label mengandung OLT | Tidak | Ya |
| Cable type / length | Ya, saat flagging terpilih & bukan dismantle | Ya | Tidak |
| File **Detail Pekerjaan** | Tidak | Ya | Tidak |
| KMZ | Umum | Ya | Ya |
| Nilai `project_type` di DB | `Relocation & Dismantle` | `Network Resiliency` | `OLT & AGG` |
| Approver | `admin(WO)`, `admin(PMO)`, `Super Admin` | `Admin (NR)`, `admin(PMO)`, `Super Admin` | `Admin (OLT)`, `admin(PMO)`, `Super Admin` |
| Tampilan tracker setelah approved | Pipeline normal | `Approved (Other Project)` | `Approved (Other Project)` |

---

## 6. Daftar status yang dipakai

**Approval / DB:** `Waiting for Approval`, `Approved`, `Rejected`, `NY Create WO`.

**Tracker / general status:** `Pending Approval`, `Approved (Other Project)`, `05.b.3. Vendor Assignment Process`, `01.a. Construction Done (Doc Completed)`, `01.b. Construction Done (Doc NY Completed)`, `02. Documents Preparation`, `03. Civil Works Done`, `04.a. On Progress (ABD Submitted)`, `04.b. On Progress (ABD NY Submit)`, `05.a. SKOM Done`, `05.b. NY SKOM`, `06.a. Re-Permit (Commcase)`, `06.b. Re-Permit (High Compensation)`, `06.c. Re-Permit (Permit PU)`, `06.d. Re-Permit (Permit Process)`, `07. Design Process`, `08. Drop`.

**Costing-derived:** `PID Submitted`, `PID Not Submitted`, `Vendor Not Assigned`, `Waiting for Approval`.

**Action label:** `Approve`, `Reject`, `No approval access`, `Create WO`, `Approved`, `Rejected`, `Input PID`, `No Vendor`, `Pending`.

---

## 7. Observasi & peluang perbaikan

Bagian ini adalah catatan dari alur di atas, **bukan perubahan kode**.

| Observasi | Dampak | Peluang |
|---|---|---|
| Tidak ada edit/cancel/resubmit di `wo_status.php` setelah WO masuk `Waiting for Approval` | Peminta tidak bisa memperbaiki data tanpa menghubungi approver/admin | Tambahkan alur *request revision* yang masih menjaga audit trail |
| Notifikasi `wo_list` tidak difilter berdasarkan `request_by` | Popup status update berisi WO milik user lain | Filter berdasarkan peminta WO |
| `sendWoEmail()` tersedia tetapi belum dipanggil dari `submit.php` | Konfirmasi hanya muncul di overlay browser; tidak ada bukti email | Hubungkan email sukses/keputusan jika memang disyaratkan |
| Reject mewajibkan alasan, approve hanya konfirmasi | Risiko approve tanpa catatan konteks tambahan | Opsi catatan approve (opsional) untuk audit |
| Approver dengan multi-type melihat semua WO, tetapi aksi dibatasi per baris | Perlu membaca kolom Action untuk tahu haknya | Badge/guide hak akses di header filter |
| Status `Approved (Other Project)` muncul untuk NR/OLT | Peminta mungkin mengira WO belum diproses | Tambahkan tooltip penjelas di badge tracker |

---

## 8. Referensi file

- `login.php` — routing awal per role.
- `API/wo/project_type_modal.php` — pemilih tipe project A/B/C.
- `pages/wo/wo_page.php`, `pages/wo/wo_page_bc.php` — form input WO.
- `API/wo/submit.php` — pembuatan `wo_id`, insert DB, status awal.
- `pages/wo/wo_status.php` — tracking, filter, detail tracker, notifikasi peminta.
- `pages/admin_wo/admin_wo_page.php` — shell admin WO, menu, notifikasi bell, User Management gating.
- `pages/admin_wo/wo_approval.php` — daftar, filter, pivot, detail, Approve/Reject.
- `API/wo/approve_reject.php` — eksekusi keputusan + update DB.
- `backend/approval_access.php` — matriks role → project_type.
- `API/wo/notification.php` — pending approval & status update.
- `pages/admin/admin_page.php` — entry WO untuk `Super Admin`.
