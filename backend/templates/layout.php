<?php
use TBH\Auth;
$u = Auth::user();
// Menü: başlık => sekmeler [adres, etiket, modül]. Başlık, yetki olan ilk sekmeye gider; diğerleri sayfanın üstünde sekme olur.
$menu = [
    'Özet' => [['/admin/', 'Özet', 'dashboard']],
    'Talepler' => [['/admin/talepler', 'Talepler', 'leads']],
    'Site içeriği' => [['/admin/sayfalar', 'Sayfalar', 'pages'], ['/admin/yapi', 'Menü ve sıralama', 'pages'], ['/admin/sss', 'Sık sorulanlar', 'pages'], ['/admin/medya', 'Görseller', 'media'], ['/admin/mekanlar', 'İstanbul simgeleri', 'landmarks']],
    'Blog' => [['/admin/blog', 'Blog ve kampanyalar', 'posts']],
    'Odalar ve rezervasyon' => [['/admin/odalar', 'Odalar', 'rooms'], ['/admin/rezervasyon', 'Rezervasyon sistemi', 'channels'], ['/admin/kanallar', 'Satış kanalları', 'channels']],
    'Site sağlığı' => [['/admin/saglik', 'Rapor', 'dashboard'], ['/admin/404', 'Bulunamayan sayfalar', 'notfound'], ['/admin/yonlendirmeler', 'Yönlendirmeler', 'redirects'], ['/admin/ai-gorunurluk', 'Arama ve yapay zekâ', 'ai']],
    'Ayarlar' => [['/admin/ayarlar', 'Otel bilgileri', 'settings'], ['/admin/diller', 'Diller', 'settings'], ['/admin/entegrasyonlar', 'Bağlantılar', 'integrations'], ['/admin/kullanicilar', 'Kullanıcılar', 'users'], ['/admin/denetim', 'İşlem geçmişi', 'settings']],
];
$current = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$f = flash();
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Panel') ?> · The Bold Kontrol Merkezi</title>
<style>
/* Panel tasarımı: ön yüzle aynı "Konak" paleti (taş yüzey, mermer yeşili yapı, tek altın vurgu). Tek dosya: paylaşımlı hosting'de ek istek yok. */
:root{--stone:#f6f2ea;--stone-low:#efe9de;--stone-high:#e6dfd0;--paper:#fcfaf6;--marble:#1e3530;--marble-high:#2a4640;--ink:#1c2127;--ink-muted:#5a5346;--gold:#c9a24a;--gold-bright:#ddbd6c;--on-marble:#f3eee2;--line:rgba(28,33,39,.14);--line-strong:rgba(28,33,39,.32);--ok:#2f6b4b;--err:#a23b32;--warn:#8a5a12;--r:10px;--r-card:16px}
*{box-sizing:border-box}body{margin:0;font:15px/1.55 "Instrument Sans",system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--stone);color:var(--ink);-webkit-font-smoothing:antialiased}
a{color:var(--marble);text-underline-offset:.2em}h1{font:600 30px/1.1 "Fraunces",Georgia,"Iowan Old Style",serif;letter-spacing:-.02em;margin:0 0 16px}h2{font:600 12px/1.3 system-ui;margin:26px 0 10px;text-transform:uppercase;letter-spacing:.12em;color:var(--ink-muted)}
:focus-visible{outline:2px solid var(--ink);outline-offset:2px;box-shadow:0 0 0 5px var(--gold);border-radius:6px}
.shell{display:grid;grid-template-columns:240px minmax(0,1fr);min-height:100vh}.side{background:var(--marble);color:var(--on-marble);padding:22px 0;position:sticky;top:0;height:100vh;overflow:auto}
.side .brand{padding:0 22px 20px;font:600 12px system-ui;letter-spacing:.22em;color:var(--gold-bright)}.side a{display:block;padding:9px 22px;color:rgba(243,238,226,.82);text-decoration:none;border-left:3px solid transparent;transition:background .15s,color .15s}
.side a:hover{background:rgba(255,255,255,.06);color:#fff}.side a.on{background:var(--marble-high);border-color:var(--gold);color:#fff}.side .me{padding:18px 22px;font-size:13px;color:rgba(243,238,226,.7);border-top:1px solid rgba(243,238,226,.16);margin-top:14px}
.side .me a{padding:0;border:0;display:inline;color:var(--gold-bright)}
main{padding:30px 34px;max-width:1280px}.card{background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card);padding:18px 20px;margin-bottom:18px}
.grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr))}.stat b{display:block;font:600 30px "Fraunces",Georgia,serif}.stat span{font-size:12px;text-transform:uppercase;letter-spacing:.1em;color:var(--ink-muted)}
table{width:100%;border-collapse:separate;border-spacing:0;background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card);overflow:hidden}th,td{text-align:left;padding:9px 12px;border-bottom:1px solid var(--line);vertical-align:top;font-size:14px}tr:last-child td{border-bottom:0}th{font-size:12px;text-transform:uppercase;letter-spacing:.07em;color:var(--ink-muted);background:var(--stone-low)}
label{display:block;font-weight:600;font-size:13px;margin:12px 0 4px}input[type=text],input[type=url],input[type=email],input[type=password],input[type=number],input[type=date],select,textarea{width:100%;padding:9px 11px;border:1px solid var(--line-strong);border-radius:var(--r);background:#fff;font:inherit;color:inherit}
input:hover,select:hover,textarea:hover{border-color:var(--ink)}textarea{min-height:90px}
.btn{display:inline-block;padding:9px 18px;border:1px solid var(--ink);border-radius:999px;background:var(--ink);color:var(--on-marble);font:600 13px system-ui;letter-spacing:.04em;cursor:pointer;text-decoration:none;transition:opacity .15s,background .15s}.btn:hover{opacity:.88}
.btn.gold{background:var(--gold);border-color:var(--gold);color:var(--ink)}.btn.ghost{background:transparent;color:var(--ink)}.btn.ghost:hover{background:rgba(28,33,39,.06);opacity:1}.btn.sm{padding:5px 12px;font-size:12px}
.flash{padding:11px 15px;margin-bottom:16px;border-left:4px solid var(--ok);border-radius:var(--r);background:#e9f1ec}.flash.err{border-color:var(--err);background:#f6e8e5}.flash.warn{border-color:var(--warn);background:#f7efde}
.pill{display:inline-block;padding:1px 9px;font-size:12px;border-radius:999px;background:var(--stone-high)}.pill.bad{background:#f1d5d0}.pill.good{background:#d6e7dc}
.counter{font-size:12px;color:var(--ink-muted)}.counter.bad{color:var(--err);font-weight:700}.muted{color:var(--ink-muted);font-size:13px}.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.serp{font-family:arial,sans-serif;max-width:600px;padding:12px;border:1px dashed var(--line-strong);background:#fff;border-radius:var(--r)}.serp .t{color:#1a0dab;font-size:19px;line-height:1.3}.serp .u{color:#006621;font-size:13px}.serp .d{color:#4d5156;font-size:14px}
code{background:var(--stone-low);padding:1px 6px;border-radius:6px}
h3{font-size:13px;margin:14px 0 4px}.side nav .group{margin:16px 0 4px;padding:0 22px;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:rgba(243,238,226,.5)}
.side .brand{display:flex;justify-content:space-between;align-items:center}.burger{display:none;background:none;border:1px solid rgba(243,238,226,.4);color:var(--on-marble);border-radius:999px;padding:5px 14px;cursor:pointer}
main>*{min-width:0}.topbar{display:flex;justify-content:flex-end;gap:16px;align-items:center;margin-bottom:14px;font-size:13px}
.head{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:12px}.head h1,.head h2{margin:0}.head p{margin:4px 0 0}.card>h2:first-child,.card>.head h2{margin-top:0}
.crumb{margin:0;font-size:13px}.split{display:grid;gap:18px;grid-template-columns:minmax(0,3fr) minmax(0,2fr);align-items:start}
a.stat{text-decoration:none;color:inherit}a.stat:hover{border-color:var(--gold)}.pill.warn{background:#f4e4bd}a.pill{text-decoration:none;color:inherit}
.tabs{display:flex;gap:4px;flex-wrap:wrap;border-bottom:1px solid var(--line);margin-bottom:18px}.tabs a{padding:8px 14px;text-decoration:none;border-bottom:3px solid transparent}.tabs a.on{border-color:var(--gold);font-weight:600}
.checks{list-style:none;margin:0 0 18px;padding:0;background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card)}.checks li{display:flex;gap:12px;align-items:center;padding:11px 16px;border-bottom:1px solid var(--line)}.checks li:last-child{border:0}.checks li>div{flex:1}.checks b,.checks .muted{display:block}.checks .pill{min-width:64px;text-align:center}.checks.flat{border:0;margin:0}.checks.flat li{padding:10px 0}
.plain{list-style:none;margin:0;padding:0}.plain li{padding:4px 0}.child{padding-left:30px}.search{max-width:280px;padding:9px 14px;border:1px solid var(--line-strong);border-radius:999px;font:inherit;margin-bottom:12px}
.bars{display:flex;align-items:flex-end;gap:4px;height:90px}.bars i{flex:1;background:var(--gold);border-radius:4px 4px 0 0}
.hint{margin:4px 0 0;font-size:12px;color:var(--ink-muted)}details{margin-top:12px}summary{cursor:pointer;font-size:13px;font-weight:600}
label.check{display:flex;gap:8px;align-items:center;font-weight:400}.checkgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));column-gap:14px}
.thumbs{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));margin-top:10px}.thumbs img{width:100%;height:auto;aspect-ratio:3/2;object-fit:cover;border-radius:var(--r)}.thumbs input[type=number]{width:70px;padding:4px 8px}
.actions{position:sticky;bottom:0;background:linear-gradient(transparent,var(--stone) 35%);padding:14px 0;margin:0}.card .actions{background:linear-gradient(transparent,var(--paper) 35%)}
.toolbar{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:6px}.editor{min-height:340px;max-height:65vh;overflow:auto;padding:12px 16px;border:1px solid var(--line-strong);border-radius:var(--r);background:#fff}.editor img{max-width:220px;border-radius:var(--r)}.editor h2{text-transform:none;letter-spacing:0;font-size:20px;color:var(--ink)}
@media print{.side,.noprint{display:none!important}.shell{display:block}main{padding:0;max-width:none}body{background:#fff}}
.split.even{grid-template-columns:repeat(2,minmax(0,1fr))}.side nav>a{padding:12px 22px;font-weight:500}
.sortable{list-style:none;margin:10px 0;padding:0}.sortable li{display:flex;gap:10px;align-items:center;padding:9px 12px;margin-bottom:6px;background:var(--paper);border:1px solid var(--line);border-radius:var(--r)}.sortable li.drag{opacity:.5;border-style:dashed}
.sortable .grow{flex:1;min-width:0}.sortable .grow b,.sortable .grow .muted{display:block}.sortable li>label.check{flex:1;margin:0}.grip{cursor:grab;color:var(--ink-muted)}
.sortable img,.noimg{width:96px;height:64px;object-fit:cover;border-radius:8px;flex:none}.noimg{display:grid;place-items:center;background:var(--stone-low);font-size:11px;color:var(--ink-muted)}
.picker-btn{display:flex;gap:10px;align-items:center;padding:8px 12px;border:1px dashed var(--line-strong);border-radius:var(--r);background:#fff;cursor:pointer;font:inherit;text-align:left;width:100%}.picker-btn img{width:96px;height:64px;object-fit:cover;border-radius:8px}
.toolbar .picker-btn{width:auto;padding:5px 12px;border:1px solid var(--ink);border-radius:999px;font:600 12px system-ui}
dialog.picker{width:min(920px,94vw);max-height:86vh;border:0;border-radius:var(--r-card);padding:18px;background:var(--paper)}dialog.picker::backdrop{background:rgba(28,33,39,.55)}
.picker-grid{display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(150px,1fr))}.picker-grid button{padding:4px;border:2px solid transparent;border-radius:var(--r);background:none;cursor:pointer;font-size:11px;color:var(--ink-muted)}.picker-grid button:hover,.picker-grid button[aria-pressed=true]{border-color:var(--gold)}.picker-grid img{width:100%;aspect-ratio:3/2;object-fit:cover;border-radius:8px;display:block}
.thumbs.sortable{margin:10px 0}.thumbs.sortable li{display:block;padding:6px;margin:0;cursor:grab}.thumbs.sortable img{width:100%;height:auto}.thumbs.sortable li:has(input:not(:checked)){opacity:.55}
.toolbar{position:sticky;top:0;z-index:2;background:var(--paper);padding:6px 0}.toolbar .sep{width:1px;background:var(--line);margin:0 4px}
/* Giriş ekranı */
.bare{min-height:100vh;display:grid;place-items:center;padding:28px 16px;background:radial-gradient(56rem 34rem at 88% 0%,rgba(201,162,74,.22),transparent 70%),radial-gradient(44rem 30rem at 0% 100%,rgba(201,162,74,.10),transparent 70%),var(--marble);color:var(--on-marble)}
.login{inline-size:min(440px,100%);display:grid;gap:22px;justify-items:center}.login .logo{inline-size:min(260px,70%);block-size:auto}.login .logo-fallback{font:700 28px "Fraunces",Georgia,serif;letter-spacing:.06em;color:var(--gold-bright)}
.login .card{inline-size:100%;margin:0;padding:28px 26px;color:var(--ink);border-radius:28px 28px 16px 16px;box-shadow:0 30px 60px -34px rgba(0,0,0,.6)}
.login .card h1{font-size:24px;text-align:center;margin-bottom:6px}.login .lead{margin:0 0 6px;text-align:center;color:var(--ink-muted);font-size:14px}.login .btn{inline-size:100%;padding:12px 18px;text-align:center}
.login .foot{font-size:12px;color:rgba(243,238,226,.7);text-align:center;max-inline-size:34ch}
@media(max-width:860px){.shell{grid-template-columns:1fr;align-content:start}.side{position:static;height:auto;padding:14px 0}.side .brand{padding-bottom:0}.burger{display:block}.side nav{display:none}.side nav.open{display:block}main{padding:16px;min-width:0}.split,.split.even{grid-template-columns:minmax(0,1fr)}.sortable li{flex-wrap:wrap}table{display:block;overflow-x:auto}.checks li{flex-wrap:wrap}}
@media (prefers-reduced-motion:reduce){*{transition:none!important}}
</style>
</head>
<body>
<?php if (!empty($bare)): ?>
<div class="bare"><div class="login">
  <img class="logo" src="/media/brand/logo/the-bold-hotel-logo-gold.webp" alt="The Bold Hotel" width="260" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'logo-fallback',textContent:'THE BOLD HOTEL'}))">
  <div class="card"><?php if ($f): ?><div class="flash <?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif ?><?= $content ?></div>
  <p class="foot">Yetkili personel içindir. Giriş denemeleri kaydedilir.</p>
