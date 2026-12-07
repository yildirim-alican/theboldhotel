<?php
/** Kapak modülü: slogan ve arka plan (video → fotoğraf → poster). Ana sayfa formunun parçasıdır. */
use TBH\{HomePage, Labels};
$off = $translator ? 'disabled' : '';
// Seçili klipler kayıtlı sırayla üstte, diğerleri altta
$on = $opts['hero_clips'] ?? array_column($clips, 'file');
usort($clips, fn($a, $b) => (($i = array_search($a['file'], $on, true)) === false ? 999 : $i) <=> (($j = array_search($b['file'], $on, true)) === false ? 999 : $j));
$thumbs = [];
foreach ($media as $m) if (Labels::hasMedia($m['id'], $m['folder'])) $thumbs[$m['id']] = Labels::thumb($m['folder'], $m['id']);
$photos = array_values(array_unique(array_merge(array_intersect($opts['hero_photos'], array_keys($thumbs)), array_keys($thumbs))));
$label = fn(string $file) => ucfirst(str_replace('-', ' ', str_replace('the-bold-hotel-istanbul-', '', $file)));
?>
<div class="module">
  <div class="module__bar"><span class="module__ico"><?= icon('eye') ?></span><div class="grow"><b>Kapak</b><span class="muted">Slogan, rezervasyon şeridi ve arka plan görüntüsü; her zaman en üsttedir</span></div><span title="Her zaman görünür" class="muted"><?= icon('lock') ?></span></div>
  <details class="module__body"><summary><?= icon('edit') ?> Slogan</summary>
    <div class="module__grid"><div>
      <?php foreach (HomePage::HERO as $field => [$name, $rows]): $id = "hero-$field"; $v = $text['hero'][$field] ?? ''; ?>
        <label for="<?= $id ?>"><?= e($name) ?></label>
        <?php if ($rows === 1): ?><input id="<?= $id ?>" type="text" name="t[hero][<?= $field ?>]" value="<?= e($v) ?>">
        <?php else: ?><textarea id="<?= $id ?>" name="t[hero][<?= $field ?>]" rows="<?= $rows ?>"><?= e($v) ?></textarea><?php endif ?>
      <?php endforeach ?>
    </div><div><p class="hint">Slogan tek satırda görünür; kelimeler sırayla değişir. İlk satırdaki kelimeler arama motorlarının gördüğü başlıktır.</p></div></div>
  </details>
  <details class="module__body"><summary><?= icon('edit') ?> Arka plan: video ve fotoğraf</summary>
    <div class="module__grid"><div>
      <label for="hero_mode">Arka planda ne oynasın?</label>
      <select id="hero_mode" name="hero_mode" <?= $off ?>><option value="video">Videolar (video açılmazsa fotoğraflar)</option><option value="photo" <?= $opts['hero_mode'] === 'photo' ? 'selected' : '' ?>>Yalnızca fotoğraflar</option></select>
      <h3>Videolar, oynatma sırasıyla</h3>
      <ol class="sortable scrolllist" data-sortable>
        <?php foreach ($clips as $c): ?>
        <li><span class="grip" draggable="true"><?= icon('grip') ?></span><label class="check"><input type="checkbox" name="clips[]" value="<?= e($c['file']) ?>" <?= in_array($c['file'], $on, true) ? 'checked' : '' ?> <?= $off ?>> <?= e($label($c['file'])) ?> <span class="muted"><?= round($c['hold'] / 1000, 1) ?> sn</span></label>
          <a class="btn icon ghost" href="<?= e(Labels::site('/media/hero/' . $c['file'] . '.mp4')) ?>" target="_blank" rel="noopener" title="İzle" aria-label="<?= e($label($c['file'])) ?> izle"><?= icon('eye') ?></a>
          <button type="button" class="btn icon ghost" data-move="-1" aria-label="Yukarı"><?= icon('up') ?></button><button type="button" class="btn icon ghost" data-move="1" aria-label="Aşağı"><?= icon('down') ?></button></li>
        <?php endforeach ?>
      </ol>
      <label for="hero_videos">Kendi videonuzun yolu (her satıra bir tane, ör. /media/hero/otel.mp4)</label>
      <textarea id="hero_videos" name="hero_videos" rows="2" <?= $off ?>><?= e($opts['hero_videos']) ?></textarea>
      <p class="hint">Dosya sitenin medya klasöründe olmalı. Kendi videolarınız listedekilerden önce oynar.</p>
    </div><div>
      <h3>Yedek fotoğraflar, gösterim sırasıyla</h3>
      <p class="hint">Video seçili değilse, açılamazsa veya “Yalnızca fotoğraflar” seçiliyse gösterilir. Fotoğraf da yoksa sabit kapak karesi kalır.</p>
      <ul class="thumbs sortable scrolllist" data-sortable="grid"><?php foreach ($photos as $id): ?>
        <li draggable="true"><img src="<?= e($thumbs[$id]) ?>" alt="<?= e($id) ?>" loading="lazy" width="160" height="107"><span class="row"><label class="check"><input type="checkbox" name="hero_photos[]" value="<?= e($id) ?>" aria-label="<?= e($id) ?> göster" <?= in_array($id, $opts['hero_photos'], true) ? 'checked' : '' ?> <?= $off ?>> göster</label></span></li>
      <?php endforeach ?></ul>
    </div></div>
  </details>
</div>
