<?php
declare(strict_types=1);
namespace TBH;

/** Panel: Kampanyalar, duyurular ve rehber yazıları (yılbaşı, balayı, özel günler…). */
final class Posts
{
    private const KINDS = ['campaign' => 'Kampanya', 'announcement' => 'Duyuru', 'guide' => 'Rehber'];
    private const STATUS = ['draft' => 'Taslak', 'published' => 'Yayında', 'archived' => 'Arşiv'];

    public static function screen(bool $post): never
    {
        $u = Auth::require('posts');
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        $action = (string)($_POST['action'] ?? '');
        if ($post && $action !== '' && $u['role'] === 'translator' && $action === 'delete') { flash('Silme yetkiniz yok.', 'err'); redirect('/admin/blog'); }
        if ($post && $action === 'delete') self::delete($id);
        if ($post && $action === 'translate') self::translate($id, (string)($_POST['to'] ?? ''));
        if ($post) self::save($id);
        if (isset($_GET['id'])) {
            $row = $id ? (q('SELECT * FROM tbh_posts WHERE id = ?', [$id])->fetch() ?: []) : ['kind' => 'guide', 'status' => 'draft', 'lang' => 'tr'];
            $root = (int)($row['translation_of'] ?? 0) ?: $id;
            $byLang = [];
            if ($root) foreach (q('SELECT id, lang, status FROM tbh_posts WHERE id = ? OR translation_of = ?', [$root, $root]) as $v) $byLang[$v['lang']] = ['id' => (int)$v['id'], 'status' => $v['status']];
            render('post_edit', ['languages' => self::languages(), 'versions' => $byLang, 'root' => $root, 'title' => $id ? 'Yazıyı düzenle' : 'Yeni yazı', 'row' => $row, 'kinds' => self::KINDS, 'statuses' => self::STATUS,
                'media' => array_values(array_filter(q('SELECT id, folder FROM tbh_media ORDER BY folder = "uploads" DESC, folder, id')->fetchAll(), fn($m) => Labels::hasMedia($m['id'], $m['folder']))),
                'rooms' => q('SELECT r.id, t.name FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = "tr" ORDER BY r.sort')->fetchAll()]);
        }
        render('posts', ['title' => 'Blog', 'kinds' => self::KINDS, 'statuses' => self::STATUS,
            'list' => q('SELECT id, slug, kind, lang, translation_of, title, status, valid_from, valid_to, published_at, updated_at FROM tbh_posts ORDER BY FIELD(kind, "campaign", "announcement", "guide"), COALESCE(published_at, updated_at) DESC')->fetchAll()]);
    }

    /** Sitede yazı sayfası üretilen diller. Diğer dillerde taslak hazırlanabilir, yayınlanamaz. */
    private const SITE_LANGS = ['tr', 'en'];

    /** @return array<string,array{name:string,active:bool}> */
    private static function languages(): array
    {
        $out = [];
        foreach (q('SELECT code, name, active FROM tbh_languages ORDER BY sort') as $l) $out[$l['code']] = ['name' => $l['name'], 'active' => (bool)$l['active'] && in_array($l['code'], self::SITE_LANGS, true)];
        return $out;
    }

    /** Türkçe yazının seçilen dilde taslağını açar: görsel, tür, tarih ve bağlantılar taşınır; metin çevrilmek üzere kopyalanır. */
    private static function translate(int $id, string $to): never
    {
        $src = q("SELECT * FROM tbh_posts WHERE id = ? AND lang = 'tr'", [$id])->fetch();
        $name = self::languages()[$to]['name'] ?? null;
        if (!$src || $to === 'tr' || $name === null) redirect('/admin/blog');
        $existing = (int)q('SELECT id FROM tbh_posts WHERE translation_of = ? AND lang = ?', [$id, $to])->fetchColumn();
        if ($existing) redirect('/admin/blog?id=' . $existing);
        q("INSERT INTO tbh_posts (slug, kind, lang, translation_of, title, seo_title, description, cluster, body, cover, related_route, related_room, valid_from, valid_to, promo_code, status)
           VALUES (?,?,?,?,?,'','',?,?,?,?,?,?,?,?,'draft')",
            [mb_substr($src['slug'], 0, 170) . "-$to-taslak", $src['kind'], $to, $id, $src['title'], $src['cluster'], $src['body'], $src['cover'], $src['related_route'], $src['related_room'], $src['valid_from'], $src['valid_to'], $src['promo_code']]);
        $new = (int)db()->lastInsertId();
        audit('create', 'post', (string)$new, null, ['translation_of' => $id]);
        flash(in_array($to, self::SITE_LANGS, true) ? "$name taslağı açıldı. Başlığı ve metni çevirip yayınlayın; sayfa adresi yeni başlıktan oluşur." : "$name taslağı açıldı. Bu dil sitede henüz açık olmadığı için yazı taslak olarak saklanır.");
        redirect('/admin/blog?id=' . $new);
    }

