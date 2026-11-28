// Blog göçü 2. adım: legacy/posts.json + blog-merge-plan.json → src/data/seed/{posts,policies,blog-redirects}.json
// - Kanonik yazılar aynı URL'de kalır; birleştirilen yazıların özgün H2 bölümleri eklenir.
// - Doğrulanmamış iddialar içeren paragraf/maddeler çıkarılır ve kayda geçer.
// - Görseller SEO adlı medya kimliklerine eşlenir; iç linkler yeni hedeflere yazılır.
import fs from 'node:fs';
import path from 'node:path';
import { parse } from 'node-html-parser';

const ROOT = path.resolve(import.meta.dirname, '../..');
const SEED = path.resolve(import.meta.dirname, '../src/data/seed');
const legacy = JSON.parse(fs.readFileSync(path.join(ROOT, 'legacy/posts.json'), 'utf8'));
const plan = JSON.parse(fs.readFileSync(path.join(import.meta.dirname, 'blog-merge-plan.json'), 'utf8'));
const dedupe = JSON.parse(fs.readFileSync(path.join(ROOT, 'legacy/blog-images-dedupe.json'), 'utf8'));
const media = JSON.parse(fs.readFileSync(path.join(SEED, 'media.json'), 'utf8'));
const bySlug = Object.fromEntries(legacy.map((p) => [p.slug, p]));
const claimRx = new RegExp(plan.unverified_claims.patterns.join('|'), 'iu');
const MAX_WORDS = 1500;

// ---- Görsel eşleme: eski dosya → medya kimliği
const legacyToMedia = Object.fromEntries(media.filter((m) => m.legacy).map((m) => [m.legacy, m.id]));
function mediaFor(file) {
  if (legacyToMedia[file]) return legacyToMedia[file];
  const d = dedupe[file];
  if (!d) return null;
  if (d.match) return d.match;
  if (d.dupOf) return mediaFor(d.dupOf);
  return null; // stok / ekran görüntüsü / otele ait olmayan → taşınmaz
}

// ---- Link haritası (eski yol → yeni yol)
const linkMap = { '/sislide-suit-otel-konforu-the-bold-hotelin-ayricaliklari/': null, '/iletisim': '/iletisim/', '/?page_id=243': '/iletisim/' };
const redirects = [];
for (const c of plan.clusters) {
  const target = `/the-bold-hotel/${c.keep}/`;
  linkMap['/sislide-suit-otel-konforu-the-bold-hotelin-ayricaliklari/'] ??= c.keep === 'sislide-suit-otel-konforu-the-bold-hotelin-ayricaliklari' ? target : null;
  for (const s of [...c.merge, ...(c.redirect ?? [])]) { linkMap[`/the-bold-hotel/${s}/`] = target; redirects.push({ source: `/the-bold-hotel/${s}/`, target, code: 301, note: `Blog birleştirme (${c.id})` }); }
}
for (const [target, slugs] of Object.entries(plan.redirect_to_page)) for (const s of slugs) {
  linkMap[`/the-bold-hotel/${s}/`] = target; redirects.push({ source: `/the-bold-hotel/${s}/`, target, code: 301, note: 'Anasayfa/oda sayfası ile çakışan genel yazı' });
}
const fixLink = (href) => {
  if (/^(tel:|https?:\/\/\+)/i.test(href)) { const d = href.replace(/\D/g, '').replace(/^0/, '90'); return `tel:+${d.startsWith('90') ? d : '90' + d}`; }
  if (/api\.whatsapp\.com|wa\.me/.test(href)) return 'https://wa.me/905421743434';
  const clean = href.split('#')[0];
  if (clean in linkMap && linkMap[clean]) return linkMap[clean];
  if (/^\/[^/]+\/?$/.test(clean) && !clean.endsWith('/') && !clean.includes('.')) return clean + '/';
  return href;
};

// ---- HTML yardımcıları
const words = (html) => parse(html).text.split(/\s+/).filter(Boolean).length;
const tokens = (s) => new Set(s.toLocaleLowerCase('tr').replace(/[^a-zçğıöşü0-9 ]/g, ' ').split(/\s+/).filter((w) => w.length > 3));
const sim = (a, b) => { const A = tokens(a), B = tokens(b); const n = [...A].filter((x) => B.has(x)).length; return n / Math.max(1, Math.min(A.size, B.size)); };
function sections(html) {
  const parts = html.split(/(?=<h2>)/);
  const intro = parts[0].startsWith('<h2>') ? '' : parts.shift();
  return { intro, secs: parts.map((p) => ({ h: parse(p.match(/<h2>(.*?)<\/h2>/)?.[1] ?? '').text.trim(), html: p })) };
}

