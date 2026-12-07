<?php use TBH\Auth; $staff = Auth::user()['role'] !== 'translator'; ?>
<?php if ($edit): $m = $lib[$edit]; [$fx, $fy] = sscanf($focus[$edit] ?? '50% 50%', '%d%% %d%%'); ?>
<p class="crumb"><a href="/admin/medya">Görseller</a> /</p>
<form method="post" action="/admin/medya" class="card" data-modal-form>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($edit) ?>"><input type="hidden" name="focus" value="<?= (int)$fx ?>% <?= (int)$fy ?>%">
  <h2>Fotoğraf</h2>
  <p class="hint">Odak noktası için fotoğrafta öne çıkan yere tıklayın; dar ekranlarda kırpma bu noktayı korur.</p>
  <span style="position:relative;display:inline-block;cursor:crosshair" onclick="const r=this.getBoundingClientRect(),x=Math.round((event.clientX-r.left)/r.width*100),y=Math.round((event.clientY-r.top)/r.height*100);this.closest('form').elements.focus.value=x+'% '+y+'%';this.lastElementChild.style.left=x+'%';this.lastElementChild.style.top=y+'%'">
    <img src="<?= e($m['src']) ?>" alt="" style="display:block;max-width:100%;max-height:340px">
    <span style="position:absolute;left:<?= (int)$fx ?>%;top:<?= (int)$fy ?>%;width:18px;height:18px;margin:-9px;border-radius:50%;border:3px solid #fff;background:var(--gold);box-shadow:0 0 0 1px #000"></span></span>
  <p class="muted"><?= ($usage[$edit] ?? []) ? 'Kullanıldığı yer: ' . e(implode(', ', $usage[$edit])) : 'Henüz bir yerde kullanılmıyor.' ?></p>
  <?php foreach ($langs as $l): ?><label for="a-<?= e($l['code']) ?>">Açıklama (<?= e($l['name']) ?>)</label><input id="a-<?= e($l['code']) ?>" type="text" name="alt[<?= e($l['code']) ?>]" lang="<?= e($l['code']) ?>" maxlength="250" value="<?= e($alts[$edit][$l['code']] ?? '') ?>"><?php endforeach ?>
  <p class="hint">8–16 kelime idealdir; ekran okuyucular ve Google bunu kullanır.</p>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
    <?php if ($staff): ?><button class="btn danger" name="action" value="delete" formnovalidate onclick="return confirm(<?= e(json_encode(($usage[$edit] ?? []) ? 'Bu fotoğraf şuralardan kaldırılacak: ' . implode(', ', $usage[$edit]) . '. Kalıcı olarak silinsin mi?' : 'Fotoğraf kalıcı olarak silinsin mi?', JSON_UNESCAPED_UNICODE)) ?>)">Sil</button><?php endif ?>
    <a class="btn ghost" href="/admin/medya" data-close>Vazgeç</a></div>
</form>
<?php else: ?>
<header class="head"><div><h1>Görseller</h1><p class="muted">Fotoğraflar kullanıldıkları bölüme göre gruplu. Oda, galeri ve kapak fotoğrafları kendi ekranlarından eklenip sıralanır; burada açıklama, odak ve silme yapılır.</p></div>
  <span class="row"><input type="search" class="search" placeholder="Fotoğraf ara" aria-label="Fotoğraf ara" data-filter=".lib li"><?php if ($staff): ?><button type="button" class="btn gold" onclick="uploadPhotos('Otel', () => location.reload())"><?= icon('plus') ?> Fotoğraf yükle</button><?php endif ?></span></header>
<?php foreach ($groups as $name => $ids): ?>
<h2><?= e($name) ?> <span class="pill"><?= count($ids) ?></span></h2>
<ul class="pm__grid lib">
  <?php foreach ($ids as $id): ?>
  <li style="cursor:pointer"><a href="?id=<?= e(rawurlencode($id)) ?>" data-modal><img src="<?= e($lib[$id]['src']) ?>" alt="<?= e($lib[$id]['alt']) ?>" title="<?= e($lib[$id]['alt']) ?>" loading="lazy" width="200" height="133" style="object-position:<?= e($focus[$id] ?? '50% 50%') ?>"><span hidden><?= e($lib[$id]['alt']) ?></span></a></li>
  <?php endforeach ?>
</ul>
<?php endforeach ?>
<?php endif ?>
