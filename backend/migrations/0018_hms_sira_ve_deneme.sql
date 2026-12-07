-- HMS alışverişi: bildirimlerin sırası ve artan aralıklı yeniden deneme.
ALTER TABLE tbh_leads
  ADD COLUMN hms_next_at DATETIME NULL COMMENT 'Sonraki gönderim denemesi' AFTER hms_attempts,
  ADD COLUMN hms_event_id VARCHAR(80) NULL COMMENT 'Uygulanan son karar bildirimi' AFTER hms_synced_at,
  ADD COLUMN hms_event_ts INT UNSIGNED NULL COMMENT 'Uygulanan son bildirimin zaman damgası' AFTER hms_event_id;
