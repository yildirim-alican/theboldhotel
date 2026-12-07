<h1>Kullanıcılar</h1>
<?php if ($notice): ?>
  <div class="flash warn" role="alert">
    <b>Geçici parola oluşturuldu — yalnızca bir kez gösterilir.</b><br>
    Kullanıcı: <code><?= e($notice['email']) ?></code> · Parola: <code style="font-size:16px;letter-spacing:.06em"><?= e($notice['password']) ?></code><br>
    <span class="muted">Güvenli bir kanaldan iletin. İlk girişte parola değiştirilmesi ve iki adımlı doğrulama kurulumu zorunludur.</span>
  </div>
<?php endif ?>

<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="action" value="create">
  <h2 style="margin-top:0">Yeni kullanıcı</h2>
  <div class="fields">
    <div><label for="nu-email">E-posta</label><input id="nu-email" type="email" name="email" required autocomplete="off"></div>
    <div><label for="nu-name">Ad soyad</label><input id="nu-name" type="text" name="name" required maxlength="120"></div>
    <div><label for="nu-role">Rol</label><select id="nu-role" name="role"><?php foreach ($roles as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === 'editor' ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
    <div><label for="nu-lang">Çevirmen dili</label><select id="nu-lang" name="translator_lang"><option value="">—</option><?php foreach ($langs as $l): ?><option value="<?= e($l['code']) ?>"><?= e(strtoupper($l['code'])) ?></option><?php endforeach ?></select></div>
  </div>
  <div class="actions"><button class="btn gold" type="submit">Oluştur ve geçici parola üret</button></div>
</form>

<table>
  <tr><th>Kullanıcı</th><th>Rol</th><th>Durum</th><th>Son giriş</th><th>Oturum</th><th>İşlemler</th></tr>
  <?php foreach ($users as $u): $locked = $u['locked_until'] && strtotime($u['locked_until']) > time(); ?>
  <tr style="<?= $u['active'] ? '' : 'opacity:.55' ?>">
    <td><b><?= e($u['name']) ?></b><br><span class="muted"><?= e($u['email']) ?></span></td>
    <td>
      <form method="post" class="row userform">
        <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
        <select name="role" aria-label="Rol"><?php foreach ($roles as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $u['role'] ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select>
        <select name="translator_lang" aria-label="Çevirmen dili"><option value="">—</option><?php foreach ($langs as $l): ?><option value="<?= e($l['code']) ?>" <?= $l['code'] === $u['translator_lang'] ? 'selected' : '' ?>><?= e(strtoupper($l['code'])) ?></option><?php endforeach ?></select>
        <label class="row" style="margin:0;font-weight:400"><input type="checkbox" name="active" value="1" <?= $u['active'] ? 'checked' : '' ?>> etkin</label>
        <button class="btn sm ghost" type="submit">Kaydet</button>
      </form>
    </td>
    <td>
      <?php if ($locked): ?><span class="pill bad">kilitli</span><?php elseif (!$u['active']): ?><span class="pill">pasif</span><?php else: ?><span class="pill good">giriş açık</span><?php endif ?>
      <?= $u['totp_secret'] ? '' : '<span class="pill">iki adım kurulmadı</span>' ?>
      <?= $u['must_change_password'] ? '<span class="pill">parola değişecek</span>' : '' ?>
    </td>
    <td class="muted" style="white-space:nowrap"><?= $u['last_login_at'] ? date('d.m.Y H:i', strtotime($u['last_login_at'])) : '—' ?></td>
    <td><?= (int)$u['live_sessions'] ?></td>
    <td>
      <details class="menu"><summary class="btn sm ghost">İşlemler</summary>
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><div class="row">
        <?php if ($locked): ?><button class="btn sm ghost" name="action" value="unlock">Kilidi aç</button><?php endif ?>
        <button class="btn sm ghost" name="action" value="reset" onclick="return confirm('Geçici parola üretilsin ve oturumlar sonlandırılsın mı?')">Parolayı sıfırla</button>
        <button class="btn sm ghost" name="action" value="reset_2fa" onclick="return confirm('İki adımlı doğrulama sıfırlansın mı?')">İki adımı sıfırla</button>
        <button class="btn sm ghost" name="action" value="revoke">Oturumları kapat</button>
      </div></form></details>
    </td>
  </tr>
  <?php endforeach ?>
</table>

<h2>Roller neleri görür?</h2>
<?php $mods = ['*' => 'Her şey', 'dashboard' => 'Genel bakış', 'leads' => 'Talepler', 'pages' => 'Sayfalar', 'rooms' => 'Odalar', 'landmarks' => 'İstanbul simgeleri', 'posts' => 'Blog', 'media' => 'Görseller', 'redirects' => 'Yönlendirmeler', 'notfound' => 'Bulunamayan sayfalar', 'ai' => 'Yapay zekâ görünürlüğü', 'settings' => 'Ayarlar', 'integrations' => 'Bağlantılar', 'channels' => 'Satış kanalları', 'users' => 'Kullanıcılar', 'publish' => 'Yayınla']; ?>
<table>
  <tr><th>Rol</th><th>Erişebildiği bölümler</th></tr>
  <?php foreach ($roles as $k => $label): ?>
  <tr><td><b><?= e($label) ?></b></td><td><?php foreach ($matrix[$k] ?? [] as $m): ?><span class="pill"><?= e($mods[$m] ?? $m) ?></span> <?php endforeach ?></td></tr>
  <?php endforeach ?>
</table>

<h2>Son giriş denemeleri</h2>
<table>
  <tr><th>Zaman</th><th>E-posta</th><th>IP adresi</th><th>Sonuç</th></tr>
  <?php foreach ($attempts as $a): ?>
  <tr><td class="muted"><?= e($a['created_at']) ?></td><td><?= e($a['email']) ?></td><td class="muted"><?= e($a['ip']) ?></td><td><span class="pill <?= $a['success'] ? 'good' : 'bad' ?>"><?= e(['ok' => 'Başarılı', 'bad_password' => 'Hatalı parola', 'bad_totp' => 'Hatalı kod', 'locked' => 'Kilitli', 'rate_limited' => 'Çok fazla deneme'][$a['reason']] ?? 'Başarısız') ?></span></td></tr>
  <?php endforeach ?>
  <?php if (!$attempts): ?><tr><td colspan="4" class="muted">Kayıt yok.</td></tr><?php endif ?>
</table>
