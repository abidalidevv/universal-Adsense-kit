# Universal AdSense Kit `v3.2.6` — 5–10 Staging Websites Pilot Checklist

**Goal:** Validate `dist/universal-adsense-kit-v2.zip` (`SHA-256: 7a813abe472d10f0fcad6490cd8228c2aa6a79b2d7a29dcb3128ff386df52e4b`) on real **Hostinger / shared hosting** across 5–10 staging websites before rolling out to 100+ sites / 6 team PCs.

> **Safety Rule:** Always take a full hosting backup (files + database) before running Stage 1/2/3 cleanup on any site. Never run AdSense review traffic tricks or fake clicks.

---

## 1. Pre-Pilot Setup (Per Staging Site)
- [ ] Verify PHP version (`7.4` or `8.x`), WordPress version (`6.0`+), `GD` or `Imagick` enabled, `mbstring` & `zlib` status noted.
- [ ] Upload & activate `dist/universal-adsense-kit-v2.zip` (confirm version `3.2.6` in Plugins list).
- [ ] Complete **all 6 Setup Wizard steps** with genuine domain, niche, language, author/editor name, and email.
- [ ] Confirm **AdVantage Press** theme (`3.2.6`) installed & active, and `.ap-hero` stays OFF unless intentionally enabled.
- [ ] If on LiteSpeed host, verify LiteSpeed Cache excludes `/ads.txt`, `/robots.txt`, `/sitemap_index.xml`, and `/llms.txt`.
- [ ] Configure **FluentSMTP** (or host SMTP) and send 1 real test email via the Contact Form — verify inbox delivery + spam score + Contact Inbox entry.

## 2. Live Free-Tier AI Writer & Benchmark Check
- [ ] Set free provider keys (`Cerebras` / `Groq` / `OpenRouter` / `Gemini`) in **Universal Kit → AI & Detector APIs** (do **not** hardcode keys in ZIPs).
- [ ] Optional CLI benchmark (from dev PC):
  ```powershell
  $env:UASK_CEREBRAS_API_KEY="..."
  $env:UASK_GROQ_API_KEY="..."
  $env:UASK_OPENROUTER_API_KEY="..."
  $env:UASK_GEMINI_API_KEY="..."
  C:\xampp\php\php.exe C:\Users\Ali\Desktop\abc\tests\benchmark-free-models.php
  ```
- [ ] Generate 1 full draft in **AI Article Writer** (`1,600–2,200` words, `3+` real Owner Facts, up to `50` secondary/PASF keywords, `Q0` year `2027`, `8–10` FAQs, TOC ON).
- [ ] Confirm: Publish button stays **locked** while `[VERIFY]` / `[ADD YOUR OWN]` remain; resolves cleanly once replaced; single **TOC** on live post (no duplicate `ap-toc` + `uask-toc`); AI Scanner / Rewriter preserves numbers, prices, dates, and URLs.

## 3. Media, Watermark, Charts & Mobile/RTL
- [ ] Test **Media Tools & Watermark** on an owned image (`Preview` → `Apply` → insert in post → `Undo` must return HTTP `409` while referenced → `Regenerate` must keep old file on disk).
- [ ] Verify restricted stock (`unsplash`/`restricted`) cannot be watermarked even via edited UI.
- [ ] Test **Imagick** (if active on host) AND **GD** derivative output + crispness.
- [ ] Build 1 chart with decimal (`0.004`) and thousands (`1,400`), save in Gutenberg **and** Classic Editor (if used), reload, confirm exact values + accessible `<details><table>`.
- [ ] Open 1 live English + 1 Urdu/Arabic RTL post on a real **390px phone** (no horizontal overflow, readable breadcrumbs, clean mobile menu, working Contact Form).

## 4. SEO, Ads, Consent, Cron & Readiness Audit
- [ ] Verify HTTPS, canonical host, `blog_public=1`, `/ads.txt` (`200 OK`, exact `pub-` match), `/robots.txt`, `/sitemap_index.xml`, `/llms.txt`.
- [ ] Confirm **Google AdSense CMP** active (`cookie_notice=0`, `use_google_cmp=1` — no duplicate cookie banner).
- [ ] Verify Search Console, GA4/GTM (if used), and IndexNow submission on a published post.
- [ ] Check real **WP-Cron** execution (confirm `uask_bg_deepscan_tick` runs cleanly to `100%` without stalling).
- [ ] Run **AdSense Readiness Audit** → verify `30 × 1,400` strategy, P3 contribution statuses, and valid `N/A` items match reality.
- [ ] Native-speaker check on at least 1 article per non-English language used (Urdu, Arabic, German, etc.).

## 5. Safe Cleanup & Post-Cleanup Public Verification
- [ ] Export **Pre-Cleanup Config Snapshot (`.json`)** + **Readiness Evidence JSON** + **P3 review export** safely offline.
- [ ] Run **Stage 1** → confirm AI Writer/Scanner still work & public site intact.
- [ ] Run **Stage 2** → confirm lean runtime works, orphan DeepScan cron removed, Contact Form + Inbox intact.
- [ ] On **1 disposable staging site**, run **Stage 3** → confirm MU runtime (`84,245` B) loads cleanly, `0` PHP errors in host error log, watermarked images & charts survive `0` broken, publish a brand-new post and confirm sitemap updates.

## 6. Pilot Sign-Off Matrix (5–10 Sites)

| # | Staging Domain | Host / PHP / WP | Lang / Niche | Operator | Wizard | AI Writer | Media/WM/Chart | SMTP/Cron | Audit | Stage 1/2/3 | Issues Found |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |
| 2 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |
| 3 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |
| 4 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |
| 5 | | | | | ☐ | ☐ | ☐ | ☐ | ☐ | ☐ | |
