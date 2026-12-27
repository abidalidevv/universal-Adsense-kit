# Universal AdSense Kit 2.6.0 · Truthful Trust Pages & Editorial Identity

**Phase 5 · 27 December 2026 · Tested on isolated WordPress 7.1.5**
Local handoff for Abid Kit. **Stopped cleanly after P5.** Phase 6 (Design Engine & Typography), Phase 7 (AI Writer/Rewriter safeguards), and AI model selection remain separate future work.

## What changed in P5

All plugin source paths below are relative to `src/plugin/universal-adsense-kit/`.

| Area / File | Change |
|---|---|
| New `includes/class-trust-pages.php` | Adds `UASK_Trust_Pages` (`FACTS_OPT = 'uask_trust_facts'`, `SIG_OPT = 'uask_trust_disclosure_sig'`). Provides `defaults()`, `get_facts()`, `sanitize_facts()`, `save_facts()` (with DB write verification & audit revision bump on material change), `disclosure_fingerprint()`, `drift_status()`, `missing_items()`, `conditional_blocks()`, and `check_copy()` (detects unresolved `[VERIFY]`/`[ADD YOUR OWN]` placeholders, fabricated reply promises, foreign domain links, etc.). |
| `includes/class-niche-blueprints.php` | Removed hardcoded `"We typically review messages within 1 to 3 business days."` and softened `"Every guide undergoes pre-publication..."` claims. Wired `UASK_Trust_Pages::conditional_blocks()`, `mission`, and `reply_window` into generated trust pages and returned `trust_review_items` for pending disclosures. |
| `includes/class-setup-wizard.php` | Added Step 5 collapsible **Truthful Trust Facts Questionnaire** (`#uask-trust-facts-box`) collecting `who_writes`, `reply_window`, `data_retention`, `mission`, `source_process`, `corrections_process`, and disclosure flags. Persists via `UASK_Trust_Pages::save_facts()` in `phase_pages_menus_and_seo()` and passes `trust_facts` through preview/request parsing. Existing approved Wizard CSS untouched (`admin.css` SHA-256 identical). |
| `includes/class-readiness-audit.php` | Added **Trust & Legal Disclosures** check surfacing `Disclosure Drift vs Active Services` (advisory) when live GA4/GTM/ads/contact flags diverge from saved disclosure signature, or `Trust Facts & Disclosure Review` when items remain pending. Fixed PHP array-cast precedence bug (`(array) get_option(...)['niche']`) caught by isolated WP debug log so audit runs with zero warnings. |
| `includes/class-cleanup.php` + `includes/class-cleanup-files.php` | Added `includes/class-trust-pages.php` to `stage2_paths()` (**22 entries**; `stage1_paths()` stays **11 entries**) so Readiness Audit retains drift checks after Stage 1 removes the wizard. Added `uask_trust_facts` and `uask_trust_disclosure_sig` to `purge_cleanup_state()`. Added v2.5.0 MU SHA-256 (`2f4b277088662c9f1ccbd9d431749fec9750a21b1c9b44376c62eae0ac2ae328`) to `mu_plan()`. |
| `universal-adsense-kit.php`, `build-zips.php`, theme `functions.php` / `style.css` / `readme.txt` | Synchronized version `2.6.0`. Added `includes/class-trust-pages.php` to `$uask_optional_modules` (not loaded on public frontend hits). Rebuilt `bundled/advantage-press.zip` and `dist/universal-adsense-kit-v2.zip`. |
| `tests/smoke-test.php` + `tests/phase5-wordpress.php` + version bumps | Added P5 smoke assertions and isolated WP 7.1.5 integration tests (`P5-01`..`P5-04`). Synchronized version assertions in `ml-wordpress.php`, `phase1-wordpress.php`, `phase4-wordpress.php`, and `sprint1-wordpress.php`. |

## Verified test results

Environment: Windows, PHP 8.3.37 CLI, Node v26.13.0, WordPress 7.1.5, MariaDB 10.4.32 (isolated loopback instance, cleanly shut down after test).

