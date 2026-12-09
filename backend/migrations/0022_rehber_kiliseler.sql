-- 0022 · İstanbul rehberi: "Sanat ve semt durakları" grubuna üç kilise (var olan kayıtlar korunur)
INSERT IGNORE INTO tbh_landmarks (id, art, category, collection, verified, sort) VALUES
  ('rum-patrikhanesi', 'hagia', 'monument', 'culture', 1, 114),
  ('demir-kilise', 'hagia', 'monument', 'culture', 1, 115),
  ('aya-irini', 'hagia', 'monument', 'culture', 1, 116);
INSERT IGNORE INTO tbh_landmark_translations (landmark_id, lang, name, district, note) VALUES
  ('rum-patrikhanesi', 'tr', 'Fener Rum Patrikhanesi', 'Fener', 'Rum Ortodoks Kilisesi’nin Fener’deki merkezi ve Aya Yorgi Kilisesi.'),
  ('rum-patrikhanesi', 'en', 'The Ecumenical Patriarchate', 'Fener', 'The Fener seat of the Orthodox Church and the Church of St. George.'),
  ('demir-kilise', 'tr', 'Demir Kilise (Sveti Stefan)', 'Fatih', 'Haliç kıyısında, dökme demir parçalarla kurulan Bulgar kilisesi.'),
  ('demir-kilise', 'en', 'Iron Church (St. Stephen)', 'Fatih', 'A Bulgarian church on the Golden Horn built from cast-iron sections.'),
  ('aya-irini', 'tr', 'Aya İrini Kilisesi', 'Fatih', 'Topkapı Sarayı’nın birinci avlusundaki erken Bizans kilisesi.'),
  ('aya-irini', 'en', 'Hagia Irene', 'Fatih', 'An early Byzantine church in the first courtyard of Topkapı Palace.');
