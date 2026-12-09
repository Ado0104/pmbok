#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if [ ! -f public/build/manifest.json ]; then
    if [ ! -d node_modules ]; then
        npm ci --no-audit --no-fund
    fi
    npm run build
fi

if grep -q '^APP_KEY=$' .env; then
    php artisan key:generate --force
fi

exec "$@"
