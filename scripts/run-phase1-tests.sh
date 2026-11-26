#!/usr/bin/env bash
set -euo pipefail
cd /mnt/c/Users/vravi/Downloads/Bodhini
export PATH="$HOME/bin:$PATH"

./vendor/bin/sail exec -u root laravel.test sh -c 'mkdir -p /var/www/html/vendor/pestphp/pest/.temp /var/www/html/vendor/pestphp/pest-plugin-mutate/src/Cache && chown -R sail:sail /var/www/html/vendor/pestphp/pest/.temp /var/www/html/vendor/pestphp/pest-plugin-mutate 2>/dev/null || true'

./vendor/bin/sail bin pint --format agent app/Casts/AppBrandingCast.php database/migrations/2026_11_23_180100_create_organization_subscription_events_table.php
./vendor/bin/sail artisan test --compact tests/Feature/Phase1SaaSHardeningTest.php tests/Feature/TenantOnboardingTest.php
