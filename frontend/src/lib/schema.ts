// JSON-LD @graph üretimi. Kural: işaretlenen her bilgi sayfada görünür olmalı;
// otelin kendi yorumları aggregateRating olarak işaretlenmez (Google "self-serving" kuralı).
import {
  settings as S, absUrl, pathFor, rooms, amenities, hotelAmenities, media, languages,
  breadcrumb, faqsFor, routeByKey, pageText, places, shows,
} from './data';
import { faqOf } from './content';

const HOTEL_ID = `${S.site_url}/#hotel`;
const ORG_ID = `${S.site_url}/#organization`;
const SITE_ID = `${S.site_url}/#website`;

const img = (id: string, lang: string) => {
  const m = media[id];
  return m && { '@type': 'ImageObject', contentUrl: absUrl(m.src), url: absUrl(m.src), width: m.width, height: m.height,
    name: (m.alt[lang] ?? m.alt.en).split(' – ')[0], caption: m.alt[lang] ?? m.alt.en, keywords: ['İstanbul', 'Şişli', 'Mecidiyeköy', 'Avrupa Yakası', S.hotel_name].join(', '),
    contentLocation: { '@type': 'Place', name: 'Mecidiyeköy, Şişli, İstanbul', geo: { '@type': 'GeoCoordinates', latitude: S.lat, longitude: S.lng } }, ...(m.credit ? { creditText: `${m.credit.author} / ${m.credit.license} / Wikimedia Commons`, copyrightNotice: `© ${m.credit.author}, ${m.credit.license}`, creator: { '@type': 'Person', name: m.credit.author }, acquireLicensePage: m.credit.source } : { creditText: S.hotel_name, copyrightNotice: `© ${S.hotel_name}`, creator: { '@id': ORG_ID } }) };
};
const feature = (name: string) => ({ '@type': 'LocationFeatureSpecification', name, value: true });

export function hotelNode(lang: string) {
  const featured = Object.entries(media).filter(([, m]) => m.featured || m.folder.startsWith('rooms/')).slice(0, 6).map(([id]) => img(id, lang));
  const node: any = {
    '@type': ['Hotel', 'LodgingBusiness'], '@id': HOTEL_ID,
    name: S.hotel_name, alternateName: S.alternate_names,
    description: pageText('home', lang)?.summary,
    url: absUrl(pathFor('home', lang)), telephone: S.phone, email: S.email,
    address: { '@type': 'PostalAddress', streetAddress: S.street, addressLocality: S.district, addressRegion: S.city, postalCode: S.postal_code, addressCountry: S.country },
    geo: { '@type': 'GeoCoordinates', latitude: S.lat, longitude: S.lng },
    hasMap: S.maps_link, image: featured, logo: absUrl('/favicon/icon-512.png'),
    numberOfRooms: S.number_of_rooms,
    amenityFeature: hotelAmenities.map((a) => feature(a.schema)),
    availableLanguage: languages.map((l) => l.name),
    containedInPlace: { '@type': 'Place', name: lang === 'tr' ? 'Mecidiyeköy, Şişli, İstanbul (Avrupa Yakası)' : 'Mecidiyeköy, Şişli, Istanbul (European side)' },
    areaServed: ['Mecidiyeköy', 'Şişli', 'İstanbul'].map((name) => ({ '@type': 'Place', name })),
    sameAs: [S.instagram].filter(Boolean),
    containsPlace: rooms.map((r) => ({ '@id': absUrl(pathFor(r.route, lang)) + '#room' })),
  };
  if (S.checkin_time) node.checkinTime = S.checkin_time;
  if (S.checkout_time) node.checkoutTime = S.checkout_time;
  if (S.price_range) node.priceRange = S.price_range;
  if (S.hms_booking_url) node.potentialAction = { '@type': 'ReserveAction', target: { '@type': 'EntryPoint', urlTemplate: S.hms_booking_url } };
  return node;
}

export function roomNode(roomId: string, lang: string) {
  const r = rooms.find((x) => x.id === roomId)!;
  const tx = r.i18n[lang];
  return {
    '@type': 'HotelRoom', '@id': absUrl(pathFor(r.route, lang)) + '#room', name: tx.name, description: tx.summary,
    ...(r.size_m2 ? { floorSize: { '@type': 'QuantitativeValue', value: r.size_m2, unitCode: 'MTK' } } : {}),
    url: absUrl(pathFor(r.route, lang)), inLanguage: lang,
    occupancy: { '@type': 'QuantitativeValue', minValue: r.occupancy_min, maxValue: r.occupancy_max },
    ...(r.occupancy_extra ? { additionalProperty: { '@type': 'PropertyValue', name: lang === 'tr' ? 'Talep üzerine ek kişi' : 'Extra guest on request', value: r.occupancy_extra } } : {}),
    ...(r.bed ? { bed: { '@type': 'BedDetails', typeOfBed: { single: 'Single', twin: 'Single', triple: 'Single', double: 'Double', king: 'King', double_or_twin: 'Double' }[r.bed as string] ?? r.bed, numberOfBeds: ({ twin: 2, triple: 3 } as Record<string, number>)[r.bed as string] ?? 1 } } : {}),
    amenityFeature: r.amenities.map((a: string) => feature(amenities[a].schema)),
    ...(r.images.length ? { image: r.images.map((id: string) => img(id, lang)).filter(Boolean) } : {}),
    containedInPlace: { '@id': HOTEL_ID },
  };
}

