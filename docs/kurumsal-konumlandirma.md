# Kurumsal sayfa: konumlandırma, kapasite ve konaklama garantisi

Bu belge, Kurumsal sayfasının (`/kurumsal`) ortaklık sunumu olarak nasıl kurulduğunu ve "Kapasite ve konaklama garantisi" bölümünün neden ve nasıl o şekilde yazıldığını anlatır. Hedef kitle: hastane, klinik, estetik ve güzellik merkezleri; acenta ve tur operatörleri; şirketler.

## 1. Otelin kapasite ağı (otel yönetimi beyanı, 2026-12-02)

- The Bold Hotel Şişli: 36 oda.
- Otel ağı: yakın mesafedeki anlaşmalı oteller. Ağla birlikte **100 odaya kadar** kapasite sunulabiliyor.
- Birden fazla şirket ya da acentayla çalışıldığında ve kapasite aştığında konuklar ağdaki otellerde **aynı koşullar ve kalitede** konaklatılır; kontenjan sağlanır.
- Sayfada otel sayısı, tek tek oda sayıları ve mesafe **belirtilmez** (otel isteği, 2026-12-02): "otel ağımız" denir.
- **Konuk sayısı** oda tiplerinin kişi kapasitelerinin ortalamasından hesaplanır (Single 1, Triple 3, diğerleri 2; ortalama 2). Dengeli dağılım varsayımıyla 36 oda yaklaşık 70, 100 oda yaklaşık 200 konuk eder. Sayfada "yaklaşık" yazar; hesap `Corporate.astro` içindeki `NETWORK` ve `guests()` ile yapılır, oda kapasiteleri değişirse kendiliğinden güncellenir.

Anlaşmalar yazılı değilse ya da koşullar netleşmediyse **garanti** sözcüğü yayından önce hukuki olarak gözden geçirilmelidir (bkz. bölüm 5).

## 2. Piyasada bu konu nasıl anlatılıyor

Aramada otel markalarının "ortaklık ağıyla kapasite garantisi" biçiminde pazarladığı doğrudan bir örnek bulamadık; benzer vaatler iki yerde görünüyor: **büyük zincirlerin rezervasyon garantileri** ve **grup/etkinlik taşma (overflow) hizmetleri**. Çıkarımlar:

