<?php
$mods = ['*' => 'Her şey', 'dashboard' => 'Genel bakış', 'leads' => 'Rezervasyon talepleri ve mesajlar', 'partners' => 'İş ortakları', 'pages' => 'Sayfalar', 'faqs' => 'Sık sorulanlar', 'rooms' => 'Odalar', 'places' => 'Yakın noktalar', 'landmarks' => 'İstanbul rehberi', 'posts' => 'Blog', 'media' => 'Görseller', 'redirects' => 'Yönlendirmeler', 'notfound' => 'Bulunamayan sayfalar', 'seo' => 'Arama ayarları', 'ai' => 'Yapay zekâ görünürlüğü', 'publish' => 'Yayın'];
$can = fn(string $role) => implode(', ', array_map(fn($m) => $mods[$m] ?? $m, array_diff($matrix[$role] ?? [], ['dashboard'])));
?>
<?php if ($edit): $isNew = !$edit['id']; $self = (int)$edit['id'] === (int)$me['id']; $locked = !$isNew && $edit['locked_until'] && strtotime($edit['locked_until']) > time(); ?>
<p class="crumb"><a href="/admin/kullanicilar">Kullanıcılar</a> /</p>
<form method="post" action="/admin/kullanicilar" class="card" data-modal-form>
  <?= csrf_field() ?><input type="hidden" name="action" value="<?= $isNew ? 'create' : 'update' ?>"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
  <h2><?= $isNew ? 'Yeni kullanıcı' : e($edit['name']) ?></h2>
  <div class="fields">
    <div><label for="u-name">Ad soyad</label><input id="u-name" type="text" name="name" value="<?= e($edit['name']) ?>" required maxlength="120"></div>
    <div><label for="u-email">E-posta</label><input id="u-email" type="email" name="email" value="<?= e($edit['email']) ?>" <?= $isNew ? 'required' : 'readonly' ?> autocomplete="off"></div>
  </div>
  <fieldset class="roles"><legend>Yetki (rol)</legend>
    <?php foreach ($roles as $k => $label): if ($k === 'translator' && $edit['role'] !== 'translator') continue; ?>
    <label><input type="radio" name="role" value="<?= e($k) ?>" <?= $k === $edit['role'] ? 'checked' : '' ?> required><span><b><?= e($label) ?></b><span class="muted"><?= e($can($k)) ?></span></span></label>
    <?php endforeach ?>
  </fieldset>
  <?php if ($isNew): ?><p class="hint">Kaydedince geçici parola bir kez gösterilir.</p>
  <?php else: ?><label class="check"><input type="checkbox" name="active" value="1" <?= $edit['active'] ? 'checked' : '' ?>> Giriş yapabilsin</label>
  <details><summary>Parola ve oturum işlemleri</summary><div class="row">
    <?php if ($locked): ?><button class="btn sm ghost" name="do" value="unlock">Kilidi aç</button><?php endif ?>
    <button class="btn sm ghost" name="do" value="reset" onclick="return confirm('Geçici parola üretilsin ve oturumlar sonlandırılsın mı?')">Parolayı sıfırla</button>
    <button class="btn sm ghost" name="do" value="reset_2fa" onclick="return confirm('İki adımlı doğrulama sıfırlansın mı?')">İki adımı sıfırla</button>
    <button class="btn sm ghost" name="do" value="revoke">Oturumları kapat</button>
  </div></details>
  <?php endif ?>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
    <?php if (!$isNew && !$self): ?><button class="btn danger" name="do" value="delete" onclick="return confirm('Kullanıcı kalıcı olarak silinsin mi? Geri alınamaz.')" formnovalidate>Sil</button><?php endif ?>
    <a class="btn ghost" href="/admin/kullanicilar" data-close>Vazgeç</a></div>
</form>

<?php else: ?>
<header class="head"><div><h1>Kullanıcılar</h1><p class="muted">Bir kişiye tıklayarak yetkisini değiştirin, parolasını sıfırlayın veya hesabı silin.</p></div>
  <span class="row"><a class="btn gold" href="?id=0" data-modal><?= icon('plus') ?> Yeni kullanıcı</a></span></header>
<?php if ($notice): ?>
  <div class="flash warn" role="alert">
    <b>Geçici parola oluşturuldu — yalnızca bir kez gösterilir.</b><br>
    Kullanıcı: <code><?= e($notice['email']) ?></code> · Parola: <code style="font-size:16px;letter-spacing:.06em"><?= e($notice['password']) ?></code><br>
    <span class="muted">Güvenli bir kanaldan iletin. İlk girişte parola değiştirilmesi ve iki adımlı doğrulama kurulumu zorunludur.</span>
  </div>
<?php endif ?>
<table><thead><tr><th>Kullanıcı</th><th>Yetki</th><th>Durum</th><th>Son giriş</th><th></th></tr></thead><tbody>
  <?php foreach ($users as $u): $locked = $u['locked_until'] && strtotime($u['locked_until']) > time(); ?>
  <tr>
    <td><b><?= e($u['name']) ?></b><?= (int)$u['id'] === (int)$me['id'] ? ' <span class="pill">siz</span>' : '' ?><br><span class="muted"><?= e($u['email']) ?></span></td>
    <td><?= e($roles[$u['role']] ?? $u['role']) ?></td>
    <td><?php if ($locked): ?><span class="pill bad">kilitli</span><?php elseif (!$u['active']): ?><span class="pill">kapalı</span><?php elseif ($u['must_change_password'] || !$u['totp_secret']): ?><span class="pill warn">kurulum bekliyor</span><?php else: ?><span class="pill good">etkin</span><?php endif ?></td>
    <td class="muted"><?= $u['last_login_at'] ? date('d.m.Y H:i', strtotime($u['last_login_at'])) : '—' ?></td>
    <td class="acts"><a class="btn icon ghost" href="?id=<?= (int)$u['id'] ?>" data-modal data-edit aria-label="<?= e($u['name']) ?> düzenle"><?= icon('edit') ?></a></td>
  </tr>
  <?php endforeach ?>
</tbody></table>

<details class="card"><summary>Son giriş denemeleri</summary>
<table>
  <tr><th>Zaman</th><th>E-posta</th><th>IP adresi</th><th>Sonuç</th></tr>
  <?php foreach ($attempts as $a): ?>
  <tr><td class="muted"><?= e($a['created_at']) ?></td><td><?= e($a['email']) ?></td><td class="muted"><?= e($a['ip']) ?></td><td><span class="pill <?= $a['success'] ? 'good' : 'bad' ?>"><?= e(['ok' => 'Başarılı', 'bad_password' => 'Hatalı parola', 'bad_totp' => 'Hatalı kod', 'locked' => 'Kilitli', 'rate_limited' => 'Çok fazla deneme'][$a['reason']] ?? 'Başarısız') ?></span></td></tr>
  <?php endforeach ?>
  <?php if (!$attempts): ?><tr><td colspan="4" class="muted">Kayıt yok.</td></tr><?php endif ?>
</table></details>
<?php endif ?>
