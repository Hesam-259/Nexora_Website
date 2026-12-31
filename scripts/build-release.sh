#!/usr/bin/env bash
# Build source and production deployment ZIPs locally (verification helper).
# Usage: scripts/build-release.sh v0.2.1
set -euo pipefail

VERSION="${1:-v0.2.1}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

mkdir -p dist
rm -f "dist/nexora-source-${VERSION}.zip" "dist/nexora-production-${VERSION}.zip"

git archive --format=zip --prefix="nexora-source-${VERSION}/" -o "dist/nexora-source-${VERSION}.zip" HEAD

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
npm ci
npm run build

STAGE="stage/nexora"
rm -rf stage && mkdir -p "$STAGE"
cp -a app bootstrap config database public resources routes storage artisan composer.json composer.lock package.json package-lock.json vite.config.js .env.example "$STAGE/"
cp -a vendor "$STAGE/vendor"
cp -a README.md DEPLOYMENT.md BACKUP-RESTORE.md SECURITY.md RELEASE.md CHANGELOG.md TESTING.md AUDIT-REPORT.md "$STAGE/"
[ -d docs ] && cp -a docs "$STAGE/docs"
[ -d scripts ] && cp -a scripts "$STAGE/scripts"
rm -rf "$STAGE"/storage/logs/* "$STAGE"/storage/framework/cache/* "$STAGE"/storage/framework/sessions/* "$STAGE"/storage/framework/views/* "$STAGE"/storage/app/backups "$STAGE"/storage/app/private/* "$STAGE"/storage/app/public/* "$STAGE"/public/storage "$STAGE"/public/hot
find "$STAGE"/storage/app -maxdepth 2 -type d -exec sh -c 'for d; do [ "$(basename "$d")" = app ] || touch "$d/.gitignore"; done' _ {} +
find "$STAGE"/storage/framework -maxdepth 2 -type d -exec sh -c 'for d; do [ "$(basename "$d")" = framework ] || touch "$d/.gitignore"; done' _ {} +
find "$STAGE" -name '.env' -delete
find "$STAGE"/database -maxdepth 1 -name '*.sqlite*' -delete
(cd "$STAGE" && zip -qr "../../dist/nexora-production-${VERSION}.zip" .)
rm -rf stage

cd dist
sha256sum "nexora-source-${VERSION}.zip" "nexora-production-${VERSION}.zip" > SHA256SUMS.txt
cat SHA256SUMS.txt
