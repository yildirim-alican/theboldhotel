<h1>Diller</h1>
<p class="muted">“Aktif” dil sitede yayınlanır. “İndekslenebilir” yalnızca ana dil revizyonu tamamlanınca açılmalı; kapalıyken sayfalar <code>noindex</code> olur ve sitemap'e girmez.</p>
<table>
  <tr><th>Kod</th><th>Ad</th><th>Yön</th><th>Önek</th><th>Sayfa çevirisi</th><th>Aktif</th><th>İndekslenebilir</th></tr>
  <?php foreach ($langs as $l): ?>
  <tr>
    <td><?= e($l['code']) ?><?= $l['is_default'] ? ' <span class="pill">varsayılan</span>' : '' ?><?= $l['is_x_default'] ? ' <span class="pill">x-default</span>' : '' ?></td>
    <td><?= e($l['name']) ?></td><td><?= e($l['dir']) ?></td><td>/<?= e($l['prefix']) ?></td><td><?= e($l['pages']) ?></td>
    <?php foreach (['active', 'indexable'] as $field): ?>
      <td><form method="post"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($l['code']) ?>"><input type="hidden" name="field" value="<?= $field ?>">
        <button class="btn sm <?= $l[$field] ? 'gold' : 'ghost' ?>" <?= $l['is_default'] ? 'disabled' : '' ?>><?= $l[$field] ? 'Açık' : 'Kapalı' ?></button></form></td>
    <?php endforeach ?>
  </tr>
  <?php endforeach ?>
</table>
<p class="muted">Yeni dil eklemek için <code>tbh_languages</code> tablosuna satır ekleyin (phpMyAdmin) ve ön yüzde <code>src/i18n/ui.ts</code> arayüz metinlerini doldurun.</p>
