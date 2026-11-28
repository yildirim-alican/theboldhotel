# HMS Entegrasyonu — Durum ve HMS Firmasına Sorulacaklar

## Sitede hazır olanlar
- **Müsaitlik uç noktası:** `GET /api/availability?checkin&checkout&adults&children&lang&room&promo` (PHP, `backend/src/Availability/`)
  - Sonuçları 7 oda kategorisine eşler (`tbh_rooms.hms_code` ↔ HMS oda tipi kodu).
  - Kapasite uygunluğunu hesaplar. Örnek: 3 kişi için yalnızca Triple listelenir.
  - İstenen oda doluysa, kapasiteye uyan ve müsait olan **alternatif kategorileri** üste sıralar.
  - HMS'e ulaşılamazsa **talep moduna** düşer: misafir oda tercihini bırakır, otel teyit eder. Müsaitlik asla uydurulmaz.
- **Rezervasyon akışı (ön yüz):** Tarih ve kişi → kategori listesi (müsait / son N oda / dolu / kapasite uygun değil) → HMS'ye derin link (`HMS_BOOKING_URL`) ya da talep formu.
- **Test sağlayıcısı:** Yalnızca geliştirmede çalışır, fiyat üretmez ve arayüzde "Test verisi" uyarısı gösterir. Üretimde (`APP_ENV=production`) kapalıdır.
- **Analiz:** Tüm sorgular `tbh_availability_log` tablosuna yazılır (tarih, kişi, sağlayıcı, sonuç; kişisel veri yok). Bu kayıt talep analizi için kullanılabilir.

## HMS firmasından istenecekler
1. **Müsaitlik API'si:** Uç nokta adresi, kimlik doğrulama yöntemi (API anahtarı, kullanıcı adı/parola, OAuth), test ortamı ve otel kimliği (hotel ID).
2. **Oda tipi kodları:** HMS'deki 7 oda tipinin kodları. Panel → Odalar → "HMS oda kodu" alanına girilecek.
3. **Yanıt biçimi:** Örnek bir müsaitlik yanıtı (JSON). Kalan oda sayısı, toplam fiyat, para birimi ve rate code alanları gerekli.
4. **Online rezervasyon motoru (IBE):** Adresi ve derin link parametreleri (giriş, çıkış, yetişkin, çocuk, oda tipi, dil, promosyon kodu). Mümkünse `booking.theboldhotel.com` alt alan adı.
5. **Kampanya kodları:** Promosyon / rate code desteği. Sitedeki kampanya kodları HMS'deki rate code ile aynı olmalı.
6. **Dönüşüm takibi:** Rezervasyon tamamlandığında GA4 `purchase` olayı (değer, para birimi, işlem no) veya onay sayfasına GTM kodu eklenmesi.
7. **Kanal yönetimi:** HMS, Booking.com ve Expedia'ya müsaitlik dağıtıyor mu? Google Hotel Center / Free Booking Links bağlantı ortağı var mı?
8. **Limitler:** API istek sınırı (rate limit) ve önbellek önerisi.

## Doküman gelince yapılacaklar (yaklaşık yarım gün)
1. `backend/src/Availability/HmsProvider.php` içinde `request()` ve `parse()` metotlarını dokümana göre uyarlayın.
2. `.env` dosyasına yazın:
   - `AVAILABILITY_PROVIDER=hms`
   - `HMS_API_BASE`, `HMS_API_KEY` (veya `HMS_API_USER` / `HMS_API_PASS`), `HMS_HOTEL_ID`
   - `HMS_BOOKING_URL`, `HMS_BOOKING_PARAMS`
3. Panel → Odalar: her oda tipine HMS kodunu girin.
4. Test ortamında dolu ve müsait senaryolarını deneyin. Kontrol listesi:
   - Doluyken alternatif öneriliyor mu?
   - Kampanya kodu taşınıyor mu?
   - Derin link doğru odayı açıyor mu?
5. CSP'ye HMS alan adını ekleyin. `render-htaccess.mjs`, `hms_booking_url` ayarından bunu otomatik yapar.

## Kanal yönetimi ve HMS arıza davranışı (Faz 4)

HMS birincil kaynaktır. Panel → **Kanallar** (`/yonetim/kanallar`) ekranından yönetilir.

| Durum | Site ne yapar |
|---|---|
| HMS sağlıklı | `live`: anlık sonuç; sonuç aynı zamanda ARI önbelleğine yazılır |
| HMS hata verdi / devre kesici açık / panelden "arızalı" işaretlendi | `cached`: ARI önbelleği, **bayat** ve konservatif (her gece kayıtlı olmalı, gecelerin en küçüğü); kalan oda sayısı gösterilmez. Rezervasyon, sıradaki yedek kanalın otel sayfasına (`/api/go`) tarihler dolu yönlenir |
| Önbellek de yok | `request`: müsaitlik uydurulmaz; talep formu, yedek kanal linki varsa o da sunulur |
| HMS hiç yapılandırılmamış | Arıza sayılmaz; kanallara yönlendirme yapılmaz |

- **Devre kesici:** 3 ardışık hata → açık (60 sn çağrı yok) → deneme → başarıda kapanır. Panelden sıfırlanabilir.
- **ARI önbelleği:** `tbh_ari_inventory`; en fazla `ARI_MAX_AGE_HOURS` (varsayılan 12) saat eski kayıt kullanılır. Cron her ~25 dakikada 30 günü HMS'ten çeker.
- **Yedek kanallar (Booking.com, Expedia …):** şimdilik **okuma + yönlendirme**: panelde otel sayfanızın derin link şablonu girilir (`{checkin} {checkout} {adults} {children} {room} {lang}`). Kanallara fiyat/stok **yazma** (push) için sertifikalı bir channel manager ya da kanal API'si gerekir; bu bir sonraki adımdır ve bu şemaya eklenebilir.
- **Webhook:** `POST /api/channel-webhook?channel=<kod>`, `X-Signature` = HMAC-SHA256(gövde, kanal sırrı). Biçim `backend/src/Channels/Webhook.php` başlığındadır; satıcıya özel biçimler bir dönüştürücüyle bu biçime çevrilir.
- **Cron (sunucu):** `* * * * * php /home/<user>/tbh-backend/cron/channels.php`
- **Testler:** `php backend/tests/run.php` (saf mantık), `php backend/tests/db.php` (migration+seed sonrası; failover, webhook, kuyruk).
- **HMS API belgesi** geldiğinde yalnızca `Availability\HmsProvider::request()/parse()` uyarlanır; failover mantığı değişmez.