| Check | Result |
|---|---|
| `php build-zips.php` | Installer `460,128` bytes (`39` files, `42` ZIP entries, `0` mismatches, CRC OK). Bundled theme `52,244` bytes (`19` files, `22` ZIP entries, `0` source mismatches excluding build-generated `screenshot.png`, CRC OK). |
| `php -l` (`src/`, `tests/`, `build-zips.php`, generated MU) | **57 files + MU runtime: 0 failures** (re-linted `class-readiness-audit.php` after precedence fix) |
| `node --check` (all JS files in `src/`) | **5 files: 0 failures** |
| `tests/ml-no-mbstring.php` (`php -n`) | **PASS** — Auto-ALT without mbstring, Urdu/Arabic, decimals & cut boundary |
| `tests/smoke-test.php` (`zend.assertions=1`) | **PASS** — All prior P0–P4/ML/Sprint 1 checks + `PASS P5 truthful trust pages, zero fake reply/testing claims, conditional disclosures, drift check, copy audit & cleanup manifest` |
| Isolated WordPress 7.1.5 `tests/phase5-wordpress.php` | **ALL PHASE 5 WORDPRESS TESTS PASSED** — `P5-01` zero fake reply promises & gardening disclaimer; `P5-02` questionnaire DB save, GA4 disclosure drift detected & surfaced in Readiness Audit; `P5-03` Privacy draft untouched & copy checker flags placeholders/reply promise/foreign link; `P5-04` Wizard questionnaire render, Stage 2 manifest (`22` entries), `MU_RUNTIME_BYTES=84245` & locked `admin.css`. Screen render passed: Wizard (`237,876` B), Audit (`62,458` B), Cleanup (`5,349` B). Debug log: clean (not created). |
| `UASK_Cleanup::build_mu_runtime_code()` | **`MU_RUNTIME_BYTES=84245`** — `18,155` bytes below `102,400` hard cap and `5,754` bytes below strict `< 90,000` smoke threshold (size unchanged from v2.4.0/v2.5.0). |
| Locked `assets/admin.css` SHA-256 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` (identical!) |

## SHA-256 checksums

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` & `v2.6.0-backup.zip` | 460,128 | `0d88f8387ef876b5eefdbe0005822381b2f93756aeca1bf8dadaf197ab2b7ec7` |
| `bundled/advantage-press.zip` | 52,244 | `4acf26657862deefd3b93b050b1cc5d1f4a62e83e2e7f49c60913df71416455a` |
| Generated `uask-runtime.php` | 84,245 | `0483a1274bd66e9b55a959170d1dcb4eb117c28d787ec521989f92867c8a2d54` |
| Locked `assets/admin.css` | 42,747 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| Prior `v2.5.0` backup | 452,758 | `6136dbef32966f341e59b2afe922f569d6026539af66d868eb35936beae541ca` |

## Honest limits & unexercised checks

- **Not executed in this P5 pass:** headless Playwright browser clicking through the new Step 5 `#uask-trust-facts-box` accordion on desktop/390px/RTL, full re-run of historical `phase1-wordpress.php` / `phase2-wordpress.php` / `phase3-wordpress.php` / `phase4-wordpress.php` / `ml-wordpress.php` / `sprint1-wordpress.php` suites against the rebuilt v2.6.0 ZIP, live Hostinger/GoDaddy hosting, real SMTP delivery, real Google CMP / AdSense console, real AI provider API calls, legal counsel review of generated policy language, PHP 7.4, and WordPress 6.0.
- **Note on MU SHA-256:** MU runtime byte size remained `84,245` bytes; its SHA-256 updated to `0483a127...` solely due to the version string bump (`2.5.0` → `2.6.0`) inside the generated runtime header. `mu_plan()` preserves compatibility with v2.5.0 (`2f4b2770...`).
- **Next phase:** **P6 (`v2.7.0`) — Design Engine, Typography & Mobile Layouts** (stop here for owner review before starting P6).
- **Rollback:** restore matching site files + DB + `dist/universal-adsense-kit-v2.5.0-backup.zip` (keep all historical backups intact).
