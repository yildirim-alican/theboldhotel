<h1>Odalar</h1>
<table>
  <tr><th>Oda</th><th>m²</th><th>Kişi</th><th>Görseller</th><th>Düzenle</th></tr>
  <?php foreach ($list as $r): ?>
  <tr><td><b><?= e($r['name']) ?></b> <span class="muted"><?= e($r['id']) ?></span></td><td><?= e($r['size_m2']) ?></td><td><?= e($r['occupancy_min']) ?>–<?= e($r['occupancy_max']) ?></td>
    <td><?= count(json_decode($r['images'], true)) ?></td>
    <td class="row"><?php foreach ($langs as $l): ?><a class="btn sm ghost" href="?id=<?= e($r['id']) ?>&lang=<?= e($l['code']) ?>"><?= e($l['code']) ?></a><?php endforeach ?></td></tr>
  <?php endforeach ?>
</table>
