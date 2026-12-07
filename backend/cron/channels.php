<?php
// Dakikalık cron (cPanel > Cron Jobs):  * * * * *  php /home/<user>/tbh-backend/cron/channels.php
// Bekleyen rezervasyon taleplerini HMS'ye iletir; senkron kuyruğunu çalıştırır: HMS'ten ARI önbelleği çekimi ve devre kesici sağlık yoklaması.
// Aynı anda iki kopya çalışmasın diye dosya kilidi kullanılır.
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$lock = fopen(sys_get_temp_dir() . '/tbh-channels.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) exit(0);

try {
    if ($n = TBH\HmsReservations::flush()) echo date('c') . " hms: $n talep iletildi\n";
    TBH\Channels\Worker::schedule();
    $s = TBH\Channels\Worker::work(20);
    if ($s['done'] || $s['failed'] || $s['retry']) echo date('c') . " channels: done={$s['done']} retry={$s['retry']} failed={$s['failed']}\n";
} catch (Throwable $e) {
    fwrite(STDERR, date('c') . ' channels hata: ' . $e->getMessage() . "\n");
    exit(1);
}
