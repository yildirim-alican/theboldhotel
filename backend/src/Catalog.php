<?php
declare(strict_types=1);
namespace TBH;

/** Panel: sitede listelenen sözlükler — yakın noktalar ve olanaklar. Ekle, düzenle, sil; doğrulanmayan kayıt siteye yansımaz. */
final class Catalog
{
    /** schema.org türü => panelde görünen ad */
    public const PLACE_TYPES = ['ShoppingCenter' => 'Alışveriş merkezi', 'TrainStation' => 'Metro / tren durağı', 'BusStation' => 'Otobüs / metrobüs durağı', 'Hospital' => 'Hastane',
        'PerformingArtsTheater' => 'Kültür / gösteri merkezi', 'Organization' => 'Kurum', 'Place' => 'Diğer'];
    public const SCOPES = ['room' => 'Oda olanakları', 'hotel' => 'Otel olanakları'];

    private static function langs(): array
    {
        return q('SELECT code, name FROM tbh_languages WHERE active = 1 ORDER BY sort')->fetchAll();
    }

    /** Her aktif dil için gönderilen ad; biri boşsa null. */
    private static function names(array $langs): ?array
    {
        $out = [];
        foreach ($langs as $l) {
            $v = mb_substr(trim((string)($_POST['name'][$l['code']] ?? '')), 0, 160);
            if ($v === '') return null;
            $out[$l['code']] = $v;
        }
        return $out;
    }

    private static function freeId(string $table, string $prefix, string $name, int $max): string
    {
        $base = $prefix . (substr(Uploads::slug($name), 0, $max - strlen($prefix) - 4) ?: 'kayit');
        for ($id = $base, $i = 2; q("SELECT 1 FROM $table WHERE id = ?", [$id])->fetchColumn(); $i++) $id = "$base-$i";
        return $id;
    }

    public static function places(bool $post): never
    {
        Auth::require('places');
        $langs = self::langs();
        if ($post) {
            $id = (string)($_POST['id'] ?? '');
            $old = $id === '' ? null : (q('SELECT * FROM tbh_places WHERE id = ?', [$id])->fetch() ?: null);
            if ($id !== '' && !$old) { flash('Kayıt bulunamadı.', 'err'); redirect('/admin/noktalar'); }
            if ($old && !empty($_POST['delete'])) {
                q('DELETE FROM tbh_places WHERE id = ?', [$id]);
                audit('delete', 'place', $id, $old);
                flash('Nokta silindi. Siteden bir sonraki yayında kalkar.');
                redirect('/admin/noktalar');
            }
            $names = self::names($langs);
            $type = (string)($_POST['type'] ?? '');
            if (!$names || (!isset(self::PLACE_TYPES[$type]) && $type !== ($old['type'] ?? ''))) { flash('Adı her dilde yazın ve tür seçin.', 'err'); redirect('/admin/noktalar'); }
            $walk = (int)($_POST['walk_min'] ?? 0);
            if (!$old) $id = self::freeId('tbh_places', '', (string)reset($names), 60);
            SiteRepository::upsert('tbh_places', ['id' => $id, 'type' => $type, 'walk_min' => $walk > 0 ? min($walk, 600) : null, 'verified' => !empty($_POST['verified']) ? 1 : 0,
                'sort' => $old ? (int)$old['sort'] : (int)q('SELECT COALESCE(MAX(sort),0)+1 FROM tbh_places')->fetchColumn()]);
            foreach ($names as $lang => $name) q('REPLACE INTO tbh_place_translations (place_id, lang, name) VALUES (?,?,?)', [$id, $lang, $name]);
            audit($old ? 'update' : 'create', 'place', $id, $old, ['name' => reset($names), 'walk_min' => $walk]);
            flash('Nokta kaydedildi. Sitede bir sonraki yayında görünür.');
            redirect('/admin/noktalar');
        }
        $edit = null;
        if (isset($_GET['id'])) {
            $id = (string)$_GET['id'];
            $row = q('SELECT * FROM tbh_places WHERE id = ?', [$id])->fetch() ?: null;
            $edit = ['id' => $row ? $id : '', 'row' => $row ?: ['type' => 'Place', 'walk_min' => null, 'verified' => 1],
                'tx' => q('SELECT lang, name FROM tbh_place_translations WHERE place_id = ?', [$id])->fetchAll(\PDO::FETCH_KEY_PAIR)];
        }
        render('places', ['title' => 'Yakın noktalar', 'langs' => $langs, 'edit' => $edit, 'types' => self::PLACE_TYPES,
            'list' => q('SELECT p.*, t.name FROM tbh_places p LEFT JOIN tbh_place_translations t ON t.place_id = p.id AND t.lang = "tr" ORDER BY p.walk_min IS NULL, p.walk_min, p.sort')->fetchAll()]);
    }

