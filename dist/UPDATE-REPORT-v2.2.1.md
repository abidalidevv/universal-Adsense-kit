# Universal AdSense Kit v2.2.1 | Update and audit report

**20 December 2026 · Abid Kit · WordPress plugin and AdVantage Press theme**

**Install on staging first.** The packaged plugin activated, installed its bundled theme, completed the offline wizard launch and passed all three cleanup stages in an isolated WordPress installation. The public site, actual traffic, Google account and consent banner still need review. A local score cannot predict Google's decision.

**Aap ke liye short guide** — Nayi ZIP pehle ek staging site par install karein. AdSense Audit khol kar FIX items resolve karein, manual list check karein aur DeepScan 100% tak chalayein. Agar automatic WP-Cron band hai to tab khula rakhein. Stage 2 se pehle report export kar lein. Stage 3 optional hai. Us ke baad built-in inbox form ki jagah email ya aapka configured Contact Form 7 shortcode aata hai.

## 1. Release files and evidence

The input was the existing project file `dist/universal-adsense-kit-v2.zip`. The dated backup was made before the rebuild. Both the original extracted plugin and its nested theme were compared against the backup. The new installer keeps the same filename, slug and folder layout. The plugin and theme identify as 2.2.1.

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` | 358,584 | `00a71b1c82cbcd1ccf9f72ddcec1789f9a1ae8eae4308c648360e7b0a4f1cfd9` |
| `dist/universal-adsense-kit-v2.2.0-backup-2026-12-20.zip` | 347,065 | `8acb09201f7e67964470a63e7f54680276e53d0921af87c87e2d352653a8810e` |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` | 51,641 | `af1bcf77524dd7f81a0957988ed7d1448d2d54c4b8fb5aab2bf879ae1fc06641` |

The project root is `C:\Users\Ali\Desktop\abc`. All file references below are relative to that folder unless they refer to a WordPress installation. The distributable contains one top-level `universal-adsense-kit/` folder. The detector service, report, tests, backup and build tooling are outside the installer.

### What changed in the Stage 3 runtime

| Build measured with `strlen` or bytes written | Bytes | Space left under 102,400 |
|---|---:|---:|
| Original 2.2.0 | 101,231 | 1,169 |
| 2.2.1 with zlib | 75,612 | 26,788 |
| 2.2.1 built without gzcompress and gzuncompress | 91,836 | 10,564 |

The normal build saves **25,619 bytes**. The installed MU file also measured **75,612 bytes**. The builder excludes the full setup dashboard, lengthy checklist, network probe and manual attachment backfill. The smaller settings form retains the SEO settings and the 404 table. The PHP remains readable by the PHP tokenizer. Only translation data is compressed. The plain dictionary fallback works when building without zlib. Rebuild on a host with its target extensions if a migration changes zlib availability.

## 2. Findings and changes

The following are observed code defects, configuration mismatches or preventive changes. The test table distinguishes runtime exercises from static review. A guard against a possible failure does not establish that it occurred on a production site.

### Runtime, updates and data protection

For this section `includes/` and `assets/` are under `src/plugin/universal-adsense-kit/`.

