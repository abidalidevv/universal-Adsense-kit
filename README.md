# Universal AdSense Kit `v3.2.8`

![Version](https://img.shields.io/badge/version-3.2.8-2563eb)
![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759b)
![PHP](https://img.shields.io/badge/PHP-7.4%2B%20%7C%208.x-777bb4)
![MU Runtime](https://img.shields.io/badge/MU%20Runtime-85.4%20KB-16a34a)
![License](https://img.shields.io/badge/author-abidalidev.com-0f172a)

Production-hardened **WordPress plugin + bundled AdVantage Press theme (`v3.2.8`)** for clean editorial websites, technical SEO/AIO/GEO (`/llms.txt` + JSON-LD), 10-language + RTL publishing, privacy-first Google AdSense readiness auditing, free-tier multi-AI drafting with fact protection, reversible domain watermarks & accessible charts, safe 3-stage cleanup, and independent 6-operator workflows.

> **Complete visual guide (Roman Urdu + screenshots):** Open [`GUIDE.html`](GUIDE.html) in any browser.  
> **Staging checklist, 6-operator SOP, release history & test report:** See [`development/dist/OPERATIONS-GUIDE.md`](development/dist/OPERATIONS-GUIDE.md).

---

## Key Features

| Module | What It Includes |
|---|---|
| **6-Step Setup Wizard** | Site Brief, SVG Brand Logo Generator, Design Engine (`16` AA palettes, `9` zero-CDN font stacks, `15` headers, `12` footers, `6` skins), Localized Topics (`117/117` lang×niche sets), Trust Pages & AI Copy, Safe Launch (`LiteSpeed Cache` / `FluentSMTP` / optional `Site Kit`) |
| **AI Article Writer (`$0` Stack)** | Context-aware drafting (`Domain`, `Niche`, `Region`, `Author`), `3+` real Owner Facts floor, up to `50` secondary/PASF keywords, dynamic `Q0` year (`2027`), `8–10` FAQs, localized TOC, `Clean Em-Dashes`, `[VERIFY]`/`[ADD YOUR OWN]` publish lock, idempotent draft save + refresh recovery, failover `cerebras → groq → openrouter → gemini`, **one shared `25s` deadline** |
| **AI Scanner & Humanizer** | Offline Stylometry, `4` free Browser ONNX RoBERTa models, optional Google Colab 3-Model API (`uask-ai-detector/`), chunked rewriter with number/price/date/URL/polarity protection |
| **Original Contribution Checker** | `Q01–Q60` adaptive editorial bank in Gutenberg & Classic Editor (`Check Now`), duplicate/stale/unit checks, integrated directly into AdSense Readiness scoring |
| **Media, Watermark & Charts** | Reversible domain watermark (`Preview` / `Apply` / `Regenerate` / `Undo` with HTTP `409` live-reference lock), restricted stock blocking, atomic metadata, precision accessible Chart Builder (`0.004`, `1,400`, `<details><table>`) |
| **Technical SEO, AIO & GEO** | `/ads.txt`, `/llms.txt` (`30` recent posts), `robots.txt`, JSON-LD (`Organization`, `WebSite`, `BlogPosting`, `BreadcrumbList`, optional `FAQPage`), OpenGraph/Twitter Cards, `noindex` thin/author archives, `301` orphan attachments, IndexNow + WebSub, opt-in Auto-WebP (`>100 KB → ≤1200px`, `100 KB` target) & Auto-ALT |
| **AdSense Readiness & DeepScan** | `30–42` articles × `≥1,400` words strategy (`15`-article check strictly `ADVISORY`), P3 contribution enforcement, valid `N/A` handling, hard false-`100%` caps, WP-Cron background DeepScan, Content Ops staggered publishing & merge with verified rollback snapshots |
| **Temporary `Update Check`** | Scans sites upgraded from old versions (theme mismatch, legacy MU, missing SEO/CMP/Design v3 keys, trust pages, leftover `[VERIFY]`, Site Kit coexistence, orphan cron), snapshot-backed 1-click fixes & safe-delete guarantee (auto-removed in Stage 2) |
| **3-Stage Safe Cleanup** | Stage 1 (Wizard/Blueprints: `11` paths) → Stage 2 (Lean Runtime: `27` paths, keeps Contact Form/Inbox & runtime) → Stage 3 (Standalone `uask-runtime.php` MU plugin: **`85,380` B**), plus config snapshot export/restore & offline multi-site signature comparison (P11) |

---

## Hard Safety Locks (Enforced on Every Build)

- `UASK_AI_Writer::default_api_keys()` is **empty** — zero API keys bundled in code, ZIPs, or Git.
- `cookie_notice = 0`, `use_google_cmp = 1` (Official Google AdSense CMP only — no duplicate banners).
- `show_hero = 0`, `auto_webp_upload = 0`, `auto_image_alt = 0`, `enable_faq_schema = 0` by default.
- `15`-article depth check stays strictly `ADVISORY`.
- Hard `100%` readiness cap blocks misleading scores whenever critical/stale/unknown/missing-evidence issues exist.
- `assets/admin.css` SHA-256 locked (`6c07ca1298090f95fa546cb03cfc41bf39f026da536491d8effa97cce21c56d2`).

---

## Quick Start

1. Download **`FINAL-v3.2.8/01-install-wordpress/universal-adsense-kit-v2.zip`** (theme bundled inside) or `development/dist/universal-adsense-kit-v2.zip`.
2. In WordPress: **Plugins → Add New → Upload Plugin → Activate** (requires WP `6.0+`, PHP `7.4+`).
3. Follow all **6 Setup Wizard steps** (or open [`GUIDE.html`](GUIDE.html) for screenshots and every option).
4. Add your own free AI keys in **Universal Kit → AI & Detector APIs**.
5. Optional: host [`development/uask-ai-detector/`](development/uask-ai-detector/) on Google Colab / FastAPI for the 3-Model AI Detector (`Desklib v1.01` + `RADAR-Vicuna-7B` + `CoAI RoBERTa v2`).

---

## Repository Structure

```text
├── FINAL-v3.2.8/           # Ready-to-use verified staging/team package (SHA256SUMS.txt)
├── GUIDE.html              # Complete Roman Urdu visual documentation (5 screenshots)
├── README.md               # Project overview & quick start (this file)
├── .gitignore              # Git ignore rules (kept at root for Git)
└── development/            # All source, tests, build, dist, Colab & archive data
    ├── src/                # Plugin & bundled AdVantage Press theme source (v3.2.8)
    ├── tests/              # Smoke, multilingual, fault-injection & WP test suites
    ├── dist/               # Latest ZIP, GUIDE.html & OPERATIONS-GUIDE.md
    ├── uask-ai-detector/   # Optional Google Colab / FastAPI 3-Model AI Detector
    ├── version-control/    # Archived older versions (v2.0 → v3.2.6) + Git bundles
    └── build-zips.php      # Run: php development/build-zips.php
```

---

## Build & Local Verification

```powershell
php -l development/build-zips.php
php development/build-zips.php
php -n -d zend.assertions=1 -d assert.exception=1 development/tests/ml-no-mbstring.php
php -d zend.assertions=1 -d assert.exception=1 development/tests/smoke-test.php
php -d zend.assertions=1 -d assert.exception=1 development/tests/v327-reliability.php
```

**Verified `v3.2.8` Release Artifacts**

| Artifact | Size | SHA-256 |
|---|---|---|
| `dist/universal-adsense-kit-v2.zip` | `536,444` B | `83e02ca28fe466e3fe0ed1e2ed12be831deb547fcab703200d4b5ab599f6f4cb` |
| `bundled/advantage-press.zip` | `59,225` B | `f31afa3107c1ca9ee43fc3346647eea86dcbdbe9cd476609ac5344d3059ca1db` |
| `uask-runtime.php` (Stage 3 MU) | `85,380` B | `5ec6c1d4c139914e353c23ece9bd7f8b017ecf8aad9313c935ce01ae8bfe6257` |

- **MU Headroom:** `4,620` B under strict `90,000` B · `17,020` B under hard `102,400` B (`Stage 1: 11`, `Stage 2: 27`).
- **Verification:** `72/72` PHP · `5/5` JS · `PHP 7.4` **static token audit** `51/51` (`0` issues — actual PHP `7.4` runtime pending staging) · `14/14` WordPress + MariaDB suites · `18/18` Chrome E2E · Classic Editor E2E (`0` page errors).

---

## Author & Links

- **Author:** Abid Ali — [abidalidev.com](https://abidalidev.com)
- **GitHub:** [abidalidevv/universal-Adsense-kit](https://github.com/abidalidevv/universal-Adsense-kit)
- **Disclaimer:** Local automated checks measure technical readiness only and cannot guarantee Google AdSense approval. Always run a real staging site check ([`development/dist/OPERATIONS-GUIDE.md`](development/dist/OPERATIONS-GUIDE.md)) before rolling out to live domains.
