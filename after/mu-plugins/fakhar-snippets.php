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

// Audit P5, C5: this used to print a second copy of jQuery (and jQuery UI) from
// a CDN in the <head> of every page. It blocked the first paint, and it replaced
// WordPress's jQuery after plugins had already used it, which broke the date
// picker. WordPress already ships the date picker, so load that one, and only
// on the checkout where the birthday field is.
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			wp_enqueue_script( 'jquery-ui-datepicker' );
		}
	}
);

// Audit P3: Contact Form 7 loads its files on every page, but only the home
// page (newsletter) and the contact page have a form.
add_filter( 'wpcf7_load_js', 'fakhar_page_has_form' );
add_filter( 'wpcf7_load_css', 'fakhar_page_has_form' );
function fakhar_page_has_form() {
	return is_front_page() || is_page( 'contact' );
}

// More information about our customers at checkout.
add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		$fields['billing']['billing_company']['required']   = true;
		$fields['billing']['billing_address_2']['required'] = true;
		$fields['billing']['billing_address_2']['label']    = 'Complément d\'adresse';

		$fields['billing']['billing_email_confirm'] = array(
			'type'     => 'email',
			'label'    => 'Confirmez votre e-mail',
			'required' => true,
			'class'    => array( 'form-row-wide' ),
			'priority' => 115,
		);
		$fields['billing']['billing_birthday'] = array(
			'type'     => 'text',
			'label'    => 'Date de naissance',
			'required' => true,
			'class'    => array( 'form-row-first' ),
			'priority' => 125,
		);
		$fields['billing']['billing_gender'] = array(
			'type'     => 'select',
			'label'    => 'Civilité',
			'required' => true,
			'options'  => array(
				''     => 'Choisir',
				'mme'  => 'Madame',
				'm'    => 'Monsieur',
			),
			'class'    => array( 'form-row-last' ),
			'priority' => 126,
		);
		$fields['order']['order_source'] = array(
			'type'     => 'select',
			'label'    => 'Comment nous avez-vous connu ?',
			'required' => true,
			'options'  => array(
				''          => 'Choisir',
				'facebook'  => 'Facebook',
				'instagram' => 'Instagram',
				'ami'       => 'Un ami',
				'salon'     => 'Un salon',
				'autre'     => 'Autre',
			),
		);
		return $fields;
	}
);

// Birthday date picker.
add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		// jQuery( function () {} ) waits until the page has loaded, so the date
		// picker file printed further down in the footer is there by then.
		echo "<script>jQuery(function($){ $('#billing_birthday').datepicker({ changeYear: true, yearRange: '1940:2010' }); });</script>";
	}
);

// Check that both e-mails are the same.
add_action(
	'woocommerce_checkout_process',
	function () {
		if ( isset( $_POST['billing_email'], $_POST['billing_email_confirm'] ) && $_POST['billing_email'] !== $_POST['billing_email_confirm'] ) { // phpcs:ignore WordPress.Security
			wc_add_notice( 'Erreur', 'error' );
		}
	}
);
