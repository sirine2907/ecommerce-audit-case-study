#!/usr/bin/env bash
# Fix 04: checkout (audit C1 to C4, C6). The field changes are in mu-plugins/fakhar-snippets.php.
set -euo pipefail

# C1: buy without an account. Returning customers can still log in.
$WP option update woocommerce_enable_guest_checkout yes
$WP option update woocommerce_enable_signup_and_login_from_checkout no

# C3: deliver to the billing address unless the customer ticks "ship to a different address".
$WP option update woocommerce_ship_to_destination billing

# C4: the shop only delivers in Tunisia, so it only sells there. With a single
# country, the list has one entry instead of 251.
$WP option update woocommerce_allowed_countries specific
$WP option update woocommerce_specific_allowed_countries '["TN"]' --format=json
$WP option update woocommerce_ship_to_countries ''

# Found while testing this fix: the phone number was optional, but for cash on
# delivery it is the one thing the delivery person needs to reach the customer.
$WP option update woocommerce_checkout_phone_field required

# Found while testing this fix: bank transfer was listed first and selected by
# default, while the shop is paid in cash on delivery. Cash on delivery goes first.
$WP option update woocommerce_gateway_order '{"cod":0,"bacs":1}' --format=json
