<?php use TBH\Labels; $today = date('Y-m-d'); ?>
<header class="head"><div><h1>Blog ve kampanyalar</h1><p class="muted">Süresi geçen kampanya sitede kendiliğinden “Sona erdi” olur.</p></div><a class="btn gold" href="/admin/blog?id=0"><?= icon('plus') ?> Yeni yazı</a></header>
<?php
$translations = [];
foreach ($list as $p) if ($p['translation_of']) $translations[$p['translation_of']][$p['lang']] = $p;
$tone = fn(string $st) => $st === 'published' ? 'good' : ($st === 'draft' ? 'warn' : '');
$canDelete = TBH\Auth::user()['role'] !== 'translator';
?>
<input type="search" class="search" placeholder="Başlık, tür veya durum ara" aria-label="Yazı ara" data-filter="#postlist tbody tr">
<table id="postlist"><thead><tr><th>Başlık</th><th>Tür</th><th>Durum</th><th>İngilizce</th><th>Güncelleme</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $p): if ($p['translation_of']) continue;
    $state = $p['kind'] === 'campaign' ? ($p['valid_to'] && $p['valid_to'] < $today ? 'sona erdi' : ($p['valid_from'] && $p['valid_from'] > $today ? 'yakında' : 'aktif')) : '';
    $en = $translations[$p['id']]['en'] ?? null; ?>
  <tr>
    <td><b><?= e($p['title']) ?></b><?php if ($p['lang'] !== 'tr'): ?> <span class="pill"><?= e(strtoupper($p['lang'])) ?></span><?php endif ?>
      <?php if ($p['valid_to']): ?><div class="muted"><?= e(Labels::when($p['valid_from']) . ' – ' . Labels::when($p['valid_to'])) ?> · <?= e($state) ?></div><?php endif ?></td>
    <td><?= e($kinds[$p['kind']]) ?></td>
    <td><span class="pill <?= $tone($p['status']) ?>"><?= e($statuses[$p['status']]) ?></span></td>
    <td><?php if ($en): ?><a class="btn sm ghost" href="/admin/blog?id=<?= (int)$en['id'] ?>"><?= icon('edit') ?> <?= e($statuses[$en['status']]) ?></a>
      <?php elseif ($p['lang'] === 'tr'): ?><form method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn sm ghost" name="action" value="translate"><?= icon('plus') ?> Ekle</button></form><?php endif ?></td>
    <td class="muted"><?= e(Labels::when($p['updated_at'])) ?></td>
    <td class="acts"><a class="btn sm ghost" href="/admin/blog?id=<?= (int)$p['id'] ?>"><?= icon('edit') ?> Düzenle</a>
      <?php if ($p['status'] === 'published'): ?><a class="btn icon ghost" href="<?= e(Labels::site(TBH\SiteRepository::postUrl($p['lang'], $p['slug']))) ?>" target="_blank" rel="noopener" title="Sitede görüntüle" aria-label="Sitede görüntüle"><?= icon('eye') ?></a><?php endif ?>
      <?php if ($canDelete): ?><form method="post" onsubmit="return confirm('Bu yazı kalıcı olarak silinsin mi?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn icon danger" name="action" value="delete" title="Sil" aria-label="Sil"><?= icon('trash') ?></button></form><?php endif ?></td>
  </tr>
  <?php endforeach ?>
</tbody></table>
