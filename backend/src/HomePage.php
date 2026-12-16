<?php
declare(strict_types=1);
namespace TBH;

/**
 * Ana sayfa modülleri: sıra ve görünürlük (home_sections) + bölüm metinleri ve seçenekleri (home_content).
 * Varsayılan metinler data/home-defaults.json dosyasındadır; site de aynı dosyayı okur. Yalnızca değişenler saklanır.
 */
final class HomePage
{
    /** bölüm => [ad, simge, ne gösterir, metin alanları [anahtar => [etiket, satır sayısı]]] */
    public const MODULES = [
        'about' => ['Otel tanıtımı', 'page', 'Kuruluş etiketi, ana cümle ve dünya haritası', ['seal' => ['Küçük etiket', 1], 'lead' => ['Ana cümle', 2], 'text' => ['Tanıtım metni', 8]]],
        'rooms' => ['Odalar', 'bed', 'Yana kayan oda şeridi', ['title' => ['Başlık', 1], 'text' => ['Açıklama', 3], 'link' => ['Bağlantı yazısı', 1]]],
        'facilities' => ['Otel olanakları', 'check', 'Slogan, saatler, olanak listesi ve cephe fotoğrafı', ['title' => ['Başlık', 1], 'text' => ['Açıklama', 4], 'items' => ['Olanaklar (her satıra bir madde)', 14], 'link' => ['Bağlantı yazısı', 1]]],
        'location' => ['Konum', 'eye', 'Harita ve yürüme mesafeleri', ['title' => ['Başlık', 1], 'text' => ['Açıklama', 4], 'link' => ['Bağlantı yazısı', 1]]],
        'advantages' => ['Avantajlar', 'check', 'Açıklama ve dört avantaj kartı', ['title' => ['Başlık', 1], 'text' => ['Açıklama', 4], 't1' => ['1. kart başlığı', 1], 'x1' => ['1. kart metni', 2], 't2' => ['2. kart başlığı', 1], 'x2' => ['2. kart metni', 2], 't3' => ['3. kart başlığı', 1], 'x3' => ['3. kart metni', 2], 't4' => ['4. kart başlığı', 1], 'x4' => ['4. kart metni', 2]]],
        'landmarks' => ["İstanbul'da nereye?", 'grip', 'Yakın çevre ve şehir simgeleri mozaiği', ['title' => ['Başlık', 1]]],
        'blog' => ['Blog', 'blog', 'Seçilen veya en yeni yazılar', ['title' => ['Başlık', 1], 'link' => ['Bağlantı yazısı', 1]]],
        'faq' => ['Sık sorulan sorular', 'inbox', 'Açılır soru ve yanıtlar', ['title' => ['Başlık', 1]]],
        'contact' => ['İletişim', 'inbox', 'Telefon, e-posta, adres ve iletişim sayfası bağlantısı', ['title' => ['Başlık', 1], 'text' => ['Açıklama', 3], 'link' => ['Düğme yazısı', 1]]],
    ];
    public const HERO = ['slogan' => ['Slogan ({1} ve {2} değişen kelimelerin yeri)', 1], 'words1' => ['{1} için kelimeler (her satıra bir tane)', 6], 'words2' => ['{2} için kelimeler (her satıra bir tane)', 6]];

    /** Kayıt yokken sitede görünen bölümler; iletişim istenirse açılır. */
    public const DEFAULT_ON = ['about', 'rooms', 'facilities', 'location', 'advantages', 'landmarks', 'blog', 'faq'];
    private const LANGS = ['tr' => 'Türkçe', 'en' => 'English'];

    public static function defaults(): array
    {
        return json_decode((string)file_get_contents(TBH_ROOT . '/data/home-defaults.json'), true);
    }

    private static function saved(): array
    {
        return json_decode((string)q("SELECT `value` FROM tbh_settings WHERE `key` = 'home_content'")->fetchColumn(), true) ?: [];
    }

    /** @return array<string,bool> bölüm => görünür mü (sıralı) */
    public static function order(): array
    {
        $all = array_keys(self::MODULES);
        $saved = json_decode((string)q("SELECT `value` FROM tbh_settings WHERE `key` = 'home_sections'")->fetchColumn(), true);
        $on = is_array($saved) ? array_values(array_intersect($saved, $all)) : self::DEFAULT_ON;
        $out = array_fill_keys($on, true);
        foreach ($all as $k) $out[$k] ??= false;
        return $out;
    }

    /** Video kitaplığı (sıra: varsayılan oynatma sırası). */
    private static function clips(): array
    {
        return json_decode((string)file_get_contents(TBH_ROOT . '/data/hero-clips.json'), true) ?: [];
    }

    private static function setting(string $key, array $value): void
    {
        q('REPLACE INTO tbh_settings (`key`, `value`, `type`, `group`) VALUES (?,?,"json","site")', [$key, json_encode($value, JSON_UNESCAPED_UNICODE)]);
        audit('update', 'setting', $key, null, $value);
    }

