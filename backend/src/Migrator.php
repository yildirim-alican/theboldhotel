<?php
declare(strict_types=1);
namespace TBH;

/** migrations/NNNN_*.sql dosyalarını sırayla, bir kez uygular (komut satırı ve panel aynı yolu kullanır). */
final class Migrator
{
    public static function pending(): array
    {
        $applied = array_map('intval', array_column(q('SELECT version FROM tbh_schema_version')->fetchAll(), 'version'));
        return array_values(array_filter(glob(TBH_ROOT . '/migrations/*.sql') ?: [], fn($f) => !in_array((int)basename($f), $applied, true)));
    }

    public static function run(): array
    {
        db()->exec(file_get_contents(TBH_ROOT . '/migrations/0001_init.sql'));
        $done = [];
        foreach (self::pending() as $file) {
            db()->exec(file_get_contents($file));
            q('INSERT IGNORE INTO tbh_schema_version (version, name) VALUES (?, ?)', [(int)basename($file), basename($file, '.sql')]);
            $done[] = basename($file);
        }
        return $done;
    }
}