| Gözlem | Kaynak | Bize ne söylüyor |
|---|---|---|
| Zincirler, oda bulunamazsa yakın ve **eşdeğer** bir otelde konaklamayı garanti olarak sunuyor (Marriott "Ultimate Reservation Guarantee", Hyatt "Guest Guarantee", IHG). Koşullar çoğunlukla açıkça yazılı. | [Marriott](https://marriott.com/loyalty/member-benefits/guarantee.mi), [özet karşılaştırma](https://thepointsguy.com/guide/getting-walked-from-a-hotel-compensation/) | Vaat **somut ve koşullu** yazılıyor: ne sağlanıyor, kim için, hangi koşulda. Belirsiz "garanti" güven vermiyor. |
| Sektör bu durumu "walk" (misafiri başka otele gönderme) olarak anıyor; oteller bunu daha yumuşak "relocation" diye adlandırıyor. | [Cvent](https://cvent.com/en/blog/events/hotel-walk-policy-defined) | Kurumsal metinde bu olumsuz çağrışımlı terimlerden kaçınılır; biz "kapasite ve konaklama güvencesi" diyoruz. |
| Yakın otellerle **önceden yapılmış taşma anlaşmaları**, yoğun dönemde birbirinin misafirini ağırlamak için öneriliyor. | [SiteMinder](https://www.siteminder.com/r/hotel-overbookings-pros-and-cons-strategy/) | Bizim ağımız bu uygulamanın görünür ve pazarlanabilir hâli: sürpriz olarak değil, **baştan planlanmış** kapasite. |
| Grup organizatörleri için sözleşmeli oda bloğu ve taşma odaları **tek yerden** yönetiliyor. | [Cvent Passkey](https://release.cvent.com/eventmanagement/board/copy-of-1-copy-this-template-3), [San Francisco Travel](https://www.sftravel.com/housing-and-accommodations?lv=1&mbc=accomsf) | Acentanın istediği şey: **tek muhatap**. Talebi bize iletsin, yerleşimi biz yönetelim. |
| "Eşit ya da daha iyi kalite" ifadesi sözleşmelerde ve tüketici rehberlerinde standart ölçüt. | [ABTA](https://www.abta.com/news/hotel-overbookings-why-does-it-happen), [The Points Guy](https://thepointsguy.com/guide/getting-walked-from-a-hotel-compensation/) (IHG: aynı ya da daha yüksek standart) | Bizim "aynı koşullar ve kalite" vaadimiz sektör diliyle uyumlu; ama **eşdeğerlik ölçütü** (yıldız/kategori, oda tipi) tanımlı olmalı. |
| Şikâyetlerin başlıca sebebi alternatif otelin **uzak** ya da **düşük kalite** olması. | [Which?](https://www.which.co.uk/news/article/hotel-chains-overbooking-and-sending-guests-away-aoukE1H3dlwM), [TravelSort](https://travelsort.com/getting-walked-from-hotel-compensation/) | Bizim güçlü yanımız **yakın mesafe ve aynı kalite standardı**; ikisini birlikte vaat etmek farkı yaratır (mesafe rakamı sayfada verilmez). |
| Bir otel yazılımı "alternatif konaklama"yı aynı gruptaki başka otele yönlendirme olarak sunuyor. | [Bookassist](https://go.bookassist.com/en/knowledge/what-is-alternative-accommodations) | Ağ fikri yeni değil; fark yaratan, **adı, mesafesi ve koşulu** açıkça söylemek. |
| Sağlık turizminde otel ile klinik/hastane arasındaki düzen, refakatçi konaklaması ve yedek düzenlemeler (ör. yedek transfer) kurumların aradığı güvence. | [Abu Dhabi DoH](https://www.doh.gov.ae/-/media/DF2C78D3F36B48169AA386F71408BBC1.ashx) | Sağlık kuruluşları için "refakatçi sayısı artsa bile aynı bölgede konaklama" güçlü bir mesaj. |

**Sınırlar:** Kaynakların çoğu tüketici ve sektör haberi; hukuki metin değil. Türkiye mevzuatı ve sözleşme dili için ayrıca bir hukukçu görüşü gerekir.

## 3. Konumlandırma

**Müşterinin sorunu:** Acentalar, tur şirketleri ve firmalar için büyük gruplarda tek otelin kapasitesi çoğu zaman yetmez. Misafirler farklı noktalardaki otellere dağılır; rezervasyon, ulaşım ve iletişim yönetimi zorlaşır. Bu, araştırmada da görülen grup yerleştirme (group housing) ve taşma (overflow) hizmetlerinin var olma sebebi.

**Fırsat:** Bu krizi "kapasite ve konaklama garantisi" olarak çözüm hâline getiriyoruz: otel ağımızla 100 odaya kadar, aynı koşullar ve aynı kalite standardıyla, tek planla.

**Ana fikir:** "Grubunuz büyüse bile tek plan, tek muhatap, aynı kalite."

**Kalite ve marka dengesi:** Vaat kapasiteyi büyütür, standardı düşürmez. Bu yüzden metinde şunlar birlikte yer alır: aynı koşullar ve kalite standardı, dengeli yerleşim, yakın mesafe, tek muhatap. "Ucuz kapasite", "her şey olur", "sınırsız" gibi dil kullanılmaz.

**Dört ilke (sayfada ve iletişimde aynı):**
1. **Tek plan, tek muhatap:** rezervasyon, yerleşim ve iletişim bizim üzerimizden.
2. **Aynı koşullar, aynı kalite:** ağdaki konaklamalar aynı koşullar ve kalite standardıyla sunulur.
3. **Dengeli yerleşim:** grubun yapısına göre tek kişilik, çift kişilik, twin, triple ve suit odalar dengeli dağıtılır.
4. **Grup dağılmaz:** yakın mesafedeki otellerde planlanır; ekip aynı bölgede kalır.

**Dil:** Sakin, somut, abartısız. Rakamlar "yaklaşık"; otel adı, otel sayısı ve mesafe verilmez.

**Kitleye göre vurgu:**

| Kitle | Aradığı | Mesaj |
|---|---|---|
| Acenta ve tur operatörleri | Büyük grubu tek yerden yönetmek | "Grubunuzu dağıtmadan, tek planla, aynı kalitede." |
| Şirketler | Ekip büyüdüğünde aynı standart | "Çalışanlarınız aynı bölgede, aynı koşullarda kalır." |
| Sağlık kuruluşları | Hasta ve refakatçi sayısı belirsizliği | "Refakatçi sayısı artsa bile konaklama aynı bölgede çözülür; otel tıbbi hizmet vermez." |

## 4. Sayfada kullanılan ifadeler

**TR başlık:** Büyük gruplarınız için kapasite ve konaklama garantisi. Yazılı anlaşma netleşmezse "güvence" ya da "planlı kapasite" kullanılır.
**TR giriş:** "Büyük bir grubu tek otelde toplamak çoğu zaman mümkün olmaz; misafirler farklı noktalara dağılır, yönetim zorlaşır. Otel ağımızla gruplarınızı aynı koşullar ve aynı kalite standardıyla, tek planla ağırlıyoruz."
**Rakam kutuları:** 36 oda, yaklaşık 70 konuk (The Bold Hotel Şişli) → 100 odaya kadar, yaklaşık 200 konuk (otel ağımızla birlikte).
**EN:** "A large group rarely fits in a single hotel; guests end up in different places and the group becomes hard to manage. With our hotel network we host your groups on the same terms and at the same quality standard, under one plan."

**Kaçınılacaklar:** "overbooking", "walk", "yer yok", "kesin garanti", otel adı, otel sayısı, mesafe/dakika, fiyat/indirim, "aynı fiyat" (koşul tanımı netleşmeden).

## 5. Yayından önce otelden teyit edilecekler

Bu liste `docs/otel-dogrulama-listesi.md` içine de eklendi (H bölümü).

1. Ağdaki otellerin **adı, kategorisi** ve ileride sayfada anılıp anılmayacağı. (Şu an anılmıyor.)
2. Anlaşmalar **yazılı mı**, kontenjan hangi dönemler ve ne kadar süre için geçerli?
3. "**Aynı koşullar**" tam olarak ne demek: oda tipi, fiyat, kahvaltı, iptal, giriş/çıkış saati?
4. "**Aynı kalite**" ölçütü ne (yıldız ya da kategori)?
5. **100 odaya kadar** ağın tamamı için üst sınır mı, her tarih için ayrılabilir kontenjan mı?
6. **Dengeli yerleşim** varsayımı (oda tiplerinin ağda da benzer dağıldığı) doğru mu? Konuk sayısı bu varsayımla hesaplanıyor.
7. Konukların **transferi**, karşılanması ve faturalandırması nasıl işliyor?
8. Metindeki "garanti" sözcüğü için hukuki görüş. Yazılı anlaşma yoksa "güvence" ya da "planlı kapasite" kullanılır.
9. "Tek muhatap" ifadesi doğru mu: talep bize iletilir, yerleşim planını biz paylaşırız?

## 6. Notlar

- Kapasite rakamları `Corporate.astro` içindeki tek bir `NETWORK` nesnesinden okunur (kendi odalarımız `site.json`'dan, ağ toplamı 100); kesin rakamlar gelince tek yerden güncellenir.
- Sayfadaki tablo ve metinler yalnızca otelin mevcut imkânlarını anlatır; "ücretli/ücretsiz" denmez (anlaşmalar kahvaltılı ya da kahvaltısız olabilir).
