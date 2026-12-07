<?php
declare(strict_types=1);
namespace TBH;

/** Veritabanı anahtarlarının panelde görünen Türkçe karşılıkları. */
final class Labels
{
    private const ROUTES = ['home' => 'Ana sayfa', 'rooms' => 'Odalar', 'location' => 'Konum', 'gallery' => 'Galeri', 'corporate' => 'Kurumsal', 'blog' => 'Blog', 'contact' => 'İletişim'];
    public const BUILD = ['queued' => 'Sırada', 'running' => 'Hazırlanıyor', 'success' => 'Tamamlandı', 'failed' => 'Başarısız'];
    public const TARGET = ['staging' => 'Önizleme', 'production' => 'Canlı site'];
    public const PAGE_STATUS = ['draft' => 'Taslak', 'llm' => 'Otomatik çeviri', 'reviewed' => 'Gözden geçirildi', 'approved' => 'Onaylı'];
    private const ACTIONS = ['create' => 'ekledi', 'update' => 'güncelledi', 'delete' => 'sildi', 'upsert' => 'kaydetti', 'deactivate' => 'kapattı', 'toggle' => 'değiştirdi', 'anonymize' => 'anonimleştirdi', 'publish' => 'yayınladı', 'login' => 'giriş yaptı'];
    private const ENTITIES = ['page' => 'Sayfa', 'room' => 'Oda', 'post' => 'Yazı', 'media' => 'Görsel', 'setting' => 'Otel bilgisi', 'redirect' => 'Yönlendirme', 'lead' => 'Talep', 'user' => 'Kullanıcı', 'language' => 'Dil', 'channel' => 'Satış kanalı', 'channel_map' => 'Oda eşlemesi', 'build' => 'Yayın', 'landmark' => 'İstanbul simgesi', 'integration' => 'Bağlantı', 'faq' => 'Soru'];

    /** @return array<string,string> oda kimliği => Türkçe ad */
    public static function rooms(): array
    {
        static $r = null;
        return $r ??= array_column(q('SELECT r.id, COALESCE(t.name, r.id) name FROM tbh_rooms r LEFT JOIN tbh_room_translations t ON t.room_id = r.id AND t.lang = "tr" ORDER BY r.sort')->fetchAll(), 'name', 'id');
    }

    public static function route(string $key): string
    {
        if (str_starts_with($key, 'room-')) return self::rooms()[substr($key, 5)] ?? $key;
        return self::ROUTES[$key] ?? $key;
    }

    /** Sitedeki göreli adres (dil öneki dahil). */
    public static function path(string $key, string $lang = 'tr'): string
    {
        $prefix = (string)q('SELECT prefix FROM tbh_languages WHERE code = ?', [$lang])->fetchColumn();
        $slug = (string)q('SELECT slug FROM tbh_route_slugs WHERE route_key = ? AND lang = ?', [$key, $lang])->fetchColumn();
        $p = trim(($prefix !== '' ? "$prefix/" : '') . $slug, '/');
        return $p === '' ? '/' : "/$p/";
    }

    public static function site(string $path = '/'): string { return rtrim((string)env('SITE_URL', ''), '/') . $path; }

    private static function mediaIndex(): array
    {
        static $index = null;
        return $index ??= json_decode((string)@file_get_contents(rtrim((string)env('PUBLIC_DIR', ''), '/') . '/media-index.json'), true) ?: [];
    }

    /** Sitede dosyası bulunmayan eski görsel kayıtları listelerde gösterilmez. */
    public static function hasMedia(string $id, string $folder = ''): bool { return $folder === Uploads::FOLDER || !self::mediaIndex() || isset(self::mediaIndex()[$id]); }

    /** Küçük önizleme adresi. Dosya adları kimlikten farklı olabildiği için derlemenin yayınladığı dizin okunur. */
    public static function thumb(string $folder, string $id): string
    {
        if ($folder === Uploads::FOLDER && !isset(self::mediaIndex()[$id])) return '/admin/medya/dosya?id=' . rawurlencode($id);
        $base = self::mediaIndex()[$id] ?? "/media/$folder/the-bold-hotel-sisli-$id";
        return rtrim((string)env('MEDIA_PREVIEW_BASE', ''), '/') . "$base-480.webp";
    }

    public static function action(string $a): string { return self::ACTIONS[$a] ?? $a; }

    public static function entity(string $e): string { return self::ENTITIES[$e] ?? $e; }

    public static function when(?string $dt): string
    {
        return $dt ? date(strlen($dt) > 10 ? 'd.m.Y H:i' : 'd.m.Y', strtotime($dt)) : '—';
    }
}
