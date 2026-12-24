<?php
declare(strict_types=1);
namespace TBH;

/**
 * Başlangıç içeriği: ön yüz seed verisi (site.json, media.json, posts*.json) veritabanına aktarılır; bilinen eski adresler
 * için 301 kayıtları ve hedef sorgular eklenir. Komut satırı (bin/import-seed.php) ve tarayıcıdaki ilk kurulum aynı yolu kullanır.
 */
final class Seed
{
    /** Yayın paketinde seed, tbh-backend/data/seed altında gelir; depoda ön yüz klasöründedir. */
    public static function defaultDir(): ?string
    {
        foreach ([TBH_ROOT . '/data/seed', TBH_ROOT . '/../frontend/src/data/seed'] as $d) if (is_file("$d/site.json")) return $d;
        return null;
    }

    /** Hiç oda ve sayfa yoksa içerik boştur. */
    public static function isEmpty(): bool
    {
        return !q('SELECT 1 FROM tbh_rooms LIMIT 1')->fetchColumn() && !q('SELECT 1 FROM tbh_routes LIMIT 1')->fetchColumn();
    }

    public static function import(string $dir): string
    {
        $dir = rtrim($dir, '/');
        $site = json_decode(file_get_contents("$dir/site.json"), true, 512, JSON_THROW_ON_ERROR);
        $media = json_decode(file_get_contents("$dir/media.json"), true, 512, JSON_THROW_ON_ERROR);
        SiteRepository::import($site, $media);
        // Önce Türkçe yazılar: İngilizce sürümler onlara bağlanır.
        foreach (['posts.json', 'posts.en.json'] as $f) if (is_file("$dir/$f")) SiteRepository::importPosts(json_decode(file_get_contents("$dir/$f"), true, 512, JSON_THROW_ON_ERROR));

        // Diğer diller: tanımlı ama pasif (panel > Diller'den açılır)
        $more = [
            ['de', 'de', 'Deutsch', 'ltr', 'de_DE', 1], ['ru', 'ru', 'Русский', 'ltr', 'ru_RU', 1], ['ar', 'ar', 'العربية', 'rtl', 'ar_AR', 1],
            ['fa', 'fa', 'فارسی', 'rtl', 'fa_IR', 2], ['fr', 'fr', 'Français', 'ltr', 'fr_FR', 2], ['es', 'es', 'Español', 'ltr', 'es_ES', 2],
            ['it', 'it', 'Italiano', 'ltr', 'it_IT', 2], ['nl', 'nl', 'Nederlands', 'ltr', 'nl_NL', 2], ['zh-hans', 'zh-Hans', '简体中文', 'ltr', 'zh_CN', 3],
            ['ja', 'ja', '日本語', 'ltr', 'ja_JP', 3], ['ko', 'ko', '한국어', 'ltr', 'ko_KR', 3], ['pt', 'pt', 'Português', 'ltr', 'pt_PT', 3],
        ];
        foreach ($more as $i => [$code, $hl, $name, $dirn, $og, $wave]) {
            q('INSERT IGNORE INTO tbh_languages (code, hreflang, name, dir, prefix, og_locale, active, indexable, wave, sort) VALUES (?,?,?,?,?,?,0,0,?,?)', [$code, $hl, $name, $dirn, $code, $og, $wave, 10 + $i]);
        }

        // Yalnızca arama sonuçlarında hâlâ karşılaşılabilecek, adı veya yeri değişen sayfalar
        $redirects = [
            ['/suit-oda/', '/tr/deluxe-oda/', 301, 'Eski 18 m² Suit Oda = Deluxe Oda (kullanıcı onayı 2026-11-24)'],
            ['/standart-oda/', '/tr/double-standart-oda/', 301, 'Oda adı güncellendi (Double Standart)'],
            ['/lux-suit-oda/', '/tr/deluxe-jacuzzi-suit/', 301, 'Oda adı güncellendi (Deluxe Jacuzzi Suit)'],
            ['/saglik-turizmi/', '/tr/kurumsal/', 301, 'Kurumsal sayfasında birleşti'],
            ['/acentalar/', '/tr/kurumsal/', 301, 'Kurumsal sayfasında birleşti'],
            ['^the-bold-hotel/?$', '/tr/blog/', 301, 'Kategori kökü'],
            ['^uncategorized/([^/]+)/?$', '/tr/politikalar/$1/', 301, 'Politika yazıları → /tr/politikalar/'],
        ];
        foreach ($redirects as [$s, $t, $c, $n]) {
            q('INSERT INTO tbh_redirects (source, target, code, is_regex, note) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE target = VALUES(target), code = VALUES(code), note = VALUES(note), active = 1', [$s, $t, $c, (int)str_starts_with($s, '^'), $n]);
        }

        $keywords = [
            ['bolge', 'tr', 'Şişli otel', 'home'], ['bolge', 'tr', 'Mecidiyeköy otel', 'home'], ['bolge', 'en', 'hotel in Şişli Istanbul', 'home'],
            ['konum', 'en', 'hotel near Cevahir Mall', 'location'], ['konum', 'tr', 'Cevahir AVM yakını otel', 'location'],
            ['oda', 'tr', 'Şişli jakuzili otel', 'room-jacuzzi'], ['oda', 'en', 'Istanbul jacuzzi suite', 'room-jacuzzi'],
            ['saglik', 'en', 'hotel near hospitals Şişli', 'corporate'], ['saglik', 'tr', 'Şişli hastane yakını otel', 'corporate'],
            ['b2b', 'en', 'Istanbul hotel contract rates', 'corporate'], ['ulasim', 'tr', 'İstanbul Havalimanı transferli otel', 'location'],
        ];
        foreach ($keywords as [$c, $l, $qq, $r]) q('INSERT IGNORE INTO tbh_keywords (cluster, lang, query, target_route) VALUES (?,?,?,?)', [$c, $l, $qq, $r]);

        foreach (['Google Business Profile', 'Booking.com', 'Expedia', 'TripAdvisor', 'Yandex Business', 'Apple Business Connect', 'Bing Places', 'Wikidata', 'Instagram'] as $p) {
            if (!q('SELECT 1 FROM tbh_external_profiles WHERE platform = ?', [$p])->fetch()) q('INSERT INTO tbh_external_profiles (platform) VALUES (?)', [$p]);
        }
        return "Seed içe aktarıldı: " . count($site['routes']) . " rota, " . count($site['rooms']) . " oda, " . count($media) . " görsel, " . count($redirects) . " yönlendirme.";
    }
}
