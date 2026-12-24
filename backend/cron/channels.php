<?php
// Cron (cPanel > Cron Jobs), 1–5 dakikada bir:  */2 * * * *  /usr/local/bin/php ~/tbh-backend/cron/channels.php >> ~/tbh-backend/storage/cron.log 2>&1
// Kalıcı süreç (worker) yoktur: her çalıştırma kısa bir parti iş yapıp çıkar; süre sınırı aşılmaz.
// Bekleyen rezervasyon taleplerini HMS'ye iletir; senkron kuyruğunu çalıştırır: HMS'ten ARI önbelleği çekimi ve devre kesici sağlık yoklaması.
// Aynı anda iki kopya çalışmasın diye dosya kilidi kullanılır.
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require_cli();
if (!booking_api()) exit(0);   // dış rezervasyon bağlantısı kapalı
set_time_limit(110);   // sonraki tetiklemeyle üst üste binmesin; kilit zaten ikinci kopyayı durdurur

$lock = fopen(storage_path('cron') . '/channels.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) exit(0);

try {
    if ($n = TBH\HmsReservations::flush()) echo date('c') . " hms: $n talep iletildi\n";
    TBH\Channels\Worker::schedule();
    $s = TBH\Channels\Worker::work(20);
    if ($s['done'] || $s['failed'] || $s['retry']) echo date('c') . " channels: done={$s['done']} retry={$s['retry']} failed={$s['failed']}\n";
    cron_heartbeat('channels');
} catch (Throwable $e) {
    fwrite(STDERR, date('c') . ' channels hata: ' . $e->getMessage() . "\n");
    exit(1);
}
