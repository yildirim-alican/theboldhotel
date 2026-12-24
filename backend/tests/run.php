<?php
// Bağımsız birim testleri (DB gerektirmez): php backend/tests/run.php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

use TBH\{Integrations, Mailer, Secrets};
use TBH\Channels\{Ari, CircuitBreaker, Registry, Webhook, Worker};

$fail = 0;
function check(string $name, bool $ok): void { global $fail; echo ($ok ? '  ok   ' : '  FAIL ') . $name . "\n"; if (!$ok) $fail++; }

$key = base64_encode(random_bytes(32));
$blob = Secrets::encrypt(['api_key' => 'sır-123'], $key);
check('şifreleme gidiş-dönüş', Secrets::decrypt($blob, $key) === ['api_key' => 'sır-123']);
check('şifreli çıktı düz metin içermez', !str_contains(base64_decode($blob), 'sır-123'));
check('iki şifreleme farklı (rastgele IV)', Secrets::encrypt(['a' => 1], $key) !== Secrets::encrypt(['a' => 1], $key));
$bad = false; try { Secrets::decrypt($blob, base64_encode(random_bytes(32))); } catch (\RuntimeException) { $bad = true; }
check('yanlış anahtarla çözülemez', $bad);
$tampered = base64_decode($blob); $tampered[strlen($tampered) - 1] = $tampered[strlen($tampered) - 1] ^ "\x01";
$bad = false; try { Secrets::decrypt(base64_encode($tampered), $key); } catch (\RuntimeException) { $bad = true; }
check('değiştirilmiş veri reddedilir (GCM etiketi)', $bad);
$bad = false; try { Secrets::encrypt(['a' => 1], 'kisa'); } catch (\RuntimeException) { $bad = true; }
check('geçersiz APP_KEY reddedilir', $bad);

[$pub, $sec, $err] = Integrations::validate('gtm', ['container_id' => 'GTM-K6CF5D3J']);
check('GTM geçerli', $pub === ['container_id' => 'GTM-K6CF5D3J'] && !$err);
[, , $err] = Integrations::validate('gtm', ['container_id' => 'UA-123']);
check('GTM geçersiz biçim', count($err) === 1);
[, , $err] = Integrations::validate('gtm', []);
check('GTM zorunlu alan', count($err) === 1);
[$pub, $sec, $err] = Integrations::validate('meta_pixel', ['pixel_id' => '123456789012345', 'capi_token' => 'EAAB_token_value_1234567890']);
check('Pixel: kimlik açık, token gizli alanda', $pub === ['pixel_id' => '123456789012345'] && isset($sec['capi_token']) && !$err);
[$pub, $sec, $err] = Integrations::validate('meta_pixel', ['pixel_id' => '123456789012345', 'capi_token' => ''], ['capi_token' => 'eski_token_degeri_123456']);
check('boş gizli alan mevcut değeri korur', ($sec['capi_token'] ?? '') === 'eski_token_degeri_123456');
[, , $err] = Integrations::validate('adsense', ['publisher_id' => 'ca-pub-123']);
check('AdSense geçersiz', count($err) === 1);
[, , $err] = Integrations::validate('openseo', ['base_url' => 'http://insecure.example', 'api_key' => 'abcdefghijklmnop']);
check('harici araç yalnızca https', count($err) === 1);
[, , $err] = Integrations::validate('yok', []);
check('bilinmeyen sağlayıcı', count($err) === 1);
check('ads.txt satırı', Integrations::adsTxtLine('ca-pub-1234567890123456') === 'google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0');
check('ads.txt geçersiz kimlik', Integrations::adsTxtLine('x') === null);

// --- Kanal yönetimi (saf mantık) ---
$s = CircuitBreaker::fresh();
[$ok] = CircuitBreaker::allow($s, 1000); check('devre kesici: kapalıyken izin var', $ok);
$s = CircuitBreaker::failure($s, 1000); $s = CircuitBreaker::failure($s, 1001);
check('devre kesici: eşik altında kapalı', $s['state'] === 'closed');
$s = CircuitBreaker::failure($s, 1002);
check('devre kesici: 3. hatada açılır', $s['state'] === 'open' && $s['opened_at'] === 1002);
[$ok, $s2] = CircuitBreaker::allow($s, 1010); check('devre kesici: açıkken bekleme süresinde izin yok', !$ok && $s2['state'] === 'open');
[$ok, $s3] = CircuitBreaker::allow($s, 1002 + CircuitBreaker::COOLDOWN); check('devre kesici: süre dolunca half_open deneme', $ok && $s3['state'] === 'half_open');
$f = CircuitBreaker::failure($s3, 2000); check('devre kesici: half_open hatada hemen açılır', $f['state'] === 'open' && $f['opened_at'] === 2000);
check('devre kesici: half_open başarıda kapanır', CircuitBreaker::success($s3) === CircuitBreaker::fresh());

