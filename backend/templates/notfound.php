<h1>Bulunamayan sayfalar</h1>
<p class="muted">Ziyaretçilerin açamadığı adresler. “Yönlendir” ile doğru sayfaya bağlayın. Otomatik bot taramaları listeye alınmaz.</p>
<table>
  <tr><th>Adres</th><th>Kez</th><th>İlk / son</th><th>Geldiği yer</th><th></th></tr>
  <?php foreach ($list as $r): ?>
  <tr><td><?= e($r['path']) ?></td><td><?= e($r['hits']) ?></td><td class="muted"><?= e($r['first_seen']) ?><br><?= e($r['last_seen']) ?></td><td class="muted" style="max-width:280px;word-break:break-all"><?= e($r['referrer']) ?></td>
    <td class="row"><a class="btn sm gold" href="/admin/yonlendirmeler?source=<?= e(rawurlencode($r['path'])) ?>">Yönlendir</a>
      <form method="post"><?= csrf_field() ?><button class="btn sm ghost" name="ignore" value="<?= e($r['path']) ?>">Yoksay</button></form></td></tr>
  <?php endforeach ?>
  <?php if (!$list): ?><tr><td colspan="5" class="muted">Kayıt yok.</td></tr><?php endif ?>
</table>
