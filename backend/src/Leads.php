<?php
declare(strict_types=1);
namespace TBH;

/** Misafirden gelen kayıtlar iki ayrı kutuda: rezervasyon talepleri (durum adımlı) ve mesajlar (okunmamış, işaretli). */
final class Leads
{
    public const BOXES = [
        'talepler' => ['title' => 'Rezervasyon talepleri', 'intro' => 'Sitedeki rezervasyon formundan gelen oda ve tarih talepleri.', 'types' => ['booking_request' => 'Rezervasyon']],
        'mesajlar' => ['title' => 'Mesajlar', 'intro' => 'İletişim, kurumsal, sağlık turizmi ve acenta formlarından gelen mesajlar.', 'types' => ['contact' => 'İletişim', 'partner' => 'Kurumsal', 'medical' => 'Sağlık turizmi', 'agent' => 'Acenta']],
    ];
    public const STATUS = ['new' => 'Yeni', 'contacted' => 'Dönüldü', 'quoted' => 'Teklif verildi', 'won' => 'Kazanıldı', 'lost' => 'Kaybedildi'];

    public const VIEWS = ['okunmamis' => ['Okunmamış', 'read_at IS NULL'], 'isaretli' => ['İşaretli', 'flagged = 1']];

    /** Adres çubuğundaki süzgeçlerin doğrulanmış hali; boş olanlar atılır. */
    public static function filters(array $in, array $types): array
    {
        $text = fn(string $k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $date = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $text($k)) ? $text($k) : '';
        return array_filter([
            // Durum adımları yalnızca rezervasyonda, görünümler yalnızca mesajlarda
            'durum' => isset($types['booking_request']) && isset(self::STATUS[$text('durum')]) ? $text('durum') : '',
            'sekme' => !isset($types['booking_request']) && isset(self::VIEWS[$text('sekme')]) ? $text('sekme') : '',
            'tur' => count($types) > 1 && isset($types[$text('tur')]) ? $text('tur') : '',
            'ara' => mb_substr($text('ara'), 0, 80),
            'bas' => $date('bas'),
            'son' => $date('son'),
        ], fn($v) => $v !== '');
    }

    /** Süzgeçlerden WHERE ifadesi ve parametreleri. */
    public static function where(array $filters, array $types): array
    {
        $in = isset($filters['tur']) ? [$filters['tur']] : array_keys($types);
        $sql = ['type IN (' . implode(',', array_fill(0, count($in), '?')) . ')'];
        $args = $in;
        if (isset($filters['durum'])) { $sql[] = 'status = ?'; $args[] = $filters['durum']; }
        if (isset($filters['sekme'])) $sql[] = self::VIEWS[$filters['sekme']][1];
        if (isset($filters['ara'])) {
            $like = '%' . addcslashes($filters['ara'], '%_\\') . '%';
            $sql[] = '(name LIKE ? OR contact LIKE ? OR email LIKE ? OR company LIKE ?)';
            array_push($args, $like, $like, $like, $like);
        }
        if (isset($filters['bas'])) { $sql[] = 'created_at >= ?'; $args[] = $filters['bas']; }
        if (isset($filters['son'])) { $sql[] = 'created_at < DATE_ADD(?, INTERVAL 1 DAY)'; $args[] = $filters['son']; }
        return [implode(' AND ', $sql), $args];
    }

    /** Üst şeritteki bildirim: yanıt bekleyen sayılar ve son rezervasyon talepleri. */
    public static function inbox(): array
    {
        $counts = [
            'talepler' => (int)q("SELECT COUNT(*) FROM tbh_leads WHERE type = 'booking_request' AND status = 'new'")->fetchColumn(),
            'mesajlar' => (int)q("SELECT COUNT(*) FROM tbh_leads WHERE type <> 'booking_request' AND read_at IS NULL")->fetchColumn(),
        ];
        return ['counts' => $counts, 'latest' => q("SELECT id, name, checkin, checkout, created_at FROM tbh_leads WHERE type = 'booking_request' AND status = 'new' ORDER BY id DESC LIMIT 6")->fetchAll()];
    }

