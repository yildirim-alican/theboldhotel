// Dünya haritasından The Bold Hotel'e sinematik yaklaşma (Three.js). Yalnızca dinamik import ile yüklenir (motion/world-dolly.ts).
// Sahne: (1) fotoğraflı dünya haritası, (2) Türkiye, (3) İstanbul fotoğrafı (tam kare), (4) otelin çevresi: OpenStreetMap verisinden (src/data/map-geo.json)
// üretilmiş 3B bina ve yol dokusu; otel altın bir ışık sütunuyla işaretlenir.
// Kamera hareketi: dolly zoom (Vertigo) — kamera hedefe yaklaşırken görüş açısı genişler ve daralır (38° → 68° → 40°), perspektif gerilir.
// Dünya düzlemi XY'de yatar (1 birim = harita SVG'sinin 1 birimi); şehir grubu İstanbul noktasına, 1 m = 0.012 birim ölçeğiyle oturur.
import {
  WebGLRenderer, Scene, PerspectiveCamera, Mesh, PlaneGeometry, MeshBasicMaterial, MeshLambertMaterial, CanvasTexture, TextureLoader, SRGBColorSpace,
  Shape, ExtrudeGeometry, AmbientLight, DirectionalLight, Group, Color, Vector3, CylinderGeometry, AdditiveBlending, RingGeometry, CircleGeometry, Float32BufferAttribute,
} from 'three';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import world from '../data/world.json';
import geo from '../data/map-geo.json';

export interface DollyOptions {
  stage: HTMLElement;
  photoUrl: string;
  grid: { x: number; y: number; href: string }[];   // sayfadaki haritada o an görünen fotoğraflar (hücre sol-üst köşesi, birim)
  onCaption: (stage: number) => void;
  onDone: () => void;
  instant?: boolean;                                   // hareketi azalt: animasyonsuz, son kare
  dprMax?: number;
}

const S = 0.012;                                       // 1 m = 0.012 birim
const T_TOTAL = 10.5;                                  // saniye
const css = (v: string) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();
const smooth = (a: number, b: number, x: number) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };
const ease = (t: number) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const hash = (i: number) => { const x = Math.sin(i * 127.1 + 311.7) * 43758.5453; return x - Math.floor(x); };
const img = (src: string) => new Promise<HTMLImageElement | null>((res) => { const i = new Image(); i.onload = () => res(i); i.onerror = () => res(null); i.src = src; });
const nums = (d: string) => (d.match(/-?\d+\.?\d*/g) ?? []).map(Number);

function worldTexture(grid: { img: HTMLImageElement; x: number; y: number }[]): CanvasTexture {
  const K = 2.4, cv = document.createElement('canvas');
  cv.width = Math.round(world.w * K); cv.height = Math.round(world.h * K);
  const c = cv.getContext('2d')!;
  c.scale(K, K);
  c.fillStyle = css('--ink'); c.fillRect(0, 0, world.w, world.h);
  const land = new Path2D(world.land);
  c.fillStyle = css('--marble'); c.fill(land);
  c.save(); c.clip(land);
  for (const g of grid) {
    // Sayfadaki haritayla aynı: hücreye "cover" oturan fotoğraf
    const r = Math.max(world.cw / g.img.width, world.ch / g.img.height), w = g.img.width * r, h = g.img.height * r;
    c.drawImage(g.img, g.x + (world.cw - w) / 2, g.y + (world.ch - h) / 2, w + 0.6, h + 0.6);
  }
  c.fillStyle = 'rgba(8, 20, 17, 0.38)'; c.fillRect(0, 0, world.w, world.h);   // sinematik karartma
  c.restore();
  c.lineJoin = 'round';
  c.strokeStyle = css('--gold-bright'); c.globalAlpha = 0.38; c.lineWidth = 0.6; c.stroke(new Path2D(world.borders)); c.globalAlpha = 1;
  const tr = new Path2D(world.turkey);
  c.globalAlpha = 0.5; c.fillStyle = css('--gold'); c.fill(tr); c.globalAlpha = 1;
  c.strokeStyle = css('--gold-bright'); c.lineWidth = 1.3; c.stroke(tr);
  const t = new CanvasTexture(cv); t.colorSpace = SRGBColorSpace; t.anisotropy = 8;
  return t;
}

