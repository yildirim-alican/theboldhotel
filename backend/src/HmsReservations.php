<?php
declare(strict_types=1);
namespace TBH;

use TBH\Channels\Webhook;

/**
 * Siteden gelen rezervasyon taleplerinin HMS ile alışverişi.
 *
 * Akış: talep sitede kaydedilir → HMS'ye "bekliyor" olarak gönderilir (HMS'de mor) → resepsiyon misafiri arayıp
 * doğrular → HMS'de kabul (yeşil) ya da ret (HMS'den silinir) → HMS bunu /api/hms-webhook ile bildirir.
 * Bekleyen talep oda durumunu ve satılabilir stoku değiştirmez. Ret, sitedeki kaydı silmez.
 * HMS bağlıyken karar yalnızca HMS'den gelir; panel akışı izler.
 *
 * Sözleşme HMS belgesi gelene kadar geneldir; farklılık çıkarsa yalnızca payload(), request() ve parse() uyarlanır.
 *   Giden: POST {HMS_API_BASE}/reservations   Idempotency-Key: tbh-<no>   yanıt: {"id":"<HMS kaydı>"}
 *   Gelen: POST /api/hms-webhook   X-Signature: hex(HMAC-SHA256(gövde, HMS_WEBHOOK_SECRET))
 *          {"event_id":"…","ts":1760000000,"type":"reservation.accepted|reservation.rejected","external_id":"tbh-12"}
 */
final class HmsReservations
{
    private const MAX_ATTEMPTS = 30;                         // artan aralıkla yaklaşık bir gün
    private const DELAYS = [60, 120, 300, 900, 1800, 3600];  // saniye; son değer tekrarlanır
    private const ALERT_AT = 5;                              // yaklaşık 20 dakikalık kesintide e-posta
    public const EVENTS = ['reservation.accepted' => 'won', 'reservation.rejected' => 'lost', 'reservation.deleted' => 'lost'];

    public static function active(): bool
    {
        return booking_api() && (bool)(env('HMS_API_BASE') && (env('HMS_API_KEY') || env('HMS_API_USER')) && env('HMS_HOTEL_ID') && env('HMS_WEBHOOK_SECRET'));
    }

    public static function payload(array $lead, ?string $roomCode, string $hotel): array
    {
        $extra = json_decode((string)($lead['payload'] ?? ''), true) ?: [];
        return [
            'external_id' => 'tbh-' . (int)$lead['id'],
            'hotel_id' => $hotel,
            'status' => 'pending',
            'source' => 'website',
            'checkin' => $lead['checkin'], 'checkout' => $lead['checkout'],
            'adults' => (int)($lead['adults'] ?? 0), 'children' => (int)($lead['children'] ?? 0),
            'room_code' => $roomCode,
            'guest' => ['name' => $lead['name'], 'phone' => $lead['contact'], 'email' => $lead['email'] ?: null],
            'note' => (string)($extra['message'] ?? ''),
            'promo_code' => $lead['partner_code'] ?: null,
            'language' => $lead['lang'],
        ];
    }

