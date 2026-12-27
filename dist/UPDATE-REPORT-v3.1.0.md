# Universal AdSense Kit 3.1.0 · Reader Tools & Ongoing Maintenance

**Phase 10 · 27 December 2026 · Tested on isolated WordPress 7.1.5**
Local handoff for Abid Kit. **All `12 / 12` planned units (`P0`–`P10` + `ML`) are now complete locally!**

## What changed in P10

All plugin source paths below are relative to `src/plugin/universal-adsense-kit/`.

| Area / File | Change |
|---|---|
| `includes/class-hybrid-starters.php` | Upgraded zero-dependency interactive starter templates (`3 → 5`): kept `word-counter`, `unit-converter`, `cost-calculator`, and H5 hybrid wrapper, and added **`garden-soil-calculator`** (`1.2m × 0.5m × 0.3m = 180 litres`) and **`electricity-cost-calculator`** (W, hrs/day, tariff → daily/30-day kWh & cost). Added explicit `<label for=...>`, `role="status" aria-live="polite"`, worked examples, limits, range validation, and duplicate-slug protection in `handle_create_draft()` (requires `publish_pages` for pages; always creates `draft`, never auto-publishes; published tools survive Stage 1/3 cleanup). |
| New `includes/class-maintenance-planner.php` | Adds Stage-2-isolated, strictly **read-only** `UASK_Maintenance_Planner`:<br>• `analyze_inventory()` — flags stale content (`> 180` days), orphan posts (0 incoming links), pairwise title overlap (Jaccard `>= 0.6`), repeated featured image IDs, leftover `[VERIFY]`/`[ADD YOUR OWN]`/`example.com` copy, wrong-brand placeholders, and aging year claims (`<= current_year - 3`).<br>• `build_operator_calendar()` — returns a prioritized per-operator review list (`P1-now` → `P2-weekly` → `P3-monthly` → `P4-quarterly`).<br>• `scan_current_site()` — scans up to 200 published posts in read-only mode (never auto-edits or deletes content). |
| `universal-adsense-kit.php`, `includes/class-cleanup.php`, `includes/class-cleanup-files.php`, `build-zips.php`, theme version headers | Synchronized version `3.1.0`. Added `includes/class-maintenance-planner.php` to `$uask_optional_modules` and `stage2_paths()` (**`25` entries**; `stage1_paths()` stays **`11`**). Added v3.0.0 MU SHA-256 (`ee50c72b...`) to `mu_plan()`. |
| `tests/smoke-test.php` & `tests/phase10-wordpress.php` | Updated starter count assertion (`3 → 5`), added P10 smoke assertions, and added isolated WP 7.1.5 tests (`P10-01`..`P10-03`). |

## Verified test results

Environment: Windows, PHP 8.3.37 CLI, Node v26.13.0, WordPress 7.1.5, MariaDB 10.4.32 (isolated loopback instance, cleanly shut down after test).

| Check | Result |
|---|---|
| `php build-zips.php` | Installer `483,074` bytes (`42` files, `45` entries, `0` mismatches, CRC OK). Bundled theme `58,703` bytes (`19` files, `22` entries, `0` mismatches, CRC OK). |
| `php -l` (`src/`, `tests/`, `build-zips.php`, generated MU) | **65 files + MU runtime: 0 failures** |
| `node --check` (all JS files in `src/`) | **5 files: 0 failures** |
| `tests/ml-no-mbstring.php` (`php -n`) | **PASS** |
| `tests/smoke-test.php` (`zend.assertions=1`) | **PASS** — `PASS P10 5 accessible reader tools (180L garden bed), read-only maintenance scanner, operator calendar & Stage 2 manifest` |
| Isolated WordPress 7.1.5 `tests/phase10-wordpress.php` | **ALL PHASE 10 WORDPRESS TESTS PASSED** — `P10-01` all 5 accessible reader tools; `P10-02` read-only live DB maintenance scan & operator calendar (note: UASK's publish guard auto-demoted `[VERIFY: 2021 rate]` post to `draft` on `wp_insert_post`, verified before simulating an already-published DB row); `P10-03` `STAGE1=11`, `STAGE2=25`, `MU_RUNTIME_BYTES=84245` & locked `admin.css`. Debug log: **clean (not created)**. |
| `UASK_Cleanup::build_mu_runtime_code()` | **`MU_RUNTIME_BYTES=84245`** — `18,155` bytes below `102,400` hard cap and `5,754` bytes below strict `< 90,000` smoke threshold (unchanged from v2.4.0–v3.0.0!). |
| Locked `assets/admin.css` SHA-256 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` (exact match!) |

## SHA-256 checksums

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` & `v3.1.0-backup.zip` | 483,074 | `697f6b27305eaf1224df46bd40e39bf05387687ac59d1449ebec3e0251374cb0` |
| `bundled/advantage-press.zip` | 58,703 | `d975afd91bf57307b9ae2498ab0ebdec8afe882da1289a6fd943b8f4cdf3ecd1` |
| Generated `uask-runtime.php` | 84,245 | `19d5664728329b87ccde59b6cb10fd8ccb4685900fa07147ed15d4fa054081bf` |
| Locked `assets/admin.css` | 42,747 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| Prior `v3.0.0` backup | 478,598 | `1808ec9e45d9d450404a17316112073011d52905b81aa3ccdba4b3fda55efe5b` |

## Honest limits & next steps after 12/12

- **Completed locally:** all 12 planned units (`P0`, `P1`, `P2`, `ML`, `P3`, `P4`, `P5`, `P6`, `P7`, `P8`, `P9`, `P10`).
- **Remaining optional / deferred items:** AI model selection & benchmark (scheduled right after all 12 units per owner instruction), 5–10 site live staging pilot, `P11` (optional independence), `F` (Flippa/portfolio future backlog), Contact Inbox mobile overflow (`admin.css` hash-locked), live API/SMTP/CMP/hosting testing, Playwright viewport captures, non-ASCII IDN watermark TTF font, PHP 7.4, and WordPress 6.0.
- **Rollback:** restore matching site files + DB + `dist/universal-adsense-kit-v3.0.0-backup.zip` (keep all historical backups intact).
