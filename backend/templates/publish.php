<header class="head"><div><h1>Yayın</h1><p class="muted">Panelde yaptığınız değişiklikler siteye yeni bir yayın paketi yüklenince yansır. Panel siteyi kendisi derlemez.</p></div></header>
<?php if ($pending): ?><div class="card"><h2 style="margin-top:0">Veritabanı güncellemesi bekliyor</h2><p><?= count($pending) ?> güncelleme uygulanmadı. Yeni dosyaları yükledikten sonra bir kez çalıştırın.</p>
  <form method="post"><?= csrf_field() ?><button class="btn gold" name="action" value="migrate">Veritabanını güncelle</button></form></div><?php endif ?>
<?php if ($issues): ?><div class="flash warn"><?= count($issues) ?> uyarı var; paket hazırlanırken denetimden geçmeyebilir. <a href="/admin/saglik">Ayrıntılar</a></div><?php endif ?>
<div class="card">
  <h2 style="margin-top:0">Sitedeki yayın</h2>
  <?php if (!$built): ?><p class="muted">Bu sunucuda henüz yayın paketi yok.</p>
  <?php else: ?><p><b><?= e(TBH\Labels::when($built)) ?></b> tarihli paket yayında.
    <span class="pill <?= $changes ? 'bad' : 'good' ?>"><?= $changes ? (int)$changes . ' değişiklik bekliyor' : 'Güncel' ?></span></p>
  <form method="post"><?= csrf_field() ?><button class="btn ghost" name="action" value="notify">Arama motorlarına bildir</button></form><?php endif ?>
</div>
<div class="card">
  <h2 style="margin-top:0">Yeni sürümü yayına alma</h2>
  <ol>
    <li>Bilgisayarınızda proje klasöründeki <code>frontend</code> içinde <code>npm run paket</code> çalıştırın. Aramaya kapalı deneme sürümü için <code>npm run paket -- --onizleme</code>.</li>
    <li>Oluşan <code>release</code> klasöründeki <code>OKU.txt</code> adımlarını izleyin: <code>tbh-backend</code> ve <code>public_html</code> FTP ile yüklenir.</li>
    <li>Bu ekrana dönün; istenirse veritabanını güncelleyin ve arama motorlarına bildirin.</li>
  </ol>
</div>
