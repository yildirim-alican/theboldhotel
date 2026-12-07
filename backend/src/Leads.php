<?php
declare(strict_types=1);
namespace TBH;

/** Misafirden gelen kayıtlar iki ayrı kutuda: rezervasyonlar (kabul, ret, işaret) ve mesajlar (okunmamış, işaret). */
final class Leads
{
    public const BOXES = [
        'talepler' => ['title' => 'Rezervasyonlar', 'intro' => 'Sitedeki rezervasyon formundan gelen oda ve tarih talepleri.', 'types' => ['booking_request' => 'Rezervasyon']],
        'mesajlar' => ['title' => 'Mesajlar', 'intro' => 'İletişim, kurumsal, sağlık turizmi ve acenta formlarından gelen mesajlar.', 'types' => ['contact' => 'İletişim', 'partner' => 'Kurumsal', 'medical' => 'Sağlık turizmi', 'agent' => 'Acenta']],
    ];
    public const STATUS = ['new' => 'Bekliyor', 'won' => 'Kabul edildi', 'lost' => 'Reddedildi'];

    /** Kutu başına sekmeler: anahtar => [etiket, dar ekranda gizlenen ek, koşul] */
    public const VIEWS = [
        'talepler' => ['kabul' => ['Kabul', ' edilen', "status = 'won'"], 'red' => ['Red', 'dedilen', "status = 'lost'"], 'isaretli' => ['İşaretli', '', 'flagged = 1']],
        'mesajlar' => ['okunmamis' => ['Okunmamış', '', 'read_at IS NULL'], 'isaretli' => ['İşaretli', '', 'flagged = 1']],
    ];

    /** Oda kimliği yerine panelde, indirmede ve e-postada görünen ad. */
    public static function roomNames(): array
    {
        return array_column(q("SELECT room_id, name FROM tbh_room_translations WHERE lang = 'tr'")->fetchAll(), 'name', 'room_id');
    }

    private static function box(array $types): string
    {
        return isset($types['booking_request']) ? 'talepler' : 'mesajlar';
    }