| Area and exact symbols | Root cause and change |
|---|---|
| `includes/class-cleanup.php` · `UASK_Cleanup::build_mu_runtime_code` and `includes/class-adsense-seo.php` · `render_settings_page`, `render_full_fields`, `render_checklist`, `render_runtime_fields` | Full admin HTML consumed the runtime budget. Dedicated source sections keep the large form in the plugin. Generation validates the markers, tokenizer, syntax and size before deployment. The 102,400-byte cap stays enforced. |
| `universal-adsense-kit.php` bootstrap and `UASK_Cleanup::build_mu_runtime_code` | Loading the plugin again alongside MU classes could redeclare classes or expose setup code to the reduced language API. New MU declarations wait for `plugins_loaded`. With an older 2.2.0 MU, the plugin warns the admin and suppresses incompatible optional modules until the old file is moved. |
| `UASK_Cleanup::prepare_pages_before_full_uninstall` | A partial MU write or failed page update could leave a broken site. Check the destination, refuse conflicts, write and read back a temporary file, set permissions and rename before uninstall. Propagate page update errors. Preserve the email or configured CF7 replacement, sitemap migration and theme fallback. |
| `UASK_Cleanup::handle_cleanup_action`, `delete_whitelisted_paths`, `render_cleanup_card` | Shared files and recursive directory deletion could affect other sites or unexpected files. File cleanup requires an authorized single-site administrator and allowed file changes. Listed files must resolve inside the plugin, links are skipped, and listed directories must be empty. Failure to remove a listed file stops the operation. Stage 1 wording now reflects that the writer stays. |
| `UASK_Cleanup::apply_config_snapshot`, `handle_restore_snapshot`, `purge_cleanup_state` | Imported settings could contain unexpected types or privileged slot markup. Check scalar SEO values, filter slot markup without unfiltered HTML permission, restore forced CMP values and clear leftover runtime, probe and API state by stage. |
| `includes/class-precheck-crawler.php` · `UASK_Precheck_Crawler::ajax_sweep_bloat` and `render_audit_tools_panel` | **Data-loss defect.** The orphan cleanup used a blanket deletion of every revision. It now finds up to 100 missing-parent revisions, checks the parent again, deletes via WordPress and runs core expired-transient cleanup. Added confirmation and error recovery. A valid revision and an autosave survived the test. |
| `includes/class-setup-wizard.php` · `UASK_Setup_Wizard::phase_theme_and_cleanup`, `phase_brand_and_categories` | Reruns could empty a populated sidebar, trash edited pages by slug and remove a populated default category. Preserve widgets, check title, modification date and deletion capability on default content, and skip populated Uncategorized. Back up customized navigation before rerunning the wizard. |
| Same file · `phase_pages_menus_and_seo`, `ajax_launch_step`, `handle_run_setup` | A failed page write could be ignored and a launch still reported as successful. Verify page permissions, slash WordPress input, surface failures along both launch paths and invalidate stale probes. Existing page protection remains in effect unless overwrite is selected. |
| `includes/class-theme-installer.php` · `UASK_Theme_Installer::install_and_activate`, `install_child_theme` | Theme operations need the appropriate switch, install, update and filesystem checks. Guard install destinations and synchronize the generated child theme version. Existing live themes are not forcibly overwritten. |
| `includes/class-contact-form.php` · `UASK_Contact_Form::handle_frontend_submission` | The form could report success even if database storage and mail submission both failed. It now reports an error when neither succeeds. A successful mail call alone cannot prove inbox delivery. |
| `includes/class-content-ops.php` · `UASK_Content_Ops::handle_stagger_drafts`, `handle_consolidate_posts` | Invalid selections, permissions, draft markers and failed writes could produce incorrect success counts or retire content before the replacement existed. Validate sources, exclude ambiguous permalink cases, verify the new publication first and add redirects only for confirmed transitions to draft. Multi-post writes are still separate database operations. |
| `build-zips.php` · `build_zip_from_dir`, `generate_theme_screenshot` | The builder removed an existing output before the replacement was valid and swept unrelated standalone archives. Stage and check new ZIPs, reject symlinks and failed entries and preserve unrelated archives. Removed unsupported performance claims from the theme preview. |

### AdSense, routing, scanner accuracy and scheduling

