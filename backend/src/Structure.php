<?php
declare(strict_types=1);
namespace TBH;

/** Site yapısı: menü ve ana sayfa sıralaması, sık sorulan sorular, oda ekleme/çıkarma, rezervasyon ayarları. */
final class Structure
{
    public const NAV = ['rooms', 'location', 'gallery', 'corporate', 'blog', 'contact'];
    public const HOME = ['about' => 'Otel tanıtımı', 'rooms' => 'Oda şeridi', 'facilities' => 'Otel olanakları', 'location' => 'Konum', 'landmarks' => "İstanbul'da nereye?", 'blog' => 'Blogdan yazılar', 'faq' => 'Sık sorulan sorular'];

    /** Sayfa haritası: şablon => bölümler [anahtar|null (her zaman görünür), ad, içeriğin kaynağı, düzenleme adresi] */
    public const BLOCKS = [
        'rooms' => [[null, 'Sayfa başlığı ve tanıtım', 'Bu ekrandaki başlık ve kısa tanıtım', null], [null, 'Oda listesi', 'Odaların sırası ve fotoğrafları', '/admin/odalar'], ['summary', 'Oda kartında tanıtım metni', 'Odanın kısa tanıtımı', '/admin/odalar'], ['button', 'Oda kartında “Detay” düğmesi', 'Oda sayfasına gider', null], ['compare', 'Karşılaştırma tablosu', 'Büyüklük, kapasite, yatak, olanaklar', '/admin/odalar'], ['amenities', 'Otel olanakları listesi', 'Tablonun altında', '/admin/odalar'], ['faq', 'Sık sorulan sorular', 'Bu sayfaya bağlı sorular', '/admin/sss']],
        'room' => [[null, 'Başlık ve fotoğraflar', 'Oda adı, tanıtım, fotoğraf sırası', null], ['facts', 'Oda bilgileri tablosu', 'm², kişi, yatak, giriş/çıkış, kahvaltı', null], ['amenities', 'Olanaklar listesi', 'İşaretlenen olanaklar', null], ['availability', 'Müsaitlik kutusu', 'Rezervasyon ayarları', '/admin/rezervasyon'], ['faq', 'Sık sorulan sorular', 'Bu sayfaya bağlı sorular', '/admin/sss'], ['others', 'Diğer odalar kartları', 'Oda listesi', '/admin/odalar']],
        'location' => [[null, 'Başlık ve harita', 'Adres otel bilgilerinden gelir', '/admin/ayarlar'], ['walk', 'Yürüme mesafeleri', 'Yakındaki noktalar', null], ['transport', 'Otele nasıl gelinir?', 'Havalimanı, metro, metrobüs', null], ['faq', 'Sık sorulan sorular', 'Bu sayfaya bağlı sorular', '/admin/sss']],
        'contact' => [[null, 'Sayfa başlığı ve tanıtım', 'Bu ekrandaki metinler', null], ['channels', 'İletişim kartları', 'Telefon, e-posta, WhatsApp', '/admin/ayarlar'], [null, 'İletişim formu', 'Gelen mesajlar Talepler’e düşer', '/admin/talepler'], ['map', 'Formun yanındaki harita', 'Adres', '/admin/ayarlar'], ['faq', 'Sık sorulan sorular', 'Bu sayfaya bağlı sorular', '/admin/sss']],
        'gallery' => [[null, 'Sayfa başlığı ve tanıtım', 'Bu ekrandaki metinler', null], [null, 'Fotoğraf grupları', 'Görseller', '/admin/medya'], ['faq', 'Sık sorulan sorular', 'Bu sayfaya bağlı sorular', '/admin/sss']],
        'blog' => [[null, 'Sayfa başlığı ve tanıtım', 'Bu ekrandaki metinler', null], [null, 'Yazı kartları', 'Yayındaki yazılar', '/admin/blog'], ['kind', 'Kartta tür etiketi', 'Rehber, Kampanya, Duyuru', null], ['meta', 'Kartta okuma süresi / tarih', 'Yazıdan hesaplanır', null], ['summary', 'Kartta açıklama', 'Yazının arama açıklaması', '/admin/blog']],
        'corporate' => [[null, 'Kurumsal içerik ve teklif formu', 'Talepler’e düşer', '/admin/talepler'], ['faq', 'Sık sorulan sorular', 'Bu sayfaya bağlı sorular', '/admin/sss']],
    ];

    /** @return list<string> kapalı bölümler ("şablon.bölüm") */
    public static function hidden(): array
    {
        return json_decode((string)q("SELECT `value` FROM tbh_settings WHERE `key` = 'page_hidden'")->fetchColumn(), true) ?: [];
    }

