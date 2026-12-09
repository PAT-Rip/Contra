-- ============================================================
--  Migration: Roll Back Closure + lock_date
--
--  summary_closure
--    rollback_status : 'rollback' = closure pernah di-roll back (PM / Vendor Closure)
--    rollback_remark : reason / alasan roll back yang diisi PM atau remark Add New Closure (Vendor)
--    rollback_date   : waktu (DATETIME, WIB) roll back / request Add New diklik
--    reject_date     : waktu (DATETIME, WIB) area di-reject (status '06. Rejected')
--    reject_remark   : remark / alasan reject area
--
--  detail_closure
--    lock_date       : waktu (DATETIME, WIB) baris di-unlock (Vendor Edit Existing Closure)
--
--  Catatan: kalau sebagian kolom sudah ada, lewati baris ALTER yang error
--  ("duplicate column") lalu lanjutkan baris berikutnya.
-- ============================================================

ALTER TABLE summary_closure
    ADD COLUMN rollback_status VARCHAR(20) NULL DEFAULT NULL,
    ADD COLUMN rollback_remark TEXT        NULL,
    ADD COLUMN rollback_date   DATETIME    NULL;

ALTER TABLE summary_closure
    ADD COLUMN reject_date   DATETIME NULL,
    ADD COLUMN reject_remark TEXT     NULL;

ALTER TABLE detail_closure
    ADD COLUMN lock_date DATETIME NULL;
