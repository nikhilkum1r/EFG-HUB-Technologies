# EFG-HUB Technologies — Incident Report, Verification Warning & Sanitized Technical Archive

![Status: Incident Archive](https://img.shields.io/badge/Status-Incident%20Archive-red)
![Stack: Laravel 13 + Vue 3.5](https://img.shields.io/badge/Stack-Laravel%2013%20%7C%20Vue%203.5%20%7C%20Tailwind%204-0b2545)
![Secrets: Redacted](https://img.shields.io/badge/Secrets-Excluded%20%26%20Redacted-0f766e)
![Purpose: Public Warning & Transparency](https://img.shields.io/badge/Purpose-Transparency%20%26%20Warning-informational)

> **Important Public Notice & Entity Clarification:**
> - **EFG-HUB Technologies** (`https://efghub.ae/`) [[1]](#ref-1) is documented here strictly based on the author's **first-hand experience** of being contacted to perform urgent cyberattack-response and deployment work that turned out to be a scam/impersonation trap involving a banking-style UI and third-party brand concerns.
> - **UBS Group AG** (`https://en.wikipedia.org/wiki/UBS`) [[3]](#ref-3) is **not** affiliated with this repository or with EFG-HUB Technologies. UBS is a legitimate Swiss multinational bank and financial services institution headquartered in Zürich and Basel, Switzerland [[3]](#ref-3)[[4]](#ref-4). Its name, logo, and trademarks appear to have been referenced/imitated without authorization prior to cleanup; UBS itself warns the public against impersonation, phishing, and cloned websites [[5]](#ref-5)[[6]](#ref-6).
> - **No live credentials, API keys, private SSH keys, personal server IPs, or encrypted customer/KYC files** are included in this repository. See [Security Redactions & Exclusions](#10-security-redactions--exclusions).

---

## Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Personal Statement & Sincere Apology](#2-personal-statement--sincere-apology)
3. [Incident Account & Timeline](#3-incident-account--timeline)
4. [Parties & Public Background (Cited)](#4-parties--public-background-cited)
5. [Evidence Verified Inside This Repository](#5-evidence-verified-inside-this-repository)
6. [Complete Technical Documentation of the Codebase](#6-complete-technical-documentation-of-the-codebase)
7. [Deployment Bundles & Hardening Summary](#7-deployment-bundles--hardening-summary)
8. [Cloudflare & Oracle Cloud (OCI) Policy Context](#8-cloudflare--oracle-cloud-oci-policy-context)
9. [Lessons Learned & Developer Verification Checklist](#9-lessons-learned--developer-verification-checklist)
10. [Security Redactions & Exclusions](#10-security-redactions--exclusions)
11. [Citations & References](#11-citations--references)

---

## 1. Executive Summary

This public repository serves two purposes:

1. **Full transparency and public warning:** Documenting how **EFG-HUB Technologies** (`https://efghub.ae/`) [[1]](#ref-1) pulled the author into working urgently without upfront verification or payment under a claimed "cyberattack" emergency, resulting in deployment of a banking-style web platform onto the **author's own Oracle Cloud (OCI) server and Cloudflare account** (both registered in the author's own name). Shortly after requesting payment for the completed work, notices were received relating to **Cloudflare** and **Oracle Cloud (OCI)** flagging that the UI and naming implicated another company (**UBS** [[3]](#ref-3)). Independent research confirmed that this was a scam/impersonation situation in which the author was tricked into doing unpaid technical work and bearing the compliance and reputational risk on personal infrastructure.
2. **Preserved technical archive:** Publishing the sanitized Laravel 13 + Vue 3.5 source code ([`app/`](app/)), deployment templates ([`app/deploy/`](app/deploy/)), project phase documentation ([`app/docs/`](app/docs/)), and functional blueprint PDFs ([`docs/blueprints/`](docs/blueprints/)), along with an auditable file inventory ([`docs/EVIDENCE_INVENTORY.md`](docs/EVIDENCE_INVENTORY.md)).

### At a Glance

| Item | Summary |
|---|---|
| **Subject Entity** | EFG-HUB Technologies (`https://efghub.ae/`) [[1]](#ref-1)[[2]](#ref-2) |
| **Reported WhatsApp Numbers** | `+971 50 813 4003` (EFG-HUB Technologies Business) & `+971 56 653 2000` (EFG Business) [[12]](#ref-12)[[13]](#ref-13) |
| **Source-Code Sender Email** | `efgambe@gmail.com` (sent `efghub.zip`, 98 MB, via WeTransfer on `25 Dec 2026, 22:05`) [[14]](#ref-14) |
| **Legitimate Brand Implicated** | UBS Group AG (`https://en.wikipedia.org/wiki/UBS`) [[3]](#ref-3) — unaffiliated trademark owner |
| **Infrastructure Impacted** | Author's **personal** Oracle Cloud (OCI) instance & **personal** Cloudflare account (registered in the author's own name) |
| **Pre-Work Payment / Verification** | None — author began emergency work immediately without charging any rupees or verifying client/trademark ownership |
| **Estimated Value of Unpaid Work** | **USD $3,000** *(estimated value of technical work delivered without upfront payment or signed agreement — unpaid)* |
| **Verified Source Dates** | Project docs & git commits span `2026-12-02` to `2026-12-27` (see [Timeline](#3-incident-account--timeline)) |
| **Application Stack** | Laravel 13 · PHP `^8.3` / 8.4 · Vue 3.5 SPA · Blade Admin · Tailwind CSS 4 · Sanctum · Spatie Permission · Pest 5 |
| **Repo Size (Tracked)** | 680 tracked files (built `app/public/build/`, `vendor/`, `node_modules/`, secrets & encrypted KYC excluded) |

---

## 2. Personal Statement & Sincere Apology

I want to be completely honest and take responsibility for my own mistakes in this situation.

**Both the Cloudflare account and the Oracle Cloud (OCI) account used when deploying this project were my own personal accounts, registered under my own name.**

When I was contacted with an urgent claim that a website was under a cyberattack, I acted purely out of urgency and a desire to help fix the problem quickly:

- I **did not verify** the company's legal ownership of the platform, domain, or branding before opening the codebase.
- I **did not ask for any rupees or upfront payment** before starting technical cleanup, hardening, and deployment work — delivering an estimated **USD $3,000** worth of unpaid technical work.
- I **did not review** the full brand/trademark history of the UI and domain before putting the site onto my own cloud server and Cloudflare account.

When I later requested payment after getting the website running properly, and then received warnings/messages tied to **Cloudflare** and **Oracle Cloud (OCI)** flagging that the UI and naming resembled/belonged to **UBS** [[3]](#ref-3), I researched the situation and realized I had been tricked into working for a scam — and worse, I had placed my own name, my own Cloudflare account, and my own Oracle Cloud account at risk.

**I am truly sorry, and I feel very bad about myself for letting this happen.** I should have stopped, asked hard questions, verified the business identity and trademark clearance, and refused to deploy anything on my personal accounts. I am publishing this archive transparently so that:

- There is a clear, verifiable public record showing I was misled into performing technical remediation/deployment work rather than intending to imitate UBS or harm any user.
- Other freelancers, developers, and DevOps engineers can learn from my mistake and avoid falling into the same "urgent cyberattack" trap.

---

## 3. Incident Account & Timeline

> **Verification Note:** Exact dates derived from repository files and git history are stated as verified facts. Where external chat messages, payment requests, or Cloudflare/Oracle notice emails live outside this repository, clean `[TO BE UPDATED]` placeholders are used rather than inventing details.

### Incident Flow

```mermaid
flowchart TD
    A["1. Urgent Contact: Claimed 'Cyberattack' on Website<br/>(EFG-HUB Technologies — efghub.ae)"] --> B["2. No Verification & No Upfront Payment<br/>Author starts remediation immediately without asking for any rupees"]
    B --> C["3. Code Cleanup, Containerization & Deployment<br/>Deployed on author's OWN Oracle Cloud (OCI) server & Cloudflare account"]
    C --> D["4. Website Running Normally<br/>Author completes work and requests payment"]
    D --> E["5. Messages / Warnings via Cloudflare & Oracle Cloud<br/>UI and name flagged as belonging to another company (UBS)"]
    E --> F["6. Independent Research Conducted<br/>Confirmed UBS is a real Swiss bank & this was a scam/impersonation trap"]
    F --> G["7. Full Disclosure & Public Warning<br/>Sanitized archive published; personal credentials & server IP redacted"]
```

### Step-by-Step Account

1. **Initial Contact (Urgent "Cyberattack" / Domain Restriction Claim):**
   - Contacted on WhatsApp Business by **`+971 50 813 4003`** (profile name *EFG-HUB Technologies*, website `https://efghub.ae/`, address *Abraj Al Mamzar block A*, joined October 2026) [[1]](#ref-1)[[12]](#ref-12).
   - Opening message received verbatim:
     > *"Dear Team, Greetings from EFG-HUB Technologies. We are currently looking for a professional and reliable agency with combined expertise in website development, cybersecurity and domain protection for a potential long-term collaboration. We have an ongoing website development project that our current developer has been unable to complete. We have the existing source code, but the developer has reported that our domain is experiencing certain restrictions, preventing the website from going live. Our immediate priorities are as follows:"* [[12]](#ref-12)
   - Follow-up contact also arrived on WhatsApp Business from **`+971 56 653 2000`** (display name *EFG*, joined August 2025) stating *"My husband asks me to chat with you"* / *"About the website"* (Saturday, 11:41 pm, followed by a voice note) [[13]](#ref-13).
   - `[TO BE UPDATED — exact calendar dates of first message and follow-up]`
2. **Immediate Unverified Work (Zero Upfront Fee):** `[TO BE UPDATED — exact start date]`
   - Trusting the urgency of the claim, the author did not conduct due diligence, did not check legal trademark clearance, and did not ask for any rupees or advance payment before beginning work.
3. **Code Assessment & Deployment on Personal Infrastructure:** `2026-12-25` (`22:05`) – `2026-12-27` (verified from WeTransfer email & workspace timestamps)
   - Source code archive **`efghub.zip`** (`98 MB`, note: `"Source code"`) was received via WeTransfer from **`efgambe@gmail.com`** on **Friday, 25 December 2026 at 22:05** (TLS signed by `wetransfer.com`; expired `26 December 2026`) [[14]](#ref-14).
   - The author worked on the provided Laravel 13 banking-style source code, built Docker/Nginx reverse-proxy configs ([`app/deploy/oci/`](app/deploy/oci/) and [`app/deploy/aws/`](app/deploy/aws/)), added reverse-proxy trust hardening ([`app/bootstrap/app.php`](app/bootstrap/app.php)), and deployed the application using the **author's own Oracle Cloud (OCI) server and Cloudflare account** registered in the author's name.
4. **Site Running & Payment Requested:** `[TO BE UPDATED — exact date]`
   - After deployment, the website operated normally. The estimated value of the completed technical work was **USD $3,000** (delivered without any upfront deposit or signed agreement and left unpaid). When the author subsequently requested payment, issues suddenly surfaced.
5. **Cloudflare & Oracle Cloud (OCI) Notices:** `[TO BE UPDATED — exact notice date(s), ticket/case ID(s), and redacted excerpt]`
   - The author received messages/warnings regarding **Cloudflare** and **Oracle Cloud (OCI)** stating that the website's UI and naming corresponded to an existing third-party company (**UBS** [[3]](#ref-3)). Because both accounts were registered in the author's own name, the compliance and suspension risk landed directly on the author.
6. **Post-Incident Research & Realization:**
   - Researching the name, UI, and internal codebase clues revealed that **UBS Group AG** [[3]](#ref-3) is a major, legitimate Swiss banking institution with strict anti-phishing and trademark protections [[5]](#ref-5)[[6]](#ref-6), and that the author had been tricked into supporting a scam operation without compensation.
7. **Public Documentation & Redaction:** `2026-12-31`
   - This repository was assembled from the sanitized codebase and documents, removing all live secrets, encrypted customer/KYC artifacts, oversized duplicate archives, and personal server identifiers so the incident can be documented safely and transparently.

### Verified Internal Repository Chronology

| Date | Verified Milestone (from repo docs & git history) | Source |
|---|---|---|
| `2026-12-02` | Project documentation created; Vue 3.5 + Blade stack chosen | [`app/docs/README.md`](app/docs/README.md) |
| `2026-12-03` | Packages installed; **three UBS reference URLs** studied for layout/flow (documented in `design-concept.md`) | [`app/docs/phase-01-discovery-architecture.md`](app/docs/phase-01-discovery-architecture.md), [`app/docs/reference/design-concept.md`](app/docs/reference/design-concept.md) |
| `2026-12-03` | Phase 02 Foundation completed (separate `web` and `admin` guards, Spatie permissions) | [`app/docs/phase-02-foundation.md`](app/docs/phase-02-foundation.md) |
| `2026-12-04` | Phase 03 Public Website & PWA completed | [`app/docs/phase-03-public-website-pwa.md`](app/docs/phase-03-public-website-pwa.md) |
| `2026-12-05` | Phase 04 Account Opening, KYC & e-signature completed; Phase 06 merged | [`app/docs/README.md`](app/docs/README.md) |
| `2026-12-13` | Phase 07 Application Review & Account Activation completed; `DECIMAL(20,4)` chosen | [`app/docs/README.md`](app/docs/README.md) |
| `2026-12-19` | Banking Back-Office Blueprint V2 and Final Master Blueprint V3 issued (explicitly marked generic reference models, not any named bank) | [`docs/blueprints/`](docs/blueprints/) |
| `2026-12-25 22:05` | `efghub.zip` (`98 MB`, note: *"Source code"*) delivered via WeTransfer from **`efgambe@gmail.com`** (expires `2026-12-26`) | [[14]](#ref-14) |
| `2026-12-25` – `2026-12-27` | Source archive unpacked; Docker/Nginx deployment bundles (`oci`, `aws`), proxy hardening, media URL fix, and non-red palette updates created | [`app/deploy/`](app/deploy/), [`app/bootstrap/app.php`](app/bootstrap/app.php), [`app/resources/css/app.css`](app/resources/css/app.css) |

---

## 4. Parties & Public Background (Cited)

### 4.1 EFG-HUB Technologies (Reported Contact Entity)

- **Official Websites Listed:** `https://efghub.ae/` [[1]](#ref-1) and `https://efghubtech.com/` [[2]](#ref-2).
- **WhatsApp Business Contact Numbers Documented in Screenshots:**

| WhatsApp Number | Display / Profile Details | Join Date | Website / Address Listed | Category & Observed Message | Source |
|---|---|---|---|---|---|
| **`+971 50 813 4003`** | Business account — *"Welcome to EFG-HUB Technologies!"* | October, 2026 | `https://efghub.ae/` · `Abraj Al Mamzar block A` | *Vehicle, aircraft and boat · Travel and transport · Other business* — Opening message claimed existing source code had domain restrictions preventing go-live and requested urgent website/cybersecurity help. | [[1]](#ref-1)[[12]](#ref-12) |
| **`+971 56 653 2000`** | Business account — display name **`EFG`** | August, 2025 | Not listed on profile | *Product/service* — Saturday 11:41 pm messages: *"Hi how are you I hope you're doing well"* / *"My husband asks me to chat with you"* / *"About the website"*, followed by a voice note. | [[13]](#ref-13) |

#### Archived WhatsApp Business Screenshots (Sidebar & Thumbnails Redacted)

| `+971 50 813 4003` — EFG-HUB Technologies (`https://efghub.ae/`) | `+971 56 653 2000` — EFG |
|---|---|
| ![WhatsApp Business +971 50 813 4003 — EFG-HUB Technologies](assets/evidence/whatsapp-efghub-971508134003.jpg) | ![WhatsApp Business +971 56 653 2000 — EFG](assets/evidence/whatsapp-efg-971566532000.jpg) |

#### Archived Source-Code Delivery Email (WeTransfer — `efgambe@gmail.com`, `25 Dec 2026, 22:05`)

| Verified Email Headers (`to:` & Download Link Redacted) | Email Body (`efghub.zip` — 98 MB, *"Source code"*) |
|---|---|
| ![WeTransfer headers from efgambe@gmail.com](assets/evidence/wetransfer-efgambe-headers.jpg) | ![WeTransfer body from efgambe@gmail.com](assets/evidence/wetransfer-efgambe-body.png) |

- **Public Description:** Presents itself as a multi-division business ecosystem and digital integration enterprise headquartered in Dubai, United Arab Emirates (Office 206, Abraj Al Mamzar Building, Block A, Al Ittihad Road, Dubai, UAE), listing divisions including AI/Cybersecurity, Technical Solutions, Corporate Services, Logistics, Training, Vision & Media, Afro Market, and Automotive [[1]](#ref-1)[[2]](#ref-2)[[9]](#ref-9).
- **Independent Verification Portals:** Anyone evaluating claims or trade licenses from a Dubai-based entity should independently verify active registration details on the official **Invest in Dubai** portal (`https://app.invest.dubai.ae/`) [[10]](#ref-10) and the UAE Ministry of Economy **National Economic Register** (`https://www.economy.gov.ae/`) [[11]](#ref-11).
- **Author's Experience Summary:** Despite the polished corporate branding and urgent cyberattack claim, the engagement resulted in unverified, unpaid work that exposed the author's own Cloudflare and Oracle Cloud accounts to third-party banking brand/UI complaints. The author considers this engagement a scam and warns other developers to independently verify everything before engaging.

### 4.2 UBS Group AG (Legitimate Third-Party Brand Implicated)

- **Official Reference:** Wikipedia — UBS (`https://en.wikipedia.org/wiki/UBS`) [[3]](#ref-3) and official website (`https://www.ubs.com/`) [[4]](#ref-4).
- **Key Verified Facts:**
  - **UBS Group AG** is a Swiss multinational investment bank and financial services company, and the largest banking institution in Switzerland [[3]](#ref-3).
  - **Dual Headquarters:** Zürich (`Bahnhofstrasse 45, CH-8001`) and Basel (`Aeschenvorstadt 1, CH-4051`), Switzerland [[3]](#ref-3)[[4]](#ref-4).
  - **Formation:** Modern UBS was formed on **29 June 1998** through the merger of the Union Bank of Switzerland (founded 1862) and the Swiss Bank Corporation (founded 1854) [[3]](#ref-3)[[4]](#ref-4).
  - **Anti-Fraud & Impersonation Warnings:** UBS explicitly warns that criminals exploit its name, logo, and trademarks to construct fake websites and phishing schemes [[5]](#ref-5)[[6]](#ref-6). UBS states it **never** asks for login credentials, PINs, or passwords via unsolicited messages, and does not send direct login hyperlinks by email [[5]](#ref-5).
  - **Relevance to This Incident:** Nothing in this repository is authorized by, affiliated with, or endorsed by UBS Group AG.

---

## 5. Evidence Verified Inside This Repository

Even inside the project's own files, multiple verifiable indicators prove there was an ongoing **UBS brand/trademark conflict** — despite MOU rules claiming UBS identity was prohibited:

| # | Evidence Artifact | Exact Verified Observation | Significance |
|---|---|---|---|
| **1** | [`app/docs/README.md`](app/docs/README.md) (Lines 42–46) | States: *"No UBS name, logo, trademark or look-alike design is used anywhere (MOU §3.2, §8.5)."* Marks Decision **D1** (*"Client brand name, logo, colours and production domain (not UBS)"*) as **Open**. | Confirms production branding and domain were **never legally cleared** prior to handover. |
| **2** | [`app/docs/reference/design-concept.md`](app/docs/reference/design-concept.md) (Lines 1–18) | Logs: *"Studied: 2026-12-03 · Pages: the three reference URLs the client sent (UBS private-clients sustainability page, private-banking page, corporate business-account apply flow)..."* | Directly confirms the client supplied **UBS web pages as design references**. |
| **3** | [`app/.github/workflows/deploy.yml`](app/.github/workflows/deploy.yml) (Lines 65, 75) | Previously targeted server path `/var/www/ubsonlinebanking/` in the upstream commit before being updated locally to `/var/www/efghub/`. | Reveals the original project deployment directory explicitly bore the **`ubsonlinebanking`** name. |
| **4** | [`app/resources/css/app.css`](app/resources/css/app.css) (Lines 22–24, 48–57) | Contains comment: *"PLACEHOLDER brand colours until the client confirms its identity (decision D1). Deliberately not red (no UBS look)."* Original red tokens (`#c0262d`, `#7f1d22`, `#ef4444`) were replaced with navy/teal (`#0b2545`, `#0f766e`). | Proves earlier UI iterations used UBS-like red accents before manual neutralization. |
| **5** | [`app/tests/Feature/Seeders/CmsSeederTest.php`](app/tests/Feature/Seeders/CmsSeederTest.php) (Lines 35–44) | Includes explicit automated Pest test: `it('never mentions UBS in the seeded content')`. | Demonstrates developers actively had to guard against UBS terms leaking into content. |
| **6** | [`app/deploy/aws/.env.aws.example`](app/deploy/aws/.env.aws.example) (Lines 8, 22, 52) | Uses `REPLACE_WITH_NON_UBS_DOMAIN` placeholders for `APP_URL`, `SANCTUM_STATEFUL_DOMAINS`, and `MAIL_FROM_ADDRESS`. | Reinforces that a cleared, non-UBS domain remained unresolved at deployment time. |
| **7** | [`docs/blueprints/*.pdf`](docs/blueprints/) (Page 1 of each PDF) | All three blueprint PDFs explicitly state: *"Generic reference model for a properly licensed financial institution. Not UBS proprietary documentation"* / *"Not the proprietary documentation of any named bank."* and *"Software cannot create, custody or move real money."* | Confirms the blueprints were generic reference specifications — **not** proof of banking licensing or authorization. |
| **8** | External root logo image (omitted from public repo) | A standalone image file shared in the workspace depicted the **UBS three-keys symbol and red wordmark**. Excluded from this public repository to avoid publishing a third-party trademark; logged in [`docs/EVIDENCE_INVENTORY.md`](docs/EVIDENCE_INVENTORY.md). | Strong indicator of brand-impersonation risk alongside the UBS reference URLs and `ubsonlinebanking` path. |

---

## 6. Complete Technical Documentation of the Codebase

### 6.1 Technology Stack (Verified from `composer.json` & `package.json`)

| Layer | Technology / Package | Version | Purpose |
|---|---|---|---|
| **Backend Framework** | Laravel Framework | `^13.17` | Core MVC, routing, auth, queues, Sanctum API |
| **Runtime** | PHP | `^8.3` (Docker / docs target 8.4) | Server execution |
| **Public Site & Customer Portal (PWA)** | Vue 3 + Vue Router + Pinia + Axios | `vue ^3.5.46`, `vue-router ^4.6.5`, `pinia ^3.0.4`, `axios ^1.21.1` | Single-page application served from `resources/js/` |
| **Build & Styling** | Vite + Tailwind CSS 4 | `vite ^8.0.0`, `tailwindcss ^4.0.0` | Dual entry build (`app.js` + `admin.js`) |
| **Admin Portal** | Laravel Blade + Yajra DataTables | `yajra/laravel-datatables ^13.0` | Role-gated back-office interface |
| **Auth & Security** | Laravel Sanctum + Laravel Passkeys + Spatie Permission | `sanctum ^4.0`, `passkeys ^0.3.0`, `permission ^8.5` | Separate `web` (SPA cookie) & `admin` guards + WebAuthn passkeys + RBAC |
| **KYC Selfie & PDFs** | MediaPipe Tasks Vision + DomPDF + BaconQrCode | `@mediapipe/tasks-vision ^1.3.0`, `dompdf ^3.1`, `bacon-qr-code ^3.1` | Client-side selfie guide (WASM), PDF statements/agreements, MFA QR |
| **UI Utilities** | FontAwesome, Flatpickr, iziToast, SweetAlert2, Ziggy | See [`app/package.json`](app/package.json) | Icons, date pickers, notifications, route helpers |
| **Testing & Quality** | Pest + Pint | `pestphp/pest ^5.3`, `laravel/pint ^1.27` | Feature/unit test suite & code formatting |

### 6.2 Verified Repository Metrics

| Metric | Count | Location |
|---|---|---|
| PHP application classes | `229` | [`app/app/`](app/app/) |
| Database migrations | `37` | [`app/database/migrations/`](app/database/migrations/) |
| Database seeders | `6` | [`app/database/seeders/`](app/database/seeders/) |
| Vue / JavaScript files | `119` | [`app/resources/js/`](app/resources/js/) |
| Blade templates | `96` | [`app/resources/views/`](app/resources/views/) |
| Pest test files | `47` | [`app/tests/`](app/tests/) |
| Route files | `4` (`web.php`, `api.php`, `admin.php`, `console.php`) | [`app/routes/`](app/routes/) |
| Project documentation files | `22` Markdown files | [`app/docs/`](app/docs/) |
| Blueprint PDFs (archived) | `3` readable PDFs | [`docs/blueprints/`](docs/blueprints/) |
| Total tracked files | `680` (`app/public/build/` gitignored; rebuilt via `npm run build`) | Repository root |

### 6.3 System Architecture

```mermaid
flowchart LR
    Visitor["Public Visitor / Customer Browser (PWA)"] -->|HTTPS| CF["Cloudflare DNS / Proxy / Tunnel"]
    CF --> Nginx["Reverse Proxy (Nginx, TLS & Real-IP)"]
    Nginx --> Web["App Container: Nginx + PHP-FPM (Laravel 13)"]

    subgraph Platform["Sanitized Platform (app/)"]
        Web --> SPA["Vue 3.5 SPA (/individual, /corporate, /api/v1)"]
        Web --> Admin["Blade Admin Portal (/admin-login, /admin/*)"]
        SPA --> Sanctum["Sanctum Cookie Auth (web guard)"]
        Admin --> AdminGuard["Admin Guard + Spatie RBAC + Audit Middleware"]
        Sanctum --> Services["Application, KYC, Deposit, Account & Ledger Services"]
        AdminGuard --> Services
        Services --> DB[("SQLite / MariaDB 11.4<br/>DECIMAL(20,4) Ledger")]
        Services --> Priv["Private Disk (Encrypted KYC Files — Excluded from Repo)"]
    end
```

### 6.4 Key Design Rules Documented in `app/docs/README.md`

- **Dual auth guards:** Customer `web` guard (`users` table + Sanctum cookies) and staff `admin` guard (`admins` table at `/admin-login`, never authenticates on `/api/v1`).
- **Fixed-precision accounting:** `DECIMAL(20,4)` database columns (no floats), immutable posted journal entries corrected only via reversals/adjustments.
- **No direct customer money movement:** No withdrawal, external transfer, or customer-to-customer transfer endpoints exist for customers.
- **Manual bank-statement reconciliation:** No live bank API integration; deposits require staff verification against bank statements.
- **Encrypted private storage:** KYC documents, selfies, and signatures belong on `storage/app/private`, never under `public/`. *(All real/test encrypted files are excluded from this repository.)*

### 6.5 Phase Completion Status (Verbatim from [`app/docs/README.md`](app/docs/README.md))

| Phase | Title | Milestone | Recorded Status | Completed |
|---|---|---|---|---|
| 01 | Discovery, architecture & database design | M1 | Not started | — |
| 02 | Foundation: auth guards, roles, audit log | M2 | Done | 2026-12-03 |
| 03 | Public website & PWA | M2 | Done | 2026-12-04 |
| 04 | Online account opening: registration, application, KYC & e-signature | M2 | Done | 2026-12-05 |
| 05 | Passkeys & active sessions | M2 | In progress | — |
| 06 | KYC documents, selfie & e-signature | M2 | Merged into 04 & 07 | 2026-12-05 |
| 07 | Application review & account activation | M3 | Done | 2026-12-13 |
| 08 | Financial ledger & accounts | M3 | In progress | — |
| 09 | Deposits & reconciliation | M3 | In progress | — |
| 10 | Customer dashboard, statements & notifications | M3 | In progress | — |
| 11 | Admin portal modules & reports | M3 | Not started | — |
| 12 | Security hardening, backups & monitoring | M4 | Not started | — |
| 13 | Testing, deployment & handover | M4 | Not started | — |

### 6.6 Local Inspection & Test Commands (Offline / Read-Only Reference)

> **Warning:** Do **not** deploy this code publicly under any third-party trademark or banking brand. Commands below are strictly for local auditing/testing:

```bash
cd app
cp .env.example .env
composer install
php artisan key:generate
npm ci --ignore-scripts
npm run build
php artisan test
```

---

## 7. Deployment Bundles & Hardening Summary

| Path | Description | Sanitization Applied |
|---|---|---|
| [`app/deploy/oci/`](app/deploy/oci/) | 10-file Docker Compose bundle (`Dockerfile`, `docker-compose.yml`, `deploy.sh`, `nginx-app.conf`, `nginx-proxy-snippet.conf`, `nginx-shared-full.conf`, `php.ini`, `php-fpm.conf`, `.env.oci.example`, `README.md`) | **Personal server IP, SSH key path, staging nip.io domain, and unrelated co-hosted app name all replaced with placeholders** (`<SERVER_IP>`, `<SSH_KEY_PATH>`, `<STAGING_DOMAIN>`, `<CO_HOSTED_APP>`). |
| [`app/deploy/aws/`](app/deploy/aws/) | 7-file AWS EC2 Docker Compose bundle (`Dockerfile`, `docker-compose.yml`, `deploy.sh`, `nginx-app.conf`, `php.ini`, `php-fpm.conf`, `.env.aws.example`) | Template-only (`REPLACE_WITH_NON_UBS_DOMAIN`, `REPLACE_WITH_*`). No live AWS credentials included. |
| [`app/bootstrap/app.php`](app/bootstrap/app.php) | Explicit `TRUSTED_PROXIES` middleware handling `X-Forwarded-For/Host/Port/Proto` | Clean source code; no secrets. |
| [`app/app/Models/Media.php`](app/app/Models/Media.php) | Request-host-relative public storage URL resolver (fixes stale `APP_URL` / tunnel URL bugs) | Tested by [`app/tests/Feature/Api/CmsApiTest.php`](app/tests/Feature/Api/CmsApiTest.php). |
| [`app/.dockerignore`](app/.dockerignore) | Strictly excludes `.env*`, SQLite DBs, encrypted KYC files, logs, `vendor/`, `node_modules/` | Clean config file. |

---

## 8. Cloudflare & Oracle Cloud (OCI) Policy Context

Because **both the Cloudflare account and the Oracle Cloud (OCI) account belonged to the author personally**, any abuse or brand-impersonation complaint directly jeopardizes the author's own accounts:

1. **Cloudflare Abuse & Trademark Handling:**
   - Cloudflare operates a centralized abuse portal at **`https://abuse.cloudflare.com/`** [[7]](#ref-7).
   - For **phishing/deception**, Cloudflare can place warning interstitials in front of URLs and notify the origin host/account owner to remediate immediately [[7]](#ref-7).
   - For **trademark infringement**, Cloudflare forwards complaints to the underlying hosting provider and/or site operator because it acts primarily as a reverse-proxy/CDN/DNS provider [[7]](#ref-7).
2. **Oracle Cloud Infrastructure (OCI) Acceptable Use Policy:**
   - Under the **Oracle Cloud Services Agreement (OCSA)** [[8]](#ref-8), tenants are strictly prohibited from using OCI compute, storage, or networking for **fraud, deception, phishing, or intellectual-property/trademark infringement** [[8]](#ref-8).
   - Reported instances or tenants can face immediate network suspension, instance shutdown, or **permanent account termination** without advance notice [[8]](#ref-8).

**Key takeaway:** Never host or proxy an unverified third party's banking/fintech UI through your personal Cloudflare or cloud provider account.

---

## 9. Lessons Learned & Developer Verification Checklist

> **Golden Rule — Urgency Is NOT Verification:**
> If **anyone** calls or messages asking for *"urgent work"* or claiming an *"emergency cyberattack,"* **first verify everything, then start work** — never the other way around. This single mistake cost me an estimated **USD $3,000** in unpaid work and put my own Cloudflare and Oracle Cloud accounts at risk.

### 9.1 Core Lessons Learned: What This Incident Taught Me

1. **Phone / Call Urgency Is a Red Flag, Not Proof:**
   - Scammers rely on urgent calls, "cyberattack" claims, and emotional pressure so you rush in without asking basic questions. Treat unexpected urgency as a reason to **slow down and verify**, never to skip verification.
2. **Never Do USD $3,000 Worth of Work Without a Deposit & Contract:**
   - The estimated value of the work completed here was **USD $3,000**, yet I started immediately without charging a single rupee upfront or securing a signed written agreement. Without a clear scope, written authorization, and milestone deposit, you have zero protection for your time, money, or legal exposure.
3. **Verify Client Identity, Domain & Trademarks Before Opening Code:**
   - Before writing or fixing a single line, verify the business license on official government portals (such as **Invest in Dubai** [[10]](#ref-10) and the **UAE National Economic Register** [[11]](#ref-11)), inspect reference URLs, check git history and old deployment paths, and scan CSS colors/logos/brand assets for third-party trademarks.
4. **Never Deploy an Unverified Client's App on Your Personal Accounts:**
   - Because both the **Cloudflare** and **Oracle Cloud (OCI)** accounts were registered in my own name, every abuse notice, brand complaint, and suspension risk landed directly on **me**. Always require clients to provision their own cloud, DNS, domain, and SMTP accounts in their own legal name.
5. **Preserve Evidence & Check Compliance Before Go-Live:**
   - Keep dated copies of messages, commit diffs, checksums, and provider policy requirements before putting any system live — and double-check Acceptable Use Policies (Cloudflare [[7]](#ref-7), Oracle Cloud [[8]](#ref-8)) before exposing any URL to the public internet.
6. **Walk Away Immediately From Any Bank / Brand Impersonation:**
   - If a project looks like a real, regulated bank (such as **UBS** [[3]](#ref-3)) without independently verifiable licensing and written authorization from that institution, **stop immediately and refuse to deploy** — no payment or urgency is worth the risk.

### 9.2 Pre-Engagement Verification Checklist

If someone contacts you urgently claiming *"our website is under cyberattack — fix and deploy it right now!"*, **stop and run this checklist before writing a single line of code**:

- [ ] **Verify legal identity independently:** Look up the company's trade license directly on official government registries (e.g., **Invest in Dubai** [[10]](#ref-10), **UAE National Economic Register** [[11]](#ref-11)). Do not rely on PDFs sent via chat.
- [ ] **Verify domain & trademark ownership:** Check whether the UI, logos, CSS colors, git commit history, folder names, or reference URLs imitate a known bank or regulated brand (like **UBS** [[3]](#ref-3)). If a financial site resembles a real bank without verifiable regulatory licensing, **walk away immediately**.
- [ ] **Inspect the codebase offline first:** Search for old deploy paths (`.github/workflows/`), trademark strings, hardcoded domains, suspicious `.env` backups, and private KYC files before running or deploying anything.
- [ ] **Never use your personal cloud or Cloudflare accounts:** Require the client to provision **their own** domain, DNS, Cloudflare, VPS/cloud hosting, and SMTP accounts in their own legal name.
- [ ] **Require written scope, authorization, and upfront deposit:** Never start emergency remediation for free or "for later payment" without a signed written agreement defining scope, legal responsibility, indemnification, and milestone payment.
- [ ] **Preserve evidence safely:** Save communications, commit diffs, notice emails, and file checksums (with secrets redacted) before taking down affected infrastructure.
- [ ] **Rotate exposed credentials immediately:** Any SSH key, cloud IAM access key, or SMTP password ever shared during an unverified engagement must be revoked and rotated.

---

## 10. Security Redactions & Exclusions

To protect privacy, security, and third-party intellectual property, the following workspace files were **deliberately excluded** from this public repository:

| Excluded Item | Reason for Exclusion |
|---|---|
| `efghub-ec2-key.pem` | Live SSH private key — never publish private keys |
| `t_accessKeys.csv` | AWS IAM access keys — never publish cloud credentials |
| `onlinebankingubs/.env` & `.env.backup` | Environment files containing local/app secrets |
| `onlinebankingubs/database/database.sqlite` | Local database binary |
| `onlinebankingubs/storage/app/private/kyc/` | Encrypted `.enc` KYC documents, signatures, and signed PDFs |
| `onlinebankingubs/storage/logs/*.log` | Application/browser runtime logs |
| `efghub.zip` (`102,770,008` bytes) | Duplicate archive near GitHub's 100 MB limit **and** contains embedded `.env` and `kyc/*.enc` files |
| `onlinebankingubs/vendor/` & `node_modules/` | Third-party dependencies reproducible from lockfiles |
| `onlinebankingubs/.git/` | Nested git history pointing to an external upstream repository |
| `WhatsApp Image 2026-12-25 at 9.57.10 PM.jpeg` | Standalone image of the **UBS trademarked logo** (excluded to avoid public trademark redistribution; documented in [`docs/EVIDENCE_INVENTORY.md`](docs/EVIDENCE_INVENTORY.md)) |
| `639320792673658853.pdf` | Non-standard PDF with appended HTML form trailer; excluded until manually verified free of private personal data |
| Personal OCI IP, SSH key path, staging domain, and co-hosted app name | Redacted across all 6 files in [`app/deploy/oci/`](app/deploy/oci/) |

---

## 11. Citations & References

### External Public Sources

1. <a id="ref-1"></a> **EFG-HUB Technologies — Primary Website:** https://efghub.ae/
2. <a id="ref-2"></a> **EFG-HUB Technologies — Secondary Corporate Website:** https://efghubtech.com/
3. <a id="ref-3"></a> **Wikipedia — UBS (UBS Group AG):** https://en.wikipedia.org/wiki/UBS
4. <a id="ref-4"></a> **UBS Official Website (Headquarters, Legal & Global Operations):** https://www.ubs.com/
5. <a id="ref-5"></a> **UBS Cybersecurity & Phishing Fraud Warnings:** Official UBS warnings stating UBS never requests login credentials/PINs via unsolicited contact and provides suspicious-email reporting tools — https://www.ubs.com/ (search *Security / Phishing / Report suspicious email*).
6. <a id="ref-6"></a> **Central Bank of Ireland — Warning on Unauthorized Brand Impersonation / Cloned Entities:** https://www.centralbank.ie/ (official regulator alerts on unauthorized use of regulated institution names including UBS).
7. <a id="ref-7"></a> **Cloudflare Abuse Reporting Portal & Terms:** https://abuse.cloudflare.com/
8. <a id="ref-8"></a> **Oracle Cloud Services Agreement / Acceptable Use Policy (OCI):** https://www.oracle.com/contracts/cloud-services/
9. <a id="ref-9"></a> **Arabian Business Timez — EFG-HUB Technologies Overview:** https://arabianbusinesstimez.com/ (public profile listing Dubai office and divisions).
10. <a id="ref-10"></a> **Invest in Dubai — Official Business License Search (DET):** https://app.invest.dubai.ae/
11. <a id="ref-11"></a> **UAE Ministry of Economy — National Economic Register (NER):** https://www.economy.gov.ae/

### First-Hand Contact Records (Archived & Redacted)

12. <a id="ref-12"></a> **WhatsApp Business Contact Screenshot — `+971 50 813 4003` (EFG-HUB Technologies):** [`assets/evidence/whatsapp-efghub-971508134003.jpg`](assets/evidence/whatsapp-efghub-971508134003.jpg) — Business account joined October 2026; lists website `https://efghub.ae/`, address `Abraj Al Mamzar block A`, category *Vehicle, aircraft and boat · Travel and transport · Other business*, and opening outreach regarding an unfinished website with reported domain restrictions. Left chat sidebar cropped and media-preview thumbnails redacted; checksum in [`docs/EVIDENCE_INVENTORY.md`](docs/EVIDENCE_INVENTORY.md).
13. <a id="ref-13"></a> **WhatsApp Business Contact Screenshot — `+971 56 653 2000` (EFG):** [`assets/evidence/whatsapp-efg-971566532000.jpg`](assets/evidence/whatsapp-efg-971566532000.jpg) — Business account joined August 2025; category *Product/service*, Saturday 11:41 pm follow-up messages (*"My husband asks me to chat with you"* / *"About the website"*) and voice note. Left chat sidebar cropped; checksum in [`docs/EVIDENCE_INVENTORY.md`](docs/EVIDENCE_INVENTORY.md).
14. <a id="ref-14"></a> **WeTransfer Source-Code Delivery Email — `efgambe@gmail.com` (`25 Dec 2026, 22:05`):** [`assets/evidence/wetransfer-efgambe-headers.jpg`](assets/evidence/wetransfer-efgambe-headers.jpg) and [`assets/evidence/wetransfer-efgambe-body.png`](assets/evidence/wetransfer-efgambe-body.png) — Verified `WeTransfer <noreply@wetransfer.com>` message (TLS signed by `wetransfer.com`, `reply-to: efgambe@gmail.com`) delivering `efghub.zip` (`1 item, 98 MB`, note: *"Source code"*, expires `26 December 2026`). Browser chrome, Gmail sidebars, recipient email, and download URL redacted; checksums in [`docs/EVIDENCE_INVENTORY.md`](docs/EVIDENCE_INVENTORY.md).

### Internal Repository Documents & Primary Evidence

15. [`app/docs/README.md`](app/docs/README.md) — Project tracker, tech stack, MOU §3.2 / §8.5 UBS prohibition, open decision `D1`.
16. [`app/docs/reference/design-concept.md`](app/docs/reference/design-concept.md) — Documented analysis of three UBS reference URLs sent by the client (`2026-12-03`).
17. [`app/docs/phase-01-discovery-architecture.md`](app/docs/phase-01-discovery-architecture.md) — Phase 01 log referencing the UBS URL study and architecture decisions.
18. [`app/.github/workflows/deploy.yml`](app/.github/workflows/deploy.yml) — Deployment workflow (originally `/var/www/ubsonlinebanking/`, changed to `/var/www/efghub/`).
19. [`app/resources/css/app.css`](app/resources/css/app.css) — Brand palette neutralization comments (*"Deliberately not red (no UBS look)"*).
20. [`app/tests/Feature/Seeders/CmsSeederTest.php`](app/tests/Feature/Seeders/CmsSeederTest.php) — Automated test asserting seeded content never mentions UBS.
21. [`app/deploy/aws/.env.aws.example`](app/deploy/aws/.env.aws.example) — `REPLACE_WITH_NON_UBS_DOMAIN` template placeholders.
22. [`docs/blueprints/complete_banking_backend_functional_blueprint_v2.pdf`](docs/blueprints/complete_banking_backend_functional_blueprint_v2.pdf) — Blueprint V2 (22 pages, dated `19 December 2026`).
23. [`docs/blueprints/Banking_Back_Office_Final_Master_Blueprint_V3.pdf`](docs/blueprints/Banking_Back_Office_Final_Master_Blueprint_V3.pdf) — Final Master Blueprint V3 (21 pages, dated `19 December 2026`).
24. [`docs/blueprints/Banking Back-Office Final Master Blueprint V3 – Developer Handover.pdf`](docs/blueprints/Banking%20Back-Office%20Final%20Master%20Blueprint%20V3%20%E2%80%93%20Developer%20Handover.pdf) — Developer Handover Edition V3 (30 pages, dated `19 December 2026`).
25. [`docs/EVIDENCE_INVENTORY.md`](docs/EVIDENCE_INVENTORY.md) — Complete inventory, SHA-256 checksums, and redaction log for all included and excluded artifacts.