// Şehir zemini: yollar ve raylar (kanvas dokusu). Bölge metre cinsinden [X0, Y0, WW, HH]
const REG = { X0: -1700, Y0: -900, WW: 3500, HH: 2400, PX: 0.9 };
function groundTexture(): CanvasTexture {
  const cv = document.createElement('canvas');
  cv.width = Math.round(REG.WW * REG.PX); cv.height = Math.round(REG.HH * REG.PX);
  const c = cv.getContext('2d')!;
  c.scale(REG.PX, REG.PX); c.translate(-REG.X0, -REG.Y0);
  c.fillStyle = '#16231f'; c.fillRect(REG.X0, REG.Y0, REG.WW, REG.HH);
  c.lineCap = 'round'; c.lineJoin = 'round';
  const w: Record<string, [number, string]> = { minor: [4, 'rgba(255,255,255,0.11)'], mid: [7, 'rgba(255,255,255,0.2)'], major: [11, 'rgba(221,189,108,0.42)'] };
  for (const k of ['minor', 'mid', 'major']) {
    c.lineWidth = w[k][0]; c.strokeStyle = w[k][1];
    for (const r of geo.roads as { c: string; d: string }[]) if (r.c === k) c.stroke(new Path2D(r.d));
  }
  c.setLineDash([14, 10]); c.lineWidth = 3; c.strokeStyle = 'rgba(221,189,108,0.6)';
  for (const r of geo.rail as { d: string }[]) c.stroke(new Path2D(r.d));
  const t = new CanvasTexture(cv); t.colorSpace = SRGBColorSpace; t.anisotropy = 8;
  return t;
}

function extrude(d: string, height: number): ExtrudeGeometry | null {
  const n = nums(d);
  if (n.length < 6) return null;
  const sh = new Shape();
  for (let i = 0; i < n.length - 1; i += 2) (i ? sh.lineTo : sh.moveTo).call(sh, n[i] * S, -n[i + 1] * S);
  try { return new ExtrudeGeometry(sh, { depth: height, bevelEnabled: false }); } catch { return null; }
}

function buildCity(): { group: Group; mats: (MeshBasicMaterial | MeshLambertMaterial)[]; ring: Mesh; geos: { dispose(): void }[] } {
  const group = new Group();
  const geos: { dispose(): void }[] = [];
  const mats: (MeshBasicMaterial | MeshLambertMaterial)[] = [];
  const tex = groundTexture();
  const gGeo = new PlaneGeometry(REG.WW * S, REG.HH * S);
  const gMat = new MeshBasicMaterial({ map: tex, transparent: true, opacity: 0, toneMapped: false });
  const ground = new Mesh(gGeo, gMat);
  ground.position.set((REG.X0 + REG.WW / 2) * S, -(REG.Y0 + REG.HH / 2) * S, 0);
  group.add(ground); geos.push(gGeo, tex); mats.push(gMat);

  // Binalar: tek birleşik geometri (900 ayrı mesh yerine tek çizim); yükseklik yaklaşık ve abartılıdır (görsel amaçlı)
  const parts: ExtrudeGeometry[] = [];
  (geo.buildings as string[]).forEach((d, i) => {
    const h = (9 + hash(i) * 34) * S * 1.9;
    const g = extrude(d, h);
    if (!g) return;
    const shade = 0.42 + (h / (45 * S * 1.9)) * 0.38;
    const col = new Float32Array(g.attributes.position.count * 3);
    for (let k = 0; k < col.length; k += 3) { col[k] = shade * 0.86; col[k + 1] = shade * 0.92; col[k + 2] = shade * 0.88; }
    g.setAttribute('color', new Float32BufferAttribute(col, 3));
    parts.push(g);
  });
  if (parts.length) {
    const merged = mergeGeometries(parts, false)!;
    parts.forEach((p) => p.dispose());
    const m = new MeshLambertMaterial({ vertexColors: true, transparent: true, opacity: 0 });
    group.add(new Mesh(merged, m)); geos.push(merged); mats.push(m);
  }

  // Otel: altın bina, ışık sütunu ve yere vuran halka
  const hh = 62 * S * 1.9;
  const hg = extrude(geo.hotel, hh);
  if (hg) {
    const hm = new MeshLambertMaterial({ color: new Color(css('--gold-bright')), emissive: new Color(css('--gold')), emissiveIntensity: 0.55, transparent: true, opacity: 0 });
    group.add(new Mesh(hg, hm)); geos.push(hg); mats.push(hm);
  }
  const bGeo = new CylinderGeometry(0.1, 0.1, 8, 20, 1, true); bGeo.rotateX(Math.PI / 2);
  const bMat = new MeshBasicMaterial({ color: new Color(css('--gold-bright')), transparent: true, opacity: 0, blending: AdditiveBlending, depthWrite: false });
  bMat.userData.k = 0.5;
  const beam = new Mesh(bGeo, bMat); beam.position.z = hh + 4; group.add(beam); geos.push(bGeo); mats.push(bMat);
  const rGeo = new RingGeometry(0.55, 0.66, 48);
  const rMat = new MeshBasicMaterial({ color: new Color(css('--gold-bright')), transparent: true, opacity: 0, depthWrite: false });
  const ring = new Mesh(rGeo, rMat); ring.position.z = 0.06; group.add(ring); geos.push(rGeo); mats.push(rMat);

  // Yakındaki noktalar (metro, metrobüs, AVM'ler): küçük beyaz işaretler
  const pGeo = new CircleGeometry(0.16, 16);
  const pMat = new MeshBasicMaterial({ color: new Color('#ffffff'), transparent: true, opacity: 0 });
  for (const p of Object.values(geo.pois as Record<string, { x: number; y: number }>)) { const m = new Mesh(pGeo, pMat); m.position.set(p.x * S, -p.y * S, 0.07); group.add(m); }
  geos.push(pGeo); mats.push(pMat);
  return { group, mats, ring, geos };
}

