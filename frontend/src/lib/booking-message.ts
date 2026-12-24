// Rezervasyon talebinin WhatsApp mesajı: misafir bilgileri, tarihler, kişi sayısı ve oda tipi. Mesajı misafir kendi WhatsApp'ından gönderir.
export type BookingRequest = {
  hotel: string; site: string; lang: string; name: string; phone: string; email?: string;
  checkin: string; checkout: string; nights: number; adults: number; children: number; room: string; promo?: string;
};

const L = {
  tr: { hello: 'Merhaba, {h} için rezervasyon talebinde bulunmak istiyorum.', name: 'Ad Soyad', phone: 'Telefon', email: 'E-posta', checkin: 'Giriş', checkout: 'Çıkış', nights: 'Toplam Gece', room: 'Oda Tipi', guests: 'Kişi Sayısı', adults: 'yetişkin', child: 'çocuk', adult: 'yetişkin', children: 'çocuk', promo: 'Kampanya Kodu', site: 'Web Sitesi', agree: 'Rezervasyon Koşulları’nı kabul ettim, Gizlilik ve KVKK metnini okudum.' },
  en: { hello: 'Hello, I would like to request a booking at {h}.', name: 'Full Name', phone: 'Phone', email: 'Email', checkin: 'Check-in', checkout: 'Check-out', nights: 'Total Nights', room: 'Room Type', guests: 'Guests', adults: 'adults', child: 'child', adult: 'adult', children: 'children', promo: 'Offer Code', site: 'Website', agree: 'I accepted the booking terms and read the Privacy Notice.' },
};
const day = (iso: string, lang: string) => new Intl.DateTimeFormat(lang === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric', weekday: 'long', timeZone: 'UTC' }).format(new Date(iso));

export function bookingMessage(b: BookingRequest): string {
  const T = b.lang === 'tr' ? L.tr : L.en;
  const line = (label: string, value: string | number) => `*${label}:* ${value}`;
  const guests = `${b.adults} ${b.adults === 1 ? T.adult : T.adults}` + (b.children ? `, ${b.children} ${b.children === 1 ? T.child : T.children}` : '');
  // Sıra sabittir: resepsiyon her mesajda aynı satırda aynı bilgiyi bulur. E-posta isteğe bağlıdır; boşsa tire yazılır.
  return [
    T.hello.replace('{h}', b.hotel), '',
    line(T.name, b.name.trim()), line(T.phone, b.phone.trim()), line(T.email, b.email?.trim() || '-'), '',
    line(T.checkin, day(b.checkin, b.lang)), line(T.checkout, day(b.checkout, b.lang)), line(T.nights, b.nights), line(T.room, b.room), line(T.guests, guests),
    ...(b.promo?.trim() ? [line(T.promo, b.promo.trim())] : []), '',
    // Talebin siteden geldiği ve koşulların onaylandığı mesajda yazar: rezervasyon sitede saklanmadığı için tek kayıt budur
    line(T.site, b.site), T.agree,
  ].join('\n');
}
export const whatsappUrl = (number: string, text: string) => `https://wa.me/${number.replace(/\D/g, '')}?text=${encodeURIComponent(text)}`;
