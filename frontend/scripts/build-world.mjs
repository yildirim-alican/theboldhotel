// Dünya haritası verisi: Natural Earth (kamu malı, world-atlas) kara parçalarını düz (Natural Earth izdüşümü) SVG yollarına çevirir.
// Yalnızca kara; deniz çizilmez, Antarktika yoktur. Kıtalar ve büyük ülkeler fotoğraf pencereleri olacak parçalara bölünür.
// Çıktı: src/data/world.json (git'e girer). Kullanım: npm run world:build
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';
import { geoNaturalEarth1, geoPath } from 'd3-geo';
import { feature, merge } from 'topojson-client';

const require = createRequire(import.meta.url);
const topo = require('world-atlas/countries-110m.json');
const all = feature(topo, topo.objects.countries).features.filter((f) => f.properties.name !== 'Antarctica' && f.properties.name !== 'Fr. S. Antarctic Lands');

const W = 1000;
const proj = geoNaturalEarth1().fitWidth(W, { type: 'FeatureCollection', features: all }).precision(0.3);
const H = Math.ceil(geoPath(proj).bounds({ type: 'FeatureCollection', features: all })[1][1]) + 2;
const X = (lon) => proj([lon, 0])[0];

const names = (s) => s.split('|');
// parça: [kimlik, ülkeler, (isteğe bağlı) piksel kutusu ile kırpma]
const P = [
  ['canada-w', names('Canada'), [0, 0, X(-98), H]],
  ['canada-e', names('Canada'), [X(-98), 0, W, H]],
  ['greenland', names('Greenland|Iceland')],
  ['usa-w', names('United States of America'), [0, 0, X(-101), H]],
  ['usa-e', names('United States of America'), [X(-101), 0, W, H]],
  ['mexico-caribbean', names('Mexico|Guatemala|Belize|Honduras|El Salvador|Nicaragua|Costa Rica|Panama|Cuba|Haiti|Dominican Rep.|Jamaica|Puerto Rico|Bahamas|Trinidad and Tobago')],
  ['andes-north', names('Colombia|Venezuela|Guyana|Suriname|Ecuador|Peru')],
  ['brazil', names('Brazil|Bolivia')],
  ['cone', names('Chile|Argentina|Uruguay|Paraguay|Falkland Is.')],
  ['britain', names('United Kingdom|Ireland')],
  ['iberia-france', names('France|Spain|Portugal')],
  ['nordic', names('Norway|Sweden|Finland|Denmark')],
  ['central-europe', names('Germany|Poland|Czechia|Slovakia|Austria|Hungary|Switzerland|Belgium|Netherlands|Luxembourg|Italy|Slovenia|Croatia')],
  ['east-europe', names('Ukraine|Belarus|Lithuania|Latvia|Estonia|Moldova|Romania')],
  ['balkans', names('Bulgaria|Greece|Serbia|Bosnia and Herz.|Macedonia|Albania|Montenegro|Kosovo|Cyprus|N. Cyprus')],
  ['turkey', names('Turkey')],
  ['russia-w', names('Russia'), [0, 0, X(78), H]],
  ['russia-e', names('Russia'), [X(78), 0, W, H]],
  ['caucasus-iran', names('Georgia|Armenia|Azerbaijan|Iran|Iraq|Syria|Lebanon|Israel|Palestine|Jordan')],
  ['arabia', names('Saudi Arabia|Yemen|Oman|United Arab Emirates|Qatar|Kuwait')],
  ['central-asia', names('Kazakhstan|Uzbekistan|Turkmenistan|Tajikistan|Kyrgyzstan|Afghanistan|Pakistan|Mongolia')],
  ['south-asia', names('India|Nepal|Bhutan|Bangladesh|Sri Lanka|Myanmar')],
  ['china', names('China|Taiwan')],
  ['east-asia', names('Japan|North Korea|South Korea')],
  ['southeast-asia', names('Thailand|Laos|Cambodia|Vietnam|Malaysia|Brunei|Philippines|Indonesia|Timor-Leste')],
  ['north-africa', names('Morocco|W. Sahara|Algeria|Tunisia|Libya|Egypt|Mauritania')],
  ['west-africa', names('Mali|Niger|Senegal|Gambia|Guinea|Guinea-Bissau|Sierra Leone|Liberia|Côte d\'Ivoire|Burkina Faso|Ghana|Togo|Benin|Nigeria')],
  ['east-africa', names('Sudan|S. Sudan|Chad|Ethiopia|Eritrea|Djibouti|Somalia|Somaliland|Kenya|Uganda|Rwanda|Burundi|Tanzania|Central African Rep.|Cameroon|Eq. Guinea|Gabon|Congo')],
  ['south-africa', names('Dem. Rep. Congo|Angola|Zambia|Malawi|Mozambique|Zimbabwe|Botswana|Namibia|South Africa|Lesotho|eSwatini|Madagascar')],
  ['australia', names('Australia')],
  ['oceania', names('New Zealand|Papua New Guinea|Fiji|Solomon Is.|Vanuatu|New Caledonia')],
];

const used = new Set();
const pieces = [];
for (const [id, list, rect] of P) {
  const feats = all.filter((f) => list.includes(f.properties.name));
  feats.forEach((f) => used.add(f.properties.name));
  const p = proj;
  p.clipExtent(rect ? [[rect[0], rect[1]], [rect[2], rect[3]]] : null);
  const g = geoPath(p).digits(1);
  // Ülkeler tek kara parçasına birleştirilir: parça içinde ülke sınırı çizilmez
  const geoms = topo.objects.countries.geometries.filter((x) => list.includes(x.properties.name));
  const merged = merge(topo, geoms);
  const fc = { type: 'FeatureCollection', features: [{ type: 'Feature', geometry: merged }] };
  const d = g(merged) || '';
  const [[x0, y0], [x1, y1]] = g.bounds(fc);
  if (!d) { console.warn('boş parça:', id); continue; }
  pieces.push({ id, d, bbox: [Math.floor(x0), Math.floor(y0), Math.ceil(x1 - x0), Math.ceil(y1 - y0)] });
}
proj.clipExtent(null);
const missing = all.map((f) => f.properties.name).filter((n) => !used.has(n));
if (missing.length) console.warn('parçası olmayan ülkeler:', missing.join(', '));

const [ix, iy] = proj([28.97, 41.01]);
const out = { w: W, h: H, istanbul: [+ix.toFixed(1), +iy.toFixed(1)], pieces };
const file = path.resolve(import.meta.dirname, '../src/data/world.json');
fs.writeFileSync(file, JSON.stringify(out));
console.log(`world.json yazıldı (${(fs.statSync(file).size / 1024).toFixed(0)} KB), ${pieces.length} parça, ${W}×${H}`);
