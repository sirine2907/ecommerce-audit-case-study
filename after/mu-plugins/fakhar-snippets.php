<?php
/**
 * Plugin Name: Fakhar snippets
 * Description: Small tweaks copied from forums and tutorials over time.
 *
 * This file started as an exact copy of the "before" site's snippets:
 * code pasted from blog posts to fix one problem at a time, without
 * measuring what it costs. Each fix removes or replaces a snippet,
 * with a comment that points to the finding in the audit report.
 */

// Audit P1: the three image snippets that were here turned off WordPress's
// 2560 px copy of big uploads, lazy loading and srcset, so every visitor got
// the camera original (3 to 11 MB). They are removed: WordPress's defaults
// already do the right thing.

// Save the smaller copies WordPress makes of each photo as WebP instead of JPEG.
// Same quality, about a third lighter. Every browser in use today shows WebP.
add_filter(
	'image_editor_output_format',
	function ( $formats ) {
		$formats['image/jpeg'] = 'image/webp';
		return $formats;
	}
);

// Audit P5, C5: a snippet here printed a second copy of jQuery (and jQuery UI)
// from a CDN in the <head> of every page, for the birthday date picker. It
// blocked the first paint and broke the date picker. Fix 03 swapped it for
// WordPress's own date picker; fix 04 removed the birthday field, so the date
// picker is gone too.

// Audit P3: Contact Form 7 loads its files on every page, but only the home
// page (newsletter) and the contact page have a form.
add_filter( 'wpcf7_load_js', 'fakhar_page_has_form' );
add_filter( 'wpcf7_load_css', 'fakhar_page_has_form' );
function fakhar_page_has_form() {
	return is_front_page() || is_page( 'contact' );
}

// Audit C2: the checkout used to add five fields (e-mail twice, birthday, title,
// "how did you hear about us") and make company and address line 2 required.
// None of them is needed to deliver an order paid in cash. Now the checkout
// asks only for what the delivery person needs.
add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		foreach ( array( 'billing', 'shipping' ) as $group ) {
			unset( $fields[ $group ][ $group . '_company' ] );
			unset( $fields[ $group ][ $group . '_address_2' ] );
			unset( $fields[ $group ][ $group . '_state' ] );
		}
		return $fields;
	}
);

// Many Tunisian addresses are given without a postcode, so it is optional.
// This filter (not the one above) is the one WooCommerce's address rules use.
add_filter(
	'woocommerce_default_address_fields',
	function ( $fields ) {
		$fields['postcode']['required'] = false;
		return $fields;
	}
);

// Audit C6: WooCommerce shows the Tunisian dinar as "د.ت", which reads oddly
// on a French site. Shops and customers here write "DT".
add_filter(
	'woocommerce_currency_symbol',
	function ( $symbol, $currency ) {
		return 'TND' === $currency ? 'DT' : $symbol;
	},
	10,
	2
);
