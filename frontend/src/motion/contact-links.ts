// WhatsApp ve e-posta bağlantıları tıklanınca hazır mesajla açılır: siteden gelindiği, sayfanın konusu ve sayfa adresi yazılır.
// JS yoksa bağlantılar sunucudan gelen hâliyle çalışır.
const TR = {
  hello: 'Merhaba, web sitenizden ulaşıyorum.', ask: '{t} hakkında bilgi almak istiyorum.', subject: 'Web sitesinden bilgi talebi: {t}', post: '“{t}” yazısı',
  home: 'Konaklama ve rezervasyon', rooms: 'Odalar ve fiyatlar', corporate: 'Kurumsal konaklama', location: 'Otelin konumu ve ulaşım', gallery: 'Odalar ve ortak alanlar',
  blog: 'İstanbul rehberi ve konaklama', fallback: 'The Bold Hotel Şişli',
};
const EN: typeof TR = {
  hello: 'Hello, I am contacting you from your website.', ask: 'I would like some information about: {t}.', subject: 'Website enquiry: {t}', post: 'the article “{t}”',
  home: 'Accommodation and booking', rooms: 'Rooms and rates', corporate: 'Corporate stays', location: 'Hotel location and directions', gallery: 'Rooms and common areas',
  blog: 'Istanbul guide and accommodation', fallback: 'The Bold Hotel Şişli',
};

function topic(T: typeof TR): string {
  const route = document.body.dataset.route ?? '';
  const h1 = document.querySelector('main h1')?.textContent?.replace(/\s+/g, ' ').trim() ?? '';
  if (document.querySelector('main .post__cover, main .prose .post-fig') || (route === 'blog' && h1 && document.querySelector('main article .prose'))) return T.post.replace('{t}', h1);
  if (route === 'corporate') {
    // Kurumsal formda konu seçiliyse mesaj onu taşır
    const picked = document.querySelector<HTMLInputElement>('[data-lead-form] input[name="subtype"]:checked')?.parentElement?.textContent?.trim();
    return picked || T.corporate;
  }
  if (route.startsWith('room-')) return h1 || T.rooms;
  if (route === 'home' || route === 'rooms' || route === 'location' || route === 'gallery' || route === 'blog') return T[route];
  if (route === 'contact') return T.fallback;
  return h1 || T.fallback;
}

function prepare(e: Event) {
  const a = (e.target as HTMLElement).closest?.<HTMLAnchorElement>('a[href^="https://wa.me/"], a[href^="mailto:"]');
  if (!a || a.dataset.loc === 'booking_request') return;   // hazır rezervasyon mesajı değiştirilmez
  const T = document.documentElement.lang.startsWith('tr') ? TR : EN;
  const t = topic(T);
  // Sayfanın gerçek adresi: önizleme ya da deneme alan adında açılsa bile mesajda otelin sitesi yazar
  const page = document.querySelector<HTMLLinkElement>('link[rel="canonical"]')?.href || location.origin + location.pathname;
  const url = new URL(a.href);
  // Rezervasyon panelindeki tarih ve oda bilgisi korunur
  if (a.dataset.loc === 'booking_flow') a.dataset.detail ??= url.searchParams.get('text') ?? '';
  const detail = a.dataset.loc === 'booking_flow' ? a.dataset.detail : '';
  const body = [T.hello, T.ask.replace('{t}', t), detail, page].filter(Boolean).join('\n');
  a.href = url.protocol === 'mailto:'
    ? `mailto:${url.pathname}?subject=${encodeURIComponent(T.subject.replace('{t}', t))}&body=${encodeURIComponent(body)}`
    : `${url.origin}${url.pathname}?text=${encodeURIComponent(body)}`;
}

export function initContactLinks() {
  // pointerdown orta tık ve "yeni sekmede aç" için, click klavye için
  for (const type of ['pointerdown', 'click']) document.addEventListener(type, prepare, true);
}
