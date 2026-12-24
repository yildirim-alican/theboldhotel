<?php
// Veri mimarisi ve kimlik doğrulama testleri (migration + seed uygulanmış DB gerekir). Veri değişiklikleri sonunda geri alınır.
//   docker compose exec php php tests/schema.php        (CI: migrate + import-seed sonrası php backend/tests/schema.php)
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

use TBH\Auth;

$fail = 0;
function check(string $name, bool $ok): void { global $fail; echo ($ok ? '  ok   ' : '  FAIL ') . $name . "\n"; if (!$ok) $fail++; }
/** Çalıştırılan SQL'in kısıtlama (FK/CHECK/UNIQUE) nedeniyle reddedildiğini doğrular. */
function rejects(callable $fn): bool { try { $fn(); return false; } catch (PDOException) { return true; } }

$pdo = db();
$schema = (string)q('SELECT DATABASE()')->fetchColumn();

// ── Şema yapısı ──
$tables = q("SELECT table_name AS n, engine AS eng, table_collation AS coll FROM information_schema.tables WHERE table_schema = ? AND table_type = 'BASE TABLE' AND table_name LIKE 'tbh\\_%'", [$schema])->fetchAll();
check('tüm tablolar InnoDB + utf8mb4', count($tables) >= 40 && !array_filter($tables, fn($t) => $t['eng'] !== 'InnoDB' || !str_starts_with((string)$t['coll'], 'utf8mb4')));
$fks = (int)q('SELECT COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema = ?', [$schema])->fetchColumn();
check("yabancı anahtar sayısı yeterli ($fks)", $fks >= 35);
$col = fn(string $t, string $c) => (bool)q('SELECT 1 FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?', [$schema, $t, $c])->fetchColumn();
check('ilişki JSON sütunları kaldırıldı (rooms.amenities/images, faqs.pages/content, places.names, amenities.labels)',
    !$col('tbh_rooms', 'amenities') && !$col('tbh_rooms', 'images') && !$col('tbh_faqs', 'pages') && !$col('tbh_faqs', 'content') && !$col('tbh_places', 'names') && !$col('tbh_amenities', 'labels'));
check('türetilmiş routes.room_id kaldırıldı', !$col('tbh_routes', 'room_id'));
foreach (['v_translation_coverage', 'v_lead_pipeline', 'v_room_catalog'] as $v) {
    $ok = true; try { q("SELECT * FROM $v LIMIT 1")->fetchAll(); } catch (Throwable) { $ok = false; }
    check("görünüm çalışır: $v", $ok);
}

// ── Veri bütünlüğü (sorgulanabilir ilişkiler, yetim kayıt yok) ──
check('bağlantı tablolarında yetim kayıt yok', (int)q('SELECT (SELECT COUNT(*) FROM tbh_room_media m LEFT JOIN tbh_rooms r ON r.id = m.room_id WHERE r.id IS NULL) + (SELECT COUNT(*) FROM tbh_faq_pages p LEFT JOIN tbh_routes r ON r.route_key = p.route_key WHERE r.route_key IS NULL) + (SELECT COUNT(*) FROM tbh_faq_translations t LEFT JOIN tbh_faqs f ON f.id = t.faq_id WHERE f.id IS NULL)')->fetchColumn() === 0);
check('simge yapıları ve çevirileri yüklü', (int)q('SELECT COUNT(*) FROM tbh_landmarks')->fetchColumn() >= 14 && (int)q("SELECT COUNT(*) FROM tbh_landmark_translations")->fetchColumn() >= 28);
check('görünüm: oda kataloğu medya sayısını verir', (int)q("SELECT media_count FROM v_room_catalog WHERE id = 'jacuzzi'")->fetchColumn() > 0);

