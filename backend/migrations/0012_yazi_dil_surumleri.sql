-- 0012 · Yazıların dil sürümleri (Türkçe yazı ↔ çevirisi), sitedeki özet ve konu alanları
ALTER TABLE tbh_posts
  ADD COLUMN translation_of INT UNSIGNED NULL COMMENT 'Çevirinin bağlı olduğu Türkçe yazı' AFTER lang,
  ADD COLUMN summary VARCHAR(600) NULL COMMENT 'Yazı başındaki kısa yanıt' AFTER description,
  ADD COLUMN cluster VARCHAR(60) NULL COMMENT 'Konu kümesi' AFTER summary,
  ADD UNIQUE KEY uq_translation (translation_of, lang),
  ADD CONSTRAINT fk_posts_translation FOREIGN KEY (translation_of) REFERENCES tbh_posts (id) ON DELETE SET NULL;
