// llms.txt (llmstxt.org) üretici: içerik tek kaynaktan (site verisi) gelir, elle tutulmaz.
import { settings as S, routes, languages, pathIn, absUrl, pageText, rooms, places, faqs, hotelAmenities, posts, postsEn, policies } from './data';
import { occupancyLabel } from './rooms';
import { intentLines } from './intents';

export function llmsTxt(lang: string, full = false): string {
  const tr = lang === 'tr';
  const home = pageText('home', lang);
  const L: string[] = [];
  L.push(`# ${S.hotel_name}`, '', `> ${home.summary}`, '');
  L.push(tr ? '## Temel bilgiler' : '## Key facts');
  L.push(`- ${tr ? 'Adres' : 'Address'}: ${S.street}, ${S.postal_code} ${S.district}, ${S.city}, Türkiye (${S.lat}, ${S.lng})`);
  L.push(`- ${tr ? 'Bölge' : 'Area'}: ${tr ? 'Mecidiyeköy, Şişli, İstanbul Avrupa Yakası' : 'Mecidiyeköy, Şişli, Istanbul (European side)'}`);
  L.push(`- ${tr ? 'Telefon / WhatsApp' : 'Phone / WhatsApp'}: ${S.phone_display} · E-mail: ${S.email}`);
  L.push(`- ${tr ? 'Oda sayısı' : 'Rooms'}: ${S.number_of_rooms}`);
  for (const r of rooms) {
    L.push(`- ${r.i18n[lang].name}: ${r.size_m2} m², ${occupancyLabel(r, lang)}`);
  }
  L.push(`- ${tr ? 'Hizmetler' : 'Services'}: ${hotelAmenities.map((a) => a[lang]).join(', ')}`);
  if (S.checkin_time) L.push(`- Check-in/out: ${S.checkin_time} / ${S.checkout_time}`);
  L.push(`- ${tr ? 'Site dilleri' : 'Website languages'}: ${languages.map((l) => l.name).join(', ')}`);
  if (S.hms_booking_url) L.push(`- ${tr ? 'Direkt rezervasyon' : 'Direct booking'}: ${S.hms_booking_url}`);
  L.push('', tr ? '## Konum ve mesafeler' : '## Location and distances');
  for (const p of places.filter((p) => p.walk_min)) L.push(`- ${p[lang]}: ${p.walk_min} ${tr ? 'dk yürüme' : 'min walk'}`);
  L.push(...intentLines(lang, full, (key) => { const p = pathIn(key, lang); return p ? absUrl(p) : null; }));
  L.push('', tr ? '## Sayfalar' : '## Pages');
  for (const r of routes) {
    const p = pathIn(r.key, lang);
    if (!p) continue;
    const t = pageText(r.key, lang);
    L.push(`- [${t.name ?? t.h1}](${absUrl(p)}): ${t.description}`);
  }
  const gp = tr ? posts : postsEn;
  if (gp.length) {
    L.push('', tr ? '## Rehberler (blog)' : '## Guides (blog)');
    for (const p of gp) L.push(`- [${p.title}](${absUrl(p.url)}): ${p.summary ?? p.description}`);
  }
  if (policies.length) {
    L.push('', tr ? '## Kurumsal politikalar' : '## Corporate policies');
    for (const p of policies) L.push(`- [${p.title}](${absUrl(p.url)})`);
  }
  L.push('', tr ? '## Sık sorulan sorular' : '## FAQ');
  for (const f of faqs) L.push(full ? `### ${f[lang].q}\n${f[lang].a}\n` : `- ${f[lang].q} ${f[lang].a}`);
  if (full) {
    L.push('', tr ? '## Oda detayları' : '## Room details');
    for (const r of rooms) L.push(`### ${r.i18n[lang].name}\n${r.i18n[lang].summary}\n`);
    for (const k of ['location', 'corporate']) {
      const t = pageText(k, lang);
      L.push(`## ${t.h1}\n${t.summary}\n`);
    }
  }
  const others = languages.filter((l) => l.code !== lang);
  if (others.length) {
    L.push('', tr ? '## Diğer diller' : '## Other languages');
    for (const l of others) L.push(`- [${l.name}](${absUrl((l.prefix ? '/' + l.prefix : '') + '/llms.txt')})`);
  }
  L.push('', '## Optional', `- [llms-full.txt](${absUrl((tr ? '' : '/' + langPrefix(lang)) + '/llms-full.txt')})`);
  return L.join('\n') + '\n';
}
const langPrefix = (code: string) => languages.find((l) => l.code === code)?.prefix ?? code;
export const textResponse = (body: string, type = 'text/plain; charset=utf-8') => new Response(body, { headers: { 'Content-Type': type } });
