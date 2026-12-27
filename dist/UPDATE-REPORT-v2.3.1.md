# Universal AdSense Kit v2.3.1 · Phase 1

23 December 2026 · Local single-site WordPress checks · Cleanup, recovery and public site continuity

**Which stage should I use?** Keep the full kit if you plan to run setup again. Choose Stage 1 for ongoing writing and auditing. Choose Stage 2 to retire the tools and keep the built-in contact form, Inbox, IndexNow and regular site settings. Stage 3 removes the regular plugin and leaves a must-use plugin at `WPMU_PLUGIN_DIR/uask-runtime.php`. It requires a public Privacy Policy and a site that no longer needs the built-in form. The ordinary Plugins → Delete action skips this handoff.

## Before running cleanup

1. Restore-test a private backup of the database, site files, config, media and custom plugin or MU directories. A distribution ZIP restores code only. Keep a copy of any existing MU. Choose a quiet maintenance window and confirm file manager access.
2. Before Stage 2, download Review, Portable settings and the separate private Inbox export in Kit Settings. Confirm the inbox count and store the messages securely. Finish jobs and review unconfirmed drafts. Only selected settings are in a configuration snapshot.
3. Review and publish the policy yourself. Check it while signed out. If you choose Stage 3, replace every built-in contact form and independently test real delivery. Check hardcoded templates and integrations manually. No automatic mail link or silent policy publication.
4. Save the Stage 3 JSON receipt and clear caches. Recheck an article, metadata, privacy, contact delivery, sitemap, redirects, advertising controls and configured root seller records. Stage 3 retains messages without the Inbox screen. A compatible regular plugin reinstall restored access in the test.

## What changed and why

| ID | Prior failure mode | Control and observed outcome |
|---|---|---|
| C01 | Ordinary removal bypassed runtime preparation. | Added a warning in the active plugin row. Chrome verified the warning and the separate stage controls. |
| C02 | A specific page slug could miss embeds or downgrade a working form. | Discover saved uses. Block Stage 3 on built-in forms and unresolved Contact Form 7 references. Checked a renamed page, a widget, metadata, a reusable block and missing CF7. |
| C03 | The drop-table option could erase the Inbox. | Cleanup cannot drop it. A legacy deletion request was refused. Private export omitted the IP hash. A message survived removal and reinstallation. |
| C04 | Converting the HTML sitemap to static text broke future updates. | Keep the shortcode and latest 50 articles dynamic. Checked publication, edit, unpublish, category rename and exclusion of password-protected entries. |
| C05 | A failed move or later database write could leave a mixed installation. | Persist a journal and file hashes, stage changes and compare inventory before committing. Tested interrupted moves, stale recovery ID, a concurrent edit and failed journal commit after moving the folder. |
| C06 | Local AI credentials could outlive their tools. | Explicit Stage 2/3 consent, cleanup of retired tool options and protection for settings saved after reinstall. External constants, provider accounts, backups and browser sessions remain separate. |
| C07 | Work in progress could lose scan or writer recovery state. | Leases, pending-work checks and review exports. Competing work and unconfirmed draft saves held the operation. Draft content survived the tested purge. |
| C08 | A limited settings snapshot could be mistaken for a restore point. | Require backup acknowledgement, keep a previous snapshot and mark portable exports partial. An unconfirmed request was refused. The checkbox does not create a backup. |
| C09 | A file write did not prove the public seller record was correct. | If configured, check the origin root before and during handoff. Require matching seller data without rewriting other sellers. Stale physical, valid physical and virtual responses exercised. |
| C10 | A cached 200 could hide a broken MU. | Validate dependencies, syntax, size and ownership. Temporarily deactivate the regular plugin and demand a fresh page-specific proof. Tested cached response, invalid runtime, unknown owner, previous runtime and independent cold boot. |

## Implementation map

The source root for plugin paths below is `src/plugin/universal-adsense-kit/`.

