# Geliştirici notları

Bu belge kodu değiştirecek kişinin bilmesi gerekenleri toplar. Genel bakış için [README](../README.md), tasarım kuralları için [ux-stratejisi](ux-stratejisi.md).

## 1. Temel ilkeler
1. **Statik önce.** Her sayfa derleme zamanında HTML olur. JavaScript yalnızca iyileştirme içindir; kapalıyken içerik tam görünmelidir.
2. **Tek doğruluk kaynağı.** İçerik panelden (üretim) veya `frontend/src/data/seed/` (geliştirme) gelir. Şablonlara sabit bilgi (saat, telefon, mesafe) gömülmez; `lib/data.ts` üzerinden okunur.
3. **Token'lı tasarım.** Renk, boşluk, yarıçap, gölge, süre yalnızca `styles/tokens.css`'te tanımlanır. Bileşenler `var(--…)` kullanır. `scripts/check-design.mjs` ihlalde build'i düşürür.
4. **Doğrulanmamış bilgi yazılmaz.** Panelde boş bırakılır; şema, `llms.txt` ve metinlere girmez ([ses tonu](ses-tonu.md), [doğrulama listesi](otel-dogrulama-listesi.md)).

## 2. Ön yüz mimarisi
| Katman | Yer | Not |
|---|---|---|
| Sayfa / rota | `src/pages/` | İnce; şablonu seçer. Rota anahtarları `lib/data.ts → pathFor` |
| Şablon | `src/templates/` | Sayfa kompozisyonu (Home, Rooms, Room, Location, Contact, Blog …) |
| Bileşen | `src/components/` | Yeniden kullanılan parçalar; kapsamlı `<style>` yalnızca token kullanır |
| Ada (island) | `src/islands/` | Preact: `BookingFlow` (rezervasyon diyaloğu). Başka ada eklemeyin |
| Stil | `src/styles/` | `@layer reset, tokens, base, layout, components, utilities` sırası; `!important` yasak |
| Hareket | `src/motion/ux.ts` | Küçük, bağımsız davranışlar; CSS yetiyorsa JS yazmayın |
| Metinler | `src/i18n/ui.ts` | UI sözlüğü; eksik anahtar EN'e düşer |
| Veri | `src/data/` | `seed/` (kaynak), `generated/` (CI, git'e girmez), `map-geo.json` (üretilmiş harita) |

Hareket CSS ile yapılır (`animation-timeline: view()`, View Transitions). WebGL, GSAP, özel imleç yoktur. Destek yoksa ya da `prefers-reduced-motion` açıksa her şey görünür kalır.

## 3. Kalite kapıları (`npm run build`)
Sıra: `astro build` → `check-design` → `check-contrast` → `check-seo` → `check-hreflang` → `check-llms`.
- **check-design:** token dışı renk/boyut/gölge, `!important`, tanımsız sınıf kullanımı.
- **check-contrast:** metin/zemin çiftleri WCAG AA (≥ 4.5:1; büyük metin ≥ 3:1; form kenarlığı ≥ 3:1).
- **check-seo:** title 50–60, description 140–160 karakter; tek `h1`; canonical; `og:image`; `img` için `alt`/`width`/`height`; `iframe` `title`; JSON-LD; yasak/bozuk bağlantılar.
- **check-hreflang:** dil alternatifleri %100 karşılıklı.
- **check-llms:** `llms.txt` / `llms-full.txt` geçerli.
CI ek olarak iç bağlantıları (lychee) ve Lighthouse bütçesini (mobil: perf ≥ 0.9; a11y, best-practices, SEO ≥ 0.95; LCP ≤ 2.5 sn; CLS ≤ 0.05) denetler.

> Metin değişikliği SEO uzunluk sınırlarını bozabilir; `description`/`title` düzenledikten sonra `npm run build` çalıştırın.

## 4. Tasarım sisteminin kısa kuralları
- Altın yalnızca **birincil rezervasyon eylemi** ve ince tek vurgudur; hover'da renk değiştirmek için kullanılmaz.
- Hover dili tek ve sakin: alt çizgi, hafif ton (%6–14) ya da çok küçük ölçek (≤ 1.02). Renk dönüşü yok.
- Cam (glassmorphism) seçicidir: yalnızca sabit çubuklar ve dock'ta; `@supports`, `prefers-reduced-transparency`, `forced-colors` yedekleri vardır.
- Kartlar düz görsel + alt yazıdır; kutu, gölge, gereksiz çizgi ve etiket eklemeyin.
- Gece sayısı, harita, oda şeridi gibi etkileşimler [ux-stratejisi](ux-stratejisi.md)'ndeki "Etkileşim dokunuşları" bölümüyle uyumlu olmalıdır.

## 5. Harita
`npm run map:build` Overpass API'den (çoklu uç nokta, yeniden deneme) metro girişi, metrobüs, AVM'ler ve çevre yollarını çeker; yerel metrik projeksiyonla SVG verisine çevirir ve `src/data/map-geo.json` yazar. Görünüm reklamı yapılan noktalara sığacak şekilde ölçeklenir. Yürüme süreleri OSM yaya rotalamasından hesaplanmıştır; **otel koordinatı OSM'de yoktur** ve süreler otelle doğrulanmalıdır. ODbL atfı kaldırılamaz.

## 6. Panel ve backend
- PHP 8.2+, Composer yok; `backend/src/` sınıflar, `templates/` görünümler, `migrations/` numaralı SQL, `bin/` CLI, `cron/` zamanlanmış işler.
- Sırlar AES-256-GCM ile şifrelenir; yedekleme ve anahtar yönetimi için [runbook](runbook.md).
- Kanal yönetimi: HMS birincil, hata durumunda devre kesici ve önbellekli (ARI) yedek; üç mod `live / cached / request`. Ayrıntı [hms-entegrasyon](hms-entegrasyon.md).
- Panel rotaları `/yonetim/*`. Blog (kampanya, duyuru, rehber) `/yonetim/blog`; eski `/yonetim/kampanyalar` takma ad olarak çalışır.
- Test: `php backend/tests/run.php` (birim), `php backend/tests/db.php` (veritabanı gerektirir). Round-trip: DB export == `seed/site.json`.

## 7. Yayın
- **Önizleme (GitHub Pages):** `main`'e push → `pages.yml` derler, `ops/pages/prepare.mjs` ile `/<depo>/` alt dizinine uyarlar (kök göreli URL'ler), `noindex` ekler. `/api` olmadığından müsaitlik/form çağrıları başarısız olur; bu durumda rezervasyon akışının yedek davranışı önizlemede ayrıca doğrulanmalıdır.
- **Üretim:** `deploy.yml` (panel "Yayınla" veya elle). Gerekenler: `vars.PANEL_URL`, `DEPLOY_HOST/USER/DIR`; `secrets.EXPORT_TOKEN`, `BUILD_CALLBACK_TOKEN`, `DEPLOY_SSH_KEY`. `.htaccess` `ops/deploy/render-htaccess.mjs` ile üretilir; yükleme atomiktir, önceki `dist` arşivi geri dönüş içindir.

