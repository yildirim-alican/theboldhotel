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
        if ($post && ($_POST['action'] ?? '') === 'group') self::saveGroup();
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
            if (!isset(self::ARTS[$art]) || !isset(self::CATEGORIES[$category]) || !isset(self::groups()[$collection])) { flash('Çizim veya kategori geçersiz.', 'err'); redirect('/admin/mekanlar?id=' . rawurlencode($id)); }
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
            flash('Yer kaydedildi. Sitede bir sonraki yayında görünür.');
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
        $group = isset($_GET['group']) && ($_GET['group'] === 'yeni' || isset($groups[$_GET['group']])) ? (string)$_GET['group'] : null;
        render('landmarks', ['title' => 'İstanbul rehberi', 'list' => $list, 'langs' => $langs, 'edit' => $edit, 'groups' => $groups, 'group' => $group, 'builtin' => array_keys(self::COLLECTIONS), 'arts' => self::ARTS, 'categories' => self::CATEGORIES, 'media' => $media]);
    }

    /** Grup sırası ve adları: hazır gruplar data/landmark-groups.json, eklenen gruplar ve değişiklikler tbh_settings.landmark_groups. */
    public static function groups(): array
    {
        $all = json_decode((string)file_get_contents(TBH_ROOT . '/data/landmark-groups.json'), true);
        $saved = self::saved();
        $keys = array_values(array_unique(array_merge($all['order'], $saved['custom'] ?? [])));
        $order = array_values(array_unique(array_merge(array_intersect($saved['order'] ?? $all['order'], $keys), $keys)));
        $out = [];
        foreach ($order as $k) foreach (['tr', 'en'] as $lang) $out[$k][$lang] = array_merge(['title' => '', 'lead' => ''], $all[$lang][$k] ?? [], $saved[$lang][$k] ?? []);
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
        $valid = self::groups();
        $order = array_values(array_filter((array)($_POST['groups'] ?? []), fn($k) => is_string($k) && isset($valid[$k])));
        self::store(['order' => $order] + self::saved());
        $shown = (array)($_POST['show'] ?? []);
        $n = 0;
        foreach ($order as $group) foreach ((array)($_POST['items'][$group] ?? []) as $id) {
            q('UPDATE tbh_landmarks SET collection = ?, sort = ?, active = ? WHERE id = ?', [$group, $n++, (int)in_array($id, $shown, true), (string)$id]);
        }
        audit('update', 'landmark', 'arrange');
        flash('Sıralama kaydedildi. Sitede bir sonraki yayında görünür.');
        redirect('/admin/mekanlar');
    }

    /** Grup ekler, adlarını günceller; sonradan eklenen boş grubu siler. */
    private static function saveGroup(): never
    {
        $key = (string)($_POST['group'] ?? '');
        $groups = self::groups();
        $saved = self::saved();
        $def = json_decode((string)file_get_contents(TBH_ROOT . '/data/landmark-groups.json'), true);
        $new = $key === 'yeni';
        if (!$new && !isset($groups[$key])) redirect('/admin/mekanlar');
        if (!empty($_POST['delete'])) {
            if (isset(self::COLLECTIONS[$key])) flash('Hazır gruplar silinemez; boş grup sitede görünmez.', 'err');
            elseif (q('SELECT COUNT(*) FROM tbh_landmarks WHERE collection = ?', [$key])->fetchColumn()) flash('Önce gruptaki yerleri başka gruba taşıyın.', 'err');
            else {
                unset($saved['tr'][$key], $saved['en'][$key]);
                $saved['custom'] = array_values(array_diff($saved['custom'] ?? [], [$key]));
                $saved['order'] = array_values(array_diff($saved['order'] ?? array_keys($groups), [$key]));
                self::store($saved);
                flash('Grup silindi.');
            }
            redirect('/admin/mekanlar');
        }
        $title = fn(string $lang) => mb_substr(trim((string)($_POST['title'][$lang] ?? '')), 0, 80);
        if ($new) {
            if ($title('tr') === '' || $title('en') === '') { flash('Grup adını iki dilde de yazın.', 'err'); redirect('/admin/mekanlar'); }
            $base = substr(Uploads::slug($title('tr')), 0, 36) ?: 'grup';
            for ($key = $base, $i = 2; isset($groups[$key]) || $key === 'yeni'; $i++) $key = "$base-$i";
            $saved['custom'][] = $key;
            $saved['order'] = array_merge($saved['order'] ?? array_keys($groups), [$key]);
        }
        foreach (['tr', 'en'] as $lang) {
            $old = $saved[$lang][$key] ?? [];
            unset($saved[$lang][$key]);
            foreach (['title' => 80, 'lead' => 200] as $f => $max) {
                $v = mb_substr(trim((string)($_POST[$f][$lang] ?? '')), 0, $max);
                if ($v === '' && $f === 'title' && !isset(self::COLLECTIONS[$key])) $v = $old['title'] ?? ''; // eklenen grubun adı boş kalamaz
                if ($v !== '' && $v !== ($def[$lang][$key][$f] ?? null)) $saved[$lang][$key][$f] = $v;
            }
        }
        self::store($saved);
        flash($new ? 'Grup eklendi. İçine yer ekleyince sitede görünür.' : 'Grup kaydedildi. Sitede bir sonraki yayında görünür.');
        redirect('/admin/mekanlar');
    }
}
