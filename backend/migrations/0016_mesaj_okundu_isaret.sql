-- Mesajlar durum adımları yerine okundu ve işaret bilgisiyle yönetilir
ALTER TABLE tbh_leads
  ADD COLUMN read_at DATETIME NULL COMMENT 'Mesajın panelde ilk açıldığı zaman' AFTER status,
  ADD COLUMN flagged TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Ekibin koyduğu işaret' AFTER read_at;
UPDATE tbh_leads SET read_at = created_at WHERE type <> 'booking_request' AND status <> 'new';
