# Universal AdSense Kit 2.3.0 · Sprint 1 update report

22 December 2026 · Windows local build · Abid Kit

**Install** `dist/universal-adsense-kit-v2.zip` through WordPress Plugins → Add New → Upload Plugin. The package retains the existing plugin folder. It includes the version-synced AdVantage Press theme. No design rewrite or new external service was added.

**Rollback** uses `dist/universal-adsense-kit-v2.2.1-backup.zip`. I copied it before editing and verified its SHA-256 against the starting installer and again after the final build. The older archives also matched their starting hashes. A plugin ZIP restores code only. Keep a database and uploads backup for recovery of actual content. Resolve any unfinished merge in Content Ops before downgrading or removing its tools. Save work in open editor tabs and reload after updating so the new client supplies its draft session token.

## Changes and evidence

Paths in this section are relative to `src/plugin/universal-adsense-kit/` unless indicated.

### 1. Reject changed protected values

The old rewriter checked HTML nesting and removal of existing markers. It could accept changed prices, missing URLs and newly invented values. In `includes/class-ai-writer.php`, `UASK_AI_Writer::humanize_chunk()` now sends sanitized output through `guard_rewrite()` and `protected_tokens()`. Ordered lists preserve duplicates. The check covers numeric literals, signs, decimals, prices, percent symbols, years, numeric dates, recognized month names, anchor destinations, visible HTTP(S) URLs and both editor markers. WordPress's HTML tag processor is preferred with a legacy fallback.

`includes/class-ai-scanner.php` → `UASK_AI_Scanner::ajax_humanize_chunk()` returns a structured error and HTTP 422 on protected changes. `assets/ai-scanner.js` → `splitForHumanizer()` and the rewrite request handler preserve complete blocks and avoid automatic retries for the protected-change response. The editor keeps its source until all chunks succeed. The UI shows the first mismatch in each changed group. I chose rejection without a bypass. An editor can correct the source and try again.

Test input and simulated provider output

```html
<p>Cost 25 <a href="https://example.test/">Source</a></p>
<p>Cost 75</p>
```

Actual WordPress AJAX rejection shown in Chrome

> Rewrite blocked. Original retained. First changes (before → after): Link #1: https://example.test/ → (missing) | Value #1: 25 → 75

This checks literal changes. Stable tokens cannot prove unchanged meaning, identify every date written in words or validate what a link says. Legitimate reformatting may also trigger a conservative rejection.

### 2. Require usable owner observations

The shared parser previously treated three bytes as adequate evidence. `UASK_AI_Writer::parse_clean_lines()` still supports general lists and avoids stripping the start of a decimal as a list number. The new `owner_facts()` normalizes and deduplicates observations, requiring at least three distinct words or numeric terms, ten Unicode letters or digits, and word content. It filters trivial filler, single-word repetition and punctuation. `write_article_chunk()` requires three qualifying facts for generation.

`includes/class-article-writer.php` → `UASK_Article_Writer::render_page()` explains the rule. `assets/article-writer.js` → `parseLines()`, `parseOwnerFacts()` and the counter mirror the guidance. These checks screen input quality. Editors still need to verify truth and sources. Very terse observations may need extra context.

### 3. Review the entire draft

The previous prompt silently cut the article at 10,500 characters. `UASK_AI_Writer::review_pages()` now partitions plain text into pages of up to 4,800 Unicode characters, preferring paragraph and word boundaries. `write_article_chunk()` handles one requested page per call, returns page counts and continuation information, and requires a nonempty, complete CHECK_REPORT. It still scans the whole draft for placeholders. The review has a 12,000-byte owner-facts budget, an existing 25-second provider/fallback budget per page, and output caps of 800 tokens for Groq or 1,000 otherwise. Over-budget facts return an explicit error. Large drafts take multiple requests.

`UASK_Article_Writer::ajax_write_chunk()` forwards the page number. `assets/article-writer.js` → `reviewDraft()`, `showReview()`, `runWriterFlow()` and the manual review action use sequential requests with the existing 35-second client timeout. On error the UI retains completed reports and shows partial coverage. Resume retries the failed page. Editing the text invalidates stale results. A pasted draft also exposes the review control. Exact reassembly of the four test prompts, including start, middle and tail, was asserted in WordPress. Each provider call reviews its own page. Cross-page contradictions and the accuracy of provider conclusions still need human review.

