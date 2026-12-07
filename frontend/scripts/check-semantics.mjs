// Sayfa iskeleti denetimi (docs/sayfa-yapisi.md): tek <main> ve <h1>, atlamasız başlık sırası, benzersiz id, adlandırılmış <section>/<nav>.
import fs from 'node:fs';
import path from 'node:path';

const walk = (d) => fs.readdirSync(d, { withFileTypes: true }).flatMap((e) => (e.isDirectory() ? walk(path.join(d, e.name)) : e.name.endsWith('.html') ? [path.join(d, e.name)] : []));
const errors = [];
let pages = 0;
for (const file of walk('dist')) {
  const html = fs.readFileSync(file, 'utf8').replace(/<(script|style|svg)\b[\s\S]*?<\/\1>/g, '');
  if (/http-equiv="refresh"/.test(html)) continue;
  pages++;
  const fail = (msg) => errors.push(`${file}: ${msg}`);
  for (const tag of ['main', 'h1']) { const n = (html.match(new RegExp(`<${tag}\\b`, 'g')) || []).length; if (n !== 1) fail(`<${tag}> sayısı ${n}`); }
  let prev = 0;
  for (const m of html.matchAll(/<h([1-6])\b/g)) { const level = +m[1]; if (prev && level > prev + 1) fail(`başlık sırası h${prev} → h${level}`); prev = level; }
  const ids = [...html.matchAll(/\sid="([^"]+)"/g)].map((m) => m[1]);
  const dup = ids.find((x, i) => ids.indexOf(x) !== i);
  if (dup) fail(`yinelenen id "${dup}"`);
  for (const m of html.matchAll(/<(section|nav)\b([^>]*)>/g)) if (!/aria-label(ledby)?=/.test(m[2])) fail(`adsız <${m[1]}${m[2]}>`);
  for (const m of html.matchAll(/aria-labelledby="([^"]+)"/g)) for (const id of m[1].split(' ')) if (!ids.includes(id)) fail(`aria-labelledby "${id}" bulunamadı`);
}
if (errors.length) { console.error(errors.slice(0, 20).join('\n')); console.error(`check-semantics: ${errors.length} sorun`); process.exit(1); }
console.log(`check-semantics: ${pages} sayfanın iskeleti temiz ✓`);