    /** Yalnızca bu şablonun anahtarları değiştirilir; diğer sayfaların seçimi korunur. */
    public static function saveBlocks(string $template, array $shown): void
    {
        $hidden = array_values(array_filter(self::hidden(), fn($k) => !str_starts_with($k, "$template.")));
        foreach (self::BLOCKS[$template] ?? [] as [$key]) if ($key !== null && !in_array($key, $shown, true)) $hidden[] = "$template.$key";
        q('REPLACE INTO tbh_settings (`key`, `value`, `type`, `group`) VALUES ("page_hidden",?,"json","site")', [json_encode($hidden)]);
        audit('update', 'setting', 'page_hidden', null, $hidden);
    }

    /** Kayıtlı sıralama: [anahtar => görünür mü]. Kayıt yoksa varsayılan sıra, hepsi görünür. */
    public static function order(string $setting, array $all): array
    {
        $saved = json_decode((string)q('SELECT `value` FROM tbh_settings WHERE `key` = ?', [$setting])->fetchColumn(), true);
        if (!is_array($saved)) return array_fill_keys($all, true);
        $out = array_fill_keys(array_values(array_intersect($saved, $all)), true);
        foreach ($all as $k) $out[$k] ??= false;
        return $out;
    }

    private static function saveOrder(string $setting, array $all): void
    {
        $show = (array)($_POST['show'][$setting] ?? []);
        $value = [];
        foreach ((array)($_POST['order'][$setting] ?? []) as $k) if (in_array($k, $all, true) && in_array($k, $show, true) && !in_array($k, $value, true)) $value[] = $k;
        q('REPLACE INTO tbh_settings (`key`, `value`, `type`, `group`) VALUES (?,?,"json","site")', [$setting, json_encode($value)]);
        audit('update', 'setting', $setting, null, $value);
    }

    public static function layoutScreen(bool $post): never
    {
        $u = Auth::require('pages');
        if ($post && $u['role'] === 'translator') { flash('Sıralama için yetkiniz yok.', 'err'); redirect('/admin/yapi'); }
        if ($post) {
            self::saveOrder('nav_menu', self::NAV);
            self::saveOrder('home_sections', array_keys(self::HOME));
            flash('Sıralama kaydedildi. Siteye yansıması için Yayınla.');
            redirect('/admin/yapi');
        }
        $nav = [];
        foreach (self::order('nav_menu', self::NAV) as $k => $on) $nav[$k] = [Labels::route($k), $on];
        $home = [];
        foreach (self::order('home_sections', array_keys(self::HOME)) as $k => $on) $home[$k] = [self::HOME[$k], $on];
        render('structure', ['title' => 'Menü ve sıralama', 'lists' => [
            'nav_menu' => ['Site menüsü', 'Üst ve mobil menüdeki sayfalar. İşareti kaldırılan sayfa menüde görünmez; adresi çalışmaya devam eder.', $nav],
            'home_sections' => ['Ana sayfa bölümleri', 'Kapak görseli her zaman en üsttedir. Altındaki bölümleri sıralayın veya gizleyin.', $home],
        ]]);
    }

