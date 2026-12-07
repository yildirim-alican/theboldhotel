// Hero arka planı: videolar → (video yoksa ya da hiçbiri açılmazsa) fotoğraf sırası → poster. İlk karenin posteri anında görünür (ilk boyama, azaltılmış hareket, veri tasarrufu); klipler sırayla,
// yavaş geri çekilen (push-out) çapraz geçişle oynar. Sıradaki klip önceden ısıtılır, böylece geçişte takılma olmaz; görünmeyen hero'da durur.
const wait = (ms: number) => new Promise<void>((r) => setTimeout(r, ms));

export function initHeroClips() {
  const root = document.querySelector<HTMLElement>('[data-hero-clips]');
  if (!root) return;
  const nav = navigator as Navigator & { connection?: { saveData?: boolean; effectiveType?: string } };
  if (matchMedia('(prefers-reduced-motion: reduce)').matches || nav.connection?.saveData || /(^|-)2g$/.test(nav.connection?.effectiveType ?? '')) return;
  const clips = [...root.querySelectorAll<HTMLVideoElement>('video[data-webm]')];
  if (!clips.length) { startSlides(); return; }
  let failed = 0;
  const canWebm = !!document.createElement('video').canPlayType('video/webm; codecs="vp9"');
  let visible = true;
  new IntersectionObserver((es) => { visible = es[0].isIntersecting; }).observe(root);
  const untilVisible = async () => { while (!visible || document.hidden) await wait(400); };

  const warm = (v: HTMLVideoElement) => { if (!v.src) { v.preload = 'auto'; v.src = (canWebm && v.dataset.webm) || v.dataset.mp4!; v.load(); } };
  const ready = async (v: HTMLVideoElement) => { for (let i = 0; i < 40 && v.readyState < 3; i++) await wait(250); return v.readyState >= 3; };
  const reset = (v: HTMLVideoElement) => {      // yeniden oynatmadan önce başlangıç ölçeğine ani dönüş (geçişsiz)
    v.style.transition = 'none'; v.classList.remove('is-on', 'is-out'); void v.offsetWidth; v.style.transition = '';
  };

  (async () => {
    await new Promise<void>((r) => (document.readyState === 'complete' ? r() : addEventListener('load', () => r(), { once: true })));
    warm(clips[0]);
    let prev: HTMLVideoElement | null = null;
    for (let i = 0; ; i = (i + 1) % clips.length) {
      const v = clips[i], next = clips[(i + 1) % clips.length];
      await untilVisible();
      warm(v);
      if (!(await ready(v))) { if (++failed >= clips.length) { startSlides(); return; } await wait(1000); continue; }
      failed = 0;
      reset(v); v.currentTime = 0;
      try { await v.play(); } catch { continue; }
      v.classList.add('is-on');
      root.classList.add('is-live');
      if (clips.length === 1) { v.loop = true; return; }
      warm(next);                                   // sıradaki klip arka planda hazırlanır
      if (prev && prev !== v) { const p = prev; p.classList.remove('is-on'); p.classList.add('is-out'); setTimeout(() => { p.pause(); p.removeAttribute('src'); p.load(); }, 1900); }   // oynayan klip sönünce bellek boşaltılır
      prev = v;
      await wait(Number(v.dataset.hold) || 6000);
    }
  })();
}

// Fotoğraf sırası: görünür sekmede 6 saniyede bir yumuşak geçiş; hareket azaltmada ve veri tasarrufunda ilk kare kalır.
export function startSlides() {
  const root = document.querySelector<HTMLElement>('[data-hero-slides]');
  if (!root || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const slides = [...root.querySelectorAll<HTMLElement>('.hero__slide')];
  let i = 0;
  const show = () => { const img = slides[i].querySelector('img'); if (img) img.loading = 'eager'; slides.forEach((s, n) => s.classList.toggle('is-on', n === i)); };
  show();
  if (slides.length > 1) setInterval(() => { if (!document.hidden) { i = (i + 1) % slides.length; show(); } }, 6000);
}
