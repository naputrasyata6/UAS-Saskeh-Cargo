#!/usr/bin/env sh
set -eu

# Map Railway MySQL variables to Laravel DB_* variables if DB_* are not explicitly set
export DB_CONNECTION="${DB_CONNECTION:-mysql}"
if [ -z "${DB_URL:-}" ] && [ -n "${MYSQL_URL:-}" ]; then
    export DB_URL="${MYSQL_URL}"
fi
if [ -z "${DB_HOST:-}" ] && [ -n "${MYSQLHOST:-}" ]; then
    export DB_HOST="${MYSQLHOST}"
    export DB_PORT="${MYSQLPORT:-3306}"
    export DB_DATABASE="${MYSQLDATABASE:-railway}"
    export DB_USERNAME="${MYSQLUSER:-root}"
    export DB_PASSWORD="${MYSQLPASSWORD:-}"
fi

# Ensure writable runtime directories exist
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Fallback APP_KEY if not provided in Railway Variables
if [ -z "${APP_KEY:-}" ]; then
    echo "WARNING: APP_KEY is not set. Generating an ephemeral key for this boot."
    export APP_KEY="$(php artisan key:generate --show)"
fi

php artisan config:clear
php artisan migrate --force

# Seed demo data once when users table is empty (if SEED_ON_EMPTY=true)
if [ "${SEED_ON_EMPTY:-true}" = "true" ]; then
    USER_COUNT=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        try {
            echo Illuminate\Support\Facades\DB::table("users")->count();
        } catch (Throwable $e) {
            echo "-1";
        }
    ')
    if [ "${USER_COUNT}" = "0" ]; then
        php artisan db:seed --force
    fi
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
