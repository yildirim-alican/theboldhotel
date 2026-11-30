# GEO, AEO, LLMO, AIO ve SXO stratejisi

Tarih: 2026-11-30. Kapsam: blog (42 yazı, TR ve EN) ve site genelindeki sayfalar. Rol ve kurallar için [blog-ekip-gorev-tanimi.md](blog-ekip-gorev-tanimi.md).

## 1. Terimler ve bizdeki karşılığı

| Terim | Hedef | Bizde ne yapıyoruz |
|---|---|---|
| **SEO** | Klasik arama sıralaması | Başlık 50–60, açıklama 140–160, tek H1, iç bağlantı ağı, hreflang, sitemap |
| **AEO** (cevap motoru) | Öne çıkan snippet, Google AI Overviews, sesli asistan | Her yazının başında **“Kısaca”** cevap kutusu; “Sık sorulan sorular” bölümü FAQPage şemasına dönüşür; `speakable` işareti |
| **GEO** (üretken motor) | ChatGPT, Gemini, Perplexity, Copilot’ta atıf | Doğrulanmış olgular, tarihli güncelleme, tekil ve alıntılanabilir cümleler (süre, ölçü, saat), marka adı + konum birlikte |
| **LLMO** | LLM’lerin eğitim ve arama (RAG) süreçlerinde markayı doğru anlaması | `llms.txt` ve `llms-full.txt` (TR/EN), her yazı için özet satırı; robots.txt’te AI botlarına izin; tutarlı adlandırma |
| **AIO / AIEO** | Hem AI aramalarında görünmek hem de içerik üretimini hızlandırmak | Çatı yaklaşım; üretim süreci rol tanımına bağlı |
| **SXO** | SEO + deneyim + dönüşüm | İçindekiler kutusu, tek CTA, yan rezervasyon paneli, okuma süresi, mobil uyum |

## 2. Yayında olanlar (2026-11-30)

- **Kısaca kutusu:** 42 TR + 42 EN yazıda 1–2 cümlelik, olgusal özet (`summary`). Sayfada görünür; şemada `abstract` ve `speakable`.
- **FAQPage JSON-LD:** Gövdedeki SSS bölümünden otomatik üretilir; sayfada görünen metinle birebir aynı.
- **Makale şeması:** `BlogPosting` + `articleSection`, `isAccessibleForFree`, yazar ve yayıncı = otel organizasyonu (kişi adı uydurulmaz), `about` = Hotel.
- **İçindekiler:** 4 ve üzeri bölümlü yazılarda “Bu yazıda” listesi; H2’lere sabit `id`.
- **İki dilli:** `/en/blog/` ve karşılıklı hreflang; sitemap ve llms dosyalarında iki dil.
- **AI botları:** robots.txt’te OAI-SearchBot, GPTBot, PerplexityBot, ClaudeBot, Google-Extended vb. açık.

## 3. Alıntılanabilirlik kuralları (yazı kontrol listesine eklendi)

1. İlk iki cümle soruyu doğrudan cevaplar; “Kısaca” kutusu da aynısını yapar.
2. Her olgu tek cümlede, sayıyla: “Metro yürüyerek yaklaşık 7 dakika.” Üçlü sıfat, genel övgü yok.
3. Karşılaştırmalar madde listesiyle (ölçü, kişi sayısı, fark). Modeller listeyi ve kısa paragrafı kolay alıntılar.
4. “Kime uygun değil” bölümü: dürüst sınır, güvenilirlik (E-E-A-T) sinyali.
5. Tarih: `modified` yalnızca gerçek değişiklikte güncellenir; sayfada görünür.
6. Aynı varlık aynı adla: “The Bold Hotel Şişli”, “Mecidiyeköy”, “Selahattin Pınar Caddesi No:28”.
7. Doğrulanmayan hiçbir olgu yazılmaz. Yanlış bir iddia, AI özetlerinde otelin resmî bilgisi gibi dolaşır.

## 4. Varlık (entity) ve atıf stratejisi

- **Birincil kaynak olmak:** Yürüme süreleri, oda ölçüleri, ücretli/ücretsiz hizmet listesi gibi başka yerde bulunmayan, doğrulanmış veriyi otelin sayfaları tek ve güncel kaynak olarak yayımlar. Modeller kaynak gösterirken bunu tercih eder.
- **Çevre varlıkları:** Vize merkezleri (Astoria), hastane, sahneler, müzeler, sinemalar için yazılar; her biri aynı varlık adlarını kullanır. Sonraki adım: otel şemasına `nearbyAttraction` / `containsPlace` ile bu yerleri işlemek (doğrulanmış mesafelerle).
- **Dış doğrulama:** Google İşletme Profili’nde aynı bilgiler; yorum yanıtları; Bing Places ve Apple Business Connect kaydı; Tripadvisor ve Booking profillerinde aynı ad, adres, telefon.
- **Atıf izleme:** Aylık, ChatGPT, Perplexity, Gemini ve Copilot’ta şu sorular elle sorulur ve sonuç kaydedilir: “Şişli vize merkezine yakın otel”, “Mecidiyeköy jakuzili otel”, “Mecidiyeköy’de hastaneye yakın konaklama”, “Şişli günlük otel”. Otel adı geçiyor mu, hangi sayfa kaynak gösteriliyor, bilgi doğru mu?

## 5. Ölçüm

| Gösterge | Kaynak | Sıklık |
|---|---|---|
| Gösterim, tıklama, ortalama konum (küme başına) | Search Console | Haftalık |
| “AI Overviews” görünürlüğü ve öne çıkan snippet’ler | Search Console + elle kontrol | Aylık |
| AI yönlendirmeleri (chatgpt.com, perplexity.ai, gemini.google.com, copilot.microsoft.com) | GA4 `sessionSource` | Aylık |
| Doğrudan rezervasyon ve WhatsApp tıklamaları | `data-open-booking`, telefon ve WhatsApp bağlantıları | Haftalık |
| Atıf doğruluğu | Elle sorgu listesi | Aylık |

## 6. Sıradaki işler

1. **Blog kapak görselleri:** Oda fotoğrafları yerine konuya uygun, lisansı temiz görseller (Wikimedia Commons CC, atıflı). Görsel altyazı ve `ImageObject` lisans bilgisi.
2. **Site geneli (ana sayfa, odalar, konum, sağlık turizmi, kurumsal, iletişim, galeri):** Aynı katmanlarla denetim ve geliştirme: her sayfada “Kısaca” cevap bloğu, SSS ve FAQPage, açık ve doğrulanmış olgu listesi, iç bağlantılar, hreflang. Bu işler `site.json` ve şablonlara dokunduğu için ayrı bir iş olarak yürütülür.
3. **Oda sayfalarında** `HotelRoom` şeması zaten var; ölçü, kişi sayısı ve yatak düzeni son doğrulanmış değerlerle (12/20/28/34 m²) güncel tutulmalı.
4. **Yerel yazılar için** Google puanı ve yorum sayısı yayın tarihiyle birlikte verilir; üç ayda bir yenilenir.
