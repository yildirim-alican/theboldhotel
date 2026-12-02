# Otelden doğrulanacaklar

Bu liste, sitede yayınlanmadan önce otel yönetiminden teyit edilmesi gereken açık soruları içerir. Cevaplanan maddeler [otel-bilgileri.md](otel-bilgileri.md) dosyasına taşınır ve buradan silinir. "Evet" denen bilgi sitede, `Hotel` şemasında ve `llms.txt` içinde yayınlanır; "Hayır" denen bilgi yayınlanmaz, gerekirse SSS'te açıkça belirtilir.

**Nasıl doldurulur:** her satırda Evet / Hayır / Kısmen yazın; ücret, saat ya da koşul varsa Not sütununa ekleyin.

## A. Hizmetler

| # | Soru | Not |
|---|---|---|
| A1 | Wi-Fi ücretsiz mi? Hız (Mbps) biliniyorsa yazın. | |
| A2 | Kişi başı kahvaltı ücreti sitede gösterilsin mi? | Ücret: |
| A3 | Kahvaltının odaya servis ücreti var mı? | |
| A4 | Evcil hayvan kabul ediliyor mu? Boyut ya da tür sınırı, ek ücret? | |
| A5 | Fitness merkezi ya da spor salonu var mı? | |
| A6 | Otopark otelin kendi otoparkı mı, anlaşmalı mı? | |
| A7 | Havalimanı transfer ücretleri (İST / SAW) sitede gösterilsin mi? | Ücret: |
| A8 | Ayakkabı süngeri var mı? | |
| A9 | Çay-kahve istasyonu gün boyu ücretsiz mi? | |
| A10 | Saç kurutma makinesi odalarda var mı? | |
| A11 | Sigara içilebilen oda var mı? | |
| A12 | Engelli misafirler için uygun oda ya da asansör erişimi var mı? Asansör var mı? | |

## B. Odalar

| # | Soru | Not |
|---|---|---|
| B1 | Double Standart odada çift kişilik yatak mı, iki ayrı yatak seçeneği de var mı? | |
| B2 | Deluxe odanın yatak düzeni nedir? | |
| B3 | Deluxe odada talep üzerine eklenen kişi için ücret var mı? | |
| B4 | Triple oda için ayrı fotoğraf var mı? (Şu an Twin fotoğrafı kullanılıyor.) | |
| B5 | Her oda tipinin HMS oda kodu | |
| B6 | Aile odası ya da birbirine bağlantılı odalar var mı? | |

## C. Konaklama kuralları ve fiyat

| # | Soru | Not |
|---|---|---|
| C1 | Giriş 14:00 / çıkış 12:00 doğru mu? | |
| C2 | Erken giriş ve geç çıkış mümkün mü? Ücreti? | |
| C3 | Gecelik fiyat aralığı (en düşük – en yüksek) | |
| C4 | İptal politikası (kısa özet) | |
| C5 | Çocuk politikası (yaş, ek yatak, bebek yatağı) | |
| C6 | Kabul edilen ödeme yöntemleri | |
| C7 | Personelin konuştuğu diller | |
| C8 | Telefon ve WhatsApp gece de yanıtlanıyor mu? (Resepsiyonun 7/24 açık olduğu doğrulandı.) | |

## D. Kurumsal sayfa: sağlık turizmi bölümü

Hastane bilgisi, siz doğrulayana kadar Kurumsal sayfasında temkinli yazılır (yalnızca doğrulanmış yürüme süresi).

| # | Soru | Not |
|---|---|---|
| D1 | Misafirlerin en sık gittiği hastane ve klinikler (en az 4) ve otelden araçla süre | |
| D2 | Otel ile hastane arasında transfer yapılıyor mu? Ücreti? | |
| D3 | Uzun konaklama indirimi var mı? Kaç geceden itibaren? | |
| D4 | Tercüman ya da asistan yönlendirmesi yapılabiliyor mu? | |
| D5 | Hasta için özel diyet ve yemek talebi karşılanabiliyor mu? | |
| D6 | Sağlık Turizmi Yetki Belgesi var mı? Numarası? | |
| D7 | Anlaşmalı hastane ya da aracı firma var mı? | |

