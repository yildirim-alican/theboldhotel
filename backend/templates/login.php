<h1>Kontrol Merkezi</h1>
<p class="lead">Yönetim paneline giriş</p>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" action="/admin/giris">
  <?= csrf_field() ?>
  <?php $dev = env('APP_ENV') === 'development'; /* yerelde e-posta biçimi şart değil */ ?>
  <label for="email"><?= $dev ? 'Kullanıcı adı' : 'E-posta' ?></label><input id="email" type="<?= $dev ? 'text' : 'email' ?>" name="email" required autocomplete="username" autofocus value="<?= e($_POST['email'] ?? '') ?>">
  <label for="password">Parola</label><input id="password" type="password" name="password" required autocomplete="current-password">
  <div class="captcha">
    <label class="check"><input type="checkbox" name="human" value="1" required> Ben robot değilim</label>
    <div class="captcha__row"><img src="<?= e($captcha) ?>" width="192" height="60" alt="Doğrulama kodu resmi: harf ve rakamlar"><a class="btn sm ghost" href="/admin/giris">Yeni kod</a></div>
    <label for="captcha">Resimdeki kodu yazın (büyük/küçük harf fark etmez)</label>
    <input id="captcha" type="text" name="captcha" required maxlength="8" autocomplete="off" autocapitalize="characters" spellcheck="false">
  </div>
  <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px">
  <p style="margin-block-end:0"><button class="btn gold" type="submit">Devam</button></p>
</form>
<?php if (!$dev): ?><p class="muted" style="text-align:center;margin-block-end:0">Giriş, ikinci adımda doğrulayıcı uygulama kodu (TOTP) ister.</p><?php endif ?>