| File or class and symbol | Root cause and change |
|---|---|
| `includes/class-deep-health.php` · `UASK_Deep_Health::advance_scan` | The full plugin called a nonexistent audit method. It now consumes `UASK_Readiness_Audit::run_audit()['checks']` and the actual probe results. Old keys could report blocked bots on working pages and miss a real optional llms.txt conflict. |
| Same class · `start_scan`, `initialize_scan`, `schedule_bg_tick`, `execute_next_step`, `run_bg_tick`, `ajax_handle`, `render_page` | Automatic cron can be disabled, and overlapping browser or cron ticks can reuse an offset. Use serialized steps, authenticated browser ticks, explicit failure and retry messages, clean reset and scheduled-hook removal. On disabled cron a closed browser still needs an external cron worker to keep scanning. |
| Same class · `advance_scan` and `UASK_Content_Ops::render_page` | ASCII word counts misclassified Urdu and Arabic articles. Use Unicode letters, marks and digits. Short length is an editorial signal. A missing offline AI method was replaced with a stock-phrase hint. It makes no authorship finding. Mixed-content checks target media references. |
| `includes/class-readiness-audit.php` · `UASK_Readiness_Audit::run_audit`, `is_public_page`, `render_page` | The old score included advisories as passes. Report scored checks separately, keep the 15-post target advisory and show seven manual review items. Check public homepage assignment, password protection, missing article text and matching normalized article bodies in the recent sample. Trust pages must be published public pages. Sitemap status uses the enabled setting. Stage 1 links and theme detection work without the removed wizard or installer. |
| `UASK_Readiness_Audit::probe_bot_accessibility` and `UASK_Precheck_Crawler::probe_bot_parity_and_supply_chain`, `collect_extended_audit_checks`, `ajax_refresh_bot_parity` | Loopback failure and incomplete requests could appear verified. Distinguish unknown results, HTTP failures and successful local requests. Measure request duration instead of calling it time to first byte. Limit response sizes. Avoid unsupported domain-suffix penalties and claims that untested uploads, feeds or DNS are healthy. A user-agent-only firewall bypass suggestion was removed. |
| `UASK_Precheck_Crawler::get_inbound_link_lookup`, `render_audit_tools_panel` and `UASK_Content_Ops::handle_export_audit_report` | External hosts could count as inbound links. Crawler titles and warnings were inserted into HTML. Now filter external hosts and construct result cells with text nodes. A valid in-page anchor is distinguished from a bare placeholder in the audit. Preserve ADVISORY in Markdown exports. |
| `includes/class-adsense-seo.php` · `UASK_AdSense_SEO::relative_request_path`, `serve_virtual_endpoints`, `build_llms_txt` | Subdirectory prefix confusion could claim unrelated text routes. Validate paths, methods and home boundaries. Multisite subdirectory sites cannot claim sibling or domain-root paths. Password-protected entries are excluded from the generated public directory. |
| Same class · `resolve_ads_txt_path`, `has_google_seller_record`, `probe_ads_txt_endpoint`, `sync_ads_txt_file` | Matching a substring could accept another publisher or markup. Match a Google DIRECT record to the expected ID, probe the domain root with TLS verification, preserve other sellers and protect existing files from short writes. Skip physical root writes on Multisite, public subpaths or disallowed filesystems. Domain owners must still check the actual root response. |
| Same class · `claim_lease`, `release_lease`, `maybe_log_404`, `maybe_handle_301_redirects`, `handle_add_404_redirect`, `render_settings_page` | A transient alone allowed overlapping writes. A database claim backs the 60-second site-wide throttle. Paths exclude query strings, ignore scanner noise and remain escaped when displayed. The 25-entry cap stays. Validate redirect destinations, reject immediate self-redirects and refresh cached mappings when their contents change. The 404 table samples traffic and cannot count every request. |
| Same class · `can_display_ads_on_current_request`, `output_json_ld`, `save_author_social_fields`, `handle_save_settings` | Exclude password gates, unpublished singular content and unresolved draft markers from kit ads. Suppress kit Auto Ads during safe staging and recovery. Preserve staff and thin-content guards. Harden embedded JSON, check profile-save nonce and retain wizard-only settings on subsequent saves. External ad plugins and pasted scripts require independent review. |
| `src/theme/advantage-press/inc/performance.php` · `ap_can_display_ads`, `ap_standalone_runtime_hooks` | The theme fallback needed equivalent restrictions if the MU runtime was unavailable. Added password, publication, unresolved marker and staging/recovery guards. |

### Media, AI, front end and supporting files

| File and symbols | Root cause and change |
|---|---|
| `includes/class-adsense-seo.php` · `get_settings`, `has_webp_support`, `convert_file_to_webp`, `maybe_auto_convert_upload_webp`, `optimize_attachment_to_webp` | The package enabled both automatic tools by default despite the handover. Restore opt-in defaults while honoring saved settings. Check WebP encoder support, preserve GD palette alpha, account for EXIF orientation, skip unrecognized or animated PNGs, reserve unique names, verify output, keep originals and verify attachment metadata. Restore the original association on metadata failure. The 100 KB budget is a target. Retained files use disk and can retain EXIF. |
| Same class · `featured_alt_on_assignment`, `maybe_auto_fill_attachment_alt`, `fallback_attachment_alt_attr`, `fill_missing_content_img_alts` | The upload hook often precedes thumbnail selection. Added assignment hooks for matching parent attachments and a conservative UTF-8-safe context window for missing ALT. Protect explicit blank attributes, captions, decoration, trackers, code and existing author text. Review automatic descriptions manually. |
| `includes/class-ai-writer.php` · `UASK_AI_Writer::dispatch_completion`, `dispatch_with_fallback`, `fetch_accessible_models`, `call_gemini`, `call_openai_compatible`, `checked_html`, `write_article_chunk`, `humanize_chunk` | Stale model preferences, partial provider replies and incomplete markup could corrupt output. Refresh candidate ordering, bound request budgets, avoid outbound redirects on credentialed calls, distinguish visible Gemini parts, reject unfinished responses and verify common block nesting and draft markers. API defaults stay empty. Account-specific availability can change. |
| `includes/class-ai-scanner.php` · `UASK_AI_Scanner::ajax_remote_neural_scan`, `ajax_save_draft` and `includes/class-article-writer.php` · `UASK_Article_Writer::ajax_save_post` | Reject bad endpoint shapes, plaintext non-loopback endpoints and unexpected scores. Restrict redirects and payload sizes. Remember the endpoint after a successful response. Slash sanitized editor content for WordPress persistence. |
| `assets/ai-scanner.js` · `stripHtml`, `updateCounts`, `analyzeStylometry`, `splitForHumanizer` and scanner handlers | The analyzer omitted the plain text and word list consumed by the neural and remote paths. Preserve input, validate scores, avoid stale commits, separate complete HTML blocks, bound retries and reuse completed chunks for unchanged input and settings in the same tab. Label the remote sample limit. |
| `assets/article-writer.js` · `callChunk`, `runWriterFlow`, `savePost` | Retry recursion and ambiguous empty responses could repeat work or lose text. Bound client wait, verify responses, keep edits on resume and prompt a draft check after uncertain saves. |
| `assets/admin.js` · `lintAndRenderActiveHtml` and `assets/editor-check.js` · `updateMeter` | Filter unsafe preview markup and attributes. Clear stale editor metrics for blank input and require proper internal host boundaries. |
| `assets/admin.css` and `includes/class-readiness-audit.php` · `render_page` | Add scoped wrapping, responsive controls, scrollable tables and narrow-screen grids. The prior admin CSS remains an unchanged prefix. Wizard and Inbox inline style blocks were compared with the original. |
| `src/theme/advantage-press/style.css`, `assets/js/main.js` · `openDrawer` and `closeDrawer`, `inc/template-tags.php` · `ap_render_offcanvas_drawer` | Long mobile branding, ticker and footer text could overflow. Correct RTL skip-link positioning, wrapping, drawer focus, Escape, delayed hides on rapid reopen, ARIA state and reduced motion. System fonts remain. |
| `src/theme/advantage-press/functions.php` · `AP_THEME_VERSION`, `style.css`, `readme.txt`, `screenshot.png`, plugin entry header and `UASK_VERSION` | Synchronize the plugin and bundled theme version. Regenerate the preview and `bundled/advantage-press.zip`. |
| `uask-ai-detector/app.py` · `ScanRequest` and `scan`, `UASK_3Model_Detector_Colab.ipynb`, `uask-ai-detector/README.md` | Unlimited parallel scoring, broad browser access and different effective sample sizes were risky. Limit simultaneous requests per worker, reject blank input and use the same first 1,800 words across scorers. The notebook now uses a temporary randomized route. A route alone cannot authenticate clients. Keep the service private. |
| `README.md` and `tests/smoke-test.php` | Document opt-ins, cron and staging behavior. Use assertion-enabled commands and unique temporary files. Align stale default and source assertions with the revised behavior. Add seller, revision, DeepScan, ALT and MU regression checks. |

