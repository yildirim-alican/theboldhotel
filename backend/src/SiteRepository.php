<?php
declare(strict_types=1);
namespace TBH;

/**
 * Veritabanı ↔ ön yüz veri sözleşmesi.
 * export(): Astro'nun beklediği site.json şeklini üretir (frontend/src/data/seed/site.json ile birebir aynı yapı).
 * import(): seed JSON'unu (ilk kurulum / göç) veritabanına yazar.
 */
final class SiteRepository
{
    private const SETTING_TYPES = [
        'lat' => 'float', 'lng' => 'float', 'number_of_rooms' => 'int', 'breakfast_included' => 'bool',
        'alternate_names' => 'json', 'hms_params' => 'json', 'verification' => 'json',
    ];
    private const SETTING_GROUPS = [
        'nap' => ['hotel_name', 'hotel_short', 'alternate_names', 'street', 'district', 'city', 'postal_code', 'country', 'lat', 'lng', 'phone', 'phone_display', 'whatsapp', 'email', 'instagram'],
        'hotel' => ['number_of_rooms', 'checkin_time', 'checkout_time', 'price_range', 'breakfast_included'],
        'tracking' => ['gtm_id'],
        'booking' => ['hms_booking_url', 'hms_params'],
        'maps' => ['maps_embed_url', 'maps_link'],
        'verification' => ['verification'],
        'site' => ['site_url'],
    ];

    public static function groupOf(string $key): string
    {
        foreach (self::SETTING_GROUPS as $g => $keys) if (in_array($key, $keys, true)) return $g;
        return 'general';
    }

