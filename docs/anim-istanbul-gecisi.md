# "İstanbul'da nereye?" akışı ve Blog'a Three.js geçişi — plan ve yapılandırma

Amaç: bölümün **iskeleti bozulmadan** (üç koleksiyon, mozaik, DOM içeriği) kaydırma boyunca akıcı bir sahne duygusu vermek: karolar ekrana yaklaşıp yerine oturur, sonra uzaklaşır; bölüm bitince yumuşak, ışıklı bir sisle **Blog** alanına geçilir ve Blog kartları animasyonla belirir. Gerçek fotoğraf ve videolar geldiğinde yalnızca veri eklenir, kod değişmez.

## 1. İlkeler
- **İçerik DOM'da kalır** (SEO, erişilebilirlik, JS'siz görünürlük). Three.js yalnızca **atmosfer ve geçiş** katmanıdır; `aria-hidden`, `pointer-events: none`.
- **Tembel yükleme:** `three` ayrı parça (dynamic import). Bölüm ekrana 600 px kala ve tarayıcı boştayken yüklenir; LCP/TBT etkilenmez.
- **Kademeli bozunma:** `prefers-reduced-motion`, `saveData`, WebGL yok, düşük güç/zayıf cihaz → Three.js hiç yüklenmez; CSS kaydırma animasyonları (veya hiçbiri) çalışır, içerik her durumda görünür.
- **Bütçe:** three parçası yalnızca kullanılan sınıflarla (WebGLRenderer, Scene, OrthographicCamera, Mesh, PlaneGeometry, ShaderMaterial, Vector2/3/Color) ≈ 150–180 KB gzip; DPR ≤ 1.5; görünür değilken çizim döngüsü durur; tek tam ekran dörtgen + tek fragment shader.

## 2. Üç katman
| Katman | Teknoloji | Ne yapar |
|---|---|---|
| Karolar: yaklaş–uzaklaş | Saf CSS (`animation-timeline: view()`) + `perspective` | Her karo görünüme girerken derinlikten (translateZ −) yaklaşır, ortada net durur, çıkarken hafifçe uzaklaşır ve solar. JS yok. |
| Medya | `<img>` / `<video muted loop playsinline>` | Karoda gerçek fotoğraf (`media`) veya video (`video`) varsa çizimin üstüne gelir; yoksa çizim kalır. Video yalnızca görünürken oynar (IntersectionObserver), `preload="none"`. |
| Geçiş sisi | **Three.js** (tek shader) | Bölüm sonu ile Blog başı arasındaki `data-city-transition` bandında ışıklı sis (fbm gürültü + altın parıltı). Yoğunluk `sin(π·p)` ile artıp söner; `p` = bandın görünüm içindeki ilerlemesi. `p > 0.45` olunca Blog `data-seen` alır ve kartlar kademeli belirir. |

## 3. Geçiş shader'ı (özet)
- Girdi: `u_p` (0–1 kaydırma ilerlemesi), `u_t` (süre), `u_res`, `u_low` / `u_mid` / `u_gold` (CSS özel özelliklerinden okunan renkler: `--surface-low`, `--surface`, `--gold`).
- Çıktı: yarı saydam sis. Renk, üst bölümün zemininden Blog zeminine kayar; kenarda ince altın parıltı şeridi.
- Fare/dokunma yok; yalnızca kaydırma ve zaman. 60 fps hedefi; kare süresi > 24 ms olursa çözünürlük ölçeği kademeli düşer.

## 4. Blog'un belirmesi
`html.is-city-gl` varken `.grid-cards > *` başlangıçta `opacity 0; translateY(28px); blur(6px)`; `[data-seen]` gelince 80 ms aralıklı kademeli açılır. Three.js çalışmıyorsa sınıf hiç eklenmez, mevcut CSS belirme animasyonu devreye girer.

## 5. Gerçek foto/video şartnamesi
| Alan | Şart |
|---|---|
| Fotoğraf | `media-source/` altına; en az 3200 px uzun kenar; sRGB; 3:2 (yatay); mozaik kırpması için konu orta üçte birde; `media.json` kaydı (`folder: city/…`), `media` kimliği `site.json → landmarks[].media`. |
| Video | 4–8 sn sessiz, **döngü**; 1080p H.264 (≤ 2.5 MB) + WebM (VP9, ≤ 1.8 MB); 24–30 fps; ilk kare = poster (JPEG, `poster`); hareket yavaş (tutuşturulmuş çekim/dolly). |
| Haklar | Yazılı kullanım izni; üçüncü taraf stok için lisans kaydı `media.json → license`. |
| Konumlar | Yakın çevre ve ikonlar için gerçek çekim; çizimler yedek olarak kalır. |

## 6. Yapılandırma noktaları
- `src/motion/city-transition.ts` — başlatıcı ve kademeli bozunma kararları (hafif, ana pakette).
- `src/motion/city-transition.gl.ts` — Three.js sahnesi (yalnızca dinamik import ile).
- `components/Landmarks.astro` — karo medya kancası, `lm-fly` animasyonu, geçiş bandı.
- `templates/Home.astro` — Blog bölümüne `data-city-seen` kancası.
- Ayar: `CITY_FX = { dprMax: 1.5, minViewport: 720, band: '48vh' }` (city-transition.ts).

## 7. Doğrulama
`npm run build` (SEO/erişilebilirlik kapıları) · reduced-motion ve JS kapalıyken tüm içerik görünür · Lighthouse mobil: three parçası ilk yükte indirilmemeli (Ağ sekmesi) · 375/768/1280/1920 görsel kontrol.
