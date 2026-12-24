<h1>Rezervasyon</h1>
<div class="card"><h2>WhatsApp ile rezervasyon <span class="pill <?= $number !== '' ? 'good' : 'warn' ?>"><?= $number !== '' ? 'Açık' : 'Numara eksik' ?></span></h2>
  <p>Misafir tarihleri, oda tipini ve bilgilerini yazar; hazır mesaj <b><?= $number !== '' ? '+' . e($number) : 'WhatsApp numaranıza' ?></b><?= $number !== '' ? ' numarasına' : '' ?> gönderilmek üzere kendi WhatsApp’ında açılır.</p>
  <p class="hint">Mesajda ad soyad, telefon, e-posta, giriş ve çıkış, gece sayısı, oda tipi, kişi sayısı, varsa kampanya kodu ve sitenin adresi yer alır. Talep yalnızca WhatsApp’a gelir: panele kaydedilmez, e-posta gönderilmez.</p>
  <p class="row"><a class="btn sm gold" href="/admin/ayarlar">Numarayı değiştir</a></p></div>
