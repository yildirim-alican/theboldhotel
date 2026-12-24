<?php
// Çekirdek: ortam değişkenleri, PDO, oturum, CSRF, yardımcılar. Composer gerektirmez (paylaşımlı hosting).
declare(strict_types=1);

const TBH_ROOT = __DIR__ . '/..';
date_default_timezone_set('Europe/Istanbul');

spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/' . str_replace(['TBH\\', '\\'], ['', '/'], $class) . '.php';
    if (is_file($file)) require $file;
});

function env(string $key, ?string $default = null): ?string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = getenv('TBH_ENV_FILE') ?: TBH_ROOT . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);   // Windows düzenleyicilerinin eklediği BOM
                if (str_starts_with(ltrim($line), '#') || !str_contains($line, '=')) continue;
                [$k, $v] = explode('=', $line, 2);
                $vars[trim($k)] = trim(trim($v), "\"'");
            }
        }
    }
    $v = getenv($key);
    return $v !== false ? $v : ($vars[$key] ?? $default);
}

/** Geliştirme kolaylıkları yalnızca APP_ENV=development iken açılır: .env eksik ya da hatalıysa site güvenli (üretim) ayarında kalır. */
function is_dev(): bool
{
    return env('APP_ENV') === 'development';
}

// Hata ayrıntısı ziyaretçiye gösterilmez (günlüğe yazılır); sürüm bilgisi sızdırılmaz.
if (!is_dev() && PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0'); ini_set('display_startup_errors', '0'); ini_set('log_errors', '1'); ini_set('expose_php', '0');
}

/** Sitenin web kökü: sunucuda tbh-backend ile yan yana duran public_html. */
function public_dir(): string
{
    return rtrim(env('PUBLIC_DIR') ?: dirname(__DIR__, 2) . '/public_html', '/');
}

/**
 * Uygulamanın yazılabilir klasörü (web kökü dışında: tbh-backend/storage). Kilit, önbellek ve cron izleri buraya yazılır;
 * paylaşımlı hostingde ortak /tmp yerine kullanıcının kendi klasörü kullanılır.
 */
function storage_path(string $sub = ''): string
{
    $dir = rtrim(TBH_ROOT . '/storage/' . trim($sub, '/'), '/');
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    return $dir;
}

/** Yedek klasörü: BACKUP_DIR boşsa tbh-backend ile yan yana duran tbh-backups. */
function backup_dir(): string
{
    return rtrim(env('BACKUP_DIR') ?: dirname(__DIR__, 2) . '/tbh-backups', '/');
}

/**
 * FTP istemcileri dosyaları çoğunlukla 644/755 ile yazar: paylaşımlı sunucuda .env'i yalnızca sahibinin okuyabilmesi sağlanır.
 * Yalnızca bu kullanıcının dosyalarında çalışır; Windows'ta etkisizdir. @return bool .env artık başkalarına kapalı mı
 */
function harden_permissions(): bool
{
    $file = getenv('TBH_ENV_FILE') ?: TBH_ROOT . '/.env';
    if (PHP_OS_FAMILY === 'Windows' || !is_file($file)) return true;
    foreach ([[$file, 0600], [storage_path(), 0750], [storage_path('uploads'), 0750], [storage_path('sessions'), 0700], [backup_dir(), 0750]] as [$path, $mode]) {
        if (file_exists($path) && (fileperms($path) & 0777 & ~$mode)) @chmod($path, $mode);
    }
    clearstatcache();
    return !(fileperms($file) & 077);
}

/** Cron işi tamamlandığında iz bırakır; panel sağlık ekranı cron'un çalışıp çalışmadığını buradan anlar. */
function cron_heartbeat(string $job): void
{
    @file_put_contents(storage_path('cron') . "/$job.last", date('c'), LOCK_EX);
}

