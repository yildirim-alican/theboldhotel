<h1>Kanallar</h1>
<p class="muted">HMS birincil kaynaktır. HMS arızalandığında (hata, devre kesici açık ya da aşağıdan elle "arızalı" işareti) site önce <b>ARI önbelleğinden</b> bayat işaretli müsaitlik gösterir, rezervasyonu ise sıradaki <b>yedek kanalın</b> otel sayfasına, tarihler dolu olarak yönlendirir. Müsaitlik hiçbir zaman uydurulmaz.</p>
<?php
$breakerLabel = ['closed' => 'Sağlıklı', 'open' => 'Açık (çağrı yapılmıyor)', 'half_open' => 'Deneniyor'];
$jobStatus = ['pending' => 'Bekliyor', 'running' => 'Çalışıyor', 'done' => 'Tamam', 'failed' => 'Başarısız'];
$routeCounts = array_column($routes, 'n', 'channel_code');
$failovers = array_values(array_filter($channels, fn($c) => $c['role'] === 'failover'));
?>
<?php foreach ($channels as $c):
  $isPrimary = $c['role'] === 'primary';
  $state = $c['manual_down'] ? 'Elle arızalı' : ($c['breaker_state'] === 'closed' ? 'Sağlıklı' : $breakerLabel[$c['breaker_state']]);
  $good = !$c['manual_down'] && $c['breaker_state'] === 'closed';
?>
  <div class="card" id="ch-<?= e($c['code']) ?>">
    <div class="row" style="justify-content:space-between">
      <strong><?= e($c['label']) ?> <span class="muted">(<?= $isPrimary ? 'birincil' : 'yedek' ?> · <?= e($c['code']) ?>)</span></strong>
      <span><span class="pill <?= !$c['enabled'] ? '' : ($good ? 'good' : 'bad') ?>"><?= $c['enabled'] ? e($state) : 'Kapalı' ?></span></span>
    </div>
    <?php if ($isPrimary): ?>
      <p class="muted">Son başarılı çağrı: <?= e($c['last_ok_at'] ?: '—') ?> · Ardışık hata: <?= (int)$c['breaker_failures'] ?><?= $c['last_error'] ? ' · Son hata: ' . e($c['last_error']) : '' ?></p>
    <?php else: ?>
      <p class="muted">Son 7 günde bu kanala yönlendirilen misafir: <b><?= (int)($routeCounts[$c['code']] ?? 0) ?></b></p>
    <?php endif ?>

    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="channel" value="<?= e($c['code']) ?>">
      <div class="row">
        <label style="margin:0"><input type="checkbox" name="enabled" value="1" <?= $c['enabled'] ? 'checked' : '' ?>> Etkin</label>
        <label style="margin:0">Öncelik <input type="number" name="priority" min="1" max="999" value="<?= (int)$c['priority'] ?>" style="width:90px"></label>
      </div>
      <?php if (!$isPrimary): ?>
        <label for="dl-<?= e($c['code']) ?>">Derin link şablonu (kanaldaki otel sayfanız)</label>
        <input id="dl-<?= e($c['code']) ?>" type="text" name="deeplink_template" value="<?= e($c['deeplink_template']) ?>" placeholder="https://…/otel-sayfaniz?checkin={checkin}&checkout={checkout}&group_adults={adults}">
        <p class="muted">Kullanılabilir yer tutucular: <code>{checkin}</code> <code>{checkout}</code> <code>{adults}</code> <code>{children}</code> <code>{room}</code> (aşağıdaki eşleme kodu) <code>{lang}</code>. Yalnızca https. Kanalın kendi parametre adlarını kanal belgesinden alın.</p>
      <?php endif ?>
      <label for="ws-<?= e($c['code']) ?>">Webhook imza sırrı <?= $c['webhook_secret_enc'] ? '(kayıtlı; değiştirmek için yazın)' : '' ?></label>
      <input id="ws-<?= e($c['code']) ?>" type="password" name="webhook_secret" autocomplete="new-password" placeholder="en az 24 karakter" <?= $secretsReady ? '' : 'disabled' ?>>
      <p class="muted">Gelen ARI güncellemeleri: <code>POST <?= e($siteUrl) ?>/api/channel-webhook?channel=<?= e($c['code']) ?></code> — başlık <code>X-Signature</code> = HMAC-SHA256(gövde, sır).</p>
      <div class="row" style="margin-top:10px">
        <button class="btn gold" name="action" value="save">Kaydet</button>
        <button class="btn ghost" name="action" value="toggle_down" onclick="return confirm('<?= $c['manual_down'] ? 'Kanal yeniden devreye alınsın mı?' : 'Bu kanal arızalı/bakımda işaretlensin mi? Müsaitlik yedek kanallara düşer.' ?>')"><?= $c['manual_down'] ? 'Devreye al' : 'Arızalı işaretle' ?></button>
        <?php if ($isPrimary): ?>
          <button class="btn ghost" name="action" value="reset_breaker" <?= $c['breaker_state'] === 'closed' ? 'disabled' : '' ?>>Devre kesiciyi sıfırla</button>
          <button class="btn ghost" name="action" value="sync">ARI senkronunu kuyruğa al</button>
        <?php endif ?>
      </div>
    </form>
  </div>
