// Dünya haritası: parçalardaki İstanbul fotoğrafları sürekli, rastgele ve birbirini tekrarlamadan değişir (çapraz geçiş).
// Kurallar: (1) her parçanın fotoğrafı, parçanın ekranda kapladığı boyuta ve ekran yoğunluğuna uygun çözünürlükte istenir (bulanıklık yok);
// (2) yeni fotoğraf yüklenip çözülmeden gösterilmez, eskisi yenisi tamamen görününce kapanır (boş parça yok);
// (3) harita, ilk fotoğrafların tamamı hazır olunca açılır (yarım dolu görüntü yok).
// JS yoksa ya da veri tasarrufu / azaltılmış hareket açıksa değişim yapılmaz; ilk fotoğraflar sabit kalır.

const VARIANTS = [480, 960, 1600];
const COVER = 1.5; // fotoğraflar yatay 3:2 varsayılır; "slice" ile kapladığı için gereken genişlik yüksekliğin 1.5 katını da aşabilir

export function initWorldMap(root: HTMLElement | null) {
  if (!root) return;
  const nav = navigator as any;
  const lowData = nav.connection?.saveData || /(^|-)2g$/.test(nav.connection?.effectiveType || '');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const pool: Record<string, string> = Object.fromEntries([...root.querySelectorAll<HTMLElement>('[data-pool-id]')].map((e) => [e.dataset.poolId!, e.dataset.poolBase!]));
  const ids = Object.keys(pool);
  const svg = root.querySelector('svg')!;
  const pieces = [...root.querySelectorAll<SVGGElement>('[data-piece]')];

  // Parçanın ihtiyaç duyduğu en küçük yeterli çözünürlük
  const widthFor = (g: SVGGElement) => {
    const k = svg.getBoundingClientRect().width / 1000;
    const need = Math.max(+g.dataset.w! * k, +g.dataset.h! * k * COVER) * Math.min(devicePixelRatio || 1, 2) * 1.25;
    return VARIANTS.find((v) => v >= need) ?? VARIANTS[VARIANTS.length - 1];
  };
  const urlFor = (id: string, g: SVGGElement) => `${pool[id]}-${widthFor(g)}.webp`;
  const load = (url: string) => new Promise<boolean>((res) => {
    const i = new Image();
    i.decoding = 'async';
    i.src = url;
    i.decode().then(() => res(true), () => res(false));
  });

  const onImg = (g: SVGGElement) => { const l = [...g.querySelectorAll<SVGImageElement>('.wm__img')]; return l.find((i) => i.dataset.top) ?? l[0]; };
  const shown = new Map<SVGGElement, string>();
  pieces.forEach((g) => shown.set(g, onImg(g).dataset.id!));

  let started = false;
  const first = async () => {
    if (started) return;
    started = true;
    await Promise.race([
      Promise.all(pieces.map(async (g) => {
        const img = onImg(g), url = urlFor(img.dataset.id!, g);
        await load(url);
        img.setAttribute('href', url);
      })),
      new Promise((r) => setTimeout(r, 6000)),
    ]);
    root.classList.add('is-ready');
    start();
  };

  const canSwap = !lowData && !reduced && ids.length > pieces.length;
  const fadeEnd = new Map<SVGGElement, number>();
  let last: SVGGElement | null = null, timer = 0, visible = false, busy = false;
  const swap = async () => {
    if (busy) return;
    busy = true;
    try {
      const now = performance.now();
      const gs = pieces.filter((g) => g !== last && now > (fadeEnd.get(g) ?? 0));
      if (!gs.length) return;
      const g = gs[Math.floor(Math.random() * gs.length)];
      const inUse = new Set(shown.values());
      const free = ids.filter((id) => !inUse.has(id));
      const id = free[Math.floor(Math.random() * free.length)];
      const url = urlFor(id, g);
      if (!(await load(url))) return; // yüklenemeyen fotoğraf gösterilmez; eskisi kalır
      // Hücrede iki katman vardır: üstteki görünen, alttaki eski. Alttaki yeni fotoğrafı alır, üste çıkar ve 0→1 belirir;
      // eski katman hiç gizlenmez (yeni tamamen görünene dek altta opak kalır), bu yüzden hücre bir an bile boş görünmez.
      const [under, over] = (() => { const l = [...g.querySelectorAll<SVGImageElement>('.wm__img')]; return l[0].dataset.top ? [l[1], l[0]] : [l[0], l[1]]; })();
      under.setAttribute('href', url);
      under.dataset.id = id;
      under.style.transition = 'none';
      under.style.opacity = '0';
      over.removeAttribute('data-top');
      over.after(under);
      under.dataset.top = '1';
      void under.getBoundingClientRect();
      under.style.transition = 'opacity 1.1s var(--ease-in-out)';
      under.style.opacity = '1';
      fadeEnd.set(g, now + 1300);
      shown.set(g, id);
      last = g;
    } finally { busy = false; }
  };
  const start = () => { if (canSwap && started && !timer && visible && !document.hidden) timer = window.setInterval(swap, 1100); };
  const stop = () => { clearInterval(timer); timer = 0; };

  // Harita görünmeye yaklaşınca (500 px önce) yüklenir; görünmezken değişim durur
  new IntersectionObserver(([e]) => {
    visible = e.isIntersecting;
    if (e.isIntersecting || e.boundingClientRect.top < innerHeight + 500) first();
    visible ? start() : stop();
  }, { rootMargin: '500px' }).observe(root);
  document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

  // Pencere büyürse (ör. döndürme, yeniden boyutlandırma) görünen fotoğraflar daha yüksek çözünürlüğe yükseltilir
  let rz = 0;
  addEventListener('resize', () => {
    clearTimeout(rz);
    rz = window.setTimeout(() => pieces.forEach(async (g) => {
      const img = onImg(g), url = urlFor(img.dataset.id!, g);
      if (!started || img.getAttribute('href') === url) return;
      const cur = +(img.getAttribute('href')!.match(/-(\d+)\.webp$/)?.[1] ?? 0), next = widthFor(g);
      if (next > cur && (await load(url))) img.setAttribute('href', url);
    }), 300);
  }, { passive: true });
}
