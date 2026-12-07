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
        Auth::require('posts');
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($post) self::save($id);
        if (isset($_GET['id'])) {
            $row = $id ? (q('SELECT * FROM tbh_posts WHERE id = ?', [$id])->fetch() ?: []) : ['kind' => 'guide', 'status' => 'draft', 'lang' => 'tr'];
            render('post_edit', ['title' => $id ? 'Yazıyı düzenle' : 'Yeni yazı', 'row' => $row, 'kinds' => self::KINDS, 'statuses' => self::STATUS,
                'media' => array_values(array_filter(q('SELECT id, folder FROM tbh_media ORDER BY folder = "uploads" DESC, folder, id')->fetchAll(), fn($m) => Labels::hasMedia($m['id'], $m['folder']))),
                'rooms' => q('SELECT r.id, t.name FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = "tr" ORDER BY r.sort')->fetchAll()]);
        }
        render('posts', ['title' => 'Blog', 'kinds' => self::KINDS, 'statuses' => self::STATUS,
            'list' => q('SELECT id, slug, kind, title, status, valid_from, valid_to, published_at, updated_at FROM tbh_posts ORDER BY FIELD(kind, "campaign", "announcement", "guide"), COALESCE(published_at, updated_at) DESC')->fetchAll()]);
    }

    private static function save(int $id): never
    {
        $s = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
        $date = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $s($k, 10)) ? $s($k, 10) : null;
        $slug = trim(preg_replace('/[^a-z0-9-]+/', '-', strtr(mb_strtolower($s('slug', 190) ?: $s('title', 190)), ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i'])), '-');
        $kind = array_key_exists($_POST['kind'] ?? '', self::KINDS) ? $_POST['kind'] : 'campaign';
        $status = array_key_exists($_POST['status'] ?? '', self::STATUS) ? $_POST['status'] : 'draft';
        $data = [
            'slug' => $slug, 'kind' => $kind, 'title' => $s('title', 200), 'seo_title' => $s('seo_title', 120), 'description' => $s('description', 320),
            'tags' => $s('tags', 300) ?: null,
            'body' => self::sanitize(str_replace("\r\n", "\n", (string)($_POST['body'] ?? ''))), 'cover' => $s('cover', 120) ?: null, 'related_room' => $s('related_room', 30) ?: null,
            'valid_from' => $date('valid_from'), 'valid_to' => $date('valid_to'), 'promo_code' => $s('promo_code', 60) ?: null, 'terms' => $s('terms', 3000) ?: null, 'status' => $status,
        ];
        // Boş bırakılan arama başlığı, açıklaması ve etiketler yazıdan üretilir.
        if ($data['title'] !== '') {
            $data['seo_title'] = $data['seo_title'] ?: Seo::title($data['title']);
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
        if ($kind === 'campaign' && !$data['valid_to']) $errors[] = 'Kampanyalar için bitiş tarihi zorunlu (süresi geçen kampanya otomatik "sona erdi" olur).';
        if ($data['valid_from'] && $data['valid_to'] && $data['valid_to'] < $data['valid_from']) $errors[] = 'Bitiş tarihi başlangıçtan önce olamaz.';
        if ($status === 'published' && (!meta_len_ok($data['seo_title'], 'title') || !meta_len_ok($data['description'], 'description'))) $errors[] = 'Yayın için arama başlığı 50–60, açıklama 140–160 karakter olmalı.';
        if ($status === 'published' && !$data['cover']) $errors[] = 'Yayın için kapak görseli seçin.';
        if (q('SELECT 1 FROM tbh_posts WHERE slug = ? AND id <> ?', [$slug, $id])->fetch()) $errors[] = 'Bu sayfa adresi başka bir yazıda kullanılıyor.';
        if ($errors) { flash(implode(' ', $errors), 'err'); $_SESSION['post_draft'] = $data + ['id' => $id]; redirect('/admin/blog?id=' . $id); }
        if ($id) {
            $old = q('SELECT slug, status, published_at FROM tbh_posts WHERE id = ?', [$id])->fetch();
            q('UPDATE tbh_posts SET slug=?, kind=?, title=?, seo_title=?, description=?, tags=?, body=?, cover=?, related_room=?, valid_from=?, valid_to=?, promo_code=?, terms=?, status=?, published_at = COALESCE(published_at, IF(? = "published", NOW(), NULL)) WHERE id = ?',
                [...array_values($data), $status, $id]);
            if ($old && $old['slug'] !== $slug && $old['status'] === 'published') {
                q('INSERT IGNORE INTO tbh_redirects (source, target, code, note) VALUES (?,?,301,?)', ["/the-bold-hotel/{$old['slug']}/", "/the-bold-hotel/$slug/", 'Yazı adresi değişikliği (otomatik)']);
            }
        } else {
            q('INSERT INTO tbh_posts (slug, kind, title, seo_title, description, tags, body, cover, related_room, valid_from, valid_to, promo_code, terms, status, published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?, IF(? = "published", NOW(), NULL))',
                [...array_values($data), $status]);
            $id = (int)db()->lastInsertId();
        }
        audit($id ? 'update' : 'create', 'post', (string)$id, null, ['slug' => $slug, 'status' => $status]);
        flash('Kaydedildi. Siteye yansıması için Yayınla.' . ($kind === 'campaign' && $data['promo_code'] ? ' Not: kampanya kodunun rezervasyon sisteminde tanımlı olduğundan emin olun.' : ''));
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
