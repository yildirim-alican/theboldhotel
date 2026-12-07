<?php
declare(strict_types=1);
namespace TBH;

/** Site içeriği ekranları: sayfalar, odalar, görseller, yönlendirmeler, arama görünürlüğü, diller. */
final class AdminContent
{
    /** Title/description uzunluk ve eksik çeviri sorunları (SEO stüdyosu özeti). */
    public static function metaIssues(): array
    {
        $issues = [];
        $active = array_column(q('SELECT code FROM tbh_languages WHERE active = 1')->fetchAll(), 'code');
        $rows = array_merge(
            q('SELECT p.route_key k, p.lang, p.title, p.description FROM tbh_page_translations p JOIN tbh_languages l ON l.code = p.lang AND l.active = 1')->fetchAll(),
            q('SELECT CONCAT("room-", p.room_id) k, p.lang, p.title, p.description FROM tbh_room_translations p JOIN tbh_languages l ON l.code = p.lang AND l.active = 1')->fetchAll(),
        );
        $seen = [];
        foreach ($rows as $r) {
            $seen[$r['k']][$r['lang']] = true;
            if (!meta_len_ok($r['title'], 'title')) $issues[] = ['k' => $r['k'], 'lang' => $r['lang'], 'type' => 'length', 'msg' => 'Arama başlığı ' . mb_strlen($r['title']) . ' karakter'];
            if (!meta_len_ok($r['description'], 'description')) $issues[] = ['k' => $r['k'], 'lang' => $r['lang'], 'type' => 'length', 'msg' => 'Arama açıklaması ' . mb_strlen($r['description']) . ' karakter'];
        }
        foreach ($seen as $k => $langs) foreach ($active as $l) if (empty($langs[$l])) $issues[] = ['k' => $k, 'lang' => $l, 'type' => 'translation', 'msg' => 'Çeviri eksik'];
        $noAlt = q('SELECT m.id FROM tbh_media m LEFT JOIN tbh_media_translations t ON t.media_id = m.id AND t.lang = "en" WHERE t.alt IS NULL OR t.alt = ""')->fetchAll();
        foreach ($noAlt as $m) $issues[] = ['k' => 'media:' . $m['id'], 'lang' => 'en', 'type' => 'alt', 'msg' => 'Görsel açıklaması eksik'];
        return $issues;
    }

    public static function languages(bool $post): never
    {
        Auth::require('settings');
        if ($post) {
            $code = (string)($_POST['code'] ?? '');
            $field = in_array($_POST['field'] ?? '', ['active', 'indexable'], true) ? $_POST['field'] : null;
            if ($field) {
                q("UPDATE tbh_languages SET `$field` = 1 - `$field` WHERE code = ? AND is_default = 0", [$code]);
                audit('toggle', 'language', $code, null, ['field' => $field]);
            }
            redirect('/admin/diller');
        }
        render('languages', ['title' => 'Diller', 'langs' => q('SELECT l.*, (SELECT COUNT(*) FROM tbh_page_translations p WHERE p.lang = l.code) pages FROM tbh_languages l ORDER BY sort')->fetchAll()]);
    }

