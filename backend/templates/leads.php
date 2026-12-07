<?php
$query = http_build_query($filters);
$link = fn(array $change) => '/admin/' . $box . (($qs = http_build_query(array_filter(array_merge($filters, $change), fn($v) => $v !== null && $v !== ''))) ? "?$qs" : '');
$day = fn(?string $d) => $d ? date('d.m.Y', strtotime($d)) : '';
$stay = fn(array $l) => $day($l['checkin']) . ($l['checkout'] ? ' → ' . $day($l['checkout']) : '');
// Gece, oda ve kişi sayısı: listede ve detayda aynı sırayla yazılır
$party = function (array $l) use ($rooms): string {
    $nights = $l['checkin'] && $l['checkout'] ? (int)round((strtotime($l['checkout']) - strtotime($l['checkin'])) / 86400) : 0;
    return implode(' · ', array_filter([$nights > 0 ? "$nights gece" : '', $l['room'] ? ($rooms[$l['room']] ?? $l['room']) : '',
        $l['adults'] ? (int)$l['adults'] . ' yetişkin' : '', $l['children'] ? (int)$l['children'] . ' çocuk' : '']));
};
// "N gece" konaklama sütununda yazıldığı için çiplerden çıkarılır (renksiz tek çip odur)
$chipsOf = fn(array $l, array $repeat) => array_filter(TBH\Leads::tags($l, $repeat), fn($t) => $t[1] !== '');
?>
<?php if ($selected): $s = $selected; ?>
<p class="crumb"><a href="<?= e($link([])) ?>"><?= e($title) ?></a> /</p>
<form method="post" action="/admin/<?= e($box) ?>" class="card" data-modal-form data-refresh>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="back" value="<?= e($query) ?>">
  <h2><?= $s['flagged'] ? '<span class="flag on">' . icon('flag') . '</span> ' : '' ?><?= e($s['name']) ?> <span class="pill"><?= e($types[$s['type']] ?? $s['type']) ?> #<?= (int)$s['id'] ?></span></h2>
  <p class="row"><?php foreach ($chipsOf($s, []) as [$tag, $tone]): ?><span class="pill <?= $tone ?>"><?= e($tag) ?></span><?php endforeach ?><span class="muted">Alındı: <?= e(TBH\Labels::when($s['created_at'])) ?></span></p>
  <?php
    $facts = [
        'Konaklama' => $stay($s), 'Ayrıntı' => $messages ? '' : $party($s),
        'Telefon / WhatsApp' => $s['contact'], 'E-posta' => $s['email'], 'Firma' => $s['company'], 'Partner kodu' => $s['partner_code'],
        'Dil' => ['tr' => 'Türkçe', 'en' => 'İngilizce'][$s['lang']] ?? $s['lang'], 'Sayfa' => $s['page'], 'Kaynak' => $s['utm'],
        'KVKK onayı' => $s['consent_at'] ? TBH\Labels::when($s['consent_at']) : '',
    ];
    foreach (json_decode($s['payload'] ?? '{}', true) ?: [] as $k => $v) $facts[['message' => 'Mesaj', 'topic' => 'Konu', 'note' => 'Not'][$k] ?? ucfirst(str_replace('_', ' ', (string)$k))] = is_scalar($v) ? $v : implode(', ', (array)$v);
  ?>
  <table class="facts">
    <?php foreach ($facts as $label => $v): if ((string)$v === '') continue; ?><tr><th><?= e($label) ?></th><td><?= e($v) ?></td></tr><?php endforeach ?>
  </table>
  <p class="row">
    <?php if (!$s['anonymized_at']): $wa = preg_replace('/\D/', '', $s['contact']); ?><?php if ($wa): ?><a class="btn sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp ile yaz</a><?php endif ?><?php if ($s['email']): ?><a class="btn sm ghost" href="mailto:<?= e($s['email']) ?>">E-posta gönder</a><?php endif ?><?php endif ?>
    <button class="btn sm ghost" name="flag" value="1"><?= icon('flag') ?> <?= $s['flagged'] ? 'İşareti kaldır' : 'İşaretle' ?></button><?php if ($messages): ?><button class="btn sm ghost" name="unread" value="1">Okunmadı yap</button><?php endif ?>
  </p>
  <?php if (!$messages): ?>
    <?php if ($hms): ?>
      <p class="hint">Karar HMS’de verilir ve buraya kendiliğinden yansır.<?= $s['hms_ref'] ? ' HMS kaydı: ' . e($s['hms_ref']) : '' ?></p>
      <?php if ($s['status'] === 'new' && $s['hms_state'] !== 'sent' && !$s['anonymized_at']): ?><p class="row"><button class="btn sm ghost" name="hms_send" value="1">HMS’ye gönder</button><?php if ($s['hms_error']): ?><span class="muted"><?= e($s['hms_error']) ?></span><?php endif ?></p><?php endif ?>
    <?php else: ?>
      <fieldset class="chips"><legend>Karar (misafirle görüştükten sonra)</legend><?php foreach ($statuses as $k => $v): ?><label class="chip"><input type="radio" name="status" value="<?= $k ?>" <?= $s['status'] === $k ? 'checked' : '' ?>><?= $v ?></label><?php endforeach ?></fieldset>
    <?php endif ?>
  <?php endif ?>
  <label for="notes">Notlar (yalnızca ekip görür)</label><textarea id="notes" name="notes"><?= e($s['notes']) ?></textarea>
  <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button>
    <button class="btn danger" name="anonymize" value="1" data-confirm="Kişisel veriler kalıcı olarak silinecek. Emin misiniz?">KVKK: anonimleştir</button>
    <a class="btn ghost" href="<?= e($link([])) ?>" data-close>Kapat</a></div>
