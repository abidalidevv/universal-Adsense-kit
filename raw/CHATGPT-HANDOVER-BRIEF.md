# Universal AdSense Kit (v2.2.0) — Technical Handover & Deep Audit Brief

**Package Under Review:** `dist/universal-adsense-kit-v2.zip` (`347,065` bytes)
**Plugin Version:** `2.2.0` (`Universal AdSense Kit`)
**Bundled Theme:** `advantage-press` (`AdVantage Press v2.2.0`, optional child theme `advantage-press-child`)
**Author / Repo:** `Abid Ali` (`https://abidalidev.com`) · `https://github.com/abidalidevv/universal-Adsense-kit`
**Audience:** Audit & upgrade handoff for ChatGPT Astra (`6.3 Extra High`)

---

## 1. Product Mission & Real-World Goal

**Universal AdSense Kit** is an all-in-one WordPress **site launch, speed, SEO, content quality, and Google AdSense approval/compliance toolkit** designed to deploy and maintain **100+ niche editorial WordPress websites** safely from a single ZIP without leaving shared footprints.

### Core User Goals
1. **Zero Multi-Site Footprint Across 100+ Domains:**
   - Every launched site must look visually and structurally distinct in HTML, design, taxonomy, legal boilerplate, and branding.
   - Diversity dimensions: **14 niches × 3 blueprints**, **6 visual skins** (`clean-editorial`, `warm-magazine`, `dark-newsroom`, `bold-magazine`, `minimal-mono`, `classic-journal`), **4 home layouts**, **15 header variations**, **12 footer variations**, **10 languages** (`en`, `es`, `fr`, `de`, `pt`, `ar`, `ur`, `id`, `hi`, `tr` + Roman Urdu AdSense detection warning), and optional clean child theme (`advantage-press-child`).
   - Built-in SVG logo generator (`15` geometric emblem presets), **0ms system font stacks** (no external Google Fonts requests), and zero frontend bloat (no jQuery dependency, Bootstrap, or FontAwesome on the frontend).
2. **Maximum PageSpeed / Core Web Vitals & Fast Indexing:**
   - Target sub-second load time and clean Core Web Vitals (`LCP`, `CLS`, `INP`).
   - Clean JSON-LD schema (`Organization`, `WebSite`, `BlogPosting`, `Breadcrumbs`, optional `FAQPage`), `/ads.txt`, `/robots.txt` tuning, `/llms.txt` discovery index (with physical-file conflict detection), IndexNow (`/{key}.txt` + instant submit), attachment 301 redirects, sparse/empty category hiding (`thin_cat_threshold`), and uncropped featured images (`prevent_featured_crop`).
3. **AdSense Approval & Policy Safety:**
   - Official Google AdSense CMP mode (`cookie_notice = 0`, `use_google_cmp = 1`) — no duplicate custom cookie bars.
   - Built-in Readiness Audit (`PASS` / `ADVISORY` / `FIX` scoring), Googlebot / AdSense bot parity & security header probe, Pre-Submission Deep Crawler (20-post batches checking broken links, missing media, hidden CSS, placeholder tokens), and Background **DeepScan Health** scorecard (`0–100`).
   - Ad safety guards: Staff click protection (hides ads for logged-in editors/admins), Days 1–14 Post-Approval Staging Mode, and Ad Limit Low-Pressure Recovery Mode.
4. **Human-Editor-First AI Content Stack ($0 Free API Tiers):**
   - Grounded article drafting (`UASK_Article_Writer` + `UASK_AI_Writer`) using OpenRouter, Groq, Cerebras, Google Gemini, or optional OpenAI backup — strictly requiring **3+ Owner Facts** and locking Publish until `[VERIFY: ...]` / `[ADD YOUR OWN: ...]` placeholders are resolved.
   - Offline + Browser ONNX (`RoBERTa`) + optional self-hosted Python `uask-ai-detector/` scanner & chunked Humanizer (`UASK_AI_Scanner`).
5. **Post-Setup Footprint Removal (3-Stage Lockdown):**
   - Before submitting a site to Google AdSense, all wizard, blueprint, AI, and audit tools must be removable cleanly while keeping lean live-site SEO/AdSense/Schema/Redirect protections running.

---

## 2. Architecture & File Map

Inside the unpacked plugin (`universal-adsense-kit/`):

