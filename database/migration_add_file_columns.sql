ALTER TABLE contra_create_wo
    ADD COLUMN file_abd_cmld VARCHAR(255) DEFAULT NULL AFTER remarks,
    ADD COLUMN file_boq VARCHAR(255) DEFAULT NULL AFTER file_abd_cmld,
    ADD COLUMN file_surat_government VARCHAR(255) DEFAULT NULL AFTER file_boq;
