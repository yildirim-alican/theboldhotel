// Medya hattı: ham fotoğraflardan (frontend/media-source/, depoya girmez) yayın varyantları üretir.
//   node scripts/build-media.mjs            yalnızca değişen/eksik çıktıları üretir
//   node scripts/build-media.mjs --force    hepsini yeniden üretir
//   node scripts/build-media.mjs --prune    manifestte olmayan eski çıktıları siler (varsayılan: açık)
// Girdi : src/data/seed/media.json  →  { id, folder, source | legacy, focus, tr, en, featured }
// Çıktı : public/media/<folder>/the-bold-hotel-sisli-<id>-{480,960,1600,2400}.{avif,webp} + kanonik .jpg (1600 px, XMP)
//         src/data/media-index.json (ön yüz indeksi) ve ops/htaccess/redirects-media.conf (eski WordPress URL'leri → yeni görsel)
import fs from 'node:fs';
import path from 'node:path';
import sharp from 'sharp';

const root = path.resolve(import.meta.dirname, '..');
const SRC_DIR = path.join(root, 'media-source');
const OUT = path.join(root, 'public', 'media');
const FORCE = process.argv.includes('--force');
const FORCE_META = process.argv.includes('--meta');   // yalnızca kanonik JPEG'leri (XMP) yeniden yaz
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'src/data/seed/media.json'), 'utf8'));
const S = JSON.parse(fs.readFileSync(path.join(root, 'src/data/seed/site.json'), 'utf8')).settings;
const indexFile = path.join(root, 'src/data/media-index.json');
const prevIndex = fs.existsSync(indexFile) ? JSON.parse(fs.readFileSync(indexFile, 'utf8')) : {};

const PREFIX = 'the-bold-hotel-sisli-';           // slug'ı olmayan eski (legacy) çıktıların öneki
const FAMILY = 'the-bold-hotel-';                  // bu hattın ürettiği tüm dosyaların ortak öneki (temizlik için)
const WIDTHS = [480, 960, 1600, 2400];
const CANON = 1600;
const Q = { avif: { quality: 60, effort: 6 }, webp: { quality: 82, effort: 5, smartSubsample: true }, jpeg: { quality: 86, mozjpeg: true, progressive: true } };
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const dms = (v, pos, neg) => { const a = Math.abs(v), d = Math.floor(a); return `${d},${((a - d) * 60).toFixed(4)}${v >= 0 ? pos : neg}`; };

const AREA = ['İstanbul', 'Şişli', 'Mecidiyeköy', 'Avrupa Yakası', 'Istanbul European side'];
const keywords = (item) => [...AREA, S.hotel_name, item.folder.startsWith('rooms/') ? 'otel odası' : 'otel', item.tr.split(',')[0]];

function xmp(item) {
  const year = new Date().getFullYear();
  return `<?xpacket begin="" id="W5M0MpCehiHzreSzNTczkc9d"?>
<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">
<rdf:Description rdf:about="" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:photoshop="http://ns.adobe.com/photoshop/1.0/" xmlns:xmpRights="http://ns.adobe.com/xap/1.0/rights/" xmlns:Iptc4xmpCore="http://iptc.org/std/Iptc4xmpCore/1.0/xmlns/" xmlns:exif="http://ns.adobe.com/exif/1.0/">
<dc:title><rdf:Alt><rdf:li xml:lang="x-default">${esc(item.en)}</rdf:li><rdf:li xml:lang="tr">${esc(item.tr)}</rdf:li></rdf:Alt></dc:title>
<dc:description><rdf:Alt><rdf:li xml:lang="x-default">${esc(item.en)}</rdf:li><rdf:li xml:lang="tr">${esc(item.tr)}</rdf:li></rdf:Alt></dc:description>
<dc:subject><rdf:Bag>${keywords(item).map((k) => `<rdf:li>${esc(k)}</rdf:li>`).join('')}</rdf:Bag></dc:subject>
<dc:creator><rdf:Seq><rdf:li>${esc(S.hotel_name)}</rdf:li></rdf:Seq></dc:creator>
<dc:rights><rdf:Alt><rdf:li xml:lang="x-default">© ${year} ${esc(S.hotel_name)}</rdf:li></rdf:Alt></dc:rights>
<photoshop:Credit>${esc(S.hotel_name)}</photoshop:Credit>
<photoshop:City>İstanbul</photoshop:City><photoshop:State>Şişli</photoshop:State><photoshop:Country>Türkiye</photoshop:Country>
<Iptc4xmpCore:Location>Mecidiyeköy</Iptc4xmpCore:Location>
<xmpRights:WebStatement>${S.site_url}/</xmpRights:WebStatement>
<exif:GPSLatitude>${dms(S.lat, 'N', 'S')}</exif:GPSLatitude><exif:GPSLongitude>${dms(S.lng, 'E', 'W')}</exif:GPSLongitude>
</rdf:Description></rdf:RDF></x:xmpmeta><?xpacket end="w"?>`;
}

