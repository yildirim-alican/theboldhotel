<h1>Ayarlar</h1>
<p class="muted">Bu değerler sitenin tek doğruluk kaynağıdır (NAP, GTM, HMS, doğrulama kodları). Kaydettikten sonra <a href="/yonetim/yayinla">Yayınla</a>. Gizli anahtarlar (token'lar) burada değil, sunucudaki <code>.env</code> dosyasındadır.</p>
<?php $groupNames = ['nap' => 'Ad, adres, iletişim (NAP)', 'hotel' => 'Otel bilgileri', 'tracking' => 'Ölçümleme', 'booking' => 'Rezervasyon (HMS)', 'maps' => 'Harita', 'verification' => 'Arama motoru doğrulama kodları', 'site' => 'Site', 'general' => 'Genel']; ?>
<form method="post">
  <?= csrf_field() ?>
  <?php foreach ($groups as $g => $rows): ?>
    <div class="card"><h2 style="margin-top:0"><?= e($groupNames[$g] ?? $g) ?></h2>
      <?php foreach ($rows as $r): if ($r['type'] === 'secret') continue; ?>
        <label for="s-<?= e($r['key']) ?>"><?= e($r['label'] ?: $r['key']) ?> <span class="muted">(<?= e($r['type']) ?>)</span></label>
        <?php if ($r['type'] === 'json' || mb_strlen((string)$r['value']) > 90): ?>
          <textarea id="s-<?= e($r['key']) ?>" name="s[<?= e($r['key']) ?>]" rows="3"><?= e($r['value']) ?></textarea>
        <?php else: ?>
          <input id="s-<?= e($r['key']) ?>" type="text" name="s[<?= e($r['key']) ?>]" value="<?= e($r['value']) ?>">
        <?php endif ?>
        <?php if ($r['key'] === 'hms_booking_url'): ?><p class="muted">Boşsa rezervasyon paneli “talep modu”nda çalışır (form → Talepler). HMS IBE adresi girildiğinde tarih/kişi parametreleriyle doğrudan motora gider.</p><?php endif ?>
        <?php if ($r['key'] === 'checkin_time' && $r['value'] === ''): ?><p class="muted">Boş bırakılan saatler schema ve llms.txt'e yazılmaz. Otelden doğrulanınca girin.</p><?php endif ?>
      <?php endforeach ?>
    </div>
  <?php endforeach ?>
  <button class="btn gold" type="submit">Kaydet</button>
</form>
