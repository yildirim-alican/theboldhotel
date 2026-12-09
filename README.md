<div align="center">

<img src="frontend/public/media/brand/logo/the-bold-hotel-logo-ink.webp" alt="The Bold Hotel logosu" width="220">

# The Bold Hotel Şişli

**Mecidiyeköy'deki 36 odalı The Bold Hotel Şişli'nin dijital kimliği: iki dilli web sitesi ve yönetim paneli.**
Sakin, malzemeli, güvenilir.

[Canlı önizleme](https://yildirim-alican.github.io/theboldhotel/) · [Tasarım sistemi](#4-tasarım-sistemi) · [Mimari](#7-mimari) · [Belgeler](#17-belgeler-dizini)

<sub>Önizleme `noindex`; panel ve `/api` olmadığı için formlar orada gönderilmez.</sub>

<p>
  <img src="docs/img/home-desktop.webp" alt="Ana sayfa, masaüstü" width="64%">
  <img src="docs/img/home-mobile.webp" alt="Ana sayfa, mobil" width="22%">
</p>

</div>

---

## İçindekiler

1. [Proje özeti](#1-proje-özeti)
2. [Marka kimliği](#2-marka-kimliği)
3. [Konsept ve tema](#3-konsept-ve-tema)
4. [Tasarım sistemi](#4-tasarım-sistemi) — renk, tipografi, boşluk, şekil, ışık
5. [Hareket ve etkileşim](#5-hareket-ve-etkileşim)
6. [Sayfa mimarisi ve ana sayfa kurgusu](#6-sayfa-mimarisi-ve-ana-sayfa-kurgusu)
7. [Mimari](#7-mimari)
8. [Rezervasyon ve entegrasyonlar](#8-rezervasyon-ve-entegrasyonlar)
9. [Yönetim paneli](#9-yönetim-paneli)
10. [İçerik ve marka sesi](#10-i̇çerik-ve-marka-sesi)
11. [Medya hattı](#11-medya-hattı)
12. [SEO, GEO ve yapay zekâ görünürlüğü](#12-seo-geo-ve-yapay-zekâ-görünürlüğü)
13. [Kalite kapıları](#13-kalite-kapıları)
14. [Güvenlik](#14-güvenlik)
15. [Yayın ve işletim](#15-yayın-ve-işletim)
16. [Geliştirme ortamı](#16-geliştirme-ortamı)
17. [Belgeler dizini](#17-belgeler-dizini)
18. [Durum ve yol haritası](#18-durum-ve-yol-haritası)
19. [Lisans](#19-lisans)

---

## 1. Proje özeti

The Bold Hotel Şişli 2019'dan beri Mecidiyeköy'de konuk ağırlıyor. Bu depo, otelin kimliğini web'e taşıyan sistemin tamamı: eski WordPress sitesinin yerini alan, sıralama kaybı olmadan taşınan, hızlı, erişilebilir, çok dilli ve doğrudan rezervasyona yönelik bir site ve onu yöneten panel. İki parçadan oluşuyor:

| Parça | Ne yapıyor |
|---|---|
| **Genel site** | Astro ile statik HTML olarak derleniyor. JavaScript kapalıyken de içeriğin tamamı görünüyor. |
| **Panel ve API** | Küçük, bağımlılıksız bir PHP 8.2 + MySQL 8 uygulaması. İçerik, oda, blog, medya, rezervasyon talepleri, mesajlar ve müsaitlik burada yönetiliyor. |

Bir bakışta:

| | |
|---|---|
| Otel | The Bold Hotel Şişli · Selahattin Pınar Cd. No:28, Mecidiyeköy, Şişli/İstanbul |
| Oda | 36 oda, 7 oda tipi |
| Diller | Türkçe ve İngilizce yayında; Almanca, Rusça, Arapça planlı |
| İçerik | 68 TR + 68 EN blog yazısı, 7 oda sayfası, 33 SSS, 49 İstanbul simgesi/durağı |
| Ön yüz | Astro 7, tek Preact adası, saf katmanlı CSS |
| Arka yüz | PHP 8.2+ (Composer yok), MySQL 8, AES-256-GCM, argon2id, TOTP |
| Yayın | FTP paketi, Apache `.htaccess`, Node ve SSH gerektirmeyen hosting |

**Kimlik ölçüttür:** bu projede marka bir süs değil, her kararın sınandığı ölçüt. Renk, yazı tipi, hareket, metin ve kod kararlarından biri otelin marka ifadesini ("sakin, malzemeli, güvenilir") taşımıyorsa siteye girmez.

---

## 2. Marka kimliği

### Marka fikri (otelin)

> Her konuk, nedenini bilmesek de, konforlu, güvenli ve huzurlu bir konaklama yaşar; dönmek ve bir yakınına anlatmak ister.

Otelin dört sözü: **konfor · güven · huzur · özen.** Beşincisi: her gelişte yeni bir rota. Bu fikir hedeflenen bir sonuçtur, bir iddia değildir; metinlerde "dönmeye ve anlatmaya değer olmayı hedefliyoruz" diye yazılır.

### Marka ifadesi

**Sakin, malzemeli, güvenilir.** Otelin kendini anlatış biçimi bu üç sıfatta toplanıyor. Her biri hem otelin dilinde hem sitenin davranışında somut bir kurala dönüşüyor:

| Sıfat | Otelin dilinde | Sitenin davranışında |
|---|---|---|
| **Sakin** | Kısa, olgusal cümle; ünlem ve "en iyi" yok | Hareket yönlendirir, dikkat çekmeye çalışmaz; tek hover dili; altın yalnızca rezervasyon eyleminde |
| **Malzemeli** | Odayı eşyayla değil okurun durumuyla anlatır | Taş, mermer yeşili, film tanesi, sıcak ışık; kartlar düz görsel ve alt yazı |
| **Güvenilir** | Otelin yapmadığını açıkça söyler (akşam yemeği yok, tıbbi hizmet yok) | Doğrulanmamış olgu yazılmaz; müsaitlik tahmin edilmez; WCAG AA; JavaScript yokken de tam içerik |

### Logo

<p>
  <img src="frontend/public/media/brand/logo/the-bold-hotel-logo-gold.webp" alt="Altın logo" height="70">&nbsp;&nbsp;
  <img src="frontend/public/media/brand/logo/the-bold-hotel-logo-ink.webp" alt="Mürekkep logo" height="70">
</p>

"THE BOLD" slab serif ile yazılıyor, **O** harfinin yerinde bir küre duruyor; altında ince bir "HOTEL" var. Küre logonun imzası; ana sayfadaki "dünyanın neresinden gelirseniz gelin" cümlesi ve dünya haritasıyla aynı fikri paylaşıyor.

| Sürüm | Kullanım |
|---|---|
| Altın | Koyu (mermer) zemin |
| Ivory | Fotoğraf ve koyu zemin |
| Ink | Açık (taş) zemin |

Koruma alanı küre yarıçapı kadar; en küçük genişlik ekranda 96 px, baskıda 25 mm. Dosyalar: `frontend/public/media/brand/logo/` (PNG ve WebP). Vektör (SVG) sürümü temin edilecek.

### Slogan

Ana sayfa H1'i tek satır, alt başlıksız:

> **Her {an} {eylem} değer bir İstanbul.**
> *"Her konaklamanızda anlatmaya değer bir İstanbul."*
> EN: *"Every stay, an Istanbul worth telling."*

İki sözcük yuvası **aynı anda** değişiyor; biri yukarı çıkarken öteki aşağı iniyor. 9 × 10 − 1 = **89 Türkçe**, 9 × 9 − 1 = **80 İngilizce** varyant var ve hepsi eşit olasılıklı. Seçim "karıştırılmış torba" ile yapılıyor: her tur her geçerli çift tam bir kez gösteriliyor. Gerçek ilk sözcükler HTML'de duruyor; hareket azaltmada ve JavaScript yokken sabit kalıyor (`src/motion/rotator.ts`).

---

## 3. Konsept ve tema

Tema adı **"Konak"**: kireç taşı, kâğıt, mermer yeşili ve mürekkep. Otelin sakin ve malzemeli ifadesini görsel dile çeviren bu palet; bir yüzeyden ötekine geçerken ışığın nasıl düştüğüyle de tamamlanıyor.

| Fikir | Karşılığı |
|---|---|
| **Malzeme** | Taş (açık zemin), mermer yeşili (koyu zemin), film tanesi (mermere dokunsal derinlik), cam kartlar |
| **Işık** | Bölümlere yön veren tek bir sıcak kaynak: sağ üst köşedeki lamba. Altın, %12–20 opaklıkla ışık sızıntısı olarak da kullanılıyor |
| **Ritim** | Bölümler `taş → açık taş → mermer` sırasıyla dönüyor; yan yana aynı yüzey gelmiyor |
| **Oran** | Altın oran (1:1.618): bölüm boşlukları, iki sütunlu bölmeler, sıkı bölüm = ana ÷ φ |
| **Dünya** | Otel İstanbul'da, konuk dünyanın her yerinden: dünya haritası, şehir geçişleri, İstanbul simgeleri |

---

## 4. Tasarım sistemi

**Tek doğruluk kaynağı:** [`frontend/src/styles/tokens.css`](frontend/src/styles/tokens.css). Çelişkide token dosyası geçerli; bileşenler yalnızca `var(--…)` kullanıyor ve `check-design` kapısı bunu derlemede denetliyor.

### Renk: 60 / 30 / 10

| Pay | Rol | Token | Değer |
|---|---|---|---|
| 60 % | Yüzey: **taş** | `--surface` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-F6F2EA?style=flat-square) `#F6F2EA` |
| | Yüzey: alçak taş | `--surface-low` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-EFE9DE?style=flat-square) `#EFE9DE` |
| | Yüzey: yüksek taş | `--surface-high` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-E6DFD0?style=flat-square) `#E6DFD0` |
| | Kâğıt (kart) | `--paper` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-FCFAF6?style=flat-square) `#FCFAF6` |
| 30 % | Yapı: **mermer yeşili** | `--marble` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-1E3530?style=flat-square) `#1E3530` |
| | Mermer, yüksek | `--marble-high` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-2A4640?style=flat-square) `#2A4640` |
| | Metin: **mürekkep** | `--ink` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-1C2127?style=flat-square) `#1C2127` |
| | İkincil metin (taş üstünde) | `--ink-muted` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-5A5346?style=flat-square) `#5A5346` |
| 10 % | Vurgu: **altın** | `--gold` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-C9A24A?style=flat-square) `#C9A24A` |
| | Altın: hover / press | `--gold-hover` / `--gold-press` | `#D6B05A` / `#B78F3B` |
| | Mermer üstünde küçük altın metin (AA) | `--gold-bright` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-DDBD6C?style=flat-square) `#DDBD6C` |
| Mermer üstü | Metin | `--on-marble` / `--on-marble-muted` | `#F3EEE2` / `#C3CBC4` |
| Durum | Başarı · Hata · Uyarı | `--success` · `--danger` · `--warn` | ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-2F6B4B?style=flat-square) `#2F6B4B` · ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-A23B32?style=flat-square) `#A23B32` · ![](https://img.shields.io/badge/-%20%20%20%20%20%20%20%20-8A5A12?style=flat-square) `#8A5A12` |

**Altın kuralı:** altın yalnızca birincil rezervasyon eylemi ve tek bir ince vurgu için. Marka renklerinin dışındaki tek istisna, WhatsApp ve Instagram simgelerinin üzerine gelme rengi.

Tüm metin/zemin çiftleri **WCAG AA** için `check-contrast` kapısından geçiyor; form kontrolü sınırı ≥ 3:1.

### Tipografi

| Rol | Yazı tipi | Ağırlık | Not |
|---|---|---|---|
| **Başlık** | **Fraunces** (değişken) | 600–650 | Sıcak, serifli görüntü; yedek: Iowan Old Style, Georgia |
| **Gövde ve arayüz** | **Instrument Sans** (değişken) | 400–600 | Sade, okunaklı grotesk; yedek: `system-ui` |

İkisi de `@fontsource-variable` ile kendi sunucumdan geliyor (üçüncü taraf font isteği yok).

**Akışkan ölçek:** oran 360 px'te 1.2, 1440 px'te 1.25; gövde 16 → 17 px. Arada `clamp()` ile akıyor.

| Token | Değer | Kullanım |
|---|---|---|
| `--t-label` | 0.75 rem | Büyük harfli alan etiketi; bundan küçük yazı yok |
| `--t-1` … `--t-2` | 0.8125 · 0.9375 rem | Yardımcı metin |
| `--t-3` | 1 → 1.0625 rem | Gövde |
| `--t-4` … `--t-7` | 1.2 → 2.6 rem | Alt başlıklar, bölüm başlıkları |
| `--t-8` | 2.1 → 4.06 rem | Sayfa başlığı |
| `--t-9` | 2.25 → 5.06 rem | Ana sayfa sloganı |

Büyük ekranlarda kök yazı boyutu birlikte büyüyor: 1920 px'te %112.5, 2560 px'te %137.5; içerik genişliği 1280 → 1360 → 1520 → 1680 px.

### Boşluk ve yerleşim

- **8 pt taban:** `--space-1` (4 px) … `--space-10` (128 px).
- **Bölüm ritmi:** `--sec: clamp(4rem, 2.4rem + 6.4vw, 8rem)`; sıkı bölüm ana ÷ φ.
- **Altın oran bölmesi** (`.split`, 1.618 : 1) geniş ekranda yan yana, dar ekranda alt alta.
- **Simetrik ızgara** (`.bento`): 1 · 2 · 3 · 4 sütun kendiliğinden; 4'lü modüllerde 3+1 yetim satır olmaz (1 · 2 · 4).
- Sayfa genişliği `--max: 1280px`, kenar boşluğu `clamp(1rem, 4vw, 2.5rem)`, dokunma hedefi 3 rem.

### Şekil ve yükseklik

| Aile | Yarıçap |
|---|---|
| Alan (input) | 10 px |
| Medya | 12 px |
| Kart | 24 px |
| Panel | 32 px |
| Hap (pill) | 999 px |

Yükseklik tonal yüzey + ince çizgiyle kuruluyor; gölge yalnızca hover'da ve tek bir "kaldırma" gölgesi (`--lift`, `--shade`).

### Cam, ışık ve doku

- **Cam (glassmorphism):** açık cam kartlarda ve dock'ta (`--glass`, `blur(18px) saturate(1.5)`), koyu cam sabit çubuklarda (`--glass-dark`). Metin her zaman AA'yı tutacak kadar opak.
- **Işık sızıntısı:** `--glow-stone`, `--glow-low`, `--glow-marble`; hepsi sağ üstteki tek "lamba"dan.
- **Film tanesi:** mermer yüzeylere %6 opaklıkla `soft-light` SVG gürültüsü; dokunsal derinlik.

### Bileşen ilkeleri

- Kartlar düz görsel ve alt yazıdır; gölge, gradyan, çerçeve süsü yok.
- Hover dili tek: alt çizgi, %6–14 ton ya da en çok ~1.04 ölçek.
- GSAP ve özel imleç yok.
- Odak halkası her zaman görünür (ink + altın; mermer üstünde açık halka).

---

## 5. Hareket ve etkileşim

**Hareket yönlendirir, dikkat çekmeye çalışmaz.** JavaScript yoksa ya da "hareketi azalt" açıksa tüm içerik hareketsiz hâliyle eksiksiz görünüyor.

| Konu | Uygulama |
|---|---|
| Token'lar | Süre `--d-1…--d-4` (150 / 300 / 600 / 900 ms), `--d-hero` 1500 ms, `--d-drift` 9 s; eğri `--ease-out`, `--ease-in-out`, `--spring`; kademe `--stagger` 70 ms |
| Kaydırma | Saf CSS: `animation-timeline: view()` / `scroll()`. Belirme, ızgara çocuklarında `--i` ile kademe, `.drift` paralaksı, hero'da içerik solması, sayfa üstünde ince altın ilerleme çizgisi |
| Sayfa geçişi | Tarayıcıya özgü belge geçişi (`@view-transition`). Ortak öğeler: `site-header`, `page-title`, `room-<id>` |
| Hero | Panelden seçilen klipler çapraz geçişle döner; yoksa fotoğraflar; o da yoksa poster karesi |
| Şehir geçişi | "İstanbul'da nereye?" ve blog geçişinde Three.js (yalnızca dinamik import); destek yoksa içerik DOM'da tam |
| Dünya haritası | 8 × 6 boşluksuz fotoğraf ızgarası, kara maskesiyle; her hücrede sürekli değişen İstanbul fotoğrafı |
| Dokunmatik | Tüm `:hover` etkileri `@media (hover: hover) and (pointer: fine)` içinde |
| Koruma | `prefers-reduced-motion`, `saveData`, zayıf ağ; klipler ve WebGL ayrıca kapanır |
| Performans | Yalnızca `transform`, `opacity`, `translate`, `scale` canlandırılır; CLS bütçesi ≤ 0.05 |

**Yeni efekt eklerken:** token kullan · hover'ı `hover: hover` içine al · reduced-motion altında kapat · yalnızca transform/opacity · `npm run build` kapılarını geçir · 375 ve 1280 px'te bak.

---

## 6. Sayfa mimarisi ve ana sayfa kurgusu

### Ana sayfa akışı

```
hero ─► otel ─► oda şeridi ─► konaklama ─► konum ─► İstanbul simgeleri ─► blog ─► SSS ─► iletişim
```

Tek birincil eylem her yerde aynı: **Rezervasyon / Book now.** Bölüm anahtarları (`hero`, `about`, `rooms`, `facilities`, `location`, `landmarks`, `blog`, `faq`, `contact`) panelden açılıp kapanıyor ve sıralanıyor.

**Otel bölümü:** "2019'dan beri" etiketi ve iki kısa paragraf; altında sayfa genişliğini kullanan düz dünya haritası. Gerçek ülke sınırları (Natural Earth 110m), üzerine kara maskesiyle oturan fotoğraf ızgarası, İstanbul altın noktayla işaretli.

### Sayfalar

| Sayfa | Adres (TR) | Not |
|---|---|---|
| Ana sayfa | `/` | Yukarıdaki akış |
| Odalar | `/odalar/` | 7 oda tipi, oda sayfaları |
| Konum | `/konum/` | OpenStreetMap'ten üretilen SVG harita, yürüme süreleri |
| Kurumsal | `/kurumsal/` | Sağlık turizmi, acenta, şirket talepleri tek sayfa, tek form |
| Galeri | `/galeri/` | Lobi + oda bölümleri |
| Blog | `/blog/`, `/the-bold-hotel/<yazı>/` | 68 TR + 68 EN; İngilizce `/en/blog/<yazı>/` |
| İletişim | `/iletisim/` | Form, telefon, WhatsApp |
| Yasal | `/yasal/…`, `/en/legal/…` | 7 belge (KVKK, çerez, koşullar…) |

### Odalar

| Oda | m² | Kişi | Donanım |
|---|---|---|---|
| Single | 12 | 1 | Tek kişilik yatak |
| Double Standart | 20 | 2 | King size çift kişilik yatak |
| Twin | 28 | 2 | İki ayrı tek kişilik yatak |
| Triple | 28 | 3 | Yan yana üç ayrı yatak |
| King | 34 | 2 | King yatak, oturma grubu, şehir manzarası |
| Deluxe | 34 | 2 | King yatak, oturma grubu, şehir manzarası |
| Deluxe Jacuzzi Suit | 34 | 2 | King yatak, oturma grubu, oda içi jakuzi, şehir manzarası |

Oda ve otel bilgilerinin tek kaynağı [`docs/otel-bilgileri.md`](docs/otel-bilgileri.md).

### HTML iskeleti ve erişilebilirlik

Her sayfada atlama bağlantısı, `header` + `nav[aria-label]`, tek `main`, `footer`. Tek `h1`, başlık düzeyi atlanmaz, her `section` ve `nav` adlı, `id`'ler benzersiz. `check-semantics` bunu derlemede denetliyor. Hedef: **WCAG 2.2 AA**, klavye ile tam gezinme, pinch-zoom açık, 320 px'te yatay taşma yok.

---

## 7. Mimari

```
Ziyaretçi ──► statik HTML (hosting/CDN)             JavaScript kapalıyken de tam içerik
              └─► /api/*  (PHP)                      talep, müsaitlik, sağlık, yönlendirme
Editör ─────► /admin (PHP panel, 2FA)                içerik, oda, blog, medya, talepler, mesajlar
Geliştirici ─► npm run paket: içeriği çek ► derle ► kapılar ► FTP paketi ► sunucuya yükle
```

### Depo düzeni

```
frontend/   Astro sitesi (pages, templates, components, islands, styles, motion, i18n, data, lib)
backend/    Panel ve API: src/, templates/, migrations/ (21), bin/, cron/, tests/
ops/        .htaccess şablonu, yayın paketi, önizleme uyarlayıcı, Docker, Lighthouse
docs/       Ayrıntılı belgeler (bu README'nin kaynakları)
legacy/     Eski WordPress sitesinin arşivi (301 haritası için)
```

### Ön yüz katmanları

| Katman | Yer | Kural |
|---|---|---|
| Sayfa / rota | `src/pages/` | İnce; rota tablosu `site.json → routes` |
| Şablon | `src/templates/` | Sayfa kompozisyonu (Home, Room, Rooms, Blog, Corporate, Location, Gallery…) |
| Bileşen | `src/components/` | Kapsamlı `<style>`, yalnızca token |
| Ada (island) | `src/islands/` | Preact; **yalnızca `BookingFlow`** |
| Stil | `src/styles/` | `@layer reset, tokens, base, layout, components, utilities`; `!important` yok |
| Hareket | `src/motion/` | CSS yetiyorsa JS yok; `rotator`, `worldmap`, `city-transition`, `hero-clips` |
| Metin | `src/i18n/ui.ts` | Arayüz sözlüğü; eksik anahtar EN'e düşer |
| Veri | `src/data/` | `seed/` kaynak, `generated/` panelden çekilen içerik (git'e girmez) |

### Veri akışı

- **Üretim:** yayın paketi içeriği panelden (`/api/export`) çekip siteyi derliyor.
- **Geliştirme:** panel yoksa `frontend/src/data/seed/` (`site.json`, `posts.json`, `posts.en.json`, `media.json`, `policies.json`, `venues.json`).
- **Round-trip kuralı:** veritabanı dışa aktarımı `seed/site.json` ile aynı yapıda. Alan eklenirse migration ve dışa aktarım aynı değişiklikte güncellenir; uyuşmazlık CI'da düşer.
- Saat, telefon, mesafe gibi sabit bilgiler şablona gömülmez; `src/lib/data.ts` üzerinden okunur.

### Veritabanı ilişkileri

```mermaid
erDiagram
  tbh_routes ||--o{ tbh_route_slugs : "dil başına adres"
  tbh_routes ||--o{ tbh_page_translations : "başlık, tanıtım, SEO"
  tbh_routes ||--o| tbh_rooms : "oda sayfası"
  tbh_rooms ||--o{ tbh_room_translations : ""
  tbh_rooms ||--o{ tbh_room_media : "fotoğraf sırası"
  tbh_rooms ||--o{ tbh_room_amenities : ""
  tbh_media ||--o{ tbh_room_media : ""
  tbh_media ||--o{ tbh_media_translations : "görsel açıklaması"
  tbh_media ||--o{ tbh_landmarks : ""
  tbh_amenities ||--o{ tbh_room_amenities : ""
  tbh_faqs ||--o{ tbh_faq_translations : ""
  tbh_faqs ||--o{ tbh_faq_pages : ""
  tbh_routes ||--o{ tbh_faq_pages : "soru hangi sayfada"
  tbh_posts ||--o| tbh_posts : "çevirisi (translation_of)"
  tbh_routes ||--o{ tbh_posts : "ilgili sayfa"
  tbh_rooms ||--o{ tbh_posts : "ilgili oda"
  tbh_rooms ||--o{ tbh_leads : "talep edilen oda"
```

### Teknik kararlar

| Karar | Gerekçe |
|---|---|
| Statik çıktı + küçük PHP çalışma zamanı | Hız, güvenlik, düşük bakım |
| Tek doğruluk kaynağı: panel / seed | Aynı bilgi iki yerde tutulmaz |
| Token'lı, saf CSS | Performans ve bakım |
| Tek Preact adası | Yalnızca rezervasyon akışı etkileşimli |
| HMS birincil, devre kesicili ve önbellekli yedek | HMS arızasında site çalışmaya devam eder |
| FTP paketiyle yayın | Hosting'de Node ve SSH gerekmiyor; yüklenen şey elimde dosya olarak duruyor |
| Kanallara fiyat/stok yazma kapsam dışı | Sertifikalı channel manager gerekir |
| Ücretli reklam yok | Organik görünürlük ve doğrudan rezervasyon |
| "Kısaca" kutusu yalnızca blogda | Sayfalarda tekrar yaratıyordu |
| Oda ölçüleri otelden (2026-11-30) | Eski 14/18/22 m² değerleri geçersiz |

---

## 8. Rezervasyon ve entegrasyonlar

`GET /api/availability?checkin&checkout&adults&children&lang&room&promo` sonuçları 7 oda kategorisine eşliyor. **Müsaitlik hiçbir koşulda tahmin edilmez.**

| Durum | Site ne yapar |
|---|---|
| HMS sağlıklı | `live`: anlık sonuç; ARI önbelleğine de yazılır |
| HMS hata verir / devre kesici açık | `cached`: bayat ve konservatif önbellek; kalan oda sayısı gösterilmez; rezervasyon yedek kanala yönlenir |
| Önbellek de yok | `request`: talep formu |
| HMS yapılandırılmamış | Arıza sayılmaz; talep modu |

- **Devre kesici:** 3 ardışık hata → 60 sn çağrı yok → yeniden deneme. ARI önbelleği en çok 12 saat.
- **Rezervasyon akışı:** form talebi kaydeder ve HMS'ye `pending` gönderir (HMS'de mor); resepsiyon misafiri arayıp doğrular; kabulde yeşil, rette silinir. HMS kararı `POST /api/hms-webhook` (HMAC-SHA256 imzalı) ile dönüyor. Gönderilemeyen talep artan aralıkla yaklaşık bir gün deneniyor; **e-posta hatası talebi kaybettirmez.**
- **Yedek kanallar:** Booking.com ve Expedia yalnızca okuma ve yönlendirme.
- **Ölçüm:** GTM + Consent Mode (reddedilirse analitik ve reklam etiketleri tetiklenmez); GA4 olayları `click_call`, `click_whatsapp`, `booking_search`, `begin_booking`, `generate_lead`… Search Console günlük senkron, IndexNow sınıfı hazır.

Durum: **HMS API belgesi bekleniyor**; o zamana kadar talep modu çalışıyor (panelde kayıt oluşur, e-posta gider). Ayrıntı: [`docs/entegrasyonlar.md`](docs/entegrasyonlar.md).

---

## 9. Yönetim paneli

`/admin`, `backend/public/index.php` tek giriş noktasından çalışıyor. Giriş + zorunlu TOTP.

| Alan | İçerik |
|---|---|
| İçerik | Sayfalar, odalar, SSS, İstanbul rehberi, blog, görseller, menü, ana sayfa bölümleri |
| Rezervasyonlar | Tümü · Bekleyen · Kabul edilen · Reddedilen · İşaretli |
| Mesajlar | İletişim · Kurumsal · Sağlık turizmi · Acenta |
| Raporlar | Genel bakış, ziyaretçi raporu (GA4 Data API, saatlik önbellek), arama ve yapay zekâ takibi |
| Sistem | Yönlendirmeler, bulunamayan sayfalar, işlem geçmişi, bağlantılar |
| Dışa aktarım | Listeler Excel, PDF, CSV olarak iniyor (ekrandaki süzgeçle aynı kayıtlar) |

Roller: `admin`, `editor`, `seo`, `sales`, `translator`. Panelde de aynı dil: rezervasyon/mesaj, **Bekliyor / Kabul edildi / Reddedildi** rozetleri, tek kural "aynı kavrama aynı ad" ([`docs/terimler.md`](docs/terimler.md)).

---

## 10. İçerik ve marka sesi

**Ses:** kısa, somut, olgusal. Bir cümle bir bilgi taşır; fiil kullanılır, ünlem kullanılmaz.

- Yazıya **okurun o anki durumundan** başlıyorum (yorgunluk, randevu telaşı, yıl dönümü). Oda ayrıntısı yalnızca bu duruma hizmet ediyorsa girer; eşya zorla yerleştirilmez.
- Üstünlük ve kanıtsız iddia yok ("en iyi", "5 yıldız").
- Yasak kalıplar: *unutulmaz, eşsiz, büyüleyici, kusursuz, "sizi bekliyor", "keşfedin"*, üçlü sıfat dizileri, her paragrafı özetleyen cümle.
- Otelin **yapmadığını** açıkça söylüyorum: akşam yemeği yok, tıbbi hizmet yok, kahvaltı ücretli.

### Olgu kuralı

Sitede, blogda, şemada ve `llms.txt`'te yazılan her otel bilgisi [`docs/otel-bilgileri.md`](docs/otel-bilgileri.md) ile birebir uyumlu. Orada olmayan olgu yazılmaz; emin olunmayan bilgi [`docs/otel-dogrulama-listesi.md`](docs/otel-dogrulama-listesi.md) dosyasına **soru** olarak girer; yeni olgu yalnızca otel onayıyla eklenir.

### Blog mimarisi

68 TR + 68 EN yazı; her kümede bir köşe taşı ve ona bağlanan destek yazıları. Kümeler: jakuzili/suit, günlük konaklama, "Şişli otel", rezervasyon, iş seyahati, uzun kalış ve yerel rehberler (vize, hastane, akşam planı, müzeler, çocuklar, Boğaz, Sultanahmet, Anadolu Yakası, tema rotaları). Gezi rehberleri [`docs/istanbul-rota-haritasi.md`](docs/istanbul-rota-haritasi.md) haritasına göre bölge bölge kuruluyor. Her yazıda başta "Kısaca" kutusu, görünür SSS ve benzersiz kapak.

### Kurumsal konumlandırma

Kurumsal sayfa "kapasite ve konaklama güvencesi" üzerine kurulu: 36 oda + otel ağı ile **100 odaya kadar**, aynı koşul ve kalite, **tek plan, tek muhatap**. Dil sakin ve somut; otel adı, sayısı ve mesafe verilmiyor. Gerekçe ve kaynaklar: [`docs/kurumsal-konumlandirma.md`](docs/kurumsal-konumlandirma.md).

---

## 11. Medya hattı

- Ham fotoğraflar (8K, ~600 MB) **depoya girmez**; yayın varyantları girer.
- `npm run media:build`: yön düzeltme, sRGB, EXIF/GPS silme; **480 / 960 / 1600 / 2400 px** genişliklerde **AVIF + WebP + JPEG**.
- Alt metin 8–16 kelime, konum son ekiyle; anahtar kelime doldurulmaz.
- Oda kapağı: yatağın açılı göründüğü geniş kadraj. Fotoğraf yoksa tipografik yer tutucu; başka odanın fotoğrafı gösterilmez.
- Şehir görselleri yalnızca Wikimedia Commons'tan (CC0, kamu malı, CC BY, CC BY-SA); kredi zorunlu ve sitede otomatik listelenir.
- Çekim brifi: sıcak ışık (3200–4000 K), yeşil mermer, meşe, kadife; ağır filtre ve HDR yok.

Ayrıntı: [`docs/medya.md`](docs/medya.md).

---

## 12. SEO, GEO ve yapay zekâ görünürlüğü

- **Şema:** `Hotel/LodgingBusiness`, `HotelRoom`, `FAQPage`, `BlogPosting`, `BreadcrumbList`, `speakable`; işaretlenen her bilgi sayfada görünür.
- **Dil:** karşılıklı hreflang %100; TR ve EN yayında, diğer diller ana dil revizyonu olmadan indekslenmez.
- **`llms.txt` / `llms-full.txt`:** site verisinden üretilir, elle düzenlenmez.
- **Kurallar:** `seo_title` 50–60, `description` 140–160 karakter; her yazıda en az 3 iç bağlantı.
- **"Kapı sayfası" açılmaz:** her bölge × ihtiyaç için ayrı sayfa yok; birleşimler `llms-full.txt` ve hedef soru listesinde.
- **Dürüstlük:** yapay zekâ yanıtlarında sıralama garantisi verilemez; asıl etki Google İşletme Profili, Bing Places ve kanal tutarlılığı gibi site dışı işlerde.

Ayrıntı: [`docs/yapay-zeka-aramalari.md`](docs/yapay-zeka-aramalari.md), [`docs/icerik.md`](docs/icerik.md).

---

## 13. Kalite kapıları

`npm run build` derlemeden sonra şu kapıları sırayla koşar; biri düşerse derleme başarısızdır.

| Kapı | Denetlediği |
|---|---|
| `check-design` | Token dışı renk, `!important`, sabit yarıçap, token'sız gölge |
| `check-contrast` | Metin/zemin çiftleri WCAG AA |
| `check-semantics` | Tek `main` ve `h1`, adlı bölümler, benzersiz `id` |
| `check-seo` | title/description uzunluğu, canonical, `og:image`, görsel nitelikleri, JSON-LD |
| `check-hreflang` | Dil alternatifleri karşılıklı |
| `check-llms` | `llms.txt` dosyaları geçerli |

CI ayrıca iç bağlantıları ve Lighthouse bütçesini denetliyor: erişilebilirlik, en iyi uygulamalar, SEO ≥ 0.95 ve CLS ≤ 0.05 hata; performans, LCP, TBT şimdilik uyarı. Backend için `backend/tests/` (birim, şema, veritabanı).

---

## 14. Güvenlik

| Katman | Davranış |
|---|---|
| Giriş | İnsan doğrulaması (kendi ürettiğim kod + tuzak alan), IP başına hız sınırı, 5 hatalı parolada 15 dk kilit |
| Parola | argon2id, en az 12 karakter |
| İkinci adım | Zorunlu TOTP, kod tek kullanımlık |
| Oturum | `HttpOnly`, `Secure`, `SameSite=Strict`; 15 dk boşta, 8 saat mutlak |
| Veri | Her POST'ta CSRF; gizli alanlar AES-256-GCM; ham IP saklanmaz; 2 yıldan eski talepler anonimleşir |
| Sunucu | Backend web kökü **dışında**, `.env` izni 600, FTPS, HSTS ve güvenlik başlıkları |
| Denetim | Haftalık `security-audit.php`, işlem geçmişi, günlük yedek (geri yükleme denenir) |

Güvenlik açığı bildirimi: [SECURITY.md](SECURITY.md). Ayrıntı ve olay anı rehberi: [`docs/guvenlik.md`](docs/guvenlik.md). Yasal metinler (KVKK, çerez, koşullar) hukukçu onayı bekleyen taslaklardır: [`docs/ozel/yasal-metinler.md`](docs/ozel/yasal-metinler.md).

---

## 15. Yayın ve işletim

Canlıya **FTP paketiyle** çıkıyorum; panel siteyi derlemiyor. GitHub yalnızca kod, denetim (`ci.yml`) ve herkese açık önizleme (`pages.yml`) için.

| Komut (`frontend/` içinde) | Üretir |
|---|---|
| `npm run paket` | Canlı güncelleme: `public_html/` + `tbh-backend/` |
| `npm run paket -- --ilk-kurulum` | Ek olarak rastgele sırlı `.env`, `veritabani.sql`, yüklenen fotoğraflar |
| `npm run paket -- --yerel` | Yerel panel içeriğiyle paket |
| `npm run paket -- --onizleme` | Deneme alan adı için `noindex` statik site |

Paket derleme ve kalite kapılarından geçmezse oluşmaz. Geri alma: bir önceki `release/*.zip` paketini yeniden yüklemek. Gereksinim: PHP 8.2+, MySQL 8 / MariaDB 10.6+, `mod_rewrite`, cron; **SSH gerekmez.** Lansman listesi, bakım takvimi ve e-posta kurulumu: [`docs/dagitim.md`](docs/dagitim.md).

---

## 16. Geliştirme ortamı

Ön yüz için yalnızca Node 22+ yeterli; içerik `seed/` içinde.

```bash
cd frontend
npm ci
npm run dev      # http://localhost:4321
npm run build    # derleme + kalite kapıları
npm run paket    # FTP ile yüklenecek yayın paketi
```

Panel ve veritabanıyla birlikte (Docker Desktop gerekir):

```bash
npm run yerel    # site :4321, panel :4321/admin, phpMyAdmin :8081, mailpit :8025
```

| Komut | Ne yapar |
|---|---|
| `npm run build:only` | Kapılar olmadan derler |
| `npm run fetch:content` | İçeriği panelden çeker; ayar yoksa seed |
| `npm run map:build` | Konum haritasını OpenStreetMap'ten üretir |
| `npm run media:build` | Görsel varyantlarını üretir |
| `npm run world:build` | Dünya haritası şekillerini üretir |

```bash
php backend/tests/run.php       # veritabanı gerektirmez
php backend/tests/schema.php    # veritabanı gerektirir
php backend/tests/db.php        # veritabanı gerektirir
```

**Çalışma düzeni:** `main` her zaman derlenebilir kalıyor; küçük değişiklikler doğrudan, riskliler kısa ömürlü dalda (`feature/…`, `fix/…`, `docs/…`). `dist/`, `release/`, `src/data/generated/` ve sırlar commit edilmez. Commit ve sürüm kuralları bir sonraki bölümde, katkı kuralları [CONTRIBUTING.md](CONTRIBUTING.md) içinde.

**Gönderim öncesi:** build geçiyor · yeni renk/boşluk/yarıçap/gölge yalnızca `tokens.css`'te · yeni metin TR ve EN birlikte · 375 / 768 / 1280 px'te iki dilde bakıldı, JavaScript kapalıyken içerik görünüyor · metin olgu kaynağıyla uyumlu · yeni görselin `credit` alanı dolu.

---

### Commit ve sürüm standardı

Commit'ler [Conventional Commits 1.0](https://www.conventionalcommits.org/tr/v1.0.0/) biçimindedir:

```
<tür>(<kapsam>): <ne değişti>      başlık en çok 72 karakter, cümle sonunda nokta yok

<neden ve ayrıntı>                  gövde: bir satır boş bırakılır, satırlar ~72 karakter
```

| | |
|---|---|
| Türler | `feat` · `fix` · `docs` · `style` · `refactor` · `perf` · `test` · `build` · `ci` · `chore` · `revert` |
| Kapsamlar | `frontend` · `backend` · `content` · `media` · `ci` (gerekmiyorsa yazılmaz) |
| Başlık | Tek mantıksal değişikliği anlatır; çok parçalı açıklama gövdeye madde madde yazılır |
| Geri alma | `Revert "<özgün başlık>"` ve gövdede `This reverts commit <hash>.` |
| Yazar | GitHub noreply adresi |

**Sürümler** [Semantic Versioning](https://semver.org/lang/tr/) ile etiketlenir (`vMAJOR.MINOR.PATCH`): `fix` → PATCH, `feat` → MINOR, uyumsuz değişiklik → MAJOR. Herkese açık önizleme (GitHub Pages) her push'ta değil, yalnızca `v*` etiketi atıldığında ya da elle başlatıldığında yayınlanır; böylece Deployments listesinde her sürüm tek satırdır. Canlı yayın bundan bağımsız, FTP paketiyle yapılır.

## 17. Belgeler dizini

Bu README özet ve marka hikâyesidir; ayrıntılar `docs/` altında. Belgeler yaşam döngüsü aşamasına göre gruplanmıştır; yazım standardı [docs/README.md](docs/README.md) içindedir.

| Konu | Belge |
|---|---|
| Mimari, veri, sayfa | [mimari](docs/mimari.md) · [veri-yapisi](docs/veri-yapisi.md) · [sayfa-yapisi](docs/sayfa-yapisi.md) · [entegrasyonlar](docs/entegrasyonlar.md) |
| Çalışma | [gelistirme](docs/gelistirme.md) · [dagitim](docs/dagitim.md) · [guvenlik](docs/guvenlik.md) |
| İçerik | [icerik](docs/icerik.md) · [istanbul-rota-haritasi](docs/istanbul-rota-haritasi.md) · [medya](docs/medya.md) · [yapay-zeka-aramalari](docs/yapay-zeka-aramalari.md) |
| Otel bilgisi | [otel-bilgileri](docs/otel-bilgileri.md) · [otel-dogrulama-listesi](docs/otel-dogrulama-listesi.md) · [kurumsal-konumlandirma](docs/kurumsal-konumlandirma.md) |
| Yönetim | [yol-haritasi](docs/yol-haritasi.md) · [denetim-plani](docs/denetim-plani.md) · [terimler](docs/terimler.md) · [yasal metinler](docs/ozel/yasal-metinler.md) |

---

## 18. Durum ve yol haritası

**12 aylık hedefler:** göçten 30 gün sonra organik tıklama önceki 28 günün ≥ %95'i · "Şişli otel", "Mecidiyeköy otel" sorgularında ilk 3 · yapay zekâ aramalarında anılma oranı ≥ %40 · yabancı dil sayfalarından organik oturum ≥ %35 · doğrudan rezervasyon ve talep payında +%30 · tüm şablonlarda Core Web Vitals "İyi", Lighthouse ≥ 95, WCAG 2.2 AA.

| Başlık | Durum |
|---|---|
| Eski siteden geçiş, marka ve tasarım sistemi, ön yüz, panel ve API, SEO/GEO | Tamam |
| Blog içeriği (68 TR + 68 EN) | Süren, aylık döngü |
| Rezervasyon ve HMS | HMS API belgesi bekleniyor; talep modu çalışıyor |
| Kalite ve lansman | Otel doğrulamaları bekleniyor |
| Diller (de, ru, ar) | Planlı; ana dil revizyonu olmadan indekslenmez |

**Açık işler:** yürüme sürelerinin otelle doğrulanması · Single, Twin, King, Triple ve restoran için yeni fotoğraf çekimi · ana sayfa mobil LCP'si (simüle yavaş ağda ~3.5–3.8 sn, hedef ≤ 2.5 sn) · logonun SVG sürümü · canlıya geçiş (hosting, DNS, e-posta bilgileri).

---

## 19. Lisans

Kaynak kodu ve marka varlıkları (logo, fotoğraf, metin) The Bold Hotel Şişli'ye aittir; depo yalnızca inceleme ve önizleme amacıyla görünür. Ayrıntı: [LICENSE](LICENSE). Harita verisi © OpenStreetMap katkıda bulunanlar (ODbL); şehir fotoğraflarının kendi açık lisansları sitede gösterilir.

<div align="center">
<sub>The Bold Hotel Şişli · Selahattin Pınar Cd. No:28, Mecidiyeköy, Şişli / İstanbul</sub>
</div>