$nights = Ari::nights('2030-05-01', '2030-05-04');
check('geceler checkout hariç', $nights === ['2030-05-01', '2030-05-02', '2030-05-03']);
$now = 1_900_000_000;
$row = fn($d, $a, $rate, $ago) => ['day' => $d, 'available' => $a, 'rate' => $rate, 'currency' => 'TRY', 'fetched_at' => $now - $ago];
$r = Ari::reduce([$row('2030-05-01', 3, 1000.0, 60), $row('2030-05-02', 1, 1100.0, 60), $row('2030-05-03', 2, 900.0, 120)], $nights, $now, 3600);
check('ARI: en küçük müsaitlik (konservatif)', $r['available'] === 1);
check('ARI: toplam fiyat', $r['total'] === 3000.0 && $r['currency'] === 'TRY');
check('ARI: as_of en eski kayıt', $r['as_of'] === $now - 120);
check('ARI: eksik gece → önbellek yok', Ari::reduce([$row('2030-05-01', 3, null, 60), $row('2030-05-02', 1, null, 60)], $nights, $now, 3600) === null);
check('ARI: eski kayıt kullanılmaz', Ari::reduce([$row('2030-05-01', 3, null, 9999), $row('2030-05-02', 1, null, 9999), $row('2030-05-03', 1, null, 9999)], $nights, $now, 3600) === null);
$r = Ari::reduce([$row('2030-05-01', 0, null, 500), $row('2030-05-01', 5, null, 10), $row('2030-05-02', 2, null, 10), $row('2030-05-03', 2, null, 10)], $nights, $now, 3600);
check('ARI: gece başına en taze kayıt kazanır', $r['available'] === 2 && $r['total'] === null);

check('şablon: geçerli', Registry::validateTemplate('https://ornek.com/otel?ci={checkin}&co={checkout}&a={adults}') === []);
check('şablon: http reddedilir', count(Registry::validateTemplate('http://ornek.com/{checkin}')) >= 1);
check('şablon: bilinmeyen yer tutucu', count(Registry::validateTemplate('https://ornek.com/{evil}')) === 1);
check('şablon: javascript: reddedilir', count(Registry::validateTemplate('javascript:alert(1)')) >= 1);
check('şablon: boş = geçerli (devre dışı)', Registry::validateTemplate('') === []);
check('derin link doldurma ve kodlama', Registry::buildLink('https://x.com/h?ci={checkin}&r={room}', ['checkin' => '2030-05-01', 'room' => 'a b&c']) === 'https://x.com/h?ci=2030-05-01&r=a%20b%26c');
check('geçersiz şablonda link yok', Registry::buildLink('http://x.com/{checkin}', ['checkin' => 'x']) === null);

$body = '{"event_id":"e1"}';
$sig = hash_hmac('sha256', $body, 'sir-sir-sir-sir-sir-sir-1234');
check('webhook imza doğru', Webhook::verify('sir-sir-sir-sir-sir-sir-1234', $body, $sig));
check('webhook imza sha256= öneki', Webhook::verify('sir-sir-sir-sir-sir-sir-1234', $body, 'sha256=' . strtoupper($sig)));
check('webhook imza yanlış', !Webhook::verify('baska-sir-baska-sir-baska', $body, $sig));
check('webhook imza boş', !Webhook::verify('sir', $body, ''));
$ok = ['event_id' => 'ev-1', 'type' => 'ari.update', 'ts' => $now, 'items' => [['room' => 'BB1', 'day' => '2030-05-01', 'available' => 2, 'rate' => 1500, 'currency' => 'TRY']]];
[$items, $errs] = Webhook::parse($ok, $now); check('webhook ayrıştırma geçerli', count($items) === 1 && !$errs);
[, $errs] = Webhook::parse(['ts' => $now - 5000] + $ok, $now); check('webhook eski zaman damgası reddedilir', (bool)$errs);
[, $errs] = Webhook::parse(['type' => 'x'] + $ok, $now); check('webhook bilinmeyen tür', (bool)$errs);
[$items] = Webhook::parse(['items' => [['room' => 'A', 'day' => '2030-05-01', 'available' => -1]]] + $ok, $now); check('webhook negatif müsaitlik reddedilir', $items === []);
[$items] = Webhook::parse(['items' => [['room' => 'A', 'day' => '2030-13-45', 'available' => 1]]] + $ok, $now); check('webhook geçersiz tarih reddedilir', $items === []);
check('kuyruk geri çekilme üstel ve sınırlı', Worker::backoff(1) === 60 && Worker::backoff(2) === 120 && Worker::backoff(3) === 240 && Worker::backoff(20) === 3600);

