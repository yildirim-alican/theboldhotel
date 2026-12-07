<?php
declare(strict_types=1);
namespace TBH;

/** Panel: ana sayfadaki "İstanbul'da nereye?" rehberi (gruplar ve yerler). Metinler dil başına; doğrulanmayan kayıt siteye yansımaz. */
final class Landmarks
{
    /** Ön yüzde çizimi bulunan anahtarlar (frontend LandmarkArt). Yeni anahtar için önce çizim eklenmeli. */
    public const ARTS = ['hagia' => 'Ayasofya', 'galata' => 'Galata Kulesi', 'maiden' => 'Kız Kulesi', 'bridge' => 'Boğaz Köprüsü', 'dolmabahce' => 'Dolmabahçe Sarayı', 'cistern' => 'Yerebatan Sarnıcı',
        'topkapi' => 'Topkapı Sarayı', 'bazaar' => 'Kapalıçarşı', 'taksim' => 'Taksim ve İstiklal', 'ortakoy' => 'Ortaköy', 'ferry' => 'Vapur / Kadıköy', 'mall' => 'Alışveriş merkezi', 'zorlu' => 'Zorlu Center', 'boulevard' => 'Nişantaşı'];
    public const COLLECTIONS = ['near' => 'Yakın çevre', 'business' => 'İş merkezleri', 'icon' => 'Şehrin ikonları', 'smart' => 'Akıllı tercihler'];
    public const CATEGORIES = ['monument' => 'Anıt', 'palace' => 'Saray', 'tower' => 'Kule', 'bridge' => 'Köprü', 'museum' => 'Müze', 'mosque' => 'Cami', 'nature' => 'Doğa', 'shopping' => 'Alışveriş', 'district' => 'Semt', 'market' => 'Çarşı', 'waterfront' => 'Sahil', 'other' => 'Diğer'];

