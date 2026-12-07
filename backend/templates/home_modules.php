<?php use TBH\{HomePage, Labels}; $viewUrl = Labels::site(Labels::path('home', $lang)); $off = $translator ? 'disabled' : ''; ?>
<header class="head"><div><p class="crumb"><a href="/admin/sayfalar">Sayfalar</a> /</p><h1>Ana sayfa</h1><p class="muted">Bölümleri sürükleyin, açıp kapatın, “Düzenle” ile içeriğini değiştirin. Sayfa yukarıdan aşağıya üç parçadır: kapak, bölümler, alt bilgi.</p></div></header>
<div class="langbar"><nav class="tabs" aria-label="Ana sayfanın dilleri"><?php foreach ($names as $code => $name): ?><a class="<?= $code === $lang ? 'on' : '' ?>" href="/admin/anasayfa?lang=<?= $code ?>"><?= e($name) ?></a><?php endforeach ?></nav><a class="btn sm ghost langadd" href="/admin/sayfalar?key=home&lang=<?= e($lang) ?>">Arama sonucu metni</a></div>

<form method="post" action="/admin/anasayfa">
  <?= csrf_field() ?><input type="hidden" name="lang" value="<?= e($lang) ?>">
  <h2 class="zone">1 · Üst alan: kapak</h2>
  <?php require __DIR__ . '/home_hero.php'; ?>
  <h2 class="zone">2 · İçerik bölümleri</h2>
  <ol class="modules" data-sortable>
  <?php foreach ($order as $key => $on): [$name, $ico, $what, $fields] = HomePage::MODULES[$key]; ?>
    <li class="module">
      <div class="module__bar">
        <span class="grip" draggable="true" title="Sürükleyerek sırala"><?= icon('grip') ?></span>
        <span class="module__ico"><?= icon($ico) ?></span>
        <div class="grow"><b><?= e($name) ?></b><span class="muted"><?= e($what) ?></span></div>
        <input type="hidden" name="order[]" value="<?= $key ?>">
        <button type="button" class="btn icon ghost" data-move="-1" aria-label="<?= e($name) ?> yukarı" <?= $off ?>><?= icon('up') ?></button><button type="button" class="btn icon ghost" data-move="1" aria-label="<?= e($name) ?> aşağı" <?= $off ?>><?= icon('down') ?></button>
        <input type="checkbox" class="switch" name="show[]" value="<?= $key ?>" aria-label="<?= e($name) ?> bölümünü göster" <?= $on ? 'checked' : '' ?> <?= $off ?>>
      </div>
      <details class="module__body"><summary><?= icon('edit') ?> Düzenle</summary>
        <div class="module__grid">
          <div>
          <?php foreach ($fields as $field => [$label, $rows]): $id = "$key-$field"; $v = $text[$key][$field] ?? ''; ?>
            <label for="<?= $id ?>"><?= e($label) ?></label>
            <?php if ($rows === 1): ?><input id="<?= $id ?>" type="text" name="t[<?= $key ?>][<?= $field ?>]" value="<?= e($v) ?>">
            <?php else: ?><textarea id="<?= $id ?>" name="t[<?= $key ?>][<?= $field ?>]" rows="<?= $rows ?>"><?= e($v) ?></textarea><?php endif ?>
          <?php endforeach ?>
          <p class="hint">Boş bırakılan alan varsayılan metne döner.</p>
          </div>
          <div>
          <?php if ($key === 'rooms'): ?>
            <h3>Şeritte görünen odalar</h3>
            <?php foreach ($rooms as $id => $room): ?><label class="check"><input type="checkbox" name="rooms[]" value="<?= e($id) ?>" <?= in_array($id, $opts['rooms_hidden'], true) ? '' : 'checked' ?> <?= $off ?>> <?= e($room) ?></label><?php endforeach ?>
            <a class="btn sm ghost" href="/admin/odalar">Oda sırası ve fotoğrafları</a>
          <?php elseif ($key === 'facilities'): ?>
            <h3>Fotoğraf</h3>
            <select name="facilities_photo" data-photo <?= $off ?>><?php foreach ($media as $m): if (!Labels::hasMedia($m['id'], $m['folder'])) continue; ?><option value="<?= e($m['id']) ?>" data-thumb="<?= e(Labels::thumb($m['folder'], $m['id'])) ?>" <?= $opts['facilities_photo'] === $m['id'] ? 'selected' : '' ?>><?= e($m['id']) ?></option><?php endforeach ?></select>
            <p class="hint">Giriş ve çıkış saatleri <a href="/admin/ayarlar">Otel bilgileri</a> ekranından gelir.</p>
          <?php elseif ($key === 'location'): ?>
            <h3>Listelenen yakın noktalar</h3>
            <?php foreach ($places as $p): ?><label class="check"><input type="checkbox" name="places[]" value="<?= e($p['id']) ?>" <?= in_array($p['id'], $opts['places_hidden'], true) ? '' : 'checked' ?> <?= $off ?>> <?= e($p['name']) ?> <span class="muted">~<?= (int)$p['walk_min'] ?> dk</span></label><?php endforeach ?>
            <a class="btn sm ghost" href="/admin/noktalar"><?= icon('edit') ?> Nokta ekle veya düzenle</a>
          <?php elseif ($key === 'landmarks'): ?>
            <h3>İçerik</h3><p class="hint">Mozaikteki yerler, fotoğraflar ve notlar ayrı ekrandan yönetilir.</p>
            <a class="btn sm ghost" href="/admin/mekanlar"><?= icon('edit') ?> İstanbul rehberi</a>
          <?php elseif ($key === 'blog'): ?>
            <label for="blog_count">Gösterilecek yazı sayısı</label>
            <select id="blog_count" name="blog_count" <?= $off ?>><?php foreach ([3, 6] as $n): ?><option value="<?= $n ?>" <?= (int)$opts['blog_count'] === $n ? 'selected' : '' ?>><?= $n ?> yazı</option><?php endforeach ?></select>
            <h3>Öne çıkan yazılar</h3><p class="hint">En çok 6 yazı. Seçim yoksa en güncel yazılar gösterilir.</p>
            <input type="search" class="search" placeholder="Yazı ara" aria-label="Yazı ara" data-filter="#picklist label">
            <div class="scrolllist" id="picklist"><?php $sorted = $posts; usort($sorted, fn($a, $b) => (int)in_array($b['slug'], $picks, true) <=> (int)in_array($a['slug'], $picks, true)); foreach ($sorted as $p): ?><label class="check"><input type="checkbox" name="picks[]" value="<?= e($p['slug']) ?>" <?= in_array($p['slug'], $picks, true) ? 'checked' : '' ?> <?= $off ?>> <?= e($p['title']) ?></label><?php endforeach ?></div>
          <?php elseif ($key === 'faq'): ?>
            <h3>Ana sayfada görünen sorular</h3>
            <?php if (!$translator): ?><input type="hidden" name="faqs_sent" value="1"><?php endif ?>
            <div class="scrolllist"><?php foreach ($faqs as $f): ?><div class="pickrow"><label class="check"><input type="checkbox" name="faqs[]" value="<?= (int)$f['id'] ?>" <?= $f['on'] ? 'checked' : '' ?> <?= $off ?>> <?= e($f['question']) ?></label><a class="btn icon ghost" href="/admin/sss?id=<?= (int)$f['id'] ?>" aria-label="Soruyu düzenle" title="Soruyu düzenle"><?= icon('edit') ?></a></div><?php endforeach ?></div>
            <a class="btn sm ghost" href="/admin/sss?id=0"><?= icon('plus') ?> Yeni soru</a>
          <?php elseif ($key === 'contact'): ?>
            <h3>İletişim bilgileri</h3><p class="hint">Telefon, e-posta, WhatsApp ve adres otel bilgilerinden gelir.</p>
            <a class="btn sm ghost" href="/admin/ayarlar"><?= icon('edit') ?> Otel bilgileri</a>
          <?php elseif ($key === 'about'): ?>
            <h3>Harita</h3><p class="hint">Dünya haritası bu bölümle birlikte görünür.</p>
          <?php endif ?>
          </div>
        </div>
      </details>
    </li>
  <?php endforeach ?>
  </ol>
  <h2 class="zone">3 · Alt alan</h2>
  <div class="module"><div class="module__bar"><span class="module__ico"><?= icon('page') ?></span><div class="grow"><b>Alt bilgi</b><span class="muted">Adres, telefon, sosyal bağlantılar ve menü; her sayfada aynıdır</span></div><a class="btn sm ghost" href="/admin/ayarlar">Otel bilgileri</a><a class="btn sm ghost" href="/admin/yapi">Menü</a></div></div>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button></div>
</form>
