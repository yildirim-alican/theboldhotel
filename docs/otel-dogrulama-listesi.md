# The Bold Hotel Şişli — Bilgi Doğrulama Listesi

**Kime:** Otel yönetimi / ön büro
**Neden:** Eski blog yazılarında otelin sunup sunmadığı bilinmeyen özellikler yazıyordu (örneğin fitness merkezi, kapalı otopark, evcil hayvan kabulü). Google ve ChatGPT, Perplexity gibi yapay zeka aramaları bu bilgileri otelin resmi özellikleri gibi alıntılıyor. Yanlış bir bilgi misafir şikâyetine ve olumsuz yoruma yol açabilir. Bu yüzden doğrulanana kadar yeni siteden çıkarıldılar.

**Nasıl doldurulur:**
- Her satırda **Evet** / **Hayır** / **Kısmen** işaretleyin.
- Gerekiyorsa "Not" sütununa ayrıntıyı yazın: ücret, saat, koşul vb.
- "Evet" denen özellikler sitede, Google'ın okuduğu otel bilgisinde (schema) ve yapay zeka özet dosyasında (llms.txt) yayınlanır.

---

## 0. Oda tipleri (en kritik — sitede 7 tip yayında)
Oda ölçüleri otelden alındı (2026-11-30); eski 14/18/22 m² değerleri geçersizdir. Boş kalan alanlar sitede **gösterilmez** (uydurulmaz).

| Oda tipi | m² | Yatak düzeni | Kişi (en az–en çok) | Manzara | HMS oda kodu | Fotoğraf var mı? |
|---|---|---|---|---|---|---|
| Single | 12 | (sitede: tek kişilik) | 1 | | | |
| Double Standart | 20 | çift veya iki ayrı (onay bekliyor) | 1–2 | | | ✓ |
| Twin | 28 | (sitede: iki ayrı tek) | 2 | | | |
| Triple | 28 | yan yana üç ayrı yatak | 3 | | | |
| King | 34 | (sitede: king size) | 2 | | | |
| Deluxe | 34 | (boş, gösterilmez) | 2 (talep üzerine +1; ek ücret bilinmiyor) | Şehir | | ✓ |
| Deluxe Jacuzzi Suit | 34 | (sitede: çift kişilik) | 2 | | | ✓ |

- ~~Eski 18 m² "Suit Oda" hangi tipe karşılık geliyor?~~ **Cevaplandı: Deluxe** (2026-11-24). Fotoğrafları ve bilgileri Deluxe'a taşındı; `/suit-oda/` → `/deluxe-oda/` 301.
- Single, Twin, King ve Triple için profesyonel fotoğraf çekimi gerekiyor (canlı sitede bu tiplerin fotoğrafı yok). O zamana kadar sitede "Fotoğraf yakında" marka görseli duruyor; başka odanın fotoğrafı gösterilmiyor.

## 0b. Canlı siteden doğrulandı (işlendi)
Giriş 14:00 / çıkış 12:00 · kahvaltı kontinental, oda fiyatına dahil değil · ana yemek ve akşam yemeği servisi yok, sıcak içecek servisi var (otelden, 2026-11-29) · kablosuz internet, klima, TV, özel banyo (Standart/Suit sayfaları) · 7/24 resepsiyon · havalimanı transferi · büyük ve küçük havlular · günlük, haftalık ve uzun süreli konaklama.

## A. Blog yazılarından çıkarılan iddialar
Toplam 26 cümle, 8 konu altında toplandı. Parantez içindeki sayı, iddianın kaç cümlede geçtiğini gösterir.

