-- Mesaj ve talep takibi: ekibin misafire dönüş yaptığı an.
ALTER TABLE tbh_leads
  ADD COLUMN replied_at DATETIME NULL COMMENT 'Ekip misafire dönüş yaptı' AFTER read_at;
