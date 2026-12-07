<?php
declare(strict_types=1);
namespace TBH;

/** Genel bakış, site sağlığı raporu ve işlem geçmişi. */
final class AdminOverview
{
    public static function dashboard(bool $post): never
    {
        $u = Auth::require('dashboard');
        // Yeni sürüm yüklendiğinde bekleyen veritabanı adımları; menü sorguları çalışmadan önce sorulur
        if ($pending = Migrator::pending()) {
            $admin = $u['role'] === 'admin';
            if ($post && $admin) { $done = Migrator::run(); audit('migrate', 'schema', null, null, $done); flash(count($done) . ' veritabanı güncellemesi uygulandı.'); redirect('/admin/'); }
            render('migrate', ['title' => 'Veritabanı güncellemesi', 'bare' => true, 'pending' => $pending, 'admin' => $admin]);
        }
        $stats = [
            'leads_new' => q("SELECT COUNT(*) FROM tbh_leads WHERE status = 'new' AND type = 'booking_request'")->fetchColumn(),
            'msg_new' => q("SELECT COUNT(*) FROM tbh_leads WHERE read_at IS NULL AND type <> 'booking_request'")->fetchColumn(),
            'arrivals' => q("SELECT COUNT(*) FROM tbh_leads WHERE type = 'booking_request' AND status = 'won' AND checkin BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY")->fetchColumn(),
            'clicks' => q('SELECT COALESCE(SUM(clicks),0) FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY')->fetchColumn(),
            'impr' => q('SELECT COALESCE(SUM(impressions),0) FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY')->fetchColumn(),
        ];
        $perDay = array_column(q('SELECT DATE(created_at) d, COUNT(*) c FROM tbh_leads WHERE created_at > CURDATE() - INTERVAL 14 DAY GROUP BY d')->fetchAll(), 'c', 'd');
        $days = [];
        for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $days[$d] = (int)($perDay[$d] ?? 0); }
        $period = array_key_exists($_GET['donem'] ?? '', Analytics::PERIODS) ? $_GET['donem'] : 'gun';
        $visits = Analytics::report($period, isset($_GET['yenile']));
        if (isset($_GET['indir']) && $visits['data']) self::visitorsExport((string)$_GET['indir'], $period, $visits['data']);
        $setup = Analytics::setup();
        $ideas = self::ideas();
        $checks = Health::checks();
        $score = Health::score($checks);
        $activity = q('SELECT a.action, a.entity, a.created_at, u.name FROM tbh_audit_log a LEFT JOIN tbh_users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 6')->fetchAll();
        $topQueries = q('SELECT query, SUM(clicks) c, SUM(impressions) i, ROUND(AVG(position),1) p FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY AND query <> "" GROUP BY query ORDER BY c DESC, i DESC LIMIT 10')->fetchAll();
        $recent = Auth::can('leads') ? q("SELECT * FROM tbh_leads WHERE type = 'booking_request' ORDER BY id DESC LIMIT 5")->fetchAll() : [];
        $probe = isset($_GET['olc']) ? Health::probe() : null;
        render('dashboard', compact('u', 'stats', 'days', 'checks', 'score', 'activity', 'topQueries', 'period', 'visits', 'setup', 'ideas', 'recent', 'probe') + ['title' => 'Genel bakış']);
    }

    private static function visitorsExport(string $format, string $period, array $d): never
    {
        $sections = [['head' => ['Dönem', 'Ziyaretçi', 'Görüntüleme'], 'rows' => array_map(fn($p) => [$p['label'], $p['users'], $p['views']], $d['series'])]];
        foreach (['pages' => ['Sayfa', 'Görüntüleme', 'Ziyaretçi'], 'countries' => ['Ülke', 'Ziyaretçi'], 'cities' => ['Şehir', 'Ziyaretçi'], 'sources' => ['Kaynak', 'Ziyaret'], 'devices' => ['Cihaz', 'Ziyaretçi']] as $key => $head) {
            $sections[] = ['head' => $head, 'rows' => $d[$key]];
        }
        Export::send($format, "ziyaretciler-$period", 'Ziyaretçiler · ' . Analytics::PERIODS[$period][1], $sections);
    }

    /** İçerikten çıkan somut iyileştirme önerileri. @return list<array{0:string,1:string,2:string,3:string}> */
    private static function ideas(): array
    {
        $n = fn(string $sql) => (int)q($sql)->fetchColumn();
        $out = [];
        if (Auth::can('posts')) {
            if ($c = $n("SELECT COUNT(*) FROM tbh_posts WHERE status = 'draft'")) $out[] = ["$c taslak yazı bekliyor", 'Tamamlayıp yayınlayın veya silin.', '/admin/blog', 'Blogu aç'];
            if ($c = $n("SELECT COUNT(*) FROM tbh_posts p WHERE p.lang = 'tr' AND p.status = 'published' AND NOT EXISTS (SELECT 1 FROM tbh_posts t WHERE t.translation_of = p.id)")) $out[] = ["$c yazının İngilizcesi yok", 'Yabancı misafirler bu yazıları bulamaz.', '/admin/blog', 'Blogu aç'];
            $soon = q("SELECT id, title, valid_to FROM tbh_posts WHERE kind = 'campaign' AND status = 'published' AND valid_to BETWEEN CURDATE() AND CURDATE() + INTERVAL 14 DAY ORDER BY valid_to LIMIT 1")->fetch();
            if ($soon) $out[] = ['Kampanya bitmek üzere', $soon['title'] . ' · son gün ' . Labels::when($soon['valid_to']), '/admin/blog?id=' . (int)$soon['id'], 'Düzenle'];
        }
        if (Auth::can('rooms') && ($c = $n('SELECT COUNT(*) FROM (SELECT r.id FROM tbh_rooms r LEFT JOIN tbh_room_media m ON m.room_id = r.id GROUP BY r.id HAVING COUNT(m.media_id) < 4) x'))) $out[] = ["$c odada dörtten az fotoğraf var", 'Banyo ve genel görünüm fotoğrafı eklemek kararı kolaylaştırır.', '/admin/odalar', 'Odaları aç'];
        $weak = q('SELECT query, SUM(impressions) i FROM tbh_gsc_metrics WHERE `date` > CURDATE() - INTERVAL 28 DAY AND query <> "" GROUP BY query HAVING i >= 50 AND SUM(clicks) / i < 0.01 ORDER BY i DESC LIMIT 1')->fetch();
        if ($weak) $out[] = ['Görünüp tıklanmayan arama', '“' . $weak['query'] . '” için ' . (int)$weak['i'] . ' gösterim, tıklama çok az. İlgili sayfanın arama başlığını güçlendirin.', '/admin/sayfalar', 'Sayfaları aç'];
        return $out;
    }

    public static function health(): never
    {
        Auth::require('dashboard');
        if (isset($_GET['indir'])) {
            $checks = Health::checks();
            $levels = ['ok' => 'İyi', 'warn' => 'Dikkat', 'bad' => 'Sorun', 'later' => 'Sonra'];
            Export::send((string)$_GET['indir'], 'site-sagligi', 'Site sağlığı raporu', [['head' => ['Bölüm', 'Durum', 'Kontrol', 'Açıklama'], 'rows' => array_map(fn($c) => [$c['group'], $levels[$c['level']], $c['title'], $c['detail']], $checks)]]);
        }
        // Rapor genel bakışın içindedir; eski adres oraya götürür
        redirect('/admin/#saglik');
    }

    public static function auditLog(): never
    {
        Auth::require('settings');
        render('audit', ['title' => 'İşlem geçmişi', 'list' => q('SELECT a.*, u.email FROM tbh_audit_log a LEFT JOIN tbh_users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 300')->fetchAll()]);
    }
}
