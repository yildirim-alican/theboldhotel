<h1>Hesabım</h1>
<p class="muted"><?= e($me['name']) ?> · <?= e($me['email']) ?></p>

<form method="post" class="card" autocomplete="off">
  <?= csrf_field() ?><input type="hidden" name="action" value="password">
  <h2 style="margin-top:0">Parolayı değiştir</h2>
  <?php if (!empty($me['must_change_password'])): ?><p class="muted"><b>Geçici parola kullanıyorsunuz.</b> Devam etmek için yeni bir parola belirleyin.</p><?php endif ?>
  <label for="cur">Mevcut parola</label><input id="cur" type="password" name="current" required autocomplete="current-password">
  <label for="new">Yeni parola</label><input id="new" type="password" name="new" required minlength="<?= (int)$minLen ?>" autocomplete="new-password">
  <p class="muted" style="margin:4px 0 0">En az <?= (int)$minLen ?> karakter; en az bir harf ve bir rakam; e-posta adınızı içermemeli.</p>
  <label for="cnf">Yeni parola (tekrar)</label><input id="cnf" type="password" name="confirm" required minlength="<?= (int)$minLen ?>" autocomplete="new-password">
  <p><button class="btn gold" type="submit">Parolayı değiştir</button></p>
</form>

<h2>Açık oturumlarım</h2>
<table>
  <tr><th>Cihaz</th><th>IP</th><th>Başlangıç</th><th>Son hareket</th><th></th></tr>
  <?php foreach ($sessions as $s): ?>
  <tr><td><?= e(mb_substr((string)$s['user_agent'], 0, 80)) ?></td><td class="muted"><?= e($s['ip']) ?></td><td class="muted"><?= e($s['created_at']) ?></td><td class="muted"><?= e($s['last_seen_at']) ?></td>
    <td><?= $s['token_hash'] === $currentHash ? '<span class="pill good">bu oturum</span>' : '' ?></td></tr>
  <?php endforeach ?>
</table>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="revoke_others"><p><button class="btn ghost" type="submit">Diğer oturumları kapat</button></p></form>
