// hreflang karşılıklılık testi: A sayfası B'yi alternatif gösteriyorsa B de A'yı göstermeli; x-default zorunlu;
// her hedef URL dist'te gerçekten var olmalı.
import fs from 'node:fs';
import path from 'node:path';
import { parse } from 'node-html-parser';

const DIST = path.resolve(import.meta.dirname, '../dist');
const SITE = 'https://www.theboldhotel.com';
const pages = new Map();
(function walk(d) { for (const f of fs.readdirSync(d)) { const p = path.join(d, f); if (fs.statSync(p).isDirectory()) walk(p); else if (f === 'index.html') {
  const url = SITE + '/' + path.relative(DIST, path.dirname(p)).replace(/\\/g, '/') + (path.dirname(p) === DIST ? '' : '/');
  const root = parse(fs.readFileSync(p, 'utf8'));
  if (root.querySelector('meta[http-equiv="refresh"]')) continue;   // kök adresin yönlendirme sayfası
  const alts = Object.fromEntries(root.querySelectorAll('link[rel="alternate"][hreflang]').map((l) => [l.getAttribute('hreflang'), l.getAttribute('href')]));
  pages.set(url.replace(/\/\/$/, '/'), alts);
} } })(DIST);

const errors = [];
for (const [url, alts] of pages) {
  if (!alts['x-default']) errors.push(`${url}: x-default yok`);
  const self = Object.entries(alts).find(([k, v]) => k !== 'x-default' && v === url);
  if (!self) errors.push(`${url}: kendine hreflang yok`);
  for (const [lang, href] of Object.entries(alts)) {
    if (!pages.has(href)) { errors.push(`${url}: ${lang} hedefi yok → ${href}`); continue; }
    if (lang !== 'x-default' && !Object.values(pages.get(href)).includes(url)) errors.push(`${url} → ${href} (${lang}) karşılıksız`);
  }
}
if (errors.length) { errors.forEach((e) => console.error('HATA', e)); process.exit(1); }
console.log(`check-hreflang: ${pages.size} sayfa, karşılıklılık %100 ✓`);
