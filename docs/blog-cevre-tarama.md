# Çevre taraması: blog için yer listesi ve içerik güçlendirme yöntemi

Tarih: 2026-11-30. Kaynak: OpenStreetMap koordinatları (otelin koordinatından 1,5–3 km yarıçap) ve otelin verdiği isimler. Süre = kuş uçuşu mesafe × 1,25 ÷ 80 m/dk, en az 2 dakika (diğer yazılardaki yöntemle aynı). **Google puanı, yorum sayısı ve çalışma saatleri taranamadı**; bunlar aşağıda “doğrulama bekliyor” olarak işaretli.

## 1. Gruplanmış liste

### Market (yürüyerek 2–12 dk) — yayında: günlük ihtiyaçlar rehberi
Migros 2, A101 2, Şok 2, BİM 7, CarrefourSA 8, Macrocenter 11 dk. Ayrıca Migros Jet (~8), ikinci Migros (~8), Bonveno (~3).

### Eczane (2–3 dk)
Mecidiyeköy Eczanesi, Aslan Eczanesi, Özcan Eczanesi (2 dk). Çevrede 100’ün üzerinde eczane kaydı var; nöbetçi listesi İstanbul Eczacı Odası’ndan.

### Banka ve ATM
Akbank 2, Garanti 3, QNB 4, Halkbank 5, Vakıfbank 5, Yapı Kredi 5, TEB 6, İş Bankası 7, Denizbank 8, Ziraat 12 dk. En yakın ATM ~4 dk.

### Yemek (yayında: nerede yenir rehberi)
- **Otelin verdiği:** Pizzabulls, Terra Pizza, Tavuk Dünyası, Kebab-ci Mecidiyeköy, Mapitaly (İtalyan). Mesafe doğrulama bekliyor (haritada bulunamadı); yazıda süre verilmedi.
- **Haritadan bulunanlar:** Bomba Döner 2, Suat Usta Mersin Tantuni 2, Sarıyer Börek 2, Kartal Közde Döner 5, Burger King 6, Popeyes 6, Hacıbaşar Kebap 6, Trattoria Carbonara 7, BigChefs 8, Subway 10, Mado 13, Köfteci Ramiz 17.
- **Sahra Uygur:** Web aramasına göre Rumelihisarı’nda (Baltalimanı Hisar Cad. 1). Mecidiyeköy’de şubesi bulunamadı; **yakın diye yazılmadı**. Kullanıcıdan teyit bekliyor.

### Kafe ve tatlı
Kahve Dünyası 2, Melita Pastanesi 2, Yücel Simit 3, Murat Muhallebicisi 4, Starbucks 14, Espressolab 15 dk.

### Müze, saray, tarihî yer (yayında: müzeler rehberi; kuş uçuşu km)
Atatürk Müzesi (Şişli) 1,7; Ihlamur Kasırları 1,9; Bomontiada 1,9; Yıldız Sarayı 2,2; Askerî Müze 2,4; Yıldız Parkı 2,8. Diğer OSM kayıtları (doğrulanmadı, yazıya alınmadı): Ara Güler Müzesi, Şale Köşkü, Saray Tiyatrosu ve Sahne Sanatları Müzesi, Edebiyat Müzesi, Şehir Müzesi, Açık Hava Müzesi, Kâğıthane Belediyesi Şehir Müzesi.

### Sağlık ve diğer
Aksoy Hastanesi (~3), Çevre Hastanesi (~3), İstanbul Tıp Merkezi (~5). Bu yerler sağlık rehberine alınmadı: otel tıbbi hizmet vermiyor ve hastane önerisi doğrulama gerektiriyor. Sinema: Paribu Cineverse Trump (~10), Cevahir (~14). Tiyatro: Pray Tiyatro – ADT Sahne (~6). Doğrulama bekliyor.

## 2. Doğrulama bekleyenler

1. Pizzabulls, Terra Pizza, Tavuk Dünyası, Kebab-ci Mecidiyeköy, Mapitaly: adres ve yürüme süresi.
2. Sahra Uygur: Mecidiyeköy’de şubesi var mı?
3. Google’da puanı ve yorumu güçlü yerler (restoran, kafe, müze). Google Haritalar’da 4,3 üzeri ve 500+ yorumlu 10–15 yerin adı yazılırsa “öne çıkan yerler” rehberi çıkarılır.
4. Gitmeden önce hangi işletme kapanmış, taşınmış? OSM verisi eski olabilir.

## 3. İçerik güçlendirme yöntemi

Amaç: seyahat araştırması yapan birinin arama sonuçlarında otele ulaşmadan **önce** otelin çevresini ilk elden görmesi.

1. **Tara:** Her ay haritadan yarıçap taraması; yeni açılan, kapanan ve taşınan yerleri not et.
2. **Grupla:** Yeme-içme, günlük ihtiyaç, kültür, sağlık, ulaşım. Her grup bir köşe taşı yazı; grup içinde ikinci düzey yazılar.
3. **Doğrula:** Her yer için ad, mesafe ve güncel durum; puan ve yorum için Google Haritalar. Doğrulanmayan yer yazıya girmez.
4. **Yaz:** Yer listesi değil, durum odaklı yazı: “gece geç saatte aç kaldım”, “ilaç gerekti”, “müzeye gidecek yarım günüm var”. Her yazıda 3+ iç bağlantı, 3–4 SSS, tek CTA.
5. **Bağla:** Çevre yazıları oda ve rezervasyon yazılarına; hasta, vize ve iş yazıları çevre yazılarına bağlanır.
6. **Ölç:** Search Console’da küme başına gösterim; tıklama ve oda sayfasına geçiş. İlk 3 ayda ilk 20’ye girmeyen yazı başlığı ve ilk paragrafıyla yeniden yazılır.
7. **Yenile:** Üç ayda bir mesafe ve işletme listesi güncellenir; `modified` yalnızca gerçek değişiklikte değişir.

## 4. Sıradaki yazı adayları (doğrulama gelince)

| Yazı | Bağımlılık |
|---|---|
| Öne çıkan restoran ve kafeler (Google puanına göre) | Puan ve yorum verisi |
| Kahvaltı ve brunch: otelin çevresinde | Mekân adları |
| Sinema, tiyatro ve gösteri akşamı | Sahne ve sinema doğrulaması |
| Nişantaşı ve Şişli: çarşı, butik, kafe yarım günü | Mesafe ve rota doğrulaması |
| Kısa mesafeli gün gezileri | Ulaşım süreleri |
