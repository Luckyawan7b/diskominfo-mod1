#!/usr/bin/env sh
set -eu

norm_bool() {
    printf '%s' "$1" | tr -d "\"' " | tr '[:upper:]' '[:lower:]'
}

RUN_MIGRATIONS=$(norm_bool "${RUN_MIGRATIONS:-true}")
FRESH_MIGRATE=$(norm_bool "${FRESH_MIGRATE:-false}")
AUTO_SEED=$(norm_bool "${AUTO_SEED:-false}")
FORCE_SEED=$(norm_bool "${FORCE_SEED:-false}")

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

run_artisan_retry() {
    attempt=1
    max_attempts=10
    until "$@"; do
        if [ "$attempt" -ge "$max_attempts" ]; then
            echo "ERROR: Command '$*' failed after ${max_attempts} attempts." >&2
            exit 1
        fi
        echo "Attempt ${attempt} failed for '$*'; retrying in 3s..." >&2
        attempt=$((attempt + 1))
        sleep 3
    done
}

if [ "$FRESH_MIGRATE" = "true" ]; then
    echo "WARNING: Running fresh database migration (FRESH_MIGRATE=true)..."
    run_artisan_retry php artisan migrate:fresh --force
    FORCE_SEED="true"
    echo "IMPORTANT: Remove or set FRESH_MIGRATE=false after verifying login so future restarts do not wipe data."
elif [ "$RUN_MIGRATIONS" = "true" ]; then
    run_artisan_retry php artisan migrate --force
fi

if [ "$FORCE_SEED" = "true" ]; then
    echo "Force seeding database..."
    php artisan db:seed --force
elif [ "$AUTO_SEED" = "true" ]; then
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

php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    $schema = Illuminate\Support\Facades\Schema::class;
    $db = Illuminate\Support\Facades\DB::class;
    $roles = $schema::hasTable("roles") ? $db::table("roles")->count() : -1;
    $ref = $schema::hasTable("ref_sasaran_nasional") ? $db::table("ref_sasaran_nasional")->count() : -1;
    $users = $schema::hasTable("users") ? $db::table("users")->count() : -1;
    $layanans = $schema::hasTable("layanans") ? $db::table("layanans")->count() : -1;
    $seedDemo = config("app.seed_demo_data", false) ? "true" : "false";
    echo "Database summary: roles={$roles}, ref_sasaran={$ref}, users={$users}, layanans={$layanans}, seed_demo_data={$seedDemo}\n";
'

exec frankenphp run --config /etc/caddy/Caddyfile
