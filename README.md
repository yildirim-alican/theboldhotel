# The Bold Hotel Şişli — website and control panel

[![CI](https://github.com/yildirim-alican/theboldhotel/actions/workflows/ci.yml/badge.svg)](https://github.com/yildirim-alican/theboldhotel/actions/workflows/ci.yml)
[![Pages](https://github.com/yildirim-alican/theboldhotel/actions/workflows/pages.yml/badge.svg)](https://github.com/yildirim-alican/theboldhotel/actions/workflows/pages.yml)

A fast, accessible, bilingual (Turkish + English) website for a 36-room hotel in Mecidiyeköy, Istanbul, with a PHP/MySQL control panel that manages content, SEO metadata, redirects, booking requests and channel availability. The site is built as static HTML and is written to be read well by search engines and AI answer engines.

**Live preview:** <https://yildirim-alican.github.io/theboldhotel/> (`noindex`; the panel and `/api` endpoints exist only in production, so booking forms do not submit in the preview.)

<p>
  <img src="docs/img/home-desktop.webp" alt="Home page, desktop" width="62%">
  <img src="docs/img/home-mobile.webp" alt="Home page, mobile" width="22%">
</p>
<p>
  <img src="docs/img/room-desktop.webp" alt="Room page: Deluxe Jacuzzi Suit" width="62%">
</p>

## Features

- **Static first.** Pre-rendered Astro pages; all content is visible with JavaScript disabled. One small Preact island handles the booking flow.
- **Bilingual.** Turkish and English with complete `hreflang` reciprocity; more languages are staged behind a review flow.
- **Search and answer-engine ready.** JSON-LD (`Hotel`, `HotelRoom`, `FAQPage`, `BlogPosting`, `BreadcrumbList`), `speakable`, sitemap, and generated `llms.txt` / `llms-full.txt`.
- **Booking with graceful degradation.** Live availability from the hotel management system when healthy, a cached view when it is not, and a request form when neither is available. Availability is never guessed.
- **Control panel.** PHP 8.2 + MySQL, 2FA (TOTP), content and room editing, blog, places and landmarks, media, redirects, leads, integrations, and a one-click **Publish** that triggers a CI build and atomic deploy.
- **Design system.** Token-driven CSS with cascade layers, WCAG AA contrast, a restrained gold accent, and a calm motion language (scroll-driven reveals, document view transitions, hover only on pointer devices) that respects `prefers-reduced-motion`.
- **Media pipeline.** 8K sources are turned into AVIF/WebP/JPEG variants with stripped metadata and per-image licence credits.
- **Quality gates.** One command builds the site and enforces design lint, contrast, SEO limits, `hreflang` and `llms.txt` validity; CI adds link checking and a Lighthouse budget.
- **Local guide.** An interactive map and an "Istanbul, where to?" section with walking distances computed from OpenStreetMap.

## Tech stack

| Layer | Technology |
|---|---|
| Front end | Astro 7, Preact (booking island only), plain CSS (layered, token-based) |
| Panel and API | PHP 8.2+ (no Composer), MySQL 8 |
| Tooling | Node 22+, GitHub Actions (CI, preview), FTP release package, Apache `.htaccess`, Docker (local full stack) |
| Design | "Konak": stone surfaces, marble green, a single gold accent; Fraunces + Instrument Sans |

## Getting started

Requires Node 22+. Content for development comes from `frontend/src/data/seed/`, so nothing else is needed for the front end.

```bash
cd frontend
npm ci
npm run dev        # http://localhost:4321
npm run build      # build + all quality gates
npm run preview
```

Full stack (panel, PHP, MySQL) with Docker Desktop:

```bash
cd frontend && npm run build && cd ..
node ops/deploy/render-htaccess.mjs - frontend/dist/.htaccess --dev
docker compose up -d --build
docker compose exec php php bin/migrate.php
docker compose exec php php bin/import-seed.php /seed
docker compose exec php php bin/create-user.php you@example.test "Your Name" admin
```

The site is at <http://localhost:8080> and the panel at `/admin`.

## Releasing

The panel does not build the site. `npm run paket` (in `frontend/`) produces an FTP-ready folder and zip under `release/`; see [docs/dagitim.md](docs/dagitim.md).

## Repository layout

```
frontend/   Astro site: src/{layouts,templates,components,islands,motion,lib,i18n,data,styles}, scripts/
backend/    PHP panel and API: src/, templates/, migrations/, bin/, cron/, tests/
ops/        .htaccess template, FTP release package, Pages adapter, Lighthouse budget, Docker
.github/    CI, Pages preview, PR and issue templates
docs/       Detailed documentation (Turkish)
```

## Quality gates

`npm run build` runs `astro build`, then `check-design`, `check-contrast`, `check-seo`, `check-hreflang` and `check-llms`; any failure exits non-zero. CI also runs PHP lint and tests, an internal link check and Lighthouse on four mobile pages.

```bash
php backend/tests/run.php   # backend tests (no database needed)
```

## Deployment

`main` is always releasable. Pushes to `main` publish the preview to GitHub Pages. Production is released with the FTP package and rolled back by uploading the previous one. See [docs/dagitim.md](docs/dagitim.md).

## Documentation

The detailed documentation is in Turkish and lives in [docs/](docs/README.md): architecture, development guide, content and SEO rules, verified hotel facts, media pipeline, integrations, deployment and roadmap.

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md).

## License

Source code and all brand assets (logo, photographs, copy) belong to The Bold Hotel Şişli. All rights reserved; see [LICENSE](LICENSE). Map data © OpenStreetMap contributors (ODbL). City photographs carry their own open licences and are credited on the site.
