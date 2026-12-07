<?php
$levels = ['ok' => ['İyi', 'good'], 'warn' => ['Dikkat', 'warn'], 'bad' => ['Sorun', 'bad']];
$groups = [];
foreach ($checks as $c) $groups[$c['group']][] = $c;
$tally = array_count_values(array_column($checks, 'level'));
?>
<header class="head"><div><h1>Site sağlığı</h1><p class="muted">Rapor tarihi: <?= date('d.m.Y H:i') ?></p></div>
  <div class="row noprint"><a class="btn ghost" href="?indir=1">Raporu indir</a><button class="btn ghost" type="button" onclick="print()">Yazdır</button></div></header>
<?php require __DIR__ . '/tabs_health.php'; ?>
<div class="grid">
  <div class="card stat"><b><?= $score ?>/100</b><span>Genel puan</span></div>
  <div class="card stat"><b><?= (int)($tally['ok'] ?? 0) ?></b><span>Sorunsuz</span></div>
  <div class="card stat"><b><?= (int)($tally['warn'] ?? 0) ?></b><span>Dikkat</span></div>
  <div class="card stat"><b><?= (int)($tally['bad'] ?? 0) ?></b><span>Sorun</span></div>
</div>
<section class="card">
  <div class="head"><h2>Yayındaki siteyi ölç</h2><a class="btn sm gold noprint" href="?olc=1">Şimdi ölç</a></div>
  <?php if ($probe === null): ?><p class="muted">Sayfaların açılıp açılmadığını ve yanıt süresini kontrol eder.</p>
  <?php elseif (!$probe): ?><p class="muted">Site adresi tanımlı değil.</p>
  <?php else: ?><table><tr><th>Sayfa</th><th>Durum</th><th>Yanıt süresi</th></tr>
    <?php foreach ($probe as $p): ?><tr><td><?= e($p['name']) ?></td><td><span class="pill <?= $p['ok'] ? 'good' : 'bad' ?>"><?= $p['ok'] ? 'Açılıyor' : 'Açılmıyor' ?></span></td>
      <td><?= $p['ok'] ? $p['ms'] . ' ms' . ($p['ms'] > 1500 ? ' <span class="pill warn">yavaş</span>' : '') : '—' ?></td></tr><?php endforeach ?></table><?php endif ?>
</section>
<?php foreach ($groups as $name => $rows): ?>
<h2><?= e($name) ?></h2>
<ul class="checks">
  <?php foreach ($rows as $c): [$label, $cls] = $levels[$c['level']]; ?>
  <li><span class="pill <?= $cls ?>"><?= $label ?></span><div><b><?= e($c['title']) ?></b><span class="muted"><?= e($c['detail']) ?></span></div>
    <?php if ($c['link'] && $c['level'] !== 'ok'): ?><a class="btn sm ghost noprint" href="<?= e($c['link']) ?>"><?= e($c['action']) ?></a><?php endif ?></li>
  <?php endforeach ?>
</ul>
<?php endforeach ?>
