-- 0002: 7 oda tipi + HMS oda kodu eşlemesi + kampanya/rehber yazıları
SET NAMES utf8mb4;

ALTER TABLE tbh_rooms
  MODIFY size_m2 DECIMAL(5,1) NULL COMMENT 'Boş = otelce doğrulanmadı (sitede gösterilmez)',
  ADD COLUMN hms_code VARCHAR(40) NULL COMMENT 'HMS PMS oda tipi kodu — müsaitlik ve rezervasyon eşlemesi' AFTER route_key,
  ADD COLUMN verified TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'm², yatak, fotoğraf otelce doğrulandı mı' AFTER sort;

CREATE TABLE IF NOT EXISTS tbh_posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE COMMENT 'URL: /the-bold-hotel/<slug>/ (eski WordPress yapısı korunur)',
  kind ENUM('campaign','announcement','guide') NOT NULL DEFAULT 'campaign' COMMENT 'Kampanya (yılbaşı, balayı…), duyuru veya rehber',
  lang VARCHAR(10) NOT NULL DEFAULT 'tr',
  title VARCHAR(200) NOT NULL,
  seo_title VARCHAR(120) NOT NULL COMMENT '50–60 karakter',
  description VARCHAR(320) NOT NULL COMMENT '140–160 karakter',
  body MEDIUMTEXT NOT NULL COMMENT 'HTML; görseller <img data-media="id">',
  cover VARCHAR(120) NULL COMMENT 'tbh_media.id',
  related_route VARCHAR(60) NULL,
  related_room VARCHAR(30) NULL COMMENT 'Kampanya bir oda tipine bağlıysa (ör. balayı → jacuzzi)',
  valid_from DATE NULL COMMENT 'Kampanya başlangıcı',
  valid_to DATE NULL COMMENT 'Kampanya bitişi; geçince otomatik "sona erdi" + noindex',
  promo_code VARCHAR(60) NULL COMMENT 'Rezervasyon paneline taşınan kod (HMS rate code ile eşleşmeli)',
  terms TEXT NULL COMMENT 'Kampanya koşulları (görünür metin)',
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  merged_from JSON NULL COMMENT 'Blog göçünde birleştirilen eski yazılar',
  KEY idx_status (status, kind, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kampanyalar, duyurular ve rehber yazıları (blog)';

CREATE TABLE IF NOT EXISTS tbh_availability_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  checkin DATE NOT NULL, checkout DATE NOT NULL, adults TINYINT UNSIGNED NOT NULL, children TINYINT UNSIGNED NOT NULL,
  provider VARCHAR(20) NOT NULL, ok TINYINT(1) NOT NULL, ms INT UNSIGNED NULL, available_types TINYINT UNSIGNED NULL,
  lang VARCHAR(10) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Müsaitlik sorguları (talep analizi; kişisel veri yok)';

INSERT IGNORE INTO tbh_schema_version (version, name) VALUES (2, 'rooms_hms_posts');
