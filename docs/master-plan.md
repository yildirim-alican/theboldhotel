# The Bold Hotel Şişli: Dijital Yeniden Yapılandırma Master Planı (v2)

> **Kapsam:** Marka ve tasarım, ön yüz mimarisi, 3D ve motion katmanı, içerik ve bilgi mimarisi, görsel sistemi, 14 dil, SEO ve GEO (AI arama), ülke bazlı arama motorları, sağlık turizmi, acenta/B2B, rezervasyon (HMS), ölçümleme (GTM), PHP/MySQL yönetim paneli, DevOps, güvenlik, KVKK, yayın ve büyüme.
> **Dayandığı kararlar:**
> - Web hosting üzerinde çalışacak.
> - WordPress'in SEO/GEO avantajları kaybedilmeyecek.
> - Vite tabanlı modern ve hafif bir yığın kullanılacak.
> - Yayın 14 dilde olacak.
> - Rezervasyon HMS üzerinden akacak.
> - Görsel konsept "altın, sarı ve güneş sıcaklığı"nda, elegant bir şehir butik oteli.
> - İlham Casa Angelina'nın düzeninden (renkleri değil) ve Behance referanslarından alınacak.
> - Yönetim paneli PHP ile yazılacak ve phpMyAdmin ile yönetilebilecek.

---

## 0. Context: Neden ve Hedef

**Bugünkü durum** (canlı site ve mirror analizi):

| Alan | Bulgu |
|---|---|
| Platform | WordPress 6.7.11 + Divi 4.27.4 + Yoast 24.7 + Contact Form 7. Footer'da "2020" yazıyor. 6 ayrı Google Font yükleniyor (Bitter, Alegreya, Abril Fatface, Alata, Bungee, Open Sans). |
| Meta | Title 22 karakter ("The Bold Hotel - Şişli"). Description var. og:image yok. Twitter card eksik. |
| Schema | Sadece Yoast WebPage/WebSite/Organization var. **Hotel, LodgingBusiness, adres, geo, telefon ve FAQ işaretlemesi yok.** |
| Dil | Sadece TR. hreflang ve dil seçici yok. |
| Görseller | ~5.8 MB JPEG/PNG; WebP yok. İsimler `WhatsApp-Image-2020-11-19-at-00.44.5x.jpeg`, `1R3A0510.jpg`, `13UkFj9xXDsv.jpeg` gibi. Template artıkları duruyor (`handyman_11.png`, `consutant-01.jpg`). Hero slider görselleri CSS background olduğu için alt metinleri yok. |
| Kırık linkler | `http://+905421743434` (400), `/?page_id=243` (404), `/imunify-bot-check` (403), `/xmlrpc.php` (405), `/sislide-suit-otel-konforu-the-bold-hotelin-ayricaliklari/` (404) |
| Erişilebilirlik | `user-scalable=0` mobilde zoom'u engelliyor. Slider'da ARIA yok. Maps iframe'inde `title` yok, kart görünümü bozuk. |
| Teknik SEO | Sitemap XSLT'ye bağlı. Imunify360 bot-check'i crawler'lara 403 döndürüyor. Facebook linki `#`. Metinlerde yazım hataları var ("Rezervazyon", "Mecidiköy", "Jakuzuli"). |
| GEO | llms.txt yok; içerik LLM'lerin kolay okuyacağı yapıda değil. |
| Dönüşüm | Online rezervasyon yok. "Rezervasyon Yap" butonları oda sayfalarına gidiyor; akış telefon ve WhatsApp'a dayanıyor. |
| Ölçüm | GTM `GTM-K6CF5D3J` var ama etiketleri güncel değil. Consent Mode yok. |

**Korunacak gerçek veriler (tek doğruluk kaynağı = panel `settings` tablosu):**
- **Ad ve adres:** The Bold Hotel Şişli · Selahattin Pınar Cd. No:28, 34394 Mecidiyeköy, Şişli/İstanbul · 41.0683286, 28.9996449
- **İletişim:** +90 542 174 34 34 (telefon ve WhatsApp) · info@theboldhotel.com · Instagram @theboldotel
- **Odalar:** Toplam 36 oda. Standart Oda 14 m² (1–2 kişi), Suit 18 m² (2–3 kişi, şehir manzarası), Jakuzili Lüx Suit 22 m² (2 kişi, özel jakuzi). Tüm odalarda ücretli minibar, çay ve kahve seti, günlük dezenfeksiyon ve temizlik.
- **Hizmetler:** 7/24 resepsiyon ve restoran, kahvaltı, havalimanı transferi, yabancı misafirlere özel hizmet, kurumsal çözümler, erken rezervasyon ve grup indirimleri.
- **Yakınlık:** Mecidiyeköy AVM 2 dk, Astoria 5 dk, Cevahir AVM 6 dk yürüme. Metro ve metrobüs hemen yanında.

**Hedefler (12 ay, ölçülebilir):**
1. **Sıralama kaybı olmadan göç:** Lansman sonrası 30 gün içinde organik tıklama, önceki 28 günün ≥ %95'i.
2. **Yerel görünürlük:** "Şişli otel", "Mecidiyeköy otel", "Şişli jakuzili otel" ve "hotel near Cevahir" sorgularında ilk 3; Google Local Pack'te ilk 3.
3. **AI görünürlüğü:** Belirlenen 40 sorguluk set için ChatGPT, Perplexity, Gemini, Copilot ve Claude'da otelin anılma oranı ≥ %40 (başlangıç değeri lansman öncesinde ölçülür).
4. **Uluslararası trafik:** Yabancı dil sayfalarından gelen organik oturumlar 6. ayda toplamın ≥ %35'i.
5. **Direkt rezervasyon:** Direkt rezervasyon ve talep payı +%30; OTA komisyon gideri azalır.
6. **Teknik kalite:** Tüm şablonlarda Core Web Vitals "İyi"; Lighthouse 4 kategoride ≥ 95; WCAG 2.2 AA.

---

## 1. Hedef Mimari (tek önerilen yol)

```
                 ┌──────────────── Cloudflare (DNS, CDN, WAF, Turnstile, HTTP/3) ────────────────┐
Ziyaretçi/Bot ──►│  www.theboldhotel.com  → statik HTML/CSS/JS/görseller (public_html)            │
                 │  /api/*                → PHP 8.3 runtime uç noktaları (form, 404 log, llms)     │
                 │  /yonetim/             → PHP yönetim paneli (2FA, IP kısıtı)                    │
                 └────────────────────────────────────────────────────────────────────────────────┘
                                      ▲ rsync/FTPS deploy             │ MySQL (phpMyAdmin)
GitHub repo ── GitHub Actions: export API'den JSON çek → Astro build → testler → deploy
                                      ▲ repository_dispatch ("Yayınla" butonu)
```

