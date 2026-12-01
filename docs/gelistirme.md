# Geliştirme kılavuzu

## Gereksinimler

- Node 22+ (ön yüz için başka bir şey gerekmez; içerik `frontend/src/data/seed/` içindedir)
- Tam yığın için: Docker Desktop (PHP, MySQL, phpMyAdmin)
- Backend testleri için: PHP 8.2+

## Ön yüz

```bash
cd frontend
npm ci
npm run dev        # http://localhost:4321
npm run build      # derleme + tüm kalite kapıları (biri düşerse çıkış kodu 1)
npm run preview
```

| Komut | Ne yapar |
|---|---|
| `npm run build:only` | Yalnızca `astro build` (kapısız) |
| `npm run check:seo` | Yalnızca SEO kontrolü |
| `npm run map:build` | Konum haritasını OpenStreetMap'ten üretir (`src/data/map-geo.json`) |
| `npm run media:build` / `media:rebuild` | Medya varyantlarını üretir ([medya.md](medya.md)) |
| `npm run fetch:content` | Paneldeki içeriği çeker (CI/üretim; yoksa `seed` kullanılır) |
| `npm run crawl:legacy` | Eski site URL envanteri (`legacy/`, depoya girmez) |

## Tam yığın (panel + PHP + MySQL)

```bash
cd frontend && npm run build && cd ..
node ops/deploy/render-htaccess.mjs - frontend/dist/.htaccess --dev
docker compose up -d --build
docker compose exec php php bin/migrate.php
docker compose exec php php bin/import-seed.php /seed
docker compose exec php php bin/create-user.php you@example.test "Ad Soyad" admin
```

Site `http://localhost:8080`, panel `http://localhost:8080/admin` (ilk girişte TOTP kurulumu), phpMyAdmin `:8081`, gelen e-postalar (mailpit) `:8025`. `docker-compose.yml` değerleri yalnızca yereldir; üretim değerleri `backend/.env.example` şablonundan üretilir ve depoya girmez.

## Kalite kapıları

`npm run build` sırayla şunları çalıştırır: `astro build` → `check-design` → `check-contrast` → `check-seo` → `check-hreflang` → `check-llms`.

| Kapı | Kontrol |
|---|---|
| `check-design` | Token dışı renk (hex/rgb/hsl), `!important`, sabit px köşe yarıçapı ve token'sız gölge hatadır; tanımsız sınıf adları uyarıdır |
| `check-contrast` | Metin/zemin çiftleri WCAG AA (≥ 4.5:1; büyük metin ve form kenarlığı ≥ 3:1) |
| `check-seo` | title 50–60, description 140–160 karakter; tek H1; canonical; `og:image`; `img` için alt/width/height; iframe title; JSON-LD; yasak bağlantılar |
| `check-hreflang` | Dil alternatifleri %100 karşılıklı |
| `check-llms` | `llms.txt` ve `llms-full.txt` geçerli |

CI ayrıca iç bağlantıları (lychee) ve Lighthouse bütçesini denetler: mobil, 4 sayfa (anasayfa TR/EN, Deluxe Jacuzzi Suit, Konum), 2 koşu. **Hata:** erişilebilirlik, en iyi uygulamalar, SEO ≥ 0.95 ve CLS ≤ 0.05. **Uyarı (geçici):** performans ≥ 0.9, LCP ≤ 2.5 sn, TBT ≤ 200 ms.

> `title` ve `description` düzenlerken sınırları aşmak build'i düşürür; her metin değişikliğinden sonra `npm run build` çalıştırın.

## Backend testleri

```bash
php backend/tests/run.php     # veritabanı gerekmez
php backend/tests/db.php      # veritabanı gerekir
```

## Çalışma düzeni

- `main` her zaman derlenebilir. Küçük commit'ler doğrudan `main`'e gider; her push'tan sonra CI yeşil olmadan yeni iş başlamaz. Büyük ya da riskli değişiklikte kısa ömürlü dal ve PR kullanılır (`feature/…`, `fix/…`, `docs/…`).
- Commit biçimi [Conventional Commits](https://www.conventionalcommits.org): `feat(frontend): …`, `fix(backend): …`, `docs: …`, `chore(ci): …`. Başlık en çok 72 karakter, emir kipi; bir commit tek mantıksal değişiklik.
- Commit yazarı GitHub noreply e-postasıdır. Üretilmiş dosyalar (`dist/`, `src/data/generated/`) ve sırlar commit edilmez.
- Windows'ta CRLF uyarısı için `git config core.autocrlf input`.

## Değişiklik kontrol listesi

- [ ] `cd frontend && npm run build` yeşil
- [ ] Backend'e dokunulduysa PHP lint ve `php backend/tests/run.php`; `site.json` şeması değiştiyse panel dışa aktarımı ve migration güncel
- [ ] Yeni renk, boşluk, yarıçap ya da gölge yalnızca `styles/tokens.css` içinde
- [ ] Yeni kullanıcı metni `i18n/ui.ts` ya da `data/seed/` içinde; TR ve EN birlikte
- [ ] 375 / 768 / 1280 px ve TR + EN görsel kontrol; JavaScript kapalıyken içerik görünüyor
- [ ] Metin [içerik ilkelerine](icerik.md) ve [otel bilgilerine](otel-bilgileri.md) uyuyor; yeni mekân `venues.json` içinde; yeni görselin `credit` alanı dolu
- [ ] Karar ya da kural değiştiyse ilgili belge güncellendi

## Sık karşılaşılan durumlar

| Belirti | Çözüm |
|---|---|
| Build SEO kapısında düşüyor | title/description uzunluğunu kontrol edin |
| Kontrast hatası | Yeni çifti `scripts/check-contrast.mjs` listesine ekleyip AA sağlayın |
| Overpass 429/502 | `map:build` yeniden dener |
| `media:build` kaynak dosyaları bulamıyor | Ham fotoğraflar depoda yok; bkz. [medya.md](medya.md) |

## Belge politikası

Belgeler `docs/` altında konuya göre tutulur ([dizin](README.md)); karar ya da kural değişince ilgili belge aynı değişiklikte güncellenir. Eski plan ve denetim belgelerinin tam metinleri git geçmişinde ve `docs-arsiv-2026-11-30` etiketinde durur:

```bash
git show docs-arsiv-2026-11-30:docs/master-plan.md   # tek dosya
git checkout docs-arsiv-2026-11-30 -- docs/          # klasörün tamamı
```