## 3. Verification on the final build

**Environment.** Windows, PHP CLI 8.3.37, Node v26.13.0, Python 3.15.2, Chrome 158.0.8127.108. Local WordPress core reported 7.1.5. An isolated MariaDB 10.4.32 instance used a fresh database, loopback-only binding, random credentials and a disposable content directory. No existing site database, configuration or customer data was used.

**Test adaptation.** In the Windows sandbox PHP returned false for readable and writable files that could actually be opened. For the disposable WordPress integration process only, two test helpers used real open and write probes within the fixture. The installer has no such overrides. Outbound WordPress HTTP, update callbacks and email were isolated. Host response scenarios used fixtures. This is a local integration test, with no evidence of public reachability or production ACL behavior.

| Check | Final observation |
|---|---|
| ZIP integrity and source parity | Original and new installers each passed CRC tests. 29 plugin files across 32 entries, plus 19 theme files across 22 nested entries. All regular entries matched their respective unpacked trees byte for byte. Checked for duplicate paths, wrong roots, traversal and Windows separators. |
| Line and file coverage | 48 release files including the nested archive and PNG. 26 changed and 22 unchanged. Automated line processing on 26,854 release text lines and 28,093 lines across the 56 listed files including supporting code and documentation. Checked UTF-8 decoding, NULs, merge markers and selected credential patterns. Manual review concentrated on executable logic and integration boundaries. This does not certify a manual reading or execution of every line. |
| PHP and JS | `php -l` passed for 23 plugin and 15 theme PHP files plus the builder, smoke suite and generated MU. Both compressed and plain-dictionary MU builds linted. `node --check` passed on four plugin scripts, one theme script and 12 inline scripts from rendered fixtures, including editor, analytics and starter templates. |
| Static symbol check | 188 direct UASK static-call references covering 90 distinct pairs resolved against 22 class declarations. Dynamic callbacks need separate runtime coverage. `git diff --check` passed with automatic CRLF conversion disabled for the command. |
| Smoke suite | `php -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php` passed. 14 niches × 3 variants, 10 languages, 6 styles × 24 icons, 6 skins, compound domain splitter, theme hygiene, ZIP and MU checks. Last run measured 500 blueprint builds in 34 ms, 100-heading TOC in 0.7 ms, 10 MB peak memory. These local timings do not measure Core Web Vitals. |
| WordPress installation | Activated the extracted final installer and installed AdVantage Press 2.2.1 using the WordPress theme installer. Rendered nine admin callbacks. The wizard showed Site Brief, Brand Logo, Design, Topics, Pages & AI, Launch. Four authenticated offline launch requests reached 25, 55, 85 and 100 percent. Checked eight public pages, menu locations, unchanged admin email and CMP flags. |
| Dashboard, DeepScan and crawler | Observed 42 audit rows for a healthy simulated response, 43 with seller mismatch and an llms.txt conflict, and 42 with failed loopback. The count varies with site state. Tested 15-article advisory, duplicates, password-protected content, unknown crawler access and seller mismatch. Each disabled-cron run reached 100% on 28 items. The separate crawler covered 20 + 8. |
| Cleanup integration | Executed actual Stage 1, 2 and 3 operations in the disposable installation. Re-ran the audit after Stage 1. Loaded settings, Indexing and Contact after Stage 2. Confirmed the plugin directory was gone after Stage 3, shortcode migration, snapshot retention, purge, MU settings and 75,612-byte output. Repeated guest, staff, staging, password and search guard tests on the full plugin and MU. |
| Content retention | One active revision and one autosave survived the sweep. A missing-parent revision and its metadata were removed. A forced metadata generation failure restored the original attachment MIME, path and metadata. |
| Images and languages | WordPress GD fixtures decoded palette and resized transparent PNGs with alpha 127 at widths 600 and 1,200. Verified collision-safe naming, URL agreement, JPEG, small PNG skip, existing WebP refusal, original retention, attachment success, featured assignment and explicit empty ALT. Smoke fixtures included Urdu, Arabic and Hindi captions. |
| Text endpoints and concurrency | 11 simulated URI cases passed for domain root, subpath, query, key, llms.txt, Multisite boundaries and malformed paths. The physical seller-file merge retained another seller and was identical on a second save. A 16-process SQLite-backed lease test had one winner, using translated SQL syntax. Verified query stripping, 25-row cap and escaped table content. Production MySQL concurrency under traffic was not benchmarked. |
| Browser UI | 360 paired theme samples at 320 and 375 px, LTR and RTL, six skins and 15 headers cycling through 12 footers and six palettes. Zero measured horizontal overflows. Checked Escape, focus return and rapid reopen. Tested seven rendered admin panels at 320, 375 and 1,280 px with core and kit styles. Zero overflows across 21 samples. Crawler warning and title markup rendered as text. Other design combinations remain untested. |
| AI and detector | Simulated responses covered invalid JSON, truncated completions, incomplete HTML and multipart Gemini text. A browser mock processed 600 words across three chunks, verified the remote payload, preserved the editor after a failed second block and retried only the failed block. Parsed the detector Python AST, notebook JSON and Python bodies of its two code cells. Stubbed scoring verified 2,100 to 1,800 words, weighted result, blank 422 and busy 429. |
| Coexistence | CLI fixtures passed new MU alone, new MU with regular plugin, activation after MU, full plugin, both filtered stage copies and the prior 2.2.0 MU warning path. Compared full and MU translation dictionaries with and without compression. |

