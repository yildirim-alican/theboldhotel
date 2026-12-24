<?php
declare(strict_types=1);
namespace TBH;

/**
 * E-posta altyapısı (Composer yok). İletişim ve kurumsal form iletileri LEAD_NOTIFY_TO adresine gider.
 * Bu iletiler sitede saklanmaz; tek kopya e-postadır. Rezervasyon e-postayla gönderilmez, misafirin WhatsApp mesajıyla gelir.
 *
 * MAIL_TRANSPORT:
 *   smtp : SMTP sunucusuna doğrudan bağlanır (önerilen; info@theboldhotel.com posta kutusuyla kimlik doğrulama)
 *   mail : PHP mail() (hosting MTA'sı)
 *   log  : gönderilmez, storage/mail.log dosyasına yazılır (geliştirme)
 * Form gönderimi başarısız olursa ziyaretçiye hata gösterilir; hata nedeni panelde Bağlantılar ekranında görünür.
 */
final class Mailer
{
    private const LABELS = ['booking_request' => 'Rezervasyon talebi', 'medical' => 'Sağlık turizmi mesajı', 'agent' => 'Acenta mesajı', 'contact' => 'İletişim mesajı', 'partner' => 'Kurumsal mesaj'];
    private const TOPICS = ['medical' => 'Sağlık turizmi', 'agency' => 'Acenta ve tur operatörü', 'corporate' => 'Kurumsal anlaşma'];

    /** İletişim ve kurumsal formun e-postası: [konu, gövde]. */
    public static function contactBody(array $f): array
    {
        $topic = $f['type'] === 'partner' && isset(self::TOPICS[$f['subtype'] ?? '']) ? self::TOPICS[$f['subtype']] : (self::LABELS[$f['type']] ?? 'Form iletisi');
        $lines = [];
        foreach (['name' => 'Ad Soyad', 'contact' => 'Telefon', 'email' => 'E-posta', 'company' => 'Firma'] as $k => $label) if (($f[$k] ?? '') !== '') $lines[] = "$label: " . self::clean($f[$k]);
        $lines[] = "Konu: $topic";
        array_push($lines, '', 'Mesaj:', $f['message'] ?? '', '', '--', 'Sayfa: ' . rtrim((string)env('SITE_URL', ''), '/') . self::clean($f['page'] ?? ''), 'Dil: ' . (($f['lang'] ?? 'tr') === 'en' ? 'İngilizce' : 'Türkçe'),
            'Tarih: ' . date('d.m.Y H:i'), 'Gizlilik ve KVKK metni okundu' . (($f['notice'] ?? '') !== '' ? " (sürüm {$f['notice']})" : ''));
        return ['[The Bold] ' . $topic . ' – ' . $f['name'], implode("\n", $lines)];
    }

    /** Form iletisini doğrudan LEAD_NOTIFY_TO adresine gönderir; hiçbir yere kaydetmez. Başarısızlıkta istisna fırlatır. */
    public static function contactForm(array $f): void
    {
        [$subject, $body] = self::contactBody($f);
        self::notify($subject, $body, ($f['email'] ?? '') ?: null);
    }

    /** Gönderim ayarı eksikse nedeni, tamamsa null. */
    public static function missing(): ?string
    {
        if (!self::recipients((string)env('LEAD_NOTIFY_TO', ''))) return 'Alıcı adresi (LEAD_NOTIFY_TO) boş ya da geçersiz.';
        $transport = env('MAIL_TRANSPORT', 'mail');
        if ($transport === 'log') return 'Gönderim kapalı (MAIL_TRANSPORT=log).';
        if ($transport !== 'smtp') return null;
        if (!env('SMTP_HOST')) return 'SMTP sunucusu (SMTP_HOST) boş.';
        return env('SMTP_USER') && !env('SMTP_PASS') ? 'SMTP parolası (SMTP_PASS) boş.' : null;
    }

    /** Son gönderimin sonucu: ['ok' => bool, 'at' => zaman, 'error' => ?string]; hiç gönderim yoksa null. */
    public static function lastResult(): ?array
    {
        $r = json_decode((string)@file_get_contents(storage_path('cache') . '/mail-son.json'), true);
        return is_array($r) && isset($r['ok'], $r['at']) ? $r : null;
    }

