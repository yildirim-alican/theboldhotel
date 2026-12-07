-- 0014 · İstanbul rehberi: panelden yeni grup açılabilsin diye koleksiyon serbest anahtar olur (mevcut değerler korunur)
ALTER TABLE tbh_landmarks MODIFY collection VARCHAR(40) NOT NULL DEFAULT 'icon' COMMENT 'Rehber grubu anahtarı (data/landmark-groups.json veya tbh_settings.landmark_groups)';
