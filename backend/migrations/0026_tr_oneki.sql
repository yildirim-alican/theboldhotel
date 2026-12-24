-- Türkçe site de önekli: /tr/ ve /en/. Kök adres /tr/ sayfasına, öneksiz eski Türkçe adresler /tr/ altındaki karşılığına gider (.htaccess).
UPDATE tbh_languages SET prefix = 'tr' WHERE code = 'tr';

-- Türkçe yazılardaki site içi bağlantılar (görsel ve İngilizce sayfa bağlantıları hariç)
UPDATE tbh_posts SET body = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(body, 'href="/', 'href="/tr/'), 'href="/tr/tr/', 'href="/tr/'), 'href="/tr/en/', 'href="/en/'), 'href="/tr/media/', 'href="/media/'), 'href="/tr//', 'href="//')
WHERE lang = 'tr' AND body LIKE '%href="/%';

-- Yönlendirme hedefleri
UPDATE tbh_redirects SET target = CONCAT('/tr', target)
WHERE target LIKE '/%' AND target NOT LIKE '//%' AND target NOT LIKE '/tr/%' AND target NOT LIKE '/en/%' AND target NOT LIKE '/media/%';

-- Metroya yürüme süresi 4 dakikadır (0024); eski süreyi yazan metinler
UPDATE tbh_page_translations SET h1 = REPLACE(REPLACE(h1, 'metroya yedi dakika', 'metroya dört dakika'), 'In Mecidiyeköy, seven minutes from', 'In Mecidiyeköy, four minutes from') WHERE route_key = 'location';
UPDATE tbh_posts SET body = REPLACE(body, 'by metro, it is about 7 minutes on', 'by metro, it is about 4 minutes on') WHERE lang = 'en' AND slug = 'one-night-alone-daily-hotel-in-sisli';

-- İngilizce yazılarda "Jacuzzi Suit" → "Jacuzzi Suite" (önce tekilleştirilir ki doğru yazılanlar bozulmasın)
UPDATE tbh_posts SET
  title = REPLACE(REPLACE(REPLACE(REPLACE(title, 'acuzzi Suite', 'acuzzi Suit'), 'acuzzi suite', 'acuzzi suit'), 'acuzzi Suit', 'acuzzi Suite'), 'acuzzi suit', 'acuzzi suite'),
  seo_title = REPLACE(REPLACE(REPLACE(REPLACE(seo_title, 'acuzzi Suite', 'acuzzi Suit'), 'acuzzi suite', 'acuzzi suit'), 'acuzzi Suit', 'acuzzi Suite'), 'acuzzi suit', 'acuzzi suite'),
  description = REPLACE(REPLACE(REPLACE(REPLACE(description, 'acuzzi Suite', 'acuzzi Suit'), 'acuzzi suite', 'acuzzi suit'), 'acuzzi Suit', 'acuzzi Suite'), 'acuzzi suit', 'acuzzi suite'),
  summary = REPLACE(REPLACE(REPLACE(REPLACE(summary, 'acuzzi Suite', 'acuzzi Suit'), 'acuzzi suite', 'acuzzi suit'), 'acuzzi Suit', 'acuzzi Suite'), 'acuzzi suit', 'acuzzi suite'),
  body = REPLACE(REPLACE(REPLACE(REPLACE(body, 'acuzzi Suite', 'acuzzi Suit'), 'acuzzi suite', 'acuzzi suit'), 'acuzzi Suit', 'acuzzi Suite'), 'acuzzi suit', 'acuzzi suite')
WHERE lang = 'en';
UPDATE tbh_posts SET body = REPLACE(body, 'acuzzi suiteable', 'acuzzi suitable') WHERE lang = 'en';
