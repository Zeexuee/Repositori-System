#!/bin/sh
set -eu

cd /var/www/html

mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

if [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY wajib diisi di file .env sebelum menjalankan container." >&2
    exit 1
fi

ROLE="${CONTAINER_ROLE:-app}"

if [ "$ROLE" = "queue" ]; then
    echo "[queue] Menunggu database dan tabel antrean siap..."
    until su -m -s /bin/sh www-data -c "php -r 'require \"vendor/autoload.php\"; \$app = require \"bootstrap/app.php\"; \$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); exit(Illuminate\\Support\\Facades\\Schema::hasTable(\"jobs\") ? 0 : 1);'" >/dev/null 2>&1; do
        sleep 2
    done

    exec su -m -s /bin/sh www-data -c "php artisan queue:work --sleep=3 --tries=3 --max-time=3600"
fi

su -m -s /bin/sh www-data -c "php artisan storage:link --no-interaction >/dev/null 2>&1 || true"
su -m -s /bin/sh www-data -c "php artisan migrate --force --no-interaction"
su -m -s /bin/sh www-data -c "php artisan optimize --no-interaction"

exec php-fpm
