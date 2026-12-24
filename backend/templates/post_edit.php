<?php
$row = ($_SESSION['post_draft'] ?? null) ?: $row; unset($_SESSION['post_draft']);
$images = [];
foreach ($media as $m) $images[$m['id']] = TBH\Labels::thumb($m['folder'], $m['id']);
$lang = 'tr';
foreach ($versions as $code => $v) if ($v['id'] === (int)($row['id'] ?? 0)) $lang = $code;
$pretty = fn(array $m) => str_replace('-', ' ', $m['id']);
?>
<header class="head"><div><p class="crumb"><a href="/admin/blog">Blog</a> /</p><h1><?= e($title) ?></h1></div></header>
<?php if ($root): ?>
<div class="langbar">
  <nav class="tabs" aria-label="Yazının dilleri">
    <?php foreach ($languages as $code => $l): if (!isset($versions[$code])) continue; ?>
      <a class="<?= $code === $lang ? 'on' : '' ?>" href="/admin/blog?id=<?= (int)$versions[$code]['id'] ?>" <?= $code === $lang ? 'aria-current="page"' : '' ?>><?= e($l['name']) ?></a>
    <?php endforeach ?>
  </nav>
  <?php $missing = array_diff_key($languages, $versions); if ($missing && isset($versions['tr'])): ?>
  <details class="menu langadd"><summary class="btn sm ghost"><?= icon('plus') ?> Dil ekle</summary>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$versions['tr']['id'] ?>"><input type="hidden" name="action" value="translate">
      <?php foreach ($missing as $code => $l): ?><button class="btn sm ghost" name="to" value="<?= e($code) ?>"><?= e($l['name']) ?><?php if (!$l['active']): ?> <span class="muted">sitede kapalı</span><?php endif ?></button><?php endforeach ?>
    </form></details>
  <?php endif ?>