| Component | Path | Purpose |
|---|---|---|
| Bootstrap & Menu Router | `universal-adsense-kit.php` | Constants (`UASK_VERSION = 2.2.0`), lazy admin loading (`$uask_load_admin`), dynamic `get_parent_menu_slug()`, asset enqueue (`filemtime()` cache-busting) + Stage 2/3 inline fallback `<style>` |
| Admin UI & Scripts | `assets/admin.css`, `assets/admin.js`, `assets/ai-writer.js`, `assets/ai-scanner.js`, `assets/deep-health.js` | Scoped modern admin styling, wizard AJAX queue with install mutex, chunked AI draft/scan controls, Background DeepScan UI |
| 6-Step Setup Wizard | `includes/class-setup-wizard.php`, `includes/class-niche-blueprints.php`, `includes/class-legal-pages.php`, `includes/class-theme-installer.php` | Niche provisioning, 14×3 blueprints, theme + optional child theme deployment, optional host-aware plugin installer (`LiteSpeed Cache` only pre-checked on LiteSpeed servers, `FluentSMTP` checked, `Google Site Kit` optional, `@set_time_limit(60)`), GSC/Bing/GA4 setup |
| Core SEO & Runtime | `includes/class-adsense-seo.php`, `includes/class-indexing.php`, `includes/class-contact-handler.php`, `includes/class-security-lite.php`, `includes/class-translator.php` | `/ads.txt`, AdSense Safe Controls, Schema JSON-LD, `/llms.txt`, `prevent_featured_crop`, contextual `fill_missing_content_img_alts()`, `maybe_auto_convert_upload_webp()`, 60s write-throttled 404 monitor, CF7 swap + Contact Inbox, IndexNow |
| Readiness, Crawler & DeepScan | `includes/class-readiness-audit.php`, `includes/class-precheck-crawler.php`, `includes/class-deep-health.php` | AdSense & CWV Readiness checklist, 20-post chunked crawler, WP-Cron `uask_bg_deepscan_tick` background audit (`45`-issue cap, `0–100` score) |
| AI Writer, Scanner & Ops | `includes/class-ai-settings.php`, `includes/class-ai-writer.php`, `includes/class-article-writer.php`, `includes/class-ai-scanner.php`, `includes/class-content-ops.php` | API key management (keys empty by default), 25s provider failover, grounded draft generator, AI footprint scanner/humanizer, bulk drafts/author/UTM ops |
| Staged Cleanup & MU Engine | `includes/class-cleanup.php` | `stage1_paths()`, `stage2_paths()`, `purge_cleanup_state()`, Pre-Cleanup JSON Snapshot (`PRO-01`), Stage 3 uninstall + `wp-content/mu-plugins/uask-runtime.php` generator |
| Bundled Theme | `bundled/advantage-press.zip` (`src/theme/advantage-press/`) | Parent theme (`AP_THEME_VERSION = 2.2.0`) with `inc/performance.php`, Stage 3 `ap_standalone_seo` fallback, consolidated footer lookups |
| Tests & Detector Service | `tests/smoke-test.php` (in repo), `uask-ai-detector/` | CLI syntax/smoke/stress tests + optional 3-model Python detector service |

### The 6 Setup Wizard Steps (`UASK_Setup_Wizard`)
1. **Step 1 — Site Identity & Language:** Site name, tagline, language (`10` locales), Roman Urdu AdSense guidance, niche category.
2. **Step 2 — Visual Design & Anti-Footprint:** Skin (`6`), Home Layout (`4`), Header (`15`), Footer (`12`), SVG Logo Generator (`15` emblems), dark/light contrast pairs.
3. **Step 3 — Niche Blueprint & Categories:** Applies chosen variant of 14 niches × 3 blueprints + category/navigation seeding.
4. **Step 4 — Legal, Editorial Authors & Contact Setup:** Legal pages (`About`, `Contact`, `Privacy`, `Terms`, `Disclaimer`, `Editorial Policy`), author bio profiles, Contact Inbox / CF7 option.
5. **Step 5 — Monetization, Search Verification & AI Setup:** Publisher ID, GSC, Bing Webmaster, GA4/GTM (Consent Mode v2 default denied), optional AI provider keys.
6. **Step 6 — Theme, Hero Banner & Optional Plugins:** Parent/Child theme activation, `.ap-hero` banner toggle (default **OFF** `show_hero => 0`), optional plugin installs (`LiteSpeed Cache` host-detected, `FluentSMTP`, `Google Site Kit`).

