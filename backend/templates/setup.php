<h1>İlk kurulum</h1>
<p class="lead">Yönetici hesabını oluşturun</p>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif ?>
<form method="post" action="/admin/kurulum">
  <?= csrf_field() ?>
  <label for="setup_key">Kurulum anahtarı (sunucudaki .env içinde SETUP_KEY)</label><input id="setup_key" type="password" name="setup_key" required autocomplete="off">
  <label for="name">Ad Soyad</label><input id="name" type="text" name="name" required maxlength="120" value="<?= e($_POST['name'] ?? '') ?>">
  <label for="email">E-posta</label><input id="email" type="email" name="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
  <label for="password">Parola (en az 12 karakter)</label><input id="password" type="password" name="password" required minlength="12" autocomplete="new-password">
  <p style="margin-block-end:0"><button class="btn gold" type="submit">Hesabı oluştur</button></p>
</form>
