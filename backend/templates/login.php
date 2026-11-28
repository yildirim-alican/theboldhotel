<h1>Kontrol Merkezi</h1>
<p class="lead">Yönetim paneline giriş</p>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" action="/yonetim/giris">
  <?= csrf_field() ?>
  <label for="email">E-posta</label><input id="email" type="email" name="email" required autocomplete="username" autofocus>
  <label for="password">Parola</label><input id="password" type="password" name="password" required autocomplete="current-password">
  <p style="margin-block-end:0"><button class="btn gold" type="submit">Devam</button></p>
</form>
<p class="muted" style="text-align:center;margin-block-end:0">Giriş, ikinci adımda doğrulayıcı uygulama kodu (TOTP) ister.</p>