| Katman | Seçim | Gerekçe |
|---|---|---|
| Ön yüz derleyici | **Astro** (güncel kararlı sürüm, Vite tabanlı), `output: 'static'` | Sayfalar derleme anında saf HTML olur. Tüm içerik JS olmadan okunur: Googlebot, Yandex, Baidu ve AI botları için ideal. WordPress'in sunucu-render SEO avantajı korunur, hatta artırılır. |
| Etkileşim | **Preact** adaları (React API'si, ~4 KB) | Booking paneli, lightbox, dil seçici ve tarih seçici sadece görünür olunca hydrate edilir. |
| 3D | **Three.js** (vanilla, dinamik import) | Hero ışık sahnesi; LCP'yi etkilemez (§5.3). |
| Motion | **GSAP + ScrollTrigger + SplitText**, Lenis (masaüstü), View Transitions API | "Motion sites" kalitesinde akıcılık sağlar; bütçe ve kurallar §5.4'te. |
| Stil | **Tailwind CSS v4** + CSS custom property tokenları | Sadece kullanılan sınıflar derlenir; tema ve RTL için logical properties. |
| İçerik kaynağı | **MySQL** (panel) → export JSON → Astro Content Layer (Zod şemalı) | Tek doğruluk kaynağı. Build tamamen tekrarlanabilir; phpMyAdmin ile görülebilir. |
| Backend | **PHP 8.3+ / Slim 4**, PDO, Twig, htmx + Alpine.js | Paylaşımlı hosting'de çalışır, Node gerektirmez, phpMyAdmin uyumludur. |
| Veritabanı | MySQL 8 / MariaDB 10.6+ (utf8mb4) | Arapça, Farsça, CJK ve emoji için zorunlu karakter seti. |
| CI/CD | GitHub Actions | Build, test, Lighthouse, deploy ve zamanlanmış denetimler. |
| CDN/Güvenlik | Cloudflare Free/Pro | Yurt dışı TTFB, WAF, bot yönetimi (iyi botlara izin verir), Turnstile. |

**Hosting'den istenecek asgari gereksinimler:** PHP 8.3+ (pdo_mysql, intl, mbstring, imagick veya gd+webp, curl, sodium), MySQL 8 veya MariaDB 10.6+, phpMyAdmin, cron, SSH (tercihen), AutoSSL, LiteSpeed veya Apache + mod_rewrite, mod_headers, brotli/gzip. Sunucuda Node **gerekmez**; build GitHub'da yapılır.

### 1.1 Repo ve Klasör Organizasyonu
Mevcut klasör ayrı bir git reposu değil. Üstteki repo, ev dizinindeki ilgisiz **ARCHON** reposu, bu yüzden buraya commit atılmayacak. Yeni proje kendi reposuyla `C:\Users\yildi\Desktop\theboldhotel-web\` altına kurulacak.

```
theboldhotel-web/
├─ frontend/                         # Astro sitesi
│  ├─ src/
│  │  ├─ content.config.ts           # Zod şemaları (room, page, faq, place, media, offer, post)
│  │  ├─ data/generated/             # CI'da panelden çekilen JSON (git'e girmez)
│  │  ├─ data/seed/                  # panel yokken geliştirme için örnek JSON
│  │  ├─ i18n/{tr,en,de,ar,ru,es,ja,zh-hans,ko,pt,it,nl,fr,fa}.json   # UI metinleri
│  │  ├─ i18n/routes.ts              # dil bazlı slug sözlüğü (odalar ↔ rooms ↔ zimmer …)
│  │  ├─ components/                 # Header, MobileActionBar, Breadcrumbs, RoomCard, RoomCompare,
│  │  │                              # Carousel, MapFacade, FactsTable, FAQ, TrustBand, AddressBlock, Footer
│  │  ├─ islands/                    # Hero3D, BookingPanel, DatePicker, Lightbox, LangSwitcher, ConsentBanner
│  │  ├─ motion/                     # gsap kurulum, reveal, split-text, pinned-gallery, magnetic
│  │  ├─ layouts/Base.astro          # <head>: meta, OG, hreflang, canonical, JSON-LD, preload, GTM
│  │  ├─ lib/{seo,schema,hreflang,images,llms,slug}.ts
│  │  ├─ pages/                      # [lang]/[...slug].astro + llms.txt.ts, sitemap uçları, 404
│  │  └─ styles/{tokens.css,base.css,rtl.css}
│  ├─ public/{fonts/,favicon/,.well-known/}
│  └─ scripts/{crawl-legacy,migrate-images,check-seo,check-hreflang,check-llms}.ts
├─ backend/                          # PHP panel + API (public_html dışında)
│  ├─ public/index.php               # tek giriş noktası (/yonetim, /api)
│  ├─ src/{Controllers,Repositories,Services,Middleware,Validators}/
│  ├─ migrations/0001_init.sql …     # şema göçleri (phpMyAdmin'den de çalıştırılabilir)
│  ├─ templates/                     # Twig
│  ├─ cron/{gsc-sync,backup,link-check,ai-visibility}.php
│  └─ .env.example                   # gerçek .env repoya girmez
├─ ops/
│  ├─ htaccess/{root.htaccess.tpl,redirects.generated.conf}
│  ├─ deploy/{rsync.sh,ftps.yml}
│  └─ lighthouse/budget.json
├─ legacy/                           # mevcut mirror (salt referans)
├─ docs/{brand.md,content-style.md,seo-playbook.md,runbook.md}
└─ .github/workflows/{ci.yml,deploy.yml,scheduled-audits.yml}
```

**Sunucudaki yerleşim:**
```
/home/<user>/
├─ public_html/            # sadece frontend/dist + backend/public (symlink veya kopya)
├─ tbh-backend/            # backend/src, vendor, templates, .env  ← web'den erişilemez
├─ tbh-backups/            # mysqldump + dist arşivleri (son 10 sürüm)
└─ tbh-media-originals/    # orijinal yüksek çözünürlüklü görseller (yedek, web'e açık değil)
```

---

## 2. Faz 0: Envanter ve Sıralama Koruması (Hafta 1)
Mirror sadece anasayfayı içeriyor; alt sayfalar ve blog eksik.
1. **Tam crawl** (`scripts/crawl-legacy.ts`): `sitemap_index.xml` ve iç linkler taranır. Her URL için durum kodu, title, description, H1–H3, gövde metni, görseller, alt metinler, canonical ve iç link sayısı `legacy/inventory.json` dosyasına yazılır.
2. **WordPress dışa aktarımı:** WP Admin → Araçlar → Dışa Aktar (XML). Hosting'den `wp-content/uploads` tam çözünürlükte alınır; mirror'da logo ve hero orijinalleri eksik. Yoast meta alanları da `wp_postmeta`'dan yedeklenir.
3. **Veri tabanı:** Search Console'dan son 16 ayın sorgu × sayfa × ülke × cihaz verisi, GA4 açılış sayfaları ve ülke/dil dağılımı. Bu veriyle **"dokunulmaz URL" listesi** (trafik getiren tüm URL'ler) ve dil önceliği çıkarılır.
4. **Backlink envanteri:** GSC "Bağlantılar" raporu ve ücretsiz araçlarla dış link alan URL'ler bulunur. Bunlar ya korunur ya da 301 alır.
5. **URL haritası** (`ops/htaccess/redirects.csv` ve paneldeki `redirects` tablosu):

| Eski | Yeni | Kod |
|---|---|---|
| `/`, `/odalar/`, `/standart-oda/`, `/suit-oda/`, `/lux-suit-oda/`, `/galeri/`, `/blog/`, `/iletisim/`, tüm blog slug'ları | **aynı URL** (değişmez) | 200 |
| `/?page_id=243` | `/iletisim/` | 301 |
| `/sislide-suit-otel-konforu-the-bold-hotelin-ayricaliklari/` | crawl'da bulunan doğru yazı, yoksa `/suit-oda/` | 301 |
| `/uncategorized/surdurulebilir-satin-alma-politikasi/` vb. | `/politikalar/<slug>/` | 301 |
| `/category/*`, `/tag/*`, `/author/*`, `/?s=*`, `/page/N/` | ilgili liste sayfası | 301 |
| `/xmlrpc.php`, `/wp-login.php`, `/wp-admin/*`, `/wp-json/*`, `/feed/`, `/comments/feed/` | — | 410 |
| `/wp-content/uploads/YYYY/MM/<dosya>` | `/media/<kategori>/<yeni-slug>.jpg` | 301 |
| `/sitemap_index.xml`, `/page-sitemap.xml`, `/post-sitemap.xml` | `/sitemap-index.xml` | 301 |

6. **Lansman öncesi başlangıç ölçümleri:** Sıralama snapshot'ı (hedef sorgular × diller), AI görünürlük başlangıç ölçümü (§8.7), Core Web Vitals (CrUX).

---

## 3. Marka Kimliği ve Otel Kültürü

### 3.1 Marka Platformu
- **Marka özü:** *"Bold"*, şehrin tam ortasında kendinden emin, sıcak ve kişisel bir duruşu anlatır. Gösterişsiz bir lüks hedeflenir.
- **Konumlandırma (TR):** "Şişli'nin kalbinde, altın ışıkta sakin bir sığınak."
- **Konumlandırma (EN):** "A warm, golden-lit retreat in the heart of Şişli."
- **Söz:** Metroya 1 dakika, Cevahir'e 6 dakika, gece yarısı bile açık bir mutfak ve sizi adınızla karşılayan bir ekip.
- **Değerler ve kanıtları:**

| Değer | Sitedeki kanıtı |
|---|---|
| Sıcaklık | Karşılama ritüeli (Türk çayı/kahvesi), ekip fotoğrafları ve isimleri |
| Kolaylık | Metro/metrobüs süre tablosu, 7/24 restoran, havalimanı transferi |
| Mahremiyet ve konfor | Jakuzili suitler, sessiz kat, günlük dezenfeksiyon protokolü |
| Güven | Turizm Bakanlığı belge no, sürdürülebilirlik ve atık politikaları, gerçek yorumlar |
| Kapsayıcılık | 14 dil, yabancı misafir hizmetleri, helal kahvaltı ve aile odası bilgileri (otelle doğrulanacak) |

- **Kişilikler (persona) ve site içindeki yolları:**
  1. **Şehir kaşifi** (EU, Asya): Konum, deneyimler, odalar, direkt rezervasyon.
  2. **Çift ve özel gün** (TR, Körfez): Jakuzili suit, özel gün paketi, WhatsApp.
  3. **Sağlık turisti ve refakatçisi** (Körfez, İran, Avrupa, BDT): Sağlık turizmi sayfası, transfer, uzun konaklama, talep formu.
  4. **İş seyahati** (TR, kurumsal): Kurumsal fiyat, faturalandırma, Mecidiyeköy iş merkezleri.
  5. **Acenta ve tur operatörü:** Fact sheet, medya kiti, kontrat talebi.

### 3.2 Ses Tonu ve Yazım Kuralları (`docs/content-style.md`)
- Sakin, net, sıcak bir dil kullanılır. Abartı sıfatlar ("muhteşem", "eşsiz") yerine ölçülebilir gerçekler yazılır ("22 m²", "6 dk yürüme").
- Hitap kuralları: TR'de "siz". Arapça ve Farsçada resmi ve misafirperver hitap. Japoncada です/ます. Almancada "Sie". Korecede 합니다체.
- **Varlık adı sabittir:** Her dilde ilk geçişte "The Bold Hotel Şişli" yazılır, sonra "The Bold Hotel". Yerel yazımı da bir kez verilir: "فندق ذا بولد شيشلي" ve "Отель The Bold Шишли" (bu ilk geçişte bir defa).
- **Yazım düzeltmeleri:** Rezervasyon, Mecidiyeköy, Jakuzili, Lüks/Lüx. Marka terimlerinin tek bir sözlükte tutulduğu bir glossary, her dilin çeviri belleğine girer.

### 3.3 Görsel Kimlik
- **Konsept:** "Golden Hour in Şişli". Otelin sarı ve altın ışıklandırması, sıcak oda tonları ve akşam güneşi.
- **Renk tokenları:**

| Token | Hex | Kullanım |
|---|---|---|
| `--ink` | #17130F | Koyu zemin, ana metin (espresso siyahı) |
| `--ink-2` | #2A231C | Koyu kart, footer |
| `--ivory` | #F6EFE3 | Açık zemin |
| `--sand` | #E7D8BE | Kart ve ayırıcılar |
| `--gold` | #C8A04A | Marka vurgusu, ince çizgiler, ikonlar |
| `--amber` | #E9B44C | Işık ve hover vurgusu, CTA parıltısı |
| `--sun` | #F4C95D | 3D ışık sahnesi ve mikro vurgular (metinde kullanılmaz) |
| `--bronze` | #8A6538 | İkincil metin (açık zeminde), kenarlıklar |
| `--success` / `--error` | #4F7A5A / #A8433A | Form durumları |

  Kontrast kuralları: Altın (#C8A04A) metin yalnızca koyu zeminde ve ≥ 18 px'te kullanılır. Açık zeminde vurgu metni için `--bronze` kullanılır. CI'da tüm token çiftleri WCAG AA kontrolünden geçer.
- **Tipografi:**
  - Display: **Fraunces** veya **Cormorant Garamond** (variable, serif; zarif ve sıcak).
  - Metin: **Manrope** (variable, sans).
  - Dil fallback'leri: ar → Noto Naskh Arabic veya IBM Plex Sans Arabic; fa → Vazirmatn; ja → Noto Sans JP; zh → Noto Sans SC; ko → Pretendard veya Noto Sans KR; ru → Cyrillic subset'li aynı aileler.
  - Tüm fontlar self-host, `woff2` ve `unicode-range` subset'li. CJK fontları sadece ilgili dil sayfasında yüklenir. `font-display: swap` + `size-adjust` ile CLS önlenir.
- **Ölçek sistemi (talepteki "scale oranı"):**
  - Tip ölçeği 1.250 (Major Third), `clamp()` ile akışkan: gövde 16→18 px, H1 40→76 px.
  - Boşluk: 4 px taban, 8'lik ritim.
  - Grid: 12 kolon (masaüstü), 4 kolon (mobil), 16 px kenar boşluğu.
  - Görsel oranları: hero 16:9 (mobilde 4:5), oda kartı 3:2, galeri 4:3 ve 3:4, OG 1.91:1. Hepsi `aspect-ratio` ile tanımlanır, böylece CLS = 0.
- **Logo:** Mevcut logo korunur (tanınırlık ve GBP tutarlılığı). SVG'ye çevrilir; altın, ivory ve ink varyantları ile "B" monogramı (favicon, app icon, pattern) hazırlanır.
- **İkon seti:** İnce çizgili (1.5 px) özel set: jakuzi, metro, transfer, 7/24, kahve, hastane, iş, aile.
- **Fotoğraf yönü:** Akşam ve golden hour ışığı, sıcak beyaz dengesi, yakın plan dokular (pirinç, keten, mermer, buhar), insan anları. **Yeni profesyonel çekim önerilir** (oda başına 8–12 kare, dış cephe gece ve gündüz, restoran, ekip, mahalle). Opsiyonel olarak 360° panorama çekimi.
- **Marka teslimatları:** `docs/brand.md` ve `/brand/` (noindex) sayfası; logo paketi; basın ve acenta medya kiti (§9.2).

### 3.4 Otel Kültürü İçerikleri
- **`/hikayemiz/`:** Otelin hikayesi, ekip, karşılama ritüeli, Mecidiyeköy'ün dokusu, sürdürülebilirlik (mevcut politikalar yeniden yazılır). E-E-A-T sinyali olarak çalışır ve `AboutPage` schema alır.
- **"Bold Moments" mikro içerikleri:** Personelin önerdiği 10 mekân ("concierge picks"). Hiper-yerel GEO içeriği olarak da çalışır.
- **Misafir deneyimi standartları sayfası:** Temizlik protokolü, check-in süreci, erişilebilirlik bilgileri.

---

## 4. Bilgi Mimarisi, URL ve Gezinme

### 4.1 Site Ağacı (TR, kök; mevcut URL'ler korunur)
```
/                                   Anasayfa
/odalar/                            Odalar ve karşılaştırma
  /standart-oda/  /suit-oda/  /lux-suit-oda/        (mevcut URL'ler; breadcrumb'da Odalar altında)
/restoran/                          7/24 restoran ve kahvaltı
/hizmetler/                         Hizmetler
  /hizmetler/havalimani-transfer/  /hizmetler/kurumsal-konaklama/  /hizmetler/ozel-gun-paketleri/
/konum/                             Konum ve Ulaşım (adres, harita, nasıl gelinir)
  /konum/mecidiyekoy/  /konum/cevahir-avm/  /konum/nisantasi/  /konum/taksim/
  /konum/istanbul-kongre-merkezi/  /konum/zorlu-psm/  /konum/bomonti/
  /konum/istanbul-havalimani/  /konum/sabiha-gokcen/
/saglik-turizmi/                    Sağlık turizmi hub'ı
  /saglik-turizmi/hastanelere-yakin-otel/  /saglik-turizmi/refakatci-konaklama/  /saglik-turizmi/uzun-konaklama/
/acentalar/                         Acenta ve B2B hub'ı
  /acentalar/fact-sheet/  /acentalar/medya-kiti/  /acentalar/grup-rezervasyonu/
/kampanyalar/<slug>/                Erken rezervasyon, özel gün, uzun konaklama
/galeri/  /galeri/<odalar|otel|restoran|cevre>/
/blog/  /blog/<slug>/               (mevcut slug'lar korunur)
/sss/   /hikayemiz/   /iletisim/   /politikalar/<slug>/   /kvkk/   /cerez-politikasi/   /site-haritasi/
```
- **Diğer diller:** Her dilde aynı ağaç, yerelleştirilmiş slug'larla. Örnekler: `/en/rooms/jacuzzi-suite/`, `/de/zimmer/jacuzzi-suite/`, `/ru/nomera/lyuks-s-dzhakuzi/` (Latin translit), `/ar/ghuraf/` (Latin translit; Arapça URL'ler kopyalanınca bozulabildiği için). CJK dillerinde slug olarak İngilizce kullanılır (`/ja/rooms/…`).
- **Slug sözlüğü:** `i18n/routes.ts` dosyası ve paneldeki `routes` tablosu. Her sayfanın 14 dildeki karşılığı tek kayıtta tutulur; hreflang buradan otomatik üretilir.

### 4.2 Gezinme
- **Masaüstü header:** Logo · Odalar · Konum · Restoran · Sağlık Turizmi · Acentalar · Galeri · İletişim · [🌐 Dil] · **[Rezervasyon]** (altın CTA). Scroll'da daralan şeffaf header.
- **Mobil:** Hamburger tam ekran menü (büyük serif tipografi) ve **alt sabit aksiyon çubuğu**: 📞 Ara · WhatsApp · **Rezervasyon**. Çubuk başparmak bölgesinde durur.
- **Breadcrumb:** Anasayfa hariç her sayfada görünür ve `BreadcrumbList` schema'lıdır.
- **Footer ("Otel bir bakışta"):** Tam site haritası, `<address>` içinde NAP, harita kısayolu, belge numaraları, sosyal linkler, dil listesi ve güven bandı.
- **İç linkleme kuralları:** Her oda sayfası diğer 2 odaya, konum sayfasına ve rezervasyona link verir. Her konum alt sayfası odalara ve sağlık turizmine bağlanır. Blog yazıları ilgili hub'a link verir. Anchor metinleri sorgu kümesiyle uyumlu yazılır.

### 4.3 Sayfa Şablonları ve Bölüm Kurguları
**Anasayfa** (Casa Angelina ritmi, Bold renkleri):
1. **Hero:** Tam ekran golden-hour fotoğrafı (LCP) + Three.js ışık katmanı. Başlık iki satırlı ve harf aralıklı: "G O L D E N / Hours in Şişli". Gerçek H1, SEO için "The Bold Hotel Şişli: Mecidiyeköy'de Butik Otel" olur ve görsel başlıkla stil olarak birleştirilir. Altında booking çubuğu (tarih, kişi, Ara).
2. **Özet ("Kısaca biz"):** 3 cümlelik kim-ne-nerede paragrafı ve 4 sayaç (36 oda · 7/24 · 1 dk metro · 6 dk Cevahir).
3. **Odalar:** Yatay pinlenmiş scroll galerisi, 3 oda kartı (m², kişi, öne çıkan özellik, "İncele" ve "Rezervasyon").
4. **Ethos:** Tam genişlik görsel ve kısa marka cümlesi.
5. **Misafir hizmetleri:** 6 görsel kare (Restoran 7/24, Jakuzili Suitler, Havalimanı Transferi, Kahvaltı, Konsiyerj, Kurumsal).
6. **Konum:** SVG rota animasyonu (otel → metro → Cevahir) ve yürüme süresi tablosu. Harita facade'ı.
7. **Sağlık turizmi bandı:** "Şişli hastanelerine dakikalar içinde", hub'a CTA.
8. **Deneyimler:** "Şişli'de 24 saat" kartları (alışveriş, sahne ve konser, Nişantaşı, Bomonti).
9. **Güven bandı:** Google, Booking ve TripAdvisor puanları (dış kaynaklı, linkli), belge numarası.
10. **SSS:** 6 soru, `FAQPage`.
11. **Instagram şeridi:** Statik ve build'de güncellenir; 3. parti script kullanılmaz.
12. **Footer.**

**Oda detayı:**
- Galeri (lightbox, View Transition morph).
- "Hızlı bilgiler" tablosu: m², kapasite, yatak, manzara, banyo, jakuzi.
- Olanaklar ikon listesi.
- Sticky rezervasyon kartı (masaüstü sağda, mobilde alt çubukta).
- Karşılaştırma tablosu ve oda SSS'i.
- Diğer odalar.
- Schema: `HotelRoom` + `Offer`.

**Konum alt sayfası (`/konum/cevahir-avm/` örneği):**
- Özet: "The Bold Hotel Şişli, Cevahir AVM'ye 6 dakika yürüme mesafesindedir."
- Rota adımları, süre tablosu (yürüme, metro, taksi) ve harita.
- "Yakındaki diğer yerler", odalara CTA.
- Schema: `Place` + `Hotel` ilişkisi.

**Sağlık turizmi hub'ı** (§9.1) ve **acenta hub'ı** (§9.2).

**İletişim:**
- NAP, harita facade'ı, "nasıl gelinir" adımları, WhatsApp/telefon/e-posta.
- Talep formu (§10.3).
- Çalışma saatleri: resepsiyon 7/24.

---

## 5. Ön Yüz Uygulaması: Bileşenler, 3D, Motion ve Performans

### 5.1 Erişilebilir ve Ölçekli Bileşenler (WCAG 2.2 AA; AB pazarı için European Accessibility Act uyumu)
- **Viewport:** `width=device-width, initial-scale=1`; `user-scalable=0` **kaldırılır**.
- **Carousel (anasayfa slider'ı):** WAI-ARIA APG kalıbı uygulanır.
  - Yapı: `<section aria-roledescription="carousel" aria-label="Otel görselleri">`; her slayt `role="group" aria-roledescription="slide" aria-label="2 / 5"`.
  - Kontroller: görünür Duraklat/Oynat butonu, önceki/sonraki butonları ve slayt göstergeleri.
  - Davranış: Otomatik oynatma klavye odağında ve hover'da durur; reduced-motion açıkken hiç başlamaz. Aktif olmayan slaytlarda `inert` kullanılır. Görseller gerçek `<img>` ve alt metinli olur (CSS background yok). İlk slayt eager yüklenir, diğerleri lazy.
  - Ölçek: Sabit `aspect-ratio` (16:9, mobilde 4:5), `object-fit: cover` ve `object-position` paneldeki "odak noktası" alanından gelir.
- **Harita bileşeni (`MapFacade`):**
  - Önce statik harita görseli (WebP, alt metinli) ve "Haritayı göster" butonu gösterilir. Tıklanınca otelin verdiği iframe yüklenir: `title` dile göre ("The Bold Hotel Harita Konumu" / "The Bold Hotel map location" …), `loading="lazy"`, `referrerpolicy="no-referrer-when-downgrade"`, `allowfullscreen`.
  - Kap `aspect-ratio: 16/9` (mobilde 4:3) ile responsive. Yanında "Google Maps'te aç", "Yol tarifi al", "Apple Maps" ve zh/ko için "Amap/Naver Map" linkleri bulunur.
  - Embed URL'i paneldeki `settings.maps_embed_url` alanından gelir. Mevcut directions-mode URL yerine otelin verdiği place-mode URL kullanılır.
- **İletişim linkleri:** `tel:+905421743434` (bozuk `http://+90…` düzelir), `https://wa.me/905421743434?text=<dile göre hazır mesaj>`, `mailto:info@theboldhotel.com`.
- **Form erişilebilirliği:** Görünür label, hata mesajları `aria-describedby` ile bağlanır, odak yönetimi ve 44×44 px dokunma hedefleri.
- **RTL:** `dir="rtl"` (ar, fa), CSS logical properties, ikon yönleri aynalanır, rakamlar kullanıcı tercihine göre gösterilir.

### 5.2 Booking Paneli (Island)
- Header'daki "Rezervasyon" butonu sağdan kayan bir panel açar (RTL'de soldan). İçerik: tarih aralığı seçici, yetişkin/çocuk sayısı, oda tipi (opsiyonel), promosyon/partner kodu.
- **"Müsaitlik ve fiyat"** tıklaması HMS IBE deeplink'ine gider (§10.1). Panelin altında "Neden direkt?" listesi ve WhatsApp/telefon alternatifleri yer alır.
- Mobilde tam ekran sheet; tarih seçici başparmakla kullanılacak şekilde tasarlanır ve takvim klavyeyle de gezilebilir.

### 5.3 Three.js Hero Sahnesi ("Golden Light")
- **İçerik:** Hero fotoğrafının üzerine şeffaf bir WebGL katmanı biner:
  - Yavaş süzülen altın toz partikülleri (instanced points, ~2–4k).
  - "God rays" benzeri ışık hüzmesi (fullscreen shader, düşük çözünürlükte render edilip upscale).
  - Fare ve scroll ile hafif paralaks ve ışık yönü değişimi.
  - Sayfa açılışında 1.2 s'lik "ışık yanıyor" geçişi (karanlıktan altına).
- **Yükleme stratejisi:** LCP görseli önce gelir. Three.js `requestIdleCallback` + `IntersectionObserver` ile dinamik import edilir (~120–160 KB gzip, ayrı chunk). WebGL2 yoksa, `prefers-reduced-motion` veya `saveData` açıkken ya da `deviceMemory < 4` ise yüklenmez; yerine CSS gradient parıltısı gösterilir. Sekme görünmezken render durur (`visibilitychange`). DPR en fazla 1.5 ile sınırlanır.
- **Opsiyonel (Faz 2+):**
  - Oda başına 360° panorama (Three.js equirectangular sphere, gyroscope desteği; 360° çekim gerektirir).
  - Konum sayfasında 3D mini harita (stilize düşük poligonlu Şişli blokları, otel pin'i, metro hattı). Ağırlık bütçesi aşılırsa SVG versiyonu kullanılır.

### 5.4 Profesyonel Motion Katmanı
- **Kütüphaneler:** GSAP 3 (ScrollTrigger, SplitText; artık ücretsiz), Lenis (yalnız masaüstü), View Transitions API (sayfa ve oda geçişleri).
- **İmza animasyonlar:**
  1. Hero ışık açılışı ve başlığın harf harf açılması (SplitText, stagger 0.03).
  2. Odalarda yatay pinlenmiş galeri; mobilde native yatay scroll-snap.
  3. Görsellerde clip-path ile perde reveal ve hafif scale (1.08 → 1).
  4. Sayaçlar (36 · 7/24 · 1 dk · 6 dk).
  5. Masaüstünde magnetic CTA'lar ve imleç takipli yumuşak ışık halesi.
  6. Konum bölümünde SVG rota çizimi (stroke-dashoffset).
  7. Oda kartından detaya View Transition morph.
  8. Altın çizgi ayırıcıların scroll ile soldan sağa uzaması.
- **Kurallar:**
  - Yalnızca `transform`, `opacity`, `clip-path` ve `filter` animasyonu (az) kullanılır.
  - İçerik JS olmadan tam görünür: animasyon başlangıç durumu sadece JS yüklendiğinde `.js-motion` sınıfıyla uygulanır. Bot ve LLM'ler içeriğin tamamını görür.
  - Toplam motion JS'i ≤ 45 KB gzip (3D hariç).
  - `prefers-reduced-motion` açıkken tüm animasyonlar statik son duruma geçer.
  - INP < 150 ms; ScrollTrigger'lar pasif dinleyicilerle çalışır.

### 5.5 Performans Bütçesi (CI'da zorunlu; aşılırsa build fail)
| Metrik | Hedef (mobil, 4G) |
|---|---|
| LCP | < 2.0 s (LCP öğesi = hero `<img fetchpriority="high">`, preload'lu AVIF) |
| CLS | < 0.05 |
| INP | < 150 ms |
| TTFB | < 300 ms (Cloudflare edge cache) |
| İlk yük JS (3D hariç) | < 70 KB gzip |
| CSS | < 35 KB gzip, critical CSS inline |
| Sayfa ağırlığı (anasayfa ilk görünüm) | < 600 KB |
| Lighthouse | Perf/A11y/BP/SEO ≥ 95 |
| 3. parti | GTM consent sonrası ve idle'da yüklenir; Maps sadece tıklamada |

---

## 6. Görsel Sistemi: Adresleme, Klasörler, İsimlendirme ve Pipeline

### 6.1 İlkeler
URL, klasör ve dosya adı tek başına "hangi otel, nerede, ne gösteriyor" sorusunu cevaplar. Tarihli ve rastgele adlı klasörler (`/uploads/2020/11/`) kalkar. Görselin anlamını taşıyan, **kalıcı** (cool URI) bir hiyerarşi kurulur. Her görselin tek bir kanonik URL'i olur; dil farkları metadata ile verilir.

### 6.2 Klasör Hiyerarşisi (yayın)
```
/media/
  hotel/        exterior/ lobby/ reception/ corridors/
  rooms/        standart-oda/ suit-oda/ jakuzili-lux-suit/
  dining/       restaurant/ breakfast/ room-service/
  services/     airport-transfer/ corporate/ special-occasions/
  location/     mecidiyekoy/ cevahir-avm/ nisantasi/ metro/
  medical/      hospitals-nearby/ companion-stay/
  people/       team/
  brand/        logo/ og/ icons/
  press/        (medya kiti zip, yüksek çözünürlüklü; noindex başlıklı)
/_img/          ← build çıktısı varyantlar (hash'li, immutable); indekslenmesi gerekmez
```

### 6.3 İsimlendirme Formülü
`[marka]-[konum]-[alan|oda]-[nesne|özellik]-[varyasyon]-[sıra].jpg`
- Kurallar: küçük harf, tire, ASCII (ç→c, ğ→g, ı→i, ö→o, ş→s, ü→u), 3–8 kelime, doldurma (stuffing) yok. Varlık adı başta durur. Dosya adı TR'dir ve tek kanonik URL'e sahiptir.
- Örnekler:
  - `the-bold-hotel-sisli-jakuzili-lux-suit-jakuzi-aksam-isigi-01.jpg`
  - `the-bold-hotel-sisli-suit-oda-sehir-manzarasi-01.jpg`
  - `the-bold-hotel-mecidiyekoy-dis-cephe-gece-01.jpg`
  - `the-bold-hotel-sisli-restoran-kahvalti-bufesi-01.jpg`
  - `cevahir-avm-the-bold-hotel-sisli-yuruyus-mesafesi-01.jpg`
  - `the-bold-hotel-logo-altin.svg`, `og-the-bold-hotel-sisli-anasayfa-tr.jpg` (OG görselleri dile özgü metin içerdiği için dil ekli olur)
- **Alt metin formülü** (her dilde ayrı; 8–16 kelime; "resim/görsel" kelimesi kullanılmaz):
  - TR: "The Bold Hotel Şişli Jakuzili Lüks Suit'te akşam ışığında özel jakuzi ve çift kişilik yatak"
  - EN: "Private jacuzzi and double bed in the Jacuzzi Lux Suite at The Bold Hotel Şişli, Istanbul"
- **Dekoratif görseller:** `alt=""` + `role="presentation"`.

### 6.4 Metadata (AI ve Google Görseller için)
- **Panel `media` kaydı:** slug, klasör, kategori, ilişkili sayfa/oda, 14 dilde alt + caption + title, odak noktası (x,y), genişlik/yükseklik, çekim tarihi, fotoğrafçı, telif, lisans, `geo` (otel koordinatı veya mekân koordinatı), "öne çıkan" bayrağı.
- **Gömülü metadata:** Build'de `exiftool` ile IPTC/XMP alanları yazılır: Headline, Description (EN), Creator, Copyright Notice, Credit Line, Web Statement of Rights, Licensor URL, GPS. Google Görseller'deki "Lisanslanabilir" rozeti ve kaynak gösterimi için gereklidir.
- **JSON-LD:** Sayfadaki ana görseller `ImageObject` (contentUrl, caption, creator, copyrightNotice, license, acquireLicensePage) olarak `Hotel.image` ve `HotelRoom.image` alanlarına bağlanır.
- **Görsel sitemap'i:** `sitemap-images.xml`, her sayfanın `image:image` girdileriyle.
- **Bağlam:** Görsel `<figure>` + `<figcaption>` içinde, ilgili metnin yanında durur. AI'lar görseli çevresindeki metinle eşleştirir.

### 6.5 Pipeline
1. **Toplama:** Orijinaller `tbh-media-originals/` klasöründe yedeklenir. `scripts/migrate-images.ts` eski görsel listesini `images.csv` dosyasına çıkarır (eski_url, önerilen_slug, kategori, alt_tr, alt_en …).
2. **Eleme:** Template artıkları, kopyalar (perceptual hash ile) ve düşük çözünürlüklü WhatsApp kareleri ayıklanır. Kalite eşiği: uzun kenar ≥ 1920 px (hero için ≥ 2560).
3. **Dönüştürme:** sharp ile AVIF + WebP + JPEG (fallback ve kanonik) üretilir. Genişlikler 480/768/1024/1440/1920/2560. Hero için `fetchpriority="high"` ve preload. Diğer tüm görseller `loading="lazy" decoding="async"`, `width`/`height` dolu.
4. **Yükleme (panel):** Medya kütüphanesi yükleme sırasında formüle göre isim önerir, alt metin alanlarını zorunlu tutar (en az TR ve EN; diğer diller LLM önerisi ve onayla gelir), EXIF'teki kişisel GPS ve cihaz verisini siler, sonra IPTC'yi yazar.
5. **Yönlendirme:** Eski `/wp-content/uploads/...` URL'leri yeni kanonik `/media/...jpg` adresine 301 alır (Google Görseller sıralaması taşınır).
6. **Hedef:** Toplam görsel ağırlığı %70+ azalır; görsel kaynaklı LCP < 2 s.

---

## 7. Çok Dilli Yapı (14 dil)

### 7.1 Diller ve Yayın Dalgaları
| Dalga | Diller | Gerekçe |
|---|---|---|
| Lansman | **tr** (kök), **en** | Mevcut sıralama ve uluslararası temel |
| Dalga 1 (+2 hafta) | **de, ru, ar** | İstanbul'un en büyük kaynak pazarları; Körfez sağlık turizmi |
| Dalga 2 (+4 hafta) | **fa, fr, es, it, nl** | İran pazarı ve sağlık turizmi (benim eklediğim); Fransızca konuşulan Avrupa ve Kuzey Afrika (benim eklediğim); Güney ve Batı Avrupa |
| Dalga 3 (+6 hafta) | **zh-Hans, ja, ko, pt** | Uzak Doğu ve Brezilya/Portekiz; Baidu/Naver ek işleri |

- Öncelik, Faz 0'daki GSC ve GA4 ülke verisiyle yeniden sıralanır. İleride Ukraynaca, Lehçe ve Azerice eklenebilir; panelde dil ekleme konfigürasyonla yapılır.
- **Çeviri iş akışı:** TR kaynak içerik → LLM ile glossary ve stil rehberine bağlı çeviri → ana dil revizörü (özellikle ar, fa, ja, zh, ko, ru) → panelde onay. Onaylanmamış diller `noindex` + sitemap dışı kalır; düşük kaliteli çeviri tüm domain'e zarar verir.
- **Lokalizasyon (sadece çeviri değil):** Para birimi gösterimi (TRY, EUR, USD, SAR, RUB tercihi), tarih ve saat formatı, ölçü birimi (m² ve ft²; en-US'de ft² de yazılır), yerel ödeme ve iletişim kanalı vurgusu (WhatsApp, LINE, KakaoTalk, WeChat).

### 7.2 Teknik i18n
- **URL:** `/` (tr), `/en/`, `/de/`, `/ar/`, `/ru/`, `/es/`, `/ja/`, `/zh-hans/`, `/ko/`, `/pt/`, `/it/`, `/nl/`, `/fr/`, `/fa/`.
- **hreflang:** Her sayfada tüm aktif diller ve `x-default` (→ `/en/` eşdeğeri) için karşılıklı etiketler; `zh-Hans`, `pt` (pt-PT/pt-BR ayrımı ileride). Sitemap'te `xhtml:link` olarak da yer alır. CI'da karşılıklılık testi yapılır (`check-hreflang.ts`).
- **`<html lang dir>`:** Doğru değerler; `og:locale` + `og:locale:alternate`.
- **Dil seçici:** Her dil kendi adıyla gösterilir (Deutsch, العربية, 日本語…), bayrak kullanılmaz. Seçim aynı sayfanın karşılığına götürür.
- **Otomatik yönlendirme yapılmaz.** Bunun yerine `Accept-Language` uyuşmazlığında kapatılabilir bir "This page is available in English" bandı gösterilir.

---

## 8. SEO + GEO: Maksimum Görünürlük

### 8.1 Meta Standartları
- **Title:** 50–60 karakter (CJK'da ~28–32 tam genişlik karakter; kontrol ≤ 580 px piksel ölçümüyle yapılır). Kalıp: `<Konu/Niyet> | The Bold Hotel Şişli`. Panel ve CI aralık dışını engeller.
- **Description:** 140–160 karakter (CJK'da 70–80). Gerçek, sayı ve CTA içerir.
- **Örnek setler (karakter sayıları doğrulandı; CI tekrar ölçer):**

| Sayfa | TR title | EN title |
|---|---|---|
| Anasayfa | The Bold Hotel Şişli \| Mecidiyeköy Jakuzili Butik Otel (54) | The Bold Hotel Istanbul \| Boutique Hotel in Şişli Center (56) |
| Standart | Standart Oda Şişli – 14 m² Konforlu Oda \| The Bold Hotel (56) | Standard Room in Şişli, 14 m² \| The Bold Hotel Istanbul (54) |
| Suit | Suit Oda Şişli – 18 m² Şehir Manzaralı \| The Bold Hotel (55) | City-View Suite in Şişli, 18 m² \| The Bold Hotel Istanbul (56) |
| Jakuzili | Jakuzili Lüx Suit Şişli – Çiftlere Özel \| The Bold Hotel (56) | Jacuzzi Suite for Couples in Şişli \| The Bold Hotel (51) |
| Konum | Mecidiyeköy Otel – Metro ve Cevahir'e Yakın \| The Bold Hotel (56) | Hotel near Cevahir Mall & Metro \| The Bold Hotel Şişli (54) |
| Sağlık | Şişli Hastanelerine Yakın Otel \| The Bold Hotel Şişli (53) | Hotel near Şişli Hospitals, Istanbul \| The Bold Hotel (52) |
| Acenta | Acentalar ve Grup Rezervasyonu \| The Bold Hotel Şişli (53) | Travel Agents & Group Bookings \| The Bold Hotel Şişli (53) |

- **Anasayfa description (TR, 154):** "Şişli Mecidiyeköy'de metroya 1 dk, Cevahir AVM'ye 6 dk yürüme mesafesinde butik otel. Jakuzili suitler, 7/24 restoran ve havalimanı transferi."
- **OpenGraph ve Twitter:** `og:title`, `og:description`, `og:image` (1200×630, dile özel metinli şablon, build'de otomatik üretilir), `og:image:alt`, `og:url`, `og:type`, `og:site_name`, `og:locale(:alternate)`, `twitter:card=summary_large_image`. WhatsApp, LINE, Kakao ve Telegram önizlemeleri için görsel 300 KB altında tutulur.
- **Diğer:** Self-referencing canonical; `max-image-preview:large`; `theme-color`; `manifest`; favicon seti.

### 8.2 Yapılandırılmış Veri (JSON-LD, `lib/schema.ts`; tek `@graph`)
- **`Hotel`** (`@id: https://www.theboldhotel.com/#hotel`): name, alternateName (yerel yazımlar), description, url, telephone, email, address (`PostalAddress`), geo, hasMap, image[], logo, priceRange, currenciesAccepted, paymentAccepted, checkinTime, checkoutTime, numberOfRooms: 36, amenityFeature[] (`LocationFeatureSpecification`: free Wi-Fi, 24h reception, restaurant, airport shuttle, jacuzzi, room service …), availableLanguage[], petsAllowed, smokingAllowed, starRating (varsa resmi), containedInPlace (Şişli, İstanbul), sameAs[] (Instagram, GBP, Booking, TripAdvisor, Expedia, Wikidata), potentialAction `ReserveAction` (HMS URL şablonu), makesOffer (kurumsal ve grup).
- **`HotelRoom`** (×3): name, description, floorSize (`QuantitativeValue` m²), occupancy, bed, amenityFeature, image. Bağlı `Offer`: priceCurrency, opsiyonel priceSpecification, availability, url.
- **Diğerleri:** `Restaurant` (servesCuisine, openingHoursSpecification 7/24), `FAQPage` (sadece görünür SSS), `BreadcrumbList`, `WebSite` (inLanguage), `Organization` (logo, contactPoint ve dilleri), `AboutPage`, `ContactPage`, `Article` ve `BlogPosting` (author `Person` ve otel ekibi, datePublished/Modified), `Place` (konum sayfaları, hastaneler için `Hospital`), `ImageObject`, `SpecialAnnouncement` yerine kampanyalar için `Offer`.
- **Kurallar:**
  - Otelin kendi topladığı yorumlar `aggregateRating` olarak işaretlenmez; Google bunu "self-serving" kabul ediyor ve cezalandırabiliyor. Yorum puanları dış kaynaklı rozet ve linkle gösterilir.
  - Her schema içeriği sayfada görünür içerikle birebir aynı olur.
- **Wikidata:** Otel için bir Wikidata öğesi açılır (koordinat, resmi site, Instagram). AI'ların varlığı tanıması için güçlü bir sinyaldir; `sameAs` alanına eklenir.

### 8.3 Sitemap, Robots, İndeksleme
- **Sitemap:** `sitemap-index.xml` → `sitemap-pages-<lang>.xml`, `sitemap-images.xml`, `sitemap-posts.xml`. **Saf XML**, XSLT stylesheet referansı yok (tarayıcılar XSLT desteğini kaldırıyor). İnsanlar için HTML site haritası (`/site-haritasi/`). `lastmod` sadece içerik gerçekten değiştiğinde güncellenir.
- **robots.txt** (panelden yönetilir, DB'den üretilir):
  - İzin: `*` ve açıkça Googlebot, Bingbot, YandexBot, Baiduspider, Yeti (Naver), Applebot, DuckDuckBot.
  - AI arama botlarına izin: OAI-SearchBot, ChatGPT-User, GPTBot, PerplexityBot, Perplexity-User, ClaudeBot, Claude-SearchBot, Claude-User, Google-Extended, Applebot-Extended, Meta-ExternalAgent, Amazonbot, MistralAI-User.
  - Engel: `/yonetim/`, `/api/`, `/brand/`, `/styleguide/`, `/*?*utm_`.
  - `Sitemap:` satırı.
- **IndexNow:** Panelde "Yayınla" sonrası değişen URL'ler Bing, Yandex, Naver ve Seznam'a otomatik bildirilir. Google için sitemap ve GSC kullanılır.
- **Imunify360 ve Cloudflare:** Doğrulanmış bot listeleri whitelist'e alınır. `imunify-bot-check` linki sitede hiç üretilmez. Cloudflare "Verified Bots" ve AI crawler ayarı izinli tutulur. Bot erişimi aylık log analiziyle doğrulanır.

### 8.4 Google Search Console ve Webmaster Araçları Uyumluluğu
- **Doğrulama:** Domain property (DNS TXT) ve URL-prefix. Bing Webmaster (GSC'den içe aktarma), Yandex Webmaster, Baidu Ziyuan, Naver Search Advisor; doğrulama kodları panel `settings` tablosunda.
- **Lansman günü:** Tüm sitemap'ler gönderilir. "Adres değişikliği" gerekmez (domain aynı). Kritik 20 URL için URL Inspection ile "Dizine eklenmesini iste".
- **Sürekli takip (panel, §11):** Kapsam ve indeksleme hataları, Core Web Vitals, rich results raporları (FAQ, breadcrumb), manuel işlemler, hreflang hataları (Bing). Haftalık özet e-postası.
- **GSC uyumluluk kontrol listesi (CI + panel):** Her sayfa 200 döner, canonical kendini işaret eder, noindex yalnızca bilinçli sayfalarda, sitemap'teki her URL indekslenebilir, 404 ve soft-404 yok, redirect zinciri ≤ 1 adım, mobil kullanılabilirlik tam, yapılandırılmış veri hatasız.

### 8.5 GEO / LLM Okunabilirliği (AI aramalarda öne çıkma)
- **`/llms.txt`** (llmstxt.org formatı; DB'den üretilir, her "Yayınla"da güncellenir):
```
# The Bold Hotel Şişli
> Boutique city hotel in Mecidiyeköy, Şişli, Istanbul: 36 rooms incl. jacuzzi suites,
> 1 min to Şişli-Mecidiyeköy metro (M2) and Metrobüs, 6 min walk to Cevahir Mall,
> 24/7 restaurant, airport transfer, medical-tourism friendly. Direct booking: <HMS URL>.

## Key facts
- Address: Selahattin Pınar Cd. No:28, 34394 Mecidiyeköy, Şişli/İstanbul, Türkiye (41.0683, 28.9996)
- Phone/WhatsApp: +90 542 174 34 34 · Email: info@theboldhotel.com
- Rooms: Standard 14 m² (1–2), Suite 18 m² city view (2–3), Jacuzzi Lux Suite 22 m² (2)
- Check-in/out: <panel> · Languages spoken: <panel>
## Rooms
- [Standard Room](https://www.theboldhotel.com/en/rooms/standard-room/): …
## Location & distances
## Medical tourism
## Travel agents & groups
## FAQ
## Other languages
- [Türkçe](https://www.theboldhotel.com/llms.txt) · [Deutsch](…/de/llms.txt) …
```
- **`/llms-full.txt`** ve dil bazlı sürümler (`/de/llms.txt` …). Her sayfanın Markdown eşleniği (`/en/rooms/jacuzzi-suite.md`) ve `<link rel="alternate" type="text/markdown">`. Hepsi build'de üretilir, elle tutulmaz; CI'da format testi yapılır (`check-llms.ts`).
- **İçerik yapısı kuralları (her sayfa):**
  1. İlk paragrafta 2–3 cümlelik **"cevap özeti"**: kim, ne, nerede, kime uygun.
  2. **"Hızlı bilgiler"** tablosu (`<table>` + `<th scope>`).
  3. Soru biçimli H2/H3'ler ("Otelden Cevahir AVM'ye nasıl gidilir?"), hemen ardından 40–60 kelimelik net cevap.
  4. Sayılar, birimler, isimler (metro hattı M2, istasyon adı, dakika).
  5. Tutarlı varlık adı ve adres yazımı.
  6. Son güncelleme tarihi görünür ve `dateModified` ile işaretli.
  7. Dış güvenilir kaynaklara az ama nitelikli link (İBB ulaşım, Turizm Bakanlığı).
- **Varlık tutarlılığı (AI'ların "doğru otel"i seçmesi için):** GBP, Booking, Expedia, TripAdvisor, Trip.com, Yandex Maps, Apple Maps, Wikidata ve sosyal profillerde aynı ad, adres, telefon, açıklama özeti ve fotoğraflar. Panel'de "Dış profil kontrol listesi" modülü bulunur.
- **Atıf ve otorite:** Yerel basın ve blog yazıları, İstanbul rehberlerinde ve listelerde yer alma, sağlık turizmi aracı firmaların "partner oteller" sayfaları. AI'lar çoğunlukla bu üçüncü taraf kaynakları alıntılar.
- **Sorgu kümeleri ve sayfa eşlemesi:**

| Küme | Örnek sorgular (çok dilli) | Hedef sayfa |
|---|---|---|
| Bölge oteli | Şişli otel, Mecidiyeköy otel, hotel in Şişli, Hotel Şişli Istanbul, отель Шишли, فندق في شيشلي | `/`, `/konum/mecidiyekoy/` |
| Merkez ve konum | Istanbul city center hotel near metro, hotel near Cevahir, Nişantaşı yakını otel | `/konum/*` |
| Oda tipi | Şişli jakuzili otel, jacuzzi suite Istanbul, Istanbul Whirlpool Zimmer | `/lux-suit-oda/` |
| Sağlık turizmi | hotel near hospitals Şişli, medical tourism hotel Istanbul, فندق قريب من المستشفى اسطنبول | `/saglik-turizmi/*` |
| Etkinlik | İstanbul Kongre Merkezi yakını otel, Zorlu PSM otel, hotel near Lütfi Kırdar | `/konum/*` |
| Ulaşım | İstanbul Havalimanı transferli otel, Sabiha Gökçen'den Şişli | `/hizmetler/havalimani-transfer/`, `/konum/istanbul-havalimani/` |
| B2B | Istanbul hotel contract rates, group hotel Şişli, MICE Şişli | `/acentalar/*` |

### 8.6 Ülke Bazlı Arama Motorları ve Kanallar
| Pazar | Motor/kanal | Yapılacaklar |
|---|---|---|
| TR | Google, Yandex TR | GBP ana kanal; haftalık gönderi ve fotoğraf; Yandex Business kaydı |
| RU / BDT | **Yandex** | Yandex Webmaster, Yandex Business (Справочник), Yandex Maps, Metrica (consent'e bağlı), IndexNow, translit slug, `ru` içerikte "Шишли / Меджидиекёй" yazımları |
| CN | **Baidu** | Baidu Ziyuan kaydı. Google kaynakları (Fonts, Maps, reCAPTCHA, GTM) Çin'de engelli: zh sayfalarında self-host font, statik harita + Amap linki, GTM yüklenemezse çalışan temel ölçüm (server-side log). Trip.com/Ctrip profili, WeChat iletişim bilgisi |
| KR | **Naver** (+ Google) | Naver Search Advisor, `naver-site-verification`, Naver Place kaydı, Naver Map linki, KakaoTalk paylaşım önizlemesi, Naver Blog'da Korece rehber içerik |
| JP | Google + Yahoo! Japan | Japonca title piksel ölçümü, LINE önizleme, Jalan veya Rakuten Travel değerlendirmesi |
| Körfez / MENA | Google | ar RTL, Snapchat ve WhatsApp önizlemesi, aile ve helal bilgileri, sağlık turizmi öncelikli içerik |
| IR | Google | fa RTL (Vazirmatn), Telegram önizlemesi, sağlık turizmi ve alışveriş içeriği |
| AB (DE, NL, IT, ES, FR, PT) | Google, Bing | GDPR, TCF uyumlu consent, yerel sorgu dili, Trivago ve TripAdvisor, Seznam (opsiyonel) |
| Global | Bing / Copilot, Apple Maps, DuckDuckGo | Bing Places ve Apple Business Connect (Apple Maps ve Siri), IndexNow |

### 8.7 AI Görünürlük Ölçümü
- 40 sorguluk set (7 küme × birkaç dil) oluşturulur. Ayda bir ChatGPT (search), Perplexity, Gemini/AI Overviews, Copilot, Claude ve Yandex Alice'te sorgulanır. Sonuçlar (otel anıldı mı, kaç. sırada, kaynak URL) panel `ai_visibility_checks` tablosuna yazılır.
- Manuel giriş ve yarı otomatik kayıt desteklenir. Uygun API'ler ve ilgili plugin'ler (SEO-AEO-GEO Ultimate, SearchFit SEO "ai-visibility") kullanılabilir.
- Trend grafiği dashboard'da gösterilir. Görünmeyen sorgular için içerik ve atıf aksiyonu açılır.

---

## 9. Niş Büyüme Hatları

### 9.1 Sağlık Turizmi
Şişli, İstanbul'da özel hastane yoğunluğunun en yüksek olduğu ilçelerden biri. Bu, otel için az rekabetli ve yüksek değerli bir niş.
- **Hub `/saglik-turizmi/`** (14 dilde; `/en/medical-tourism/`, `/ar/siyaha-tibbiya/` …):
  - Cevap özeti: "The Bold Hotel Şişli, Şişli'deki büyük hastanelere araçla X–Y dakika mesafededir."
  - **Hastane ve klinik tablosu:** ad, tür, mesafe, araç ve yürüme süresi, transfer seçeneği. Liste ve mesafeler otelle ve harita verisiyle doğrulanır. Adaylar: Şişli Hamidiye Etfal, Florence Nightingale Şişli, Memorial Şişli, Amerikan Hastanesi ve bölgedeki estetik ve diş klinikleri. Veri panelde `nearby_places` (type=hospital) tablosunda tutulur.
  - **Hasta ve refakatçi hizmetleri** (otelin gerçekten sunduğu hizmetler netleştirilir): uzun konaklama fiyatı, havalimanı ↔ otel ↔ hastane transferi, 7/24 oda servisi ve özel diyet seçenekleri, sessiz oda, esnek check-in/out, tercüman ve asistan yönlendirmesi, çamaşır hizmeti, eczane ve market yakınlığı.
  - **Sağlık turizmi SSS'i:** Refakatçi kalabilir mi, tedavi sonrası erken check-in, uzun konaklama indirimi, transferin hastaneye bekleme süresi, ödeme seçenekleri.
  - **Talep formu** (type=medical): tarih, kişi sayısı, hastane veya klinik adı (opsiyonel), transfer ihtiyacı, dil tercihi, WhatsApp. KVKK açık rızası alınır; sağlık verisi **toplanmaz**, sadece lojistik bilgi istenir.
- **Alt sayfalar:** hastanelere yakın otel, refakatçi konaklama, uzun konaklama.
- **Partner programı:** Hastane, klinik ve medikal turizm aracı firmalar için partner kodu (BookingPanel'de alan; HMS'de rate code eşlemesi), partner logoları (izinli) ve ortak landing linkleri (`?partner=xyz` → kalıcı UTM).
- **Uyum ve etik:** Tıbbi iddia ve tavsiye yazılmaz; sadece konaklama ve lojistik anlatılır. Resmi bir "Sağlık Turizmi Yetki Belgesi" varsa numarası gösterilir. "Hair transplant hotel" gibi sorgular yalnızca konaklama ve transfer bağlamında hedeflenir.

### 9.2 Acenta, Tur Operatörü, Kurumsal ve MICE (B2B)
- **Hub `/acentalar/`:**
  - **Fact sheet** (web sayfası ve otomatik PDF, 14 dil; panelden üretilir): oda tipleri ve sayıları, m², yatak tipleri, kapasite, check-in/out, kahvaltı, restoran, transfer, otopark durumu, erişilebilirlik, koordinat, ulaşım süreleri, iptal politikası özeti, iletişim kişisi.
  - **Medya kiti:** Yüksek çözünürlüklü fotoğraf paketi (zip, lisans metniyle), logo paketi, 50/150/300 kelimelik açıklama metinleri (her dilde, kopyala butonlu).
  - **Formlar:** "Kontrat ve allotment talebi" (firma, TÜRSAB/IATA no, ülke, tahmini oda/gece, dönem), "Grup rezervasyonu (10+ oda)", "Kurumsal anlaşma" (vergi bilgisi, aylık tahmini gece).
  - **Güven unsurları:** Belge numaraları, çalışılan pazarlar, yanıt süresi taahhüdü ("24 saat içinde dönüş").
- **Opsiyonel acenta portalı (Faz 2+):** Panelde `partners` tablosu, partner girişi, net fiyat PDF'leri ve HMS acenta kodlu rezervasyon linki (HMS destekliyorsa).
- **Dağıtım görünürlüğü:** Bedbank ve B2B pazar yerleri (ör. Hotelbeds, WebBeds) için tutarlı içerik ve görsel paketi; LinkedIn şirket sayfası; B2B sorgu sayfaları.
- **Ölçüm:** `agent_inquiry`, `group_inquiry`, `corporate_inquiry`, `factsheet_download`, `mediakit_download` olayları; kaynak ülke ve partner raporu.

### 9.3 Kampanya Landing'leri
- **Şablon:** `/kampanyalar/<slug>/`. Hazır kampanyalar: erken rezervasyon, özel gün ve jakuzili suit paketi, uzun konaklama, sağlık turizmi paketi.
- **Yapı:** Hero, avantajlar, koşullar, SSS ve rezervasyon CTA'sı.
- **Yönetim:** Panelde `offers` tablosunda tutulur. Bitiş tarihi gelince sayfa otomatik `noindex` olur ve ana sayfaya 302 yönlendirilir; böylece süresi geçmiş kampanyalar trafik kaçırmaz.

---

## 10. Rezervasyon ve Talep Akışı (HMS)

### 10.1 Önerilen Yapı: Direkt rezervasyon öncelikli
1. **HMS web booking engine (IBE):** HMS'den online rezervasyon modülü, deeplink parametreleri (`checkin`, `checkout`, `adults`, `children`, `roomType`, `lang`, `currency`, `promo`) ve tercihen kendi alt alan adımızda (`booking.theboldhotel.com`, CNAME) çalışma imkânı talep edilir.
   - Kendi alt alan adı, marka tutarlılığı ve aynı domain'de ölçüm sağlar.
   - Müsaitlik ve fiyat PMS'den canlı gelir.
2. **Kanallar:** Booking.com ve Expedia, HMS channel manager üzerinden beslenir. Sitede bu kanallara yönlendiren buton **konmaz** (komisyon ve direkt trafik kaybı olur). Yorum rozetleri dış link olarak gösterilir.
3. **Google Hotel Center / Free Booking Links:** HMS'in Google bağlantı ortağı varsa "Resmi site" fiyatı Google Haritalar ve Arama'da gösterilir. Bu, direkt rezervasyonda en yüksek etkili adımdır.
4. **Yedek akış:** HMS IBE hazır olana kadar BookingPanel, "talep" moduna geçer. Seçilen tarih ve kişi bilgisi PHP `/api/lead` uç noktasına gider; panel ve e-posta bildirimine düşer, ayrıca WhatsApp'a hazır mesaj olarak aktarılabilir.
5. **"Neden direkt?" mesajları** (otelle netleştirilecek): en iyi fiyat garantisi, ücretsiz karşılama ikramı, esnek iptal, erken check-in önceliği, partner ve kurumsal kodlar.

### 10.2 Ölçüm Entegrasyonu
- **Cross-domain:** GA4 cross-domain linker HMS domain'iyle yapılandırılır.
- **Gelir verisi:** HMS'den `purchase` dönüşümü (değer, para birimi, transaction_id) istenir; yoksa onay sayfasına GTM snippet'i eklenir. Gelir gerçek zamanlı GA4'e düşer.
- **Partner kodu:** `promo` / partner parametresi GA4'e custom dimension olarak taşınır.

### 10.3 Form Altyapısı (PHP)
- **Uç nokta:** `POST /api/lead` (type: booking_request | medical | agent | group | corporate | contact).
- **Güvenlik:** Cloudflare Turnstile, honeypot, rate limit (IP + oturum), CSRF token (statik sayfaya meta ile build'de değil, ilk istekte alınan kısa ömürlü token).
- **Kayıt ve bildirim:** Kayıt `leads` tablosuna yazılır; SMTP (SPF, DKIM, DMARC hizalı) ile e-posta bildirimi ve opsiyonel WhatsApp Business API bildirimi gönderilir. Misafire kendi dilinde otomatik yanıt gider.
- **KVKK:** Aydınlatma metni linki ve açık rıza checkbox'ı (pazarlama ayrı onay). Saklama süresi: talep sonrası 2 yıl, sonra otomatik anonimleştirme (cron).

---

## 11. PHP + MySQL Yönetim Paneli ("Kontrol Merkezi"; phpMyAdmin uyumlu)

### 11.1 İlke
- Ziyaretçi her zaman **statik HTML** görür (hız ve SEO).
- Panel, tüm içerik, ayar ve araçların tek doğruluk kaynağıdır.
- "Yayınla" butonu yeniden derlemeyi tetikler.
- Bazı işler build gerektirmeden runtime'da PHP ile yapılır: formlar, 404 kaydı, llms.txt ve robots.txt, redirect sayaçları.
- Tüm tablolar düz, okunur ve dokümante olduğu için **phpMyAdmin ile güvenle görüntülenip düzenlenebilir.**

### 11.2 Teknoloji ve Güvenlik
- **Yığın:** PHP 8.3+, Slim 4, PDO (prepared statements), Twig, htmx + Alpine.js, Composer. Paylaşımlı hosting uyumlu.
- **Yerleşim:** Kaynak kod `tbh-backend/` klasöründe, web kökünün dışında. `public_html/yonetim/index.php` ve `public_html/api/index.php` ince giriş dosyalarıdır.
- **Kimlik doğrulama:** argon2id parola, **zorunlu TOTP 2FA**, oturum yenileme, 15 dk boşta kalma zaman aşımı, 5 hatalı girişte geçici kilit, opsiyonel IP allowlist ve Cloudflare Access.
- **Roller:**

| Rol | Yetkiler |
|---|---|
| Yönetici | Tüm modüller |
| Editör | İçerik ve medya |
| SEO | Meta, redirect, llms.txt/robots.txt, raporlar |
| Satış | Talepler (leads) |
| Çevirmen | Sadece atandığı dil |

- **Koruma katmanları:** CSRF, katı CSP, `SameSite=Strict` çerezler, dosya yüklemede MIME ve uzantı doğrulaması, görsellerin yeniden encode edilmesi, PHP çalıştırmanın `/media` altında kapatılması.
- **Denetim izi:** Her değişiklik `audit_log` tablosuna eski ve yeni değerle yazılır; içerikte sürüm geçmişi ve geri al.
- **Veritabanı kullanıcıları:** Panel için tek şemaya sınırlı DB kullanıcısı. phpMyAdmin hosting panelinden ayrı bir kullanıcıyla kullanılır; mümkünse salt okunur bir rapor kullanıcısı da açılır.

### 11.3 MySQL Şeması (`tbh_` öneki, utf8mb4_unicode_ci, InnoDB)
| Grup | Tablolar |
|---|---|
| Sistem | `settings` (key/value/type/grup: NAP, GTM ID, GA4 ID, doğrulama kodları, HMS URL şablonu ve parametreleri, Maps embed, WhatsApp mesajları, sosyal linkler, Turnstile anahtarları, IndexNow anahtarı), `languages` (kod, ad, yön, aktif, indexlenebilir, dalga, varsayılan para birimi), `users`, `roles`, `sessions`, `audit_log`, `schema_version` |
| Rotalar | `routes` (route_key, sayfa tipi, parent), `route_slugs` (route_key, lang, slug, yayında mı) |
| İçerik | `pages` + `page_translations` (title, meta_desc, h1, summary, body_md, og_image_id, canonical_override, noindex, updated_at, reviewed_by), `sections` (sayfa bölümleri, sıralı JSON blokları), `rooms` + `room_translations` + `room_amenities`, `amenities` + `amenity_translations` (schema eşlemesiyle), `faqs` + `faq_translations` (sayfa ilişkili), `posts` + `post_translations` + `authors`, `nearby_places` + `place_translations` (tür, lat/lng, yürüme/araç/metro dk), `offers` + `offer_translations` (tarih aralığı), `glossary` (terim × dil) |
| Medya | `media` (slug, klasör, dosya, w/h, odak, fotoğrafçı, telif, lisans, geo, hash), `media_translations` (alt, caption, title), `media_usage` (hangi sayfada kullanılıyor) |
| SEO / GEO | `redirects` (kaynak, hedef, kod, isabet, son isabet, not), `not_found_log`, `seo_snippets` (llms.txt ek blokları, robots kuralları, ek meta), `external_profiles` (GBP, Booking, TripAdvisor … URL, son kontrol, NAP tutarlı mı), `keywords` (küme, dil, hedef sayfa), `ai_visibility_checks`, `gsc_metrics` (tarih, sayfa, sorgu, ülke, cihaz, tıklama, gösterim, ctr, pozisyon), `gsc_index_status` |
| Ticari | `leads` (tip, dil, tarih, kişi, iletişim, partner_code, utm_*, durum, atanan, KVKK onay zamanı), `partners` (acenta, hastane, klinik; kod, indirim, iletişim) |
| Operasyon | `build_jobs` (tetikleyen, durum, süre, commit, log URL), `lighthouse_runs`, `link_checks`, `cron_runs` |
- **Göçler:** `backend/migrations/NNNN_*.sql` dosyaları sırayla uygulanır ve `schema_version` tablosuna kaydedilir. phpMyAdmin'den elle şema değişikliği yapılırsa panel "şema sapması" uyarısı verir. Her tablo ve kolon için `COMMENT` alanı doldurulur, böylece phpMyAdmin'de kendi kendini belgeler.

### 11.4 Panel Modülleri
1. **Dashboard:** GSC (28 gün tıklama, gösterim, CTR, ortalama pozisyon, dil ve ülke kırılımı), yeni talepler, son build ve Lighthouse skorları, kırık link sayısı, AI görünürlük trendi, yaklaşan kampanya bitişleri.
2. **İçerik:**
   - Sayfa, bölüm, oda, SSS, blog, yakın yerler ve kampanyalar.
   - 14 dil sekmesi; her dilde "çeviri durumu" (taslak / LLM önerisi / revize / onaylı).
   - "Kaynak değişti, çeviriler eskidi" uyarısı.
   - Markdown editörü + canlı önizleme.
3. **SEO stüdyosu:**
   - Canlı title (50–60) ve description (140–160) sayaçları; CJK için piksel ölçümü.
   - Google SERP önizlemesi (masaüstü ve mobil) ile OG ve WhatsApp paylaşım önizlemesi.
   - Schema önizleme ve doğrulama; hreflang eksik ve karşılıksız sayfa raporu.
   - Odak sorgu atama ve içerikte geçme kontrolü; iç link önerileri.
4. **GEO stüdyosu:**
   - `llms.txt` ve `llms-full.txt` önizlemesi ve ek bloklar.
   - "Cevap özeti" eksik sayfalar listesi.
   - Dış profil NAP tutarlılık kontrol listesi.
   - AI görünürlük kayıtları ve grafiği.
5. **Medya kütüphanesi:**
   - Sürükle bırak yükleme; formüle göre isim önerisi; zorunlu TR ve EN alt metin, diğer diller LLM önerisiyle.
   - Odak noktası seçici, EXIF temizliği ve IPTC yazımı.
   - Kullanım yerleri ve kullanılmayan görsel raporu.
   - Yeniden adlandırınca eski URL için otomatik 301.
6. **Yönlendirmeler ve 404:**
   - 404 log'u (en çok isabet alan üstte); tek tıkla 301 veya 410 oluşturma.
   - Zincir ve döngü tespiti; CSV içe ve dışa aktarma.
   - Değişiklikler sonraki build'de `.htaccess` dosyasına derlenir; acil durumda PHP fallback ile anında devreye girer.
7. **Search Console ve webmaster:**
   - GSC API (service account): günlük performans senkronu, URL Inspection (tekli ve toplu, kota farkındalıklı), sitemap gönderimi ve durumu.
   - Bing Webmaster API ve IndexNow gönderim geçmişi.
   - Yandex, Baidu ve Naver doğrulama kodları ve son kontrol tarihleri.
8. **İzleme ve etiketler:**
   - GTM ve GA4 kimlikleri, consent banner metinleri (14 dil).
   - dataLayer olay sözlüğü (dokümantasyon ve test).
   - "Etiket sağlık kontrolü": canlı sayfada GTM yükleniyor mu, consent varsayılanı doğru mu.
9. **Talepler (mini CRM):**
   - Talep türüne göre listeler; durum akışı (yeni → iletişime geçildi → teklif → kazanıldı veya kaybedildi).
   - Atama, notlar, CSV dışa aktarma.
   - Partner bazlı rapor ve KVKK silme/anonimleştirme işlemi.
10. **Partnerler:** Acenta, hastane ve klinik kayıtları, kodlar ve performans.
11. **Yayınla ve sürümler:**
    - "Önizleme (staging) yayınla" ve "Canlıya yayınla" butonları.
    - Build kuyruğu ve canlı log.
    - Son 10 sürüm; tek tıkla geri dönüş (önceki `dist` arşivi).
12. **Sistem:**
    - Kullanıcılar ve roller, 2FA zorunluluğu.
    - Yedekler (indir ve geri yükle), cron durumu, şema sürümü, PHP/MySQL sağlık kontrolü.

### 11.5 Yayın Akışı
```
Editör "Canlıya yayınla" → PHP: build_jobs kaydı + GitHub repository_dispatch (fine-grained token)
→ GitHub Actions: GET /api/export?token=… (salt okunur, imzalı, IP kısıtlı) → data/generated/*.json
→ astro build → check-seo, check-hreflang, check-llms, lychee, Lighthouse CI
→ başarılıysa: dist arşivlenir → rsync/FTPS ile public_html'e atomik geçiş (yeni klasör + symlink/rename)
→ PHP webhook: build_jobs = success; değişen URL'ler → IndexNow; sitemap → GSC ping
→ başarısızsa: canlı değişmez, panelde hata ve log linki
```
- **CI'a erişilemezse yedek yol:** Panel runtime ayarlarını (form, redirect, llms.txt, robots.txt, talepler) yine anında yönetir; içerik değişiklikleri kuyrukta bekler.

### 11.6 Runtime PHP Uç Noktaları (build gerektirmez)
| Uç nokta | Ne yapar |
|---|---|
| `/api/lead` | Formlar |
| `/api/csrf` | Kısa ömürlü token |
| `/api/export` | CI için içerik dışa aktarımı |
| `/api/build-callback` | Build sonucunu panele bildirir |
| `/404.php` | Log tutar, eşleşen redirect varsa uygular |
| `/llms.txt`, `/robots.txt` | DB'den üretilir, dosya cache'li; `.htaccess` rewrite ile servis edilir |
| `/api/health` | Uptime kontrolü |

### 11.7 Cron İşleri
| Sıklık | İş |
|---|---|
| Günlük | GSC senkronu |
| Günlük | `mysqldump` + `dist` yedeği (şifreli) → hosting dışı depolama (S3, Backblaze veya Google Drive), 30 gün |
| Haftalık | Kırık link taraması, dış profil kontrol hatırlatması, haftalık e-posta raporu |
| Aylık | Lighthouse (GitHub Actions'tan), AI görünürlük hatırlatma ve kaydı |
| Gece | KVKK anonimleştirme |

---

## 12. Ölçümleme: GTM `GTM-K6CF5D3J` Revizyonu
1. **Denetim:** Container dışa aktarılır (JSON yedek). Tüm tag, trigger ve variable'lar listelenir. Kullanılmayanlar ve eski UA etiketleri silinir. Adlandırma standardı: `GA4 – Event – click_call`, `TRG – Click – tel`, `VAR – DL – lang`.
2. **Consent Mode v2:** Self-host hafif banner (14 dil; TCF gereken AB trafiğinde IAB TCF uyumlu CMP seçeneği). Varsayılan `denied` (ad_storage, analytics_storage, ad_user_data, ad_personalization). Bölge bazlı varsayılanlar ve çerez politikası sayfası.
3. **GA4 olay sözlüğü:**

| Olay | Parametreler |
|---|---|
| `click_call`, `click_whatsapp`, `click_email`, `click_directions` | location (header, footer, sticky, room) |
| `booking_panel_open`, `booking_search` | checkin, nights, adults, room_type |
| `begin_booking` (HMS deeplink) | aynı + partner_code |
| `purchase` | HMS'den value, currency, transaction_id |
| `generate_lead` | lead_type (booking_request, medical, agent, group, corporate, contact) |
| `language_switch` | from, to |
| `view_room` | room_type |
| `map_load`, `factsheet_download`, `mediakit_download`, `faq_open`, `gallery_open` | — |

4. **dataLayer standardı:** Her sayfada `page_type`, `lang`, `room_type`, `content_group` (rooms, location, medical, b2b, blog).
5. **Bağlantılar ve dönüşümler:**
   - GA4 ↔ Search Console ve Google Ads bağlantısı.
   - Google Ads dönüşümleri: begin_booking, purchase, generate_lead.
   - Opsiyonel: Meta Pixel ve Conversions API, Yandex Metrica (ru, consent'e bağlı).
   - Faz 2: server-side GTM (sGTM, `sgtm.theboldhotel.com`); ad-blocker ve ITP kayıplarını azaltır.
6. **Performans ve test:**
   - GTM consent kararından sonra ve idle'da yüklenir.
   - Değişiklikler önce Preview ve Tag Assistant ile test edilir; GA4 DebugView doğrulaması yapılır.
   - Versiyon notuyla yayınlanır.

---

## 13. DevOps, Güvenlik ve Operasyon

### 13.1 Ortamlar ve Branch Stratejisi
| Ortam | Adres | Not |
|---|---|---|
| Local | `astro dev` + PHP built-in server + Docker MySQL (`docker-compose.yml`, phpMyAdmin dahil) | Geliştirme |
| Staging | `staging.theboldhotel.com` | Ayrı DB; noindex başlığı, basic auth, robots disallow |
| Production | `www.theboldhotel.com` | Canlı |

- Branch'ler: `develop` (staging otomatik), `main` (prod; PR + CI yeşil + onay). Commit'ler conventional commits formatında; sürüm etiketleri atılır.

### 13.2 CI Pipeline (`ci.yml`)
1. **Kurulum:** pnpm install (cache) ve composer install.
2. **Statik analiz:** `astro check` + ESLint + Prettier; PHPStan (level 6) + PHP-CS-Fixer; PHPUnit (repository ve servisler).
3. **Build ve SEO testleri:** `astro build` (seed veya export JSON ile), ardından `check-seo` (title, description, canonical, OG, alt, H1 tekliği), `check-hreflang`, `check-llms`.
4. **Kalite kontrolleri:**
   - `lychee` (iç ve dış link)
   - `pa11y-ci` / axe (WCAG 2.2 AA)
   - Lighthouse CI (bütçe: `ops/lighthouse/budget.json`)
   - HTML validator
   - Schema doğrulama (`schema-dts` tipleri + structured-data-testing CLI)
5. **Güvenlik taraması:** `npm audit` / `composer audit`, gitleaks (sızan anahtar taraması).

### 13.3 Deploy (`deploy.yml`)
- **Yöntem:** SSH varsa `rsync --delete-after` ile yeni sürüm klasörüne yüklenir ve atomik symlink/rename yapılır. SSH yoksa FTPS (incremental).
- **Backend:** Composer `--no-dev` ile kurulur, migration'lar sırayla uygulanır (yedek alındıktan sonra).
- **`.htaccess` üretimi** (`ops/htaccess/root.htaccess.tpl` + `redirects.generated.conf`):
  - **Yönlendirmeler:** HTTP → HTTPS, apex → www, sondaki eğik çizgi standardı, 301/410 kuralları.
  - **Önbellek:**
    - `/_img/*`, `/_astro/*`: `Cache-Control: public, max-age=31536000, immutable`
    - HTML: `no-cache` + ETag
    - `/media/*`: `max-age=2592000`
  - **Sıkıştırma ve MIME:** Brotli/gzip; AVIF/WebP MIME tipleri.
  - **Güvenlik başlıkları:** HSTS (preload hedefli); CSP (self, GTM/GA, Maps, HMS, Turnstile, Cloudflare); `X-Content-Type-Options`; `Referrer-Policy: strict-origin-when-cross-origin`; `Permissions-Policy`; `X-Frame-Options: SAMEORIGIN` (`/yonetim` için DENY).
  - **Hata ve erişim:** Özel 404 ve 410 sayfaları; `/yonetim` için ek koruma; dizin listeleme kapalı; `.env`, `.git` ve `composer.*` erişime kapalı.

### 13.4 Cloudflare Yapılandırması
- **Temel:** Proxy açık, SSL Full (strict), HTTP/3 ve Early Hints.
- **Önbellek:** Statik HTML için Cache Rules (Edge TTL kısa; "Yayınla" sonrası API ile purge).
- **Güvenlik:**
  - WAF yönetilen kurallar; `/yonetim` için ek rate limit ve opsiyonel Cloudflare Access.
  - Bot Fight Mode **kapalı** ya da Verified Bots ve AI crawler'lara izinli (aksi halde GEO zarar görür).
- **Turnstile:** Formlarda kullanılır.
- **Kontrol:** "Yayınla" sonrası CI, değişen URL'ler için önbellek purge çağrısı yapar.

### 13.5 Güvenlik ve Uyum
- **Uygulama güvenliği:** OWASP ASVS L1 kontrol listesi. Lansman öncesi OWASP ZAP baseline ve sqlmap (panel ve API) testleri. Bağımlılık güncellemeleri Dependabot ile takip edilir.
- **KVKK ve GDPR:**
  - Belgeler: aydınlatma metni, çerez politikası, açık rıza metinleri (14 dil).
  - VERBİS yükümlülüğü otelle kontrol edilir.
  - Veri işleme: işleyen listesi (hosting, Cloudflare, Google, HMS); saklama ve imha politikası.
  - Talep yönetimi: Veri sahibi başvuru formu ve paneldeki silme aracı.
- **Yedekleme ve kurtarma:** RPO 24 saat, RTO 1 saat. Ayda bir geri yükleme provası yapılır.

### 13.6 İzleme ve Alarmlar
- **Uptime:** UptimeRobot veya Better Stack (anasayfa, `/api/health`, `/llms.txt`).
- **Hata takibi:** Sentry (ön yüz JS + PHP), ücretsiz katman.
- **Arama motoru uyarıları:** GSC e-posta uyarıları; panelde 404 artışı alarmı (günlük eşik).
- **SSL:** Sertifika bitiş takibi.
- **Haftalık rapor e-postası:** Trafik, talepler, sıralama değişimi, kırık link ve Lighthouse.

### 13.7 Go-Live Runbook (`docs/runbook.md`)
- **T-7 gün:**
  - Staging'de tam QA (§16).
  - Redirect testi: eski URL listesinin %100'ü doğru kod döndürmeli.
  - İçerik dondurma (WP tarafında).
- **T-2 gün:**
  - WP tam yedeği (dosyalar + DB); WP'nin `old.theboldhotel.com` alt alan adına noindex olarak taşınması (90 gün).
  - DNS TTL 300 saniyeye düşürülür.
- **T-0 (düşük trafik saati):**
  1. Deploy ve Cloudflare purge.
  2. Smoke test: anasayfa, 3 oda sayfası, formlar, booking deeplink, redirect örnekleri, llms.txt, robots.txt, sitemap.
  3. GSC ve Bing'e sitemap gönderimi; kritik URL'ler için indeksleme isteği; IndexNow.
- **T+1 → T+14 gün:** Günlük 404, kapsam, CWV ve sıralama takibi. Sorun çıkan URL'ler için hızlı 301.
- **T+30 gün:** Karşılaştırmalı rapor (trafik, sıralama, dönüşüm). Rollback eşiği: organik tıklama %20'den fazla düşerse kök neden analizi ve hızlı düzeltme. Tam rollback, önceki `dist` arşivi veya WP yedeğiyle.

---

## 14. Skill, Plugin ve Araçlar
- **Yerleşik/CI araçları:** görsel QA için tarayıcı ekran görüntüleri; kod ve güvenlik incelemesi (panel ve API için); panel dashboard grafikleri.

- **"motionsites" ve "openseo":** Bu isimde bir skill veya plugin katalogda bulunamadı. Bağlantıları paylaşılırsa değerlendirilir ve entegre edilir. O zamana kadar motion kalitesi §5.4'teki yığınla, açık kaynak SEO denetimi CI araçları ve panel modülleriyle sağlanır.
- **Harici ücretsiz araçlar:** Google Rich Results Test, Schema Validator, PageSpeed Insights ve CrUX, Screaming Frog (500 URL ücretsiz), Bing Webmaster, Ahrefs Webmaster Tools (ücretsiz backlink izleme).

---

## 15. Yol Haritası (10 hafta + sürekli büyüme)
| Hafta | İş paketi | Çıktı |
|---|---|---|
| 1 | Faz 0: crawl, WP export, GSC ve GA4 verisi, URL haritası, başlangıç ölçümleri; HMS IBE ve deeplink bilgisi; hosting gereksinim kontrolü | `inventory.json`, `redirects.csv`, baseline raporu |
| 1–2 | Marka platformu, ses tonu, glossary; tasarım sistemi (tokenlar, tipografi, ikonlar); anasayfa ve oda detay tasarımı | `docs/brand.md`, `/styleguide`, onaylı tasarımlar |
| 2–3 | Repo, Docker dev ortamı, CI iskeleti; Astro iskeleti, layout, i18n altyapısı, schema ve SEO kütüphaneleri | Çalışan staging |
| 2–4 | Panel v1: şema ve migration'lar, auth + 2FA, roller, settings, içerik, oda, SSS, yerler, medya kütüphanesi, export API, Yayınla → CI | `/yonetim` v1 |
| 3–4 | TR içerik göçü ve yeniden yazımı (cevap özetleri, hızlı bilgiler), görsel pipeline ve yeniden adlandırma, llms.txt | Tam TR site (staging) |
| 4–5 | Motion katmanı, Three.js hero, BookingPanel + HMS deeplink, MapFacade, carousel, formlar + `/api/lead` | Etkileşimli site |
| 5 | GTM revizyonu + consent; GA4 olayları; cross-domain | Ölçüm doğrulandı |
| 5–6 | EN içerik + native revizyon; konum alt sayfaları; sağlık turizmi ve acenta hub'ları; fact sheet ve medya kiti | Lansman kapsamı tamam |
| 6 | Panel v2: GSC API, IndexNow, 404 ve redirect modülü, CRM, AI görünürlük, cron'lar ve yedekler | `/yonetim` v2 |
| 7 | QA (§16), güvenlik testleri, go-live runbook → **Lansman (TR + EN)** | Canlı |
| 8 | Dalga 1: de, ru, ar; Yandex kayıtları | 5 dil |
| 9 | Dalga 2: fa, fr, es, it, nl | 10 dil |
| 10 | Dalga 3: zh-Hans, ja, ko, pt; Baidu ve Naver kayıtları | 14 dil |
| 10+ | **Aylık:** 4 hiper-yerel veya blog içeriği (çok dilli), GBP gönderileri, yorum yanıtları, AI görünürlük raporu, CWV ve link raporu, A/B test (booking CTA). **Çeyreklik:** içerik tazeleme, yeni kampanyalar, 360° tur, acenta portalı | Büyüme |

---

## 16. Doğrulama ve Kabul Kriterleri
- **Build ve SEO:** `pnpm build` uyarısız tamamlanır. `check-seo` tüm sayfa × dil kombinasyonlarında title 50–60 (CJK piksel), description 140–160, tek H1, canonical, og:image ve alt metin kontrollerinden geçer. `check-hreflang` %100 karşılıklılık gösterir; `check-llms` format kontrolünden geçer.
- **Performans:** Lighthouse CI (mobil) dört kategoride ≥ 95. LCP öğesi hero `<img>` (DevTools ile doğrulanır); CLS < 0.05. WebPageTest testleri Frankfurt, Dubai ve Tokyo lokasyonlarından yapılır.
- **Erişilebilirlik:** axe/pa11y'de 0 kritik hata. Carousel klavye, NVDA ve VoiceOver ile test edilir. Mobilde pinch-zoom çalışır. RTL (ar, fa) görsel QA'dan geçer.
- **Schema:** Rich Results Test'te Hotel, FAQ ve Breadcrumb hatasız; Schema Validator'da 0 hata.
- **Linkler ve yönlendirmeler:** `lychee` 0 kırık link. Kullanıcının listesindeki 5 sorunlu URL `curl -I` ile doğru sonucu döndürür:
  - `tel:` linki düzelmiş
  - `/?page_id=243` → 301 `/iletisim/`
  - imunify linki sitede yok
  - `/xmlrpc.php` → 410
  - eski blog slug'ı → 301
  Eski URL envanterinin %100'ü 200 veya 301 veya 410 döner; zincir yoktur.
- **Sitemap ve robots:** Sitemap saf XML, XSLT yok; GSC'de "Başarılı". robots.txt AI botlarına izin veriyor; `/yonetim` engelli.
- **Görseller:** Tüm görseller `/media/<kategori>/` altında ve formüle uygun. AVIF/WebP servis ediliyor. IPTC alanları `exiftool` ile doğrulandı. Eski uploads URL'leri 301 veriyor. Görsel sitemap hatasız.
- **GTM:** Preview'da tüm olaylar GA4 DebugView'a düşüyor; consent reddinde analitik ve reklam tag'leri tetiklenmiyor; HMS cross-domain oturumu kopmuyor.
- **Rezervasyon:** Widget'tan HMS'ye tarih, kişi, dil ve partner kodu doğru taşınıyor. Test rezervasyonu HMS'de, `purchase` olayı GA4'te görünüyor. Talep modu panelde `leads` kaydı oluşturuyor ve e-posta geliyor.
- **Panel:**
  - Title değişikliği → Yayınla → CI yeşil → canlı HTML güncellenmiş; IndexNow gönderilmiş.
  - Kayıt phpMyAdmin'de görünüyor.
  - 404 → panelde log → 301 oluşturuldu → çalışıyor.
  - GSC senkronu `gsc_metrics` tablosunu dolduruyor.
  - 2FA zorunlu.
  - ZAP baseline ve sqlmap temiz.
  - Yedekten geri yükleme provası başarılı.
- **GEO:** `/llms.txt` ve dil sürümleri erişilebilir. Lansman öncesi ve sonrası 4, 8 ve 12. haftalarda 40 sorguluk AI görünürlük ölçümü yapılır ve trend panelde izlenir.

---

## 17. Riskler ve Önlemler
| Risk | Önlem |
|---|---|
| Göçte sıralama kaybı | TR URL'leri birebir korunur; 301 haritası %100 test edilir; meta ve içerik eşdeğer veya daha güçlü olur; 14 günlük yoğun izleme; rollback hazır |
| Düşük kaliteli çeviriler | Native revizyon olmadan index yok; dalgalı yayın; glossary |
| HMS IBE gecikmesi | BookingPanel talep moduyla çalışır; WhatsApp ve telefon akışı korunur |
| Paylaşımlı hosting kısıtları (SSH, cron, Imagick) | Faz 0'da gereksinim kontrolü; FTPS ve GitHub Actions ile görsel işleme yedek yolu; gerekirse aynı firmada VPS veya üst paket |
| Bot korumasının crawler'ları engellemesi | Imunify ve Cloudflare'de verified bot ve AI crawler izinleri; log analizi |
| Çin'de Google kaynaklarının engellenmesi | zh sayfaları Google bağımlılığı olmadan çalışır |
| Panel güvenliği | Web kökü dışında kod, 2FA, IP ve Access, WAF, audit log, düzenli testler |
| İçerik sürekliliği | Panel rolleri, aylık içerik takvimi ve hatırlatıcılar |

---

## 18. Otelden ve Hosting'den Temin Edilecekler
1. **HMS:** IBE erişimi, deeplink parametreleri, CNAME imkânı, purchase/dönüşüm entegrasyonu, channel manager ve Google Hotel bağlantı ortağı bilgisi.
2. **Erişimler:** WP admin, hosting (cPanel, SSH/FTP, phpMyAdmin, cron), domain DNS, GTM, GA4, Search Console, Google Business Profile, Booking ve Expedia extranet (içerik tutarlılığı için).
3. **Marka varlıkları:** Logo vektörü (yoksa mevcut PNG'den yeniden çizim), tam çözünürlüklü fotoğraflar, yeni çekim onayı ve tarihi.
4. **Operasyonel bilgiler:**
   - Konaklama: check-in/out saatleri, fiyat aralığı, iptal ve çocuk politikaları, otopark, erişilebilirlik, konuşulan diller.
   - Hizmetler: helal ve aile seçenekleri, sağlık turizmi kapsamında gerçekten sunulan hizmetler.
   - Resmi bilgiler: belge numaraları.
5. **Çeviri revizörleri:** Her dil için ana dil konuşucusu (ajans veya freelance).
6. **KVKK:** Veri sorumlusu bilgileri ve mevcut aydınlatma metinleri.

## 19. İlk Uygulama Sprinti (onay sonrası hemen başlanacaklar)
1. `C:\Users\yildi\Desktop\theboldhotel-web\` klasöründe yeni repo, monorepo iskeleti (`frontend/`, `backend/`, `ops/`, `docs/`, `legacy/`), Docker dev ortamı (MySQL + phpMyAdmin + PHP).
2. `backend/migrations/0001_init.sql` (§11.3 şeması) ve seed verisi (mevcut otel gerçekleri, 3 oda, SSS, yakın yerler).
3. Astro iskeleti: tokenlar, Base layout (meta, OG, hreflang, JSON-LD), TR + EN rotaları, anasayfa ve 3 oda şablonu (seed JSON ile).
4. `scripts/crawl-legacy.ts` ve `migrate-images.ts` ilk sürümleri; mirror'daki görsellerle `images.csv` taslağı.
5. `llms.txt` üretici, `check-seo` ve `check-hreflang` CI kontrolleri.
6. Panel v0: giriş + 2FA, settings ve sayfa/oda düzenleme, export API.
