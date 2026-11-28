<?php
declare(strict_types=1);
namespace TBH\Channels;

use TBH\Availability\{Provider, Service};

/**
 * Senkron kuyruğu. Paylaşımlı hosting'de daemon yok: cron her dakika `php cron/channels.php` çalıştırır.
 *   ari_pull     birincil kanaldan (HMS) gece bazlı müsaitlik/fiyat çeker → ARI önbelleği
 *   health_probe devre kesici açıkken birincil kanalı yoklar; başarılıysa kapanır
 * Hatalı işler üstel geri çekilmeyle yeniden denenir (en fazla MAX_ATTEMPTS).
 */
final class Worker
{
    public const MAX_ATTEMPTS = 6;
    public const CHUNK_DAYS = 10;
    public const HORIZON_DAYS = 30;
    public const PULL_EVERY = 1500; // sn

    public static function backoff(int $attempts): int { return min(3600, 60 * (2 ** max(0, $attempts - 1))); }

    public static function enqueue(string $kind, string $channel, array $payload = [], ?int $runAfter = null): void
    {
        q('INSERT INTO tbh_sync_jobs (kind, channel_code, payload, run_after) VALUES (?,?,?,?)',
            [$kind, $channel, json_encode($payload), date('Y-m-d H:i:s', $runAfter ?? time())]);
    }

    private static function hasOpen(string $kind, string $channel): bool
    {
        return (bool)q("SELECT 1 FROM tbh_sync_jobs WHERE kind = ? AND channel_code = ? AND status IN ('pending','running') LIMIT 1", [$kind, $channel])->fetchColumn();
    }

    /** Dönemsel işleri sıraya koy. */
    public static function schedule(?int $now = null): void
    {
        $now ??= time();
        $p = Registry::primary();
        if (!$p) return;
        $code = $p['code'];
        if (!$p['manual_down'] && !self::hasOpen('ari_pull', $code)) {
            $last = q("SELECT UNIX_TIMESTAMP(MAX(created_at)) FROM tbh_sync_jobs WHERE kind = 'ari_pull' AND channel_code = ?", [$code])->fetchColumn();
            if (!$last || $now - (int)$last >= self::PULL_EVERY) {
                for ($off = 0; $off < self::HORIZON_DAYS; $off += self::CHUNK_DAYS) self::enqueue('ari_pull', $code, ['offset' => $off, 'days' => self::CHUNK_DAYS], $now);
            }
        }
        if (!$p['manual_down'] && $p['breaker_state'] !== 'closed' && !self::hasOpen('health_probe', $code)) self::enqueue('health_probe', $code, [], $now);
    }

    /** @return array{done:int,failed:int,retry:int} */
    public static function work(int $limit = 20, ?int $now = null): array
    {
        $now ??= time();
        $stats = ['done' => 0, 'failed' => 0, 'retry' => 0];
        $jobs = q("SELECT * FROM tbh_sync_jobs WHERE status = 'pending' AND run_after <= ? ORDER BY id LIMIT " . (int)$limit, [date('Y-m-d H:i:s', $now)])->fetchAll();
        foreach ($jobs as $job) {
            q("UPDATE tbh_sync_jobs SET status = 'running', attempts = attempts + 1 WHERE id = ?", [$job['id']]);
            try {
                self::run($job);
                q("UPDATE tbh_sync_jobs SET status = 'done', finished_at = NOW(), last_error = NULL WHERE id = ?", [$job['id']]);
                $stats['done']++;
            } catch (\Throwable $e) {
                $attempts = (int)$job['attempts'] + 1;
                if ($attempts >= self::MAX_ATTEMPTS) {
                    q("UPDATE tbh_sync_jobs SET status = 'failed', finished_at = NOW(), last_error = ? WHERE id = ?", [mb_substr($e->getMessage(), 0, 250), $job['id']]);
                    $stats['failed']++;
                } else {
                    q("UPDATE tbh_sync_jobs SET status = 'pending', run_after = ?, last_error = ? WHERE id = ?",
                        [date('Y-m-d H:i:s', $now + self::backoff($attempts)), mb_substr($e->getMessage(), 0, 250), $job['id']]);
                    $stats['retry']++;
                }
            }
        }
        return $stats;
    }

    private static function provider(): Provider
    {
        return Service::provider() ?? throw new \RuntimeException('Müsaitlik sağlayıcısı yapılandırılmadı.');
    }

    private static function run(array $job): void
    {
        $payload = json_decode((string)$job['payload'], true) ?: [];
        $code = $job['channel_code'];
        try {
            match ($job['kind']) {
                'ari_pull' => AriPuller::pull(self::provider(), (int)($payload['offset'] ?? 0), (int)($payload['days'] ?? self::CHUNK_DAYS)),
                'health_probe' => self::provider()->search(date('Y-m-d', strtotime('+1 day')), date('Y-m-d', strtotime('+2 days')), 2, 0),
                default => throw new \RuntimeException('Bilinmeyen iş türü: ' . $job['kind']),
            };
        } catch (\Throwable $e) {
            Registry::recordFailure($code, $e->getMessage());
            throw $e;
        }
        Registry::recordSuccess($code);
    }
}
