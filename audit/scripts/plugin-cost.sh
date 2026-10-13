#!/usr/bin/env bash
# How much server time does each plugin cost?
# Turns each plugin off in turn, measures how long the server takes to build
# the home page and a product page, then turns the plugin back on.
#
# Usage (from the repo root, with the site running):
#   bash audit/scripts/plugin-cost.sh [label]
# Saves audit/results/<label>/plugin-cost.json
set -euo pipefail

LABEL="${1:-before}"
SITE="${SITE:-http://localhost:8082}"
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
WP="php $ROOT/.local/wp-cli.phar --path=$ROOT/.local/wp"
PAGES=("/" "/produit/frise-florale/")
RUNS=5
OUT="$ROOT/audit/results/$LABEL/plugin-cost.json"

# Median server time in milliseconds for one page (time to first byte).
measure() {
	local times=()
	curl -s -o /dev/null "$SITE$1" # first request warms the PHP opcode cache
	for _ in $(seq $RUNS); do
		times+=("$(curl -s -o /dev/null -w '%{time_starttransfer}' "$SITE$1")")
	done
	printf '%s\n' "${times[@]}" | sort -n | sed -n "$(((RUNS + 1) / 2))p" | awk '{ printf "%d", $1 * 1000 }'
}

all_pages() {
	local first=1
	for page in "${PAGES[@]}"; do
		[ $first -eq 1 ] || printf ', '
		printf '"%s": %s' "$page" "$(measure "$page")"
		first=0
	done
}

echo "Measuring with every plugin on"
{
	echo '{'
	echo "  \"all plugins\": { $(all_pages) },"
	# WooCommerce stays on: without it there is no shop to measure.
	plugins=$($WP plugin list --status=active --field=name | grep -v '^woocommerce$')
	count=$(echo "$plugins" | wc -l)
	i=0
	for plugin in $plugins; do
		i=$((i + 1))
		echo "Without $plugin" >&2
		$WP plugin deactivate "$plugin" --quiet
		printf '  "without %s": { %s }' "$plugin" "$(all_pages)"
		$WP plugin activate "$plugin" --quiet
		[ $i -lt "$count" ] && echo ',' || echo
	done
	echo '}'
} > "$OUT"

echo "Saved $OUT"
cat "$OUT"
