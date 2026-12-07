-- 0010 · Güvenlik sertleştirme: TOTP sırrı artık APP_KEY ile şifreli saklanır (alan genişler),
-- aynı TOTP kodunun yeniden kullanımı (replay) engellenir.
ALTER TABLE tbh_users
  MODIFY COLUMN totp_secret VARCHAR(255) NULL COMMENT 'AES-256-GCM şifreli ("enc1:" önekli) ya da eski düz Base32; NULL ise ilk girişte kurulum zorunlu',
  ADD COLUMN totp_last_step BIGINT UNSIGNED NULL COMMENT 'Son kabul edilen 30 sn adımı (replay koruması)' AFTER totp_secret;
