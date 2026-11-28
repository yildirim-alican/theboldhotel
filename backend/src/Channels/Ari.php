<?php
declare(strict_types=1);
namespace TBH\Channels;

/**
 * Kalıcı ARI önbelleği (müsaitlik / fiyat). HMS arızasında burası sunulur ve her zaman "bayat" işaretlenir.
 * Güvenlik ilkesi: önbellekten yalnızca KONSERVATİF değer döner — konaklamanın her gecesi için kayıt olmalı
 * ve sonuç, gecelerin en küçük müsaitliğidir (fazla satış riskini azaltır).
 */
final class Ari
{
    public static function maxAgeSeconds(): int { return max(1, (int)env('ARI_MAX_AGE_HOURS', '12')) * 3600; }

    /** @return string[] konaklama geceleri (checkout hariç) */
    public static function nights(string $checkin, string $checkout): array
    {
        $out = [];
        for ($t = strtotime($checkin); $t < strtotime($checkout); $t += 86400) $out[] = date('Y-m-d', $t);
        return $out;
    }

    /** @param array[] $days ['day','available','rate','currency'] */
    public static function store(string $roomId, array $days, string $source, ?int $now = null): void
    {
        $at = date('Y-m-d H:i:s', $now ?? time());
        foreach ($days as $d) {
            q('REPLACE INTO tbh_ari_inventory (room_id, day, source, available, rate, currency, fetched_at) VALUES (?,?,?,?,?,?,?)',
                [$roomId, $d['day'], $source, max(0, (int)$d['available']), $d['rate'] ?? null, $d['currency'] ?? null, $at]);
        }
    }

    /**
     * Saf indirgeme: her gece için en taze kaydı seç; eksik/eski gece varsa null.
     * @param array[] $rows ['day','available','rate','currency','fetched_at'(ts)]
     * @return ?array{available:int,total:?float,currency:?string,as_of:int}
     */
    public static function reduce(array $rows, array $nights, int $now, int $maxAge): ?array
    {
        $best = [];
        foreach ($rows as $r) {
            if ($now - (int)$r['fetched_at'] > $maxAge) continue;
            if (!isset($best[$r['day']]) || $r['fetched_at'] > $best[$r['day']]['fetched_at']) $best[$r['day']] = $r;
        }
        if (!$nights || count(array_intersect_key($best, array_flip($nights))) !== count($nights)) return null;
        $min = PHP_INT_MAX; $asOf = PHP_INT_MAX; $total = 0.0; $priced = true; $cur = null;
        foreach ($nights as $n) {
            $r = $best[$n];
            $min = min($min, (int)$r['available']); $asOf = min($asOf, (int)$r['fetched_at']);
            if ($r['rate'] === null) $priced = false; else { $total += (float)$r['rate']; $cur ??= $r['currency']; }
        }
        return ['available' => $min, 'total' => $priced ? $total : null, 'currency' => $priced ? $cur : null, 'as_of' => $asOf];
    }

    public static function coverage(string $roomId, string $checkin, string $checkout, ?int $now = null): ?array
    {
        $rows = q('SELECT day, available, rate, currency, UNIX_TIMESTAMP(fetched_at) AS fetched_at FROM tbh_ari_inventory WHERE room_id = ? AND day >= ? AND day < ?',
            [$roomId, $checkin, $checkout])->fetchAll();
        return self::reduce($rows, self::nights($checkin, $checkout), $now ?? time(), self::maxAgeSeconds());
    }

    public static function summary(): array
    {
        return q('SELECT room_id, COUNT(*) days, MIN(day) first_day, MAX(day) last_day, MAX(fetched_at) fetched FROM tbh_ari_inventory WHERE day >= CURDATE() GROUP BY room_id ORDER BY room_id')->fetchAll();
    }
}
