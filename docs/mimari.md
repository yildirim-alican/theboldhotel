# Mimari

Site, derlenmiş statik HTML olarak sunulur. Dinamik işler (talep formu, müsaitlik, yönlendirme, panel) küçük bir PHP uygulamasında çalışır. İçeriğin tek kaynağı panel veritabanıdır; geliştirmede aynı veriyi `frontend/src/data/seed/` dosyaları sağlar.

## Genel görünüm

```
Ziyaretçi ──► statik HTML (CDN/hosting)            JavaScript kapalıyken de tam içerik
              └─► /api/*  (PHP)                     talep, müsaitlik, sağlık, yönlendirme
Editör ─────► /admin (PHP panel, 2FA)               içerik, oda, SSS, blog, yer, medya, talepler
Panel "Yayınla" ► GitHub repository_dispatch ► CI: içeriği çek ► derle ► kapılar ► rsync ► panele bildir
```

| Bileşen | Teknoloji | Görev |
|---|---|---|
| Ön yüz | Astro 7, Preact (yalnızca rezervasyon adası), saf CSS | Sayfaları derler, şema ve `llms.txt` üretir |
| Panel ve API | PHP 8.2+ (Composer yok), MySQL 8 | İçerik yönetimi, talepler, müsaitlik, kanal yönetimi |
| Altyapı | GitHub Actions, rsync, Apache `.htaccess` | CI, önizleme, üretim dağıtımı |

## Veri akışı

