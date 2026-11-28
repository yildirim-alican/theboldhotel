// GA4 olay sözlüğü (GTM üzerinden): data-track="olay" + data-loc="konum" olan tıklamalar dataLayer'a gider.
export function initTracking() {
  const dl = ((window as any).dataLayer ||= []);
  document.addEventListener('click', (e) => {
    const el = (e.target as HTMLElement).closest<HTMLElement>('[data-track],[data-lang-switch]');
    if (!el) return;
    if (el.dataset.langSwitch) {
      dl.push({ event: 'language_switch', from: document.documentElement.lang, to: el.dataset.langSwitch });
      return;
    }
    dl.push({ event: el.dataset.track, location: el.dataset.loc || 'unknown' });
  });
  document.querySelectorAll<HTMLDetailsElement>('details[data-track-toggle]').forEach((d) =>
    d.addEventListener('toggle', () => d.open && dl.push({ event: d.dataset.trackToggle, question: d.querySelector('summary')?.textContent?.trim() })),
  );
}
