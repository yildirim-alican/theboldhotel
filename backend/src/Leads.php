<?php
declare(strict_types=1);
namespace TBH;

/** Misafirden gelen kayıtlar iki ayrı kutuda: rezervasyon talepleri ve site mesajları. */
final class Leads
{
    public const BOXES = [
        'talepler' => ['title' => 'Rezervasyon talepleri', 'intro' => 'Sitedeki rezervasyon formundan gelen oda ve tarih talepleri.', 'types' => ['booking_request' => 'Rezervasyon']],
        'mesajlar' => ['title' => 'Site mesajları', 'intro' => 'İletişim, kurumsal, sağlık turizmi ve acenta formlarından gelen mesajlar.', 'types' => ['contact' => 'İletişim', 'partner' => 'Kurumsal', 'medical' => 'Sağlık turizmi', 'agent' => 'Acenta']],
    ];
    public const STATUS = ['new' => 'Yeni', 'contacted' => 'Dönüldü', 'quoted' => 'Teklif verildi', 'won' => 'Kazanıldı', 'lost' => 'Kaybedildi'];

    /** Adres çubuğundaki süzgeçlerin doğrulanmış hali; boş olanlar atılır. */
    public static function filters(array $in, array $types): array
    {
        $text = fn(string $k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $date = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $text($k)) ? $text($k) : '';
        return array_filter([
            'durum' => isset(self::STATUS[$text('durum')]) ? $text('durum') : '',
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
        $counts = ['talepler' => 0, 'mesajlar' => 0];
        foreach (q("SELECT type, COUNT(*) c FROM tbh_leads WHERE status = 'new' GROUP BY type")->fetchAll() as $r) {
            $counts[$r['type'] === 'booking_request' ? 'talepler' : 'mesajlar'] += (int)$r['c'];
        }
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
            } else {
                $status = isset(self::STATUS[$_POST['status'] ?? '']) ? $_POST['status'] : 'new';
                q('UPDATE tbh_leads SET status = ?, notes = ? WHERE id = ?', [$status, mb_substr((string)($_POST['notes'] ?? ''), 0, 5000), $id]);
                audit('update', 'lead', (string)$id, null, ['status' => $status]);
                flash('Kayıt güncellendi.');
            }
            $query = http_build_query(self::filters($back, $types));
            redirect("/admin/$box" . ($query ? "?$query" : ''));
        }
        $filters = self::filters($_GET, $types);
        [$where, $args] = self::where($filters, $types);
        if (($_GET['export'] ?? '') === 'csv') self::csv($box, $where, $args, $types);
        $selected = null;
        if (isset($_GET['id'])) {
            $selected = q('SELECT * FROM tbh_leads WHERE id = ?', [(int)$_GET['id']])->fetch() ?: null;
            // Eski bağlantılar: kayıt öteki kutudaysa oraya gider
            if ($selected && !isset($types[$selected['type']])) redirect('/admin/' . ($box === 'talepler' ? 'mesajlar' : 'talepler') . '?id=' . (int)$selected['id']);
        }
        [$countWhere, $countArgs] = self::where(array_diff_key($filters, ['durum' => 1]), $types);
        $counts = array_column(q("SELECT status, COUNT(*) c FROM tbh_leads WHERE $countWhere GROUP BY status", $countArgs)->fetchAll(), 'c', 'status');
        $total = (int)q("SELECT COUNT(*) FROM tbh_leads WHERE $where", $args)->fetchColumn();
        $list = q("SELECT * FROM tbh_leads WHERE $where ORDER BY id DESC LIMIT 200", $args)->fetchAll();
        render('leads', compact('box', 'title', 'intro', 'types', 'filters', 'counts', 'total', 'list', 'selected') + ['statuses' => self::STATUS]);
    }

    private static function csv(string $box, string $where, array $args, array $types): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $box . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['No', 'Tarih', 'Tür', 'Durum', 'Dil', 'Ad', 'Telefon', 'E-posta', 'Firma', 'Giriş', 'Çıkış', 'Yetişkin', 'Çocuk', 'Oda', 'Partner kodu', 'Mesaj', 'Sayfa'], ';', '"', '');
        foreach (q("SELECT * FROM tbh_leads WHERE $where ORDER BY id DESC", $args) as $r) {
            $payload = json_decode((string)$r['payload'], true) ?: [];
            $row = [$r['id'], $r['created_at'], $types[$r['type']] ?? $r['type'], self::STATUS[$r['status']] ?? $r['status'], $r['lang'], $r['name'], $r['contact'], $r['email'], $r['company'], $r['checkin'], $r['checkout'], $r['adults'], $r['children'], $r['room'], $r['partner_code'], $payload['message'] ?? $payload['note'] ?? '', $r['page']];
            // Excel'de formül olarak çalışabilecek ziyaretçi girdisi düz metne çevrilir
            fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'$v" : (string)$v, $row), ';', '"', '');
        }
        exit;
    }
}
