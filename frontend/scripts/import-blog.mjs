// Blog göçü 1. adım: canlı WordPress yazılarını çeker, içeriği temizler, ../legacy/posts.json'a yazar.
// Görseller ayrıca ../legacy/blog-images/ altına indirilir (yeniden adlandırma migrate-blog-images ile).
// Kullanım: node scripts/import-blog.mjs
import fs from 'node:fs';
import path from 'node:path';
import { parse } from 'node-html-parser';

const ROOT = path.resolve(import.meta.dirname, '../..');
const inv = JSON.parse(fs.readFileSync(path.join(ROOT, 'legacy/inventory.json'), 'utf8'));
const isPost = (p) => (p.startsWith('/the-bold-hotel/') || p.startsWith('/uncategorized/')) && p.split('/').filter(Boolean).length === 2;
const posts = inv.filter((r) => r.status === 200 && isPost(new URL(r.url).pathname));
const UA = 'TBH-Migration-Inventory/1.0 (+site owner audit)';
const imgDir = path.join(ROOT, 'legacy/blog-images');
fs.mkdirSync(imgDir, { recursive: true });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

// İzin verilen etiketler; Divi/WP sınıfları, stil ve script atılır.
const ALLOWED = new Set(['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'a', 'blockquote', 'img', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'br']);
function clean(node, images) {
  let out = '';
  for (const c of node.childNodes) {
    if (c.nodeType === 3) { out += c.text; continue; }
    if (c.nodeType !== 1) continue;
    let tag = c.tagName.toLowerCase();
    if (['script', 'style', 'noscript', 'iframe', 'form', 'button'].includes(tag)) continue;
    if (tag === 'h1') tag = 'h2'; // yazı içi H1'ler → H2 (sayfada tek H1)
    if (tag === 'h5' || tag === 'h6') tag = 'h4';
    const inner = clean(c, images);
    if (!ALLOWED.has(tag)) { out += inner; continue; }
    if (tag === 'img') {
      const src = c.getAttribute('data-src') || c.getAttribute('src');
      if (src && !src.startsWith('data:')) { images.push({ src, alt: c.getAttribute('alt') || '' }); out += `<img data-legacy="${images.length - 1}">`; }
      continue;
    }
    if (tag === 'a') {
      const href = (c.getAttribute('href') || '').replace(/^https?:\/\/(www\.)?theboldhotel\.com/, '');
      if (!href || href.includes('imunify') || href.startsWith('#')) { out += inner; continue; }
      out += `<a href="${href.replace(/"/g, '&quot;')}">${inner}</a>`;
      continue;
    }
    if (!inner.trim() && !['br', 'td', 'th'].includes(tag)) continue;
    out += tag === 'br' ? '<br>' : `<${tag}>${inner}</${tag}>`;
  }
  return out;
}

const out = [];
for (const p of posts) {
  const html = await (await fetch(p.url, { headers: { 'User-Agent': UA } })).text();
  const root = parse(html);
  const content = root.querySelector('.entry-content');
  const images = [];
  const body = clean(content, images).replace(/\s+/g, ' ').replace(/> </g, '><').trim();
  const meta = (n) => root.querySelector(`meta[property="${n}"]`)?.getAttribute('content') ?? null;
  const featured = meta('og:image');
  if (featured && !images.some((i) => i.src === featured)) images.unshift({ src: featured, alt: '', featured: true });
  else if (featured) images.find((i) => i.src === featured).featured = true;
  for (const img of images) {
    const name = decodeURIComponent(new URL(img.src, p.url).pathname.split('/').pop());
    img.file = name;
    const dest = path.join(imgDir, name);
    if (!fs.existsSync(dest)) {
      const r = await fetch(new URL(img.src, p.url), { headers: { 'User-Agent': UA } });
      if (r.ok) fs.writeFileSync(dest, Buffer.from(await r.arrayBuffer()));
      else img.missing = r.status;
    }
  }
  const slug = new URL(p.url).pathname.split('/').filter(Boolean)[1];
  const text = parse(body).text;
  out.push({
    slug, url: new URL(p.url).pathname, kind: new URL(p.url).pathname.startsWith('/uncategorized/') ? 'policy' : 'post',
    title: root.querySelector('h1.entry-title')?.text.trim(),
    seo_title: p.title, description: p.description,
    published: meta('article:published_time'), modified: meta('article:modified_time'),
    words: text.split(/\s+/).filter(Boolean).length,
    headings: [...body.matchAll(/<h[234]>(.*?)<\/h[234]>/g)].map((m) => parse(m[1]).text.trim()),
    internal_links: [...body.matchAll(/href="(\/[^"]*)"/g)].map((m) => m[1]),
    images, body,
  });
  process.stdout.write(`✓ ${slug} (${out.at(-1).words} kelime, ${images.length} görsel)\n`);
  await sleep(500);
}
out.sort((a, b) => (a.published < b.published ? -1 : 1));
fs.writeFileSync(path.join(ROOT, 'legacy/posts.json'), JSON.stringify(out, null, 2));
console.log(`\n${out.length} yazı → legacy/posts.json`);
