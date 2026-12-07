<?php
declare(strict_types=1);
namespace TBH;

/** Panel: ana sayfadaki "İstanbul simgeleri" bölümü. Metinler dil başına; doğrulanmayan kayıt siteye yansımaz. */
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
        if ($post) {
            $id = (string)($_POST['id'] ?? '');
            if (!empty($_POST['delete'])) {
                q('DELETE FROM tbh_landmarks WHERE id = ?', [(string)$_POST['delete']]);
                audit('delete', 'landmark', (string)$_POST['delete']);
                flash('Simge silindi.');
                redirect('/admin/mekanlar');
            }
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $id) || strlen($id) > 60) { flash('Kısa ad küçük harf, rakam ve tire içermeli (ör. galata-kulesi).', 'err'); redirect('/admin/mekanlar'); }
            $art = (string)($_POST['art'] ?? '');
            $category = (string)($_POST['category'] ?? 'monument');
            $collection = (string)($_POST['collection'] ?? 'icon');
            if (!isset(self::ARTS[$art]) || !isset(self::CATEGORIES[$category]) || !isset(self::COLLECTIONS[$collection])) { flash('Çizim veya kategori geçersiz.', 'err'); redirect('/admin/mekanlar?id=' . rawurlencode($id)); }
            $media = trim((string)($_POST['media_id'] ?? '')) ?: null;
            if ($media && !q('SELECT 1 FROM tbh_media WHERE id = ?', [$media])->fetchColumn()) { flash('Seçilen fotoğraf bulunamadı.', 'err'); redirect('/admin/mekanlar?id=' . rawurlencode($id)); }
            $old = q('SELECT * FROM tbh_landmarks WHERE id = ?', [$id])->fetch() ?: null;
            SiteRepository::upsert('tbh_landmarks', ['id' => $id, 'art' => $art, 'category' => $category, 'collection' => $collection, 'media_id' => $media, 'verified' => !empty($_POST['verified']) ? 1 : 0,
                'active' => !empty($_POST['active']) ? 1 : 0, 'sort' => max(0, min(999, (int)($_POST['sort'] ?? 0)))]);
            foreach ($langs as $l) {
                $name = trim((string)($_POST['name'][$l['code']] ?? ''));
                if ($name === '') { q('DELETE FROM tbh_landmark_translations WHERE landmark_id = ? AND lang = ?', [$id, $l['code']]); continue; }
                q('REPLACE INTO tbh_landmark_translations (landmark_id, lang, name, district, note) VALUES (?,?,?,?,?)', [$id, $l['code'], mb_substr($name, 0, 120),
                    mb_substr(trim((string)($_POST['district'][$l['code']] ?? '')), 0, 80) ?: null, mb_substr(trim((string)($_POST['note'][$l['code']] ?? '')), 0, 240) ?: null]);
            }
            audit($old ? 'update' : 'create', 'landmark', $id, $old, ['art' => $art, 'verified' => !empty($_POST['verified'])]);
            flash('Simge kaydedildi. Sitede görünmesi için Yayınla.');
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
        render('landmarks', ['title' => 'İstanbul simgeleri', 'list' => $list, 'langs' => $langs, 'edit' => $edit, 'arts' => self::ARTS, 'categories' => self::CATEGORIES, 'collections' => self::COLLECTIONS, 'media' => $media]);
    }
}
