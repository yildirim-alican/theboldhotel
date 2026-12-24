<?php
use TBH\Auth;
$u = Auth::user();
// Menü: başlık => sekmeler [adres, etiket, modül]. Başlık, yetki olan ilk sekmeye gider; diğerleri sayfanın üstünde sekme olur.
$menu = [
    'Genel' => [['/admin/', 'Genel bakış', 'dashboard'], ['/admin/ai-gorunurluk', 'Arama ve yapay zekâ', 'ai']],
    // WhatsApp ile çalışırken rezervasyon kaydı tutulmaz; ekran yalnızca dış bağlantı açıkken görünür
    ...(booking_api() ? ['Rezervasyonlar' => [['/admin/talepler', 'Rezervasyonlar', 'leads']]] : []),
    'Mesajlar' => [['/admin/mesajlar', 'Mesajlar', 'leads']],
    'Site içeriği' => [['/admin/sayfalar', 'Sayfalar', 'pages'], ['/admin/anasayfa', 'Ana sayfa', 'pages'], ['/admin/yapi', 'Menü', 'pages'], ['/admin/sss', 'Sık sorulanlar', 'pages'], ['/admin/medya', 'Görseller', 'media'], ['/admin/mekanlar', 'İstanbul rehberi', 'landmarks'], ['/admin/noktalar', 'Yakın noktalar', 'places']],
    'Blog' => [['/admin/blog', 'Blog', 'posts']],
    'Odalar ve rezervasyon' => [['/admin/odalar', 'Odalar', 'rooms'], ['/admin/olanaklar', 'Olanaklar', 'rooms'], ['/admin/rezervasyon', booking_api() ? 'Rezervasyon sistemi' : 'Rezervasyon', 'channels'], ...(booking_api() ? [['/admin/kanallar', 'Satış kanalları', 'channels']] : [])],
    'Ayarlar' => [['/admin/ayarlar', 'Otel bilgileri', 'settings'], ['/admin/diller', 'Diller', 'settings'], ['/admin/entegrasyonlar', 'Bağlantılar', 'integrations'], ['/admin/kullanicilar', 'Kullanıcılar', 'users'], ['/admin/denetim', 'İşlem geçmişi', 'settings']],
];
$icons = ['Genel' => 'home', 'Rezervasyonlar' => 'inbox', 'Mesajlar' => 'mail', 'Site içeriği' => 'page', 'Blog' => 'blog', 'Odalar ve rezervasyon' => 'bed', 'Ayarlar' => 'gear'];
$current = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$f = flash();
$inbox = $u && Auth::can('leads') ? TBH\Leads::inbox() : null;
$badges = $inbox ? ['Rezervasyonlar' => $inbox['counts']['talepler'], 'Mesajlar' => $inbox['counts']['mesajlar']] : [];
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Panel') ?> · The Bold Kontrol Merkezi</title>
<style>
<?php readfile(__DIR__ . '/panel.css'); ?></style>
</head>
<body>
<?php if (!empty($bare)): ?>
<div class="bare"><div class="login">
  <img class="logo" src="/media/brand/logo/the-bold-hotel-logo-gold.webp" alt="The Bold Hotel" width="260">
  <div class="card"><?php if ($f): ?><div class="flash <?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif ?><?= $content ?></div>
  <p class="foot">Yetkili personel içindir. Giriş denemeleri kaydedilir.</p>
