<?php $row = ($_SESSION['post_draft'] ?? null) ?: $row; unset($_SESSION['post_draft']); ?>
<h1><?= e($title) ?></h1>
<p><a href="/yonetim/blog">← Listeye dön</a></p>
<form method="post" class="grid" style="grid-template-columns:1.618fr 1fr;align-items:start">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($row['id'] ?? 0) ?>">
  <div class="card">
    <label for="title">Başlık (sayfada H1)</label><input id="title" type="text" name="title" value="<?= e($row['title'] ?? '') ?>" required>
    <label for="slug">URL (slug)</label><input id="slug" type="text" name="slug" value="<?= e($row['slug'] ?? '') ?>" placeholder="yilbasi-2027-jakuzili-suit-paketi" required>
    <p class="muted">Adres: /the-bold-hotel/<b>slug</b>/ — yayındaki bir yazının slug'ı değişirse eski adres için 301 otomatik eklenir.</p>
    <label for="seo_title">SEO başlığı</label><input id="seo_title" type="text" name="seo_title" data-count="title" value="<?= e($row['seo_title'] ?? '') ?>"><div id="seo_title-c" class="counter"></div>
    <label for="description">Açıklama</label><textarea id="description" name="description" data-count="description" rows="3"><?= e($row['description'] ?? '') ?></textarea><div id="description-c" class="counter"></div>
    <label for="body">İçerik (HTML: p, h2, h3, ul, li, a, strong; görsel için &lt;img data-media="medya-id"&gt;)</label>
    <textarea id="body" name="body" rows="16" style="font-family:ui-monospace,monospace;font-size:13px"><?= e($row['body'] ?? '') ?></textarea>
    <div class="card" style="background:#fbf7f0;margin-top:13px"><b>GEO ipucu:</b> İlk paragrafta kampanyanın ne olduğunu, kimin için olduğunu, tarihlerini ve koşullarını 2–3 cümlede net yazın. Yapay zeka aramaları bu özeti alıntılar. Fiyat, dahil olan hizmetler gibi bilgileri yalnızca HMS'de tanımlı haliyle yazın.</div>
  </div>
  <div>
    <div class="card">
      <label for="kind">Tür</label><select id="kind" name="kind"><?php foreach ($kinds as $k => $v): ?><option value="<?= $k ?>" <?= ($row['kind'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
      <label for="status">Durum</label><select id="status" name="status"><?php foreach ($statuses as $k => $v): ?><option value="<?= $k ?>" <?= ($row['status'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
      <label for="cover">Kapak görseli</label><select id="cover" name="cover"><option value="">—</option><?php foreach ($media as $m): ?><option value="<?= e($m['id']) ?>" <?= ($row['cover'] ?? '') === $m['id'] ? 'selected' : '' ?>><?= e($m['folder'] . ' / ' . $m['id']) ?></option><?php endforeach ?></select>
      <label for="related_room">İlgili oda (rezervasyon butonu bu odayı seçer)</label><select id="related_room" name="related_room"><option value="">—</option><?php foreach ($rooms as $r): ?><option value="<?= e($r['id']) ?>" <?= ($row['related_room'] ?? '') === $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach ?></select>
    </div>
    <div class="card">
      <h2 style="margin-top:0">Kampanya</h2>
      <div class="grid" style="grid-template-columns:1fr 1fr">
        <div><label for="vf">Başlangıç</label><input id="vf" type="date" name="valid_from" value="<?= e($row['valid_from'] ?? '') ?>"></div>
        <div><label for="vt">Bitiş</label><input id="vt" type="date" name="valid_to" value="<?= e($row['valid_to'] ?? '') ?>"></div>
      </div>
      <label for="pc">Kampanya kodu (HMS rate code)</label><input id="pc" type="text" name="promo_code" value="<?= e($row['promo_code'] ?? '') ?>">
      <label for="terms">Koşullar (sitede görünür)</label><textarea id="terms" name="terms" rows="5"><?= e($row['terms'] ?? '') ?></textarea>
    </div>
    <p><button class="btn gold" type="submit">Kaydet</button></p>
  </div>
</form>
