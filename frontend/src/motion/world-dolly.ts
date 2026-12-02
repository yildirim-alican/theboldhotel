// Haritada Türkiye'ye (ya da "İstanbul'a yaklaş" düğmesine) tıklanınca: tam ekran katmanda dünyadan The Bold Hotel'e sinematik yaklaşma.
// Three.js yalnızca bu etkileşimde dinamik olarak yüklenir. WebGL yoksa ya da veri tasarrufu açıksa doğrudan Konum sayfasına gidilir.
// Hareketi azalt açıkken animasyon oynatılmaz; son kare (otel çevresi) ve kart gösterilir. Esc ya da Kapat ile çıkılır, Atla ile sona sarılır.

export function initWorldDolly(root: HTMLElement | null) {
  if (!root) return;
  const dlg = root.querySelector<HTMLDialogElement>('[data-wz]');
  const triggers = [...root.querySelectorAll<SVGElement | HTMLElement>('[data-wz-open]')];
  if (!dlg || !triggers.length) return;
  const stage = dlg.querySelector<HTMLElement>('[data-wz-stage]')!;
  const cap = dlg.querySelector<HTMLElement>('[data-wz-cap]')!;
  const card = dlg.querySelector<HTMLElement>('[data-wz-card]')!;
  const skip = dlg.querySelector<HTMLElement>('[data-wz-skip]')!;
  const caps: string[] = JSON.parse(root.dataset.caps || '[]');
  const fallbackHref = dlg.querySelector<HTMLAnchorElement>('.wz__links .link')?.href;
  let run: { skip(): void; dispose(): void } | null = null;
  let busy = false;

  const webgl = () => { try { const c = document.createElement('canvas'); return !!(c.getContext('webgl2') || c.getContext('webgl')); } catch { return false; } };
  const lowData = () => { const n = navigator as any; return !!n.connection?.saveData || /(^|-)2g$/.test(n.connection?.effectiveType || ''); };

  const close = () => { run?.dispose(); run = null; card.hidden = true; skip.hidden = false; cap.textContent = ''; if (dlg.open) dlg.close(); busy = false; };
  dlg.addEventListener('cancel', (e) => { e.preventDefault(); close(); });
  dlg.querySelector('[data-wz-close]')!.addEventListener('click', close);
  skip.addEventListener('click', () => run?.skip());

  const open = async () => {
    if (busy) return;
    if (!webgl() || lowData()) { if (fallbackHref) location.href = fallbackHref; return; }
    busy = true;
    card.hidden = true; skip.hidden = false; cap.textContent = caps[0] ?? '';
    dlg.showModal();
    try {
      const gl = await import('./world-dolly.gl');
      // Haritada o an görünen fotoğraflar: animasyondaki dünya dokusu da aynısını kullanır (süreklilik)
      const grid = [...root.querySelectorAll<SVGGElement>('[data-piece]')].map((g) => {
        const [c, r] = g.dataset.piece!.split('-').map(Number);
        const top = [...g.querySelectorAll<SVGImageElement>('.wm__img')].find((i) => i.dataset.top);
        return { c, r, href: top?.getAttribute('href') || '' };
      }).filter((g) => g.href);
      const cw = 1000 / 8, ch = (root.querySelector('svg')!.viewBox.baseVal.height) / 6;
      run = await gl.playDolly({
        stage,
        photoUrl: root.dataset.photo || '',
        grid: grid.map((g) => ({ x: g.c * cw, y: g.r * ch, href: g.href })),
        onCaption: (i) => { const t = caps[i] ?? ''; if (cap.textContent !== t) cap.textContent = t; },
        onDone: () => { card.hidden = false; skip.hidden = true; cap.textContent = caps[3] ?? ''; },
        instant: matchMedia('(prefers-reduced-motion: reduce)').matches,
        dprMax: 2,
      });
      if (!dlg.open) run.dispose();
    } catch (err) {
      console.info('[world-dolly] Three.js yüklenemedi:', err);
      close();
      if (fallbackHref) location.href = fallbackHref;
    }
  };

  triggers.forEach((t) => {
    t.addEventListener('click', open);
    t.addEventListener('keydown', (e) => { const k = (e as KeyboardEvent).key; if (k === 'Enter' || k === ' ') { e.preventDefault(); open(); } });
  });
}
