# Universal AdSense Kit `v3.2.5` — Release Report (Everything Complete Except Phase F)

**Date:** 2026-12-28  
**Version:** `3.2.5` (baseline: `v3.2.4`, commit `8004185`, tag `v3.2.4-verified`, backup preserved: `dist/universal-adsense-kit-v3.2.4-backup.zip`)  
**Scope:** Live-benchmark tuning (`cerebras → groq → openrouter → gemini` failover, bounded HTML retry on `uask_incomplete`, Cerebras/OR FAQ headroom), Article Writer UX polish (`Clean Em-Dashes` text-node-safe cleaner + `#anchor` TOC `Ext` counter fix), **PHP `7.4` token audit (`51/51`, `0` issues)**, **live Classic Editor Chrome E2E**, **6-Operator Team SOP**, **5–10 Staging Pilot Checklist**, and clean GitHub release push (`release/v3.2.5` + `v3.2.5-verified`).  
**Skipped (per owner):** Phase `F` (Flippa / portfolio / future backlog).

---

## 1. Final Release Artifacts & Exact Hashes

| Artifact | Bytes | SHA-256 |
|---|---:|---|
| `dist/universal-adsense-kit-v2.zip` (`v3.2.5`, 46 entries, CRC OK) | `522,515` | `6b88641c70311d297af7adcc5e60b19f3edc5f771de68fad2f1ff75ef13f39ec` |
| `src/plugin/universal-adsense-kit/bundled/advantage-press.zip` (`v3.2.5`, 22 entries, CRC OK) | `58,965` | `4d648473bd10554f283b96435bd06cbebfa3298d88e997c9b4f98256fbaa1dd1` |
| `src/plugin/universal-adsense-kit/assets/admin.css` (unchanged / locked) | `43,178` | `6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2` |
| Generated Stage 3 MU runtime (`UASK_Cleanup::build_mu_runtime_code()`) | `84,245` | `60b758efcc46165b5d6efa3b7f8f1956cedd50c57dc5986115e8998aab268857` |
| Preserved `dist/universal-adsense-kit-v3.2.4-backup.zip` | `521,961` | `7170688e768eb87273c3e8e927b8788ce3858dac9453c72a69c6f104e8c35d11` |

- **MU Runtime Headroom:** `84,245 / 90,000` strict (**0 bytes added** vs `v3.2.3`/`v3.2.4`, `5,755` B spare, `lint_ok=true`).
- **Cleanup Manifests:** `STAGE1_COUNT=11`, `STAGE2_COUNT=26`.
- **MU Upgrade Allowlist:** `v3.2.4` MU SHA-256 (`3433f43b377f7938482c9a4b28cf3510c18a825dafe4c36b9963e11c077a322d`) added to `class-cleanup-files.php::mu_plan()`.
- **HTML Guides:** `documentation.html` and `dist/SETUP-GUIDE-ROMAN-URDU.html` synced to `v3.2.5`; `5/5` PNG screenshots intact in both.
- **Hard Locks Preserved:** `default_api_keys()` empty, `0` hardcoded secrets (`SECRET_SCAN=CLEAN`), free-tier only, `3+` real Owner Facts enforced, `[VERIFY]`/`[ADD YOUR OWN]` publish lock active, `cookie_notice=0`/`use_google_cmp=1`, `show_hero=0`, `auto_webp_upload=0`, `auto_image_alt=0`, `15`-article `ADVISORY`, `admin.css` unchanged.

---

## 2. Changes in `v3.2.5`

1. **`includes/class-ai-writer.php`:**
   - Updated auto-failover sequence to **`cerebras → groq → openrouter → gemini`** based on live 4-provider benchmark results (Cerebras fastest `9.0s` then `429`; Groq produced best complete `2,455w / 9-FAQ / 3-table` draft; OpenRouter timed out at 15s; Gemini free tier blocked on test project).
   - Added **1 bounded server-side retry** strictly when `checked_html()` returns `uask_incomplete` (never retries `429`/`401`) on `intro_outline`, `section`, and `faq_close`.
   - Raised `faq_close` token headroom (`1500` Groq / `1900` others when `auto_faqs=1`) to prevent `8–10` FAQ truncation.
2. **`includes/class-article-writer.php` & `assets/article-writer.js`:**
   - Added **`Clean Em-Dashes`** button (`#uask-aw-clean-em-btn`) replacing em-dashes (`—`) strictly inside prose text nodes (leaving HTML tags, attributes, and URLs untouched).
   - Fixed live **SEO + Master-Prompt Gate** to exclude `#anchor` TOC links (and `mailto:`/`tel:`/`javascript:`) from `Ext` / `Int Links` counters.
3. **Operator & Pilot Docs:**
   - Added `dist/TEAM-6-OPERATOR-SOP.md` (independent 6-operator, 6-PC workflow SOP).
   - Updated `dist/STAGING-PILOT-CHECKLIST.md` to `v3.2.5`.

---

## 3. Complete Verification Matrix (EXACT Final ZIP `6b88641c...`)

| Suite / Check | Status | Evidence |
|---|---|---|
| **Static Lint & Smoke** | **PASS** | `68` PHP `0` errors; `5/5` JS `0` errors; `smoke-test.php` PASS (all `P1–P11`, `ML`, `Sprint 1`, `v3.2.3`, `v3.2.4`, `v3.2.5` assertions); `ml-no-mbstring.php` PASS; `MU_RUNTIME_BYTES=84,245` (`lint_ok=true`); `admin.css` locked SHA-256 match |
| **PHP `7.4` Token Audit** | **PASS** | `51/51` source PHP files, `0` PHP 8.0+-only syntax/function issues |
| **Secret Scan** | **PASS** | `SECRET_SCAN=CLEAN` across work tree prior to commit & GitHub push |
| **All 13 WordPress Suites** | **PASS** | `phase4`–`phase11` (incl. `501`/`1,001` posts + `51`/`100`/`150` cross-batch), `sprint1`, `ml-wordpress`, `phase2`, `phase1+3-seq+p3browser`, `phase1-faults-direct` ALL PASS |
| **Chrome E2E (`18/18`)** | **PASS** | All `17` `v3.2.4` checks (`Ext: 0` confirmed on TOC sample!) + **`writer_v325_clean_em_and_anchor_ext`** (`Em-dashes: 3 → 0`, `Ext: 1 → 1`, URL `https://example.test/keep—dash` intact, `0` JS errors) |
| **Classic Editor Chrome E2E** | **PASS** | `classic=true`, `p8_box=true`, `p3_box=true`, chart `0.004`/`1,400` saved, reloaded & rendered live (`0` JS errors) |
| **Live External APIs (Prior Run)** | **VERIFIED** | Groq valid (`2,455w/9 FAQ`), Cerebras valid (`9.0s`, `429` burst), Pixabay valid (`500` hits), Unsplash valid (`1,284` hits, attribution-only); Pexels paused; OpenRouter timed out; Gemini free tier unavailable on test project. *Rotate all 6 pasted test keys in provider dashboards.* |
| **Live Hostinger / Shared Host Pilot** | **USER ACTION** | Physically requires live hosting/accounts (use `dist/STAGING-PILOT-CHECKLIST.md`: SMTP, real WP-Cron, LiteSpeed, Imagick, PHP 7.4/WP 6.0 runtime, AdSense/CMP, GSC, GA4, IndexNow, native-speaker review, Stage 1/2/3 live check) |
| **Phase `F`** | **SKIPPED** | Skipped per owner decision |
