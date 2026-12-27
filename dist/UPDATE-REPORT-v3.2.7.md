# Universal AdSense Kit `v3.2.7` — Focused Reliability Patch Report

**Release Date:** 2026-12-28
**Baseline:** `v3.2.6-verified` (`commit b1f6b7a3b0205f120b9cb1da3637dfaf3afa2277`, installer SHA-256 `7a813abe472d10f0fcad6490cd8228c2aa6a79b2d7a29dcb3128ff386df52e4b`)
**Scope:** Focused Reliability Patch ONLY (zero unrelated features, zero live deployment, Phase `F` skipped, skipped `REMOVE` list preserved, 2nd HTML recovery retry preserved).

---

## 1. Release Artifacts & Integrity Hashes

| Artifact | Bytes | SHA-256 |
|---|---|---|
| `dist/universal-adsense-kit-v2.zip` | `526,565` | `50d57a63c95076a67fceb26325c9b1a2fdf1f2405719f43bfc76f51d2fff6110` |
| `dist/universal-adsense-kit-v3.2.7-backup.zip` | `526,565` | `50d57a63c95076a67fceb26325c9b1a2fdf1f2405719f43bfc76f51d2fff6110` |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` | `59,223` | `f9cf9454cee716794c76d4686b5b4d3034b35eb88b77b88e628ecb1afb3b6b3e` |
| `assets/admin.css` (LOCKED — untouched) | — | `6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2` |
| Generated MU Runtime (`uask-runtime.php`) | `85,380` | `5ec6c1d4c139914e353c23ece9bd7f8b017ecf8aad9313c935ce01ae8bfe6257` |

- **MU Headroom:** `4,620` B under strict `90,000` B ceiling · `17,020` B under hard `102,400` B ceiling.
- **Stage 1 / Stage 2 Cleanup Paths:** `11` / `26`.
- **Secrets Scan:** `CLEAN` (`default_api_keys()` empty; zero API keys anywhere in code, logs, or ZIPs).
- **Embedded HTML Guide Screenshots:** `5/5` PNGs preserved in both `documentation.html` and `dist/SETUP-GUIDE-ROMAN-URDU.html`.

---

## 2. Exact Fixes Implemented in `v3.2.7`

1. **Content Ops Merge Snapshot Verification & Rollback Cleanup (`includes/class-content-ops.php`)**
   - After publishing the replacement post, `update_option( 'uask_merge_recovery', $snapshot, false )` is now strictly verified (`!== false` AND read-back equality) **BEFORE** installing redirects in `uask_redirects_301`.
   - **Bonus real bug caught during `v327-wp-faults.php` testing:** When `update_option( 'uask_merge_recovery', ... )` failed after `$snapshot['url']` was populated in memory, `restore_merge()` previously compared `$stored === $snapshot` and skipped deleting the DB snapshot (whose `url` was still `''`), blocking subsequent merges. Fixed to match `id`, `posts`, and `map` safely so stale snapshots from the exact rolled-back merge are always cleared without touching another concurrent merge's snapshot.
   - Covered by live WordPress fault-injection tests (`tests/v327-wp-faults.php`) across: snapshot update failure, publish replacement failure, redirect map write failure, and post-redirect interruption.

2. **AI Fallback Error Consistency (`includes/class-ai-writer.php`)**
   - Added `is_non_retryable_error()` helper returning `true` for HTTP `400`, `401`, `403`, and `uask_incomplete`.
   - Enforced inside **both** primary and backup provider loops in `dispatch_with_fallback()`, preventing secondary auth/bad-request/incomplete errors from cascading to further providers.
   - Verified with mocked-HTTP suite (`tests/v327-reliability.php`): primary `401` (`1` call), `503→401` (`2` calls), `503→403` (`2` calls), `503→400` (`2` calls), `503→incomplete` (`2` calls).

3. **ONE Shared 25-Second Wall-Clock AI Deadline (`includes/class-ai-writer.php`)**
   - Preserved the 2nd bounded HTML recovery retry (per owner instruction).
   - Added `$shared_deadline` parameter to `dispatch_with_fallback()` and passed one single `$shared_dl = microtime( true ) + 25` across primary attempt, model discovery (`fetch_accessible_models()`), fallback providers, and the 2nd HTML recovery retry in `intro_outline`, `section`, and `faq_close`. Tightened `openai` floor from `max( 5, ... )` to `max( 4, ... )` so timeout never overshoots.
   - Verified `< 4s` remaining returns `uask_ai_budget` with `0` HTTP calls.

4. **Large-Site Performance Improvements**
   - **Article Writer (`includes/class-article-writer.php`):** Cached `get_internal_link_candidates()` in transient `uask_aw_intlinks_<sha256>` (300s TTL, keyed by synchronous `uask_audit_revision` + category/topic/focus_kw/exclude_post_id).
   - **Readiness Audit (`includes/class-readiness-audit.php`):** Aggregated P3 contribution state per 100-post batch inside `collect_live_post_inventory()`, adding `no_found_rows => true`, `update_post_term_cache => false`, `clean_post_cache()`, and `unset( $posts, $batch_eligible )` to bound RAM while preserving complete coverage.
   - **Independence Tools (`includes/class-independence-tools.php`):** Bounded first-run uncached media hashing to `$hash_budget = 60` images/request, reporting `media_pending` and `coverage_mode = 'sampled'` until all images are cached (then `media_pending = 0`, `coverage_mode = 'complete'`).

5. **Cleanup Residue Purge (`includes/class-cleanup.php` & `includes/class-cleanup-files.php`)**
   - Explicitly purged `_uask_file_sha256` postmeta (with DB verification) and dynamic transients (`uask_aw_intlinks_*`, `uask_mu_ws_*`, `uask_cf_rate_*`) in `purge_cleanup_state()` while leaving published posts, media attachments, and required runtime options untouched.
   - Added `v3.2.6` MU SHA-256 (`f2454481af1c77556f098da104f987c1a95a189755d6d497ad78216550a2a760`) to `UASK_Cleanup_Files::mu_plan()`.

6. **Test Suite Updates**
   - Added `tests/v327-reliability.php` (mocked-HTTP fallback/deadline + static guards).
   - Added `tests/v327-wp-faults.php` (live WordPress + MariaDB fault-injection, cache invalidation, incremental 65-image hashing, and cleanup purge).
   - Updated stale `$deadline` string assertion in `tests/smoke-test.php:452`.

---

## 3. Verification Summary (ALL Against Exact Final SHA-256 `50d57a63...`)

| Suite / Check | Result | Notes |
|---|---|---|
| PHP syntax (`php -l`) | **PASS (`70/70`)** | `0` errors |
| JS syntax (`node --check`) | **PASS (`5/5`)** | `0` errors |
| `tests/smoke-test.php` | **PASS** | All prior regressions including `v3.2.3–v3.2.6` |
| `tests/ml-no-mbstring.php` (`php -n`) | **PASS** | Urdu/Arabic/decimals without `mbstring` |
| `tests/v327-reliability.php` | **PASS** | `401`, `503→401`, `503→403`, `503→400`, `503→incomplete`, `<4s` budget |
| Generated MU lint & size | **PASS** | `85,380` B (`lint_ok=true`, Stage 1 `11`, Stage 2 `26`) |
| `PHP 7.4` **static token audit** | **PASS (`51/51`, `0` issues)** | **Token-level only** — actual `PHP 7.4` runtime NOT yet executed locally |
| `13` existing WP + MariaDB suites | **PASS (`13/13`)** | `phase4–11`, `sprint1`, `ml`, `phase2`, `phase1+3+browser`, `phase1-faults-direct` |
| `tests/v327-wp-faults.php` (WP + MariaDB) | **PASS (`7/7` checks)** | Snap-update fail, pub fail, redir fail, post-redir fail, link cache, 65-img budget, purge |
| Real Chrome E2E (`playwright-browser-full`) | **PASS (`18/18`, `0` page errors)** | All 6 Wizard steps, P8 lifecycle, P11 51-site, Inbox/UR/AR 390px, Writer, P9 |
| Classic Editor E2E | **PASS (`0` page errors)** | P8/P3 boxes, chart `0.004`/`1,400` reload + live frontend |

---

## 4. Honest Remaining External Items (Not Tested Locally)

1. **Actual `PHP 7.4` runtime execution** (local environment is PHP `8.x` / WP `7.1.5` / MariaDB `10.4.32`; token audit passed `51/51` with `0` issues).
2. **Real AI Article Writer / Rewriter editorial audit** & native-speaker multilingual review (Urdu, Arabic, German, etc.).
3. **5–10 Hostinger / shared-hosting staging pilot** using `dist/STAGING-PILOT-CHECKLIST.md` (`Imagick`, real WP-Cron, SMTP/FluentSMTP, LiteSpeed Cache exclusions, Google CMP, real Search Console/AdSense) before 100+ site rollout.
4. **Rotate the 6 test API keys** pasted earlier in chat.
