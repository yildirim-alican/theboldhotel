<?php
declare(strict_types=1);
namespace TBH;

/**
 * Pazarlama / SEO entegrasyonları. Herkese açık kimlikler `config`te (siteye aktarılır),
 * gizli alanlar `secret_enc`te şifreli durur ve panele asla geri yazılmaz.
 */
final class Integrations
{
    public const GOOGLE_SCOPES = [
        'https://www.googleapis.com/auth/analytics.readonly',
        'https://www.googleapis.com/auth/webmasters.readonly',
        'https://www.googleapis.com/auth/tagmanager.readonly',
        'https://www.googleapis.com/auth/adsense.readonly',
    ];

    /** Sağlayıcı kataloğu: alan başına pattern ile biçim doğrulaması. */
    public const CATALOG = [
        'gtm' => ['label' => 'Google Tag Manager', 'group' => 'Ölçümleme', 'live' => 'container_id',
            'help' => 'Tüm etiketleri tek container üzerinden yönetin. GA4 de GTM içinden kuruluyorsa GA4 kartını boş bırakın (çift sayım olur).',
            'fields' => [['key' => 'container_id', 'label' => 'Container ID', 'placeholder' => 'GTM-XXXXXXX', 'pattern' => '/^GTM-[A-Z0-9]{4,10}$/', 'required' => true]]],
        'ga4' => ['label' => 'Google Analytics 4', 'group' => 'Ölçümleme', 'live' => 'measurement_id',
            'help' => 'Yalnızca GTM kullanmıyorsanız doğrudan GA4 etiketi eklenir. Onay verilmeden veri toplanmaz (Consent Mode v2).',
            'fields' => [
                ['key' => 'measurement_id', 'label' => 'Ölçüm kimliği', 'placeholder' => 'G-XXXXXXXXXX', 'pattern' => '/^G-[A-Z0-9]{8,12}$/', 'required' => true],
                ['key' => 'property_id', 'label' => 'Mülk (property) kimliği — panel raporları için', 'placeholder' => '123456789', 'pattern' => '/^\d{6,12}$/'],
            ]],
        'meta_pixel' => ['label' => 'Meta (Facebook) Pixel', 'group' => 'Reklam', 'live' => 'pixel_id',
            'help' => 'Pixel yalnızca ziyaretçi reklam çerezlerini kabul ettiğinde yüklenir. Conversions API belirteci isteğe bağlıdır ve şifreli saklanır.',
            'fields' => [
                ['key' => 'pixel_id', 'label' => 'Pixel ID', 'placeholder' => '123456789012345', 'pattern' => '/^\d{15,16}$/', 'required' => true],
                ['key' => 'capi_token', 'label' => 'Conversions API belirteci', 'secret' => true, 'pattern' => '/^[A-Za-z0-9_\-]{20,}$/'],
            ]],
        'adsense' => ['label' => 'Google AdSense', 'group' => 'Reklam', 'live' => 'publisher_id',
            'help' => 'Betik yalnızca reklam çerezleri kabul edildiğinde yüklenir. ads.txt satırı aşağıda üretilir.',
            'fields' => [['key' => 'publisher_id', 'label' => 'Yayıncı kimliği', 'placeholder' => 'ca-pub-0000000000000000', 'pattern' => '/^ca-pub-\d{16}$/', 'required' => true]]],
        'search_console' => ['label' => 'Google Search Console', 'group' => 'SEO', 'live' => null,
            'help' => 'Tıklama ve gösterim verileri service account ile çekilir (sunucuda GSC_SERVICE_ACCOUNT_FILE). Service account e-postasını mülke ekleyin.',
            'fields' => [['key' => 'property', 'label' => 'Mülk', 'placeholder' => 'sc-domain:theboldhotel.com', 'pattern' => '/^(sc-domain:[a-z0-9.\-]+|https:\/\/[^\s]+)$/i', 'required' => true]]],
        'openseo' => ['label' => 'OpenSEO / harici SEO aracı', 'group' => 'SEO', 'live' => null,
            'help' => 'Anahtar kelime ve sıralama araçları için genel bağlayıcı: API adresi + anahtar. Aracın uç noktaları sonradan eşlenir.',
            'fields' => [
                ['key' => 'base_url', 'label' => 'API adresi', 'placeholder' => 'https://api.ornek.com', 'pattern' => '/^https:\/\/[^\s\/]+[^\s]*$/', 'required' => true],
                ['key' => 'api_key', 'label' => 'API anahtarı', 'secret' => true, 'pattern' => '/^\S{12,}$/', 'required' => true],
            ]],
        'google_oauth' => ['label' => 'Google hesabı (OAuth)', 'group' => 'Hesap', 'live' => null, 'oauth' => true,
            'help' => 'GA4, Search Console, Tag Manager ve AdSense raporlarını salt okunur izinle okumak için. Gerekli: .env içinde GOOGLE_OAUTH_CLIENT_ID ve GOOGLE_OAUTH_CLIENT_SECRET.',
            'fields' => []],
    ];

