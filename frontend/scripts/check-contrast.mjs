// WCAG kontrast denetimi: tokens.css'ten renkleri okur, kullanılan metin/yüzey çiftlerini AA'ya karşı sınar.
import fs from 'node:fs';
import path from 'node:path';

const css = fs.readFileSync(path.resolve(import.meta.dirname, '../src/styles/tokens.css'), 'utf8');
const tok = Object.fromEntries([...css.matchAll(/--([\w-]+):\s*(#[0-9a-fA-F]{6})\b/g)].map((m) => [m[1], m[2]]));
const lum = (hex) => {
  const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255).map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};
const ratio = (a, b) => { const [x, y] = [lum(tok[a]), lum(tok[b])].sort((p, q) => q - p); return (x + 0.05) / (y + 0.05); };

// [ön plan, arka plan, en düşük oran, açıklama]
const pairs = [
  ['ink', 'surface', 4.5, 'gövde metni / taş'], ['ink', 'surface-low', 4.5, 'gövde / açık taş'], ['ink', 'surface-high', 4.5, 'gövde / koyu taş'], ['ink', 'paper', 4.5, 'gövde / kâğıt'],
  ['ink-muted', 'surface', 4.5, 'ikincil metin / taş'], ['ink-muted', 'surface-low', 4.5, 'ikincil metin / açık taş'], ['ink-muted', 'paper', 4.5, 'ikincil metin / kâğıt'], ['ink-muted', 'surface-high', 4.5, 'ikincil metin / koyu taş'],
  ['on-gold', 'gold', 4.5, 'birincil buton metni'],
  ['on-marble', 'marble', 4.5, 'mermer üstü metin'], ['on-marble-muted', 'marble', 4.5, 'mermer üstü ikincil metin'], ['on-marble', 'marble-high', 4.5, 'mermer kart metni'], ['on-marble-muted', 'marble-high', 4.5, 'mermer kart ikincil metin'],
  ['gold-bright', 'marble', 4.5, 'altın etiket / mermer'], ['gold-bright', 'marble-high', 4.5, 'altın etiket / mermer kart'],
  ['on-marble-muted', 'marble-high', 4.5, 'mermer kart ikincil metin (hover)'],
  ['on-gold', 'gold-hover', 4.5, 'birincil buton metni (hover)'], ['on-gold', 'gold-press', 4.5, 'birincil buton metni (basılı)'],
  ['success', 'paper', 4.5, 'durum (müsait) / kâğıt'], ['danger', 'paper', 4.5, 'hata / kâğıt'],
];
let bad = 0;
for (const [fg, bg, min, why] of pairs) {
  if (!tok[fg] || !tok[bg]) { console.error(`token yok: ${fg} / ${bg}`); bad++; continue; }
  const r = ratio(fg, bg);
  const ok = r >= min;
  if (!ok) bad++;
  console.log(`${ok ? 'ok  ' : 'FAIL'} ${r.toFixed(2).padStart(5)}:1  ${why} (${fg} on ${bg})`);
}
if (bad) { console.error(`check-contrast: ${bad} çift AA altında`); process.exit(1); }
console.log('check-contrast: tüm çiftler AA ✓');
