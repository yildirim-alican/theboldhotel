// CI: panel export'unun ön yüz seed'iyle aynı veri sözleşmesini koruduğunu doğrular.
// Pasif diller (yalnızca panelde tanımlı) karşılaştırma dışıdır.
import fs from 'node:fs';
const [a, b] = process.argv.slice(2).map((f) => JSON.parse(fs.readFileSync(f, 'utf8')));
delete b._todo;
a.languages = a.languages.filter((l) => l.active);
const norm = (o) => JSON.stringify(o, (k, v) => (v && typeof v === 'object' && !Array.isArray(v) ? Object.fromEntries(Object.entries(v).sort()) : v));
let diff = 0;
for (const k of Object.keys(b)) {
  const A = norm(a[k]) ?? '', B = norm(b[k]) ?? '';
  if (A === B) continue;
  diff++;
  let i = 0; while (A[i] === B[i]) i++;
  console.error(`FARK ${k}\n export: …${A.slice(Math.max(0, i - 60), i + 80)}\n seed:   …${B.slice(Math.max(0, i - 60), i + 80)}`);
}
if (diff) process.exit(1);
console.log('Round-trip: panel export == seed ✓');
