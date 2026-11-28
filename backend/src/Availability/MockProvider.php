<?php
declare(strict_types=1);
namespace TBH\Availability;

/**
 * YALNIZCA GELİŞTİRME: tarih ve oda koduna göre deterministik sahte müsaitlik üretir.
 * Üretimde (APP_ENV=production) kullanılamaz; yanıt her zaman source="mock" olarak işaretlenir ve arayüz "Test verisi" gösterir.
 * Fiyat üretmez (uydurma fiyat gösterilmez).
 */
final class MockProvider implements Provider
{
    public function name(): string { return 'mock'; }

    public function search(string $checkin, string $checkout, int $adults, int $children, ?string $promo = null): array
    {
        if (env('APP_ENV') === 'production') throw new NotConfigured('Test sağlayıcısı üretimde kapalı.');
        $out = [];
        foreach (q('SELECT id, hms_code FROM tbh_rooms ORDER BY sort') as $r) {
            $code = $r['hms_code'] ?: 'TEST-' . strtoupper($r['id']);
            $h = crc32($code . $checkin . $checkout);
            $left = $h % 5; // 0–4 oda; 0 = dolu
            if ($left > 0) $out[$code] = ['available' => $left, 'total' => null, 'currency' => null, 'rate_code' => null];
        }
        return $out;
    }

    public function bookingUrl(string $roomCode, string $checkin, string $checkout, int $adults, int $children, string $lang, ?string $promo = null): ?string
    {
        return null; // test modunda talep formu kullanılır
    }
}
