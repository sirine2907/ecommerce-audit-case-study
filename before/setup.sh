#!/usr/bin/env bash
# Builds the "before" Fakhar shop from scratch in .local/wp.
#
# Needs: PHP 8.2+, a MySQL/MariaDB server with a root user, curl, node (for the photo list).
# Usage (from the repo root):   bash before/setup.sh
# Then serve it:                cd .local/wp && php ../wp-cli.phar server --host=127.0.0.1 --port=8082
#
# Settings can be changed with environment variables:
DB_NAME="${DB_NAME:-fakhar_before}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-}"
DB_HOST="${DB_HOST:-127.0.0.1}"
MYSQL="${MYSQL:-mysql}"
SITE_URL="${SITE_URL:-http://localhost:8082}"

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
LOCAL="$ROOT/.local"
WP_DIR="$LOCAL/wp"
# The original photos are big (up to 5700 px), so resizing them needs memory.
WP="php -d memory_limit=2048M $LOCAL/wp-cli.phar --path=$WP_DIR"

mkdir -p "$LOCAL/photos"

if [ ! -f "$LOCAL/wp-cli.phar" ]; then
	echo "Downloading wp-cli"
	curl -sSL -o "$LOCAL/wp-cli.phar" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
fi

if [ ! -f "$WP_DIR/wp-load.php" ]; then
	echo "Downloading WordPress"
	$WP core download --locale=fr_FR
fi

echo "Creating the database $DB_NAME"
"$MYSQL" -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} -h "$DB_HOST" -e "DROP DATABASE IF EXISTS $DB_NAME; CREATE DATABASE $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

rm -f "$WP_DIR/wp-config.php"
$WP config create --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASS" --dbhost="$DB_HOST" --locale=fr_FR --skip-check
$WP core install --url="$SITE_URL" --title="Fakhar" --admin_user=admin --admin_password=admin --admin_email=admin@fakhar.example --skip-email
# wp-cli can guess a "/wp" sub-folder from --path, so set both URLs ourselves.
$WP option update siteurl "$SITE_URL"
$WP option update home "$SITE_URL"
$WP language core install fr_FR --activate

echo "Installing the theme and plugins"
$WP theme install oceanwp --activate
# One plugin per line in plugins.txt, "slug" or "slug@version".
grep -v '^\s*#' "$ROOT/before/plugins.txt" | grep -v '^\s*$' | while read -r line; do
	slug="${line%@*}"
	if [ "$line" != "$slug" ]; then
		$WP plugin install "$slug" --version="${line#*@}" --activate
	else
		$WP plugin install "$slug" --activate
	fi
done
$WP language plugin install --all fr_FR || true
$WP language theme install --all fr_FR || true

mkdir -p "$WP_DIR/wp-content/mu-plugins"
cp "$ROOT/before/mu-plugins/"*.php "$WP_DIR/wp-content/mu-plugins/"

echo "Downloading the original photos (about 100 MB, only the first time)"
node -e 'for (const p of require(process.argv[1])) console.log(p.key + " " + p.url)' "$ROOT/before/photos.json" | while read -r key url; do
	file="$LOCAL/photos/$key.jpg"
	# Wikimedia limits how fast you can download. Wait between files, and when it
	# answers 429 "too many requests", wait as long as its Retry-After header says.
	tries=0
	until [ -s "$file" ] && [ "$(head -c 2 "$file" | od -An -tx1 | tr -d ' ')" = "ffd8" ]; do
		tries=$((tries + 1))
		if [ "$tries" -gt 5 ]; then
			echo "Could not download $key from $url" >&2
			exit 1
		fi
		rm -f "$file"
		status=$(curl -sSL -A "fakhar-audit-setup/1.0" -D "$LOCAL/photos/headers.txt" -o "$file" -w '%{http_code}' "$url" || echo 000)
		if [ "$status" != "200" ]; then
			wait_for=$(grep -i '^retry-after:' "$LOCAL/photos/headers.txt" | tr -dc '0-9')
			echo "  $key: HTTP $status, waiting ${wait_for:-30} s"
			rm -f "$file"
			sleep "${wait_for:-30}"
		fi
		sleep 5
	done
done

echo "Adding the products and pages"
FAKHAR_PHOTOS="$LOCAL/photos" $WP eval-file "$ROOT/before/seed.php"

$WP rewrite flush
echo "Done. Admin: $SITE_URL/wp-admin (admin / admin)"