    public static function amenities(bool $post): never
    {
        $u = Auth::require('rooms');
        if ($u['role'] === 'translator') { http_response_code(403); exit('Bu ekran için yetkiniz yok.'); }
        $langs = self::langs();
        if ($post) {
            $id = (string)($_POST['id'] ?? '');
            $old = $id === '' ? null : (q('SELECT * FROM tbh_amenities WHERE id = ?', [$id])->fetch() ?: null);
            if ($id !== '' && !$old) { flash('Kayıt bulunamadı.', 'err'); redirect('/admin/olanaklar'); }
            if ($old && !empty($_POST['delete'])) {
                q('DELETE FROM tbh_amenities WHERE id = ?', [$id]);
                audit('delete', 'amenity', $id, $old);
                flash('Olanak silindi. Siteden bir sonraki yayında kalkar.');
                redirect('/admin/olanaklar');
            }
            $names = self::names($langs);
            $scope = $old['scope'] ?? (string)($_POST['scope'] ?? '');
            if (!$names || !isset(self::SCOPES[$scope])) { flash('Adı her dilde yazın.', 'err'); redirect('/admin/olanaklar'); }
            if (!$old) $id = self::freeId('tbh_amenities', $scope === 'hotel' ? 'hotel:' : '', (string)reset($names), 40);
            SiteRepository::upsert('tbh_amenities', ['id' => $id, 'scope' => $scope, 'schema_name' => $old['schema_name'] ?? mb_substr($names['en'] ?? (string)reset($names), 0, 80),
                'verified' => !empty($_POST['verified']) ? 1 : 0, 'sort' => $old ? (int)$old['sort'] : (int)q('SELECT COALESCE(MAX(sort),0)+1 FROM tbh_amenities')->fetchColumn()]);
            foreach ($names as $lang => $name) q('REPLACE INTO tbh_amenity_translations (amenity_id, lang, label) VALUES (?,?,?)', [$id, $lang, $name]);
            audit($old ? 'update' : 'create', 'amenity', $id, $old, ['name' => reset($names)]);
            flash($old || $scope === 'hotel' ? 'Olanak kaydedildi. Sitede bir sonraki yayında görünür.' : 'Olanak eklendi. Odalara işaretlemeyi unutmayın.');
            redirect('/admin/olanaklar');
        }
        $edit = null;
        if (isset($_GET['id'])) {
            $id = (string)$_GET['id'];
            $row = q('SELECT * FROM tbh_amenities WHERE id = ?', [$id])->fetch() ?: null;
            $edit = ['id' => $row ? $id : '', 'row' => $row ?: ['scope' => 'room', 'verified' => 1],
                'tx' => q('SELECT lang, label FROM tbh_amenity_translations WHERE amenity_id = ?', [$id])->fetchAll(\PDO::FETCH_KEY_PAIR)];
        }
        render('amenities', ['title' => 'Olanaklar', 'langs' => $langs, 'edit' => $edit, 'scopes' => self::SCOPES,
            'list' => q('SELECT a.*, COALESCE(t.label, a.schema_name) name, (SELECT COUNT(*) FROM tbh_room_amenities r WHERE r.amenity_id = a.id) rooms FROM tbh_amenities a LEFT JOIN tbh_amenity_translations t ON t.amenity_id = a.id AND t.lang = "tr" ORDER BY a.sort')->fetchAll()]);
    }
}
