# Universal AdSense Kit `v3.2.8` — Operations, History, Staging & Team Guide

This single consolidated document replaces the separate `PROGRESS.md`, `UPDATE-REPORT-v3.2.7.md`, `STAGING-PILOT-CHECKLIST.md`, and `TEAM-6-OPERATOR-SOP.md` files (all originals are safely archived inside `development/version-control/v3.2.7-archive/merged-docs/`).

- **Current Verified Version:** `v3.2.8` (`v3.2.8-verified`, built cleanly on top of `v3.2.7-verified` commit `624be93b12700d4f74341e3d689d2cd53eeeaf6c`)
- **Plugin Installer:** `development/dist/universal-adsense-kit-v2.zip` (`536,444` B · `47` entries · CRC OK · SHA-256 `83e02ca28fe466e3fe0ed1e2ed12be831deb547fcab703200d4b5ab599f6f4cb`)
- **Bundled Theme:** `advantage-press.zip` (`59,225` B · `22` entries · CRC OK · SHA-256 `f31afa3107c1ca9ee43fc3346647eea86dcbdbe9cd476609ac5344d3059ca1db`)
- **Stage 3 MU Runtime:** `85,380 / 90,000` B (`4,620` B strict spare · `17,020` B hard spare · SHA-256 `5ec6c1d4c139914e353c23ece9bd7f8b017ecf8aad9313c935ce01ae8bfe6257`)
- **Locked `admin.css`:** SHA-256 `6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2`
- **Visual Roman Urdu Guide:** [`../../GUIDE.html`](../../GUIDE.html)

---

## 1. Completed Build History (`P0` → `v3.2.8`)

| Phase / Release | Version | What Was Built | Status |
|---|---|---|---|
| **P0** — Baseline & Backups | `v2.3.0` | Rollback backups, fixtures, 94 captures | ✅ Done |
| **P1** — Safe Cleanup & Recovery | `v2.3.1` | Stage 1/2/3 safe cleanup, MU runtime, recovery | ✅ Done |
| **P2** — Audit Accuracy & Cron | `v2.3.2` | Truthful audit, 404 logger, starter protection | ✅ Done |
| **ML** — Multilingual Repair | `v2.3.3` | 117/117 lang×niche sets, 1,230 labels, Urdu/Arabic RTL | ✅ Done |
| **P3** — Original Contribution Checker | `v2.4.0` | Q01–Q60 adaptive editorial bank & editor UI | ✅ Done |
| **P4** — Niche Profiles & Topics | `v2.5.0` | Full niche profiles, topic maps, localized taxonomy | ✅ Done |
| **P5** — Truthful Trust Pages | `v2.6.0` | No fake claims, conditional disclosures, drift check | ✅ Done |
| **P6** — Design Engine v3 | `v2.7.0` | 16 AA palettes, 9 zero-CDN fonts, distinct layouts | ✅ Done |
| **P7** — AI Writer & Rewriter Guards | `v2.8.0` | Fact/number/link protection, contradictions, dedup | ✅ Done |
| **P8** — Media, Watermark & Charts | `v2.9.0` | Reversible watermark, attribution, zero-JS charts | ✅ Done |
| **P9** — Integrated Readiness | `v3.0.0` | 5-bucket readiness, 30×1,400 strategy, hard caps | ✅ Done |
| **P10** — Reader Tools & Maintenance | `v3.1.0` | 5 accessible tools, read-only scanner, calendar | ✅ Done |
| **P11** — Independence & Signatures | `v3.2.0` | Offline local site-signature export/compare | ✅ Done |
| **Audit Fix Release** | `v3.2.1` | Independent audit corrections | ✅ Done |
| **Functional Completeness** | `v3.2.2` | P3→P9 link, valid N/A, P8/P11 UI, stale ZIP cleanup | ✅ Done |
| **Production Integrity Hardening** | `v3.2.3` | Watermark ref/Windows/lease fixes, atomic meta, chart `0.004`/`1,400`, 150-site batch, 501/1,001 posts | ✅ Done |
| **Master Prompt Writer Upgrade** | `v3.2.4` | Master Prompt, 50 PASF keywords, `Q0` year (`2027`), localized TOC + double-TOC guard, `8–10` FAQs, live gate | ✅ Done |
| **Live Media & Free AI Benchmark** | `v3.2.4` | Pixabay `OK`, Unsplash `OK` (attribution-only), Pexels paused; **Groq** (`15.1s`, `2,455w`, `9 FAQs`), **Cerebras** (`9.0s`, `429` burst), **OpenRouter** (timeout), **Gemini** (billing req on test project) | ✅ Done |
| **Benchmark Tuning & Operator Kit** | `v3.2.5` | Failover **`cerebras → groq → openrouter → gemini`**, bounded HTML retry, `Clean Em-Dashes`, `#anchor` `Ext` fix, Classic Editor E2E | ✅ Done |
| **Deep Audit Hardening Sprint** | `v3.2.6` | Child theme parent CSS, Autopilot fallback keys, About Us location, `0,500`→`0.5`, `cf7_shortcode` allowlist, `POST`-only Inbox, snapshot/export hardening, REST prefix guard, `static $dict` cache, SSRF guard | ✅ Done |
| **Focused Reliability Patch** | **`v3.2.7`** | Verified `uask_merge_recovery` write/read-back BEFORE redirects + stale-URL rollback cleanup bug fix, consistent `400/401/403/uask_incomplete` guard across primary+backup loops, **one shared `25s` deadline** (preserving 2nd HTML recovery retry), `uask_aw_intlinks_*` transient cache, bounded per-batch P3 inventory, incremental 60-image hashing, `_uask_file_sha256` + dynamic transient purge | ✅ Done |
| **Temporary `Update Check` & Safe Delete** | **`v3.2.8`** | Added `class-update-check.php` (`Update Check` menu — scans old sites, snapshot-backed 1-click migration, safe theme update, Site Kit coexistence, `uask_bg_deepscan_tick` clear on deactivate, auto-removed in Stage 2=`27` paths, **`MU=85,380` B unchanged**) · `72/72` PHP + `5/5` JS + `v328-update-check` + `phase10` + `phase11` + `sprint1` PASS | ✅ Done |
| **Phase `F` (Future Backlog)** | — | Flippa / portfolio dashboard / extra APIs | ⏭️ Skipped |

