#!/usr/bin/env bash
# Builds the "after" Fakhar shop: a copy of the before site with the fixes applied.
#
# Needs: the before site built first (bash before/setup.sh), and the same tools.
# Usage (from the repo root):   bash after/setup.sh
# Then serve it:                cd .local/wp-after && php ../wp-cli.phar server --host=127.0.0.1 --port=8083
#
# The before site is left untouched, so both can run side by side and be measured
# with the same scripts.
BEFORE_DB="${BEFORE_DB:-fakhar_before}"
DB_NAME="${DB_NAME:-fakhar_after}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"
DB_HOST="${DB_HOST:-127.0.0.1}"
MYSQL="${MYSQL:-mysql}"
MYSQLDUMP="${MYSQLDUMP:-mysqldump}"
BEFORE_URL="${BEFORE_URL:-http://localhost:8082}"
SITE_URL="${SITE_URL:-http://localhost:8083}"

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
LOCAL="$ROOT/.local"
BEFORE_DIR="$LOCAL/wp"
WP_DIR="$LOCAL/wp-after"
WP="php -d memory_limit=2048M $LOCAL/wp-cli.phar --path=$WP_DIR"
DB_ARGS=(-u"$DB_USER" -h "$DB_HOST")
if [ -n "$DB_PASS" ]; then
	DB_ARGS+=(-p"$DB_PASS")
fi

if [ ! -f "$BEFORE_DIR/wp-config.php" ]; then
	echo "Build the before site first: bash before/setup.sh" >&2
	exit 1
fi

echo "Copying the before site files"
rm -rf "$WP_DIR"
cp -r "$BEFORE_DIR" "$WP_DIR"

echo "Copying the database $BEFORE_DB to $DB_NAME"
"$MYSQL" "${DB_ARGS[@]}" -e "DROP DATABASE IF EXISTS $DB_NAME; CREATE DATABASE $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
"$MYSQLDUMP" "${DB_ARGS[@]}" "$BEFORE_DB" | "$MYSQL" "${DB_ARGS[@]}" "$DB_NAME"

rm -f "$WP_DIR/wp-config.php"
$WP config create --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASS" --dbhost="$DB_HOST" --locale=fr_FR --skip-check

echo "Moving the site to $SITE_URL"
$WP search-replace "$BEFORE_URL" "$SITE_URL" --all-tables --quiet
# Elementor saves its data as JSON, where slashes are escaped.
$WP search-replace "${BEFORE_URL//\//\\/}" "${SITE_URL//\//\\/}" --all-tables --quiet
# Elementor caches its CSS in files that still hold the old address.
$WP elementor flush-css

echo "Copying the fixed code"
cp "$ROOT/after/mu-plugins/"*.php "$WP_DIR/wp-content/mu-plugins/"

# Each fix is a numbered script, run in order. They all get the same variables.
export ROOT LOCAL WP_DIR WP SITE_URL
for fix in "$ROOT"/after/fixes/*.sh; do
	[ -e "$fix" ] || continue
	echo "Fix: $(basename "$fix")"
	bash "$fix"
done

$WP cache flush
echo "Done. Serve it with: cd .local/wp-after && php ../wp-cli.phar server --host=127.0.0.1 --port=8083"
