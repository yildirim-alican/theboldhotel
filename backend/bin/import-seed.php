<?php
// İlk kurulum: ön yüz seed verisini (site.json + media.json) veritabanına aktarır,
// mevcut sitedeki bilinen kırık linkler için 301/410 kayıtlarını ve hedef sorguları ekler.
// Kullanım: php bin/import-seed.php [frontend/src/data/seed]
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

use TBH\SiteRepository;

$dir = rtrim($argv[1] ?? __DIR__ . '/../../frontend/src/data/seed', '/');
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

// Kullanıcının bildirdiği kırık/yanlış linkler + WordPress artıkları
$redirects = [
    ['/?page_id=243', '/iletisim/', 301, 'Eski WP kısa linki (Ulusal Turizm butonu)'],
    ['/suit-oda/', '/deluxe-oda/', 301, 'Eski 18 m² Suit Oda = Deluxe Oda (kullanıcı onayı 2026-11-24)'],
    ['/standart-oda/', '/double-standart-oda/', 301, 'Oda adı güncellendi (Double Standart)'],
    ['/lux-suit-oda/', '/deluxe-jacuzzi-suit/', 301, 'Oda adı güncellendi (Deluxe Jacuzzi Suit)'],
    ['/en/rooms/standard-room/', '/en/rooms/double-standard-room/', 301, 'Room renamed'],
    ['/en/rooms/jacuzzi-suite/', '/en/rooms/deluxe-jacuzzi-suite/', 301, 'Room renamed'],
    ['/saglik-turizmi/', '/kurumsal/', 301, 'Kurumsal sayfasında birleşti'],
    ['/acentalar/', '/kurumsal/', 301, 'Kurumsal sayfasında birleşti'],
    ['/kurumsal/saglik-turizmi/', '/kurumsal/', 301, 'Kurumsal sayfasında birleşti (tek form)'],
    ['/kurumsal/acentalar/', '/kurumsal/', 301, 'Kurumsal sayfasında birleşti (tek form)'],
    ['/en/corporate/medical-tourism/', '/en/corporate/', 301, 'Merged into the Corporate page (single form)'],
    ['/en/corporate/travel-agents/', '/en/corporate/', 301, 'Merged into the Corporate page (single form)'],
    ['/sislide-suit-otel-konforu-the-bold-hotelin-ayricaliklari/', '/the-bold-hotel/sislide-suit-otel-konforu-the-bold-hotelin-ayricaliklari/', 301, 'Kategorisiz yazılmış iç link (kaynak: /the-bold-hotel/sislide-suit-otel/) — crawl 2026-11-24'],
    ['/xmlrpc.php', null, 410, 'WordPress kaldırıldı'],
    ['/wp-login.php', null, 410, 'WordPress kaldırıldı'],
    ['/wp-admin/', null, 410, 'WordPress kaldırıldı'],
    ['/feed/', null, 410, 'WordPress kaldırıldı'],
    ['/comments/feed/', null, 410, 'WordPress kaldırıldı'],
    ['/imunify-bot-check', '/', 301, 'Bot-check sayfası linklenmemeli'],
    ['/sitemap_index.xml', '/sitemap-index.xml', 301, 'Yoast sitemap → yeni sitemap'],
    ['/page-sitemap.xml', '/sitemap-pages.xml', 301, 'Yoast sitemap'],
    ['/post-sitemap.xml', '/sitemap-pages.xml', 301, 'Yoast sitemap'],
    // WordPress arşivleri (ince/tekrar içerik) → blog listesi. /blog/ ve /the-bold-hotel/<slug>/ yazıları KORUNUR (crawl: 33 yazı).
    ['^author/[^/]+(/page/\d+)?/?$', '/blog/', 301, 'Yazar arşivi'],
    ['^category/[^/]+(/page/\d+)?/?$', '/blog/', 301, 'Kategori arşivi'],
    ['^blog/page/\d+/?$', '/blog/', 301, 'Blog sayfalama'],
    ['^the-bold-hotel/?$', '/blog/', 301, 'Kategori kökü'],
    ['^uncategorized/([^/]+)/?$', '/politikalar/$1/', 301, 'Politika yazıları → /politikalar/'],
];
foreach ($redirects as [$s, $t, $c, $n]) {
    $regex = (int)str_starts_with($s, '^');
    q('INSERT INTO tbh_redirects (source, target, code, is_regex, note) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE target = VALUES(target), code = VALUES(code), note = VALUES(note), active = 1', [$s, $t, $c, $regex, $n]);
}
// Blog birleştirme yönlendirmeleri (frontend/scripts/migrate-blog.mjs üretir)
if (is_file("$dir/blog-redirects.json")) {
    foreach (json_decode(file_get_contents("$dir/blog-redirects.json"), true) as $r) {
        q('INSERT INTO tbh_redirects (source, target, code, note) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE target = VALUES(target), code = VALUES(code), note = VALUES(note), active = 1', [$r['source'], $r['target'], $r['code'], $r['note']]);
    }
}
// Önceki seed'deki tehlikeli geçici kuralları kaldır (blog ve galeri sıralamaları korunmalı)
q("UPDATE tbh_redirects SET active = 0 WHERE source IN ('/blog/', '/galeri/') AND code = 302");
foreach ($media as $m) if (!empty($m['legacy'])) {
    $stem = preg_replace('/\.(jpe?g)$/i', '', $m['legacy']);
    q('INSERT IGNORE INTO tbh_redirects (source, target, code, is_regex, note) VALUES (?,?,301,1,?)', [
        '^wp-content/uploads/\d{4}/\d{2}/' . preg_quote($stem, '#') . '(-\d+x\d+)?\.(jpe?g|png|webp)$',
        "/media/{$m['folder']}/the-bold-hotel-sisli-{$m['id']}.jpg", 'Eski görsel → SEO adlı görsel']);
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
echo "Seed içe aktarıldı: " . count($site['routes']) . " rota, " . count($site['rooms']) . " oda, " . count($media) . " görsel, " . count($redirects) . " yönlendirme.\n";
