# Universal AdSense Kit · Phase 0 verification

**23 December 2026 · Abid Kit · Plugin v2.3.0 · Local Windows tests**

**Phase 0 complete.** Backup se test site wapas chali aur upgrade par purana data match hua. Teen issues neeche darj hain. Live site, approval aur destructive cleanup ka sign-off abhi baqi hai. Plugin, installed customer sites, theme, release ZIPs aur locked CSS mein koi edit nahi hua.

[Roadmap](../roadmap.md) · [Private screenshot gallery](../raw/phase0/index.html) · [Settings fixture](../raw/phase0/settings-fixture.json) · [Restore comparison](../raw/phase0/restore-proof.json) · [Regression output](../raw/phase0/results.txt) · [Checks and exceptions](../raw/phase0/checks.json)

## Findings to carry forward

| Priority | Observed result | Cause and next test |
|---|---|---|
| Before cleanup or application | **Privacy Policy stayed in draft** despite successful wizard launch. Seven trust pages published. The existing WordPress privacy page stayed draft on fresh install and restore. Anonymous requests by page ID returned **404** on the v2.2.1 fixture and again after upgrading to v2.3.0. | In `includes/class-setup-wizard.php`, `UASK_Setup_Wizard::phase_pages_menus_and_seo()` keeps an existing page and its status when overwrite is off. This protects owner edits. P1 should distinguish launch completion from readiness, list the draft, offer review and check the anonymous URL again. Keep the protection. P2 should retest the existing trust-page audit with draft, private, translated and published pages. |
| Mobile usability | **Contact Inbox used 497 px at a 390 px viewport** with a message present. The rightmost columns require horizontal movement. The same result occurred on the restored copy and after upgrade. | The populated `table.widefat.striped` extended to 497 px. Preserve the locked Inbox CSS. Recheck using long and RTL content and agree on an allowed UI change before editing the locked surface. |
| Theme compatibility | **PHP 8.3 deprecation** on the one-page home feed. Public pages still rendered. | The diagnostic stack reached `src/theme/advantage-press/index.php` line 101. `paginate_links()` returned no links and `wp_kses_post()` received null. Test an empty result guard with zero, one and multiple archive pages in a separate theme patch. |

**Upgrade detail.** Replacing the active plugin changed its version to 2.3.0. The installed AdVantage Press theme stayed at 2.2.1 with identical files. A new launch on a blank installation installed theme 2.3.0. The bundled theme version alone cannot establish which theme is live. Record both versions during P1 and preserve customized themes.

## What was exercised

All sites used a private loopback database, synthetic WordPress accounts, a local mail interceptor and offline provider handling. The six-step test used Seedling Lab, gardening, English, five selected categories, offline page copy, default design, built-in contact form, no optional companions and no starter post. No real ads, ad clicks, publisher ID, keys or customer records were used.

| Flow | Evidence and result |
|---|---|
| Fresh v2.3.0 | Extracted the verified package and activated it with WordPress. All four launch requests succeeded. The bundled theme installed through the wizard. All 19 installed theme files matched source. |
| Upgrade v2.2.1 → v2.3.0 | Activated the prior ZIP and launched a synthetic site. Added a published article, draft, two metadata markers, PNG attachment and inbox message. Replaced the plugin files from the verified release. Only the plugin version changed in the selected state comparison. Installed theme file hashes also matched. The upgrade did not rerun the launch. |
| Public and admin | Checked the anonymous home, published post and contact page at both widths. The draft title was absent from these screens. A real form submission in each seeded site created one inbox record and intercepted one outgoing message locally. The restored and upgraded inbox retained the record. |
| Settings | Forced Google CMP values `cookie_notice=0` and `use_google_cmp=1`, `show_hero=0`, `auto_webp_upload=0`, `auto_image_alt=0`. Two menu locations, five categories, retained draft status, attachment and metadata markers checked. |
| Restore | Exported the fresh database and non-plugin fixture files. Built a second WordPress root from the same clean core copy and the versioned v2.3.0 backup. Imported the fixture into a separate database. Compared all files and a repeat DB export before boot. Checked selected state again after boot, logged into admin and visited the public pages. |

