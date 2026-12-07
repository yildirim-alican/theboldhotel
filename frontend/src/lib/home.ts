// Ana sayfa bölüm metinleri ve seçenekleri: varsayılanlar + panelde değiştirilenler (settings.home_content).
import defaults from '../../../backend/data/home-defaults.json';
import { settings } from './data';

const saved: any = settings.home_content ?? {};
const all: any = defaults;

export function homeText(section: string, lang: string): Record<string, string> {
  const l = all[lang] ? lang : 'en';
  return { ...all[l][section], ...(saved[l]?.[section] ?? {}) };
}
export const homePicks = (lang: string): string[] => saved[lang]?.blog?.picks ?? [];
export const homeOpts: { rooms_hidden: string[]; places_hidden: string[]; facilities_photo: string; blog_count: number } = { ...all.opts, ...(saved.opts ?? {}) };
