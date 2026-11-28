<?php
declare(strict_types=1);
namespace TBH\Availability;

/**
 * HMS PMS müsaitlik adaptörü.
 *
 * DURUM: HMS firmasından API dokümanı bekleniyor. Bu sınıf, tipik bir REST müsaitlik uç noktası için
 * yapılandırılabilir iskelettir; doküman geldiğinde yalnızca request() ve parse() uyarlanır.
 * Ortam değişkenleri (.env):
 *   AVAILABILITY_PROVIDER=hms
 *   HMS_API_BASE=https://…            HMS API kök adresi
 *   HMS_API_KEY=…                     (veya HMS_API_USER / HMS_API_PASS)
 *   HMS_HOTEL_ID=…                    HMS'deki otel kimliği
 *   HMS_BOOKING_URL=https://…         HMS online rezervasyon (IBE) adresi — derin link için
 *   HMS_BOOKING_PARAMS={"checkin":"checkin","checkout":"checkout","adults":"adults","children":"children","room":"roomType","lang":"lang","promo":"promo"}
 */
final class HmsProvider implements Provider
{
    public function name(): string { return 'hms'; }

    public static function configured(): bool
    {
        return (bool)(env('HMS_API_BASE') && (env('HMS_API_KEY') || env('HMS_API_USER')) && env('HMS_HOTEL_ID'));
    }

    public function search(string $checkin, string $checkout, int $adults, int $children, ?string $promo = null): array
    {
        if (!self::configured()) throw new NotConfigured('HMS API yapılandırılmadı (.env: HMS_API_BASE, HMS_API_KEY, HMS_HOTEL_ID).');
        $raw = $this->request('/availability', [
            'hotelId' => env('HMS_HOTEL_ID'), 'checkIn' => $checkin, 'checkOut' => $checkout,
            'adults' => $adults, 'children' => $children, 'promoCode' => $promo,
        ]);
        return $this->parse($raw);
    }

    /** TODO(HMS dokümanı): uç nokta, kimlik doğrulama ve parametre adları dokümana göre uyarlanacak. */
    private function request(string $path, array $query): array
    {
        $url = rtrim((string)env('HMS_API_BASE'), '/') . $path . '?' . http_build_query(array_filter($query, fn($v) => $v !== null && $v !== ''));
        $headers = ['Accept: application/json'];
        if (env('HMS_API_KEY')) $headers[] = 'Authorization: Bearer ' . env('HMS_API_KEY');
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_HTTPHEADER => $headers]);
        if (env('HMS_API_USER')) curl_setopt($ch, CURLOPT_USERPWD, env('HMS_API_USER') . ':' . env('HMS_API_PASS'));
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false || $code >= 400) throw new \RuntimeException("HMS HTTP $code");
        $json = json_decode((string)$body, true);
        if (!is_array($json)) throw new \RuntimeException('HMS yanıtı JSON değil');
        return $json;
    }

    /** TODO(HMS dokümanı): yanıt alan adları dokümana göre eşlenecek. Beklenen iç biçim Provider sözleşmesindedir. */
    private function parse(array $raw): array
    {
        $out = [];
        foreach ($raw['roomTypes'] ?? $raw['rooms'] ?? [] as $r) {
            $code = (string)($r['code'] ?? $r['roomTypeCode'] ?? '');
            if ($code === '') continue;
            $out[$code] = [
                'available' => (int)($r['available'] ?? $r['availableCount'] ?? 0),
                'total' => isset($r['totalPrice']) ? (float)$r['totalPrice'] : null,
                'currency' => $r['currency'] ?? null,
                'rate_code' => $r['rateCode'] ?? null,
            ];
        }
        return $out;
    }

    public function bookingUrl(string $roomCode, string $checkin, string $checkout, int $adults, int $children, string $lang, ?string $promo = null): ?string
    {
        $base = env('HMS_BOOKING_URL');
        if (!$base) return null;
        $p = json_decode((string)env('HMS_BOOKING_PARAMS', '{}'), true) ?: [];
        $map = $p + ['checkin' => 'checkin', 'checkout' => 'checkout', 'adults' => 'adults', 'children' => 'children', 'room' => 'roomType', 'lang' => 'lang', 'promo' => 'promo'];
        $q = [$map['checkin'] => $checkin, $map['checkout'] => $checkout, $map['adults'] => $adults, $map['children'] => $children, $map['room'] => $roomCode, $map['lang'] => $lang];
        if ($promo) $q[$map['promo']] = $promo;
        return $base . (str_contains($base, '?') ? '&' : '?') . http_build_query($q);
    }
}
