# The Bold Hotel Şişli — web sitesi ve kontrol merkezi

[![CI](https://github.com/yildirim-alican/theboldhotel/actions/workflows/ci.yml/badge.svg)](https://github.com/yildirim-alican/theboldhotel/actions/workflows/ci.yml)
[![Pages](https://github.com/yildirim-alican/theboldhotel/actions/workflows/pages.yml/badge.svg)](https://github.com/yildirim-alican/theboldhotel/actions/workflows/pages.yml)

**Canlı önizleme:** <https://yildirim-alican.github.io/theboldhotel/> (`noindex`; panel ve `/api` uçları yoktur, form ve rezervasyon çağrıları yalnızca üretimde çalışır.)

Mecidiyeköy/Şişli'deki 36 odalı otel için statik, çok dilli (TR + EN) ve yapay zekâ aramalarına uyumlu bir ön yüz ile içerik, SEO, kanal yönetimi ve talepleri yöneten PHP/MySQL paneli. **Bu dosya projenin tek belgesidir**: yönetim çerçevesi, yaşam döngüsü, mühendislik ve içerik kuralları, işletim ve karar kaydı burada. Ayrı tutulan tek belge otelle doğrulanacak bilgilerin canlı listesidir ([docs/otel-dogrulama-listesi.md](docs/otel-dogrulama-listesi.md)).

| | |
|---|---|
| Ön yüz | Astro 7, Preact (yalnızca rezervasyon adası), saf CSS (katmanlı, token tabanlı) |
| Panel / API | PHP 8.2+ (Composer yok), MySQL 8 |
| Tasarım dili | "Konak": taş yüzey, mermer yeşili, tek altın vurgu · Fraunces + Instrument Sans |
| Kalite kapıları | tasarım lint, WCAG AA kontrast, SEO, hreflang, llms.txt, Lighthouse bütçesi |

## İçindekiler
1. [Proje yönetimi çerçevesi (PMBOK / PMLC)](#1-proje-yönetimi-çerçevesi-pmbok--pmlc)
2. [Yazılım yaşam döngüsü (SDLC)](#2-yazılım-yaşam-döngüsü-sdlc)
3. [Hızlı başlangıç ve mimari](#3-hızlı-başlangıç-ve-mimari)
4. [Mühendislik kuralları](#4-mühendislik-kuralları)
5. [Marka ve tasarım](#5-marka-ve-tasarım)
6. [İçerik, blog ve GEO/AEO](#6-içerik-blog-ve-geoaeo)
7. [Medya hattı](#7-medya-hattı)
8. [Entegrasyonlar: HMS, kanal yönetimi, ölçüm](#8-entegrasyonlar-hms-kanal-yönetimi-ölçüm)
9. [İşletim: yayın, go-live, geri alma](#9-i̇şletim-yayın-go-live-geri-alma)
10. [Risk kaydı, karar kaydı ve açık işler](#10-risk-kaydı-karar-kaydı-ve-açık-işler)
11. [Katkı kuralları ve belge politikası](#11-katkı-kuralları-ve-belge-politikası)

---

## 1. Proje yönetimi çerçevesi (PMBOK / PMLC)

Proje, PMBOK süreç gruplarına (başlatma, planlama, yürütme, izleme ve kontrol, kapanış) ve proje yaşam döngüsüne (PMLC) göre yönetilir. Aşağıdaki tablolar bu gruplar için gerekli en az belge setinin yerini tutar.

### 1.1 Başlatma: amaç, hedefler, paydaşlar
**Amaç:** Eski WordPress sitesini sıralama kaybı olmadan, hızlı, erişilebilir, çok dilli ve doğrudan rezervasyona yönelik bir siteye taşımak; içeriği panelden yönetilebilir kılmak.

**Ölçülebilir hedefler (12 ay):**
1. Göçten sonra 30 gün içinde organik tıklama, önceki 28 günün en az %95'i.
2. "Şişli otel", "Mecidiyeköy otel", "Şişli jakuzili otel" sorgularında ilk 3; Google yerel sonuçlarında ilk 3.
3. 40 sorguluk set için yapay zekâ aramalarında otelin anılma oranı en az %40 (başlangıç değeri lansman öncesinde ölçülür).
4. Yabancı dil sayfalarından gelen organik oturum, 6. ayda toplamın en az %35'i.
5. Doğrudan rezervasyon ve talep payında +%30.
6. Tüm şablonlarda Core Web Vitals "İyi"; Lighthouse dört kategoride en az 95; WCAG 2.2 AA.

| Rol | Sorumluluk (R: yürütür · A: onaylar · C: danışılır) |
|---|---|
| Otel yönetimi | Bilgi doğrulama (A), marka ve içerik onayı (A), erişimler ve HMS (C) |
| Proje sahibi / geliştirici (depo sahibi `yildirim-alican`) | Kapsam, mimari, kod, yayın (R/A) |
| İçerik ekibi (baş editör, marka sesi, pazarlama, SEO, yerel rehber, doğrulama) | Blog ve sayfa metinleri (R); doğrulama sorumlusu olgu denetimi (A) |
| HMS / kanal yöneticisi firması | API, rezervasyon motoru, dönüşüm takibi (R) |
| Hosting sağlayıcısı | SSH, cron, e-posta, bot korumaları (R) |
| Çeviri revizörleri | Diğer diller için ana dil gözden geçirmesi (R) |

### 1.2 Planlama: kapsam, iş kırılımı, takvim
**Kapsam içi:** statik ön yüz (TR + EN; diğer diller onaylı akışla), panel (`/admin`), rezervasyon ve talep akışı, blog (rehber, duyuru, kampanya), SEO/GEO altyapısı, medya hattı, CI/CD, yönlendirme göçü, ölçümleme.
**Kapsam dışı:** ücretli reklam yönetimi, kanallara fiyat/stok yazma (sertifikalı channel manager gerekir), tıbbi hizmet iddiası.

| İş paketi (WBS) | Çıktı | Durum |
|---|---|---|
| WP1 Envanter ve göç | Eski URL envanteri (`legacy/inventory.json`, 64 URL) ve blog göçü yapıldı; 200/301/410 çözümlemesinin tamamı lansman öncesi `crawl:legacy` ve `curl -I` ile yeniden doğrulanacak | Doğrulama bekliyor |
| WP2 Marka ve tasarım sistemi | Token'lar, tipografi, bileşenler, ses tonu | Tamam |
| WP3 Ön yüz | Anasayfa, oda listesi + 7 oda, konum, galeri, kurumsal, sağlık turizmi, acentalar, iletişim, blog | Tamam |
| WP4 Panel ve API | Giriş + TOTP, içerik, oda, SSS, yer, medya, yönlendirme, talepler, dışa aktarım, yayınla | Tamam |
| WP5 SEO / GEO | JSON-LD, hreflang, sitemap, llms.txt, blogda Kısaca ve SSS, speakable | Tamam |
| WP6 Rezervasyon ve HMS | Müsaitlik uç noktası, talep modu, kanal yönetimi (HMS arıza davranışı) | HMS API belgesi bekliyor |
| WP7 İçerik | 52 TR + 52 EN blog yazısı; sayfa metinleri | Süren (aylık döngü) |
| WP8 Kalite ve lansman | Kapılar, go-live listesi, GSC/Bing, izleme | Otel doğrulamaları bekliyor |
| WP9 Diller | Dalga 1 (de, ru, ar), dalga 2, dalga 3 | Planlı; native revizyonsuz indekslenmez |

**Bağımlılıklar (otelden / hosting'den temin):** HMS API belgesi ve rezervasyon motoru adresi; GTM, GA4, Search Console, Google İşletme Profili, domain DNS erişimi; vektör logo; yeni fotoğraf çekimi; KVKK aydınlatma metinleri; çeviri revizörleri. Soru listesi: [docs/otel-dogrulama-listesi.md](docs/otel-dogrulama-listesi.md).

### 1.3 Yürütme, izleme ve kontrol
- **Kalite yönetimi:** Her değişiklik `npm run build` kapılarından geçer (bkz. 4.3); kapı geçmeden `main`'e girmez.
- **Değişiklik kontrolü:** Kapsam, mimari, marka veya olgu değişikliği önce bir issue (değişiklik talebi) olur; kabul kriteri yazılır; PR bu issue'ya bağlanır. Olgu değişikliği otel onayı olmadan yapılmaz.
- **Kapsam doğrulaması:** 1.5'teki kabul listesi.
- **İletişim:** Karar ve gerekçe issue/PR'da tutulur; sohbet kararı kayda geçmedikçe karar sayılmaz.
- **İzleme:** Search Console (kapsam, sorgular), CWV, 404 günlüğü, AI görünürlük ölçümü (4., 8., 12. hafta), müsaitlik günlüğü (`tbh_availability_log`).

### 1.4 Kapanış (lansman ve sonrası)
Lansman: eski WordPress `old.` alt alan adına taşınıp `noindex` yapılır, 90 gün saklanır. Lansman sonrası: T+1–T+14 günlük 404/GSC/CWV; T+30 karşılaştırmalı rapor. Her büyük sürümde (lansman, yeni dil dalgası) kısa bir geriye dönük değerlendirme yapılır; çıkan ders bu belgenin ilgili bölümüne işlenir, yeni belge açılmaz.

### 1.5 Kabul kriterleri (yayına çıkış)
- **Build ve SEO:** uyarısız derleme; title 50–60, description 140–160 karakter; tek H1; canonical; `og:image`; alt metin; hreflang %100 karşılıklı; llms geçerli.
- **Performans ve erişilebilirlik:** Lighthouse (mobil) ≥ 0.9 performans, ≥ 0.95 diğerleri; LCP ≤ 2.5 sn; CLS ≤ 0.05 (CI'da bugün performans/LCP/TBT uyarı, diğerleri hata; bkz. 4.3); axe'te kritik hata 0; pinch-zoom çalışır; klavye ve ekran okuyucu testi.
- **Şema:** Rich Results Test'te Hotel, FAQ, Breadcrumb hatasız.
- **Bağlantılar:** 0 kırık iç bağlantı; eski URL envanterinin tamamı 200/301/410; sitemap saf XML.
- **Rezervasyon:** tarih, kişi, dil ve kampanya kodu HMS'ye doğru taşınıyor; HMS yokken talep modu panelde kayıt oluşturup e-posta gönderiyor.
- **Panel:** başlık değişikliği → Yayınla → CI yeşil → canlı HTML güncel; 2FA zorunlu; yedekten geri yükleme provası yapılmış.
- **Olgu:** sayfalardaki her olgu doğrulanmış listedeki (6.2) bilgiyle birebir.

---

## 2. Yazılım yaşam döngüsü (SDLC)

Döngü kısa ve yinelemelidir; her tur küçük commit'lerle `main`'e akar, `main` her zaman derlenebilir ve yayınlanabilir kalır.

| Aşama | Ne yapılır | Çıktı / kanıt | Kapı |
|---|---|---|---|
| 1. Gereksinim | İhtiyaç issue olarak yazılır; kabul kriteri ve etkilenen olgular belirtilir | Issue (değişiklik talebi) | Olgu varsa otel onayı |
| 2. Tasarım | Token'lar, bileşen ve şablon kararı; veri modeli (`seed/`, panel şeması) | PR açıklaması; bu belgenin ilgili bölümü | Marka ve ses tonu kuralları (5, 6) |
| 3. Geliştirme | Tek dal (`main`), küçük commit'ler | Commit'ler (Conventional Commits) | `check-design` |
| 4. Test | Derleme kapıları, PHP lint ve testler, Lighthouse, görsel kontrol (375/768/1280 px, TR + EN, JS kapalı) | CI sonucu | Tüm kapılar yeşil |
| 5. Dağıtım | `main` → önizleme (Pages); panel "Yayınla" → üretim (rsync, atomik) | `deploy.yml` günlüğü, önceki `dist` arşivi | Onaylı ortam (production) |
| 6. Bakım | İzleme, aylık içerik, üç aylık çevre güncellemesi, bağımlılık güncellemeleri | Search Console, 404 günlüğü | Geri alma hazır |

**Tanım "bitti" (DoD):** kapılar yeşil · olgular doğrulanmış listeyle uyumlu · TR ve EN birlikte · metin ses tonuna uygun · yeni karar bu belgeye işlenmiş · sır yok.

---

## 3. Hızlı başlangıç ve mimari

```
frontend/   Astro sitesi: src/{layouts,templates,components,islands,motion,lib,i18n,data,styles}, scripts/ (kontroller, harita, medya)
backend/    PHP panel + API: src/, templates/, migrations/, bin/, cron/, tests/
ops/        .htaccess şablonu, deploy (rsync), Pages uyarlayıcı, Lighthouse bütçesi, Docker
.github/    CI, Pages önizleme, üretim deploy ve PR/issue şablonları
docs/       Yalnızca otel-dogrulama-listesi.md (canlı doğrulama listesi)
```

Gereksinim: Node 22+. Ön yüz için başka bir şey gerekmez (içerik `frontend/src/data/seed/`).

```bash
cd frontend
npm ci
npm run dev        # http://localhost:4321
npm run build      # derleme + tüm kalite kapıları (biri düşerse çıkış kodu 1)
npm run preview
```

| Komut (`frontend/`) | Ne yapar |
|---|---|
| `npm run build:only` | Yalnızca `astro build` (kapısız) |
| `npm run check:seo` | Yalnızca SEO kontrolü |
| `npm run map:build` | Konum haritasını OpenStreetMap'ten üretir (`src/data/map-geo.json`) |
| `npm run media:build` / `media:rebuild` | Medya varyantlarını üretir (bkz. 7) |
| `npm run fetch:content` | Paneldeki içeriği çeker (CI/üretim; yoksa `seed` kullanılır) |
| `npm run crawl:legacy` | Eski site URL envanteri (`legacy/`, depoya girmez) |

Tam yığın (panel + PHP + MySQL), Docker Desktop açıkken:

```bash
cd frontend && npm run build && cd ..
node ops/deploy/render-htaccess.mjs - frontend/dist/.htaccess --dev
docker compose up -d --build
docker compose exec php php bin/migrate.php
docker compose exec php php bin/import-seed.php /seed
docker compose exec php php bin/create-user.php you@example.test "Ad Soyad" admin
```
Site `http://localhost:8080`, panel `/admin` (ilk girişte TOTP), phpMyAdmin `:8081`. `docker-compose.yml` değerleri yalnızca yereldir; üretim değerleri `backend/.env.example`'dan üretilir ve depoya girmez.

**Mimari özeti**
- Ziyaretçi derlenmiş statik HTML görür; JavaScript kapalıyken içerik tam görünür.
- Panel içerik, meta, yönlendirme, talep, dil, entegrasyon ve kanal yönetiminin tek doğruluk kaynağıdır.
- **Yayınla:** Panel → GitHub `repository_dispatch` → CI içeriği çeker → derler → kapılar → rsync ile atomik yükler → panele bildirir.
- **Çalışma zamanı PHP:** `/api/lead`, `/api/availability`, 404 kaydı, veritabanı yönlendirmeleri, `/api/health`.

| İş akışı | Tetik | Amaç |
|---|---|---|
| `ci.yml` | `main` ve `develop`'a push / PR | Derleme + kapılar, PHP lint ve testler, iç bağlantılar, Lighthouse |
| `pages.yml` | `main`'e push (`frontend/`, `ops/pages/` değişince) / elle | Herkese açık önizleme (noindex) |
| `deploy.yml` | panel "Yayınla" (`repository_dispatch`) / elle | Üretim ve staging (SSH + rsync; sunucu sırları gerekir) |

---

## 4. Mühendislik kuralları

### 4.1 İlkeler
1. **Statik önce.** JavaScript yalnızca iyileştirme; kapalıyken içerik tam görünür.
2. **Tek doğruluk kaynağı.** İçerik panelden (üretim) ya da `frontend/src/data/seed/` (geliştirme) gelir. Saat, telefon, mesafe gibi sabit bilgi şablona gömülmez; `lib/data.ts` üzerinden okunur.
3. **Token'lı tasarım.** Renk, boşluk, yarıçap, gölge, süre yalnızca `styles/tokens.css`'te; bileşenler `var(--…)` kullanır.
4. **Doğrulanmamış bilgi yazılmaz.** Panelde boş bırakılır; şemaya, `llms.txt`'e ve metne girmez.

### 4.2 Ön yüz katmanları
| Katman | Yer | Not |
|---|---|---|
| Sayfa / rota | `src/pages/` | İnce; rota tablosu `site.json → routes`, yol üretimi `lib/data.ts → pathFor` |
| Şablon | `src/templates/` | Sayfa kompozisyonu |
| Bileşen | `src/components/` | Kapsamlı `<style>` yalnızca token kullanır |
| Ada (island) | `src/islands/` | Preact: yalnızca `BookingFlow`; başka ada eklenmez |
| Stil | `src/styles/` | `@layer reset, tokens, base, layout, components, utilities`; `!important` yasak |
| Hareket | `src/motion/` | CSS yetiyorsa JS yazılmaz; `prefers-reduced-motion` saygılı |
| Metin | `src/i18n/ui.ts` | UI sözlüğü; eksik anahtar EN'e düşer |
| Veri | `src/data/` | `seed/` kaynak, `generated/` CI (git'e girmez), `venues.json` mekân sözlüğü, `media-index.json` üretilmiş |

### 4.3 Kalite kapıları (`npm run build`)
Sıra: `astro build` → `check-design` → `check-contrast` → `check-seo` → `check-hreflang` → `check-llms`.
- **check-design:** token dışı renk (hex/rgb/hsl), `!important`, sabit px köşe yarıçapı ve token'sız gölge hatadır; kullanılıp tanımlanmamış sınıf adları yalnızca uyarıdır.
- **check-contrast:** metin/zemin çiftleri WCAG AA (≥ 4.5:1; büyük metin ve form kenarlığı ≥ 3:1).
- **check-seo:** title 50–60, description 140–160; tek H1; canonical; `og:image`; `img` için alt/width/height; iframe title; JSON-LD; yasak bağlantılar.
- **check-hreflang:** dil alternatifleri %100 karşılıklı. **check-llms:** `llms.txt` ve `llms-full.txt` geçerli.
- CI ayrıca iç bağlantıları (lychee) ve Lighthouse bütçesini denetler: mobil, 4 sayfa (anasayfa TR/EN, Deluxe Jacuzzi Suit, Konum), 2 koşu. **Hata:** erişilebilirlik, en iyi uygulamalar, SEO ≥ 0.95 ve CLS ≤ 0.05. **Uyarı (geçici):** performans ≥ 0.9, LCP ≤ 2.5 sn, TBT ≤ 200 ms.

> `title`/`description` düzenlerken sınırları bozmak build'i düşürür; her metin değişikliğinden sonra `npm run build` çalıştırın.

### 4.4 Tasarım sisteminin kısa kuralları
- Altın yalnızca **birincil rezervasyon eylemi** ve tek ince vurgudur; hover'da renk dönüşü yok.
- Hover dili tek: alt çizgi, %6–14 ton ya da ≤ 1.02 ölçek. Cam (glass) seçicidir; `@supports`, `prefers-reduced-transparency`, `forced-colors` yedekleri vardır.
- Kartlar düz görsel + alt yazı; kutu, gölge, gereksiz çizgi ve etiket yok. Hareket CSS ile (`animation-timeline`, View Transitions); GSAP ve özel imleç yok. "İstanbul'da nereye?" bölümü ve Blog geçişi için Three.js yalnızca dinamik import ile yüklenir; destek yoksa ya da azaltılmış hareket açıksa içerik DOM'da tam görünür.

### 4.5 Harita, panel ve backend
- **Harita:** `npm run map:build` Overpass API'den metro, metrobüs, AVM ve yolları çeker, `map-geo.json` yazar. Yürüme süreleri OSM yaya rotasından hesaplıdır; otel koordinatı OSM'de yoktur, süreler otelle doğrulanmalıdır. ODbL atfı kaldırılamaz.
- **Backend:** PHP 8.2+, Composer yok; `src/`, `templates/`, `migrations/` (numaralı SQL), `bin/` (CLI), `cron/`. Sırlar AES-256-GCM ile şifrelenir. Panel rotaları `/admin/*`; blog `/admin/blog`. Testler: `php backend/tests/run.php`, `php backend/tests/db.php` (veritabanı gerekir). Round-trip: DB dışa aktarımı == `seed/site.json`.
- **Panel şeması ve seed uyumu:** `site.json`'a yeni alan eklenirse panel dışa aktarımı ve migration da aynı PR'da güncellenir; uyuşmazlık CI'da düşer.

---

## 5. Marka ve tasarım

**Marka ifadesi:** sakin, malzemeli, güvenilir. Duygu ışık, malzeme ve ritimle kurulur; slogan ve süsle değil. Kodla birebir karşılığı `frontend/src/styles/tokens.css`'tir; çelişkide token dosyası geçerlidir.

**Logo:** kalın slab serif "THE BOLD", **O** yerine küre, altında ince "HOTEL". Dosyalar `frontend/public/media/brand/logo/` (altın: koyu mermer zemin; ivory: fotoğraf/koyu zemin; ink: açık zemin). Koruma alanı küre yarıçapı kadar; en küçük genişlik 96 px (baskıda 25 mm); renk, oran, harf aralığı değişmez. Vektör (SVG) dosyası temin edilecek.

**Renk (60 / 30 / 10):**
| Rol | Ad | Hex | Token |
|---|---|---|---|
| Yüzey (%60) | Taş / alçak / yüksek / kâğıt | `#F6F2EA` / `#EFE9DE` / `#E6DFD0` / `#FCFAF6` | `--surface` … `--paper` |
| Yapı (%30) | Mermer yeşili / yüksek, mürekkep / ikincil | `#1E3530` / `#2A4640`, `#1C2127` / `#5A5346` | `--marble`, `--ink` … |
| Vurgu (%10) | Altın / parlak altın, mermer üstü fildişi | `#C9A24A` / `#DDBD6C`, `#F3EEE2` | `--gold`, `--on-marble` |
| Durum | Başarı / hata / uyarı | `#2F6B4B` / `#A23B32` / `#8A5A12` | `--success` … |

**Tipografi:** başlık Fraunces (ağırlık 600–650), gövde Instrument Sans; akışkan ölçek `--t-1 … --t-9`; başlıklar 2–6 kelime. **Şekil:** 8 pt boşluk tabanı; köşe: alan 10, medya 12, kart 24, panel 32 px. **Hareket:** 150/300/600 ms; odak halkası her zaman görünür.

**Görsel dil:** sıcak altın ışık (3200–4000 K), yeşil mermer, meşe, kadife; ağır filtre/HDR yok. Odalar için geniş kadraj + yatak detayı + banyo/jakuzi + malzeme yakın planı; kadrajda şişe, klima, kablo ve komşu tabela yok. Fotoğraf yoksa tipografik yer tutucu, bej boş kutu yok.

**Sayfa akışı ve karar yolculuğu:** anasayfa hero → otel → oda şeridi → konaklama → konum → İstanbul simgeleri → blog → SSS. Misafir yolu: keşif (konum, oda) → karşılaştırma (ölçü, yatak düzeni) → karar (saatler, ücretli olanlar, SSS) → rezervasyon (HMS ya da talep). Tek birincil eylem: **Rezervasyon / Book now**.

---

## 6. İçerik, blog ve GEO/AEO

### 6.1 Ses tonu
Kısa, somut, olgusal; bir cümle bir bilgi; duyguyu fotoğraf ve ritim taşır. Üstünlük ve kanıtsız iddia yok ("en iyi", "en merkezi", "5 yıldız"). Klişe ve boş sıfat yok (unutulmaz, eşsiz, ayrıcalıklı, büyüleyici, kusursuz, "sizi bekliyor", "keşfedin", "konforun adresi", "her şey düşünülmüş"). Yapay zekâ izi yok: genel övgü yığını, üçlü sıfat dizisi, her paragrafı özetleyen cümle, "sonuç olarak" kapanışı. Fiil kullan, ünlem kullanma. **Duygudan başla:** metin eşyadan değil okurun o anki hâlinden (yorgunluk, randevu telaşı, yıl dönümü) yola çıkar; oda ayrıntısı yalnızca o duyguya gerçekten hizmet ediyorsa girer. Okur o anda bunu gerçekten yapar ya da ister mi? Hayırsa cümle çıkar (ör. randevu sabahı "evrakı çelik kasada saklayın" yanlış bir andır).

### 6.2 Doğrulanmış olgular (tek kaynak; listede olmayan olgu yazılmaz)
- **Otel:** The Bold Hotel Şişli · Selahattin Pınar Cd. No:28, 34394 Mecidiyeköy, Şişli/İstanbul · +90 542 174 34 34 (telefon ve WhatsApp) · info@theboldhotel.com · 36 oda · giriş 14:00, çıkış 12:00 · resepsiyon 7/24.
- **Odalar:** Single 12 m² · Double Standart 20 m² · Twin 28 m² · Triple 28 m² (yan yana üç ayrı yatak) · King 34 m² · Deluxe 34 m² (2 kişi, talep üzerine +1; ek ücret bilinmiyor, yazılmaz) · Deluxe Jacuzzi Suit 34 m² (2 kişi, oda içi jakuzi). Tüm odalarda kablosuz internet, klima, TV, özel banyo, çay-kahve seti, ücretli minibar, çelik kasa, dikiş kiti, günlük temizlik ve dezenfeksiyon. Odalarda mutfak ya da ocak yok.
- **Hizmetler:** ücretsiz kapalı otopark; ücretsiz ütü; ücretli çamaşır ve kuru temizleme (bir günde teslim); ücretli havalimanı transferi (rezervasyonda belirtilir, özel karşılama personeli); kontinental kahvaltı ücretli, önceden haber verilir, sabit saat yok, odaya servis edilebilir; sıcak içecek servisi; restoran var ama akşam yemeği ve ana yemek servisi yok; günlük, haftalık ve uzun süreli konaklama; süsleme, pasta, çiçek gibi özel istekler.
- **Yürüme süreleri (kuş uçuşu tahmin; "yaklaşık" denir):** Mecidiyeköy Alışveriş Merkezi 2 dk · Büyük Sahne 4 · Artı Sahne 5 · metro 7 · Mayadroom 7 · metrobüs 11 · Trump AVM, Astoria ve çevredeki vize başvuru merkezleri 12 · Cevahir 15 · Gayrettepe metro 16 · Florence Nightingale Hastanesi 20 · Şişli Meydanı 20 · Kanyon 22 · Zorlu Center 23. Ulaşım: İstanbul Havalimanı'ndan M11 ile Gayrettepe, M2 ile Mecidiyeköy; M2 ile Taksim'e aktarmasız.
- **Yazılmayacaklar:** güvenlik kamerası, kartlı giriş, ses yalıtımı, engelli erişimi, sınırsız çay-kahve, açık büfe, kahvaltının fiyata dahil olması, 24 saat oda servisi, spa/fitness, evcil hayvan, fiyat ve indirim rakamı, valiz bırakma, evrak yardımı, tıbbi hizmet ya da başarı sözü, ülkeye göre vize merkezi/kat/ofis numarası, doğrulanmamış çevre iddiası.
- Otele ait yeni olgu yalnızca [docs/otel-dogrulama-listesi.md](docs/otel-dogrulama-listesi.md) üzerinden otel onayıyla eklenir.

### 6.3 Sayfa ve blog yazım yöntemi (altı katman)
Her metin sırayla altı katmandan geçer; bir katman diğerinin işini bozamaz (SEO başlığı sığsın diye cümle uydurulmaz, reklam metni olgu şişirmez).
1. **Baş editör:** ses, ritim, kurgu, imla (’ – kalıpları), tekrar ve klişe temizliği; giriş okurun durumunu söyler, otelin adı ikinci üçüncü cümleden önce gelmez; her yazının tek vaadi ve açısı vardır.
2. **Marka sesi / PR:** sıcak, sade, abartısız; başka işletmeyi kötülemez; "kime uygun, kime uygun değil" der; otelin yapmadığını açıkça söyler (akşam yemeği yok, tıbbi hizmet yok, kahvaltı ücretli); hasta ve vize metinlerinde okuru tedirgin eden varsayım yok.
3. **Pazarlama:** arama niyetine ve seyahat evresine uygun mesaj (araştırma → karşılaştırma → karar → varış); yazı başına tek ve baskısız CTA; doğrudan rezervasyon avantajı "aracısız konuşabilme"; fiyat ve indirim rakamı yok; ücretli reklam önerilmez.
4. **SEO:** `seo_title` 50–60, `description` 140–160; gövdede H1 yok; ana anahtar kelime ilk paragrafta ve en az bir H2'de doğal geçer; en az 3 iç bağlantı (oda/sayfa, kümeden yazı, başka kümeden yazı); 3–4 soruluk SSS (H3 soru); görsel `data-media`; slug değişmez (gerekirse 301 `blog-redirects.json`); aynı niyete yazan yazılar farklı açı taşıyıp birbirine bağlanır.
5. **Yerel rehber:** süreler "yürüyerek yaklaşık N dakika"; vize merkezinin hangi ülkeye ait olduğu yazılmaz; çalışma saati taranmadıysa "gitmeden kontrol edin"; puan yazılırsa tarih belirtilir.
6. **Doğrulama sorumlusu:** her olgu cümlesini 6.2'ye karşı kontrol eder; emin olunmayan konu yazıya girmez, soru olarak listeye eklenir.

**Yazı kontrol listesi:** açı ayrışıyor mu · duygudan mı başlıyor, eşya zorla girmiş mi · her olgu 6.2'de mi · yasak kalıp yok · evre ve tek CTA · title/description/iç bağlantı/SSS · bağlantılar var olan adrese gidiyor · emin olunmayan bilgi çıktı mı.

### 6.4 Blog mimarisi
52 TR + 52 EN yazı; her kümede bir köşe taşı ve ona bağlanan destek yazıları. Kümeler: jakuzili/suit, günlük ve kısa konaklama, genel "Şişli otel", rezervasyon, iş seyahati, apart/pansiyon/uzun kalış ve yerel rehberler (vize, hastane, akşam planı, ilk kez gelenler, nerede yenir, günlük ihtiyaçlar, müzeler, sinema, çocuklar, canlı müzik, escape room, oyun kafeleri, tek başına gelenler, hafta sonu, İstiklal, Sultanahmet, çarşılar, Boğaz, AVM günü). Segmentler: vize randevusu, hasta ve refakatçi, iş (tek / ekip), çift ve özel gün, kısa konaklama, uzun konaklama, ilk kez gelenler, gösteri ve alışveriş. Kapak görseli her yazıda benzersizdir. Yazı kaydı alanları `posts.json` / `posts.en.json`'da: `slug, url, kind, cluster, title, seo_title, description, published, modified, cover, related_route, words, summary, body` (EN'de ayrıca `tr_slug`, `lang`).

### 6.5 Blogda mekân bağlantıları
Yazıda geçen işletme ve yer adları otelden Google Haritalar yol tarifine bağlanır (`frontend/src/data/venues.json` + `linkVenues`, `src/lib/content.ts`). Yürüme için `walking`, uzak yerler için `transit`; her paragraf ve liste öğesinde ilk geçiş bağlanır. Yeni mekân yazıya girerse sözlüğe de eklenir; yanlış işletmeye giden sorgu düzeltilir.

### 6.6 GEO / AEO (yapay zekâ ve cevap motorları)
- **Blog yazısı:** başta "Kısaca" cevap kutusu, görünür SSS, `FAQPage` ve `speakable` şeması, 4+ başlıkta içindekiler, `BlogPosting` ve `BreadcrumbList`. SSS gövdedeki "Sık sorulan sorular" bölümünden üretilir (`faqOf`). "Kısaca" kutusu yalnızca blog yazılarında gösterilir.
- **Sayfalar:** FAQPage şeması `site.json → faqs` kayıtlarından; oda sayfalarında `HotelRoom` şeması (ölçü, kapasite, yatak, olanaklar); otel `Hotel/LodgingBusiness`. İşaretlenen her bilgi sayfada görünür olmalı; otelin kendi yorumları `aggregateRating` olmaz.
- **llms.txt / llms-full.txt:** `lib/llms.ts` ile site verisinden üretilir; el ile düzenlenmez.
- **Varlık adları tutarlı:** "The Bold Hotel Şişli", "Şişli-Mecidiyeköy metro istasyonu", oda adları `site.json` ile birebir.
- **Alıntılanabilirlik:** sayfa ve yazı ilk 40–60 kelimede soruyu yanıtlar; sayı, saat ve süre somut; olgu başka yerde çelişmez.
- **Ölçüm:** 40 sorguluk set, 4/8/12. haftada; panel → AI görünürlüğü.

---

## 7. Medya hattı

- **Kaynak:** ham fotoğraflar `frontend/media-source/` altındadır (8K, ~600 MB; **depoya girmez**, `.gitignore`). Yayın varyantları `frontend/public/media/` ve `src/data/media-index.json` (depoya girer). Oda tipi klasörleri oda numaralarını taşır; şehir görselleri `media-source/city/`.
- **Manifest:** `src/data/seed/media.json` — `{ id, folder, source, focus, tr, en, featured, credit? }`; `tr/en` 8–16 kelimelik alt metin ("görsel/resim" yok); eski dosya adı varsa `legacy` (301 buradan üretilir). Alt metin konum son ekini taşır (`– Mecidiyeköy, Şişli, İstanbul`); anahtar kelime doldurulmaz.
- **Üretim:** `npm run media:build` (zorla: `media:rebuild`). Yön düzeltilir, sRGB, EXIF/GPS silinir; 480/960/1600/2400 px AVIF + WebP + kanonik JPEG; dosya adı `the-bold-hotel-<konum>-<kimlik>`. Kaynak dosyası eksikse kayıt dizinden düşer; **tüm kaynakları olmayan makinede `media:build` çalıştırmayın**, yeni görseli kaynaklı makinede ekleyin.
- **Kadraj:** aynı açının tekrarında yalnızca en yüksek skorlu kare (`scripts/score-media.py`); skoru < 45, bulanık ya da 2000 px altı kareler yayına alınmaz. Oda kapağı: yatağın açılı göründüğü geniş kadraj; banyo ve yakın plan kapak olmaz.
- **Şehir görselleri ve lisans:** yalnızca Wikimedia Commons'tan CC0 / kamu malı ya da atıflı (CC BY, CC BY-SA); `media.json → credit` (yazar, lisans, kaynak bağlantısı) zorunludur ve sitede "Fotoğraf kredileri" bölümünde otomatik listelenir (ayrı kaynak tablosu tutulmaz). CC BY-SA görseller yalnızca kırpılıp yeniden boyutlandırılır. Tanınabilir kişi görüntüsü ya da başka şehre ait genel görsel kapak yapılmaz.
- **Hero video:** `src/data/hero-clips.json` (Pexels, atıf zorunlu değil, sitenin sahibi sağladı); veri tasarrufu ve azaltılmış harekette klip indirilmez, poster kalır.
- **Çekim brifi (yeni çekim):** RAW + JPEG, uzun kenar ≥ 3200 px, sRGB; yatay 3:2 ve dikey 4:5 ayrı kadraj; sıcak beyaz dengesi; dikey çizgiler düz; HDR yok. Liste: cephe (alacakaranlık), lobi/resepsiyon, 7 oda tipi için geniş + yatak + banyo + malzeme, jakuzi ve mum ışığı, restoran/kahvaltı, koridor, çevre, 10–15 sn sessiz döngülü hero videosu (≤ 3 MB), 80–120 seçilmiş kare, alt metin taslağı ve yazılı kullanım hakları. Single, Twin, King, Triple ve restoran için fotoğraf eksik.

---

## 8. Entegrasyonlar: HMS, kanal yönetimi, ölçüm

**Müsaitlik:** `GET /api/availability?checkin&checkout&adults&children&lang&room&promo`; sonuçlar 7 oda kategorisine eşlenir (`tbh_rooms.hms_code`), kapasite hesaplanır, oda doluysa uygun alternatifler üste çıkar. Müsaitlik asla uydurulmaz.

| Durum | Site ne yapar |
|---|---|
| HMS sağlıklı | `live`: anlık sonuç; ARI önbelleğine de yazılır |
| HMS hata / devre kesici açık / panelden arızalı | `cached`: bayat ve konservatif önbellek; kalan oda gösterilmez; rezervasyon yedek kanalın otel sayfasına tarihlerle yönlenir |
| Önbellek de yok | `request`: talep formu (yedek kanal linki varsa o da) |
| HMS yapılandırılmamış | Arıza sayılmaz; yönlendirme yok (talep modu) |

Devre kesici: 3 ardışık hata → 60 sn çağrı yok → deneme. ARI önbelleği `tbh_ari_inventory` (en fazla `ARI_MAX_AGE_HOURS`, varsayılan 12); cron her dakika çalışır, ARI çekimi 25 dakikada bir tetiklenir. Yedek kanallar (Booking.com, Expedia) şimdilik okuma + yönlendirme; fiyat/stok yazma sertifikalı channel manager ister. Webhook `POST /api/channel-webhook?channel=<kod>` (`X-Signature` HMAC-SHA256). Üretimde test sağlayıcısı kapalıdır.

**HMS firmasından istenenler:** API adresi, kimlik doğrulama, test ortamı, otel kimliği; 7 oda tipi kodu (panel → Odalar → HMS oda kodu); örnek yanıt (kalan oda, toplam fiyat, para birimi, rate code); rezervasyon motoru adresi ve derin link parametreleri; kampanya kodu desteği; `purchase` olayı için GA4/GTM; kanal yönetimi ve Google Hotel bağlantı bilgisi; istek sınırı. Belge gelince yalnızca `Availability\HmsProvider::request()/parse()` uyarlanır, `.env` (`AVAILABILITY_PROVIDER=hms`, `HMS_*`) doldurulur, derin link ve kampanya taşıma test edilir; CSP'ye HMS alan adı `render-htaccess.mjs` ile otomatik eklenir. Cron (sunucu, her dakika): `* * * * * php ~/tbh-backend/cron/channels.php`; iş kuyruğunu çalıştırır, ARI çekimi 25 dakikada bir (10 günlük parçalar, 30 gün ufuk).

**Ölçüm:** GTM `GTM-K6CF5D3J`; Consent Mode (reddedilirse analitik/reklam tetiklenmez). GA4 olayları (kodda gönderilenler): `click_call`, `click_whatsapp`, `click_email`, `click_directions`, `booking_search`, `booking_panel_open`, `begin_booking`, `availability_peek`, `generate_lead`, `language_switch`, `map_load`, `faq_open`, `landmark_open`, `gallery_open`, `consent_update`. `cron/daily.php`: Search Console senkronu (son 5 gün), MySQL yedeği (30 gün saklama), 2 yıldan eski taleplerin anonimleştirilmesi, eski rate-limit kayıtlarının temizliği. IndexNow günlük cron'da değil, yayın tamamlanınca derleme geri çağrısında değişen URL'ler için gönderilir.

---

## 9. İşletim: yayın, go-live, geri alma

**Ortamlar:** yerel (Docker) → önizleme (Pages, noindex) → staging → üretim (onaylı). `main` her zaman yayınlanabilir.

**Hosting hazırlığı (bir kez):**
1. PHP ≥ 8.2 (pdo_mysql, mbstring, curl, openssl), MySQL 8/MariaDB 10.6+, cron, SSH, mod_rewrite + mod_headers.
2. cPanel'de `theboldhotel` veritabanı ve yalnızca ona yetkili `tbh_app` kullanıcısı.
3. Dizinler: `~/tbh-backend/` (web kökü DIŞINDA; `.env` `.env.example`'dan, token'lar `openssl rand -hex 32`), `~/tbh-secrets/` (GSC JSON, chmod 600), `~/tbh-backups/`, `~/public_html/` (site + `_app/index.php`).
4. `php bin/migrate.php`, `php bin/import-seed.php`, `php bin/create-user.php <email> "<Ad>" admin`.
5. Cron: `15 4 * * * php ~/tbh-backend/cron/daily.php >> ~/tbh-backups/cron.log 2>&1`.
6. IndexNow: `INDEXNOW_KEY` ve `frontend/public/<KEY>.txt` aynı değer.
7. Search Console: domain DNS TXT; Search Console API + service account (GSC'ye "Tam" kullanıcı).
8. GitHub: Secrets `EXPORT_TOKEN`, `BUILD_CALLBACK_TOKEN`, `DEPLOY_SSH_KEY`; Vars `PANEL_URL`, `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_DIR`; Environments `staging`, `production` (onay şartı önerilir).
9. Imunify360 / Cloudflare: doğrulanmış arama ve AI botları beyaz liste; Cloudflare'de Bot Fight Mode kapalı, "AI Crawlers" izinli.

**Lansman öncesi (T-7):** tüm eski URL'ler 200/301 karşılığı (panel → Yönlendirmeler); otel doğrulama listesi işlenmiş; HMS bağlı ya da talep modu onaylı; check-in/out, olanaklar ve hastane mesafeleri panele girilmiş; GTM yedeği ve GA4 olay doğrulaması; staging'de Lighthouse, axe, klavye ve ekran okuyucu; AI görünürlük başlangıç ölçümü.
**Lansman (T-0):** WordPress tam yedek ve `old.` alt alan adı (`noindex`, 90 gün) → panel **Canlıya yayınla** → duman testi (`/`, `/en/`, 3 oda, formlar, `/llms.txt`, `/robots.txt`, `/sitemap-index.xml`, örnek 301'ler) → GSC ve Bing'e sitemap, kritik 20 URL için dizine ekleme isteği.
**Sonrası:** T+1–T+14 günlük 404, GSC kapsamı, CWV; T+30 rapor. **Geri alma:** Actions artifact'taki önceki `dist-*.tgz` yeniden yüklenir; sunucuda `~/tbh/releases/` son 5 sürümü tutar.

**Aylık bakım:** blog ve rehber güncellemesi (yalnızca gerçek değişiklikte `modified`), yorum yanıtları, AI görünürlük raporu, CWV ve bağlantı raporu. **Üç ayda bir:** çevre taraması (yeni açılan/kapanan/taşınan işletmeler, mesafe ve puanlar), içerik tazeleme, bağımlılık güncellemeleri.

---

## 10. Risk kaydı, karar kaydı ve açık işler

| Risk | Önlem |
|---|---|
| Göçte sıralama kaybı | URL'ler birebir; 301 haritası %100 test; 14 gün yoğun izleme; geri alma hazır |
| Düşük kaliteli çeviri | Native revizyon olmadan indekslenmez; dalgalı yayın |
| HMS gecikmesi | Talep modu; WhatsApp ve telefon akışı korunur |
| Paylaşımlı hosting kısıtı | Gereksinim kontrolü; gerekirse VPS |
| Bot korumasının crawler'ı engellemesi | Verified bot ve AI crawler izinleri; log analizi |
| Doğrulanmamış bilginin yayınlanması | Olgu kaynağı 6.2; doğrulama sorumlusu; otel onay listesi |
| Panel güvenliği | Web kökü dışında kod, 2FA, WAF, audit log, düzenli testler |
| İçerik sürekliliği | Aylık takvim; panel rolleri |

**Mimari kararlar:** statik çıktı + küçük PHP çalışma zamanı (hız, güvenlik, düşük bakım) · tek doğruluk kaynağı panel/seed · token'lı CSS (performans, bakım) · tek Preact adası · HMS birincil, devre kesicili ve önbellekli yedek · kanallara yazma kapsam dışı · ücretli reklam yok (organik ve doğrudan rezervasyon) · Kısaca kutusu yalnızca blogda · 36 oda ve oda ölçüleri otelden (2026-11-30); eski 14/18/22 m² değerleri geçersiz.

**Bilinen konular ve açık işler:**
| Konu | Durum |
|---|---|
| Yürüme süreleri ve otel koordinatı | OSM'den hesaplı; otelle doğrulanacak |
| Fotoğraflar | Single, Twin, King, Triple ve restoran için yeni çekim bekleniyor; otel kareleri birkaç yazıda tekrar ediyor |
| Mobil LCP (ana sayfa) | Simüle yavaş ağda ≈ 3.5–3.8 sn; CI'da performans/LCP geçici `warn`, hedef `error` |
| Logo | Vektör (SVG) temin edilecek |
| HMS | API belgesi bekleniyor; o zamana kadar talep modu |
| Önizlemede rezervasyon | `/api` yok; yalnızca üretimde tam |
| Diller | TR/EN yayında; diğerleri onay akışıyla `noindex` başlar |
| Otel doğrulaması | [docs/otel-dogrulama-listesi.md](docs/otel-dogrulama-listesi.md) (A–G) |

**Sık karşılaşılan durumlar:** build SEO'da düşüyor → title/description uzunluğu; kontrast hatası → yeni çifti `scripts/check-contrast.mjs` listesine ekleyip AA sağlayın; Windows CRLF → `git config core.autocrlf input`; Overpass 429/502 → `map:build` yeniden dener.

---

## 11. Katkı kuralları ve belge politikası

**Dal ve commit:** `main` her zaman derlenebilir; tek dalda çalışılır: küçük commit'ler doğrudan `main`'e gider ve her push'tan sonra CI yeşil olmadan yeni iş başlamaz. Büyük ya da riskli değişiklikte kısa ömürlü dal + PR kullanılabilir (`feature/…`, `fix/…`, `docs/…`). Commit biçimi Conventional Commits (`feat(frontend): …`, `fix(backend): …`, `docs: …`, `chore(ci): …`); başlık ≤ 72 karakter, emir kipi. Bir commit = bir mantıksal değişiklik. Commit yazarı GitHub noreply e-postasıdır; mesajlarda araç ya da yapay zekâ imzası bulunmaz. Üretilmiş dosyalar (`dist/`, `src/data/generated/`) ve sırlar commit edilmez.

**PR kontrol listesi** (`.github/pull_request_template.md` olarak da gelir):
- [ ] `cd frontend && npm run build` yeşil.
- [ ] Backend'e dokunduysa PHP lint ve `php backend/tests/run.php`; `site.json` şeması değiştiyse panel dışa aktarımı ve migration güncel.
- [ ] Yeni renk/boşluk/yarıçap/gölge yalnızca `styles/tokens.css`'te.
- [ ] Yeni kullanıcı metni `i18n/ui.ts` ya da `data/seed/`'de; TR ve EN birlikte.
- [ ] 375 / 768 / 1280 px ve TR + EN görsel kontrol; JS kapalıyken içerik görünüyor; azaltılmış harekete saygılı.
- [ ] Metin 6.1 ve 6.2'ye uyuyor; doğrulanmamış bilgi yok; yeni mekân `venues.json`'da; yeni görselin `credit` alanı dolu.
- [ ] Karar ya da kural değiştiyse bu belgenin ilgili bölümü güncellendi.

**Güvenlik:** sır, anahtar, parola, kişisel veri commit edilmez. Açık bulursanız herkese açık issue yerine depo sahibine doğrudan bildirin.

**Belge politikası (minimum belge):** projenin tek belgesi bu README'dir; yeni belge açılmaz, ilgili bölüm güncellenir. İstisna: otelle doğrulanacak bilgilerin canlı listesi (`docs/otel-dogrulama-listesi.md`). Önceki plan, UX, marka, blog, SEO/GEO, medya, HMS, runbook ve denetim belgeleri bu README'ye özetlenip depodan kaldırıldı; tam metinleri git geçmişinde ve `docs-arsiv-2026-11-30` etiketinde durur:

```bash
git show docs-arsiv-2026-11-30:docs/master-plan.md      # tek dosya
git checkout docs-arsiv-2026-11-30 -- docs/              # klasörün tamamı
```

**Lisans ve içerik hakları:** kaynak kod ve tüm marka varlıkları (logo, fotoğraf, metin) The Bold Hotel Şişli'ye aittir; tüm hakları saklıdır. Depo inceleme ve önizleme için görünür tutulur; izinsiz kullanım, çoğaltma ve dağıtım yapılamaz. Harita verisi © OpenStreetMap katkıda bulunanlar (ODbL); şehir fotoğrafları kendi açık lisanslarıyla kredilendirilir.
