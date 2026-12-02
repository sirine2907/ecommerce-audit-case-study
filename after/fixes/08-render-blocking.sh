#!/usr/bin/env bash
# Fix 08: let pages show before all the CSS and scripts have loaded (audit P3, P4).
# The code is in mu-plugins/fakhar-snippets.php. The CSS for the first screen of
# each kind of page is in after/critical-css/, made with
#   cd audit && SITE=http://localhost:8083 node scripts/critical-css.mjs
set -euo pipefail

mkdir -p "$WP_DIR/wp-content/mu-plugins/critical-css"
cp "$ROOT/after/critical-css/"*.css "$WP_DIR/wp-content/mu-plugins/critical-css/"

# Found in fix 08: on the shop and category pages each product card loaded two
# photos, the second one only shown when the mouse is over the card ("Image
# Swap", the theme's default). On a phone there is no mouse. One photo per card.
$WP theme mod set ocean_woo_product_entry_style featured-image

# Cached pages were saved with the old <head>.
$WP eval 'do_action( "cache_enabler_clear_complete_cache" );'
