<?php
declare(strict_types=1);
namespace TBH;

/**
 * Giriş akışı: parola (argon2id) → TOTP (zorunlu; yoksa kurulum) → oturum.
 * Roller ve izinler veritabanındadır (tbh_roles, tbh_role_permissions); tablo yoksa yerleşik varsayılan kullanılır.
 * Her oturum tbh_user_sessions'ta izlenir (listele / uzaktan sonlandır); giriş denemeleri tbh_login_attempts'e yazılır.
 */
final class Auth
{
    public const MIN_PASSWORD = 12;
    public const IDLE_SECONDS = 900;
    private const MAX_PASSWORD_BYTES = 1024;
    private const PENDING_SECONDS = 600;

    /** Veritabanı henüz kurulmadıysa (ilk migration öncesi) kullanılan yedek izin matrisi. */
    private const FALLBACK = [
        'admin' => ['*'],
        'editor' => ['dashboard', 'pages', 'rooms', 'media', 'faqs', 'places', 'landmarks', 'posts'],
        'seo' => ['dashboard', 'pages', 'posts', 'media', 'redirects', 'notfound', 'seo', 'ai'],
        'sales' => ['dashboard', 'leads', 'partners'],
        'translator' => ['dashboard', 'pages', 'rooms', 'media'],
    ];

    /** @return array<string, string[]> rol → modüller */
    public static function permissions(): array
    {
        static $perm = null;
        if ($perm !== null) return $perm;
        try {
            $perm = [];
            foreach (q('SELECT role, module FROM tbh_role_permissions ORDER BY role, module') as $r) $perm[$r['role']][] = $r['module'];
            if (!$perm) $perm = self::FALLBACK;
        } catch (\Throwable) {
            $perm = self::FALLBACK;
        }
        return $perm;
    }

    /** @return array<string, string> rol → etiket */
    public static function roles(): array
    {
        try {
            $rows = q('SELECT role, label FROM tbh_roles ORDER BY is_system DESC, role')->fetchAll();
            if ($rows) return array_column($rows, 'label', 'role');
        } catch (\Throwable) {}
        return array_combine(array_keys(self::FALLBACK), array_keys(self::FALLBACK));
    }

    public static function user(): ?array
    {
        static $u = false;
        if ($u !== false) return $u;
        $u = null;
        if (empty($_SESSION['uid']) || empty($_SESSION['mfa'])) return null;
        $row = q('SELECT id, email, name, role, translator_lang, must_change_password FROM tbh_users WHERE id = ? AND active = 1', [$_SESSION['uid']])->fetch();
        if (!$row) return null;
        $token = (string)($_SESSION['stoken'] ?? '');
        $sess = $token === '' ? null : q('SELECT last_seen_at FROM tbh_user_sessions WHERE token_hash = ? AND user_id = ? AND revoked_at IS NULL', [hash('sha256', $token), $row['id']])->fetch();
        if (!$sess) { $_SESSION['uid'] = null; $_SESSION['mfa'] = false; return null; }   // sonlandırılmış / bilinmeyen oturum
        if (time() - strtotime($sess['last_seen_at']) > 60) q('UPDATE tbh_user_sessions SET last_seen_at = NOW() WHERE token_hash = ?', [hash('sha256', $token)]);
        return $u = $row;
    }

    public static function can(string $module): bool
    {
        $u = self::user();
        if (!$u) return false;
        $allowed = self::permissions()[$u['role']] ?? [];
        return in_array('*', $allowed, true) || in_array($module, $allowed, true);
    }

