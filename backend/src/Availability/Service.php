<?php
declare(strict_types=1);
namespace TBH\Availability;

use TBH\Channels\{Ari, Registry};

/**
 * Müsaitlik servisi: sağlayıcıdan (HMS) gelen sonucu sitedeki 7 oda kategorisine eşler,
 * kapasite uygunluğunu hesaplar ve dolu/uygunsuz kategoriler için alternatif önerir.
 *
 * Kademeli düşüş (HMS arızası):
 *   live    HMS sağlıklı → anlık sonuç (aynı zamanda ARI önbelleğine yazılır)
 *   cached  HMS arızalı/bakımda + önbellekte tüm geceler taze → BAYAT, konservatif sonuç; rezervasyon yedek kanala yönlenir
 *   request önbellek de yoksa → misafir talep bırakır (müsaitlik asla uydurulmaz); yedek kanal varsa link yine sunulur
 * "Arıza" = HMS çağrısı hata verdi, devre kesici açık ya da panelden elle "arızalı" işaretlendi.
 * HMS hiç yapılandırılmamışsa (NotConfigured) bu bir arıza sayılmaz; kanallara yönlendirme yapılmaz.
 */
final class Service
{
    private static ?Provider $override = null;
    private static bool $useOverride = false;

    /** Yalnızca testler için: sağlayıcıyı sabitler (null = yapılandırılmamış). */
    public static function useProvider(?Provider $p): void { self::$override = $p; self::$useOverride = true; }
    public static function resetProvider(): void { self::$override = null; self::$useOverride = false; }

    public static function provider(): ?Provider
    {
        if (self::$useOverride) return self::$override;
        $name = env('AVAILABILITY_PROVIDER', env('APP_ENV') === 'production' ? 'hms' : 'mock');
        return match ($name) {
            'hms' => HmsProvider::configured() ? new HmsProvider() : null,
            'mock' => env('APP_ENV') === 'production' ? null : new MockProvider(),
            default => null,
        };
    }

    /** Kanal tabloları henüz yoksa (migration öncesi) eski davranışa düş. */
    private static function safely(callable $f, mixed $fallback = null): mixed
    {
        try { return $f(); } catch (\PDOException $e) { error_log('[tbh channels] ' . $e->getMessage()); return $fallback; }
    }

