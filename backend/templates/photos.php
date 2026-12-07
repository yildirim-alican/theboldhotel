<?php
/** Bir bölümün fotoğrafları: sıralı karolar, çıkar, yükle, kütüphaneden ekle. Üst formun parçasıdır.
 *  Beklenen: $pm = ['name' => 'images', 'ids' => [...], 'area' => 'Deluxe Oda', 'cover' => bool, 'off' => bool] */
use TBH\{Auth, Uploads};
$lib = Uploads::library();
$off = !empty($pm['off']);
?>
<div class="pm" data-photos data-name="<?= e($pm['name']) ?>[]" data-area="<?= e($pm['area']) ?>" <?= !empty($pm['cover']) ? 'data-cover' : '' ?>>
  <ul class="pm__grid">
  <?php foreach ($pm['ids'] as $id): if (!isset($lib[$id])) continue; ?>
    <li draggable="<?= $off ? 'false' : 'true' ?>"><img src="<?= e($lib[$id]['src']) ?>" alt="<?= e($lib[$id]['alt']) ?>" title="<?= e($lib[$id]['alt']) ?>" loading="lazy" width="200" height="133"><input type="hidden" name="<?= e($pm['name']) ?>[]" value="<?= e($id) ?>">
      <?php if (!$off): ?><span class="pm__acts"><button type="button" data-pm="-1" aria-label="Öne al">‹</button><button type="button" data-pm="1" aria-label="Geriye al">›</button><button type="button" data-pm="0" aria-label="Bu bölümden çıkar" title="Bu bölümden çıkar">×</button></span><?php endif ?></li>
  <?php endforeach ?>
  </ul>
  <?php if (!$off): ?><div class="row">
    <?php if (Auth::can('media')): ?><button type="button" class="btn sm" data-pm-upload><?= icon('plus') ?> Fotoğraf yükle</button><?php endif ?>
    <select data-photo data-pm-add aria-label="Kütüphaneden ekle"><option value="">Kütüphaneden ekle</option><?php foreach ($lib as $id => $m): ?><option value="<?= e($id) ?>" data-thumb="<?= e($m['src']) ?>"><?= e($m['alt']) ?></option><?php endforeach ?></select>
  </div><p class="hint">Sürükleyerek sıralayın<?= !empty($pm['cover']) ? '; ilk fotoğraf kapaktır' : '' ?>. Değişiklik “Kaydet” ile işlenir.</p><?php endif ?>
</div>
