<?php
$query = http_build_query($filters);
$link = fn(array $change) => '/admin/' . $box . (($qs = http_build_query(array_filter(array_merge($filters, $change), fn($v) => $v !== null && $v !== ''))) ? "?$qs" : '');
$many = count($types) > 1;
$day = fn(?string $d) => $d ? date('d.m.Y', strtotime($d)) : '';
$pill = fn(string $s) => $s === 'new' ? 'bad' : ($s === 'won' ? 'good' : '');
?>
<?php if ($selected): $s = $selected; ?>
<p class="crumb"><a href="<?= e($link([])) ?>"><?= e($title) ?></a> /</p>
<form method="post" action="/admin/<?= e($box) ?>" class="card" data-modal-form<?= $messages ? ' data-refresh' : '' ?>>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="back" value="<?= e($query) ?>">
  <h2><?= $s['flagged'] ? '<span class="flag on">' . icon('flag') . '</span> ' : '' ?><?= e($s['name']) ?> <span class="pill"><?= e($types[$s['type']] ?? $s['type']) ?> #<?= (int)$s['id'] ?></span></h2>
  <p class="muted"><?= e(TBH\Labels::when($s['created_at'])) ?></p>
  <table class="facts">
    <?php foreach (['contact' => 'Telefon / WhatsApp', 'email' => 'E-posta', 'company' => 'Firma', 'checkin' => 'Giriş', 'checkout' => 'Çıkış', 'adults' => 'Yetişkin', 'children' => 'Çocuk', 'room' => 'Oda', 'partner_code' => 'Partner kodu', 'lang' => 'Dil', 'page' => 'Sayfa', 'utm' => 'Kaynak', 'consent_at' => 'KVKK onayı'] as $k => $label): if ($s[$k] === null || $s[$k] === '') continue; ?>
      <tr><th style="width:170px"><?= $label ?></th><td><?= e(in_array($k, ['checkin', 'checkout'], true) ? $day($s[$k]) : $s[$k]) ?></td></tr>
    <?php endforeach ?>
    <?php foreach (json_decode($s['payload'] ?? '{}', true) ?: [] as $k => $v): ?><tr><th><?= e(['message' => 'Mesaj', 'topic' => 'Konu', 'note' => 'Not'][$k] ?? ucfirst(str_replace('_', ' ', (string)$k))) ?></th><td style="white-space:pre-line"><?= e(is_scalar($v) ? $v : implode(', ', (array)$v)) ?></td></tr><?php endforeach ?>
  </table>
  <?php if (!$s['anonymized_at']): $wa = preg_replace('/\D/', '', $s['contact']); ?>
    <p class="row"><?php if ($wa): ?><a class="btn sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp ile yaz</a><?php endif ?><?php if ($s['email']): ?><a class="btn sm ghost" href="mailto:<?= e($s['email']) ?>">E-posta gönder</a><?php endif ?></p>
  <?php endif ?>
  <?php if ($messages): ?>
    <p class="row"><button class="btn sm ghost" name="flag" value="1"><?= icon('flag') ?> <?= $s['flagged'] ? 'İşareti kaldır' : 'İşaretle' ?></button><button class="btn sm ghost" name="unread" value="1">Okunmadı yap</button></p>
  <?php else: ?>
    <label for="status">Durum</label><select id="status" name="status"><?php foreach ($statuses as $k => $v): ?><option value="<?= $k ?>" <?= $s['status'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
  <?php endif ?>
  <label for="notes">Notlar (yalnızca ekip görür)</label><textarea id="notes" name="notes"><?= e($s['notes']) ?></textarea>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
    <button class="btn danger" name="anonymize" value="1" onclick="return confirm('Kişisel veriler kalıcı olarak silinecek. Emin misiniz?')">KVKK: anonimleştir</button>
    <a class="btn ghost" href="<?= e($link([])) ?>" data-close>Kapat</a></div>
</form>
<?php else: ?>
<header class="head"><div><h1><?= e($title) ?></h1><p class="muted"><?= e($intro) ?></p></div></header>
<div class="listbar<?= $messages ? '' : ' wide-tabs' ?>">
  <nav class="tabs" aria-label="Görünüm">
  <?php if ($messages): ?>
    <a class="<?= isset($filters['sekme']) ? '' : 'on' ?>" href="<?= e($link(['sekme' => null])) ?>">Tümü <span class="pill"><?= (int)$counts['tumu'] ?></span></a>
    <?php foreach (TBH\Leads::VIEWS as $k => [$label]): ?><a class="<?= ($filters['sekme'] ?? '') === $k ? 'on' : '' ?>" href="<?= e($link(['sekme' => $k])) ?>"><?= e($label) ?> <span class="pill <?= $k === 'okunmamis' && $counts[$k] ? 'bad' : '' ?>"><?= (int)$counts[$k] ?></span></a><?php endforeach ?>
  <?php else: ?>
    <a class="<?= isset($filters['durum']) ? '' : 'on' ?>" href="<?= e($link(['durum' => null])) ?>">Tümü <span class="pill"><?= (int)array_sum($counts) ?></span></a>
    <?php foreach ($statuses as $k => $v): ?><a class="<?= ($filters['durum'] ?? '') === $k ? 'on' : '' ?>" href="<?= e($link(['durum' => $k])) ?>"><?= $v ?> <span class="pill <?= $k === 'new' && !empty($counts[$k]) ? 'bad' : '' ?>"><?= (int)($counts[$k] ?? 0) ?></span></a><?php endforeach ?>
  <?php endif ?>
  </nav>
  <?= download_menu($link([])) ?>
</div>
<?php $active = count(array_diff_key($filters, ['ara' => 1, 'sekme' => 1])); // arama dışındaki seçili süzgeç sayısı ?>
<form class="filters" method="get" action="/admin/<?= e($box) ?>">
  <?php if (isset($filters['sekme'])): ?><input type="hidden" name="sekme" value="<?= e($filters['sekme']) ?>"><?php endif ?>
  <label class="grow"><span class="sr">Ara</span><input type="text" name="ara" value="<?= e($filters['ara'] ?? '') ?>" placeholder="Ad, telefon, e-posta veya firma" enterkeyhint="search"></label>
  <button type="button" class="btn ghost filters__toggle" aria-expanded="false" aria-controls="filters-more"><?= icon('filter') ?> Filtreler<?php if ($active): ?> <span class="count"><?= $active ?></span><?php endif ?></button>
  <div class="filters__more" id="filters-more">
    <?php if (!$messages): ?><label class="narrow">Durum<select name="durum"><option value="">Tümü</option><?php foreach ($statuses as $k => $v): ?><option value="<?= $k ?>" <?= ($filters['durum'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?> (<?= (int)($counts[$k] ?? 0) ?>)</option><?php endforeach ?></select></label><?php endif ?>
    <?php if ($many): ?><label>Kategori<select name="tur"><option value="">Tümü</option><?php foreach ($types as $k => $v): ?><option value="<?= $k ?>" <?= ($filters['tur'] ?? '') === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach ?></select></label><?php endif ?>
    <label>Başlangıç<input type="date" name="bas" value="<?= e($filters['bas'] ?? '') ?>"></label>
    <label>Bitiş<input type="date" name="son" value="<?= e($filters['son'] ?? '') ?>"></label>
    <span class="row"><button class="btn" type="submit">Uygula</button><?php if (array_diff_key($filters, ['sekme' => 1])): ?><a class="btn ghost" href="/admin/<?= e($box) ?>">Temizle</a><?php endif ?></span>
  </div>
</form>
<?php if ($messages): ?>
<ul class="inbox">
  <?php foreach ($list as $l): $payload = json_decode((string)$l['payload'], true) ?: []; $preview = (string)($payload['message'] ?? $payload['note'] ?? $l['company'] ?? ''); ?>
  <li data-row class="<?= $l['read_at'] === null ? 'unread' : '' ?>">
    <form method="post" action="/admin/<?= e($box) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="back" value="<?= e($query) ?>">
      <button class="flag <?= $l['flagged'] ? 'on' : '' ?>" name="flag" value="1" aria-pressed="<?= $l['flagged'] ? 'true' : 'false' ?>" aria-label="<?= e($l['name']) ?>: işaret" title="<?= $l['flagged'] ? 'İşareti kaldır' : 'İşaretle' ?>"><?= icon('flag') ?></button></form>
    <a href="<?= e($link(['id' => $l['id']])) ?>" data-modal data-edit>
      <span class="who"><?php if ($l['read_at'] === null): ?><span class="sr">Okunmamış: </span><?php endif ?><?= e($l['name']) ?></span>
      <span class="what"><span class="pill"><?= e($types[$l['type']] ?? $l['type']) ?></span> <?= e(mb_strimwidth($preview !== '' ? $preview : (string)$l['contact'], 0, 140, '…')) ?></span>
      <span class="when muted"><?= e(TBH\Labels::when($l['created_at'])) ?></span></a>
  </li>
  <?php endforeach ?>
  <?php if (!$list): ?><li class="muted empty"><?= $filters ? 'Bu görünümde mesaj yok.' : 'Henüz mesaj yok.' ?></li><?php endif ?>
</ul>
<?php else: ?>
<table>
  <tr><th>Gönderen</th><th>Konaklama</th><th>İletişim</th><th>Geldiği tarih</th><th>Durum</th><th></th></tr>
  <?php foreach ($list as $l): ?>
  <tr><td><b><?= e($l['name']) ?></b></td>
    <td><?= e(trim($day($l['checkin']) . ($l['checkout'] ? ' → ' . $day($l['checkout']) : ''))) ?></td>
    <td><?= e($l['contact']) ?></td><td class="muted"><?= e(TBH\Labels::when($l['created_at'])) ?></td>
    <td><span class="pill <?= $pill($l['status']) ?>"><?= e($statuses[$l['status']]) ?></span></td>
    <td class="acts"><a class="btn sm ghost" href="<?= e($link(['id' => $l['id']])) ?>" data-modal data-edit>Aç</a></td></tr>
  <?php endforeach ?>
  <?php if (!$list): ?><tr><td colspan="6" class="muted"><?= $filters ? 'Bu süzgeçle eşleşen kayıt yok.' : 'Henüz kayıt yok.' ?></td></tr><?php endif ?>
</table>
<?php endif ?>
<?php if ($total > count($list)): ?><p class="muted">Son <?= count($list) ?> kayıt gösteriliyor; tamamı için süzün veya indirin.</p><?php endif ?>
<?php endif ?>
