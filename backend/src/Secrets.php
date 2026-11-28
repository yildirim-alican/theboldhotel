<?php
declare(strict_types=1);
namespace TBH;

/** Gizli alanları (token, API anahtarı) veritabanında şifreli saklar: AES-256-GCM, anahtar .env'deki APP_KEY. */
final class Secrets
{
    private const VERSION = "\x01";

    /** APP_KEY: 32 baytın base64'ü (örn. `php -r "echo base64_encode(random_bytes(32));"`), isteğe bağlı "base64:" öneki. */
    private static function key(?string $override = null): string
    {
        $k = $override ?? env('APP_KEY');
        if (!$k) throw new \RuntimeException('APP_KEY tanımlı değil; gizli alanlar saklanamaz.');
        $raw = base64_decode(preg_replace('/^base64:/', '', $k), true);
        if ($raw === false || strlen($raw) !== 32) throw new \RuntimeException('APP_KEY 32 baytlık base64 olmalı.');
        return $raw;
    }

    public static function available(): bool
    {
        try { self::key(); return true; } catch (\Throwable) { return false; }
    }

    public static function encrypt(array $data, ?string $key = null): string
    {
        $iv = random_bytes(12);
        $ct = openssl_encrypt(json_encode($data, JSON_UNESCAPED_UNICODE), 'aes-256-gcm', self::key($key), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct === false) throw new \RuntimeException('Şifreleme başarısız.');
        return base64_encode(self::VERSION . $iv . $tag . $ct);
    }

    public static function decrypt(string $blob, ?string $key = null): array
    {
        $raw = base64_decode($blob, true);
        if ($raw === false || strlen($raw) < 30 || $raw[0] !== self::VERSION) throw new \RuntimeException('Şifreli veri biçimi geçersiz.');
        $pt = openssl_decrypt(substr($raw, 29), 'aes-256-gcm', self::key($key), OPENSSL_RAW_DATA, substr($raw, 1, 12), substr($raw, 13, 16));
        if ($pt === false) throw new \RuntimeException('Çözülemedi (APP_KEY değişmiş ya da veri bozuk).');
        return json_decode($pt, true) ?? [];
    }
}
