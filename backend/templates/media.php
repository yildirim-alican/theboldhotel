<h1>Görseller</h1>
<p class="muted">Her görsele 8–16 kelimelik bir açıklama yazın; ekran okuyucular ve Google bunu kullanır.</p>
<?php if (TBH\Auth::user()['role'] !== 'translator'): ?>
<details class="card"><summary><b>Yeni fotoğraf yükle</b></summary>
<form method="post" enctype="multipart/form-data" id="upload">
  <?= csrf_field() ?><input type="hidden" name="action" value="upload">
  <label for="photo">Fotoğraf (JPG, PNG veya WebP; en az 800 piksel genişlik)</label><input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required>
  <label for="alt_tr">Açıklama (Türkçe)</label><input id="alt_tr" type="text" name="alt_tr" required maxlength="250" placeholder="The Bold Hotel Şişli lobisinde akşam ışığında oturma köşesi">
  <label for="alt_en">Açıklama (İngilizce, isteğe bağlı)</label><input id="alt_en" type="text" name="alt_en" maxlength="250">
  <p class="hint">Yalnızca otele ait ya da kullanım hakkı sizde olan fotoğrafları yükleyin. Tanınabilen misafirlerin izni olmalı.</p>
  <div class="actions"><button class="btn gold" type="submit">Yükle</button> <span id="upload-state" class="muted" role="status"></span></div>
</form></details>
<script>
// Fotoğraf gönderilmeden önce tarayıcıda küçültülür (en fazla 2400 px, JPEG); konum gibi gizli bilgiler de böylece silinir.
(() => {
  const form = document.getElementById('upload'), input = document.getElementById('photo'), state = document.getElementById('upload-state');
  form.addEventListener('submit', async e => {
    e.preventDefault(); const button = form.querySelector('button'); button.disabled = true; state.textContent = 'Hazırlanıyor…';
    try {
      const bmp = await createImageBitmap(input.files[0], { imageOrientation: 'from-image' });
      const k = Math.min(1, 2400 / Math.max(bmp.width, bmp.height));
      const c = Object.assign(document.createElement('canvas'), { width: Math.round(bmp.width * k), height: Math.round(bmp.height * k) });
      const g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height); g.drawImage(bmp, 0, 0, c.width, c.height);
      let blob, quality = 0.86;
      do { blob = await new Promise(r => c.toBlob(r, 'image/jpeg', quality)); quality -= 0.12; } while (blob.size > 1.8e6 && quality > 0.4);
      const dt = new DataTransfer(); dt.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' })); input.files = dt.files;
      state.textContent = 'Yükleniyor…'; form.submit();
    } catch (err) { state.textContent = 'Bu dosya açılamadı. JPG veya PNG deneyin.'; button.disabled = false; }
  });
})();
</script>
<?php endif ?>
<input type="search" class="search" placeholder="Görsel ara" aria-label="Görsel ara" data-filter="form.media-item">
<?php foreach ($items as $m): ?>
<form method="post" class="card media-item" id="m-<?= e($m['id']) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($m['id']) ?>">
  <div class="row media-row" style="align-items:flex-start">
    <img src="<?= e(TBH\Labels::thumb($m['folder'], $m['id'])) ?>" alt="" width="200" height="133" style="object-fit:cover;object-position:<?= e($m['focus']) ?>;background:#eee;flex:none" loading="lazy">
    <div style="flex:1;min-width:min(260px,100%)">
      <p><b><?= e($m['id']) ?></b> 
        <?= $m['featured'] ? '<span class="pill good">öne çıkan</span>' : '' ?>
        <?php foreach ($usage[$m['id']] ?? [] as $us): ?><span class="pill"><?= e(TBH\Labels::rooms()[substr($us, 4)] ?? $us) ?></span><?php endforeach ?></p>
      <?php foreach ($langs as $l): $alt = $alts[$m['id']][$l['code']] ?? ''; $wc = $alt === '' ? 0 : count(preg_split('/\s+/u', trim($alt))); ?>
        <label>Açıklama (<?= e(strtoupper($l['code'])) ?>) <span class="counter <?= $wc < 8 || $wc > 16 ? 'bad' : '' ?>"><?= $wc ?> kelime</span></label>
        <input type="text" name="alt[<?= e($l['code']) ?>]" value="<?= e($alt) ?>" lang="<?= e($l['code']) ?>">
      <?php endforeach ?>
      <div class="row"><label style="margin:8px 0 0">Kırpma odağı</label><select name="focus" style="width:150px"><?php $opts = ['50% 50%' => 'Orta', '50% 20%' => 'Üst', '50% 80%' => 'Alt', '20% 50%' => 'Sol', '80% 50%' => 'Sağ']; if (!isset($opts[$m['focus']])) $opts = [$m['focus'] => 'Özel'] + $opts; foreach ($opts as $v => $t): ?><option value="<?= e($v) ?>" <?= $v === $m['focus'] ? 'selected' : '' ?>><?= $t ?></option><?php endforeach ?></select><button class="btn sm gold" type="submit">Kaydet</button><?php if ($m['folder'] === 'uploads' && TBH\Auth::user()['role'] !== 'translator'): ?><button class="btn sm ghost" name="action" value="delete" onclick="return confirm('Bu fotoğraf kalıcı olarak silinsin mi?')"><?= icon('trash') ?> Sil</button><?php endif ?></div>
    </div>
  </div>
</form>
<?php endforeach ?>