    public static function providers(): array { return self::CATALOG; }

    /**
     * Gelen form verisini doğrular. $existingSecrets: boş bırakılan gizli alanlar korunur.
     * @return array{0: array, 1: array, 2: string[]} [public, secrets, errors]
     */
    public static function validate(string $provider, array $input, array $existingSecrets = []): array
    {
        $def = self::CATALOG[$provider] ?? null;
        if (!$def) return [[], [], ['Bilinmeyen sağlayıcı.']];
        $public = []; $secrets = []; $errors = [];
        foreach ($def['fields'] as $f) {
            $v = trim((string)($input[$f['key']] ?? ''));
            $secret = !empty($f['secret']);
            if ($v === '' && $secret && isset($existingSecrets[$f['key']])) { $secrets[$f['key']] = $existingSecrets[$f['key']]; continue; }
            if ($v === '') {
                if (!empty($f['required'])) $errors[] = $f['label'] . ' zorunlu.';
                continue;
            }
            if (isset($f['pattern']) && !preg_match($f['pattern'], $v)) { $errors[] = $f['label'] . ' biçimi geçersiz.'; continue; }
            if ($secret) $secrets[$f['key']] = $v; else $public[$f['key']] = $v;
        }
        return [$public, $secrets, $errors];
    }

    public static function row(string $provider): array
    {
        $r = q('SELECT * FROM tbh_integrations WHERE provider = ?', [$provider])->fetch() ?: [];
        return $r + ['provider' => $provider, 'status' => 'disconnected', 'config' => null, 'secret_enc' => null,
            'connected_at' => null, 'last_checked_at' => null, 'last_error' => null];
    }

    public static function config(string $provider): array
    {
        return json_decode((string)(self::row($provider)['config'] ?? ''), true) ?: [];
    }

    public static function secrets(string $provider): array
    {
        $blob = self::row($provider)['secret_enc'] ?? null;
        return $blob ? Secrets::decrypt($blob) : [];
    }

    /** @return string[] hatalar (boşsa kaydedildi) */
    public static function save(string $provider, array $input, ?int $userId): array
    {
        $existing = [];
        try { $existing = self::secrets($provider); } catch (\Throwable) {}
        [$public, $secrets, $errors] = self::validate($provider, $input, $existing);
        if ($errors) return $errors;
        if ($secrets && !Secrets::available()) return ['APP_KEY tanımlı değil; gizli alanlar şifrelenemez. Sunucudaki .env dosyasına ekleyin.'];
        $old = self::config($provider);
        q('INSERT INTO tbh_integrations (provider, status, config, secret_enc, connected_at, last_error, updated_by) VALUES (?,?,?,?,NOW(),NULL,?)
           ON DUPLICATE KEY UPDATE status = VALUES(status), config = VALUES(config), secret_enc = VALUES(secret_enc), connected_at = NOW(), last_error = NULL, updated_by = VALUES(updated_by)',
            [$provider, 'connected', json_encode($public, JSON_UNESCAPED_UNICODE), $secrets ? Secrets::encrypt($secrets) : null, $userId]);
        // Gizli değerler audit'e yazılmaz: yalnızca hangi alanların dolu olduğu
        audit('connect', 'integration', $provider, $old, ['config' => $public, 'secret_fields' => array_keys($secrets)]);
        return [];
    }

    public static function disconnect(string $provider): void
    {
        q("UPDATE tbh_integrations SET status = 'disconnected', config = NULL, secret_enc = NULL, last_error = NULL WHERE provider = ?", [$provider]);
        audit('disconnect', 'integration', $provider);
    }

    /** Bağlantı testi: biçim + (varsa) canlı sitede kimliğin görünmesi / token yenileme. */
    public static function test(string $provider): array
    {
        $def = self::CATALOG[$provider] ?? null;
        $row = self::row($provider);
        if (!$def || $row['status'] === 'disconnected') return [false, 'Bağlı değil.'];
        $cfg = self::config($provider);
        try {
            if ($provider === 'google_oauth') { self::googleAccessToken(); $msg = 'Google erişim belirteci alındı.'; }
            elseif ($provider === 'search_console') {
                $f = env('GSC_SERVICE_ACCOUNT_FILE');
                if (!$f || !is_file($f)) throw new \RuntimeException('GSC_SERVICE_ACCOUNT_FILE bulunamadı.');
                $msg = 'Service account dosyası mevcut.';
            }
            elseif ($def['live']) {
                $id = $cfg[$def['live']] ?? '';
                $html = self::fetchLive();
                if ($id === '' || !str_contains($html, $id)) throw new \RuntimeException("Kimlik canlı sitede görünmüyor. Kaydettikten sonra Yayınla'yı çalıştırın.");
                $msg = 'Kimlik canlı sitede bulundu.';
            } else $msg = 'Yapılandırma tamam.';
            q('UPDATE tbh_integrations SET status = ?, last_checked_at = NOW(), last_error = NULL WHERE provider = ?', ['connected', $provider]);
            return [true, $msg];
        } catch (\Throwable $e) {
            q('UPDATE tbh_integrations SET status = ?, last_checked_at = NOW(), last_error = ? WHERE provider = ?', ['error', mb_substr($e->getMessage(), 0, 250), $provider]);
            return [false, $e->getMessage()];
        }
    }

