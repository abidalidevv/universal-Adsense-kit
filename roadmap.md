# Universal AdSense Kit • Development roadmap

**Abid Kit | 27 December 2026 | Current v3.2.1 · P0 baseline v2.3.0**

[Detailed discussion, owner corrections aur Q01–Q60](UASK-DISCUSSION-2026-12-23.md) · [v2.3.0 evidence](dist/UPDATE-REPORT-v2.3.0.md) · [v2.2.1 history](dist/UPDATE-REPORT-v2.2.1.md)

**Start here.** Project root `C:\Users\Ali\Desktop\abc`. [Phase 0 verification](dist/PHASE-0-REPORT.md) complete. [Phase 1 cleanup](dist/UPDATE-REPORT-v2.3.1.md) locally tested. [Phase 2 audit](dist/UPDATE-REPORT-v2.3.2.md) locally tested. [ML repair](dist/UPDATE-REPORT-v2.3.3.md) locally tested. [P3 contribution review](dist/UPDATE-REPORT-v2.4.0.md) locally tested. [P4 niche profiles](dist/UPDATE-REPORT-v2.5.0.md) locally tested. [P5 trust pages](dist/UPDATE-REPORT-v2.6.0.md) locally tested. [P6 design engine](dist/UPDATE-REPORT-v2.7.0.md) locally tested. [P7 AI safeguards](dist/UPDATE-REPORT-v2.8.0.md) locally tested. [P8 media/watermark/charts](dist/UPDATE-REPORT-v2.9.0.md) locally tested. [P9 readiness/recovery](dist/UPDATE-REPORT-v3.0.0.md) locally tested. [P10 reader tools/maintenance](dist/UPDATE-REPORT-v3.1.0.md) locally tested. [P11 independence/comparison](dist/UPDATE-REPORT-v3.2.0.md) locally tested. [v3.2.1 full audit & fixes](dist/UPDATE-REPORT-v3.2.1.md) complete locally! Next: AI model benchmark & live 5–10 site pilot (`F` future backlog remains deferred).

## 1. Decisions jo har release mein follow karne hain

| Area | Owner requirement |
|---|---|
| Team | 6 humans, 6 PCs. Har person apne assigned domain par setup se publishing, audit, cleanup aur further updates tak poora workflow kar sakta hai. Central PC optional. |
| Language | Wizard English. Public language har domain par manually selectable. Regional spelling, currency, measurements aur native RTL typography. Tier 1 aur worldwide readers. |
| Strict readiness | At least 30 eligible editorial articles, 30–42 planning target. Har in-scope article ≥1,400 meaningful words. No upper cap, filler, ad-click target ya mandatory traffic floor. Existing 15-article rule advisory. |
| Originality | Q01–Q60 adaptive bank. Evidence-based scoring, honest unknowns, native language, no compulsory screenshots, charts, tables ya FAQs on every post. |
| Design | Niche, audience aur content type se coherent layout. Zero external font downloads by default. Mobile aur desktop separate review. Existing sites ka look automatic change nahi hoga. |
| Author | Manual editor name. Existing suggestion control preserve. Real work, genuine team, no invented authority. |
| Media | Relevant in-post images, reversible domain watermark, optional evidence-based charts. Original file survives. |
| AI | Free-only by default, no unexpected cross-provider calls. Model selection benchmark ke baad. No fake facts, silent overwrites, duplicate saves ya unreviewed automatic publishing. |
| Cleanup | Deep audit → export → verified backup → selected cleanup → independent public test → manual application. Publishing continue ho sakti hai. Normal delete aur Stage 3 ki distinction explicit. |
| Exclusions | Account management owner ke paas. AdSense API, Flippa manager, DNS editing, domain renewals, portfolio server aur paid subscriptions deferred. |

### Status aur target order

**Kitna kaam hai?** 14 planning rows ka matlab 14 compulsory releases nahi. P0 preparation hai. Uske baad 11 implementation units hain, phir optional aur deferred work.

| Group | IDs | Count |
|---|---|---:|
| Preparation | P0 | 1 |
| Cleanup, accurate audit and language repair | P1, P2, ML | 3 |
| Per-post quality, niche profiles, trust and design | P3, P4, P5, P6 | 4 |
| AI, links and media, readiness, ongoing publishing | P7, P8, P9, P10 | 4 |
| Optional after pilot | P11 | 1 |
| Deferred backlog | F | 1 |

**Resume point** — All 12 of 12 planned units (`P0`, `P1`, `P2`, `ML`, `P3`–`P10`), optional `P11`, and the `v3.2.1` full production-readiness audit & defect-fix release are complete locally! Next: AI model benchmark (10 briefs blind test) and 5–10 site live staging pilot. Phase `F` remains deferred.

Version numbers planning labels hain. P1 aur ML ko alag release candidates mein rakhein. ML ko v2.3.3 ka suggested patch label diya hai taake language bugs full design work ka wait na karein. Actual tag release ke waqt baseline se decide ho.

| ID | Proposed target | Deliverable | Depends on | Current state |
|---|---|---|---|---|
| P0 | v2.3.0 baseline | Verified rollback copy, fixtures, baseline audit | Existing project | Complete · [Report](dist/PHASE-0-REPORT.md) · [94 captures](raw/phase0/index.html) |
| P1 | v2.3.1 | Safe cleanup, failure recovery, publication after removal | P0 | Complete locally · [Report](dist/UPDATE-REPORT-v2.3.1.md) |
| P2 | v2.3.2 | Truthful audit, starter protection, useful hosting checks | P0, P1 | Complete locally · [Report](dist/UPDATE-REPORT-v2.3.2.md) |
| ML | v2.3.3 | Fix localized categories and language direction | P0, retest P1 | Locally tested · [Report](dist/UPDATE-REPORT-v2.3.3.md) |
| P3 | v2.4.0 | Adaptive Original Contribution Checker | P2, ML | Verified locally · [Report](dist/UPDATE-REPORT-v2.4.0.md) |
| P4 | v2.5.0 | Full Niche Profiles, topic map, localized taxonomy | ML, P3 | Complete locally · [Report](dist/UPDATE-REPORT-v2.5.0.md) |
| P5 | v2.6.0 | Truthful trust pages | P1, P4 | Complete locally · [Report](dist/UPDATE-REPORT-v2.6.0.md) |
| P6 | v2.7.0 | Design Engine, typography and mobile layouts | P4, P5 | Complete locally · [Report](dist/UPDATE-REPORT-v2.7.0.md) |
| P7 | v2.8.0 | Writer and Rewriter safeguards, sources and recovery | P3, P4 | Complete locally · [Report](dist/UPDATE-REPORT-v2.8.0.md) |
| P8 | v2.9.0 | Media, watermark, charts, contextual linking | P4, P6, P7 | Complete locally · [Report](dist/UPDATE-REPORT-v2.9.0.md) |
| P9 | v3.0.0 | Integrated readiness and rejection recovery | P1–P8, ML | Complete locally · [Report](dist/UPDATE-REPORT-v3.0.0.md) |
| P10 | v3.1.0 | Useful niche tools and ongoing maintenance | P9 | Complete locally · [Report](dist/UPDATE-REPORT-v3.1.0.md) |
| P11 | v3.2.0 | Optional complete independence and local comparison | P1, P9, pilot | Complete locally · [Report](dist/UPDATE-REPORT-v3.2.0.md) |
| F | Future | Handover manager, optional portfolio app and integrations | Separate decision | Deferred |

