<?php
// Veritabanlı entegrasyon testleri (migration + seed uygulanmış DB gerekir). Tüm değişiklikler sonunda geri alınır.
//   docker compose exec php php tests/db.php        (CI: migrate + import-seed sonrası php backend/tests/db.php)
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
putenv('BOOKING_API=1');   // bu testler dış bağlantı açıkkenki davranışı sınar

use TBH\Availability\{NotConfigured, Provider, Service};
use TBH\Channels\{Ari, Registry, Webhook, Worker};
use TBH\{HmsReservations, Secrets};

$fail = 0;
function check(string $name, bool $ok): void { global $fail; echo ($ok ? '  ok   ' : '  FAIL ') . $name . "\n"; if (!$ok) $fail++; }

/** Testte sağlayıcıyı taklit eder: $mode = ok | fail | unconfigured */
final class FakeProvider implements Provider
{
    public int $calls = 0;
    public function __construct(public string $mode = 'ok') {}
    public function name(): string { return 'fake'; }
    public function search(string $checkin, string $checkout, int $adults, int $children, ?string $promo = null): array
    {
        $this->calls++;
        if ($this->mode === 'fail') throw new RuntimeException('HMS HTTP 503');
        if ($this->mode === 'unconfigured') throw new NotConfigured('yok');
        return ['H-single' => ['available' => 3, 'total' => 2000.0, 'currency' => 'TRY', 'rate_code' => null],
                'H-king' => ['available' => 0, 'total' => null, 'currency' => null, 'rate_code' => null]];
    }
    public function bookingUrl(string $roomCode, string $checkin, string $checkout, int $adults, int $children, string $lang, ?string $promo = null): ?string { return 'https://hms.example/book?room=' . $roomCode; }
}

