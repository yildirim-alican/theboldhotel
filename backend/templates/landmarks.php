<?php
/** İstanbul rehberi: sitedeki gruplar ve içindeki yerler. Düzenlemeler pencerede açılır; sıra ve görünürlük tek düğmeyle kaydedilir. */
$labels = ['tr' => 'Türkçe', 'en' => 'English'];
$byGroup = [];
foreach ($list as $l) $byGroup[$l['collection'] ?? 'icon'][] = $l;
?>
<?php if ($group !== null): $isNew = $group === 'yeni'; $g = $groups[$group] ?? ['tr' => ['title' => '', 'lead' => ''], 'en' => ['title' => '', 'lead' => '']]; ?>
<p class="crumb"><a href="/admin/mekanlar">İstanbul rehberi</a> /</p>
<form method="post" action="/admin/mekanlar" class="card" data-modal-form>
  <?= csrf_field() ?><input type="hidden" name="action" value="group"><input type="hidden" name="group" value="<?= e($group) ?>">
  <h2><?= $isNew ? 'Yeni grup' : 'Grup: ' . e($g['tr']['title']) ?></h2>
  <div class="split even"><?php foreach ($labels as $c => $name): ?>
    <div><label for="gt-<?= $c ?>">Grup adı (<?= $name ?>)</label><input id="gt-<?= $c ?>" type="text" name="title[<?= $c ?>]" value="<?= e($g[$c]['title']) ?>" maxlength="80" required>
      <label for="gl-<?= $c ?>">Kısa açıklama</label><textarea id="gl-<?= $c ?>" name="lead[<?= $c ?>]" rows="2" maxlength="200"><?= e($g[$c]['lead']) ?></textarea></div>
  <?php endforeach ?></div>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
    <?php if (!$isNew && !in_array($group, $builtin, true)): ?><button class="btn danger" name="delete" value="1" onclick="return confirm('Grup silinsin mi?')" formnovalidate>Grubu sil</button><?php endif ?>
    <a class="btn ghost" href="/admin/mekanlar" data-close>Vazgeç</a></div>
</form>

