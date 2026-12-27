# Universal AdSense Kit 2.7.0 · Design Engine v3, Typography & Mobile Layouts

**Phase 6 · 27 December 2026 · Tested on isolated WordPress 7.1.5**
Local handoff for Abid Kit. **Stopped cleanly after P6.** Phase 7 (AI Writer/Rewriter safeguards), Phase 8 (Media/Watermark/Charts), and AI model selection remain separate future work.

## What changed in P6

| Area / File | Change |
|---|---|
| `src/theme/advantage-press/inc/design-engine.php` | Upgraded Design Engine while preserving all existing preset IDs and defaults. Expanded **palettes `6 → 16`** (all WCAG AA `>= 4.5:1` vs white text), **zero-CDN system font stacks `3 → 9`** (distinct body fonts, line heights, and local Urdu/Arabic script-first stack `rtl-naskh-editorial`). Added 8 structural axes: `article_layout` (`6`), `archive_layout` (`5`), `reading_width` (`4`), `type_scale` (`4`), `card_shape` (`4`), `author_box_style` (`4`), `toc_style` (`4`), and `related_style` (`4`). Added deterministic `ap_get_niche_design_profiles()` and `ap_recommend_design_for_niche()`. Kept `show_hero=0`, `cookie_notice=0`, `use_google_cmp=1` locked. Emits `--ap-radius`, `--ap-article-max`, `--ap-body-size`, `--ap-body-size-m`, `--ap-line-height` plus RTL local fallback automatically. |
| `src/theme/advantage-press/single.php` | Renders all 6 single-article layouts (`standard`, `wide-hero`, `sidebar-right`, `sidebar-left`, `editorial-narrow`, `split-header`) with real `get_sidebar()` support on sidebar layouts. |
| `src/theme/advantage-press/archive.php` | Honors `archive_layout` (`auto`, `grid-2`, `grid-3`, `list`, `magazine`) and fixes PHP 8.3 `paginate_links()` deprecation with `(string)` cast. |
| `src/theme/advantage-press/index.php` & `search.php` | Fixed deferred PHP 8.3 `wp_kses_post( (string) paginate_links(...) )` deprecation on single-page feeds. |
| `src/theme/advantage-press/style.css` | Appended Phase 6 layout, split-header, sidebar-left, wide-hero, narrow-column, card-shape, author-box (`banner`/`minimal`/`split`), TOC (`rail`/`pills`/`minimal`), related-posts (`grid-2`/`list`/`compact`), responsive tablet/mobile collapse (`<= 900px` / `<= 760px`), `prefers-reduced-motion`, and reader dark-mode contrast rules. |
| `src/theme/advantage-press/inc/customizer.php` | Exposed all 8 new P6 controls + 16 palettes + 9 zero-CDN font stacks directly synced to `uask_design_settings`. |
| `src/plugin/universal-adsense-kit/includes/class-setup-wizard.php` | Dynamically loads all 9 font stacks and 16 palettes in Step 3. Added collapsible **Advanced Reading & Article Structure** (`#uask-design-v3-box`) reusing locked CSS classes (**`assets/admin.css` untouched**). Persists and preserves all 8 new design keys on save. |
| `src/plugin/universal-adsense-kit/includes/class-autopilot.php` | Expanded `$palettes` whitelist to all 16 AA palettes. |
| `includes/class-cleanup-files.php`, `universal-adsense-kit.php`, `build-zips.php`, theme version headers | Synchronized version `2.7.0`. Added v2.6.0 MU SHA-256 (`0483a127...`) to `mu_plan()`. Rebuilt `bundled/advantage-press.zip` and `dist/universal-adsense-kit-v2.zip`. |
| `tests/smoke-test.php` & `tests/phase6-wordpress.php` | Added P6 smoke assertions (16 AA palettes, 9 zero-CDN fonts, 100-domain diversity, deterministic repeat, RTL fallback, pagination fix) and isolated WP 7.1.5 integration tests (`P6-01`..`P6-05`). Normalized Windows checkout line endings (`git config core.autocrlf false`, LF) so locked `admin.css` and `MU_RUNTIME_BYTES` hashes match cleanly. |