</div></div>
<?php else: ?>
<div class="shell">
  <aside class="side">
    <div class="brand"><span>THE BOLD · PANEL</span><button type="button" class="burger" aria-expanded="false" aria-controls="menu">Menü</button></div>
    <nav id="menu" aria-label="Panel menüsü">
      <?php $tabs = []; foreach ($menu as $group => $items): $items = array_values(array_filter($items, fn($i) => Auth::can($i[2]))); if (!$items) continue;
        $on = false; foreach ($items as [$href]) if ($current === $href || ($href !== '/admin/' && str_starts_with((string)$current, $href . '/'))) { $on = true; $active = $href; }
        if ($on && count($items) > 1) $tabs = $items; ?>
        <a href="<?= e($items[0][0]) ?>" class="<?= $on ? 'on' : '' ?>" <?= $on ? 'aria-current="page"' : '' ?>><?= e($group) ?></a>
      <?php endforeach ?>
      <div class="me"><?= e($u['name'] ?? '') ?><br><a href="/admin/hesabim">Hesabım</a> · <a href="/admin/cikis">Çıkış</a></div>
    </nav>
  </aside>
  <main>
    <div class="topbar noprint"><a href="<?= e(TBH\Labels::site('/')) ?>" target="_blank" rel="noopener">Siteyi görüntüle ↗</a><?php if (Auth::can('publish')): ?><a class="btn sm gold" href="/admin/yayinla">Yayınla</a><?php endif ?></div>
    <?php if ($f): ?><div class="flash <?= e($f[0]) ?>" role="status"><?= e($f[1]) ?></div><?php endif ?>
    <?php if ($tabs): ?><nav class="tabs noprint" aria-label="Bölüm"><?php foreach ($tabs as [$href, $label]): ?><a href="<?= e($href) ?>" class="<?= $href === $active ? 'on' : '' ?>" <?= $href === $active ? 'aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach ?></nav><?php endif ?>
    <?= $content ?>
  </main>