    public static function screen(bool $post): never
    {
        Auth::require('landmarks');
        $langs = q('SELECT code, name FROM tbh_languages WHERE active = 1 ORDER BY sort')->fetchAll();
        if ($post && ($_POST['action'] ?? '') === 'arrange') self::arrange();
        if ($post && ($_POST['action'] ?? '') === 'group') self::saveGroup($langs);
        if ($post) {
            $id = (string)($_POST['id'] ?? '') ?: substr(Uploads::slug((string)($_POST['name']['tr'] ?? '')), 0, 60);
            if (!empty($_POST['delete'])) {
                q('DELETE FROM tbh_landmarks WHERE id = ?', [(string)$_POST['delete']]);
                audit('delete', 'landmark', (string)$_POST['delete']);
                flash('Yer silindi.');
                redirect('/admin/mekanlar');
            }
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $id) || strlen($id) > 60) { flash('Yerin Türkçe adını yazın.', 'err'); redirect('/admin/mekanlar'); }
            $art = (string)($_POST['art'] ?? '');
            $category = (string)($_POST['category'] ?? 'monument');
            $collection = (string)($_POST['collection'] ?? 'icon');
            if (!isset(self::ARTS[$art]) || !isset(self::CATEGORIES[$category]) || !isset(self::COLLECTIONS[$collection])) { flash('Çizim veya kategori geçersiz.', 'err'); redirect('/admin/mekanlar?id=' . rawurlencode($id)); }
            $media = trim((string)($_POST['media_id'] ?? '')) ?: null;
            if ($media && !q('SELECT 1 FROM tbh_media WHERE id = ?', [$media])->fetchColumn()) { flash('Seçilen fotoğraf bulunamadı.', 'err'); redirect('/admin/mekanlar?id=' . rawurlencode($id)); }
            $old = q('SELECT * FROM tbh_landmarks WHERE id = ?', [$id])->fetch() ?: null;
            if (!$old && empty($_POST['new'])) { flash('Kayıt bulunamadı.', 'err'); redirect('/admin/mekanlar'); }
            if ($old && !empty($_POST['new'])) { flash('Bu adda bir yer zaten var.', 'err'); redirect('/admin/mekanlar'); }
            SiteRepository::upsert('tbh_landmarks', ['id' => $id, 'art' => $art, 'category' => $category, 'collection' => $collection, 'media_id' => $media, 'verified' => !empty($_POST['verified']) ? 1 : 0,
                'active' => $old ? (int)$old['active'] : 1, 'sort' => $old ? (int)$old['sort'] : (int)q('SELECT COALESCE(MAX(sort),0)+1 FROM tbh_landmarks')->fetchColumn()]);
            foreach ($langs as $l) {
                $name = trim((string)($_POST['name'][$l['code']] ?? ''));
                if ($name === '') { q('DELETE FROM tbh_landmark_translations WHERE landmark_id = ? AND lang = ?', [$id, $l['code']]); continue; }
                q('REPLACE INTO tbh_landmark_translations (landmark_id, lang, name, district, note) VALUES (?,?,?,?,?)', [$id, $l['code'], mb_substr($name, 0, 120),
                    mb_substr(trim((string)($_POST['district'][$l['code']] ?? '')), 0, 80) ?: null, mb_substr(trim((string)($_POST['note'][$l['code']] ?? '')), 0, 240) ?: null]);
            }
            audit($old ? 'update' : 'create', 'landmark', $id, $old, ['art' => $art, 'verified' => !empty($_POST['verified'])]);
            flash('Yer kaydedildi. Sitede görünmesi için Yayınla.');
            redirect('/admin/mekanlar');
        }
        $edit = null;
        if (isset($_GET['id'])) {
            $id = (string)$_GET['id'];
            $row = q('SELECT * FROM tbh_landmarks WHERE id = ?', [$id])->fetch();
            $tx = [];
            foreach (q('SELECT * FROM tbh_landmark_translations WHERE landmark_id = ?', [$id]) as $t) $tx[$t['lang']] = $t;
            $edit = ['id' => $id, 'row' => $row ?: ['art' => 'hagia', 'category' => 'monument', 'collection' => 'icon', 'verified' => 1, 'active' => 1, 'sort' => 99, 'media_id' => null], 'tx' => $tx, 'isNew' => !$row];
        }
        $media = [];
        foreach (q('SELECT id, folder FROM tbh_media ORDER BY folder, id')->fetchAll() as $m) if (Labels::hasMedia($m['id'], $m['folder'])) $media[$m['id']] = Labels::thumb($m['folder'], $m['id']);
        $list = q('SELECT l.*, t.name, t.district FROM tbh_landmarks l LEFT JOIN tbh_landmark_translations t ON t.landmark_id = l.id AND t.lang = "tr" ORDER BY l.sort, l.id')->fetchAll();
        $groups = self::groups();
        $group = isset($_GET['group'], self::COLLECTIONS[$_GET['group']]) ? (string)$_GET['group'] : null;
        render('landmarks', ['title' => 'İstanbul rehberi', 'list' => $list, 'langs' => $langs, 'edit' => $edit, 'groups' => $groups, 'group' => $group, 'arts' => self::ARTS, 'categories' => self::CATEGORIES, 'media' => $media]);
    }

    /** Grup sırası ve adları: varsayılanlar data/landmark-groups.json, değişiklikler tbh_settings.landmark_groups. */
    public static function groups(): array
    {
        $all = json_decode((string)file_get_contents(TBH_ROOT . '/data/landmark-groups.json'), true);
        $saved = self::saved();
        $order = array_values(array_intersect($saved['order'] ?? $all['order'], $all['order']));
        foreach ($all['order'] as $k) if (!in_array($k, $order, true)) $order[] = $k;
        $out = [];
        foreach ($order as $k) foreach (['tr', 'en'] as $lang) $out[$k][$lang] = array_merge($all[$lang][$k], $saved[$lang][$k] ?? []);
        return $out;
    }

    private static function saved(): array
    {
        return json_decode((string)q("SELECT `value` FROM tbh_settings WHERE `key` = 'landmark_groups'")->fetchColumn(), true) ?: [];
    }

    private static function store(array $value): void
    {
        q('REPLACE INTO tbh_settings (`key`, `value`, `type`, `group`) VALUES ("landmark_groups",?,"json","site")', [json_encode($value, JSON_UNESCAPED_UNICODE)]);
        audit('update', 'setting', 'landmark_groups', null, $value);
    }

    /** Sürükle bırak sonucu: grup sırası, her yerin grubu, sırası ve görünürlüğü. */
    private static function arrange(): never
    {
        $order = array_values(array_filter((array)($_POST['groups'] ?? []), fn($k) => is_string($k) && isset(self::COLLECTIONS[$k])));
        self::store(['order' => $order] + self::saved());
        $shown = (array)($_POST['show'] ?? []);
        $n = 0;
        foreach ($order as $group) foreach ((array)($_POST['items'][$group] ?? []) as $id) {
            q('UPDATE tbh_landmarks SET collection = ?, sort = ?, active = ? WHERE id = ?', [$group, $n++, (int)in_array($id, $shown, true), (string)$id]);
        }
        audit('update', 'landmark', 'arrange');
        flash('Sıralama kaydedildi. Sitede görünmesi için Yayınla.');
        redirect('/admin/mekanlar');
    }

    private static function saveGroup(array $langs): never
    {
        $key = (string)($_POST['group'] ?? '');
        if (!isset(self::COLLECTIONS[$key])) redirect('/admin/mekanlar');
        $saved = self::saved();
        $def = json_decode((string)file_get_contents(TBH_ROOT . '/data/landmark-groups.json'), true);
        foreach (['tr', 'en'] as $lang) {
            unset($saved[$lang][$key]);
            foreach (['title' => 80, 'lead' => 200] as $f => $max) {
                $v = mb_substr(trim((string)($_POST[$f][$lang] ?? '')), 0, $max);
                if ($v !== '' && $v !== $def[$lang][$key][$f]) $saved[$lang][$key][$f] = $v;
            }
        }
        self::store($saved);
        flash('Grup kaydedildi. Sitede görünmesi için Yayınla.');
        redirect('/admin/mekanlar');
    }
}