## 2. Code map and baseline evidence

Paths neeche project root ke relative hain. **P** means `src/plugin/universal-adsense-kit/`. **T** means `src/theme/advantage-press/`. Plugin PHP classes table mein `P/includes/class-*.php` se map hoti hain. Browser scripts `P/assets/` mein hain.

| Concern | Existing entry points |
|---|---|
| Bootstrap, admin routing, dependencies | `P/universal-adsense-kit.php`, `UASK_Plugin`, activation/deactivation hooks |
| Provisioning | `class-setup-wizard.php`, `class-autopilot.php`, `class-branding-generator.php`, `class-theme-installer.php`, `admin.js` |
| Niche and language | `class-niche-blueprints.php`, `class-languages.php`, `UASK_Autopilot::category_names()`, `getCategoryMap()` |
| Audit | `class-readiness-audit.php`, `class-precheck-crawler.php`, `class-deep-health.php`, `class-content-ops.php` |
| Editor | `class-post-quality-metabox.php`, `editor-check.js`, `class-article-writer.php`, `article-writer.js` |
| AI | `class-ai-writer.php`, `class-ai-settings.php`, `class-ai-scanner.php`, `ai-scanner.js`, optional separate `uask-ai-detector/` |
| Public runtime | `class-adsense-seo.php`, `class-contact-form.php`, `class-indexing.php`, `class-languages.php`, `class-cleanup.php` |
| Cleanup and recovery | `class-cleanup.php`, `class-cleanup-files.php`, `class-cleanup-review.php` |
| Extra modules | `class-similarity.php`, `class-hybrid-starters.php`, `class-content-ops.php` |
| Theme | `T/inc/design-engine.php`, `inc/template-tags.php`, `inc/customizer.php`, `inc/performance.php`, templates, `style.css`, `assets/js/main.js` |
| Distribution | `build-zips.php` → `P/bundled/advantage-press.zip` → `dist/universal-adsense-kit-v2.zip`. Build can regenerate theme screenshot. Keep these MD files outside package roots. |

### Measured starting state at v2.3.0

| Artifact | Value |
|---|---|
| SHA-256 of v2.3.0 distribution | `f8e9dcab0a328729085de5ba6fb0b136308d8769e1af71c823ce9b957443af7e` |
| SHA-256 of nested theme ZIP | `caee98d7612d7b33199f8da437b5deb979069b2c36d932b905acf3a8c6407bb6` |
| SHA-256 of locked admin stylesheet | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| PHP isolated result | PHP 8.3.37. Generated MU 75,612 bytes. 26,788 bytes spare. PHP token parse successful. |
| Cleanup manifests | Stage 1 lists 11 entries, Stage 2 lists 14. All present at baseline. Counts can change when new modules are added. |
| Package comparison | ZIP and nested theme CRC clean. PHP, JS and CSS packaged files match source. |
| Coverage defect | 13 named niches × 9 non-English languages = 117 pairs. 21 dedicated, 96 generic. Urdu/Arabic with existing dir=ltr remain LTR. |
| Theme functions | 15 headers, 12 footers, 6 palettes, 6 skins, 3 font presets. |
| Declared support | Plugin and theme declare WordPress 6.0 and PHP 7.4 minima. PHP 8.3 check alone does not verify minimum versions. |

### Preserve on every branch

- [ ] `UASK_AI_Writer::default_api_keys()` empty. No credentials in defaults, rendered HTML, prompt debug, logs, exports, screenshots, saved test fixtures, distributables or source history.
- [ ] `cookie_notice=0`, `use_google_cmp=1`, hero default OFF, `auto_webp_upload=0`, `auto_image_alt=0`, existing ad safeguards intact.
- [ ] Setup Wizard and Contact Inbox locked styles untouched. Compare CSS hash and visual baseline including inline CSS. Theme changes stay in frontend scope.
- [ ] Preserve 15-article advisory, editorial-first detector, placeholder guards, fact protection, idempotent draft sessions, merge recovery and DB `claim_lease` guards.
- [ ] Existing docstrings and working functionality preserved. No unnecessary `documentation.html` or screenshot replacements.
- [ ] New file, option, cron event, transient, post meta, media artifact and table each have documented creation, retention, export, purge and rollback behavior.
- [ ] No admin, generative AI, heavy crawler or editor modules added to Stage 3. Hard ceiling 102,400 bytes. Record exact before/after and reason for any increase.

## 3. P0 · Baseline and version control

**Goal.** Current working setup ko recoverable bana kar changes start karna.

- [x] Read [original handover](raw/CHATGPT-HANDOVER-BRIEF.md) and both update reports. Read actual target files and call sites. Older brief includes historical file names. Use current package inventory.
- [x] Inspect Git status and diff first. Existing worktree contains tracked modifications and untracked test/report files. Do not reset, overwrite, or fold unrelated work into the patch. Separate current working source from last Git commit.
- [x] Before source edits create **one ZIP-only backup** `dist/universal-adsense-kit-v2.3.0-backup.zip` from verified current distribution. If already present compare contents and preserve the existing copy. For future versions use the version being replaced. SHA-256 equality required.
- [x] Keep `universal-adsense-kit-v2-BACKUP.zip`, `universal-adsense-kit-v2.2.0-backup-2026-12-20.zip` and `universal-adsense-kit-v2.2.1-backup.zip` untouched. Git ignores ZIP files. A tag alone will not preserve them.
- [x] Preserve source checkpoint, current theme ZIP hash, settings fixture and rollback notes separately. Review local Git changes by file. No remote push or public upload implicitly authorized.
- [x] Prepare disposable WordPress with synthetic data, blocked real provider calls and local mail capture. Only an isolated install can execute destructive cleanup tests. Do not use the owner's site, real inbox, publisher tags or ad clicks.
- [x] Record fresh/upgrade state for all 6 wizard steps, 9 admin areas, theme and current release tests. Capture desktop and mobile screenshots as private evidence.

### Local version control and recovery

The checkout already has a GitHub origin. No GitHub link, password, token or remote write is needed for local history. Last observed local main commit `426cc52` is v2.2.0. The working package is v2.3.0. Existing unstaged work remains the owner's working tree. No remote status is implied.

