<?php
declare(strict_types=1);
namespace TBH;

/** Yönetim paneli ekranları. Her POST: CSRF + rol kontrolü + audit log. */
final class Admin
{
    public static function dispatch(string $path): never
    {
        // Ağ katmanı kısıtı: ADMIN_IP_ALLOWLIST doluysa panel yalnızca bu IP/CIDR'lerden açılır (boşsa kısıt yok).
        $allow = array_filter(array_map('trim', explode(',', (string)env('ADMIN_IP_ALLOWLIST', ''))));
        if ($allow && !ip_in_list(client_ip(), $allow)) {
            security_log('admin_ip_blocked', ['path' => $path]);
            http_response_code(403);
            header('Cache-Control: no-store');
            exit('Erişim reddedildi.');
        }
        start_session();
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        if ($post) csrf_check();
        $p = trim(substr($path, strlen('/admin')), '/');
        match ($p) {
            'giris' => self::login($post),
            'kurulum' => self::setup($post),
            '2fa' => self::mfa($post),
            'cikis' => (function () { Auth::logout(); redirect('/admin/giris'); })(),
            '' => self::dashboard(),
            'saglik' => self::health(),
            'ayarlar' => self::settings($post),
            'entegrasyonlar' => self::integrations($post),
            'kanallar' => self::channels($post),
            'entegrasyonlar/google/donus' => self::googleCallback(),
            'diller' => self::languages($post),
            'sayfalar' => self::pages($post),
            'odalar' => self::rooms($post),
            'yapi' => Structure::layoutScreen($post),
            'anasayfa' => HomePage::screen($post),
            'sss' => Structure::faqScreen($post),
            'rezervasyon' => Structure::reservationScreen($post),
            'medya' => self::media($post),
            'medya/dosya' => self::mediaFile(),
            'yonlendirmeler' => self::redirects($post),
            '404' => self::notFound($post),
            'talepler', 'mesajlar' => Leads::screen($p, $post),
            'ai-gorunurluk' => self::ai($post),
            'blog', 'kampanyalar' => Posts::screen($post),
            'kullanicilar' => Users::screen($post),
            'hesabim' => Users::account($post),
            'mekanlar' => Landmarks::screen($post),
            'noktalar' => Catalog::places($post),
            'olanaklar' => Catalog::amenities($post),
            'yayinla' => self::publish($post),
            'denetim' => self::auditLog(),
            default => (function () { http_response_code(404); exit('Bulunamadı'); })(),
        };
    }

    /** İlk yönetici: yalnızca hiç kullanıcı yokken ve .env içindeki SETUP_KEY bilinerek (SSH'sız kurulum). */
    private static function setup(bool $post): never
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

    private static function login(bool $post): never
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

    private static function mfa(bool $post): never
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

