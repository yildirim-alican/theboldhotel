<h1>Arama ve yapay zekâ</h1>
<p class="muted">Ayda bir, hedef soruları ChatGPT, Perplexity, Gemini / AI Overviews, Copilot, Claude ve Yandex Alice'te sorun; otelin anılıp anılmadığını kaydedin.</p>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="grid">
    <div><label for="d">Tarih</label><input id="d" type="date" name="checked_on" value="<?= date('Y-m-d') ?>"></div>
    <div><label for="en">Asistan</label><select id="en" name="engine"><?php foreach (['ChatGPT', 'Perplexity', 'Gemini', 'AI Overviews', 'Copilot', 'Claude', 'Yandex Alice'] as $x): ?><option><?= $x ?></option><?php endforeach ?></select></div>
    <div><label for="lg">Dil</label><select id="lg" name="lang"><option value="tr">Türkçe</option><option value="en">İngilizce</option></select></div>
    <div><label for="pos">Sıra (varsa)</label><input id="pos" type="number" name="position" min="1"></div>
  </div>
  <label for="qq">Soru</label><input id="qq" type="text" name="query" list="targets" required placeholder="Mecidiyeköy'de jakuzili otel önerir misin?">
  <label for="cu">Kaynak gösterilen adres</label><input id="cu" type="url" name="cited_url">
  <label><input type="checkbox" name="mentioned" value="1"> The Bold Hotel Şişli yanıtta anıldı</label>
  <label for="nt">Not</label><input id="nt" type="text" name="note">
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button></div>
</form>
<?php if ($trend): ?>
<h2>Aylık anılma oranı</h2>
<table><tr><th>Ay</th><th>Asistan</th><th>Oran</th><th>Ölçüm</th></tr><?php foreach ($trend as $t): ?><tr><td><?= e($t['m']) ?></td><td><?= e($t['engine']) ?></td><td><?= e($t['rate']) ?>%</td><td><?= e($t['n']) ?></td></tr><?php endforeach ?></table>
<?php endif ?>
<h2>Son ölçümler</h2>
<table><tr><th>Tarih</th><th>Asistan</th><th>Dil</th><th>Soru</th><th>Anıldı</th><th>Kaynak</th></tr>
<?php foreach ($list as $r): ?><tr><td><?= e($r['checked_on']) ?></td><td><?= e($r['engine']) ?></td><td><?= e($r['lang']) ?></td><td><?= e($r['query']) ?></td><td><?= $r['mentioned'] ? '<span class="pill good">evet' . ($r['position'] ? ' #' . e($r['position']) : '') . '</span>' : '<span class="pill bad">hayır</span>' ?></td><td class="muted" style="word-break:break-all"><?= e($r['cited_url']) ?></td></tr><?php endforeach ?>
<?php if (!$list): ?><tr><td colspan="6" class="muted">Henüz ölçüm yok. Lansmandan önce başlangıç ölçümü alın.</td></tr><?php endif ?></table>
<h2>Hedef sorular</h2>
<p class="hint">Misafirin Google'a veya yapay zekâ asistanına yazacağı sorular. Her sorunun yanıtı hedef sayfada açıkça bulunmalı.</p>
<?php $clusters = ['bolge' => 'Bölge', 'konum' => 'Konum', 'oda' => 'Odalar', 'ulasim' => 'Ulaşım', 'saglik' => 'Sağlık', 'b2b' => 'Kurumsal', 'marka' => 'Marka', 'ozel' => 'Eklenen']; ?>
<datalist id="targets"><?php foreach ($keywords as $k): ?><option value="<?= e($k['query']) ?>"><?php endforeach ?></datalist>
<input type="search" class="search" placeholder="Soru ara" aria-label="Hedef soru ara" data-filter="#kw tr.q">
<form method="post"><?= csrf_field() ?>
<table id="kw"><tr><th>Konu</th><th>Dil</th><th>Soru</th><th>Hedef sayfa</th><th>Son ölçüm</th><th></th></tr>
<?php foreach ($keywords as $k): ?><tr class="q"><td><?= e($clusters[$k['cluster']] ?? $k['cluster']) ?></td><td><?= e($k['lang']) ?></td><td><?= e($k['query']) ?></td>
  <td><a href="/admin/sayfalar?key=<?= e($k['target_route']) ?>&lang=<?= e($k['lang']) ?>"><?= e(TBH\Labels::route((string)$k['target_route'])) ?></a></td>
  <td><?= $k['last'] === null ? '<span class="pill">ölçülmedi</span>' : ($k['last'] ? '<span class="pill good">anıldı</span>' : '<span class="pill bad">anılmadı</span>') ?></td>
  <td><button class="btn sm ghost" name="keyword_delete" value="<?= (int)$k['id'] ?>" onclick="return confirm('Bu hedef soru kaldırılsın mı?')">Kaldır</button></td></tr><?php endforeach ?></table></form>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="keyword">
  <div class="grid"><div><label for="kq">Yeni soru</label><input id="kq" type="text" name="query" required maxlength="250"></div>
    <div><label for="kl">Dil</label><select id="kl" name="lang"><option value="tr">Türkçe</option><option value="en">İngilizce</option></select></div>
    <div><label for="kr">Hedef sayfa</label><select id="kr" name="target_route"><?php foreach ($routes as $r): ?><option value="<?= e($r) ?>"><?= e(TBH\Labels::route($r)) ?></option><?php endforeach ?></select></div></div>
  <div class="actions"><button class="btn ghost" type="submit">Soru ekle</button></div></form>