- `includes/class-cleanup.php` — `UASK_Cleanup::handle_cleanup_action()`, `run_cleanup()`, `idle()`, `protect_writes()`, `record()`, `compensate()` and `finish()` coordinate the handoff. `prepare_pages_before_full_uninstall()` and `build_mu_runtime_code()` preserve the dynamic sitemap. `warn_deactivation()`, `render_cleanup_card()`, `export_review()`, `build_config_snapshot()`, `portable_snapshot()` and `apply_config_snapshot()` handle operator controls.
- New `includes/class-cleanup-files.php` — `UASK_Cleanup_Files::manifest()`, `plan()`, `stage()`, `rollback()`, `finish()`, `mu_plan()`, `install_mu()` and `restore_mu()` verify the file moves, stop on unlisted files or uncertain MU ownership and avoid replacing concurrent changes.
- New `includes/class-cleanup-review.php` — `UASK_Cleanup_Review::inventory()`, `inbox_export()`, `evidence()`, `check_dependencies()`, `ads()` and `verify_public()` collect evidence and check dependencies. A blocked loopback or HTML optimizer that strips the fresh proof may prevent Stage 3.
- `stage1_paths()` retains 11 targets. `stage2_paths()` retains another 14. Both helpers survive those stages. Stage 3 includes the two helpers in its package manifest and excludes them from generated MU code. `purge_cleanup_state()` clears retired tool data, writer session markers and the scan schedule after commit. Stage 3 also clears the 404 and IndexNow logs.
- `uask_operation_lease` coordinates authenticated kit writes with cleanup. `uask_cleanup_journal`, `uask_pre_cleanup_snapshot`, `uask_previous_cleanup_snapshot` and the Stage 3 `uask_owned_mu_hash` serve recovery or ownership checks. Site content, ad settings, standalone SEO and Inbox records stay in the database.
- `includes/class-languages.php` — `filter_language_attributes()` avoids changing the dashboard direction. The previous public RTL setting could obstruct dashboard buttons. `includes/class-adsense-seo.php` — `render_html_sitemap()` excludes protected content. `universal-adsense-kit.php` — header, `UASK_VERSION` and scoped Stage 2 styling in `enqueue_admin_assets()`. The locked Setup Wizard and Inbox stylesheet is unchanged.
- `build-zips.php`, `src/theme/advantage-press/functions.php` and `style.css` align the packaged version. Rebuilt `bundled/advantage-press.zip` and `dist/universal-adsense-kit-v2.zip`. Previously installed themes have their own version.
- `tests/phase1-wordpress.php`, `tests/smoke-test.php`, `tests/sprint1-wordpress.php` exercise handoff, failure cases and prior safeguards. Use disposable WordPress folders and databases only. The Phase 1 driver moves and removes plugin files in its test site.

## Recovery if cleanup stops

For an interrupted Stage 1 or 2, preserve the files and inspect Kit Settings. Use the recovery action for that operation. Before commit it attempts restoration. After commit it can finish outstanding cleanup. Compare conflicting edited files against the backup first. Leave the pending folder and journal in place while investigating.

If Stage 3 leaves the dashboard unavailable, use the host file manager outside WordPress. Pause traffic and save the current state. Identify this operation's regular directory, staged folder and MU. The old owned MU, when replaced, is retained in a separate `uask-recovery-<id>/uask-runtime.php` subdirectory under the MU folder. Restore the matching pre-run database, files and MU together. Preserve unrelated MU plugins. After commit, automatic rollback cannot be assumed. Preserve any newer content separately. After an intact reinstall, resolve leftover staging files before closing the old operation. Clear caches and repeat public checks.

## Verification

Phase 0 tag `phase0-verified` matched all 168 tracked files against the starting project. Rechecked all 100 entries of its evidence manifest, including 94 captures. The five starting ZIPs passed CRC. The v2.3.0 installer matched its frozen backup. The original primary Git index and history were left alone.

Before editing, a line-by-line automated review scanned 46 source text files (27,274 lines), within 61 total text files (30,508 lines including test and supporting files). It indexed hooks, writes, file operations and dependencies. Manual review focused on cleanup, related call paths and failure handling. This was not a manual review of each source line. See `raw/phase1/source-inventory.json` and `raw/phase1/verification.txt`.

| Local verification | Observed result |
|---|---|
| `php build-zips.php` | 379,277 bytes. 31 installed package files and 19 theme files match source byte for byte. All six distribution ZIPs passed CRC. |
| `php -l` on source, tests, builder and generated runtime | 44 project PHP files passed plus the MU file separately on PHP 8.3.37. |
| `node --check` | 5 JavaScript files passed on Node 26.13.0. No JS changes. |
| `php -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php` | Passed. Network-mode refusal tested with a stub. 42 variant runs, 10 languages and the defaults and lock assertions passed. |
| `UASK_Cleanup::build_mu_runtime_code()` | `MU_RUNTIME_BYTES=77555`, up 1,943 from 75,612. 24,845 bytes remain below 102,400. |
| WordPress 7.1.5 and MariaDB 10.4.32 | 20 direct-run, 7 browser-assisted staged-run and 9 CLI staged-run PASS lines. Some checks repeat across paths. |
| Chrome 158 | Settings, Audit, Stage 1 and Stage 2 panels were within the viewport at 1440 px and 390 px. All three exports downloaded and parsed. The Stage 3 receipt was tested via the authenticated PHP handler in the CLI fixture. |
| Earlier sprint regression | 19 PASS lines covering controlled rewrite responses, Unicode facts, 18,249 characters in four prompts, one draft across retries, merge recovery, four languages and browser resume. |