| Local path | What it recovers |
|---|---|
| `dist/universal-adsense-kit-v2.3.0-backup.zip` | Exact installable plugin and bundled theme. 365,575 bytes. SHA-256 equals the v2.3.0 distribution hash in section 2. |
| `raw/versions/uask-v2.3.0.bundle` | Standalone local Git history of the working source, tests, the two update reports, original handover brief and both Markdown files. The tag `uask-v2.3.0` preserves the pre-recheck plan. The tag `plan-verified` contains the revised plan. |
| `raw/versions/uask-v2.3.0-phase0.bundle` | Offline tag `phase0-verified` contains source, tests, documentation, sanitized settings, private captures and evidence. Keep the ZIPs separately. |
| Existing project Git history | Remains separate and unchanged. The local bundle is a private recovery copy, not a replacement for existing history. |

**Verify or recover from the project root in PowerShell.** Choose a fresh target. Never clone over the working project. The offline clone reads only the local bundle. Generated ZIPs stay separate. Original source does not contain a live site's database, media, configuration or inbox.

```powershell
git bundle verify .\raw\versions\uask-v2.3.0.bundle
git bundle list-heads .\raw\versions\uask-v2.3.0.bundle
git -c core.autocrlf=false clone .\raw\versions\uask-v2.3.0.bundle .\raw\versions\restore-v2.3.0
git -C .\raw\versions\restore-v2.3.0 log --oneline --decorate -2
```

On future phases, record baseline ZIP hash, changed paths, new checkpoint/tag, actual tests and next actions. Preserve the previous bundle. If continuing offline history, clone the last bundle privately, transfer reviewed changes, inspect any deletions, commit the next phase there, then export a new versioned bundle and test it in a separate folder. Keep the existing GitHub repository untouched unless owner explicitly requests synchronization. Never push a private archive or raw brief automatically. A second copy on another disk protects against losing the development PC.

**Result, 23 December 2026.** Restore completed using the v2.3.0 backup. The two database exports matched and all 3,391 files matched. A configured v2.2.1 site retained its data after plugin upgrade. Its theme stayed at 2.2.1. See [recovery commands and findings](dist/PHASE-0-REPORT.md) and the [synthetic fixture](raw/phase0/settings-fixture.json). Current source and site backups have different roles.

## 4. P1 · Safe cleanup, production readiness and recovery

**Local result, 23 December 2026.** [v2.3.1 report and limits](dist/UPDATE-REPORT-v2.3.1.md) · [Test evidence](raw/phase1/verification.txt) · [Starting source inventory](raw/phase1/source-inventory.json). Keep Stage 2 when the site depends on the kit form, IndexNow or Inbox. The acceptance matrix below includes host checks still to be performed.

| Checkpoint | Local value |
|---|---|
| Installer | `dist/universal-adsense-kit-v2.zip` · 379,277 bytes · SHA-256 `f3577a36a34923955fbe367e486560f1c2ecdad9bad6b3ea6c1f2881de74321e` |
| Frozen backup | `dist/universal-adsense-kit-v2.3.1-backup.zip` · byte-identical to the P1 installer |
| Offline history | `raw/versions/uask-v2.3.1-phase1.bundle` · tag `phase1-verified` · preserve the ZIP separately |
| Generated MU | 77,555 bytes · 24,845 bytes spare · active after Stage 3 |
| Remaining work | Check your own hosting, cache, delivery and customer-site restore. Defer Inbox overflow, single-page pagination and full language repair to their own scope. |

**Primary code.** `UASK_Cleanup::handle_cleanup_action()`, `stage1_paths()`, `stage2_paths()`, `purge_cleanup_state()`, `prepare_pages_before_full_uninstall()`, `build_mu_runtime_code()`, `build_config_snapshot()`, `render_cleanup_card()`, contact and SEO runtime, main plugin bootstrap. Resolve C01–C10 in discussion §33.

**P0 regression cases.** Record installed theme and plugin versions independently. A pre-existing Privacy Policy draft survived the wizard. Check published status and anonymous access before readiness or cleanup. Provide an editor review link and retain existing content. Keep the 390 px Inbox overflow (497 px) on the UI backlog under the CSS lock. Test the one-page pagination deprecation in a separate theme patch. [Evidence](dist/PHASE-0-REPORT.md).

### Work sequence

1. **Explain choices.** Keep tools for ongoing Writer use. Stage 1 removes setup. Stage 2 keeps built-in contact path and lean plugin. Stage 3 installs MU and removes original folder. Ordinary WP deletion is a separate path. Give visible dependency warning before deactivation where possible. Avoid destructive automatic uninstall callbacks.
2. **Inventory.** Count and list IDs, URLs and key hashes for published posts, pages, scheduled/private posts, drafts, media, categories, menu items, active theme, redirects, form placements, contact data count, sitemap, verification, ad controls, custom blocks, widgets and embeds. Record intended changes separately.
3. **Prepare evidence.** Offer local export of audit, per-URL failures, coverage, final review and sanitized configuration. No raw provider keys or irrelevant personal data. Confirm private files + DB restore point. Snapshot covers only selected settings. Preserve prior known good point until new one is verified.
4. **Block unsafe runs.** Check authorization, action nonce, capability, single site, allowed file modifications, filesystem ownership, collisions, symlinks, available space, active merge recovery, in-flight writer/scan jobs and temporary locks. Resolve unfinished work. Concurrent cleanup gets busy status.
5. **Dependencies.** Discover shortcodes by actual usage and saved page IDs, including translated slugs, blocks, widgets and reusable content. Validate `[uask_contact_form]` replacements before removing handler. Existing CF7 must be active and the referenced form valid. If equivalent form plus inbox required and unavailable, recommend Stage 2. Never silently replace a working form with mailto or expose private admin address.
6. **Dynamic sitemap.** MU currently registers `[uask_sitemap]`. Prefer retaining it when MU handles it. Confirm rendering is safe and content stays current after publish, update, unpublish and rename. Current renderer lists recent articles, with an existing limit of 50. Decide paged full listing vs explicitly labelled recent list. XML sitemap checked separately.
7. **Stage runtime.** Validate source markers, tokenizer availability, compression fallback, size, syntax, ownership and writable paths. Verify identical bytes before atomic replacement. Keep a recoverable previous owned runtime. No overwriting unrelated MU files.
8. **Verify independently.** A public request while the regular plugin still serves traffic cannot prove MU independence. Use a disposable clone or reversible handoff and a fresh request with the main plugin inactive. Verify hooks, rendered tags, public files, language, ads guards, redirects and form. Check cold and cached pages. Provide an external recovery path if PHP fails to load.
9. **Commit or restore.** Persist each migration step and its previous value. If a later operation fails restore only changes made by that run. Report exact remaining state. Do not overwrite concurrent human edits. Retain recovery evidence through the final verification. Keep no false success on partially deleted Stage 1/2 manifests.
10. **Cleanup state.** Define AI option removal when AI tools stop, with explicit impact preview. External constants, browser session, vendor revocation and backups are independent. Do not erase pending merge or writer state prematurely. Retain public content and required SEO settings.
11. **Inbox.** Keep messages by default. Warn that retaining DB rows does not preserve inbox UI. Export separately, verify count and access, require explicit confirmation before any deletion. Defer destructive inbox deletion outside automatic migration. Capture DB failure accurately.
12. **Final report.** Compare before/after public endpoints, article hashes, expected page migrations, preserved features, lost optional features, module versions, outstanding manual tests and rollback instructions. Never leave the only recovery tool inside the deleted plugin folder.

