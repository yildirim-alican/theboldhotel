<?php
use TBH\Auth;
$u = Auth::user();
// [adres, etiket, modül|null]  — null: giriş yapmış herkese açık
$nav = [
    ['/yonetim/', 'Genel bakış', 'dashboard'], ['/yonetim/talepler', 'Talepler', 'leads'], ['/yonetim/sayfalar', 'Sayfalar ve SEO', 'pages'],
    ['/yonetim/odalar', 'Odalar', 'rooms'], ['/yonetim/mekanlar', 'İstanbul simgeleri', 'landmarks'], ['/yonetim/blog', 'Blog', 'posts'], ['/yonetim/medya', 'Medya', 'media'], ['/yonetim/yonlendirmeler', 'Yönlendirmeler', 'redirects'],
    ['/yonetim/404', '404 kayıtları', 'notfound'], ['/yonetim/ai-gorunurluk', 'AI görünürlüğü', 'ai'], ['/yonetim/diller', 'Diller', 'settings'],
    ['/yonetim/ayarlar', 'Ayarlar', 'settings'], ['/yonetim/entegrasyonlar', 'Entegrasyonlar', 'integrations'], ['/yonetim/kanallar', 'Kanallar', 'channels'],
    ['/yonetim/kullanicilar', 'Kullanıcılar', 'users'], ['/yonetim/denetim', 'Denetim izi', 'settings'], ['/yonetim/yayinla', 'Yayınla', 'publish'], ['/yonetim/hesabim', 'Hesabım', null],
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
.shell{display:grid;grid-template-columns:240px 1fr;min-height:100vh}.side{background:var(--marble);color:var(--on-marble);padding:22px 0;position:sticky;top:0;height:100vh;overflow:auto}
.side .brand{padding:0 22px 20px;font:600 12px system-ui;letter-spacing:.22em;color:var(--gold-bright)}.side a{display:block;padding:9px 22px;color:rgba(243,238,226,.82);text-decoration:none;border-left:3px solid transparent;transition:background .15s,color .15s}
.side a:hover{background:rgba(255,255,255,.06);color:#fff}.side a.on{background:var(--marble-high);border-color:var(--gold);color:#fff}.side .me{padding:18px 22px;font-size:13px;color:rgba(243,238,226,.7);border-top:1px solid rgba(243,238,226,.16);margin-top:14px}
.side .me a{padding:0;border:0;display:inline;color:var(--gold-bright)}
main{padding:30px 34px;max-width:1280px}.card{background:var(--paper);border:1px solid var(--line);border-radius:var(--r-card);padding:18px 20px;margin-bottom:18px}
.grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}.stat b{display:block;font:600 30px "Fraunces",Georgia,serif}.stat span{font-size:12px;text-transform:uppercase;letter-spacing:.1em;color:var(--ink-muted)}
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
/* Giriş ekranı */
.bare{min-height:100vh;display:grid;place-items:center;padding:28px 16px;background:radial-gradient(56rem 34rem at 88% 0%,rgba(201,162,74,.22),transparent 70%),radial-gradient(44rem 30rem at 0% 100%,rgba(201,162,74,.10),transparent 70%),var(--marble);color:var(--on-marble)}
.login{inline-size:min(440px,100%);display:grid;gap:22px;justify-items:center}.login .logo{inline-size:min(260px,70%);block-size:auto}.login .logo-fallback{font:700 28px "Fraunces",Georgia,serif;letter-spacing:.06em;color:var(--gold-bright)}
.login .card{inline-size:100%;margin:0;padding:28px 26px;color:var(--ink);border-radius:28px 28px 16px 16px;box-shadow:0 30px 60px -34px rgba(0,0,0,.6)}
.login .card h1{font-size:24px;text-align:center;margin-bottom:6px}.login .lead{margin:0 0 6px;text-align:center;color:var(--ink-muted);font-size:14px}.login .btn{inline-size:100%;padding:12px 18px;text-align:center}
.login .foot{font-size:12px;color:rgba(243,238,226,.7);text-align:center;max-inline-size:34ch}
@media(max-width:860px){.shell{grid-template-columns:1fr}.side{position:static;height:auto}main{padding:18px}}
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
  <nav class="side" aria-label="Panel menüsü">
    <div class="brand">THE BOLD · PANEL</div>
    <?php foreach ($nav as [$href, $label, $mod]): if ($mod !== null && !Auth::can($mod)) continue; ?>
      <a href="<?= e($href) ?>" class="<?= $current === $href || ($href !== '/yonetim/' && str_starts_with((string)$current, $href)) ? 'on' : '' ?>"><?= e($label) ?></a>
    <?php endforeach ?>
    <div class="me"><?= e($u['name'] ?? '') ?> · <?= e($u['role'] ?? '') ?><br><a href="/yonetim/cikis">Çıkış</a></div>
  </nav>
  <main>
    <?php if ($f): ?><div class="flash <?= e($f[0]) ?>" role="status"><?= e($f[1]) ?></div><?php endif ?>
    <?= $content ?>
  </main>
</div>
<?php endif ?>
<script>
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