### The 9 Admin Submenus (Dynamic Parent Slug)
`UASK_Plugin::get_parent_menu_slug()` keeps menus alive even after Stage 1 removes `class-setup-wizard.php`:
1. `Setup Wizard` (Stage 1 only)
2. `AdSense & CWV Readiness Audit` (`uask-readiness`) — includes Pre-Submission Crawler, Google Bot Parity Probe, Cleanup Stages 1/2/3, Snapshot Restore
3. `AdSense, CWV & SEO` (`uask-seo`) — `/ads.txt`, Safe Ad Controls, Smart Nav, Schema, `/llms.txt`, Anti-Crop, WebP, Auto-ALT, 404 Monitor, GSC/Bing/GA4/IndexNow, Meta Pixel
4. `Contact Inbox` (`uask-contact`)
5. `AI & Detector APIs` (`uask-ai-settings`) — Stage 1 only
6. `AI Article Writer` (`uask-article-writer`) — Stage 1 only
7. `AI Scanner & Humanizer` (`uask-ai-scanner`) — Stage 1 only
8. `Content Ops` (`uask-content-ops`) — Stage 1 only
9. `DeepScan Health` (`uask-deep-health`, submenu priority `99`) — Background WP-Cron deep scanner, Stage 1 only

### 3-Stage Post-Setup Cleanup (`UASK_Cleanup`)
- **Stage 1 (`stage1_paths()`):** Deletes Setup Wizard, Niche Blueprints, Legal Pages, Theme Installer, and `bundled/advantage-press.zip`. Keeps Audit, AI tools, DeepScan, SEO Runtime.
- **Stage 2 (`stage2_paths()`):** Deletes AI Writer, Article Writer, AI Scanner, AI Settings, Content Ops, Readiness Audit, Precheck Crawler, DeepScan (`class-deep-health.php` + `assets/deep-health.js`), and purges `uask_bg_deepscan_tick` cron + DeepScan/probe transient state. Keeps lean Runtime SEO + Contact Inbox + Cleanup controls.
- **Stage 3 (Full Uninstall):** Optionally drops Contact Inbox table, preserves `uask_pre_cleanup_snapshot` (unless full purge), cleans up `uask_404_log`, `uask_api_settings`, `uask_indexnow_log`, `uask_deepscan_*`, `uask_ext_net_probe`, `uask_mp_probe`, `uask_404_wlock`, deletes plugin folder, and deploys single-file **`wp-content/mu-plugins/uask-runtime.php`**.

---

## 3. Baseline Status & Fixes Already Completed in `v2.2.0`

Current local verification baseline (before handing to you):
- `php -l` across all `src/` PHP files & `tests/`: **0 errors**
- `node --check` across all 5 JS files: **0 errors**
- `tests/smoke-test.php`: **ALL SMOKE TESTS PASSED** (`MU_RUNTIME_BYTES = 101231 <= 102400`, stress benchmark: `500` blueprints in `68.2ms`, `100`-heading TOC in `0.7ms`, peak memory `10 MB`).

Fixes already implemented in `v2.2.0`:
1. **Security:** `UASK_AI_Writer::default_api_keys()` emptied (`''`) — zero hardcoded credentials in plugin or ZIP.
2. **Frontend Lazy-Loading:** Removed fragile `strpos($uask_req_uri, 'wp-admin')` check in `universal-adsense-kit.php` so public blog URLs containing `wp-admin` never load admin modules.
3. **Cleanup Cron & DB Hygiene:** Stage 2 & Stage 3 `purge_cleanup_state()` clears `uask_bg_deepscan_tick` and runtime/audit options (`uask_404_log`, `uask_api_settings`, `uask_indexnow_log`, etc.) while safely preserving `uask_pre_cleanup_snapshot`.
4. **Auto-ALT Safety:** Switched default **OFF** (`auto_img_alt => 0`); respects intentional empty `alt=""` or only populates featured image from post title + in-post images strictly from nearby contextual caption/paragraph text.
5. **Auto-WebP Safety:** Switched default **OFF** (`auto_webp_upload => 0`) and automatically skips small images already `<= 100 KB` so crisp screenshots/logos/icons aren't degraded.
6. **404 Monitor Throttling & Noise Guard:** `maybe_log_404()` filters exploit/scanner probes, enforces 60-second write throttle lock (`uask_404_wlock`), caps log at 25 entries, and includes a **Clear 404 Log** action (`handle_clear_404_log()`).
7. **Audit Policy Calibration:** `>= 15` published articles check in `UASK_Readiness_Audit` is `ADVISORY` (does not trigger red `FIX` failure).
8. **Host-Aware LiteSpeed Plugin Checkbox:** Step 6 auto-checks `litespeed-cache` only when LiteSpeed server headers/env are detected; `@set_time_limit(60)` + `$skin->get_errors()` surface real install errors.