### Failure and acceptance matrix

| Test | Expected outcome |
|---|---|
| Direct Stage 3 vs Stage 1 → 2 → 3 and rerun | Same intended production behavior, safe retries, no duplicate hooks. |
| User lacks permission, expired nonce, disabled file mods, Multisite | No destructive work. Explain restriction. |
| Foreign MU, unwritable directory, short write, rename failure, oversize or parse failure | Stop, old runtime and main plugin recoverable. |
| Third migration write fails, final plugin removal fails, browser refresh | Journal identifies completed steps, retry or compensation verified. |
| Active merge or simultaneous setup/save | No state loss. Safe hold, resume after resolution. |
| Contact shortcode on custom slug, linked page, widget, CF7 missing | Retain working route or block downgrade. No raw shortcode. |
| Inbox 0 and >0 records, export error, drop error | No unconfirmed deletion. UI availability and retention accurately reported. |
| Root install, WP in subfolder, stale physical ads.txt, virtual fallback | Correct public seller and other lines preserved or unresolved status with reason. |
| New post after cleanup, category rename, update, archive, attachment redirect | Dynamic links current, correct head tags, intended redirects, no duplicate ads or fatal errors. |
| Upgrade/reinstall regular plugin over MU | No duplicate declarations or output. Correct module takes over. Older MU warning tested. |
| Rollback exercise | Restore previous database, files and MU together. Purge caches. Compare prior URLs, media and form receipt. |

**Ship gate.** Zero unexplained losses of user content, permissions, media, verification or contact capabilities. Do not advertise complete plugin removal while an active MU remains. A full plugin-free path is P11.

## 5. P2 · Audit correctness and useful hosting checks

**26 December 2026** · [Report](dist/UPDATE-REPORT-v2.3.2.md) · [Test evidence](raw/phase2/verification.txt). Local tag `phase2-verified`. Keep `dist/universal-adsense-kit-v2.3.2-backup.zip` with `raw/versions/uask-v2.3.2-phase2.bundle`.

**Code.** `UASK_Readiness_Audit::run_audit()`, `probe_bot_accessibility()`, `UASK_Precheck_Crawler::probe_bot_parity_and_supply_chain()`, `crawl_post_batch()`, `get_inbound_link_lookup()`, `UASK_Content_Ops::build_appeal_summary_markdown()`, `UASK_Setup_Wizard::phase_optional_starter_post()`, `class-deep-health.php`, SEO endpoints.

- [x] A01–A04. Separate coverage, severity, result, policy reference and personal threshold. Count stable IDs across batches. Never use a 100 or 200 item sample as total. Unknown, stale, failed and not-applicable are distinct. Exclude explained N/A only. One critical issue overrides aggregate color.
- [x] A05–A10. Check real published bylines and links, trust pages by role and actual public response, contact form behavior, CMP evidence, live root ads.txt and parsed sitemap indexes. One evidence source feeds dashboard, exports and rejection report.
- [x] A11–A12. Probe relevant public pages including AdSense user agents, rendered internal links and canonical destinations. Use bounded requests, safe WordPress URL validation and redirect checks, no cookies or private destinations. Simulations are labelled. Refresh stale evidence after content, cache, domain or setting changes.
- [x] A15–A17. Disable silent demo fallback to published post. Preserve existing posts on slug collision. Handle zero and WP_Error results. Retry safely. Keep optional starter default skip.
- [x] Run short batches with lease, cursor, progress, timer and manual resume. Test disabled WP-Cron with and without an explicitly invoked cron callback, blocked loopback, duplicate cron, expired lease, interrupted browser and low memory.
- [x] Implement HTTPS, www, IPv6 when published, 403/429/5xx, cache, REST, upload compatibility and owner confirmations. HTTP tests used fixtures and the no-AAAA case.
- [x] Audit 404 storage and escaping with harmless encoded paths and concurrent visits. Preserve DB lease semantics. Confirm valid WordPress 404 responses versus soft 404s.
- [ ] On staging confirm external DNS, live IPv6 where available, TLS, cache purge, host scheduler, mail delivery, CMP and actual restore. No provider credentials or DNS writes needed for local checks.

**Acceptance examples.** Inject an error on item 201 and the report must include it. Mark 1/36 unreachable and dashboard cannot show complete. Publisher ID plus false HTML ads.txt cannot pass. Same slug with existing article must preserve original title, content and publication state. Errors identify URL, expectation, observation, remedy and retest.

## 6. ML · Focused multilingual repair

**26 December 2026** · [ML verification](raw/ml/verification.txt) · [Release report](dist/UPDATE-REPORT-v2.3.3.md). Scope below verified in local fixtures. Tag `ml-verified` in `raw/versions/uask-v2.3.3-ml.bundle`. Frozen release `dist/universal-adsense-kit-v2.3.3-backup.zip`.

- [ ] Obtain native editorial sign-off in all nine languages. Test device font coverage, additional mobile browsers and real language packs on staging. Chrome visual checks covered Urdu. No bulk translation of existing material.

**Root.** `UASK_Languages::get_localized_categories_map()`, `format_localized_category_desc()`, `filter_language_attributes()`, `get_ui_dictionary()`, `UASK_Autopilot::category_names()`, wizard `match_category_description()`, `admin.js` category functions, language stub in `UASK_Cleanup::build_mu_runtime_code()`, theme template strings.