    private static function delete(int $id): never
    {
        $old = q('SELECT slug, lang, status, title FROM tbh_posts WHERE id = ?', [$id])->fetch();
        if ($old) {
            // Yayındaki adres boşa düşmesin: blog sayfasına yönlendirilir.
            if ($old['status'] === 'published') q('INSERT IGNORE INTO tbh_redirects (source, target, code, note) VALUES (?,?,301,?)', [SiteRepository::postUrl($old['lang'], $old['slug']), Labels::path('blog', $old['lang']), 'Silinen yazı']);
            q('DELETE FROM tbh_posts WHERE id = ?', [$id]);
            audit('delete', 'post', (string)$id, ['title' => $old['title']]);
            flash('Yazı silindi. Siteye bir sonraki yayında yansır.');
        }
        redirect('/admin/blog');
    }

    private static function save(int $id): never
    {
        $current = $id ? q('SELECT p.lang, p.translation_of, p.slug, t.title AS source_title FROM tbh_posts p LEFT JOIN tbh_posts t ON t.id = p.translation_of WHERE p.id = ?', [$id])->fetch() : false;
        $lang = $current['lang'] ?? 'tr';
        // Taslak çeviri adresi, İngilizce başlık yazılınca başlıktan yeniden üretilir.
        if ($current && str_ends_with((string)($_POST['slug'] ?? ''), "-$lang-taslak") && trim((string)($_POST['title'] ?? '')) !== $current['source_title']) $_POST['slug'] = '';
        $s = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
        $date = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $s($k, 10)) ? $s($k, 10) : null;
        $slug = trim(preg_replace('/[^a-z0-9-]+/', '-', strtr(mb_strtolower($s('slug', 190) ?: $s('title', 190)), ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i'])), '-');
        // Latin dışı başlıklardan adres üretilemez: taslak adresi korunur.
        if ($slug === '' && $current) $slug = $current['slug'];
        $kind = array_key_exists($_POST['kind'] ?? '', self::KINDS) ? $_POST['kind'] : 'campaign';
        $status = array_key_exists($_POST['status'] ?? '', self::STATUS) ? $_POST['status'] : 'draft';
        $data = [
            'slug' => $slug, 'kind' => $kind, 'title' => $s('title', 200), 'seo_title' => $s('seo_title', 120), 'description' => $s('description', 320),
            'tags' => $s('tags', 300) ?: null, 'summary' => $s('summary', 600) ?: null,
            'body' => self::sanitize(str_replace("\r\n", "\n", (string)($_POST['body'] ?? ''))), 'cover' => $s('cover', 120) ?: null, 'related_room' => $s('related_room', 30) ?: null,
            'valid_from' => $date('valid_from'), 'valid_to' => $date('valid_to'), 'promo_code' => $s('promo_code', 60) ?: null, 'terms' => $s('terms', 3000) ?: null, 'status' => $status,
        ];
        // Boş bırakılan arama başlığı, açıklaması ve etiketler yazıdan üretilir.
        if ($data['title'] !== '' && in_array($lang, self::SITE_LANGS, true)) {
            $data['seo_title'] = $data['seo_title'] ?: Seo::title($data['title'], $lang);
            $data['description'] = $data['description'] ?: Seo::description($data['body']);
            $data['tags'] = $data['tags'] ?: Seo::tags($data['title'], $data['body']);
        }
        if (isset($_POST['autofill'])) {
            flash('Boş alanlar dolduruldu. Gözden geçirip Kaydet.');
            $_SESSION['post_draft'] = $data + ['id' => $id];
            redirect('/admin/blog?id=' . $id);
        }
        $errors = [];
        if ($slug === '' || $data['title'] === '') $errors[] = 'Başlık zorunlu.';
        if ($status === 'published' && !in_array($lang, self::SITE_LANGS, true)) $errors[] = 'Bu dil sitede henüz açık değil; yazıyı taslak olarak saklayın.';
        if ($status === 'published' && $lang !== 'tr' && $current && $data['title'] === $current['source_title']) $errors[] = 'Başlık henüz çevrilmemiş.';
        if ($kind === 'campaign' && !$data['valid_to']) $errors[] = 'Kampanyalar için bitiş tarihi zorunlu (süresi geçen kampanya otomatik "sona erdi" olur).';
        if ($data['valid_from'] && $data['valid_to'] && $data['valid_to'] < $data['valid_from']) $errors[] = 'Bitiş tarihi başlangıçtan önce olamaz.';
        if ($status === 'published' && (!meta_len_ok($data['seo_title'], 'title') || !meta_len_ok($data['description'], 'description'))) $errors[] = 'Yayın için arama başlığı 50–60, açıklama 140–160 karakter olmalı.';
        if ($status === 'published' && !$data['cover']) $errors[] = 'Yayın için kapak görseli seçin.';
        if (q('SELECT 1 FROM tbh_posts WHERE slug = ? AND id <> ?', [$slug, $id])->fetch()) $errors[] = 'Bu sayfa adresi başka bir yazıda kullanılıyor.';
        if ($errors) { flash(implode(' ', $errors), 'err'); $_SESSION['post_draft'] = $data + ['id' => $id]; redirect('/admin/blog?id=' . $id); }
        if ($id) {
            $old = q('SELECT slug, status, published_at FROM tbh_posts WHERE id = ?', [$id])->fetch();
            q('UPDATE tbh_posts SET slug=?, kind=?, title=?, seo_title=?, description=?, tags=?, summary=?, body=?, cover=?, related_room=?, valid_from=?, valid_to=?, promo_code=?, terms=?, status=?, published_at = COALESCE(published_at, IF(? = "published", NOW(), NULL)) WHERE id = ?',
                [...array_values($data), $status, $id]);
            if ($old && $old['slug'] !== $slug && $old['status'] === 'published') {
                q('INSERT IGNORE INTO tbh_redirects (source, target, code, note) VALUES (?,?,301,?)', [SiteRepository::postUrl($lang, $old['slug']), SiteRepository::postUrl($lang, $slug), 'Yazı adresi değişikliği (otomatik)']);
            }
        } else {
            q('INSERT INTO tbh_posts (slug, kind, title, seo_title, description, tags, summary, body, cover, related_room, valid_from, valid_to, promo_code, terms, status, published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, IF(? = "published", NOW(), NULL))',
                [...array_values($data), $status]);
            $id = (int)db()->lastInsertId();
        }
        audit($id ? 'update' : 'create', 'post', (string)$id, null, ['slug' => $slug, 'status' => $status]);
        flash('Kaydedildi. Siteye bir sonraki yayında yansır.' . ($kind === 'campaign' && $data['promo_code'] ? ' Not: kampanya kodunun rezervasyon sisteminde tanımlı olduğundan emin olun.' : ''));
        redirect('/admin/blog?id=' . $id);
    }

    /** İzin verilen etiketler dışındakiler temizlenir (script, style, on* öznitelikleri vb.). */
    private static function sanitize(string $html): string
    {
        $html = strip_tags($html, '<p><h2><h3><h4><ul><ol><li><strong><em><a><blockquote><br><table><thead><tbody><tr><th><td><img><figure><figcaption>');
        $html = preg_replace('/\s(on\w+|style|class|id)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/href\s*=\s*(["\'])\s*javascript:[^"\']*\1/i', 'href="#"', $html);
        return preg_replace('/<img(?![^>]*data-media=)[^>]*>/i', '', $html); // yalnızca medya kütüphanesindeki görseller
    }
}
