// .htaccess'i şablondan üretir: panelden gelen yönlendirmeler (JSON).
// Kullanım: node ops/deploy/render-htaccess.mjs <redirects.json|-> <çıktı> [--dev] [--php=ea-php83]
//   --php: cPanel MultiPHP işleyicisi; dosya her yayında yeniden yazıldığı için PHP sürüm seçimi burada korunur.
import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '../..');
const [, , redirectsFile, outFile = path.join(root, 'frontend/dist/.htaccess')] = process.argv;
const dev = process.argv.includes('--dev');
const php = (process.argv.find((a) => a.startsWith('--php=')) || '').slice(6).trim();
if (php && !/^[a-z0-9-]+$/i.test(php)) { console.error(`Geçersiz PHP işleyicisi: ${php} (ör. ea-php83)`); process.exit(1); }
const gen = path.join(root, "frontend/src/data/generated/site.json");
const site = JSON.parse(fs.readFileSync(fs.existsSync(gen) ? gen : path.join(root, "frontend/src/data/seed/site.json"), "utf8"));

const esc = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
const rules = [];
const list = redirectsFile && redirectsFile !== '-' && fs.existsSync(redirectsFile) ? JSON.parse(fs.readFileSync(redirectsFile, 'utf8')) : [];
for (const r of list) {
  // Yayındaki bir sayfayı başka yere gönderen kural yazılmaz
  if (!Number(r.is_regex) && !r.source.includes('?') && r.source !== '/' && fs.existsSync(path.join(path.dirname(outFile), r.source, 'index.html'))) {
    console.warn(`atlandı (yayında sayfa var): ${r.source}`);
    continue;
  }
  let src = r.source, cond = '';
  if (Number(r.is_regex)) src = '^' + src.replace(/^\^?\/?/, '');
  else {
    const [p, qs] = src.split('?');
    if (qs) cond = `RewriteCond %{QUERY_STRING} ^${esc(qs)}$\n`;
    src = '^' + esc(p.replace(/^\//, '')) + '$';
  }
  rules.push(cond + (Number(r.code) === 410 ? `RewriteRule ${src} - [G,L]` : `RewriteRule ${src} ${r.target}? [R=${r.code},L]`));
}

let hms = '';
try { hms = site.settings.hms_booking_url ? new URL(site.settings.hms_booking_url).origin : ''; } catch {}
let tpl = fs.readFileSync(path.join(root, 'ops/htaccess/root.htaccess.tpl'), 'utf8')
  .replace('{{REDIRECTS}}', rules.join('\n'))
  .replaceAll('{{HMS_ORIGIN}}', hms)
  .replace('{{PHP_HANDLER}}', php
    ? `# php -- BEGIN cPanel-generated handler, do not edit\n<IfModule mime_module>\n  AddHandler application/x-httpd-${php} .php .php8 .phtml\n</IfModule>\n# php -- END cPanel-generated handler, do not edit\n`
    : '# (PHP işleyicisi tanımlanmadı: sunucu varsayılanı)\n');
if (dev) {
  // Yerelde HTTPS/www zorlaması ve HSTS yok
  tpl = tpl.replace(/# --- Kanonik alan adı[\s\S]*?# --- \/Kanonik alan adı ---\r?\n/, '').replace(/.*Strict-Transport-Security.*\r?\n/, '').replace(/; upgrade-insecure-requests/, '');
}
fs.writeFileSync(outFile, tpl);
console.log(`.htaccess yazıldı → ${outFile} (${rules.length} kural grubu${dev ? ', dev' : ''})`);
