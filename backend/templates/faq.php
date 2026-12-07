<?php use TBH\Labels; $form = $edit !== null; $cur = $form ? ($tx[$edit] ?? []) : []; ?>
<header class="head"><div><h1>Sık sorulanlar</h1><p class="muted">Sorular sayfalarda görünür; Google ve yapay zekâ aramaları yanıtları buradan alıntılar.</p></div><?php if (!$form): ?><a class="btn gold" href="?id=0">Yeni soru</a><?php endif ?></header>
<?php if ($form): ?>
<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $edit ?>">
  <div class="split even"><?php foreach ($langs as $l): $c = $l['code']; ?>
    <div><label for="q-<?= $c ?>">Soru (<?= e($l['name']) ?>)</label><input id="q-<?= $c ?>" type="text" name="q[<?= $c ?>]" value="<?= e($cur[$c]['question'] ?? '') ?>" required maxlength="300">
      <label for="a-<?= $c ?>">Yanıt</label><textarea id="a-<?= $c ?>" name="a[<?= $c ?>]" rows="6" required><?= e($cur[$c]['answer'] ?? '') ?></textarea></div>
  <?php endforeach ?></div>
  <h3>Hangi sayfalarda görünsün?</h3>
  <div class="checkgrid"><?php foreach ($routes as $r): ?><label class="check"><input type="checkbox" name="pages[]" value="<?= e($r) ?>" <?= in_array($r, $pages[$edit] ?? [], true) ? 'checked' : '' ?>> <?= e(Labels::route($r)) ?></label><?php endforeach ?></div>
  <p class="row"><button class="btn gold" type="submit">Kaydet</button><?php if ($edit): ?><button class="btn ghost" name="delete" value="1" formnovalidate onclick="return confirm('Bu soru silinsin mi?')">Sil</button><?php endif ?><a href="/admin/sss">Vazgeç</a></p>
</form>
<?php else: ?>
<input type="search" class="search" placeholder="Soru ara" aria-label="Soru ara" data-filter="#faqlist li">
<form method="post"><?= csrf_field() ?>
  <ol class="sortable" id="faqlist" data-sortable>
    <?php foreach ($ids as $id): ?>
    <li draggable="true"><span class="grip" aria-hidden="true">⠿</span><input type="hidden" name="order[]" value="<?= (int)$id ?>">
      <div class="grow"><a href="?id=<?= (int)$id ?>"><b><?= e($tx[$id]['tr']['question'] ?? 'Soru') ?></b></a><span class="muted"><?= e(implode(' · ', array_map([Labels::class, 'route'], $pages[$id] ?? [])) ?: 'Hiçbir sayfada görünmüyor') ?></span></div>
      <button type="button" class="btn sm ghost" data-move="-1" aria-label="Yukarı">↑</button><button type="button" class="btn sm ghost" data-move="1" aria-label="Aşağı">↓</button></li>
    <?php endforeach ?>
  </ol>
  <p class="actions"><button class="btn gold" type="submit">Sıralamayı kaydet</button></p>
</form>
<?php endif ?>
