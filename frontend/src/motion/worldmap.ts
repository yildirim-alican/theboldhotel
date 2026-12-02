// Dünya haritası: parçalardaki İstanbul fotoğrafları rastgele, birbirini tekrarlamadan değişir (çapraz geçiş).
// İlk fotoğraflar harita görünmeye yaklaşınca (400 px önce) yüklenir; JS yoksa ya da hareket azaltılmışsa ilk fotoğraflar sabit kalır.

export function initWorldMap(root: HTMLElement | null) {
  if (!root) return;
  const nav = navigator as any;
  const lowData = nav.connection?.saveData || /(^|-)2g$/.test(nav.connection?.effectiveType || '');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const pool: Record<string, string> = JSON.parse(root.dataset.pool || '{}');
  const ids = Object.keys(pool);
  const pieces = [...root.querySelectorAll<SVGGElement>('[data-piece]')];

  // Dar ekranda harita yatay kaydırılır; İstanbul'un bulunduğu bölge ortada açılır
  const sc = root.querySelector<HTMLElement>('.wm__scroll');
  const pin = root.querySelector<SVGGraphicsElement>('.wm__pin');
  if (sc && pin) requestAnimationFrame(() => { const vb = (pin.ownerSVGElement as SVGSVGElement).viewBox.baseVal; sc.scrollLeft = (pin.transform.baseVal[0].matrix.e / vb.width) * sc.scrollWidth - sc.clientWidth / 2; });

  let loaded = false;
  const loadFirst = () => {
    if (loaded) return;
    loaded = true;
    // Ekrana en yakın parçalardan başlayarak kademeli: tarayıcıyı aynı anda onlarca istekle boğmaz
    pieces.forEach((g, i) => {
      const img = g.querySelector<SVGImageElement>('.wm__img.is-on')!;
      setTimeout(() => img.dataset.src && img.setAttribute('href', img.dataset.src), i * 25);
    });
  };

  const shown = new Map<SVGGElement, string>();
  pieces.forEach((g) => shown.set(g, g.querySelector<SVGImageElement>('.wm__img.is-on')!.dataset.id!));
  const canSwap = !lowData && !reduced && ids.length > pieces.length + 2;

  const preload = (url: string) => new Promise<void>((res) => { const i = new Image(); i.decoding = 'async'; i.onload = () => res(); i.onerror = () => res(); i.src = url; });
  let last: SVGGElement | null = null, timer = 0, visible = false, busy = false;
  const swap = async () => {
    if (busy) return;
    busy = true;
    const gs = pieces.filter((g) => g !== last);
    const g = gs[Math.floor(Math.random() * gs.length)];
    const inUse = new Set(shown.values());
    const free = ids.filter((id) => !inUse.has(id));
    const id = free[Math.floor(Math.random() * free.length)];
    const on = g.querySelector<SVGImageElement>('.wm__img.is-on')!;
    const off = g.querySelector<SVGImageElement>('.wm__img:not(.is-on)')!;
    await preload(pool[id]);
    off.setAttribute('href', pool[id]);
    off.dataset.id = id;
    on.after(off); // yeni fotoğraf eskinin üstüne biner; eskisi yenisi tamamen görününce kapanır
    requestAnimationFrame(() => off.classList.add('is-on'));
    setTimeout(() => on.classList.remove('is-on'), 1400);
    shown.set(g, id);
    last = g;
    busy = false;
  };
  const start = () => { if (canSwap && !timer && visible && !document.hidden) timer = window.setInterval(swap, 1700); };
  const stop = () => { clearInterval(timer); timer = 0; };
  new IntersectionObserver(([e]) => {
    visible = e.isIntersecting;
    if (e.isIntersecting || e.boundingClientRect.top < innerHeight + 400) loadFirst();
    visible ? start() : stop();
  }, { rootMargin: '400px' }).observe(root);
  document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
}
