# Universal AdSense Kit v3.2.3 — Production Integrity & Edge-Case Hardening Report

**Date:** 2026-12-27  
**Version:** `3.2.3` (baseline: `v3.2.2`, commit `15fde04`, tag `v3.2.2-verified`, backup preserved: `dist/universal-adsense-kit-v3.2.2-backup.zip`)  
**Scope:** Reproduce and harden all 6 independent `v3.2.2` review areas — watermark lifecycle safety (plus 3 real Windows/lease bugs caught during live Chrome E2E), atomic media metadata integrity, exact chart factual precision, 100–150+ site cross-batch portfolio comparison, paginated 501/1,001-post readiness inventory & mandatory evidence gating, and full 6-step Wizard + live Chrome E2E verification — **ALL executed against ONE exact final ZIP SHA-256**.  
**Out of Scope (Not Started):** AI Model Benchmark, Phase `F` (Flippa/Portfolio), paid APIs, live Hostinger/production deployment, remote GitHub push.

---

## 1. Final Release Artifacts & Exact Hashes

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` (`v3.2.3`, 46 entries, CRC OK) | `514,783` | `5bfba8d18d31db055edf9677d43a70c21006198cea57a77703cfa11327cd3bc5` |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` (`v3.2.3`, 22 entries, CRC OK) | `58,895` | `3eb7b9d84d533963005abb16502574fcf3563e1dbecdce69fa28fafe9996ef4f` |
| `src/plugin/universal-adsense-kit/assets/admin.css` (unchanged / locked) | `43,178` | `6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2` |
| Generated Stage 3 MU runtime (`UASK_Cleanup::build_mu_runtime_code()`) | `84,245` | `958351123d91411cb01a2591d3bad574ec787c7610bf709e92e55f89365a555d` |
| Preserved `dist/universal-adsense-kit-v3.2.2-backup.zip` | `507,170` | `084e57272ed126c0970d426c26bd7c37c1340d077f4cc0acc5503391828ae10b` |

- **MU Runtime Headroom:** `84,245 / 90,000` strict (`5,755` B spare), `84,245 / 102,400` hard cap (`18,155` B spare), `php -l` PASS.
- **Cleanup Manifests:** `STAGE1_COUNT=11`, `STAGE2_COUNT=26`.
- **MU Upgrade Allowlist:** `v3.2.2` MU SHA-256 (`1cee7343bd08e180a384d09ef34973dd82c2471d849cd07176831fd9622737d9`) added to `class-cleanup-files.php::mu_plan()`.
- **Root Cleanup & Backups:** `v2.2.0`–`v3.2.2` backups preserved untouched; zero stale root-level ZIPs; main repo HEAD `426cc52cbc0cea76e20cc9a5b176802e877f7cc3` untouched.
- **HTML Guides:** `documentation.html` and `dist/SETUP-GUIDE-ROMAN-URDU.html` synced to `v3.2.3`; `5/5` PNG screenshots intact in both.

---

## 2. Hardening Fixes & Genuine Bugs Caught During E2E

### A. Watermark Lifecycle (`includes/class-media-tools.php`)
- Blocked inserting temporary preview derivatives (`is_preview=true`, `insertable=false`).
- Added `find_derivative_references()` scanning `publish`/`draft`/`pending`/`future`/`private` across `post`/`page`/`wp_block`/`wp_template`/`wp_template_part` (`post_content` + `post_excerpt`).
- Safe **Undo** (HTTP `409` with referencing post titles/statuses when still linked) and safe **Regenerate** (retains previous referenced derivative on disk while saving the new one).
- Added `delete_attachment` cleanup hook (`cleanup_unreferenced_on_delete()`).
- **3 Real Production Bugs Caught & Fixed by Live Chrome E2E:**
  1. **Lease Leak on `wp_send_json_*()`:** PHP skips `finally{}` when `wp_send_json_*()` calls `exit()`/`wp_die()`, leaving `uask_wm_lease_<id>` locked for 30s. Fixed with `register_shutdown_function( array( 'UASK_AdSense_SEO', 'release_lease' ), $lease_key, $lease )`.
  2. **Windows Backslash Corruption in Post Meta:** `update_post_meta()` runs `wp_unslash()` on raw Windows paths (`C:\workspace\...`), corrupting `_uask_wm_derivative` and `_uask_wm_preview` so `is_file()` returned `false`. Fixed with `wp_slash( wp_normalize_path( ... ) )`.
  3. **Preview → Apply Self-Deletion on Windows:** Applying watermark with the same parameters after Preview compared forward-slash `$old_prev` against backslash `$res['derivative']`, treated them as different files, and unlinked the freshly applied derivative (`is_file=false` in live post!). Fixed with `same_path()` (`realpath()` + `wp_normalize_path()` + case-insensitive Windows compare) across every comparison in `ajax_watermark()`.

