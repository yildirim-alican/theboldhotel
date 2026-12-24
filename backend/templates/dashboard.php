<?php
use TBH\{Auth, Labels, Leads};
$todo = array_values(array_filter($checks, fn($c) => !in_array($c['level'], ['ok', 'later'], true)));
usort($todo, fn($a, $b) => ($a['level'] === 'bad' ? 0 : 1) <=> ($b['level'] === 'bad' ? 0 : 1));
$max = max(1, ...array_values($days));
$levels = ['ok' => ['İyi', 'good'], 'warn' => ['Dikkat', 'warn'], 'bad' => ['Sorun', 'bad'], 'later' => ['Sonra', '']];
$groups = [];
foreach ($checks as $c) $groups[$c['group']][] = $c;
$tally = array_count_values(array_column($checks, 'level'));
?>
<header class="head dash"><div><h1>Genel bakış</h1><p class="muted">Merhaba <?= e($u['name']) ?> · <?= date('d.m.Y H:i') ?></p></div>
  <div class="row noprint"><?= download_menu('/admin/saglik') ?><button class="btn ghost" type="button" data-print>Yazdır</button></div></header>
<div class="grid">
  <?php if (Auth::can('leads')): ?>
  <?php if (booking_api()): ?><a class="card stat" href="/admin/talepler"><b><?= (int)$stats['leads_new'] ?></b><span>Bekleyen rezervasyon</span></a>
  <a class="card stat" href="/admin/talepler?sekme=kabul"><b><?= (int)$stats['arrivals'] ?></b><span>Yaklaşan giriş · 7 gün</span></a><?php endif ?>
  <a class="card stat" href="/admin/mesajlar?sekme=okunmamis"><b><?= (int)$stats['msg_new'] ?></b><span>Okunmamış mesaj</span></a>
  <?php endif ?>
  <div class="card stat"><b><?= number_format((int)$stats['clicks'], 0, ',', '.') ?></b><span>Google tıklaması · 28 gün</span></div>
  <div class="card stat"><b><?= number_format((int)$stats['impr'], 0, ',', '.') ?></b><span>Google gösterimi · 28 gün</span></div>
  <a class="card stat" href="#saglik"><b><?= $score ?>/100</b><span>Site sağlığı</span></a>
</div>
<div class="split">
  <div>
    <?php if (Auth::can('leads') && booking_api()): ?>
    <section class="card">
      <div class="head"><h2>Son rezervasyonlar</h2><a class="btn sm ghost" href="/admin/talepler">Tümü</a></div>
      <?php if (!$recent): ?><p class="muted">Henüz rezervasyon yok.</p><?php else: ?>
      <ul class="checks flat"><?php foreach ($recent as $r): ?>
        <li><div><b><?= e($r['name']) ?></b><span class="muted"><?= $r['checkin'] ? e(date('d.m.Y', strtotime($r['checkin'])) . ($r['checkout'] ? ' → ' . date('d.m.Y', strtotime($r['checkout'])) : '') . ' · ') : '' ?><?= e(Labels::when($r['created_at'])) ?></span>
          <?php [$tag, $tone] = Leads::state($r); ?><span class="pill <?= $tone ?>"><?= e($tag) ?></span> <?= e(Leads::follow($r)) ?></div>
          <a class="btn sm ghost" href="/admin/talepler?id=<?= (int)$r['id'] ?>">Aç</a></li>
      <?php endforeach ?></ul><?php endif ?>
    </section>
    <?php endif ?>
    <section class="card">
      <h2>Yapılacaklar</h2>
      <?php if (!$todo): ?><p><span class="pill good">Her şey yolunda</span></p><?php else: ?>
      <ul class="checks flat"><?php foreach ($todo as $c): ?>
        <li><span class="pill <?= $levels[$c['level']][1] ?>"><?= $levels[$c['level']][0] ?></span><div><b><?= e($c['title']) ?></b><span class="muted"><?= e($c['detail']) ?></span></div>
          <?php if ($c['link']): ?><a class="btn sm ghost" href="<?= e($c['link']) ?>"><?= e($c['action']) ?></a><?php endif ?></li>
      <?php endforeach ?></ul><?php endif ?>
    </section>
  </div>
  <div>
    <?php if (Auth::can('leads')): ?>
    <section class="card">
      <h2>Gelen kayıtlar · son 14 gün</h2>
      <div class="bars" role="img" aria-label="Son 14 günde <?= array_sum($days) ?> kayıt">
        <?php foreach ($days as $d => $c): ?><i style="height:<?= max(3, (int)round($c / $max * 100)) ?>%" title="<?= date('d.m', strtotime($d)) ?>: <?= $c ?>"></i><?php endforeach ?>
      </div>
      <p class="muted">Toplam <?= array_sum($days) ?> rezervasyon ve mesaj</p>
    </section>
    <?php endif ?>
    <?php if ($ideas): ?>
    <section class="card"><h2>Öneriler</h2>
      <ul class="checks flat"><?php foreach ($ideas as [$idea, $detail, $link, $action]): ?>
        <li><div><b><?= e($idea) ?></b><span class="muted"><?= e($detail) ?></span></div><a class="btn sm ghost" href="<?= e($link) ?>"><?= e($action) ?></a></li>
      <?php endforeach ?></ul>
    </section>
    <?php endif ?>
    <section class="card">
      <h2>Son işlemler</h2>
      <?php if (!$activity): ?><p class="muted">Henüz işlem yok.</p><?php else: ?>
      <ul class="plain"><?php foreach ($activity as $a): ?><li><b><?= e($a['name'] ?? 'Sistem') ?></b> <?= e(Labels::action($a['action'])) ?>: <?= e(Labels::entity($a['entity'])) ?> <span class="muted"><?= e(Labels::when($a['created_at'])) ?></span></li><?php endforeach ?></ul><?php endif ?>
    </section>
  </div>
