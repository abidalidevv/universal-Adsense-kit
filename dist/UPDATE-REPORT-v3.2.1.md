# Universal AdSense Kit v3.2.1 — Production Readiness Audit & Regression Report

**Date:** 2026-12-27  
**Version:** `3.2.1` (baseline backup preserved: `dist/universal-adsense-kit-v3.2.0-backup.zip`)  
**Scope:** Full `P0–P11` (including `ML` and `Sprint 1`) production readiness audit, verified bug fixes, UI integration for disconnected panels (`P9`, `P10`, `P11`), narrowly scoped Contact Inbox `390px` mobile CSS fix (Setup Wizard untouched), full PHP/JS/WordPress/Playwright verification.  
**Out of Scope (Not Started):** AI Model Benchmark/Tuning, Phase `F` (Flippa/Portfolio), live Hostinger/production deployment, remote GitHub push.

---

## 1. Release Artifacts & Verified Hashes

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` (v3.2.1, 46 entries, CRC OK) | `490,555` | `33379eb523e700beb37047902a7f694c13ca2791c50f487bd1795bb971d303dd` |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` (v3.2.1, 22 entries, CRC OK) | `58,756` | `660012a1f32a7b0e212fe8f49ba59d1194cde03bfb67be2eb789698ae68e5786` |
| `src/plugin/universal-adsense-kit/assets/admin.css` (authorized Inbox 390px fix) | `43,178` | `6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2` |
| Generated Stage 3 MU runtime (`UASK_Cleanup::build_mu_runtime_code()`) | `84,245` | `a4fd7951f2a5cb4ab18f23eaf6b20aaccf6496171ca24109b8a79d83699c6f15` |
| Preserved `dist/universal-adsense-kit-v3.2.0-backup.zip` | `486,147` | `8bb32a3f27277ea09315de238a0833d7c03a330f0659f0bbfad25330ac609828` |

- **MU Runtime Headroom:** `84,245 / 90,000` strict (`5,754` B spare) and `84,245 / 102,400` hard cap (`18,155` B spare).
- **Cleanup Manifests:** `STAGE1_COUNT=11`, `STAGE2_COUNT=26`.
- **HTML Guides:** `documentation.html` and `dist/SETUP-GUIDE-ROMAN-URDU.html` synced to `v3.2.1` (`v3.2.0=0`), **all `5` embedded PNG screenshots preserved in both files**.

---

## 2. Hard Locks & Safety Invariants Verified

| Lock | Value / Status |
|---|---|
| `default_api_keys()` | Empty (`array()`) |
| Google CMP | Forced (`cookie_notice=0`, `use_google_cmp=1`) |
| `.ap-hero` default | `0` |
| `auto_webp_upload` default | `0` (opt-in, originals retained) |
| `auto_image_alt` default | `0` (opt-in, empty `alt=""` respected) |
| `15`-article depth check | `ADVISORY` |
| Setup Wizard CSS | Untouched (only `.uask-inbox-page .uask-inbox-table-wrap` `@media (max-width: 782px)` appended to `assets/admin.css`) |
| Historical backups (`v2.2.0`–`v3.2.0`) | Preserved untouched |
| Main repo HEAD (`426cc52`) & GitHub remote | Untouched; no remote push |

---

## 3. Defects Found & Fixed in `v3.2.1`

