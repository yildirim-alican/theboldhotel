// Göç edilen HTML gövdeler için yardımcılar: <img data-media="id"> → responsive <picture>, okuma süresi.
import { media } from './data';

const esc = (s: string) => s.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');

export function pictureHtml(id: string, lang: string, sizes = '(min-width: 860px) 760px, 100vw'): string {
  const m = media[id];
  if (!m) return '';
  const set = (f: string) => m.variants.map((w) => `${m.base}-${w}.${f} ${w}w`).join(', ');
  const alt = esc(m.alt[lang] ?? m.alt.en);
  return `<figure class="post-fig"><picture><source type="image/avif" srcset="${set('avif')}" sizes="${sizes}"><source type="image/webp" srcset="${set('webp')}" sizes="${sizes}"><img src="${m.src}" width="${m.width}" height="${m.height}" alt="${alt}" loading="lazy" decoding="async"></picture></figure>`;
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

export const renderBody = (html: string, lang: string) => {
  const hs = headingsOf(html); let i = 0;
  return html.replace(/<h2>(.*?)<\/h2>/g, (_, inner) => `<h2 id="${hs[i++].id}">${inner}</h2>`)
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
