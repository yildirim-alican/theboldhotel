// Küre içindeki fotoğraflar: kara parçalarında rastgele, birbirini tekrarlamayan değişim (çapraz geçiş).
// İlerleyici geliştirme: JS yoksa / hareketi azalt açıksa ilk fotoğraflar sabit kalır. Görünmezken ve sekme gizliyken durur.

export function initGlobe(root: HTMLElement | null) {
  if (!root) return;
  const nav = navigator as any;
  if (nav.connection?.saveData || /(^|-)2g$/.test(nav.connection?.effectiveType || '')) return;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const pool: Record<string, string> = JSON.parse(root.dataset.pool || '{}');
  const ids = Object.keys(pool);
  const groups = [...root.querySelectorAll<SVGGElement>('[data-region]')];
  if (ids.length < groups.length + 2) return;

  // İlk fotoğraflar küre görünmeye yaklaşınca yüklenir
  let loaded = false;
  const loadFirst = () => { if (loaded) return; loaded = true; groups.forEach((g) => { const i = g.querySelector<SVGImageElement>('.g-img.is-on')!; if (i.dataset.src) i.setAttribute('href', i.dataset.src); }); };

  const shown = new Map<SVGGElement, string>();
  groups.forEach((g) => shown.set(g, g.querySelector<SVGImageElement>('.g-img.is-on')!.dataset.id!));

  const preload = (url: string) => new Promise<void>((res) => { const i = new Image(); i.onload = () => res(); i.onerror = () => res(); i.src = url; });
  let last: SVGGElement | null = null, timer = 0, visible = false, busy = false;

  const swap = async () => {
    if (busy) return;
    busy = true;
    // Bölge: bir öncekinden farklı, rastgele; fotoğraf: şu an hiçbir bölgede görünmeyen, rastgele
    const gs = groups.filter((g) => g !== last);
    const g = gs[Math.floor(Math.random() * gs.length)];
    const inUse = new Set(shown.values());
    const free = ids.filter((id) => !inUse.has(id));
    const id = free[Math.floor(Math.random() * free.length)];
    const [on, off] = [g.querySelector<SVGImageElement>('.g-img.is-on')!, g.querySelector<SVGImageElement>('.g-img:not(.is-on)')!];
    await preload(pool[id]);
    off.setAttribute('href', pool[id]);
    off.dataset.id = id;
    off.classList.add('is-on');
    on.classList.remove('is-on');
    shown.set(g, id);
    last = g;
    busy = false;
  };

  const start = () => { if (!timer && visible && !document.hidden) { timer = window.setInterval(swap, 2300); } };
  const stop = () => { clearInterval(timer); timer = 0; };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (e.isIntersecting || e.boundingClientRect.top < innerHeight + 400) loadFirst(); if (!reduced) (visible ? start() : stop()); }, { rootMargin: '400px' }).observe(root);
  if (!reduced) document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
}
