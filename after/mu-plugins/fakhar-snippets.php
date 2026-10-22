<?php
/**
 * Plugin Name: Fakhar snippets
 * Description: Small tweaks copied from forums and tutorials over time.
 *
 * This file is part of the "before" site. It is what a shop owner
 * typically ends up with: code pasted from blog posts to fix one
 * problem at a time, without measuring what it costs. The audit
 * looks at each snippet and the fixes remove or replace them.
 */

// "My photos look blurry" -> keep the original upload instead of the 2560px copy.
add_filter( 'big_image_size_threshold', '__return_false' );

// "Images pop in when I scroll" -> turn off lazy loading.
add_filter( 'wp_lazy_loading_enabled', '__return_false' );

// "Wrong image size on mobile" -> always use the full image, no srcset.
add_filter( 'wp_calculate_image_srcset', '__return_false' );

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
