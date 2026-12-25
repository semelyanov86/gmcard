#!/usr/bin/env bash
#
# Deploy gmcard.ru: nginx in front of Octane (RoadRunner) on PHP 8.5.
#
# Installed on the server as /usr/local/bin/deploy-gmcard.sh (root:root 0755)
# and started by .github/workflows/deploy.yml. The CI key is bound to this
# script by a forced command in authorized_keys, so it cannot run anything else.
#
# This file is the canonical copy, but CI does not install it: after changing
# it, copy it to the server by hand.
#
# Usage: deploy-gmcard.sh [check]
#   check  only verify access to the checkout and to origin, change nothing
#
set -euo pipefail

SITE_USER=site_gmcard
APP=/srv/legacy-sites/gmcard/current
SHARED=/srv/legacy-sites/gmcard/shared
PHP=/usr/bin/php8.5
COMPOSER=/usr/local/bin/composer
SERVICE=octane-gmcard.service
REPOSITORY=https://github.com/semelyanov86/gmcard.git
URL=https://gmcard.ru/

as_site() { sudo -u "$SITE_USER" env HOME="$SHARED" "$@"; }

cd "$APP"

if [ "${1:-}" = "check" ]; then
    echo "live:   $(as_site git rev-parse HEAD)"
    echo "origin: $(as_site git ls-remote "$REPOSITORY" refs/heads/main | cut -f1)"
    systemctl is-active "$SERVICE"
    exit 0
fi

exec 9>/run/lock/deploy-gmcard.lock
flock -n 9 || { echo "Another deploy is already running" >&2; exit 1; }

echo ">>> code"
as_site git remote set-url origin "$REPOSITORY"
as_site git fetch --prune origin
as_site git reset --hard origin/main

echo ">>> backend dependencies"
as_site "$PHP" "$COMPOSER" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress

echo ">>> frontend"
as_site npm ci --no-audit --no-fund
as_site npm run build

echo ">>> migrations and caches"
as_site "$PHP" artisan migrate --force --no-interaction
as_site "$PHP" artisan optimize:clear --no-interaction
as_site "$PHP" artisan queue:restart --no-interaction

echo ">>> reload"
systemctl reload "$SERVICE"
# Until the reload the old workers keep serving requests and may compile views
# with the old packages, so drop everything compiled before it.
as_site "$PHP" artisan view:clear --no-interaction

echo ">>> health check"
curl --fail --silent --show-error --output /dev/null --max-time 20 \
    --retry 5 --retry-delay 3 --retry-all-errors "$URL"

echo ">>> deployed $(as_site git log -1 --format='%h %s')"
