#!/usr/bin/env bash
#
# Redeploys the committed HEAD to https://kazinst.md.
#
#   bash deploy/deploy.sh
#
# Server layout (see deploy/README.md):
#   ~/kazinst-nou          application (vendor, app, storage, .env) — outside the web root
#   ~/public_html          web root: index.php + .htaccess from deploy/public, build/, images/,
#                          storage -> ~/kazinst-nou/storage/app/public, thumbs/ (generated)
#
# Kept on the server between deploys: .env, storage/ (uploads, logs, sessions), public thumbs/.
# Only committed code is deployed (git archive HEAD), so uncommitted local changes are never uploaded.
set -euo pipefail

HOST=${DEPLOY_HOST:-kazinst.md}
PHP=/opt/cpanel/ea-php85/root/usr/bin/php
ROOT=$(git rev-parse --show-toplevel)
REV=$(git -C "$ROOT" rev-parse --short HEAD)
WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT

echo "Building $REV in $WORK"
git -C "$ROOT" archive HEAD | tar -x -C "$WORK/"
(cd "$WORK" && npm ci --no-audit --no-fund --silent && npm run build --silent)
(cd "$WORK" && composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --quiet)
rm -rf "$WORK/node_modules" "$WORK/tests" "$WORK/storage" "$WORK/public/storage"
cp "$ROOT/deploy/public/index.php" "$ROOT/deploy/public/.htaccess" "$WORK/public/"

echo "Uploading"
tar -czf "$WORK.tgz" -C "$WORK" .
scp -q "$WORK.tgz" "$HOST:kazinst-nou-release.tgz"
rm -f "$WORK.tgz"

echo "Installing on $HOST"
ssh "$HOST" PHP="$PHP" REV="$REV" 'bash -s' <<'REMOTE'
set -euo pipefail
APP=~/kazinst-nou
WEB=~/public_html
NEW=~/kazinst-nou-release

rm -rf "$NEW" && mkdir "$NEW"
tar -xzf ~/kazinst-nou-release.tgz -C "$NEW" && rm ~/kazinst-nou-release.tgz

cd "$APP"
$PHP artisan down --retry=30 || true

# Application code: replace everything except .env, storage and the public symlink.
shopt -s nullglob dotglob
for item in "$NEW"/*; do
    name=$(basename "$item")
    case "$name" in public|storage|.env) continue ;; esac
    rm -rf "$APP/$name"
    mv "$item" "$APP/$name"
done
mkdir -p "$APP/bootstrap/cache"

# Web root: replace build/images/index.php/.htaccess; keep storage link and generated thumbs.
# public_html also holds other things (beretta.md, .well-known, cgi-bin): only our files are touched.
rm -rf "$WEB/build" "$WEB/images"
rm -rf "$NEW/public/storage" "$NEW/public/thumbs"
cp -a "$NEW/public/." "$WEB/"
[ -e "$WEB/storage" ] || ln -s "$APP/storage/app/public" "$WEB/storage"
rm -rf "$NEW"

$PHP artisan migrate --force
$PHP artisan optimize:clear >/dev/null
$PHP artisan config:cache && $PHP artisan route:cache && $PHP artisan view:cache
$PHP artisan up
echo "Deployed $REV"
REMOTE
