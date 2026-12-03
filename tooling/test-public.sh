#!/usr/bin/env bash
set -euo pipefail

tmp=$(mktemp -d)
export COMPOSER_HOME="$tmp/composer-home"
php bin/dbcms new "$tmp/site" --theme=db-cyber --module=blog --no-interaction
git -C "$tmp/site" init -q
git -C "$tmp/site" add .
git -C "$tmp/site" -c user.name=CI -c user.email=ci@example.test commit -qm 'Generated site'
git clone -q --no-local "$tmp/site" "$tmp/checkout"
cd "$tmp/checkout"
php tools/verify-composer-origins.php
composer install --prefer-dist --no-interaction
npm ci --no-audit --no-fund
export CMS_THEME=db-cyber CMS_BRAND=dbcms CMS_MODULES=blog
npm run build
php artisan test tests/Feature/CmsIntegrationTest.php
