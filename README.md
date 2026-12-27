# Universal AdSense Kit v3.2.1

Production-hardened WordPress plugin & bundled **AdVantage Press** theme (`v3.2.1`) for editorial sites, technical SEO, multilingual publishing (10 languages + RTL), privacy-first Google AdSense readiness audits, safe 3-stage cleanup, and independent 6-operator workflows.

- **Plugin & Theme Version:** `3.2.1` (`UASK_VERSION = '3.2.1'`, `AP_THEME_VERSION = '3.2.1'`)
- **Minimum Declared Requirements:** WordPress `6.0+`, PHP `7.4+` (tested locally on PHP `8.3.37` + WordPress `7.1.5` + MariaDB `10.4.32`)
- **MU Runtime Size:** `84,245` bytes (under `90,000` strict threshold / `102,400` hard cap)
- **Author:** Abid Ali ([abidalidev.com](https://abidalidev.com)) · [GitHub](https://github.com/abidalidevv/universal-Adsense-kit)

## Hard Safety Locks (Preserved on Every Release)

- `UASK_AI_Writer::default_api_keys()` intentionally empty (zero bundled credentials).
- `cookie_notice = 0`, `use_google_cmp = 1` (Official Google AdSense CMP only).
- `show_hero = 0`, `auto_webp_upload = 0`, `auto_image_alt = 0` by default.
- `15`-article depth check stays `ADVISORY`; owner strategy (`30`–`42` eligible posts × `>= 1,400` words) is reported separately.
- Hard `100%` readiness cap blocks false `100%` when critical findings, stale/unknown checks, or incomplete coverage exist.
- Optional AI API keys are stored only in WordPress DB options — never copied to browser storage or public HTML.

## Core Architecture (Stage-Separated)

| Layer | Files |
|---|---|
| **Core Runtime (Stage 3 MU compatible)** | `universal-adsense-kit.php`, `class-adsense-seo.php`, `class-languages.php`, `class-indexing.php`, `class-contact-form.php`, `class-cleanup.php`, `class-cleanup-files.php`, `class-cleanup-review.php` |
| **Stage 1 Setup & Starters (`11` entries)** | `class-setup-wizard.php`, `class-autopilot.php`, `class-branding-generator.php`, `class-niche-blueprints.php`, `class-theme-installer.php`, `class-hybrid-starters.php` (5 accessible zero-JS/vanilla tools incl. 180L garden bed & electricity calculator), `data-icons.php`, `bundled/advantage-press.zip`, `assets/admin.js` |
| **Stage 2 Audit, Editorial, AI & Tools (`26` entries)** | `class-ai-writer.php`, `class-ai-settings.php`, `class-ai-scanner.php`, `class-article-writer.php`, `class-contribution.php`, `class-post-quality-metabox.php`, `class-similarity.php`, `data-niche-profiles.php`, `class-site-profile.php`, `class-topic-planner.php`, `class-trust-pages.php`, `class-media-tools.php`, `class-readiness-audit.php`, `class-readiness-report.php`, `class-maintenance-planner.php`, `class-independence-tools.php`, `class-audit-probes.php`, `class-audit-evidence.php`, `class-precheck-crawler.php`, `class-content-ops.php`, `class-deep-health.php` |
| **Bundled Theme (`advantage-press`)** | 16 WCAG AA palettes, 9 zero-CDN system font stacks (incl. local Urdu/Arabic Naskh fallback), 15 headers, 12 footers, 6 skins, 6 single-article layouts, 5 archive layouts, 4 reading widths, 4 type scales, zero-JS `.uask-chart` styles |

## Build & Local Verification

```powershell
php -l build-zips.php
php build-zips.php
php -n -d zend.assertions=1 -d assert.exception=1 tests/ml-no-mbstring.php
php -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php
```

See [roadmap.md](roadmap.md) and [dist/UPDATE-REPORT-v3.2.1.md](dist/UPDATE-REPORT-v3.2.1.md) for the full requirement-by-requirement audit matrix, SHA-256 hashes, and remaining live-hosting test items.

> **Important:** Local automated checks cannot predict Google AdSense approval decisions. Always run a real staging site test before deploying to live domains.
