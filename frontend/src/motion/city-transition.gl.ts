// "İstanbul'da nereye?" 3B akışı (Three.js): mozaik karoları WebGL düzlemleri olarak çizilir; kaydırdıkça kameraya yaklaşıp yerine oturur,
// çıkarken derinliğe çekilip solar. İçerik (metin, bağlantı, düzen) DOM'da kalır: düzlemler karoların DOM konumunu her karede izler.
// Doku kaynağı: karoda fotoğraf (`.lm__media`) varsa fotoğraf, video varsa video karesi, yoksa illüstrasyonun (SVG) rasterlenmiş hâli.
// Yalnızca dinamik import ile yüklenir; kurallar: docs/mimari.md, Tasarım sistemi
import { WebGLRenderer, Scene, PerspectiveCamera, Mesh, PlaneGeometry, ShaderMaterial, CanvasTexture, LinearFilter, Vector3, Color } from 'three';

const VERT = /* glsl */ `
varying vec2 vUv;
void main() { vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0); }`;
const FRAG = /* glsl */ `
precision highp float;
varying vec2 vUv;
uniform sampler2D u_map; uniform float u_a; uniform vec2 u_size; uniform float u_r; uniform vec3 u_tint; uniform float u_boost;
void main() {
  vec2 p = (vUv - 0.5) * u_size;
  vec2 q = abs(p) - (u_size * 0.5 - vec2(u_r));
  float d = length(max(q, 0.0)) + min(max(q.x, q.y), 0.0) - u_r;       // yuvarlatılmış dikdörtgen maskesi (CSS --r-card ile aynı)
  float m = 1.0 - smoothstep(-1.0, 1.0, d);
  vec4 c = texture2D(u_map, vUv);
  // Başlık okunurluğu için üstten mermer yeşili örtü: fotoğrafla aynı düzlemde çizilir (DOM katmanı değil), bu yüzden kenarları fotoğrafla birebir örtüşür
  float t = 1.0 - vUv.y;                                              // 0: üst kenar · 1: alt kenar
  float tint = t < 0.30 ? mix(0.92, 0.80, t / 0.30) : mix(0.80, 0.0, clamp((t - 0.30) / 0.36, 0.0, 1.0));
  if (u_boost > 0.5) tint = t < 0.42 ? mix(0.96, 0.90, t / 0.42) : mix(0.90, 0.0, clamp((t - 0.42) / 0.46, 0.0, 1.0));   // güçlü örtü (data-scrim=strong)
  vec3 rgb = mix(c.rgb, u_tint, tint);
  gl_FragColor = vec4(rgb, u_a * m * c.a);
}`;

interface Item { el: HTMLElement; mesh: Mesh; mat: ShaderMaterial; tex: CanvasTexture | null; cv: HTMLCanvasElement; video: HTMLVideoElement | null; w: number; h: number; }

/** 4 noktalık eşleme (src → dst) için homografi parametreleri h0..h7 (Gauss yok etme). DOM karoyu düzlemin izdüşümüne birebir oturtmak için. */
function homography(src: number[][], dst: number[][]): number[] {
  const A: number[][] = [];
  for (let i = 0; i < 4; i++) {
    const [x, y] = src[i], [u, v] = dst[i];
    A.push([x, y, 1, 0, 0, 0, -u * x, -u * y, u]);
    A.push([0, 0, 0, x, y, 1, -v * x, -v * y, v]);
  }
  for (let c = 0; c < 8; c++) {
    let p = c; for (let r = c + 1; r < 8; r++) if (Math.abs(A[r][c]) > Math.abs(A[p][c])) p = r;
    [A[c], A[p]] = [A[p], A[c]];
    const d = A[c][c] || 1e-9;
    for (let j = c; j < 9; j++) A[c][j] /= d;
    for (let r = 0; r < 8; r++) if (r !== c) { const f = A[r][c]; if (f) for (let j = c; j < 9; j++) A[r][j] -= f * A[c][j]; }
  }
  return A.map((row) => row[8]);
}

const smooth = (a: number, b: number, x: number) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };

