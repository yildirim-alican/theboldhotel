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
const L = (lon) => X(lon);
// Parçalar kıta / alt kıta düzeyindedir. Ülkeler tek kara kütlesinde birleştirilir: ülke sınırı çizilmez, yalnızca kıyı çizgisi ve parçalar arası bölünme çizgisi kalır.
// kırpma: piksel kutuları (bir parçaya birden çok kutu verilebilir); Avrupa/Sibirya ayrımı Ural hattında (60°D) düz bir kesittir.
const EUROPE = 'Iceland|Ireland|United Kingdom|France|Spain|Portugal|Belgium|Netherlands|Luxembourg|Germany|Switzerland|Austria|Italy|Denmark|Norway|Sweden|Finland|Poland|Czechia|Slovakia|Hungary|Slovenia|Croatia|Bosnia and Herz.|Serbia|Montenegro|Kosovo|Albania|Macedonia|Greece|Bulgaria|Romania|Moldova|Ukraine|Belarus|Lithuania|Latvia|Estonia|Russia';
const P = [
  ['na-w', names('Canada|United States of America|Mexico|Guatemala|Belize|Honduras|El Salvador|Nicaragua|Costa Rica|Panama|Cuba|Haiti|Dominican Rep.|Jamaica|Puerto Rico|Bahamas|Trinidad and Tobago|Greenland'), [[0, 0, L(-100), H]]],
  ['na-e', names('Canada|United States of America|Mexico|Guatemala|Belize|Honduras|El Salvador|Nicaragua|Costa Rica|Panama|Cuba|Haiti|Dominican Rep.|Jamaica|Puerto Rico|Bahamas|Trinidad and Tobago|Greenland'), [[L(-100), 0, L(-5), H]]],
  ['sa', names('Colombia|Venezuela|Guyana|Suriname|Ecuador|Peru|Brazil|Bolivia|Chile|Argentina|Uruguay|Paraguay|Falkland Is.')],
  ['europe', names(EUROPE), [[L(-30), 0, L(60), H]]],
  ['siberia', names('Russia'), [[L(60), 0, W, H], [0, 0, L(-160), H]]],
  ['af-n', names('Morocco|W. Sahara|Algeria|Tunisia|Libya|Egypt|Mauritania|Mali|Niger|Senegal|Gambia|Guinea|Guinea-Bissau|Sierra Leone|Liberia|Côte d\'Ivoire|Burkina Faso|Ghana|Togo|Benin|Nigeria|Chad|Sudan|S. Sudan|Eritrea|Djibouti|Ethiopia|Somalia|Somaliland|Cameroon|Central African Rep.|Eq. Guinea|Gabon|Congo|Dem. Rep. Congo|Uganda|Kenya|Rwanda|Burundi|Tanzania|Angola|Zambia|Malawi|Mozambique|Zimbabwe|Botswana|Namibia|South Africa|Lesotho|eSwatini|Madagascar'), [[0, 0, W, proj([0, 4])[1]]]],
  ['af-s', names('Morocco|W. Sahara|Algeria|Tunisia|Libya|Egypt|Mauritania|Mali|Niger|Senegal|Gambia|Guinea|Guinea-Bissau|Sierra Leone|Liberia|Côte d\'Ivoire|Burkina Faso|Ghana|Togo|Benin|Nigeria|Chad|Sudan|S. Sudan|Eritrea|Djibouti|Ethiopia|Somalia|Somaliland|Cameroon|Central African Rep.|Eq. Guinea|Gabon|Congo|Dem. Rep. Congo|Uganda|Kenya|Rwanda|Burundi|Tanzania|Angola|Zambia|Malawi|Mozambique|Zimbabwe|Botswana|Namibia|South Africa|Lesotho|eSwatini|Madagascar'), [[0, proj([0, 4])[1], W, H]]],
  ['asia-w', names('Turkey|Cyprus|N. Cyprus|Georgia|Armenia|Azerbaijan|Iran|Iraq|Syria|Lebanon|Israel|Palestine|Jordan|Saudi Arabia|Yemen|Oman|United Arab Emirates|Qatar|Kuwait')],
  ['asia-c', names('Kazakhstan|Uzbekistan|Turkmenistan|Tajikistan|Kyrgyzstan|Afghanistan|Pakistan|Mongolia')],
  ['south-asia', names('India|Nepal|Bhutan|Bangladesh|Sri Lanka|Myanmar')],
  ['east-asia', names('China|Taiwan|Japan|North Korea|South Korea')],
  ['se-asia', names('Thailand|Laos|Cambodia|Vietnam|Malaysia|Brunei|Philippines|Indonesia|Timor-Leste')],
  ['oceania', names('Australia|New Zealand|Papua New Guinea|Fiji|Solomon Is.|Vanuatu|New Caledonia')],
];

const used = new Set();
const pieces = [];
for (const [id, list, rects] of P) {
  const geoms = topo.objects.countries.geometries.filter((x) => list.includes(x.properties.name));
  geoms.forEach((x) => used.add(x.properties.name));
  const merged = merge(topo, geoms);
  let d = '', x0 = Infinity, y0 = Infinity, x1 = -Infinity, y1 = -Infinity;
  for (const r of rects ?? [null]) {
    proj.clipExtent(r ? [[r[0], r[1]], [r[2], r[3]]] : null);
    const g = geoPath(proj).digits(1);
    const part = g(merged);
    if (!part) continue;
    d += part;
    const [[a, b], [c, e]] = g.bounds(merged);
    x0 = Math.min(x0, a); y0 = Math.min(y0, b); x1 = Math.max(x1, c); y1 = Math.max(y1, e);
  }
  proj.clipExtent(null);
  if (!d) { console.warn('boş parça:', id); continue; }
  pieces.push({ id, d, bbox: [Math.floor(x0), Math.floor(y0), Math.ceil(x1 - x0), Math.ceil(y1 - y0)] });
}
const missing = all.map((f) => f.properties.name).filter((n) => !used.has(n));
if (missing.length) console.warn('parçası olmayan ülkeler:', missing.join(', '));

const [ix, iy] = proj([28.97, 41.01]);
const out = { w: W, h: H, istanbul: [+ix.toFixed(1), +iy.toFixed(1)], pieces };
const file = path.resolve(import.meta.dirname, '../src/data/world.json');
fs.writeFileSync(file, JSON.stringify(out));
console.log(`world.json yazıldı (${(fs.statSync(file).size / 1024).toFixed(0)} KB), ${pieces.length} parça, ${W}×${H}`);
