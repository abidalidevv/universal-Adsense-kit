# Universal AdSense Kit `v3.2.6` — Deep Audit Hardening Report

**Date:** 2026-12-28  
**Version:** `3.2.6` (baseline: `v3.2.5`, commit `d4ea00f`, tag `v3.2.5-verified`, backup preserved: `dist/universal-adsense-kit-v3.2.5-backup.zip`)  
**Scope:** Fix all **Critical / High / Medium / ADD** findings from the 3-angle deep read-only audit of `v3.2.5` — while **strictly skipping `REMOVE (Dead / Harmful Code)`** per owner instruction (dead CSS, `#uask_research_method`, `garden_bed_volume_litres()`, `build_clean_alt_text()`, legacy transient deletes, inline TOC styles, and the 2nd bounded HTML retry block remain preserved intact).

---

## 1. Final Release Artifacts & Exact Hashes

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` (`v3.2.6`, 46 entries, CRC OK) | `525,527` | `7a813abe472d10f0fcad6490cd8228c2aa6a79b2d7a29dcb3128ff386df52e4b` |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` (`v3.2.6`, 22 entries, CRC OK) | `59,224` | `873a93ac0a736ccabd3ab69c136b1492ab529053a276270f1540c14b7b8dd87e` |
| `src/plugin/universal-adsense-kit/assets/admin.css` (unchanged / locked) | `43,178` | `6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2` |
| Generated Stage 3 MU runtime (`UASK_Cleanup::build_mu_runtime_code()`) | `85,380` | `f2454481af1c77556f098da104f987c1a95a189755d6d497ad78216550a2a760` |
| Preserved `dist/universal-adsense-kit-v3.2.5-backup.zip` | `522,515` | `6b88641c70311d297af7adcc5e60b19f3edc5f771de68fad2f1ff75ef13f39ec` |

- **MU Runtime Headroom:** `85,380 / 90,000` strict (`4,620` B spare), `85,380 / 102,400` hard cap (`17,020` B spare), `lint_ok=true`.
- **Cleanup Manifests:** `STAGE1_COUNT=11`, `STAGE2_COUNT=26`.
- **MU Upgrade Allowlist:** `v3.2.5` MU SHA-256 (`60b758efcc46165b5d6efa3b7f8f1956cedd50c57dc5986115e8998aab268857`) added to `class-cleanup-files.php::mu_plan()`.
- **HTML Guides:** `documentation.html` & `dist/SETUP-GUIDE-ROMAN-URDU.html` synced to `v3.2.6`; `5/5` PNG screenshots intact in both.
- **Hard Locks Preserved:** `default_api_keys()` empty, `SECRET_SCAN=CLEAN`, free-tier only (`cerebras → groq → openrouter → gemini`), `3+` Owner Facts enforced, `[VERIFY]`/`[ADD YOUR OWN]` publish lock active, `cookie_notice=0`/`use_google_cmp=1`, `show_hero=0`, `auto_webp_upload=0`, `auto_image_alt=0`, `15`-article `ADVISORY`, `admin.css` unchanged.

---

## 2. All Fixes Implemented in `v3.2.6`

### Theme, Wizard & Branding (Track A)
- **`src/theme/advantage-press/functions.php`:** Parent `'ap-style'` now loads `get_template_directory_uri() . '/style.css'` (fixes child theme missing parent CSS & double-loading child CSS).
- **`src/theme/advantage-press/style.css`:** Scoped `body.ap-rel-st-grid-2 .ap-related .ap-grid-3` so homepage/archive 3-column grids never collapse on tablets.
- **`src/theme/advantage-press/inc/performance.php`:** Standalone post-uninstall Auto Ads now fail closed and respect `safe_ad_staging`, `uask_approved_date`, and `ad_limit_recovery`.
- **`src/theme/advantage-press/inc/template-tags.php`:** Fixed TOC `$offset` advance on pre-ID'd headings, switched `<h2` lookup to case-insensitive `stripos()`, and added static-cached `ap_cached_page_url( $slug )` helper.
- **`includes/class-autopilot.php`:** Fixed offline fallback keys (`about-us`, `editorial-policy`, `contact-us`), replaced unguarded `UASK_Similarity::THRESHOLD` with `$threshold`, and guarded `mb_strlen()` via `ulen()` for PHP 7.4 hosts without `mbstring`.
- **`includes/class-niche-blueprints.php`:** Returned `$about_html` so **Operating Location** is preserved on English About Us pages.
- **`includes/class-branding-generator.php`:** Unique SVG gradient IDs (`static $gseq`) and safe `custom_logo` preservation (only removes `custom_logo` when it matches `uask_brand_logo_id`).
- **`includes/class-setup-wizard.php` & `assets/admin.js`:** Preserves locked `palette`/`custom_accent`/`header_style`/`footer_style` on wizard reruns (`profile_revision > 0`), splits `first_name`/`last_name` safely (skips overwriting on editorial team names), and forwards all Step 5 `trust_facts[...]` inputs during Preview AJAX.

