-- 0009 · Kurumsal talep: sağlık turizmi, acenta ve kurumsal anlaşma tek formdan gelir (type = partner)
ALTER TABLE tbh_leads
  MODIFY COLUMN type ENUM('booking_request','medical','agent','contact','partner') NOT NULL,
  MODIFY COLUMN subtype VARCHAR(30) NULL COMMENT 'partner: medical/agency/corporate (eski agent: contract/group/corporate)';