### B. Media Metadata Integrity (`includes/class-media-tools.php`)
- Added `require_editable_image()` (rejects non-image/non-attachment IDs) and `ajax_get_meta()` (clean reset & reload on attachment switch).
- Added `save_attachment_metadata_atomic()` — validates **all** fields (ALT, caption, provider license, SSRF-safe source URL) **before any DB write**, with snapshot rollback on partial failure.
- Enforces saved provider restrictions server-side (`unsplash`/`restricted`/`editorial-licensed` cannot be downgraded by watermark submit payload).
- Client JS hardened with `resetMetaForm()`, `loadAttachment()`, `reqSeq` stale-AJAX response discard, and `isSafePublicUrl()` check before editor insertion.

### C. Chart Factual Accuracy (`includes/class-media-tools.php`)
- Added `parse_chart_rows_text()`, `parse_chart_number()`, and `format_chart_number()` (up to 8 decimal places).
- Preserves exact precision (`0.004` stays `0.004`, never `0`).
- Parses thousands separators (`1,400`), European decimals (`1.400,50`), and Arabic/Persian digits (`١٬٤٠٠`, `٫`, `٬`).
- Never silently drops malformed rows — returns exact row-numbered validation error (e.g., `Row 2 ("BrokenRow") must use 'Label, value' format.`).
- Requires traceable source attribution or explicit `owner_calculation` flag; renders accessible zero-JS `<figure>` bar chart + `<details><table>` fallback (survives Stage 3).

### D. Portfolio Comparison (`includes/class-independence-tools.php`)
- Removed silent `50`-signature truncation (supports bounded cross-batch comparison up to `250` sites / `1 MB` payload, `batch_size=25`).
- Paginated `collect_current_site_signature()` (`100`/page, up to `1,000` titles / `500` media hashes, reporting `titles_total`, `titles_included`, `media_total`, `media_included`, `coverage_mode`).
- Deduplicates duplicate `site_id` entries to prevent self-comparison; reports `pairs_checked`, `batches`, `duplicates_skipped`, and `coverage_mode` (`complete` vs `sampled`).
- Verified `51`, `100`, and `150` cross-batch comparisons (`51` unique → `1,275` pairs in live Chrome browser).

### E. Readiness Integrity (`class-readiness-report.php`, `class-readiness-audit.php`, `class-content-ops.php`, `class-deep-health.php`)
- Replaced `500`-post cutoff in `collect_live_post_inventory()` with bounded pagination (`100`/page, up to `5,000` posts, reporting `total_found` & `truncated`; verified `501` and `1,001` published posts).
- Missing `owner_strategy` or `contribution_summary` evidence **explicitly blocks** `ready_internal=false` and caps `score_capped <= 99`.
- Unified `score_capped` & `decision` across `build_summary()`, Readiness Audit, Content Ops exports, and Deep Health (`overall_score`, `raw_score`, `decision`, `grade`, `blocked`, `complete`).
- Preserved `30 × 1,400` owner strategy, documented exceptions, separate `15`-article `ADVISORY`, and valid explained `N/A` exclusion.

---

## 3. Feature-by-Feature Verification Matrix (EXACT Final ZIP `5bfba8d1...`)

Every single check below ran against the **exact same** `514,783`-byte ZIP (`5bfba8d18d31db055edf9677d43a70c21006198cea57a77703cfa11327cd3bc5`):