    public static function screen(bool $post): never
    {
        $u = Auth::require('pages');
        $lang = (string)($_GET['lang'] ?? $_POST['lang'] ?? 'tr');
        if (!isset(self::LANGS[$lang])) $lang = 'tr';
        $translator = $u['role'] === 'translator';
        if ($translator && $lang !== $u['translator_lang']) { http_response_code(403); exit('Yalnızca atandığınız dili düzenleyebilirsiniz.'); }
        if ($post) {
            self::save($lang, $translator);
            flash('Ana sayfa kaydedildi. Siteye bir sonraki yayında yansır.');
            redirect('/admin/anasayfa?lang=' . $lang);
        }
        $def = self::defaults();
        $saved = self::saved();
        $text = [];
        foreach (['hero' => null] + self::MODULES as $key => $m) $text[$key] = array_merge($def[$lang][$key] ?? [], $saved[$lang][$key] ?? []);
        $faqs = q('SELECT f.id, t.question, p.faq_id IS NOT NULL AS `on` FROM tbh_faqs f JOIN tbh_faq_translations t ON t.faq_id = f.id AND t.lang = ?
            LEFT JOIN tbh_faq_pages p ON p.faq_id = f.id AND p.route_key = "home" ORDER BY p.faq_id IS NULL, p.sort, f.sort, f.id', [$lang])->fetchAll();
        render('home_modules', ['title' => 'Ana sayfa', 'lang' => $lang, 'names' => self::LANGS, 'order' => self::order(), 'text' => $text,
            'opts' => array_merge($def['opts'], $saved['opts'] ?? []), 'picks' => $saved[$lang]['blog']['picks'] ?? [], 'translator' => $translator,
            'rooms' => Labels::rooms(), 'faqs' => $faqs, 'clips' => self::clips(),
            'places' => q('SELECT p.id, t.name, p.walk_min FROM tbh_places p JOIN tbh_place_translations t ON t.place_id = p.id AND t.lang = "tr" WHERE p.verified = 1 AND p.walk_min > 0 AND p.walk_min < 7 ORDER BY p.sort')->fetchAll(),
            'posts' => q('SELECT slug, title FROM tbh_posts WHERE lang = ? AND status = "published" ORDER BY published_at DESC, id DESC', [$lang])->fetchAll(),
            'media' => q('SELECT id, folder FROM tbh_media ORDER BY folder, id')->fetchAll()]);
    }

    /** Çevirmen yalnızca kendi dilindeki metinleri değiştirir; sıra ve seçimler korunur. */
    private static function save(string $lang, bool $translator): void
    {
        $def = self::defaults();
        $saved = self::saved();
        $keep = $saved[$lang]['blog']['picks'] ?? [];
        $saved[$lang] = [];
        foreach (['hero' => [3 => self::HERO]] + self::MODULES as $key => $m) {
            foreach ($m[3] as $field => [, $rows]) {
                $v = trim(str_replace("\r", '', (string)($_POST['t'][$key][$field] ?? '')));
                $v = mb_substr($rows === 1 ? str_replace("\n", ' ', $v) : $v, 0, 2000);
                if ($v !== '' && $v !== ($def[$lang][$key][$field] ?? '')) $saved[$lang][$key][$field] = $v;
            }
        }
        if ($translator) {
            if ($keep) $saved[$lang]['blog']['picks'] = $keep;
            self::setting('home_content', array_filter($saved));
            return;
        }
        $strings = fn(string $k) => array_values(array_filter((array)($_POST[$k] ?? []), 'is_string'));
        $count = (int)($_POST['blog_count'] ?? 4);
        $photo = (string)($_POST['facilities_photo'] ?? '');
        $saved['opts'] = [
            'rooms_hidden' => array_values(array_diff(array_keys(Labels::rooms()), $strings('rooms'))),
            'places_hidden' => array_values(array_diff(q('SELECT id FROM tbh_places WHERE verified = 1 AND walk_min > 0 AND walk_min < 7')->fetchAll(\PDO::FETCH_COLUMN), $strings('places'))),
            'facilities_photo' => q('SELECT 1 FROM tbh_media WHERE id = ?', [$photo])->fetchColumn() ? $photo : $def['opts']['facilities_photo'],
            'blog_count' => in_array($count, [4, 8], true) ? $count : 4,
        ];
        if ($picks = array_slice($strings('picks'), 0, 6)) $saved[$lang]['blog']['picks'] = $picks;
        $library = array_column(self::clips(), 'file');
        $clips = array_values(array_intersect($strings('clips'), $library)); // formdaki sıra korunur
        $videos = array_filter(array_map('trim', explode("\n", (string)($_POST['hero_videos'] ?? ''))), fn($v) => preg_match('#^/media/[\w./-]+\.mp4$#', $v) && !str_contains($v, '..'));
        $photos = array_values(array_filter($strings('hero_photos'), fn($id) => (bool)q('SELECT 1 FROM tbh_media WHERE id = ?', [$id])->fetchColumn()));
        $saved['opts'] += [
            'hero_mode' => ($_POST['hero_mode'] ?? '') === 'photo' ? 'photo' : 'video',
            'hero_clips' => $clips === $library ? null : $clips,
            'hero_videos' => implode("\n", $videos),
            'hero_photos' => $photos,
        ];
        self::setting('home_content', array_filter($saved));

        $all = array_keys(self::MODULES);
        $show = $strings('show');
        self::setting('home_sections', array_values(array_unique(array_filter($strings('order'), fn($k) => in_array($k, $all, true) && in_array($k, $show, true)))));

        // Ana sayfadaki sorular, Sık sorulanlar ekranındaki "sayfa" bağıyla aynı kayıttır.
        if (isset($_POST['faqs_sent'])) {
            q('DELETE FROM tbh_faq_pages WHERE route_key = "home"');
            $valid = q('SELECT id FROM tbh_faqs')->fetchAll(\PDO::FETCH_COLUMN);
            $n = 0;
            foreach ($strings('faqs') as $id) if (in_array((int)$id, array_map('intval', $valid), true)) q('INSERT INTO tbh_faq_pages (faq_id, route_key, sort) VALUES (?,"home",?)', [(int)$id, $n++]);
        }
    }
}