/** Cron betikleri yalnızca komut satırından (cPanel > Cron Jobs) çalışır; web isteğiyle tetiklenemez. */
function require_cli(): void
{
    if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306'), env('DB_NAME', 'theboldhotel'));
    $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+03:00'");
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** HTML kaçışı — şablonlarda her çıktı bundan geçer. */
function e(mixed $v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_out(mixed $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (($_SERVER['HTTPS'] ?? '') === 'on') || !is_dev();
    session_name($secure ? '__Secure-tbh_admin' : 'tbh_admin');   // önek: tarayıcı çerezi yalnızca HTTPS'ten kabul eder
    ini_set('session.use_strict_mode', '1');      // sunucunun üretmediği oturum kimliği kabul edilmez (session fixation)
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    if (PHP_VERSION_ID < 80400) ini_set('session.sid_length', '48');   // 8.4'te kullanımdan kalktı; varsayılanı yeterli
    // Paylaşımlı hostingde ortak /tmp yerine uygulamanın kendi klasörü: oturum dosyaları komşu hesaplara açık kalmaz
    $dir = storage_path('sessions');
    if (is_dir($dir) && is_writable($dir)) {
        if (fileperms($dir) & 077) @chmod($dir, 0700);
        session_save_path($dir);
        ini_set('session.gc_maxlifetime', '3600');
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
    }
    session_set_cookie_params(['lifetime' => 0, 'path' => '/admin', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    // 15 dk boşta kalma + 8 saat mutlak ömür
    $now = time();
    $_SESSION['born'] ??= $now;
    if ((isset($_SESSION['last']) && $now - $_SESSION['last'] > 900) || $now - $_SESSION['born'] > 28800) {
        session_unset(); session_regenerate_id(true); $_SESSION['born'] = $now;
    }
    $_SESSION['last'] = $now;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** İstek başına tek kullanımlık CSP anahtarı: panelde yalnızca bu anahtarı taşıyan <script> çalışır. */
function csp_nonce(): string
{
    static $nonce = null;
    return $nonce ??= base64_encode(random_bytes(18));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Geçersiz UTF-8 (ör. Windows-1254 kopyala-yapıştır) DB hatasına yol açmasın: dönüştür. */
function normalize_input(array &$data): void
{
    array_walk_recursive($data, function (&$v) {
        if (is_string($v) && !mb_check_encoding($v, 'UTF-8')) $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1254');
    });
}

function csrf_check(): void
{
    normalize_input($_POST);
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $expected = $_SESSION['csrf'] ?? '';
    if ($expected === '' || !is_string($t) || !hash_equals($expected, $t)) {
        http_response_code(403);
        exit('CSRF doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
    }
}

/** Cloudflare'in yayımladığı IPv4/IPv6 aralıkları (https://www.cloudflare.com/ips/). Değişirse güncelleyin ya da TRUSTED_PROXIES kullanın. */
const CLOUDFLARE_RANGES = [
    '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
    '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
    '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
    '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
];

/** IP (v4/v6), tek adres ya da CIDR listesinden birinde mi? */
function ip_in_list(string $ip, array $list): bool
{
    $bin = @inet_pton($ip);
    if ($bin === false) return false;
    foreach ($list as $entry) {
        $entry = trim((string)$entry);
        if ($entry === '') continue;
        [$net, $bits] = array_pad(explode('/', $entry, 2), 2, null);
        $nb = @inet_pton($net);
        if ($nb === false || strlen($nb) !== strlen($bin)) continue;
        $bits = $bits === null ? strlen($nb) * 8 : max(0, min(strlen($nb) * 8, (int)$bits));
        $bytes = intdiv($bits, 8); $rem = $bits % 8;
        if ($bytes && substr($bin, 0, $bytes) !== substr($nb, 0, $bytes)) continue;
        if ($rem) {
            $mask = (0xFF << (8 - $rem)) & 0xFF;
            if ((ord($bin[$bytes]) & $mask) !== (ord($nb[$bytes]) & $mask)) continue;
        }
        return true;
    }
    return false;
}

/**
 * İstemci IP'si. CF-Connecting-IP / X-Forwarded-For yalnızca bağlantı güvenilir bir proxy'den (Cloudflare ya da
 * TRUSTED_PROXIES) geliyorsa dikkate alınır; aksi halde herkes başlığı sahtelerek hız sınırını ve denetim izini atlatırdı.
 */
/** JSON yanıtını gönderip bağlantıyı bırakır, sonra işi sürdürür: misafir e-posta ve HMS'yi beklemez. */
function json_then(mixed $data, int $code, callable $after): never
{
    ignore_user_abort(true);
    $body = (string)json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (function_exists('apache_setenv')) apache_setenv('no-gzip', '1');
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Content-Encoding: identity');
    header('Content-Length: ' . strlen($body));
    header('Connection: close');
    echo $body;
    flush();
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    try { $after(); } catch (\Throwable $e) { error_log('[tbh] yanıt sonrası iş: ' . $e->getMessage()); }
    exit;
}

function client_ip(): string
{
    $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $trusted = array_filter(array_map('trim', explode(',', (string)env('TRUSTED_PROXIES', ''))));
    if (env('BEHIND_CLOUDFLARE', '1') !== '0') $trusted = array_merge($trusted, CLOUDFLARE_RANGES);
    if ($trusted && ip_in_list($remote, $trusted)) {
        $fwd = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
        if ($fwd !== '' && filter_var($fwd, FILTER_VALIDATE_IP)) return $fwd;
    }
    return $remote;
}

/** Güvenlik olayı günlüğü (JSON satır): storage/security.log. SIEM/fail2ban/logwatch ile izlenir; PII içermez. */
function security_log(string $event, array $ctx = []): void
{
    $dir = TBH_ROOT . '/storage';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    $line = json_encode(['t' => date('c'), 'event' => $event, 'ip' => client_ip()] + $ctx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @file_put_contents("$dir/security.log", $line . "
", FILE_APPEND | LOCK_EX);
}

/** Hız sınırı anahtarı: IPv6'da /64 ağı esas alınır (tek abone milyarlarca adres kullanabilir). */
function client_net(): string
{
    $ip = client_ip();
    $bin = @inet_pton($ip);
    return $bin !== false && strlen($bin) === 16 ? inet_ntop(substr($bin, 0, 8) . str_repeat("\0", 8)) . '/64' : $ip;
}

/** Sabit pencere hız sınırı; sayaç tek sorguda artar, eşzamanlı istekler sınırı aşamaz. true = izin verildi. */
function rate_limit(string $bucket, int $max, int $windowSec): bool
{
    q('INSERT INTO tbh_rate_limits (bucket, hits, window_start) VALUES (?, 1, NOW())
       ON DUPLICATE KEY UPDATE hits = IF(window_start < NOW() - INTERVAL ? SECOND, 1, hits + 1), window_start = IF(hits = 1, NOW(), window_start)', [$bucket, $windowSec]);
    return (int)q('SELECT hits FROM tbh_rate_limits WHERE bucket = ?', [$bucket])->fetchColumn() <= $max;
}

function audit(string $action, string $entity, ?string $id = null, mixed $old = null, mixed $new = null): void
{
    q('INSERT INTO tbh_audit_log (user_id, action, entity, entity_id, old_value, new_value, ip) VALUES (?,?,?,?,?,?,?)', [
        $_SESSION['uid'] ?? null, $action, $entity, $id,
        $old === null ? null : json_encode($old, JSON_UNESCAPED_UNICODE),
        $new === null ? null : json_encode($new, JSON_UNESCAPED_UNICODE),
        client_ip(),
    ]);
}

function render(string $template, array $vars = []): never
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require TBH_ROOT . "/templates/$template.php";
    $content = ob_get_clean();
    require TBH_ROOT . '/templates/layout.php';
    exit;
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

/** Meta uzunluk kontrolü (panel sayaçları ile aynı kural). */
function meta_len_ok(string $text, string $kind): bool
{
    $len = mb_strlen($text);
    $cjk = (bool)preg_match('/[\x{3040}-\x{30ff}\x{3400}-\x{9fff}\x{ac00}-\x{d7af}]/u', $text);
    return $kind === 'title'
        ? ($cjk ? $len >= 20 && $len <= 32 : $len >= 50 && $len <= 60)
        : ($cjk ? $len >= 60 && $len <= 90 : $len >= 140 && $len <= 160);
}

/** Panel simgeleri (24x24 çizgi). Dış kaynak yok; yalnızca süsleme olduğu için ekran okuyucudan gizlenir. */
/** "İndir" düğmesi: Excel, PDF ve CSV seçenekleri. $url mevcut süzgeçleri taşır. */
function download_menu(string $url, bool $small = false): string
{
    $sep = str_contains($url, '?') ? '&' : '?';
    $items = '';
    foreach (TBH\Export::FORMATS as $format => $label) $items .= '<a href="' . e($url . $sep . 'indir=' . $format) . '">' . e($label) . '</a>';
    return '<details class="drop noprint"><summary class="btn ghost dl' . ($small ? ' sm' : '') . '" aria-label="İndir" title="İndir">' . icon('download') . ' İndir</summary><div class="formats">' . $items . '</div></details>';
}

function icon(string $name): string
{
    static $paths = [
        'home' => 'M3 11l9-8 9 8M5 10v10h14V10', 'inbox' => 'M4 4h16v16H4zM4 13h5l1 3h4l1-3h5', 'page' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h6M9 17h6',
        'blog' => 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4', 'bed' => 'M3 18V6M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5M7 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4z', 'pulse' => 'M3 12h4l3-8 4 16 3-8h4',
        'gear' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2',
        'edit' => 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4', 'trash' => 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6', 'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
        'plus' => 'M12 5v14M5 12h14', 'check' => 'M5 13l4 4L19 7', 'up' => 'M12 19V5M6 11l6-6 6 6', 'down' => 'M12 5v14M6 13l6 6 6-6', 'left' => 'M19 12H5M11 6l-6 6 6 6', 'right' => 'M5 12h14M13 6l6 6-6 6',
        'external' => 'M14 4h6v6M20 4l-9 9M18 14v6H4V6h6', 'flag' => 'M5 21V4M5 4h12l-2 4 2 4H5', 'filter' => 'M4 5h16l-6 7v6l-4 2v-8z', 'download' => 'M12 4v12M7 11l5 5 5-5M4 20h16', 'mail' => 'M3 6h18v12H3zM3 7l9 6 9-6', 'bell' => 'M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4', 'publish' => 'M12 16V4M7 9l5-5 5 5M4 20h16', 'menu' => 'M4 7h16M4 12h16M4 17h16', 'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
        'logout' => 'M10 4H4v16h6M15 8l4 4-4 4M19 12H9', 'globe' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18', 'lock' => 'M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3', 'grip' => 'M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01',
    ];
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . ($paths[$name] ?? '') . '"/></svg>';
}

/** Dış rezervasyon sistemi (HMS) ve satış kanalı bağlantıları. Kapalıyken (varsayılan) talepler WhatsApp mesajıyla gelir ve panele kaydedilir. */
function booking_api(): bool { return env('BOOKING_API', '0') === '1'; }
