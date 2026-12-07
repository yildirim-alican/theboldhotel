<?php
declare(strict_types=1);
namespace TBH;

/**
 * Giriş doğrulaması: harf ve rakamlı tek kullanımlık kod, sunucuda SVG çizgileriyle üretilir
 * (GD eklentisi ve dış servis gerekmez; kod sayfada metin olarak yer almaz).
 * Kaba kuvvete karşı asıl koruma hız sınırı, hesap kilidi ve ikinci adımdır; bu onlara ek bir engeldir.
 */
final class Captcha
{
    private const LENGTH = 5;
    private const TTL = 300;
    // Karışan karakterler (0/O, 1/I/L, Q, 5/S) yok. Her karakter 10×14 ızgarada çizgi dizileridir.
    private const GLYPHS = [
        'A' => '0,14 5,0 10,14;2,9 8,9', 'B' => '0,0 0,14 7,14 10,11 7,7 0,7;0,0 7,0 9,3 7,7', 'C' => '10,2 7,0 3,0 0,3 0,11 3,14 7,14 10,12',
        'D' => '0,0 0,14 6,14 10,10 10,4 6,0 0,0', 'E' => '10,0 0,0 0,14 10,14;0,7 7,7', 'F' => '10,0 0,0 0,14;0,7 7,7',
        'H' => '0,0 0,14;10,0 10,14;0,7 10,7', 'K' => '0,0 0,14;10,0 0,8;3,6 10,14', 'M' => '0,14 0,0 5,7 10,0 10,14',
        'N' => '0,14 0,0 10,14 10,0', 'P' => '0,14 0,0 7,0 10,3 7,7 0,7', 'R' => '0,14 0,0 7,0 10,3 7,7 0,7;5,7 10,14',
        'T' => '0,0 10,0;5,0 5,14', 'U' => '0,0 0,11 3,14 7,14 10,11 10,0', 'V' => '0,0 5,14 10,0', 'X' => '0,0 10,14;10,0 0,14',
        'Y' => '0,0 5,7 10,0;5,7 5,14', 'Z' => '0,0 10,0 0,14 10,14',
        '2' => '0,3 3,0 7,0 10,3 10,5 0,14 10,14', '3' => '0,0 10,0 5,6 8,6 10,9 10,11 7,14 3,14 0,12', '4' => '7,14 7,0 0,10 10,10',
        '6' => '9,1 4,0 0,6 0,11 3,14 7,14 10,11 7,7 0,8', '7' => '0,0 10,0 4,14', '8' => '3,0 7,0 9,3 7,7 3,7 1,3 3,0;3,7 0,10 3,14 7,14 10,10 7,7',
        '9' => '10,6 3,7 0,3 3,0 7,0 10,3 10,8 6,14 1,13',
    ];

    /** Yeni kod üretir, oturuma özetini yazar ve resmini data URI olarak döndürür. */
    public static function image(): string
    {
        $code = self::code();
        $_SESSION['captcha'] = ['hash' => hash('sha256', $code), 'until' => time() + self::TTL];
        return 'data:image/svg+xml;base64,' . base64_encode(self::svg($code));
    }

    public static function code(): string
    {
        $chars = array_map('strval', array_keys(self::GLYPHS));
        do {
            $code = '';
            for ($i = 0; $i < self::LENGTH; $i++) $code .= $chars[random_int(0, count($chars) - 1)];
        } while (!preg_match('/[A-Z]/', $code) || !preg_match('/\d/', $code));
        return $code;
    }

    /** Doğru da yanlış da olsa kod bir kez kullanılır. */
    public static function verify(string $input): bool
    {
        $c = $_SESSION['captcha'] ?? null;
        unset($_SESSION['captcha']);
        $input = strtoupper(preg_replace('/\s+/', '', $input) ?? '');
        return $c && time() <= $c['until'] && hash_equals($c['hash'], hash('sha256', $input));
    }

    private static function svg(string $code): string
    {
        $jitter = fn(float $a) => random_int((int)(-$a * 10), (int)($a * 10)) / 10;
        $strokes = [];
        foreach (str_split($code) as $i => $char) {
            $angle = deg2rad(random_int(-16, 16));
            $scale = random_int(20, 25) / 10;
            $ox = 22 + $i * 36 + $jitter(3);
            $oy = 30 + $jitter(5);
            foreach (explode(';', self::GLYPHS[$char]) as $line) {
                $d = '';
                foreach (explode(' ', $line) as $n => $point) {
                    [$x, $y] = array_map('floatval', explode(',', $point));
                    $x = ($x - 5 + $jitter(0.8)) * $scale;
                    $y = ($y - 7 + $jitter(0.8)) * $scale;
                    $d .= ($n ? 'L' : 'M') . round($ox + $x * cos($angle) - $y * sin($angle), 1) . ' ' . round($oy + $x * sin($angle) + $y * cos($angle), 1);
                }
                $strokes[] = $d;
            }
        }
        // Karıştırıcı kısa çizgiler harflerle aynı yolun içine, rastgele sırayla yazılır
        for ($i = 0; $i < 7; $i++) {
            $x = random_int(5, 180);
            $y = random_int(5, 55);
            $strokes[] = "M$x {$y}L" . ($x + random_int(-24, 24)) . ' ' . ($y + random_int(-16, 16));
        }
        usort($strokes, fn() => random_int(-1, 1));
        return '<svg xmlns="http://www.w3.org/2000/svg" width="192" height="60" viewBox="0 0 192 60"><rect width="192" height="60" fill="#f1efea"/>'
            . '<path d="' . implode('', $strokes) . '" fill="none" stroke="#1e3530" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }
}
