// CI: panelin export API'sinden içerik çeker → src/data/generated/site.json (+ redirects.json).
// Ortam: PANEL_URL (ör. https://www.theboldhotel.com), EXPORT_TOKEN. Tanımlı değilse seed ile devam eder.
import fs from 'node:fs';
import path from 'node:path';
import { applyPanelMedia } from './panel-media.mjs';

const base = process.env.PANEL_URL, token = process.env.EXPORT_TOKEN;
const out = path.resolve(import.meta.dirname, '../src/data/generated');
fs.mkdirSync(out, { recursive: true });
if (!base || !token) { console.log('PANEL_URL/EXPORT_TOKEN yok → seed verisi kullanılacak.'); process.exit(0); }

async function get(what) {
  const r = await fetch(`${base.replace(/\/$/, '')}/api/export?what=${what}`, { headers: { Authorization: `Bearer ${token}` } });
  if (!r.ok) throw new Error(`export ${what}: HTTP ${r.status}`);
  return r.json();
}
const site = await get('site');
for (const k of ['settings', 'languages', 'routes', 'pages', 'rooms']) if (!site[k]) throw new Error(`export eksik alan: ${k}`);
fs.writeFileSync(path.join(out, 'site.json'), JSON.stringify(site, null, 2));
fs.writeFileSync(path.join(out, 'redirects.json'), JSON.stringify(await get('redirects'), null, 2));
fs.writeFileSync(path.join(out, 'posts.json'), JSON.stringify(await get('posts'), null, 2));
fs.writeFileSync(path.join(out, 'posts.en.json'), JSON.stringify(await get('posts-en'), null, 2));
const uploads = await applyPanelMedia(path.resolve(import.meta.dirname, '..'), await get('media'), async (id) => {
  const r = await fetch(`${base.replace(/\/$/, '')}/api/export?what=upload&id=${encodeURIComponent(id)}`, { headers: { Authorization: `Bearer ${token}` } });
  if (!r.ok) throw new Error(`export upload ${id}: HTTP ${r.status}`);
  return Buffer.from(await r.arrayBuffer());
});
console.log(`Panelden yüklenen fotoğraf: ${uploads}`);
console.log(`İçerik çekildi: ${site.routes.length} rota, ${site.languages.filter((l) => l.active).length} aktif dil.`);
