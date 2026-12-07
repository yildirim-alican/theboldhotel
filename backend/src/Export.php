<?php
declare(strict_types=1);
namespace TBH;

/**
 * Panel dışa aktarımları: Excel (.xlsx), PDF ve CSV. Ek eklenti ya da kütüphane gerektirmez.
 * $sections: [['title' => ?string, 'head' => string[], 'rows' => array[]], ...]
 */
final class Export
{
    public const FORMATS = ['xlsx' => 'Excel (.xlsx)', 'pdf' => 'PDF', 'csv' => 'CSV'];
    private const MIME = ['xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'pdf' => 'application/pdf', 'csv' => 'text/csv; charset=utf-8'];

    public static function send(string $format, string $name, string $title, array $sections): never
    {
        $format = isset(self::FORMATS[$format]) ? $format : 'csv';
        $body = match ($format) { 'xlsx' => self::xlsx($sections), 'pdf' => self::pdf($title, $sections), default => self::csv($sections) };
        header('Content-Type: ' . self::MIME[$format]);
        header('Content-Disposition: attachment; filename="' . $name . '-' . date('Y-m-d') . '.' . $format . '"');
        header('Content-Length: ' . strlen($body));
        echo $body;
        exit;
    }

    /** Bölümleri tek tablo satırlarına indirger (CSV ve Excel). */
    private static function flat(array $sections): array
    {
        $out = [];
        foreach ($sections as $i => $s) {
            if ($i) $out[] = [];
            if (!empty($s['title'])) $out[] = [$s['title']];
            $out[] = $s['head'];
            foreach ($s['rows'] as $r) $out[] = array_values($r);
        }
        return $out;
    }

    public static function csv(array $sections): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        // =, +, -, @ ile başlayan ziyaretçi girdisi tablolama programında formül sayılmasın
        foreach (self::flat($sections) as $row) fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) && !is_numeric($v) ? "'$v" : (string)$v, $row), ';', '"', '');
        rewind($out);
        return (string)stream_get_contents($out);
    }

    public static function xlsx(array $sections): string
    {
        $x = fn(string $v) => htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $v) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $rows = '';
        foreach (self::flat($sections) as $row) {
            $rows .= '<row>';
            // Hücreler metin ya da sayı olarak yazılır; formül hiçbir zaman üretilmez
            foreach ($row as $v) $rows .= is_int($v) || is_float($v) ? "<c><v>$v</v></c>" : '<c t="inlineStr"><is><t xml:space="preserve">' . $x((string)$v) . '</t></is></c>';
            $rows .= '</row>';
        }
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkg = 'http://schemas.openxmlformats.org/package/2006';
        return self::zip([
            '[Content_Types].xml' => "$head<Types xmlns=\"$pkg/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/></Types>",
            '_rels/.rels' => "$head<Relationships xmlns=\"$pkg/relationships\"><Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
            'xl/workbook.xml' => "$head<workbook xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\" xmlns:r=\"$rel\"><sheets><sheet name=\"Liste\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>",
            'xl/_rels/workbook.xml.rels' => "$head<Relationships xmlns=\"$pkg/relationships\"><Relationship Id=\"rId1\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>",
            'xl/worksheets/sheet1.xml' => "$head<worksheet xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\"><cols><col min=\"1\" max=\"20\" width=\"20\" customWidth=\"1\"/></cols><sheetData>$rows</sheetData></worksheet>",
        ]);
    }

    /** Sıkıştırmasız ZIP (sunucuda zip eklentisi olmayabilir). */
    private static function zip(array $files): string
    {
        $data = $dir = '';
        foreach ($files as $name => $body) {
            $info = pack('vvvvvVVVv', 20, 0x0800, 0, 0, 0x21, crc32($body), strlen($body), strlen($body), strlen($name));
            $dir .= "PK\x01\x02" . pack('v', 20) . $info . pack('vvvvVV', 0, 0, 0, 0, 0, strlen($data)) . $name;
            $data .= "PK\x03\x04" . $info . pack('v', 0) . $name . $body;
        }
        return $data . $dir . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($dir), strlen($data), 0);
    }

    /** A4 yatay; az sütunlu listeler tablo, çok sütunlular kayıt blokları olarak yazılır. */
    public static function pdf(string $title, array $sections): string
    {
        $pages = [];
        $page = '';
        $y = 0;
        $text = function (float $x, string $s, int $size, bool $bold) use (&$page, &$y): void {
            // Ğ, İ ve Ş her görüntüleyicinin yazı tipinde bulunmaz: temel harf + aksan olarak üst üste çizilir
            $s = (string)iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', strtr($s, ['Ğ' => "\x11", 'ğ' => "\x12", 'İ' => "\x13", 'Ş' => "\x14", 'ş' => "\x15", 'ı' => "\x16", '→' => '-', "\r" => ' ', "\n" => ' ']));
            $s = strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\x16" => "\x03"]);
            // [temel harf, aksan, harf genişliği (normal, kalın), yükseltme]; aksanların genişliği 333 birimdir
            $marks = ["\x11" => ['G', "\x01", [778, 778], 0.19], "\x12" => ['g', "\x01", [556, 611], 0], "\x13" => ['I', "\x02", [278, 278], 0.19], "\x14" => ['S', "\xB8", [667, 667], 0], "\x15" => ['s', "\xB8", [500, 556], 0]];
            $s = preg_replace_callback('/[\x11-\x15]/', function (array $m) use ($marks, $size, $bold): string {
                [$letter, $mark, $widths, $rise] = $marks[$m[0]];
                $w = $widths[(int)$bold];
                return "$letter) Tj [" . (($w + 333) / 2) . '] TJ ' . ($rise * $size) . " Ts ($mark) Tj 0 Ts [" . ((333 - $w) / 2) . '] TJ (';
            }, $s);
            $page .= 'BT /' . ($bold ? 'F2' : 'F1') . " $size Tf $x $y Td ($s) Tj ET\n";
        };
        // Satır için yer açar; sayfa dolduysa yenisine geçer
        $next = function (float $height) use (&$pages, &$page, &$y): void {
            if ($y - $height >= 36) { $y -= $height; return; }
            if ($page !== '') $pages[] = $page;
            $page = '';
            $y = 559 - $height;
        };
        $wrap = function (string $s, int $width): array {
            $lines = [];
            foreach (preg_split('/\R/u', $s) ?: [''] as $para) {
                while (mb_strlen($para) > $width) {
                    $cut = mb_strrpos(mb_substr($para, 0, $width + 1), ' ') ?: $width;
                    $lines[] = mb_substr($para, 0, $cut);
                    $para = ltrim(mb_substr($para, $cut));
                }
                $lines[] = $para;
            }
            return $lines;
        };
        $next(16);
        $text(36, $title, 15, true);
        $next(14);
        $text(36, 'The Bold Hotel Şişli · ' . date('d.m.Y H:i'), 9, false);
        foreach ($sections as $s) {
            if (!empty($s['title'])) { $next(26); $text(36, $s['title'], 11, true); }
            $n = count($s['head']);
            if ($n <= 5) {
                $col = 770 / max(1, $n);
                $row = function (array $cells, bool $bold) use ($col, $wrap, $next, $text): void {
                    $cells = array_map(fn($c) => $wrap((string)$c, (int)($col / 4.8)), array_values($cells));
                    for ($l = 0, $max = max(array_map('count', $cells)); $l < $max; $l++) {
                        $next($l ? 11 : 16);
                        foreach ($cells as $i => $c) if (isset($c[$l])) $text(36 + $i * $col, $c[$l], 9, $bold);
                    }
                };
                $next(8);
                $row($s['head'], true);
                foreach ($s['rows'] as $r) $row($r, false);
            } else {
                foreach ($s['rows'] as $r) {
                    $gap = 24;
                    foreach (array_values($r) as $i => $value) {
                        if ((string)$value === '') continue;
                        foreach ($wrap($s['head'][$i] . ': ' . $value, 150) as $line) {
                            $next($gap);
                            $text(36, $line, 9, $gap === 24);
                            $gap = 12;
                        }
                    }
                }
            }
            if (!$s['rows']) { $next(16); $text(36, 'Kayıt yok.', 9, false); }
        }
        $pages[] = $page;

        $font = fn(string $name) => "<</Type/Font/Subtype/Type1/BaseFont/$name/Encoding 5 0 R>>";
        $objects = [
            1 => '<</Type/Catalog/Pages 2 0 R>>', 2 => '', 3 => $font('Helvetica'), 4 => $font('Helvetica-Bold'),
            5 => '<</Type/Encoding/BaseEncoding/WinAnsiEncoding/Differences[1/breve/dotaccent/dotlessi]>>',
        ];
        $kids = [];
        foreach ($pages as $stream) {
            $id = count($objects) + 1;
            $objects[$id] = '<</Type/Page/Parent 2 0 R/MediaBox[0 0 842 595]/Resources<</Font<</F1 3 0 R/F2 4 0 R>>>>/Contents ' . ($id + 1) . ' 0 R>>';
            $objects[$id + 1] = '<</Length ' . strlen($stream) . ">>stream\n$stream\nendstream";
            $kids[] = "$id 0 R";
        }
        $objects[2] = '<</Type/Pages/Count ' . count($kids) . '/Kids[' . implode(' ', $kids) . ']>>';
        $pdf = "%PDF-1.4\n";
        $at = [];
        foreach ($objects as $n => $body) { $at[$n] = strlen($pdf); $pdf .= "$n 0 obj\n$body\nendobj\n"; }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($at as $offset) $pdf .= sprintf("%010d 00000 n \n", $offset);
        return $pdf . 'trailer<</Size ' . (count($objects) + 1) . "/Root 1 0 R>>\nstartxref\n$xref\n%%EOF";
    }
}
