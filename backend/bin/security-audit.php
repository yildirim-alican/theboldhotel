<?php
// Güvenlik denetimi: yapılandırma + veritabanı + (isteğe bağlı) canlı site.
//   php bin/security-audit.php [--url=https://www.theboldhotel.com] [--json] [--mail]
// Çıkış kodu: 0 = kritik bulgu yok, 1 = kritik bulgu var. Haftalık cron önerilir.
// --mail: bulgu varsa SECURITY_ALERT_TO adresine özet gönderir. Sır değerleri çıktıya asla yazılmaz.
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require_cli();

use TBH\Secrets;

$opt = getopt('', ['url::', 'json', 'mail']);
$res = [];
$add = function (string $sev, string $area, string $msg) use (&$res): void { $res[] = ['sev' => $sev, 'area' => $area, 'msg' => $msg]; };
$ok = fn(string $a, string $m) => $add('OK', $a, $m);
$warn = fn(string $a, string $m) => $add('UYARI', $a, $m);
$crit = fn(string $a, string $m) => $add('KRİTİK', $a, $m);
$posix = PHP_OS_FAMILY !== 'Windows';

// ---- 1) .env ve sırlar ----
$prod = env('APP_ENV') === 'production';
$prod ? $ok('env', 'APP_ENV=production') : $warn('env', 'APP_ENV production değil (yerel/staging ise beklenir)');
if (is_dev() && str_starts_with((string)env('SITE_URL', ''), 'https://')) $crit('env', 'Canlı adreste APP_ENV=development: 2FA zorunluluğu ve hata gizleme kapalı!');
$envFile = getenv('TBH_ENV_FILE') ?: TBH_ROOT . '/.env';
if (is_file($envFile) && $posix) {
    $mode = fileperms($envFile) & 0777;
    ($mode & 077) ? $crit('env', sprintf('.env izinleri %04o: yalnızca sahibi okuyabilmeli (chmod 600)', $mode)) : $ok('env', '.env izinleri 600');
}
$pub = realpath(public_dir()) ?: '';
if ($pub !== '' && is_file($envFile) && str_starts_with((string)realpath($envFile), $pub . DIRECTORY_SEPARATOR)) $crit('env', '.env web kökü içinde!');
Secrets::available() ? $ok('sır', 'APP_KEY geçerli (32 bayt)') : $crit('sır', 'APP_KEY yok/geçersiz: token ve 2FA sırları şifrelenemez');
$salt = (string)env('APP_SALT', '');
(strlen($salt) >= 32 && !in_array($salt, ['dev-salt', 'change-me', 'uzun-rastgele-bir-deger'], true)) ? $ok('sır', 'APP_SALT güçlü') : $crit('sır', 'APP_SALT zayıf/varsayılan');
$v = (string)env('EXPORT_TOKEN', '');
(strlen($v) < 32 || str_starts_with($v, 'dev-')) ? $crit('sır', 'EXPORT_TOKEN yok, kısa (<32) ya da geliştirme değeri') : $ok('sır', 'EXPORT_TOKEN yeterli uzunlukta');
$dbPass = (string)env('DB_PASS', '');
(strlen($dbPass) >= 20 && !str_contains($dbPass, 'dev_')) ? $ok('db', 'DB_PASS ≥ 20 karakter') : $crit('db', 'DB_PASS kısa (<20) ya da geliştirme değeri');
in_array(env('DB_USER'), ['root', 'admin', ''], true) ? $crit('db', 'DB_USER ayrıcalıklı hesap (root/admin): uygulama için en az yetkili kullanıcı kullanın') : $ok('db', 'DB_USER ayrıcalıklı değil');
$site = (string)env('SITE_URL', '');
str_starts_with($site, 'https://') ? $ok('env', 'SITE_URL https') : ($prod ? $crit('env', 'SITE_URL https değil') : $warn('env', 'SITE_URL https değil'));
$allow = array_filter(array_map('trim', explode(',', (string)env('ADMIN_IP_ALLOWLIST', ''))));
$allow ? $ok('ağ', 'Panel IP kısıtı etkin (' . count($allow) . ' kayıt)') : $warn('ağ', 'ADMIN_IP_ALLOWLIST boş: panel her IP’den erişilebilir (2FA tek savunma; IP kısıtı ya da Cloudflare Access önerilir)');
env('SECURITY_ALERT_TO') ? $ok('izleme', 'SECURITY_ALERT_TO tanımlı') : $warn('izleme', 'SECURITY_ALERT_TO yok: uyarı e-postası gönderilemez');
if (!defined('PASSWORD_ARGON2ID')) $crit('php', 'argon2id desteği yok');
if (version_compare(PHP_VERSION, '8.2.0', '<')) $crit('php', 'PHP ' . PHP_VERSION . ' desteklenmiyor (≥ 8.2)');

