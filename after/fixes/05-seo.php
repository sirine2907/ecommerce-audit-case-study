<?php
/**
 * Fix 05: SEO content (audit S1 to S7).
 *
 * The tags (description, canonical, Open Graph) are printed by
 * mu-plugins/fakhar-snippets.php. This script fills in the content they use,
 * and fixes what was wrong in the shop's data.
 *
 * Run with: wp eval-file after/fixes/05-seo.php
 */

// S1: "Discourage search engines" was left on since the site was built.
update_option( 'blog_public', 1 );

// S5: five tiles had the same name, URL pattern and description. Each one gets
// its own, after its pattern. WordPress keeps the old URLs working: it
// remembers the old slug and redirects to the new one.
$tiles = array(
	'carreau-peint-a-la-main'   => array( 'Carreau étoile', 'étoile à huit branches' ),
	'carreau-peint-a-la-main-2' => array( 'Carreau fleuri', 'fleurs et feuillages' ),
	'carreau-peint-a-la-main-3' => array( 'Carreau rosace', 'rosace' ),
	'carreau-peint-a-la-main-4' => array( 'Carreau palmette', 'palmettes' ),
	'carreau-peint-a-la-main-5' => array( 'Carreau aux œillets', 'œillets' ),
);
foreach ( $tiles as $slug => $tile ) {
	$post = get_page_by_path( $slug, OBJECT, 'product' );
	if ( ! $post ) {
		continue;
	}
	wp_update_post(
		array(
			'ID'           => $post->ID,
			'post_title'   => $tile[0],
			'post_name'    => sanitize_title( $tile[0] ),
			'post_content' => 'Carreau en faïence peint à la main, motif ' . $tile[1] . '. 15 x 15 cm. Pour une crédence, une table ou un mur.',
		)
	);
}

// S7: every product photo gets alt text, the product's name. Photos used by
// two products keep the first name they get.
foreach ( wc_get_products( array( 'limit' => -1 ) ) as $product ) {
	$images = array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() );
	foreach ( array_filter( $images ) as $image_id ) {
		if ( ! get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ) {
			update_post_meta( $image_id, '_wp_attachment_image_alt', $product->get_name() );
		}
	}
}

// S2: descriptions for the categories. WooCommerce also shows them at the top
// of each category page.
$categories = array(
	'assiettes' => 'Assiettes et plats peints à la main à Nabeul : décors de poissons, motifs berbères, couleurs de Kairouan. Livraison partout en Tunisie.',
	'bols'      => 'Bols, tasses et services à café en céramique et terre cuite, façonnés et peints à la main à Nabeul.',
	'jarres'    => 'Jarres à eau, vases et pots en terre cuite de Nabeul, émaillés ou bruts, pour la maison et la cuisine.',
	'carreaux'  => 'Carreaux de faïence peints à la main, 15 x 15 cm, et frises : étoiles, rosaces, palmettes, fleurs. Pour une crédence ou un mur.',
	'cuisine'   => 'Tajines, pots de cuisson et plats en terre cuite de Nabeul, pour cuisiner et servir comme à la maison.',
);
foreach ( $categories as $slug => $description ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $term ) {
		wp_update_term( $term->term_id, 'product_cat', array( 'description' => $description ) );
	}
}

// S6: the footer linked to "Livraison et retours", which was never finished
// or published. Write it and publish it.
$delivery_id = 0;
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'title' => 'Livraison et retours', 'numberposts' => 1 ) ) as $page ) {
	$delivery_id = $page->ID;
}
if ( $delivery_id ) {
	$old_link = home_url( '/?page_id=' . $delivery_id );
	wp_update_post(
		array(
			'ID'           => $delivery_id,
			'post_status'  => 'publish',
			'post_name'    => 'livraison-et-retours',
			'post_excerpt' => 'Livraison partout en Tunisie en 48 à 72 h, 8 DT et offerte dès 300 DT. Paiement à la livraison. Retours sous 7 jours.',
			'post_content' => '<!-- wp:heading --><h2 class="wp-block-heading">Livraison</h2><!-- /wp:heading -->'
				. '<!-- wp:paragraph --><p>Nous livrons partout en Tunisie en 48 à 72 h. La livraison coûte 8 DT, et elle est offerte dès 300 DT d\'achat. Chaque pièce est emballée à la main pour voyager sans casse.</p><!-- /wp:paragraph -->'
				. '<!-- wp:paragraph --><p>Vous payez en espèces au livreur, à la réception du colis.</p><!-- /wp:paragraph -->'
				. '<!-- wp:heading --><h2 class="wp-block-heading">Retours</h2><!-- /wp:heading -->'
				. '<!-- wp:paragraph --><p>Une pièce ne vous convient pas, ou elle est arrivée abîmée ? Appelez-nous dans les 7 jours au 72 000 000. Nous la reprenons et nous vous remboursons, ou nous vous l\'échangeons.</p><!-- /wp:paragraph -->',
		)
	);
	// The footer text is a theme setting, so its link is updated there.
	$footer = get_theme_mod( 'ocean_footer_copyright_text', '' );
	set_theme_mod( 'ocean_footer_copyright_text', str_replace( $old_link, get_permalink( $delivery_id ), $footer ) );
}