    public static function import(array $site, array $media): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            foreach ($site['settings'] as $k => $v) {
                $type = self::SETTING_TYPES[$k] ?? 'string';
                q('REPLACE INTO tbh_settings (`key`, `value`, `type`, `group`) VALUES (?,?,?,?)',
                    [$k, $type === 'json' ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string)$v, $type, self::groupOf($k)]);
            }
            foreach ($site['languages'] as $i => $l) {
                q('REPLACE INTO tbh_languages (code, hreflang, name, dir, prefix, og_locale, active, indexable, sort, is_default, is_x_default) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                    [$l['code'], $l['hreflang'], $l['name'], $l['dir'], $l['prefix'], $l['og_locale'], (int)$l['active'], (int)$l['indexable'], $i,
                     (int)($l['code'] === $site['default_lang']), (int)($l['code'] === $site['x_default_lang'])]);
            }
            // Seed'de olmayan eski kayıtlar (ör. kaldırılan "suite" oda tipi) temizlenir
            $keep = fn(array $ids) => implode(',', array_map(fn($x) => db()->quote((string)$x), $ids ?: ['__none__']));
            q('DELETE FROM tbh_route_slugs WHERE route_key NOT IN (' . $keep(array_column($site['routes'], 'key')) . ')');
            q('DELETE FROM tbh_routes WHERE route_key NOT IN (' . $keep(array_column($site['routes'], 'key')) . ')');
            q('DELETE FROM tbh_page_translations WHERE route_key NOT IN (' . $keep(array_keys($site['pages'])) . ')');
            q('DELETE FROM tbh_room_translations WHERE room_id NOT IN (' . $keep(array_column($site['rooms'], 'id')) . ')');
            q('DELETE FROM tbh_rooms WHERE id NOT IN (' . $keep(array_column($site['rooms'], 'id')) . ')');
            $amenIds = array_merge(array_keys($site['amenities']), array_map(fn($a) => 'hotel:' . $a['id'], $site['hotel_amenities']));
            q('DELETE FROM tbh_amenities WHERE id NOT IN (' . $keep($amenIds) . ')');
            foreach ($site['routes'] as $i => $r) {
                q('REPLACE INTO tbh_routes (route_key, template, parent_key, room_id, sort) VALUES (?,?,?,?,?)', [$r['key'], $r['template'], $r['parent'] ?? null, $r['room'] ?? null, $i]);
                foreach ($r['slugs'] as $lang => $slug) q('REPLACE INTO tbh_route_slugs (route_key, lang, slug) VALUES (?,?,?)', [$r['key'], $lang, $slug]);
            }
            foreach ($site['pages'] as $key => $langs) foreach ($langs as $lang => $p) {
                q('REPLACE INTO tbh_page_translations (route_key, lang, title, description, h1, summary) VALUES (?,?,?,?,?,?)', [$key, $lang, $p['title'], $p['description'], $p['h1'], $p['summary']]);
            }
            foreach ($site['rooms'] as $i => $r) {
                q('REPLACE INTO tbh_rooms (id, route_key, hms_code, size_m2, occupancy_min, occupancy_max, bed, amenities, images, sort) VALUES (?,?,?,?,?,?,?,?,?,?)',
                    [$r['id'], $r['route'], ($r['hms_code'] ?? '') ?: null, $r['size_m2'], $r['occupancy_min'], $r['occupancy_max'], $r['bed'], json_encode($r['amenities']), json_encode($r['images']), $i]);
                foreach ($r['i18n'] as $lang => $t) {
                    q('REPLACE INTO tbh_room_translations (room_id, lang, name, title, description, summary, highlight, view) VALUES (?,?,?,?,?,?,?,?)',
                        [$r['id'], $lang, $t['name'], $t['title'], $t['description'], $t['summary'], $t['highlight'], $t['view']]);
                }
            }
            $i = 0;
            foreach ($site['amenities'] as $id => $a) {
                $labels = array_diff_key($a, ['schema' => 1]);
                q('REPLACE INTO tbh_amenities (id, scope, schema_name, labels, sort) VALUES (?,?,?,?,?)', [$id, 'room', $a['schema'], json_encode($labels, JSON_UNESCAPED_UNICODE), $i++]);
            }
            foreach ($site['hotel_amenities'] as $a) {
                $labels = array_diff_key($a, ['schema' => 1, 'id' => 1]);
                q('REPLACE INTO tbh_amenities (id, scope, schema_name, labels, sort) VALUES (?,?,?,?,?)', ['hotel:' . $a['id'], 'hotel', $a['schema'], json_encode($labels, JSON_UNESCAPED_UNICODE), $i++]);
            }
            foreach ($site['places'] as $i => $p) {
                $names = array_diff_key($p, ['id' => 1, 'type' => 1, 'walk_min' => 1]);
                q('REPLACE INTO tbh_places (id, type, walk_min, names, sort) VALUES (?,?,?,?,?)', [$p['id'], $p['type'], $p['walk_min'], json_encode($names, JSON_UNESCAPED_UNICODE), $i]);
            }
            q('DELETE FROM tbh_faqs');
            foreach ($site['faqs'] as $i => $f) {
                $content = array_diff_key($f, ['pages' => 1]);
                q('INSERT INTO tbh_faqs (pages, content, sort) VALUES (?,?,?)', [json_encode($f['pages']), json_encode($content, JSON_UNESCAPED_UNICODE), $i]);
            }
            foreach ($media as $m) {
                q('REPLACE INTO tbh_media (id, folder, legacy_file, focus, featured) VALUES (?,?,?,?,?)', [$m['id'], $m['folder'], $m['legacy'] ?? null, $m['focus'] ?? '50% 50%', (int)!empty($m['featured'])]);
                foreach (['tr', 'en'] as $lang) if (!empty($m[$lang])) q('REPLACE INTO tbh_media_translations (media_id, lang, alt) VALUES (?,?,?)', [$m['id'], $lang, $m[$lang]]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Ön yüz derlemesinin tükettiği site.json. Yalnızca aktif diller ve doğrulanmış olanaklar yayınlanır. */
    public static function export(): array
    {
        $settings = [];
        foreach (q('SELECT `key`, `value`, `type` FROM tbh_settings') as $s) {
            $settings[$s['key']] = match ($s['type']) {
                'int' => (int)$s['value'], 'float' => (float)$s['value'], 'bool' => (bool)$s['value'],
                'json' => json_decode($s['value'] ?? 'null', true), 'secret' => null, default => $s['value'] ?? '',
            };
        }
        $settings = array_filter($settings, fn($v) => $v !== null);
        $langs = q('SELECT * FROM tbh_languages ORDER BY sort')->fetchAll();
        $active = array_column(array_filter($langs, fn($l) => $l['active']), 'code');
        $default = array_values(array_filter($langs, fn($l) => $l['is_default']))[0]['code'] ?? 'tr';
        $xdef = array_values(array_filter($langs, fn($l) => $l['is_x_default']))[0]['code'] ?? 'en';

        $slugs = [];
        foreach (q('SELECT * FROM tbh_route_slugs') as $s) $slugs[$s['route_key']][$s['lang']] = $s['slug'];
        $routes = [];
        foreach (q('SELECT * FROM tbh_routes ORDER BY sort') as $r) {
            $routes[] = array_filter([
                'key' => $r['route_key'], 'template' => $r['template'], 'parent' => $r['parent_key'], 'room' => $r['room_id'],
                'slugs' => array_intersect_key($slugs[$r['route_key']] ?? [], array_flip($active)),
            ], fn($v) => $v !== null);
        }
        $pages = [];
        foreach (q('SELECT * FROM tbh_page_translations') as $p) {
            if (!in_array($p['lang'], $active, true)) continue;
            $pages[$p['route_key']][$p['lang']] = ['title' => $p['title'], 'description' => $p['description'], 'h1' => $p['h1'], 'summary' => $p['summary']];
        }
        $rtx = [];
        foreach (q('SELECT * FROM tbh_room_translations') as $t) {
            if (!in_array($t['lang'], $active, true)) continue;
            $rtx[$t['room_id']][$t['lang']] = ['name' => $t['name'], 'title' => $t['title'], 'description' => $t['description'], 'summary' => $t['summary'], 'highlight' => $t['highlight'], 'view' => $t['view']];
        }
        $verified = array_column(q("SELECT id FROM tbh_amenities WHERE verified = 1")->fetchAll(), 'id');
        $rooms = [];
        foreach (q('SELECT * FROM tbh_rooms ORDER BY sort') as $r) {
            $size = $r['size_m2'] === null ? null : (float)$r['size_m2'];
            $rooms[] = [
                'id' => $r['id'], 'route' => $r['route_key'], 'hms_code' => (string)($r['hms_code'] ?? ''),
                'size_m2' => $size === null ? null : (fmod($size, 1.0) === 0.0 ? (int)$size : $size),
                'occupancy_min' => (int)$r['occupancy_min'], 'occupancy_max' => (int)$r['occupancy_max'], 'bed' => $r['bed'],
                'amenities' => array_values(array_intersect(json_decode($r['amenities'], true), $verified)),
                'images' => json_decode($r['images'], true), 'i18n' => $rtx[$r['id']] ?? [],
            ];
        }
        $amen = []; $hotelAmen = [];
        foreach (q('SELECT * FROM tbh_amenities WHERE verified = 1 ORDER BY sort') as $a) {
            $labels = json_decode($a['labels'], true);
            if ($a['scope'] === 'room') $amen[$a['id']] = $labels + ['schema' => $a['schema_name']];
            else $hotelAmen[] = ['id' => substr($a['id'], 6)] + $labels + ['schema' => $a['schema_name']];
        }
        $places = [];
        foreach (q('SELECT * FROM tbh_places WHERE verified = 1 ORDER BY sort') as $p) {
            $places[] = ['id' => $p['id'], 'type' => $p['type'], 'walk_min' => $p['walk_min'] === null ? null : (int)$p['walk_min']] + json_decode($p['names'], true);
        }
        $faqs = [];
        foreach (q('SELECT * FROM tbh_faqs ORDER BY sort') as $f) $faqs[] = ['pages' => json_decode($f['pages'], true)] + json_decode($f['content'], true);

        return [
            'settings' => $settings,
            'languages' => array_map(fn($l) => [
                'code' => $l['code'], 'hreflang' => $l['hreflang'], 'name' => $l['name'], 'dir' => $l['dir'], 'prefix' => $l['prefix'],
                'og_locale' => $l['og_locale'], 'indexable' => (bool)$l['indexable'], 'active' => (bool)$l['active'],
            ], $langs),
            'default_lang' => $default, 'x_default_lang' => $xdef,
            'routes' => $routes, 'pages' => $pages, 'rooms' => $rooms,
            'amenities' => $amen, 'hotel_amenities' => $hotelAmen, 'places' => $places, 'faqs' => $faqs,
            // Yalnızca herkese açık kimlikler (GTM/GA4/Pixel/AdSense); gizli alan asla buraya girmez
            'integrations' => Integrations::publicExport(),
        ];
    }

    /** Blog/kampanya yazıları (frontend/src/data/seed/posts.json şekli). Göç edilen yazılar "guide" türündedir. */
    public static function importPosts(array $posts): void
    {
        foreach ($posts as $p) {
            q('INSERT INTO tbh_posts (slug, kind, lang, title, seo_title, description, body, cover, related_route, related_room, valid_from, valid_to, promo_code, terms, status, published_at, merged_from)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
               ON DUPLICATE KEY UPDATE title = VALUES(title), seo_title = VALUES(seo_title), description = VALUES(description), body = VALUES(body), cover = VALUES(cover), related_route = VALUES(related_route)', [
                $p['slug'], $p['kind'] ?? 'guide', $p['lang'] ?? 'tr', $p['title'], $p['seo_title'], $p['description'], $p['body'], $p['cover'] ?? null,
                $p['related_route'] ?? null, $p['related_room'] ?? null, $p['valid_from'] ?? null, $p['valid_to'] ?? null, $p['promo_code'] ?? null, $p['terms'] ?? null,
                $p['status'] ?? 'published', isset($p['published']) ? date('Y-m-d H:i:s', strtotime($p['published'])) : date('Y-m-d H:i:s'),
                json_encode($p['merged_from'] ?? []),
            ]);
        }
    }

    public static function exportPosts(): array
    {
        $out = [];
        foreach (q("SELECT * FROM tbh_posts WHERE status = 'published' ORDER BY published_at DESC") as $p) {
            $out[] = [
                'slug' => $p['slug'], 'url' => '/the-bold-hotel/' . $p['slug'] . '/', 'kind' => $p['kind'], 'lang' => $p['lang'],
                'title' => $p['title'], 'seo_title' => $p['seo_title'], 'description' => $p['description'],
                'published' => date('c', strtotime($p['published_at'] ?? $p['updated_at'])), 'modified' => date('c', strtotime($p['updated_at'])),
                'cover' => $p['cover'], 'related_route' => $p['related_route'], 'related_room' => $p['related_room'],
                'valid_from' => $p['valid_from'], 'valid_to' => $p['valid_to'], 'promo_code' => $p['promo_code'], 'terms' => $p['terms'],
                'words' => str_word_count(strip_tags($p['body'])) ?: count(preg_split('/\s+/u', trim(strip_tags($p['body'])))),
                'merged_from' => json_decode($p['merged_from'] ?? '[]', true), 'body' => $p['body'],
            ];
        }
        return $out;
    }

    /** Medya manifest'i (frontend/src/data/seed/media.json şekli). */
    public static function exportMedia(): array
    {
        $alts = [];
        foreach (q('SELECT * FROM tbh_media_translations') as $t) $alts[$t['media_id']][$t['lang']] = $t['alt'];
        $out = [];
        foreach (q('SELECT * FROM tbh_media ORDER BY created_at, id') as $m) {
            $out[] = array_filter(['id' => $m['id'], 'legacy' => $m['legacy_file'], 'folder' => $m['folder'], 'focus' => $m['focus'], 'featured' => (bool)$m['featured'] ?: null], fn($v) => $v !== null)
                + ($alts[$m['id']] ?? []);
        }
        return $out;
    }
}
