<?php /** $conn: [başlık => [[metin, adres|null], …]] — sayfanın bağlantılı olduğu yerler; boş başlıklar gösterilmez, kapalı başlar */ $conn = array_filter($conn); ?>
<?php if ($conn): ?>
<details class="card"><summary><b>Bu sayfanın bağlantıları</b> <span class="pill"><?= array_sum(array_map('count', $conn)) ?></span></summary>
  <?php foreach ($conn as $head => $items): ?>
    <h3><?= e($head) ?></h3><ul class="plain">
      <?php foreach (array_slice($items, 0, 8) as [$text, $href]): ?><li><?php if ($href): ?><a href="<?= e($href) ?>"><?= e($text) ?></a><?php else: ?><?= e($text) ?><?php endif ?></li><?php endforeach ?>
      <?php if (count($items) > 8): ?><li class="muted">ve <?= count($items) - 8 ?> tane daha</li><?php endif ?>
    </ul>
  <?php endforeach ?>
</details>
<?php endif ?>