    /** @return array{mode:string,source:?string,nights:int,rooms:array,message:?string,stale:bool,as_of:?string,degraded:bool} */
    public static function search(string $checkin, string $checkout, int $adults, int $children, string $lang, ?string $promo, ?string $wanted): array
    {
        $nights = (int)round((strtotime($checkout) - strtotime($checkin)) / 86400);
        $guests = $adults + $children;
        $rooms = q('SELECT r.id, r.hms_code, r.occupancy_min, r.occupancy_max, t.name FROM tbh_rooms r
                    LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = ? ORDER BY r.sort', [$lang])->fetchAll();
        $provider = self::provider();
        $primary = $provider ? self::safely(fn() => Registry::primary()) : null;
        $result = null; $error = null; $down = false; $t0 = microtime(true);
        if ($provider) {
            if ($primary && !self::safely(fn() => Registry::isUp($primary['code']), true)) {
                $down = true; // devre kesici açık ya da elle arızalı: HMS'e hiç gidilmez
            } else {
                try {
                    $result = $provider->search($checkin, $checkout, $adults, $children, $promo);
                    if ($primary) self::safely(fn() => Registry::recordSuccess($primary['code']));
                    self::snapshot($provider, $rooms, $result, $checkin, $checkout, $nights);
                } catch (NotConfigured) { $provider = null; }
                catch (\Throwable $e) {
                    $error = $e->getMessage(); $down = true;
                    error_log('[tbh availability] ' . $error);
                    if ($primary) self::safely(fn() => Registry::recordFailure($primary['code'], $error));
                }
            }
        }
        $live = $provider && $result !== null;
        $cache = []; $asOf = null;
        if (!$live && $down) {
            foreach ($rooms as $r) {
                $c = self::safely(fn() => Ari::coverage($r['id'], $checkin, $checkout));
                if ($c) { $cache[$r['id']] = $c; $asOf = $asOf === null ? $c['as_of'] : min($asOf, $c['as_of']); }
            }
        }
        $mode = $live ? 'live' : ($cache ? 'cached' : 'request');
        $viaChannel = null;
        $list = [];
        foreach ($rooms as $r) {
            $code = $r['hms_code'] ?: ($provider instanceof MockProvider ? 'TEST-' . strtoupper($r['id']) : null);
            $fits = $guests >= 1 && $guests <= (int)$r['occupancy_max'];
            $hit = ($mode === 'live' && $code) ? ($result[$code] ?? null) : null;
            $c = $cache[$r['id']] ?? null;
            $status = match ($mode) {
                'live' => !$code ? 'unmapped' : ($hit && $hit['available'] > 0 ? 'available' : 'sold_out'),
                'cached' => $c ? ($c['available'] > 0 ? 'available' : 'sold_out') : 'unknown',
                default => 'unknown',
            };
            $url = null; $channel = null;
            // Rezervasyon köprüsü açıkken misafir dışarı yönlendirilmez: talep siteden alınır ve HMS'ye düşer
            if ($mode === 'live' && $hit && $provider && !\TBH\HmsReservations::active()) {
                $url = $provider->bookingUrl($code, $checkin, $checkout, $adults, $children, $lang, $promo);
            } elseif ($down && $status !== 'sold_out' && $fits) {
                $t = self::safely(fn() => Registry::failoverTarget($r['id'], $checkin, $checkout, $adults, $children, $lang));
                if ($t) { $channel = $t['label']; $viaChannel ??= $t['label']; $url = self::goUrl($r['id'], $checkin, $checkout, $adults, $children, $lang, $t['channel']); }
            }
            $list[] = [
                'id' => $r['id'], 'name' => $r['name'], 'fits' => $fits, 'capacity' => (int)$r['occupancy_max'], 'status' => $status,
                'left' => $hit['available'] ?? null, // bayat önbellekten kalan oda sayısı gösterilmez
                'total' => $mode === 'live' ? ($hit['total'] ?? null) : ($c['total'] ?? null),
                'currency' => $mode === 'live' ? ($hit['currency'] ?? null) : ($c['currency'] ?? null),
                'booking_url' => $url, 'channel' => $channel,
            ];
        }
        // Sıralama: istenen oda → müsait ve uygun → diğerleri
        usort($list, fn($a, $b) => [($b['id'] === $wanted), $b['fits'] && $b['status'] === 'available', $b['fits']] <=> [($a['id'] === $wanted), $a['fits'] && $a['status'] === 'available', $a['fits']]);
        $alternatives = [];
        $w = array_values(array_filter($list, fn($x) => $x['id'] === $wanted))[0] ?? null;
        if ($w && ($w['status'] !== 'available' || !$w['fits']) && $mode !== 'request') {
            $alternatives = array_values(array_map(fn($x) => $x['id'], array_filter($list, fn($x) => $x['id'] !== $wanted && $x['fits'] && $x['status'] === 'available')));
        }
        $source = match ($mode) { 'live' => $provider->name(), 'cached' => 'ari-cache', default => null };
        try {
            q('INSERT INTO tbh_availability_log (checkin, checkout, adults, children, provider, ok, ms, available_types, lang) VALUES (?,?,?,?,?,?,?,?,?)', [
                $checkin, $checkout, $adults, $children, $source ?? 'none', (int)($mode !== 'request'), (int)((microtime(true) - $t0) * 1000),
                count(array_filter($list, fn($x) => $x['status'] === 'available')), $lang]);
        } catch (\Throwable) {}
        return [
            'mode' => $mode, 'source' => $source, 'nights' => $nights, 'guests' => $guests,
            'rooms' => $list, 'alternatives' => $alternatives,
            'message' => $error ? 'availability_unavailable' : null,
            'stale' => $mode === 'cached', 'as_of' => $asOf ? date('c', $asOf) : null, 'degraded' => $down, 'channel' => $viaChannel,
        ];
    }

    /** Canlı sonuç → ARI önbelleği. Konaklama düzeyinde sonuç her geceye "en küçük müsaitlik" olarak yazılır (konservatif). */
    private static function snapshot(Provider $p, array $rooms, array $result, string $ci, string $co, int $nights): void
    {
        if ($nights < 1) return;
        self::safely(function () use ($p, $rooms, $result, $ci, $co, $nights) {
            foreach ($rooms as $r) {
                $code = $r['hms_code'] ?: ($p instanceof MockProvider ? 'TEST-' . strtoupper($r['id']) : null);
                if (!$code) continue;
                $hit = $result[$code] ?? null;
                $rate = ($hit && $hit['total'] !== null) ? round($hit['total'] / $nights, 2) : null;
                Ari::store($r['id'], array_map(fn($d) => ['day' => $d, 'available' => $hit['available'] ?? 0, 'rate' => $rate, 'currency' => $hit['currency'] ?? null],
                    Ari::nights($ci, $co)), $p->name() . '-search');
            }
        });
    }

    /** Sunucu tarafı yönlendirme adresi: hedef kanal adresi istemciden değil sunucudan hesaplanır (açık yönlendirme yok). */
    public static function goUrl(string $room, string $ci, string $co, int $adults, int $children, string $lang, string $channel): string
    {
        return '/api/go?' . http_build_query(['room' => $room, 'checkin' => $ci, 'checkout' => $co, 'adults' => $adults, 'children' => $children, 'lang' => $lang, 'channel' => $channel]);
    }
}