    private static function dashboard(): never
    {
        $u = Auth::require('dashboard');
        $stats = [
            'leads_new' => q("SELECT COUNT(*) FROM tbh_leads WHERE status = 'new' AND type = 'booking_request'")->fetchColumn(),
            'msg_new' => q("SELECT COUNT(*) FROM tbh_leads WHERE status = 'new' AND type <> 'booking_request'")->fetchColumn(),
            'leads_30' => q('SELECT COUNT(*) FROM tbh_leads WHERE created_at > NOW() - INTERVAL 30 DAY')->fetchColumn(),
            'clicks' => q('SELECT COALESCE(SUM(clicks),0) FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY')->fetchColumn(),
            'impr' => q('SELECT COALESCE(SUM(impressions),0) FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY')->fetchColumn(),
        ];
        $perDay = array_column(q('SELECT DATE(created_at) d, COUNT(*) c FROM tbh_leads WHERE created_at > CURDATE() - INTERVAL 14 DAY GROUP BY d')->fetchAll(), 'c', 'd');
        $days = [];
        for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $days[$d] = (int)($perDay[$d] ?? 0); }
        $period = array_key_exists($_GET['donem'] ?? '', Analytics::PERIODS) ? $_GET['donem'] : 'gun';
        $visits = Analytics::report($period, isset($_GET['yenile']));
        if (isset($_GET['indir']) && $visits['data']) self::visitorsCsv($period, $visits['data']);
        $setup = Analytics::setup();
        $ideas = self::ideas();
        $checks = Health::checks();
        $score = Health::score($checks);
        $activity = q('SELECT a.action, a.entity, a.created_at, u.name FROM tbh_audit_log a LEFT JOIN tbh_users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 6')->fetchAll();
        $topQueries = q('SELECT query, SUM(clicks) c, SUM(impressions) i, ROUND(AVG(position),1) p FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY AND query <> "" GROUP BY query ORDER BY c DESC, i DESC LIMIT 10')->fetchAll();
        render('dashboard', compact('u', 'stats', 'days', 'checks', 'score', 'activity', 'topQueries', 'period', 'visits', 'setup', 'ideas') + ['title' => 'Genel bakış']);
    }

    private static function visitorsCsv(string $period, array $d): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="ziyaretciler-' . $period . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        // Hücre =, +, -, @ ile başlarsa tablolama programı formül sayar
        $put = fn(array $row) => fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'$v" : $v, $row));
        $put(['Dönem', 'Ziyaretçi', 'Görüntüleme']);
        foreach ($d['series'] as $p) $put([$p['label'], $p['users'], $p['views']]);
        foreach (['pages' => ['Sayfa', 'Görüntüleme', 'Ziyaretçi'], 'countries' => ['Ülke', 'Ziyaretçi'], 'cities' => ['Şehir', 'Ziyaretçi'], 'sources' => ['Kaynak', 'Ziyaret'], 'devices' => ['Cihaz', 'Ziyaretçi']] as $key => $head) {
            $put([]);
            $put($head);
            foreach ($d[$key] as $row) $put($row);
        }
        exit;
    }

    /** İçerikten çıkan somut iyileştirme önerileri. @return list<array{0:string,1:string,2:string,3:string}> */
    private static function ideas(): array
    {
        $n = fn(string $sql) => (int)q($sql)->fetchColumn();
        $out = [];
        if (Auth::can('posts')) {
            if ($c = $n("SELECT COUNT(*) FROM tbh_posts WHERE status = 'draft'")) $out[] = ["$c taslak yazı bekliyor", 'Tamamlayıp yayınlayın veya silin.', '/admin/blog', 'Blogu aç'];
            if ($c = $n("SELECT COUNT(*) FROM tbh_posts p WHERE p.lang = 'tr' AND p.status = 'published' AND NOT EXISTS (SELECT 1 FROM tbh_posts t WHERE t.translation_of = p.id)")) $out[] = ["$c yazının İngilizcesi yok", 'Yabancı misafirler bu yazıları bulamaz.', '/admin/blog', 'Blogu aç'];
            $soon = q("SELECT id, title, valid_to FROM tbh_posts WHERE kind = 'campaign' AND status = 'published' AND valid_to BETWEEN CURDATE() AND CURDATE() + INTERVAL 14 DAY ORDER BY valid_to LIMIT 1")->fetch();
            if ($soon) $out[] = ['Kampanya bitmek üzere', $soon['title'] . ' · son gün ' . Labels::when($soon['valid_to']), '/admin/blog?id=' . (int)$soon['id'], 'Düzenle'];
        }
        if (Auth::can('rooms') && ($c = $n('SELECT COUNT(*) FROM (SELECT r.id FROM tbh_rooms r LEFT JOIN tbh_room_media m ON m.room_id = r.id GROUP BY r.id HAVING COUNT(m.media_id) < 4) x'))) $out[] = ["$c odada dörtten az fotoğraf var", 'Banyo ve genel görünüm fotoğrafı eklemek kararı kolaylaştırır.', '/admin/odalar', 'Odaları aç'];
        $weak = q('SELECT query, SUM(impressions) i FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY AND query <> "" GROUP BY query HAVING i >= 50 AND SUM(clicks) / i < 0.01 ORDER BY i DESC LIMIT 1')->fetch();
        if ($weak) $out[] = ['Görünüp tıklanmayan arama', '“' . $weak['query'] . '” için ' . (int)$weak['i'] . ' gösterim, tıklama çok az. İlgili sayfanın arama başlığını güçlendirin.', '/admin/sayfalar', 'Sayfaları aç'];
        return $out;
    }

    private static function health(): never
    {
        Auth::require('dashboard');
        $checks = Health::checks();
        if (isset($_GET['indir'])) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="site-sagligi-' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Bölüm', 'Durum', 'Kontrol', 'Açıklama']);
            foreach ($checks as $c) fputcsv($out, [$c['group'], ['ok' => 'İyi', 'warn' => 'Dikkat', 'bad' => 'Sorun', 'later' => 'Sonra'][$c['level']], $c['title'], $c['detail']]);
            exit;
        }
        render('health', ['title' => 'Site sağlığı', 'checks' => $checks, 'score' => Health::score($checks), 'probe' => isset($_GET['olc']) ? Health::probe() : null]);
    }

    /** Title/description uzunluk ve eksik çeviri sorunları (SEO stüdyosu özeti). */
    public static function metaIssues(): array
    {
        $issues = [];
        $active = array_column(q('SELECT code FROM tbh_languages WHERE active = 1')->fetchAll(), 'code');
        $rows = array_merge(
            q('SELECT p.route_key k, p.lang, p.title, p.description FROM tbh_page_translations p JOIN tbh_languages l ON l.code = p.lang AND l.active = 1')->fetchAll(),
            q('SELECT CONCAT("room-", p.room_id) k, p.lang, p.title, p.description FROM tbh_room_translations p JOIN tbh_languages l ON l.code = p.lang AND l.active = 1')->fetchAll(),
        );
        $seen = [];
        foreach ($rows as $r) {
            $seen[$r['k']][$r['lang']] = true;
            if (!meta_len_ok($r['title'], 'title')) $issues[] = ['k' => $r['k'], 'lang' => $r['lang'], 'type' => 'length', 'msg' => 'Arama başlığı ' . mb_strlen($r['title']) . ' karakter'];
            if (!meta_len_ok($r['description'], 'description')) $issues[] = ['k' => $r['k'], 'lang' => $r['lang'], 'type' => 'length', 'msg' => 'Arama açıklaması ' . mb_strlen($r['description']) . ' karakter'];
        }
        foreach ($seen as $k => $langs) foreach ($active as $l) if (empty($langs[$l])) $issues[] = ['k' => $k, 'lang' => $l, 'type' => 'translation', 'msg' => 'Çeviri eksik'];
        $noAlt = q('SELECT m.id FROM tbh_media m LEFT JOIN tbh_media_translations t ON t.media_id = m.id AND t.lang = "en" WHERE t.alt IS NULL OR t.alt = ""')->fetchAll();
        foreach ($noAlt as $m) $issues[] = ['k' => 'media:' . $m['id'], 'lang' => 'en', 'type' => 'alt', 'msg' => 'Görsel açıklaması eksik'];
        return $issues;
    }

    private static function settings(bool $post): never
    {
        Auth::require('settings');
        if ($post) {
            $input = (array)($_POST['s'] ?? []);
            if (isset($_POST['names'])) $input['alternate_names'] = json_encode(array_values(array_filter(array_map('trim', explode("\n", (string)$_POST['names'])))), JSON_UNESCAPED_UNICODE);
            if (isset($_POST['verify'])) {
                $cur = json_decode((string)q("SELECT `value` FROM tbh_settings WHERE `key` = 'verification'")->fetchColumn(), true) ?: [];
                $input['verification'] = json_encode(array_merge($cur, array_map(fn($x) => trim((string)$x), (array)$_POST['verify'])), JSON_UNESCAPED_UNICODE);
            }
            foreach ($input as $k => $v) {
                $row = q('SELECT `value`, `type` FROM tbh_settings WHERE `key` = ?', [$k])->fetch();
                if (!$row || $row['type'] === 'secret') continue;
                $v = trim((string)$v);
                if ($row['type'] === 'json' && json_decode($v) === null && $v !== 'null') { flash('Bir alan okunamadı ve kaydedilmedi.', 'err'); continue; }
                if ($row['type'] === 'url' && $v !== '' && !filter_var($v, FILTER_VALIDATE_URL)) { flash('Bağlantı adresi geçersiz; kaydedilmedi.', 'err'); continue; }
                if ($v !== $row['value']) { q('UPDATE tbh_settings SET `value` = ? WHERE `key` = ?', [$v, $k]); audit('update', 'setting', $k, $row['value'], $v); }
            }
            flash('Ayarlar kaydedildi. Siteye bir sonraki yayında yansır.');
            redirect('/admin/ayarlar');
        }
        $rows = q('SELECT * FROM tbh_settings ORDER BY `group`, `key`')->fetchAll();
        $groups = [];
        foreach ($rows as $r) $groups[$r['group']][] = $r;
        render('settings', ['title' => 'Ayarlar', 'groups' => $groups]);
    }

    private static function integrations(bool $post): never
    {
        $u = Auth::require('integrations');
        $providers = Integrations::providers();
        if ($post) {
            $provider = (string)($_POST['provider'] ?? '');
            $action = (string)($_POST['action'] ?? '');
            if (!isset($providers[$provider])) { flash('Bilinmeyen sağlayıcı.', 'err'); redirect('/admin/entegrasyonlar'); }
            if ($action === 'google_start' && $provider === 'google_oauth') {
                if (!Integrations::googleConfigured()) { flash('Google bağlantısı henüz hazırlanmadı. Teknik destek ekibine iletin.', 'err'); redirect('/admin/entegrasyonlar'); }
                $_SESSION['oauth_state'] = bin2hex(random_bytes(24));
                redirect(Integrations::googleAuthUrl($_SESSION['oauth_state']));
            }
            if ($action === 'save') {
                $errors = Integrations::save($provider, (array)($_POST['f'] ?? []), (int)$u['id']);
                $errors ? flash(implode(' ', $errors), 'err') : flash($providers[$provider]['label'] . ' kaydedildi. Siteye bir sonraki yayında yansır.');
            } elseif ($action === 'disconnect') {
                Integrations::disconnect($provider);
                flash($providers[$provider]['label'] . ' bağlantısı kesildi. Siteden bir sonraki yayında kalkar.', 'warn');
            } elseif ($action === 'test') {
                [$ok, $msg] = Integrations::test($provider);
                flash($providers[$provider]['label'] . ': ' . $msg, $ok ? 'ok' : 'err');
            }
            redirect('/admin/entegrasyonlar');
        }
        $rows = [];
        foreach ($providers as $k => $def) {
            $r = Integrations::row($k);
            $rows[$k] = $r + ['cfg' => Integrations::config($k), 'secret_fields' => []];
            if ($r['secret_enc']) { try { $rows[$k]['secret_fields'] = array_keys(Integrations::secrets($k)); } catch (\Throwable) {} }
        }
        render('integrations', ['title' => 'Bağlantılar', 'providers' => $providers, 'rows' => $rows,
            'secretsReady' => Secrets::available(), 'googleReady' => Integrations::googleConfigured(),
            'adsTxt' => Integrations::adsTxtLine(Integrations::config('adsense')['publisher_id'] ?? null)]);
    }

    /** Google dönüşü. Oturum çerezi SameSite=Strict olduğundan, harici yönlendirmeden gelen ilk istekte çerez gönderilmez:
     *  aynı adrese site içi bir yönlendirme (meta refresh) yapılır; ikinci istekte çerez ve state doğrulanır. */
    private static function googleCallback(): never
    {
        if (!isset($_GET['go'])) {
            $qs = http_build_query(array_intersect_key($_GET, array_flip(['code', 'state', 'error'])) + ['go' => 1]);
            echo '<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=/admin/entegrasyonlar/google/donus?' . e($qs) . '"><p>Yönlendiriliyor…</p>';
            exit;
        }
        $u = Auth::require('integrations');
        $state = (string)($_GET['state'] ?? ''); $expected = (string)($_SESSION['oauth_state'] ?? '');
        unset($_SESSION['oauth_state']);
        if ($expected === '' || !hash_equals($expected, $state)) { flash('Google bağlantısı doğrulanamadı. Yeniden deneyin.', 'err'); redirect('/admin/entegrasyonlar'); }
        if (!empty($_GET['error'])) { flash('Google bağlantısı reddedildi.', 'err'); redirect('/admin/entegrasyonlar'); }
        try { $err = Integrations::googleExchange((string)($_GET['code'] ?? ''), (int)$u['id']); }
        catch (\Throwable $e) { $err = $e->getMessage(); }
        $err ? flash($err, 'err') : flash('Google hesabı bağlandı (salt okunur).');
        redirect('/admin/entegrasyonlar');
    }

    private static function channels(bool $post): never
    {
        $u = Auth::require('channels');
        if ($post) {
            $code = (string)($_POST['channel'] ?? '');
            $action = (string)($_POST['action'] ?? '');
            $ch = Channels\Registry::get($code);
            if ($action === 'map') {
                foreach ((array)($_POST['map'] ?? []) as $c => $byRoom) {
                    if (!Channels\Registry::get((string)$c)) continue;
                    foreach ((array)$byRoom as $roomId => $ext) {
                        $ext = trim((string)$ext);
                        if (!q('SELECT 1 FROM tbh_rooms WHERE id = ?', [$roomId])->fetchColumn()) continue;
                        if ($ext === '') q('DELETE FROM tbh_channel_room_map WHERE channel_code = ? AND room_id = ?', [$c, $roomId]);
                        elseif (mb_strlen($ext) <= 80) q('REPLACE INTO tbh_channel_room_map (channel_code, room_id, external_code) VALUES (?,?,?)', [$c, $roomId, $ext]);
                    }
                }
                audit('update', 'channel_map', null, null, ['by' => $u['id']]);
                flash('Oda eşlemeleri kaydedildi.');
                redirect('/admin/kanallar');
            }
            if (!$ch) { flash('Bilinmeyen kanal.', 'err'); redirect('/admin/kanallar'); }
            if ($action === 'save') {
                $tpl = trim((string)($_POST['deeplink_template'] ?? ''));
                $errors = $ch['role'] === 'failover' ? Channels\Registry::validateTemplate($tpl) : [];
                $enabled = !empty($_POST['enabled']) ? 1 : 0;
                if ($enabled && $ch['role'] === 'failover' && $tpl === '') $errors[] = 'Açmak için kanaldaki otel sayfanızın adresi gerekli.';
                $secret = trim((string)($_POST['webhook_secret'] ?? ''));
                if ($secret !== '' && (mb_strlen($secret) < 24 || !Secrets::available())) $errors[] = $secret !== '' && !Secrets::available() ? 'Güvenli saklama hazır değil; anahtar kaydedilemedi.' : 'Güvenlik anahtarı en az 24 karakter olmalı.';
                if ($errors) { flash(implode(' ', $errors), 'err'); redirect('/admin/kanallar'); }
                $prio = max(1, min(999, (int)($_POST['priority'] ?? 100)));
                q('UPDATE tbh_channels SET enabled = ?, priority = ?, deeplink_template = ? WHERE code = ?', [$enabled, $prio, $ch['role'] === 'failover' ? ($tpl ?: null) : null, $code]);
                if ($secret !== '') q('UPDATE tbh_channels SET webhook_secret_enc = ? WHERE code = ?', [Secrets::encrypt(['secret' => $secret]), $code]);
                audit('update', 'channel', $code, ['enabled' => (bool)$ch['enabled'], 'priority' => $ch['priority'], 'deeplink' => $ch['deeplink_template']],
                    ['enabled' => (bool)$enabled, 'priority' => $prio, 'deeplink' => $tpl, 'webhook_secret_changed' => $secret !== '']);
                flash($ch['label'] . ' kaydedildi.');
            } elseif ($action === 'toggle_down') {
                $down = $ch['manual_down'] ? 0 : 1;
                q('UPDATE tbh_channels SET manual_down = ? WHERE code = ?', [$down, $code]);
                audit('update', 'channel', $code, ['manual_down' => (bool)$ch['manual_down']], ['manual_down' => (bool)$down]);
                flash($ch['label'] . ($down ? ' arızalı/bakımda işaretlendi: müsaitlik yedek kanallara düşer.' : ' yeniden devrede.'), $down ? 'warn' : 'ok');
            } elseif ($action === 'reset_breaker') {
                Channels\Registry::resetBreaker($code);
                audit('update', 'channel', $code, ['breaker' => $ch['breaker_state']], ['breaker' => 'closed']);
                flash('Bağlantı yeniden denenecek.');
            } elseif ($action === 'sync') {
                if ($ch['role'] !== 'primary') { flash('Yalnızca birincil kanal senkronlanır.', 'err'); redirect('/admin/kanallar'); }
                for ($off = 0; $off < Channels\Worker::HORIZON_DAYS; $off += Channels\Worker::CHUNK_DAYS) Channels\Worker::enqueue('ari_pull', $code, ['offset' => $off, 'days' => Channels\Worker::CHUNK_DAYS]);
                flash('Müsaitlik güncellemesi başlatıldı.');
            }
            redirect('/admin/kanallar');
        }
        $channels = Channels\Registry::all();
        $rooms = q('SELECT r.id, t.name FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = "tr" ORDER BY r.sort')->fetchAll();
        $map = [];
        foreach (q('SELECT * FROM tbh_channel_room_map')->fetchAll() as $m) $map[$m['channel_code']][$m['room_id']] = $m['external_code'];
        render('channels', [
            'title' => 'Satış kanalları', 'channels' => $channels, 'rooms' => $rooms, 'map' => $map,
            'ari' => Channels\Ari::summary(), 'ariMaxHours' => Channels\Ari::maxAgeSeconds() / 3600,
            'jobs' => q('SELECT * FROM tbh_sync_jobs ORDER BY id DESC LIMIT 12')->fetchAll(),
            'routes' => q('SELECT channel_code, COUNT(*) n FROM tbh_route_log WHERE created_at > NOW() - INTERVAL 7 DAY GROUP BY channel_code')->fetchAll(),
            'siteUrl' => rtrim((string)env('SITE_URL', ''), '/'), 'secretsReady' => Secrets::available(),
        ]);
    }

    private static function languages(bool $post): never
    {
        Auth::require('settings');
        if ($post) {
            $code = (string)($_POST['code'] ?? '');
            $field = in_array($_POST['field'] ?? '', ['active', 'indexable'], true) ? $_POST['field'] : null;
            if ($field) {
                q("UPDATE tbh_languages SET `$field` = 1 - `$field` WHERE code = ? AND is_default = 0", [$code]);
                audit('toggle', 'language', $code, null, ['field' => $field]);
            }
            redirect('/admin/diller');
        }
        render('languages', ['title' => 'Diller', 'langs' => q('SELECT l.*, (SELECT COUNT(*) FROM tbh_page_translations p WHERE p.lang = l.code) pages FROM tbh_languages l ORDER BY sort')->fetchAll()]);
    }

    private static function pages(bool $post): never
    {
        $u = Auth::require('pages');
        $key = (string)($_GET['key'] ?? $_POST['key'] ?? '');
        $lang = (string)($_GET['lang'] ?? $_POST['lang'] ?? 'tr');
        if ($u['role'] === 'translator' && $lang !== $u['translator_lang']) { http_response_code(403); exit('Yalnızca atandığınız dili düzenleyebilirsiniz.'); }
        if (!q('SELECT 1 FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn()) redirect('/admin/sayfalar');
        if ($post && $key && ($_POST['action'] ?? '') === 'blocks') {
            if ($u['role'] !== 'translator') { Structure::saveBlocks((string)q('SELECT template FROM tbh_routes WHERE route_key = ?', [$key])->fetchColumn(), (array)($_POST['show'] ?? [])); flash('Sayfa yapısı kaydedildi. Siteye bir sonraki yayında yansır.'); }
            redirect('/admin/sayfalar?key=' . rawurlencode($key) . '&lang=' . rawurlencode($lang));
        }
        if ($post && $key) {
            $f = fn($k, $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
            $new = ['title' => $f('title', 120), 'description' => $f('description', 320), 'h1' => $f('h1', 200), 'summary' => $f('summary', 2000), 'status' => in_array($_POST['status'] ?? '', ['draft', 'llm', 'reviewed', 'approved'], true) ? $_POST['status'] : 'draft'];
            $new['title'] = $new['title'] ?: (in_array($lang, ['tr', 'en'], true) ? Seo::title($new['h1'], $lang) : mb_substr($new['h1'], 0, 60));
            $new['description'] = $new['description'] ?: Seo::description($new['summary']);
            $old = q('SELECT title, description, h1, summary, status FROM tbh_page_translations WHERE route_key = ? AND lang = ?', [$key, $lang])->fetch() ?: null;
            q('REPLACE INTO tbh_page_translations (route_key, lang, title, description, h1, summary, status, updated_by) VALUES (?,?,?,?,?,?,?,?)', [$key, $lang, ...array_values($new), $u['id']]);
            if (isset($_POST['slug'])) {
                $slug = implode('/', array_filter(array_map([Uploads::class, 'slug'], explode('/', (string)$_POST['slug']))));
                $oldSlug = q('SELECT slug FROM tbh_route_slugs WHERE route_key = ? AND lang = ?', [$key, $lang])->fetchColumn();
                if ($key !== 'home' && $slug !== '' && $oldSlug !== false && $slug !== $oldSlug) {
                    q('REPLACE INTO tbh_route_slugs (route_key, lang, slug) VALUES (?,?,?)', [$key, $lang, $slug]);
                    $prefix = q('SELECT prefix FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn();
                    $mk = fn($s) => '/' . trim(($prefix ? "$prefix/" : '') . $s, '/') . '/';
                    q('INSERT IGNORE INTO tbh_redirects (source, target, code, note) VALUES (?,?,301,?)', [$mk($oldSlug), $mk($slug), 'Sayfa adresi değişikliği (otomatik)']);
                    flash('Sayfa adresi değişti; eski adres yenisine yönlendirildi.');
                }
            }
            if ($key === 'gallery' && isset($_POST['gallery_sent']) && $u['role'] !== 'translator') {
                $ids = array_values(array_filter((array)($_POST['gallery'] ?? []), fn($x) => is_string($x) && isset(Uploads::library()[$x])));
                q('REPLACE INTO tbh_settings (`key`, `value`, `type`, `group`) VALUES ("gallery_hotel",?,"json","site")', [json_encode($ids)]);
            }
            audit('update', 'page', "$key:$lang", $old, $new);
            $warn = [];
            if (!meta_len_ok($new['title'], 'title')) $warn[] = 'arama başlığı önerilen uzunlukta değil';
            if (!meta_len_ok($new['description'], 'description')) $warn[] = 'arama açıklaması önerilen uzunlukta değil';
            if (!q('SELECT active FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn()) $warn = [];
            flash('Kaydedildi.' . ($warn ? ' Uyarı: ' . implode(', ', $warn) . ' — düzeltilmeden yayın yapılamayabilir.' : ''), $warn ? 'warn' : 'ok');
            redirect("/admin/sayfalar?key=$key&lang=$lang");
        }
        $langs = q('SELECT code, name, active FROM tbh_languages ORDER BY sort')->fetchAll();
        if ($key && str_starts_with($key, 'room-')) redirect('/admin/odalar?id=' . rawurlencode(substr($key, 5)) . '&lang=' . rawurlencode($lang));
        if ($key) {
            $row = q('SELECT * FROM tbh_page_translations WHERE route_key = ? AND lang = ?', [$key, $lang])->fetch() ?: [];
            $src = q('SELECT * FROM tbh_page_translations WHERE route_key = ? AND lang = "tr"', [$key])->fetch() ?: [];
            $slug = q('SELECT slug FROM tbh_route_slugs WHERE route_key = ? AND lang = ?', [$key, $lang])->fetchColumn();
            render('page_edit', ['tpl' => (string)q('SELECT template FROM tbh_routes WHERE route_key = ?', [$key])->fetchColumn(), 'conn' => self::connections($key), 'title' => Labels::route($key), 'key' => $key, 'lang' => $lang, 'row' => $row, 'src' => $src, 'langs' => $langs, 'slug' => $slug,
                'have' => q('SELECT lang FROM tbh_page_translations WHERE route_key = ?', [$key])->fetchAll(\PDO::FETCH_COLUMN)]);
        }
        render('pages', ['title' => 'Sayfalar', 'rows' => self::pageMap()]);
    }

    /** Sayfa listesi: bağlantılı içerik sayıları ve uyarılar. Oda sayfaları oda kaydından düzenlenir. */
    private static function pageMap(): array
    {
        $issues = [];
        foreach (self::metaIssues() as $i) $issues[$i['k']][] = strtoupper($i['lang']) . ': ' . $i['msg'];
        $posts = array_column(q('SELECT related_route, COUNT(*) n FROM tbh_posts WHERE related_route IS NOT NULL GROUP BY related_route')->fetchAll(), 'n', 'related_route');
        $faqs = array_column(q('SELECT route_key, COUNT(*) n FROM tbh_faq_pages GROUP BY route_key')->fetchAll(), 'n', 'route_key');
        $photos = array_column(q('SELECT room_id, COUNT(*) n FROM tbh_room_media GROUP BY room_id')->fetchAll(), 'n', 'room_id');
        $routes = q('SELECT route_key FROM tbh_routes ORDER BY sort')->fetchAll(\PDO::FETCH_COLUMN);
        $rows = [];
        foreach ($routes as $key) {
            $room = str_starts_with($key, 'room-') ? substr($key, 5) : null;
            $links = [];
            if ($key === 'rooms') $links[] = count(Labels::rooms()) . ' oda';
            if (!empty($posts[$key])) $links[] = $posts[$key] . ' blog yazısı';
            if (!empty($faqs[$key])) $links[] = $faqs[$key] . ' sık sorulan soru';
            if ($room && !empty($photos[$room])) $links[] = $photos[$room] . ' fotoğraf';
            $rows[] = ['key' => $key, 'child' => (bool)$room, 'path' => Labels::path($key), 'links' => $links, 'issues' => $issues[$key] ?? [],
                'edit' => $room ? '/admin/odalar?id=' . rawurlencode($room) . '&lang=' : ($key === 'home' ? '/admin/anasayfa?lang=' : '/admin/sayfalar?key=' . rawurlencode($key) . '&lang=')];
        }
        return $rows;
    }

    /** Bir sayfanın bağlantılı olduğu içerikler (düzenleme ekranının yan paneli). */
    private static function connections(string $key): array
    {
        $conn = [];
        if ($key === 'rooms') foreach (Labels::rooms() as $id => $name) $conn['Listelenen odalar'][] = [$name, '/admin/odalar?id=' . rawurlencode($id) . '&lang=tr'];
        if (str_starts_with($key, 'room-')) $conn['Üst sayfa'] = [['Odalar', '/admin/sayfalar?key=rooms&lang=tr']];
        $room = str_starts_with($key, 'room-') ? substr($key, 5) : '';
        $conn['Bu sayfaya yönlendiren blog yazıları'] = array_map(fn($p) => [$p['title'], '/admin/blog?id=' . $p['id']],
            q('SELECT id, title FROM tbh_posts WHERE related_route = ? OR (related_room IS NOT NULL AND related_room = ?) ORDER BY updated_at DESC', [$key, $room])->fetchAll());
        $conn['Sık sorulan sorular'] = array_map(fn($f) => [$f['question'], null],
            q('SELECT t.question FROM tbh_faq_pages p JOIN tbh_faq_translations t ON t.faq_id = p.faq_id AND t.lang = "tr" WHERE p.route_key = ? ORDER BY p.sort', [$key])->fetchAll());
        $conn['Bu adrese yönlendirilen eski adresler'] = array_map(fn($r) => [$r['source'], null],
            q('SELECT source FROM tbh_redirects WHERE active = 1 AND target = ?', [Labels::path($key)])->fetchAll());
        return $conn;
    }

    private static function rooms(bool $post): never
    {
        $u = Auth::require('rooms');
        $id = (string)($_GET['id'] ?? $_POST['id'] ?? '');
        $lang = (string)($_GET['lang'] ?? $_POST['lang'] ?? 'tr');
        $action = (string)($_POST['action'] ?? '');
        if (!q('SELECT 1 FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn()) redirect('/admin/odalar');
        if ($post && $action !== '') {
            if ($u['role'] === 'translator') { flash('Bu işlem için yetkiniz yok.', 'err'); redirect('/admin/odalar'); }
            if ($action === 'blocks') {
                Structure::saveBlocks('room', (array)($_POST['show'] ?? []));
                flash('Oda sayfası yapısı kaydedildi. Siteye bir sonraki yayında yansır.');
                redirect('/admin/odalar?id=' . rawurlencode($id) . '&lang=' . rawurlencode($lang));
            }
            if ($action === 'sort') { Structure::reorderRooms(array_values(array_filter((array)($_POST['order'] ?? []), 'is_string'))); flash('Oda sırası kaydedildi.'); }
            if ($action === 'delete' && Structure::deleteRoom($id)) flash('Oda kaldırıldı. Eski adresi Odalar sayfasına yönlendirildi.');
            if ($action === 'add') {
                [$ok, $result] = Structure::addRoom((string)($_POST['name_tr'] ?? ''), (string)($_POST['name_en'] ?? ''));
                if ($ok) { flash('Oda eklendi. Fotoğraf ve bilgileri tamamlayın; bir sonraki yayında görünür.'); redirect("/admin/odalar?id=$result&lang=tr"); }
                flash($result, 'err');
            }
            redirect('/admin/odalar');
        }
        if ($post && $id) {
            $f = fn($k, $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
            $new = ['name' => $f('name', 120), 'title' => $f('title', 120), 'description' => $f('description', 320), 'summary' => $f('summary', 2000), 'highlight' => $f('highlight', 160), 'view' => $f('view', 80)];
            $new['title'] = $new['title'] ?: (in_array($lang, ['tr', 'en'], true) ? Seo::title($new['name'] . ($lang === 'tr' ? ' Şişli' : ' in Sisli'), $lang) : mb_substr($new['name'], 0, 60));
            $new['description'] = $new['description'] ?: Seo::description($new['summary']);
            q('REPLACE INTO tbh_room_translations (room_id, lang, name, title, description, summary, highlight, view) VALUES (?,?,?,?,?,?,?,?)', [$id, $lang, ...array_values($new)]);
            if ($u['role'] !== 'translator' && isset($_POST['size_m2'])) {
                $size = trim((string)($_POST['size_m2'] ?? ''));
                q('UPDATE tbh_rooms SET size_m2 = ?, occupancy_min = ?, occupancy_max = ?, occupancy_extra = ?, bed = ?, verified = ? WHERE id = ?', [$size === '' ? null : (float)$size, (int)$_POST['occupancy_min'], (int)$_POST['occupancy_max'], max(0, min(3, (int)($_POST['occupancy_extra'] ?? 0))), in_array($_POST['bed'] ?? '', ['single', 'twin', 'double', 'king', 'double_or_twin'], true) ? $_POST['bed'] : null, (int)!empty($_POST['verified']), $id]);
            }
            if ($u['role'] !== 'translator' && q('SELECT 1 FROM tbh_rooms WHERE id = ?', [$id])->fetchColumn()) {
                if (isset($_POST['amenities_sent'])) {
                    q('DELETE FROM tbh_room_amenities WHERE room_id = ?', [$id]);
                    $valid = q('SELECT id FROM tbh_amenities ORDER BY sort')->fetchAll(\PDO::FETCH_COLUMN);
                    foreach (array_values(array_intersect($valid, (array)($_POST['amenities'] ?? []))) as $n => $aid) q('INSERT INTO tbh_room_amenities (room_id, amenity_id, sort) VALUES (?,?,?)', [$id, $aid, $n]);
                }
                if (isset($_POST['images_sent'])) {
                    $chosen = array_values(array_filter((array)($_POST['images'] ?? []), 'is_string'));
                    q('DELETE FROM tbh_room_media WHERE room_id = ?', [$id]);
                    $n = 0;
                    foreach ($chosen as $mid) if (q('SELECT 1 FROM tbh_media WHERE id = ?', [$mid])->fetchColumn()) q('INSERT INTO tbh_room_media (room_id, media_id, sort) VALUES (?,?,?)', [$id, $mid, $n++]);
                }
            }
            audit('update', 'room', "$id:$lang", null, $new);
            flash('Oda kaydedildi.');
            redirect("/admin/odalar?id=$id&lang=$lang");
        }
        $langs = q('SELECT code, name, active FROM tbh_languages ORDER BY sort')->fetchAll();
        if ($id) {
            $on = q('SELECT amenity_id FROM tbh_room_amenities WHERE room_id = ?', [$id])->fetchAll(\PDO::FETCH_COLUMN);
            $amenities = array_map(fn($a) => $a + ['on' => in_array($a['id'], $on, true)],
                q('SELECT a.id, COALESCE(t.label, a.schema_name) name FROM tbh_amenities a LEFT JOIN tbh_amenity_translations t ON t.amenity_id = a.id AND t.lang = "tr" WHERE a.verified = 1 ORDER BY a.sort')->fetchAll());
            $images = q('SELECT media_id FROM tbh_room_media WHERE room_id = ? ORDER BY sort', [$id])->fetchAll(\PDO::FETCH_COLUMN);
            render('room_edit', ['amenities' => $amenities, 'images' => $images, 'conn' => self::connections('room-' . $id), 'title' => Labels::rooms()[$id] ?? 'Oda', 'id' => $id, 'lang' => $lang, 'langs' => $langs,
                'have' => q('SELECT lang FROM tbh_room_translations WHERE room_id = ?', [$id])->fetchAll(\PDO::FETCH_COLUMN),
                'room' => q('SELECT * FROM tbh_rooms WHERE id = ?', [$id])->fetch(),
                'row' => q('SELECT * FROM tbh_room_translations WHERE room_id = ? AND lang = ?', [$id, $lang])->fetch() ?: []]);
        }
        $list = q('SELECT r.*, t.name, (SELECT COUNT(*) FROM tbh_room_media m WHERE m.room_id = r.id) AS media_count FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = "tr" ORDER BY r.sort')->fetchAll();
        foreach ($list as &$r) {
            $m = q('SELECT m.id, m.folder FROM tbh_room_media rm JOIN tbh_media m ON m.id = rm.media_id WHERE rm.room_id = ? ORDER BY rm.sort LIMIT 1', [$r['id']])->fetch();
            $r['cover'] = $m && Labels::hasMedia($m['id'], $m['folder']) ? Labels::thumb($m['folder'], $m['id']) : null;
        }
        unset($r);
        render('rooms', ['title' => 'Odalar', 'list' => $list, 'langs' => $langs]);
    }

    private static function media(bool $post): never
    {
        $u = Auth::require('media');
        if ($post && ($_POST['action'] ?? '') === 'upload') {
            if ($u['role'] === 'translator') { flash('Fotoğraf yükleme yetkiniz yok.', 'err'); redirect('/admin/medya'); }
            $altTr = trim((string)($_POST['alt_tr'] ?? ''));
            [$ok, $result] = Uploads::store($_FILES['photo'] ?? [], $altTr, trim((string)($_POST['alt_en'] ?? '')), (string)($_POST['area'] ?? ''), (string)($_POST['name'] ?? ''));
            if (!empty($_POST['ajax'])) json_out($ok ? ['ok' => true, 'id' => $result, 'thumb' => Labels::thumb(Uploads::FOLDER, $result), 'alt' => $altTr] : ['ok' => false, 'error' => $result]);
            $ok ? flash('Fotoğraf yüklendi.') : flash($result, 'err');
            redirect('/admin/medya');
        }
        if ($post && ($_POST['action'] ?? '') === 'delete') {
            if ($u['role'] === 'translator') redirect('/admin/medya');
            $err = Uploads::delete((string)($_POST['id'] ?? ''));
            $err ? flash($err, 'err') : flash('Fotoğraf silindi.');
            redirect('/admin/medya');
        }
        if ($post) {
            $id = (string)($_POST['id'] ?? '');
            foreach ((array)($_POST['alt'] ?? []) as $lang => $alt) {
                if ($u['role'] === 'translator' && $lang !== $u['translator_lang']) continue;
                $alt = mb_substr(trim((string)$alt), 0, 250);
                if ($alt === '') continue;
                if (preg_match('/\b(resim|görsel|image|photo of|picture)\b/iu', $alt)) { flash('Görsel açıklamasında "resim", "görsel" veya "image" kelimesini kullanmayın.', 'warn'); }
                q('REPLACE INTO tbh_media_translations (media_id, lang, alt) VALUES (?,?,?)', [$id, $lang, $alt]);
            }
            if (isset($_POST['focus']) && preg_match('/^\d{1,3}% \d{1,3}%$/', (string)$_POST['focus'])) q('UPDATE tbh_media SET focus = ? WHERE id = ?', [$_POST['focus'], $id]);
            audit('update', 'media', $id, null, $_POST['alt'] ?? null);
            flash('Görsel bilgileri kaydedildi.');
            redirect('/admin/medya');
        }
        $langs = q('SELECT code, name FROM tbh_languages WHERE active = 1 ORDER BY sort')->fetchAll();
        $alts = [];
        foreach (q('SELECT * FROM tbh_media_translations') as $t) $alts[$t['media_id']][$t['lang']] = $t['alt'];
        // Her fotoğraf kullanıldığı ilk bölümün altında listelenir
        $lib = Uploads::library();
        $groups = $usage = [];
        $focus = q('SELECT id, focus FROM tbh_media')->fetchAll(\PDO::FETCH_KEY_PAIR);
        foreach ($lib as $mid => $m) {
            $usage[$mid] = Uploads::usage($mid);
            $groups[$usage[$mid][0] ?? (str_starts_with($m['folder'], 'city') ? 'Şehir fotoğrafları' : 'Kullanılmayan')][] = $mid;
        }
        $order = array_merge(['Kullanılmayan', 'Galeri'], array_values(Labels::rooms()), ['İstanbul rehberi', 'Blog', 'Şehir fotoğrafları']);
        uksort($groups, fn($a, $b) => array_search($a, $order, true) <=> array_search($b, $order, true));
        $edit = isset($_GET['id'], $lib[$_GET['id']]) ? (string)$_GET['id'] : null;
        render('media', ['title' => 'Görseller', 'lib' => $lib, 'groups' => $groups, 'usage' => $usage, 'focus' => $focus, 'edit' => $edit, 'alts' => $alts, 'langs' => $langs]);
    }

    /** Henüz yayınlanmamış yüklemelerin panel önizlemesi (dosya web kökü dışında durur). */
    private static function mediaFile(): never
    {
        Auth::requireLogin();
        $file = Uploads::path((string)($_GET['id'] ?? ''));
        if (!$file) { http_response_code(404); exit; }
        header('Content-Type: image/jpeg');
        header('Cache-Control: private, max-age=3600');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    private static function redirects(bool $post): never
    {
        Auth::require('redirects');
        if ($post) {
            if (!empty($_POST['delete'])) {
                q('UPDATE tbh_redirects SET active = 0 WHERE id = ?', [(int)$_POST['delete']]);
                audit('deactivate', 'redirect', (string)$_POST['delete']);
                flash('Yönlendirme kapatıldı.');
            } else {
                $src = '/' . ltrim(trim((string)$_POST['source']), '/');
                $target = trim((string)($_POST['target'] ?? '')) ?: null;
                $code = (int)($_POST['code'] ?? 301);
                if ($err = Redirects::validate($src, $target, $code)) flash($err, 'err');
                else {
                    q('INSERT INTO tbh_redirects (source, target, code, note) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE target = VALUES(target), code = VALUES(code), active = 1', [$src, $target, $code, mb_substr((string)($_POST['note'] ?? ''), 0, 255)]);
                    q('DELETE FROM tbh_not_found_log WHERE path = ?', [$src]);
                    audit('upsert', 'redirect', $src, null, compact('target', 'code'));
                    flash('Yönlendirme kaydedildi ve hemen çalışmaya başladı.');
                }
            }
            redirect('/admin/yonlendirmeler');
        }
        render('redirects', ['title' => 'Yönlendirmeler', 'list' => q('SELECT * FROM tbh_redirects ORDER BY active DESC, hits DESC, id DESC')->fetchAll(), 'prefill' => (string)($_GET['source'] ?? ''),
            'targets' => array_merge(array_map(fn($k) => Labels::path($k), q('SELECT route_key FROM tbh_route_slugs WHERE lang = "tr" ORDER BY route_key')->fetchAll(\PDO::FETCH_COLUMN)),
                array_map(fn($p) => SiteRepository::postUrl($p['lang'], $p['slug']), q("SELECT lang, slug FROM tbh_posts WHERE status = 'published' ORDER BY lang DESC, published_at DESC")->fetchAll()))]);
    }

    private static function notFound(bool $post): never
    {
        Auth::require('notfound');
        if ($post && !empty($_POST['ignore'])) { q('DELETE FROM tbh_not_found_log WHERE path = ?', [$_POST['ignore']]); redirect('/admin/404'); }
        render('notfound', ['title' => 'Bulunamayan sayfalar', 'list' => q('SELECT * FROM tbh_not_found_log ORDER BY hits DESC, last_seen DESC LIMIT 300')->fetchAll()]);
    }

    private static function ai(bool $post): never
    {
        $u = Auth::require('ai');
        if ($post && isset($_POST['keyword_delete'])) {
            q('DELETE FROM tbh_keywords WHERE id = ?', [(int)$_POST['keyword_delete']]);
            flash('Hedef soru kaldırıldı.');
            redirect('/admin/ai-gorunurluk');
        }
        if ($post && ($_POST['action'] ?? '') === 'keyword') {
            $text = mb_substr(trim((string)($_POST['query'] ?? '')), 0, 250);
            if ($text !== '') q('INSERT IGNORE INTO tbh_keywords (cluster, lang, query, target_route) VALUES ("ozel",?,?,?)', [mb_substr((string)($_POST['lang'] ?? 'tr'), 0, 10), $text, mb_substr((string)($_POST['target_route'] ?? 'home'), 0, 60)]);
            flash('Hedef soru eklendi.');
            redirect('/admin/ai-gorunurluk');
        }
        if ($post) {
            q('INSERT INTO tbh_ai_visibility_checks (checked_on, engine, lang, query, mentioned, position, cited_url, note) VALUES (?,?,?,?,?,?,?,?)', [
                $_POST['checked_on'] ?: date('Y-m-d'), mb_substr((string)$_POST['engine'], 0, 40), mb_substr((string)$_POST['lang'], 0, 10), mb_substr((string)$_POST['query'], 0, 250),
                (int)!empty($_POST['mentioned']), ($_POST['position'] ?? '') === '' ? null : (int)$_POST['position'], mb_substr((string)($_POST['cited_url'] ?? ''), 0, 500) ?: null, mb_substr((string)($_POST['note'] ?? ''), 0, 255) ?: null,
            ]);
            flash('Ölçüm kaydedildi.');
            redirect('/admin/ai-gorunurluk');
        }
        $trend = q('SELECT DATE_FORMAT(checked_on, "%Y-%m") m, engine, ROUND(AVG(mentioned)*100) rate, COUNT(*) n FROM tbh_ai_visibility_checks GROUP BY m, engine ORDER BY m DESC, engine')->fetchAll();
        render('ai', ['title' => 'Yapay zekâ görünürlüğü', 'list' => q('SELECT * FROM tbh_ai_visibility_checks ORDER BY checked_on DESC, id DESC LIMIT 200')->fetchAll(), 'trend' => $trend,
            'keywords' => q('SELECT k.*, (SELECT c.mentioned FROM tbh_ai_visibility_checks c WHERE c.query = k.query ORDER BY c.checked_on DESC, c.id DESC LIMIT 1) AS last FROM tbh_keywords k ORDER BY k.cluster, k.lang')->fetchAll(),
            'routes' => q('SELECT route_key FROM tbh_routes ORDER BY sort')->fetchAll(\PDO::FETCH_COLUMN)]);
    }

    private static function publish(bool $post): never
    {
        $u = Auth::require('publish');
        if ($post && ($_POST['action'] ?? '') === 'migrate') {
            if ($u['role'] === 'admin') { $done = Migrator::run(); audit('migrate', 'schema', null, null, $done); flash(count($done) . ' veritabanı güncellemesi uygulandı.'); }
            else flash('Veritabanını yalnızca yönetici güncelleyebilir.', 'err');
            redirect('/admin/yayinla');
        }
        if ($post) {
            [$ok, $message] = Publish::notifySearchEngines();
            flash($message, $ok ? 'ok' : 'err');
            redirect('/admin/yayinla');
        }
        render('publish', ['title' => 'Yayın', 'built' => Publish::built(), 'changes' => Publish::pendingChanges(), 'pending' => Migrator::pending(), 'issues' => self::metaIssues()]);
    }

    private static function auditLog(): never
    {
        Auth::require('settings');
        render('audit', ['title' => 'İşlem geçmişi', 'list' => q('SELECT a.*, u.email FROM tbh_audit_log a LEFT JOIN tbh_users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 300')->fetchAll()]);
    }
}