    public static function require(string $module): array
    {
        $u = self::user();
        if (!$u) redirect('/admin/giris');
        if ($u['must_change_password'] && !str_starts_with((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/admin/hesabim')) {
            flash('Devam etmeden önce geçici parolanızı değiştirin.', 'warn');
            redirect('/admin/hesabim');
        }
        if (!self::can($module)) { http_response_code(403); exit('Bu modüle erişim yetkiniz yok.'); }
        return $u;
    }

    /** Giriş (kimliği doğrulanmış, 2FA bekleyen) ve oturumdaki herkes için yalnızca kimlik ister; modül izni aramaz. */
    public static function requireLogin(): array
    {
        return self::user() ?? redirect('/admin/giris');
    }

    private static function logAttempt(string $email, bool $ok, string $reason): void
    {
        try { q('INSERT INTO tbh_login_attempts (email, ip, success, reason) VALUES (?,?,?,?)', [mb_substr($email, 0, 190), client_ip(), (int)$ok, $reason]); } catch (\Throwable) {}
    }

    /** @return string|null hata mesajı */
    public static function attemptPassword(string $email, string $password): ?string
    {
        $email = mb_strtolower(trim($email));
        $wrong = 'Kullanıcı adı veya parola hatalı ya da hesap geçici olarak kilitli.';   // tek ileti: hesabın varlığı ve kilidi dışarıya sızmaz
        $password = substr($password, 0, self::MAX_PASSWORD_BYTES);
        if (!rate_limit('login:' . client_net(), 10, 900)) { self::logAttempt($email, false, 'rate_limited'); return 'Çok fazla deneme. 15 dakika sonra tekrar deneyin.'; }
        $u = q('SELECT * FROM tbh_users WHERE email = ? AND active = 1', [$email])->fetch();
        // Kullanıcı yokken ya da kilitliyken de aynı süre harcanır (zamanlama ile hesap keşfi engellenir)
        $match = password_verify($password, $u ? $u['password_hash'] : self::dummyHash());
        $locked = $u && $u['locked_until'] && strtotime($u['locked_until']) > time();
        if (!$u || $locked || !$match) {
            // Süresi dolan kilitten sonra sayaç baştan başlar; artış tek sorguda yapılır (eşzamanlı denemeler sayacı atlatamaz)
            if ($u && !$locked) q('UPDATE tbh_users SET failed_logins = IF(locked_until IS NULL, failed_logins + 1, 1), locked_until = IF(failed_logins >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), NULL) WHERE id = ?', [$u['id']]);
            $reason = $locked ? 'locked' : 'bad_password';
            self::logAttempt($email, false, $reason);
            security_log('login_failed', ['reason' => $reason, 'known' => (bool)$u]);
            usleep(random_int(200000, 500000));
            return $wrong;
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_ARGON2ID)) {
            $u['password_hash'] = password_hash($password, PASSWORD_ARGON2ID);
            q('UPDATE tbh_users SET password_hash = ? WHERE id = ?', [$u['password_hash'], $u['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['pending_uid'] = (int)$u['id'];
        $_SESSION['pending_until'] = time() + self::PENDING_SECONDS;
        $_SESSION['pending_key'] = hash('sha256', $u['password_hash']);
        $_SESSION['mfa'] = false;
        return null;
    }

    /** Saklanan TOTP sırrını çözer ("enc1:" önekliyse APP_KEY ile; eski kayıtlar düz Base32). */
    public static function totpSecret(?string $stored): ?string
    {
        if ($stored === null || $stored === '') return null;
        if (!str_starts_with($stored, 'enc1:')) return $stored;
        try { return Secrets::decrypt(substr($stored, 5))['s'] ?? null; } catch (\Throwable) { return null; }
    }

    /** TOTP sırrını veritabanına şifreli yazmak için hazırlar (APP_KEY yoksa düz bırakır; üretimde audit uyarır). */
    public static function sealTotp(string $secret): string
    {
        return Secrets::available() ? 'enc1:' . Secrets::encrypt(['s' => $secret]) : $secret;
    }

    /** Gerçek (geçerli) bir argon2id özeti: kullanıcı bulunamasa da doğrulama maliyeti ödenir. */
    private static function dummyHash(): string
    {
        static $h = null;
        return $h ??= password_hash(bin2hex(random_bytes(8)), PASSWORD_ARGON2ID);
    }

    public static function pendingUser(): ?array
    {
        if (empty($_SESSION['pending_uid']) || time() > (int)($_SESSION['pending_until'] ?? 0)) return null;
        $u = q('SELECT * FROM tbh_users WHERE id = ? AND active = 1', [$_SESSION['pending_uid']])->fetch();
        // Parola bu arada değiştiyse ya da sıfırlandıysa yarım kalan giriş geçersizdir
        return $u && hash_equals((string)($_SESSION['pending_key'] ?? ''), hash('sha256', $u['password_hash'])) ? $u : null;
    }

    public static function completeMfa(array $u, string $code, ?string $newSecret = null): bool
    {
        // 2FA kaba kuvvet koruması: kullanıcı ve IP başına 15 dk'da 8 deneme (6 haneli kod = 1.000.000 olasılık)
        if (!rate_limit('mfa:u' . $u['id'], 8, 900) || !rate_limit('mfa:ip:' . client_net(), 20, 900)) {
            security_log('mfa_rate_limited', ['uid' => (int)$u['id']]);
            return false;
        }
        $secret = $newSecret ?? self::totpSecret($u['totp_secret']);
        $step = $secret ? Totp::verifyStep($secret, $code) : null;
        // Replay: aynı (ya da daha eski) 30 sn adımı bir kez kullanılmışsa kabul edilmez
        // Koşul sorgunun içindedir: aynı kodla gelen iki eşzamanlı istekten yalnızca biri geçer, kurulu 2FA üzerine yazılmaz
        if ($step === null || !($newSecret
            ? q('UPDATE tbh_users SET totp_secret = ?, totp_last_step = ? WHERE id = ? AND totp_secret IS NULL', [self::sealTotp($newSecret), $step, $u['id']])
            : q('UPDATE tbh_users SET totp_last_step = ? WHERE id = ? AND (totp_last_step IS NULL OR totp_last_step < ?)', [$step, $u['id'], $step]))->rowCount()) {
            self::logAttempt($u['email'], false, 'bad_totp');
            security_log('mfa_failed', ['uid' => (int)$u['id']]);
            return false;
        }
        session_regenerate_id(true);
        unset($_SESSION['pending_uid'], $_SESSION['pending_until'], $_SESSION['pending_key'], $_SESSION['totp_setup']);
        $_SESSION['uid'] = (int)$u['id'];
        $_SESSION['mfa'] = true;
        $token = bin2hex(random_bytes(32));
        $_SESSION['stoken'] = $token;
        q('INSERT INTO tbh_user_sessions (token_hash, user_id, ip, user_agent) VALUES (?,?,?,?)', [hash('sha256', $token), $u['id'], client_ip(), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250)]);
        q('UPDATE tbh_users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', [$u['id']]);
        self::logAttempt($u['email'], true, 'ok');
        audit('login', 'user', (string)$u['id']);
        security_log('login_ok', ['uid' => (int)$u['id']]);
        return true;
    }

    /** Yerel geliştirmede 2FA kurmamış kullanıcı için kod istenmez; üretimde 2FA zorunludur. */
    public static function mfaOptional(array $u): bool
    {
        return is_dev() && !$u['totp_secret'];
    }

    public static function signInWithoutMfa(array $u): void
    {
        session_regenerate_id(true);
        unset($_SESSION['pending_uid'], $_SESSION['pending_until'], $_SESSION['pending_key'], $_SESSION['totp_setup']);
        $_SESSION['uid'] = (int)$u['id'];
        $_SESSION['mfa'] = true;
        $token = bin2hex(random_bytes(32));
        $_SESSION['stoken'] = $token;
        q('INSERT INTO tbh_user_sessions (token_hash, user_id, ip, user_agent) VALUES (?,?,?,?)', [hash('sha256', $token), $u['id'], client_ip(), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250)]);
        q('UPDATE tbh_users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', [$u['id']]);
        self::logAttempt($u['email'], true, 'ok');
        audit('login', 'user', (string)$u['id']);
    }

    public static function logout(): void
    {
        if (!empty($_SESSION['stoken'])) q('UPDATE tbh_user_sessions SET revoked_at = NOW() WHERE token_hash = ? AND revoked_at IS NULL', [hash('sha256', (string)$_SESSION['stoken'])]);
        $_SESSION = [];
        session_regenerate_id(true);
        session_destroy();
    }

    /** Parola politikası. @return string|null hata mesajı */
    public static function validatePassword(string $password, string $email = ''): ?string
    {
        if (strlen($password) > self::MAX_PASSWORD_BYTES) return 'Parola çok uzun.';
        if (mb_strlen($password) < self::MIN_PASSWORD) return 'Parola en az ' . self::MIN_PASSWORD . ' karakter olmalı.';
        if (!preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) return 'Parola en az bir harf ve bir rakam içermeli.';
        if ($email !== '' && str_contains(mb_strtolower($password), mb_strtolower(explode('@', $email)[0]))) return 'Parola kullanıcı adınızı içeremez.';
        return null;
    }

    /** Kendi parolasını değiştirir; diğer tüm oturumlar sonlandırılır. @return string|null hata mesajı */
    public static function changePassword(int $uid, string $current, string $new): ?string
    {
        $u = q('SELECT email, password_hash FROM tbh_users WHERE id = ?', [$uid])->fetch();
        if (!$u || !password_verify($current, $u['password_hash'])) return 'Mevcut parola hatalı.';
        if ($current === $new) return 'Yeni parola mevcut parolayla aynı olamaz.';
        if ($err = self::validatePassword($new, $u['email'])) return $err;
        q('UPDATE tbh_users SET password_hash = ?, must_change_password = 0, password_changed_at = NOW() WHERE id = ?', [password_hash($new, PASSWORD_ARGON2ID), $uid]);
        self::revokeSessions($uid, (string)($_SESSION['stoken'] ?? ''));
        audit('password_change', 'user', (string)$uid);
        return null;
    }

    /** Kullanıcının oturumlarını sonlandırır ($exceptToken: mevcut oturum korunur). @return int sonlandırılan oturum sayısı */
    public static function revokeSessions(int $uid, string $exceptToken = ''): int
    {
        $except = $exceptToken === '' ? '' : hash('sha256', $exceptToken);
        return q('UPDATE tbh_user_sessions SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL AND token_hash <> ?', [$uid, $except])->rowCount();
    }

    /** Okunaklı geçici parola (karışabilen karakterler yok). */
    public static function temporaryPassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $p = '';
            for ($i = 0; $i < 16; $i++) $p .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        } while (!preg_match('/\d/', $p));
        return $p;
    }
}
