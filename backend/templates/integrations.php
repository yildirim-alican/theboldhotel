<h1>Bağlantılar</h1>
<p class="muted">Ölçüm ve reklam araçlarınızı buradan bağlayın. Değişiklikler siteye bir sonraki yayında yansır. Ziyaretçi onay vermeden veri toplanmaz.</p>
<?php if (!$secretsReady): ?>
  <div class="flash warn">Gizli anahtar alanları şu an kapalı. Teknik destek ekibine iletin.</div>
<?php endif ?>
<h2>E-posta</h2>
<div class="card" id="int-eposta">
  <?php $bad = $mail['missing'] || ($mail['last'] && !$mail['last']['ok']); ?>
  <div class="row" style="justify-content:space-between"><strong>Form bildirimleri</strong><span class="pill <?= $bad ? 'bad' : 'good' ?>"><?= $mail['missing'] ? 'Ayar eksik' : ($bad ? 'Hata' : 'Ayarlı') ?></span></div>
  <p class="muted">İletişim ve kurumsal form iletileri <b><?= e($mail['to'] ?: '—') ?></b> adresine gider (gönderen: <?= e($mail['from']) ?>) ve sitede saklanmaz. Rezervasyonlar WhatsApp ile alınır.</p>
  <?php if ($mail['missing']): ?><p class="counter bad"><?= e($mail['missing']) ?> Sunucudaki tbh-backend/.env dosyasından düzeltin.</p><?php endif ?>
  <?php if ($mail['last']): ?><p class="<?= $mail['last']['ok'] ? 'muted' : 'counter bad' ?>">Son gönderim: <?= e(date('d.m.Y H:i', (int)$mail['last']['at'])) ?><?= $mail['last']['ok'] ? ', başarılı' : '. Hata: ' . e($mail['last']['error']) ?></p><?php endif ?>
  <form method="post"><?= csrf_field() ?><div class="actions"><button class="btn ghost" name="action" value="mail_test" <?= $mail['missing'] ? 'disabled' : '' ?>>Deneme iletisi gönder</button></div></form>
</div>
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
            <button class="btn danger" name="action" value="disconnect" data-confirm="Google bağlantısı kesilsin mi?">Bağlantıyı kes</button>
          <?php endif ?>
        </form>
        <?php if (!$googleReady): ?><p class="muted">Google bağlantısı henüz hazırlanmadı. Teknik destek ekibine iletin.</p><?php endif ?>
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
          <div class="actions">
            <button class="btn gold" name="action" value="save"><?= $st === 'disconnected' ? 'Bağlan' : 'Kaydet' ?></button>
            <?php if ($st !== 'disconnected'): ?>
              <button class="btn ghost" name="action" value="test">Bağlantıyı test et</button>
              <button class="btn danger" name="action" value="disconnect" data-confirm="Bağlantı kesilsin mi? Kimlikler ve saklanan gizli alanlar silinir.">Bağlantıyı kes</button>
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