// ---- 2) Dosya sistemi ----
$st = TBH_ROOT . '/storage';
if (is_dir($st) && $posix) {
    $m = fileperms($st) & 0777;
    ($m & 007) ? $crit('dosya', sprintf('storage izinleri %04o: "diğer" erişimini kapatın (chmod 750)', $m)) : $ok('dosya', 'storage izinleri uygun');
}
if ($pub !== '') {
    // Web kökünde yalnızca ön denetleyici çalıştırılabilir; döküm ve arşiv dosyaları bırakılmaz
    $stray = [];
    // Yan yana kurulumda kökteki diğer sitenin dosyaları denetlenmez, yalnızca bu sistemin klasörlerine bakılır
    $own = env('SHARED_ROOT') === '1' ? array_filter(array_map(fn($d) => "$pub/$d", ['tr', 'en', 'admin', 'api', '_app', '_astro', 'media', 'favicon', 'fonts']), 'is_dir') : [$pub];
    foreach ($own as $dir) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($pub) + 1));
        if ($rel !== '_app/index.php' && !str_starts_with($rel, '.well-known/') && preg_match('/\.(php\d?|phtml|phar|cgi|sql|gz|zip|bak|env)$/i', $rel)) $stray[] = $rel;
    }
    $stray ? $crit('dosya', count($stray) . ' beklenmeyen dosya web kökünde: ' . implode(', ', array_slice($stray, 0, 5))) : $ok('dosya', 'Web klasörlerinde beklenmeyen betik, döküm ya da arşiv yok');
    $left = array_map('basename', array_merge(glob(dirname($pub) . '/veritabani.sql') ?: [], glob(dirname($pub) . '/*-ilk-kurulum.zip') ?: []));
    if ($left) $warn('dosya', 'Kurulum dosyası sunucuda kalmış, silin: ' . implode(', ', $left));
}
$bdir = backup_dir();
if ($pub !== '' && is_dir($bdir) && str_starts_with((string)realpath($bdir), $pub . DIRECTORY_SEPARATOR)) $crit('yedek', 'BACKUP_DIR web kökü içinde!');
$backups = is_dir($bdir) ? (glob("$bdir/db-*.sql.gz") ?: []) : [];
if ($backups) {
    $age = (time() - max(array_map('filemtime', $backups))) / 3600;
    $age > 48 ? $crit('yedek', sprintf('Son yedek %.0f saat önce', $age)) : $ok('yedek', sprintf('Son yedek %.0f saat önce', $age));
} else $warn('yedek', 'Yedek bulunamadı (cron/daily.php çalışıyor mu?)');

