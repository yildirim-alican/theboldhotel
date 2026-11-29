// "İstanbul'da nereye?" → Blog geçişinin başlatıcısı (hafif; ana pakette). Three.js yalnızca koşullar uygunsa ve bölüm yaklaşınca yüklenir.
// Plan ve bütçe: docs/anim-istanbul-gecisi.md
export const CITY_FX = { dprMax: 1.5, minViewport: 480, rootMargin: '600px 0px' };

function webglOk(): boolean {
  try {
    const c = document.createElement('canvas');
    return !!(c.getContext('webgl2') || c.getContext('webgl'));
  } catch { return false; }
}

/** Kademeli bozunma: hareketi azalt, veri tasarrufu, dar/zayıf cihaz veya WebGL yoksa Three.js hiç yüklenmez (CSS yolu devrede kalır). */
function shouldSkip(): boolean {
  const nav = navigator as Navigator & { connection?: { saveData?: boolean }; deviceMemory?: number };
  return matchMedia('(prefers-reduced-motion: reduce)').matches
    || !!nav.connection?.saveData
    || innerWidth < CITY_FX.minViewport
    || (!!nav.deviceMemory && nav.deviceMemory < 4)
    || !webglOk();
}

export function initCityTransition(): void {
  const host = document.querySelector<HTMLElement>('[data-city-transition]');
  if (!host) return;
  if (shouldSkip()) { host.hidden = true; return; }
  const blog = document.querySelector<HTMLElement>('[data-city-seen]');
  const io = new IntersectionObserver((entries) => {
    if (!entries.some((e) => e.isIntersecting)) return;
    io.disconnect();
    const run = async () => {
      try {
        const gl = await import('./city-transition.gl');
        gl.mountCityTransition(host, blog, CITY_FX.dprMax);
      } catch {
        host.hidden = true;
        blog?.setAttribute('data-seen', '');
      }
    };
    // Tarayıcı boştayken; en geç 1,2 sn içinde (boşta olmayan sekmelerde bile çalışsın)
    if ('requestIdleCallback' in window) (window as any).requestIdleCallback(run, { timeout: 1200 }); else setTimeout(run, 200);
  }, { rootMargin: CITY_FX.rootMargin });
  io.observe(host);
}
