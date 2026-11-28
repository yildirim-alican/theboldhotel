-- Kanal yönetimi: HMS birincil kaynak; HMS arızasında ARI önbelleği ve kanal derin linkleri (Booking.com, Expedia …).
-- Not: Kanallara yazma (push) bir channel manager / sertifikalı API gerektirir; bu şema önce "okuma + yönlendirme" içindir.

CREATE TABLE IF NOT EXISTS tbh_channels (
  code VARCHAR(30) NOT NULL PRIMARY KEY COMMENT 'hms, booking_com, expedia …',
  label VARCHAR(80) NOT NULL,
  role ENUM('primary','failover') NOT NULL DEFAULT 'failover',
  priority SMALLINT UNSIGNED NOT NULL DEFAULT 100 COMMENT 'Küçük = önce denenir',
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  manual_down TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Panelden elle "arızalı" işareti (HMS bakımda)',
  deeplink_template VARCHAR(600) NULL COMMENT 'https://… {checkin} {checkout} {adults} {children} {room} {lang}',
  webhook_secret_enc TEXT NULL COMMENT 'AES-256-GCM (Secrets) — webhook imza anahtarı',
  breaker_state ENUM('closed','open','half_open') NOT NULL DEFAULT 'closed',
  breaker_failures SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  breaker_opened_at DATETIME NULL,
  last_ok_at DATETIME NULL,
  last_error VARCHAR(255) NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Satış kanalları ve sağlık durumu (devre kesici)';

CREATE TABLE IF NOT EXISTS tbh_channel_room_map (
  channel_code VARCHAR(30) NOT NULL,
  room_id VARCHAR(30) NOT NULL,
  external_code VARCHAR(80) NOT NULL COMMENT 'Kanaldaki oda/rate kodu',
  PRIMARY KEY (channel_code, room_id),
  UNIQUE KEY uq_ext (channel_code, external_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Site oda tipi ↔ kanal oda kodu';

CREATE TABLE IF NOT EXISTS tbh_ari_inventory (
  room_id VARCHAR(30) NOT NULL,
  day DATE NOT NULL COMMENT 'Gece (konaklama günü)',
  source VARCHAR(30) NOT NULL COMMENT 'hms, hms-search, <kanal kodu>',
  available SMALLINT UNSIGNED NOT NULL,
  rate DECIMAL(10,2) NULL,
  currency CHAR(3) NULL,
  fetched_at DATETIME NOT NULL,
  PRIMARY KEY (room_id, day, source),
  KEY idx_day (day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kalıcı ARI önbelleği: HMS arızasında müsaitlik buradan sunulur (bayat işaretli)';

CREATE TABLE IF NOT EXISTS tbh_route_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idem_key CHAR(40) NOT NULL UNIQUE COMMENT 'sha1(oda|tarih|kişi|kanal|oturum)',
  channel_code VARCHAR(30) NOT NULL,
  room_id VARCHAR(30) NOT NULL,
  checkin DATE NOT NULL, checkout DATE NOT NULL, adults TINYINT UNSIGNED NOT NULL, children TINYINT UNSIGNED NOT NULL,
  mode VARCHAR(10) NOT NULL COMMENT 'live | cached',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Misafirin hangi kanala yönlendirildiği (kişisel veri yok)';

CREATE TABLE IF NOT EXISTS tbh_sync_jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(30) NOT NULL COMMENT 'ari_pull | health_probe',
  channel_code VARCHAR(30) NOT NULL,
  payload TEXT NULL,
  status ENUM('pending','running','done','failed') NOT NULL DEFAULT 'pending',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  run_after DATETIME NOT NULL,
  last_error VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL,
  KEY idx_due (status, run_after)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Senkron kuyruğu (cron worker; üstel geri çekilmeyle yeniden dener)';

CREATE TABLE IF NOT EXISTS tbh_webhook_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  channel_code VARCHAR(30) NOT NULL,
  event_id VARCHAR(80) NOT NULL,
  payload MEDIUMTEXT NOT NULL,
  status ENUM('applied','rejected') NOT NULL,
  note VARCHAR(255) NULL,
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event (channel_code, event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Kanal webhook olayları (tekrar eden olay_id yok sayılır)';

INSERT IGNORE INTO tbh_channels (code, label, role, priority, enabled) VALUES
  ('hms', 'HMS (otel sistemi)', 'primary', 10, 1),
  ('booking_com', 'Booking.com', 'failover', 20, 0),
  ('expedia', 'Expedia', 'failover', 30, 0);
