-- ============================================================
--  Migration: Ubah format survey_status untuk CQT
--  Hanya 3 status: 01. Done Survey, 02. Partial Survey, 03. On Schedule
--  Status lama (Memo Released, NY Schedule, Rejected) dihapus
--  Tabel yang terpengaruh: summary_cqt, detail_survey_cqt
-- ============================================================

-- Langkah 1: Status yang dihapus → fallback ke '03. On Schedule'
UPDATE summary_cqt
SET survey_status = '03. On Schedule'
WHERE survey_status IN ('01. Memo Released', '05. NY Schedule', '06. Rejected');

UPDATE detail_survey_cqt
SET survey_status = '03. On Schedule'
WHERE survey_status IN ('01. Memo Released', '05. NY Schedule', '06. Rejected');

-- Langkah 2: Update numbering (dari bawah ke atas supaya tidak konflik)
-- '04. On Schedule' → '03. On Schedule'
UPDATE summary_cqt
SET survey_status = '03. On Schedule'
WHERE survey_status = '04. On Schedule';

UPDATE detail_survey_cqt
SET survey_status = '03. On Schedule'
WHERE survey_status = '04. On Schedule';

-- '03. Partial Survey' → '02. Partial Survey'
UPDATE summary_cqt
SET survey_status = '02. Partial Survey'
WHERE survey_status = '03. Partial Survey';

UPDATE detail_survey_cqt
SET survey_status = '02. Partial Survey'
WHERE survey_status = '03. Partial Survey';

-- '02. Done Survey' → '01. Done Survey'
UPDATE summary_cqt
SET survey_status = '01. Done Survey'
WHERE survey_status = '02. Done Survey';

UPDATE detail_survey_cqt
SET survey_status = '01. Done Survey'
WHERE survey_status = '02. Done Survey';
