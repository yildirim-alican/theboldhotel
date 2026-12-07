// Ana sayfa bölüm metinleri ve seçenekleri: varsayılanlar + panelde değiştirilenler (settings.home_content).
import defaults from '../../../backend/data/home-defaults.json';
import library from '../../../backend/data/hero-clips.json';
import { settings, media } from './data';

const saved: any = settings.home_content ?? {};
const all: any = defaults;

export function homeText(section: string, lang: string): Record<string, string> {
  const l = all[lang] ? lang : 'en';
  return { ...all[l][section], ...(saved[l]?.[section] ?? {}) };
}
export const homePicks = (lang: string): string[] => saved[lang]?.blog?.picks ?? [];
export const homeOpts: { rooms_hidden: string[]; places_hidden: string[]; facilities_photo: string; blog_count: number; hero_mode: 'video' | 'photo'; hero_clips: string[] | null; hero_videos: string; hero_photos: string[] } = { ...all.opts, ...(saved.opts ?? {}) };

/**
 * Kapak arka planı. Öncelik: panelde seçilen videolar (sırayla) → video yoksa veya yüklenemezse fotoğraflar (sırayla) → sabit poster.
 * Kendi videoları /media/ altındaki .mp4 yollarıdır; kitaplık klipleri backend/data/hero-clips.json'dadır.
 */
export function heroBackground() {
  const byFile = new Map((library as { file: string; hold: number }[]).map((c) => [c.file, c]));
  const chosen = (homeOpts.hero_clips ?? [...byFile.keys()]).flatMap((f) => {
    const c = byFile.get(f);
    return c ? [{ webm: `/media/hero/${c.file}.webm`, mp4: `/media/hero/${c.file}.mp4`, hold: c.hold }] : [];
  });
  const own = homeOpts.hero_videos.split('\n').map((x) => x.trim()).filter(Boolean).map((mp4) => ({ webm: undefined, mp4, hold: 6000 }));
  return { videos: homeOpts.hero_mode === 'photo' ? [] : [...own, ...chosen], photos: homeOpts.hero_photos.filter((id) => media[id]) };
}
