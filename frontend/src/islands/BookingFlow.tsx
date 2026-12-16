// Rezervasyon akışı: Tarih/kişi → /api/availability (HMS) → kategori bazlı müsaitlik → alternatif öneri → HMS'ye derin link veya talep.
// Canlı müsaitlik alınamazsa "talep modu": misafir seçimini bırakır, otel teyit eder (yanıltıcı "müsait" gösterilmez).
import { useEffect, useRef, useState } from 'preact/hooks';
import './booking-flow.css';
import { today, addDays, showDay } from '../lib/local-date';
import { LEGAL_UPDATED as NOTICE_VERSION } from '../data/legal-version';

type Room = { id: string; name: string; capacity: number; facts: string[] };
type Result = { id: string; name: string; fits: boolean; capacity: number; status: 'available' | 'sold_out' | 'unknown' | 'unmapped'; left: number | null; total: number | null; currency: string | null; booking_url: string | null };
type Resp = { mode: 'live' | 'cached' | 'request'; stale?: boolean; as_of?: string | null; channel?: string | null; source: string | null; nights: number; guests: number; rooms: Result[]; alternatives: string[]; message: string | null };
type Props = { lang: string; rooms: Room[]; whatsapp: string; phone: string };

const L: Record<string, Record<string, string>> = {
  tr: { title: 'Rezervasyon', checkin: 'Giriş', checkout: 'Çıkış', adults: 'Yetişkin', children: 'Çocuk', promo: 'Kampanya / partner kodu', search: 'Müsaitliği göster',
    loading: 'Müsaitlik kontrol ediliyor…', nights: 'gece', night1: 'gece', guests: 'kişi', guest1: 'kişi', noFit1: '1 kişiye kadar', available: 'Müsait', left: 'Son {n} oda', soldOut: 'Bu tarihlerde dolu', noFit: '{n} kişiye kadar',
    unknown: 'Müsaitlik ekibimizce teyit edilecek', unmapped: 'Müsaitlik ekibimizce teyit edilecek', select: 'Seç', book: 'Rezervasyona devam', request: 'Talep gönder',
    altTitle: '{room} seçtiğiniz tarihlerde dolu. Size uygun müsait odalar:', reqTitle: 'Canlı müsaitlik şu an alınamadı. Oda tercihinizi bırakın; ekibimiz müsaitliği teyit edip size dönsün.',
    cachedTitle: 'Otel sistemine şu an ulaşılamıyor. Gösterilen müsaitlik son bilinen duruma göredir ve kesin değildir; rezervasyonu tamamlarken güncel müsaitlik teyit edilir.', viaChannel: 'Rezervasyon {ch} üzerinden tamamlanır',
    test: 'Test verisi — HMS bağlantısı kurulunca gerçek müsaitlik gösterilir', change: 'Tarihleri değiştir', name: 'Ad soyad', phone: 'Telefon / WhatsApp', email: 'E-posta',
    consentA: '', consentL: 'Gizlilik ve KVKK', consentB: ' metnini okudum.',
    stepDates: 'Tarih', stepRoom: 'Oda', stepDetails: 'Bilgiler', changeRoom: 'Odayı değiştir', picked: 'Seçtiğiniz oda', nightsOf: '{n} gece', minus: 'Azalt', plus: 'Artır',
    policy: 'Değişiklik girişten en geç 2 gün önce istenebilir. Kesinleşen rezervasyonda ücret iadesi yoktur. Kişisel eşyalarınızın korunması sizin sorumluluğunuzdadır.', acceptA: '', acceptL: 'Rezervasyon Koşulları', acceptB: '’nı okudum, kabul ediyorum.', sent: 'Talebiniz alındı. Rezervasyonunuz henüz kesinleşmedi; resepsiyonumuz sizinle iletişime geçip doğrulayacak.',
    pendingNote: 'Bu bir rezervasyon talebidir; resepsiyonumuz sizinle iletişime geçip doğruladığında kesinleşir.',
    error: 'Gönderilemedi. Lütfen WhatsApp veya telefonla ulaşın.', close: 'Kapat', whatsapp: 'WhatsApp', call: 'Ara', back: 'Geri', total: 'toplam', breakfast: 'Fiyatlar sadece oda içindir; kontinental kahvaltı ayrıca ücretlendirilir.',
    why: 'Direkt rezervasyonda aracı komisyonu yoktur; özel istekleriniz önceden hazırlanır.', datesErr: 'Lütfen geçerli tarihler seçin.' },
  en: { title: 'Book your stay', checkin: 'Check-in', checkout: 'Check-out', adults: 'Adults', children: 'Children', promo: 'Offer / partner code', search: 'Show availability',
    loading: 'Checking availability…', nights: 'nights', night1: 'night', guests: 'guests', guest1: 'guest', noFit1: 'Up to 1 guest', available: 'Available', left: 'Only {n} left', soldOut: 'Sold out for these dates', noFit: 'Up to {n} guests',
    unknown: 'Availability confirmed by our team', unmapped: 'Availability confirmed by our team', select: 'Select', book: 'Continue to booking', request: 'Send request',
    altTitle: '{room} is sold out for your dates. Available rooms that fit your party:', reqTitle: 'Live availability is not reachable right now. Leave your room choice and our team will confirm availability.',
    cachedTitle: 'The hotel system is not reachable right now. Availability shown is the last known state and is not guaranteed; it is confirmed when you complete the booking.', viaChannel: 'Booking is completed on {ch}',
    test: 'Test data — real availability appears once HMS is connected', change: 'Change dates', name: 'Full name', phone: 'Phone / WhatsApp', email: 'Email',
    consentA: 'I have read the ', consentL: 'Privacy Notice', consentB: '.',
    stepDates: 'Dates', stepRoom: 'Room', stepDetails: 'Details', changeRoom: 'Change room', picked: 'Your choice', nightsOf: '{n} nights', minus: 'Decrease', plus: 'Increase',
    policy: 'Changes can be requested up to 2 days before arrival. Confirmed bookings are non-refundable. You are responsible for looking after your belongings.', acceptA: 'I have read and accept these ', acceptL: 'booking terms', acceptB: '.', sent: 'Request received. Your booking is not confirmed yet; our reception will contact you to confirm it.',
    pendingNote: 'This is a booking request. It is confirmed once our reception has contacted you.',
    error: 'Could not send. Please reach us by WhatsApp or phone.', close: 'Close', whatsapp: 'WhatsApp', call: 'Call', back: 'Back', total: 'total', breakfast: 'Rates are room only; continental breakfast is charged separately.',
    why: 'Booking direct means no middleman commission, and special requests are prepared in advance.', datesErr: 'Please choose valid dates.' },
};
const push = (o: object) => (window as any).dataLayer?.push(o);

