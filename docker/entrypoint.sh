#!/usr/bin/env bash
# Container start-up for the UEW Innovation Hub.
# Runs on every boot; every step is idempotent.
set -euo pipefail

cd /var/www/html

# 1. Listen on the port the platform gives us (Render sets PORT).
PORT="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# 2. Application key. Render's `generateValue` produces 32 random bytes in
#    base64 without the "base64:" prefix Laravel expects, so add it.
if [[ -z "${APP_KEY:-}" ]]; then
    echo "ERROR: APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
    exit 1
fi
if [[ "${APP_KEY}" != base64:* ]]; then
    export APP_KEY="base64:${APP_KEY}"
fi

# 3. Cache configuration, routes, views and events using the runtime environment.
php artisan optimize

mkdir -p storage/app/gallery storage/app/private
chown -R www-data:www-data storage bootstrap/cache

# Process role. One image runs as the web server (default) or as a dedicated
# background process, so web traffic and background work scale and fail
# independently. The platform restarts a role that exits (no shell loop):
#   CONTAINER_ROLE=web        Apache (+ in-container worker/scheduler unless disabled)
#   CONTAINER_ROLE=worker     queue worker only (set RUN_QUEUE_WORKER=false on web)
#   CONTAINER_ROLE=scheduler  scheduled maintenance only (set RUN_SCHEDULER=false on web)
# Background roles skip migrations and seeding; the web service owns the schema.
case "${CONTAINER_ROLE:-web}" in
    worker)
        exec runuser -u www-data -- php artisan queue:work --sleep=3 --tries=3 --max-time=3600 --memory=128
        ;;
    scheduler)
        exec runuser -u www-data -- php artisan schedule:work
        ;;
    web) ;;
    *)
        echo "ERROR: CONTAINER_ROLE must be web, worker or scheduler (got '${CONTAINER_ROLE}')." >&2
        exit 1
        ;;
esac

# 4. Database schema and first administrator.
#
# SQLite: the web server runs as www-data and must be able to write both the
# database file and its directory (SQLite creates journal files next to it).
# Boot steps run as root, so without this the file ends up root-owned and every
# write fails with "attempt to write a readonly database".
if [[ "${DB_CONNECTION:-sqlite}" == "sqlite" ]]; then
    SQLITE_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    if [[ "${SQLITE_PATH}" != ":memory:" ]]; then
        mkdir -p "$(dirname "${SQLITE_PATH}")"
        touch "${SQLITE_PATH}"
        chown www-data:www-data "$(dirname "${SQLITE_PATH}")" "${SQLITE_PATH}"
        chmod 664 "${SQLITE_PATH}"
        echo "WARNING: using SQLite at ${SQLITE_PATH}. On hosts with an ephemeral disk (Render free plan) every deploy ERASES all data. Use PostgreSQL (DB_CONNECTION=pgsql, DB_URL)." >&2
    fi
fi

if [[ "${RUN_MIGRATIONS:-true}" == "true" ]]; then
    php artisan migrate --force
fi

if [[ -n "${ADMIN_EMAIL:-}" ]]; then
    php artisan hub:create-admin
fi

# Default About / FAQ / Privacy / Terms pages (never overwrites edits).
php artisan db:seed --class=PageSeeder --force

if [[ "${SEED_DEMO_DATA:-false}" == "true" ]]; then
    php artisan db:seed --force
fi

# Accounts must never keep a well-known default password (e.g. demo accounts
# seeded before SEED_PASSWORD was set). Moves them to SEED_PASSWORD.
php artisan hub:secure-demo-accounts || echo "WARNING: some accounts still use a default password; set SEED_PASSWORD" >&2

# Configuration risks (debug, weak passwords, log mailer, wiped disks) in the boot log.
php artisan hub:doctor || echo "WARNING: hub:doctor found critical configuration problems (see above)" >&2

# 5. Copy legacy report/newsletter PDFs onto the documents disk (skips existing files).
php artisan hub:import-documents || echo "WARNING: legacy document import failed" >&2

# Boot steps above ran as root; hand any SQLite files they created (journal,
# -wal, -shm) back to the web server before it starts.
if [[ -n "${SQLITE_PATH:-}" && "${SQLITE_PATH}" != ":memory:" ]]; then
    chown www-data:www-data "$(dirname "${SQLITE_PATH}")" "${SQLITE_PATH}"* 2>/dev/null || true
fi

# 6. Background queue worker for e-mail, restarted if it exits.
#    For larger deployments run a separate worker service instead (RUN_QUEUE_WORKER=false).
if [[ "${RUN_QUEUE_WORKER:-true}" == "true" && "${QUEUE_CONNECTION:-database}" != "sync" ]]; then
    (
        while true; do
            runuser -u www-data -- php artisan queue:work --sleep=3 --tries=3 --max-time=3600 --memory=128 || true
            sleep 2
        done
    ) &
fi

# 7. Scheduler (pruning expired codes and old failed jobs; see routes/console.php).
#    With several containers keep it on one only (RUN_SCHEDULER=false elsewhere).
if [[ "${RUN_SCHEDULER:-true}" == "true" ]]; then
    (
        while true; do
            runuser -u www-data -- php artisan schedule:work || true
            sleep 5
        done
    ) &
fi

exec "$@"
