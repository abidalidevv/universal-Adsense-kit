# Universal AdSense Kit 2.5.0 · Full Niche Profiles & Topic Architecture

**Phase 4 · 27 December 2026 · Tested on isolated WordPress 7.1.5**
Local handoff for Abid Kit. **Stopped cleanly after P4.** Phase 5 (Trust Pages), Phase 6 (Design Engine), and AI model comparisons remain separate future work.

## What changed in P4

All plugin source paths below are relative to `src/plugin/universal-adsense-kit/`.

| Area / File | Change |
|---|---|
| New `includes/data-niche-profiles.php` | Declarative catalog with **13 baseline niches + `custom`**, **14 regions** (independent currency/units/spelling), and **47 concrete specializations** across 13 groups — priority deep profiles for **gardening (6)**, **technology (6)**, and **food/recipes (6)**. |
| New `includes/class-site-profile.php` | Versioned `schema_version = 1` Site Knowledge Profile. Splits public-safe `uask_site_profile` (flat backward-compatible keys) from non-autoloaded private `uask_editorial_profile` (reader problem, expertise, evidence, limits, vocabulary, provenance). Adds optimistic concurrency (`expected_revision`), `locked_fields`, `evidence_fingerprint()`, `brand_alternatives()` (3 editable options, no domain availability claims), `export_portable()` / cross-domain guarded `import_portable()`, `detect_seo_conflicts()`, and sanitized `writer_context()`. Refuses silent downgrade on newer unknown schema (`schema_version > 1`). |
| New `includes/class-topic-planner.php` | Deterministic **30–42 article** editorial topic & localized taxonomy planner (`uask_topic_plan`, non-autoloaded). Creates zero empty live posts. Plans localized slugs, descriptions, SEO titles, reusable tags, pillars, search intents, and flags duplicate-intent / thin-pillar warnings. Provides `coverage_summary()` for Content Ops. |
| `includes/class-languages.php` | `category_catalog()` falls back cleanly to `UASK_Site_Profile` catalog when `UASK_Niche_Blueprints` is removed in Stage 1. `UASK_PUBLIC_LOCALE_BEGIN/END` and MU language runtime untouched. |
| `includes/class-autopilot.php` | Respects `locked_fields` from `UASK_Site_Profile` and saved design settings so reruns never overwrite locked `site_name`, `tagline`, `author_name`, `palette`, `header_style`, or `footer_style`. |
| `includes/class-setup-wizard.php` + `assets/admin.js` | Step 1 adds visible independent `Site Knowledge Profile` controls (specialization, region, currency, units, audience, country, knowledge level, short title, reader problem, expertise, evidence limits, field locks, and hidden `expected_profile_revision`). Step 2 adds 3 deterministic Brand/Tagline alternatives (`Use This Idea`). Step 4 adds 30–42 topic target input & active SEO plugin conflict warning. `phase_brand_and_categories()` saves versioned profile + topic plan with post-write verification. Existing approved Wizard CSS untouched (`admin.css` hash identical). |
| `includes/class-contribution.php` | `defaults()` and `revision()` now consume `UASK_Site_Profile` and its `evidence_fingerprint()`, invalidating reviews on material profile changes while leaving manual overrides editable. |
| `includes/class-article-writer.php` | `get_site_context()` pulls sanitized `UASK_Site_Profile::writer_context()` (specialization, knowledge level, currency, units, tone, vocabulary, avoided terms, evidence limits) — **no private editorial notes or full DB dumps**. |
| `includes/class-content-ops.php` | `infer_niche_from_categories()` keeps Stage 1 independence via `UASK_Site_Profile` catalog fallback. Displays compact **Editorial Topic Plan Coverage** card (published vs planned, per-pillar counts, warnings). |
| `includes/class-audit-evidence.php` | `signature()` includes `UASK_Site_Profile::evidence_fingerprint()`, so cosmetic edits (`short_title`) keep audit valid while material edits (`currency`, `units`, `audience`, etc.) invalidate stale results. |
| `includes/class-cleanup.php` + `includes/class-cleanup-files.php` | Added `includes/data-niche-profiles.php`, `includes/class-site-profile.php`, and `includes/class-topic-planner.php` to `stage2_paths()` (**21 entries**; `stage1_paths()` stays **11 entries**). Added `uask_editorial_profile` and `uask_topic_plan` to `purge_cleanup_state()`. Added explicit nonce/capability/confirmation-guarded **Clear Abandoned Launch Lock** recovery (`uask_clear_abandoned_launch`). Added v2.4.0 MU SHA-256 (`e49c973a...d94`) to `mu_plan()`. |
| `universal-adsense-kit.php`, `build-zips.php`, theme `functions.php` / `style.css` / `readme.txt` | Synchronized version `2.5.0`. Loaded the 3 new modules in `$uask_optional_modules` (kept off public frontend hits). Rebuilt `bundled/advantage-press.zip` and `dist/universal-adsense-kit-v2.zip`. |

