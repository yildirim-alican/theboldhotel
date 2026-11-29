// "İstanbul'da nereye?" → Blog geçişinin başlatıcısı (hafif; ana pakette). Three.js yalnızca koşullar uygunsa ve bölüm yaklaşınca yüklenir.
// Plan ve bütçe: docs/anim-istanbul-gecisi.md
export const CITY_FX = { dprMax: 1.5, minViewport: 480, rootMargin: '900px 0px' };

function webglOk(): boolean {
  try {
    const c = document.createElement('canvas');
    return !!(c.getContext('webgl2') || c.getContext('webgl'));
  } catch { return false; }
}

/** Kademeli bozunma nedeni (yoksa null). */
function skipReason(): string | null {
  const nav = navigator as Navigator & { connection?: { saveData?: boolean }; deviceMemory?: number };
  if (nav.connection?.saveData) return 'saveData';
  if (innerWidth < CITY_FX.minViewport) return 'dar ekran';
  if (nav.deviceMemory && nav.deviceMemory < 2) return 'düşük bellek';
  if (!webglOk()) return 'WebGL yok';
  return null;
}
const calmMode = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const force = () => /[?&]fx=1/.test(location.search);   // ?fx=1: tanılama için koşulları yok say

/** Tarayıcı kaydırma-zaman çizelgesini (view()) desteklemiyorsa karoların yaklaşıp uzaklaşması JS ile (kaydırmaya bağlı, rAF) yapılır. */
function initTileFlyFallback(): void {
  if (calmMode() || CSS.supports('animation-timeline: view()')) return;
  const tiles = [...document.querySelectorAll<HTMLElement>('.lm__tile')];
  if (!tiles.length) return;
  const ss = (a: number, b: number, x: number) => { const t = Math.min(1, Math.max(0, (x - a) / (b - a))); return t * t * (3 - 2 * t); };
  let ticking = false;
  const update = () => {
    ticking = false;
    const vh = innerHeight;
    for (const el of tiles) {
      const r = el.getBoundingClientRect();
      const v = (vh - r.top) / (vh + r.height);                // 0 → alt kenardan girer, 1 → üst kenardan çıkar
      const k = ss(0, 0.28, v), e = ss(0.72, 1, v);
      el.style.opacity = String(Math.max(0, k * (1 - 0.75 * e)));
      el.style.transform = `translate3d(0, ${(1 - k) * 7 - e * 5}%, ${-240 * (1 - k) - 180 * e}px) scale(${0.9 + 0.1 * k - 0.06 * e})`;
    }
  };
  const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };
  addEventListener('scroll', onScroll, { passive: true }); addEventListener('resize', onScroll); update();
}

export function initCityTransition(): void {
  initTileFlyFallback();
  const canvas = document.querySelector<HTMLCanvasElement>('canvas[data-city-gl]');
  const tiles = [...document.querySelectorAll<HTMLElement>('.lm__tile')];
  if (!canvas || !tiles.length) return;
  // Hareketi azalt: 3B akış hiç çalışmaz; karolar yerinde, içerik düz görünür (erişilebilirlik)
  const reason = force() ? null : calmMode() ? 'hareketi azalt' : skipReason();
  if (reason) { console.info('[city-fx] Three.js akışı atlandı:', reason); return; }
  const blog = document.querySelector<HTMLElement>('[data-city-seen]');
  const io = new IntersectionObserver((entries) => {
    if (!entries.some((e) => e.isIntersecting)) return;
    io.disconnect();
    const run = async () => {
      try {
        const gl = await import('./city-transition.gl');
        await gl.mountCityFlight(canvas, tiles, blog, CITY_FX.dprMax);
        console.info('[city-fx] Three.js 3B akışı etkin');
      } catch (err) {
        console.info('[city-fx] Three.js yüklenemedi:', err);
        document.documentElement.classList.remove('is-city-gl');
        blog?.setAttribute('data-seen', '');
      }
    };
    // Tarayıcı boştayken; en geç 1,2 sn içinde (boşta olmayan sekmelerde bile çalışsın)
    if ('requestIdleCallback' in window) (window as any).requestIdleCallback(run, { timeout: 1200 }); else setTimeout(run, 200);
  }, { rootMargin: CITY_FX.rootMargin });
  io.observe(canvas.closest('section') ?? canvas);
}
