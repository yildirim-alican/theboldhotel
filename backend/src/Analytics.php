<?php
declare(strict_types=1);
namespace TBH;

/**
 * Ziyaretçi raporu: Google Analytics 4 Data API (salt okunur). Panel kendi sayacını tutmaz;
 * rakamlar Google'dan gelir ve bir saat önbellekte kalır.
 */
final class Analytics
{
    public const PERIODS = ['gun' => ['Günlük', 'Son 30 gün'], 'hafta' => ['Haftalık', 'Son 12 hafta'], 'ay' => ['Aylık', 'Son 12 ay'], 'yil' => ['Yıllık', 'Son 5 yıl']];
    private const TTL = 3600;
    private const MONTHS = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];

    /** @return array<string,array{0:bool,1:string}> kurulum adımı => [tamam mı, açıklama] */
    public static function setup(): array
    {
        return [
            'tag' => [(Integrations::config('ga4')['measurement_id'] ?? '') !== '' || (Integrations::config('gtm')['container_id'] ?? '') !== '', 'Siteye ölçüm etiketi ekleyin (GA4 ölçüm kimliği veya Tag Manager).'],
            'property' => [(Integrations::config('ga4')['property_id'] ?? '') !== '', 'Google Analytics mülk kimliğini girin.'],
            'account' => [Integrations::row('google_oauth')['status'] !== 'disconnected', 'Google hesabını salt okunur izinle bağlayın.'],
        ];
    }

    public static function ready(): bool
    {
        $s = self::setup();
        return $s['property'][0] && $s['account'][0];
    }

    /** Dönemin tarih aralığı ve grafik dilimleri. @return array{from:string,to:string,prevFrom:string,prevTo:string,dimension:string,buckets:array<string,string>} */
    public static function range(string $period, ?\DateTimeImmutable $today = null): array
    {
        $today ??= new \DateTimeImmutable('today');
        $buckets = [];
        if ($period === 'hafta') {
            $from = $today->modify('monday this week')->modify('-11 weeks');
            for ($d = $from; $d <= $today; $d = $d->modify('+1 week')) $buckets[$d->format('oW')] = $d->format('d.m');
            $dimension = 'isoYearIsoWeek';
        } elseif ($period === 'ay') {
            $from = $today->modify('first day of this month')->modify('-11 months');
            for ($d = $from; $d <= $today; $d = $d->modify('+1 month')) $buckets[$d->format('Ym')] = self::MONTHS[(int)$d->format('n') - 1] . ' ' . $d->format('y');
            $dimension = 'yearMonth';
        } elseif ($period === 'yil') {
            $from = $today->setDate((int)$today->format('Y') - 4, 1, 1);
            for ($d = $from; $d <= $today; $d = $d->modify('+1 year')) $buckets[$d->format('Y')] = $d->format('Y');
            $dimension = 'year';
        } else {
            $from = $today->modify('-29 days');
            for ($d = $from; $d <= $today; $d = $d->modify('+1 day')) $buckets[$d->format('Ymd')] = $d->format('d.m');
            $dimension = 'date';
        }
        $days = (int)$from->diff($today)->days + 1;
        return ['from' => $from->format('Y-m-d'), 'to' => $today->format('Y-m-d'), 'prevFrom' => $from->modify("-$days days")->format('Y-m-d'), 'prevTo' => $from->modify('-1 day')->format('Y-m-d'), 'dimension' => $dimension, 'buckets' => $buckets];
    }

    /** @param callable(array):array $batch en fazla 5 raporluk istek listesini çalıştırır */
    public static function build(string $period, callable $batch): array
    {
        $r = self::range($period);
        $now = [['startDate' => $r['from'], 'endDate' => $r['to']]];
        $totals = ['activeUsers', 'sessions', 'screenPageViews', 'averageSessionDuration'];
        $req = fn(array $dims, array $metrics, array $dates, int $limit = 0, bool $top = true) => array_filter([
            'dateRanges' => $dates,
            'dimensions' => array_map(fn($d) => ['name' => $d], $dims),
            'metrics' => array_map(fn($m) => ['name' => $m], $metrics),
            'orderBys' => $dims && $top ? [['metric' => ['metricName' => $metrics[0]], 'desc' => true]] : null,
            'limit' => $limit ?: null,
        ]);
        $a = $batch([
            $req([$r['dimension']], ['activeUsers', 'screenPageViews'], $now, 400, false),
            $req([], $totals, $now),
            $req([], $totals, [['startDate' => $r['prevFrom'], 'endDate' => $r['prevTo']]]),
            $req(['countryId', 'country'], ['activeUsers'], $now, 10),
            $req(['city', 'country'], ['activeUsers'], $now, 10),
        ]);
        $b = $batch([
            $req(['pagePath'], ['screenPageViews', 'activeUsers'], $now, 15),
            $req(['sessionDefaultChannelGroup'], ['sessions'], $now, 8),
            $req(['deviceCategory'], ['activeUsers'], $now, 5),
        ]);
        $rows = fn(array $report) => array_map(fn($row) => [
            array_column($row['dimensionValues'] ?? [], 'value'),
            array_map('floatval', array_column($row['metricValues'] ?? [], 'value')),
        ], $report['rows'] ?? []);

        $series = [];
        foreach ($r['buckets'] as $key => $label) $series[$key] = ['label' => $label, 'users' => 0, 'views' => 0];
        foreach ($rows($a[0] ?? []) as [$d, $m]) if (isset($series[$d[0]])) { $series[$d[0]]['users'] = (int)$m[0]; $series[$d[0]]['views'] = (int)$m[1]; }
        $sum = fn(array $report) => array_combine(['users', 'sessions', 'views', 'duration'], array_map(fn($i) => (int)round($rows($report)[0][1][$i] ?? 0), [0, 1, 2, 3]));
        $channels = ['Direct' => 'Doğrudan', 'Organic Search' => 'Arama motoru', 'Organic Social' => 'Sosyal medya', 'Referral' => 'Başka siteden', 'Paid Search' => 'Arama reklamı', 'Paid Social' => 'Sosyal reklam', 'Email' => 'E-posta', 'Unassigned' => 'Belirsiz', 'Display' => 'Görüntülü reklam', 'Organic Maps' => 'Haritalar'];
        $devices = ['mobile' => 'Telefon', 'desktop' => 'Bilgisayar', 'tablet' => 'Tablet', 'smart tv' => 'TV'];
        // Sunucuda intl yoksa sık gelen ülkeler için Türkçe ad listesi kullanılır.
        $names = ['TR' => 'Türkiye', 'DE' => 'Almanya', 'GB' => 'Birleşik Krallık', 'US' => 'Amerika Birleşik Devletleri', 'RU' => 'Rusya', 'SA' => 'Suudi Arabistan', 'AE' => 'Birleşik Arap Emirlikleri', 'IQ' => 'Irak', 'IR' => 'İran', 'AZ' => 'Azerbaycan', 'FR' => 'Fransa', 'IT' => 'İtalya', 'ES' => 'İspanya', 'NL' => 'Hollanda', 'UA' => 'Ukrayna', 'KZ' => 'Kazakistan', 'GE' => 'Gürcistan', 'BG' => 'Bulgaristan', 'GR' => 'Yunanistan', 'EG' => 'Mısır', 'KW' => 'Kuveyt', 'QA' => 'Katar', 'JO' => 'Ürdün', 'LB' => 'Lübnan', 'CN' => 'Çin', 'IN' => 'Hindistan', 'PK' => 'Pakistan', 'UZ' => 'Özbekistan', 'AT' => 'Avusturya', 'BE' => 'Belçika', 'CH' => 'İsviçre', 'SE' => 'İsveç', 'PL' => 'Polonya', 'RO' => 'Romanya', 'MA' => 'Fas', 'DZ' => 'Cezayir', 'LY' => 'Libya', 'CA' => 'Kanada', 'JP' => 'Japonya', 'KR' => 'Güney Kore'];
        $country = fn(string $id, string $name) => $names[$id] ?? ($name === '(not set)' ? 'Bilinmiyor' : (class_exists(\Locale::class) && preg_match('/^[A-Z]{2}$/', $id) ? \Locale::getDisplayRegion("-$id", 'tr') : $name));

        return [
            'series' => array_values($series), 'totals' => $sum($a[1] ?? []), 'previous' => $sum($a[2] ?? []),
            'countries' => array_map(fn($x) => [$country($x[0][0], $x[0][1]), (int)$x[1][0]], $rows($a[3] ?? [])),
            'cities' => array_map(fn($x) => [($x[0][0] === '(not set)' ? 'Bilinmiyor' : $x[0][0]) . ' · ' . $x[0][1], (int)$x[1][0]], $rows($a[4] ?? [])),
            'pages' => array_map(fn($x) => [$x[0][0], (int)$x[1][0], (int)$x[1][1]], $rows($b[0] ?? [])),
            'sources' => array_map(fn($x) => [$channels[$x[0][0]] ?? $x[0][0], (int)$x[1][0]], $rows($b[1] ?? [])),
            'devices' => array_map(fn($x) => [$devices[$x[0][0]] ?? $x[0][0], (int)$x[1][0]], $rows($b[2] ?? [])),
            'fetched' => time(),
        ];
    }

    /** @return array{data:?array,error:?string} Hata olursa son başarılı rapor gösterilmeye devam eder. */
    public static function report(string $period, bool $refresh = false): array
    {
        if (!self::ready()) return ['data' => null, 'error' => null];
        $property = (string)Integrations::config('ga4')['property_id'];
        $file = TBH_ROOT . "/storage/ga-$property-$period.json";
        $cached = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        if ($cached && !$refresh && time() - $cached['fetched'] < self::TTL) return ['data' => $cached, 'error' => null];
        try {
            $token = Integrations::googleAccessToken();
            $data = self::build($period, function (array $requests) use ($property, $token): array {
                $ch = curl_init("https://analyticsdata.googleapis.com/v1beta/properties/$property:batchRunReports");
                curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['requests' => $requests]), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12,
                    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json']]);
                $body = curl_exec($ch);
                $res = json_decode((string)$body, true);
                if ($body === false || curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) throw new \RuntimeException($res['error']['message'] ?? 'Google Analytics yanıt vermedi.');
                return $res['reports'] ?? [];
            });
            @file_put_contents($file, json_encode($data), LOCK_EX);
            return ['data' => $data, 'error' => null];
        } catch (\Throwable $e) {
            security_log('analytics_error', ['message' => mb_substr($e->getMessage(), 0, 250)]);
            return ['data' => $cached, 'error' => 'Google Analytics verisi alınamadı. Bağlantılar ekranında hesabı ve mülk kimliğini kontrol edin.'];
        }
    }

    /** Önceki döneme göre yüzde değişim; önceki dönem boşsa null. */
    public static function change(int $now, int $before): ?int { return $before > 0 ? (int)round(($now - $before) / $before * 100) : null; }
}