> All archived version ZIPs, Git bundles, logs, and renamed `.md` reports live safely inside `development/version-control/`.

---

## 2. `v3.2.8` Verification Evidence (ZIP `83e02ca2...`)

| Suite / Check | Result | Notes |
|---|---|---|
| PHP syntax (`php -l`) | **PASS (`72/72`)** | `0` errors (includes new `class-update-check.php` & `v328-update-check.php`) |
| JS syntax (`node --check`) | **PASS (`5/5`)** | `0` errors |
| `tests/smoke-test.php` | **PASS** | All prior regressions (`v3.2.3–v3.2.8`), `GUIDE.html` screenshots updated |
| `tests/ml-no-mbstring.php` (`php -n`) | **PASS** | Urdu/Arabic/decimals without `mbstring` |
| `tests/v327-reliability.php` | **PASS** | `401`, `503→401`, `503→403`, `503→400`, `503→incomplete`, `<4s` shared budget |
| Generated MU lint & size | **PASS** | `85,380` B (`lint_ok=true`, Stage 1 `11`, Stage 2 `27` incl. `class-update-check.php`) |
| Locked `assets/admin.css` | **PASS** | SHA-256 `6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2` |
| `tests/v328-update-check.php` (WP + MariaDB) | **PASS (`5/5`)** | Detects all 10 old-site upgrade items, renders clean, snapshot save/restore, Site Kit safe-delete guarantee |
| `phase10`, `phase11`, `sprint1` (WP + MariaDB) | **PASS (`3/3`)** | Verified `stage2=27`, `MU_RUNTIME_BYTES=85380` |
| Baseline `v3.2.7` full suites (`50d57a63...`) | **PASS** | `14/14` WP suites + `18/18` Chrome E2E + Classic Editor E2E + `PHP 7.4` token audit `51/51` (unchanged modules) |

### Honest Remaining External Items (Not Executed Offline)
1. **Rotate 6 test API keys** pasted earlier in chat (`OpenRouter`, `Groq`, `Cerebras`, `Gemini/AIStudio`, `Pixabay`, `Unsplash`).
2. **Actual `PHP 7.4` runtime execution** (if any staging/prod host uses PHP 7.4; local stack is PHP `8.3.37` / WP `7.1.5` / MariaDB `10.4.32`).
3. **Live AI editorial quality audit** (generate 3–5 real articles via `Groq` / `Cerebras`) + native-speaker review for non-English languages.
4. **5–10 Hostinger staging websites pilot** (`Imagick`, real `WP-Cron`, `FluentSMTP`, LiteSpeed Cache exclusions, Google CMP, GSC/GA4/GTM, IndexNow, Stage 1/2/3 live check).
5. **Old live sites migration:** Upload `v3.2.8` over an old site, run **Universal Kit → Update Check**, review & apply safe fixes, then before applying to AdSense install **Site Kit** and safely delete Universal AdSense Kit.

---

## 3. 5–10 Staging Websites Pilot Checklist

> **Safety Rule:** Always take a full hosting backup (files + database) before running Stage 1/2/3 cleanup.

