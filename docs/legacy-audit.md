# Canlı Site Denetimi (crawl: 2026-11-24)

**Kaynak:** `npm run crawl:legacy` → `legacy/inventory.json` (64 URL; sitemap + iç linkler)

## Envanter
| Tür | Adet | Yeni sitedeki karşılığı |
|---|---|---|
| Ana sayfalar (`/`, `/odalar/`, 3 oda, `/iletisim/`) | 6 | ✅ Aynı URL'lerde yayında |
| `/galeri/` (192 kelime) | 1 | ❌ **Eksik.** Galeri şablonu yapılmalı (aynı URL) |
| `/blog/` (liste) | 1 | ❌ **Eksik.** Blog listesi yapılmalı (aynı URL) |
| Blog yazıları `/the-bold-hotel/<slug>/` (600–1165 kelime) | 33 | ❌ **Eksik.** Aynı URL'lerle taşınmalı. **Go-live engeli** |
| Politikalar `/uncategorized/<slug>/` | 2 | ↪ 301 → `/politikalar/<slug>/` (sayfa yapılmalı) |
| Arşivler (author, category, blog/page/N) | 17 | ↪ 301 → `/blog/` (ince ve tekrar içerik) |

## Kırık ve yanlış linkler (crawl'ın doğruladığı)
| URL | Durum | Bulgu | Çözüm |
|---|---|---|---|
| `/imunify-bot-check` | 403 | **Tüm sayfalarda** link var (Imunify enjeksiyonu) | Yeni sitede üretilmiyor; 301 → `/`. Hosting'de Imunify bot listesine iyi botlar eklenmeli |
| `/sislide-suit-otel-konforu-the-bold-hotelin-ayricaliklari/` | 404 | Yazı aslında `/the-bold-hotel/…` altında; `/the-bold-hotel/sislide-suit-otel/` yazısında kategorisiz link verilmiş | 301 → doğru yazı; taşımada iç link düzeltilecek |
| `/?page_id=243` | 404 | "Ulusal Turizm" butonu | 301 → `/iletisim/` |
| `http://+905421743434` | — | Bozuk telefon linki | Yeni sitede `tel:+905421743434` |
| `/iletisim` | 301 | Sondaki eğik çizgi eksik iç link | Yeni sitede tüm iç linkler `/…/` biçiminde |

## SEO bulguları
- **Title uzunlukları**
  - Sayfalarda 21–42 karakter (hedef 50–60). Yeni sitede düzeltildi.
  - Blog yazılarında 33 yazının 24'ünde title 60 karakteri aşıyor (en uzun 125). Taşımada kısaltılacak.
- **Çift H1:** Oda sayfalarında ve **tüm 33 blog yazısında** 2 H1 var (Divi teması). Yeni şablonlar tek H1 kullanıyor.
- **Yazım:** "Jukuzili Suit Oda" ve "Jakuzuli" gibi yazım hataları title'da bile geçiyor. Yeni sitede düzeltildi.
- **Görseller:** 128 benzersiz görselden 9'unun alt metni boş. Blog görselleri henüz göç edilmedi.
- **Yinelenen ve riskli içerik:**
  - `sisli-otel-rezervasyonu-yaparken-nelere-dikkat-etmelisiniz/` ile `…-2/` neredeyse aynı yazı (cannibalization).
  - "günlük kiralık daire", "pansiyon", "apart" yazıları otelin sunmadığı ürünleri hedefliyor. Hem yanıltıcı hem kalite sinyali açısından riskli. Birleştirme veya 301 önerilir (karar bekliyor).
  - Birçok yazı aynı anahtar kelimeyi hedefliyor ("Şişli suit otel" ×5, "Şişli jakuzili" ×4, "iş seyahati" ×2).
