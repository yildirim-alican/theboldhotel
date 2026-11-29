# Blog SEO stratejisi

Durum tarihi: 2026-11-29. Kapsam: 37 blog yazısı (`frontend/src/data/seed/posts.json`).

## 1. Durum (2026-11-29, ikinci tur)

| Ölçü | İlk tur | Şimdi | Hedef |
|---|---|---|---|
| Yazı sayısı | 33 | 37 (adresler değişmedi) | 37 |
| Yazı başına kelime | 96–240 | 400–700 | Köşe taşı 700–1000, destek 450–650 |
| İç bağlantı | 33 yazının 31'inde sıfır | Her yazıda en az 3; her yazı en az 2 yazıdan bağlanıyor | Korunacak |
| Görsel | Çoğunda 1 | 1–3, aynı yazıda tekrar yok | 2–3 |
| SSS bloğu | Yok | Her yazıda 3–4 soru | Korunacak |
| Güncelleme tarihi | Karışık | Hepsinde 2026-11-29 | Gerçek değişiklikte güncellenir |

Rol, kural ve kontrol listesi: [blog-ekip-gorev-tanimi.md](blog-ekip-gorev-tanimi.md). Kitle, niyet, CTA, küme mimarisi, takvim ve ölçüm: [blog-icerik-ve-reklam-stratejisi.md](blog-icerik-ve-reklam-stratejisi.md).

## 2. Aynı konuya yazan yazılar (birbirine rakip olma riski)

Google aynı arama niyetine cevap veren birden çok sayfayı birbirinden ayırmakta zorlanır. Her yazıya ayrı bir açı verilmeli, aksi hâlde zayıf olanlar sıralamayı çeker.

| Konu | Yazı sayısı | Önerilen ayrım |
|---|---|---|
| Jakuzili otel / suit | 9 | Rehber (kanonik), romantik iki gün, altı soru, fotoğraflı tur, yorucu günün ardından, teknik özet, özel gün, Deluxe vs suit, oda ölçüleri |
| Günlük / kısa konaklama / kiralık daire | 5 | Günlük otel (kanonik), tek gece saat saat, tek başına gece, daire mi otel mi, kiralıkta dikkat edilecekler |
| Rezervasyon rehberi | 3 | Kontrol listesi, konfor ve donanım, doğrudan rezervasyon |
| İş seyahati | 2 | Toplantı sabahı (tek kişi), ekip ve uzun görev |
| Genel "Şişli otel" | 12 | Otel tanıtımı, konaklama rehberi, ulaşım, bütçe, hizmetler, varış, tasarım, yatak düzeni, Twin, otel türleri |
| Apart / pansiyon | 3 | Apart mı otel mi, pansiyon mu şehir oteli mi, ev gibi bir hafta |

## 3. Yeni içerik kümeleri (bizim verilerimizden)

Gönderilen bilgiler, rakiplerin yazamayacağı yerel içeriğe dönüştürülebilir:

1. **Vize merkezleri** (Astoria, yürüyerek ~12 dk): yayında (vize rehberi). Hangi ülkenin merkezi nerede olduğu sık değiştiği için yazıda adlar ancak güncel doğrulamayla yazılmalı.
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

1. **Tamamlandı (2026-11-29):** 37 yazının hepsi editör, pazarlama ve SEO katmanlarından geçirildi; iç bağlantı ağı kuruldu; 4 yerel rehber yayında.
2. **Sıradaki 2 hafta:** Search Console temel çizgisini kaydet (küme başına gösterim, tıklama, ortalama konum).
3. **Hafta 3 ve sonrası:** Yeni rehber takvimi (içerik stratejisi belgesi, bölüm 5); her biri doğrulama bekleyen bilgiye bağlı.
4. **Sürekli:** Kazanamayan yazıları birleştir (301), ilk 10’daki yazıları güçlendir.

## 6. Yerel arama (blog dışı)

- Google İşletme Profili: kategori, fotoğraf, yorum yanıtları, ürün/hizmet listesi (kontinental kahvaltı, otopark, transfer).
- Yorum sayfası bağlantısını sitede göster.
- `Hotel` yapılandırılmış verisinde olanaklar güncel tutulur (otopark, çelik kasa, çamaşır, kahvaltı).

## 7. Kurallar

- Doğrulanmamış hiçbir iddia yazılmaz (özellikle otel hizmetleri, mesafeler, vize merkezi adları).
- Adresler (URL) değişmez; birleştirme gerekirse 301 ile ilgili yazıya yönlendirilir.
- Süreler kuş uçuşu mesafe × 1,25 ÷ 80 m/dk ile tahmin edilmiştir; gerçek yürüyüşte farklı olabilir.
