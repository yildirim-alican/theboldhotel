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
        'talepler' => ['bekleyen' => ['Bekleyen', '', "status = 'new'"], 'kabul' => ['Kabul', ' edilen', "status = 'won'"], 'red' => ['Red', 'dedilen', "status = 'lost'"], 'isaretli' => ['İşaretli', '', 'flagged = 1']],
        'mesajlar' => ['okunmamis' => ['Okunmamış', '', 'read_at IS NULL'], 'yanitsiz' => ['Yanıt bekleyen', '', 'replied_at IS NULL'], 'isaretli' => ['İşaretli', '', 'flagged = 1']],
    ];
    /** Sıralama: anahtar => [sütun, ilk yön]. Kullanıcı girdisi SQL'e yalnızca bu listeden geçer. */
    public const SORTS = ['alindi' => ['id', 'desc'], 'ad' => ['name', 'asc'], 'giris' => ['checkin', 'asc']];
    public const PER_PAGE = 50;
    /** Ödeme almadan önce misafire gönderilecek yazılı onay taslağı. Fiyat ve ödeme satırı gönderen tarafından doldurulur. */
    public static function confirmation(array $l, string $room): string
    {
        $tr = ($l['lang'] ?? 'tr') === 'tr';
        $day = fn(?string $d) => $d ? date('d.m.Y', strtotime($d)) : '____';
        $nights = ($l['checkin'] ?? null) && ($l['checkout'] ?? null) ? (int)round((strtotime($l['checkout']) - strtotime($l['checkin'])) / 86400) : '____';
        $site = rtrim((string)env('SITE_URL', 'https://www.theboldhotel.com'), '/');
        return implode("\n", $tr ? [
            "Sayın {$l['name']}, The Bold Hotel Şişli rezervasyon onayı #{$l['id']}",
            '',
            "Giriş: {$day($l['checkin'])} 14:00",
            "Çıkış: {$day($l['checkout'])} 12:00",
            "Toplam Gece: $nights",
            "Oda Tipi: $room",
            "Kişi Sayısı: " . (int)$l['adults'] . ' yetişkin' . ((int)$l['children'] ? ', ' . (int)$l['children'] . ' çocuk' : ''),
            '',
            "Toplam fiyat (vergiler dahil): ________",
            "Ödeme şekli: ________",
            '',
            "Koşullar: Değişiklik girişten en geç 2 gün önce istenebilir. Kesinleşen rezervasyonda ücret iadesi yoktur (otelin hizmet verememesi ve yasal zorunluluk hâlleri hariç). Kişisel eşyalarınızın korunması sizin sorumluluğunuzdadır; yasal haklarınız saklıdır.",
            "Tüm koşullar: $site/tr/yasal/rezervasyon-ve-kullanim-kosullari/",
            "Onaylıyorsanız lütfen \"KABUL EDİYORUM\" yazın.",
        ] : [
            "Dear {$l['name']}, The Bold Hotel Şişli booking confirmation #{$l['id']}",
            '',
            "Check-in: {$day($l['checkin'])} 14:00",
            "Check-out: {$day($l['checkout'])} 12:00",
            "Total Nights: $nights",
            "Room Type: $room",
            "Guests: " . (int)$l['adults'] . ' adult(s)' . ((int)$l['children'] ? ', ' . (int)$l['children'] . ' child(ren)' : ''),
            '',
            "Total price (taxes included): ________",
            "Payment method: ________",
            '',
            "Terms: Changes may be requested up to 2 days before arrival. Confirmed bookings are non-refundable (except where the hotel cannot provide the stay or the law requires). You are responsible for looking after your belongings; your statutory rights are unaffected.",
            "Full terms: $site/en/legal/terms/",
            "Please reply \"I ACCEPT\" to confirm.",
        ]);
    }

    private const HISTORY = ['update' => 'Notu güncelledi', 'reply' => 'Yanıtlandı olarak işaretledi', 'unreply' => 'Yanıt işaretini kaldırdı', 'read' => 'Okundu yaptı', 'flag' => 'İşareti değiştirdi', 'toggle' => 'İşareti değiştirdi', 'anonymize' => 'Kişisel verileri sildi'];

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
            'sirala' => isset(self::SORTS[$text('sirala')]) && ($text('sirala') !== 'giris' || self::box($types) === 'talepler') ? $text('sirala') : '',
            'yon' => in_array($text('yon'), ['asc', 'desc'], true) ? $text('yon') : '',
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
            self::handle($types, $_POST);
            $query = http_build_query(self::filters($back, $types) + array_filter(['sayfa' => (int)($back['sayfa'] ?? 0)]));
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
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = max(1, min($pages, (int)($_GET['sayfa'] ?? 1)));
        $sort = $filters['sirala'] ?? 'alindi';
        $dir = $filters['yon'] ?? self::SORTS[$sort][1];
        $list = q("SELECT * FROM tbh_leads WHERE $where ORDER BY " . self::SORTS[$sort][0] . " $dir, id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . ($page - 1) * self::PER_PAGE, $args)->fetchAll();
        // Aynı telefonla birden çok kaydı olan misafirler
        $repeat = array_column(q("SELECT contact, COUNT(*) c FROM tbh_leads WHERE contact <> '-' GROUP BY contact HAVING c > 1")->fetchAll(), 'c', 'contact');
        $history = $others = [];
        if ($selected) {
            $history = q("SELECT a.action, a.new_value, a.created_at, u.name FROM tbh_audit_log a LEFT JOIN tbh_users u ON u.id = a.user_id WHERE a.entity = 'lead' AND a.entity_id = ? ORDER BY a.id DESC LIMIT 10", [(string)$selected['id']])->fetchAll();
            foreach ($history as &$h) $h['text'] = $h['action'] === 'decide' ? 'Karar: ' . (self::STATUS[json_decode((string)$h['new_value'], true)] ?? '') : (self::HISTORY[$h['action']] ?? $h['action']);
            unset($h);
            if ($selected['contact'] !== '-') $others = q('SELECT id, type, status, checkin, created_at, replied_at, read_at FROM tbh_leads WHERE contact = ? AND id <> ? ORDER BY id DESC LIMIT 5', [$selected['contact'], $selected['id']])->fetchAll();
        }
        render('leads', compact('box', 'messages', 'title', 'intro', 'types', 'filters', 'counts', 'total', 'page', 'pages', 'sort', 'dir', 'list', 'selected', 'chips', 'chipCounts', 'repeat', 'history', 'others') + ['statuses' => self::STATUS, 'hms' => HmsReservations::active(), 'rooms' => self::roomNames()]);
    }

    /** Listeden ve kayıt penceresinden gelen işlemler. */
    private static function handle(array $types, array $in): void
    {
        $id = (int)($in['id'] ?? 0);
        $hms = HmsReservations::active();
        if (isset($in['bulk'])) {
            $action = (string)$in['bulk'];
            $set = ['flag' => 'flagged = 1', 'unflag' => 'flagged = 0', 'read' => 'read_at = COALESCE(read_at, NOW())', 'reply' => 'read_at = COALESCE(read_at, NOW()), replied_at = COALESCE(replied_at, NOW())'][$action] ?? null;
            $ids = array_slice(array_values(array_filter(array_map('intval', (array)($in['ids'] ?? [])))), 0, self::PER_PAGE);
            if (!$set || !$ids) { flash('Önce listeden kayıt seçin.', 'warn'); return; }
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $kinds = implode(',', array_fill(0, count($types), '?'));
            // Yalnızca bu kutunun kayıtları değişir ve geçmişe yazılır
            $ids = array_map('intval', q("SELECT id FROM tbh_leads WHERE id IN ($marks) AND type IN ($kinds)", array_merge($ids, array_keys($types)))->fetchAll(\PDO::FETCH_COLUMN));
            if (!$ids) return;
            q("UPDATE tbh_leads SET $set WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
            foreach ($ids as $one) audit($action === 'unflag' ? 'flag' : $action, 'lead', (string)$one);
            flash(count($ids) . ' kayıt güncellendi.');
        } elseif (isset($in['decide'])) {
            $decision = (string)$in['decide'];
            if ($hms || !in_array($decision, ['won', 'lost'], true)) return;
            if (q("UPDATE tbh_leads SET status = ? WHERE id = ? AND type = 'booking_request'", [$decision, $id])->rowCount()) {
                audit('decide', 'lead', (string)$id, null, $decision);
                flash('Talep: ' . self::STATUS[$decision] . '.');
            }
        } elseif (!empty($in['anonymize'])) {
            q("UPDATE tbh_leads SET name = 'Anonim', contact = '-', email = NULL, company = NULL, payload = NULL, notes = NULL, ip_hash = NULL, anonymized_at = NOW() WHERE id = ?", [$id]);
            audit('anonymize', 'lead', (string)$id);
            flash('Kayıt anonimleştirildi (KVKK).');
        } elseif (isset($in['flag'])) {
            q('UPDATE tbh_leads SET flagged = 1 - flagged WHERE id = ?', [$id]);
            audit('flag', 'lead', (string)$id);
        } elseif (isset($in['hms_send'])) {
            HmsReservations::queue($id);
            $sent = q('SELECT hms_state FROM tbh_leads WHERE id = ?', [$id])->fetchColumn() === 'sent';
            flash($sent ? 'Talep HMS’ye iletildi.' : 'HMS’ye iletilemedi; otomatik olarak yeniden denenecek.', $sent ? 'ok' : 'err');
        } elseif (isset($in['replied'])) {
            $on = $in['replied'] === '1';
            q('UPDATE tbh_leads SET replied_at = ' . ($on ? 'NOW(), read_at = COALESCE(read_at, NOW())' : 'NULL') . ' WHERE id = ?', [$id]);
            audit($on ? 'reply' : 'unreply', 'lead', (string)$id);
            flash($on ? 'Yanıtlandı olarak işaretlendi.' : 'Yanıt işareti kaldırıldı.');
        } elseif (isset($in['unread'])) {
            q('UPDATE tbh_leads SET read_at = NULL WHERE id = ?', [$id]);
        } else {
            $notes = mb_substr((string)($in['notes'] ?? ''), 0, 5000);
            $old = q('SELECT status, notes FROM tbh_leads WHERE id = ?', [$id])->fetch();
            if (!$old) return;
            // Karar yalnızca HMS bağlı değilken buradan verilir; bağlıyken HMS'den gelir
            $decision = (string)($in['status'] ?? '');
            if (!$hms && isset(self::STATUS[$decision]) && $decision !== $old['status']
                && q("UPDATE tbh_leads SET status = ? WHERE id = ? AND type = 'booking_request'", [$decision, $id])->rowCount()) audit('decide', 'lead', (string)$id, null, $decision);
            if ($notes !== (string)$old['notes']) { q('UPDATE tbh_leads SET notes = ? WHERE id = ?', [$notes, $id]); audit('update', 'lead', (string)$id); }
            flash('Kayıt güncellendi.');
        }
    }

    /** Satırın tek durum etiketi: [metin, renk sınıfı]. */
    public static function state(array $l): array
    {
        // HMS'deki renklerle aynı: bekleyen mor, kabul yeşil
        if ($l['type'] === 'booking_request') return [self::STATUS[$l['status']] ?? $l['status'], ['new' => 'wait', 'won' => 'good', 'lost' => 'bad'][$l['status']] ?? ''];
        if ($l['replied_at'] ?? null) return ['Yanıtlandı', 'good'];
        return ($l['read_at'] ?? null) ? ['Okundu', ''] : ['Yeni', 'warn'];
    }

    /** Durumun altındaki tek takip notu; en acil olan yazılır, yoksa boş. */
    public static function follow(array $l, ?int $now = null): string
    {
        $now ??= time();
        if ($l['type'] === 'booking_request') {
            if ($l['status'] === 'lost') return '';
            if ($l['status'] === 'new' && ($l['hms_state'] ?? null) === 'queued') return 'HMS’ye iletilemedi';
            if ($l['checkin']) {
                $left = (int)round((strtotime($l['checkin']) - strtotime(date('Y-m-d', $now))) / 86400);
                if ($left >= 0 && $left <= 7) return [0 => 'Bugün giriş', 1 => 'Yarın giriş'][$left] ?? "$left gün sonra giriş";
            }
            if ($l['status'] !== 'new') return '';
        } elseif ($l['replied_at'] ?? null) return '';
        $age = (int)floor(($now - strtotime((string)$l['created_at'])) / 86400);
        return $age >= 1 ? "$age gündür bekliyor" : '';
    }

    private static function download(string $format, string $box, string $title, string $where, array $args, array $types): never
    {
        $messages = $box === 'mesajlar';
        $head = array_merge(['No', 'Tarih', 'Ad', 'Telefon', 'E-posta'], $messages ? ['Kategori', 'Firma', 'Okundu', 'Yanıtlandı', 'İşaretli'] : ['Durum', 'İşaretli', 'Giriş', 'Çıkış', 'Yetişkin', 'Çocuk', 'Oda'], ['Dil', 'Partner kodu', 'Mesaj', 'Not', 'Sayfa', 'Onaylanan metin']);
        $rows = [];
        $rooms = self::roomNames();
        foreach (q("SELECT * FROM tbh_leads WHERE $where ORDER BY id DESC", $args) as $r) {
            $payload = json_decode((string)$r['payload'], true) ?: [];
            $own = $messages
                ? [$types[$r['type']] ?? $r['type'], $r['company'], $r['read_at'] ? 'Evet' : 'Hayır', $r['replied_at'] ? 'Evet' : 'Hayır', $r['flagged'] ? 'Evet' : 'Hayır']
                : [self::STATUS[$r['status']] ?? $r['status'], $r['flagged'] ? 'Evet' : 'Hayır', $r['checkin'], $r['checkout'], $r['adults'], $r['children'], $rooms[$r['room']] ?? $r['room']];
            $rows[] = array_map('strval', array_merge([$r['id'], $r['created_at'], $r['name'], $r['contact'], $r['email']], $own, [$r['lang'], $r['partner_code'], $payload['message'] ?? $payload['note'] ?? '', $r['notes'], $r['page'], $payload['aydınlatma_metni_sürümü'] ?? '']));
        }
        Export::send($format, $box, $title, [['head' => $head, 'rows' => $rows]]);
    }
}
