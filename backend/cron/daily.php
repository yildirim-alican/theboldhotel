<?php
// Günlük cron (cPanel > Cron Jobs):  15 4 * * *  /usr/local/bin/php ~/tbh-backend/cron/daily.php >> ~/tbh-backend/storage/cron.log 2>&1
// Ayrıntı: docs/cpanel-kurulum.md
// 1) GSC senkronu  2) MySQL yedeği  3) KVKK anonimleştirme  4) eski rate-limit kayıtları
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require_cli();

$log = fn(string $m) => print(date('c') . " $m\n");

// 1) Search Console (GSC verisi ~3 gün gecikmeli; son 5 günü yeniden çek)
try {
    if (env('GSC_SERVICE_ACCOUNT_FILE')) $log('GSC satır: ' . TBH\Gsc::sync(date('Y-m-d', strtotime('-5 days')), date('Y-m-d', strtotime('-2 days'))));
} catch (Throwable $e) { $log('GSC hata: ' . $e->getMessage()); }

// 2) Yedek: mysqldump, exec() kapalı paylaşımlı hostingde PHP ile döküm → BACKUP_DIR, 30 gün saklama
harden_permissions();
$dir = backup_dir();
if (!is_dir($dir)) @mkdir($dir, 0750, true);
$file = "$dir/db-" . date('Ymd-His') . '.sql.gz';
$res = TBH\Backup::dump($file);
if ($res['ok']) $log("Yedek ({$res['method']}): $file");
else {
    $log('Yedek alınamadı: ' . $res['error'] . ' — cPanel > Yedekleme ile elle yedek alın.');
    if ($to = env('SECURITY_ALERT_TO')) { try { TBH\Mailer::send((string)$to, '[The Bold Hotel] Veritabanı yedeği alınamadı', "Günlük yedek başarısız oldu: {$res['error']}. Sunucudaki cron günlüğüne bakın."); } catch (Throwable $e) { $log('Uyarı e-postası gönderilemedi: ' . $e->getMessage()); } }
}
foreach (glob("$dir/db-*.sql.gz") as $old) if (filemtime($old) < strtotime('-30 days')) unlink($old);

// Panelden yüklenen fotoğraflar yedek klasörüne kopyalanır
if (!is_dir("$dir/uploads")) @mkdir("$dir/uploads", 0750, true);
foreach (glob(TBH_ROOT . '/storage/uploads/*.jpg') ?: [] as $photo) if (!is_file("$dir/uploads/" . basename($photo))) @copy($photo, "$dir/uploads/" . basename($photo));

// 3) KVKK: 2 yıldan eski talepleri anonimleştir
$n = q("UPDATE tbh_leads SET name = 'Anonim', contact = '-', email = NULL, company = NULL, payload = NULL, notes = NULL, ip_hash = NULL, anonymized_at = NOW()
        WHERE anonymized_at IS NULL AND created_at < NOW() - INTERVAL 2 YEAR")->rowCount();
$log("Anonimleştirilen talep: $n");

// 4) Temizlik
q('DELETE FROM tbh_rate_limits WHERE window_start < NOW() - INTERVAL 1 DAY');
q('DELETE FROM tbh_not_found_log WHERE last_seen < NOW() - INTERVAL 180 DAY AND hits < 3');
q("DELETE FROM tbh_sync_jobs WHERE status IN ('done','failed') AND created_at < NOW() - INTERVAL 30 DAY");
foreach (glob(storage_path('cache') . '/avail-*') ?: [] as $c) if (filemtime($c) < time() - 3600) @unlink($c);

// 5) Güvenlik günlükleri: giriş denemeleri 180 gün, oturum kayıtları 90 gün; security.log 5 MB'ı aşarsa döndür (5 arşiv)
q('DELETE FROM tbh_login_attempts WHERE created_at < NOW() - INTERVAL 180 DAY');
q('DELETE FROM tbh_user_sessions WHERE (revoked_at IS NOT NULL AND revoked_at < NOW() - INTERVAL 90 DAY) OR last_seen_at < NOW() - INTERVAL 90 DAY');
$sl = TBH_ROOT . '/storage/security.log';
if (is_file($sl) && filesize($sl) > 5 * 1024 * 1024) {
    for ($i = 4; $i >= 1; $i--) if (is_file("$sl.$i")) @rename("$sl.$i", "$sl." . ($i + 1));
    @rename($sl, "$sl.1");
    @touch($sl); @chmod($sl, 0600);
}

cron_heartbeat('daily');
