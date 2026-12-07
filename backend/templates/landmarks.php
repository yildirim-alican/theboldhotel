<header class="head"><div><h1>İstanbul simgeleri</h1><p class="muted">Ana sayfadaki "İstanbul'da nereye?" bölümü. Yalnızca "doğrulandı" işaretli kayıtlar sitede görünür.</p></div>
  <?php if (!$edit): ?><span class="row"><input type="search" class="search" placeholder="Simge ara" aria-label="Simge ara" data-filter="#lmlist tbody tr"><a class="btn gold" href="?id=yeni-simge"><?= icon('plus') ?> Yeni simge</a></span><?php endif ?></header>
<?php if (!$edit): ?>

<table id="lmlist">
  <thead><tr><th>Sıra</th><th>Simge</th><th>Çizim</th><th>Durum</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $l): ?>
  <tr style="<?= $l['active'] ? '' : 'opacity:.5' ?>"><td><?= (int)$l['sort'] ?></td>
    <td><b><?= e($l['name'] ?? $l['id']) ?></b><br><span class="muted"><?= e($l['district'] ?? '') ?></span></td>
    <td><?= e($arts[$l['art']] ?? $l['art']) ?></td>
    <td><?= $l['verified'] ? '<span class="pill good">doğrulandı</span>' : '<span class="pill bad">doğrulanmadı</span>' ?></td>
    <td class="acts"><a class="btn sm ghost" href="?id=<?= e(rawurlencode($l['id'])) ?>"><?= icon('edit') ?> Düzenle</a><form method="post" onsubmit="return confirm('Bu simge silinsin mi?')"><?= csrf_field() ?><button class="btn icon danger" name="delete" value="<?= e($l['id']) ?>" title="Sil" aria-label="Sil"><?= icon('trash') ?></button></form></td></tr>
  <?php endforeach ?>
</tbody></table>
<?php endif ?>

<?php if ($edit): $r = $edit['row']; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <h2 style="margin-top:0"><?= $edit['isNew'] ? 'Yeni simge' : e($edit['tx']['tr']['name'] ?? $edit['id']) ?></h2>
  <div class="grid" style="grid-template-columns:2fr 1.5fr 1.5fr 1.5fr 1fr">
    <div><label for="lm-id">Kısa ad (adres için)</label><input id="lm-id" type="text" name="id" value="<?= e($edit['id']) ?>" <?= $edit['isNew'] ? '' : 'readonly' ?> required pattern="[a-z0-9]+(-[a-z0-9]+)*"></div>
    <div><label for="lm-art">Çizim</label><select id="lm-art" name="art"><?php foreach ($arts as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $r['art'] ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
    <div><label for="lm-cat">Kategori</label><select id="lm-cat" name="category"><?php foreach ($categories as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $r['category'] ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
    <div><label for="lm-col">Bölüm</label><select id="lm-col" name="collection"><?php foreach ($collections as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === ($r['collection'] ?? 'icon') ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
    <div><label for="lm-sort">Sıra</label><input id="lm-sort" type="number" name="sort" value="<?= (int)$r['sort'] ?>" min="0" max="999"></div>
  </div>
  <label for="lm-media">Fotoğraf (isteğe bağlı)</label><select id="lm-media" name="media_id" data-photo><option value="">Çizim kullanılsın</option><?php foreach ($media as $m => $thumb): ?><option value="<?= e($m) ?>" data-thumb="<?= e($thumb) ?>" <?= ($r['media_id'] ?? '') === $m ? 'selected' : '' ?>><?= e(str_replace('-', ' ', $m)) ?></option><?php endforeach ?></select>
  <div class="row" style="margin-top:10px">
    <label class="row" style="margin:0;font-weight:400"><input type="checkbox" name="verified" value="1" <?= $r['verified'] ? 'checked' : '' ?>> bilgiler doğrulandı</label>
    <label class="row" style="margin:0;font-weight:400"><input type="checkbox" name="active" value="1" <?= $r['active'] ? 'checked' : '' ?>> etkin</label>
  </div>
  <?php foreach ($langs as $l): $t = $edit['tx'][$l['code']] ?? []; ?>
  <h2><?= e($l['name']) ?> <span class="muted">(<?= e($l['code']) ?>)</span></h2>
  <div class="grid" style="grid-template-columns:2fr 1.5fr">
    <div><label for="n-<?= e($l['code']) ?>">Ad</label><input id="n-<?= e($l['code']) ?>" type="text" name="name[<?= e($l['code']) ?>]" value="<?= e($t['name'] ?? '') ?>" maxlength="120"></div>
    <div><label for="d-<?= e($l['code']) ?>">Semt</label><input id="d-<?= e($l['code']) ?>" type="text" name="district[<?= e($l['code']) ?>]" value="<?= e($t['district'] ?? '') ?>" maxlength="80"></div>
  </div>
  <label for="t-<?= e($l['code']) ?>">Kısa not</label><input id="t-<?= e($l['code']) ?>" type="text" name="note[<?= e($l['code']) ?>]" value="<?= e($t['note'] ?? '') ?>" maxlength="240">
  <?php endforeach ?>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
    <?php if (!$edit['isNew']): ?><button class="btn danger" name="delete" value="<?= e($edit['id']) ?>" onclick="return confirm('Bu simge silinsin mi?')" formnovalidate>Sil</button><?php endif ?>
    <a class="btn ghost" href="/admin/mekanlar">Vazgeç</a></div>
</form>
<?php endif ?>
