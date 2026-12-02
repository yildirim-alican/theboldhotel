# Dağıtım ve işletim

## Ortamlar

yerel (Docker) → önizleme (GitHub Pages, `noindex`) → staging → üretim (onaylı ortam). `main` her zaman yayınlanabilir durumdadır.

| İş akışı | Tetik | Amaç |
|---|---|---|
| `ci.yml` | `main` ve `develop`'a push / PR | Derleme ve kalite kapıları, PHP lint ve testler, iç bağlantılar, Lighthouse |
| `pages.yml` | `main`'e push (`frontend/`, `ops/pages/` değişince) / elle | Herkese açık önizleme (`noindex`); `/api` ve panel yoktur |
| `deploy.yml` | panel "Yayınla" (`repository_dispatch`) / elle | Üretim ve staging (SSH + rsync; sunucu sırları gerekir) |

## Hosting hazırlığı (bir kez)

1. PHP 8.2+ (`pdo_mysql`, `mbstring`, `curl`, `openssl`), MySQL 8 ya da MariaDB 10.6+, cron, SSH, `mod_rewrite` ve `mod_headers`.
2. cPanel'de `theboldhotel` veritabanı ve yalnızca ona yetkili `tbh_app` kullanıcısı.
3. Dizinler: `~/tbh-backend/` (web kökü **dışında**; `.env`, `.env.example` şablonundan; token'lar `openssl rand -hex 32` ile), `~/tbh-secrets/` (Search Console JSON, `chmod 600`), `~/tbh-backups/`, `~/public_html/` (site ve `_app/index.php`).
4. `php bin/migrate.php`, `php bin/import-seed.php`, `php bin/create-user.php <email> "<Ad>" admin`.
5. Cron: `15 4 * * * php ~/tbh-backend/cron/daily.php >> ~/tbh-backups/cron.log 2>&1`
6. IndexNow: `INDEXNOW_KEY` ve `frontend/public/<KEY>.txt` aynı değerde olmalı.
7. Search Console: domain DNS TXT kaydı; Search Console API ve service account (GSC'de "Tam" kullanıcı).
8. GitHub: Secrets `EXPORT_TOKEN`, `BUILD_CALLBACK_TOKEN`, `DEPLOY_SSH_KEY`; Variables `PANEL_URL`, `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_DIR`; Environments `staging` ve `production` (production için onay şartı önerilir).
9. Imunify360 / Cloudflare: doğrulanmış arama ve AI botları izinli; Cloudflare'de Bot Fight Mode kapalı, "AI Crawlers" izinli.

## E-posta (talep bildirimleri)

Her form talebi veritabanına yazılır ve `LEAD_NOTIFY_TO` adresine (varsayılan `info@theboldhotel.com`) e-posta olarak iletilir; gönderen `MAIL_FROM`, yanıt adresi talep sahibinin e-postasıdır. E-posta gönderimi başarısız olsa bile talep kaybolmaz; hata sunucu günlüğüne yazılır.

1. cPanel → Email Accounts: `info@theboldhotel.com` posta kutusunu açın. **Connect Devices** sayfasındaki sunucu adı ve portları not edin.
2. `~/tbh-backend/.env` içinde `MAIL_TRANSPORT=smtp`, `SMTP_HOST`, `SMTP_PORT` (465 + `SMTP_SECURE=ssl` ya da 587 + `tls`), `SMTP_USER=info@theboldhotel.com` ve `SMTP_PASS` değerlerini girin (şablon: `backend/.env.example`). Hosting SMTP'yi kapatıyorsa `MAIL_TRANSPORT=mail` kullanılır.
3. Sınama: `php bin/test-mail.php` (alıcı vermezseniz `LEAD_NOTIFY_TO`'ya gider). Ardından sitede bir test talebi gönderip kutuyu ve spam klasörünü kontrol edin.
4. Ulaşabilirlik için alan adı DNS'inde SPF (`v=spf1 include:<hosting> ~all`), DKIM (cPanel → Email Deliverability'den etkinleştirilir) ve DMARC (`_dmarc` TXT, başlangıçta `p=none`) kayıtları olmalıdır.
5. Yerelde Docker kullanırken giden iletiler `mailpit`'e düşer: <http://localhost:8025>.

## Canlıya alma sırası (sunucu)

Kod `main`'e girdiğinde üretimde elle yapılacaklar; sırayla ve her adımdan sonra kontrol edilerek.

1. **Yedek:** `~/tbh-backups/` içine veritabanı dökümü (`mysqldump`) ve mevcut `public_html` arşivi.
2. **Backend dosyaları:** `~/tbh-backend/` altına yeni sürümü yükleyin (`.env` değişmez; yeni anahtarlar için `backend/.env.example`'a bakın).
3. **Migration:** `php bin/migrate.php` (0009 kurumsal talep tipi, 0010 güvenlik sertleştirme). Hata varsa durun, yedekten dönün.
4. **Seed ve yönlendirmeler:** `php bin/import-seed.php` (kurumsal tek sayfa; eski sağlık turizmi ve acenta adresleri `/kurumsal/` ve `/en/corporate/` adreslerine 301 olur).
5. **E-posta:** `.env` içinde `MAIL_TRANSPORT=smtp`, `SMTP_*` ve `LEAD_NOTIFY_TO=info@theboldhotel.com`; sınama: `php bin/test-mail.php`. DNS'te SPF, DKIM, DMARC.
6. **Yayınla:** panelden "Canlıya yayınla"; CI yeşil olunca duman testi (`/`, `/en/`, `/kurumsal/`, `/en/corporate/`, `/odalar/`, bir oda sayfası, `/llms.txt`, `/sitemap-index.xml`).
7. **301 kontrolü:** `curl -I https://www.theboldhotel.com/kurumsal/saglik-turizmi/` ve `.../kurumsal/acentalar/` → `301` ve `Location: /kurumsal/`.
8. **Panel:** `/admin` açılıyor, eski `/yonetim` `/admin`'e yönleniyor; test talebi gönderilip `/admin/talepler` içinde görünüyor ve e-posta geliyor.
9. **Search Console:** eski sayfa adreslerini kaldırma isteği vermeyin (301 yeterli); site haritasını yeniden gönderin.

## Yayına çıkış ölçütleri

- **Derleme ve SEO:** uyarısız derleme; title 50–60, description 140–160 karakter; tek H1; canonical; `og:image`; alt metin; hreflang %100 karşılıklı; llms geçerli.
- **Performans ve erişilebilirlik:** Lighthouse (mobil) performans ≥ 0.9, diğerleri ≥ 0.95; LCP ≤ 2.5 sn; CLS ≤ 0.05 (CI'da bugün performans, LCP ve TBT uyarıdır); axe'te kritik hata 0; pinch-zoom çalışır; klavye ve ekran okuyucu testi.
- **Şema:** Rich Results Test'te Hotel, FAQ ve Breadcrumb hatasız.
- **Bağlantılar:** 0 kırık iç bağlantı; eski URL envanterinin tamamı 200/301/410; sitemap saf XML.
- **Rezervasyon:** tarih, kişi, dil ve kampanya kodu HMS'ye doğru taşınıyor; HMS yokken talep modu panelde kayıt oluşturup e-posta gönderiyor.
- **Panel:** başlık değişikliği → Yayınla → CI yeşil → canlı HTML güncel; 2FA zorunlu; yedekten geri yükleme denenmiş.
- **Olgu:** sayfalardaki her bilgi [otel-bilgileri.md](otel-bilgileri.md) ile birebir.

## Lansman

**T-7:** tüm eski URL'ler 200/301 karşılığına sahip (panel → Yönlendirmeler) · otel doğrulama listesi işlenmiş · HMS bağlı ya da talep modu onaylı · check-in/out, olanaklar ve hastane mesafeleri panele girilmiş · GTM yedeği ve GA4 olay doğrulaması · staging'de Lighthouse, axe, klavye ve ekran okuyucu testi · AI görünürlük başlangıç ölçümü.

**T-0:** eski WordPress'in tam yedeği alınır ve `old.` alt alan adına taşınır (`noindex`, 90 gün saklanır) → panel **Canlıya yayınla** → duman testi (`/`, `/en/`, 3 oda sayfası, formlar, `/llms.txt`, `/robots.txt`, `/sitemap-index.xml`, örnek 301'ler) → Search Console ve Bing'e sitemap, kritik 20 URL için dizine ekleme isteği.

**Sonrası:** T+1 ile T+14 arası günlük 404, Search Console kapsamı ve Core Web Vitals kontrolü; T+30 karşılaştırmalı rapor. Her büyük sürümde (lansman, yeni dil dalgası) kısa bir geriye dönük değerlendirme yapılır ve çıkan ders ilgili belgeye işlenir.

## Geri alma

Actions artifact'taki önceki `dist-*.tgz` yeniden yüklenir; sunucuda `~/tbh/releases/` son 5 sürümü tutar.

## Bakım takvimi

- **Günlük (cron):** Search Console senkronu, veritabanı yedeği, eski kayıtların temizliği.
- **Aylık:** blog ve rehber güncellemesi, yorum yanıtları, AI görünürlük raporu, Core Web Vitals ve bağlantı raporu.
- **Üç ayda bir:** çevre taraması, içerik tazeleme, bağımlılık güncellemeleri.
