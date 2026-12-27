# Universal AdSense Kit 2.4.0 · Original Contribution Checker

**Phase 3 · 26 December 2026 · Tested on isolated WordPress**
Local handoff for Abid Kit. Phase 4 and writer model selection remain separate.

## How to use it

1. Back up the site and try the installer on staging. Upload `universal-adsense-kit-v2.zip` through Plugins. An existing parent theme needs no functional change for this checker.
2. In Posts, use **Check Now** on one saved post. Filter by Needs improvements, Pending or unchecked, Stale or Reviewed. Content Ops links to these views.
3. Open the post. In Gutenberg expand **Meta Boxes** at the bottom, then **Original Contribution Checker**. In Classic use the box below the editor. Correct the niche, sub-niche, language code, type, intent and review mode as needed. Profile choices affect this post's review only.
4. **Preview editor text** checks unsaved text with saved taxonomy and featured image. It writes no review. **Check Now** reviews the database version. Save the article first if you want recent edits included. Reload if an older tab or a new post has an outdated token.
5. Check Needs attention, Facts, Applicable and N/A. Inspect quoted passages and similar posts. A human must verify sources, expertise and lived experience. Reopen a missed signal or override a false match with a reason. Use the note to record a revised action. Press **Save review** separately. Saving the article does not submit review notes.
6. **Export private reviews** in Content Ops or cleanup settings before Stage 2, direct Stage 3 or replacing obsolete decisions. Keep the JSON private. Confirm the export ends with a true complete flag and contains expected IDs. It is a review record, not a site backup or restore package.

## What the percentage means

Each applicable question can be Pass, Improve or Pending. N/A is excluded. A group's confirmed fraction is passes divided by applicable questions. The weighted mean uses only groups with applicable questions. Weights are originality 25, facts 20, usefulness 20, intent 15, clarity 10, transparency 5 and links/media 5. A passed intent item plus a pending facts item alone gives 42.9%. Zero applicable items gives Needs review. Pending earns no credit. A new article may have low confirmed progress even when it is excellent.

A critical factual issue, unresolved editorial marker or flagged testing or commercial claim takes priority over the percentage. A hold is editorial advice. It does not demote an existing post. The existing publication guard for unresolved placeholders remains in place. No AdSense approval or authorship prediction is made.

## Changes and reasons

| Source or symbol | Problem and change |
|---|---|
| `includes/class-contribution.php` · `bank`, `evaluate`, `grade` | Fixed targets did not measure original contribution. The 60 questions use the discussion IDs, profile and observed evidence. Optional media, a software version or long prose are not universal requirements. Mechanical checks can pass exact repetition and filler patterns. Judgment remains pending. |
| Same class · `paragraphs`, `related`, `links`, `unit_issue` | Added exact shared passages, title candidates, repeated paragraphs, local URL syntax, available internal DeepScan failures, limited metric equalities and date cues. Missing metadata is shown separately. A year cue cannot prove that a source is outdated. |
| Same class · `ajax`, `revision`, `invalidate`, `meta_changed` | A review must not change the article or carry old decisions into new evidence. Uses post-level access, per-post nonce, server recomputation, saved revision and review comparison, and the shared operation lease for persistence. Preview operates on a clone. |
| Same class · `actions`, `column`, `filter_query`, `render`, `shortcuts`, `download` | Added row checks, list state, filters, editor questions, Content Ops access and a restricted, batched private export. Manual changes record account ID, UTC time and a reason. |
| `includes/class-post-quality-metabox.php` · `register_metabox`, `render_metabox`, `save_metabox` | Added the lower post box and sidebar link. Removed misleading fixed meter targets. Partial submissions skip omitted SEO fields. Revision and autosave submissions cannot write parent SEO fields. |
| `assets/editor-check.js`, `assets/contribution.css`, `includes/class-content-ops.php` · `render_page` | Added saved and preview controls, accessible status messages, grouped questions, editable decisions, evidence and filtered views. Existing link copying remains available. Styles are scoped. |
| `universal-adsense-kit.php` · optional modules and `enqueue_admin_assets` | Loads the checker with editorial modules and adds Posts assets. Frontend changes to reviewed posts can invalidate results without running a scan on visitor views. |
| `includes/class-cleanup.php` · `protect_writes`, `lock_review`, `stage2_paths`, `purge_cleanup_state` | A post editor may lack site management permission. Saved checks acquire the shared cleanup lease after authentication. Stage 1 retains the checker. Stage 2 removes its files and purges both private keys with database verification. |
| `includes/class-cleanup-review.php`, `includes/class-cleanup-files.php` · `mu_plan` | Excluded private review notes from embedded contact form searches. Included the previous 2.3.3 runtime digest among recognized builds. |
| `build-zips.php`, main plugin, theme `functions.php` and `style.css` | Synchronized version 2.4.0 and rebuilt the nested theme. No design engine, new provider, paid call, wizard stylesheet or inbox stylesheet changes. Against the verified 2.3.3 ZIP, 10 installer entries were new or changed, with no removals. Only the two version files changed inside the theme. |

PHP paths above are relative to `src/plugin/universal-adsense-kit/` unless explicitly referring to the build script or `src/theme/advantage-press/`. Test sources changed under `tests/` include `phase3-wordpress.php`, `phase3-browser.py`, `smoke-test.php` and version expectations in `phase1-wordpress.php`, `ml-wordpress.php` and `sprint1-wordpress.php`.

