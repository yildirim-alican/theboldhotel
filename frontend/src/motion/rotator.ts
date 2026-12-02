// Ana başlıktaki değişen kelimeler: tek satırlık slogan, her yuva kelimenin kendi genişliğine uyar (kelimeler arası boşluk hep eşit kalır).
// İlerleyici geliştirme: JS yoksa ya da "hareketi azalt" açıksa HTML'deki ilk kelimeler sabit kalır.
// Kurallar: yalnızca transform/opacity canlandırılır; sekme gizliyken ve hero görünmezken durur; kelime çiftleri uyumlu seçilir (data-bans).

export function initRotator(root: HTMLElement | null) {
  if (!root || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const slots = [...root.querySelectorAll<HTMLElement>('[data-rot]')];
  if (!slots.length) return;
  const words = slots.map((s) => JSON.parse(s.dataset.words || '[]') as string[]);
  if (words.some((w) => w.length < 2)) return;
  const bans: string[][] = JSON.parse(root.dataset.bans || '[]');
  const cur = words.map((w) => w[0]);

  // Ölçüm için gizli hayalet: slotla aynı yazı tipinde, görünmez, genişliği içeriğine göre
  const ghost = document.createElement('span');
  ghost.className = 'rot__w rot__ghost';
  ghost.setAttribute('aria-hidden', 'true');
  // Genişlik em cinsinden tutulur: başlık boyutu kapsayıcıya göre değişse de kelime genişlikleri orantılı kalır
  const width = (slot: HTMLElement, w: string) => {
    // Hayalet yalnızca ölçüm sırasında DOM'dadır (başlığın metnini kirletmez)
    ghost.textContent = w;
    slot.appendChild(ghost);
    const fs = parseFloat(getComputedStyle(slot).fontSize) || 16;
    const px = ghost.getBoundingClientRect().width;
    ghost.remove();
    return +((px + 1) / fs).toFixed(3);
  };

  const measure = () => {
    root.setAttribute('data-rot-on', '');
    // Tek satıra sığma oranı: en uzun kelimelerle başlığın em cinsinden genişliği (--r)
    slots.forEach((s, i) => { s.style.transition = 'none'; s.style.width = Math.max(...words[i].map((w) => width(s, w))) + 'em'; });
    const fs = parseFloat(getComputedStyle(root).fontSize) || 16;
    root.style.setProperty('--r', (root.getBoundingClientRect().width / fs).toFixed(2));
    slots.forEach((s, i) => { s.style.width = width(s, cur[i]) + 'em'; });
    requestAnimationFrame(() => slots.forEach((s) => { s.style.transition = ''; }));
  };

  const ready = (document as any).fonts?.ready ?? Promise.resolve();
  ready.then(() => {
    measure();
    const compatible = (cand: string, i: number) => !bans.some(([x, y]) => cur.some((c, j) => j !== i && ((c === x && cand === y) || (c === y && cand === x))));
    const change = (i: number) => {
      const pool = words[i].filter((w) => w !== cur[i] && compatible(w, i));
      if (!pool.length) return;
      const next = pool[Math.floor(Math.random() * pool.length)];
      const slot = slots[i];
      const old = slot.querySelector<HTMLElement>('.rot__w:not(.rot__ghost):not(.is-out)');
      const nw = document.createElement('span');
      nw.className = 'rot__w is-in';
      nw.textContent = next;
      slot.appendChild(nw);
      slot.style.width = width(slot, next) + 'em';
      if (old) { old.classList.add('is-out'); const gone = () => old.remove(); old.addEventListener('animationend', gone, { once: true }); setTimeout(gone, 900); }
      nw.addEventListener('animationend', () => nw.classList.remove('is-in'), { once: true });
      cur[i] = next;
    };

    let turn = 0, timer = 0, visible = true;
    const tick = () => { change(turn % slots.length); turn++; };
    const start = () => { if (!timer && visible && !document.hidden) timer = window.setInterval(tick, 2600); };
    const stop = () => { clearInterval(timer); timer = 0; };
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; visible ? start() : stop(); }, { threshold: 0.2 }).observe(root);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
    start();
  });
}