</div></div>
<?php else: ?>
<div class="shell">
  <aside class="side" id="side">
    <a class="brand" href="/admin/" aria-label="Panel ana sayfası"><img src="/media/brand/logo/the-bold-hotel-logo-gold.webp" alt="The Bold Hotel" width="150" height="34"><img class="mini-logo" src="/favicon/icon-192.png" alt="" width="36" height="36"></a>
    <nav id="menu" aria-label="Panel menüsü">
      <?php $tabs = []; $where = ''; foreach ($menu as $group => $items): $items = array_values(array_filter($items, fn($i) => Auth::can($i[2]))); if (!$items) continue;
        $on = false; foreach ($items as [$href]) if ($current === $href || ($href !== '/admin/' && str_starts_with((string)$current, $href . '/'))) { $on = true; $active = $href; }
        if ($on) $where = $group;
        if ($on && count($items) > 1) $tabs = $items; ?>
        <a href="<?= e($items[0][0]) ?>" class="<?= $on ? 'on' : '' ?>" title="<?= e($group) ?>" <?= $on ? 'aria-current="page"' : '' ?>><?= icon($icons[$group]) ?><span class="label"><?= e($group) ?></span><?php if (!empty($badges[$group])): ?><span class="count"><?= (int)$badges[$group] ?></span><?php endif ?></a>
      <?php endforeach ?>
      <a class="back" href="/tr/" title="Siteye dön"><?= icon('external') ?><span class="label">Siteye dön</span></a>
    </nav>
  </aside>
  <button type="button" class="scrim" aria-label="Menüyü kapat" tabindex="-1"></button>
  <div class="col">
  <header class="top">
    <button type="button" class="tool burger" aria-controls="side" aria-expanded="true" aria-label="Menüyü aç veya kapat"><?= icon('menu') ?></button>
    <span class="where"><?= e($where ?: ($title ?? 'Panel')) ?></span>
    <?php if ($inbox): $waiting = $inbox['counts']['talepler']; $unread = $inbox['counts']['mesajlar']; ?>
    <a class="tool" href="/admin/mesajlar" aria-label="Mesajlar: <?= (int)$unread ?> okunmamış" title="Mesajlar"><?= icon('mail') ?><?php if ($unread): ?><span class="count"><?= (int)$unread ?></span><?php endif ?></a>
    <?php if (booking_api()): ?><details class="drop"><summary class="tool" aria-label="Bildirimler: <?= (int)$waiting ?> bekleyen rezervasyon"><?= icon('bell') ?><?php if ($waiting): ?><span class="count"><?= (int)$waiting ?></span><?php endif ?></summary>
      <div><p><b>Rezervasyonlar</b><span class="muted"><?= $waiting ? (int)$waiting . ' rezervasyon bekliyor' : 'Bekleyen rezervasyon yok' ?></span></p>
        <?php foreach ($inbox['latest'] as $n): ?><a href="/admin/talepler?id=<?= (int)$n['id'] ?>"><?= icon('inbox') ?><span><?= e($n['name']) ?><span class="muted"><?= $n['checkin'] ? e(date('d.m', strtotime($n['checkin'])) . ($n['checkout'] ? ' → ' . date('d.m', strtotime($n['checkout'])) : '') . ' · ') : '' ?><?= e(TBH\Labels::when($n['created_at'])) ?></span></span></a><?php endforeach ?>
        <hr><a href="/admin/talepler">Tüm rezervasyonlar</a></div></details><?php endif ?>
    <?php endif ?>
    <details class="drop"><summary class="tool" aria-label="Hesap menüsü"><span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)($u['name'] ?? '?'), 0, 1))) ?></span><span class="name"><?= e($u['name'] ?? '') ?></span></summary>
      <div><p><b><?= e($u['name'] ?? '') ?></b><span class="muted"><?= e(Auth::roles()[$u['role'] ?? ''] ?? '') ?> · <?= e($u['email'] ?? '') ?></span></p>
        <a href="/admin/hesabim"><?= icon('user') ?> Hesabım</a>
        <?php if (Auth::can('settings')): ?><a href="/admin/ayarlar"><?= icon('gear') ?> Otel bilgileri</a><?php endif ?>
        <hr><a href="/admin/cikis"><?= icon('logout') ?> Çıkış</a></div></details>
  </header>
  <main>
    <?php if ($tabs): ?>
    <div class="bar noprint">
      <nav class="tabs" aria-label="Bölüm"><?php foreach ($tabs as [$href, $label]): ?><a href="<?= e($href) ?>" class="<?= $href === $active ? 'on' : '' ?>" <?= $href === $active ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach ?></nav>
    </div>
    <?php endif ?>
    <?php if ($f): ?><div class="flash <?= e($f[0]) ?>" role="status"><?= e($f[1]) ?></div><?php endif ?>
    <?= $content ?>
  </main>
  </div>
