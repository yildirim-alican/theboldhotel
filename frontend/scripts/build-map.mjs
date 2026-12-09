// Gerçek konum haritası üretici (OpenStreetMap → sadeleştirilmiş SVG verisi). Çalıştırma: npm run map:build
// Otelin koordinatı ve "yakınımızdaki noktalar" (metro, metrobüs, AVM'ler) için gerçek konumlar çekilir; harita penceresi bu noktaların
// hepsini kapsayacak şekilde ölçeklenir. Veri src/data/map-geo.json'a yazılır; çalışma zamanında dış istek yoktur.
// Veri © OpenStreetMap katkıcıları (ODbL) — haritada atıf gösterilir.
import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '..');
const site = JSON.parse(fs.readFileSync(path.join(root, 'src/data/seed/site.json'), 'utf8'));
const { lat: LAT, lng: LNG } = site.settings;
const ENDPOINTS = ['https://overpass-api.de/api/interpreter', 'https://overpass.kumi.systems/api/interpreter', 'https://overpass.private.coffee/api/interpreter'];
const UA = 'static-map-builder/1.0';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
async function overpass(query, label) {
  for (let attempt = 1; attempt <= 6; attempt++) {
    for (const url of ENDPOINTS) {
      try {
        const res = await fetch(url, { method: 'POST', headers: { 'User-Agent': UA, 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'data=' + encodeURIComponent(query), signal: AbortSignal.timeout(90000) });
        const text = await res.text();
        if (res.ok && text.trim().startsWith('{')) { console.log(`✓ ${label} (${new URL(url).host}, deneme ${attempt})`); return JSON.parse(text); }
        console.log(`… ${label}: ${new URL(url).host} → ${res.status}`);
      } catch (e) { console.log(`… ${label}: ${new URL(url).host} → ${e.name}`); }
    }
    await sleep(6000 * attempt);
  }
  throw new Error(`${label}: Overpass yanıt vermedi`);
}

// Yerel düzlem (metre): x doğu, y güney (SVG yönü)
const K = Math.cos((LAT * Math.PI) / 180);
const proj = (lat, lon) => [(lon - LNG) * K * 111320, -(lat - LAT) * 110540];
function simplify(pts, tol) {
  if (pts.length < 3) return pts;
  const sq = (a, b, c) => { const [x, y] = a, [x1, y1] = b, [x2, y2] = c; const dx = x2 - x1, dy = y2 - y1; const t = dx || dy ? Math.max(0, Math.min(1, ((x - x1) * dx + (y - y1) * dy) / (dx * dx + dy * dy))) : 0; const px = x1 + t * dx, py = y1 + t * dy; return (x - px) ** 2 + (y - py) ** 2; };
  const keep = new Array(pts.length).fill(false); keep[0] = keep[pts.length - 1] = true;
  const stack = [[0, pts.length - 1]];
  while (stack.length) { const [s, e] = stack.pop(); let max = 0, idx = -1; for (let i = s + 1; i < e; i++) { const d = sq(pts[i], pts[s], pts[e]); if (d > max) { max = d; idx = i; } } if (max > tol * tol) { keep[idx] = true; stack.push([s, idx], [idx, e]); } }
  return pts.filter((_, i) => keep[i]);
}
const r1 = (n) => Math.round(n * 10) / 10;
const dPath = (pts, close = false) => 'M' + pts.map(([x, y]) => `${Math.round(x)} ${Math.round(y)}`).join('L') + (close ? 'Z' : '');
const area = (pts) => Math.abs(pts.reduce((a, p, i) => { const q = pts[(i + 1) % pts.length]; return a + (p[0] * q[1] - q[0] * p[1]); }, 0)) / 2;
const inPoly = ([x, y], pts) => { let c = false; for (let i = 0, j = pts.length - 1; i < pts.length; j = i++) { const [xi, yi] = pts[i], [xj, yj] = pts[j]; if (yi > y !== yj > y && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi) c = !c; } return c; };
const geom = (w) => (w.geometry || []).map((g) => proj(g.lat, g.lon));
const centerOf = (e) => (e.center ? [e.center.lat, e.center.lon] : [e.lat, e.lon]);

// ---- 1) yakın noktalar (site.json → places ile aynı kimlikler)
const A = `(around:1800,${LAT},${LNG})`;
const poiRaw = await overpass(`[out:json][timeout:60];(
  nwr["railway"="subway_entrance"](around:900,${LAT},${LNG});
  nwr["name"~"Mecidiyeköy Metrobüs",i]${A};
  nwr["shop"="mall"]["name"~"Trump",i]${A};
  nwr["name"~"^Astoria",i]${A};
  nwr["shop"="mall"]["name"~"^Zorlu Center",i](around:2200,${LAT},${LNG});
  nwr["shop"="mall"]["name"~"Cevahir",i]${A};
  nwr["railway"="station"]["name"~"^Gayrettepe"](around:3500,${LAT},${LNG});
  nwr["railway"="subway_entrance"]["name"~"^Gayrettepe"](around:3500,${LAT},${LNG});
);out center tags;`, 'yakın noktalar').catch(() => ({ elements: [] })); // yanıt yoksa önceki noktalar kullanılır
const found = {};
const dist = (e) => { const [a, b] = centerOf(e); const p = proj(a, b); return Math.hypot(p[0], p[1]); };
const pick = (pred) => poiRaw.elements.filter(pred).sort((x, y) => dist(x) - dist(y))[0];
const metroE = pick((e) => e.tags?.railway === 'subway_entrance');
const sel = { metro: metroE, metrobus: pick((e) => /Metrobüs/i.test(e.tags?.name || '') && (e.tags?.public_transport === 'station' || e.tags?.railway === 'station')) || pick((e) => /Metrobüs/i.test(e.tags?.name || '')), 'trump-avm': pick((e) => /Trump/i.test(e.tags?.name || '') && e.tags?.shop === 'mall'), astoria: pick((e) => /^Astoria/i.test(e.tags?.name || '')), cevahir: pick((e) => /Cevahir/i.test(e.tags?.name || '') && e.tags?.shop === 'mall'), 'zorlu-center': pick((e) => /^Zorlu Center/i.test(e.tags?.name || '') && e.tags?.shop === 'mall'), gayrettepe: pick((e) => /Gayrettepe/i.test(e.tags?.name || '') && e.tags?.railway === 'station') || pick((e) => /Gayrettepe/i.test(e.tags?.name || '')) };
for (const [id, e] of Object.entries(sel)) { if (!e) { console.log(`! ${id}: OSM'de bulunamadı`); continue; } const [a, b] = centerOf(e); const p = proj(a, b); found[id] = { x: Math.round(p[0]), y: Math.round(p[1]), name: e.tags?.name, d: Math.round(Math.hypot(p[0], p[1])) }; }

// Sunucu boş ya da eksik yanıt verirse önceki veride bulunan noktalar korunur
const prevFile = path.join(root, 'src/data/map-geo.json');
if (fs.existsSync(prevFile)) for (const [id, p] of Object.entries(JSON.parse(fs.readFileSync(prevFile, 'utf8')).pois)) if (id in sel && !found[id]) found[id] = p;

// ---- 2) pencere: otel + tüm noktalar; 1.6 : 1; altta bilgi paneli için ek pay
// Ek noktalar (EXTRA) pencerenin ölçeğini değiştirmez: yalnızca mevcut pencere içindeyse çizilir
// Elle verilen koordinatlar (OSM'de kaydı olmayan yerler; adres kaynağı: Bing Haritalar / Nominatim adres araması)
// Büyük Sahne (41.066172, 28.998937; ~4 dk) ve Mayadroom (41.0655011, 28.9953165; ~7 dk) Artı Sahne ve metro işaretine çok yakın olduklarından etiketler çakışır; haritaya çizilmez, yalnızca listede yer alır.
const MANUAL = { 'arti-sahne': [41.065952, 28.997717, 'Artı Sahne'], 'florence-nightingale': [41.0695681, 28.9841847, 'İstanbul Florence Nightingale Hastanesi'] };
for (const [id, [la, lo, name]] of Object.entries(MANUAL)) { const p = proj(la, lo); found[id] = { x: Math.round(p[0]), y: Math.round(p[1]), name, d: Math.round(Math.hypot(p[0], p[1])) }; }
const EXTRA = ['zorlu-center', ...Object.keys(MANUAL)];
const pts = [[0, 0], ...Object.entries(found).filter(([k]) => !EXTRA.includes(k)).map(([, f]) => [f.x, f.y])];
const xs = pts.map((p) => p[0]), ys = pts.map((p) => p[1]);
let w = (Math.max(...xs) - Math.min(...xs)) * 1.25 + 700, h = (Math.max(...ys) - Math.min(...ys)) * 1.25 + 300;
h = w / 2.3;   // geniş ve alçak pencere: noktaların dışında ölü alan bırakılmaz (genişlik noktaların yatay yayılımından gelir)
const cx = (Math.max(...xs) + Math.min(...xs)) / 2, cy = (Math.max(...ys) + Math.min(...ys)) / 2;
const view = [Math.round(cx - w / 2), Math.round(cy - h / 2), Math.round(w), Math.round(h)];
// Hastane batı kenarının dışında kalmasın: pencere yalnızca sola genişletilir
const west = found['florence-nightingale'].x + 36;
if (west < view[0]) { view[2] += view[0] - west; view[0] = west; }
const inView = ([x, y], pad = 0) => x >= view[0] - pad && x <= view[0] + view[2] + pad && y >= view[1] - pad && y <= view[1] + view[3] + pad;
const R = Math.ceil(Math.hypot(Math.max(Math.abs(view[0]), Math.abs(view[0] + view[2])), Math.max(Math.abs(view[1]), Math.abs(view[1] + view[3]))) + 150);
console.log('pencere:', view.join(' '), ' yarıçap:', R);

// ---- 3) yollar, metro, binalar
const Z = null;   // ek yakın nokta çevresi yok: veri yalnızca otel çevresi + pencere
// Büyük/orta yollar tüm pencerede, küçük sokaklar yalnızca otel ve Zorlu çevresinde (veri boyutu ve okunurluk)
const majorRaw = await overpass(`[out:json][timeout:90];(way["highway"~"^(motorway|trunk|primary|secondary|tertiary|primary_link|secondary_link|tertiary_link|motorway_link|trunk_link)$"](around:${R},${LAT},${LNG});way["railway"="subway"](around:${R},${LAT},${LNG}););out geom tags;`, 'ana yollar ve metro');
const minorRaw = await overpass(`[out:json][timeout:90];(way["highway"~"^(residential|unclassified|living_street|pedestrian)$"](around:1500,${LAT},${LNG});${Z ? `way["highway"~"^(residential|unclassified|living_street|pedestrian)$"](around:650,${Z[0]},${Z[1]});` : ''});out geom tags;`, 'sokaklar');
const bldRaw = await overpass(`[out:json][timeout:90];(way["building"](around:1500,${LAT},${LNG});${Z ? `way["building"](around:650,${Z[0]},${Z[1]});` : ''});out geom tags;`, 'binalar');

// Aynı sınıf ve aynı adlı yol parçalarını uç düğümlerinden zincirle birleştir: tek, kesintisiz çizgi (parça parça görünüm biter)
function mergeWays(ways) {
  const groups = new Map();
  for (const w of ways) { const k = w.key; (groups.get(k) || groups.set(k, []).get(k)).push(w); }
  const out = [];
  for (const list of groups.values()) {
    const ends = new Map();
    list.forEach((w, i) => { for (const n of [w.nodes[0], w.nodes[w.nodes.length - 1]]) (ends.get(n) || ends.set(n, []).get(n)).push(i); });
    const used = new Set();
    const take = (node) => (ends.get(node) || []).find((i) => !used.has(i));
    for (let i = 0; i < list.length; i++) {
      if (used.has(i)) continue;
      used.add(i);
      let pts = list[i].pts.slice(), head = list[i].nodes[0], tail = list[i].nodes[list[i].nodes.length - 1];
      for (let guard = 0; guard < 400; guard++) {
        const j = take(tail); if (j === undefined) break; used.add(j);
        const w = list[j]; const fwd = w.nodes[0] === tail;
        pts = pts.concat((fwd ? w.pts : w.pts.slice().reverse()).slice(1)); tail = fwd ? w.nodes[w.nodes.length - 1] : w.nodes[0];
      }
      for (let guard = 0; guard < 400; guard++) {
        const j = take(head); if (j === undefined) break; used.add(j);
        const w = list[j]; const fwd = w.nodes[w.nodes.length - 1] === head;
        pts = (fwd ? w.pts : w.pts.slice().reverse()).slice(0, -1).concat(pts); head = fwd ? w.nodes[0] : w.nodes[w.nodes.length - 1];
      }
      out.push({ ...list[i], pts });
    }
  }
  return out;
}

const roadWays = [], railWays = [];
for (const wy of [...majorRaw.elements, ...minorRaw.elements]) {
  if (wy.type !== 'way' || !wy.geometry?.length) continue;
  const gl = wy.geometry; const nodes = [`${gl[0].lat},${gl[0].lon}`, `${gl[gl.length - 1].lat},${gl[gl.length - 1].lon}`];   // uç koordinatları düğüm kimliği yerine kullanılır
  const g = geom(wy); if (g.length < 2 || !g.some((p) => inView(p, 120))) continue;
  const t = wy.tags || {};
  if (t.railway === 'subway') { railWays.push({ key: 'rail', nodes, pts: g }); continue; }
  const hwy = t.highway;
  const c = /^(motorway|trunk|primary|secondary)/.test(hwy) ? 'major' : /^tertiary/.test(hwy) ? 'mid' : 'minor';
  roadWays.push({ key: `${c}|${t.name || ''}|${/_link$/.test(hwy) ? 'l' : ''}`, c, name: t.name, nodes, pts: g });
}
const roads = [], rail = [], named = [];
for (const w of mergeWays(roadWays)) {
  const s = simplify(w.pts, 2.5);
  const len = s.reduce((a, p, i) => (i ? a + Math.hypot(p[0] - s[i - 1][0], p[1] - s[i - 1][1]) : 0), 0);
  if (w.c === 'minor' && len < 45) continue;
  roads.push({ c: w.c, d: dPath(s) });
  if (w.name && w.c === 'major') named.push({ name: w.name, pts: s });
}
for (const w of mergeWays(railWays)) rail.push({ d: dPath(simplify(w.pts, 3)) });
let hotelPoly = null; const bl = [];
for (const wy of bldRaw.elements) {
  const g = geom(wy); if (g.length < 4 || !g.some((p) => inView(p, 60))) continue;
  const a = area(g); const isHotel = inPoly([0, 0], g);
  if (a < 220 && !isHotel) continue;
  const s = simplify(g, 3);
  if (isHotel) hotelPoly = dPath(s, true); else bl.push({ a, d: dPath(s, true) });
}
bl.sort((p, q) => q.a - p.a);

// ---- 4) büyük yol adları
const byName = new Map();
for (const n of named) { (byName.get(n.name) || byName.set(n.name, []).get(n.name)).push(n); }
const roadLabels = [];
for (const [name, segs] of byName) {
  let best = null;
  for (const s of segs) for (let i = 0; i < s.pts.length - 1; i++) {
    const [x1, y1] = s.pts[i], [x2, y2] = s.pts[i + 1]; const mx = (x1 + x2) / 2, my = (y1 + y2) / 2;
    if (!inView([mx, my], -view[2] * 0.08)) continue;
    const len = Math.hypot(x2 - x1, y2 - y1);
    if (!best || len > best.len) best = { len, x: mx, y: my, a: (Math.atan2(y2 - y1, x2 - x1) * 180) / Math.PI };
  }
  if (best && best.len > view[2] * 0.09) { let a = best.a; if (a > 90) a -= 180; if (a < -90) a += 180; roadLabels.push({ t: name, x: r1(best.x), y: r1(best.y), a: Math.round(a), len: Math.round(best.len) }); }
}
roadLabels.sort((p, q) => q.len - p.len);

const out = { center: { lat: LAT, lng: LNG }, view, roads, rail, buildings: bl.slice(0, 900).map((b) => b.d), hotel: hotelPoly, pois: found, roadLabels: roadLabels.slice(0, 3), attribution: '© OpenStreetMap contributors' };
fs.writeFileSync(path.join(root, 'src/data/map-geo.json'), JSON.stringify(out));
const kb = Math.round(fs.statSync(path.join(root, 'src/data/map-geo.json')).size / 1024);
console.log(`\nyol: ${roads.length}, metro: ${rail.length}, bina: ${Math.min(900, bl.length)}, otel binası: ${hotelPoly ? 'bulundu' : 'YOK'}, boyut: ${kb} KB`);
console.log('noktalar:', Object.entries(found).map(([k, f]) => `${k}=${f.name} (${f.d} m)`).join(' | '));
