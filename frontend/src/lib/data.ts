// Tek veri kaynağı: CI'da panelin export API'sinden çekilen src/data/generated/site.json,
// yoksa geliştirme için src/data/seed/site.json kullanılır.
import seed from '../data/seed/site.json';
import mediaIndex from '../data/media-index.json';

const generated = import.meta.glob('../data/generated/site.json', { eager: true, import: 'default' });
const site: any = Object.values(generated)[0] ?? seed;

export type Lang = string;
export type Route = { key: string; template: string; parent?: string; room?: string; slugs: Record<string, string> };
export type Media = {
  credit?: { author: string; license: string; source: string } | null;
  src: string; base: string; width: number; height: number; variants: number[];
  focus: string; alt: Record<string, string>; featured: boolean; folder: string;
};

export const settings = site.settings;
/** Panelden bağlanan izleyici kimlikleri (gtm, ga4, meta_pixel, adsense). Seed'de yoksa boş. */
export const integrations: Record<string, Record<string, string>> = site.integrations ?? {};
export const languages: any[] = site.languages.filter((l: any) => l.active);
export const defaultLang: string = site.default_lang;
export const xDefaultLang: string = site.x_default_lang;
export const routes: Route[] = site.routes;
export const pages: Record<string, Record<string, any>> = site.pages;
export const rooms: any[] = site.rooms;
export const amenities: Record<string, any> = site.amenities;
export const hotelAmenities: any[] = site.hotel_amenities;
export const places: any[] = [...site.places].sort((a: any, b: any) => (a.walk_min ?? 1e9) - (b.walk_min ?? 1e9));   // yürüme süresine göre; süresi olmayanlar sonda

// Aynı süredeki noktalar tek satırda toplanır; Astoria iki kez yazılmaz.
export const walkRows = (list: any[], lang: string) => {
  const has = (id: string) => list.some((p) => p.id === id);
  const name = (p: any) => (p.id === 'astoria' ? (lang === 'tr' ? 'Astoria İş Merkezi' : 'Astoria Business Centre') : p[lang]);
  const rows = new Map<string, { min: number; names: string[] }>();
  for (const p of list.filter((q) => !(q.id === 'astoria-vize' && has('astoria')))) {
    const key = p.id === 'trump-avm' ? p.id : String(p.walk_min); // Trump ve Astoria ayrı satırlarda
    const row = rows.get(key) ?? { min: p.walk_min, names: [] };
    row.names.push(name(p));
    rows.set(key, row);
  }
  return [...rows.values()].map((r) => ({ min: r.min, names: r.names.join(' · ') }));
};
export const landmarks: any[] = (site as any).landmarks ?? [];
export const faqs: any[] = site.faqs;
export const media = mediaIndex as Record<string, Media>;

/** Panelde (Menü ve sıralama) belirlenen sıra; kayıt yoksa varsayılan. Listede olmayan öğe gizlidir. */
export function ordered(setting: 'nav_menu' | 'home_sections', all: string[], fallback: string[] = all): string[] {
  const saved = settings[setting];
  return Array.isArray(saved) ? saved.filter((k: string) => all.includes(k)) : fallback;
}

export const langInfo = (code: string) => languages.find((l) => l.code === code)!;
export const routeByKey = (key: string) => routes.find((r) => r.key === key)!;

/** Bir rotanın verilen dildeki yolu: "/", "/odalar/", "/en/rooms/standard-room/". Rota o dilde yoksa anasayfa. */
export function pathFor(key: string, lang: string): string {
  // Panelden kaldırılan bir odaya verilen bağlantı Odalar sayfasına gider.
  return pathIn(key, lang) ?? (key.startsWith('room-') ? pathIn('rooms', lang) : null) ?? pathIn('home', lang)!;
}
/** Rota o dilde yayında değilse null (ör. yalnızca TR olan blog). */
export function pathIn(key: string, lang: string): string | null {
  const r = routeByKey(key);
  if (!r || r.slugs[lang] === undefined || !langInfo(lang)) return null;
  const parts = [langInfo(lang).prefix, r.slugs[lang]].filter(Boolean).join('/');
  return parts ? `/${parts}/` : '/';
}
export const langsFor = (key: string) => languages.filter((l) => pathIn(key, l.code) !== null);
/** Dil → yol haritası (hreflang ve dil seçici için). */
export const alternatesFor = (key: string) => Object.fromEntries(langsFor(key).map((l) => [l.code, pathIn(key, l.code)!]));

// ---- Blog ve politikalar (yalnızca TR; çeviri eklenince alternates genişler)
import postsSeed from '../data/seed/posts.json';
import policiesSeed from '../data/seed/policies.json';
const genPosts = import.meta.glob('../data/generated/posts.json', { eager: true, import: 'default' });
export const posts: any[] = ((Object.values(genPosts)[0] as any[]) ?? postsSeed).slice().sort((a, b) => (a.published < b.published ? 1 : -1));
import postsEnSeed from '../data/seed/posts.en.json';
const genPostsEn = import.meta.glob('../data/generated/posts.en.json', { eager: true, import: 'default' });
export const postsEn: any[] = ((Object.values(genPostsEn)[0] as any[]) ?? postsEnSeed).slice().sort((a, b) => (a.published < b.published ? 1 : -1));
export const postsFor = (lang: string): any[] => (lang === 'en' ? postsEn : posts);
/** Bir Türkçe yazının İngilizce karşılığı (yoksa undefined) ve tersi. */
export const enOfTr = (slug: string) => postsEn.find((p) => p.tr_slug === slug);
export const trOfEn = (slug: string) => posts.find((p) => p.slug === postsEn.find((e) => e.slug === slug)?.tr_slug);
export const policies: any[] = policiesSeed;
export const absUrl = (p: string) => new URL(p, settings.site_url).href;

export function pageText(key: string, lang: string) {
  const r = routeByKey(key);
  if (r.template === 'room') {
    const room = rooms.find((x) => x.id === r.room);
    return room.i18n[lang];
  }
  return pages[key]?.[lang];
}

export type Crumb = { name: string; url: string };
export function breadcrumb(key: string, lang: string): Crumb[] {
  const chain: Route[] = [];
  let r: Route | undefined = routeByKey(key);
  while (r) { chain.unshift(r); r = r.parent ? routeByKey(r.parent) : undefined; }
  return chain.map((x) => ({
    key: x.key,
    name: x.key === 'home' ? (lang === 'tr' ? 'Ana sayfa' : 'Home') : (pageText(x.key, lang)?.name ?? pageText(x.key, lang)?.h1),
    url: pathFor(x.key, lang),
  }));
}

/** Panelde (sayfa düzenleme → Sayfa yapısı) kapatılan bölüm ve kart bilgileri: "şablon.bölüm". */
export const shows = (block: string): boolean => !(settings.page_hidden ?? []).includes(block);
export const faqsFor = (key: string) => (shows(`${routeByKey(key)?.template}.faq`) ? faqs.filter((f) => f.pages.includes(key)) : []);
