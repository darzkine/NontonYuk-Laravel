#!/bin/sh
set -e
cd /var/www/html

export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost}}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export SESSION_DRIVER="${SESSION_DRIVER:-file}"
export CACHE_STORE="${CACHE_STORE:-file}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"

# Laravel needs a base64 32-byte key. Generate an ephemeral one when the
# host did not provide a valid APP_KEY (API tokens live in the database,
# so they are not affected by this key changing between restarts).
case "${APP_KEY:-}" in
  base64:*) ;;
  *) APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"; export APP_KEY ;;
esac

# First boot against an empty database: create the schema and seed data.
# On later boots the movies table exists and this block is skipped.
if [ -n "${DB_URL:-}" ]; then
  tries=0
  until psql "$DB_URL" -tAc 'SELECT 1' >/dev/null 2>&1; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
      echo "Database tidak bisa dihubungi setelah 30 percobaan." >&2
      exit 1
    fi
    sleep 2
  done

  HAS_MOVIES="$(psql "$DB_URL" -tAc "SELECT to_regclass('public.movies') IS NOT NULL")"
  if [ "$HAS_MOVIES" != "t" ]; then
    echo "Database kosong, menjalankan skema dan seed NontonYuk..."
    psql "$DB_URL" -v ON_ERROR_STOP=1 -q -c 'CREATE SCHEMA IF NOT EXISTS extensions;'
    for f in 01_schema.sql 02_seed.sql 05_seed_200_movies.sql 06_audit_fixes.sql; do
      echo "  -> database/sql/$f"
      psql "$DB_URL" -v ON_ERROR_STOP=1 -q -f "database/sql/$f"
    done
  fi
fi

# Keep the demo showtimes aligned with today (Asia/Jakarta).
php artisan nontonyuk:schedule || true
php artisan config:cache
php artisan view:cache

# Render (and most PaaS hosts) tell the app which port to listen on.
PORT="${PORT:-80}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

exec "$@"