const baseNodes = (lang: string) => [
  { '@type': 'Organization', '@id': ORG_ID, name: S.hotel_name, url: S.site_url, logo: absUrl('/favicon/icon-512.png'),
    contactPoint: { '@type': 'ContactPoint', telephone: S.phone, email: S.email, contactType: 'reservations', availableLanguage: languages.map((l) => l.name) },
    sameAs: [S.instagram].filter(Boolean) },
  { '@type': 'WebSite', '@id': SITE_ID, url: S.site_url, name: S.hotel_name, inLanguage: languages.map((l) => l.hreflang), publisher: { '@id': ORG_ID } },
  hotelNode(lang),
];
const crumbNode = (url: string, crumbs: { name: string; url: string }[]) => ({
  '@type': 'BreadcrumbList', '@id': url + '#breadcrumb',
  itemListElement: crumbs.map((b, i) => ({ '@type': 'ListItem', position: i + 1, name: b.name, item: absUrl(b.url) })),
});

/** Blog yazısı: BlogPosting (yazar = otel organizasyonu; kişi adı uydurulmaz). */
export function postGraph(post: any, crumbs: { name: string; url: string }[], lang = 'tr') {
  const url = absUrl(post.url);
  return { '@context': 'https://schema.org', '@graph': [
    ...baseNodes(lang),
    { '@type': 'BlogPosting', '@id': url + '#article', mainEntityOfPage: url, url, headline: post.title, description: post.description,
      inLanguage: lang, datePublished: post.published, dateModified: post.modified, wordCount: post.words, keywords: post.keywords,
      abstract: post.summary, articleSection: post.cluster, isAccessibleForFree: true,
      image: post.cover ? img(post.cover, lang) : undefined, author: { '@id': ORG_ID }, publisher: { '@id': ORG_ID },
      about: { '@id': HOTEL_ID }, isPartOf: { '@id': SITE_ID }, breadcrumb: { '@id': url + '#breadcrumb' },
      speakable: { '@type': 'SpeakableSpecification', cssSelector: ['.post__head h1', '.post__summary'] } },
    crumbNode(url, crumbs),
    ...(faqOf(post.body).length >= 2 ? [{ '@type': 'FAQPage', '@id': url + '#faq', url, inLanguage: lang, isPartOf: { '@id': url + '#article' },
      mainEntity: faqOf(post.body).map((f) => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: f.a } })) }] : []),
  ] };
}

export function simplePageGraph(type: string, path: string, title: string, description: string, crumbs: { name: string; url: string }[], lang = 'tr', extra: object = {}) {
  const url = absUrl(path);
  return { '@context': 'https://schema.org', '@graph': [
    ...baseNodes(lang),
    { '@type': type, '@id': url + '#webpage', url, name: title, description, inLanguage: lang, isPartOf: { '@id': SITE_ID }, about: { '@id': HOTEL_ID }, breadcrumb: { '@id': url + '#breadcrumb' }, ...extra },
    crumbNode(url, crumbs),
  ] };
}

export function graphFor(key: string, lang: string) {
  const r = routeByKey(key);
  const url = absUrl(pathFor(key, lang));
  const tx = pageText(key, lang);
  const g: any[] = [
    { '@type': 'Organization', '@id': ORG_ID, name: S.hotel_name, url: S.site_url, logo: absUrl('/favicon/icon-512.png'),
      contactPoint: { '@type': 'ContactPoint', telephone: S.phone, email: S.email, contactType: 'reservations', availableLanguage: languages.map((l) => l.name) },
      sameAs: [S.instagram].filter(Boolean) },
    { '@type': 'WebSite', '@id': SITE_ID, url: S.site_url, name: S.hotel_name, inLanguage: languages.map((l) => l.hreflang), publisher: { '@id': ORG_ID } },
    hotelNode(lang),
    { '@type': r.template === 'contact' ? 'ContactPage' : 'WebPage', '@id': url + '#webpage', url, name: tx.title, description: tx.description,
      inLanguage: lang, isPartOf: { '@id': SITE_ID }, about: { '@id': HOTEL_ID }, breadcrumb: { '@id': url + '#breadcrumb' } },
    { '@type': 'BreadcrumbList', '@id': url + '#breadcrumb', itemListElement: breadcrumb(key, lang).map((b, i) => ({ '@type': 'ListItem', position: i + 1, name: b.name, item: absUrl(b.url) })) },
  ];
  if (r.template === 'room') g.push(roomNode(r.room!, lang));
  if (r.template === 'location' && shows('location.walk')) {
    const near = places.filter((p) => p.walk_min).sort((a, b) => a.walk_min - b.walk_min);
    g.push({ '@type': 'ItemList', '@id': url + '#nearby', name: lang === 'tr' ? 'Otele yürüme mesafesindeki noktalar' : 'Places within walking distance of the hotel',
      itemListElement: near.map((p, i) => ({ '@type': 'ListItem', position: i + 1,
        item: { '@type': p.type, name: p[lang], description: lang === 'tr' ? `Otelden yaklaşık ${p.walk_min} dakika yürüme` : `About ${p.walk_min} minutes on foot from the hotel` } })) });
  }
  const fq = faqsFor(key);
  if (fq.length) g.push({ '@type': 'FAQPage', '@id': url + '#faq', url, inLanguage: lang, isPartOf: { '@id': url + '#webpage' }, mainEntity: fq.map((f) => ({ '@type': 'Question', name: f[lang].q, acceptedAnswer: { '@type': 'Answer', text: f[lang].a } })) });
  return { '@context': 'https://schema.org', '@graph': g };
}
