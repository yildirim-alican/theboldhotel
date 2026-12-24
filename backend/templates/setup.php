<?php
$state ??= [];
$checks = [
    ['PHP sürümü ' . e($state['php'] ?? PHP_VERSION), !empty($state['php_ok']), 'cPanel > MultiPHP Manager ile 8.2 ya da üzerini seçin.'],
    ['PHP eklentileri', empty($state['ext']), 'Eksik: ' . e(implode(', ', $state['ext'] ?? [])) . '. cPanel > Select PHP Version > Extensions.'],
    ['Argon2id parola özeti', !empty($state['argon']), 'PHP, libsodium/argon2 desteğiyle derlenmemiş; hosting desteğine sorun.'],
    ['Yazılabilir klasör (tbh-backend/storage)', !empty($state['storage']), 'Dosya Yöneticisi’nde klasör iznini 750 yapın.'],
    ['Gizli ayar dosyası (.env) başkalarına kapalı', !isset($state['private']) || $state['private'], 'Dosya Yöneticisi’nde tbh-backend/.env iznini 600 yapın.'],
    ['Veritabanı bağlantısı', !empty($state['db']), '.env içindeki DB_ alanlarını kontrol edin.'],
];
?>
<h1>İlk kurulum</h1>
<p class="lead">Sunucu denetimi, veritabanı kurulumu ve yönetici hesabı</p>
<?php if ($error): ?><div class="flash err" role="alert"><?= e($error) ?></div><?php endif ?>
<ul class="setup-checks" style="list-style:none;padding:0;margin:0 0 1rem">
<?php foreach ($checks as [$label, $ok, $fix]): ?>
  <li><?= $ok ? '✓' : '✗' ?> <?= $label ?><?php if (!$ok): ?> <small>— <?= $fix ?></small><?php endif ?></li>
<?php endforeach ?>
</ul>
<?php if (!empty($state['db'])): ?>
<p>
<?php if (empty($state['schema'])): ?>Veritabanı boş: düğmeye bastığınızda tablolar kurulacak<?= !empty($state['seed']) ? ' ve başlangıç içeriği (odalar, sayfalar, yazılar) yüklenecek' : '' ?>.
<?php elseif (empty($state['content'])): ?>Tablolar kurulu, içerik boş<?= !empty($state['seed']) ? ': başlangıç içeriği yüklenecek' : '' ?>.
<?php else: ?>Veritabanı ve içerik hazır; yalnızca yönetici hesabı oluşturulacak.<?php endif ?>
</p>
<form method="post" action="/admin/kurulum">
  <?= csrf_field() ?>
  <label for="setup_key">Kurulum anahtarı (sunucudaki .env içinde SETUP_KEY)</label><input id="setup_key" type="password" name="setup_key" required autocomplete="off">
  <label for="name">Ad Soyad</label><input id="name" type="text" name="name" required maxlength="120" value="<?= e($_POST['name'] ?? '') ?>">
  <label for="email">E-posta</label><input id="email" type="email" name="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
  <label for="password">Parola (en az 12 karakter)</label><input id="password" type="password" name="password" required minlength="12" autocomplete="new-password">
  <p style="margin-block-end:0"><button class="btn gold" type="submit">Kurulumu tamamla</button></p>
</form>
<?php endif ?>
