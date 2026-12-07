<?php
declare(strict_types=1);
namespace TBH;

/** Yayın durumu. Panel siteyi derlemez: paket bilgisayarda hazırlanır (npm run paket) ve FTP ile yüklenir. */
final class Publish
{
    /** Sunucudaki paketin hazırlanma zamanı (public_html/paket.json); paket yoksa null. */
    public static function built(): ?string
    {
        $info = json_decode((string)@file_get_contents(public_dir() . '/paket.json'), true);
        $time = isset($info['built']) ? strtotime((string)$info['built']) : false;
        return $time ? date('Y-m-d H:i:s', $time) : null;
    }

    /** Paketten sonra yapılan, siteyi etkileyen değişiklik sayısı. */
    public static function pendingChanges(): int
    {
        $built = self::built();
        if (!$built) return 0;
        return (int)q("SELECT COUNT(*) FROM tbh_audit_log WHERE created_at > ? AND entity IN ('amenity','faq','landmark','language','media','page','place','post','redirect','room','setting','integration')", [$built])->fetchColumn();
    }

    /** Yüklenen paketteki adresleri IndexNow'a bildirir; anahtar dosyası yoksa yazar. */
    public static function notifySearchEngines(): array
    {
        $key = (string)env('INDEXNOW_KEY');
        preg_match_all('#<loc>([^<]+)</loc>#', (string)@file_get_contents(public_dir() . '/sitemap-pages.xml'), $m);
        if (!preg_match('/^[a-f0-9]{16,64}$/i', $key) || !$m[1]) return [false, 'Bildirim için yayın paketi yüklenmiş ve arama anahtarı tanımlı olmalı.'];
        if (!is_file(public_dir() . "/$key.txt")) @file_put_contents(public_dir() . "/$key.txt", $key);
        return IndexNow::submit($m[1]) ? [true, count($m[1]) . ' adres arama motorlarına bildirildi.'] : [false, 'Arama motorları bildirimi kabul etmedi; daha sonra yeniden deneyin.'];
    }
}