    /** Adres çubuğundaki süzgeçlerin doğrulanmış hali; boş olanlar atılır. */
    public static function filters(array $in, array $types): array
    {
        $text = fn(string $k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $date = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $text($k)) ? $text($k) : '';
        return array_filter([
            // Sekmeler kutuya göre değişir; kategori yalnızca birden çok türü olan kutuda
            'sekme' => isset(self::VIEWS[self::box($types)][$text('sekme')]) ? $text('sekme') : '',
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
        if (isset($filters['sekme'])) $sql[] = self::VIEWS[self::box($types)][$filters['sekme']][2];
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
            } elseif (isset($_POST['hms_send'])) {
                HmsReservations::queue($id);
                $sent = q('SELECT hms_state FROM tbh_leads WHERE id = ?', [$id])->fetchColumn() === 'sent';
                flash($sent ? 'Talep HMS’ye iletildi.' : 'HMS’ye iletilemedi; otomatik olarak yeniden denenecek.', $sent ? 'ok' : 'err');
            } elseif (isset($_POST['unread'])) {
                q('UPDATE tbh_leads SET read_at = NULL WHERE id = ?', [$id]);
            } else {
                $notes = mb_substr((string)($_POST['notes'] ?? ''), 0, 5000);
                // Karar düğmeleri yalnızca HMS bağlı değilken geçerlidir; bağlıyken karar HMS'den gelir
                $decision = (string)($_POST['status'] ?? '');
                if (isset(self::STATUS[$decision]) && !HmsReservations::active()) q("UPDATE tbh_leads SET status = ?, notes = ? WHERE id = ? AND type = 'booking_request'", [$decision, $notes, $id]);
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
        [$countWhere, $countArgs] = self::where(array_diff_key($filters, ['sekme' => 1]), $types);
        $sums = implode(', ', array_map(fn($k, $v) => "COALESCE(SUM({$v[2]}), 0) $k", array_keys(self::VIEWS[$box]), self::VIEWS[$box]));
        $counts = q("SELECT COUNT(*) tumu, $sums FROM tbh_leads WHERE $countWhere", $countArgs)->fetch();
        // Kategori çipleri yalnızca birden çok türü olan kutuda
        $chips = count($types) > 1 ? $types : [];
        [$chipWhere, $chipArgs] = self::where(array_diff_key($filters, ['tur' => 1]), $types);
        $chipCounts = array_column(q("SELECT type, COUNT(*) c FROM tbh_leads WHERE $chipWhere GROUP BY type", $chipArgs)->fetchAll(), 'c', 'type');
        $total = (int)q("SELECT COUNT(*) FROM tbh_leads WHERE $where", $args)->fetchColumn();
        $list = q("SELECT * FROM tbh_leads WHERE $where ORDER BY id DESC LIMIT 200", $args)->fetchAll();
        // Aynı telefonla birden çok kaydı olan misafirler
        $repeat = array_column(q("SELECT contact, COUNT(*) c FROM tbh_leads WHERE contact <> '-' GROUP BY contact HAVING c > 1")->fetchAll(), 'c', 'contact');
        render('leads', compact('box', 'messages', 'title', 'intro', 'types', 'filters', 'counts', 'total', 'list', 'selected', 'chips', 'chipCounts', 'repeat') + ['statuses' => self::STATUS, 'hms' => HmsReservations::active(), 'rooms' => self::roomNames()]);
    }

    /** Satırdaki takip çipleri: [metin, renk sınıfı]. */
    public static function tags(array $l, array $repeat, ?int $now = null): array
    {
        $now ??= time();
        $tags = [];
        if ($l['type'] === 'booking_request') {
            // HMS'deki renklerle aynı: bekleyen mor, kabul yeşil
            $tags[] = [self::STATUS[$l['status']] ?? $l['status'], ['new' => 'wait', 'won' => 'good', 'lost' => 'bad'][$l['status']] ?? ''];
            if ($l['status'] === 'new' && ($l['hms_state'] ?? null) === 'queued') $tags[] = ['HMS’ye iletilemedi', 'bad'];
            $age = (int)floor(($now - strtotime((string)$l['created_at'])) / 86400);
            if ($l['status'] === 'new' && $age >= 1) $tags[] = ["$age gündür bekliyor", 'bad'];
            if ($l['checkin'] && $l['status'] !== 'lost') {
                $left = (int)round((strtotime($l['checkin']) - strtotime(date('Y-m-d', $now))) / 86400);
                if ($left >= 0 && $left <= 7) $tags[] = [[0 => 'Bugün giriş', 1 => 'Yarın giriş'][$left] ?? "$left gün sonra giriş", 'warn'];
            }
            if ($l['checkin'] && $l['checkout'] && ($nights = (int)round((strtotime($l['checkout']) - strtotime($l['checkin'])) / 86400)) > 0) $tags[] = ["$nights gece", ''];
        }
        if (isset($repeat[$l['contact']])) $tags[] = [(int)$repeat[$l['contact']] . '. kez yazdı', 'good'];
        return $tags;
    }

    private static function download(string $format, string $box, string $title, string $where, array $args, array $types): never
    {
        $messages = $box === 'mesajlar';
        $head = array_merge(['No', 'Tarih', 'Ad', 'Telefon', 'E-posta'], $messages ? ['Kategori', 'Firma', 'Okundu', 'İşaretli'] : ['Durum', 'İşaretli', 'Giriş', 'Çıkış', 'Yetişkin', 'Çocuk', 'Oda'], ['Dil', 'Partner kodu', 'Mesaj', 'Not', 'Sayfa']);
        $rows = [];
        $rooms = self::roomNames();
        foreach (q("SELECT * FROM tbh_leads WHERE $where ORDER BY id DESC", $args) as $r) {
            $payload = json_decode((string)$r['payload'], true) ?: [];
            $own = $messages
                ? [$types[$r['type']] ?? $r['type'], $r['company'], $r['read_at'] ? 'Evet' : 'Hayır', $r['flagged'] ? 'Evet' : 'Hayır']
                : [self::STATUS[$r['status']] ?? $r['status'], $r['flagged'] ? 'Evet' : 'Hayır', $r['checkin'], $r['checkout'], $r['adults'], $r['children'], $rooms[$r['room']] ?? $r['room']];
            $rows[] = array_map('strval', array_merge([$r['id'], $r['created_at'], $r['name'], $r['contact'], $r['email']], $own, [$r['lang'], $r['partner_code'], $payload['message'] ?? $payload['note'] ?? '', $r['notes'], $r['page']]));
        }
        Export::send($format, $box, $title, [['head' => $head, 'rows' => $rows]]);
    }
}
