# Katkı rehberi

## Dal ve commit
- `main` her zaman derlenebilir ve yayınlanabilir durumdadır; doğrudan değil, dal + PR ile değişir.
- Dal adı: `feature/<konu>`, `fix/<konu>`, `docs/<konu>`, `chore/<konu>`.
- Commit biçimi [Conventional Commits](https://www.conventionalcommits.org/): `feat(frontend): …`, `fix(backend): …`, `docs: …`, `chore(ci): …`. Başlık ≤ 72 karakter, emir kipi, ayrıntı gövdede.
- Bir commit = bir mantıksal değişiklik. Üretilmiş dosyalar (`dist/`, `src/data/generated/`) ve sırlar commit edilmez.

## PR öncesi kontrol listesi
- [ ] `cd frontend && npm run build` yeşil (tasarım, kontrast, SEO, hreflang, llms).
- [ ] Backend'e dokunduysa: `find backend -name '*.php' -exec php -l {} \;` ve `php backend/tests/run.php`.
- [ ] Yeni renk/boşluk/yarıçap/gölge **yalnızca** `styles/tokens.css`'te; bileşenlerde `var(--…)` (bkz. [geliştirici notları](docs/gelistirici-notlari.md)).
- [ ] Yeni kullanıcı metni `i18n/ui.ts` veya `data/seed/`'e eklendi; şablona gömülü `tr ? … : …` yalnızca istisnai.
- [ ] 375 / 768 / 1280 px ve TR + EN görsel kontrol; JS kapalıyken içerik görünüyor; `prefers-reduced-motion` saygılı.
- [ ] Metin [ses tonu](docs/ses-tonu.md) kurallarına uyuyor; doğrulanmamış bilgi yazılmadı.
- [ ] Davranış/tasarım kuralı değiştiyse ilgili belge güncellendi.

## Güvenlik
Sır, anahtar, parola veya kişisel veri commit etmeyin. Güvenlik açığı bulursanız herkese açık issue yerine depo sahibine doğrudan bildirin.