---

## 4. Intentional Design Locks (DO NOT Break or "Revert")

Please **preserve** all of the following intentional decisions unless fixing an actual bug inside them:
1. **Forced Official Google CMP:** `cookie_notice = 0` and `use_google_cmp = 1` are forced intentionally so sites never show duplicate cookie popups alongside AdSense Privacy & Messaging.
2. **Empty Default API Keys:** `UASK_AI_Writer::default_api_keys()` MUST stay empty strings (`''`). Never add sample or live keys.
3. **`.ap-hero` Banner Default OFF:** `show_hero => 0` by default in Step 6 Wizard.
4. **Locked CSS Pages:** Setup Wizard (`.uask-fs-canvas`) and Contact Form Inbox CSS are approved by the user — do NOT redesign their layouts.
5. **15-Article Check Must Stay `ADVISORY`:** Do not revert `>= 15` published articles to red `FIX`.
6. **Stage 3 Runtime Scope:** `UASK_Indexing` (IndexNow) is intentionally excluded from Stage 3 MU runtime to keep runtime ultra-lean; core SEO, `/ads.txt`, Schema, 301 attachment redirects, Auto-WebP, 404 monitor, and `ap_standalone_seo` fallback remain active.
7. **Keep Working Features Intact:** Do not delete `uask-ai-detector/`, DeepScan Health (`uask-deep-health`), 14 niche blueprints, 15 headers/12 footers, or Meta/UTM optional tools unless fixing a concrete bug.

---

## 5. High-Priority Audit & Improvement Targets for ChatGPT

Focus your deep audit on uncovering real bugs, edge cases, scaling bottlenecks, and clean structural improvements:

### Priority 1 — Critical `MU_RUNTIME_BYTES` Headroom (`101,231 / 102,400` bytes = Only `1,169` bytes left!)
- `UASK_Cleanup::build_mu_runtime_code()` packs `class-adsense-seo.php` (`~105 KB`) + `class-contact-handler.php` + `class-security-lite.php` into single-file `wp-content/mu-plugins/uask-runtime.php`, enforced by a `102,400` byte ceiling in `tests/smoke-test.php`.
- Because both frontend runtime logic AND heavy WordPress Admin settings HTML (`render_settings_page()`, 404 Monitor table HTML, long helper descriptions) live inside `class-adsense-seo.php`, **any small future edit risks breaking the 100 KB MU ceiling**.
- **Goal:** Split admin settings UI cleanly out of `build_mu_runtime_code()` (or separate `class-adsense-seo-admin.php` from lean runtime `class-adsense-seo.php` — remember in Stage 3 uninstall users configure settings BEFORE Stage 3 or restore via snapshot) OR audit what runtime needs vs admin UI, dropping `uask-runtime.php` comfortably back to `~55–75 KB` **without losing any Stage 3 frontend protection or breaking `tests/smoke-test.php`**. Check if Stage 3 users still need read-only/minimal MU runtime settings access or if Stage 2 -> Stage 3 UX handles that cleanly.

### Priority 2 — Real-World WordPress & Hosting Edge Cases
1. **Background DeepScan (`class-deep-health.php`) under `DISABLE_WP_CRON`:**
   - Many optimized hosts disable WP-Cron (`define('DISABLE_WP_CRON', true)`). Verify how `uask-deep-health` behaves if WP-Cron doesn't auto-fire: does the UI cleanly offer an AJAX fallback stepper or warning + manual tick so the progress bar never stalls forever at `0%` / `10%`?
2. **Auto-WebP (`maybe_auto_convert_upload_webp()` / GD & Imagick) Edge Cases:**
   - Audit PNG alpha transparency (`imagealphablending(false)`, `imagesavealpha(true)` / `imagepalettetotruecolor()`) in GD WebP conversion so transparent PNGs never get black backgrounds.
   - Check how WordPress attachment metadata / intermediate thumbnail sizes (`_wp_attachment_metadata`) behave when the original file extension is swapped from `.jpg`/`.png` to `.webp` during `wp_handle_upload` vs later regeneration/CDN offload plugins, and verify animated GIF/WebP or EXIF orientation handling.
