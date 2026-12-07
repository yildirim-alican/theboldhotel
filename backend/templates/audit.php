<h1>İşlem geçmişi</h1>
<table>
  <tr><th>Zaman</th><th>Kim</th><th>Ne yaptı</th><th>Nerede</th></tr>
  <?php foreach ($list as $a): ?>
  <tr><td class="muted"><?= e(TBH\Labels::when($a['created_at'])) ?></td><td><?= e($a['email'] ?? 'Sistem') ?></td><td><?= e(TBH\Labels::action($a['action'])) ?></td><td><?= e(TBH\Labels::entity($a['entity'])) ?></td></tr>
  <?php endforeach ?>
</table>
