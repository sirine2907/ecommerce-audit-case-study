<?php
/**
 * Fills the "before" Fakhar shop: settings, photos, products, pages, menu
 * and an Elementor home page.
 *
 * Run by before/setup.sh with: wp eval-file before/seed.php
 * FAKHAR_PHOTOS must point to the folder with the downloaded photos.
 */

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$photo_dir = getenv( 'FAKHAR_PHOTOS' );
if ( ! $photo_dir || ! is_dir( $photo_dir ) ) {
	WP_CLI::error( 'Set FAKHAR_PHOTOS to the photo folder.' );
}

/*
 * Store settings
 */
update_option( 'blogdescription', 'Poterie artisanale de Nabeul' );
update_option( 'blog_public', 0 ); // Left on from when the site was being built.
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%year%/%monthnum%/%postname%/' );
update_option( 'timezone_string', 'Africa/Tunis' );

update_option( 'woocommerce_store_address', '12 rue des Potiers' );
update_option( 'woocommerce_store_city', 'Nabeul' );
update_option( 'woocommerce_store_postcode', '8000' );
update_option( 'woocommerce_default_country', 'TN' );
update_option( 'woocommerce_currency', 'TND' );
update_option( 'woocommerce_price_num_decimals', 3 );
update_option( 'woocommerce_price_decimal_sep', ',' );
update_option( 'woocommerce_price_thousand_sep', ' ' );
update_option( 'woocommerce_currency_pos', 'right_space' );
update_option( 'woocommerce_allowed_countries', 'all' );
update_option( 'woocommerce_ship_to_countries', '' );
update_option( 'woocommerce_calc_taxes', 'no' );
update_option( 'woocommerce_enable_coupons', 'yes' );
update_option( 'woocommerce_ship_to_destination', 'shipping' ); // "Ship to a different address" open by default.

// Customers must create an account to order, and choose a username and password.
update_option( 'woocommerce_enable_guest_checkout', 'no' );
update_option( 'woocommerce_enable_checkout_login_reminder', 'yes' );
update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
update_option( 'woocommerce_registration_generate_username', 'no' );
update_option( 'woocommerce_registration_generate_password', 'no' );

update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
update_option( 'woocommerce_task_list_hidden', 'yes' );
update_option( 'woocommerce_coming_soon', 'no' );

// Payments: cash on delivery and bank transfer.
update_option(
	'woocommerce_cod_settings',
	array(
		'enabled'     => 'yes',
		'title'       => 'Paiement à la livraison',
		'description' => 'Payez en espèces à la livraison.',
	)
);
update_option(
	'woocommerce_bacs_settings',
	array(
		'enabled'     => 'yes',
		'title'       => 'Virement bancaire',
		'description' => 'Faites votre virement sur notre compte. Votre commande sera envoyée après réception.',
	)
);

// One flat delivery price for the whole country.
$zone = new WC_Shipping_Zone();
$zone->set_zone_name( 'Tunisie' );
$zone->add_location( 'TN', 'country' );
$zone->save();
$instance_id = $zone->add_shipping_method( 'flat_rate' );
update_option(
	'woocommerce_flat_rate_' . $instance_id . '_settings',
	array(
		'title'      => 'Livraison',
		'tax_status' => 'none',
		'cost'       => '8',
	)
);

/*
 * Photos: the original files go straight into the media library.
 */
$photos = json_decode( file_get_contents( dirname( __FILE__ ) . '/photos.json' ), true );
$media  = array();
foreach ( $photos as $photo ) {
	$source = $photo_dir . '/' . $photo['key'] . '.jpg';
	// Phone-style file names, the way photos usually get uploaded.
	$tmp = wp_tempnam( $photo['key'] );
	copy( $source, $tmp );
	$file = array(
		'name'     => 'IMG_' . ( 4000 + count( $media ) * 7 ) . '.jpg',
		'tmp_name' => $tmp,
	);
	$id = media_handle_sideload( $file, 0 );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $photo['key'] . ': ' . $id->get_error_message() );
	}
	$media[ $photo['key'] ] = $id;
	WP_CLI::log( 'Photo ' . $photo['key'] );
}

/*
 * Categories and products
 */
