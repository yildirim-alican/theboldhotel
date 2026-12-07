<?php
use TBH\{Auth, Labels};
$todo = array_values(array_filter($checks, fn($c) => !in_array($c['level'], ['ok', 'later'], true)));
usort($todo, fn($a, $b) => ($a['level'] === 'bad' ? 0 : 1) <=> ($b['level'] === 'bad' ? 0 : 1));
$max = max(1, ...array_values($days));
?>
<header class="head"><div><h1>Genel bakış</h1><p class="muted">Merhaba <?= e($u['name']) ?>.</p></div>
  <div class="row"><?php if (Auth::can('pages')): ?><?php endif ?><?php if (Auth::can('posts')): ?><a class="btn gold" href="/admin/blog?id=0"><?= icon('plus') ?> Yeni yazı</a><?php endif ?></div></header>
<div class="grid">
  <?php if (Auth::can('leads')): ?>
  <a class="card stat" href="/admin/talepler"><b><?= (int)$stats['leads_new'] ?></b><span>Yeni rezervasyon talebi</span></a>
  <a class="card stat" href="/admin/mesajlar"><b><?= (int)$stats['msg_new'] ?></b><span>Yeni site mesajı</span></a>
  <?php endif ?>
  <div class="card stat"><b><?= number_format((int)$stats['clicks'], 0, ',', '.') ?></b><span>Google tıklaması · 28 gün</span></div>
  <div class="card stat"><b><?= number_format((int)$stats['impr'], 0, ',', '.') ?></b><span>Google gösterimi · 28 gün</span></div>
  <a class="card stat" href="/admin/saglik"><b><?= $score ?>/100</b><span>Site sağlığı</span></a>
</div>
<?php require __DIR__ . '/visitors.php'; ?>
<div class="split">
  <div>
    <section class="card">
      <div class="head"><h2>Yapılacaklar</h2><a class="btn sm ghost" href="/admin/saglik">Tam rapor</a></div>
      <?php if (!$todo): ?><p><span class="pill good">Her şey yolunda</span></p><?php else: ?>
      <ul class="checks flat"><?php foreach (array_slice($todo, 0, 6) as $c): ?>
        <li><span class="pill <?= $c['level'] === 'bad' ? 'bad' : 'warn' ?>"><?= $c['level'] === 'bad' ? 'Sorun' : 'Dikkat' ?></span><div><b><?= e($c['title']) ?></b><span class="muted"><?= e($c['detail']) ?></span></div>
          <?php if ($c['link']): ?><a class="btn sm ghost" href="<?= e($c['link']) ?>"><?= e($c['action']) ?></a><?php endif ?></li>
      <?php endforeach ?></ul><?php endif ?>
    </section>
    <?php if ($ideas): ?>
    <section class="card"><h2>Öneriler</h2>
      <ul class="checks flat"><?php foreach ($ideas as [$idea, $detail, $link, $action]): ?>
        <li><div><b><?= e($idea) ?></b><span class="muted"><?= e($detail) ?></span></div><a class="btn sm ghost" href="<?= e($link) ?>"><?= e($action) ?></a></li>
      <?php endforeach ?></ul>
    </section>
    <?php endif ?>
  </div>
  <div>
    <?php if (Auth::can('leads')): ?>
    <section class="card">
      <h2>Talepler · son 14 gün</h2>
      <div class="bars" role="img" aria-label="Son 14 günde <?= array_sum($days) ?> talep">
        <?php foreach ($days as $d => $c): ?><i style="height:<?= max(3, (int)round($c / $max * 100)) ?>%" title="<?= date('d.m', strtotime($d)) ?>: <?= $c ?>"></i><?php endforeach ?>
      </div>
      <p class="muted">Toplam <?= array_sum($days) ?> talep</p>
    </section>
    <?php endif ?>
    <section class="card">
      <h2>Son işlemler</h2>
      <?php if (!$activity): ?><p class="muted">Henüz işlem yok.</p><?php else: ?>
      <ul class="plain"><?php foreach ($activity as $a): ?><li><b><?= e($a['name'] ?? 'Sistem') ?></b> <?= e(Labels::action($a['action'])) ?>: <?= e(Labels::entity($a['entity'])) ?> <span class="muted"><?= e(Labels::when($a['created_at'])) ?></span></li><?php endforeach ?></ul><?php endif ?>
    </section>
  </div>
</div>

<?php if ($topQueries): ?>
<section class="card"><h2>Google'da en çok tıklanan aramalar · 28 gün</h2>
  <table><tr><th>Arama</th><th class="num">Tıklama</th><th class="num">Gösterim</th><th class="num">Ortalama sıra</th></tr>
  <?php foreach ($topQueries as $q): ?><tr><td><?= e($q['query']) ?></td><td class="num"><?= e($q['c']) ?></td><td class="num"><?= e($q['i']) ?></td><td class="num"><?= e($q['p']) ?></td></tr><?php endforeach ?></table></section>
<?php endif ?>