- [x] Give each existing named niche a curated topic set in 9 non-English languages. Cover 117/117 pairs semantically. An alias to the same generic list does not count. English baseline checked separately. Native examples in discussion §27.
- [x] Use shared data for offline setup, Autopilot, browser preview, POST validation, selected term creation, descriptions and Writer context. Support Custom before generic fallback. If unable to provide appropriate localized suggestions ask for editor input and mark draft incomplete.
- [x] Preserve manual labels, selected terms, translated descriptions, slugs and existing post assignments across language changes. Preview changed values, flag outdated page text, avoid duplicate normalized terms. No automatic changes to live permalinks.
- [x] Replace conflicting `dir` and `lang` consistently. Test LTR → RTL, RTL → LTR, missing attribute, single/double quotes, mixed case, existing xml:lang and unrelated attributes. Preserve intentional nested directions and code/URL isolation. English setup UI must not switch public locale unintentionally.
- [x] Test normal plugin and generated MU for identical public behavior, including en-US/en-GB decisions. Keep the category catalog outside MU. Translate form labels, validation, search, 404, sitemap empty states, navigation, author, metadata, related posts and accessibility strings.
- [x] Validate Urdu/Arabic mixed numbers, URLs, punctuation, short and long headings, ALT text without mbstring, readable font coverage and RTL drawer keyboard behavior. Do not treat a dictionary key existing as proof of native quality.
- [x] Review missing unsupported locales separately. No accidental English fallback marketed as full language support. Hindi detector tests do not automatically add Hindi to the setup list.

**Acceptance.** Automated coverage count, no duplicate or blank terms per pair, native sample review for each language, all 10 locales tested in both runtime states, language switch and Custom tests. No locked admin CSS changes. Document any unreviewed languages.

## 7. P3 · Original Contribution Checker

**Source of questions.** [Discussion §08](UASK-DISCUSSION-2026-12-23.md) is the canonical 60-question bank, including the owner's 15 original requirements. Integrate with `UASK_Post_Quality_Metabox::render_metabox()`, `save_metabox()`, `editor-check.js`, Posts row actions and Content Ops. A checker available after Stage 1 cannot depend on a setup-only file.

- [x] Identify niche, sub-niche, language, article type, intent, evidence and review mode. Allow editor correction. Apply universal questions plus relevant conditional questions. No blanket demand for screenshots or charts.
- [x] Results per question include ID, applicability, scope, source sentence, evidence, status, confidence where appropriate, suggested action, reviewer and checked revision. No hidden auto-edit. Manual override records justification.
- [x] Suggested starting weights are originality 25, facts 20, practical usefulness 20, intent 15, editorial clarity 10, transparency 5 and links/media 5. Recalculate across applicable items only. Unknown/pending stays visible. Zero applicable items gives “Needs review”. Critical facts override overall score.
- [x] First pass local and free. Duplicate passages, broken links, marker count, unit mismatch, missing metadata and stale source dates. Meaning and firsthand claims need human confirmation. Optional AI remains deferred. Require explicit privacy choice if ever added. Preserve previous human decisions only if evidence is unchanged.
- [x] Posts list action “Check Now”, status column, filters for weak, unknown and stale. At editor end show original contribution, factual review, similar posts and editable improvement suggestions. Access follows post-level permissions. No page-load call to a paid or remote model.
- [x] Existing published post must not be demoted by checking it. Protect unresolved editor markers on new publishing. Preserve Classic and Gutenberg content, revision handling, autosaves, previews and REST saves.
- [x] Store only needed results by revision and rules version. Export before Stage 2. Specify which data stays for next install and which private annotations are purged.

**Tests.** Recipe with no software version, travel guide with no tool, explainer with no photo and valid calculator with brief text get zero irrelevant deductions. Unsupported “tested” or paid recommendation without basis flagged. Q01–Q60 each have at least one applicable example. Score unchanged on repeated scan. Revised content invalidates stale checks. Language/scoring comparisons exclude English-contraction bias.

**Local verification** · [P3 evidence](raw/phase3/verification.txt). Current review only. A saved check replaces obsolete decisions when evidence changes. Use the private export for history. Keyword and pattern coverage varies by language. Recheck after profile, source or taxonomy changes. No automated factual verdict.

## 8. P4 · Niche Profiles and topic architecture

**Files.** `class-niche-blueprints.php`, `class-autopilot.php`, `class-setup-wizard.php`, `class-languages.php`, `class-branding-generator.php`, `admin.js`, `UASK_Article_Writer::get_site_context()`.

- [ ] One versioned profile per domain. Language and region independent. Site name, sub-angle, expertise, audience, vocabulary, unit/currency, evidence limits, categories, tags, available resources and restrictions. Owner inputs outrank domain suggestions.
- [ ] Treat category catalog and sub-niche definitions as data. Start with gardening, tech and recipes. Expand through the 13 groups in discussion §09. Add 50+ specializations progressively with locale tests. Existing baseline 13 named niches must continue to work.
- [ ] Suggest 3 brand/title/slogan alternatives with rationale, edit lock, logo fit, short mobile title and localized spelling. Never claim domain availability. Custom input supported without AI.
- [ ] Plan 30–42 useful articles across category pillars. Validate one real reader task per article. Show uncovered questions, redundant titles and thin archives. Current 4–6 wizard guidance is revisable, no arbitrary Google threshold.
- [ ] Proposed term has name, URL slug, intent, native description, useful SEO title, related posts and reusable tags. Normalize duplicates. Preview every create/update. Preserve existing links. No automatic archive explosion, keyword stuffing or fake location pages.
- [ ] SEO/AEO/GEO support through direct answers, topical relationships, structured visible facts, crawlable links, captions, source-backed tables and current dates. Schema must match actual page. Keep llms.txt optional.

**Tests.** Same niche, different audience produces different relevant plan. Same site reopening retains edits. German gardening and Urdu gardening have correct labels and descriptions. No wrong-domain links on profile import. Existing SEO plugin conflicts reported. No domain, email, verification or API secrets inherited unintentionally.

## 9. P5 · Trust pages and editorial identity

**Files.** `build_offline_pages()`, `build_localized_offline_pack()`, `phase_pages_menus_and_seo()`, `class-contact-form.php`, audit and editor UI.

- [ ] Collect actual site facts from questionnaire in discussion §13. Unknown data generates a private review item. No invented company age, response times, qualifications, location or testing promise.
- [ ] Generate editable previews for About, Contact, Editorial, Privacy, Terms, Cookies, Disclaimer and HTML Sitemap. Adapt additional sections to actual tools, niche, ads, analytics, affiliate use and data processing.
- [ ] Check contact channel, actual consent controls, publisher identity, corrections route and applicable disclosures. No assertion of universal legal compliance. Flag required review for sensitive subjects.
- [ ] Manual byline preserved. Keep name suggestion available, never overwrite a typed name. Honest team/pseudonym option. Link every published article to its actual editorial owner.
- [ ] Page roles persist by IDs. Current slugs, translated pages, alternate contact plugins, manually maintained terms and linked menus stay intact. No new live pages without reviewed preview.

**Tests.** No other site's domain, stale email, template filler or generic claim. Toggling an analytics service marks the relevant disclosure stale. Existing contact shortcode migration passes P1 in each selected language. No duplicate trust pages on rerun.

## 10. P6 · Design Engine and font performance

