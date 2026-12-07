<?php use TBH\Labels; ?>
<header class="head"><div><h1>Sayfalar</h1><p class="muted">Sitedeki her sayfa, durumu ve bağlantılı olduğu içerikler.</p></div>
  <input type="search" class="search" placeholder="Sayfa ara" aria-label="Sayfa ara" data-filter="#pagelist tbody tr"></header>
<table id="pagelist"><thead><tr><th>Sayfa</th><th>Dil ve durum</th><th>Bağlantılı içerik</th><th>Kontrol</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?>
  <tr>
    <td class="<?= $p['child'] ? 'child' : '' ?>"><b><?= e(Labels::route($p['key'])) ?></b><br><span class="muted"><?= e($p['path']) ?></span></td>
    <td><div class="row"><?php foreach ($p['langs'] as $code => $st): ?><span class="pill <?= $st === 'approved' || $st === 'ready' ? 'good' : ($st ? 'warn' : 'bad') ?>"><?= e(strtoupper($code)) ?> · <?= e($st === null ? 'Eksik' : (Labels::PAGE_STATUS[$st] ?? 'Hazır')) ?></span><?php endforeach ?></div></td>
    <td class="muted"><?= e(implode(' · ', $p['links']) ?: '—') ?></td>
    <td><?php if ($p['issues']): ?><span class="pill warn" title="<?= e(implode(', ', $p['issues'])) ?>"><?= count($p['issues']) ?> uyarı</span><?php else: ?><span class="pill good">Tamam</span><?php endif ?></td>
    <td class="acts"><a class="btn sm ghost" href="<?= e($p['edit'] . 'tr') ?>"><?= icon('edit') ?> Düzenle</a><?php foreach (array_diff(array_keys($p['langs']), ['tr']) as $code): ?><a class="btn sm ghost" href="<?= e($p['edit'] . $code) ?>" aria-label="<?= e(strtoupper($code)) ?> düzenle"><?= e(strtoupper($code)) ?></a><?php endforeach ?><a class="btn icon ghost" href="<?= e(Labels::site($p['path'])) ?>" target="_blank" rel="noopener" title="Sitede görüntüle" aria-label="Sitede görüntüle"><?= icon('eye') ?></a></td>
  </tr>
<?php endforeach ?>
</tbody></table>
