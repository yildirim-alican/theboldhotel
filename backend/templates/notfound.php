<h1>404 kayıtları</h1>
<p class="muted">Ziyaretçi ve botların ulaşamadığı yollar. En çok isabet alanlar üstte. “301 oluştur” ile yönlendirme ekleyin; eklenen yol bu listeden düşer.</p>
<table>
  <tr><th>Yol</th><th>İsabet</th><th>İlk / son</th><th>Referrer</th><th></th></tr>
  <?php foreach ($list as $r): ?>
  <tr><td><code><?= e($r['path']) ?></code></td><td><?= e($r['hits']) ?></td><td class="muted"><?= e($r['first_seen']) ?><br><?= e($r['last_seen']) ?></td><td class="muted" style="max-width:280px;word-break:break-all"><?= e($r['referrer']) ?></td>
    <td class="row"><a class="btn sm gold" href="/yonetim/yonlendirmeler?source=<?= e(rawurlencode($r['path'])) ?>">301 oluştur</a>
      <form method="post"><?= csrf_field() ?><button class="btn sm ghost" name="ignore" value="<?= e($r['path']) ?>">Yoksay</button></form></td></tr>
  <?php endforeach ?>
  <?php if (!$list): ?><tr><td colspan="5" class="muted">Kayıt yok.</td></tr><?php endif ?>
</table>
