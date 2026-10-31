#!/usr/bin/env bash
# Fix 02: the home page (audit P2). See 02-home-page.php for the details.
set -euo pipefail

$WP eval-file "$ROOT/after/fixes/02-home-page.php"
