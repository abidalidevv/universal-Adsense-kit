# Universal AdSense Kit 2.3.2 | Phase 2

26 December 2026 · Windows · Local release · 3 of 12 planned units

## What the operator should do

1. Back up the database, uploads, plugins, theme and any existing MU file. Try the package on a staging copy first. The kit ZIP installs the plugin and contains AdVantage Press 2.3.2. Check the active theme version separately.
2. In Setup Wizard leave the starter skipped or create a draft for editorial review. Existing content wins on collision. The old publish input also saves a draft.
3. Run DeepScan before relying on the readiness score. With automatic cron disabled, keep the page open or use a working host cron. Reopen the screen after an interrupted browser session. If the site changed, start a fresh scan.
4. On the audit screen inspect reachability, unknowns and critical findings before the percentage. Review any URL in a signed-out window, fix the cause, purge relevant caches and scan again. Signed-out HTML and simulated crawler requests are observations from your host.
5. Confirm mail receipt, public author information, a tested backup and applicable Google messaging only after checking them. The marks are owner statements. They expire after seven days or when the site signature changes. Completed scan evidence expires after one hour. Rerun after an external DNS, cache or firewall change even if the local signature did not change.
6. Export the evidence before removing tools. Keep the reports private. They can include site URLs, findings and site configuration. A score measures kit checks. Google decides approval.

## Root causes and repairs

Paths below use the plugin root `src/plugin/universal-adsense-kit/` unless qualified.

| Area | Cause and implemented behavior | Main files and symbols |
|---|---|---|
| A01–A04 | Counts from short lists hid older articles and could make a partial run look complete. Freeze IDs in key order, retain offsets and label excluded, unknown, stale and failed responses. Only explained N/A leaves the denominator. Critical failures override a high score. Separate observed evidence, policy links, kit guidance and owner goals. The 15-article check remains advisory. | `includes/class-audit-evidence.php` · `ids()`, `begin()`, `advance()`, `coverage()`, `checks()`, `grade()`. `includes/class-readiness-audit.php` · `run_audit()` |
| A05–A10 | Configuration and slug checks alone missed broken pages, changed slugs and invalid seller files. Map page roles to saved IDs, prefer the WP privacy setting, inspect public HTML for author name and profile links, contact controls and consent script. Check root ads.txt against configured seller data and follow robots sitemap discovery. Parse XML with external networking disabled. | `includes/class-audit-probes.php` · `roles()`, `html()`, `seller()`, `parse_map()`, `probe()`. `includes/class-adsense-seo.php` · `probe_ads_txt_endpoint()`. `includes/class-cleanup-review.php` · `privacy_page()` |
| A11–A12 | Home-only and stored-body checks missed links emitted by templates and different crawler responses. Queue pages, variants, local links and canonical destinations. Check the origin, DNS answers and each redirect. Stop on unsupported destinations. No authentication cookies. Keep observed response status and suggested next checks. | `includes/class-audit-probes.php` · `seed()`, `allowed()`, `request()`, `enqueue()`. `includes/class-precheck-crawler.php` · `crawl_post_batch()`, `get_inbound_link_lookup()`, `probe_bot_parity_and_supply_chain()` |
| Outdated results | Several screens computed separate answers. WordPress also reloaded scalar options as strings in a later request. Normalize scalar values, invalidate on content and relevant configuration changes and supported cache hooks. Re-grade expiring owner confirmations against the saved run. The dashboard, exports, cleanup review and rejection brief use shared evidence. | `universal-adsense-kit.php`, evidence `signature()`, `confirm()`, `confirmed()`. `includes/class-content-ops.php` · `handle_export_audit_report()`, `build_appeal_summary_markdown()`. `includes/class-cleanup.php` · `export_review()` |
| Coverage and hosting | One long job or a disabled scheduler could strand a scan. Browser and cron share a database lease and cursor. Duplicate starts reuse active work. Separate configured HTTPS from response checks. Inspect HTTP and www behavior, AAAA and IPv6 where available, REST, cache signals, PHP uploads, ZIP and WebP support. Optional same-site mail DNS observations cannot establish delivery. | `includes/class-deep-health.php` · `start_scan()`, `execute_next_step()`, `run_bg_tick()`, `get_snapshot()`, `report()`. Precheck crawler `collect_extended_audit_checks()` |
| A15–A17 | Failed AI output could fall back to a demo and existing slugs were unsafe. Default skip. Explicit AI failure stops creation. Check insert result and saved status, guard collisions and recognize the same starter after an edit. | `includes/class-setup-wizard.php` · `phase_optional_starter_post()`, `assets/admin.js` |
| Older link candidates | A recent-only shortlist missed relevant old posts. Read published unprotected candidates in pages of 100, retain the top 12 and use the scan for a small orphan preference. No model selection changed. | `includes/class-article-writer.php` · `get_internal_link_candidates()` |
| Missing URLs | A shared throttle could hide unrelated paths. Sample by path under a database lease, omit queries and synthetic missing-URL probes, bound the log to 25 paths and escape output. Simultaneous visits can be sampled out. Counts are approximate. | `includes/class-adsense-seo.php` · `maybe_log_404()`, `handle_add_404_redirect()` |