    /** Alıcılara (LEAD_NOTIFY_TO) gönderir ve sonucu panel için saklar; hata istisna olarak iletilir. */
    public static function notify(string $subject, string $body, ?string $replyTo = null): void
    {
        $save = fn(bool $ok, ?string $error) => @file_put_contents(storage_path('cache') . '/mail-son.json', json_encode(['ok' => $ok, 'at' => time(), 'error' => $error], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
        try { self::send((string)env('LEAD_NOTIFY_TO', ''), $subject, $body, $replyTo); }
        catch (\Throwable $e) { $save(false, mb_substr($e->getMessage(), 0, 250)); throw $e; }
        $save(true, null);
    }

    /** Rezervasyon bildirimi: yalnızca dış rezervasyon bağlantısı (BOOKING_API=1) açıkken kayıt oluşur ve bildirilir. */
    public static function notifyLead(int $id): void
    {
        try {
            $l = q('SELECT * FROM tbh_leads WHERE id = ?', [$id])->fetch();
            if (!$l || !booking_api()) return;
            $subject = '[The Bold] ' . (self::LABELS[$l['type']] ?? $l['type']) . ' #' . $id . ' – ' . $l['name'];
            $lines = [];
            foreach (['name' => 'Ad', 'contact' => 'Telefon', 'email' => 'E-posta', 'company' => 'Firma', 'checkin' => 'Giriş', 'checkout' => 'Çıkış', 'adults' => 'Yetişkin', 'children' => 'Çocuk', 'room' => 'Oda', 'partner_code' => 'Partner kodu', 'lang' => 'Dil', 'page' => 'Sayfa'] as $k => $label) {
                if ($l[$k] !== null && $l[$k] !== '') $lines[] = "$label: " . ($k === 'room' ? (Leads::roomNames()[$l[$k]] ?? $l[$k]) : $l[$k]);
            }
            foreach (json_decode($l['payload'] ?? '{}', true) ?: [] as $k => $v) $lines[] = ($k === 'message' ? 'Mesaj' : $k) . ': ' . $v;
            $lines[] = '';
            $lines[] = 'Panel: ' . rtrim(env('SITE_URL', ''), '/') . '/admin/talepler?id=' . $id;
            self::notify($subject, implode("\n", $lines), $l['email'] ?: null);
        } catch (\Throwable $e) {
            error_log('[tbh] e-posta bildirimi gönderilemedi: ' . $e->getMessage());
        }
    }

    /** Tek e-posta gönderir. Başarısızlıkta istisna fırlatır (bin/test-mail.php görebilsin diye). */
    public static function send(string $to, string $subject, string $body, ?string $replyTo = null): void
    {
        $rcpts = self::recipients($to);
        if (!$rcpts) throw new \RuntimeException('Geçerli alıcı yok (LEAD_NOTIFY_TO).');
        $from = self::fromAddress();
        $transport = env('MAIL_TRANSPORT', 'mail');
        $msg = self::build($from, env('MAIL_FROM_NAME', 'The Bold Hotel') ?? 'The Bold Hotel', $rcpts, $subject, $body, $replyTo);
        if ($transport === 'log') {
            @file_put_contents(TBH_ROOT . '/storage/mail.log', date('c') . ' TO:' . implode(',', $rcpts) . "\n" . $msg . "\n---\n", FILE_APPEND);
            return;
        }
        if ($transport === 'smtp') {
            self::smtp($from, $rcpts, $msg, [
                'host' => (string)env('SMTP_HOST', ''), 'secure' => strtolower((string)env('SMTP_SECURE', 'tls')), 'port' => (int)env('SMTP_PORT', '0'),
                'user' => (string)env('SMTP_USER', ''), 'pass' => (string)env('SMTP_PASS', ''), 'timeout' => (int)env('SMTP_TIMEOUT', '12'),
                'ehlo' => parse_url((string)env('SITE_URL', ''), PHP_URL_HOST) ?: 'localhost',
            ]);
            return;
        }
        // mail(): başlıklar ve gövde ayrı verilir
        [$headers, $content] = explode("\r\n\r\n", $msg, 2);
        $headers = preg_replace('/^(To|Subject): .*\r\n/m', '', $headers . "\r\n");
        if (!@mail(implode(',', $rcpts), self::encodeHeader($subject), $content, rtrim($headers), '-f' . $from)) throw new \RuntimeException('mail() başarısız.');
    }

    public static function fromAddress(): string
    {
        $from = trim((string)env('MAIL_FROM', 'info@theboldhotel.com'));
        return filter_var($from, FILTER_VALIDATE_EMAIL) ? $from : 'info@theboldhotel.com';
    }

    /** @return string[] virgülle ayrılmış, doğrulanmış adresler */
    public static function recipients(string $list): array
    {
        $out = [];
        foreach (explode(',', $list) as $a) { $a = trim($a); if ($a !== '' && filter_var($a, FILTER_VALIDATE_EMAIL)) $out[] = $a; }
        return $out;
    }

    /** Başlık değerinden satır sonlarını temizler (başlık enjeksiyonunu önler). */
    public static function clean(string $v): string { return trim(preg_replace('/[\r\n]+/', ' ', $v) ?? ''); }

    public static function encodeHeader(string $v): string
    {
        $v = self::clean($v);
        return preg_match('/^[\x20-\x7E]*$/', $v) ? $v : '=?UTF-8?B?' . base64_encode($v) . '?=';
    }

    /** CRLF'li, MIME biçimli tam ileti (başlıklar + base64 gövde). */
    public static function build(string $from, string $fromName, array $to, string $subject, string $body, ?string $replyTo = null): string
    {
        $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
        $h = [
            'Date: ' . date('r'),
            'From: ' . self::encodeHeader($fromName) . ' <' . self::clean($from) . '>',
            'To: ' . implode(', ', array_map([self::class, 'clean'], $to)),
            'Subject: ' . self::encodeHeader($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            'Auto-Submitted: auto-generated',
        ];
        $rt = $replyTo ? self::clean($replyTo) : '';
        if ($rt !== '' && filter_var($rt, FILTER_VALIDATE_EMAIL)) $h[] = 'Reply-To: ' . $rt;
        return implode("\r\n", $h) . "\r\n\r\n" . chunk_split(base64_encode(str_replace("\r\n", "\n", $body)), 76, "\r\n");
    }

    /** SMTP DATA aşaması için satır başındaki noktaları ikiler. */
    public static function dotStuff(string $msg): string { return preg_replace('/^\./m', '..', $msg) ?? $msg; }

    /**
     * SMTP gönderimi. $cfg: host, secure (ssl 465 | tls 587 STARTTLS | none), port (0 = varsayılan), user, pass, timeout, ehlo.
     */
    public static function smtp(string $from, array $rcpts, string $msg, array $cfg): void
    {
        $host = (string)($cfg['host'] ?? '');
        if ($host === '') throw new \RuntimeException('SMTP_HOST tanımlı değil.');
        $secure = (string)($cfg['secure'] ?? 'tls');
        $port = (int)($cfg['port'] ?? 0) ?: ($secure === 'ssl' ? 465 : ($secure === 'none' ? 25 : 587));
        $timeout = (int)($cfg['timeout'] ?? 12);
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
        $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) throw new \RuntimeException("SMTP bağlantısı kurulamadı: $errstr ($errno)");
        stream_set_timeout($fp, $timeout);
        $read = function () use ($fp): array {
            $text = ''; $code = 0;
            while (($line = fgets($fp, 1024)) !== false) {
                $text .= $line;
                $code = (int)substr($line, 0, 3);
                if (strlen($line) < 4 || $line[3] === ' ') break;
            }
            return [$code, $text];
        };
        $cmd = function (string $c, array $ok) use ($fp, $read): string {
            fwrite($fp, $c . "\r\n");
            [$code, $text] = $read();
            if (!in_array($code, $ok, true)) throw new \RuntimeException('SMTP yanıtı beklenmedik (' . trim(explode(' ', $c)[0]) . '): ' . trim($text));
            return $text;
        };
        try {
            [$code, $text] = $read();
            if ($code !== 220) throw new \RuntimeException('SMTP karşılama hatası: ' . trim($text));
            $ehlo = (string)($cfg['ehlo'] ?? 'localhost');
            $cmd('EHLO ' . $ehlo, [250]);
            if ($secure === 'tls') {
                $cmd('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new \RuntimeException('STARTTLS başarısız.');
                $cmd('EHLO ' . $ehlo, [250]);
            }
            $user = (string)($cfg['user'] ?? '');
            if ($user !== '') {
                $cmd('AUTH LOGIN', [334]);
                $cmd(base64_encode($user), [334]);
                $cmd(base64_encode((string)($cfg['pass'] ?? '')), [235]);
            }
            $cmd('MAIL FROM:<' . $from . '>', [250]);
            foreach ($rcpts as $r) $cmd('RCPT TO:<' . $r . '>', [250, 251]);
            $cmd('DATA', [354]);
            fwrite($fp, self::dotStuff($msg) . "\r\n.\r\n");
            [$code, $text] = $read();
            if ($code !== 250) throw new \RuntimeException('SMTP iletiyi kabul etmedi: ' . trim($text));
            @fwrite($fp, "QUIT\r\n");
        } finally {
            fclose($fp);
        }
    }
}
