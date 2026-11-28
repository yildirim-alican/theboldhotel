// UX katmanı: lightbox (erişilebilir <dialog>, ok tuşları, dokunmatik kaydırma).
// Hepsi ilerleyici geliştirme: JS yoksa site tam çalışır; dokunmatik ve azaltılmış hareket tercihlerinde kapanır.

/** [data-lightbox="grup"] içindeki <img>'ler; ←/→/Esc, odak yönetimi, ekran okuyucu etiketi. */
export function initLightbox(lang: string) {
  const items = [...document.querySelectorAll<HTMLElement>('[data-lightbox]')];
  if (!items.length) return;
  const tr = lang === 'tr';
  const dlg = document.createElement('dialog');
  dlg.className = 'lb';
  dlg.setAttribute('aria-label', tr ? 'Görsel görüntüleyici' : 'Image viewer');
  dlg.innerHTML = `<div class="lb-top"><span class="lb-count"></span><button type="button" class="lb-btn lb-close" aria-label="${tr ? 'Kapat' : 'Close'}">×</button></div>
    <div class="lb-stage"><button type="button" class="lb-btn lb-prev" aria-label="${tr ? 'Önceki' : 'Previous'}">‹</button><img alt="" /><button type="button" class="lb-btn lb-next" aria-label="${tr ? 'Sonraki' : 'Next'}">›</button></div>
    <p class="lb-cap" aria-live="polite"></p>`;
  document.body.appendChild(dlg);
  const img = dlg.querySelector('img')!, cap = dlg.querySelector('.lb-cap')!, count = dlg.querySelector('.lb-count')!;
  let group: HTMLElement[] = [], i = 0, opener: HTMLElement | null = null;
  const show = (n: number) => {
    i = (n + group.length) % group.length;
    const src = group[i].querySelector('img')!;
    const pic = group[i].querySelector('source[type="image/webp"]')?.getAttribute('srcset')?.split(',').pop()?.trim().split(' ')[0];
    img.src = pic || src.currentSrc || src.src; img.alt = src.alt;
    cap.textContent = src.alt; count.textContent = `${i + 1} / ${group.length}`;
  };
  items.forEach((el) => {
    el.setAttribute('tabindex', '0'); el.setAttribute('role', 'button');
    el.setAttribute('aria-label', `${tr ? 'Büyüt' : 'Enlarge'}: ${el.querySelector('img')?.alt ?? ''}`);
    const open = () => {
      group = items.filter((x) => x.dataset.lightbox === el.dataset.lightbox);
      opener = el; show(group.indexOf(el)); dlg.showModal(); document.documentElement.style.overflow = 'hidden';
      (window as any).dataLayer?.push({ event: 'gallery_open', group: el.dataset.lightbox });
    };
    el.addEventListener('click', open);
    el.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } });
  });
  const close = () => { dlg.close(); };
  dlg.addEventListener('close', () => { document.documentElement.style.overflow = ''; opener?.focus(); });
  dlg.querySelector('.lb-close')!.addEventListener('click', close);
  dlg.querySelector('.lb-prev')!.addEventListener('click', () => show(i - 1));
  dlg.querySelector('.lb-next')!.addEventListener('click', () => show(i + 1));
  dlg.addEventListener('keydown', (e) => { if (e.key === 'ArrowRight') show(document.dir === 'rtl' ? i - 1 : i + 1); if (e.key === 'ArrowLeft') show(document.dir === 'rtl' ? i + 1 : i - 1); });
  dlg.addEventListener('click', (e) => { if (e.target === dlg || e.target === dlg.querySelector('.lb-stage')) close(); });
  // Dokunmatik kaydırma
  let sx = 0;
  dlg.addEventListener('touchstart', (e) => { sx = e.touches[0].clientX; }, { passive: true });
  dlg.addEventListener('touchend', (e) => { const dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) show(dx < 0 ? i + 1 : i - 1); });
}

/** Görsel yumuşak belirme: yalnızca JS varken (.js) gizlenir; yüklenince ya da hata verince görünür olur. */
export function initImages() {
  document.querySelectorAll<HTMLImageElement>('.card__media img, .drift img').forEach((img) => {
    const show = () => img.classList.add('is-loaded');
    if (img.complete) show();
    else { img.addEventListener('load', show, { once: true }); img.addEventListener('error', show, { once: true }); }
  });
}