const expected = new Set();            // üretilmesi gereken tüm dosya adları
const index = {};
const redirects = [];
let built = 0, skipped = 0;

for (const item of manifest) {
  const base = item.slug || PREFIX + item.id;   // slug: SEO adı (the-bold-hotel-<konum>-<konu>)
  const dir = path.join(OUT, item.folder);
  if (item.legacy) {
    for (const f of [item.legacy, ...(item.legacy_aliases ?? [])]) {
      const stem = f.replace(/\.(jpe?g)$/i, '');
      redirects.push([`/wp-content/uploads/2020/11/${f}`, `/media/${item.folder}/${base}.jpg`]);
      redirects.push([`/wp-content/uploads/2020/11/${stem}-*`, `/media/${item.folder}/${base}.jpg`]);
    }
  }
  if (!item.source) {                  // yalnızca eski, işlenmiş çıktı: indeks girdisini koru
    if (prevIndex[item.id]) {
      index[item.id] = { ...prevIndex[item.id], alt: { tr: item.tr, en: item.en }, focus: item.focus || prevIndex[item.id].focus, featured: !!item.featured, folder: item.folder };
      for (const w of prevIndex[item.id].variants) for (const e of ['avif', 'webp']) expected.add(`${base}-${w}.${e}`);
      expected.add(`${base}.jpg`);
    } else console.warn('EKSİK: işlenmiş çıktı ve kaynak yok →', item.id);
    continue;
  }
  const file = path.join(SRC_DIR, item.source);
  if (!fs.existsSync(file)) { console.warn('EKSİK kaynak:', item.source); continue; }
  const m = await sharp(file).metadata();
  const portrait = (m.orientation ?? 1) >= 5 ? m.width > m.height : m.height > m.width;
  const srcW = (m.orientation ?? 1) >= 5 ? m.height : m.width;
  const srcH = (m.orientation ?? 1) >= 5 ? m.width : m.height;
  // Dikey kareler uzun kenar 2400 px ile sınırlanır; yatay karelerde en geniş varyant 2400 px
  const limitW = portrait ? Math.round(2400 * srcW / srcH) : 2400;
  const maxW = Math.min(srcW, limitW);
  const widths = WIDTHS.filter((w) => w <= maxW);
  if (!widths.length || widths[widths.length - 1] < maxW && maxW < 480) widths.push(maxW);
  const canonW = Math.min(CANON, maxW);
  const canonH = Math.round(srcH * (canonW / srcW));
  const outs = [`${base}.jpg`, ...widths.flatMap((w) => ['avif', 'webp'].map((e) => `${base}-${w}.${e}`))];
  outs.forEach((f) => expected.add(f));
  index[item.id] = {
    src: `/media/${item.folder}/${base}.jpg`, base: `/media/${item.folder}/${base}`, width: canonW, height: canonH, variants: widths,
    focus: item.focus || '50% 50%', alt: { tr: item.tr, en: item.en }, featured: !!item.featured, folder: item.folder, score: item.score ?? null, credit: item.credit ?? null,
  };
  const srcTime = fs.statSync(file).mtimeMs;
  const need = (f) => FORCE || !fs.existsSync(path.join(dir, f)) || fs.statSync(path.join(dir, f)).size === 0 || fs.statSync(path.join(dir, f)).mtimeMs < srcTime;
  const todo = outs.filter(need);
  if (!todo.length && !FORCE_META) { skipped++; continue; }
  fs.mkdirSync(dir, { recursive: true });
  // Tek sefer çöz: yön düzelt, sRGB'ye çevir, en geniş varyanta indir; diğer boyutlar bu ara görüntüden türetilir
  const { data, info } = await sharp(file).rotate().toColourspace('srgb').removeAlpha()
    .resize({ width: maxW, withoutEnlargement: true, kernel: 'lanczos3' }).raw().toBuffer({ resolveWithObject: true });
  const fromRaw = () => sharp(data, { raw: { width: info.width, height: info.height, channels: info.channels } });
  for (const w of widths) {
    const sized = () => fromRaw().resize({ width: w, withoutEnlargement: true, kernel: 'lanczos3' }).sharpen(w < maxW ? { sigma: 0.45, m1: 0.4, m2: 0.8 } : undefined);
    if (need(`${base}-${w}.avif`)) await sized().avif(Q.avif).toFile(path.join(dir, `${base}-${w}.avif`));
    if (need(`${base}-${w}.webp`)) await sized().webp(Q.webp).toFile(path.join(dir, `${base}-${w}.webp`));
  }
  // Kanonik JPEG (yedek, og:image, sitemap): EXIF/GPS temizlenir, XMP (başlık, anahtar sözcükler, konum) yazılır
  if (need(`${base}.jpg`) || FORCE_META) await fromRaw().resize({ width: canonW, withoutEnlargement: true, kernel: 'lanczos3' }).jpeg(Q.jpeg).withXmp(xmp(item)).toFile(path.join(dir, `${base}.jpg`));
  built++;
  process.stdout.write('.');
}

