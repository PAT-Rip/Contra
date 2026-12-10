-- migration_closure_status_no_need.sql
-- Penyesuaian label status area pada modul Survey Closure:
--   06. Rejected  ->  06. No Need   (status 07. Rejected sudah dihapus)
--   06. No Need   ->  status baru (dibuat dari tombol No Need oleh PM (Closure))
--
-- Jalankan manual pada database live. Tidak dijalankan otomatis oleh aplikasi.

UPDATE summary_closure
   SET survey_status = '06. No Need'
 WHERE survey_status = '06. Rejected';

-- Status '06. No Need' tidak perlu diisi manual.
-- Nilai tersebut dibuat melalui API/admin/survey/reject_closure_area.php (remark wajib).