<?php elseif ($edit): $r = $edit['row']; ?>
<p class="crumb"><a href="/admin/mekanlar">İstanbul rehberi</a> /</p>
<form method="post" action="/admin/mekanlar" class="card" data-modal-form>
  <?= csrf_field() ?>
  <?php if ($edit['isNew']): ?><input type="hidden" name="new" value="1"><?php else: ?><input type="hidden" name="id" value="<?= e($edit['id']) ?>"><?php endif ?>
  <h2><?= $edit['isNew'] ? 'Yeni yer' : e($edit['tx']['tr']['name'] ?? $edit['id']) ?></h2>
  <div class="split even"><?php foreach ($langs as $l): $c = $l['code']; $t = $edit['tx'][$c] ?? []; ?>
    <div><label for="n-<?= e($c) ?>">Ad (<?= e($l['name']) ?>)</label><input id="n-<?= e($c) ?>" type="text" name="name[<?= e($c) ?>]" value="<?= e($t['name'] ?? '') ?>" maxlength="120" <?= $c === 'tr' ? 'required' : '' ?>>
      <label for="d-<?= e($c) ?>">Semt</label><input id="d-<?= e($c) ?>" type="text" name="district[<?= e($c) ?>]" value="<?= e($t['district'] ?? '') ?>" maxlength="80">
      <label for="t-<?= e($c) ?>">Kısa not</label><textarea id="t-<?= e($c) ?>" name="note[<?= e($c) ?>]" rows="2" maxlength="240"><?= e($t['note'] ?? '') ?></textarea></div>
  <?php endforeach ?></div>
  <label for="lm-col">Grup</label><select id="lm-col" name="collection"><?php foreach ($groups as $k => $g): ?><option value="<?= e($k) ?>" <?= $k === ($r['collection'] ?? 'icon') ? 'selected' : '' ?>><?= e($g['tr']['title']) ?></option><?php endforeach ?></select>
  <label for="lm-media">Fotoğraf</label><select id="lm-media" name="media_id" data-photo><option value="">Çizim kullanılsın</option><?php foreach ($media as $m => $thumb): ?><option value="<?= e($m) ?>" data-thumb="<?= e($thumb) ?>" <?= ($r['media_id'] ?? '') === $m ? 'selected' : '' ?>><?= e(str_replace('-', ' ', $m)) ?></option><?php endforeach ?></select>
  <label class="check"><input type="checkbox" name="verified" value="1" <?= $r['verified'] ? 'checked' : '' ?>> Bilgiler doğrulandı (doğrulanmayan yer sitede görünmez)</label>
  <details><summary>Gelişmiş: fotoğraf yokken kullanılan çizim</summary>
    <div class="split even"><div><label for="lm-art">Çizim</label><select id="lm-art" name="art"><?php foreach ($arts as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $r['art'] ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
      <div><label for="lm-cat">Kategori</label><select id="lm-cat" name="category"><?php foreach ($categories as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $r['category'] ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div></div>
  </details>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
    <?php if (!$edit['isNew']): ?><button class="btn danger" name="delete" value="<?= e($edit['id']) ?>" onclick="return confirm('Bu yer silinsin mi?')" formnovalidate>Sil</button><?php endif ?>
    <a class="btn ghost" href="/admin/mekanlar" data-close>Vazgeç</a></div>
</form>

<?php else: ?>
<header class="head"><div><h1>İstanbul rehberi</h1><p class="muted">Ana sayfadaki “İstanbul’da nereye?” bölümü. Bir yere tıklayın; sırayı ve grubu sürükleyerek değiştirin.</p></div>
  <span class="row"><input type="search" class="search" placeholder="Yer ara" aria-label="Yer ara" data-filter=".places li"><a class="btn ghost" href="?group=yeni" data-modal><?= icon('plus') ?> Yeni grup</a><a class="btn gold" href="?id=yeni-yer" data-modal><?= icon('plus') ?> Yeni yer</a></span></header>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="arrange">
  <ol class="modules" data-sortable>
  <?php foreach ($groups as $key => $g): $items = $byGroup[$key] ?? []; ?>
    <li class="module">
      <div class="module__bar"><span class="grip" draggable="true" title="Grubu taşı"><?= icon('grip') ?></span>
        <div class="grow"><b><?= e($g['tr']['title']) ?> <span class="pill"><?= count($items) ?></span></b><span class="muted"><?= e($g['tr']['lead']) ?></span></div>
        <input type="hidden" name="groups[]" value="<?= e($key) ?>">
        <button type="button" class="btn icon ghost" data-move="-1" aria-label="Grubu yukarı al"><?= icon('up') ?></button><button type="button" class="btn icon ghost" data-move="1" aria-label="Grubu aşağı al"><?= icon('down') ?></button>
        <a class="btn icon ghost" href="?group=<?= e($key) ?>" data-modal title="Grup adını düzenle" aria-label="<?= e($g['tr']['title']) ?> grubunu düzenle"><?= icon('edit') ?></a></div>
      <ul class="places" data-group="<?= e($key) ?>">
        <?php foreach ($items as $l): $thumb = $media[$l['media_id'] ?? ''] ?? null; ?>
        <li draggable="true" data-row>
          <?php if ($thumb): ?><img src="<?= e($thumb) ?>" alt="" loading="lazy" width="56" height="42"><?php else: ?><span class="noimg">çizim</span><?php endif ?>
          <a class="grow" href="?id=<?= e(rawurlencode($l['id'])) ?>" data-modal data-edit><b><?= e($l['name'] ?? $l['id']) ?></b><span class="muted"><?= e($l['district'] ?? '') ?></span></a>
          <?php if (!$l['verified']): ?><span class="pill warn">doğrulanmadı</span><?php endif ?>
          <input type="hidden" name="items[<?= e($key) ?>][]" value="<?= e($l['id']) ?>">
          <input type="checkbox" class="switch" name="show[]" value="<?= e($l['id']) ?>" aria-label="<?= e($l['name'] ?? $l['id']) ?> sitede göster" <?= $l['active'] ? 'checked' : '' ?>>
        </li>
        <?php endforeach ?>
      </ul>
    </li>
  <?php endforeach ?>
  </ol>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button></div>
</form>
<?php endif ?>
