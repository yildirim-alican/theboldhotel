<?php use TBH\Labels; $form = $edit !== null; $cur = $form ? ($tx[$edit] ?? []) : []; ?>
<header class="head"><div><h1>Sık sorulanlar</h1><p class="muted">Sorular sayfalarda görünür; Google ve yapay zekâ aramaları yanıtları buradan alıntılar.</p></div><?php if (!$form): ?><span class="row"><input type="search" class="search" placeholder="Soru ara" aria-label="Soru ara" data-filter="#faqlist li"><a class="btn gold" href="?id=0" data-modal><?= icon('plus') ?> Yeni soru</a></span><?php endif ?></header>
<?php if ($form): ?>
<form method="post" action="/admin/sss" class="card" data-modal-form>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $edit ?>">
  <div class="split even"><?php foreach ($langs as $l): $c = $l['code']; ?>
    <div><label for="q-<?= $c ?>">Soru (<?= e($l['name']) ?>)</label><input id="q-<?= $c ?>" type="text" name="q[<?= $c ?>]" value="<?= e($cur[$c]['question'] ?? '') ?>" required maxlength="300">
      <label for="a-<?= $c ?>">Yanıt</label><textarea id="a-<?= $c ?>" name="a[<?= $c ?>]" rows="6" required><?= e($cur[$c]['answer'] ?? '') ?></textarea></div>
  <?php endforeach ?></div>
  <h3>Hangi sayfalarda görünsün?</h3>
  <div class="checkgrid"><?php foreach ($routes as $r): ?><label class="check"><input type="checkbox" name="pages[]" value="<?= e($r) ?>" <?= in_array($r, $pages[$edit] ?? [], true) ? 'checked' : '' ?>> <?= e(Labels::route($r)) ?></label><?php endforeach ?></div>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button><?php if ($edit): ?><button class="btn danger" name="delete" value="1" formnovalidate onclick="return confirm('Bu soru silinsin mi?')">Sil</button><?php endif ?><a class="btn ghost" href="/admin/sss" data-close>Vazgeç</a></div>
</form>
<?php else: ?>
<form method="post"><?= csrf_field() ?>
  <ol class="sortable" id="faqlist" data-sortable>
    <?php foreach ($ids as $id): ?>
    <li draggable="true"><span class="grip" aria-hidden="true"><?= icon('grip') ?></span><input type="hidden" name="order[]" value="<?= (int)$id ?>">
      <div class="grow"><b><?= e($tx[$id]['tr']['question'] ?? 'Soru') ?></b><span class="muted"><?= e(implode(' · ', array_map([Labels::class, 'route'], $pages[$id] ?? [])) ?: 'Hiçbir sayfada görünmüyor') ?></span></div>
      <a class="btn icon ghost" href="?id=<?= (int)$id ?>" data-edit data-modal title="Düzenle" aria-label="Düzenle"><?= icon('edit') ?></a>
      <button type="button" class="btn icon ghost" data-move="-1" aria-label="Yukarı"><?= icon('up') ?></button><button type="button" class="btn icon ghost" data-move="1" aria-label="Aşağı"><?= icon('down') ?></button>
      <button class="btn icon danger" type="submit" form="faq-del" name="id" value="<?= (int)$id ?>" title="Soruyu sil" aria-label="Soruyu sil"><?= icon('trash') ?></button></li>
    <?php endforeach ?>
  </ol>
  <div class="actions"><button class="btn gold" type="submit">Sıralamayı kaydet</button></div>
</form>
<form method="post" id="faq-del" onsubmit="return confirm('Bu soru silinsin mi?')"><?= csrf_field() ?><input type="hidden" name="delete" value="1"></form>
<?php endif ?>