// ---- 3) Veritabanı ----
try {
    $grants = array_map('current', q('SHOW GRANTS FOR CURRENT_USER()')->fetchAll(PDO::FETCH_NUM));
    $bad = array_filter($grants, fn($g) => preg_match('/ON \*\.\*/i', $g) && !preg_match('/^GRANT USAGE/i', $g)
        && preg_match('/\b(ALL PRIVILEGES|SUPER|FILE|GRANT OPTION|PROCESS|SHUTDOWN|CREATE USER)\b/i', $g));
    $bad ? $crit('db', 'Uygulama kullanıcısında geniş yetki var (*.* ALL/SUPER/FILE/GRANT OPTION): en az yetki ilkesi') : $ok('db', 'DB kullanıcısı yetkileri dar kapsamlı');
    $who = (string)q('SELECT CURRENT_USER()')->fetchColumn();
    str_ends_with($who, '@%') ? $warn('db', "DB kullanıcısı her hosttan bağlanabilir ($who): localhost/özel IP ile sınırlayın") : $ok('db', "DB kullanıcı kapsamı: $who");

    if (strlen((string)env('SETUP_KEY', '')) > 0 && q('SELECT 1 FROM tbh_users LIMIT 1')->fetchColumn()) $warn('sır', 'SETUP_KEY hâlâ dolu: kurulum bitti, .env içindeki değeri boşaltın');
    $admins = (int)q("SELECT COUNT(*) FROM tbh_users WHERE role = 'admin' AND active = 1")->fetchColumn();
    if ($admins === 0) $crit('hesap', 'Etkin yönetici yok');
    elseif ($admins === 1) $warn('hesap', 'Tek yönetici var: erişim kaybına karşı ikinci (acil durum) yönetici hesabı açın');
    else $ok('hesap', "$admins etkin yönetici");
    if ($admins > 3) $warn('hesap', "$admins yönetici: gereğinden fazla, rolleri daraltın (en az yetki)");
    $noMfa = q("SELECT email FROM tbh_users WHERE active = 1 AND totp_secret IS NULL AND created_at < NOW() - INTERVAL 7 DAY")->fetchAll(PDO::FETCH_COLUMN);
    $noMfa ? $warn('hesap', '7+ gündür 2FA kurmayan hesap: ' . implode(', ', $noMfa)) : $ok('hesap', 'Tüm etkin hesaplarda 2FA kurulu');
    $plain = (int)q("SELECT COUNT(*) FROM tbh_users WHERE totp_secret IS NOT NULL AND totp_secret NOT LIKE 'enc1:%'")->fetchColumn();
    $plain ? $warn('hesap', "$plain hesapta TOTP sırrı hâlâ düz metin: panelden 2FA'yı sıfırlayıp yeniden kurdurun") : $ok('hesap', 'TOTP sırları şifreli');
    $default = q("SELECT email FROM tbh_users WHERE active = 1 AND must_change_password = 1 AND totp_secret IS NULL AND role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
    if ($default) $crit('hesap', 'Varsayılan parolası hâlâ geçerli yönetici: ' . implode(', ', $default) . ' (hemen giriş yapıp parolayı değiştirin ve 2FA kurun)');
    $test = q("SELECT email FROM tbh_users WHERE active = 1 AND (email LIKE '%@example.%' OR email LIKE '%.test' OR email LIKE 'test%' OR email LIKE 'dev@%')")->fetchAll(PDO::FETCH_COLUMN);
    if ($test) $crit('hesap', 'Test/örnek hesap etkin: ' . implode(', ', $test));
    $stale = q("SELECT email FROM tbh_users WHERE active = 1 AND role = 'admin' AND COALESCE(last_login_at, created_at) < NOW() - INTERVAL 90 DAY")->fetchAll(PDO::FETCH_COLUMN);
    if ($stale) $warn('hesap', '90+ gündür giriş yapmayan yönetici: ' . implode(', ', $stale));
    $oldPw = (int)q("SELECT COUNT(*) FROM tbh_users WHERE active = 1 AND COALESCE(password_changed_at, created_at) < NOW() - INTERVAL 365 DAY")->fetchColumn();
    if ($oldPw) $warn('hesap', "$oldPw hesapta parola 1 yıldan eski");
    $must = (int)q("SELECT COUNT(*) FROM tbh_users WHERE must_change_password = 1 AND created_at < NOW() - INTERVAL 3 DAY")->fetchColumn();
    if ($must) $warn('hesap', "$must hesap 3+ gündür geçici parolayı değiştirmedi");
    $zombie = q('UPDATE tbh_user_sessions SET revoked_at = NOW() WHERE revoked_at IS NULL AND last_seen_at < NOW() - INTERVAL 1 DAY')->rowCount();
    $zombie ? $warn('oturum', "$zombie eski (24s+) açık oturum kaydı sonlandırıldı") : $ok('oturum', 'Eski açık oturum yok');

    $f24 = (int)q("SELECT COUNT(*) FROM tbh_login_attempts WHERE success = 0 AND created_at > NOW() - INTERVAL 1 DAY")->fetchColumn();
    if ($f24 > 50) $crit('saldırı', "Son 24 saatte $f24 başarısız giriş (kaba kuvvet şüphesi): IP'leri inceleyin/engelleyin");
    elseif ($f24 > 15) $warn('saldırı', "Son 24 saatte $f24 başarısız giriş");
    else $ok('saldırı', "Son 24 saatte $f24 başarısız giriş");
    foreach (q("SELECT ip, COUNT(*) c FROM tbh_login_attempts WHERE success = 0 AND created_at > NOW() - INTERVAL 1 DAY GROUP BY ip HAVING c >= 10 ORDER BY c DESC LIMIT 5")->fetchAll() as $r)
        $warn('saldırı', "IP {$r['ip']}: {$r['c']} başarısız deneme (güvenlik duvarı/Cloudflare ile engellemeyi düşünün)");
    $newIps = q("SELECT DISTINCT ip FROM tbh_login_attempts WHERE success = 1 AND created_at > NOW() - INTERVAL 7 DAY AND ip NOT IN (SELECT ip FROM tbh_login_attempts WHERE success = 1 AND created_at <= NOW() - INTERVAL 7 DAY AND ip IS NOT NULL) LIMIT 10")->fetchAll(PDO::FETCH_COLUMN);
    if ($newIps) $warn('saldırı', 'Son 7 günde ilk kez görülen IP’lerden başarılı giriş: ' . implode(', ', $newIps) . ' (beklenen kullanıcılar mı?)');
    $locked = (int)q('SELECT COUNT(*) FROM tbh_users WHERE locked_until > NOW()')->fetchColumn();
    if ($locked) $warn('saldırı', "$locked hesap şu an kilitli");
    $chg = (int)q("SELECT COUNT(*) FROM tbh_audit_log WHERE entity = 'user' AND action <> 'login' AND created_at > NOW() - INTERVAL 7 DAY")->fetchColumn();
    if ($chg) $warn('denetim', "Son 7 günde $chg kullanıcı/rol değişikliği: /admin/denetim kaydından doğrulayın");
} catch (\Throwable $e) {
    $crit('db', 'Veritabanı denetimi yapılamadı: ' . $e->getMessage());
}

// ---- 4) Canlı site (isteğe bağlı) ----
if (!empty($opt['url'])) {
    $base = rtrim((string)$opt['url'], '/');
    $get = function (string $url) : array {
        $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 10, 'ignore_errors' => true, 'follow_location' => 0, 'header' => "User-Agent: tbh-security-audit\r\n"]]);
        $body = @file_get_contents($url, false, $ctx);
        $h = [];
        foreach ($http_response_header ?? [] as $line) if (str_contains($line, ':')) { [$k, $v] = explode(':', $line, 2); $h[strtolower(trim($k))] = trim($v); }
        preg_match('#HTTP/\S+ (\d+)#', $http_response_header[0] ?? '', $m);
        return [(int)($m[1] ?? 0), $h, (string)$body];
    };
    [$c, $h] = $get($base . '/admin/giris');
    if ($c === 0) $warn('canlı', 'Canlı siteye ulaşılamadı: ' . $base);
    else {
        $c === 200 ? $ok('canlı', '/admin/giris 200') : $warn('canlı', "/admin/giris $c (IP kısıtı ya da yönlendirme olabilir)");
        foreach (['strict-transport-security' => 'HSTS', 'x-content-type-options' => 'X-Content-Type-Options', 'content-security-policy' => 'CSP', 'x-frame-options' => 'X-Frame-Options', 'referrer-policy' => 'Referrer-Policy'] as $k => $n)
            isset($h[$k]) ? $ok('canlı', "$n başlığı var") : $crit('canlı', "$n başlığı eksik");
        str_contains($h['cache-control'] ?? '', 'no-store') ? $ok('canlı', 'Panel Cache-Control: no-store') : $crit('canlı', 'Panel Cache-Control: no-store değil');
        str_contains($h['x-robots-tag'] ?? '', 'noindex') ? $ok('canlı', 'Panel noindex') : $warn('canlı', 'Panelde X-Robots-Tag noindex yok');
        isset($h['x-powered-by']) ? $warn('canlı', 'X-Powered-By sürüm sızdırıyor (expose_php=Off)') : $ok('canlı', 'X-Powered-By yok');
        if (preg_match('/(Apache|nginx)\/[\d.]+/', $h['server'] ?? '', $sv)) $warn('canlı', 'Server başlığı sürüm veriyor: ' . $sv[0] . ' (ServerTokens Prod)');
    }
    [$c] = $get($base . '/.env');
    in_array($c, [403, 404, 410], true) ? $ok('canlı', "/.env erişilemez ($c)") : $crit('canlı', "/.env HTTP $c döndü!");
    [$c] = $get($base . '/_app/index.php');
    $c === 200 ? $warn('canlı', '/_app/index.php doğrudan 200 (404/403 beklenir)') : $ok('canlı', "/_app/index.php doğrudan $c");
    [, , $b] = $get($base . '/api/health');
    preg_match('/"php"\s*:/', $b) ? $warn('canlı', '/api/health PHP sürümünü sızdırıyor') : $ok('canlı', '/api/health sürüm sızdırmıyor');
    [$c] = $get($base . '/api/export');
    $c === 401 ? $ok('canlı', '/api/export tokensız 401') : $crit('canlı', "/api/export tokensız $c döndü");
    [$c] = $get(preg_replace('#^https://#', 'http://', $base) . '/tr/');
    in_array($c, [301, 308], true) ? $ok('canlı', 'HTTP → HTTPS yönlendirmesi var') : $crit('canlı', "HTTP → HTTPS yönlendirmesi yok ($c)");
    $host = (string)parse_url($base, PHP_URL_HOST);
    $sock = @stream_socket_client("ssl://$host:443", $en, $es, 10, STREAM_CLIENT_CONNECT, stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => true]]));
    if ($sock) {
        $cert = openssl_x509_parse(stream_context_get_params($sock)['options']['ssl']['peer_certificate']);
        $days = (int)floor(($cert['validTo_time_t'] - time()) / 86400);
        if ($days < 14) $crit('tls', "TLS sertifikası $days gün içinde bitiyor");
        elseif ($days < 30) $warn('tls', "TLS sertifikası $days gün içinde bitiyor");
        else $ok('tls', "TLS sertifikası $days gün geçerli");
    } else $warn('tls', 'TLS bağlantısı doğrulanamadı: ' . ($es ?? ''));
}

