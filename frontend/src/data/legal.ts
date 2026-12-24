// Yasal metinler (TR + EN). İçerik sitenin gerçek veri akışını anlatır: iletişim/kurumsal/rezervasyon formları (/api/lead),
// panel kaydı ve e-posta bildirimi, WhatsApp ile rezervasyon talebi, onaya bağlı ölçüm/reklam etiketleri, tıklamayla yüklenen harita.
// Altyapıda bu akışlardan biri değişirse metin de güncellenir.
import { settings as S } from '../lib/data';

import { LEGAL_UPDATED } from './legal-version';
export { LEGAL_UPDATED };
export type LegalId = 'privacy' | 'booking' | 'cookies';
export type LegalText = { slug: string; title: string; seoTitle: string; description: string; body: string };
export type LegalPage = { id: LegalId; tr: LegalText; en: LegalText };

const mail = `<a href="mailto:${S.email}">${S.email}</a>`;
const adresTr = `${S.street}, ${S.postal_code} ${S.district}/${S.city}`;
const addrEn = `${S.street}, ${S.postal_code} ${S.district}, Istanbul, Türkiye`;
const ul = (...i: string[]) => `<ul>${i.map((x) => `<li>${x}</li>`).join('')}</ul>`;

export const legalPages: LegalPage[] = [
  {
    id: 'privacy',
    tr: {
      slug: 'gizlilik-ve-kvkk', title: 'Gizlilik ve KVKK',
      seoTitle: 'Gizlilik ve KVKK Aydınlatma Metni | The Bold Hotel Şişli',
      description: 'The Bold Hotel Şişli gizlilik ve KVKK aydınlatma metni: işlenen veriler, amaçlar, hukuki sebepler, aktarım, saklama, haklarınız ve başvuru yolu.',
      body: `<p>Bu metin hem sitemizin gizlilik politikası hem de 6698 sayılı Kişisel Verilerin Korunması Kanunu (KVKK) 10. maddesi uyarınca aydınlatma metnidir. Sitede ödeme alınmaz; kart bilgisi, kimlik numarası ya da sağlık bilgisi istenmez.</p>
<h2>Veri sorumlusu</h2>
<p>${S.hotel_name}, ${adresTr}. Telefon: ${S.phone_display}. E-posta: ${mail}.</p>
<h2>İşlenen kişisel veriler, amaçlar ve hukuki sebepler</h2>
<table><thead><tr><th>Veri</th><th>Amaç</th><th>Hukuki sebep (KVKK m. 5)</th></tr></thead><tbody>
<tr><td>Kimlik bilgileri (konaklama girişinde)</td><td>Konaklayanların kimlik bildirimi</td><td>Kanunlarda öngörülmesi; hukuki yükümlülük (1774 sayılı Kimlik Bildirme Kanunu)</td></tr>
<tr><td>İnternet erişim kayıtları (otel kablosuz ağını kullanırsanız)</td><td>İnternet toplu kullanım yükümlülükleri</td><td>Hukuki yükümlülük (5651 sayılı Kanun)</td></tr>
<tr><td>Ad soyad, telefon, e-posta, mesaj</td><td>Soru ve taleplerin yanıtlanması</td><td>Sözleşmenin kurulmasıyla ilgili olması; meşru menfaat</td></tr>
<tr><td>Konaklama tarihleri, misafir sayısı, oda tipi, kampanya kodu</td><td>Rezervasyon talebinin değerlendirilmesi ve doğrulanması</td><td>Sözleşmenin kurulması ve ifası</td></tr>
<tr><td>Şirket adı, talep konusu</td><td>Kurumsal, acente ve sağlık turizmi iş birliği taleplerinin yürütülmesi</td><td>Meşru menfaat</td></tr>
<tr><td>IP özeti, sunucu kayıtları, gönderim sayfası ve zamanı</td><td>İşlem güvenliği, kötüye kullanımın önlenmesi</td><td>Hukuki yükümlülük; meşru menfaat</td></tr>
<tr><td>Çerez ve kullanım verileri</td><td>Ölçümleme ve reklam</td><td>Açık rıza</td></tr>
</tbody></table>
<p>Siteden özel nitelikli kişisel veri (ör. sağlık bilgisi) talep edilmez; lütfen formlara yazmayın. Resepsiyonda kimliğiniz doğrulanır ve gerekli bilgiler kaydedilir; Kişisel Verileri Koruma Kurulu’nun ilke kararı gereği kimlik belgenizin fotokopisi alınmaz.</p>
<h2>Toplama yöntemi</h2>
<p>Verileriniz internet sitesindeki formlar, çerez ve benzeri teknolojiler, sunucu ve ağ kayıtları ile konaklama girişinde resepsiyon aracılığıyla, otomatik, kısmen otomatik ya da bir veri kayıt sisteminin parçası olarak otomatik olmayan yollarla toplanır.</p>
<h2>Aktarım</h2>
<p>Verileriniz KVKK’nın 8. ve 9. maddelerine uygun olarak; barındırma ve e-posta hizmeti sağlayıcılarına, rezervasyon süreçlerinde kullanılan otel yönetim sistemi sağlayıcısına ve talep hâlinde yetkili kamu kurumlarına aktarılabilir. Çerez onayı verirseniz kullanım verileri sunucuları yurt dışında bulunan Google ve Meta hizmetlerine aktarılabilir. Yurt dışına aktarım yalnızca KVKK’nın 9. maddesindeki koşullarla (yeterlilik kararı, standart sözleşme gibi uygun güvenceler ya da kanundaki arızi haller) yapılır.</p>
<h2>Saklama süresi</h2>
<p>Veriler, işleme amacının gerektirdiği süre ve ilgili mevzuattaki zamanaşımı ve saklama süreleri boyunca tutulur; süre sonunda ya da koşulları oluştuğunda talebiniz üzerine silinir veya anonim hâle getirilir.</p>
<h2>Haklarınız (KVKK m. 11)</h2>
${ul('Verilerinizin işlenip işlenmediğini öğrenme ve bilgi isteme,', 'İşlenme amacını ve amaca uygun kullanılıp kullanılmadığını öğrenme,', 'Yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri bilme,', 'Eksik veya yanlış işlenmişse düzeltilmesini isteme,', 'Silinmesini veya yok edilmesini isteme ve bu işlemlerin aktarılan üçüncü kişilere bildirilmesini isteme,', 'Münhasıran otomatik analiz sonucu aleyhinize bir sonuca itiraz etme,', 'Kanuna aykırı işleme nedeniyle zarara uğrarsanız giderilmesini talep etme.')}
<h2>Yurt dışındaki misafirler</h2>
<p>Otel Türkiye’de kuruludur ve verileriniz burada Türk hukukuna göre işlenir. Nerede yaşarsanız yaşayın verilerinize erişme, düzeltme, silme, kısıtlama, pazarlama dâhil kullanımına itiraz etme ve rızanızı geri alma taleplerinizi iletebilirsiniz. Size uygulanan emredici veri koruma mevzuatından doğan diğer haklarınız saklıdır.</p>
<h2>Güvenlik</h2>
<p>Form verileri şifreli bağlantı (HTTPS) üzerinden iletilir. Yönetim paneline yalnızca yetkili personel, parola korumalı hesaplarla erişir; yapılan işlemler kayıt altına alınır.</p>
<h2>Üçüncü taraf bağlantıları</h2>
<p>Rezervasyon formunu tamamladığınızda ad soyad, telefon, e-posta, tarih, kişi sayısı ve oda tipi bilgilerinizle hazır bir WhatsApp mesajı açılır. Mesaj, siz gönderdiğinizde WhatsApp (Meta) üzerinden bize ulaşır. Aynı bilgiler, talebinizi takip edebilmemiz için yönetim panelimize de kaydedilir.</p>
<p>WhatsApp, Instagram, harita uygulamaları ya da rezervasyon kanallarına giden bağlantılara tıkladığınızda ilgili hizmetin kendi gizlilik koşulları geçerlidir. Sayfadaki canlı Google haritası yalnızca “Haritayı göster” düğmesine bastığınızda yüklenir.</p>
<h2>Başvuru yolu</h2>
<p>KVKK’nın 11. ve 13. maddeleri ile Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ uyarınca haklarınız için Türkçe olarak başvurabilirsiniz.</p>
<h3>Başvuruda bulunması gerekenler</h3>
${ul('Ad soyad; başvuru yazılıysa imza.', 'T.C. kimlik numarası; yabancılar için uyruk ve pasaport ya da kimlik numarası.', 'Tebligata esas yerleşim yeri veya iş yeri adresi.', 'Varsa bildirime esas e-posta adresi ve telefon.', 'Talebinizin konusu ve varsa dayanak belgeler.')}
<h3>Başvuru kanalları</h3>
${ul(`Islak imzalı dilekçeyle elden ya da posta veya noter aracılığıyla: ${adresTr}.`, `Bize daha önce bildirdiğiniz ve kayıtlarımızda bulunan e-posta adresinden: ${mail}.`, 'Güvenli elektronik imza ya da mobil imza ile imzalanmış başvuru.')}
<h3>Yanıt süresi ve ücret</h3>
<p>Başvurunuz en geç 30 gün içinde ücretsiz sonuçlandırılır. İşlem ayrıca bir maliyet gerektirirse Kurulun belirlediği tarifedeki ücret istenebilir. Başkasının verisinin açıklanmasını önlemek için kimliğinizi doğrulayan ek bilgi isteyebiliriz.</p>`,
    },
    en: {
      slug: 'privacy', title: 'Privacy Notice',
      seoTitle: 'Privacy and Personal Data Notice | The Bold Hotel Şişli',
      description: 'The Bold Hotel Şişli privacy notice: the data we process, purposes, legal grounds, transfers, retention, your rights and how to make a request.',
      body: `<p>This is both our website privacy policy and our notice under Article 10 of the Turkish Personal Data Protection Law No. 6698 (KVKK). No payment is taken on this site; we do not ask for card details, identity numbers or health information.</p>
<h2>Data controller</h2>
<p>${S.hotel_name}, ${addrEn}. Phone: ${S.phone_display}. Email: ${mail}.</p>
<h2>Data, purposes and legal grounds</h2>
<table><thead><tr><th>Data</th><th>Purpose</th><th>Legal ground (Art. 5)</th></tr></thead><tbody>
<tr><td>Identity details (at check-in)</td><td>Statutory guest registration</td><td>Required by law (Identity Notification Law No. 1774)</td></tr>
<tr><td>Internet access logs (if you use the hotel Wi-Fi)</td><td>Duties of public internet access providers</td><td>Legal obligation (Law No. 5651)</td></tr>
<tr><td>Name, phone, email, message</td><td>Answering questions and requests</td><td>Steps towards a contract; legitimate interest</td></tr>
<tr><td>Stay dates, guests, room type, offer code</td><td>Assessing and confirming booking requests</td><td>Conclusion and performance of a contract</td></tr>
<tr><td>Company name, enquiry topic</td><td>Corporate, agency and health-tourism partnership enquiries</td><td>Legitimate interest</td></tr>
<tr><td>IP fingerprint, server logs, page and time of submission</td><td>Security and abuse prevention</td><td>Legal obligation; legitimate interest</td></tr>
<tr><td>Cookie and usage data</td><td>Measurement and advertising</td><td>Explicit consent</td></tr>
</tbody></table>
<p>The website does not ask for special categories of data such as health information; please do not enter them. At reception your identity is verified and the required details recorded; under a decision of the Turkish Data Protection Board we do not photocopy your identity document.</p>
<h2>How data is collected</h2>
<p>Through the website forms, cookies and similar technologies, server and network logs, and at reception on arrival, by automated, partly automated or filing-system-based non-automated means.</p>
<h2>Transfers</h2>
<p>In line with Articles 8 and 9, data may be transferred to hosting and email providers, the hotel management system provider used for bookings, and public authorities on request. If you accept cookies, usage data may be transferred to Google and Meta services with servers abroad. Transfers abroad take place only under the conditions of Article 9 (an adequacy decision, appropriate safeguards such as standard contracts, or the occasional exceptions in the law).</p>
<h2>Retention</h2>
<p>Data is kept for as long as the purpose requires and for the statutory limitation and retention periods, then deleted or anonymised, including on your request where the conditions are met.</p>
<h2>Your rights (Art. 11)</h2>
${ul('To learn whether your data is processed and request information,', 'To learn the purpose and whether it is used accordingly,', 'To know the third parties in Türkiye or abroad who receive it,', 'To have incomplete or wrong data corrected,', 'To request erasure or destruction and notification of recipients,', 'To object to a result against you arising solely from automated analysis,', 'To claim compensation for damage caused by unlawful processing.')}
<h2>International guests</h2>
<p>The hotel is established in Türkiye and your data is processed there under Turkish law. Wherever you live, you may ask us to access, correct, delete or restrict your data, object to its use (including for marketing, at any time) or withdraw a consent. Any further rights given to you by mandatory data protection law that applies to you are unaffected.</p>
<h2>Security</h2>
<p>Form data travels over an encrypted connection (HTTPS). Only authorised staff can access the management panel, with password-protected accounts, and actions are logged.</p>
<h2>Third-party links</h2>
<p>When you complete the booking form, a WhatsApp message opens with your name, phone number, email, dates, number of guests and room type. The message reaches us through WhatsApp (Meta) once you send it. The same details are also saved in our management panel so that we can follow up your request.</p>
<p>When you follow a link to WhatsApp, Instagram, a map application or a booking channel, that service’s own privacy terms apply. The live Google map on our pages loads only when you press “Show map”.</p>
<h2>How to apply</h2>
<p>You may exercise your rights under Articles 11 and 13 of Law No. 6698. Foreign guests may write in English; a Turkish version helps us handle it faster.</p>
<h3>What to include</h3>
${ul('Full name, and a signature for written applications.', 'Nationality and passport or identity number.', 'An address for notices.', 'Email address and phone number, if any.', 'What you are asking for, with any supporting documents.')}
<h3>Channels</h3>
${ul(`A signed letter delivered by hand, post or notary to ${addrEn}.`, `From an email address you have already given us, to ${mail}.`, 'An application signed with a secure electronic or mobile signature.')}
<h3>Timing and fee</h3>
<p>We answer within 30 days, free of charge. If the request involves an extra cost, the fee in the Board’s tariff may be charged. We may ask for further proof of identity so that nobody else’s data is disclosed.</p>`,
    },
  },
  {
    id: 'booking',
    tr: {
      slug: 'rezervasyon-ve-kullanim-kosullari', title: 'Rezervasyon ve Kullanım Koşulları',
      seoTitle: 'Rezervasyon ve Kullanım Koşulları | The Bold Hotel Şişli',
      description: 'The Bold Hotel Şişli rezervasyon ve kullanım koşulları: onay, fiyat, değişiklik, iade, giriş çıkış, kimlik, eşyalar, uyuşmazlık ve site kullanımı.',
      body: `<div class="lg-sum"><h2>Kısaca</h2>
${ul('Formu göndermek ücret doğurmaz; rezervasyon otelin yazılı onayıyla kesinleşir.', 'Onaylanan fiyat ve oda tipi, siz değişiklik istemedikçe değişmez.', 'Değişiklik: girişten en geç 2 gün önce.', 'Kesinleşen rezervasyonda iptal, gelmeme ve erken ayrılmada iade yoktur.', 'Otel konaklamanızı sağlayamazsa ödemeniz iade edilir.')}</div>
<h2>Rezervasyonun kesinleşmesi</h2>
<p>Sitedeki form bir rezervasyon <strong>talebidir</strong>; müsaitlik göstergesi bağlayıcı teklif değildir. Rezervasyon, otelin onayı size iletildiğinde kesinleşir.</p>
<h2>Fiyat ve ödeme</h2>
<p>Sitede ödeme alınmaz. Toplam fiyat, vergiler, dâhil olan ve ücretli hizmetler ile ödeme şekli rezervasyon onayında yazılı olarak bildirilir. Onayı kontrol edin ve saklayın; yanlışlık varsa ödeme yapmadan önce bildirin. Bu koşullar ödeme alınmadan önce size iletilir.</p>
<h2>Değişiklik</h2>
<p>Rezervasyon değişikliği, giriş tarihinden <strong>en geç 2 gün önce</strong> (giriş günü saat 14:00’ten en az 48 saat önce) telefon, WhatsApp veya e-posta ile talep edilebilir. Değişiklik müsaitliğe ve otelin yazılı onayına bağlıdır. Yeni tarih ya da odanın fiyatı daha yüksekse fark ödenir; daha düşükse fark iade edilmez. Bu süreden sonra gelen değişiklik talepleri kabul edilmeyebilir.</p>
<p>Örnek: Girişiniz cuma günüyse talebinizi en geç çarşamba saat 14:00’e kadar iletin. Talebiniz onaylanamazsa mevcut rezervasyonunuz aynı koşullarla geçerli kalır. Değişiklik, iade edilmeyen bir rezervasyonu iade edilebilir hâle getirmez.</p>
<h2>İptal ve ücret iadesi</h2>
<p><strong>Kesinleşen rezervasyonlarda ücret iadesi yapılmaz.</strong> Misafirin iptali, tesise gelmemesi ya da erken ayrılması hâlinde ödenen ücret iade edilmez.</p>
<p>Şu hâller bu kuralın dışındadır: otelin onayladığı konaklamayı sağlayamaması, mükerrer ya da fazla tahsilat ve emredici mevzuatın iade gerektirdiği diğer durumlar. Bu hâllerde ilgili tutar iade edilir.</p>
<p>Üçüncü taraf rezervasyon kanalından yapılan rezervasyonlarda o kanalda kabul ettiğiniz koşullar uygulanır.</p>
<h2>Sık sorulanlar</h2>
<h3>Geç saatte varacağım, odam durur mu?</h3>
<p>Resepsiyon 7/24 açıktır. Varış saatiniz değişirse lütfen bildirin.</p>
<h3>Planım iptal oldu, ödememi geri alabilir miyim?</h3>
<p>Hayır; kesinleşen rezervasyonda iade yoktur. Tarihiniz değişebilecekse 2 gün kuralına uyarak değişiklik isteyin. Mevzuattan doğan haklarınız saklıdır.</p>
<h3>Otel rezervasyonumu karşılayamazsa ne olur?</h3>
<p>Size gecikmeden haber verilir ve ödemeniz iade edilir. Başka bir oda ya da tesis ancak siz kabul ederseniz önerilir.</p>
<h2>Cayma hakkı</h2>
<p>Mesafeli Sözleşmeler Yönetmeliği’nin 15. maddesi uyarınca, belirli bir tarihte veya dönemde yapılması gereken konaklama sözleşmelerinde cayma hakkı kullanılamaz. Yukarıdaki değişiklik ve iade koşulları uygulanır.</p>
<h2>Giriş, çıkış ve kimlik</h2>
${ul('Giriş saati 14:00, çıkış saati 12:00’dir; resepsiyon 7/24 açıktır. Erken giriş ve geç çıkış için önceden sorun.', 'Girişte her misafirden geçerli kimlik belgesi ya da pasaport istenir (1774 sayılı Kanun). Kimlik fotokopisi alınmaz. Kimliğini göstermeyen kişi konaklatılamaz.', 'Rezervasyonu 18 yaşını doldurmuş kişiler yapabilir. Velisi olmadan konaklayacak 18 yaş altı misafirler için önceden otelle görüşülmelidir.', 'Rezervasyonda belirtilen misafir sayısı aşılamaz.', 'Odada konaklayacak herkes girişte kaydedilir; kaydı yapılmayan kişi odada konaklayamaz.', 'Rezervasyon, otelin onayı olmadan başkasına devredilemez.')}
<h2>Konaklama kuralları</h2>
${ul('4207 sayılı Kanun’daki tütün kullanımı kısıtlamalarına uyulur.', 'Diğer misafirleri rahatsız eden ya da güvenliği tehlikeye atan davranışlar ve hukuka aykırı kullanım hâlinde konaklama, yasal haklar saklı kalarak sona erdirilebilir.', 'Odaya ve otel eşyasına kusurla verilen zarar, genel hükümlere göre sorumlusundan istenir; zarar ve tutarı size belgesiyle bildirilir.')}
<h2>Kişisel eşyalar</h2>
<p><strong>Misafir, kişisel eşyalarının korunmasından kendisi sorumludur.</strong> Eşyalarınızı gözetimsiz bırakmayın, odanızın kapısını kapalı tutun, para ve değerli eşyalar için odadaki çelik kasayı kullanın; otoparkta araçta değerli eşya bırakmayın.</p>
<p>Zararın misafirin kendisinden, ziyaretçisinden veya beraberindekilerden, mücbir sebepten ya da eşyanın niteliğinden kaynaklandığı hâllerde otel sorumlu tutulamaz. Bunun dışında otelin Türk Borçlar Kanunu’nun 576. ve devamı maddelerinden doğan sorumluluğu, kanundaki sınırlarla saklıdır; bu koşullar o sorumluluğu kaldırmaz.</p>
<p>Kayıp, çalınma ya da hasarı fark eder etmez resepsiyona bildirin; gecikme hak kaybına yol açabilir.</p>
<h2>Mücbir sebep</h2>
<p>Doğal afet, salgın, resmi makam kararı gibi öngörülemeyen ve önlenemeyen hâller nedeniyle hizmet verilemezse otel sizi gecikmeden bilgilendirir; verilemeyen hizmete ilişkin ödemeler ilgili mevzuata göre iade edilir.</p>
<h2>Şikâyet ve uyuşmazlık</h2>
<p>Önce ${mail} adresine ya da resepsiyona başvurun. Tüketiciler, 6502 sayılı Kanun’daki parasal sınırlara göre Tüketici Hakem Heyetine veya Tüketici Mahkemesine başvurabilir. Türk hukuku uygulanır; tüketicinin emredici hükümlerden doğan hakları saklıdır.</p>
<h2>İnternet sitesinin kullanımı</h2>
<h3>Bilgilerin niteliği</h3>
<p>Sitedeki bilgiler genel bilgilendirme amaçlıdır ve güncellenebilir. Yürüme ve ulaşım süreleri tahminidir. Blog yazılarındaki üçüncü taraf mekân, etkinlik ve ulaşım bilgilerini gitmeden önce ilgili kurumdan doğrulayın. Otel tıbbi hizmet, hukuk ya da vize danışmanlığı vermez.</p>
<h3>Fikri haklar</h3>
<p>Otele ait logo, görsel, metin ve diğer içerikler, kaynak olarak “${S.hotel_name}” gösterilmesi ve mümkünse bu siteye bağlantı verilmesi şartıyla kullanılabilir. Logo ve görseller değiştirilemez; otelle ortaklık, temsilcilik ya da onay izlenimi veren, yanıltıcı veya itibar zedeleyici biçimde kullanılamaz. Üçüncü kişilere ait görseller ve markalar bu iznin dışındadır ve kendi lisans koşullarına tabidir. Otel, koşullara uymayan kullanımın durdurulmasını isteyebilir.</p>
<h3>Yasak kullanımlar</h3>
${ul('Başkasının bilgileriyle ya da gerçek dışı talep göndermek.', 'Siteyi, formları ya da altyapıyı bozacak, yetkisiz erişim sağlayacak girişimlerde bulunmak.', 'Otomatik yollarla toplu talep göndermek.')}
<h3>Dış bağlantılar ve kesintiler</h3>
<p>Bağlantı verilen sitelerin içeriğinden ilgili işletmeciler sorumludur. Sitenin kesintisiz ve hatasız çalışacağı taahhüt edilmez. Bu hüküm, kanunen sınırlandırılamayan sorumluluğu kaldırmaz.</p>
<h3>Hukuk ve iletişim</h3>
<p>Türk hukuku uygulanır; tüketici hakları saklıdır. İletişim: ${mail}, ${S.phone_display}, ${adresTr}.</p>`,
    },
    en: {
      slug: 'terms', title: 'Booking and Website Terms',
      seoTitle: 'Booking and Website Terms of Use | The Bold Hotel Şişli',
      description: 'The Bold Hotel Şişli booking and website terms: confirmation, price, changes, refunds, check-in, identification, belongings, disputes and site use.',
      body: `<div class="lg-sum"><h2>In short</h2>
${ul('Sending the form costs nothing; a booking is confirmed by the hotel’s written confirmation.', 'The confirmed price and room type do not change unless you ask for a change.', 'Changes: no later than 2 days before arrival.', 'No refund on confirmed bookings for cancellation, no-show or early departure.', 'If the hotel cannot provide your stay, your payment is refunded.')}</div>
<h2>When a booking is confirmed</h2>
<p>The form on this site is a booking <strong>request</strong>; the availability indicator is not a binding offer. A booking is confirmed when the hotel’s confirmation reaches you.</p>
<h2>Price and payment</h2>
<p>No payment is taken on this site. The total price, taxes, included and chargeable services and the payment method are given in writing in your confirmation. Check and keep it; tell us about any mistake before you pay. These terms are sent to you before any payment is taken.</p>
<h2>Changes</h2>
<p>A change to a booking may be requested <strong>no later than 2 days before arrival</strong> (at least 48 hours before 14:00 on the arrival date) by phone, WhatsApp or email. Changes depend on availability and the hotel’s written confirmation. If the new dates or room cost more, you pay the difference; if less, the difference is not refunded. Later requests may be refused.</p>
<p>Example: if you arrive on Friday, send your request by 14:00 on Wednesday at the latest. If it cannot be accepted, your existing booking stays valid on the same terms. A change does not make a non-refundable booking refundable.</p>
<h2>Cancellation and refunds</h2>
<p><strong>Confirmed bookings are non-refundable.</strong> No refund is made if you cancel, do not arrive or leave early.</p>
<p>This does not apply where the hotel cannot provide the confirmed stay, where you were charged twice or too much, or where mandatory law requires a refund. In those cases the relevant amount is refunded.</p>
<p>Bookings made through a third-party channel follow the terms you accepted there.</p>
<h2>Common questions</h2>
<h3>I will arrive late. Is my room kept?</h3>
<p>Reception is open 24/7. Please tell us if your arrival time changes.</p>
<h3>My plans fell through. Can I get my money back?</h3>
<p>No; confirmed bookings are non-refundable. If your dates may move, ask for a change within the 2-day rule. Your statutory rights are unaffected.</p>
<h3>What if the hotel cannot honour my booking?</h3>
<p>We tell you without delay and refund your payment. Another room or property is offered only if you agree.</p>
<h2>Right of withdrawal</h2>
<p>Under Article 15 of the Turkish Distance Contracts Regulation there is no right of withdrawal for accommodation to be provided on a specific date or period. The change and refund terms above apply.</p>
<h2>Arrival, departure and identification</h2>
${ul('Check-in is at 14:00 and check-out at 12:00; reception is open 24/7. Ask in advance for early arrival or late departure.', 'Every guest must show a valid identity document or passport (Law No. 1774). We do not photocopy it. We cannot accommodate anyone who does not show it.', 'Bookings are made by people aged 18 or over. Contact us beforehand about guests under 18 travelling without a parent or guardian.', 'The number of guests on the booking may not be exceeded.', 'Everyone staying in the room is registered at check-in; unregistered persons may not stay.', 'A booking may not be transferred to someone else without the hotel’s agreement.')}
<h2>House rules</h2>
${ul('Smoking restrictions under Law No. 4207 apply.', 'A stay may be ended, without prejudice to legal rights, for behaviour that disturbs other guests, endangers safety or breaks the law.', 'Damage caused by fault to the room or hotel property is recoverable under general law; you are told of the damage and the amount with supporting documents.')}
<h2>Personal belongings</h2>
<p><strong>Guests are responsible for looking after their own belongings.</strong> Do not leave them unattended, keep your door closed, use the in-room safe for money and valuables, and leave nothing of value in a parked car.</p>
<p>The hotel is not liable where loss is caused by the guest, their visitors or companions, by force majeure or by the nature of the item. Otherwise the hotel’s liability under Article 576 onwards of the Turkish Code of Obligations remains, within the statutory limits; these terms do not remove it.</p>
<p>Report loss, theft or damage to reception as soon as you notice it; delay may cost you your claim.</p>
<h2>Force majeure</h2>
<p>If unforeseeable and unavoidable events such as natural disaster, epidemic or official orders prevent the service, we will tell you without delay and refund payments for services not provided as the law requires.</p>
<h2>Complaints and disputes</h2>
<p>Please contact ${mail} or reception first. Consumers may apply to a Consumer Arbitration Committee or Consumer Court within the limits of Law No. 6502. Turkish law applies, without prejudice to mandatory consumer rights.</p>
<h2>Using this website</h2>
<h3>Nature of the information</h3>
<p>Information on this site is general and may be updated. Walking and travel times are estimates. Check third-party venue, event and transport details in blog articles with the provider before you go. The hotel does not provide medical services, legal or visa advice.</p>
<h3>Intellectual property</h3>
<p>The hotel’s logo, images, text and other content may be used provided that “${S.hotel_name}” is credited as the source, with a link to this site where possible. The logo and images may not be altered, or used in a way that suggests partnership, agency or endorsement, or that is misleading or damaging to the hotel’s reputation. Third-party images and trademarks are not covered and remain under their own licences. The hotel may require any use that breaks these conditions to stop.</p>
<h3>Prohibited use</h3>
${ul('Sending false requests or using another person’s details.', 'Attempting to disrupt or gain unauthorised access to the site, forms or infrastructure.', 'Sending bulk requests by automated means.')}
<h3>External links and interruptions</h3>
<p>Linked sites are the responsibility of their operators. Uninterrupted, error-free operation is not guaranteed. This does not exclude liability that cannot be limited by law.</p>
<h3>Law and contact</h3>
<p>Turkish law applies, without prejudice to consumer rights. Contact: ${mail}, ${S.phone_display}, ${addrEn}.</p>`,
    },
  },
  {
    id: 'cookies',
    tr: {
      slug: 'cerez-politikasi', title: 'Çerez Politikası',
      seoTitle: 'Çerez Politikası ve Tercihleriniz | The Bold Hotel Şişli',
      description: 'The Bold Hotel Şişli çerez politikası: sitede kullanılan zorunlu, ölçüm ve reklam çerezleri, onay seçenekleri ve çerez tercihinizi değiştirme yolu.',
      body: `<p>Çerezler ve benzeri teknolojiler, tarayıcınızda küçük bilgiler saklar. Sitede ölçüm ve reklam çerezleri yalnızca onayınızla yazılır.</p>
<h2>Kullanılan türler</h2>
<table><thead><tr><th>Tür</th><th>Ne işe yarar</th><th>Onay</th></tr></thead><tbody>
<tr><td>Zorunlu (tarayıcı depolaması: tbh-consent)</td><td>Çerez tercihinizi hatırlar; siz silene kadar cihazınızda kalır</td><td>Gerekmez</td></tr>
<tr><td>Ölçüm (Google Analytics / Tag Manager)</td><td>Hangi sayfaların nasıl kullanıldığını anlamak</td><td>“Sadece analitik” veya “Kabul et”</td></tr>
<tr><td>Reklam (Google reklam hizmetleri, Meta Pixel)</td><td>Reklam etkinliğini ölçmek ve reklam göstermek</td><td>“Kabul et”</td></tr>
</tbody></table>
<p>Ölçüm ve reklam hizmetleri yalnızca sitede etkinleştirildiğinde çalışır. Onay vermeden önce ölçüm ve reklam araçları yüklenmez; reddetmeniz siteyi kullanmanızı etkilemez.</p>
<h2>Tercihinizi değiştirme</h2>
<p>Aşağıdaki düğmeyle seçiminizi sıfırlayıp yeniden yapabilirsiniz. Ayrıca tarayıcı ayarlarınızdan çerezleri silebilir veya engelleyebilirsiniz.</p>
<h2>Açık rızanız</h2>
<p>Çerez bildiriminde “Sadece analitik” ya da “Kabul et” seçerseniz, ilgili çerezlerle toplanan kullanım verilerinizin ölçüm (ve “Kabul et” seçiminde reklam) amacıyla işlenmesine açık rıza vermiş olursunuz. Rıza vermek zorunda değilsiniz ve dilediğiniz zaman aşağıdan geri alabilirsiniz.</p>`,
    },
    en: {
      slug: 'cookie-policy', title: 'Cookie Policy',
      seoTitle: 'Cookie Policy and Your Choices | The Bold Hotel Şişli',
      description: 'The Bold Hotel Şişli cookie policy: the necessary, measurement and advertising cookies used on this site, your consent options and how to change them.',
      body: `<p>Cookies and similar technologies store small pieces of information in your browser. Measurement and advertising cookies are written only with your consent.</p>
<h2>What is used</h2>
<table><thead><tr><th>Type</th><th>What it does</th><th>Consent</th></tr></thead><tbody>
<tr><td>Necessary (browser storage: tbh-consent)</td><td>Remembers your cookie choice; stays until you delete it</td><td>Not required</td></tr>
<tr><td>Measurement (Google Analytics / Tag Manager)</td><td>Understanding how pages are used</td><td>“Analytics only” or “Accept all”</td></tr>
<tr><td>Advertising (Google ad services, Meta Pixel)</td><td>Measuring and showing advertising</td><td>“Accept all”</td></tr>
</tbody></table>
<p>Measurement and advertising services run only when enabled on the site. Measurement and advertising tools are not loaded before you consent; refusing does not affect your use of the site.</p>
<h2>Changing your choice</h2>
<p>Use the button below to reset and choose again. You can also delete or block cookies in your browser settings.</p>
<h2>Your consent</h2>
<p>By choosing “Analytics only” or “Accept all” in the cookie notice you give explicit consent to the processing of usage data collected by those cookies for measurement (and, with “Accept all”, advertising). Consent is optional and can be withdrawn at any time below.</p>`,
    },
  },
];

export const legalLang = (lang: string): 'tr' | 'en' => (lang === 'tr' ? 'tr' : 'en');
export const legalPath = (id: LegalId, lang: string): string => {
  const p = legalPages.find((x) => x.id === id)!;
  return lang === 'tr' ? `/tr/yasal/${p.tr.slug}/` : `/en/legal/${p.en.slug}/`;
};
