# Universal AdSense & Site Setup Kit (`v2.1.0` -> `v2.2+`) — Clean Organized Upgrade Plan (`Sprints 1–4`)

> **Purpose:** Clean, sprint-disciplined upgrade & bug-fix roadmap for the **2nd PC development workspace** (`src/plugin/universal-adsense-kit/`, `src/theme/advantage-press/`, `build-zips.php`, `tests/smoke-test.php`).
> **Audit Note:** Black-hat/bypass/over-engineered items and hard per-article template gates were removed and archived into [removed.md](file:///c:/Users/Abid/Desktop/Youtube_Bot/removed.md). External browser/proxy/ad-campaign tooling (`Youtube_Bot`) stays strictly outside the WordPress plugin.

---

## 0. CRITICAL ARCHITECTURE CONTRACT (MUST OBEY ON EVERY EDIT)

1. **Edit Real Source Directories Only:**
   - Plugin source: `src/plugin/universal-adsense-kit/`
   - Theme source: `src/theme/advantage-press/` (packaged via `build-zips.php` into `src/plugin/universal-adsense-kit/bundled/advantage-press.zip`)
   - Output artifact: `dist/universal-adsense-kit-v2.zip` (built via `php build-zips.php`)
   - **NEVER overwrite:** `dist/universal-adsense-kit-v2-BACKUP.zip`
2. **3-Stage Cleanup Manifest Isolation (`includes/class-cleanup.php` + `tests/smoke-test.php`):**
   - **Stage 1 (`stage1_paths()`):** Setup wizard, niche blueprints, autopilot, branding generator, similarity engine, optional starter builders, and bundled theme ZIP. Deleted once site setup finishes; **Stage 2 modules and Lean Runtime MUST NEVER depend on Stage 1 files.**
   - **Stage 2 (`stage2_paths()`):** Readiness audit, pre-review crawlers, WAF/bot parity probe, broken-link/image scanner, thin-post consolidator, AI writer/scanner/settings, editor metabox, WebP optimizer. Deleted during pre-AdSense lockdown; **Lean Production Runtime MUST NEVER depend on Stage 2 files.**
   - **Protected Lean Runtime (`$runtime_protected` in `tests/smoke-test.php`):**
     - `universal-adsense-kit.php`
     - `includes/class-languages.php`
     - `includes/class-contact-form.php`
     - `includes/class-adsense-seo.php`
     - `includes/class-indexing.php`
     - `includes/class-cleanup.php`
   - **Stage 3 MU Runtime Size Limit:** `UASK_Cleanup::build_mu_runtime_code()` deploys `wp-content/mu-plugins/uask-runtime.php` before deleting the plugin. Generated MU output size MUST stay strictly **`<= 102,400` bytes (`100 KB`)**.
3. **Intentional Non-Negotiables:**
   - **Official Google AdSense CMP Only:** Keeping `cookie_notice = 0` and `use_google_cmp = 1` (zero custom popup banner) is intentional. Fix audit logic rather than adding a custom cookie overlay.
   - **Theme Zero-Bloat Policy:** `AdVantage Press` uses zero jQuery, inline SVG icons only, system font stacks (`0 CLS`), and uncropped thumbnails.
   - **Never Hardcode Real API Keys:** Use `UASK_AI_Settings` options or `UASK_*_API_KEY` constants in `wp-config.php`.

---

## SPRINT 1 — VERIFIED CODEBASE BUG FIXES & LIVE WORDPRESS VERIFICATION (`DO THIS FIRST & STOP`)

All `11` bugs below were verified in `v2.1.0` and MUST be fixed, rebuilt, and verified on a **real WordPress install + live browser screenshots** before starting Sprint 2:

- [ ] **BUG-01 | Wizard Phase 2 Dead/Unreachable Code**
  - **File:** `src/plugin/universal-adsense-kit/includes/class-setup-wizard.php` (`lines 854–864`) + `assets/admin.js` (`line 1672`)
  - **Issue:** Line `857` calls `wp_send_json_success(...)` which calls `wp_die()`, making lines `858–863` (`update_option($cat_opt, $cats, false)` and `created_cat_ids` payload) unreachable. Consequently `r2.data.created_cat_ids` in `admin.js:1672` is `undefined`.
  - **Fix:** Call `update_option( $cat_opt, $cats, false );` *before* a single `wp_send_json_success(...)` that includes `'created_cat_ids' => $cats`. Remove the duplicate `wp_send_json_success` call and duplicate `$uid` / `$cat_k` assignments (`lines 840–843`).

- [ ] **BUG-02 | Autopilot Broken Header & Footer Keys Mismatch**
  - **File:** `src/plugin/universal-adsense-kit/includes/class-autopilot.php` (`lines 259–268`) vs `src/theme/advantage-press/inc/design-engine.php` (`lines 108–178`)
  - **Issue:** `class-autopilot.php` picks random `$headers` (`classic-editorial`, `centered-masthead`, `magazine-grid`, etc.) and `$footers` (`mega-columns`, `legal-trust`, etc.) that do NOT exist in `AdVantage Press` (`ap_get_header_presets()` / `ap_get_footer_presets()`). `admin.js:1849–1854` silently fails to select any radio card.
  - **Fix:** Replace `$headers` and `$footers` in `class-autopilot.php` with the exact 15 header keys (`newsfy-topbar`, `newsfy-slim`, `saas-cta`, `coney-circle`, `broadsheet-masthead`, `floating-pill`, `accent-strip`, `dark-nav`, `light-date`, `modern-ticker`, `vivid-full`, `dark-masthead-bar`, `colored-band`, `insider-split`, `search-bar-split`) and 12 footer keys (`kicker-dark`, `soledad-5col`, `split-contrast`, `editorial-white`, `warm-card`, `dark-overlay`, `newsroom-3col`, `central-mega`, `navy-corporate`, `maktub-light`, `charcoal-editorial`, `veen-dot-light`), or pull dynamically from `ap_get_header_presets()` / `ap_get_footer_presets()` when available.

- [ ] **BUG-03 | Invisible White-on-White Navigation in `dark-newsroom` Skin**
  - **File:** `src/theme/advantage-press/style.css` (`lines 284–287`, `2187–2206`) + `header.php`
  - **Issue:** `body.ap-skin-dark-newsroom .ap-nav a` forces `#ffffff`, while headers with `.ap-nav-subbar` (`broadsheet-masthead`, `insider-split`, `search-bar-split`) keep `background: var(--ap-bg)` (`#ffffff`), rendering nav links **white text on white background**. Additionally, `.ap-icon-links--dark a` becomes dark-on-dark inside `.ap-header` under `dark-newsroom`.
  - **Fix:** Scope white nav link rules cleanly (`body.ap-skin-dark-newsroom .ap-header > .ap-wrap .ap-nav a`), keep `.ap-nav-subbar .ap-nav a { color: var(--ap-ink); }`, and invert `.ap-icon-links--dark` inside dark-background header rows. Visually inspect in live WordPress browser across header presets.

- [ ] **BUG-04 | Broken Dark Reading Mode (`html.ap-dark-mode`) Contrast**
  - **File:** `src/theme/advantage-press/style.css` (`lines 955–964`, `991`, `1142`) + `header.php` (`line 34`) + `assets/js/main.js` (`lines 79–91`)
  - **Issue:** `html.ap-dark-mode body` sets `--ap-ink: #f8fafc`, while `.ap-search-form input[type="search"]` (`#fff`) and `.ap-cat-pill` (`#fff`) hardcode white backgrounds -> **white text on white background**. Also `[data-ap-theme-toggle]` only renders in `newsfy-topbar`.
  - **Fix:** Replace hardcoded `#fff` on `.ap-search-form input[type="search"]`, `.ap-cat-pill`, `.ap-footer-pill`, and drawer backgrounds with theme CSS variables (`var(--ap-bg)` / `var(--ap-surface-2)`) and verify WCAG AA contrast visually in browser.

- [ ] **BUG-05 | Dead CSS Variable `--ap-ratio` (Image Aspect Ratio Ignored)**
  - **File:** `src/theme/advantage-press/inc/design-engine.php` (`line 355`) + `src/theme/advantage-press/style.css` (`lines 1227–1243`, `1273`)
  - **Issue:** Wizard Step 3 lets users choose `16 / 9`, `4 / 3`, or `3 / 2`, emitted as `--ap-ratio` in inline CSS, but `style.css` never references `var(--ap-ratio)` (hardcodes `height: 215px` and resets `aspect-ratio: auto`).
  - **Fix:** Apply `aspect-ratio: var(--ap-ratio); height: auto;` (with safe fallback/max-height while keeping `object-fit: contain` so uncropped images remain uncropped cleanly inside proportional frames).

- [ ] **BUG-06 | Wizard Step 3 `<select>` Inputs Lose Saved State on Re-open**
  - **File:** `src/plugin/universal-adsense-kit/includes/class-setup-wizard.php` (`lines 1640–1660`)
  - **Issue:** `<select>` options for `#uask_font_preset`, `#uask_card_style`, and `#uask_aspect_ratio` are missing PHP `selected( $design[...], '...' )`, causing them to reset to the first option whenever reopening the wizard.
  - **Fix:** Add `selected()` on all three `<select>` option lists.

- [ ] **BUG-07 | Base64 PNG Payloads Re-Uploaded Across All 4 Launch Phases**
  - **File:** `src/plugin/universal-adsense-kit/assets/admin.js` (`lines 1580–1596`) vs `class-setup-wizard.php` (`lines 1435–1437`)
  - **Issue:** Hidden inputs are named `generated_favicon_png_b64` and `generated_logo_png_b64`, whereas `admin.js:1582` attempts to strip `logo_png_data` / `favicon_png_data` on non-Phase-2 requests. Heavy base64 payloads are sent on Phases 1, 3, and 4 unnecessarily.
  - **Fix:** Update `brandOnly` map in `admin.js` to strip `generated_favicon_png_b64`, `generated_logo_png_b64`, `logo_png_data`, `favicon_png_data`, and `logo_svg_data` on Phases 1, 3, and 4.

- [ ] **BUG-08 | Autopilot Hardcoded to Groq + Default Provider Mismatch**
  - **File:** `src/plugin/universal-adsense-kit/assets/admin.js` (`line 1897`), `includes/class-ai-settings.php` (`line 87`), `includes/class-ai-writer.php` (`line 67`)
  - **Issue:** Autopilot hardcodes `ai_provider: 'groq'` and ignores saved Gemini/Cerebras/OpenRouter/OpenAI keys from `UASK_AI_Settings`. Also default provider differs (`gemini` in `UASK_AI_Writer` vs `cerebras` in `UASK_AI_Settings`).
  - **Fix:** Allow provider selector in Step 1 Autopilot (defaulting to configured default/active provider in `UASK_AI_Settings`) and unify default provider to `'cerebras'` (or dynamic first available key).

- [ ] **BUG-09 | Official Google CMP vs Pre-Approval Auto Ads Catch-22 in Audit #24**
  - **File:** `src/plugin/universal-adsense-kit/includes/class-adsense-seo.php` (`lines 925–926`) + `includes/class-readiness-audit.php`
  - **Issue:** `handle_save_settings()` forces `cookie_notice = 0` & `use_google_cmp = 1`, while pre-approval sites often keep Auto Ads off or lack Pub ID yet, risking Audit #24 false failure.
  - **Fix:** Keep `cookie_notice = 0` / `use_google_cmp = 1` (Official Google CMP design), and refine Check #24 in `class-readiness-audit.php` so pre-approval sites with Official Google CMP selected + clean Privacy/Cookie Policy pages pass cleanly with an informational note to enable AdSense Privacy & Messaging once approved.

- [ ] **BUG-10 | Untranslated Hardcoded English Strings in Theme + TOC Priority**
  - **File:** `src/theme/advantage-press/footer.php` (`lines 145, 272, 325, 327`), `index.php` (`line 124`), `inc/template-tags.php` (`lines 144, 223, 393, 395`), `includes/class-languages.php`
  - **Issue:** Strings like `Read Editorial Policy`, `Editorial Policy`, `How We Research`, `Editorial Standards`, `View all`, `Sitemap` bypass `ap_t()`, leaving mixed English on non-English (`ar`, `ur`, `es`, `fr`, `de`, `tr`, `id`, `it`, `pt`) sites. Also `ap_inject_table_of_contents` hooks at priority `8` (before Gutenberg `do_blocks` at `9` & `wpautop` at `10`).
  - **Fix:** Add missing keys to `UASK_Languages::get_ui_dictionary()` across all 10 languages + `tests/smoke-test.php`, wrap all theme labels with `ap_t()`, and shift `ap_inject_table_of_contents` to priority `12` (before `UASK_AdSense_SEO::inject_in_article_ad` at `25`).

- [ ] **BUG-11 | Minor Code Hygiene & Cleanup Sync**
  - `includes/class-readiness-audit.php`: Remove `numberposts => 60` blind cap (scan all published posts/pages up to paginated batch or safe limit `200`), fix duplicate `#24` comment numbering, sync docblock total count.
  - `includes/class-ai-writer.php` (`lines 906–912`): Close malformed docblock cleanly.
  - `includes/class-cleanup.php` (`lines 328–350`): Use `UASK_AdSense_SEO::resolve_ads_txt_path()` consistently for subfolder fallback check instead of hardcoded `ABSPATH . 'ads.txt'`.
  - `src/theme/advantage-press/style.css` (`lines 1575–1586`): Prevent empty dashed `min-height: 100px` box artifacts when AdSense marks an `<ins class="adsbygoogle">` as `data-ad-status="unfilled"` (`.ap-ad-slot:has([data-ad-status="unfilled"])` collapse helper).

---

## SPRINT 2 — LEAN RUNTIME PROTECTION, E-E-A-T & SAFE AD CONTROLS (`Stage 3 <= 100 KB` Safe)

> **Constraint:** Every addition to `class-adsense-seo.php`, `class-indexing.php`, or `class-languages.php` must stay ultra-lean, guard optional files with `file_exists()`, and mirror compact runtime hooks into `UASK_Cleanup::build_mu_runtime_code()` while keeping `uask-runtime.php <= 102,400` bytes (`100 KB`).

- [ ] **TODO-304 + TODO-701 | Author `Person` JSON-LD `sameAs` + Custom Author Photo & Social Icons**
  - **Files:** `includes/class-adsense-seo.php`, `includes/class-cleanup.php`, `src/theme/advantage-press/inc/template-tags.php` (`ap_render_author_box()`), `archive.php`, `footer.php`
  - Register clean User Profile meta fields (`uask_author_photo_url`, `uask_author_linkedin`, `uask_author_x`, `uask_author_website`).
  - Output `'sameAs' => [...]` inside `BlogPosting.author` and `ProfilePage.mainEntity` JSON-LD (`class-adsense-seo.php` + mirrored in `build_mu_runtime_code()`).
  - Display uploaded photo (or `get_avatar()` if not default mystery-person, else clean monogram fallback) and inline SVG social links in `ap_render_author_box()` and `archive.php`.

- [ ] **TODO-305 | Thin Archive `noindex,follow` Coverage for Author Pages**
  - **Files:** `includes/class-adsense-seo.php` (`filter_wp_robots()`), `includes/class-cleanup.php` (`build_mu_runtime_code()`), `src/theme/advantage-press/inc/performance.php` (`ap_standalone_runtime_hooks()`)
  - Add checkbox option `noindex_author_archives` (default ON for single-author sites) alongside `is_search()`, `is_date()`, `is_404()`, tags `< 2`, categories `< 3` so single-author `/author/*` archives output `noindex, follow`.

- [ ] **TODO-306 | Privacy DART Disclosure & Contact Entity Completeness (10 Languages)**
  - **Files:** `includes/class-niche-blueprints.php`, `includes/class-languages.php`, `includes/class-setup-wizard.php` (`Stage 1`)
  - Ensure all 10 language Privacy Policy packs include clear Google DoubleClick / third-party vendor cookie opt-out wording (`CHK-063`).
  - Add optional **Operating City / Country (`entity_location`)** and **FTC Affiliate Disclosure** toggle in Wizard Step 2/5 to enrich Contact Us / About Us pages and Organization/Local clarity.

- [ ] **TODO-402 | Site Kit by Google OAuth Handshake & Duplication Guard**
  - **Files:** `includes/class-adsense-seo.php`, `includes/class-readiness-audit.php`, `src/theme/advantage-press/inc/performance.php`
  - Detect active `google-site-kit/google-site-kit.php` (`defined('GOOGLESITEKIT_VERSION')`) and Site Kit snippet placement options.
  - When Site Kit handles AdSense/Analytics tags, automatically suppress UASK's manual `<script async src="...adsbygoogle.js...">` and duplicate `gtag.js` tags while keeping UASK's `ads.txt`, Schema JSON-LD, robots rules, and policy guards intact -> zero duplicate AdSense script errors.

- [ ] **TODO-708 | Logged-In Admin / Editor Self-Click Shield**
  - **Files:** `includes/class-adsense-seo.php` (`can_display_ads_on_current_request()`), `includes/class-cleanup.php` (`build_mu_runtime_code()`)
  - Add active toggle (**Protect Staff from Accidental Self-Clicks** — default ON): when `is_user_logged_in()` and `current_user_can( 'edit_posts' )`, suppress rendering live `<ins class="adsbygoogle">` ad slots and Auto Ads script (preserving `<meta name="google-adsense-account">` in `<head>` if needed for verification, or showing a safe non-clickable admin preview notice).

- [ ] **TODO-501 | Day 1–14 Safe Ad Mode & Auto-Ads Staging Guard**
  - **Files:** `includes/class-adsense-seo.php`, `includes/class-cleanup.php` (`build_mu_runtime_code()`)
  - Add **"Post-Approval Staging Mode (Days 1–14)"** toggle storing approval date (`uask_approved_date`): while active (`Days 1–14`), suppress `header`, `before_content`, and `footer` manual slots, allowing at most 1 conservative manual slot (`mid_article` / `after_content`), with clear admin guidance to keep aggressive Vignette/Anchor overlays off during initial review/seasoning.

- [ ] **TODO-803 | Ad-Slot Safe Geometry, Spacing & Anti-Stacking Guard**
  - **Files:** `includes/class-adsense-seo.php` (`inject_in_article_ad()`), `src/theme/advantage-press/style.css`
  - Enforce clean whitespace (`margin: 28px auto;` + `"Advertisement"` label) around `.ap-ad-slot`.
  - Never inject mid-article ads directly after `H1`, beside nav menus/pagination/CTA buttons, `[uask_contact_form]`, `<form>`, `<iframe>` embeds, or interactive tool containers.

- [ ] **TODO-804 | Emergency Low-Pressure Recovery Mode ("Account Being Assessed / Ad Limit")**
  - **Files:** `includes/class-adsense-seo.php`, `includes/class-cleanup.php` (`build_mu_runtime_code()`)
  - Add 1-click **"Ad Limit Active — Low-Pressure Recovery Mode"** toggle restricting ads strictly to deep pillar posts (`>= 1,000 words`), pausing header/footer/archive slots while keeping ownership verification `<meta>` and `ads.txt` intact.

- [ ] **PRO-02 | Lightweight Missed-Schedule Auto-Healer *(With Strict Placeholder Safety Guard)***
  - **Files:** `includes/class-adsense-seo.php`, `includes/class-post-quality-metabox.php`, `includes/class-cleanup.php` (`build_mu_runtime_code()`)
  - Add a ~12-line runtime check on `init` throttled by a `15-minute` transient (`uask_missed_sched_lock`) that queries up to `5` overdue `post_status = 'future'` posts (`post_date_gmt <= gmdate('Y-m-d H:i:s')`) and publishes them cleanly via `wp_publish_post()`.
  - **CRITICAL PLACEHOLDER GUARD:** Because `wp_publish_post()` bypasses `wp_insert_post_data` (where existing publish placeholder checks run), the healer MUST explicitly skip/abort any scheduled post still containing `[VERIFY]` or `[ADD YOUR OWN]` placeholders — and hook the placeholder guard on `transition_post_status` as well so incomplete drafts are never auto-published.

- [ ] **TODO-301 `[Kept — B]` | Lightweight Official WebSub Ping on Publish**
  - **File:** `src/plugin/universal-adsense-kit/includes/class-indexing.php` (+ tiny hook in `build_mu_runtime_code()`)
  - On `publish` transition, fire an ultra-compact (~8–10 line) non-blocking `wp_remote_post()` ping to `https://pubsubhubbub.appspot.com/` (`hub.mode=publish&hub.url=...` for `/feed/` and post URL) and output `<link rel="hub" href="https://pubsubhubbub.appspot.com/" />` in `rss2_head` and `atom_head`.

---

## SPRINT 3 — READINESS GATE, BOT PARITY PROBES, CRAWLER & THEME POLISH (`Stage 2` + Theme)

> **Placement:** Add new crawler/audit logic inside `includes/class-readiness-audit.php` or a new `includes/class-precheck-crawler.php` registered in `UASK_Cleanup::stage2_paths()` so zero diagnostic bloat remains after Stage 2 cleanup.

- [ ] **TODO-101 + TODO-802 + TODO-801 | Live Google Crawler Parity Probe, Cloudflare WAF Helper & Supply Chain Verifier**
  - Extend `probe_ads_txt_endpoint()` into a multi-endpoint probe (homepage, latest published post, `/robots.txt`, `/wp-sitemap.xml`) testing `Mediapartners-Google`, `Google-InspectionTool`, `Googlebot` (Smartphone), `AdsBot-Google`, and `AdsBot-Google-Mobile` vs normal desktop UA.
  - Check: HTTP `200 OK` parity (flag `403`, `429`, `503`, `cf-mitigated: challenge`, stripped/differing HTML word count or title hash -> *"Site Down / Cloaking trap"*), TTFB (`> 600ms` warn, `> 1200ms` critical), clean single-hop `301` redirects (`http->https` & `www`/`non-www`), `Content-Encoding` (`br`/`gzip`), `X-Content-Type-Options: nosniff`, and cache headers (`x-litespeed-cache`, `cf-cache-status`).
  - Verify live `/ads.txt` record format (`google.com, pub-XXXXXXXXXXXXXXXX, DIRECT, f08c47fec0942fa0`), cross-match `pub-ID` against `uask_seo_settings['pub_id']` and active Site Kit ID, remind to verify `sellers.json` visibility, and show a ready-to-copy Cloudflare Custom WAF Bypass Rule snippet for Google bots.

- [ ] **TODO-102 + TODO-704 + PRO-03 + TODO-806 Part 2 `[Kept — B]` | Chunked Full-Site Link, Mixed-Content, Hidden-CSS & Staging-Leak Crawler**
  - AJAX batch crawler (`20` posts per chunk via `admin-ajax.php`) avoiding shared-hosting timeouts.
  - Parse DOM across all published posts & pages to flag:
    - Dead anchors (`href="#"`, `href=""`, `javascript:void(0)`), `404`/`500` internal links, `404`/`410`/timeout external links, and orphan posts with `0` inbound internal links
    - **Mixed Content:** Any `src="http://..."` image/iframe/script on HTTPS
    - **`PRO-03` Staging / Localhost URL Leaks:** Any content/thumbnail links pointing to `localhost`, `127.0.0.1`, `.local`, `.test`, `/staging/`, `dev.`
    - **`TODO-704` Hidden Text Manipulation:** Inline `display:none`, `visibility:hidden`, `opacity:0`, `font-size:0`, `text-indent:-9999px`, or white-on-white hidden keyword patterns
    - **`TODO-806 (Part 2)` `[Kept — B]` Commercial/Affiliate Link Hygiene:** Warn when commercial/affiliate URLs (`amazon.`, `amzn.to`, `?ref=`, repeated external commercial links `>30%` of posts) lack `rel="sponsored"` or `rel="nofollow"`.

- [ ] **TODO-103 `[Kept — B]` + TODO-703 | Media CLS/Alt/WebP Hygiene & Embedded Video Integrity Check**
  - Scan `<img>` tags in post bodies and featured images for missing `alt="..."`, missing explicit `width` & `height` attributes (CLS risk), oversized images (`> 100 KB` WebP advisory), hotlinked raw stock domains, generic camera filenames (`IMG_`, `DSC_`, `Screenshot_`, `PXL_`), and spammy clickbait captions.
  - **`TODO-703`:** Scan `<iframe ... youtube.com / vimeo>` embeds to ensure responsive wrapper containers (no horizontal overflow on mobile) and explicit dimensions / valid embeds.

- [ ] **TODO-104 + TODO-105 + TODO-805 + TODO-807 + TODO-709 + TODO-901 + TODO-902 + TODO-904 + TODO-302 XML `[Kept — B]` | Technical Hygiene & Config Audit Suite**
  - **`TODO-104`:** Detect active rival ad networks/plugins (`ezoic`, `monetag`, `propellerads`, `popads`, `adsterra`, `mgid`, `taboola`, `outbrain`), push plugins (`onesignal`, `webpushr`, `gravitec`, `pushengage`), or deceptive floating lockers.
  - **`TODO-105`:** Track domain age buffer via `uask_first_seen_ts`, flag high-spam TLDs, check PHP `>= 8.1`, `WP_MEMORY_LIMIT >= 256M`, `DISALLOW_FILE_EDIT`, and link out to Safe Browsing / DNS diagnostics.
  - **`TODO-805` & `TODO-709`:** Inspect `Permissions-Policy` (warn if blocking Privacy Sandbox topics unnecessarily via `browsing-topics=()`), verify `Referrer-Policy` is not stripping attribution (`no-referrer` warning vs `strict-origin-when-cross-origin`), and warn if artificial traffic-exchange plugins exist.
  - **`TODO-807`:** Probe sample post with `?utm_source=test&fbclid=test123` to verify caching/canonical redirects do not return `404` or break query-string attribution.
  - **`TODO-901` & `TODO-902` & `TODO-904`:** Verify DNS `MX` records, `/wp-content/uploads/` `403` protection (no exposed index), `xmlrpc.php` status + optional disable toggle, `max_execution_time >= 120s`, OPcache check, render-blocking `<head>` queue audit, 1-click **"Sweep Orphan Revisions & Expired Transients"** utility, 1-click **"Test in PageSpeed Insights"** launch button, and exact Canonical Root Domain host display (`parse_url( home_url(), PHP_URL_HOST )`) for AdSense dashboard entry.
  - **`TODO-302` (`[Kept — B]`, XML Check Only):** Compact check verifying `/feed/` returns HTTP `200`, valid XML parse, full text setting (`rss_use_excerpt == 0`), and no broken `<enclosure>` tags.

- [ ] **PRO-01 + PRO-05 + PRO-06 `[Kept — B]` + TODO-710 `[Kept — B]` | Backup Snapshot, Language Integrity, Forensic Grouping & Report Export**
  - **`PRO-01`:** Pre-Cleanup JSON Config Export & 1-Click Restore in `class-cleanup.php` before Stage 1, Stage 2, or Stage 3 deletion runs (`uask_seo_settings`, `uask_design_settings`, `uask_redirects_301`, `uask_site_language`, legal/menu IDs, `uask_contact_form`).
  - **`PRO-05`:** Verify `get_bloginfo( 'language' )` (`<html lang="...">`) and `og:locale` match `uask_site_language` selected in Setup Wizard.
  - **`PRO-06` (`[Kept — B]`):** Exportable Readiness Audit Report (`JSON` / `Markdown`) for client records + Gutenberg Pattern Quick-Inserter buttons in editor.
  - **`TODO-710` (`[Kept — B]`):** Group Readiness Audit results cleanly under AdSense's 5 clear diagnostic buckets (*1. Low Value Content*, *2. Site Down / Unavailable*, *3. Site Behavior / Navigation*, *4. Policy Violations*, *5. Account / Technical Conflicts*) with a simple Pre-Submission Readiness Summary.

- [ ] **TODO-702 + TODO-903 + PRO-08 Compatibility Only | `AdVantage Press` Polish & Multi-Theme Support**
  - **`TODO-702`:** Make thin-category menu-hiding & `noindex` threshold configurable (default `< 3` or `< 4` posts) and show a soft advisory in Readiness Audit if primary nav exceeds `5` top-level categories or links to sparse categories.
  - **`TODO-903`:** Protect wide `<table>` matrices from causing horizontal scroll at `360px`/`375px` (`overflow-x` / responsive table scroll wrapper), show populated top categories inside `404.php`, ensure clean `Back to top` anchor link across footers, and offer optional zero-tracking inline SVG share links on `single.php`.
  - **`PRO-08` (Normal Theme Compatibility Only):** Cleanly support keeping `GeneratePress Free` or `Astra` active (`Skip bundled theme install`) in Wizard Step 1 while retaining `UASK_AdSense_SEO`, Schema, TOC, and Audit compatibility (no child-theme folder hiding).

---

## SPRINT 4 — SOFT EDITORIAL HINTS, CONTENT OPS & OPTIONAL TOOLS (`Stage 2` + Optional `Stage 1`)

> **Design Rule:** Writing & structure guidelines below MUST be **Soft Advisory Hints** — never hard pass/fail blockers that force repetitive robot templates. Put heavy optional tools strictly in `stage2_paths()` (`includes/class-content-ops.php`) or `stage1_paths()` (`includes/class-hybrid-starters.php`).

- [ ] **TODO-201 + TODO-203 + PRO-07 + TODO-204 + TODO-206 + TODO-705 | Soft Editorial Hints & Search-Intent Diversity (`Stage 2`)**
  - **`TODO-201` (Soft Depth Guidance):** Keep true very-thin (`< 300–400w`) warning only; show informational sweet-spot guidance (`~1,000–1,400w` target, warn only if bloated `> 2,500w`) without forcing arbitrary article counts.
  - **`TODO-203` + `PRO-07` (Search-Intent Structural Variety):** Add `.ap-direct-answer` CSS class in `AdVantage Press` and offer optional editor quick-inserters (`PRO-06`), while configuring `UASK_AI_Writer` to **vary article structure naturally by search intent** (comparison posts get comparison tables, step-by-step tutorials get numbered lists, concise Q&As get crisp takeaways — never forcing identical cookie-cutter blocks on every article).
  - **`TODO-204` & `TODO-206`:** Suggest same-category internal sibling links and authoritative reference opportunities in `class-article-writer.php` / `class-post-quality-metabox.php`, plus semantic filename (`slug.webp`) and pre-filled `alt="..."` suggestions from `[[IMAGE_SLOTS]]`.
  - **`TODO-705` (Advisory Only):** Surface `ai-scanner.js` cliché telltales and repeated boilerplate FAQ warnings in Audit/Editor as helpful editing hints, not hard blockers.

- [ ] **TODO-706 Part 1 `[Kept — B]` + TODO-205 | Niche Risk Tier Warning Badge & Drift Notice *(Zero Bypass Advice)***
  - Tag built-in niches & custom inputs with **Tier 1 (Green: Gardening, DIY, Kitchen, Pets, Software How-To)**, **Tier 2 (Yellow: Gadget Reviews, Career — requires hands-on clarity)**, and **Tier 3 (Red Warning: Medical/Health YMYL, Forex/Crypto, Mod APKs/Cracks, Lyrics)** + warn if adding off-niche posts dilutes site topical focus.

- [ ] **TODO-202 | Publishing Velocity Alert & Auto-Stagger Draft Scheduler (`Stage 2`)**
  - Flag sudden unnatural publish dumps (`> 6` posts in 2 hours or `> 8` in 24h) as an informational cadence alert.
  - Add **"Auto-Stagger Drafts"** bulk tool in Admin / Article Queue to convert queued drafts into evenly spaced `future` scheduled posts with natural randomized minute offsets (paired safely with Sprint 2's `PRO-02` Missed-Schedule Auto-Healer + placeholder guard).

- [ ] **TODO-401 | Thin Post Consolidator *(Stage 2)* + Lightweight 301 Redirect Map *(Lean Runtime)***
  - In `includes/class-content-ops.php` (`stage2_paths()`): list sparse published posts (`< 900w`), allow merging 2–4 related thin posts into one comprehensive guide -> set merged posts to `draft` -> store old slug -> new URL in `uask_redirects_301`.
  - In `class-adsense-seo.php` + `build_mu_runtime_code()`: ~15-line `template_redirect` check honoring `uask_redirects_301` (`301` only when matched).

- [ ] **PRO-04 | Optional Built-In PHP GD / Imagick WebP Auto-Optimizer (`Stage 2` Only)**
  - Only show **"Optimize Featured Image to WebP (`<= 100 KB`)"** button in Post Quality Metabox / Content Ops when `function_exists( 'imagewebp' )` or `class_exists( 'Imagick' )` is available; resize oversized JPG/PNG banners (`1200px` max width) and step quality cleanly without external plugins.

- [ ] **TODO-502 + TODO-503 | Optional Post-Approval Continuity Widget & Payout Checklist**
  - Clean WordPress Dashboard freshness continuity check (posts in last 7/30 days) + informational AdSense post-approval payout hygiene checklist (ID verification, PIN, tax form, `CTR` sanity) in Settings.

- [ ] **TODO-404 + TODO-405 & 707 (H5 Hybrid) | Strictly Optional `Stage 1` Interactive & Game Templates**
  - Put cleanly inside `includes/class-hybrid-starters.php` (`stage1_paths()` ONLY — zero effect on normal blogs unless chosen):
    - **`TODO-404`:** Simple vanilla-JS utility page template (`word-counter`, `unit-converter`, `cost-calculator`) emitting self-contained HTML/JS cleanly if user creates a `/tools/` page.
    - **`TODO-405` + `707 (H5 Only)`:** Optional H5 Canvas/Iframe post wrapper with controls `<table>`, compatibility specs, and explanatory mechanics guide (`>= 600w`) so interactive game pages have real editorial substance.

---

## VERIFICATION & PACKAGING CONTRACT (RUN AFTER EVERY SPRINT)

1. **Manifest Integrity:** Every new file in `src/plugin/universal-adsense-kit/` MUST be registered in `stage1_paths()` or `stage2_paths()` (unless part of `$runtime_protected`), and `universal-adsense-kit.php` MUST wrap optional `require_once` calls with `file_exists()`.
2. **MU Size Ceiling:** Assert `strlen( UASK_Cleanup::build_mu_runtime_code() ) <= 102400` in `tests/smoke-test.php`.
3. **Static & Packaging Commands:**

   ```powershell
   php -l <all_modified_php_files>
   node --check src/plugin/universal-adsense-kit/assets/*.js
   node --check src/theme/advantage-press/assets/js/main.js
   php build-zips.php
   php tests/smoke-test.php
   ```

4. **Real WordPress Test:** Install `dist/universal-adsense-kit-v2.zip` on a clean live/local WordPress site, complete the Setup Wizard + Autopilot, visually verify `dark-newsroom` headers & `ap-dark-mode` contrast in browser, and test Stage 1/2/3 cleanup transitions before advancing sprints.

---

## EXACT MODULE PLACEMENT MAP (`includes/` Isolation)

- **`universal-adsense-kit.php`:** Guard optional modules with `file_exists()`.
- **`includes/class-hybrid-starters.php` -> `stage1_paths()`:** Optional Micro JS Tool & H5 Hybrid starter builders (`TODO-404`, `405`, `707` H5).
- **`includes/class-precheck-crawler.php` -> `stage2_paths()`:** Google Bot parity probe, Cloudflare WAF helper, `ads.txt`/`sellers.json` match, chunked AJAX Broken-Link/Orphan/Mixed-Content/Hidden-CSS/Staging-Leak/`rel="sponsored"` crawler, `Permissions-Policy`, DNS MX, `/uploads/`, attribution query check (`TODO-101`–`105`, `703`, `704`, `801`, `802`, `805`, `806p2`, `807`, `901`, `902`, `904`, `PRO-03`).
- **`includes/class-content-ops.php` -> `stage2_paths()`:** Auto-Stagger scheduler, Thin-Post Consolidator feeding `uask_redirects_301`, GD/Imagick WebP optimizer, Audit JSON/MD exporter & 5-Error forensic grouping (`TODO-202`, `401`, `710`, `PRO-04`, `PRO-06`).
- **Protected Lean Runtime (`class-adsense-seo.php`, `class-indexing.php`, `class-languages.php`, `class-cleanup.php`):** `Person` `sameAs`, author archive `noindex`, `uask_redirects_301` handler, Site Kit guard, Day 1–14 Safe Ad Mode, Self-Click Shield, Ad-Limit Recovery Mode, Missed-Schedule Auto-Healer (with placeholder guard), compact `WebSub` ping, Pre-Cleanup JSON snapshot (`PRO-01`), mirrored into `build_mu_runtime_code()`.

---

## READY-TO-PASTE 2ND PC KICKOFF PROMPT (`LOCKED TO SPRINT 1 ONLY`)

Copy and paste this exact prompt on your **2nd PC** after putting [PLUGIN_UPGRADE_TODO_MASTER.md](file:///c:/Users/Abid/Desktop/Youtube_Bot/PLUGIN_UPGRADE_TODO_MASTER.md) into your repository root (`E:\abc\`):

```text
Read `PLUGIN_UPGRADE_TODO_MASTER.md` completely alongside the existing codebase in `src/plugin/universal-adsense-kit/`, `src/theme/advantage-press/`, `build-zips.php`, `tests/smoke-test.php`, and `includes/class-cleanup.php`.

YOUR IMMEDIATE TASK IS STRICTLY **SPRINT 1 ONLY** (`BUG-01` through `BUG-11`).
Do NOT implement Sprint 2, Sprint 3, or Sprint 4 items yet. After completing Sprint 1, we will test the rebuilt ZIP on a real WordPress site and inspect live browser screenshots before approving Sprint 2.

STRICT ARCHITECTURAL CONSTRAINTS:
1. Edit ONLY real source files under `src/plugin/universal-adsense-kit/` and `src/theme/advantage-press/`. NEVER overwrite `dist/universal-adsense-kit-v2-BACKUP.zip`.
2. Keep Official Google AdSense CMP (`cookie_notice = 0`, `use_google_cmp = 1`) popup-free; keep `AdVantage Press` zero-jQuery with inline SVGs only; never hardcode API keys.
3. For `BUG-10`, update all 10 languages in `UASK_Languages::get_ui_dictionary()` plus `tests/smoke-test.php`, and move `ap_inject_table_of_contents` to priority `12`.
4. After implementing `BUG-01` to `BUG-11`:
   - Add assertions in `tests/smoke-test.php` verifying Autopilot header/footer preset parity against `ap_get_header_presets()`/`ap_get_footer_presets()`, new 10-language UI keys, and `UASK_Cleanup::build_mu_runtime_code()` remaining <= 102,400 bytes.
   - Run `php -l` on all modified PHP files, `node --check` on all JS files (`admin.js`, theme `main.js`, etc.), `php build-zips.php`, and `php tests/smoke-test.php`.
5. Then STOP, present a clear summary of every Sprint 1 fix + exact verification output + a live browser testing checklist for the user, and wait for approval before touching Sprint 2.

Start now by inspecting `BUG-01` to `BUG-11` locations in the source files and presenting your exact Sprint 1 edit plan before writing code.
```

> **Later (Only AFTER Sprint 1 passes real WordPress & browser screenshot tests), run each next sprint one at a time:**
> *"Sprint 1 verified on live WordPress. Now inspect and implement **ONLY Sprint 2** from `PLUGIN_UPGRADE_TODO_MASTER.md` (guarding `file_exists()` for optional modules, keeping `build_mu_runtime_code()` strictly <= 102,400 bytes, and enforcing placeholder safety before `wp_publish_post()`). Run `php -l`, `node --check`, `php build-zips.php`, `php tests/smoke-test.php`, then STOP for review before Sprint 3."*

---

## CURRENT BUILD SYNC LEDGER (DEC 8, 2026 — `v2.2.0`)

- **Archive Built:** `dist/universal-adsense-kit-v2.zip` (`345,865` bytes); `dist/universal-adsense-kit-v2-BACKUP.zip` (`221,797` bytes) untouched.
- **Verified Smoke Suite & MU Cap:** `MU_RUNTIME_BYTES=99,294` (`<= 102,400` bytes), zero PHP/JS lint errors, full `tests/smoke-test.php` pass.
- **Implemented Additions Beyond Original Checklist:**
  - Step 6 optional Hero Banner toggle (`show_hero` default `0`), Companion Plugin installer (`litespeed-cache`, `fluent-smtp`, optional `google-site-kit`) with `@set_time_limit(60)`, `$skin->get_errors()`, & `isPluginInstallRunning` mutex, plus Step 6 GSC/Bing/GA4 fields.
  - `class-deep-health.php` (**DeepScan Health Monitor**, last submenu page, Stage 2 removed) with chunked + WP-Cron background scanning, 0–100 score, 4 pillars, Major Issues list, & live logs.
  - Pinterest/Yandex verification, IndexNow `ajax_test_indexnow` verification button, live `/llms.txt` conflict detection, lightweight 404 Monitor (`uask_404_log`, `autoload = false`) -> 1-Click 301 Redirect, and scoped admin CSS polish across Article Writer, AI Scanner, AI API Settings, SEO Settings (`.uask-seo-col` balanced layout & 2-col Ad Slots), and Audit bottom cards (leaving Wizard & Contact Inbox untouched).
