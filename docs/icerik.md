# İçerik, blog ve SEO/GEO

Site metinleri ve blog yazıları bu belgedeki kurallara göre yazılır. Otel bilgisi için tek kaynak [otel-bilgileri.md](otel-bilgileri.md)'dir; orada olmayan olgu yazılmaz.

## Yazım ilkeleri

- Kısa, somut, olgusal yaz; bir cümle bir bilgi taşır. Fiil kullan, ünlem kullanma.
- Okurun o anki durumundan başla (yorgunluk, randevu telaşı, yıl dönümü). Oda ayrıntısı yalnızca bu duruma hizmet ediyorsa girer; eşya zorla yerleştirilmez. Her cümle için sor: okur o anda bunu gerçekten yapar ya da ister mi? Hayırsa çıkar.
- Üstünlük ve kanıtsız iddia yok ("en iyi", "en merkezi", "5 yıldız").
- Kaçınılacak kalıplar: unutulmaz, eşsiz, ayrıcalıklı, büyüleyici, kusursuz, "sizi bekliyor", "keşfedin", "konforun adresi", "her şey düşünülmüş"; üçlü sıfat dizileri; her paragrafı özetleyen cümle; "sonuç olarak" kapanışı.
- Otelin yapmadığını açıkça söyle (akşam yemeği yok, tıbbi hizmet yok, kahvaltı ücretli). Başka işletmeyi kötüleme. "Kime uygun, kime uygun değil" de.
- Hasta ve vize metinlerinde okuru tedirgin eden varsayım yazma.
- Yazım: tipografik kesme işareti (’) ve tire (–) tutarlı; yazı başına tek vaat ve tek açı.

## Marka cümleleri

Marka fikri: **her konuk, nedenini bilmesek de, konforlu, güvenli ve huzurlu bir konaklama yaşar; dönmek ve bir yakınına anlatmak ister.** Dört söz: konfor, güven, huzur, özen. Beşincisi: her gelişte yeni bir rota.

- **Slogan (ana sayfa H1, tek satır, alt başlık yok):** "Her {an} {eylem} değer bir İstanbul." Örnek: "Her konaklamanızda anlatmaya değer bir İstanbul."
  - **An:** konaklamanızda / yolculuğunuzda / ziyaretinizde / dönüşünüzde / gelişinizde / seyahatinizde / tatilinizde / kaçamağınızda / misafirliğinizde.
  - **Eylem:** anlatmaya / paylaşmaya / hatırlamaya / dönmeye / önermeye / yaşamaya / özlemeye / tanımaya / sevmeye / biriktirmeye.
  - **EN:** "Every {moment}, an Istanbul worth {verb}." (stay, journey, visit, return, arrival, holiday, weekend, trip, getaway / telling, sharing, remembering, reliving, recommending, returning to, missing, loving, treasuring).
- **Teknik:** gerçek (ilk) kelimeler HTML'de durur; `motion/rotator.ts` iki yuvayı **aynı anda** değiştirir: biri yukarı çıkarken öteki aşağı iner (yön her turda rastgele). Varyant uzayı iki kelime listesinin çarpımıdır, yasaklı çiftler (`bans`) çıkarılır: **Türkçe 9 × 10 − 1 = 89**, **İngilizce 9 × 9 − 1 = 80** varyant; her varyantın olasılığı eşittir (1/N). Seçim "karıştırılmış torba" ile yapılır: her tur her geçerli çift rastgele sırayla tam bir kez gösterilir, torba bitince yeniden karıştırılır, döngü sonsuz sürer; ardışık iki çiftte iki kelime de değişir. Her yuva kelimenin genişliğine uyar, böylece boşluklar eşit kalır; yazı boyutu en uzun çifte göre ölçülür ve slogan tek satırda kalır. Hareket azaltmada ve JS yokken ilk kelimeler sabit.
- **Otel bölümü (ana sayfa):** etiket "2019'dan beri" + iki kısa paragraf: ilki (büyük) "Dünyanın neresinden gelirseniz gelin, yolunuz İstanbul'da kesişir."; ikincisi açılış cümlesini (2019, otuz altı oda, yedi oda tipi; rakam yazıyla), her sebeple gelene konforlu, güvenli, huzurlu konaklamayı ve "dönmeye ve anlatmaya değer" hedefini söyler. Başlık ve metin ortalı; altında sayfa genişliğini kullanan düz dünya haritası: yalnızca kara parçaları, kıtalara ve bölgelere bölünmüş; her parça rastgele değişen bir İstanbul fotoğrafı penceresidir, İstanbul altın noktayla işaretlidir; bir fotoğraf kaybolurken yenisi üstüne biner, parça boş kalmaz (ayrıntı: `docs/medya.md`). Tablo, konum işareti, yönlendirme bağlantısı ve görsel altı yazı yok.
- **Kurallar:** "en" üstünlüğü yok; "sakin bir oda" sloganı kullanılmaz; güvenlik kamerası, kartlı giriş, ses yalıtımı iddiası yok; "dönmek isteyeceğiniz... olmayı hedefliyoruz" bir hedef cümlesidir, iddia değildir.

## Olgu kuralı

1. Her olgu cümlesi [otel-bilgileri.md](otel-bilgileri.md) ile birebir uyumlu olmalı.
2. Emin olunmayan bilgi metne girmez; [otel-dogrulama-listesi.md](otel-dogrulama-listesi.md) dosyasına soru olarak eklenir.
3. Doğrulanmamış bilgi panelde boş bırakılır; şemaya, `llms.txt`'e ve metne girmez.
4. Yeni olgu yalnızca otel onayıyla eklenir.

