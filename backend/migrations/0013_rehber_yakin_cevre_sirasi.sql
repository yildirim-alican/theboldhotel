-- 0013 · Sitede şablonla zorlanan sıra veriye taşındı: Trump Towers, Cevahir, Zorlu Center "yakın çevre"nin başında
UPDATE tbh_landmarks SET sort = sort + 3;
UPDATE tbh_landmarks SET sort = 0, collection = 'near' WHERE id = 'trump-towers';
UPDATE tbh_landmarks SET sort = 1 WHERE id = 'cevahir-avm';
UPDATE tbh_landmarks SET sort = 2 WHERE id = 'zorlu-center';