### Screens rendered

`universal-adsense-kit`, `uask-audit`, `uask-inbox`, `uask-settings`, `uask-article-writer`, `uask-ai-scanner`, `uask-content-ops`, `uask-api-settings` and `uask-deep-health`. The separate width tests excluded the two locked pages.

### Cleanup contract

The actual arrays from `UASK_Cleanup::stage1_paths()` and `stage2_paths()` were identical to the original package. The audit and runtime improvements fit existing files. DeepScan uses inline JavaScript in `includes/class-deep-health.php`. The stage lists below are generated from the returned arrays.

**Stage 1** includes 11 entries.

`bundled/advantage-press.zip`, `bundled`, `includes/class-theme-installer.php`, `includes/class-niche-blueprints.php`, `includes/class-autopilot.php`, `includes/class-similarity.php`, `includes/data-icons.php`, `includes/class-branding-generator.php`, `includes/class-hybrid-starters.php`, `includes/class-setup-wizard.php`, `assets/admin.js`.

**Stage 2** includes 14 entries.

`includes/class-readiness-audit.php`, `includes/class-deep-health.php`, `includes/class-precheck-crawler.php`, `includes/class-content-ops.php`, `includes/class-post-quality-metabox.php`, `includes/class-ai-writer.php`, `includes/class-ai-settings.php`, `includes/class-article-writer.php`, `includes/class-ai-scanner.php`, `assets/article-writer.js`, `assets/ai-scanner.js`, `assets/editor-check.js`, `assets/admin.css`, `assets`.

**After Stage 2**, the six remaining files are `universal-adsense-kit.php` plus `includes/class-adsense-seo.php`, `includes/class-cleanup.php`, `includes/class-contact-form.php`, `includes/class-indexing.php` and `includes/class-languages.php`.