## Metin kontrol sırası

Her sayfa ve yazı sırayla şu gözden geçirmelerden geçer:

1. **Dil ve kurgu:** ritim, imla, tekrar ve klişe temizliği; giriş okurun durumunu söyler; otel adı ilk iki cümleden önce gelmez.
2. **Marka sesi:** sıcak, sade, abartısız ([ilkeler](#yazım-ilkeleri)).
3. **Mesaj:** arama niyetine ve seyahat evresine (araştırma → karşılaştırma → karar → varış) uygun; yazı başına tek ve baskısız çağrı; doğrudan rezervasyon avantajı "aracısız konuşabilme"dir; fiyat ve indirim rakamı yok.
4. **SEO:** [aşağıda](#seo-kuralları).
5. **Yerel bilgi:** süreler "yürüyerek yaklaşık N dakika"; vize merkezinin hangi ülkeye ait olduğu yazılmaz; çalışma saati doğrulanmadıysa "gitmeden kontrol edin"; puan yazılırsa tarih belirtilir.
6. **Olgu denetimi:** her olgu cümlesi [otel-bilgileri.md](otel-bilgileri.md) ile karşılaştırılır.

**Yazı kontrol listesi:** açı ayrışıyor mu · duygudan mı başlıyor, eşya zorla girmiş mi · her olgu otel bilgilerinde var mı · yasak kalıp yok · evre ve tek çağrı · title, description, iç bağlantı, SSS · bağlantılar var olan adrese gidiyor · emin olunmayan bilgi çıkarıldı mı.

## SEO kuralları

- `seo_title` 50–60, `description` 140–160 karakter; gövdede H1 yok.
- Ana anahtar kelime ilk paragrafta ve en az bir H2'de doğal geçer.
- En az 3 iç bağlantı: oda ya da sayfa, kümeden bir yazı, başka kümeden bir yazı.
- 3–4 soruluk SSS (H3 soru); görsel `data-media` ile.
- Slug değişmez; gerekirse `blog-redirects.json` ile 301.
- Aynı arama niyetine yazan yazılar farklı açı taşır ve birbirine bağlanır.

## Blog mimarisi

52 TR + 52 EN yazı; her kümede bir köşe taşı ve ona bağlanan destek yazıları. Kümeler: jakuzili/suit, günlük ve kısa konaklama, genel "Şişli otel", rezervasyon, iş seyahati, apart/pansiyon/uzun kalış ve yerel rehberler (vize, hastane, akşam planı, ilk kez gelenler, nerede yenir, günlük ihtiyaçlar, müzeler, sinema, çocuklar, canlı müzik, escape room, oyun kafeleri, tek başına gelenler, hafta sonu, İstiklal, Sultanahmet, çarşılar, Boğaz, AVM günü). Kapak görseli her yazıda benzersizdir.

Kayıt alanları (`posts.json` / `posts.en.json`): `slug, url, kind, cluster, title, seo_title, description, published, modified, cover, related_route, words, summary, body`; EN kayıtlarında ayrıca `tr_slug`, `lang`. `modified` yalnızca gerçek değişiklikte güncellenir.

## Blogda mekân bağlantıları

Yazıda geçen işletme ve yer adları otelden Google Haritalar yol tarifine bağlanır (`frontend/src/data/venues.json` ve `src/lib/content.ts` içindeki `linkVenues`). Yürüme için `walking`, uzak yerler için `transit` kullanılır; her paragrafta ve liste öğesinde ilk geçiş bağlanır. Yeni mekân yazıya girerse sözlüğe de eklenir; yanlış işletmeye giden sorgu düzeltilir.

## GEO / AEO (yapay zekâ ve cevap motorları)

- **Blog yazısı:** başta "Kısaca" cevap kutusu, görünür SSS, `FAQPage` ve `speakable` şeması, 4+ başlıkta içindekiler, `BlogPosting` ve `BreadcrumbList`. SSS gövdedeki "Sık sorulan sorular" bölümünden üretilir (`faqOf`).
- **Sayfalar:** FAQPage şeması `site.json → faqs` kayıtlarından; oda sayfalarında `HotelRoom` (ölçü, kapasite, yatak, olanaklar); otel `Hotel/LodgingBusiness`. İşaretlenen her bilgi sayfada görünür olmalı; otelin kendi yorumları `aggregateRating` olmaz.
- **llms.txt ve llms-full.txt:** `src/lib/llms.ts` ile site verisinden üretilir, elle düzenlenmez.
- **Tutarlı varlık adları:** "The Bold Hotel Şişli", "Şişli-Mecidiyeköy metro istasyonu", oda adları `site.json` ile birebir.
- **Alıntılanabilirlik:** sayfa ve yazı ilk 40–60 kelimede soruyu yanıtlar; sayı, saat ve süre somuttur; olgu başka yerde çelişmez.
- **Ölçüm:** 40 sorguluk set, 4., 8. ve 12. haftada; panel → AI görünürlüğü.

## Yerel arama (blog dışı)

Google İşletme Profili: kategori, fotoğraf, yorum yanıtları ve hizmet listesi güncel tutulur. `Hotel` yapılandırılmış verisindeki olanaklar [otel-bilgileri.md](otel-bilgileri.md) ile aynı kalır.

## Aylık ve üç aylık bakım

- **Aylık:** blog ve rehber güncellemesi, yorum yanıtları, AI görünürlük raporu, Core Web Vitals ve bağlantı raporu.
- **Üç ayda bir:** çevre taraması (yeni açılan, kapanan, taşınan işletmeler; mesafe ve puanlar), içerik tazeleme, bağımlılık güncellemeleri.