    public static function screen(string $box, bool $post): never
    {
        Auth::require('leads');
        ['title' => $title, 'intro' => $intro, 'types' => $types] = self::BOXES[$box];
        if ($post) {
            parse_str((string)($_POST['back'] ?? ''), $back);
            $id = (int)($_POST['id'] ?? 0);
            if (!empty($_POST['anonymize'])) {
                q("UPDATE tbh_leads SET name = 'Anonim', contact = '-', email = NULL, company = NULL, payload = NULL, notes = NULL, ip_hash = NULL, anonymized_at = NOW() WHERE id = ?", [$id]);
                audit('anonymize', 'lead', (string)$id);
                flash('Kayıt anonimleştirildi (KVKK).');
            } elseif (isset($_POST['flag'])) {
                q('UPDATE tbh_leads SET flagged = 1 - flagged WHERE id = ?', [$id]);
                audit('toggle', 'lead', (string)$id);
            } elseif (isset($_POST['unread'])) {
                q('UPDATE tbh_leads SET read_at = NULL WHERE id = ?', [$id]);
            } else {
                $notes = mb_substr((string)($_POST['notes'] ?? ''), 0, 5000);
                if (isset(self::STATUS[$_POST['status'] ?? ''])) q('UPDATE tbh_leads SET status = ?, notes = ? WHERE id = ?', [$_POST['status'], $notes, $id]);
                else q('UPDATE tbh_leads SET notes = ? WHERE id = ?', [$notes, $id]);
                audit('update', 'lead', (string)$id);
                flash('Kayıt güncellendi.');
            }
            $query = http_build_query(self::filters($back, $types));
            redirect("/admin/$box" . ($query ? "?$query" : ''));
        }
        $filters = self::filters($_GET, $types);
        [$where, $args] = self::where($filters, $types);
        if (isset($_GET['indir'])) self::download((string)$_GET['indir'], $box, $title, $where, $args, $types);
        $selected = null;
        if (isset($_GET['id'])) {
            $selected = q('SELECT * FROM tbh_leads WHERE id = ?', [(int)$_GET['id']])->fetch() ?: null;
            // Eski bağlantılar: kayıt öteki kutudaysa oraya gider
            if ($selected && !isset($types[$selected['type']])) redirect('/admin/' . ($box === 'talepler' ? 'mesajlar' : 'talepler') . '?id=' . (int)$selected['id']);
        }
        $messages = $box === 'mesajlar';
        // Açılan mesaj okunmuş sayılır
        if ($messages && $selected && $selected['read_at'] === null) q('UPDATE tbh_leads SET read_at = NOW() WHERE id = ?', [$selected['id']]);
        [$countWhere, $countArgs] = self::where(array_diff_key($filters, ['durum' => 1, 'sekme' => 1]), $types);
        $counts = $messages
            ? q("SELECT COUNT(*) tumu, COALESCE(SUM(read_at IS NULL), 0) okunmamis, COALESCE(SUM(flagged), 0) isaretli FROM tbh_leads WHERE $countWhere", $countArgs)->fetch()
            : array_column(q("SELECT status, COUNT(*) c FROM tbh_leads WHERE $countWhere GROUP BY status", $countArgs)->fetchAll(), 'c', 'status');
        $total = (int)q("SELECT COUNT(*) FROM tbh_leads WHERE $where", $args)->fetchColumn();
        $list = q("SELECT * FROM tbh_leads WHERE $where ORDER BY id DESC LIMIT 200", $args)->fetchAll();
        render('leads', compact('box', 'messages', 'title', 'intro', 'types', 'filters', 'counts', 'total', 'list', 'selected') + ['statuses' => self::STATUS]);
    }

    private static function download(string $format, string $box, string $title, string $where, array $args, array $types): never
    {
        $messages = $box === 'mesajlar';
        $head = array_merge(['No', 'Tarih', 'Ad', 'Telefon', 'E-posta'], $messages ? ['Kategori', 'Firma', 'Okundu', 'İşaretli'] : ['Durum', 'Giriş', 'Çıkış', 'Yetişkin', 'Çocuk', 'Oda'], ['Dil', 'Partner kodu', 'Mesaj', 'Not', 'Sayfa']);
        $rows = [];
        foreach (q("SELECT * FROM tbh_leads WHERE $where ORDER BY id DESC", $args) as $r) {
            $payload = json_decode((string)$r['payload'], true) ?: [];
            $own = $messages
                ? [$types[$r['type']] ?? $r['type'], $r['company'], $r['read_at'] ? 'Evet' : 'Hayır', $r['flagged'] ? 'Evet' : 'Hayır']
                : [self::STATUS[$r['status']] ?? $r['status'], $r['checkin'], $r['checkout'], $r['adults'], $r['children'], $r['room']];
            $rows[] = array_map('strval', array_merge([$r['id'], $r['created_at'], $r['name'], $r['contact'], $r['email']], $own, [$r['lang'], $r['partner_code'], $payload['message'] ?? $payload['note'] ?? '', $r['notes'], $r['page']]));
        }
        Export::send($format, $box, $title, [['head' => $head, 'rows' => $rows]]);
    }
}