| Area / Suite | Status | Verified Evidence |
|---|---|---|
| **Static Lint & Smoke** | **PASS** | `67` PHP files `0` errors; `5/5` JS `0` errors; `smoke-test.php` PASS; `ml-no-mbstring.php` PASS; `MU_RUNTIME_BYTES=84,245` (`lint_ok=true`, `STAGE1=11`, `STAGE2=26`); `admin.css` locked SHA-256 match |
| **P1 + P3 Sequential + Browser + Reinstall** | **PASS** | `p1:seed, p1:guards, p1:one, p3:setup, p3:browser, p1:two, p3:clean, p1:lean, p1:forms, p1:three, p1:mu, p1:reinstalled` ALL OK |
| **P1 Direct Faults & Recovery** | **PASS** | `seed, forms, faults, recovery, resume, more, public, protected` ALL OK |
| **P2 Audit Accuracy & 404 (DNS disabled)** | **PASS** | `visit1-27, log, starter, seed, resume` ALL OK |
| **ML 117 Pairs, RTL & MU Parity** | **PASS** | `setup, regular, handoff, mu` ALL OK |
| **P4 Site Profile & Topic Plans** | **PASS** | `ALL PHASE 4 WORDPRESS TESTS PASSED` |
| **P5 Truthful Trust Pages** | **PASS** | `ALL PHASE 5 WORDPRESS TESTS PASSED` |
| **P6 Design Engine v3** | **PASS** | `ALL PHASE 6 WORDPRESS TESTS PASSED` |
| **P7 AI Guards & Contradictions** | **PASS** | `ALL PHASE 7 WORDPRESS TESTS PASSED` |
| **P8 Media Tools, Atomic Meta & Charts** | **PASS** | `ALL PHASE 8 WORDPRESS TESTS PASSED` (incl. `wp_slash(wp_normalize_path())` read-back, atomic rollback, non-image reject, `find_derivative_references()`, chart precision) |
| **P9 5-Bucket Readiness (501 & 1,001 Posts)** | **PASS** | `ALL PHASE 9 WORDPRESS TESTS PASSED` (incl. `P9-02c` `501` & `1,001` posts + missing-evidence block) |
| **P10 Reader Tools & Maintenance** | **PASS** | `ALL PHASE 10 WORDPRESS TESTS PASSED` |
| **P11 Independence (51/100/150 Cross-Batch)** | **PASS** | `ALL PHASE 11 WORDPRESS TESTS PASSED` |
| **Sprint 1 Rewriter / Long Check / Draft Dedup** | **PASS** | `PASS purge + MU_RUNTIME_BYTES=84245` |
| **Chrome E2E — Wizard (All 6 Steps Valid)** | **PASS** | `wizard_all_6_steps_valid`: `s1:OK, s2:OK, s3:OK, s4:OK, s5:OK, s6:OK` |
| **Chrome E2E — P8 Full Lifecycle** | **PASS** | `p8_switch_reloads_no_mixing`, `p8_server_blocks_restricted_override`, `p8_atomic_meta_rejects_bad_url`, `p8_preview_blocked_insert`, `p8_chart_precision_0004_1400`, `p8_chart_rejects_malformed_row`, `p8_undo_refuses_referenced_derivative` (`HTTP 409`), `p8_regenerate_retains_referenced` (`HTTP 200`, kept on disk), `frontend_live_wm_chart_after_regen` (`imgCount=1, broken=[], nw=[480], has0004=true, has1400=true, hasChart=true, orig_ok=true`) |
| **Chrome E2E — P11 51-Site Browser Compare** | **PASS** | `51 unique, 1275 pairs` (no truncation) |
| **Chrome E2E — Mobile `390px`, Urdu/Arabic RTL** | **PASS** | `inbox_390px_mobile` (`390/390, ox=auto`), `frontend_ur_rtl_390px` (`dir=rtl, 390/390`), `frontend_ar_rtl_390px` (`dir=rtl, 390/390`) |
| **Chrome E2E — P9 Consistency & JS Errors** | **PASS** | `p9_score_decision_consistent` (`sc=25, r3=25, "WAIT · critical issue"`), `browser_zero_page_errors` (`0`) |
| **Classic Editor Plugin Live Run** | **UNTESTED** | Textarea fallback code present; Gutenberg + admin screens verified live |
| **Live Hostinger / Shared Host / AI APIs / Imagick** | **UNTESTED** | Tested on isolated PHP `8.x` / WP `7.1.5` / MariaDB `10.4.32` / GD; live AI keys, Imagick, SMTP, PHP `7.4`, WP `6.0`, live AdSense/CMP/Search Console/GA4/GTM & native-speaker review pending |
| **AI Model Benchmark / Phase F / Remote Push** | **NOT STARTED** | Intentionally deferred per scope |

---

## 4. Reproducible Test Evidence & Recovery
- Scripts & raw JSON outputs archived under `raw/v323/` (`run_v323_static_final.py`, `run_v323_unified_final.py`, `v323_static_final.json`, `v323_unified_final.json`, `verification.txt`).
- Local Git tag `v3.2.3-verified` and verified offline bundle `raw/versions/uask-v3.2.3.bundle`.
- Rollback: restore `dist/universal-adsense-kit-v3.2.2-backup.zip` (SHA-256 `084e5727...`) or checkout tag `v3.2.2-verified`.
