<?php
// İlk kurulum: ön yüz seed verisini (site.json + media.json) veritabanına aktarır,
// mevcut sitedeki bilinen kırık linkler için 301/410 kayıtlarını ve hedef sorguları ekler.
// Kullanım: php bin/import-seed.php [frontend/src/data/seed]
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require_cli();

$dir = $argv[1] ?? TBH\Seed::defaultDir();
if (!$dir || !is_file("$dir/site.json")) { fwrite(STDERR, "Seed klasörü bulunamadı: " . ($dir ?: "-") . "\n"); exit(1); }
echo TBH\Seed::import($dir) . "\n";
