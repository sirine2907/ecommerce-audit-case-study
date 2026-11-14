#!/usr/bin/env bash
# Fix 05: SEO (audit S1 to S8). See 05-seo.php and mu-plugins/fakhar-snippets.php.
set -euo pipefail

$WP eval-file "$ROOT/after/fixes/05-seo.php"