    /** Talebi gönderim sırasına alır. İlk deneme çağırana aittir; cron aynı anda göndermesin diye bir dakika bekler. */
    public static function enqueue(int $id): bool
    {
        if (!self::active()) return false;
        try {
            return q("UPDATE tbh_leads SET hms_state = 'queued', hms_attempts = 0, hms_error = NULL, hms_next_at = NOW() + INTERVAL 60 SECOND
                      WHERE id = ? AND type = 'booking_request' AND anonymized_at IS NULL", [$id])->rowCount() > 0;
        } catch (\Throwable $e) {
            error_log('[tbh] HMS kuyruk: ' . $e->getMessage());
            return false;
        }
    }

    /** Sıraya alır ve hemen dener. Hata çağıranın akışını bozmaz. */
    public static function queue(int $id): void
    {
        if (!self::enqueue($id)) return;
        try { self::send($id); } catch (\Throwable $e) { error_log('[tbh] HMS gönderim: ' . $e->getMessage()); }
    }

    public static function retryDelay(int $attempt): int
    {
        return self::DELAYS[max(1, min($attempt, count(self::DELAYS))) - 1];
    }

    public static function send(int $id): bool
    {
        $lead = q("SELECT l.*, r.hms_code FROM tbh_leads l LEFT JOIN tbh_rooms r ON r.id = l.room WHERE l.id = ? AND l.hms_state = 'queued'", [$id])->fetch();
        if (!$lead) return false;
        try {
            $ref = self::request(self::payload($lead, $lead['hms_code'], (string)env('HMS_HOTEL_ID')));
            q("UPDATE tbh_leads SET hms_state = 'sent', hms_ref = ?, hms_error = NULL, hms_synced_at = NOW() WHERE id = ?", [$ref, $id]);
            return true;
        } catch (\Throwable $e) {
            $attempt = (int)$lead['hms_attempts'] + 1;
            q('UPDATE tbh_leads SET hms_attempts = ?, hms_error = ?, hms_next_at = NOW() + INTERVAL ? SECOND WHERE id = ?',
                [$attempt, mb_substr($e->getMessage(), 0, 200), self::retryDelay($attempt), $id]);
            if ($attempt === self::ALERT_AT) self::alert($id, $e->getMessage());
            return false;
        }
    }

    /** Uyarıda kişisel veri yok; ayrıntı panelde. */
    private static function alert(int $id, string $error): void
    {
        try {
            if ($to = env('LEAD_NOTIFY_TO')) Mailer::send($to, "[The Bold] Rezervasyon #$id HMS’ye iletilemiyor",
                "Talep HMS’ye henüz ulaşmadı ($error). Deneme sürüyor; misafirle panelden ilgilenebilirsiniz.\n\nPanel: " . rtrim((string)env('SITE_URL', ''), '/') . '/admin/talepler?id=' . $id);
        } catch (\Throwable $e) {
            error_log('[tbh] HMS uyarısı gönderilemedi: ' . $e->getMessage());
        }
    }

    /** Dakikalık cron: zamanı gelen gönderilemeyenleri yeniden dener. */
    public static function flush(int $limit = 10): int
    {
        if (!self::active()) return 0;
        $sent = 0;
        foreach (q("SELECT id FROM tbh_leads WHERE hms_state = 'queued' AND hms_attempts < ? AND (hms_next_at IS NULL OR hms_next_at <= NOW()) ORDER BY id LIMIT " . $limit, [self::MAX_ATTEMPTS])->fetchAll() as $row) $sent += (int)self::send((int)$row['id']);
        return $sent;
    }

    private static function request(array $payload): string
    {
        $headers = ['Content-Type: application/json', 'Accept: application/json', 'Idempotency-Key: ' . $payload['external_id']];
        if (env('HMS_API_KEY')) $headers[] = 'Authorization: Bearer ' . env('HMS_API_KEY');
        $ch = curl_init(rtrim((string)env('HMS_API_BASE'), '/') . '/reservations');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE), CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_HTTPHEADER => $headers]);
        if (env('HMS_API_USER')) curl_setopt($ch, CURLOPT_USERPWD, env('HMS_API_USER') . ':' . env('HMS_API_PASS'));
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false || $code >= 300 || $code < 200) throw new \RuntimeException($code ? "HMS HTTP $code" : 'HMS yanıt vermedi');
        $id = (string)(json_decode((string)$body, true)['id'] ?? '');
        if ($id === '') throw new \RuntimeException('HMS yanıtında kayıt numarası yok');
        return mb_substr($id, 0, 80);
    }

    /** Saf doğrulama. @return array{id:int,status:string,event:string,ts:int}|null */
    public static function parse(array $event, int $now): ?array
    {
        if (!isset(self::EVENTS[$event['type'] ?? ''], $event['ts']) || abs($now - (int)$event['ts']) > Webhook::MAX_SKEW) return null;
        if (!preg_match('/^tbh-(\d{1,10})$/', (string)($event['external_id'] ?? ''), $m)) return null;
        $eventId = $event['event_id'] ?? null;
        if (!is_string($eventId) || !preg_match('/^[\w.:-]{1,80}$/', $eventId)) return null;
        return ['id' => (int)$m[1], 'status' => self::EVENTS[$event['type']], 'event' => $eventId, 'ts' => (int)$event['ts']];
    }

    /** @return array{0:int,1:array} [HTTP durumu, gövde] */
    public static function handle(string $body, string $signature, ?int $now = null): array
    {
        if (!self::active()) return [503, ['error' => 'hms_not_configured']];
        if (!Webhook::verify((string)env('HMS_WEBHOOK_SECRET'), $body, $signature)) return [401, ['error' => 'bad_signature']];
        $event = json_decode($body, true);
        $change = is_array($event) ? self::parse($event, $now ?? time()) : null;
        if (!$change) return [422, ['error' => 'invalid']];
        $lead = q("SELECT hms_event_id, hms_event_ts FROM tbh_leads WHERE id = ? AND type = 'booking_request'", [$change['id']])->fetch();
        if (!$lead) return [404, ['error' => 'unknown_reservation']];
        // Yinelenen ya da daha eski bildirim kararı değiştirmez; 200 dönülür ki HMS yeniden göndermesin
        if ($lead['hms_event_id'] === $change['event']) return [200, ['status' => 'duplicate']];
        if ($lead['hms_event_ts'] !== null && $change['ts'] < (int)$lead['hms_event_ts']) return [200, ['status' => 'stale']];
        q("UPDATE tbh_leads SET status = ?, hms_state = 'sent', hms_error = NULL, hms_synced_at = NOW(), hms_event_id = ?, hms_event_ts = ?
           WHERE id = ? AND (hms_event_ts IS NULL OR hms_event_ts <= ?)", [$change['status'], $change['event'], $change['ts'], $change['id'], $change['ts']]);
        audit('update', 'lead', (string)$change['id'], null, ['hms' => $event['type']]);
        return [200, ['status' => 'ok']];
    }

    /** Bağlantı hazırlığı: [tamam mı, madde] */
    public static function readiness(): array
    {
        $unmapped = (int)q('SELECT COUNT(*) FROM tbh_rooms WHERE hms_code IS NULL OR hms_code = ""')->fetchColumn();
        $failed = (int)q("SELECT COUNT(*) FROM tbh_leads WHERE hms_state = 'queued' AND hms_error IS NOT NULL")->fetchColumn();
        return [
            [str_starts_with((string)env('HMS_API_BASE'), 'https://'), 'HMS API adresi (https)'],
            [(bool)(env('HMS_API_KEY') || env('HMS_API_USER')), 'API anahtarı veya kullanıcı bilgisi'],
            [(bool)env('HMS_HOTEL_ID'), 'HMS otel kimliği'],
            [strlen((string)env('HMS_WEBHOOK_SECRET')) >= 32, 'Karar bildirimi için imza anahtarı (en az 32 karakter)'],
            [str_starts_with((string)env('SITE_URL'), 'https://'), 'HMS’nin ulaşabileceği https site adresi'],
            [$unmapped === 0, $unmapped ? "$unmapped odanın HMS kodu eksik" : 'Tüm odaların HMS kodu girilmiş'],
            [$failed === 0, $failed ? "$failed talep HMS’ye iletilemedi" : 'İletilemeyen talep yok'],
        ];
    }
}
