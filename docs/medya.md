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

Ana sayfadaki harita `src/components/WorldMap.astro` ve `src/motion/worldmap.ts` ile çizilir: düz (Natural Earth izdüşümü), vektörel, yalnızca kara. **Gerçek ülke sınırları** ince çizgiyle gösterilir (Natural Earth 110m, kamu malı); harita kıtalara ya da ülkelere bölünmez. Fotoğraflar ülkelere değil, **8 sütun × 6 satır, boşluksuz bir ızgaraya** oturur ve tüm karaların birleşimiyle maskelenir (SVG kırpma); üzerinde kara olmayan hücreler çizilmez (38 hücre). Şekiller `src/data/world.json` dosyasındadır; yeniden üretmek için `scripts/build-world.mjs` (`npm run world:build`; `world-atlas`, `d3-geo`, `topojson-client` geliştirme bağımlılıkları).

Fotoğraf havuzu `WorldMap.astro` içindeki `POOL` dizisidir (yalnızca `ist-` İstanbul görselleri); havuz yolları `data-pool-base` özniteliğine yazılır (önizleme dağıtımı alt dizin önekini yalnızca `="/..."` biçimindeki özniteliklere ekler; JSON içine gömülen yol önek almaz ve görseller yüklenmez). Harita alanında ayrıca kredi gösterilmez; fotoğrafçı kredileri sitenin diğer bölümlerindeki kredi gösterimlerinde yer alır.

Harita her ekranda kaydırmasız, ekran genişliğine sığar. Her hücrenin fotoğrafı, hücrenin ekranda kapladığı boyuta ve ekran yoğunluğuna göre 480/960/1600 px WebP seçilerek istenir (bulanıklık yok). Fotoğraflar rastgele ve tekrarsız, sürekli değişir: hücrede iki katman vardır; alttaki yeni fotoğrafı alır, üste çıkar ve belirir, eski katman hiç gizlenmez (hücre bir an bile boş görünmez); yeni fotoğraf yüklenip çözülmeden gösterilmez. Harita ilk fotoğrafların tamamı hazır olunca açılır. Veri tasarrufu, 2G ve azaltılmış hareket açıkken değişim yapılmaz.

### Türkiye'ye tıklayınca: İstanbul'a sinematik yaklaşma (Three.js)

Haritada Türkiye'ye (ya da altındaki "İstanbul'a yaklaş" düğmesine; klavyede Enter/Boşluk) basılınca tam ekran bir katman açılır: dünya haritası → Türkiye → İstanbul (Galata Kulesi fotoğrafı, CC0, tam kare) → The Bold Hotel'in çevresi. Kamera **dolly zoom** (Vertigo) yapar: hedefe yaklaşırken görüş açısı 38° → 68° → 42° arasında gidip gelir ve perspektif gerilir. Süre yaklaşık 10,5 sn; **Atla** sona sarar, **Esc / Kapat** çıkar. Sonunda otel kartı (adres, yol tarifi, Konum sayfası bağlantısı) görünür.

- Kod: `src/motion/world-dolly.ts` (tetikleme, erişilebilirlik, geri dönüşler) ve `src/motion/world-dolly.gl.ts` (sahne). Three.js yalnızca bu etkileşimde dinamik olarak yüklenir (ana sayfa paketine girmez).
- Dünya dokusu, sayfadaki haritada o an görünen fotoğraflarla çizilir (süreklilik). Otel çevresi, `src/data/map-geo.json` (OpenStreetMap, ODbL) verisinden üretilen yol dokusu ve 3B binalardır; bina yükseklikleri **yaklaşık ve görsel amaçlıdır**, gerçek değildir. Katmanda "© OpenStreetMap contributors" atfı gösterilir.
- WebGL yoksa, veri tasarrufu / 2G açıksa ya da yükleme başarısız olursa doğrudan Konum sayfasına gidilir. Hareketi azalt açıkken animasyon oynatılmaz; son kare ve kart gösterilir.

## Görsel yükleme performansı

- Sayfa üstündeki görseller `eager` ve `fetchpriority=high` taşır (sayfa kahramanı, oda ve yazı kapakları, Odalar'da ilk iki satır, Blog'da öne çıkan yazı); diğerleri `lazy`.
- Anasayfa oda şeridi, bölüme 1500 px kala bütün kapaklarını ister; yatay kaydırmada geç belirme olmaz.
