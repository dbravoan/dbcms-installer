#!/usr/bin/env bash
set -euo pipefail

tmp=$(mktemp -d)
export COMPOSER_HOME="$tmp/composer-home"
php bin/dbcms new "$tmp/site" --theme=db-cyber --module=blog --no-interaction
cd "$tmp/site"
mkdir -p packages/site-example
cat > packages/site-example/composer.json <<'JSON'
{"name":"site/example","version":"1.0.0","type":"library"}
JSON
composer config repositories.site '{"type":"path","url":"packages/site-example","options":{"symlink":false}}'
composer require site/example:1.0.0 --no-scripts --no-interaction
git -C "$tmp/site" init -q
git -C "$tmp/site" add .
git -C "$tmp/site" -c user.name=CI -c user.email=ci@example.test commit -qm 'Generated site'
git clone -q --no-local "$tmp/site" "$tmp/checkout"
cd "$tmp/checkout"
php tools/verify-composer-origins.php
composer install --prefer-dist --no-interaction
cp .env.example .env
php artisan key:generate
php artisan test tests/Feature/CmsIntegrationTest.php
GITHUB_SHA=$(git rev-parse HEAD) bash .github/scripts/build.sh "$tmp/application.tar.gz"
test -f vendor/site/example/composer.json
test ! -L vendor/site/example
tar -tzf "$tmp/application.tar.gz" ./vendor/site/example/composer.json ./public/build/manifest.json
