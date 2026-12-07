// Tarih alanları için "YYYY-AA-GG". toISOString() UTC verdiğinden İstanbul'da 00:00–03:00 arasında dünü gösterir.
export const today = (): string => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};
/** Ekranda okunur tarih: "8 Ara 2026". */
export const showDay = (iso: string, lang: string): string => new Intl.DateTimeFormat(lang, { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' }).format(new Date(iso)).replace(/ /g, '\u00a0'); // tarih satır ortasında bölünmez
/** Takvim günü ekler; saat diliminden etkilenmez. */
export const addDays = (iso: string, days: number): string => new Date(Date.parse(iso) + days * 864e5).toISOString().slice(0, 10);
