<?php
declare(strict_types=1);
namespace TBH\Channels;

/**
 * Devre kesici — saf fonksiyonlar (DB/zaman bağımsız, test edilebilir).
 * Durum: ['state' => 'closed'|'open'|'half_open', 'failures' => int, 'opened_at' => ?int]
 *   closed    : normal; ardışık hata eşiğe ulaşınca open
 *   open      : çağrı yapılmaz; bekleme süresi dolunca half_open (deneme)
 *   half_open : deneme başarılıysa closed, başarısızsa tekrar open
 * Not: half_open'da eşzamanlı birkaç istek birden deneme yapabilir; bu kabul edilen basitleştirmedir.
 */
final class CircuitBreaker
{
    public const THRESHOLD = 3;
    public const COOLDOWN = 60;

    public static function fresh(): array { return ['state' => 'closed', 'failures' => 0, 'opened_at' => null]; }

    /** @return array{0: bool, 1: array} [çağrıya izin var mı, yeni durum] */
    public static function allow(array $s, int $now, int $cooldown = self::COOLDOWN): array
    {
        if ($s['state'] === 'open') {
            if ($now - (int)$s['opened_at'] >= $cooldown) { $s['state'] = 'half_open'; return [true, $s]; }
            return [false, $s];
        }
        return [true, $s];
    }

    public static function success(array $s): array { return self::fresh(); }

    public static function failure(array $s, int $now, int $threshold = self::THRESHOLD): array
    {
        $s['failures'] = (int)$s['failures'] + 1;
        if ($s['state'] === 'half_open' || $s['failures'] >= $threshold) { $s['state'] = 'open'; $s['opened_at'] = $now; }
        return $s;
    }
}
