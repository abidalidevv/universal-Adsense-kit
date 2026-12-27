# Universal AdSense Kit 3.2.0 · Optional Independence & Local Portfolio Comparison

**Phase 11 · 27 December 2026 · Tested on isolated WordPress 7.1.5**
Local handoff for Abid Kit. **All `12 / 12` planned units + optional `P11` are complete locally!**

## What changed in P11

| Area / File | Change |
|---|---|
| New `src/plugin/universal-adsense-kit/includes/class-independence-tools.php` | Adds Stage-2-isolated, strictly read-only `UASK_Independence_Tools`:<br>• `measure_dependencies()` — classifies the installation cleanly across `full-tools`, `stage1-lean`, `lean-production`, `mu-runtime`, and `independent-theme`, flagging Contact Inbox rows, AdSense verification/ads.txt dependency, and CF7 shortcode status before cleanup. **Never deletes or suggests deleting unrelated themes, MU files, shared tables, or uploads.**<br>• `build_site_signature()` — builds a strictly sanitized, credential-free local JSON signature (`site_id`, `design_signature`, `topic_tokens`, `media_hashes`) containing **zero API keys, emails, passwords, drafts, or private notes**.<br>• `compare_local_signatures()` — offline comparison detecting identical `design_signature` clones, cross-domain topic overlap (Jaccard `>= 0.5`), and shared stock `media_hashes`. All 6 operators remain fully independent offline. |
| `universal-adsense-kit.php`, `includes/class-cleanup.php`, `includes/class-cleanup-files.php`, `build-zips.php`, theme version headers | Synchronized version `3.2.0`. Added `includes/class-independence-tools.php` to `$uask_optional_modules` and `stage2_paths()` (**`26` entries**; `stage1_paths()` stays **`11`**). Added v3.1.0 MU SHA-256 (`19d56647...`) to `mu_plan()`. |
| `tests/smoke-test.php` & `tests/phase11-wordpress.php` | Added P11 smoke assertions and isolated WP 7.1.5 integration tests (`P11-01`..`P11-03`). |

## Verified test results

Environment: Windows, PHP 8.3.37 CLI, Node v26.13.0, WordPress 7.1.5, MariaDB 10.4.32 (isolated loopback instance, cleanly shut down after test).

| Check | Result |
|---|---|
| `php build-zips.php` | Installer `486,147` bytes (`43` files, `46` entries, `0` mismatches, CRC OK). Bundled theme `58,701` bytes (`19` files, `22` entries, `0` mismatches, CRC OK). |
| `php -l` (`src/`, `tests/`, `build-zips.php`, generated MU) | **67 files + MU runtime: 0 failures** |
| `node --check` (all JS files in `src/`) | **5 files: 0 failures** |
| `tests/ml-no-mbstring.php` (`php -n`) | **PASS** |
| `tests/smoke-test.php` (`zend.assertions=1`) | **PASS** — `PASS P11 independence modes, sanitized local comparator (design/topic/stock clones) & Stage 2 manifest` (stress benchmarks: `29.5ms` / `0.7ms` / `12 MB` peak) |
| Isolated WordPress 7.1.5 `tests/phase11-wordpress.php` | **ALL PHASE 11 WORDPRESS TESTS PASSED** — `P11-01` dependency classification (`mode=full-tools`); `P11-02` sanitized offline multi-site signature comparison; `P11-03` `STAGE1=11`, `STAGE2=26`, `MU_RUNTIME_BYTES=84245` & locked `admin.css`. Debug log: **clean (not created)**. |
| `UASK_Cleanup::build_mu_runtime_code()` | **`MU_RUNTIME_BYTES=84245`** — `18,155` bytes below `102,400` hard cap and `5,754` bytes below strict `< 90,000` smoke threshold (unchanged from v2.4.0–v3.1.0!). |
| Locked `assets/admin.css` SHA-256 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` (exact match!) |

## SHA-256 checksums

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` & `v3.2.0-backup.zip` | 486,147 | `8bb32a3f27277ea09315de238a0833d7c03a330f0659f0bbfad25330ac609828` |
| `bundled/advantage-press.zip` | 58,701 | `ebc1e57d6089e4779181050153ae6c67b23a2d8ce17aafa803a6f9695a28a06d` |
| Generated `uask-runtime.php` | 84,245 | `4be65ced1035506892444f66d5b775e95f837c6dc8fb6be8c0686ac2f9d45fa8` |
| Locked `assets/admin.css` | 42,747 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| Prior `v3.1.0` backup | 483,074 | `697f6b27305eaf1224df46bd40e39bf05387687ac59d1449ebec3e0251374cb0` |

## Honest note on remaining work

- **Complete locally:** `P0`, `P1`, `P2`, `ML`, `P3`, `P4`, `P5`, `P6`, `P7`, `P8`, `P9`, `P10`, **and optional `P11`**.
- **Only remaining items:**
  1. **AI Writer Model Benchmark & Tuning** (10-brief blind evaluation per roadmap §17)
  2. **5–10 Live Staging Sites Pilot** (real hosting, SMTP, Google CMP, Playwright mobile captures, PHP 7.4 / WP 6.0)
  3. **`F` (Explicitly Deferred Backlog):** Flippa handover exports, Windows portfolio app, read-only AdSense API integration — separate decision.
- **Note:** `dist/roadmap2.md` is an older archived snapshot (`v2.3.2`); the canonical updated roadmap is `roadmap.md`.
- **Rollback:** restore matching site files + DB + `dist/universal-adsense-kit-v3.1.0-backup.zip` (all historical backups preserved).
