# Medya hattı

Ham fotoğraflar `frontend/media-source/` altında durur (8K, ~600 MB; **depoya girmez**, `.gitignore`'dadır). Yayın varyantları `frontend/public/media/` altında üretilir ve depoya girer.

## Klasörleme (kaynak)
Oda tipi klasörleri oda numaralarını taşır: `Standart-Double-Room 104,106,…`, `deluxe oda 101-201-301`, `deluxe king jakuzili oda 401`, `king odalar 109-209-309-409`, `single oda fotoları 105,205,305,405`, `twin odalar 102-103,…`, `lobby`. Yeni kare eklemek için dosyayı ilgili klasöre koyun ve `src/data/seed/media.json`'a kayıt ekleyin.

## Manifest (`src/data/seed/media.json`)
`{ id, folder, source, focus, tr, en, featured }` — `source`: `media-source/` altındaki göreli yol; `folder`: `public/media/` altındaki hedef (ör. `rooms/king-oda`); `focus`: `object-position` odak noktası; `tr`/`en`: 8–16 kelimelik alt metin ("görsel/resim" yok). Eski WordPress dosya adı varsa `legacy` (+`legacy_aliases`) yazılır; 301 kuralı buradan üretilir.

## Üretim (`npm run media:build`, zorla: `npm run media:rebuild`)
- Yön düzeltilir, sRGB'ye çevrilir, EXIF/GPS silinir; Lanczos3 ile 480 / 960 / 1600 / **2400** px (dikeylerde uzun kenar 2400) varyantları.
- AVIF (q60, efor 6), WebP (q82), kanonik JPEG (1600 px, q86 mozjpeg, XMP: başlık, telif, konum).
- Çıktı `the-bold-hotel-sisli-<id>-<genişlik>.<biçim>`; `src/data/media-index.json` ve `ops/htaccess/redirects-media.conf` yeniden yazılır.
- Manifestte olmayan eski çıktılar otomatik silinir (`rooms/`, `hotel/`).

## Oda ↔ görsel
`src/data/seed/site.json → rooms[].images` (ilk görsel kapak). Fotoğrafı olmayan oda (şu an Triple) tipografik yer tutucu gösterir. Dikey kareler (banyolar) listenin sonunda tutulur.

**Kapak seçim kuralı:** kapak, yatağın çapraz/açılı göründüğü ve odanın (kapı, pencere, oturma/çalışma alanı) en çok göründüğü geniş kadrajdır; banyo ve yakın plan kareler kapak olmaz. Deluxe, Triple ve Twin kapakları elle sabitlenmiştir, kural onlara uygulanmaz.

## Kalite kuralı
Kaynak uzun kenarı < 2000 px, bulanık, dağınık ya da tekrar eden kareler yayına alınmaz. Aynı kareden kopyalar (`… - Kopya`) tek kayıtla temsil edilir.

## SEO / GEO adlandırma
Dosya adı (`slug`) = `the-bold-hotel-<konum>-<kimlik>`. Odalar için konum `istanbul-sisli-mecidiyekoy` ve `avrupa-yakasi-istanbul-mecidiyekoy` dönüşümlüdür; otel/lobi için `istanbul-avrupa-yakasi-sisli`. Alt metinler TR/EN konum son ekini (`– Mecidiyeköy, Şişli, İstanbul`) taşır; JPEG XMP'sine anahtar sözcükler (İstanbul, Şişli, Mecidiyeköy, Avrupa Yakası) yazılır. Görsel sitemap `image:title/caption`, şema `ImageObject` (`keywords`, `contentLocation`), otel `containedInPlace/areaServed` ve `llms.txt` "Bölge" satırı aynı terimleri kullanır. Anahtar kelime doldurmayın: her görselde yalnızca konum bilgisi ve gerçek içerik açıklaması bulunmalıdır.

## Kadraj sıralaması
`python scripts/score-media.py` her kaynak kareye 0–100 skor verir (keskinlik %34, pozlama %22, kontrast %16, merkez %16, denge %12) ve benzer kareleri eşler. Aynı açının tekrarında yalnızca en yüksek skorlu kare tutulur; oda listeleri skora göre sıralanır, cephe/banyo kareleri sona alınır, skoru < 45 olanlar elenir. Lobi için 5 farklı açı + koridor yayındadır.
