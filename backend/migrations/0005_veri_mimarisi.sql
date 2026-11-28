-- 0005 · Veri mimarisi
-- Amaç: (1) referans bütünlüğü (yabancı anahtarlar), (2) JSON blob'larını sorgulanabilir ilişkisel tablolara çevirmek,
-- (3) dil/çeviri modelini tek kalıba oturtmak, (4) rol–izin modelini veriye taşımak, (5) oturum ve giriş denemesi izleri,
-- (6) İstanbul simge yapıları varlığı, (7) iş kuralı CHECK kısıtları ve raporlama görünümleri.
-- Mevcut veri korunur: JSON sütunları JSON_TABLE ile yeni tablolara aktarılır, ardından kaldırılır.

-- ───────────── 1) Rotalar, diller, çeviriler ─────────────
-- routes.room_id türetilmiş (rooms.route_key'den hesaplanır) olduğundan kaldırılır; döngüsel bağımlılık biter.
ALTER TABLE tbh_routes DROP COLUMN room_id;
ALTER TABLE tbh_routes
  ADD CONSTRAINT fk_routes_parent FOREIGN KEY (parent_key) REFERENCES tbh_routes (route_key) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE tbh_route_slugs
  ADD CONSTRAINT fk_slugs_route FOREIGN KEY (route_key) REFERENCES tbh_routes (route_key) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_slugs_lang FOREIGN KEY (lang) REFERENCES tbh_languages (code) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE tbh_page_translations
  ADD CONSTRAINT fk_ptr_route FOREIGN KEY (route_key) REFERENCES tbh_routes (route_key) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_ptr_lang FOREIGN KEY (lang) REFERENCES tbh_languages (code) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_ptr_user FOREIGN KEY (updated_by) REFERENCES tbh_users (id) ON DELETE SET NULL;

-- ───────────── 2) Oda tipleri ─────────────
ALTER TABLE tbh_rooms
  ADD CONSTRAINT fk_rooms_route FOREIGN KEY (route_key) REFERENCES tbh_routes (route_key) ON UPDATE CASCADE,
  ADD CONSTRAINT ck_rooms_occupancy CHECK (occupancy_min >= 1 AND occupancy_min <= occupancy_max),
  ADD CONSTRAINT ck_rooms_size CHECK (size_m2 IS NULL OR size_m2 > 0);

ALTER TABLE tbh_room_translations
  ADD CONSTRAINT fk_rtr_room FOREIGN KEY (room_id) REFERENCES tbh_rooms (id) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_rtr_lang FOREIGN KEY (lang) REFERENCES tbh_languages (code) ON DELETE CASCADE ON UPDATE CASCADE;

