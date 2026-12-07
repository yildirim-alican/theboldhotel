<?php use TBH\Labels; ?>
<header class="head"><div><h1>Sayfalar</h1><p class="muted">Sitedeki her sayfa, durumu ve bağlantılı olduğu içerikler.</p></div>
  <input type="search" class="search" placeholder="Sayfa ara" aria-label="Sayfa ara" data-filter="#pagelist tbody tr"></header>
<table id="pagelist"><thead><tr><th>Sayfa</th><th>Bağlantılı içerik</th><th>Kontrol</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?>
  <tr>
    <td class="<?= $p['child'] ? 'child' : '' ?>"><b><?= e(Labels::route($p['key'])) ?></b><br><span class="muted"><?= e($p['path']) ?></span></td>
    <td class="muted"><?= e(implode(' · ', $p['links']) ?: '—') ?></td>
    <td><?php if ($p['issues']): ?><span class="pill warn" title="<?= e(implode(', ', $p['issues'])) ?>"><?= count($p['issues']) ?> uyarı</span><?php else: ?><span class="pill good">Tamam</span><?php endif ?></td>
    <td class="acts"><a class="btn icon ghost" href="<?= e($p['edit'] . 'tr') ?>" data-edit title="Düzenle" aria-label="Düzenle"><?= icon('edit') ?></a><a class="btn icon ghost" href="<?= e(Labels::site($p['path'])) ?>" target="_blank" rel="noopener" title="Sitede görüntüle" aria-label="Sitede görüntüle"><?= icon('eye') ?></a></td>
  </tr>
<?php endforeach ?>
</tbody></table>
