<header class="head"><div><h1>Odalar</h1><p class="muted">Buradaki sıra sitede de aynen kullanılır. Sürükleyin veya okları kullanın.</p></div></header>
<?php $can = TBH\Auth::user()['role'] !== 'translator'; ?>
<form method="post" action="/admin/odalar"><?= csrf_field() ?><input type="hidden" name="action" value="sort">
  <ol class="sortable rooms" data-sortable>
    <?php foreach ($list as $r): ?>
    <li draggable="<?= $can ? 'true' : 'false' ?>"><?php if ($can): ?><span class="grip" aria-hidden="true">⠿</span><input type="hidden" name="order[]" value="<?= e($r['id']) ?>"><?php endif ?>
      <?php if ($r['cover']): ?><img src="<?= e($r['cover']) ?>" alt="" width="96" height="64" loading="lazy"><?php else: ?><span class="noimg">Fotoğraf yok</span><?php endif ?>
      <div class="grow"><a href="?id=<?= e($r['id']) ?>&lang=tr"><b><?= e($r['name']) ?></b></a><span class="muted"><?= $r['size_m2'] !== null ? e((float)$r['size_m2']) . ' m² · ' : '' ?><?= e($r['occupancy_min']) ?>–<?= e($r['occupancy_max']) ?> kişi · <?= (int)$r['media_count'] ?> fotoğraf</span></div>
      <a class="btn sm ghost" href="?id=<?= e($r['id']) ?>&lang=tr">Düzenle</a>
      <?php if ($can): ?><button type="button" class="btn sm ghost" data-move="-1" aria-label="Yukarı">↑</button><button type="button" class="btn sm ghost" data-move="1" aria-label="Aşağı">↓</button><?php endif ?></li>
    <?php endforeach ?>
  </ol>
  <?php if ($can): ?><p><button class="btn ghost" type="submit">Sıralamayı kaydet</button></p><?php endif ?>
</form>
<?php if ($can): ?>
<form method="post" action="/admin/odalar" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <h2>Yeni oda tipi</h2>
  <div class="split even"><div><label for="ntr">Oda adı (Türkçe)</label><input id="ntr" type="text" name="name_tr" required maxlength="120"></div><div><label for="nen">Oda adı (İngilizce)</label><input id="nen" type="text" name="name_en" required maxlength="120"></div></div>
  <p class="hint">Sayfa adresi ve arama metinleri otomatik oluşturulur; sonraki ekranda fotoğraf, olanak ve açıklamaları tamamlayın.</p>
  <p><button class="btn gold" type="submit">Odayı ekle</button></p>
</form>
<?php endif ?>
