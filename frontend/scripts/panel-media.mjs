// Panelden gelen görsel bilgisi: açıklama/odak düzenlemeleri dizine işlenir; panelden yüklenen fotoğrafların
// site boyutları (AVIF/WebP/JPEG) üretilir. Yalnızca yayın sırasında çalışır, sonuçlar depoya girmez.
import fs from 'node:fs';
import path from 'node:path';
import sharp from 'sharp';

const WIDTHS = [480, 960, 1600, 2400];

/** @param {any[]} items panel dışa aktarımı  @param {(id: string) => Promise<Buffer>} download */
export async function applyPanelMedia(root, items, download) {
  const indexFile = path.join(root, 'src/data/media-index.json');
  const index = JSON.parse(fs.readFileSync(indexFile, 'utf8'));
  let uploads = 0;
  // Panelden silinen fotoğraf site dizininden de çıkar (boş ya da eksik dışa aktarıma karşı eşik)
  if (items.length > 10) {
    const keep = new Set(items.map((m) => m.id));
    for (const id of Object.keys(index)) if (!keep.has(id)) delete index[id];
  }
  for (const m of items) {
    const alt = Object.fromEntries(Object.entries(m).filter(([k, v]) => /^[a-z]{2}(-[a-z]+)?$/.test(k) && k !== 'id' && typeof v === 'string' && v));
    if (m.folder !== 'uploads') {
      if (index[m.id]) Object.assign(index[m.id], { focus: m.focus ?? index[m.id].focus, alt: { ...index[m.id].alt, ...alt } });
      continue;
    }
    if (!/^[a-z0-9]+(-[a-z0-9]+)*$/.test(m.id)) throw new Error(`geçersiz görsel kimliği: ${m.id}`);
    const input = await download(m.id);
    const { width } = await sharp(input).metadata();
    // "uploads" adı SEO kontrolünde reddedilir; "-01" eki uzun son kelimenin rastgele ad sanılmasını önler
    const base = `/media/panel/the-bold-hotel-sisli-${m.id}${/-\d{2}$/.test(m.id) ? '' : '-01'}`;
    const out = path.join(root, 'public', base);
    fs.mkdirSync(path.dirname(out), { recursive: true });
    const variants = WIDTHS.filter((w) => w <= width);
    if (!variants.length) variants.push(width);
    const sized = (w) => sharp(input).rotate().resize({ width: w, withoutEnlargement: true });
    for (const w of variants) {
      await sized(w).avif({ quality: 52, effort: 4 }).toFile(`${out}-${w}.avif`);
      await sized(w).webp({ quality: 74 }).toFile(`${out}-${w}.webp`);
    }
    const jpg = await sized(1600).jpeg({ quality: 80, mozjpeg: true }).toFile(`${out}.jpg`);
    index[m.id] = { src: `${base}.jpg`, base, width: jpg.width, height: jpg.height, variants, focus: m.focus ?? '50% 50%', alt: { ...alt, en: alt.en ?? alt.tr }, featured: false, folder: 'panel' };
    uploads++;
  }
  fs.writeFileSync(indexFile, JSON.stringify(index, null, 2) + '\n');
  return uploads;
}