$pdo = db();
$pdo->beginTransaction();
try {
    $key = base64_encode(random_bytes(32)); putenv("APP_KEY=$key");
    q("UPDATE tbh_rooms SET hms_code = CONCAT('H-', id)");
    q("UPDATE tbh_channels SET enabled = 1, manual_down = 0, breaker_state = 'closed', breaker_failures = 0, breaker_opened_at = NULL WHERE code = 'hms'");
    q("UPDATE tbh_channels SET enabled = 1, deeplink_template = 'https://www.booking.example/hotel/bold?checkin={checkin}&checkout={checkout}&group_adults={adults}&room={room}' WHERE code = 'booking_com'");
    q("REPLACE INTO tbh_channel_room_map (channel_code, room_id, external_code) VALUES ('booking_com', 'single', 'BK-100')");
    q('DELETE FROM tbh_ari_inventory');
    $ci = date('Y-m-d', strtotime('+20 days')); $co = date('Y-m-d', strtotime('+22 days'));
    $far = date('Y-m-d', strtotime('+200 days')); $far2 = date('Y-m-d', strtotime('+201 days'));
    $find = fn(array $res, string $id) => array_values(array_filter($res['rooms'], fn($r) => $r['id'] === $id))[0];

    // 1) Sağlıklı HMS: canlı sonuç + önbelleğe yazım
    $fake = new FakeProvider('ok'); Service::useProvider($fake);
    $res = Service::search($ci, $co, 1, 0, 'tr', null, null);
    check('canlı mod', $res['mode'] === 'live' && !$res['stale'] && !$res['degraded']);
    check('canlı: müsait ve dolu oda', $find($res, 'single')['status'] === 'available' && $find($res, 'king')['status'] === 'sold_out');
    check('canlı sonuç ARI önbelleğine yazıldı', Ari::coverage('single', $ci, $co)['available'] === 3);
    check('önbellekte toplam fiyat korunur', Ari::coverage('single', $ci, $co)['total'] === 2000.0);

    // 2) HMS arızası: üç hata → devre kesici açılır; önbellekten bayat sonuç + yedek kanal linki
    $fake->mode = 'fail';
    foreach ([1, 2, 3] as $i) $res = Service::search($ci, $co, 1, 0, 'tr', null, null);
    check('arızada önbellek modu (bayat)', $res['mode'] === 'cached' && $res['stale'] && $res['degraded'] && $res['source'] === 'ari-cache');
    check('önbellekten kalan oda sayısı gösterilmez', $find($res, 'single')['left'] === null && $find($res, 'single')['status'] === 'available');
    check('önbellekte dolu oda dolu görünür, linki yok', $find($res, 'king')['status'] === 'sold_out' && $find($res, 'king')['booking_url'] === null);
    $url = $find($res, 'single')['booking_url'];
    check('rezervasyon yedek kanala yönlenir (/api/go)', is_string($url) && str_starts_with($url, '/api/go?') && str_contains($url, 'channel=booking_com'));
    check('yedek kanal adı döner', $res['channel'] === 'Booking.com');
    check('devre kesici açıldı', Registry::get('hms')['breaker_state'] === 'open');

    // 3) Devre kesici açıkken HMS'e hiç gidilmez
    $calls = $fake->calls; Service::search($ci, $co, 1, 0, 'tr', null, null);
    check('açık devre kesici HMS çağrısını engeller', $fake->calls === $calls);

    // 4) /api/go hedefi sunucuda şablondan üretilir
    $t = Registry::failoverTarget('single', $ci, $co, 2, 0, 'tr', 'booking_com');
    check('yedek hedef URL: tarih ve oda kodu dolu', $t && str_contains($t['url'], "checkin=$ci") && str_contains($t['url'], 'room=BK-100'));
    check('kapalı kanal hedef vermez', Registry::failoverTarget('single', $ci, $co, 2, 0, 'tr', 'expedia') === null);

    // 5) Önbellek kapsamıyorsa: müsaitlik uydurulmaz (request), yine de yedek kanal linki sunulur
    $res = Service::search($far, $far2, 1, 0, 'tr', null, null);
    check('kapsanmayan tarih: request modu, uydurma yok', $res['mode'] === 'request' && $find($res, 'single')['status'] === 'unknown');
    check('request modunda da yedek kanal linki', is_string($find($res, 'single')['booking_url']));

    // 6) Elle arızalı işaretleme (bakım)
    Registry::resetBreaker('hms'); $fake->mode = 'ok';
    check('sıfırlama sonrası HMS yeniden canlı', Service::search($ci, $co, 1, 0, 'tr', null, null)['mode'] === 'live');
    q("UPDATE tbh_channels SET manual_down = 1 WHERE code = 'hms'");
    $calls = $fake->calls; $res = Service::search($ci, $co, 1, 0, 'tr', null, null);
    check('elle arızalı: HMS çağrılmaz, önbellek sunulur', $fake->calls === $calls && $res['mode'] === 'cached');
    q("UPDATE tbh_channels SET manual_down = 0 WHERE code = 'hms'");

    // 7) Yapılandırılmamış HMS arıza sayılmaz: kanallara yönlendirme yok
    $fake->mode = 'unconfigured';
    $res = Service::search($ci, $co, 1, 0, 'tr', null, null);
    check('NotConfigured: request, yönlendirme yok', $res['mode'] === 'request' && !$res['degraded'] && $find($res, 'single')['booking_url'] === null);
    Service::resetProvider();

    // 8) Webhook
    q("UPDATE tbh_channels SET webhook_secret_enc = ? WHERE code = 'booking_com'", [Secrets::encrypt(['secret' => 'webhook-sirri-en-az-24-karakter'])]);
    $now = time();
    $payload = json_encode(['event_id' => 'evt-' . bin2hex(random_bytes(4)), 'ts' => $now, 'type' => 'ari.update',
        'items' => [['room' => 'BK-100', 'day' => $far, 'available' => 4, 'rate' => 1750, 'currency' => 'TRY'], ['room' => 'YOK', 'day' => $far, 'available' => 1]]]);
    $good = hash_hmac('sha256', $payload, 'webhook-sirri-en-az-24-karakter');
    [$code] = Webhook::handle('booking_com', $payload, 'kotu-imza', $now); check('webhook: kötü imza 401', $code === 401);
    [$code, $out] = Webhook::handle('booking_com', $payload, $good, $now);
    check('webhook: geçerli olay uygulanır, eşlenmeyen sayılır', $code === 200 && $out['applied'] === 1 && $out['unmapped'] === 1);
    [$code, $out] = Webhook::handle('booking_com', $payload, $good, $now); check('webhook: tekrar eden olay yok sayılır', $code === 200 && ($out['status'] ?? '') === 'duplicate');
    check('webhook verisi ARI önbelleğinde', Ari::coverage('single', $far, $far2)['available'] === 4);
    [$code] = Webhook::handle('expedia', $payload, $good, $now); check('webhook: kapalı kanal 404', $code === 404);
    [$code] = Webhook::handle('hms', $payload, $good, $now); check('webhook: sırrı olmayan kanal 503', $code === 503);

    // 9) Kuyruk: başarısız iş geri çekilmeyle yeniden denenir
    q("UPDATE tbh_sync_jobs SET status = 'done'");
    Service::useProvider(new FakeProvider('fail'));
    Worker::enqueue('health_probe', 'hms', [], $now - 5);
    $stats = Worker::work(5, $now);
    $job = q('SELECT * FROM tbh_sync_jobs ORDER BY id DESC LIMIT 1')->fetch();
    check('kuyruk: hatalı iş yeniden denemeye alınır', $stats['retry'] === 1 && $job['status'] === 'pending' && $job['attempts'] === 1 && strtotime($job['run_after']) >= $now + 59);
    check('kuyruk: hata kanal sağlığına yazılır', Registry::get('hms')['breaker_failures'] >= 1);
    Service::useProvider(new FakeProvider('ok'));
    q('UPDATE tbh_sync_jobs SET run_after = ? WHERE id = ?', [date('Y-m-d H:i:s', $now - 1), $job['id']]);
    $stats = Worker::work(5, $now);
    check('kuyruk: yoklama başarılı olunca devre kesici kapanır', $stats['done'] === 1 && Registry::get('hms')['breaker_state'] === 'closed');
    Service::useProvider(new FakeProvider('ok'));
    Worker::enqueue('ari_pull', 'hms', ['offset' => 0, 'days' => 3], $now - 5);
    $stats = Worker::work(5, $now);
    check('ARI çekimi gece bazlı yazar', $stats['done'] === 1 && Ari::coverage('single', date('Y-m-d', $now), date('Y-m-d', $now + 3 * 86400)) !== null);
    Service::resetProvider();

    // HMS rezervasyon akışı: kapalı bir adrese gönderim, yeniden deneme ve karar bildirimi sırası
    foreach (['HMS_API_BASE' => 'http://127.0.0.1:9', 'HMS_API_KEY' => 'test', 'HMS_HOTEL_ID' => 'H1', 'HMS_WEBHOOK_SECRET' => str_repeat('s', 32), 'LEAD_NOTIFY_TO' => ''] as $k => $v) putenv("$k=$v");
    q("INSERT INTO tbh_leads (type, lang, name, contact, checkin, checkout, room, consent_at, ip_hash) VALUES ('booking_request','tr','ZZTEST','+900000000', ?, ?, 'single', NOW(), 'x')", [$ci, $co]);
    $id = (int)db()->lastInsertId();
    $lead = fn() => q('SELECT * FROM tbh_leads WHERE id = ?', [$id])->fetch();
    HmsReservations::queue($id);
    $l = $lead();
    check('HMS kapalıyken talep sırada kalır, sonraki deneme ileridedir', $l['hms_state'] === 'queued' && $l['hms_attempts'] == 1 && $l['hms_error'] !== null && $l['hms_next_at'] !== null);
    check('zamanı gelmeden yeniden denenmez', HmsReservations::flush() === 0 && $lead()['hms_attempts'] == 1);
    q('UPDATE tbh_leads SET hms_next_at = NOW() - INTERVAL 1 SECOND WHERE id = ?', [$id]);
    HmsReservations::flush();
    check('zamanı gelince yeniden denenir', $lead()['hms_attempts'] == 2);
    $send = function (string $eventId, string $type, int $ts) use ($id) {
        $body = json_encode(['event_id' => $eventId, 'ts' => $ts, 'type' => $type, 'external_id' => "tbh-$id"]);
        return HmsReservations::handle($body, hash_hmac('sha256', $body, str_repeat('s', 32)), $now = time());
    };
    $t = time();
    check('kabul bildirimi uygulanır', $send('a', 'reservation.accepted', $t - 20)[1]['status'] === 'ok' && $lead()['status'] === 'won');
    check('yeni ret kararı kabulün yerini alır', $send('b', 'reservation.rejected', $t - 10)[1]['status'] === 'ok' && $lead()['status'] === 'lost');
    check('yinelenen bildirim sayılmaz', $send('b', 'reservation.rejected', $t - 10)[1]['status'] === 'duplicate');
    check('geç gelen eski bildirim kararı ezmez', $send('a', 'reservation.accepted', $t - 20)[1]['status'] === 'stale' && $lead()['status'] === 'lost');
} finally {
    $pdo->rollBack();
}
exit($fail ? 1 : 0);
