# "İstanbul'da nereye?" akışı ve Blog'a Three.js geçişi — plan ve yapılandırma

Amaç: bölümün **iskeleti bozulmadan** (üç koleksiyon, mozaik, DOM içeriği) kaydırma boyunca akıcı bir sahne duygusu vermek: karolar ekrana yaklaşıp yerine oturur, sonra uzaklaşır; bölüm bitince yumuşak, ışıklı bir sisle **Blog** alanına geçilir ve Blog kartları animasyonla belirir. Gerçek fotoğraf ve videolar geldiğinde yalnızca veri eklenir, kod değişmez.

## 1. İlkeler
- **İçerik DOM'da kalır** (SEO, erişilebilirlik, JS'siz görünürlük). Three.js yalnızca **atmosfer ve geçiş** katmanıdır; `aria-hidden`, `pointer-events: none`.
- **Tembel yükleme:** `three` ayrı parça (dynamic import). Bölüm ekrana 600 px kala ve tarayıcı boştayken yüklenir; LCP/TBT etkilenmez.
- **Kademeli bozunma:** `prefers-reduced-motion`, `saveData`, WebGL yok, düşük güç/zayıf cihaz → Three.js hiç yüklenmez; CSS kaydırma animasyonları (veya hiçbiri) çalışır, içerik her durumda görünür.
- **Bütçe:** three parçası yalnızca kullanılan sınıflarla (WebGLRenderer, Scene, OrthographicCamera, Mesh, PlaneGeometry, ShaderMaterial, Vector2/3/Color) ≈ 150–180 KB gzip; DPR ≤ 1.5; görünür değilken çizim döngüsü durur; tek tam ekran dörtgen + tek fragment shader.

## 2. Mimari: 3B akış + DOM içerik
| Katman | Teknoloji | Ne yapar |
|---|---|---|
| İçerik | DOM (Landmarks.astro) | Mozaik düzeni, metin, bağlantı, erişilebilirlik. Düzenin tek doğru kaynağı. |
| 3B akış | **Three.js** (`city-transition.gl.ts`) | Her karo için bir WebGL düzlemi; düzlem, karonun DOM konumunu her karede izler. Kaydırdıkça kameraya **yaklaşır** (derinlikte −300 → 0, hafif eğim), ortada net durur, çıkarken **uzaklaşıp solar**. Yuvarlatılmış köşe shader maskesiyle CSS ile birebir. |
| Doku | Tuval (canvas) → `CanvasTexture` | Önce illüstrasyon (SVG, CSS değişkenleri çözülerek rasterlenir); karoda **fotoğraf** (`media`) varsa üstüne "cover" çizilir; **video** varsa kare her 3. karede tuvale aktarılır. |
| Blog | DOM + CSS | Bölüm ekranın alt %18'ine girince `data-seen`; kartlar sisten değil, **blur + yukarı kayma** ile kademeli belirir. |
| Yedek | CSS `animation-timeline: view()` ya da JS | Three.js çalışmazsa karolar aynı yaklaşıp uzaklaşma hareketini DOM üzerinde yapar. |

Not: Önceki sürümdeki "ışıklı sis" katmanı kaldırıldı; geçiş artık yalnızca karoların kendi derinlik hareketi ve Blog'un yumuşak belirmesidir.

## 3. Kamera ve hareket
- `PerspectiveCamera(FOV 40)`; kamera z'si, z=0 düzleminde 1 birim = 1 CSS pikseli olacak şekilde hesaplanır (düzlemler DOM karoyla piksel hizalı).
- İlerleme `v = (vh − top) / (vh + height)`; `k = smoothstep(0, 0.3, v)` yaklaşma, `e = smoothstep(0.72, 1, v)` uzaklaşma. Opaklık `k·(1 − 0.8e)`.
- Çizim yalnızca bölüm görünürken; ardışık yavaş karelerde çözünürlük ölçeği düşer.

## 4. Kademeli bozunma
Hareketi azalt → 3B akış hiç yüklenmez, karolar yerinde ve düz görünür. Veri tasarrufu, dar ekran (< 480 px), düşük bellek, WebGL yok → Three.js yüklenmez (CSS/JS yedeği). `?fx=1` koşulları yok sayar (tanılama); konsolda `[city-fx]` satırı nedenini yazar.

## 5. Gerçek foto/video şartnamesi
| Alan | Şart |
|---|---|
| Fotoğraf | `media-source/` altına; en az 3200 px uzun kenar; sRGB; 3:2 (yatay); mozaik kırpması için konu orta üçte birde; `media.json` kaydı (`folder: city/…`), `media` kimliği `site.json → landmarks[].media`. |
| Video | 4–8 sn sessiz, **döngü**; 1080p H.264 (≤ 2.5 MB) + WebM (VP9, ≤ 1.8 MB); 24–30 fps; ilk kare = poster (JPEG, `poster`); hareket yavaş (tutuşturulmuş çekim/dolly). |
| Haklar | Yazılı kullanım izni; üçüncü taraf stok için lisans kaydı `media.json → license`. |
| Konumlar | Yakın çevre ve ikonlar için gerçek çekim; çizimler yedek olarak kalır. |

## 6. Yapılandırma noktaları
- `src/motion/city-transition.ts` — başlatıcı ve kademeli bozunma kararları (hafif, ana pakette).
- `src/motion/city-transition.gl.ts` — Three.js 3B akışı (yalnızca dinamik import ile).
- `components/Landmarks.astro` — karo medya kancası, `lm-fly` animasyonu, geçiş bandı.
- `templates/Home.astro` — Blog bölümüne `data-city-seen` kancası.
- Ayar: `CITY_FX = { dprMax: 1.5, minViewport: 720, band: '48vh' }` (city-transition.ts).

## 7. Doğrulama
`npm run build` (SEO/erişilebilirlik kapıları) · reduced-motion ve JS kapalıyken tüm içerik görünür · Lighthouse mobil: three parçası ilk yükte indirilmemeli (Ağ sekmesi) · 375/768/1280/1920 görsel kontrol.
