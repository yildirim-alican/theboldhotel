// Faz 0 envanteri: canlı WordPress sitesini sitemap'ten tarar; her URL için durum kodu, title, description,
// H1–H3, canonical, görseller (src+alt) ve iç linkleri ../legacy/inventory.json'a yazar.
// Kullanım: node scripts/crawl-legacy.mjs [https://www.theboldhotel.com] [--max 500]
import fs from 'node:fs';
import path from 'node:path';
import { parse } from 'node-html-parser';

const SITE = (process.argv[2] && !process.argv[2].startsWith('--') ? process.argv[2] : 'https://www.theboldhotel.com').replace(/\/$/, '');
const MAX = Number(process.argv[process.argv.indexOf('--max') + 1]) || 500;
const UA = 'TBH-Migration-Inventory/1.0 (+site owner audit)';
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function fetchText(url) {
  const r = await fetch(url, { headers: { 'User-Agent': UA }, redirect: 'manual' });
  return { status: r.status, location: r.headers.get('location'), text: r.status === 200 ? await r.text() : '' };
}
async function sitemapUrls(url, seen = new Set()) {
  if (seen.has(url)) return []; seen.add(url);
  const { text } = await fetchText(url);
  const locs = [...text.matchAll(/<loc>\s*([^<\s]+)\s*<\/loc>/g)].map((m) => m[1]);
  const out = [];
  for (const l of locs) out.push(...(l.endsWith('.xml') ? await sitemapUrls(l, seen) : [l]));
  return out;
}

const queue = new Set(await sitemapUrls(`${SITE}/sitemap_index.xml`).catch(() => []));
queue.add(`${SITE}/`);
const done = new Map();
for (const url of queue) {
  if (done.size >= MAX) break;
  if (done.has(url)) continue;
  const { status, location, text } = await fetchText(url);
  const rec = { url, status, location };
  if (text) {
    const root = parse(text);
    rec.title = root.querySelector('title')?.text.trim();
    rec.description = root.querySelector('meta[name="description"]')?.getAttribute('content');
    rec.canonical = root.querySelector('link[rel="canonical"]')?.getAttribute('href');
    rec.robots = root.querySelector('meta[name="robots"]')?.getAttribute('content');
    rec.h = ['h1', 'h2', 'h3'].flatMap((t) => root.querySelectorAll(t).map((h) => `${t}: ${h.text.trim().replace(/\s+/g, ' ')}`));
    rec.images = root.querySelectorAll('img').map((i) => ({ src: i.getAttribute('src'), alt: i.getAttribute('alt') ?? null }));
    rec.links = [...new Set(root.querySelectorAll('a[href]').map((a) => a.getAttribute('href')))];
    rec.wordCount = root.querySelector('body')?.text.split(/\s+/).filter(Boolean).length;
    for (const href of rec.links) {
      try { const u = new URL(href, url); u.hash = ''; if (u.origin === SITE && !/\.(jpe?g|png|webp|pdf|zip)$/i.test(u.pathname)) queue.add(u.href); } catch {}
    }
  }
  done.set(url, rec);
  process.stdout.write(`${status} ${url}\n`);
  await sleep(400); // siteye nazik ol
}
const file = path.resolve(import.meta.dirname, '../../legacy/inventory.json');
fs.writeFileSync(file, JSON.stringify([...done.values()], null, 2));
const broken = [...done.values()].filter((r) => r.status >= 400);
console.log(`\n${done.size} URL → ${file}\nKırık: ${broken.length}`);
broken.forEach((b) => console.log('  ', b.status, b.url));
