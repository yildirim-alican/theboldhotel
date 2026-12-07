-- Rezervasyon talebi: bekliyor, kabul, ret. HMS alışverişi için izleme alanları.
UPDATE tbh_leads SET status = 'new' WHERE status IN ('contacted','quoted');
ALTER TABLE tbh_leads
  MODIFY status ENUM('new','won','lost') NOT NULL DEFAULT 'new' COMMENT 'new: bekliyor, won: kabul, lost: ret',
  ADD COLUMN hms_state ENUM('queued','sent') NULL COMMENT 'Boş: HMS kullanılmadı' AFTER flagged,
  ADD COLUMN hms_ref VARCHAR(80) NULL COMMENT 'HMS rezervasyon numarası' AFTER hms_state,
  ADD COLUMN hms_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER hms_ref,
  ADD COLUMN hms_error VARCHAR(200) NULL AFTER hms_attempts,
  ADD COLUMN hms_synced_at DATETIME NULL AFTER hms_error;
