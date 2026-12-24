<?php
declare(strict_types=1);
namespace TBH;

/**
 * Editörden gelen yazı metni için izin listeli temizleyici (ek PHP eklentisi gerektirmez).
 * Etiketler girdiden kopyalanmaz: yalnızca listedeki etiket ve öznitelikler, değerleri çözülüp yeniden kaçışlanarak
 * baştan yazılır. Etiket sayılmayan her "<" metne çevrilir; böylece bozuk ya da gizlenmiş işaretleme çalışmaz.
 */
final class Html
{
    private const ALLOWED = [
        'p' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'ul' => [], 'ol' => [], 'li' => [], 'strong' => [], 'em' => [], 'blockquote' => [], 'br' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'],
        'a' => ['href', 'title', 'target', 'rel'], 'img' => ['data-media', 'alt', 'width', 'height'], 'figure' => [], 'figcaption' => [],
    ];
    private const ALIAS = ['b' => 'strong', 'i' => 'em'];

    public static function clean(string $html): string
    {
        // Görünür metni olmayan bölümler içerikleriyle birlikte atılır
        $html = preg_replace(['/<!--.*?-->/s', '#<(script|style|template|noscript|iframe|object|svg|math)\b.*?</\1\s*>#is'], '', $html) ?? '';
        $out = preg_replace_callback('#<(/?)([a-z][a-z0-9]*)((?:[^<>"\']++|"[^"]*+"|\'[^\']*+\')*+)>|<#i', [self::class, 'tag'], $html);
        return $out ?? htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function tag(array $m): string
    {
        if (!isset($m[2])) return '&lt;';
        $name = strtolower($m[2]);
        $name = self::ALIAS[$name] ?? $name;
        if (!isset(self::ALLOWED[$name])) return '';
        if ($m[1] === '/') return in_array($name, ['br', 'img'], true) ? '' : "</$name>";
        $attrs = [];
        preg_match_all('/([a-z][\w:-]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/i', $m[3], $found, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        foreach ($found as $a) {
            $key = strtolower($a[1]);
            if (isset($attrs[$key]) || !in_array($key, self::ALLOWED[$name], true)) continue;
            $value = self::value($key, html_entity_decode((string)($a[2] ?? $a[3] ?? $a[4]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($value !== null) $attrs[$key] = $value;
        }
        if ($name === 'img' && !isset($attrs['data-media'])) return '';   // yalnızca medya kütüphanesindeki görseller
        if (isset($attrs['target']) && !str_contains($attrs['rel'] ?? '', 'noopener')) $attrs['rel'] = trim(($attrs['rel'] ?? '') . ' noopener');
        $out = "<$name";
        foreach ($attrs as $key => $value) $out .= ' ' . $key . '="' . htmlspecialchars($value, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8') . '"';
        return $out . '>';
    }

    /** Geçersiz değerde null: öznitelik yazılmaz. */
    private static function value(string $key, string $v): ?string
    {
        $v = trim($v);
        return match ($key) {
            'href' => self::safeUrl($v) ? $v : null,
            'data-media' => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $v) ? $v : null,
            'target' => $v === '_blank' ? $v : null,
            'rel' => preg_match('/^[a-z ]{1,60}$/', $v) ? $v : null,
            'scope' => in_array($v, ['row', 'col'], true) ? $v : null,
            'colspan', 'rowspan', 'width', 'height' => preg_match('/^\d{1,4}$/', $v) ? $v : null,
            default => mb_substr($v, 0, 250),
        };
    }

    /** http(s), e-posta, telefon, site içi yol ya da sayfa içi çapa. javascript:, data: ve benzeri şemalar geçmez. */
    public static function safeUrl(string $url): bool
    {
        return !preg_match('/[\x00-\x20\x7F\\\\]/', $url) && (bool)preg_match('~^(?:https?://[^/]|mailto:|tel:|/(?!/)|#)~i', $url);
    }
}