</div>
<?php endif ?>
<form method="post" class="split" id="postform">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($row['id'] ?? 0) ?>">
  <div class="card">
    <label for="title">Başlık</label><input id="title" type="text" name="title" value="<?= e($row['title'] ?? '') ?>" required>
    <label for="summary">Kısa yanıt (yazının başında görünür)</label><textarea id="summary" name="summary" rows="3" maxlength="600"><?= e($row['summary'] ?? '') ?></textarea>
    <label id="body-label">Yazı</label>
    <p class="hint">Bağlantıyı gideceği sayfayı anlatan sözcüklere verin (“burada” yazmayın). Sayfa altındaki ilgili yazılar otomatik seçilir; aynı adrese ikinci bağlantı ve yer adlarının harita bağlantıları da otomatik düzenlenir.</p>
    <div class="toolbar" role="toolbar" aria-label="Biçimlendirme">
      <?php foreach (['p' => 'Paragraf', 'h2' => 'Başlık', 'h3' => 'Alt başlık', '|1', 'bold' => 'Kalın', 'italic' => 'Eğik', 'link' => 'Bağlantı', 'unlink' => 'Bağlantıyı kaldır', '|2', 'insertUnorderedList' => 'Liste', 'insertOrderedList' => 'Numaralı liste', 'blockquote' => 'Alıntı', '|3', 'undo' => '↶ Geri al', 'redo' => '↷ Yinele'] as $cmd => $t): ?><?php if (is_int($cmd)): ?><span class="sep"></span><?php else: ?><button type="button" class="btn sm ghost" data-cmd="<?= $cmd ?>"><?= $t ?></button><?php endif ?><?php endforeach ?>
      <select id="insert-image" data-photo aria-label="Yazıya görsel ekle"><option value="">Görsel ekle…</option><?php foreach ($media as $m): ?><option value="<?= e($m['id']) ?>" data-thumb="<?= e($images[$m['id']]) ?>"><?= e($pretty($m)) ?></option><?php endforeach ?></select>
    </div>
    <div class="editor" id="editor" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="body-label"></div>
    <textarea id="body" name="body" hidden><?= e($row['body'] ?? '') ?></textarea>
    <p class="hint" id="words"></p>
    <p class="hint">İlk paragrafta konuyu, kimin için olduğunu ve varsa tarihleri 2–3 cümlede net yazın.</p>
    <label for="seo_title">Arama sonucu başlığı</label><input id="seo_title" type="text" name="seo_title" data-count="title" value="<?= e($row['seo_title'] ?? '') ?>"><div id="seo_title-c" class="counter"></div>
    <label for="description">Arama sonucu açıklaması</label><textarea id="description" name="description" data-count="description" rows="3"><?= e($row['description'] ?? '') ?></textarea><div id="description-c" class="counter"></div>
    <label for="tags">Etiketler</label><input id="tags" type="text" name="tags" value="<?= e($row['tags'] ?? '') ?>" placeholder="virgülle ayırın: mecidiyeköy otel, jakuzili oda">
    <p class="hint" id="hashtags"></p>
    <p><button class="btn sm ghost" type="submit" name="autofill" value="1" formnovalidate>Boş alanları otomatik doldur</button> <span class="hint">Başlık, açıklama, etiket ve adres yazıdan üretilir.</span></p>
    <details><summary>Sayfa adresi</summary>
      <label for="slug">Adresin son bölümü</label><input id="slug" type="text" name="slug" value="<?= e($row['slug'] ?? '') ?>" placeholder="Boş bırakırsanız başlıktan üretilir">
      <p class="hint">Yayındaki bir yazının adresi değişirse eski adres otomatik yönlendirilir.</p>
    </details>
  </div>
  <div>
    <div class="card">
      <label for="status">Durum</label><select id="status" name="status"><?php foreach ($statuses as $k => $v): ?><option value="<?= $k ?>" <?= ($row['status'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
      <label for="kind">Tür</label><select id="kind" name="kind"><?php foreach ($kinds as $k => $v): ?><option value="<?= $k ?>" <?= ($row['kind'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?></select>
      <label for="cover">Kapak görseli</label><select id="cover" name="cover" data-photo><option value="">Kapak fotoğrafı seçin</option><?php foreach ($media as $m): ?><option value="<?= e($m['id']) ?>" data-thumb="<?= e($images[$m['id']]) ?>" <?= ($row['cover'] ?? '') === $m['id'] ? 'selected' : '' ?>><?= e($pretty($m)) ?></option><?php endforeach ?></select>
      <label for="related_room">İlgili oda</label><select id="related_room" name="related_room"><option value="">Yok</option><?php foreach ($rooms as $r): ?><option value="<?= e($r['id']) ?>" <?= ($row['related_room'] ?? '') === $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach ?></select>
    </div>
    <div class="card" id="campaign">
      <h2>Kampanya</h2>
      <div class="grid">
        <div><label for="vf">Başlangıç</label><input id="vf" type="date" name="valid_from" value="<?= e($row['valid_from'] ?? '') ?>"></div>
        <div><label for="vt">Bitiş</label><input id="vt" type="date" name="valid_to" value="<?= e($row['valid_to'] ?? '') ?>"></div>
      </div>
      <label for="pc">Kampanya kodu</label><input id="pc" type="text" name="promo_code" value="<?= e($row['promo_code'] ?? '') ?>">
      <label for="terms">Koşullar (sitede görünür)</label><textarea id="terms" name="terms" rows="5"><?= e($row['terms'] ?? '') ?></textarea>
    </div>
    <div class="actions"><button class="btn gold" type="submit"><?= icon('check') ?> Kaydet</button></div>
  </div>
</form>
<?php if (!empty($row['id']) && TBH\Auth::user()['role'] !== 'translator'): ?><form method="post" data-confirm="Bu yazı kalıcı olarak silinsin mi?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn danger" name="action" value="delete"><?= icon('trash') ?> Yazıyı sil</button></form><?php endif ?>
<script nonce="<?= e(csp_nonce()) ?>">
(() => {
  const images = <?= json_encode($images, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const editor = document.getElementById('editor'), body = document.getElementById('body');
  // Kayıtlı metin ayrı bir belgede çözülür; böylece içindeki hiçbir betik çalışmaz.
  const doc = new DOMParser().parseFromString(body.value, 'text/html');
  doc.querySelectorAll('img[data-media]').forEach(i => i.setAttribute('src', images[i.dataset.media] || ''));
  editor.append(...doc.body.childNodes);
  document.execCommand('defaultParagraphSeparator', false, 'p');
  let touched = false;
  const words = () => { const n = (editor.innerText.match(/\S+/g) || []).length; document.getElementById('words').textContent = n + ' sözcük · yaklaşık ' + Math.max(1, Math.round(n / 200)) + ' dk okuma'; };
  editor.addEventListener('input', () => { touched = true; words(); });
  words();
  let caret = null;
  document.addEventListener('selectionchange', () => { const s = getSelection(); if (s.rangeCount && editor.contains(s.anchorNode)) caret = s.anchorNode; });
  document.querySelectorAll('[data-cmd]').forEach(b => b.addEventListener('mousedown', e => {
    e.preventDefault(); editor.focus(); const c = b.dataset.cmd; touched = true;
    if (['p', 'h2', 'h3', 'blockquote'].includes(c)) document.execCommand('formatBlock', false, c);
    else if (c === 'link') {
      const sel = getSelection(), range = sel.rangeCount ? sel.getRangeAt(0).cloneRange() : null;
      tbhAsk({ text: 'Bağlantı adresi', input: 'https://… veya /sayfa/', yes: 'Bağlantı ekle' }).then(url => {
        if (!range || !/^(https:\/\/|\/|mailto:|tel:)/.test(url)) return;
        editor.focus(); sel.removeAllRanges(); sel.addRange(range); document.execCommand('createLink', false, url);
      });
    }
    else document.execCommand(c);
  }));
  document.getElementById('insert-image').addEventListener('change', e => {
    const id = e.target.value; if (!id) return; e.target.value = '';
    const img = Object.assign(document.createElement('img'), { src: images[id], alt: '' }); img.dataset.media = id;
    const p = document.createElement('p'); p.append(img);
    let at = caret; while (at && at.parentNode !== editor) at = at.parentNode;   // imlecin bulunduğu bloğun altına
    at ? at.after(p) : editor.append(p); touched = true;
  });
  // Düz metin yapıştır: dış kaynaklardan biçim kalıntısı gelmesin
  editor.addEventListener('paste', e => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain')); });
  document.getElementById('postform').addEventListener('submit', () => {
    if (!touched) return;  // dokunulmayan metin olduğu gibi kalır
    const copy = editor.cloneNode(true);
    copy.querySelectorAll('img').forEach(i => i.removeAttribute('src'));
    copy.querySelectorAll('b').forEach(b => { const s = document.createElement('strong'); s.append(...b.childNodes); b.replaceWith(s); });
    copy.querySelectorAll('i').forEach(b => { const s = document.createElement('em'); s.append(...b.childNodes); b.replaceWith(s); });
    body.value = copy.innerHTML;
  });
  const tags = document.getElementById('tags');
  const hash = () => { const t = tags.value.split(',').map(x => x.trim()).filter(Boolean).map(x => '#' + x.split(/\s+/).map(w => w.charAt(0).toLocaleUpperCase('tr') + w.slice(1)).join(''));
    document.getElementById('hashtags').textContent = t.length ? 'Sosyal medya için: ' + t.join(' ') : ''; };
  tags.addEventListener('input', hash); hash();
  const kind = document.getElementById('kind'), campaign = document.getElementById('campaign');
  const sync = () => { campaign.hidden = kind.value !== 'campaign'; };
  kind.addEventListener('change', sync); sync();
})();
</script>
