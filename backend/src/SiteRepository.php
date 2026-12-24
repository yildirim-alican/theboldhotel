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

    /** INSERT … ON DUPLICATE KEY UPDATE: kayıt varsa günceller (REPLACE gibi silip eklemez; yabancı anahtar zincirini bozmaz). */
    public static function upsert(string $table, array $row): void
    {
        $cols = array_keys($row);
        $set = implode(', ', array_map(fn($c) => "`$c` = VALUES(`$c`)", $cols));
        q("INSERT INTO `$table` (`" . implode('`, `', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ") ON DUPLICATE KEY UPDATE $set", array_values($row));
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
            // Ebeveyn tablolar upsert ile yazılır (REPLACE silip ekler; ON DELETE CASCADE çeviri/bağlantı satırlarını yok ederdi).
            foreach ($site['languages'] as $i => $l) {
                self::upsert('tbh_languages', ['code' => $l['code'], 'hreflang' => $l['hreflang'], 'name' => $l['name'], 'dir' => $l['dir'], 'prefix' => $l['prefix'],
                    'og_locale' => $l['og_locale'], 'active' => (int)$l['active'], 'indexable' => (int)$l['indexable'], 'sort' => $i,
                    'is_default' => (int)($l['code'] === $site['default_lang']), 'is_x_default' => (int)($l['code'] === $site['x_default_lang'])]);
            }
            $keep = fn(array $ids) => implode(',', array_map(fn($x) => db()->quote((string)$x), $ids ?: ['__none__']));

            // 1) Medya (odalar ve simgeler buna bağlanır)
            foreach ($media as $m) {
                self::upsert('tbh_media', ['id' => $m['id'], 'folder' => $m['folder'], 'legacy_file' => $m['legacy'] ?? null, 'focus' => $m['focus'] ?? '50% 50%', 'featured' => (int)!empty($m['featured']),
                    'photographer' => isset($m['credit']['author']) ? mb_substr((string)$m['credit']['author'], 0, 120) : null, 'license' => isset($m['credit']['license']) ? mb_substr((string)$m['credit']['license'], 0, 160) : null]);
                q('DELETE FROM tbh_media_translations WHERE media_id = ?', [$m['id']]);
                foreach (['tr', 'en'] as $lang) if (!empty($m[$lang])) q('INSERT INTO tbh_media_translations (media_id, lang, alt) VALUES (?,?,?)', [$m['id'], $lang, $m[$lang]]);
            }
            $mediaIds = array_column($media, 'id');

            // 2) Seed'de olmayan eski kayıtlar (ör. kaldırılan "suite" oda tipi); sıra: oda → rota (rooms.route_key FK)
            q('DELETE FROM tbh_rooms WHERE id NOT IN (' . $keep(array_column($site['rooms'], 'id')) . ')');
            q('DELETE FROM tbh_routes WHERE route_key NOT IN (' . $keep(array_column($site['routes'], 'key')) . ')');
            q('DELETE FROM tbh_page_translations WHERE route_key NOT IN (' . $keep(array_keys($site['pages'])) . ')');
            $amenIds = array_merge(array_keys($site['amenities']), array_map(fn($a) => 'hotel:' . $a['id'], $site['hotel_amenities']));
            q('DELETE FROM tbh_amenities WHERE id NOT IN (' . $keep($amenIds) . ')');
            q('DELETE FROM tbh_places WHERE id NOT IN (' . $keep(array_column($site['places'], 'id')) . ')');

            // 3) Rotalar: önce ebeveynsiz yazılır, sonra ebeveyn bağlanır (sıra bağımsız)
            foreach ($site['routes'] as $i => $r) {
                self::upsert('tbh_routes', ['route_key' => $r['key'], 'template' => $r['template'], 'parent_key' => null, 'sort' => $i]);
                foreach ($r['slugs'] as $lang => $slug) q('REPLACE INTO tbh_route_slugs (route_key, lang, slug) VALUES (?,?,?)', [$r['key'], $lang, $slug]);
            }
            foreach ($site['routes'] as $r) if (!empty($r['parent'])) q('UPDATE tbh_routes SET parent_key = ? WHERE route_key = ?', [$r['parent'], $r['key']]);
            foreach ($site['pages'] as $key => $langs) foreach ($langs as $lang => $p) {
                q('REPLACE INTO tbh_page_translations (route_key, lang, title, description, h1, summary) VALUES (?,?,?,?,?,?)', [$key, $lang, $p['title'], $p['description'], $p['h1'], $p['summary'] ?? null]);
            }

            // 4) Olanaklar + çevirileri
            $i = 0;
            $amen = [];
            foreach ($site['amenities'] as $id => $a) $amen[] = ['id' => $id, 'scope' => 'room', 'schema' => $a['schema'], 'labels' => array_diff_key($a, ['schema' => 1])];
            foreach ($site['hotel_amenities'] as $a) $amen[] = ['id' => 'hotel:' . $a['id'], 'scope' => 'hotel', 'schema' => $a['schema'], 'labels' => array_diff_key($a, ['schema' => 1, 'id' => 1])];
            foreach ($amen as $a) {
                self::upsert('tbh_amenities', ['id' => $a['id'], 'scope' => $a['scope'], 'schema_name' => $a['schema'], 'sort' => $i++]);
                q('DELETE FROM tbh_amenity_translations WHERE amenity_id = ?', [$a['id']]);
                foreach ($a['labels'] as $lang => $label) q('INSERT INTO tbh_amenity_translations (amenity_id, lang, label) VALUES (?,?,?)', [$a['id'], $lang, $label]);
            }

            // 5) Odalar + çeviri + olanak + görsel bağlantıları
            foreach ($site['rooms'] as $i => $r) {
                self::upsert('tbh_rooms', ['id' => $r['id'], 'route_key' => $r['route'], 'hms_code' => ($r['hms_code'] ?? '') ?: null, 'size_m2' => $r['size_m2'],
                    'occupancy_min' => $r['occupancy_min'], 'occupancy_max' => $r['occupancy_max'], 'occupancy_extra' => (int)($r['occupancy_extra'] ?? 0), 'bed' => $r['bed'], 'sort' => $i]);
                q('DELETE FROM tbh_room_translations WHERE room_id = ? AND lang NOT IN (' . $keep(array_keys($r['i18n'])) . ')', [$r['id']]);
                foreach ($r['i18n'] as $lang => $t) {
                    q('REPLACE INTO tbh_room_translations (room_id, lang, name, title, description, summary, highlight, card, view) VALUES (?,?,?,?,?,?,?,?,?)',
                        [$r['id'], $lang, $t['name'], $t['title'], $t['description'], $t['summary'], $t['highlight'], ($t['card'] ?? '') ?: null, $t['view']]);
                }
                q('DELETE FROM tbh_room_amenities WHERE room_id = ?', [$r['id']]);
                foreach (array_values($r['amenities']) as $n => $aid) q('INSERT INTO tbh_room_amenities (room_id, amenity_id, sort) VALUES (?,?,?)', [$r['id'], $aid, $n]);
                q('DELETE FROM tbh_room_media WHERE room_id = ?', [$r['id']]);
                $missing = array_diff($r['images'], $mediaIds);
                if ($missing) throw new \RuntimeException("Oda {$r['id']}: medya kütüphanesinde olmayan görsel kimlikleri: " . implode(', ', $missing));
                foreach (array_values($r['images']) as $n => $mid) q('INSERT INTO tbh_room_media (room_id, media_id, sort) VALUES (?,?,?)', [$r['id'], $mid, $n]);
            }

            // 6) Yakındaki yerler
            foreach ($site['places'] as $i => $p) {
                self::upsert('tbh_places', ['id' => $p['id'], 'type' => $p['type'], 'walk_min' => $p['walk_min'], 'sort' => $i]);
                q('DELETE FROM tbh_place_translations WHERE place_id = ?', [$p['id']]);
                foreach (array_diff_key($p, ['id' => 1, 'type' => 1, 'walk_min' => 1]) as $lang => $name) q('INSERT INTO tbh_place_translations (place_id, lang, name) VALUES (?,?,?)', [$p['id'], $lang, $name]);
            }

            // 7) SSS
            q('DELETE FROM tbh_faqs');
            foreach ($site['faqs'] as $i => $f) {
                q('INSERT INTO tbh_faqs (sort) VALUES (?)', [$i]);
                $fid = (int)db()->lastInsertId();
                foreach (array_values($f['pages']) as $n => $route) q('INSERT INTO tbh_faq_pages (faq_id, route_key, sort) VALUES (?,?,?)', [$fid, $route, $n]);
                foreach (array_diff_key($f, ['pages' => 1]) as $lang => $c) q('INSERT INTO tbh_faq_translations (faq_id, lang, question, answer) VALUES (?,?,?,?)', [$fid, $lang, $c['q'], $c['a']]);
            }

            // 8) İstanbul simgeleri
            $lmIds = array_column($site['landmarks'] ?? [], 'id');
            q('DELETE FROM tbh_landmarks WHERE id NOT IN (' . $keep($lmIds) . ')');
            foreach (($site['landmarks'] ?? []) as $i => $l) {
                self::upsert('tbh_landmarks', ['id' => $l['id'], 'art' => $l['art'], 'category' => $l['category'] ?? 'monument', 'collection' => $l['collection'] ?? 'icon', 'media_id' => $l['media'] ?? null, 'verified' => (int)($l['verified'] ?? true), 'sort' => $i]);
                q('DELETE FROM tbh_landmark_translations WHERE landmark_id = ?', [$l['id']]);
                foreach (array_diff_key($l, ['id' => 1, 'art' => 1, 'category' => 1, 'collection' => 1, 'media' => 1, 'verified' => 1]) as $lang => $t) {
                    q('INSERT INTO tbh_landmark_translations (landmark_id, lang, name, district, note) VALUES (?,?,?,?,?)', [$l['id'], $lang, $t['name'], $t['district'] ?? null, $t['note'] ?? null]);
                }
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
        $roomOfRoute = array_column(q('SELECT id, route_key FROM tbh_rooms')->fetchAll(), 'id', 'route_key');
        $routes = [];
        foreach (q('SELECT * FROM tbh_routes ORDER BY sort') as $r) {
            $routes[] = array_filter([
                'key' => $r['route_key'], 'template' => $r['template'], 'parent' => $r['parent_key'], 'room' => $roomOfRoute[$r['route_key']] ?? null,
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
            $rtx[$t['room_id']][$t['lang']] = ['name' => $t['name'], 'title' => $t['title'], 'description' => $t['description'], 'summary' => $t['summary'], 'highlight' => $t['highlight'], 'card' => $t['card'], 'view' => $t['view']];
        }
        $roomAmen = []; $roomMedia = [];
        foreach (q('SELECT ra.room_id, ra.amenity_id FROM tbh_room_amenities ra JOIN tbh_amenities a ON a.id = ra.amenity_id WHERE a.verified = 1 ORDER BY ra.room_id, ra.sort') as $x) $roomAmen[$x['room_id']][] = $x['amenity_id'];
        foreach (q('SELECT room_id, media_id FROM tbh_room_media ORDER BY room_id, sort') as $x) $roomMedia[$x['room_id']][] = $x['media_id'];
        $rooms = [];
        foreach (q('SELECT * FROM tbh_rooms ORDER BY sort') as $r) {
            $size = $r['size_m2'] === null ? null : (float)$r['size_m2'];
            $rooms[] = [
                'id' => $r['id'], 'route' => $r['route_key'], 'hms_code' => (string)($r['hms_code'] ?? ''),
                'size_m2' => $size === null ? null : (fmod($size, 1.0) === 0.0 ? (int)$size : $size),
                'occupancy_min' => (int)$r['occupancy_min'], 'occupancy_max' => (int)$r['occupancy_max'],
                ...((int)$r['occupancy_extra'] > 0 ? ['occupancy_extra' => (int)$r['occupancy_extra']] : []), 'bed' => $r['bed'],
                'amenities' => $roomAmen[$r['id']] ?? [], 'images' => $roomMedia[$r['id']] ?? [], 'i18n' => $rtx[$r['id']] ?? [],
            ];
        }
        $labels = [];
        foreach (q('SELECT amenity_id, lang, label FROM tbh_amenity_translations ORDER BY amenity_id, lang') as $x) $labels[$x['amenity_id']][$x['lang']] = $x['label'];
        $amen = []; $hotelAmen = [];
        foreach (q('SELECT * FROM tbh_amenities WHERE verified = 1 ORDER BY sort') as $a) {
            if ($a['scope'] === 'room') $amen[$a['id']] = ($labels[$a['id']] ?? []) + ['schema' => $a['schema_name']];
            else $hotelAmen[] = ['id' => substr($a['id'], 6)] + ($labels[$a['id']] ?? []) + ['schema' => $a['schema_name']];
        }
        $names = [];
        foreach (q('SELECT place_id, lang, name FROM tbh_place_translations ORDER BY place_id, lang') as $x) $names[$x['place_id']][$x['lang']] = $x['name'];
        $places = [];
        foreach (q('SELECT * FROM tbh_places WHERE verified = 1 ORDER BY sort') as $p) {
            $places[] = ['id' => $p['id'], 'type' => $p['type'], 'walk_min' => $p['walk_min'] === null ? null : (int)$p['walk_min']] + ($names[$p['id']] ?? []);
        }
        $faqPages = []; $faqText = [];
        foreach (q('SELECT faq_id, route_key FROM tbh_faq_pages ORDER BY faq_id, sort') as $x) $faqPages[$x['faq_id']][] = $x['route_key'];
        foreach (q('SELECT faq_id, lang, question, answer FROM tbh_faq_translations ORDER BY faq_id, lang') as $x) $faqText[$x['faq_id']][$x['lang']] = ['q' => $x['question'], 'a' => $x['answer']];
        $faqs = [];
        foreach (q('SELECT id FROM tbh_faqs ORDER BY sort, id') as $f) $faqs[] = ['pages' => $faqPages[$f['id']] ?? []] + ($faqText[$f['id']] ?? []);
        $lmText = [];
        foreach (q('SELECT landmark_id, lang, name, district, note FROM tbh_landmark_translations ORDER BY landmark_id, lang') as $x) $lmText[$x['landmark_id']][$x['lang']] = array_filter(['name' => $x['name'], 'district' => $x['district'], 'note' => $x['note']], fn($v) => $v !== null);
        $landmarks = [];
        foreach (q('SELECT * FROM tbh_landmarks WHERE active = 1 ORDER BY sort, id') as $l) {
            $landmarks[] = array_filter(['id' => $l['id'], 'art' => $l['art'], 'collection' => $l['collection'], 'verified' => (bool)$l['verified'], 'media' => $l['media_id']], fn($v) => $v !== null) + ($lmText[$l['id']] ?? []);
        }

        return [
            'settings' => $settings,
            'languages' => array_map(fn($l) => [
                'code' => $l['code'], 'hreflang' => $l['hreflang'], 'name' => $l['name'], 'dir' => $l['dir'], 'prefix' => $l['prefix'],
                'og_locale' => $l['og_locale'], 'indexable' => (bool)$l['indexable'], 'active' => (bool)$l['active'],
            ], $langs),
            'default_lang' => $default, 'x_default_lang' => $xdef,
            'routes' => $routes, 'pages' => $pages, 'rooms' => $rooms,
            'amenities' => $amen, 'hotel_amenities' => $hotelAmen, 'places' => $places, 'faqs' => $faqs, 'landmarks' => $landmarks,
            // Yalnızca herkese açık kimlikler (GTM/GA4/Pixel/AdSense); gizli alan asla buraya girmez
            'integrations' => Integrations::publicExport(),
        ];
    }

    /** Blog/kampanya yazıları (frontend/src/data/seed/posts.json şekli). Göç edilen yazılar "guide" türündedir. */
    public static function importPosts(array $posts): void
    {
        foreach ($posts as $p) {
            $parent = !empty($p['tr_slug']) ? (q('SELECT id FROM tbh_posts WHERE slug = ?', [$p['tr_slug']])->fetchColumn() ?: null) : null;
            q('INSERT INTO tbh_posts (slug, kind, lang, translation_of, title, seo_title, description, summary, cluster, body, cover, related_route, related_room, valid_from, valid_to, promo_code, terms, status, published_at, merged_from)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
               ON DUPLICATE KEY UPDATE title = VALUES(title), seo_title = VALUES(seo_title), description = VALUES(description), summary = VALUES(summary), cluster = VALUES(cluster), body = VALUES(body), cover = VALUES(cover), related_route = VALUES(related_route)', [
                $p['slug'], $p['kind'] ?? 'guide', $p['lang'] ?? 'tr', $parent, $p['title'], $p['seo_title'], $p['description'], $p['summary'] ?? null, $p['cluster'] ?? null, $p['body'], $p['cover'] ?? null,
                $p['related_route'] ?? null, $p['related_room'] ?? null, $p['valid_from'] ?? null, $p['valid_to'] ?? null, $p['promo_code'] ?? null, $p['terms'] ?? null,
                $p['status'] ?? 'published', isset($p['published']) ? date('Y-m-d H:i:s', strtotime($p['published'])) : date('Y-m-d H:i:s'),
                json_encode($p['merged_from'] ?? []),
            ]);
        }
    }

    /** Yayındaki yazının sitedeki adresi (dile göre). */
    public static function postUrl(string $lang, string $slug): string { return ($lang === 'en' ? '/en/blog/' : '/tr/the-bold-hotel/') . $slug . '/'; }

    public static function exportPosts(string $lang = 'tr'): array
    {
        $out = [];
        foreach (q("SELECT p.*, t.slug AS tr_slug FROM tbh_posts p LEFT JOIN tbh_posts t ON t.id = p.translation_of WHERE p.status = 'published' AND p.lang = ? ORDER BY p.published_at DESC", [$lang]) as $p) {
            $out[] = [
                'slug' => $p['slug'], 'url' => self::postUrl($p['lang'], $p['slug']), 'kind' => $p['kind'], 'lang' => $p['lang'],
                'title' => $p['title'], 'seo_title' => $p['seo_title'], 'description' => $p['description'],
                'published' => date('c', strtotime($p['published_at'] ?? $p['updated_at'])), 'modified' => date('c', strtotime($p['updated_at'])),
                'cover' => $p['cover'], 'related_route' => $p['related_route'], 'related_room' => $p['related_room'],
                'valid_from' => $p['valid_from'], 'valid_to' => $p['valid_to'], 'promo_code' => $p['promo_code'], 'terms' => $p['terms'],
                'words' => str_word_count(strip_tags($p['body'])) ?: count(preg_split('/\s+/u', trim(strip_tags($p['body'])))),
                'merged_from' => json_decode($p['merged_from'] ?? '[]', true), 'body' => $p['body'],
            ] + array_filter(['summary' => $p['summary'], 'cluster' => $p['cluster'], 'tr_slug' => $p['tr_slug'],
                'keywords' => $p['tags'] ? array_values(array_filter(array_map('trim', explode(',', $p['tags'])))) : null]);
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
