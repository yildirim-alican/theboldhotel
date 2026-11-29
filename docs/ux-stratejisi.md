# The Bold Hotel Şişli — Tasarım sistemi ve UX stratejisi ("Konak")

Bu belge ön yüzün **neyi, hangi sırayla ve neden** gösterdiğini ve tasarım sisteminin kurallarını tanımlar. Yeni bölüm/bileşen eklerken önce buraya, sonra `frontend/src/styles/tokens.css`'e bakılır.

## 1. Hedef
Komisyonsuz **doğrudan rezervasyon** payını artırmak; otelin sıcak, güvenilir ve premium algısını korumak. Ölçüt: `booking_search` → `begin_booking` / `generate_lead`, mobil hızlı rezervasyon kullanımı.

## 2. Konsept: "Konak"
Mecidiyeköy'ün şehir ışığından, altın ışıklı ve malzemeli (mermer, meşe, kadife) bir iç mekâna giriş. Logodaki kalın slab serif ve küre = "Bold". Duygu; **ışık, malzeme ve ritimle** kurulur, slogan ve süs ile değil.
- **Malzeme paleti = marka.** Renkler çekimlerden türetilmiştir (lobi altın ışığı, jakuzi yeşil mermeri, meşe parke, kadife). Oda kartlarında yalnızca fotoğrafta doğrulanan malzemeler "swatch" olarak gösterilir (`lib/rooms.ts → roomMaterials`).
- **İmza şekiller:** küre → daire; mimariden kemer (yalnızca anahtar görsellerde). Başka süs yok.
- **Ses tonu:** `docs/ses-tonu.md`.

## 3. Renk — 60 / 30 / 10
| Pay | Rol | Token |
|---|---|---|
| 60 % | Yüzey "taş" | `--surface`, `--surface-low`, `--surface-high`, `--paper` |
| 30 % | Yapı "mermer yeşili" + "mürekkep" | `--marble`, `--marble-high`, `--ink`, `--ink-muted`, `--oak` |
| 10 % | Vurgu "altın" | `--gold` (yalnızca birincil rezervasyon eylemi), `--gold-bright` (mermer üstünde küçük metin) |

Bölüm yüzeyi `.on-stone | .on-stone-low | .on-paper | .on-marble` ile seçilir; metin/çizgi renkleri `--fg/--fg-muted/--rule` rol çiftinden gelir. Kontrast `npm run build` içinde `scripts/check-contrast.mjs` ile (AA) doğrulanır.

## 4. Tipografi, boşluk, şekil, hareket
- **Fraunces** (değişken, optik boyut) başlıklar; **Instrument Sans** gövde. Ölçek `--t-1…--t-9`, boşluk 8 pt `--space-1…10`.
- Köşeler `--r-field 8 / --r-card 20 / --r-panel 32 / --r-pill / --r-arch`. Yükseklik gölgeyle değil tonal yüzey + ince çizgiyle; hover'da tek `--lift`.
- Hareket yalnızca CSS: `animation-timeline: view()` ile belirme (`[data-reveal]`), `.drift` ile hafif parallax, View Transitions, yaylı `--spring`. Destek yoksa / `prefers-reduced-motion` açıksa her şey görünür; JS gerekmez. WebGL, pinleme, özel imleç, GSAP **yoktur**.

### Etkileşim dokunuşları
Başlık aşağı kaydırınca gizlenir, yukarı kaydırınca geri gelir (odakta ve menü açıkken gizlenmez) · oda şeridinde ok düğmeleri + ilerleme çizgisi (mobilde yalnızca kaydırma) · görseller yüklenince yumuşakça belirir (`initImages`, yalnızca JS varken) · müsaitlik çubuğunda gece sayacı · hero görseli yumuşakça yerine oturur. Hepsi `prefers-reduced-motion`'a saygılıdır.

### Oran, simetri ve çizgi kuralları
- **Altın oran (1.618 : 1)** yan yana düzenlerde (`.split`), kart görselinde (`.card__media`) ve sayfa başlığı görselinde (2.618 : 1) kullanılır. Bölüm ritmi akışkan `--sec`; sıkı bölüm = `--sec / φ`.
- **Simetri:** bölüm başlıkları ortalı (`SectionHead align="center"`; bölme içinde `start`), modül ızgaraları eşit sütunlu (`auto-fit`), oda kartlarında son satır ortalı (7 oda = 4 + 3), footer ve kapanış ortalı.
- **Çizgi yok:** ayrım boşluk ve tonal yüzeyle yapılır. Çizgi yalnızca işlev gerektiğinde: form kontrolü sınırı (`--control-line`, ≥ 3:1) ve seçim çipleri. Tablolar zebra ile okunur.
- **Seçicilik:** hero'da tek birincil eylem dock'taki altın düğme; başlıktaki düğme sakin (çerçeveli) kalır, kaydırınca altına döner.
- **Ölçek:** tip ölçeği modüler (1.2 → 1.25), 1920 px'te kök yazı %112.5, 2560 px'te %137.5; içerik genişliği 1280 → 1360 → 1520 → 1680 px.

