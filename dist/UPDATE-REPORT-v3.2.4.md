# Universal AdSense Kit v3.2.4 — Master Prompt Writer, 50 Keywords, Q0, TOC, 8–10 FAQs & Free Benchmark Kit

**Date:** 2026-12-27  
**Version:** `3.2.4` (baseline: `v3.2.3`, commit `14536dc`, tag `v3.2.3-verified`, backup preserved: `dist/universal-adsense-kit-v3.2.3-backup.zip`)  
**Scope:** Integrate the owner's **Universal Master Prompt**, **50-keyword / People Also Search For** support, **dynamic target-year freshness (`Q0`, default `2027`)**, **accessible zero-JS Table of Contents (`<nav class="uask-toc">`) + AdVantage Press double-TOC guard**, **`8–10` topic-grounded FAQs** (prioritizing pasted PAA questions first, free-tier only), **live Master-Prompt & Q0 Gate** in Article Writer UI, and a **ready-to-run free-tier CLI benchmark harness** (`tests/benchmark-free-models.php`) with **zero fabricated live LLM scores** and **zero MU runtime bloat**.

---

## 1. Final Release Artifacts & Exact Hashes

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` (`v3.2.4`, 46 entries, CRC OK) | `521,961` | `7170688e768eb87273c3e8e927b8788ce3858dac9453c72a69c6f104e8c35d11` |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` (`v3.2.4`, 22 entries, CRC OK) | `58,963` | `dfafb8a976f9104a3243f7e0b591ce2aa89781428678d24227aa2f0a5654d775` |
| `src/plugin/universal-adsense-kit/assets/admin.css` (unchanged / locked) | `43,178` | `6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2` |
| Generated Stage 3 MU runtime (`UASK_Cleanup::build_mu_runtime_code()`) | `84,245` | `3433f43b377f7938482c9a4b28cf3510c18a825dafe4c36b9963e11c077a322d` |
| Preserved `dist/universal-adsense-kit-v3.2.3-backup.zip` | `514,783` | `5bfba8d18d31db055edf9677d43a70c21006198cea57a77703cfa11327cd3bc5` |

- **MU Runtime Headroom:** `84,245 / 90,000` strict (**0 bytes added** vs `v3.2.3`, `5,755` B spare, `lint_ok=true`).
- **Cleanup Manifests:** `STAGE1_COUNT=11`, `STAGE2_COUNT=26`.
- **MU Upgrade Allowlist:** `v3.2.3` MU SHA-256 (`958351123d91411cb01a2591d3bad574ec787c7610bf709e92e55f89365a555d`) added to `class-cleanup-files.php::mu_plan()`.
- **HTML Guides:** `documentation.html` and `dist/SETUP-GUIDE-ROMAN-URDU.html` bumped to `v3.2.4`; `5/5` PNG screenshots intact in both.
- **Hard Locks Preserved:** `default_api_keys()` empty, free-tier only, `3+` real Owner Facts enforced, `[VERIFY]`/`[ADD YOUR OWN]` publish lock active, `cookie_notice=0`/`use_google_cmp=1`, `show_hero=0`, `auto_webp_upload=0`, `auto_image_alt=0`, `15`-article `ADVISORY`, `admin.css` unchanged.

---

## 2. Key Upgrades Implemented (`v3.2.4`)

1. **`includes/class-ai-writer.php`:**
   - `default_target_year()` — dynamic `Q0` freshness year (rolls to next year in Nov/Dec; `2027` in Dec 2026).
   - `parse_keywords_list( $raw, 50 )` — deduplicated Unicode-safe parser for up to **50** secondary / People Also Search For keywords.
   - `build_toc_html( $html, $lang_code )` — accessible zero-JS `<nav class="uask-toc">` with unique heading `id`s and localized labels across all **10** languages (incl. Urdu & Arabic).
   - `check_master_prompt_quality( $html, $opts )` — zero-cost deterministic gate checking `H1`, `H2`, `TOC`, `<table>`, list count (`max 2` guideline), FAQ count (`8–10`), em dashes (`—`), robotic phrases (`Furthermore`, `Moreover`, `In today's fast-paced world`, `delve`, `tapestry`, `seamless`, `unlock`, `game-changer`, `cutting-edge`, etc.), AI self-mentions, and `Q0` target year.
   - `write_article_chunk()` upgraded with full **Universal Master Prompt** rules: exact site name + **domain** + niche + audience + country + author/role + category context; adaptive niche persona; rotating subset of **50** PASF/secondary keywords per section; up to **8** real internal links; **1,600–2,200+ word** target guidance; semantic `<table><thead><tbody><tr><th><td>` + max 2 major lists; **`8–10` FAQs** when `auto_faqs=1` (prioritizing pasted PAA questions first; backward-compatible skip when `auto_faqs=0` & no questions supplied); `pre_publish_check` appends local Master-Prompt & `Q0` warnings.