| # | Soru | Evet / Hayır / Kısmen | Not (ücret, saat, koşul) |
|---|---|---|---|
| A1 | **Wi-Fi ücretsiz mi?** (Kablosuz internetin varlığı doğrulandı; "ücretsiz" ve "yüksek hızlı" ifadeleri doğrulanmadı) | ☐ E ☐ H ☐ K | Hız (Mbps) biliniyorsa: |
| A2 | ~~Kahvaltı oda fiyatına dahil mi?~~ **Cevaplandı: dahil değil** (canlı site). Kişi başı kahvaltı ücretini sitede göstermek ister misiniz? | ☐ E ☐ H | Ücret: |
| A3 | ~~Kahvaltı odaya servis edilebiliyor mu?~~ **Cevaplandı: evet, odaya servis edilebilir** (2026-11-29). Ücreti bilinmiyor, yazılmaz. | ✓ E | |
| A4 | Kahvaltı saatleri nedir? Açık büfe mi, set menü mü? | — | Saat: ___ – ___ · Tür: |
| A5 | **Evcil hayvan kabul ediliyor mu?** (4 cümle) | ☐ E ☐ H ☐ K | Boyut/tür sınırı, ek ücret: |
| A6 | **Fitness merkezi / spor salonu var mı?** (1 cümle) | ☐ E ☐ H | |
| A7 | ~~Kapalı otopark var mı?~~ **Cevaplandı: evet, ücretsiz kapalı otopark** (2026-11-29). Otelin kendi otoparkı mı, anlaşmalı mı bilinmiyor. | ✓ E | |
| A8 | ~~Havalimanı transferi ücretli mi?~~ **Cevaplandı: ücretli** (rezervasyonda belirtilir). İST / SAW ücretleri sitede gösterilmez. | ✓ Ücretli | |
| A9 | ~~Klima diğer tiplerde de var mı?~~ **Cevaplandı: tüm odalarda klima var.** | ✓ E |  |
| A10 | ~~Çelik kasa, dikiş kiti?~~ **Cevaplandı: çelik kasa ve dikiş kiti var** (2026-11-29). Ayakkabı süngeri doğrulanmadı, yazılmaz. | ✓ E (kasa, dikiş kiti) | |
| A11 | ~~Çamaşır yıkama ve ütü?~~ **Cevaplandı:** ütü ücretsiz; çamaşır ve kuru temizleme ücretli (bir günde teslim). | ✓ E | |
| A12 | **Çay-kahve istasyonu** gün boyu ücretsiz mi? (Odadaki çay-kahve seti doğrulanmış durumda.) | ☐ E ☐ H | |

## B. Oda olanakları (sitede henüz gösterilmiyor)

| # | Soru | Evet / Hayır | Not |
|---|---|---|---|
| B1 | ~~Odalarda televizyon var mı?~~ **Cevaplandı: evet** (tüm odalar). | ✓ E | |
| B2 | Odalarda saç kurutma makinesi var mı? | ☐ E ☐ H | |
| B3 | Suit Oda'da yatak düzeni nedir? (Örn. 1 çift + 1 tek) | — | |
| B4 | Standart Oda'da çift kişilik yatak mı, iki tek yatak seçeneği de var mı? | — | |
| B5 | ~~Oda servisi?~~ **Cevaplandı:** kahvaltı odaya servis edilir; 24 saat oda servisi sitede yazılmaz (otel belirtmek istemiyor). | ✓ | |
| B6 | Sigara içilebilen oda var mı? | ☐ E ☐ H | |
| B7 | Engelli misafirler için uygun oda veya asansör erişimi var mı? | ☐ E ☐ H ☐ K | Ayrıntı: |
| B8 | Asansör var mı? | ☐ E ☐ H | |

## C. Konaklama kuralları ve fiyat

| # | Soru | Cevap |
|---|---|---|
| C1–C2 | Giriş 14:00 / çıkış 12:00 (otel tarafından 12:00 olarak bildirildi). Doğrulandı mı? | ☐ E ☐ H → ___ |
| C3 | Erken giriş / geç çıkış mümkün mü, ücreti nedir? | |
| C4 | Gecelik fiyat aralığı (en düşük – en yüksek, TL veya EUR) | ___ – ___ |
| C5 | İptal politikası (kısa özet) | |
| C6 | Çocuk politikası (yaş, ek yatak, bebek yatağı) | |
| C7 | Kabul edilen ödeme yöntemleri | ☐ Nakit ☐ Kredi kartı ☐ Havale ☐ Döviz |
| C8 | Toplam oda sayısı hâlâ **36** mı? | ☐ E ☐ H → ___ |
| C9 | Personelin konuştuğu diller | |

