# Yol haritası, durum ve riskler

## Amaç ve hedefler

Eski WordPress sitesini sıralama kaybı olmadan, hızlı, erişilebilir, çok dilli ve doğrudan rezervasyona yönelik bir siteye taşımak; içeriği panelden yönetilebilir kılmak.

12 aylık hedefler:

1. Göçten sonra 30 gün içinde organik tıklama, önceki 28 günün en az %95'i.
2. "Şişli otel", "Mecidiyeköy otel" ve "Şişli jakuzili otel" sorgularında ilk 3; Google yerel sonuçlarında ilk 3.
3. 40 sorguluk sette yapay zekâ aramalarında otelin anılma oranı en az %40 (başlangıç değeri lansman öncesinde ölçülür).
4. Yabancı dil sayfalarından gelen organik oturum, 6. ayda toplamın en az %35'i.
5. Doğrudan rezervasyon ve talep payında +%30.
6. Tüm şablonlarda Core Web Vitals "İyi"; Lighthouse dört kategoride en az 95; WCAG 2.2 AA.

Kapsam dışı: ücretli reklam yönetimi, kanallara fiyat ve stok yazma, tıbbi hizmet iddiası.

## Durum

| Başlık | Kapsam | Durum |
|---|---|---|
| Envanter ve göç | Eski URL envanteri (`legacy/inventory.json`, 64 URL) ve blog göçü yapıldı; 200/301/410 çözümlemesi lansman öncesi `crawl:legacy` ve `curl -I` ile yeniden doğrulanacak | Doğrulama bekliyor |
| Marka ve tasarım sistemi | Token'lar, tipografi, bileşenler | Tamam |
| Ön yüz | Anasayfa, oda listesi ve 7 oda, konum, galeri, kurumsal (sağlık turizmi, acenta ve kurumsal anlaşma talepleri tek sayfa ve tek formda), iletişim, blog | Tamam |
| Panel ve API | Giriş + TOTP, içerik, oda, SSS, yer, medya, yönlendirme, talepler, dışa aktarım, yayınla | Tamam |
| SEO / GEO | JSON-LD, hreflang, sitemap, `llms.txt`, blogda Kısaca ve SSS, speakable | Tamam |
| Rezervasyon ve HMS | Müsaitlik uç noktası, talep modu, kanal yönetimi | HMS API belgesi bekliyor |
| İçerik | 52 TR + 52 EN blog yazısı; sayfa metinleri | Süren (aylık döngü) |
| Kalite ve lansman | Kalite kapıları, lansman listesi, Search Console/Bing, izleme | Otel doğrulamaları bekliyor |
| Diller | Dalga 1 (de, ru, ar), dalga 2, dalga 3 | Planlı; ana dil revizyonu olmadan indekslenmez |

## Açık işler

| Konu | Durum |
|---|---|
| Yürüme süreleri ve otel koordinatı | OpenStreetMap'ten hesaplı; otelle doğrulanacak |
| Fotoğraflar | Single, Twin, King, Triple ve restoran için yeni çekim bekleniyor; otel kareleri birkaç yazıda tekrar ediyor |
| Mobil LCP (ana sayfa) | Simüle yavaş ağda yaklaşık 3.5–3.8 sn; CI'da performans ve LCP geçici `warn`, hedef `error` |
| Logo | Vektör (SVG) dosyası temin edilecek |
| HMS | API belgesi bekleniyor; o zamana kadar talep modu |
| Önizlemede rezervasyon | `/api` yok; yalnızca üretimde tam çalışır |
| Diller | TR ve EN yayında; diğerleri onay akışıyla `noindex` başlar |
| Otelden doğrulanacaklar | [otel-dogrulama-listesi.md](otel-dogrulama-listesi.md) |
| Bağımlılıklar | HMS belgesi ve rezervasyon motoru adresi; GTM, GA4, Search Console, İşletme Profili ve DNS erişimi; KVKK metinleri; çeviri revizörleri |

## Riskler

| Risk | Önlem |
|---|---|
| Göçte sıralama kaybı | URL'ler birebir; 301 haritası %100 test; 14 gün yoğun izleme; geri alma hazır |
| Düşük kaliteli çeviri | Ana dil revizyonu olmadan indekslenmez; dalgalı yayın |
| HMS gecikmesi | Talep modu; WhatsApp ve telefon akışı korunur |
| Paylaşımlı hosting kısıtı | Gereksinim kontrolü; gerekirse VPS |
| Bot korumasının tarayıcıları engellemesi | Doğrulanmış bot ve AI crawler izinleri; log analizi |
| Doğrulanmamış bilginin yayınlanması | Tek olgu kaynağı ([otel-bilgileri.md](otel-bilgileri.md)); otel onay listesi |
| Panel güvenliği | Web kökü dışında kod, 2FA, WAF, denetim günlüğü, düzenli testler |
| İçerik sürekliliği | Aylık takvim; panel rolleri |
