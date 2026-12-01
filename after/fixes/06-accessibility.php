<?php
/**
 * Fix 06: accessibility (audit A1, A2, A5, A6).
 *
 * A3 (quick-view buttons) and A4 (company field) are already gone: the
 * quick-view plugin was removed in fix 03 and the company field in fix 04.
 * The quantity buttons and the pagination arrows are fixed in
 * mu-plugins/fakhar-snippets.php.
 *
 * Run with: wp eval-file after/fixes/06-accessibility.php
 */

// A2: the pale pink (#e9b8a0) was used for links, buttons and prices. On
// white it has a contrast of 1.8:1, and text needs 4.5:1. The pink stays on
// borders and backgrounds. Text in the brand colour uses a darker terracotta
// (#9c4f35, 5.9:1), and the hover colour is darker still.
set_theme_mod( 'ocean_primary_color', '#9c4f35' );
set_theme_mod( 'ocean_hover_primary_color', '#8f4a33' );
set_theme_mod( 'ocean_links_color', '#9c4f35' );
set_theme_mod( 'ocean_links_color_hover', '#8f4a33' );

// Buttons were never in the brand colour: the theme's own default teal was
// used. They use the terracotta too, so the shop has one accent colour.
set_theme_mod( 'ocean_theme_button_bg', '#9c4f35' );
set_theme_mod( 'ocean_theme_button_hover_bg', '#8f4a33' );

// A2: body text was light grey (#a3a3a3, 2.5:1) in a thin font weight. Now
// dark grey (#595959, 7:1) in the normal weight.
$body = get_theme_mod( 'body_typography', array() );
$body['color']       = '#595959';
$body['font-weight'] = '400';
set_theme_mod( 'body_typography', $body );

// A1 and A2: the Customizer's extra CSS. The old one started with
// "*:focus { outline: none !important; }", which hid where keyboard users
// are on the page. It is replaced with:
// - a clear outline on the focused link, button or field;
// - darker versions of the theme's own pale colours (grey categories, green
//   prices, grey "add to cart" text);
// - bigger tap targets on phones (A5): links of 17 to 20 px get some padding,
//   radio buttons and checkboxes go from 13 px to 20 px.
// The two old rules that made the "add to cart" buttons and the menu icon
// smaller are gone too.
wp_update_custom_css_post(
	'/* Show where the keyboard is (audit A1). Only for keyboard use, not mouse clicks. */
:focus-visible { outline: 2px solid #9c4f35 !important; outline-offset: 2px; }

/* Readable colours: at least 4.5:1 on white (audit A2). */
.price, .amount, .woocommerce ul.products li.product .price .amount { color: #9c4f35; }
.woocommerce del { opacity: 1; }
.woocommerce .price del, .woocommerce div.product div.summary .price del,
.woocommerce ul.products li.product .price del .amount { color: #6b6b6b; }
.woocommerce div.product .woocommerce-tabs ul.tabs li a { color: #595959; }
/* The sort menu is the theme\'s own drop-down over an invisible native one.
   The native one faded out over 0.3 s; now it is invisible at once. */
.woocommerce .woocommerce-ordering .orderby { transition: none; }
.woocommerce ul.products li.product li.category a,
.product_meta .posted_in a,
.woocommerce .woocommerce-ordering .theme-select,
.woocommerce .woocommerce-ordering .orderby,
.woocommerce-info { color: #595959; }
.woocommerce ul.products li.product .button,
.sidebar-container.widget-area a { color: #9c4f35; }
.woocommerce div.product div.summary p.in-stock { color: #3d7a2c; }
.quantity .qty, .quantity .minus, .quantity .plus { color: #595959; }
/* Links inside a sentence are underlined, so they don\'t rely on colour alone. */
.entry-content p a, .woocommerce-privacy-policy-text a, .woocommerce-info a,
.woocommerce-terms-and-conditions-checkbox-text a { text-decoration: underline; }

/* Bigger tap targets: at least 24 px high (audit A5). */
.topbar-content a,
.site-breadcrumbs a,
#footer-bottom a,
.woocommerce ul.products li.product li.category a,
.product_meta .posted_in a,
.oceanwp-mobile-menu-icon a,
.wc-block-product-categories-list a,
.woocommerce-cart-form td.product-name a { display: inline-block; padding: 4px 0; line-height: 1.5; }
#cookie-notice .cn-close-icon { width: 24px; height: 24px; }
.site-breadcrumbs .trail-begin a { min-width: 24px; text-align: center; }
/* The theme prints "line-height: 1" for these after this CSS; [rel] makes this rule win. */
.woocommerce ul.products li.product li.category a[rel] { line-height: 1.5; }
.woocommerce ul.products li.product .woo-entry-inner li.title a { display: block; padding: 2px 0; }
.woo-entry-image a, .woocommerce-product-gallery__image a, .owp-nav-thumb a, td.product-thumbnail a { display: block; }
input[type="radio"], input[type="checkbox"] { width: 20px; height: 20px; accent-color: #9c4f35; }'
);

// Found by Lighthouse in this fix: the cookie banner's button was teal
// (#00a99d) with white text, 2.9:1. It uses the terracotta too.
$cookie_options                     = get_option( 'cookie_notice_options', array() );
$cookie_options['colors']['button'] = '#9c4f35';
update_option( 'cookie_notice_options', $cookie_options );

// Found by Lighthouse in this fix: on the home page, the three "Livraison
// rapide / Paiement à la livraison / Fait main" headings were level 3 right
// after the level 1 title. Screen reader users jump between headings, and a
// missing level 2 looks like a missing section. They become level 2.
$home    = get_post( (int) get_option( 'page_on_front' ) );
$content = str_replace(
	array( '<!-- wp:heading {"level":3} -->', '<h3 class="wp-block-heading">', '</h3>' ),
	array( '<!-- wp:heading -->', '<h2 class="wp-block-heading">', '</h2>' ),
	$home->post_content
);
wp_update_post( array( 'ID' => $home->ID, 'post_content' => $content ) );

// A6: the sidebars still had WordPress's default widgets, in English:
// search, "Recent Posts", "Recent Comments", "Archives" and "Categories" of a
// blog the shop doesn't have. The shop sidebar now has a product search and
// the product categories, in French. The second sidebar is emptied.
$blocks = get_option( 'widget_block', array() );

$blocks[2] = array(
	'content' => '<!-- wp:search {"label":"Rechercher un produit","buttonText":"Rechercher","query":{"post_type":"product"}} /-->',
);
$blocks[3] = array(
	'content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Catégories</h2><!-- /wp:heading --><!-- wp:woocommerce/product-categories {"hasCount":false} /--></div><!-- /wp:group -->',
);
unset( $blocks[4], $blocks[5], $blocks[6] );
update_option( 'widget_block', $blocks );

$sidebars              = get_option( 'sidebars_widgets', array() );
$sidebars['sidebar']   = array( 'block-2', 'block-3' );
$sidebars['sidebar-2'] = array();
update_option( 'sidebars_widgets', $sidebars );

WP_CLI::success( 'Fix 06: colours, focus outline, tap targets and sidebar done.' );
