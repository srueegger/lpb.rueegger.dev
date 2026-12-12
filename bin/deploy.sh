#!/usr/bin/env bash
# Deploys the committed state (HEAD) to the Cyon server.
# Usage: bin/deploy.sh            (uses DEPLOY_TARGET or the default below)
set -euo pipefail

TARGET="${DEPLOY_TARGET:-scifitre@rueegger.dev:public_html/lpb.rueegger.dev}"
HOST="${TARGET%%:*}"
DIR="${TARGET#*:}"
PHP_BIN="${DEPLOY_PHP:-/usr/local/bin/php83}"

cd "$(dirname "$0")/.."
if [[ -n "$(git status --porcelain)" ]]; then
    echo "Es gibt nicht committete Änderungen. Bitte zuerst committen." >&2
    exit 1
fi

BUILD="$(mktemp -d)"
trap 'rm -rf "$BUILD"' EXIT

echo "Baue $(git rev-parse --short HEAD) ..."
git archive HEAD | tar -x -C "$BUILD"
composer install --working-dir="$BUILD" --no-dev --optimize-autoloader --no-interaction --quiet
git rev-parse --short HEAD > "$BUILD/REVISION"
# The project folder must stay readable for the web server group (rsync copies the mode of $BUILD).
chmod 750 "$BUILD"

echo "Übertrage nach $TARGET ..."
rsync -az --delete \
    --exclude '/.env' \
    --exclude '/storage/' \
    --exclude '/public/cgi-bin/' \
    --exclude '/public/.well-known/' \
    "$BUILD/" "$TARGET/"

echo "Migrationen ..."
ssh "$HOST" "cd '$DIR' && mkdir -p storage/sessions && chmod 700 storage && $PHP_BIN bin/migrate.php"

echo "Fertig: $(git rev-parse --short HEAD) ist live."
