// Sayfa sitemap'i: her URL için yalnızca gerçekten var olan dil alternatifleri + x-default (saf XML, XSLT yok).
import { routes, languages, pathIn, absUrl, xDefaultLang, defaultLang, posts, postsEn, enOfTr, policies } from '../lib/data';
import { textResponse } from '../lib/llms';
import { legalPages, legalPath, LEGAL_UPDATED } from '../data/legal';

const entry = (loc: string, lastmod: string, alts: Record<string, string>) => {
  const idx = languages.filter((l) => l.indexable && alts[l.code]);
  const xd = alts[xDefaultLang] ?? alts[defaultLang];
  return ['  <url>', `    <loc>${absUrl(loc)}</loc>`, `    <lastmod>${lastmod.slice(0, 10)}</lastmod>`,
    ...idx.map((a) => `    <xhtml:link rel="alternate" hreflang="${a.hreflang}" href="${absUrl(alts[a.code])}"/>`),
    `    <xhtml:link rel="alternate" hreflang="x-default" href="${absUrl(xd)}"/>`, '  </url>'].join('\n');
};

export const GET = () => {
  const today = new Date().toISOString();
  const out: string[] = [];
  for (const r of routes) {
    const alts = Object.fromEntries(languages.map((l) => [l.code, pathIn(r.key, l.code)]).filter(([, p]) => p)) as Record<string, string>;
    for (const l of languages.filter((x) => x.indexable && alts[x.code])) {
      const lastmod = r.key === 'blog' && posts[0] ? posts[0].modified : today;
      out.push(entry(alts[l.code], lastmod, alts));
    }
  }
  for (const p of posts) { const e = enOfTr(p.slug); out.push(entry(p.url, p.modified, e ? { tr: p.url, en: e.url } : { tr: p.url })); }
  for (const p of postsEn) { const t = posts.find((x) => x.slug === p.tr_slug); out.push(entry(p.url, p.modified, t ? { tr: t.url, en: p.url } : { en: p.url })); }
  for (const p of policies) out.push(entry(p.url, p.modified ?? today, { tr: p.url }));
  for (const p of legalPages) {
    const alts = { tr: legalPath(p.id, 'tr'), en: legalPath(p.id, 'en') };
    out.push(entry(alts.tr, LEGAL_UPDATED, alts), entry(alts.en, LEGAL_UPDATED, alts));
  }
  return textResponse(`<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
${out.join('\n')}
</urlset>
`, 'application/xml; charset=utf-8');
};
