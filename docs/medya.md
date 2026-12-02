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

## Dünya haritası (ana sayfa)

Ana sayfadaki harita `src/components/WorldMap.astro` ve `src/motion/worldmap.ts` ile çizilir: düz (Natural Earth izdüşümü), vektörel, yalnızca kara parçaları. Harita kıta ve alt kıta düzeyinde 13 parçaya bölünmüştür (Kuzey Amerika batı/doğu, Güney Amerika, Avrupa, Sibirya, Afrika kuzey/güney, Asya batı/orta/güney/doğu, Güneydoğu Asya, Okyanusya). Ülkeler tek kara kütlesinde birleştirilir: ülke sınırı ya da tartışmalı sınır çizilmez, yalnızca kıyı çizgisi ve parçalar arası bölünme çizgisi görünür. Avrupa/Sibirya ayrımı Ural hattında (60°D) düz bir kesittir; her parça bir İstanbul fotoğrafı penceresidir (SVG kırpma) ve fotoğraflar rastgele, tekrarsız değişir. Parça şekilleri `src/data/world.json` dosyasındadır (Natural Earth, kamu malı; `world-atlas`, `d3-geo`, `topojson-client` geliştirme bağımlılıkları). Parçaları değiştirmek ya da yeniden üretmek için `scripts/build-world.mjs` düzenlenir ve `npm run world:build` çalıştırılır. Havuz yolları `data-pool-base` özniteliğine yazılır (önizleme dağıtımı alt dizin önekini yalnızca `="/..."` biçimindeki özniteliklere ekler; JSON içine gömülen yol önek almaz ve görseller yüklenmez). Fotoğraf havuzu `WorldMap.astro` içindeki `POOL` dizisidir (yalnızca `ist-` İstanbul görselleri); harita alanında ayrıca kredi gösterilmez; fotoğrafçı kredileri sitenin diğer bölümlerindeki kredi gösterimlerinde yer alır. Harita her ekranda kaydırmasız, ekran genişliğine sığar. Her parçanın fotoğrafı, parçanın ekranda kapladığı boyuta ve ekran yoğunluğuna göre 480/960/1600 px WebP seçilerek istenir (bulanıklık yok); yeni fotoğraf yüklenip çözülmeden gösterilmez ve eskisi yenisi tamamen görününce kapanır (boş parça yok); harita ilk fotoğrafların tamamı hazır olunca açılır; döngü sürekli sürer. Veri tasarrufu, 2G ve azaltılmış hareket açıkken değişim yapılmaz.

## Görsel yükleme performansı

- Sayfa üstündeki görseller `eager` ve `fetchpriority=high` taşır (sayfa kahramanı, oda ve yazı kapakları, Odalar'da ilk iki satır, Blog'da öne çıkan yazı); diğerleri `lazy`.
- Anasayfa oda şeridi, bölüme 1500 px kala bütün kapaklarını ister; yatay kaydırmada geç belirme olmaz.
