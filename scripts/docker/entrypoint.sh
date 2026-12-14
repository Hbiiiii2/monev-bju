#!/usr/bin/env sh
set -eu

mkdir -p \
    /app/storage/framework/cache/data \
    /app/storage/framework/sessions \
    /app/storage/framework/views \
    /app/storage/logs \
    /app/storage/app/private \
    /app/storage/app/public \
    /app/bootstrap/cache

chown -R www-data:www-data /app/storage /app/bootstrap/cache

if [ "$#" -gt 0 ]; then
    exec "$@"
fi

ROLE="${CONTAINER_ROLE:-app}"

case "$ROLE" in
    app)
        su -s /bin/sh www-data -c "php artisan storage:link --force"
        if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
            su -s /bin/sh www-data -c "php artisan migrate --force"
        fi
        su -s /bin/sh www-data -c "php artisan optimize"
        exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
        ;;
    worker)
        su -s /bin/sh www-data -c "php artisan config:cache"
        exec su -s /bin/sh www-data -c "exec php artisan queue:work redis --sleep=3 --tries=3 --max-time=3600 --memory=128"
        ;;
    scheduler)
        su -s /bin/sh www-data -c "php artisan config:cache"
        exec su -s /bin/sh www-data -c "exec php artisan schedule:work"
        ;;
    *)
        echo "Unsupported CONTAINER_ROLE: $ROLE" >&2
        exit 1
        ;;
esac
