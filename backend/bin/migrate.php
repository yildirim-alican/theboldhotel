<?php
// Kullanım: php bin/migrate.php  (SSH yoksa aynı işlem Panel > Yayın ekranındaki düğmeyle yapılır)
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require_cli();

foreach (TBH\Migrator::run() as $name) echo "→ $name\n";
echo "Migration tamam. Sürüm: " . q('SELECT MAX(version) FROM tbh_schema_version')->fetchColumn() . "\n";
