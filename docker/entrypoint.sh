#!/bin/sh
set -e
cd /app

mkdir -p storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

# Khoá mã hoá phải giữ nguyên qua các lần chạy, nên lưu trong volume nếu bạn không tự đặt APP_KEY.
if [ -z "$APP_KEY" ]; then
    if [ "$1" = "serve" ] && [ ! -s storage/app/app.key ]; then
        (umask 077; php artisan key:generate --show --no-ansi > storage/app/app.key)
    fi
    APP_KEY="$(cat storage/app/app.key)"
    export APP_KEY
fi

if [ "$1" = "serve" ]; then
    php artisan migrate --force
    php artisan optimize
    exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
fi
exec "$@"
