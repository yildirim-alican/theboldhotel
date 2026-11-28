<?php
// Kullanım: php bin/migrate.php  — migrations/NNNN_*.sql dosyalarını sırayla, bir kez uygular.
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$pdo = db();
$pdo->exec(file_get_contents(__DIR__ . '/../migrations/0001_init.sql'));
$applied = array_map('intval', array_column(q('SELECT version FROM tbh_schema_version')->fetchAll(), 'version'));
foreach (glob(__DIR__ . '/../migrations/*.sql') as $file) {
    $v = (int)basename($file);
    if (in_array($v, $applied, true)) continue;
    echo "→ " . basename($file) . "\n";
    $pdo->exec(file_get_contents($file));
    q('INSERT IGNORE INTO tbh_schema_version (version, name) VALUES (?, ?)', [$v, basename($file, '.sql')]);
}
echo "Migration tamam. Sürüm: " . q('SELECT MAX(version) FROM tbh_schema_version')->fetchColumn() . "\n";
