<?php
declare(strict_types=1);
namespace TBH\Channels;

use TBH\Availability\{MockProvider, Provider};

/** Birincil sağlayıcıdan (HMS) gece bazlı müsaitlik çeker ve ARI önbelleğine yazar. */
final class AriPuller
{
    /** Sağlayıcı sonucunda olmayan oda kodu = o gece satışta değil → 0. @return int yazılan satır sayısı */
    public static function pull(Provider $p, int $offsetDays, int $days, ?int $now = null): int
    {
        $now ??= time();
        $rooms = q('SELECT id, hms_code FROM tbh_rooms')->fetchAll();
        $source = $p->name();
        $rows = 0;
        for ($i = $offsetDays; $i < $offsetDays + $days; $i++) {
            $day = date('Y-m-d', $now + $i * 86400);
            $res = $p->search($day, date('Y-m-d', strtotime($day . ' +1 day')), 2, 0);
            foreach ($rooms as $r) {
                $code = $r['hms_code'] ?: ($p instanceof MockProvider ? 'TEST-' . strtoupper($r['id']) : null);
                if (!$code) continue;
                $hit = $res[$code] ?? null;
                Ari::store($r['id'], [['day' => $day, 'available' => $hit['available'] ?? 0, 'rate' => $hit['total'] ?? null, 'currency' => $hit['currency'] ?? null]], $source, $now);
                $rows++;
            }
        }
        return $rows;
    }
}
