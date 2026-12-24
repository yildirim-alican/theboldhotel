<?php
declare(strict_types=1);
namespace TBH;

/** Otel bilgileri, dış bağlantılar ve satış kanalları. */
final class AdminSystem
{
    public static function settings(bool $post): never
    {
        Auth::require('settings');
        if ($post) {
            $input = (array)($_POST['s'] ?? []);
            if (isset($_POST['names'])) $input['alternate_names'] = json_encode(array_values(array_filter(array_map('trim', explode("\n", (string)$_POST['names'])))), JSON_UNESCAPED_UNICODE);
            if (isset($_POST['verify'])) {
                $cur = json_decode((string)q("SELECT `value` FROM tbh_settings WHERE `key` = 'verification'")->fetchColumn(), true) ?: [];
                $input['verification'] = json_encode(array_merge($cur, array_map(fn($x) => trim((string)$x), (array)$_POST['verify'])), JSON_UNESCAPED_UNICODE);
            }
            $errors = [];
            foreach ($input as $k => $v) {
                $row = q('SELECT `value`, `type` FROM tbh_settings WHERE `key` = ?', [$k])->fetch();
                if (!$row || $row['type'] === 'secret') continue;
                $v = trim((string)$v);
                if ($row['type'] === 'json' && json_decode($v) === null && $v !== 'null') { $errors[] = 'Bir alan okunamadı ve kaydedilmedi.'; continue; }
                if ($row['type'] === 'url' && $v !== '' && (!filter_var($v, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $v))) { $errors[] = 'Bağlantı adresi geçersiz; kaydedilmedi.'; continue; }
                if (preg_match('/^\s*(javascript|data|vbscript):/i', $v)) { $errors[] = 'Bağlantı adresi geçersiz; kaydedilmedi.'; continue; }
                if ($v !== $row['value']) { q('UPDATE tbh_settings SET `value` = ? WHERE `key` = ?', [$v, $k]); audit('update', 'setting', $k, $row['value'], $v); }
            }
            $errors ? flash(implode(' ', array_unique($errors)) . ' Diğer alanlar kaydedildi.', 'err') : flash('Ayarlar kaydedildi. Siteye bir sonraki yayında yansır.');
            redirect('/admin/ayarlar');
        }
        $rows = q('SELECT * FROM tbh_settings ORDER BY `group`, `key`')->fetchAll();
        $groups = [];
        foreach ($rows as $r) $groups[$r['group']][] = $r;
        render('settings', ['title' => 'Otel bilgileri', 'groups' => $groups]);
    }

    public static function integrations(bool $post): never
    {
        $u = Auth::require('integrations');
        $providers = Integrations::providers();
        if ($post) {
            $provider = (string)($_POST['provider'] ?? '');
            $action = (string)($_POST['action'] ?? '');
            if ($action === 'mail_test') {
                // Alıcı formdan alınmaz: yalnızca .env içindeki LEAD_NOTIFY_TO adresine gider
                if (!rate_limit('mailtest:u' . $u['id'], 5, 600)) flash('Çok fazla deneme. 10 dakika sonra yeniden deneyin.', 'err');
                else {
                    try {
                        Mailer::notify('[The Bold] E-posta denemesi', "Bu ileti paneldeki deneme düğmesiyle gönderildi.\nTarih: " . date('d.m.Y H:i') . "\nİletişim ve kurumsal form iletileri bu adrese gelecek.");
                        flash('Deneme iletisi gönderildi: ' . env('LEAD_NOTIFY_TO') . '. Gelen kutusuna ve spam klasörüne bakın.');
                    } catch (\Throwable $e) { flash('Deneme iletisi gönderilemedi: ' . $e->getMessage(), 'err'); }
                }
                redirect('/admin/entegrasyonlar');
            }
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
        render('integrations', ['title' => 'Bağlantılar', 'mail' => ['missing' => Mailer::missing(), 'last' => Mailer::lastResult(), 'to' => (string)env('LEAD_NOTIFY_TO', ''), 'from' => Mailer::fromAddress()], 'providers' => $providers, 'rows' => $rows,
            'secretsReady' => Secrets::available(), 'googleReady' => Integrations::googleConfigured(),
            'adsTxt' => Integrations::adsTxtLine(Integrations::config('adsense')['publisher_id'] ?? null)]);
    }

    /** Google dönüşü. Oturum çerezi SameSite=Strict olduğundan, harici yönlendirmeden gelen ilk istekte çerez gönderilmez:
     *  aynı adrese site içi bir yönlendirme (meta refresh) yapılır; ikinci istekte çerez ve state doğrulanır. */
    public static function googleCallback(): never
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

    public static function channels(bool $post): never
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
}
