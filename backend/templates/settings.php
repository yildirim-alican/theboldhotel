<?php
$groupNames = ['nap' => 'İletişim ve adres', 'hotel' => 'Otel bilgileri', 'booking' => 'Rezervasyon', 'maps' => 'Harita', 'tracking' => 'Ölçüm', 'verification' => 'Arama motoru doğrulama', 'site' => 'Site', 'general' => 'Genel'];
$names = ['hotel_name' => 'Otel adı', 'hotel_short' => 'Kısa ad', 'alternate_names' => 'Diğer adlar (her satıra bir tane)', 'street' => 'Sokak ve numara', 'district' => 'Semt ve ilçe', 'city' => 'Şehir', 'postal_code' => 'Posta kodu', 'country' => 'Ülke kodu',
    'phone' => 'Telefon (arama için, bitişik)', 'phone_display' => 'Telefon (sitede görünen)', 'whatsapp' => 'WhatsApp numarası', 'email' => 'E-posta', 'instagram' => 'Instagram adresi', 'lat' => 'Enlem', 'lng' => 'Boylam',
    'checkin_time' => 'Giriş saati', 'checkout_time' => 'Çıkış saati', 'number_of_rooms' => 'Oda sayısı', 'price_range' => 'Fiyat aralığı', 'breakfast_included' => 'Kahvaltı fiyata dahil',
    'maps_embed_url' => 'Sitedeki harita adresi', 'maps_link' => '“Yol tarifi” bağlantısı', 'gtm_id' => 'Google Tag Manager kimliği', 'hms_booking_url' => 'Online rezervasyon adresi'];
$hidden = ['site_url', 'hms_params'];
?>
<h1>Otel bilgileri</h1>
<p class="muted">Buradaki bilgiler sitenin her yerinde kullanılır. Kaydettikten sonra <a href="/admin/yayinla">Yayınla</a>.</p>
<form method="post">
  <?= csrf_field() ?>
  <?php foreach ($groups as $g => $rows):
    $rows = array_filter($rows, fn($r) => $r['type'] !== 'secret' && !in_array($r['key'], $hidden, true)); if (!$rows) continue; ?>
    <div class="card"><h2><?= e($groupNames[$g] ?? 'Diğer') ?></h2>
      <?php foreach ($rows as $r): $k = $r['key']; $v = (string)$r['value']; $label = $names[$k] ?? ($r['label'] ?: ucfirst(str_replace('_', ' ', $k))); ?>
        <?php if ($k === 'verification'): $codes = json_decode($v, true) ?: []; ?>
          <?php foreach ($codes as $engine => $code): ?><label for="v-<?= e($engine) ?>"><?= e(ucfirst((string)$engine)) ?> doğrulama kodu</label><input id="v-<?= e($engine) ?>" type="text" name="verify[<?= e($engine) ?>]" value="<?= e($code) ?>"><?php endforeach ?>
        <?php elseif ($k === 'alternate_names'): ?>
          <label for="names"><?= e($label) ?></label><textarea id="names" name="names" rows="4"><?= e(implode("\n", json_decode($v, true) ?: [])) ?></textarea>
        <?php elseif ($r['type'] === 'json'): continue; ?>
        <?php elseif ($r['type'] === 'bool'): ?>
          <label for="s-<?= e($k) ?>"><?= e($label) ?></label><select id="s-<?= e($k) ?>" name="s[<?= e($k) ?>]"><option value="">Belirtilmedi</option><option value="1" <?= $v === '1' ? 'selected' : '' ?>>Evet</option><option value="0" <?= $v === '0' ? 'selected' : '' ?>>Hayır</option></select>
        <?php else: ?>
          <label for="s-<?= e($k) ?>"><?= e($label) ?></label><input id="s-<?= e($k) ?>" type="text" name="s[<?= e($k) ?>]" value="<?= e($v) ?>">
        <?php endif ?>
        <?php if ($k === 'hms_booking_url'): ?><p class="hint">Boşsa misafir talep formu doldurur ve talep “Talepler” bölümüne düşer.</p><?php endif ?>
      <?php endforeach ?>
    </div>
  <?php endforeach ?>
  <p class="actions"><button class="btn gold" type="submit">Kaydet</button></p>
</form>
