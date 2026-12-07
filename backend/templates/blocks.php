<?php /** Sayfa haritası kartı. $template: şablon adı, $action: formun gönderileceği adres, $hiddenFields: ek gizli alanlar */
$off = TBH\Structure::hidden(); $can = TBH\Auth::user()['role'] !== 'translator'; ?>
<form method="post" action="<?= e($action) ?>" class="card">
  <?= csrf_field() ?><input type="hidden" name="action" value="blocks"><?php foreach ($hiddenFields as $n => $v): ?><input type="hidden" name="<?= e($n) ?>" value="<?= e($v) ?>"><?php endforeach ?>
  <h2>Sayfa yapısı</h2>
  <p class="hint">Sayfada yukarıdan aşağıya görünen sırayla. Düğmeyi kapattığınız bölüm sitede gösterilmez<?= $template === 'room' ? '; seçim tüm oda sayfalarında geçerlidir' : ($template === 'blog' ? '; kart seçimleri sitedeki tüm yazı kartlarında geçerlidir' : '') ?>.</p>
  <ol class="map">
    <?php foreach (TBH\Structure::BLOCKS[$template] as [$key, $name, $source, $href]): ?>
    <li class="<?= $key === null ? 'fixed' : '' ?>"><div><b><?= e($name) ?></b><span class="muted"><?= e($source) ?></span></div>
      <?php if ($href): ?><a class="btn icon ghost" href="<?= e($href) ?>" title="İçeriği düzenle" aria-label="<?= e($name) ?> içeriğini düzenle"><?= icon('edit') ?></a><?php endif ?>
      <?php if ($key === null): ?><span title="Her zaman görünür" class="muted"><?= icon('lock') ?></span><?php else: ?><input type="checkbox" class="switch" name="show[]" value="<?= e($key) ?>" aria-label="<?= e($name) ?> göster" <?= in_array("$template.$key", $off, true) ? '' : 'checked' ?> <?= $can ? '' : 'disabled' ?>><?php endif ?></li>
    <?php endforeach ?>
  </ol>
  <?php if ($can): ?><div class="actions"><button class="btn ghost" type="submit"><?= icon('check') ?> Yapıyı kaydet</button></div><?php endif ?>
</form>
