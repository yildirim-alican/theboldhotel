<?php
declare(strict_types=1);
namespace TBH;

/** Kurulum, giriş ve iki adımlı doğrulama ekranları. */
final class AdminAuth
{
    /** İlk yönetici: yalnızca hiç kullanıcı yokken ve .env içindeki SETUP_KEY bilinerek (SSH'sız kurulum). */
    public static function setup(bool $post): never
    {
        $key = (string)env('SETUP_KEY', '');
        if (strlen($key) < 24 || self::hasUsers()) redirect('/admin/giris');
        $error = null;
        if ($post) {
            $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
            $name = trim((string)($_POST['name'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            if (!rate_limit('setup:' . client_ip(), 5, 900)) $error = 'Çok fazla deneme. 15 dakika sonra yeniden deneyin.';
            elseif (!hash_equals($key, trim((string)($_POST['setup_key'] ?? '')))) $error = 'Kurulum anahtarı hatalı.';
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') $error = 'Ad ve geçerli bir e-posta girin.';
            else $error = Auth::validatePassword($password, $email);
            if (!$error) {
                q("INSERT INTO tbh_users (email, name, password_hash, password_changed_at, role) VALUES (?,?,?,NOW(),'admin')", [$email, mb_substr($name, 0, 120), password_hash($password, PASSWORD_ARGON2ID)]);
                audit('create', 'user', (string)db()->lastInsertId());
                flash('Yönetici hesabı oluşturuldu; giriş yapın.');
                redirect('/admin/giris');
            }
        }
        render('setup', ['title' => 'Kurulum', 'error' => $error, 'bare' => true]);
    }

    private static function hasUsers(): bool
    {
        return (bool)q('SELECT 1 FROM tbh_users LIMIT 1')->fetchColumn();
    }

    public static function login(bool $post): never
    {
        if (strlen((string)env('SETUP_KEY', '')) >= 24 && !self::hasUsers()) redirect('/admin/kurulum');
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
        if (!rate_limit('captcha:' . client_ip(), 30, 900)) return 'Çok fazla deneme. 15 dakika sonra yeniden deneyin.';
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