    public static function faqScreen(bool $post): never
    {
        $u = Auth::require('pages');
        if ($post && $u['role'] === 'translator' && (isset($_POST['order']) || !empty($_POST['delete']))) { flash('Bu işlem için yetkiniz yok.', 'err'); redirect('/admin/sss'); }
        $routes = q('SELECT route_key FROM tbh_routes ORDER BY sort')->fetchAll(\PDO::FETCH_COLUMN);
        $langs = q('SELECT code, name FROM tbh_languages WHERE active = 1 ORDER BY sort')->fetchAll();
        if ($post) {
            $id = (int)($_POST['id'] ?? 0);
            if (isset($_POST['order'])) {
                foreach (array_values((array)$_POST['order']) as $n => $fid) q('UPDATE tbh_faqs SET sort = ? WHERE id = ?', [$n, (int)$fid]);
                flash('Sıralama kaydedildi.');
                redirect('/admin/sss');
            }
            if (!empty($_POST['delete'])) {
                foreach (['tbh_faq_pages' => 'faq_id', 'tbh_faq_translations' => 'faq_id', 'tbh_faqs' => 'id'] as $t => $col) q("DELETE FROM $t WHERE $col = ?", [$id]);
                audit('delete', 'faq', (string)$id);
                flash('Soru silindi.');
                redirect('/admin/sss');
            }
            $text = [];
            foreach ($langs as $l) {
                $question = mb_substr(trim((string)($_POST['q'][$l['code']] ?? '')), 0, 300);
                $answer = mb_substr(trim((string)($_POST['a'][$l['code']] ?? '')), 0, 3000);
                if ($question !== '' && $answer !== '') $text[$l['code']] = [$question, $answer];
            }
            if (count($text) < count($langs)) { flash('Açık dillerin hepsinde soru ve yanıt yazın.', 'err'); redirect('/admin/sss' . ($id ? "?id=$id" : '?id=0')); }
            if (!$id) {
                q('INSERT INTO tbh_faqs (sort) VALUES (?)', [(int)q('SELECT COALESCE(MAX(sort),0)+1 FROM tbh_faqs')->fetchColumn()]);
                $id = (int)db()->lastInsertId();
            }
            foreach ($text as $lang => [$question, $answer]) q('REPLACE INTO tbh_faq_translations (faq_id, lang, question, answer) VALUES (?,?,?,?)', [$id, $lang, $question, $answer]);
            q('DELETE FROM tbh_faq_pages WHERE faq_id = ?', [$id]);
            foreach (array_values(array_intersect($routes, (array)($_POST['pages'] ?? []))) as $n => $route) q('INSERT INTO tbh_faq_pages (faq_id, route_key, sort) VALUES (?,?,?)', [$id, $route, $n]);
            audit('update', 'faq', (string)$id);
            flash('Soru kaydedildi. Siteye yansıması için Yayınla.');
            redirect('/admin/sss');
        }
        $pages = $tx = [];
        foreach (q('SELECT faq_id, route_key FROM tbh_faq_pages ORDER BY sort') as $p) $pages[$p['faq_id']][] = $p['route_key'];
        foreach (q('SELECT * FROM tbh_faq_translations') as $t) $tx[$t['faq_id']][$t['lang']] = $t;
        render('faq', ['title' => 'Sık sorulanlar', 'ids' => q('SELECT id FROM tbh_faqs ORDER BY sort, id')->fetchAll(\PDO::FETCH_COLUMN),
            'pages' => $pages, 'tx' => $tx, 'routes' => $routes, 'langs' => $langs, 'edit' => isset($_GET['id']) ? (int)$_GET['id'] : null]);
    }

    public static function reservationScreen(bool $post): never
    {
        Auth::require('channels');
        if ($post) {
            $url = trim((string)($_POST['hms_booking_url'] ?? ''));
            if ($url !== '' && !(filter_var($url, FILTER_VALIDATE_URL) && str_starts_with($url, 'https://'))) { flash('Rezervasyon adresi https:// ile başlamalı.', 'err'); redirect('/admin/rezervasyon'); }
            q('UPDATE tbh_settings SET `value` = ? WHERE `key` = "hms_booking_url"', [$url]);
            foreach ((array)($_POST['code'] ?? []) as $room => $code) q('UPDATE tbh_rooms SET hms_code = ? WHERE id = ?', [mb_substr(trim((string)$code), 0, 40) ?: null, $room]);
            audit('update', 'setting', 'hms_booking_url');
            flash('Rezervasyon ayarları kaydedildi. Siteye yansıması için Yayınla.');
            redirect('/admin/rezervasyon');
        }
        render('reservation', ['title' => 'Rezervasyon sistemi',
            'url' => (string)q('SELECT `value` FROM tbh_settings WHERE `key` = "hms_booking_url"')->fetchColumn(),
            'rooms' => q('SELECT r.id, r.hms_code, t.name FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = "tr" ORDER BY r.sort')->fetchAll(),
            'channels' => Channels\Registry::all()]);
    }