Authenticated handoff verified a successful receipt, matching inventory hashes and MU digest, with the private fixture values excluded. Fresh anonymous requests checked Urdu RTL, OG, JSON-LD, llms.txt, 301, disabled ad loader and sitemap. Checked a known v2.3.0 runtime and a separate v2.2.0 conflict. Verified a single head hook after regular reinstall.

**Reproduction notes.** The WordPress driver uses one CLI process per scenario and a separate HTTP server on loopback. It requires the explicit local safety checks at the start of `tests/phase1-wordpress.php`. The direct sequence ran `seed → guards → more → recovery → resume → forms → faults`, then the known v2.3.0 MU, `three → mu → public → protected`, a regular reinstall, `reinstalled → installed_again` and the v2.2.0 `legacy` check. On another clean site the sequence was `seed → one → two → lean → forms → receipt → mu → public → protected` followed by a reinstall and `reinstalled`. The browser path clicked the first two stages in the dashboard. The local runner, WordPress core and disposable DB are outside the installable ZIP.

**Test harness corrections.** The single-site bootstrap sets `MULTISITE` to false before the driver can switch it, so the network refusal is now a smoke stub. The first receipt assertion ran after WordPress had flushed the output. The final test reads it at shutdown priority zero. Both corrected checks passed.

## SHA-256

| Artifact | Digest |
|---|---|
| `universal-adsense-kit-v2.zip` | `f3577a36a34923955fbe367e486560f1c2ecdad9bad6b3ea6c1f2881de74321e` |
| `universal-adsense-kit-v2.3.1-backup.zip` | `f3577a36a34923955fbe367e486560f1c2ecdad9bad6b3ea6c1f2881de74321e` |
| `universal-adsense-kit-v2.3.0-backup.zip` | `f8e9dcab0a328729085de5ba6fb0b136308d8769e1af71c823ce9b957443af7e` |
| `advantage-press.zip` | `1722ff3f3b4111153203bbe882d2a207c17ca27a288a8859647987d28f3cf1ca` |
| `uask-runtime.php` | `86f33b2801686565634c0bb4a1fa99f72aa446cf936b01d6f96ae9ce58eb27b8` |
| `admin.css` | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| `uask-v2.3.0-phase0.bundle` | `d4dc9789df4e30f0e50c614ecc7bdf82e4c266ef332e1ff99392cc9da04db8f4` |
| `verification.txt` | `7e8af07d8ece02bc975e83a084394d7b5e050385f7fb3241cb0db7379c8e20ee` |
| `source-inventory.json` | `716b097326e6bee2bcfcbb229930130d656f328b0e9c3149a2dc9f394dafbd52` |

The offline source checkpoint is `raw/versions/uask-v2.3.1-phase1.bundle` at tag `phase1-verified`. Keep the packaged ZIP alongside it. The separate SHA256SUMS.txt in the delivery folder also covers the bundle.

## Limits and remaining work

- No customer deployment or live AdSense submission. No paid or real provider calls, ad account verification, SMTP delivery, actual CF7 delivery or live CMP verification. Passing these tests does not predict approval.
- Windows single-site lab with test-only file access probes for readability and writability. WP.org update checks logged four warnings in the offline browser run. The local PHP and WordPress tests do not establish compatibility with PHP 7.4 or WordPress 6.0.
- No production Hostinger, actual network Multisite, live CDN, subdirectory deployment, full disk, OS-level short-write or power-loss trial. The handler checks public policy and configured seller data. Wider front-end assertions were separate lab tests. Recheck your own public site after handoff.
- Phase 0 restore evidence was verified against the original checkpoint. No new full customer-site restore was performed in Phase 1.
- Phase 0 mobile Inbox overflow and the single-page theme pagination notice remain separate work. P2, full multilingual changes, Design Engine and new Writer models are outside this release.
