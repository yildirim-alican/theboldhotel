<?php use TBH\{Auth, Labels}; $path = Labels::path('room-' . $id, $lang); $full = Auth::user()['role'] !== 'translator'; ?>
<header class="head"><div><p class="crumb"><a href="/admin/odalar">Odalar</a> /</p><h1><?= e($row['name'] ?? $id) ?></h1></div>
  <a class="btn ghost" href="<?= e(Labels::site($path)) ?>" target="_blank" rel="noopener">Sayfayı görüntüle</a></header>
<nav class="tabs"><?php foreach ($langs as $l): if (!$l['active'] && $l['code'] !== $lang) continue; ?><a class="<?= $l['code'] === $lang ? 'on' : '' ?>" href="?id=<?= e($id) ?>&lang=<?= e($l['code']) ?>"><?= e($l['name']) ?></a><?php endforeach ?></nav>
<div class="split">
<form method="post" action="/admin/odalar">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="lang" value="<?= e($lang) ?>">
  <div class="card"><h2>Metinler</h2>
    <label for="name">Oda adı</label><input id="name" type="text" name="name" value="<?= e($row['name'] ?? '') ?>" required>
    <label for="summary">Kısa tanıtım</label><textarea id="summary" name="summary" rows="4"><?= e($row['summary'] ?? '') ?></textarea>
    <label for="highlight">Öne çıkan cümle</label><input id="highlight" type="text" name="highlight" value="<?= e($row['highlight'] ?? '') ?>">
    <label for="view">Manzara</label><input id="view" type="text" name="view" value="<?= e($row['view'] ?? '') ?>">
    <label for="title">Arama sonucu başlığı</label><input id="title" type="text" name="title" data-count="title" value="<?= e($row['title'] ?? '') ?>" placeholder="Boş bırakırsanız otomatik oluşturulur"><div id="title-c" class="counter"></div>
    <label for="description">Arama sonucu açıklaması</label><textarea id="description" name="description" data-count="description" rows="3"><?= e($row['description'] ?? '') ?></textarea><div id="description-c" class="counter"></div>
  </div>
  <?php if ($full): ?>
  <div class="card"><h2>Oda bilgileri</h2>
    <div class="grid">
      <div><label for="size">Büyüklük (m²)</label><input id="size" type="number" step="0.1" name="size_m2" value="<?= e($room['size_m2']) ?>"></div>
      <div><label for="bed">Yatak</label><select id="bed" name="bed"><option value="">Belirtilmedi</option><?php foreach (['single' => 'Tek kişilik', 'twin' => 'İki ayrı tek', 'double' => 'Çift kişilik', 'king' => 'King size', 'double_or_twin' => 'Çift veya iki ayrı'] as $k => $v): ?><option value="<?= $k ?>" <?= ($room['bed'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
      <div><label for="omin">En az kişi</label><input id="omin" type="number" name="occupancy_min" value="<?= e($room['occupancy_min']) ?>"></div>
      <div><label for="omax">En çok kişi</label><input id="omax" type="number" name="occupancy_max" value="<?= e($room['occupancy_max']) ?>"></div>
      <div><label for="oextra">Talep üzerine ek kişi</label><input id="oextra" type="number" min="0" max="3" name="occupancy_extra" value="<?= e($room['occupancy_extra'] ?? 0) ?>"></div>
    </div>
    <label class="check"><input type="checkbox" name="verified" value="1" <?= !empty($room['verified']) ? 'checked' : '' ?>> Büyüklük, yatak ve fotoğraflar otelce doğrulandı</label>
  </div>
  <div class="card"><h2>Olanaklar</h2>
    <input type="hidden" name="amenities_sent" value="1">
    <div class="checkgrid"><?php foreach ($amenities as $a): ?><label class="check"><input type="checkbox" name="amenities[]" value="<?= e($a['id']) ?>" <?= $a['on'] ? 'checked' : '' ?>> <?= e($a['name']) ?></label><?php endforeach ?></div>
  </div>
  <div class="card"><h2>Fotoğraflar</h2>
    <p class="hint">Sitede görünecek fotoğrafları işaretleyin ve sürükleyerek sıralayın; ilk sıradaki kapak olur. <a href="/admin/medya" target="_blank">Yeni fotoğraf yükle ↗</a></p>
    <input type="hidden" name="images_sent" value="1">
    <ul class="thumbs sortable" data-sortable="grid"><?php foreach ($images as $m): ?>
      <li draggable="true"><img src="<?= e($m['src']) ?>" alt="<?= e($m['id']) ?>" loading="lazy" width="160" height="107">
        <span class="row"><label class="check"><input type="checkbox" name="images[]" value="<?= e($m['id']) ?>" aria-label="<?= e($m['id']) ?> göster" <?= $m['pos'] ? 'checked' : '' ?>> göster</label><button type="button" class="btn icon ghost" data-move="-1" aria-label="Öne al"><?= icon('left') ?></button><button type="button" class="btn icon ghost" data-move="1" aria-label="Geriye al"><?= icon('right') ?></button></span></li>
    <?php endforeach ?></ul>
  </div>
  <?php endif ?>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button></div>
</form>
<div><?php $template = 'room'; $action = '/admin/odalar'; $hiddenFields = ['id' => $id, 'lang' => $lang]; require __DIR__ . '/blocks.php'; require __DIR__ . '/connections.php'; ?>
<?php if ($full): ?><form method="post" action="/admin/odalar" class="card" onsubmit="return confirm('Oda siteden kaldırılacak ve bilgileri silinecek. Devam edilsin mi?')">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($id) ?>">
  <h2>Odayı kaldır</h2><p class="hint">Sayfa adresi Odalar sayfasına yönlendirilir. Rezervasyon kodu <a href="/admin/rezervasyon">Rezervasyon sistemi</a> ekranından girilir.</p>
  <button class="btn danger" type="submit"><?= icon('trash') ?> Odayı kaldır</button></form><?php endif ?></div>
</div>
