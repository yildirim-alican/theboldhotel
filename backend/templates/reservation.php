<?php $primary = array_values(array_filter($channels, fn($c) => $c['role'] === 'primary'))[0] ?? null; $backup = array_filter($channels, fn($c) => $c['role'] === 'failover' && $c['enabled']);
$mapped = count(array_filter($rooms, fn($r) => $r['hms_code'])); ?>
<h1>Rezervasyon sistemi</h1>
<div class="grid">
  <div class="card stat"><b><?= $url === '' ? 'Talep' : 'Online' ?></b><span><?= $url === '' ? 'Misafir form bırakır' : 'Rezervasyon sistemine gider' ?></span></div>
  <div class="card stat"><b><?= $mapped ?>/<?= count($rooms) ?></b><span>Oda kodu girilmiş</span></div>
  <a class="card stat" href="/admin/kanallar"><b><?= count($backup) ?></b><span>Açık yedek kanal</span></a>
</div>
<div class="card"><h2>HMS rezervasyon bağlantısı <span class="pill <?= $hms ? 'good' : '' ?>"><?= $hms ? 'Bağlı' : 'Bağlı değil' ?></span></h2>
  <p class="hint">Talep HMS’ye “bekliyor” olarak düşer (mor). Resepsiyon misafirle görüşür; kabulde yeşile döner, rette HMS’den silinir, sitedeki kayıt kalır. Bekleyen talep oda durumunu değiştirmez.</p>
  <ul class="checks flat"><?php foreach ($ready as [$ok, $text]): ?><li><span class="pill <?= $ok ? 'good' : 'warn' ?>"><?= $ok ? 'Tamam' : 'Eksik' ?></span><div><?= e($text) ?></div></li><?php endforeach ?></ul>
  <p class="hint">Karar bildirimi adresi: <code><?= e(TBH\Labels::site('/api/hms-webhook')) ?></code></p></div>
<form method="post">
  <?= csrf_field() ?>
  <div class="card"><h2>1 · Online rezervasyon adresi</h2>
    <label for="url">Otel rezervasyon sisteminizin (HMS) rezervasyon sayfası</label><input id="url" type="url" name="hms_booking_url" value="<?= e($url) ?>" placeholder="https://">
    <p class="hint">Boş bırakılırsa site “talep modu”nda çalışır: misafir formu doldurur, talep Rezervasyonlar ekranına ve e-postaya düşer.</p></div>
  <div class="card"><h2>2 · Oda kodları</h2><p class="hint">Rezervasyon sistemindeki oda tipi kodları. Kodu olmayan oda için canlı müsaitlik gösterilmez.</p>
    <table><tr><th>Oda</th><th>Sistemdeki kod</th></tr>
      <?php foreach ($rooms as $r): ?><tr><td><b><?= e($r['name']) ?></b></td><td><input type="text" name="code[<?= e($r['id']) ?>]" value="<?= e($r['hms_code']) ?>" maxlength="40" aria-label="<?= e($r['name']) ?> kodu"></td></tr><?php endforeach ?></table></div>
  <div class="card"><h2>3 · Yedek satış kanalları</h2><p>Rezervasyon sistemi yanıt vermezse misafir, açık olan kanaldaki otel sayfanıza yönlendirilir. <a href="/admin/kanallar">Kanalları yönet</a></p></div>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button></div>
</form>