- [ ] Confirm PHP (`7.4` or `8.x`), WP (`6.0+`), `GD` or `Imagick`, `mbstring`, `zlib`.
- [ ] Install & activate `development/dist/universal-adsense-kit-v2.zip` (`v3.2.8`) and **AdVantage Press** (`3.2.8`). On sites upgraded from older versions, open **Universal Kit → Update Check**, review findings, and apply safe snapshot-backed fixes.
- [ ] Complete all **6 Setup Wizard steps** with genuine domain, niche, language, editor/author name & email.
- [ ] Keep safe defaults: Google CMP ON (`cookie_notice=0`), `.ap-hero` OFF, `auto_webp_upload=0`, `auto_image_alt=0`.
- [ ] Verify **LiteSpeed Cache** excludes `/ads.txt`, `/robots.txt`, `/sitemap_index.xml`, and `/llms.txt`.
- [ ] Configure **FluentSMTP** and send 1 real Contact Form test message (check inbox + spam + WP Inbox).
- [ ] Generate 1 full article (`1,600–2,200` words, `3+` Owner Facts, `50` PASF keywords, `Q0` `2027`, `8–10` FAQs, TOC) — confirm Publish Lock works and zero duplicate TOC.
- [ ] Test **Media Tools & Watermark**: `Preview` → `Apply` → insert in post → `Undo` (`409` lock) → `Regenerate` (keeps old file on disk) → restricted stock blocked.
- [ ] Test **Accessible Chart Builder** (`0.004`, `1,400`) in Gutenberg & Classic Editor + reload + `<details><table>`.
- [ ] Check 1 English + 1 Urdu/Arabic RTL post on a real **390px phone** (`0` overflow).
- [ ] Confirm `/ads.txt` (`200 OK`), `/robots.txt`, `/sitemap_index.xml`, `/llms.txt`, Google CMP, GSC/GA4/GTM, IndexNow, and real `WP-Cron` (`uask_bg_deepscan_tick` → `100%`).
- [ ] Run **AdSense Readiness Audit** (`30 × 1,400` strategy, P3 contribution statuses, valid `N/A` items).
- [ ] Export **Pre-Cleanup Snapshot (`.json`)**, **Readiness Evidence JSON**, and **P3 Review Export**.
- [ ] Test **Stage 1** → **Stage 2** → *(1 disposable site)* **Stage 3** (`85,380` B MU runtime, `0` PHP errors, images/charts intact, new post updates sitemap).

| # | Staging Domain | Host / PHP / WP | Lang / Niche | Operator | Wizard | AI Writer | Media/WM/Chart | SMTP/Cron | Audit | Stage 1/2/3 | Issues |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |
| 2 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |
| 3 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |
| 4 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |
| 5 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |

---

## 4. 6-Operator Independent Workflow SOP

Each operator works **independently on their own PC and assigned domain** from start to launch — no shared login or central server needed.

1. **Clean Site Setup (15–20 min):** Clean WP `6.0+` + HTTPS + `/%postname%/` → install `v3.2.7` → complete 6 Wizard steps → configure `FluentSMTP` → send 1 real test message.
2. **Free AI Keys (Per Operator):** **Universal Kit → AI & Detector APIs** → add your own fresh keys (`Cerebras` + `Groq` recommended; keep **Auto-Failover ON**). Never hardcode keys in ZIPs or Git.
3. **Editorial Production (`30–42` articles, `≥1,400` words each):** **AI Article Writer** → check Site Context Strip → enter Title, Focus Keyword, `Q0` (`2027`), up to `50` PASF keywords, `3+` real Owner Facts → keep `8–10` FAQs + TOC ON → click **`Clean Em-Dashes`** if needed → **manually replace EVERY `[VERIFY]` and `[ADD YOUR OWN]` placeholder** before publishing.
4. **Media, Watermark & Charts:** **Media → Media Tools & Watermark** → watermark owned photos only (`Preview` → `Apply`; never watermark restricted stock) → build charts with exact numbers + source/`owner_calculation` → run **Original Contribution Checker (`Check Now`)** inside Posts.
5. **Audit, Exports & Lockdown:** Run **AdSense Readiness Audit** + **DeepScan Health (`100%`)** → export Snapshot JSON, Readiness JSON, P3 Export & optional P11 Site Signature → full hosting backup → run **Stage 1** (or recommended **Stage 2** before applying to AdSense, or optional **Stage 3**) → verify public article, category, Contact Form & sitemap in incognito.

### Quick Troubleshooting
- **`HTTP 429` on Cerebras:** Normal free-tier burst limit — keep `Auto-Failover ON` so Groq takes over automatically.
- **`Undo` returns HTTP `409`:** Expected safety lock — replace watermarked URL in listed post(s) first.
- **OpenRouter timeout / Gemini free tier blocked:** Use **`Cerebras` + `Groq`** as primary free pair.
- **Rollback:** Restore prior backup ZIP or Git bundle from `development/version-control/`.

---

## 5. Planned Next Phase (Optional — After Staging Pilot)
- **`v3.3.0` — Standalone AI Editorial Studio** (separate plugin that survives Stage 2 cleanup): outline approval, section regenerate, side-by-side highlighted rewrite diff, accept/reject per change, and optional local **Ollama + Qwen 3.5 4B** offline drafting backup (`i5 8th Gen + GTX 1060 6GB + 20GB RAM`).