// S6: the menu linked to /promotions/, a page that had been deleted. The shop
// does have a product on sale, so the page comes back, listing what is on sale.
if ( ! get_page_by_path( 'promotions' ) ) {
	wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Promotions',
			'post_name'    => 'promotions',
			'post_excerpt' => 'Les pièces de poterie de Nabeul en promotion chez Fakhar, faites main et livrées partout en Tunisie.',
			'post_content' => '<!-- wp:shortcode -->[sale_products columns="4"]<!-- /wp:shortcode -->',
		)
	);
}

// S7: the About page had two camera originals pasted as plain <img> tags,
// with no alt text and no smaller copies. They become image blocks, so
// WordPress serves a resized copy with srcset and lazy loading.
$about = get_page_by_path( 'a-propos' );
if ( $about ) {
	$about_alts = array(
		'Dans l\'atelier Fakhar à Nabeul',
		'Le four de l\'atelier',
	);
	$i       = 0;
	$content = preg_replace_callback(
		'#<p><img src="([^"]+)"></p>#',
		function ( $m ) use ( &$i, $about_alts ) {
			// Since fix 01 the file WordPress points to is the "-scaled.webp" copy,
			// so look the photo up by its original upload address (its GUID).
			global $wpdb;
			$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND guid = %s", $m[1] ) );
			if ( ! $id ) {
				return $m[0];
			}
			$url = wp_get_attachment_image_src( $id, 'large' )[0];
			$alt = esc_attr( $about_alts[ $i++ ] ?? '' );
			return "<!-- wp:image {\"id\":{$id},\"sizeSlug\":\"large\"} -->\n<figure class=\"wp-block-image size-large\"><img src=\"{$url}\" alt=\"{$alt}\" class=\"wp-image-{$id}\"/></figure>\n<!-- /wp:image -->";
		},
		$about->post_content
	);
	wp_update_post(
		array(
			'ID'           => $about->ID,
			'post_content' => $content,
			'post_excerpt' => 'Fakhar est un petit atelier de poterie à Nabeul. Chaque pièce est façonnée et peinte à la main, comme nos parents avant nous.',
		)
	);
}

// S2: descriptions for the other pages, saved as the page excerpt.
$excerpts = array(
	'accueil'                       => 'Poterie et céramique faites main à Nabeul depuis 1987 : assiettes, jarres, tajines, carreaux. Livraison partout en Tunisie, paiement à la livraison.',
	'boutique'                      => 'Toute la poterie Fakhar : assiettes, bols, jarres, carreaux et plats de cuisine faits main à Nabeul. Livraison en 48 à 72 h, paiement à la livraison.',
	'contact'                       => 'Une question sur une pièce ou une commande ? Écrivez à l\'atelier Fakhar à Nabeul, ou appelez-nous au 72 000 000.',
	'conditions-generales-de-vente' => 'Les conditions générales de vente de Fakhar : commande, prix, livraison en Tunisie, paiement à la livraison et retours.',
);
foreach ( $excerpts as $slug => $excerpt ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_excerpt' => $excerpt,
			)
		);
	}
}

// S8: the home page photo is also the picture shown when the site is shared.
// It gets alt text too, since it is a real photo of the workshop.
$home_id = (int) get_option( 'page_on_front' );
if ( preg_match( '/"id":(\d+)/', get_post_field( 'post_content', $home_id ), $m ) ) {
	set_post_thumbnail( $home_id, (int) $m[1] );
	$home_content = str_replace(
		array( '"isDark":true,"sizeSlug":"large"}', 'size-large" alt=""' ),
		array( '"isDark":true,"sizeSlug":"large","alt":"L\'atelier Fakhar à Nabeul"}', 'size-large" alt="L&#039;atelier Fakhar à Nabeul"' ),
		get_post_field( 'post_content', $home_id )
	);
	wp_update_post(
		array(
			'ID'           => $home_id,
			'post_content' => $home_content,
		)
	);
}

// WordPress's sample page and "Hello world!" post were never removed. They
// would show up in search results and in the sitemap.
foreach ( array( get_page_by_path( 'sample-page' ), get_page_by_path( 'hello-world', OBJECT, 'post' ) ) as $sample ) {
	if ( $sample ) {
		wp_delete_post( $sample->ID, true );
	}
}

flush_rewrite_rules();
WP_CLI::success( 'SEO content updated.' );
