-- ============================================================
--  Migration: lock status untuk Closure Detail
--  Dipakai oleh alur unlock Vendor (Closure) / Admin(Closure).
--
--  lock_status : lock      = detail terkunci (hasil submit)
--                requested = vendor meminta unlock (menunggu approval)
--                unlock    = unlock disetujui, detail boleh diedit lagi
--  lock_remark : alasan / remark permintaan unlock dari vendor
--                (+ catatan "Ditolak: ..." bila admin menolak)
--
--  Jalankan ketiga langkah di bawah. Kalau kolom sudah pernah ditambahkan
--  manual, langkah 1 boleh dilewati (errornya hanya "duplicate column"),
--  tapi langkah 2 & 3 tetap harus dijalankan supaya baris lama tidak NULL.
-- ============================================================

-- 1) Tambah kolom (lewati bila sudah ada)
ALTER TABLE detail_closure
    ADD COLUMN lock_status VARCHAR(20) NULL DEFAULT NULL,
    ADD COLUMN lock_remark TEXT NULL;

-- 2) Backfill baris lama: NULL / kosong dianggap 'lock'
UPDATE detail_closure
   SET lock_status = 'lock'
 WHERE lock_status IS NULL
    OR lock_status = '';

-- 3) Pastikan kolom selalu terisi
ALTER TABLE detail_closure
    MODIFY COLUMN lock_status VARCHAR(20) NOT NULL DEFAULT 'lock';
