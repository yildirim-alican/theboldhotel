# Fotoğraf ve video çekim brifi

Tasarım ("Konak") **ışık ve malzeme** üzerine kurulu; çekim bunu taşımalı. Mevcut 26 fotoğrafın güçlüleri: lobi altın ışık, lobi merdiven, jakuzili suit yatak+jakuzi, deluxe şehir manzaralı, standart yatak+oturma, koridor. Zayıflar: gece cephe (870×847, minibüs/tabela), soğuk oturma salonu, dağınık standart oda, 800 px'ler. **Restoran fotoğrafı yok; Single, Twin, King, Triple fotoğrafsız; video/insan yok.**

## Teknik şartlar
RAW + JPEG; uzun kenar ≥ 3200 px; sRGB; **yatay 3:2 ve dikey 4:5 (mobil) ayrı kadraj**; sıcak beyaz dengesi 3200–4000 K; dikey çizgiler düz; HDR/aşırı keskinlik yok. Dosya adı: `oda-tipi_kadraj_nn` (örn. `king_yatak-genis_01`).

## Çekim listesi
| Konu | Kadrajlar |
|---|---|
| **Cephe** | Alacakaranlık/gece; sokak temiz (araç, tabela karmaşası yok); logo tabelası okunur; 3:2 + 4:5 |
| **Lobi/resepsiyon** | Altın ışıklı duvar, merdiven, resepsiyon (cam yansıması ve komşu tabelalar yok), oturma alanı sıcak ışıkta |
| **Her oda tipi (7)** | 1) geniş, 2) yatak detayı, 3) banyo/jakuzi, 4) malzeme yakın plan (kumaş, ahşap, mermer) — **tüm tipler**; masa üstü ve zeminde şişe/klima/uzatma kablosu yok |
| **Jakuzili suit** | Jakuzi + mum ışığı/ambiyans (yüksek çözünürlük), yeşil mermer yakın plan |
| **Restoran/kafe, kahvaltı** | Mekân geniş + tabak detayı (mevcut hiç yok) |
| **Koridor/giriş** | Mermer zemin, oda numarası, ışık |
| **Çevre** | Mecidiyeköy sokak/metro girişi (yürüme mesafesi vurgusu) |
| **Video** | Hero için 10–15 sn **sessiz, döngülü** (lobi ışığı, jakuzi suyu, perde); 1080p H.264 + WebM, ≤ 3 MB |
| **İnsan** | İsteğe bağlı; yazılı izinle |

## Teslim
Seçilmiş 80–120 kare; her biri için alt metin (TR/EN) taslağı; kullanım hakları (sınırsız dijital) yazılı. Kareler `frontend/src/data/seed/media.json` + `npm run images:migrate` ile işlenir; oda galerileri `site.json` `rooms[].images` alanına eklenir (fotoğraf geldikçe tipografik yer tutucu kendiliğinden kalkar).
