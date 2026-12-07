<?php
declare(strict_types=1);
namespace TBH;

/**
 * Panelden yüklenen fotoğraflar. Özgün dosya web kökü dışında (storage/uploads) durur; site için boyut ve
 * biçim çeşitleri yayın sırasında üretilir (frontend/scripts/fetch-content.mjs). Klasör adı: "uploads".
 */
final class Uploads
{
    public const FOLDER = 'uploads';
    private const MAX_BYTES = 8 * 1024 * 1024;
    private const MIN_WIDTH = 800;

    public static function path(string $id): ?string
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $id)) return null;
        $file = TBH_ROOT . "/storage/uploads/$id.jpg";
        return is_file($file) ? $file : null;
    }

    public static function slug(string $text): string
    {
        $text = strtr($text, ['Ç' => 'c', 'Ğ' => 'g', 'İ' => 'i', 'Ö' => 'o', 'Ş' => 's', 'Ü' => 'u', 'ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i']);
        return trim(substr((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), 0, 70), '-');
    }

    /** @return array{0:bool,1:string} [başarılı mı, kimlik veya hata iletisi] */
    public static function store(array $file, string $altTr, string $altEn, string $area = '', string $name = ''): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) return [false, 'Fotoğraf yüklenemedi. Daha küçük bir dosyayla yeniden deneyin.'];
        if ($file['size'] > self::MAX_BYTES) return [false, 'Fotoğraf 8 MB sınırını aşıyor.'];
        $info = @getimagesize($file['tmp_name']);
        if (!$info || $info[2] !== IMAGETYPE_JPEG) return [false, 'Bu dosya türü açılamadı. JPG, PNG veya WebP bir fotoğraf seçin.'];
        if ($info[0] < self::MIN_WIDTH) return [false, 'Fotoğraf çok küçük; en az ' . self::MIN_WIDTH . ' piksel genişlik gerekir.'];
        if (count(preg_split('/\s+/u', $altTr, -1, PREG_SPLIT_NO_EMPTY)) < 4) return [false, 'Türkçe açıklama en az 4 kelime olmalı.'];

        // Ad: bölüm + (yazıldıysa) kısa ad + sıra numarası; ör. deluxe-oda-banyo-02
        $base = trim(substr(self::slug(trim("$area $name")) ?: self::slug($altTr), 0, 60), '-') ?: 'fotograf';
        for ($n = 1; q('SELECT 1 FROM tbh_media WHERE id = ?', [$id = sprintf('%s-%02d', $base, $n)])->fetchColumn(); $n++);
        $dir = TBH_ROOT . '/storage/uploads';
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) return [false, 'Fotoğraf saklanamadı. Teknik destek ekibine iletin.'];
        if (!move_uploaded_file($file['tmp_name'], "$dir/$id.jpg")) return [false, 'Fotoğraf saklanamadı. Teknik destek ekibine iletin.'];
        q('INSERT INTO tbh_media (id, folder, focus, width, height) VALUES (?,?,"50% 50%",?,?)', [$id, self::FOLDER, $info[0], $info[1]]);
        foreach (['tr' => $altTr, 'en' => $altEn] as $lang => $alt) {
            if ($alt !== '') q('REPLACE INTO tbh_media_translations (media_id, lang, alt) VALUES (?,?,?)', [$id, $lang, mb_substr($alt, 0, 250)]);
        }
        audit('create', 'media', $id);
        return [true, $id];
    }

    /** Sitenin sabit bölümlerinde kullanılan fotoğraflar (paylaşım görseli, Kurumsal sayfası). */
    private const FIXED = ['lobi-resepsiyon-altin-isik-01', 'lobi-resepsiyon-02', 'lobi-oturma-salonu-02', 'koridor-01', 'standart-oda-calisma-masasi-01'];

    /** @return array<string, array{src:string, alt:string, folder:string}> sitede dosyası olan tüm fotoğraflar */
    public static function library(): array
    {
        static $lib = null;
        if ($lib !== null) return $lib;
        $lib = [];
        foreach (q('SELECT m.id, m.folder, t.alt FROM tbh_media m LEFT JOIN tbh_media_translations t ON t.media_id = m.id AND t.lang = "tr" ORDER BY m.folder = "uploads" DESC, m.folder, m.id')->fetchAll() as $m) {
            if (Labels::hasMedia($m['id'], $m['folder'])) $lib[$m['id']] = ['src' => Labels::thumb($m['folder'], $m['id']), 'alt' => (string)($m['alt'] ?: str_replace('-', ' ', $m['id'])), 'folder' => $m['folder']];
        }
        return $lib;
    }

    /** Galerinin "lobi, resepsiyon ve giriş" bölümü; kayıt yoksa otel klasöründeki fotoğraflar. */
    public static function galleryHotel(): array
    {
        $saved = json_decode((string)q("SELECT `value` FROM tbh_settings WHERE `key` = 'gallery_hotel'")->fetchColumn(), true);
        return is_array($saved) ? $saved : array_keys(array_filter(self::library(), fn($m) => str_starts_with($m['folder'], 'hotel/')));
    }

    /** @return string[] fotoğrafın göründüğü yerler */
    public static function usage(string $id): array
    {
        $out = [];
        foreach (q('SELECT room_id FROM tbh_room_media WHERE media_id = ?', [$id])->fetchAll(\PDO::FETCH_COLUMN) as $r) $out[] = Labels::rooms()[$r] ?? $r;
        if (in_array($id, self::galleryHotel(), true)) $out[] = 'Galeri';
        if (q('SELECT COUNT(*) FROM tbh_landmarks WHERE media_id = ?', [$id])->fetchColumn()) $out[] = 'İstanbul rehberi';
        if (q('SELECT COUNT(*) FROM tbh_posts WHERE cover = ? OR body LIKE ?', [$id, '%data-media="' . $id . '"%'])->fetchColumn()) $out[] = 'Blog';
        return $out;
    }

    /** Fotoğrafı kütüphaneden ve odalardan kaldırır. Yazıda kullanılan ve sabit bölümlerdeki fotoğraf silinmez. */
    public static function delete(string $id): ?string
    {
        if (!q('SELECT 1 FROM tbh_media WHERE id = ?', [$id])->fetchColumn()) return 'Fotoğraf bulunamadı.';
        if (in_array($id, self::FIXED, true)) return 'Bu fotoğraf sitenin sabit bölümlerinde kullanılıyor; silinemez.';
        if (q('SELECT COUNT(*) FROM tbh_posts WHERE cover = ? OR body LIKE ?', [$id, '%data-media="' . $id . '"%'])->fetchColumn()) return 'Bu fotoğraf bir blog yazısında kullanılıyor. Önce yazıdan kaldırın.';
        q('DELETE FROM tbh_media_translations WHERE media_id = ?', [$id]);
        q('DELETE FROM tbh_media WHERE id = ?', [$id]); // oda bağları silinir, rehber çizime döner
        if ($file = self::path($id)) @unlink($file);
        audit('delete', 'media', $id);
        return null;
    }
}
