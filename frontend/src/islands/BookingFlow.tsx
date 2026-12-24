// Rezervasyon akışı: tarih ve kişi → oda → misafir bilgileri → hazır WhatsApp mesajı. Müsaitliği otel ekibi teyit eder.
// Talep panele de kaydedilir (/api/lead): misafir mesajı göndermeden çıkarsa resepsiyon yine görür. Kayıt başarısız olsa da WhatsApp açılır.
import { useEffect, useRef, useState } from 'preact/hooks';
import './booking-flow.css';
import { today, addDays, showDay } from '../lib/local-date';
import { bookingMessage, whatsappUrl } from '../lib/booking-message';
import { LEGAL_UPDATED as NOTICE_VERSION } from '../data/legal-version';

type Room = { id: string; name: string; capacity: number; facts: string[] };
type Props = { lang: string; hotel: string; rooms: Room[]; whatsapp: string; phone: string; terms: string; privacy: string };

const L: Record<string, Record<string, string>> = {
  tr: { title: 'Rezervasyon', checkin: 'Giriş', checkout: 'Çıkış', adults: 'Yetişkin', children: 'Çocuk', promo: 'Kampanya / partner kodu', search: 'Odaları göster',
    nights: 'gece', night1: 'gece', guests: 'kişi', guest1: 'kişi', noFit1: '1 kişiye kadar', noFit: '{n} kişiye kadar', select: 'Seç', request: 'WhatsApp ile gönder',
    info: 'Oda tercihinizi seçin; müsaitliği ve fiyatı ekibimiz WhatsApp’tan teyit eder.', change: 'Tarihleri değiştir', name: 'Ad soyad', phone: 'Telefon / WhatsApp', email: 'E-posta', phoneHint: 'Telefon numaranızı alan koduyla yazın.',
    consentA: '', consentL: 'Gizlilik ve KVKK', consentB: ' metnini okudum.',
    stepDates: 'Tarih', stepRoom: 'Oda', stepDetails: 'Bilgiler', changeRoom: 'Odayı değiştir', picked: 'Seçtiğiniz oda', nightsOf: '{n} gece', minus: 'Azalt', plus: 'Artır',
    policy: 'Değişiklik girişten en geç 2 gün önce istenebilir. Kesinleşen rezervasyonda ücret iadesi yoktur. Kişisel eşyalarınızın korunması sizin sorumluluğunuzdadır.', acceptA: '', acceptL: 'Rezervasyon Koşulları', acceptB: '’nı okudum, kabul ediyorum.',
    sentTitle: 'Son adım: mesajı gönderin', sent: 'Bilgilerinizle hazırlanan WhatsApp mesajı yeni pencerede açıldı. Talebinizin bize ulaşması için WhatsApp’ta “Gönder”e basın.', blocked: 'WhatsApp mesajınız hazır. Aşağıdaki düğmeyle açın ve talebinizin bize ulaşması için “Gönder”e basın.', reopen: 'WhatsApp mesajını aç',
    pendingNote: 'Bu bir rezervasyon talebidir; resepsiyonumuz doğruladığında kesinleşir.', formNote: 'Düğmeye bastığınızda bilgileriniz, tarihleriniz ve oda tipiyle hazır bir WhatsApp mesajı açılır.',
    close: 'Kapat', whatsapp: 'WhatsApp', call: 'Ara', back: 'Geri', breakfast: 'Fiyatlar sadece oda içindir; kontinental kahvaltı ayrıca ücretlendirilir.',
    why: 'Direkt rezervasyonda aracı komisyonu yoktur; özel istekleriniz önceden hazırlanır.', datesErr: 'Lütfen geçerli tarihler seçin (en çok 60 gece).' },
  en: { title: 'Book your stay', checkin: 'Check-in', checkout: 'Check-out', adults: 'Adults', children: 'Children', promo: 'Offer / partner code', search: 'Show rooms',
    nights: 'nights', night1: 'night', guests: 'guests', guest1: 'guest', noFit1: 'Up to 1 guest', noFit: 'Up to {n} guests', select: 'Select', request: 'Send on WhatsApp',
    info: 'Choose your room; our team confirms availability and the rate on WhatsApp.', change: 'Change dates', name: 'Full name', phone: 'Phone / WhatsApp', email: 'Email', phoneHint: 'Enter your phone number with the country code.',
    consentA: 'I have read the ', consentL: 'Privacy Notice', consentB: '.',
    stepDates: 'Dates', stepRoom: 'Room', stepDetails: 'Details', changeRoom: 'Change room', picked: 'Your choice', nightsOf: '{n} nights', minus: 'Decrease', plus: 'Increase',
    policy: 'Changes can be requested up to 2 days before arrival. Confirmed bookings are non-refundable. You are responsible for looking after your belongings.', acceptA: 'I have read and accept these ', acceptL: 'booking terms', acceptB: '.',
    sentTitle: 'Last step: send the message', sent: 'A WhatsApp message with your details has opened in a new window. Press “Send” in WhatsApp so that your request reaches us.', blocked: 'Your WhatsApp message is ready. Open it with the button below and press “Send” so that your request reaches us.', reopen: 'Open the WhatsApp message',
    pendingNote: 'This is a booking request. It is confirmed once our reception has verified it.', formNote: 'The button opens a ready WhatsApp message with your details, dates and room type.',
    close: 'Close', whatsapp: 'WhatsApp', call: 'Call', back: 'Back', breakfast: 'Rates are room only; continental breakfast is charged separately.',
    why: 'Booking direct means no middleman commission, and special requests are prepared in advance.', datesErr: 'Please choose valid dates (60 nights at most).' },
};
const push = (o: object) => (window as any).dataLayer?.push(o);

