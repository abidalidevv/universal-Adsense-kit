# Universal AdSense Kit 2.3.3 | Multilingual repair

26 December 2026 · Windows local release · 4 of 12 roadmap units locally tested

## For the site owner

1. Make a private restore point with the database, uploads, theme, plugin and any existing MU file. Test on a copy first. Install `universal-adsense-kit-v2.zip`. It contains the complete AdVantage Press 2.3.3 package.
2. The installer preserves an already installed theme by default. To receive the template fixes on an older AdVantage Press site, compare parent theme edits first and update the parent from `advantage-press.zip` in the handoff folder. The standalone theme ZIP is a byte-identical copy of the bundled theme. Keep child theme changes. Other themes control their own labels and styles.
3. Choose the website language and niche. For Custom enter a specific topic in the target language. Review the preview in Step 4, keep 4 to 6 distinct names and check descriptions. Manual names accept a comma or Arabic comma. Switching back to a language and niche in the same wizard restores that selection. Recheck manual entries after switching languages.
4. Review Step 5 after a change. Existing content, editorial bios, menus, taxonomy and permalinks need human review. This release does not bulk translate published pages or rename existing categories. Keep existing page overwrite off unless intentionally replacing approved copy. Verify the front end signed out, clear caches and run a fresh DeepScan.
5. For Stage 3 retain the existing contact migration and backup requirements. The MU file carries the language helpers and public dictionaries. The built-in contact form must have been replaced before its tools are removed. Use a matched backup to roll back site changes. Restoring a plugin ZIP alone cannot reverse database changes.

## Findings and changes

Plugin paths are relative to `src/plugin/universal-adsense-kit/`.

| Cause | Change | Main code |
|---|---|---|
| Only 21 of 117 non-English named pairs had dedicated topics. The rest fell back to generic categories. | Added 96 sets. Nine languages now have 13 dedicated lists each, totaling 1,230 labels across those lists. Preserved the 13 English baselines. Custom needs an editor-supplied topic combined with localized prompts. | `includes/class-languages.php` · `get_localized_categories_map()`, `category_catalog()`, `clean_label()`, `label_key()` |
| Generic fallback ran before the Custom topic. Browser order, offline descriptions and Autopilot indexes could disagree. English fallback descriptions leaked into other languages. | One ordered server catalog feeds offline generation and Autopilot. The wizard checks returned labels before applying indexes. Browser state is keyed by language, niche and topic. Page staleness includes category choices. New localized defaults use translated niche names. | `includes/class-autopilot.php` · `category_names()`. `includes/class-niche-blueprints.php` · `build_offline_pages()`. `assets/admin.js` · `getCategoryMap()`, `renderCategories()`, `applyPages()`, `getStep5Snapshot()` |
| A matching slug could resolve the wrong category. Previously setup rewrote existing descriptions and silently skipped failed inserts. | Validate the selected catalog, normalize and deduplicate names, match existing terms by name, stop on ambiguity and report insertion failure. A retry can reuse earlier terms. Existing IDs, descriptions, slugs and assignments remain intact. Later setup requests verify server-saved IDs. Writer prioritizes saved WordPress terms in the current site language. | `includes/class-setup-wizard.php` · `parse_wizard_request()`, `save_categories()`, `phase_brand_and_categories()`. `universal-adsense-kit.php` · `wizard_topics()`. `includes/class-article-writer.php` |
| The former expression could change data-lang while leaving a single-quoted language or a conflicting direction. The MU filter was a second implementation. | Match complete attribute names and preserve unrelated values. Replace existing xml:lang when present. The same public methods are included at MU build time. Regional WordPress preferences are used when the base language agrees. English defaults to en-US with en-GB when WordPress is configured for it. The public filter leaves admin attributes alone. | `includes/class-languages.php` · `public_tag()`, `filter_language_attributes()`. `includes/class-cleanup.php` · `build_mu_runtime_code()`. `includes/class-cleanup-files.php` · `mu_plan()` recognizes the prior 2.3.2 MU hash |
| Public labels remained in English. A repeated Urdu heading expanded a 390 px viewport to 662 px through its breadcrumb. Latin-only initials and an invented default author bio were unsuitable. | Expanded navigation, author, sharing, pagination, empty-state and accessibility strings. Localized schema Home, regional metadata and sitemap. Preserved supplied biographies. Removed generated author expertise text when no bio exists. Added Unicode initials, wrapping, local script font choices and code isolation. | `includes/class-adsense-seo.php`, `includes/class-contact-form.php`, theme `inc/template-tags.php` · `ap_text_initials()`, `ap_public_role()`, `ap_local_title()`, theme templates and `style.css` |

