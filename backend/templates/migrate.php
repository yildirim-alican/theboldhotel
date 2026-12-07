<h1>Veritabanı güncellemesi</h1>
<p class="lead"><?= count($pending) ?> güncelleme uygulanmayı bekliyor. Panel bu adımdan sonra açılır.</p>
<?php if ($admin): ?><form method="post" action="/admin/"><?= csrf_field() ?><button class="btn gold" type="submit">Veritabanını güncelle</button></form>
<?php else: ?><p>Güncellemeyi yalnızca yönetici yapabilir.</p><?php endif ?>
<p><a href="/admin/cikis">Çıkış</a></p>
