ALTER TABLE contra_create_wo
    ADD COLUMN approved_date DATE DEFAULT NULL AFTER status_approval,
    ADD COLUMN rejected_date DATE DEFAULT NULL AFTER approved_date;
