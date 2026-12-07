<header class="head"><div><h1>Yönlendirmeler</h1><p class="muted">Yalnızca adı veya yeri değişen sayfalar için. Yazı veya sayfa adresini panelden değiştirdiğinizde kural kendiliğinden eklenir.</p></div><input type="search" class="search" placeholder="Adres ara" aria-label="Adres ara" data-filter="#redirects tbody tr"></header>
<details class="card" <?= $prefill !== '' ? 'open' : '' ?>><summary><b>Yeni yönlendirme ekle</b></summary>
<form method="post">
  <?= csrf_field() ?>
  <div class="fields">
    <div><label for="source">Eski adres</label><input id="source" type="text" name="source" value="<?= e($prefill) ?>" placeholder="/eski-sayfa/" required></div>
    <div><label for="target">Yeni adres</label><input id="target" type="text" name="target" placeholder="Yazmaya başlayın, listeden seçin" list="targets"><datalist id="targets"><?php foreach ($targets as $t): ?><option value="<?= e($t) ?>"><?php endforeach ?></datalist></div>
    <div><label for="code">Tür</label><select id="code" name="code"><option value="301">Kalıcı</option><option value="302">Geçici</option><option value="410">Sayfa kaldırıldı (yeni adres boş)</option></select></div>
  </div>
  <label for="note">Not</label><input id="note" type="text" name="note">
  <div class="actions"><button class="btn gold" type="submit">Ekle / güncelle</button></div>
</form></details>
<table id="redirects">
  <thead><tr><th>Eski adres</th><th>Yeni adres</th><th>Tür</th><th>Kullanım</th><th>Son</th><th>Not</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): ?>
  <tr style="<?= $r['active'] ? '' : 'opacity:.45' ?>"><td><?= e($r['source']) ?><?= $r['is_regex'] ? ' <span class="pill">Toplu kural</span>' : '' ?></td><td><?= e($r['target'] ?? '—') ?></td><td><?= [301 => 'Kalıcı', 302 => 'Geçici', 410 => 'Kaldırıldı'][(int)$r['code']] ?? '' ?></td><td><?= e($r['hits']) ?></td><td class="muted"><?= e(TBH\Labels::when($r['last_hit_at'])) ?></td><td class="muted"><?= e($r['note']) ?></td>
    <td><?php if ($r['active']): ?><form method="post"><?= csrf_field() ?><button class="btn icon danger" name="delete" value="<?= e($r['id']) ?>" title="Yönlendirmeyi kapat" aria-label="Yönlendirmeyi kapat"><?= icon('trash') ?></button></form><?php endif ?></td></tr>
  <?php endforeach ?>
</tbody></table>
