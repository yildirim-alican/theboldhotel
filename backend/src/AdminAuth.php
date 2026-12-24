<?php
declare(strict_types=1);
namespace TBH;

/** Kurulum, giriş ve iki adımlı doğrulama ekranları. */
final class AdminAuth
{
    /**
     * Tarayıcıdan ilk kurulum (SSH gerekmez): yalnızca hiç kullanıcı yokken ve .env içindeki SETUP_KEY bilinerek açılır.
     * Veritabanı boşsa tabloları kurar (migrations), içerik yoksa başlangıç içeriğini yükler, ardından ilk yöneticiyi oluşturur.
     */
    public static function setup(bool $post): never
    {
        $key = (string)env('SETUP_KEY', '');
        $state = self::installState();
        if (strlen($key) < 24 || ($state['db'] && $state['schema'] && self::hasUsers())) redirect('/admin/giris');
        $error = $state['db'] ? null : 'Veritabanına bağlanılamadı. tbh-backend/.env içindeki DB_NAME, DB_USER ve DB_PASS değerlerini cPanel > MySQL Databases ekranındaki tam adlarla (kullanıcı_ önekiyle) girin.';
        $steps = [];
        if ($post && $state['db']) {
            $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
            $name = trim((string)($_POST['name'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            // Tablolar henüz yokken hız sınırı tutulamaz; anahtar 128 bit rastgeledir
            if ($state['schema'] && !rate_limit('setup:' . client_net(), 5, 900)) $error = 'Çok fazla deneme. 15 dakika sonra yeniden deneyin.';
            elseif (!hash_equals($key, trim((string)($_POST['setup_key'] ?? '')))) { $error = 'Kurulum anahtarı hatalı.'; security_log('setup_key_failed'); }
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') $error = 'Ad ve geçerli bir e-posta girin.';
            else $error = Auth::validatePassword($password, $email);
            if (!$error) {
                try {
                    @set_time_limit(300);
                    $done = Migrator::run();
                    if ($done) $steps[] = count($done) . ' veritabanı adımı uygulandı';
                    if (Seed::isEmpty() && ($dir = Seed::defaultDir())) $steps[] = rtrim(Seed::import($dir), '.');
                    if (self::hasUsers()) redirect('/admin/giris');
                    q("INSERT INTO tbh_users (email, name, password_hash, password_changed_at, role) VALUES (?,?,?,NOW(),'admin')", [$email, mb_substr($name, 0, 120), password_hash($password, PASSWORD_ARGON2ID)]);
                    audit('create', 'user', (string)db()->lastInsertId(), null, ['setup' => $steps]);
                    security_log('setup_completed', ['steps' => count($steps)]);
                    flash('Kurulum tamamlandı' . ($steps ? ' (' . implode('; ', $steps) . ')' : '') . '. Giriş yapın; ardından .env içindeki SETUP_KEY değerini silin.');
                    redirect('/admin/giris');
                } catch (\Throwable $e) {
                    error_log('[tbh] kurulum: ' . $e);
                    $error = 'Kurulum yarıda kaldı: ' . $e->getMessage();
                }
            }
        }
        render('setup', ['title' => 'Kurulum', 'error' => $error, 'bare' => true, 'state' => $state]);
    }

    /** Kurulum ekranı için durum: bağlantı var mı, tablolar kurulu mu, içerik var mı, PHP uygun mu. */
    private static function installState(): array
    {
        $state = ['db' => false, 'schema' => false, 'content' => false, 'php' => PHP_VERSION, 'php_ok' => PHP_VERSION_ID >= 80200,
            'ext' => array_values(array_filter(['pdo_mysql', 'mbstring', 'openssl', 'curl', 'zlib'], fn($x) => !extension_loaded($x))),
            'argon' => defined('PASSWORD_ARGON2ID'), 'storage' => is_writable(storage_path()), 'private' => harden_permissions(), 'seed' => Seed::defaultDir() !== null];
        try { db(); $state['db'] = true; } catch (\Throwable) { return $state; }
        try { q('SELECT 1 FROM tbh_schema_version LIMIT 1'); $state['schema'] = true; } catch (\Throwable) { return $state; }
        try { $state['content'] = !Seed::isEmpty(); } catch (\Throwable) {}
        return $state;
    }

    private static function hasUsers(): bool
    {
        try { return (bool)q('SELECT 1 FROM tbh_users LIMIT 1')->fetchColumn(); } catch (\PDOException) { return false; }
    }

    public static function login(bool $post): never
    {
        if (strlen((string)env('SETUP_KEY', '')) >= 24 && !self::hasUsers()) redirect('/admin/kurulum');
        harden_permissions();   // FTP ile 644 yüklenen .env ilk girişte yalnızca sahibine açılır
        $error = null;
        if ($post) {
            // Önce insan doğrulaması: geçmeyen istek parola denemesine hiç ulaşmaz
            $error = self::humanCheck();
            $error ??= Auth::attemptPassword((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
            if (!$error) redirect('/admin/2fa');
        }
        render('login', ['title' => 'Giriş', 'error' => $error, 'captcha' => Captcha::image(), 'bare' => true]);
    }

    /** "Ben robot değilim" kutusu, görünmeyen tuzak alan ve harf-rakam kodu; hata metni döndürür. */
    private static function humanCheck(): ?string
    {
        if (!rate_limit('captcha:' . client_net(), 30, 900)) return 'Çok fazla deneme. 15 dakika sonra yeniden deneyin.';
        $code = Captcha::verify((string)($_POST['captcha'] ?? ''));
        if (($_POST['website'] ?? '') !== '' || empty($_POST['human'])) { security_log('captcha_failed', ['reason' => 'checkbox']); return '“Ben robot değilim” kutusunu işaretleyin.'; }
        if (!$code) { security_log('captcha_failed', ['reason' => 'code']); return 'Doğrulama kodu hatalı veya süresi doldu; yeni kodu girin.'; }
        return null;
    }

    public static function mfa(bool $post): never
    {
        $u = Auth::pendingUser() ?? redirect('/admin/giris');
        if (Auth::mfaOptional($u)) { Auth::signInWithoutMfa($u); redirect('/admin/'); }
        $setup = !$u['totp_secret'];
        if ($setup) $_SESSION['totp_setup'] ??= Totp::secret();
        $error = null;
        if ($post) {
            if (Auth::completeMfa($u, (string)($_POST['code'] ?? ''), $setup ? $_SESSION['totp_setup'] : null)) redirect('/admin/');
            $error = 'Kod geçersiz. Cihaz saatinizin doğru olduğundan emin olun.';
        }
        render('mfa', ['title' => 'İki adımlı doğrulama', 'bare' => true, 'error' => $error, 'setup' => $setup,
            'secret' => $setup ? $_SESSION['totp_setup'] : null, 'uri' => $setup ? Totp::uri($_SESSION['totp_setup'], $u['email']) : null]);
    }
}
