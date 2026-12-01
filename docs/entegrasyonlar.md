# Entegrasyonlar: HMS, kanal yönetimi, ölçüm

## Müsaitlik ve rezervasyon

`GET /api/availability?checkin&checkout&adults&children&lang&room&promo`

Sonuçlar 7 oda kategorisine eşlenir (`tbh_rooms.hms_code`), kapasite hesaplanır; oda doluysa uygun alternatifler üstte çıkar. Müsaitlik hiçbir koşulda tahmin edilmez.

| Durum | Site ne yapar |
|---|---|
| HMS sağlıklı | `live`: anlık sonuç; ARI önbelleğine de yazılır |
| HMS hata verir, devre kesici açık ya da panelden arızalı işaretli | `cached`: bayat ve konservatif önbellek gösterilir; kalan oda sayısı gösterilmez; rezervasyon yedek kanalın otel sayfasına tarihlerle yönlenir |
| Önbellek de yok | `request`: talep formu (yedek kanal linki varsa o da) |
| HMS yapılandırılmamış | Arıza sayılmaz; yönlendirme yok, talep modu |

- **Devre kesici:** 3 ardışık hata → 60 sn çağrı yok → yeniden deneme.
- **ARI önbelleği:** `tbh_ari_inventory`, en fazla `ARI_MAX_AGE_HOURS` (varsayılan 12). Cron her dakika çalışır; ARI çekimi 25 dakikada bir, 10 günlük parçalarla, 30 günlük ufukla yapılır.
- **Yedek kanallar:** Booking.com ve Expedia şimdilik yalnızca okuma ve yönlendirme; fiyat ve stok yazma sertifikalı channel manager gerektirir.
- **Webhook:** `POST /api/channel-webhook?channel=<kod>`, `X-Signature` HMAC-SHA256. Üretimde test sağlayıcısı kapalıdır.
- **Cron (sunucu):** `* * * * * php ~/tbh-backend/cron/channels.php`

## HMS firmasından istenenler

API adresi, kimlik doğrulama, test ortamı, otel kimliği · 7 oda tipi kodu (panel → Odalar → HMS oda kodu) · örnek yanıt (kalan oda, toplam fiyat, para birimi, rate code) · rezervasyon motoru adresi ve derin link parametreleri · kampanya kodu desteği · `purchase` olayı için GA4/GTM · kanal yönetimi ve Google Hotel bağlantı bilgisi · istek sınırı.

Belge geldiğinde yapılacaklar (yaklaşık yarım gün): yalnızca `Availability\HmsProvider::request()` ve `parse()` uyarlanır; `.env` içinde `AVAILABILITY_PROVIDER=hms` ve `HMS_*` doldurulur; derin link ve kampanya kodu taşıma test edilir. CSP'ye HMS alan adı `render-htaccess.mjs` ile otomatik eklenir. Durum: **HMS API belgesi bekleniyor**; o zamana kadar talep modu çalışır (panelde kayıt oluşur, e-posta gider).

## Ölçüm

- **GTM:** `GTM-K6CF5D3J`; Consent Mode (reddedilirse analitik ve reklam etiketleri tetiklenmez).
- **GA4 olayları (kodda gönderilenler):** `click_call`, `click_whatsapp`, `click_email`, `click_directions`, `booking_search`, `booking_panel_open`, `begin_booking`, `availability_peek`, `generate_lead` (`lead_type`: `partner_medical`, `partner_agency`, `partner_corporate`, `contact`, `booking_request`), `language_switch`, `map_load`, `faq_open`, `landmark_open`, `gallery_open`, `consent_update`.
- **`cron/daily.php`:** Search Console senkronu (son 5 gün), MySQL yedeği (30 gün saklama), 2 yıldan eski taleplerin anonimleştirilmesi, eski rate-limit kayıtlarının temizliği.
- **IndexNow:** günlük cron'da değil; yayın tamamlanınca derleme geri çağrısında değişen URL'ler için gönderilir.
- **İzleme:** Search Console (kapsam, sorgular), Core Web Vitals, 404 günlüğü, müsaitlik günlüğü (`tbh_availability_log`).
