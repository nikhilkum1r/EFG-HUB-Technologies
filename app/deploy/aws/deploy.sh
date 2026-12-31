#!/usr/bin/env bash
set -euo pipefail

# Reusable zero-leak deployment script for efghub on AWS EC2 (eu-north-1)
# Usage: ./deploy/aws/deploy.sh [ssh-host-alias]

SSH_HOST="${1:-efghub}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "${SCRIPT_DIR}/../.." && pwd)"
REMOTE_DIR="/opt/efghub"

echo "=== 1. Syncing clean source to ${SSH_HOST}:${REMOTE_DIR} ==="
rsync -az --delete \
  --include='/.env.example' \
  --include='/deploy/aws/.env.aws.example' \
  --exclude='/.env' \
  --exclude='/.env.*' \
  --exclude='.git/' \
  --exclude='.github/' \
  --exclude='.claude/' \
  --exclude='.vscode/' \
  --exclude='.idea/' \
  --exclude='.mcp.json' \
  --exclude='CLAUDE.md' \
  --exclude='AGENTS.md' \
  --exclude='boost.json' \
  --exclude='vendor/' \
  --exclude='node_modules/' \
  --exclude='tests/' \
  --exclude='docs/' \
  --exclude='database/*.sqlite*' \
  --exclude='storage/app/private/kyc/*' \
  --exclude='storage/app/public/media/*' \
  --exclude='storage/logs/*.log' \
  --exclude='storage/framework/cache/data/*' \
  --exclude='storage/framework/sessions/*' \
  --exclude='storage/framework/testing/*' \
  --exclude='storage/framework/views/*.php' \
  --exclude='bootstrap/cache/*.php' \
  --exclude='public/hot' \
  --exclude='public/storage' \
  --exclude='public/build/' \
  "${REPO_ROOT}/" "${SSH_HOST}:${REMOTE_DIR}/"

echo "=== 2. Running remote ClamAV scan, build, migrate, cache, smoke test ==="
ssh -o BatchMode=yes "${SSH_HOST}" 'bash -s' <<'REMOTE'
set -euo pipefail

if [ ! -f /opt/efghub/.env ]; then
  echo "ERROR: /opt/efghub/.env is missing. Copy deploy/aws/.env.aws.example to /opt/efghub/.env (chmod 600) first."
  exit 1
fi

echo "--- Pre-deploy ClamAV scan ---"
nice -n 19 ionice -c3 clamscan -r -i /opt/efghub | tail -n 10

COMPOSE="sudo docker compose --env-file /opt/efghub/.env -f /opt/efghub/deploy/aws/docker-compose.yml"
$COMPOSE config --quiet
$COMPOSE build app web
$COMPOSE up -d db app web queue
$COMPOSE exec -T app php artisan migrate --force </dev/null
$COMPOSE exec -T app php artisan config:cache </dev/null
$COMPOSE exec -T app php artisan route:cache </dev/null
$COMPOSE exec -T app php artisan view:cache </dev/null
$COMPOSE restart queue

echo "--- Smoke check ---"
curl -fsS -o /dev/null -w "/up -> HTTP %{http_code}\n" http://127.0.0.1:8080/up
curl -fsS -o /dev/null -w "/ -> HTTP %{http_code}\n" http://127.0.0.1:8080/
curl -fsS -o /dev/null -w "/admin-login -> HTTP %{http_code}\n" http://127.0.0.1:8080/admin-login
echo "DEPLOY COMPLETE"
REMOTE
