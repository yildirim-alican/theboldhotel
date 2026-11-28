-- The Bold Hotel — Kontrol Merkezi şeması (MySQL 8 / MariaDB 10.6+)
-- Tüm tablolar utf8mb4 (Arapça, Farsça, CJK, emoji). Her tablo ve kritik kolon COMMENT ile
-- belgelenmiştir; phpMyAdmin'de kendi kendini açıklar. Elle değişiklik yerine yeni migration ekleyin.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tbh_schema_version (
  version INT UNSIGNED NOT NULL PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Uygulanan migration kayıtları';

-- ===== Sistem =====
CREATE TABLE IF NOT EXISTS tbh_settings (
  `key` VARCHAR(80) NOT NULL PRIMARY KEY COMMENT 'Ayar anahtarı (ör. phone, gtm_id, hms_booking_url)',
  `value` TEXT NULL COMMENT 'Değer; type=json ise JSON metni',
  `type` ENUM('string','int','float','bool','json','url','secret') NOT NULL DEFAULT 'string',
  `group` VARCHAR(40) NOT NULL DEFAULT 'general' COMMENT 'Panelde gruplama: nap, tracking, booking, seo, verification',
  label VARCHAR(160) NULL COMMENT 'Panelde görünen ad',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Site genel ayarları: NAP, GTM, HMS, doğrulama kodları (tek doğruluk kaynağı)';

CREATE TABLE IF NOT EXISTS tbh_languages (
  code VARCHAR(10) NOT NULL PRIMARY KEY COMMENT 'tr, en, de, ar, zh-hans …',
  hreflang VARCHAR(12) NOT NULL,
  name VARCHAR(40) NOT NULL COMMENT 'Dilin kendi dilindeki adı',
  dir ENUM('ltr','rtl') NOT NULL DEFAULT 'ltr',
  prefix VARCHAR(12) NOT NULL DEFAULT '' COMMENT 'URL öneki; varsayılan dil için boş',
  og_locale VARCHAR(10) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Sitede yayınlansın mı',
  indexable TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Ana dil revizyonu tamam mı (değilse noindex)',
  wave TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Yayın dalgası',
  sort SMALLINT NOT NULL DEFAULT 0,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  is_x_default TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Site dilleri ve yayın durumu';

CREATE TABLE IF NOT EXISTS tbh_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL COMMENT 'argon2id',
  role ENUM('admin','editor','seo','sales','translator') NOT NULL DEFAULT 'editor',
  translator_lang VARCHAR(10) NULL COMMENT 'Çevirmen rolü için atanan dil',
  totp_secret VARCHAR(64) NULL COMMENT 'Base32 TOTP sırrı; NULL ise ilk girişte kurulum zorunlu',
  failed_logins SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Panel kullanıcıları (2FA zorunlu)';

CREATE TABLE IF NOT EXISTS tbh_audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL COMMENT 'update, create, delete, login, publish …',
  entity VARCHAR(60) NOT NULL,
  entity_id VARCHAR(120) NULL,
  old_value JSON NULL,
  new_value JSON NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_entity (entity, entity_id), KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Denetim izi: her değişiklik eski/yeni değeriyle';

-- ===== Rotalar ve içerik =====
CREATE TABLE IF NOT EXISTS tbh_routes (
  route_key VARCHAR(60) NOT NULL PRIMARY KEY COMMENT 'home, rooms, room-standard …',
  template VARCHAR(30) NOT NULL COMMENT 'Astro şablonu: home, rooms, room, location, medical, agents, contact',
  parent_key VARCHAR(60) NULL COMMENT 'Breadcrumb ebeveyni',
  room_id VARCHAR(30) NULL,
  sort SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Site ağacı (bilgi mimarisi)';

CREATE TABLE IF NOT EXISTS tbh_route_slugs (
  route_key VARCHAR(60) NOT NULL,
  lang VARCHAR(10) NOT NULL,
  slug VARCHAR(190) NOT NULL COMMENT 'Önek hariç yol; anasayfa için boş. Değiştirirseniz eski yol için 301 ekleyin',
  PRIMARY KEY (route_key, lang),
  UNIQUE KEY uq_lang_slug (lang, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Dil bazlı yerelleştirilmiş URL sluglari (hreflang buradan üretilir)';

CREATE TABLE IF NOT EXISTS tbh_page_translations (
  route_key VARCHAR(60) NOT NULL,
  lang VARCHAR(10) NOT NULL,
  title VARCHAR(120) NOT NULL COMMENT 'Meta title: 50–60 karakter (CJK 20–32)',
  description VARCHAR(320) NOT NULL COMMENT 'Meta description: 140–160 karakter',
  h1 VARCHAR(200) NOT NULL,
  summary TEXT NULL COMMENT 'Cevap özeti (GEO): kim, ne, nerede — 2-3 cümle',
  status ENUM('draft','llm','reviewed','approved') NOT NULL DEFAULT 'approved' COMMENT 'Çeviri durumu',
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (route_key, lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sayfa meta ve özet metinleri (dil başına)';

CREATE TABLE IF NOT EXISTS tbh_rooms (
  id VARCHAR(30) NOT NULL PRIMARY KEY COMMENT 'standard, suite, jacuzzi',
  route_key VARCHAR(60) NOT NULL,
  size_m2 DECIMAL(5,1) NOT NULL,
  occupancy_min TINYINT UNSIGNED NOT NULL,
  occupancy_max TINYINT UNSIGNED NOT NULL,
  bed VARCHAR(30) NULL,
  amenities JSON NOT NULL COMMENT 'tbh_amenities.id listesi',
  images JSON NOT NULL COMMENT 'tbh_media.id listesi (ilk görsel kapak)',
  sort SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Oda tipleri';

CREATE TABLE IF NOT EXISTS tbh_room_translations (
  room_id VARCHAR(30) NOT NULL,
  lang VARCHAR(10) NOT NULL,
  name VARCHAR(120) NOT NULL,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(320) NOT NULL,
  summary TEXT NOT NULL,
  highlight VARCHAR(160) NULL,
  view VARCHAR(80) NULL,
  status ENUM('draft','llm','reviewed','approved') NOT NULL DEFAULT 'approved',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (room_id, lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Oda metinleri (dil başına)';

CREATE TABLE IF NOT EXISTS tbh_amenities (
  id VARCHAR(40) NOT NULL PRIMARY KEY,
  scope ENUM('room','hotel') NOT NULL DEFAULT 'room',
  schema_name VARCHAR(80) NOT NULL COMMENT 'schema.org amenityFeature adı',
  labels JSON NOT NULL COMMENT '{"tr":"…","en":"…"}',
  verified TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Otelce doğrulandı mı; doğrulanmayan yayınlanmaz',
  sort SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Oda ve otel olanakları';

CREATE TABLE IF NOT EXISTS tbh_places (
  id VARCHAR(60) NOT NULL PRIMARY KEY,
  type VARCHAR(40) NOT NULL COMMENT 'schema.org türü: TrainStation, ShoppingCenter, Hospital …',
  walk_min SMALLINT UNSIGNED NULL,
  drive_min SMALLINT UNSIGNED NULL,
  lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL,
  names JSON NOT NULL COMMENT '{"tr":"…","en":"…"}',
  verified TINYINT(1) NOT NULL DEFAULT 1,
  sort SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Yakındaki yerler (konum, hastaneler)';

CREATE TABLE IF NOT EXISTS tbh_faqs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pages JSON NOT NULL COMMENT 'Gösterileceği route_key listesi',
  content JSON NOT NULL COMMENT '{"tr":{"q":"…","a":"…"},"en":{…}}',
  sort SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Sık sorulan sorular (FAQPage schema)';

-- ===== Medya =====
CREATE TABLE IF NOT EXISTS tbh_media (
  id VARCHAR(120) NOT NULL PRIMARY KEY COMMENT 'Kısa kimlik; dosya adı = the-bold-hotel-sisli-<id>',
  folder VARCHAR(120) NOT NULL COMMENT '/media/<folder>/',
  legacy_file VARCHAR(190) NULL COMMENT 'Eski WordPress dosya adı (301 için)',
  focus VARCHAR(20) NOT NULL DEFAULT '50% 50%' COMMENT 'object-position odak noktası',
  featured TINYINT(1) NOT NULL DEFAULT 0,
  photographer VARCHAR(120) NULL,
  license VARCHAR(160) NULL,
  width SMALLINT UNSIGNED NULL, height SMALLINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Görsel kütüphanesi (SEO adlı kalıcı URL)';

CREATE TABLE IF NOT EXISTS tbh_media_translations (
  media_id VARCHAR(120) NOT NULL,
  lang VARCHAR(10) NOT NULL,
  alt VARCHAR(250) NOT NULL COMMENT '8–16 kelime, "resim/görsel" kelimesi yok',
  caption VARCHAR(300) NULL,
  PRIMARY KEY (media_id, lang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Görsel alt metinleri (dil başına)';

-- ===== SEO / GEO =====
CREATE TABLE IF NOT EXISTS tbh_redirects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source VARCHAR(500) NOT NULL COMMENT 'Yol veya ^regex$ (is_regex=1)',
  target VARCHAR(500) NULL COMMENT '410 için boş',
  code SMALLINT UNSIGNED NOT NULL DEFAULT 301,
  is_regex TINYINT(1) NOT NULL DEFAULT 0,
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  last_hit_at DATETIME NULL,
  note VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_source (source(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='301/410 yönlendirmeleri; build sırasında .htaccess''e derlenir';

CREATE TABLE IF NOT EXISTS tbh_not_found_log (
  path VARCHAR(500) NOT NULL,
  hits INT UNSIGNED NOT NULL DEFAULT 1,
  referrer VARCHAR(500) NULL,
  user_agent VARCHAR(255) NULL,
  first_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (path(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='404 kayıtları (panelden tek tıkla 301)';

CREATE TABLE IF NOT EXISTS tbh_seo_snippets (
  `key` VARCHAR(60) NOT NULL PRIMARY KEY COMMENT 'llms_extra_tr, robots_extra …',
  content MEDIUMTEXT NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='llms.txt ek blokları, robots ek kuralları';

CREATE TABLE IF NOT EXISTS tbh_external_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  platform VARCHAR(60) NOT NULL COMMENT 'Google Business, Booking, TripAdvisor, Yandex, Naver, Apple Maps, Wikidata …',
  url VARCHAR(500) NULL,
  nap_consistent TINYINT(1) NULL COMMENT 'Ad/adres/telefon sitedekiyle aynı mı',
  last_checked DATE NULL,
  note VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Dış profil NAP tutarlılık kontrol listesi';

CREATE TABLE IF NOT EXISTS tbh_keywords (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cluster VARCHAR(60) NOT NULL,
  lang VARCHAR(10) NOT NULL,
  query VARCHAR(250) NOT NULL,
  target_route VARCHAR(60) NULL,
  UNIQUE KEY uq_q (lang, query(190))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hedef sorgu kümeleri';

CREATE TABLE IF NOT EXISTS tbh_ai_visibility_checks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  checked_on DATE NOT NULL,
  engine VARCHAR(40) NOT NULL COMMENT 'ChatGPT, Perplexity, Gemini, AI Overviews, Copilot, Claude, Alice',
  lang VARCHAR(10) NOT NULL,
  query VARCHAR(250) NOT NULL,
  mentioned TINYINT(1) NOT NULL,
  position TINYINT UNSIGNED NULL,
  cited_url VARCHAR(500) NULL,
  note VARCHAR(255) NULL,
  KEY idx_date (checked_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='AI arama görünürlük ölçümleri';

CREATE TABLE IF NOT EXISTS tbh_gsc_metrics (
  `date` DATE NOT NULL,
  page VARCHAR(500) NOT NULL,
  query VARCHAR(250) NOT NULL DEFAULT '',
  country CHAR(3) NOT NULL DEFAULT '',
  device VARCHAR(10) NOT NULL DEFAULT '',
  clicks INT UNSIGNED NOT NULL DEFAULT 0,
  impressions INT UNSIGNED NOT NULL DEFAULT 0,
  ctr DECIMAL(6,4) NOT NULL DEFAULT 0,
  position DECIMAL(6,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (`date`, page(190), query(120), country, device)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Search Console günlük performans (cron/gsc-sync.php)';

-- ===== Ticari =====
CREATE TABLE IF NOT EXISTS tbh_leads (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('booking_request','medical','agent','contact') NOT NULL,
  subtype VARCHAR(30) NULL COMMENT 'agent: contract/group/corporate',
  lang VARCHAR(10) NOT NULL,
  name VARCHAR(160) NOT NULL,
  contact VARCHAR(160) NOT NULL COMMENT 'Telefon / WhatsApp',
  email VARCHAR(190) NULL,
  company VARCHAR(190) NULL,
  checkin DATE NULL, checkout DATE NULL,
  adults TINYINT UNSIGNED NULL, children TINYINT UNSIGNED NULL,
  room VARCHAR(30) NULL,
  partner_code VARCHAR(60) NULL,
  payload JSON NULL COMMENT 'Diğer form alanları (sağlık verisi toplanmaz)',
  page VARCHAR(300) NULL, utm VARCHAR(500) NULL,
  status ENUM('new','contacted','quoted','won','lost') NOT NULL DEFAULT 'new',
  assigned_to INT UNSIGNED NULL,
  notes TEXT NULL,
  consent_at DATETIME NOT NULL COMMENT 'KVKK onay zamanı',
  ip_hash CHAR(64) NULL COMMENT 'SHA-256(ip + salt), ham IP saklanmaz',
  anonymized_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_status (status, created_at), KEY idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Rezervasyon, sağlık turizmi, acenta ve iletişim talepleri (mini CRM)';

CREATE TABLE IF NOT EXISTS tbh_partners (
  code VARCHAR(60) NOT NULL PRIMARY KEY COMMENT 'BookingPanel partner/promo kodu',
  name VARCHAR(190) NOT NULL,
  type ENUM('agency','hospital','clinic','corporate','other') NOT NULL,
  contact VARCHAR(190) NULL,
  hms_rate_code VARCHAR(60) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Acenta, hastane, klinik ve kurumsal partnerler';

-- ===== Operasyon =====
CREATE TABLE IF NOT EXISTS tbh_build_jobs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  target ENUM('staging','production') NOT NULL,
  status ENUM('queued','running','success','failed') NOT NULL DEFAULT 'queued',
  triggered_by INT UNSIGNED NULL,
  commit_sha VARCHAR(40) NULL,
  log_url VARCHAR(500) NULL,
  message VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Yayınla butonu ile tetiklenen derlemeler';

CREATE TABLE IF NOT EXISTS tbh_rate_limits (
  bucket VARCHAR(120) NOT NULL PRIMARY KEY,
  hits INT UNSIGNED NOT NULL,
  window_start DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Form ve giriş hız sınırlama';

INSERT IGNORE INTO tbh_schema_version (version, name) VALUES (1, 'init');
