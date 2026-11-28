<h1>Entegrasyonlar</h1>
<p class="muted">Ölçümleme, reklam ve SEO araçlarını buradan bağlayın. Herkese açık kimlikler siteye <a href="/yonetim/yayinla">Yayınla</a> ile aktarılır; token ve API anahtarları şifreli saklanır, ekrana geri yazılmaz. İzleyiciler ziyaretçi onayı olmadan veri toplamaz.</p>
<?php if (!$secretsReady): ?>
  <div class="flash warn">Sunucuda <code>APP_KEY</code> tanımlı değil: kimlik alanları kaydedilebilir, ancak token / API anahtarı alanları kaydedilemez. <code>php -r "echo base64_encode(random_bytes(32));"</code> çıktısını <code>.env</code> dosyasına <code>APP_KEY=</code> olarak ekleyin.</div>
<?php endif ?>
<?php
$statusLabel = ['connected' => 'Bağlı', 'error' => 'Hata', 'disconnected' => 'Bağlı değil'];
$statusClass = ['connected' => 'good', 'error' => 'bad', 'disconnected' => ''];
$byGroup = [];
foreach ($providers as $k => $def) $byGroup[$def['group']][$k] = $def;
?>
<?php foreach ($byGroup as $group => $items): ?>
  <h2><?= e($group) ?></h2>
  <?php foreach ($items as $k => $def): $r = $rows[$k]; $st = $r['status']; ?>
    <div class="card" id="int-<?= e($k) ?>">
      <div class="row" style="justify-content:space-between">
        <strong><?= e($def['label']) ?></strong>
        <span class="pill <?= e($statusClass[$st] ?? '') ?>"><?= e($statusLabel[$st] ?? $st) ?></span>
      </div>
      <p class="muted"><?= e($def['help']) ?></p>
      <?php if ($r['last_error']): ?><p class="counter bad">Son hata: <?= e($r['last_error']) ?></p><?php endif ?>
      <?php if ($r['last_checked_at']): ?><p class="muted">Son test: <?= e($r['last_checked_at']) ?></p><?php endif ?>

      <?php if (!empty($def['oauth'])): ?>
        <form method="post" class="row">
          <?= csrf_field() ?><input type="hidden" name="provider" value="<?= e($k) ?>">
          <button class="btn gold" name="action" value="google_start" <?= $googleReady ? '' : 'disabled' ?>><?= $st === 'connected' ? 'Yeniden bağlan' : 'Google ile bağlan' ?></button>
          <?php if ($st !== 'disconnected'): ?>
            <button class="btn ghost" name="action" value="test">Bağlantıyı test et</button>
            <button class="btn ghost" name="action" value="disconnect" onclick="return confirm('Google bağlantısı kesilsin mi?')">Bağlantıyı kes</button>
          <?php endif ?>
        </form>
        <?php if (!$googleReady): ?><p class="muted">Bağlanabilmek için <code>.env</code> içinde <code>GOOGLE_OAUTH_CLIENT_ID</code> ve <code>GOOGLE_OAUTH_CLIENT_SECRET</code> tanımlı olmalı. Yönlendirme adresi: <code><?= e(TBH\Integrations::googleRedirectUri()) ?></code></p><?php endif ?>
      <?php else: ?>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="provider" value="<?= e($k) ?>">
          <?php foreach ($def['fields'] as $f): $isSecret = !empty($f['secret']); $has = in_array($f['key'], $r['secret_fields'], true); ?>
            <label for="f-<?= e($k . '-' . $f['key']) ?>"><?= e($f['label']) ?><?= !empty($f['required']) ? ' *' : '' ?></label>
            <?php if ($isSecret): ?>
              <input id="f-<?= e($k . '-' . $f['key']) ?>" type="password" name="f[<?= e($f['key']) ?>]" autocomplete="new-password" placeholder="<?= $has ? '•••••••• (kayıtlı; değiştirmek için yazın)' : '' ?>" <?= $secretsReady ? '' : 'disabled' ?>>
            <?php else: ?>
              <input id="f-<?= e($k . '-' . $f['key']) ?>" type="text" name="f[<?= e($f['key']) ?>]" value="<?= e($r['cfg'][$f['key']] ?? '') ?>" placeholder="<?= e($f['placeholder'] ?? '') ?>" autocomplete="off">
            <?php endif ?>
          <?php endforeach ?>
          <div class="row" style="margin-top:12px">
            <button class="btn gold" name="action" value="save"><?= $st === 'disconnected' ? 'Bağlan' : 'Kaydet' ?></button>
            <?php if ($st !== 'disconnected'): ?>
              <button class="btn ghost" name="action" value="test">Bağlantıyı test et</button>
              <button class="btn ghost" name="action" value="disconnect" onclick="return confirm('Bağlantı kesilsin mi? Kimlikler ve saklanan gizli alanlar silinir.')">Bağlantıyı kes</button>
            <?php endif ?>
          </div>
        </form>
        <?php if ($k === 'adsense' && $adsTxt): ?>
          <p class="muted">Sitenin kökündeki <code>ads.txt</code> dosyasına eklenecek satır: <code><?= e($adsTxt) ?></code></p>
        <?php endif ?>
      <?php endif ?>
    </div>
  <?php endforeach ?>
<?php endforeach ?>