### 4. Prevent duplicate Writer drafts and recover work

Every save previously called `wp_insert_post()`. Generation progress lived only in memory. `UASK_Article_Writer::enqueue_assets()`, `ajax_save_post()`, `save_session_post()` and `store_pending()` now bind a browser-generated 128-bit token to the current author and site. The handler checks its nonce, editing and publishing permissions, post type, ownership, existing post ID and status. A site-local 120-second database lease serializes lookup and save. A second save with the same session finds the post via `_uask_writer_session` even when the initial response was lost. Edits use `wp_update_post()`. A stale request cannot demote a published post. A pending hash protects the gap before post metadata exists. On an uncertain insertion, inspect Posts before starting another session.

`assets/article-writer.js` → `checkpoint()`, `restore()`, `runWriterFlow()`, `reviewDraft()` and `savePost()` retain allowlisted fields, progress, draft identity and reviews in site/user-scoped sessionStorage. API override and nonce fields are excluded. Refresh restores work in the same tab. Re-enter an override if needed. Changed briefs invalidate pending generation, and **Start new article** clears the tab session. A successful publish clears the checkpoint. Entries older than 24 hours are discarded on restore. Closing the tab, restricted storage and browser quotas can prevent recovery. The browser copy is accessible to scripts on the same origin. Save important work as a WordPress draft. Avoid editing the same post concurrently in separate editors.

### 5. Put editorial review first

The old offline score began at 25 and added eight points for missing contractions, regardless of language. It presented the complement as a human/helpfulness percentage. `assets/ai-scanner.js` → `analyzeStylometry()`, `renderScoreUI()` and `resetReview()` now show unresolved markers, factual review status, specificity, repeated openings and readability before a collapsed optional style index. There is no contraction penalty. An optional phrasing tip applies only to conversational English. Unicode word and sentence handling covers the tested scripts. The style index and optional neural results cannot establish authorship.

`UASK_AI_Scanner::render_page()` exposes formal/technical voice and a scanner-local Hindi choice. `UASK_AI_Writer::humanize_chunk()` recognizes them. There was no change to frontend translations. Chrome tested four voices in each of English, Urdu, Arabic and Hindi on WordPress-rendered screens. For each language the index stayed the same across voices.

### 6. Recover Content Ops merges

Previously the handler retired sources one by one and saved the redirect map last without verifying success. `includes/class-content-ops.php` → `UASK_Content_Ops::handle_consolidate_posts()`, `consolidate()`, `restore_merge()` and `render_page()` now validate permissions, 2–5 distinct public sources and redirect paths, use a 180-second merge lease, create and verify the replacement, then persist a non-autoloaded journal before changing redirects or retiring originals. The journal records source status, path, metadata, previous map and replacement identity. The map is read back before retiring posts. Failed writes trigger compensating operations.

On a clean rollback originals are public, the old redirect map is verified and the replacement remains a draft for inspection. A blocked restore keeps a redirect to the published replacement for the affected source. The handler reports IDs, actual statuses and discrepancies. **Content Ops → Retry rollback** uses a nonce and permissions. If another plugin changes metadata, the handler flags the affected key and retains the journal instead of overwriting concurrent third-party edits. Inspect and reconcile those differences before retrying. The operation is not a database-wide transaction. A hard stop before the journal is saved can leave an extra replacement to inspect. External side effects from third-party publish hooks cannot be undone here.

## Versions, cleanup and preserved behavior

