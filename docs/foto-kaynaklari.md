# İstanbul fotoğraf kaynakları ve lisansları

"İstanbul'da nereye?" karolarındaki fotoğraflar **Wikimedia Commons**'tan, açık lisansla alınmıştır. CC0 ve kamu malı (PD) görsellerde atıf gerekmez; CC BY / CC BY-SA görsellerde **yazar, lisans ve kaynak bağlantısı** gösterilmelidir (sitede "Fotoğraf kredileri" bölümünde otomatik listelenir). CC BY-SA görseller değiştirilmeden (yalnızca kırpma/yeniden boyutlandırma) kullanılır; bu görselin kendisi aynı lisansla paylaşılabilir kalır.

| Nokta | Yazar | Lisans | Kaynak |
|---|---|---|---|
| Zorlu Center | Ilya saffarian Tousi | CC0 | [Commons](https://commons.wikimedia.org/wiki/File:Zorlu_Center_night.jpg) |
| Cevahir AVM | Jwslubbock | CC BY-SA 4.0 | [Commons](https://commons.wikimedia.org/wiki/File:Istanbul_photos_by_J.Lubbock_2015_497.jpg) |
| Nişantaşı | Metuboy | CC BY-SA 4.0 | [Commons](https://commons.wikimedia.org/wiki/File:Ni%C5%9Fanta%C5%9F%C4%B1.jpg) |
| Taksim ve İstiklal | Zumrasha | Public domain | [Commons](https://commons.wikimedia.org/wiki/File:Istiklal_busy_afternoon.JPG) |
| Ayasofya | دانقولا at Persian Wikinews | Public domain | [Commons](https://commons.wikimedia.org/wiki/File:Hagia_Sophia_by_Danghula.JPG) |
| Topkapı Sarayı | Diego Delso | CC BY-SA 4.0 | [Commons](https://commons.wikimedia.org/wiki/File:Palacio_de_Topkap%C4%B1,_Estambul,_Turqu%C3%ADa,_2024-09-30,_DD_64.jpg) |
| Kapalıçarşı | Nicolas Vigier | CC0 | [Commons](https://commons.wikimedia.org/wiki/File:Grand_Bazaar_(Istanbul).jpg) |
| Yerebatan Sarnıcı | Joseolgon | CC BY 4.0 | [Commons](https://commons.wikimedia.org/wiki/File:Basilica_Cistern_in_2026_07.jpg) |
| Galata Kulesi | xxoktayxx | CC0 | [Commons](https://commons.wikimedia.org/wiki/File:Galata_tower_view.jpg) |
| Dolmabahçe Sarayı | Julian Lupyan | CC0 | [Commons](https://commons.wikimedia.org/wiki/File:Atrium_of_the_Crystal_Staircase,_Dolmabah%C3%A7e_Palace,_Istanbul.jpg) |
| Kız Kulesi | Hamdigumus | CC0 | [Commons](https://commons.wikimedia.org/wiki/File:G%C3%BCnbat%C4%B1m%C4%B1_ve_K%C4%B1z_Kulesi.jpg) |
| Boğaz Köprüsü | Huseyinakbas63 | CC BY-SA 4.0 | [Commons](https://commons.wikimedia.org/wiki/File:HCA_2764.jpg) |
| Ortaköy | Moataz1997 | CC BY-SA 4.0 | [Commons](https://commons.wikimedia.org/wiki/File:Ortak%C3%B6y_Mosque,_Istanbul_2019.jpg) |
| Kadıköy ve Moda | Tarikkaanmuslu | CC BY-SA 4.0 | [Commons](https://commons.wikimedia.org/wiki/File:Sehir_Hatlari_ferry_Kadikoy_on_the_Bosphorus,_Istanbul_-_Tarik_Kaan_Muslu.jpg) |
| Trump Towers | Mister No | CC BY 3.0 | [Commons](https://commons.wikimedia.org/wiki/File:%C5%9Ei%C5%9Fli_-_panoramio.jpg) |
| MetroCity | CeeGee | CC BY-SA 4.0 | [Commons](https://commons.wikimedia.org/wiki/File:MetroCityTower.JPG) |
| Levent iş merkezleri | Maurice Flesier | CC BY-SA 4.0 | [Commons](https://commons.wikimedia.org/wiki/File:Levent_Business_Center_from_Zincirlikuyu_Cemetery.jpg) |

## Yenileme
Görseller `frontend/media-source/city/` altındadır (depoya girmez); `src/data/seed/media.json` kayıtlarındaki `credit` alanı kaynaktır. Yeni görsel eklerken yalnızca CC0 / PD ya da atıfla kullanılabilen lisansları seçin, `credit` alanını doldurun ve `npm run media:build` çalıştırın.


Not: Astoria için Commons'ta kullanılabilir bir fotoğraf bulunamadı; karoda marka illüstrasyonu kullanılır. Kanyon aranmış, ilgili fotoğraf bulunamadığı için eklenmemiştir.

- **Astoria** (`ist-astoria`): otel tarafından sağlanan fotoğraf; fotoğrafçı adı bilinmediği için kutuda etiket gösterilmez. Etiketlerde yalnızca fotoğrafçı adı yazılır (lisans türü yazılmaz).

## Hero video klipleri (Wikimedia Commons, CC BY-SA 4.0)

Ana sayfa hero'sunda otelin lobi fotoğrafı her zaman altta kalır; 3,5 sn sonra İstanbul klipleri sırayla çapraz geçişle oynar (`src/motion/hero-clips.ts`, veri: `src/data/hero-clips.json`). Azaltılmış hareket, veri tasarrufu ve 2G bağlantıda klip hiç indirilmez.

| Klip | Kaynak dosya | Telif sahibi | Kesit |
|---|---|---|---|
| Ayasofya (havadan) | Die Hagia Sophia in Istanbul.webm | ZDF/Terra X | 29–37 sn; sol üst kanal logosu kırpıldı |
| Kız Kulesi | Maiden's tower Kız Kulesi Istanbul.webm | Jwslubbock | 0,5–8,5 sn |
| Boğaz, vapur (gün) | Istanbul 02.ogv | Mostafameraji | 1,5–9,5 sn |
| Boğaz, vapur (akşam) | Istanbul 03.ogv | Mostafameraji | 3–11 sn |

Dönüştürme (ffmpeg): 15 kare/sn, 1024×576, sessiz, 8 sn; WebM (VP9, ~300–430 KB) ve MP4 (H.264, ~270–780 KB) yedek. Ham videolar `frontend/media-source/video/` altında, depoya girmez. Klibin sağ üstündeki etiket yalnızca telif sahibinin adını gösterir ve Commons sayfasına bağlanır.
