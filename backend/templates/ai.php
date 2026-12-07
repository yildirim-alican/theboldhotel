<h1>Yapay zekâ görünürlüğü</h1>
<p class="muted">Ayda bir, hedef soruları ChatGPT, Perplexity, Gemini / AI Overviews, Copilot, Claude ve Yandex Alice'te sorun; otelin anılıp anılmadığını kaydedin.</p>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="grid">
    <div><label for="d">Tarih</label><input id="d" type="date" name="checked_on" value="<?= date('Y-m-d') ?>"></div>
    <div><label for="en">Asistan</label><select id="en" name="engine"><?php foreach (['ChatGPT', 'Perplexity', 'Gemini', 'AI Overviews', 'Copilot', 'Claude', 'Yandex Alice'] as $x): ?><option><?= $x ?></option><?php endforeach ?></select></div>
    <div><label for="lg">Dil</label><input id="lg" type="text" name="lang" value="tr"></div>
    <div><label for="pos">Sıra (varsa)</label><input id="pos" type="number" name="position" min="1"></div>
  </div>
  <label for="qq">Soru</label><input id="qq" type="text" name="query" required placeholder="Mecidiyeköy'de jakuzili otel önerir misin?">
  <label for="cu">Kaynak gösterilen adres</label><input id="cu" type="url" name="cited_url">
  <label><input type="checkbox" name="mentioned" value="1"> The Bold Hotel Şişli yanıtta anıldı</label>
  <label for="nt">Not</label><input id="nt" type="text" name="note">
  <p><button class="btn gold" type="submit">Kaydet</button></p>
</form>
<?php if ($trend): ?>
<h2>Aylık anılma oranı</h2>
<table><tr><th>Ay</th><th>Asistan</th><th>Oran</th><th>Ölçüm</th></tr><?php foreach ($trend as $t): ?><tr><td><?= e($t['m']) ?></td><td><?= e($t['engine']) ?></td><td><?= e($t['rate']) ?>%</td><td><?= e($t['n']) ?></td></tr><?php endforeach ?></table>
<?php endif ?>
<h2>Son ölçümler</h2>
<table><tr><th>Tarih</th><th>Asistan</th><th>Dil</th><th>Soru</th><th>Anıldı</th><th>Kaynak</th></tr>
<?php foreach ($list as $r): ?><tr><td><?= e($r['checked_on']) ?></td><td><?= e($r['engine']) ?></td><td><?= e($r['lang']) ?></td><td><?= e($r['query']) ?></td><td><?= $r['mentioned'] ? '<span class="pill good">evet' . ($r['position'] ? ' #' . e($r['position']) : '') . '</span>' : '<span class="pill bad">hayır</span>' ?></td><td class="muted" style="word-break:break-all"><?= e($r['cited_url']) ?></td></tr><?php endforeach ?>
<?php if (!$list): ?><tr><td colspan="6" class="muted">Henüz ölçüm yok. Lansmandan önce başlangıç ölçümü alın.</td></tr><?php endif ?></table>
<?php if ($keywords): ?><h2>Hedef sorular</h2><table><tr><th>Konu</th><th>Dil</th><th>Soru</th><th>Hedef sayfa</th></tr><?php foreach ($keywords as $k): ?><tr><td><?= e($k['cluster']) ?></td><td><?= e($k['lang']) ?></td><td><?= e($k['query']) ?></td><td><?= e(TBH\Labels::route((string)$k['target_route'])) ?></td></tr><?php endforeach ?></table><?php endif ?>
