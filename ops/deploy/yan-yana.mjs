// Yan yana kurulum: alan adının kökünde başka bir site çalışırken yeni site yalnızca kendi klasörleriyle eklenir.
// Kökteki .htaccess, index, robots.txt ve 404 dosyaları pakete girmez; her klasör kendi .htaccess dosyasını taşır.
// (Alt klasörde RewriteEngine açılınca kökteki sitenin yönlendirme kuralları o klasörde çalışmaz.)
import fs from 'node:fs';
import path from 'node:path';

const HEAD = '# The Bold Hotel — otomatik üretilir (ops/deploy/yan-yana.mjs); elle düzenlemeyin.\nOptions -Indexes -MultiViews\n';
const CANON = `RewriteCond %{HTTP_HOST} !^www\\. [NC]
RewriteCond %{HTTP_HOST} ^(.+)$
RewriteRule ^ https://www.%1%{REQUEST_URI} [R=301,L,NE]
RewriteCond %{HTTPS} !=on
RewriteCond %{HTTP:X-Forwarded-Proto} !=https
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L,NE]
`;
// Bu klasörlerde betik ve gizli dosya çalışmaz, açılmaz
const LOCK = `RewriteRule (^|/)\\. - [F,L]
RewriteRule \\.(php\\d?|phtml|phar|pht|cgi|pl|py|sh|sql|gz|zip|bak|log|env)(/|$) - [F,L,NC]
`;
// HSTS yalnızca bu adres içindir: includeSubDomains kökteki siteyi ve diğer alt alan adlarını da bağlardı
const HSTS = '  Header always set Strict-Transport-Security "max-age=31536000"\n';
const rewrite = (rules) => `<IfModule mod_rewrite.c>\nRewriteEngine On\n${rules}</IfModule>\n`;
const headers = (lines) => `<IfModule mod_headers.c>\n${lines}</IfModule>\n`;

/** Paketteki ve sunucudaki kök girdilerin tamamı; bunların dışında hiçbir şey yazılmaz. */
export const OWN = ['tr', 'en', 'admin', 'api', '_app', '_astro', 'media', 'favicon', 'fonts'];
const DROP = ['.htaccess', '.user.ini', 'index.html', 'robots.txt', '404.html'];

export function yanYana(web, rootTpl, php) {
  const csp = rootTpl.match(/Header always set (Content-Security-Policy "[^"]+")/)?.[1].replaceAll(' {{HMS_ORIGIN}}', '');
  if (!csp) throw new Error('root.htaccess.tpl içinde Content-Security-Policy bulunamadı');
  const write = (dir, text) => { fs.mkdirSync(path.join(web, dir), { recursive: true }); fs.writeFileSync(path.join(web, dir, '.htaccess'), HEAD + text); };

  fs.copyFileSync(path.join(web, '404.html'), path.join(web, '_app/404.html'));
  if (fs.existsSync(path.join(web, '.user.ini'))) fs.copyFileSync(path.join(web, '.user.ini'), path.join(web, '_app/.user.ini'));
  for (const f of DROP) fs.rmSync(path.join(web, f), { force: true });

  for (const dir of ['tr', 'en']) write(dir, `DirectoryIndex index.html
AddDefaultCharset utf-8
ErrorDocument 404 /_app/index.php
${rewrite(CANON + LOCK)}${headers(`  Header set Cache-Control "no-cache"
${HSTS}  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
  Header always set X-Frame-Options "SAMEORIGIN"
  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=()"
  Header always set ${csp}
`)}`);
  // Panel ve API adresleri ön denetleyiciye gider; Authorization başlığı PHP'ye geçirilir
  for (const dir of ['admin', 'api']) write(dir, rewrite(`${CANON}RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]\nRewriteRule ^ /_app/index.php [L,QSA]\n`));
  write('_app', `# Panel PHP 8.2+ ister. Kökteki site daha eski bir sürümdeyse yalnızca bu klasörün sürümü aşağıda seçilir.
${php ? '' : '# Gerekirse alttaki üç satırın başındaki # işaretini silin (ea-php83 sunucuda kurulu olmalı):\n'}${['<IfModule mime_module>', `  AddHandler application/x-httpd-${php || 'ea-php83'} .php`, '</IfModule>'].map((l) => (php ? l : `#${l}`)).join('\n')}
${rewrite('RewriteRule !^index\\.php$ - [F,L]\n')}${headers(`${HSTS}  Header set X-LiteSpeed-Cache-Control "no-cache"
  Header unset X-Powered-By
  Header always unset X-Powered-By
`)}`);
  const types = 'AddType image/avif .avif\nAddType image/webp .webp\n';
  for (const dir of ['_astro', 'media', 'favicon', 'fonts'].filter((d) => fs.existsSync(path.join(web, d)))) {
    write(dir, types + rewrite(LOCK) + headers(`  Header set Cache-Control "public, max-age=${dir === '_astro' ? '31536000, immutable' : '2592000'}"\n  Header always set X-Content-Type-Options "nosniff"\n`));
  }
}
