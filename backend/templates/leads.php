<?php
$query = http_build_query($filters + ($page > 1 ? ['sayfa' => $page] : []));
$link = fn(array $change) => '/admin/' . $box . (($qs = http_build_query(array_filter(array_merge($filters, $change), fn($v) => $v !== null && $v !== ''))) ? "?$qs" : '');
$day = fn(?string $d) => $d ? date('d.m.Y', strtotime($d)) : '';
$stay = fn(array $l) => $day($l['checkin']) . ($l['checkout'] ? ' → ' . $day($l['checkout']) : '');
$nights = fn(array $l) => $l['checkin'] && $l['checkout'] ? max(0, (int)round((strtotime($l['checkout']) - strtotime($l['checkin'])) / 86400)) : 0;
$people = fn(array $l) => implode(', ', array_filter([$l['adults'] ? (int)$l['adults'] . ' yetişkin' : '', $l['children'] ? (int)$l['children'] . ' çocuk' : '']));
$room = fn(array $l) => $l['room'] ? ($rooms[$l['room']] ?? $l['room']) : '';
// Sıralanabilir sütun başlığı: aynı sütuna basınca yön döner
$th = function (string $key, string $label) use ($link, $sort, $dir): string {
    $on = $sort === $key;
    $next = $on ? ($dir === 'asc' ? 'desc' : 'asc') : TBH\Leads::SORTS[$key][1];
    return '<th' . ($on ? ' aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '') . '><a href="' . e($link(['sirala' => $key, 'yon' => $next])) . '">' . e($label) . ($on ? ($dir === 'asc' ? ' ↑' : ' ↓') : '') . '</a></th>';
};
?>
<?php if ($selected): $s = $selected; ?>
<p class="crumb"><a href="<?= e($link([])) ?>"><?= e($title) ?></a> /</p>
<form method="post" action="/admin/<?= e($box) ?>" class="card" data-modal-form data-refresh>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="back" value="<?= e($query) ?>">
  <h2><?= $s['flagged'] ? '<span class="flag on">' . icon('flag') . '</span> ' : '' ?><?= e($s['name']) ?> <span class="pill"><?= e($types[$s['type']] ?? $s['type']) ?> #<?= (int)$s['id'] ?></span></h2>
  <?php [$label, $tone] = TBH\Leads::state($s); $note = TBH\Leads::follow($s); ?>
  <p class="row"><span class="pill <?= $tone ?>"><?= e($label) ?></span><span class="muted"><?= $note !== '' ? e($note) . ' · ' : '' ?>Alındı: <?= e(TBH\Labels::when($s['created_at'])) ?></span></p>
  <?php
    $facts = [
        'Konaklama' => $stay($s), 'Gece' => $nights($s) ?: '', 'Oda' => $room($s), 'Kişi' => $people($s),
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
    <?php if (!$s['anonymized_at']): $wa = preg_replace('/\D/', '', $s['contact']); ?><?php if ($wa): ?><a class="btn sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp ile yaz</a><?php endif ?><?php if (!$messages): $msg = TBH\Leads::confirmation($s, (string)$room($s)); ?><?php if ($wa): ?><a class="btn sm ghost" href="https://wa.me/<?= e($wa) ?>?text=<?= e(rawurlencode($msg)) ?>" target="_blank" rel="noopener">Onay mesajı (WhatsApp)</a><?php endif ?><?php if ($s['email']): ?><a class="btn sm ghost" href="mailto:<?= e($s['email']) ?>?subject=<?= e(rawurlencode('The Bold Hotel Şişli #' . $s['id'])) ?>&amp;body=<?= e(rawurlencode($msg)) ?>">Onay e-postası</a><?php endif ?><?php endif ?><?php if ($s['email']): ?><a class="btn sm ghost" href="mailto:<?= e($s['email']) ?>">E-posta gönder</a><?php endif ?><?php endif ?>
    <button class="btn sm ghost" name="flag" value="1"><?= icon('flag') ?> <?= $s['flagged'] ? 'İşareti kaldır' : 'İşaretle' ?></button><?php if ($messages): ?><button class="btn sm ghost" name="unread" value="1">Okunmadı yap</button><?php endif ?>
    <button class="btn sm ghost" name="replied" value="<?= $s['replied_at'] ? '0' : '1' ?>"><?= $s['replied_at'] ? 'Yanıt işaretini kaldır' : 'Yanıtlandı işaretle' ?></button>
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
  <?php if ($others): ?><h3>Aynı telefondan diğer kayıtlar</h3>
  <ul class="log"><?php foreach ($others as $o): $om = $o['type'] !== 'booking_request'; ?><li><a href="/admin/<?= $om ? 'mesajlar' : 'talepler' ?>?id=<?= (int)$o['id'] ?>"><?= $om ? 'Mesaj' : 'Rezervasyon' ?> #<?= (int)$o['id'] ?></a><span><?= e(TBH\Leads::state($o)[0]) ?><?= $o['checkin'] ? ' · giriş ' . e($day($o['checkin'])) : '' ?></span><span class="muted"><?= e(TBH\Labels::when($o['created_at'])) ?></span></li><?php endforeach ?></ul><?php endif ?>
  <?php if ($history): ?><h3>İşlem geçmişi</h3>
  <ul class="log"><?php foreach ($history as $h): ?><li><span><?= e($h['name'] ?? 'Sistem') ?></span><span><?= e($h['text']) ?></span><span class="muted"><?= e(TBH\Labels::when($h['created_at'])) ?></span></li><?php endforeach ?></ul><?php endif ?>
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
<?php if (!$messages): ?><p class="flow muted"><?= $hms ? 'HMS bağlı: talepler HMS’ye düşer, karar orada verilir.' : 'Misafir aynı bilgileri WhatsApp mesajıyla da gönderir. WhatsApp’ta mesajı yoksa göndermeden çıkmıştır; arayabilirsiniz. Kararı listeden ya da kaydı açarak işleyin.' ?></p><?php endif ?>
<?php if ($chips): ?><nav class="chips" aria-label="Kategori">
  <?php foreach ($chips as $k => $v): $on = ($filters['tur'] ?? '') === $k; ?><a class="chip <?= $on ? 'on' : '' ?>" <?= $on ? 'aria-current="true"' : '' ?> href="<?= e($link(['tur' => $on ? null : $k])) ?>"><?= e($v) ?> <b><?= (int)($chipCounts[$k] ?? 0) ?></b></a><?php endforeach ?>
</nav><?php endif ?>
<?php $active = count(array_diff_key($filters, ['ara' => 1, 'sekme' => 1, 'tur' => 1, 'sirala' => 1, 'yon' => 1])); // paneldeki seçili süzgeç sayısı ?>
<form class="filters" method="get" action="/admin/<?= e($box) ?>">
  <?php foreach (['sekme', 'tur', 'sirala', 'yon'] as $k): if (isset($filters[$k])): ?><input type="hidden" name="<?= $k ?>" value="<?= e($filters[$k]) ?>"><?php endif; endforeach ?>
  <label class="grow"><span class="sr">Ara</span><input type="text" name="ara" value="<?= e($filters['ara'] ?? '') ?>" placeholder="Ad, telefon, e-posta veya firma" enterkeyhint="search"></label>
  <button type="button" class="btn ghost filters__toggle" aria-expanded="false" aria-controls="filters-more"><?= icon('filter') ?> Filtreler<?php if ($active): ?> <span class="count"><?= $active ?></span><?php endif ?></button>
  <div class="filters__more" id="filters-more">
    <label>Alındı: ilk gün<input type="date" name="bas" value="<?= e($filters['bas'] ?? '') ?>"></label>
    <label>Alındı: son gün<input type="date" name="son" value="<?= e($filters['son'] ?? '') ?>"></label>
    <span class="row"><button class="btn" type="submit">Uygula</button><?php if (array_diff_key($filters, ['sekme' => 1, 'sirala' => 1, 'yon' => 1])): ?><a class="btn ghost" href="<?= e($link(['ara' => null, 'bas' => null, 'son' => null, 'tur' => null])) ?>">Temizle</a><?php endif ?></span>
  </div>
</form>
<?php if (!$list): ?><p class="card muted"><?= $filters ? 'Bu görünümde kayıt yok.' : 'Henüz kayıt yok.' ?></p><?php else: ?>
<form id="bulk" class="bulk" method="post" action="/admin/<?= e($box) ?>"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($query) ?>">
  <b>Seçilenler:</b>
  <button class="btn sm ghost" name="bulk" value="reply">Yanıtlandı</button>
  <?php if ($messages): ?><button class="btn sm ghost" name="bulk" value="read">Okundu</button><?php endif ?>
  <button class="btn sm ghost" name="bulk" value="flag">İşaretle</button><button class="btn sm ghost" name="bulk" value="unflag">İşareti kaldır</button>
</form>
<table class="crm<?= $messages ? ' crm--msg' : '' ?>">
  <thead><tr><th class="pick"><input type="checkbox" data-check-all="ids[]" aria-label="Tümünü seç"></th><?= $th('ad', $messages ? 'Gönderen' : 'Misafir') ?>
    <?php if ($messages): ?><th>Mesaj</th><th>Kategori</th><?php else: ?><?= $th('giris', 'Konaklama') ?><th>Oda</th><?php endif ?>
    <th>Durum</th><?= $th('alindi', 'Alındı') ?><th class="do"><span class="sr">İşlem</span></th></tr></thead>
  <tbody>
  <?php foreach ($list as $l):
    $payload = json_decode((string)$l['payload'], true) ?: [];
    $fresh = $messages ? $l['read_at'] === null : $l['status'] === 'new';
    [$label, $tone] = TBH\Leads::state($l);
    $wa = preg_replace('/\D/', '', (string)$l['contact']);
  ?>
  <tr class="<?= $fresh ? ($messages ? 'unread' : 'unread waiting') : '' ?>">
    <td class="pick"><input type="checkbox" name="ids[]" value="<?= (int)$l['id'] ?>" form="bulk" aria-label="<?= e($l['name']) ?> kaydını seç">
      <form method="post" action="/admin/<?= e($box) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="back" value="<?= e($query) ?>"><button class="flag <?= $l['flagged'] ? 'on' : '' ?>" name="flag" value="1" aria-pressed="<?= $l['flagged'] ? 'true' : 'false' ?>" aria-label="<?= e($l['name']) ?>: işaret" title="<?= $l['flagged'] ? 'İşareti kaldır' : 'İşaretle' ?>"><?= icon('flag') ?></button></form></td>
    <td class="who"><a href="<?= e($link(['id' => $l['id']])) ?>" data-modal data-edit><?= e($l['name']) ?></a>
      <small><?= $wa !== '' ? '<a href="https://wa.me/' . e($wa) . '" target="_blank" rel="noopener" title="WhatsApp ile yaz">' . e($l['contact']) . '</a>' : e($l['contact']) ?><?= isset($repeat[$l['contact']]) ? ' · ' . (int)$repeat[$l['contact']] . ' kayıt' : '' ?></small></td>
    <?php if ($messages): $text = (string)($payload['message'] ?? $payload['note'] ?? ''); ?>
    <td class="msg"><span><?= e($text !== '' ? mb_strimwidth($text, 0, 120, '…') : '—') ?></span><small><?= e((string)($l['company'] ?: $l['email'])) ?></small></td>
    <td data-label="Kategori"><span><?= e($types[$l['type']] ?? $l['type']) ?></span></td>
    <?php else: ?>
    <td data-label="Konaklama"><span><?= e($stay($l) ?: '—') ?></span><small><?= e(implode(' · ', array_filter([$nights($l) ? $nights($l) . ' gece' : '', $people($l)]))) ?></small></td>
    <td data-label="Oda"><span><?= e($room($l) ?: '—') ?></span></td>
    <?php endif ?>
    <td data-label="Durum"><span class="pill <?= $tone ?>"><?= e($label) ?></span><small><?= e(TBH\Leads::follow($l)) ?></small></td>
    <td data-label="Alındı" class="when"><span><?= e(date('d.m.Y', strtotime($l['created_at']))) ?></span><small><?= e(date('H:i', strtotime($l['created_at']))) ?></small></td>
    <td class="do"><form method="post" action="/admin/<?= e($box) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="back" value="<?= e($query) ?>">
      <?php if (!$messages && !$hms && $l['status'] === 'new'): ?>
        <button class="btn sm" name="decide" value="won" data-confirm="<?= e($l['name']) ?> için talep kabul edilsin mi?">Kabul</button>
        <button class="btn sm danger" name="decide" value="lost" data-confirm="<?= e($l['name']) ?> için talep reddedilsin mi?">Red</button>
      <?php elseif ($messages && !$l['replied_at']): ?>
        <button class="btn sm ghost" name="replied" value="1">Yanıtlandı</button>
      <?php endif ?></form></td>
  </tr>
  <?php endforeach ?>
  </tbody>
</table>
<p class="pager muted"><span><?= (int)$total ?> kayıt<?= $pages > 1 ? " · sayfa $page / $pages" : '' ?></span>
  <?php if ($page > 1): ?><a class="btn sm ghost" href="<?= e($link(['sayfa' => $page - 1])) ?>">Önceki</a><?php endif ?>
  <?php if ($page < $pages): ?><a class="btn sm ghost" href="<?= e($link(['sayfa' => $page + 1])) ?>">Sonraki</a><?php endif ?></p>
<?php endif ?>
<?php endif ?>
