<?php if ($edit): $r = $edit['row']; $used = 0; foreach ($list as $a) if ($a['id'] === $edit['id']) $used = (int)$a['rooms']; ?>
<p class="crumb"><a href="/admin/olanaklar">Olanaklar</a> /</p>
<form method="post" action="/admin/olanaklar" class="card" data-modal-form>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit['id']) ?>">
  <h2><?= $edit['id'] === '' ? 'Yeni olanak' : e($edit['tx']['tr'] ?? $edit['id']) ?></h2>
  <div class="fields"><?php foreach ($langs as $l): ?><div><label for="n-<?= e($l['code']) ?>">Ad (<?= e($l['name']) ?>)</label><input id="n-<?= e($l['code']) ?>" type="text" name="name[<?= e($l['code']) ?>]" value="<?= e($edit['tx'][$l['code']] ?? '') ?>" maxlength="160" required></div><?php endforeach ?></div>
  <?php if ($edit['id'] === ''): ?><label for="am-scope">Nerede geçerli</label><select id="am-scope" name="scope"><?php foreach ($scopes as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach ?></select><?php endif ?>
  <label class="check"><input type="checkbox" name="verified" value="1" <?= $r['verified'] ? 'checked' : '' ?>> Otelde gerçekten var (işaretsiz olanak sitede görünmez)</label>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
    <?php if ($edit['id'] !== ''): ?><button class="btn danger" name="delete" value="1" onclick="return confirm('<?= $used ? "Bu olanak $used odadan kaldırılacak. " : '' ?>Silinsin mi?')" formnovalidate>Sil</button><?php endif ?>
    <a class="btn ghost" href="/admin/olanaklar" data-close>Vazgeç</a></div>
</form>
<?php else: ?>
<header class="head"><div><h1>Olanaklar</h1><p class="muted">Oda olanakları oda sayfalarında ve karşılaştırma tablosunda görünür; otel olanakları arama motorlarına bildirilen listedir.</p></div>
  <span class="row"><a class="btn gold" href="?id=" data-modal><?= icon('plus') ?> Yeni olanak</a></span></header>
<?php foreach ($scopes as $scope => $label): ?>
<h2><?= e($label) ?></h2>
<table><tbody>
<?php foreach ($list as $a): if ($a['scope'] !== $scope) continue; ?>
  <tr><td><b><?= e($a['name']) ?></b> <?php if (!$a['verified']): ?><span class="pill warn">sitede gizli</span><?php endif ?></td>
    <td class="muted"><?= $scope === 'room' ? (int)$a['rooms'] . ' odada' : '' ?></td>
    <td class="acts"><a class="btn icon ghost" href="?id=<?= e(rawurlencode($a['id'])) ?>" data-modal data-edit aria-label="<?= e($a['name']) ?> düzenle"><?= icon('edit') ?></a></td></tr>
<?php endforeach ?>
</tbody></table>
<?php endforeach ?>
<?php endif ?>
