# The Bold Hotel Şişli — web sitesi ve yönetim paneli

Mecidiyeköy'deki 36 odalı otel için geliştirdiğim iki dilli (TR/EN) web sitesi ve kendi PHP/MySQL panelim. Site statik HTML olarak derleniyor; talep formu, müsaitlik, yönlendirme ve panel küçük bir PHP uygulamasında çalışıyor.

**Önizleme:** <https://yildirim-alican.github.io/theboldhotel/> (`noindex`; panel ve `/api` olmadığı için formlar gönderilmez)

<p>
  <img src="docs/img/home-desktop.webp" alt="Ana sayfa, masaüstü" width="62%">
  <img src="docs/img/home-mobile.webp" alt="Ana sayfa, mobil" width="22%">
</p>

## Teknolojiler

| Katman | Kullandığım |
|---|---|
| Ön yüz | Astro 7, tek Preact adası (rezervasyon), saf CSS (katmanlı, token tabanlı) |
| Panel ve API | PHP 8.2+ (Composer yok), MySQL 8 |
| Yayın | FTP paketi, Apache `.htaccess` |
| Geliştirme | Node 22+, Docker, GitHub Actions (denetim ve önizleme) |

## Hızlı başlangıç

```bash
cd frontend
npm ci
npm run dev      # http://localhost:4321
npm run build    # derleme + kalite kapıları
npm run paket    # FTP ile yüklenecek yayın paketi
```

Panel ve veritabanıyla birlikte yerelde: `npm run yerel`, sonra <http://localhost:4321/admin>. Ayrıntı: [docs/gelistirme.md](docs/gelistirme.md).

## Depo düzeni

```
frontend/   Astro sitesi
backend/    Panel ve API: src/, templates/, migrations/, bin/, cron/, tests/
ops/        .htaccess şablonu, yayın paketi, önizleme uyarlayıcı, Docker
docs/       Belgeler
```

## Belgeler

Tüm belgelerin dizini: [docs/README.md](docs/README.md). Katkı kuralları: [CONTRIBUTING.md](CONTRIBUTING.md). Güvenlik bildirimi: [SECURITY.md](SECURITY.md).

## Lisans

Kaynak kodu ve marka varlıkları (logo, fotoğraf, metin) The Bold Hotel Şişli'ye aittir; bkz. [LICENSE](LICENSE). Harita verisi © OpenStreetMap katkıda bulunanlar (ODbL). Şehir fotoğraflarının kendi açık lisansları sitede gösterilir.