</form>
<?php else: ?>
<header class="head"><div><h1><?= e($title) ?></h1><p class="muted"><?= e($intro) ?></p></div></header>
<div class="listbar">
  <nav class="tabs" aria-label="Görünüm">
    <a class="<?= isset($filters['sekme']) ? '' : 'on' ?>" href="<?= e($link(['sekme' => null])) ?>">Tümü <span class="pill"><?= (int)$counts['tumu'] ?></span></a>
    <?php foreach (TBH\Leads::VIEWS[$box] as $k => [$label, $more]): ?><a class="<?= ($filters['sekme'] ?? '') === $k ? 'on' : '' ?>" href="<?= e($link(['sekme' => $k])) ?>"><?= e($label) ?><span class="long"><?= e($more) ?></span> <span class="pill <?= $k === 'okunmamis' && $counts[$k] ? 'bad' : '' ?>"><?= (int)$counts[$k] ?></span></a><?php endforeach ?>
  </nav>
  <?= download_menu($link([])) ?>
</div>
<?php if (!$messages): ?><p class="flow muted"><?= $hms ? 'HMS bağlı: talepler HMS’ye düşer, karar orada verilir.' : 'HMS bağlı değil: misafiri arayıp kararı kaydı açarak işleyin.' ?></p><?php endif ?>
<?php if ($chips): ?><nav class="chips" aria-label="Kategori">
  <?php foreach ($chips as $k => $v): $on = ($filters['tur'] ?? '') === $k; ?><a class="chip <?= $on ? 'on' : '' ?>" <?= $on ? 'aria-current="true"' : '' ?> href="<?= e($link(['tur' => $on ? null : $k])) ?>"><?= e($v) ?> <b><?= (int)($chipCounts[$k] ?? 0) ?></b></a><?php endforeach ?>
