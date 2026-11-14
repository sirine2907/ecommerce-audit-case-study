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

// Audit S2, S4, S8: SEO tags, without an SEO plugin. WordPress already prints
// the title, and the canonical URL on single pages. This adds:
// - a meta description: the product's description, the category's description,
//   or the page's excerpt (Pages > Edit > Excerpt in the admin);
// - a canonical URL on the shop and category pages, so "?orderby=" and
//   "?products-per-page=" links count as the same page;
// - Open Graph tags, so a link shared on Facebook or WhatsApp shows a photo.
add_post_type_support( 'page', 'excerpt' );

function fakhar_meta_description() {
	$text = '';
	if ( is_singular( 'product' ) ) {
		$text = get_post_field( 'post_content', get_queried_object_id() );
	} elseif ( is_product_taxonomy() ) {
		$text = term_description();
	} elseif ( is_shop() ) {
		$text = get_post_field( 'post_excerpt', wc_get_page_id( 'shop' ) );
	} elseif ( is_singular() ) {
		$text = get_post_field( 'post_excerpt', get_queried_object_id() );
	}
	$text = trim( wp_strip_all_tags( strip_shortcodes( (string) $text ) ) );
	return wp_html_excerpt( $text, 155, '…' );
}

function fakhar_canonical_url() {
	if ( is_singular() ) {
		return wp_get_canonical_url();
	}
	if ( is_shop() ) {
		$url = get_permalink( wc_get_page_id( 'shop' ) );
	} elseif ( is_product_taxonomy() ) {
		$url = get_term_link( get_queried_object() );
	} else {
		return '';
	}
	$page = (int) get_query_var( 'paged' );
	if ( $page > 1 ) {
		$url = trailingslashit( $url ) . user_trailingslashit( 'page/' . $page );
	}
	return $url;
}

function fakhar_share_image() {
	if ( is_singular() && has_post_thumbnail() ) {
		return get_the_post_thumbnail_url( null, 'large' );
	}
	// Everywhere else, the photo at the top of the home page.
	return (string) get_the_post_thumbnail_url( (int) get_option( 'page_on_front' ), 'large' );
}

add_action(
	'wp_head',
	function () {
		// WooCommerce already tells search engines to skip these pages.
		if ( is_cart() || is_checkout() || is_account_page() || is_search() || is_404() ) {
			return;
		}
		$description = fakhar_meta_description();
		$canonical   = fakhar_canonical_url();

		if ( $description ) {
			echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
		}
		if ( $canonical && ! is_singular() ) {
			echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
		}

		$open_graph = array(
			'og:type'        => is_singular( 'product' ) ? 'product' : 'website',
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:locale'      => 'fr_FR',
			'og:title'       => wp_get_document_title(),
			'og:description' => $description,
			'og:url'         => $canonical,
			'og:image'       => fakhar_share_image(),
		);
		foreach ( $open_graph as $property => $content ) {
			if ( $content ) {
				echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $content ) . '">' . "\n";
			}
		}
	},
	5
);

// Audit S3: the sitemap is WordPress's own (/wp-sitemap.xml), on again now that
// the site can be indexed. Leave out the author pages: they only repeat the
// shop's content, and they show the admin's user name.
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);
