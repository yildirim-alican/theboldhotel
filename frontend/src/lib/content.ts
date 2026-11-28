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

export const renderBody = (html: string, lang: string) => html.replace(/<img data-media="([^"]+)">/g, (_, id) => pictureHtml(id, lang));

export const readingMinutes = (words: number) => Math.max(1, Math.round(words / 200));

export const formatDate = (iso: string, lang: string) =>
  new Date(iso).toLocaleDateString(lang === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Europe/Istanbul' });