- **Üretim:** CI, `npm run fetch:content` ile panelden içeriği çeker (`/api/export`), site derlenir.
- **Geliştirme:** panel yoksa `frontend/src/data/seed/` kullanılır: `site.json` (ayarlar, odalar, sayfalar, SSS, yerler, landmark'lar), `posts.json` / `posts.en.json` (blog), `media.json` (görsel manifesti), `policies.json`, `venues.json`.
- **Round-trip kuralı:** veritabanı dışa aktarımı `seed/site.json` ile aynı yapıdadır. `site.json`'a alan eklenirse migration ve dışa aktarım aynı değişiklikte güncellenir; uyuşmazlık CI'da düşer.
- Saat, telefon, mesafe gibi sabit bilgiler şablona gömülmez; `src/lib/data.ts` üzerinden okunur.

## Yayın akışı

1. Editör panelde "Yayınla"ya basar.
2. Panel, GitHub'a `repository_dispatch` gönderir.
3. `deploy.yml`: içeriği çeker, derler, kalite kapılarını çalıştırır, sunucuya rsync ile atomik yükler.
4. CI, derleme geri çağrısıyla paneli bilgilendirir; değişen URL'ler IndexNow'a gönderilir.

Geri alma: Actions artifact'taki önceki `dist-*.tgz` yeniden yüklenir; sunucuda `~/tbh/releases/` son 5 sürümü tutar.

## Ön yüz katmanları

| Katman | Yer | Not |
|---|---|---|
| Sayfa / rota | `src/pages/` | İnce; rota tablosu `site.json → routes`, yol üretimi `lib/data.ts → pathFor` |
| Şablon | `src/templates/` | Sayfa kompozisyonu |
| Bileşen | `src/components/` | Kapsamlı `<style>`, yalnızca token kullanır |
| Ada (island) | `src/islands/` | Preact: yalnızca `BookingFlow` |
| Stil | `src/styles/` | `@layer reset, tokens, base, layout, components, utilities`; `!important` yok |
| Hareket | `src/motion/` | CSS yetiyorsa JS yazılmaz; `prefers-reduced-motion` desteklenir |
| Metin | `src/i18n/ui.ts` | Arayüz sözlüğü; eksik anahtar EN'e düşer |
| Veri | `src/data/` | `seed/` kaynak, `generated/` CI çıktısı (git'e girmez), `media-index.json` üretilmiştir |

## Tasarım sistemi

Marka ifadesi: sakin, malzemeli, güvenilir. Tek doğruluk kaynağı `frontend/src/styles/tokens.css`; çelişkide token dosyası geçerlidir.

- **Renk (60/30/10):** yüzey taş `#F6F2EA`, yapı mermer yeşili `#1E3530` ve mürekkep `#1C2127`, vurgu altın `#C9A24A`. Durum renkleri: başarı `#2F6B4B`, hata `#A23B32`, uyarı `#8A5A12`.
- **Tipografi:** başlık Fraunces (600–650), gövde Instrument Sans; akışkan ölçek `--t-1 … --t-9`.
- **Şekil ve hareket:** 8 pt boşluk tabanı; köşe yarıçapı alan 10, medya 12, kart 24, panel 32 px; süreler 150/300/600 ms; odak halkası her zaman görünür.
- **Kurallar:** altın yalnızca birincil rezervasyon eylemi ve tek ince vurgu için; hover dili tek (alt çizgi, %6–14 ton ya da en çok 1.02 ölçek); kartlar düz görsel ve alt yazıdır; GSAP ve özel imleç yok. "İstanbul'da nereye?" bölümü ve blog geçişi için Three.js yalnızca dinamik import ile yüklenir; destek yoksa ya da azaltılmış hareket açıksa içerik DOM'da tam görünür.
- **Logo:** "THE BOLD" slab serif, **O** yerine küre, altında ince "HOTEL". Dosyalar `frontend/public/media/brand/logo/` (altın: koyu zemin, ivory: fotoğraf/koyu zemin, ink: açık zemin). Koruma alanı küre yarıçapı kadar; en küçük genişlik 96 px (baskıda 25 mm).
- **Sayfa akışı:** hero → otel → oda şeridi → konaklama → konum → İstanbul simgeleri → blog → SSS. Tek birincil eylem: Rezervasyon / Book now.

## Hareket ve etkileşim

İlke: sakin, malzemeli, güvenilir. Hareket yönlendirir, dikkat çekmeye çalışmaz; JavaScript yoksa ya da "hareketi azalt" açıksa tüm içerik hareketsiz hâliyle eksiksiz görünür.

| Konu | Kural |
|---|---|
| Token'lar | Süre `--d-1…--d-4`, `--d-hero`, `--d-drift`; eğri `--ease-out`, `--ease-in-out`, `--spring`; kademe `--stagger`; sayfa geçişi `--vt-out`, `--vt-in`. Sabit süre/eğri yazılmaz. |
| Tek hover dili | Alt çizginin çizilmesi/çekilmesi, %6–14 ton (`--state-hover/-focus/-press`), en çok ~1.04 ölçek, hafif yükselme (`--shade`). Altın yalnızca birincil rezervasyon eylemi. |
| Dokunmatik | Tüm `:hover` etkileri `@media (hover: hover) and (pointer: fine)` içindedir; dokunmada takılı kalmaz. |
| Odak | Genel halka (`:focus-visible`, ink + altın); mermer üstünde açık halka. Kart odağı `:has(:focus-visible)`. |
| Kaydırma | CSS ile (`animation-timeline: view()` / `scroll()`): belirme (`[data-reveal]`, ızgara çocukları `--i` ile kademeli), `.drift` paralaksı, hero'da içerik solması ve poster kayması, sayfa üstünde altın ilerleme çizgisi. Destek yoksa içerik zaten görünür. |
| Sayfa geçişi | Tarayıcıya özgü belge geçişi (`@view-transition`): eski sayfa hafif yukarı solar, yenisi aşağıdan belirir. Ortak öğeler: `site-header`, `page-title` (PageHero h1), `room-<id>` (oda görselleri). Aynı adı bir sayfada iki öğeye verme. |
| Ön çekme | Astro `prefetch` (hover) ve Speculation Rules `prefetch` (moderate; yalnızca belge; `/api`, `/admin` hariç; veri tasarrufu ve 2G'de kapalı). |
| Koruma | `prefers-reduced-motion`, `saveData`, zayıf ağ; hero klipleri ve WebGL şehir geçişi ayrıca kapanır (bkz. `motion/`). |
| Performans | Yalnızca `transform`/`opacity`/`translate`/`scale` canlandırılır; kaydırma dinleyicileri rAF ile kısıtlı; `backdrop-filter` yalnızca sabit çubuklarda. CLS bütçesi ≤ 0.05. |
| Renk ritmi | Bölümler `on-stone` → `on-stone-low` → `on-marble` ritmiyle dönüşür; yan yana aynı yüzey kullanılmaz. Hover tonları ve yüzey çiftleri `check-contrast` kapsamındadır. |

**Yeni efekt eklerken:** token kullan · hover'ı `hover: hover` içine al · reduced-motion altında kapat · yalnızca transform/opacity · `npm run build` kapılarını geçir · 375 ve 1280 px'te bak.

## Harita

`npm run map:build`, Overpass API'den metro, metrobüs, AVM ve yolları çeker ve `src/data/map-geo.json` yazar (SVG harita bunu kullanır). Yürüme süreleri OpenStreetMap yaya rotasından hesaplanır. Manuel koordinatlar `scripts/build-map.mjs` içindeki `MANUAL` tablosundadır. Harita verisi © OpenStreetMap katkıda bulunanlar (ODbL); atıf kaldırılamaz.

## Backend

`backend/src/` (sınıflar), `templates/` (panel şablonları), `migrations/` (numaralı SQL), `bin/` (CLI), `cron/`, `tests/`. Sırlar AES-256-GCM ile şifrelenir. Panel rotaları `/admin/*`, blog `/admin/blog`; eski `/yonetim` adresi 301 ile yönlenir. Tek giriş noktası `backend/public/index.php`.

## Kararlar

| Karar | Gerekçe |
|---|---|
| Statik çıktı + küçük PHP çalışma zamanı | Hız, güvenlik, düşük bakım |
| Tek doğruluk kaynağı panel/seed | Aynı bilgi iki yerde tutulmaz |
| Token'lı CSS, saf CSS | Performans ve bakım |
| Tek Preact adası | Yalnızca rezervasyon akışı etkileşimli |
| HMS birincil, devre kesicili ve önbellekli yedek | HMS arızasında site çalışmaya devam eder |
| Kanallara fiyat/stok yazma kapsam dışı | Sertifikalı channel manager gerekir |
| Ücretli reklam yok | Organik görünürlük ve doğrudan rezervasyon |
| "Kısaca" kutusu yalnızca blogda | Sayfalarda tekrar yaratıyordu |
| Oda ölçüleri otelden (2026-11-30) | Eski 14/18/22 m² değerleri geçersiz |