- `universal-adsense-kit.php` plugin header and `UASK_VERSION`, `build-zips.php` header, and `tests/smoke-test.php` fixture version now use 2.3.0.
- The only changed files inside the theme ZIP were `src/theme/advantage-press/functions.php` (`AP_THEME_VERSION`), `style.css` (Version) and `readme.txt` (Stable tag). Replacing only 2.2.1 with 2.3.0 in their backup bytes reproduced each file exactly. The screenshot matched the backup. The plugin archive has the same entry names as v2.2.1. No test fixtures, debug output or API credentials were added to it.
- Setup Wizard, Contact Inbox and admin CSS matched the backup. Forced Google CMP remains enabled, cookie notice disabled, hero off by default, built-in key values empty, both automatic image options off and the 15-post check advisory. The existing database lease implementation is unchanged.
- `includes/class-cleanup.php` → `UASK_Cleanup::purge_cleanup_state()` clears `uask_writer_lease`, `uask_writer_pending`, `uask_merge_lease` and the session post meta. `uask_merge_recovery` is removed on successful completion or verified rollback. `handle_cleanup_action()` blocks Stage 2/3 while that journal exists. The browser checkpoint is tab-side only. No new runtime files or transients were needed.
- `build_mu_runtime_code()` returned **75,612 bytes**, equal to the supplied v2.2.1 baseline, with **26,788 bytes remaining** below 102,400. Both standalone smoke and the isolated installation measured that size. The WordPress-generated file was separately linted.

<details>
<summary>Observed cleanup manifests, unchanged</summary>

`stage1_paths()` returns

`bundled/advantage-press.zip`, `bundled`, `includes/class-theme-installer.php`, `includes/class-niche-blueprints.php`, `includes/class-autopilot.php`, `includes/class-similarity.php`, `includes/data-icons.php`, `includes/class-branding-generator.php`, `includes/class-hybrid-starters.php`, `includes/class-setup-wizard.php`, `assets/admin.js`

`stage2_paths()` returns

`includes/class-readiness-audit.php`, `includes/class-deep-health.php`, `includes/class-precheck-crawler.php`, `includes/class-content-ops.php`, `includes/class-post-quality-metabox.php`, `includes/class-ai-writer.php`, `includes/class-ai-settings.php`, `includes/class-article-writer.php`, `includes/class-ai-scanner.php`, `assets/article-writer.js`, `assets/ai-scanner.js`, `assets/editor-check.js`, `assets/admin.css`, `assets`

</details>

## Verification record

I tested the installer extracted into a disposable local WordPress installation. WordPress used the actual plugin AJAX hooks, post tables, meta, option writes and nonce checks. Provider requests were intercepted by a local WordPress HTTP filter with synthetic replies. The merge suite injected option and post status failures. The browser suite ran the ZIP scripts in headless Chrome against pages rendered by the isolated WordPress installation. It used simulated fetch responses for recovery and replayed the actual WordPress rejection for the rewrite warning.

**Windows test accommodation.** The first activation failed with “The plugin does not have a valid header.” PHP on this sandbox reported `is_readable() = false` on a file that it could open and read. For the integration process alone I used a CLI-only file-open probe in place of that PHP check. It actually opens the requested file or directory and returns failure if it cannot. No permissions, WordPress core files or production plugin behavior were changed for this accommodation. MariaDB ran locally on loopback during the suite and was shut down afterward.

The following commands were run from `C:\Users\Ali\Desktop\abc` with the indicated local tools. Lint invocations were applied separately to every listed file.

```text
C:\xampp\php\php.exe build-zips.php
C:\xampp\php\php.exe -l <each PHP path>
node --check <each JS path>
C:\xampp\php\php.exe -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php
git -c core.whitespace=trailing-space diff --check -- src tests build-zips.php
```

The Git whitespace check exited 0. PHP lint covered 23 plugin files, 15 theme files, two tests, the builder and the generated MU. Node covered five release source scripts plus four archived scripts under raw. The ZIP comparison found no changed inline script bodies. No extra inline scripts were introduced.

