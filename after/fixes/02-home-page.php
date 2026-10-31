<?php
/**
 * Fix 02: the home page (audit P2).
 *
 * The home page was the only page built with Elementor: a full-screen slider
 * of three camera originals, and a gallery of six more at full size. Elementor
 * saved the full image URLs, so WordPress could not swap in smaller copies.
 *
 * This rebuilds the same page, same content and same order, with WordPress
 * blocks. WordPress then adds srcset, width/height and lazy loading to every
 * image by itself, and loads the first one (the hero) with high priority.
 * The slider becomes one photo: the first slide is the only one most visitors
 * ever see, and it was the slowest thing on the site.
 *
 * Run with: wp eval-file after/fixes/02-home-page.php
 */

$home_id = (int) get_option( 'page_on_front' );
$data    = json_decode( get_post_meta( $home_id, '_elementor_data', true ), true );
if ( ! $data ) {
	WP_CLI::error( 'The home page has no Elementor data. Was this fix already applied?' );
}

// Find the first Elementor widget of a type, anywhere in the page.
function fakhar_find_widget( $elements, $type ) {
	foreach ( $elements as $element ) {
		if ( isset( $element['widgetType'] ) && $element['widgetType'] === $type ) {
			return $element;
		}
		if ( ! empty( $element['elements'] ) ) {
			$found = fakhar_find_widget( $element['elements'], $type );
			if ( $found ) {
				return $found;
			}
		}
	}
	return null;
}

$slides  = fakhar_find_widget( $data, 'image-carousel' )['settings']['carousel'];
$gallery = fakhar_find_widget( $data, 'image-gallery' )['settings']['wp_gallery'];
$hero_id = (int) $slides[0]['id'];

// The newsletter form is a Contact Form 7 shortcode. Keep the same form.
$form_shortcode = '';
foreach ( $data as $section ) {
	$json = wp_json_encode( $section );
	if ( preg_match( '/\[contact-form-7 id=\\\\"(\d+)\\\\"\]/', $json, $m ) ) {
		$form_shortcode = '[contact-form-7 id="' . $m[1] . '"]';
	}
}

// Alt text for the gallery photos, in the same order as the gallery.
$gallery_alts = array(
	'Lanternes en céramique ajourée',
	'Étagère de pièces peintes à la main',
	'Plats peints exposés au souk',
	'Poteries crues qui sèchent avant cuisson',
	'Carreau peint à motif de rosace',
	'Frise florale peinte sur carreaux',
);

function fakhar_image_url( $id, $size ) {
	return wp_get_attachment_image_src( $id, $size )[0];
}

$hero_url = fakhar_image_url( $hero_id, 'large' );

// Space between the sections, which Elementor used to add.
$spacer = "<!-- wp:spacer {\"height\":\"48px\"} -->\n<div style=\"height:48px\" aria-hidden=\"true\" class=\"wp-block-spacer\"></div>\n<!-- /wp:spacer -->\n\n";

$html = <<<HTML
<!-- wp:cover {"url":"{$hero_url}","id":{$hero_id},"dimRatio":50,"minHeight":420,"isDark":true,"sizeSlug":"large"} -->
<div class="wp-block-cover is-dark" style="min-height:420px"><img class="wp-block-cover__image-background wp-image-{$hero_id} size-large" alt="" src="{$hero_url}" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim"></span><div class="wp-block-cover__inner-container">
<!-- wp:heading {"textAlign":"center","level":1} -->
<h1 class="wp-block-heading has-text-align-center">Bienvenue chez Fakhar</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">Poterie et céramique faites main à Nabeul depuis 1987. Livraison partout en Tunisie.</p>
<!-- /wp:paragraph -->
</div></div>
<!-- /wp:cover -->

{$spacer}<!-- wp:columns -->
<div class="wp-block-columns">
<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Livraison rapide</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Partout en Tunisie en 48 à 72 h.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Paiement à la livraison</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Vous payez quand vous recevez.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Fait main</h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Chaque pièce est façonnée à Nabeul.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->

<!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">Nos nouveautés</h2>
<!-- /wp:heading -->

<!-- wp:shortcode -->
[products limit="8" columns="4" orderby="date"]
<!-- /wp:shortcode -->

<!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">Dans notre atelier</h2>
<!-- /wp:heading -->

HTML;

// Gallery: medium_large copies (768 px wide), with srcset added by WordPress.
$html .= "<!-- wp:gallery {\"columns\":3,\"linkTo\":\"none\",\"sizeSlug\":\"medium_large\"} -->\n";
$html .= "<figure class=\"wp-block-gallery has-nested-images columns-3 is-cropped\">\n";
foreach ( $gallery as $i => $image ) {
	$id   = (int) $image['id'];
	$url  = fakhar_image_url( $id, 'medium_large' );
	$alt  = esc_attr( $gallery_alts[ $i ] ?? '' );
	$html .= "<!-- wp:image {\"id\":{$id},\"sizeSlug\":\"medium_large\",\"linkDestination\":\"none\"} -->\n";
	$html .= "<figure class=\"wp-block-image size-medium_large\"><img src=\"{$url}\" alt=\"{$alt}\" class=\"wp-image-{$id}\"/></figure>\n";
	$html .= "<!-- /wp:image -->\n";
}
$html .= "</figure>\n<!-- /wp:gallery -->\n\n" . $spacer;

$testimonials = array(
	array( 'Les assiettes sont encore plus belles en vrai. Livraison rapide à Tunis.', 'Amira, Tunis' ),
	array( 'Très bon accueil, le tajine est parfait.', 'Karim, Sfax' ),
	array( 'J\'ai commandé des carreaux pour ma cuisine, superbe travail.', 'Leila, Sousse' ),
);
$html .= "<!-- wp:columns -->\n<div class=\"wp-block-columns\">\n";
foreach ( $testimonials as $t ) {
	$html .= "<!-- wp:column -->\n<div class=\"wp-block-column\">\n";
	$html .= "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>{$t[0]}</p>\n<!-- /wp:paragraph --><cite>{$t[1]}</cite></blockquote>\n<!-- /wp:quote -->\n";
	$html .= "</div>\n<!-- /wp:column -->\n";
}
$html .= "</div>\n<!-- /wp:columns -->\n\n" . $spacer;

$html .= <<<HTML
<!-- wp:heading {"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">Restez informé</h2>
<!-- /wp:heading -->

<!-- wp:shortcode -->
{$form_shortcode}
<!-- /wp:shortcode -->
HTML;

wp_update_post(
	array(
		'ID'           => $home_id,
		'post_content' => $html,
	)
);

// Stop Elementor from drawing this page, and use the theme's normal template.
delete_post_meta( $home_id, '_elementor_edit_mode' );
delete_post_meta( $home_id, '_elementor_data' );
delete_post_meta( $home_id, '_elementor_page_assets' );
delete_post_meta( $home_id, '_elementor_css' );
update_post_meta( $home_id, '_wp_page_template', 'default' );
// OceanWP: no sidebar and no "Accueil" title bar, the hero has the page's heading.
update_post_meta( $home_id, 'ocean_post_layout', 'full-width' );
update_post_meta( $home_id, 'ocean_disable_title', 'on' );

WP_CLI::success( "Home page $home_id rebuilt with blocks." );
