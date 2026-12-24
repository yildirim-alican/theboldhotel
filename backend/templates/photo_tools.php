<?php /** Panelin ortak fotoğraf araçları: bölüm yöneticisi, kırpma ve yükleme penceresi. layout.php içinden bir kez çağrılır. */ ?>
<style>
.pm__grid{display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(min(160px,45%),1fr));list-style:none;margin:10px 0;padding:0}
.pm__grid li{position:relative;border-radius:var(--r);overflow:hidden;cursor:grab;background:var(--soft)}.pm__grid li.drag{opacity:.4}
.pm__grid img{display:block;width:100%;height:auto;aspect-ratio:3/2;object-fit:cover}
.pm[data-cover] .pm__grid li:first-child{grid-column:span 2;grid-row:span 2}.pm[data-cover] .pm__grid li:first-child img{height:100%}
.pm[data-cover] .pm__grid li:first-child::after{content:"Kapak";position:absolute;top:6px;left:6px;background:var(--gold);color:var(--ink);font:600 var(--f-xs) system-ui;padding:2px 8px;border-radius:999px}
.pm__acts{position:absolute;inset:auto 4px 4px auto;display:flex;gap:4px}.pm__acts button{width:30px;height:30px;border:0;border-radius:6px;background:rgba(255,255,255,.93);cursor:pointer;font:600 var(--f-lg)/1 system-ui;color:var(--ink)}
.pm .row .picker-btn{width:auto;padding:5px 12px;border-style:solid;font:600 var(--f-sm) system-ui}
dialog.up{width:min(720px,94vw);max-height:92dvh;border:0;border-radius:var(--r-card);padding:18px 20px;background:var(--paper)}dialog.up::backdrop{background:rgba(28,33,39,.6)}dialog.up h2{margin:0}
.up canvas{display:block;max-width:100%;max-height:44dvh;margin:10px auto;border-radius:var(--r);cursor:move;touch-action:none;background:var(--soft)}
</style>
<script nonce="<?= e(csp_nonce()) ?>">
(() => {
  const token = <?= json_encode(csrf_token()) ?>;
  // Kırp → adlandır → yükle. Dosyalar sırayla işlenir; küçültme tarayıcıda yapılır, konum gibi gizli bilgiler silinir.
  window.uploadPhotos = (area, done) => {
    const pick = Object.assign(document.createElement('input'), { type: 'file', multiple: true, accept: 'image/jpeg,image/png,image/webp' });
    pick.onchange = () => step([...pick.files], 0);
    pick.click();
    async function step(files, i) {
      if (i >= files.length) return;
      let bmp;
      try { bmp = await createImageBitmap(files[i], { imageOrientation: 'from-image' }); }
      catch { await tbhAsk({ text: files[i].name + ': dosya açılamadı. JPG, PNG veya WebP seçin.', no: null }); return step(files, i + 1); }
      const dlg = Object.assign(document.createElement('dialog'), { className: 'up' });
      dlg.innerHTML = `<form><h2></h2><canvas></canvas>
        <div class="fields"><div><label>Kırpma oranı<select name="ratio"><option value="1.5">Yatay 3:2 (önerilen)</option><option value="1.7778">Geniş 16:9</option><option value="1.3333">4:3</option><option value="1">Kare</option><option value="0">Kırpma yok</option></select></label></div>
        <div><label>Yakınlaştır<input type="range" name="zoom" min="1" max="3" step="0.05" value="1" style="width:100%"></label></div>
        <div><label>Dosya adı (isteğe bağlı)<input type="text" name="fname" maxlength="40" placeholder="yatak, banyo, manzara"></label></div></div>
        <label>Fotoğrafta ne görünüyor? (Türkçe, en az 4 kelime)<input type="text" name="alt_tr" required maxlength="250"></label>
        <label>İngilizce açıklama (isteğe bağlı)<input type="text" name="alt_en" maxlength="250"></label>
        <p class="hint">Kadrajı görüntüyü sürükleyerek ayarlayın. Yalnızca kullanım hakkı sizde olan fotoğrafları yükleyin.</p>
        <p class="hint" role="status"></p>
        <div class="actions"><button type="submit" class="btn gold">Yükle</button><button type="button" class="btn ghost" data-skip>Atla</button></div></form>`;
      dlg.querySelector('h2').textContent = area + (files.length > 1 ? ` · ${i + 1}/${files.length}` : '');
      const form = dlg.querySelector('form'), cv = dlg.querySelector('canvas'), state = dlg.querySelector('[role=status]');
      let cx = .5, cy = .5, box;
      const draw = () => {
        const ratio = +form.ratio.value || bmp.width / bmp.height;
        const w = Math.min(bmp.width, bmp.height * ratio) / +form.zoom.value, h = w / ratio;
        const x = Math.max(0, Math.min(bmp.width - w, cx * bmp.width - w / 2)), y = Math.max(0, Math.min(bmp.height - h, cy * bmp.height - h / 2));
        box = { x, y, w, h };
        cv.width = Math.min(960, Math.round(w)); cv.height = Math.round(cv.width / ratio);
        cv.getContext('2d').drawImage(bmp, x, y, w, h, 0, 0, cv.width, cv.height);
      };
      form.ratio.onchange = form.zoom.oninput = draw;
      cv.onpointerdown = e => { cv.setPointerCapture(e.pointerId); let px = e.clientX, py = e.clientY;
        cv.onpointermove = m => { const k = box.w / cv.clientWidth; cx = (box.x + box.w / 2 - (m.clientX - px) * k) / bmp.width; cy = (box.y + box.h / 2 - (m.clientY - py) * k) / bmp.height; px = m.clientX; py = m.clientY; draw(); };
        cv.onpointerup = () => cv.onpointermove = null; };
      const next = () => { dlg.close(); dlg.remove(); step(files, i + 1); };
      dlg.querySelector('[data-skip]').onclick = next;
      form.onsubmit = async e => {
        e.preventDefault();
        if (box.w < 800) { state.textContent = 'Kırpılan alan çok küçük (en az 800 piksel genişlik). Yakınlaştırmayı azaltın.'; return; }
        const button = form.querySelector('[type=submit]'); button.disabled = true; state.textContent = 'Yükleniyor…';
        const k = Math.min(1, 2400 / Math.max(box.w, box.h));
        const out = Object.assign(document.createElement('canvas'), { width: Math.round(box.w * k), height: Math.round(box.h * k) });
        const g = out.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, out.width, out.height); g.drawImage(bmp, box.x, box.y, box.w, box.h, 0, 0, out.width, out.height);
        let blob, quality = .86;
        do { blob = await new Promise(r => out.toBlob(r, 'image/jpeg', quality)); quality -= .12; } while (blob.size > 1.8e6 && quality > .4);
        const data = new FormData();
        for (const [key, v] of Object.entries({ _csrf: token, action: 'upload', ajax: '1', area, name: form.fname.value, alt_tr: form.alt_tr.value, alt_en: form.alt_en.value })) data.append(key, v);
        data.append('photo', blob, 'foto.jpg');
        try {
          const res = await (await fetch('/admin/medya', { method: 'POST', body: data })).json();
          if (!res.ok) throw new Error(res.error);
          done(res); next();
        } catch (err) { state.textContent = err instanceof SyntaxError ? 'Yüklenemedi; sayfayı yenileyip yeniden deneyin.' : err.message; button.disabled = false; }
      };
      document.body.append(dlg); dlg.showModal(); draw();
    }
  };
  // Bölüm fotoğrafları: sırala, çıkar, ekle. Sıra, gizli alanların sayfadaki sırasıdır.
  document.querySelectorAll('[data-photos]').forEach(box => {
    const list = box.querySelector('ul'), changed = () => box.closest('form')?.dispatchEvent(new Event('change', { bubbles: true }));
    const add = (id, src, alt) => {
      if ([...list.querySelectorAll('input')].some(x => x.value === id)) return;
      const li = document.createElement('li'); li.draggable = true;
      li.append(Object.assign(new Image(), { src, alt, title: alt }), Object.assign(document.createElement('input'), { type: 'hidden', name: box.dataset.name, value: id }));
      li.insertAdjacentHTML('beforeend', '<span class="pm__acts"><button type="button" data-pm="-1" aria-label="Öne al">‹</button><button type="button" data-pm="1" aria-label="Geriye al">›</button><button type="button" data-pm="0" aria-label="Bu bölümden çıkar">×</button></span>');
      list.append(li); changed();
    };
    list.addEventListener('click', e => { const b = e.target.closest('[data-pm]'); if (!b) return; const li = b.closest('li'), d = +b.dataset.pm;
      if (!d) li.remove(); else if (d < 0) li.previousElementSibling?.before(li); else li.nextElementSibling?.after(li); changed(); });
    let drag = null;
    list.addEventListener('dragstart', e => { drag = e.target.closest('li'); drag.classList.add('drag'); e.dataTransfer.setData('text/plain', ''); });
    list.addEventListener('dragover', e => { if (!drag) return; e.preventDefault(); const li = e.target.closest('li'); if (!li || li === drag) return;
      const all = [...list.children]; all.indexOf(li) < all.indexOf(drag) ? li.before(drag) : li.after(drag); });
    list.addEventListener('dragend', () => { drag?.classList.remove('drag'); drag = null; changed(); });
    box.querySelector('[data-pm-upload]')?.addEventListener('click', () => uploadPhotos(box.dataset.area, r => add(r.id, r.thumb, r.alt)));
    const pick = box.querySelector('[data-pm-add]');
    pick?.addEventListener('change', () => { const o = pick.selectedOptions[0]; if (o?.value) add(o.value, o.dataset.thumb, o.textContent); pick.value = ''; });
  });
})();
</script>
