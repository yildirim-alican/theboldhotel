<?php
declare(strict_types=1);
namespace TBH;

/**
 * Veritabanı yedeği. Önce mysqldump denenir; paylaşımlı hostingde exec() kapalıysa ya da mysqldump yoksa
 * aynı döküm PHP (PDO) ile üretilir. Çıktı gzip'li SQL'dir ve phpMyAdmin > İçe Aktar ile geri yüklenebilir.
 */
final class Backup
{
    /** @return array{ok: bool, method: string, error: ?string} */
    public static function dump(string $gzFile): array
    {
        $old = umask(0077);   // yedek yalnızca sahibi tarafından okunur
        try {
            $error = null;
            if (self::canExec()) {
                [$ok, $error] = self::mysqldump($gzFile);
                if ($ok) return ['ok' => true, 'method' => 'mysqldump', 'error' => null];
            }
            try {
                self::pdoDump($gzFile);
                return ['ok' => true, 'method' => 'php', 'error' => null];
            } catch (\Throwable $e) {
                @unlink($gzFile);
                return ['ok' => false, 'method' => 'php', 'error' => trim(($error ? "$error; " : '') . $e->getMessage())];
            }
        } finally {
            umask($old);
        }
    }

    private static function canExec(): bool
    {
        if (!function_exists('exec')) return false;
        $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        return !in_array('exec', $disabled, true);
    }

    /** @return array{0: bool, 1: ?string} */
    private static function mysqldump(string $gzFile): array
    {
        $sql = "$gzFile.tmp";
        // Döküm önce dosyaya yazılır: boru hattında (| gzip) mysqldump hatası görünmez ve boş yedek "alındı" sayılırdı
        $cmd = sprintf('mysqldump --single-transaction --no-tablespaces --skip-triggers --default-character-set=utf8mb4 -h%s -P%s -u%s --result-file=%s %s 2>&1',
            escapeshellarg((string)env('DB_HOST', '127.0.0.1')), escapeshellarg((string)env('DB_PORT', '3306')), escapeshellarg((string)env('DB_USER', 'root')),
            escapeshellarg($sql), escapeshellarg((string)env('DB_NAME', 'theboldhotel')));
        putenv('MYSQL_PWD=' . env('DB_PASS', ''));
        @exec($cmd, $out, $code);
        putenv('MYSQL_PWD');
        $ok = $code === 0 && is_file($sql) && filesize($sql) > 0;
        if ($ok) $ok = self::gzipFile($sql, $gzFile);
        @unlink($sql);
        return [$ok, $ok ? null : 'mysqldump (kod ' . $code . ')'];
    }

    private static function gzipFile(string $src, string $gzFile): bool
    {
        $gz = gzopen($gzFile, 'wb9');
        $in = fopen($src, 'rb');
        if (!$gz || !$in) return false;
        while (!feof($in)) gzwrite($gz, (string)fread($in, 1 << 20));
        fclose($in);
        return gzclose($gz);
    }

    /** exec() olmadan: tablo yapıları SHOW CREATE TABLE ile, veriler toplu INSERT satırlarıyla. */
    private static function pdoDump(string $gzFile): void
    {
        $tmp = "$gzFile.part";
        $gz = gzopen($tmp, 'wb9');
        if (!$gz) throw new \RuntimeException('yedek dosyası açılamadı: ' . $gzFile);
        $pdo = db();
        $w = fn(string $s) => gzwrite($gz, $s);
        $w("-- The Bold Hotel veritabanı yedeği (" . date('c') . ")\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_NUM);
        foreach ($tables as [$table]) {
            $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`')->fetch(\PDO::FETCH_NUM)[1];
            $w("DROP TABLE IF EXISTS `$table`;\n$create;\n\n");
            // Büyük tablolar belleğe alınmadan satır satır okunur
            $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
            $rows = $pdo->query('SELECT * FROM `' . str_replace('`', '``', $table) . '`', \PDO::FETCH_NUM);
            $batch = [];
            $size = 0;
            foreach ($rows as $row) {
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $row);
                $line = '(' . implode(',', $vals) . ')';
                $batch[] = $line;
                $size += strlen($line);
                if ($size > 512 * 1024) { $w("INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n"); $batch = []; $size = 0; }
            }
            $rows->closeCursor();
            $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
            if ($batch) $w("INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n");
            $w("\n");
        }
        $w("SET FOREIGN_KEY_CHECKS=1;\n");
        if (!gzclose($gz) || !rename($tmp, $gzFile)) { @unlink($tmp); throw new \RuntimeException('yedek dosyası yazılamadı'); }
    }
}
