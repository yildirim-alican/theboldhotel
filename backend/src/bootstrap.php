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
    session_set_cookie_params(['lifetime' => 0, 'path' => '/yonetim', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    // 15 dk boşta kalma zaman aşımı
    if (isset($_SESSION['last']) && time() - $_SESSION['last'] > 900) { session_unset(); session_regenerate_id(true); }
    $_SESSION['last'] = time();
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

function client_ip(): string
{
    // Cloudflare arkasında gerçek IP
    return $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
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