$categories = array(
	'assiettes' => 'Assiettes et plats',
	'bols'      => 'Bols et tasses',
	'jarres'    => 'Jarres et vases',
	'carreaux'  => 'Carreaux',
	'cuisine'   => 'Cuisine',
);
$cat_ids    = array();
foreach ( $categories as $slug => $name ) {
	$term              = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
	$cat_ids[ $slug ] = $term['term_id'];
}

$short = 'Fait main à Nabeul. Chaque pièce est unique.';

// name, category, price, sale price, main photo, gallery photos, description.
$products = array(
	array( 'Assiette décor poissons', 'assiettes', '45', '', 'assiette-poissons', array( 'plats-souk' ), 'Assiette ronde peinte à la main avec un décor de poissons, motif traditionnel de Nabeul. Diamètre 26 cm. Passe au lave-vaisselle.' ),
	array( 'Lot d\'assiettes de Kairouan', 'assiettes', '120', '99', 'assiettes-kairouan', array( 'plats-souk', 'etagere-ceramique' ), 'Six assiettes plates aux couleurs vives, décors variés. Diamètre 24 cm.' ),
	array( 'Plats creux berbères', 'assiettes', '85', '', 'plats-creux', array( 'plats-jarres' ), 'Plats creux en terre cuite émaillée, motifs berbères tracés à la main.' ),
	array( 'Bols berbères (lot de 4)', 'bols', '60', '', 'bols-berberes', array( 'plats-creux' ), 'Quatre bols en céramique blanche et noire, parfaits pour la chorba.' ),
	array( 'Tasse verte', 'bols', '18', '', 'tasse-verte', array(), 'Grande tasse peinte en vert et noir. 35 cl.' ),
	array( 'Service à café en terre cuite', 'bols', '75', '', 'service-cafe', array(), 'Zezwa en terre cuite et quatre tasses pour le café turc.' ),
	array( 'Petit tajine et son plateau', 'cuisine', '38', '', 'petit-tajine', array(), 'Petit tajine bleu et blanc avec son plateau, pour servir les olives ou la harissa.' ),
	array( 'Jarre à eau', 'jarres', '140', '', 'jarre-eau', array( 'poterie-brute' ), 'Grande jarre en terre cuite qui garde l\'eau fraîche. Hauteur 45 cm.' ),
	array( 'Pots à couvercle bleus', 'jarres', '95', '', 'pots-bleus', array(), 'Deux pots à couvercle émaillés bleu nuit, ajourés.' ),
	array( 'Vases de Nabeul', 'jarres', '55', '', 'vases-nabeul', array( 'lanternes' ), 'Vase peint à la main, finition émaillée. Plusieurs couleurs.' ),
	array( 'Jarres et plats berbères', 'jarres', '110', '', 'plats-jarres', array(), 'Ensemble de deux jarres et deux plats aux motifs berbères.' ),
	array( 'Pots en terre brute', 'cuisine', '35', '', 'poterie-brute', array(), 'Pots en terre cuite non émaillée pour la cuisson lente.' ),
	array( 'Carreau peint à la main', 'carreaux', '14', '', 'carreau-etoile', array(), 'Carreau en faïence peint à la main. 15 x 15 cm.' ),
	array( 'Carreau peint à la main', 'carreaux', '14', '', 'carreau-fleuri', array(), 'Carreau en faïence peint à la main. 15 x 15 cm.' ),
	array( 'Carreau peint à la main', 'carreaux', '14', '', 'carreau-rosace', array(), 'Carreau en faïence peint à la main. 15 x 15 cm.' ),
	array( 'Carreau peint à la main', 'carreaux', '14', '', 'carreau-palmette', array(), 'Carreau en faïence peint à la main. 15 x 15 cm.' ),
	array( 'Carreau peint à la main', 'carreaux', '14', '', 'carreau-oeillets', array(), 'Carreau en faïence peint à la main. 15 x 15 cm.' ),
	array( 'Frise florale', 'carreaux', '16', '', 'frise-florale', array(), 'Carreau de frise en faïence, 30 x 15 cm.' ),
);

