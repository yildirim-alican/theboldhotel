<?php
declare(strict_types=1);
namespace TBH\Availability;

/**
 * Müsaitlik sağlayıcı sözleşmesi. Her sağlayıcı, HMS oda tipi koduna göre sonuç döndürür:
 *   ['CODE' => ['available' => int (kalan oda), 'total' => ?float (konaklama toplamı), 'currency' => ?string, 'rate_code' => ?string]]
 * Sonuçta olmayan kod = o tarihlerde satışta değil.
 */
interface Provider
{
    public function name(): string;

    /** @return array<string, array{available:int,total:?float,currency:?string,rate_code:?string}> */
    public function search(string $checkin, string $checkout, int $adults, int $children, ?string $promo = null): array;

    /** HMS rezervasyon ekranına derin link (destekliyorsa). */
    public function bookingUrl(string $roomCode, string $checkin, string $checkout, int $adults, int $children, string $lang, ?string $promo = null): ?string;
}
