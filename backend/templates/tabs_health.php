<?php $tabPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); ?>
<nav class="tabs noprint" aria-label="Site sağlığı bölümleri">
  <?php foreach ([['/admin/saglik', 'Durum raporu', 'dashboard'], ['/admin/404', 'Bulunamayan sayfalar', 'notfound'], ['/admin/yonlendirmeler', 'Adres yönlendirmeleri', 'redirects']] as [$h, $l, $m]): if (!TBH\Auth::can($m)) continue; ?>
    <a href="<?= $h ?>" class="<?= $tabPath === $h ? 'on' : '' ?>"><?= $l ?></a>
  <?php endforeach ?>
</nav>
