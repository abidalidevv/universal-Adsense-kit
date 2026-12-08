# Universal AdSense & Site Setup Kit (`v2.2.0` — `abidalidev.com`)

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
   - Built-in **Auto-WebP** on JPG/PNG uploads (`<= 100 KB`, `1200px` max, 2-pass adaptive quality via `wp_get_image_editor()`) and **Auto-ALT** fallback (upload, attachment attributes, and `the_content` with `1x1`/`data:image` exclusion).
   - Non-blocking WebSub & IndexNow pings on post publish (`'blocking' => false`) plus live **"Verify Key & Test Ping Now"** diagnostic button.
5. **Staged Footprint Cleanup & Performance (`class-cleanup.php`, `universal-adsense-kit.php`)**
   - Frontend visitor lazy-loading skips all 16 heavy admin/setup/AI/crawler/health modules pre-lockdown, with scoped `.wp-core-ui .uask-wrap` CSS & `filemtime()` cache-busting across Writer, Scanner, API Settings, SEO Settings, DeepScan Health, and Audit bottom cards (Setup Wizard & Contact Inbox untouched).
   - Static per-post ad-guard word-count caching, O(1) normalized 301 map lookup, `autoload = false` on non-frontend options (`uask_indexnow_log`, `uask_404_log`, `uask_deepscan_*`), and 3-Stage Cleanup (Stage 1 deletes wizard/blueprints; Stage 2 deletes Audit/AI/DeepScan tools; Stage 3 deploys `<100 KB` `mu-plugins/uask-runtime.php` + physical `ads.txt`).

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
C:\xampp\php\php.exe tests/smoke-test.php
```
