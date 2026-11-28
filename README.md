# The Bold Hotel Şişli — web sitesi ve kontrol merkezi

[![CI](https://github.com/yildirim-alican/theboldhotel/actions/workflows/ci.yml/badge.svg)](https://github.com/yildirim-alican/theboldhotel/actions/workflows/ci.yml)
[![Pages](https://github.com/yildirim-alican/theboldhotel/actions/workflows/pages.yml/badge.svg)](https://github.com/yildirim-alican/theboldhotel/actions/workflows/pages.yml)

**Canlı önizleme:** <https://yildirim-alican.github.io/theboldhotel/>
(Önizleme `noindex`tir; panel ve `/api` uçları yoktur, rezervasyon/form gönderimleri yalnızca üretimde çalışır.)

Mecidiyeköy/Şişli'deki 36 odalı butik otel için statik, çok dilli ve yapay zekâ aramalarına uyumlu bir ön yüz
ile içerik, SEO, kanal yönetimi ve talepleri yöneten bir PHP/MySQL panelinden oluşur.

| | |
|---|---|
| Ön yüz | Astro 7, Preact (yalnızca rezervasyon adası), saf CSS (katmanlı, token tabanlı) |
| Panel / API | PHP 8.2+ (Composer gerektirmez), MySQL 8 |
| Tasarım dili | "Konak": taş yüzey, mermer yeşili, tek altın vurgu · Fraunces + Instrument Sans |
| Kalite kapıları | tasarım lint, WCAG AA kontrast, SEO, hreflang, llms.txt, Lighthouse bütçesi |

## Dizin yapısı
```
frontend/   Astro sitesi: src/{layouts,templates,components,islands,motion,lib,i18n,data,styles}, scripts/ (kontroller, harita, görsel göçü)
backend/    PHP panel + API: src/, templates/, migrations/, bin/, cron/, tests/
ops/        .htaccess şablonu, deploy (rsync), Pages uyarlayıcı, Lighthouse bütçesi, Docker
docs/       Plan, tasarım/UX, marka kimliği, geliştirici notları, runbook
.github/    CI, Pages önizleme ve üretim deploy iş akışları
```

## Hızlı başlangıç
Gereksinim: Node 22+. Ön yüz için başka bir şey gerekmez (içerik `src/data/seed/` altındadır).

```bash
cd frontend
npm ci
npm run dev        # http://localhost:4321
npm run build      # derleme + tüm kalite kapıları (biri başarısızsa çıkış kodu 1)
npm run preview    # derlenmiş siteyi yerelde aç
```

Tam yığın (panel + PHP + MySQL) için Docker Desktop açıkken:

```bash
cd frontend && npm run build && cd ..
node ops/deploy/render-htaccess.mjs - frontend/dist/.htaccess --dev
docker compose up -d --build
docker compose exec php php bin/migrate.php
docker compose exec php php bin/import-seed.php /seed
docker compose exec php php bin/create-user.php you@example.test "Ad Soyad" admin   # parolayı gizli sorar
```

| Adres | Ne |
|---|---|
| http://localhost:8080 | Site (Apache, üretimdeki `.htaccess` kurallarıyla) |
| http://localhost:8080/yonetim | Panel (ilk girişte TOTP kurulumu) |
| http://localhost:8081 | phpMyAdmin |

`docker-compose.yml` içindeki parola ve token değerleri yalnızca yerel geliştirme içindir; üretimde `backend/.env.example`'dan üretilen
gerçek değerler kullanılır, depoya asla girmez.

## Komutlar (`frontend/`)
| Komut | Ne yapar |
|---|---|
| `npm run dev` / `build` / `preview` | Geliştirme / derleme + kontroller / önizleme |
| `npm run build:only` | Yalnızca `astro build` (kontrolsüz, hızlı) |
| `npm run map:build` | Konum haritasını OpenStreetMap'ten yeniden üretir (`src/data/map-geo.json`) |
| `npm run images:migrate` | Görselleri AVIF/WebP'ye işler, 301 haritası üretir |
| `npm run fetch:content` | Paneldeki içeriği çeker (CI/üretim; yoksa `seed` kullanılır) |
| `npm run check:seo` | Yalnızca SEO kontrolü |

## Mimari özeti
- Ziyaretçi her zaman derlenmiş statik HTML görür; içerik JavaScript olmadan tam görünür.
- Panel (`/yonetim`) içerik, meta, yönlendirmeler, talepler, diller, entegrasyonlar ve kanal yönetiminin tek doğruluk kaynağıdır.
- **Yayınla:** Panel → GitHub `repository_dispatch` → CI içeriği çeker → derler → kontroller → rsync ile atomik yükler → panele bildirir.
- **Çalışma zamanı PHP:** `/api/lead` (formlar), `/api/availability` (HMS/kanal yönetimi), 404 kaydı, DB yönlendirmeleri, `/api/health`.

## Yayın hatları
| İş akışı | Tetik | Amaç |
|---|---|---|
| `ci.yml` | push / PR | Derleme + kalite kapıları, PHP lint ve testler, Lighthouse |
| `pages.yml` | `main`'e push | Herkese açık **önizleme** (GitHub Pages, noindex) |
| `deploy.yml` | panel "Yayınla" / elle | **Üretim** ve staging (SSH + rsync; sunucu sırları gerekir) |

## Belgeler
| Belge | İçerik |
|---|---|
| [docs/gelistirici-notlari.md](docs/gelistirici-notlari.md) | Kurallar, mimari kararlar, kalite kapıları, sık karşılaşılan durumlar, açık konular |
| [docs/marka-kimlik-kilavuzu.md](docs/marka-kimlik-kilavuzu.md) | Logo, renk, tipografi, görsel dil, ses, hareket |
| [docs/ux-stratejisi.md](docs/ux-stratejisi.md) | Tasarım sistemi ve sayfa kurguları |
| [docs/ses-tonu.md](docs/ses-tonu.md) | Metin yazım kuralları |
| [docs/foto-cekim-brifi.md](docs/foto-cekim-brifi.md) | Fotoğraf/video çekim brifi |
| [docs/otel-dogrulama-listesi.md](docs/otel-dogrulama-listesi.md) | Otelle doğrulanması gereken bilgiler |
| [docs/hms-entegrasyon.md](docs/hms-entegrasyon.md) · [docs/runbook.md](docs/runbook.md) | Kanal yönetimi ve işletim |
| [docs/master-plan.md](docs/master-plan.md) | Ürün ve mimari ana planı |

## Katkı
Katkı kuralları (dal adları, commit biçimi, kontrol listesi) için [CONTRIBUTING.md](CONTRIBUTING.md).

## Lisans ve içerik hakları
Kaynak kod ve tüm marka varlıkları (logo, fotoğraf, metin) The Bold Hotel Şişli'ye aittir; **tüm hakları saklıdır**. Depo,
inceleme ve ön izleme amacıyla görünür kılınmıştır; izinsiz kullanım, çoğaltma veya dağıtım yapılamaz. Harita verisi ©
OpenStreetMap katkıda bulunanlar (ODbL).
