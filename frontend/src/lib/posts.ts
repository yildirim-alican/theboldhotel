// Blog: kampanyalar, duyurular ve rehberler tek listede. Kampanya durumu geçerlilik tarihlerinden hesaplanır.
import { postsFor } from './data';

export type Kind = 'campaign' | 'announcement' | 'guide';
export const kindLabel = (k: Kind, lang: string) => ({
  campaign: { tr: 'Kampanya', en: 'Offer' }, announcement: { tr: 'Duyuru', en: 'News' }, guide: { tr: 'Rehber', en: 'Guide' },
}[k]?.[lang === 'tr' ? 'tr' : 'en'] ?? k);

export function campaignState(p: any, now = new Date()): 'upcoming' | 'active' | 'ended' | null {
  if (p.kind !== 'campaign') return null;
  const d = now.toISOString().slice(0, 10);
  if (p.valid_from && d < p.valid_from) return 'upcoming';
  if (p.valid_to && d > p.valid_to) return 'ended';
  return 'active';
}

/** Sıra: aktif/yaklaşan kampanyalar → duyurular → rehberler → sona eren kampanyalar; her grupta yeni olan önce. */
export function orderedPosts(lang = 'tr') {
  const rank = (p: any) => { const s = campaignState(p); return s === 'active' ? 0 : s === 'upcoming' ? 1 : p.kind === 'announcement' ? 2 : p.kind === 'guide' ? 3 : 4; };
  return postsFor(lang).slice().sort((a, b) => rank(a) - rank(b) || (a.published < b.published ? 1 : -1));
}

export const fmtRange = (p: any, lang: string) => {
  const f = (d: string) => new Date(d + 'T12:00:00').toLocaleDateString(lang === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
  if (p.valid_from && p.valid_to) return `${f(p.valid_from)} – ${f(p.valid_to)}`;
  if (p.valid_to) return `${lang === 'tr' ? 'Son gün' : 'Until'} ${f(p.valid_to)}`;
  return null;
};
