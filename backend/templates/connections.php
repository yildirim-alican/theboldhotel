<?php /** $conn: [başlık => [[metin, adres|null], …]] — sayfanın bağlantılı olduğu yerler */ ?>
<div class="card"><h2>Bu sayfanın bağlantıları</h2>
  <?php foreach ($conn as $head => $items): ?>
    <h3><?= e($head) ?></h3>
    <?php if (!$items): ?><p class="muted">Yok</p><?php else: ?><ul class="plain">
      <?php foreach (array_slice($items, 0, 8) as [$text, $href]): ?><li><?php if ($href): ?><a href="<?= e($href) ?>"><?= e($text) ?></a><?php else: ?><?= e($text) ?><?php endif ?></li><?php endforeach ?>
      <?php if (count($items) > 8): ?><li class="muted">ve <?= count($items) - 8 ?> tane daha</li><?php endif ?>
    </ul><?php endif ?>
  <?php endforeach ?>
</div>
