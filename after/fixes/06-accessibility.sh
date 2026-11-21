#!/usr/bin/env bash
# Fix 06: accessibility (audit A1, A2, A5, A6). See 06-accessibility.php and mu-plugins/fakhar-snippets.php.
set -euo pipefail

$WP eval-file "$ROOT/after/fixes/06-accessibility.php"
