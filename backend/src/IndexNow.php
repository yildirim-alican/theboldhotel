<?php
declare(strict_types=1);
namespace TBH;

/** IndexNow: Bing, Yandex, Naver, Seznam'a değişen URL'leri anında bildirir. Anahtar dosyası: /<INDEXNOW_KEY>.txt */
final class IndexNow
{
    public static function submit(array $urls): bool
    {
        $key = env('INDEXNOW_KEY');
        $site = rtrim(env('SITE_URL', 'https://www.theboldhotel.com'), '/');
        if (!$key || !$urls) return false;
        $urls = array_values(array_filter($urls, fn($u) => is_string($u) && str_starts_with($u, $site)));
        if (!$urls) return false;
        $ch = curl_init('https://api.indexnow.org/indexnow');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
            CURLOPT_POSTFIELDS => json_encode(['host' => parse_url($site, PHP_URL_HOST), 'key' => $key, 'keyLocation' => "$site/$key.txt", 'urlList' => array_slice($urls, 0, 10000)]),
        ]);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        audit('indexnow', 'urls', null, null, ['count' => count($urls), 'http' => $code]);
        return $code >= 200 && $code < 300;
    }
}