export default function BookingFlow({ lang, hotel, rooms, whatsapp, phone, terms, privacy }: Props) {
  const T = L[lang] ?? L.en;
  const tt = (k: string, v: Record<string, string | number> = {}) => T[k].replace(/\{(\w+)\}/g, (_, x) => String(v[x] ?? ''));
  const [open, setOpen] = useState(false);
  const [step, setStep] = useState<'search' | 'results' | 'request' | 'sent'>('search');
  const [q, setQ] = useState({ checkin: today(), checkout: addDays(today(), 1), adults: 2, children: 0, promo: '', room: '' });
  const [err, setErr] = useState('');
  const [opened, setOpened] = useState(true);
  const [picked, setPicked] = useState<string>('');
  const [f, setF] = useState({ name: '', contact: '', email: '', consent: false, terms: false, website: '' });
  const dlg = useRef<HTMLDivElement>(null);
  const opener = useRef<Element | null>(null);

  const nightsOf = (x: { checkin: string; checkout: string }) => (x.checkin && x.checkout > x.checkin ? Math.round((+new Date(x.checkout) - +new Date(x.checkin)) / 864e5) : 0);

  function search(next = q) {
    const n = nightsOf(next);
    if (!n || n > 60 || next.checkin < today()) { setErr(T.datesErr); setStep('search'); return; }
    setErr(''); setStep('results');
    push({ event: 'booking_search', checkin: next.checkin, adults: next.adults, children: next.children, room_type: next.room || 'any' });
  }

  useEffect(() => {
    const onClick = (e: Event) => {
      const btn = (e.target as HTMLElement).closest('[data-open-booking]');
      if (!btn) return;
      e.preventDefault();
      opener.current = btn;
      const room = btn.getAttribute('data-room') || '';
      const promo = btn.getAttribute('data-promo');
      setQ((s) => ({ ...s, room, promo: promo || s.promo })); setStep('search'); setOpen(true);
      push({ event: 'booking_panel_open', location: btn.getAttribute('data-loc') || 'unknown' });
    };
    const onSearch = (e: Event) => {
      const d = (e as CustomEvent).detail;
      const next = { ...q, ...d };
      setQ(next); setOpen(true); search(next);
    };
    document.addEventListener('click', onClick);
    addEventListener('tbh:booking-search', onSearch);
    try { const p = new URLSearchParams(location.search).get('partner') || new URLSearchParams(location.search).get('promo'); if (p) setQ((s) => ({ ...s, promo: p })); } catch {}
    return () => { document.removeEventListener('click', onClick); removeEventListener('tbh:booking-search', onSearch); };
  }, [q]);

  useEffect(() => {
    document.documentElement.style.overflow = open ? 'hidden' : '';
    if (open) setTimeout(() => dlg.current?.querySelector<HTMLElement>('input,button.bf-x')?.focus(), 60);
    else (opener.current as HTMLElement | null)?.focus?.();
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setOpen(false);
      if (e.key !== 'Tab' || !dlg.current) return;
      // Odak pencerenin içinde döner
      const items = [...dlg.current.querySelectorAll<HTMLElement>('a[href], button:not([disabled]), input:not([tabindex="-1"]), select, textarea')];
      if (!items.length) return;
      const at = items.indexOf(document.activeElement as HTMLElement);
      if (at === -1 || (e.shiftKey ? at === 0 : at === items.length - 1)) { e.preventDefault(); items[e.shiftKey ? items.length - 1 : 0].focus(); }
    };
    if (open) addEventListener('keydown', onKey);
    return () => removeEventListener('keydown', onKey);
  }, [open]);

  const setQv = (k: string) => (e: any) => setQ({ ...q, [k]: e.currentTarget.type === 'number' ? Number(e.currentTarget.value) : e.currentTarget.value });
  const setFv = (k: string) => (e: any) => setF({ ...f, [k]: e.currentTarget.type === 'checkbox' ? e.currentTarget.checked : e.currentTarget.value });
  const roomInfo = (id: string) => rooms.find((r) => r.id === id);
  const setCount = (k: 'adults' | 'children', min: number, max: number, d: number) => setQ({ ...q, [k]: Math.min(max, Math.max(min, q[k] + d)) });
  const onCheckin = (e: any) => { const v = e.currentTarget.value; setQ({ ...q, checkin: v, checkout: v && q.checkout <= v ? addDays(v, 1) : q.checkout }); };
  const nightsNow = nightsOf(q);
  const order = ['search', 'results', 'request'] as const;
  const at = order.indexOf(step as any);
  const goBack = () => setStep(step === 'request' ? 'results' : 'search');
  const counter = (k: 'adults' | 'children', label: string, min: number, max: number) => (
    <div class="bf-field" role="group" aria-label={label}>
      <span class="bf-lab">{label}</span>
      <div class="bf-count">
        <button type="button" onClick={() => setCount(k, min, max, -1)} disabled={q[k] <= min} aria-label={`${T.minus}: ${label}`}>−</button>
        <output aria-live="polite">{q[k]}</output>
        <button type="button" onClick={() => setCount(k, min, max, 1)} disabled={q[k] >= max} aria-label={`${T.plus}: ${label}`}>+</button>
      </div>
    </div>
  );

  function choose(id: string) {
    setPicked(id); setErr(''); setStep('request');
    push({ event: 'begin_booking', room_type: id, checkin: q.checkin, nights: nightsNow, adults: q.adults, children: q.children, partner_code: q.promo || undefined });
  }

  const requestUrl = () => whatsappUrl(whatsapp, bookingMessage({ hotel, lang, name: f.name, phone: f.contact, email: f.email, checkin: q.checkin, checkout: q.checkout, nights: nightsNow,
    adults: q.adults, children: q.children, room: roomInfo(picked)?.name ?? '', promo: q.promo }));

  function sendRequest(e: Event) {
    e.preventDefault();
    if (f.website) return;
    if (!nightsNow || nightsNow > 60 || q.checkin < today()) { setErr(T.datesErr); setStep('search'); return; }
    // Pencere doğrudan tıklamada açılır; önce kayıt beklenirse tarayıcı engeller. Yine de engellenirse son adımdaki düğme aynı mesajı açar.
    const win = window.open(requestUrl(), '_blank');
    if (win) win.opener = null;
    setOpened(!!win);
    fetch('/api/lead', { method: 'POST', keepalive: true, headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ type: 'booking_request', lang, name: f.name, contact: f.contact, email: f.email, consent: f.consent, terms: f.terms, notice_version: NOTICE_VERSION, checkin: q.checkin, checkout: q.checkout, adults: q.adults, children: q.children, room: picked, promo: q.promo, page: location.pathname, utm: location.search }) }).catch(() => {});
    setErr(''); setStep('sent'); push({ event: 'generate_lead', lead_type: 'booking_request', room_type: picked, method: 'whatsapp' });
  }

  if (!open) return null;
  const total = q.adults + q.children;
  // "2+0" oda tipi sanılıyor; kişi sayısı açık yazılır
  const party = lang === 'tr'
    ? [`${q.adults} yetişkin`, q.children ? `${q.children} çocuk` : ''].filter(Boolean).join(', ')
    : [`${q.adults} ${q.adults === 1 ? 'adult' : 'adults'}`, q.children ? `${q.children} ${q.children === 1 ? 'child' : 'children'}` : ''].filter(Boolean).join(', ');
  const waText = encodeURIComponent(`${T.title}: ${showDay(q.checkin, lang)} → ${showDay(q.checkout, lang)}, ${party}${picked ? ', ' + (roomInfo(picked)?.name ?? '') : ''}`);

  return (
    <div class="bf-backdrop" onClick={(e) => e.target === e.currentTarget && setOpen(false)}>
      <div class="bf" role="dialog" aria-modal="true" aria-labelledby="bf-title" ref={dlg}>
        <header class="bf-head">
          {(step === 'results' || step === 'request') && <button type="button" class="bf-back" onClick={goBack} aria-label={T.back}><span aria-hidden="true">‹</span> {T.back}</button>}
          <h2 id="bf-title">{T.title}</h2>
          <button type="button" class="bf-x" onClick={() => setOpen(false)} aria-label={T.close}>×</button>
        </header>
        {step !== 'sent' && (
          <ol class="bf-steps" aria-label={T.title}>
            {[T.stepDates, T.stepRoom, T.stepDetails].map((label, i) => {
              const reachable = i < at || (i === 1 && at === 2);
              return (
                <li class={`bf-step${i === at ? ' is-now' : ''}${i < at ? ' is-done' : ''}`} aria-current={i === at ? 'step' : undefined}>
                  {reachable ? <button type="button" onClick={() => setStep(order[i])}><b>{i + 1}</b> {label}</button> : <span><b>{i + 1}</b> {label}</span>}
                </li>
              );
            })}
          </ol>
        )}

        {step === 'search' && (
          <form class="bf-form" onSubmit={(e) => { e.preventDefault(); search(); }}>
            <div class="bf-row">
              <label class="field">{T.checkin}<input type="date" required min={today()} value={q.checkin} onInput={onCheckin} /></label>
              <label class="field">{T.checkout}<input type="date" required min={q.checkin} value={q.checkout} onInput={setQv('checkout')} /></label>
            </div>
            {nightsNow > 0 && <p class="bf-nights">{nightsNow === 1 ? `1 ${T.night1}` : tt('nightsOf', { n: nightsNow })}</p>}
            <div class="bf-row">
              {counter('adults', T.adults, 1, 6)}
              {counter('children', T.children, 0, 4)}
            </div>
            <label class="field">{T.promo}<input type="text" value={q.promo} onInput={setQv('promo')} autocomplete="off" /></label>
            {err && <p class="bf-err" role="alert">{err}</p>}
            <button class="btn btn--filled bf-cta" type="submit">{T.search}</button>
            <p class="bf-note">{T.why}</p>
          </form>
        )}

        {step === 'results' && (
          <div class="bf-results">
            <button type="button" class="bf-summary" onClick={() => setStep('search')}>
              <span>{showDay(q.checkin, lang)} → {showDay(q.checkout, lang)} · {nightsNow} {nightsNow === 1 ? T.night1 : T.nights} · {total} {total === 1 ? T.guest1 : T.guests}</span><span class="bf-link">{T.change}</span>
            </button>
            <p class="bf-info">{T.info}</p>
            <ul class="bf-list">
              {[...rooms].sort((a, b) => Number(b.id === q.room) - Number(a.id === q.room)).map((r) => {
                const fits = total <= r.capacity;
                return (
                  <li class={`bf-room${fits ? '' : ' is-off'}${r.id === q.room ? ' is-wanted' : ''}${r.id === picked ? ' is-picked' : ''}`} onClick={(e) => { if (fits && !(e.target as HTMLElement).closest('button')) choose(r.id); }}>
                    <div>
                      <p class="bf-rname">{r.name}{r.id === picked && <span class="bf-tag">{T.picked}</span>}</p>
                      <p class="bf-rfacts">{r.facts.join(' · ')}</p>
                      {!fits && <p class="bf-status">{r.capacity === 1 ? T.noFit1 : tt('noFit', { n: r.capacity })}</p>}
                    </div>
                    <div class="bf-act">
                      <button type="button" class="btn btn--sm btn--outline" disabled={!fits} onClick={() => choose(r.id)} aria-label={`${T.select}: ${r.name}`}>{T.select}</button>
                    </div>
                  </li>
                );
              })}
            </ul>
            <p class="bf-note">{T.breakfast}</p>
          </div>
        )}

        {step === 'request' && (
          <form class="bf-form" onSubmit={sendRequest}>
            <div class="bf-recap">
              <button type="button" class="bf-summary" onClick={() => setStep('results')}>
                <span><b>{roomInfo(picked)?.name}</b></span><span class="bf-link">{T.changeRoom}</span>
              </button>
              <button type="button" class="bf-summary" onClick={() => setStep('search')}>
                <span>{showDay(q.checkin, lang)} → {showDay(q.checkout, lang)} · {q.adults + q.children} {q.adults + q.children === 1 ? T.guest1 : T.guests}</span><span class="bf-link">{T.change}</span>
              </button>
            </div>
            <label class="field">{T.name}<input type="text" required minLength={2} maxLength={160} autocomplete="name" value={f.name} onInput={setFv('name')} /></label>
            <label class="field">{T.phone}<input type="tel" required pattern="[+0-9][0-9 \(\)\.\-]{6,}" title={T.phoneHint} maxLength={40} autocomplete="tel" value={f.contact} onInput={setFv('contact')} /></label>
            <label class="field">{T.email}<input type="email" maxLength={190} pattern="[^@\s]+@[^@\s]+\.[^@\s]{2,}" autocomplete="email" value={f.email} onInput={setFv('email')} /></label>
            <label class="bf-hp" aria-hidden="true">Website<input type="text" tabIndex={-1} value={f.website} onInput={setFv('website')} /></label>
            <p class="bf-policy">{T.policy}</p>
            <label class="bf-check"><input type="checkbox" required checked={f.terms} onChange={setFv('terms')} /> <span>{T.acceptA}<a href={terms} target="_blank" rel="noopener">{T.acceptL}</a>{T.acceptB}</span></label>
            <label class="bf-check"><input type="checkbox" required checked={f.consent} onChange={setFv('consent')} /> <span>{T.consentA}<a href={privacy} target="_blank" rel="noopener">{T.consentL}</a>{T.consentB}</span></label>
            {err && <p class="bf-err" role="alert">{err}</p>}
            <button class="btn btn--filled bf-cta" type="submit">{T.request}</button>
            <p class="bf-note">{T.formNote} {T.pendingNote}</p>
          </form>
        )}

        {step === 'sent' && (
          <div class="bf-ok" role="status">
            <p><b>{T.sentTitle}</b></p>
            <p>{opened ? T.sent : T.blocked}</p>
            <a class="btn btn--filled bf-cta" href={requestUrl()} target="_blank" rel="nofollow noopener" data-track="click_whatsapp" data-loc="booking_request">{T.reopen}</a>
            <p class="bf-note">{T.pendingNote}</p>
          </div>
        )}

        {step !== 'sent' && <footer class="bf-foot">
          <a class="btn btn--sm btn--outline" href={`https://wa.me/${whatsapp.replace(/\D/g, '')}?text=${waText}`} target="_blank" rel="nofollow noopener" data-track="click_whatsapp" data-loc="booking_flow">{T.whatsapp}</a>
          <a class="btn btn--sm btn--outline" href={`tel:${phone}`} data-track="click_call" data-loc="booking_flow">{T.call}</a>
        </footer>}
      </div>
    </div>
  );
}