### Critical / High Runtime Bugs Caught During Audit & Live WP/Browser Testing
1. **`includes/class-article-writer.php:375` (RELEASE-BLOCKER caught by `sprint1-wordpress.php`):** `UASK_AdSense_SEO::claim_lease()` returns an `int` expiry timestamp (`$until`), NOT a `string`. The `is_string( $lease )` guard prevented `release_lease()` from ever running, permanently locking Article Writer saves for `120`s after the first save. **Fixed:** `false !== $lease`. Audited all other `claim_lease`/`release_lease` callers — all clean.
2. **`src/theme/advantage-press/functions.php:160` (caught by live Playwright Chromium):** `ap_wrap_responsive_tables()` regex lacked `\s*` between `<figure class="wp-block-table">` and `<table>`, causing `figure.wp-block-table` blocks to be double-wrapped inside `.ap-table-wrap`. **Fixed:** added `\s*`; verified `nestedWrap === 0` in Chromium and added smoke regression check.
3. **`includes/class-site-profile.php`:** Owner-locked profile fields were vulnerable to overwrite on non-`'owner'` saves (including wizard re-runs). **Fixed:** owner-locked fields resist all non-`'owner'` saves after initial creation (`$cur_rev > 0`), while initial `'wizard'` creation (`$cur_rev === 0`) still sets `locked_fields`.
4. **`includes/class-autopilot.php`:** Locking `palette` did not restore saved `custom_accent`. **Fixed:** restores `$out['accent']` when `palette` is locked.
5. **`includes/class-contact-form.php` & `assets/admin.css`:** Contact Inbox overflowed `390px` mobile viewports (`497px`+), and `Reply-To` display name lacked header-char stripping. **Fixed:** stripped `, ; < > " \r \n`, wrapped table in `.uask-inbox-table-wrap` with narrowly scoped `@media (max-width: 782px)` CSS. Verified in Chromium at `390x844`: `docScroll=390, winWidth=390, wrapClient=368, wrapScroll=1101, overflowX=auto`.
6. **`includes/class-cleanup.php`:** Uninitialized `$abandoned_launch` warning when `$pending === true`; `apply_config_snapshot()` sanitized `uask_seo_settings` keys.
7. **`includes/class-cleanup-review.php`:** `inbox_export()` guards missing table (`['count'=>0,'messages'=>[]]`); `redirects_301` checks `is_array()`.
8. **`includes/class-content-ops.php`:** `restore_merge()` ignores volatile WP meta (`_edit_lock`, `_edit_last`, `_pingme`, `_encloseme`).
9. **`includes/class-media-tools.php`:** Tightened SSRF private-IP checks (`[::1]`, `127.*`, `169.254.*`); added `padding_px` to watermark derivative hash.
10. **`includes/class-hybrid-starters.php`:** Enforced `https` scheme + `sandbox="allow-scripts allow-same-origin"` on H5 iframe; null-safe `get_edit_post_link()` fallback.
11. **`includes/class-ai-writer.php`:** Fixed `len_in` false-positive on `"In 2025 in review"`; fixed case-insensitive modal `"May"` exclusion; ran `find_numeric_contradictions()` across full `$draft`.
12. **`includes/class-readiness-report.php` & `includes/class-readiness-audit.php`:** `$has_unk` triggers only on `'review'`/`'critical'`; fixed `0`-post false-PASS on Featured Images Under 150 KB (`'advisory'`); fixed double-escaped `ga4_measurement_id`; displays capped `score_capped`.
13. **`includes/class-independence-tools.php`:** Fixed missing `'independent-theme'` classification (`! $is_ap && '' !== $theme_slug`); added `'stage1-lean'` (`5` modes total); wrapped `inbox_count()` in `try/catch`; added `mb_strtolower()` fallback.
14. **`includes/class-maintenance-planner.php`:** Fixed `example.com` double-count vs `$wrong_brand`; exact `<a href>` matching for orphan check; handled `'0000-00-00 00:00:00'`; added `truncated => count($q) >= 200`; `mb_strtolower()` fallback.
15. **`includes/class-contribution.php`:** Null-safe `get_post($id)` check and `'Needs review'` label when `score` is `null`.
16. **`includes/class-setup-wizard.php` & `assets/admin.js`:** Synced `paletteColors` to all `16` palettes (`ap_get_palettes()` dynamic loop verified), `fontList` to `8` non-RTL stacks, legacy `'centered' => 'veen-dot-light'`, preserved all `8` P6 fields on JSON import, stopped `applyIdentity()` from clobbering user design selections, preserved 6 design toggle/threshold keys on save, updated `"All 6 palettes"` → `"All 16 palettes"`.
17. **`src/theme/advantage-press/`:** Fixed `.ap-related-posts` → `.ap-related` & `.ap-related-card` → `.ap-card` in `style.css`; fixed `footer.php:348` `charcoal-editorial` CTA link from `contact-us` to `$ed_url` (`editorial-policy`); removed double `esc_html()` in `ap_local_title()`; guarded `$a_id` in `archive.php`.
18. **`includes/class-cleanup-files.php`:** Added `v3.2.0` MU SHA-256 to `mu_plan()`.
19. **UI Integration Wiring:**
    - `P9`: `#uask-readiness-v3-panel` (5-bucket summary, sanitized JSON export, Rejection Recovery Log form & handlers `uask_export_readiness_v3`, `uask_record_rejection`, `uask_resolve_rejection`).
    - `P10`: Exposed all `5` `hybrid_kind` reader tools (added `garden-soil-calculator` & `electricity-cost-calculator`; `6` `<option>` items including default) + read-only `#uask-maintenance-panel`.
    - `P11`: `#uask-independence-panel` (live `measure_dependencies()` status & blockers) inside `render_cleanup_card()`.

