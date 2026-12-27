# Universal AdSense Kit 3.0.0 · Integrated Readiness, Hard 100% Cap & Rejection Recovery

**Phase 9 · 27 December 2026 · Tested on isolated WordPress 7.1.5**
Local handoff for Abid Kit. **Stopped cleanly after P9.** Only **1** planned unit remains (**`P10` — Reader Tools & Ongoing Maintenance**).

## What changed in P9

All plugin source paths below are relative to `src/plugin/universal-adsense-kit/`.

| Area / File | Change |
|---|---|
| New `includes/class-readiness-report.php` | Adds Stage-2-isolated `UASK_Readiness_Report` (`REJECTION_OPT = 'uask_rejection_log'`):<br>• `evaluate_owner_strategy()` — counts **eligible published posts only** (excludes legal/trust pages, drafts, protected posts, and short articles under `1,400` words). Verified `29`/`30`/`42`/`43` and `1,399`/`1,400` boundaries.<br>• `build_summary()` — separates `policy_access`, `content_contribution`, `technical_coverage`, `owner_strategy`, and `human_review`. Enforces hard **100% cap**: score never shows `100` with critical issues (`<= 69`), unknown/stale checks, or `< 100%` coverage (`<= 99`). Always notes checklist never predicts Google's decision.<br>• `export_evidence()` — dated, sanitized JSON summary with `settings_hash` and zero API keys / emails / private drafts.<br>• `record_rejection()` / `get_rejections()` / `resolve_rejection()` — stores exact AdSense rejection message, matching issues, before/after notes, and manual retest timestamp (never invents reasons or auto-resubmits). |
| `includes/class-readiness-audit.php` | Appends `readiness_v3` 5-bucket summary cleanly into `run_audit()` return array (backward-compatible). |
| `includes/class-audit-probes.php` | Fixed IDN punycode TLD regex (`xn--[a-z0-9-]+`) in `addresses()`. |
| `includes/class-audit-evidence.php` | Scoped Roman Urdu detector by site language so Urdu sites are skipped and German `'mein'` does not cause false positives. |
| `includes/class-cleanup-review.php` | Added `SHOW TABLES LIKE %s` table-existence guard in `inbox_count()` so a missing/dropped contact table returns `0` cleanly while real DB errors still throw. |
| `universal-adsense-kit.php`, `includes/class-cleanup.php`, `includes/class-cleanup-files.php`, `build-zips.php`, theme version headers | Synchronized version `3.0.0`. Added `includes/class-readiness-report.php` to `$uask_optional_modules` and `stage2_paths()` (**`24` entries**; `stage1_paths()` stays **`11`**). Added `uask_rejection_log` to `purge_cleanup_state()`. Added v2.9.0 MU SHA-256 (`b68baf0b...`) to `mu_plan()`. |
| `tests/smoke-test.php` & `tests/phase9-wordpress.php` | Added P9 smoke assertions and isolated WP 7.1.5 integration tests (`P9-01`..`P9-04`). |

## Verified test results

Environment: Windows, PHP 8.3.37 CLI, Node v26.13.0, WordPress 7.1.5, MariaDB 10.4.32 (isolated loopback instance, cleanly shut down after test).

| Check | Result |
|---|---|
| `php build-zips.php` | Installer `478,598` bytes (`41` files, `44` entries, `0` mismatches, CRC OK). Bundled theme `58,701` bytes (`19` files, `22` entries, `0` mismatches, CRC OK). |
| `php -l` (`src/`, `tests/`, `build-zips.php`, generated MU) | **63 files + MU runtime: 0 failures** |
| `node --check` (all JS files in `src/`) | **5 files: 0 failures** |
| `tests/ml-no-mbstring.php` (`php -n`) | **PASS** |
| `tests/smoke-test.php` (`zend.assertions=1`) | **PASS** — `PASS P9 5-bucket readiness, hard 100% cap, 29/30/42/43 & 1399/1400 boundaries, IDN TLD/table-check fixes & Stage 2 manifest` |
| Isolated WordPress 7.1.5 `tests/phase9-wordpress.php` | **ALL PHASE 9 WORDPRESS TESTS PASSED** — `P9-01` live audit returns 5-bucket `readiness_v3` & blocks false 100%; `P9-02` sanitized evidence export; `P9-03` rejection log record & resolve; `P9-04` missing inbox table safe, Stage 2 manifest (`24`), `MU_RUNTIME_BYTES=84245` & locked `admin.css`. Debug log: **clean (not created)**. |
| `UASK_Cleanup::build_mu_runtime_code()` | **`MU_RUNTIME_BYTES=84245`** — `18,155` bytes below `102,400` hard cap and `5,754` bytes below strict `< 90,000` smoke threshold (unchanged from v2.4.0–v2.9.0!). |
| Locked `assets/admin.css` SHA-256 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` (exact match!) |

## SHA-256 checksums

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` & `v3.0.0-backup.zip` | 478,598 | `1808ec9e45d9d450404a17316112073011d52905b81aa3ccdba4b3fda55efe5b` |
| `bundled/advantage-press.zip` | 58,701 | `bb87e6fff6a218ae6959037152b7edb40531286a543ab4dd9f861a1c273b5ea5` |
| Generated `uask-runtime.php` | 84,245 | `ee50c72b8521809c4c318dcbc0b51303be910efa003d65db460bab49dbfbd263` |
| Locked `assets/admin.css` | 42,747 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| Prior `v2.9.0` backup | 475,256 | `6a5f8cfb2fdf784da43bde761e900214e98d389802c2e6f7f594c22c66231037` |

## Honest limits & unexercised checks

- **Not executed in this P9 pass:** live anonymous production crawl / real AdSense bot firewall checks, real Google CMP banner verification, historical WP suites (`phase1..8`, `ml`, `sprint1`) full re-run against v3.0.0 ZIP, PHP 7.4, and WordPress 6.0.
- **Next phase:** **P10 (`v3.1.0`) — Reader Tools & Ongoing Maintenance** (the **final** planned unit of the 12!).
- **Rollback:** restore matching site files + DB + `dist/universal-adsense-kit-v2.9.0-backup.zip` (keep all historical backups intact).
