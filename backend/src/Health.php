<?php
declare(strict_types=1);
namespace TBH;

/** Site sağlığı: içerik, ziyaretçi, talep ve sistem kontrolleri. Sonuçlar sade dille yazılır. */
final class Health
{
    private const SUPPORT = 'Teknik destek ekibine iletin.';

    /** @return list<array{group:string,level:string,title:string,detail:string,link:?string,action:?string}> */
    public static function checks(): array
    {
        static $out = null;
        if ($out !== null) return $out;
        $out = [];
        $add = function (string $group, string $level, string $title, string $detail, ?string $link = null, ?string $action = null) use (&$out) {
            $out[] = compact('group', 'level', 'title', 'detail', 'link', 'action');
        };
        $n = fn(string $sql) => (int)q($sql)->fetchColumn();

        $issues = AdminContent::metaIssues();
        $count = fn(string $type) => count(array_filter($issues, fn($i) => $i['type'] === $type));
        $c = $count('length');
        $add('İçerik', $c ? 'warn' : 'ok', 'Arama sonucu başlıkları ve açıklamaları', $c ? "$c alan önerilen uzunluğun dışında." : 'Tüm sayfalarda uygun uzunlukta.', '/admin/sayfalar', 'Sayfaları aç');
        $c = $count('translation');
        $add('İçerik', $c ? 'warn' : 'ok', 'Çeviriler', $c ? "$c sayfa çevirisi eksik." : 'Açık dillerin tamamında sayfalar hazır.', '/admin/sayfalar', 'Sayfaları aç');
        $c = $count('alt');
        $add('İçerik', $c ? 'warn' : 'ok', 'Görsel açıklamaları', $c ? "$c görselde açıklama eksik." : 'Tüm görsellerin açıklaması var.', '/admin/medya', 'Görselleri aç');
        $c = $n("SELECT COUNT(*) FROM tbh_posts WHERE kind = 'campaign' AND status = 'published' AND valid_to < CURDATE()");
        $add('İçerik', $c ? 'warn' : 'ok', 'Süresi dolan kampanyalar', $c ? "$c kampanyanın tarihi geçti ama hâlâ yayında." : 'Yayındaki kampanyaların tarihi güncel.', '/admin/blog', 'Blogu aç');
        $last = (string)q("SELECT MAX(published_at) FROM tbh_posts WHERE status = 'published'")->fetchColumn();
        $old = $last === '' || strtotime($last) < strtotime('-45 days');
        $add('İçerik', $old ? 'warn' : 'ok', 'Blog güncelliği', $last !== '' ? 'Son yazı: ' . Labels::when(substr($last, 0, 10)) . ($old ? '. Yeni bir yazı zamanı.' : '.') : 'Henüz yayınlanmış yazı yok.', '/admin/blog?id=0', 'Yazı ekle');

        // Veri bağlantıları: kayıtlar arasındaki kopukluklar siteye boşluk veya yanlış bağlantı olarak yansır.
        foreach ([
            ['Yazı kapak görselleri', "SELECT COUNT(*) FROM tbh_posts p LEFT JOIN tbh_media m ON m.id = p.cover WHERE p.status = 'published' AND m.id IS NULL", '%d yayındaki yazının kapak görseli yok.', '/admin/blog'],
            ['Yazı dil sürümleri', "SELECT COUNT(*) FROM tbh_posts p JOIN tbh_posts t ON t.id = p.translation_of WHERE p.status = 'published' AND t.status <> 'published'", '%d çeviri yayında ama Türkçe aslı yayında değil.', '/admin/blog'],
            ['Oda fotoğrafları', 'SELECT COUNT(*) FROM tbh_rooms r WHERE NOT EXISTS (SELECT 1 FROM tbh_room_media m WHERE m.room_id = r.id)', '%d odanın fotoğrafı yok.', '/admin/odalar'],
            ['Sık sorulanların yeri', 'SELECT COUNT(*) FROM tbh_faqs f WHERE NOT EXISTS (SELECT 1 FROM tbh_faq_pages p WHERE p.faq_id = f.id)', '%d soru hiçbir sayfada görünmüyor.', '/admin/sss'],
            ['Hedef soruların sayfaları', 'SELECT COUNT(*) FROM tbh_keywords k WHERE NOT EXISTS (SELECT 1 FROM tbh_routes r WHERE r.route_key = k.target_route)', '%d hedef soru olmayan bir sayfayı gösteriyor.', '/admin/ai-gorunurluk'],
        ] as [$title, $sql, $text, $link]) {
            $c = $n($sql);
            $add('Veri bağlantıları', $c ? 'warn' : 'ok', $title, $c ? sprintf($text, $c) : 'Bağlantılar tutarlı.', $link, 'Aç');
        }

        foreach (['talepler' => ["= 'booking_request'", 'Bekleyen rezervasyonlar', 'talep'], 'mesajlar' => ["<> 'booking_request' AND read_at IS NULL", 'Okunmamış mesajlar', 'mesaj']] as $box => [$type, $label, $noun]) {
            if ($box === 'talepler' && !booking_api()) continue;
            $pending = $box === 'talepler' ? "status = 'new' AND" : '';
            $c = $n("SELECT COUNT(*) FROM tbh_leads WHERE $pending type $type AND created_at < NOW() - INTERVAL 24 HOUR");
            $add('Misafir talepleri', $c ? 'bad' : 'ok', $label, $c ? "$c $noun 24 saatten uzun süredir bekliyor." : "Bekleyen eski $noun yok.", "/admin/$box", 'Aç');
        }

        $missing = Mailer::missing(); $last = Mailer::lastResult();
        $add('Sistem', $missing || ($last && !$last['ok']) ? 'bad' : 'ok', 'Form bildirim e-postası', $missing
            ?? ($last && !$last['ok'] ? 'Son gönderim başarısız (' . date('d.m.Y H:i', (int)$last['at']) . '): ' . $last['error'] : 'Gönderim ayarlı. Alıcı: ' . env('LEAD_NOTIFY_TO') . ($last ? '. Son gönderim: ' . date('d.m.Y H:i', (int)$last['at']) : '')),
            '/admin/entegrasyonlar', 'Deneme gönder');
        $files = glob(backup_dir() . '/db-*.sql.gz') ?: [];
        $newest = $files ? max(array_map('filemtime', $files)) : 0;
        $fresh = $newest > time() - 2 * 86400;
        $add('Sistem', $fresh ? 'ok' : 'bad', 'Veri yedeği', $fresh ? 'Son yedek: ' . date('d.m.Y H:i', $newest) : ($newest ? 'Son yedek ' . date('d.m.Y', $newest) . ' tarihli. ' : 'Yedek bulunamadı. ') . self::SUPPORT);
        $https = str_starts_with((string)env('SITE_URL', ''), 'https://');
        $add('Sistem', $https ? 'ok' : 'warn', 'Güvenli bağlantı (HTTPS)', $https ? 'Site güvenli bağlantıyla çalışıyor.' : 'Bu kurulum güvenli bağlantı kullanmıyor.');
        $c = $n('SELECT COUNT(*) FROM tbh_users WHERE active = 1 AND totp_secret IS NULL');
        $add('Sistem', $c ? 'warn' : 'ok', 'İki adımlı doğrulama', $c ? "$c kullanıcı henüz iki adımlı doğrulama kurmadı." : 'Tüm kullanıcılarda açık.', '/admin/kullanicilar', 'Kullanıcılar');
        $gsc = (string)q('SELECT MAX(`date`) FROM tbh_gsc_metrics')->fetchColumn();
        $add('Sistem', $gsc !== '' && strtotime($gsc) > strtotime('-7 days') ? 'ok' : 'warn', 'Google arama verisi', $gsc !== '' ? 'Son veri: ' . Labels::when($gsc) : 'Henüz veri gelmiyor. ' . self::SUPPORT);
        $free = @disk_free_space(TBH_ROOT); $total = @disk_total_space(TBH_ROOT);
        if ($free && $total) {
            $pct = (int)round($free / $total * 100);
            $add('Sistem', $pct < 5 ? 'bad' : ($pct < 15 ? 'warn' : 'ok'), 'Sunucu disk alanı', "Boş alan: %$pct");
        }
        // cPanel Cron Jobs: betikler her başarılı çalışmada storage/cron/<iş>.last dosyasını günceller
        $beat = fn(string $job) => @filemtime(storage_path('cron') . "/$job.last") ?: 0;
        $d = $beat('daily');
        $add('Sistem', $d > time() - 2 * 86400 ? 'ok' : 'bad', 'Günlük cron (yedek ve temizlik)', $d ? 'Son çalışma: ' . date('d.m.Y H:i', $d) : 'Henüz çalışmadı. cPanel > Cron Jobs satırını ekleyin. ' . self::SUPPORT);
        if (booking_api() && (env('HMS_API_BASE') || (int)q('SELECT COUNT(*) FROM tbh_leads WHERE hms_state = \'queued\'')->fetchColumn())) {
            $c = $beat('channels');
            $add('Sistem', $c > time() - 3600 ? 'ok' : 'warn', 'Kanal cron’u (HMS iletimi)', $c ? 'Son çalışma: ' . date('d.m.Y H:i', $c) : 'Henüz çalışmadı. cPanel > Cron Jobs satırını ekleyin.');
        }
        $add('Sistem', PHP_VERSION_ID >= 80200 ? 'ok' : 'bad', 'PHP sürümü', 'Sunucuda PHP ' . PHP_VERSION . (PHP_VERSION_ID >= 80200 ? '.' : '. 8.2 ya da üzeri gerekir (cPanel > MultiPHP Manager).'));
        // Site henüz yayında değilken sunucuya ait maddeler sorun sayılmaz.
        if (is_dev()) {
            foreach ($out as &$c) if (($c['group'] === 'Sistem' || $c['title'] === 'Son yayın') && $c['level'] !== 'ok') {
                $c['level'] = 'later';
                $c['detail'] = trim(str_replace(self::SUPPORT, '', $c['detail'])) . ' Yayına alırken tamamlanacak.';
            }
            unset($c);
        }
        return $out;
    }

    /** 0–100: sorunsuz 1, uyarı 0.5, sorun 0 puan. */
    public static function score(array $checks): int
    {
        $checks = array_filter($checks, fn($c) => $c['level'] !== 'later');
        $pts = array_sum(array_map(fn($c) => ['ok' => 1, 'warn' => 0.5, 'bad' => 0][$c['level']], $checks));
        return $checks ? (int)round($pts / count($checks) * 100) : 100;
    }

    /** Yayındaki siteyi anlık ölçer (yalnızca ayarlı site adresi). */
    public static function probe(): array
    {
        $base = rtrim((string)env('SITE_URL', ''), '/');
        if ($base === '') return [];
        $out = [];
        foreach (['Ana sayfa' => '/tr/', 'İngilizce ana sayfa' => '/en/', 'Odalar' => '/tr/odalar/', 'İletişim' => '/tr/iletisim/', 'Site haritası' => '/sitemap-index.xml', 'Arama motoru yönergesi' => '/robots.txt'] as $name => $path) {
            $ch = curl_init($base . $path);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4]);
            curl_exec($ch);
            $out[] = ['name' => $name, 'ok' => curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200, 'ms' => (int)round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000)];
        }
        return $out;
    }
}
