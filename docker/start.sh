#!/usr/bin/env bash
#
# Container entrypoint: bind Apache to the platform port, prepare the database,
# warm the caches and start the web server.
#
set -euo pipefail

# Platforms such as Render provide the port to listen on (default 10000).
PORT="${PORT:-10000}"
sed -ri "s/^Listen 80\$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Run migrations, retrying briefly while an external database warms up.
for attempt in $(seq 1 10); do
    if php artisan migrate --force; then
        break
    fi
    echo "Database not ready (attempt ${attempt}/10); retrying in 5s..."
    sleep 5
    if [ "${attempt}" = "10" ]; then
        echo "Could not reach the database after 10 attempts." >&2
        exit 1
    fi
done

# Seed the reference data and first administrator (idempotent).
php artisan db:seed --class=ProductionSeeder --force

# Expose the "public" disk through the web root.
php artisan storage:link --force

# Cache config, views and events now that the runtime environment is available.
# (route:cache is skipped because routes/web.php registers a closure route.)
php artisan config:cache
php artisan view:cache
php artisan event:cache

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
