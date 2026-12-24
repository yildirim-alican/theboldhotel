// Derleme sonrası SEO denetimi (CI'da build'i düşürür): dist/ içindeki her HTML sayfası için
// title 50–60, description 140–160, tek H1, canonical, og:image, alt metin, viewport zoom, JSON-LD geçerliliği.
import fs from 'node:fs';
import path from 'node:path';
import { parse } from 'node-html-parser';

const DIST = path.resolve(import.meta.dirname, '../dist');
const files = [];
(function walk(d) { for (const f of fs.readdirSync(d)) { const p = path.join(d, f); fs.statSync(p).isDirectory() ? walk(p) : p.endsWith('.html') && files.push(p); } })(DIST);

const CJK = /[぀-ヿ㐀-鿿가-힯]/;
const errors = [], warns = [];
const titles = new Map();
for (const file of files) {
  const rel = '/' + path.relative(DIST, file).replace(/\\/g, '/').replace(/index\.html$/, '');
  if (rel.startsWith('/404')) continue;
  const root = parse(fs.readFileSync(file, 'utf8'));
  if (root.querySelector('meta[http-equiv="refresh"]')) continue;   // kök adresin yönlendirme sayfası
  const err = (m) => errors.push(`${rel}: ${m}`);
  const title = root.querySelector('title')?.text.trim() ?? '';
  const desc = root.querySelector('meta[name="description"]')?.getAttribute('content') ?? '';
  const cjk = CJK.test(title);
  const [tMin, tMax, dMin, dMax] = cjk ? [20, 32, 60, 90] : [50, 60, 140, 160];
  if (title.length < tMin || title.length > tMax) err(`title ${title.length} karakter (beklenen ${tMin}–${tMax}): "${title}"`);
  if (desc.length < dMin || desc.length > dMax) err(`description ${desc.length} karakter (beklenen ${dMin}–${dMax})`);
  if (titles.has(title)) err(`title tekrarı: ${titles.get(title)}`); else titles.set(title, rel);
  const h1 = root.querySelectorAll('h1');
  if (h1.length !== 1) err(`${h1.length} adet H1 (beklenen 1)`);
  const canon = root.querySelector('link[rel="canonical"]')?.getAttribute('href') ?? '';
  if (!canon.endsWith(rel)) err(`canonical kendini göstermiyor: ${canon}`);
  if (!root.querySelector('meta[property="og:image"]')) err('og:image yok');
  if (!root.querySelector('html')?.getAttribute('lang')) err('<html lang> yok');
  const vp = root.querySelector('meta[name="viewport"]')?.getAttribute('content') ?? '';
  if (/user-scalable\s*=\s*(0|no)|maximum-scale\s*=\s*1(\.0)?\b/.test(vp)) err('viewport zoom engelliyor');
  for (const img of root.querySelectorAll('img')) {
    if (!img.hasAttribute('alt')) err(`alt yok: ${img.getAttribute('src')}`);
    if (!img.getAttribute('width') || !img.getAttribute('height')) err(`width/height yok: ${img.getAttribute('src')}`);
    const src = img.getAttribute('src') ?? '';
    if (/\/(wp-content|uploads)\//.test(src) || /whatsapp-image|[A-Za-z0-9]{12}\.jpe?g$/i.test(src)) err(`SEO'suz görsel adı: ${src}`);
  }
  for (const f of root.querySelectorAll('iframe')) if (!f.getAttribute('title')) err('iframe title yok');
  for (const a of root.querySelectorAll('a[href]')) {
    const h = a.getAttribute('href');
    if (/^https?:\/\/\+/.test(h) || /page_id=|imunify|xmlrpc/.test(h)) err(`bozuk/yasak link: ${h}`);
  }
  for (const s of root.querySelectorAll('script[type="application/ld+json"]')) {
    try { const j = JSON.parse(s.text); if (!j['@graph']?.some((n) => [].concat(n['@type']).includes('Hotel'))) warns.push(`${rel}: JSON-LD'de Hotel yok`); }
    catch (e) { err('JSON-LD parse hatası: ' + e.message); }
  }
}
// Sitemap: XSLT olmamalı
for (const f of ['sitemap-index.xml', 'sitemap-pages.xml', 'sitemap-images.xml']) {
  const p = path.join(DIST, f);
  if (!fs.existsSync(p)) errors.push(`${f} yok`);
  else if (/xml-stylesheet/.test(fs.readFileSync(p, 'utf8'))) errors.push(`${f}: XSLT stylesheet referansı var`);
}
warns.forEach((w) => console.warn('UYARI', w));
if (errors.length) { errors.forEach((e) => console.error('HATA', e)); console.error(`\ncheck-seo: ${errors.length} hata / ${files.length} sayfa`); process.exit(1); }
console.log(`check-seo: ${files.length} HTML sayfası temiz ✓`);
