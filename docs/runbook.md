# Kurulum ve Go-Live Runbook

## 1. Hosting hazırlığı (bir kez)
1. **Gereksinimleri doğrula:** PHP ≥ 8.2 (pdo_mysql, mbstring, curl, openssl), MySQL 8 / MariaDB 10.6+, phpMyAdmin, cron, SSH, AutoSSL, mod_rewrite + mod_headers.
2. **Veritabanını hazırla:** cPanel → MySQL Databases: `theboldhotel` veritabanı ve yalnızca bu DB'ye yetkili `tbh_app` kullanıcısı.
3. **Dizin yapısını kur (SSH):**
   ```
   ~/tbh-backend/      ← backend/ (web kökü DIŞINDA)
   ~/tbh-backend/.env  ← .env.example'dan; token'lar `openssl rand -hex 32`
   ~/tbh-secrets/      ← GSC service account JSON (chmod 600)
   ~/tbh-backups/
   ~/public_html/      ← derlenmiş site + _app/index.php
   ```
4. **Veritabanını doldur ve kullanıcı aç:** `php ~/tbh-backend/bin/migrate.php`, ardından `php ~/tbh-backend/bin/import-seed.php` (seed klasörünü yükleyip yolunu verin), son olarak `php ~/tbh-backend/bin/create-user.php <email> "<Ad>" admin`.
5. **Cron:** `15 4 * * * php ~/tbh-backend/cron/daily.php >> ~/tbh-backups/cron.log 2>&1`
6. **IndexNow:** `INDEXNOW_KEY` değerini üretin ve `public_html/<KEY>.txt` dosyasına aynı değeri yazın (deploy'da korunması için `frontend/public/`'e ekleyin).
7. **Google Search Console (GSC):**
   1. Domain mülkünü DNS TXT kaydıyla doğrulayın.
   2. Google Cloud'da Search Console API'yi açın ve bir service account oluşturun.
   3. Service account e-postasını GSC'ye "Tam" kullanıcı olarak ekleyin.
   4. Anahtar JSON'unu `~/tbh-secrets/` altına koyun.
8. **GitHub:**
   - **Secrets:** `EXPORT_TOKEN`, `BUILD_CALLBACK_TOKEN`, `DEPLOY_SSH_KEY`
   - **Vars:** `PANEL_URL`, `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_DIR`
   - **Environments:** `staging` ve `production` (production için onay şartı önerilir)
9. **Imunify360 / Cloudflare:** Doğrulanmış arama ve AI botlarını beyaz listeye alın. Cloudflare kullanılıyorsa Bot Fight Mode'u kapatın ve "AI Crawlers" ayarını izinli tutun.

## 2. Lansman öncesi (T-7)
- [ ] `npm run crawl:legacy` ile tüm eski URL'leri `legacy/inventory.json`'a çıkarın. Trafik alan her URL için 200 veya 301 karşılığı olmalı (panel → Yönlendirmeler).
- [x] Blog göçü: 7 kanonik yazı ve 26 adet 301 yönlendirmesi; `/blog/`, `/galeri/` ve `/politikalar/` hazır. 63/63 eski URL çözülüyor (`docs/legacy-audit.md`).
- [ ] Blog yazılarının editör okuması; otelden `docs/otel-dogrulama-listesi.md` doldurulup cevapların işlenmesi (çıkarılan 26 iddia + eksik bilgiler).
- [ ] GTM'deki Google Ads etiketinin (`AW-11230636686`) kullanımda olup olmadığını kontrol edin; CSP buna izin veriyor.
- [ ] Otelden doğrulayın, sonra panel → Ayarlar ve phpMyAdmin'den girin:
  - check-in/out saatleri, fiyat aralığı
  - Wi-Fi / klima / TV / kasa olanakları (`tbh_amenities.verified`)
  - sağlık turizmi için hastane listesi ve mesafeler (`tbh_places`, type=Hospital)
- [ ] HMS entegrasyonu: `docs/hms-entegrasyon.md` listesi HMS firmasından alınıp `.env` ve panel → Odalar → HMS oda kodu doldurulmalı (o zamana kadar rezervasyon talep modunda çalışır).
- [ ] GTM container'ını dışa aktarıp yedekleyin. GA4 olaylarını Preview ile doğrulayın: `click_call`, `click_whatsapp`, `booking_panel_open`, `begin_booking`, `generate_lead`, `language_switch`, `map_load`, `faq_open`.
- [ ] Staging'de Lighthouse, axe ve klavye/ekran okuyucu testleri.
- [ ] AI görünürlük başlangıç ölçümü: panel → AI görünürlüğü.

## 3. Lansman (T-0)
1. WordPress'in tam yedeğini alın (dosyalar + DB). WP'yi `old.` alt alan adına taşıyıp `noindex` yapın ve 90 gün saklayın.
2. Panel → Yayınla → **Canlıya yayınla**.
3. Duman testi: `/`, `/en/`, 3 oda sayfası, formlar (`/api/lead`), `/llms.txt`, `/robots.txt`, `/sitemap-index.xml`, örnek 301'ler.
4. GSC ve Bing'de sitemap'leri gönderin. Kritik 20 URL için "Dizine eklenmesini iste".

## 4. Sonrası
- **T+1 → T+14:** Her gün 404 (panel), GSC kapsam raporu ve CWV takibi.
- **T+30:** Karşılaştırmalı trafik/sıralama raporu.
- **Rollback:** GitHub Actions artifact'ındaki önceki `dist-*.tgz` arşivini yeniden yükleyin. Sunucuda `~/tbh/releases/` altında son 5 sürüm durur.
