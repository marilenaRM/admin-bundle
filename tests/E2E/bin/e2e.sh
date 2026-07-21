#!/usr/bin/env bash
#
# One-shot setup + runner for the Playwright E2E suite.
#
# Builds the dedicated glibc container, installs dev deps + Playwright browsers,
# provisions a fresh Postgres test database, compiles assets, and runs the suite.
#
# Requires: Docker, and the demo's Postgres container reachable on a shared
# network (defaults target the demo's docker-compose setup).
#
# Usage:  tests/E2E/bin/e2e.sh [phpunit args...]
#   e.g.  tests/E2E/bin/e2e.sh                       # run everything
#         tests/E2E/bin/e2e.sh --filter testShowPage # run a subset
set -euo pipefail

IMAGE="${E2E_IMAGE:-adminbundle-e2e}"
CONTAINER="${E2E_CONTAINER:-adminbundle-e2e}"
NETWORK="${E2E_NETWORK:-adminbundle_default}"
DB_HOST="${E2E_DB_HOST:-db}"
DB_NAME="${E2E_DB_NAME:-app_e2e}"
DATABASE_URL="postgresql://app:app@${DB_HOST}:5432/${DB_NAME}?serverVersion=16&charset=utf8"

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
MOUNT="/project"
APP="${MOUNT}/app"

exec_app() { docker exec -w "$APP" -e DATABASE_URL="$DATABASE_URL" "$CONTAINER" "$@"; }

echo "==> Building image ${IMAGE}"
docker build -t "$IMAGE" -f "${REPO_ROOT}/tests/E2E/docker/Dockerfile" "${REPO_ROOT}/tests/E2E/docker"

echo "==> (Re)starting container ${CONTAINER} on network ${NETWORK}"
docker rm -f "$CONTAINER" >/dev/null 2>&1 || true
docker run -d --name "$CONTAINER" --network "$NETWORK" \
    -v "${REPO_ROOT}:${MOUNT}" -w "$APP" "$IMAGE" sleep infinity >/dev/null

echo "==> Installing dependencies"
exec_app composer install --no-interaction --no-progress

echo "==> Installing Playwright browsers + system deps"
exec_app php vendor/bin/playwright-install --with-deps

echo "==> Provisioning fresh test database ${DB_NAME}"
exec_app php bin/console doctrine:database:drop --force --if-exists --env=test
exec_app php bin/console doctrine:database:create --env=test
exec_app php bin/console doctrine:schema:create --env=test

echo "==> Compiling assets (debug-off kernel serves compiled assets)"
exec_app rm -rf public/assets
exec_app php bin/console tailwind:build --env=test
exec_app php bin/console asset-map:compile --env=test
# The tailwind virtual asset (@import "tailwindcss") is not emitted by
# asset-map:compile; expose the built stylesheet at the path the browser asks for.
exec_app cp var/tailwind/app.built.css public/assets/styles/tailwindcss

echo "==> Running the E2E suite"
docker exec -w "$MOUNT" "$CONTAINER" php -d memory_limit=-1 app/vendor/bin/phpunit -c phpunit.e2e.xml "$@"
