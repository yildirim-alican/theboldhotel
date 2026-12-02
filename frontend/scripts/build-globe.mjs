// Küre verisi: Natural Earth (kamu malı, world-atlas) ülke sınırlarını ortografik izdüşümle İstanbul merkezli SVG yollarına çevirir.
// Çıktı: src/data/globe.json (git'e girer; yalnızca veri değişince yeniden üretilir). Kullanım: npm run globe:build
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';
import { geoOrthographic, geoPath, geoGraticule10, geoCentroid } from 'd3-geo';
import { feature } from 'topojson-client';

const require = createRequire(import.meta.url);
const topo = require('world-atlas/countries-110m.json');
const countries = feature(topo, topo.objects.countries).features;

// Görüntü merkezi: İstanbul (29°D, 41°K); biraz kuzeye eğik, böylece Avrupa, Afrika ve Asya birlikte görünür
const proj = geoOrthographic().rotate([-29, -34, 0]).translate([500, 500]).scale(480).clipAngle(90).precision(0.4);
const gen = geoPath(proj).digits(1);

const AFRICA = new Set(['Algeria', 'Angola', 'Benin', 'Botswana', 'Burkina Faso', 'Burundi', 'Cameroon', 'Central African Rep.', 'Chad', 'Congo', 'Dem. Rep. Congo', 'Côte d\'Ivoire', 'Djibouti', 'Egypt', 'Eq. Guinea', 'Eritrea', 'eSwatini', 'Ethiopia', 'Gabon', 'Gambia', 'Ghana', 'Guinea', 'Guinea-Bissau', 'Kenya', 'Lesotho', 'Liberia', 'Libya', 'Madagascar', 'Malawi', 'Mali', 'Mauritania', 'Morocco', 'Mozambique', 'Namibia', 'Niger', 'Nigeria', 'Rwanda', 'S. Sudan', 'Senegal', 'Sierra Leone', 'Somalia', 'Somaliland', 'South Africa', 'Sudan', 'Tanzania', 'Togo', 'Tunisia', 'Uganda', 'W. Sahara', 'Zambia', 'Zimbabwe']);

const groups = { turkey: [], europe: [], africa: [], asia: [] };
for (const f of countries) {
  const name = f.properties.name;
  const [lon, lat] = geoCentroid(f);
  let g;
  if (name === 'Turkey') g = 'turkey';
  else if (AFRICA.has(name)) g = 'africa';
  else if (lat > 34 && lon > -30 && lon < 42 && name !== 'Russia' && name !== 'Georgia' && name !== 'Armenia' && name !== 'Azerbaijan') g = 'europe';
  else g = 'asia';
  const d = gen(f);
  if (d) groups[g].push(d);
}

const regions = Object.fromEntries(Object.entries(groups).map(([k, v]) => [k, v.join('')]));
// Her bölgenin sınır kutusu [x, y, genişlik, yükseklik]: fotoğraf bölgeyi tam kaplasın diye
const feats = { turkey: [], europe: [], africa: [], asia: [] };
for (const f of countries) {
  const name = f.properties.name; const [lon, lat] = geoCentroid(f);
  const g = name === 'Turkey' ? 'turkey' : AFRICA.has(name) ? 'africa' : (lat > 34 && lon > -30 && lon < 42 && !['Russia', 'Georgia', 'Armenia', 'Azerbaijan'].includes(name)) ? 'europe' : 'asia';
  feats[g].push(f);
}
const bbox = Object.fromEntries(Object.entries(feats).map(([k, v]) => { const [[x0, y0], [x1, y1]] = gen.bounds({ type: 'FeatureCollection', features: v }); const cx = Math.max(0, x0), cy = Math.max(0, y0); return [k, [Math.round(cx), Math.round(cy), Math.round(Math.min(1000, x1) - cx), Math.round(Math.min(1000, y1) - cy)]]; }));
const [ix, iy] = proj([28.97, 41.01]);
const graticule = gen(geoGraticule10());
// Yalnızca kıyı çizgisi (ülke sınırları çizilmez): tek kara parçası yolu
const land = gen(feature(topo, topo.objects.land));
const out = { size: 1000, r: 480, regions, bbox, istanbul: [+ix.toFixed(1), +iy.toFixed(1)], graticule, land };
const file = path.resolve(import.meta.dirname, '../src/data/globe.json');
fs.writeFileSync(file, JSON.stringify(out));
const kb = (fs.statSync(file).size / 1024).toFixed(0);
console.log(`globe.json yazıldı (${kb} KB):`, Object.fromEntries(Object.entries(regions).map(([k, v]) => [k, v.length])));
