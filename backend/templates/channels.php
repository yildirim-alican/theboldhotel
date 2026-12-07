<h1>Satış kanalları</h1>
<p class="muted">Müsaitlik ve rezervasyon önce otelin rezervasyon sisteminden gelir. Sistem yanıt vermezse misafir, sıradaki kanaldaki otel sayfanıza yönlendirilir.</p>
<?php
$breakerLabel = ['closed' => 'Sağlıklı', 'open' => 'Yanıt vermiyor', 'half_open' => 'Deneniyor'];
$jobStatus = ['pending' => 'Bekliyor', 'running' => 'Çalışıyor', 'done' => 'Tamam', 'failed' => 'Başarısız'];
$routeCounts = array_column($routes, 'n', 'channel_code');
$failovers = array_values(array_filter($channels, fn($c) => $c['role'] === 'failover'));
?>
<?php foreach ($channels as $c):
  $isPrimary = $c['role'] === 'primary';
  $state = $c['manual_down'] ? 'Elle arızalı' : ($c['breaker_state'] === 'closed' ? 'Sağlıklı' : $breakerLabel[$c['breaker_state']]);
  $good = !$c['manual_down'] && $c['breaker_state'] === 'closed';
  // Bağlantı bilgisi girilmemiş sistem "sağlıklı" sayılmaz
  $missing = $isPrimary && !TBH\Availability\HmsProvider::configured();
?>
  <div class="card" id="ch-<?= e($c['code']) ?>">
    <div class="row" style="justify-content:space-between">
      <strong><?= e($c['label']) ?> <span class="muted">(<?= $isPrimary ? 'birincil' : 'yedek' ?>)</span></strong>
      <span><span class="pill <?= !$c['enabled'] || $missing ? '' : ($good ? 'good' : 'bad') ?>"><?= !$c['enabled'] ? 'Kapalı' : ($missing ? 'Bağlı değil' : e($state)) ?></span></span>
    </div>
    <?php if ($isPrimary): ?>
      <p class="muted">Son başarılı bağlantı: <?= e(TBH\Labels::when($c['last_ok_at'])) ?></p>
    <?php else: ?>
      <p class="muted">Son 7 günde bu kanala yönlendirilen misafir: <b><?= (int)($routeCounts[$c['code']] ?? 0) ?></b></p>
    <?php endif ?>

    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="channel" value="<?= e($c['code']) ?>">
      <div class="row">
        <label style="margin:0"><input type="checkbox" class="switch" name="enabled" value="1" <?= $c['enabled'] ? 'checked' : '' ?>> Etkin</label>
        <label style="margin:0">Öncelik <input type="number" name="priority" min="1" max="999" value="<?= (int)$c['priority'] ?>" style="width:90px"></label>
      </div>
      <?php if (!$isPrimary): ?>
        <label for="dl-<?= e($c['code']) ?>">Bu kanaldaki otel sayfanızın adresi</label>
        <input id="dl-<?= e($c['code']) ?>" type="text" name="deeplink_template" value="<?= e($c['deeplink_template']) ?>" placeholder="https://…/otel-sayfaniz?checkin={checkin}&checkout={checkout}&group_adults={adults}">
        <p class="hint">Giriş ve çıkış tarihlerinin otomatik dolması için adresi teknik destek ekibiyle hazırlayın.</p>
      <?php endif ?>
      <?php if (TBH\Auth::user()['role'] === 'admin'): ?>
      <details><summary>Gelişmiş</summary>
        <label for="ws-<?= e($c['code']) ?>">Güvenlik anahtarı <?= $c['webhook_secret_enc'] ? '(kayıtlı; değiştirmek için yazın)' : '' ?></label>
        <input id="ws-<?= e($c['code']) ?>" type="password" name="webhook_secret" autocomplete="new-password" <?= $secretsReady ? '' : 'disabled' ?>>
      </details>
      <?php endif ?>
      <div class="actions">
        <button class="btn gold" name="action" value="save">Kaydet</button>
        <button class="btn ghost" name="action" value="toggle_down" onclick="return confirm('<?= $c['manual_down'] ? 'Kanal yeniden devreye alınsın mı?' : 'Bu kanal arızalı/bakımda işaretlensin mi? Müsaitlik yedek kanallara düşer.' ?>')"><?= $c['manual_down'] ? 'Devreye al' : 'Arızalı işaretle' ?></button>
        <?php if ($isPrimary): ?>
          <button class="btn ghost" name="action" value="reset_breaker" <?= $c['breaker_state'] === 'closed' ? 'disabled' : '' ?>>Yeniden dene</button>
          <button class="btn ghost" name="action" value="sync">Müsaitliği güncelle</button>
        <?php endif ?>
      </div>
    </form>
  </div>
<?php endforeach ?>

<h2>Oda eşleme</h2>
<p class="muted">Her odanın diğer kanallardaki kodunu yazın. Bilmiyorsanız boş bırakın.</p>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="map">
  <table>
    <tr><th>Oda tipi</th><?php foreach ($failovers as $c): ?><th><?= e($c['label']) ?></th><?php endforeach ?></tr>
    <?php foreach ($rooms as $r): ?>
      <tr><td><b><?= e($r['name'] ?: $r['id']) ?></b></td>
        <?php foreach ($failovers as $c): ?>
          <td><input type="text" name="map[<?= e($c['code']) ?>][<?= e($r['id']) ?>]" value="<?= e($map[$c['code']][$r['id']] ?? '') ?>" maxlength="80"></td>
        <?php endforeach ?>
      </tr>
    <?php endforeach ?>
  </table>
  <div class="actions"><button class="btn gold" type="submit">Eşlemeyi kaydet</button></div>
</form>

