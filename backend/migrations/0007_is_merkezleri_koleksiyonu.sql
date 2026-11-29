-- 0007 · "İş merkezleri" koleksiyonu (Şişli/Mecidiyeköy/Levent çevresindeki iş ve alışveriş kuleleri)
ALTER TABLE tbh_landmarks
  MODIFY collection ENUM('near','business','icon','smart') NOT NULL DEFAULT 'icon' COMMENT 'near: yakın çevre · business: iş merkezleri · icon: şehrin ikonları · smart: akıllı tercihler';
