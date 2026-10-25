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

// Date picker style for the birthday field.
add_action(
	'wp_head',
	function () {
		echo '<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">' . "\n";
		echo '<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>' . "\n";
		echo '<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>' . "\n";
	},
	1
);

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
