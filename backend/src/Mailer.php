<?php
declare(strict_types=1);
namespace TBH;

/**
 * Talep bildirimi. Varsayılan: PHP mail() (hosting MTA'sı; SPF/DKIM hosting panelinden).
 * SMTP gerekiyorsa MAIL_TRANSPORT=log ile geliştirmede dosyaya yazılır.
 */
final class Mailer
{
    public static function notifyLead(int $id): void
    {
        $to = env('LEAD_NOTIFY_TO');
        if (!$to) return;
        $l = q('SELECT * FROM tbh_leads WHERE id = ?', [$id])->fetch();
        if (!$l) return;
        $labels = ['booking_request' => 'Rezervasyon talebi', 'medical' => 'Sağlık turizmi talebi', 'agent' => 'Acenta/B2B talebi', 'contact' => 'İletişim mesajı', 'partner' => 'Kurumsal talep'];
        $topics = ['medical' => 'Sağlık turizmi', 'agency' => 'Acenta ve tur operatörü', 'corporate' => 'Kurumsal anlaşma'];
        $subject = '[The Bold] ' . ($labels[$l['type']] ?? $l['type']) . ($l['type'] === 'partner' && isset($topics[$l['subtype']]) ? ' (' . $topics[$l['subtype']] . ')' : '') . ' #' . $id . ' – ' . $l['name'];
        $lines = [];
        foreach (['name' => 'Ad', 'contact' => 'Telefon', 'email' => 'E-posta', 'company' => 'Firma', 'checkin' => 'Giriş', 'checkout' => 'Çıkış', 'adults' => 'Yetişkin', 'children' => 'Çocuk', 'room' => 'Oda', 'partner_code' => 'Partner kodu', 'lang' => 'Dil', 'page' => 'Sayfa'] as $k => $label) {
            if ($l[$k] !== null && $l[$k] !== '') $lines[] = "$label: {$l[$k]}";
        }
        foreach (json_decode($l['payload'] ?? '{}', true) ?: [] as $k => $v) $lines[] = "$k: $v";
        $lines[] = '';
        $lines[] = 'Panel: ' . rtrim(env('SITE_URL', ''), '/') . '/admin/talepler?id=' . $id;
        $body = implode("\n", $lines);
        $from = env('MAIL_FROM', 'noreply@theboldhotel.com');
        if (env('MAIL_TRANSPORT') === 'log') {
            @file_put_contents(TBH_ROOT . '/storage/mail.log', date('c') . " TO:$to\nSUBJECT:$subject\n$body\n---\n", FILE_APPEND);
            return;
        }
        $headers = "From: The Bold Hotel <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\n" . ($l['email'] ? "Reply-To: {$l['email']}\r\n" : '');
        @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }
}
