// Oda özet bilgileri: yalnızca veride olan (doğrulanmış) alanlar gösterilir; boş alan atlanır.
import { amenities } from './data';

const BED: Record<string, Record<string, string>> = {
  single: { tr: 'Tek kişilik yatak', en: 'Single bed' },
  twin: { tr: 'İki ayrı tek yatak', en: 'Two single beds' },
  double: { tr: 'Çift kişilik yatak', en: 'Double bed' },
  king: { tr: 'King size yatak', en: 'King-size bed' },
  triple: { tr: 'Yan yana üç ayrı yatak', en: 'Three separate beds side by side' },
  double_or_twin: { tr: 'Çift veya iki ayrı yatak', en: 'Double or two single beds' },
};
export const bedLabel = (bed: string | null, lang: string) => (bed ? BED[bed]?.[lang] ?? null : null);
export const occupancyLabel = (r: any, lang: string) => {
  const n = r.occupancy_min === r.occupancy_max ? `${r.occupancy_max}` : `${r.occupancy_min}–${r.occupancy_max}`;
  const base = `${n} ${lang === 'tr' ? 'kişi' : r.occupancy_max === 1 ? 'guest' : 'guests'}`;
  return r.occupancy_extra ? `${base} (${lang === 'tr' ? `talep üzerine +${r.occupancy_extra}` : `+${r.occupancy_extra} on request`})` : base;
};
/** Kartlarda kısa satır: m² (varsa) · kişi · yatak (varsa) */
export const roomFacts = (r: any, lang: string) => [r.size_m2 ? `${r.size_m2} m²` : null, occupancyLabel(r, lang), bedLabel(r.bed, lang)].filter(Boolean) as string[];
export const roomAmenities = (r: any, lang: string) => r.amenities.map((a: string) => amenities[a]?.[lang]).filter(Boolean) as string[];
