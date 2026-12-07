<?php
// Üretim .env'sini ve veritabanı kurulum SQL'ini kriptografik rastgele sırlarla üretir.
//   php bin/generate-env.php --out=/home/USER/tbh-backend/.env [--db-name=theboldhotel] [--db-user=tbh_app] [--site=https://www.theboldhotel.com] [--db-host=localhost]
// - Sırlar ekrana YAZILMAZ; dosyaya (0600) yazılır. Var olan dosyanın üzerine yazmaz.
// - db-setup.sql (0600) çıktısını MySQL'de root ile bir kez çalıştırıp hemen silin.
// - Dolduracağınız alanlar (SMTP, HMS, GitHub, Google) boş bırakılır; bkz. docs/guvenlik.md.
declare(strict_types=1);

$opt = getopt('', ['out:', 'db-name::', 'db-user::', 'site::', 'db-host::']);
$out = $opt['out'] ?? null;
if (!$out) { fwrite(STDERR, "Kullanım: php bin/generate-env.php --out=<.env yolu> [--db-name= --db-user= --site= --db-host=]\n"); exit(1); }
if (file_exists($out)) { fwrite(STDERR, "Reddedildi: $out zaten var (sırların üzerine yazılmaz). Önce güvenli bir yere taşıyın.\n"); exit(1); }
$dir = dirname($out);
if (!is_dir($dir) || !is_writable($dir)) { fwrite(STDERR, "Klasör yazılamıyor: $dir\n"); exit(1); }

$hex = fn(int $bytes) => bin2hex(random_bytes($bytes));
// Karışabilen karakterler (0/O, 1/l/I) yok; her 7. karakter sembol; harf+rakam+sembol garantili.
$pw = function (int $len): string {
    $a = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $sym = '-_.!';
    do {
        $p = '';
        for ($i = 0; $i < $len; $i++) $p .= $i % 7 === 6 ? $sym[random_int(0, 3)] : $a[random_int(0, strlen($a) - 1)];
    } while (!preg_match('/[a-z]/', $p) || !preg_match('/[A-Z]/', $p) || !preg_match('/\d/', $p));
    return $p;
};
$dbName = $opt['db-name'] ?? 'theboldhotel';
$dbUser = $opt['db-user'] ?? 'tbh_app';
$dbHost = $opt['db-host'] ?? 'localhost';
$site = rtrim($opt['site'] ?? 'https://www.theboldhotel.com', '/');
if (!preg_match('#^https://#', $site)) { fwrite(STDERR, "--site https:// ile başlamalı.\n"); exit(1); }
if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName . $dbUser)) { fwrite(STDERR, "Veritabanı ve kullanıcı adı yalnızca harf, rakam ve alt çizgi içerebilir.\n"); exit(1); }
$dbPass = $pw(28);

$tpl = (string)file_get_contents(__DIR__ . '/../.env.example');
$set = [
    'APP_ENV' => 'production', 'APP_SALT' => $hex(32), 'APP_KEY' => base64_encode(random_bytes(32)), 'SITE_URL' => $site,
    'DB_HOST' => $dbHost, 'DB_NAME' => $dbName, 'DB_USER' => $dbUser, 'DB_PASS' => $dbPass,
    'EXPORT_TOKEN' => $hex(32), 'BUILD_CALLBACK_TOKEN' => $hex(32), 'INDEXNOW_KEY' => $hex(16),
];
foreach ($set as $k => $v) {
    $tpl = preg_replace_callback('/^' . preg_quote($k, '/') . '=.*$/m', fn() => $k . '=' . $v, $tpl, 1, $n);
    if (!$n) $tpl .= "\n$k=$v";
}
$old = umask(0077);
file_put_contents($out, $tpl, LOCK_EX);
@chmod($out, 0600);

$sql = $dir . '/db-setup.sql';
$esc = fn(string $s) => str_replace(['\\', "'"], ['\\\\', "\\'"], $s);
file_put_contents($sql, "-- Bir kez root ile çalıştırın, sonra bu dosyayı güvenle silin (shred -u).\n"
    . "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n"
    . "CREATE USER IF NOT EXISTS '$dbUser'@'$dbHost' IDENTIFIED BY '" . $esc($dbPass) . "';\n"
    . "-- En az yetki: yalnızca bu veritabanı; FILE, SUPER, PROCESS, GRANT OPTION ve *.* yok. LOCK TABLES mysqldump yedeği için gerekir.\n"
    . "GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES, LOCK TABLES ON `$dbName`.* TO '$dbUser'@'$dbHost';\n"
    . "FLUSH PRIVILEGES;\n", LOCK_EX);
@chmod($sql, 0600);
umask($old);

echo "Yazıldı: $out (0600)\nYazıldı: $sql (0600) — uygulayıp silin\n\n";
echo "Sonraki adımlar:\n";
echo " 1. APP_KEY'i parola yöneticisine ve çevrimdışı bir yedeğe kopyalayın (kaybolursa şifreli token'lar ve 2FA sırları çözülemez).\n";
echo " 2. EXPORT_TOKEN ve BUILD_CALLBACK_TOKEN değerlerini GitHub → Settings → Environments → production → Secrets içine girin.\n";
echo " 3. .env içindeki boş alanları (SMTP, HMS, GitHub, Google) doldurun; ADMIN_IP_ALLOWLIST ve SECURITY_ALERT_TO'yu ayarlayın.\n";
echo " 4. php bin/migrate.php && php bin/create-user.php ... && php bin/security-audit.php --url=$site\n";