### Test Suite Updates Made Deliberately
- Bumped version assertions across `tests/` to `3.2.1`.
- Updated `tests/phase{4..11}-wordpress.php` `admin.css` SHA-256 pin from old `543b9a06...` to authorized Contact-Inbox-scoped `6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2`.
- Updated `tests/phase10-wordpress.php` `stage2_paths()` assertion from `25` to `26` (P11 added `class-independence-tools.php`).
- Updated `tests/phase11-wordpress.php` for `5` modes & `'independent-theme'`.
- Added `v3.2.1` regression checks in `tests/smoke-test.php` (incl. `table-wrap \s*`).

---

## 4. Requirement-by-Requirement Audit Matrix (`P0–P11`, `ML`, `Sprint 1`)

| Phase / Area | Status | Evidence |
|---|---|---|
| **P0** — Baseline, Backups & Git Isolation | **PASS** | `v2.2.0`–`v3.2.0` backups preserved; main repo HEAD `426cc52` untouched; isolated `v3.2.1` clone & bundle verified |
| **P1** — Safe Cleanup (Stage 1/2/3, MU, Rollback, Reinstall) | **PASS** | `phase1+3-seq-mu-reinstall`: `seed, guards, one, p3:setup, two, p3:clean, lean, forms, three, mu, reinstalled` all OK; `phase1-faults-direct`: `seed, forms, faults, recovery, resume, more, public, protected` all OK |
| **P2** — Audit Accuracy, 404 Concurrency, Cron & DNS Disabled | **PASS** | `phase2-wordpress` (`disable_functions=gethostbyname,gethostbynamel,dns_get_record`): `visit1-27`, `log`, `starter`, `seed`, `resume` all OK (`log_warnings=0`) |
| **ML** — 117 Language-Niche Pairs, RTL, MU Parity | **PASS** | `ml-no-mbstring.php` PASS; `ml-wordpress`: `setup`, `regular`, `handoff`, `mu` all OK (digest `ba51ce97d4c98d1108c77f5d39b3a574a1b4b885928a0393060ade0d24e88281`); Chromium `390px` Urdu RTL `dir=rtl, lang=ur, 390/390` |
| **P3** — Original Contribution Checker (60 Qs, REST, Browser) | **PASS** | `phase3-wordpress` + real Playwright `phase3-browser.py`: Posts Check Now, RTL, 60 cards, score stability, sanitized decisions, stale tab, nonce/reason, subscriber denial, private JSON export, stale invalidation, reset all OK |
| **P4** — Site Profile v1, Locks, 47 Specializations, 30–42 Plans | **PASS** | `phase4-wordpress`: ALL PASSED (`log_warnings=0`); owner-lock precedence fixed & smoke-verified |
| **P5** — Truthful Trust Pages & Drift/Copy Checks | **PASS** | `phase5-wordpress`: ALL PASSED (`log_warnings=0`) |
| **P6** — Design Engine v3 (16 Palettes, 9 Fonts, 81/100 Unique) | **PASS** | `phase6-wordpress`: ALL PASSED (1 CLI noise warning from WP core `general-template.php:4122` missing `SERVER_NAME`); `ap_get_palettes()` dynamic loop verified; `nestedWrap=0`, `footer.php` CTA → `editorial-policy` |
| **P7** — AI Guards (Semantic, Polarity, Units, Contradiction) | **PASS** | `phase7-wordpress`: ALL PASSED (`log_warnings=0`); `len_in` & modal `"May"` fixes verified |
| **P8** — Media Tools (Validation, Reversible Watermark, 180L Chart) | **PARTIAL** | Backend engine & SSRF/padding fixes **PASS** in `phase8-wordpress` (`log_warnings=0`), **but no editor/Media Library UI panel exists yet** (backend-only) |
| **P9** — 5-Bucket Readiness v3, Export & Rejection Log | **PASS** | `phase9-wordpress`: ALL PASSED (`log_warnings=0`); `#uask-readiness-v3-panel` verified live in Chromium |
| **P10** — 5 Reader Tools & Read-Only Maintenance Scanner | **PASS** | `phase10-wordpress`: ALL PASSED (`stage2_paths=26`, `log_warnings=0`); `#uask-maintenance-panel` + `hybrid_kind_options=6` verified live in Chromium |
| **P11** — Independence Modes & Comparator | **PASS** | `phase11-wordpress`: ALL PASSED (`5` modes, `independent-theme`, `log_warnings=0`); `#uask-independence-panel` verified live in Chromium |
| **Sprint 1** — Rewriter Fact Guard, Long Check, Double-Save, Merge Rollback | **PASS** | `sprint1-wordpress`: `PASS purge + MU_RUNTIME_BYTES=84245` (`log_warnings=0`) after fixing `class-article-writer.php:375` `false !== $lease` |
| **Browser UI (All Screens + Mobile 390px + RTL)** | **PASS** | System Chrome Playwright: `15/15` functional/UI/mobile/RTL/table-wrap/footer-CTA/zero-pageerror checks PASS (3 harness notices strictly WP core: `/favicon.ico` 404, `s.w.org` emoji SVG, rapid-navigation `ERR_ABORTED`) |
| **PHP / JS Syntax & Archive Integrity** | **PASS** | `PHP_LINT_COUNT=67 FAIL=0`; `5/5` JS `node --check` OK; both ZIPs CRC OK |

