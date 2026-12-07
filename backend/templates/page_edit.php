<?php use TBH\Labels; $live = (bool)array_filter($langs, fn($l) => $l['code'] === $lang && $l['active']); $path = Labels::path($key, $lang); ?>
<header class="head"><div><p class="crumb"><a href="/admin/sayfalar">Sayfalar</a> /</p><h1><?= e(Labels::route($key)) ?></h1></div>
  <?php if ($live): ?><a class="btn ghost" href="<?= e(Labels::site($path)) ?>" target="_blank" rel="noopener">Sayfayı görüntüle</a><?php endif ?></header>
<?php $base = '/admin/sayfalar?key=' . rawurlencode($key) . '&lang='; require __DIR__ . '/langbar.php'; ?>
<div class="split">
<form method="post" class="card" action="/admin/sayfalar">
  <?= csrf_field() ?><input type="hidden" name="key" value="<?= e($key) ?>"><input type="hidden" name="lang" value="<?= e($lang) ?>">
  <label for="h1">Sayfa başlığı (ziyaretçinin gördüğü)</label><input id="h1" type="text" name="h1" value="<?= e($row['h1'] ?? '') ?>" required>
  <label for="summary">Kısa tanıtım</label><textarea id="summary" name="summary" rows="5"><?= e($row['summary'] ?? '') ?></textarea>
  <p class="hint">Kim, ne, nerede sorularını 2–3 cümlede yanıtlayın.</p>
  <label for="title">Arama sonucu başlığı</label><input id="title" type="text" name="title" data-count="title" value="<?= e($row['title'] ?? '') ?>" placeholder="Boş bırakırsanız otomatik oluşturulur"><div id="title-c" class="counter"></div>
  <label for="description">Arama sonucu açıklaması</label><textarea id="description" name="description" data-count="description" rows="3" placeholder="Boş bırakırsanız kısa tanıtımdan oluşturulur"><?= e($row['description'] ?? '') ?></textarea><div id="description-c" class="counter"></div>
  <?php if ($key !== 'home' && $live): ?>
  <details><summary>Sayfa adresini değiştir</summary>
    <label for="slug">Sayfa adresi</label><input id="slug" type="text" name="slug" value="<?= e($slug) ?>">
    <p class="hint">Eski adres otomatik olarak yenisine yönlendirilir. Google sıralamasını korumak için gerekmedikçe değiştirmeyin.</p>
  </details>
  <?php endif ?>
  <label for="status">Durum</label>
  <select id="status" name="status"><?php foreach (Labels::PAGE_STATUS as $v => $t): ?><option value="<?= $v ?>" <?= ($row['status'] ?? 'draft') === $v ? 'selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button></div>
</form>
<div>
  <div class="card"><h2>Google'da görünümü</h2>
    <div class="serp"><div class="u">www.theboldhotel.com<?= e($path) ?></div><div class="t" id="serp-title"></div><div class="d" id="serp-description"></div></div></div>
  <?php $template = $tpl; if (isset(TBH\Structure::BLOCKS[$template])): $action = '/admin/sayfalar'; $hiddenFields = ['key' => $key, 'lang' => $lang]; require __DIR__ . '/blocks.php';
  elseif ($template === 'home'): ?><div class="card"><h2>Sayfa yapısı</h2><p class="hint">Bölümleri sıralayın, gizleyin ve içeriklerini düzenleyin.</p><a class="btn ghost" href="/admin/anasayfa?lang=<?= e($lang) ?>"><?= icon('edit') ?> Bölümleri düzenle</a></div><?php endif ?>
  <?php require __DIR__ . '/connections.php'; ?>
  <?php if ($lang !== 'tr' && $src): ?>
  <div class="card"><h2>Türkçe metin</h2><p><b><?= e($src['title']) ?></b></p><p class="muted"><?= e($src['description']) ?></p><p><?= e($src['summary']) ?></p></div>
  <?php endif ?>
</div>
</div>
