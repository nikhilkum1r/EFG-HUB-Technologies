# OCI Server Deployment Guide (`<SERVER_IP>`)

This bundle is tailored specifically to your existing OCI VM (`ubuntu@<SERVER_IP>`, key `<SSH_KEY_PATH>`, Ubuntu 24.04.4 LTS, x86-64, **954 MiB RAM + 4 GiB swap**, 31 GiB free disk).

## Why Docker instead of `.github/workflows/deploy.yml`
The server runs **no host PHP, MySQL, Nginx, Node, or Composer** — ports `80` and `443` are owned by `shared-nginx` (`/opt/proxy/nginx.conf`), and `<CO_HOSTED_APP>` runs on `127.0.0.1:3005` (~170 MiB RAM). This bundle runs `efghub` in isolated containers on `127.0.0.1:8085` without touching `/opt/proxy` or `/opt/<co-hosted-app>`.

## What gets excluded from deployment
`.dockerignore` and `deploy.sh` strictly exclude:
- `.env`, `.env.backup`, and all `.env.*`
- Local `database/*.sqlite*`
- Client's `storage/app/private/kyc/*.enc` and `storage/logs/*.log`
- Bundled `vendor/` and `node_modules/` (both are rebuilt cleanly inside the Docker build from `composer.lock` and `package-lock.json` with `npm ci --ignore-scripts`)
- `.git/`, `.github/`, `tests/`, `docs/`

## First-Time Deployment Steps
1. **Point DNS** for your chosen domain (avoid UBS trademarks per `docs/README.md`) with an `A` record to `<SERVER_IP>`.
2. **Sync project to `/opt/efghub`** (first run prints `.env` setup instructions and exits cleanly):
   ```bash
   ./deploy/oci/deploy.sh
   ```
3. **Create `/opt/efghub/.env` on the server**:
   ```bash
   ssh -i <SSH_KEY_PATH> ubuntu@<SERVER_IP>
   cp /opt/efghub/deploy/oci/.env.oci.example /opt/efghub/.env
   chmod 600 /opt/efghub/.env
   # Build once and generate a fresh production APP_KEY:
   sudo docker compose -f /opt/efghub/deploy/oci/docker-compose.yml build
   sudo docker compose -f /opt/efghub/deploy/oci/docker-compose.yml run --rm app php artisan key:generate --show
   # Edit /opt/efghub/.env: set APP_KEY, APP_URL, SANCTUM_STATEFUL_DOMAINS, DB settings, and SMTP.
   ```
4. **Deploy containers & run migrations**:
   ```bash
   # Lightweight SQLite mode (recommended if RAM headroom is tight):
   ./deploy/oci/deploy.sh
   # OR low-RAM MariaDB 11.4 mode (adds ~120-256 MiB):
   ./deploy/oci/deploy.sh --with-mariadb
   # Optional queue worker:
   ./deploy/oci/deploy.sh --with-queue
   ```
5. **Create the first Super Administrator** (production never seeds `admin@example.com`):
   ```bash
   ssh -it -i <SSH_KEY_PATH> ubuntu@<SERVER_IP> \
     "sudo docker compose -f /opt/efghub/deploy/oci/docker-compose.yml exec app php artisan admin:create-super-admin"
   ```
   *(Sign-in URL is `/admin-login`, not `/admin/login`.)*
6. **Issue TLS cert & wire into `shared-nginx`** (`/opt/proxy/nginx.conf`):
   - Replace `REPLACE_WITH_DOMAIN` in `deploy/oci/nginx-proxy-snippet.conf`.
   - Issue certificate with certbot webroot `/var/www/certbot` (temporarily add the port-80 block with `/.well-known/acme-challenge/` first, or use DNS challenge).
   - Add the `upstream efghub_backend` and `server {}` blocks to `/opt/proxy/nginx.conf`, test, and reload:
     ```bash
     sudo docker exec shared-nginx nginx -t && sudo docker exec shared-nginx nginx -s reload
     ```
7. **Smoke checks**:
   - `curl -sI https://<your-domain>/up` → `200 OK` + `Strict-Transport-Security`
   - `curl -sI https://<your-domain>/admin-login` → `200 OK` + `X-Robots-Tag: noindex, nofollow`
   - Check MediaPipe WASM gzip compression from `public/build/assets/`.

## Warnings
- **Production RAM**: 954 MiB RAM total + 4 GiB swap is tight when running `<CO_HOSTED_APP>` (~170 MiB) + `efghub` (+ optional MariaDB). Consider an OCI Ampere A1 Free Tier (up to 24 GB RAM) or dedicated client VPS before serving real customers.
- **Compliance (`docs/phase-12-security-backups.md`, `docs/phase-13-testing-handover.md`)**: Enable daily off-server backups of the database + `efghub_storage_private` volume + `APP_KEY` (losing `APP_KEY` makes encrypted KYC files unreadable), configure real SMTP before opening registration, and confirm no test data or `admin@example.com` exists in production.