**Start with complete reading experiences.** Current `UASK_Autopilot::sanitize_identity()` can choose random headers and footers. `admin.js` has separate random style choices. Theme functions `ap_get_design_settings()`, `ap_build_dynamic_css()`, `ap_body_skin_class()`, `ap_render_offcanvas_drawer()` and templates control rendering. A profile must connect those choices.

| Pilot | Desktop | Mobile | Article and media |
|---|---|---|---|
| Balcony gardening | Seasonal topic bar, calm cards, contextual seasonal sidebar | Compact header, growing task links, no crowded widgets | Plant conditions, staged photos, soil examples, local seasonal notes |
| Technology troubleshooting | Prominent search, platform/version navigation, contents rail | Search-first drawer, readable code and short jump links | Symptoms, backup, steps, validation, rollback, uncropped screenshots |
| Recipes | Cuisine or ingredient lists, wide cooking photo, recipe summary | Jump-to-recipe, ordered ingredients, serving selector | Serving amounts, substitutions, preparation steps, relevant images |

- [ ] Extend existing theme rather than shipping multiple plugins. Choose a compatible set for desktop header, mobile pattern, footer, home, archive, article, author, sidebar, related posts, contents, card shape, ratio, typography, colors and spacing. Retain existing preset aliases and saved settings.
- [ ] Preview 3 compatible options on realistic full pages. Save per-component overrides. Shuffle only unlocked items. Same saved site at same version renders consistently. A 10-site contact sheet can spot repeated structure even when colors differ.
- [ ] Define text and background contrast, focus ring, button states and dark-mode colors as pairs. Avoid alignment based only on left/right. Respect long native labels, RTL, keyboard navigation, zoom, reduced motion, mobile safe areas and visible focus.
- [ ] Default font stack uses platform fonts first. Editorial, technical and guide styles can differ by hierarchy, width, weight and spacing. Give Urdu and Arabic script-appropriate fallbacks. Test actual glyphs and line boxes on target devices. No remote font calls or compulsory external CSS.
- [ ] Example design starting points, subject to visual tests — mobile body 17–18 px, desktop body 18–20 px, English paragraphs around 60–75 characters per line. Use flexible sizing and native-script review. No fixed text clipping. Title, byline and caption hierarchy visible.
- [ ] Keep hero default OFF. Reserve image dimensions, set responsive source sizes, lazy-load below fold, avoid delaying the real LCP image. Only enqueue needed code. No site-wide charting or UI framework for a single block.
- [ ] Theme templates to check include `header.php`, `footer.php`, `sidebar.php`, `single.php`, `index.php`, `archive.php`, `page.php`, `search.php`, `404.php`, `comments.php`, `inc/template-tags.php`, `inc/design-engine.php`, `inc/performance.php`, `inc/customizer.php`, `style.css` and `assets/js/main.js`.

