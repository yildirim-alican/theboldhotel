# Blog SEO stratejisi

Durum tarihi: 2026-11-29. Kapsam: 33 blog yazısı (`frontend/src/data/seed/posts.json`).

## 1. Mevcut durumun denetimi

| Ölçü | Bugün | Hedef |
|---|---|---|
| Yazı sayısı | 33 | 33 (adresler değişmez) |
| Yazı başına kelime | 96–240 (ortalama ~165) | Köşe taşı yazılar 700–1000, destek yazıları 450–650 |
| Eski sitedeki uzunluk | 300–650 | — |
| Yazılar arası iç bağlantı | 33 yazının 31'inde sıfır | Her yazıdan en az 3 bağlantı |
| Görsel | Çoğunda 1 | 2–3, ayırt edici alt metin |
| SSS bloğu | Yok | Her yazıda 3–4 soru |

Önemli bulgu: Geri getirdiğimiz yazılar eskilerden belirgin biçimde kısa. Adresi ve başlığı korumak sıralamayı tek başına tutmaz; içerik derinliğinin eskisine yaklaşması gerekir.

## 2. Aynı konuya yazan yazılar (birbirine rakip olma riski)

Google aynı arama niyetine cevap veren birden çok sayfayı birbirinden ayırmakta zorlanır. Her yazıya ayrı bir açı verilmeli, aksi hâlde zayıf olanlar sıralamayı çeker.

| Konu | Yazı sayısı | Önerilen ayrım |
|---|---|---|
| Jakuzili otel / suit | 6 | Rehber (kanonik), romantik kaçamak, özel gün, oda özellikleri, Mecidiyeköy bakışı, Şişli bakışı |
| Günlük / kısa konaklama / kiralık daire | 5 | Günlük otel, kiralık daireye alternatif, kontrol listesi, kısa konaklamada oda seçimi |
| Rezervasyon rehberi | 3 | Kontrol listesi, otel seçiminde donanım, direkt rezervasyon |
| İş seyahati | 2 | İş oteli, modern/fonksiyonel konaklama |
| Genel "Şişli otel" | 6 | Her birine farklı açı: konum, konfor, tasarım, ulaşım, bütçe, otel türleri |
| Apart / pansiyon | 3 | Apart alternatifi, pansiyon alternatifi, uzun konaklama |

## 3. Yeni içerik kümeleri (bizim verilerimizden)

Gönderilen bilgiler, rakiplerin yazamayacağı yerel içeriğe dönüştürülebilir:

1. **Vize merkezleri** (Astoria, yürüyerek ~12 dk): vize randevusu için İstanbul'a gelenlere konaklama rehberi. Hangi ülkenin merkezi nerede olduğu sık değiştiği için yazıda adlar ancak güncel doğrulamayla yazılmalı.
2. **Özel hastaneler** (Florence Nightingale ~20 dk): tedavi ve kontrol için gelenlere refakatçi konaklaması; Medikal sayfasıyla birlikte çalışır.
3. **Eğlence ve sahne** (Büyük Sahne ~4, Artı Sahne ~5, Cevahir ~15, Kanyon ~22 dk): akşam planı rehberi.
4. **Kalabalık noktalar** (Mecidiyeköy Alışveriş Merkezi ~2, Şişli Meydanı ~20 dk): "nereden başlanır, hangi saatte kalabalık" tarzı pratik yazı.
5. **Ulaşım**: metro (~7), metrobüs (~11), havalimanı; zaten var, derinleştirilmeli.

## 4. Yazı şablonu (her yazı için)

1. Arama niyetine ilk iki cümlede doğrudan cevap.
2. Aranan anahtar kelimeyi içeren 4–6 alt başlık (H2).
3. Doğrulanmış, somut bilgi: süre, oda ölçüsü, saat. Genel övgü cümleleri çıkarılır.
4. En az 3 iç bağlantı: ilgili oda, konum sayfası, aynı kümedeki bir yazı.
5. 3–4 soruluk SSS bloğu.
6. Tek net çağrı: tarih seç, rezervasyon.
7. Görünür "güncellendi" tarihi.

## 5. Uygulama sırası

1. **Hafta 1:** Eski sitede en çok trafik alan 8–10 yazıyı 700+ kelimeye çıkar (Search Console verisine göre).
2. **Hafta 2:** İç bağlantı ağını kur (her kümenin köşe taşı yazısı, diğerleri ona ve birbirine bağlansın).
3. **Hafta 3–4:** Vize, hastane, eğlence ve kalabalık noktalar için 4 yeni rehber.
4. **Sürekli:** Search Console'da gösterim, tıklama ve ortalama konum takibi; kazanamayan yazıları birleştir.

## 6. Yerel arama (blog dışı)

- Google İşletme Profili: kategori, fotoğraf, yorum yanıtları, ürün/hizmet listesi (kontinental kahvaltı, otopark, transfer).
- Yorum sayfası bağlantısını sitede göster.
- `Hotel` yapılandırılmış verisinde olanaklar güncel tutulur (otopark, çelik kasa, çamaşır, kahvaltı).

## 7. Kurallar

- Doğrulanmamış hiçbir iddia yazılmaz (özellikle otel hizmetleri, mesafeler, vize merkezi adları).
- Adresler (URL) değişmez; birleştirme gerekirse 301 ile ilgili yazıya yönlendirilir.
- Süreler kuş uçuşu mesafe × 1,25 ÷ 80 m/dk ile tahmin edilmiştir; gerçek yürüyüşte farklı olabilir.
