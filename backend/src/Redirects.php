<?php
declare(strict_types=1);
namespace TBH;

/** 301/410 yönetimi: runtime eşleme (404 handler) ve .htaccess derlemesi (build). */
final class Redirects
{
    public static function all(): array
    {
        return q('SELECT source, target, code, is_regex FROM tbh_redirects WHERE active = 1 ORDER BY is_regex, id')->fetchAll();
    }

    public static function match(string $path): ?array
    {
        $row = q('SELECT * FROM tbh_redirects WHERE active = 1 AND is_regex = 0 AND (source = ? OR source = ?) LIMIT 1', [$path, rtrim($path, '/') . '/'])->fetch();
        if (!$row) {
            foreach (q('SELECT * FROM tbh_redirects WHERE active = 1 AND is_regex = 1') as $r) {
                $rx = '#' . str_replace('#', '\#', $r['source']) . '#i';
                if (@preg_match($rx, ltrim($path, '/'))) {
                    $row = $r;
                    if ($r['target']) $row['target'] = '/' . ltrim(preg_replace($rx, $r['target'], ltrim($path, '/')), '/');
                    break;
                }
            }
        }
        if (!$row) return null;
        q('UPDATE tbh_redirects SET hits = hits + 1, last_hit_at = NOW() WHERE id = ?', [$row['id']]);
        return $row;
    }

    /** Döngü/zincir kontrolü: hedef başka bir yönlendirmenin kaynağıysa hata. */
    public static function validate(string $source, ?string $target, int $code): ?string
    {
        if (!in_array($code, [301, 302, 410], true)) return 'Kod 301, 302 veya 410 olmalı.';
        if ($code !== 410 && !$target) return 'Hedef gerekli.';
        $public = rtrim((string)env('PUBLIC_DIR', ''), '/');
        if ($public !== '' && $source !== '/' && !str_contains($source, '..') && is_file($public . rtrim($source, '/') . '/index.html')) return 'Bu adreste yayında bir sayfa var; yönlendirilirse ziyaretçi o sayfayı göremez.';
        if ($target && rtrim($source, '/') === rtrim(parse_url($target, PHP_URL_PATH) ?? '', '/')) return 'Kaynak ve hedef aynı (döngü).';
        if ($target && q('SELECT 1 FROM tbh_redirects WHERE active = 1 AND source = ?', [parse_url($target, PHP_URL_PATH)])->fetch()) return 'Hedef başka bir yönlendirmenin kaynağı (zincir). Doğrudan son hedefi girin.';
        return null;
    }

    /** Apache/LiteSpeed kuralları (ops/htaccess/redirects.generated.conf). */
    public static function htaccess(): string
    {
        $out = ["# Otomatik üretildi — panel > Yönlendirmeler. Elle düzenlemeyin.", 'RewriteEngine On'];
        foreach (self::all() as $r) {
            $src = $r['is_regex'] ? ltrim($r['source'], '^/') : '^' . preg_quote(ltrim($r['source'], '/'), null) . '$';
            if (!$r['is_regex'] && str_contains($r['source'], '?')) {
                [$p, $qs] = explode('?', $r['source'], 2);
                $out[] = 'RewriteCond %{QUERY_STRING} ^' . preg_quote($qs, null) . '$';
                $src = '^' . preg_quote(ltrim($p, '/'), null) . '$';
            }
            $src = '^' . ltrim($src, '^');
            $out[] = $r['code'] == 410 ? "RewriteRule $src - [G,L]" : "RewriteRule $src {$r['target']}? [R={$r['code']},L]";
        }
        return implode("\n", $out) . "\n";
    }
}