    private static function fetchLive(): string
    {
        $ch = curl_init(rtrim((string)env('SITE_URL', ''), '/') . '/');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true, CURLOPT_USERAGENT => 'TBH-Panel/1.0']);
        $out = curl_exec($ch);
        if ($out === false) throw new \RuntimeException('Canlı siteye ulaşılamadı: ' . curl_error($ch));
        return (string)$out;
    }

    /** Siteye aktarılan herkese açık özet: yalnızca bağlı sağlayıcıların açık kimlikleri. Gizli alan YOK. */
    public static function publicExport(): array
    {
        $out = [];
        foreach (q("SELECT provider, config FROM tbh_integrations WHERE status <> 'disconnected'") as $r) {
            if (in_array($r['provider'], ['gtm', 'ga4', 'meta_pixel', 'adsense'], true)) {
                $cfg = json_decode((string)$r['config'], true) ?: [];
                if ($r['provider'] === 'ga4') unset($cfg['property_id']);
                if ($cfg) $out[$r['provider']] = $cfg;
            }
        }
        return $out;
    }

    public static function adsTxtLine(?string $publisherId): ?string
    {
        if (!$publisherId || !preg_match('/^ca-pub-(\d{16})$/', $publisherId, $m)) return null;
        return "google.com, pub-{$m[1]}, DIRECT, f08c47fec0942fa0";
    }

    /* ---------- Google OAuth (salt okunur) ---------- */

    public static function googleConfigured(): bool
    {
        return (bool)(env('GOOGLE_OAUTH_CLIENT_ID') && env('GOOGLE_OAUTH_CLIENT_SECRET'));
    }

    public static function googleRedirectUri(): string
    {
        return rtrim((string)env('SITE_URL', ''), '/') . '/yonetim/entegrasyonlar/google/donus';
    }

    public static function googleAuthUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => env('GOOGLE_OAUTH_CLIENT_ID'), 'redirect_uri' => self::googleRedirectUri(), 'response_type' => 'code',
            'scope' => implode(' ', self::GOOGLE_SCOPES), 'access_type' => 'offline', 'prompt' => 'consent', 'state' => $state,
        ]);
    }

    /** Yetkilendirme kodunu refresh token'a çevirip şifreli saklar. */
    public static function googleExchange(string $code, ?int $userId): ?string
    {
        $res = self::post('https://oauth2.googleapis.com/token', [
            'code' => $code, 'client_id' => env('GOOGLE_OAUTH_CLIENT_ID'), 'client_secret' => env('GOOGLE_OAUTH_CLIENT_SECRET'),
            'redirect_uri' => self::googleRedirectUri(), 'grant_type' => 'authorization_code',
        ]);
        if (empty($res['refresh_token'])) return 'Google refresh token vermedi. Hesap erişimini kaldırıp yeniden bağlanın.';
        if (!Secrets::available()) return 'APP_KEY tanımlı değil.';
        q('INSERT INTO tbh_integrations (provider, status, config, secret_enc, connected_at, updated_by) VALUES (?,?,?,?,NOW(),?)
           ON DUPLICATE KEY UPDATE status = VALUES(status), config = VALUES(config), secret_enc = VALUES(secret_enc), connected_at = NOW(), last_error = NULL, updated_by = VALUES(updated_by)',
            ['google_oauth', 'connected', json_encode(['scopes' => self::GOOGLE_SCOPES]), Secrets::encrypt(['refresh_token' => $res['refresh_token']]), $userId]);
        audit('connect', 'integration', 'google_oauth', null, ['scopes' => self::GOOGLE_SCOPES]);
        return null;
    }

    public static function googleAccessToken(): string
    {
        $rt = self::secrets('google_oauth')['refresh_token'] ?? null;
        if (!$rt) throw new \RuntimeException('Refresh token yok.');
        $res = self::post('https://oauth2.googleapis.com/token', [
            'client_id' => env('GOOGLE_OAUTH_CLIENT_ID'), 'client_secret' => env('GOOGLE_OAUTH_CLIENT_SECRET'), 'refresh_token' => $rt, 'grant_type' => 'refresh_token',
        ]);
        return $res['access_token'] ?? throw new \RuntimeException('Google token yenilenemedi: ' . ($res['error'] ?? 'bilinmeyen hata'));
    }

    private static function post(string $url, array $form): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($form), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12]);
        $out = curl_exec($ch);
        if ($out === false) throw new \RuntimeException('Google\'a ulaşılamadı: ' . curl_error($ch));
        return json_decode((string)$out, true) ?: [];
    }
}
