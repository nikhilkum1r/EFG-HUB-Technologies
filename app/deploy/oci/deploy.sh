#!/usr/bin/env bash
set -euo pipefail

# Safe OCI Docker deployment script for efghub.
# Target defaults match ~/.bash_history and <SSH_KEY_PATH>.
# Does NOT upload local .env, .env.backup, SQLite DBs, KYC fixtures, vendor/, or node_modules/.
# Does NOT touch /opt/proxy or /opt/<co-hosted-app>.

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(cd "${SCRIPT_DIR}/../.." && pwd)"

SSH_KEY="${SSH_KEY:-<SSH_KEY_PATH>}"
SSH_TARGET="${SSH_TARGET:-ubuntu@<SERVER_IP>}"
REMOTE_DIR="${REMOTE_DIR:-/opt/efghub}"
PROFILES=()

for arg in "$@"; do
  case "$arg" in
    --with-mariadb) PROFILES+=(--profile mariadb) ;;
    --with-queue)   PROFILES+=(--profile queue) ;;
    -h|--help)
      echo "Usage: $0 [--with-mariadb] [--with-queue]"
      echo "Env overrides: SSH_KEY, SSH_TARGET, REMOTE_DIR"
      exit 0
      ;;
    *)
      echo "Unknown option: $arg" >&2
      exit 1
      ;;
  esac
done

if [[ ! -f "${SSH_KEY}" ]]; then
  echo "ERROR: SSH key not found at ${SSH_KEY}" >&2
  exit 1
fi

SSH_OPTS=(-i "${SSH_KEY}" -o BatchMode=yes -o ConnectTimeout=15 -o StrictHostKeyChecking=accept-new)

echo "==> Ensuring remote directory ${REMOTE_DIR} exists on ${SSH_TARGET}"
ssh "${SSH_OPTS[@]}" "${SSH_TARGET}" "sudo mkdir -p '${REMOTE_DIR}' && sudo chown ubuntu:ubuntu '${REMOTE_DIR}'"

echo "==> Syncing application source (excluding secrets, local DBs, KYC data, vendor, node_modules)"
rsync -az --delete \
  --exclude="/.env" \
  --exclude="/.env.*" \
  --exclude="/.git/" \
  --exclude="/.github/" \
  --exclude="/.ai/" \
  --exclude="/.claude/" \
  --exclude="/.vscode/" \
  --exclude="/.idea/" \
  --exclude="/CLAUDE.md" \
  --exclude="/AGENTS.md" \
  --exclude="/boost.json" \
  --exclude="/.mcp.json" \
  --exclude="/vendor/" \
  --exclude="/node_modules/" \
  --exclude="/tests/" \
  --exclude="/storage/" \
  --exclude="/bootstrap/cache/*.php" \
  --exclude="/database/*.sqlite*" \
  --exclude="/public/hot" \
  --exclude="/public/storage" \
  --exclude="/public/build/" \
  -e "ssh ${SSH_OPTS[*]}" \
  "${PROJECT_DIR}/" "${SSH_TARGET}:${REMOTE_DIR}/"

echo "==> Checking remote .env and building/starting Docker stack"
PROFILE_ARGS="${PROFILES[*]:-}"
ssh "${SSH_OPTS[@]}" "${SSH_TARGET}" bash -s -- "${REMOTE_DIR}" "${PROFILE_ARGS}" << 'EOF'
set -euo pipefail
REMOTE_DIR="$1"
PROFILE_ARGS="${2:-}"
COMPOSE="sudo docker compose -f ${REMOTE_DIR}/deploy/oci/docker-compose.yml ${PROFILE_ARGS}"

cd "${REMOTE_DIR}"

if [[ ! -f .env ]]; then
  echo "================================================================"
  echo "First-time setup required: ${REMOTE_DIR}/.env does not exist."
  echo "1. Copy the template:"
  echo "     cp ${REMOTE_DIR}/deploy/oci/.env.oci.example ${REMOTE_DIR}/.env && chmod 600 ${REMOTE_DIR}/.env"
  echo "2. Edit ${REMOTE_DIR}/.env with your domain, DB choice, and SMTP."
  echo "3. Generate APP_KEY (after image build):"
  echo "     sudo docker compose -f ${REMOTE_DIR}/deploy/oci/docker-compose.yml build"
  echo "     sudo docker compose -f ${REMOTE_DIR}/deploy/oci/docker-compose.yml run --rm app php artisan key:generate --show"
  echo "   Paste the generated APP_KEY into ${REMOTE_DIR}/.env, then re-run deploy.sh."
  echo "================================================================"
  exit 0
fi

if grep -qE '^[^#]*REPLACE_WITH_' .env; then
  echo "ERROR: ${REMOTE_DIR}/.env still contains REPLACE_WITH_ placeholders. Fix them before deploying." >&2
  exit 1
fi

# Build cleanly (uses 4 GiB swap on the 954 MiB RAM OCI host during Node/Composer stages)
${COMPOSE} --env-file "${REMOTE_DIR}/.env" build --pull

# Start containers
${COMPOSE} --env-file "${REMOTE_DIR}/.env" up -d

# Wait briefly if MariaDB profile is enabled
if [[ "${PROFILE_ARGS}" == *"mariadb"* ]]; then
  if ! grep -q "^DB_PASSWORD=." .env || ! grep -q "^DB_ROOT_PASSWORD=." .env; then
    echo "ERROR: DB_PASSWORD and DB_ROOT_PASSWORD must be set in ${REMOTE_DIR}/.env for --with-mariadb." >&2
    exit 1
  fi
  echo "Waiting for MariaDB healthcheck..."
  sleep 10
fi

# Ensure SQLite file exists when using SQLite
if grep -q "^DB_CONNECTION=sqlite" .env; then
  ${COMPOSE} exec -T app sh -c 'mkdir -p /var/www/html/database/sqlite && touch /var/www/html/database/sqlite/database.sqlite'
fi

echo "==> Running Laravel post-deploy tasks"
${COMPOSE} exec -T app php artisan package:discover --ansi
${COMPOSE} exec -T app php artisan migrate --force
${COMPOSE} exec -T app php artisan db:seed --force
${COMPOSE} exec -T app php artisan optimize:clear
${COMPOSE} exec -T app php artisan config:cache
${COMPOSE} exec -T app php artisan route:cache
${COMPOSE} exec -T app php artisan view:cache

if [[ "${PROFILE_ARGS}" == *"queue"* ]]; then
  ${COMPOSE} exec -T app php artisan queue:restart
fi

echo "==> Verifying backend health on 127.0.0.1:8085/up"
curl -fsS -o /dev/null -w "HTTP %{http_code}\n" http://127.0.0.1:8085/up
echo "Done. If this is a first deploy, create the Super Admin once with:"
echo "  sudo docker compose -f ${REMOTE_DIR}/deploy/oci/docker-compose.yml exec app php artisan admin:create-super-admin"
echo "Note: Admin login URL is https://<your-domain>/admin-login"
EOF