foreach ( $products as $i => $data ) {
	list( $name, $cat, $price, $sale, $image, $gallery, $description ) = $data;
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_sku( 'FK-' . str_pad( $i + 1, 3, '0', STR_PAD_LEFT ) );
	$product->set_regular_price( $price );
	if ( $sale ) {
		$product->set_sale_price( $sale );
	}
	$product->set_description( $description );
	$product->set_short_description( $short );
	$product->set_category_ids( array( $cat_ids[ $cat ] ) );
	$product->set_image_id( $media[ $image ] );
	$product->set_gallery_image_ids(
		array_map(
			function ( $key ) use ( $media ) {
				return $media[ $key ];
			},
			$gallery
		)
	);
	$product->set_manage_stock( true );
	$product->set_stock_quantity( 5 + $i );
	$product->set_weight( '1' );
	$product->save();
}
WP_CLI::log( count( $products ) . ' products' );

/*
 * Pages
 */
function fakhar_page( $title, $content, $status = 'publish' ) {
	return wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => $status,
			'post_title'   => $title,
			'post_content' => $content,
		)
	);
}

// WooCommerce creates its own shop pages when it is activated. Remove them so ours keep clean URLs.
foreach ( array( 'shop', 'cart', 'checkout', 'myaccount', 'terms', 'refund_returns' ) as $wc_page ) {
	$old_id = (int) get_option( 'woocommerce_' . $wc_page . '_page_id' );
	if ( $old_id ) {
		wp_delete_post( $old_id, true );
	}
}
$refund_page = get_page_by_path( 'refund_returns' );
if ( $refund_page ) {
	wp_delete_post( $refund_page->ID, true );
}

$shop_id     = fakhar_page( 'Boutique', '' );
$cart_id     = fakhar_page( 'Panier', '[woocommerce_cart]' );
$checkout_id = fakhar_page( 'Commande', '[woocommerce_checkout]' );
$account_id  = fakhar_page( 'Mon compte', '[woocommerce_my_account]' );
$terms_id    = fakhar_page( 'Conditions générales de vente', '<p>Conditions générales de vente à venir.</p>' );
update_option( 'woocommerce_shop_page_id', $shop_id );
update_option( 'woocommerce_cart_page_id', $cart_id );
update_option( 'woocommerce_checkout_page_id', $checkout_id );
update_option( 'woocommerce_myaccount_page_id', $account_id );
update_option( 'woocommerce_terms_page_id', $terms_id );

$about_id = fakhar_page(
	'À propos',
	'<p>Fakhar est un petit atelier de poterie à Nabeul. Nous façonnons et peignons chaque pièce à la main, comme nos parents avant nous.</p><p><img src="' . wp_get_attachment_url( $media['atelier'] ) . '"></p><p><img src="' . wp_get_attachment_url( $media['four-atelier'] ) . '"></p>'
);

// Contact page: the default Contact Form 7 form and a Google Maps embed.
$forms   = WPCF7_ContactForm::find();
$form_id = $forms ? $forms[0]->id() : 0;
$contact_id = fakhar_page(
	'Contact',
	'<p>Une question ? Écrivez-nous !</p>[contact-form-7 id="' . $form_id . '"]<p><iframe src="https://maps.google.com/maps?q=Nabeul%2C%20Tunisie&output=embed" width="100%" height="400" style="border:0"></iframe></p>'
);

// The delivery page was never finished, but the footer links to it.
$delivery_id = fakhar_page( 'Livraison et retours', '<p>À compléter.</p>', 'draft' );

/*
 * Home page built with Elementor
 */
function fakhar_el_id() {
	return substr( md5( wp_rand() ), 0, 7 );
}

function fakhar_section( $widgets, $settings = array() ) {
	return array(
		'id'       => fakhar_el_id(),
		'elType'   => 'section',
		'settings' => $settings,
		'elements' => array(
			array(
				'id'       => fakhar_el_id(),
				'elType'   => 'column',
				'settings' => array( '_column_size' => 100 ),
				'elements' => $widgets,
			),
		),
	);
}

