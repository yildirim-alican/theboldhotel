<?php
use TBH\Auth;
$u = Auth::user();
$nav = [
    ['/yonetim/', 'Genel bakış', 'dashboard'], ['/yonetim/talepler', 'Talepler', 'leads'], ['/yonetim/sayfalar', 'Sayfalar ve SEO', 'pages'],
    ['/yonetim/odalar', 'Odalar', 'rooms'], ['/yonetim/blog', 'Blog', 'posts'], ['/yonetim/medya', 'Medya', 'media'], ['/yonetim/yonlendirmeler', 'Yönlendirmeler', 'redirects'],
    ['/yonetim/404', '404 kayıtları', 'notfound'], ['/yonetim/ai-gorunurluk', 'AI görünürlüğü', 'ai'], ['/yonetim/diller', 'Diller', 'settings'],
    ['/yonetim/ayarlar', 'Ayarlar', 'settings'], ['/yonetim/entegrasyonlar', 'Entegrasyonlar', 'integrations'], ['/yonetim/kanallar', 'Kanallar', 'channels'], ['/yonetim/denetim', 'Denetim izi', 'settings'], ['/yonetim/yayinla', 'Yayınla', 'publish'],
];
$current = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$f = flash();
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title><?= e($title ?? 'Panel') ?> · The Bold Kontrol Merkezi</title>
<style>
:root{--ink:#17130f;--ink2:#2a231c;--ivory:#f6efe3;--sand:#e7d8be;--gold:#c8a04a;--amber:#e9b44c;--bronze:#8a6538;--line:#ddd0b8;--ok:#4f7a5a;--err:#a8433a;--warn:#b07a1a}
*{box-sizing:border-box}body{margin:0;font:15px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif;background:#faf6ef;color:var(--ink)}
a{color:var(--bronze)}h1{font:400 28px/1.2 Georgia,serif;margin:0 0 16px}h2{font:600 16px/1.3 system-ui;margin:24px 0 10px;text-transform:uppercase;letter-spacing:.08em;color:var(--bronze)}
.shell{display:grid;grid-template-columns:230px 1fr;min-height:100vh}.side{background:var(--ink);color:var(--ivory);padding:20px 0;position:sticky;top:0;height:100vh;overflow:auto}
.side .brand{padding:0 20px 18px;font:600 13px system-ui;letter-spacing:.2em;color:var(--gold)}.side a{display:block;padding:9px 20px;color:#e8dcc6;text-decoration:none;border-left:3px solid transparent}
.side a:hover,.side a.on{background:var(--ink2);border-color:var(--gold);color:#fff}.side .me{padding:18px 20px;font-size:13px;color:#b8a88f;border-top:1px solid #3a3027;margin-top:12px}
main{padding:28px 32px;max-width:1280px}.card{background:#fff;border:1px solid var(--line);padding:18px 20px;margin-bottom:18px}
.grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))}.stat b{display:block;font:400 30px Georgia,serif}.stat span{font-size:12px;text-transform:uppercase;letter-spacing:.1em;color:#6b5b48}
table{width:100%;border-collapse:collapse;background:#fff}th,td{text-align:left;padding:8px 10px;border-bottom:1px solid var(--line);vertical-align:top;font-size:14px}th{font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#6b5b48;background:#fbf7f0}
label{display:block;font-weight:600;font-size:13px;margin:12px 0 4px}input[type=text],input[type=url],input[type=email],input[type=password],input[type=number],input[type=date],select,textarea{width:100%;padding:9px 10px;border:1px solid var(--line);font:inherit;background:#fff}
textarea{min-height:90px}.btn{display:inline-block;padding:9px 16px;border:1px solid var(--ink);background:var(--ink);color:var(--ivory);font:600 13px system-ui;letter-spacing:.06em;cursor:pointer;text-decoration:none}
.btn.gold{background:var(--gold);border-color:var(--gold);color:var(--ink)}.btn.ghost{background:transparent;color:var(--ink)}.btn.sm{padding:5px 10px;font-size:12px}
.flash{padding:10px 14px;margin-bottom:16px;border-left:4px solid var(--ok);background:#eef5ef}.flash.err{border-color:var(--err);background:#f8ecea}.flash.warn{border-color:var(--warn);background:#fbf3e3}
.pill{display:inline-block;padding:1px 8px;font-size:12px;border-radius:10px;background:var(--sand)}.pill.bad{background:#f3d6d1}.pill.good{background:#d8e8da}
.counter{font-size:12px;color:#6b5b48}.counter.bad{color:var(--err);font-weight:700}.muted{color:#6b5b48;font-size:13px}.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.serp{font-family:arial,sans-serif;max-width:600px;padding:12px;border:1px dashed var(--line);background:#fff}.serp .t{color:#1a0dab;font-size:19px;line-height:1.3}.serp .u{color:#006621;font-size:13px}.serp .d{color:#4d5156;font-size:14px}
.bare{display:grid;place-items:center;min-height:100vh;background:var(--ink)}.bare .card{width:min(420px,92vw)}code{background:#f3ece0;padding:1px 5px}
@media(max-width:860px){.shell{grid-template-columns:1fr}.side{position:static;height:auto}main{padding:18px}}
</style>
</head>
<body>
<?php if (!empty($bare)): ?>
<div class="bare"><div class="card"><?php if ($f): ?><div class="flash <?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif ?><?= $content ?></div></div>
<?php else: ?>
<div class="shell">
  <nav class="side" aria-label="Panel menüsü">
    <div class="brand">THE BOLD · PANEL</div>
    <?php foreach ($nav as [$href, $label, $mod]): if (!Auth::can($mod)) continue; ?>
      <a href="<?= e($href) ?>" class="<?= $current === $href || ($href !== '/yonetim/' && str_starts_with((string)$current, $href)) ? 'on' : '' ?>"><?= e($label) ?></a>
    <?php endforeach ?>
    <div class="me"><?= e($u['name'] ?? '') ?> · <?= e($u['role'] ?? '') ?><br><a href="/yonetim/cikis" style="padding:0;border:0;color:var(--gold)">Çıkış</a></div>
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