## Verified test results

Environment: Windows, PHP 8.3.37 CLI, Node v26.13.0, WordPress 7.1.5, MariaDB 10.4.32 (isolated loopback instance, cleanly shut down after test).

| Check | Result |
|---|---|
| `php build-zips.php` | Installer `467,787` bytes (`39` files, `42` entries, `0` mismatches, CRC OK). Bundled theme `58,406` bytes (`19` files, `22` entries, `0` mismatches, CRC OK). |
| `php -l` (`src/`, `tests/`, `build-zips.php`, generated MU) | **58 files + MU runtime: 0 failures** |
| `node --check` (all JS files in `src/`) | **5 files: 0 failures** |
| `tests/ml-no-mbstring.php` (`php -n`) | **PASS** |
| `tests/smoke-test.php` (`zend.assertions=1`) | **PASS** — `PASS P6 Design Engine v3 (16 AA palettes, 9 zero-CDN fonts, 81/100 distinct domain profiles, 7 body stacks, RTL fallback & pagination fix)` |
| Isolated WordPress 7.1.5 `tests/phase6-wordpress.php` | **ALL PHASE 6 WORDPRESS TESTS PASSED** — `P6-01` `100` domains → **`78` distinct CSS outputs** & **`7` body stacks** (zero remote fonts); `P6-02` all `16` palettes `>= 4.5:1`; `P6-03` `single.php` renders all 5 non-default layouts + sidebar; `P6-04` `index.php` clean, Wizard Step 3 v3 controls, `MU_RUNTIME_BYTES=84245` & locked `admin.css`; `P6-05` Urdu/Arabic local script fallback CSS. Debug log: **0 plugin/theme warnings or fatals**. |
| `UASK_Cleanup::build_mu_runtime_code()` | **`MU_RUNTIME_BYTES=84245`** — `18,155` bytes below `102,400` hard cap and `5,754` bytes below strict `< 90,000` smoke threshold (unchanged from v2.4.0–v2.6.0!). |
| Locked `assets/admin.css` SHA-256 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` (exact match!) |

## SHA-256 checksums

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` & `v2.7.0-backup.zip` | 467,787 | `7be25312b2696e413d57fb719ee9052199c3819107e8cc849f1bc31a273cc64c` |
| `bundled/advantage-press.zip` | 58,406 | `c136f317218fe3aa75d20d81561a0830f77d590c1b735d60ea1bcd306dadf7b5` |
| Generated `uask-runtime.php` | 84,245 | `1bafbd21ad441aaccfe8c0ee025c9611600cce51cfef136a65529f52853ea53a` |
| Locked `assets/admin.css` | 42,747 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| Prior `v2.6.0` backup | 460,128 | `0d88f8387ef876b5eefdbe0005822381b2f93756aeca1bf8dadaf197ab2b7ec7` |

## Honest limits & unexercised checks

- **Contact Inbox mobile table overflow (`497px` @ `390px`):** deliberately **not** changed in P6 because `assets/admin.css` is hash-locked (`543b9a06...`). Needs explicit owner approval if you want that admin table unlocked and adjusted.
- **Not executed in this P6 pass:** headless Playwright visual captures across `320px`/`390px`/`768px`/`1440px` viewports and dark-mode toggle clicks, full re-run of historical `phase1..5`/`ml`/`sprint1` WP suites against v2.7.0 ZIP, live hosting / real LCP/INP/CLS field data (unmeasured locally), PHP 7.4, and WordPress 6.0.
- **Note on line endings:** Windows Git global `core.autocrlf=true` initially checked out files as CRLF; normalized `67` files to LF inside `C:\workspace\uask_p6270\work` so locked `admin.css` and `MU_RUNTIME_BYTES=84245` match repository LF canonical state.
- **Next phase:** **P7 (`v2.8.0`) — AI Writer & Rewriter Safeguards, Sources & Recovery** (stop here for owner review before starting P7).
- **Rollback:** restore matching site files + DB + `dist/universal-adsense-kit-v2.6.0-backup.zip` (keep all historical backups intact).
