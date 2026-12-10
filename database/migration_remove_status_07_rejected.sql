-- migration_remove_status_07_rejected.sql
-- Status '07. Rejected' pada modul Survey Closure dihapus.
-- Area yang sebelumnya berstatus Rejected dipindahkan ke '06. No Need'.
-- Kolom reject_date / reject_remark tidak diubah, sehingga remark & tanggal lama
-- tetap tampil pada tombol (i) di kolom Assign.
--
-- Jalankan manual pada database live. Tidak dijalankan otomatis oleh aplikasi.
-- (Sebelum dijalankan, API tetap membaca label lama sebagai '06. No Need'.)

UPDATE summary_closure
   SET survey_status = '06. No Need'
 WHERE survey_status IN ('07. Rejected', '06. Rejected');
