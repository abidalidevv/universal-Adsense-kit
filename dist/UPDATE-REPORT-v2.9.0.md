# Universal AdSense Kit 2.9.0 · Internal Links, Media Validation, Reversible Watermark & Zero-JS Charts

**Phase 8 · 27 December 2026 · Tested on isolated WordPress 7.1.5**
Local handoff for Abid Kit. **Stopped cleanly after P8.** Only **2** planned units remain (`P9` & `P10`).

## What changed in P8

All plugin source paths below are relative to `src/plugin/universal-adsense-kit/`.

| Area / File | Change |
|---|---|
| New `includes/class-media-tools.php` | Adds Stage-2-isolated `UASK_Media_Tools` (`WM_OPT = 'uask_watermark_settings'`, strictly **OFF by default**):<br>• `sanitize_source_record()` — validates public `http`/`https` citation records, blocks local/private SSRF hosts, keeps status `unverified`/`reachable`/`reviewed` (never claims factual truth).<br>• `suggest_section_media()` — suggests `owner-evidence`, `none`, `chart-or-table`, or `optional-library` per section (never claims stock proves firsthand testing).<br>• `validate_image_meta()` — validates MIME (`jpeg`/`png`/`webp`), byte cap (`<= 5 MB`), and decoded dimensions (`16px..4096px`).<br>• `normalize_watermark_domain()` & `apply_domain_watermark()` — strips scheme/credentials/port/path/query, preserves pristine source file byte-for-byte, writes a separate `-wm-<hash>.<ext>` derivative using GD (with PNG/WebP alpha preservation), refuses restricted providers (`unsplash`, `restricted`, `editorial-licensed`), ineligible flags, tiny images, and double-stamping.<br>• `garden_bed_volume_litres()` & `build_chart_html()` — verifies `1.2m × 0.5m × 0.3m = 180 litres` and builds accessible semantic HTML/CSS `<figure class="uask-chart">` bar charts with collapsible `<table>` data view (**zero JS, zero raw SVG; survives Stage 3 cleanup**). Rejects empty/single-point/non-numeric series. |
| `includes/class-article-writer.php` | Added optional `$exclude_post_id` parameter to `get_internal_link_candidates()` so self-links are excluded while keeping keyset-batched discovery across older posts beyond the latest 40. |
| `src/theme/advantage-press/style.css` | Appended clean responsive `.uask-chart` styling (mobile stack `<= 600px`, logical `text-align: start` for RTL) so charts render cleanly after Stage 3 cleanup with JS disabled. **Plugin `assets/admin.css` untouched.** |
| `universal-adsense-kit.php`, `includes/class-cleanup.php`, `includes/class-cleanup-files.php`, `build-zips.php`, theme version headers | Synchronized version `2.9.0`. Added `includes/class-media-tools.php` to `$uask_optional_modules` and `stage2_paths()` (**`23` entries**; `stage1_paths()` stays **`11`**). Added `uask_watermark_settings` to `purge_cleanup_state()`. Added v2.8.0 MU SHA-256 (`350a7d6f...`) to `mu_plan()`. |
| `tests/smoke-test.php` & `tests/phase8-wordpress.php` | Added P8 smoke assertions and isolated WP 7.1.5 tests (`P8-01`..`P8-03`). |

## Verified test results

Environment: Windows, PHP 8.3.37 CLI (with GD), Node v26.13.0, WordPress 7.1.5, MariaDB 10.4.32 (isolated loopback instance, cleanly shut down after test).

| Check | Result |
|---|---|
| `php build-zips.php` | Installer `475,256` bytes (`40` files, `43` entries, `0` mismatches, CRC OK). Bundled theme `58,703` bytes (`19` files, `22` entries, `0` mismatches, CRC OK). |
| `php -l` (`src/`, `tests/`, `build-zips.php`, generated MU) | **61 files + MU runtime: 0 failures** |
| `node --check` (all JS files in `src/`) | **5 files: 0 failures** |
| `tests/ml-no-mbstring.php` (`php -n`) | **PASS** |
| `tests/smoke-test.php` (`zend.assertions=1`) | **PASS** — `PASS P8 media validation, reversible watermark normalization, 180L zero-JS chart, source SSRF guard & Stage 2 manifest` |
| Isolated WordPress 7.1.5 `tests/phase8-wordpress.php` | **ALL PHASE 8 WORDPRESS TESTS PASSED** — `P8-01` older post outside latest 40 found & self-link excluded; `P8-02` GD domain watermark preserves original bytes & blocks restricted/double-stamp; `P8-03` 180L accessible zero-JS chart, SSRF check, Stage 2 manifest (`23`), `MU_RUNTIME_BYTES=84245` & locked `admin.css`. Debug log: **clean (not created)**. |
| `UASK_Cleanup::build_mu_runtime_code()` | **`MU_RUNTIME_BYTES=84245`** — `18,155` bytes below `102,400` hard cap and `5,754` bytes below strict `< 90,000` smoke threshold (unchanged from v2.4.0–v2.8.0!). |
| Locked `assets/admin.css` SHA-256 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` (exact match!) |

## SHA-256 checksums

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` & `v2.9.0-backup.zip` | 475,256 | `6a5f8cfb2fdf784da43bde761e900214e98d389802c2e6f7f594c22c66231037` |
| `bundled/advantage-press.zip` | 58,703 | `cf9c91bd4a0f4ccf43ca405302a944aa073f4b5baa6edb4f18c3faef8d50c0e5` |
| Generated `uask-runtime.php` | 84,245 | `b68baf0ba71aa11e30b3684a5f49453157c959b07110c32b65b8e3abb976b41a` |
| Locked `assets/admin.css` | 42,747 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| Prior `v2.8.0` backup | 469,448 | `cfb5dfa29cd5783de912eb2ab10065f0f06bd03a1b5fb9ada595d8bc6e293a35` |

## Honest limits & unexercised checks

- **Not executed in this P8 pass:** live Pixabay/Unsplash API calls (offline test environment), EXIF-rotated JPEG & Imagick paths, mixed-script IDN watermark font rendering (GD bitmap font is ASCII-only; non-ASCII IDN punycode/TrueType font rendering needs separate TTF font check), Playwright visual review of `.uask-chart` on mobile/RTL/zoom, historical WP suites (`phase1..7`, `ml`, `sprint1`) re-run on v2.9.0 ZIP, PHP 7.4, and WordPress 6.0.
- **Next phase:** **P9 (`v3.0.0`) — Integrated AdSense Readiness & Rejection Recovery** (only `P9` and `P10` remain of the 12 planned units!).
- **Rollback:** restore matching site files + DB + `dist/universal-adsense-kit-v2.8.0-backup.zip` (keep all historical backups intact).
