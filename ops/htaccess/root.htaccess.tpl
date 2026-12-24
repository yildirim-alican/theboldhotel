# ==== The Bold Hotel — public_html/.htaccess (Apache / LiteSpeed) ====
# Otomatik üretilir: ops/deploy/render-htaccess.mjs. Elle düzenlemeyin; şablon: ops/htaccess/root.htaccess.tpl
# Her yayın paketi bu dosyayı yeniden yazar. cPanel > MultiPHP Manager'ın eklediği PHP sürüm satırı aşağıdaki
# blokta paketle birlikte gelir (.env.paket > PHP_HANDLER); boşsa sunucunun varsayılan PHP sürümü kullanılır.

{{PHP_HANDLER}}

Options -Indexes -MultiViews
DirectoryIndex index.html
AddDefaultCharset utf-8
ErrorDocument 404 /_app/index.php
ErrorDocument 410 /410.html

<IfModule mod_rewrite.c>
RewriteEngine On

# --- Kanonik alan adı: HTTPS + www (tek adım, zincirsiz) ---
# cPanel AutoSSL / Let's Encrypt doğrulaması (.well-known) yönlendirilmez.
# Cloudflare ya da başka bir vekil HTTPS'i önde sonlandırıyorsa X-Forwarded-Proto'ya bakılır (yönlendirme döngüsü olmaz).
RewriteCond %{REQUEST_URI} !^/\.well-known/
RewriteCond %{HTTP_HOST} !^www\. [NC]
RewriteCond %{HTTP_HOST} ^(.+)$
RewriteRule ^ https://www.%1%{REQUEST_URI} [R=301,L,NE]
RewriteCond %{REQUEST_URI} !^/\.well-known/
RewriteCond %{HTTPS} !=on
RewriteCond %{HTTP:X-Forwarded-Proto} !=https
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L,NE]
# --- /Kanonik alan adı ---

# --- Gizli dosyalar ---
RewriteRule (^|/)\.(?!well-known/) - [F,L]
RewriteRule ^(composer\.(json|lock)|\.env.*|.*\.sql(\.gz)?|error_log|php\.ini|.*\.(log|bak|zip))$ - [F,L]
RewriteRule (^|/)error_log$ - [F,L]
# /_app yalnızca ön denetleyiciyi barındırır; kaynak kod ya da yedek yanlışlıkla buraya yüklenirse açılmaz
RewriteRule ^_app/(?!index\.php$) - [F,L]
RewriteRule ^(tbh-backend|tbh-backups)(/|$) - [F,L]
# Web kökünde çalışabilen tek betik ön denetleyicidir (eski siteden kalan ya da sonradan bırakılan .php dosyaları çalışmaz)
RewriteCond %{REQUEST_URI} !^/_app/index\.php$
RewriteRule \.(php\d?|phtml|phar|pht|cgi|pl|py|sh)(/|$) - [F,L,NC]

# --- Panel ve API → PHP ön denetleyici (Authorization başlığını PHP'ye geçir) ---
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteRule ^(admin|yonetim|api)(/.*)?$ _app/index.php [L,QSA]

# --- Yönlendirmeler (panel > Yönlendirmeler) ---
{{REDIRECTS}}

# --- Dil önekleri: site /tr/ ve /en/ altındadır ---
RewriteRule ^$ /tr/ [R=301,L]
# Öneksiz eski Türkçe adresler (/odalar/, /the-bold-hotel/<yazı>/ …): sayfa /tr/ altında varsa tek adımda oraya
RewriteCond %{DOCUMENT_ROOT}/tr/$1/index.html -f
RewriteRule ^([^.]+?)/?$ /tr/$1/ [R=301,L]

# --- Sondaki eğik çizgi standardı (dosya olmayan yollar) ---
RewriteCond %{REQUEST_URI} !^/\.well-known/
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_URI} !\.[a-z0-9]{2,5}$ [NC]
RewriteCond %{REQUEST_URI} !/$
RewriteRule ^(.*)$ /$1/ [R=301,L]
</IfModule>

