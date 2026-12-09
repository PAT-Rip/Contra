-- Run this migration when DB is accessible
ALTER TABLE contra_create_wo
    ADD COLUMN status_approval VARCHAR(50) NOT NULL DEFAULT 'Waiting for Approval'
    AFTER input_date;
