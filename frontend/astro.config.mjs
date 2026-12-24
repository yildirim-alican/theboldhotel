import { defineConfig } from 'astro/config';
import preact from '@astrojs/preact';

// Geliştirme sunucusunda panel ve API, yereldeki PHP uygulamasına aktarılır (npm run yerel)
const panel = `http://localhost:${process.env.WEB_PORT || 8790}`;

export default defineConfig({
  site: 'https://www.theboldhotel.com',
  // Geliştirmede eğik çizgi zorlanmaz: yoksa panel adresleri aktarılmadan 404 olur. Derleme her zaman 'always'.
  trailingSlash: process.argv.includes('dev') ? 'ignore' : 'always',
  // Kök adres Türkçe siteye gider; sunucuda bunu .htaccess 301 ile yapar, buradaki sayfa yalnızca yedektir
  redirects: { '/': '/tr/' },
  build: { format: 'directory', inlineStylesheets: 'auto' },
  compressHTML: true,
  integrations: [preact()],
  vite: { server: { proxy: { '^/(admin|yonetim|api|_app)(/|[?]|$)': panel } } },
  prefetch: { prefetchAll: true, defaultStrategy: 'hover' },
});
