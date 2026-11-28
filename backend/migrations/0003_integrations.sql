-- Entegrasyonlar: GTM, GA4, Meta Pixel, AdSense, Search Console, Google hesabı (OAuth), OpenSEO tipi araçlar.
-- config = herkese açık kimlikler (siteye aktarılır); secret_enc = AES-256-GCM şifreli gizli alanlar (asla dışa aktarılmaz).
CREATE TABLE IF NOT EXISTS tbh_integrations (
  provider VARCHAR(40) NOT NULL PRIMARY KEY COMMENT 'gtm, ga4, meta_pixel, adsense, search_console, google_oauth, openseo',
  status ENUM('disconnected','connected','error') NOT NULL DEFAULT 'disconnected',
  config TEXT NULL COMMENT 'JSON: herkese açık kimlikler',
  secret_enc TEXT NULL COMMENT 'base64(v1|iv|tag|ciphertext) — APP_KEY ile AES-256-GCM',
  connected_at DATETIME NULL,
  last_checked_at DATETIME NULL,
  last_error VARCHAR(255) NULL,
  updated_by INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Pazarlama ve SEO araç bağlantıları';
