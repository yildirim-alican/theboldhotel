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
            '2fa' => self::mfa($post),
            'cikis' => (function () { Auth::logout(); redirect('/admin/giris'); })(),
            '' => self::dashboard(),
            'ayarlar' => self::settings($post),
            'entegrasyonlar' => self::integrations($post),
            'kanallar' => self::channels($post),
            'entegrasyonlar/google/donus' => self::googleCallback(),
            'diller' => self::languages($post),
            'sayfalar' => self::pages($post),
            'odalar' => self::rooms($post),
            'medya' => self::media($post),
            'yonlendirmeler' => self::redirects($post),
            '404' => self::notFound($post),
            'talepler' => self::leads($post),
            'ai-gorunurluk' => self::ai($post),
            'blog', 'kampanyalar' => Posts::screen($post),
            'kullanicilar' => Users::screen($post),
            'hesabim' => Users::account($post),
            'mekanlar' => Landmarks::screen($post),
            'yayinla' => self::publish($post),
            'denetim' => self::auditLog(),
            default => (function () { http_response_code(404); exit('Bulunamadı'); })(),
        };
    }

    private static function login(bool $post): never
    {
        $error = null;
        if ($post) {
            $error = Auth::attemptPassword((string)($_POST['email'] ?? ''), (string)($_POST['password'] ?? ''));
            if (!$error) redirect('/admin/2fa');
        }
        render('login', ['title' => 'Giriş', 'error' => $error, 'bare' => true]);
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
            'leads_new' => q("SELECT COUNT(*) FROM tbh_leads WHERE status = 'new'")->fetchColumn(),
            'leads_30' => q('SELECT COUNT(*) FROM tbh_leads WHERE created_at > NOW() - INTERVAL 30 DAY')->fetchColumn(),
            'nf' => q('SELECT COUNT(*) FROM tbh_not_found_log WHERE last_seen > NOW() - INTERVAL 7 DAY')->fetchColumn(),
            'clicks' => q('SELECT COALESCE(SUM(clicks),0) FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY')->fetchColumn(),
            'impr' => q('SELECT COALESCE(SUM(impressions),0) FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY')->fetchColumn(),
            'ai_rate' => q('SELECT ROUND(AVG(mentioned)*100) FROM tbh_ai_visibility_checks WHERE checked_on > CURDATE() - INTERVAL 45 DAY')->fetchColumn(),
        ];
        $meta = self::metaIssues();
        $lastBuild = q('SELECT * FROM tbh_build_jobs ORDER BY id DESC LIMIT 1')->fetch();
        $topQueries = q('SELECT query, SUM(clicks) c, SUM(impressions) i, ROUND(AVG(position),1) p FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY AND query <> "" GROUP BY query ORDER BY c DESC, i DESC LIMIT 10')->fetchAll();
        $byCountry = q('SELECT country, SUM(clicks) c FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY GROUP BY country ORDER BY c DESC LIMIT 8')->fetchAll();
        render('dashboard', compact('u', 'stats', 'meta', 'lastBuild', 'topQueries', 'byCountry') + ['title' => 'Genel bakış']);
    }

    /** Title/description uzunluk ve eksik çeviri sorunları (SEO stüdyosu özeti). */
    public static function metaIssues(): array
    {
        $issues = [];
        $active = array_column(q('SELECT code FROM tbh_languages WHERE active = 1')->fetchAll(), 'code');
        $rows = array_merge(
            q('SELECT route_key k, lang, title, description FROM tbh_page_translations')->fetchAll(),
            q('SELECT CONCAT("room:", room_id) k, lang, title, description FROM tbh_room_translations')->fetchAll(),
        );
        $seen = [];
        foreach ($rows as $r) {
            $seen[$r['k']][$r['lang']] = true;
            if (!meta_len_ok($r['title'], 'title')) $issues[] = ['k' => $r['k'], 'lang' => $r['lang'], 'msg' => 'Title ' . mb_strlen($r['title']) . ' karakter'];
            if (!meta_len_ok($r['description'], 'description')) $issues[] = ['k' => $r['k'], 'lang' => $r['lang'], 'msg' => 'Description ' . mb_strlen($r['description']) . ' karakter'];
        }
        foreach ($seen as $k => $langs) foreach ($active as $l) if (empty($langs[$l])) $issues[] = ['k' => $k, 'lang' => $l, 'msg' => 'Çeviri eksik'];
        $noAlt = q('SELECT m.id FROM tbh_media m LEFT JOIN tbh_media_translations t ON t.media_id = m.id AND t.lang = "en" WHERE t.alt IS NULL OR t.alt = ""')->fetchAll();
        foreach ($noAlt as $m) $issues[] = ['k' => 'media:' . $m['id'], 'lang' => 'en', 'msg' => 'Alt metin eksik'];
        return $issues;
    }

    private static function settings(bool $post): never
    {
        Auth::require('settings');
        if ($post) {
            foreach ((array)($_POST['s'] ?? []) as $k => $v) {
                $row = q('SELECT `value`, `type` FROM tbh_settings WHERE `key` = ?', [$k])->fetch();
                if (!$row || $row['type'] === 'secret') continue;
                $v = trim((string)$v);
                if ($row['type'] === 'json' && json_decode($v) === null && $v !== 'null') { flash("$k geçerli JSON değil; kaydedilmedi.", 'err'); continue; }
                if ($row['type'] === 'url' && $v !== '' && !filter_var($v, FILTER_VALIDATE_URL)) { flash("$k geçerli URL değil.", 'err'); continue; }
                if ($v !== $row['value']) { q('UPDATE tbh_settings SET `value` = ? WHERE `key` = ?', [$v, $k]); audit('update', 'setting', $k, $row['value'], $v); }
            }
            flash('Ayarlar kaydedildi. Siteye yansıması için Yayınla.');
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
                if (!Integrations::googleConfigured()) { flash('GOOGLE_OAUTH_CLIENT_ID / SECRET .env içinde tanımlı değil.', 'err'); redirect('/admin/entegrasyonlar'); }
                $_SESSION['oauth_state'] = bin2hex(random_bytes(24));
                redirect(Integrations::googleAuthUrl($_SESSION['oauth_state']));
            }
            if ($action === 'save') {
                $errors = Integrations::save($provider, (array)($_POST['f'] ?? []), (int)$u['id']);
                $errors ? flash(implode(' ', $errors), 'err') : flash($providers[$provider]['label'] . ' kaydedildi. Siteye yansıması için Yayınla.');
            } elseif ($action === 'disconnect') {
                Integrations::disconnect($provider);
                flash($providers[$provider]['label'] . ' bağlantısı kesildi. Siteden kalkması için Yayınla.', 'warn');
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
        render('integrations', ['title' => 'Entegrasyonlar', 'providers' => $providers, 'rows' => $rows,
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
        if ($expected === '' || !hash_equals($expected, $state)) { flash('Google dönüşü doğrulanamadı (state). Yeniden deneyin.', 'err'); redirect('/admin/entegrasyonlar'); }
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
                if ($enabled && $ch['role'] === 'failover' && $tpl === '') $errors[] = 'Etkinleştirmek için derin link şablonu gerekli.';
                $secret = trim((string)($_POST['webhook_secret'] ?? ''));
                if ($secret !== '' && (mb_strlen($secret) < 24 || !Secrets::available())) $errors[] = $secret !== '' && !Secrets::available() ? 'APP_KEY tanımlı değil; webhook sırrı saklanamaz.' : 'Webhook sırrı en az 24 karakter olmalı.';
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
                flash('Devre kesici sıfırlandı.');
            } elseif ($action === 'sync') {
                if ($ch['role'] !== 'primary') { flash('Yalnızca birincil kanal senkronlanır.', 'err'); redirect('/admin/kanallar'); }
                for ($off = 0; $off < Channels\Worker::HORIZON_DAYS; $off += Channels\Worker::CHUNK_DAYS) Channels\Worker::enqueue('ari_pull', $code, ['offset' => $off, 'days' => Channels\Worker::CHUNK_DAYS]);
                flash('Senkron kuyruğa alındı; cron worker bir dakika içinde çalıştırır.');
            }
            redirect('/admin/kanallar');
        }
        $channels = Channels\Registry::all();
        $rooms = q('SELECT r.id, t.name FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = "tr" ORDER BY r.sort')->fetchAll();
        $map = [];
        foreach (q('SELECT * FROM tbh_channel_room_map')->fetchAll() as $m) $map[$m['channel_code']][$m['room_id']] = $m['external_code'];
        render('channels', [
            'title' => 'Kanallar', 'channels' => $channels, 'rooms' => $rooms, 'map' => $map,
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
        if ($post && $key) {
            $f = fn($k, $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
            $new = ['title' => $f('title', 120), 'description' => $f('description', 320), 'h1' => $f('h1', 200), 'summary' => $f('summary', 2000), 'status' => in_array($_POST['status'] ?? '', ['draft', 'llm', 'reviewed', 'approved'], true) ? $_POST['status'] : 'draft'];
            $old = q('SELECT title, description, h1, summary, status FROM tbh_page_translations WHERE route_key = ? AND lang = ?', [$key, $lang])->fetch() ?: null;
            q('REPLACE INTO tbh_page_translations (route_key, lang, title, description, h1, summary, status, updated_by) VALUES (?,?,?,?,?,?,?,?)', [$key, $lang, ...array_values($new), $u['id']]);
            if (isset($_POST['slug'])) {
                $slug = trim(preg_replace('#[^a-z0-9/-]+#', '-', mb_strtolower(trim((string)$_POST['slug']))), '-/');
                $oldSlug = q('SELECT slug FROM tbh_route_slugs WHERE route_key = ? AND lang = ?', [$key, $lang])->fetchColumn();
                if ($key !== 'home' && $slug !== '' && $slug !== $oldSlug) {
                    q('REPLACE INTO tbh_route_slugs (route_key, lang, slug) VALUES (?,?,?)', [$key, $lang, $slug]);
                    $prefix = q('SELECT prefix FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn();
                    $mk = fn($s) => '/' . trim(($prefix ? "$prefix/" : '') . $s, '/') . '/';
                    q('INSERT IGNORE INTO tbh_redirects (source, target, code, note) VALUES (?,?,301,?)', [$mk($oldSlug), $mk($slug), 'Slug değişikliği (otomatik)']);
                    flash('Slug değişti; eski URL için 301 otomatik eklendi.');
                }
            }
            audit('update', 'page', "$key:$lang", $old, $new);
            $warn = [];
            if (!meta_len_ok($new['title'], 'title')) $warn[] = 'title uzunluğu aralık dışında';
            if (!meta_len_ok($new['description'], 'description')) $warn[] = 'description uzunluğu aralık dışında';
            flash('Kaydedildi.' . ($warn ? ' Uyarı: ' . implode(', ', $warn) . ' — CI derlemesi bu haliyle başarısız olur.' : ''), $warn ? 'warn' : 'ok');
            redirect("/admin/sayfalar?key=$key&lang=$lang");
        }
        $langs = q('SELECT code, name FROM tbh_languages ORDER BY sort')->fetchAll();
        if ($key) {
            $row = q('SELECT * FROM tbh_page_translations WHERE route_key = ? AND lang = ?', [$key, $lang])->fetch() ?: [];
            $src = q('SELECT * FROM tbh_page_translations WHERE route_key = ? AND lang = "tr"', [$key])->fetch() ?: [];
            $slug = q('SELECT slug FROM tbh_route_slugs WHERE route_key = ? AND lang = ?', [$key, $lang])->fetchColumn();
            render('page_edit', ['title' => "Sayfa: $key", 'key' => $key, 'lang' => $lang, 'row' => $row, 'src' => $src, 'langs' => $langs, 'slug' => $slug]);
        }
        $list = q('SELECT r.route_key, r.template, GROUP_CONCAT(CONCAT(p.lang, ":", p.status) ORDER BY p.lang) langs FROM tbh_routes r LEFT JOIN tbh_page_translations p ON p.route_key = r.route_key GROUP BY r.route_key, r.template, r.sort ORDER BY r.sort')->fetchAll();
        render('pages', ['title' => 'Sayfalar ve SEO', 'list' => $list, 'langs' => $langs, 'issues' => self::metaIssues()]);
    }

    private static function rooms(bool $post): never
    {
        $u = Auth::require('rooms');
        $id = (string)($_GET['id'] ?? $_POST['id'] ?? '');
        $lang = (string)($_GET['lang'] ?? $_POST['lang'] ?? 'tr');
        if ($post && $id) {
            $f = fn($k, $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
            $new = ['name' => $f('name', 120), 'title' => $f('title', 120), 'description' => $f('description', 320), 'summary' => $f('summary', 2000), 'highlight' => $f('highlight', 160), 'view' => $f('view', 80)];
            q('REPLACE INTO tbh_room_translations (room_id, lang, name, title, description, summary, highlight, view) VALUES (?,?,?,?,?,?,?,?)', [$id, $lang, ...array_values($new)]);
            if ($u['role'] !== 'translator' && isset($_POST['size_m2'])) {
                $size = trim((string)($_POST['size_m2'] ?? ''));
                q('UPDATE tbh_rooms SET size_m2 = ?, occupancy_min = ?, occupancy_max = ?, occupancy_extra = ?, hms_code = ?, bed = ?, verified = ? WHERE id = ?', [$size === '' ? null : (float)$size, (int)$_POST['occupancy_min'], (int)$_POST['occupancy_max'], max(0, min(3, (int)($_POST['occupancy_extra'] ?? 0))), mb_substr(trim((string)($_POST['hms_code'] ?? '')), 0, 40) ?: null, in_array($_POST['bed'] ?? '', ['single', 'twin', 'double', 'king', 'double_or_twin'], true) ? $_POST['bed'] : null, (int)!empty($_POST['verified']), $id]);
            }
            audit('update', 'room', "$id:$lang", null, $new);
            flash('Oda kaydedildi.');
            redirect("/admin/odalar?id=$id&lang=$lang");
        }
        $langs = q('SELECT code, name FROM tbh_languages ORDER BY sort')->fetchAll();
        if ($id) {
            render('room_edit', ['title' => "Oda: $id", 'id' => $id, 'lang' => $lang, 'langs' => $langs,
                'room' => q('SELECT * FROM tbh_rooms WHERE id = ?', [$id])->fetch(),
                'row' => q('SELECT * FROM tbh_room_translations WHERE room_id = ? AND lang = ?', [$id, $lang])->fetch() ?: []]);
        }
        render('rooms', ['title' => 'Odalar', 'list' => q('SELECT r.*, t.name, (SELECT COUNT(*) FROM tbh_room_media m WHERE m.room_id = r.id) AS media_count FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = "tr" ORDER BY r.sort')->fetchAll(), 'langs' => $langs]);
    }

    private static function media(bool $post): never
    {
        $u = Auth::require('media');
        if ($post) {
            $id = (string)($_POST['id'] ?? '');
            foreach ((array)($_POST['alt'] ?? []) as $lang => $alt) {
                if ($u['role'] === 'translator' && $lang !== $u['translator_lang']) continue;
                $alt = mb_substr(trim((string)$alt), 0, 250);
                if ($alt === '') continue;
                if (preg_match('/\b(resim|görsel|image|photo of|picture)\b/iu', $alt)) { flash("Alt metinde 'resim/görsel/image' kelimesi kullanmayın ($lang).", 'warn'); }
                q('REPLACE INTO tbh_media_translations (media_id, lang, alt) VALUES (?,?,?)', [$id, $lang, $alt]);
            }
            if (isset($_POST['focus']) && preg_match('/^\d{1,3}% \d{1,3}%$/', (string)$_POST['focus'])) q('UPDATE tbh_media SET focus = ? WHERE id = ?', [$_POST['focus'], $id]);
            audit('update', 'media', $id, null, $_POST['alt'] ?? null);
            flash('Görsel bilgileri kaydedildi.');
            redirect('/admin/medya#m-' . rawurlencode($id));
        }
        $langs = q('SELECT code, name FROM tbh_languages WHERE active = 1 ORDER BY sort')->fetchAll();
        $alts = [];
        foreach (q('SELECT * FROM tbh_media_translations') as $t) $alts[$t['media_id']][$t['lang']] = $t['alt'];
        $usage = [];
        foreach (q('SELECT room_id, media_id FROM tbh_room_media') as $r) $usage[$r['media_id']][] = "oda:{$r['room_id']}";
        render('media', ['title' => 'Medya kütüphanesi', 'items' => q('SELECT * FROM tbh_media ORDER BY folder, id')->fetchAll(), 'alts' => $alts, 'langs' => $langs, 'usage' => $usage,
            'publicBase' => rtrim(env('MEDIA_PREVIEW_BASE', env('SITE_URL', '')), '/')]);
    }

    private static function redirects(bool $post): never
    {
        Auth::require('redirects');
        if ($post) {
            if (!empty($_POST['delete'])) {
                q('UPDATE tbh_redirects SET active = 0 WHERE id = ?', [(int)$_POST['delete']]);
                audit('deactivate', 'redirect', (string)$_POST['delete']);
                flash('Yönlendirme pasifleştirildi.');
            } else {
                $src = '/' . ltrim(trim((string)$_POST['source']), '/');
                $target = trim((string)($_POST['target'] ?? '')) ?: null;
                $code = (int)($_POST['code'] ?? 301);
                if ($err = Redirects::validate($src, $target, $code)) flash($err, 'err');
                else {
                    q('INSERT INTO tbh_redirects (source, target, code, note) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE target = VALUES(target), code = VALUES(code), active = 1', [$src, $target, $code, mb_substr((string)($_POST['note'] ?? ''), 0, 255)]);
                    q('DELETE FROM tbh_not_found_log WHERE path = ?', [$src]);
                    audit('upsert', 'redirect', $src, null, compact('target', 'code'));
                    flash('Yönlendirme kaydedildi (anında aktif; sonraki derlemede .htaccess\'e de yazılır).');
                }
            }
            redirect('/admin/yonlendirmeler');
        }
        render('redirects', ['title' => 'Yönlendirmeler', 'list' => q('SELECT * FROM tbh_redirects ORDER BY active DESC, hits DESC, id DESC')->fetchAll(), 'prefill' => (string)($_GET['source'] ?? '')]);
    }

    private static function notFound(bool $post): never
    {
        Auth::require('notfound');
        if ($post && !empty($_POST['ignore'])) { q('DELETE FROM tbh_not_found_log WHERE path = ?', [$_POST['ignore']]); redirect('/admin/404'); }
        render('notfound', ['title' => '404 kayıtları', 'list' => q('SELECT * FROM tbh_not_found_log ORDER BY hits DESC, last_seen DESC LIMIT 300')->fetchAll()]);
    }

    private static function leads(bool $post): never
    {
        Auth::require('leads');
        if ($post) {
            $id = (int)($_POST['id'] ?? 0);
            if (!empty($_POST['anonymize'])) {
                q("UPDATE tbh_leads SET name = 'Anonim', contact = '-', email = NULL, company = NULL, payload = NULL, notes = NULL, ip_hash = NULL, anonymized_at = NOW() WHERE id = ?", [$id]);
                audit('anonymize', 'lead', (string)$id);
                flash('Talep anonimleştirildi (KVKK).');
            } else {
                $status = in_array($_POST['status'] ?? '', ['new', 'contacted', 'quoted', 'won', 'lost'], true) ? $_POST['status'] : 'new';
                q('UPDATE tbh_leads SET status = ?, notes = ? WHERE id = ?', [$status, mb_substr((string)($_POST['notes'] ?? ''), 0, 5000), $id]);
                audit('update', 'lead', (string)$id, null, ['status' => $status]);
                flash('Talep güncellendi.');
            }
            redirect('/admin/talepler?id=' . $id);
        }
        if (($_GET['export'] ?? '') === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="talepler-' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['id', 'tarih', 'tür', 'alt tür', 'dil', 'ad', 'iletişim', 'e-posta', 'firma', 'giriş', 'çıkış', 'oda', 'partner', 'durum', 'sayfa']);
            foreach (q('SELECT id, created_at, type, subtype, lang, name, contact, email, company, checkin, checkout, room, partner_code, status, page FROM tbh_leads ORDER BY id DESC') as $r) fputcsv($out, array_values($r));
            exit;
        }
        $type = in_array($_GET['type'] ?? '', ['booking_request', 'medical', 'agent', 'contact', 'partner'], true) ? $_GET['type'] : null;
        $list = q('SELECT * FROM tbh_leads' . ($type ? ' WHERE type = ?' : '') . ' ORDER BY id DESC LIMIT 200', $type ? [$type] : [])->fetchAll();
        $selected = isset($_GET['id']) ? q('SELECT * FROM tbh_leads WHERE id = ?', [(int)$_GET['id']])->fetch() : null;
        render('leads', ['title' => 'Talepler', 'list' => $list, 'selected' => $selected, 'type' => $type]);
    }

    private static function ai(bool $post): never
    {
        Auth::require('ai');
        if ($post) {
            q('INSERT INTO tbh_ai_visibility_checks (checked_on, engine, lang, query, mentioned, position, cited_url, note) VALUES (?,?,?,?,?,?,?,?)', [
                $_POST['checked_on'] ?: date('Y-m-d'), mb_substr((string)$_POST['engine'], 0, 40), mb_substr((string)$_POST['lang'], 0, 10), mb_substr((string)$_POST['query'], 0, 250),
                (int)!empty($_POST['mentioned']), ($_POST['position'] ?? '') === '' ? null : (int)$_POST['position'], mb_substr((string)($_POST['cited_url'] ?? ''), 0, 500) ?: null, mb_substr((string)($_POST['note'] ?? ''), 0, 255) ?: null,
            ]);
            flash('Ölçüm kaydedildi.');
            redirect('/admin/ai-gorunurluk');
        }
        $trend = q('SELECT DATE_FORMAT(checked_on, "%Y-%m") m, engine, ROUND(AVG(mentioned)*100) rate, COUNT(*) n FROM tbh_ai_visibility_checks GROUP BY m, engine ORDER BY m DESC, engine')->fetchAll();
        render('ai', ['title' => 'AI görünürlüğü (GEO)', 'list' => q('SELECT * FROM tbh_ai_visibility_checks ORDER BY checked_on DESC, id DESC LIMIT 200')->fetchAll(), 'trend' => $trend,
            'keywords' => q('SELECT * FROM tbh_keywords ORDER BY cluster, lang')->fetchAll()]);
    }

    private static function publish(bool $post): never
    {
        Auth::require('publish');
        if ($post) {
            $r = Publish::trigger((string)($_POST['target'] ?? 'staging'));
            flash($r['message'], $r['ok'] ? 'ok' : 'err');
            redirect('/admin/yayinla');
        }
        render('publish', ['title' => 'Yayınla', 'jobs' => q('SELECT b.*, u.name uname FROM tbh_build_jobs b LEFT JOIN tbh_users u ON u.id = b.triggered_by ORDER BY b.id DESC LIMIT 30')->fetchAll(), 'issues' => self::metaIssues()]);
    }

    private static function auditLog(): never
    {
        Auth::require('settings');
        render('audit', ['title' => 'Denetim izi', 'list' => q('SELECT a.*, u.email FROM tbh_audit_log a LEFT JOIN tbh_users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 300')->fetchAll()]);
    }
}
