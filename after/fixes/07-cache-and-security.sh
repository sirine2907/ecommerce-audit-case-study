#!/usr/bin/env bash
# Fix 07: page cache, scheduled tasks, admin account (audit P7, X1).
# See 07-cache-and-security.php and mu-plugins/fakhar-snippets.php (X3).
set -euo pipefail

# P7: a page cache. Activating it adds WP_CACHE to wp-config.php and the
# advanced-cache.php file that serves the saved pages.
$WP plugin install cache-enabler --version=1.8.17 --activate

# P7: WordPress runs its scheduled tasks (WooCommerce has one every minute)
# by calling its own address while a visitor's page is loading. When the
# server is busy, that visitor waits. Turn this off: on a host, a real cron
# job runs the tasks every 5 minutes instead, with
#   wp cron event run --due-now
$WP config set DISABLE_WP_CRON true --raw

$WP eval-file "$ROOT/after/fixes/07-cache-and-security.php"
