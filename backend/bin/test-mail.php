<?php
// Kullanım: php bin/test-mail.php [alıcı]
// .env içindeki MAIL_* / SMTP_* ayarlarını sınar. Alıcı verilmezse LEAD_NOTIFY_TO kullanılır.
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
require_cli();

$to = $argv[1] ?? env('LEAD_NOTIFY_TO');
if (!$to) { fwrite(STDERR, "Alıcı yok. Kullanım: php bin/test-mail.php <alıcı>\n"); exit(1); }
echo 'Taşıma: ' . (env('MAIL_TRANSPORT', 'mail')) . ' · Gönderen: ' . TBH\Mailer::fromAddress() . ' · Alıcı: ' . $to . "\n";
try {
    TBH\Mailer::send($to, '[The Bold] E-posta testi', "Bu ileti panel e-posta ayarlarını sınamak için gönderildi.\nTarih: " . date('c') . "\nÇalışıyorsa bir işlem gerekmez.", null);
    echo "Gönderildi (taşıma hata vermedi). Posta kutusunu ve gereksiz (spam) klasörünü kontrol edin.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'HATA: ' . $e->getMessage() . "\n");
    exit(1);
}