### Desktop and mobile evidence

Chrome used **1440 × 960** and **390 × 844** CSS pixel viewports. Both the fresh and upgraded installations showed all six wizard panels and all nine admin areas. The wizard counts as one area.

| Evidence set | Count | Coverage |
|---|---:|---|
| Fresh | 36 | Both widths, launch result, public screens and populated inbox |
| v2.2.1 before upgrade | 14 | Desktop wizard, launch, desktop inbox and both public widths |
| v2.3.0 after upgrade | 35 | Both widths for wizard, other admin areas and public pages, plus populated inbox |
| Restored | 9 | Inbox, home, article and contact at both widths, plus the populated inbox check |
| Total | **94** | PNGs decoded and linked in the local gallery |

Wizard steps recorded were Site Brief, Brand Logo, Design, Topics, Pages & AI and Launch. Other areas were Readiness Audit, Contact Inbox, settings, AI & Detector APIs, Article Writer, AI Scanner, Content Ops and DeepScan. Each capture records the visible viewport. Opening a panel does not exercise every feature. The [view inventory](../raw/phase0/views.json) records the observed widths and PNG hashes. No uncaught page exceptions were recorded. The two local HTTP errors in the completed capture runs came from the deliberate privacy-page probes. External requests were blocked.

## Restore and integrity evidence

| Item | Result |
|---|---|
| Fresh and restored file inventory | **3,391 files** each including four upload files. SHA-256 of the sorted relative-path and file-hash map was `76db64ec154f184dcbea38772b59413aa786abf8566809e8e9538c98ce36bdf6` on both sides. |
| Logical DB dump | **80,057 bytes** before and after import. Both hashes were `2fbaec64dd208fec211f4f8484e75a0b6633a4f82f3689fd8b6d09bd12cb1e5c`. Compared ordered exports before any new login or transient writes. |
| Fixture files archive used in the lab | `cd94de846e5e08e9807132f4953d8f96958339b644fd9bb307999725db0a28f0` |
| Screenshot and evidence manifest | [manifest.sha256](../raw/phase0/manifest.sha256) · `1c693fba687e59a4bfa8691547553c80b48fc261ae7cccd146d448d79f942868` |

The shared project evidence contains a sanitized settings comparison. The disposable database, account hashes, configuration, login details, salts, raw HTTP logs and test mail bodies are excluded. A real website needs its own matching database, files and uploads backup.

### Preserved distribution files

All five outer archives passed CRC checks. Both v2.3.0 ZIPs are 365,575 bytes and byte-identical. The release contains 29 plugin files including the nested archive. That archive also passed integrity checks and contains 19 theme files. Each packaged file matched the working source.

| File | SHA-256 |
|---|---|
| `dist/universal-adsense-kit-v2.zip` and `dist/universal-adsense-kit-v2.3.0-backup.zip` | `f8e9dcab0a328729085de5ba6fb0b136308d8769e1af71c823ce9b957443af7e` |
| `dist/universal-adsense-kit-v2.2.1-backup.zip` | `00a71b1c82cbcd1ccf9f72ddcec1789f9a1ae8eae4308c648360e7b0a4f1cfd9` |
| `dist/universal-adsense-kit-v2.2.0-backup-2026-12-20.zip` | `8acb09201f7e67964470a63e7f54680276e53d0921af87c87e2d352653a8810e` |
| `dist/universal-adsense-kit-v2-BACKUP.zip` | `73a4dc620b0e513c1c170aad4afad8a23ae4f62be960063f1380d7db41116c65` |
| `bundled/advantage-press.zip` | `caee98d7612d7b33199f8da437b5deb979069b2c36d932b905acf3a8c6407bb6` |
| `src/plugin/universal-adsense-kit/assets/admin.css` | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |

## Runtime and regression tests

Windows, local WordPress 7.1.5, MariaDB 10.4.32, PHP 8.3.37, Node v26.13.0 and Chrome 158.0.8127.108. PHP had mbstring, GD, ZIP, tokenizer and zlib. Imagick was unavailable. CLI PHP was invoked by absolute path. Smoke and browser fixtures used the recovered source with verified local copies of the ignored ZIPs.

