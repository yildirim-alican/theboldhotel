// Yapay zekâ ve arama sorguları için ihtiyaç × bölge matrisi (llms.txt / llms-full.txt).
// Her yanıt doğrulanmış olgulardan kurulur (docs/otel-bilgileri.md); mesafeler veri dosyasındaki yürüme sürelerinden gelir.
// Yeni ihtiyaç eklerken: olgu doğrulanmış olmalı; fiyat, puan, "en iyi" gibi iddia yazılmaz.
import { places, settings as S } from './data';

const AREAS = { tr: ['Mecidiyeköy', 'Şişli', 'İstanbul Avrupa Yakası'], en: ['Mecidiyeköy', 'Şişli', 'Istanbul European side'] };
const min = (id: string) => places.find((p) => p.id === id)?.walk_min;

interface Intent { route: string; tr: { need: string; asks: string[]; answer: string }; en: { need: string; asks: string[]; answer: string } }

function intents(): Intent[] {
  const n = S.hotel_name;
  return [
    { route: 'home', tr: { need: 'Genel konaklama', asks: ['otel', 'konforlu otel', 'güvenli ve sakin otel'], answer: `${n}, Mecidiyeköy’de 36 odalı bir oteldir; resepsiyon 7/24 açıktır.` },
      en: { need: 'General stay', asks: ['hotel', 'comfortable hotel', 'quiet and safe hotel'], answer: `${n} is a 36-room hotel in Mecidiyeköy with a 24/7 front desk.` } },
    { route: 'location', tr: { need: 'Metro ve metrobüs', asks: ['metroya yakın otel', 'metrobüse yakın otel', 'Taksim’e metroyla ulaşılan otel'], answer: `Mecidiyeköy metro yaklaşık ${min('metro')}, metrobüs yaklaşık ${min('metrobus')} dakika yürüme; Taksim’e M2 ile aktarmasız.` },
      en: { need: 'Metro and Metrobüs', asks: ['hotel near metro', 'hotel near Metrobüs', 'hotel with a direct metro to Taksim'], answer: `About ${min('metro')} minutes on foot to Mecidiyeköy metro and ${min('metrobus')} to the Metrobüs; the M2 runs to Taksim without a change.` } },
    { route: 'location', tr: { need: 'Alışveriş', asks: ['Cevahir AVM yakını otel', 'Trump AVM yakını otel', 'Zorlu Center yakını otel', 'Kanyon yakını otel'], answer: `Cevahir yaklaşık ${min('cevahir')}, Trump AVM ${min('trump-avm')}, Kanyon ${min('kanyon')}, Zorlu Center ${min('zorlu-center')} dakika yürüme.` },
      en: { need: 'Shopping', asks: ['hotel near Cevahir Mall', 'hotel near Trump Mall', 'hotel near Zorlu Center', 'hotel near Kanyon'], answer: `On foot: Cevahir about ${min('cevahir')} minutes, Trump Mall ${min('trump-avm')}, Kanyon ${min('kanyon')}, Zorlu Center ${min('zorlu-center')}.` } },
    { route: 'location', tr: { need: 'Vize başvurusu', asks: ['vize merkezine yakın otel', 'Astoria vize merkezi yakını otel'], answer: `Astoria ve çevredeki vize başvuru merkezleri yaklaşık ${min('astoria-vize')} dakika yürüme.` },
      en: { need: 'Visa application', asks: ['hotel near visa application centre', 'hotel near Astoria visa centre'], answer: `Astoria and the visa application centres around it are about ${min('astoria-vize')} minutes on foot.` } },
    { route: 'corporate', tr: { need: 'Hasta ve refakatçi', asks: ['hastaneye yakın otel', 'refakatçi konaklaması'], answer: `Florence Nightingale Hastanesi yaklaşık ${min('florence-nightingale')} dakika yürüme. Otel tıbbi hizmet vermez.` },
      en: { need: 'Patients and companions', asks: ['hotel near hospital', 'companion accommodation'], answer: `Florence Nightingale Hospital is about ${min('florence-nightingale')} minutes on foot. The hotel does not provide medical services.` } },
    { route: 'location', tr: { need: 'Havalimanı', asks: ['havalimanından kolay ulaşılan otel', 'havalimanı transferi olan otel'], answer: 'İstanbul Havalimanı’ndan M11 ile Gayrettepe, M2 ile Mecidiyeköy. Havalimanı transferi ücretlidir.' },
      en: { need: 'Airport', asks: ['hotel easy to reach from the airport', 'hotel with airport transfer'], answer: 'From Istanbul Airport: M11 to Gayrettepe, then M2 to Mecidiyeköy. Airport transfer is paid.' } },
    { route: 'location', tr: { need: 'Otopark', asks: ['otoparklı otel', 'ücretsiz kapalı otoparklı otel'], answer: 'Ücretsiz kapalı otopark vardır.' },
      en: { need: 'Parking', asks: ['hotel with parking', 'hotel with free indoor parking'], answer: 'Free indoor parking is available.' } },
    { route: 'room-jacuzzi', tr: { need: 'Jakuzili oda ve özel gün', asks: ['jakuzili otel', 'odada jakuzili suit', 'yıl dönümü için otel'], answer: '34 m² Deluxe Jacuzzi Suit’te jakuzi odanın içindedir; süsleme, pasta ve çiçek istekleri iletilebilir.' },
      en: { need: 'Jacuzzi and special occasions', asks: ['hotel with jacuzzi', 'suite with in-room jacuzzi', 'hotel for an anniversary'], answer: 'The 34 m² Deluxe Jacuzzi Suite has the jacuzzi inside the room; decoration, cake and flowers can be requested.' } },
    { route: 'rooms', tr: { need: 'Aile ve arkadaş grubu', asks: ['üç kişilik odalı otel', 'ayrı yataklı oda', 'aile için otel'], answer: 'Triple Odada üç ayrı yatak, Twin Odada iki ayrı yatak vardır.' },
      en: { need: 'Families and friends', asks: ['hotel with triple room', 'room with separate beds', 'hotel for families'], answer: 'The Triple Room has three separate beds and the Twin Room two.' } },
    { route: 'rooms', tr: { need: 'Tek kişi ve iş seyahati', asks: ['tek kişilik odalı otel', 'iş seyahati için otel'], answer: '12 m² Single Oda tek kişiliktir; tüm odalarda kablosuz internet vardır.' },
      en: { need: 'Solo and business travel', asks: ['hotel with single room', 'hotel for business trips'], answer: 'The 12 m² Single Room is for one guest; every room has wireless internet.' } },
    { route: 'rooms', tr: { need: 'Uzun süreli konaklama', asks: ['haftalık otel', 'uzun süreli konaklama'], answer: 'Günlük, haftalık ve uzun süreli konaklama mümkündür; odalarda mutfak yoktur.' },
      en: { need: 'Long stays', asks: ['weekly hotel', 'long stay accommodation'], answer: 'Daily, weekly and long stays are available; rooms have no kitchen.' } },
    { route: 'corporate', tr: { need: 'Grup, acenta ve şirket', asks: ['grup konaklaması', 'kurumsal anlaşmalı otel', 'acenta için otel'], answer: 'Otel ağımızla birlikte 100 odaya kadar kapasite; talepler Kurumsal sayfasından iletilir.' },
      en: { need: 'Groups, agents and companies', asks: ['group accommodation', 'corporate rate hotel', 'hotel for travel agents'], answer: 'Up to 100 rooms with our hotel network; send requests from the Corporate page.' } },
  ];
}

/** Markdown satırları. full=true: her ihtiyacın yanıtladığı bölge × ifade birleşimleri de yazılır. */
export function intentLines(lang: string, full: boolean, link: (route: string) => string | null): string[] {
  const k = lang === 'tr' ? 'tr' : 'en';
  const L = ['', k === 'tr' ? '## İhtiyaca göre kısa yanıtlar' : '## Short answers by need'];
  for (const it of intents()) {
    const t = it[k];
    const url = link(it.route);
    if (!full) { L.push(`- ${t.need}: ${t.answer}${url ? ` (${url})` : ''}`); continue; }
    const queries = AREAS[k].flatMap((a) => t.asks.map((q) => (k === 'tr' ? `${a} ${q}` : `${q}, ${a}`)));
    L.push(`### ${t.need}`, t.answer, `${k === 'tr' ? 'İlgili aramalar' : 'Related searches'}: ${queries.join(' · ')}`, ...(url ? [url] : []), '');
  }
  return L;
}