export default function BookingFlow({ lang, rooms, whatsapp, phone }: Props) {
  const T = L[lang] ?? L.en;
  const tt = (k: string, v: Record<string, string | number> = {}) => T[k].replace(/\{(\w+)\}/g, (_, x) => String(v[x] ?? ''));
  const [open, setOpen] = useState(false);
  const [step, setStep] = useState<'search' | 'results' | 'request' | 'sent'>('search');
  const [q, setQ] = useState({ checkin: today(), checkout: addDays(today(), 1), adults: 2, children: 0, promo: '', room: '' });
  const [resp, setResp] = useState<Resp | null>(null);
  const [loading, setLoading] = useState(false);
  const [err, setErr] = useState('');
  const [picked, setPicked] = useState<string>('');
  const [f, setF] = useState({ name: '', contact: '', email: '', consent: false, terms: false, website: '' });
  const dlg = useRef<HTMLDivElement>(null);
  const opener = useRef<Element | null>(null);

  async function search(next = q) {
    if (!next.checkin || !next.checkout || next.checkout <= next.checkin) { setErr(T.datesErr); return; }
    setErr(''); setLoading(true); setStep('results');
    const p = new URLSearchParams({ checkin: next.checkin, checkout: next.checkout, adults: String(next.adults), children: String(next.children), lang, room: next.room, promo: next.promo });
    push({ event: 'booking_search', checkin: next.checkin, adults: next.adults, children: next.children, room_type: next.room || 'any' });
    try {
      const r = await fetch(`/api/availability?${p}`, { headers: { Accept: 'application/json' } });
      if (!r.ok) throw new Error(String(r.status));
      setResp(await r.json());
    } catch {
      // API yoksa (ör. statik önizleme) talep moduna düş — müsaitlik uydurulmaz
      setResp({ mode: 'request', source: null, nights: Math.round((+new Date(next.checkout) - +new Date(next.checkin)) / 864e5), guests: next.adults + next.children,
        rooms: rooms.map((x) => ({ id: x.id, name: x.name, fits: next.adults + next.children <= x.capacity, capacity: x.capacity, status: 'unknown', left: null, total: null, currency: null, booking_url: null })),
        alternatives: [], message: 'availability_unavailable' });
    }
    setLoading(false);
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
  const nightsNow = q.checkin && q.checkout > q.checkin ? Math.round((+new Date(q.checkout) - +new Date(q.checkin)) / 864e5) : 0;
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

  function choose(r: Result) {
    setPicked(r.id);
    push({ event: 'begin_booking', room_type: r.id, checkin: q.checkin, nights: resp?.nights, adults: q.adults, children: q.children, partner_code: q.promo || undefined, availability_mode: resp?.mode });
    if (r.booking_url) { location.href = r.booking_url; return; }
    setStep('request');
  }

  async function sendRequest(e: Event) {
    e.preventDefault();
    if (f.website) return;
    try {
      const r = await fetch('/api/lead', { method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: 'booking_request', lang, name: f.name, contact: f.contact, email: f.email, consent: f.consent, terms: f.terms, notice_version: NOTICE_VERSION, checkin: q.checkin, checkout: q.checkout, adults: q.adults, children: q.children, room: picked, promo: q.promo, page: location.pathname, utm: location.search, message: resp?.mode === 'live' ? 'availability:live' : 'availability:unconfirmed' }) });
      if (r.status === 422 && (await r.json().catch(() => null))?.fields?.includes('dates')) { setErr(T.datesErr); setStep('search'); return; }
      if (!r.ok) throw new Error();
      setStep('sent'); push({ event: 'generate_lead', lead_type: 'booking_request', room_type: picked });
    } catch { setErr(T.error); }
  }

  if (!open) return null;
  const wanted = resp?.rooms.find((r) => r.id === q.room);
  const showAlt = resp?.mode === 'live' && wanted && (wanted.status === 'sold_out' || !wanted.fits) && resp.alternatives.length > 0;
  const ordered = resp ? (showAlt ? [...resp.rooms.filter((r) => resp.alternatives.includes(r.id)), ...resp.rooms.filter((r) => !resp.alternatives.includes(r.id))] : resp.rooms) : [];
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
          <div class="bf-results" aria-live="polite">
            <button type="button" class="bf-summary" onClick={() => setStep('search')}>
              <span>{showDay(q.checkin, lang)} → {showDay(q.checkout, lang)} · {resp?.nights ?? ''} {resp?.nights === 1 ? T.night1 : T.nights} · {q.adults + q.children} {q.adults + q.children === 1 ? T.guest1 : T.guests}</span><span class="bf-link">{T.change}</span>
            </button>
            {loading && <p class="bf-loading">{T.loading}</p>}
            {!loading && resp && (
              <>
                {resp.source === 'mock' && <p class="bf-badge">{T.test}</p>}
                {resp.mode === 'request' && <p class="bf-info">{T.reqTitle}</p>}
                {resp.mode === 'cached' && <p class="bf-info">{T.cachedTitle}{resp.channel ? ' ' + tt('viaChannel', { ch: resp.channel }) + '.' : ''}</p>}
                {showAlt && <p class="bf-info">{tt('altTitle', { room: wanted!.name })}</p>}
                <ul class="bf-list">
                  {ordered.map((r) => {
                    const ok = r.status === 'available' && r.fits;
                    const pending = r.status === 'unknown' || r.status === 'unmapped';
                    const disabled = !r.fits || r.status === 'sold_out';
                    return (
                      <li class={`bf-room${ok ? ' is-ok' : ''}${disabled ? ' is-off' : ''}${r.id === q.room ? ' is-wanted' : ''}${r.id === picked ? ' is-picked' : ''}`} onClick={(e) => { if (!disabled && !(e.target as HTMLElement).closest('button')) choose(r); }}>
                        <div>
                          <p class="bf-rname">{r.name}{r.id === picked && <span class="bf-tag">{T.picked}</span>}</p>
                          <p class="bf-rfacts">{roomInfo(r.id)?.facts.join(' · ')}</p>
                          <p class="bf-status">
                            {!r.fits ? (r.capacity === 1 ? T.noFit1 : tt('noFit', { n: r.capacity }))
                              : r.status === 'sold_out' ? T.soldOut
                              : pending ? T.unknown
                              : r.left !== null && r.left <= 2 ? tt('left', { n: r.left }) : T.available}
                          </p>
                        </div>
                        <div class="bf-act">
                          {r.total !== null && <p class="bf-price">{new Intl.NumberFormat(lang, { style: 'currency', currency: r.currency || 'TRY', maximumFractionDigits: 0 }).format(r.total)}<small> {T.total}</small></p>}
                          <button type="button" class={ok ? 'btn btn--sm btn--filled' : 'btn btn--sm btn--outline'} disabled={disabled} onClick={() => choose(r)}>{r.booking_url ? T.book : T.select}</button>
                        </div>
                      </li>
                    );
                  })}
                </ul>
                <p class="bf-note">{T.breakfast}</p>
              </>
            )}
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
            <label class="field">{T.name}<input type="text" required autocomplete="name" value={f.name} onInput={setFv('name')} /></label>
            <label class="field">{T.phone}<input type="tel" required autocomplete="tel" value={f.contact} onInput={setFv('contact')} /></label>
            <label class="field">{T.email}<input type="email" autocomplete="email" value={f.email} onInput={setFv('email')} /></label>
            <label class="bf-hp" aria-hidden="true">Website<input type="text" tabIndex={-1} value={f.website} onInput={setFv('website')} /></label>
            <p class="bf-policy">{T.policy}</p>
            <label class="bf-check"><input type="checkbox" required checked={f.terms} onChange={setFv('terms')} /> <span>{T.acceptA}<a href={lang === 'tr' ? '/yasal/rezervasyon-ve-kullanim-kosullari/' : '/en/legal/terms/'} target="_blank" rel="noopener">{T.acceptL}</a>{T.acceptB}</span></label>
            <label class="bf-check"><input type="checkbox" required checked={f.consent} onChange={setFv('consent')} /> <span>{T.consentA}<a href={lang === 'tr' ? '/yasal/gizlilik-ve-kvkk/' : '/en/legal/privacy/'} target="_blank" rel="noopener">{T.consentL}</a>{T.consentB}</span></label>
            {err && <p class="bf-err" role="alert">{err}</p>}
            <button class="btn btn--filled bf-cta" type="submit">{T.request}</button>
            <p class="bf-note">{T.pendingNote}</p>
          </form>
        )}

        {step === 'sent' && <p class="bf-ok" role="status">{T.sent}</p>}

        <footer class="bf-foot">
          <a class="btn btn--sm btn--outline" href={`https://wa.me/${whatsapp}?text=${waText}`} target="_blank" rel="nofollow noopener" data-track="click_whatsapp" data-loc="booking_flow">{T.whatsapp}</a>
          <a class="btn btn--sm btn--outline" href={`tel:${phone}`} data-track="click_call" data-loc="booking_flow">{T.call}</a>
        </footer>
      </div>
    </div>
  );
}
