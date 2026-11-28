// llms.txt format kontrolü (llmstxt.org): H1 ile başlar, ardından > özet, ## bölümler, mutlak linkler,
// ve içindeki tüm site linkleri dist'te mevcut olmalı.
import fs from 'node:fs';
import path from 'node:path';

const DIST = path.resolve(import.meta.dirname, '../dist');
const SITE = 'https://www.theboldhotel.com';
const targets = [];
(function walk(d) { for (const f of fs.readdirSync(d)) { const p = path.join(d, f); fs.statSync(p).isDirectory() ? walk(p) : /^llms(-full)?\.txt$/.test(f) && targets.push(p); } })(DIST);
const errors = [];
for (const file of targets) {
  const rel = path.relative(DIST, file).replace(/\\/g, '/');
  const lines = fs.readFileSync(file, 'utf8').split('\n');
  if (!lines[0].startsWith('# ')) errors.push(`${rel}: ilk satır "# " ile başlamalı`);
  if (!lines.find((l) => l.startsWith('> '))) errors.push(`${rel}: "> " özet satırı yok`);
  if (!lines.some((l) => l.startsWith('## '))) errors.push(`${rel}: ## bölüm yok`);
  for (const [, href] of fs.readFileSync(file, 'utf8').matchAll(/\]\((https?:[^)]+)\)/g)) {
    if (!href.startsWith(SITE)) continue;
    const p = href.slice(SITE.length);
    const local = path.join(DIST, p.endsWith('/') ? p + 'index.html' : p);
    if (!fs.existsSync(local)) errors.push(`${rel}: kırık link ${href}`);
  }
}
if (!targets.length) errors.push('llms.txt bulunamadı');
if (errors.length) { errors.forEach((e) => console.error('HATA', e)); process.exit(1); }
console.log(`check-llms: ${targets.length} dosya geçerli ✓`);
