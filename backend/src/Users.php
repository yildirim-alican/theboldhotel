<?php
declare(strict_types=1);
namespace TBH;

/** Panel: kullanıcı yönetimi (yalnızca yönetici) ve "Hesabım" (herkes: parola, oturumlar). Her POST: CSRF + yetki + denetim izi. */
final class Users
{
    /** /yonetim/kullanicilar — liste, ekle, düzenle, kilit aç, parola sıfırla, oturumları sonlandır. */
    public static function screen(bool $post): never
    {
        $me = Auth::require('users');
        $roles = Auth::roles();
        $notice = null;
        if ($post) {
            $action = (string)($_POST['action'] ?? '');
            $id = (int)($_POST['id'] ?? 0);
            $target = $id ? q('SELECT * FROM tbh_users WHERE id = ?', [$id])->fetch() : null;
            if ($action === 'create') {
                $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
                $name = trim((string)($_POST['name'] ?? ''));
                $role = (string)($_POST['role'] ?? '');
                $lang = trim((string)($_POST['translator_lang'] ?? '')) ?: null;
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || !isset($roles[$role])) flash('E-posta, ad ve rol geçerli olmalı.', 'err');
                elseif (q('SELECT 1 FROM tbh_users WHERE email = ?', [$email])->fetchColumn()) flash('Bu e-posta ile bir kullanıcı zaten var.', 'err');
                elseif ($role === 'translator' && !$lang) flash('Çevirmen için dil seçin.', 'err');
                else {
                    $temp = Auth::temporaryPassword();
                    q('INSERT INTO tbh_users (email, name, password_hash, must_change_password, role, translator_lang, created_by) VALUES (?,?,?,?,?,?,?)',
                        [$email, mb_substr($name, 0, 120), password_hash($temp, PASSWORD_ARGON2ID), 1, $role, $role === 'translator' ? $lang : null, $me['id']]);
                    audit('create', 'user', $email, null, ['role' => $role]);
                    $notice = ['email' => $email, 'password' => $temp];
                }
            } elseif ($target && $action === 'update') {
                $role = (string)($_POST['role'] ?? '');
                $active = !empty($_POST['active']) ? 1 : 0;
                $lang = trim((string)($_POST['translator_lang'] ?? '')) ?: null;
                if (!isset($roles[$role])) flash('Geçersiz rol.', 'err');
                elseif ((int)$target['id'] === (int)$me['id'] && ($role !== 'admin' || !$active)) flash('Kendi yönetici rolünüzü veya hesabınızı kapatamazsınız.', 'err');
                elseif (self::wouldRemoveLastAdmin($target, $role, $active)) flash('Sistemde en az bir etkin yönetici kalmalı.', 'err');
                else {
                    q('UPDATE tbh_users SET role = ?, active = ?, translator_lang = ? WHERE id = ?', [$role, $active, $role === 'translator' ? $lang : null, $id]);
                    if (!$active) Auth::revokeSessions($id);
                    audit('update', 'user', (string)$id, ['role' => $target['role'], 'active' => (int)$target['active']], ['role' => $role, 'active' => $active]);
                    flash('Kullanıcı güncellendi.');
                }
            } elseif ($target && $action === 'unlock') {
                q('UPDATE tbh_users SET failed_logins = 0, locked_until = NULL WHERE id = ?', [$id]);
                audit('unlock', 'user', (string)$id);
                flash('Hesap kilidi kaldırıldı.');
            } elseif ($target && $action === 'reset') {
                $temp = Auth::temporaryPassword();
                q('UPDATE tbh_users SET password_hash = ?, must_change_password = 1, failed_logins = 0, locked_until = NULL WHERE id = ?', [password_hash($temp, PASSWORD_ARGON2ID), $id]);
                Auth::revokeSessions($id);
                audit('password_reset', 'user', (string)$id);
                $notice = ['email' => $target['email'], 'password' => $temp];
            } elseif ($target && $action === 'reset_2fa') {
                q('UPDATE tbh_users SET totp_secret = NULL WHERE id = ?', [$id]);
                Auth::revokeSessions($id);
                audit('totp_reset', 'user', (string)$id);
                flash('İki adımlı doğrulama sıfırlandı; kullanıcı sonraki girişte yeniden kuracak.');
            } elseif ($target && $action === 'revoke') {
                $n = Auth::revokeSessions($id, (int)$id === (int)$me['id'] ? (string)($_SESSION['stoken'] ?? '') : '');
                audit('sessions_revoked', 'user', (string)$id, null, ['count' => $n]);
                flash("$n oturum sonlandırıldı.");
            } else {
                flash('İşlem yapılamadı.', 'err');
            }
            if (!$notice) redirect('/yonetim/kullanicilar');
        }
        $users = q('SELECT u.*, (SELECT COUNT(*) FROM tbh_user_sessions s WHERE s.user_id = u.id AND s.revoked_at IS NULL AND s.last_seen_at > NOW() - INTERVAL 15 MINUTE) AS live_sessions FROM tbh_users u ORDER BY u.active DESC, u.role, u.name')->fetchAll();
        $matrix = Auth::permissions();
        $attempts = q('SELECT email, ip, success, reason, created_at FROM tbh_login_attempts ORDER BY id DESC LIMIT 15')->fetchAll();
        $langs = q('SELECT code, name FROM tbh_languages ORDER BY sort')->fetchAll();
        render('users', ['title' => 'Kullanıcılar', 'users' => $users, 'roles' => $roles, 'matrix' => $matrix, 'attempts' => $attempts, 'langs' => $langs, 'notice' => $notice, 'me' => $me]);
    }

    /** Hedef işlem sonunda etkin yönetici kalmayacaksa true. */
    private static function wouldRemoveLastAdmin(array $target, string $newRole, int $newActive): bool
    {
        if ($target['role'] !== 'admin' || !$target['active']) return false;
        if ($newRole === 'admin' && $newActive) return false;
        return (int)q("SELECT COUNT(*) FROM tbh_users WHERE role = 'admin' AND active = 1 AND id <> ?", [$target['id']])->fetchColumn() === 0;
    }

    /** /yonetim/hesabim — kendi parolanı değiştir, oturumlarını gör ve sonlandır. */
    public static function account(bool $post): never
    {
        $me = Auth::requireLogin();
        if ($post) {
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'password') {
                $new = (string)($_POST['new'] ?? '');
                if ($new !== (string)($_POST['confirm'] ?? '')) flash('Yeni parola ve tekrarı aynı değil.', 'err');
                elseif ($err = Auth::changePassword((int)$me['id'], (string)($_POST['current'] ?? ''), $new)) flash($err, 'err');
                else { flash('Parolanız değiştirildi; diğer oturumlarınız sonlandırıldı.'); redirect('/yonetim/'); }
            } elseif ($action === 'revoke_others') {
                $n = Auth::revokeSessions((int)$me['id'], (string)($_SESSION['stoken'] ?? ''));
                audit('sessions_revoked', 'user', (string)$me['id'], null, ['count' => $n]);
                flash("$n diğer oturum sonlandırıldı.");
            }
            redirect('/yonetim/hesabim');
        }
        $current = hash('sha256', (string)($_SESSION['stoken'] ?? ''));
        $sessions = q('SELECT token_hash, ip, user_agent, created_at, last_seen_at FROM tbh_user_sessions WHERE user_id = ? AND revoked_at IS NULL ORDER BY last_seen_at DESC', [$me['id']])->fetchAll();
        render('account', ['title' => 'Hesabım', 'me' => $me, 'sessions' => $sessions, 'currentHash' => $current, 'minLen' => Auth::MIN_PASSWORD]);
    }
}
