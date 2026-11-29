// Görsel sitemap'i: kanonik /media/... JPEG URL'leri sayfalarıyla eşlenir.
import { routes, languages, pathIn, absUrl, rooms, media, posts, postsEn } from '../lib/data';
import { textResponse } from '../lib/llms';
export const HOME_IMAGES = ['giris-kapisi-aksam-01', 'lobi-resepsiyon-altin-isik-01', 'deluxe-oda-kadife-koltuklar-01', 'lobi-resepsiyon-03', 'lobi-resepsiyon-02', 'jakuzili-lux-suit-yatak-ve-jakuzi-01', 'deluxe-oda-sehir-manzarali-yatak-01', 'lobi-merdiven-01', 'standart-oda-yatak-genis-01', 'lobi-oturma-salonu-02', 'jakuzili-lux-suit-romantik-jakuzi-02', 'giris-kapisi-aksam-01'];
const x = (t: string) => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const urlBlock = (loc: string, ids: string[], lang = 'tr') => {
  const valid = [...new Set(ids)].filter((i) => media[i]);
  return valid.length ? ['  <url>', `    <loc>${absUrl(loc)}</loc>`, ...valid.map((i) => `    <image:image><image:loc>${absUrl(media[i].src)}</image:loc><image:title>${x((media[i].alt[lang] ?? media[i].alt.en).split(' – ')[0])}</image:title><image:caption>${x(media[i].alt[lang] ?? media[i].alt.en)}</image:caption></image:image>`), '  </url>'].join('\n') : '';
};
export const GET = () => {
  const out: string[] = [];
  for (const r of routes) for (const l of languages.filter((x) => x.indexable)) {
    const p = pathIn(r.key, l.code);
    if (!p) continue;
    const ids = r.key === 'home' ? HOME_IMAGES : r.template === 'room' ? rooms.find((x) => x.id === r.room)!.images : r.template === 'gallery' ? Object.keys(media) : [];
    out.push(urlBlock(p, ids, l.code));
  }
  for (const p of [...posts, ...postsEn]) out.push(urlBlock(p.url, [p.cover, ...[...p.body.matchAll(/data-media="([^"]+)"/g)].map((m) => m[1])]));
  return textResponse(`<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
${out.filter(Boolean).join('\n')}
</urlset>
`, 'application/xml; charset=utf-8');
};
