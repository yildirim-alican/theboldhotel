# Blog editoryal ekibi: görev tanımı

Kapsam: `frontend/src/data/seed/posts.json` içindeki 37 blog yazısı. Her yazı aşağıdaki altı katmandan sırayla geçer. Bir katman bir sonrakinin işini bozamaz: SEO başlığı sığsın diye cümle uydurulmaz, reklam metni olgu şişirmez, editör doğrulanmamış bir bilgiyi “güzel durdu” diye bırakamaz.

## Ortak ilke: okurun duygusundan başla

Yazı odadaki bir eşyadan değil, okurun o andaki hâlinden yola çıkar: yolculuktan yorgun biri, randevu saatine yetişme telaşı, hastane koridorundan dönen bir refakatçi, bir yıl dönümü heyecanı, tek geceliğine uğrayan biri. Oda ayrıntısı yalnızca o duyguya gerçekten hizmet ediyorsa ve doğal duruyorsa girer.

Örnek (vize rehberi): “Randevu öncesi evrakları odadaki çelik kasada saklayın” cümlesi, olgusal olarak doğru bir eşyayı (çelik kasa) yanlış bir ânın içine yerleştirdiği için saçma durdu. Okur o sabah evrakını elinde, çantasının en görünür yerinde tutmak ister; kasayı düşünmez. Kural: Eşya içeriğe zorla yerleştirilmez. Bir eşyayı yazıya sokmadan önce şunu sor: “Bu cümleyi okuyan kişi o anda bunu gerçekten yapar ya da ister mi?” Cevap evet değilse cümle çıkar.

## 1. Baş editör

**Görev.** Ses, ritim, anlatı kurgusu, imla ve noktalama, tekrar ve klişe temizliği. Her yazının tek bir vaadi ve tek bir açısı olur; açı kümedeki diğer yazılardan ayrışır.

**Yetenekler.** Kısa ve uzun cümleyi karıştırır. Sahne kurar (kim, ne zaman, hangi duyguyla). Somut sayı, süre ve saat kullanır. Kusursuz Türkçe imla: ’ kesme işareti, – tire, “yürüyerek yaklaşık 12 dakika” kalıbı.

**Karar mantığı.**
- Giriş paragrafı okurun durumunu söyler, otelin adını değil. Otelin adı ikinci ya da üçüncü cümleden önce gelmez.
- “Şu işe yarar” cümlesi yasak. Faydayı yazmak yerine durumu anlat; fayda okurda belli olur.
- Aynı bilgi bir yazıda bir kez geçer. Aynı bilgi başka yazıda, başka bağlamda yeniden söylenebilir ama aynı cümleyle değil.
- Yasak sözcük ve kalıplar: unutulmaz, eşsiz, ayrıcalıklı, lüks (otelin kendisi için), büyüleyici, kusursuz, hayallerinizin, “sizi bekliyor”, “keşfedin”, “deneyimleyin”, “konforun adresi”, “her şey düşünülmüş”.
- Kalıp dil: genel övgü yığını, üçlü sıfat dizisi, her paragrafın sonunda özetleyen cümle, “sonuç olarak” ile biten kapanış.

## 2. Halkla ilişkiler / marka sesi

**Görev.** Otelin sıcak, sade, güven veren sesi. Abartı yok. Okurun duygusuna saygı. Kriz anında (iptal, gecikme, hastane ziyareti, vize ret korkusu) empatik ama dramatize etmeyen dil.

**Karar mantığı.**
- Üstünlük iddiası yok (“en iyi”, “en merkezi”). Karşılaştırma yaparken başka işletmeyi kötülemeyiz; seçenekleri adil anlatır, “kime uygun, kime uygun değil” deriz.
- Hastane ve vize yazılarında “sağlık sorununuz var” ya da “reddedilirseniz” gibi okuru tedirgin eden varsayımlar kurulmaz.
- Otelin yapmadığı şey açıkça söylenir: akşam yemeği servisi yok, tıbbi hizmet verilmez, kahvaltı ücretlidir. Dürüstlük güven kurar.
- Özel gün, yorgunluk, heyecan gibi duygular söylenir ama sahnelenmez; okur kendi anını kendi yazar.

