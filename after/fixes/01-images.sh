#!/usr/bin/env bash
# Fix 01: images (audit P1, P8).
#
# The snippets that turned off image resizing are gone (see mu-plugins/fakhar-snippets.php).
# Now rebuild every photo's smaller copies: WordPress makes a 2560 px "scaled"
# copy of each camera original, plus the sizes the theme and WooCommerce use,
# all saved as WebP. Old JPEG copies are deleted.
set -euo pipefail

$WP media regenerate --yes