function filterClaims(html, removed, slug) {
  const root = parse(`<div>${html}</div>`).firstChild;
  for (const el of [...root.childNodes]) {
    if (el.nodeType !== 1) continue;
    const tag = el.tagName.toLowerCase();
    if (tag === 'ul' || tag === 'ol') {
      for (const li of el.querySelectorAll('li')) if (claimRx.test(li.text)) { removed.push({ slug, text: li.text.trim() }); li.remove(); }
      if (!el.querySelectorAll('li').length) el.remove();
    } else if (tag === 'p') {
      const lines = el.innerHTML.split(/<br\s*\/?>/i);
      const keep = lines.filter((l) => { const t = parse(l).text; if (claimRx.test(t)) { removed.push({ slug, text: t.trim() }); return false; } return true; });
      if (!keep.some((l) => parse(l).text.trim())) el.remove(); else el.innerHTML = keep.join('<br>');
    } else if (!/^h[2-4]$/.test(tag) && claimRx.test(el.text)) { removed.push({ slug, text: el.text.trim().slice(0, 300) }); el.remove(); }
  }
  // İçeriği tamamen boşalan başlıkları kaldır
  return root.innerHTML.replace(/<h([234])>[^<]*<\/h\1>(?=\s*(<h[234]>|$))/g, '');
}

function rewrite(html, post, usedMedia) {
  return html
    .replace(/<img data-legacy="(\d+)">/g, (_, i) => {
      const id = mediaFor(post.images[+i]?.file);
      if (!id || usedMedia.has(id)) return '';
      usedMedia.add(id);
      return `<img data-media="${id}">`;
    })
    .replace(/href="([^"]+)"/g, (_, h) => `href="${fixLink(h)}"`)
    .replace(/<p>\s*<\/p>/g, '');
}

// ---- Kümeler
const posts = [];
const removedAll = [];
for (const c of plan.clusters) {
  const base = bySlug[c.keep];
  if (!base) throw new Error('Kanonik yazı bulunamadı: ' + c.keep);
  const used = new Set([c.cover]);
  const removed = [];
  const { intro, secs } = sections(base.body);
  let body = filterClaims(rewrite(intro, base, used), removed, base.slug);
  const headings = [];
  for (const s of secs) { body += filterClaims(rewrite(s.html, base, used), removed, base.slug); headings.push(s.h); }
  const mergedFrom = [];
  for (const slug of c.merge) {
    const p = bySlug[slug]; if (!p) continue;
    mergedFrom.push(slug);
    let added = 0;
    for (const s of sections(p.body).secs) {
      if (added >= 2 || words(body) > MAX_WORDS) break;
      if (!s.h || /sonuç|neden the bold|iletişim|rezervasyon için|hemen/i.test(s.h)) continue;
      if (headings.some((h) => sim(h, s.h) > 0.5)) continue;
      const add = filterClaims(rewrite(s.html, p, used), removed, slug);
      if (words(add) < 60) continue;
      body += add; headings.push(s.h); added++;
    }
  }
  body = body.replace(/<h2>[^<]*<\/h2>\s*$/g, '').trim();
  removedAll.push(...removed);
  posts.push({
    slug: base.slug, url: base.url, kind: 'guide', cluster: c.id,
    title: c.title, seo_title: c.seo_title, description: c.description,
    published: base.published, modified: mergedFrom.length || removed.length ? new Date().toISOString() : base.modified,
    cover: c.cover, related_route: c.related_route,
    words: words(body), merged_from: mergedFrom, removed_claims: removed.length,
    review_status: 'editor_review', body,
  });
  console.log(`✓ ${c.id.padEnd(12)} ${base.slug.slice(0, 60).padEnd(60)} ${String(words(body)).padStart(5)} kelime · +${mergedFrom.length} birleşen · -${removed.length} iddia`);
}

const policies = legacy.filter((p) => p.kind === 'policy').map((p) => ({
  slug: p.slug, url: `/politikalar/${p.slug}/`, legacy_url: p.url, title: p.title,
  published: p.published, modified: p.modified, body: p.body.replace(/href="([^"]+)"/g, (_, h) => `href="${fixLink(h)}"`),
}));

fs.writeFileSync(path.join(SEED, 'posts.json'), JSON.stringify(posts, null, 2) + '\n');
fs.writeFileSync(path.join(SEED, 'policies.json'), JSON.stringify(policies, null, 2) + '\n');
fs.writeFileSync(path.join(SEED, 'blog-redirects.json'), JSON.stringify(redirects, null, 2) + '\n');
fs.writeFileSync(path.join(ROOT, 'legacy/removed-claims.json'), JSON.stringify(removedAll, null, 2) + '\n');
console.log(`\n${posts.length} kanonik yazı, ${redirects.length} yönlendirme, ${policies.length} politika, ${removedAll.length} çıkarılan iddia (legacy/removed-claims.json)`);
const all = new Set(legacy.filter((p) => p.kind === 'post').map((p) => p.slug));
const covered = new Set([...posts.map((p) => p.slug), ...redirects.map((r) => r.source.split('/')[2])]);
const missing = [...all].filter((s) => !covered.has(s));
if (missing.length) { console.error('KAPSANMAYAN YAZI:', missing); process.exit(1); }
console.log('Kapsam: 33/33 eski yazı ya yayında ya da 301 ile yönlendirilmiş ✓');