3. **Contextual `fill_missing_content_img_alts()` Multibyte & Block HTML Edge Cases:**
   - Verify RTL / multibyte languages (`ar`, `ur`, `hi`) when slicing context windows (`substr` vs `mb_substr` so UTF-8 characters aren't corrupted mid-byte).
   - Check Gutenberg `wp:image` `<figure><img ...><figcaption>...</figcaption></figure>` structure, regex safety when `alt=""` already exists intentionally vs missing `alt`, and ensuring decorative/tracking pixels or SVG data-URIs aren't broken.
4. **WordPress Subdirectory Installs & Multisite Compatibility:**
   - Check `/ads.txt`, `/llms.txt`, `/{indexnow-key}.txt`, `robots.txt`, and `404` URL path normalization when WordPress is installed in a subdirectory (`https://domain.com/blog/`) vs domain root, or behind reverse proxies / Cloudflare (`HTTP_X_FORWARDED_HOST` / `REQUEST_URI` parsing).
5. **404 Logger Write Throttle & Escaping:**
   - Verify `maybe_log_404()` transient lock + cap under concurrent bot bursts, query-string stripping/normalization, and strict output escaping (`esc_html`, `esc_attr`, `esc_url`) on `uask-seo` Settings 404 table paths.

### Priority 3 — AI Writer, Scanner & Theme Audit
1. **AI Writer & Scanner Reliability (`class-ai-writer.php`, `class-article-writer.php`, `class-ai-scanner.php`):**
   - Audit chunk timeout/deadline handling (`25s`), current free-tier model IDs across OpenRouter/Groq/Cerebras/Gemini, malformed JSON or HTML tag truncation on chunk boundaries, XSS/KSES sanitization before `wp_update_post()`, and large-article browser ONNX error handling.
2. **Bundled Theme (`advantage-press`) Accessibility, RTL & Mobile Polish:**
   - Verify contrast ratios across all 6 skins (especially `dark-newsroom`), RTL CSS completeness for `ar`/`ur`, header/footer edge cases on 320px–375px mobile screens, CLS stability on featured images (`prevent_featured_crop` + explicit width/height attributes), and zero broken layout when Stage 3 `ap_standalone_seo` fallback takes over.
3. **Admin CSS / UI Consistency Across Target Pages:**
   - Double-check visual layout and mobile wrapping on:
     - `AdSense, Core Web Vitals, SEO & Fast Indexing` (`uask-seo`)
     - `AI Providers & 3-Model Detector API Settings` (`uask-ai-settings`)
     - `AI Article Writer` (`uask-article-writer`)
     - `Article AI Footprint Scanner & Humanizer` (`uask-ai-scanner`)
     - `Pre-Submission Deep Crawler, Bot Parity & Cleanup` block in `uask-readiness`
     - `DeepScan Health` (`uask-deep-health`)
   - Remember: leave Setup Wizard and Contact Form Inbox CSS untouched.

### Priority 4 — Cleanup Integrity Check
- If you add or rename ANY `.php`, `.js`, `.css`, or `.zip` file inside the plugin, you MUST update `UASK_Cleanup::stage1_paths()` and/or `stage2_paths()` AND verify `purge_cleanup_state()` clears any new options/transients/cron hooks!

---

## 6. Strict Output & Verification Requirements (Deliverables Back to User)

When returning your updated ZIP and Update Report so it can be re-verified in the main workspace:
1. **Return BOTH:**
   - A clean, installable **updated plugin ZIP** (`universal-adsense-kit-v2.zip` or updated version if bumped cleanly across plugin header, `UASK_VERSION`, `style.css`, and `bundled/advantage-press.zip`).
   - A **detailed Markdown Update Report** containing:
     - Exact root cause & fix for every bug/bottleneck found (with exact file paths and symbol/function names).
     - Explicit confirmation of `MU_RUNTIME_BYTES` (`<= 102,400`), `php -l`, `node --check`, and any new test assertions added/run.
     - Confirmation of which files were added/modified/removed and how `stage1_paths()` / `stage2_paths()` / `purge_cleanup_state()` were updated.
     - Clear list of any suggestions intentionally left optional (not forced) so the user can decide.
2. **Ground Truth Rule:** Only report commands, byte counts, and checks that you actually ran after your final edit. Never leave placeholder keys, debug dumps, or broken `bundled/advantage-press.zip` archives inside the ZIP.
