-- 0008 · Oda başına talep üzerine eklenebilecek ek kişi sayısı (ör. Deluxe: 2 kişi, talep üzerine +1)
ALTER TABLE tbh_rooms
  ADD COLUMN occupancy_extra TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER occupancy_max;
