# Universal AdSense Kit 2.8.0 · Writer & Rewriter Safeguards, Sources & Recovery

**Phase 7 · 27 December 2026 · Tested on isolated WordPress 7.1.5**
Local handoff for Abid Kit. **Stopped cleanly after P7.** Current AI models are intentionally preserved per owner instruction until after all 12 units complete. Phase 8 (Media, Watermark, Charts & Contextual Linking) remains separate future work.

## What changed in P7

All plugin source paths below are relative to `src/plugin/universal-adsense-kit/`.

| Area / File | Change |
|---|---|
| `includes/class-ai-writer.php` | Added `semantic_signals()` and integrated it into `guard_rewrite()` so rewrites that keep identical numbers while flipping **polarity/direction** (`decreased` ↔ `increased`, `minimum` ↔ `maximum`, Urdu/Arabic `کم` ↔ `زیادہ`, `أقل` ↔ `أكثر`), **negation** (`not recommended` ↔ `recommended`), **exclusion** (`excluded` ↔ `included`), or **measurement units** (`°C` ↔ `°F`, `kW` ↔ `W`, `kWh` ↔ `Wh`, `kg` ↔ `lb`, `km` ↔ `mi`, `cm` ↔ `in`, `days` ↔ `weeks`/`months`/`years`) are **blocked cleanly with exact `before → after` report**. Added `find_numeric_contradictions()` (deterministic local cross-section check, e.g., conflicting `warranty 5 years` vs `2 years`). Stamped `pre_publish_check` output with `revision_hash` and `local_contradictions`. Kept `default_api_keys()` strictly empty (all empty strings) and existing AI models unchanged. |
| `includes/class-ai-settings.php` | Removed outdated quota claims (`1M tokens/day`, `1M/day`, `50 req/day`) from Cerebras and OpenRouter labels (model names preserved). Added explicit privacy note confirming API keys stay in WordPress DB options only — never in browser storage or public frontend HTML. |
| `includes/class-cleanup-files.php`, `universal-adsense-kit.php`, `build-zips.php`, theme version headers | Synchronized version `2.8.0`. Added v2.7.0 MU SHA-256 (`1bafbd21...`) to `mu_plan()`. Rebuilt `bundled/advantage-press.zip` and `dist/universal-adsense-kit-v2.zip`. |
| `tests/smoke-test.php` & `tests/phase7-wordpress.php` | Added P7 smoke assertions (empty `default_api_keys()`, price/link drop, polarity flip, negation flip, exclusion→inclusion flip, `°C`/`°F` & `kW`/`W` unit swaps, Urdu polarity flip, benign reword pass, numeric contradiction detection, neutral quota labels, zero API key leaks into `sessionStorage`) and isolated WP 7.1.5 tests (`P7-01`..`P7-04`). |

## Verified test results

Environment: Windows, PHP 8.3.37 CLI, Node v26.13.0, WordPress 7.1.5, MariaDB 10.4.32 (isolated loopback instance, cleanly shut down after test).

| Check | Result |
|---|---|
| `php build-zips.php` | Installer `469,448` bytes (`39` files, `42` entries, `0` mismatches, CRC OK). Bundled theme `58,408` bytes (`19` files, `22` entries, `0` mismatches, CRC OK). |
| `php -l` (`src/`, `tests/`, `build-zips.php`, generated MU) | **59 files + MU runtime: 0 failures** (`class-ai-settings.php` re-linted after `1M/day` cleanup) |
| `node --check` (all JS files in `src/`) | **5 files: 0 failures** |
| `tests/ml-no-mbstring.php` (`php -n`) | **PASS** |
| `tests/smoke-test.php` (`zend.assertions=1`) | **PASS** — `PASS P7 semantic/polarity/negation/unit guards, Urdu drift, contradiction check, neutral quota labels & zero browser-storage keys` |
| Isolated WordPress 7.1.5 `tests/phase7-wordpress.php` | **ALL PHASE 7 WORDPRESS TESTS PASSED** — `P7-01` price/link/polarity/negation/exclusion/unit-swap/Urdu guards; `P7-02` numeric contradiction detection; `P7-03` neutral AI settings screen, `MU_RUNTIME_BYTES=84245` & locked `admin.css`; `P7-04` Writer (`15,765 B`) & Scanner (`13,180 B`) render cleanly. Debug log: **clean (not created)**. |
| `UASK_Cleanup::build_mu_runtime_code()` | **`MU_RUNTIME_BYTES=84245`** — `18,155` bytes below `102,400` hard cap and `5,754` bytes below strict `< 90,000` smoke threshold (unchanged from v2.4.0–v2.7.0!). |
| Locked `assets/admin.css` SHA-256 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` (exact match!) |

## SHA-256 checksums

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` & `v2.8.0-backup.zip` | 469,448 | `cfb5dfa29cd5783de912eb2ab10065f0f06bd03a1b5fb9ada595d8bc6e293a35` |
| `bundled/advantage-press.zip` | 58,408 | `5b5a49138442d35e9317ffb9b19dfa26f67fd6321d92b83e53cd2d51a3700569` |
| Generated `uask-runtime.php` | 84,245 | `350a7d6f8c5bd0b8a6314feb92958554026f506f421b8dd666b73519e50a51ec` |
| Locked `assets/admin.css` | 42,747 | `543b9a06a4af727e9e7b895551c883826d90becd189f797733dd391ba861545b` |
| Prior `v2.7.0` backup | 467,787 | `7be25312b2696e413d57fb719ee9052199c3819107e8cc849f1bc31a273cc64c` |

## Honest limits & unexercised checks

- **Not executed in this P7 pass:** live external AI provider API calls (blocked in offline test env), live 429 failover timing, optional Python `uask-ai-detector/` service, Playwright browser clicking on Writer/Scanner reload recovery, full re-run of historical `phase1..6`/`ml`/`sprint1` WP suites against v2.8.0 ZIP, PHP 7.4, and WordPress 6.0.
- **Note on semantic heuristic scope:** `semantic_signals()` and `find_numeric_contradictions()` are fast deterministic local guardrails covering high-risk polarity, negation, exclusion, unit swaps, and repeated anchor-unit conflicts — they cannot prove external real-world truth without human editorial review.
- **AI model selection:** intentionally deferred until after all 12 units complete (per owner instruction).
- **Next phase:** **P8 (`v2.9.0`) — Internal/External Links, Images, Domain Watermark & Charts** (stop here for owner review before starting P8).
- **Rollback:** restore matching site files + DB + `dist/universal-adsense-kit-v2.7.0-backup.zip` (keep all historical backups intact).
