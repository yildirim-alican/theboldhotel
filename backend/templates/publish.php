<h1>Yayınla</h1>
<div class="card">
  <p>Yayınla, GitHub Actions'ı tetikler: içerik bu panelden çekilir, site derlenir, SEO/hreflang/llms.txt kontrolleri çalışır ve başarılıysa sunucuya yüklenir. Kontrollerden biri başarısız olursa canlı site <b>değişmez</b>.</p>
  <?php if ($issues): ?><div class="flash warn"><?= count($issues) ?> SEO sorunu var; bu haliyle derleme başarısız olabilir. <a href="/yonetim/sayfalar">Sayfalar ve SEO</a></div><?php endif ?>
  <form method="post" class="row"><?= csrf_field() ?>
    <button class="btn ghost" name="target" value="staging">Önizleme (staging)</button>
    <button class="btn gold" name="target" value="production" onclick="return confirm('Canlı siteye yayınlansın mı?')">Canlıya yayınla</button>
  </form>
</div>
<table>
  <tr><th>#</th><th>Hedef</th><th>Durum</th><th>Tetikleyen</th><th>Başlangıç</th><th>Bitiş</th><th>Mesaj</th></tr>
  <?php foreach ($jobs as $j): ?>
  <tr><td><?= e($j['id']) ?></td><td><?= e($j['target']) ?></td><td><span class="pill <?= $j['status'] === 'success' ? 'good' : ($j['status'] === 'failed' ? 'bad' : '') ?>"><?= e($j['status']) ?></span></td>
    <td><?= e($j['uname']) ?></td><td class="muted"><?= e($j['created_at']) ?></td><td class="muted"><?= e($j['finished_at']) ?></td>
    <td><?= e($j['message']) ?><?= $j['log_url'] ? ' · <a href="' . e($j['log_url']) . '" target="_blank" rel="noopener">log</a>' : '' ?></td></tr>
  <?php endforeach ?>
</table>