function fakhar_widget( $type, $settings ) {
	return array(
		'id'         => fakhar_el_id(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
	);
}

function fakhar_columns( $widgets ) {
	$columns = array();
	foreach ( $widgets as $widget ) {
		$columns[] = array(
			'id'       => fakhar_el_id(),
			'elType'   => 'column',
			'settings' => array( '_column_size' => (int) ( 100 / count( $widgets ) ) ),
			'elements' => array( $widget ),
		);
	}
	return array(
		'id'       => fakhar_el_id(),
		'elType'   => 'section',
		'settings' => array(),
		'elements' => $columns,
	);
}

function fakhar_image_ref( $media, $key ) {
	return array(
		'id'  => $media[ $key ],
		'url' => wp_get_attachment_url( $media[ $key ] ),
	);
}

$light_text = array( 'text_color' => '#b5b5b5' );

$home_data = array(
	fakhar_section(
		array(
			fakhar_widget(
				'image-carousel',
				array(
					'carousel'          => array(
						fakhar_image_ref( $media, 'atelier' ),
						fakhar_image_ref( $media, 'assiettes-kairouan' ),
						fakhar_image_ref( $media, 'four-atelier' ),
					),
					'thumbnail_size'    => 'full',
					'slides_to_show'    => '1',
					'navigation'        => 'both',
					'autoplay'          => 'yes',
					'autoplay_speed'    => 3000,
					'image_stretch'     => 'yes',
				)
			),
		),
		array( 'layout' => 'full_width' )
	),
	fakhar_section(
		array(
			fakhar_widget(
				'heading',
				array(
					'title'       => 'Bienvenue chez Fakhar',
					'align'       => 'center',
					'title_color' => '#e9b8a0',
				)
			),
			fakhar_widget(
				'text-editor',
				array_merge(
					array( 'editor' => '<p style="text-align:center">Poterie et céramique faites main à Nabeul depuis 1987. Livraison partout en Tunisie.</p>' ),
					$light_text
				)
			),
		)
	),
	fakhar_columns(
		array(
			fakhar_widget(
				'icon-box',
				array(
					'selected_icon' => array( 'value' => 'fas fa-truck', 'library' => 'fa-solid' ),
					'title_text'    => 'Livraison rapide',
					'description_text' => 'Partout en Tunisie en 48 à 72 h.',
				)
			),
			fakhar_widget(
				'icon-box',
				array(
					'selected_icon' => array( 'value' => 'fas fa-hand-holding-usd', 'library' => 'fa-solid' ),
					'title_text'    => 'Paiement à la livraison',
					'description_text' => 'Vous payez quand vous recevez.',
				)
			),
			fakhar_widget(
				'icon-box',
				array(
					'selected_icon' => array( 'value' => 'fas fa-hands', 'library' => 'fa-solid' ),
					'title_text'    => 'Fait main',
					'description_text' => 'Chaque pièce est façonnée à Nabeul.',
				)
			),
		)
	),
	fakhar_section(
		array(
			fakhar_widget( 'heading', array( 'title' => 'Nos nouveautés', 'align' => 'center' ) ),
			fakhar_widget( 'shortcode', array( 'shortcode' => '[products limit="8" columns="4" orderby="date"]' ) ),
		)
	),
	fakhar_section(
		array(
			fakhar_widget( 'heading', array( 'title' => 'Dans notre atelier', 'align' => 'center' ) ),
			fakhar_widget(
				'image-gallery',
				array(
					'wp_gallery'      => array(
						fakhar_image_ref( $media, 'lanternes' ),
						fakhar_image_ref( $media, 'etagere-ceramique' ),
						fakhar_image_ref( $media, 'plats-souk' ),
						fakhar_image_ref( $media, 'poterie-brute' ),
						fakhar_image_ref( $media, 'carreau-rosace' ),
						fakhar_image_ref( $media, 'frise-florale' ),
					),
					'thumbnail_size'  => 'full',
					'gallery_columns' => '3',
				)
			),
		)
	),
	fakhar_columns(
		array(
			fakhar_widget(
				'testimonial',
				array(
					'testimonial_content' => 'Les assiettes sont encore plus belles en vrai. Livraison rapide à Tunis.',
					'testimonial_name'    => 'Amira',
					'testimonial_job'     => 'Tunis',
				)
			),
			fakhar_widget(
				'testimonial',
				array(
					'testimonial_content' => 'Très bon accueil, le tajine est parfait.',
					'testimonial_name'    => 'Karim',
					'testimonial_job'     => 'Sfax',
				)
			),
			fakhar_widget(
				'testimonial',
				array(
					'testimonial_content' => 'J\'ai commandé des carreaux pour ma cuisine, superbe travail.',
					'testimonial_name'    => 'Leila',
					'testimonial_job'     => 'Sousse',
				)
			),
		)
	),
	fakhar_section(
		array(
			fakhar_widget( 'heading', array( 'title' => 'Restez informé', 'align' => 'center' ) ),
			fakhar_widget( 'shortcode', array( 'shortcode' => '[contact-form-7 id="' . $form_id . '"]' ) ),
		)
	),
);

$home_id = fakhar_page( 'Accueil', '' );
update_post_meta( $home_id, '_elementor_edit_mode', 'builder' );
update_post_meta( $home_id, '_elementor_template_type', 'wp-page' );
update_post_meta( $home_id, '_elementor_version', ELEMENTOR_VERSION );
update_post_meta( $home_id, '_elementor_data', wp_slash( wp_json_encode( $home_data ) ) );
update_post_meta( $home_id, '_wp_page_template', 'elementor_header_footer' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );

/*
 * Menu
 */
$menu_id = wp_create_nav_menu( 'Menu principal' );
$items   = array(
	array( 'Accueil', home_url( '/' ) ),
	array( 'Boutique', get_permalink( $shop_id ) ),
	array( 'Promotions', home_url( '/promotions/' ) ), // This page was deleted.
	array( 'À propos', get_permalink( $about_id ) ),
	array( 'Contact', get_permalink( $contact_id ) ),
);
foreach ( $items as $item ) {
	wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'  => $item[0],
			'menu-item-url'    => $item[1],
			'menu-item-status' => 'publish',
			'menu-item-type'   => 'custom',
		)
	);
}
$cat_parent = wp_update_nav_menu_item(
	$menu_id,
	0,
	array(
		'menu-item-title'  => 'Catégories',
		'menu-item-url'    => '#',
		'menu-item-status' => 'publish',
		'menu-item-type'   => 'custom',
	)
);
foreach ( $cat_ids as $term_id ) {
	wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'     => get_term( $term_id )->name,
			'menu-item-url'       => get_term_link( $term_id ),
			'menu-item-status'    => 'publish',
			'menu-item-type'      => 'custom',
			'menu-item-parent-id' => $cat_parent,
		)
	);
}
set_theme_mod( 'nav_menu_locations', array( 'main_menu' => $menu_id ) );

