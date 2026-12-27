# Universal AdSense Kit `v3.2.7` — 6-Operator Independent Workflow SOP

Each team member works **independently on their own PC and assigned domain** from setup through publishing, audit, cleanup, and updates. No central server or shared login is required.

## Step 1 — Clean Site Setup (15–20 min)
1. Confirm clean WordPress install (`6.0+`, PHP `7.4` or `8.x`, HTTPS enabled, clean permalinks `/%postname%/`).
2. Install & activate `dist/universal-adsense-kit-v2.zip` (`v3.2.7`) and confirm **AdVantage Press** (`3.2.7`) theme activates cleanly.
3. Run all **6 Setup Wizard steps** with genuine domain name, real niche, target language/country, real editor/author name, and verified contact email.
4. Keep defaults safe: **Google CMP ON** (`cookie_notice=0`), `.ap-hero` **OFF**, `auto_webp_upload=0`, `auto_image_alt=0`.
5. Configure SMTP (e.g., FluentSMTP) and send 1 real Contact Form test message.

## Step 2 — Free AI Keys (Local Per-Operator Setup)
1. Open **Universal Kit → AI & Detector APIs**.
2. Enter your **own** free keys (`Cerebras` + `Groq` recommended; keep **Auto-Failover ON** so `cerebras → groq → openrouter → gemini` recovers automatically if `429` hits).
3. Never hardcode or commit API keys inside shared ZIPs, docs, or GitHub.

## Step 3 — Editorial Content Production (Target: 30–42 Eligible Articles, ≥1,400 Words Each)
1. Open **Universal Kit → AI Article Writer**.
2. Verify Site Context Strip shows the exact **Domain**, **Niche**, **Region**, and **Author**.
3. Enter **Title**, **Focus Keyword**, **Target Year (`Q0`, e.g. `2027`)**, up to **50 Secondary / People Also Search For keywords**, and **3+ real Owner Facts** (actual measurements, prices, dates, or local observations).
4. Keep **`Auto-generate 8–10 FAQs`** and **`Include Table of Contents (TOC)`** checked.
5. Generate draft → click **`Clean Em-Dashes`** if `Em-dashes > 0` → click **`Rebuild TOC`** if headings edited → verify **`Int Links` / `Ext` / `Table` / `Lists` / `FAQs` / `Q0`**.
6. **Mandatory human review:** Replace EVERY `[VERIFY: ...]` and `[ADD YOUR OWN: ...]` placeholder with verified facts and real firsthand evidence before publishing.

## Step 4 — Media, Watermarks & Charts
1. Open **Media → Media Tools & Watermark** (or post editor metabox).
2. Owned photos only: `Preview` → `Apply` domain watermark (pristine original stays byte-identical). Never watermark restricted stock (`unsplash` / `editorial-licensed` / `restricted`).
3. Use **Accessible Chart Builder** with exact verified numbers (e.g., `0.004`, `1,400`) and a traceable source or checked `owner_calculation`.
4. After publishing, run **Original Contribution Checker** (`Check Now`) inside Posts and resolve any critical/stale issues.

## Step 5 — Audit, Pre-Cleanup Export & Safe Lockdown
1. Run **AdSense Readiness Audit** and **DeepScan Health** (`100%`). Confirm `30 × 1,400` strategy, P3 contribution statuses, `/ads.txt` (`200 OK`), `/robots.txt`, `/llms.txt`, and `0` broken links on mobile `390px`.
2. Export **Pre-Cleanup Config Snapshot (`.json`)**, **Readiness Evidence JSON**, **P3 Review Export**, and **Sanitized Site Signature (`.json`)** (optional local cross-site check — zero external tracking).
3. Take a full hosting backup (files + database).
4. Run **Stage 1** (removes Wizard/blueprints; keeps Writer/Scanner), or **Stage 2** (recommended before applying to AdSense — lean runtime only, keeps Contact Form/Inbox), or optional **Stage 3** (MU runtime only).
5. After any cleanup stage, open 1 public article, 1 category, Contact Form, and `/sitemap_index.xml` in an incognito browser to confirm `0` regressions.

## Quick Troubleshooting
- **`HTTP 429` on Cerebras:** Normal free-tier burst limit — keep `Auto-Failover ON` so Groq takes over seamlessly.
- **`Undo` blocked with HTTP `409`:** Expected safety lock — replace the watermarked URL in the listed published post(s) before deleting the derivative.
- **OpenRouter timeout / Gemini free tier blocked:** Use **Cerebras + Groq** as your primary free pair.
- **Need to roll back:** Restore the prior backup ZIP from `dist/` or `raw/versions/uask-v3.2.7.bundle`.
