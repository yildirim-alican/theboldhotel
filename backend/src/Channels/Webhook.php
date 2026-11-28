<?php
declare(strict_types=1);
namespace TBH\Channels;

use TBH\Secrets;

/**
 * Kanal / channel manager → site webhook'u: ARI güncellemelerini önbelleğe yazar.
 * Genel biçim (satıcıya özel biçim, ileride bir dönüştürücü adaptörle bu biçime çevrilir):
 *   POST /api/channel-webhook?channel=<kod>      Başlık: X-Signature: hex(HMAC-SHA256(gövde, webhook sırrı))
 *   {"event_id":"…","ts":1760000000,"type":"ari.update","items":[{"room":"<kanal oda kodu>","day":"YYYY-MM-DD","available":2,"rate":3200.00,"currency":"TRY"}]}
 */
final class Webhook
{
    public const MAX_ITEMS = 500;
    public const MAX_SKEW = 900;

    public static function verify(string $secret, string $body, string $header): bool
    {
        if ($secret === '' || $header === '') return false;
        $sig = strtolower(preg_replace('/^sha256=/i', '', trim($header)));
        return hash_equals(hash_hmac('sha256', $body, $secret), $sig);
    }

    /** Saf doğrulama. @return array{0: array[], 1: string[]} [geçerli kalemler, hatalar] */
    public static function parse(array $payload, int $now): array
    {
        $err = [];
        if (!is_string($payload['event_id'] ?? null) || !preg_match('/^[\w.:-]{1,80}$/', $payload['event_id'])) $err[] = 'event_id geçersiz.';
        if (($payload['type'] ?? '') !== 'ari.update') $err[] = 'Desteklenmeyen olay türü.';
        if (isset($payload['ts']) && abs($now - (int)$payload['ts']) > self::MAX_SKEW) $err[] = 'Zaman damgası pencere dışında (tekrar oynatma koruması).';
        $items = $payload['items'] ?? null;
        if (!is_array($items) || !$items || count($items) > self::MAX_ITEMS) $err[] = 'items 1–' . self::MAX_ITEMS . ' kalem olmalı.';
        if ($err) return [[], $err];
        $ok = [];
        foreach ($items as $i => $it) {
            $room = (string)($it['room'] ?? ''); $day = (string)($it['day'] ?? '');
            $av = $it['available'] ?? null; $rate = $it['rate'] ?? null; $cur = $it['currency'] ?? null;
            if ($room === '' || strlen($room) > 80 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || !strtotime($day)
                || !is_int($av) || $av < 0 || $av > 999 || ($rate !== null && (!is_numeric($rate) || $rate < 0))
                || ($cur !== null && !preg_match('/^[A-Z]{3}$/', (string)$cur))) { $err[] = "Kalem $i geçersiz."; continue; }
            $ok[] = ['room' => $room, 'day' => $day, 'available' => $av, 'rate' => $rate === null ? null : (float)$rate, 'currency' => $cur];
        }
        return [$ok, $err];
    }

    /** @return array{0:int,1:array} [HTTP durumu, gövde] */
    public static function handle(string $channel, string $body, string $signature, ?int $now = null): array
    {
        $now ??= time();
        $ch = Registry::get($channel);
        if (!$ch || !$ch['enabled']) return [404, ['error' => 'unknown_channel']];
        if (!$ch['webhook_secret_enc']) return [503, ['error' => 'webhook_secret_not_configured']];
        try { $secret = (string)(Secrets::decrypt($ch['webhook_secret_enc'])['secret'] ?? ''); }
        catch (\Throwable) { return [503, ['error' => 'webhook_secret_unreadable']]; }
        if (!self::verify($secret, $body, $signature)) return [401, ['error' => 'bad_signature']];
        $payload = json_decode($body, true);
        if (!is_array($payload)) return [400, ['error' => 'bad_json']];
        [$items, $errors] = self::parse($payload, $now);
        if (!$items) return [422, ['error' => 'invalid', 'details' => array_slice($errors, 0, 5)]];
        $eventId = (string)$payload['event_id'];
        $dup = q('SELECT 1 FROM tbh_webhook_events WHERE channel_code = ? AND event_id = ?', [$channel, $eventId])->fetchColumn();
        if ($dup) return [200, ['status' => 'duplicate']];
        $byRoom = []; $unmapped = 0;
        foreach ($items as $it) {
            $room = Registry::roomByExternal($channel, $it['room']);
            if ($room === null) { $unmapped++; continue; }
            $byRoom[$room][] = ['day' => $it['day'], 'available' => $it['available'], 'rate' => $it['rate'], 'currency' => $it['currency']];
        }
        foreach ($byRoom as $room => $days) Ari::store($room, $days, $channel, $now);
        $applied = array_sum(array_map('count', $byRoom));
        q('INSERT INTO tbh_webhook_events (channel_code, event_id, payload, status, note) VALUES (?,?,?,?,?)',
            [$channel, $eventId, mb_substr($body, 0, 60000), 'applied', "uygulanan=$applied eşlenmeyen=$unmapped"]);
        Registry::recordSuccess($channel);
        return [200, ['status' => 'ok', 'applied' => $applied, 'unmapped' => $unmapped]];
    }
}