**Acceptance.** Screens at 320, 390, 768, 1366/1440 px with long heading, empty state, no featured image, real content, RTL, keyboard and zoom. No overflow or blocked navigation. Network log shows zero default theme font downloads. Compare before/after page weight, requests, LCP and CLS. Field p75 targets LCP ≤ 2.5s, INP ≤ 200ms, CLS ≤ 0.1 where real data exists. No field data means “unmeasured”. [Performance reference](https://web.dev/articles/vitals). Wishlist counts in discussion §28 are expansion ideas, not release gates.

## 11. P7 · Writer, Rewriter, sources and recovery

**Scope.** Preserve the current models. Work on the safeguards here with offline fixtures. Provider selection, comparisons and model changes follow the 12 planned units.

**Files.** `class-ai-writer.php` including `write_article_chunk()`, `humanize_chunk()`, `protected_tokens()`, `review_pages()`, `dispatch_with_fallback()`. Also `class-article-writer.php`, `class-ai-scanner.php`, `class-ai-settings.php`, `article-writer.js`, `ai-scanner.js`, and the separate optional detector.

- [ ] Feed niche, sub-angle, site and section intent, selected locale, audience, source extracts, terminology, owner evidence, categories and earlier summaries to each appropriate call. Do not send private material or unneeded posts.
- [ ] Keep protected token checks. Add semantic contrasts, conditions, source context, unit and date consistency, repeated facts, claims needing review and negation. A second AI opinion is a suggestion, never external verification by itself.
- [ ] Full draft review including end sections. Progress by checked parts, prompt budget, exact failed part, user retry and revision-bound summary. Detect cross-page contradictions. Browser refresh and quota interruption preserve safe state without storing keys.
- [ ] Preserve idempotent draft token + post ID, capability/nonce guards, cross-user isolation, pending write repair, duplicate click safety, new session, post publish status and rollback. AI scanner editorial checks stay local by default.
- [ ] Optional Python detector is external to production MU. Document opt-in, redaction, timeout and graceful offline behavior. No paid API or local GPU required for browser workflow.

**Tests.** Exact 25 → 75 dropped link case, repeated prices, placeholders, Unicode digits, dates, changed units, “decreased” → “increased” with the same number, two providers failing, last page timeout, duplicate save, changed author, new article session, RTL preservation and recovery after reload. Confirm original content survives and no secret enters recovery state.

## 12. P8 · Internal/external links, images, domain watermark and charts

### P8a. Links and evidence

- [ ] `UASK_Article_Writer::get_internal_link_candidates()` must find a relevant older article outside the latest 40. Build a bounded, resumable index with category, heading, topic, canonical URL, status and orphan signals.
- [ ] Suggest deliberate anchors and incoming links from related articles. Skip current URL, drafts, duplicate targets, irrelevant tags, blocked pages, and automatic link loops. Existing article edit requires preview.
- [ ] Store source URL, author or publisher if known, access date, supported claim, context and evidence status. Validate reachable final response separately from truth. No fabricated citations or hidden host requests.

### P8b. Media placement

- [ ] Offer per-section image suggestions with reason and no-image option. Prefer actual owner evidence. Search existing library, then approved provider. Search is editor initiated. Stock photography cannot prove firsthand tests.
- [ ] Pixabay search caching, rate limits, source record and local approved downloads per [API rules](https://pixabay.com/api/docs/). Unsplash separate compliant display path or disabled. No local rewrites of required hotlinks. Pexels pending issuance. No mass harvesting.
- [ ] Validate remote source, redirects, MIME, byte limit, decoded pixel size and supported format. Preserve orientation, alpha, quality and original. Handle GD, Imagick, disabled WebP and unsupported media without data loss. Public derivatives should not leak sensitive location metadata.
- [ ] Insert native image or figure markup under approved heading with dimensions, localized ALT, caption, source and responsive sizes. Keep credits independent of watermark. Existing author media not replaced without confirmation.

### P8c. Optional domain watermark

| Control | Behavior |
|---|---|
| Scope | Off by default. Enable for site, post or image with per-image override and explicit preview. Separate featured and body choices. |
| Text | Confirmed public domain. Show www choice and safe rendering of internationalized names. Strip scheme, path, port, tracking and credentials. Escape as plain text. |
| Style | Size relative to image, corner, padding, light/dark contrast and adjustable opacity. Ensure mobile readability. |
| Eligibility | Original/authorized derivatives only. Missing permission, restricted provider, already watermarked or shared image → skip or review. No automatic claim of ownership. |
| Rendering | Keep pristine source. Produce a distinct derivative with tracked source and parameters. Regenerate from pristine image on changes. Never burn into the original. |
| Recovery | Preview original and variants. Undo restores original block/media link. No shared attachment deletion, double stamp, orphan output or repeat charges on retry. |

**Media tests.** Wide, portrait, square, transparent PNG, EXIF-rotated JPEG, WebP, tiny photo, mixed-script domain, existing logo, charts and screenshot controls. Test two sites, one reused image in multiple posts, changed domain, repeated generation, denied rights, provider offline, failed write and post-cleanup media rendering.

### P8d. Useful charts

- [ ] Require a clear comparison, trend, distribution, timeline, formula or process. If data is absent, offer a table, structured steps or no graphic. Never invent a benchmark, traffic figure, measurement or product test.
- [ ] Data inputs include units, date, region, source, numeric precision, sample size and assumptions. Check totals, denominator, sorting, missing data, zero values and rounding. Verify garden bed example gives 180 litres. Use honestly labelled examples.
- [ ] Show preview, plain-language takeaway, meaningful label, contrast and accessible data table. Use semantic HTML or controlled local output. Avoid raw untrusted SVG and site-wide scripts. See [W3C chart guidance](https://www.w3.org/WAI/tutorials/images/complex/).
- [ ] Charts must survive cleanup with data and credits visible. Test JavaScript disabled, mobile, RTL, zoom, no chart-worthy inputs and revised data.

## 13. P9 · Final AdSense readiness and rejection recovery

- [ ] Display policy/access, content contribution, technical coverage, owner strategy and human review separately. Explain exactly which items prevent internal readiness. A checklist never predicts Google's final decision.
- [ ] For owner strategy count eligible published articles only. Test 29, 30, 42 and 43. Test 1,399 and 1,400 substantive words without counting navigation, boilerplate or repeated filler. Language-specific segmentation and manual exception reasons reviewed. A legal page does not become an editorial article.
- [ ] Verify anonymous homepage, representative posts and categories, trust pages, canonical, redirects, rendered links, genuine ownership method, current publisher, physical/virtual seller record, script duplication, consent evidence and crawler access.
- [ ] Staff safeguards, mobile ad spacing, empty pages, search, error pages, forms, downloads, game controls, affiliate clarity, moderated comments and invalid traffic warnings. Never simulate ad clicks. Unknown regional CMP and unverified delivery stay pending where applicable.
- [ ] Track domain history checks, real sources and actual manual review time. External reports remain optional unless selected as owner evidence. Remove unsupported “active”, “passed” or “verified” wording when only an option is set.
- [ ] Export dated, sanitized evidence with counts, coverage, affected URLs, actions, owner sign-off, revision and settings hashes. After cleanup public checks compare against export. On rejection store exact message, identify matching issues, before/after, proposed changes and retest. No invented rejection reason or automatic resubmission.

**Acceptance.** 100% cannot appear with missing mandatory evidence, unchecked tail, unknown required check or critical finding. Rounding does not override missing items. Owner can trace every summary to URLs, measured results or human sign-off. A single broken article reopens the relevant check.

## 14. P10, P11 and future work

### P10 · Reader tools and ongoing publishing

- [ ] Expand existing `UASK_Hybrid_Starters` selectively. Word counter, converter, budget and H5 templates remain optional. Prioritize real task-based tools from discussion §09.
- [ ] Each tool needs units, explanation, worked example, limits, validation, keyboard usability, error handling and a post-cleanup rendering plan. No empty placeholder calculator page.
- [ ] Review topic overlap, orphan posts, source decay, seasonal updates, repeated stock photos, wrong-brand copy and claim expiry. Offer a per-operator calendar. Content Ops consolidation retains snapshot, redirects, rollback and review.

### Pilot · 5–10 sites before expansion

Use different audiences, languages and workflows with genuine content. One person runs each assigned website end-to-end. Every operator should complete at least one full practice cycle. Record actual operator time, recurrences, model failures, unresolved checks, layout differences, mobile issues, cleanup outcomes, publish-after-cleanup results and owner-provided approval/rejection outcomes. Compare at 5–10 → 20 → 50 → 100 only when quality and maintenance capacity permit. Avoid claims based on a small sample.

### P11 · Optional independence

- [ ] Distinguish keeping full tools, lean production plugin, retained MU and genuinely independent theme/alternative components. Measure every dependency before suggesting removal. Never delete unrelated theme, MU, shared table or uploaded asset.
- [ ] Optional private local comparison of design profiles, genuine article overlap, stock reuse and repeated topic coverage. Keep sensitive drafts and access credentials off other machines by default.
- [ ] Optional local lightweight AI experiment on main PC. Check driver, memory, real inference time, quality and failure recovery. All six operators must work when main PC is offline.

### F · Explicitly deferred

- [ ] Flippa handover preview, buyer documentation, domain-specific revenue evidence, access transition and sanitized transfer exports. Never transfer a seller's personal account as part of the package.
- [ ] Windows portfolio dashboard via opt-in CSV/JSON, per-site ownership and history, costs, backups and outcomes. No mandatory central tracking.
- [ ] AdSense read-only integration, optional Site Kit or Search Console automation, more image providers and optional local model profiles. Recheck official terms, quotas, privacy and owner consent at implementation time.

## 15. Release checklist for each phase

### Test environments

| Area | Minimum coverage |
|---|---|
| Platform | Declared minimums in isolated compatibility environment where available, current stable environment, PHP 8.x, mbstring on/off, GD/Imagick variations, tokenizer and zlib availability. State unavailable environments. |
| Installation | New site, existing configured site, upgrade from prior ZIP, default theme and external theme, subdirectory, read-only, Multisite safe refusal. |
| Screens | Desktop plus 390 px mobile. For design/media add 320, 768, 1366/1440, native scripts, RTL, keyboard and zoom. |
| Data and failure | Empty, small, 201+ published records, long article, renamed pages, provider offline, nonce/capability restrictions, duplicate AJAX, retry and interrupted cleanup. |
| Production transition | Full → Stage 1 → Stage 2 → Stage 3, direct supported shortcuts, publish after cleanup, reinstall, rollback. No live site destructive tests. |
| Privacy | No live keys in fixtures. Mask exports and logs, no unauthorized messages, model calls or paid fallback. |

### Commands for the future developer

These are **planned commands**, not an execution log. Run in a protected working copy only after P0. Review the build script first. It rewrites the theme screenshot, install guide and ZIPs. Adapt executable paths to the actual environment.

```powershell
$php = 'C:\xampp\php\php.exe'
$paths = @('src', 'tests', 'build-zips.php')
Get-ChildItem -Path $paths -File -Recurse -Filter '*.php' | ForEach-Object {
    & $php -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "PHP lint failed on $($_.FullName)" }
}
Get-ChildItem -Path @('src','tests') -File -Recurse -Filter '*.js' | ForEach-Object {
    node --check $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "JS check failed on $($_.FullName)" }
}
& $php build-zips.php
if ($LASTEXITCODE -ne 0) { throw 'ZIP build failed' }
& $php -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php
if ($LASTEXITCODE -ne 0) { throw 'Regression tests failed' }
Get-FileHash -Algorithm SHA256 -LiteralPath 'dist\universal-adsense-kit-v2.zip'
Get-FileHash -Algorithm SHA256 -LiteralPath 'src\plugin\universal-adsense-kit\bundled\advantage-press.zip'
```

- [ ] Confirm file inventory includes `build-zips.php`, every PHP under src/tests and every JS. Render active inline scripts in disposable WordPress before syntax checks, including language data and all modified admin pages. Lint the exact generated MU file as well.
- [ ] `tests/smoke-test.php` builds and lints a temporary MU. Update version assumptions and real regression assertions deliberately. Never relax existing safety checks to force a pass.
- [ ] `tests/sprint1-wordpress.php` is explicitly guarded for disposable CLI use. Existing fixture expects local environment, DB `uask230`, prefix `lab_`, external HTTP blocked, assertions, opt-in `UASK_DISPOSABLE_TEST`, fixture wp-load path and empty output directory. Keep guards. Do not point at an operator's website. `tests/sprint1-browser.py` consumes the generated fixtures and built ZIP. Add phase-specific cases alongside these.
- [ ] Test old Sprint 1 six fixes again. Exercise AI redaction and broker failure without live keys. Run relevant detector tests if that service changed. Measure MU after final edits under normal configuration and observe safe fallback on missing dependencies.
- [ ] Verify ZIP CRCs, expected install roots, safe UNIX paths, complete assets and bundled theme integrity. Check source versus packaged PHP/JS/CSS, synchronized version headers and constants, no private files and no old backups packaged. Confirm original backups by SHA-256.
- [ ] Install the final distribution in a fresh disposable site, repeat changed functionality against archive contents and inspect logs for fatal errors, warnings, JS errors and wrong public output.
- [ ] Release report in `dist/UPDATE-REPORT-vX.Y.Z.md` records baseline hash, backup name/hash, root cause, files and symbols, exact measured results, failures, MU bytes, remaining headroom, lifecycle decisions, final hashes and honest untested live items. No fabricated test output.
- [ ] Update roadmap status only with evidence. Keep rollback steps for regular plugin files, prior MU, uploads and matching DB. A ZIP alone is insufficient after database changes. Use private Git commit/tag only in the intended workflow. No external publish without approval.

## 16. Six-person operating procedure

**Every person can follow this whole list on their own PC.** This is the site operator's checklist, separate from the developer release checklist.

1. Confirm correct account, domain, language, audience, intended region and last backup. Use a per-site session and proper individual WordPress permissions.
2. Complete the 6 wizard steps. Confirm real editor identity, three design previews, native category names, legal/contact facts and actual public navigation.
3. Build article map. For each post review brief, sources, real examples, relevant links, images, watermark permission, optional chart, facts and per-post evidence. Publish after editorial approval.
4. Recheck 30–42 article plan, owner word strategy and coverage. Fix weak posts, unresolved markers, broken links, orphan pages, stale data and mobile issues.
5. Verify ownership, public site, contact receipt, relevant consent messages, seller file where appropriate, cache, security evidence and manual items.
6. Export private report and verify full backup. Decide whether future work requires keeping the Writer or Inbox. Choose the least destructive suitable mode. If dependency loss is unresolved, stop at the safe stage.
7. Compare site after cleanup as a logged-out visitor. Check contact, URLs, navigation, mobile layout, SEO, ads verification, newest article and dynamic sitemap. Resolve anything stale before applying manually.
8. Record date and outcome. If rejected follow P9. If publishing continues verify the path for new content and ongoing maintenance. Sale-specific work stays deferred.

## 17. Traceability and restart point

| Discussion sections | Where to execute |
|---|---|
| 01–02 · Targets, A01–A22 | P2, P3, P7, P9, F |
| 03–07 · Accounts, hosting, crawlers, ownership, ads.txt | P1, P2, P9, F |
| 08 · Q01–Q60 | P3 and acceptance checks |
| 09–10 · Profiles, Writer and sources | ML, P4, P7, P8, P10 |
| 11–14 · Similarity, authors, trust, CMP | P4, P5, P6, P9, P11 |
| 15–20 · Ad placement, traffic, domain, UGC, safety and rejection | P2, P5, P9 |
| 21–26 · Providers, optional manager, release history, pilot, extras, Flippa | P0, P7, P8, P10, P11, F |
| 27–29 · Localization, design, fonts | ML, P4, P6 |
| 30–32 · Images, watermark, charts, six operators | P8, P11 and operating procedure |
| 33–35 · Cleanup risks, baseline, latest decisions | P0, P1, ML and release checklist |

### After the 12 planned units · Article Writer models and final tuning

Owner requested this order on 23 December 2026. Keep the original evaluation criteria. P7 covers the existing implementation and safety tests.

- [ ] Per-provider model selection, current free eligibility, permitted fallback allowlist, estimated limits, audit of provider/model actually used and one test generation. No automatic switch to a different data processor without approval. No paid path in zero-cost mode. Catch failure and preserve the chunk.
- [ ] Compare candidates on the same 10 anonymized briefs across languages and article types. Blind human review for facts, clarity, added insight, voice, repetitions, cost, failure rate and latency. Record model ID and test date. No preselected winner.

- [ ] Re-run protected facts, source checks, language consistency, timeouts, recovery and cleanup tests with the selected candidate. Review final adjustments separately before a release.

### Next session

All planned units (`P0`–`P10` + `ML`), optional `P11`, and the `v3.2.1` full audit & fixes are complete locally. Verify `dist/universal-adsense-kit-v3.2.1-backup.zip`, clone `raw/versions/uask-v3.2.1-audit.bundle`, and review [UPDATE-REPORT-v3.2.1.md](dist/UPDATE-REPORT-v3.2.1.md) before starting either the **AI Writer Model Benchmark** (§17) or the **5–10 Live Staging Sites Pilot**. Keep Phase `F` deferred until explicitly requested.

**Phase log template** — Phase ID · scope · starting ZIP hash · backup path/hash · baseline Git state · approved decisions · changed files/symbols · tests and failing cases · MU size · artifacts · remaining live verification · rollback instructions · next phase.
