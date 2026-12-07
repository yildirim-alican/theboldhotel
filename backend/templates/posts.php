<?php use TBH\Labels; $today = date('Y-m-d'); ?>
<header class="head"><div><h1>Blog</h1><p class="muted">Süresi geçen kampanya sitede kendiliğinden “Sona erdi” olur.</p></div><div class="row"><input type="search" class="search" placeholder="Yazı ara" aria-label="Yazı ara" data-filter="#postlist tbody tr"><a class="btn gold" href="/admin/blog?id=0"><?= icon('plus') ?> Yeni yazı</a></div></header>
<?php
$tone = fn(string $st) => $st === 'published' ? 'good' : ($st === 'draft' ? 'warn' : '');
$canDelete = TBH\Auth::user()['role'] !== 'translator';
?>
<table id="postlist"><thead><tr><th>Başlık</th><th>Tür</th><th>Durum</th><th>Güncelleme</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $p): if ($p['translation_of']) continue;
    $state = $p['kind'] === 'campaign' ? ($p['valid_to'] && $p['valid_to'] < $today ? 'sona erdi' : ($p['valid_from'] && $p['valid_from'] > $today ? 'yakında' : 'aktif')) : ''; ?>
  <tr>
    <td><b><?= e($p['title']) ?></b>
      <?php if ($p['valid_to']): ?><div class="muted"><?= e(Labels::when($p['valid_from']) . ' – ' . Labels::when($p['valid_to'])) ?> · <?= e($state) ?></div><?php endif ?></td>
    <td><?= e($kinds[$p['kind']]) ?></td>
    <td><span class="pill <?= $tone($p['status']) ?>"><?= e($statuses[$p['status']]) ?></span></td>
    <td class="muted"><?= e(Labels::when($p['updated_at'])) ?></td>
    <td class="acts"><a class="btn icon ghost" href="/admin/blog?id=<?= (int)$p['id'] ?>" data-edit title="Düzenle" aria-label="Düzenle"><?= icon('edit') ?></a>
      <?php if ($p['status'] === 'published'): ?><a class="btn icon ghost" href="<?= e(Labels::site(TBH\SiteRepository::postUrl($p['lang'], $p['slug']))) ?>" target="_blank" rel="noopener" title="Sitede görüntüle" aria-label="Sitede görüntüle"><?= icon('eye') ?></a><?php endif ?>
      <?php if ($canDelete): ?><form method="post" onsubmit="return confirm('Bu yazı kalıcı olarak silinsin mi?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn icon danger" name="action" value="delete" title="Sil" aria-label="Sil"><?= icon('trash') ?></button></form><?php endif ?></td>
  </tr>
  <?php endforeach ?>
</tbody></table>
