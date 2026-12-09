-- 0021 · İstanbul rehberi: "Sanat ve semt durakları" grubunun yerleri (var olan kayıtlar korunur)
INSERT IGNORE INTO tbh_landmarks (id, art, category, collection, verified, sort) VALUES
  ('karakoy-galataport', 'ferry', 'waterfront', 'culture', 1, 100),
  ('pera-muzesi', 'boulevard', 'museum', 'culture', 1, 101),
  ('istanbul-modern', 'zorlu', 'museum', 'culture', 1, 102),
  ('arter', 'mall', 'museum', 'culture', 1, 103),
  ('arkeoloji-muzeleri', 'topkapi', 'museum', 'culture', 1, 104),
  ('kariye', 'hagia', 'mosque', 'culture', 1, 105),
  ('fener', 'cistern', 'district', 'culture', 1, 106),
  ('eyup-sultan', 'hagia', 'mosque', 'culture', 1, 107),
  ('bebek', 'ortakoy', 'waterfront', 'culture', 1, 108),
  ('kuzguncuk', 'boulevard', 'district', 'culture', 1, 109),
  ('beylerbeyi-sarayi', 'dolmabahce', 'palace', 'culture', 1, 110);
INSERT IGNORE INTO tbh_landmark_translations (landmark_id, lang, name, district, note) VALUES
  ('karakoy-galataport', 'tr', 'Karaköy ve Galataport', 'Beyoğlu', 'Kıyı yürüyüşü; Galata’dan inince rotanın deniz ucu.'),
  ('karakoy-galataport', 'en', 'Karaköy and Galataport', 'Beyoğlu', 'A waterfront walk at the sea end of the route down from Galata.'),
  ('pera-muzesi', 'tr', 'Pera Müzesi', 'Beyoğlu', 'İstiklal’e birkaç adım; resim koleksiyonu ve süreli sergiler.'),
  ('pera-muzesi', 'en', 'Pera Museum', 'Beyoğlu', 'Steps from İstiklal, with a painting collection and temporary shows.'),
  ('istanbul-modern', 'tr', 'İstanbul Modern', 'Beyoğlu', 'Karaköy kıyısında modern ve çağdaş sanat.'),
  ('istanbul-modern', 'en', 'Istanbul Modern', 'Beyoğlu', 'Modern and contemporary art on the Karaköy waterfront.'),
  ('arter', 'tr', 'Arter', 'Dolapdere', 'Çağdaş sanat sergileri ve etkinlikler.'),
  ('arter', 'en', 'Arter', 'Dolapdere', 'Contemporary art exhibitions and events.'),
  ('arkeoloji-muzeleri', 'tr', 'Arkeoloji Müzeleri', 'Fatih', 'Topkapı ile Gülhane arasında, yürüyüş yolunun üstünde.'),
  ('arkeoloji-muzeleri', 'en', 'Archaeology Museums', 'Fatih', 'Between Topkapı and Gülhane, right on the walking route.'),
  ('kariye', 'tr', 'Kariye Camii', 'Fatih', 'Bizans mozaikleri ve freskleriyle bilinen yapı.'),
  ('kariye', 'en', 'Chora (Kariye Mosque)', 'Fatih', 'Known for its Byzantine mosaics and frescoes.'),
  ('fener', 'tr', 'Fener', 'Fatih', 'Patrikhane ve Haliç’e inen yokuşlu sokaklar.'),
  ('fener', 'en', 'Fener', 'Fatih', 'The Patriarchate and steep streets down to the Golden Horn.'),
  ('eyup-sultan', 'tr', 'Eyüp Sultan Camii', 'Eyüpsultan', 'Pierre Loti’ye çıkmadan önceki durak.'),
  ('eyup-sultan', 'en', 'Eyüp Sultan Mosque', 'Eyüpsultan', 'The stop before going up to Pierre Loti.'),
  ('bebek', 'tr', 'Arnavutköy ve Bebek', 'Beşiktaş', 'Rumeli Hisarı’na uzanan sahil yürüyüşü.'),
  ('bebek', 'en', 'Arnavutköy and Bebek', 'Beşiktaş', 'The shore walk towards Rumeli Fortress.'),
  ('kuzguncuk', 'tr', 'Kuzguncuk', 'Üsküdar', 'Ahşap evler ve sakin sokaklar.'),
  ('kuzguncuk', 'en', 'Kuzguncuk', 'Üsküdar', 'Timber houses and quiet streets.'),
  ('beylerbeyi-sarayi', 'tr', 'Beylerbeyi Sarayı', 'Üsküdar', 'Köprünün ayağında, Boğaz kıyısında saray.'),
  ('beylerbeyi-sarayi', 'en', 'Beylerbeyi Palace', 'Üsküdar', 'A Bosphorus palace at the foot of the bridge.');
INSERT IGNORE INTO tbh_landmarks (id, art, category, collection, verified, sort) VALUES
  ('anadolu-kavagi', 'ferry', 'waterfront', 'culture', 1, 111),
  ('ataturk-arboretumu', 'boulevard', 'nature', 'culture', 1, 112);
INSERT IGNORE INTO tbh_landmark_translations (landmark_id, lang, name, district, note) VALUES
  ('anadolu-kavagi', 'tr', 'Anadolu Kavağı', 'Beykoz', 'Uzun Boğaz vapurunun son iskelesi.'),
  ('anadolu-kavagi', 'en', 'Anadolu Kavağı', 'Beykoz', 'The last pier of the long Bosphorus ferry.'),
  ('ataturk-arboretumu', 'tr', 'Atatürk Arboretumu', 'Sarıyer', 'Bahçeköy’de ağaç koleksiyonu ve sakin patikalar.'),
  ('ataturk-arboretumu', 'en', 'Atatürk Arboretum', 'Sarıyer', 'A tree collection and quiet paths at Bahçeköy.');

INSERT IGNORE INTO tbh_landmarks (id, art, category, collection, verified, sort) VALUES
  ('sureyya-operasi', 'boulevard', 'museum', 'culture', 1, 113);
INSERT IGNORE INTO tbh_landmark_translations (landmark_id, lang, name, district, note) VALUES
  ('sureyya-operasi', 'tr', 'Süreyya Operası', 'Kadıköy', 'Bahariye’de 1927’den kalan sahne.'),
  ('sureyya-operasi', 'en', 'Süreyya Opera House', 'Kadıköy', 'A stage on Bahariye dating from 1927.');
