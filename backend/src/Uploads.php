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
    public static function store(array $file, string $altTr, string $altEn): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) return [false, 'Fotoğraf yüklenemedi. Daha küçük bir dosyayla yeniden deneyin.'];
        if ($file['size'] > self::MAX_BYTES) return [false, 'Fotoğraf 8 MB sınırını aşıyor.'];
        $info = @getimagesize($file['tmp_name']);
        if (!$info || $info[2] !== IMAGETYPE_JPEG) return [false, 'Bu dosya türü açılamadı. JPG, PNG veya WebP bir fotoğraf seçin.'];
        if ($info[0] < self::MIN_WIDTH) return [false, 'Fotoğraf çok küçük; en az ' . self::MIN_WIDTH . ' piksel genişlik gerekir.'];
        if (count(preg_split('/\s+/u', $altTr, -1, PREG_SPLIT_NO_EMPTY)) < 4) return [false, 'Türkçe açıklama en az 4 kelime olmalı.'];

        $base = self::slug($altTr) ?: 'fotograf';
        $id = $base;
        for ($n = 2; q('SELECT 1 FROM tbh_media WHERE id = ?', [$id])->fetchColumn(); $n++) $id = "$base-$n";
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

    /** Yalnızca hiçbir yerde kullanılmayan yüklemeler silinir. */
    public static function delete(string $id): ?string
    {
        if (!q('SELECT 1 FROM tbh_media WHERE id = ? AND folder = ?', [$id, self::FOLDER])->fetchColumn()) return 'Bu fotoğraf silinemez.';
        $used = (int)q('SELECT (SELECT COUNT(*) FROM tbh_room_media WHERE media_id = ?) + (SELECT COUNT(*) FROM tbh_posts WHERE cover = ? OR body LIKE ?) + (SELECT COUNT(*) FROM tbh_landmarks WHERE media_id = ?)',
            [$id, $id, '%data-media="' . $id . '"%', $id])->fetchColumn();
        if ($used) return 'Bu fotoğraf bir oda, yazı veya simgede kullanılıyor. Önce oradan kaldırın.';
        q('DELETE FROM tbh_media_translations WHERE media_id = ?', [$id]);
        q('DELETE FROM tbh_media WHERE id = ?', [$id]);
        if ($file = self::path($id)) @unlink($file);
        audit('delete', 'media', $id);
        return null;
    }
}