-- Olanak çevirileri (labels JSON → satır)
CREATE TABLE IF NOT EXISTS tbh_amenity_translations (
  amenity_id VARCHAR(40) NOT NULL,
  lang VARCHAR(10) NOT NULL,
  label VARCHAR(160) NOT NULL,
  PRIMARY KEY (amenity_id, lang),
  CONSTRAINT fk_atr_amenity FOREIGN KEY (amenity_id) REFERENCES tbh_amenities (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_atr_lang FOREIGN KEY (lang) REFERENCES tbh_languages (code) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Olanak adları (dil başına)';

INSERT IGNORE INTO tbh_amenity_translations (amenity_id, lang, label)
SELECT a.id, l.code, JSON_UNQUOTE(JSON_EXTRACT(a.labels, CONCAT('$."', l.code, '"')))
FROM tbh_amenities a JOIN tbh_languages l ON JSON_CONTAINS_PATH(a.labels, 'one', CONCAT('$."', l.code, '"'));

-- Oda ↔ olanak (rooms.amenities JSON → bağlantı tablosu)
CREATE TABLE IF NOT EXISTS tbh_room_amenities (
  room_id VARCHAR(30) NOT NULL,
  amenity_id VARCHAR(40) NOT NULL,
  sort SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (room_id, amenity_id),
  KEY idx_amenity (amenity_id),
  CONSTRAINT fk_ra_room FOREIGN KEY (room_id) REFERENCES tbh_rooms (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ra_amenity FOREIGN KEY (amenity_id) REFERENCES tbh_amenities (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Oda tipinin olanakları';

INSERT IGNORE INTO tbh_room_amenities (room_id, amenity_id, sort)
SELECT r.id, jt.aid COLLATE utf8mb4_unicode_ci, jt.ord - 1
FROM tbh_rooms r, JSON_TABLE(r.amenities, '$[*]' COLUMNS (ord FOR ORDINALITY, aid VARCHAR(40) PATH '$')) jt
WHERE EXISTS (SELECT 1 FROM tbh_amenities a WHERE a.id = jt.aid COLLATE utf8mb4_unicode_ci);

-- Medya çevirileri, oda ↔ medya
ALTER TABLE tbh_media_translations
  ADD CONSTRAINT fk_mtr_media FOREIGN KEY (media_id) REFERENCES tbh_media (id) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT fk_mtr_lang FOREIGN KEY (lang) REFERENCES tbh_languages (code) ON DELETE CASCADE ON UPDATE CASCADE;

CREATE TABLE IF NOT EXISTS tbh_room_media (
  room_id VARCHAR(30) NOT NULL,
  media_id VARCHAR(120) NOT NULL,
  sort SMALLINT NOT NULL DEFAULT 0 COMMENT '0 = kapak görseli',
  PRIMARY KEY (room_id, media_id),
  KEY idx_media (media_id),
  CONSTRAINT fk_rm_room FOREIGN KEY (room_id) REFERENCES tbh_rooms (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_rm_media FOREIGN KEY (media_id) REFERENCES tbh_media (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Oda görselleri (sıralı)';

INSERT IGNORE INTO tbh_room_media (room_id, media_id, sort)
SELECT r.id, jt.mid COLLATE utf8mb4_unicode_ci, jt.ord - 1
FROM tbh_rooms r, JSON_TABLE(r.images, '$[*]' COLUMNS (ord FOR ORDINALITY, mid VARCHAR(120) PATH '$')) jt
WHERE EXISTS (SELECT 1 FROM tbh_media m WHERE m.id = jt.mid COLLATE utf8mb4_unicode_ci);

ALTER TABLE tbh_rooms DROP COLUMN amenities, DROP COLUMN images;
ALTER TABLE tbh_amenities DROP COLUMN labels;

-- ───────────── 3) Yakındaki yerler ve SSS ─────────────
CREATE TABLE IF NOT EXISTS tbh_place_translations (
  place_id VARCHAR(60) NOT NULL,
  lang VARCHAR(10) NOT NULL,
  name VARCHAR(160) NOT NULL,
  PRIMARY KEY (place_id, lang),
  CONSTRAINT fk_plt_place FOREIGN KEY (place_id) REFERENCES tbh_places (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_plt_lang FOREIGN KEY (lang) REFERENCES tbh_languages (code) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Yer adları (dil başına)';

INSERT IGNORE INTO tbh_place_translations (place_id, lang, name)
SELECT p.id, l.code, JSON_UNQUOTE(JSON_EXTRACT(p.names, CONCAT('$."', l.code, '"')))
FROM tbh_places p JOIN tbh_languages l ON JSON_CONTAINS_PATH(p.names, 'one', CONCAT('$."', l.code, '"'));
ALTER TABLE tbh_places DROP COLUMN names,
  ADD CONSTRAINT ck_places_minutes CHECK ((walk_min IS NULL OR walk_min >= 0) AND (drive_min IS NULL OR drive_min >= 0));

CREATE TABLE IF NOT EXISTS tbh_faq_translations (
  faq_id INT UNSIGNED NOT NULL,
  lang VARCHAR(10) NOT NULL,
  question VARCHAR(300) NOT NULL,
  answer TEXT NOT NULL,
  PRIMARY KEY (faq_id, lang),
  CONSTRAINT fk_ftr_faq FOREIGN KEY (faq_id) REFERENCES tbh_faqs (id) ON DELETE CASCADE,
  CONSTRAINT fk_ftr_lang FOREIGN KEY (lang) REFERENCES tbh_languages (code) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='SSS soru/cevapları (dil başına)';

CREATE TABLE IF NOT EXISTS tbh_faq_pages (
  faq_id INT UNSIGNED NOT NULL,
  route_key VARCHAR(60) NOT NULL,
  sort SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (faq_id, route_key),
  KEY idx_route (route_key),
  CONSTRAINT fk_fp_faq FOREIGN KEY (faq_id) REFERENCES tbh_faqs (id) ON DELETE CASCADE,
  CONSTRAINT fk_fp_route FOREIGN KEY (route_key) REFERENCES tbh_routes (route_key) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='SSS hangi sayfalarda gösterilir';

INSERT IGNORE INTO tbh_faq_translations (faq_id, lang, question, answer)
SELECT f.id, l.code, JSON_UNQUOTE(JSON_EXTRACT(f.content, CONCAT('$."', l.code, '".q'))), JSON_UNQUOTE(JSON_EXTRACT(f.content, CONCAT('$."', l.code, '".a')))
FROM tbh_faqs f JOIN tbh_languages l ON JSON_CONTAINS_PATH(f.content, 'one', CONCAT('$."', l.code, '".q'));

INSERT IGNORE INTO tbh_faq_pages (faq_id, route_key, sort)
SELECT f.id, jt.rk COLLATE utf8mb4_unicode_ci, jt.ord - 1 FROM tbh_faqs f, JSON_TABLE(f.pages, '$[*]' COLUMNS (ord FOR ORDINALITY, rk VARCHAR(60) PATH '$')) jt
WHERE EXISTS (SELECT 1 FROM tbh_routes r WHERE r.route_key = jt.rk COLLATE utf8mb4_unicode_ci);

ALTER TABLE tbh_faqs DROP COLUMN pages, DROP COLUMN content;

-- ───────────── 4) Yazılar ve talepler ─────────────
ALTER TABLE tbh_posts
  ADD CONSTRAINT fk_posts_lang FOREIGN KEY (lang) REFERENCES tbh_languages (code) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_posts_route FOREIGN KEY (related_route) REFERENCES tbh_routes (route_key) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_posts_room FOREIGN KEY (related_room) REFERENCES tbh_rooms (id) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT ck_posts_validity CHECK (valid_to IS NULL OR valid_from IS NULL OR valid_to >= valid_from);

ALTER TABLE tbh_leads
  ADD CONSTRAINT fk_leads_user FOREIGN KEY (assigned_to) REFERENCES tbh_users (id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_leads_room FOREIGN KEY (room) REFERENCES tbh_rooms (id) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT ck_leads_dates CHECK (checkout IS NULL OR checkin IS NULL OR checkout > checkin);

-- ───────────── 5) Roller, izinler, kullanıcı güvenliği ─────────────
CREATE TABLE IF NOT EXISTS tbh_roles (
  role VARCHAR(20) NOT NULL PRIMARY KEY,
  label VARCHAR(60) NOT NULL,
  description VARCHAR(240) NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Sistem rolleri silinemez'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Panel rolleri';

CREATE TABLE IF NOT EXISTS tbh_role_permissions (
  role VARCHAR(20) NOT NULL,
  module VARCHAR(40) NOT NULL COMMENT 'Panel modülü; * = tüm modüller',
  PRIMARY KEY (role, module),
  CONSTRAINT fk_rp_role FOREIGN KEY (role) REFERENCES tbh_roles (role) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Rol → modül izinleri';

INSERT IGNORE INTO tbh_roles (role, label, description, is_system) VALUES
  ('admin', 'Yönetici', 'Tüm modüller, kullanıcılar ve ayarlar', 1),
  ('editor', 'Editör', 'Sayfa, oda, medya, SSS, mekân ve blog içeriği; yayınlama', 1),
  ('seo', 'SEO uzmanı', 'Meta, yönlendirme, 404, anahtar kelime ve AI görünürlüğü', 1),
  ('sales', 'Satış', 'Talepler ve iş ortakları', 1),
  ('translator', 'Çevirmen', 'Atandığı dilde sayfa, oda ve medya metinleri', 1);

INSERT IGNORE INTO tbh_role_permissions (role, module) VALUES
  ('admin', '*'),
  ('editor', 'dashboard'), ('editor', 'pages'), ('editor', 'rooms'), ('editor', 'media'), ('editor', 'faqs'), ('editor', 'places'), ('editor', 'landmarks'), ('editor', 'posts'), ('editor', 'publish'),
  ('seo', 'dashboard'), ('seo', 'pages'), ('seo', 'posts'), ('seo', 'media'), ('seo', 'redirects'), ('seo', 'notfound'), ('seo', 'seo'), ('seo', 'ai'), ('seo', 'publish'),
  ('sales', 'dashboard'), ('sales', 'leads'), ('sales', 'partners'),
  ('translator', 'dashboard'), ('translator', 'pages'), ('translator', 'rooms'), ('translator', 'media');

ALTER TABLE tbh_users
  MODIFY role VARCHAR(20) NOT NULL DEFAULT 'editor',
  ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Geçici parola ile açıldı; ilk girişte değiştirilmeli' AFTER password_hash,
  ADD COLUMN password_changed_at DATETIME NULL AFTER must_change_password,
  ADD COLUMN created_by INT UNSIGNED NULL AFTER created_at,
  ADD CONSTRAINT fk_users_role FOREIGN KEY (role) REFERENCES tbh_roles (role) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_users_creator FOREIGN KEY (created_by) REFERENCES tbh_users (id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_users_lang FOREIGN KEY (translator_lang) REFERENCES tbh_languages (code) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE tbh_audit_log
  ADD CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES tbh_users (id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS tbh_user_sessions (
  token_hash CHAR(64) NOT NULL PRIMARY KEY COMMENT 'SHA-256(oturum belirteci); ham belirteç saklanmaz',
  user_id INT UNSIGNED NOT NULL,
  ip VARCHAR(45) NULL,
  user_agent VARCHAR(250) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revoked_at DATETIME NULL,
  KEY idx_user (user_id, revoked_at),
  CONSTRAINT fk_sess_user FOREIGN KEY (user_id) REFERENCES tbh_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Panel oturumları (listele ve uzaktan sonlandır)';

CREATE TABLE IF NOT EXISTS tbh_login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NULL,
  success TINYINT(1) NOT NULL,
  reason VARCHAR(40) NULL COMMENT 'bad_password, locked, rate_limited, bad_totp, ok',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_email (email, created_at), KEY idx_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Giriş denemeleri (güvenlik izi; 180 gün saklanır)';

-- ───────────── 6) İstanbul simge yapıları ─────────────
CREATE TABLE IF NOT EXISTS tbh_landmarks (
  id VARCHAR(60) NOT NULL PRIMARY KEY COMMENT 'Kısa kimlik: ayasofya, galata-kulesi …',
  art VARCHAR(30) NOT NULL COMMENT 'Özgün illüstrasyon anahtarı (ön yüz LandmarkArt)',
  category ENUM('monument','palace','tower','bridge','museum','mosque','nature','other') NOT NULL DEFAULT 'monument',
  lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL,
  media_id VARCHAR(120) NULL COMMENT 'Gerçek fotoğraf varsa illüstrasyonun yerine geçer',
  verified TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Yazılı bilgiler doğrulandı mı; doğrulanmayan yayınlanmaz',
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort SMALLINT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_lm_media FOREIGN KEY (media_id) REFERENCES tbh_media (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ana sayfa "İstanbul simgeleri" bölümü';

CREATE TABLE IF NOT EXISTS tbh_landmark_translations (
  landmark_id VARCHAR(60) NOT NULL,
  lang VARCHAR(10) NOT NULL,
  name VARCHAR(120) NOT NULL,
  district VARCHAR(80) NULL,
  note VARCHAR(240) NULL,
  PRIMARY KEY (landmark_id, lang),
  CONSTRAINT fk_lmt_landmark FOREIGN KEY (landmark_id) REFERENCES tbh_landmarks (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_lmt_lang FOREIGN KEY (lang) REFERENCES tbh_languages (code) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Simge yapı metinleri (dil başına)';

-- ───────────── 7) Raporlama görünümleri ─────────────
CREATE OR REPLACE VIEW v_translation_coverage AS
SELECT r.route_key, l.code AS lang, COALESCE(p.status, 'missing') AS status
FROM tbh_routes r CROSS JOIN tbh_languages l
LEFT JOIN tbh_page_translations p ON p.route_key = r.route_key AND p.lang = l.code
WHERE l.active = 1;

CREATE OR REPLACE VIEW v_lead_pipeline AS
SELECT type, status, COUNT(*) AS total, MIN(created_at) AS oldest, MAX(created_at) AS newest
FROM tbh_leads WHERE anonymized_at IS NULL GROUP BY type, status;

CREATE OR REPLACE VIEW v_room_catalog AS
SELECT r.id, r.route_key, r.hms_code, r.size_m2, r.occupancy_min, r.occupancy_max, r.bed,
       (SELECT COUNT(*) FROM tbh_room_media m WHERE m.room_id = r.id) AS media_count,
       (SELECT COUNT(*) FROM tbh_room_amenities a WHERE a.room_id = r.id) AS amenity_count,
       t.name AS name_tr
FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = 'tr';
