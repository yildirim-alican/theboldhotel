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
                if ($line[0] === '#' || !str_contains($line, '=')) continue;
                [$k, $v] = explode('=', $line, 2);
                $vars[trim($k)] = trim(trim($v), "\"'");
            }
        }
    }
    $v = getenv($key);
    return $v !== false ? $v : ($vars[$key] ?? $default);
}

// Üretimde hata ayrıntısı ziyaretçiye gösterilmez (günlüğe yazılır); sürüm bilgisi sızdırılmaz.
if (env('APP_ENV') === 'production') {
    ini_set('display_errors', '0'); ini_set('display_startup_errors', '0'); ini_set('log_errors', '1'); ini_set('expose_php', '0');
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
    $secure = (($_SERVER['HTTPS'] ?? '') === 'on') || env('APP_ENV') === 'production';
    session_name('tbh_admin');
    ini_set('session.use_strict_mode', '1');      // sunucunun üretmediği oturum kimliği kabul edilmez (session fixation)
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.sid_length', '48');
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

/** Basit sabit pencere hız sınırı. true = izin verildi. */
function rate_limit(string $bucket, int $max, int $windowSec): bool
{
    $row = q('SELECT hits, window_start FROM tbh_rate_limits WHERE bucket = ?', [$bucket])->fetch();
    $now = time();
    if (!$row || $now - strtotime($row['window_start']) > $windowSec) {
        q('REPLACE INTO tbh_rate_limits (bucket, hits, window_start) VALUES (?, 1, NOW())', [$bucket]);
        return true;
    }
    if ($row['hits'] >= $max) return false;
    q('UPDATE tbh_rate_limits SET hits = hits + 1 WHERE bucket = ?', [$bucket]);
    return true;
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