## Verified test results

Environment: Windows, PHP 8.3.37 CLI, Node v26.13.0, WordPress 7.1.5, MariaDB 10.4.32 (isolated loopback instance, cleanly shut down after test).

| Check | Result |
|---|---|
| `php build-zips.php` | Installer `452,758` bytes (`38` files, `0` mismatches, CRC OK). Bundled theme `52,242` bytes (`19` files, `0` mismatches, CRC OK). |
| `php -l` (`src/`, `tests/`, `build-zips.php`, generated MU) | **0 failures** |
| `node --check` (all JS files in `src/`) | **0 failures** |
| `tests/ml-no-mbstring.php` | **PASS** — Urdu/Arabic Auto-ALT boundary checks without mbstring |
| `tests/smoke-test.php` (`zend.assertions=1`) | **PASS** — All prior P0–P3/ML/Sprint 1 checks + new P4 checks (schema v1 migration, public/private split, optimistic conflict, locks, fingerprint stability, cross-domain import guard, newer schema refusal, 3 brand alts, 47 specializations, DE/UR/Custom 30–42 plans, cleanup manifests) |
| Isolated WordPress 7.1.5 `tests/phase4-wordpress.php` | **ALL PHASE 4 WORDPRESS TESTS PASSED** — P4-01 upgrade, P4-03/06 EUR+metric independent of `en` & clean `/llms.txt`, P4-11 DB conflict & locks, P4-04/05/07/12 DE/UR plans with zero empty posts, P4-13 cross-domain guard, P4-15 cosmetic vs material invalidation, P4-16 clean Writer context, P4-17/19/20 manifests & locked `admin.css`. Screen render passed: Wizard (`233,003` B), Content Ops (`12,943` B), Cleanup (`5,349` B). Debug log: clean (not created). |
| `UASK_Cleanup::build_mu_runtime_code()` | **`MU_RUNTIME_BYTES=84245`** — `18,155` bytes below `102,400` hard cap and `5,754` bytes below strict `< 90,000` smoke threshold (unchanged from v2.4.0!). |
| Locked `assets/admin.css` SHA-256 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` (identical!) |

## SHA-256 checksums

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` & `v2.5.0-backup.zip` | 452,758 | `6136dbef32966f341e59b2afe922f569d6026539af66d868eb35936beae541ca` |
| `bundled/advantage-press.zip` | 52,242 | `dd022174c4b15302b7d6f23ace0be802dd606c76681b4a9ef70a3f545b62de5a` |
| Generated `uask-runtime.php` | 84,245 | `2f4b277088662c9f1ccbd9d431749fec9750a21b1c9b44376c62eae0ac2ae328` |
| Locked `assets/admin.css` | 42,747 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| Prior `v2.4.0` backup | 421,115 | `8f355f0e3f085323fcd5988a53e39bccd2ec12bb49e4bdfbe28cd8472dab2047` |

## Honest limits & unexercised checks

- **Not executed in this P4 pass:** headless Playwright browser clicking through the new Step 1/2/4 accordion controls on desktop/390px/RTL, full re-run of historical `phase1-wordpress.php` / `phase2-wordpress.php` / `phase3-wordpress.php` / `ml-wordpress.php` / `sprint1-wordpress.php` suites against the rebuilt v2.5.0 ZIP, live Hostinger/GoDaddy hosting, real AI provider API calls, native editorial sign-off of non-English templates, PHP 7.4, and WordPress 6.0.
- **Next phase:** **P5 (`v2.6.0`) — Truthful Trust Pages & Editorial Identity** (stop here for owner review before starting P5).
- **Rollback:** restore matching site files + DB + `dist/universal-adsense-kit-v2.4.0-backup.zip` (keep all historical backups intact).
