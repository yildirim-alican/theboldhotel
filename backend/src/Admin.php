<?php
declare(strict_types=1);
namespace TBH;

/** Yönetim paneli yönlendirmesi; ekranlar Admin* sınıflarında. Her POST: CSRF + rol kontrolü + audit log. */
final class Admin
{
    public static function dispatch(string $path): never
    {
        // Ağ katmanı kısıtı: ADMIN_IP_ALLOWLIST doluysa panel yalnızca bu IP/CIDR'lerden açılır (boşsa kısıt yok).
        $allow = array_filter(array_map('trim', explode(',', (string)env('ADMIN_IP_ALLOWLIST', ''))));
        if ($allow && !ip_in_list(client_ip(), $allow)) {
            security_log('admin_ip_blocked', ['path' => $path]);
            http_response_code(403);
            header('Cache-Control: no-store');
            exit('Erişim reddedildi.');
        }
        start_session();
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'nonce-" . csp_nonce() . "'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        if ($post) csrf_check();
        $p = trim(substr($path, strlen('/admin')), '/');
        match ($p) {
            'giris' => AdminAuth::login($post),
            'kurulum' => AdminAuth::setup($post),
            '2fa' => AdminAuth::mfa($post),
            'cikis' => (function () { Auth::logout(); redirect('/admin/giris'); })(),
            '' => AdminOverview::dashboard($post),
            'saglik' => AdminOverview::health(),
            'ayarlar' => AdminSystem::settings($post),
            'entegrasyonlar' => AdminSystem::integrations($post),
            'kanallar' => booking_api() ? AdminSystem::channels($post) : redirect('/admin/rezervasyon'),
            'entegrasyonlar/google/donus' => AdminSystem::googleCallback(),
            'diller' => AdminContent::languages($post),
            'sayfalar' => AdminContent::pages($post),
            'odalar' => AdminContent::rooms($post),
            'yapi' => Structure::layoutScreen($post),
            'anasayfa' => HomePage::screen($post),
            'sss' => Structure::faqScreen($post),
            'rezervasyon' => Structure::reservationScreen($post),
            'medya' => AdminContent::media($post),
            'medya/dosya' => AdminContent::mediaFile(),
            'talepler' => booking_api() ? Leads::screen($p, $post) : redirect('/admin/rezervasyon'),
            'mesajlar' => redirect('/admin/entegrasyonlar'),   // form iletileri saklanmaz, e-postayla gider
            'ai-gorunurluk' => AdminContent::ai($post),
            'blog', 'kampanyalar' => Posts::screen($post),
            'kullanicilar' => Users::screen($post),
            'hesabim' => Users::account($post),
            'mekanlar' => Landmarks::screen($post),
            'noktalar' => Catalog::places($post),
            'olanaklar' => Catalog::amenities($post),
            'denetim' => AdminOverview::auditLog(),
            default => (function () { http_response_code(404); exit('Bulunamadı'); })(),
        };
    }
}
