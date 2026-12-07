<h1>Görseller</h1>
<p class="muted">Her görsele 8–16 kelimelik bir açıklama yazın; ekran okuyucular ve Google bunu kullanır. Yeni fotoğraf eklemek için teknik destek ekibine gönderin.</p>
<input type="search" class="search" placeholder="Görsel ara" aria-label="Görsel ara" data-filter="form.media-item">
<?php foreach ($items as $m): ?>
<form method="post" class="card media-item" id="m-<?= e($m['id']) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($m['id']) ?>">
  <div class="row" style="align-items:flex-start;flex-wrap:nowrap">
    <img src="<?= e(TBH\Labels::thumb($m['folder'], $m['id'])) ?>" alt="" width="200" height="133" style="object-fit:cover;object-position:<?= e($m['focus']) ?>;background:#eee;flex:none" loading="lazy">
    <div style="flex:1">
      <p><b><?= e($m['id']) ?></b> 
        <?= $m['featured'] ? '<span class="pill good">öne çıkan</span>' : '' ?>
        <?php foreach ($usage[$m['id']] ?? [] as $us): ?><span class="pill"><?= e(TBH\Labels::rooms()[substr($us, 4)] ?? $us) ?></span><?php endforeach ?></p>
      <?php foreach ($langs as $l): $alt = $alts[$m['id']][$l['code']] ?? ''; $wc = $alt === '' ? 0 : count(preg_split('/\s+/u', trim($alt))); ?>
        <label>Açıklama (<?= e(strtoupper($l['code'])) ?>) <span class="counter <?= $wc < 8 || $wc > 16 ? 'bad' : '' ?>"><?= $wc ?> kelime</span></label>
        <input type="text" name="alt[<?= e($l['code']) ?>]" value="<?= e($alt) ?>" lang="<?= e($l['code']) ?>">
      <?php endforeach ?>
      <div class="row"><label style="margin:8px 0 0">Kırpma odağı</label><select name="focus" style="width:150px"><?php $opts = ['50% 50%' => 'Orta', '50% 20%' => 'Üst', '50% 80%' => 'Alt', '20% 50%' => 'Sol', '80% 50%' => 'Sağ']; if (!isset($opts[$m['focus']])) $opts = [$m['focus'] => 'Özel'] + $opts; foreach ($opts as $v => $t): ?><option value="<?= e($v) ?>" <?= $v === $m['focus'] ? 'selected' : '' ?>><?= $t ?></option><?php endforeach ?></select><button class="btn sm gold" type="submit">Kaydet</button></div>
    </div>
  </div>
</form>
<?php endforeach ?>
