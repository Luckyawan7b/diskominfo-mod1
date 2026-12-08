#!/usr/bin/env sh
set -eu

mkdir -p \
    storage/app/public \
    storage/app/private/tmp_exports \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chmod -R 775 storage/app/public

php artisan storage:link --force >/dev/null 2>&1 || true

php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    attempt=1
    max_attempts=10
    until php artisan migrate --force; do
        if [ "$attempt" -ge "$max_attempts" ]; then
            echo "ERROR: Database migration failed after ${max_attempts} attempts." >&2
            exit 1
        fi
        echo "Migration attempt ${attempt} failed; retrying in 3s..." >&2
        attempt=$((attempt + 1))
        sleep 3
    done
fi

if [ "${AUTO_SEED:-false}" = "true" ]; then
    should_seed=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();
        $schema = Illuminate\Support\Facades\Schema::class;
        $db = Illuminate\Support\Facades\DB::class;
        $rolesEmpty = $schema::hasTable("roles") && $db::table("roles")->count() === 0;
        $refEmpty = $schema::hasTable("ref_sasaran_nasional") && $db::table("ref_sasaran_nasional")->count() === 0;
        $seedDemo = (bool) config("app.seed_demo_data", false);
        $usersEmpty = $schema::hasTable("users") && $db::table("users")->count() === 0;
        $layanansEmpty = $schema::hasTable("layanans") && $db::table("layanans")->count() === 0;
        echo ($rolesEmpty || $refEmpty || ($seedDemo && ($usersEmpty || $layanansEmpty))) ? "yes" : "no";
    ')

    if [ "$should_seed" = "yes" ]; then
        echo "Seeding database..."
        php artisan db:seed --force
    else
        echo "Skipping seed (database already initialized)."
    fi
fi

exec frankenphp run --config /etc/caddy/Caddyfile
