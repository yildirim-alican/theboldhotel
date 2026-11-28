<h1>Blog</h1>
<p class="muted">Yılbaşı, balayı, özel gün kampanyaları ve duyurular burada yönetilir. Göç edilen eski blog yazıları "Rehber" türündedir; URL'leri sıralamayı korumak için <code>/the-bold-hotel/&lt;slug&gt;/</code> biçimindedir. Kampanyanın bitiş tarihi geçince sitede otomatik olarak "Sona erdi" görünür ve arama motorlarına kapatılır.</p>
<p><a class="btn gold" href="/yonetim/blog?id=0">+ Yeni yazı</a></p>
<table>
  <tr><th>Tür</th><th>Başlık</th><th>Geçerlilik</th><th>Durum</th><th>Güncelleme</th></tr>
  <?php $today = date('Y-m-d'); foreach ($list as $p):
    $state = $p['kind'] === 'campaign' ? ($p['valid_to'] && $p['valid_to'] < $today ? 'sona erdi' : ($p['valid_from'] && $p['valid_from'] > $today ? 'yakında' : 'aktif')) : ''; ?>
  <tr>
    <td><span class="pill <?= $p['kind'] === 'campaign' ? 'good' : '' ?>"><?= e($kinds[$p['kind']]) ?></span></td>
    <td><a href="/yonetim/blog?id=<?= e($p['id']) ?>"><?= e($p['title']) ?></a><br><span class="muted">/the-bold-hotel/<?= e($p['slug']) ?>/</span></td>
    <td><?= e($p['valid_from']) ?><?= $p['valid_to'] ? ' → ' . e($p['valid_to']) : '' ?> <?= $state ? '<span class="pill ' . ($state === 'sona erdi' ? 'bad' : '') . '">' . e($state) . '</span>' : '' ?></td>
    <td><?= e($statuses[$p['status']]) ?></td>
    <td class="muted"><?= e($p['updated_at']) ?></td>
  </tr>
  <?php endforeach ?>
</table>
