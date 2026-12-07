<?php /** Ziyaretçi bölümü. $period, $setup, $visits (['data'=>?, 'error'=>?]) */
use TBH\{Analytics, Auth};
$d = $visits['data']; $nf = fn($n) => number_format((int)$n, 0, ',', '.');
$list = function (string $title, array $rows, string $unit) use ($nf) {
    $max = max(1, ...array_merge([1], array_column($rows, 1))); ?>
  <div class="card"><h3><?= e($title) ?></h3>
    <?php if (!$rows): ?><p class="muted">Bu dönemde veri yok.</p><?php else: ?><ul class="rank" aria-label="<?= e($title . ' (' . $unit . ')') ?>">
      <?php foreach ($rows as [$name, $value]): ?><li style="--w:<?= (int)round($value / $max * 100) ?>%"><span><?= e($name) ?></span><b><?= $nf($value) ?></b></li><?php endforeach ?></ul><?php endif ?>
  </div><?php };
?>
<section class="visitors" id="ziyaretciler">
  <div class="head"><div><h2>Ziyaretçiler</h2><p class="muted"><?= e(Analytics::PERIODS[$period][1]) ?> · Google Analytics<?= $d ? ' · ' . date('d.m H:i', $d['fetched']) . ' itibarıyla' : '' ?></p></div>
    <div class="row">
      <nav class="seg" aria-label="Dönem"><?php foreach (Analytics::PERIODS as $k => [$label]): ?><a href="?donem=<?= $k ?>#ziyaretciler" class="<?= $k === $period ? 'on' : '' ?>" <?= $k === $period ? 'aria-current="true"' : '' ?>><?= $label ?></a><?php endforeach ?></nav>
      <?php if ($d): ?><a class="btn sm ghost" href="?donem=<?= $period ?>&indir=1">CSV indir</a><a class="btn sm ghost" href="?donem=<?= $period ?>&yenile=1#ziyaretciler">Yenile</a><?php endif ?>
    </div></div>
  <?php if ($visits['error']): ?><div class="flash warn" role="alert"><?= e($visits['error']) ?></div><?php endif ?>
  <?php if (!$d): ?>
    <div class="card">
      <h3>Ziyaretçi raporu için Google Analytics bağlantısı</h3>
      <ul class="checks flat"><?php foreach ($setup as [$done, $text]): ?><li><span class="pill <?= $done ? 'good' : 'warn' ?>"><?= $done ? 'Tamam' : 'Bekliyor' ?></span><div><?= e($text) ?></div></li><?php endforeach ?></ul>
      <p class="hint">Bağlandığında ziyaretçi sayısı, ülke ve şehir, en çok gezilen sayfalar, geliş kaynağı ve cihaz dağılımı burada günlük, haftalık, aylık ve yıllık görünür. Rakamlar yalnızca çerez onayı veren ziyaretçileri kapsar.</p>
      <?php if (Auth::can('integrations')): ?><p><a class="btn" href="/admin/entegrasyonlar">Bağlantıları aç</a></p><?php endif ?>
    </div>
  <?php else: $max = max(1, ...array_column($d['series'], 'views')); $step = max(1, (int)ceil(count($d['series']) / 8)); ?>
    <div class="grid">
      <?php foreach (['users' => 'Ziyaretçi', 'sessions' => 'Ziyaret', 'views' => 'Sayfa görüntüleme', 'duration' => 'Ortalama süre'] as $k => $label): $change = Analytics::change($d['totals'][$k], $d['previous'][$k]); ?>
        <div class="card stat"><b><?= $k === 'duration' ? sprintf('%d:%02d', intdiv($d['totals'][$k], 60), $d['totals'][$k] % 60) : $nf($d['totals'][$k]) ?></b><span><?= $label ?></span>
          <?php if ($change !== null): ?><em class="delta <?= $change >= 0 ? 'up' : 'down' ?>"><?= $change >= 0 ? '▲' : '▼' ?> %<?= abs($change) ?></em><?php endif ?></div>
      <?php endforeach ?>
    </div>
    <div class="card">
      <div class="head"><h3>Yoğunluk</h3><span class="legend"><i></i> Görüntüleme <i class="u"></i> Ziyaretçi</span></div>
      <div class="chart" role="img" aria-label="Dönem içinde sayfa görüntüleme ve ziyaretçi dağılımı">
        <?php foreach (array_values($d['series']) as $i => $p): ?>
          <div title="<?= e($p['label']) ?>: <?= $nf($p['views']) ?> görüntüleme, <?= $nf($p['users']) ?> ziyaretçi"><span><i style="height:<?= round($p['views'] / $max * 100, 1) ?>%"></i><i class="u" style="height:<?= round($p['users'] / $max * 100, 1) ?>%"></i></span><small><?= $i % $step === 0 ? e($p['label']) : '' ?></small></div>
        <?php endforeach ?>
      </div>
    </div>
    <div class="card"><h3>En çok gezilen sayfalar</h3>
      <table><tr><th>Sayfa</th><th class="num">Görüntüleme</th><th class="num">Ziyaretçi</th></tr>
        <?php foreach ($d['pages'] as [$path, $views, $users]): ?><tr><td><a href="<?= e(TBH\Labels::site($path)) ?>" target="_blank" rel="noopener"><?= e($path) ?></a></td><td class="num"><?= $nf($views) ?></td><td class="num"><?= $nf($users) ?></td></tr><?php endforeach ?>
        <?php if (!$d['pages']): ?><tr><td colspan="3" class="muted">Bu dönemde veri yok.</td></tr><?php endif ?></table></div>
    <div class="cols"><?php $list('Ülkeler', $d['countries'], 'ziyaretçi'); $list('Şehirler', $d['cities'], 'ziyaretçi'); $list('Geliş kaynağı', $d['sources'], 'ziyaret'); $list('Cihaz', $d['devices'], 'ziyaretçi'); ?></div>
  <?php endif ?>
</section>
