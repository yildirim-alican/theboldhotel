<?php
// Günlük cron (cPanel > Cron Jobs):  15 4 * * *  php /home/<user>/tbh-backend/cron/daily.php
// 1) GSC senkronu  2) MySQL yedeği  3) KVKK anonimleştirme  4) eski rate-limit kayıtları
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$log = fn(string $m) => print(date('c') . " $m\n");

// 1) Search Console (GSC verisi ~3 gün gecikmeli; son 5 günü yeniden çek)
try {
    if (env('GSC_SERVICE_ACCOUNT_FILE')) $log('GSC satır: ' . TBH\Gsc::sync(date('Y-m-d', strtotime('-5 days')), date('Y-m-d', strtotime('-2 days'))));
} catch (Throwable $e) { $log('GSC hata: ' . $e->getMessage()); }

// 2) Yedek: mysqldump (hosting'de mevcutsa) → BACKUP_DIR, 30 gün saklama
$dir = env('BACKUP_DIR', TBH_ROOT . '/../tbh-backups');
if (!is_dir($dir)) @mkdir($dir, 0750, true);
$file = "$dir/db-" . date('Ymd-His') . '.sql.gz';
$sql = "$file.tmp";
// Döküm önce dosyaya yazılır: boru hattında (| gzip) mysqldump hatası görünmez ve boş yedek "alındı" sayılırdı
$cmd = sprintf('mysqldump --single-transaction --no-tablespaces --default-character-set=utf8mb4 -h%s -P%s -u%s --result-file=%s %s',
    escapeshellarg(env('DB_HOST', '127.0.0.1')), escapeshellarg(env('DB_PORT', '3306')), escapeshellarg(env('DB_USER', 'root')), escapeshellarg($sql), escapeshellarg(env('DB_NAME', 'theboldhotel')));
putenv('MYSQL_PWD=' . env('DB_PASS', ''));
$old_umask = umask(0077);   // yedek yalnızca sahibi tarafından okunur
exec($cmd, $o, $code);
$done = $code === 0 && is_file($sql) && filesize($sql) > 0 && ($gz = gzopen($file, 'wb9')) !== false;
if ($done) {
    $in = fopen($sql, 'rb');
    while (!feof($in)) gzwrite($gz, (string)fread($in, 1 << 20));
    fclose($in);
    gzclose($gz);
}
if (is_file($sql)) unlink($sql);
umask($old_umask);
if ($done) $log("Yedek: $file");
else {
    $log("Yedek alınamadı (kod $code) — hosting panelinin yedek özelliğini kullanın.");
    if ($to = env('SECURITY_ALERT_TO')) { try { TBH\Mailer::send((string)$to, '[The Bold Hotel] Veritabanı yedeği alınamadı', "Günlük yedek başarısız oldu (kod $code). Sunucudaki cron günlüğüne bakın."); } catch (Throwable $e) { $log('Uyarı e-postası gönderilemedi: ' . $e->getMessage()); } }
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

// 5) Güvenlik günlükleri: giriş denemeleri 180 gün, oturum kayıtları 90 gün; security.log 5 MB'ı aşarsa döndür (5 arşiv)
q('DELETE FROM tbh_login_attempts WHERE created_at < NOW() - INTERVAL 180 DAY');
q('DELETE FROM tbh_user_sessions WHERE (revoked_at IS NOT NULL AND revoked_at < NOW() - INTERVAL 90 DAY) OR last_seen_at < NOW() - INTERVAL 90 DAY');
$sl = TBH_ROOT . '/storage/security.log';
if (is_file($sl) && filesize($sl) > 5 * 1024 * 1024) {
    for ($i = 4; $i >= 1; $i--) if (is_file("$sl.$i")) @rename("$sl.$i", "$sl." . ($i + 1));
    @rename($sl, "$sl.1");
    @touch($sl); @chmod($sl, 0600);
}
