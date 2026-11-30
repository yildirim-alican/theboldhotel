# Site sayfa denetimi (blog dışı sayfalar)

Tarih: 2026-11-30. Yöntem: blogdaki altı katman (baş editör, marka sesi, reklam/pazarlama, SEO, yerel rehber, doğrulama; bkz. `blog-ekip-gorev-tanimi.md`) ve `ses-tonu.md`. Olgu kaynağı: o belgedeki doğrulanmış liste ve güncel oda ölçüleri (Single 12, Double Standart 20, Twin ve Triple 28, King, Deluxe ve Deluxe Jacuzzi Suit 34 m²; Triple yan yana 3 ayrı yatak; Deluxe 2 kişi, talep üzerine +1).

Kapsam: ana sayfa, oda listesi, 7 oda sayfası, konum, sağlık turizmi, kurumsal, iletişim, galeri; TR ve EN. Acentalar ve blog bu turun dışında.

## 1. Özet tablo (denetim öncesi)

| Sayfa | Başlık / açıklama uzunluğu | H1 / H2 sırası | Kısaca | SSS | Doğrulanmamış iddia, klişe, eski veri |
|---|---|---|---|---|---|
| Ana sayfa | TR/EN geçerli | H1 sonra H2’ler düzgün | Yok | 9 soru (TR/EN) | “butik otel” (EN “Boutique”), “evinizdeki sıcaklıkta”, “7/24 hizmetinizdeyiz”, “7/24 Rezervasyon” etiketi, EN özette “personal welcome”, otopark ve ütü ücret durumu yok |
| Oda listesi | Geçerli | Düzgün | Yok | Var | “anında”, tabloda eksik özellikler “—” görünüyor ve “otel güncelliyor” notu |
| 7 oda sayfası | Geçerli | H1, gizli H2, H2 | Yok | **Yok** | Özetlerde klişe (“sıcak bir üs”, “loş atmosfer”, “balayı ve özel günlerin adresi”); özel banyo, klima, TV yalnızca bazı odalarda işaretli; Triple’da yatak düzeni boş; Deluxe +1 yalnızca metinde; oda şemasında Triple için 1 yatak |
| Konum | Geçerli | Düzgün | Yok | Var | EN’de metrobüs “bir dakika” (TR’de 11 dk: **çelişki**); “şehrin merkezinde, her yere yakın”; “otel transferi kapıdan kapıya” (ücretli olduğu yazılmamış) |
| Sağlık turizmi | EN geçerli, TR description 166 | H2’ler düzgün | Yok | Var (2 soru) | Description’da “7/24 oda servisli” (yasak: 24 saat oda servisi yok); “hastane transferi” ve “taburcu” varsayımı; “sizi bekler”; hijyen kuralı iddiası |
| Kurumsal | TR başlık kesik (“…| The Bold”) | Düzgün | Yok | **Yok** | Başlık özensiz kısalmış |
| İletişim | Geçerli | Düzgün | Yok | Var | “7/24 telefon ve WhatsApp” (7/24 olan resepsiyondur) |
| Galeri | Geçerli | Düzgün | Yok | **Yok** | “altın ışıklı lobi”, “profesyonel fotoğraf”, EN’de var olmayan “City-View Suite”; Triple fotoğrafları galeride **hiç gösterilmiyor** |

Ortak: her sayfada iç bağlantı zayıftı; FAQPage şeması `url`, `inLanguage`, `isPartOf` taşımıyordu; WebPage şemasında `speakable` yoktu; otel olanak listesinde otopark ve ütünün ücretsiz, çamaşırın ve transferin ücretli olduğu görünmüyordu.

## 2. Yapılan düzeltmeler

**Metin (site.json, şablonlar).** Başlıklar emotion-first ve olgusal yazıldı; klişeler, “butik”, “oda servisi”, “hastane transferi”, “profesyonel” ve “altın ışık” kaldırıldı. Tüm başlık/description uzunlukları 50–60 / 140–160 aralığında. Ana sayfa H1: “Yolculuktan sonra sakin bir oda.”

**Olgular.**
- Oda listesinde ve her oda sayfasında özel banyo, klima ve TV artık tüm odalarda işaretli (doğrulanmış listede genel).
- Triple: “Yan yana üç ayrı yatak” (`bed: triple`).
- Deluxe: iki kişi, “talep üzerine +1” alanı (`occupancy_extra`), sayfada ve şemada görünür.
- Otopark ve ütü ücretsiz; çamaşır, kuru temizleme ve havalimanı transferi ücretli; kahvaltı ücretli ve önceden haber verilir. Olanak listesi ve SSS buna göre düzeldi.
- “Akşam yemeği yok, odalarda mutfak yok” sorusu ana sayfa, oda listesi, iletişim ve 7 oda sayfasına SSS olarak eklendi.
- Konum EN’deki metrobüs süresi (1 dk) TR ile aynı (yaklaşık 11 dk) yapıldı.
- Sağlık turizmi: hastane transferi ve oda servisi iddiaları çıktı; yalnızca doğrulanmış yürüme süresi (Florence Nightingale yaklaşık 20 dk) ve ücretli havalimanı transferi kaldı.

**GEO/AEO.**
- Yeni `Short.astro` bileşeni: her sayfada “Kısaca” / “In short” cevap kutusu (sayfa verisindeki `short` alanı) ve 2–3 iç bağlantı.
- Görünür SSS: oda sayfalarına (her biri ortak 3 + 1 odaya özel soru), galeriye (2) ve kurumsala (2) eklendi.
- Şema: WebPage’e `abstract` ve `speakable` (`h1`, `.page-short`); FAQPage’e `url`, `inLanguage`, `isPartOf`; HotelRoom’a `url`, `inLanguage`, Triple için 3 yatak, Deluxe için `additionalProperty` (ek kişi).
- Varlık adları tutarlı: “The Bold Hotel Şişli”, “Şişli-Mecidiyeköy metro istasyonu”, oda adları `site.json` ile birebir.

**Galeri.** Triple bölümü eklendi (fotoğraflar medya dizininde vardı).

## 3. Açık noktalar (otel onayı)

- Double Standart’ın “çift veya iki ayrı yatak” düzeni mevcut veride duruyor; doğrulanmış listede yok. Onay gelene kadar odalar sayfasında ve şemada olduğu gibi bırakıldı.
- Deluxe oda için yatak türü boş (gösterilmiyor).
- Acentalar sayfası (“butik tur operatörleri”, “VIP misafirler”) bu turda ele alınmadı.
- Resepsiyonun yanı sıra telefon ve WhatsApp’ın gece de yanıtlanıp yanıtlanmadığı doğrulanmadı; metinler yalnızca “resepsiyon 7/24 açık” diyor.

## 4. Kontrol

`npm run build`: design, contrast AA, SEO (50–60 / 140–160, tek H1, canonical), hreflang ve llms kapıları geçti.
