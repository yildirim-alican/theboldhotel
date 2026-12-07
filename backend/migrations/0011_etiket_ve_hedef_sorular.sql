-- 0011 · Yazı etiketleri; arama ve yapay zekâ hedef sorularının tamamlanması
ALTER TABLE tbh_posts
  ADD COLUMN tags VARCHAR(300) NULL AFTER description;

UPDATE tbh_keywords SET target_route = 'corporate' WHERE target_route IN ('medical', 'agents');

INSERT IGNORE INTO tbh_keywords (cluster, lang, query, target_route) VALUES
  ('bolge', 'tr', 'Mecidiyeköy''de metroya yakın otel önerir misin?', 'location'),
  ('bolge', 'en', 'Where to stay near Mecidiyekoy metro station in Istanbul?', 'location'),
  ('konum', 'tr', 'Şişli''de Cevahir AVM''ye yürüme mesafesinde hangi oteller var?', 'location'),
  ('oda', 'tr', 'Mecidiyeköy''de odada jakuzisi olan otel var mı?', 'room-jacuzzi'),
  ('oda', 'en', 'Hotel in Sisli with a jacuzzi in the room', 'room-jacuzzi'),
  ('oda', 'tr', 'Şişli''de üç ayrı yataklı oda sunan otel', 'rooms'),
  ('oda', 'en', 'Triple room with three separate beds in Sisli Istanbul', 'rooms'),
  ('ulasim', 'tr', 'Mecidiyeköy''de ücretsiz kapalı otoparkı olan otel', 'location'),
  ('ulasim', 'en', 'Istanbul Sisli hotel with free indoor parking', 'location'),
  ('ulasim', 'en', 'Sisli hotel with airport transfer service', 'location'),
  ('b2b', 'tr', 'Şişli''de kurumsal konaklama anlaşması yapan otel', 'corporate'),
  ('b2b', 'en', 'Corporate accommodation in Sisli business district', 'corporate'),
  ('marka', 'tr', 'The Bold Hotel Şişli nerede ve nasıl rezervasyon yapılır?', 'contact'),
  ('marka', 'en', 'The Bold Hotel Sisli location and how to book', 'contact');