</div>
<?php require __DIR__ . '/visitors.php'; ?>
<?php if ($topQueries): ?>
<section class="card"><h2>Google'da en çok tıklanan aramalar · 28 gün</h2>
  <table><tr><th>Arama</th><th class="num">Tıklama</th><th class="num">Gösterim</th><th class="num">Ortalama sıra</th></tr>
  <?php foreach ($topQueries as $q): ?><tr><td><?= e($q['query']) ?></td><td class="num"><?= e($q['c']) ?></td><td class="num"><?= e($q['i']) ?></td><td class="num"><?= e($q['p']) ?></td></tr><?php endforeach ?></table></section>
<?php endif ?>
<div class="head" id="saglik"><div><h2>Site sağlığı</h2><p class="row"><span class="pill good"><?= (int)($tally['ok'] ?? 0) ?> sorunsuz</span><span class="pill warn"><?= (int)($tally['warn'] ?? 0) ?> dikkat</span><span class="pill bad"><?= (int)($tally['bad'] ?? 0) ?> sorun</span></p></div>
  <a class="btn sm gold noprint" href="?olc=1#saglik">Yayındaki siteyi ölç</a></div>
<?php if ($probe !== null): ?>
<?php if (!$probe): ?><p class="muted">Site adresi tanımlı değil.</p>
<?php else: ?><table><tr><th>Sayfa</th><th>Durum</th><th>Yanıt süresi</th></tr>
  <?php foreach ($probe as $p): ?><tr><td><?= e($p['name']) ?></td><td><span class="pill <?= $p['ok'] ? 'good' : 'bad' ?>"><?= $p['ok'] ? 'Açılıyor' : 'Açılmıyor' ?></span></td>
    <td><?= $p['ok'] ? $p['ms'] . ' ms' . ($p['ms'] > 1500 ? ' <span class="pill warn">yavaş</span>' : '') : '—' ?></td></tr><?php endforeach ?></table><?php endif ?>
<?php endif ?>
<div class="health">
<?php foreach ($groups as $name => $rows): ?>
  <section><h3><?= e($name) ?></h3>
    <ul class="checks">
      <?php foreach ($rows as $c): [$label, $cls] = $levels[$c['level']]; ?>
      <li><span class="pill <?= $cls ?>"><?= $label ?></span><div><b><?= e($c['title']) ?></b><span class="muted"><?= e($c['detail']) ?></span></div>
        <?php if ($c['link'] && $c['level'] !== 'ok'): ?><a class="btn sm ghost noprint" href="<?= e($c['link']) ?>"><?= e($c['action']) ?></a><?php endif ?></li>
      <?php endforeach ?>
    </ul>
  </section>
<?php endforeach ?>
</div>
