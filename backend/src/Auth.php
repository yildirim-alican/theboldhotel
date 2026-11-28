<?php
declare(strict_types=1);
namespace TBH;

/** Giriş akışı: parola (argon2id) → TOTP (zorunlu; yoksa kurulum) → oturum. Kilitlenme ve rol kontrolü. */
final class Auth
{
    public const ROLES = [
        'admin' => ['*'],
        'editor' => ['dashboard', 'pages', 'rooms', 'media', 'faqs', 'places', 'posts', 'publish'],
        'seo' => ['dashboard', 'pages', 'posts', 'media', 'redirects', 'notfound', 'seo', 'ai', 'publish'],
        'sales' => ['dashboard', 'leads', 'partners'],
        'translator' => ['dashboard', 'pages', 'rooms', 'media'],
    ];

    public static function user(): ?array
    {
        if (empty($_SESSION['uid']) || empty($_SESSION['mfa'])) return null;
        static $u = null;
        return $u ??= q('SELECT id, email, name, role, translator_lang FROM tbh_users WHERE id = ? AND active = 1', [$_SESSION['uid']])->fetch() ?: null;
    }

    public static function can(string $module): bool
    {
        $u = self::user();
        if (!$u) return false;
        $allowed = self::ROLES[$u['role']] ?? [];
        return in_array('*', $allowed, true) || in_array($module, $allowed, true);
    }

    public static function require(string $module): array
    {
        $u = self::user();
        if (!$u) redirect('/yonetim/giris');
        if (!self::can($module)) { http_response_code(403); exit('Bu modüle erişim yetkiniz yok.'); }
        return $u;
    }

    /** @return string|null hata mesajı */
    public static function attemptPassword(string $email, string $password): ?string
    {
        if (!rate_limit('login:' . client_ip(), 10, 900)) return 'Çok fazla deneme. 15 dakika sonra tekrar deneyin.';
        $u = q('SELECT * FROM tbh_users WHERE email = ? AND active = 1', [mb_strtolower(trim($email))])->fetch();
        if ($u && $u['locked_until'] && strtotime($u['locked_until']) > time()) return 'Hesap geçici olarak kilitli. Daha sonra deneyin.';
        if (!$u || !password_verify($password, $u['password_hash'])) {
            if ($u) {
                $fails = $u['failed_logins'] + 1;
                q('UPDATE tbh_users SET failed_logins = ?, locked_until = IF(? >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), NULL) WHERE id = ?', [$fails, $fails, $u['id']]);
            }
            usleep(random_int(200000, 500000));
            return 'E-posta veya parola hatalı.';
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_ARGON2ID)) {
            q('UPDATE tbh_users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_ARGON2ID), $u['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['pending_uid'] = (int)$u['id'];
        $_SESSION['mfa'] = false;
        return null;
    }

    public static function pendingUser(): ?array
    {
        if (empty($_SESSION['pending_uid'])) return null;
        return q('SELECT * FROM tbh_users WHERE id = ?', [$_SESSION['pending_uid']])->fetch() ?: null;
    }

    public static function completeMfa(array $u, string $code, ?string $newSecret = null): bool
    {
        $secret = $newSecret ?? $u['totp_secret'];
        if (!$secret || !Totp::verify($secret, $code)) return false;
        if ($newSecret) q('UPDATE tbh_users SET totp_secret = ? WHERE id = ?', [$newSecret, $u['id']]);
        session_regenerate_id(true);
        unset($_SESSION['pending_uid'], $_SESSION['totp_setup']);
        $_SESSION['uid'] = (int)$u['id'];
        $_SESSION['mfa'] = true;
        q('UPDATE tbh_users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?', [$u['id']]);
        audit('login', 'user', (string)$u['id']);
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        session_destroy();
    }
}