No extra runtime file or standalone option was introduced. Category IDs and custom topic use the existing site profile. Stage 1 has 11 manifest entries and Stage 2 has 16. Their paths and purge rules remain unchanged. The topic catalog stays out of MU. Locked admin CSS, existing Google CMP defaults, optional image settings and API key defaults were retained. No AI model or design engine rewrite was performed.

## Verification

The final source was checked against the packaged files in the project directory. The isolated lab used WordPress 7.1.5, MariaDB 10.4.32, PHP 8.3.37, Node v26.13.0 and Chrome 158.0.8127.108. See `raw/ml/verification.txt` or the handoff copy for grouped output. PASS lines describe grouped scenarios.

| Run | Observed result |
|---|---|
| `php build-zips.php` | 402,577-byte plugin ZIP with 33 matching files. Nested 52,243-byte theme ZIP with 19 matching files. CRC passed on all eight dist ZIPs. |
| `php -l` and `node --check` | 49 PHP files in source, tests and build script, plus generated MU. Five JS files and four extracted inline scripts with PHP values substituted passed. Python test sources compiled. |
| `php -d zend.assertions=1 -d assert.exception=1 tests/smoke-test.php` | 117/117 localized pairs, normalized nonempty unique labels per list, 13 English lists and 10 Custom cases. Attribute replacement including quotes, XML, collisions and admin isolation passed. Prior smoke checks passed. |
| `php -n -d zend.assertions=1 -d assert.exception=1 tests/ml-no-mbstring.php` | Arabic and Urdu captions, decimals and intact UTF-8 at the byte window boundary passed without mbstring. |
| `tests/ml-wordpress.php` and `tests/ml-browser.py` | Nine PASS lines. Browser and server exercised 140 catalog combinations. Verified existing assignment, descriptions, stale selection refusal, unsupported language, manual Urdu deduplication and switching. All 10 dictionaries, root attributes and sitemap markup matched across regular and isolated MU after normalizing whitespace between tags. Contact success, error and rate notices tested in the regular plugin. |
| Chrome RTL | Long Urdu heading, nested LTR URL, code, Open Graph language, keyboard focus and return, search and 404 passed at 390 px with the regular plugin and again with standalone MU. Corrected viewport was 390 px. English admin wizard tested at 1440 px. |
| Other suites | 20 cleanup and recovery PASS lines, 10 audit and hosting PASS lines including the 201-item case, 19 Sprint 1 WordPress and browser PASS lines including rewrite protection, resume, save and merge rollback. |
| Generated runtime | `MU_RUNTIME_BYTES=84245`. Limit 102,400 bytes. Remaining 18,155. Both independently generated files matched by SHA-256. |

### Language samples

Public labels sampled from the installed source. These examples show the gardening and automotive terms, contact button, missing-page title and menu control.

| Language | Gardening | Automotive | Send | 404 | Close |
|---|---|---|---|---|---|
| es | Huertos en balcones | Motores | Enviar Mensaje | Página no encontrada | Cerrar menú |
| fr | Jardinage au balcon | Moteurs | Envoyer le Message | Page introuvable | Fermer le menu |
| it | Orto sul balcone | Motori | Invia Messaggio | Pagina non trovata | Chiudi menu |
| de | Balkongarten | Motoren | Nachricht senden | Seite nicht gefunden | Menü schließen |
| pt | Horta na varanda | Motores | Enviar Mensagem | Página não encontrada | Fechar menu |
| tr | Balkon bahçeciliği | Motorlar | Mesaj Gönder | Sayfa Bulunamadı | Menüyü kapat |
| id | Kebun balkon | Mesin | Kirim Pesan | Halaman Tidak Ditemukan | Tutup menu |
| ar | زراعة الشرفات | المحركات | إرسال الرسالة | الصفحة غير موجودة | إغلاق القائمة |
| ur | بالکونی میں باغبانی | انجن | پیغام بھیجیں | صفحہ دستیاب نہیں | مینو بند کریں |

