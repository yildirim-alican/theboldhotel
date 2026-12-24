<?php
declare(strict_types=1);
namespace TBH;

/** Herkese açık runtime uç noktaları: /api/lead, /api/export, /api/health, 404 kaydı. */
final class Api
{
    private const LEAD_TYPES = ['booking_request', 'medical', 'agent', 'contact', 'partner'];
    private const PARTNER_TOPICS = ['medical', 'agency', 'corporate'];

    public static function lead(): never
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'method'], 405);
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $site = env('SITE_URL', 'https://www.theboldhotel.com');
        if ($origin && !in_array($origin, [$site, preg_replace('#//www\.#', '//', $site), env('DEV_ORIGIN', '')], true)) json_out(['error' => 'origin'], 403);
        $ip = client_ip();
        if (!rate_limit('lead:' . client_net(), 5, 600)) json_out(['error' => 'rate_limited'], 429);

        $body = file_get_contents('php://input', false, null, 0, 16385) ?: '[]';
        if (strlen($body) > 16384) json_out(['error' => 'too_large'], 413);
        $in = json_decode($body, true);
        if (!is_array($in)) json_out(['error' => 'invalid'], 400);
        $in = array_filter($in, 'is_scalar');   // dizi ya da nesne gelen alan yok sayılır
        if (!empty($in['website'])) json_out(['ok' => true]); // honeypot: botlara başarı gibi görün
        $str = fn(string $k, int $max = 190) => mb_substr(trim((string)($in[$k] ?? '')), 0, $max);
        $type = $str('type', 30);
        if (!in_array($type, self::LEAD_TYPES, true)) json_out(['error' => 'type'], 422);
        // Rezervasyon yalnızca WhatsApp ile alınır ve sunucuda saklanmaz (aydınlatma metni böyle der)
        if ($type === 'booking_request' && !booking_api()) json_out(['error' => 'not_found'], 404);
        $name = $str('name', 160); $contact = $str('contact', 160); $email = $str('email');
        $errors = [];
        if (mb_strlen($name) < 2) $errors[] = 'name';
        if (!preg_match('/^[+\d][\d\s().-]{6,}$/', $contact)) $errors[] = 'contact';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'email';
        if (empty($in['consent'])) $errors[] = 'consent';
        // İletişim formunda tüm alanlar zorunlu
        if ($type === 'contact') {
            if ($email === '') $errors[] = 'email';
            if (mb_strlen($str('message', 1000)) < 10) $errors[] = 'message';
        }
        if ($type === 'partner') {
            // Kurumsal talep: konu, e-posta ve mesaj zorunlu
            if (!in_array($str('subtype', 30), self::PARTNER_TOPICS, true)) $errors[] = 'subtype';
            if ($email === '') $errors[] = 'email';
            if (mb_strlen($str('message', 1000)) < 10) $errors[] = 'message';
        }
        $date = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $str($k, 10)) ? $str($k, 10) : null;
        $checkin = $date('checkin'); $checkout = $date('checkout');
        if ($checkin && $checkout && $checkout <= $checkin) $errors[] = 'dates';
        if ($type === 'booking_request') {
            if (empty($in['terms'])) $errors[] = 'terms';
            if (!self::validStay($checkin, $checkout, date('Y-m-d', strtotime('-1 day')))) $errors[] = 'dates';   // İstanbul'un gerisindeki saat dilimlerinde 'bugün' bir gün önce olabilir
            if (!q('SELECT 1 FROM tbh_rooms WHERE id = ?', [$str('room', 30)])->fetchColumn()) $errors[] = 'room';
        }
        if ($errors) json_out(['error' => 'validation', 'fields' => array_values(array_unique($errors))], 422);

        // Bilinen alanlar dışındakiler payload'a (whitelist; sağlık verisi alanı yok)
        $extra = array_intersect_key($in, array_flip(['message']));
        $extra = array_map(fn($v) => mb_substr((string)$v, 0, 1000), $extra);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $str('notice_version', 10))) $extra['aydınlatma_metni_sürümü'] = $str('notice_version', 10);   // ispat: hangi metin onaylandı
        if ($type === 'booking_request') $extra['rezervasyon_koşulları'] = 'Kabul edildi';
        // İletişim ve kurumsal iletiler sitede saklanmaz: doğrudan e-postayla gider. Kayıt olmadığı için gönderim beklenir;
        // başarısız olursa ziyaretçi "alındı" yerine hata ve diğer iletişim yollarını görür.
        if ($type !== 'booking_request') {
            try {
                Mailer::contactForm(['type' => $type, 'subtype' => $str('subtype', 30), 'name' => $name, 'contact' => $contact, 'email' => $email, 'company' => $str('company'),
                    'lang' => strtolower($str('lang', 10)) === 'en' ? 'en' : 'tr', 'page' => $str('page', 300), 'message' => $str('message', 1000), 'notice' => $extra['aydınlatma_metni_sürümü'] ?? '']);
            } catch (\Throwable $e) {
                error_log('[tbh] form iletisi gönderilemedi: ' . $e->getMessage());
                json_out(['error' => 'mail'], 502);
            }
            json_out(['ok' => true], 201);
        }
        q('INSERT INTO tbh_leads (type, subtype, lang, name, contact, email, company, checkin, checkout, adults, children, room, partner_code, payload, page, utm, consent_at, ip_hash)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?)', [
            $type, $str('subtype', 30) ?: null, preg_match('/^[a-z]{2}(-[a-z]{2,4})?$/i', $str('lang', 10)) ? strtolower($str('lang', 10)) : 'tr', $name, $contact, $email ?: null, $str('company') ?: null,
            $checkin, $checkout, isset($in['adults']) ? max(0, min(20, (int)$in['adults'])) : null, isset($in['children']) ? max(0, min(20, (int)$in['children'])) : null,
            $str('room', 30) ?: null, $str('promo', 60) ?: ($str('partner_code', 60) ?: null),
            $extra ? json_encode($extra, JSON_UNESCAPED_UNICODE) : null, $str('page', 300), $str('utm', 500),
            hash('sha256', $ip . env('APP_SALT', 'change-me')),
        ]);
        $id = (int)db()->lastInsertId();
        $forHms = HmsReservations::enqueue($id);
        json_then(['ok' => true, 'id' => $id], 201, function () use ($id, $forHms) {
            Mailer::notifyLead($id);
            if ($forHms) HmsReservations::send($id);
        });
    }

    /** Rezervasyon talebinin tarihleri: gerçek günler, bugünden önce değil, en çok 60 gece. */
    public static function validStay(?string $checkin, ?string $checkout, string $today): bool
    {
        foreach ([$checkin, $checkout] as $d) {
            if ($d === null || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return false;
        }
        return $checkin >= $today && $checkout > $checkin && (strtotime($checkout) - strtotime($checkin)) <= 60 * 86400;
    }

    /** GET /api/availability?checkin=YYYY-MM-DD&checkout=…&adults=2&children=0&lang=tr&room=jacuzzi&promo=… */
    public static function availability(): never
    {
        header('Access-Control-Allow-Origin: ' . env('SITE_URL', 'https://www.theboldhotel.com'));
        if (!rate_limit('avail:' . client_net(), 40, 300)) json_out(['error' => 'rate_limited'], 429);
        $d = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET[$k] ?? '')) ? $_GET[$k] : null;
        $ci = $d('checkin'); $co = $d('checkout');
        $today = date('Y-m-d');
        if (!$ci || !$co || $ci < $today || $co <= $ci || (strtotime($co) - strtotime($ci)) / 86400 > 60) json_out(['error' => 'dates'], 422);
        $adults = max(1, min(6, (int)($_GET['adults'] ?? 2)));
        $children = max(0, min(4, (int)($_GET['children'] ?? 0)));
        $lang = (string)($_GET['lang'] ?? 'tr');
        if (!preg_match('/^[a-z-]{2,10}$/', $lang)) $lang = 'tr';
        $promo = mb_substr(trim((string)($_GET['promo'] ?? '')), 0, 60) ?: null;
        $room = (string)($_GET['room'] ?? '');
        if (!preg_match('/^[a-z0-9_-]{1,30}$/', $room)) $room = null;
        header('Cache-Control: private, max-age=60');
        // Kısa sunucu önbelleği: aynı tarih/kişi sorgusu 60 sn içinde HMS'e tekrar gitmez (hızlı rezervasyon çubuğu anlık sorgular).
        $key = storage_path('cache') . '/avail-' . md5(implode('|', [$ci, $co, $adults, $children, $lang, (string)$promo, (string)$room]));
        if (is_file($key) && time() - filemtime($key) < 60 && ($hit = file_get_contents($key)) !== false) {
            header('X-Availability-Cache: hit');
            json_out(json_decode($hit, true));
        }
        $res = \TBH\Availability\Service::search($ci, $co, $adults, $children, $lang, $promo, $room);
        if (($res['mode'] ?? '') === 'live') @file_put_contents($key, json_encode($res, JSON_UNESCAPED_UNICODE), LOCK_EX);
        json_out($res);
    }

    /** CI içerik dışa aktarımı: Bearer token + (opsiyonel) IP kısıtı. */
    public static function export(): never
    {
        self::requireToken('EXPORT_TOKEN');
        $what = $_GET['what'] ?? 'site';
        if ($what === 'upload') {
            $file = Uploads::path((string)($_GET['id'] ?? ''));
            if (!$file) json_out(['error' => 'not_found'], 404);
            header('Content-Type: image/jpeg');
            header('Content-Length: ' . filesize($file));
            readfile($file);
            exit;
        }
        json_out(match ($what) {
            'media' => SiteRepository::exportMedia(),
            'redirects' => Redirects::all(),
            'posts' => SiteRepository::exportPosts(),
            'posts-en' => SiteRepository::exportPosts('en'),
            default => SiteRepository::export(),
        });
    }

    /**
     * GET /api/go?room=&checkin=&checkout=&adults=&children=&lang=&channel=
     * HMS arızasında misafiri yedek kanalın (Booking.com, Expedia …) otel sayfasına, tarihler dolu olarak yönlendirir.
     * Hedef adres yalnızca panelde tanımlı şablondan sunucuda üretilir (açık yönlendirme yok); yönlendirme kaydı tutulur.
     */
    public static function go(): never
    {
        if (!rate_limit('go:' . client_net(), 60, 300)) json_out(['error' => 'rate_limited'], 429);
        $d = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET[$k] ?? '')) ? $_GET[$k] : null;
        $ci = $d('checkin'); $co = $d('checkout');
        $room = (string)($_GET['room'] ?? ''); $channel = (string)($_GET['channel'] ?? ''); $lang = (string)($_GET['lang'] ?? 'tr');
        if (!$ci || !$co || $ci < date('Y-m-d') || $co <= $ci || !preg_match('/^[a-z0-9_-]{1,30}$/', $room) || !preg_match('/^[a-z0-9_]{1,30}$/', $channel)) json_out(['error' => 'params'], 422);
        if (!preg_match('/^[a-z-]{2,10}$/', $lang)) $lang = 'tr';
        $adults = max(1, min(6, (int)($_GET['adults'] ?? 2))); $children = max(0, min(4, (int)($_GET['children'] ?? 0)));
        if (!q('SELECT 1 FROM tbh_rooms WHERE id = ?', [$room])->fetchColumn()) json_out(['error' => 'room'], 404);
        $t = \TBH\Channels\Registry::failoverTarget($room, $ci, $co, $adults, $children, $lang, $channel);
        if (!$t) json_out(['error' => 'channel_unavailable'], 404);
        $idem = sha1(implode('|', [$room, $ci, $co, $adults, $children, $channel, date('Y-m-d H'), client_ip()]));
        q('INSERT IGNORE INTO tbh_route_log (idem_key, channel_code, room_id, checkin, checkout, adults, children, mode) VALUES (?,?,?,?,?,?,?,?)',
            [$idem, $channel, $room, $ci, $co, $adults, $children, 'failover']);
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header('Location: ' . $t['url'], true, 302);
        exit;
    }

    /** POST /api/channel-webhook?channel=<kod> — imzalı ARI güncellemeleri (bkz. Channels\Webhook). */
    public static function channelWebhook(): never
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'method'], 405);
        $channel = (string)($_GET['channel'] ?? '');
        if (!preg_match('/^[a-z0-9_]{1,30}$/', $channel)) json_out(['error' => 'channel'], 422);
        if (!rate_limit('wh:' . $channel . ':' . client_ip(), 120, 60)) json_out(['error' => 'rate_limited'], 429);
        $body = file_get_contents('php://input', false, null, 0, 1048577) ?: '';
        if (strlen($body) > 1048576) json_out(['error' => 'too_large'], 413);
        [$code, $out] = \TBH\Channels\Webhook::handle($channel, $body, (string)($_SERVER['HTTP_X_SIGNATURE'] ?? ''));
        json_out($out, $code);
    }

    /** POST /api/hms-webhook — HMS'de verilen kabul/ret kararı (bkz. HmsReservations). */
    public static function hmsWebhook(): never
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'method'], 405);
        if (!rate_limit('hms:' . client_ip(), 120, 60)) json_out(['error' => 'rate_limited'], 429);
        $body = file_get_contents('php://input', false, null, 0, 16385) ?: '';
        if (strlen($body) > 16384) json_out(['error' => 'too_large'], 413);
        [$code, $out] = HmsReservations::handle($body, (string)($_SERVER['HTTP_X_SIGNATURE'] ?? ''));
        json_out($out, $code);
    }

    public static function health(): never
    {
        try { q('SELECT 1'); $dbOk = true; } catch (\Throwable) { $dbOk = false; }
        json_out(['ok' => $dbOk, 'time' => date('c')], $dbOk ? 200 : 503);   // sürüm bilgisi sızdırılmaz
    }

    /** Apache ErrorDocument 404 → buraya. Önce DB'deki redirect'ler, sonra kayıt + statik 404 sayfası. */
    public static function notFound(): never
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($hit = Redirects::match($path)) {
            if ($hit['code'] == 410) self::staticPage('410', 410);
            header('Location: ' . $hit['target'], true, (int)$hit['code']);
            exit;
        }
        // Öneksiz eski Türkçe adres (/odalar/, /the-bold-hotel/…/): sayfa /tr/ altındaysa oraya gider
        if (preg_match('#^/[a-z0-9/_-]+$#i', $path) && is_file(public_dir() . '/tr/' . trim($path, '/') . '/index.html')) {
            header('Location: /tr/' . trim($path, '/') . '/', true, 301);
            exit;
        }
        if (!preg_match('#^/(cgi-bin|vendor|phpmyadmin|\.)|\.(map|ico|php|env|sql|bak|zip|aspx?)$#i', $path) && mb_strlen($path) < 500 && rate_limit('404:' . client_net(), 60, 300)) {
            q('INSERT INTO tbh_not_found_log (path, referrer, user_agent) VALUES (?,?,?) ON DUPLICATE KEY UPDATE hits = hits + 1, last_seen = NOW(), referrer = VALUES(referrer)',
                [$path, mb_substr($_SERVER['HTTP_REFERER'] ?? '', 0, 500) ?: null, mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
        }
        self::staticPage('404', 404);
    }

    public static function staticPage(string $name, int $code): never
    {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        // Yan yana kurulumda kök başka sitenindir; sayfa _app klasöründedir
        $f = public_dir() . (env('SHARED_ROOT') === '1' ? "/_app/$name.html" : "/$name.html");
        echo is_file($f) ? file_get_contents($f) : "<!doctype html><title>$name</title><h1>$name</h1><a href=\"/\">The Bold Hotel Şişli</a>";
        exit;
    }

    private static function requireToken(string $envKey): void
    {
        $expected = env($envKey);
        $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($hdr === '' && function_exists('getallheaders')) $hdr = array_change_key_case(getallheaders())['authorization'] ?? '';
        $got = preg_replace('/^Bearer\s+/i', '', $hdr);
        if (!$expected || strlen($expected) < 32 || !hash_equals($expected, $got)) json_out(['error' => 'unauthorized'], 401);
        $allow = array_filter(array_map('trim', explode(',', env('EXPORT_IP_ALLOWLIST', ''))));
        if ($allow && !in_array(client_ip(), $allow, true)) json_out(['error' => 'forbidden'], 403);
    }
}
