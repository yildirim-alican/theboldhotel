<h1>The Bold · Kontrol Merkezi</h1>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" action="/yonetim/giris">
  <?= csrf_field() ?>
  <label for="email">E-posta</label><input id="email" type="email" name="email" required autocomplete="username" autofocus>
  <label for="password">Parola</label><input id="password" type="password" name="password" required autocomplete="current-password">
  <p><button class="btn gold" type="submit">Devam</button></p>
</form>
<p class="muted">Giriş iki adımlı doğrulama (TOTP) gerektirir.</p>