## Retention and limits

- Stage 1 has 11 paths and retains contribution review. Stage 2 has 18 paths including `includes/class-contribution.php` and `assets/contribution.css`. No new option, cron job or transient. The shared purge handles Stage 2 and direct Stage 3.
- Only the latest review record and index are kept under `_uask_contribution` and `_uask_contribution_state`. They include profile, rules, fingerprints, question statuses, totals and private notes. No article body cache. The export includes notes, which can contain information typed by the editor. After purge these annotations do not return on reinstall. Article content, drafts, SEO descriptions and the independent contact inbox follow the existing retention rules.
- Similarity considers unprotected published posts on this site, excluding the reviewed post. It compares normalized passages of at least 65 characters and title token overlap. Limits are 20 posts per batch, 1,000 candidates, 65,000 characters per candidate and a 2.5 second budget checked between batches. The five strongest candidates are shown. Large or interrupted comparisons show partial coverage. The reviewed post body has a 1.5 MB limit.
- Local patterns vary by script and language. No external plagiarism search, live link crawler, AI verification, rendered shortcode review or proof of firsthand testing. Profile, taxonomy, related posts, site settings and link evidence can change independently. Recheck after changes. Status filters use the stored index. A fresh check discards obsolete decisions when the evidence fingerprint differs.
- Normal WordPress editor writes do not share the kit lease. Conflict checks reduce stale saves but are not a database transaction across WordPress and all third-party writers. A failed list index write is reported separately. Keep a full database and files backup.

## Verification

Local PHP 8.3.37, Node v26.13.0, WordPress 7.1.5 and MariaDB 10.4.32. Headless Chrome ran against loopback sites. External HTTP, DNS and mail were blocked or simulated. The WordPress lab used file-access compatibility shims for this host. Core update calls produced offline connection warnings. No plugin or theme PHP warning or fatal was found by the release log filter.

| Check | Observed result |
|---|---|
| `php build-zips.php` | Installer 421115 bytes, 35 files. Nested theme 52246 bytes, 19 files. Both archive CRCs and all source bytes matched. |
| `php -l` | 51 PHP files including build and tests, plus generated MU separately |
| `node --check` | 5 JS files and 4 extracted inline snippets with fixture substitutions |
| `php -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php` | Q01–Q60 exercised, eight article cases, stable score, critical override, zero applicable, multilingual and prior smoke checks passed |
| `php -n -d zend.assertions=1 -d assert.exception=1 tests/ml-no-mbstring.php` | Urdu and Arabic Auto-ALT boundary checks passed |
| WordPress and Chrome | Gutenberg and Classic after Stage 1, saved scan, temporary preview, editorial reason, subscriber denial, stale tab, bad nonce, JSON export, article preservation, REST autosave, revision protection, stale after edits and Stage 2 purge |
| Previous suites | Cleanup recovery, direct Stage 3, reinstall, localized catalogs, 390 px Urdu RTL, 64 MB hosting fixtures, concurrent 404 sampling, writer recovery, factual rewrite and consolidation rollback |
| `UASK_Cleanup::build_mu_runtime_code()` | **MU_RUNTIME_BYTES=84245** · 18,155 bytes free under 102,400. Identical output hashes in two isolated builds. |

Initial browser automation expected two long duplicate paragraphs, but the second fell below 65 characters after stripping markup. The fixture now expects one. Gutenberg's collapsed Meta Boxes bar required keyboard activation in the test browser. The first REST test reused WordPress's global post ID variable. WordPress changed that variable to the revision ID while rendering the response. The fixture now keeps an independent parent ID and verifies both the autosave and unchanged published body. See `verification.txt` for the final results.

## Restore points and SHA-256

| Item | SHA-256 |
|---|---|
| Prior 2.3.3 ZIP | `540a81fc5a362daa23c4545e1bf7456fa4bb1793f01c24400e853a6f1107054c` |
| Installer and 2.4.0 backup | `8f355f0e3f085323fcd5988a53e39bccd2ec12bb49e4bdfbe28cd8472dab2047` |
| Bundled theme | `f18f3d07da230ddfb5f5a8f5f4f62cef4c3debc5c8099a3e4b750da4d3ec0195` |
| Generated runtime | `e49c973a8a6537b3dc0362feae29d80036a6ddf949fa165dade713afcba73d94` |
| Prior ml-verified bundle | `4406b02c7fb67f2b59bd3b242ecad14bf705f39611088de9e33744d9b147a418` |
| Verification log | `61ff63bdc8f9c4d2a15970b295f61cc50eb11edc3846768bdd00a9fbc7ffa94b` |

Starting source commit `66f1fbf3ba0f8b2c6f5693237feb018c654628e2`. Local release tag `phase3-verified`. The handoff's SHA256SUMS.txt covers the report and version bundle. No remote push or production deployment.

To roll back, restore the matching site backup and previous installer from `dist/universal-adsense-kit-v2.3.3-backup.zip`. Restore the corresponding theme and MU state if cleanup already ran. A ZIP alone cannot recover deleted notes. Verify staging before replacing a live site.

**Outstanding live checks** include actual hosting and caching, a separate editorial team's permissions, third-party editors, large real catalogs, native-language accuracy, external provider behavior and Google's review. No API credentials are needed for Phase 3.
