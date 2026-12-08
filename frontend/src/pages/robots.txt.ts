// robots.txt: arama ve AI botlarına açık; yönetim ve API kapalı.
// Üretimde PHP paneli DB'deki kurallarla /robots.txt'yi dinamik servis edebilir (bkz. backend).
import { settings as S } from '../lib/data';
import { textResponse } from '../lib/llms';
const bots = ['Googlebot', 'Bingbot', 'YandexBot', 'Baiduspider', 'Yeti', 'Applebot', 'DuckDuckBot',
  'OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'PerplexityBot', 'Perplexity-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User',
  'Google-Extended', 'Applebot-Extended', 'Amazonbot', 'Meta-ExternalAgent', 'Meta-ExternalFetcher', 'MistralAI-User', 'DuckAssistBot', 'Google-CloudVertexBot', 'cohere-ai', 'YouBot', 'PetalBot'];
const disallow = ['/admin/', '/yonetim/', '/api/', '/brand/', '/styleguide/'];
const block = (ua: string) => [`User-agent: ${ua}`, ...disallow.map((d) => `Disallow: ${d}`), 'Allow: /', ''];
export const GET = () => textResponse([...block('*'), ...bots.flatMap(block), `Sitemap: ${S.site_url}/sitemap-index.xml`, ''].join('\n'));
