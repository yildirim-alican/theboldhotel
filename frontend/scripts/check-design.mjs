// Tasarım sistemi kontrolü (build'i düşürür): stiller yalnızca belirteçleri (tokens.css) kullanır.
//  YASAK (hata): token dışı hex/rgb/hsl renk, !important, sabit px border-radius, token'sız box-shadow
//  UYARI: kullanılıp hiçbir stilde tanımlanmamış sınıf adları (JS kancaları hariç)
import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '../src');
const walk = (d) => fs.readdirSync(d, { withFileTypes: true }).flatMap((e) => (e.isDirectory() ? walk(path.join(d, e.name)) : [path.join(d, e.name)]));
const files = walk(root);
const rel = (f) => path.relative(root, f).replaceAll('\\', '/');

// Stil kaynakları: styles/**/*.css (tokens.css hariç kural denetimi), islands/*.css, .astro içindeki <style> blokları
const sources = [];
for (const f of files) {
  if (f.endsWith('.css') && !rel(f).startsWith('styles/legacy')) sources.push({ f: rel(f), css: fs.readFileSync(f, 'utf8') });
  else if (f.endsWith('.astro')) {
    const s = fs.readFileSync(f, 'utf8');
    for (const m of s.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)) sources.push({ f: rel(f), css: m[1] });
  }
}

const errors = [];
const strip = (c) => c.replace(/\/\*[\s\S]*?\*\//g, '').replace(/url\((["']?)data:[^)]*\1\)/g, 'url(data)');
for (const { f, css } of sources) {
  if (f === 'styles/tokens.css') continue;
  const c = strip(css);
  const lines = c.split('\n');
  lines.forEach((line, i) => {
    const at = `${f}:${i + 1}`;
    if (/#[0-9a-fA-F]{3,8}\b(?![\w-])/.test(line.replace(/&#\d+;/g, ''))) errors.push(`${at} token dışı hex renk: ${line.trim().slice(0, 90)}`);
    if (/\b(rgba?|hsla?)\(/.test(line)) errors.push(`${at} token dışı rgb/hsl: ${line.trim().slice(0, 90)}`);
    if (/!important/.test(line)) errors.push(`${at} !important yasak: ${line.trim().slice(0, 90)}`);
    if (/:hover/.test(line) && !/hover:\s*hover|prefers-reduced-motion/.test(line)) errors.push(`${at} korumasız :hover (@media (hover: hover) and (pointer: fine) içine alın): ${line.trim().slice(0, 80)}`);
    for (const m of line.matchAll(/border-radius:\s*([^;}]+)/g)) if (/\b\d+(\.\d+)?px\b/.test(m[1])) errors.push(`${at} sabit px border-radius (token kullanın): ${m[1].trim()}`);
    for (const m of line.matchAll(/box-shadow:\s*([^;}]+)/g)) if (!/var\(|^none$/.test(m[1].trim())) errors.push(`${at} token'sız box-shadow: ${m[1].trim().slice(0, 60)}`);
  });
}

// Panel şablonları: yazı boyutu yalnızca ölçek değişkenlerinden (--f-*)
const panel = path.resolve(import.meta.dirname, '../../backend/templates');
for (const name of fs.readdirSync(panel).filter((n) => /\.(php|css)$/.test(n))) {
  fs.readFileSync(path.join(panel, name), 'utf8').split('\n').forEach((line, i) => {
    for (const m of line.matchAll(/font-size:\s*[\d.]+(px|rem)|font:\s*\d{3}\s+[\d.]+px|font:\s*[\d.]+px/g)) errors.push(`backend/templates/${name}:${i + 1} ölçek dışı yazı boyutu: ${m[0]}`);
  });
}

// Tanımlı / kullanılan sınıflar
const defined = new Set();
for (const { css } of sources) for (const m of strip(css).matchAll(/\.([a-zA-Z_][\w-]*)/g)) defined.add(m[1]);
const used = new Map();
const addUsed = (name, f) => { if (/^[a-zA-Z_][\w-]*$/.test(name)) (used.get(name) ?? used.set(name, new Set()).get(name)).add(f); };
for (const f of files.filter((x) => /\.(astro|tsx|ts)$/.test(x))) {
  const s = fs.readFileSync(f, 'utf8');
  for (const m of s.matchAll(/class(?::list)?=(?:"([^"]*)"|\{([^}]*)\}|'([^']*)')/g)) {
    const chunk = m[1] ?? m[2] ?? m[3] ?? '';
    for (const lit of chunk.matchAll(/'([^']*)'|"([^"]*)"|`([^`$]*)`/g)) for (const n of (lit[1] ?? lit[2] ?? lit[3]).split(/\s+/)) addUsed(n, rel(f));
    if (m[1] !== undefined) for (const n of m[1].split(/\s+/)) addUsed(n, rel(f));
  }
}
const hooks = new Set(['about__text', 'bf-results', 'ended', 'hero__dock', 'lb-close', 'lb-count', 'mf', 'pc', 'rc', 'row', 'row__text', 'svc', 'js', 'js-motion', 'is-scrolled', 'is-ok', 'is-off', 'is-wanted', 'ok', 'tst', 'bars', 'lang', 'primary', 'about', 'lf-wrap', 'wm__p', 'wm__pin']);
const undef = [...used.keys()].filter((n) => !defined.has(n) && !hooks.has(n) && !n.startsWith('swatch--'));
if (undef.length) console.warn(`check-design UYARI: stilde tanımsız sınıflar (${undef.length}): ${undef.sort().join(', ')}`);

// Ölü CSS: tanımlı ama işaretlemede (astro/tsx/ts) hiç geçmeyen sınıflar (JS'in kurduğu sınıflar hariç)
const jsMade = /^(lb|is-|bf-|mf-|swatch|btn--|card--|sh--|faq--|hdr|ab|ft|mnav|lang|consent)/;
const allSrc = files.filter((x) => /\.(astro|tsx|ts)$/.test(x)).map((x) => fs.readFileSync(x, 'utf8')).join('\n');
const dead = [...defined].filter((n) => !used.has(n) && !jsMade.test(n) && !allSrc.includes(n));
if (dead.length) console.warn(`check-design UYARI: kullanılmayan sınıflar (${dead.length}): ${dead.sort().join(', ')}`);

if (errors.length) {
  console.error(`check-design: ${errors.length} ihlal\n` + errors.slice(0, 60).join('\n'));
  process.exit(1);
}
console.log(`check-design: ${sources.length} stil kaynağı temiz ✓`);
