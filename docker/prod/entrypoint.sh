#!/usr/bin/env sh
set -eu

mkdir -p \
    /var/www/html/storage/app/private \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

# Bangun cache config/route/view saat startup memakai environment runtime
# (bukan saat build image, karena nilai .env berbeda per lingkungan).
if [ "${SIMPOBE_CACHE_ON_START:-true}" = "true" ]; then
    case "${1:-}" in
        apache2-foreground)
            php /var/www/html/artisan config:cache --no-interaction
            php /var/www/html/artisan route:cache --no-interaction
            php /var/www/html/artisan view:cache --no-interaction
            ;;
        php)
            case "${2:-} ${3:-}" in
                "artisan queue:work"|"artisan schedule:work")
                    php /var/www/html/artisan config:cache --no-interaction
                    ;;
            esac
            ;;
    esac
fi

exec "$@"
