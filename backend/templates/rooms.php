<h1>Odalar</h1>
<table>
  <tr><th>Oda</th><th>m²</th><th>Kişi</th><th>Fotoğraf</th><th>Dil</th></tr>
  <?php foreach ($list as $r): ?>
  <tr><td><b><a href="?id=<?= e($r['id']) ?>&lang=tr"><?= e($r['name']) ?></a></b></td><td><?= $r['size_m2'] !== null ? e((float)$r['size_m2']) : '—' ?></td><td><?= e($r['occupancy_min']) ?>–<?= e($r['occupancy_max']) ?></td>
    <td><?= (int)$r['media_count'] ?></td>
    <td><div class="row"><?php foreach ($langs as $l): if (!$l['active']) continue; ?><a class="btn sm ghost" href="?id=<?= e($r['id']) ?>&lang=<?= e($l['code']) ?>"><?= e(strtoupper($l['code'])) ?></a><?php endforeach ?></div></td></tr>
  <?php endforeach ?>
</table>
