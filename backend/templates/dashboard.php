<h1>Genel bakış</h1>
<div class="grid">
  <a class="card stat" href="/yonetim/talepler" style="text-decoration:none;color:inherit"><b><?= e($stats['leads_new']) ?></b><span>Yeni talep</span></a>
  <div class="card stat"><b><?= e($stats['leads_30']) ?></b><span>Talep (30 gün)</span></div>
  <div class="card stat"><b><?= e(number_format((int)$stats['clicks'], 0, ',', '.')) ?></b><span>Organik tıklama (28 gün)</span></div>
  <div class="card stat"><b><?= e(number_format((int)$stats['impr'], 0, ',', '.')) ?></b><span>Gösterim (28 gün)</span></div>
  <a class="card stat" href="/yonetim/404" style="text-decoration:none;color:inherit"><b><?= e($stats['nf']) ?></b><span>404 yolu (7 gün)</span></a>
  <a class="card stat" href="/yonetim/ai-gorunurluk" style="text-decoration:none;color:inherit"><b><?= $stats['ai_rate'] === null ? '—' : e($stats['ai_rate']) . '%' ?></b><span>AI anılma oranı (45 gün)</span></a>
</div>

<div class="card">
  <h2 style="margin-top:0">Son yayın</h2>
  <?php if ($lastBuild): ?>
    <p><span class="pill <?= $lastBuild['status'] === 'success' ? 'good' : ($lastBuild['status'] === 'failed' ? 'bad' : '') ?>"><?= e($lastBuild['status']) ?></span>
    #<?= e($lastBuild['id']) ?> · <?= e($lastBuild['target']) ?> · <?= e($lastBuild['created_at']) ?> <?= e($lastBuild['message']) ?></p>
  <?php else: ?><p class="muted">Henüz yayın yapılmadı.</p><?php endif ?>
  <a class="btn gold" href="/yonetim/yayinla">Yayınla</a>
</div>

<div class="card">
  <h2 style="margin-top:0">SEO kontrolleri (<?= count($meta) ?>)</h2>
  <?php if (!$meta): ?><p><span class="pill good">Tüm title/description uzunlukları ve çeviriler tamam</span></p>
  <?php else: ?><table><tr><th>Öğe</th><th>Dil</th><th>Sorun</th></tr>
    <?php foreach (array_slice($meta, 0, 15) as $i): ?><tr><td><?= e($i['k']) ?></td><td><?= e($i['lang']) ?></td><td><?= e($i['msg']) ?></td></tr><?php endforeach ?></table>
  <?php endif ?>
</div>

<div class="grid" style="grid-template-columns:2fr 1fr">
  <div class="card"><h2 style="margin-top:0">En çok tıklanan sorgular (28 gün)</h2>
    <?php if (!$topQueries): ?><p class="muted">Search Console verisi yok. <code>cron/daily.php</code> ve GSC service account kurulumunu tamamlayın (README, "İşletim").</p>
    <?php else: ?><table><tr><th>Sorgu</th><th>Tık</th><th>Gösterim</th><th>Ort. sıra</th></tr>
      <?php foreach ($topQueries as $q): ?><tr><td><?= e($q['query']) ?></td><td><?= e($q['c']) ?></td><td><?= e($q['i']) ?></td><td><?= e($q['p']) ?></td></tr><?php endforeach ?></table><?php endif ?>
  </div>
  <div class="card"><h2 style="margin-top:0">Ülkeler</h2>
    <?php if (!$byCountry): ?><p class="muted">Veri yok.</p><?php else: ?><table><?php foreach ($byCountry as $c): ?><tr><td><?= e($c['country']) ?></td><td><?= e($c['c']) ?></td></tr><?php endforeach ?></table><?php endif ?>
  </div>
</div>