    /** @return array{0:bool,1:string} [başarılı mı, oda kimliği veya hata] */
    public static function addRoom(string $nameTr, string $nameEn): array
    {
        $nameTr = mb_substr(trim($nameTr), 0, 120);
        $nameEn = mb_substr(trim($nameEn), 0, 120) ?: $nameTr;
        $id = substr(Uploads::slug($nameTr), 0, 30);
        if ($id === '') return [false, 'Oda adı yazın.'];
        if (q('SELECT 1 FROM tbh_rooms WHERE id = ?', [$id])->fetchColumn() || q('SELECT 1 FROM tbh_routes WHERE route_key = ?', ["room-$id"])->fetchColumn()) return [false, 'Bu adda bir oda zaten var.'];
        $slugs = ['tr' => Uploads::slug($nameTr), 'en' => 'rooms/' . Uploads::slug($nameEn)];
        foreach ($slugs as $lang => $slug) if (q('SELECT 1 FROM tbh_route_slugs WHERE lang = ? AND slug = ?', [$lang, $slug])->fetchColumn()) return [false, 'Bu adla aynı adreste bir sayfa var; farklı bir ad yazın.'];

        $sort = (int)q('SELECT COALESCE(MAX(sort),1) FROM tbh_routes WHERE template IN ("room","rooms")')->fetchColumn() + 1;
        q('UPDATE tbh_routes SET sort = sort + 1 WHERE sort >= ?', [$sort]);
        q('INSERT INTO tbh_routes (route_key, template, parent_key, sort) VALUES (?,"room","rooms",?)', ["room-$id", $sort]);
        foreach ($slugs as $lang => $slug) q('INSERT INTO tbh_route_slugs (route_key, lang, slug) VALUES (?,?,?)', ["room-$id", $lang, $slug]);
        q('INSERT INTO tbh_rooms (id, route_key, occupancy_min, occupancy_max, sort) VALUES (?,?,1,2,?)', [$id, "room-$id", (int)q('SELECT COALESCE(MAX(sort),0)+1 FROM tbh_rooms')->fetchColumn()]);
        foreach (['tr' => $nameTr, 'en' => $nameEn] as $lang => $name) {
            $hotel = $lang === 'tr' ? 'The Bold Hotel Şişli' : 'The Bold Hotel Sisli';
            $summary = $lang === 'tr' ? "$name, $hotel'de konaklayan misafirler için hazırlanan oda tipidir." : "$name is one of the room types at $hotel.";
            $desc = $lang === 'tr' ? "$name, Mecidiyeköy Şişli'de $hotel'de. 7/24 resepsiyon, metroya yürüme mesafesi; müsaitlik ve rezervasyon için bize ulaşın."
                : "$name at $hotel in Mecidiyeköy, Istanbul. 24/7 reception and walking distance to the metro; contact us for availability and booking.";
            q('INSERT INTO tbh_room_translations (room_id, lang, name, title, description, summary, highlight, view) VALUES (?,?,?,?,?,?,"","")',
                [$id, $lang, $name, Seo::title($name . ($lang === 'tr' ? ' Şişli' : ' in Sisli')),
                    Seo::description($desc . ($lang === 'tr' ? ' Konforlu ve güvenli konaklama.' : ' A comfortable and safe stay.')), $summary]);
        }
        audit('create', 'room', $id);
        return [true, $id];
    }

    public static function deleteRoom(string $id): bool
    {
        $route = (string)q('SELECT route_key FROM tbh_rooms WHERE id = ?', [$id])->fetchColumn();
        if ($route === '') return false;
        // Eski adresler odalar sayfasına yönlendirilir
        foreach (q('SELECT lang FROM tbh_route_slugs WHERE route_key = ?', [$route])->fetchAll(\PDO::FETCH_COLUMN) as $lang) {
            q('INSERT INTO tbh_redirects (source, target, code, note) VALUES (?,?,301,?) ON DUPLICATE KEY UPDATE target = VALUES(target), active = 1',
                [Labels::path($route, $lang), Labels::path('rooms', $lang), 'Kaldırılan oda']);
        }
        q('UPDATE tbh_posts SET related_room = NULL WHERE related_room = ?', [$id]);
        q('UPDATE tbh_posts SET related_route = "rooms" WHERE related_route = ?', [$route]);
        foreach (['tbh_room_media', 'tbh_room_amenities', 'tbh_room_translations', 'tbh_channel_room_map'] as $t) q("DELETE FROM $t WHERE room_id = ?", [$id]);
        q('DELETE FROM tbh_rooms WHERE id = ?', [$id]);
        foreach (['tbh_faq_pages', 'tbh_route_slugs', 'tbh_page_translations', 'tbh_routes'] as $t) q("DELETE FROM $t WHERE route_key = ?", [$route]);
        audit('delete', 'room', $id);
        return true;
    }

    /** Oda listesinin sırası sitede de aynen kullanılır. */
    public static function reorderRooms(array $ids): void
    {
        $base = (int)q('SELECT sort FROM tbh_routes WHERE route_key = "rooms"')->fetchColumn();
        foreach (array_values($ids) as $n => $id) {
            q('UPDATE tbh_rooms SET sort = ? WHERE id = ?', [$n, $id]);
            q('UPDATE tbh_routes SET sort = ? WHERE route_key = (SELECT route_key FROM tbh_rooms WHERE id = ?)', [$base + $n + 1, $id]);
        }
        audit('update', 'room', 'sort');
    }
}