---

## 5. Remaining Limitations & Deferred / Untested Items (Honest List)

- **`P8` UI Wiring (`PARTIAL`):** `class-media-tools.php` has complete backend validation, reversible watermarking, and chart SVG generation, tested via `phase8-wordpress.php`, but has no Gutenberg/Media Library modal UI yet.
- **Minor Deferred Code Hygiene (Non-Blocking):**
  - `uask-ai-detector/`: minor `attention_mask` guard and unweighted model averaging left untouched (AI model pass deferred per scope).
  - `class-contact-form.php`: GET delete action uses nonce; switching to POST is a future hardening improvement.
  - `class-cleanup.php` `handle_restore_snapshot()`: scoped to current site's options; no `is_multisite()` block (matches `handle_export_snapshot()`).
  - `class-content-ops.php`: `"2–4"` helper copy vs `2–5` validation limit.
  - `class-deep-health.php` `MEDIUM` pill styling minor mismatch.
  - `class-precheck-crawler.php` contact email fallback / `class-trust-pages.php` `check_copy()` minor polish.
  - Urdu RTL `390px` header wordmark (`Seedling Lab`) wraps tightly beside logo icon in `news-masthead` style (zero page overflow, cosmetic only).
- **Untested Environments (`UNTESTED`):**
  - Live shared hosting (Hostinger / LiteSpeed / Apache `.htaccess` / real WP-Cron / real PHP `mail()` & SMTP delivery).
  - Live external AI provider APIs (Gemini, OpenRouter, Cerebras, Groq, OpenAI) & self-hosted `uask-ai-detector` Python API.
  - Imagick runtime (local suite exercised GD).
  - PHP `7.4` and WordPress `6.0` compatibility matrix (tested on local PHP `8.x` / WP `7.1.5` / MariaDB `10.4.32`).
  - Live Google AdSense, Search Console, GA4/GTM, IndexNow, and Google CMP banner verification.
  - Native-speaker editorial review of localized copy across all 10 languages.