## Scope and cleanup

- Batch limits of 12 local records or three HTTP probes per tick with a time check between units. Each request has up to two redirects and a 1 MiB body budget. At 5,000 queued probes the run reports partial coverage. XML traversal samples up to three locations per map. HTML inspection does not execute a visitor's JavaScript.
- `UASK_Cleanup::stage1_paths()` has 11 entries. `stage2_paths()` has 16 including the two new audit classes. Stage 1 keeps them. Stage 2 removes them. `purge_cleanup_state()` clears the DeepScan schedule, scan state, report, `uask_audit_revision` and `uask_audit_confirmations`. Per-path external-cache samples expire in 60 seconds. Page role option `uask_trust_page_ids` and starter post meta `_uask_starter_origin` remain to preserve content identity on reinstall.
- `includes/class-cleanup-files.php` · `mu_plan()` recognizes the prior 2.3.1 runtime fingerprint. Stage 3 still leaves an active MU runtime. Use a matched site backup for rollback, including the previous database, files, media and MU. Purge caches and retest public forms and URLs after restore.
- Version 2.3.2 is synchronized in the plugin header and `UASK_VERSION`, theme `style.css` and `functions.php` and the build script. No theme redesign, provider changes, new credentials or dashboard CSS file changes. Forced Google CMP settings remain. No live publication, DNS edit, external upload or Git push was performed.


## Verification on the packaged code

PHP 8.3.37 CLI, Node v26.13.0, WordPress 7.1.5, MariaDB 10.4.32 and Chrome 158.0.8127.108 on Windows. Detailed test output in `raw/phase2/verification.txt` and the local handoff copy. PASS line counts refer to grouped checks.

| Run | Observed result |
|---|---|
| `php build-zips.php` in the release checkout | 387,765-byte installer. CRC and byte-for-byte source checks passed on all 33 plugin files and 19 files inside the 51,640-byte theme. All seven ZIPs in dist passed CRC. |
| `php -l` | 47 PHP files across source, tests and builder passed. Generated MU passed separately. |
| `node --check` | Five standalone JS files passed. Four extracted scripts across DeepScan, crawler and content ops passed with PHP interpolations replaced by test JSON and boolean values. |
| `php -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php` | All smoke tests passed, including the 35/36 incomplete coverage case, critical override, XML, seller, URL limits and cleanup manifests. 42 blueprint combinations, 10 languages and 6 skins. |
| `tests/phase2-wordpress.php` | 10 PASS lines. 201 local records including 200 articles. The last marker was reported. Only 200/201 public pages were reached. WAIT verdict, fake HTML seller rejection, translated Contact, HTTP 403/429/503, HTTP and www redirects, XML child, external redirect stop, REST and cache fixtures. Four concurrent workers sent eight missing-path visits. Three distinct paths remained in the sampled log. |
| Continuation and starter | Disabled automatic WP-Cron, explicit callback, busy and expired lease, second PHP request under 64M, owner changes without more HTTP, stale edit, starter skip, no-key failure, collision, insert error and renamed draft retry passed. |
| `tests/phase1-wordpress.php` direct run | 20 PASS lines covering refusal, rollback, interrupted recovery, direct Stage 3, independent MU, protected content, reinstall and legacy conflict. |
| `tests/sprint1-wordpress.php` and `tests/sprint1-browser.py` | 19 PASS lines. Rewriter, Unicode facts, 18,249 characters in four prompts, idempotent save, browser recovery, language scoring and merge rollback passed. |
| Browser and staged WordPress exercise | 15 PASS lines. Owner form, interrupted scan and resume, blocked access shown as incomplete, six downloads, Stages 1–3 and reinstall. Document width matched 390 and 1440 px on settings, audit and DeepScan. Zero page errors observed. |
| `UASK_Cleanup::build_mu_runtime_code()` | `MU_RUNTIME_BYTES=78332` out of 102,400. 24,068 bytes free. Previous local baseline 77,555. |

