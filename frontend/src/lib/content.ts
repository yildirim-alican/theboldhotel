// Göç edilen HTML gövdeler için yardımcılar: <img data-media="id"> → responsive <picture>, okuma süresi.
import { media, settings as S } from './data';
import venues from '../data/venues.json';

const esc = (s: string) => s.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');

/** Fotoğrafçı etiketi: görselin sağ altında küçük rozet; bağlantı kaynağa, lisans başlıkta. */
export function creditHtml(m: { credit?: { author: string; license: string; source: string } | null }): string {
  const c = m.credit;
  if (!c) return '';
  return `<a class="photo-by" href="${esc(c.source)}" target="_blank" rel="noopener" title="${esc(c.author)} · ${esc(c.license)}"><span>© ${esc(c.author.replace(/ at .*$/, ''))}</span></a>`;
}

export function pictureHtml(id: string, lang: string, sizes = '(min-width: 860px) 760px, 100vw'): string {
  const m = media[id];
  if (!m) return '';
  const set = (f: string) => m.variants.map((w) => `${m.base}-${w}.${f} ${w}w`).join(', ');
  const alt = esc(m.alt[lang] ?? m.alt.en);
  return `<figure class="post-fig"><picture><source type="image/avif" srcset="${set('avif')}" sizes="${sizes}"><source type="image/webp" srcset="${set('webp')}" sizes="${sizes}"><img src="${m.src}" width="${m.width}" height="${m.height}" alt="${alt}" loading="lazy" decoding="async"></picture>${creditHtml(m)}</figure>`;
}

const slugify = (s: string) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/ı/g, 'i').replace(/ğ/g, 'g').replace(/ü/g, 'u').replace(/ş/g, 's').replace(/ö/g, 'o').replace(/ç/g, 'c').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const plain = (h: string) => h.replace(/<[^>]+>/g, '').replace(/&amp;/g, '&').trim();

/** Gövdedeki H2 başlıkları: içindekiler listesi için (id = başlığın sadeleştirilmiş hâli). */
export function headingsOf(html: string): { id: string; text: string }[] {
  const seen = new Set<string>();
  return [...html.matchAll(/<h2>(.*?)<\/h2>/g)].map((m) => {
    const text = plain(m[1]); let id = slugify(text) || 'bolum'; let n = 2;
    while (seen.has(id)) id = `${slugify(text)}-${n++}`;
    seen.add(id); return { id, text };
  });
}


// ---- Mekân bağlantıları: yazıda geçen işletme ve yer adları Google Haritalar'da otelden yaya/toplu taşıma yol tarifine bağlanır.
// Sözlük: src/data/venues.json. Her paragraf/liste öğesinde bir adın yalnızca ilk geçişi bağlanır; bağlantı, başlık ve görsel altı yazılarına girilmez.
const VENUE_PAIRS = venues.flatMap((v: any) => v.n.map((n: string) => [n, v] as const)).sort((a, b) => b[0].length - a[0].length);
const VENUE_BY_NAME = new Map(VENUE_PAIRS.map(([n, v]) => [n, v]));
const reEsc = (x: string) => x.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
const VENUE_RE = new RegExp(`(?<![\\p{L}\\p{N}])(${VENUE_PAIRS.map(([n]) => reEsc(n)).join('|')})(?![\\p{L}\\p{N}])`, 'gu');
const dirUrl = (v: any) => `https://www.google.com/maps/dir/?api=1&origin=${S.lat},${S.lng}&destination=${encodeURIComponent(v.q)}&travelmode=${v.m ?? 'walking'}`;

export function linkVenues(html: string, lang: string): string {
  const title = lang === 'tr' ? 'Otelden yol tarifi (Google Haritalar)' : 'Directions from the hotel (Google Maps)';
  let skip = 0; let seen = new Set<string>();
  return html.split(/(<[^>]+>)/).map((tok) => {
    if (tok.startsWith('<')) {
      const m = tok.match(/^<(\/?)([a-z0-9]+)/i); if (!m) return tok;
      const tag = m[2].toLowerCase(), close = m[1] === '/';
      if (['a', 'h1', 'h2', 'h3', 'h4', 'figcaption', 'summary'].includes(tag)) skip += close ? -1 : 1;
      if (!close && ['p', 'li', 'td', 'dd'].includes(tag)) seen = new Set();
      return tok;
    }
    if (skip > 0 || !tok.trim()) return tok;
    return tok.replace(VENUE_RE, (name) => {
      const v: any = VENUE_BY_NAME.get(name); if (!v || seen.has(v.q)) return name;
      seen.add(v.q);
      return `<a class="maplink" href="${dirUrl(v)}" target="_blank" rel="noopener" title="${title}" data-track="click_directions" data-loc="blog_venue">${name}</a>`;
    });
  }).join('');
}

/** Bağlantı standardı: yazı kendine bağlanmaz, aynı sayfaya yalnızca ilk geçtiği yerde bağlanır. */
export function tidyLinks(html: string, self = ''): string {
  const seen = new Set<string>(self ? [self] : []);
  return html.replace(/<a href="(\/[^"]*)">([\s\S]*?)<\/a>/g, (all, url, text) => (seen.has(url) ? text : (seen.add(url), all)));
}

/** Gövdeye elle yazılmış "İlgili yazılar" listesi gösterilmez; öneriler sayfa altında otomatik üretilir (lib/posts). */
const MANUAL_RELATED = /<h2>(?:İlgili yazılar|Related articles)<\/h2>\s*<ul>[\s\S]*?<\/ul>/g;

export const renderBody = (source: string, lang: string, self = '') => {
  const html = tidyLinks(source.replace(MANUAL_RELATED, ''), self);
  const hs = headingsOf(html); let i = 0;
  return linkVenues(html, lang).replace(/<h2>(.*?)<\/h2>/g, (_, inner) => `<h2 id="${hs[i++].id}">${inner}</h2>`)
    .replace(/<img data-media="([^"]+)">/g, (_, id) => pictureHtml(id, lang));
};

/** Gövdedeki "Sık sorulan sorular" bölümünden soru-cevap çiftleri (FAQPage için). */
export function faqOf(html: string): { q: string; a: string }[] {
  const m = html.match(/<h2>(?:Sık sorulan sorular|Frequently asked questions)<\/h2>([\s\S]*?)(?=<h2>|$)/);
  if (!m) return [];
  return [...m[1].matchAll(/<h3>(.*?)<\/h3>\s*<p>([\s\S]*?)<\/p>/g)].map((x) => ({ q: plain(x[1]), a: plain(x[2]) }));
}

export const readingMinutes = (words: number) => Math.max(1, Math.round(words / 200));

export const formatDate = (iso: string, lang: string) =>
  new Date(iso).toLocaleDateString(lang === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Europe/Istanbul' });