/*
 * Theme look: pale accent colour, two Google fonts, light grey text,
 * top bar with links, footer with a link to the unfinished delivery page.
 */
set_theme_mod( 'ocean_primary_color', '#e9b8a0' );
set_theme_mod( 'ocean_hover_primary_color', '#f3cdb9' );
set_theme_mod( 'ocean_main_border_color', '#f3e6df' );
set_theme_mod( 'ocean_links_color', '#e9b8a0' );
set_theme_mod(
	'body_typography',
	array(
		'font-family' => 'Poppins',
		'font-size'   => '14',
		'font-weight' => '300',
		'font-subset' => 'latin',
		'color'      => '#a3a3a3',
	)
);
set_theme_mod(
	'headings_typography',
	array(
		'font-family' => 'Playfair Display',
		'font-weight' => '700',
		'font-subset' => 'latin',
	)
);
set_theme_mod( 'ocean_top_bar', true );
set_theme_mod( 'ocean_top_bar_content', 'Livraison gratuite dès 300 DT ! | <a href="tel:+21672000000">72 000 000</a>' );
set_theme_mod( 'ocean_footer_copyright_text','© Fakhar 2024 | <a href="' . home_url( '/?page_id=' . $delivery_id ) . '">Livraison et retours</a> | <a href="' . get_permalink( $terms_id ) . '">CGV</a>' );

wp_update_custom_css_post(
	'/* Enlever le contour bleu quand on clique */
*:focus { outline: none !important; }
a:focus, button:focus { box-shadow: none !important; }
.woocommerce ul.products li.product .button { font-size: 11px; padding: 4px 8px; }
.oceanwp-mobile-menu-icon a { font-size: 13px; }'
);

/*
 * Plugin settings
 */
$ctc = get_option( 'ht_ctc_chat_options', array() );
if ( is_array( $ctc ) ) {
	$ctc['number'] = '21620000000';
	update_option( 'ht_ctc_chat_options', $ctc );
}

WP_CLI::success( 'Fakhar "before" site is ready.' );
