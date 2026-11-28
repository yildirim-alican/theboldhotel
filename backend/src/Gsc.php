<?php
declare(strict_types=1);
namespace TBH;

/**
 * Google Search Console API (service account, JWT RS256 — harici kütüphane gerektirmez).
 * Kurulum: Google Cloud'da service account oluşturun, JSON anahtarını GSC_SERVICE_ACCOUNT_FILE yoluna koyun
 * (web kökü dışında) ve service account e-postasını Search Console mülküne "Tam" kullanıcı olarak ekleyin.
 */
final class Gsc
{
    private const SCOPE = 'https://www.googleapis.com/auth/webmasters';

    private static function token(): string
    {
        $file = env('GSC_SERVICE_ACCOUNT_FILE');
        if (!$file || !is_file($file)) throw new \RuntimeException('GSC_SERVICE_ACCOUNT_FILE tanımlı değil.');
        $sa = json_decode(file_get_contents($file), true);
        $b64 = fn(string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $now = time();
        $head = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = $b64(json_encode(['iss' => $sa['client_email'], 'scope' => self::SCOPE, 'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600]));
        openssl_sign("$head.$claim", $sig, $sa['private_key'], 'sha256WithRSAEncryption');
        $res = self::http('https://oauth2.googleapis.com/token', ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => "$head.$claim." . $b64($sig)], null, true);
        return $res['access_token'] ?? throw new \RuntimeException('GSC token alınamadı: ' . json_encode($res));
    }

    private static function http(string $url, ?array $body, ?string $token, bool $form = false, string $method = 'POST'): array
    {
        $ch = curl_init($url);
        $headers = $token ? ["Authorization: Bearer $token"] : [];
        if ($body !== null) {
            $headers[] = $form ? 'Content-Type: application/x-www-form-urlencoded' : 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, $form ? http_build_query($body) : json_encode($body));
        }
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $body === null && $method === 'POST' ? 'GET' : $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 30]);
        $raw = curl_exec($ch);
        return json_decode((string)$raw, true) ?: [];
    }

    private static function property(): string
    {
        return env('GSC_PROPERTY', 'sc-domain:theboldhotel.com');
    }

    /** Günlük performansı tbh_gsc_metrics'e yazar (sayfa × sorgu × ülke × cihaz). */
    public static function sync(string $start, string $end): int
    {
        $token = self::token();
        $url = 'https://searchconsole.googleapis.com/webmasters/v3/sites/' . rawurlencode(self::property()) . '/searchAnalytics/query';
        $rows = 0; $startRow = 0;
        do {
            $res = self::http($url, ['startDate' => $start, 'endDate' => $end, 'dimensions' => ['date', 'page', 'query', 'country', 'device'], 'rowLimit' => 25000, 'startRow' => $startRow, 'dataState' => 'final'], $token);
            foreach ($res['rows'] ?? [] as $r) {
                [$date, $page, $query, $country, $device] = $r['keys'];
                q('REPLACE INTO tbh_gsc_metrics (`date`, page, query, country, device, clicks, impressions, ctr, position) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$date, mb_substr($page, 0, 500), mb_substr($query, 0, 250), strtoupper($country), strtolower($device), $r['clicks'], $r['impressions'], $r['ctr'], $r['position']]);
                $rows++;
            }
            $startRow += 25000;
        } while (count($res['rows'] ?? []) === 25000);
        return $rows;
    }

    public static function submitSitemap(string $sitemapUrl): bool
    {
        $url = 'https://searchconsole.googleapis.com/webmasters/v3/sites/' . rawurlencode(self::property()) . '/sitemaps/' . rawurlencode($sitemapUrl);
        self::http($url, [], self::token(), false, 'PUT');
        return true;
    }

    public static function inspect(string $pageUrl): array
    {
        return self::http('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', ['inspectionUrl' => $pageUrl, 'siteUrl' => self::property(), 'languageCode' => 'tr'], self::token());
    }
}
