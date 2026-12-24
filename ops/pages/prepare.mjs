#!/usr/bin/env node
// GitHub Pages önizlemesi için derlenmiş siteyi alt dizine (/<repo>/) uyarlar ve indekslenmesini engler.
// Kullanım: node ops/pages/prepare.mjs <dist> <base>      örn. frontend/dist /theboldhotel-web
// Üretim derlemesine dokunmaz; yalnızca CI'da dist kopyası üzerinde çalışır.
import { readdirSync, readFileSync, writeFileSync, statSync } from 'node:fs';
import { join } from 'node:path';

const [dist, rawBase = ''] = process.argv.slice(2);
if (!dist) { console.error('Kullanım: prepare.mjs <dist> <base>'); process.exit(1); }
const base = rawBase.replace(/\/+$/, '');

const walk = (dir) => readdirSync(dir).flatMap((n) => {
  const p = join(dir, n);
  return statSync(p).isDirectory() ? walk(p) : [p];
});

// Kök göreli ("/x") yolları base ile öne ekler; "//cdn" ve zaten önekli olanları atlar.
if (base && !/^\/[\w.-]+$/.test(base)) { console.error('base "/ad" biçiminde olmalı'); process.exit(1); }
const skip = base ? `(?!${base.slice(1)}/)` : '';
const fixCandidate = (u) => { const t = u.trimStart(); const pad = u.slice(0, u.length - t.length); return t.startsWith('/') && !t.startsWith('//') && !(base && t.startsWith(base + '/')) ? pad + base + t : u; };
const prefix = (s) => s
  .replace(new RegExp('(=\\s*["\'])/(?!/)' + skip, 'g'), `$1${base}/`)
  .replace(new RegExp('url\\(\\s*(["\']?)/(?!/)' + skip, 'g'), `url($1${base}/`)
  .replace(new RegExp('(http-equiv="refresh" content="\\d+;\\s*url=)/(?!/)' + skip, 'g'), `$1${base}/`)
  .replace(/((?:image)?srcset=")([^"]*)"/g, (_, k, v) => k + v.split(',').map(fixCandidate).join(',') + '"');

// Etkileşimli bileşenlerin özelliklerindeki site içi adresler (ör. yasal metin bağlantıları): &quot;/tr/…
const islands = (s) => s.replace(/&quot;\/(tr|en)\//g, `&quot;${base}/$1/`);

let changed = 0;
for (const file of walk(dist)) {
  if (/\.(html|css)$/.test(file)) {
    const src = readFileSync(file, 'utf8');
    let out = base ? islands(prefix(src)) : src;
    if (file.endsWith('.html')) {
      out = out.replace('</head>', '<meta name="robots" content="noindex, nofollow"></head>');
    }
    if (out !== src) { writeFileSync(file, out); changed++; }
  }
}
writeFileSync(join(dist, 'robots.txt'), 'User-agent: *\nDisallow: /\n');
writeFileSync(join(dist, '.nojekyll'), '');
console.log(`pages: ${changed} dosya uyarlandı (base="${base || '/'}"), noindex eklendi.`);
