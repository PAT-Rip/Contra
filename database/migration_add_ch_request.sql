-- file_request_ch sudah ada sebelumnya
-- ch_requested ditambahkan oleh migration ini
ALTER TABLE contra_create_wo
    ADD COLUMN ch_requested VARCHAR(10) DEFAULT NULL AFTER hp_active_hfc;
