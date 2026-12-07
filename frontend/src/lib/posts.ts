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

/** Sıra: geçerli ve yaklaşan kampanyalar → diğer yazılar (en yeni önce) → sona eren kampanyalar. */
export function orderedPosts(lang = 'tr') {
  const rank = (p: any) => { const s = campaignState(p); return s === 'active' || s === 'upcoming' ? 0 : s === 'ended' ? 2 : 1; };
  return postsFor(lang).slice().sort((a, b) => rank(a) - rank(b) || (a.published < b.published ? 1 : -1));
}

// ---- İlgili yazı önerisi: elle liste tutulmaz, puanla seçilir.
const COMMON = new Set(['sisli', 'şişli', 'mecidiyeköy', 'mecidiyekoy', 'istanbul', 'otel', 'hotel', 'bold', 'için', 'rehberi', 'guide', 'with', 'from', 'near', 'your']);
const words = (s: string) => new Set(s.toLocaleLowerCase('tr').split(/[^\p{L}]+/u).filter((w) => w.length > 3 && !COMMON.has(w)));
const links = (p: any) => new Set([...String(p.body).matchAll(/href="(\/[^"#?]*)/g)].map((m) => m[1]));
const tagsOf = (p: any): string[] => (Array.isArray(p.tags) ? p.tags : String(p.tags ?? '').split(',')).map((t: string) => t.trim()).filter(Boolean);
const cache: Record<string, Map<string, any[]>> = {};

function score(a: any, b: any, out: Map<string, Set<string>>) {
  const shared = [...words(a.title)].filter((w) => words(b.title).has(w)).length;
  return (a.cluster && a.cluster === b.cluster ? 4 : 0)
    + (a.related_route && a.related_route === b.related_route ? 3 : 0)
    + (out.get(a.url)!.has(b.url) ? 4 : 0) + (out.get(b.url)!.has(a.url) ? 2 : 0)
    + 2 * tagsOf(a).filter((t) => tagsOf(b).includes(t)).length
    + Math.min(shared, 3);
}

/**
 * Yazının altında gösterilen öneriler. Ölçütler: yazar bağlantısı, ortak konu / oda / etiket, ortak başlık kelimeleri.
 * Çok önerilen yazının puanı düşer (hiçbiri görünmez kalmasın); eşitlikte yeni olan öne geçer; sona eren kampanya önerilmez.
 */
export function relatedPosts(post: any, lang: string, count = 3): any[] {
  if (!cache[lang]) {
    const all = postsFor(lang);
    const pool = all.filter((p) => campaignState(p) !== 'ended');
    const out = new Map<string, Set<string>>(all.map((p) => [p.url, links(p)]));
    const shown = new Map<string, number>();
    cache[lang] = new Map(all.map((a) => {
      const picked = pool.filter((b) => b.url !== a.url)
        .map((b) => ({ b, s: score(a, b, out) - 0.75 * (shown.get(b.url) ?? 0) }))
        .sort((x, y) => y.s - x.s || (x.b.published < y.b.published ? 1 : -1))
        .slice(0, count).map((x) => x.b);
      picked.forEach((p) => shown.set(p.url, (shown.get(p.url) ?? 0) + 1));
      return [a.url, picked];
    }));
  }
  return cache[lang].get(post.url) ?? [];
}

export const fmtRange = (p: any, lang: string) => {
  const f = (d: string) => new Date(d + 'T12:00:00').toLocaleDateString(lang === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
  if (p.valid_from && p.valid_to) return `${f(p.valid_from)} – ${f(p.valid_to)}`;
  if (p.valid_to) return `${lang === 'tr' ? 'Son gün' : 'Until'} ${f(p.valid_to)}`;
  return null;
};