### Release checksums

| File | SHA-256 |
|---|---|
| `dist/universal-adsense-kit-v2.zip` | `540a81fc5a362daa23c4545e1bf7456fa4bb1793f01c24400e853a6f1107054c` |
| `dist/universal-adsense-kit-v2.3.2-backup.zip` | `3e774da42480226b0c0e7e8785fb6e15aaa0068070596730df50d9fbb73b7f80` |
| `dist/universal-adsense-kit-v2.3.3-backup.zip` | `540a81fc5a362daa23c4545e1bf7456fa4bb1793f01c24400e853a6f1107054c` |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` | `c2ab14675a5690dc69ed40ddea737d510ffa9aac2cbb5898af0cc607f2cd5654` |
| `Generated uask-runtime.php` | `fddb62a5d45440246617edf7a25c34bc874464d707401f0b24c180132edd2174` |
| `Locked admin.css` | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| `raw/ml/verification.txt` | `2115564a4b55ec8e65bc8790adb46fe82c7de422f542467e02ad4ffd37ec070b` |

### Changed files in source, tests and build output

- `build-zips.php`
- `dist/universal-adsense-kit-v2.zip`
- `src/plugin/universal-adsense-kit/assets/admin.js`
- `src/plugin/universal-adsense-kit/bundled/advantage-press.zip`
- `src/plugin/universal-adsense-kit/includes/class-adsense-seo.php`
- `src/plugin/universal-adsense-kit/includes/class-article-writer.php`
- `src/plugin/universal-adsense-kit/includes/class-autopilot.php`
- `src/plugin/universal-adsense-kit/includes/class-cleanup-files.php`
- `src/plugin/universal-adsense-kit/includes/class-cleanup.php`
- `src/plugin/universal-adsense-kit/includes/class-contact-form.php`
- `src/plugin/universal-adsense-kit/includes/class-languages.php`
- `src/plugin/universal-adsense-kit/includes/class-niche-blueprints.php`
- `src/plugin/universal-adsense-kit/includes/class-setup-wizard.php`
- `src/plugin/universal-adsense-kit/universal-adsense-kit.php`
- `src/theme/advantage-press/404.php`
- `src/theme/advantage-press/archive.php`
- `src/theme/advantage-press/footer.php`
- `src/theme/advantage-press/functions.php`
- `src/theme/advantage-press/header.php`
- `src/theme/advantage-press/inc/template-tags.php`
- `src/theme/advantage-press/index.php`
- `src/theme/advantage-press/search.php`
- `src/theme/advantage-press/sidebar.php`
- `src/theme/advantage-press/single.php`
- `src/theme/advantage-press/style.css`
- `tests/ml-browser.py`
- `tests/ml-no-mbstring.php`
- `tests/ml-wordpress.php`
- `tests/phase1-wordpress.php`
- `tests/smoke-test.php`
- `tests/sprint1-wordpress.php`

## Limits and restart

- Native editorial sign-off is pending across all nine translations. The automated coverage count and language samples do not certify language quality. Descriptions use reusable templates or supplied editor/AI text. Custom suggestions need editorial judgment. Hindi is outside the setup list.
- The English regional test injected the WordPress option because the offline lab lacks a UK language pack. No external font was loaded. Actual glyph availability depends on the device. The visual and keyboard exercise used Urdu in desktop Chrome mobile emulation. Arabic and other languages did not receive separate device-level visual review.
- Existing website content, alternate themes, menu labels, browser-native validation, third-party forms and WordPress core messages may need additional translation. Test a staging upgrade with the site's own database. No live site, DNS provider, mailbox, Google consent publication, AI API, actual multisite, other PHP versions or native mobile hardware was exercised. The lab used disposable local filesystem shims, blocked mail and external HTTP. WordPress.org background checks produced offline warnings.
- Local source tag `ml-verified` follows `phase2-verified` at `c677b50f39ee19fce3127b44b950960bf39413c6`. Keep `raw/versions/uask-v2.3.3-ml.bundle` and the ZIPs together. Generated ZIPs are separate from Git. No external push. Next roadmap unit is P3, the Original Contribution Checker.