    public static function pages(bool $post): never
    {
        $u = Auth::require('pages');
        $key = (string)($_GET['key'] ?? $_POST['key'] ?? '');
        $lang = (string)($_GET['lang'] ?? $_POST['lang'] ?? 'tr');
        if ($u['role'] === 'translator' && $lang !== $u['translator_lang']) { http_response_code(403); exit('Yalnızca atandığınız dili düzenleyebilirsiniz.'); }
        if (!q('SELECT 1 FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn()) redirect('/admin/sayfalar');
        if ($post && $key && ($_POST['action'] ?? '') === 'blocks') {
            if ($u['role'] !== 'translator') { Structure::saveBlocks((string)q('SELECT template FROM tbh_routes WHERE route_key = ?', [$key])->fetchColumn(), (array)($_POST['show'] ?? [])); flash('Sayfa yapısı kaydedildi. Siteye bir sonraki yayında yansır.'); }
            redirect('/admin/sayfalar?key=' . rawurlencode($key) . '&lang=' . rawurlencode($lang));
        }
        if ($post && $key) {
            $f = fn($k, $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
            $new = ['title' => $f('title', 120), 'description' => $f('description', 320), 'h1' => $f('h1', 200), 'summary' => $f('summary', 2000), 'status' => in_array($_POST['status'] ?? '', ['draft', 'llm', 'reviewed', 'approved'], true) ? $_POST['status'] : 'draft'];
            $new['title'] = $new['title'] ?: (in_array($lang, ['tr', 'en'], true) ? Seo::title($new['h1'], $lang) : mb_substr($new['h1'], 0, 60));
            $new['description'] = $new['description'] ?: Seo::description($new['summary']);
            $old = q('SELECT title, description, h1, summary, status FROM tbh_page_translations WHERE route_key = ? AND lang = ?', [$key, $lang])->fetch() ?: null;
            q('REPLACE INTO tbh_page_translations (route_key, lang, title, description, h1, summary, status, updated_by) VALUES (?,?,?,?,?,?,?,?)', [$key, $lang, ...array_values($new), $u['id']]);
            if (isset($_POST['slug'])) {
                $slug = implode('/', array_filter(array_map([Uploads::class, 'slug'], explode('/', (string)$_POST['slug']))));
                $oldSlug = q('SELECT slug FROM tbh_route_slugs WHERE route_key = ? AND lang = ?', [$key, $lang])->fetchColumn();
                if ($key !== 'home' && $slug !== '' && $oldSlug !== false && $slug !== $oldSlug) {
                    q('REPLACE INTO tbh_route_slugs (route_key, lang, slug) VALUES (?,?,?)', [$key, $lang, $slug]);
                    $prefix = q('SELECT prefix FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn();
                    $mk = fn($s) => '/' . trim(($prefix ? "$prefix/" : '') . $s, '/') . '/';
                    q('INSERT IGNORE INTO tbh_redirects (source, target, code, note) VALUES (?,?,301,?)', [$mk($oldSlug), $mk($slug), 'Sayfa adresi değişikliği (otomatik)']);
                    flash('Sayfa adresi değişti; eski adres yenisine yönlendirildi.');
                }
            }
            if ($key === 'gallery' && isset($_POST['gallery_sent']) && $u['role'] !== 'translator') {
                $ids = array_values(array_filter((array)($_POST['gallery'] ?? []), fn($x) => is_string($x) && isset(Uploads::library()[$x])));
                q('REPLACE INTO tbh_settings (`key`, `value`, `type`, `group`) VALUES ("gallery_hotel",?,"json","site")', [json_encode($ids)]);
            }
            audit('update', 'page', "$key:$lang", $old, $new);
            $warn = [];
            if (!meta_len_ok($new['title'], 'title')) $warn[] = 'arama başlığı önerilen uzunlukta değil';
            if (!meta_len_ok($new['description'], 'description')) $warn[] = 'arama açıklaması önerilen uzunlukta değil';
            if (!q('SELECT active FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn()) $warn = [];
            flash('Kaydedildi.' . ($warn ? ' Uyarı: ' . implode(', ', $warn) . ' — düzeltilmeden yayın yapılamayabilir.' : ''), $warn ? 'warn' : 'ok');
            redirect("/admin/sayfalar?key=$key&lang=$lang");
        }
        $langs = q('SELECT code, name, active FROM tbh_languages ORDER BY sort')->fetchAll();
        if ($key && str_starts_with($key, 'room-')) redirect('/admin/odalar?id=' . rawurlencode(substr($key, 5)) . '&lang=' . rawurlencode($lang));
        if ($key) {
            $row = q('SELECT * FROM tbh_page_translations WHERE route_key = ? AND lang = ?', [$key, $lang])->fetch() ?: [];
            $src = q('SELECT * FROM tbh_page_translations WHERE route_key = ? AND lang = "tr"', [$key])->fetch() ?: [];
            $slug = q('SELECT slug FROM tbh_route_slugs WHERE route_key = ? AND lang = ?', [$key, $lang])->fetchColumn();
            render('page_edit', ['tpl' => (string)q('SELECT template FROM tbh_routes WHERE route_key = ?', [$key])->fetchColumn(), 'conn' => self::connections($key), 'title' => Labels::route($key), 'key' => $key, 'lang' => $lang, 'row' => $row, 'src' => $src, 'langs' => $langs, 'slug' => $slug,
                'have' => q('SELECT lang FROM tbh_page_translations WHERE route_key = ?', [$key])->fetchAll(\PDO::FETCH_COLUMN)]);
        }
        render('pages', ['title' => 'Sayfalar', 'rows' => self::pageMap()]);
    }

    /** Sayfa listesi: bağlantılı içerik sayıları ve uyarılar. Oda sayfaları oda kaydından düzenlenir. */
    private static function pageMap(): array
    {
        $issues = [];
        foreach (self::metaIssues() as $i) $issues[$i['k']][] = strtoupper($i['lang']) . ': ' . $i['msg'];
        $posts = array_column(q('SELECT related_route, COUNT(*) n FROM tbh_posts WHERE related_route IS NOT NULL GROUP BY related_route')->fetchAll(), 'n', 'related_route');
        $faqs = array_column(q('SELECT route_key, COUNT(*) n FROM tbh_faq_pages GROUP BY route_key')->fetchAll(), 'n', 'route_key');
        $photos = array_column(q('SELECT room_id, COUNT(*) n FROM tbh_room_media GROUP BY room_id')->fetchAll(), 'n', 'room_id');
        $routes = q('SELECT route_key FROM tbh_routes ORDER BY sort')->fetchAll(\PDO::FETCH_COLUMN);
        $rows = [];
        foreach ($routes as $key) {
            $room = str_starts_with($key, 'room-') ? substr($key, 5) : null;
            $links = [];
            if ($key === 'rooms') $links[] = count(Labels::rooms()) . ' oda';
            if (!empty($posts[$key])) $links[] = $posts[$key] . ' blog yazısı';
            if (!empty($faqs[$key])) $links[] = $faqs[$key] . ' sık sorulan soru';
            if ($room && !empty($photos[$room])) $links[] = $photos[$room] . ' fotoğraf';
            $rows[] = ['key' => $key, 'child' => (bool)$room, 'path' => Labels::path($key), 'links' => $links, 'issues' => $issues[$key] ?? [],
                'edit' => $room ? '/admin/odalar?id=' . rawurlencode($room) . '&lang=' : ($key === 'home' ? '/admin/anasayfa?lang=' : '/admin/sayfalar?key=' . rawurlencode($key) . '&lang=')];
        }
        return $rows;
    }

    /** Bir sayfanın bağlantılı olduğu içerikler (düzenleme ekranının yan paneli). */
    private static function connections(string $key): array
    {
        $conn = [];
        if ($key === 'rooms') foreach (Labels::rooms() as $id => $name) $conn['Listelenen odalar'][] = [$name, '/admin/odalar?id=' . rawurlencode($id) . '&lang=tr'];
        if (str_starts_with($key, 'room-')) $conn['Üst sayfa'] = [['Odalar', '/admin/sayfalar?key=rooms&lang=tr']];
        $room = str_starts_with($key, 'room-') ? substr($key, 5) : '';
        $conn['Bu sayfaya yönlendiren blog yazıları'] = array_map(fn($p) => [$p['title'], '/admin/blog?id=' . $p['id']],
            q('SELECT id, title FROM tbh_posts WHERE related_route = ? OR (related_room IS NOT NULL AND related_room = ?) ORDER BY updated_at DESC', [$key, $room])->fetchAll());
        $conn['Sık sorulan sorular'] = array_map(fn($f) => [$f['question'], null],
            q('SELECT t.question FROM tbh_faq_pages p JOIN tbh_faq_translations t ON t.faq_id = p.faq_id AND t.lang = "tr" WHERE p.route_key = ? ORDER BY p.sort', [$key])->fetchAll());
        $conn['Bu adrese yönlendirilen eski adresler'] = array_map(fn($r) => [$r['source'], null],
            q('SELECT source FROM tbh_redirects WHERE active = 1 AND target = ?', [Labels::path($key)])->fetchAll());
        return $conn;
    }

    public static function rooms(bool $post): never
    {
        $u = Auth::require('rooms');
        $id = (string)($_GET['id'] ?? $_POST['id'] ?? '');
        $lang = (string)($_GET['lang'] ?? $_POST['lang'] ?? 'tr');
        $action = (string)($_POST['action'] ?? '');
        if (!q('SELECT 1 FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn()) redirect('/admin/odalar');
        if ($post && $action !== '') {
            if ($u['role'] === 'translator') { flash('Bu işlem için yetkiniz yok.', 'err'); redirect('/admin/odalar'); }
            if ($action === 'blocks') {
                Structure::saveBlocks('room', (array)($_POST['show'] ?? []));
                flash('Oda sayfası yapısı kaydedildi. Siteye bir sonraki yayında yansır.');
                redirect('/admin/odalar?id=' . rawurlencode($id) . '&lang=' . rawurlencode($lang));
            }
            if ($action === 'sort') { Structure::reorderRooms(array_values(array_filter((array)($_POST['order'] ?? []), 'is_string'))); flash('Oda sırası kaydedildi.'); }
            if ($action === 'delete' && Structure::deleteRoom($id)) flash('Oda kaldırıldı. Eski adresi Odalar sayfasına yönlendirildi.');
            if ($action === 'add') {
                [$ok, $result] = Structure::addRoom((string)($_POST['name_tr'] ?? ''), (string)($_POST['name_en'] ?? ''));
                if ($ok) { flash('Oda eklendi. Fotoğraf ve bilgileri tamamlayın; bir sonraki yayında görünür.'); redirect("/admin/odalar?id=$result&lang=tr"); }
                flash($result, 'err');
            }
            redirect('/admin/odalar');
        }
        if ($post && $id) {
            $f = fn($k, $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
            $new = ['name' => $f('name', 120), 'title' => $f('title', 120), 'description' => $f('description', 320), 'summary' => $f('summary', 2000), 'highlight' => $f('highlight', 160), 'view' => $f('view', 80)];
            $new['title'] = $new['title'] ?: (in_array($lang, ['tr', 'en'], true) ? Seo::title($new['name'] . ($lang === 'tr' ? ' Şişli' : ' in Sisli'), $lang) : mb_substr($new['name'], 0, 60));
            $new['description'] = $new['description'] ?: Seo::description($new['summary']);
            q('REPLACE INTO tbh_room_translations (room_id, lang, name, title, description, summary, highlight, view) VALUES (?,?,?,?,?,?,?,?)', [$id, $lang, ...array_values($new)]);
            if ($u['role'] !== 'translator' && isset($_POST['size_m2'])) {
                $size = trim((string)($_POST['size_m2'] ?? ''));
                q('UPDATE tbh_rooms SET size_m2 = ?, occupancy_min = ?, occupancy_max = ?, occupancy_extra = ?, bed = ?, verified = ? WHERE id = ?', [$size === '' ? null : (float)$size, (int)$_POST['occupancy_min'], (int)$_POST['occupancy_max'], max(0, min(3, (int)($_POST['occupancy_extra'] ?? 0))), in_array($_POST['bed'] ?? '', ['single', 'twin', 'double', 'king', 'double_or_twin'], true) ? $_POST['bed'] : null, (int)!empty($_POST['verified']), $id]);
            }
            if ($u['role'] !== 'translator' && q('SELECT 1 FROM tbh_rooms WHERE id = ?', [$id])->fetchColumn()) {
                if (isset($_POST['amenities_sent'])) {
                    q('DELETE FROM tbh_room_amenities WHERE room_id = ?', [$id]);
                    $valid = q('SELECT id FROM tbh_amenities ORDER BY sort')->fetchAll(\PDO::FETCH_COLUMN);
                    foreach (array_values(array_intersect($valid, (array)($_POST['amenities'] ?? []))) as $n => $aid) q('INSERT INTO tbh_room_amenities (room_id, amenity_id, sort) VALUES (?,?,?)', [$id, $aid, $n]);
                }
                if (isset($_POST['images_sent'])) {
                    $chosen = array_values(array_filter((array)($_POST['images'] ?? []), 'is_string'));
                    q('DELETE FROM tbh_room_media WHERE room_id = ?', [$id]);
                    $n = 0;
                    foreach ($chosen as $mid) if (q('SELECT 1 FROM tbh_media WHERE id = ?', [$mid])->fetchColumn()) q('INSERT INTO tbh_room_media (room_id, media_id, sort) VALUES (?,?,?)', [$id, $mid, $n++]);
                }
            }
            audit('update', 'room', "$id:$lang", null, $new);
            flash('Oda kaydedildi.');
            redirect("/admin/odalar?id=$id&lang=$lang");
        }
        $langs = q('SELECT code, name, active FROM tbh_languages ORDER BY sort')->fetchAll();
        if ($id) {
            if (!q('SELECT 1 FROM tbh_rooms WHERE id = ?', [$id])->fetchColumn()) redirect('/admin/odalar');
            $on = q('SELECT amenity_id FROM tbh_room_amenities WHERE room_id = ?', [$id])->fetchAll(\PDO::FETCH_COLUMN);
            $amenities = array_map(fn($a) => $a + ['on' => in_array($a['id'], $on, true)],
                q('SELECT a.id, COALESCE(t.label, a.schema_name) name FROM tbh_amenities a LEFT JOIN tbh_amenity_translations t ON t.amenity_id = a.id AND t.lang = "tr" WHERE a.verified = 1 ORDER BY a.sort')->fetchAll());
            $images = q('SELECT media_id FROM tbh_room_media WHERE room_id = ? ORDER BY sort', [$id])->fetchAll(\PDO::FETCH_COLUMN);
            render('room_edit', ['amenities' => $amenities, 'images' => $images, 'conn' => self::connections('room-' . $id), 'title' => Labels::rooms()[$id] ?? 'Oda', 'id' => $id, 'lang' => $lang, 'langs' => $langs,
                'have' => q('SELECT lang FROM tbh_room_translations WHERE room_id = ?', [$id])->fetchAll(\PDO::FETCH_COLUMN),
                'room' => q('SELECT * FROM tbh_rooms WHERE id = ?', [$id])->fetch(),
                'row' => q('SELECT * FROM tbh_room_translations WHERE room_id = ? AND lang = ?', [$id, $lang])->fetch() ?: []]);
        }
        $list = q('SELECT r.*, t.name, (SELECT COUNT(*) FROM tbh_room_media m WHERE m.room_id = r.id) AS media_count FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = "tr" ORDER BY r.sort')->fetchAll();
        foreach ($list as &$r) {
            $m = q('SELECT m.id, m.folder FROM tbh_room_media rm JOIN tbh_media m ON m.id = rm.media_id WHERE rm.room_id = ? ORDER BY rm.sort LIMIT 1', [$r['id']])->fetch();
            $r['cover'] = $m && Labels::hasMedia($m['id'], $m['folder']) ? Labels::thumb($m['folder'], $m['id']) : null;
        }
        unset($r);
        render('rooms', ['title' => 'Odalar', 'list' => $list, 'langs' => $langs]);
    }

    public static function media(bool $post): never
    {
        $u = Auth::require('media');
        if ($post && ($_POST['action'] ?? '') === 'upload') {
            if ($u['role'] === 'translator') { flash('Fotoğraf yükleme yetkiniz yok.', 'err'); redirect('/admin/medya'); }
            $altTr = trim((string)($_POST['alt_tr'] ?? ''));
            [$ok, $result] = Uploads::store($_FILES['photo'] ?? [], $altTr, trim((string)($_POST['alt_en'] ?? '')), (string)($_POST['area'] ?? ''), (string)($_POST['name'] ?? ''));
            if (!empty($_POST['ajax'])) json_out($ok ? ['ok' => true, 'id' => $result, 'thumb' => Labels::thumb(Uploads::FOLDER, $result), 'alt' => $altTr] : ['ok' => false, 'error' => $result]);
            $ok ? flash('Fotoğraf yüklendi.') : flash($result, 'err');
            redirect('/admin/medya');
        }
        if ($post && ($_POST['action'] ?? '') === 'delete') {
            if ($u['role'] === 'translator') redirect('/admin/medya');
            $err = Uploads::delete((string)($_POST['id'] ?? ''));
            $err ? flash($err, 'err') : flash('Fotoğraf silindi.');
            redirect('/admin/medya');
        }
        if ($post) {
            $id = (string)($_POST['id'] ?? '');
            foreach ((array)($_POST['alt'] ?? []) as $lang => $alt) {
                if ($u['role'] === 'translator' && $lang !== $u['translator_lang']) continue;
                $alt = mb_substr(trim((string)$alt), 0, 250);
                if ($alt === '') continue;
                if (preg_match('/\b(resim|görsel|image|photo of|picture)\b/iu', $alt)) { flash('Görsel açıklamasında "resim", "görsel" veya "image" kelimesini kullanmayın.', 'warn'); }
                q('REPLACE INTO tbh_media_translations (media_id, lang, alt) VALUES (?,?,?)', [$id, $lang, $alt]);
            }
            if (isset($_POST['focus']) && preg_match('/^\d{1,3}% \d{1,3}%$/', (string)$_POST['focus'])) q('UPDATE tbh_media SET focus = ? WHERE id = ?', [$_POST['focus'], $id]);
            audit('update', 'media', $id, null, $_POST['alt'] ?? null);
            flash('Görsel bilgileri kaydedildi.');
            redirect('/admin/medya');
        }
        $langs = q('SELECT code, name FROM tbh_languages WHERE active = 1 ORDER BY sort')->fetchAll();
        $alts = [];
        foreach (q('SELECT * FROM tbh_media_translations') as $t) $alts[$t['media_id']][$t['lang']] = $t['alt'];
        // Her fotoğraf kullanıldığı ilk bölümün altında listelenir
        $lib = Uploads::library();
        $groups = $usage = [];
        $focus = q('SELECT id, focus FROM tbh_media')->fetchAll(\PDO::FETCH_KEY_PAIR);
        foreach ($lib as $mid => $m) {
            $usage[$mid] = Uploads::usage($mid);
            $groups[$usage[$mid][0] ?? (str_starts_with($m['folder'], 'city') ? 'Şehir fotoğrafları' : 'Kullanılmayan')][] = $mid;
        }
        $order = array_merge(['Kullanılmayan', 'Galeri'], array_values(Labels::rooms()), ['İstanbul rehberi', 'Blog', 'Şehir fotoğrafları']);
        uksort($groups, fn($a, $b) => array_search($a, $order, true) <=> array_search($b, $order, true));
        $edit = isset($_GET['id'], $lib[$_GET['id']]) ? (string)$_GET['id'] : null;
        render('media', ['title' => 'Görseller', 'lib' => $lib, 'groups' => $groups, 'usage' => $usage, 'focus' => $focus, 'edit' => $edit, 'alts' => $alts, 'langs' => $langs]);
    }

    /** Henüz yayınlanmamış yüklemelerin panel önizlemesi (dosya web kökü dışında durur). */
    public static function mediaFile(): never
    {
        Auth::requireLogin();
        $file = Uploads::path((string)($_GET['id'] ?? ''));
        if (!$file) { http_response_code(404); exit; }
        header('Content-Type: image/jpeg');
        header('Cache-Control: private, max-age=3600');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    public static function redirects(bool $post): never
    {
        Auth::require('redirects');
        if ($post) {
            if (!empty($_POST['delete'])) {
                q('UPDATE tbh_redirects SET active = 0 WHERE id = ?', [(int)$_POST['delete']]);
                audit('deactivate', 'redirect', (string)$_POST['delete']);
                flash('Yönlendirme kapatıldı.');
            } else {
                $src = '/' . ltrim(trim((string)$_POST['source']), '/');
                $target = trim((string)($_POST['target'] ?? '')) ?: null;
                $code = (int)($_POST['code'] ?? 301);
                if ($err = Redirects::validate($src, $target, $code)) flash($err, 'err');
                else {
                    q('INSERT INTO tbh_redirects (source, target, code, note) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE target = VALUES(target), code = VALUES(code), active = 1', [$src, $target, $code, mb_substr((string)($_POST['note'] ?? ''), 0, 255)]);
                    q('DELETE FROM tbh_not_found_log WHERE path = ?', [$src]);
                    audit('upsert', 'redirect', $src, null, compact('target', 'code'));
                    flash('Yönlendirme kaydedildi ve hemen çalışmaya başladı.');
                }
            }
            redirect('/admin/yonlendirmeler');
        }
        render('redirects', ['title' => 'Yönlendirmeler', 'list' => q('SELECT * FROM tbh_redirects ORDER BY active DESC, hits DESC, id DESC')->fetchAll(), 'prefill' => (string)($_GET['source'] ?? ''),
            'targets' => array_merge(array_map(fn($k) => Labels::path($k), q('SELECT route_key FROM tbh_route_slugs WHERE lang = "tr" ORDER BY route_key')->fetchAll(\PDO::FETCH_COLUMN)),
                array_map(fn($p) => SiteRepository::postUrl($p['lang'], $p['slug']), q("SELECT lang, slug FROM tbh_posts WHERE status = 'published' ORDER BY lang DESC, published_at DESC")->fetchAll()))]);
    }

    public static function notFound(bool $post): never
    {
        Auth::require('notfound');
        if ($post && !empty($_POST['ignore'])) { q('DELETE FROM tbh_not_found_log WHERE path = ?', [$_POST['ignore']]); redirect('/admin/404'); }
        render('notfound', ['title' => 'Bulunamayan sayfalar', 'list' => q('SELECT * FROM tbh_not_found_log ORDER BY hits DESC, last_seen DESC LIMIT 300')->fetchAll()]);
    }

    public static function ai(bool $post): never
    {
        $u = Auth::require('ai');
        if ($post && isset($_POST['keyword_delete'])) {
            q('DELETE FROM tbh_keywords WHERE id = ?', [(int)$_POST['keyword_delete']]);
            flash('Hedef soru kaldırıldı.');
            redirect('/admin/ai-gorunurluk');
        }
        if ($post && ($_POST['action'] ?? '') === 'keyword') {
            $text = mb_substr(trim((string)($_POST['query'] ?? '')), 0, 250);
            if ($text !== '') q('INSERT IGNORE INTO tbh_keywords (cluster, lang, query, target_route) VALUES ("ozel",?,?,?)', [mb_substr((string)($_POST['lang'] ?? 'tr'), 0, 10), $text, mb_substr((string)($_POST['target_route'] ?? 'home'), 0, 60)]);
            flash('Hedef soru eklendi.');
            redirect('/admin/ai-gorunurluk');
        }
        if ($post) {
            q('INSERT INTO tbh_ai_visibility_checks (checked_on, engine, lang, query, mentioned, position, cited_url, note) VALUES (?,?,?,?,?,?,?,?)', [
                $_POST['checked_on'] ?: date('Y-m-d'), mb_substr((string)$_POST['engine'], 0, 40), mb_substr((string)$_POST['lang'], 0, 10), mb_substr((string)$_POST['query'], 0, 250),
                (int)!empty($_POST['mentioned']), ($_POST['position'] ?? '') === '' ? null : (int)$_POST['position'], mb_substr((string)($_POST['cited_url'] ?? ''), 0, 500) ?: null, mb_substr((string)($_POST['note'] ?? ''), 0, 255) ?: null,
            ]);
            flash('Ölçüm kaydedildi.');
            redirect('/admin/ai-gorunurluk');
        }
        $trend = q('SELECT DATE_FORMAT(checked_on, "%Y-%m") m, engine, ROUND(AVG(mentioned)*100) rate, COUNT(*) n FROM tbh_ai_visibility_checks GROUP BY m, engine ORDER BY m DESC, engine')->fetchAll();
        render('ai', ['title' => 'Arama ve yapay zekâ', 'list' => q('SELECT * FROM tbh_ai_visibility_checks ORDER BY checked_on DESC, id DESC LIMIT 200')->fetchAll(), 'trend' => $trend,
            'keywords' => q('SELECT k.*, (SELECT c.mentioned FROM tbh_ai_visibility_checks c WHERE c.query = k.query ORDER BY c.checked_on DESC, c.id DESC LIMIT 1) AS last FROM tbh_keywords k ORDER BY k.cluster, k.lang')->fetchAll(),
            'routes' => q('SELECT route_key FROM tbh_routes ORDER BY sort')->fetchAll(\PDO::FETCH_COLUMN)]);
    }
}