# --- Önbellek ---
<IfModule mod_headers.c>
  <FilesMatch "\.(html)$">
    Header set Cache-Control "no-cache"
  </FilesMatch>
  <If "%{REQUEST_URI} =~ m#^/(_astro|_img)/#">
    Header set Cache-Control "public, max-age=31536000, immutable"
  </If>
  <If "%{REQUEST_URI} =~ m#^/(media|favicon)/#">
    Header set Cache-Control "public, max-age=2592000"
  </If>
  <FilesMatch "^(llms(-full)?\.txt|robots\.txt|sitemap.*\.xml)$">
    Header set Cache-Control "public, max-age=3600"
  </FilesMatch>

  # --- Güvenlik başlıkları ---
  Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains; preload"
  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
  Header always set X-Frame-Options "SAMEORIGIN"
  Header always set Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=()"
  # GTM container'ı Google Ads (AW-11230636686) içeriyor → googleadservices / doubleclick / googlesyndication izinli olmalı
  # Panel dışarıda tutulur: PHP-FPM'de .htaccess başlığı PHP'nin gönderdiğini ezer, panelin nonce'lu politikası kaybolurdu
  <If "!(%{THE_REQUEST} =~ m#^[A-Z]+ /(admin|yonetim)([/?\s])#)">
    Header always set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://connect.facebook.net https://pagead2.googlesyndication.com https://www.googletagmanager.com https://www.google-analytics.com https://www.googleadservices.com https://googleads.g.doubleclick.net https://challenges.cloudflare.com; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://www.facebook.com https://www.google-analytics.com https://www.googletagmanager.com https://*.google.com https://www.google.com.tr https://*.gstatic.com https://pagead2.googlesyndication.com https://googleads.g.doubleclick.net https://*.doubleclick.net; font-src 'self' data:; connect-src 'self' https://www.facebook.com https://connect.facebook.net https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://pagead2.googlesyndication.com https://www.google.com https://googleads.g.doubleclick.net https://*.doubleclick.net; frame-src https://www.google.com https://td.doubleclick.net https://www.googletagmanager.com https://challenges.cloudflare.com {{HMS_ORIGIN}}; form-action 'self' {{HMS_ORIGIN}}; base-uri 'self'; object-src 'none'; upgrade-insecure-requests"
  </If>

  # --- Panel (/admin): içerik güvenlik politikasını (istek başına anahtarlı) PHP gönderir, bkz. backend/src/Admin.php.
  #     (İç yönlendirme REQUEST_URI'yi /_app/index.php yaptığı için özgün isteğe THE_REQUEST ile bakılır.) ---
  <If "%{THE_REQUEST} =~ m#^[A-Z]+ /(admin|yonetim)([/?\s])#">
    Header always set X-Frame-Options "DENY"
    Header always set Referrer-Policy "no-referrer"
    Header always set Cache-Control "no-store"
    Header always set X-Robots-Tag "noindex, nofollow"
  </If>
  # PHP bu başlığı "onsuccess" tablosuna yazar; yalnızca "always" silmek yetmez
  Header unset X-Powered-By
  Header always unset X-Powered-By
</IfModule>

# --- MIME ve sıkıştırma ---
AddType image/avif .avif
AddType image/webp .webp
AddType application/manifest+json .webmanifest
AddType text/plain .txt
<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/plain text/css text/xml application/xml application/javascript application/json application/manifest+json image/svg+xml
</IfModule>
<IfModule mod_brotli.c>
  AddOutputFilterByType BROTLI_COMPRESS text/html text/plain text/css text/xml application/xml application/javascript application/json image/svg+xml
</IfModule>

# --- /media altında script çalıştırma kapalı ---
<If "%{REQUEST_URI} =~ m#^/media/#">
  <FilesMatch "\.(php|phtml|phar|pl|py|cgi|sh)$">
    Require all denied
  </FilesMatch>
</If>