export async function playDolly(o: DollyOptions) {
  const renderer = new WebGLRenderer({ antialias: true, alpha: false, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, o.dprMax ?? 2));
  o.stage.appendChild(renderer.domElement);
  const scene = new Scene();
  scene.background = new Color(css('--ink'));
  const camera = new PerspectiveCamera(38, 1, 0.08, 4000);
  scene.add(new AmbientLight(0xffffff, 0.9));
  const sun = new DirectionalLight(0xfff1d6, 1.6); sun.position.set(-1.2, 0.8, 2); scene.add(sun);

  // Varlıklar: haritadaki fotoğraflar ve İstanbul fotoğrafı (en çok 2.5 sn beklenir; gelmeyen fotoğraf atlanır)
  const loaded = await Promise.race([
    Promise.all(o.grid.map(async (g) => ({ x: g.x, y: g.y, img: await img(g.href) }))),
    new Promise<null>((r) => setTimeout(() => r(null), 2500)),
  ]);
  const gridOk = (loaded ?? []).filter((g): g is { x: number; y: number; img: HTMLImageElement } => !!g.img);
  const wTex = worldTexture(gridOk);
  const wGeo = new PlaneGeometry(world.w, world.h);
  const wMat = new MeshBasicMaterial({ map: wTex, transparent: true, toneMapped: false });
  scene.add(new Mesh(wGeo, wMat));

  const city = buildCity();
  const P = new Vector3(world.istanbul[0] - world.w / 2, -(world.istanbul[1] - world.h / 2), 0);
  city.group.position.copy(P).setZ(0.04);
  scene.add(city.group);

  let pTex: CanvasTexture | any = null;
  try { pTex = await new TextureLoader().loadAsync(o.photoUrl); pTex.colorSpace = SRGBColorSpace; } catch { pTex = null; }
  const pMat = new MeshBasicMaterial({ map: pTex ?? undefined, color: pTex ? 0xffffff : 0x000000, transparent: true, opacity: 0, depthTest: false, toneMapped: false });
  const pGeo = new PlaneGeometry(1, 1);
  const photo = new Mesh(pGeo, pMat); photo.renderOrder = 10; scene.add(photo);

  let W = 1, H = 1, d0 = 700;
  const resize = () => {
    W = o.stage.clientWidth || innerWidth; H = o.stage.clientHeight || innerHeight;
    renderer.setSize(W, H, false);
    camera.aspect = W / H;
    // Başlangıç mesafesi: bütün harita ekrana sığar (genişlik ya da yükseklik; hangisi sınırlayıcıysa)
    const t = Math.tan((38 * Math.PI) / 360);
    d0 = Math.max((world.h * 1.14) / (2 * t), (world.w * 1.06) / (2 * t * camera.aspect));
    camera.updateProjectionMatrix();
  };
  resize();
  const ro = new ResizeObserver(resize); ro.observe(o.stage);

  const D1 = 15;
  const dir0 = new Vector3(0, -0.22, 1).normalize();
  const tmp = new Vector3(), fwd = new Vector3(), tgt = new Vector3();
  let idle = 0;
  const frame = (u: number) => {
    const e = ease(u);
    // Hedef: dünya merkezinden İstanbul'a
    tgt.copy(P).multiplyScalar(smooth(0, 0.82, u));
    tgt.z = -1.5 * smooth(0.6, 1, u);                                            // otel kadrajda biraz yukarıda (kart altta kalır)
    const d = d0 * Math.pow(D1 / d0, e);
    const el = 0.62, yaw = 0.42 + idle * 0.12;                                   // son bakış: ~35° yükseklik, hafif yan açı
    const dir1 = new Vector3(Math.sin(yaw) * Math.cos(el), -Math.cos(yaw) * Math.cos(el), Math.sin(el));
    const k = smooth(0.34, 1, u);
    tmp.copy(dir0).lerp(dir1, k).normalize();
    camera.position.copy(tgt).addScaledVector(tmp, d);
    camera.up.set(0, 1, 0);
    camera.lookAt(tgt);
    // Dolly zoom: yaklaşırken görüş açısı açılır, sona doğru toparlanır
    camera.fov = 38 + 30 * Math.pow(Math.sin(Math.PI * Math.min(1, u * 1.04)), 1.5) + 4 * smooth(0.9, 1, u);
    camera.updateProjectionMatrix();

    wMat.opacity = 1 - smooth(0.58, 0.8, u);
    const pin = smooth(0.4, 0.52, u), pout = 1 - smooth(0.67, 0.8, u);
    pMat.opacity = Math.min(pin, pout) * 0.96;
    city.mats.forEach((m) => { m.opacity = smooth(0.7, 0.88, u) * (m.userData.k ?? 1); });
    // Fotoğraf: kameranın önünde, kareyi dolduran düzlem; hafif içeri itme
    const dist = d * 0.55;
    camera.getWorldDirection(fwd);
    photo.position.copy(camera.position).addScaledVector(fwd, dist);
    photo.quaternion.copy(camera.quaternion);
    const vh = 2 * dist * Math.tan((camera.fov * Math.PI) / 360), vw = vh * camera.aspect;
    const ph = pTex?.image ? pTex.image.width / pTex.image.height : 1.5;
    const w = Math.max(vw, vh * ph) * (1.03 + 0.06 * (1 - pin * pout));
    photo.scale.set(w, w / ph, 1);
    o.onCaption(u < 0.25 ? 0 : u < 0.5 ? 1 : u < 0.72 ? 2 : 3);
  };

  let raf = 0, last = performance.now(), t = o.instant ? T_TOTAL : 0, speed = 1, done = false, disposed = false, ringT = 0;
  const tick = (now: number) => {
    if (disposed) return;
    const dt = Math.min(0.25, (now - last) / 1000); last = now;
    t = Math.min(T_TOTAL, t + dt * speed);
    const u = t / T_TOTAL;
    if (u >= 1) { idle += dt; if (!done) { done = true; o.onDone(); } }
    frame(u);
    ringT += dt;
    const rs = 1 + ((ringT % 2.4) / 2.4) * 3.2;
    city.ring.scale.set(rs, rs, 1);
    (city.ring.material as MeshBasicMaterial).opacity = smooth(0.7, 0.88, u) * (1 - (rs - 1) / 3.2) * 0.9;
    renderer.render(scene, camera);
    raf = requestAnimationFrame(tick);
  };
  raf = requestAnimationFrame(tick);

  return {
    skip() { speed = 7; },
    dispose() {
      disposed = true; cancelAnimationFrame(raf); ro.disconnect();
      wGeo.dispose(); wMat.dispose(); wTex.dispose(); pGeo.dispose(); pMat.dispose(); pTex?.dispose?.();
      city.geos.forEach((g) => g.dispose()); city.mats.forEach((m) => m.dispose());
      renderer.dispose(); renderer.forceContextLoss(); renderer.domElement.remove();
    },
  };
}
