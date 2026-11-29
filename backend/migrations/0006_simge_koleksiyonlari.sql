-- 0006 · İstanbul bölümü koleksiyonları: yakın çevre / şehrin ikonları / akıllı tercihler; yeni kategoriler
ALTER TABLE tbh_landmarks
  MODIFY category ENUM('monument','palace','tower','bridge','museum','mosque','nature','shopping','district','market','waterfront','other') NOT NULL DEFAULT 'monument',
  ADD COLUMN collection ENUM('near','icon','smart') NOT NULL DEFAULT 'icon' COMMENT 'near: yakın çevre · icon: şehrin ikonları · smart: akıllı tercihler' AFTER category,
  ADD KEY idx_collection (collection, sort);
