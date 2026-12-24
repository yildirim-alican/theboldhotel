<?php
// Tek giriş noktası: /admin/* (panel), /api/* (runtime uç noktaları), 404 handler.
// Sunucuda bu dosya public_html/_app/index.php olarak durur; kaynak kodu web kökü dışındadır (TBH_APP_DIR).
declare(strict_types=1);

$appDir = getenv('TBH_APP_DIR') ?: dirname(__DIR__);
require $appDir . '/src/bootstrap.php';

use TBH\{Admin, Api};

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
// Apache ErrorDocument ile gelindiyse orijinal yol REDIRECT_URL'dedir
$missing = ($_SERVER['REDIRECT_STATUS'] ?? '') == '404';

try {
    if ($missing) Api::notFound();
    // Dış rezervasyon bağlantısı kapalıysa bu uç noktalar yoktur
    if (!booking_api() && in_array($path, ['/api/availability', '/api/go', '/api/channel-webhook', '/api/hms-webhook'], true)) json_out(['error' => 'not_found'], 404);
    match (true) {
        $path === '/api/lead' => Api::lead(),
        $path === '/api/availability' => Api::availability(),
        $path === '/api/export' => Api::export(),
        $path === '/api/go' => Api::go(),
        $path === '/api/channel-webhook' => Api::channelWebhook(),
        $path === '/api/hms-webhook' => Api::hmsWebhook(),
        $path === '/api/health' => Api::health(),
        str_starts_with($path, '/admin') => Admin::dispatch($path),
        // Eski panel adresi: kalıcı yönlendirme
        str_starts_with($path, '/yonetim') => (function () use ($path) {
            header('Location: /admin' . substr($path, strlen('/yonetim')), true, 301);
        })(),
        default => Api::notFound(),
    };
} catch (Throwable $e) {
    error_log('[tbh] ' . $e);
    if ($missing) Api::staticPage('404', 404);   // veritabanı yokken de ziyaretçi 404 sayfasını görür
    if (str_starts_with($path, '/api/')) json_out(['error' => 'server'], 500);
    http_response_code(500);
    echo is_dev() ? '<pre>' . e($e) . '</pre>' : 'Beklenmeyen bir hata oluştu.';
}