2. **`includes/class-article-writer.php` & `assets/article-writer.js`:**
   - Site Context Strip now shows **Domain**.
   - Added **Target Year (`Q0`)** input (`#uask-aw-target-year`), **Secondary / PASF Keywords (up to 50)** textarea with live `X / 50` counter (`#uask-aw-sec-keywords`), **`Auto-generate 8–10 FAQs`** checkbox (checked by default), **`Include Table of Contents (TOC)`** checkbox (checked by default), and **`Rebuild TOC`** button (`#uask-aw-toc-btn`).
   - Default depth set to **`1,600–2,200 Words (Master Prompt + Table + TOC + 8–10 FAQs)`**.
   - Server-side `ajax_save_post()` ensures `<nav class="uask-toc">` is present when `include_toc=1`.
   - Live **SEO + Master-Prompt Gate** displays `TOC`, `Table`, `Lists`, `FAQs`, `Em-dashes`, `AI-phrases`, `Q0(2027)`, `Placeholders`, and `KW Intro`.
3. **`src/theme/advantage-press/inc/template-tags.php`:**
   - Added duplicate-TOC guard in `ap_inject_table_of_contents()` so AdVantage Press never renders a second `ap-toc` when `<nav class="uask-toc">` is already in the article body.
4. **`tests/benchmark-free-models.php`:**
   - Ready-to-run CLI benchmark for **free-tier** providers (`cerebras`, `openrouter`, `groq`, `gemini`) across 3 realistic cases (`en-garden-howto`, `en-tech-compare`, `ur-garden-rtl`). Skips providers without env keys honestly (no fabricated scores).

---

## 3. Verification Matrix (EXACT Final ZIP `7170688e...`)

| Suite / Check | Status | Evidence |
|---|---|---|
| **Static Lint & Smoke** | **PASS** | `68` PHP files `0` errors; `5/5` JS `0` errors; `smoke-test.php` PASS (incl. `v3.2.4` Master Prompt, 50-kw, Q0, Urdu TOC, 9 FAQs, `faq_close` backward compat); `ml-no-mbstring.php` PASS; `MU_RUNTIME_BYTES=84,245` (`lint_ok=true`, `STAGE1=11`, `STAGE2=26`); `admin.css` locked SHA-256 match |
| **All 13 WordPress Suites** | **PASS** | `phase4`–`phase11` (incl. `501`/`1,001` posts + `51`/`100`/`150` cross-batch), `sprint1`, `ml-wordpress`, `phase2`, `phase1+3-seq+p3browser`, `phase1-faults-direct` ALL PASS |
| **Chrome E2E (`17/17`)** | **PASS** | All `16` `v3.2.3` checks + **`writer_v324_master_prompt_ui`** (`50 / 50 secondary keywords`, `TOC: Yes`, `Table: Yes`, `FAQs: 9`, `Em-dashes: 0`, `AI-phrases: 0`, `Q0(2027): Yes`, `0` JS errors) |
| **CLI Benchmark Harness (Offline)** | **PASS** | `OFFLINE_CHECK: words=148 toc=Y h2=3 tbl=1 lists=1 faqs=9 em=0 bot=0 ai=0 q0=Y kw_matched=5/6 warnings=0` |
| **Live Free-Tier LLM Benchmark** | **BLOCKED / SKIPPED** | No free API keys set in environment (`UASK_CEREBRAS_API_KEY` / `UASK_GROQ_API_KEY` / `UASK_OPENROUTER_API_KEY` / `UASK_GEMINI_API_KEY`). Run `php tests/benchmark-free-models.php` once env keys are provided. |
| **Live Hostinger / Classic Editor / Imagick / PHP 7.4 / WP 6.0 / Native Review** | **UNTESTED** | Deferred to staging pilot |
| **Minor Cosmetic Follow-Up** | **NOTE** | In the live JS preview bar (`article-writer.js`), `#anchor` TOC links increment the `Ext` display counter (display-only; saved HTML/TOC/SEO unaffected). |