/** SVG illüstrasyonu (CSS değişkenleri çözülerek) tuvale çizer. */
async function drawArt(tile: HTMLElement, ctx: CanvasRenderingContext2D, w: number, h: number): Promise<void> {
  const svg = tile.querySelector('svg.lm-art');
  if (!svg) return;
  const cs = getComputedStyle(tile);
  let s = new XMLSerializer().serializeToString(svg);
  for (const v of ['--a-sky0', '--a-sky1', '--a-fg', '--a-gold']) s = s.split(`var(${v})`).join(cs.getPropertyValue(v).trim() || '#888');
  s = s.replace(/<rect[^>]*var\(--grain\)[^>]*\/>/g, '');                       // film tanesi dokusu 3B'de kullanılmaz
  s = s.replace('class="fg"', `fill="${cs.getPropertyValue('--a-fg').trim() || '#fff'}" fill-opacity="0.94"`);
  s = s.replace('<svg ', `<svg width="${w}" height="${h}" `);
  const img = new Image();
  img.decoding = 'async';
  img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(s);
  await img.decode();
  ctx.drawImage(img, 0, 0, w, h);
}

/** Fotoğraf/video karesini "cover" mantığıyla tuvale çizer. */
function drawCover(ctx: CanvasRenderingContext2D, src: CanvasImageSource, sw: number, sh: number, w: number, h: number): void {
  if (!sw || !sh) return;
  const k = Math.max(w / sw, h / sh);
  const dw = sw * k, dh = sh * k;
  ctx.drawImage(src, (w - dw) / 2, (h - dh) / 2, dw, dh);
}

