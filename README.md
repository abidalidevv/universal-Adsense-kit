# Universal AdSense & Site Setup Kit (`v2.2.1` — `abidalidev.com`)

**Author:** Abid Ali ([abidalidev.com](https://abidalidev.com)) · **GitHub:** [abidalidevv/universal-Adsense-kit](https://github.com/abidalidevv/universal-Adsense-kit)

All-in-one 1-ZIP WordPress setup, content ops, SEO/AIO/LLM discovery, image optimization, and AdSense readiness kit with bundled **AdVantage Press** theme and 3-stage post-setup cleanup.

- **Full Interactive System Documentation:** Open [`documentation.html`](documentation.html) in a browser.
- **Illustrated Roman Urdu Walkthrough:** Open [`dist/SETUP-GUIDE-ROMAN-URDU.html`](dist/SETUP-GUIDE-ROMAN-URDU.html) in a browser.
- **Standalone 3-Model Detector Companion:** See [`uask-ai-detector/README.md`](uask-ai-detector/README.md).

---

## Quick Feature Map

1. **6-Step Setup Studio (`includes/class-setup-wizard.php`)**
   - Installs/activates bundled `AdVantage Press` (optional child theme or keeps external theme such as GeneratePress/Astra cleanly).
   - Compound domain splitter (`simplymealideas.site` -> `Simply Meal Ideas`), author Title-Case normalizer, 10 AdSense-supported languages, 6 logo styles x 161 SVG icons + PNG generator.
   - 6 visual skins, 4 home layouts, 15 headers, 12 footers, 14 niche blueprints x 3 structural variants, 8 legal/trust pages, empty-category nav protection, optional Step 6 Webmaster/GA4 fields (GSC, Bing, GA4), and mutex-guarded companion plugin installer.
2. **AI Writing, Scanning & API Stack (`class-ai-writer.php`, `class-article-writer.php`, `class-ai-scanner.php`, `class-ai-settings.php`)**
   - Supports Cerebras, OpenRouter (`openrouter/free`), Groq (live `/models` discovery), Google Gemini, and OpenAI with 25s failover budgets and auto-key rotation.
   - Topic-relevance scored internal linking (category + keyword overlap), `[VERIFY]` / `[ADD YOUR OWN]` pre-publish placeholder guard (editor + scheduled transition hook), chunk resume state, offline stylometry, Browser ONNX (`Transformers.js`), and optional self-hosted Colab/Docker 3-model `/scan` proxy.
3. **Content Ops, Readiness Audit & DeepScan Health (`class-content-ops.php`, `class-readiness-audit.php`, `class-precheck-crawler.php`, `class-deep-health.php`)**
   - Niche risk tier monitor (with category inference fallback on legacy sites), Auto-Stagger draft scheduler, Thin-Post Consolidator -> 301 redirects (`uask_redirects_301`).
   - 27+ Readiness Audit checks with 3 status pills (`PASS`, `ADVISORY`, `FIX`), live `/llms.txt` override conflict detector, 5-bucket forensic export (JSON/Markdown), 2s-capped loopback bot parity probes with 6s/4s cumulative wall-clock guards & transient caches, chunked orphan/link/mixed-content/hidden-CSS crawler, and **DeepScan Health Monitor** (`uask-deep-health`) with background WP-Cron + chunked progress bar, 0–100 health score, major issues table, and live scan logs.
4. **Core SEO, AIO, LLMs, Media & Indexing (`class-adsense-seo.php`, `class-indexing.php`, `class-contact-form.php`, `class-languages.php`)**
   - Virtual `/ads.txt` (once Publisher ID is saved), `/{indexnow_key}.txt`, `/llms.txt` Markdown index, `robots.txt` (`Mediapartners-Google Allow: /`, `Sitemap:`, `# LLMs Directory:`), GSC/Bing/Pinterest/Yandex verification meta + GA4, lightweight 404 Monitor -> 1-Click 301 Redirect (`uask_404_log`, `autoload = false`), JSON-LD `@graph` (`Organization`, `WebSite`, `BlogPosting`, `BreadcrumbList`, `ProfilePage`, optional `FAQPage`), Google Consent Mode v2 (`default denied`) + Official AdSense CMP mode.
   - Optional Auto-WebP and Auto-ALT start off on new sites. WebP aims for 100 KB and 1200 px. Originals remain on disk for recovery. Review storage usage and sensitive metadata. Auto-ALT preserves explicit empty attributes and uses UTF-8 safe text.
   - Before review, open AdSense Audit, check the manual list and run DeepScan. Keep the tab open if automatic WP-Cron is disabled. The kit score excludes advisories and cannot predict approval. On path-based installations, check domain-root ads.txt separately.
   - Non-blocking WebSub & IndexNow pings on post publish (`'blocking' => false`), 60s write-throttled 404 logger (`uask_404_wlock`), and live **"Verify Key & Test Ping Now"** diagnostic button.
5. **Staged Footprint Cleanup & Performance (`class-cleanup.php`, `universal-adsense-kit.php`)**
   - Dynamic `UASK_Plugin::get_parent_menu_slug()` keeps Stage 2 admin pages (`AI Article Writer`, `AI Scanner`, `Content Ops`, `AI APIs`, `DeepScan Health`) accessible after Stage 1 removes Setup Wizard.
   - Frontend visitor lazy-loading skips heavy admin/setup/AI/crawler/health modules pre-lockdown (`is_admin()` exact check without `wp-admin` URL substring false triggers), with scoped `.wp-core-ui .uask-wrap` CSS & `filemtime()` cache-busting across Writer, Scanner, API Settings, SEO Settings (`.uask-seo-col` + 2-col Safe Ad Slots), DeepScan Health, and Audit bottom cards (Setup Wizard & Contact Inbox untouched).
   - Static per-post ad-guard word-count caching, single-pass Audit scanning, `no_found_rows` / skipped meta-term caches across Audit/Content Ops/DeepScan/Footer, O(1) normalized 301 map lookup, `autoload = false` on logs & scan state (`uask_indexnow_log`, `uask_404_log`, `uask_deepscan_*`), and 3-Stage Cleanup (Stage 1 deletes wizard/blueprints; Stage 2 purges Audit/AI/DeepScan files + cron/state; Stage 3 deploys `<= 100 KB` `mu-plugins/uask-runtime.php` + physical `ads.txt` while preserving `uask_pre_cleanup_snapshot`).

---

## Architecture & Module Map (`v2.2.1`)

| Area | Files | Notes / Stage |
|---|---|---|
| Core Bootstrap & Runtime | `universal-adsense-kit.php`, `includes/class-adsense-seo.php`, `class-indexing.php`, `class-contact-form.php`, `class-languages.php`, `class-cleanup.php` | Kept through Stage 2; `uask-adsense-seo` + language stub inlined into `<100 KB` Stage 3 MU runtime. |
| 6-Step Setup Studio | `includes/class-setup-wizard.php`, `class-niche-blueprints.php`, `class-theme-installer.php`, `class-branding-generator.php`, `class-autopilot.php`, `class-similarity.php`, `class-hybrid-starters.php`, `data-icons.php`, `assets/admin.js` | Purged cleanly in Stage 1 (`stage1_paths()`). |
| AI, Content Ops, Audit & DeepScan | `includes/class-ai-writer.php`, `class-ai-settings.php`, `class-article-writer.php`, `class-ai-scanner.php`, `class-content-ops.php`, `class-precheck-crawler.php`, `class-readiness-audit.php`, `class-deep-health.php`, `class-post-quality-metabox.php`, `assets/article-writer.js`, `assets/ai-scanner.js`, `assets/editor-check.js`, `assets/admin.css` | Purged cleanly in Stage 2 (`stage2_paths()` + cron/state cleanup). |
| Bundled Editorial Theme | `src/theme/advantage-press/` (`AP_THEME_VERSION = 2.2.1`, `style.css`, `inc/design-engine.php`, `inc/performance.php`, `inc/template-tags.php`, `inc/customizer.php`) | Zero jQuery, inline SVGs, 6 skins x 4 layouts x 15 headers x 12 footers, `ap_standalone_seo` fallback post-Stage 3. |
| Standalone 3-Model Detector | `uask-ai-detector/` (`app.py`, `Dockerfile`, `UASK_3Model_Detector_Colab.ipynb`, `requirements.txt`) | Optional FastAPI service running `desklib/ai-text-detector-v1.01`, `TrustSafeAI/RADAR-Vicuna-7B`, & `coai/roberta-ai-detector-v2`. |

## v2.2.0 Highlights

- Cleared built-in `default_api_keys()` defaults (keys configured cleanly inside WordPress **AI & Detector APIs**, `wp-config.php`, or env vars).
- Updated headers to `v2.2.0` (`Abid Ali`, `https://abidalidev.com`, `https://github.com/abidalidevv/universal-Adsense-kit`).
- Fixed Stage 1 submenu survival via `UASK_Plugin::get_parent_menu_slug()` and Stage 3 MU `settings_page_url()` for 404 Redirect/Clear actions.
- Added `404` scanner-probe filtering (`phpmyadmin`, `wp-config`, `wlwmanifest`, `/wp-content/(plugins|themes)/`), **Clear 404 Log** button, Auto-WebP replacement notice, and `DeepScan Health` last submenu (`uask-deep-health`) with background WP-Cron continuation.

---

## Local Build & Verification Commands

```powershell
# Lint all PHP & JS source files
C:\xampp\php\php.exe -l build-zips.php
Get-ChildItem -Path src,tests -Recurse -Filter *.php | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
Get-ChildItem -Path src -Recurse -Filter *.js | ForEach-Object { node --check $_.FullName }

# Rebuild distributable ZIPs (leaves dist/universal-adsense-kit-v2-BACKUP.zip untouched)
C:\xampp\php\php.exe build-zips.php

# Run standalone smoke test suite & MU runtime byte budget check (<= 102,400 bytes)
C:\xampp\php\php.exe -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php
```