- **Dış linkler:** `theboldhotel.com` (www'siz) ve `instagram.com` varyantları karışık kullanılmış. Kanonik www + https olmalı.

## Ek bulgular
- **Gizli H1:** Tüm sayfalarda `<h1 style="display:none">Şişli Hotel The Bold</h1>` var. Google bunu gizli metin olarak değerlendirebilir; yeni sitede yok.
- **GTM container'ında Google Ads etiketi var (`AW-11230636686`):** Consent reddinde de çerezsiz ping gönderiyor (Consent Mode advanced). CSP buna göre genişletildi (googleadservices, doubleclick, googlesyndication). GTM denetiminde bu etiketin gerçekten kullanılıp kullanılmadığı kontrol edilmeli.
- **Politika metinlerinde bozuk boşluklar var** ("olanolumsuz etkilerimizia zaltarakk orunmasına"). Resmi belge olduğu için metne dokunulmadı. Otelden düzeltilmiş metin istenmeli.

## Blog göçü (tamamlandı: 2026-11-24)
**Akış:** `scripts/import-blog.mjs` → `legacy/posts.json` → `scripts/blog-merge-plan.json` → `scripts/migrate-blog.mjs` → `src/data/seed/posts.json`

| Küme | Kanonik URL (aynen korundu) | Birleşen | Yalnızca 301 |
|---|---|---|---|
| Jakuzili suit | `/the-bold-hotel/sisli-jakuzili-otel-deneyimi-the-bold-hotel-luks-suit-odalarimiz/` | 5 | — |
| Romantik kaçamak | `/the-bold-hotel/the-bold-hotel-ile-sislide-romantik-kacamaklar/` | — | — |
| Suit otel | `/the-bold-hotel/sislide-suit-otel-konforu-the-bold-hotelin-ayricaliklari/` | 1 | — |
| Günlük otel | `/the-bold-hotel/sisli-gunluk-otel-secenegi-uygun-fiyata-konforlu-konaklama/` | 2 | 2 ("günlük kiralık daire" yazıları) |
| İş seyahati | `/the-bold-hotel/sislide-is-seyahati-icin-en-iyi-otel-secenegi-the-bold-hotel/` | 1 | — |
| Rezervasyon rehberi | `/the-bold-hotel/sisli-otel-rezervasyonu-yaparken-nelere-dikkat-etmelisiniz/` | 2 | — |
| Konum rehberi | `/the-bold-hotel/sisli-mecidiyekoy-otel-ve-konaklama-rehberi/` | 1 | — |
| Anasayfayla çakışan genel "Şişli otel" yazıları | → `/` | — | 9 |
| Apart / pansiyon yazıları (otelin ürünü değil) | → `/odalar/` | — | 3 |

**Sonuç:**
- **33 → 7 güçlü yazı;** 26 yazı 301 ile yönlendirildi.
- **Eski URL envanteri:** 63/63 URL ya 200 dönüyor ya da tek adımda 301 → 200 (Docker'da doğrulandı).
- **Yazılarda:** tek H1, 50–60 karakter title, `BlogPosting` schema, ilgili oda ve rezervasyon yan paneli var.
- **Görseller:** 38'i galeriyle eşleşip yeniden kullanıldı; 3 yeni otel fotoğrafı eklendi. 12 görsel taşınmadı: stok, telif riski, isimli yorum ekran görüntüleri ve otele ait olmayan oda fotoğrafları.
- **Editör kontrolü gerekiyor (`review_status: editor_review`):** Birleştirilen bölümler aynen aktarıldı. Akış ve tekrarlar için bir editör okuması önerilir.

### Yayından çıkarılan doğrulanmamış iddialar (26)
Otele gönderilecek liste: `docs/otel-dogrulama-listesi.md`. Otel bu özellikleri doğrularsa `blog-merge-plan.json > unverified_claims.patterns` listesinden ilgili ifade silinir ve `npm run blog:migrate` ile göç yeniden çalıştırılır. Tam liste: `legacy/removed-claims.json`.

Öne çıkanlar: ücretsiz Wi-Fi/internet (12), "kahvaltı dahil" (5), evcil hayvan kabulü (4), klima (2), fitness merkezi (1), kapalı otopark (1), çamaşır/ütü hizmeti (2).

## Kalan go-live engelleri
1. Blog yazılarının editör okuması (özellikle birleşen bölümler).
2. Dış cephe görselinin (`dis-cephe-gece-isiklandirma-01`) gerçek fotoğraf mı render mı olduğunun doğrulanması.
3. Politika metinlerinin düzeltilmiş halinin alınması.