// ── E-posta ──
$m = Mailer::build('info@theboldhotel.com', 'The Bold Hotel', ['info@theboldhotel.com'], 'Test – şişli', "Merhaba\r\n.nokta satırı", "a@b.co\r\nBcc: x@y.z");
check('e-posta: Reply-To başlık enjeksiyonu temizlenir', !str_contains($m, "\r\nBcc:") && str_contains($m, 'Reply-To: a@b.co Bcc: x@y.z') === false);
check('e-posta: geçersiz Reply-To eklenmez', !str_contains($m, 'Reply-To:'));
check('e-posta: Türkçe konu UTF-8 kodlanır', str_contains($m, 'Subject: =?UTF-8?B?'));
[$h, $b] = explode("\r\n\r\n", $m, 2);
check('e-posta: gövde base64 ve çözülebilir', str_contains(base64_decode($b), '.nokta satırı'));
check('e-posta: gönderen info@theboldhotel.com', str_contains($h, '<info@theboldhotel.com>'));
check('e-posta: nokta ikileme', Mailer::dotStuff("a\r\n.b\r\n") === "a\r\n..b\r\n");
check('e-posta: alıcı listesi doğrulanır', Mailer::recipients('info@theboldhotel.com, kötü, a@b.co') === ['info@theboldhotel.com', 'a@b.co']);
// Sahte SMTP sunucusuyla uçtan uca gönderim (kimlik doğrulamalı)
$port = random_int(30000, 39000); $rec = sys_get_temp_dir() . '/tbh-smtp-' . $port . '.log'; @unlink($rec); @unlink($rec . '.ready');
$srv = proc_open([PHP_BINARY, __DIR__ . '/fake_smtp.php', (string)$port, $rec], [], $pipes);
for ($i = 0; $i < 50 && !is_file($rec . '.ready'); $i++) usleep(100000);
$ok = false;
try {
    Mailer::smtp('info@theboldhotel.com', ['info@theboldhotel.com'], Mailer::build('info@theboldhotel.com', 'The Bold Hotel', ['info@theboldhotel.com'], 'Merhaba', 'Gövde', null),
        ['host' => '127.0.0.1', 'port' => $port, 'secure' => 'none', 'user' => 'info@theboldhotel.com', 'pass' => 'x', 'timeout' => 5, 'ehlo' => 'test.local']);
    $ok = true;
// Ziyaretçi raporu: Google yanıtının ayrıştırılması (ağ yok)
$r = TBH\Analytics::range('hafta', new DateTimeImmutable('2026-12-07'));
check('Analytics: 12 haftalık dilim', count($r['buckets']) === 12 && array_key_last($r['buckets']) === 202650 && $r['prevTo'] < $r['from']);
check('Analytics: 12 aylık ve 5 yıllık dilim', count(TBH\Analytics::range('ay')['buckets']) === 12 && count(TBH\Analytics::range('yil')['buckets']) === 5);
$today = date('Ymd');
$row = fn(array $d, array $m) => ['dimensionValues' => array_map(fn($v) => ['value' => (string)$v], $d), 'metricValues' => array_map(fn($v) => ['value' => (string)$v], $m)];
$calls = 0;
$data = TBH\Analytics::build('gun', function (array $req) use ($row, $today, &$calls) {
    return ++$calls === 1
        ? [['rows' => [$row([$today], [4, 9])]], ['rows' => [$row([], [4, 5, 9, 61.4])]], [], ['rows' => [$row(['TR', 'Turkey'], [3])]], []]
        : [['rows' => [$row(['/odalar/'], [7, 3])]], ['rows' => [$row(['Direct'], [5])]], ['rows' => [$row(['mobile'], [4])]]];
});
check('Analytics: iki toplu istek', $calls === 2);
check('Analytics: seri, toplam ve boş dönem', end($data['series'])['views'] === 9 && $data['series'][0]['views'] === 0 && $data['totals']['duration'] === 61 && $data['previous']['users'] === 0);
check('Analytics: sayfa, kaynak, cihaz adları', $data['pages'][0] === ['/odalar/', 7, 3] && $data['sources'][0][0] === 'Doğrudan' && $data['devices'][0][0] === 'Telefon' && $data['countries'][0][1] === 3);
check('Analytics: değişim yüzdesi', TBH\Analytics::change(150, 100) === 50 && TBH\Analytics::change(5, 0) === null);

} catch (Throwable $e) { echo '  (smtp) ' . $e->getMessage() . "
"; }
proc_close($srv);
$log = is_file($rec) ? (string)file_get_contents($rec) : '';
check('e-posta: SMTP oturumu tamamlanır', $ok && str_contains($log, 'MAIL FROM:<info@theboldhotel.com>') && str_contains($log, 'RCPT TO:<info@theboldhotel.com>') && str_contains($log, 'S: 250 2.0.0 queued'));
[$cs, $cb] = Mailer::contactBody(['type' => 'partner', 'subtype' => 'agency', 'name' => "Ada\r\nBcc: x@y.z", 'contact' => '+90 500', 'email' => 'a@b.co', 'company' => 'Tur AŞ', 'message' => "İlk satır\nikinci", 'page' => '/tr/kurumsal/', 'lang' => 'tr', 'notice' => '2026-12-25']);
check('e-posta: form iletisi konu, bilgiler ve mesajla kurulur', str_starts_with($cs, '[The Bold] Acenta') && str_contains($cb, "Ad Soyad: Ada Bcc: x@y.z\n") && str_contains($cb, "Mesaj:\nİlk satır\nikinci") && str_contains($cb, 'sürüm 2026-12-25'));
check('e-posta: konu satırına başlık eklenemez', !preg_match('/^Bcc:/mi', explode("\r\n\r\n", Mailer::build('i@t.co', 'T', ['i@t.co'], $cs, $cb))[0]));
check('e-posta: SMTP kimlik doğrulama', str_contains($log, 'C: AUTH LOGIN') && str_contains($log, 'S: 235 ok'));
@unlink($rec); @unlink($rec . '.ready');

// --- Güvenlik: IP kısıtı, TOTP replay, sır şifreleme ---
check('ip_in_list: CIDR içinde', ip_in_list('10.1.2.3', ['10.0.0.0/8']));
check('ip_in_list: CIDR dışında', !ip_in_list('11.1.2.3', ['10.0.0.0/8']));
check('ip_in_list: tam eşleşme', ip_in_list('203.0.113.7', ['203.0.113.7']));
check('ip_in_list: /20 sınırı', ip_in_list('173.245.63.255', ['173.245.48.0/20']) && !ip_in_list('173.245.64.0', ['173.245.48.0/20']));
check('ip_in_list: IPv6', ip_in_list('2606:4700::1', ['2606:4700::/32']) && !ip_in_list('2606:4701::1', ['2606:4700::/32']));
check('ip_in_list: v4/v6 karışmaz', !ip_in_list('2606:4700::1', ['10.0.0.0/8']));
check('ip_in_list: geçersiz giriş reddedilir', !ip_in_list('abc', ['10.0.0.0/8']) && !ip_in_list('10.0.0.1', ['abc']));
$_SERVER['REMOTE_ADDR'] = '198.51.100.9'; $_SERVER['HTTP_CF_CONNECTING_IP'] = '203.0.113.50';
check('client_ip: güvenilmeyen kaynaktan gelen CF başlığı yok sayılır (sahtecilik)', client_ip() === '198.51.100.9');
$_SERVER['REMOTE_ADDR'] = '173.245.48.5';
check('client_ip: Cloudflare kaynağında başlığa güvenilir', client_ip() === '203.0.113.50');
$_SERVER['HTTP_CF_CONNECTING_IP'] = 'bozuk';
check('client_ip: geçersiz başlık yok sayılır', client_ip() === '173.245.48.5');
unset($_SERVER['HTTP_CF_CONNECTING_IP']);

$sec = TBH\Totp::secret(); $t = 1_900_000_010;
$c = TBH\Totp::code($sec, $t);
check('TOTP: geçerli kodun adımı döner', TBH\Totp::verifyStep($sec, $c, $t) === intdiv($t, 30));
check('TOTP: ±1 adım kayması kabul', TBH\Totp::verifyStep($sec, $c, $t + 30) === intdiv($t, 30));
check('TOTP: 2 adım sonra reddedilir', TBH\Totp::verifyStep($sec, $c, $t + 90) === null);
check('TOTP: hatalı biçim reddedilir', TBH\Totp::verifyStep($sec, '12345', $t) === null);
putenv('APP_KEY=' . base64_encode(random_bytes(32)));
$sealed = TBH\Auth::sealTotp($sec);
check('TOTP sırrı şifreli saklanır', str_starts_with($sealed, 'enc1:') && !str_contains($sealed, $sec) && TBH\Auth::totpSecret($sealed) === $sec);
check('TOTP: eski düz kayıt okunur', TBH\Auth::totpSecret($sec) === $sec);
putenv('APP_KEY');

$codes = array_map(fn() => TBH\Captcha::code(), range(1, 200));
check('captcha: 5 karakter, hem harf hem rakam, karışan karakter yok', !array_filter($codes, fn($c) => !preg_match('/^(?=.*[A-Z])(?=.*\d)[A-FHKMNPRT-VX-Z2-46-9]{5}$/', $c)));
$put = fn(int $until) => $_SESSION['captcha'] = ['hash' => hash('sha256', 'AB234'), 'until' => $until];
$put(time() + 60); check('captcha: doğru kod, küçük harf ve boşlukla kabul', TBH\Captcha::verify(' ab 234 '));
check('captcha: aynı kod ikinci kez geçmez', !TBH\Captcha::verify('AB234'));
$put(time() + 60); check('captcha: yanlış kod reddedilir ve kod tüketilir', !TBH\Captcha::verify('AB235') && !isset($_SESSION['captcha']));
$put(time() - 1); check('captcha: süresi dolan kod reddedilir', !TBH\Captcha::verify('AB234'));
$img = base64_decode(substr(TBH\Captcha::image(), 26));
check('captcha: resim yalnızca çizgi içerir, metin yok', str_starts_with($img, '<svg') && str_contains($img, '<path') && !str_contains($img, '<text'));

$types = TBH\Leads::BOXES['mesajlar']['types'];
$f = TBH\Leads::filters(['durum' => 'yok', 'tur' => 'booking_request', 'ara' => '  a%b ', 'bas' => '1 OR 1', 'son' => '2026-12-01'], $types);
check('talep süzgeci: geçersiz değerler atılır', $f === ['ara' => 'a%b', 'son' => '2026-12-01']);
[$where, $args] = TBH\Leads::where($f, $types);
check('talep süzgeci: mesaj kutusu rezervasyon içermez, joker kaçışlanır', !in_array('booking_request', $args, true) && in_array('%a\%b%', $args, true) && substr_count($where, '?') === count($args));

$m = TBH\Leads::filters(['durum' => 'new', 'sekme' => 'isaretli'], TBH\Leads::BOXES['mesajlar']['types']);
$r = TBH\Leads::filters(['durum' => 'new', 'sekme' => 'isaretli'], TBH\Leads::BOXES['talepler']['types']);
check('görünüm süzgeci: sekmeler kutuya göre', $m === ['sekme' => 'isaretli'] && $r === ['sekme' => 'isaretli']
    && TBH\Leads::filters(['sekme' => 'kabul'], TBH\Leads::BOXES['mesajlar']['types']) === []);
$lead = ['id' => 7, 'name' => 'A', 'email' => '', 'partner_code' => null, 'lang' => 'tr', 'adults' => 2, 'type' => 'booking_request', 'status' => 'new', 'contact' => '1', 'created_at' => '2026-12-01 10:00:00', 'checkin' => '2026-12-04', 'checkout' => '2026-12-07'];
$at = strtotime('2026-12-03 12:00:00');
check('liste durumu: tek etiket ve en acil takip notu', TBH\Leads::state($lead) === ['Bekliyor', 'wait'] && TBH\Leads::follow($lead, $at) === 'Yarın giriş'
    && TBH\Leads::follow(['checkin' => '2027-03-01'] + $lead, $at) === '2 gündür bekliyor' && TBH\Leads::follow(['status' => 'lost'] + $lead, $at) === '');
check('liste durumu: mesaj yeni, okundu, yanıtlandı', TBH\Leads::state(['type' => 'contact', 'read_at' => null])[0] === 'Yeni'
    && TBH\Leads::state(['type' => 'contact', 'read_at' => '2026-12-01'])[0] === 'Okundu' && TBH\Leads::state(['type' => 'contact', 'replied_at' => '2026-12-01'])[0] === 'Yanıtlandı');
check('sıralama yalnızca izinli sütunlarla', TBH\Leads::filters(['sirala' => 'id; DROP', 'yon' => 'yan'], $types) === [] && TBH\Leads::filters(['sirala' => 'giris'], $types) === []);
$sample = [['head' => ['Ad', 'Not'], 'rows' => [['Şükrü İğci', '=1+1'], ['<b>&', '(x)']]]];
check('dışa aktarım: CSV formülü etkisizleştirir', str_contains(TBH\Export::csv($sample), "'=1+1"));
$xlsx = TBH\Export::xlsx($sample);
check('dışa aktarım: Excel paketi ve kaçışlı metin', str_starts_with($xlsx, "PK\x03\x04") && str_contains($xlsx, '&lt;b&gt;&amp;') && !str_contains($xlsx, '<f>'));
$pdf = TBH\Export::pdf('Deneme', $sample);
check('dışa aktarım: PDF yapısı', str_starts_with($pdf, '%PDF-1.4') && str_ends_with($pdf, '%%EOF') && str_contains($pdf, '\\(x\\)'));

$p = TBH\HmsReservations::payload($lead, 'DLX', 'H1');
check('HMS: talep bekliyor olarak ve oda koduyla gönderilir', $p['external_id'] === 'tbh-7' && $p['status'] === 'pending' && $p['room_code'] === 'DLX' && $p['guest']['email'] === null);
$event = ['event_id' => 'e1', 'type' => 'reservation.deleted', 'ts' => 1000, 'external_id' => 'tbh-7'];
check('HMS: silinen kayıt ret sayılır, eski ve bozuk bildirim geçmez', TBH\HmsReservations::parse($event, 1000) === ['id' => 7, 'status' => 'lost', 'event' => 'e1', 'ts' => 1000]
    && TBH\HmsReservations::parse($event, 5000) === null && TBH\HmsReservations::parse(['external_id' => '7'] + $event, 1000) === null);
check('HMS: kimliksiz bildirim geçmez', TBH\HmsReservations::parse(['event_id' => ''] + $event, 1000) === null);
foreach (['HMS_API_BASE' => 'https://hms.invalid', 'HMS_API_KEY' => 'test', 'HMS_HOTEL_ID' => 'H1', 'HMS_WEBHOOK_SECRET' => str_repeat('a', 40)] as $k => $v) putenv("$k=$v");
check('rezervasyon: BOOKING_API kapalıyken HMS bilgisi dolu olsa da dışarı talep gitmez', !booking_api() && !TBH\HmsReservations::active());
putenv('BOOKING_API=1');
check('rezervasyon: BOOKING_API=1 bağlantıyı açar', booking_api() && TBH\HmsReservations::active());
foreach (['BOOKING_API', 'HMS_API_BASE', 'HMS_API_KEY', 'HMS_HOTEL_ID', 'HMS_WEBHOOK_SECRET'] as $k) putenv($k);
check('HMS: deneme aralığı artar ve bir saatte kalır', TBH\HmsReservations::retryDelay(1) === 60 && TBH\HmsReservations::retryDelay(4) === 900 && TBH\HmsReservations::retryDelay(25) === 3600);
$conf = TBH\Leads::confirmation(['id' => 7, 'lang' => 'tr', 'name' => 'Ayşe Örnek', 'checkin' => '2027-03-10', 'checkout' => '2027-03-12', 'adults' => 2, 'children' => 1], 'King Oda');
check('onay mesajı: konaklama bilgileri alt alta', str_contains($conf, "\n\nGiriş: 10.03.2027 14:00\nÇıkış: 12.03.2027 12:00\nToplam Gece: 2\nOda Tipi: King Oda\nKişi Sayısı: 2 yetişkin, 1 çocuk\n\n"));
$envFile = tempnam(sys_get_temp_dir(), 'env');
file_put_contents($envFile, "\xEF\xBB\xBFDENEME_ILK=bir\r\n  # yorum=olmaz\r\nDENEME_SON=\"i=ki\"\r\n");
$out = shell_exec('TBH_ENV_FILE=' . escapeshellarg($envFile) . ' ' . PHP_BINARY . ' -r ' . escapeshellarg('require "' . __DIR__ . '/../src/bootstrap.php"; echo env("DENEME_ILK"), "|", env("DENEME_SON"), "|", env("# yorum") ?? "yok";'));
unlink($envFile);
check('.env: Windows düzenleyicisinin BOM ve CRLF izleri ilk satırı bozmaz', $out === 'bir|i=ki|yok');
check('talep tarihleri: eksik, geçmiş, ters, olmayan gün ve uzun konaklama reddedilir', TBH\Api::validStay('2027-03-10', '2027-03-12', '2027-03-10')
    && !TBH\Api::validStay(null, '2027-03-12', '2027-03-01') && !TBH\Api::validStay('2027-02-27', '2027-03-02', '2027-03-01')
    && !TBH\Api::validStay('2027-03-12', '2027-03-12', '2027-03-01') && !TBH\Api::validStay('2027-02-30', '2027-03-05', '2027-02-01')
    && !TBH\Api::validStay('2027-03-01', '2027-06-01', '2027-03-01'));

// --- Yazı metni temizleyicisi ---
$c = [TBH\Html::class, 'clean'];
$post = '<h2>Rota</h2><p>Bir <strong>gün</strong>, <a href="/odalar/">odalar</a> ve <a href="https://maps.example/?a=1&amp;b=2" target="_blank" rel="noopener">harita</a>.</p><img data-media="oda-01"><ul><li>x</li></ul>';
check('temizleyici: geçerli yazı aynen kalır', $c($post) === $post);
$attacks = ['<p/onclick=alert(1)>a</p>', '<p onclick="alert(1)">a</p>', '<a href=javascript:alert(1)>a</a>', '<a href="jav&#x61;script:alert(1)">a</a>', "<a href='java\tscript:alert(1)'>a</a>",
    '<a href="data:text/html,<script>alert(1)</script>">a</a>', '<script>alert(1)</script>', '<img src=x onerror=alert(1)>', '<img data-media="oda-01" src=x onerror=alert(1)>', '<img data-media="x\' onerror=alert(1)">',
    '<svg/onload=alert(1)>', '<iframe src="javascript:alert(1)"></iframe>', '<scr<script>ipt>alert(1)</scr</script>ipt>', '<p title="x" style="background:url(javascript:alert(1))">a</p>', '<a title="&quot; onclick=&quot;alert(1)" href="/x">a</a>', '<p <img onerror=alert(1) src=x>>'];
$bad = array_filter($attacks, function (string $a) use ($c): bool {
    foreach (preg_match_all('/<[a-z][^>]*>/i', $c($a), $m) ? $m[0] : [] as $tag) {
        $bare = preg_replace('/="[^"]*"/', '=', $tag);   // değerlerin dışında kalan kısım: yalnızca izinli öznitelik adları
        if (!preg_match('/^<(p|a|img)( (href|title|data-media)=)*>$/', $bare) || preg_match('/href="\s*(javascript|data)/i', $tag)) return true;
    }
    return false;
});
check('temizleyici: betik, olay ve şema enjeksiyonları geçmez', !$bad);
check('temizleyici: yarım etiket metne çevrilir', $c('3 < 5 <img src=x onerror=alert(1)') === '3 &lt; 5 &lt;img src=x onerror=alert(1)');
check('temizleyici: adres şemaları', TBH\Html::safeUrl('tel:+90') && TBH\Html::safeUrl('/x/') && !TBH\Html::safeUrl('//evil.example') && !TBH\Html::safeUrl('/\evil.example') && !TBH\Html::safeUrl('vbscript:x'));

exit($fail ? 1 : 0);