**Purge review.** `purge_cleanup_state(false)` clears the DeepScan hook and state, setup flag, probe caches, activation and scan locks, the inbound lookup and 404 throttle. The new option names `uask_scan_lease` and `uask_404_lease` are explicitly deleted. Full cleanup additionally removes `uask_indexnow_log`, `uask_404_log`, `uask_api_settings`, `uask_detector_endpoint`, `uask_autopilot_cfg` and the unread and missed-schedule transients. The pre-cleanup snapshot stays. The optional inbox table drop was left unchecked. Site identity, SEO, design and runtime settings remain.

**Stage 3** installs `wp-content/mu-plugins/uask-runtime.php`. It keeps SEO, schema, virtual endpoints, language support, guarded slots, redirects, WebSub hooks, media guards, 404 handling and a compact Settings screen. `UASK_Indexing` and IndexNow submissions are excluded. An existing verification key may still have a text route. The separate theme fallback is retained. A site already running a previous Stage 3 MU should keep the regular plugin active, back up that old MU and move it outside the MU folder when the compatibility notice appears.

## 4. Pre-application playbook

The checklist belongs in **AdSense Audit**, which remains available through Stage 1. No new plugin, external tracking, hosting account, CDN dependency or DNS change was needed. Manual checkboxes reset on reload. Export the audit and keep a separate record of editorial sign-off.

### Before applying on each domain

1. **Validate ownership and account eligibility.** Check the correct domain in AdSense Sites, your ability to edit its HTML and the actual verification option presented to your account. Confirm the applicant meets eligibility requirements. Check the publisher ID in the final page source and look for duplicate snippets from Site Kit, the theme, a tag manager and other plugins.
2. **Review real value before volume.** Pick several representative pages from every topic. Each should solve a distinct reader problem with original examples, useful evidence, accurate dates and attribution. Replace demonstration content, copied snippets, invented experience, generic filler and unverified generated claims. Use real authors and licensed images. Confirm the primary language is supported. Urdu appears on Google's language list. A few transliterated words cannot establish the language of an entire site.
3. **Walk the site signed out.** Open every menu on a phone, check each category, follow internal links and submit a contact test. Confirm the homepage works without a login or challenge. Ensure each link has a useful destination and that published pages contain finished content. Check pages older than the 200-item dashboard sample manually or with the full crawler.
4. **Verify access from outside the host.** Check HTTPS, redirects, robots.txt, the homepage, representative articles and the actual XML sitemap. Compare crawler errors with verified server logs. A local user-agent simulation cannot prove Google can fetch the site. Never relax a firewall for a claimed user agent alone.
5. **Verify seller information.** Google recommends ads.txt. Check the domain-root file in a logged-out browser and compare its seller ID to the AdSense account. Existing static files and server rules can override virtual endpoints. A path install needs coordination with the root owner. A successful llms.txt check has no demonstrated approval value.
6. **Check policy, consent and privacy.** Read the generated policy pages and replace generic claims with accurate disclosures for this site's data collection, vendors, contact and advertising. For personalized ads in the EEA, UK and Switzerland, check the Google-certified CMP requirements, publish the appropriate Google message and test the visitor experience. Forced settings cannot publish or verify an account-side message.
7. **Review ad placement and traffic.** Avoid accidental clicks near menus, download controls or interactive elements. Inspect empty and login screens. Keep useful content prominent. Review referrals and suspicious spikes. Never click your own live ads, solicit clicks or purchase automated visits. Check policy alerts and resolve them before requesting review.
8. **Measure the actual pages.** Use PageSpeed Insights on the homepage, a typical article and an image-heavy article. Review LCP, INP and CLS on mobile. Recheck with caching, consent and ad scripts enabled. A system-font stack avoids a webfont download in the theme. A host or companion plugin can still add its own resources.
9. **Pilot the rollout.** Validate a single site and its restoration process before deploying widely. For a large portfolio, document the audience, editorial purpose, owner and distinct reporting for each site. Changing colors, domains or templates cannot supply original value. Google's Search spam documentation separately addresses large-scale low-value publishing and using multiple sites to obscure scale.

**Interpreting the score.** I found no fixed 400-item approval list or 15-post minimum in the cited public eligibility and readiness guides. The kit's article counts, word counts, theme choices, eight trust-page templates, section depth and performance heuristics are project recommendations. Google makes the decision. Some FIX labels describe local configuration rather than a Google rule. A high score still needs human policy and editorial review.

### Official guidance used

