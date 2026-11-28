<?php
declare(strict_types=1);
namespace TBH\Channels;

/** Kanal kayıtları, sağlık (devre kesici) kalıcılığı, oda eşleme ve derin link üretimi. */
final class Registry
{
    public const PLACEHOLDERS = ['checkin', 'checkout', 'adults', 'children', 'room', 'lang'];

    public static function all(): array { return q('SELECT * FROM tbh_channels ORDER BY priority, code')->fetchAll(); }

    public static function get(string $code): ?array
    {
        return q('SELECT * FROM tbh_channels WHERE code = ?', [$code])->fetch() ?: null;
    }

    public static function primary(): ?array
    {
        return q("SELECT * FROM tbh_channels WHERE role = 'primary' AND enabled = 1 ORDER BY priority LIMIT 1")->fetch() ?: null;
    }

    public static function failovers(): array
    {
        return q("SELECT * FROM tbh_channels WHERE role = 'failover' AND enabled = 1 AND manual_down = 0 ORDER BY priority, code")->fetchAll();
    }

    public static function breaker(array $ch): array
    {
        return ['state' => $ch['breaker_state'], 'failures' => (int)$ch['breaker_failures'],
            'opened_at' => $ch['breaker_opened_at'] ? strtotime($ch['breaker_opened_at']) : null];
    }

    private static function saveBreaker(string $code, array $s): void
    {
        q('UPDATE tbh_channels SET breaker_state = ?, breaker_failures = ?, breaker_opened_at = ? WHERE code = ?',
            [$s['state'], $s['failures'], $s['opened_at'] ? date('Y-m-d H:i:s', (int)$s['opened_at']) : null, $code]);
    }

    /** Kanal şu an çağrılabilir mi? (elle "arızalı" işareti ve devre kesici). half_open geçişi burada kalıcılaşır. */
    public static function isUp(string $code, ?int $now = null): bool
    {
        $ch = self::get($code);
        if (!$ch || !$ch['enabled'] || $ch['manual_down']) return false;
        [$ok, $s] = CircuitBreaker::allow(self::breaker($ch), $now ?? time());
        if ($s['state'] !== $ch['breaker_state']) self::saveBreaker($code, $s);
        return $ok;
    }

    public static function recordSuccess(string $code): void
    {
        $ch = self::get($code); if (!$ch) return;
        self::saveBreaker($code, CircuitBreaker::success(self::breaker($ch)));
        q('UPDATE tbh_channels SET last_ok_at = NOW(), last_error = NULL WHERE code = ?', [$code]);
    }

    public static function recordFailure(string $code, string $error, ?int $now = null): void
    {
        $ch = self::get($code); if (!$ch) return;
        self::saveBreaker($code, CircuitBreaker::failure(self::breaker($ch), $now ?? time()));
        q('UPDATE tbh_channels SET last_error = ? WHERE code = ?', [mb_substr($error, 0, 250), $code]);
    }

    public static function resetBreaker(string $code): void { self::saveBreaker($code, CircuitBreaker::fresh()); }

    public static function externalCode(string $channel, string $roomId): ?string
    {
        $v = q('SELECT external_code FROM tbh_channel_room_map WHERE channel_code = ? AND room_id = ?', [$channel, $roomId])->fetchColumn();
        return $v === false ? null : (string)$v;
    }

    public static function roomByExternal(string $channel, string $external): ?string
    {
        $v = q('SELECT room_id FROM tbh_channel_room_map WHERE channel_code = ? AND external_code = ?', [$channel, $external])->fetchColumn();
        return $v === false ? null : (string)$v;
    }

    /** Şablon geçerli mi? Yalnızca https ve bilinen yer tutucular. @return string[] hatalar */
    public static function validateTemplate(string $tpl): array
    {
        if ($tpl === '') return [];
        $err = [];
        if (!preg_match('~^https://[^\s{}/]+~', $tpl)) $err[] = 'Derin link https:// ile başlamalı.';
        preg_match_all('/\{([a-z_]+)\}/', $tpl, $m);
        foreach (array_unique($m[1]) as $p) if (!in_array($p, self::PLACEHOLDERS, true)) $err[] = 'Bilinmeyen yer tutucu {' . $p . '}.';
        if (preg_match('/[\s"\'<>]/', $tpl)) $err[] = 'Derin linkte boşluk veya tırnak olamaz.';
        return $err;
    }

    /** Saf: şablondaki yer tutucuları URL-kodlayarak doldurur; geçersiz şablonda null. */
    public static function buildLink(string $tpl, array $vars): ?string
    {
        if ($tpl === '' || self::validateTemplate($tpl)) return null;
        return preg_replace_callback('/\{([a-z_]+)\}/', fn($m) => rawurlencode((string)($vars[$m[1]] ?? '')), $tpl);
    }

    /** İlk uygun yedek kanalın hedefi. @return ?array{channel:string,label:string,url:string} */
    public static function failoverTarget(string $roomId, string $checkin, string $checkout, int $adults, int $children, string $lang, ?string $onlyChannel = null): ?array
    {
        foreach (self::failovers() as $ch) {
            if ($onlyChannel !== null && $ch['code'] !== $onlyChannel) continue;
            if (!$ch['deeplink_template'] || !self::isUp($ch['code'])) continue;
            $url = self::buildLink($ch['deeplink_template'], ['checkin' => $checkin, 'checkout' => $checkout, 'adults' => $adults,
                'children' => $children, 'room' => self::externalCode($ch['code'], $roomId) ?? '', 'lang' => $lang]);
            if ($url) return ['channel' => $ch['code'], 'label' => $ch['label'], 'url' => $url];
        }
        return null;
    }
}
