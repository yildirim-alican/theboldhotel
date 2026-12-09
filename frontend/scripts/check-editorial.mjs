// Editörlük raporu (yalnızca uyarır, derlemeyi düşürmez): yasak kalıp, kısa yazı, liste ağırlığı, yinelenen soru ve paragraf.
import fs from 'node:fs';
import path from 'node:path';

const SEED = path.resolve(import.meta.dirname, '../src/data/seed');
const BANNED = /unutulmaz|eşsiz|ayrıcalıklı|büyüleyici|kusursuz|sizi bekliyor|keşfedin|konforun adresi|her şey düşünülmüş|sonuç olarak|unforgettable|breathtaking|hidden gem|nestled|in conclusion/giu;
const text = (h) => h.replace(/<h2>(?:İlgili yazılar|Related articles)<\/h2>\s*<ul>[\s\S]*?<\/ul>/g, '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
const count = (s) => s.split(' ').filter(Boolean).length;

let total = 0;
for (const file of ['posts.json', 'posts.en.json']) {
  const posts = JSON.parse(fs.readFileSync(path.join(SEED, file), 'utf8'));
  const seen = new Map(); // aynı soru ya da paragraf kaç yazıda geçiyor
  const notes = [];
  for (const p of posts) {
    const all = text(p.body);
    const words = count(all);
    const listed = count(text((p.body.match(/<(ul|ol)>[\s\S]*?<\/\1>/g) ?? []).join(' ')));
    const banned = all.match(BANNED);
    if (banned) notes.push(`${p.slug}: yasak kalıp (${banned.join(', ')})`);
    if (words < 350) notes.push(`${p.slug}: kısa (${words} kelime)`);
    if (listed / words > 0.35) notes.push(`${p.slug}: liste ağırlıklı (%${Math.round((100 * listed) / words)})`);
    for (const m of p.body.matchAll(/<(h3|p)>([\s\S]*?)<\/\1>/g)) {
      const key = text(m[2]);
      if (m[1] === 'p' && count(key) < 6) continue;
      seen.set(key, [...(seen.get(key) ?? []), p.slug]);
    }
  }
  for (const [key, slugs] of seen) if (slugs.length > 2) notes.push(`${slugs.length} yazıda yineleniyor: "${key.slice(0, 80)}"`);
  console.log(`\n${file}: ${posts.length} yazı, ${notes.length} uyarı`);
  notes.forEach((n) => console.log('  ' + n));
  total += notes.length;
}
console.log(`\ncheck-editorial: ${total} uyarı`);
