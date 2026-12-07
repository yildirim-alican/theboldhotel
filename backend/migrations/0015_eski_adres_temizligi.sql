-- 0015 · Eski siteden kalan yönlendirmeler temizlenir. Blog birleştirme kuralları yayındaki yazıları başka sayfaya atıyordu.
-- Panelden elle eklenen kurallar ve adı değişen sayfaların kuralları korunur.
DELETE FROM tbh_redirects WHERE note LIKE 'Blog birleştirme%' OR note LIKE 'Anasayfa/oda sayfası ile çakışan%' OR note LIKE 'Eski görsel%' OR note LIKE 'WordPress kaldırıldı%'
  OR note LIKE 'Yoast sitemap%' OR note LIKE 'Bot-check%' OR note LIKE 'Eski WP kısa linki%' OR note LIKE '%crawl 2026%' OR note IN ('Yazar arşivi', 'Kategori arşivi', 'Blog sayfalama', 'Room renamed', 'Kaldırılan oda', 'Kurumsal sayfasında birleşti (tek form)', 'Merged into the Corporate page (single form)');
-- Bot taramaları 404 listesini dolduruyordu
DELETE FROM tbh_not_found_log WHERE path REGEXP '(^/(wp-|cgi-bin|vendor|phpmyadmin|[.])|xmlrpc|[.](php|env|sql|bak|zip|aspx?)$)';
