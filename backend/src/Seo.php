<?php
declare(strict_types=1);
namespace TBH;

/** Otomatik arama başlığı, açıklaması ve etiket önerisi (panelde boş bırakılan alanlar için). */
final class Seo
{
    private const STOP = ['ve', 'ile', 'bir', 'bu', 'için', 'icin', 'da', 'de', 'ya', 'veya', 'en', 'mi', 'mı', 'mu', 'mü', 'nasıl', 'nedir', 'olan', 'gibi', 'daha', 'çok', 'her', 'the', 'and', 'for'];

    private static function clip(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) return $text;
        $cut = mb_substr($text, 0, $max + 1);
        $space = mb_strrpos($cut, ' ');
        return rtrim(mb_substr($cut, 0, $space ?: $max), " ,;:–-|");
    }

    /** 50–60 karakter hedeflenir: kısa başlığa otel adı ve semt eklenir. */
    public static function title(string $text, string $lang = 'tr'): string
    {
        $t = trim((string)preg_replace('/\s+/u', ' ', $text));
        $tails = $lang === 'tr' ? [' | The Bold Hotel Şişli', ' | The Bold Hotel', ' – Mecidiyeköy', ' – İstanbul', ' Rehberi']
            : [' | The Bold Hotel Sisli', ' | The Bold Hotel', ' – Mecidiyekoy', ' – Istanbul', ' Guide'];
        foreach ($tails as $tail) {
            if (mb_strlen($t) >= 50) break;
            if (mb_strlen($t . $tail) <= 60 && !str_contains($t, trim($tail, ' |–'))) $t .= $tail;
        }
        return self::clip($t, 60);
    }

    /** 140–160 karakter hedeflenir: metnin ilk cümlelerinden alınır. */
    public static function description(string $htmlOrText): string
    {
        $plain = html_entity_decode(strip_tags(str_replace('<', ' <', $htmlOrText)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim((string)preg_replace('/\s+/u', ' ', $plain));
        if (mb_strlen($plain) <= 160) return $plain;
        return rtrim(self::clip($plain, 157), '.') . '…';
    }

    /** Başlık ve metinden en sık geçen anlamlı sözcükler + otelin sabit etiketleri. */
    public static function tags(string $title, string $body): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $title . ' ' . $title . ' ' . $title . ' ' . strip_tags($body))), -1, PREG_SPLIT_NO_EMPTY);
        $count = [];
        foreach ($words as $w) if (mb_strlen($w) > 3 && !in_array($w, self::STOP, true)) $count[$w] = ($count[$w] ?? 0) + 1;
        arsort($count);
        return implode(', ', array_slice(array_unique(array_merge(array_keys(array_slice($count, 0, 5, true)), ['mecidiyeköy otel', 'şişli otel'])), 0, 7));
    }
}