</div>
<?php endif ?>
<script>
// Mobil menü ve liste arama
document.querySelector('.burger')?.addEventListener('click', e => e.currentTarget.setAttribute('aria-expanded', document.getElementById('menu').classList.toggle('open')));
document.querySelectorAll('[data-filter]').forEach(box => box.addEventListener('input', () => {
  const q = box.value.toLocaleLowerCase('tr');
  document.querySelectorAll(box.dataset.filter).forEach(row => { row.hidden = !(row.textContent + [...row.querySelectorAll('input[type=text]')].map(i => i.value).join(' ')).toLocaleLowerCase('tr').includes(q); });
}));
// Sıralanabilir listeler: oklar veya sürükle bırak
document.querySelectorAll('[data-sortable]').forEach(list => {
  let drag = null;
  list.addEventListener('click', e => { const b = e.target.closest('[data-move]'); if (!b) return; const li = b.closest('li');
    const other = b.dataset.move === '-1' ? li.previousElementSibling : li.nextElementSibling;
    if (other) { b.dataset.move === '-1' ? other.before(li) : other.after(li); b.focus(); } });
  list.addEventListener('dragstart', e => { drag = e.target.closest('li'); drag.classList.add('drag'); });
  list.addEventListener('dragover', e => { const li = e.target.closest('li'); if (!drag || !li) return; e.preventDefault();
    if (li !== drag) { const r = li.getBoundingClientRect(); (list.dataset.sortable === 'grid' ? e.clientX < r.left + r.width / 2 : e.clientY < r.top + r.height / 2) ? li.before(drag) : li.after(drag); } });
  list.addEventListener('dragend', () => { drag?.classList.remove('drag'); drag = null; });
});
// Fotoğraf seçici: <select data-photo> yerine küçük resimli, aranabilir pencere
document.querySelectorAll('select[data-photo]').forEach(sel => {
  const btn = Object.assign(document.createElement('button'), { type: 'button', className: 'picker-btn' });
  const dlg = Object.assign(document.createElement('dialog'), { className: 'picker' });
  dlg.setAttribute('aria-label', 'Fotoğraf seç');
  dlg.innerHTML = '<div class="head"><input type="search" class="search" placeholder="Fotoğraf ara" aria-label="Fotoğraf ara"><span class="row"><a href="/admin/medya" target="_blank">Yeni fotoğraf yükle ↗</a><button type="button" class="btn sm ghost" data-close>Kapat</button></span></div><div class="picker-grid"></div>';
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
  sel.hidden = true; sel.after(btn); document.body.append(dlg); label();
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