- [AdSense eligibility](https://support.google.com/adsense/answer/9724?hl=en) and [preparing site pages](https://support.google.com/adsense/answer/7299563?hl=en)
- [AdSense Program policies and invalid traffic](https://support.google.com/adsense/answer/48182?hl=en) and [Google Publisher Policies](https://support.google.com/adsense/answer/10502938?hl=en)
- [Replicated content and added value](https://support.google.com/publisherpolicies/answer/11190248?hl=en) and [supported languages](https://support.google.com/adsense/answer/9727?hl=en)
- [AdSense ads.txt guide](https://support.google.com/adsense/answer/12171612?hl=en) and [Google consent requirements for publishers](https://support.google.com/adsense/answer/13554116?hl=en)
- [Google Search spam policies](https://developers.google.com/search/docs/essentials/spam-policies) for the separate scaled publishing consideration

## 5. Deployment, unresolved checks and optional work

1. Save a full staging clone or backup of the database, uploads, active theme, plugin and any existing MU runtime. The supplied old ZIP covers plugin code and its bundled theme only. It cannot restore edited content, inbox rows, media, settings or the active theme installation.
2. Upload `universal-adsense-kit-v2.zip` through WordPress Plugins and check the version. Back up an existing customized parent theme before using any explicit replacement action. The bundled version and the currently installed active theme can differ. Check the child theme on staging.
3. On established sites review cleanup, menu, page overwrite, identity and branding choices before launch. Confirm the existing privacy page is actually published. WordPress may already have a draft at the target slug. Run the local audit, live checklist and export before Stage 2. Keep Stage 2 if you still need the built-in inbox and IndexNow.
4. Recheck public pages, ad settings and contact after any cleanup. To roll back a deployed change, restore the matching site backup and old plugin version together. Restore the matching MU state as well. Avoid two competing runtimes.
5. Test production hosting behavior separately. The live website and AdSense account were not supplied for this run. Imagick, real CDN/WAF and Multisite routing, external mail receipt, third-party plugin installs, other PHP and WordPress versions, live Google crawler access, real provider keys, remote model weights, Docker and the Colab tunnel were not exercised. No benchmark here covers a 100-site rollout. No guarantee of crash-free operation, policy compliance, approval or portfolio anonymity is implied.
6. Optional future work includes a private authenticated detector gateway, host-specific Imagick and Multisite tests, a resumable site-wide duplicate report beyond the recent 200 items and an external crawl from a controlled staging host. The companion detector is in the repository and remains optional. Its randomized notebook path is sensitive, and a public deployment needs separate access controls. No detector service was published.

## 6. File-by-file inventory

Each row is a verified local file. Hashes here are the first 12 hexadecimal characters of SHA-256. Binary entries show a dash for text length. The comparison is with the dated 2.2.0 package. Companion and repository files sit outside that package.

| Relative file | Lines | Bytes | SHA-256 prefix | Comparison |
|---|---:|---:|---|---|
| `src/plugin/universal-adsense-kit/assets/admin.css` | 2,016 | 42,747 | `543b9a06a4af` | changed |
| `src/plugin/universal-adsense-kit/assets/admin.js` | 2,307 | 95,463 | `400f39af6975` | changed |
| `src/plugin/universal-adsense-kit/assets/ai-scanner.js` | 726 | 35,245 | `3ba0aba2bf1a` | changed |
| `src/plugin/universal-adsense-kit/assets/article-writer.js` | 515 | 23,329 | `0932d9c374b5` | changed |
| `src/plugin/universal-adsense-kit/assets/editor-check.js` | 48 | 2,048 | `efe11f68dd9e` | changed |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` | — | 51,641 | `af1bcf77524d` | changed |
| `src/plugin/universal-adsense-kit/includes/class-adsense-seo.php` | 2,222 | 119,405 | `0f3726bba7df` | changed |
| `src/plugin/universal-adsense-kit/includes/class-ai-scanner.php` | 441 | 27,467 | `6c4862affcc7` | changed |
| `src/plugin/universal-adsense-kit/includes/class-ai-settings.php` | 354 | 19,710 | `c708ed388f51` | same |
| `src/plugin/universal-adsense-kit/includes/class-ai-writer.php` | 1,331 | 71,890 | `99c45795c557` | changed |
| `src/plugin/universal-adsense-kit/includes/class-article-writer.php` | 571 | 34,554 | `45d25c097cd4` | changed |
| `src/plugin/universal-adsense-kit/includes/class-autopilot.php` | 539 | 30,051 | `6d7ecfe00559` | same |
| `src/plugin/universal-adsense-kit/includes/class-branding-generator.php` | 341 | 17,266 | `ea4644e6b0d6` | same |
| `src/plugin/universal-adsense-kit/includes/class-cleanup.php` | 667 | 34,843 | `366a559fdaff` | changed |
| `src/plugin/universal-adsense-kit/includes/class-contact-form.php` | 338 | 16,211 | `34591bdf5c57` | changed |
| `src/plugin/universal-adsense-kit/includes/class-content-ops.php` | 911 | 51,906 | `dd7dcb2a8485` | changed |
| `src/plugin/universal-adsense-kit/includes/class-deep-health.php` | 646 | 34,490 | `de16d48f3926` | changed |
| `src/plugin/universal-adsense-kit/includes/class-hybrid-starters.php` | 121 | 8,412 | `9a5df414e26b` | same |
| `src/plugin/universal-adsense-kit/includes/class-indexing.php` | 208 | 8,573 | `a8d0c1a62511` | same |
| `src/plugin/universal-adsense-kit/includes/class-languages.php` | 1,094 | 100,613 | `4968be8e46a8` | same |
| `src/plugin/universal-adsense-kit/includes/class-niche-blueprints.php` | 764 | 65,438 | `aa00bf535ac1` | same |
| `src/plugin/universal-adsense-kit/includes/class-post-quality-metabox.php` | 278 | 15,893 | `0b92e659682f` | same |
| `src/plugin/universal-adsense-kit/includes/class-precheck-crawler.php` | 844 | 45,396 | `54750b4b1f62` | changed |
| `src/plugin/universal-adsense-kit/includes/class-readiness-audit.php` | 744 | 42,166 | `cada2f67b907` | changed |
| `src/plugin/universal-adsense-kit/includes/class-setup-wizard.php` | 2,292 | 151,854 | `fc7438fddce6` | changed |
| `src/plugin/universal-adsense-kit/includes/class-similarity.php` | 302 | 11,245 | `19b4b30734c5` | same |
| `src/plugin/universal-adsense-kit/includes/class-theme-installer.php` | 297 | 12,065 | `50fca5a80205` | changed |
| `src/plugin/universal-adsense-kit/includes/data-icons.php` | 162 | 36,301 | `ddf7bcf0b307` | same |
| `src/plugin/universal-adsense-kit/universal-adsense-kit.php` | 379 | 17,784 | `d4d59e6a8d6e` | changed |
| `src/theme/advantage-press/404.php` | 36 | 1,891 | `2339d4e8acf6` | same |
| `src/theme/advantage-press/archive.php` | 96 | 4,234 | `4c2f7374a2a5` | same |
| `src/theme/advantage-press/assets/js/main.js` | 111 | 4,314 | `0949f5a80416` | changed |
| `src/theme/advantage-press/comments.php` | 33 | 756 | `d34e574a9f93` | same |
| `src/theme/advantage-press/footer.php` | 380 | 24,526 | `92ba7fcef515` | same |
| `src/theme/advantage-press/functions.php` | 170 | 5,573 | `f78a5a42b6f6` | changed |
| `src/theme/advantage-press/header.php` | 276 | 12,452 | `d37d64697ca3` | same |
| `src/theme/advantage-press/inc/customizer.php` | 112 | 4,466 | `9e966c84bc41` | same |
| `src/theme/advantage-press/inc/design-engine.php` | 385 | 14,176 | `66b607895a4d` | same |
| `src/theme/advantage-press/inc/performance.php` | 152 | 6,847 | `c89596bc53ee` | changed |
| `src/theme/advantage-press/inc/template-tags.php` | 725 | 34,613 | `32ff13bcaa9d` | changed |
| `src/theme/advantage-press/index.php` | 161 | 6,609 | `faea7c695367` | same |
| `src/theme/advantage-press/page.php` | 29 | 675 | `4bf5a93bc003` | same |
| `src/theme/advantage-press/readme.txt` | 10 | 340 | `6071c6839d03` | changed |
| `src/theme/advantage-press/screenshot.png` | — | 11,524 | `df8ea0784399` | changed |
| `src/theme/advantage-press/search.php` | 45 | 1,868 | `030eeddbd918` | same |
| `src/theme/advantage-press/sidebar.php` | 67 | 2,610 | `460ba8f37f78` | same |
| `src/theme/advantage-press/single.php` | 119 | 4,683 | `14110706282e` | same |
| `src/theme/advantage-press/style.css` | 2,489 | 47,250 | `102d4949a0cb` | changed |
| `uask-ai-detector/app.py` | 104 | 4,025 | `8714146518df` | companion/repo |
| `uask-ai-detector/Dockerfile` | 7 | 202 | `abcc8c9dbebe` | companion/repo |
| `uask-ai-detector/README.md` | 25 | 1,760 | `ecc2f0221aef` | companion/repo |
| `uask-ai-detector/requirements.txt` | 7 | 121 | `e3e8bc583b0e` | companion/repo |
| `uask-ai-detector/UASK_3Model_Detector_Colab.ipynb` | 182 | 7,729 | `0a687d994f39` | companion/repo |
| `build-zips.php` | 144 | 5,933 | `6aeae51aafec` | companion/repo |
| `tests/smoke-test.php` | 701 | 70,165 | `0023a395292e` | companion/repo |
| `README.md` | 69 | 8,559 | `3871f82170c3` | companion/repo |
