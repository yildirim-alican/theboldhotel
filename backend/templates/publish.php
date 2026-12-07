<h1>Yayınla</h1>
<div class="card">
  <p>Panelde yaptığınız değişiklikler “Canlıya yayınla” ile siteye aktarılır. Önce otomatik kontroller çalışır; bir sorun çıkarsa canlı site <b>değişmez</b>.</p>
  <?php if ($issues): ?><div class="flash warn"><?= count($issues) ?> uyarı var; bu haliyle yayın tamamlanmayabilir. <a href="/admin/saglik">Ayrıntılar</a></div><?php endif ?>
  <form method="post" class="row"><?= csrf_field() ?>
    <button class="btn ghost" name="target" value="staging">Önizleme hazırla</button>
    <button class="btn gold" name="target" value="production" onclick="return confirm('Canlı siteye yayınlansın mı?')">Canlıya yayınla</button>
  </form>
</div>
<h2>Yayın geçmişi</h2>
<table>
  <tr><th>Nereye</th><th>Durum</th><th>Kim</th><th>Başlangıç</th><th>Bitiş</th></tr>
  <?php foreach ($jobs as $j): ?>
  <tr><td><?= e(TBH\Labels::TARGET[$j['target']] ?? '') ?></td><td><span class="pill <?= $j['status'] === 'success' ? 'good' : ($j['status'] === 'failed' ? 'bad' : '') ?>"><?= e(TBH\Labels::BUILD[$j['status']] ?? '') ?></span></td>
    <td><?= e($j['uname']) ?></td><td class="muted"><?= e(TBH\Labels::when($j['created_at'])) ?></td><td class="muted"><?= e(TBH\Labels::when($j['finished_at'])) ?></td></tr>
  <?php endforeach ?>
  <?php if (!$jobs): ?><tr><td colspan="5" class="muted">Henüz yayın yapılmadı.</td></tr><?php endif ?>
</table>
