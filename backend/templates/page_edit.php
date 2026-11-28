<h1>Sayfa: <?= e($key) ?> <span class="pill"><?= e($lang) ?></span></h1>
<p class="row"><?php foreach ($langs as $l): ?><a class="btn sm <?= $l['code'] === $lang ? '' : 'ghost' ?>" href="?key=<?= e($key) ?>&lang=<?= e($l['code']) ?>"><?= e($l['name']) ?></a><?php endforeach ?></p>
<div class="grid" style="grid-template-columns:3fr 2fr">
<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="key" value="<?= e($key) ?>"><input type="hidden" name="lang" value="<?= e($lang) ?>">
  <label for="title">Meta title</label><input id="title" type="text" name="title" data-count="title" value="<?= e($row['title'] ?? '') ?>" required><div id="title-c" class="counter"></div>
  <label for="description">Meta description</label><textarea id="description" name="description" data-count="description" rows="3" required><?= e($row['description'] ?? '') ?></textarea><div id="description-c" class="counter"></div>
  <label for="h1">H1</label><input id="h1" type="text" name="h1" value="<?= e($row['h1'] ?? '') ?>" required>
  <label for="summary">Cevap özeti (GEO) — kim, ne, nerede; 2–3 cümle, sayı ve isimlerle</label><textarea id="summary" name="summary" rows="5"><?= e($row['summary'] ?? '') ?></textarea>
  <?php if ($key !== 'home'): ?>
    <label for="slug">URL slug</label><input id="slug" type="text" name="slug" value="<?= e($slug) ?>"><p class="muted">Değiştirirseniz eski URL için 301 otomatik eklenir. Mevcut sıralamaları korumak için TR sluglarını değiştirmeyin.</p>
  <?php endif ?>
  <label for="status">Çeviri durumu</label>
  <select id="status" name="status"><?php foreach (['draft' => 'Taslak', 'llm' => 'LLM önerisi', 'reviewed' => 'Revize edildi', 'approved' => 'Onaylı'] as $v => $t): ?><option value="<?= $v ?>" <?= ($row['status'] ?? 'draft') === $v ? 'selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
  <p><button class="btn gold" type="submit">Kaydet</button> <a href="/yonetim/sayfalar">Listeye dön</a></p>
</form>
<div>
  <div class="card"><h2 style="margin-top:0">Google önizlemesi</h2>
    <div class="serp"><div class="u">www.theboldhotel.com › …</div><div class="t" id="serp-title"></div><div class="d" id="serp-description"></div></div></div>
  <?php if ($lang !== 'tr' && $src): ?>
  <div class="card"><h2 style="margin-top:0">Kaynak (TR)</h2>
    <p><b><?= e($src['title']) ?></b></p><p class="muted"><?= e($src['description']) ?></p><p><?= e($src['summary']) ?></p></div>
  <?php endif ?>
</div>
</div>