## E. Körfez, Orta Doğu ve aile misafirleri

Arapça ve Farsça sayfalar için gerekli.

| # | Soru | Not |
|---|---|---|
| E1 | Kahvaltıda helal ürün garantisi var mı? | |
| E2 | Odalarda kıble yönü işareti ya da seccade talebi karşılanıyor mu? | |

## F. Belgeler, görseller ve hesaplar

| # | Konu | Not |
|---|---|---|
| F1 | Turizm Bakanlığı belge numarası ve türü | |
| F2 | Resmi yıldız sınıflandırması var mı? (Yoksa sitede yıldız iddiası yazılmaz.) | |
| F3 | Bina dış cephesinin gece görseli (`theboldhotel-kac-yildiz.jpg`) gerçek fotoğraf mı, render mı? Render ise `media.json` içinde belirtilir ya da galeriden çıkarılır. | |
| F4 | "Sürdürülebilir Satın Alma" ve "Çevre ve Atık Yönetimi" politika metinlerindeki yazım hataları (bitişik/yanlış sözcükler) düzeltildi (2026-12-02); anlam değişmedi. Otel metni son kez onaylasın. Dosya: `frontend/src/data/seed/policies.json`. | |
| F5 | GTM'deki Google Ads hesabı (`AW-11230636686`) hâlâ kullanılıyor mu? Kullanılmıyorsa etiket silinir ve CSP'den `doubleclick` / `googlesyndication` alanları kaldırılır. | |
| F6 | HMS online rezervasyon adresi ve sorumlu firma iletişim bilgisi | |
| F7 | Logonun vektör dosyası (AI, SVG ya da PDF) | |
| F8 | Booking.com, Expedia, TripAdvisor ve Google İşletme Profili bağlantıları (ad, adres ve telefonun aynı olduğundan emin olmak için) | |

## G. Konum ve çevre

| # | Soru | Not |
|---|---|---|
| G1 | Yürüme süreleri ve otel koordinatı doğru mu? Süreler OpenStreetMap yaya rotasından hesaplandı; OSM'de "No:28" adres kaydı yok. Kapıdan metro girişine gerçek süre nedir? Düzeltme `site.json → places[].walk_min` ve metin/SSS içinde yapılır; harita `npm run map:build` ile yenilenir. | |
| G2 | Blogda işletme adlarının (Escapist, Babylon, Nardis Jazz Club, Zorlu PSM, Bowl Room, Goblin Oyun Kulübü, kafe ve restoranlar) anılması ve haritaya bağlanması için otel onayı var mı? Yazılarda "önerilen yer" dili yok; yalnızca bilgi ve yol tarifi bağlantısı. | |
| G3 | "Gece geç dönseniz de resepsiyon 7/24 açık" ve "konumunuzu bir yakınınızla paylaşın" ifadeleri yeni yazılarda geçiyor; otel itiraz eder mi? | |
| G4 | Mayadroom (yürüyerek yaklaşık 7 dk) Konum sayfasında ve `llms.txt` içinde kalsın mı? Ana sayfadan çıkarıldı. | |

### Mekân bilgileri (web taramasından; otelden alınmış bilgi değildir)

Yazılarda fiyat, kesin seans ve çalışma saati yazılmaz; okur işletmenin kendi sayfasına yönlendirilir. Aşağıdakilerin güncelliği kontrol edilmelidir.