<?php endforeach ?>

<h2>Oda eşleme</h2>
<p class="muted">Site oda tipi → yedek kanaldaki oda/rate kodu. Boş bırakılan oda için derin linkte <code>{room}</code> boş gider. Gelen webhook olayları bu kodlarla eşlenir.</p>
<form method="post">
  <?= csrf_field() ?><input type="hidden" name="action" value="map">
  <table>
    <tr><th>Oda tipi</th><?php foreach ($failovers as $c): ?><th><?= e($c['label']) ?></th><?php endforeach ?></tr>
    <?php foreach ($rooms as $r): ?>
      <tr><td><b><?= e($r['name'] ?: $r['id']) ?></b> <span class="muted"><?= e($r['id']) ?></span></td>
        <?php foreach ($failovers as $c): ?>
          <td><input type="text" name="map[<?= e($c['code']) ?>][<?= e($r['id']) ?>]" value="<?= e($map[$c['code']][$r['id']] ?? '') ?>" maxlength="80"></td>
        <?php endforeach ?>
      </tr>
    <?php endforeach ?>
  </table>
  <p><button class="btn gold" type="submit">Eşlemeyi kaydet</button></p>
</form>

<h2>ARI önbelleği</h2>
<p class="muted">HMS arızasında kullanılan son bilinen müsaitlik. En fazla <?= e((string)$ariMaxHours) ?> saat eski kayıtlar kullanılır (<code>ARI_MAX_AGE_HOURS</code>); tüm geceler kapsanmazsa önbellek kullanılmaz.</p>
<table>
  <tr><th>Oda</th><th>Kapsanan gün</th><th>İlk – son</th><th>Son çekim</th></tr>
  <?php foreach ($ari as $a): ?><tr><td><?= e($a['room_id']) ?></td><td><?= (int)$a['days'] ?></td><td><?= e($a['first_day']) ?> – <?= e($a['last_day']) ?></td><td><?= e($a['fetched']) ?></td></tr><?php endforeach ?>
  <?php if (!$ari): ?><tr><td colspan="4" class="muted">Henüz kayıt yok. Cron worker çalışınca veya bir canlı müsaitlik sorgusundan sonra dolar.</td></tr><?php endif ?>
</table>

<h2>Senkron kuyruğu</h2>
<table>
  <tr><th>#</th><th>İş</th><th>Kanal</th><th>Durum</th><th>Deneme</th><th>Sonraki</th><th>Hata</th></tr>
  <?php foreach ($jobs as $j): ?><tr><td><?= (int)$j['id'] ?></td><td><?= e($j['kind']) ?></td><td><?= e($j['channel_code']) ?></td><td><?= e($jobStatus[$j['status']] ?? $j['status']) ?></td><td><?= (int)$j['attempts'] ?></td><td><?= e($j['run_after']) ?></td><td class="muted"><?= e($j['last_error']) ?></td></tr><?php endforeach ?>
  <?php if (!$jobs): ?><tr><td colspan="7" class="muted">İş yok. Sunucuda <code>* * * * * php cron/channels.php</code> cron'unu kurun.</td></tr><?php endif ?>
</table>
