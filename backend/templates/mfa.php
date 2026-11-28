<h1>İki adımlı doğrulama</h1>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif ?>
<?php if ($setup): ?>
  <p>Hesabınız için doğrulayıcı uygulaması (Google Authenticator, 1Password, Authy…) kurulmalı. Uygulamada <b>“Kurulum anahtarı gir”</b> seçeneğiyle aşağıdaki anahtarı ekleyin:</p>
  <p><code style="font-size:16px;letter-spacing:.12em"><?= e(implode(' ', str_split($secret, 4))) ?></code></p>
  <details><summary class="muted">otpauth URI</summary><p><code style="word-break:break-all"><?= e($uri) ?></code></p></details>
<?php else: ?>
  <p>Doğrulayıcı uygulamanızdaki 6 haneli kodu girin.</p>
<?php endif ?>
<form method="post" action="/yonetim/2fa">
  <?= csrf_field() ?>
  <label for="code">Kod</label><input id="code" type="text" name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" required autocomplete="one-time-code" autofocus>
  <p><button class="btn gold" type="submit">Doğrula</button></p>
</form>
