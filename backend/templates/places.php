<?php if ($edit): $r = $edit['row']; ?>
<p class="crumb"><a href="/admin/noktalar">Yakın noktalar</a> /</p>
<form method="post" action="/admin/noktalar" class="card" data-modal-form>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id']) ?>">
  <h2><?= $edit['id'] === '' ? 'Yeni nokta' : e($edit['tx']['tr'] ?? $edit['id']) ?></h2>
  <div class="fields"><?php foreach ($langs as $l): ?><div><label for="n-<?= e($l['code']) ?>">Ad (<?= e($l['name']) ?>)</label><input id="n-<?= e($l['code']) ?>" type="text" name="name[<?= e($l['code']) ?>]" value="<?= e($edit['tx'][$l['code']] ?? '') ?>" maxlength="160" required></div><?php endforeach ?></div>
  <div class="fields">
    <div><label for="pl-type">Tür</label><select id="pl-type" name="type"><?php foreach ($types + [$r['type'] => $r['type']] as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $r['type'] ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
    <div><label for="pl-walk">Yürüme (dakika)</label><input id="pl-walk" type="number" name="walk_min" min="0" max="600" value="<?= e((string)($r['walk_min'] ?? '')) ?>"></div>
  </div>
  <label class="check"><input type="checkbox" name="verified" value="1" <?= $r['verified'] ? 'checked' : '' ?>> Bilgiler doğrulandı (doğrulanmayan nokta sitede görünmez)</label>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
    <?php if ($edit['id'] !== ''): ?><button class="btn danger" name="delete" value="1" onclick="return confirm('Bu nokta silinsin mi?')" formnovalidate>Sil</button><?php endif ?>
    <a class="btn ghost" href="/admin/noktalar" data-close>Vazgeç</a></div>
</form>
<?php else: ?>
<header class="head"><div><h1>Yakın noktalar</h1><p class="muted">Konum sayfasında ve ana sayfada listelenen yerler; yürüme süresine göre sıralanır. 20 dakikadan kısa olanlar ana sayfada görünebilir.</p></div>
  <span class="row"><input type="search" class="search" placeholder="Nokta ara" aria-label="Nokta ara" data-filter="#places tbody tr"><a class="btn gold" href="?id=" data-modal><?= icon('plus') ?> Yeni nokta</a></span></header>
<table id="places"><thead><tr><th>Ad</th><th>Tür</th><th>Yürüme</th><th></th></tr></thead><tbody>
<?php foreach ($list as $p): ?>
  <tr><td><b><?= e($p['name'] ?? $p['id']) ?></b> <?php if (!$p['verified']): ?><span class="pill warn">doğrulanmadı</span><?php endif ?></td>
    <td class="muted"><?= e($types[$p['type']] ?? $p['type']) ?></td><td class="muted"><?= $p['walk_min'] ? (int)$p['walk_min'] . ' dk' : '—' ?></td>
    <td class="acts"><a class="btn icon ghost" href="?id=<?= e(rawurlencode($p['id'])) ?>" data-modal data-edit aria-label="<?= e($p['name'] ?? $p['id']) ?> düzenle"><?= icon('edit') ?></a></td></tr>
<?php endforeach ?>
</tbody></table>
<?php endif ?>
