<h1>Medya kütüphanesi</h1>
<p class="muted">Dosya adı formülü: <code>the-bold-hotel-sisli-[alan]-[nesne]-[sıra]</code> · Konum: <code>/media/&lt;klasör&gt;/</code>. Alt metin: 8–16 kelime, “resim/görsel” kelimesi yok, otel adı geçsin. Yeni görsel: <code>frontend/src/data/seed/media.json</code> + <code>npm run images:migrate</code>.</p>
<?php foreach ($items as $m): $base = "/media/{$m['folder']}/the-bold-hotel-sisli-{$m['id']}"; ?>
<form method="post" class="card" id="m-<?= e($m['id']) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($m['id']) ?>">
  <div class="row" style="align-items:flex-start;flex-wrap:nowrap">
    <img src="<?= e($publicBase . $base . '-480.webp') ?>" alt="" width="200" height="133" style="object-fit:cover;object-position:<?= e($m['focus']) ?>;background:#eee;flex:none" loading="lazy">
    <div style="flex:1">
      <p><b><?= e($m['id']) ?></b> <span class="muted"><?= e($base) ?>.jpg</span>
        <?= $m['featured'] ? '<span class="pill good">öne çıkan</span>' : '' ?>
        <?php foreach ($usage[$m['id']] ?? [] as $us): ?><span class="pill"><?= e($us) ?></span><?php endforeach ?>
        <?php if ($m['legacy_file']): ?><span class="muted">· eski: <?= e($m['legacy_file']) ?> (301)</span><?php endif ?></p>
      <?php foreach ($langs as $l): $alt = $alts[$m['id']][$l['code']] ?? ''; $wc = $alt === '' ? 0 : count(preg_split('/\s+/u', trim($alt))); ?>
        <label>Alt (<?= e($l['code']) ?>) <span class="counter <?= $wc < 8 || $wc > 16 ? 'bad' : '' ?>"><?= $wc ?> kelime</span></label>
        <input type="text" name="alt[<?= e($l['code']) ?>]" value="<?= e($alt) ?>" lang="<?= e($l['code']) ?>">
      <?php endforeach ?>
      <div class="row"><label style="margin:8px 0 0">Odak noktası</label><input type="text" name="focus" value="<?= e($m['focus']) ?>" style="width:120px"><button class="btn sm gold" type="submit">Kaydet</button></div>
    </div>
  </div>
</form>
<?php endforeach ?>