// ---- Çıktı ----
$counts = ['KRİTİK' => 0, 'UYARI' => 0, 'OK' => 0];
foreach ($res as $r) $counts[$r['sev']]++;
if (isset($opt['json'])) echo json_encode(['counts' => $counts, 'findings' => $res], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
else {
    foreach ($res as $r) printf("  %-7s [%s] %s\n", $r['sev'], $r['area'], $r['msg']);
    printf("\nÖzet: %d kritik, %d uyarı, %d tamam\n", $counts['KRİTİK'], $counts['UYARI'], $counts['OK']);
}
security_log('audit_run', $counts);
try { audit('security_audit', 'system', null, null, $counts); } catch (\Throwable) {}
if (isset($opt['mail']) && ($counts['KRİTİK'] || $counts['UYARI']) && env('SECURITY_ALERT_TO')) {
    $lines = array_map(fn($r) => "{$r['sev']} [{$r['area']}] {$r['msg']}", array_filter($res, fn($r) => $r['sev'] !== 'OK'));
    try { TBH\Mailer::send((string)env('SECURITY_ALERT_TO'), "[The Bold Hotel] Güvenlik denetimi: {$counts['KRİTİK']} kritik, {$counts['UYARI']} uyarı", implode("\n", $lines)); }
    catch (\Throwable $e) { fwrite(STDERR, 'Uyarı e-postası gönderilemedi: ' . $e->getMessage() . "\n"); }
}
exit($counts['KRİTİK'] ? 1 : 0);
