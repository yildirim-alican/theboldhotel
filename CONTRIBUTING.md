# Contributing

This repository is the source of The Bold Hotel Şişli website. Contributions are made by the hotel's project team; the rules below keep `main` releasable.

## Workflow

- `main` always builds. Small, focused commits go straight to `main`, and new work starts only after CI is green. Use a short-lived branch and a pull request (`feature/…`, `fix/…`, `docs/…`) for larger or riskier changes.
- Commit messages follow [Conventional Commits](https://www.conventionalcommits.org): `feat(frontend): …`, `fix(backend): …`, `docs: …`, `chore(ci): …`. Subject up to 72 characters, imperative mood, one logical change per commit.
- Commits use the author's GitHub noreply address. Generated files (`dist/`, `src/data/generated/`) and secrets are never committed.

## Before you push

- [ ] `cd frontend && npm run build` passes (all quality gates)
- [ ] If the backend changed: PHP lint and `php backend/tests/run.php`; if the `site.json` schema changed, the panel export and a migration are updated in the same change
- [ ] New colours, spacing, radii and shadows live only in `styles/tokens.css`
- [ ] New user-facing text is in `i18n/ui.ts` or `data/seed/`, in Turkish and English together
- [ ] Checked at 375 / 768 / 1280 px in both languages; content is visible with JavaScript off
- [ ] Copy follows [docs/icerik.md](docs/icerik.md) and matches [docs/otel-bilgileri.md](docs/otel-bilgileri.md); no unverified hotel facts; new venues are in `venues.json`; new images have a `credit`
- [ ] Docs are updated when a decision or rule changes

Full guide (Turkish): [docs/gelistirme.md](docs/gelistirme.md).

## Hotel facts

Facts about the hotel (rooms, services, distances) are added only after the hotel confirms them. The source of truth is [docs/otel-bilgileri.md](docs/otel-bilgileri.md); open questions are tracked in [docs/otel-dogrulama-listesi.md](docs/otel-dogrulama-listesi.md).