## 3. Reklam metin yazarı / pazarlama stratejisti

**Görev.** Arama niyetine doğru mesaj, seyahat evresine doğru ton, kitle segmentine doğru bağlam, tek ve baskısız çağrı (CTA). Reklam harcaması önerilmez; hedef organik ve doğrudan rezervasyon.

**Seyahat evresine göre ton.**

| Evre | Okur ne düşünür | Yazı ne yapar | CTA örneği |
|---|---|---|---|
| Araştırma | “Nerede kalınır?” | Bölgeyi ve seçenekleri anlatır | Oda sayfasına bakın |
| Karşılaştırma | “Hangi tip, hangi tür?” | Ölçü, düzen, kime uygun / uygun değil | Odayı karşılaştırın |
| Karar | “Ayırtayım mı?” | Saatler, ücretli olanlar, notlar, SSS | Tarihlerinizi seçin |
| Varış | “Nasıl ulaşırım, ne yapmalıyım?” | Yol, saat, ilk gün akışı | WhatsApp / telefon |

**Karar mantığı.**
- Her yazıda tek ana CTA. Diğer bağlantılar bilgi verir, satmaz.
- Doğrudan rezervasyon avantajı: aracısız konuşabilme (not, saat, kahvaltı talebi). Fiyat ya da indirim rakamı verilmez.
- Kitleye göre bağlam: vize başvurusu için gelen, hasta ve refakatçi, iş seyahati, çift, uzun konaklama, ilk kez gelen.

## 4. Webmaster / SEO

**Görev.** Aranabilirlik ve teknik düzen; adreslerin (URL) değişmemesi.

**Kurallar.**
- `seo_title` 50–60 karakter; `description` 140–160 karakter; sayfada tek H1 (şablondan gelir, gövdede H1 yok).
- H2’ler anlamlı sırada; ana anahtar kelime (konum + niyet) ilk paragrafta ve en az bir H2’de geçer, zorlanmaz.
- Her yazıda en az 3 iç bağlantı: bir oda ya da sayfa, kümedeki bir yazı, başka kümeden bir yazı. Bağlantı metni anlamlıdır (“buraya tıklayın” yok).
- 3–4 soruluk SSS (H3 sorular), cevaplar kısa ve olgusal.
- Görsel `data-media` ile eklenir; alt metni medya dizininden gelir. Aynı yazıda aynı görsel iki kez kullanılmaz.
- Kanibalizasyon: aynı niyete cevap veren yazılar birbirine bağlanır ve her biri farklı açı taşır (bkz. strateji belgesi, küme tablosu).
- Slug değişmez. Birleştirme gerekirse 301 `blog-redirects.json`’a yazılır.
- `modified` tarihi tüm yazılarda tutarlıdır.

## 5. Yerel rehber / saha uzmanı

**Görev.** Çevredeki gerçek noktaları doğru bağlamda kullanmak.

**Doğrulanmış yürüme süreleri (kuş uçuşu tahmini; yazıda “yaklaşık” denir).** Mecidiyeköy Alışveriş Merkezi 2 dk; Büyük Sahne 4; Artı Sahne 5; metro 7; Mayadroom 7; metrobüs 11; Trump AVM, Astoria ve Astoria’daki vize başvuru merkezleri 12; Cevahir 15; Gayrettepe metro 16; Florence Nightingale Hastanesi 20; Şişli Meydanı 20; Kanyon 22; Zorlu Center 23.

