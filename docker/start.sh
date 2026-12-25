#!/bin/sh
set -e

if [ -z "$APP_KEY" ]; then
    echo "Railway is missing APP_KEY. Generate one with: php artisan key:generate --show"
    exit 1
fi

if [ -z "$DATABASE_URL" ] && [ -z "$DB_HOST" ]; then
    echo "Railway is missing database credentials. Set DB_HOST (and related DB_*) or DATABASE_URL."
    exit 1
fi

# Aiven (and similar) require TLS. Prefer a baked CA file; optionally materialize
# one from AIVEN_CA_B64 so deploys can rotate the project CA without a rebuild.
if [ -n "${AIVEN_CA_B64:-}" ]; then
    mkdir -p /app/storage/certs
    printf '%s' "$AIVEN_CA_B64" | base64 -d > /app/storage/certs/aiven-ca.pem
    chmod 644 /app/storage/certs/aiven-ca.pem
fi

php artisan migrate --force --no-interaction
php artisan db:seed --class=Database\\Seeders\\WorldSeeder --force --no-interaction
mkdir -p /app/storage/app/public/profile-photos/originals /app/storage/app/public/schools
# Public disk logos/uploads need public/storage → storage/app/public.
php artisan storage:link --force --no-interaction
# A deploy can replace the container disk. Put kept photos and logos back.
php artisan skuul:restore-public-files --no-interaction
# Fail the deploy when a known Postgres chain break still lives in the queries.
php artisan skuul:smoke-queries --no-interaction
php -r "echo 'PHP memory_limit='.ini_get('memory_limit').PHP_EOL;"
# artisan serve is otherwise single-threaded. Autom8 partner callbacks must be
# able to land while a Livewire WhatsApp request is still waiting on Autom8.
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}" --no-reload