## D. Sağlık turizmi sayfası
Sağlık turizmi sayfasındaki hastane listesi, siz doğrulayana kadar yayında değil.

| # | Soru | Cevap |
|---|---|---|
| D1 | Misafirlerinizin en sık gittiği hastane ve klinikler (en az 4) ve otelden araçla süre | 1. ___ (__ dk) 2. ___ 3. ___ 4. ___ |
| D2 | Otel ↔ hastane transferi yapılıyor mu? Ücret? | |
| D3 | Uzun konaklama indirimi var mı? (Kaç geceden itibaren?) | |
| D4 | Tercüman veya asistan yönlendirmesi yapılabiliyor mu? | |
| D5 | Hasta için özel diyet ve yemek talebi karşılanabiliyor mu? | |
| D6 | Sağlık Turizmi Yetki Belgesi var mı? (Varsa numarası) | |
| D7 | Anlaşmalı hastane veya aracı firma var mı? (Partner kodu tanımlamak için) | |

## E. Körfez, Orta Doğu ve aile misafirleri
Bu bilgiler Arapça ve Farsça sayfalar için gerekli.

| # | Soru | Evet / Hayır | Not |
|---|---|---|---|
| E1 | Kahvaltıda helal ürün garantisi var mı? | ☐ E ☐ H | |
| E2 | Aile odası veya birbirine bağlantılı odalar var mı? | ☐ E ☐ H | |
| E3 | Odalarda kıble yönü işareti veya seccade talebi karşılanıyor mu? | ☐ E ☐ H | |

## F. Belgeler, görseller ve hesaplar

| # | Konu | Cevap / Aksiyon |
|---|---|---|
| F1 | Turizm Bakanlığı belge numarası ve türü ("Ulusal Turizm" bloğu için) | |
| F2 | Resmi yıldız sınıflandırması var mı? (Yoksa sitede yıldız iddiası yazılmayacak.) | ☐ Var: ___ ☐ Yok |
| F3 | **Bina dış cephesinin gece görseli** (`theboldhotel-kac-yildiz.jpg`) gerçek bir fotoğraf mı, yoksa render veya düzenlenmiş görsel mi? | ☐ Gerçek ☐ Render |
| F4 | "Sürdürülebilir Satın Alma" ve "Çevre ve Atık Yönetimi" politika metinlerinde kelimeler bitişik yazılmış ("olanolumsuz etkilerimizia zaltarakk…"). Düzeltilmiş Word/PDF metni gönderilebilir mi? | |
| F5 | Google Tag Manager'daki **Google Ads hesabı (AW-11230636686)** hâlâ kullanılıyor mu? Kimin yönetiminde? | |
| F6 | HMS online rezervasyon (booking engine) adresi ve sorumlu firma iletişim bilgisi | |
| F7 | Logo'nun vektör dosyası (AI / SVG / PDF) | |
| F8 | Booking.com, Expedia, TripAdvisor ve Google İşletme Profili bağlantıları (aynı ad, adres ve telefon olduğundan emin olmak için) | |

---

### Yazılım ekibi için: cevaplar nereye işlenir?
| Cevap | Yapılacak |
|---|---|
| A1–A12 "Evet" | `frontend/scripts/blog-merge-plan.json` → `unverified_claims.patterns` listesinden ilgili ifadeyi silin, sonra `npm run blog:migrate` çalıştırın. Ücret ya da koşul varsa ("Kısmen") cümleyi editör düzeltsin. Ayrıca otel olanağı olarak panelde `tbh_amenities` tablosuna ekleyin (`verified = 1`). |
| A1–A12 "Hayır" | Bir şey yapılmaz; ifade zaten yayında değil. Bilgi SSS'e "Otelimizde fitness merkezi bulunmamaktadır" gibi eklenebilir; yapay zeka aramalarda net "hayır" cevabı da değerlidir. |
| B, C | Panel → Ayarlar (`checkin_time`, `checkout_time`, `price_range`) ve phpMyAdmin → `tbh_amenities.verified`, `tbh_rooms.bed`. |
| D | phpMyAdmin → `tbh_places` (type = `Hospital`, `drive_min`, koordinat); sağlık turizmi sayfası metni. |
| E | Arapça ve Farsça içerik briefi; `tbh_amenities`. |
| F3 "Render" | `media.json` içinde görsele "render" notu ekleyin veya görseli galeriden çıkarın; gerçek fotoğraf gibi sunulmamalı. |
| F4 | `frontend/src/data/seed/policies.json` metnini güncelleyin. |
| F5 | GTM denetimi: kullanılmıyorsa etiketi silin, ardından CSP'den `doubleclick` / `googlesyndication` alanlarını kaldırın. |