### Security, Runtime, Contact Form, Indexing & Cleanup (Track B)
- **`universal-adsense-kit.php`:** Restricted REST lazy-load check to actual path prefix `0 === strpos( $path, '/wp-json/' )` or `isset( $_GET['rest_route'] )`. *(Note: `uask_audit_revision` invalidation remains synchronous after `phase2-wordpress:168` proved deferring to shutdown invalidated same-request `start_scan()` signatures.)*
- **`includes/class-contact-form.php`:** Strict `cf7_shortcode` allowlist (`~^\[contact-form-7\b[^\]]*\]$~i`), server-side field length caps (`120`/`160`/`200`/`5000`), rate-limit transient written only on stored insert, and **`POST`-only** Inbox `Mark Read` / `Delete` forms (with confirm dialog).
- **`includes/class-adsense-seo.php`:** Validated `uask_approved_date` (`YYYY-MM-DD`) and `cf7_shortcode` on save; stripped private routing/emails/tokens/raw ad slots + added `nocache_headers()` in `handle_export_json()`; throttled repeat-hit 404 early returns; `@unlink($dest)` on failed WebP meta update; used raw `post_title` for auto featured ALT.
- **`includes/class-cleanup.php`:** Fixed MU `<atom:link rel="hub">`, added localhost/password/dedupe guards to MU WebSub hook; hardened `apply_config_snapshot()` with key allowlisting, `cf7_shortcode`/date/threshold/redirect/language validation, and `absint()` on `nav_menu_locations`.
- **`includes/class-cleanup-files.php`:** Fixed `real()` for managed-host parent symlinks and Windows drive-letter casing; added `v3.2.5` MU SHA-256 to `mu_plan()`.
- **`includes/class-indexing.php`:** Skipped password-protected posts, moved dedupe lock after eligibility checks, expanded local/private host detection, hardened `ajax_test_indexnow()` (`wp_safe_remote_get`, `redirection => 0`, exact trimmed match), and guarded `'0000-00-00 00:00:00'` in `ensure_sitemap_lastmod()`.
- **`includes/class-languages.php`:** Added `static $dict = null;` cache in `get_ui_dictionary()` (eliminates repeated 54 KB array allocation on every non-English UI translation call).

### AI, Media, Contribution, Scanner, Readiness & Content Ops (Track C)
- **`includes/class-ai-writer.php`:** Added `'openai' => 'UASK_OPENAI_API_KEY'` env mapping, replaced `md5($api_key)` transient key with `wp_hash()`, included HTTP `status` on Gemini errors, added `/u` flag on `parse_structured_response()` bullet regex, skipped cross-provider failover on `400`/`401`/`403`/`uask_incomplete`, and removed 16s cap when no fallback keys exist.
- **`includes/class-ai-settings.php`:** Rejected masked (`*`) key overwrites, validated `detector_url` scheme/host on save.
- **`includes/class-ai-scanner.php`:** Gated localhost dev bypass behind `UASK_ALLOW_LOCAL_DETECTOR`, rejected `PHP_URL_PASS`, and capped remote scan timeout at `25s` (no 90s PHP worker hang).
- **`includes/class-media-tools.php`:** Fixed European **`0,500` → `0.5`** decimal parsing (prevented silent 1000× corruption to `500`!), added `wp_slash()` & `_uask_source_record` write checks in `save_attachment_metadata_atomic()`.
- **`includes/class-content-ops.php`:** Persisted `uask_merge_recovery` snapshot **before** publishing replacement post in `consolidate()`, added `nocache_headers()` and `self::md()` escaping on export `title`/`reference`.
- **`includes/class-independence-tools.php`:** Cached attachment SHA-256 hashes in `_uask_file_sha256` (`filesize:filemtime` keyed — avoids 4 GB re-hashing!) and added `is_scalar()` guard on imported signature tokens.
- **`includes/class-contribution.php` & `class-precheck-crawler.php` & `class-deep-health.php` & `class-readiness-report.php`:** Added `class_exists()` guards for sibling calls, validated `it.fix_url` `https?://` scheme, validated `exception_post_id` exists as `post_type === 'post'`.
- **`assets/editor-check.js` & `assets/article-writer.js`:** Paused `updateMeter` polling when `document.hidden` and guarded `navigator.clipboard.writeText()` with `.catch()`.

---

## 3. Verification Matrix (EXACT Final ZIP `7a813abe...`)

| Suite / Check | Status | Evidence |
|---|---|---|
| **Static Lint, Smoke & `PHP 7.4` Audit** | **PASS** | `68` PHP `0` err; `5/5` JS `0` err; `PHP74_TOKEN_AUDIT: 51/51 0 issues`; `smoke-test.php` PASS (incl. `v3.2.6` regressions); `ml-no-mbstring.php` PASS; `MU_RUNTIME_BYTES=85,380` (`lint_ok=true`); `admin.css` locked SHA-256 match |
| **Secret Scan** | **PASS** | `SECRET_SCAN=CLEAN` before commit & GitHub push |
| **All 13 WordPress Suites** | **PASS** | `phase4`–`phase11`, `sprint1`, `ml-wordpress`, `phase2`, `phase1+3-seq+p3browser`, `phase1-faults-direct` ALL PASS |
| **Chrome E2E (`18/18`)** | **PASS** | Wizard 6 steps, P8 lifecycle (`409` undo, `200` regen kept, `0` broken live), P11 `51` sites/`1,275` pairs, Inbox `390px`, Urdu/Arabic RTL `390px`, `v3.2.4` Master-Prompt UI (`Ext:0`), `v3.2.5` Clean Em-Dashes (`3→0` preserving URL), P9 consistency, `0` JS errors |
| **Classic Editor Chrome E2E** | **PASS** | `classic=true`, `p8_box=true`, `p3_box=true`, chart `0.004`/`1,400` persisted & live, `0` JS errors |
| **Skipped per Owner** | **SKIPPED** | `REMOVE (Dead / Harmful Code)` list and **Phase `F`** |
| **External Owner Actions** | **PENDING** | Rotate 6 pasted test API keys in dashboards; run 5–10 staging websites pilot (`dist/STAGING-PILOT-CHECKLIST.md`) |
