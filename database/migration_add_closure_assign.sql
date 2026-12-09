-- ============================================================
--  Migration: kolom assign untuk Survey Closure
--  Dipakai oleh tombol "Vendor" / "Tim Ticket" (akses PM (Closure))
--  pada halaman Survey Closure.
--
--  assign_by   : username user yang melakukan assign
--  assign_date : waktu (datetime) assign dilakukan
-- ============================================================

ALTER TABLE summary_closure
    ADD COLUMN assign_by   VARCHAR(100) DEFAULT NULL,
    ADD COLUMN assign_date DATETIME     DEFAULT NULL;
