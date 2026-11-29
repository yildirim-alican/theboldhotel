// Hero: otelin fotoğrafı her zaman altta kalır (ilk boyama, azaltılmış hareket, veri tasarrufu). Fotoğraftan sonra İstanbul'un
// kısa, düşük kare hızlı klipleri sırayla çapraz geçişle oynar; klipler yalnızca sıra geldiğinde indirilir, görünmeyen hero'da durur.
const wait = (ms: number) => new Promise<void>((r) => setTimeout(r, ms));

export function initHeroClips() {
  const root = document.querySelector<HTMLElement>('[data-hero-clips]');
  if (!root) return;
  const nav = navigator as Navigator & { connection?: { saveData?: boolean; effectiveType?: string } };
  if (matchMedia('(prefers-reduced-motion: reduce)').matches || nav.connection?.saveData || /(^|-)2g$/.test(nav.connection?.effectiveType ?? '')) return;
  const clips = [...root.querySelectorAll<HTMLVideoElement>('video[data-webm]')];
  const credit = document.querySelector<HTMLAnchorElement>('[data-hero-credit]');
  const canWebm = !!document.createElement('video').canPlayType('video/webm; codecs="vp9"');
  let visible = true;
  new IntersectionObserver((es) => { visible = es[0].isIntersecting; }).observe(root);
  const untilVisible = async () => { while (!visible || document.hidden) await wait(500); };

  const play = async (v: HTMLVideoElement) => {
    if (!v.src) v.src = canWebm ? v.dataset.webm! : v.dataset.mp4!;
    v.currentTime = 0;
    try { await v.play(); return true; } catch { return false; }
  };
  const setCredit = (v: HTMLVideoElement | null) => {
    if (!credit) return;
    credit.hidden = !v;
    if (v) { credit.href = v.dataset.href!; const s = credit.querySelector('span'); if (s) s.textContent = `© ${v.dataset.by}`; }
  };

  (async () => {
    await new Promise<void>((r) => (document.readyState === 'complete' ? r() : addEventListener('load', () => r(), { once: true })));
    await wait(3500);                                   // önce otelin kendi karesi görünür
    for (;;) {
      let prev: HTMLVideoElement | null = null;
      for (const v of clips) {
        await untilVisible();
        if (!(await play(v))) continue;
        v.classList.add('is-on'); setCredit(v);
        if (prev) { const p = prev; setTimeout(() => { p.classList.remove('is-on'); p.pause(); }, 1300); }
        prev = v;
        await wait(6800);
      }
      prev?.classList.remove('is-on'); setCredit(null);
      if (prev) { const p = prev; setTimeout(() => p.pause(), 1300); }
      await wait(4500);                                  // klipler arasında otel karesi yeniden görünür
    }
  })();
}
