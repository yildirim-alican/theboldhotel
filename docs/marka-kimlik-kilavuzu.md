# Marka kimlik kılavuzu — The Bold Hotel Şişli

Marka ifadesi: **sakin, malzemeli, güvenilir.** Mecidiyeköy'ün şehir ışığından altın ışıklı bir iç mekâna giriş; duygu ışık, malzeme ve ritimle kurulur, slogan ve süsle değil. Kodla birebir karşılığı `frontend/src/styles/tokens.css`'tir; çelişki halinde token dosyası geçerlidir.

## 1. Logo
Kalın slab serif "THE BOLD", harf **O** yerine küre (dünya), altında ince çizgili "HOTEL". Dosyalar: `frontend/public/media/brand/logo/`.

| Varyant | Dosya | Kullanım |
|---|---|---|
| Altın | `the-bold-hotel-logo-gold.(png/webp)` | Koyu mermer yeşili zemin (footer, koyu paneller) |
| Ivory | `the-bold-hotel-logo-ivory.(png/webp)` | Fotoğraf ya da koyu zemin üstü, hero/başlık |
| Ink | `the-bold-hotel-logo-ink.(png/webp)` | Açık taş/kâğıt zemin |

- **Koruma alanı:** logonun "O" küresinin yarıçapı kadar her yönde boşluk. **En küçük boyut:** genişlik 96 px (baskıda 25 mm).
- Zemine göre varyantı seçin; kontrast ≥ 4.5:1 olmalı. Renk, oran ve harf aralığı değiştirilmez; gölge, çerçeve, eğme, döndürme yok.
- Karmaşık fotoğraf üstünde logo okunmuyorsa koyu bir tonal örtü (scrim) kullanın.
- Vektör (SVG) dosyası temin edildiğinde bu bölüme eklenecek.

## 2. Renk — 60 / 30 / 10
| Pay | Rol | Ad | Hex | Token |
|---|---|---|---|---|
| 60 % | Yüzey | Taş | `#F6F2EA` | `--surface` |
| | | Taş (alçak) | `#EFE9DE` | `--surface-low` |
| | | Taş (yüksek) | `#E6DFD0` | `--surface-high` |
| | | Kâğıt | `#FCFAF6` | `--paper` |
| 30 % | Yapı | Mermer yeşili | `#1E3530` | `--marble` |
| | | Mermer (yüksek) | `#2A4640` | `--marble-high` |
| | | Mürekkep (metin) | `#1C2127` | `--ink` |
| | | Mürekkep (ikincil) | `#5A5346` | `--ink-muted` |
| 10 % | Vurgu | Altın | `#C9A24A` | `--gold` |
| | | Altın (parlak, koyu zeminde küçük metin) | `#DDBD6C` | `--gold-bright` |
| | Mermer üstü metin | Fildişi | `#F3EEE2` | `--on-marble` |
| | Durum | Başarı / Hata / Uyarı | `#2F6B4B` / `#A23B32` / `#8A5A12` | `--success` `--danger` `--warn` |

Kurallar:
- **Altın yalnızca birincil rezervasyon eylemi** ve tek ince vurgudur. Hover, kenarlık, dekor için kullanılmaz.
- Altın düğme üstünde metin her zaman mürekkep (`#1C2127`).
- Ahududu/kadife renkleri yalnızca fotoğrafta bulunur; arayüzde kullanılmaz.
- Tüm metin çiftleri WCAG AA'yı geçer; `npm run build` doğrular (`check-contrast`).

## 3. Tipografi
| Rol | Yazı tipi | Not |
|---|---|---|
| Başlık | **Fraunces** (değişken: ağırlık, optik boyut) | Ağırlık 600–650; harf aralığı −0.015 … −0.025 em; satır aralığı ≈ 1.05 |
| Gövde / arayüz | **Instrument Sans** (değişken) | Satır aralığı 1.5; Türkçe karakterler (ĞÜŞİÖÇ ığüşöç İ/ı) doğrulandı |

Ölçek akışkandır (`--t-1 … --t-9`; gövde 16 → 17 px). Başlıklar 2–6 kelime, `text-wrap: balance`. Sayılar `lining-nums`. Büyük harf yalnızca küçük etiketlerde, 0.12 em aralıkla.

## 4. Yerleşim, boşluk, şekil
- 8 pt boşluk tabanı (`--space-1 … 10`); içerik genişliği 1280 px (büyük ekranda orantılı büyür).
- Köşeler: alan 10 px · medya 12 px · kart 24 px · panel 32 px · hap · kemer (yalnızca anahtar görsellerde).
- Yükseklik gölgeyle değil tonal yüzey ve ince çizgiyle; tek hover kaldırması `--lift`.
- Bölüm ritmi: taş → mermer yeşili panel → taş. Gereksiz çizgi, kutu, rozet ve etiket yok. Simetri ve altın oran (≈ 1.618) bölmeleri tercih edilir.

## 5. Görsel dil
- **Işık ve malzeme:** sıcak altın ışık (3200–4000 K), yeşil mermer, meşe parke, kadife. Ağır filtre/HDR yok.
- Odalar: geniş kadraj + yatak detayı + banyo/jakuzi + malzeme yakın planı. Dağınıklık, şişe, klima, kablo ve komşu tabela kadraja girmez.
- Görsel çifti: düz görsel + altında alt yazı (Aman/Hoxton tarzı); kart kutusu yok.
- Fotoğraf yoksa tasarlanmış tipografik yer tutucu kullanılır, bej boş kutu bırakılmaz. Ayrıntı: [foto-cekim-brifi](foto-cekim-brifi.md).
- İkonlar: 24 px ızgara, 1.6 px çizgi, yuvarlak uç; dairesel düğme içinde (sosyal medya).

## 6. Ses tonu
Kısa, somut, olgusal; bir cümle bir bilgi; üstünlük ve klişe yok; doğrulanmamış bilgi yazılmaz; düğme etiketi tek: **Rezervasyon / Book now**. Tam kurallar: [ses-tonu](ses-tonu.md).

## 7. Hareket ve etkileşim
- Süreler 150 / 300 / 600 ms; yay eğrisi yalnızca küçük geri bildirimlerde.
- Hover sakin: alt çizgi, %6–14 ton ya da ≤ 1.02 ölçek; renk dönüşü yok. Odak halkası her zaman görünür.
- `prefers-reduced-motion`, `prefers-reduced-transparency`, `forced-colors` ve JS kapalı durumları desteklenir.

## 8. Yapma listesi
- Logoyu esnetme, renklendirme, gölgelendirme; altını dekor için kullanma.
- Yeni renk, yarıçap veya gölge değeri token dışında tanımlama.
- Ünlem, klişe sıfat ("büyüleyici", "eşsiz"), kanıtsız üstünlük kullanma.
- Düşük çözünürlüklü, sahte ya da lisanssız görsel kullanma.

## 9. İletişim varlıkları
Telefon, adres, saatler ve sosyal hesaplar panel/`site.json` içinde tek yerde tutulur; belgelere ve şablonlara elle kopyalanmaz.