### Sadeleştirme kuralları (budama)
- **Etiket (eyebrow) yok:** bölüm/sayfa başlıklarının üstünde küçük etiket kullanılmaz (`SectionHead` ve `PageHero` etiket almaz). Etiket yalnızca gerçek bir sınıflandırma taşıdığında kalır: footer sütun başlıkları, iletişim kanalı adı, kampanya durumu.
- **Tekrar yok:** bir bilgi bir yerde geçer. Kapanış CTA'sı, istatistik satırı, kart altı "incele" bağlantısı, dock başlığı, oda sayfasında başlık/özellik tekrarı kaldırıldı; kartın tamamı zaten bağlantı.
- **Konaklama bilgisi** ince bir onay listesidir (başlık + açıklama kartları yok).
- **Ortak yapılar tek yerde:** `.rows`, `.row__*`, `.walk`, `.title-md`, `.list-check`, `.steps`, `.panel`, `.form-panel` `components/content.css`'tedir; sayfalara özel kopya stil yazılmaz. `check-design` kullanılmayan sınıfları uyarı olarak listeler.

### Referans kalıp, cam ve şekil dili
- **Referans:** Aman ve The Hoxton incelendi: düz dikdörtgen görsel + altında yazı (başlık, olgu, altı çizili bağlantı), yatay şerit + ince ilerleme çizgisi, tek koyu "Rezervasyon" eylemi, cam ve çerçeve yok. Butik/suit konumlandırmasında lüks = **ölçülülük**; bu yüzden kartlar düz, köşeler 12 px, kemer/pencere şekli yok.
- **Kart:** `.card` = görsel (4:5) + `card__body`; gölge, çerçeve, cam yok. Hover: görsel yavaşça yakınlaşır, başlığın altı çizilir.
- **Oda şeridi (ana sayfa):** ≥ 900 px ve hareket serbestken bölüm sabitlenir, **aşağı kaydırdıkça kartlar sağa akar** (yükseklik = ekran + şerit mesafesi; `data-hscroll`). Mobil / hareketi azalt / JS yok: kaydırılabilir şerit. İlerleme çizgisi + "01 / 07" sayaç.
- **Cam yalnızca arkasında görsel veya değişen içerik olan yerde:** hero müsaitlik pill'i, kaydırınca header, dil menüsü, mobil alt bar, çerez bandı, rezervasyon çekmecesi. Düz yüzeylerde (karo, SSS, kart) cam yok. Geri dönüşler: `@supports not (backdrop-filter)`, `prefers-reduced-transparency`, `forced-colors`.
- **Rezervasyon çubuğu:** tek pill (giriş · çıkış · misafir · eylem), alanlar yalnızca boşlukla ayrılır; oda seçimi çekmecede. Mobilde iki sütunlu yumuşak panel.
- **Işık ve doku:** yüzeylere tek kaynaklı sıcak ışık sızıntısı (`--glow-*`), mermer bölümlerde çok düşük opaklıkla film tanesi. Fotoğrafı olmayan oda: taş gradyanı + yumuşak altın disk.

### Harita kapağı
`MapFacade` otelin **gerçek koordinatından** (`site.json` → `lat/lng`) üretilmiş OpenStreetMap çizimidir: gerçek yollar, binalar, metro hattı, otel binası ve yakın durak/AVM etiketleri. Veri `npm run map:build` (scripts/build-map.mjs) ile `src/data/map-geo.json`'a yazılır; çalışma zamanında dış istek yoktur. Koordinat değişirse betik yeniden çalıştırılır. Atıf (© OpenStreetMap contributors, ODbL) haritada görünür kalmalıdır. "Haritayı göster" isteğe bağlı canlı Google Maps iframe'ini yükler.