```text
Built:
 - C:\Users\Ali\Desktop\abc/dist/universal-adsense-kit-v2.zip (365575 bytes)
PHP 8.3.37 (cli) (built: Nov 18 2026 00:57:04) (ZTS Visual C++ 2019 x64)
Node v26.13.0
PHP_LINT_PASS=42/42
NODE_CHECK_PASS=9/9
MU_RUNTIME_BYTES=75612
STRESS BENCHMARKS OK: 500 blueprints in 32.7ms | 100-heading TOC in 1.1ms | Peak Mem: 12 MB
SPRINT 1 SMOKE PASSED (validation, pagination, recovery wiring, cleanup)
ALL SMOKE TESTS PASSED: 14 niches x 3 variants (42 matrix runs), 10 languages, 6 styles x 24 SVG icons, 6 skins, compound domain splitter, theme hygiene, MU-plugin stub, and full ZIP archive verified.
MU_RUNTIME_BYTES=75612 HEADROOM=26788
universal-adsense-kit CRC + source parity PASS (29 files, 9 changed, 0 inline script changes)
advantage-press CRC + source parity PASS (19 files, 3 changed, 0 inline script changes)
BACKUP_HASHES_MATCH=3/3
```

**Integration commands** used the disposable fixture, with `UASK_DISPOSABLE_TEST=YES` in the process environment. The test PHP file also checks for the local database name and prefix. It writes test posts and must only run on a disposable installation.

```text
C:/xampp/php/php.exe -d disable_functions=is_readable -d auto_prepend_file=C:/workspace/uask230/read.php -d zend.assertions=1 -d assert.exception=1 tests/sprint1-wordpress.php C:/workspace/uask230/wp/wp-load.php C:/workspace/uask230/results
C:/Python315/python.exe -X utf8 tests/sprint1-browser.py C:/workspace/uask230/results
```

```text
WordPress 7.1.5 / MariaDB 10.4.32-MariaDB / UASK 2.3.0
PASS rewrite rejection + unchanged values accepted
PASS abc/def/ghi rejected + Urdu/Arabic/Hindi facts
PASS 18249 characters exactly reassembled from 4 prompts
PASS failed and incomplete review page
PASS nonce, busy lease, two saves / one draft, changed body, ID mismatch, publish guard, no demotion
PASS failed postmeta insert + retry retained exactly one draft
PASS Could not save redirect map. Rolled back. Source statuses, metadata and redirects verified. #33 publish, #34 publish, replacement #35 draft
PASS Could not retire source #34. Rolled back. Source statuses, metadata and redirects verified. #33 publish, #34 publish, replacement #37 draft
PASS partial recovery held live redirect + journal, nonce-protected retry restored sources
PASS normal consolidation with preserved prior map
PASS purge + MU_RUNTIME_BYTES=75612
Chrome 158.0.8127.108
PASS ur 4 voices, identical index, conversational tip correctly scoped
PASS ar 4 voices, identical index, conversational tip correctly scoped
PASS hi 4 voices, identical index, conversational tip correctly scoped
PASS en 4 voices, identical index, conversational tip correctly scoped
PASS rejected rewrite retained editor and showed both changes without retry
PASS facts + section recovery + secret exclusion + partial review 1/3 resumed at 2/3
PASS saved ID + token restored, placeholder lock, new session, manual review visible, 0 page errors
```

## SHA-256 and file sizes

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `universal-adsense-kit-v2.zip` | 365,575 | `f8e9dcab0a328729085de5ba6fb0b136308d8769e1af71c823ce9b957443af7e` |
| `universal-adsense-kit-v2.2.1-backup.zip` | 358,584 | `00a71b1c82cbcd1ccf9f72ddcec1789f9a1ae8eae4308c648360e7b0a4f1cfd9` |
| `universal-adsense-kit-v2.2.0-backup-2026-12-20.zip` | 347,065 | `8acb09201f7e67964470a63e7f54680276e53d0921af87c87e2d352653a8810e` |
| `universal-adsense-kit-v2-BACKUP.zip` | 221,797 | `73a4dc620b0e513c1c170aad4afad8a23ae4f62be960063f1380d7db41116c65` |
| `advantage-press.zip` | 51,636 | `caee98d7612d7b33199f8da437b5deb979069b2c36d932b905acf3a8c6407bb6` |
| `uask-runtime.php` | 75,612 | `427bf39957f42c558a184f39fe9eb2575310fa6cbb295573de3014f2f66f6099` |

<details>
<summary>Release entries changed relative to the backup, including the nested theme</summary>

