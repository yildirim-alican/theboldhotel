<h1>Yönlendirmeler</h1>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="grid" style="grid-template-columns:2fr 2fr 1fr">
    <div><label for="source">Kaynak yol</label><input id="source" type="text" name="source" value="<?= e($prefill) ?>" placeholder="/eski-sayfa/" required></div>
    <div><label for="target">Hedef (410 için boş)</label><input id="target" type="text" name="target" placeholder="/yeni-sayfa/"></div>
    <div><label for="code">Kod</label><select id="code" name="code"><option>301</option><option>302</option><option>410</option></select></div>
  </div>
  <label for="note">Not</label><input id="note" type="text" name="note">
  <p><button class="btn gold" type="submit">Ekle / güncelle</button></p>
</form>
<table>
  <tr><th>Kaynak</th><th>Hedef</th><th>Kod</th><th>İsabet</th><th>Son</th><th>Not</th><th></th></tr>
  <?php foreach ($list as $r): ?>
  <tr style="<?= $r['active'] ? '' : 'opacity:.45' ?>"><td><code><?= e($r['source']) ?></code><?= $r['is_regex'] ? ' <span class="pill">regex</span>' : '' ?></td><td><?= e($r['target'] ?? '—') ?></td><td><?= e($r['code']) ?></td><td><?= e($r['hits']) ?></td><td class="muted"><?= e($r['last_hit_at']) ?></td><td class="muted"><?= e($r['note']) ?></td>
    <td><?php if ($r['active']): ?><form method="post"><?= csrf_field() ?><button class="btn sm ghost" name="delete" value="<?= e($r['id']) ?>">Pasifleştir</button></form><?php endif ?></td></tr>
  <?php endforeach ?>
</table>