</div>
<?php endif ?>
<?php if ($u) require __DIR__ . '/photo_tools.php'; ?>
<script nonce="<?= e(csp_nonce()) ?>">
// Giriş ekranı logosu yüklenemezse (site dosyaları henüz yokken) yazı gösterilir
document.querySelectorAll('.bare .logo').forEach(img => {
  const text = () => img.replaceWith(Object.assign(document.createElement('div'), { className: 'logo-fallback', textContent: 'THE BOLD HOTEL' }));
  img.complete && !img.naturalWidth ? text() : img.addEventListener('error', text);
});
// Yazdır, fotoğraf yükle ve odak noktası (pencerede açılan formlarda da çalışır)
document.addEventListener('click', e => {
  if (e.target.closest('[data-print]')) return print();
  const up = e.target.closest('[data-upload]');
  if (up) return uploadPhotos(up.dataset.upload, () => location.reload());
  const box = e.target.closest('[data-focus]');
  if (!box) return;
  const r = box.getBoundingClientRect(), x = Math.round((e.clientX - r.left) / r.width * 100), y = Math.round((e.clientY - r.top) / r.height * 100);
  box.closest('form').elements.focus.value = x + '% ' + y + '%';
  Object.assign(box.lastElementChild.style, { left: x + '%', top: y + '%' });
});
// Ortak soru penceresi: onay ve tek satır girdi. Esc ve dışına tıklama vazgeçer, odak geldiği yere döner.
const tbhAsk = ({ text, yes = 'Tamam', no = 'Vazgeç', danger = false, input = null }) => new Promise(done => {
  const dlg = Object.assign(document.createElement('dialog'), { className: 'ask' });
  const form = Object.assign(document.createElement('form'), { method: 'dialog' });
  const p = Object.assign(document.createElement('p'), { textContent: text, id: 'ask-text' });
  dlg.setAttribute('aria-labelledby', 'ask-text');
  const field = input === null ? null : Object.assign(document.createElement('input'), { type: 'text', placeholder: input, ariaLabel: text });
  const row = Object.assign(document.createElement('div'), { className: 'row' });
  const cancel = no ? Object.assign(document.createElement('button'), { value: 'no', className: 'btn ghost', textContent: no, formNoValidate: true }) : null;
  const ok = Object.assign(document.createElement('button'), { value: 'yes', className: 'btn ' + (danger ? 'danger' : 'gold'), textContent: yes });
  row.append(...[cancel, ok].filter(Boolean));
  form.append(...[p, field, row].filter(Boolean)); dlg.append(form); document.body.append(dlg);
  // Enter ilk düğmeyi (Vazgeç) çalıştırmasın
  field?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); ok.click(); } });
  dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close('no'); });
  dlg.addEventListener('close', () => { const sure = dlg.returnValue === 'yes'; dlg.remove(); done(field ? (sure ? field.value.trim() : '') : sure); });
  dlg.showModal();
  (field || (danger && cancel) || ok).focus();
});
// data-confirm taşıyan düğme ya da form, onaylanmadan gönderilmez
document.addEventListener('submit', e => {
  const form = e.target, button = e.submitter;
  const text = button?.dataset.confirm || form.dataset.confirm;
  if (!text || form.dataset.sure) { delete form.dataset.sure; return; }
  e.preventDefault(); e.stopPropagation();
  const label = (button?.textContent.trim() || button?.getAttribute('aria-label') || 'Devam et');
  tbhAsk({ text, yes: label, danger: !!button?.classList.contains('danger') }).then(sure => {
    if (!sure) return;
    form.dataset.sure = '1'; form.requestSubmit(button || undefined);
  });
}, true);
// Burger menü: geniş ekranda simge şeridine daralır (tercih hatırlanır), dar ekranda çekmece olarak açılır
(() => {
  const shell = document.querySelector('.shell'), burger = document.querySelector('.burger');
  if (!shell) return;
  const narrow = matchMedia('(max-width: 860px)');
  const saved = (() => { try { return localStorage.getItem('tbh.menu'); } catch { return null; } })();
  shell.classList.toggle('mini', saved ? saved === 'mini' : innerWidth <= 1100);
  const sync = () => burger.setAttribute('aria-expanded', narrow.matches ? shell.classList.contains('open') : !shell.classList.contains('mini'));
  burger.addEventListener('click', () => {
    if (narrow.matches) shell.classList.toggle('open');
    else { const mini = shell.classList.toggle('mini'); try { localStorage.setItem('tbh.menu', mini ? 'mini' : 'full'); } catch {} }
    sync();
  });
  const close = () => { shell.classList.remove('open'); sync(); };
  document.querySelector('.scrim').addEventListener('click', close);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
  narrow.addEventListener('change', close);
  sync();
})();
// Telefonda süzgeç paneli
document.querySelectorAll('.filters__toggle').forEach(b => b.addEventListener('click', () => b.setAttribute('aria-expanded', b.closest('.filters').classList.toggle('open'))));
// Üst şeritteki açılır kutular: dışarı tıklayınca ve Esc ile kapanır, aynı anda biri açık kalır
const closeDrops = except => document.querySelectorAll('details.drop[open]').forEach(d => { if (d !== except) d.open = false; });
document.addEventListener('click', e => closeDrops(e.target.closest('details.drop')));
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDrops(); });
document.querySelectorAll('[data-filter]').forEach(box => box.addEventListener('input', () => {
  const q = box.value.toLocaleLowerCase('tr');
  document.querySelectorAll(box.dataset.filter).forEach(row => { row.hidden = !(row.textContent + [...row.querySelectorAll('input[type=text]')].map(i => i.value).join(' ')).toLocaleLowerCase('tr').includes(q); });
}));
// Başlıktaki kutu listedeki tüm satırları seçer
document.querySelectorAll('[data-check-all]').forEach(all => all.addEventListener('change', () => document.querySelectorAll('input[name="' + all.dataset.checkAll + '"]').forEach(c => { c.checked = all.checked; })));
// Sıralanabilir listeler: oklar veya sürükle bırak
document.querySelectorAll('[data-sortable]').forEach(list => {
  let drag = null;
  list.addEventListener('click', e => { const b = e.target.closest('[data-move]'); if (!b) return; const li = b.closest('li');
    const other = b.dataset.move === '-1' ? li.previousElementSibling : li.nextElementSibling;
    if (other) { b.dataset.move === '-1' ? other.before(li) : other.after(li); b.focus(); } });
  list.addEventListener('dragstart', e => { drag = e.target.closest?.('li') || e.target.parentElement.closest('li'); drag.classList.add('drag'); e.dataTransfer.setData('text/plain', ''); e.dataTransfer.setDragImage(drag, 20, 20); });
  list.addEventListener('dragover', e => { const li = e.target.closest('li'); if (!drag || !li) return; e.preventDefault();
    if (li !== drag) { const r = li.getBoundingClientRect(); (list.dataset.sortable === 'grid' ? e.clientX < r.left + r.width / 2 : e.clientY < r.top + r.height / 2) ? li.before(drag) : li.after(drag); } });
  list.addEventListener('dragend', () => { drag?.classList.remove('drag'); drag = null; });
});
// Fotoğraf seçici: <select data-photo> yerine küçük resimli, aranabilir pencere
const photoPicker = sel => {
  const btn = Object.assign(document.createElement('button'), { type: 'button', className: 'picker-btn' });
  const dlg = Object.assign(document.createElement('dialog'), { className: 'picker' });
  dlg.setAttribute('aria-label', 'Fotoğraf seç');
  dlg.innerHTML = '<div class="head"><input type="search" class="search" placeholder="Fotoğraf ara" aria-label="Fotoğraf ara"><span class="row"><button type="button" class="btn sm" data-up>Fotoğraf yükle</button><button type="button" class="btn sm ghost" data-close>Kapat</button></span></div><div class="picker-grid"></div>';
  const grid = dlg.querySelector('.picker-grid'), search = dlg.querySelector('input');
  const label = () => { const o = sel.selectedOptions[0]; btn.replaceChildren();
    if (o?.dataset.thumb) btn.append(Object.assign(new Image(), { src: o.dataset.thumb, alt: '' }));
    btn.append(o?.dataset.thumb ? o.textContent + ' · değiştir' : sel.options[0].textContent); };
  const fill = () => grid.replaceChildren(...[...sel.options].filter(o => o.textContent.toLocaleLowerCase('tr').includes(search.value.toLocaleLowerCase('tr'))).map(o => {
    const b = Object.assign(document.createElement('button'), { type: 'button' }); b.setAttribute('aria-pressed', o.value === sel.value);
    if (o.dataset.thumb) b.append(Object.assign(new Image(), { src: o.dataset.thumb, alt: '', loading: 'lazy' }));
    b.append(o.textContent);
    b.addEventListener('click', () => { sel.value = o.value; dlg.close(); label(); sel.dispatchEvent(new Event('change')); label(); });
    return b; }));
  btn.addEventListener('click', () => { search.value = ''; fill(); dlg.showModal(); });
  search.addEventListener('input', fill);
  dlg.querySelector('[data-close]').addEventListener('click', () => dlg.close());
  // Yüklenen fotoğraf listeye eklenir ve hemen seçilir
  dlg.querySelector('[data-up]').addEventListener('click', () => { dlg.close(); uploadPhotos(sel.closest('[data-photos]')?.dataset.area || document.querySelector('h1')?.textContent || 'Otel', r => {
    const o = new Option(r.alt, r.id); o.dataset.thumb = r.thumb; sel.add(o); sel.value = r.id; label(); sel.dispatchEvent(new Event('change')); label(); }); });
  sel.hidden = true; sel.after(btn); document.body.append(dlg); label();
};
document.querySelectorAll('select[data-photo]').forEach(photoPicker);
// Pencerede düzenleme: data-modal bağlantısının sayfasındaki [data-modal-form] açılır; JS yoksa normal sayfa olarak çalışır
document.addEventListener('click', async e => {
  const link = e.target.closest('a[data-modal]');
  if (!link || e.ctrlKey || e.metaKey || e.shiftKey) return;
  e.preventDefault();
  const page = new DOMParser().parseFromString(await (await fetch(link.href)).text(), 'text/html');
  const form = page.querySelector('[data-modal-form]');
  if (!form) { location.href = link.href; return; }
  const dlg = Object.assign(document.createElement('dialog'), { className: 'sheet' });
  dlg.append(document.adoptNode(form)); document.body.append(dlg);
  dlg.querySelectorAll('select[data-photo]').forEach(photoPicker);
  let dirty = false;
  dlg.addEventListener('input', () => { dirty = true; });
  const leave = async () => { if (!dirty || await tbhAsk({ text: 'Kaydedilmemiş değişiklikler silinsin mi?', yes: 'Sil ve kapat', no: 'Düzenlemeye dön', danger: true })) dlg.close(); };
  dlg.querySelector('[data-close]')?.addEventListener('click', ev => { ev.preventDefault(); leave(); });
  dlg.addEventListener('cancel', ev => { if (dirty) { ev.preventDefault(); leave(); } });
  // Açınca okundu sayılan kayıtlarda liste kapanışta tazelenir
  dlg.addEventListener('close', () => { form.hasAttribute('data-refresh') ? location.reload() : dlg.remove(); });
  dlg.showModal();
});
// Satıra tıklamak düzenlemeyi açar (düğme, bağlantı ve kutular kendi işini yapar)
document.addEventListener('click', e => {
  if (e.target.closest('a,button,input,select,textarea,label,summary,.grip')) return;
  const row = e.target.closest('[data-row], main tr, .sortable li');
  row?.querySelector('[data-edit]')?.click();
});
document.querySelectorAll('[data-edit]').forEach(a => a.closest('tr, li')?.setAttribute('data-row', ''));
// Rehber: yerler gruplar arasında sürüklenir; gizli alan adı bulunduğu gruba göre güncellenir
(() => {
  let drag = null;
  document.querySelectorAll('.places').forEach(list => {
    list.addEventListener('dragstart', e => { drag = e.target.closest('li'); drag.classList.add('drag'); e.stopPropagation(); e.dataTransfer.setData('text/plain', ''); });
    list.addEventListener('dragover', e => { if (!drag) return; e.preventDefault(); e.stopPropagation();
      const li = e.target.closest('.places li');
      if (!li) list.append(drag); else if (li !== drag) { const r = li.getBoundingClientRect(); e.clientX < r.left + r.width / 2 ? li.before(drag) : li.after(drag); } });
    list.addEventListener('dragend', e => { e.stopPropagation(); if (!drag) return; drag.classList.remove('drag');
      drag.querySelector('input[type=hidden]').name = 'items[' + drag.closest('.places').dataset.group + '][]';
      drag.closest('form').dispatchEvent(new Event('change')); drag = null; });
  });
})();
// Telefonda tablolar kart görünümüne geçer: her hücre sütun başlığını etiket olarak taşır
document.querySelectorAll('main table').forEach(t => {
  const head = [...t.querySelectorAll('tr')].find(r => r.querySelector('th'));
  if (!head || t.classList.contains('facts') || t.classList.contains('crm')) return;
  const names = [...head.cells].map(c => c.textContent.trim()); head.classList.add('th'); t.classList.add('stack');
  t.querySelectorAll('tr').forEach(r => { if (r !== head) [...r.cells].forEach((c, i) => { if (names[i] && !c.classList.contains('acts')) c.dataset.label = names[i]; }); });
});
// Kaydedilmemiş değişiklik uyarısı ve Ctrl+S: yalnızca kaydet çubuğu olan formlarda
document.querySelectorAll('form').forEach(form => {
  if (!form.querySelector('.actions')) return;
  let dirty = false;
  const mark = () => { dirty = true; };
  form.addEventListener('input', mark); form.addEventListener('change', mark);
  form.addEventListener('click', e => { if (e.target.closest('[data-move]')) mark(); });
  form.addEventListener('submit', () => { dirty = false; });
  addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
});
document.addEventListener('keydown', e => {
  if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 's') return;
  const form = document.activeElement?.closest('form') || document.querySelector('main form .actions')?.closest('form');
  const button = form?.querySelector('.actions .btn');
  if (button) { e.preventDefault(); button.click(); }
});
// Canlı karakter sayaçları: data-count="title|description"
document.querySelectorAll('[data-count]').forEach(el => {
  const out = document.getElementById(el.id + '-c'); const kind = el.dataset.count;
  const upd = () => { const v = el.value, n = [...v].length, cjk = /[぀-ヿ㐀-鿿가-힯]/.test(v);
    const [a, b] = kind === 'title' ? (cjk ? [20, 32] : [50, 60]) : (cjk ? [60, 90] : [140, 160]);
    out.textContent = n + ' karakter (hedef ' + a + '–' + b + ')'; out.classList.toggle('bad', n < a || n > b);
    const p = document.getElementById('serp-' + kind); if (p) p.textContent = v; };
  el.addEventListener('input', upd); upd();
});
</script>
</body>
</html>