## Yürüme süreleri (OSM yürüme rotasıyla düzeltildi — otel doğrulaması bekliyor)
Eski sitedeki "metroya 1 dk, Cevahir 6 dk" iddiaları gerçek yürüme rotalarıyla örtüşmüyordu. Süreler, otelin yayımlanmış koordinatından (`site.json` → `lat/lng`) OpenStreetMap yürüme rotasıyla yeniden hesaplandı ve **"yaklaşık"** diye yazıldı:

| Nokta | Mesafe | Süre |
|---|---|---|
| Mecidiyeköy metro (en yakın giriş) | ≈ 520 m | 7 dk |
| Mecidiyeköy Metrobüs durağı | ≈ 820 m | 11 dk |
| Trump AVM | ≈ 900 m | 12 dk |
| Astoria | ≈ 930 m | 12 dk |
| Cevahir AVM | ≈ 1160 m | 15 dk |
| Gayrettepe metro | ≈ 1210 m | 16 dk |

- Selahattin Pınar Caddesi'nin metro girişine **en yakın** noktasından bile rota 4 dk sürüyor; yani "1 dk" hiçbir bina numarası için doğru değil. Gerçek bina caddenin neresindeyse süre 4–7 dk arasındadır.
- **Otel doğrulamalı:** (1) Koordinat doğru mu (OSM'de "No:28" adres kaydı yok), (2) kapıdan metro girişine gerçek süre. Düzeltme gerekirse `site.json` → `places[].walk_min` ve meta/SSS metinleri güncellenir; haritayı yenilemek için `npm run map:build`.

## Oda metrekareleri (otelden, 2026-11-30)
Single 12 m² · Double Standart 20 m² · Twin 28 m² · Triple 28 m² · King 34 m² · Deluxe 34 m² · Deluxe Jacuzzi Suit 34 m². Eski değerler (14 / 18 / 22 m²) canlı siteden kalmaydı; geçersizdir.

Deluxe Oda kapasitesi (otelden, 2026-11-30): 2 kişiliktir; talep edilirse +1 kişi eklenebilir. Sitede "2–3 kişilik" yazılmaz.

## G. Eğlence ve şehir rehberleri (2026-11-30 yazıları)
Kaynak: web taraması (yayın listeleri, bilet ve etkinlik siteleri) ve genel bilgi; otelden alınmış bilgi değildir. Yazılarda fiyat, kesin seans ve çalışma saati **yazılmadı**; okur işletmenin kendi sayfasına yönlendirilir. Aşağıdakilerin işaretlenmesi veya düzeltilmesi gerekir.

| # | Soru | Evet / Hayır / Kısmen | Kaynak ve not |
|---|---|---|---|
| G1 | Blogda işletme adlarının (Escapist, Babylon, Nardis Jazz Club, Zorlu PSM, Bowl Room, Goblin Oyun Kulübü, kafe ve restoranlar) anılması ve haritaya bağlanması için **otel onayı** var mı? | ☐ E ☐ H | Yazılarda “önerilen yer” dili yok; yalnızca bilgi ve yol tarifi bağlantısı. |
| G2 | **Escapist** (Trump Towers AVM B4, Mecidiyeköy Yolu Cad. No:12): hâlâ açık mı? Beş oda, Türkçe ve İngilizce anlatım, seans yaklaşık 60 dk, 2–5 oyuncu, grup VR 13 yaş ve üzeri doğru mu? | ☐ E ☐ H ☐ K | Time Out, oyun inceleme siteleri ve ziyaretçi yorumu. Fiyat yazılmadı. |
| G3 | **Babylon** (Bomontiada, Şişli) canlı müzik salonu olarak çalışıyor mu? Otele uzaklığı kuş uçuşu yaklaşık 2 km (çevre taraması); ulaşım süresi doğrulanmadı. | ☐ E ☐ H | Yazı: “takvimde gösteri yoksa gece yok”; program mekânın sayfasından izlenir. |
| G4 | **Zorlu PSM** otelden yaklaşık 23 dk yürüme (doğrulanmış liste). İstanbul Caz Festivali (İKSV) haziran sonu–temmuz başı, Akbank Caz Festivali ekimde ve ekim programında Zorlu PSM ile Babylon var: yıllık takvim hâlâ geçerli mi? | ☐ E ☐ K | Akbank Sanat, İKSV, Türkiye Today. Yazıda yıl ve tarih verilmedi. |
| G5 | **Nardis Jazz Club** (Galata Kulesi yakını): kapasite yaklaşık 120, şehrin en eski caz kulüplerinden biri, hâlâ açık mı? | ☐ E ☐ K | Cornucopia etkinlik listesi. |
| G6 | **Bowl Room** (İstiklal Caddesi): dokuz hatlı bowling, hâlâ açık mı, hat ayırtılıyor mu? | ☐ E ☐ H ☐ K | Time Out İstanbul. |
| G7 | Kutu oyunu: Kadıköy’de **Goblin Oyun Kulübü**, Bakırköy’de benzer oyun kafeleri ve Meetup’ta İstanbul kutu oyunu buluşmaları doğru mu? Otelin çevresinde doğrulanmış bir oyun kafesi **bulunamadı**; yazıda bu açıkça söyleniyor. | ☐ E ☐ H ☐ K | Bir kafe rehberi ve Meetup listeleri. Mekânın adı için ikinci kaynak yok. |
| G8 | Taksim’e Şişli-Mecidiyeköy’den **M2 ile aktarmasız** gidiliyor (Konum sayfasındaki bilgi) ve istasyon otelden yaklaşık 7 dk yürüme. | ☐ E ☐ H | Doğrulanmış liste. |
| G9 | Sultanahmet, çarşılar ve Boğaz yazılarındaki genel bilgiler: Pierre Loti’ye **teleferik** ile çıkılması, Kız Kulesi’ne **tekne**, Emirgan’da **bahar lalesi**, Çamlıca Kulesi’nin Anadolu Yakası’nda olması. | ☐ E ☐ K | Genel bilgi; yürüme süresi yazılmadı, kapalı gün ve ücret yerlerin kendi sayfasına bırakıldı. |
| G10 | AVM süreleri: Trump AVM 12, Astoria 12, Cevahir 15, Kanyon 22, Zorlu Center 23 dk. | ☐ E ☐ H | Doğrulanmış liste; yazıda “yaklaşık” deniyor. |
| G11 | Yazılardaki **harita bağlantıları** doğru işletmeye gidiyor mu? | ☐ E ☐ K | `frontend/src/data/venues.json` sorguları; yanlış çıkan sorgu düzeltilir. Birkaç bağlantıyı elle açıp kontrol edin. |
| G12 | “Gece geç dönseniz de resepsiyon 7/24 açık” ifadesi yeni yazılarda tekrarlanıyor; “konumunuzu bir yakınınızla paylaşın” genel bir güvenlik önerisi. Otel bu ifadelere itiraz eder mi? | ☐ E ☐ H | Resepsiyon 7/24 doğrulandı. |
| G13 | Yeni görseller Wikimedia Commons’tan, açık lisansla (Babylon: Vano111ru, CC BY 4.0). | — | `media.json → credit` alanı; sitede “Fotoğraf kredileri” bölümünde otomatik listelenir. |
