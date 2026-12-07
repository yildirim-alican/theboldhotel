<h1>Kontrol Merkezi</h1>
<p class="lead">Yönetim paneline giriş</p>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" action="/admin/giris">
  <?= csrf_field() ?>
  <?php $dev = env('APP_ENV') === 'development'; /* yerelde e-posta biçimi şart değil */ ?>
  <label for="email"><?= $dev ? 'Kullanıcı adı' : 'E-posta' ?></label><input id="email" type="<?= $dev ? 'text' : 'email' ?>" name="email" required autocomplete="username" autofocus>
  <label for="password">Parola</label><input id="password" type="password" name="password" required autocomplete="current-password">
  <p style="margin-block-end:0"><button class="btn gold" type="submit">Devam</button></p>
</form>
<?php if (!$dev): ?><p class="muted" style="text-align:center;margin-block-end:0">Giriş, ikinci adımda doğrulayıcı uygulama kodu (TOTP) ister.</p><?php endif ?>