| # | Mekân ve bilgi | Kaynak |
|---|---|---|
| H1 | **Escapist** (Trump Towers AVM B4): hâlâ açık mı? Beş oda, TR/EN anlatım, seans yaklaşık 60 dk, 2–5 oyuncu, grup VR 13 yaş ve üzeri | Time Out, oyun inceleme siteleri |
| H2 | **Babylon** (Bomontiada): canlı müzik salonu olarak çalışıyor mu? Otele kuş uçuşu yaklaşık 2 km | Çevre taraması |
| H3 | **Zorlu PSM** yaklaşık 23 dk yürüme; İstanbul Caz Festivali (haziran sonu – temmuz başı) ve Akbank Caz Festivali (ekim) takvimi hâlâ geçerli mi? | İKSV, Akbank Sanat |
| H4 | **Nardis Jazz Club** (Galata Kulesi yakını): kapasite yaklaşık 120, hâlâ açık mı? | Cornucopia etkinlik listesi |
| H5 | **Bowl Room** (İstiklal Caddesi): dokuz hatlı bowling, hâlâ açık mı, hat ayırtılıyor mu? | Time Out İstanbul |
| H6 | Kutu oyunu: Kadıköy'de Goblin Oyun Kulübü ve Meetup buluşmaları doğru mu? Otel çevresinde doğrulanmış bir oyun kafesi bulunamadı; yazıda bu açıkça söyleniyor. | Kafe rehberi, Meetup |
| H7 | Genel bilgiler: Pierre Loti'ye teleferikle çıkılması, Kız Kulesi'ne tekne, Emirgan'da bahar lalesi, Çamlıca Kulesi'nin Anadolu Yakası'nda olması | Genel bilgi |
| H8 | Yazılardaki harita bağlantıları (`frontend/src/data/venues.json`) doğru işletmeye gidiyor mu? Birkaçını elle açıp kontrol edin. | |

Bulunamayan ya da eklenmeyen yerler: Atatürk Orman Çiftliği ve MaltepePort (ad ve konum teyidi bekleniyor).

## Cevapları işleme

| Cevap | Yapılacak |
|---|---|
| A, B (evet) | Panel → Odalar / olanaklar; `site.json` ile birlikte [otel-bilgileri.md](otel-bilgileri.md) güncellenir |
| A, B (hayır) | Bilgi yayınlanmaz; gerekirse SSS'e "Otelimizde … bulunmamaktadır" eklenir |
| C | Panel → Ayarlar (`checkin_time`, `checkout_time`, `price_range`) |
| D | Panel → Yerler (`Hospital`, `drive_min`, koordinat); sağlık turizmi sayfası metni |
| E | Arapça ve Farsça içerik için gereksinim |
| F | İlgili dosya satırlarda belirtilmiştir |

## H. Kapasite ağı ve konaklama garantisi

Kurumsal sayfasındaki "Büyük gruplarınız için kapasite ve konaklama garantisi" bölümü için. Ayrıntı: [kurumsal-konumlandirma.md](kurumsal-konumlandirma.md).

| # | Soru | Not |
|---|---|---|
| K1 | Ağdaki otellerin adı ve kategorisi nedir? İleride sayfada anılsın mı? | |
| K2 | Anlaşmalar yazılı mı? Kontenjan hangi dönemler ve ne kadar süre için geçerli? | |
| K3 | "Aynı koşullar" neyi kapsıyor: oda tipi, fiyat, kahvaltı, iptal, giriş/çıkış saati? | |
| K4 | "Aynı kalite" ölçütü nedir (yıldız ya da kategori)? | |
| K5 | "100 odaya kadar" ağın tamamı için üst sınır mı, her tarih için ayrılabilir kontenjan mı? | |
| K6 | Konuk sayısı (yaklaşık 200) oda tiplerinin dengeli dağıldığı varsayımıyla hesaplandı; ağdaki dağılım benzer mi? | |
| K7 | Konukların transferi, karşılanması ve faturalandırması nasıl işliyor? | |
| K8 | Metinde "garanti" sözcüğü için hukuki görüş alındı mı? Alınmadıysa "güvence" ya da "planlı kapasite" kullanılır. | |
| K9 | "Tek muhatap" ifadesi (talep bize iletilir, yerleşim planını biz paylaşırız) doğru mu? | |
