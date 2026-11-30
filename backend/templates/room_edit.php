<h1>Oda: <?= e($row['name'] ?? $id) ?> <span class="pill"><?= e($lang) ?></span></h1>
<p class="row"><?php foreach ($langs as $l): ?><a class="btn sm <?= $l['code'] === $lang ? '' : 'ghost' ?>" href="?id=<?= e($id) ?>&lang=<?= e($l['code']) ?>"><?= e($l['name']) ?></a><?php endforeach ?></p>
<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="lang" value="<?= e($lang) ?>">
  <div class="grid">
    <div><label for="hms">HMS oda kodu</label><input id="hms" type="text" name="hms_code" value="<?= e($room['hms_code'] ?? '') ?>" placeholder="HMS'deki oda tipi kodu"></div>
    <div><label for="size">m² (boş = gösterilmez)</label><input id="size" type="number" step="0.1" name="size_m2" value="<?= e($room['size_m2']) ?>"></div>
    <div><label for="bed">Yatak</label><select id="bed" name="bed"><option value="">— (doğrulanmadı)</option><?php foreach (['single' => 'Tek kişilik', 'twin' => 'İki ayrı tek', 'double' => 'Çift kişilik', 'king' => 'King size', 'double_or_twin' => 'Çift veya iki ayrı'] as $k => $v): ?><option value="<?= $k ?>" <?= ($room['bed'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    <div><label for="omin">En az kişi</label><input id="omin" type="number" name="occupancy_min" value="<?= e($room['occupancy_min']) ?>"></div>
    <div><label for="omax">En çok kişi</label><input id="omax" type="number" name="occupancy_max" value="<?= e($room['occupancy_max']) ?>"></div>
    <div><label for="oextra">Talep üzerine ek kişi</label><input id="oextra" type="number" min="0" max="3" name="occupancy_extra" value="<?= e($room['occupancy_extra'] ?? 0) ?>"></div>
  </div>
  <label><input type="checkbox" name="verified" value="1" <?= !empty($room['verified']) ? 'checked' : '' ?>> m², yatak ve fotoğraflar otelce doğrulandı</label>
  <p class="muted">HMS kodu girilmeyen oda tipi için canlı müsaitlik gösterilemez; misafir talep bırakır.</p>
  <label for="name">Oda adı</label><input id="name" type="text" name="name" value="<?= e($row['name'] ?? '') ?>" required>
  <label for="title">Meta title</label><input id="title" type="text" name="title" data-count="title" value="<?= e($row['title'] ?? '') ?>" required><div id="title-c" class="counter"></div>
  <label for="description">Meta description</label><textarea id="description" name="description" data-count="description" rows="3"><?= e($row['description'] ?? '') ?></textarea><div id="description-c" class="counter"></div>
  <label for="summary">Özet (GEO)</label><textarea id="summary" name="summary" rows="4"><?= e($row['summary'] ?? '') ?></textarea>
  <label for="highlight">Öne çıkan cümle</label><input id="highlight" type="text" name="highlight" value="<?= e($row['highlight'] ?? '') ?>">
  <label for="view">Manzara</label><input id="view" type="text" name="view" value="<?= e($row['view'] ?? '') ?>">
  <p class="muted">Olanaklar ve görsel sırası: <code>tbh_room_amenities</code> / <code>tbh_room_media</code> (phpMyAdmin). Doğrulanmamış olanaklar (<code>tbh_amenities.verified = 0</code>) siteye yansımaz.</p>
  <p><button class="btn gold" type="submit">Kaydet</button> <a href="/admin/odalar">Listeye dön</a></p>
</form>