## 5. Bileşen kuralları
- **Buton:** `filled` (altın; yalnızca rezervasyon), `outline`, `tonal`, `text`. Tek etiket "Rezervasyon" / "Book now".
- **Kart:** tek aile `.card` (düz görsel + alt yazı), `.stat` (düz karo), `.poster` (fotoğrafsız oda); kartın tamamı tek bağlantı (`.card__title a::after`).
- **Yer tutucu:** fotoğrafı olmayan oda `RoomCover` → `.poster` (tipografik); başka odanın fotoğrafı asla kullanılmaz.
- **Katmanlar:** `@layer reset, tokens, base, layout, components, utilities`. `!important`, token dışı renk/px-radius/gölge **yasak** (`scripts/check-design.mjs` build'i düşürür).

## 5b. Sayfa akışı (anasayfa)
hero (tam ekran görsel + müsaitlik çubuğu) → konak (kemerli görsel, 3 olgu) → oda tipleri (yatay kaydırma) → konaklama (mermer yeşili bant, bento) → konum → günlük, SSS, kapanış. Her bilgi tek yerde geçer.

## 6. Misafirin karar yolculuğu
| Soru | Yanıt | Nerede |
|---|---|---|
| "Tarihlerimde yer var mı?" | Anlık müsaitlik (HMS, arızada ARI önbelleği/yedek kanal — bkz. `hms-entegrasyon.md`) | Hero çubuğu, başlıktaki "Rezervasyon" |
| "Burası nasıl bir yer?" | Hero görseli + kısa tanıtım | Hero, "Otel" bölümü |
| "Odam nasıl olacak?" | Büyük fotoğraf + olgu + malzeme | Odalar, oda sayfaları |
| "Neler dahil?" | Saatler ve hizmetler | Konaklama bandı |
| "Nerede, nasıl giderim?" | Harita + yürüme süreleri | Konum |
| "Sorum var" | Telefon/WhatsApp/form | Footer, İletişim, mobil alt bar |

## 7. Değişmezler
`check-seo/hreflang/llms`; tek `h1`; `dir=rtl` için mantıksal özellikler; JS'siz tam içerik; Lighthouse mobil bütçesi; JS kancaları (`data-open-booking`, `data-track`, `data-lightbox`, `data-filter`, `data-menu-toggle`, `data-map*`, `data-lead-form`, `data-availability-bar`, `data-consent*`, `data-lang-switch`) ve `view-transition-name: room-<id>`.

## Güncelleme: harita, sosyal medya, rezervasyon çubuğu, blog
- **Harita kapağı:** otelin reklamını yaptığı noktalar (Mecidiyeköy Metro, Metrobüs, Trump AVM, Astoria, Cevahir) işaretlenir; görünüm bu noktalara sığacak şekilde ölçeklenir (`npm run map:build`). Sokak vurgusu/şeritleme yok. OSM atıfı zorunlu.
- **Sosyal medya:** Instagram ve WhatsApp dairesel ikon düğmeleri (`SocialLinks.astro`) başlıkta (≥1280 px), mobil menüde ve footer'da; metin bağlantısı yok.
- **Rezervasyon çubuğu:** gece sayısı seçilen tarihlerden ayrı bir sütunda gösterilir.
- **Slider:** görünüm yüksekliği (svh) kadar, sayfa bloğu gibi; oda kartlarında renk topu/olgu satırı yok, "Odayı incele" sağa hizalı.
- **Adlandırma:** "Kampanyalar" → "Blog" (site, panel `/yonetim/blog`; eski `/yonetim/kampanyalar` takma ad olarak çalışır).

## Güncelleme: İstanbul bölümü, hero, tanıtım alanı, harita
- **İstanbul'da nereye?** Üç koleksiyon: *Yakın çevre* (Zorlu Center, Cevahir, Nişantaşı, Taksim–İstiklal), *Şehrin ikonları* (8 yapı), *Akıllı tercihler* (Ortaköy, Kadıköy). 14 özgün illüstrasyon (`LandmarkArt`), dengesiz boyutlu 12 sütunluk mozaik, dört renk dünyası (mermer, mürekkep, kum, altın); ad ve semt üstte, sahne altta. Pencere/kemer kalıbı yok. Süre/mesafe yazılmaz (doğrulanmadı). Panelde `/yonetim/mekanlar`: koleksiyon, çizim, metin, sıra.
- **Hero:** başlık markadan çok eyleme çağırır ("Odanızı şimdi ayırın; İstanbul'a rahat başlayın."); marka başlıkta ve logoda.
- **Otel tanıtımı:** dev "36 oda" rakamı, üç farklı mekân fotoğrafından (lobi, jakuzili suit, King oda) bindirmeli kolaj ve "7/24 Rezervasyon" kartı; sıcak, samimi slogan.
- **Rezervasyon çubuğu (dar ekran):** her alan bir satır; etiket başta, değer yanında.
- **Harita:** Gülbağ metro dahil tüm işaretli noktalara sığacak ölçek; aynı yolun parçaları zincirlenip tek çizgi çizilir, yol renkleri opaktır (üst üste binme yok).
- **Navbar:** dil ve sosyal simgeler menü bağlantılarıyla aynı yazı boyutu/ağırlığı ve dolgu ritmini taşır. Footer'da giriş/çıkış saati yok.

## Güncelleme: İstanbul akışı ve Blog geçişi
Karolar kaydırırken derinlikten yaklaşıp yerine oturur, çıkarken geri çekilir (yalnızca CSS, `animation-timeline: view()`). Three.js (tembel yüklenen ayrı parça) karoları WebGL düzlemleri olarak çizer: kaydırırken kameraya yaklaşır, çıkarken derinliğe çekilir; ardından Blog kartları blur + kayma ile yumuşakça belirir. Sis katmanı yoktur. Hareketi azalt / veri tasarrufu / WebGL yok durumlarında Three.js yüklenmez, içerik her zaman görünür. Karolar gerçek foto/video için `media` / `video` alanlarını destekler. Plan ve şartname: [anim-istanbul-gecisi.md](anim-istanbul-gecisi.md).