export async function mountCityFlight(canvas: HTMLCanvasElement, tiles: HTMLElement[], blog: HTMLElement | null, dprMax: number): Promise<void> {
  const renderer = new WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'low-power' });
  renderer.setClearColor(0x000000, 0);
  const scene = new Scene();
  const FOV = 40;
  const camera = new PerspectiveCamera(FOV, 1, 10, 4000);
  let vw = innerWidth, vh = innerHeight, scale = Math.min(devicePixelRatio || 1, dprMax);
  const resize = () => {
    // Koordinat uzayı = tuvalin gerçek CSS boyutu (kaydırma çubuğu hariç yerleşim görünümü); DOM kutularla aynı ölçek
    vw = canvas.clientWidth || innerWidth; vh = canvas.clientHeight || innerHeight;
    renderer.setPixelRatio(scale);
    renderer.setSize(vw, vh, false);
    camera.aspect = vw / vh;
    camera.position.z = vh / 2 / Math.tan((FOV * Math.PI) / 360);          // z=0 düzleminde 1 birim = 1 CSS pikseli
    camera.updateProjectionMatrix();
    camera.updateMatrixWorld();
  };
  resize();
  addEventListener('resize', resize);

  const css = getComputedStyle(document.documentElement);
  const tint = (() => { try { const c = new Color(css.getPropertyValue('--marble').trim() || '#1e3530'); return [c.r, c.g, c.b]; } catch { return [0.12, 0.21, 0.19]; } })();
  const radius = parseFloat(getComputedStyle(tiles[0]).borderTopLeftRadius) || 24;   // CSS köşe yarıçapıyla aynı
  const geo = new PlaneGeometry(1, 1);
  const items: Item[] = [];
  for (const el of tiles) {
    const r = el.getBoundingClientRect();
    const w = Math.max(64, Math.min(1024, Math.round(r.width * 1.25))), h = Math.max(64, Math.min(1024, Math.round(r.height * 1.25)));
    const cv = document.createElement('canvas'); cv.width = w; cv.height = h;
    const mat = new ShaderMaterial({
      vertexShader: VERT, fragmentShader: FRAG, transparent: true, depthWrite: false,
      uniforms: { u_map: { value: null }, u_a: { value: 0 }, u_size: { value: [r.width, r.height] }, u_r: { value: radius }, u_tint: { value: tint }, u_boost: { value: el.dataset.scrim === 'strong' ? 1 : 0 } },
    });
    const mesh = new Mesh(geo, mat); mesh.visible = false; scene.add(mesh);
    items.push({ el, mesh, mat, tex: null, cv, video: null, w, h });
  }

  // Dokular yalnızca ekrana yaklaşan karolar için hazırlanır: onlarca karoyu aynı anda çizmek ve fotoğraflarını indirmek sayfayı donduruyordu.
  // Önce illüstrasyon (hızlı), ardından fotoğraf; aynı anda en çok 3 karo işlenir.
  let dirty = true;
  const loadPhoto = async (it: Item) => {
    const ph = it.el.querySelector<HTMLImageElement>('.lm__media img, img.lm__media');
    if (!ph) return;
    ph.loading = 'eager';
    for (let attempt = 0; attempt < 2; attempt++) {
      try {
        await ph.decode();
        drawCover(it.cv.getContext('2d')!, ph, ph.naturalWidth, ph.naturalHeight, it.w, it.h);
        if (it.tex) it.tex.needsUpdate = true;
        dirty = true;
        return;
      } catch { await new Promise((r) => setTimeout(r, 1500)); }
    }
  };
  const prepare = async (it: Item) => {
    const ctx = it.cv.getContext('2d')!;
    try { await drawArt(it.el, ctx, it.w, it.h); } catch { ctx.fillStyle = '#1e3530'; ctx.fillRect(0, 0, it.w, it.h); }
    it.video = it.el.querySelector<HTMLVideoElement>('video.lm__video');
    const tex = new CanvasTexture(it.cv); tex.minFilter = LinearFilter; tex.generateMipmaps = false;
    it.tex = tex; it.mat.uniforms.u_map.value = tex;
    it.el.classList.add('is-gl-ready');
    dirty = true;
    await loadPhoto(it);
  };
  const queue: Item[] = [];
  let busy = 0;
  const pump = () => {
    while (busy < 3 && queue.length) {
      busy++;
      void prepare(queue.shift()!).finally(() => { busy--; pump(); });
    }
  };
  const near = new IntersectionObserver((entries) => {
    for (const en of entries) {
      if (!en.isIntersecting) continue;
      near.unobserve(en.target);
      const it = items.find((x) => x.el === en.target);
      if (it) queue.push(it);
    }
    pump();
  }, { rootMargin: '700px 0px' });
  items.forEach((it) => near.observe(it.el));

  // DOM çizimleri gizlenir (düzlemler yerini alır); CSS yedek animasyonu kapanır
  document.documentElement.classList.add('is-city-gl');
  canvas.style.visibility = 'visible';

  // Blog: yumuşak geçişle belirir (kartlar kademeli); bölüm ekranın alt %18'ine girince tetiklenir
  if (blog) {
    if (blog.getBoundingClientRect().top < innerHeight * 0.85) blog.setAttribute('data-seen', '');
    else {
      const bio = new IntersectionObserver(([e]) => { if (e.isIntersecting) { blog.setAttribute('data-seen', ''); bio.disconnect(); } }, { rootMargin: '0px 0px -18% 0px' });
      bio.observe(blog);
    }
  }

  let raf = 0, last = performance.now(), frames = 0, slow = 0, vtick = 0, lastY = -1, lastW = 0, lastH = 0;
  const frame = (now: number) => {
    raf = requestAnimationFrame(frame);
    const dt = now - last; last = now; frames++; if (dt > 24) slow++;
    if (frames === 40) { if (slow > 24 && scale > 0.7) { scale *= 0.85; resize(); } frames = 0; slow = 0; }
    vtick++;
    // Kaydırma/yeniden boyutlama yoksa ve video oynamıyorsa işi atla (pil ve CPU tasarrufu)
    const hasVideo = items.some((it) => it.video && !it.video.paused);
    if (!dirty && scrollY === lastY && vw === lastW && vh === lastH && !hasVideo) return;
    dirty = false; lastY = scrollY; lastW = vw; lastH = vh;
    // 1) DOM dönüşümleri sıfırlanır, 2) özgün (dönüşümsüz) kutular okunur, 3) düzlem hesaplanır ve DOM karo aynı izdüşüme matrix3d ile oturtulur
    // (başlık, degrade ve köşeler düzlemle birebir hareket eder; boyut/boşluk uyumsuzluğu olmaz)
    for (const it of items) it.el.style.transform = 'none';
    const rects = items.map((it) => it.el.getBoundingClientRect());
    const corner = new Vector3();
    items.forEach((it, i) => {
      const r = rects[i];
      const on = r.bottom > -120 && r.top < vh + 120;
      it.mesh.visible = on && !!it.tex;
      if (!on || !it.tex) { it.el.style.transform = ''; it.el.style.opacity = ''; return; }
      const v = (vh - r.top) / (vh + r.height);              // 0: alttan girer · 1: üstten çıkar
      const k = smooth(0, 0.3, v), e = smooth(0.72, 1, v);
      const cx = r.left + r.width / 2 - vw / 2, cy = vh / 2 - (r.top + r.height / 2);
      it.mesh.position.set(cx, cy + (1 - k) * -vh * 0.07 + e * vh * 0.05, -300 * (1 - k) - 220 * e);
      it.mesh.scale.set(r.width, r.height, 1);
      it.mesh.rotation.set((1 - k) * 0.18 - e * 0.1, (cx / vw) * -0.5 * ((1 - k) + e), 0);
      it.mesh.updateMatrixWorld();
      const alpha = Math.max(0, k * (1 - 0.8 * e));
      it.mat.uniforms.u_a.value = alpha;
      it.mat.uniforms.u_size.value = [r.width, r.height];
      // Düzlemin dört köşesinin ekran izdüşümü → DOM karonun yerel koordinatlarına (sol-üst orijinli) göre
      const dst: number[][] = [];
      for (const [px, py] of [[-0.5, 0.5], [0.5, 0.5], [0.5, -0.5], [-0.5, -0.5]]) {
        corner.set(px, py, 0).applyMatrix4(it.mesh.matrixWorld).project(camera);
        dst.push([(corner.x + 1) / 2 * vw - r.left, (1 - corner.y) / 2 * vh - r.top]);
      }
      const h = homography([[0, 0], [r.width, 0], [r.width, r.height], [0, r.height]], dst);
      it.el.style.transformOrigin = '0 0';
      it.el.style.transform = `matrix3d(${h[0]},${h[3]},0,${h[6]},${h[1]},${h[4]},0,${h[7]},0,0,1,0,${h[2]},${h[5]},0,1)`;
      it.el.style.opacity = String(alpha);
      if (it.video && it.video.readyState >= 2 && vtick % 3 === 0) {
        const ctx = it.cv.getContext('2d')!; drawCover(ctx, it.video, it.video.videoWidth, it.video.videoHeight, it.w, it.h);
        if (it.tex) it.tex.needsUpdate = true;
      }
    });
    renderer.render(scene, camera);
  };
  const section = tiles[0]?.closest('section') ?? canvas.parentElement!;
  const io = new IntersectionObserver(([en]) => {
    canvas.style.visibility = en.isIntersecting ? 'visible' : 'hidden';
    if (en.isIntersecting && !raf) { last = performance.now(); raf = requestAnimationFrame(frame); }
    if (!en.isIntersecting && raf) { cancelAnimationFrame(raf); raf = 0; }
  }, { rootMargin: '120px 0px' });
  io.observe(section);

  const fail = () => {
    cancelAnimationFrame(raf); raf = 0; io.disconnect();
    canvas.style.visibility = 'hidden';
    document.documentElement.classList.remove('is-city-gl');
    items.forEach((it) => { it.el.style.transform = ''; it.el.style.opacity = ''; it.el.style.transformOrigin = ''; });
    blog?.setAttribute('data-seen', '');
  };
  canvas.addEventListener('webglcontextlost', (ev) => { ev.preventDefault(); fail(); });
  addEventListener('pagehide', () => { fail(); geo.dispose(); items.forEach((i) => { i.mat.dispose(); i.tex?.dispose(); }); renderer.dispose(); }, { once: true });
}
