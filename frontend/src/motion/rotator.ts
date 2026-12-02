// Ana başlıktaki değişen kelimeler: tek satırlık slogan, her yuva kelimenin kendi genişliğine uyar (kelimeler arası boşluk hep eşit kalır).
// İlerleyici geliştirme: JS yoksa ya da "hareketi azalt" açıksa HTML'deki ilk kelimeler sabit kalır.
// Kurallar: yalnızca transform/opacity canlandırılır; sekme gizliyken ve hero görünmezken durur; kelime çiftleri uyumlu seçilir (data-bans).

export function initRotator(root: HTMLElement | null) {
  if (!root || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const slots = [...root.querySelectorAll<HTMLElement>('[data-rot]')];
  if (!slots.length) return;
  const words = slots.map((s) => JSON.parse(s.dataset.words || '[]') as string[]);
  if (slots.length !== 2 || words.some((w) => w.length < 2)) return;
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
    // Tüm varyantlar: iki yuvanın kelime çarpımından yasaklı çiftler çıkarılır (N = |A|·|B| − yasaklar).
    // Seçim "karıştırılmış torba": her tur her geçerli çift tam bir kez, rastgele sırayla gösterilir (her varyantın olasılığı eşit, 1/N);
    // torba bitince yeniden karıştırılır, döngü sonsuz sürer. Ardışık iki çiftte iki kelime de değişir.
    const banned = (x: string, y: string) => bans.some(([p, q]) => (x === p && y === q) || (x === q && y === p));
    const all: [number, number][] = [];
    words[0].forEach((_, a) => words[1].forEach((_, b) => { if (!banned(words[0][a], words[1][b])) all.push([a, b]); }));
    const shuffle = <T,>(arr: T[]) => { for (let i = arr.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [arr[i], arr[j]] = [arr[j], arr[i]]; } return arr; };
    let bag: [number, number][] = shuffle(all.slice());
    let at: [number, number] = [0, 0];
    const nextPair = () => {
      let k = bag.findIndex(([a, b]) => a !== at[0] && b !== at[1]);
      if (k < 0) { bag = bag.concat(shuffle(all.slice())); k = bag.findIndex(([a, b]) => a !== at[0] && b !== at[1]); }
      if (k < 0) return null;
      return bag.splice(k, 1)[0];
    };
    (window as any).__rotVariants = { total: all.length, probability: 1 / all.length };

    // Bir kelime yukarı çıkarken öteki aşağı iner; yön her turda rastgele belirlenir
    const swapWord = (i: number, next: string, dir: 1 | -1) => {
      const slot = slots[i];
      const old = slot.querySelector<HTMLElement>('.rot__w:not(.rot__ghost):not(.is-out)');
      const nw = document.createElement('span');
      nw.className = 'rot__w is-in';
      nw.textContent = next;
      nw.style.setProperty('--dy', `${55 * dir}%`);
      slot.appendChild(nw);
      slot.style.width = width(slot, next) + 'em';
      if (old) { old.style.setProperty('--dy', `${55 * dir}%`); old.classList.add('is-out'); const gone = () => old.remove(); old.addEventListener('animationend', gone, { once: true }); setTimeout(gone, 900); }
      nw.addEventListener('animationend', () => nw.classList.remove('is-in'), { once: true });
      cur[i] = next;
    };
    const change = () => {
      const p = nextPair();
      if (!p) return;
      const dir = Math.random() < 0.5 ? 1 : -1;
      swapWord(0, words[0][p[0]], dir);
      swapWord(1, words[1][p[1]], (dir * -1) as 1 | -1);
      at = p;
    };

    let timer = 0, visible = true;
    const tick = change;
    const start = () => { if (!timer && visible && !document.hidden) timer = window.setInterval(tick, 3200); };
    const stop = () => { clearInterval(timer); timer = 0; };
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; visible ? start() : stop(); }, { threshold: 0.2 }).observe(root);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
    start();
  });
}