// Manifestte olmayan eski çıktıları temizle (rooms/ ve hotel/ altında, yalnızca bu hattın adlandırdığı dosyalar)
let pruned = 0;
const walk = (d) => fs.existsSync(d) ? fs.readdirSync(d, { withFileTypes: true }).flatMap((e) => e.isDirectory() ? walk(path.join(d, e.name)) : [path.join(d, e.name)]) : [];
for (const f of [...walk(path.join(OUT, 'rooms')), ...walk(path.join(OUT, 'hotel'))]) {
  const n = path.basename(f);
  if (n.startsWith(FAMILY) && !expected.has(n)) { fs.rmSync(f); pruned++; }
}
for (const sub of ['rooms', 'hotel']) for (const d of fs.existsSync(path.join(OUT, sub)) ? fs.readdirSync(path.join(OUT, sub)) : []) {
  const p = path.join(OUT, sub, d);
  if (fs.statSync(p).isDirectory() && walk(p).length === 0) fs.rmSync(p, { recursive: true });
}

fs.writeFileSync(indexFile, JSON.stringify(index, null, 2) + '\n');
const conf = redirects.map(([from, to]) => {
  const rx = '^' + from.slice(1).replace(/[.]/g, '\\.').replace('\\.*', '.*').replace('-*', '-.*') + '$';
  return `RewriteRule ${rx} ${to} [R=301,L,NC]`;
}).join('\n');
fs.writeFileSync(path.resolve(root, '../ops/htaccess/redirects-media.conf'), '# Otomatik üretildi: scripts/build-media.mjs\n' + conf + '\n');
const bytes = [...expected].reduce((a, n) => { const hit = walk(OUT).find((p) => path.basename(p) === n); return a + (hit ? fs.statSync(hit).size : 0); }, 0);
console.log(`\n${Object.keys(index).length} görsel · ${built} üretildi, ${skipped} güncel, ${pruned} eski dosya silindi · yayın boyutu ${(bytes / 1048576).toFixed(1)} MB`);
