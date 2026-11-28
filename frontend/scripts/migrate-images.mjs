// Görsel göç betiği: eski WordPress görsellerini SEO adlı, AVIF/WebP varyantlı,
// XMP metadata'lı /media/<klasör>/ yapısına taşır; 301 haritası ve indeks üretir.
// Kullanım: node scripts/migrate-images.mjs [--src ../legacy/wp-content/uploads/2020/11]
import fs from 'node:fs';
import path from 'node:path';
import sharp from 'sharp';

// Kullanımdan kalktı: yerini scripts/build-media.mjs aldı (`npm run media:build`). Yalnızca eski WordPress yansısından yeniden üretim için.
if (!process.argv.includes('--legacy')) { console.error('Kullanımdan kalktı. `npm run media:build` kullanın (eski kaynaktan zorlamak için --legacy).'); process.exit(1); }

const root = path.resolve(import.meta.dirname, '..');
const srcArg = process.argv.indexOf('--src');
const SRC = path.resolve(root, srcArg > -1 ? process.argv[srcArg + 1] : '../legacy/wp-content/uploads/2020/11');
const OUT = path.join(root, 'public', 'media');
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'src/data/seed/media.json'), 'utf8'));
const site = JSON.parse(fs.readFileSync(path.join(root, 'src/data/seed/site.json'), 'utf8'));
const S = site.settings;

const PREFIX = 'the-bold-hotel-sisli-';
const WIDTHS = [480, 960, 1600];
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

function xmp(item) {
  const year = new Date().getFullYear();
  return `<?xpacket begin="" id="W5M0MpCehiHzreSzNTczkc9d"?>
<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">
<rdf:Description rdf:about="" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:photoshop="http://ns.adobe.com/photoshop/1.0/" xmlns:xmpRights="http://ns.adobe.com/xap/1.0/rights/" xmlns:Iptc4xmpCore="http://iptc.org/std/Iptc4xmpCore/1.0/xmlns/" xmlns:exif="http://ns.adobe.com/exif/1.0/">
<dc:title><rdf:Alt><rdf:li xml:lang="x-default">${esc(item.en)}</rdf:li><rdf:li xml:lang="tr">${esc(item.tr)}</rdf:li></rdf:Alt></dc:title>
<dc:description><rdf:Alt><rdf:li xml:lang="x-default">${esc(item.en)}</rdf:li><rdf:li xml:lang="tr">${esc(item.tr)}</rdf:li></rdf:Alt></dc:description>
<dc:creator><rdf:Seq><rdf:li>${esc(S.hotel_name)}</rdf:li></rdf:Seq></dc:creator>
<dc:rights><rdf:Alt><rdf:li xml:lang="x-default">© ${year} ${esc(S.hotel_name)}</rdf:li></rdf:Alt></dc:rights>
<photoshop:Credit>${esc(S.hotel_name)}</photoshop:Credit>
<photoshop:City>İstanbul</photoshop:City><photoshop:State>Şişli</photoshop:State><photoshop:Country>Türkiye</photoshop:Country>
<Iptc4xmpCore:Location>Mecidiyeköy</Iptc4xmpCore:Location>
<xmpRights:WebStatement>${S.site_url}/</xmpRights:WebStatement>
<exif:GPSLatitude>${dms(S.lat, 'N', 'S')}</exif:GPSLatitude><exif:GPSLongitude>${dms(S.lng, 'E', 'W')}</exif:GPSLongitude>
</rdf:Description></rdf:RDF></x:xmpmeta><?xpacket end="w"?>`;
}
function dms(v, pos, neg) {
  const a = Math.abs(v), d = Math.floor(a), m = (a - d) * 60;
  return `${d},${m.toFixed(4)}${v >= 0 ? pos : neg}`;
}

const index = {};
const redirects = [];
for (const item of manifest) {
  const file = path.join(SRC, item.legacy);
  if (!fs.existsSync(file)) { console.warn('EKSİK kaynak:', item.legacy); continue; }
  const dir = path.join(OUT, item.folder);
  fs.mkdirSync(dir, { recursive: true });
  const base = PREFIX + item.id;
  const img = sharp(file).rotate();
  const meta = await img.metadata();
  const maxW = Math.min(meta.width, 1600);
  // Kanonik JPEG: EXIF temizlenir (kişisel/cihaz verisi), XMP yazılır.
  await sharp(file).rotate().resize({ width: maxW, withoutEnlargement: true })
    .jpeg({ quality: 82, mozjpeg: true, progressive: true }).withXmp(xmp(item))
    .toFile(path.join(dir, base + '.jpg'));
  const variants = [];
  for (const w of WIDTHS.filter((w) => w <= maxW).concat(maxW < 480 ? [maxW] : [])) {
    for (const fmt of ['avif', 'webp']) {
      const out = path.join(dir, `${base}-${w}.${fmt}`);
      const p = sharp(file).rotate().resize({ width: w, withoutEnlargement: true });
      await (fmt === 'avif' ? p.avif({ quality: 52, effort: 5 }) : p.webp({ quality: 74 })).toFile(out);
    }
    variants.push(w);
  }
  const h = Math.round(meta.height * (maxW / meta.width));
  index[item.id] = {
    src: `/media/${item.folder}/${base}.jpg`, base: `/media/${item.folder}/${base}`,
    width: maxW, height: h, variants, focus: item.focus || '50% 50%',
    alt: { tr: item.tr, en: item.en }, featured: !!item.featured, folder: item.folder,
  };
  // Eski URL (ve WordPress boyut varyantları) → kanonik
  const stem = item.legacy.replace(/\.(jpe?g)$/i, '');
  redirects.push([`/wp-content/uploads/2020/11/${item.legacy}`, index[item.id].src]);
  redirects.push([`/wp-content/uploads/2020/11/${stem}-*`, index[item.id].src]);
  process.stdout.write('.');
}
fs.writeFileSync(path.join(root, 'src/data/media-index.json'), JSON.stringify(index, null, 2) + '\n');
const conf = redirects.map(([from, to]) => {
  const rx = '^' + from.slice(1).replace(/[.]/g, '\\.').replace('\\.*', '.*').replace('-*', '-.*') + '$';
  return `RewriteRule ${rx} ${to} [R=301,L,NC]`;
}).join('\n');
fs.writeFileSync(path.resolve(root, '../ops/htaccess/redirects-media.conf'), '# Otomatik üretildi: scripts/migrate-images.mjs\n' + conf + '\n');
console.log(`\n${Object.keys(index).length} görsel işlendi → public/media, src/data/media-index.json, ops/htaccess/redirects-media.conf`);