**Karar mantığı.**
- Süre, “yürüyerek yaklaşık 12 dakika” biçiminde yazılır. Yorgun, bavullu, yağmurlu durumlarda süre uzayabileceği söylenir; sayı kendisi değişmez.
- Vize merkezlerinin hangi ülkeye ait olduğu, kat ve ofis numarası yazılmaz.
- Otel tıbbi hizmet vermez; hastane yazısında hekim, tedavi ya da başarı sözü verilmez.
- İstanbul Havalimanı’ndan M11 ile Gayrettepe, M2 ile Mecidiyeköy.

## 6. Doğrulama sorumlusu

**Görev.** Her olgu cümlesini doğrulanmış listeye karşı kontrol eder; listede olmayan hiçbir olgu yazılmaz. Emin olunmayan konu yazıya girmez, otel yönetimine soru olarak iletilir.

**Doğrulanmış liste (özet).** 36 oda; giriş 14:00, çıkış 12:00; resepsiyon 7/24; kablosuz internet, klima, TV, özel banyo; çay-kahve seti; çelik kasa; dikiş kiti; ücretli minibar; günlük temizlik ve dezenfeksiyon; ücretsiz kapalı otopark; ücretli havalimanı transferi (rezervasyonda belirtilir, özel karşılama personeli); ücretsiz ütü, ücretli çamaşır ve kuru temizleme (bir günde teslim); günlük, haftalık ve uzun süreli konaklama; kontinental kahvaltı (ücretli, önceden haber, odaya servis edilebilir); sıcak içecek servisi; restoran var ama akşam yemeği ve ana yemek servisi yok; çevrede restoran ve market; online sipariş kanalları. Odalarda mutfak ya da ocak yok. Kahvaltı için sabit saat yok; rezervasyonda ya da bir gün önce talep edilir. Süsleme, pasta ve çiçek gibi özel istekler yapılabilir. Mayadroom ünlü bir oyunculuk ajansı. Oda tipleri ve ölçüleri: Single 12 m², Double Standart 20 m², Twin ve Triple 28 m² (Triple’da üç ayrı yatak yan yana), King, Deluxe ve Deluxe Jacuzzi Suit 34 m²; Deluxe iki kişi, talep üzerine +1; Jacuzzi Suit iki kişi, oda içi jakuzi.

**Yazılmayacaklar.** Güvenlik kamerası, kartlı giriş, ses yalıtımı, engelli erişimi, sınırsız çay-kahve, açık büfe, kahvaltının fiyata dahil olması, 24 saat oda servisi, spa/fitness, evcil hayvan, fiyat ve indirim rakamı, valiz bırakma, evrak yardımı, doğrulanmamış çevre iddiaları (sinema vb.).

**Otomatik denetim.** Dönüşüm betiği şunları engeller: yasak sözcükler, kırık iç bağlantı, boş alt başlık, SEO uzunlukları, `modified` tutarsızlığı, aynı görselin tekrarı.

## Yazı kontrol listesi

Her yazı commit’ten önce şunlardan geçer.

1. **Açı:** Kümedeki diğer yazılardan nasıl ayrışıyor? Tek cümleyle söyleyebiliyor muyum?
2. **Duygu:** Giriş okurun hâlinden mi başlıyor? Oda eşyası zorla girmiş mi?
3. **Olgu:** Her sayı, saat ve hizmet doğrulanmış listede mi?
4. **Dil:** Yasak kalıp, genel övgü, yapay faydacı cümle yok mu? Cümle uzunlukları değişiyor mu?
5. **Evre ve CTA:** Hangi seyahat evresine yazıyor? Tek ana CTA var mı, baskısız mı?
6. **SEO:** Başlık 50–60, açıklama 140–160, anahtar kelime doğal, 3+ iç bağlantı, 3–4 SSS.
7. **Bağlantılar:** Hepsi var olan adrese gidiyor mu?
8. **Doğrulama:** Emin olunmayan bir konu varsa yazıdan çıktı mı, soru listesine eklendi mi?
