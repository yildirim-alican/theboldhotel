<h1>Denetim izi</h1>
<table>
  <tr><th>Zaman</th><th>Kullanıcı</th><th>İşlem</th><th>Öğe</th><th>Yeni değer</th></tr>
  <?php foreach ($list as $a): ?>
  <tr><td class="muted"><?= e($a['created_at']) ?></td><td><?= e($a['email'] ?? 'sistem') ?></td><td><?= e($a['action']) ?></td><td><?= e($a['entity']) ?> <?= e($a['entity_id']) ?></td>
    <td class="muted" style="max-width:420px;word-break:break-word"><?= e(mb_substr((string)$a['new_value'], 0, 300)) ?></td></tr>
  <?php endforeach ?>
</table>
