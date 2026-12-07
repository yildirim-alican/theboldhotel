<h1>Diller</h1>
<p class="muted">“Yayında” olan dil sitede görünür. “Google’da görünür” seçeneğini yalnızca çeviriler gözden geçirildikten sonra açın.</p>
<table>
  <tr><th>Dil</th><th>Hazır sayfa</th><th>Yayında</th><th>Google’da görünür</th></tr>
  <?php foreach ($langs as $l): ?>
  <tr>
    <td><b><?= e($l['name']) ?></b><?= $l['is_default'] ? ' <span class="pill">ana dil</span>' : '' ?></td>
    <td><?= e($l['pages']) ?></td>
    <?php foreach (['active', 'indexable'] as $field): ?>
      <td><form method="post"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($l['code']) ?>"><input type="hidden" name="field" value="<?= $field ?>">
        <button class="btn sm <?= $l[$field] ? 'gold' : 'ghost' ?>" <?= $l['is_default'] ? 'disabled' : '' ?>><?= $l[$field] ? 'Açık' : 'Kapalı' ?></button></form></td>
    <?php endforeach ?>
  </tr>
  <?php endforeach ?>
</table>
<p class="muted">Listede olmayan bir dil için teknik destek ekibine başvurun.</p>