$pdo->beginTransaction();
try {
    // ── Referans bütünlüğü ──
    check('bilinmeyen odaya çeviri eklenemez (FK)', rejects(fn() => q("INSERT INTO tbh_room_translations (room_id, lang, name, title, description, summary) VALUES ('yok','tr','a','a','a','a')")));
    check('bilinmeyen dil kodu reddedilir (FK)', rejects(fn() => q("INSERT INTO tbh_route_slugs (route_key, lang, slug) VALUES ('home','xx','x')")));
    check('bilinmeyen rolle kullanıcı açılamaz (FK)', rejects(fn() => q("INSERT INTO tbh_users (email, name, password_hash, role) VALUES ('x@example.test','x','h','yok')")));
    check('olmayan medya oda görseli yapılamaz (FK)', rejects(fn() => q("INSERT INTO tbh_room_media (room_id, media_id, sort) VALUES ('jacuzzi','yok-medya',9)")));
    // ── İş kuralları (CHECK) ──
    check('kapasite: min > max reddedilir', rejects(fn() => q("UPDATE tbh_rooms SET occupancy_min = 5, occupancy_max = 2 WHERE id = 'jacuzzi'")));
    check('talep: çıkış ≤ giriş reddedilir', rejects(fn() => q("INSERT INTO tbh_leads (type, lang, name, contact, checkin, checkout, consent_at) VALUES ('booking_request','tr','a','1','2030-01-05','2030-01-05',NOW())")));
    check('talep: kurumsal (partner) tipi kabul edilir', !rejects(fn() => q("INSERT INTO tbh_leads (type, subtype, lang, name, contact, email, consent_at) VALUES ('partner','medical','tr','Test','+905000000000','t@example.test',NOW())")));
    check('kampanya: bitiş < başlangıç reddedilir', rejects(fn() => q("INSERT INTO tbh_posts (slug, kind, lang, title, seo_title, description, body, valid_from, valid_to) VALUES ('t-x','campaign','tr','a','a','a','a','2030-02-01','2030-01-01')")));
    // ── Çoğul ilişki: silme zinciri ──
    $media = (int)q("SELECT COUNT(*) FROM tbh_room_media WHERE room_id = 'jacuzzi'")->fetchColumn();
    q("DELETE FROM tbh_rooms WHERE id = 'jacuzzi'");
    check('oda silinince çeviri, olanak ve görsel bağlantıları da silinir (CASCADE)', $media > 0
        && (int)q("SELECT COUNT(*) FROM tbh_room_media WHERE room_id = 'jacuzzi'")->fetchColumn() === 0
        && (int)q("SELECT COUNT(*) FROM tbh_room_translations WHERE room_id = 'jacuzzi'")->fetchColumn() === 0);
    $pdo->rollBack(); $pdo->beginTransaction();

    // ── Roller ve izinler ──
    $perm = Auth::permissions();
    check('roller veritabanından okunur', isset($perm['admin'], $perm['editor']) && in_array('*', $perm['admin'], true));
    check('editör "landmarks" ve "pages" modülüne sahip, "users" modülüne değil', in_array('landmarks', $perm['editor'], true) && in_array('pages', $perm['editor'], true) && !in_array('users', $perm['editor'], true));
    check('satış rolü sayfa düzenleyemez', !in_array('pages', $perm['sales'], true));

    // ── Parola politikası ──
    check('parola: kısa reddedilir', Auth::validatePassword('abc123') !== null);
    check('parola: rakamsız reddedilir', Auth::validatePassword('yalnizcaharfler') !== null);
    check('parola: e-posta adını içeren reddedilir', Auth::validatePassword('ahmet-2026-uzun', 'ahmet@example.test') !== null);
    check('parola: uygun olan kabul edilir', Auth::validatePassword('uzun-guvenli-parola-42', 'ahmet@example.test') === null);
    $tmp = Auth::temporaryPassword();
    check('geçici parola 16 karakter ve politikaya uygun', strlen($tmp) === 16 && Auth::validatePassword($tmp) === null);

    // ── Kullanıcı yaşam döngüsü, oturumlar ──
    $hash = password_hash('eski-parola-12345', PASSWORD_ARGON2ID);
    q("INSERT INTO tbh_users (email, name, password_hash, role, must_change_password) VALUES ('test.kullanici@example.test','Test','$hash','editor',1)");
    $uid = (int)db()->lastInsertId();
    $tok = bin2hex(random_bytes(32));
    q('INSERT INTO tbh_user_sessions (token_hash, user_id, ip, last_seen_at) VALUES (?,?,?, NOW() - INTERVAL 5 MINUTE)', [hash('sha256', $tok), $uid, '203.0.113.7']);
    $_SESSION = ['uid' => $uid, 'mfa' => true, 'stoken' => $tok];
    check('oturumlu kullanıcı çözümlenir ve geçici parola bayrağı görünür', (Auth::user()['id'] ?? 0) === $uid && (int)Auth::user()['must_change_password'] === 1);
    check('5 dk hareketsiz oturum geçerli kalır ve son hareket güncellenir (60 sn kuralı)', (int)q('SELECT TIMESTAMPDIFF(SECOND, last_seen_at, NOW()) FROM tbh_user_sessions WHERE token_hash = ?', [hash('sha256', $tok)])->fetchColumn() < 5);
    check('editör "pages" modülüne girer, "users" modülüne giremez', Auth::can('pages') && !Auth::can('users'));
    check('yanlış mevcut parola reddedilir', Auth::changePassword($uid, 'yanlis', 'yeni-guvenli-parola-9') === 'Mevcut parola hatalı.');
    q('INSERT INTO tbh_user_sessions (token_hash, user_id) VALUES (?,?)', [hash('sha256', 'baska-cihaz'), $uid]);
    check('parola değişir; bayrak kalkar', Auth::changePassword($uid, 'eski-parola-12345', 'yeni-guvenli-parola-9') === null && (int)q('SELECT must_change_password FROM tbh_users WHERE id = ?', [$uid])->fetchColumn() === 0);
    check('parola değişince diğer oturumlar sonlanır, geçerli oturum kalır', (int)q("SELECT COUNT(*) FROM tbh_user_sessions WHERE user_id = ? AND revoked_at IS NULL", [$uid])->fetchColumn() === 1);
    check('oturumları kapatma sayısı doğru', Auth::revokeSessions($uid) === 1);

    // ── Kilitlenme ve deneme kaydı (oturum açılmayan başarısız yol) ──
    q('DELETE FROM tbh_rate_limits');
    $before = (int)q('SELECT COUNT(*) FROM tbh_login_attempts')->fetchColumn();
    for ($i = 0; $i < 5; $i++) Auth::attemptPassword('test.kullanici@example.test', 'hatali-parola-' . $i);
    $row = q('SELECT failed_logins, locked_until FROM tbh_users WHERE id = ?', [$uid])->fetch();
    check('5 hatalı denemeden sonra hesap kilitlenir', (int)$row['failed_logins'] === 5 && $row['locked_until'] !== null);
    check('hatalı denemeler kayda geçer', (int)q('SELECT COUNT(*) FROM tbh_login_attempts')->fetchColumn() - $before === 5);
    check('kilitliyken doğru parola da reddedilir', str_contains((string)Auth::attemptPassword('test.kullanici@example.test', 'yeni-guvenli-parola-9'), 'kilitli'));
    q('DELETE FROM tbh_rate_limits');
    check('ileti hesabın varlığını sızdırmaz', Auth::attemptPassword('olmayan@example.test', 'x') === Auth::attemptPassword('test.kullanici@example.test', 'x'));
    q('UPDATE tbh_users SET locked_until = NOW() - INTERVAL 1 MINUTE WHERE id = ?', [$uid]);
    Auth::attemptPassword('test.kullanici@example.test', 'hatali');
    $row = q('SELECT failed_logins, locked_until FROM tbh_users WHERE id = ?', [$uid])->fetch();
    check('süresi dolan kilitten sonra tek hata yeniden kilitlemez', (int)$row['failed_logins'] === 1 && $row['locked_until'] === null);

    // ── İkinci adım: bekleyen giriş, kurulum ve tekrar oynatma ──
    $login = fn() => @Auth::attemptPassword('test.kullanici@example.test', 'yeni-guvenli-parola-9');
    check('doğru parola ikinci adıma geçirir', $login() === null && (Auth::pendingUser()['id'] ?? 0) == $uid && empty($_SESSION['mfa']));
    $_SESSION['pending_until'] = time() - 1;
    check('bekleyen giriş süresi dolunca düşer', Auth::pendingUser() === null);
    $login(); q('UPDATE tbh_users SET password_hash = ? WHERE id = ?', [password_hash('baska-parola-777', PASSWORD_ARGON2ID), $uid]);
    check('parola değişince bekleyen giriş düşer', Auth::pendingUser() === null);
    q('UPDATE tbh_users SET password_hash = ?, totp_secret = NULL, totp_last_step = NULL WHERE id = ?', [password_hash('yeni-guvenli-parola-9', PASSWORD_ARGON2ID), $uid]);
    $login(); $u = Auth::pendingUser(); $secret = TBH\Totp::secret(); $code = TBH\Totp::code($secret);
    check('2FA: hatalı kod geçmez', !Auth::completeMfa($u, '000000' === $code ? '111111' : '000000', $secret));
    check('2FA: kurulum doğru kodla tamamlanır', @Auth::completeMfa($u, $code, $secret) && $_SESSION['mfa'] === true);
    check('2FA: kurulu anahtarın üzerine yazılmaz', !@Auth::completeMfa($u, $code, $secret));
    $login(); $u = Auth::pendingUser();
    check('2FA: aynı kod ikinci kez geçmez', !@Auth::completeMfa($u, $code));

    // ── Hız sınırı ──
    q('DELETE FROM tbh_rate_limits');
    check('hız sınırı: üçüncüden sonrası reddedilir', rate_limit('t', 3, 60) && rate_limit('t', 3, 60) && rate_limit('t', 3, 60) && !rate_limit('t', 3, 60));
    q("UPDATE tbh_rate_limits SET window_start = NOW() - INTERVAL 61 SECOND WHERE bucket = 't'");
    check('hız sınırı: pencere dolunca sıfırlanır', rate_limit('t', 3, 60) && (int)q("SELECT hits FROM tbh_rate_limits WHERE bucket = 't'")->fetchColumn() === 1);
    $_SERVER['REMOTE_ADDR'] = '2001:db8:1:2:aaaa::1'; $a = client_net(); $_SERVER['REMOTE_ADDR'] = '2001:db8:1:2:bbbb::9';
    check('hız sınırı: IPv6 aynı /64 ağı tek sayılır', $a === client_net());
    q('DELETE FROM tbh_rate_limits');
} finally {
    $pdo->rollBack();
}
exit($fail ? 1 : 0);
