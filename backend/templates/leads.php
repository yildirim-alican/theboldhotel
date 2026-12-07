<?php $types = ['booking_request' => 'Rezervasyon', 'medical' => 'Sağlık turizmi', 'agent' => 'Acenta / B2B', 'contact' => 'İletişim', 'partner' => 'Kurumsal']; $topics = ['medical' => 'Sağlık turizmi', 'agency' => 'Acenta ve tur operatörü', 'corporate' => 'Kurumsal anlaşma']; $st = ['new' => 'Yeni', 'contacted' => 'Dönüldü', 'quoted' => 'Teklif verildi', 'won' => 'Kazanıldı', 'lost' => 'Kaybedildi']; ?>
<h1>Talepler</h1>
<p class="row"><a class="btn sm <?= $type ? 'ghost' : '' ?>" href="/admin/talepler">Tümü</a>
<?php foreach ($types as $k => $v): ?><a class="btn sm <?= $type === $k ? '' : 'ghost' ?>" href="?type=<?= $k ?>"><?= $v ?></a><?php endforeach ?>
<a class="btn sm ghost" href="?export=csv">Excel için indir</a></p>
<?php if ($selected): $s = $selected; ?>
<div class="card">
  <h2 style="margin-top:0">#<?= e($s['id']) ?> · <?= e($types[$s['type']] ?? $s['type']) ?> <?= e($topics[$s['subtype']] ?? $s['subtype']) ?> · <?= e($s['created_at']) ?></h2>
  <table>
    <?php foreach (['name' => 'Ad', 'contact' => 'Telefon / WhatsApp', 'email' => 'E-posta', 'company' => 'Firma', 'lang' => 'Dil', 'checkin' => 'Giriş', 'checkout' => 'Çıkış', 'adults' => 'Yetişkin', 'children' => 'Çocuk', 'room' => 'Oda', 'partner_code' => 'Partner kodu', 'page' => 'Sayfa', 'utm' => 'Kaynak', 'consent_at' => 'KVKK onayı'] as $k => $label): if ($s[$k] === null || $s[$k] === '') continue; ?>
      <tr><th style="width:200px"><?= $label ?></th><td><?= e($s[$k]) ?></td></tr>
    <?php endforeach ?>
    <?php foreach (json_decode($s['payload'] ?? '{}', true) ?: [] as $k => $v): ?><tr><th><?= e(['message' => 'Mesaj', 'topic' => 'Konu', 'note' => 'Not'][$k] ?? ucfirst(str_replace('_', ' ', (string)$k))) ?></th><td><?= e(is_scalar($v) ? $v : implode(', ', (array)$v)) ?></td></tr><?php endforeach ?>
  </table>
  <?php if (!$s['anonymized_at']): $wa = preg_replace('/\D/', '', $s['contact']); ?>
    <p class="row"><a class="btn sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp ile yaz</a><?php if ($s['email']): ?><a class="btn sm ghost" href="mailto:<?= e($s['email']) ?>">E-posta</a><?php endif ?></p>
  <?php endif ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($s['id']) ?>">
    <label for="status">Durum</label><select id="status" name="status"><?php foreach ($st as $k => $v): ?><option value="<?= $k ?>" <?= $s['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
    <label for="notes">Notlar</label><textarea id="notes" name="notes"><?= e($s['notes']) ?></textarea>
    <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
      <button class="btn ghost" name="anonymize" value="1" onclick="return confirm('Kişisel veriler kalıcı olarak silinecek. Emin misiniz?')">KVKK: anonimleştir</button></div>
  </form>
</div>
<?php endif ?>
<table>
  <tr><th>#</th><th>Tarih</th><th>Tür</th><th>Ad</th><th>Tarihler</th><th>Partner</th><th>Durum</th></tr>
  <?php foreach ($list as $l): ?>
  <tr><td><a href="?id=<?= e($l['id']) ?><?= $type ? '&type=' . e($type) : '' ?>"><?= e($l['id']) ?></a></td><td class="muted"><?= e($l['created_at']) ?></td><td><?= e($types[$l['type']] ?? $l['type']) ?></td>
    <td><?= e($l['name']) ?></td><td><?= e($l['checkin']) ?> <?= $l['checkout'] ? '→ ' . e($l['checkout']) : '' ?></td><td><?= e($l['partner_code']) ?></td>
    <td><span class="pill <?= $l['status'] === 'new' ? 'bad' : ($l['status'] === 'won' ? 'good' : '') ?>"><?= e($st[$l['status']]) ?></span></td></tr>
  <?php endforeach ?>
  <?php if (!$list): ?><tr><td colspan="7" class="muted">Talep yok.</td></tr><?php endif ?>
</table>
