<h1>Menü</h1>
<p class="muted">Sürükleyin ya da okları kullanın. Siteye bir sonraki yayında yansır.</p>
<form method="post">
  <?= csrf_field() ?>
  <div class="split even">
    <?php foreach ($lists as $key => [$head, $help, $items]): ?>
    <section class="card"><h2><?= e($head) ?></h2><p class="hint"><?= e($help) ?></p>
      <ol class="sortable" data-sortable>
        <?php foreach ($items as $k => [$label, $on]): ?>
        <li draggable="true"><span class="grip" aria-hidden="true"><?= icon('grip') ?></span><input type="hidden" name="order[<?= $key ?>][]" value="<?= e($k) ?>">
          <label class="check"><input type="checkbox" class="switch" name="show[<?= $key ?>][]" value="<?= e($k) ?>" <?= $on ? 'checked' : '' ?>> <?= e($label) ?></label>
          <button type="button" class="btn icon ghost" data-move="-1" aria-label="<?= e($label) ?> yukarı"><?= icon('up') ?></button><button type="button" class="btn icon ghost" data-move="1" aria-label="<?= e($label) ?> aşağı"><?= icon('down') ?></button></li>
        <?php endforeach ?>
      </ol></section>
    <?php endforeach ?>
  </div>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button></div>
</form>
