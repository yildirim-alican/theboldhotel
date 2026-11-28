<h1>Sayfalar ve SEO</h1>
<table>
  <tr><th>Sayfa</th><th>Şablon</th><th>Diller ve durum</th></tr>
  <?php foreach ($list as $p): ?>
  <tr>
    <td><b><?= e($p['route_key']) ?></b></td><td><?= e($p['template']) ?></td>
    <td class="row"><?php foreach ($langs as $l): $st = null; foreach (explode(',', (string)$p['langs']) as $x) { [$lc, $s] = array_pad(explode(':', $x), 2, null); if ($lc === $l['code']) $st = $s; } ?>
      <a class="pill <?= $st === 'approved' ? 'good' : ($st ? '' : 'bad') ?>" href="/yonetim/sayfalar?key=<?= e($p['route_key']) ?>&lang=<?= e($l['code']) ?>"><?= e($l['code']) ?> <?= e($st ?? 'eksik') ?></a>
    <?php endforeach ?></td>
  </tr>
  <?php endforeach ?>
</table>
<?php if ($issues): ?>
<h2>Kontrol edilmesi gerekenler</h2>
<table><tr><th>Öğe</th><th>Dil</th><th>Sorun</th></tr><?php foreach ($issues as $i): ?><tr><td><?= e($i['k']) ?></td><td><?= e($i['lang']) ?></td><td><?= e($i['msg']) ?></td></tr><?php endforeach ?></table>
<?php endif ?>
