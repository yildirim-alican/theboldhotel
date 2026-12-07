<?php
/** Dil sekmeleri ve "Dil ekle". Beklenen: $langs, $lang, $have (metni olan diller), $base (lang= ile biten adres). */
$shown = $more = [];
foreach ($langs as $l) {
    if ($l['active'] || $l['code'] === $lang || in_array($l['code'], $have, true)) $shown[] = $l;
    else $more[] = $l;
}
$me = TBH\Auth::user();
?>
<div class="langbar">
  <nav class="tabs" aria-label="Sayfanın dilleri"><?php foreach ($shown as $l): ?><a class="<?= $l['code'] === $lang ? 'on' : '' ?>" href="<?= e($base . $l['code']) ?>" <?= $l['code'] === $lang ? 'aria-current="page"' : '' ?>><?= e($l['name']) ?></a><?php endforeach ?></nav>
  <?php if ($more && $me['role'] !== 'translator'): ?>
  <details class="menu langadd"><summary class="btn sm ghost"><?= icon('plus') ?> Dil ekle</summary>
    <div><?php foreach ($more as $l): ?><a class="btn sm ghost" href="<?= e($base . $l['code']) ?>"><?= e($l['name']) ?> <span class="muted">sitede kapalı</span></a><?php endforeach ?></div></details>
  <?php endif ?>
</div>
<?php if (!in_array($lang, array_column(array_filter($langs, fn($l) => $l['active']), 'code'), true)): ?><p class="hint">Bu dil sitede kapalı: kaydettiğiniz metin panelde saklanır, sitede görünmez.</p><?php endif ?>
