# Evidence Inventory & Redaction Log

This document records the cryptographic checksums of the archived PDF blueprints, the verified metrics of the sanitized application source tree, every redaction applied for safety/privacy, and every excluded file that was **not** pushed to this public repository.

---

## 1. Archived Blueprint PDFs (`docs/blueprints/`)

| File | Pages | SHA-256 Checksum | Notes |
|---|---:|---|---|
| `complete_banking_backend_functional_blueprint_v2.pdf` | 22 | `9063fa7298e7098f8c96b707ab0ba4163bbbebdc81a77213d7c0c6dcc0a97c7a` | Generic reference model (`19 December 2026`). Page 1 states: *"Not UBS proprietary documentation."* |
| `Banking_Back_Office_Final_Master_Blueprint_V3.pdf` | 21 | `147fac7203274dbd16f7cd3a7a7b78be894972e244464f7ed749adfb744e9fbc` | Supersedes V2 (`19 December 2026`). Page 1 states: *"Not the proprietary documentation of any named bank."* |
| `Banking Back-Office Final Master Blueprint V3 – Developer Handover.pdf` | 30 | `d5896b55d50f7233a7fa6853835979c27c3e1ff2a8278e58d9a3dff84395562f` | Developer handover specification (`19 December 2026`). Page 1 states: *"Not the proprietary documentation of any named bank."* |

### Archived Contact & Handover Screenshots (`assets/evidence/`)

| File | Size | SHA-256 Checksum | Redaction Applied |
|---|---:|---|---|
| `whatsapp-efghub-971508134003.jpg` | 223 KB | `61f7512ee08ea07e524fefe96c52d6badc3671daf8362250fa133189b609f86d` | Left blurred chat sidebar cropped (`x=655..1920`); `Media, links and docs` thumbnail strip redacted |
| `whatsapp-efg-971566532000.jpg` | 201 KB | `d1f770f7134741ac3ed56e2fa53768b1da3cd9d0e6383d56db595dc2e6cc91c6` | Left blurred chat sidebar cropped (`x=655..1920`) |
| `wetransfer-efgambe-headers.jpg` | 66 KB | `e87caa3c2990d9b9c247aa6104528dca42ab0d7bcc7d9599f9afbf017529278a` | Browser/Gmail chrome & sidebars cropped; `to:` recipient email replaced with `[REDACTED]`; partial download URL cropped off |
| `wetransfer-efgambe-body.png` | 60 KB | `2e542cb2a2250b0ca963894c01488bce8f9cbee193d7dbc88ed98522c0510e4a` | Browser/Gmail chrome & sidebars cropped; partial download URL cropped off |

---

## 2. Sanitized Application Source Metrics (`app/`)

- PHP classes (`app/app/`): `229`
- Database migrations (`app/database/migrations/`): `37`
- Database seeders (`app/database/seeders/`): `6`
- Vue / JS files (`app/resources/js/`): `119`
- Blade templates (`app/resources/views/`): `96`
- Pest test files (`app/tests/`): `47`
- Route files (`app/routes/`): `4`
- Markdown docs (`app/docs/`): `22`

---

## 3. Redactions Applied to Staged Files

The following personal infrastructure identifiers were replaced inside the staged copy under `app/deploy/oci/` before commit:

| Original Identifier Type | Replacement Placeholder | Files Modified |
|---|---|---|
| Personal OCI VM public IP address | `<SERVER_IP>` | `README.md`, `deploy.sh`, `nginx-proxy-snippet.conf`, `.env.oci.example` |
| Personal staging `nip.io` hostname & cert path | `<STAGING_DOMAIN>` | `nginx-shared-full.conf` |
| Local SSH private key path | `<SSH_KEY_PATH>` | `README.md`, `deploy.sh` |
| Unrelated co-hosted application name & path | `<CO_HOSTED_APP>`, `/opt/<co-hosted-app>` | `README.md`, `deploy.sh`, `docker-compose.yml` |

---

## 4. Excluded Artifacts (Not Committed or Pushed)

| File / Directory | Category | Reason |
|---|---|---|
| `efghub-ec2-key.pem` | Secret | SSH private key |
| `t_accessKeys.csv` | Secret | AWS IAM access key CSV |
| `.env`, `.env.backup` | Secret | Local environment configurations |
| `database/database.sqlite` | Data | Local SQLite database binary |
| `storage/app/private/kyc/` | Encrypted Data | `.enc` KYC documents, signatures, signed PDFs |
| `storage/logs/*.log` | Runtime Logs | Application and browser logs |
| `efghub.zip` (`102,770,008` bytes) | Oversized / Secret-Bearing | Duplicate archive near GitHub's 100 MB limit; embeds `.env` and `kyc/*.enc` files |
| `vendor/`, `node_modules/` | Dependencies | Reproducible from `composer.lock` and `package-lock.json` |
| `onlinebankingubs/.git/` | Nested Repo | External upstream git history not belonging to this archive |
| `WhatsApp Image 2026-12-25 at 9.57.10 PM.jpeg` | Third-Party Trademark | Standalone image of the UBS three-keys symbol & red wordmark; omitted from public repo to respect trademark rights |
| `639320792673658853.pdf` | Unverified Document | Truncated/mixed PDF+HTML file (`%%EOF` missing) that could not be safely audited for private personal information |