| Check | Observed result |
|---|---|
| `php -l` | **41 of 41** project files passed including 38 in src, two tests and build-zips.php. Generated MU also passed separately. |
| `node --check` | **5 of 5** JavaScript files passed. No inline scripts changed. |
| `php -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php` | Passed 42 niche and variant combinations, 10 languages, 6 styles × 24 icons, 6 skins, domain splitting, theme hygiene, MU stub, safeguards and ZIP checks. |
| `tests/sprint1-wordpress.php` | Rejected changed numbers and dropped links. Rejected trivial facts and accepted multilingual examples. Reassembled 18,249 characters from four prompts. Covered incomplete checks, nonce and lease refusal, repeated save, metadata retry, publish guard, two rollback paths, partial recovery and normal merge. |
| `tests/sprint1-browser.py` | Four voices for each of Urdu, Arabic, Hindi and English. Checked retained rewrite text, warnings, partial review resume, saved token and ID, new session and placeholder protection. Zero page errors. |
| Cleanup inventory | `stage1_paths()` returned **11** entries and `stage2_paths()` **14**. Every file or directory existed in source and fresh install. The release test exercised `purge_cleanup_state(false)` only on its disposable DB. |
| `UASK_Cleanup::build_mu_runtime_code()` | **MU_RUNTIME_BYTES=75612** in smoke and WordPress. **26,788 bytes free** under 102,400. Generated PHP SHA-256 `427bf39957f42c558a184f39fe9eb2575310fa6cbb295573de3014f2f66f6099`. |

**Test limitations.** Local integration used a minimal front controller and PHP filesystem probes in the disposable configuration because Windows permission predicates were unreliable. The probes exercised actual file access. The private lab disabled WP-Cron and external HTTP. WordPress update checks logged 12 offline warnings across the completed runs. The home-feed issue produced eight deprecation entries. The first upgrade harness read the wrong local mail-count file. The corrected run used a new database. Neither workaround changed package files.

Live hosting, real SMTP delivery, update downloads, provider calls, CMP display, ad serving, real devices, performance under load, minimum PHP versions, Imagick, Multisite, subdirectories, other themes, cron execution and destructive Stage 1 → 2 → 3 transitions remain unverified here. No AdSense decision is inferred.

## Local history and rollback

The original project HEAD stayed at `426cc52`. The initial working tree already had 31 modified files with 2,057 additions and 953 deletions, plus six untracked files. The original offline bundle restored 66 files at `2116576c37e5ea5064d247c274c282b06341ceef` and matched the starting project. Its SHA-256 is `da40242072e2e211c1eb147ba0490c3c4d3c1a18f0e26e98158e1547a7e4f62d`.

Phase 0 adds this report and the private evidence directory and updates the roadmap and discussion record. Use the separate local `phase0-verified` tag to recover source and evidence. The install ZIP stays separate. No remote push, package build, release bump, plugin change or theme change was performed.

1. From the project root, compare the installer backup hash above. Verify the local Git bundle. Choose a new empty destination for recovery.
2. Clone the bundle with line-ending conversion disabled. Check the tag and run Git integrity checks. Restore ignored ZIPs only from the matching verified archive.
3. For site recovery, take the matching private site backup. Restore the database, uploads, themes, MU plugins and configuration into isolated staging first. Preserve any newer records separately. Compare file and database hashes before boot.
4. Check the active plugin and theme versions separately. Verify menus, categories, publish statuses, private drafts, public URLs, form storage and configuration before a production change. If any check fails, retain the earlier verified copy.

```powershell
Get-FileHash -Algorithm SHA256 .\dist\universal-adsense-kit-v2.3.0-backup.zip
git bundle verify .\raw\versions\uask-v2.3.0-phase0.bundle
git -c core.autocrlf=false clone .\raw\versions\uask-v2.3.0-phase0.bundle .\raw\versions\restore-phase0
git -C .\raw\versions\restore-phase0 fsck --full
git -C .\raw\versions\restore-phase0 rev-parse phase0-verified
```

**Next phase** is P1 for cleanup safety and recovery. Article Writer model selection, comparisons and final tuning remain after the 12 planned units.