</nav><?php endif ?>
<?php $active = count(array_diff_key($filters, ['ara' => 1, 'sekme' => 1, 'tur' => 1])); // paneldeki seçili süzgeç sayısı ?>
<form class="filters" method="get" action="/admin/<?= e($box) ?>">
  <?php foreach (['sekme', 'tur'] as $k): if (isset($filters[$k])): ?><input type="hidden" name="<?= $k ?>" value="<?= e($filters[$k]) ?>"><?php endif; endforeach ?>
  <label class="grow"><span class="sr">Ara</span><input type="text" name="ara" value="<?= e($filters['ara'] ?? '') ?>" placeholder="Ad, telefon, e-posta veya firma" enterkeyhint="search"></label>
  <button type="button" class="btn ghost filters__toggle" aria-expanded="false" aria-controls="filters-more"><?= icon('filter') ?> Filtreler<?php if ($active): ?> <span class="count"><?= $active ?></span><?php endif ?></button>
  <div class="filters__more" id="filters-more">
    <label>Alındı: ilk gün<input type="date" name="bas" value="<?= e($filters['bas'] ?? '') ?>"></label>
    <label>Alındı: son gün<input type="date" name="son" value="<?= e($filters['son'] ?? '') ?>"></label>
    <span class="row"><button class="btn" type="submit">Uygula</button><?php if (array_diff_key($filters, ['sekme' => 1])): ?><a class="btn ghost" href="<?= e($link(['ara' => null, 'bas' => null, 'son' => null, 'tur' => null])) ?>">Temizle</a><?php endif ?></span>
  </div>
</form>
<ul class="inbox">
  <?php if ($list): ?><li class="inbox__head" aria-hidden="true"><span><?= $messages ? 'Gönderen' : 'Misafir' ?></span><span><?= $messages ? 'Mesaj' : 'Konaklama' ?></span><span><?= $messages ? 'Kategori' : 'Durum' ?></span><span>Alındı</span></li><?php endif ?>
  <?php foreach ($list as $l):
    $payload = json_decode((string)$l['payload'], true) ?: [];
    $fresh = $messages ? $l['read_at'] === null : $l['status'] === 'new';
    $main = $messages ? (string)($payload['message'] ?? $payload['note'] ?? '') : $stay($l);
    $sub = $messages ? (string)$l['company'] : $party($l);
  ?>
  <li data-row class="<?= $fresh ? ($messages ? 'unread' : 'unread waiting') : '' ?>">
    <form method="post" action="/admin/<?= e($box) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="back" value="<?= e($query) ?>">
      <button class="flag <?= $l['flagged'] ? 'on' : '' ?>" name="flag" value="1" aria-pressed="<?= $l['flagged'] ? 'true' : 'false' ?>" aria-label="<?= e($l['name']) ?>: işaret" title="<?= $l['flagged'] ? 'İşareti kaldır' : 'İşaretle' ?>"><?= icon('flag') ?></button></form>
    <a href="<?= e($link(['id' => $l['id']])) ?>" data-modal data-edit>
      <span class="who"><?php if ($messages && $fresh): ?><span class="sr">Okunmamış: </span><?php endif ?><b><?= e($l['name']) ?></b><small><?= e($l['contact']) ?></small></span>
      <span class="what"><b><?= e($main !== '' ? mb_strimwidth($main, 0, 140, '…') : '—') ?></b><?php if ($sub !== ''): ?><small><?= e($sub) ?></small><?php endif ?></span>
      <span class="state"><?php if ($messages): ?><span class="pill"><?= e($types[$l['type']] ?? $l['type']) ?></span><?php endif ?><?php foreach ($chipsOf($l, $repeat) as [$tag, $tone]): ?><span class="pill <?= $tone ?>"><?= e($tag) ?></span><?php endforeach ?></span>
      <span class="when"><?= e(TBH\Labels::when($l['created_at'])) ?></span></a>
  </li>
  <?php endforeach ?>
  <?php if (!$list): ?><li class="muted empty"><?= $filters ? 'Bu görünümde kayıt yok.' : 'Henüz kayıt yok.' ?></li><?php endif ?>
</ul>
<?php if ($total > count($list)): ?><p class="muted">Son <?= count($list) ?> kayıt gösteriliyor; tamamı için süzün veya indirin.</p><?php endif ?>
<?php endif ?>
