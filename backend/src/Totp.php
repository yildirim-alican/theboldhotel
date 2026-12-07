<?php
declare(strict_types=1);
namespace TBH;

/** RFC 6238 TOTP (Google Authenticator, 1Password, Authy uyumlu). */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function secret(int $bytes = 20): string
    {
        $raw = random_bytes($bytes);
        $bits = '';
        foreach (str_split($raw) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        $out = '';
        foreach (str_split($bits, 5) as $chunk) $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        return $out;
    }

    private static function decode(string $b32): string
    {
        $bits = '';
        foreach (str_split(strtoupper(rtrim($b32, '='))) as $c) {
            $i = strpos(self::ALPHABET, $c);
            if ($i === false) continue;
            $bits .= str_pad(decbin($i), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
        return $out;
    }

    public static function code(string $secret, ?int $time = null): string
    {
        $counter = intdiv($time ?? time(), 30);
        $hash = hash_hmac('sha1', pack('N*', 0, $counter), self::decode($secret), true);
        $o = ord($hash[19]) & 0xf;
        $bin = ((ord($hash[$o]) & 0x7f) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);
        return str_pad((string)($bin % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /** ±1 adım (30 sn) saat kaymasına izin verir. */
    public static function verify(string $secret, string $code): bool
    {
        return self::verifyStep($secret, $code) !== null;
    }

    /** Kod geçerliyse eşleşen 30 sn adım numarasını (replay koruması için) döndürür, değilse null. */
    public static function verifyStep(string $secret, string $code, ?int $now = null): ?int
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) return null;
        $now ??= time();
        $hit = null;
        foreach ([-1, 0, 1] as $w) if (hash_equals(self::code($secret, $now + $w * 30), $code)) $hit = intdiv($now + $w * 30, 30);
        return $hit;
    }

    public static function uri(string $secret, string $account, string $issuer = 'The Bold Hotel Panel'): string
    {
        return 'otpauth://totp/' . rawurlencode("$issuer:$account") . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&period=30&digits=6';
    }
}
