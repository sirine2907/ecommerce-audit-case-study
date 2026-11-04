#!/usr/bin/env bash
# Fix 03: plugins and render-blocking files (audit P3, P4, P5, P6, C5, C7, X2, X4).
# The snippet changes (CDN jQuery, Contact Form 7) are in mu-plugins/fakhar-snippets.php.
set -euo pipefail

# Plugins nothing uses any more, or that cost more than they give:
# - elementor, essential-addons-for-elementor-lite: no page is built with them since fix 02.
# - woocommerce-products-filter: installed but never set up (no filter anywhere),
#   yet it loaded 46 files on every page.
# - yith-woocommerce-quick-view: a pop-up copy of the product page, with buttons
#   that have no name for screen readers (A3).
# - yith-woocommerce-wishlist: no wishlist was ever saved, and it called the
#   REST API on every page and got a 401 error (C7).
# - font-awesome: only Elementor's icon boxes used it, and it asked for a file that returns 404.
$WP plugin deactivate --uninstall \
	elementor \
	essential-addons-for-elementor-lite \
	woocommerce-products-filter \
	yith-woocommerce-quick-view \
	yith-woocommerce-wishlist \
	font-awesome

# The plugins that stay are brought up to date (X2).
$WP plugin update --all

# Theme: turn off what the shop does not use. The theme's own copy of Font
# Awesome stays: the product zoom and sort menu icons need it, and it is served
# from the shop's server, not a CDN.
$WP theme mod set ocean_performance_emoji disabled
$WP theme mod set ocean_performance_lightbox disabled
$WP theme mod set ocean_performance_scroll_effect disabled

# Theme: serve the two Google Fonts from the shop's own server, as WOFF2 (P6).
# The theme checks for a real true, which "wp theme mod set" cannot store.
$WP eval "set_theme_mod( 'ocean_local_google_font', true );"
$WP theme mod set ocean_local_google_font_format woff2