## 8. Bilinen konular ve açık işler
| Konu | Durum |
|---|---|
| Yürüme süreleri / otel koordinatı | OSM'den hesaplı; otelle doğrulanacak |
| Fotoğraflar | Single, Twin, King, Triple için fotoğraf yok (tipografik yer tutucu); restoran fotoğrafı yok; yeni çekim bekleniyor ([brif](foto-cekim-brifi.md)) |
| Mobil LCP (ana sayfa) | Hero görseli LCP öğesi; simüle yavaş ağda ≈ 3.5–3.8 sn (bütçe 2.5 sn). CI'da performans ve LCP geçici olarak `warn`; hedef: yükleme/çizim gecikmesini azaltıp `error`'a döndürmek |
| Logo | İvory/ink/gold PNG-WebP var; vektör (SVG) dosyası temin edilecek |
| Önizlemede rezervasyon | `/api` yok; yalnızca üretimde tam çalışır |
| Çeviriler | Ana diller TR/EN; diğer diller onay akışıyla `noindex` başlar |

## 9. Sık karşılaşılan durumlar
- **Build SEO'da düşüyor:** `title`/`description` uzunluğunu kontrol edin (bkz. §3).
- **Kontrast hatası:** yeni renk çifti eklediyseniz `scripts/check-contrast.mjs` listesine ekleyin ve AA'yı sağlayın.
- **Windows'ta CRLF/yol sorunları:** `git config core.autocrlf input` önerilir; betikler `/` ayırıcı kullanır.
- **Overpass 429/502:** `map:build` yeniden dener; birkaç dakika sonra tekrar çalıştırın.