### SHA-256

| Artifact | SHA-256 |
|---|---|
| `dist/universal-adsense-kit-v2.zip` | `3e774da42480226b0c0e7e8785fb6e15aaa0068070596730df50d9fbb73b7f80` |
| `dist/universal-adsense-kit-v2.3.2-backup.zip` | `3e774da42480226b0c0e7e8785fb6e15aaa0068070596730df50d9fbb73b7f80` |
| `dist/universal-adsense-kit-v2.3.1-backup.zip` | `f3577a36a34923955fbe367e486560f1c2ecdad9bad6b3ea6c1f2881de74321e` |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` | `e772452538ee199c1f0b1488a474ae8efb04560f2385774a4bc5f7d0b294da5b` |
| `Generated uask-runtime.php` | `0c370977920d5ddf574928d20fbacde5ffa7d485a4d66330de94101d1d6d1c7e` |
| `Unchanged assets/admin.css` | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| `raw/phase2/verification.txt` | `c0dcd6c8cef4065c5ee39ebeedfa42f8c74bff7c0b1a9d4691bba2bf1e04c839` |

### Release file inventory

Changed source, tests, build files and packages relative to the frozen 2.3.1 files. The report, verification text, version bundle, new backup, discussion and roadmap accompany this list.

- `build-zips.php`
- `dist/universal-adsense-kit-v2.zip`
- `src/plugin/universal-adsense-kit/assets/admin.js`
- `src/plugin/universal-adsense-kit/bundled/advantage-press.zip`
- `src/plugin/universal-adsense-kit/includes/class-adsense-seo.php`
- `src/plugin/universal-adsense-kit/includes/class-article-writer.php`
- `src/plugin/universal-adsense-kit/includes/class-audit-evidence.php`
- `src/plugin/universal-adsense-kit/includes/class-audit-probes.php`
- `src/plugin/universal-adsense-kit/includes/class-cleanup-files.php`
- `src/plugin/universal-adsense-kit/includes/class-cleanup-review.php`
- `src/plugin/universal-adsense-kit/includes/class-cleanup.php`
- `src/plugin/universal-adsense-kit/includes/class-content-ops.php`
- `src/plugin/universal-adsense-kit/includes/class-deep-health.php`
- `src/plugin/universal-adsense-kit/includes/class-precheck-crawler.php`
- `src/plugin/universal-adsense-kit/includes/class-readiness-audit.php`
- `src/plugin/universal-adsense-kit/includes/class-setup-wizard.php`
- `src/plugin/universal-adsense-kit/universal-adsense-kit.php`
- `src/theme/advantage-press/functions.php`
- `src/theme/advantage-press/style.css`
- `tests/phase1-wordpress.php`
- `tests/phase2-wordpress.php`
- `tests/smoke-test.php`
- `tests/sprint1-wordpress.php`

### Remaining checks on a real site

- External responses used controlled fixtures. Actual GoDaddy DNS, Hostinger routing, cache, TLS, dual-stack access with a real AAAA record, firewall behavior, public crawler visits, Search Console and Google review remain unverified. A user-agent simulation cannot establish actual Google access.
- Automatic cron was disabled. The external callback was invoked directly. No hosting scheduler was configured. A real memory exhaustion, the 5,000-job ceiling, huge archives and very slow DNS were not load-tested.
- Local WP used disposable installs with filesystem compatibility shims, outbound HTTP and mail blocked. WordPress.org update checks produced offline warnings. No real AI service, destination mailbox, regional consent prompt, external restore, live multisite, subdirectory network, old PHP matrix, Imagick/GD matrix or full managed-host upgrade was exercised. Browser viewport checks used Chrome emulation.
- Bylines and forms are markup signals. Confirm authorship, delivery and page purpose manually. A custom author profile URL or JavaScript-only content can require review. No automated tool can certify content originality or approval.

### Version history

Local source checkpoint `phase2-verified` follows `phase1-verified` at `0790ba15a671b81781059b13040f9c51e6129d2a`. Keep the ZIP alongside `raw/versions/uask-v2.3.2-phase2.bundle` because generated packages are excluded from Git. Next planned work is ML 2.3.3. Design and writer model selection stay separate.
