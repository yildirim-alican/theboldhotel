# Medya hattı

## Kaynak ve çıktı

- **Ham fotoğraflar** `frontend/media-source/` altındadır (8K, yaklaşık 600 MB) ve **depoya girmez** (`.gitignore`). Şehir görselleri `media-source/city/` içindedir.
- **Yayın varyantları** `frontend/public/media/` ve `src/data/media-index.json` dosyalarındadır; bunlar depoya girer. Yeni üretilen dosyalar `git add` ile eklenmelidir.
- Oda tipi klasörleri oda numaralarını taşır.

## Manifest

`src/data/seed/media.json` kaydı: `{ id, folder, source, focus, tr, en, featured, credit? }`.

- `tr` / `en`: 8–16 kelimelik alt metin; "görsel" ya da "resim" kelimesi geçmez. Alt metin konum son ekini taşır (`– Mecidiyeköy, Şişli, İstanbul`); anahtar kelime doldurulmaz.
- Eski dosya adı varsa `legacy` alanına yazılır; 301 yönlendirmeleri buradan üretilir.

## Üretim

```bash
cd frontend
npm run media:build      # yalnızca yeni ya da değişen kaynaklar
npm run media:rebuild    # hepsini zorla yeniden üretir
```

Yön düzeltilir, sRGB'ye çevrilir, EXIF/GPS silinir; 480, 960, 1600 ve 2400 px genişliklerde AVIF + WebP + kanonik JPEG üretilir. Dosya adı: `the-bold-hotel-<konum>-<kimlik>`. Kaynak dosyası eksik kayıt dizinden düşer; bu yüzden **tüm kaynaklara sahip olmayan bir makinede `media:build` çalıştırılmaz**. Yeni görsel, kaynakların bulunduğu makinede eklenir.

## Seçim ve kadraj

- Aynı açının tekrarında yalnızca en yüksek skorlu kare kullanılır (`scripts/score-media.py`). Skoru 45'in altında, bulanık ya da 2000 px altındaki kareler yayına alınmaz.
- Oda kapağı: yatağın açılı göründüğü geniş kadraj. Banyo ve yakın plan kapak olmaz.
- Fotoğraf yoksa tipografik yer tutucu kullanılır; başka odanın fotoğrafı gösterilmez.

## Şehir görselleri ve lisans

- Yalnızca Wikimedia Commons'tan CC0, kamu malı ya da atıflı (CC BY, CC BY-SA) görseller kullanılır.
- `media.json → credit` (yazar, lisans, kaynak bağlantısı) zorunludur. Sitede "Fotoğraf kredileri" bölümünde otomatik listelenir; ayrı bir kaynak tablosu tutulmaz. Atıfta yalnızca fotoğrafçının adı gösterilir.
- CC BY-SA görseller yalnızca kırpılıp yeniden boyutlandırılır.
- Tanınabilir kişi görüntüsü ya da başka şehre ait genel görsel kapak yapılmaz. Görselin konuyu gerçekten yansıttığı kontrol edilir.

## Hero videosu

`src/data/hero-clips.json` (Pexels, atıf zorunlu değil). Veri tasarrufu ve azaltılmış hareket açıkken klip indirilmez, poster kalır.

## Yeni çekim brifi

- Biçim: RAW + JPEG, uzun kenar en az 3200 px, sRGB; yatay 3:2 ve dikey 4:5 ayrı kadraj; sıcak beyaz dengesi; dikey çizgiler düz; HDR yok.
- Liste: cephe (alacakaranlık), lobi ve resepsiyon, 7 oda tipi için geniş kadraj + yatak + banyo + malzeme yakın planı, jakuzi ve mum ışığı, restoran ve kahvaltı, koridor, çevre, 10–15 sn sessiz döngülü hero videosu (en çok 3 MB), 80–120 seçilmiş kare, alt metin taslağı ve yazılı kullanım hakları.
- Kadrajda şişe, klima, kablo ve komşu tabela olmaz. Işık sıcak (3200–4000 K), yeşil mermer, meşe, kadife; ağır filtre yok.
- **Eksik:** Single, Twin, King, Triple ve restoran için yeni çekim bekleniyor.

## Küre (ana sayfa)

Ana sayfadaki küre `src/components/Globe.astro` ve `src/motion/globe.ts` ile çizilir. Kara parçalarının şekli `src/data/globe.json` dosyasındadır (Natural Earth, kamu malı; `world-atlas`, `d3-geo`, `topojson-client` geliştirme bağımlılıkları). Veriyi yeniden üretmek için: `npm run globe:build`. Fotoğraf havuzu `Globe.astro` içindeki `POOL` dizisidir: otel iç mekânları ve yalnızca CC0 / kamu malı İstanbul görselleri (kredi gerektirenler havuza alınmaz). Yeni fotoğraf eklemek için `media.json` kaydı yeterlidir; küre 960 px WebP varyantını kullanır.
