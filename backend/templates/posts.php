<?php use TBH\Labels; $today = date('Y-m-d'); ?>
<header class="head"><div><h1>Blog ve kampanyalar</h1><p class="muted">Süresi geçen kampanya sitede kendiliğinden “Sona erdi” olur.</p></div><a class="btn gold" href="/admin/blog?id=0">Yeni yazı</a></header>
<input type="search" class="search" placeholder="Başlık, tür veya durum ara" aria-label="Yazı ara" data-filter="#postlist tbody tr">
<table id="postlist"><thead><tr><th>Başlık</th><th>Tür</th><th>Durum</th><th>Geçerlilik</th><th>Güncelleme</th></tr></thead><tbody>
  <?php foreach ($list as $p):
    $state = $p['kind'] === 'campaign' ? ($p['valid_to'] && $p['valid_to'] < $today ? 'sona erdi' : ($p['valid_from'] && $p['valid_from'] > $today ? 'yakında' : 'aktif')) : ''; ?>
  <tr>
    <td><b><a href="/admin/blog?id=<?= e($p['id']) ?>"><?= e($p['title']) ?></a></b></td>
    <td><?= e($kinds[$p['kind']]) ?></td>
    <td><span class="pill <?= $p['status'] === 'published' ? 'good' : ($p['status'] === 'draft' ? 'warn' : '') ?>"><?= e($statuses[$p['status']]) ?></span></td>
    <td class="muted"><?= $p['valid_to'] ? e(Labels::when($p['valid_from']) . ' – ' . Labels::when($p['valid_to'])) : '' ?> <?= $state ? '<span class="pill ' . ($state === 'sona erdi' ? 'bad' : '') . '">' . e($state) . '</span>' : '' ?></td>
    <td class="muted"><?= e(Labels::when($p['updated_at'])) ?></td>
  </tr>
  <?php endforeach ?>
</tbody></table>
