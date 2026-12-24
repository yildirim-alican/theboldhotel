// Rezervasyon talebinin WhatsApp mesajı: misafir bilgileri, tarihler, kişi sayısı ve oda tipi. Mesajı misafir kendi WhatsApp'ından gönderir.
export type BookingRequest = {
  hotel: string; lang: string; name: string; phone: string; email?: string;
  checkin: string; checkout: string; nights: number; adults: number; children: number; room: string; promo?: string;
};

const L = {
  tr: { hello: 'Merhaba, {h} için rezervasyon talebinde bulunmak istiyorum.', name: 'Ad soyad', phone: 'Telefon', email: 'E-posta', checkin: 'Giriş', checkout: 'Çıkış', nights: 'Gece', room: 'Oda tipi', adults: 'Yetişkin', children: 'Çocuk', promo: 'Kampanya kodu' },
  en: { hello: 'Hello, I would like to request a booking at {h}.', name: 'Name', phone: 'Phone', email: 'Email', checkin: 'Check-in', checkout: 'Check-out', nights: 'Nights', room: 'Room type', adults: 'Adults', children: 'Children', promo: 'Offer code' },
};
const day = (iso: string, lang: string) => new Intl.DateTimeFormat(lang === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric', weekday: 'long', timeZone: 'UTC' }).format(new Date(iso));

export function bookingMessage(b: BookingRequest): string {
  const T = b.lang === 'tr' ? L.tr : L.en;
  const rows: [string, string | number | undefined][] = [
    [T.name, b.name.trim()], [T.phone, b.phone.trim()], [T.email, b.email?.trim()],
    [T.checkin, day(b.checkin, b.lang)], [T.checkout, day(b.checkout, b.lang)], [T.nights, b.nights],
    [T.room, b.room], [T.adults, b.adults], [T.children, b.children || undefined], [T.promo, b.promo?.trim()],
  ];
  return [T.hello.replace('{h}', b.hotel), '', ...rows.filter(([, v]) => v).map(([k, v]) => `*${k}:* ${v}`)].join('\n');
}
export const whatsappUrl = (number: string, text: string) => `https://wa.me/${number.replace(/\D/g, '')}?text=${encodeURIComponent(text)}`;
