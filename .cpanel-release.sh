#!/usr/bin/env bash
# Run by .cpanel.yml: deploys $BUILD as releases/<n> of the site in $APP, with .env and storage
# linked from shared/, then points current at it. If a step fails, current stays where it was.
set -euo pipefail

if [ -d "$APP/current" ] && [ ! -L "$APP/current" ]; then
    echo "$APP/current is a folder, not a link to a release (cPanel creates it when the document root is set before the first deploy). Delete it and deploy again." >&2
    exit 1
fi
mkdir -p "$APP/.dep" "$APP/releases"
n=$(( $(cat "$APP/.dep/latest_release" 2>/dev/null || echo 0) + 1 ))
release=$APP/releases/$n
echo "$n" > "$APP/.dep/latest_release"

rsync -a --ignore-existing "$BUILD/storage/" "$APP/shared/storage/"
rsync -a --exclude=/storage "$BUILD/" "$release/"
ln -s "$APP/shared/.env" "$release/.env"
ln -s "$APP/shared/storage" "$release/storage"

cd "$release"
php artisan package:discover
php artisan down --retry=5 --refresh=5
trap 'php "$release/artisan" up' EXIT
# Dev holds only demo data, and its database may have migrations from another pull request.
if grep -qx 'APP_ENV=dev' "$APP/shared/.env"; then
    php artisan migrate:fresh --seed --force
else
    php artisan migrate --force
fi
php artisan optimize
ln -sfn "releases/$n" "$APP/current.new"
mv -T "$APP/current.new" "$APP/current"

cd "$APP/releases"
ls -1 | sort -n | head -n -3 | xargs -r rm -rf