```text
universal-adsense-kit/assets/ai-scanner.js
universal-adsense-kit/assets/article-writer.js
universal-adsense-kit/bundled/advantage-press.zip
universal-adsense-kit/includes/class-ai-scanner.php
universal-adsense-kit/includes/class-ai-writer.php
universal-adsense-kit/includes/class-article-writer.php
universal-adsense-kit/includes/class-cleanup.php
universal-adsense-kit/includes/class-content-ops.php
universal-adsense-kit/universal-adsense-kit.php
advantage-press/functions.php
advantage-press/readme.txt
advantage-press/style.css
```

</details>

<details>
<summary>Exact PHP and JavaScript lint inventory</summary>

```text
src\plugin\universal-adsense-kit\includes\class-adsense-seo.php
src\plugin\universal-adsense-kit\includes\class-ai-scanner.php
src\plugin\universal-adsense-kit\includes\class-ai-settings.php
src\plugin\universal-adsense-kit\includes\class-ai-writer.php
src\plugin\universal-adsense-kit\includes\class-article-writer.php
src\plugin\universal-adsense-kit\includes\class-autopilot.php
src\plugin\universal-adsense-kit\includes\class-branding-generator.php
src\plugin\universal-adsense-kit\includes\class-cleanup.php
src\plugin\universal-adsense-kit\includes\class-contact-form.php
src\plugin\universal-adsense-kit\includes\class-content-ops.php
src\plugin\universal-adsense-kit\includes\class-deep-health.php
src\plugin\universal-adsense-kit\includes\class-hybrid-starters.php
src\plugin\universal-adsense-kit\includes\class-indexing.php
src\plugin\universal-adsense-kit\includes\class-languages.php
src\plugin\universal-adsense-kit\includes\class-niche-blueprints.php
src\plugin\universal-adsense-kit\includes\class-post-quality-metabox.php
src\plugin\universal-adsense-kit\includes\class-precheck-crawler.php
src\plugin\universal-adsense-kit\includes\class-readiness-audit.php
src\plugin\universal-adsense-kit\includes\class-setup-wizard.php
src\plugin\universal-adsense-kit\includes\class-similarity.php
src\plugin\universal-adsense-kit\includes\class-theme-installer.php
src\plugin\universal-adsense-kit\includes\data-icons.php
src\plugin\universal-adsense-kit\universal-adsense-kit.php
src\theme\advantage-press\404.php
src\theme\advantage-press\archive.php
src\theme\advantage-press\comments.php
src\theme\advantage-press\footer.php
src\theme\advantage-press\functions.php
src\theme\advantage-press\header.php
src\theme\advantage-press\inc\customizer.php
src\theme\advantage-press\inc\design-engine.php
src\theme\advantage-press\inc\performance.php
src\theme\advantage-press\inc\template-tags.php
src\theme\advantage-press\index.php
src\theme\advantage-press\page.php
src\theme\advantage-press\search.php
src\theme\advantage-press\sidebar.php
src\theme\advantage-press\single.php
tests\smoke-test.php
tests\sprint1-wordpress.php
build-zips.php
C:\workspace\uask230\results\uask-runtime.php
raw\universal-adsense-kit\assets\admin.js
raw\universal-adsense-kit\assets\ai-scanner.js
raw\universal-adsense-kit\assets\article-writer.js
raw\universal-adsense-kit\assets\editor-check.js
src\plugin\universal-adsense-kit\assets\admin.js
src\plugin\universal-adsense-kit\assets\ai-scanner.js
src\plugin\universal-adsense-kit\assets\article-writer.js
src\plugin\universal-adsense-kit\assets\editor-check.js
src\theme\advantage-press\assets\js\main.js
```

</details>

## Remaining live checks

No live domain, AdSense account, provider credentials, remote AI detector, paid model requests or real-user draft content were used. Provider model quality, remote API quotas and billing, frontend production performance, external email, consent delivery, hosting-specific timeouts, multisite, other PHP or browser versions, simultaneous high-load writes, third-party hooks and a real server crash remain unverified. The final sprint tested cleanup manifests, the purge function and generated runtime. A complete destructive Stage 1 → 2 → 3 uninstall on a live site was not run. The installer is intended for staging verification before a wider rollout.
