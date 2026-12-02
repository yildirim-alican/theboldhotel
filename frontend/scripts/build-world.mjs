// Dünya haritası verisi: Natural Earth (kamu malı, world-atlas) gerçek ülke sınırları, düz (Natural Earth) izdüşümü, yalnızca kara (Antarktika yok).
// Çıktı: src/data/world.json (git'e girer). Kullanım: npm run world:build
//  - land: tüm karaların birleşimi (fotoğraf ızgarasının maskesi)
//  - borders: ülke sınırları (ince çizgi); turkey: Türkiye şekli (tıklanır, İstanbul'a yaklaşma animasyonunu başlatır)
//  - cells: COLS × ROWS boşluksuz fotoğraf ızgarası; yalnızca üzerinde kara olan hücreler listelenir
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';
import { geoNaturalEarth1, geoPath, geoContains } from 'd3-geo';
import { feature, merge, mesh } from 'topojson-client';

const require = createRequire(import.meta.url);
const topo = require('world-atlas/countries-110m.json');
const COLS = 8, ROWS = 6;
const geoms = topo.objects.countries.geometries.filter((g) => !['Antarctica', 'Fr. S. Antarctic Lands'].includes(g.properties.name));
const fc = { type: 'FeatureCollection', features: geoms.map((g) => feature(topo, g)) };

const W = 1000;
const proj = geoNaturalEarth1().fitWidth(W, fc).precision(0.3);
const gen = geoPath(proj).digits(1);
const H = Math.ceil(gen.bounds(fc)[1][1]) + 2;

const landGeom = merge(topo, geoms);
const land = gen(landGeom);
const turkey = gen(feature(topo, topo.objects.countries.geometries.find((g) => g.properties.name === 'Turkey')));
const borders = gen(mesh(topo, { type: 'GeometryCollection', geometries: geoms }, (a, b) => a !== b));

// Hücre ızgarası: kenar boşluğu yok; kare başına 10×10 örnek noktasıyla karayla kesişim sınanır
const cw = W / COLS, ch = H / ROWS;
const cells = [];
for (let r = 0; r < ROWS; r++) for (let c = 0; c < COLS; c++) {
  let hit = false;
  for (let i = 0; i < 10 && !hit; i++) for (let j = 0; j < 10 && !hit; j++) {
    const p = proj.invert([c * cw + (i + 0.5) * cw / 10, r * ch + (j + 0.5) * ch / 10]);
    if (p && geoContains(landGeom, p)) hit = true;
  }
  if (hit) cells.push([c, r]);
}

const [ix, iy] = proj([28.97, 41.01]);
const out = { w: W, h: H, cols: COLS, rows: ROWS, cw: +cw.toFixed(2), ch: +ch.toFixed(2), istanbul: [+ix.toFixed(1), +iy.toFixed(1)], land, borders, turkey, cells };
const file = path.resolve(import.meta.dirname, '../src/data/world.json');
fs.writeFileSync(file, JSON.stringify(out));
console.log(`world.json yazıldı (${(fs.statSync(file).size / 1024).toFixed(0)} KB), ${cells.length}/${COLS * ROWS} hücre karalı, ${W}×${H}`);
